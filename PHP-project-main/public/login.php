<?php
declare(strict_types=1);

require __DIR__ . '/../app/bootstrap.php';
if ($user) {
    redirect('dashboard.php');
}
$username = '';
$error = '';
$remember = false;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireCsrf();
    $username = strtolower(value($_POST, 'username'));
    $password = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';
    $remember = value($_POST, 'remember') === '1';
    if (!preg_match('/\A[a-z0-9][a-z0-9._-]{2,31}\z/', $username) || $password === '' || strlen($password) > 72 || str_contains($password, "\0")) {
        $error = 'Enter a valid username and password.';
    } elseif (!allowAuthAttempt('login')) {
        $error = 'Too many attempts. Try again in five minutes.';
    } else {
        $account = query('SELECT id, password_hash, status, session_version FROM users WHERE username = ?', [$username])->fetch();
        $verified = password_verify($password, $account['password_hash'] ?? DUMMY_HASH);
        if ($account && $verified && $account['status'] === 'Active') {
            startLogin($account, $remember);
            redirect('dashboard.php');
        }
        $error = $account && $verified ? 'Your account is inactive. Contact the registrar for access.' : 'The username or password is incorrect.';
    }
}
authStart('Sign in', 'Access your university portal account.');
if (value($_GET, 'expired') === '1' || !empty($GLOBALS['sessionExpired'])) {
    echo '<p class="alert warning" role="status">Your session expired. Please sign in again.</p>';
}
if (value($_GET, 'signedout') === '1') {
    echo '<p class="alert success" role="status">You have signed out.</p>';
}
showErrors($error ? [$error] : []);
?>
<form method="post" class="form-stack">
    <?= csrfField() ?>
    <div class="field"><label for="username">Username</label>
        <input id="username" name="username" required maxlength="32" autocomplete="username" value="<?= e($username) ?>">
    </div>
    <div class="field"><label for="password">Password</label>
        <input type="password" id="password" name="password" required maxlength="72" autocomplete="current-password">
    </div>
    <label class="check"><input type="checkbox" name="remember" value="1" <?= $remember ? 'checked' : '' ?>> Remember me</label>
    <button class="button" type="submit">Sign in</button>
    <div class="auth-links"><a href="register.php">Sign up</a><a href="forgot-password.php">Forgot password?</a></div>
    <a href="teacher-login.php">Teacher attendance login</a>
</form>
<?php authEnd(); ?>
