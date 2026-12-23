<?php
$error = false;
$data = ['summary' => ['count' => 0, 'average_rating' => null], 'comments' => []];
try {
    $data = bssllcPublicFeedback();
} catch (Throwable $e) {
    $error = true;
    error_log('BSSLLC feedback query unavailable');
}
?>
<section class="page-hero"><div class="wrap"><p class="eyebrow">Customer feedback</p><h1>We value your experience.</h1><p>Your feedback helps us improve the quality of our workplace training and safety services.</p></div></section>
<section class="section wrap">
  <h2 class="page-heading">Customer ratings and comments</h2>
  <?php if ($error): ?>
    <div class="notice">Customer feedback is temporarily unavailable.</div>
  <?php elseif ((int)$data['summary']['count'] > 0): ?>
    <div class="rating-panel"><strong><?= bssllcEscape(number_format((float)$data['summary']['average_rating'], 2)) ?> / 10</strong><span>Based on <?= bssllcEscape((int)$data['summary']['count']) ?> approved ratings</span></div>
  <?php else: ?>
    <div class="notice">Historical feedback and ratings are being reviewed for publication.</div>
  <?php endif; ?>
  <?php if ($data['comments']): ?>
    <div class="services-grid"><?php foreach ($data['comments'] as $row): ?>
      <article class="service"><?php if ((int)$row['rating'] >= 1 && (int)$row['rating'] <= 10): ?><p class="rating-label"><?= bssllcEscape((int)$row['rating']) ?> / 10</p><?php endif; ?><p class="comment"><?= nl2br(bssllcEscape($row['comments']), false) ?></p></article>
    <?php endforeach; ?></div>
  <?php endif; ?>
  <section id="feedback-form" class="feedback-form-panel">
    <h2 class="page-heading">Submit your class feedback</h2>
    <?php if (!empty($pageData['success'])): ?>
      <div class="form-success" role="status"><strong>Thank you for your feedback.</strong> Your submission has been received and will be reviewed by Bulldog Safety Services.</div>
    <?php endif; ?>
    <?php if (!empty($pageData['errors']['general'])): ?>
      <div class="form-error" role="alert"><?= bssllcEscape($pageData['errors']['general']) ?></div>
    <?php endif; ?>
    <?php if (!empty($pageData['available'])): ?>
      <?php $values = $pageData['fields']; $errors = $pageData['errors']; ?>
      <?php if (array_diff_key($errors, ['general'=>true])): ?>
        <div class="form-error" role="alert">Please review the highlighted fields and try again.</div>
      <?php endif; ?>
      <p>Tell us about your training experience. Fields marked with an asterisk are required.</p>
      <form action="feedback.php#feedback-form" method="post" class="feedback-form">
        <input type="hidden" name="csrf_token" value="<?= bssllcEscape($pageData['token']) ?>">
        <div class="form-trap" aria-hidden="true"><label for="website">Leave this blank</label><input type="text" id="website" name="website" autocomplete="off" tabindex="-1"></div>
        <div class="form-grid">
          <?php foreach (['participant_name'=>['Your name','name'],'job_title'=>['Job title','organization-title'],'company'=>['Company','organization']] as $field=>$detail): ?>
          <div class="form-field">
            <label for="<?= bssllcEscape($field) ?>"><?= bssllcEscape($detail[0]) ?> *</label>
            <input id="<?= bssllcEscape($field) ?>" name="<?= bssllcEscape($field) ?>" value="<?= bssllcEscape($values[$field]) ?>" maxlength="50" required autocomplete="<?= bssllcEscape($detail[1]) ?>"<?= isset($errors[$field]) ? ' aria-invalid="true" aria-describedby="' . bssllcEscape($field) . '-error"' : '' ?>>
            <?php if (isset($errors[$field])): ?><span class="field-error" id="<?= bssllcEscape($field) ?>-error"><?= bssllcEscape($errors[$field]) ?></span><?php endif; ?>
          </div>
          <?php endforeach; ?>
          <div class="form-field">
            <label for="class_date">Class date *</label>
            <input type="date" name="class_date" id="class_date" min="2000-01-01" max="<?= bssllcEscape($pageData['today']) ?>" value="<?= bssllcEscape($values['class_date']) ?>" required<?= isset($errors['class_date']) ? ' aria-invalid="true" aria-describedby="class-date-error"' : '' ?>>
            <?php if (isset($errors['class_date'])): ?><span class="field-error" id="class-date-error"><?= bssllcEscape($errors['class_date']) ?></span><?php endif; ?>
          </div>
          <div class="form-field">
            <label for="rating">Class rating *</label>
            <select id="rating" name="rating" required<?= isset($errors['rating']) ? ' aria-invalid="true" aria-describedby="rating-error"' : '' ?>>
              <option value="">Select a rating</option>
              <?php for ($rating=10; $rating>=1; $rating--): ?>
                <option value="<?= $rating ?>"<?= $values['rating'] === (string)$rating ? ' selected' : '' ?>><?= $rating ?><?= $rating===10 ? ' — Excellent' : ($rating===1 ? ' — Poor' : '') ?></option>
              <?php endfor; ?>
            </select>
            <?php if (isset($errors['rating'])): ?><span class="field-error" id="rating-error"><?= bssllcEscape($errors['rating']) ?></span><?php endif; ?>
          </div>
        </div>
        <div class="form-field">
          <label for="comments">Comments (optional)</label>
          <textarea id="comments" name="comments" rows="6" maxlength="4000"<?= isset($errors['comments']) ? ' aria-invalid="true" aria-describedby="comments-error"' : '' ?>><?= bssllcEscape($values['comments']) ?></textarea>
          <?php if (isset($errors['comments'])): ?><span class="field-error" id="comments-error"><?= bssllcEscape($errors['comments']) ?></span><?php endif; ?>
        </div>
        <p class="form-privacy">Your name, job title and company are retained for internal review. Approved ratings and comments may be published without your identity. Please do not include confidential or sensitive information in your comments.</p>
        <button type="submit" class="button primary">Submit feedback</button>
      </form>
    <?php elseif (empty($pageData['errors']['general'])): ?>
      <p>Contact our team for feedback assistance.</p>
    <?php endif; ?>
  </section>
</section>
