<?php
declare(strict_types=1);

require __DIR__ . '/../app/bootstrap.php';

function rollCallTeacher(string $username, bool $lock = false): ?array
{
    try {
        $sql = "SELECT a.id, a.username, a.password_hash, a.local_only, c.id AS course_id, c.title,
                COALESCE(l.full_name, 'Subject attendance') AS full_name
            FROM teacher_roll_call_access a JOIN courses c ON c.id = a.course_id
            LEFT JOIN lecturer_courses lc ON lc.id = a.assignment_id
                AND lc.course_id = a.course_id AND lc.lecturer_id = a.lecturer_id
            LEFT JOIN lecturers l ON l.id = lc.lecturer_id
            WHERE a.username = ? AND (l.id IS NOT NULL OR
                (a.assignment_id IS NULL AND a.lecturer_id IS NULL AND a.local_only = 1))";
        $account = query($sql . ($lock ? ' FOR UPDATE' : ''), [$username])->fetch();
    } catch (PDOException $exception) {
        if ((int) ($exception->errorInfo[1] ?? 0) !== 1146) {
            throw $exception;
        }
        return null;
    }
    if (!$account || ((int) $account['local_only'] === 1
        && !in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1', '::1'], true))) {
        return null;
    }
    return $account;
}

function rollCallRows(int $courseId, string $date, bool $lock = false): array
{
    $sql = "SELECT s.id, s.student_no, CONCAT_WS(' ', s.first_name, s.last_name) AS name, a.status
        FROM students s LEFT JOIN teacher_roll_call a
            ON a.student_id = s.id AND a.course_id = ? AND a.class_date = ?
        ORDER BY s.student_no, s.id";
    return query($sql . ($lock ? ' FOR UPDATE' : ''), [$courseId, $date])->fetchAll();
}

$session = $_SESSION['roll_call'] ?? [];
$teacher = null;
if ($session && time() - $session['seen'] < IDLE_SECONDS) {
    $candidate = rollCallTeacher($session['username']);
    if ($candidate && (int) $candidate['id'] === $session['id']
        && hash_equals($session['version'], hash('sha256', $candidate['password_hash']))) {
        $teacher = $candidate;
        $_SESSION['roll_call']['seen'] = time();
    }
}
if (!$teacher) {
    unset($_SESSION['roll_call']);
}

$errors = [];
$username = mb_substr(value($_GET, 'subject'), 0, 180);
$classDate = (new DateTimeImmutable('today', new DateTimeZone('Africa/Nairobi')))->format('Y-m-d');
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireCsrf();
    $action = value($_POST, 'action');
    if ($action === 'login' && !$teacher) {
        $username = value($_POST, 'username');
        $password = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';
        if ($username === '' || mb_strlen($username) > 180 || $password === '' || strlen($password) > 72 || str_contains($password, "\0")) {
            $errors[] = 'Enter your subject name and password.';
        } elseif (!allowAuthAttempt('teacher-roll-call')) {
            $errors[] = 'Too many attempts. Try again in five minutes.';
        } else {
            $account = rollCallTeacher($username);
            $valid = password_verify($password, $account['password_hash'] ?? DUMMY_HASH);
            if ($account && $valid) {
                session_regenerate_id(true);
                unset($_SESSION['csrf']);
                $_SESSION['roll_call'] = [
                    'id' => (int) $account['id'],
                    'username' => $account['username'],
                    'version' => hash('sha256', $account['password_hash']),
                    'seen' => time(),
                ];
                redirect('teacher-login.php');
            }
            $errors[] = 'The subject name or password is incorrect, or the registrar has not enabled access.';
        }
    } elseif ($action === 'logout' && $teacher) {
        unset($_SESSION['roll_call'], $_SESSION['csrf']);
        session_regenerate_id(true);
        redirect('teacher-login.php');
    } elseif ($action === 'save' && $teacher) {
        $submitted = $_POST['marks'] ?? [];
        db()->beginTransaction();
        try {
            $authorized = rollCallTeacher($teacher['username'], true);
            if (!$authorized || (int) $authorized['id'] !== $session['id']
                || !hash_equals($session['version'], hash('sha256', $authorized['password_hash']))) {
                throw new DomainException('Your access changed. Sign in again.');
            }
            $rows = rollCallRows((int) $authorized['course_id'], $classDate, true);
            $snapshot = hash('sha256', serialize([$authorized['course_id'], $classDate, $rows]));
            if (!hash_equals($snapshot, value($_POST, 'roster'))) {
                throw new DomainException('The roster changed. Review the register shown below before saving again.');
            }
            if (!$rows || !is_array($submitted) || count($submitted) !== count($rows)) {
                throw new DomainException('Choose Present or Absent for every student.');
            }
            $save = db()->prepare('INSERT INTO teacher_roll_call (course_id, student_id, class_date, status, teacher_account_id)
                VALUES (?, ?, ?, ?, ?) ON DUPLICATE KEY UPDATE status = VALUES(status), teacher_account_id = VALUES(teacher_account_id)');
            foreach ($rows as $row) {
                $mark = value($submitted, (string) $row['id']);
                if (!in_array($mark, ['Present', 'Absent'], true)) {
                    throw new DomainException('Choose Present or Absent for every student.');
                }
                if ($mark !== $row['status']) {
                    $save->execute([$authorized['course_id'], $row['id'], $classDate, $mark, $authorized['id']]);
                }
            }
            db()->commit();
            flash('Attendance saved for ' . count($rows) . ' students.');
            redirect('teacher-login.php');
        } catch (DomainException $exception) {
            $errors[] = $exception->getMessage();
        } finally {
            if (db()->inTransaction()) {
                db()->rollBack();
            }
        }
    } else {
        redirect('teacher-login.php');
    }
}

if (!$teacher) {
    $subjects = query('SELECT DISTINCT title FROM courses ORDER BY title')->fetchAll(PDO::FETCH_COLUMN);
    authStart('Teacher attendance', 'Sign in with the name of your subject.');
    showErrors($errors);
    if ($errors && ($user['role'] ?? '') === 'Admin') {
        echo '<p><a href="' . e(url('teacher-accounts.php', ['subject' => $username])) . '">Check access for this subject</a></p>';
    }
    ?>
    <form method="post" class="form-stack">
        <?= csrfField() ?><input type="hidden" name="action" value="login">
        <div class="field"><label for="subject-name">Subject name</label>
            <input id="subject-name" name="username" maxlength="180" autocomplete="username" list="subject-options" placeholder="e.g. Principles of Management" value="<?= e($username) ?>" required>
            <datalist id="subject-options">
                <?php foreach ($subjects as $subject): ?>
                    <option value="<?= e($subject) ?>"></option>
                <?php endforeach; ?>
            </datalist></div>
        <div class="field"><label for="password">Password</label>
            <input id="password" name="password" type="password" maxlength="72" autocomplete="current-password" required></div>
        <button class="button" type="submit">Sign in</button>
        <a href="login.php">Student and administrator login</a>
    </form>
    <?php
    authEnd();
    exit;
}

$rows = rollCallRows((int) $teacher['course_id'], $classDate);
$snapshot = hash('sha256', serialize([$teacher['course_id'], $classDate, $rows]));
layoutStart('Teacher attendance');
?>
<main class="shell standalone">
    <header class="page-heading">
        <div><h1><?= e($teacher['title']) ?></h1><p><?= e($teacher['full_name']) ?> · <?= e($classDate) ?></p></div>
        <form method="post"><?= csrfField() ?><input type="hidden" name="action" value="logout">
            <button class="button subtle" type="submit">Sign out</button></form>
    </header>
    <?php showErrors($errors); ?>
    <section class="card list-card">
        <div class="section-heading"><h2>Student attendance</h2><span class="pill"><?= e(count($rows)) ?> students</span></div>
        <?php if (!$rows): ?>
            <p class="empty">There are no students in the student list.</p>
        <?php else: ?>
            <form method="post">
                <?= csrfField() ?><input type="hidden" name="action" value="save">
                <input type="hidden" name="roster" value="<?= e($snapshot) ?>">
                <div class="table-wrap" tabindex="0" role="region" aria-label="Attendance register"><table class="teacher-roll-call">
                    <thead><tr><th scope="col">Student ID</th><th scope="col">Student</th><th scope="col">Present</th><th scope="col">Absent</th></tr></thead>
                    <tbody><?php foreach ($rows as $row): ?>
                        <tr><td><?= e($row['student_no']) ?></td><th scope="row"><?= e($row['name']) ?></th>
                            <td><input type="radio" name="marks[<?= e($row['id']) ?>]" value="Present" aria-label="<?= e('Present: ' . $row['name']) ?>" <?= $row['status'] === 'Present' ? 'checked' : '' ?> required></td>
                            <td><input type="radio" name="marks[<?= e($row['id']) ?>]" value="Absent" aria-label="<?= e('Absent: ' . $row['name']) ?>" <?= $row['status'] === 'Absent' ? 'checked' : '' ?> required></td></tr>
                    <?php endforeach; ?></tbody>
                </table></div>
                <div class="section-heading"><button class="button" type="submit">Save Attendance</button></div>
            </form>
        <?php endif; ?>
    </section>
</main>
<?php layoutEnd(); ?>
