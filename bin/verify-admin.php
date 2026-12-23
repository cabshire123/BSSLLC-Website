<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}
require dirname(__DIR__) . '/app/admin.php';
try {
    $pdo = bssllcPublicDatabase();
    if ($pdo->query('SELECT DATABASE()')->fetchColumn() !== 'dbs16469617') {
        throw new RuntimeException('Invalid development database');
    }
    $admin = $pdo->query("SELECT id, password_hash FROM users WHERE id = 1 AND role = 'administrator' AND is_active = 1")->fetch();
    if (!$admin || password_get_info($admin['password_hash'])['algoName'] === 'unknown') {
        throw new RuntimeException('Active administrator not found');
    }
    echo 'ADMINISTRATOR PASSWORD HASH: PASS' . PHP_EOL;
    if ((int)$pdo->query("SELECT GET_LOCK('bssllc_admin_auth_validation', 3)")->fetchColumn() !== 1) {
        throw new RuntimeException('Login rate-limiting lock unavailable');
    }
    $pdo->query("SELECT RELEASE_LOCK('bssllc_admin_auth_validation')")->fetchColumn();
    $pdo->query("SELECT COUNT(*) FROM audit_log WHERE JSON_UNQUOTE(JSON_EXTRACT(details, '$.login_key')) = 'validation'")->fetchColumn();
    echo 'LOGIN RATE-LIMITING PREREQUISITES: PASS' . PHP_EOL;
    $filters = bssllcAdminFilter(['status'=>'pending','source'=>'website','q'=>'12072']);
    $list = bssllcAdminList($pdo, $filters);
    if ($list['total'] !== 1 || (int)$list['rows'][0]['id'] !== 12072) {
        throw new RuntimeException('Test record not found');
    }
    echo 'ADMINISTRATIVE FEEDBACK FILTER: PASS' . PHP_EOL;
    $before = (int)$pdo->query('SELECT COUNT(*) FROM audit_log')->fetchColumn();
    $pdo->beginTransaction();
    try {
        try {
            bssllcAdminApplyModeration($pdo, 12072, 1, 'publish', true);
            throw new RuntimeException('Development test publication was not blocked');
        } catch (DomainException $e) {
            echo 'TEST PUBLICATION SAFEGUARD: PASS' . PHP_EOL;
        }
        bssllcAdminApplyModeration($pdo, 12072, 1, 'hide', false);
        $row = $pdo->query('SELECT review_status, publication_status FROM feedback WHERE id = 12072')->fetch();
        if ($row['review_status'] !== 'reviewed' || $row['publication_status'] !== 'hidden') {
            throw new RuntimeException('Moderation failed');
        }
        if ((int)$pdo->query('SELECT COUNT(*) FROM audit_log')->fetchColumn() !== $before + 1) {
            throw new RuntimeException('Audit event missing');
        }
        echo 'TRANSACTIONAL MODERATION: PASS' . PHP_EOL;
        echo 'MODERATION AUDIT: PASS' . PHP_EOL;
    } finally {
        $pdo->rollBack();
    }
    $row = $pdo->query('SELECT review_status, publication_status FROM feedback WHERE id = 12072')->fetch();
    if ($row['review_status'] !== 'pending' || $row['publication_status'] !== 'pending' ||
        (int)$pdo->query('SELECT COUNT(*) FROM audit_log')->fetchColumn() !== $before) {
        throw new RuntimeException('Rollback failed');
    }
    echo 'TEST MODERATION ROLLBACK: PASS' . PHP_EOL;
    echo 'ADMINISTRATION FOUNDATION: PASS' . PHP_EOL;
} catch (Throwable $e) {
    fwrite(STDERR, 'ADMINISTRATION FOUNDATION: FAIL' . PHP_EOL);
    exit(1);
}
