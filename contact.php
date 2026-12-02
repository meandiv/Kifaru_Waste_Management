<?php
require __DIR__ . '/config/config.php';
require __DIR__ . '/config/db.php';
$nonce = csp_nonce();
$error = '';
$publicContact = public_contact_details();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $name = trim((string) ($_POST['full_name'] ?? ''));
    $phone = normalize_phone((string) ($_POST['phone'] ?? ''));
    $email = trim((string) ($_POST['email'] ?? ''));
    $subject = trim((string) ($_POST['subject'] ?? ''));
    $message = trim((string) ($_POST['message'] ?? ''));
    if (strlen($name) < 3 || strlen($name) > 120) $error = 'Enter your name.';
    elseif (!$phone) $error = 'Enter a valid Kenyan mobile number.';
    elseif ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) $error = 'Enter a valid email address.';
    elseif (strlen($subject) < 3 || strlen($subject) > 160 || strlen($message) < 10) $error = 'Enter a subject and a message of at least 10 characters.';
    else {
        $stmt = db()->prepare('INSERT INTO public_enquiries (full_name,phone,email,subject,message) VALUES (?,?,?,?,?)');
        $stmt->execute([$name, $phone, $email !== '' ? $email : null, $subject, $message]);
        $id = (int) db()->lastInsertId();
        audit_log('public_enquiry_created', 'public_enquiry', $id);
        flash('success', 'Your enquiry has been sent to the team. We will follow up using the phone number you provided.');
        redirect('contact.php');
    }
}
?>
<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Contact | <?=e(APP_NAME)?></title><link rel="icon" href="<?=e(BASE_URL)?>/assets/kifaru-mark.svg"><link rel="stylesheet" href="<?=e(BASE_URL)?>/assets/site.css"></head><body>
<header class="site-header"><nav class="site-nav"><a class="brand" href="<?=e(BASE_URL)?>/"><img class="brand-logo" src="<?=e(BASE_URL)?>/assets/kifaru-logo.svg" alt="Kifaru Waste Solutions Firm"></a><button class="menu-toggle" type="button" aria-expanded="false" aria-controls="main-links">Menu</button><div class="nav-links" id="main-links"><a href="<?=e(BASE_URL)?>/">Home</a><a href="<?=e(BASE_URL)?>/services.php">Services</a><a href="<?=e(BASE_URL)?>/how-it-works.php">How it works</a><a href="<?=e(BASE_URL)?>/areas.php">Service areas</a><a href="<?=e(BASE_URL)?>/about.php">About</a><a href="<?=e(BASE_URL)?>/contact.php">Contact</a><a href="<?=e(BASE_URL)?>/auth/login.php">Login</a><a class="button" href="<?=e(BASE_URL)?>/auth/register.php">Request collection</a></div></nav></header>
<main><section class="section"><div class="section-head"><span class="eyebrow">Talk to the team</span><h1>How can we help?</h1><p>Send an enquiry and Kifaru staff will follow up by phone. Do not send payment PINs or sensitive identity documents.</p></div>
<?php if($publicContact['phone']||$publicContact['email']):?><div class="app-card"><h2>Verified contact details</h2><?php if($publicContact['phone']):?><p><strong>Phone:</strong> <a href="tel:<?=e($publicContact['phone'])?>"><?=e(format_phone($publicContact['phone']))?></a></p><?php endif?><?php if($publicContact['email']):?><p><strong>Email:</strong> <a href="mailto:<?=e($publicContact['email'])?>"><?=e($publicContact['email'])?></a></p><?php endif?></div><?php endif?>
<?php if($notice=flash('success')):?><p class="alert success"><?=e($notice)?></p><?php endif;if($error):?><p class="alert error"><?=e($error)?></p><?php endif?>
<form class="app-card" method="post"><?=csrf_field()?><div class="form-grid"><label class="field"><span>Full name</span><input name="full_name" value="<?=e($_POST['full_name']??'')?>" maxlength="120" required></label><label class="field"><span>Phone</span><input name="phone" value="<?=e($_POST['phone']??'')?>" placeholder="0712 345 678" required></label><label class="field"><span>Email (optional)</span><input type="email" name="email" value="<?=e($_POST['email']??'')?>" maxlength="190"></label><label class="field"><span>Subject</span><input name="subject" value="<?=e($_POST['subject']??'')?>" maxlength="160" required></label></div><label class="field"><span>How can we help?</span><textarea name="message" minlength="10" required><?=e($_POST['message']??'')?></textarea></label><button class="button" type="submit">Send enquiry</button></form>
</section></main>
<footer class="site-footer"><div class="footer-grid"><div><a class="brand" href="<?=e(BASE_URL)?>/"><img class="brand-logo" src="<?=e(BASE_URL)?>/assets/kifaru-logo-white.svg" alt="Kifaru Waste Solutions Firm"></a></div><div><h3>Explore</h3><a href="<?=e(BASE_URL)?>/services.php">Services</a><a href="<?=e(BASE_URL)?>/areas.php">Service areas</a></div><div><h3>Customer care</h3><a href="<?=e(BASE_URL)?>/auth/login.php">Login</a><a href="<?=e(BASE_URL)?>/auth/register.php">Register</a></div><div><h3>Legal</h3><a href="<?=e(BASE_URL)?>/privacy.php">Privacy notice</a><a href="<?=e(BASE_URL)?>/terms.php">Terms</a></div></div><div class="footer-bottom">© <?=date('Y')?> <?=e(APP_NAME)?></div></footer><script nonce="<?=e($nonce)?>">document.querySelector('.menu-toggle').addEventListener('click',function(){var menu=document.getElementById('main-links');var open=menu.classList.toggle('is-open');this.setAttribute('aria-expanded',open?'true':'false');});</script></body></html>
