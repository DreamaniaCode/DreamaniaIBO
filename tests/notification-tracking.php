<?php
if (PHP_SAPI !== 'cli') exit;
$dir=sys_get_temp_dir().'/dm-follow-'.bin2hex(random_bytes(6));
mkdir($dir.'/data',0700,true);
copy(dirname(__DIR__).'/db.php',$dir.'/db.php');
putenv('DATABASE_URL=sqlite-test');
require $dir.'/db.php';
function expectTracking($flag) {if (!$flag) throw new RuntimeException('Tracking check failed');}
$pdo=DB::getConnection();
expectTracking(DB::getDriverName()==='sqlite');
$noticeId=(int)DB::getActiveInAppNotification()['id'];
$device=DB::getOrCreateDeviceManual('AB:12:34:56:78:90','','tv','1.3.0');
expectTracking(DB::getOrCreateDeviceManual($device['mac_address'])['app_version']==='1.3.0');
$token=DB::notificationToken($noticeId,(int)$device['id']);
DB::confirmNotification(str_repeat('a',64));
expectTracking(!$pdo->query('SELECT received_at FROM notification_delivery')->fetchColumn());
DB::confirmNotification($token);
expectTracking(DB::notificationToken($noticeId,(int)$device['id'])===null);
for($i=0;$i<26;$i++)DB::getOrCreateDeviceManual(sprintf('CD:12:34:56:78:%02X',$i),'','tv','1.2.8');
DB::getOrCreateDeviceManual('EF:12:34:56:78:90','','tv','1.2.9','Samsung Tizen TV');
$isLogged=true;$role='admin';$allAppNotifications=DB::getAllAppNotifications();
foreach([['confirmed',1],['old',26],['current',1],['other',1],['none',27]] as [$status,$expected]){
 $_GET=['state'=>$status];
 ob_start();require dirname(__DIR__).'/admin-tracking.php';ob_end_clean();
 expectTracking(count($rows)===$expected && $pages===(int)ceil($expected/25));
}
$_GET=['client'=>'ab1234'];
ob_start();require dirname(__DIR__).'/admin-tracking.php';$page=ob_get_clean();
expectTracking(count($rows)===1 && str_contains($page,'AB:12:34:56:78:90'));
echo "OK delivery, receipts, version filters, Tizen, MAC, pagination\n";

$recipient=DB::getOrCreateDeviceManual('CD:12:34:56:78:00');
$rid=(int)$recipient['id'];
$reminder=DB::addAppNotification('update','Android 1.3.0',"Update\nMise à jour\nتحديث\n7454701",'android130');
$pdo->prepare('INSERT INTO notification_audience(notification_id,device_id) VALUES (?,?)')->execute([$reminder,$rid]);
foreach(['1.3.0','1.3.1','1.10.0','1.0.0','','unknown'] as $version){
    expectTracking((int)DB::getActiveInAppNotification($rid,$version)['id']===$noticeId);
}
expectTracking((int)DB::getActiveInAppNotification($rid,'1.2.9','Samsung Tizen TV')['id']===$noticeId);
expectTracking((int)DB::getActiveInAppNotification((int)$device['id'],'1.2.8')['id']===$noticeId);
expectTracking((int)DB::getActiveInAppNotification()['id']===$noticeId);
expectTracking((int)DB::getActiveInAppNotification($rid,'1.2.8')['id']===$reminder);
foreach(['fr-FR'=>'Mise à jour','ar-MA'=>'تحديث','en'=>'Update'] as $locale=>$line){
    expectTracking(DB::getActiveInAppNotification($rid,'1.2.8','TV',$locale)['message']===$line."\n7454701");
}
$allAppNotifications=DB::getAllAppNotifications();
$_GET=['notice'=>$reminder];
ob_start();require dirname(__DIR__).'/admin-tracking.php';ob_end_clean();
expectTracking(count($rows)===1 && $totals['old']===1);
echo "OK reminder audience and locale\n";
