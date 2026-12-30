<?php
declare(strict_types=1);

require __DIR__ . '/../app/bootstrap.php';
require __DIR__ . '/../app/modules.php';
require __DIR__ . '/../app/academic-services.php';

requireLogin($user);
$isAdmin = $user['role'] === 'Admin';
if ($isAdmin) {
    installAcademicServices();
}
if (!academicServicesReady()) {
    workspaceStart('Attendance', $user, 'attendance');
    echo '<p class="alert warning">Attendance is awaiting setup by the registrar.</p>';
    workspaceEnd();
    exit;
}

$errors = [];
$register = [];
$records = [];
$student = 0;
if ($isAdmin) {
    $courseChoices = relation('Subject', "SELECT id, CONCAT(code, ' — ', title) AS caption FROM courses ORDER BY code");
    $fields = [
        'course' => $courseChoices,
        'year' => field('Academic year', 'year', 9),
        'semester' => selectField('Semester', academicSemesters()),
        'date' => field('Class date', 'date'),
    ];
    $filter = ['course' => '', 'year' => currentAcademicYear(), 'semester' => 'Semester 1', 'date' => date('Y-m-d')];
    $page = positiveId(value($_GET, 'page')) ?: 1;
    $pageCount = 1;
    $loaded = false;
    if (isset($_GET['course'])) {
        [$filter, $errors] = formValues($fields, $_GET);
        if ($filter['date'] > date('Y-m-d')) {
            $errors['date'] = 'The class date cannot be in the future.';
        }
        if (!$errors) {
            $loaded = true;
            $where = "FROM enrollments e JOIN students s ON s.id = e.student_id
                LEFT JOIN attendance_marks a ON a.enrollment_id = e.id AND a.class_date = ?
                WHERE e.course_id = ? AND e.academic_year = ? AND e.semester = ?
                    AND (e.status <> 'Dropped' OR a.enrollment_id IS NOT NULL)";
            $parameters = [$filter['date'], $filter['course'], $filter['year'], $filter['semester']];
            $pageCount = max(1, (int) ceil((int) query("SELECT COUNT(*) $where", $parameters)->fetchColumn() / 75));
            $page = min($page, $pageCount);
            $offset = ($page - 1) * 75;
            $register = query("SELECT e.id, s.student_no, CONCAT_WS(' ', s.first_name, s.last_name) AS name, a.status
                $where ORDER BY s.student_no, e.id LIMIT 75 OFFSET $offset", $parameters)->fetchAll();
        }
    }
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        requireCsrf();
        $submitted = $_POST['marks'] ?? [];
        $original = $_POST['original'] ?? [];
        if ($loaded && is_array($submitted) && is_array($original)) {
            db()->beginTransaction();
            try {
                lockAdministrator((int) $user['id']);
                foreach ($register as $row) {
                    $id = (string) $row['id'];
                    $mark = value($submitted, $id);
                    $before = value($original, $id);
                    if ($mark === '' || $mark === $before) {
                        continue;
                    }
                    if (!in_array($mark, ATTENDANCE_STATES, true)) {
                        throw new DomainException('Choose a valid attendance status.');
                    }
                    $enrollment = query('SELECT status FROM enrollments WHERE id = ? AND course_id = ?
                        AND academic_year = ? AND semester = ? FOR UPDATE', [$id, $filter['course'], $filter['year'], $filter['semester']])->fetch();
                    $existing = query('SELECT status FROM attendance_marks WHERE enrollment_id = ? AND class_date = ? FOR UPDATE',
                        [$id, $filter['date']])->fetchColumn();
                    if (!$enrollment || ($enrollment['status'] === 'Dropped' && $existing === false) || (string) $existing !== $before) {
                        throw new DomainException('The roster or a mark changed. Reload the register before saving again.');
                    }
                    query('INSERT INTO attendance_marks (enrollment_id, class_date, status, recorded_by)
                        VALUES (?, ?, ?, ?) ON DUPLICATE KEY UPDATE status = VALUES(status), recorded_by = VALUES(recorded_by)',
                        [$id, $filter['date'], $mark, $user['id']]);
                }
                db()->commit();
                flash('Attendance saved.');
                redirect(url('attendance.php', $filter + ['page' => $page]));
            } catch (DomainException $exception) {
                $errors[] = $exception->getMessage();
            } finally {
                if (db()->inTransaction()) {
                    db()->rollBack();
                }
            }
        } else {
            $errors[] = 'Load a valid register before saving attendance.';
        }
    }
} else {
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        requireAdmin($user);
    }
    $student = academicStudent((int) $user['id']);
    if ($student) {
        $records = query('SELECT a.class_date, a.status, c.title, e.academic_year, e.semester
            FROM attendance_marks a JOIN enrollments e ON e.id = a.enrollment_id
            JOIN courses c ON c.id = e.course_id WHERE e.student_id = ?
            ORDER BY a.class_date DESC, c.title', [$student])->fetchAll();
    }
}

workspaceStart('Attendance', $user, 'attendance');
?>
<div class="page-heading"><div><h1><?= $isAdmin ? 'Attendance register' : 'My attendance' ?></h1>
    <p><?= $isAdmin ? 'Open a class roster by subject, term and date.' : 'View attendance recorded for your enrolled subjects.' ?></p>
</div></div>
<?php showErrors($errors); ?>
<?php if ($isAdmin): ?>
    <p><a href="teacher-accounts.php">Set up teacher attendance login</a></p>
    <section class="card edit-card dashboard-section">
        <form method="get" action="attendance.php">
            <div class="form-grid"><?php showFields($fields, $filter, $errors); ?></div>
            <div class="form-actions"><button class="button" type="submit">Open register</button></div>
        </form>
    </section>
    <?php if ($loaded): ?>
        <section class="card list-card dashboard-section">
            <div class="section-heading">
                <h2>Class roster</h2>
                <a class="button subtle small" href="<?= e(url('attendance-enroll.php', $filter)) ?>">Add students to this class</a>
            </div>
            <?php if (!$register): ?>
                <p class="empty">There are no students in this subject and semester. Use Add students to this class to select students from the existing student list.</p>
            <?php else: ?>
                <form method="post" action="<?= e(url('attendance.php', $filter + ['page' => $page])) ?>">
                    <?= csrfField() ?>
                    <div class="table-wrap" tabindex="0" role="region" aria-label="Class roster"><table>
                        <thead><tr><th scope="col">Student ID</th><th scope="col">Student</th><th scope="col">Present</th><th scope="col">Absent</th></tr></thead>
                        <tbody><?php foreach ($register as $row): $id = $row['id']; ?>
                            <tr><td><?= e($row['student_no']) ?></td><td><?= e($row['name']) ?></td><td>
                                <input type="hidden" name="original[<?= e($id) ?>]" value="<?= e($row['status']) ?>">
                                <input class="attendance-tick" type="radio" name="marks[<?= e($id) ?>]" value="Present"
                                    aria-label="<?= e('Present: ' . $row['name']) ?>"<?= $row['status'] === 'Present' ? ' checked' : '' ?>>
                                <?php if (in_array($row['status'], ['Late', 'Excused'], true)): ?>
                                    <small><?= e($row['status']) ?></small>
                                <?php endif; ?>
                            </td><td>
                                <input class="attendance-tick" type="radio" name="marks[<?= e($id) ?>]" value="Absent"
                                    aria-label="<?= e('Absent: ' . $row['name']) ?>"<?= $row['status'] === 'Absent' ? ' checked' : '' ?>>
                            </td></tr>
                        <?php endforeach; ?></tbody>
                    </table></div>
                    <div class="form-actions"><button class="button" type="submit">Save attendance</button></div>
                </form>
                <?php if ($pageCount > 1): ?>
                    <div class="pagination"><span>Page <?= e($page) ?> of <?= e($pageCount) ?></span>
                        <?php if ($page > 1): ?><a href="<?= e(url('attendance.php', $filter + ['page' => $page - 1])) ?>">Previous</a><?php endif; ?>
                        <?php if ($page < $pageCount): ?><a href="<?= e(url('attendance.php', $filter + ['page' => $page + 1])) ?>">Next</a><?php endif; ?>
                    </div>
                <?php endif; ?>
            <?php endif; ?>
        </section>
    <?php endif; ?>
<?php elseif (!$student): ?>
    <p class="alert warning">Ask the registrar to link your portal account to your student record.</p>
<?php else: ?>
    <section class="card list-card dashboard-section">
        <div class="section-heading"><h2>Class history</h2></div>
        <?php if ($records): ?>
            <div class="table-wrap" tabindex="0" role="region" aria-label="Attendance history"><table>
                <thead><tr><th scope="col">Date</th><th scope="col">Subject</th><th scope="col">Term</th><th scope="col">Status</th></tr></thead>
                <tbody><?php foreach ($records as $record): ?>
                    <tr><td><?= e($record['class_date']) ?></td><td><?= e($record['title']) ?></td>
                        <td><?= e($record['academic_year'] . ' · ' . $record['semester']) ?></td>
                        <td><span class="pill<?= $record['status'] === 'Present' ? ' good' : '' ?>"><?= e($record['status']) ?></span></td></tr>
                <?php endforeach; ?></tbody>
            </table></div>
        <?php else: ?><p class="empty">No attendance has been recorded for this student.</p><?php endif; ?>
    </section>
<?php endif; ?>
<?php workspaceEnd(); ?>
