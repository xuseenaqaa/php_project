<?php
declare(strict_types=1);

const APP_NAME = 'University Student Management System';

function layoutStart(string $title, ?array $user = null, bool $workspace = false): void
{
    $file = basename($_SERVER['SCRIPT_NAME'] ?? '');
    $path = $workspace ? 'dashboard.php' : 'index.php';
    ?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($title) ?> | <?= APP_NAME ?></title>
    <link rel="stylesheet" href="style.css">
    <link rel="stylesheet" href="portal-theme.css">
    <script src="app.js" defer></script>
</head>
<body class="portal-app<?= $workspace ? ' portal-workspace' : ' portal-auth' ?>"<?= $user ? ' data-session-seconds="' . (IDLE_SECONDS - (time() - $_SESSION['seen'])) . '"' : '' ?>>
<a class="skip" href="#content">Skip to content</a>
<header class="masthead">
    <div class="shell mast-inner">
        <a class="brand" href="<?= $path ?>">
            <span class="brand-icon" aria-hidden="true">J</span>
            <span>Jamhuriya<span class="brand-sub">Student Portal</span></span>
        </a>
        <nav class="top-nav" aria-label="Primary navigation">
            <?php if ($workspace): ?>
                <a href="index.php">Public website</a>
                <a href="dashboard.php#account"><?= e($user['first_name']) ?></a>
                <form action="logout.php" method="post">
                    <?= csrfField() ?><button class="button subtle small" type="submit">Sign out</button>
                </form>
            <?php else: ?>
                <a href="index.php"<?= $file === 'index.php' ? ' aria-current="page"' : '' ?>>Home</a>
                <?php if ($user): ?>
                    <a class="button small" href="dashboard.php">Dashboard</a>
                <?php else: ?>
                    <a href="login.php">Sign in</a>
                    <a class="button small" href="register.php">Create account</a>
                <?php endif; ?>
            <?php endif; ?>
        </nav>
    </div>
</header>
<div id="content" tabindex="-1">
    <?php
    if (isset($_SESSION['flash'])) {
        $message = $_SESSION['flash'];
        unset($_SESSION['flash']);
        echo '<div class="shell"><p class="alert ' . e($message['type']) . '" role="status">' . e($message['message']) . '</p></div>';
    }
}

function layoutEnd(): void
{
    ?>
</div>
<footer class="footer">
    <div class="shell footer-inner">
        <span><?= APP_NAME ?></span>
        <span>Jamhuriya University of Science &amp; Technology</span>
    </div>
</footer>
</body>
</html>
    <?php
}

function workspaceStart(string $title, array $user, string $active = 'dashboard'): void
{
    layoutStart($title, $user, true);
    $links = [
        'dashboard' => ['Overview', 'dashboard.php'],
        'students' => ['Students', 'manage.php?module=students'],
        'departments' => ['Departments', 'manage.php?module=departments'],
        'faculties' => ['Faculties and fees', 'manage.php?module=faculties'],
        'faculty_departments' => ['Faculty departments', 'manage.php?module=faculty_departments'],
        'courses' => ['Courses', 'manage.php?module=courses'],
        'lecturers' => ['Lecturers', 'manage.php?module=lecturers'],
        'lecturer_courses' => ['Lecturer subjects', 'manage.php?module=lecturer_courses'],
        'enrollments' => ['Enrollments', 'manage.php?module=enrollments'],
        'fees' => ['Tuition and payments', 'fees.php'],
        'attendance' => ['Attendance', 'attendance.php'],
        'teacher_accounts' => ['Teacher attendance access', 'teacher-accounts.php'],
        'student_accounts' => ['Student record links', 'manage.php?module=student_accounts'],
        'users' => ['User accounts', 'manage.php?module=users'],
        'pages' => ['Website pages', 'manage.php?module=pages'],
    ];
    ?>
<div class="shell workspace">
    <aside class="side-panel">
        <span class="eyebrow"><?= $user['role'] === 'Admin' ? 'Administration' : 'Student portal' ?></span>
        <nav aria-label="Dashboard navigation">
            <?php foreach ($links as $key => [$label, $href]): ?>
                <?php if ($user['role'] !== 'Admin' && !in_array($key, ['dashboard', 'fees', 'attendance'], true)) continue; ?>
                <a href="<?= e($href) ?>"<?= $active === $key ? ' aria-current="page"' : '' ?>><?= e($label) ?></a>
            <?php endforeach; ?>
        </nav>
    </aside>
    <main class="workspace-main">
    <?php
}

function workspaceEnd(): void
{
    echo '</main></div>';
    layoutEnd();
}

function authStart(string $title, string $subtitle): void
{
    layoutStart($title);
    ?>
<main class="shell auth-shell">
    <section class="auth-side">
        <span class="eyebrow">Jamhuriya Student Portal</span>
        <h1><?= e($title) ?></h1>
        <p><?= e($subtitle) ?></p>
    </section>
    <section class="auth-form">
    <?php
}

function authEnd(): void
{
    echo '</section></main>';
    layoutEnd();
}

function showRecovery(string $code): void
{
    echo '<div class="recovery"><h2>Save your recovery code</h2>';
    echo '<p>Keep this code somewhere private. It is shown once and is needed to reset your password.</p>';
    echo '<code>' . e($code) . '</code></div>';
}
