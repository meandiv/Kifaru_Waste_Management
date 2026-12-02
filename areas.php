<?php
require __DIR__ . '/config/config.php';
require __DIR__ . '/config/db.php';
$nonce = csp_nonce();
$areas = db()->query(
    'SELECT sa.name AS area_name, c.name AS county_name, e.name AS estate_name
     FROM service_areas sa
     LEFT JOIN counties c ON c.id=sa.county_id
     LEFT JOIN service_area_estates sae ON sae.area_id=sa.id
     LEFT JOIN estates e ON e.id=sae.estate_id
     WHERE sa.is_active=1
     ORDER BY sa.name,e.name'
)->fetchAll();
$search = trim((string) ($_GET['location'] ?? ''));
$covered = false;
if ($search !== '') {
    $coverage = db()->prepare(
        'SELECT COUNT(*) FROM service_areas sa
         LEFT JOIN service_area_estates sae ON sae.area_id=sa.id
         LEFT JOIN estates e ON e.id=sae.estate_id
         WHERE sa.is_active=1 AND (LOWER(sa.name)=LOWER(?) OR LOWER(e.name)=LOWER(?))'
    );
    $coverage->execute([$search, $search]);
    $covered = (int) $coverage->fetchColumn() > 0;
}
?>
<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Service areas | <?=e(APP_NAME)?></title><link rel="icon" href="<?=e(BASE_URL)?>/assets/kifaru-mark.svg"><link rel="stylesheet" href="<?=e(BASE_URL)?>/assets/site.css"></head><body>
<header class="site-header"><nav class="site-nav"><a class="brand" href="<?=e(BASE_URL)?>/"><img class="brand-logo" src="<?=e(BASE_URL)?>/assets/kifaru-logo.svg" alt="Kifaru Waste Solutions Firm"></a><button class="menu-toggle" type="button" aria-expanded="false" aria-controls="main-links">Menu</button><div class="nav-links" id="main-links"><a href="<?=e(BASE_URL)?>/">Home</a><a href="<?=e(BASE_URL)?>/services.php">Services</a><a href="<?=e(BASE_URL)?>/how-it-works.php">How it works</a><a href="<?=e(BASE_URL)?>/areas.php">Service areas</a><a href="<?=e(BASE_URL)?>/about.php">About</a><a href="<?=e(BASE_URL)?>/contact.php">Contact</a><a href="<?=e(BASE_URL)?>/auth/login.php">Login</a><a class="button" href="<?=e(BASE_URL)?>/auth/register.php">Request collection</a></div></nav></header>
<main><section class="section"><div class="section-head"><span class="eyebrow">Coverage check</span><h1>Is your area on our service list?</h1><p>Coverage is based on current service-area settings. A final service check still happens when operations reviews your request.</p></div>
<form class="app-card" method="get"><label class="field"><span>Enter an area or estate</span><input name="location" value="<?=e($search)?>" required placeholder="For example: Nairobi"></label><button class="button" type="submit">Check coverage</button></form>
<?php if($search!==''):?><div class="alert <?= $covered?'success':'error' ?>" role="status"><?= $covered?'“'.e($search).'” matches a configured service area. Final availability is confirmed by operations.':'“'.e($search).'” is not listed. Please contact Kifaru to ask about coverage.' ?></div><?php endif?>
</section>
<section class="section alt"><div class="section-head"><h2>Currently configured areas</h2><p>Only configured coverage appears here. Location information is not inferred from nearby counties or estates.</p></div>
<?php if($areas):?><div class="table-wrap app-card"><table class="data-table"><thead><tr><th>Service area</th><th>County</th><th>Configured estates</th></tr></thead><tbody><?php foreach($areas as $area):?><tr><td><?=e($area['area_name'])?></td><td><?=e($area['county_name']??'')?></td><td><?=e($area['estate_name']??'Area-wide')?></td></tr><?php endforeach?></tbody></table></div><?php else:?><div class="empty-state">Kifaru has not published service-area coverage yet.</div><?php endif?>
</section></main>
<footer class="site-footer"><div class="footer-grid"><div><a class="brand" href="<?=e(BASE_URL)?>/"><img class="brand-logo" src="<?=e(BASE_URL)?>/assets/kifaru-logo-white.svg" alt="Kifaru Waste Solutions Firm"></a></div><div><h3>Explore</h3><a href="<?=e(BASE_URL)?>/services.php">Services</a><a href="<?=e(BASE_URL)?>/how-it-works.php">How it works</a></div><div><h3>Support</h3><a href="<?=e(BASE_URL)?>/contact.php">Contact</a><a href="<?=e(BASE_URL)?>/auth/login.php">Login</a></div><div><h3>Legal</h3><a href="<?=e(BASE_URL)?>/privacy.php">Privacy notice</a><a href="<?=e(BASE_URL)?>/terms.php">Terms</a></div></div><div class="footer-bottom">© <?=date('Y')?> <?=e(APP_NAME)?></div></footer><script nonce="<?=e($nonce)?>">document.querySelector('.menu-toggle').addEventListener('click',function(){var menu=document.getElementById('main-links');var open=menu.classList.toggle('is-open');this.setAttribute('aria-expanded',open?'true':'false');});</script></body></html>
