<?php
declare(strict_types=1);

require __DIR__ . '/../app/bootstrap.php';
require __DIR__ . '/../app/modules.php';
require __DIR__ . '/../app/academic-services.php';

requireAdmin($user);
installAcademicServices();

[$filter, $invalid] = formValues([
    'course' => relation('Subject', "SELECT id, CONCAT(code, ' — ', title) AS caption FROM courses ORDER BY code"),
    'year' => field('Academic year', 'year', 9),
    'semester' => selectField('Semester', academicSemesters()),
    'date' => field('Class date', 'date'),
], $_GET);
if ($invalid) {
    redirect('attendance.php');
}

$rosterUrl = url('attendance.php', $filter);
$subject = query('SELECT id, code, title, department_id FROM courses WHERE id = ?', [$filter['course']])->fetch();
if (!$subject) {
    notFound();
}
$term = [$subject['id'], $filter['year'], $filter['semester']];
$eligibleSql = "FROM students s WHERE s.status = 'Active' AND NOT EXISTS (
    SELECT 1 FROM enrollments e
    WHERE e.student_id = s.id AND e.course_id = ? AND e.academic_year = ? AND e.semester = ?
)";
$errors = [];
$selected = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireCsrf();
    $submitted = $_POST['students'] ?? [];
    if (is_array($submitted) && count($submitted) <= 50) {
        foreach ($submitted as $value) {
            if (is_string($value) && ($id = positiveId($value))) {
                $selected[$id] = $id;
            }
        }
    }
    if (!$selected || count($selected) !== count($submitted)) {
        $errors[] = 'Choose between 1 and 50 students.';
    } else {
        db()->beginTransaction();
        try {
            lockAdministrator((int) $user['id']);
            if (!query('SELECT id FROM courses WHERE id = ? FOR UPDATE', [$subject['id']])->fetchColumn()) {
                throw new DomainException('This subject is no longer available.');
            }
            if (count($selected) > remainingEnrollmentSeats(...$term)) {
                throw new DomainException('There are not enough seats. Choose fewer students from the updated list.');
            }
            $placeholders = implode(', ', array_fill(0, count($selected), '?'));
            $eligible = query("SELECT s.id $eligibleSql AND s.id IN ($placeholders) ORDER BY s.id FOR UPDATE",
                [...$term, ...array_values($selected)])->fetchAll(PDO::FETCH_COLUMN);
            if (count($eligible) !== count($selected)) {
                throw new DomainException('The list changed. Review the available students and try again.');
            }
            $insert = db()->prepare("INSERT INTO enrollments (student_id, course_id, academic_year, semester, status)
                VALUES (?, ?, ?, ?, 'Enrolled')");
            foreach ($eligible as $id) {
                $insert->execute([$id, ...$term]);
            }
            db()->commit();
            flash(count($eligible) . ' students added to the attendance register.');
            redirect($rosterUrl);
        } catch (DomainException $exception) {
            $errors[] = $exception->getMessage();
        } catch (PDOException $exception) {
            $errors[] = databaseError($exception);
        } finally {
            if (db()->inTransaction()) {
                db()->rollBack();
            }
        }
    }
}

$seats = remainingEnrollmentSeats(...$term);
$students = $seats > 0 ? query("SELECT s.id, s.student_no, CONCAT_WS(' ', s.first_name, s.last_name) AS name, s.department_id
    $eligibleSql ORDER BY s.department_id = ? DESC, s.first_name, s.last_name, s.id",
    [...$term, $subject['department_id']])->fetchAll() : [];

workspaceStart('Add students to attendance', $user, 'attendance');
?>
<div class="page-heading">
    <div><a class="back" href="<?= e($rosterUrl) ?>">Back to register</a><h1>Add students to the register</h1>
        <p><?= e($subject['code'] . ' — ' . $subject['title'] . ' · ' . $filter['year'] . ' · ' . $filter['semester']) ?></p></div>
</div>
<?php showErrors($errors); ?>
<section class="card list-card">
    <div class="section-heading"><h2>Available students</h2><span class="pill"><?= e($seats) ?> of 50 seats available</span></div>
    <?php if (!$seats): ?>
        <p class="empty">This class has reached its 50-student limit.</p>
    <?php elseif (!$students): ?>
        <p class="empty">There are no active students to add. Existing enrollments can be reviewed under <a href="manage.php?module=enrollments">Enrollments</a>.</p>
    <?php else: ?>
        <form method="post">
            <?= csrfField() ?>
            <div class="section-heading"><p>Select the students who belong in this class, then save them together.</p>
                <button class="button" type="submit">Add selected students</button></div>
            <div class="table-wrap" tabindex="0" role="region" aria-label="Available students"><table>
                <thead><tr><th scope="col">Select</th><th scope="col">Student ID</th><th scope="col">Student</th><th scope="col">Department match</th></tr></thead>
                <tbody><?php foreach ($students as $student): ?>
                    <tr><td><input type="checkbox" name="students[]" value="<?= e($student['id']) ?>"
                        aria-label="<?= e('Select ' . $student['name'] . ' ' . $student['student_no']) ?>"
                        <?= isset($selected[$student['id']]) ? 'checked' : '' ?>></td>
                        <td><?= e($student['student_no']) ?></td><td><?= e($student['name']) ?></td>
                        <td><?= (int) $student['department_id'] === (int) $subject['department_id'] ? 'Same department' : 'Other department' ?></td></tr>
                <?php endforeach; ?></tbody>
            </table></div>
            <div class="section-heading"><button class="button" type="submit">Add selected students</button></div>
        </form>
    <?php endif; ?>
</section>
<?php workspaceEnd(); ?>
