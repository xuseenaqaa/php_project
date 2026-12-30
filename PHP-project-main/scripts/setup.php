<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require __DIR__ . '/../app/helpers.php';
require __DIR__ . '/../app/auth.php';
require __DIR__ . '/../app/forms.php';

if ($argc !== 6) {
    fwrite(STDERR, "Usage: php scripts/setup.php <username> <email> <first-name> <last-name> <phone>\n");
    fwrite(STDERR, "Set USMS_ADMIN_PASSWORD before running this command.\n");
    exit(1);
}

[, $username, $email, $firstName, $lastName, $phone] = $argv;
[$data, $errors] = formValues(accountFields(), [
    'username' => $username,
    'email' => $email,
    'first_name' => $firstName,
    'last_name' => $lastName,
    'phone' => $phone,
    'password' => getenv('USMS_ADMIN_PASSWORD') ?: '',
    'sex' => 'Prefer not to say',
]);
if ($errors) {
    fwrite(STDERR, implode(PHP_EOL, $errors) . PHP_EOL);
    exit(1);
}

try {
    $code = newRecoveryCode();
    query('INSERT INTO users (username, email, first_name, last_name, phone, sex, password_hash, recovery_hash, role, status)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)', [
        $data['username'], $data['email'], $data['first_name'], $data['last_name'], $data['phone'], $data['sex'],
        password_hash($data['password'], PASSWORD_DEFAULT), recoveryHash($code), 'Admin', 'Active',
    ]);
    echo "Administrator created: {$data['username']}\nSave this recovery code privately: $code\n";
} catch (PDOException $exception) {
    if ((int) ($exception->errorInfo[1] ?? 0) === 1062) {
        fwrite(STDERR, "The username or email is already in use.\n");
    } else {
        fwrite(STDERR, "Administrator creation failed. Check the database configuration and import schema.sql.\n");
    }
    exit(1);
}
