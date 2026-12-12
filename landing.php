<?php
declare(strict_types=1);
header("Cache-Control: no-cache, no-store, must-revalidate");
header("Pragma: no-cache");
header("Expires: 0");
require_once __DIR__ . '/db.php';

$pricing = DB::getPricing();
$paymentConfig = method_exists('DB', 'getPaymentConfig') ? DB::getPaymentConfig() : [
    'paypal_email'     => DB::getSetting('paypal_email', 'contact@lumineasy.com'),
    'paypal_me_link'   => DB::getSetting('paypal_me_link', 'https://paypal.me/dreamaniacode'),
    'rib_bank'         => DB::getSetting('rib_bank_name', 'CIH BANK'),
    'rib_bank_name'    => DB::getSetting('rib_bank_name', 'CIH BANK'),
    'rib_account_name' => DB::getSetting('rib_account_name', 'DREAMANIA MEDIA'),
    'rib_number'       => DB::getSetting('rib_number', '230 780 4567890123456789 12'),
    'rib_swift'        => DB::getSetting('rib_swift', 'CIHMMAMC'),
    'whatsapp_number'  => DB::getSetting('whatsapp_number', '+212600000000'),
];
$downloaderCode = $pricing['downloader_code'] ?? '7454701';
$rawVersion = DB::getSetting('app_version', '1.2.8');
$release = ltrim($rawVersion, 'vV');
$appVersion = 'v' . (version_compare($release, '1.2.8', '>=') ? $release : '1.2.8') . ' PRO';
$officialDomain = 'https://dm.lumineasy.com';

$c1y_dh = (int)($pricing['client_1y_dh'] ?? 50);
$c1y_eur = (int)($pricing['client_1y_eur'] ?? 5);
$clife_dh = (int)($pricing['client_life_dh'] ?? 150);
$clife_eur = (int)($pricing['client_life_eur'] ?? 15);
$resellerPacks = $pricing['reseller_packs'] ?? [];
$en = ($_GET['lang'] ?? '') === 'en';
$lang = $en ? 'en' : 'fr';
$t = static fn(string $fr, string $english): string => $en ? $english : $fr;
$esc = static fn($value): string => htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
$phone = preg_replace('/\D/', '', $paymentConfig['whatsapp_number'] ?? '');
$canonical = $officialDomain . '/' . ($en ? '?lang=en' : '');
$title = $t('Dreamania Player – Lecteur IPTV pour Android TV et Fire TV', 'Dreamania Player – IPTV player for Android TV and Fire TV');
$description = $t('Téléchargez Dreamania Player pour Android TV, Google TV et Fire TV. Gérez vos playlists M3U et Xtream, consultez le guide TV et activez votre licence.', 'Download Dreamania Player for Android TV, Google TV and Fire TV. Manage M3U and Xtream playlists, browse the TV guide and activate your license.');
$screens = [
    'vod_movies' => $t('Films', 'Movies'),
    'livetv_guide' => $t('Guide TV', 'TV guide'),
    'series_detail' => $t('Séries', 'Series'),
    'player_osd' => $t('Lecture', 'Playback'),
    'themes_showcase' => $t('Thèmes', 'Themes'),
    'hero_dashboard' => $t('Menu', 'Menu')
];
?>
<!doctype html>
<html lang="<?= $lang ?>">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= $title ?></title>
<meta name="description" content="<?= $description ?>">
<meta name="theme-color" content="#07111e">
<link rel="canonical" href="<?= $canonical ?>">
<link rel="alternate" hreflang="fr" href="<?= $officialDomain ?>/">
<link rel="alternate" hreflang="en" href="<?= $officialDomain ?>/?lang=en">
<link rel="icon" href="/assets/img/icon.png">
<meta property="og:title" content="<?= $title ?>">
<meta property="og:description" content="<?= $description ?>">
<meta property="og:url" content="<?= $canonical ?>">
<meta property="og:type" content="website">
<meta property="og:image" content="<?= $officialDomain ?>/assets/img/screenshots/screen_vod_movies.png">
<style>
*{box-sizing:border-box}
:root{color-scheme:dark;--mint:#73f4d3;--ink:#07111e;--line:#293849;--muted:#b3c2d3}
body{margin:0;background:var(--ink);color:#f7faff;font:16px/1.6 Inter,"Segoe UI",sans-serif}
.wrap{width:min(1220px,90%);margin:auto}
a,button,summary{color:inherit;cursor:pointer;text-decoration:none}
button{font:inherit;border:0;background:none;padding:0}
a:hover,summary:hover,button:hover,.accent{color:var(--mint)}
:focus-visible{outline:3px solid #ffc978;outline-offset:4px}
header,footer,.strip,details{border-bottom:1px solid var(--line)}
nav,.row,footer .wrap,.strip .wrap,.brand,.actions{display:flex;align-items:center;gap:24px;flex-wrap:wrap}
nav,footer .wrap,.strip .wrap{justify-content:space-between;padding:22px 0}
nav,footer{font-size:14px;font-weight:600}
.brand{font-size:21px;letter-spacing:-.8px;gap:10px}
.brand img{border-radius:11px}
.btn{display:inline-flex;justify-content:center;align-items:center;gap:12px;border:1px solid #486075;border-radius:10px;padding:12px 20px;font-weight:650;min-height:46px}
.btn:hover{background:#162a3d}
.primary{background:var(--mint);color:#042522;border-color:transparent}
.primary:hover{background:#a1ffe7;color:#041915}
.hero{background:radial-gradient(ellipse at 83% 48%,#174452 0,transparent 46%),linear-gradient(115deg,#07111e 35%,#101e39)}
.split{display:grid;grid-template-columns: 42fr 58fr;gap:5%;align-items:center;padding:clamp(60px,8vw,125px) 0}
h1,h2,h3,p,figure{margin:0}
h1,h2{font-weight:700;line-height:1.06;letter-spacing:-.052em;text-wrap:balance}
h1{font-size:clamp(44px,4.1vw,60px);margin:18px 0 24px}
h2{font-size:clamp(34px,3.6vw,56px);margin:12px 0 30px}
h3{font-size:21px;letter-spacing:-.025em}
p,small,footer,figcaption{color:var(--muted)}
p{max-width:60ch}
.eyebrow{color:var(--mint);font-size:13px;letter-spacing:.12em;text-transform:uppercase;font-weight:700}
.lead{font-size:clamp(17px,1.35vw,20px);max-width:42ch}
.actions{gap:12px;margin:30px 0 18px}
.copy{color:var(--mint);padding:6px;font-weight:700;letter-spacing:.06em}
.tv{padding:6px;border-radius:15px;background:linear-gradient(145deg,#8dabb9,#233140 30%,#030911 75%,#455464);box-shadow:0 36px 55px -24px #0009}
.tv img{display:block;width:100%;height:auto;aspect-ratio:16/9;object-fit:cover;border-radius:10px}
figure{min-width:0}
figcaption{display:flex;justify-content:center;gap:6px 15px;flex-wrap:wrap;margin-top:24px;font-size:14px}
figcaption button{padding:8px 2px;border-bottom:2px solid transparent}
[aria-pressed=true]{color:var(--mint);border-color:currentColor}
.strip{border-top:1px solid var(--line);color:#d1ddea;font-size:clamp(15px,1.45vw,21px);letter-spacing:-.025em}
.strip .wrap{padding:30px 0}
section.wrap{padding:80px 0;border-bottom:1px solid var(--line)}
.grid{display:grid;grid-template-columns:repeat(3,1fr);gap:24px}
article{padding:26px 0;border-top:2px solid #426176}
article p,details p{margin:10px 0 16px}
article a,details a{text-decoration:underline;text-underline-offset:4px}
.price{font-size:32px;letter-spacing:-.04em;margin:8px 0 14px;display:block}
.plan{border-radius:18px;background:#102033;padding:28px;border:1px solid var(--line)}
.plan button{width:100%}
details{padding:19px 0}
summary{font-weight:600;font-size:18px}
dialog{background:#102033;color:white;border:1px solid #415569;border-radius:18px;padding:28px;width:min(460px,94%);overflow-wrap:anywhere}
dialog::backdrop{background:#020914ce}
dialog p{margin:14px 0}
footer .wrap{padding:36px 0}
@media(max-width:960px){
.split{grid-template-columns:1fr;gap:44px}
.hero .wrap{max-width:740px}
.grid{grid-template-columns:1fr}
nav .links{order:3;width:100%;justify-content:space-between;gap:8px}
nav{gap:16px}
section.wrap{padding:50px 0}
.strip .wrap{display:grid;grid-template-columns:1fr 1fr;gap:12px}
}
@media(max-width:580px){
.brand{font-size:16px;gap:6px}
.brand img{width:30px;height:30px}
nav .btn{padding:8px;font-size:13px;min-height:40px}
nav .row{gap:10px}
nav{font-size:13px;padding:15px 0;column-gap:6px}
h1{font-size:clamp(39px,10vw,54px)}
.split{padding:44px 0;gap:32px}
.actions .btn{width:100%}
figcaption{margin-top:12px}
}
</style>
</head>
<body>
<header>
<nav class="wrap">
<a class="brand" href="<?= $canonical ?>"><img src="/assets/img/icon.png" width="42" height="42" alt="">Dreamania Player</a>
<div class="row links">
<a href="#screenshots"><?= $t('Aperçu','Preview') ?></a>
<a href="#setup"><?= $t('Installation','Setup') ?></a>
<a href="#pricing"><?= $t('Tarifs','Pricing') ?></a>
<a href="#faq">FAQ</a>
</div>
<div class="row"><a href="<?= $en ? '/' : '/?lang=en' ?>" lang="<?= $en ? 'fr':'en' ?>"><?= $en ? 'FR':'EN' ?></a>
<a class="btn" href="/device.php"><?= $t('Mon appareil','My device') ?></a></div>
</nav>
</header>
<main>
<section class="hero" id="features">
<div class="wrap split">
<div>
<div class="eyebrow"><?= $t('Lecteur IPTV pour Android','IPTV player for Android') ?></div>
<h1><?= $t('Vos playlists,<br><span class="accent">sur grand écran.</span>', 'Your playlists,<br><span class="accent">on the big screen.</span>') ?></h1>
<p class="lead"><?= $t('Retrouvez vos chaînes, films et séries sur votre TV. Ajoutez vos playlists M3U ou Xtream depuis votre téléphone et naviguez à la télécommande.', 'Bring your channels, movies and series to your TV. Add M3U or Xtream playlists from your phone and browse with your remote.') ?></p>
<div class="actions"><a class="btn primary" href="/download"><?= $t('Télécharger l’APK','Download APK') ?> <span aria-hidden="true">↓</span></a>
<a class="btn" href="#setup"><?= $t('Guide d’installation','Setup guide') ?></a></div>
<small><?= $esc($appVersion) ?> · Downloader <button class="copy" data-copy="<?= $esc($downloaderCode) ?>" aria-label="<?= $t('Copier le code','Copy code') ?> <?= $esc($downloaderCode) ?>"><?= $esc($downloaderCode) ?> ⧉</button></small>
</div>
<figure id="screenshots">
<div class="tv"><img id="preview" width="1920" height="1080" fetchpriority="high" src="/assets/img/screenshots/screen_vod_movies.png" alt="<?= $t('Exemple de catalogue de films dans Dreamania Player','Example movie library in Dreamania Player') ?>"></div>
<figcaption>
<?php foreach ($screens as $key=>$label): ?>
<button data-screen="<?= $key ?>" aria-pressed="<?= $key==='vod_movies'?'true':'false' ?>"><?= $label ?></button>
<?php endforeach; ?>
</figcaption>
</figure>
</div>
</section>
<div class="strip" id="broadcast-hub"><div class="wrap"><strong>Android TV</strong><strong>Google TV</strong><strong>Fire TV Stick</strong><strong>NVIDIA SHIELD</strong></div></div>
<section class="wrap" id="setup">
<div class="eyebrow">Installation</div>
<h2><?= $t('De l’installation à la première lecture','From installation to playback') ?></h2>
<div class="grid">
<article><h3>1. <?= $t('Installez le lecteur','Install the player') ?></h3><p><?= $t('Dans Downloader sur votre TV, saisissez le code','In Downloader on your TV, enter code') ?> <strong><?= $esc($downloaderCode) ?></strong> <?= $t('puis ouvrez le fichier APK.','and open the APK file.') ?></p><a href="/download"><?= $t('Téléchargement direct','Direct download') ?></a></article>
<article><h3>2. <?= $t('Associez votre TV','Pair your TV') ?></h3><p><?= $t('Ouvrez Dreamania Player. Dans le portail, saisissez l’adresse MAC et la clé affichées par le lecteur.', 'Open Dreamania Player. Enter the MAC address and device key shown on your TV in the portal.') ?></p><a href="/device.php"><?= $t('Ouvrir le portail','Open device portal') ?></a></article>
<article><h3>3. <?= $t('Ajoutez votre playlist','Add your playlist') ?></h3><p><?= $t('Collez votre lien M3U ou renseignez vos identifiants Xtream. Enregistrez, puis sélectionnez Actualiser sur votre TV.', 'Paste your M3U link or enter your Xtream credentials. Save and refresh the player on your TV.') ?></p></article>
</div></section>
<section class="wrap" id="pricing">
<div class="eyebrow"><?= $t('Tarifs','Pricing') ?></div>
<h2><?= $t('Une licence par appareil','One license per device') ?></h2>
<div class="grid">
<p><?= $t('La licence active le lecteur. Les chaînes, les films et les abonnements aux services de diffusion sont à fournir séparément.', 'The license activates the player. You provide your own channels, movies and streaming subscriptions.') ?></p>
<?php foreach ([[$t('Un an','One year'), $c1y_dh, $c1y_eur],[$t('À vie','Lifetime'), $clife_dh, $clife_eur]] as [$plan,$dh,$eur]): ?>
<article class="plan"><h3><?= $plan ?></h3><strong class="price"><?= $dh ?> DH / <?= $eur ?> €</strong>
<button class="btn primary" data-plan="<?= $plan ?> · <?= $dh ?> DH / <?= $eur ?> €"><?= $t('Activer','Activate') ?> · <?= $plan ?></button></article>
<?php endforeach; ?>
</div>
<details><summary><?= $t('Crédits revendeurs','Reseller credits') ?></summary>
<?php foreach ($resellerPacks as $key=>$pack): ?>
<p><?= (int)($pack['credits']??$key) ?> <?= $t('crédits','credits') ?> · <?= (int)$pack['dh'] ?> DH / <?= (int)$pack['eur'] ?> €</p>
<?php endforeach; ?>
<a href="/index.php?panel=1"><?= $t('Espace revendeur','Reseller portal') ?></a></details>
</section>
<section class="wrap" id="faq">
<h2><?= $t('Questions fréquentes','Frequently asked questions') ?></h2>
<?php foreach ([
    [$t('Quelles playlists sont compatibles ?', 'Which playlists work?'),$t('Vous pouvez importer un fichier M3U ou M3U8, utiliser une URL M3U ou connecter un compte Xtream.', 'Import an M3U or M3U8 file, use an M3U URL or connect an Xtream account.')],
    [$t('Comment modifier une playlist ?', 'How do I change a playlist?'),$t('Connectez-vous à Mon appareil avec les informations de votre TV. Enregistrez vos changements puis actualisez le lecteur.', 'Sign in to My device with the details shown on your TV. Save your changes and refresh the player.')],
    [$t('Où consulter mon échéance ?', 'Where can I see my expiry date?'),$t('La date de fin de licence apparaît sur l’accueil du lecteur et dans Mon appareil.', 'The expiry date appears on the player home screen and in My device.')]
] as [$question,$answer]): ?>
<details><summary><?= $question ?></summary><p><?= $answer ?></p></details>
<?php endforeach; ?>
</section>
</main>
<footer><div class="wrap"><span>© <?= date('Y') ?> Dreamania Player</span>
<a href="/device.php"><?= $t('Mon appareil','My device') ?></a>
<a href="/index.php?panel=1"><?= $t('Administration et revendeurs','Admin and resellers') ?></a>
<?php if ($phone): ?><a href="https://wa.me/<?= $phone ?>">Support WhatsApp</a><?php endif; ?>
</div></footer>
<dialog id="payment" aria-labelledby="plan">
<form method="dialog"><button style="float:right"><?= $t('Fermer','Close') ?> ×</button></form>
<h3 id="plan"></h3>
<p><?= $t('Virement bancaire','Bank transfer') ?> · <?= $esc($paymentConfig['rib_bank_name'] ?? $paymentConfig['rib_bank'] ?? '') ?><br><?= $esc($paymentConfig['rib_account_name'] ?? '') ?><br>
<button class="copy" data-copy="<?= $esc($paymentConfig['rib_number']??'') ?>"><?= $esc($paymentConfig['rib_number']??'') ?> ⧉</button></p>
<p>PayPal <button class="copy" data-copy="<?= $esc($paymentConfig['paypal_email']??'') ?>"><?= $esc($paymentConfig['paypal_email']??'') ?> ⧉</button></p>
<?php if (str_starts_with($paymentConfig['paypal_me_link']??'', 'https://')): ?><a class="accent" href="<?= $esc($paymentConfig['paypal_me_link']) ?>">PayPal.me ↗</a><?php endif; ?>
<p><a class="btn primary" href="/device.php"><?= $t('Envoyer le justificatif','Submit payment proof') ?></a></p>
<?php if ($phone): ?><a id="support" href="https://wa.me/<?= $phone ?>">WhatsApp ↗</a><?php endif; ?>
</dialog>
<script>
const preview = document.getElementById('preview');
const choices = document.querySelectorAll('[data-screen]');
choices.forEach(button => button.onclick = () => {
    choices.forEach(item => item.setAttribute('aria-pressed', String(item === button)));
    preview.src = '/assets/img/screenshots/screen_' + button.dataset.screen + '.png';
    preview.alt = 'Dreamania Player · ' + button.textContent;
});
document.querySelectorAll('[data-plan]').forEach(button => button.onclick = () => {
    document.getElementById('plan').textContent = button.dataset.plan;
    const support = document.getElementById('support');
    if (support) support.href = 'https://wa.me/<?= $phone ?>?text=' + encodeURIComponent('Dreamania Player · ' + button.dataset.plan);
    document.getElementById('payment').showModal();
});
document.querySelectorAll('[data-copy]').forEach(button => button.onclick = async () => {
    try {
        await navigator.clipboard.writeText(button.dataset.copy);
        button.textContent = button.dataset.copy + ' ✓';
    } catch {
        window.prompt('<?= $t('Copier','Copy') ?>', button.dataset.copy);
    }
});
</script>
</body>
</html>
