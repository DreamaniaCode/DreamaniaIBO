<?php
/**
 * Dreamania Player - End-User Device & Playlist Portal
 * Inspired by iboplayer.com
 * Allows TV users to upload playlists (M3U & Xtream Codes) and activate subscriptions (PayPal & RIB).
 */

declare(strict_types=1);

session_start();
if (isset($_GET['lang'])) $_SESSION['device_lang'] = $_GET['lang'] === 'fr' ? 'fr' : 'en';
$en = ($_SESSION['device_lang'] ?? 'en') === 'en';
$t = static fn(string $fr, string $english): string => $en ? $english : $fr;
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/client-order.php';

try {
    $pdo = DB::getConnection();
} catch (Exception $e) {
    die("Database Connection Error: " . htmlspecialchars($e->getMessage()));
}

// CSRF token
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
$csrf = $_SESSION['csrf_token'];

$settings = DB::getAllSettings();
$pricing = DB::getPricing();
$price1Y = (string)$pricing['client_1y_dh'];
$priceLife = (string)$pricing['client_life_dh'];
$ribBank = $settings['rib_bank_name'] ?? 'CIH BANK';
$ribAccount = $settings['rib_account_name'] ?? 'DREAMANIA MEDIA';
$ribNumber = $settings['rib_number'] ?? '230 780 4567890123456789 12';
$ribSwift = $settings['rib_swift'] ?? 'CIHMMAMC';
$paypalEmail = $settings['paypal_email'] ?? 'contact@lumineasy.com';
$paypalMe = $settings['paypal_me_link'] ?? 'https://paypal.me/dreamaniacode';
$whatsapp = $settings['whatsapp_number'] ?? '+212600000000';

$msg = '';
$msgType = 'info';

// Logout
if (isset($_GET['action']) && $_GET['action'] === 'logout') {
    unset($_SESSION['client_mac'], $_SESSION['client_device_id'], $_SESSION['order_token'], $_SESSION['client_receipt']);
    header('Location: device.php');
    exit;
}

// Handle Form Submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $postCsrf = $_POST['csrf'] ?? '';
    if (!hash_equals($csrf, $postCsrf)) {
        $msg = $t("Session expirée ou requête invalide (CSRF). Veuillez réessayer.", "Your session expired. Please try again.");
        $msgType = "error";
    } else {
        $action = $_POST['action'] ?? '';

        // 1. Device Login
        if ($action === 'login') {
            $rawMac = trim($_POST['mac_address'] ?? '');
            $deviceKey = trim($_POST['device_key'] ?? '');

            if (empty($rawMac) || empty($deviceKey)) {
                $msg = $t("Veuillez saisir votre Adresse MAC et votre Clé d'appareil (Device Key).", "Enter your MAC address and device key.");
                $msgType = "error";
            } else {
                $normMac = DB::normalizeMac($rawMac);
                $device = DB::getDeviceByMacAndKey($normMac, $deviceKey, true);

                if ($device) {
                    unset($_SESSION['order_token'], $_SESSION['client_receipt']);
                    $_SESSION['client_mac'] = $device['mac_address'];
                    $_SESSION['client_device_id'] = $device['id'];
                    header('Location: device.php');
                    exit;
                } else {
                    $existing = DB::getDeviceByMac($normMac);
                    if ($existing) {
                        $msg = $t("Clé d'appareil incorrecte pour cette adresse MAC. Vérifiez l'écran de votre téléviseur.", "Incorrect key for this MAC address. Check the code on your TV.");
                    } else {
                        $msg = $t("Appareil introuvable. Veuillez d'abord ouvrir l'application Dreamania Player sur votre TV.", "Device not found. Open Dreamania Player on your TV first.");
                    }
                    $msgType = "error";
                }
            }
        }

        // Must be logged in for subsequent actions
        $currentMac = $_SESSION['client_mac'] ?? '';
        if (!empty($currentMac)) {
            // 2. Add M3U Playlist (URL or Uploaded File)
            if ($action === 'add_m3u') {
                $pName = trim($_POST['name'] ?? 'Ma Playlist M3U');
                $pUrl = trim($_POST['url'] ?? '');
                $isProtected = !empty($_POST['is_protected']);

                // Handle file upload
                if (!empty($_FILES['m3u_file']['name']) && $_FILES['m3u_file']['error'] === UPLOAD_ERR_OK) {
                    $fileTmp = $_FILES['m3u_file']['tmp_name'];
                    $fileName = $_FILES['m3u_file']['name'];
                    $fileExt = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));
                    $allowedExts = ['m3u', 'm3u8', 'txt'];

                    if (!in_array($fileExt, $allowedExts)) {
                        $msg = $t("Format de fichier non supporté. Veuillez sélectionner un fichier .m3u, .m3u8 ou .txt.", "Choose an M3U, M3U8 or TXT file.");
                        $msgType = "error";
                    } elseif (filesize($fileTmp) > 50 * 1024 * 1024) {
                        $msg = $t("Le fichier sélectionné est trop volumineux (maximum 50 Mo).", "The maximum file size is 50 MB.");
                        $msgType = "error";
                    } else {
                        $uploadDir = __DIR__ . '/data/playlists/';
                        if (!is_dir($uploadDir)) {
                            @mkdir($uploadDir, 0775, true);
                        }
                        $cleanMac = str_replace([':', '-'], '', $currentMac);
                        $savedName = 'pl_' . $cleanMac . '_' . time() . '_' . random_int(100, 999) . '.' . ($fileExt === 'txt' ? 'm3u' : $fileExt);
                        $destPath = $uploadDir . $savedName;

                        if (move_uploaded_file($fileTmp, $destPath)) {
                            $proto = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https://' : 'http://';
                            $host = $_SERVER['HTTP_HOST'] ?? 'dm.lumineasy.com';
                            $pUrl = $proto . $host . '/data/playlists/' . $savedName;

                            DB::addM3uPlaylist($currentMac, $pName, $pUrl, $isProtected);
                            $msg = $t("Fichier M3U téléversé avec succès ! Vos chaînes sont disponibles immédiatement sur votre TV.", "Playlist uploaded. Your channels are now available on your TV.");
                            $msgType = "success";
                        } else {
                            $msg = $t("Erreur lors de l'enregistrement du fichier M3U sur le serveur.", "Could not save the M3U file.");
                            $msgType = "error";
                        }
                    }
                } else {
                    if (!empty($pUrl) && !str_starts_with(strtolower($pUrl), 'http://') && !str_starts_with(strtolower($pUrl), 'https://')) {
                        $pUrl = 'http://' . $pUrl;
                    }

                    if (empty($pUrl) || strlen($pUrl) < 8) {
                        $msg = $t("Veuillez fournir une URL M3U/M3U8 valide ou sélectionner un fichier .m3u depuis votre appareil.", "Enter a valid playlist URL or select an M3U file.");
                        $msgType = "error";
                    } else {
                        DB::addM3uPlaylist($currentMac, $pName, $pUrl, $isProtected);
                        $msg = $t("Playlist M3U enregistrée avec succès ! Vos chaînes sont synchronisées sur votre appareil.", "Playlist saved and synced to your device.");
                        $msgType = "success";
                    }
                }
            }

            // 3. Add Xtream Codes Playlist
            elseif ($action === 'add_xtream') {
                $pName = trim($_POST['name'] ?? 'Serveur Xtream');
                $serverUrl = trim($_POST['server_url'] ?? '');
                if (!empty($serverUrl) && !str_starts_with(strtolower($serverUrl), 'http://') && !str_starts_with(strtolower($serverUrl), 'https://')) {
                    $serverUrl = 'http://' . $serverUrl;
                }
                $serverUrl = rtrim($serverUrl, '/');
                $username = trim($_POST['username'] ?? '');
                $password = trim($_POST['password'] ?? '');
                $isProtected = !empty($_POST['is_protected']);

                if (empty($serverUrl) || empty($username) || empty($password)) {
                    $msg = $t("Veuillez remplir l'URL du serveur, le nom d'utilisateur et le mot de passe.", "Enter the server URL, username and password.");
                    $msgType = "error";
                } else {
                    DB::addXtreamPlaylist($currentMac, $pName, $serverUrl, $username, $password, $isProtected);
                    $msg = $t("Connexion Xtream Codes enregistrée avec succès ! Vos chaînes sont disponibles sur votre appareil.", "Xtream Codes connected. Your channels are available on your device.");
                    $msgType = "success";
                }
            }

            // 4. Delete Playlist
            elseif ($action === 'delete_playlist') {
                $playlistId = (int)($_POST['playlist_id'] ?? 0);
                if ($playlistId > 0) {
                    DB::deletePlaylist($playlistId, $currentMac);
                    $msg = $t("Playlist supprimée avec succès.", "Playlist deleted.");
                    $msgType = "success";
                }
            }

            // 5. Toggle Playlist Protection (PIN lock)
            elseif ($action === 'toggle_protection') {
                $playlistId = (int)($_POST['playlist_id'] ?? 0);
                if ($playlistId > 0) {
                    DB::togglePlaylistProtection($playlistId, $currentMac);
                    $msg = $t("Verrouillage parental mis à jour pour cette playlist.", "Parental control updated.");
                    $msgType = "success";
                }
            }

            // 6. Order / Renew Subscription (PayPal or RIB)
            elseif ($action === 'order_subscription') {
                $proofPath = null;
                try {
                    if (empty($_SESSION['order_token']) || !is_string($_POST['order_token'] ?? null)
                        || !hash_equals($_SESSION['order_token'], $_POST['order_token'])) {
                        throw new InvalidArgumentException($t('Ce formulaire a expiré ou a déjà été envoyé. Consultez votre historique.', 'This form expired or has already been submitted. Check your order history.'));
                    }
                    $fields = clientOrderFields($_POST, $en);
                    $deviceObj = DB::getDeviceByMac($currentMac);
                    if (!$deviceObj || (int)$deviceObj['id'] !== (int)($_SESSION['client_device_id'] ?? 0)) {
                        throw new InvalidArgumentException($t('Reconnectez votre appareil avant de commander.', 'Reconnect your device before ordering.'));
                    }
                    $proofPath = saveClientProof($_FILES['proof_file'] ?? null, $en);
                    $orderId = DB::createOrder($fields + [
                        'order_type' => 'client',
                        'mac_address' => $currentMac,
                        'device_key' => $deviceObj['device_key'],
                        'amount_dh' => (float)($fields['plan'] === 'sub_lifetime' ? $priceLife : $price1Y),
                        'proof_file' => $proofPath,
                    ]);
                    unset($_SESSION['order_token']);
                    $_SESSION['client_receipt'] = $orderId;
                    require_once __DIR__ . '/activation-mail.php';
                    ActivationMail::notify($orderId);
                    header('Location: device.php?receipt=' . $orderId . '#receipt', true, 303);
                    exit;
                } catch (InvalidArgumentException $e) {
                    $msg = $e->getMessage();
                    $msgType = 'error';
                } catch (Throwable $e) {
                    if ($proofPath && !isset($orderId)) @unlink(__DIR__ . '/' . $proofPath);
                    $msg = $t('Enregistrement impossible. Vérifiez votre historique avant de réessayer.', 'Could not save your order. Check your order history before trying again.');
                    $msgType = 'error';
                }
            }
        }
    }
}

// Current Client State
$isClientLogged = !empty($_SESSION['client_mac']);
$clientDevice = null;
$clientPlaylists = [];
$clientOrders = [];
$receipt = null;

if ($isClientLogged) {
    $clientDevice = DB::getDeviceByMac($_SESSION['client_mac']);
    if (!$clientDevice) {
        unset($_SESSION['client_mac']);
        $isClientLogged = false;
    } else {
        $clientPlaylists = DB::isDeviceExpiredOrDisabled($clientDevice)['restricted'] ? [] : DB::getPlaylistsForDevice($_SESSION['client_mac']);
        $clientOrders = DB::getOrdersForDevice($_SESSION['client_mac']);
        $_SESSION['order_token'] ??= bin2hex(random_bytes(24));
        $receiptId = (int)($_SESSION['client_receipt'] ?? 0);
        if ($receiptId && (string)$receiptId === ($_GET['receipt'] ?? '')) {
            foreach ($clientOrders as $order) {
                if ((int)$order['id'] === $receiptId && $order['order_type'] === 'client' && $order['status'] === 'pending') {
                    $receipt = $order;
                    break;
                }
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="<?= $en ? 'en' : 'fr' ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $t("Espace Client &amp; Playlists", "My device &amp; playlists") ?> | Dreamania Player</title>
    <meta name="description" content="Gérez vos playlists IPTV et activez votre abonnement Dreamania Player pour Smart TV et Android TV.">
    <link rel="icon" type="image/png" href="assets/img/icon.png">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=JetBrains+Mono:wght@500;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --bg: #0b0914;
            --surface: #120e22;
            --card: #18132e;
            --card-hover: #201a3d;
            --primary: #8b5cf6;
            --primary-glow: rgba(139, 92, 246, 0.35);
            --secondary: #ec4899;
            --accent-gold: #f59e0b;
            --accent-gold-glow: rgba(245, 158, 11, 0.3);
            --success: #10b981;
            --danger: #ef4444;
            --text: #f8fafc;
            --text-secondary: #94a3b8;
            --border: rgba(255, 255, 255, 0.08);
            --border-highlight: rgba(139, 92, 246, 0.4);
            --radius-sm: 8px;
            --radius: 14px;
            --radius-lg: 20px;
        }

        * { box-sizing: border-box; margin: 0; padding: 0; }
        body {
            background-color: var(--bg);
            color: var(--text);
            font-family: 'Plus Jakarta Sans', sans-serif;
            min-height: 100vh;
            display: flex;
            flex-direction: column;
            background-image: 
                radial-gradient(circle at 15% 15%, rgba(139, 92, 246, 0.12) 0%, transparent 40%),
                radial-gradient(circle at 85% 85%, rgba(236, 72, 153, 0.1) 0%, transparent 40%);
            background-attachment: fixed;
        }

        /* Header */
        .portal-header {
            background: rgba(18, 14, 34, 0.85);
            backdrop-filter: blur(14px);
            border-bottom: 1px solid var(--border);
            padding: 16px 24px;
            position: sticky;
            top: 0;
            z-index: 100;
        }
        .header-content {
            max-width: 1200px;
            margin: 0 auto;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 16px;
        }
        .brand {
            display: flex;
            align-items: center;
            gap: 12px;
            text-decoration: none;
            color: #fff;
        }
        .brand img {
            width: 40px;
            height: 40px;
            border-radius: 10px;
            box-shadow: 0 4px 14px var(--primary-glow);
        }
        .brand-text h1 {
            font-size: 18px;
            font-weight: 800;
            letter-spacing: -0.5px;
        }
        .brand-text span {
            font-size: 11px;
            text-transform: uppercase;
            font-weight: 700;
            color: var(--primary);
            letter-spacing: 1px;
        }

        .header-nav {
            display: flex;
            align-items: center;
            gap: 12px;
        }

        /* Buttons */
        .btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            padding: 10px 18px;
            font-size: 13px;
            font-weight: 700;
            border-radius: var(--radius-sm);
            cursor: pointer;
            text-decoration: none;
            transition: all 0.2s ease;
            border: none;
        }
        .btn-primary {
            background: linear-gradient(135deg, #8b5cf6 0%, #6d28d9 100%);
            color: #fff;
            box-shadow: 0 4px 16px var(--primary-glow);
        }
        .btn-primary:hover {
            transform: translateY(-2px);
            filter: brightness(1.1);
        }
        .btn-secondary {
            background: rgba(255, 255, 255, 0.06);
            color: #fff;
            border: 1px solid var(--border);
        }
        .btn-secondary:hover {
            background: rgba(255, 255, 255, 0.12);
            border-color: var(--primary);
        }
        .btn-gold {
            background: linear-gradient(135deg, #f59e0b 0%, #d97706 100%);
            color: #000;
            box-shadow: 0 4px 16px var(--accent-gold-glow);
        }
        .btn-gold:hover {
            transform: translateY(-2px);
            filter: brightness(1.08);
        }
        .btn-success {
            background: linear-gradient(135deg, #10b981 0%, #059669 100%);
            color: #fff;
        }
        #order-submit:disabled { background:#414755; color:#d3d6dc; box-shadow:none; cursor:not-allowed; transform:none; }
        #order-hint { flex:1 1 240px; line-height:1.5; }
        #receipt { scroll-margin-top:90px; }
        .btn-whatsapp {
            background: #25d366;
            color: #fff;
            font-weight: 800;
        }
        .btn-whatsapp:hover {
            filter: brightness(1.08);
            transform: translateY(-2px);
        }
        .btn-danger {
            background: rgba(239, 68, 68, 0.15);
            color: #f87171;
            border: 1px solid rgba(239, 68, 68, 0.3);
        }
        .btn-danger:hover {
            background: #ef4444;
            color: #fff;
        }
        .btn-sm {
            padding: 6px 12px;
            font-size: 12px;
        }
        .btn-lg {
            padding: 14px 28px;
            font-size: 15px;
        }

        /* Container */
        .main-wrapper {
            max-width: 1100px;
            margin: 30px auto;
            padding: 0 20px;
            width: 100%;
            flex: 1;
        }

        /* Alerts */
        .alert {
            padding: 14px 20px;
            border-radius: var(--radius-sm);
            margin-bottom: 24px;
            font-size: 14px;
            font-weight: 600;
            display: flex;
            align-items: center;
            gap: 12px;
        }
        .alert-success {
            background: rgba(16, 185, 129, 0.15);
            border: 1px solid rgba(16, 185, 129, 0.4);
            color: #34d399;
        }
        .alert-error {
            background: rgba(239, 68, 68, 0.15);
            border: 1px solid rgba(239, 68, 68, 0.4);
            color: #f87171;
        }

        /* Cards */
        .card {
            background: var(--card);
            border: 1px solid var(--border);
            border-radius: var(--radius);
            padding: 28px;
            margin-bottom: 28px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.25);
            position: relative;
        }
        .card-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 20px;
            padding-bottom: 14px;
            border-bottom: 1px solid var(--border);
            flex-wrap: wrap;
            gap: 12px;
        }
        .card-title {
            font-size: 18px;
            font-weight: 800;
            display: flex;
            align-items: center;
            gap: 10px;
            color: #fff;
        }

        /* Device Bar (Top when logged in) */
        .device-bar {
            background: linear-gradient(135deg, rgba(139, 92, 246, 0.15) 0%, rgba(24, 19, 46, 0.9) 100%);
            border: 1px solid var(--border-highlight);
            border-radius: var(--radius);
            padding: 24px;
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
            gap: 20px;
            align-items: center;
            margin-bottom: 30px;
        }
        .device-bar-item {
            display: flex;
            flex-direction: column;
            gap: 6px;
        }
        .bar-label {
            font-size: 11px;
            text-transform: uppercase;
            font-weight: 700;
            color: var(--text-secondary);
            letter-spacing: 0.8px;
        }
        .bar-val {
            font-family: 'JetBrains Mono', monospace;
            font-size: 18px;
            font-weight: 700;
            color: #fff;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        /* Badges */
        .status-badge {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 4px 10px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 700;
            text-transform: uppercase;
        }
        .badge-active { background: rgba(16, 185, 129, 0.2); color: #34d399; border: 1px solid rgba(16, 185, 129, 0.4); }
        .badge-lifetime { background: rgba(245, 158, 11, 0.2); color: #fbbf24; border: 1px solid rgba(245, 158, 11, 0.4); }
        .badge-trial { background: rgba(139, 92, 246, 0.2); color: #c084fc; border: 1px solid rgba(139, 92, 246, 0.4); }
        .badge-expired { background: rgba(239, 68, 68, 0.2); color: #f87171; border: 1px solid rgba(239, 68, 68, 0.4); }

        /* Forms */
        .form-group {
            margin-bottom: 18px;
        }
        label {
            display: block;
            margin-bottom: 8px;
            font-size: 13px;
            font-weight: 600;
            color: var(--text-secondary);
        }
        input[type="text"], input[type="password"], input[type="url"], input[type="tel"], input[type="email"], select, textarea {
            width: 100%;
            padding: 12px 16px;
            background: rgba(0, 0, 0, 0.35);
            border: 1px solid var(--border);
            border-radius: var(--radius-sm);
            color: #fff;
            font-size: 14px;
            outline: none;
            transition: all 0.2s;
            font-family: inherit;
        }
        input:focus, select:focus, textarea:focus {
            border-color: var(--primary);
            box-shadow: 0 0 0 3px rgba(139, 92, 246, 0.15);
        }
        .checkbox-label {
            display: flex;
            align-items: center;
            gap: 10px;
            cursor: pointer;
            font-size: 13px;
            color: var(--text);
            margin-top: 10px;
        }
        .checkbox-label input {
            width: 18px;
            height: 18px;
            accent-color: var(--primary);
            cursor: pointer;
        }

        /* Tabs */
        .nav-tabs {
            display: flex;
            gap: 10px;
            border-bottom: 1px solid var(--border);
            margin-bottom: 24px;
            padding-bottom: 12px;
        }
        .tab-btn {
            background: transparent;
            border: 1px solid var(--border);
            color: var(--text-secondary);
            padding: 10px 18px;
            border-radius: var(--radius-sm);
            font-weight: 700;
            font-size: 13px;
            cursor: pointer;
            transition: all 0.2s;
        }
        .tab-btn:hover {
            color: #fff;
            background: rgba(255, 255, 255, 0.05);
        }
        .tab-btn.active {
            background: var(--primary);
            color: #fff;
            border-color: var(--primary);
            box-shadow: 0 4px 14px var(--primary-glow);
        }

        /* Pricing Selector Cards */
        .plan-cards {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(260px, 1fr));
            gap: 20px;
            margin-bottom: 24px;
        }
        .plan-card {
            background: rgba(0, 0, 0, 0.25);
            border: 2px solid var(--border);
            border-radius: var(--radius);
            padding: 22px;
            cursor: pointer;
            transition: all 0.2s;
            position: relative;
        }
        .plan-card:hover {
            border-color: var(--border-highlight);
            transform: translateY(-2px);
        }
        .plan-card.selected {
            border-color: var(--primary);
            background: rgba(139, 92, 246, 0.08);
            box-shadow: 0 0 20px rgba(139, 92, 246, 0.2);
        }
        .plan-card input[type="radio"] {
            display: none;
        }
        .plan-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 12px;
        }
        .plan-title {
            font-size: 16px;
            font-weight: 800;
            color: #fff;
        }
        .plan-price {
            font-size: 26px;
            font-weight: 800;
            color: var(--primary);
        }
        .plan-badge {
            position: absolute;
            top: -12px;
            right: 18px;
            background: linear-gradient(135deg, #f59e0b, #d97706);
            color: #000;
            font-size: 10px;
            font-weight: 800;
            padding: 3px 10px;
            border-radius: 12px;
            text-transform: uppercase;
            box-shadow: 0 4px 10px rgba(245, 158, 11, 0.4);
        }

        /* Bank & Payment Info Box */
        .payment-box {
            background: rgba(0, 0, 0, 0.3);
            border: 1px solid var(--border);
            border-radius: var(--radius-sm);
            padding: 20px;
            margin-bottom: 20px;
        }
        .copy-pill {
            background: rgba(255, 255, 255, 0.08);
            padding: 4px 10px;
            border-radius: 6px;
            font-size: 11px;
            cursor: pointer;
            color: #cbd5e1;
            margin-left: 8px;
            border: 1px solid var(--border);
        }
        .copy-pill:hover {
            background: var(--primary);
            color: #fff;
        }

        /* Tables */
        .table-responsive {
            overflow-x: auto;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            font-size: 13px;
        }
        th {
            text-align: left;
            padding: 12px 14px;
            background: rgba(255, 255, 255, 0.03);
            color: var(--text-secondary);
            font-weight: 700;
            text-transform: uppercase;
            font-size: 11px;
            border-bottom: 1px solid var(--border);
        }
        td {
            padding: 14px;
            border-bottom: 1px solid var(--border);
            color: #e2e8f0;
        }
        tr:hover td {
            background: rgba(255, 255, 255, 0.02);
        }

        /* Visual Guide */
        .guide-box {
            background: radial-gradient(circle at 10% 50%, rgba(139, 92, 246, 0.15) 0%, rgba(24, 19, 46, 0.7) 100%);
            border: 1px dashed var(--border-highlight);
            border-radius: var(--radius);
            padding: 24px;
            margin-top: 24px;
            display: flex;
            gap: 20px;
            align-items: center;
        }
        .guide-icon {
            font-size: 40px;
        }

        /* Footer */
        .portal-footer {
            border-top: 1px solid var(--border);
            padding: 24px;
            text-align: center;
            font-size: 12px;
            color: var(--text-secondary);
            margin-top: auto;
        }
    
        /* Ambient Living Mesh Orbs */
        .ambient-mesh {
            position: fixed;
            top: 0; left: 0;
            width: 100vw; height: 100vh;
            pointer-events: none;
            z-index: 0;
            overflow: hidden;
        }
        .mesh-orb {
            position: absolute;
            border-radius: 50%;
            filter: blur(100px);
            opacity: 0.35;
            animation: floatMesh 24s infinite ease-in-out alternate;
        }
        .orb-1 {
            width: 600px; height: 600px;
            background: radial-gradient(circle, rgba(139, 92, 246, 0.45) 0%, transparent 70%);
            top: -150px; left: -100px;
            animation-duration: 22s;
        }
        .orb-2 {
            width: 500px; height: 500px;
            background: radial-gradient(circle, rgba(6, 182, 212, 0.35) 0%, transparent 70%);
            top: 40%; right: -120px;
            animation-duration: 18s;
            animation-delay: -6s;
        }
        .orb-3 {
            width: 550px; height: 550px;
            background: radial-gradient(circle, rgba(245, 158, 11, 0.3) 0%, transparent 70%);
            bottom: -150px; left: 20%;
            animation-duration: 26s;
            animation-delay: -12s;
        }
        @keyframes floatMesh {
            0% { transform: translate(0, 0) scale(1) rotate(0deg); }
            50% { transform: translate(60px, 80px) scale(1.08) rotate(180deg); }
            100% { transform: translate(-40px, 40px) scale(0.96) rotate(360deg); }
        }

        /* Glassmorphism Overhaul */
        .card, .plan-card, .device-card {
            background: rgba(18, 14, 34, 0.65) !important;
            backdrop-filter: blur(28px) saturate(190%) !important;
            -webkit-backdrop-filter: blur(28px) saturate(190%) !important;
            border: 1px solid rgba(255, 255, 255, 0.12) !important;
            box-shadow: inset 0 1px 1px 0 rgba(255, 255, 255, 0.15), 0 20px 45px -15px rgba(0, 0, 0, 0.75) !important;
            border-radius: 18px !important;
            transition: transform 0.25s cubic-bezier(0.16, 1, 0.3, 1), box-shadow 0.25s ease, border-color 0.25s ease !important;
            transform-style: preserve-3d;
        }
        .card:hover, .plan-card:hover {
            border-color: rgba(139, 92, 246, 0.45) !important;
            transform: translateY(-4px) !important;
        }
        .portal-header {
            background: rgba(12, 10, 22, 0.8) !important;
            backdrop-filter: blur(24px) saturate(190%) !important;
            -webkit-backdrop-filter: blur(24px) saturate(190%) !important;
            border-bottom: 1px solid rgba(255, 255, 255, 0.1) !important;
        }
        .main-wrapper {
            position: relative;
            z-index: 1;
        }

        /* Responsive Mobile Breakpoints */
        @media (max-width: 860px) {
            .header-content {
                flex-wrap: wrap;
                gap: 12px;
            }
            .grid-2 {
                grid-template-columns: 1fr !important;
            }
            .plan-cards {
                grid-template-columns: 1fr !important;
            }
        }
        @media (max-width: 600px) {
            .main-wrapper {
                padding: 0 14px !important;
                margin: 18px auto !important;
            }
            .card {
                padding: 18px !important;
            }
            .device-header {
                flex-direction: column;
                align-items: flex-start !important;
                gap: 12px;
            }
            .header-nav {
                width: 100%;
                justify-content: space-between;
                flex-wrap: wrap;
                gap: 8px;
            }
            .header-nav .btn {
                flex: 1;
                font-size: 11px;
                padding: 8px 10px;
                white-space: nowrap;
            }
            /* Responsive table cards on mobile */
            table, tbody, tr, td {
                display: block;
                width: 100%;
            }
            thead { display: none; }
            tr {
                background: rgba(255, 255, 255, 0.03);
                border: 1px solid rgba(255, 255, 255, 0.08);
                border-radius: 14px;
                padding: 14px;
                margin-bottom: 12px;
            }
            td {
                display: flex;
                justify-content: space-between;
                align-items: center;
                padding: 8px 0;
                border: none;
                border-bottom: 1px solid rgba(255, 255, 255, 0.04);
            }
            td:last-child { border-bottom: none; }
            td::before {
                content: attr(data-label);
                font-weight: 700;
                font-size: 11px;
                color: var(--text-secondary);
                text-transform: uppercase;
            }
        }
    </style>
</head>
<body>

    <!-- Ambient Living Mesh Orbs -->
    <div class="ambient-mesh">
        <div class="mesh-orb orb-1"></div>
        <div class="mesh-orb orb-2"></div>
        <div class="mesh-orb orb-3"></div>
    </div>

    <!-- Header Navigation -->
    <header class="portal-header">
        <div class="header-content">
            <a href="/<?= $en ? '' : '?lang=fr' ?>" class="brand">
                <img src="assets/img/icon.png" alt="Logo">
                <div class="brand-text">
                    <h1>DREAMANIA <span style="color:var(--primary);">PLAYER</span></h1>
                    <span><?= $t("ESPACE CLIENT &amp; PLAYLISTS", "MY DEVICE &amp; PLAYLISTS") ?></span>
                </div>
            </a>

            <div class="header-nav">
            <a href="?lang=<?= $en ? 'fr' : 'en' ?><?= $receipt ? '&amp;receipt=' . (int)$receipt['id'] : '' ?>" class="btn btn-secondary btn-sm"><?= $en ? 'Français' : 'English' ?></a>
                <a href="landing.php" class="btn btn-secondary btn-sm">🏠 <?= $t("Accueil", "Home") ?></a>
                <a href="index.php?panel=1" class="btn btn-secondary btn-sm">💼 <?= $t("Espace Revendeur", "Reseller portal") ?></a>
                <a href="index.php?admin=1" class="btn btn-secondary btn-sm">⚙️ Admin</a>
                <?php if ($isClientLogged): ?>
                    <a href="device.php?action=logout" class="btn btn-danger btn-sm"><?= $t("Déconnexion", "Sign out") ?></a>
                <?php endif; ?>
            </div>
        </div>
    </header>

    <div class="main-wrapper">

        <?php if (!empty($msg)): ?>
            <div class="alert <?= $msgType === 'success' ? 'alert-success' : 'alert-error' ?>">
                <span><?= $msgType === 'success' ? '✅' : '⚠️' ?></span>
                <div><?= htmlspecialchars($msg) ?></div>
            </div>
        <?php endif; ?>

        <?php if ($receipt):
            $contact = preg_replace('/\D/', '', $whatsapp);
            $message = sprintf($t('Bonjour Dreamania Player, pouvez-vous vérifier ma commande #%d ? Merci.', 'Hello Dreamania Player, could you check my order #%d? Thank you.'), (int)$receipt['id']);
        ?>
            <section class="card" id="receipt" aria-labelledby="receipt-title">
                <h2 id="receipt-title"><?= sprintf($t("Commande #%d enregistrée", "Order #%d saved"), (int)$receipt['id']) ?></h2>
                <p style="margin:14px 0"><?= $receipt['plan'] === 'sub_lifetime' ? $t('À vie', 'Lifetime') : $t('1 an', '1 year') ?> ·
                    <?= htmlspecialchars((string)$receipt['amount_dh']) ?> DH ·
                    <?= $receipt['payment_method'] === 'paypal' ? 'PayPal' : $t('Virement bancaire', 'Bank transfer') ?></p>
                <p><?= $t("Votre paiement reste à vérifier. La demande est déjà transmise, sans autre démarche obligatoire.", "Your order has been submitted. Payment verification is pending. No further action is required.") ?></p>
                <?php if (preg_match('/^[1-9][0-9]{7,14}$/D', $contact)): ?>
                    <a class="btn btn-whatsapp" style="margin-top:18px" target="_blank" rel="noopener noreferrer"
                       href="https://wa.me/<?= $contact ?>?text=<?= rawurlencode($message) ?>"><?= $t("Envoyer un message WhatsApp pour cette commande ↗", "Message us about this order on WhatsApp ↗") ?></a>
                <?php endif; ?>
            </section>
        <?php endif; ?>
        <?php if (!$isClientLogged): ?>
            <!-- LOGIN VIEW (Inspired by iboplayer.com) -->
            <div style="max-width: 540px; margin: 40px auto 20px;">
                <div class="card">
                    <div style="text-align: center; margin-bottom: 24px;">
                        <span style="font-size: 42px;">📺</span>
                        <h2 style="font-size: 22px; font-weight: 800; margin-top: 8px;"><?= $t("Gérer votre Téléviseur &amp; Playlists", "Manage your TV &amp; playlists") ?></h2>
                        <p style="color: var(--text-secondary); font-size: 13px; margin-top: 6px;">
                            <?= $t("Connectez votre appareil pour téléverser vos listes de chaînes ou activer votre licence.", "Sign in with your device details to upload playlists or activate your license.") ?>
                        </p>
                    </div>

                    <form method="post" action="device.php">
                        <input type="hidden" name="action" value="login">
                        <input type="hidden" name="csrf" value="<?= htmlspecialchars($csrf) ?>">

                        <div class="form-group">
                            <label for="mac_address"><?= $t("ADRESSE MAC DE L'APPAREIL", "DEVICE MAC ADDRESS") ?></label>
                            <input type="text" id="mac_address" name="mac_address" required 
                                   placeholder="00:1A:79:XX:XX:XX" autocomplete="off"
                                   style="font-family: 'JetBrains Mono', monospace; font-size: 16px; letter-spacing: 1px;">
                            <small style="color: var(--text-secondary); font-size: 11px; margin-top: 4px; display: block;">
                                <?= $t("Format: 12 caractères hexadécimaux séparés par des deux-points.", "Enter 12 hexadecimal characters separated by colons.") ?>
                            </small>
                        </div>

                        <div class="form-group">
                            <label for="device_key"><?= $t("CLÉ D'APPAREIL (DEVICE KEY)", "DEVICE KEY") ?></label>
                            <input type="text" id="device_key" name="device_key" required maxlength="6"
                                   placeholder="Ex: 584920" autocomplete="off"
                                   style="font-family: 'JetBrains Mono', monospace; font-size: 16px; letter-spacing: 2px;">
                            <small style="color: var(--text-secondary); font-size: 11px; margin-top: 4px; display: block;">
                                <?= $t("Code à 6 chiffres affiché à l'écran de l'application sur votre TV.", "The six-digit code shown in the app on your TV.") ?>
                            </small>
                        </div>

                        <button type="submit" class="btn btn-primary btn-lg" style="width: 100%; margin-top: 10px;">
                            🔓 <?= $t("Accéder à mon Appareil", "Access my device") ?>
                        </button>
                    </form>
                </div>

                <!-- How to Find Credentials Guide -->
                <div class="guide-box">
                    <div class="guide-icon">💡</div>
                    <div style="font-size: 13px; line-height: 1.6;">
                        <strong style="color: #fff; font-size: 14px; display: block; margin-bottom: 4px;"><?= $t("Comment trouver vos identifiants ?", "Where can I find my device details?") ?></strong>
                        <?= $t("1. Lancez", "1. Open") ?> <strong>Dreamania Player</strong> <?= $t("sur votre Smart TV, Box Android ou Fire TV.", "on your Smart TV, Android box or Fire TV.") ?><br>
                        <?= $t("2. Votre", "2. Your") ?> <strong><?= $t("Adresse MAC", "MAC address") ?></strong> <?= $t("et votre", "and") ?> <strong><?= $t("Clé (Device Key)", "device key") ?></strong> <?= $t("sont affichées en grand sur l'écran d'accueil et dans les Paramètres.", "are on the home screen and in Settings.") ?><br>
                        <?= $t("3. Saisissez-les ci-dessus pour envoyer vos listes ou activer votre licence.", "3. Enter them above to upload playlists or activate your license.") ?>
                    </div>
                </div>

                <!-- Downloader App Quick Install Box -->
                <div style="background: rgba(245, 158, 11, 0.12); border: 1px solid rgba(245, 158, 11, 0.4); border-radius: var(--radius); padding: 14px 18px; margin-top: 18px; display: flex; align-items: center; gap: 14px;">
                    <span style="font-size: 26px;">🔥</span>
                    <div style="font-size: 13px; line-height: 1.5;">
                        <span style="font-size: 11px; text-transform: uppercase; font-weight: 800; color: #fbbf24; letter-spacing: 0.5px;"><?= $t("Installation sur Smart TV &amp; Fire TV", "Install on Smart TV &amp; Fire TV") ?></span>
                        <div style="color: #fff; margin-top: 2px;">
                            Téléchargez l'application via <strong>Downloader</strong> avec le code : <strong style="font-family: 'JetBrains Mono', monospace; font-size: 18px; color: #fbbf24; letter-spacing: 1.5px;">7454701</strong>
                        </div>
                    </div>
                </div>

                <!-- Quick Pricing Highlights -->
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 16px; margin-top: 24px;">
                    <div style="background: rgba(139, 92, 246, 0.08); border: 1px solid var(--border-highlight); border-radius: var(--radius); padding: 16px; text-align: center;">
                        <span style="font-size: 12px; font-weight: 700; color: var(--primary); text-transform: uppercase;"><?= $t("Abonnement 1 An", "One-year subscription") ?></span>
                        <div style="font-size: 24px; font-weight: 800; color: #fff; margin: 4px 0;"><?= $pricing['client_1y_intl'] ?> <span style="font-size: 14px; color: var(--primary);">(<?= htmlspecialchars($price1Y) ?> DH)</span></div>
                        <span style="font-size: 11px; color: var(--text-secondary);"><?= $t("Renouvellement 12 mois", "12-month renewal") ?></span>
                    </div>
                    <div style="background: rgba(245, 158, 11, 0.08); border: 1px solid rgba(245, 158, 11, 0.4); border-radius: var(--radius); padding: 16px; text-align: center;">
                        <span style="font-size: 12px; font-weight: 700; color: var(--accent-gold); text-transform: uppercase;"><?= $t("Licence À Vie", "Lifetime license") ?></span>
                        <div style="font-size: 24px; font-weight: 800; color: #fff; margin: 4px 0;"><?= $pricing['client_life_intl'] ?> <span style="font-size: 14px; color: var(--accent-gold);">(<?= htmlspecialchars($priceLife) ?> DH)</span></div>
                        <span style="font-size: 11px; color: var(--text-secondary);"><?= $t("Paiement unique Lifetime", "One-time payment") ?></span>
                    </div>
                </div>
            </div>

        <?php else: ?>
            <!-- AUTHENTICATED DASHBOARD -->

            <!-- Top Device Bar -->
            <?php
                $isPaid = (bool)$clientDevice['is_paid'];
                $isTrial = (bool)$clientDevice['is_trial'];
                $expiry = $clientDevice['expire_date'] ?? '';
                $isLifetime = ($expiry >= '2090-01-01');
                $access = DB::isDeviceExpiredOrDisabled($clientDevice);
            ?>
            <div class="device-bar">
                <div class="device-bar-item">
                    <span class="bar-label"><?= $t("Adresse MAC", "MAC address") ?></span>
                    <span class="bar-val">
                        <?= htmlspecialchars($clientDevice['mac_address']) ?>
                        <span class="copy-pill" onclick="copyText('<?= htmlspecialchars($clientDevice['mac_address']) ?>')"><?= $t("Copier", "Copy") ?></span>
                    </span>
                </div>
                <div class="device-bar-item">
                    <span class="bar-label"><?= $t("Clé d'Appareil", "Device key") ?></span>
                    <span class="bar-val"><?= htmlspecialchars($clientDevice['device_key']) ?></span>
                </div>
                <div class="device-bar-item">
                    <span class="bar-label"><?= $t("Statut Licence", "License status") ?></span>
                    <div>
                        <?php if ($access['restricted']): ?>
                            <span class="status-badge badge-expired"><?= htmlspecialchars($en ? match ($access['status']) {
                            'deleted' => 'Account deleted. Contact your administrator or reseller.',
                            'blocked' => 'Device suspended. Contact your reseller.',
                            default => 'Your license has expired. Renew it to restore access.',
                        } : $access['reason']) ?></span>
                        <?php elseif ($isLifetime): ?>
                            <span class="status-badge badge-lifetime">⭐ <?= $t("Lifetime VIP (Illimité)", "Lifetime VIP") ?></span>
                        <?php elseif ($isPaid): ?>
                            <span class="status-badge badge-active">✅ <?= $t("Actif (1 An)", "Active (1 year)") ?></span>
                        <?php elseif ($isTrial): ?>
                            <span class="status-badge badge-trial">⏳ <?= $t("Essai Gratuit", "Free trial") ?></span>
                        <?php else: ?>
                            <span class="status-badge badge-trial"><?= $t("En cours", "In progress") ?></span>
                        <?php endif; ?>
                    </div>
                </div>
                <div class="device-bar-item">
                    <span class="bar-label"><?= $t("Date d'Expiration", "Expiry date") ?></span>
                    <span class="bar-val" style="font-size: 15px;">
                        <?= $isLifetime ? $t('Accès Permanent', 'Permanent access') : htmlspecialchars($expiry) ?>
                    </span>
                </div>
                <div class="device-bar-item" style="text-align: right;">
                    <a href="#activation-section" class="btn btn-gold btn-sm">
                        ⚡ <?= $t("Activer / Prolonger", "Activate / Renew") ?>
                    </a>
                </div>
            </div>

            <!-- SECTION 1: Active Playlists -->
            <div class="card">
                <div class="card-header">
                    <div class="card-title">
                        <span>📋</span>
                        <span><?= $t("Mes Playlists Connectées", "My playlists") ?> (<?= count($clientPlaylists) ?>)</span>
                    </div>
                    <a href="#add-playlist-box" class="btn btn-primary btn-sm">
                        ➕ <?= $t("Ajouter une Playlist", "Add a playlist") ?>
                    </a>
                </div>

                <?php if (empty($clientPlaylists)): ?>
                    <div style="text-align: center; padding: 40px 20px; color: var(--text-secondary);">
                        <span style="font-size: 40px; display: block; margin-bottom: 10px;">📡</span>
                        <h3 style="color: #fff; font-size: 16px; margin-bottom: 6px;"><?= $t("Aucune playlist configurée pour cet appareil", "No playlists on this device") ?></h3>
                        <p style="font-size: 13px; max-width: 480px; margin: 0 auto;">
                            <?= $t("Ajoutez votre lien M3U ou vos identifiants Xtream Codes ci-dessous pour profiter de vos chaînes immédiatement sur votre TV.", "Enter your M3U link or Xtream Codes credentials below to watch your channels on TV.") ?>
                        </p>
                    </div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table>
                            <thead>
                                <tr>
                                    <th><?= $t("Nom de la Playlist", "Playlist name") ?></th>
                                    <th>Type</th>
                                    <th><?= $t("Code Parental (PIN)", "Parental PIN") ?></th>
                                    <th><?= $t("Date d'Ajout", "Date added") ?></th>
                                    <th style="text-align: right;">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($clientPlaylists as $pl): ?>
                                    <tr>
                                        <td>
                                            <strong style="color: #fff;"><?= htmlspecialchars($pl['name']) ?></strong>
                                            <?php if ($pl['type'] === 'ibo'): ?>
                                                <div style="font-size: 11px; color: var(--text-secondary); font-family: monospace;">
                                                    User: <?= htmlspecialchars($pl['username'] ?? '') ?>
                                                </div>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <span style="padding: 2px 8px; border-radius: 4px; font-size: 11px; font-weight: 700; text-transform: uppercase; background: rgba(255,255,255,0.06);">
                                                <?= $pl['type'] === 'ibo' ? 'Xtream Codes' : $t('Lien M3U', 'M3U link') ?>
                                            </span>
                                        </td>
                                        <td>
                                            <?php if (!empty($pl['is_protected']) && $pl['is_protected'] === '1'): ?>
                                                <span style="color: #f59e0b; font-weight: 700; font-size: 12px;">🔒 <?= $t("Protégé (PIN)", "PIN protected") ?></span>
                                            <?php else: ?>
                                                <span style="color: #94a3b8; font-size: 12px;">🔓 Public</span>
                                            <?php endif; ?>
                                        </td>
                                        <td style="color: var(--text-secondary); font-size: 12px;">
                                            <?= htmlspecialchars(substr($pl['created_at'] ?? '', 0, 10)) ?>
                                        </td>
                                        <td style="text-align: right; white-space: nowrap;">
                                            <!-- Toggle Protection Form -->
                                            <form method="post" action="device.php" style="display: inline-block;">
                                                <input type="hidden" name="action" value="toggle_protection">
                                                <input type="hidden" name="playlist_id" value="<?= (int)$pl['id'] ?>">
                                                <input type="hidden" name="csrf" value="<?= htmlspecialchars($csrf) ?>">
                                                <button type="submit" class="btn btn-secondary btn-sm" title="<?= $t("Activer / Désactiver le verrouillage parental", "Toggle parental lock") ?>">
                                                    <?= (!empty($pl['is_protected']) && $pl['is_protected'] === '1') ? $t('🔓 Déverrouiller', '🔓 Unlock') : $t('🔒 Verrouiller', '🔒 Lock') ?>
                                                </button>
                                            </form>

                                            <!-- Delete Form -->
                                            <form method="post" action="device.php" style="display: inline-block; margin-left: 6px;" 
                                                  onsubmit="return confirm('<?= $t("Êtes-vous sûr de vouloir supprimer cette playlist ?", "Delete this playlist?") ?>');">
                                                <input type="hidden" name="action" value="delete_playlist">
                                                <input type="hidden" name="playlist_id" value="<?= (int)$pl['id'] ?>">
                                                <input type="hidden" name="csrf" value="<?= htmlspecialchars($csrf) ?>">
                                                <button type="submit" class="btn btn-danger btn-sm">
                                                    🗑️ <?= $t("Supprimer", "Delete") ?>
                                                </button>
                                            </form>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>

            <!-- SECTION 2: Add Playlist Form (Tabs: M3U vs Xtream Codes) -->
            <div class="card" id="add-playlist-box">
                <div class="card-header">
                    <div class="card-title">
                        <span>➕</span>
                        <span><?= $t("Ajouter une Nouvelle Playlist sur ma TV", "Add a new playlist to my TV") ?></span>
                    </div>
                </div>

                <div class="nav-tabs">
                    <button class="tab-btn active" onclick="switchPlaylistTab('tab-m3u')">
                        🔗 <?= $t("Lien M3U / M3U8", "M3U / M3U8 link") ?>
                    </button>
                    <button class="tab-btn" onclick="switchPlaylistTab('tab-xtream')">
                        ⚡ Xtream Codes API
                    </button>
                </div>

                <!-- Tab 1: M3U Playlist Form -->
                <div id="tab-m3u" class="tab-pane">
                    <form method="post" action="device.php" enctype="multipart/form-data">
                        <input type="hidden" name="action" value="add_m3u">
                        <input type="hidden" name="csrf" value="<?= htmlspecialchars($csrf) ?>">

                        <div class="form-group">
                            <label for="m3u_name"><?= $t("NOM DE LA PLAYLIST", "PLAYLIST NAME") ?></label>
                            <input type="text" id="m3u_name" name="name" required placeholder="<?= $t("Ex: Mon Abonnement IPTV", "My IPTV subscription") ?>" value="Mon IPTV">
                        </div>

                        <div class="form-group">
                            <label for="m3u_url"><?= $t("OPTION A : LIEN URL DE LA PLAYLIST (M3U / M3U8)", "OPTION A · PLAYLIST URL (M3U / M3U8)") ?></label>
                            <input type="url" id="m3u_url" name="url" placeholder="http://serveur.com:8080/get.php?username=...&amp;password=...&amp;type=m3u_plus">
                            <small style="color: var(--text-secondary); font-size: 11px; margin-top: 4px; display: block;">
                                <?= $t("Collez ici le lien M3U fourni par votre fournisseur IPTV.", "Paste the M3U link from your provider.") ?>
                            </small>
                        </div>

                        <div style="display:flex; align-items:center; gap:12px; margin: 16px 0;">
                            <div style="flex:1; height:1px; background:var(--border);"></div>
                            <span style="color:var(--text-secondary); font-size:12px; font-weight:700;"><?= $t("OU TÉLÉVERSEZ UN FICHIER DE PLAYLIST", "OR UPLOAD A PLAYLIST FILE") ?></span>
                            <div style="flex:1; height:1px; background:var(--border);"></div>
                        </div>

                        <div class="form-group" style="background: rgba(255, 255, 255, 0.03); border: 2px dashed rgba(139, 92, 246, 0.35); border-radius: var(--radius-sm); padding: 18px; text-align: center;">
                            <label for="m3u_file" style="display:block; margin-bottom: 8px; font-weight: 700; color: #fff; cursor: pointer;">
                                📁 <?= $t("OPTION B : UPLOADER UN FICHIER LOCAL", "OPTION B · UPLOAD A LOCAL FILE") ?> (.m3u, .m3u8)
                            </label>
                            <input type="file" id="m3u_file" name="m3u_file" accept=".m3u,.m3u8,.txt" style="display:inline-block; width:auto; font-size: 13px;">
                            <small style="color: var(--text-secondary); font-size: 11px; margin-top: 6px; display: block;">
                                <?= $t("Sélectionnez directement le fichier M3U téléchargé sur votre smartphone ou votre ordinateur.", "Select the M3U file from your phone or computer.") ?>
                            </small>
                        </div>

                        <label class="checkbox-label">
                            <input type="checkbox" name="is_protected" value="1">
                            <span><?= $t("Protéger cette playlist avec le code parental (PIN par défaut: 0000)", "Protect this playlist with a parental PIN (default 0000)") ?></span>
                        </label>

                        <button type="submit" class="btn btn-primary btn-lg" style="margin-top: 20px;">
                            🚀 <?= $t("Envoyer la Playlist M3U vers ma TV", "Send M3U playlist to my TV") ?>
                        </button>
                    </form>
                </div>

                <!-- Tab 2: Xtream Codes API Form -->
                <div id="tab-xtream" class="tab-pane" style="display: none;">
                    <form method="post" action="device.php">
                        <input type="hidden" name="action" value="add_xtream">
                        <input type="hidden" name="csrf" value="<?= htmlspecialchars($csrf) ?>">

                        <div class="form-group">
                            <label for="xtream_name"><?= $t("NOM DE LA PLAYLIST", "PLAYLIST NAME") ?></label>
                            <input type="text" id="xtream_name" name="name" required placeholder="<?= $t("Ex: Serveur VIP", "VIP server") ?>" value="Serveur VIP">
                        </div>

                        <div class="form-group">
                            <label for="xtream_server"><?= $t("URL DU SERVEUR / DNS XTREAM", "XTREAM SERVER URL / DNS") ?></label>
                            <input type="url" id="xtream_server" name="server_url" required placeholder="http://monserveur.net:8080">
                        </div>

                        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 16px;">
                            <div class="form-group">
                                <label for="xtream_user"><?= $t("NOM D'UTILISATEUR (USERNAME)", "USERNAME") ?></label>
                                <input type="text" id="xtream_user" name="username" required placeholder="<?= $t("Nom d'utilisateur", "Username") ?>">
                            </div>
                            <div class="form-group">
                                <label for="xtream_pass"><?= $t("MOT DE PASSE (PASSWORD)", "PASSWORD") ?></label>
                                <input type="password" id="xtream_pass" name="password" required placeholder="<?= $t("Mot de passe", "Password") ?>">
                            </div>
                        </div>

                        <label class="checkbox-label">
                            <input type="checkbox" name="is_protected" value="1">
                            <span><?= $t("Protéger cette playlist avec le code parental (PIN par défaut: 0000)", "Protect this playlist with a parental PIN (default 0000)") ?></span>
                        </label>

                        <button type="submit" class="btn btn-primary btn-lg" style="margin-top: 20px;">
                            🚀 <?= $t("Connecter Xtream Codes vers ma TV", "Connect Xtream Codes to my TV") ?>
                        </button>
                    </form>
                </div>
            </div>

            <!-- SECTION 3: Activation & Payment (PayPal & RIB) -->
            <div class="card" id="activation-section">
                <div class="card-header">
                    <div class="card-title">
                        <span>💳</span>
                        <span><?= $t("Activer ou Prolonger mon Abonnement Dreamania Player", "Activate or renew Dreamania Player") ?></span>
                    </div>
                </div>

                <p style="color: var(--text-secondary); font-size: 14px; margin-bottom: 24px;">
                    <?= $t("Activez votre appareil en toute sécurité. Choisissez votre formule et payez simplement par", "Choose a plan and pay by") ?> <strong><?= $t("Virement Bancaire (RIB Maroc)", "Bank transfer (Morocco)") ?></strong> <?= $t("ou par", "or") ?> <strong>PayPal</strong>.
                </p>

                <form method="post" action="device.php" enctype="multipart/form-data" id="order-form">
                    <input type="hidden" name="action" value="order_subscription">
                    <input type="hidden" name="order_token" value="<?= $_SESSION['order_token'] ?>">
                    <input type="hidden" name="csrf" value="<?= htmlspecialchars($csrf) ?>">

                    <!-- Plan Selection -->
                    <label style="font-weight: 700; margin-bottom: 10px; display: block; color: #fff;"><?= $t("1. CHOISISSEZ VOTRE FORMULE :", "1. CHOOSE YOUR PLAN") ?></label>
                    <div class="plan-cards">
                        <label class="plan-card selected" onclick="selectPlan('sub_1y', this)">
                            <input type="radio" name="plan" value="sub_1y" checked>
                            <div class="plan-header">
                                <div class="plan-title"><?= $t("Abonnement 1 An", "One-year subscription") ?></div>
                                <div class="plan-price"><?= $pricing['client_1y_intl'] ?> <span style="font-size: 13px; color: var(--text-secondary);">(<?= htmlspecialchars($price1Y) ?> DH)</span></div>
                            </div>
                            <ul style="list-style: none; font-size: 12px; color: var(--text-secondary); line-height: 1.8;">
                                <li>✔️ <?= $t("Accès complet pendant 12 mois", "Full access for 12 months") ?></li>
                                <li>✔️ <?= $t("Compatible M3U &amp; Xtream Codes", "Supports M3U &amp; Xtream Codes") ?></li>
                                <li>✔️ <?= $t("Mises à jour gratuites incluses", "Free updates included") ?></li>
                            </ul>
                        </label>

                        <label class="plan-card" onclick="selectPlan('sub_lifetime', this)">
                            <span class="plan-badge"><?= $t("RECOMMANDÉ", "RECOMMENDED") ?></span>
                            <input type="radio" name="plan" value="sub_lifetime">
                            <div class="plan-header">
                                <div class="plan-title"><?= $t("Licence Lifetime (À Vie)", "Lifetime license") ?></div>
                                <div class="plan-price" style="color: var(--accent-gold);"><?= $pricing['client_life_intl'] ?> <span style="font-size: 13px; color: var(--text-secondary);">(<?= htmlspecialchars($priceLife) ?> DH)</span></div>
                            </div>
                            <ul style="list-style: none; font-size: 12px; color: var(--text-secondary); line-height: 1.8;">
                                <li>⭐ <strong><?= $t("Paiement unique, plus jamais de frais", "One-time payment") ?></strong></li>
                                <li>✔️ <?= $t("Activation permanente de votre téléviseur", "Permanent TV activation") ?></li>
                                <li>✔️ <?= $t("Support prioritaire VIP", "Priority VIP support") ?></li>
                            </ul>
                        </label>
                    </div>

                    <!-- Payment Method Selection -->
                    <label style="font-weight: 700; margin-bottom: 10px; display: block; color: #fff;"><?= $t("2. MODE DE PAIEMENT :", "2. PAYMENT METHOD") ?></label>
                    <div class="nav-tabs" style="margin-bottom: 18px;">
                        <button type="button" class="tab-btn active" id="btn-pay-rib" onclick="selectPaymentMethod('rib')">
                            🏦 <?= $t("Virement Bancaire (RIB Maroc)", "Bank transfer (Morocco)") ?>
                        </button>
                        <button type="button" class="tab-btn" id="btn-pay-paypal" onclick="selectPaymentMethod('paypal')">
                            🅿️ <?= $t("PayPal / Carte Bancaire", "PayPal / Card") ?>
                        </button>
                    </div>
                    <input type="hidden" name="payment_method" id="payment_method_input" value="rib">

                    <!-- RIB Instructions Box -->
                    <div id="box-rib" class="payment-box">
                        <strong style="color: #fff; font-size: 14px; display: block; margin-bottom: 12px;">
                            <?= $t("Coordonnées Bancaires Officielles (Virement instantané ou standard) :", "Bank details for standard or instant transfers") ?>
                        </strong>
                        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 14px; font-size: 13px;">
                            <div>
                                <span style="color: var(--text-secondary); display: block; font-size: 11px;"><?= $t("BANQUE", "BANK") ?></span>
                                <strong style="color: #fff;"><?= htmlspecialchars($ribBank) ?></strong>
                            </div>
                            <div>
                                <span style="color: var(--text-secondary); display: block; font-size: 11px;"><?= $t("TITULAIRE DU COMPTE", "ACCOUNT HOLDER") ?></span>
                                <strong style="color: #fff;"><?= htmlspecialchars($ribAccount) ?></strong>
                            </div>
                            <div>
                                <span style="color: var(--text-secondary); display: block; font-size: 11px;">CODE SWIFT / BIC</span>
                                <strong style="color: #fff;"><?= htmlspecialchars($ribSwift) ?></strong>
                            </div>
                        </div>

                        <div style="margin-top: 16px; background: rgba(0,0,0,0.4); padding: 12px 16px; border-radius: var(--radius-sm); border: 1px dashed var(--border-highlight);">
                            <span style="color: var(--text-secondary); font-size: 11px; display: block; margin-bottom: 4px;"><?= $t("RIB (24 CHIFFRES)", "BANK ACCOUNT (24 DIGITS)") ?></span>
                            <div style="display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 8px;">
                                <strong style="font-family: 'JetBrains Mono', monospace; font-size: 16px; color: #fbbf24; letter-spacing: 1px;">
                                    <?= htmlspecialchars($ribNumber) ?>
                                </strong>
                                <button type="button" class="btn btn-secondary btn-sm" onclick="copyText('<?= htmlspecialchars(str_replace(' ', '', $ribNumber)) ?>')">
                                    📋 <?= $t("Copier le RIB", "Copy bank details") ?>
                                </button>
                            </div>
                        </div>
                    </div>

                    <!-- PayPal Instructions Box -->
                    <div id="box-paypal" class="payment-box" style="display: none;">
                        <strong style="color: #fff; font-size: 14px; display: block; margin-bottom: 12px;">
                            <?= $t("Paiement Sécurisé PayPal :", "Pay with PayPal") ?>
                        </strong>
                        <p style="color: var(--text-secondary); font-size: 13px; line-height: 1.6; margin-bottom: 14px;">
                            <?= $t("Ouvrez PayPal pour effectuer le paiement et conservez la référence de la transaction.", "Open PayPal to pay and keep your transaction ID.") ?>
                        </p>
                        <div style="display: flex; gap: 12px; align-items: center; flex-wrap: wrap;">
                            <a href="<?= htmlspecialchars($paypalMe) ?>" target="_blank" rel="noopener" class="btn btn-primary btn-sm">
                                🔗 <?= $t("Ouvrir mon lien PayPal.me", "Open PayPal.me") ?>
                            </a>
                            <span style="color: var(--text-secondary); font-size: 12px;"><?= $t("ou envoyer à :", "or send to") ?> <strong style="color: #fff;"><?= htmlspecialchars($paypalEmail) ?></strong></span>
                        </div>
                    </div>

                    <!-- Customer Contact & Proof Fields -->
                    <label style="font-weight: 700; margin: 20px 0 10px; display: block; color: #fff;"><?= $t("3. VOS INFORMATIONS &amp; JUSTIFICATIF :", "3. YOUR DETAILS &amp; RECEIPT") ?></label>
                    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(240px, 1fr)); gap: 16px;">
                        <div class="form-group">
                            <label for="customer_name"><?= $t("VOTRE NOM COMPLET", "FULL NAME") ?></label>
                            <input type="text" id="customer_name" name="customer_name" value="<?= htmlspecialchars(is_string($_POST['customer_name'] ?? null) ? $_POST['customer_name'] : '', ENT_QUOTES) ?>" required placeholder="<?= $t("Nom &amp; Prénom", "First and last name") ?>">
                        </div>
                        <div class="form-group">
                            <label for="customer_phone"><?= $t("NUMÉRO WHATSAPP", "WHATSAPP NUMBER") ?></label>
                            <input type="tel" id="customer_phone" name="customer_phone" value="<?= htmlspecialchars(is_string($_POST['customer_phone'] ?? null) ? $_POST['customer_phone'] : '', ENT_QUOTES) ?>" required placeholder="+212 6XX XX XX XX">
                        </div>
                    </div>

                    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(240px, 1fr)); gap: 16px;">
                        <div class="form-group">
                            <label for="transaction_ref"><?= $t("RÉFÉRENCE DE TRANSACTION (OBLIGATOIRE)", "TRANSACTION ID (REQUIRED)") ?></label>
                            <input type="text" id="transaction_ref" name="transaction_ref" value="<?= htmlspecialchars(is_string($_POST['transaction_ref'] ?? null) ? $_POST['transaction_ref'] : '', ENT_QUOTES) ?>" required minlength="3" maxlength="255" placeholder="<?= $t("Ex: N° Opération CIH ou Transaction PayPal", "Bank reference or PayPal transaction ID") ?>">
                        </div>
                        <div class="form-group">
                            <label for="proof_file"><?= $t("REÇU DE VIREMENT / CAPTURE D'ÉCRAN (FACULTATIF · JPG, PNG, WEBP, PDF · 10 MO MAX.)", "RECEIPT OR SCREENSHOT (OPTIONAL · JPG, PNG, WEBP, PDF · MAX 10 MB)") ?></label>
                            <input type="file" id="proof_file" name="proof_file" accept="image/jpeg,image/png,image/webp,application/pdf">
                        </div>
                    </div>

                    <div style="display: flex; gap: 14px; align-items: center; flex-wrap: wrap; margin-top: 10px;">
                        <button type="submit" id="order-submit" class="btn btn-gold btn-lg"><?= $t("Valider ma commande", "Submit my order") ?></button>
                        <small id="order-hint" aria-live="polite"><?= $t("Le bouton WhatsApp apparaîtra après l’enregistrement de votre commande.", "WhatsApp will be available once the order is saved.") ?></small>
                    </div>
                </form>
            </div>

            <!-- SECTION 4: Order History for this Device -->
            <?php if (!empty($clientOrders)): ?>
                <div class="card">
                    <div class="card-header">
                        <div class="card-title">
                            <span>📜</span>
                            <span><?= $t("Historique de mes Demandes d'Activation", "My activation requests") ?></span>
                        </div>
                    </div>

                    <div class="table-responsive">
                        <table>
                            <thead>
                                <tr>
                                    <th><?= $t("N° Commande", "Order number") ?></th>
                                    <th>Date</th>
                                    <th><?= $t("Formule", "Plan") ?></th>
                                    <th><?= $t("Montant", "Amount") ?></th>
                                    <th><?= $t("Paiement", "Payment") ?></th>
                                    <th><?= $t("Statut", "Status") ?></th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($clientOrders as $ord): ?>
                                    <tr>
                                        <td><strong>#<?= (int)$ord['id'] ?></strong></td>
                                        <td style="color: var(--text-secondary);"><?= htmlspecialchars(substr($ord['created_at'], 0, 16)) ?></td>
                                        <td>
                                            <strong><?= $ord['plan'] === 'sub_lifetime' ? $t('⭐ Lifetime (À Vie)', '⭐ Lifetime') : $t('1 An', '1 year') ?></strong>
                                        </td>
                                        <td style="color: #fbbf24; font-weight: 700;"><?= htmlspecialchars((string)$ord['amount_dh']) ?> DH</td>
                                        <td>
                                            <span style="text-transform: uppercase; font-size: 11px; padding: 2px 6px; background: rgba(255,255,255,0.06); border-radius: 4px;">
                                                <?= htmlspecialchars($ord['payment_method']) ?>
                                            </span>
                                        </td>
                                        <td>
                                            <?php if ($ord['status'] === 'approved'): ?>
                                                <span class="status-badge badge-active">✅ <?= $t("Validé &amp; Activé", "Approved &amp; active") ?></span>
                                            <?php elseif ($ord['status'] === 'rejected'): ?>
                                                <span class="status-badge badge-expired">❌ <?= $t("Rejeté", "Rejected") ?></span>
                                            <?php else: ?>
                                                <span class="status-badge badge-trial">⏳ <?= $t("En cours de validation", "Pending verification") ?></span>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            <?php endif; ?>

        <?php endif; ?>

    </div>

    <!-- Footer -->
    <footer class="portal-footer">
        <div style="max-width: 1200px; margin: 0 auto; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 12px;">
            <div>
                © <?= date('Y') ?> <strong>Dreamania Player</strong>. <?= $t("Tous droits réservés.", "All rights reserved.") ?>
            </div>
            <div>
                <?php require __DIR__ . '/support-guide.php'; ?>
            </div>
        </div>
    </footer>

    <script>
        // Tab Switcher for Playlist Form
        function switchPlaylistTab(tabId) {
            document.querySelectorAll('#add-playlist-box .tab-btn').forEach(btn => btn.classList.remove('active'));
            event.currentTarget.classList.add('active');

            document.getElementById('tab-m3u').style.display = (tabId === 'tab-m3u') ? 'block' : 'none';
            document.getElementById('tab-xtream').style.display = (tabId === 'tab-xtream') ? 'block' : 'none';
        }

        // Plan Selector
        function selectPlan(planValue, element) {
            document.querySelectorAll('.plan-card').forEach(c => c.classList.remove('selected'));
            element.classList.add('selected');
            element.querySelector('input[type="radio"]').checked = true;
        }

        // Payment Method Selector
        function selectPaymentMethod(method) {
            const btnRib = document.getElementById('btn-pay-rib');
            const btnPaypal = document.getElementById('btn-pay-paypal');
            const boxRib = document.getElementById('box-rib');
            const boxPaypal = document.getElementById('box-paypal');
            const inputMethod = document.getElementById('payment_method_input');

            if (method === 'rib') {
                btnRib.classList.add('active');
                btnPaypal.classList.remove('active');
                boxRib.style.display = 'block';
                boxPaypal.style.display = 'none';
                inputMethod.value = 'rib';
            } else {
                btnPaypal.classList.add('active');
                btnRib.classList.remove('active');
                boxRib.style.display = 'none';
                boxPaypal.style.display = 'block';
                inputMethod.value = 'paypal';
            }
        }

        // Copy Text Helper
        function copyText(text) {
            navigator.clipboard.writeText(text).then(() => {
                alert('<?= $t("Copié dans le presse-papier", "Copied to clipboard") ?> : ' + text);
            }).catch(() => {
                prompt('Copiez le texte :', text);
            });
        }

        const checkout = document.getElementById('order-form');
        if (checkout) {
            const {customer_name: fullName, customer_phone: phone, transaction_ref: ref, proof_file: proof} = checkout.elements;
            const submitOrder = document.getElementById('order-submit');
            const hint = document.getElementById('order-hint');
            function validateOrder() {
                const digits = phone.value.trim().replace(/[ ().-]/g, '');
                const file = proof.files[0];
                let issue = '';
                if (!/^\p{L}[\p{L}\p{M}’'.-]*(?: +\p{L}[\p{L}\p{M}’'.-]*)+$/u.test(fullName.value.trim())) issue = '<?= $t("Indiquez votre prénom et votre nom.", "Enter your first and last name.") ?>';
                else if (!/^\+?[0-9]{8,15}$/.test(digits) || !/[1-9]/.test(digits)) issue = '<?= $t("Vérifiez le numéro WhatsApp (8 à 15 chiffres).", "Check your WhatsApp number (8–15 digits).") ?>';
                else if (!/^[\p{L}\p{N} ._\/#:-]+$/u.test(ref.value.trim()) || (ref.value.match(/[\p{L}\p{N}]/gu) || []).length < 3) issue = '<?= $t("Saisissez la référence indiquée sur le reçu (3 lettres ou chiffres minimum).", "Enter the transaction ID from your receipt (at least 3 letters or digits).") ?>';
                else if (file && (file.size > 10485760 || !file.size || (file.type && !['image/jpeg','image/png','image/webp','application/pdf'].includes(file.type)))) issue = '<?= $t("Choisissez un JPG, PNG, WebP ou PDF de 10 Mo maximum.", "Choose a JPG, PNG, WebP or PDF up to 10 MB.") ?>';
                submitOrder.disabled = !!issue;
                hint.textContent = issue || '<?= $t("WhatsApp sera disponible après validation. Aucun message automatique.", "WhatsApp is optional after submission. No message is sent automatically.") ?>';
            }
            checkout.addEventListener('input', validateOrder);
            checkout.addEventListener('change', validateOrder);
            window.addEventListener('pageshow', validateOrder);
            checkout.addEventListener('submit', () => {
                submitOrder.disabled = true;
                hint.textContent = '<?= $t("Enregistrement en cours…", "Saving your order…") ?>';
            });
            validateOrder();
        }

        // Auto-Format MAC address input
        const macInput = document.getElementById('mac_address');
        if (macInput) {
            macInput.addEventListener('input', function(e) {
                let v = e.target.value.replace(/[^a-fA-F0-9]/g, '').toUpperCase();
                if (v.length > 12) v = v.substring(0, 12);
                const parts = [];
                for (let i = 0; i < v.length; i += 2) {
                    parts.push(v.substring(i, i + 2));
                }
                e.target.value = parts.join(':');
            });
        }
    </script>
<script>
// 3D Card Interactive Tilt Micro-Engine
document.addEventListener('DOMContentLoaded', () => {
    const tiltElements = document.querySelectorAll('.card, .plan-card, .device-card');
    tiltElements.forEach(card => {
        card.addEventListener('mousemove', e => {
            const rect = card.getBoundingClientRect();
            const x = e.clientX - rect.left;
            const y = e.clientY - rect.top;
            const centerX = rect.width / 2;
            const centerY = rect.height / 2;
            const rotateX = ((y - centerY) / centerY) * -5;
            const rotateY = ((x - centerX) / centerX) * 5;
            card.style.transform = `perspective(1000px) rotateX(${rotateX.toFixed(2)}deg) rotateY(${rotateY.toFixed(2)}deg) translateY(-4px)`;
        });
        card.addEventListener('mouseleave', () => {
            card.style.transform = 'perspective(1000px) rotateX(0deg) rotateY(0deg) translateY(0)';
        });
    });
});
</script>
</body>
</html>
