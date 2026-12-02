<?php
require __DIR__ . '/config/config.php';
require __DIR__ . '/config/db.php';
$nonce = csp_nonce();
$services = db()->query('SELECT name, slug, waste_types FROM service_types WHERE is_active = 1 ORDER BY id')->fetchAll();
$areas = db()->query('SELECT name FROM service_areas WHERE is_active = 1 ORDER BY name')->fetchAll();
$publicContact = public_contact_details();
$serviceCopy = [
    'residential' => 'Reliable one-off collection for households, with requests and status updates in one account.',
    'apartments-estates' => 'Coordinate collection requests for apartment buildings and managed properties.',
    'commercial' => 'Collection arrangements for businesses, with bulky items reviewed and quoted by our team.',
];
$serviceImages = [
    'residential' => 'service-residential.svg',
    'apartments-estates' => 'service-estates.svg',
    'commercial' => 'service-commercial.svg',
];
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="description" content="Request waste collection for your home, apartment or business with Kifaru Waste Management.">
  <title><?= e(APP_NAME) ?> | Cleaner spaces, smarter collection</title>
  <link rel="icon" type="image/svg+xml" href="<?= e(BASE_URL) ?>/assets/kifaru-mark.svg">
  <link rel="stylesheet" href="<?= e(BASE_URL) ?>/assets/site.css">
</head>
<body>
<header class="site-header">
  <nav class="site-nav" aria-label="Main navigation">
    <a class="brand" href="<?= e(BASE_URL) ?>/"><img class="brand-logo" src="<?= e(BASE_URL) ?>/assets/kifaru-logo.svg" alt="Kifaru Waste Solutions Firm"></a>
    <button class="menu-toggle" type="button" aria-expanded="false" aria-controls="main-links">Menu</button>
    <div class="nav-links" id="main-links">
      <a href="<?= e(BASE_URL) ?>/">Home</a><a href="<?= e(BASE_URL) ?>/services.php">Services</a>
      <a href="<?= e(BASE_URL) ?>/how-it-works.php">How it works</a><a href="<?= e(BASE_URL) ?>/areas.php">Service areas</a>
      <a href="<?= e(BASE_URL) ?>/about.php">About</a><a href="<?= e(BASE_URL) ?>/contact.php">Contact</a>
      <a href="<?= e(BASE_URL) ?>/auth/login.php">Portal login</a>
      <a class="button" href="<?= e(BASE_URL) ?>/auth/register.php">Request collection</a>
    </div>
  </nav>
</header>
<main>
  <section class="hero hero-landing">
    <div class="hero-inner">
      <div>
        <span class="eyebrow">Practical collection for everyday spaces</span>
        <h1>Cleaner Spaces.<br><span class="hero-highlight">Smarter Waste</span> Management.</h1>
        <p>Collection services for homes, apartments, estates and businesses—supported by a simple way to request a pickup and follow its progress.</p>
        <div class="hero-actions"><a class="button" href="<?= e(BASE_URL) ?>/auth/register.php">Request collection</a><a class="button secondary" href="<?= e(BASE_URL) ?>/services.php">Explore our services</a></div>
      </div>
    </div>
  </section>
  <section class="section">
    <div class="section-head"><span class="eyebrow">Built around your needs</span><h2>Collection made clearer</h2><p>Useful tools for arranging service and keeping track of what happens next.</p></div>
    <div class="benefit-grid">
      <article class="benefit-card"><div class="service-icon" aria-hidden="true">◷</div><h3>Planned collection</h3><p>Choose a preferred date and time window when you submit a request.</p></article>
      <article class="benefit-card"><div class="service-icon" aria-hidden="true">✓</div><h3>Clear progress</h3><p>Follow request and job status from your customer account.</p></article>
      <article class="benefit-card"><div class="service-icon" aria-hidden="true">♻</div><h3>Responsible handling</h3><p>Tell us what you need collected so the team can review the right service.</p></article>
      <article class="benefit-card"><div class="service-icon" aria-hidden="true">▣</div><h3>Account management</h3><p>Keep properties, requests, support tickets and billing records together.</p></article>
    </div>
  </section>
  <section class="section alt">
    <div class="section-head"><span class="eyebrow">Our services</span><h2>Collection options for different spaces</h2><p>Service availability is confirmed by operations after we review your location and request.</p></div>
    <div class="service-grid">
      <?php foreach ($services as $index => $service): ?>
        <article class="service-card">
          <img class="service-image" src="<?= e(BASE_URL) ?>/assets/<?= e($serviceImages[$service['slug']] ?? 'service-commercial.svg') ?>" alt="<?= e($service['name']) ?> collection illustration">
          <div class="service-icon" aria-hidden="true"><?= ['⌂', '▤', '▰', '♻'][$index % 4] ?></div>
          <h3><?= e($service['name']) ?></h3>
          <p><?= e($serviceCopy[$service['slug']] ?? ('Collection for ' . strtolower($service['waste_types']) . ', subject to review.')) ?></p>
          <a class="button secondary" href="<?= e(BASE_URL) ?>/services.php">Service details →</a>
        </article>
      <?php endforeach; ?>
      <article class="service-card">
        <img class="service-image" src="<?= e(BASE_URL) ?>/assets/service-recycling.svg" alt="Illustration of sorting recyclable materials">
        <div class="service-icon" aria-hidden="true">♻</div><h3>Recycling enquiries</h3>
        <p>Ask about recyclable materials through an available collection service. Partner listings are planned for a later release.</p>
        <a class="button secondary" href="<?= e(BASE_URL) ?>/contact.php">Ask a question →</a>
      </article>
    </div>
  </section>
  <section class="section">
    <div class="section-head"><span class="eyebrow">How it works</span><h2>Four steps from request to collection</h2><p>Requests are reviewed by the team; your preferred slot is not confirmed until the service is approved.</p></div>
    <div class="steps">
      <article class="step"><h3>Create an account</h3><p>Add your contact details and the property that needs service.</p></article>
      <article class="step"><h3>Request collection</h3><p>Tell us the service, waste type, quantity and preferred time.</p></article>
      <article class="step"><h3>Get confirmation</h3><p>Operations reviews availability and shares any quote for your approval.</p></article>
      <article class="step"><h3>Follow the pickup</h3><p>Check progress in your account and contact the team if you need help.</p></article>
    </div>
  </section>
  <section class="section alt">
    <div class="section-head"><span class="eyebrow">Coverage</span><h2>Service areas</h2><p>Coverage is limited to areas configured by Kifaru. Confirm that your exact estate or location is covered before booking.</p></div>
    <?php if ($areas): ?><ul class="area-list"><?php foreach ($areas as $area): ?><li><?= e($area['name']) ?></li><?php endforeach; ?></ul>
    <?php else: ?><div class="empty-state">Service-area information has not been published yet. Please contact Kifaru to check coverage.</div><?php endif; ?>
    <a class="button secondary" href="<?= e(BASE_URL) ?>/areas.php">Check service areas</a>
  </section>
  <section class="section">
    <div class="portal-band"><div><span class="eyebrow">Customer account</span><h2>Keep your collection details in one place</h2><p>Manage properties, follow requests, view invoices and raise a support ticket when you need us.</p></div><a class="button" href="<?= e(BASE_URL) ?>/auth/register.php">Create an account</a></div>
  </section>
  <section class="section cta-band"><div><span class="eyebrow">Ready to get started?</span><h2>Let’s arrange your collection.</h2><p>Register and tell us what you need collected. Our team will review your request.</p></div><div class="hero-actions"><a class="button" href="<?= e(BASE_URL) ?>/auth/register.php">Request collection</a><a class="button secondary" href="<?= e(BASE_URL) ?>/contact.php">Contact us</a></div></section>
</main>
<footer class="site-footer">
  <div class="footer-grid">
    <div><a class="brand" href="<?= e(BASE_URL) ?>/"><img class="brand-logo" src="<?= e(BASE_URL) ?>/assets/kifaru-logo-white.svg" alt="Kifaru Waste Solutions Firm"></a><p>Collection services and simple account tools for homes, apartments and businesses.</p></div>
    <div><h3>Explore</h3><a href="<?= e(BASE_URL) ?>/services.php">Services</a><a href="<?= e(BASE_URL) ?>/how-it-works.php">How it works</a><a href="<?= e(BASE_URL) ?>/areas.php">Service areas</a><a href="<?= e(BASE_URL) ?>/about.php">About us</a></div>
    <div><h3>Customer care</h3><a href="<?= e(BASE_URL) ?>/contact.php">Contact</a><?php if($publicContact['phone']):?><a href="tel:<?=e($publicContact['phone'])?>"><?=e(format_phone($publicContact['phone']))?></a><?php endif?><?php if($publicContact['email']):?><a href="mailto:<?=e($publicContact['email'])?>"><?=e($publicContact['email'])?></a><?php endif?><a href="<?= e(BASE_URL) ?>/auth/customer-login.php">Customer login</a><a href="<?= e(BASE_URL) ?>/auth/staff-login.php">Staff login</a><a href="<?= e(BASE_URL) ?>/auth/admin-login.php">Administrator login</a><a href="<?= e(BASE_URL) ?>/auth/register.php">Create account</a></div>
    <div><h3>Information</h3><a href="<?= e(BASE_URL) ?>/privacy.php">Privacy notice</a><a href="<?= e(BASE_URL) ?>/terms.php">Terms of service</a></div>
  </div>
  <div class="footer-bottom">© <?= date('Y') ?> <?= e(APP_NAME) ?>. Contact and operating details are published only when verified by Kifaru.</div>
</footer>
<script nonce="<?= e($nonce) ?>">document.querySelector('.menu-toggle').addEventListener('click',function(){var menu=document.getElementById('main-links');var open=menu.classList.toggle('is-open');this.setAttribute('aria-expanded',open?'true':'false');});</script>
</body>
</html>
