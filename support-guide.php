<?php
$guideEnglish = !empty($en);
$answers = $guideEnglish ? [
    'Where is my device key?' => 'Open Dreamania Player on your TV. Enter the MAC address and device key shown there under My device. Keep the key private.',
    'How do I place an order?' => 'Sign in under My device. Choose a plan and payment method. After payment, enter your full name, WhatsApp number and transaction reference. A receipt is optional.',
    'Where is my transaction reference?' => 'Open the payment details in PayPal or your banking app. Copy the transaction ID or transfer reference. Never enter your password or bank code.',
    'Did you receive my request?' => 'Check your order history under My device. A pending order has been recorded and is awaiting payment verification. No need to submit it again.',
    'How do I send a message?' => 'After you submit your order, the receipt page offers an optional WhatsApp message with your order number. Sending it does not activate your account.',
] : [
    'Où trouver ma clé ?' => 'Ouvrez Dreamania Player sur la TV. Dans « Mon appareil », saisissez l’adresse MAC et la clé affichées sur la TV. Gardez cette clé confidentielle.',
    'Comment commander ?' => 'Connectez-vous dans « Mon appareil ». Choisissez la formule et le mode de paiement. Après le paiement, saisissez votre nom complet, votre numéro WhatsApp et la référence. Le justificatif est facultatif.',
    'Où trouver la référence ?' => 'Ouvrez le détail du paiement sur PayPal ou dans votre application bancaire. Copiez le numéro de transaction ou la référence du virement. Ne donnez jamais votre mot de passe ou votre code bancaire.',
    'Ma demande a-t-elle été reçue ?' => 'Consultez l’historique dans « Mon appareil ». Une commande en cours de validation est enregistrée et attend la vérification du paiement. Inutile de la soumettre à nouveau.',
    'Comment envoyer un message ?' => 'Après validation du formulaire, le récapitulatif propose un message WhatsApp facultatif avec le numéro de commande. Ce message ne déclenche pas l’activation.',
];
?>
<style>
#orderGuide{position:relative;text-align:left;color:inherit}
#orderGuide dialog{margin:auto;width:min(420px,92vw);max-height:85dvh;padding:22px;background:#121927;border:1px solid #394354;border-radius:20px;color:#f5f7fb;text-align:left;font:15px/1.5 system-ui}
#orderGuide dialog::backdrop{background:#03060bba}
#orderGuide button{background:#273248;color:inherit;border:none;padding:10px 12px;border-radius:12px;cursor:pointer;font:inherit}
#orderGuide .choices{display:grid;gap:6px;margin:16px 0}
#orderGuide .choices button{text-align:left}
#orderGuide button:hover,#orderGuide button[aria-pressed=true]{background:#354f79}
#orderGuide output{display:block;padding:14px;border-radius:12px;background:#0b1120;margin-bottom:14px;white-space:normal}
#orderGuide a{color:#add6ff}
</style>
<div id="orderGuide">
    <button type="button" aria-haspopup="dialog" onclick="document.getElementById('guideDialog').showModal()"><?= $guideEnglish ? 'Help assistant' : 'Assistant d’aide' ?></button>
    <dialog id="guideDialog" aria-labelledby="guideTitle">
        <form method="dialog" style="float:right"><button aria-label="<?= $guideEnglish ? 'Close' : 'Fermer' ?>">×</button></form>
        <strong id="guideTitle">Dreamania · <?= $guideEnglish ? 'Automated help' : 'Aide automatique' ?></strong>
        <div class="choices">
        <?php foreach ($answers as $question => $answer): ?>
            <button type="button" aria-pressed="false" data-answer="<?= htmlspecialchars($answer, ENT_QUOTES) ?>"><?= htmlspecialchars($question) ?></button>
        <?php endforeach; ?>
        </div>
        <output aria-live="polite"><?= $guideEnglish ? 'Choose a question above.' : 'Choisissez une question ci-dessus.' ?></output>
        <a href="/device.php?lang=<?= $guideEnglish ? 'en' : 'fr' ?>#activation-section"><?= $guideEnglish ? 'My device' : 'Mon appareil' ?> ↗</a>
    </dialog>
</div>
<script>
document.querySelectorAll('#orderGuide [data-answer]').forEach(button => {
    button.onclick = () => {
        button.parentNode.querySelectorAll('button').forEach(other => other.setAttribute('aria-pressed', String(other === button)));
        document.querySelector('#orderGuide output').textContent = button.dataset.answer;
    };
});
</script>
