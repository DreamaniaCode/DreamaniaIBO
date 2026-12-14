<?php
if (empty($isLogged) || ($role ?? '') !== 'admin') exit;
$searchOrders = $activeTab === 'orders';
?>
<style>
#macTools, #macTools form {display:flex;align-items:center;flex-wrap:wrap;gap:10px}
#macTools {margin:0 0 18px;padding:14px;border:1px solid #8494bb40;border-radius:16px;background:#8494bb0b}
#macTools form {flex:1 1 450px;margin:0}
#macTools input {flex:1 1 180px;min-width:0;margin:0;font-family:monospace}
#macTools select {width:auto;margin:0}
#macTools details {flex-basis:100%}
#macTools summary {cursor:pointer;font-weight:600}
#macLog {max-height:280px;overflow:auto}
#macLog a {display:flex;justify-content:space-between;flex-wrap:wrap;padding:12px 4px;border-top:1px solid #8494bb40;color:inherit}
#macLog a:hover {background:#8494bb18}
#macToast {position:fixed;z-index:9000;bottom:20px;right:4%;max-width:92%;padding:16px;border-radius:14px;background:#173252;color:white;box-shadow:0 8px 36px #0005}
</style>
<section id="macTools">
    <form method="get">
        <input type="hidden" name="mac_only" value="1">
        <input type="search" name="q" aria-label="<?= panelText('Adresse MAC complète ou partielle') ?>" placeholder="MAC · AA:BB:CC ou AABBCC" value="<?= htmlspecialchars(($searchOrders || $activeTab === 'playlists') ? $filterSearch : '', ENT_QUOTES) ?>">
        <select name="tab" aria-label="<?= panelText('Rechercher dans') ?>">
            <option value="playlists"><?= panelText('Comptes') ?></option>
            <option value="orders" <?= $searchOrders ? 'selected' : '' ?>><?= panelText('Commandes') ?></option>
        </select>
        <?php if ($searchOrders && ($_GET['status'] ?? '') === 'pending'): ?>
            <input type="hidden" name="status" value="pending">
        <?php endif; ?>
        <button class="btn btn-sm"><?= panelText('Rechercher') ?></button>
    </form>
    <a class="btn btn-secondary btn-sm" id="pendingLink" href="?tab=orders&amp;status=pending"><?= $pendingOrdersCount ?> <?= panelText('en attente') ?></a>
    <button type="button" class="btn btn-secondary btn-sm" id="macNotify"><?= panelText('Activer les alertes navigateur') ?></button>
    <details>
        <summary><?= panelText('Activations récentes ·') ?> <small id="macState"><?= panelText('Connexion…') ?></small></summary>
        <div id="macLog"></div>
    </details>
    <a id="macToast" role="status" hidden></a>
</section>
<script>
(() => {
    const el = id => document.getElementById(id);
    const button = el('macNotify'), toast = el('macToast');
    const supported = window.isSecureContext && 'Notification' in window;
    let enabled = false, cursor = null, loading = false, timer;
    try { enabled = supported && Notification.permission === 'granted' && localStorage.macAlerts === 'on'; } catch {}
    function label() {
        button.disabled = !supported || Notification.permission === 'denied';
        button.textContent = button.disabled ? <?= json_encode(''.panelText('Alertes dans le panneau uniquement').'') ?> :
            enabled ? <?= json_encode(''.panelText('Désactiver les alertes navigateur').'') ?> : <?= json_encode(''.panelText('Activer les alertes navigateur').'') ?>;
    }
    label();
    const form = el('macTools').querySelector('form');
    form.onsubmit = () => {
        if (form.elements.status) form.elements.status.disabled = form.elements.tab.value !== 'orders';
    };
    button.onclick = async () => {
        enabled = !enabled && await Notification.requestPermission() === 'granted';
        try { localStorage.macAlerts = enabled ? 'on' : 'off'; } catch {}
        label();
    };
    async function refresh() {
        if (loading) return;
        loading = true;
        try {
            const res = await fetch('?activation_feed=1', {cache:'no-store'});
            if (!res.ok) throw Error();
            const {events, pending} = await res.json();
            el('pendingLink').textContent = pending + <?= json_encode(' '.panelText('en attente').'') ?>;
            el('orderCount').hidden = !pending;
            el('orderCount').textContent = pending;
            el('macState').textContent = <?= json_encode(''.panelText('À jour ·').' ') ?> + new Date().toLocaleTimeString();
            const latest = Number(events[0]?.id || 0);
            if (latest === cursor) return;
            const log = el('macLog');
            log.textContent = events.length ? '' : <?= json_encode(''.panelText('Aucune nouvelle activité').'') ?>;
            for (const item of events) {
                const link = document.createElement('a'), date = document.createElement('small');
                const action = item.kind === 'requested' ? <?= json_encode(''.panelText('Demande reçue').'') ?> : <?= json_encode(''.panelText('Compte activé').'') ?>;
                const plan = item.plan === 'sub_lifetime' ? <?= json_encode(''.panelText('À vie').'') ?> : <?= json_encode(''.panelText('1 an').'') ?>;
                link.href = '?tab=' + (item.order_id ? 'orders' : 'playlists') + '&mac_only=1&q=' + encodeURIComponent(item.mac_address);
                link.textContent = [action, item.mac_address, plan, item.order_id ? '#' + item.order_id : <?= json_encode(''.panelText('Manuel').'') ?>].join(' · ');
                if (cursor !== null && Number(item.id) > cursor && Number(item.id) === latest) {
                    const count = events.filter(e => Number(e.id) > cursor).length;
                    toast.href = count > 1 ? '#macTools' : link.href;
                    toast.onclick = () => { el('macTools').querySelector('details').open = true; };
                    toast.textContent = (count > 1 ? count + ' événements · ' : '') + link.textContent;
                    toast.hidden = false;
                    clearTimeout(timer);
                    timer = setTimeout(() => toast.hidden = true, 12000);
                    if (enabled) {
                        try {
                            const notice = new Notification('Dreamania Player', {body:toast.textContent, tag:'activation-'+latest});
                            notice.onclick = () => { window.focus(); toast.click(); notice.close(); };
                        } catch { button.textContent = <?= json_encode(''.panelText('Alertes dans le panneau uniquement').'') ?>; }
                    }
                }
                date.textContent = item.created_at;
                link.append(date);
                log.append(link);
            }
            cursor = latest;
        } catch {
            el('macState').textContent = <?= json_encode(''.panelText('Suivi interrompu · nouvelle tentative dans 15 s').'') ?>;
        } finally { loading = false; }
    }
    refresh();
    setInterval(refresh, 15000);
    window.addEventListener('focus', refresh);
})();
</script>
