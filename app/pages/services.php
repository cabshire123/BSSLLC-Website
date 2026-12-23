<section class="page-hero"><div class="wrap"><p class="eyebrow">Safety services</p><h1>Solutions for a safer workplace.</h1><p>Practical workplace safety support tailored to your company's needs.</p></div></section>
<section class="section wrap">
  <div class="services-grid">
    <article class="service"><h3>Safety program development</h3><p>Develop and implement workplace safety programs tailored to your operation.</p></article>
    <article class="service"><h3>Project safety personnel</h3><p>Safety support for contractors and project teams.</p></article>
    <article class="service"><h3>Audits and consulting</h3><p>On-site and remote auditing, safety consulting and guidance for improvement.</p></article>
    <article class="service"><h3>Incident investigation</h3><p>Accident and incident review, root cause analysis and claims management support.</p></article>
    <article class="service"><h3>Customized training</h3><p>Workplace safety training designed around employee responsibilities and hazards.</p><a class="text-link" href="training.php">Explore training</a></article>
    <article class="service service-call"><h3>Discuss your operation</h3><p>Our team can help determine which services meet your needs.</p><a href="contact.php">Contact Bulldog →</a></article>
  </div>
</section>

<?php
$serviceError = false;
$serviceRows = [];
try {
    $serviceRows = bssllcCatalog('', ['Program Development & Implementation', 'Service']);
} catch (Throwable $e) {
    $serviceError = true;
    error_log('BSSLLC service catalog query unavailable');
}
?>
<section class="section wrap">
  <h2 class="page-heading">Safety program and service catalog</h2>
  <?php if ($serviceError): ?>
    <div class="notice">The catalog is temporarily unavailable. Contact our office for service information.</div>
  <?php elseif (!$serviceRows): ?>
    <div class="notice">Our online service catalog is being updated. Contact our office for details.</div>
  <?php else: ?>
    <?php foreach (['Program Development & Implementation', 'Service'] as $classification): ?>
      <?php $items = array_filter($serviceRows, static fn(array $row): bool => $row['work_type'] === $classification); ?>
      <?php if ($items): ?>
      <h3><?= bssllcEscape($classification === 'Service' ? 'Services' : $classification) ?></h3>
      <div class="services-grid">
        <?php foreach ($items as $row): ?>
        <article class="service"><h3><?= bssllcEscape($row['work_category']) ?></h3></article>
        <?php endforeach; ?>
      </div>
      <?php endif; ?>
    <?php endforeach; ?>
  <?php endif; ?>
</section>
