<?php
if (empty($isLogged) || ($role ?? '') !== 'admin') exit;
require_once __DIR__.'/panel-language.php';
$h = static fn($v) => htmlspecialchars((string)$v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
$selected = (int)($_GET['notice'] ?? 0);
$available = array_column($allAppNotifications,'id');
if (!in_array($selected, array_map('intval',$available), true)) {
    $selected = (int)(DB::getActiveInAppNotification()['id'] ?? $available[0] ?? 0);
}
$filter = (string)($_GET['state'] ?? '');
$query = substr(trim((string)($_GET['client'] ?? '')),0,100);
$labels = [''=>'Tous','current'=>'1.3.0 ou plus récente','old'=>'Ancienne version','unknown'=>'Version inconnue','other'=>'Samsung Tizen','confirmed'=>'Réception confirmée','sent'=>'Envoyée, non confirmée','none'=>'Aucun envoi enregistré'];
$labels = array_map('panelText', $labels);
if (!isset($labels[$filter])) $filter='';
$totals = array_fill_keys(array_keys($labels),0);
$kind = array_column($allAppNotifications,'target_type','id')[$selected] ?? 'all';
$audience = $kind === 'android130' ? 'JOIN notification_audience a ON a.device_id=d.id AND a.notification_id='.(int)$selected : '';
$report = DB::getConnection()->prepare("SELECT d.mac_address,d.app_version,d.last_seen,d.notes,
    n.sent_at,n.received_at,
    (SELECT customer_name FROM orders WHERE mac_address=d.mac_address AND customer_name IS NOT NULL ORDER BY id DESC LIMIT 1) AS customer
    FROM devices d $audience LEFT JOIN notification_delivery n ON n.device_id=d.id AND n.notification_id=?
    WHERE d.deleted_at IS NULL ORDER BY d.last_seen DESC,d.id DESC");
$report->execute([$selected]);
$rows=[];
while ($item=$report->fetch()) {
    $mac=$item['mac_address'];
    $compact=preg_replace('/[:. -]/','',$query);
    if ($query!=='' && stripos($item['customer']??'',$query)===false &&
        ($compact==='' || stripos(preg_replace('/[:. -]/','',$mac),$compact)===false)) continue;
    $v=ltrim(trim($item['app_version']??''),'vV');
    $versionState=stripos($item['notes']??'','Tizen')!==false ? 'other' :
        (!preg_match('/^[0-9]+(\.[0-9]+){1,3}$/D',$v) || $v==='1.0.0' ? 'unknown' :
        (version_compare($v,'1.3.0','>=') ? 'current':'old'));
    $delivery=$item['received_at']?'confirmed':($item['sent_at']?'sent':'none');
    $totals['']++;$totals[$versionState]++;$totals[$delivery]++;
    if ($filter==='' || $filter===$versionState || $filter===$delivery) $rows[]=[$item,$versionState,$delivery];
}
$pages=max(1,(int)ceil(count($rows)/25));
$pg=min($pages,max(1,(int)($_GET['pg']??1)));
$reportLink=static fn($state,$p=1)=>'?'.http_build_query(['tab'=>'tracking','notice'=>$selected,'client'=>$query,'state'=>$state,'pg'=>$p]);
?>
<style>
#tracking nav,#tracking form{display:flex;flex-wrap:wrap;gap:10px;align-items:center;margin:16px 0}
#tracking nav a{color:inherit;text-decoration:none;border:1px solid #8295af66;border-radius:12px;padding:10px}
#tracking a[aria-current]{background:#234c81;color:white}
#tracking form>*{width:auto;max-width:100%;margin:0}
#tracking td small{display:block;opacity:.8}
#tracking p{line-height:1.6;font-size:14px}
</style>
<section class="card" id="tracking">
<h2><?= panelText('Suivi des appareils · Android 1.3.0') ?></h2>
<?php if ($kind==='android130'): ?><p><?= panelText('Rappel ciblé · Seuls les appareils sélectionnés au lancement sont listés. Les appareils passés à la 1.3.0 ne reçoivent plus ce rappel.') ?></p><?php endif ?>
<p><?= panelText('Dernière version déclarée par chaque appareil. Une réception confirme que l’application a reçu le message, sans garantir sa lecture. Les anciennes installations ne renvoient pas de confirmation. Les envois antérieurs au suivi ne sont pas reconstitués.') ?></p>
<form method="get">
<input type="hidden" name="tab" value="tracking">
<select name="notice" aria-label="<?= panelText('Notification') ?>">
<?php foreach($allAppNotifications as $notice): ?>
<option value="<?= (int)$notice['id'] ?>" <?= (int)$notice['id']===$selected?'selected':'' ?>><?= $h($notice['title']) ?></option>
<?php endforeach ?>
</select>
<input type="search" name="client" placeholder="<?= panelText('Nom ou adresse MAC') ?>" aria-label="<?= panelText('Nom ou adresse MAC') ?>" value="<?= $h($query) ?>">
<button class="btn btn-primary"><?= panelText('Rechercher') ?></button>
<a class="btn" href="?tab=tracking"><?= panelText('Réinitialiser') ?></a>
</form>
<nav aria-label="<?= panelText('Filtrer les appareils') ?>">
<?php foreach($labels as $key=>$label): ?>
<a href="<?= $h($reportLink($key)) ?>" <?= $key===$filter?'aria-current="true"':'' ?>><?= $label ?> <b><?= $totals[$key] ?></b></a>
<?php endforeach ?>
</nav>
<div style="overflow:auto"><table><thead><tr><th><?= panelText('Client / MAC') ?></th><th><?= panelText('Version déclarée') ?></th><th><?= panelText('Dernier contact') ?></th><th><?= panelText('Notification') ?></th><th><?= panelText('Premier envoi') ?></th><th><?= panelText('Réception') ?></th></tr></thead><tbody>
<?php foreach(array_slice($rows,($pg-1)*25,25) as [$item,$vs,$ds]): ?>
<tr><td><?= $h($item['customer']?:'—') ?><small><?= $h($item['mac_address']) ?></small></td>
<td><?= $h($item['app_version']?:'—') ?><small><?= $labels[$vs] ?></small></td>
<td><?= $h($item['last_seen']) ?></td><td><?= $labels[$ds] ?></td><td><?= $h($item['sent_at']??'—') ?></td><td><?= $h($item['received_at']??'—') ?></td></tr>
<?php endforeach ?>
<?php if(!$rows): ?><tr><td colspan="6"><?= panelText('Aucun appareil correspondant.') ?></td></tr><?php endif ?>
</tbody></table></div>
<nav aria-label="<?= panelText('Pages du suivi') ?>">
<?php if($pg>1): ?><a href="<?= $h($reportLink($filter,$pg-1)) ?>"><?= panelText('Précédente') ?></a><?php endif ?>
Page <?= $pg ?> / <?= $pages ?>
<?php if($pg<$pages): ?><a href="<?= $h($reportLink($filter,$pg+1)) ?>"><?= panelText('Suivante') ?></a><?php endif ?>
</nav>
</section>
