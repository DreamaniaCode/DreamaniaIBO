<?php
/**
 * Dreamania Player - Web Administration & Reseller Portal
 * Complete IPTV Middleware with Multi-Engine DB, Reseller System, and Subscription Controls.
 */

declare(strict_types=1);

require_once __DIR__ . '/db.php';

// Initialize DB connection & migrations
try {
    $pdo = DB::getConnection();
} catch (Exception $e) {
    die("Database Connection Error: " . htmlspecialchars($e->getMessage()));
}

// Available Themes Definition
$themes = [
    'purple' => [
        'name'    => 'Dreamania Purple',
        'icon'    => '💜',
        'desc'    => 'Signature violet & electric purple'
    ],
    'dark' => [
        'name'    => 'Onyx Dark',
        'icon'    => '🖤',
        'desc'    => 'Deep dark neutral slate'
    ],
    'cyberpunk' => [
        'name'    => 'Cyber Neon',
        'icon'    => '⚡',
        'desc'    => 'High-contrast cyan & magenta neon'
    ],
    'gold' => [
        'name'    => 'Royal Gold',
        'icon'    => '👑',
        'desc'    => 'Luxurious amber & rich black'
    ]
];

$allowedThemes = array_keys($themes);
$defaultTheme = DB::getSetting('panel_theme', 'purple');
if (!in_array($defaultTheme, $allowedThemes, true)) {
    $defaultTheme = 'purple';
}

$cookieTheme = $_COOKIE['dreamania_theme'] ?? null;
$currentTheme = ($cookieTheme && in_array($cookieTheme, $allowedThemes, true)) ? $cookieTheme : $defaultTheme;

if (isset($_GET['set_theme'])) {
    $selTheme = trim((string)$_GET['set_theme']);
    if (in_array($selTheme, $allowedThemes, true)) {
        setcookie('dreamania_theme', $selTheme, time() + (86400 * 365), '/');
        $redirectUrl = strtok($_SERVER['REQUEST_URI'] ?? 'index.php', '?') ?: 'index.php';
        header("Location: {$redirectUrl}");
        exit;
    }
}

// Start Session
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
$csrf = $_SESSION['csrf_token'];

$msg = '';
$msgType = '';

// Handle Logout
if (isset($_POST['action']) && $_POST['action'] === 'logout') {
    $_SESSION = [];
    session_destroy();
    header("Location: index.php?panel=1");
    exit;
}

// Handle Login (Admin or Reseller)
if (isset($_POST['action']) && $_POST['action'] === 'login') {
    if (!hash_equals($_SESSION['csrf_token'], $_POST['csrf'] ?? '')) {
        $msg = "Invalid session token. Please try again.";
        $msgType = "error";
    } else {
        $loginUser = trim((string)($_POST['login_username'] ?? ''));
        $loginPass = (string)($_POST['access_password'] ?? '');
        $savedMasterPass = DB::getSetting('admin_password', '200600');

        // Check Admin Master Login
        if (empty($loginUser) && $loginPass === $savedMasterPass) {
            $_SESSION['logged_in'] = true;
            $_SESSION['role'] = 'admin';
            $_SESSION['user_name'] = 'Super Administrator';
            $requestedOrder = (int)($_GET['order_id'] ?? 0);
            header('Location: index.php' . ($requestedOrder > 0 ? "?tab=orders&order_id=$requestedOrder" : ''));
            exit;
        } elseif (!empty($loginUser)) {
            // Check Reseller Login
            $reseller = DB::getResellerByUsername($loginUser);
            if ($reseller && $reseller['status'] === 'active' && password_verify($loginPass, $reseller['password'])) {
                $_SESSION['logged_in'] = true;
                $_SESSION['role'] = 'reseller';
                $_SESSION['reseller_id'] = (int)$reseller['id'];
                $_SESSION['user_name'] = $reseller['name'];
                $_SESSION['reseller_credits'] = (int)$reseller['credits'];
                header("Location: index.php");
                exit;
            } elseif ($loginUser === 'admin' && $loginPass === $savedMasterPass) {
                $_SESSION['logged_in'] = true;
                $_SESSION['role'] = 'admin';
                $_SESSION['user_name'] = 'Super Administrator';
                header("Location: index.php");
                exit;
            } else {
                $msg = "Invalid username or password.";
                $msgType = "error";
            }
        } else {
            $msg = "Incorrect portal password.";
            $msgType = "error";
        }
    }
}

$isLogged = !empty($_SESSION['logged_in']);
$role = $_SESSION['role'] ?? 'guest';
$resellerId = ($role === 'reseller') ? (int)($_SESSION['reseller_id'] ?? 0) : null;

if (isset($_GET['activation_feed'])) {
    header('Cache-Control: no-store');
    header('Content-Type: application/json');
    if (!$isLogged || $role !== 'admin') {
        http_response_code(403);
        exit;
    }
    session_write_close();
    echo json_encode(DB::activationFeed());
    exit;
}

// Public Landing Page vs Management Portal
$wantsPanel = isset($_GET['panel']) || isset($_GET['admin']) || (isset($_POST['action']) && in_array($_POST['action'], ['login', 'logout'], true));
if (!$isLogged && !$wantsPanel) {
    require __DIR__ . '/landing.php';
    exit;
}

// Handle Authenticated Actions
if ($isLogged && ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    if (!hash_equals($_SESSION['csrf_token'], $_POST['csrf'] ?? '')) {
        $msg = "Session verification failed.";
        $msgType = "error";
    } else {
        $formType = $_POST['form_type'] ?? '';

        try {
            if ($formType === 'article' && $role === 'admin') {
                require_once __DIR__.'/articles.php';
                saveArticle($_POST);
                header('Location: ?tab=blog&saved=1', true, 303);
                exit;
            }
            // 1. Subscription Quick Activations (Trial 7D, 1 Year, Lifetime, Toggle Block)
            if ($formType === 'activate_sub') {
                $deviceId = (int)($_POST['device_id'] ?? 0);
                $subType = trim((string)($_POST['sub_type'] ?? ''));

                if ($deviceId <= 0 || empty($subType)) {
                    throw new Exception("Invalid device activation parameters.");
                }

                // If reseller, verify ownership
                if ($role === 'reseller') {
                    $dev = DB::getDeviceById($deviceId);
                    if (!$dev || (int)$dev['reseller_id'] !== $resellerId) {
                        throw new Exception("You are not authorized to manage this device.");
                    }
                }

                $res = DB::activateSubscription($deviceId, $subType, $resellerId);
                $msg = $res['message'];
                $msgType = $res['status'] ? 'success' : 'error';
            }

            // 2. Add IBO / Xtream User
            elseif ($formType === 'ibo') {
                $dnsId = (int)($_POST['dns_id'] ?? 0);
                $mac = trim($_POST['mac'] ?? '');
                $username = trim($_POST['username'] ?? '');
                $password = trim($_POST['password'] ?? '');

                if ($dnsId <= 0 || empty($mac) || empty($username) || empty($password)) {
                    throw new Exception("All fields are required for Xtream Codes user.");
                }

                DB::addIboUser($dnsId, $mac, $username, $password, $resellerId);
                $msg = "Xtream Codes user registered successfully for MAC: " . htmlspecialchars(DB::normalizeMac($mac));
                $msgType = "success";
            }

            // 3. Add M3U User (URL or Uploaded File)
            elseif ($formType === 'm3u') {
                $mac = trim($_POST['mac_address'] ?? '');
                $name = trim($_POST['m3u_name'] ?? '');
                $m3uUrl = trim($_POST['m3u'] ?? '');

                if (!empty($_FILES['m3u_file']['name']) && $_FILES['m3u_file']['error'] === UPLOAD_ERR_OK) {
                    $ext = strtolower(pathinfo($_FILES['m3u_file']['name'], PATHINFO_EXTENSION));
                    if (!in_array($ext, ['m3u', 'm3u8', 'txt'])) {
                        throw new Exception("Invalid playlist file format. Only .m3u, .m3u8, .txt are accepted.");
                    }
                    $uploadDir = __DIR__ . '/data/playlists/';
                    if (!is_dir($uploadDir)) @mkdir($uploadDir, 0775, true);
                    $cleanMac = str_replace([':', '-'], '', DB::normalizeMac($mac));
                    $savedName = 'pl_' . $cleanMac . '_' . time() . '_' . random_int(100, 999) . '.' . ($ext === 'txt' ? 'm3u' : $ext);
                    if (move_uploaded_file($_FILES['m3u_file']['tmp_name'], $uploadDir . $savedName)) {
                        $proto = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https://' : 'http://';
                        $host = $_SERVER['HTTP_HOST'] ?? 'dm.lumineasy.com';
                        $m3uUrl = $proto . $host . '/data/playlists/' . $savedName;
                    }
                }

                if (empty($mac) || empty($name) || empty($m3uUrl)) {
                    throw new Exception("Veuillez fournir l'adresse MAC, le nom et une URL ou un fichier M3U.");
                }

                DB::addM3uUser($mac, $name, $m3uUrl, $resellerId);
                $msg = "M3U playlist added successfully for MAC: " . htmlspecialchars(DB::normalizeMac($mac));
                $msgType = "success";
            }

            // 4. Edit Device
            elseif ($formType === 'bulk_devices') {
                $ids = $_POST['device_ids'] ?? [];
                if (!is_array($ids) || !in_array($role, ['admin', 'reseller'], true)) {
                    throw new Exception('Sélection invalide.');
                }
                $changed = DB::bulkDevices($ids, (string)($_POST['operation'] ?? ''), (string)($_POST['expiry'] ?? ''), $resellerId);
                $msg = "$changed compte(s) modifié(s) sur " . count($ids) . " sélectionné(s).";
                $msgType = 'success';
            }
            elseif ($formType === 'edit_device') {
                $dId = (int)($_POST['device_id'] ?? 0);
                $deviceKey = trim($_POST['device_key'] ?? '');
                $expireDate = trim($_POST['expire_date'] ?? '');
                $status = trim($_POST['status'] ?? 'active');
                $parentCode = trim($_POST['parent_control'] ?? '0000');
                $notes = trim($_POST['notes'] ?? '');

                if ($dId <= 0 || empty($deviceKey) || empty($expireDate)) {
                    throw new Exception("Required fields missing for device update.");
                }

                if ($role === 'reseller') {
                    $dev = DB::getDeviceById($dId);
                    if (!$dev || (int)$dev['reseller_id'] !== $resellerId) {
                        throw new Exception("Unauthorized device modification.");
                    }
                }

                DB::updateDevice($dId, [
                    'device_key'     => $deviceKey,
                    'expire_date'    => $expireDate,
                    'status'         => $status,
                    'parent_control' => $parentCode,
                    'notes'          => $notes,
                    'deleted_at'     => ($status === 'deleted') ? date('Y-m-d H:i:s') : null
                ]);

                $msg = "Appareil mis à jour avec succès !";
                $msgType = "success";
            }

            // 5. Soft-Delete Device (moves to Corbeille / Supprimés)
            elseif ($formType === 'delete_device') {
                $dId = (int)($_POST['device_id'] ?? 0);
                if ($dId > 0) {
                    if ($role === 'reseller') {
                        $dev = DB::getDeviceById($dId);
                        if (!$dev || (int)$dev['reseller_id'] !== $resellerId) {
                            throw new Exception("Unauthorized device deletion.");
                        }
                    }
                    DB::deleteDevice($dId, false);
                    $msg = "Compte déplacé dans les comptes supprimés (l'utilisateur ne peut plus se reconnecter).";
                    $msgType = "success";
                }
            }

            // 5b. Restore Soft-Deleted Device
            elseif ($formType === 'restore_device') {
                $dId = (int)($_POST['device_id'] ?? 0);
                if ($dId > 0) {
                    if ($role === 'reseller') {
                        $dev = DB::getDeviceById($dId);
                        if (!$dev || (int)$dev['reseller_id'] !== $resellerId) {
                            throw new Exception("Unauthorized device restoration.");
                        }
                    }
                    DB::restoreDevice($dId);
                    $msg = "Compte restauré avec succès !";
                    $msgType = "success";
                }
            }

            // 5c. Permanently Purge Device
            elseif ($formType === 'purge_device') {
                $dId = (int)($_POST['device_id'] ?? 0);
                if ($dId > 0) {
                    if ($role === 'reseller') {
                        $dev = DB::getDeviceById($dId);
                        if (!$dev || (int)$dev['reseller_id'] !== $resellerId) {
                            throw new Exception("Unauthorized device purge.");
                        }
                    }
                    DB::deleteDevice($dId, true);
                    $msg = "Compte et playlists supprimés définitivement de la base.";
                    $msgType = "success";
                }
            }

            // 5d. Bulk Disable All Expired Devices
            elseif ($formType === 'disable_expired') {
                $countDisabled = DB::syncExpiredDevices($resellerId);
                if ($countDisabled > 0) {
                    $msg = "{$countDisabled} compte(s) expiré(s) désactivé(s) avec succès !";
                } else {
                    $msg = "Tous les comptes expirés sont déjà désactivés et bloqués.";
                }
                $msgType = "success";
            }

            // 6. Delete Playlist
            elseif ($formType === 'delete_playlist') {
                $pId = (int)($_POST['playlist_id'] ?? 0);
                if ($pId > 0) {
                    if ($role === 'reseller') {
                        $plCheck = DB::getPlaylistById($pId);
                        $devCheck = $plCheck ? (!empty($plCheck['device_id']) ? DB::getDeviceById((int)$plCheck['device_id']) : DB::getDeviceByMac((string)$plCheck['mac_address'])) : null;
                        if (!$devCheck || (int)$devCheck['reseller_id'] !== $resellerId) {
                            throw new Exception("Accès refusé pour supprimer cette playlist.");
                        }
                    }
                    DB::deletePlaylist($pId);
                    $msg = "Playlist supprimée avec succès.";
                    $msgType = "success";
                }
            }

            // 6b. Edit Playlist Directly From Panel
            elseif ($formType === 'edit_playlist') {
                $pId = (int)($_POST['playlist_id'] ?? 0);
                if ($pId <= 0) {
                    throw new Exception("ID playlist invalide.");
                }

                $pType = strtolower(trim((string)($_POST['playlist_type'] ?? 'm3u')));
                $pUrl = trim((string)($_POST['playlist_url'] ?? ''));

                // Optional M3U file replacement upload
                if ($pType === 'm3u' && !empty($_FILES['playlist_file']['name']) && $_FILES['playlist_file']['error'] === UPLOAD_ERR_OK) {
                    $ext = strtolower(pathinfo($_FILES['playlist_file']['name'], PATHINFO_EXTENSION));
                    if (!in_array($ext, ['m3u', 'm3u8', 'txt'])) {
                        throw new Exception("Format invalide. Seuls .m3u, .m3u8 et .txt sont acceptés.");
                    }
                    $uploadDir = __DIR__ . '/data/playlists/';
                    if (!is_dir($uploadDir)) @mkdir($uploadDir, 0775, true);
                    $savedName = 'pl_edit_' . $pId . '_' . time() . '_' . random_int(100, 999) . '.' . ($ext === 'txt' ? 'm3u' : $ext);
                    if (move_uploaded_file($_FILES['playlist_file']['tmp_name'], $uploadDir . $savedName)) {
                        $proto = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https://' : 'http://';
                        $host = $_SERVER['HTTP_HOST'] ?? 'dm.lumineasy.com';
                        $pUrl = $proto . $host . '/data/playlists/' . $savedName;
                    }
                }

                $res = DB::editPlaylistFromPanel($pId, [
                    'name'         => $_POST['playlist_name'] ?? '',
                    'type'         => $pType,
                    'dns_id'       => (int)($_POST['playlist_dns_id'] ?? 0),
                    'server_url'   => $_POST['playlist_server_url'] ?? '',
                    'username'     => $_POST['playlist_username'] ?? '',
                    'password'     => $_POST['playlist_password'] ?? '',
                    'url'          => $pUrl,
                    'is_protected' => !empty($_POST['playlist_is_protected']),
                ], $resellerId);

                if (!$res['status']) {
                    throw new Exception($res['message']);
                }
                $msg = $res['message'];
                $msgType = "success";
            }

            // 6c. Quick Add / Switch Playlist Directly For a Device
            elseif ($formType === 'quick_add_playlist') {
                $mac = DB::normalizeMac(trim((string)($_POST['target_mac'] ?? '')));
                $pName = trim((string)($_POST['playlist_name'] ?? 'Ma Playlist'));
                $pType = strtolower(trim((string)($_POST['playlist_type'] ?? 'ibo')));
                $isProtected = !empty($_POST['playlist_is_protected']);

                if (empty($mac)) {
                    throw new Exception("Adresse MAC manquante.");
                }

                if ($role === 'reseller') {
                    $devCheck = DB::getDeviceByMac($mac);
                    if ($devCheck && (int)$devCheck['reseller_id'] !== 0 && (int)$devCheck['reseller_id'] !== $resellerId) {
                        throw new Exception("Accès refusé pour cet appareil.");
                    }
                }

                if ($pType === 'ibo') {
                    $dnsId = (int)($_POST['playlist_dns_id'] ?? 0);
                    $serverUrl = trim((string)($_POST['playlist_server_url'] ?? ''));
                    $u = trim((string)($_POST['playlist_username'] ?? ''));
                    $p = trim((string)($_POST['playlist_password'] ?? ''));

                    if ($dnsId > 0) {
                        $dnsRow = $pdo->prepare("SELECT url FROM dns WHERE id = ?");
                        $dnsRow->execute([$dnsId]);
                        $foundUrl = $dnsRow->fetchColumn();
                        if ($foundUrl) $serverUrl = (string)$foundUrl;
                    }
                    if (empty($serverUrl) || empty($u) || empty($p)) {
                        throw new Exception("Serveur, identifiant et mot de passe Xtream requis.");
                    }
                    if (!str_starts_with(strtolower($serverUrl), 'http://') && !str_starts_with(strtolower($serverUrl), 'https://')) {
                        $serverUrl = 'http://' . $serverUrl;
                    }
                    DB::addXtreamPlaylist($mac, $pName, $serverUrl, $u, $p, $isProtected);
                    if ($resellerId !== null && $resellerId > 0) {
                        $devObj = DB::getDeviceByMac($mac);
                        if ($devObj && (int)$devObj['reseller_id'] === 0) {
                            DB::updateDevice((int)$devObj['id'], ['reseller_id' => $resellerId]);
                        }
                    }
                    $msg = "Playlist Xtream ajoutée pour {$mac} !";
                } else {
                    $pUrl = trim((string)($_POST['playlist_url'] ?? ''));
                    if (!empty($_FILES['playlist_file']['name']) && $_FILES['playlist_file']['error'] === UPLOAD_ERR_OK) {
                        $ext = strtolower(pathinfo($_FILES['playlist_file']['name'], PATHINFO_EXTENSION));
                        if (!in_array($ext, ['m3u', 'm3u8', 'txt'])) {
                            throw new Exception("Format invalide. Seuls .m3u, .m3u8 et .txt sont acceptés.");
                        }
                        $uploadDir = __DIR__ . '/data/playlists/';
                        if (!is_dir($uploadDir)) @mkdir($uploadDir, 0775, true);
                        $cleanMac = str_replace([':', '-'], '', $mac);
                        $savedName = 'pl_' . $cleanMac . '_' . time() . '_' . random_int(100, 999) . '.' . ($ext === 'txt' ? 'm3u' : $ext);
                        if (move_uploaded_file($_FILES['playlist_file']['tmp_name'], $uploadDir . $savedName)) {
                            $proto = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https://' : 'http://';
                            $host = $_SERVER['HTTP_HOST'] ?? 'dm.lumineasy.com';
                            $pUrl = $proto . $host . '/data/playlists/' . $savedName;
                        }
                    }
                    if (empty($pUrl) || strlen($pUrl) < 8) {
                        throw new Exception("URL M3U valide ou fichier .m3u requis.");
                    }
                    if (!str_starts_with(strtolower($pUrl), 'http://') && !str_starts_with(strtolower($pUrl), 'https://')) {
                        $pUrl = 'http://' . $pUrl;
                    }
                    DB::addM3uPlaylist($mac, $pName, $pUrl, $isProtected);
                    if ($resellerId !== null && $resellerId > 0) {
                        $devObj = DB::getDeviceByMac($mac);
                        if ($devObj && (int)$devObj['reseller_id'] === 0) {
                            DB::updateDevice((int)$devObj['id'], ['reseller_id' => $resellerId]);
                        }
                    }
                    $msg = "Playlist M3U ajoutée pour {$mac} !";
                }
                $msgType = "success";
            }

            // 7. Reseller Management (Admin Only)
            elseif ($formType === 'add_reseller' && $role === 'admin') {
                $rUser = trim($_POST['reseller_username'] ?? '');
                $rPass = (string)($_POST['reseller_password'] ?? '');
                $rName = trim($_POST['reseller_name'] ?? '');
                $rCredits = (int)($_POST['reseller_credits'] ?? 0);

                if (empty($rUser) || empty($rPass) || empty($rName)) {
                    throw new Exception("Username, password, and name are required.");
                }

                DB::addReseller($rUser, $rPass, $rName, $rCredits);
                $msg = "Reseller account '{$rUser}' created successfully!";
                $msgType = "success";
            } elseif ($formType === 'edit_reseller' && $role === 'admin') {
                $rId = (int)($_POST['reseller_id'] ?? 0);
                $rName = trim($_POST['reseller_name'] ?? '');
                $rCredits = (int)($_POST['reseller_credits'] ?? 0);
                $rStatus = trim($_POST['reseller_status'] ?? 'active');
                $rPass = !empty($_POST['reseller_password']) ? (string)$_POST['reseller_password'] : null;

                if ($rId > 0) {
                    DB::updateReseller($rId, $rName, $rCredits, $rStatus, $rPass);
                    $msg = "Reseller account updated successfully!";
                    $msgType = "success";
                }
            } elseif ($formType === 'delete_reseller' && $role === 'admin') {
                $rId = (int)($_POST['reseller_id'] ?? 0);
                if ($rId > 0) {
                    DB::deleteReseller($rId);
                    $msg = "Reseller account removed.";
                    $msgType = "success";
                }
            }

            // 8. DNS Management (Admin Only)
            elseif ($formType === 'add_dns' && $role === 'admin') {
                $name = trim($_POST['dns_name'] ?? '');
                $url = trim($_POST['dns_url'] ?? '');
                if (!empty($name) && !empty($url)) {
                    DB::addDns($name, $url);
                    $msg = "DNS Portal added successfully.";
                    $msgType = "success";
                }
            } elseif ($formType === 'bulk_lines' && $role === 'admin') {
                $ids = $_POST['line_ids'] ?? [];
                if (!is_array($ids) || !$ids || count($ids) > 50) {
                    throw new Exception('Sélectionnez de 1 à 50 lignes.');
                }
                foreach ($ids as $id) {
                    if (!is_string($id) || !ctype_digit($id)) throw new Exception('Sélection invalide.');
                }
                $params = array_values($ids);
                $slots = implode(',', array_fill(0, count($ids), '?'));
                $operation = $_POST['line_operation'] ?? '';
                if ($operation === 'delete') {
                    $sql = "DELETE FROM used_lines WHERE id IN ($slots)";
                } elseif ($operation === 'edit' && filter_var($_POST['new_ip'] ?? '', FILTER_VALIDATE_IP)) {
                    $sql = "UPDATE used_lines SET ip_address = ? WHERE id IN ($slots)";
                    array_unshift($params, $_POST['new_ip']);
                } else {
                    throw new Exception('Saisissez une adresse IPv4 ou IPv6 valide.');
                }
                DB::getConnection()->prepare($sql)->execute($params);
                $msg = 'Sélection traitée.';
            } elseif ($formType === 'delete_dns' && $role === 'admin') {
                $dId = (int)($_POST['dns_id'] ?? 0);
                if ($dId > 0) {
                    DB::deleteDns($dId);
                    $msg = "DNS Portal removed.";
                    $msgType = "success";
                }
            }

            // 9. APK Upload (Admin Only)
            elseif ($formType === 'upload_apk_file' && $role === 'admin') {
                if (isset($_FILES['apk_file']) && $_FILES['apk_file']['error'] === UPLOAD_ERR_OK) {
                    $dest = __DIR__ . '/data/app.apk';
                    if (move_uploaded_file($_FILES['apk_file']['tmp_name'], $dest)) {
                        @copy($dest, __DIR__ . '/DreamaniaPlayer.apk');
                        $sizeMb = round(filesize($dest) / (1024 * 1024), 2);

                        // Parse or read version specified by admin or filename
                        $newVer = trim((string)($_POST['apk_version'] ?? ''));
                        if ($newVer === '') {
                            $origName = $_FILES['apk_file']['name'] ?? '';
                            if (preg_match('/(?:v)?(\d+\.\d+(?:\.\d+)?)/i', $origName, $m)) {
                                $newVer = $m[1];
                            }
                        }
                        if ($newVer !== '') {
                            $newVer = ltrim($newVer, 'vV');
                            DB::setSetting('app_version', $newVer);
                            $settings['app_version'] = $newVer;
                        }

                        // Also optionally update the reseller broadcast announcement if requested
                        $autoBroadcast = !empty($_POST['auto_update_broadcast']);
                        if ($autoBroadcast && $newVer !== '') {
                            $formattedVer = 'v' . $newVer . ' PRO';
                            $downCode = $settings['downloader_code'] ?? '7454701';
                            DB::addResellerMessage(
                                'update',
                                "🚀 Mise à jour {$formattedVer}",
                                "Dreamania Player {$formattedVer} est disponible !",
                                "La nouvelle mise à jour {$formattedVer} de Dreamania Player a été déployée avec succès en production. Vos clients peuvent dès à présent la télécharger pour bénéficier des dernières améliorations de stabilité et de performance.",
                                "- Mise à jour {$formattedVer} disponible au téléchargement
- Optimisations globales de fluidité, lecteur vidéo et stabilité
- Prise en charge enrichie des appareils Smart TV et Mobiles",
                                "- Informez vos clients d'installer la mise à jour {$formattedVer} via Downloader (code {$downCode}).
- Pour les nouveaux appareils, veillez à toujours installer cette dernière version.
- Rechargez vos crédits si nécessaire pour activer de nouveaux comptes clients instantanément."
                            );
                            $latestResellerMessage = DB::getLatestResellerMessage();
                        }

                        $verDisplay = $newVer !== '' ? " (v{$newVer} PRO)" : "";
                        $msg = "Fichier APK{$verDisplay} mis à jour et déployé avec succès ! ({$sizeMb} MB)";
                        $msgType = "success";
                    } else {
                        throw new Exception("Could not move uploaded APK to data/app.apk.");
                    }
                }
            }

            // 10. Settings Update (Admin Only)
            elseif ($formType === 'update_settings' && $role === 'admin') {
                $settingsToUpdate = [
                    'admin_password', 'app_name', 'app_version', 'note_title', 'note_content',
                    'trial_days', 'default_expiry', 'price', 'apk_link',
                    'paypal_email', 'paypal_me_link', 'rib_bank_name', 'rib_account_name',
                    'rib_number', 'rib_swift', 'whatsapp_number',
                    'price_client_1y', 'price_client_life',
                    'price_reseller_10', 'price_reseller_20', 'price_reseller_30', 'price_reseller_50', 'price_reseller_100',
                    'downloader_code'
                ];
                foreach ($settingsToUpdate as $sKey) {
                    if (isset($_POST[$sKey])) {
                        DB::setSetting($sKey, trim((string)$_POST[$sKey]));
                    }
                }
                $msg = "System settings & pricing updated successfully!";
                $msgType = "success";
            }

            elseif ($formType === 'test_activation_email' && $role === 'admin') {
                require_once __DIR__ . '/activation-mail.php';
                if (time() - ($_SESSION['last_mail_test'] ?? 0) < 60) {
                    $msg = 'Veuillez patienter une minute entre deux tests.';
                    $msgType = 'error';
                } else {
                    $_SESSION['last_mail_test'] = time();
                    $accepted = ActivationMail::sendTest();
                    $msg = $accepted ? 'Test accepté par Resend. Vérifiez votre messagerie.' : 'Envoi non confirmé. Vérifiez la configuration Resend.';
                    $msgType = $accepted ? 'success' : 'error';
                }
            }

            // 11. Approve Order (Admin Only)
            elseif ($formType === 'approve_order' && $role === 'admin') {
                $orderId = (int)($_POST['order_id'] ?? 0);
                $adminNotes = trim($_POST['admin_notes'] ?? '');
                $res = DB::approveOrder($orderId, $adminNotes ?: null);
                $msg = $res['message'];
                $msgType = $res['status'] ? 'success' : 'error';
            }

            // 12. Reject Order (Admin Only)
            elseif ($formType === 'reject_order' && $role === 'admin') {
                $orderId = (int)($_POST['order_id'] ?? 0);
                $adminNotes = trim($_POST['admin_notes'] ?? '');
                $rejected = DB::rejectOrder($orderId, $adminNotes ?: 'Rejected by admin');
                $msg = $rejected ? "Order #{$orderId} has been rejected." : "Order missing or already processed.";
                $msgType = $rejected ? "success" : "error";
            }

            // 13. Reseller Broadcast Message Management (Admin Only)
            elseif ($formType === 'add_reseller_message' && $role === 'admin') {
                $type = trim((string)($_POST['msg_type'] ?? 'update'));
                $badge = trim((string)($_POST['msg_badge'] ?? ''));
                $title = trim((string)($_POST['msg_title'] ?? ''));
                $content = trim((string)($_POST['msg_content'] ?? ''));
                $changelog = trim((string)($_POST['msg_changelog'] ?? ''));
                $actionNotes = trim((string)($_POST['msg_action_notes'] ?? ''));
                $isActive = isset($_POST['msg_is_active']) ? 1 : 0;

                if (empty($title) || empty($content)) {
                    throw new Exception("Le titre et le contenu principal sont requis.");
                }
                if (empty($badge)) {
                    $badge = match ($type) {
                        'update' => '🚀 Mise à jour v1.3.2 PRO',
                        'action' => "⚠️ Consignes d'action",
                        'alert'  => '🚨 Alerte Importante',
                        default  => '📢 Annonce Revendeurs'
                    };
                }

                DB::addResellerMessage($type, $badge, $title, $content, $changelog ?: null, $actionNotes ?: null, $isActive);
                $msg = "Message diffusé avec succès sur la page d'accueil des revendeurs !";
                $msgType = "success";
            } elseif ($formType === 'edit_reseller_message' && $role === 'admin') {
                $mId = (int)($_POST['message_id'] ?? 0);
                $type = trim((string)($_POST['msg_type'] ?? 'update'));
                $badge = trim((string)($_POST['msg_badge'] ?? ''));
                $title = trim((string)($_POST['msg_title'] ?? ''));
                $content = trim((string)($_POST['msg_content'] ?? ''));
                $changelog = trim((string)($_POST['msg_changelog'] ?? ''));
                $actionNotes = trim((string)($_POST['msg_action_notes'] ?? ''));
                $isActive = isset($_POST['msg_is_active']) ? 1 : 0;

                if ($mId <= 0 || empty($title) || empty($content)) {
                    throw new Exception("Paramètres de message invalides.");
                }

                DB::updateResellerMessage($mId, $type, $badge, $title, $content, $changelog ?: null, $actionNotes ?: null, $isActive);
                $msg = "Message revendeur mis à jour avec succès !";
                $msgType = "success";
            } elseif ($formType === 'toggle_reseller_message' && $role === 'admin') {
                $mId = (int)($_POST['message_id'] ?? 0);
                if ($mId > 0) {
                    DB::toggleResellerMessageStatus($mId);
                    $msg = "Statut de diffusion du message modifié !";
                    $msgType = "success";
                }
            } elseif ($formType === 'delete_reseller_message' && $role === 'admin') {
                $mId = (int)($_POST['message_id'] ?? 0);
                if ($mId > 0) {
                    DB::deleteResellerMessage($mId);
                    $msg = "Message supprimé avec succès.";
                    $msgType = "success";
                }
            }

            // 14. In-App Notifications for Android Application (Admin Only)
            elseif ($formType === 'add_app_notification' && $role === 'admin') {
                $type = trim((string)($_POST['notif_type'] ?? 'info'));
                $title = trim((string)($_POST['notif_title'] ?? ''));
                $message = trim((string)($_POST['notif_message'] ?? ''));
                $targetType = trim((string)($_POST['notif_target_type'] ?? 'all'));
                $targetValue = trim((string)($_POST['notif_target_value'] ?? ''));
                $isActive = isset($_POST['notif_is_active']) ? 1 : 0;

                if (empty($title) || empty($message)) {
                    throw new Exception("Le titre et le message de la notification sont obligatoires.");
                }

                DB::addAppNotification($type, $title, $message, $targetType, $targetValue, $isActive);
                $msg = "Notification enregistrée ! Elle s'affichera sous forme de pop-up dans l'application Android.";
                $msgType = "success";
            } elseif ($formType === 'edit_app_notification' && $role === 'admin') {
                $nId = (int)($_POST['notification_id'] ?? 0);
                $type = trim((string)($_POST['notif_type'] ?? 'info'));
                $title = trim((string)($_POST['notif_title'] ?? ''));
                $message = trim((string)($_POST['notif_message'] ?? ''));
                $targetType = trim((string)($_POST['notif_target_type'] ?? 'all'));
                $targetValue = trim((string)($_POST['notif_target_value'] ?? ''));
                $isActive = isset($_POST['notif_is_active']) ? 1 : 0;

                if ($nId <= 0 || empty($title) || empty($message)) {
                    throw new Exception("Paramètres de notification invalides.");
                }

                DB::updateAppNotification($nId, $type, $title, $message, $targetType, $targetValue, $isActive);
                $msg = "Notification d'application mise à jour avec succès !";
                $msgType = "success";
            } elseif ($formType === 'toggle_app_notification' && $role === 'admin') {
                $nId = (int)($_POST['notification_id'] ?? 0);
                if ($nId > 0) {
                    DB::toggleAppNotification($nId);
                    $msg = "Statut de la notification modifié !";
                    $msgType = "success";
                }
            } elseif ($formType === 'delete_app_notification' && $role === 'admin') {
                $nId = (int)($_POST['notification_id'] ?? 0);
                if ($nId > 0) {
                    DB::deleteAppNotification($nId);
                    $msg = "Notification d'application supprimée.";
                    $msgType = "success";
                }
            }



        } catch (Exception $e) {
            $msg = $e->getMessage();
            $msgType = "error";
        }
    }
}

// Fetch Data for Display
$activeTab = $_GET['tab'] ?? 'playlists';
if ($role === 'reseller' && in_array($activeTab, ['dns', 'settings', 'resellers', 'lines', 'orders', 'messages', 'tracking', 'blog', 'downloads'])) {
    $activeTab = 'playlists';
}

// Pagination & Filter state for Devices/Clients table
$filterStatus = trim((string)($_GET['status'] ?? 'all'));
$filterSearch = trim((string)($_GET['q'] ?? ''));
$filterPlatform = trim((string)($_GET['platform'] ?? ''));
$filterReseller = ($role === 'admin') ? trim((string)($_GET['reseller_filter'] ?? '')) : '';
$sortBy = trim((string)($_GET['sort'] ?? 'id_desc'));
$currentPage = max(1, (int)($_GET['page'] ?? 1));
$perPage = (int)($_GET['per_page'] ?? 15);
if (!in_array($perPage, [10, 15, 25, 50, 100], true)) {
    $perPage = 15;
}

$devices = [];
$showAccounts = $isLogged && $activeTab === 'playlists';
$playlistCount = $showAccounts ? DB::countPlaylists($resellerId) : 0;
$pagedDevices = [
    'items'            => [],
    'total'            => 0,
    'page'             => 1,
    'per_page'         => $perPage,
    'total_pages'      => 1,
    'counts'           => ['all' => 0, 'active' => 0, 'trial' => 0, 'expired' => 0, 'blocked' => 0, 'deleted' => 0, 'need_disable' => 0],
    'playlists_by_mac' => [],
];
if ($showAccounts) {
    $pagedDevices = DB::getDevicesPaginated([
        'reseller_id'     => $resellerId,
        'status_filter'   => $filterStatus,
        'platform'        => $filterPlatform,
        'reseller_filter' => $filterReseller,
        'search'          => $filterSearch,
        'mac_only'        => isset($_GET['mac_only']),
        'sort'            => $sortBy,
        'page'            => $currentPage,
        'per_page'        => $perPage,
    ]);
    $devices = $pagedDevices['items'];
}

$dnsList = $isLogged ? DB::getAllDns() : [];
$resellersList = ($isLogged && $role === 'admin') ? DB::getAllResellers() : [];
if ($isLogged && $role === 'admin' && $activeTab === 'lines') {
    $lineOrders = ['recent' => 'id DESC', 'old' => 'id ASC', 'ip' => 'ip_address ASC, id DESC', 'mac' => 'mac_address ASC, id DESC'];
    $lineSort = (string)($_GET['line_sort'] ?? 'recent');
    $order = $lineOrders[$lineSort] ?? $lineOrders['recent'];
    $pdo = DB::getConnection();
    $lineCount = (int)$pdo->query('SELECT COUNT(*) FROM used_lines')->fetchColumn();
    $linePages = max(1, (int)ceil($lineCount / 50));
    $linePage = max(1, min($linePages, (int)($_GET['line_page'] ?? 1)));
    $offset = ($linePage - 1) * 50;
    $recentLines = $pdo->query("SELECT * FROM used_lines ORDER BY $order LIMIT 50 OFFSET $offset")->fetchAll();
}
require_once __DIR__.'/panel-language.php';
$panelLang = panelLanguage();
$panelT = publicTranslator($panelLang);
$settings = $isLogged ? DB::getAllSettings() : [];
$pricing = DB::getPricing();
$ordersList = ($isLogged && $role === 'admin') ? DB::getAllOrders() : [];
$latestResellerMessage = panelRelease(DB::getLatestResellerMessage(), $settings);
$allResellerMessages = ($isLogged && $role === 'admin') ? DB::getAllResellerMessages() : [];
$allAppNotifications = ($isLogged && $role === 'admin') ? DB::getAllAppNotifications() : [];
$activeAppNotification = DB::getActiveInAppNotification();
$pendingOrdersCount = 0;
if ($role === 'admin') {
    foreach ($ordersList as $o) {
        if ($o['status'] === 'pending') {
            $pendingOrdersCount++;
        }
    }
}

$apkPath = __DIR__ . '/data/app.apk';
if (!file_exists($apkPath) && file_exists(__DIR__ . '/DreamaniaPlayer.apk')) {
    $apkPath = __DIR__ . '/DreamaniaPlayer.apk';
}
$apkFileExists = file_exists($apkPath) && filesize($apkPath) > 100000;
?>
<!DOCTYPE html>
<html lang="<?= $panelLang ?>" dir="<?= $panelLang==='ar'?'rtl':'ltr' ?>" data-theme="<?= htmlspecialchars($currentTheme) ?>">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=5.0">
<title><?= panelText('Dreamania Player - Middleware & Reseller Portal') ?></title>
<link rel="icon" type="image/png" href="assets/img/icon.png">

<!-- Google Fonts: Plus Jakarta Sans & JetBrains Mono -->
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=JetBrains+Mono:wght@500;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="assets/css/themes.css">

<style>
* { box-sizing: border-box; margin: 0; padding: 0; }

html, body {
    overflow-x: hidden;
    width: 100%;
}

body {
    font-family: 'Plus Jakarta Sans', -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
    background-color: var(--bg);
    background-image: var(--bg-mesh);
    background-attachment: fixed;
    background-size: cover;
    color: var(--text);
    min-height: 100vh;
    display: flex;
    flex-direction: column;
    position: relative;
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
    opacity: 0.38;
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
    background: radial-gradient(circle, rgba(6, 182, 212, 0.4) 0%, transparent 70%);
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

/* Navbar */
.navbar {
    background: rgba(12, 10, 22, 0.75);
    backdrop-filter: blur(24px) saturate(190%);
    -webkit-backdrop-filter: blur(24px) saturate(190%);
    border-bottom: 1px solid rgba(255, 255, 255, 0.1);
    box-shadow: 0 4px 30px rgba(0, 0, 0, 0.5);
    padding: 14px 24px;
    display: flex;
    align-items: center;
    justify-content: space-between;
    position: sticky;
    top: 0;
    z-index: 100;
}
.brand {
    display: flex;
    align-items: center;
    gap: 12px;
    text-decoration: none;
    color: inherit;
}
.brand-logo-img {
    width: 42px;
    height: 42px;
    filter: drop-shadow(0 4px 12px var(--primary-glow));
    border-radius: 10px;
}
.brand-name {
    font-size: 19px;
    font-weight: 800;
    letter-spacing: -0.5px;
}
.brand-badge {
    background: var(--badge-bg);
    color: var(--badge-color);
    border: 1px solid var(--badge-border);
    font-size: 10px;
    padding: 3px 8px;
    border-radius: 6px;
    font-weight: 800;
    letter-spacing: 0.5px;
    margin-left: 6px;
}
.nav-actions {
    display: flex;
    align-items: center;
    gap: 10px;
}
.role-badge {
    background: rgba(139, 92, 246, 0.18);
    border: 1px solid rgba(139, 92, 246, 0.45);
    color: #c4b5fd;
    padding: 6px 14px;
    border-radius: 8px;
    font-size: 12px;
    font-weight: 700;
    display: inline-flex;
    align-items: center;
    gap: 6px;
}

/* Mobile Hamburger Toggle */
.menu-toggle {
    display: none;
    flex-direction: column;
    justify-content: center;
    gap: 5px;
    width: 42px;
    height: 42px;
    background: rgba(255, 255, 255, 0.08);
    border: 1px solid rgba(255, 255, 255, 0.15);
    border-radius: 10px;
    cursor: pointer;
    padding: 8px;
}
.menu-toggle span {
    display: block;
    width: 100%;
    height: 2.5px;
    background: #fff;
    border-radius: 2px;
    transition: all 0.25s ease;
}

/* Mobile Off-Canvas / Drawer Menu */
.mobile-nav-drawer {
    display: none;
    position: fixed;
    top: 71px; left: 0; right: 0;
    background: rgba(12, 10, 22, 0.95);
    backdrop-filter: blur(28px) saturate(200%);
    -webkit-backdrop-filter: blur(28px) saturate(200%);
    border-bottom: 1px solid rgba(255, 255, 255, 0.12);
    box-shadow: 0 20px 45px rgba(0, 0, 0, 0.85);
    padding: 20px;
    flex-direction: column;
    gap: 12px;
    z-index: 99;
}
.mobile-nav-drawer.open {
    display: flex;
}
.mobile-nav-drawer .btn {
    width: 100%;
    padding: 12px 16px;
    font-size: 14px;
}

/* Modern 3D & Glass Buttons */
.btn {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
    padding: 10px 18px;
    font-size: 13px;
    font-weight: 700;
    border-radius: 10px;
    border: none;
    cursor: pointer;
    transition: all 0.2s cubic-bezier(0.16, 1, 0.3, 1);
    text-decoration: none;
    color: #fff;
    background: var(--primary-gradient);
    box-shadow: 0 4px 18px var(--primary-glow);
    position: relative;
    overflow: hidden;
}
.btn:hover {
    background: var(--primary-gradient-hover);
    transform: translateY(-2px);
    box-shadow: 0 6px 24px var(--primary-glow);
}
.btn:active {
    transform: translateY(0);
}
.btn-secondary {
    background: rgba(255, 255, 255, 0.07);
    box-shadow: inset 0 1px 1px 0 rgba(255, 255, 255, 0.12);
    color: var(--text);
    border: 1px solid rgba(255, 255, 255, 0.12);
}
.btn-secondary:hover {
    background: rgba(255, 255, 255, 0.14);
    border-color: rgba(255, 255, 255, 0.25);
    transform: translateY(-2px);
    box-shadow: 0 4px 16px rgba(0, 0, 0, 0.3);
}
.btn-success { background: linear-gradient(135deg, #10b981 0%, #059669 100%); box-shadow: 0 4px 14px rgba(16, 185, 129, 0.35); }
.btn-warning { background: linear-gradient(135deg, #f59e0b 0%, #d97706 100%); color: #000; box-shadow: 0 4px 14px rgba(245, 158, 11, 0.35); }
.btn-danger { background: linear-gradient(135deg, #ef4444 0%, #dc2626 100%); box-shadow: 0 4px 14px rgba(239, 68, 68, 0.35); }
.btn-sm { padding: 6px 12px; font-size: 11px; border-radius: 8px; }

/* Layout & Containers */
.main-container {
    width: 100%;
    max-width: 1280px;
    margin: 28px auto;
    padding: 0 20px;
    flex: 1;
    position: relative;
    z-index: 1;
}

/* Glassmorphism Cards & 3D Tilt Elements */
.card, .stat-card {
    background: rgba(18, 14, 34, 0.65);
    backdrop-filter: blur(28px) saturate(190%);
    -webkit-backdrop-filter: blur(28px) saturate(190%);
    border: 1px solid rgba(255, 255, 255, 0.12);
    box-shadow: inset 0 1px 1px 0 rgba(255, 255, 255, 0.15), 0 20px 45px -15px rgba(0, 0, 0, 0.75);
    border-radius: 20px;
    padding: 24px;
    margin-bottom: 24px;
    position: relative;
    overflow: hidden;
    transition: transform 0.25s cubic-bezier(0.16, 1, 0.3, 1), box-shadow 0.25s ease, border-color 0.25s ease;
    transform-style: preserve-3d;
}
.card h2 {
    font-size: 19px;
    font-weight: 800;
    margin-bottom: 20px;
    display: flex;
    align-items: center;
    justify-content: space-between;
    letter-spacing: -0.3px;
}
.card-3d:hover, .stat-card:hover {
    border-color: rgba(139, 92, 246, 0.45);
    box-shadow: inset 0 1px 1px 0 rgba(255, 255, 255, 0.25), 0 25px 50px -12px rgba(139, 92, 246, 0.25);
}

/* Stats Grid */
.stats-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
    gap: 18px;
    margin-bottom: 28px;
}
.stat-card {
    padding: 22px;
    display: flex;
    align-items: center;
    gap: 18px;
    margin-bottom: 0;
}
.stat-icon {
    font-size: 26px;
    width: 56px;
    height: 56px;
    border-radius: 16px;
    background: rgba(255, 255, 255, 0.06);
    border: 1px solid rgba(255, 255, 255, 0.12);
    display: flex;
    align-items: center;
    justify-content: center;
    box-shadow: inset 0 1px 1px rgba(255, 255, 255, 0.2);
}
.stat-label { font-size: 12px; color: var(--muted); text-transform: uppercase; font-weight: 800; letter-spacing: 0.5px; }
.stat-value { font-size: 26px; font-weight: 800; color: var(--text); margin-top: 2px; }

/* Navigation Tabs */
.tabs-nav {
    display: flex;
    gap: 8px;
    border-bottom: 1px solid rgba(255, 255, 255, 0.1);
    margin-bottom: 26px;
    overflow-x: auto;
    padding-bottom: 10px;
    -webkit-overflow-scrolling: touch;
    scrollbar-width: thin;
}
.tabs-nav::-webkit-scrollbar {
    height: 4px;
}
.tabs-nav::-webkit-scrollbar-thumb {
    background: rgba(139, 92, 246, 0.3);
    border-radius: 4px;
}
.tab-link {
    padding: 10px 18px;
    font-size: 13.5px;
    font-weight: 700;
    color: var(--muted);
    text-decoration: none;
    border-radius: 12px;
    transition: all 0.2s cubic-bezier(0.16, 1, 0.3, 1);
    white-space: nowrap;
    border: 1px solid transparent;
}
.tab-link:hover {
    color: #fff;
    background: rgba(255, 255, 255, 0.08);
}
.tab-link.active {
    background: var(--primary-gradient);
    color: #fff;
    box-shadow: 0 4px 18px var(--primary-glow);
    border: 1px solid rgba(255, 255, 255, 0.2);
}

/* Tables & Wrappers */
.table-wrapper {
    overflow-x: auto;
    -webkit-overflow-scrolling: touch;
    border-radius: 12px;
}
table {
    width: 100%;
    border-collapse: collapse;
    font-size: 13px;
}
th {
    text-align: left;
    padding: 14px 16px;
    color: var(--muted);
    font-weight: 800;
    border-bottom: 1px solid rgba(255, 255, 255, 0.1);
    font-size: 11px;
    text-transform: uppercase;
    letter-spacing: 0.5px;
    background: rgba(0, 0, 0, 0.2);
}
td {
    padding: 15px 16px;
    border-bottom: 1px solid rgba(255, 255, 255, 0.05);
    vertical-align: middle;
}
tr:hover td {
    background: rgba(255, 255, 255, 0.03);
}

/* Badges */
.mac-badge {
    font-family: 'JetBrains Mono', monospace;
    font-size: 12px;
    padding: 5px 10px;
    background: rgba(139, 92, 246, 0.18);
    border: 1px solid rgba(139, 92, 246, 0.45);
    border-radius: 8px;
    color: #c4b5fd;
    font-weight: 700;
}
.key-badge {
    font-family: 'JetBrains Mono', monospace;
    font-size: 12px;
    padding: 5px 10px;
    background: rgba(245, 158, 11, 0.18);
    border: 1px solid rgba(245, 158, 11, 0.45);
    border-radius: 8px;
    color: #fcd34d;
    font-weight: 700;
}
.status-pill {
    font-size: 11px;
    padding: 4px 10px;
    border-radius: 20px;
    font-weight: 800;
    text-transform: uppercase;
    letter-spacing: 0.5px;
    display: inline-block;
}
.status-active { background: rgba(16, 185, 129, 0.2); color: #34d399; border: 1px solid rgba(16, 185, 129, 0.4); }
.status-trial { background: rgba(245, 158, 11, 0.2); color: #fbbf24; border: 1px solid rgba(245, 158, 11, 0.4); }
.status-expired { background: rgba(239, 68, 68, 0.2); color: #f87171; border: 1px solid rgba(239, 68, 68, 0.4); }
.status-blocked { background: rgba(100, 116, 139, 0.2); color: #94a3b8; border: 1px solid rgba(100, 116, 139, 0.4); }

/* Form Controls */
.form-group {
    margin-bottom: 18px;
}
label {
    display: block;
    margin-bottom: 8px;
    font-size: 13px;
    font-weight: 700;
    color: var(--muted);
}
input, select, textarea {
    width: 100%;
    min-height: 46px;
    padding: 12px 16px;
    background: rgba(0, 0, 0, 0.35);
    border: 1px solid rgba(255, 255, 255, 0.12);
    border-radius: 12px;
    color: var(--text);
    font-size: 14.5px;
    outline: none;
    transition: all 0.2s ease;
}
input:focus, select:focus, textarea:focus {
    border-color: var(--accent);
    background: rgba(0, 0, 0, 0.5);
    box-shadow: 0 0 0 3px rgba(139, 92, 246, 0.2);
}
.grid-2 {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(320px, 1fr));
    gap: 24px;
}

/* Modals */
.modal {
    display: none;
    position: fixed;
    top: 0; left: 0; right: 0; bottom: 0;
    background: rgba(0, 0, 0, 0.82);
    backdrop-filter: blur(14px);
    -webkit-backdrop-filter: blur(14px);
    z-index: 200;
    align-items: center;
    justify-content: center;
    padding: 16px;
}
.modal.open {
    display: flex;
}
.modal-content {
    background: rgba(18, 14, 34, 0.95);
    border: 1px solid rgba(255, 255, 255, 0.16);
    border-radius: 20px;
    width: 100%;
    max-width: 520px;
    padding: 28px;
    position: relative;
    max-height: 90vh;
    overflow-y: auto;
    box-shadow: 0 25px 60px rgba(0, 0, 0, 0.85);
}
.modal-close {
    position: absolute;
    top: 18px;
    right: 18px;
    background: rgba(255, 255, 255, 0.08);
    border: 1px solid rgba(255, 255, 255, 0.15);
    border-radius: 8px;
    width: 32px;
    height: 32px;
    display: flex;
    align-items: center;
    justify-content: center;
    color: var(--muted);
    font-size: 16px;
    cursor: pointer;
    transition: all 0.2s;
}
.modal-close:hover {
    color: #fff;
    background: rgba(239, 68, 68, 0.25);
    border-color: #ef4444;
}

/* Footer */
.footer {
    text-align: center;
    padding: 24px;
    color: var(--muted);
    font-size: 13px;
    border-top: 1px solid rgba(255, 255, 255, 0.1);
    margin-top: auto;
    position: relative;
    z-index: 2;
}

/* Responsive Rules */
@media (max-width: 900px) {
    .menu-toggle { display: flex; }
    .nav-actions { display: none; }
    .stats-grid {
        grid-template-columns: repeat(2, 1fr);
        gap: 14px;
    }
}

@media (max-width: 640px) {
    .navbar {
        padding: 12px 16px;
    }
    .brand-name {
        font-size: 17px;
    }
    .main-container {
        padding: 0 14px;
        margin: 18px auto;
    }
    .stats-grid {
        grid-template-columns: 1fr;
    }
    .card {
        padding: 18px;
        border-radius: 16px;
    }
    .modal-content {
        position: fixed;
        bottom: 0; left: 0; right: 0;
        max-width: 100%;
        max-height: 85vh;
        border-radius: 22px 22px 0 0;
        margin-top: auto;
    }
}

/* Reseller Broadcast Banner & Announcement Cards */
.reseller-broadcast-card {
    background: rgba(18, 14, 33, 0.88);
    backdrop-filter: blur(20px) saturate(180%);
    -webkit-backdrop-filter: blur(20px) saturate(180%);
    border: 1px solid rgba(139, 92, 246, 0.38);
    border-radius: 18px;
    padding: 24px 28px;
    margin-bottom: 24px;
    box-shadow: 0 12px 40px rgba(10, 8, 20, 0.55), 0 0 25px rgba(139, 92, 246, 0.15);
    position: relative;
    overflow: hidden;
    transition: all 0.3s ease;
}
.reseller-broadcast-card::before {
    content: '';
    position: absolute;
    top: 0; left: 0; right: 0;
    height: 4px;
    background: linear-gradient(90deg, #8b5cf6, #06b6d4, #f59e0b, #ec4899);
}
.reseller-broadcast-card.is-collapsed {
    padding: 14px 24px;
    margin-bottom: 18px;
    border-color: rgba(139, 92, 246, 0.28);
    background: rgba(18, 14, 33, 0.75);
}
.reseller-broadcast-card.is-collapsed .broadcast-card-body {
    display: none !important;
}
.reseller-broadcast-card.is-collapsed .broadcast-top-row {
    margin-bottom: 0 !important;
}
.reseller-broadcast-card.is-collapsed #broadcastCollapsedTitle {
    display: inline-block !important;
}
.reseller-broadcast-card.is-dismissed {
    display: none !important;
}
.btn-broadcast-ctrl:hover {
    filter: brightness(1.25);
    transform: translateY(-1px);
}
.broadcast-top-row {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
    flex-wrap: wrap;
    margin-bottom: 14px;
}
.broadcast-badge {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    padding: 6px 14px;
    border-radius: 9999px;
    font-size: 12px;
    font-weight: 800;
    letter-spacing: 0.3px;
    text-transform: uppercase;
}
.broadcast-badge.type-update {
    background: linear-gradient(135deg, rgba(139, 92, 246, 0.25), rgba(99, 102, 241, 0.35));
    border: 1px solid rgba(139, 92, 246, 0.6);
    color: #c4b5fd;
    box-shadow: 0 2px 12px rgba(139, 92, 246, 0.25);
}
.broadcast-badge.type-action {
    background: linear-gradient(135deg, rgba(245, 158, 11, 0.25), rgba(217, 119, 6, 0.35));
    border: 1px solid rgba(245, 158, 11, 0.6);
    color: #fde68a;
    box-shadow: 0 2px 12px rgba(245, 158, 11, 0.25);
}
.broadcast-badge.type-alert {
    background: linear-gradient(135deg, rgba(239, 68, 68, 0.25), rgba(220, 38, 38, 0.35));
    border: 1px solid rgba(239, 68, 68, 0.6);
    color: #fca5a5;
    box-shadow: 0 2px 12px rgba(239, 68, 68, 0.25);
}
.broadcast-badge.type-notice {
    background: linear-gradient(135deg, rgba(6, 182, 212, 0.25), rgba(37, 99, 235, 0.35));
    border: 1px solid rgba(6, 182, 212, 0.6);
    color: #a5f3fc;
    box-shadow: 0 2px 12px rgba(6, 182, 212, 0.25);
}
.broadcast-date {
    font-size: 12px;
    color: var(--muted);
    font-weight: 600;
    display: inline-flex;
    align-items: center;
    gap: 6px;
}
.broadcast-title {
    font-size: 20px;
    font-weight: 800;
    color: #ffffff;
    margin-bottom: 10px;
    letter-spacing: -0.3px;
    line-height: 1.35;
}
.broadcast-content {
    font-size: 14px;
    line-height: 1.65;
    color: #cbd5e1;
    margin-bottom: 16px;
}
.broadcast-section-box {
    background: rgba(10, 8, 20, 0.55);
    border: 1px solid rgba(255, 255, 255, 0.08);
    border-radius: 14px;
    padding: 16px 20px;
    margin-top: 14px;
}
.broadcast-section-box.changelog-box {
    border-color: rgba(139, 92, 246, 0.3);
    background: linear-gradient(180deg, rgba(139, 92, 246, 0.08), rgba(10, 8, 20, 0.65));
}
.broadcast-section-box.action-box {
    border-color: rgba(245, 158, 11, 0.35);
    background: linear-gradient(180deg, rgba(245, 158, 11, 0.09), rgba(10, 8, 20, 0.65));
}
.section-box-header {
    font-size: 13px;
    font-weight: 800;
    text-transform: uppercase;
    letter-spacing: 0.5px;
    margin-bottom: 10px;
    display: flex;
    align-items: center;
    gap: 8px;
}
.section-box-header.purple { color: #c4b5fd; }
.section-box-header.gold { color: #fde68a; }
.broadcast-list {
    list-style: none;
    padding: 0;
    margin: 0;
}
.broadcast-list li {
    font-size: 13.5px;
    line-height: 1.6;
    color: #e2e8f0;
    margin-bottom: 6px;
    position: relative;
    padding-left: 20px;
}
.broadcast-list li::before {
    content: "•";
    position: absolute;
    left: 4px;
    font-weight: bold;
}
.broadcast-list.changelog li::before { color: #a78bfa; }
.broadcast-list.action li::before { color: #fbbf24; }
.broadcast-quick-actions {
    display: flex;
    align-items: center;
    gap: 10px;
    flex-wrap: wrap;
    margin-top: 14px;
    padding-top: 14px;
    border-top: 1px solid rgba(255, 255, 255, 0.08);
}
.btn-quick-copy {
    background: rgba(255, 255, 255, 0.08);
    border: 1px solid rgba(255, 255, 255, 0.16);
    color: #ffffff;
    font-size: 12px;
    font-weight: 700;
    padding: 6px 14px;
    border-radius: 8px;
    cursor: pointer;
    display: inline-flex;
    align-items: center;
    gap: 6px;
    transition: all 0.2s ease;
}
.btn-quick-copy:hover {
    background: rgba(255, 255, 255, 0.16);
    border-color: rgba(255, 255, 255, 0.3);
    transform: translateY(-1px);
}

/* Premium CRM Devices & Playlists UI */
.crm-panel {
    background: rgba(15, 12, 28, 0.78);
    backdrop-filter: blur(28px) saturate(190%);
    -webkit-backdrop-filter: blur(28px) saturate(190%);
    border: 1px solid rgba(255, 255, 255, 0.12);
    border-radius: 22px;
    box-shadow: inset 0 1px 0 rgba(255, 255, 255, 0.12), 0 24px 60px -15px rgba(0, 0, 0, 0.78);
    overflow: hidden;
    margin-bottom: 28px;
}
.crm-header {
    padding: 22px 26px;
    display: flex;
    align-items: center;
    justify-content: space-between;
    flex-wrap: wrap;
    gap: 16px;
    background: linear-gradient(135deg, rgba(139, 92, 246, 0.12), rgba(6, 182, 212, 0.06));
    border-bottom: 1px solid rgba(255, 255, 255, 0.08);
}
.crm-title-wrap h2 {
    margin: 0;
    font-size: 20px;
    font-weight: 800;
    letter-spacing: -0.3px;
    display: flex;
    align-items: center;
    gap: 10px;
}
.crm-subtitle {
    font-size: 12.5px;
    color: var(--muted);
    margin-top: 4px;
}
.crm-header-actions {
    display: flex;
    align-items: center;
    gap: 10px;
    flex-wrap: wrap;
}
.btn-disable-expired {
    background: linear-gradient(135deg, rgba(239, 68, 68, 0.22), rgba(245, 158, 11, 0.22));
    border: 1px solid rgba(239, 68, 68, 0.5);
    color: #fca5a5;
    box-shadow: 0 4px 16px rgba(239, 68, 68, 0.18);
}
.btn-disable-expired:hover {
    background: linear-gradient(135deg, #ef4444, #d97706);
    color: #fff;
    border-color: transparent;
}
.crm-filter-pills {
    padding: 14px 26px;
    display: flex;
    align-items: center;
    gap: 8px;
    flex-wrap: wrap;
    background: rgba(0, 0, 0, 0.22);
    border-bottom: 1px solid rgba(255, 255, 255, 0.06);
}
.filter-pill {
    display: inline-flex;
    align-items: center;
    gap: 7px;
    padding: 7px 13px;
    border-radius: 9999px;
    font-size: 12.5px;
    font-weight: 700;
    text-decoration: none;
    color: #cbd5e1;
    background: rgba(255, 255, 255, 0.04);
    border: 1px solid rgba(255, 255, 255, 0.08);
    transition: all 0.2s ease;
}
.filter-pill:hover {
    background: rgba(255, 255, 255, 0.1);
    color: #fff;
    transform: translateY(-1px);
}
.filter-pill.active {
    background: var(--primary-gradient);
    color: #fff;
    border-color: rgba(255, 255, 255, 0.25);
    box-shadow: 0 4px 14px var(--primary-glow);
}
.filter-pill.pill-danger.active {
    background: linear-gradient(135deg, #ef4444, #b91c1c);
    box-shadow: 0 4px 14px rgba(239, 68, 68, 0.35);
}
.filter-pill.pill-warning.active {
    background: linear-gradient(135deg, #f59e0b, #d97706);
    color: #000;
    box-shadow: 0 4px 14px rgba(245, 158, 11, 0.35);
}
.filter-pill.pill-slate.active {
    background: linear-gradient(135deg, #64748b, #334155);
}
.filter-pill-count {
    background: rgba(0, 0, 0, 0.32);
    padding: 2px 7px;
    border-radius: 9999px;
    font-size: 11px;
    font-weight: 800;
    font-family: 'JetBrains Mono', monospace;
}
.crm-search-bar {
    padding: 16px 26px;
    display: grid;
    grid-template-columns: minmax(220px, 2fr) repeat(auto-fit, minmax(145px, 1fr)) auto;
    gap: 10px;
    align-items: center;
    border-bottom: 1px solid rgba(255, 255, 255, 0.06);
    background: rgba(255, 255, 255, 0.015);
}
.crm-search-bar input,
.crm-search-bar select {
    min-height: 40px;
    padding: 8px 13px;
    font-size: 13px;
    border-radius: 10px;
}
.crm-table-scroll {
    overflow-x: auto;
    -webkit-overflow-scrolling: touch;
}
.crm-table {
    width: 100%;
    border-collapse: separate;
    border-spacing: 0;
}
.crm-table thead th {
    padding: 13px 16px;
    background: rgba(5, 4, 12, 0.55);
    color: var(--muted);
    font-size: 11px;
    font-weight: 800;
    letter-spacing: 0.6px;
    text-transform: uppercase;
    border-bottom: 1px solid rgba(255, 255, 255, 0.09);
    white-space: nowrap;
}
.crm-table tbody tr {
    transition: background 0.18s ease;
}
.crm-table tbody tr:hover td {
    background: rgba(139, 92, 246, 0.06);
}
.crm-table tbody td {
    padding: 15px 16px;
    border-bottom: 1px solid rgba(255, 255, 255, 0.05);
    vertical-align: top;
}
.crm-row-active td:first-child { box-shadow: inset 3px 0 0 #10b981; }
.crm-row-trial td:first-child { box-shadow: inset 3px 0 0 #f59e0b; }
.crm-row-expired td:first-child { box-shadow: inset 3px 0 0 #ef4444; }
.crm-row-blocked td:first-child { box-shadow: inset 3px 0 0 #64748b; }
.crm-row-deleted td:first-child { box-shadow: inset 3px 0 0 #dc2626; }
.crm-row-deleted td { opacity: 0.85; background: rgba(239, 68, 68, 0.025); }

.device-cell {
    display: flex;
    align-items: flex-start;
    gap: 12px;
    min-width: 225px;
}
.device-avatar {
    width: 40px;
    height: 40px;
    border-radius: 12px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 19px;
    flex-shrink: 0;
    border: 1px solid rgba(255, 255, 255, 0.12);
}
.device-avatar.tv { background: rgba(139, 92, 246, 0.18); border-color: rgba(139, 92, 246, 0.4); }
.device-avatar.mobile { background: rgba(6, 182, 212, 0.18); border-color: rgba(6, 182, 212, 0.4); }
.mac-copy-btn {
    font-family: 'JetBrains Mono', monospace;
    font-size: 12.5px;
    font-weight: 700;
    padding: 4px 10px;
    border-radius: 8px;
    background: rgba(139, 92, 246, 0.16);
    border: 1px solid rgba(139, 92, 246, 0.4);
    color: #e9d5ff;
    cursor: pointer;
    display: inline-flex;
    align-items: center;
    gap: 6px;
    transition: all 0.15s ease;
}
.mac-copy-btn:hover {
    background: rgba(139, 92, 246, 0.32);
    border-color: #a78bfa;
}
.device-meta-line {
    display: flex;
    align-items: center;
    gap: 6px;
    flex-wrap: wrap;
    margin-top: 6px;
    font-size: 11px;
    color: var(--muted);
}
.mini-tag {
    background: rgba(255, 255, 255, 0.06);
    border: 1px solid rgba(255, 255, 255, 0.1);
    padding: 2px 7px;
    border-radius: 6px;
    font-size: 10.5px;
    font-weight: 700;
    color: #cbd5e1;
}
.playlist-chip {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 8px;
    background: rgba(255, 255, 255, 0.04);
    border: 1px solid rgba(255, 255, 255, 0.1);
    border-radius: 10px;
    padding: 7px 10px;
    margin-bottom: 6px;
    min-width: 215px;
    transition: border-color 0.2s ease;
}
.playlist-chip:hover {
    border-color: rgba(139, 92, 246, 0.45);
    background: rgba(139, 92, 246, 0.07);
}
.playlist-chip-info {
    display: flex;
    flex-direction: column;
    gap: 2px;
    min-width: 0;
}
.playlist-chip-title {
    font-size: 12.5px;
    font-weight: 700;
    color: #fff;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
    max-width: 155px;
}
.playlist-chip-sub {
    display: flex;
    align-items: center;
    gap: 5px;
    font-size: 10px;
    color: var(--muted);
}
.type-tag {
    padding: 1px 6px;
    border-radius: 4px;
    font-size: 9.5px;
    font-weight: 800;
    letter-spacing: 0.4px;
}
.type-tag.ibo { background: rgba(6, 182, 212, 0.2); color: #67e8f9; border: 1px solid rgba(6, 182, 212, 0.35); }
.type-tag.m3u { background: rgba(245, 158, 11, 0.2); color: #fcd34d; border: 1px solid rgba(245, 158, 11, 0.35); }
.chip-actions {
    display: flex;
    align-items: center;
    gap: 4px;
    flex-shrink: 0;
}
.icon-btn-sm {
    width: 26px;
    height: 26px;
    border-radius: 7px;
    border: 1px solid rgba(255, 255, 255, 0.12);
    background: rgba(255, 255, 255, 0.06);
    color: #e2e8f0;
    font-size: 11px;
    cursor: pointer;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    transition: all 0.15s ease;
}
.icon-btn-sm:hover {
    background: rgba(139, 92, 246, 0.3);
    border-color: rgba(139, 92, 246, 0.6);
    color: #fff;
}
.icon-btn-sm.danger:hover {
    background: rgba(239, 68, 68, 0.3);
    border-color: #ef4444;
    color: #fca5a5;
}
.btn-add-pl-inline {
    display: inline-flex;
    align-items: center;
    gap: 5px;
    padding: 4px 10px;
    border-radius: 8px;
    font-size: 11px;
    font-weight: 700;
    color: #c4b5fd;
    background: rgba(139, 92, 246, 0.12);
    border: 1px dashed rgba(139, 92, 246, 0.45);
    cursor: pointer;
    transition: all 0.15s ease;
}
.btn-add-pl-inline:hover {
    background: rgba(139, 92, 246, 0.25);
    color: #fff;
}

.crm-pagination {
    padding: 16px 26px;
    display: flex;
    align-items: center;
    justify-content: space-between;
    flex-wrap: wrap;
    gap: 14px;
    background: rgba(5, 4, 12, 0.45);
    border-top: 1px solid rgba(255, 255, 255, 0.08);
}
.pagination-info {
    font-size: 12.5px;
    color: var(--muted);
    font-weight: 600;
}
.pagination-pages {
    display: flex;
    align-items: center;
    gap: 6px;
    flex-wrap: wrap;
}
.page-btn {
    min-width: 34px;
    height: 34px;
    padding: 0 10px;
    border-radius: 9px;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    font-size: 12.5px;
    font-weight: 700;
    text-decoration: none;
    color: #cbd5e1;
    background: rgba(255, 255, 255, 0.05);
    border: 1px solid rgba(255, 255, 255, 0.1);
    transition: all 0.15s ease;
}
.page-btn:hover:not(.disabled):not(.active) {
    background: rgba(255, 255, 255, 0.12);
    color: #fff;
    border-color: rgba(255, 255, 255, 0.25);
}
.page-btn.active {
    background: var(--primary-gradient);
    color: #fff;
    border-color: rgba(255, 255, 255, 0.25);
    box-shadow: 0 4px 12px var(--primary-glow);
}
.page-btn.disabled {
    opacity: 0.35;
    pointer-events: none;
}

@media (max-width: 960px) {
    .crm-search-bar {
        grid-template-columns: 1fr 1fr;
    }
}
@media (max-width: 600px) {
    .crm-search-bar {
        grid-template-columns: 1fr;
    }
    .crm-header, .crm-filter-pills, .crm-search-bar, .crm-pagination {
        padding-left: 16px;
        padding-right: 16px;
    }
}

</style>
<style>
.navbar{gap:12px}
.navbar .panel-locale{display:flex;flex:none;margin-inline-start:auto;gap:2px;background:#17132e;border:1px solid #8173ae70;border-radius:12px;padding:3px}
.panel-locale button{min-height:36px;padding:0 10px;color:#d6d3ee;background:none;font:600 13px system-ui;cursor:pointer;border:0;border-radius:9px}
.panel-locale button[aria-pressed=true]{color:white;background:#674bd2}
.panel-locale button:focus-visible{outline:2px solid #92edff}
html[dir=rtl] body{font-family:Tahoma,Arial,sans-serif;letter-spacing:normal}
html[dir=rtl] :is(th,td,.card,.broadcast-content,.broadcast-list){text-align:start}
html[dir=rtl] :is(.broadcast-list,.section-box-header,.stat-label,.tab-link){letter-spacing:normal}
html[dir=rtl] :is(input[type=url],input[type=number],input[type=email],input[name*=mac],.mac-chip,.mini-tag,code){direction:ltr;unicode-bidi:isolate}
@media(max-width:1250px){.navbar .nav-actions{display:none}.navbar .menu-toggle{display:flex}}
@media(max-width:520px){.navbar .brand>div{display:none}.navbar{padding:10px;gap:6px}.panel-locale button{padding:0 8px}}
</style>
<link rel="stylesheet" href="/assets/css/portal-134.css">
<script defer src="/assets/js/portal-134.js"></script>
</head>
<body class="<?= $isLogged ? 'workspace' : 'signin' ?>">

<!-- Ambient Living Mesh Orbs -->
<div class="ambient-mesh">
    <div class="mesh-orb orb-1"></div>
    <div class="mesh-orb orb-2"></div>
    <div class="mesh-orb orb-3"></div>
</div>

<!-- Navbar -->
<header class="navbar">
    <a href="index.php" class="brand">
        <img src="/assets/img/player-mark.png" alt="Logo" class="brand-logo-img">
        <div>
            <span class="brand-name">Dreamania Player</span>
            <span class="brand-badge"><?= panelText('PORTAL') ?></span>
        </div>
    </a>

    <div class="panel-locale" dir="ltr" role="group" aria-label="<?= $panelT('Langue','Language','اللغة') ?>">
        <?php foreach(['en'=>'EN','fr'=>'FR','ar'=>'العربية'] as $tag=>$name): ?>
        <button type="button" lang="<?= $tag ?>" aria-pressed="<?= $tag===$panelLang?'true':'false' ?>" onclick="switchPanelLanguage(this.lang)"><?= $name ?></button>
        <?php endforeach ?>
    </div>
    <script>
    function switchPanelLanguage(lang){
        if(lang===document.documentElement.lang)return;
        document.cookie='panel_language='+lang+'; Max-Age=31536000; Path=/; SameSite=Lax'+(location.protocol==='https:'?'; Secure':'');
        const url=new URL(location.href);
        url.searchParams.set('panel','1');
        location.replace(url.href);
    }
    </script>
    <!-- Desktop Navigation Actions -->
    <div class="nav-actions">
        <a href="device.php" class="btn btn-secondary btn-sm" target="_blank" title="<?= panelText('End-User Device & Playlists Portal') ?>">📺 <?= panelText('Device Portal') ?></a>
        <a href="credits.php" class="btn btn-secondary btn-sm" target="_blank" title="<?= panelText('Reseller Credits Portal') ?>">⚡ <?= panelText('Reseller Credits') ?></a>
        <a href="landing.php" class="btn btn-secondary btn-sm" title="<?= panelText('View Public Landing Page') ?>">🌐 <?= panelText('Landing Page') ?></a>
        <?php if ($apkFileExists): ?>
            <a href="download" class="btn btn-secondary btn-sm">📲 <?= panelText('Download APK') ?></a>
        <?php endif; ?>

        <?php if ($isLogged): ?>
            <span class="role-badge">
                <?= ($role === 'admin') ? '👑 Admin' : '👤 Reseller: ' . htmlspecialchars($_SESSION['user_name'] ?? '') . ' (' . (int)($_SESSION['reseller_credits'] ?? 0) . ' Cr)' ?>
            </span>
            <form method="post" style="display:inline;">
                <input type="hidden" name="action" value="logout">
                <input type="hidden" name="csrf" value="<?= htmlspecialchars($csrf) ?>">
                <button type="submit" class="btn btn-secondary btn-sm"><?= panelText('Logout') ?></button>
            </form>
        <?php endif; ?>
    </div>

    <!-- Mobile Hamburger Button -->
    <button class="menu-toggle" id="menuToggle" aria-label="<?= panelText('Toggle Navigation') ?>" onclick="toggleMobileMenu()">
        <span></span>
        <span></span>
        <span></span>
    </button>
</header>

<!-- Mobile Navigation Drawer -->
<div class="mobile-nav-drawer" id="mobileNavDrawer">
    <?php if ($isLogged): ?>
        <div class="role-badge" style="justify-content: center; width: 100%;">
            <?= ($role === 'admin') ? '👑 Admin: Super Administrator' : '👤 Reseller: ' . htmlspecialchars($_SESSION['user_name'] ?? '') . ' (' . (int)($_SESSION['reseller_credits'] ?? 0) . ' Cr)' ?>
        </div>
    <?php endif; ?>
    <a href="device.php" class="btn btn-secondary" target="_blank">📺 <?= panelText('End-User Device Portal') ?></a>
    <a href="credits.php" class="btn btn-secondary" target="_blank">⚡ <?= panelText('Reseller Credits Portal') ?></a>
    <a href="landing.php" class="btn btn-secondary">🌐 <?= panelText('Public Landing Page') ?></a>
    <?php if ($apkFileExists): ?>
        <a href="download" class="btn btn-secondary">📲 <?= panelText('Download Android APK') ?></a>
    <?php endif; ?>
    <?php if ($isLogged): ?>
        <form method="post" style="width: 100%;">
            <input type="hidden" name="action" value="logout">
            <input type="hidden" name="csrf" value="<?= htmlspecialchars($csrf) ?>">
            <button type="submit" class="btn btn-danger" style="width: 100%;"><?= panelText('Logout') ?></button>
        </form>
    <?php endif; ?>
</div>


<main class="main-container">
    <?php if (!empty($msg)): ?>
        <div style="padding: 14px 18px; border-radius: 10px; margin-bottom: 20px; font-size: 14px; font-weight: 600; <?= $msgType === 'success' ? 'background: rgba(16,185,129,0.15); border: 1px solid #10b981; color: #34d399;' : 'background: rgba(239,68,68,0.15); border: 1px solid #ef4444; color: #f87171;' ?>">
            <?= htmlspecialchars($msg) ?>
        </div>
    <?php endif; ?>

    <?php if (!$isLogged): ?>
        <!-- Login Card -->
        <div style="max-width: 440px; margin: 40px auto;" class="card">
            <div style="text-align:center; margin-bottom: 24px;">
                <img src="/assets/img/player-mark.png" style="width: 64px; height: 64px; margin-bottom: 12px;">
                <h1 style="font-size: 24px; font-weight: 800;">DREAMANIA <span style="color:var(--accent);">PLAYER</span></h1>
                <p style="color: var(--muted); font-size: 13px; margin-top: 4px;"><?= panelText('Middleware & Device Control Portal') ?></p>
            </div>

            <form method="post">
                <input type="hidden" name="action" value="login">
                <input type="hidden" name="csrf" value="<?= htmlspecialchars($csrf) ?>">

                <div class="form-group">
                    <label for="login_username"><?= panelText('Username (Leave empty for Admin Master Key)') ?></label>
                    <input type="text" id="login_username" name="login_username" placeholder="<?= panelText('admin or reseller_name') ?>">
                </div>

                <div class="form-group">
                    <label for="access_password"><?= panelText('Password / Master Key') ?></label>
                    <input type="password" id="access_password" name="access_password" required placeholder="••••••••">
                </div>

                <button type="submit" class="btn" style="width:100%; padding: 12px; margin-top: 8px;"><?= panelText('Access Portal') ?></button>
            </form>
            <div style="text-align: center; margin-top: 16px;">
                <div style="display:flex; justify-content:center; gap:16px; flex-wrap:wrap;">
                    <a href="device.php" style="color: var(--accent); font-size: 13px; text-decoration: none; font-weight:700;">📺 <?= panelText('Mon Appareil (Playlists)') ?></a>
                    <a href="landing.php" style="color: var(--muted); font-size: 13px; text-decoration: none;">🏠 <?= panelText('Accueil') ?></a>
                </div>
            </div>
        </div>

    <?php else: ?>
        <!-- Reseller Latest Message & Update Announcement Banner -->
        <?php if ($latestResellerMessage && ($role === 'reseller' || $activeTab === 'playlists')): ?>
            <?php 
                $currAppVer = version_compare(ltrim($settings['app_version'] ?? '', 'v'), '1.3.2', '>=') ? ('v' . ltrim($settings['app_version'], 'v') . ' PRO') : 'v1.3.2 PRO';
                $currDownloaderCode = $settings['downloader_code'] ?? '7454701';
                $msgId = (int)($latestResellerMessage['id'] ?? 0);
            ?>

            <!-- Dismissed Notification Recovery Pill -->
            <div id="broadcastDismissedPill" style="display:flex; margin-bottom:20px; background:linear-gradient(135deg, rgba(139,92,246,0.15), rgba(16,185,129,0.1)); border:1px dashed rgba(139,92,246,0.4); border-radius:14px; padding:10px 18px; align-items:center; justify-content:space-between; flex-wrap:wrap; gap:10px;">
                <div style="display:flex; align-items:center; gap:10px;">
                    <span style="font-size:18px;">📢</span>
                    <span style="font-size:13px; color:#cbd5e1;">
                        <?= panelText('Annonce :') ?> <strong style="color:#fff;"><?= htmlspecialchars($latestResellerMessage['title']) ?></strong>
                    </span>
                </div>
                <div style="display:flex; align-items:center; gap:8px;">
                    <button type="button" onclick="restoreBroadcastCard()" style="background:rgba(139,92,246,0.25); border:1px solid rgba(139,92,246,0.5); color:#c4b5fd; border-radius:8px; padding:5px 14px; font-size:12px; font-weight:700; cursor:pointer;">
                        👁️ <?= panelText('Afficher') ?>
                    </button>
                </div>
            </div>

            <!-- Full / Collapsible Broadcast Card -->
            <div class="reseller-broadcast-card card-3d is-dismissed" id="resellerBroadcastCard" data-msg-id="<?= $msgId ?>">
                <div class="broadcast-top-row">
                    <div style="display:flex; align-items:center; gap:10px; flex-wrap:wrap; flex:1; min-width:260px;">
                        <span class="broadcast-badge type-<?= htmlspecialchars($latestResellerMessage['type'] ?? 'update') ?>">
                            <?= htmlspecialchars($latestResellerMessage['badge'] ?? '📢 Flash Info') ?>
                        </span>
                        <?php if ($role === 'admin'): ?>
                            <span style="background:rgba(255,255,255,0.08); color:var(--muted); font-size:11px; padding:2px 8px; border-radius:6px; font-weight:700;">
                                🛡️ <?= panelText('Aperçu Revendeur') ?>
                            </span>
                            <a href="?tab=messages" style="color:var(--accent); font-size:11.5px; font-weight:700; text-decoration:none;">
                                ✏️ <?= panelText('Gérer les annonces') ?>
                            </a>
                        <?php endif; ?>

                        <!-- Title shown inline only when collapsed -->
                        <span id="broadcastCollapsedTitle" style="display:none; color:#ffffff; font-size:14px; font-weight:700; max-width:440px; white-space:nowrap; overflow:hidden; text-overflow:ellipsis;">
                            <?= htmlspecialchars($latestResellerMessage['title']) ?>
                        </span>
                    </div>

                    <div style="display:flex; align-items:center; gap:10px; flex-wrap:wrap;">
                        <div class="broadcast-date" id="broadcastDateWrap">
                            🕒 <?= !empty($latestResellerMessage['generated_release']) ? $panelT('Version active','Current release','الإصدار الحالي') : panelText('Publié le').' '.htmlspecialchars(date('d/m/Y H:i',strtotime($latestResellerMessage['created_at']))) ?>
                        </div>
                        <div style="display:flex; align-items:center; gap:6px;">
                            <button type="button" id="btnToggleBroadcast" onclick="toggleBroadcastCard()" title="<?= panelText('Réduire ou Agrandir la notification') ?>" class="btn-broadcast-ctrl" style="background:rgba(255,255,255,0.08); border:1px solid rgba(255,255,255,0.18); color:#cbd5e1; border-radius:8px; padding:5px 12px; font-size:12px; font-weight:700; cursor:pointer; display:inline-flex; align-items:center; gap:4px; transition:all 0.2s ease;">
                                <span id="broadcastToggleIcon">➖</span> <span id="broadcastToggleText"><?= panelText('Réduire') ?></span>
                            </button>
                            <button type="button" id="btnDismissBroadcast" onclick="dismissBroadcastCard()" title="<?= panelText('Fermer et masquer cette notification') ?>" class="btn-broadcast-ctrl" style="background:rgba(239,68,68,0.12); border:1px solid rgba(239,68,68,0.3); color:#fca5a5; border-radius:8px; padding:5px 12px; font-size:12px; font-weight:700; cursor:pointer; display:inline-flex; align-items:center; gap:4px; transition:all 0.2s ease;">
                                <span>✖</span> <span><?= panelText('Masquer') ?></span>
                            </button>
                        </div>
                    </div>
                </div>

                <div id="broadcastCardBody" class="broadcast-card-body">
                    <div class="broadcast-title">
                        <?= htmlspecialchars($latestResellerMessage['title']) ?>
                    </div>

                    <div class="broadcast-content">
                        <?= nl2br(htmlspecialchars($latestResellerMessage['content'])) ?>
                    </div>

                    <?php if (!empty($latestResellerMessage['changelog'])): ?>
                        <div class="broadcast-section-box changelog-box">
                            <div class="section-box-header purple">
                                <span>🚀 <?= panelText('Changelog & Nouveautés de la mise à jour') ?></span>
                            </div>
                            <ul class="broadcast-list changelog">
                                <?php foreach (explode("\n", trim($latestResellerMessage['changelog'])) as $line): ?>
                                    <?php $line = trim($line); if (empty($line)) continue; ?>
                                    <li><?= htmlspecialchars(ltrim($line, "•- \t")) ?></li>
                                <?php endforeach; ?>
                            </ul>

                            <div class="broadcast-quick-actions">
                                <a href="https://dm.lumineasy.com/download" class="btn btn-sm" style="background: linear-gradient(135deg, #8b5cf6, #6366f1); color: #fff; text-decoration: none; padding: 7px 14px; font-weight: 700; border-radius: 8px;">
                                    🚀 <?= panelText('Télécharger APK') ?> <?= htmlspecialchars($currAppVer) ?>
                                </a>
                                <button type="button" class="btn-quick-copy" onclick="copyDownloaderCode('<?= htmlspecialchars($currDownloaderCode) ?>', this)">
                                    📥 <?= panelText('Code Downloader :') ?> <strong><?= htmlspecialchars($currDownloaderCode) ?></strong>
                                </button>
                                <button type="button" class="btn-quick-copy" onclick="copyDirectLink('https://dm.lumineasy.com/download', this)">
                                    🔗 <?= panelText('Copier Lien Direct') ?>
                                </button>
                            </div>
                        </div>
                    <?php endif; ?>

                    <?php if (!empty($latestResellerMessage['action_notes'])): ?>
                        <div class="broadcast-section-box action-box">
                            <div class="section-box-header gold">
                                <span>⚠️ <?= panelText('Directives & Consignes de l\'administrateur aux revendeurs') ?></span>
                            </div>
                            <ul class="broadcast-list action">
                                <?php foreach (explode("\n", trim($latestResellerMessage['action_notes'])) as $line): ?>
                                    <?php $line = trim($line); if (empty($line)) continue; ?>
                                    <li><?= htmlspecialchars(ltrim($line, "•- \t")) ?></li>
                                <?php endforeach; ?>
                            </ul>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        <?php endif; ?>

        <details class="sections" open>
        <summary>Menu</summary>
        <nav class="tabs-nav">
            <a href="?tab=playlists" class="tab-link <?= $activeTab === 'playlists' ? 'active' : '' ?>"><?= panelText('Comptes clients') ?></a>
            <a href="?tab=add_ibo" class="tab-link <?= $activeTab === 'add_ibo' ? 'active' : '' ?>"><?= panelText('Add Xtream User') ?></a>
            <a href="?tab=add_m3u" class="tab-link <?= $activeTab === 'add_m3u' ? 'active' : '' ?>"><?= panelText('Add M3U Playlist') ?></a>
            <?php if ($role === 'reseller'): ?>
                <a href="credits.php" class="tab-link" style="color: #fbbf24; border: 1px solid rgba(245, 158, 11, 0.4); background: rgba(245, 158, 11, 0.08);">
                    💳 <?= panelText('Buy Credits (') ?><?= (int)($_SESSION['reseller_credits'] ?? 0) ?> Cr)
                </a>
            <?php endif; ?>
            <?php if ($role === 'admin'): ?>
                <a href="?tab=orders" class="tab-link <?= $activeTab === 'orders' ? 'active' : '' ?>" style="<?= $pendingOrdersCount > 0 ? 'border-color: #ef4444;' : '' ?>">
                    💰 <?= panelText('Orders & Activations') ?>
                    <span id="orderCount" <?= $pendingOrdersCount ? "" : "hidden" ?> style="background: #ef4444; color: #fff; padding: 2px 7px; border-radius: 10px; font-size: 11px; margin-left: 4px; font-weight: 800;">
                            <?= $pendingOrdersCount ?>
                        </span>
                </a>
                <a href="?tab=tracking" class="tab-link <?= $activeTab === 'tracking' ? 'active' : '' ?>"><?= panelText('Suivi des mises à jour') ?></a>
                <a href="?tab=resellers" class="tab-link <?= $activeTab === 'resellers' ? 'active' : '' ?>"><?= panelText('Resellers') ?></a>
                <a href="?tab=messages" class="tab-link <?= $activeTab === 'messages' ? 'active' : '' ?>" style="border-color: rgba(139, 92, 246, 0.45);"><?= panelText('Messages Revendeurs') ?></a>
                <a href="?tab=dns" class="tab-link <?= $activeTab === 'dns' ? 'active' : '' ?>"><?= panelText('DNS Portals') ?></a>
                <a href="?tab=lines" class="tab-link <?= $activeTab === 'lines' ? 'active' : '' ?>">📈 <?= panelText('Used Lines') ?></a>
                <a href="?tab=downloads" class="tab-link <?= $activeTab === 'downloads' ? 'active' : '' ?>"><?= ['fr'=>'Téléchargements','ar'=>'التنزيلات','en'=>'Downloads'][$panelLang] ?? 'Downloads' ?></a>
                <a href="?tab=blog" class="tab-link <?= $activeTab === 'blog' ? 'active' : '' ?>">Blog</a>
                <a href="?tab=settings" class="tab-link <?= $activeTab === 'settings' ? 'active' : '' ?>"><?= panelText('Settings & Pricing') ?></a>
            <?php endif; ?>
        </nav></details>
        <?php if ($showAccounts): ?>
        <h1 class="overview"><?= ['fr'=>'Tableau de bord','ar'=>'لوحة التحكم','en'=>'Dashboard'][$panelLang] ?? 'Dashboard' ?></h1>
        <?php if ($role === 'admin'): ?>
        <?php
        $dailyTotal=$pdo->prepare('SELECT COALESCE(SUM(transfers),0) FROM download_totals WHERE day_key=?');
        $dailyTotal->execute([(new DateTimeImmutable('now',new DateTimeZone('Africa/Casablanca')))->format('Y-m-d')]);
        ?>
        <a href="?tab=downloads" class="btn btn-secondary" style="margin-bottom:16px">↓ <?= ['fr'=>'Téléchargements du jour','ar'=>'تنزيلات اليوم','en'=>'Downloads today'][$panelLang] ?? 'Downloads today' ?> · <?= (int)$dailyTotal->fetchColumn() ?> ↗</a>
        <?php endif ?>
        <!-- Stats Bar -->
        <?php $devCounts = $pagedDevices['counts']; ?>
        <div class="stats-grid">
            <a class="stat-card card-3d" href="?tab=playlists&amp;status=active#accounts">
                <div class="stat-icon">📺</div>
                <div>
                    <div class="stat-label"><?= panelText('Appareils Actifs') ?></div>
                    <div class="stat-value"><?= $devCounts['active'] ?> <span style="font-size:13px; color:var(--muted); font-weight:600;">/ <?= $devCounts['all'] ?></span></div>
                </div>
            </a>
            <a class="stat-card card-3d" href="?tab=playlists&amp;status=attention#accounts">
                <div class="stat-icon">⚠️</div>
                <div>
                    <div class="stat-label"><?= panelText('Expirés & Bloqués') ?></div>
                    <div class="stat-value" style="color: <?= ($devCounts['expired'] + $devCounts['blocked']) > 0 ? '#f87171' : '#34d399' ?>;">
                        <?= $devCounts['expired'] + $devCounts['blocked'] ?>
                    </div>
                </div>
            </a>
            <div class="stat-card card-3d">
                <div class="stat-icon">📑</div>
                <div>
                    <div class="stat-label"><?= panelText('Playlists Liées') ?></div>
                    <div class="stat-value"><?= $playlistCount ?></div>
                </div>
            </div>
            <?php if ($role === 'admin'): ?>
                <a class="stat-card card-3d" href="?tab=resellers">
                    <div class="stat-icon">👥</div>
                    <div>
                        <div class="stat-label"><?= panelText('Revendeurs') ?></div>
                        <div class="stat-value"><?= count($resellersList) ?></div>
                    </div>
                </a>
                <a class="stat-card card-3d" href="?tab=playlists&amp;status=deleted#accounts">
                    <div class="stat-icon">🗑️</div>
                    <div>
                        <div class="stat-label"><?= panelText('Supprimés') ?></div>
                        <div class="stat-value" style="color:#94a3b8;"><?= $devCounts['deleted'] ?></div>
                    </div>
                </a>
            <?php else: ?>
                <div class="stat-card card-3d">
                    <div class="stat-icon">💎</div>
                    <div>
                        <div class="stat-label"><?= panelText('Mes Crédits') ?></div>
                        <div class="stat-value"><?= (int)($_SESSION['reseller_credits'] ?? 0) ?></div>
                    </div>
                </div>
            <?php endif; ?>
        </div>

        <!-- Navigation Tabs -->
        <?php endif; ?>


        <?php if ($role === 'admin') require __DIR__ . '/admin-activations.php'; ?>
        <?php if ($activeTab === 'downloads' && $role === 'admin'): ?>
            <?php require __DIR__.'/admin-downloads.php'; ?>
        <?php elseif ($activeTab === 'blog' && $role === 'admin'): ?>
            <?php require __DIR__.'/admin-blog.php'; ?>
        <?php elseif ($activeTab === 'tracking' && $role === 'admin'): ?>
            <?php require __DIR__ . '/admin-tracking.php'; ?>
        <?php elseif ($activeTab === 'playlists'): ?>
            <?php
                $buildFilterUrl = function(array $overrides = []) use ($filterStatus, $filterSearch, $filterPlatform, $filterReseller, $sortBy, $perPage, $currentPage) {
                    $params = array_merge([
                        'tab'             => 'playlists',
                        'status'          => $filterStatus,
                        'q'               => $filterSearch,
                        'mac_only'        => isset($_GET['mac_only']) ? 1 : null,
                        'platform'        => $filterPlatform,
                        'reseller_filter' => $filterReseller,
                        'sort'            => $sortBy,
                        'per_page'        => $perPage,
                        'page'            => $currentPage,
                    ], $overrides);
                    $clean = [];
                    foreach ($params as $k => $v) {
                        if ($v !== '' && $v !== null) {
                            $clean[$k] = $v;
                        }
                    }
                    return '?' . http_build_query($clean);
                };
                $cnts = $pagedDevices['counts'];
                $totalMatching = $pagedDevices['total'];
                $totalPages = $pagedDevices['total_pages'];
                $curPage = $pagedDevices['page'];
                $showFrom = $totalMatching > 0 ? (($curPage - 1) * $perPage + 1) : 0;
                $showTo = min($totalMatching, $curPage * $perPage);
                $playlistsMap = $pagedDevices['playlists_by_mac'];
            ?>

            <!-- Modern CRM Client & Playlist Management Panel -->
            <div class="crm-panel" id="accounts">
                <!-- Header Toolbar -->
                <div class="crm-header">
                    <div class="crm-title-wrap">
                        <h2>
                            <span><?= panelText('Comptes clients et playlists') ?></span>
                            <span style="font-size:12px; padding:4px 10px; border-radius:999px; background:rgba(139,92,246,0.2); border:1px solid rgba(139,92,246,0.45); color:#d8b4fe;">
                                <?= $totalMatching ?> affiché
                            </span>
                        </h2>
                        <div class="crm-subtitle">
                            <?= panelText('Suivi en temps réel des abonnements, tri des comptes expirés/bloqués/supprimés et édition directe des playlists.') ?>
                        </div>
                    </div>

                    <div class="crm-header-actions">
                        <form method="post" data-question="<?= htmlspecialchars($panelT('Déconnecter et bloquer tous les comptes expirés ?','Disconnect and block all expired accounts?','قطع اتصال كل الحسابات المنتهية وحظرها؟'), ENT_QUOTES) ?>" onsubmit="return confirm(this.dataset.question)" style="display:inline;">
                            <input type="hidden" name="form_type" value="disable_expired">
                            <input type="hidden" name="csrf" value="<?= htmlspecialchars($csrf) ?>">
                            <button type="submit" class="btn btn-sm btn-disable-expired" title="<?= panelText('Désactiver tous les comptes dont la date d\'expiration est dépassée') ?>">
                                🚫 <?= panelText('Désactiver tous les expirés') ?><?= $cnts['need_disable'] > 0 ? ' (' . $cnts['need_disable'] . ')' : '' ?>
                            </button>
                        </form>
                        <a href="?tab=add_ibo" class="btn btn-sm">⚡ + Xtream</a>
                        <a href="?tab=add_m3u" class="btn btn-secondary btn-sm">📄 + M3U</a>
                    </div>
                </div>

                <!-- Status Filter Pills Bar -->
                <?php if ($filterStatus === 'attention'): ?><p><?= panelText('Expirés & Bloqués') ?> · <a href="?tab=playlists#accounts"><?= panelText('Tous') ?></a></p><?php endif ?>
                <div class="crm-filter-pills">
                    <a href="<?= htmlspecialchars($buildFilterUrl(['status' => 'all', 'page' => 1])) ?>" class="filter-pill <?= $filterStatus === 'all' ? 'active' : '' ?>">
                        🌐 <?= panelText('Tous') ?> <span class="filter-pill-count"><?= $cnts['all'] ?></span>
                    </a>
                    <a href="<?= htmlspecialchars($buildFilterUrl(['status' => 'active', 'page' => 1])) ?>" class="filter-pill <?= $filterStatus === 'active' ? 'active' : '' ?>">
                        ✅ <?= panelText('Actifs') ?> <span class="filter-pill-count"><?= $cnts['active'] ?></span>
                    </a>
                    <a href="<?= htmlspecialchars($buildFilterUrl(['status' => 'trial', 'page' => 1])) ?>" class="filter-pill pill-warning <?= $filterStatus === 'trial' ? 'active' : '' ?>">
                        ⚡ <?= panelText('Essai 7J') ?> <span class="filter-pill-count"><?= $cnts['trial'] ?></span>
                    </a>
                    <a href="<?= htmlspecialchars($buildFilterUrl(['status' => 'expired', 'page' => 1])) ?>" class="filter-pill pill-danger <?= $filterStatus === 'expired' ? 'active' : '' ?>">
                        ⏰ <?= panelText('Expirés') ?> <span class="filter-pill-count"><?= $cnts['expired'] ?></span>
                    </a>
                    <a href="<?= htmlspecialchars($buildFilterUrl(['status' => 'blocked', 'page' => 1])) ?>" class="filter-pill pill-slate <?= $filterStatus === 'blocked' ? 'active' : '' ?>">
                        🔒 <?= panelText('Bloqués') ?> <span class="filter-pill-count"><?= $cnts['blocked'] ?></span>
                    </a>
                    <a href="<?= htmlspecialchars($buildFilterUrl(['status' => 'inactive_all', 'page' => 1])) ?>" class="filter-pill pill-danger <?= $filterStatus === 'inactive_all' ? 'active' : '' ?>">
                        ⚠️ <?= panelText('Tous Inactifs') ?> <span class="filter-pill-count"><?= $cnts['expired'] + $cnts['blocked'] + $cnts['deleted'] ?></span>
                    </a>
                    <a href="<?= htmlspecialchars($buildFilterUrl(['status' => 'deleted', 'page' => 1])) ?>" class="filter-pill pill-danger <?= $filterStatus === 'deleted' ? 'active' : '' ?>">
                        🗑️ <?= panelText('Supprimés') ?> <span class="filter-pill-count"><?= $cnts['deleted'] ?></span>
                    </a>
                </div>

                <!-- Search, Sort & Filter Controls -->
                <form method="get" class="crm-search-bar">
                    <input type="hidden" name="tab" value="playlists">
                    <input type="hidden" name="status" value="<?= htmlspecialchars($filterStatus) ?>">
                    <input type="hidden" name="page" value="1">

                    <div style="position:relative;">
                        <input type="text" name="q" value="<?= htmlspecialchars($filterSearch) ?>" placeholder="🔍 MAC, IP, clé, playlist, client ou revendeur">
                    </div>

                    <select name="platform" onchange="this.form.submit()">
                        <option value="">📺 <?= panelText('Toutes plateformes') ?></option>
                        <option value="tv" <?= $filterPlatform === 'tv' ? 'selected' : '' ?>>📺 <?= panelText('Smart TV uniquement') ?></option>
                        <option value="mobile" <?= $filterPlatform === 'mobile' ? 'selected' : '' ?>>📱 <?= panelText('Mobile uniquement') ?></option>
                    </select>

                    <?php if ($role === 'admin'): ?>
                        <select name="reseller_filter" onchange="this.form.submit()">
                            <option value="">👥 <?= panelText('Tous revendeurs') ?></option>
                            <option value="direct" <?= $filterReseller === 'direct' ? 'selected' : '' ?>>🛡️ <?= panelText('Direct Admin uniquement') ?></option>
                            <?php foreach ($resellersList as $rOpt): ?>
                                <option value="<?= (int)$rOpt['id'] ?>" <?= $filterReseller === (string)$rOpt['id'] ? 'selected' : '' ?>>
                                    👤 <?= htmlspecialchars($rOpt['name']) ?> (@<?= htmlspecialchars($rOpt['username']) ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    <?php endif; ?>

                    <select name="sort" onchange="this.form.submit()">
                        <option value="id_desc" <?= $sortBy === 'id_desc' ? 'selected' : '' ?>>🕒 <?= panelText('Tri : Plus récents') ?></option>
                        <option value="last_seen_desc" <?= $sortBy === 'last_seen_desc' ? 'selected' : '' ?>>📡 <?= panelText('Tri : Dernière connexion') ?></option>
                        <option value="expire_asc" <?= $sortBy === 'expire_asc' ? 'selected' : '' ?>>⏳ <?= panelText('Tri : Expire bientôt') ?></option>
                        <option value="expire_desc" <?= $sortBy === 'expire_desc' ? 'selected' : '' ?>>📅 <?= panelText('Tri : Expire le plus tard') ?></option>
                        <option value="status_asc" <?= $sortBy === 'status_asc' ? 'selected' : '' ?>>🛡️ <?= panelText('Tri : Statut') ?></option>
                        <option value="mac_asc" <?= $sortBy === 'mac_asc' ? 'selected' : '' ?>>🔤 <?= panelText('Tri : MAC (A → Z)') ?></option>
                        <option value="id_asc" <?= $sortBy === 'id_asc' ? 'selected' : '' ?>>📜 <?= panelText('Tri : Plus anciens') ?></option>
                    </select>

                    <select name="per_page" onchange="this.form.submit()">
                        <?php foreach ([10, 15, 25, 50, 100] as $pp): ?>
                            <option value="<?= $pp ?>" <?= $perPage === $pp ? 'selected' : '' ?>><?= $pp ?> / <?= panelText('page') ?></option>
                        <?php endforeach; ?>
                    </select>

                    <div style="display:flex; gap:6px;">
                        <button type="submit" class="btn btn-sm" style="height:40px; padding:0 16px;"><?= panelText('Filtrer') ?></button>
                        <?php if ($filterSearch !== '' || $filterPlatform !== '' || $filterReseller !== ''): ?>
                            <a href="<?= htmlspecialchars($buildFilterUrl(['q' => '', 'platform' => '', 'reseller_filter' => '', 'page' => 1])) ?>" class="btn btn-secondary btn-sm" style="height:40px; padding:0 12px;" title="<?= panelText('Réinitialiser les filtres') ?>">✖</a>
                        <?php endif; ?>
                    </div>
                </form>

                <style>
                .account-tools {display:flex;align-items:center;gap:10px;flex-wrap:wrap;margin:14px 0}
                .account-tools select,.account-tools input {width:auto;min-height:36px;padding:6px 10px}
                .account-tools input[type=number] {width:80px}
                .account-tools [hidden] {display:none}
                .crm-table input[type=checkbox] {width:18px;height:18px;min-height:0;accent-color:var(--accent);cursor:pointer}
                .crm-table tr:has(.device-check:checked) td {background:rgba(59,130,246,.13)}
                #accountActions {padding:12px;border:1px solid var(--border);border-radius:10px;background:rgba(100,130,190,.09)}
                </style>
                <form class="account-tools" method="get" aria-label="<?= panelText('Pagination des comptes') ?>">
                    <?php parse_str(substr($buildFilterUrl(['page' => null]), 1), $pageParams); ?>
                    <?php foreach ($pageParams as $key => $value): ?>
                        <input type="hidden" name="<?= htmlspecialchars($key) ?>" value="<?= htmlspecialchars($value) ?>">
                    <?php endforeach; ?>
                    <strong><?= $showFrom ?>–<?= $showTo ?> sur <?= $totalMatching ?> <?= panelText('comptes') ?></strong>
                    <?php if ($curPage > 1): ?><a class="btn btn-secondary btn-sm" href="<?= htmlspecialchars($buildFilterUrl(['page'=>$curPage-1])) ?>"><?= panelText('Précédente') ?></a><?php endif; ?>
                    <label><?= panelText('Page') ?> <input type="number" name="page" min="1" max="<?= $totalPages ?>" value="<?= $curPage ?>" required> <?= panelText('sur') ?> <?= $totalPages ?></label>
                    <button class="btn btn-secondary btn-sm"><?= panelText('Aller') ?></button>
                    <?php if ($curPage < $totalPages): ?><a class="btn btn-secondary btn-sm" href="<?= htmlspecialchars($buildFilterUrl(['page'=>$curPage+1])) ?>"><?= panelText('Suivante') ?></a><?php endif; ?>
                </form>
                <form method="post" class="account-tools" id="accountActions">
                    <input type="hidden" name="csrf" value="<?= htmlspecialchars($csrf) ?>">
                    <input type="hidden" name="form_type" value="bulk_devices">
                    <output id="selectedCount"><?= panelText('0 sélectionné') ?></output>
                    <select name="operation" required aria-label="<?= panelText('Action sur les comptes') ?>">
                        <option value=""><?= panelText('Action groupée') ?></option>
                        <option value="block"><?= panelText('Bloquer') ?></option>
                        <option value="unblock"><?= panelText('Débloquer') ?></option>
                        <?php if ($role === 'admin'): ?><option value="expiry"><?= panelText('Modifier la date d’expiration') ?></option><?php endif; ?>
                        <option value="delete"><?= panelText('Mettre à la corbeille') ?></option>
                        <option value="restore"><?= panelText('Restaurer depuis la corbeille') ?></option>
                    </select>
                    <input type="date" name="expiry" aria-label="<?= panelText('Nouvelle échéance') ?>" hidden>
                    <button class="btn btn-sm" disabled><?= panelText('Appliquer') ?></button>
                </form>
                <div class="crm-table-scroll">
                    <table class="crm-table">
                        <thead>
                            <tr>
                                <th><input id="selectPage" type="checkbox" aria-label="<?= panelText('Sélectionner les comptes de cette page') ?>"></th>
                                <th><?= panelText('Appareil & Identifiants') ?></th>
                                <th><?= panelText('Origine / Revendeur') ?></th>
                                <th><?= panelText('Statut & Échéance') ?></th>
                                <th><?= panelText('Playlists Connectées (Édition)') ?></th>
                                <th><?= panelText('Activation Rapide') ?></th>
                                <th style="text-align:right;"><?= panelText('Gestion') ?></th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($devices)): ?>
                                <tr>
                                    <td colspan="7" style="text-align:center; padding: 48px 20px; color: var(--muted);">
                                        <div style="font-size: 36px; margin-bottom: 10px;">🔎</div>
                                        <div style="font-size: 15px; font-weight: 700; color: #fff; margin-bottom: 6px;"><?= panelText('Aucun appareil trouvé dans cette catégorie') ?></div>
                                        <div style="font-size: 13px;"><?= panelText('Essayez un autre filtre ou enregistrez un nouvel utilisateur.') ?></div>
                                    </td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($devices as $d): ?>
                                    <?php
                                        $dId = (int)$d['id'];
                                        $mac = (string)$d['mac_address'];
                                        $devPlaylists = $playlistsMap[strtoupper($mac)] ?? [];
                                        $today = date('Y-m-d');
                                        $expDate = trim((string)($d['expire_date'] ?? ''));
                                        $isLifetime = ($expDate >= '2090-01-01');
                                        $rawStatus = strtolower(trim((string)($d['status'] ?? 'active')));
                                        $isDateExpired = (!$isLifetime && !empty($expDate) && $expDate < $today);

                                        $rowState = match(true) {
                                            $rawStatus === 'deleted' => 'deleted',
                                            $rawStatus === 'blocked' => 'blocked',
                                            $rawStatus === 'expired' || $isDateExpired => 'expired',
                                            (bool)$d['is_trial'] => 'trial',
                                            default => 'active',
                                        };
                                        $statusClass = match($rowState) {
                                            'deleted' => 'status-expired',
                                            'blocked' => 'status-blocked',
                                            'expired' => 'status-expired',
                                            'trial'   => 'status-trial',
                                            default   => 'status-active',
                                        };
                                        $statusLabel = match($rowState) {
                                            'deleted' => '🗑️ ' . panelText('SUPPRIMÉ'),
                                            'blocked' => '🔒 ' . panelText('BLOQUÉ'),
                                            'expired' => '⏰ ' . panelText('EXPIRÉ'),
                                            'trial'   => '⚡ ' . panelText('ESSAI 7J'),
                                            default   => ($isLifetime ? '♾️ ' . panelText('LIFETIME') : '✅ ' . panelText('ACTIF')),
                                        };

                                        $daysInfo = '';
                                        if ($isLifetime) {
                                            $daysInfo = '' . panelText('Accès permanent VIP');
                                        } elseif (!empty($expDate)) {
                                            $diffDays = (int)floor((strtotime($expDate) - strtotime($today)) / 86400);
                                            if ($diffDays > 0) {
                                                $daysInfo = $panelT("Jours restants · $diffDays","Days left · $diffDays","الأيام المتبقية · $diffDays");
                                            } elseif ($diffDays === 0) {
                                                $daysInfo = $panelT("Expire aujourd’hui","Expires today","ينتهي اليوم");
                                            } else {
                                                $daysAgo = abs($diffDays);
                                                $daysInfo = $panelT("Jours depuis expiration · $daysAgo","Days since expiry · $daysAgo","الأيام منذ الانتهاء · $daysAgo");
                                            }
                                        }

                                        $devType = strtolower($d['app_type'] ?? 'tv');
                                        $isMobileDev = ($devType === 'mobile');
                                        $devModel = !empty($d['notes']) ? htmlspecialchars($d['notes']) : '';
                                        $lastSeenTs = !empty($d['last_seen']) ? strtotime($d['last_seen']) : 0;
                                        $lastSeenText = ($lastSeenTs > 0) ? date('d/m/Y H:i', $lastSeenTs) : $panelT('Jamais','Never','أبدا');
                                    ?>
                                    <tr class="crm-row-<?= $rowState ?>">
                                        <td><input class="device-check" type="checkbox" form="accountActions" name="device_ids[]" value="<?= $dId ?>" aria-label="Sélectionner <?= htmlspecialchars($mac) ?>"></td>
                                        <td>
                                            <div class="device-cell">
                                                <div class="device-avatar <?= $isMobileDev ? 'mobile' : 'tv' ?>" title="<?= $isMobileDev ? 'Mobile Android' : 'Smart TV / Android TV' ?>">
                                                    <?= $isMobileDev ? '📱' : '📺' ?>
                                                </div>
                                                <div>
                                                    <button type="button" class="mac-copy-btn" onclick="copyMacAddress('<?= htmlspecialchars($mac, ENT_QUOTES) ?>', this)" title="<?= panelText('Cliquer pour copier l\'adresse MAC') ?>">
                                                        <span><?= htmlspecialchars($mac) ?></span>
                                                        <span style="font-size:10px; opacity:0.75;">📋</span>
                                                    </button>
                                                    <div class="device-meta-line">
                                                        <span class="mini-tag" style="color:#fcd34d; border-color:rgba(245,158,11,0.35);">🔑 <?= htmlspecialchars($d['device_key']) ?></span>
                                                        <span class="mini-tag">PIN: <?= htmlspecialchars($d['parent_control'] ?? '0000') ?></span>
                                                        <span class="mini-tag"><?= empty($d['app_version']) ? '—' : 'v'.htmlspecialchars($d['app_version']) ?></span>
                                                    </div>
                                                    <?php if (!empty($devModel)): ?>
                                                        <div style="font-size:11.5px; color:#e2e8f0; margin-top:5px; font-weight:600;">
                                                            🔹 <?= $devModel ?>
                                                        </div>
                                                    <?php endif; ?>
                                                    <div style="font-size:10.5px; color:var(--muted); margin-top:4px;">
                                                        <?= panelText('Vu le') ?> <?= $lastSeenText ?><br>
                                                        <?= panelText('Dernière IP ·') ?> <?= htmlspecialchars($d['last_ip'] ?? $panelT('Inconnue','Unknown','غير معروف')) ?>
                                                    </div>
                                                </div>
                                            </div>
                                        </td>

                                        <td>
                                            <?php if (!empty($d['reseller_name'])): ?>
                                                <div style="display:flex; align-items:center; gap:8px;">
                                                    <span style="width:28px; height:28px; border-radius:8px; background:rgba(139,92,246,0.2); border:1px solid rgba(139,92,246,0.4); display:flex; align-items:center; justify-content:center; font-size:14px;">👤</span>
                                                    <div>
                                                        <strong style="color:#d8b4fe; font-size:12.5px; display:block;"><?= htmlspecialchars($d['reseller_name']) ?></strong>
                                                        <span style="font-size:10.5px; color:var(--muted);">@<?= htmlspecialchars($d['reseller_username'] ?? '') ?></span>
                                                    </div>
                                                </div>
                                            <?php else: ?>
                                                <div style="display:flex; align-items:center; gap:8px;">
                                                    <span style="width:28px; height:28px; border-radius:8px; background:rgba(255,255,255,0.06); border:1px solid rgba(255,255,255,0.12); display:flex; align-items:center; justify-content:center; font-size:13px;">🛡️</span>
                                                    <div>
                                                        <strong style="color:#cbd5e1; font-size:12.5px; display:block;"><?= panelText('Direct Admin') ?></strong>
                                                        <span style="font-size:10.5px; color:var(--muted);"><?= panelText('Client direct') ?></span>
                                                    </div>
                                                </div>
                                            <?php endif; ?>
                                        </td>

                                        <td style="white-space:nowrap;">
                                            <span class="status-pill <?= $statusClass ?>"><?= $statusLabel ?></span>
                                            <div style="font-size:12.5px; margin-top:6px; font-weight:700; color:#fff;">
                                                <?= $isLifetime ? '2099-12-31' : htmlspecialchars($expDate) ?>
                                            </div>
                                            <div style="font-size:11px; color:<?= $rowState === 'expired' || $rowState === 'deleted' ? '#fca5a5' : 'var(--muted)' ?>; margin-top:2px;">
                                                <?= htmlspecialchars($daysInfo) ?>
                                            </div>
                                            <?php if ($rowState === 'deleted' && !empty($d['deleted_at'])): ?>
                                                <div style="font-size:10px; color:#f87171; margin-top:2px;">
                                                    <?= panelText('Suppr.') ?> <?= htmlspecialchars(date('d/m/Y', strtotime($d['deleted_at']))) ?>
                                                </div>
                                            <?php endif; ?>
                                        </td>

                                        <td>
                                            <?php if (empty($devPlaylists)): ?>
                                                <div style="color:var(--muted); font-size:11.5px; margin-bottom:6px;"><?= panelText('Aucune playlist liée') ?></div>
                                            <?php else: ?>
                                                <?php foreach ($devPlaylists as $pl): ?>
                                                    <div class="playlist-chip">
                                                        <div class="playlist-chip-info">
                                                            <div class="playlist-chip-title" title="<?= htmlspecialchars($pl['name']) ?>">
                                                                <?= (!empty($pl['is_protected']) && $pl['is_protected'] === '1') ? '🔒 ' : '' ?><?= htmlspecialchars($pl['name']) ?>
                                                            </div>
                                                            <div class="playlist-chip-sub">
                                                                <span class="type-tag <?= strtolower($pl['type']) === 'ibo' ? 'ibo' : 'm3u' ?>">
                                                                    <?= strtolower($pl['type']) === 'ibo' ? 'XTREAM' : 'M3U' ?>
                                                                </span>
                                                                <?php if (!empty($pl['username'])): ?>
                                                                    <span>@<?= htmlspecialchars($pl['username']) ?></span>
                                                                <?php endif; ?>
                                                            </div>
                                                        </div>
                                                        <div class="chip-actions">
                                                            <button type="button" class="btn btn-secondary btn-sm" title="<?= panelText('Éditer ou changer cette playlist') ?>"
                                                                    onclick='openEditPlaylistModal(<?= json_encode($pl, JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE) ?>)'>
                                                                <?= panelText('Modifier') ?>
                                                            </button>
                                                            <form method="post" data-question="<?= htmlspecialchars($panelT('Supprimer cette liste ?','Delete this playlist?','حذف هذه القائمة؟').' '.($pl['name']), ENT_QUOTES) ?>" onsubmit="return confirm(this.dataset.question)" style="display:inline;">
                                                                <input type="hidden" name="form_type" value="delete_playlist">
                                                                <input type="hidden" name="playlist_id" value="<?= (int)$pl['id'] ?>">
                                                                <input type="hidden" name="csrf" value="<?= htmlspecialchars($csrf) ?>">
                                                                <button type="submit" class="icon-btn-sm danger" title="<?= panelText('Supprimer cette playlist') ?>">✕</button>
                                                            </form>
                                                        </div>
                                                    </div>
                                                <?php endforeach; ?>
                                            <?php endif; ?>
                                            <?php if ($rowState !== 'deleted'): ?>
                                                <button type="button" class="btn-add-pl-inline" onclick="openQuickAddPlaylistModal('<?= htmlspecialchars($mac, ENT_QUOTES) ?>')">
                                                    ➕ <?= panelText('Ajouter / Changer liste') ?>
                                                </button>
                                            <?php endif; ?>
                                        </td>

                                        <td>
                                            <?php if ($rowState === 'deleted'): ?>
                                                <span style="font-size:11.5px; color:#f87171;"><?= panelText('Compte désactivé (Corbeille)') ?></span>
                                            <?php else: ?>
                                                <div style="display:flex; gap:5px; flex-wrap:wrap; max-width:170px;">
                                                    <form method="post" style="display:inline;">
                                                        <input type="hidden" name="form_type" value="activate_sub">
                                                        <input type="hidden" name="device_id" value="<?= $dId ?>">
                                                        <input type="hidden" name="sub_type" value="trial_7d">
                                                        <input type="hidden" name="csrf" value="<?= htmlspecialchars($csrf) ?>">
                                                        <button type="submit" class="btn btn-warning btn-sm" title="<?= panelText('Activer Essai 7 Jours') ?>">⚡ <?= panelText('7J') ?></button>
                                                    </form>
                                                    <form method="post" data-question="<?= htmlspecialchars($panelT('Activer un an ?','Activate for one year?','تفعيل سنة؟').' '.(($role==='reseller'?$panelT('−1 crédit','−1 credit','−1 رصيد'):'')), ENT_QUOTES) ?>" onsubmit="return confirm(this.dataset.question)" style="display:inline;">
                                                        <input type="hidden" name="form_type" value="activate_sub">
                                                        <input type="hidden" name="device_id" value="<?= $dId ?>">
                                                        <input type="hidden" name="sub_type" value="sub_1y">
                                                        <input type="hidden" name="csrf" value="<?= htmlspecialchars($csrf) ?>">
                                                        <button type="submit" class="btn btn-success btn-sm" title="<?= panelText('Activer 1 An') ?>">💎 <?= panelText('1 An') ?></button>
                                                    </form>
                                                    <form method="post" data-question="<?= htmlspecialchars($panelT('Activer à vie ?','Activate for life?','تفعيل مدى الحياة؟').' '.(($role==='reseller'?$panelT('−2 crédits','−2 credits','−2 رصيد'):'')), ENT_QUOTES) ?>" onsubmit="return confirm(this.dataset.question)" style="display:inline;">
                                                        <input type="hidden" name="form_type" value="activate_sub">
                                                        <input type="hidden" name="device_id" value="<?= $dId ?>">
                                                        <input type="hidden" name="sub_type" value="sub_lifetime">
                                                        <input type="hidden" name="csrf" value="<?= htmlspecialchars($csrf) ?>">
                                                        <button type="submit" class="btn btn-sm" title="<?= panelText('Activer Lifetime VIP') ?>">♾️</button>
                                                    </form>
                                                </div>
                                            <?php endif; ?>
                                        </td>

                                        <td style="text-align:right; white-space:nowrap;">
                                            <div style="display:inline-flex; gap:6px; align-items:center;">
                                                <?php if ($rowState === 'deleted'): ?>
                                                    <form method="post" style="display:inline;">
                                                        <input type="hidden" name="form_type" value="restore_device">
                                                        <input type="hidden" name="device_id" value="<?= $dId ?>">
                                                        <input type="hidden" name="csrf" value="<?= htmlspecialchars($csrf) ?>">
                                                        <button type="submit" class="btn btn-success btn-sm" title="<?= panelText('Restaurer cet appareil') ?>">♻️ <?= panelText('Restaurer') ?></button>
                                                    </form>
                                                    <form method="post" data-question="<?= htmlspecialchars($panelT('Supprimer définitivement cet appareil et ses listes ?','Permanently delete this device and its playlists?','حذف الجهاز وقوائمه نهائيا؟').' '.($mac), ENT_QUOTES) ?>" onsubmit="return confirm(this.dataset.question)" style="display:inline;">
                                                        <input type="hidden" name="form_type" value="purge_device">
                                                        <input type="hidden" name="device_id" value="<?= $dId ?>">
                                                        <input type="hidden" name="csrf" value="<?= htmlspecialchars($csrf) ?>">
                                                        <button type="submit" class="btn btn-danger btn-sm" title="<?= panelText('Purger définitivement') ?>">❌</button>
                                                    </form>
                                                <?php else: ?>
                                                    <button type="button" class="btn btn-secondary btn-sm" onclick='openEditModal(<?= json_encode($d, JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE) ?>)' title="<?= panelText('Modifier l\'appareil') ?>">
                                                        ✏️
                                                    </button>
                                                    <form method="post" style="display:inline;">
                                                        <input type="hidden" name="form_type" value="activate_sub">
                                                        <input type="hidden" name="device_id" value="<?= $dId ?>">
                                                        <input type="hidden" name="sub_type" value="toggle_status">
                                                        <input type="hidden" name="csrf" value="<?= htmlspecialchars($csrf) ?>">
                                                        <button type="submit" class="btn btn-secondary btn-sm" title="<?= $rawStatus === 'blocked' ? 'Débloquer ce compte' : 'Bloquer ce compte' ?>">
                                                            <?= $rawStatus === 'blocked' ? '🔓' : '🔒' ?>
                                                        </button>
                                                    </form>
                                                    <form method="post" data-question="<?= htmlspecialchars($panelT('Mettre ce compte à la corbeille et le déconnecter ?','Move this account to trash and disconnect it?','نقل الحساب للمهملات وقطع اتصاله؟').' '.($mac), ENT_QUOTES) ?>" onsubmit="return confirm(this.dataset.question)" style="display:inline;">
                                                        <input type="hidden" name="form_type" value="delete_device">
                                                        <input type="hidden" name="device_id" value="<?= $dId ?>">
                                                        <input type="hidden" name="csrf" value="<?= htmlspecialchars($csrf) ?>">
                                                        <button type="submit" class="btn btn-danger btn-sm" title="<?= panelText('Supprimer (Corbeille)') ?>">🗑️</button>
                                                    </form>
                                                <?php endif; ?>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>

                <script>
                (() => {
                    const form = document.getElementById('accountActions');
                    const boxes = [...document.querySelectorAll('.device-check')];
                    const page = document.getElementById('selectPage');
                    const operation = form.elements.operation;
                    const expiry = form.elements.expiry;
                    function refresh() {
                        const count = boxes.filter(box => box.checked).length;
                        page.checked = count > 0 && count === boxes.length;
                        page.indeterminate = count > 0 && count < boxes.length;
                        document.getElementById('selectedCount').textContent = count + <?= json_encode($panelT(' sélectionné(s)',' selected',' محدد')) ?>;
                        form.querySelector('button').disabled = !count;
                        expiry.required = operation.value === 'expiry';
                        expiry.hidden = !expiry.required;
                    }
                    page.onchange = () => {
                        boxes.forEach(box => box.checked = page.checked);
                        refresh();
                    };
                    boxes.forEach(box => box.onchange = refresh);
                    operation.onchange = refresh;
                    form.onsubmit = () => confirm(operation.selectedOptions[0].text +
                        (expiry.required ? ' · ' + expiry.value : '') + ' · ' +
                        boxes.filter(box => box.checked).length + <?= json_encode(' '.panelText('comptes').' ?') ?>);
                    refresh();
                })();
                </script>
                <!-- Pagination Footer -->
                <div class="crm-pagination">
                    <div class="pagination-info">
                        <?= panelText('Affichage de') ?> <strong><?= $showFrom ?></strong> à <strong><?= $showTo ?></strong> <?= panelText('sur') ?> <strong><?= $totalMatching ?></strong> <?= panelText('appareil') ?>
                        <span style="opacity:0.65;">(<?= panelText('Page') ?> <?= $curPage ?> / <?= $totalPages ?>)</span>
                    </div>

                    <?php if ($totalPages > 1): ?>
                        <div class="pagination-pages">
                            <a href="<?= htmlspecialchars($buildFilterUrl(['page' => 1])) ?>" class="page-btn <?= $curPage <= 1 ? 'disabled' : '' ?>" title="<?= panelText('Première page') ?>">«</a>
                            <a href="<?= htmlspecialchars($buildFilterUrl(['page' => max(1, $curPage - 1)])) ?>" class="page-btn <?= $curPage <= 1 ? 'disabled' : '' ?>" title="<?= panelText('Précédente') ?>">‹</a>

                            <?php
                                $startPage = max(1, $curPage - 2);
                                $endPage = min($totalPages, $curPage + 2);
                                if ($startPage > 1) {
                                    echo '<a href="' . htmlspecialchars($buildFilterUrl(['page' => 1])) . '" class="page-btn">1</a>';
                                    if ($startPage > 2) echo '<span style="color:var(--muted); padding:0 4px;">…</span>';
                                }
                                for ($pIdx = $startPage; $pIdx <= $endPage; $pIdx++) {
                                    $act = ($pIdx === $curPage) ? 'active' : '';
                                    echo '<a href="' . htmlspecialchars($buildFilterUrl(['page' => $pIdx])) . '" class="page-btn ' . $act . '">' . $pIdx . '</a>';
                                }
                                if ($endPage < $totalPages) {
                                    if ($endPage < $totalPages - 1) echo '<span style="color:var(--muted); padding:0 4px;">…</span>';
                                    echo '<a href="' . htmlspecialchars($buildFilterUrl(['page' => $totalPages])) . '" class="page-btn">' . $totalPages . '</a>';
                                }
                            ?>

                            <a href="<?= htmlspecialchars($buildFilterUrl(['page' => min($totalPages, $curPage + 1)])) ?>" class="page-btn <?= $curPage >= $totalPages ? 'disabled' : '' ?>" title="<?= panelText('Suivante') ?>">›</a>
                            <a href="<?= htmlspecialchars($buildFilterUrl(['page' => $totalPages])) ?>" class="page-btn <?= $curPage >= $totalPages ? 'disabled' : '' ?>" title="<?= panelText('Dernière page') ?>">»</a>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Edit Device Modal -->
            <div id="editModal" class="modal">
                <div class="modal-content">
                    <button type="button" class="modal-close" onclick="closeEditModal()">&times;</button>
                    <h2 style="margin-bottom: 18px;">✏️ <?= panelText('Modifier l\'Appareil & Licence') ?></h2>
                    <form method="post">
                        <input type="hidden" name="form_type" value="edit_device">
                        <input type="hidden" name="csrf" value="<?= htmlspecialchars($csrf) ?>">
                        <input type="hidden" id="edit_device_id" name="device_id" value="">

                        <div class="form-group">
                            <label><?= panelText('Adresse MAC') ?></label>
                            <input type="text" id="edit_mac_address" disabled style="opacity: 0.7;">
                        </div>

                        <div class="grid-2" style="grid-template-columns: 1fr 1fr; gap:12px;">
                            <div class="form-group">
                                <label for="edit_device_key"><?= panelText('Device Key') ?></label>
                                <input type="text" id="edit_device_key" name="device_key" required>
                            </div>
                            <div class="form-group">
                                <label for="edit_parent_control"><?= panelText('Code Parental PIN') ?></label>
                                <input type="text" id="edit_parent_control" name="parent_control" maxlength="4" value="0000">
                            </div>
                        </div>

                        <div class="grid-2" style="grid-template-columns: 1fr 1fr; gap:12px;">
                            <div class="form-group">
                                <label for="edit_expire_date"><?= panelText('Date d\'Expiration') ?></label>
                                <input type="date" id="edit_expire_date" name="expire_date" required>
                            </div>
                            <div class="form-group">
                                <label for="edit_status"><?= panelText('Statut du Compte') ?></label>
                                <select id="edit_status" name="status">
                                    <option value="active">✅ <?= panelText('Actif') ?></option>
                                    <option value="expired">⏰ <?= panelText('Expiré (Désactivé)') ?></option>
                                    <option value="blocked">🔒 <?= panelText('Bloqué / Suspendu') ?></option>
                                    <option value="deleted">🗑️ <?= panelText('Supprimé (Corbeille)') ?></option>
                                </select>
                            </div>
                        </div>

                        <div class="form-group">
                            <label for="edit_notes"><?= panelText('Notes / Modèle / Info Client') ?></label>
                            <textarea id="edit_notes" name="notes" rows="2" placeholder="<?= panelText('Nom client, téléphone, modèle TV...') ?>"></textarea>
                        </div>

                        <button type="submit" class="btn" style="width:100%; margin-top:8px;">💾 <?= panelText('Enregistrer les Modifications') ?></button>
                    </form>
                </div>
            </div>

            <!-- Edit Playlist Modal -->
            <div id="editPlaylistModal" class="modal">
                <div class="modal-content" style="max-width: 580px;">
                    <button type="button" class="modal-close" onclick="closeEditPlaylistModal()">&times;</button>
                    <h2 style="margin-bottom: 6px;">✏️ <?= panelText('Éditer / Changer la Playlist') ?></h2>
                    <p style="font-size:12.5px; color:var(--muted); margin-bottom:18px;">
                        <?= panelText('Modifiez le serveur DNS, les identifiants Xtream, le lien M3U ou importez un nouveau fichier .m3u.') ?>
                    </p>
                    <form method="post" enctype="multipart/form-data">
                        <input type="hidden" name="form_type" value="edit_playlist">
                        <input type="hidden" name="csrf" value="<?= htmlspecialchars($csrf) ?>">
                        <input type="hidden" id="ep_id" name="playlist_id" value="">

                        <div class="grid-2" style="grid-template-columns: 1.4fr 1fr; gap:12px;">
                            <div class="form-group">
                                <label for="ep_name"><?= panelText('Nom de la Playlist') ?></label>
                                <input type="text" id="ep_name" name="playlist_name" required>
                            </div>
                            <div class="form-group">
                                <label for="ep_type"><?= panelText('Format / Type') ?></label>
                                <select id="ep_type" name="playlist_type" onchange="togglePlaylistEditorType('ep')">
                                    <option value="ibo">⚡ Xtream Codes API</option>
                                    <option value="m3u">📄 <?= panelText('Lien ou Fichier M3U') ?></option>
                                </select>
                            </div>
                        </div>

                        <!-- Xtream Fields -->
                        <div id="ep_xtream_fields">
                            <div class="form-group">
                                <label for="ep_dns_id"><?= panelText('Serveur DNS Enregistré (Optionnel)') ?></label>
                                <select id="ep_dns_id" name="playlist_dns_id" onchange="syncDnsUrlFromSelect('ep')">
                                    <option value="0">-- <?= panelText('URL Serveur personnalisée ci-dessous --') ?></option>
                                    <?php foreach ($dnsList as $dnsItem): ?>
                                        <option value="<?= (int)$dnsItem['id'] ?>" data-url="<?= htmlspecialchars($dnsItem['url']) ?>">
                                            <?= htmlspecialchars($dnsItem['name']) ?> (<?= htmlspecialchars($dnsItem['url']) ?>)
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="form-group">
                                <label for="ep_server_url"><?= panelText('URL du Serveur / DNS Xtream') ?></label>
                                <input type="url" id="ep_server_url" oninput="document.getElementById('ep_dns_id').value='0'" name="playlist_server_url" placeholder="http://serveur.com:8080">
                            </div>
                            <div class="grid-2" style="grid-template-columns: 1fr 1fr; gap:12px;">
                                <div class="form-group">
                                    <label for="ep_username"><?= panelText('Identifiant (Username)') ?></label>
                                    <input type="text" id="ep_username" name="playlist_username" placeholder="<?= panelText('Username') ?>">
                                </div>
                                <div class="form-group">
                                    <label for="ep_password"><?= panelText('Mot de passe (Password)') ?></label>
                                    <input type="text" id="ep_password" name="playlist_password" placeholder="<?= panelText('Password') ?>">
                                </div>
                            </div>
                        </div>

                        <!-- M3U Fields -->
                        <div id="ep_m3u_fields" style="display:none;">
                            <div class="form-group">
                                <label for="ep_url"><?= panelText('Lien M3U / M3U Plus') ?></label>
                                <input type="url" id="ep_url" name="playlist_url" placeholder="http://serveur.com/get.php?...">
                            </div>
                            <div class="form-group" style="padding:12px; background:rgba(255,255,255,0.03); border:1px dashed rgba(139,92,246,0.4); border-radius:10px;">
                                <label for="ep_file" style="margin-bottom:6px;"><?= panelText('Ou remplacer par un fichier .m3u local (Optionnel)') ?></label>
                                <input type="file" id="ep_file" name="playlist_file" accept=".m3u,.m3u8,.txt" style="padding:8px;">
                            </div>
                        </div>

                        <div class="form-group" style="display:flex; align-items:center; gap:10px;">
                            <input type="checkbox" id="ep_is_protected" name="playlist_is_protected" value="1" style="width:18px; height:18px; min-height:auto;">
                            <label for="ep_is_protected" style="margin:0; cursor:pointer;">🔒 <?= panelText('Protéger cette playlist par code parental') ?></label>
                        </div>

                        <button type="submit" class="btn" style="width:100%; padding:13px; font-weight:800;">
                            💾 <?= panelText('Sauvegarder la Playlist') ?>
                        </button>
                    </form>
                </div>
            </div>

            <!-- Quick Add Playlist Modal -->
            <div id="quickAddPlaylistModal" class="modal">
                <div class="modal-content" style="max-width: 580px;">
                    <button type="button" class="modal-close" onclick="closeQuickAddPlaylistModal()">&times;</button>
                    <h2 style="margin-bottom: 6px;">➕ <?= panelText('Ajouter une Playlist sur l\'Appareil') ?></h2>
                    <p style="font-size:12.5px; color:var(--muted); margin-bottom:18px;">
                        <?= panelText('Liez instantanément un nouvel abonnement Xtream ou M3U à l\'adresse MAC sélectionnée.') ?>
                    </p>
                    <form method="post" enctype="multipart/form-data">
                        <input type="hidden" name="form_type" value="quick_add_playlist">
                        <input type="hidden" name="csrf" value="<?= htmlspecialchars($csrf) ?>">

                        <div class="form-group">
                            <label for="qa_mac"><?= panelText('Adresse MAC cible') ?></label>
                            <input type="text" id="qa_mac" name="target_mac" readonly style="font-family:'JetBrains Mono', monospace; color:#c4b5fd; font-weight:700;">
                        </div>

                        <div class="grid-2" style="grid-template-columns: 1.4fr 1fr; gap:12px;">
                            <div class="form-group">
                                <label for="qa_name"><?= panelText('Nom de la Playlist') ?></label>
                                <input type="text" id="qa_name" name="playlist_name" value="VIP IPTV" required>
                            </div>
                            <div class="form-group">
                                <label for="qa_type"><?= panelText('Format / Type') ?></label>
                                <select id="qa_type" name="playlist_type" onchange="togglePlaylistEditorType('qa')">
                                    <option value="ibo">⚡ Xtream Codes API</option>
                                    <option value="m3u">📄 <?= panelText('Lien ou Fichier M3U') ?></option>
                                </select>
                            </div>
                        </div>

                        <div id="qa_xtream_fields">
                            <div class="form-group">
                                <label for="qa_dns_id"><?= panelText('Serveur DNS Enregistré') ?></label>
                                <select id="qa_dns_id" name="playlist_dns_id" onchange="syncDnsUrlFromSelect('qa')">
                                    <option value="0">-- <?= panelText('Saisir URL personnalisée ci-dessous --') ?></option>
                                    <?php foreach ($dnsList as $dnsItem): ?>
                                        <option value="<?= (int)$dnsItem['id'] ?>" data-url="<?= htmlspecialchars($dnsItem['url']) ?>">
                                            <?= htmlspecialchars($dnsItem['name']) ?> (<?= htmlspecialchars($dnsItem['url']) ?>)
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="form-group">
                                <label for="qa_server_url"><?= panelText('URL du Serveur Xtream') ?></label>
                                <input type="url" id="qa_server_url" name="playlist_server_url" placeholder="http://serveur.com:8080">
                            </div>
                            <div class="grid-2" style="grid-template-columns: 1fr 1fr; gap:12px;">
                                <div class="form-group">
                                    <label for="qa_username"><?= panelText('Identifiant') ?></label>
                                    <input type="text" id="qa_username" name="playlist_username" placeholder="<?= panelText('Username') ?>">
                                </div>
                                <div class="form-group">
                                    <label for="qa_password"><?= panelText('Mot de passe') ?></label>
                                    <input type="text" id="qa_password" name="playlist_password" placeholder="<?= panelText('Password') ?>">
                                </div>
                            </div>
                        </div>

                        <div id="qa_m3u_fields" style="display:none;">
                            <div class="form-group">
                                <label for="qa_url"><?= panelText('Lien URL M3U / M3U8') ?></label>
                                <input type="url" id="qa_url" name="playlist_url" placeholder="http://serveur.com/get.php?...">
                            </div>
                            <div class="form-group" style="padding:12px; background:rgba(255,255,255,0.03); border:1px dashed rgba(139,92,246,0.4); border-radius:10px;">
                                <label for="qa_file" style="margin-bottom:6px;"><?= panelText('Ou Uploader un Fichier .m3u') ?></label>
                                <input type="file" id="qa_file" name="playlist_file" accept=".m3u,.m3u8,.txt" style="padding:8px;">
                            </div>
                        </div>

                        <div class="form-group" style="display:flex; align-items:center; gap:10px;">
                            <input type="checkbox" id="qa_is_protected" name="playlist_is_protected" value="1" style="width:18px; height:18px; min-height:auto;">
                            <label for="qa_is_protected" style="margin:0; cursor:pointer;">🔒 <?= panelText('Protéger par code parental') ?></label>
                        </div>

                        <button type="submit" class="btn" style="width:100%; padding:13px; font-weight:800;">
                            🚀 <?= panelText('Envoyer la Playlist vers l\'Appareil') ?>
                        </button>
                    </form>
                </div>
            </div>

        <?php elseif ($activeTab === 'add_ibo'): ?>
            <!-- Add Xtream Codes User Form -->
            <div class="card" style="max-width: 680px; margin: 0 auto;">
                <h2>⚡ <?= panelText('Register Xtream Codes User (Player API)') ?></h2>
                <p style="color:var(--muted); font-size:13px; margin-bottom: 20px;">
                    <?= panelText('Integrate high-speed Xtream Codes credentials directly. The application uses official') ?> <code style="color:var(--accent);">player_api.php</code> <?= panelText('for fast on-demand streaming.') ?>
                </p>

                <form method="post">
                    <input type="hidden" name="form_type" value="ibo">
                    <input type="hidden" name="csrf" value="<?= htmlspecialchars($csrf) ?>">

                    <div class="form-group">
                        <label for="mac"><?= panelText('Device MAC Address') ?></label>
                        <input type="text" id="mac" name="mac" placeholder="00:1A:79:XX:XX:XX" required autofocus>
                    </div>

                    <div class="form-group">
                        <label for="dns_id"><?= panelText('Target Server DNS Portal') ?></label>
                        <select id="dns_id" name="dns_id" required>
                            <?php foreach (DB::getAllDns() as $d): ?>
                                <option value="<?= $d['id'] ?>"><?= htmlspecialchars($d['name']) ?> (<?= htmlspecialchars($d['url']) ?>)</option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="grid-2">
                        <div class="form-group">
                            <label for="username"><?= panelText('Xtream Username') ?></label>
                            <input type="text" id="username" name="username" placeholder="<?= panelText('Username') ?>" required>
                        </div>

                        <div class="form-group">
                            <label for="password"><?= panelText('Xtream Password') ?></label>
                            <input type="text" id="password" name="password" placeholder="<?= panelText('Password') ?>" required>
                        </div>
                    </div>

                    <button type="submit" class="btn" style="width:100%; padding:12px; margin-top:8px;"><?= panelText('Register & Link to Device') ?></button>
                </form>
            </div>

        <?php elseif ($activeTab === 'add_m3u'): ?>
            <!-- Add M3U Playlist User -->
            <div class="card" style="max-width: 680px; margin: 0 auto;">
                <h2>📄 <?= panelText('Register Standard M3U Playlist') ?></h2>
                <p style="color:var(--muted); font-size:13px; margin-bottom: 20px;">
                    <?= panelText('Link a raw M3U / M3U8 playlist URL to an existing or new device.') ?>
                </p>

                <form method="post" enctype="multipart/form-data">
                    <input type="hidden" name="form_type" value="m3u">
                    <input type="hidden" name="csrf" value="<?= htmlspecialchars($csrf) ?>">

                    <div class="form-group">
                        <label for="mac_address"><?= panelText('Device MAC Address') ?></label>
                        <input type="text" id="mac_address" name="mac_address" placeholder="00:1A:79:XX:XX:XX" required>
                    </div>

                    <div class="form-group">
                        <label for="m3u_name"><?= panelText('Playlist Name') ?></label>
                        <input type="text" id="m3u_name" name="m3u_name" placeholder="e.g. VIP Sports &amp; Cinema" required>
                    </div>

                    <div class="form-group">
                        <label for="m3u"><?= panelText('Option 1: Playlist URL (M3U or M3U Plus)') ?></label>
                        <input type="url" id="m3u" name="m3u" placeholder="https://provider.com/get.php?...">
                    </div>

                    <div class="form-group" style="padding:14px; background:rgba(255,255,255,0.03); border:1px dashed var(--border); border-radius:8px;">
                        <label for="m3u_file" style="display:block; margin-bottom:6px; font-weight:700;"><?= panelText('Option 2: OU Uploader un Fichier M3U local') ?></label>
                        <input type="file" id="m3u_file" name="m3u_file" accept=".m3u,.m3u8,.txt">
                    </div>

                    <button type="submit" class="btn" style="width:100%; padding:12px; margin-top:8px;"><?= panelText('Save M3U Playlist') ?></button>
                </form>
            </div>

        <?php elseif ($activeTab === 'resellers' && $role === 'admin'): ?>
            <!-- Reseller Management (Admin Only) -->
            <div class="grid-2">
                <!-- Add Reseller Form -->
                <div class="card">
                    <h2>➕ <?= panelText('Create New Reseller') ?></h2>
                    <form method="post">
                        <input type="hidden" name="form_type" value="add_reseller">
                        <input type="hidden" name="csrf" value="<?= htmlspecialchars($csrf) ?>">

                        <div class="form-group">
                            <label for="reseller_username"><?= panelText('Reseller Login Username') ?></label>
                            <input type="text" id="reseller_username" name="reseller_username" required placeholder="e.g. iptv_reseller1">
                        </div>

                        <div class="form-group">
                            <label for="reseller_name"><?= panelText('Display / Business Name') ?></label>
                            <input type="text" id="reseller_name" name="reseller_name" required placeholder="e.g. Star IPTV Reseller">
                        </div>

                        <div class="form-group">
                            <label for="reseller_password"><?= panelText('Reseller Password') ?></label>
                            <input type="password" id="reseller_password" name="reseller_password" required placeholder="••••••••">
                        </div>

                        <div class="form-group">
                            <label for="reseller_credits"><?= panelText('Initial Activation Credits') ?></label>
                            <input type="number" id="reseller_credits" name="reseller_credits" value="20" min="0">
                        </div>

                        <button type="submit" class="btn" style="width:100%;"><?= panelText('Create Reseller') ?></button>
                    </form>
                </div>

                <!-- Resellers List -->
                <div class="card">
                    <h2>👥 <?= panelText('Active Resellers (') ?><?= count($resellersList) ?>)</h2>
                    <div class="table-wrapper">
                        <table>
                            <thead>
                                <tr>
                                    <th><?= panelText('Username') ?></th>
                                    <th><?= panelText('Credits') ?></th>
                                    <th><?= panelText('Status') ?></th>
                                    <th><?= panelText('Action') ?></th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($resellersList)): ?>
                                    <tr>
                                        <td colspan="4" style="text-align:center; padding:20px; color:var(--muted);"><?= panelText('No resellers created yet.') ?></td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($resellersList as $r): ?>
                                        <tr>
                                            <td>
                                                <strong><?= htmlspecialchars($r['username']) ?></strong>
                                                <div style="font-size:11px; color:var(--muted);"><?= htmlspecialchars($r['name']) ?></div>
                                            </td>
                                            <td><span class="key-badge"><?= (int)$r['credits'] ?> Cr</span></td>
                                            <td>
                                                <span class="status-pill <?= $r['status'] === 'active' ? 'status-active' : 'status-blocked' ?>">
                                                    <?= htmlspecialchars($r['status']) ?>
                                                </span>
                                            </td>
                                            <td>
                                                <form method="post" data-question="<?= htmlspecialchars($panelT('Supprimer ce revendeur ?','Delete reseller?','حذف الموزع؟').' '.($r['username']), ENT_QUOTES) ?>" onsubmit="return confirm(this.dataset.question)" style="display:inline;">
                                                    <input type="hidden" name="form_type" value="delete_reseller">
                                                    <input type="hidden" name="reseller_id" value="<?= $r['id'] ?>">
                                                    <input type="hidden" name="csrf" value="<?= htmlspecialchars($csrf) ?>">
                                                    <button type="submit" class="btn btn-danger btn-sm"><?= panelText('Delete') ?></button>
                                                </form>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

        <?php elseif ($activeTab === 'dns' && $role === 'admin'): ?>
            <!-- DNS Portals (Admin Only) -->
            <div class="grid-2">
                <div class="card">
                    <h2>➕ <?= panelText('Add DNS Portal') ?></h2>
                    <form method="post">
                        <input type="hidden" name="form_type" value="add_dns">
                        <input type="hidden" name="csrf" value="<?= htmlspecialchars($csrf) ?>">

                        <div class="form-group">
                            <label for="dns_name"><?= panelText('Portal Display Name') ?></label>
                            <input type="text" id="dns_name" name="dns_name" placeholder="e.g. Dreamania 4K VIP" required>
                        </div>

                        <div class="form-group">
                            <label for="dns_url"><?= panelText('Server Base URL') ?></label>
                            <input type="text" id="dns_url" name="dns_url" placeholder="http://domain.com:8080" required>
                        </div>

                        <button type="submit" class="btn" style="width:100%;"><?= panelText('Save DNS Portal') ?></button>
                    </form>
                </div>

                <div class="card">
                    <h2>🌐 <?= panelText('Registered DNS Portals') ?></h2>
                    <div class="table-wrapper">
                        <table>
                            <thead>
                                <tr>
                                    <th><?= panelText('Name') ?></th>
                                    <th>URL</th>
                                    <th><?= panelText('Action') ?></th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($dnsList as $dns): ?>
                                    <tr>
                                        <td><strong><?= htmlspecialchars($dns['name']) ?></strong></td>
                                        <td><code><?= htmlspecialchars($dns['url']) ?></code></td>
                                        <td>
                                            <form method="post" data-question="<?= htmlspecialchars($panelT('Retirer ce serveur DNS ?','Remove DNS server?','إزالة خادم DNS؟'), ENT_QUOTES) ?>" onsubmit="return confirm(this.dataset.question)">
                                                <input type="hidden" name="form_type" value="delete_dns">
                                                <input type="hidden" name="dns_id" value="<?= $dns['id'] ?>">
                                                <input type="hidden" name="csrf" value="<?= htmlspecialchars($csrf) ?>">
                                                <button type="submit" class="btn btn-danger btn-sm"><?= panelText('Delete') ?></button>
                                            </form>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

        <?php elseif ($activeTab === 'lines' && $role === 'admin'): ?>
            <!-- Line Activity Tracker -->
            <div class="card">
                <h2><?= panelText('Activité des appareils ·') ?> <?= $lineCount ?> <?= panelText('lignes') ?></h2>
                <form method="get"><input type="hidden" name="tab" value="lines">
                    <label><?= panelText('Trier par') ?> <select name="line_sort">
                    <?php foreach (['recent'=>$panelT('Plus récentes','Newest','الأحدث'),'old'=>$panelT('Plus anciennes','Oldest','الأقدم'),'ip'=>$panelT('Adresse IP','IP address','عنوان IP'),'mac'=>panelText('Adresse MAC')] as $key=>$label): ?>
                    <option value="<?= $key ?>" <?= $key === $lineSort ? 'selected' : '' ?>><?= $label ?></option>
                    <?php endforeach; ?></select></label><button class="btn btn-sm"><?= panelText('Trier') ?></button>
                </form>
                <form method="post">
                <input type="hidden" name="csrf" value="<?= htmlspecialchars($csrf) ?>">
                <input type="hidden" name="form_type" value="bulk_lines">
                <label><?= panelText('Nouvelle IP des lignes sélectionnées') ?> <input name="new_ip" placeholder="<?= panelText('IPv4 ou IPv6') ?>"></label>
                <button class="btn btn-sm" name="line_operation" value="edit"><?= panelText('Modifier la sélection') ?></button>
                <button class="btn btn-danger btn-sm" name="line_operation" value="delete" data-question="<?= htmlspecialchars($panelT('Supprimer les lignes sélectionnées de l’historique ?','Delete selected history entries?','حذف السجلات المحددة؟'), ENT_QUOTES) ?>" onclick="return confirm(this.dataset.question)"><?= panelText('Supprimer la sélection') ?></button>
                <div class="table-wrapper">
                    <table>
                        <thead>
                            <tr>
                                <th><input type="checkbox" aria-label="<?= panelText('Sélectionner toute la page') ?>" onchange="this.form.querySelectorAll('[name=&quot;line_ids[]&quot;]').forEach(box => box.checked = this.checked)"></th>
                                <th><?= panelText('MAC Address') ?></th>
                                <th><?= panelText('Action / Stream') ?></th>
                                <th><?= panelText('Client IP') ?></th>
                                <th><?= panelText('User Agent') ?></th>
                                <th><?= panelText('Timestamp') ?></th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($recentLines)): ?>
                                <tr>
                                    <td colspan="5" style="text-align:center; padding:24px; color:var(--muted);"><?= panelText('No recent line activity tracked yet.') ?></td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($recentLines as $line): ?>
                                    <tr><td><input type="checkbox" name="line_ids[]" value="<?= (int)$line['id'] ?>" aria-label="Sélectionner la ligne <?= (int)$line['id'] ?>"></td>
                                        <td><span class="mac-badge"><?= htmlspecialchars($line['mac_address']) ?></span></td>
                                        <td><span class="status-pill status-active"><?= htmlspecialchars($line['stream_type'] ?: 'Handshake') ?></span></td>
                                        <td><code><?= htmlspecialchars($line['ip_address'] ?? 'N/A') ?></code></td>
                                        <td style="font-size:11px; max-width:200px; overflow:hidden; text-overflow:ellipsis; white-space:nowrap;"><?= htmlspecialchars($line['user_agent'] ?? '') ?></td>
                                        <td style="font-size:11px; color:var(--muted);"><?= htmlspecialchars($line['last_active']) ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
                </form>
                <nav aria-label="<?= panelText('Pagination des adresses IP') ?>">
                    <?php $pageUrl = '?tab=lines&amp;line_sort=' . rawurlencode($lineSort) . '&amp;line_page='; ?>
                    <?php if ($linePage > 1): ?><a href="<?= $pageUrl . ($linePage - 1) ?>"><?= panelText('Précédente') ?></a><?php endif; ?>
                    Page <?= $linePage ?> sur <?= $linePages ?>
                    <?php if ($linePage < $linePages): ?><a href="<?= $pageUrl . ($linePage + 1) ?>"><?= panelText('Suivante') ?></a><?php endif; ?>
                </nav>
            </div>
        <?php elseif ($activeTab === 'orders' && $role === 'admin'): ?>
            <!-- Orders & Activations Management -->
            <div class="card">
                <?php require_once __DIR__ . '/activation-mail.php'; ?>
                <?php if (!ActivationMail::configured()): ?>
                    <p role="status"><?= panelText('Alertes e-mail inactives. Configurez le destinataire, l’expéditeur vérifié et la clé Resend sur le serveur.') ?></p>
                <?php else: ?>
                    <form method="post">
                        <input type="hidden" name="csrf" value="<?= htmlspecialchars($csrf) ?>">
                        <input type="hidden" name="form_type" value="test_activation_email">
                        <button class="btn btn-secondary btn-sm"><?= panelText('Envoyer un e-mail de test') ?></button>
                    </form>
                <?php endif; ?>
                <h2>
                    <span>💰 <?= panelText('Orders & Activations (') ?><?= count($ordersList) ?> total, <?= $pendingOrdersCount ?> <?= panelText('pending)') ?></span>
                    <div style="font-size: 13px; font-weight: normal; display: flex; gap: 8px;">
                        <a href="?tab=orders" class="btn btn-sm btn-secondary"><?= panelText('All (') ?><?= count($ordersList) ?>)</a>
                        <a href="?tab=orders&status=pending" class="btn btn-sm" style="background:#f59e0b; color:#000;"><?= panelText('Pending (') ?><?= $pendingOrdersCount ?>)</a>
                    </div>
                </h2>

                <?php
                    $filterStatus = $_GET['status'] ?? '';
                    $displayOrders = $ordersList;
                    if ((int)($_GET['order_id'] ?? 0) > 0) {
                        $displayOrders = array_filter($displayOrders, fn($o) => (int)$o['id'] === (int)$_GET['order_id']);
                    }
                    if ($filterStatus === 'pending') {
                        $displayOrders = array_filter($displayOrders, fn($o) => $o['status'] === 'pending');
                    }
                    if ($filterSearch !== '') {
                        $compact = static fn($mac) => strtolower(str_replace([':', '.', '-', ' '], '', (string)$mac));
                        $needle = $compact($filterSearch);
                        $displayOrders = array_filter($displayOrders, fn($o) => $needle !== '' && str_contains($compact($o['mac_address']), $needle));
                    }
                ?>

                <div class="table-wrapper">
                    <table>
                        <thead>
                            <tr>
                                <th><?= panelText('Order ID') ?></th>
                                <th><?= panelText('Type') ?></th>
                                <th><?= panelText('Target / Customer') ?></th>
                                <th><?= panelText('Plan / Credits') ?></th>
                                <th><?= panelText('Amount') ?></th>
                                <th><?= panelText('Payment Method') ?></th>
                                <th><?= panelText('Reference / Proof') ?></th>
                                <th><?= panelText('Status') ?></th>
                                <th style="text-align: right;"><?= panelText('Action') ?></th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($displayOrders)): ?>
                                <tr>
                                    <td colspan="9" style="text-align:center; padding:30px; color:var(--muted);">
                                        <?= panelText('No orders found matching criteria.') ?>
                                    </td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($displayOrders as $ord): ?>
                                    <tr>
                                        <td>
                                            <strong>#<?= (int)$ord['id'] ?></strong>
                                            <div style="font-size:11px; color:var(--muted);"><?= htmlspecialchars(substr($ord['created_at'], 0, 16)) ?></div>
                                        </td>
                                        <td>
                                            <?php if ($ord['order_type'] === 'client'): ?>
                                                <span class="status-pill status-active">📺 <?= panelText('End-User TV') ?></span>
                                            <?php else: ?>
                                                <span class="status-pill status-trial">⚡ <?= panelText('Reseller Pack') ?></span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <?php if ($ord['order_type'] === 'client'): ?>
                                                <span class="mac-badge"><?= htmlspecialchars($ord['mac_address'] ?? '') ?></span>
                                                <?php if (!empty($ord['customer_name'])): ?>
                                                    <div style="font-size:12px; margin-top:2px;">
                                                        <?= htmlspecialchars($ord['customer_name']) ?>
                                                        <?= !empty($ord['customer_phone']) ? ' (' . htmlspecialchars($ord['customer_phone']) . ')' : '' ?>
                                                    </div>
                                                <?php endif; ?>
                                            <?php else: ?>
                                                <strong><?= htmlspecialchars($ord['reseller_name'] ?: ($ord['reseller_username'] ?? 'Reseller #' . $ord['reseller_id'])) ?></strong>
                                                <div style="font-size:11px; color:var(--muted);"><?= panelText('User:') ?> <?= htmlspecialchars($ord['reseller_username'] ?? '') ?></div>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <?php if ($ord['order_type'] === 'client'): ?>
                                                <strong><?= $ord['plan'] === 'sub_lifetime' ? '⭐ Lifetime VIP' : '1 Year Activation' ?></strong>
                                            <?php else: ?>
                                                <strong style="color:#fbbf24;">+<?= (int)$ord['credits'] ?> <?= panelText('Credits (Years)') ?></strong>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <strong style="color:var(--accent);"><?= htmlspecialchars((string)$ord['amount_dh']) ?> DH</strong>
                                        </td>
                                        <td>
                                            <span style="text-transform:uppercase; font-size:11px; font-weight:700; padding:2px 6px; border-radius:4px; background:rgba(255,255,255,0.06);">
                                                <?= htmlspecialchars($ord['payment_method']) ?>
                                            </span>
                                            <?php if (!empty($ord['transaction_ref'])): ?>
                                                <div style="font-size:11px; color:var(--muted); font-family:monospace; margin-top:2px;">
                                                    Ref: <?= htmlspecialchars($ord['transaction_ref']) ?>
                                                </div>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <?php if (!empty($ord['proof_file']) && file_exists(__DIR__ . '/' . $ord['proof_file'])): ?>
                                                <a href="<?= htmlspecialchars($ord['proof_file']) ?>" target="_blank" class="btn btn-sm btn-secondary" style="font-size:11px; padding:3px 8px;">
                                                    📎 <?= panelText('View Receipt') ?>
                                                </a>
                                            <?php else: ?>
                                                <span style="font-size:11px; color:var(--muted);"><?= panelText('No file') ?></span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <?php if ($ord['status'] === 'approved'): ?>
                                                <span class="status-pill status-active">✅ <?= panelText('Approved') ?></span>
                                            <?php elseif ($ord['status'] === 'rejected'): ?>
                                                <span class="status-pill status-expired">❌ <?= panelText('Rejected') ?></span>
                                            <?php else: ?>
                                                <span class="status-pill status-trial">⏳ <?= panelText('Pending') ?></span>
                                            <?php endif; ?>
                                        </td>
                                        <td style="text-align:right; white-space:nowrap;">
                                            <?php if ($ord['status'] === 'pending'): ?>
                                                <form method="post" style="display:inline;" data-summary="<?= htmlspecialchars(sprintf('#%d · %s · %s · %.2f DH', $ord['id'], $ord['mac_address'] ?: 'Reseller #'.$ord['reseller_id'], $ord['order_type'] === 'client' ? ($ord['plan'] === 'sub_lifetime' ? 'À vie' : '1 an') : $ord['credits'].' crédits', $ord['amount_dh']), ENT_QUOTES) ?>" data-question="<?= htmlspecialchars($panelT('Paiement reçu et vérifié ? Confirmer pour activer le compte ou ajouter les crédits immédiatement.','Payment received and verified? Confirm to activate the account or add credits immediately.','هل استلمت الدفعة وتحققت منها؟ أكّد لتفعيل الحساب أو إضافة الرصيد فورا.'), ENT_QUOTES) ?>" onsubmit="return confirm(this.dataset.summary + '\n' + this.dataset.question)">
                                                    <input type="hidden" name="form_type" value="approve_order">
                                                    <input type="hidden" name="order_id" value="<?= (int)$ord['id'] ?>">
                                                    <input type="hidden" name="csrf" value="<?= htmlspecialchars($csrf) ?>">
                                                    <button type="submit" class="btn btn-sm" style="background:#10b981; color:#fff; border:none;" title="<?= panelText('Approve & Activate') ?>">
                                                        ✅ <?= panelText('Approve') ?>
                                                    </button>
                                                </form>
                                                <form method="post" style="display:inline; margin-left:4px;" data-question="<?= htmlspecialchars($panelT('Refuser la commande ?','Reject order?','رفض الطلب؟').' '.((int)$ord['id']), ENT_QUOTES) ?>" onsubmit="return confirm(this.dataset.question)">
                                                    <input type="hidden" name="form_type" value="reject_order">
                                                    <input type="hidden" name="order_id" value="<?= (int)$ord['id'] ?>">
                                                    <input type="hidden" name="csrf" value="<?= htmlspecialchars($csrf) ?>">
                                                    <button type="submit" class="btn btn-sm btn-secondary" style="background:rgba(239,68,68,0.2); color:#f87171; border-color:#ef4444;" title="<?= panelText('Reject') ?>">
                                                        ❌
                                                    </button>
                                                </form>
                                            <?php else: ?>
                                                <span style="font-size:11px; color:var(--muted);"><?= panelText('Completed') ?></span>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

        <?php elseif ($activeTab === 'messages' && $role === 'admin'): ?>
            <!-- Admin Reseller Messages & Broadcast Management -->
            <div class="card" style="background: linear-gradient(135deg, rgba(139, 92, 246, 0.15), rgba(6, 182, 212, 0.1)); border: 1px solid rgba(139, 92, 246, 0.35); margin-bottom: 24px;">
                <div style="display:flex; align-items:center; gap:16px;">
                    <span style="font-size:34px;">📢</span>
                    <div>
                        <h2 style="margin:0 0 4px; font-size:20px; color:#fff;"><?= panelText('Centre de Diffusion & Consignes aux Revendeurs') ?></h2>
                        <p style="color:#cbd5e1; margin:0; font-size:13px; line-height:1.5;">
                    <?= $panelT('Rédigez des annonces et des consignes pour vos revendeurs.','Publish announcements and instructions for resellers.','انشر الإعلانات والتعليمات للموزعين.') ?>
                        </p>
                    </div>
                </div>
            </div>

            <div class="grid-2">
                <!-- Compose / Publish Form -->
                <div class="card card-3d">
                    <h2>✏️ <?= panelText('Rédiger une Nouvelle Diffusion') ?></h2>
                    <form method="post">
                        <input type="hidden" name="form_type" value="add_reseller_message">
                        <input type="hidden" name="csrf" value="<?= htmlspecialchars($csrf) ?>">

                        <div class="form-group">
                            <label for="msg_type"><?= panelText('Type de Message') ?></label>
                            <select id="msg_type" name="msg_type" onchange="updateDefaultBadge(this.value)">
                                <option value="update">🚀 <?= panelText('Nouvelle Mise à jour / Release (avec Changelog)') ?></option>
                                <option value="action">⚠️ <?= panelText('Consignes d\'action ("Faire ceci / faire cela")') ?></option>
                                <option value="notice">📢 <?= panelText('Annonce Générale / Information') ?></option>
                                <option value="alert">🚨 <?= panelText('Alerte Urgente / Maintenance') ?></option>
                            </select>
                        </div>

                        <div class="form-group">
                            <label for="msg_badge"><?= panelText('Badge / En-tête de l\'annonce') ?></label>
                            <input type="text" id="msg_badge" name="msg_badge" value="🚀 Mise à jour v1.3.2 PRO" required placeholder="<?= panelText('ex: 🚀 Mise à jour v1.3.2 PRO') ?>">
                        </div>

                        <div class="form-group">
                            <label for="msg_title"><?= panelText('Titre de l\'Annonce') ?></label>
                            <input type="text" id="msg_title" name="msg_title" required placeholder="<?= panelText('ex: Dreamania Player v1.3.2 PRO est disponible !') ?>">
                        </div>

                        <div class="form-group">
                            <label for="msg_content"><?= panelText('Message Principal / Explication') ?></label>
                            <textarea id="msg_content" name="msg_content" rows="4" required placeholder="<?= panelText('Rédigez ici le message détaillé pour vos revendeurs...') ?>"></textarea>
                        </div>

                        <div class="form-group">
                            <label for="msg_changelog">
                                📦 <?= panelText('Changelog & Notes Techniques (Optionnel)') ?>
                                <small style="display:block; color:var(--muted); font-size:11px;"><?= panelText('Indiquez un élément par ligne avec un tiret ou une puce (ex: • Correction navigation OSD...)') ?></small>
                            </label>
                            <textarea id="msg_changelog" name="msg_changelog" rows="4" placeholder="• Correction D-Pad sur le lecteur vidéo&#10;• Accès direct aux pistes audio et sous-titres&#10;• Code Downloader : 7454701"></textarea>
                        </div>

                        <div class="form-group">
                            <label for="msg_action_notes">
                                📋 <?= panelText('Consignes Spécifiques aux Revendeurs ("Faire ceci ou faire cela")') ?>
                                <small style="display:block; color:var(--muted); font-size:11px;"><?= panelText('Directives pratiques que vos revendeurs doivent appliquer (ex: Inviter les clients à installer la v1.3.0...)') ?></small>
                            </label>
                            <textarea id="msg_action_notes" name="msg_action_notes" rows="4" placeholder="• Prévenez vos clients d'installer la mise à jour v1.3.2 PRO via Downloader (code 7454701).&#10;• Rechargez vos crédits dans votre espace pour activer de nouveaux comptes."></textarea>
                        </div>

                        <div class="form-group" style="display:flex; align-items:center; gap:10px;">
                            <input type="checkbox" id="msg_is_active" name="msg_is_active" value="1" checked style="width:auto;">
                            <label for="msg_is_active" style="margin:0; cursor:pointer; font-weight:700;">
                                <?= panelText('Rendre cette annonce active immédiatement sur la page d\'accueil des revendeurs') ?>
                            </label>
                        </div>

                        <button type="submit" class="btn" style="width:100%; padding:12px; font-size:14px; font-weight:800; background:linear-gradient(135deg, #8b5cf6, #6366f1); margin-top:8px;">
                            📢 <?= panelText('Publier l\'Annonce pour Tous les Revendeurs') ?>
                        </button>
                    </form>
                </div>

                <!-- Right Side: Reseller Preview & Tips -->
                <div>
                    <div class="card" style="margin-bottom:20px;">
                        <h2>👁️ <?= panelText('Aperçu Réel Revendeur') ?></h2>
                        <p style="color:var(--muted); font-size:12.5px; margin-bottom:14px;">
                            <?= panelText('Voici ce que vos revendeurs voient actuellement en tête de leur tableau de bord :') ?>
                        </p>

                        <?php if ($latestResellerMessage): ?>
                            <div class="reseller-broadcast-card" style="margin-bottom:0; box-shadow:none;">
                                <div class="broadcast-top-row">
                                    <span class="broadcast-badge type-<?= htmlspecialchars($latestResellerMessage['type'] ?? 'update') ?>">
                                        <?= htmlspecialchars($latestResellerMessage['badge'] ?? '📢 Flash Info') ?>
                                    </span>
                                    <span class="broadcast-date">
                                        <?= !empty($latestResellerMessage['generated_release']) ? $panelT('Version active','Current release','الإصدار الحالي') : htmlspecialchars(date('d/m/Y H:i',strtotime($latestResellerMessage['created_at']))) ?>
                                    </span>
                                </div>
                                <div class="broadcast-title" style="font-size:17px;">
                                    <?= htmlspecialchars($latestResellerMessage['title']) ?>
                                </div>
                                <div class="broadcast-content" style="font-size:13px;">
                                    <?= nl2br(htmlspecialchars($latestResellerMessage['content'])) ?>
                                </div>
                                <?php if (!empty($latestResellerMessage['changelog'])): ?>
                                    <div class="broadcast-section-box changelog-box" style="padding:12px 14px;">
                                        <div class="section-box-header purple" style="font-size:11.5px;">
                                            <span>📦 <?= panelText('Changelog') ?></span>
                                        </div>
                                        <ul class="broadcast-list changelog">
                                            <?php foreach (array_slice(explode("\n", trim($latestResellerMessage['changelog'])), 0, 4) as $line): ?>
                                                <?php $line = trim($line); if (empty($line)) continue; ?>
                                                <li style="font-size:12.5px;"><?= htmlspecialchars(ltrim($line, "•- \t")) ?></li>
                                            <?php endforeach; ?>
                                        </ul>
                                    </div>
                                <?php endif; ?>
                            </div>
                        <?php else: ?>
                            <div style="text-align:center; padding:30px; color:var(--muted); font-size:13px;">
                                <?= panelText('Aucune annonce active pour le moment. Rédigez un message à gauche pour la publier.') ?>
                            </div>
                        <?php endif; ?>
                    </div>

                    <div class="card">
                        <h2>💡 <?= panelText('Bonnes Pratiques de Communication') ?></h2>
                        <ul style="color:#cbd5e1; font-size:13px; line-height:1.7; padding-left:18px;">
                            <li><strong><?= panelText('Mises à jour (Releases) :') ?></strong> <?= panelText('Rappelez systématiquement le code Downloader (') ?><code>7454701</code>) <?= panelText('et les points résolus dans le changelog.') ?></li>
                            <li><strong><?= panelText('Consignes d\'action :') ?></strong> <?= panelText('Utilisez la case "Consignes spécifiques" pour formuler des étapes claires (1. Faire ceci, 2. Faire cela).') ?></li>
                            <li><strong><?= panelText('Historique :') ?></strong> <?= panelText('Vous pouvez désactiver temporairement un message ou en diffuser un nouveau à tout moment ci-dessous.') ?></li>
                        </ul>
                    </div>
                </div>
            </div>

            <!-- Messages History & Management Table -->
            <div class="card" style="margin-top:24px;">
                <h2>📋 <?= panelText('Historique de Tous les Messages & Diffusions') ?></h2>

                <div class="table-wrapper">
                    <table>
                        <thead>
                            <tr>
                                <th><?= panelText('Statut') ?></th>
                                <th><?= panelText('Date') ?></th>
                                <th><?= panelText('Type / Badge') ?></th>
                                <th><?= panelText('Titre du Message') ?></th>
                                <th><?= panelText('Changelog / Consignes') ?></th>
                                <th style="text-align:right;"><?= panelText('Actions') ?></th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($allResellerMessages)): ?>
                                <tr>
                                    <td colspan="6" style="text-align:center; padding:28px; color:var(--muted);">
                                        <?= panelText('Aucun message diffusé pour le moment.') ?>
                                    </td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($allResellerMessages as $m): ?>
                                    <tr>
                                        <td>
                                            <?php if ((int)$m['is_active'] === 1): ?>
                                                <span class="badge" style="background:rgba(16, 185, 129, 0.15); color:#10b981; border:1px solid rgba(16, 185, 129, 0.4);">
                                                    ✅ <?= panelText('Actif') ?>
                                                </span>
                                            <?php else: ?>
                                                <span class="badge" style="background:rgba(148, 163, 184, 0.15); color:#94a3b8; border:1px solid rgba(148, 163, 184, 0.4);">
                                                    ⏸️ <?= panelText('Masqué') ?>
                                                </span>
                                            <?php endif; ?>
                                        </td>
                                        <td style="font-size:12px; color:var(--muted); white-space:nowrap;">
                                            <?= htmlspecialchars(date('d/m/Y H:i', strtotime($m['created_at']))) ?>
                                        </td>
                                        <td>
                                            <span class="broadcast-badge type-<?= htmlspecialchars($m['type']) ?>" style="font-size:11px; padding:3px 10px;">
                                                <?= htmlspecialchars($m['badge']) ?>
                                            </span>
                                        </td>
                                        <td>
                                            <strong><?= htmlspecialchars($m['title']) ?></strong>
                                            <div style="font-size:12px; color:var(--muted); max-width:320px; overflow:hidden; text-overflow:ellipsis; white-space:nowrap;">
                                                <?= htmlspecialchars($m['content']) ?>
                                            </div>
                                        </td>
                                        <td style="font-size:12px;">
                                            <?= !empty($m['changelog']) ? '📦 Changelog inclus' : '' ?>
                                            <?= (!empty($m['changelog']) && !empty($m['action_notes'])) ? '<br>' : '' ?>
                                            <?= !empty($m['action_notes']) ? '📋 Consignes incluses' : '' ?>
                                            <?= (empty($m['changelog']) && empty($m['action_notes'])) ? '<span style="color:var(--muted);">-</span>' : '' ?>
                                        </td>
                                        <td style="text-align:right; white-space:nowrap;">
                                            <div style="display:inline-flex; gap:6px;">
                                                <!-- Toggle Active Form -->
                                                <form method="post" style="display:inline;">
                                                    <input type="hidden" name="form_type" value="toggle_reseller_message">
                                                    <input type="hidden" name="csrf" value="<?= htmlspecialchars($csrf) ?>">
                                                    <input type="hidden" name="message_id" value="<?= (int)$m['id'] ?>">
                                                    <button type="submit" class="btn btn-sm btn-secondary" title="<?= panelText('Activer / Masquer') ?>">
                                                        <?= (int)$m['is_active'] === 1 ? '⏸️ Masquer' : '▶️ Activer' ?>
                                                    </button>
                                                </form>

                                                <!-- Edit Button -->
                                                <button type="button" class="btn btn-sm btn-secondary" onclick='openEditMessageModal(<?= json_encode($m, JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE) ?>)'>
                                                    ✏️ <?= panelText('Modifier') ?>
                                                </button>

                                                <!-- Delete Form -->
                                                <form method="post" style="display:inline;" data-question="<?= htmlspecialchars($panelT('Supprimer définitivement cette annonce ?','Permanently delete this announcement?','حذف الإعلان نهائيا؟'), ENT_QUOTES) ?>" onsubmit="return confirm(this.dataset.question)">
                                                    <input type="hidden" name="form_type" value="delete_reseller_message">
                                                    <input type="hidden" name="csrf" value="<?= htmlspecialchars($csrf) ?>">
                                                    <input type="hidden" name="message_id" value="<?= (int)$m['id'] ?>">
                                                    <button type="submit" class="btn btn-sm btn-danger">
                                                        🗑️
                                                    </button>
                                                </form>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>


            <a href="?tab=tracking" class="btn btn-secondary"><?= panelText('Suivi des notifications et versions') ?></a>
            <!-- Section 2: In-App Notifications for Android App (Popups on TV & Mobile) -->
            <div class="card" style="margin-top:30px; background:linear-gradient(135deg, rgba(6, 182, 212, 0.15), rgba(16, 185, 129, 0.1)); border: 1px solid rgba(6, 182, 212, 0.35);">
                <div style="display:flex; align-items:center; gap:16px;">
                    <span style="font-size:34px;">📱</span>
                    <div>
                        <h2 style="margin:0 0 4px; font-size:20px; color:#fff;"><?= panelText('Notifications pour l\'Application Android (Pop-up sur Smart TV & Téléphone)') ?></h2>
                        <p style="color:#cbd5e1; margin:0; font-size:13px; line-height:1.5;">
                    <?= $panelT('Informez vos clients depuis leur application Android.','Send notifications to customers in the Android app.','أرسل إشعارات للعملاء داخل تطبيق أندرويد.') ?>
                        </p>
                    </div>
                </div>
            </div>

            <div class="grid-2">
                <!-- Compose App Notification Form -->
                <div class="card card-3d">
                    <h2>📲 <?= panelText('Créer une Notification dans l\'App') ?></h2>
                    <form method="post">
                        <input type="hidden" name="form_type" value="add_app_notification">
                        <input type="hidden" name="csrf" value="<?= htmlspecialchars($csrf) ?>">

                        <div class="form-group">
                            <label for="notif_type"><?= panelText('Type d\'Alerte') ?></label>
                            <select id="notif_type" name="notif_type">
                                <option value="info">📢 <?= panelText('Information Générale') ?></option>
                                <option value="update">🚀 <?= panelText('Nouveauté & Mise à Jour (v1.3.2 PRO)') ?></option>
                                <option value="alert">⚠️ <?= panelText('Alerte & Maintenance Serveur') ?></option>
                                <option value="promo">💎 <?= panelText('Offre & Renouvellement') ?></option>
                            </select>
                        </div>

                        <div class="form-group">
                            <label for="notif_title"><?= panelText('Titre de la Notification') ?></label>
                            <input type="text" id="notif_title" name="notif_title" required placeholder="<?= panelText('ex: Mise à jour v1.3.2 PRO disponible !') ?>">
                        </div>

                        <div class="form-group">
                            <label for="notif_message"><?= panelText('Message Affiché sur l\'Écran (Smart TV & Mobile)') ?></label>
                            <textarea id="notif_message" name="notif_message" rows="4" required placeholder="<?= panelText('Ce message apparaîtra en boîte de dialogue sur l\'écran du client à l\'ouverture de l\'application...') ?>"></textarea>
                        </div>

                        <div class="form-group">
                            <label for="notif_target_type"><?= panelText('Ciblage des Appareils') ?></label>
                            <select id="notif_target_type" name="notif_target_type">
                                <option value="all">🌐 <?= panelText('Tous les appareils (Smart TV & Téléphones)') ?></option>
                            </select>
                        </div>

                        <div class="form-group" style="display:flex; align-items:center; gap:10px;">
                            <input type="checkbox" id="notif_is_active" name="notif_is_active" value="1" checked style="width:auto;">
                            <label for="notif_is_active" style="margin:0; cursor:pointer; font-weight:700;">
                                <?= panelText('Notification active (s\'affiche immédiatement à l\'ouverture de l\'application)') ?>
                            </label>
                        </div>

                        <button type="submit" class="btn" style="width:100%; padding:12px; font-weight:800; background:linear-gradient(135deg, #06b6d4, #3b82f6); margin-top:8px;">
                            📱 <?= panelText('Diffuser la Notification dans l\'Application') ?>
                        </button>
                    </form>
                </div>

                <!-- Live Preview of App Dialog -->
                <div>
                    <div class="card" style="border: 2px dashed rgba(6, 182, 212, 0.4); background: rgba(10, 8, 20, 0.7);">
                        <h2>👁️ <?= panelText('Aperçu de la Pop-up sur l\'Écran (TV / Mobile)') ?></h2>
                        <p style="color:var(--muted); font-size:12px; margin-bottom:16px;">
                            <?= panelText('Simulation du rendu de la boîte de dialogue telle qu\'elle apparaîtra sur l\'appareil du client :') ?>
                        </p>

                        <?php if ($activeAppNotification): ?>
                            <div style="background:#0f172a; border:2px solid #06b6d4; border-radius:16px; padding:20px; box-shadow:0 12px 35px rgba(0,0,0,0.7); max-width:420px; margin:0 auto;">
                                <div style="display:flex; align-items:center; gap:10px; margin-bottom:10px;">
                                    <span style="font-size:22px;">📢</span>
                                    <strong style="color:#fff; font-size:16px;"><?= htmlspecialchars($activeAppNotification['title']) ?></strong>
                                </div>
                                <p style="color:#cbd5e1; font-size:13px; line-height:1.6; margin-bottom:16px;">
                                    <?= nl2br(htmlspecialchars($activeAppNotification['message'])) ?>
                                </p>
                                <div style="text-align:right;">
                                    <span style="display:inline-block; background:linear-gradient(135deg, #06b6d4, #3b82f6); color:#fff; font-size:12px; font-weight:800; padding:7px 16px; border-radius:8px;">
                                        <?= panelText('OK, J\'ai compris') ?>
                                    </span>
                                </div>
                            </div>
                        <?php else: ?>
                            <div style="text-align:center; padding:30px; color:var(--muted); font-size:13px;">
                                <?= panelText('Aucune notification d\'application active pour le moment.') ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- App Notifications Table -->
            <div class="card" style="margin-top:24px;">
                <h2>📋 <?= panelText('Historique des Notifications Application') ?></h2>

                <div class="table-wrapper">
                    <table>
                        <thead>
                            <tr>
                                <th><?= panelText('Statut') ?></th>
                                <th><?= panelText('Date') ?></th>
                                <th><?= panelText('Titre') ?></th>
                                <th><?= panelText('Message Affiché') ?></th>
                                <th style="text-align:right;"><?= panelText('Actions') ?></th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($allAppNotifications)): ?>
                                <tr>
                                    <td colspan="5" style="text-align:center; padding:24px; color:var(--muted);">
                                        <?= panelText('Aucune notification d\'application enregistrée.') ?>
                                    </td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($allAppNotifications as $an): ?>
                                    <tr>
                                        <td>
                                            <?php if ((int)$an['is_active'] === 1): ?>
                                                <span class="badge" style="background:rgba(16, 185, 129, 0.15); color:#10b981; border:1px solid rgba(16, 185, 129, 0.4);">
                                                    ✅ <?= panelText('Active') ?>
                                                </span>
                                            <?php else: ?>
                                                <span class="badge" style="background:rgba(148, 163, 184, 0.15); color:#94a3b8; border:1px solid rgba(148, 163, 184, 0.4);">
                                                    ⏸️ <?= panelText('Masquée') ?>
                                                </span>
                                            <?php endif; ?>
                                        </td>
                                        <td style="font-size:12px; color:var(--muted); white-space:nowrap;">
                                            <?= htmlspecialchars(date('d/m/Y H:i', strtotime($an['created_at']))) ?>
                                        </td>
                                        <td>
                                            <strong style="color:#38bdf8;"><?= htmlspecialchars($an['title']) ?></strong>
                                        </td>
                                        <td style="font-size:12.5px; color:#cbd5e1; max-width:380px;">
                                            <?= htmlspecialchars($an['message']) ?>
                                        </td>
                                        <td style="text-align:right; white-space:nowrap;">
                                            <div style="display:inline-flex; gap:6px;">
                                                <form method="post" style="display:inline;">
                                                    <input type="hidden" name="form_type" value="toggle_app_notification">
                                                    <input type="hidden" name="csrf" value="<?= htmlspecialchars($csrf) ?>">
                                                    <input type="hidden" name="notification_id" value="<?= (int)$an['id'] ?>">
                                                    <button type="submit" class="btn btn-sm btn-secondary">
                                                        <?= (int)$an['is_active'] === 1 ? '⏸️ Masquer' : '▶️ Activer' ?>
                                                    </button>
                                                </form>

                                                <button type="button" class="btn btn-sm btn-secondary" onclick='openEditAppNotifModal(<?= json_encode($an, JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE) ?>)'>
                                                    ✏️ <?= panelText('Modifier') ?>
                                                </button>

                                                <form method="post" style="display:inline;" data-question="<?= htmlspecialchars($panelT('Supprimer définitivement cette notification ?','Permanently delete this notification?','حذف الإشعار نهائيا؟'), ENT_QUOTES) ?>" onsubmit="return confirm(this.dataset.question)">
                                                    <input type="hidden" name="form_type" value="delete_app_notification">
                                                    <input type="hidden" name="csrf" value="<?= htmlspecialchars($csrf) ?>">
                                                    <input type="hidden" name="notification_id" value="<?= (int)$an['id'] ?>">
                                                    <button type="submit" class="btn btn-sm btn-danger">
                                                        🗑️
                                                    </button>
                                                </form>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Edit App Notification Modal -->
            <div id="editAppNotifModal" class="modal">
                <div class="modal-content" style="max-width:600px;">
                    <button type="button" class="modal-close" onclick="closeEditAppNotifModal()">&times;</button>
                    <h2 style="margin-bottom:18px;">✏️ <?= panelText('Modifier la Notification dans l\'Application') ?></h2>
                    <form method="post">
                        <input type="hidden" name="form_type" value="edit_app_notification">
                        <input type="hidden" name="csrf" value="<?= htmlspecialchars($csrf) ?>">
                        <input type="hidden" id="edit_an_id" name="notification_id" value="">

                        <div class="form-group">
                            <label for="edit_an_type"><?= panelText('Type d\'Alerte') ?></label>
                            <select id="edit_an_type" name="notif_type">
                                <option value="info">📢 <?= panelText('Information Générale') ?></option>
                                <option value="update">🚀 <?= panelText('Nouveauté & Mise à Jour') ?></option>
                                <option value="alert">⚠️ <?= panelText('Alerte & Maintenance') ?></option>
                                <option value="promo">💎 <?= panelText('Offre Spéciale') ?></option>
                            </select>
                        </div>

                        <div class="form-group">
                            <label for="edit_an_title"><?= panelText('Titre de la Notification') ?></label>
                            <input type="text" id="edit_an_title" name="notif_title" required>
                        </div>

                        <div class="form-group">
                            <label for="edit_an_message"><?= panelText('Message Affiché') ?></label>
                            <textarea id="edit_an_message" name="notif_message" rows="4" required></textarea>
                        </div>

                        <div class="form-group" style="display:flex; align-items:center; gap:10px;">
                            <input type="checkbox" id="edit_an_is_active" name="notif_is_active" value="1" style="width:auto;">
                            <label for="edit_an_is_active" style="margin:0; cursor:pointer; font-weight:700;">
                                <?= panelText('Notification active dans l\'application') ?>
                            </label>
                        </div>

                        <button type="submit" class="btn" style="width:100%; padding:12px; font-weight:800;">
                            <?= panelText('Enregistrer les Modifications') ?>
                        </button>
                    </form>
                </div>
            </div>

            <!-- Edit Message Modal -->
            <div id="editMessageModal" class="modal">
                <div class="modal-content" style="max-width:650px;">
                    <button type="button" class="modal-close" onclick="closeEditMessageModal()">&times;</button>
                    <h2 style="margin-bottom:18px;">✏️ <?= panelText('Modifier l\'Annonce Revendeurs') ?></h2>
                    <form method="post">
                        <input type="hidden" name="form_type" value="edit_reseller_message">
                        <input type="hidden" name="csrf" value="<?= htmlspecialchars($csrf) ?>">
                        <input type="hidden" id="edit_msg_id" name="message_id" value="">

                        <div class="form-group">
                            <label for="edit_msg_type"><?= panelText('Type de Message') ?></label>
                            <select id="edit_msg_type" name="msg_type">
                                <option value="update">🚀 <?= panelText('Mise à jour / Release') ?></option>
                                <option value="action">⚠️ <?= panelText('Consignes d\'action') ?></option>
                                <option value="notice">📢 <?= panelText('Annonce Générale') ?></option>
                                <option value="alert">🚨 <?= panelText('Alerte Urgente') ?></option>
                            </select>
                        </div>

                        <div class="form-group">
                            <label for="edit_msg_badge"><?= panelText('Badge d\'en-tête') ?></label>
                            <input type="text" id="edit_msg_badge" name="msg_badge" required>
                        </div>

                        <div class="form-group">
                            <label for="edit_msg_title"><?= panelText('Titre de l\'Annonce') ?></label>
                            <input type="text" id="edit_msg_title" name="msg_title" required>
                        </div>

                        <div class="form-group">
                            <label for="edit_msg_content"><?= panelText('Contenu Principal') ?></label>
                            <textarea id="edit_msg_content" name="msg_content" rows="4" required></textarea>
                        </div>

                        <div class="form-group">
                            <label for="edit_msg_changelog"><?= panelText('Changelog & Nouveautés (Optionnel)') ?></label>
                            <textarea id="edit_msg_changelog" name="msg_changelog" rows="4"></textarea>
                        </div>

                        <div class="form-group">
                            <label for="edit_msg_action_notes"><?= panelText('Consignes / Directives aux Revendeurs ("faire ceci ou cela")') ?></label>
                            <textarea id="edit_msg_action_notes" name="msg_action_notes" rows="4"></textarea>
                        </div>

                        <div class="form-group" style="display:flex; align-items:center; gap:10px;">
                            <input type="checkbox" id="edit_msg_is_active" name="msg_is_active" value="1" style="width:auto;">
                            <label for="edit_msg_is_active" style="margin:0; cursor:pointer; font-weight:700;">
                                <?= panelText('Annonce active et visible sur l\'accueil des revendeurs') ?>
                            </label>
                        </div>

                        <button type="submit" class="btn" style="width:100%; padding:12px; font-weight:800;">
                            <?= panelText('Enregistrer les Modifications') ?>
                        </button>
                    </form>
                </div>
            </div>

        <?php elseif ($activeTab === 'settings' && $role === 'admin'): ?>
            <!-- Settings & Configuration (All Tabs) -->
            <form method="post">
                <input type="hidden" name="form_type" value="update_settings">
                <input type="hidden" name="csrf" value="<?= htmlspecialchars($csrf) ?>">

                <div class="card" style="background: linear-gradient(135deg, rgba(16, 185, 129, 0.15), rgba(139, 92, 246, 0.15)); border: 1px solid rgba(16, 185, 129, 0.4); margin-bottom: 24px;">
                    <div style="display:flex; align-items:center; gap:16px;">
                        <span style="font-size:32px;">💳</span>
                        <div>
                            <h3 style="color:#fff; margin:0 0 4px; font-size:18px;"><?= panelText('Configuration des Paiements (RIB Bancaire & PayPal)') ?></h3>
                            <p style="color:#cbd5e1; margin:0; font-size:13px;">
                                <?= panelText('Renseignez ici votre') ?> <strong><?= panelText('RIB bancaire marocain (24 chiffres)') ?></strong> <?= panelText('pour les virements au Maroc, et votre') ?> <strong><?= panelText('adresse email PayPal') ?></strong> <?= panelText('pour les paiements internationaux par carte ou solde PayPal.') ?>
                            </p>
                        </div>
                    </div>
                </div>

                <div class="grid-2">
                    <!-- 1. Global System Settings -->
                    <div class="card">
                        <h2>⚙️ <?= panelText('Global System Configuration') ?></h2>
                        <div class="form-group">
                            <label for="admin_password"><?= panelText('Admin Master Password') ?></label>
                            <input type="text" id="admin_password" name="admin_password" value="<?= htmlspecialchars($settings['admin_password'] ?? '200600') ?>" required>
                        </div>
                        <div class="form-group">
                            <label for="app_name"><?= panelText('Application Brand Name') ?></label>
                            <input type="text" id="app_name" name="app_name" value="<?= htmlspecialchars($settings['app_name'] ?? 'Dreamania Player') ?>" required>
                        </div>
                        <div class="form-group">
                            <label for="app_version"><?= panelText('Version Active de l\'Application (ex: 1.3.2)') ?></label>
                            <input type="text" id="app_version" name="app_version" value="<?= htmlspecialchars(version_compare($settings['app_version'] ?? '', '1.3.2', '>=') ? $settings['app_version'] : '1.3.2') ?>" placeholder="1.3.2">
                            <small style="color:var(--muted); font-size:11.5px; display:block; margin-top:4px;">
                                <?= panelText('Version officielle diffusée sur le portail revendeur, le bouton de téléchargement et l\'accueil.') ?>
                            </small>
                        </div>
                        <div class="form-group">
                            <label for="trial_days"><?= panelText('Default Trial Duration (Days)') ?></label>
                            <input type="number" id="trial_days" name="trial_days" value="<?= htmlspecialchars($settings['trial_days'] ?? '7') ?>" min="1">
                        </div>
                        <div class="form-group">
                            <label for="apk_link"><?= panelText('APK Download URL') ?></label>
                            <input type="url" id="apk_link" name="apk_link" value="<?= htmlspecialchars($settings['apk_link'] ?? 'https://dm.lumineasy.com/download') ?>">
                        </div>
                    </div>

                    <!-- 2. Banking & PayPal Configuration -->
                    <div class="card">
                        <h2>🏦 <?= panelText('Bank Details (RIB) & PayPal Gateways') ?></h2>
                        <div class="form-group">
                            <label for="rib_bank_name"><?= panelText('Moroccan Bank Name') ?></label>
                            <input type="text" id="rib_bank_name" name="rib_bank_name" value="<?= htmlspecialchars($settings['rib_bank_name'] ?? 'CIH BANK') ?>" required>
                        </div>
                        <div class="form-group">
                            <label for="rib_account_name"><?= panelText('Bank Account Holder (Titulaire)') ?></label>
                            <input type="text" id="rib_account_name" name="rib_account_name" value="<?= htmlspecialchars($settings['rib_account_name'] ?? 'DREAMANIA MEDIA') ?>" required>
                        </div>
                        <div class="form-group">
                            <label for="rib_number"><?= panelText('24-Digit RIB Number') ?></label>
                            <input type="text" id="rib_number" name="rib_number" value="<?= htmlspecialchars($settings['rib_number'] ?? '230 780 4567890123456789 12') ?>" required>
                        </div>
                        <div class="form-group">
                            <label for="rib_swift"><?= panelText('SWIFT / BIC Code') ?></label>
                            <input type="text" id="rib_swift" name="rib_swift" value="<?= htmlspecialchars($settings['rib_swift'] ?? 'CIHMMAMC') ?>">
                        </div>
                        <div class="form-group">
                            <label for="paypal_email"><?= panelText('PayPal Email Address') ?></label>
                            <input type="email" id="paypal_email" name="paypal_email" value="<?= htmlspecialchars($settings['paypal_email'] ?? 'contact@lumineasy.com') ?>">
                        </div>
                        <div class="form-group">
                            <label for="paypal_me_link"><?= panelText('PayPal.me Direct Link') ?></label>
                            <input type="url" id="paypal_me_link" name="paypal_me_link" value="<?= htmlspecialchars($settings['paypal_me_link'] ?? 'https://paypal.me/dreamaniacode') ?>">
                        </div>
                        <div class="form-group">
                            <label for="whatsapp_number"><?= panelText('Support WhatsApp Number (with country code)') ?></label>
                            <input type="text" id="whatsapp_number" name="whatsapp_number" value="<?= htmlspecialchars($settings['whatsapp_number'] ?? '+212600000000') ?>">
                        </div>
                    </div>

                    <!-- 3. Pricing Configuration (Client & Reseller) -->
                    <div class="card">
                        <h2>💵 <?= panelText('Pricing Configuration (Moroccan Dirham - DH)') ?></h2>
                        <h4 style="color:var(--accent); margin:12px 0 6px;"><?= panelText('End-User (Particulier) Pricing') ?></h4>
                        <div class="form-group">
                            <label for="price_client_1y"><?= panelText('1 Year Client Activation (DH)') ?></label>
                            <input type="number" id="price_client_1y" name="price_client_1y" value="<?= htmlspecialchars($settings['price_client_1y'] ?? '50') ?>" required>
                        </div>
                        <div class="form-group">
                            <label for="price_client_life"><?= panelText('Lifetime VIP Client Activation (DH)') ?></label>
                            <input type="number" id="price_client_life" name="price_client_life" value="<?= htmlspecialchars($settings['price_client_life'] ?? '150') ?>" required>
                        </div>

                        <h4 style="color:#fbbf24; margin:16px 0 6px;">Reseller Wholesale Credit Packs (1 Credit = 1 Year)</h4>
                        <div style="display:grid; grid-template-columns:1fr 1fr; gap:12px;">
                            <div class="form-group">
                                <label for="price_reseller_10"><?= panelText('10 Credits Pack (DH)') ?> <span style="color:#fbbf24; font-size:11px;">(Default: 150 DH / €15)</span></label>
                                <input type="number" id="price_reseller_10" name="price_reseller_10" value="<?= htmlspecialchars($settings['price_reseller_10'] ?? '150') ?>" required>
                            </div>
                            <div class="form-group">
                                <label for="price_reseller_20"><?= panelText('20 Credits Pack (DH)') ?></label>
                                <input type="number" id="price_reseller_20" name="price_reseller_20" value="<?= htmlspecialchars($settings['price_reseller_20'] ?? '180') ?>" required>
                            </div>
                            <div class="form-group">
                                <label for="price_reseller_30"><?= panelText('30 Credits Pack (DH)') ?></label>
                                <input type="number" id="price_reseller_30" name="price_reseller_30" value="<?= htmlspecialchars($settings['price_reseller_30'] ?? '240') ?>" required>
                            </div>
                            <div class="form-group">
                                <label for="price_reseller_50"><?= panelText('50 Credits Pack (DH)') ?></label>
                                <input type="number" id="price_reseller_50" name="price_reseller_50" value="<?= htmlspecialchars($settings['price_reseller_50'] ?? '350') ?>" required>
                            </div>
                        </div>
                        <div class="form-group">
                            <label for="price_reseller_100"><?= panelText('100 Credits Pack (DH)') ?></label>
                            <input type="number" id="price_reseller_100" name="price_reseller_100" value="<?= htmlspecialchars($settings['price_reseller_100'] ?? '600') ?>" required>
                        </div>
                    </div>

                    <!-- Live Pricing Engine Preview -->
                    <div class="card" style="margin-top: 18px; background: rgba(18, 14, 34, 0.7); border: 1px solid rgba(139, 92, 246, 0.3);">
                        <h2 style="font-size: 16px; color: var(--accent); margin-bottom: 10px;">
                            🔄 <?= panelText('Live Dynamic Pricing Engine Active Everywhere') ?>
                        </h2>
                        <p style="color: var(--muted); font-size: 12.5px; margin-bottom: 14px;">
                            Any price modified above updates across the public Landing page, End-user Device portal, and Reseller Credits wholesale portal automatically.
                        </p>
                        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 10px; font-size: 12.5px;">
                            <div style="background: rgba(0,0,0,0.3); padding: 10px 14px; border-radius: 10px; border: 1px solid rgba(255,255,255,0.06);">
                                <span style="color: var(--muted);"><?= panelText('1 Year Client:') ?></span><br>
                                <strong style="color: #fff; font-size: 14px;"><?= $pricing['client_1y_label'] ?></strong>
                            </div>
                            <div style="background: rgba(0,0,0,0.3); padding: 10px 14px; border-radius: 10px; border: 1px solid rgba(255,255,255,0.06);">
                                <span style="color: var(--muted);"><?= panelText('Lifetime VIP:') ?></span><br>
                                <strong style="color: #fbbf24; font-size: 14px;"><?= $pricing['client_life_label'] ?></strong>
                            </div>
                            <?php foreach ($pricing['reseller_packs'] as $pCredits => $pack): ?>
                                <div style="background: rgba(0,0,0,0.3); padding: 10px 14px; border-radius: 10px; border: 1px solid rgba(255,255,255,0.06);">
                                    <span style="color: var(--muted);"><?= $pCredits ?> <?= panelText('Credits Pack:') ?></span><br>
                                    <strong style="color: #fff; font-size: 14px;"><?= $pack['label'] ?></strong><br>
                                    <span style="color: #34d399; font-size: 11px; font-weight: 700;"><?= $pack['rate_label'] ?></span>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>

                    <!-- Downloader Code Configuration -->
                    <div class="card" style="margin-top: 18px; border: 1px solid rgba(245, 158, 11, 0.4);">
                        <h2 style="font-size: 16px; color: #fbbf24;">
                            🔥 <?= panelText('AFTVnews Downloader App Integration (Fire TV & Android TV)') ?>
                        </h2>
                        <div class="form-group" style="margin-top: 12px;">
                            <label for="downloader_code"><?= panelText('Downloader Short Code') ?></label>
                            <div style="display: flex; gap: 12px; align-items: center; flex-wrap: wrap;">
                                <input type="text" id="downloader_code" name="downloader_code" value="<?= htmlspecialchars($settings['downloader_code'] ?? '7454701') ?>" style="font-family: 'JetBrains Mono', monospace; font-size: 18px; font-weight: 800; color: #fbbf24; max-width: 200px;" required>
                                <div style="font-size: 13px; color: var(--muted);">
                                    <?= panelText('Clients enter this code directly in the Downloader app on their TV.') ?><br>
                                    <?= panelText('Short link:') ?> <code style="color:#fbbf24;">go.aftvnews.com/<?= htmlspecialchars($settings['downloader_code'] ?? '7454701') ?></code> <?= panelText('or') ?> <code style="color:#fbbf24;">https://dm.lumineasy.com/<?= htmlspecialchars($settings['downloader_code'] ?? '7454701') ?></code>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- 4. Save Button & APK Upload -->
                    <div>
                        <button type="submit" class="btn" style="width:100%; margin-bottom:20px; padding:16px; font-size:16px;">
                            💾 <?= panelText('Save All Settings & Pricing Changes') ?>
                        </button>
                    </div>
                </div>
            </form>

            <div class="card" style="margin-top:20px;">
                <h2>📦 <?= panelText('Gestionnaire & Déploiement du Fichier APK Client') ?></h2>

                <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(220px, 1fr)); gap:14px; margin-bottom:18px;">
                    <div style="background:rgba(139,92,246,0.12); border:1px solid rgba(139,92,246,0.35); border-radius:12px; padding:14px;">
                        <div style="font-size:11px; text-transform:uppercase; color:#c4b5fd; font-weight:800;"><?= panelText('Version Active Enregistrée') ?></div>
                        <div style="font-size:20px; font-weight:800; color:#fff; margin-top:4px;">
                            v<?= htmlspecialchars(version_compare($settings['app_version'] ?? '', '1.3.2', '>=') ? $settings['app_version'] : '1.3.2') ?> PRO
                        </div>
                    </div>
                    <div style="background:rgba(6,182,212,0.12); border:1px solid rgba(6,182,212,0.35); border-radius:12px; padding:14px;">
                        <div style="font-size:11px; text-transform:uppercase; color:#67e8f9; font-weight:800;"><?= panelText('Fichier sur le Serveur') ?></div>
                        <div style="font-size:15px; font-weight:700; color:#fff; margin-top:4px;">
                            <?= $apkFileExists ? round(filesize($apkPath)/(1024*1024), 2) . ' MB' : '<span style="color:#ef4444;">' . $panelT('Non trouvé','Not found','غير موجود') . '</span>' ?>
                            <?php if ($apkFileExists): ?>
                                <span style="font-size:11px; color:var(--muted); display:block; font-weight:normal; margin-top:2px;">
                                    <?= panelText('Modifié le') ?> <?= date('d/m/Y H:i', filemtime($apkPath)) ?>
                                </span>
                            <?php endif; ?>
                        </div>
                    </div>
                    <div style="background:rgba(245,158,11,0.12); border:1px solid rgba(245,158,11,0.35); border-radius:12px; padding:14px;">
                        <div style="font-size:11px; text-transform:uppercase; color:#fbbf24; font-weight:800;"><?= panelText('Code Downloader TV') ?></div>
                        <div style="font-size:20px; font-weight:900; color:#fbbf24; font-family:'JetBrains Mono', monospace; margin-top:4px;">
                            <?= htmlspecialchars($settings['downloader_code'] ?? '7454701') ?>
                        </div>
                    </div>
                </div>

                <div style="background: rgba(255,255,255,0.03); border: 1px solid rgba(255,255,255,0.08); border-radius: 12px; padding: 12px 16px; margin-bottom: 20px; font-size: 13px; color: var(--muted); display:flex; align-items:center; justify-content:space-between; flex-wrap:wrap; gap:10px;">
                    <div>
                        <?= panelText('Lien direct de téléchargement :') ?> <a href="https://dm.lumineasy.com/download" target="_blank" style="color:var(--accent); font-weight:700;">https://dm.lumineasy.com/download</a>
                    </div>
                    <button type="button" class="btn btn-sm btn-secondary" onclick="copyDirectLink('https://dm.lumineasy.com/download', this)">
                        📋 <?= panelText('Copier le lien') ?>
                    </button>
                </div>

                <h3 style="font-size:16px; margin-bottom:12px; color:#fff;"><?= panelText('Uploader une Nouvelle Version APK') ?></h3>
                <p style="color:var(--muted); font-size:13px; margin-bottom:16px;">
                    <?= $panelT('Choisissez le fichier APK et son numéro de version.','Choose the APK file and its version number.','اختر ملف APK ورقم الإصدار.') ?>
                </p>

                <form method="post" enctype="multipart/form-data">
                    <input type="hidden" name="form_type" value="upload_apk_file">
                    <input type="hidden" name="csrf" value="<?= htmlspecialchars($csrf) ?>">

                    <div class="grid-2">
                        <div class="form-group">
                            <label for="apk_version"><?= panelText('Numéro de Version de la Mise à Jour *') ?></label>
                            <input type="text" id="apk_version" name="apk_version" value="<?= htmlspecialchars(version_compare($settings['app_version'] ?? '', '1.3.2', '>=') ? $settings['app_version'] : '1.3.2') ?>" required placeholder="<?= panelText('ex: 1.3.2 ou 1.3.3') ?>">
                            <small style="color:var(--muted); font-size:11.5px; display:block; margin-top:4px;">
                                <?= panelText('Cette version sera immédiatement enregistrée et diffusée aux revendeurs et clients.') ?>
                            </small>
                        </div>

                        <div class="form-group">
                            <label for="apk_file"><?= panelText('Fichier APK (.apk) *') ?></label>
                            <input type="file" id="apk_file" name="apk_file" accept=".apk" required style="padding:8px 12px; background:rgba(0,0,0,0.25); border-radius:8px;">
                        </div>
                    </div>

                    <div style="margin-bottom:18px; padding:12px 14px; background:rgba(139,92,246,0.08); border:1px solid rgba(139,92,246,0.25); border-radius:10px;">
                        <label style="display:flex; align-items:center; gap:10px; cursor:pointer; margin:0; font-size:13px; color:#e2e8f0;">
                            <input type="checkbox" id="auto_update_broadcast" name="auto_update_broadcast" value="1" checked style="width:18px; height:18px; accent-color:#8b5cf6;">
                            <span><strong><?= panelText('Actualiser automatiquement l\'annonce revendeur') ?></strong> <?= panelText('avec ce numéro de version et les liens de téléchargement') ?></span>
                        </label>
                    </div>

                    <button type="submit" class="btn" style="width:100%; padding:14px; font-weight:700; font-size:15px; background:linear-gradient(135deg, #8b5cf6, #06b6d4);">
                        🚀 <?= panelText('Uploader, Déployer et Mettre à Jour la Version APK') ?>
                    </button>
                </form>
            </div>
            </div>

        <?php endif; ?>

    <?php endif; ?>
</main>

<footer class="footer">
    &copy; <?= date('Y') ?> Dreamania Player &bull; Powered by <a href="https://www.facebook.com/dreamaniacode" target="_blank" rel="noopener" style="color:var(--accent);font-weight:bold;">DreamaniaCode</a>
</footer>

<script>
function openEditModal(device) {
    document.getElementById('edit_device_id').value = device.id;
    document.getElementById('edit_mac_address').value = device.mac_address;
    document.getElementById('edit_device_key').value = device.device_key;
    document.getElementById('edit_expire_date').value = device.expire_date;
    document.getElementById('edit_status').value = device.status || 'active';
    document.getElementById('edit_parent_control').value = device.parent_control || '0000';
    document.getElementById('edit_notes').value = device.notes || '';
    document.getElementById('editModal').classList.add('open');
}

function closeEditModal() {
    document.getElementById('editModal').classList.remove('open');
}

function togglePlaylistEditorType(prefix) {
    const typeEl = document.getElementById(prefix + '_type');
    const xtreamBox = document.getElementById(prefix + '_xtream_fields');
    const m3uBox = document.getElementById(prefix + '_m3u_fields');
    if (!typeEl || !xtreamBox || !m3uBox) return;
    if (typeEl.value === 'ibo') {
        xtreamBox.style.display = 'block';
        m3uBox.style.display = 'none';
    } else {
        xtreamBox.style.display = 'none';
        m3uBox.style.display = 'block';
    }
}

function syncDnsUrlFromSelect(prefix) {
    const sel = document.getElementById(prefix + '_dns_id');
    const srvInput = document.getElementById(prefix + '_server_url');
    if (!sel || !srvInput) return;
    const opt = sel.options[sel.selectedIndex];
    const url = opt ? opt.getAttribute('data-url') : '';
    if (url) {
        srvInput.value = url;
    }
}

function openEditPlaylistModal(pl) {
    document.getElementById('ep_id').value = pl.id || '';
    document.getElementById('ep_name').value = pl.name || '';
    const pType = (pl.type && pl.type.toLowerCase() === 'ibo') ? 'ibo' : 'm3u';
    document.getElementById('ep_type').value = pType;
    document.getElementById('ep_dns_id').value = pl.dns_id ? String(pl.dns_id) : '0';

    let serverUrl = '';
    if (pl.url) {
        try {
            const u = new URL(pl.url);
            serverUrl = u.origin;
        } catch (e) {
            serverUrl = pl.url.split('/player_api.php')[0] || '';
        }
    }
    document.getElementById('ep_server_url').value = serverUrl;
    document.getElementById('ep_username').value = pl.username || '';
    document.getElementById('ep_password').value = pl.password || '';
    document.getElementById('ep_url').value = pl.url || '';
    document.getElementById('ep_is_protected').checked = (String(pl.is_protected || '0') === '1');
    togglePlaylistEditorType('ep');
    document.getElementById('editPlaylistModal').classList.add('open');
}

function closeEditPlaylistModal() {
    document.getElementById('editPlaylistModal').classList.remove('open');
}

function openQuickAddPlaylistModal(mac) {
    document.getElementById('qa_mac').value = mac;
    document.getElementById('qa_type').value = 'ibo';
    document.getElementById('qa_name').value = 'VIP IPTV';
    document.getElementById('qa_username').value = '';
    document.getElementById('qa_password').value = '';
    document.getElementById('qa_url').value = '';
    document.getElementById('qa_is_protected').checked = false;
    syncDnsUrlFromSelect('qa');
    togglePlaylistEditorType('qa');
    document.getElementById('quickAddPlaylistModal').classList.add('open');
}

function closeQuickAddPlaylistModal() {
    document.getElementById('quickAddPlaylistModal').classList.remove('open');
}

function copyMacAddress(mac, btn) {
    if (navigator.clipboard) {
        navigator.clipboard.writeText(mac).then(() => {
            const orig = btn.innerHTML;
            btn.innerHTML = <?= json_encode('✅ '.panelText('Copié !')) ?>;
            btn.style.borderColor = '#10b981';
            btn.style.color = '#34d399';
            setTimeout(() => {
                btn.innerHTML = orig;
                btn.style.borderColor = '';
                btn.style.color = '';
            }, 1400);
        });
    }
}
</script>

<script>
function toggleMobileMenu() {
    const drawer = document.getElementById('mobileNavDrawer');
    if (drawer) {
        drawer.classList.toggle('open');
    }
}

// 3D Card Interactive Tilt Micro-Engine
document.addEventListener('DOMContentLoaded', () => {
    const tiltElements = document.querySelectorAll('body:not(.workspace) .card-3d');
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
            card.style.setProperty('--mouse-x', `${x}px`);
            card.style.setProperty('--mouse-y', `${y}px`);
        });
        card.addEventListener('mouseleave', () => {
            card.style.transform = 'perspective(1000px) rotateX(0deg) rotateY(0deg) translateY(0)';
        });
    });
});
</script>

<script>
function copyDownloaderCode(code, btn) {
    if (navigator.clipboard) {
        navigator.clipboard.writeText(code).then(() => {
            const orig = btn.innerHTML;
            btn.innerHTML = <?= json_encode('✅ '.panelText('Copié !')) ?>;
            btn.style.borderColor = '#10b981';
            btn.style.color = '#10b981';
            setTimeout(() => {
                btn.innerHTML = orig;
                btn.style.borderColor = '';
                btn.style.color = '';
            }, 2200);
        });
    }
}

function copyDirectLink(url, btn) {
    if (navigator.clipboard) {
        navigator.clipboard.writeText(url).then(() => {
            const orig = btn.innerHTML;
            btn.innerHTML = <?= json_encode('✅ '.panelText('Copié !')) ?>;
            btn.style.borderColor = '#10b981';
            btn.style.color = '#10b981';
            setTimeout(() => {
                btn.innerHTML = orig;
                btn.style.borderColor = '';
                btn.style.color = '';
            }, 2200);
        });
    }
}

function updateDefaultBadge(type) {
    const badgeInput = document.getElementById('msg_badge');
    if (!badgeInput) return;
    switch(type) {
        case 'update': badgeInput.value = '🚀 Mise à jour v1.3.2 PRO'; break;
        case 'action': badgeInput.value = '⚠️ Consignes d\'action'; break;
        case 'alert':  badgeInput.value = '🚨 Alerte Importante'; break;
        default:       badgeInput.value = '📢 Annonce Revendeurs'; break;
    }
}

function openEditMessageModal(m) {
    document.getElementById('edit_msg_id').value = m.id;
    document.getElementById('edit_msg_type').value = m.type;
    document.getElementById('edit_msg_badge').value = m.badge;
    document.getElementById('edit_msg_title').value = m.title;
    document.getElementById('edit_msg_content').value = m.content;
    document.getElementById('edit_msg_changelog').value = m.changelog || '';
    document.getElementById('edit_msg_action_notes').value = m.action_notes || '';
    document.getElementById('edit_msg_is_active').checked = (parseInt(m.is_active) === 1);
    document.getElementById('editMessageModal').classList.add('open');
}


function openEditAppNotifModal(an) {
    document.getElementById('edit_an_id').value = an.id;
    document.getElementById('edit_an_type').value = an.type;
    document.getElementById('edit_an_title').value = an.title;
    document.getElementById('edit_an_message').value = an.message;
    document.getElementById('edit_an_is_active').checked = (parseInt(an.is_active) === 1);
    document.getElementById('editAppNotifModal').classList.add('open');
}

function closeEditAppNotifModal() {
    document.getElementById('editAppNotifModal').classList.remove('open');
}

function closeEditMessageModal() {
    document.getElementById('editMessageModal').classList.remove('open');
}

// Reseller Notification Collapse & Dismiss Management
function toggleBroadcastCard() {
    const card = document.getElementById('resellerBroadcastCard');
    if (!card) return;
    const isNowCollapsed = !card.classList.contains('is-collapsed');
    applyBroadcastCollapsed(isNowCollapsed);
    const msgId = card.getAttribute('data-msg-id') || '0';
    if (msgId && msgId !== '0') {
        localStorage.setItem('broadcast_collapsed_' + msgId, isNowCollapsed ? '1' : '0');
    }
}

function applyBroadcastCollapsed(collapsed) {
    const card = document.getElementById('resellerBroadcastCard');
    const icon = document.getElementById('broadcastToggleIcon');
    const text = document.getElementById('broadcastToggleText');
    if (!card) return;
    if (collapsed) {
        card.classList.add('is-collapsed');
        if (icon) icon.textContent = '➕';
        if (text) text.textContent = <?= json_encode(''.panelText('Agrandir')) ?>;
    } else {
        card.classList.remove('is-collapsed');
        if (icon) icon.textContent = '➖';
        if (text) text.textContent = <?= json_encode(''.panelText('Réduire')) ?>;
    }
}

function dismissBroadcastCard() {
    const card = document.getElementById('resellerBroadcastCard');
    const pill = document.getElementById('broadcastDismissedPill');
    if (!card) return;
    card.classList.add('is-dismissed');
    if (pill) pill.style.display = 'flex';
    const msgId = card.getAttribute('data-msg-id') || '0';
    if (msgId && msgId !== '0') {
        localStorage.setItem('broadcast_dismissed_' + msgId, '1');
    }
}

function restoreBroadcastCard() {
    const card = document.getElementById('resellerBroadcastCard');
    const pill = document.getElementById('broadcastDismissedPill');
    if (!card) return;
    card.classList.remove('is-dismissed');
    if (pill) pill.style.display = 'none';
    const msgId = card.getAttribute('data-msg-id') || '0';
    if (msgId && msgId !== '0') {
        localStorage.removeItem('broadcast_dismissed_' + msgId);
    }
}


</script>

<?php if ($isLogged && $role === 'admin'):
    require_once __DIR__ . '/public-language.php';
    $adminGuide = true;
    $lang = $panelLang;
    $t = publicTranslator($lang);
    require __DIR__ . '/support-guide.php';
endif; ?>
</body>
</html>
