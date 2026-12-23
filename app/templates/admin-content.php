<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow">
<title>Catalog and news — Bulldog Safety Services</title>
<link rel="stylesheet" href="assets/admin.css">
</head>
<body>
<header class="admin-header">
  <a href="admin.php"><img src="assets/bulldog-logo.jpg" alt="Bulldog Safety Services" width="314" height="137"></a>
  <strong>Administration</strong>
  <div class="account"><span><?= bssllcEscape($user['display_name']) ?></span><form method="post" action="admin.php"><input type="hidden" name="csrf_token" value="<?= bssllcEscape($token) ?>"><input type="hidden" name="action" value="logout"><button type="submit" class="secondary">Sign out</button></form></div>
</header>
<main class="admin-wrap">
<nav class="title-row" aria-label="Administration sections"><a class="secondary link-button" href="admin.php">Feedback</a><a class="<?= $entity === 'services' ? 'primary' : 'secondary' ?> link-button" href="admin-content.php?entity=services">Services and training</a><a class="<?= $entity === 'news' ? 'primary' : 'secondary' ?> link-button" href="admin-content.php?entity=news">News</a></nav>
<?php if ($notice): ?><div class="success" role="status"><?= bssllcEscape($notice) ?></div><?php endif; ?>
<?php if ($error): ?><div class="error" role="alert"><?= bssllcEscape($error) ?></div><?php endif; ?>
<?php if ($detail): ?>
  <a class="back" href="<?= bssllcEscape(bssllcContentUrl($entity)) ?>">← Back to list</a>
  <h1><?= bssllcEscape($detail[$entity === 'services' ? 'work_category' : 'title'] ?: 'Untitled legacy record') ?></h1>
  <p class="muted">Record #<?= bssllcEscape($detail['id']) ?></p>
  <div class="detail-grid">
    <section class="panel">
      <h2>Original record</h2>
      <dl class="details">
      <?php $fields = $entity === 'services'
          ? ['legacy_work_id'=>'Legacy ID','legacy_source_row'=>'Source row','work_type'=>'Classification','work_category'=>'Original title']
          : ['legacy_news_id'=>'Legacy ID','legacy_source_row'=>'Source row','topic_type'=>'Topic','news_date'=>'Article date','legacy_news_date_raw'=>'Original date','url'=>'Original URL (not displayed publicly)','published_at'=>'Published at']; ?>
      <?php foreach ($fields as $key=>$label): ?>
        <div><dt><?= bssllcEscape($label) ?></dt><dd><?= nl2br(bssllcEscape($detail[$key] ?? '—'), false) ?></dd></div>
      <?php endforeach; ?>
      </dl>
      <?php if ($entity === 'news'): ?><h2>Original article</h2><div class="comment"><?= nl2br(bssllcEscape($detail['story']), false) ?></div><?php endif; ?>
    </section>
    <section class="panel">
      <h2>Publication</h2>
      <?php $current = $entity === 'services' ? ((int)$detail['is_active'] ? 'Active' : 'Inactive') : ucfirst($detail['publication_status']); ?>
      <p>Current status: <strong><?= bssllcEscape($current) ?></strong></p>
      <p>Only approve current, customer-authorized content. This action changes visibility, not the original imported values.</p>
      <form method="post" action="<?= bssllcEscape(bssllcContentUrl($entity, (int)$detail['id'])) ?>">
        <input type="hidden" name="csrf_token" value="<?= bssllcEscape($token) ?>">
        <input type="hidden" name="updated_at" value="<?= bssllcEscape($detail['updated_at']) ?>">
        <label class="check"><input name="confirm" type="checkbox" value="1"> I have reviewed this record and confirm it is approved for public display.</label>
        <div class="decisions">
        <?php if ($entity === 'services'): ?>
          <button type="submit" class="primary" name="decision" value="activate">Approve and activate</button>
          <button type="submit" class="secondary" name="decision" value="deactivate">Deactivate — keep private</button>
        <?php else: ?>
          <button type="submit" class="primary" name="decision" value="publish">Approve and publish</button>
          <button type="submit" class="secondary" name="decision" value="pending">Return to pending</button>
          <button type="submit" class="secondary" name="decision" value="hide">Hide — keep private</button>
        <?php endif; ?>
        </div>
      </form>
    </section>
  </div>
<?php else: ?>
  <div class="title-row"><div><h1><?= $entity === 'services' ? 'Services and training catalog' : 'News management' ?></h1><p class="muted">Review imported records individually before making them public.</p></div></div>
  <section class="panel">
    <form class="filters" method="get" action="admin-content.php">
      <input type="hidden" name="entity" value="<?= bssllcEscape($entity) ?>">
      <?php if ($entity === 'services'): ?>
      <div><label for="classification">Classification</label><select id="classification" name="classification"><option value="">All classifications</option><?php foreach (bssllcCatalogTypes() as $type): ?><option value="<?= bssllcEscape($type) ?>"<?= $classification === $type ? ' selected' : '' ?>><?= bssllcEscape($type) ?></option><?php endforeach; ?></select></div>
      <?php endif; ?>
      <div><label for="status">Status</label><select id="status" name="status"><option value="">All statuses</option><?php foreach ($entity === 'services' ? ['active','inactive'] : ['pending','published','hidden'] as $value): ?><option value="<?= bssllcEscape($value) ?>"<?= $status === $value ? ' selected' : '' ?>><?= ucfirst($value) ?></option><?php endforeach; ?></select></div>
      <div><label for="q">Search title</label><input id="q" name="q" maxlength="80" value="<?= bssllcEscape($q) ?>"></div>
      <button class="primary" type="submit">Filter</button>
    </form>
    <div class="table-title"><strong><?= count($rows) ?> matching records</strong></div>
    <?php if (!$rows): ?><p>No matching records.</p><?php else: ?>
    <div class="table-scroll"><table>
      <thead><tr><th>ID</th><th>Title</th><th><?= $entity === 'services' ? 'Classification' : 'Topic' ?></th><th>Status</th><th>Action</th></tr></thead>
      <tbody>
      <?php foreach ($rows as $row): ?>
        <?php $state = $entity === 'services' ? ((int)$row['is_active'] ? 'active' : 'inactive') : $row['publication_status']; ?>
        <tr><td><?= bssllcEscape($row['id']) ?></td><td><?= nl2br(bssllcEscape($row[$entity === 'services' ? 'work_category' : 'title'] ?? '—'), false) ?></td><td><?= bssllcEscape($row[$entity === 'services' ? 'work_type' : 'topic_type'] ?? '—') ?></td><td><span class="pill <?= bssllcEscape($state === 'active' ? 'published' : ($state === 'inactive' ? 'hidden' : $state)) ?>"><?= bssllcEscape($state) ?></span></td><td><a href="<?= bssllcEscape(bssllcContentUrl($entity, (int)$row['id'])) ?>">Review</a></td></tr>
      <?php endforeach; ?>
      </tbody>
    </table></div>
    <?php endif; ?>
  </section>
<?php endif; ?>
</main>
</body>
</html>
