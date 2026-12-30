<?php
declare(strict_types=1);
require_once __DIR__.'/articles.php';
$root='https://dm.lumineasy.com';
$path=rtrim(parse_url($_SERVER['REQUEST_URI'],PHP_URL_PATH),'/');
$h=static fn($s)=>htmlspecialchars((string)$s,ENT_QUOTES,'UTF-8');
header('Cache-Control: no-cache');
if ($path==='/sitemap.xml') {
    header('Content-Type: application/xml; charset=UTF-8');
    echo '<?xml version="1.0" encoding="UTF-8"?>', PHP_EOL, '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">';
    $pages=['/'=>'','/?lang=fr'=>'','/?lang=ar'=>'','/privacy'=>'','/blog'=>''];
    foreach(articleList() as $item) $pages['/blog/'.$item['slug']]=$item['updated_at'];
    foreach ($pages as $url=>$date) {
        echo '<url><loc>',$h($root.$url),'</loc>';
        if ($date) echo '<lastmod>',$h($date),'</lastmod>';
        echo '</url>', PHP_EOL;
    }
    echo '</urlset>';
    exit;
}
$post=null;
if ($path!=='/blog') {
    $post=str_starts_with($path,'/blog/') ? articleBySlug(substr($path,6)) : null;
    if (!$post) {http_response_code(404);exit('Article introuvable. <a href="/blog">Retour au blog</a>');}
}
?>
<!doctype html><html lang="fr"><head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title><?= $h($post['title'] ?? 'Guides et actualités') ?> · Dreamania Player</title>
<meta name="description" content="<?= $h($post['summary'] ?? 'Guides Dreamania Player pour Windows, Android TV et Fire TV.') ?>">
<link rel="canonical" href="<?= $h($root.$path) ?>">
<link rel="icon" href="/assets/img/player-mark.png">
<style>
body{margin:auto;max-width:840px;padding:24px;background:#080e1c;color:#e9f1ff;font:18px/1.65 system-ui;overflow-wrap:anywhere}
a{color:#72ebdb;text-decoration:none}a:hover{text-decoration:underline}
nav,nav a{display:flex;align-items:center;justify-content:space-between;gap:12px;font-weight:700;flex-wrap:wrap}nav{margin-bottom:64px}
h1,h2{line-height:1.16;letter-spacing:-.03em}h1{font-size:clamp(34px,5vw,58px)}
article{padding:18px 24px;background:#121e34;border-radius:16px;margin-block:18px}p{color:#c4cfe4}
section{white-space:pre-line;margin:32px 0 56px}
</style></head><body>
<nav><a href="/?lang=fr"><img width="44" height="44" alt="" src="/assets/img/player-mark.png">Dreamania Player</a><a href="/blog">Blog</a></nav>
<main dir="auto"><h1><?= $h($post['title'] ?? 'Guides et actualités') ?></h1>
<?php if ($post): ?><p><?= $h($post['summary']) ?></p><section><?= $h($post['body']) ?></section>
<a href="/blog">← Tous les articles</a>
<?php else: foreach(articleList() as $item): ?>
<article><h2><a href="/blog/<?= $h($item['slug']) ?>"><?= $h($item['title']) ?> ↗</a></h2><p><?= $h($item['summary']) ?></p></article>
<?php endforeach; endif ?>
</main></body></html>
