<?php
declare(strict_types=1);

$site = dirname(__DIR__) . '/private/application/app/site.php';
if (!is_file($site) || !is_readable($site)) {
    http_response_code(503);
    header('Content-Type: text/plain; charset=UTF-8');
    echo 'Website temporarily unavailable.';
    exit;
}

require $site;
require dirname($site) . '/feedback-submission.php';
bssllcRender('feedback', bssllcPrepareFeedbackRequest());
