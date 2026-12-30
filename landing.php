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
];
$downloaderCode = $pricing['downloader_code'] ?? '7454701';
$rawVersion = DB::getSetting('app_version', '1.3.2');
$release = ltrim($rawVersion, 'vV');
$appVersion = 'v' . (version_compare($release, '1.3.2', '>=') ? $release : '1.3.2') . ' PRO';
$officialDomain = 'https://dm.lumineasy.com';
$amazonStore = 'https://www.amazon.com/gp/product/B0HVW2JK3B';

$c1y_dh = (int)($pricing['client_1y_dh'] ?? 50);
$c1y_eur = (int)($pricing['client_1y_eur'] ?? 5);
$clife_dh = (int)($pricing['client_life_dh'] ?? 150);
$clife_eur = (int)($pricing['client_life_eur'] ?? 15);
$resellerPacks = $pricing['reseller_packs'] ?? [];
require_once __DIR__ . '/public-language.php';
$lang = publicLanguage($_GET['lang'] ?? 'en');
$en = $lang === 'en';
$dir = $lang === 'ar' ? 'rtl' : 'ltr';
$t = publicTranslator($lang);
$esc = static fn($value): string => htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
if (rtrim(parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH) ?: '', '/') === '/privacy') {
?>
<!doctype html>
<html lang="en"><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Privacy policy · Dreamania Player</title>
<style>
body{background:linear-gradient(145deg,#102957,#070e21 38%);color:#deebff;font:17px/1.65 system-ui;margin:auto;padding:3rem 6%;max-width:760px}
a{color:#65eaff}h1,h2{color:white;line-height:1.16}h1{font-size:clamp(2rem,6vw,3.6rem)}h2{margin-top:2rem;font-size:1.35rem}
section{border-top:1px solid #425575;margin-top:3rem}nav{display:flex;gap:1rem;flex-wrap:wrap}
</style>
<nav><a href="/">Dreamania Player</a><a href="#ar" lang="ar">العربية</a><a href="#fr" lang="fr">Français</a><a href="/privacy-ko.html" lang="ko">한국어</a></nav>
<main><h1>Privacy policy</h1>12 December 2026 · Dreamania Player · 18+
<p>This policy covers the player and its activation and playlist portal. After the free trial, continued use requires paid activation.</p>
<h2>Activation and playlists</h2>
<p>Our server receives a device identifier displayed as a MAC address, device type and model, app version and connection information including your IP address. We use device keys, connection dates and licence records to recognise your device, manage access and troubleshoot problems. We store playlist names and sources you add, including URLs that may contain credentials, to deliver them to your device.</p>
<h2>Viewing and service providers</h2>
<p>Playback positions, watched episodes and preferences are stored on your device. Clearing app data removes local history. When you play a stream or load artwork, the source provider receives your IP address and the request, which can identify the content. Its privacy practices apply.</p>
<p>Service administrators and your reseller, where applicable, manage activation and playlist records. Our hosting provider processes data for the service. If you submit a payment receipt or contact support, we use the information you send to verify payment or respond. External payment and messaging providers process your interactions under their own policies.</p>
<h2>Retention and requests</h2>
<p>Device and playlist records are kept for service administration and support. Expiry blocks access but does not automatically erase records. Payment records may be retained for accounting or legal obligations. You can remove playlists in the <a href="/device">device portal</a>. To request access, correction or deletion, use the contact below. We may need to verify device ownership. Never send passwords or playlist credentials.</p>
<section id="fr" lang="fr"><h1>Politique de confidentialité</h1>12 décembre 2026 · Dreamania Player · 18 ans et plus
<p>Cette politique couvre le lecteur et son portail de gestion. Après l’essai gratuit, une activation payante est nécessaire.</p>
<h2>Activation et listes de lecture</h2>
<p>Le serveur reçoit un identifiant affiché comme adresse MAC, le type et le modèle de l’appareil, la version de l’application et des informations de connexion dont l’adresse IP. La clé de l’appareil, les dates de connexion et la licence permettent de gérer les accès et de résoudre les incidents. Nous conservons les noms et sources des listes ajoutées pour les transmettre à votre appareil. Leurs URL peuvent contenir des identifiants.</p>
<h2>Lecture et prestataires</h2>
<p>Les positions de lecture, épisodes vus et préférences restent sur l’appareil. Effacer les données de l’application supprime l’historique local. Les fournisseurs de flux et d’images reçoivent votre adresse IP et la requête, qui peut identifier le contenu consulté. Leurs politiques s’appliquent.</p>
<p>Les administrateurs et, le cas échéant, votre revendeur gèrent les activations et listes. Notre hébergeur traite les données du service. Les justificatifs et messages envoyés servent à vérifier un paiement ou à répondre à vos demandes. Les services de paiement et de messagerie appliquent leurs propres politiques.</p>
<h2>Conservation et demandes</h2>
<p>Les données des appareils et listes sont conservées pour la gestion et l’assistance. L’expiration bloque l’accès sans effacer automatiquement les données. Certaines pièces de paiement peuvent être conservées pour des obligations comptables ou légales. Supprimez vos listes dans le <a href="/device">portail</a>. Pour demander accès, rectification ou suppression, contactez-nous ci-dessous. Une vérification de l’appareil peut être demandée. Ne communiquez aucun mot de passe ni identifiant de connexion.</p></section>
<section id="ar" dir="rtl" lang="ar">
<h1>سياسة الخصوصية</h1>12 ديسمبر 2026 · Dreamania Player · 18 سنة فما فوق
<p>تشمل هذه السياسة المشغّل وبوابة تفعيل الأجهزة وإدارة قوائم التشغيل. بعد انتهاء الفترة التجريبية المجانية يلزم تفعيل مدفوع للاستمرار.</p>
<h2>التفعيل وقوائم التشغيل</h2>
<p>يتلقى الخادم معرّف الجهاز المعروض على شكل عنوان MAC، ونوع الجهاز وطرازه وإصدار التطبيق ومعلومات الاتصال، ومنها عنوان IP. نستخدم مفتاح الجهاز وتواريخ الاتصال وسجلات الترخيص للتعرّف إلى الجهاز وإدارة الوصول وحل المشكلات. نحفظ أسماء القوائم ومصادرها لإرسالها إلى جهازك. قد تحتوي الروابط على بيانات تسجيل الدخول.</p>
<h2>المشاهدة ومقدّمو الخدمات</h2>
<p>تُحفظ مواضع التشغيل والحلقات التي شاهدتها وتفضيلاتك على جهازك. يؤدي مسح بيانات التطبيق إلى حذف السجل المحلي. يتلقى مزوّد البث أو الصور عنوان IP وطلبك، وقد يكشف الطلب عن المحتوى الذي تشاهده. تسري سياسة الخصوصية الخاصة بالمزوّد.</p>
<p>يدير مسؤولو الخدمة والموزّع عند الاقتضاء سجلات التفعيل والقوائم. يعالج مزوّد الاستضافة البيانات اللازمة للخدمة. نستخدم الإيصالات والرسائل للتحقّق من الدفع أو الرد على طلباتك. تخضع خدمات الدفع والمراسلة الخارجية لسياساتها الخاصة.</p>
<h2>الاحتفاظ بالبيانات وطلباتك</h2>
<p>نحتفظ بسجلات الأجهزة والقوائم للإدارة والدعم. انتهاء الترخيص يوقف الوصول دون حذف تلقائي للسجلات. قد نحتفظ بسجلات الدفع لأسباب محاسبية أو قانونية. يمكنك حذف قوائمك من <a href="/device.php?lang=ar">بوابة الجهاز</a>. لطلب الوصول إلى بياناتك أو تصحيحها أو حذفها، راسلنا عبر البريد أدناه. قد نطلب إثبات ملكية الجهاز. لا ترسل كلمات المرور أو بيانات دخول القوائم.</p>
<a href="/?lang=ar">العودة إلى الصفحة الرئيسية</a>
</section>
<h2>Contact</h2>
<a href="mailto:contact@lumineasy.com">contact@lumineasy.com</a>
</main></html>
<?php
exit;
}
$canonical = $officialDomain . '/' . ($en ? '' : '?lang='.$lang);
$title = $t('Dreamania Player – Lecteur IPTV pour Windows, Android TV et Fire TV', 'Dreamania Player – IPTV player for Windows, Android TV and Fire TV', 'Dreamania Player – مشغّل IPTV لأجهزة Windows وAndroid TV وFire TV');
$description = $t('Téléchargez Dreamania Player pour Android TV, Google TV et Fire TV. Gérez vos playlists M3U et Xtream, consultez le guide TV et activez votre licence.', 'Download Dreamania Player for Android TV, Google TV and Fire TV. Manage M3U and Xtream playlists, browse the TV guide and activate your license.', 'نزّل Dreamania Player لأجهزة Android TV وGoogle TV وFire TV. أدر قوائم M3U وXtream وتصفّح دليل البرامج وفعّل ترخيصك.');
$tiles = [
    'live' => [$t('TV en direct','Live TV', 'البث المباشر'), $t('Guide des programmes','Programme guide', 'دليل البرامج'), $t('Parcourez vos chaînes et consultez le guide des programmes.', 'Browse your channels and the programme guide.', 'تصفّح قنواتك واطّلع على دليل البرامج.')],
    'movies' => [$t('Films','Movies', 'الأفلام'), $t('À la demande','On demand', 'حسب الطلب'), $t('Explorez les films à la demande de votre playlist.', 'Explore on-demand movies from your playlist.', 'استكشف الأفلام المتاحة حسب الطلب في قائمتك.')],
    'series' => [$t('Séries','Series', 'المسلسلات'), $t('Saisons et épisodes','Seasons and episodes', 'المواسم والحلقات'), $t('Retrouvez vos séries par saison et par épisode.', 'Browse series by season and episode.', 'تصفّح المسلسلات حسب الموسم والحلقة.')],
    'radio' => [$t('Radio','Radio','الراديو'), $t('Stations en direct','Live stations', 'محطات مباشرة'), $t('Écoutez les stations de radio de votre liste.', 'Listen to radio stations from your playlist.', 'استمع إلى محطات الراديو في قائمتك.')],
    'catchup' => [$t('Replay','Catch-up', 'إعادة المشاهدة'), $t('Programmes passés','Past programmes', 'برامج سابقة'), $t('Revoir un programme dépend des archives de votre fournisseur.', 'Catch-up depends on your provider’s archive.', 'تعتمد إعادة المشاهدة على الأرشيف المتاح لدى مزوّد الخدمة.')]
];
?>
<!doctype html>
<html lang="<?= $lang ?>" dir="<?= $dir ?>">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= $title ?></title>
<meta name="description" content="<?= $description ?>">
<meta name="theme-color" content="#050617">
<link rel="canonical" href="<?= $canonical ?>">
<link rel="alternate" hreflang="ar" href="<?= $officialDomain ?>/?lang=ar">
<link rel="alternate" hreflang="fr" href="<?= $officialDomain ?>/?lang=fr">
<link rel="alternate" hreflang="en" href="<?= $officialDomain ?>/">
<link rel="alternate" hreflang="x-default" href="<?= $officialDomain ?>/">
<link rel="icon" href="/assets/img/icon.png">
<meta property="og:title" content="<?= $title ?>">
<meta property="og:description" content="<?= $description ?>">
<meta property="og:url" content="<?= $canonical ?>">
<meta property="og:type" content="website">
<meta property="og:image" content="<?= $officialDomain ?>/assets/img/aurora.jpg">
<style>
*{box-sizing:border-box}
:root{color-scheme:dark;--cyan:#28e9ff;--ink:#050617;--line:#292b4b;--muted:#c0c5df}
body{margin:0;background:var(--ink);color:#f7faff;font:16px/1.6 Inter,"Segoe UI",sans-serif}
.wrap{width:min(1220px,90%);margin:auto}
a,button,summary{color:inherit;cursor:pointer;text-decoration:none}
button{font:inherit;border:0;background:none;padding:0}
a:hover,summary:hover,button:hover,.accent{color:var(--cyan)}
:focus-visible{outline:3px solid #ffc978;outline-offset:4px}
header,footer,.strip,details{border-bottom:1px solid var(--line)}
nav,.row,footer .wrap,.strip .wrap,.brand,.actions{display:flex;align-items:center;gap:24px;flex-wrap:wrap}
nav,footer .wrap,.strip .wrap{justify-content:space-between;padding:14px 0}
nav,footer{font-size:14px;font-weight:600}
.brand{font-size:21px;letter-spacing:-.8px;gap:10px}
.brand img{width:165px;height:auto;display:block}
.btn{display:inline-flex;justify-content:center;align-items:center;gap:10px;border:1px solid #888ebb;border-radius:12px;padding:13px 19px;font-weight:650;min-height:46px;background:#080b26ab}
.btn:hover{background:#1c2051}
.primary{background:linear-gradient(110deg,#08ecff,#59b5ff);color:#020927;border:0;box-shadow:0 8px 30px #008fff36}
.primary:hover{color:#020927;background:#7cfaff}
nav .btn{border-color:#7763fb;background:#5039b6;padding:9px 18px}
.hero{background:linear-gradient(90deg,#030516ed 0%,#04051bb3 33%,transparent 75%),linear-gradient(0deg,#050617 0%,transparent 24%),url('/assets/img/aurora.jpg') center/cover}
.split{display:grid;grid-template-columns:41fr 59fr;gap:4%;align-items:center;padding:clamp(65px,7vw,104px) 0}
h1,h2,h3,p,figure{margin:0}
h1,h2{font-weight:750;line-height:1.04;letter-spacing:-.05em;text-wrap:balance}
h1{font-size:clamp(64px,6.4vw,96px);margin:16px 0 24px}
h1 span{background:linear-gradient(103deg,#11f4ff,#479fff 52%,#ab75ff);background-clip:text;color:transparent}
h2{font-size:clamp(34px,3.6vw,56px);margin:12px 0 30px}
h3{font-size:21px;letter-spacing:-.025em}
p,small,footer,figcaption{color:var(--muted)}
p{max-width:60ch}
.eyebrow{color:var(--cyan);font-size:13px;letter-spacing:.12em;text-transform:uppercase;font-weight:700}
.lead{font-size:clamp(17px,1.35vw,20px);max-width:42ch}
.actions{gap:12px;margin:30px 0 18px}
.copy{color:var(--cyan);padding:6px;font-weight:700;letter-spacing:.06em}
.tv{position:relative;background:linear-gradient(#02071969,#03061842,#030618a5),url('/assets/img/aurora.jpg') center/100% 100%;border:5px solid #090b11;outline:1px solid #9cacc8;border-radius:10px;aspect-ratio:16/9;box-shadow:0 28px 40px #0009,0 0 45px #462bff45;display:flex;flex-direction:column;gap:1.5cqw;padding:2.3cqw;font-size:1.25cqw;color:white}
.tv:before,.tv:after{content:"";position:absolute;top:101%;width:11%;height:4%;background:linear-gradient(#768194,#191928);transform:skew(-52deg);left:10%;border-radius:2px}
.tv:after{left:auto;right:10%;transform:skew(52deg)}
figure{min-width:0;container-type:inline-size}
.tv-head,.tv-nav,.tiles{display:flex;align-items:center;justify-content:space-between;gap:1cqw}
.tv-head img{width:16%;height:auto}
.tv-head span,.tv-nav span{background:#090c20bb;border-radius:1cqw;padding:.7cqw 1cqw;white-space:nowrap}
.tv-head span:nth-child(even){color:#ffcc72}
.tv-nav span{flex:1;text-align:center;font-size:1.45cqw;background:linear-gradient(#38435dbf,#101527ce)}
.tiles{align-items:stretch;flex:1}
.tiles button{flex:1.05;min-width:0;background:linear-gradient(transparent 32%,#040917ed),var(--photo) center/cover;border-radius:1.6cqw;display:flex;flex-direction:column;justify-content:end;align-items:start;padding:1.1cqw;text-align:left;line-height:1.2;gap:.6cqw}
.tiles button:first-child{flex:1.65;font-size:1.25em}
.tiles button:nth-child(n+4){flex:.8}
.tiles strong{font-size:1.65em}
.tiles button span{font-size:1.24cqw;color:#cfdcea;min-height:3.2cqw}
.tiles button{color:white;text-shadow:0 1px 4px #020519}
.tiles button[aria-pressed=true]{transform:scale(1.025)}
.tiles button:is(:focus-visible,:active,.moving){outline:.25cqw solid #39eaff}
.tv-version{text-align:center;color:#c8cce4}
figcaption{text-align:center;min-height:3em;margin-top:30px;color:white;font-size:14px;text-shadow:0 1px 5px black}
.shortcut{display:flex;flex-direction:column;gap:8px;padding:24px;border:1px solid #353968;border-radius:18px;background:radial-gradient(circle at top right,#45247e66,transparent 70%),#10102b}
.shortcut:nth-child(2){background:radial-gradient(circle at top right,#03588477,transparent 70%),#10102b}
.shortcut:hover{border-color:var(--cyan)}
.shortcut strong{display:flex;justify-content:space-between;font-size:21px}
.shortcut b{color:var(--cyan)}
.shortcut span{color:var(--muted)}
.shortcuts{padding:26px 0 48px}
.strip{border-top:1px solid var(--line);color:#d1ddea;font-size:clamp(15px,1.45vw,21px);letter-spacing:-.025em}
.strip .wrap{padding:30px 0}
section.wrap{padding:80px 0;border-bottom:1px solid var(--line)}
.grid{display:grid;grid-template-columns:repeat(3,1fr);gap:24px}
article{padding:26px 0;border-top:2px solid #655aea}
article p,details p{margin:10px 0 16px}
article a,details a{text-decoration:underline;text-underline-offset:4px}
.price{font-size:32px;letter-spacing:-.04em;margin:8px 0 14px;display:block}
.plan{border-radius:18px;background:#10122c;padding:28px;border:1px solid var(--line)}
.plan button{width:100%}
details{padding:19px 0}
summary{font-weight:600;font-size:18px}
dialog{background:#10122c;color:white;border:1px solid #415569;border-radius:18px;padding:28px;width:min(460px,94%);overflow-wrap:anywhere}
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
.brand img{width:118px}
nav .btn{padding:8px;font-size:13px;min-height:40px}
nav .row{gap:10px}
nav{font-size:13px;padding:15px 0;column-gap:6px}
h1{font-size:clamp(52px,14vw,68px)}
.split{padding:44px 0;gap:32px}
.actions .btn{width:100%}
figcaption{margin-top:20px}
.tv{border-width:3px}
.shortcuts{gap:12px}
.hero{background-position:65% center;box-shadow:inset 0 0 0 100vmax #03051a55}
.hero small{display:inline-block;background:#060924dc;padding:3px 10px;border-radius:8px}
}
</style>
<link rel="stylesheet" href="/assets/public-language.css">
<link rel="stylesheet" href="/assets/css/home-134.css?v=platforms">
</head>
<body>
<header>
<nav class="wrap">
<a class="brand" href="<?= $canonical ?>"><img src="/assets/img/player-mark.png" alt=""><b dir="ltr">Dreamania <em>Player</em></b></a>
<div class="row links">
<a href="#screenshots"><?= $t('Aperçu','Preview', 'معاينة') ?></a>
<a href="#setup"><?= $t('Installation','Setup', 'التثبيت') ?></a>
<a href="#pricing"><?= $t('Tarifs','Pricing', 'الأسعار') ?></a>
<a href="/blog<?= $lang==='fr'?'':'?lang='.$lang ?>"><?= $t("Blog","Blog","المدونة") ?></a>
<a href="#faq"><?= $t('FAQ','FAQ','الأسئلة') ?></a>
</div>
<div class="row"><?php languageLinks($lang); ?>
<a class="btn" href="/device.php?lang=<?= $lang ?>"><?= $t('Mon appareil','My device', 'جهازي') ?></a></div>
</nav>
</header>
<main>
<section class="hero" id="features">
<div class="wrap split">
<div>
<div class="eyebrow">Windows &nbsp; / &nbsp; Android TV &nbsp; / &nbsp; Fire TV</div>
<h1>Dreamania <span>Player</span></h1>
<p class="lead"><?= $t('Retrouvez vos chaînes, films et séries sur PC ou télévision avec vos listes M3U et Xtream.', 'Watch your channels, movies and series on PC or TV with your M3U and Xtream playlists.', 'شاهد قنواتك وأفلامك ومسلسلاتك على الكمبيوتر أو التلفاز باستخدام قوائم M3U وXtream.') ?></p>
<div class="downloads" id="downloads">
<a data-placement="btn_windows" href="/windows?placement=btn_windows" download class="platform">
<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M1 3l9-1v9H1zm11-1L23 0v11H12zM1 13h9v9l-9-1zm11 0h11v11l-11-2z"/></svg>
<span><b><?= $t('Télécharger pour Windows','Download for Windows','تنزيل لنظام Windows') ?></b><small>10 / 11 · x64 · EXE · 1.3.4 · <?= $t('Gratuit','Free','مجاني') ?></small></span><strong>↓</strong></a>
<a data-placement="btn_android" href="/download?placement=btn_android" class="platform">
<img src="/assets/img/platforms/android.svg" width="31" height="31" alt="">
<span><b dir="ltr">Android TV / Google TV</b><small><?= $t('Télécharger','Download','تنزيل') ?> APK · <?= $esc($appVersion) ?></small></span><strong>↓</strong></a>
<a data-placement="btn_amazon" href="<?= $amazonStore ?>" class="platform amazon-link" target="_blank" rel="noopener noreferrer">
<img src="/assets/img/platforms/amazon.svg" width="31" height="31" alt="">
<span><b dir="ltr">Amazon Fire TV</b><small><?= $t('Voir sur Amazon Appstore','View on Amazon Appstore','عرض على متجر أمازون') ?></small></span><strong>↗</strong></a>
</div>
<div class="codeLine">Downloader <button class="copy" data-copy="<?= $esc($downloaderCode) ?>"><?= $esc($downloaderCode) ?> ⧉</button> · <a href="/device.php?lang=<?= $lang ?>"><?= $t('Gérer mes playlists TV','Manage TV playlists','إدارة قوائم التلفاز') ?></a></div>
</div>
<figure id="screenshots" aria-label="<?= $t('Aperçu interactif du menu TV','Interactive TV menu preview', 'معاينة تفاعلية لقائمة التلفزيون') ?>">
<div class="tv" lang="<?= $lang ?>">
<div class="tv-head"><img src="/assets/img/brand_full.png" alt="Dreamania Player"><span>VIP</span><span>MAC · XX:XX:XX:XX:XX:XX</span><span><?= $t('Licence à vie','Lifetime license', 'ترخيص مدى الحياة') ?></span><span><?= $t('Playlist · Démo','Playlist · Demo', 'قائمة تجريبية') ?></span></div>
<div class="tiles">
<?php foreach ($tiles as $key=>[$label,$subtitle,$detail]): ?>
<button style="--photo:url('/assets/img/card_photo_<?= $key ?>.jpg?v=14')" data-detail="<?= $esc($detail) ?>" aria-pressed="<?= $key==='live'?'true':'false' ?>"><strong><?= $label ?></strong><span><?= $subtitle ?></span></button>
<?php endforeach; ?>
</div>
<div class="tv-nav"><span><?= $t('Recherche','Search', 'بحث') ?></span><span><?= $t('Matchs','Matches', 'مباريات') ?></span><span><?= $t('Playlists','Playlists','القوائم') ?></span><span><?= $t('Actualiser','Refresh', 'تحديث') ?></span><span><?= $t('Réglages','Settings', 'الإعدادات') ?></span></div>
<div class="tv-version">Dreamania Player <?= $esc($appVersion) ?></div>
</div>
<figcaption aria-live="polite"><?= $tiles['live'][2] ?></figcaption>
</figure>
</div>
</section>
<div class="wrap grid shortcuts">
<a class="shortcut" href="/device.php?lang=<?= $lang ?>"><strong><?= $t('Mes playlists','My playlists', 'قوائم التشغيل') ?><b>↗</b></strong><span><?= $t('Ajouter ou modifier une liste M3U ou Xtream','Add or edit an M3U or Xtream playlist', 'أضف قائمة M3U أو Xtream أو عدّلها') ?></span></a>
<a class="shortcut" href="#pricing"><strong><?= $t('Activer mon appareil','Activate my device', 'تفعيل جهازي') ?><b>↓</b></strong><span><?= $t('Choisir une licence annuelle ou à vie','Choose a yearly or lifetime license', 'اختر ترخيصًا سنويًا أو مدى الحياة') ?></span></a>
<a class="shortcut" href="#setup"><strong><?= $t('Guide d’installation','Installation guide', 'دليل التثبيت') ?><b>↓</b></strong><span><?= $t('Installer le lecteur avec Downloader','Install the player with Downloader', 'ثبّت المشغّل باستخدام Downloader') ?></span></a>
</div>
<div id="broadcast-hub" class="devices"><div class="wrap device-grid">
<div><h2><?= $t('Disponible sur','Available on','متوفر على') ?></h2>
<div class="marks" dir="ltr">
<a data-placement="logo_windows" href="/windows?placement=logo_windows" download><img src="/assets/img/platforms/windows11.svg" alt="">Windows</a>
<a data-placement="logo_android" href="/download?placement=logo_android" download><img src="/assets/img/platforms/android.svg" alt="">Android TV</a>
<a data-placement="logo_google" href="/download?placement=logo_google" download><img class="google-tv" src="/assets/img/platforms/googletv.svg" alt="Google TV"></a>
<a data-placement="logo_amazon" href="<?= $amazonStore ?>" target="_blank" rel="noopener noreferrer"><img src="/assets/img/platforms/amazon.svg" alt="Amazon">Fire TV ↗</a>
<a data-placement="logo_shield" href="/download?placement=logo_shield" download><img src="/assets/img/platforms/nvidia.svg" alt="">NVIDIA SHIELD</a>
</div></div>
<div class="upcoming"><h2><?= $t('Bientôt','Coming soon','قريباً') ?></h2>
<div class="marks" dir="ltr"><span><img class="samsung" src="/assets/img/platforms/samsung.svg" alt="Samsung">Tizen</span><span><img src="/assets/img/platforms/lg.svg" alt="LG" style="width:45px;height:45px">webOS</span></div>
</div></div></div>
<section class="wrap" id="setup">
<details class="pcHelp"><summary><?= $t('Installer sur Windows','Install on Windows','التثبيت على Windows') ?></summary>
<p><?= $t('Ouvrez le fichier EXE, cliquez sur Installer, puis sur Ouvrir Dreamania. Dans Mes playlists, ajoutez votre liste M3U ou votre compte Xtream. La version PC est gratuite, sans activation. Le programme n’est pas signé numériquement.', 'Run the EXE, install and open Dreamania. Add your M3U list or Xtream account in My playlists. The PC version is free with no activation. The installer is unsigned.', 'افتح ملف EXE وثبّت التطبيق ثم أضف قائمة M3U أو حساب Xtream. نسخة الكمبيوتر مجانية ولا تتطلب التفعيل. المثبّت غير موقّع رقمياً.') ?></p></details>
<div class="eyebrow"><?= $t('Installation','Installation','التثبيت') ?></div>
<h2><?= $t('Installer sur la télévision','Install on TV', 'التثبيت على التلفاز') ?></h2>
<div class="grid">
<article><h3>1. <?= $t('Installez le lecteur','Install the player', 'ثبّت المشغّل') ?></h3><p><?= $t('Dans Downloader sur votre TV, saisissez le code','In Downloader on your TV, enter code', 'افتح تطبيق Downloader على التلفزيون وأدخل الرمز') ?> <strong><?= $esc($downloaderCode) ?></strong> <?= $t('puis ouvrez le fichier APK.','and open the APK file.', 'ثم افتح ملف APK.') ?></p><a href="/download"><?= $t('Téléchargement direct','Direct download', 'تنزيل مباشر') ?></a></article>
<article><h3>2. <?= $t('Associez votre TV','Pair your TV', 'اربط التلفزيون') ?></h3><p><?= $t('Ouvrez Dreamania Player. Dans le portail, saisissez l’adresse MAC et la clé affichées par le lecteur.', 'Open Dreamania Player. Enter the MAC address and device key shown on your TV in the portal.', 'افتح Dreamania Player وأدخل في البوابة عنوان MAC ومفتاح الجهاز الظاهرين على التلفزيون.') ?></p><a href="/device.php?lang=<?= $lang ?>"><?= $t('Ouvrir le portail','Open device portal', 'فتح بوابة الجهاز') ?></a></article>
<article><h3>3. <?= $t('Ajoutez votre playlist','Add your playlist', 'أضف قائمة التشغيل') ?></h3><p><?= $t('Collez votre lien M3U ou renseignez vos identifiants Xtream. Enregistrez, puis sélectionnez Actualiser sur votre TV.', 'Paste your M3U link or enter your Xtream credentials. Save and refresh the player on your TV.', 'ألصق رابط M3U أو أدخل بيانات Xtream، ثم احفظ التغييرات واختر «تحديث» على التلفزيون.') ?></p></article>
</div></section>
<section class="wrap" id="pricing">
<div class="eyebrow"><?= $t('Tarifs','Pricing', 'الأسعار') ?></div>
<h2><?= $t('TV · Une licence par appareil','TV · One license per device', 'التلفاز · ترخيص واحد لكل جهاز') ?></h2>
<div class="grid">
<p><?= $t('La licence active le lecteur. Les chaînes, les films et les abonnements aux services de diffusion sont à fournir séparément.', 'The license activates the player. You provide your own channels, movies and streaming subscriptions.', 'يُفعّل الترخيص المشغّل فقط. تحتاج إلى توفير قنواتك وأفلامك واشتراكات البث الخاصة بك.') ?></p>
<?php foreach ([[$t('Un an','One year', 'سنة واحدة'), $c1y_dh, $c1y_eur],[$t('À vie','Lifetime', 'مدى الحياة'), $clife_dh, $clife_eur]] as [$plan,$dh,$eur]): ?>
<article class="plan"><h3><?= $plan ?></h3><strong class="price"><?= $dh ?> DH / <?= $eur ?> €</strong>
<button class="btn primary" data-plan="<?= $plan ?> · <?= $dh ?> DH / <?= $eur ?> €"><?= $t('Activer','Activate', 'تفعيل') ?> · <?= $plan ?></button></article>
<?php endforeach; ?>
</div>
<details><summary><?= $t('Crédits revendeurs','Reseller credits', 'رصيد الموزّعين') ?></summary>
<?php foreach ($resellerPacks as $key=>$pack): ?>
<p><?= (int)($pack['credits']??$key) ?> <?= $t('crédits','credits', 'نقطة') ?> · <?= (int)$pack['dh'] ?> DH / <?= (int)$pack['eur'] ?> €</p>
<?php endforeach; ?>
<a href="/index.php?panel=1"><?= $t('Espace revendeur','Reseller portal', 'بوابة الموزّع') ?></a></details>
</section>
<section class="wrap" id="blog">
<div class="eyebrow">Blog</div>
<h2><?= $t('Guides pratiques','Player guides','أدلة الاستخدام') ?></h2>
<div class="grid">
<?php require_once __DIR__.'/articles.php'; foreach (articleList(false,3,$lang) as $post): ?>
<?php $photo=guideMeta($post['slug'])['image']; ?>
<article dir="auto"><a href="/blog/<?= $esc($post['slug']) ?>" tabindex="-1" aria-hidden="true"><img width="1360" height="765" loading="lazy" style="width:100%;height:auto;border-radius:10px" src="/assets/img/guides/<?= $photo ?>" alt=""></a><h3><a href="/blog/<?= $esc($post['slug']) ?>"><?= $esc($post['title']) ?> ↗</a></h3><p><?= $esc($post['summary']) ?></p></article>
<?php endforeach ?>
</div>
<a class="btn" style="margin-top:20px" href="/blog<?= $lang==='fr'?'':'?lang='.$lang ?>"><?= $t('Tous les articles','All articles','كل المقالات') ?> →</a>
</section>
<section class="wrap" id="faq">
<h2><?= $t('Questions fréquentes','Frequently asked questions', 'الأسئلة الشائعة') ?></h2>
<?php foreach ([
    [$t('Quelles playlists sont compatibles ?', 'Which playlists work?', 'ما قوائم التشغيل المدعومة؟'),$t('Vous pouvez importer un fichier M3U ou M3U8, utiliser une URL M3U ou connecter un compte Xtream.', 'Import an M3U or M3U8 file, use an M3U URL or connect an Xtream account.', 'يمكنك رفع ملف M3U أو M3U8، أو استخدام رابط M3U، أو ربط حساب Xtream.')],
    [$t('Comment modifier une playlist ?', 'How do I change a playlist?', 'كيف أعدّل قائمة التشغيل؟'),$t('Connectez-vous à Mon appareil avec les informations de votre TV. Enregistrez vos changements puis actualisez le lecteur.', 'Sign in to My device with the details shown on your TV. Save your changes and refresh the player.', 'سجّل الدخول إلى «جهازي» بالبيانات الظاهرة على التلفزيون. احفظ التعديلات ثم حدّث المشغّل.')],
    [$t('Où consulter mon échéance ?', 'Where can I see my expiry date?', 'أين أجد تاريخ انتهاء الترخيص؟'),$t('La date de fin de licence apparaît sur l’accueil du lecteur et dans Mon appareil.', 'The expiry date appears on the player home screen and in My device.', 'يظهر تاريخ انتهاء الترخيص في الشاشة الرئيسية للمشغّل وفي «جهازي».')]
] as [$question,$answer]): ?>
<details><summary><?= $question ?></summary><p><?= $answer ?></p></details>
<?php endforeach; ?>
</section>
</main>
<footer><div class="wrap"><span>© <?= date('Y') ?> Dreamania Player</span>
<a href="/blog<?= $lang==='fr'?'':'?lang='.$lang ?>">Blog</a>
<a href="/sitemap.xml">Sitemap XML</a>
<a href="/privacy<?= $en ? '' : '?lang='.$lang.'#'.$lang ?>"><?= $t('Confidentialité','Privacy', 'الخصوصية') ?></a>
<a href="/device.php?lang=<?= $lang ?>"><?= $t('Mon appareil','My device', 'جهازي') ?></a>
<a href="/index.php?panel=1"><?= $t('Administration et revendeurs','Admin and resellers', 'الإدارة والموزّعون') ?></a>
</div></footer>
<dialog id="payment" aria-labelledby="plan">
<form method="dialog"><button style="float:inline-end"><?= $t('Fermer','Close', 'إغلاق') ?> ×</button></form>
<h3 id="plan"></h3>
<p><?= $t('Virement bancaire','Bank transfer', 'تحويل بنكي') ?> · <?= $esc($paymentConfig['rib_bank_name'] ?? $paymentConfig['rib_bank'] ?? '') ?><br><?= $esc($paymentConfig['rib_account_name'] ?? '') ?><br>
<button class="copy" data-copy="<?= $esc($paymentConfig['rib_number']??'') ?>"><?= $esc($paymentConfig['rib_number']??'') ?> ⧉</button></p>
<p>PayPal <button class="copy" data-copy="<?= $esc($paymentConfig['paypal_email']??'') ?>"><?= $esc($paymentConfig['paypal_email']??'') ?> ⧉</button></p>
<?php if (str_starts_with($paymentConfig['paypal_me_link']??'', 'https://')): ?><a class="accent" href="<?= $esc($paymentConfig['paypal_me_link']) ?>">PayPal.me ↗</a><?php endif; ?>
<p><a class="btn primary" href="/device.php?lang=<?= $lang ?>"><?= $t('Valider ma commande','Submit my order', 'تأكيد طلبي') ?></a></p>
</dialog>
<script>
const choices = [...document.querySelectorAll('[data-detail]')];
let outlineTimer;
choices.forEach((button, index) => {
    button.onclick = () => {
        clearTimeout(outlineTimer);
        choices.forEach(item => item.classList.toggle('moving', item === button));
        outlineTimer = setTimeout(() => button.classList.remove('moving'), 2000);
        choices.forEach(item => item.setAttribute('aria-pressed', String(item === button)));
        document.querySelector('figcaption').textContent = button.dataset.detail;
    };
    button.onkeydown = event => {
        if (!['ArrowLeft', 'ArrowRight'].includes(event.key)) return;
        event.preventDefault();
        const offset = (event.key === 'ArrowRight' ? 1 : -1) * (document.documentElement.dir === 'rtl' ? -1 : 1);
        const next = choices[(index + offset + choices.length) % choices.length];
        next.focus();
        next.click();
    };
});
document.querySelectorAll('[data-plan]').forEach(button => button.onclick = () => {
    document.getElementById('plan').textContent = button.dataset.plan;
    document.getElementById('payment').showModal();
});
document.querySelectorAll('a[data-placement]').forEach(link => {
    const track = event => {
        if (!event.isTrusted || event.defaultPrevented || (event.type === 'auxclick' && event.button !== 1)) return;
        fetch('/logo-click.php', {
            method:'POST', headers:{'Content-Type':'application/json'},
            body:JSON.stringify(link.dataset.placement), keepalive:true, credentials:'omit'
        }).catch(() => {});
    };
    link.addEventListener('click', track);
    link.addEventListener('auxclick', track);
});
document.querySelectorAll('[data-copy]').forEach(button => button.onclick = async () => {
    try {
        await navigator.clipboard.writeText(button.dataset.copy);
        button.textContent = button.dataset.copy + ' ✓';
    } catch {
        window.prompt('<?= $t('Copier','Copy', 'نسخ') ?>', button.dataset.copy);
    }
});
</script>
<?php require __DIR__ . '/support-guide.php'; ?>
</body>
</html>
