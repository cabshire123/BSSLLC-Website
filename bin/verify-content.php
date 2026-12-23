<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    exit(1);
}
require_once dirname(__DIR__) . '/app/admin-content.php';

function checkContent(bool $pass, string $label): void
{
    echo $label . ': ' . ($pass ? 'PASS' : 'FAIL') . PHP_EOL;
    if (!$pass) {
        throw new RuntimeException($label);
    }
}

$pdo = null;
try {
    $pdo = bssllcPublicDatabase();
    $counts = $pdo->query('SELECT work_type, COUNT(*) AS total FROM services GROUP BY work_type')->fetchAll(PDO::FETCH_KEY_PAIR);
    checkContent(count($counts) === 3 && (int)$counts['Training Courses'] === 52
        && (int)$counts['Program Development & Implementation'] === 39 && (int)$counts['Service'] === 1, 'LEGACY CLASSIFICATIONS');
    checkContent((int)$pdo->query('SELECT COUNT(*) FROM news')->fetchColumn() === 2, 'HISTORICAL NEWS');
    checkContent((int)$pdo->query("SELECT COUNT(*) FROM feedback WHERE source = 'legacy'")->fetchColumn() === 9264
        && (int)$pdo->query("SELECT SUM(rating) FROM feedback WHERE source = 'legacy'")->fetchColumn() === 90866, 'HISTORICAL FEEDBACK');
    checkContent((int)$pdo->query('SELECT COUNT(*) FROM services WHERE is_active <> 0')->fetchColumn() === 0
        && (int)$pdo->query("SELECT COUNT(*) FROM news WHERE publication_status <> 'pending'")->fetchColumn() === 0, 'UNPUBLISHED BASELINE');
    $actor = (int)$pdo->query("SELECT id FROM users WHERE role = 'administrator' AND is_active = 1 ORDER BY id LIMIT 1")->fetchColumn();
    checkContent($actor > 0, 'ADMINISTRATOR');
    $auditBefore = (int)$pdo->query('SELECT COUNT(*) FROM audit_log')->fetchColumn();
    $pdo->beginTransaction();
    $program = bssllcContentRow($pdo, 'services', 13);
    $training = bssllcContentRow($pdo, 'services', 55);
    checkContent($program && $training && $program['work_category'] === 'Fall Protection'
        && $training['work_category'] === 'Fall Protection'
        && $program['work_type'] === 'Program Development & Implementation'
        && $training['work_type'] === 'Training Courses', 'SAME TITLE DISTINCT CLASSIFICATIONS');
    try {
        bssllcContentApply($pdo, $actor, 'services', 13, 'activate', false, $program['updated_at']);
        throw new RuntimeException('Confirmation bypass');
    } catch (DomainException $e) {
        checkContent(true, 'ACTIVATION CONFIRMATION');
    }
    try {
        bssllcContentApply($pdo, $actor, 'services', 13, 'activate', true, 'stale');
        throw new RuntimeException('Stale write accepted');
    } catch (DomainException $e) {
        checkContent(true, 'STALE WRITE SAFEGUARD');
    }
    bssllcContentApply($pdo, $actor, 'services', 13, 'activate', true, $program['updated_at']);
    bssllcContentApply($pdo, $actor, 'services', 55, 'activate', true, $training['updated_at']);
    $programRows = bssllcCatalogRows($pdo, 'Fall Protection', ['Program Development & Implementation', 'Service']);
    $trainingRows = bssllcCatalogRows($pdo, 'Fall Protection', ['Training Courses']);
    checkContent(count($programRows) === 1 && count($trainingRows) === 1
        && $programRows[0]['work_type'] === 'Program Development & Implementation'
        && $trainingRows[0]['work_type'] === 'Training Courses'
        && $trainingRows[0]['work_category'] === 'Fall Protection', 'PUBLIC CATALOG CLASSIFICATION AND TITLE');
    $newsId = (int)$pdo->query("SELECT id FROM news WHERE TRIM(COALESCE(title,'')) <> '' AND TRIM(COALESCE(story,'')) <> '' ORDER BY id LIMIT 1")->fetchColumn();
    checkContent($newsId > 0, 'NEWS TEST CANDIDATE');
    $news = bssllcContentRow($pdo, 'news', $newsId);
    bssllcContentApply($pdo, $actor, 'news', $newsId, 'publish', true, $news['updated_at']);
    $published = bssllcContentRow($pdo, 'news', $newsId);
    checkContent($published['publication_status'] === 'published' && $published['published_at'] !== null
        && $published['story'] === $news['story'], 'TRANSACTIONAL NEWS PUBLICATION');
    checkContent((int)$pdo->query("SELECT COUNT(*) FROM audit_log WHERE entity_type IN ('services','news') AND action IN ('services.activate','news.publish')")->fetchColumn() >= 3, 'CONTENT AUDIT');
    $pdo->rollBack();
    checkContent((int)$pdo->query('SELECT COUNT(*) FROM services WHERE is_active <> 0')->fetchColumn() === 0
        && (int)$pdo->query("SELECT COUNT(*) FROM news WHERE publication_status <> 'pending'")->fetchColumn() === 0
        && (int)$pdo->query('SELECT COUNT(*) FROM audit_log')->fetchColumn() === $auditBefore, 'PUBLICATION AND AUDIT ROLLBACK');
    echo "BSSLLC CONTENT MANAGEMENT: PASS\n";
} catch (Throwable $e) {
    if ($pdo && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    fwrite(STDERR, "BSSLLC CONTENT MANAGEMENT: FAIL — " . $e->getMessage() . PHP_EOL);
    exit(1);
}
