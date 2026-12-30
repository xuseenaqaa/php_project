<?php
declare(strict_types=1);

require __DIR__ . '/../app/bootstrap.php';
if ($user) {
    redirect('dashboard.php');
}
$fields = accountFields();
$data = [];
$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireCsrf();
    [$data, $errors] = formValues($fields, $_POST);
    [$avatar, $avatarError] = uploadedAvatar();
    if ($avatarError) {
        $errors['avatar'] = $avatarError;
    }
    if (!$errors && !allowAuthAttempt('register')) {
        $errors[] = 'Too many registration attempts. Try again in five minutes.';
    }
    if (!$errors) {
        $code = newRecoveryCode();
        try {
            query('INSERT INTO users
                (first_name, last_name, sex, username, email, phone, password_hash, avatar, avatar_mime, recovery_hash)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)', [
                $data['first_name'], $data['last_name'], $data['sex'], $data['username'],
                $data['email'], $data['phone'], password_hash($data['password'], PASSWORD_DEFAULT),
                $avatar['avatar'] ?? null, $avatar['avatar_mime'] ?? null, recoveryHash($code),
            ]);
            $_SESSION['recovery_once'] = $code;
            redirect('register.php?created=1');
        } catch (PDOException $exception) {
            $errors[] = databaseError($exception);
        }
    }
}
authStart('Create an account', 'The registrar will review your request before activating access.');
if (value($_GET, 'created') === '1') {
    echo '<p class="alert success">Your account was created and is waiting for activation.</p>';
    if (isset($_SESSION['recovery_once'])) {
        showRecovery($_SESSION['recovery_once']);
        unset($_SESSION['recovery_once']);
    }
    echo '<a class="button" href="login.php">Go to sign in</a>';
} else {
    showErrors($errors);
    ?>
    <form method="post" enctype="multipart/form-data">
        <?= csrfField() ?>
        <div class="form-grid">
            <div class="field"><label for="auto-id">User ID</label><input id="auto-id" value="Assigned on registration" readonly></div>
            <div class="field"><label for="user-type">User type</label><input id="user-type" value="Student" readonly></div>
            <div class="field"><label for="account-status">Account status</label><input id="account-status" value="Inactive until approval" readonly></div>
            <?php showFields($fields, $data, $errors); ?>
        </div>
        <div class="form-actions"><button class="button" type="submit">Create account</button><button class="button subtle" type="reset">Reset form</button></div>
        <p class="auth-links"><a href="login.php">Already registered? Sign in</a></p>
    </form>
    <?php
}
authEnd();
