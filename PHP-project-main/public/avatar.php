<?php
declare(strict_types=1);

require __DIR__ . '/../app/bootstrap.php';

$id = positiveId(value($_GET, 'id'));
if (!$user || !$id || ($user['role'] !== 'Admin' && $id !== (int) $user['id'])) {
    http_response_code(404);
    exit;
}

$image = query('SELECT avatar, avatar_mime FROM users WHERE id = ?', [$id])->fetch();
if (!$image || !$image['avatar']) {
    http_response_code(404);
    exit;
}

header('Content-Type: ' . $image['avatar_mime']);
echo $image['avatar'];
