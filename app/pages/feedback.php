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
  <div class="subpage-call"><p>The online feedback submission form is being prepared. In the meantime, contact our team.</p><a href="contact.php" class="button primary">Contact us</a></div>
</section>
