<?php

declare(strict_types=1);

define('BSSLLC_BOOTSTRAP', true);

function bssllcDatabase(): PDO
{
    static $pdo = null;

    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $configPath = dirname(__DIR__, 2) . '/database.php';

    if (
        !is_file($configPath) ||
        is_link($configPath) ||
        !is_readable($configPath) ||
        (fileperms($configPath) & 0077) !== 0
    ) {
        throw new RuntimeException(
            'Database configuration is unavailable or insecure.'
        );
    }

    $config = require $configPath;

    $dsn = sprintf(
        'mysql:host=%s;dbname=%s;charset=utf8mb4',
        $config['host'],
        $config['database']
    );

    $pdo = new PDO(
        $dsn,
        $config['username'],
        $config['password'],
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_EMULATE_PREPARES => false,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
        ]
    );

    return $pdo;
}
