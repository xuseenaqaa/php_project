<?php
declare(strict_types=1);

require __DIR__ . '/../app/bootstrap.php';
require __DIR__ . '/../app/academic-services.php';

$websiteContent = websiteContent();
$copy = static fn (string $key): string => e($websiteContent[$key] ?? '');
require __DIR__ . '/../app/faculty-photos.php';

$slug = value($_GET, 'page') ?: 'home';
$pages = query("SELECT slug, title FROM pages WHERE status = 'Published' ORDER BY slug <> 'home', id")->fetchAll();
$page = query("SELECT title, summary, body FROM pages WHERE slug = ? AND status = 'Published'", [$slug])->fetch();
if (!$page && $slug !== 'home') {
    notFound();
}
$page = $page ?: ['title' => APP_NAME, 'summary' => '', 'body' => ''];

$links = array_column($pages, 'title', 'slug');
$programsUrl = isset($links['academic-programs']) ? publicUrl('academic-programs') : null;
$registrationUrl = isset($links['student-registration']) ? publicUrl('student-registration') : null;
$destination = $user ? 'dashboard.php' : 'login.php';
$destinationLabel = $user ? 'Open dashboard' : 'Sign in to the portal';
$departments = in_array($slug, ['home', 'academic-programs'], true)
    ? query('SELECT id, code, name FROM departments ORDER BY name')->fetchAll()
    : [];
$catalog = [];
if ($slug === 'academic-programs') {
    foreach (query('SELECT code, title, credits, department_id FROM courses ORDER BY title') as $course) {
        $catalog[$course['department_id']][] = $course;
    }
}
$paragraphs = preg_split('/\R{2,}/', trim($page['body']), -1, PREG_SPLIT_NO_EMPTY);
$campus = 'assets/just-campus.jpg';
$isDetailPage = in_array($slug, ['academic-programs', 'student-registration', 'about'], true);
$departmentPhotos = ['BUS' => 'business', 'CS' => 'computing', 'IT' => 'technology'];

function publicUrl(string $slug): string
{
    return $slug === 'home' ? 'index.php' : url('index.php', ['page' => $slug]);
}

function portalLink(string $destination, string $label, string $class = 'button'): void
{
    echo '<a class="' . e($class) . '" href="' . e($destination) . '">' . e($label) . ' <span aria-hidden="true">&#8599;</span></a>';
}

?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($slug === 'home' ? 'Home' : $page['title']) ?> | <?= APP_NAME ?></title>
    <link rel="stylesheet" href="style.css">
    <link rel="stylesheet" href="portal-theme.css">
    <link rel="stylesheet" href="faculty-photos.css">
    <?php if ($isDetailPage): ?><link rel="stylesheet" href="portal-subpages.css"><?php endif; ?>
    <script src="app.js" defer></script>
</head>
<body class="portal-public<?= $isDetailPage ? ' public-detail' : '' ?>"<?= $user ? ' data-session-seconds="' . max(0, IDLE_SECONDS - (time() - $_SESSION['seen'])) . '"' : '' ?>>
<a class="skip" href="#content">Skip to content</a>
<header class="public-header">
    <div class="shell public-header-inner">
        <a class="brand" href="index.php" aria-label="Jamhuriya Student Portal home">
            <span class="brand-icon" aria-hidden="true">J</span>
            <span>Jamhuriya<span class="brand-sub">Student Portal</span></span>
        </a>
        <nav class="public-nav" aria-label="Main navigation">
            <?php foreach ($links as $key => $title): ?>
                <a href="<?= e(publicUrl($key)) ?>"<?= $slug === $key ? ' aria-current="page"' : '' ?>><?= e($key === 'home' ? 'Home' : $title) ?></a>
            <?php endforeach; ?>
        </nav>
        <?php portalLink($destination, $user ? 'Dashboard' : 'Sign in', 'button small public-signin'); ?>
    </div>
</header>
<main id="content" tabindex="-1">
    <?php if ($slug === 'home'): ?>
        <section class="shell campus-hero" aria-labelledby="campus-title">
            <div class="campus-copy">
                <p class="site-kicker"><?= $copy('university.name') ?></p>
                <h1 id="campus-title"><?= e($page['title']) ?></h1>
                <?php if ($page['summary'] !== ''): ?><p class="public-summary"><?= e($page['summary']) ?></p><?php endif; ?>
                <div class="public-actions">
                    <?php portalLink($destination, $destinationLabel); ?>
                    <?php if ($programsUrl): ?><a class="text-action" href="<?= e($programsUrl) ?>">Explore programs <span aria-hidden="true">&#8594;</span></a><?php endif; ?>
                </div>
            </div>
            <figure class="campus-media">
                <div class="campus-context" aria-hidden="true"><span>JUST</span><small><?= $copy('university.location') ?></small></div>
                <img src="<?= e($campus) ?>" alt="" width="1200" height="675" fetchpriority="high" referrerpolicy="no-referrer">
                <figcaption><a href="https://www.just.edu.so/">Campus photo &middot; JUST</a></figcaption>
            </figure>
        </section>
        <div class="shell campus-directory">
        <aside class="access-strip campus-sidebar" aria-label="Student services">
            <?php if ($programsUrl): ?>
                <a href="<?= e($programsUrl) ?>"><strong>Academic directory</strong><span><?= $copy('home.directory') ?></span><b aria-hidden="true">&#8594;</b></a>
            <?php endif; ?>
            <?php if ($registrationUrl): ?>
                <a href="<?= e($registrationUrl) ?>"><strong>Student registration</strong><span><?= $copy('home.registration') ?></span><b aria-hidden="true">&#8594;</b></a>
            <?php endif; ?>
            <a href="<?= $user ? 'dashboard.php#account' : 'forgot-password.php' ?>"><strong><?= $user ? 'My account' : 'Recover access' ?></strong><span><?= $copy($user ? 'home.account' : 'home.recovery') ?></span><b aria-hidden="true">&#8594;</b></a>
        </aside>
        <div class="campus-main">
        <?php if ($departments): ?>
            <section class="academic-preview">
                <div class="public-section-heading">
                    <h2>Academic departments</h2>
                    <?php if ($programsUrl): ?><a class="text-action" href="<?= e($programsUrl) ?>">View academic directory <span aria-hidden="true">&#8594;</span></a><?php endif; ?>
                </div>
                <div class="public-departments">
                    <?php foreach ($departments as $department): ?>
                        <article class="department-tile">
                            <?php $photo = $departmentPhotos[strtoupper($department['code'])] ?? null; ?>
                            <div class="campus-photo<?= $photo ? ' campus-photo--' . e($photo) : '' ?>">
                                <img src="<?= $photo ? 'assets/faculty-scenes.php' : e($campus) ?>" alt="" loading="lazy" decoding="async">
                            </div>
                            <?php showFacultyPhoto($department['code']); ?>
                            <span class="department-code"><?= e($department['code']) ?></span>
                            <h3><?= e($department['name']) ?></h3>
                            <?php if ($programsUrl): ?><a href="<?= e($programsUrl . '#department-' . $department['id']) ?>">View courses <span aria-hidden="true">&#8594;</span></a><?php endif; ?>
                        </article>
                    <?php endforeach; ?>
                </div>
            </section>
        <?php endif; ?>
        <?php if ($paragraphs): ?>
            <section class="home-notes">
                <h2>About the portal</h2>
                <div><?php foreach ($paragraphs as $paragraph): ?><p><?= nl2br(e($paragraph)) ?></p><?php endforeach; ?></div>
            </section>
        <?php endif; ?>
        </div>
        </div>
    <?php elseif ($isDetailPage): ?>
        <?php require __DIR__ . '/../app/public-details.php'; ?>
    <?php else: ?>
        <section class="public-page-header">
            <div class="shell">
                <nav class="public-breadcrumb" aria-label="Breadcrumb"><a href="index.php">Home</a><span aria-hidden="true">/</span><span aria-current="page"><?= e($page['title']) ?></span></nav>
                <h1><?= e($page['title']) ?></h1>
                <?php if ($page['summary'] !== ''): ?><p class="public-summary"><?= e($page['summary']) ?></p><?php endif; ?>
            </div>
        </section>
        <div class="shell public-page-content">
            <article class="public-reading">
                <?php foreach ($paragraphs as $paragraph): ?><p><?= nl2br(e($paragraph)) ?></p><?php endforeach; ?>
            </article>
        </div>
    <?php endif; ?>
</main>
<footer class="public-footer">
    <div class="shell public-footer-inner">
        <div>
            <a class="footer-title" href="index.php">Jamhuriya Student Portal</a>
            <p><?= $copy('university.name') ?></p>
        </div>
        <nav aria-label="Footer navigation">
            <?php if ($programsUrl): ?><a href="<?= e($programsUrl) ?>">Academic Programs</a><?php endif; ?>
            <?php if ($registrationUrl): ?><a href="<?= e($registrationUrl) ?>">Student Registration</a><?php endif; ?>
            <a href="https://www.just.edu.so/">University website <span aria-hidden="true">&#8599;</span></a>
        </nav>
    </div>
    <div class="shell public-footer-note">University Student Management System</div>
</footer>
</body>
</html>
