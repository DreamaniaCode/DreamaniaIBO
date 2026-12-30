<?php
declare(strict_types=1);
require_once __DIR__.'/articles.php';
$root='https://dm.lumineasy.com';
$path=rtrim(parse_url($_SERVER['REQUEST_URI'],PHP_URL_PATH),'/');
$h=static fn($s)=>htmlspecialchars((string)$s,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');
header('Cache-Control: no-cache');
$languages=['fr'=>'Français','en'=>'English','ar'=>'العربية'];
$all=articleList();
$library=articleDefaults();
$translations=[];
foreach ($all as $row) {
    $slug=$row['slug'];
    $topic=$library[$slug]['topic'] ?? null;
    if ($topic) $translations[$topic][articleLocale($slug)]='/blog/'.$slug;
}
if ($path==='/sitemap.xml') {
    header('Content-Type: application/xml; charset=UTF-8');
    echo '<?xml version="1.0" encoding="UTF-8"?>', PHP_EOL, '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">';
    $pages=['/'=>'','/?lang=fr'=>'','/?lang=ar'=>'','/privacy'=>''];
    foreach ($languages as $code=>$_) $pages[articleIndex($code)]='';
    foreach ($all as $item) $pages['/blog/'.$item['slug']]=$item['updated_at'];
    foreach ($pages as $url=>$date) {
        echo '<url><loc>',$h($root.$url),'</loc>';
        if ($date) echo '<lastmod>',$h($date),'</lastmod>';
        echo '</url>', PHP_EOL;
    }
    echo '</urlset>';
    exit;
}
$post=null;
$lang=in_array($_GET['lang']??'',array_keys($languages),true)?$_GET['lang']:'fr';
$alternates=[];
if ($path!=='/blog') {
    $post=str_starts_with($path,'/blog/') ? articleBySlug(substr($path,6)) : null;
    if (!$post) {http_response_code(404);exit('Article introuvable. <a href="/blog">Retour au blog</a>');}
    $lang=articleLocale($post['slug']);
    $alternates=$translations[$library[$post['slug']]['topic']??''] ?? [$lang=>$path];
} else {
    foreach ($languages as $code=>$_) $alternates[$code]=articleIndex($code);
}
$canonical=$root.($post?$path:articleIndex($lang));
$tr=static fn($fr,$en,$ar)=>match($lang){'en'=>$en,'ar'=>$ar,default=>$fr};
$title=$post['title']??$tr('Guides et actualités','Player guides and news','أدلة الاستخدام والأخبار');
$summary=$post['summary']??$tr('Guides Dreamania Player pour Windows, Android TV et Fire TV.','Dreamania Player help for Windows, Android TV and Fire TV.','دليل استخدام Dreamania Player على ويندوز وأجهزة التلفاز.');
$items=array_values(array_filter($all,static fn($r)=>articleLocale($r['slug'])===$lang));
$home='/?lang='.$lang;
$related=[
 'm3u-m3u8'=>['local','errors','xtream'],'sound'=>['buffer','search','privacy'],'xtream'=>['rename','errors','privacy'],
 'errors'=>['xtream','local','privacy'],'logos'=>['groups','local','search'],'search'=>['groups','rename','vod'],
 'groups'=>['logos','radio','vod'],'local'=>['m3u-m3u8','groups','errors'],'fire'=>['xtream','errors','buffer'],
 'rename'=>['xtream','search','privacy'],'radio'=>['groups','local','logos'],'vod'=>['groups','search','rename'],
 'keyboard'=>['search','sound','buffer'],'buffer'=>['sound','search','privacy'],'privacy'=>['errors','sound','xtream']
];
if ($post) {
    $topics=$related[$library[$post['slug']]['topic']??'']??[];
    $others=array_values(array_filter($items,static fn($r)=>$r['slug']!==$post['slug']));
    $matched=array_filter($others,static fn($r)=>in_array($library[$r['slug']]['topic']??'', $topics,true));
    $items=array_slice(array_values($matched+$others),0,3);
    $schema=['@context'=>'https://schema.org','@type'=>'BlogPosting','headline'=>$title,'description'=>$summary,
        'inLanguage'=>$lang,'mainEntityOfPage'=>$canonical,'author'=>['@type'=>'Organization','name'=>'Dreamania Player','url'=>$root.'/']];
    if($post['updated_at']) $schema['dateModified']=$post['updated_at'];
}
?>
<!doctype html>
<html lang="<?= $lang ?>" dir="<?= $lang==='ar'?'rtl':'ltr' ?>">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title><?= $h($title) ?> · Dreamania Player</title>
<meta name="description" content="<?= $h($summary) ?>">
<link rel="canonical" href="<?= $h($canonical) ?>">
<?php foreach ($alternates as $code=>$address): ?>
<link rel="alternate" hreflang="<?= $code ?>" href="<?= $h($root.$address) ?>">
<?php endforeach ?>
<meta property="og:title" content="<?= $h($title) ?>">
<meta property="og:description" content="<?= $h($summary) ?>">
<meta property="og:url" content="<?= $h($canonical) ?>">
<meta property="og:image" content="<?= $root ?>/assets/img/player-mark.png">
<meta property="og:type" content="<?= $post?'article':'website' ?>">
<?php if ($post): ?>
<script type="application/ld+json"><?= json_encode($schema,JSON_HEX_TAG|JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES) ?></script>
<?php endif ?>
<link rel="icon" href="/assets/img/player-mark.png">
<link rel="stylesheet" href="/assets/css/guides.css">
</head>
<body>
<nav><a class="brand" href="<?= $home ?>" dir="ltr"><img width="44" height="44" alt="" src="/assets/img/player-mark.png">Dreamania Player</a>
<div><?php foreach ($alternates as $code=>$address): ?>
<a lang="<?= $code ?>" <?= $lang===$code?'aria-current="page"':'' ?> href="<?= $h($address) ?>"><?= $languages[$code] ?></a>
<?php endforeach ?></div></nav>
<main>
<?php if ($post): ?><a href="<?= articleIndex($lang) ?>"><?= $tr('Tous les guides','All guides','جميع الأدلة') ?></a><?php endif ?>
<h1><?= $h($title) ?></h1>
<p class="intro"><?= $h($summary) ?></p>
<?php if ($post): ?>
<article>
<?php foreach (preg_split('/\R/u',$post['body']) as $line):
    $line=trim($line);
    if ($line==='') continue;
    if (str_starts_with($line,'## ')): ?><h2><?= $h(substr($line,3)) ?></h2>
    <?php elseif(str_starts_with($line,'#EXT')): ?><pre dir="ltr"><code><?= $h($line) ?></code></pre>
    <?php else: ?><p><?= $h($line) ?></p><?php endif ?>
<?php endforeach ?>
</article>
<a class="cta" href="<?= $home ?>#downloads"><?= $tr('Télécharger Dreamania Player','Download Dreamania Player','تحميل Dreamania Player') ?></a>
<h2><?= $tr('À lire aussi','Related guides','اقرأ أيضاً') ?></h2>
<?php endif ?>
<div class="cards">
<?php foreach($items as $item): ?>
<a href="/blog/<?= $h($item['slug']) ?>"><h2><?= $h($item['title']) ?></h2><p><?= $h($item['summary']) ?></p></a>
<?php endforeach ?>
</div>
</main></body></html>
