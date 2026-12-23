<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}
require dirname(__DIR__) . '/app/site.php';
try {
    $pdo = bssllcPublicDatabase();
    if ($pdo->query('SELECT DATABASE()')->fetchColumn() !== 'dbs16469617') {
        throw new RuntimeException('Incorrect development database');
    }
    foreach (['services','news','feedback'] as $table) {
        $count = (int)$pdo->query('SELECT COUNT(*) FROM ' . $table)->fetchColumn();
        echo strtoupper($table) . ' TOTAL: ' . $count . PHP_EOL;
    }
    $catalog = bssllcCatalog();
    $feedback = bssllcPublicFeedback();
    $news = bssllcPublicNews();
    echo 'PUBLIC ACTIVE CATALOG: ' . count($catalog) . PHP_EOL;
    echo 'PUBLIC VALID RATINGS: ' . (int)$feedback['summary']['count'] . PHP_EOL;
    echo 'PUBLIC COMMENTS: ' . count($feedback['comments']) . PHP_EOL;
    echo 'PUBLIC NEWS: ' . count($news) . PHP_EOL;
    if (count($catalog) || (int)$feedback['summary']['count'] || count($feedback['comments']) || count($news)) {
        throw new RuntimeException('Public data status changed since baseline.');
    }
    foreach (array_keys(bssllcRoutes()) as $page) {
        ob_start();
        bssllcRender($page);
        $html = ob_get_clean();
        if (!str_contains($html, '<main id="main">') || !str_contains($html, '</html>')) {
            throw new RuntimeException('Page rendering failed.');
        }
        if (str_contains($html, 'temporarily unavailable')) {
            throw new RuntimeException('Page data loading failed.');
        }
        echo 'PAGE ' . strtoupper($page) . ': PASS' . PHP_EOL;
    }
    echo 'BSSLLC SITE STRUCTURE: PASS' . PHP_EOL;
} catch (Throwable $e) {
    fwrite(STDERR, 'BSSLLC SITE STRUCTURE: FAIL' . PHP_EOL);
    exit(1);
}
