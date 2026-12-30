<?php
declare(strict_types=1);

require __DIR__ . '/../app/bootstrap.php';
require __DIR__ . '/../app/modules.php';
require __DIR__ . '/../app/academic-modules.php';
require __DIR__ . '/../app/academic-services.php';

requireAdmin($user);
$table = value($_GET, 'module');
$academicModules = academicModules();
$websiteContentModule = [
    'title' => 'Public website content',
    'singular' => 'content item',
    'description' => 'Edit the text used on the public pages. The key identifies where the text appears.',
    'fields' => static fn () => [
        'content_key' => field('Content key', 'text', 80),
        'content' => field('Website text', 'textarea', 2000, ['id' => 'website-copy-text']),
    ],
    'select' => 't.id, t.content_key, t.content',
    'from' => 'website_content t',
    'search' => ['t.content_key', 't.content'],
    'columns' => ['content_key' => 'Content key', 'content' => 'Website text'],
    'label' => 'content_key',
];
$module = (modules() + $academicModules + ['website_content' => $websiteContentModule])[$table] ?? null;
$action = value($_GET, 'action') ?: 'list';
$id = positiveId(value($_GET, 'id'));
if (!$module || !in_array($action, ['list', 'new', 'edit', 'delete', 'recovery'], true)) {
    notFound();
}
if ($action === 'recovery' && $table !== 'users') {
    notFound();
}
if (isset($academicModules[$table]) || $table === 'enrollments') {
    installAcademicServices();
}
if ($table === 'website_content') {
    websiteContent();
}

$record = null;
if (in_array($action, ['edit', 'delete', 'recovery'], true)) {
    if (!$id) {
        notFound();
    }
    $record = query("SELECT {$module['select']} FROM {$module['from']} WHERE t.id = ?", [$id])->fetch();
    if (!$record) {
        notFound();
    }
}
$listUrl = recordUrl($table);
$errors = [];
$isForm = in_array($action, ['new', 'edit'], true);
$fields = $isForm ? ($module['fields'])($action === 'edit') : [];
$formData = $action === 'edit'
    ? query("SELECT " . implode(', ', array_filter(array_keys($fields), static fn ($key) => !in_array($key, ['password', 'avatar'], true))) . " FROM $table WHERE id = ?", [$id])->fetch()
    : ($module['defaults'] ?? []);
if ($isForm && !$formData && $action === 'edit') {
    notFound();
}
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireCsrf();
    if ($action === 'list') {
        http_response_code(405);
        exit('Use a record form to submit changes.');
    }
    try {
        if ($action === 'recovery') {
            $_SESSION['admin_recovery'] = ['id' => $id, 'code' => issueRecoveryCode($id, (int) $user['id'])];
            redirect(recordUrl($table, 'edit', $id));
        }
        if ($action === 'delete') {
            if ($table === 'users') {
                manageUser('delete', [], $id, (int) $user['id']);
            } else {
                query("DELETE FROM $table WHERE id = ?", [$id]);
            }
            flash(ucfirst($module['singular']) . ' deleted.');
            redirect($listUrl);
        }
        [$formData, $errors] = formValues($fields, $_POST);
        $data = $formData;
        if ($table === 'website_content' && !isset($errors['content_key'])
            && !preg_match('/^[a-z][a-z0-9]*(?:[.-][a-z0-9]+)*$/D', $data['content_key'])) {
            $errors['content_key'] = 'Use lowercase letters, numbers, periods and hyphens.';
        }
        if ($table === 'website_content' && $data['content_key'] === 'university.email'
            && !filter_var($data['content'], FILTER_VALIDATE_EMAIL)) {
            $errors['content'] = 'Enter a valid university email address.';
        }
        if ($table === 'faculties' && $data['semester_fee'] === '') {
            $data['semester_fee'] = null;
        }
        $code = null;
        if ($table === 'users') {
            [$avatar, $avatarError] = uploadedAvatar();
            if ($avatarError) {
                $errors['avatar'] = $avatarError;
            }
            if (!$errors && $data['password'] !== '') {
                $data['password_hash'] = password_hash($data['password'], PASSWORD_DEFAULT);
            }
            unset($data['password']);
            $data += $avatar;
            if ($action === 'new' && !$errors) {
                $code = newRecoveryCode();
                $data['recovery_hash'] = recoveryHash($code);
            }
        }
        if (!$errors) {
            if ($table === 'users') {
                $savedId = manageUser($action, $data, $id, (int) $user['id']);
            } elseif ($table === 'enrollments') {
                $savedId = saveEnrollment($data, $id);
            } else {
                $savedId = saveRecord($table, $data, $id);
            }
            flash(ucfirst($module['singular']) . ($action === 'new' ? ' created.' : ' updated.'));
            if ($code) {
                $_SESSION['admin_recovery'] = ['id' => $savedId, 'code' => $code];
                redirect(recordUrl($table, 'edit', $savedId));
            }
            redirect($listUrl);
        }
    } catch (PDOException $exception) {
        $errors[] = databaseError($exception);
    } catch (DomainException $exception) {
        $errors[] = $exception->getMessage();
    }
}

workspaceStart($module['title'], $user, $table);
if ($action === 'list') {
    $q = mb_substr(value($_GET, 'q'), 0, 100);
    $parameters = [];
    $where = '';
    if ($q !== '') {
        $term = '%' . strtr($q, ['!' => '!!', '%' => '!%', '_' => '!_']) . '%';
        $conditions = array_map(static fn ($column) => "$column LIKE ? ESCAPE '!'", $module['search']);
        $where = ' WHERE ' . implode(' OR ', $conditions);
        $parameters = array_fill(0, count($conditions), $term);
    }
    $count = (int) query("SELECT COUNT(*) FROM {$module['from']}$where", $parameters)->fetchColumn();
    $pageCount = max(1, (int) ceil($count / 15));
    $page = min($pageCount, positiveId(value($_GET, 'page')) ?: 1);
    $offset = ($page - 1) * 15;
    $select = $module['select'];
    if ($table === 'faculties') {
        $select .= ', t.code AS faculty_code, t.semester_fee AS faculty_rate';
    }
    $rows = query("SELECT $select FROM {$module['from']}$where ORDER BY t.id DESC LIMIT 15 OFFSET $offset", $parameters)->fetchAll();
    ?>
    <div class="page-heading">
        <div><h1><?= e($module['title']) ?></h1><p><?= $table === 'faculties' ? 'View and set the tuition charged by each faculty per semester in USD.' : e($module['description']) ?></p></div>
        <div class="form-actions">
            <?php if ($table === 'pages'): ?><a class="button subtle" href="<?= e(recordUrl('website_content')) ?>">Edit public website text</a><?php endif; ?>
            <a class="button" href="<?= e(recordUrl($table, 'new')) ?>">+ Add <?= e($module['singular']) ?></a>
        </div>
    </div>
    <section class="card list-card">
        <form class="search" method="get">
            <input type="hidden" name="module" value="<?= e($table) ?>">
            <label for="q">Search <?= e(strtolower($module['title'])) ?></label>
            <input id="q" name="q" type="search" maxlength="100" value="<?= e($q) ?>" placeholder="Search records">
            <button class="button subtle small" type="submit">Search</button>
            <?php if ($q !== ''): ?><a href="<?= e($listUrl) ?>">Clear</a><?php endif; ?>
        </form>
        <?php if ($rows && $table === 'faculties'): ?>
            <div class="faculty-rate-list">
                <?php foreach ($rows as $row):
                    $name = $row[$module['label']];
                    $hasRate = $row['faculty_rate'] !== null;
                    $editLabel = $hasRate ? 'Edit semester fee' : 'Set semester fee';
                ?>
                    <article class="faculty-rate-card">
                        <div class="faculty-rate-title">
                            <span class="pill"><?= e($row['faculty_code']) ?></span>
                            <h2><?= e($name) ?></h2>
                        </div>
                        <dl class="faculty-rate-price">
                            <div>
                                <dt>Semester tuition (USD)</dt>
                                <dd class="<?= $hasRate ? 'faculty-rate-amount' : 'faculty-rate-unset' ?>"><?= $hasRate ? e(usd($row['faculty_rate'])) : 'Fee not set' ?></dd>
                            </div>
                        </dl>
                        <div class="faculty-rate-actions">
                            <a class="button small" href="<?= e(recordUrl($table, 'edit', (int) $row['id'])) ?>" aria-label="<?= e($editLabel . ' for ' . $name) ?>"><?= e($editLabel) ?></a>
                            <a class="danger-link" href="<?= e(recordUrl($table, 'delete', (int) $row['id'])) ?>" aria-label="<?= e('Delete ' . $name) ?>">Delete</a>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php elseif ($rows): ?>
        <div class="table-wrap" tabindex="0" role="region" aria-label="Records table">
            <table>
                <thead><tr>
                    <?php foreach ($module['columns'] as $label): ?><th scope="col"><?= e($label) ?></th><?php endforeach; ?>
                    <th scope="col">Actions</th>
                </tr></thead>
                <tbody>
                <?php foreach ($rows as $row): ?>
                    <tr>
                        <?php foreach ($module['columns'] as $column => $label): ?>
                            <td>
                                <?php if ($column === 'status'): ?>
                                    <span class="pill <?= in_array($row[$column], ['Active', 'Published', 'Enrolled', 'Completed'], true) ? 'good' : '' ?>"><?= e($row[$column]) ?></span>
                                <?php else: ?><?= e($row[$column]) ?><?php endif; ?>
                            </td>
                        <?php endforeach; ?>
                        <td class="row-actions">
                            <a href="<?= e(recordUrl($table, 'edit', (int) $row['id'])) ?>" aria-label="Edit <?= e($row[$module['label']]) ?>">Edit</a>
                            <?php if ($table !== 'users' || (int) $row['id'] !== (int) $user['id']): ?>
                                <a class="danger-link" href="<?= e(recordUrl($table, 'delete', (int) $row['id'])) ?>" aria-label="Delete <?= e($row[$module['label']]) ?>">Delete</a>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php else: ?><p class="empty"><?= $q === '' ? 'No records yet.' : 'No records match your search.' ?></p><?php endif; ?>
        <div class="pagination">
            <span><?= e($count) ?> <?= $count === 1 ? 'record' : 'records' ?> · Page <?= e($page) ?> of <?= e($pageCount) ?></span>
            <?php if ($page > 1): ?><a href="<?= e(url('manage.php', ['module' => $table, 'q' => $q, 'page' => $page - 1])) ?>">Previous</a><?php endif; ?>
            <?php if ($page < $pageCount): ?><a href="<?= e(url('manage.php', ['module' => $table, 'q' => $q, 'page' => $page + 1])) ?>">Next</a><?php endif; ?>
        </div>
    </section>
    <?php
} elseif ($isForm) {
    $heading = ($id ? 'Edit ' : 'Add ') . $module['singular'];
    ?>
    <div class="page-heading"><div><a class="back" href="<?= e($listUrl) ?>">← <?= e($module['title']) ?></a><h1><?= e($heading) ?></h1></div></div>
    <div class="card edit-card">
        <?php
        showErrors($errors);
        if ($table === 'users' && isset($_SESSION['admin_recovery']) && $_SESSION['admin_recovery']['id'] === $id) {
            showRecovery($_SESSION['admin_recovery']['code']);
            unset($_SESSION['admin_recovery']);
        }
        ?>
        <form method="post" enctype="multipart/form-data">
            <?= csrfField() ?>
            <div class="form-grid">
                <?php if ($table === 'users'): ?>
                    <div class="field"><label for="auto-id">User ID</label><input id="auto-id" value="<?= $id ? e($id) : 'Assigned on save' ?>" readonly></div>
                <?php endif; ?>
                <?php showFields($fields, $formData, $errors); ?>
            </div>
            <div class="form-actions">
                <button class="button" type="submit"><?= $id ? 'Save changes' : 'Create ' . e($module['singular']) ?></button>
                <button class="button subtle" type="reset">Reset form</button>
                <a href="<?= e($listUrl) ?>">Cancel</a>
            </div>
        </form>
        <?php if ($table === 'users' && $id): ?>
            <p class="recovery-link"><a href="<?= e(recordUrl($table, 'recovery', $id)) ?>">Issue a new recovery code</a></p>
        <?php endif; ?>
    </div>
    <?php
} else {
    $deleting = $action === 'delete';
    $title = $deleting ? 'Delete ' . $module['singular'] : 'Issue recovery code';
    ?>
    <div class="page-heading"><h1><?= e($title) ?></h1></div>
    <div class="card edit-card">
        <?php showErrors($errors); ?>
        <p><strong><?= e($record[$module['label']]) ?></strong></p>
        <p><?= $deleting ? 'Deleting this record is permanent.' : 'This replaces the previous recovery code. Share the new code privately with the account owner.' ?></p>
        <form method="post" class="form-actions">
            <?= csrfField() ?>
            <button class="button <?= $deleting ? 'danger' : '' ?>" type="submit"><?= $deleting ? 'Delete record' : 'Issue code' ?></button>
            <a href="<?= e($deleting ? $listUrl : recordUrl($table, 'edit', $id)) ?>">Cancel</a>
        </form>
    </div>
    <?php
}
workspaceEnd();
