<?php
if (PHP_SAPI !== 'cli') exit;
$tmp = sys_get_temp_dir() . '/dreamania-' . bin2hex(random_bytes(8));
mkdir($tmp, 0700);
putenv('DATABASE_URL=sqlite-test');
copy(dirname(__DIR__) . '/db.php', $tmp . '/db.php');
require $tmp . '/db.php';
function checkActivation($value, string $label): void {
    if (!$value) throw new RuntimeException($label);
    echo "OK $label\n";
}
$mac = 'AA:BB:CC:DD:EE:FF';
$data = ['mac_address' => $mac, 'plan' => 'sub_1y', 'amount_dh' => 100];
$id = DB::createOrder($data);
$feed = DB::activationFeed();
checkActivation($feed['pending'] === 1 && $feed['events'][0]['kind'] === 'requested', 'request');
checkActivation(DB::approveOrder($id)['status'], 'approval');
checkActivation(!DB::approveOrder($id)['status'] && !DB::rejectOrder($id), 'final decision');
$feed = DB::activationFeed();
checkActivation(!$feed['pending'] && count($feed['events']) === 2 && $feed['events'][0]['kind'] === 'activated' && $feed['events'][0]['order_id'] == $id, 'single activation');
foreach (['aabbcc', 'AA-BB', 'aabb.ccdd.eeff', 'BB:CC'] as $q) {
    checkActivation(DB::getDevicesPaginated(['search'=>$q, 'mac_only'=>true])['total'] === 1, $q);
}
$id = DB::createOrder($data);
checkActivation(DB::rejectOrder($id) && !DB::approveOrder($id)['status'], 'rejection');
$id = DB::createOrder(['plan'=>'invalid'] + $data);
checkActivation(!DB::approveOrder($id)['status'] && DB::getOrderById($id)['status'] === 'pending', 'rollback');
$device = DB::getDeviceByMac($mac);
checkActivation(DB::activateSubscription($device['id'], 'sub_lifetime')['status'] && DB::activationFeed()['events'][0]['plan'] === 'sub_lifetime', 'manual activation');
