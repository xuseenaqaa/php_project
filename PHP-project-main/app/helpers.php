<?php
declare(strict_types=1);

function db(): PDO
{
    static $pdo;
    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $config = [
        'host' => getenv('USMS_DB_HOST') ?: '127.0.0.1',
        'port' => getenv('USMS_DB_PORT') ?: '3306',
        'name' => getenv('USMS_DB_NAME') ?: 'university_sms',
        'user' => getenv('USMS_DB_USER') ?: 'root',
        'password' => getenv('USMS_DB_PASSWORD') ?: '',
    ];
    $localConfig = __DIR__ . '/config.local.php';
    if (is_file($localConfig)) {
        $config = array_replace($config, require $localConfig);
    }

    $dsn = "mysql:host={$config['host']};port={$config['port']};dbname={$config['name']};charset=utf8mb4";
    $pdo = new PDO($dsn, $config['user'], $config['password'], [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);

    return $pdo;
}

function query(string $sql, array $parameters = []): PDOStatement
{
    $statement = db()->prepare($sql);
    $statement->execute($parameters);

    return $statement;
}

function e(string|int|null $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function value(array $source, string $key): string
{
    return is_string($source[$key] ?? null) ? trim($source[$key]) : '';
}

function positiveId(string $value): int
{
    return filter_var($value, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 4294967295]]) ?: 0;
}

function url(string $page, array $parameters = []): string
{
    return $page . ($parameters ? '?' . http_build_query($parameters) : '');
}

function redirect(string $destination): never
{
    header('Location: ' . $destination, true, 303);
    exit;
}

function csrfField(): string
{
    $_SESSION['csrf'] ??= bin2hex(random_bytes(32));

    return '<input type="hidden" name="csrf" value="' . e($_SESSION['csrf']) . '">';
}

function requireCsrf(): void
{
    if (!isset($_SESSION['csrf']) || !hash_equals($_SESSION['csrf'], value($_POST, 'csrf'))) {
        http_response_code(403);
        exit('This form expired. Return to the previous page and reload it.');
    }
}

function flash(string $message, string $type = 'success'): void
{
    $_SESSION['flash'] = ['message' => $message, 'type' => $type];
}

function notFound(): never
{
    http_response_code(404);
    layoutStart('Page not found');
    echo '<main class="shell standalone"><h1>Page not found</h1><a href="index.php">Return to home</a></main>';
    layoutEnd();
    exit;
}

function databaseError(PDOException $exception): string
{
    $code = (int) ($exception->errorInfo[1] ?? 0);

    return match ($code) {
        1062 => 'A record with these unique values already exists.',
        1451 => 'This record has linked records. Remove or reassign those records first.',
        1452 => 'A selected related record is no longer available.',
        default => throw $exception,
    };
}
