<?php
declare(strict_types=1);

require __DIR__ . '/../app/bootstrap.php';
require __DIR__ . '/../app/academic-services.php';

requireAdmin($user);
installAcademicServices();
runAcademicSql('teacher-roll-call.sql');

$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST' && value($_POST, 'action') === 'enable_all_subjects') {
    requireCsrf();
    try {
        $requiredColumns = (int) query("SELECT COUNT(*) FROM information_schema.COLUMNS
            WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'teacher_roll_call_access'
                AND COLUMN_NAME IN ('assignment_id', 'lecturer_id') AND IS_NULLABLE = 'NO'")->fetchColumn();
        if ($requiredColumns > 0) {
            db()->exec('ALTER TABLE teacher_roll_call_access
                MODIFY assignment_id INT UNSIGNED NULL, MODIFY lecturer_id INT UNSIGNED NULL');
        }

        db()->beginTransaction();
        $subjects = query('SELECT id, title, code FROM courses ORDER BY id FOR UPDATE')->fetchAll();
        $lookup = db()->prepare('SELECT course_id FROM teacher_roll_call_access WHERE username = ? FOR UPDATE');
        $create = db()->prepare('INSERT INTO teacher_roll_call_access (course_id, username, password_hash, local_only)
            VALUES (?, ?, ?, 1)');
        $reset = db()->prepare('UPDATE teacher_roll_call_access SET password_hash = ?, local_only = 1 WHERE id = ?');
        foreach ($subjects as $subject) {
            $username = $subject['title'];
            $lookup->execute([$username]);
            $existingCourse = $lookup->fetchColumn();
            if ($existingCourse !== false && (int) $existingCourse !== (int) $subject['id']) {
                $username .= ' (' . $subject['code'] . ')';
                $lookup->execute([$username]);
                $existingCourse = $lookup->fetchColumn();
            }
            if ($existingCourse === false) {
                $create->execute([$subject['id'], $username, password_hash('12345', PASSWORD_DEFAULT)]);
            } elseif ((int) $existingCourse !== (int) $subject['id']) {
                throw new DomainException('Two subjects still use the same login name. Check their titles and course codes.');
            }
        }
        foreach (query('SELECT id, password_hash, local_only FROM teacher_roll_call_access FOR UPDATE')->fetchAll() as $account) {
            if ((int) $account['local_only'] !== 1 || !password_verify('12345', $account['password_hash'])) {
                $reset->execute([password_hash('12345', PASSWORD_DEFAULT), $account['id']]);
            }
        }
        db()->commit();
        flash('Local teacher login enabled for ' . count($subjects) . ' subjects.');
        redirect('teacher-accounts.php');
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
elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireCsrf();
    $assignmentId = positiveId(value($_POST, 'assignment'));
    $password = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';
    if ($password !== '' && !validPassword($password)) {
        $errors[] = 'Use at least 10 characters for a custom password.';
    }
    $assignment = query('SELECT lc.id, lc.course_id, lc.lecturer_id, c.title, c.code FROM lecturer_courses lc
        JOIN courses c ON c.id = lc.course_id WHERE lc.id = ?', [$assignmentId])->fetch();
    if (!$assignment) {
        $errors[] = 'Choose a lecturer subject assignment.';
    }
    if (!$errors) {
        $username = $assignment['title'];
        if (query('SELECT 1 FROM teacher_roll_call_access WHERE username = ? AND assignment_id <> ?',
            [$username, $assignmentId])->fetchColumn()) {
            $username .= ' (' . $assignment['code'] . ' / ' . $assignmentId . ')';
        }
        try {
            $existing = query('SELECT id FROM teacher_roll_call_access WHERE assignment_id = ?', [$assignmentId])->fetchColumn();
            $hash = password_hash($password === '' ? '12345' : $password, PASSWORD_DEFAULT);
            if ($existing) {
                query('UPDATE teacher_roll_call_access SET password_hash = ?, local_only = ?, course_id = ?, lecturer_id = ? WHERE id = ?',
                    [$hash, (int) ($password === ''), $assignment['course_id'], $assignment['lecturer_id'], $existing]);
            } else {
                query('INSERT INTO teacher_roll_call_access (assignment_id, username, password_hash, local_only, course_id, lecturer_id)
                    VALUES (?, ?, ?, ?, ?, ?)',
                    [$assignmentId, $username, $hash, (int) ($password === ''), $assignment['course_id'], $assignment['lecturer_id']]);
            }
            flash('Teacher login saved.');
            redirect('teacher-accounts.php');
        } catch (PDOException $exception) {
            $errors[] = databaseError($exception);
        }
    }
}

$assignments = query('SELECT lc.id, c.code, c.title, l.full_name, a.username, a.local_only
    FROM lecturer_courses lc JOIN courses c ON c.id = lc.course_id
    JOIN lecturers l ON l.id = lc.lecturer_id
    LEFT JOIN teacher_roll_call_access a ON a.assignment_id = lc.id AND a.course_id = lc.course_id AND a.lecturer_id = lc.lecturer_id
    ORDER BY c.title, l.full_name')->fetchAll();

$requestedSubject = value($_GET, 'subject');
$subjectLogins = query('SELECT a.username FROM teacher_roll_call_access a
    JOIN courses c ON c.id = a.course_id
    WHERE a.local_only = 1 AND a.assignment_id IS NULL ORDER BY a.username')->fetchAll(PDO::FETCH_COLUMN);
$matchingAssignments = $requestedSubject === '' ? [] : array_values(array_filter($assignments,
    static fn (array $assignment): bool => mb_strtolower($assignment['username'] ?? '') === mb_strtolower($requestedSubject)
        || mb_strtolower($assignment['title']) === mb_strtolower($requestedSubject)));
$selectedAssignment = count($matchingAssignments) === 1 ? $matchingAssignments[0] : null;

workspaceStart('Teacher attendance access', $user, 'teacher_accounts');
?>
<div class="page-heading">
    <div><h1>Teacher attendance access</h1><p>Set up a login for a lecturer’s assigned subject.</p></div>
    <a class="button subtle" href="teacher-login.php">Teacher login</a>
</div>
<?php showErrors($errors); ?>
<section class="card edit-card">
    <form method="post" class="form-stack">
        <?= csrfField() ?>
        <input type="hidden" name="action" value="enable_all_subjects">
        <p>Use each subject name to sign in on this computer. This resets teacher attendance passwords to 12345.</p>
        <div><button type="submit" class="button">Enable local login for all subjects</button></div>
    </form>
    <?php if ($subjectLogins): ?>
        <details><summary>Subject login names (<?= e(count($subjectLogins)) ?>)</summary>
            <ul>
                <?php foreach ($subjectLogins as $subjectLogin): ?>
                    <li><a href="<?= e(url('teacher-login.php', ['subject' => $subjectLogin])) ?>"><?= e($subjectLogin) ?></a></li>
                <?php endforeach; ?>
            </ul>
        </details>
    <?php endif; ?>
</section>
<?php if ($requestedSubject !== '' && !$matchingAssignments && !in_array($requestedSubject, $subjectLogins, true)): ?>
    <p class="alert warning">No lecturer is assigned to <?= e($requestedSubject) ?>. Link a lecturer to the subject first.</p>
<?php elseif ($selectedAssignment && !$selectedAssignment['username']): ?>
    <p class="alert warning">The lecturer is assigned, and the login still needs to be saved.</p>
<?php endif; ?>
<?php if (!$assignments): ?>
    <p class="alert warning">Add the teacher under <a href="manage.php?module=lecturers">Lecturers</a> and link a subject under <a href="manage.php?module=lecturer_courses">Lecturer subjects</a>.</p>
<?php else: ?>
    <section class="card edit-card">
        <form method="post" class="form-stack">
            <?= csrfField() ?>
            <div class="field"><label for="assignment">Lecturer and subject</label>
                <select id="assignment" name="assignment" required>
                    <option value="">Choose an assignment</option>
                    <?php foreach ($assignments as $assignment): ?>
                        <option value="<?= e($assignment['id']) ?>"<?= $selectedAssignment && $selectedAssignment['id'] === $assignment['id'] ? ' selected' : '' ?>><?= e($assignment['code'] . ' · ' . $assignment['title'] . ' · ' . $assignment['full_name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="field"><label for="teacher-password">Custom password (optional)</label>
                <input id="teacher-password" name="password" type="password" minlength="10" maxlength="72" autocomplete="new-password">
                <small>Leave blank to use 12345 on this computer. Saving replaces the password for an existing login.</small>
            </div>
            <div><button class="button" type="submit">Save teacher login</button></div>
        </form>
    </section>
    <section class="card list-card dashboard-section">
        <div class="section-heading"><h2>Subject login names</h2></div>
        <div class="table-wrap" tabindex="0" role="region" aria-label="Teacher logins"><table>
            <thead><tr><th scope="col">Subject</th><th scope="col">Lecturer</th><th scope="col">Login name</th><th scope="col">Password mode</th></tr></thead>
            <tbody><?php foreach ($assignments as $assignment): ?>
                <tr><td><?= e($assignment['title']) ?></td><td><?= e($assignment['full_name']) ?></td>
                    <td><?php if ($assignment['username']): ?>
                        <a href="<?= e(url('teacher-login.php', ['subject' => $assignment['username']])) ?>"><?= e($assignment['username']) ?></a>
                    <?php else: ?>Awaiting setup<?php endif; ?></td>
                    <td><?= $assignment['username'] ? ((int) $assignment['local_only'] === 1 ? 'Default · local only' : 'Custom') : '—' ?></td></tr>
            <?php endforeach; ?></tbody>
        </table></div>
    </section>
<?php endif; ?>
<?php workspaceEnd(); ?>
