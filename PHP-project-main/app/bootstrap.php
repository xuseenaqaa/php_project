<?php
declare(strict_types=1);

require_once __DIR__ . '/helpers.php';
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/forms.php';
require_once __DIR__ . '/views.php';

header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: same-origin');
header("Content-Security-Policy: default-src 'self'; frame-ancestors 'none'; base-uri 'none'; form-action 'self'");

session_name('usms_session');
session_set_cookie_params(cookieOptions() + ['lifetime' => 0]);
session_start(['use_strict_mode' => 1, 'use_only_cookies' => 1]);

set_exception_handler(static function (Throwable $exception): void {
    error_log((string) $exception);
    http_response_code(500);
    echo 'The portal is unavailable. Check the database setup in README.md or contact the administrator.';
});

$user = resolveUser(!in_array(basename($_SERVER['SCRIPT_NAME']), ['session-status.php', 'avatar.php'], true));

if (session_status() !== PHP_SESSION_ACTIVE && basename($_SERVER['SCRIPT_NAME']) !== 'session-status.php') {
    unset($_COOKIE[session_name()]);
    session_id('');
    session_start(['use_strict_mode' => 1, 'use_only_cookies' => 1]);
}
