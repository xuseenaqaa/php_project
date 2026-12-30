<?php
declare(strict_types=1);

require __DIR__ . '/../app/bootstrap.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    header('Allow: POST');
    exit('Use the Sign out button to end your session.');
}
requireLogin($user);
requireCsrf();
endLogin();
redirect('login.php?signedout=1');
