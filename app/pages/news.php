<?php
$error = false;
$articles = [];
try {
    $articles = bssllcPublicNews();
} catch (Throwable $e) {
    $error = true;
    error_log('BSSLLC news query unavailable');
}
?>
<section class="page-hero"><div class="wrap"><p class="eyebrow">Company news</p><h1>News and updates.</h1><p>Updates from Bulldog Safety Services.</p></div></section>
<section class="section wrap">
  <h2 class="page-heading">Latest announcements</h2>
  <?php if ($error): ?>
    <div class="notice">News is temporarily unavailable.</div>
  <?php elseif (!$articles): ?>
    <div class="notice">No announcements have been published yet.</div>
  <?php else: ?>
    <div class="news-list">
      <?php foreach ($articles as $article): ?>
      <article class="service">
        <?php if ($article['topic_type']): ?><p class="eyebrow"><?= bssllcEscape($article['topic_type']) ?></p><?php endif; ?>
        <h3><?= bssllcEscape($article['title'] ?: 'Announcement') ?></h3>
        <?php if ($article['news_date']): ?><p class="date-label"><?= bssllcEscape(substr((string)$article['news_date'], 0, 10)) ?></p><?php endif; ?>
        <p class="comment"><?= nl2br(bssllcEscape($article['story']), false) ?></p>
      </article>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
</section>
