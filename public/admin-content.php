<?php
declare(strict_types=1);

$controller = dirname(__DIR__) . '/private/application/app/admin-content.php';
if (!is_file($controller) || !is_readable($controller)) {
    http_response_code(503);
    header('Content-Type: text/plain; charset=UTF-8');
    echo 'Administration temporarily unavailable.';
    exit;
}
require $controller;
bssllcContentController();
