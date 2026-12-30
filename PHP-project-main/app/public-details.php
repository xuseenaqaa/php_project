<?php
declare(strict_types=1);

$knownDepartments = array_column($departments, 'name', 'code');
$filter = $slug === 'academic-programs' ? value($_GET, 'department') : '';
$filter = isset($knownDepartments[$filter]) ? $filter : '';
$keyword = $slug === 'academic-programs' ? mb_substr(value($_GET, 'q'), 0, 100) : '';
$courseCount = array_sum(array_map('count', $catalog));
$results = [];
foreach ($departments as $department) {
    if ($filter !== '' && $department['code'] !== $filter) {
        continue;
    }
    $courses = $catalog[$department['id']] ?? [];
    if ($keyword !== '') {
        $courses = array_filter($courses, static function (array $course) use ($keyword, $department): bool {
            return mb_stripos($course['title'] . ' ' . $course['code'] . ' ' . $department['name'], $keyword) !== false;
        });
        if (!$courses) {
            continue;
        }
    }
    $results[] = ['department' => $department, 'courses' => $courses];
}
?>

<section class="shell public-page-header detail-heading" aria-labelledby="detail-page-title">
    <div class="detail-heading-inner">
        <div class="detail-heading-copy">
            <nav class="public-breadcrumb" aria-label="Breadcrumb">
                <a href="index.php">Home</a><span aria-hidden="true">/</span><span aria-current="page"><?= e($page['title']) ?></span>
            </nav>
            <h1 id="detail-page-title"><?= e($page['title']) ?></h1>
            <?php if ($page['summary'] !== ''): ?><p class="public-summary"><?= e($page['summary']) ?></p><?php endif; ?>
            <?php if ($slug === 'academic-programs'): ?>
                <dl class="directory-totals">
                    <div><dt>Departments</dt><dd><?= e(count($departments)) ?></dd></div>
                    <div><dt>Courses</dt><dd><?= e($courseCount) ?></dd></div>
                </dl>
            <?php endif; ?>
        </div>
        <?php if ($slug === 'about'): ?>
            <figure class="detail-hero-media detail-campus-media">
                <img src="<?= e($campus) ?>" alt="Jamhuriya University campus" width="1200" height="675" fetchpriority="high">
                <figcaption><a href="https://www.just.edu.so/">Jamhuriya University campus</a></figcaption>
            </figure>
        <?php else: ?>
            <div class="detail-hero-media detail-student-media<?= $slug === 'student-registration' ? ' detail-registration-media' : '' ?>" aria-hidden="true">
                <img src="assets/portal-student-life.jpg" alt="" width="1536" height="1024" fetchpriority="high">
            </div>
        <?php endif; ?>
    </div>
</section>

<?php if ($slug === 'academic-programs'): ?>
    <?php
    $faculties = [];
    try {
        $faculties = query('SELECT code, name FROM faculties ORDER BY name')->fetchAll();
    } catch (PDOException $exception) {
        if ((int) ($exception->errorInfo[1] ?? 0) !== 1146) {
            throw $exception;
        }
    }
    $facultyPhotos = ['BUSINESS' => 'business', 'COMPUTING' => 'computing'];
    ?>
    <?php if ($faculties && $keyword === '' && $filter === ''): ?>
        <section class="shell academic-faculties" aria-labelledby="faculties-title">
            <h2 id="faculties-title">Faculties</h2>
            <div class="faculty-grid">
                <?php foreach ($faculties as $faculty): ?>
                    <?php $photo = $facultyPhotos[strtoupper($faculty['code'])] ?? null; ?>
                    <article class="faculty-summary">
                        <div class="campus-photo<?= $photo ? ' campus-photo--' . e($photo) : '' ?>">
                            <img src="<?= $photo ? 'assets/faculty-scenes.php' : e($campus) ?>" alt="" loading="lazy" decoding="async">
                        </div>
                        <h3><?= e($faculty['name']) ?></h3>
                    </article>
                <?php endforeach; ?>
            </div>
        </section>
    <?php endif; ?>
    <div class="shell detail-content directory-layout">
        <aside class="directory-aside" aria-labelledby="directory-filter-title">
            <h2 id="directory-filter-title">Find a course</h2>
            <form action="index.php" method="get" class="directory-filter">
                <input type="hidden" name="page" value="academic-programs">
                <label for="course-query">Course name or code</label>
                <input type="search" id="course-query" name="q" value="<?= e($keyword) ?>" maxlength="100" placeholder="e.g. CS101">
                <label for="department-filter">Department</label>
                <select id="department-filter" name="department">
                    <option value="">All departments</option>
                    <?php foreach ($knownDepartments as $code => $name): ?>
                        <option value="<?= e($code) ?>"<?= $filter === $code ? ' selected' : '' ?>><?= e($name) ?></option>
                    <?php endforeach; ?>
                </select>
                <button class="button" type="submit">Search courses</button>
                <?php if ($filter !== '' || $keyword !== ''): ?><a href="<?= e(publicUrl('academic-programs')) ?>">Clear filters</a><?php endif; ?>
            </form>
            <?php if ($paragraphs): ?>
                <details class="detail-notes">
                    <summary>About the directory</summary>
                    <?php foreach ($paragraphs as $paragraph): ?><p><?= nl2br(e($paragraph)) ?></p><?php endforeach; ?>
                </details>
            <?php endif; ?>
        </aside>

        <section class="directory-results" aria-labelledby="directory-results-title">
            <div class="directory-results-header">
                <h2 id="directory-results-title"><?= $filter !== '' || $keyword !== '' ? 'Search results' : 'Course directory' ?></h2>
                <span><?= e(count($results)) ?> <?= count($results) === 1 ? 'department' : 'departments' ?></span>
            </div>
            <?php if (!$results): ?>
                <p class="catalog-empty detail-empty"><?= $departments ? 'No courses match this search. Try another name or code.' : 'No departments are currently listed.' ?></p>
            <?php endif; ?>
            <?php foreach ($results as $result): ?>
                <?php $department = $result['department']; ?>
                <article class="catalog-card detail-catalog" id="department-<?= e($department['id']) ?>">
                    <?php showFacultyPhoto($department['code']); ?>
                    <header class="catalog-heading">
                        <span class="department-code"><?= e($department['code']) ?></span>
                        <h3><?= e($department['name']) ?></h3>
                    </header>
                    <?php if ($result['courses']): ?>
                        <table class="detail-course-table">
                            <thead><tr><th scope="col">Course</th><th scope="col">Credits</th></tr></thead>
                            <tbody>
                            <?php foreach ($result['courses'] as $course): ?>
                                <tr>
                                    <td><strong><?= e($course['title']) ?></strong><small><?= e($course['code']) ?></small></td>
                                    <td><?= e($course['credits']) ?></td>
                                </tr>
                            <?php endforeach; ?>
                            </tbody>
                        </table>
                    <?php else: ?>
                        <p class="catalog-empty">No courses listed for this department.</p>
                    <?php endif; ?>
                </article>
            <?php endforeach; ?>
        </section>
    </div>
<?php elseif ($slug === 'student-registration'): ?>
    <div class="shell detail-content">
        <section class="detail-access" aria-label="Portal account">
            <div>
                <h2><?= $user ? 'Your portal account' : 'Request a portal account' ?></h2>
                <p><?= $copy($user ? 'registration.account' : 'registration.request') ?></p>
            </div>
            <div class="detail-access-actions">
                <?php portalLink($user ? 'dashboard.php' : 'register.php', $user ? 'Open dashboard' : 'Create account'); ?>
                <?php if (!$user): ?><a class="text-action" href="login.php">Already registered? Sign in</a><?php endif; ?>
            </div>
        </section>
        <section class="registration-guide" aria-labelledby="registration-guide-title">
            <h2 id="registration-guide-title">How to get started</h2>
            <ol class="detail-process">
                <?php for ($step = 1; $step <= 3; $step++): ?>
                    <li><div><h3><?= $copy('registration.step' . $step . '-title') ?></h3>
                        <p><?= $copy('registration.step' . $step . '-text') ?></p></div></li>
                <?php endfor; ?>
            </ol>
        </section>
        <?php if ($paragraphs): ?>
            <details class="detail-notes">
                <summary>Registration notes</summary>
                <?php foreach ($paragraphs as $paragraph): ?><p><?= nl2br(e($paragraph)) ?></p><?php endforeach; ?>
            </details>
        <?php endif; ?>
    </div>
<?php else: ?>
    <div class="shell detail-content detail-about-layout">
        <section class="detail-about" aria-labelledby="portal-purpose-title">
            <h2 id="portal-purpose-title">What the portal is for</h2>
            <div class="public-reading">
                <?php foreach ($paragraphs as $paragraph): ?><p><?= nl2br(e($paragraph)) ?></p><?php endforeach; ?>
            </div>
            <div class="about-links">
                <?php if ($programsUrl): ?>
                    <a href="<?= e($programsUrl) ?>"><strong>Explore academic programs</strong><span><?= $copy('about.programs') ?></span><b aria-hidden="true">&#8594;</b></a>
                <?php endif; ?>
                <?php if ($registrationUrl): ?>
                    <a href="<?= e($registrationUrl) ?>"><strong>Get portal access</strong><span><?= $copy('about.registration') ?></span><b aria-hidden="true">&#8594;</b></a>
                <?php endif; ?>
                <a href="<?= e($user ? 'dashboard.php' : 'login.php') ?>"><strong><?= $user ? 'Open your dashboard' : 'Sign in to your account' ?></strong><span><?= $copy('about.account') ?></span><b aria-hidden="true">&#8594;</b></a>
            </div>
        </section>
        <aside class="detail-contact" aria-labelledby="university-contact-title">
            <h2 id="university-contact-title">University contact</h2>
            <address>
                <strong><?= $copy('university.name') ?></strong>
                <span><?= $copy('university.location') ?></span>
                <?php if (filter_var($websiteContent['university.email'] ?? '', FILTER_VALIDATE_EMAIL)): ?>
                    <a href="mailto:<?= $copy('university.email') ?>"><?= $copy('university.email') ?></a>
                <?php endif; ?>
            </address>
            <a class="text-action" href="https://www.just.edu.so/">Visit the university website <span aria-hidden="true">&#8599;</span></a>
        </aside>
    </div>
<?php endif; ?>
