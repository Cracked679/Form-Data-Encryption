<?php
declare(strict_types=1);

function demo_database(): PDO {
    $dsn = getenv('DB_DSN');
    $user = getenv('DB_USER');
    $password = getenv('DB_PASSWORD');
    if (!is_string($dsn) || !str_starts_with($dsn, 'mysql:') ||
        !is_string($user) || $user === '' || !is_string($password)) {
        throw new RuntimeException('Configure DB_DSN, DB_USER and DB_PASSWORD.');
    }
    return new PDO($dsn, $user, $password, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_EMULATE_PREPARES => false,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
}
