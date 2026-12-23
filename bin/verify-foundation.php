<?php

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require dirname(__DIR__) . '/app/bootstrap.php';

try {
    $pdo = bssllcDatabase();

    if ($pdo->query('SELECT DATABASE()')->fetchColumn() !== 'dbs16469617') {
        throw new RuntimeException('Incorrect database.');
    }

    echo "DATABASE IDENTITY: PASS\n";

    $expected = [
        'feedback' => 9264,
        'services' => 92,
        'news' => 2,
    ];

    foreach ($expected as $table => $count) {
        $actual = (int) $pdo->query(
            'SELECT COUNT(*) FROM ' . $table
        )->fetchColumn();

        if ($actual !== $count) {
            throw new RuntimeException('Record count mismatch.');
        }

        echo strtoupper($table) . ": $actual - PASS\n";
    }

    $sum = (int) $pdo->query(
        'SELECT SUM(rating) FROM feedback'
    )->fetchColumn();

    if ($sum !== 90866) {
        throw new RuntimeException('Rating checksum mismatch.');
    }

    echo "HISTORICAL RATING CHECKSUM: PASS\n";

    $version = $pdo->query(
        "SELECT version FROM schema_migrations
         WHERE version = '001_initial_schema'"
    )->fetchColumn();

    if ($version !== '001_initial_schema') {
        throw new RuntimeException('Schema version mismatch.');
    }

    echo "SCHEMA VERSION: PASS\n";
    echo "APPLICATION FOUNDATION: PASS\n";

} catch (Throwable $e) {
    fwrite(STDERR, "APPLICATION FOUNDATION: FAIL\n");
    exit(1);
}
