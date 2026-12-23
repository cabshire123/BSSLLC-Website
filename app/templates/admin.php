<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow">
<title>Bulldog Safety Services — Administration</title>
<link rel="stylesheet" href="assets/admin.css">
</head>
<body>
<header class="admin-header">
  <a href="admin.php"><img src="assets/bulldog-logo.jpg" alt="Bulldog Safety Services" width="314" height="137"></a>
  <strong>Administration</strong>
  <?php if ($user): ?>
  <div class="account"><span><?= bssllcEscape($user['display_name']) ?></span><form method="post" action="admin.php"><input type="hidden" name="csrf_token" value="<?= bssllcEscape($token) ?>"><input type="hidden" name="action" value="logout"><button type="submit" class="secondary">Sign out</button></form></div>
  <?php endif; ?>
</header>
<main class="admin-wrap">
<?php if ($user): ?><nav class="title-row" aria-label="Administration sections"><a class="primary link-button" href="admin.php" aria-current="page">Feedback</a><a class="secondary link-button" href="admin-content.php?entity=services">Services and training</a><a class="secondary link-button" href="admin-content.php?entity=news">News</a></nav><?php endif; ?>
<?php if ($notice): ?><div class="success" role="status"><?= bssllcEscape((string)$notice) ?></div><?php endif; ?>
<?php if ($error): ?><div class="error" role="alert"><?= bssllcEscape($error) ?></div><?php endif; ?>
<?php if (!$user): ?>
  <section class="login-card">
    <h1>Administrator sign-in</h1>
    <p>Use your Bulldog Safety Services administrator account.</p>
    <form method="post" action="admin.php">
      <input type="hidden" name="csrf_token" value="<?= bssllcEscape($token) ?>">
      <input type="hidden" name="action" value="login">
      <label for="username">Username</label>
      <input id="username" name="username" required maxlength="100" autocomplete="username">
      <label for="password">Password</label>
      <input id="password" name="password" type="password" required autocomplete="current-password" maxlength="72">
      <button class="primary" type="submit">Sign in</button>
    </form>
    <a class="back" href="index.php">Return to website</a>
  </section>
<?php elseif ($detail): ?>
  <a class="back" href="admin.php">← Back to feedback</a>
  <div class="title-row"><div><h1>Feedback #<?= bssllcEscape($detail['id']) ?></h1><p class="muted">Submitted <?= bssllcEscape($detail['submitted_at']) ?> · <?= bssllcEscape($detail['source']) ?></p></div><span class="pill <?= bssllcEscape($detail['publication_status']) ?>"><?= bssllcEscape($detail['publication_status']) ?></span></div>
  <div class="detail-grid">
    <section class="panel">
      <h2>Submission</h2>
      <dl class="details">
        <?php foreach (['participant_name'=>'Participant','job_title'=>'Job title','company'=>'Company','class_date'=>'Class date','legacy_class_date_raw'=>'Original class date','rating'=>'Rating','review_status'=>'Review status','published_at'=>'Published at'] as $key=>$label): ?>
          <div><dt><?= bssllcEscape($label) ?></dt><dd><?= bssllcEscape($detail[$key] ?? '—') ?></dd></div>
        <?php endforeach; ?>
      </dl>
      <h2>Comments</h2>
      <div class="comment"><?= $detail['comments'] === null ? 'No comments submitted.' : nl2br(bssllcEscape($detail['comments']), false) ?></div>
      <?php if ($detail['review_note']): ?><h2>Original review notes</h2><p class="comment"><?= bssllcEscape($detail['review_note']) ?></p><?php endif; ?>
    </section>
    <section class="panel">
      <h2>Moderation</h2>
      <p>Review the rating and comment before publication. Only approved ratings and comments appear on the public site; names and employers are not displayed as separate fields.</p>
      <?php if (strcasecmp(trim((string)$detail['company']), 'BSSLLC TEST') === 0): ?>
      <div class="notice">Development test record — publication is disabled.</div>
      <?php endif; ?>
      <form method="post" action="<?= bssllcEscape(bssllcAdminQueryString(['id'=>$detail['id']])) ?>">
        <input type="hidden" name="csrf_token" value="<?= bssllcEscape($token) ?>">
        <input type="hidden" name="action" value="moderate">
        <input type="hidden" name="id" value="<?= bssllcEscape($detail['id']) ?>">
        <input type="hidden" name="updated_at" value="<?= bssllcEscape($detail['updated_at']) ?>">
        <label class="check"><input name="confirm_publish" type="checkbox" value="1"> I have checked the comment for personal or confidential information and approve its publication.</label>
        <div class="decisions">
          <?php if (strcasecmp(trim((string)$detail['company']), 'BSSLLC TEST') !== 0): ?><button class="primary" name="decision" value="publish" type="submit">Approve and publish</button><?php endif; ?>
          <button class="secondary" name="decision" value="review" type="submit">Mark reviewed — keep pending</button>
          <button class="secondary" name="decision" value="hide" type="submit">Hide — keep private</button>
        </div>
      </form>
    </section>
  </div>
<?php elseif ($listing): ?>
  <div class="title-row"><div><h1>Feedback management</h1><p class="muted">Review and manage customer feedback.</p></div><a href="feedback.php" class="secondary link-button">Public feedback page</a></div>
  <section class="panel">
    <form class="filters" method="get" action="admin.php">
      <div><label for="status">Publication</label><select id="status" name="status"><?php foreach (['pending','published','hidden','all'] as $v): ?><option value="<?= $v ?>"<?= $filters['status']===$v ? ' selected' : '' ?>><?= ucfirst($v) ?></option><?php endforeach; ?></select></div>
      <div><label for="source">Source</label><select id="source" name="source"><?php foreach (['all','legacy','website','admin'] as $v): ?><option value="<?= $v ?>"<?= $filters['source']===$v ? ' selected' : '' ?>><?= ucfirst($v) ?></option><?php endforeach; ?></select></div>
      <div><label for="review">Review</label><select id="review" name="review"><?php foreach (['all','pending','clear','flagged','reviewed'] as $v): ?><option value="<?= $v ?>"<?= $filters['review']===$v ? ' selected' : '' ?>><?= ucfirst($v) ?></option><?php endforeach; ?></select></div>
      <div><label for="q">Search ID, name or company</label><input id="q" name="q" maxlength="80" value="<?= bssllcEscape($filters['q']) ?>"></div>
      <button class="primary" type="submit">Filter</button>
    </form>
    <div class="table-title"><strong><?= bssllcEscape(number_format($listing['total'])) ?> matching records</strong><span>Page <?= bssllcEscape($listing['page']) ?> of <?= bssllcEscape($listing['maxPage']) ?></span></div>
    <?php if (!$listing['rows']): ?><p>No matching feedback records.</p><?php else: ?>
    <div class="table-scroll"><table>
      <thead><tr><th>ID</th><th>Participant</th><th>Company</th><th>Rating</th><th>Source</th><th>Review</th><th>Publication</th><th>Submitted</th><th>Action</th></tr></thead>
      <tbody><?php foreach ($listing['rows'] as $row): ?>
      <tr><td><?= bssllcEscape($row['id']) ?></td><td><?= bssllcEscape($row['participant_name'] ?? '—') ?></td><td><?= bssllcEscape($row['company'] ?? '—') ?></td><td><?= bssllcEscape($row['rating']) ?></td><td><?= bssllcEscape($row['source']) ?></td><td><span class="pill <?= bssllcEscape($row['review_status']) ?>"><?= bssllcEscape($row['review_status']) ?></span></td><td><span class="pill <?= bssllcEscape($row['publication_status']) ?>"><?= bssllcEscape($row['publication_status']) ?></span></td><td><?= bssllcEscape(substr((string)$row['submitted_at'], 0, 10)) ?></td><td><a href="<?= bssllcEscape(bssllcAdminQueryString(['id'=>$row['id']])) ?>">Review</a></td></tr>
      <?php endforeach; ?></tbody>
    </table></div>
    <?php endif; ?>
    <nav class="pagination" aria-label="Feedback pages">
      <?php if ($listing['page'] > 1): ?><a class="secondary link-button" href="<?= bssllcEscape(bssllcAdminQueryString(array_merge($filters,['page'=>$listing['page']-1]))) ?>">Previous</a><?php endif; ?>
      <?php if ($listing['page'] < $listing['maxPage']): ?><a class="secondary link-button" href="<?= bssllcEscape(bssllcAdminQueryString(array_merge($filters,['page'=>$listing['page']+1]))) ?>">Next</a><?php endif; ?>
    </nav>
  </section>
<?php endif; ?>
</main>
</body>
</html>
