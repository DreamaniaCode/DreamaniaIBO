<?php
declare(strict_types=1);
require_once __DIR__.'/public-language.php';

function panelLanguage(): string {
    return publicLanguage($_COOKIE['panel_language'] ?? 'en');
}

function panelText(string $label): string {
    static $translations;
    $translations ??= require __DIR__.'/panel-labels.php';
    $i = ['en'=>0,'fr'=>1,'ar'=>2][panelLanguage()];
    return htmlspecialchars($translations[$label][$i] ?? $label, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

// Localize only generated APK announcements. Preserve authored posts and the historical record.
function panelRelease(?array $post, array $settings): ?array {
    if (!$post || $post['type'] !== 'update' ||
        !preg_match('/^Dreamania Player v([0-9.]+) PRO est disponible\s*!$/u',trim($post['title']),$match)
        || !str_starts_with($post['content'],'La nouvelle mise à jour ')) return $post;
    $version = ltrim(trim($settings['app_version'] ?? ''),'vV');
    if (!preg_match('/^\d+\.\d+\.\d+$/D',$version) || version_compare($version,'1.3.0','<')) $version='1.3.0';
    $code=$settings['downloader_code'] ?? '7454701';
    $t=publicTranslator(panelLanguage());
    $post['badge']='🚀 '.$t('Mise à jour','Update','تحديث')." v$version PRO";
    $post['title']="Dreamania Player v$version PRO · Android";
    $post['content']=$t('La dernière version Android est disponible sur le site.','The latest Android version is available on the website.','أحدث إصدار لأندرويد متاح على الموقع.');
    $post['changelog']=$version==='1.3.0' ? $t(
        "Choix de la langue dans Réglages · Français, anglais et arabe\nQR code du groupe WhatsApp dans Réglages\nSuivi des versions et des notifications dans le panneau",
        "Choose English, French or Arabic in Settings\nScan the WhatsApp support QR code in Settings\nTrack versions and notifications in the dashboard",
        "اختر العربية أو الفرنسية أو الإنجليزية في الإعدادات\nامسح رمز مجموعة دعم واتساب في الإعدادات\nتابع الإصدارات والإشعارات من لوحة التحكم"
    ) : $post['title'];
    $post['action_notes']=$t(
        "Installez la version $version avec Downloader (code $code).\nConservez l’application installée pendant la mise à jour.",
        "Install version $version using Downloader (code $code).\nUpdate without uninstalling the app.",
        "ثبّت الإصدار $version عبر Downloader بالرمز $code.\nحدّث التطبيق دون حذف النسخة المثبتة."
    );
    $post['generated_release']=true;
    return $post;
}
