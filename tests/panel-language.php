<?php
if (PHP_SAPI !== 'cli') exit;
require dirname(__DIR__).'/panel-language.php';
$old=['title'=>'Dreamania Player v1.2.8 PRO est disponible !','type'=>'update','content'=>'La nouvelle mise à jour v1.2.8','changelog'=>'1.2.8','badge'=>'1.2.8','action_notes'=>'1.2.8'];
foreach(['fr'=>'Comptes clients','en'=>'Customer accounts','ar'=>'حسابات العملاء','bad'=>'Customer accounts'] as $lang=>$expected){
    $_COOKIE['panel_language']=$lang;
    if(panelText('Comptes clients')!==$expected) throw new Exception($lang);
    foreach(['1.2.8'=>'1.3.0','1.4.0'=>'1.4.0'] as $stored=>$current){
        $card=panelRelease($old,['app_version'=>$stored,'downloader_code'=>'123456']);
        if(str_contains(implode(' ',$card),'1.2.8') || !str_contains($card['title'],$current) || !str_contains($card['action_notes'],'123456')) throw new Exception('Stale release');
    }
    $custom=['title'=>'Maintenance']+$old;
    if(panelRelease($custom,[])!==$custom) throw new Exception('Overwritten announcement');
}
echo "OK panel languages and release card\n";
