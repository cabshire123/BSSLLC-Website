<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}
require dirname(__DIR__) . '/app/site.php';
require dirname(__DIR__) . '/app/feedback-submission.php';
try {
    $now = bssllcFeedbackClock();
    $sample = [
        'participant_name' => 'BSSLLC Rollback Test',
        'job_title' => 'QA',
        'company' => 'BSSLLC Test Only',
        'class_date' => $now->format('Y-m-d'),
        'rating' => '9',
        'comments' => "Rollback test only — <sample> & résumé.",
    ];
    $result = bssllcValidateFeedback($sample, $now);
    if ($result['errors']) {
        throw new RuntimeException('Valid feedback rejected.');
    }
    $cases = [
        ['rating', '0'], ['rating', '11'], ['rating', ['10']],
        ['class_date', '0111-11-10'], ['class_date', '2024-02-30'],
        ['class_date', $now->modify('+1 day')->format('Y-m-d')],
        ['participant_name', ''], ['company', str_repeat('X', 51)],
        ['job_title', "line\nbreak"], ['comments', str_repeat('X', 4001)],
    ];
    foreach ($cases as [$key, $value]) {
        $bad = $sample;
        $bad[$key] = $value;
        if (!isset(bssllcValidateFeedback($bad, $now)['errors'][$key])) {
            throw new RuntimeException('Invalid feedback accepted.');
        }
    }
    $optional = $sample;
    $optional['comments'] = '';
    if (bssllcValidateFeedback($optional, $now)['errors']) {
        throw new RuntimeException('Optional comment incorrectly required.');
    }
    echo 'FORM VALIDATION: PASS' . PHP_EOL;

    // This test creates no persistent customer record. AUTO_INCREMENT may advance.
    $pdo = bssllcPublicDatabase();
    if ($pdo->query('SELECT DATABASE()')->fetchColumn() !== 'dbs16469617') {
        throw new RuntimeException('Incorrect development database.');
    }
    $before = (int)$pdo->query('SELECT COUNT(*) FROM feedback')->fetchColumn();
    $pdo->beginTransaction();
    try {
        $id = bssllcInsertFeedback($pdo, $result['fields'], $now);
        $stmt = $pdo->prepare('SELECT source, participant_name, job_title, company, class_date, rating, comments, review_status, publication_status FROM feedback WHERE id = ?');
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        if (!$row || $row['source'] !== 'website' || $row['participant_name'] !== $sample['participant_name']
            || $row['job_title'] !== $sample['job_title'] || $row['company'] !== $sample['company']
            || $row['class_date'] !== $sample['class_date'] || (int)$row['rating'] !== 9
            || $row['comments'] !== $sample['comments'] || $row['review_status'] !== 'pending'
            || $row['publication_status'] !== 'pending') {
            throw new RuntimeException('Feedback persistence mismatch.');
        }
        echo 'TRANSACTIONAL FEEDBACK INSERT: PASS' . PHP_EOL;
        echo 'PENDING REVIEW AND PUBLICATION: PASS' . PHP_EOL;
    } finally {
        $pdo->rollBack();
    }
    $check = $pdo->prepare('SELECT COUNT(*) FROM feedback WHERE id = ?');
    $check->execute([$id]);
    if ((int)$check->fetchColumn() !== 0 || (int)$pdo->query('SELECT COUNT(*) FROM feedback')->fetchColumn() !== $before) {
        throw new RuntimeException('Rollback verification failed.');
    }
    echo 'TEST DATA ROLLBACK: PASS' . PHP_EOL;
    echo 'FEEDBACK RECORDS UNCHANGED: ' . $before . PHP_EOL;
    echo 'BSSLLC FEEDBACK SUBMISSION: PASS' . PHP_EOL;
} catch (Throwable $e) {
    fwrite(STDERR, 'BSSLLC FEEDBACK SUBMISSION: FAIL' . PHP_EOL);
    exit(1);
}
