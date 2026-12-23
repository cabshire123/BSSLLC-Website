<?php
declare(strict_types=1);

function bssllcEscape(string|int|float|null $value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function bssllcRoutes(): array
{
    return [
        'home' => ['index.php', 'Bulldog Safety Services | Workplace Safety & Training'],
        'services' => ['services.php', 'Safety Services | Bulldog Safety Services'],
        'training' => ['training.php', 'Safety Training | Bulldog Safety Services'],
        'feedback' => ['feedback.php', 'Customer Feedback | Bulldog Safety Services'],
        'news' => ['news.php', 'News | Bulldog Safety Services'],
        'contact' => ['contact.php', 'Contact | Bulldog Safety Services'],
    ];
}

function bssllcRender(string $page, array $pageData = []): void
{
    $routes = bssllcRoutes();
    if (!isset($routes[$page])) {
        http_response_code(404);
        return;
    }

    $title = $routes[$page][1];
    $description = 'Bulldog Safety Services, LLC provides customized workplace safety training, program development and consulting in Broussard, Louisiana.';
    if (!headers_sent()) {
        header('Content-Type: text/html; charset=UTF-8');
        header('X-Robots-Tag: noindex, nofollow');
        header('X-Content-Type-Options: nosniff');
        header('Referrer-Policy: strict-origin-when-cross-origin');
        header('Content-Security-Policy: default-src \'self\'; style-src \'self\'; img-src \'self\'; object-src \'none\'; base-uri \'none\'; frame-ancestors \'none\'; form-action \'self\'');
    }

    require __DIR__ . '/templates/header.php';
    require __DIR__ . '/pages/' . $page . '.php';
    require __DIR__ . '/templates/footer.php';
}

function bssllcPublicDatabase(): PDO
{
    require_once __DIR__ . '/bootstrap.php';
    return bssllcDatabase();
}

function bssllcCatalogTypes(): array
{
    return ['Program Development & Implementation', 'Service', 'Training Courses'];
}

function bssllcCatalog(string $search = '', array $types = []): array
{
    return bssllcCatalogRows(bssllcPublicDatabase(), $search, $types);
}

function bssllcCatalogRows(PDO $pdo, string $search = '', array $types = []): array
{
    $types = $types ?: bssllcCatalogTypes();
    foreach ($types as $type) {
        if (!in_array($type, bssllcCatalogTypes(), true)) {
            throw new InvalidArgumentException('Invalid catalog classification.');
        }
    }
    $sql = "SELECT work_type, work_category FROM services
              WHERE is_active = 1 AND work_category IS NOT NULL AND TRIM(work_category) <> ''
              AND work_type IN (" . implode(',', array_fill(0, count($types), '?')) . ")";
    $parameters = array_values($types);
    if ($search !== '') {
        $sql .= " AND (LOCATE(?, work_type) > 0 OR LOCATE(?, work_category) > 0)";
        array_push($parameters, $search, $search);
    }
    $sql .= ' ORDER BY display_order, work_category, id LIMIT 500';
    $stmt = $pdo->prepare($sql);
    $stmt->execute($parameters);
    return $stmt->fetchAll();
}

function bssllcPublicFeedback(): array
{
    $pdo = bssllcPublicDatabase();
    $filter = "publication_status = 'published' AND review_status IN ('clear','reviewed')";
    $summary = $pdo->query(
        "SELECT COUNT(*) AS count, AVG(rating) AS average_rating
         FROM feedback WHERE $filter AND rating BETWEEN 1 AND 10"
    )->fetch();
    $comments = $pdo->query(
        "SELECT rating, comments FROM feedback WHERE $filter
             AND comments IS NOT NULL AND TRIM(comments) <> ''
         ORDER BY submitted_at DESC, id DESC LIMIT 50"
    )->fetchAll();
    return ['summary' => $summary, 'comments' => $comments];
}

function bssllcPublicNews(): array
{
    $pdo = bssllcPublicDatabase();
    return $pdo->query(
        "SELECT title, story, news_date, topic_type FROM news
          WHERE publication_status = 'published'
          ORDER BY news_date DESC, id DESC LIMIT 50"
    )->fetchAll();
}
