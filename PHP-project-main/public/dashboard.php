<?php
declare(strict_types=1);

require __DIR__ . '/../app/bootstrap.php';
require __DIR__ . '/../app/academic-services.php';
requireLogin($user);

$isAdmin = $user['role'] === 'Admin';
$cards = [];
$recent = [];
$pending = 0;
if ($isAdmin) {
    try {
        installAcademicServices();
    } catch (PDOException | RuntimeException $exception) {
        error_log((string) $exception);
        $academicSetupFailed = true;
    }
    $counts = query("SELECT
        (SELECT COUNT(*) FROM students) AS students,
        (SELECT COUNT(*) FROM departments) AS departments,
        (SELECT COUNT(*) FROM courses) AS courses,
        (SELECT COUNT(*) FROM enrollments) AS enrollments,
        (SELECT COUNT(*) FROM users WHERE status = 'Inactive') AS inactive_users")->fetch();
    $cards = ['students' => 'Students', 'departments' => 'Departments', 'courses' => 'Courses', 'enrollments' => 'Enrollments'];
    $pending = (int) $counts['inactive_users'];
    $recent = query("SELECT s.id, s.student_no, CONCAT_WS(' ', s.first_name, s.last_name) AS name,
        d.name AS department, s.status
        FROM students s JOIN departments d ON s.department_id = d.id
        ORDER BY s.id DESC LIMIT 5")->fetchAll();
}

workspaceStart('Dashboard', $user);
?>
<div class="page-heading"><div><h1>Dashboard</h1><p>Welcome, <?= e($user['first_name']) ?>.</p></div></div>
<?php if (!empty($academicSetupFailed)): ?>
    <p class="alert warning">Academic services setup could not finish. Check the PHP server log. Existing records remain available.</p>
<?php endif; ?>
<?php if ($isAdmin): ?>
    <div class="stat-grid">
        <?php foreach ($cards as $key => $label): ?>
            <a class="card stat" href="<?= e(url('manage.php', ['module' => $key])) ?>">
                <span><?= e($label) ?></span><strong><?= e(number_format((int) $counts[$key])) ?></strong><span class="stat-arrow" aria-hidden="true">&#8599;</span>
            </a>
        <?php endforeach; ?>
    </div>
    <section class="card list-card dashboard-section">
        <div class="section-heading">
            <h2>Recently added students</h2>
            <a href="manage.php?module=students">View student register</a>
        </div>
        <?php if ($recent): ?>
            <div class="table-wrap" tabindex="0" role="region" aria-label="Recently added students table">
                <table>
                    <thead><tr><th scope="col">Student ID</th><th scope="col">Student</th><th scope="col">Department</th><th scope="col">Status</th></tr></thead>
                    <tbody>
                    <?php foreach ($recent as $student): ?>
                        <tr>
                            <td><?= e($student['student_no']) ?></td>
                            <td><a href="<?= e(url('manage.php', ['module' => 'students', 'action' => 'edit', 'id' => $student['id']])) ?>"><?= e($student['name']) ?></a></td>
                            <td><?= e($student['department']) ?></td>
                            <td><span class="pill <?= $student['status'] === 'Active' ? 'good' : '' ?>"><?= e($student['status']) ?></span></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php else: ?><p class="empty">Add your first student to start the register.</p><?php endif; ?>
    </section>
    <?php if ($pending): ?>
        <p class="alert warning"><strong><?= e($pending) ?> inactive <?= $pending === 1 ? 'account' : 'accounts' ?>.</strong> <a href="manage.php?module=users&amp;q=Inactive">Review user accounts</a></p>
    <?php endif; ?>
<?php endif; ?>
<section class="card account-card" id="account">
    <div class="account-heading">
        <?php if ($user['avatar_mime']): ?>
            <img class="avatar" src="<?= e(url('avatar.php', ['id' => $user['id']])) ?>" alt="" width="58" height="58">
        <?php else: ?>
            <span class="avatar initials" aria-hidden="true"><?= e(mb_strtoupper(mb_substr($user['first_name'], 0, 1) . mb_substr($user['last_name'], 0, 1))) ?></span>
        <?php endif; ?>
        <div><h2>My account</h2><p><?= e($user['first_name'] . ' ' . $user['last_name']) ?></p></div>
    </div>
    <dl class="account-details">
        <div><dt>Username</dt><dd><?= e($user['username']) ?></dd></div>
        <div><dt>Email</dt><dd><?= e($user['email']) ?></dd></div>
        <div><dt>Phone</dt><dd><?= e($user['phone']) ?></dd></div>
        <div><dt>User type</dt><dd><?= e($user['role']) ?></dd></div>
        <div><dt>Status</dt><dd><?= e($user['status']) ?></dd></div>
    </dl>
    <?php if ($isAdmin): ?>
        <a href="<?= e(url('manage.php', ['module' => 'users', 'action' => 'edit', 'id' => $user['id']])) ?>">Edit account</a>
    <?php else: ?>
        <a href="index.php?page=academic-programs">Browse academic programs</a>
    <?php endif; ?>
</section>
<?php workspaceEnd(); ?>
