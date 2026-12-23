<?php
declare(strict_types=1);

function bssllcFeedbackClock(): DateTimeImmutable
{
    return new DateTimeImmutable('now', new DateTimeZone('America/Chicago'));
}

function bssllcValidateFeedback(array $input, DateTimeImmutable $now): array
{
    $fields = [
        'participant_name' => '', 'job_title' => '', 'company' => '',
        'class_date' => '', 'rating' => '', 'comments' => '',
    ];
    $errors = [];
    $required = ['participant_name' => 'Name', 'job_title' => 'Job title', 'company' => 'Company'];
    foreach ($fields as $key => $_) {
        $raw = $input[$key] ?? '';
        if (!is_string($raw) || !mb_check_encoding($raw, 'UTF-8')) {
            $errors[$key] = 'Invalid field format.';
            continue;
        }
        // Strip surrounding whitespace but retain internal text and line breaks.
        $fields[$key] = trim($raw);
    }
    foreach ($required as $key => $label) {
        if (!isset($errors[$key])) {
            if ($fields[$key] === '') {
                $errors[$key] = $label . ' is required.';
            } elseif (mb_strlen($fields[$key]) > 50 || preg_match('/[\x00-\x1F\x7F]/u', $fields[$key])) {
                $errors[$key] = $label . ' must contain no control characters and be 50 characters or fewer.';
            }
        }
    }
    if (!isset($errors['class_date'])) {
        $date = preg_match('/^\d{4}-\d{2}-\d{2}$/D', $fields['class_date'])
            ? DateTimeImmutable::createFromFormat('!Y-m-d', $fields['class_date'], $now->getTimezone()) : false;
        if (!$date || $date->format('Y-m-d') !== $fields['class_date']
            || $date->format('Y-m-d') < '2000-01-01' || $date > $now->setTime(0, 0)) {
            $errors['class_date'] = 'Enter a valid class date between January 1, 2000 and today.';
        }
    }
    if (!isset($errors['rating']) && !preg_match('/^(?:[1-9]|10)$/D', $fields['rating'])) {
        $errors['rating'] = 'Select a rating from 1 to 10.';
    }
    if (!isset($errors['comments']) && (mb_strlen($fields['comments']) > 4000 || str_contains($fields['comments'], "\0"))) {
        $errors['comments'] = 'Comments must contain no null characters and be 4,000 characters or fewer.';
    }
    // Do not echo overly large invalid values back in the form.
    foreach (['participant_name'=>50,'job_title'=>50,'company'=>50,'class_date'=>10,'rating'=>2,'comments'=>4000] as $key => $length) {
        $fields[$key] = mb_substr($fields[$key], 0, $length);
    }
    return ['fields' => $fields, 'errors' => $errors];
}

function bssllcInsertFeedback(PDO $pdo, array $fields, DateTimeImmutable $now): int
{
    $stmt = $pdo->prepare(
        "INSERT INTO feedback
            (source, participant_name, job_title, company, class_date,
             comments, submitted_at, rating, review_status, publication_status)
         VALUES
            ('website', :name, :job, :company, :class_date,
             :comments, :submitted_at, :rating, 'pending', 'pending')"
    );
    $stmt->bindValue(':name', $fields['participant_name']);
    $stmt->bindValue(':job', $fields['job_title']);
    $stmt->bindValue(':company', $fields['company']);
    $stmt->bindValue(':class_date', $fields['class_date']);
    $stmt->bindValue(':comments', $fields['comments'] === '' ? null : $fields['comments'], $fields['comments'] === '' ? PDO::PARAM_NULL : PDO::PARAM_STR);
    $stmt->bindValue(':submitted_at', $now->format('Y-m-d H:i:s.u'));
    $stmt->bindValue(':rating', (int)$fields['rating'], PDO::PARAM_INT);
    $stmt->execute();
    return (int)$pdo->lastInsertId();
}

function bssllcFeedbackSession(): void
{
    if (session_status() !== PHP_SESSION_NONE) {
        throw new RuntimeException('Unexpected existing session.');
    }
    session_name('BSSLLC_FEEDBACK');
    if (!@session_start([
        'use_strict_mode' => 1,
        'use_only_cookies' => 1,
        'cookie_secure' => 1,
        'cookie_httponly' => 1,
        'cookie_samesite' => 'Lax',
        'cookie_path' => '/',
        'cookie_lifetime' => 0,
    ])) {
        throw new RuntimeException('Unable to initialize feedback session.');
    }
    if (!isset($_SESSION['feedback_token']) || !is_string($_SESSION['feedback_token'])) {
        $_SESSION['feedback_token'] = bin2hex(random_bytes(32));
    }
}

function bssllcPrepareFeedbackRequest(): array
{
    $now = bssllcFeedbackClock();
    $state = bssllcValidateFeedback([], $now);
    $state['errors'] = [];
    $state['available'] = false;
    $state['success'] = false;
    $state['token'] = '';
    $state['today'] = $now->format('Y-m-d');

    header('Cache-Control: no-store, private');
    try {
        bssllcFeedbackSession();
        $state['available'] = true;
        $state['token'] = $_SESSION['feedback_token'];

        $method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
        if ($method === 'GET' || $method === 'HEAD') {
            $state['success'] = !empty($_SESSION['feedback_success']);
            unset($_SESSION['feedback_success']);
            session_write_close();
            return $state;
        }

        if ($method !== 'POST') {
            http_response_code(405);
            header('Allow: GET, HEAD, POST');
            session_write_close();
            exit;
        }

        $token = $_POST['csrf_token'] ?? null;
        if (!is_string($token) || !hash_equals($_SESSION['feedback_token'], $token)
            || (int)($_SERVER['CONTENT_LENGTH'] ?? 0) > 65536) {
            $state['errors']['general'] = 'The form expired or was invalid. Please complete it again.';
            http_response_code(400);
            session_write_close();
            return $state;
        }

        $honey = $_POST['website'] ?? null;
        if (!is_string($honey) || $honey !== '') {
            $state['errors']['general'] = 'The form could not be accepted. Please try again.';
            http_response_code(400);
            session_write_close();
            return $state;
        }

        if ((int)($_SESSION['feedback_last_success'] ?? 0) > time() - 30) {
            $state['errors']['general'] = 'Please wait at least 30 seconds before submitting additional feedback.';
            http_response_code(429);
            session_write_close();
            return $state;
        }

        $validated = bssllcValidateFeedback($_POST, $now);
        $state['fields'] = $validated['fields'];
        $state['errors'] = $validated['errors'];
        if ($state['errors']) {
            http_response_code(422);
            session_write_close();
            return $state;
        }

        // Rotate the form token before writing to prevent duplicate submissions.
        $_SESSION['feedback_token'] = bin2hex(random_bytes(32));
        $state['token'] = $_SESSION['feedback_token'];
        bssllcInsertFeedback(bssllcPublicDatabase(), $state['fields'], $now);
        $_SESSION['feedback_last_success'] = time();
        $_SESSION['feedback_success'] = true;
        session_write_close();

        // Post/redirect/get avoids resubmission on refresh.
        header('Location: feedback.php#feedback-form', true, 303);
        exit;
    } catch (Throwable $e) {
        error_log('BSSLLC feedback form: request processing unavailable');
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_write_close();
        }
        $state['errors']['general'] = 'Feedback could not be submitted. Please contact our office or try again later.';
        http_response_code(503);
        return $state;
    }
}
