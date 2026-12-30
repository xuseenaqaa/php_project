<?php
declare(strict_types=1);

const IDLE_SECONDS = 300;
const REMEMBER_COOKIE = 'usms_remember';
const DUMMY_HASH = '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2uheWG/igi.';

function cookieOptions(): array
{
    return [
        'path' => str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/')) ?: '/',
        'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
        'httponly' => true,
        'samesite' => 'Lax',
    ];
}

function rememberParts(): array
{
    $cookie = value($_COOKIE, REMEMBER_COOKIE);
    if (preg_match('/\A([a-f0-9]{24})\.([a-f0-9]{64})\z/', $cookie, $matches)) {
        return [$matches[1], $matches[2]];
    }

    return ['', ''];
}

function forgetBrowser(): void
{
    [$selector, $verifier] = rememberParts();
    if ($selector !== '') {
        query('DELETE FROM remember_tokens WHERE selector = ? AND verifier_hash = ?', [$selector, hash('sha256', $verifier)]);
    }
    if (isset($_COOKIE[REMEMBER_COOKIE])) {
        setcookie(REMEMBER_COOKIE, '', cookieOptions() + ['expires' => time() - 3600]);
        unset($_COOKIE[REMEMBER_COOKIE]);
    }
}

function endLogin(): void
{
    forgetBrowser();
    $_SESSION = [];
    setcookie(session_name(), '', cookieOptions() + ['expires' => time() - 3600]);
    session_destroy();
}

function startLogin(array $user, bool $remember): void
{
    forgetBrowser();
    session_regenerate_id(true);
    $_SESSION = [
        'user_id' => (int) $user['id'],
        'version' => (int) $user['session_version'],
        'seen' => time(),
    ];

    if ($remember) {
        $selector = bin2hex(random_bytes(12));
        $verifier = bin2hex(random_bytes(32));
        query('DELETE FROM remember_tokens WHERE idle_until <= ?', [time()]);
        query('INSERT INTO remember_tokens (selector, verifier_hash, user_id, session_version, idle_until) VALUES (?, ?, ?, ?, ?)', [
            $selector, hash('sha256', $verifier), $user['id'], $user['session_version'], time() + IDLE_SECONDS,
        ]);
        setcookie(REMEMBER_COOKIE, "$selector.$verifier", cookieOptions() + ['expires' => time() + 14 * 86400]);
    }
}

function resolveUser(bool $countActivity = true): ?array
{
    $now = time();
    $id = $_SESSION['user_id'] ?? 0;
    if ($id) {
        if ($now - $_SESSION['seen'] >= IDLE_SECONDS) {
            endLogin();
            $GLOBALS['sessionExpired'] = true;

            return null;
        }
        $user = query(
            'SELECT id, first_name, last_name, username, email, phone, sex, role, status, session_version, avatar_mime FROM users WHERE id = ?',
            [$id]
        )->fetch();
        if (!$user || $user['status'] !== 'Active' || (int) $user['session_version'] !== $_SESSION['version']) {
            endLogin();
            $GLOBALS['sessionExpired'] = true;

            return null;
        }
        if ($countActivity) {
            $_SESSION['seen'] = $now;
            [$selector, $verifier] = rememberParts();
            if ($selector !== '') {
                query('UPDATE remember_tokens SET idle_until = ? WHERE selector = ? AND verifier_hash = ? AND user_id = ? AND idle_until > ?', [
                    $now + IDLE_SECONDS, $selector, hash('sha256', $verifier), $id, $now,
                ]);
            }
        }

        return $user;
    }

    [$selector, $verifier] = rememberParts();
    if ($selector === '' || !$countActivity) {
        return null;
    }
    $token = query('SELECT user_id, session_version, idle_until, verifier_hash FROM remember_tokens WHERE selector = ?', [$selector])->fetch();
    if (!$token || !hash_equals($token['verifier_hash'], hash('sha256', $verifier)) || (int) $token['idle_until'] <= $now) {
        forgetBrowser();
        $GLOBALS['sessionExpired'] = true;

        return null;
    }
    $claimed = query('DELETE FROM remember_tokens WHERE selector = ? AND verifier_hash = ? AND idle_until > ?', [
        $selector, $token['verifier_hash'], $now,
    ])->rowCount();
    if ($claimed !== 1) {
        return null;
    }
    $user = query(
        'SELECT id, first_name, last_name, username, email, phone, sex, role, status, session_version, avatar_mime FROM users WHERE id = ? AND status = ? AND session_version = ?',
        [$token['user_id'], 'Active', $token['session_version']]
    )->fetch();
    if (!$user) {
        forgetBrowser();

        return null;
    }
    startLogin($user, true);

    return $user;
}

function requireLogin(?array $user): void
{
    if (!$user) {
        redirect(url('login.php', !empty($GLOBALS['sessionExpired']) ? ['expired' => 1] : []));
    }
}

function requireAdmin(?array $user): void
{
    requireLogin($user);
    if ($user['role'] !== 'Admin') {
        http_response_code(403);
        layoutStart('Access restricted', $user);
        echo '<main class="shell standalone"><h1>Access restricted</h1><p>This page requires an administrator account.</p><a href="dashboard.php">Back to dashboard</a></main>';
        layoutEnd();
        exit;
    }
}

function allowAuthAttempt(string $action): bool
{
    $now = time();
    $bucket = hash('sha256', $action . '|' . ($_SERVER['REMOTE_ADDR'] ?? 'local'));
    query('DELETE FROM auth_limits WHERE expires_at <= ?', [$now]);
    query('INSERT INTO auth_limits (bucket, attempts, expires_at) VALUES (?, 1, ?)
        ON DUPLICATE KEY UPDATE attempts = LEAST(attempts + 1, 11)', [$bucket, $now + 300]);

    return (int) query('SELECT attempts FROM auth_limits WHERE bucket = ?', [$bucket])->fetchColumn() <= 10;
}

function newRecoveryCode(): string
{
    return strtoupper(implode('-', str_split(bin2hex(random_bytes(16)), 8)));
}

function recoveryHash(string $code): string
{
    return hash('sha256', strtoupper(str_replace('-', '', trim($code))));
}
