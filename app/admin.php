<?php
declare(strict_types=1);

require_once __DIR__ . '/site.php';

function bssllcAdminHeaders(): void
{
    header('Content-Type: text/html; charset=UTF-8');
    header('Cache-Control: no-store, private');
    header('X-Robots-Tag: noindex, nofollow');
    header('X-Content-Type-Options: nosniff');
    header('Referrer-Policy: same-origin');
    header('Content-Security-Policy: default-src \'self\'; style-src \'self\'; img-src \'self\'; object-src \'none\'; base-uri \'none\'; frame-ancestors \'none\'; form-action \'self\'');
}

function bssllcAdminStartSession(): void
{
    if (session_status() !== PHP_SESSION_NONE) {
        throw new RuntimeException('Unexpected session');
    }
    session_name('BSSLLC_ADMIN');
    if (!@session_start([
        'use_strict_mode' => 1, 'use_only_cookies' => 1,
        'cookie_secure' => 1, 'cookie_httponly' => 1,
        'cookie_samesite' => 'Strict', 'cookie_path' => '/',
        'cookie_lifetime' => 0, 'gc_maxlifetime' => 1800,
    ])) {
        throw new RuntimeException('Session initialization failed');
    }
    if (!isset($_SESSION['admin_csrf']) || !is_string($_SESSION['admin_csrf'])) {
        $_SESSION['admin_csrf'] = bin2hex(random_bytes(32));
    }
}

function bssllcAdminResetSession(): void
{
    $_SESSION = [];
    if (!session_regenerate_id(true)) {
        session_destroy();
        throw new RuntimeException('Session rotation failed');
    }
    $_SESSION['admin_csrf'] = bin2hex(random_bytes(32));
}

function bssllcAdminAudit(PDO $pdo, ?int $actor, string $action, string $entity, ?int $id, array $details = []): void
{
    $stmt = $pdo->prepare('INSERT INTO audit_log (actor_user_id, action, entity_type, entity_id, details) VALUES (?, ?, ?, ?, ?)');
    $stmt->execute([$actor, $action, $entity, $id, json_encode($details, JSON_THROW_ON_ERROR)]);
}

function bssllcAdminLogin(PDO $pdo, string $username, string $password): ?array
{
    // Scope rate limits to login identifier and global attempts. Never store raw login passwords.
    $username = strtolower(trim($username));
    $key = hash('sha256', $username);
    $lock = 'bssllc_admin_auth_' . substr($key, 0, 32);
    $getLock = $pdo->prepare('SELECT GET_LOCK(?, 3)');
    $getLock->execute([$lock]);
    if ((int)$getLock->fetchColumn() !== 1) {
        return null;
    }
    try {
        $attempts = $pdo->prepare("SELECT COUNT(*) FROM audit_log
            WHERE action = 'administrator.login_failed'
              AND occurred_at >= CURRENT_TIMESTAMP(6) - INTERVAL 15 MINUTE
              AND JSON_UNQUOTE(JSON_EXTRACT(details, '$.login_key')) = ?");
        $attempts->execute([$key]);
        $global = (int)$pdo->query("SELECT COUNT(*) FROM audit_log
            WHERE action = 'administrator.login_failed'
              AND occurred_at >= CURRENT_TIMESTAMP(6) - INTERVAL 15 MINUTE")->fetchColumn();
        if ((int)$attempts->fetchColumn() >= 5 || $global >= 50) {
            return null;
        }
        $stmt = $pdo->prepare('SELECT id, username, display_name, password_hash, role, is_active FROM users WHERE username = ? LIMIT 1');
        $stmt->execute([$username]);
        $row = $stmt->fetch();
        // A fixed dummy bcrypt hash is used only for unknown accounts to reduce timing differences.
        $hash = $row ? $row['password_hash'] : '$2y$12$QyLDyG2Iek7LzYC1l0d5fe1zw3V3X0zQYbyp8RFXgmmiNlcpdvPRa';
        $verified = password_verify($password, $hash);
        if (!$row || !$verified || (int)$row['is_active'] !== 1 || $row['role'] !== 'administrator') {
            bssllcAdminAudit($pdo, null, 'administrator.login_failed', 'user', null, ['login_key' => $key]);
            return null;
        }
        $id = (int)$row['id'];
        $pdo->beginTransaction();
        try {
            $stmt = $pdo->prepare('UPDATE users SET last_login_at = CURRENT_TIMESTAMP(6) WHERE id = ? AND is_active = 1 AND role = ?');
            $stmt->execute([$id, 'administrator']);
            bssllcAdminAudit($pdo, $id, 'administrator.login', 'user', $id);
            $pdo->commit();
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
        unset($row['password_hash']);
        return $row;
    } finally {
        $release = $pdo->prepare('SELECT RELEASE_LOCK(?)');
        $release->execute([$lock]);
    }
}

function bssllcAdminCurrentUser(PDO $pdo): ?array
{
    if (!isset($_SESSION['admin_id'], $_SESSION['admin_issued'], $_SESSION['admin_seen'])) {
        return null;
    }
    $now = time();
    if ($now - (int)$_SESSION['admin_seen'] >= 1200 || $now - (int)$_SESSION['admin_issued'] >= 28800) {
        bssllcAdminResetSession();
        return null;
    }
    $stmt = $pdo->prepare("SELECT id, username, display_name FROM users WHERE id = ? AND is_active = 1 AND role = 'administrator'");
    $stmt->execute([(int)$_SESSION['admin_id']]);
    $user = $stmt->fetch();
    if (!$user) {
        bssllcAdminResetSession();
        return null;
    }
    $_SESSION['admin_seen'] = $now;
    return $user;
}

function bssllcAdminApplyModeration(PDO $pdo, int $id, int $actor, string $decision, bool $confirmed, ?string $expectedUpdatedAt = null): void
{
    if (!$pdo->inTransaction()) {
        throw new RuntimeException('Moderation transaction required');
    }
    // Recheck active role inside the write transaction.
    $actorCheck = $pdo->prepare("SELECT id FROM users WHERE id = ? AND is_active = 1 AND role = 'administrator' FOR UPDATE");
    $actorCheck->execute([$actor]);
    if (!$actorCheck->fetchColumn()) {
        throw new DomainException('Administrative access is required.');
    }
    $map = ['review' => 'pending', 'hide' => 'hidden', 'publish' => 'published'];
    if (!isset($map[$decision])) {
        throw new DomainException('Invalid moderation decision.');
    }
    $stmt = $pdo->prepare('SELECT id, source, participant_name, company, rating, review_status, publication_status, published_at, updated_at FROM feedback WHERE id = ? FOR UPDATE');
    $stmt->execute([$id]);
    $row = $stmt->fetch();
    if (!$row) {
        throw new DomainException('Feedback record not found.');
    }
    if ($expectedUpdatedAt !== null && $row['updated_at'] !== $expectedUpdatedAt) {
        throw new DomainException('This feedback changed since you opened it. Review the current record and try again.');
    }
    $status = $map[$decision];
    if ($decision === 'publish') {
        if (!$confirmed) {
            throw new DomainException('Confirm that the comment has been reviewed for public release.');
        }
        if ((int)$row['rating'] < 1 || (int)$row['rating'] > 10) {
            throw new DomainException('A valid rating from 1 to 10 is required for publication.');
        }
        if (strcasecmp(trim((string)$row['company']), 'BSSLLC TEST') === 0) {
            throw new DomainException('Development test feedback cannot be published.');
        }
    }
    if ($row['review_status'] === 'reviewed' && $row['publication_status'] === $status) {
        return;
    }
    $stmt = $pdo->prepare("UPDATE feedback SET review_status = 'reviewed', publication_status = ?,
        published_at = CASE WHEN ? = 'published' THEN COALESCE(published_at, CURRENT_TIMESTAMP(6)) ELSE NULL END
        WHERE id = ?");
    $stmt->execute([$status, $status, $id]);
    bssllcAdminAudit($pdo, $actor, 'feedback.' . $decision, 'feedback', $id, [
        'previous_review_status' => $row['review_status'],
        'previous_publication_status' => $row['publication_status'],
        'previous_published_at' => $row['published_at'],
        'review_status' => 'reviewed',
        'publication_status' => $status,
    ]);
}

function bssllcAdminQueryString(array $query): string
{
    return 'admin.php?' . http_build_query($query, '', '&', PHP_QUERY_RFC3986);
}
function bssllcAdminFilter(array $input): array
{
    $status = $input['status'] ?? 'pending';
    if (!is_string($status) || !in_array($status, ['pending','published','hidden','all'], true)) {
        $status = 'pending';
    }
    $source = $input['source'] ?? 'all';
    if (!is_string($source) || !in_array($source, ['all','legacy','website','admin'], true)) {
        $source = 'all';
    }
    $review = $input['review'] ?? 'all';
    if (!is_string($review) || !in_array($review, ['all','pending','clear','flagged','reviewed'], true)) {
        $review = 'all';
    }
    $q = $input['q'] ?? '';
    $q = is_string($q) && mb_check_encoding($q, 'UTF-8') ? mb_substr(trim($q), 0, 80) : '';
    $page = filter_var($input['page'] ?? 1, FILTER_VALIDATE_INT, ['options'=>['min_range'=>1,'max_range'=>100000]]);
    return ['status'=>$status, 'source'=>$source, 'review'=>$review, 'q'=>$q, 'page'=>$page ?: 1];
}
function bssllcAdminList(PDO $pdo, array $filters): array
{
    $where = ['1=1'];
    $params = [];
    foreach (['status'=>'publication_status','source'=>'source','review'=>'review_status'] as $key=>$column) {
        if ($filters[$key] !== 'all') {
            $where[] = $column . ' = ?';
            $params[] = $filters[$key];
        }
    }
    if ($filters['q'] !== '') {
        $where[] = "(LOCATE(?, CAST(id AS CHAR)) > 0 OR LOCATE(?, COALESCE(participant_name,'')) > 0 OR LOCATE(?, COALESCE(company,'')) > 0)";
        array_push($params, $filters['q'], $filters['q'], $filters['q']);
    }
    $clause = implode(' AND ', $where);
    $stmt = $pdo->prepare('SELECT COUNT(*) FROM feedback WHERE ' . $clause);
    $stmt->execute($params);
    $total = (int)$stmt->fetchColumn();
    $maxPage = max(1, (int)ceil($total / 25));
    $page = min((int)$filters['page'], $maxPage);
    $offset = ($page - 1) * 25;
    $stmt = $pdo->prepare('SELECT id, source, participant_name, company, rating, submitted_at, review_status, publication_status
        FROM feedback WHERE ' . $clause . ' ORDER BY submitted_at DESC, id DESC LIMIT 25 OFFSET ' . $offset);
    $stmt->execute($params);
    return ['rows'=>$stmt->fetchAll(), 'total'=>$total, 'page'=>$page, 'maxPage'=>$maxPage];
}

function bssllcAdminController(): void
{
    bssllcAdminHeaders();
    try {
        $pdo = bssllcPublicDatabase();
        bssllcAdminStartSession();
        $user = bssllcAdminCurrentUser($pdo);
        $notice = $_SESSION['admin_notice'] ?? '';
        unset($_SESSION['admin_notice']);
        $error = '';
        $method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
        if (!in_array($method, ['GET','HEAD','POST'], true)) {
            http_response_code(405);
            header('Allow: GET, HEAD, POST');
            session_write_close();
            return;
        }
        if ($method === 'POST') {
            $token = $_POST['csrf_token'] ?? null;
            if (!is_string($token) || !hash_equals($_SESSION['admin_csrf'], $token) || (int)($_SERVER['CONTENT_LENGTH'] ?? 0) > 16384) {
                http_response_code(400);
                $error = 'The request expired or was invalid. Please try again.';
            } else {
                $action = $_POST['action'] ?? '';
                if ($action === 'login' && !$user) {
                    $username = $_POST['username'] ?? null;
                    $password = $_POST['password'] ?? null;
                    if (is_string($username) && is_string($password)
                        && preg_match('/^[a-zA-Z0-9._-]{3,100}$/D', trim($username))
                        && strlen($password) <= 72 && $password !== '') {
                        $user = bssllcAdminLogin($pdo, $username, $password);
                    }
                    if (!$user) {
                        $error = 'Sign-in failed. Verify your credentials or try again later.';
                    } else {
                        bssllcAdminResetSession();
                        $_SESSION['admin_id'] = (int)$user['id'];
                        $_SESSION['admin_issued'] = time();
                        $_SESSION['admin_seen'] = time();
                        session_write_close();
                        header('Location: admin.php', true, 303);
                        return;
                    }
                } elseif ($action === 'logout' && $user) {
                    try {
                        bssllcAdminAudit($pdo, (int)$user['id'], 'administrator.logout', 'user', (int)$user['id']);
                    } catch (Throwable $e) {
                        error_log('BSSLLC administrator logout audit unavailable');
                    }
                    $_SESSION = [];
                    session_destroy();
                    setcookie(session_name(), '', ['expires'=>time()-3600, 'path'=>'/', 'secure'=>true, 'httponly'=>true, 'samesite'=>'Strict']);
                    header('Location: admin.php', true, 303);
                    return;
                } elseif ($action === 'moderate' && $user) {
                    $id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT, ['options'=>['min_range'=>1,'max_range'=>4294967295]]);
                    $decision = $_POST['decision'] ?? '';
                    $expectedUpdatedAt = $_POST['updated_at'] ?? null;
                    if (!$id || !is_string($decision) || !is_string($expectedUpdatedAt) || $expectedUpdatedAt === '') {
                        $error = 'Invalid moderation request.';
                    } else {
                        $pdo->beginTransaction();
                        try {
                            bssllcAdminApplyModeration($pdo, (int)$id, (int)$user['id'], $decision, ($_POST['confirm_publish'] ?? '') === '1', $expectedUpdatedAt);
                            $pdo->commit();
                            $_SESSION['admin_notice'] = 'Feedback moderation saved.';
                            $_SESSION['admin_csrf'] = bin2hex(random_bytes(32));
                            session_write_close();
                            header('Location: ' . bssllcAdminQueryString(['id'=>$id]), true, 303);
                            return;
                        } catch (DomainException $e) {
                            $pdo->rollBack();
                            $error = $e->getMessage();
                            $_GET['id'] = (string)$id;
                        } catch (Throwable $e) {
                            if ($pdo->inTransaction()) {
                                $pdo->rollBack();
                            }
                            throw $e;
                        }
                    }
                } else {
                    http_response_code(403);
                    $error = 'The requested action is not available.';
                }
            }
        }

        $token = $_SESSION['admin_csrf'];
        $filters = bssllcAdminFilter($_GET);
        $listing = null;
        $detail = null;
        $detailId = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT, ['options'=>['min_range'=>1,'max_range'=>4294967295]]);
        if ($user) {
            if ($detailId) {
                $stmt = $pdo->prepare('SELECT id, source, participant_name, job_title, company, class_date, legacy_class_date_raw,
                    comments, submitted_at, rating, review_status, review_note, publication_status, published_at, updated_at
                    FROM feedback WHERE id = ?');
                $stmt->execute([$detailId]);
                $detail = $stmt->fetch();
                if (!$detail) {
                    $error = 'Feedback record not found.';
                }
            }
            if (!$detail) {
                $listing = bssllcAdminList($pdo, $filters);
            }
        }
        session_write_close();
        require __DIR__ . '/templates/admin.php';
    } catch (Throwable $e) {
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_write_close();
        }
        error_log('BSSLLC administration request failed');
        http_response_code(503);
        echo '<!doctype html><html lang="en"><meta charset="utf-8"><title>Administration unavailable</title><p>Administration is temporarily unavailable.</p></html>';
    }
}
