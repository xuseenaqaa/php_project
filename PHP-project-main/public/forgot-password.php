<?php
declare(strict_types=1);

require __DIR__ . '/../app/bootstrap.php';
if ($user) {
    redirect('dashboard.php#account');
}
$errors = [];
$username = '';
$changed = false;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireCsrf();
    $username = strtolower(value($_POST, 'username'));
    $recovery = value($_POST, 'code');
    $password = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';
    $confirmation = $_POST['confirm'] ?? '';
    if (!preg_match('/\A[a-z0-9][a-z0-9._-]{2,31}\z/', $username) ||
        !preg_match('/\A(?:[a-f0-9]{8}-){3}[a-f0-9]{8}\z/i', $recovery)) {
        $errors[] = 'Enter a valid username and recovery code.';
    }
    if (!validPassword($password) || $password !== $confirmation) {
        $errors[] = 'Enter matching passwords of at least 10 characters and up to 72 bytes.';
    }
    if (!$errors && !allowAuthAttempt('reset')) {
        $errors[] = 'Too many attempts. Try again in five minutes.';
    }
    if (!$errors) {
        $nextCode = newRecoveryCode();
        db()->beginTransaction();
        try {
            $account = query('SELECT id FROM users WHERE username = ? AND recovery_hash = ? FOR UPDATE',
                [$username, recoveryHash($recovery)])->fetch();
            if ($account) {
                query('UPDATE users SET password_hash = ?, recovery_hash = ?, session_version = session_version + 1 WHERE id = ?', [
                    password_hash($password, PASSWORD_DEFAULT), recoveryHash($nextCode), $account['id'],
                ]);
                query('DELETE FROM remember_tokens WHERE user_id = ?', [$account['id']]);
            }
            db()->commit();
        } catch (Throwable $exception) {
            db()->rollBack();
            throw $exception;
        }
        if ($account) {
            $_SESSION['reset_recovery'] = $nextCode;
            redirect('forgot-password.php?changed=1');
        }
        $errors[] = 'The username or recovery code is incorrect.';
    }
}
$changed = value($_GET, 'changed') === '1' && isset($_SESSION['reset_recovery']);
authStart('Reset password', 'Enter the recovery code you saved when setting up your account. If you have lost it, contact the registrar.');
if ($changed) {
    echo '<p class="alert success">Your password has been updated.</p>';
    showRecovery($_SESSION['reset_recovery']);
    unset($_SESSION['reset_recovery']);
    echo '<a class="button" href="login.php">Sign in</a>';
} else {
    showErrors($errors);
    ?>
    <form method="post" class="form-stack">
        <?= csrfField() ?>
        <div class="field"><label for="username">Username</label>
            <input id="username" name="username" autocomplete="username" required maxlength="32" value="<?= e($username) ?>">
        </div>
        <div class="field"><label for="code">Recovery code</label>
            <input id="code" name="code" required maxlength="35" autocomplete="off" placeholder="XXXXXXXX-XXXXXXXX-XXXXXXXX-XXXXXXXX">
        </div>
        <div class="field"><label for="password">New password</label>
            <input type="password" id="password" name="password" autocomplete="new-password" required minlength="10" maxlength="72">
        </div>
        <div class="field"><label for="confirm">Confirm password</label>
            <input type="password" id="confirm" name="confirm" autocomplete="new-password" required minlength="10" maxlength="72">
        </div>
        <button class="button" type="submit">Reset password</button>
        <a href="login.php">Back to sign in</a>
    </form>
    <?php
}
authEnd();
