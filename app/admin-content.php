<?php
declare(strict_types=1);

require_once __DIR__ . '/admin.php';

function bssllcContentRow(PDO $pdo, string $entity, int $id, bool $lock = false): ?array
{
    $sql = match ($entity) {
        'services' => 'SELECT id, legacy_work_id, legacy_source_row, work_type, work_category, is_active, updated_at FROM services WHERE id = ?',
        'news' => 'SELECT id, legacy_news_id, legacy_source_row, title, story, url, topic_type, news_date, legacy_news_date_raw, publication_status, published_at, updated_at FROM news WHERE id = ?',
        default => throw new DomainException('Unknown content type.'),
    };
    $stmt = $pdo->prepare($sql . ($lock ? ' FOR UPDATE' : ''));
    $stmt->execute([$id]);
    return $stmt->fetch() ?: null;
}

function bssllcContentApply(PDO $pdo, int $actor, string $entity, int $id, string $decision, bool $confirmed, string $expected): void
{
    if (!$pdo->inTransaction()) {
        throw new RuntimeException('Content transaction required.');
    }
    $stmt = $pdo->prepare("SELECT id FROM users WHERE id = ? AND is_active = 1 AND role = 'administrator' FOR UPDATE");
    $stmt->execute([$actor]);
    if (!$stmt->fetchColumn()) {
        throw new DomainException('Administrative access is required.');
    }
    $row = bssllcContentRow($pdo, $entity, $id, true);
    if (!$row || $row['updated_at'] !== $expected) {
        throw new DomainException('Record missing or changed. Reopen it and review the current version.');
    }
    if ($entity === 'services') {
        if (!in_array($decision, ['activate', 'deactivate'], true)) {
            throw new DomainException('Invalid catalog decision.');
        }
        $before = (int)$row['is_active'];
        $after = $decision === 'activate' ? 1 : 0;
        if ($after === 1) {
            $title = (string)$row['work_category'];
            if (!$confirmed) {
                throw new DomainException('Confirm that this offering is approved for public display.');
            }
            if (!in_array($row['work_type'], bssllcCatalogTypes(), true) || trim($title) === '' || preg_match('/[\x00-\x1f\x7f]/', $title)) {
                throw new DomainException('This legacy entry needs content correction before it can be activated.');
            }
        }
        if ($before === $after) {
            return;
        }
        $stmt = $pdo->prepare('UPDATE services SET is_active = ? WHERE id = ?');
        $stmt->execute([$after, $id]);
    } else {
        $after = match ($decision) {
            'publish' => 'published',
            'hide' => 'hidden',
            'pending' => 'pending',
            default => throw new DomainException('Invalid news decision.'),
        };
        $before = $row['publication_status'];
        if ($after === 'published' && (!$confirmed || trim((string)$row['title']) === '' || trim((string)$row['story']) === '')) {
            throw new DomainException('Review and approve a nonempty title and article before publication.');
        }
        if ($before === $after) {
            return;
        }
        $stmt = $pdo->prepare("UPDATE news SET publication_status = ?, published_at = CASE WHEN ? = 'published' THEN CURRENT_TIMESTAMP(6) ELSE NULL END WHERE id = ?");
        $stmt->execute([$after, $after, $id]);
    }
    bssllcAdminAudit($pdo, $actor, $entity . '.' . $decision, $entity, $id, [
        'previous_status' => $before, 'new_status' => $after,
    ]);
}

function bssllcContentUrl(string $entity, ?int $id = null): string
{
    $params = ['entity' => $entity];
    if ($id !== null) {
        $params['id'] = $id;
    }
    return 'admin-content.php?' . http_build_query($params, '', '&', PHP_QUERY_RFC3986);
}

function bssllcContentController(): void
{
    bssllcAdminHeaders();
    try {
        $pdo = bssllcPublicDatabase();
        bssllcAdminStartSession();
        $user = bssllcAdminCurrentUser($pdo);
        if (!$user) {
            session_write_close();
            header('Location: admin.php', true, 303);
            return;
        }
        $method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
        if (!in_array($method, ['GET', 'HEAD', 'POST'], true)) {
            http_response_code(405);
            header('Allow: GET, HEAD, POST');
            session_write_close();
            return;
        }
        $entity = ($_GET['entity'] ?? '') === 'news' ? 'news' : 'services';
        $id = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT, ['options'=>['min_range'=>1,'max_range'=>4294967295]]);
        $error = '';
        $notice = $_SESSION['content_notice'] ?? '';
        unset($_SESSION['content_notice']);
        $token = $_SESSION['admin_csrf'];
        if ($method === 'POST') {
            $submittedToken = $_POST['csrf_token'] ?? null;
            $decision = $_POST['decision'] ?? null;
            $expected = $_POST['updated_at'] ?? null;
            if (!$id || !is_string($submittedToken) || !hash_equals($token, $submittedToken)
                || !is_string($decision) || !is_string($expected) || $expected === ''
                || (int)($_SERVER['CONTENT_LENGTH'] ?? 0) > 16384) {
                http_response_code(400);
                $error = 'Invalid or expired request. Please reopen the record.';
            } else {
                $pdo->beginTransaction();
                try {
                    bssllcContentApply($pdo, (int)$user['id'], $entity, (int)$id, $decision, ($_POST['confirm'] ?? '') === '1', $expected);
                    $pdo->commit();
                    $_SESSION['content_notice'] = 'Publication status saved.';
                    $_SESSION['admin_csrf'] = bin2hex(random_bytes(32));
                    session_write_close();
                    header('Location: ' . bssllcContentUrl($entity, (int)$id), true, 303);
                    return;
                } catch (DomainException $e) {
                    $pdo->rollBack();
                    $error = $e->getMessage();
                } catch (Throwable $e) {
                    if ($pdo->inTransaction()) {
                        $pdo->rollBack();
                    }
                    throw $e;
                }
            }
        }
        $detail = $id ? bssllcContentRow($pdo, $entity, (int)$id) : null;
        if ($id && !$detail) {
            http_response_code(404);
            $error = 'Record not found.';
        }
        $classification = $_GET['classification'] ?? '';
        $classification = in_array($classification, bssllcCatalogTypes(), true) ? $classification : '';
        $q = $_GET['q'] ?? '';
        $q = is_string($q) && mb_check_encoding($q, 'UTF-8') ? mb_substr(trim($q), 0, 80) : '';
        $status = $_GET['status'] ?? '';
        $status = in_array($status, $entity === 'services' ? ['active','inactive'] : ['pending','published','hidden'], true) ? $status : '';
        $rows = [];
        if (!$detail) {
            $where = ['1=1'];
            $params = [];
            if ($entity === 'services') {
                $sql = 'SELECT id, work_type, work_category, is_active FROM services';
                if ($classification !== '') {
                    $where[] = 'work_type = ?';
                    $params[] = $classification;
                }
                if ($status !== '') {
                    $where[] = 'is_active = ?';
                    $params[] = $status === 'active' ? 1 : 0;
                }
                if ($q !== '') {
                    $where[] = 'LOCATE(?, COALESCE(work_category, \'\')) > 0';
                    $params[] = $q;
                }
                $order = 'work_type, work_category, id';
            } else {
                $sql = 'SELECT id, title, topic_type, publication_status FROM news';
                if ($status !== '') {
                    $where[] = 'publication_status = ?';
                    $params[] = $status;
                }
                if ($q !== '') {
                    $where[] = 'LOCATE(?, COALESCE(title, \'\')) > 0';
                    $params[] = $q;
                }
                $order = 'news_date DESC, id DESC';
            }
            $stmt = $pdo->prepare($sql . ' WHERE ' . implode(' AND ', $where) . ' ORDER BY ' . $order . ' LIMIT 500');
            $stmt->execute($params);
            $rows = $stmt->fetchAll();
        }
        session_write_close();
        require __DIR__ . '/templates/admin-content.php';
    } catch (Throwable $e) {
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_write_close();
        }
        error_log('BSSLLC content administration request failed');
        http_response_code(503);
        echo 'Content administration temporarily unavailable.';
    }
}
