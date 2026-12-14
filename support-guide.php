<?php
$groupUrl = 'https://chat.whatsapp.com/KisTs0xqGaHBRYvGXt7CDb';
$groupTitle = $t('Rejoindre le groupe WhatsApp d’assistance', 'Join the WhatsApp support group', 'انضم إلى مجموعة الدعم على واتساب');
$answers = match ($lang) {
'ar' => [
    'أين أجد مفتاح الجهاز؟' => 'افتح Dreamania Player على التلفزيون. أدخل عنوان MAC ومفتاح الجهاز الظاهرين على الشاشة في «جهازي». لا تشارك المفتاح مع أي شخص.',
    'كيف أقدّم طلبًا؟' => 'سجّل الدخول إلى «جهازي» واختر الباقة وطريقة الدفع. بعد الدفع، أدخل اسمك الكامل ورقم واتساب ومرجع المعاملة. إرفاق الإيصال اختياري.',
    'أين أجد مرجع المعاملة؟' => 'افتح تفاصيل الدفع في تطبيق البنك أو PayPal وانسخ مرجع التحويل أو معرّف المعاملة. لا ترسل كلمة المرور أو الرمز البنكي.',
    'هل استلمتم طلبي؟' => 'راجع سجل طلبات التفعيل في «جهازي». إذا وجدت عبارة «بانتظار التحقق»، فقد تم تسجيل طلبك ولا داعي لإرساله مجددًا.',
    'كيف أراسل الدعم بخصوص طلبي؟' => 'بعد تسجيل الطلب يظهر زر واتساب في ملخص الطلب لمراسلتنا على الخاص مع رقم الطلب. إرسال الرسالة اختياري ولا يفعّل الحساب تلقائيًا.',
],
'en' => [
    'Where is my device key?' => 'Open Dreamania Player on your TV. Enter the MAC address and device key shown there under My device. Keep the key private.',
    'How do I place an order?' => 'Sign in under My device. Choose a plan and payment method. After payment, enter your full name, WhatsApp number and transaction reference. A receipt is optional.',
    'Where is my transaction reference?' => 'Open the payment details in PayPal or your banking app. Copy the transaction ID or transfer reference. Never enter your password or bank code.',
    'Did you receive my request?' => 'Check your order history under My device. A pending order has been recorded and is awaiting payment verification. No need to submit it again.',
    'How do I send a message?' => 'After you submit your order, the receipt page offers an optional WhatsApp message with your order number. Sending it does not activate your account.',
],
'fr' => [
    'Où trouver ma clé ?' => 'Ouvrez Dreamania Player sur la TV. Dans « Mon appareil », saisissez l’adresse MAC et la clé affichées sur la TV. Gardez cette clé confidentielle.',
    'Comment commander ?' => 'Connectez-vous dans « Mon appareil ». Choisissez la formule et le mode de paiement. Après le paiement, saisissez votre nom complet, votre numéro WhatsApp et la référence. Le justificatif est facultatif.',
    'Où trouver la référence ?' => 'Ouvrez le détail du paiement sur PayPal ou dans votre application bancaire. Copiez le numéro de transaction ou la référence du virement. Ne donnez jamais votre mot de passe ou votre code bancaire.',
    'Ma demande a-t-elle été reçue ?' => 'Consultez l’historique dans « Mon appareil ». Une commande en cours de validation est enregistrée et attend la vérification du paiement. Inutile de la soumettre à nouveau.',
    'Comment envoyer un message ?' => 'Après validation du formulaire, le récapitulatif propose un message WhatsApp facultatif avec le numéro de commande. Ce message ne déclenche pas l’activation.',
],
};
if (!empty($adminGuide)) {
    $answers = match ($lang) {
    'en' => [
        'How do I find a device?' => 'Search by MAC address. Check the device key and expiry on the matching account.',
        'How do I verify payment?' => 'Compare the amount and reference in Orders with the payment received in your bank or PayPal account. A screenshot alone is insufficient.',
        'When can I activate an account?' => 'Verify payment, the MAC address and the plan before approving the order. Then check the new expiry date.',
        'How do I check updates?' => 'Open Update tracking to see the version reported by each device. Install the Android APK from the website without uninstalling the player.',
    ],
    'ar' => [
        'كيف أجد جهازا؟' => 'ابحث بعنوان MAC وتحقق من مفتاح الجهاز وتاريخ انتهاء الحساب.',
        'كيف أتحقق من الدفع؟' => 'قارن المبلغ والمرجع في الطلبات بالدفعة المستلمة في حسابك البنكي أو باي بال. لقطة الشاشة وحدها لا تكفي.',
        'متى أفعّل الحساب؟' => 'تحقق من الدفع وعنوان MAC والباقة قبل قبول الطلب ثم راجع تاريخ الانتهاء الجديد.',
        'كيف أتابع التحديثات؟' => 'افتح متابعة التحديثات لمعرفة إصدار كل جهاز. ثبّت ملف أندرويد من الموقع دون حذف التطبيق.',
    ],
    default => [
        'Comment retrouver un appareil ?' => 'Utilisez la recherche MAC dans le panneau. Vérifiez la clé et la date d’expiration sur la fiche du bon appareil.',
        'Comment vérifier une commande ?' => 'Dans les commandes, comparez le montant et la référence avec la transaction reçue sur votre compte bancaire ou PayPal. Un message ou une capture seuls ne prouvent pas le paiement.',
        'Quand activer un compte ?' => 'Après vérification du paiement, contrôlez la MAC et la formule avant de valider la commande. Vérifiez ensuite la nouvelle date d’expiration.',
        'Un client voit encore une ancienne version ?' => 'Comparez la version affichée dans ses réglages à celle du site. Pour Android, utilisez le téléchargement officiel et installez la mise à jour sans désinstaller le lecteur.',
    ],
    };
}
?>
<style>
#orderGuide{position:fixed;inset-inline-end:16px;bottom:calc(12px + env(safe-area-inset-bottom));z-index:95;display:flex;align-items:center;gap:6px;text-align:start;color:#fff;background:#101929;border:1px solid #43536c;border-radius:18px;padding:5px;box-shadow:0 6px 25px #02081555;font:14px/1.4 system-ui}
body:has(#orderGuide){padding-bottom:calc(84px + env(safe-area-inset-bottom))}
#orderGuide>button,#orderGuide>a{min-height:44px;box-sizing:border-box}
#orderGuide :focus-visible{outline:3px solid #85ddff;outline-offset:2px}
#orderGuide dialog{overflow:auto;overscroll-behavior:contain;box-sizing:border-box}
@media(max-width:540px){#orderGuide{inset-inline-end:8px;max-width:calc(100vw - 16px);font-size:13px}#orderGuide>a{font-size:13px}}
#orderGuide dialog{margin:auto;width:min(420px,92vw);max-height:85dvh;padding:22px;background:#121927;border:1px solid #394354;border-radius:20px;color:#f5f7fb;text-align:start;font:15px/1.5 system-ui}
#orderGuide dialog::backdrop{background:#03060bba}
#orderGuide button{background:#273248;color:inherit;border:none;padding:10px 12px;border-radius:12px;cursor:pointer;font:inherit}
#orderGuide .choices{display:grid;gap:6px;margin:16px 0}
#orderGuide .choices button{text-align:start}
#orderGuide button:hover,#orderGuide button[aria-pressed=true]{background:#354f79}
#orderGuide output{display:block;padding:14px;border-radius:12px;background:#0b1120;margin-bottom:14px;white-space:normal}
#orderGuide a{color:#add6ff}
#orderGuide .support-group{display:inline-flex;align-items:center;gap:8px;color:#8ce9c1;padding:10px 8px;white-space:normal;font-size:14px;line-height:1.5}
#orderGuide .support-group:hover{text-decoration:underline}
#orderGuide small{display:block;color:#c9d4eb;line-height:1.6;font-size:13px}
#orderGuide{max-width:100%;overflow-wrap:anywhere}
#orderGuide dialog{direction:inherit}
</style>
<div id="orderGuide">
    <button type="button" aria-haspopup="dialog" onclick="document.getElementById('guideDialog').showModal()"><?= $t('Assistant d’aide','Help assistant','مساعد الدعم') ?></button>
    <a class="support-group" aria-label="<?= $groupTitle ?>" title="<?= $groupTitle ?>" href="<?= $groupUrl ?>" target="_blank" rel="noopener noreferrer"><?= $t('Groupe WhatsApp','Join group','انضم للمجموعة') ?> ↗</a>
    <dialog id="guideDialog" aria-labelledby="guideTitle">
        <form method="dialog" style="float:inline-end"><button aria-label="<?= $t('Fermer','Close','إغلاق') ?>">×</button></form>
        <strong id="guideTitle">Dreamania · <?= $t('Aide automatique','Automated help','مساعدة تلقائية') ?></strong>
        <div class="choices">
        <?php foreach ($answers as $question => $answer): ?>
            <button type="button" aria-pressed="false" data-answer="<?= htmlspecialchars($answer, ENT_QUOTES) ?>"><?= htmlspecialchars($question) ?></button>
        <?php endforeach; ?>
        </div>
        <output aria-live="polite"><?= $t('Choisissez une question ci-dessus.','Choose a question above.','اختر سؤالًا من القائمة أعلاه.') ?></output>
        <?php if (empty($adminGuide)): ?>
        <a href="/device.php?lang=<?= $lang ?>#activation-section"><?= $t('Mon appareil','My device','جهازي') ?> ↗</a>
        <?php endif; ?>
        <hr>
        <a class="support-group" href="<?= $groupUrl ?>" target="_blank" rel="noopener noreferrer"><?= $groupTitle ?> ↗</a>
        <small><?= $t('Aide générale uniquement. Ne publiez ni clé, ni reçu, ni coordonnées dans le groupe.', 'General help only. Keep device keys, receipts and personal details out of the group.', 'المجموعة للمساعدة العامة فقط. لا تنشر مفتاح جهازك أو إيصال الدفع أو بياناتك الشخصية فيها.') ?></small>
    </dialog>
</div>
<script>
document.querySelectorAll('#orderGuide [data-answer]').forEach(button => {
    button.onclick = () => {
        button.parentNode.querySelectorAll('button').forEach(other => other.setAttribute('aria-pressed', String(other === button)));
        document.querySelector('#orderGuide output').textContent = button.dataset.answer;
        document.querySelector('#orderGuide output').scrollIntoView({block:'nearest'});
    };
});
</script>
