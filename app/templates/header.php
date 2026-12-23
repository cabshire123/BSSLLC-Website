<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="robots" content="noindex, nofollow">
  <meta name="description" content="<?= bssllcEscape($description) ?>">
  <title><?= bssllcEscape($title) ?></title>
  <link rel="stylesheet" href="assets/site.css">
</head>
<body id="top">
  <a class="skip" href="#main">Skip to content</a>
  <div class="contact-bar">
    <div class="wrap contact-bar-inner">
      <span>Serving the Gulf Coast from Broussard, Louisiana</span>
      <div class="header-shortcuts">
      <a href="tel:+13374061646">Call 337-406-1646</a>
      <a class="admin-login-link" href="admin.php">Admin Login</a>
    </div>
    </div>
  </div>
  <header class="header">
    <div class="wrap header-inner">
      <a href="index.php" class="brand" aria-label="Bulldog Safety Services home">
        <img src="assets/bulldog-logo.jpg" alt="Bulldog Safety Services, LLC" width="314" height="137">
      </a>
      <nav aria-label="Main navigation">
        <?php foreach (['services'=>'Services','training'=>'Training','feedback'=>'Feedback','news'=>'News','contact'=>'Contact us'] as $key => $label): ?>
          <a href="<?= bssllcEscape($routes[$key][0]) ?>"<?= $key === 'contact' ? ' class="nav-cta"' : '' ?><?= $page === $key ? ' aria-current="page"' : '' ?>><?= bssllcEscape($label) ?></a>
        <?php endforeach; ?>
      </nav>
    </div>
  </header>
  <main id="main">
