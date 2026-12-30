<?php
declare(strict_types=1);

require __DIR__ . '/../app/bootstrap.php';

header('Content-Type: application/json; charset=utf-8');
echo json_encode([
    'active' => $user !== null,
    'seconds' => $user ? max(0, IDLE_SECONDS - (time() - $_SESSION['seen'])) : 0,
], JSON_THROW_ON_ERROR);
