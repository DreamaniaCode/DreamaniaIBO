<?php
if (($role ?? '') !== 'admin' || empty($isLogged)) {http_response_code(403);exit;}
$dt = static fn($fr,$en,$ar)=>match($panelLang){'ar'=>$ar,'en'=>$en,default=>$fr};
$today=new DateTimeImmutable('today',new DateTimeZone('Africa/Casablanca'));
$days=[];
for ($i=0;$i<30;$i++) $days[$today->modify("-$i days")->format('Y-m-d')]=['windows'=>0,'android'=>0];
$periods=[1=>$dt('Aujourd’hui','Today','اليوم'),7=>$dt('7 jours','7 days','٧ أيام'),30=>$dt('30 jours','30 days','٣٠ يوماً'),0=>$dt('Depuis le début','All time','منذ البداية')];
$numbers=array_fill_keys(array_keys($periods),['windows'=>0,'android'=>0]);
$links=[];
$first=null;
foreach ($pdo->query('SELECT day_key, platform, source_link, transfers FROM download_totals ORDER BY day_key') as $row) {
    $day=$row['day_key'];
    $first??=$day;
    $platform=$row['platform'];
    $count=(int)$row['transfers'];
    $numbers[0][$platform]+=$count;
    if (!isset($days[$day])) continue;
    $days[$day][$platform]+=$count;
    $key=$row['source_link'];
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
.dl p{line-height:1.6;margin:12px 0 18px}.dl .stat-value{margin:8px 0}
.dl .win,.dl .apk{font-size:13px;line-height:1.7}
.dl .win:before,.dl .apk:before{content:"";display:inline-block;width:8px;height:8px;margin-inline-end:6px;border-radius:50%;background:#30bea8}
.dl .apk:before,.dl .meter i+i{background:#9581fa}
.dl-layout{display:grid;grid-template-columns:minmax(0,2fr) minmax(240px,1fr);gap:16px;align-items:start}
.dl h2{font-size:18px;margin-bottom:14px}.dl .daily,.dl .source{display:flex;align-items:center;justify-content:space-between;gap:12px;padding:12px 0;border-bottom:1px solid #829acf33;font-size:14px;font-variant-numeric:tabular-nums}
.dl .daily>div{flex:1}.dl .meter{display:flex;height:8px;background:#829acf33;border-radius:6px;overflow:hidden;margin-bottom:5px}.dl .meter i{background:#30bea8}
@media(max-width:820px){.dl-layout{grid-template-columns:minmax(0,1fr)}.dl-layout .card:last-child{grid-row:1}}
</style>
