<?php
if (($role ?? '') !== 'admin' || empty($isLogged)) {http_response_code(403);exit;}
$dt = static fn($fr,$en,$ar)=>match($panelLang){'ar'=>$ar,'en'=>$en,default=>$fr};
$today=new DateTimeImmutable('today',new DateTimeZone('Africa/Casablanca'));
$days=[];
for ($i=0;$i<30;$i++) $days[$today->modify("-$i days")->format('Y-m-d')]=['windows'=>0,'android'=>0];
$periods=[1=>$dt('Aujourd’hui','Today','اليوم'),7=>$dt('7 jours','7 days','٧ أيام'),30=>$dt('30 jours','30 days','٣٠ يوماً'),0=>$dt('Depuis le début','All time','منذ البداية')];
$numbers=array_fill_keys(array_keys($periods),['windows'=>0,'android'=>0]);
$links=[];
require_once __DIR__.'/platform-links.php';
$window=match($_GET['window']??''){'1'=>1,'7'=>7,'0'=>0,default=>30};
$since=$window ? $today->modify('-'.($window-1).' days')->format('Y-m-d') : '';
$clicks=$sent=array_fill_keys(array_keys(PLATFORM_LINKS),0);
$query=$pdo->prepare('SELECT placement,SUM(clicks) AS total FROM platform_clicks WHERE day_key>=? GROUP BY placement');
$query->execute([$since]);
foreach ($query as $row) {
    if (isset($clicks[$row['placement']])) $clicks[$row['placement']]=(int)$row['total'];
}
arsort($clicks);
$first=null;
foreach ($pdo->query('SELECT day_key, platform, source_link, transfers FROM download_totals ORDER BY day_key') as $row) {
    $day=$row['day_key'];
    $first??=$day;
    $platform=$row['platform'];
    $count=(int)$row['transfers'];
    $numbers[0][$platform]+=$count;
    $key=$row['source_link'];
    if (isset($sent[$key])) {
        if ($day >= $since) $sent[$key]+=$count;
        $key=$platform==='windows'?'windows':'download';
    }
    if (!isset($days[$day])) continue;
    $days[$day][$platform]+=$count;
    $links[$key]=($links[$key]??0)+$count;
}
foreach ([1,7,30] as $length) {
    foreach (array_slice($days,0,$length) as $pair) {
        foreach ($pair as $platform=>$count) $numbers[$length][$platform]+=$count;
    }
}
arsort($links);
$peak=max(1,...array_map('array_sum',array_values($days)));
$fmt=static fn($n)=>number_format($n,0,',',' ');
?>
<section class="dl">
<h1 class="overview"><?= $dt('Téléchargements','Downloads','التنزيلات') ?></h1>
<p><?= $dt('Envois complets par le serveur, répétitions comprises. Les reprises par fragments et les installations ne sont pas comptabilisées.', 'Full server transfers, including repeats. Split downloads and installations are not counted.', 'عمليات الإرسال الكاملة بما فيها المتكررة، دون التنزيلات المجزأة أو عمليات التثبيت.') ?></p>
<p><small>Africa/Casablanca · <?= $first ? $dt('Premier envoi','First transfer','أول تنزيل').' '.htmlspecialchars($first) : $dt('Aucun envoi enregistré','No transfers yet','لا توجد تنزيلات بعد') ?></small></p>
<div class="stats-grid">
<?php foreach ($periods as $length=>$label): $pair=$numbers[$length]; ?>
<div class="stat-card"><div><?= $label ?><div class="stat-value"><?= $fmt(array_sum($pair)) ?></div>
<div class="win">Windows · <?= $fmt($pair['windows']) ?></div>
<div class="apk">Android · <?= $fmt($pair['android']) ?></div></div></div>
<?php endforeach ?>
</div>
<div id="platforms" class="card" style="margin-block:18px;scroll-margin-top:90px">
<h2><?= $dt('Clics par logo','Clicks by logo','النقرات حسب الشعار') ?></h2>
<nav style="display:flex;gap:8px;flex-wrap:wrap;margin-bottom:12px">
<?php foreach ($periods as $length=>$label): ?>
<a class="btn <?= $length===$window?'btn-primary':'btn-secondary' ?>" href="?panel=1&amp;tab=downloads&amp;window=<?= $length ?>#platforms" <?= $length===$window?'aria-current="true"':'' ?>><?= $label ?></a>
<?php endforeach ?>
</nav>
<p><?= $dt('Clics répétés inclus. Les envois complets sont attribués au lien utilisé. Amazon ne communique pas les téléchargements au site.', 'Includes repeat clicks. Full transfers are attributed to the link used. Amazon downloads are unavailable here.', 'تشمل النقرات المتكررة. تُنسب التنزيلات الكاملة للرابط المستخدم. لا تتوفر بيانات تنزيلات أمازون هنا.') ?></p>
<?php foreach (['logo_','btn_'] as $prefix):
    $group=array_filter($clicks,static fn($key)=>str_starts_with($key,$prefix),ARRAY_FILTER_USE_KEY);
    $sum=array_sum($group);
?>
<div class="platform-row">
<strong><?= $prefix==='logo_'?$dt('Logos','Logos','الشعارات'):$dt('Boutons','Buttons','الأزرار') ?> · <?= $fmt($sum) ?></strong>
<b><?= $dt('Clics','Clicks','النقرات') ?></b><b><?= $dt('Envois','Transfers','التنزيلات') ?></b></div>
<?php foreach ($group as $key=>$value): ?>
<div class="platform-row">
<div><span dir="ltr"><?= PLATFORM_LINKS[$key][0] ?></span>
<div class="meter"><i style="width:<?= 100*$value/max(1,$sum) ?>%"></i></div></div>
<strong><?= $fmt($value) ?></strong><span><?= PLATFORM_LINKS[$key][1]===null?'—':$fmt($sent[$key]) ?></span>
</div>
<?php endforeach; endforeach ?>
</div>
<div class="dl-layout">
<div class="card">
<h2><?= $dt('Par jour','Daily totals','حسب اليوم') ?></h2>
<?php foreach ($days as $day=>$pair): ?>
<div class="daily" dir="ltr"><time datetime="<?= $day ?>"><?= substr($day,8).'/'.substr($day,5,2) ?></time>
<div><div class="meter"><i style="width:<?= 100*$pair['windows']/$peak ?>%"></i><i style="width:<?= 100*$pair['android']/$peak ?>%"></i></div>
<small>Windows <?= $fmt($pair['windows']) ?> · Android <?= $fmt($pair['android']) ?></small></div>
<b><?= $fmt(array_sum($pair)) ?></b></div>
<?php endforeach ?>
</div>
<div class="card"><h2><?= $dt('Par lien','By link','حسب الرابط') ?></h2><p><?= $periods[30] ?></p>
<?php if (!$links): ?>—<?php endif ?>
<?php foreach ($links as $key=>$count): ?>
<div class="source"><span dir="ltr"><?= match($key){'exe'=>'Windows · EXE','windows'=>'/windows','7454701'=>'Downloader · 7454701','download'=>'/download','audio'=>'/audio',default=>$dt('Autres liens','Other links','روابط أخرى')} ?></span><b><?= $fmt($count) ?></b></div>
<?php endforeach ?>
</div></div>
</section>
<style>
.dl .platform-row{display:grid;grid-template-columns:minmax(0,1fr) 20% 22%;align-items:center;gap:6px;padding:10px 0;font-size:14px;font-variant-numeric:tabular-nums}
.dl .platform-row>:not(:first-child){text-align:end}
.dl .platform-row .meter{margin:6px 0 0}
.dl p{line-height:1.6;margin:12px 0 18px}.dl .stat-value{margin:8px 0}
.dl .win,.dl .apk{font-size:13px;line-height:1.7}
.dl .win:before,.dl .apk:before{content:"";display:inline-block;width:8px;height:8px;margin-inline-end:6px;border-radius:50%;background:#30bea8}
.dl .apk:before,.dl .meter i+i{background:#9581fa}
.dl-layout{display:grid;grid-template-columns:minmax(0,2fr) minmax(240px,1fr);gap:16px;align-items:start}
.dl h2{font-size:18px;margin-bottom:14px}.dl .daily,.dl .source{display:flex;align-items:center;justify-content:space-between;gap:12px;padding:12px 0;border-bottom:1px solid #829acf33;font-size:14px;font-variant-numeric:tabular-nums}
.dl .daily>div{flex:1}.dl .meter{display:flex;height:8px;background:#829acf33;border-radius:6px;overflow:hidden;margin-bottom:5px}.dl .meter i{background:#30bea8}
@media(max-width:820px){.dl-layout{grid-template-columns:minmax(0,1fr)}.dl-layout .card:last-child{grid-row:1}}
</style>
