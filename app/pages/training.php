<?php
$search = isset($_GET['q']) && is_string($_GET['q']) && mb_check_encoding($_GET['q'], 'UTF-8') ? mb_substr(trim($_GET['q']), 0, 80) : '';
$error = false;
$rows = [];
try {
    $rows = bssllcCatalog($search);
} catch (Throwable $e) {
    $error = true;
    error_log('BSSLLC catalog query unavailable');
}
$groups = [];
foreach ($rows as $row) {
    $category = trim((string)$row['work_category']) ?: 'Other';
    $groups[$category][] = (string)$row['work_type'];
}
?>
<section class="page-hero"><div class="wrap"><p class="eyebrow">Safety training</p><h1>Prepare your team for the work ahead.</h1><p>Explore training opportunities and discuss the courses that fit your operation.</p></div></section>
<section class="section wrap">
  <h2 class="page-heading">Service and course catalog</h2>
  <form class="catalog-search" action="training.php" method="get">
    <label for="q">Search approved catalog entries</label>
    <div class="search-row"><input name="q" id="q" type="search" maxlength="80" value="<?= bssllcEscape($search) ?>" placeholder="Search by course or category"><button class="button dark" type="submit">Search</button></div>
    <?php if ($search !== ''): ?><a class="text-link" href="training.php">Clear search</a><?php endif; ?>
  </form>
  <?php if ($error): ?>
    <div class="notice">The catalog is temporarily unavailable. Please contact our office for training information.</div>
  <?php elseif (!$groups): ?>
    <div class="notice"><?= $search === '' ? 'The online catalog is being updated. Contact our office for current course availability.' : 'No approved catalog entries match your search.' ?></div>
  <?php else: ?>
    <div class="services-grid">
      <?php foreach ($groups as $category => $items): ?>
      <article class="service"><h3><?= bssllcEscape($category) ?></h3><ul class="simple-list"><?php foreach ($items as $item): ?><li><?= bssllcEscape($item) ?></li><?php endforeach; ?></ul></article>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
  <div class="subpage-call"><p>Have a training question? Call our Broussard office for assistance.</p><a href="contact.php" class="button primary">Contact us</a></div>
</section>
