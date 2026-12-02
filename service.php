<?php
require __DIR__ . '/config/config.php';
require __DIR__ . '/config/db.php';
$nonce = csp_nonce();
$slug = trim((string) ($_GET['slug'] ?? ''));
$stmt = db()->prepare('SELECT name,slug,waste_types FROM service_types WHERE slug=? AND is_active=1');
$stmt->execute([$slug]);
$service = $stmt->fetch();
if (!$service) { http_response_code(404); exit('Service not found.'); }
$copy = [
    'residential' => 'Request a household collection, provide the address and landmark, and follow progress through your customer account.',
    'apartments-estates' => 'Submit the property and access information so operations can review the collection arrangement for your building or estate.',
    'commercial' => 'Share the waste category and estimated quantity. Bulky and commercial requests may need a manual quote before confirmation.',
];
$serviceImages = [
    'residential' => 'service-residential.svg',
    'apartments-estates' => 'service-estates.svg',
    'commercial' => 'service-commercial.svg',
];
$serviceImage = $serviceImages[$service['slug']] ?? 'service-commercial.svg';
?>
<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title><?=e($service['name'])?> | <?=e(APP_NAME)?></title><link rel="icon" href="<?=e(BASE_URL)?>/assets/kifaru-mark.svg"><link rel="stylesheet" href="<?=e(BASE_URL)?>/assets/site.css"></head><body>
<header class="site-header"><nav class="site-nav"><a class="brand" href="<?=e(BASE_URL)?>/"><img class="brand-logo" src="<?=e(BASE_URL)?>/assets/kifaru-logo.svg" alt="Kifaru Waste Solutions Firm"></a><a class="button" href="<?=e(BASE_URL)?>/auth/register.php">Request collection</a></nav></header>
<main><section class="hero"><div class="hero-inner"><div><span class="eyebrow">Service details</span><h1><?=e($service['name'])?></h1><p><?=e($copy[$service['slug']]??'Let us know what needs collecting and the operations team will review coverage and availability.')?></p><div class="hero-actions"><a class="button" href="<?=e(BASE_URL)?>/auth/register.php">Request service</a><a class="button secondary" href="<?=e(BASE_URL)?>/services.php">All services</a></div></div><div class="hero-art"><img src="<?=e(BASE_URL)?>/assets/<?=e($serviceImage)?>" alt="<?=e($service['name'])?> collection illustration"></div></div></section><section class="section"><div class="section-head"><h2>Accepted material types</h2><p><?=e($service['waste_types'])?></p></div><div class="app-card"><p>Service availability depends on your location and current operations. Submitting a request does not reserve a collection slot until the request is confirmed.</p><a href="<?=e(BASE_URL)?>/areas.php">Check service areas</a></div></section></main>
<footer class="site-footer"><a href="<?=e(BASE_URL)?>/contact.php">Contact us</a><a href="<?=e(BASE_URL)?>/privacy.php">Privacy</a><a href="<?=e(BASE_URL)?>/terms.php">Terms</a></footer></body></html>
