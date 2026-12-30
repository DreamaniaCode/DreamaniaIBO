<?php
/**
 * Dreamania Player - Database & Models Manager
 * Multi-Engine (PostgreSQL & SQLite) with auto-migration and line tracking.
 */

declare(strict_types=1);

class DB {
    private static ?PDO $instance = null;
    private static string $dbFile = __DIR__ . '/data/database.sqlite';
    private static string $driver = 'sqlite';

    public static function getDriverName(): string {
        return self::$driver;
    }

    public static function getConnection(): PDO {
        if (self::$instance === null) {
            // Load .env if present
            self::loadEnv();

            $dbUrl = getenv('DATABASE_URL') ?: ($_ENV['DATABASE_URL'] ?? ($_SERVER['DATABASE_URL'] ?? ''));

            if (!empty($dbUrl) && (str_starts_with($dbUrl, 'postgres://') || str_starts_with($dbUrl, 'postgresql://'))) {
                try {
                    self::$driver = 'pgsql';
                    $parsed = parse_url($dbUrl);
                    $host = $parsed['host'] ?? 'localhost';
                    $port = $parsed['port'] ?? 5432;
                    $user = isset($parsed['user']) ? urldecode($parsed['user']) : 'postgres';
                    $pass = isset($parsed['pass']) ? urldecode($parsed['pass']) : '';
                    $cleanPath = explode('?', $parsed['path'] ?? '')[0];
                    $dbName = ltrim($cleanPath, '/') ?: 'dreamania';

                    parse_str($parsed['query'] ?? '', $queryParams);
                    $sslMode = $queryParams['sslmode'] ?? '';

                    $dsn = "pgsql:host={$host};port={$port};dbname={$dbName}";
                    if (!empty($sslMode)) {
                        $dsn .= ";sslmode={$sslMode}";
                    }

                    self::$instance = new PDO($dsn, $user, $pass, [
                        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                        PDO::ATTR_TIMEOUT            => 5,
                    ]);
                } catch (Throwable $e) {
                    error_log("PostgreSQL connection error: " . $e->getMessage() . " - Falling back to SQLite");
                    self::$instance = null;
                    self::$driver = 'sqlite';
                }
            }

            if (self::$instance === null) {
                // Default SQLite
                self::$driver = 'sqlite';
                $dataDir = dirname(self::$dbFile);
                if (!is_dir($dataDir)) {
                    mkdir($dataDir, 0775, true);
                }

                self::$instance = new PDO('sqlite:' . self::$dbFile, null, null, [
                    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_TIMEOUT            => 5,
                ]);

                self::$instance->exec("PRAGMA journal_mode = WAL;");
                self::$instance->exec("PRAGMA synchronous = NORMAL;");
                self::$instance->exec("PRAGMA foreign_keys = ON;");
            }

            self::initTables();
            self::runMigrations();
        }
        return self::$instance;
    }

    private static function loadEnv(): void {
        $envPaths = [__DIR__ . '/.env', __DIR__ . '/data/.env', dirname(__DIR__) . '/.env'];
        foreach ($envPaths as $envPath) {
            if (file_exists($envPath)) {
                $lines = file($envPath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
                foreach ($lines as $line) {
                    $line = trim($line);
                    if (str_starts_with($line, '#') || !str_contains($line, '=')) continue;
                    [$k, $v] = explode('=', $line, 2);
                    $k = trim($k);
                    $v = trim($v, " \t\n\r\0\x0B\"'");
                    putenv("{$k}={$v}");
                    $_ENV[$k] = $v;
                    $_SERVER[$k] = $v;
                }
            }
        }
    }

    private static function initTables(): void {
        $pdo = self::$instance;
        $isPg = (self::$driver === 'pgsql');

        $autoId = $isPg ? "SERIAL PRIMARY KEY" : "INTEGER PRIMARY KEY AUTOINCREMENT";

        $pdo->exec("CREATE TABLE IF NOT EXISTS player_articles (
            slug VARCHAR(100) PRIMARY KEY, title TEXT NOT NULL, summary TEXT NOT NULL,
            body TEXT NOT NULL, published INTEGER NOT NULL, updated_at VARCHAR(30) NOT NULL
        )");

        $pdo->exec("CREATE TABLE IF NOT EXISTS download_totals (
            day_key VARCHAR(10) NOT NULL, platform VARCHAR(12) NOT NULL,
            source_link VARCHAR(24) NOT NULL, transfers BIGINT NOT NULL DEFAULT 0,
            PRIMARY KEY(day_key, platform, source_link)
        )");

        $pdo->exec("CREATE TABLE IF NOT EXISTS platform_clicks (
            day_key VARCHAR(10) NOT NULL, placement VARCHAR(24) NOT NULL,
            clicks BIGINT NOT NULL DEFAULT 0, PRIMARY KEY(day_key, placement)
        )");

        // Settings table
        $pdo->exec("CREATE TABLE IF NOT EXISTS settings (
            key VARCHAR(100) PRIMARY KEY,
            value TEXT NOT NULL
        )");

        // DNS servers table
        $pdo->exec("CREATE TABLE IF NOT EXISTS dns (
            id {$autoId},
            name VARCHAR(255) NOT NULL,
            url VARCHAR(500) NOT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        )");

        // Resellers table
        $pdo->exec("CREATE TABLE IF NOT EXISTS resellers (
            id {$autoId},
            username VARCHAR(100) UNIQUE NOT NULL,
            password VARCHAR(255) NOT NULL,
            name VARCHAR(255) NOT NULL,
            credits INT DEFAULT 0,
            status VARCHAR(50) DEFAULT 'active',
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        )");

        // Devices table
        $pdo->exec("CREATE TABLE IF NOT EXISTS devices (
            id {$autoId},
            mac_address VARCHAR(50) UNIQUE NOT NULL,
            device_key VARCHAR(50) NOT NULL,
            android_id VARCHAR(100),
            app_type VARCHAR(50) DEFAULT 'tv',
            app_version VARCHAR(50) DEFAULT '1.0.0',
            expire_date VARCHAR(50) NOT NULL,
            is_trial INT DEFAULT 0,
            is_paid INT DEFAULT 1,
            parent_control VARCHAR(50) DEFAULT '0000',
            reseller_id INT DEFAULT 0,
            status VARCHAR(50) DEFAULT 'active',
            notes TEXT,
            deleted_at TIMESTAMP NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            last_seen TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        )");

        // Playlists table
        $pdo->exec("CREATE TABLE IF NOT EXISTS playlists (
            id {$autoId},
            device_id INT,
            mac_address VARCHAR(50) NOT NULL,
            name VARCHAR(255) NOT NULL,
            type VARCHAR(50) NOT NULL DEFAULT 'm3u',
            url TEXT NOT NULL,
            dns_id INT,
            username VARCHAR(100),
            password VARCHAR(100),
            expiry VARCHAR(50),
            is_protected VARCHAR(10) DEFAULT '0',
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        )");

        // Used Lines / Activity Tracking table
        $pdo->exec("CREATE TABLE IF NOT EXISTS used_lines (
            id {$autoId},
            mac_address VARCHAR(50) NOT NULL,
            playlist_id INT,
            stream_id VARCHAR(100),
            stream_type VARCHAR(50),
            ip_address VARCHAR(100),
            user_agent VARCHAR(255),
            last_active TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        )");

        $pdo->exec("CREATE INDEX IF NOT EXISTS used_lines_mac_id ON used_lines(mac_address, id)");

        // Orders & Payments table (Client activations & Reseller credits)
        $pdo->exec("CREATE TABLE IF NOT EXISTS activation_events (
            id {$autoId}, kind VARCHAR(20) NOT NULL, mac_address VARCHAR(50),
            plan VARCHAR(50), order_id INTEGER, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        )");

        $pdo->exec("CREATE TABLE IF NOT EXISTS orders (
            id {$autoId},
            order_type VARCHAR(50) NOT NULL,
            mac_address VARCHAR(50),
            device_key VARCHAR(50),
            reseller_id INT DEFAULT 0,
            plan VARCHAR(50) NOT NULL,
            amount_dh NUMERIC(10,2) NOT NULL,
            credits INT DEFAULT 0,
            payment_method VARCHAR(50) NOT NULL,
            customer_name VARCHAR(255),
            customer_email VARCHAR(255),
            customer_phone VARCHAR(50),
            transaction_ref VARCHAR(255),
            proof_file VARCHAR(500),
            status VARCHAR(50) DEFAULT 'pending',
            admin_notes TEXT,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        )");

        $pdo->exec("CREATE INDEX IF NOT EXISTS orders_device_history ON orders(mac_address, id)");

        // App In-App Notifications table (Popups displayed on TV & Mobile)
        $pdo->exec("CREATE TABLE IF NOT EXISTS app_notifications (
            id {$autoId},
            type VARCHAR(50) NOT NULL DEFAULT 'info',
            title VARCHAR(255) NOT NULL,
            message TEXT NOT NULL,
            target_type VARCHAR(50) DEFAULT 'all',
            target_value VARCHAR(255) DEFAULT '',
            is_active INT DEFAULT 1,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        )");

        $pdo->exec("CREATE TABLE IF NOT EXISTS notification_delivery (
            notification_id INT NOT NULL REFERENCES app_notifications(id) ON DELETE CASCADE,
            device_id INT NOT NULL REFERENCES devices(id) ON DELETE CASCADE,
            sent_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            received_at TIMESTAMP NULL,
            token_hash VARCHAR(64) UNIQUE,
            PRIMARY KEY(notification_id, device_id)
        )");

        $pdo->exec("CREATE TABLE IF NOT EXISTS notification_audience (
            notification_id INT NOT NULL REFERENCES app_notifications(id) ON DELETE CASCADE,
            device_id INT NOT NULL REFERENCES devices(id) ON DELETE CASCADE,
            PRIMARY KEY(notification_id, device_id)
        )");

        // Seed default notification if empty
        try {
            $countNotif = (int) $pdo->query("SELECT COUNT(*) FROM app_notifications")->fetchColumn();
            if ($countNotif === 0) {
                $stmtNotif = $pdo->prepare("INSERT INTO app_notifications (type, title, message, target_type, target_value, is_active) VALUES (?, ?, ?, 'all', '', 1)");
                $stmtNotif->execute([
                    'update',
                    'Mise à jour v1.2.5 PRO active !',
                    'Bienvenue sur Dreamania Player ! La version v1.2.5 PRO est déployée avec le lecteur vidéo optimisé, navigation D-Pad fluide et accès direct aux pistes audio et sous-titres.'
                ]);
            }
        } catch (Throwable $e) {
            error_log("Failed to seed default app notification: " . $e->getMessage());
        }

        // Reseller Broadcast Messages / Announcements table
        $pdo->exec("CREATE TABLE IF NOT EXISTS reseller_messages (
            id {$autoId},
            type VARCHAR(50) NOT NULL DEFAULT 'update',
            badge VARCHAR(100) NOT NULL DEFAULT '🚀 Mise à jour',
            title VARCHAR(255) NOT NULL,
            content TEXT NOT NULL,
            changelog TEXT,
            action_notes TEXT,
            is_active INT DEFAULT 1,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        )");

        // Seed default release message for v1.2.5 PRO if empty
        try {
            $countMsg = (int) $pdo->query("SELECT COUNT(*) FROM reseller_messages")->fetchColumn();
            if ($countMsg === 0) {
                $stmtMsg = $pdo->prepare("INSERT INTO reseller_messages (type, badge, title, content, changelog, action_notes, is_active) VALUES (?, ?, ?, ?, ?, ?, 1)");
                $stmtMsg->execute([
                    'update',
                    '🚀 Mise à jour v1.2.5 PRO',
                    'Dreamania Player v1.2.5 PRO est disponible (Déblocage OSD vidéo & Navigation TV)',
                    "Chers partenaires revendeurs, la nouvelle mise à jour v1.2.5 PRO de Dreamania Player a été déployée avec succès en production. Cette mise à jour majeure résout définitivement les blocages de télécommande sur le lecteur vidéo et apporte des performances optimales pour vos clients.",
                    "• Correction totale du blocage D-Pad sur l'OSD : les boutons -10s et +10s ne piègent plus le curseur.\n• Accès direct et fluide à toutes les pistes audio multi-langues et sous-titres intégrés.\n• Prise en charge complète du bouton Aspect Ratio, Favoris, Vitesse de lecture et Tiroir des chaînes.\n• Défilement horizontal automatique de la barre de contrôle pour les écrans TV.\n• Détection automatique Mobile vs TV avec mise en page responsive optimisée.\n• Code Downloader officiel : 7454701 | Téléchargement direct : https://dm.lumineasy.com/download",
                    "• Informez immédiatement vos clients ayant rencontré des soucis de télécommande d'installer la mise à jour v1.2.5 PRO via Downloader (code 7454701).\n• Pour les nouveaux appareils, veillez à toujours recommander cette dernière version pour éviter tout ticket de support.\n• Vérifiez l'état de vos crédits dans votre espace pour assurer l'activation instantanée des comptes de vos clients."
                ]);
            }
        } catch (Throwable $e) {
            error_log("Failed to seed default reseller message: " . $e->getMessage());
        }

        // Default settings
        $defaults = [
            'admin_password'       => '200600',
            'app_name'             => 'Dreamania Player',
            'note_title'           => 'Dreamania Player',
            'note_content'         => 'Welcome to Dreamania Player! Enjoy your premium experience.',
            'trial_days'           => '7',
            'default_expiry'       => '2030-01-01',
            'price'                => '0',
            'theme'                => 'purple',
            'panel_theme'          => 'purple',
            'qr_url'               => '',
            'subtitle_url'         => '',
            'app_version'          => '1.0.0',
            'apk_link'             => 'https://dm.lumineasy.com/download',
            'paypal_email'         => 'contact@lumineasy.com',
            'paypal_me_link'       => 'https://paypal.me/dreamaniacode',
            'rib_bank_name'        => 'CIH BANK',
            'rib_account_name'     => 'DREAMANIA MEDIA',
            'rib_number'           => '230 780 4567890123456789 12',
            'rib_swift'            => 'CIHMMAMC',
            'whatsapp_number'      => '+212600000000',
            'price_client_1y'      => '50',
            'price_client_life'    => '150',
            'price_reseller_10'    => '150',
            'price_reseller_20'    => '180',
            'price_reseller_30'    => '240',
            'price_reseller_50'    => '350',
            'price_reseller_100'   => '600',
            'downloader_code'      => '7454701'
        ];

        foreach ($defaults as $k => $v) {
            $stmt = $pdo->prepare("SELECT COUNT(*) FROM settings WHERE key = ?");
            $stmt->execute([$k]);
            if ((int)$stmt->fetchColumn() === 0) {
                $ins = $pdo->prepare("INSERT INTO settings (key, value) VALUES (?, ?)");
                $ins->execute([$k, $v]);
            }
        }

        // Reseller prices sync enabled dynamically without forced reset

        // Ensure downloader_code exists
        $stmtDc = $pdo->prepare("SELECT COUNT(*) FROM settings WHERE key = 'downloader_code'");
        $stmtDc->execute();
        if ((int)$stmtDc->fetchColumn() === 0) {
            $pdo->prepare("INSERT INTO settings (key, value) VALUES ('downloader_code', '7454701')")->execute();
        }

        // Default DNS
        $countDns = (int) $pdo->query("SELECT COUNT(*) FROM dns")->fetchColumn();
        if ($countDns === 0) {
            $stmt = $pdo->prepare("INSERT INTO dns (name, url) VALUES (?, ?)");
            $stmt->execute(['Dreamania VIP Server', 'http://dreamania.tv:8080']);
            $stmt->execute(['SanSat Server', 'http://sansat.net:8080']);
        }
    }

    private static function runMigrations(): void {
        $pdo = self::$instance;
        if (self::$driver === 'sqlite') {
            // Check devices columns
            $cols = $pdo->query("PRAGMA table_info(devices)")->fetchAll();
            $existing = array_column($cols, 'name');

            if (!in_array('reseller_id', $existing)) {
                $pdo->exec("ALTER TABLE devices ADD COLUMN reseller_id INTEGER DEFAULT 0");
            }
            if (!in_array('status', $existing)) {
                $pdo->exec("ALTER TABLE devices ADD COLUMN status TEXT DEFAULT 'active'");
            }
            if (!in_array('notes', $existing)) {
                $pdo->exec("ALTER TABLE devices ADD COLUMN notes TEXT");
            }
            if (!in_array('deleted_at', $existing)) {
                $pdo->exec("ALTER TABLE devices ADD COLUMN deleted_at TIMESTAMP NULL");
            }

            // Check playlists columns
            $pCols = $pdo->query("PRAGMA table_info(playlists)")->fetchAll();
            $pExisting = array_column($pCols, 'name');
            if (!in_array('username', $pExisting)) {
                $pdo->exec("ALTER TABLE playlists ADD COLUMN username TEXT");
            }
            if (!in_array('password', $pExisting)) {
                $pdo->exec("ALTER TABLE playlists ADD COLUMN password TEXT");
            }
            if (!in_array('is_protected', $pExisting)) {
                $pdo->exec("ALTER TABLE playlists ADD COLUMN is_protected TEXT DEFAULT '0'");
            }
        } else {
            try {
                $pdo->exec("ALTER TABLE devices ADD COLUMN IF NOT EXISTS deleted_at TIMESTAMP NULL");
            } catch (Throwable $e) {}
        }
    }

    public static function getSetting(string $key, string $default = ''): string {
        if ($key === 'admin_password') {
            $envPass = getenv('ADMIN_PASSWORD') ?: ($_ENV['ADMIN_PASSWORD'] ?? ($_SERVER['ADMIN_PASSWORD'] ?? ''));
            if (!empty($envPass)) {
                return (string)$envPass;
            }
        }
        $pdo = self::getConnection();
        $stmt = $pdo->prepare("SELECT value FROM settings WHERE key = ?");
        $stmt->execute([$key]);
        $val = $stmt->fetchColumn();
        return $val !== false ? (string)$val : $default;
    }

    public static function setSetting(string $key, string $value): void {
        $pdo = self::getConnection();
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM settings WHERE key = ?");
        $stmt->execute([$key]);
        if ((int)$stmt->fetchColumn() > 0) {
            $u = $pdo->prepare("UPDATE settings SET value = ? WHERE key = ?");
            $u->execute([$value, $key]);
        } else {
            $i = $pdo->prepare("INSERT INTO settings (key, value) VALUES (?, ?)");
            $i->execute([$key, $value]);
        }
    }

    public static function getAllSettings(): array {
        $pdo = self::getConnection();
        $rows = $pdo->query("SELECT key, value FROM settings")->fetchAll();
        $settings = [];
        foreach ($rows as $r) {
            $settings[$r['key']] = $r['value'];
        }
        return $settings;
    }

    /**
     * Centralized dynamic pricing helper across the entire platform.
     * When any price is changed in settings, all public pages, checkout modals,
     * and reseller portals instantly update automatically.
     */
    public static function getPricing(): array {
        $settings = self::getAllSettings();
        
        $c1y = (float)($settings['price_client_1y'] ?? 50);
        $clife = (float)($settings['price_client_life'] ?? 150);

        $p10 = (float)($settings['price_reseller_10'] ?? 150);
        $p20 = (float)($settings['price_reseller_20'] ?? 180);
        $p30 = (float)($settings['price_reseller_30'] ?? 240);
        $p50 = (float)($settings['price_reseller_50'] ?? 350);
        $p100 = (float)($settings['price_reseller_100'] ?? 600);

        return [
            'client_1y_dh'        => $c1y,
            'client_1y_eur'       => round($c1y / 10, 2),
            'client_1y_usd'       => round($c1y / 10, 2),
            'client_1y_intl'      => '€' . number_format($c1y / 10, 2) . ' / $' . number_format($c1y / 10, 2),
            'client_1y_label'     => '€' . number_format($c1y / 10, 2) . ' / $' . number_format($c1y / 10, 2) . ' (' . (int)$c1y . ' DH)',
            
            'client_life_dh'      => $clife,
            'client_life_eur'     => round($clife / 10, 2),
            'client_life_usd'     => round($clife / 10, 2),
            'client_life_intl'    => '€' . number_format($clife / 10, 2) . ' / $' . number_format($clife / 10, 2),
            'client_life_label'   => '€' . number_format($clife / 10, 2) . ' / $' . number_format($clife / 10, 2) . ' (' . (int)$clife . ' DH)',

            'reseller_packs'      => [
                10  => [
                    'credits'    => 10,
                    'dh'         => $p10,
                    'eur'        => round($p10 / 10, 2),
                    'usd'        => round($p10 / 10, 2),
                    'rate_dh'    => round($p10 / 10, 2),
                    'rate_eur'   => round(($p10 / 10) / 10, 2),
                    'rate_label' => round(($p10 / 10) / 10, 2) . '€ (' . round($p10 / 10, 1) . ' DH) / cr',
                    'badge'      => 'Pack Découverte',
                    'label'      => '€' . round($p10 / 10, 2) . ' / $' . round($p10 / 10, 2) . ' (' . (int)$p10 . ' DH)'
                ],
                20  => [
                    'credits'    => 20,
                    'dh'         => $p20,
                    'eur'        => round($p20 / 10, 2),
                    'usd'        => round($p20 / 10, 2),
                    'rate_dh'    => round($p20 / 20, 2),
                    'rate_eur'   => round(($p20 / 20) / 10, 2),
                    'rate_label' => round(($p20 / 20) / 10, 2) . '€ (' . round($p20 / 20, 1) . ' DH) / cr',
                    'badge'      => 'Pack Standard',
                    'label'      => '€' . round($p20 / 10, 2) . ' / $' . round($p20 / 10, 2) . ' (' . (int)$p20 . ' DH)'
                ],
                30  => [
                    'credits'    => 30,
                    'dh'         => $p30,
                    'eur'        => round($p30 / 10, 2),
                    'usd'        => round($p30 / 10, 2),
                    'rate_dh'    => round($p30 / 30, 2),
                    'rate_eur'   => round(($p30 / 30) / 10, 2),
                    'rate_label' => round(($p30 / 30) / 10, 2) . '€ (' . round($p30 / 30, 1) . ' DH) / cr',
                    'badge'      => 'Pack Pro',
                    'label'      => '€' . round($p30 / 10, 2) . ' / $' . round($p30 / 10, 2) . ' (' . (int)$p30 . ' DH)'
                ],
                50  => [
                    'credits'    => 50,
                    'dh'         => $p50,
                    'eur'        => round($p50 / 10, 2),
                    'usd'        => round($p50 / 10, 2),
                    'rate_dh'    => round($p50 / 50, 2),
                    'rate_eur'   => round(($p50 / 50) / 10, 2),
                    'rate_label' => round(($p50 / 50) / 10, 2) . '€ (' . round($p50 / 50, 1) . ' DH) / cr',
                    'badge'      => '🔥 Top Vente',
                    'label'      => '€' . round($p50 / 10, 2) . ' / $' . round($p50 / 10, 2) . ' (' . (int)$p50 . ' DH)'
                ],
                100 => [
                    'credits'    => 100,
                    'dh'         => $p100,
                    'eur'        => round($p100 / 10, 2),
                    'usd'        => round($p100 / 10, 2),
                    'rate_dh'    => round($p100 / 100, 2),
                    'rate_eur'   => round(($p100 / 100) / 10, 2),
                    'rate_label' => round(($p100 / 100) / 10, 2) . '€ (' . round($p100 / 100, 1) . ' DH) / cr (-40%)',
                    'badge'      => '👑 Grossiste VIP (-40%)',
                    'label'      => '€' . round($p100 / 10, 2) . ' / $' . round($p100 / 10, 2) . ' (' . (int)$p100 . ' DH)'
                ]
            ],

            'downloader_code'     => $settings['downloader_code'] ?? '7454701'
        ];
    }

    public static function getPaymentConfig(): array {
        $s = self::getAllSettings();
        return [
            'paypal_email'     => $s['paypal_email'] ?? 'contact@lumineasy.com',
            'paypal_me_link'   => $s['paypal_me_link'] ?? 'https://paypal.me/dreamaniacode',
            'rib_bank'         => $s['rib_bank_name'] ?? 'CIH BANK',
            'rib_bank_name'    => $s['rib_bank_name'] ?? 'CIH BANK',
            'rib_account_name' => $s['rib_account_name'] ?? 'DREAMANIA MEDIA',
            'rib_number'       => $s['rib_number'] ?? '230 780 4567890123456789 12',
            'rib_swift'        => $s['rib_swift'] ?? 'CIHMMAMC',
            'whatsapp_number'  => $s['whatsapp_number'] ?? '+212600000000',
        ];
    }

    public static function normalizeMac(string $mac): string {
        $clean = preg_replace('/[^a-fA-F0-9]/', '', $mac);
        if (strlen($clean) !== 12) {
            return strtoupper(trim($mac));
        }
        return strtoupper(implode(':', str_split($clean, 2)));
    }

    // --- Device Operations ---

    public static function getOrCreateDeviceForClient(string $androidId, string $appType, string $appVersion): array {
        $pdo = self::getConnection();
        if (!empty($androidId)) {
            $stmt = $pdo->prepare("SELECT * FROM devices WHERE android_id = ? LIMIT 1");
            $stmt->execute([$androidId]);
            $device = $stmt->fetch();
            if ($device) {
                $up = $pdo->prepare("UPDATE devices SET last_seen = CURRENT_TIMESTAMP, app_version = ? WHERE id = ?");
                $up->execute([$appVersion, $device['id']]);
                return $device;
            }
        }

        $hash = md5($androidId ?: uniqid('dev_', true));
        $mac = strtoupper(sprintf("00:1A:79:%02X:%02X:%02X", hexdec(substr($hash, 0, 2)), hexdec(substr($hash, 2, 2)), hexdec(substr($hash, 4, 2))));
        return self::getOrCreateDeviceManual($mac, $androidId, $appType, $appVersion);
    }

    public static function getOrCreateDeviceManual(string $mac, string $androidId = '', string $appType = 'tv', string $appVersion = '', string $deviceModel = ''): array {
        $mac = self::normalizeMac($mac);
        $pdo = self::getConnection();

        $stmt = $pdo->prepare("SELECT * FROM devices WHERE mac_address = ?");
        $stmt->execute([$mac]);
        $device = $stmt->fetch();

        if ($device) {
            // Playlist edits are not device check-ins.
            if ($appVersion === '') return $device;
            $notes = !empty($deviceModel) ? $deviceModel : ($device['notes'] ?? '');
            $up = $pdo->prepare("UPDATE devices SET last_seen = CURRENT_TIMESTAMP, app_type = ?, app_version = ?, notes = ? WHERE id = ?");
            $up->execute([$appType, $appVersion, $notes, $device['id']]);
            $device['app_type'] = $appType;
            $device['app_version'] = $appVersion;
            $device['notes'] = $notes;
            return $device;
        }

        $deviceKey = str_pad((string)random_int(100000, 999999), 6, '0', STR_PAD_LEFT);
        $trialDays = (int) self::getSetting('trial_days', '7');
        $expireDate = date('Y-m-d', strtotime("+{$trialDays} days"));

        $ins = $pdo->prepare("INSERT INTO devices (mac_address, device_key, android_id, app_type, app_version, expire_date, is_trial, is_paid, parent_control, status, notes)
                               VALUES (?, ?, ?, ?, ?, ?, 1, 0, '0000', 'active', ?)");
        $ins->execute([$mac, $deviceKey, $androidId, $appType, $appVersion, $expireDate, $deviceModel]);

        $stmt = $pdo->prepare("SELECT * FROM devices WHERE mac_address = ?");
        $stmt->execute([$mac]);
        return $stmt->fetch();
    }

    public static function isDeviceExpiredOrDisabled(array $device): array {
        $status = strtolower(trim((string)($device['status'] ?? 'active')));
        $expireDate = trim((string)($device['expire_date'] ?? ''));
        $isLifetime = (!empty($expireDate) && $expireDate >= '2090-01-01');

        if ($status === 'deleted') {
            return [
                'restricted' => true,
                'status'     => 'deleted',
                'reason'     => "Ce compte a été supprimé. Veuillez contacter votre administrateur ou revendeur."
            ];
        }

        if ($status === 'blocked') {
            return [
                'restricted' => true,
                'status'     => 'blocked',
                'reason'     => "Cet appareil a été bloqué ou suspendu. Veuillez contacter votre revendeur."
            ];
        }

        $isDateExpired = false;
        if (!$isLifetime && !empty($expireDate)) {
            $today = date('Y-m-d');
            if ($expireDate < $today) {
                $isDateExpired = true;
            }
        }

        if ($status === 'expired' || $isDateExpired) {
            return [
                'restricted' => true,
                'status'     => 'expired',
                'reason'     => "Votre abonnement a expiré le {$expireDate}. Renouvelez votre appareil sur https://dm.lumineasy.com/device ou contactez votre revendeur."
            ];
        }

        return [
            'restricted' => false,
            'status'     => 'active',
            'reason'     => ''
        ];
    }

    public static function syncExpiredDevices(?int $resellerId = null): int {
        $pdo = self::getConnection();
        $today = date('Y-m-d');
        $sql = "UPDATE devices
                SET status = 'expired'
                WHERE COALESCE(status, 'active') NOT IN ('expired', 'blocked', 'deleted')
                  AND expire_date < '2090-01-01'
                  AND expire_date < ?";
        $params = [$today];
        if ($resellerId !== null && $resellerId > 0) {
            $sql .= " AND reseller_id = ?";
            $params[] = $resellerId;
        }
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->rowCount();
    }

    public static function getDevicesPaginated(array $opts = []): array {
        $pdo = self::getConnection();
        $today = date('Y-m-d');

        $resellerId = isset($opts['reseller_id']) && (int)$opts['reseller_id'] > 0 ? (int)$opts['reseller_id'] : null;
        $statusFilter = trim((string)($opts['status_filter'] ?? 'all'));
        $platform = trim((string)($opts['platform'] ?? ''));
        $resellerFilter = trim((string)($opts['reseller_filter'] ?? ''));
        $search = trim((string)($opts['search'] ?? ''));
        $sort = trim((string)($opts['sort'] ?? 'id_desc'));
        $page = max(1, (int)($opts['page'] ?? 1));
        $perPage = max(5, min(100, (int)($opts['per_page'] ?? 15)));

        // 1. Fetch counts across all statuses (scoped to reseller if logged in as reseller)
        $cntSql = "SELECT
            COALESCE(SUM(CASE WHEN COALESCE(d.status, 'active') != 'deleted' THEN 1 ELSE 0 END), 0) AS cnt_all,
            COALESCE(SUM(CASE WHEN COALESCE(d.status, 'active') = 'active' AND (d.expire_date >= '2090-01-01' OR d.expire_date >= ?) THEN 1 ELSE 0 END), 0) AS cnt_active,
            COALESCE(SUM(CASE WHEN COALESCE(d.status, 'active') = 'active' AND COALESCE(d.is_trial, 0) = 1 AND (d.expire_date >= '2090-01-01' OR d.expire_date >= ?) THEN 1 ELSE 0 END), 0) AS cnt_trial,
            COALESCE(SUM(CASE WHEN COALESCE(d.status, 'active') NOT IN ('blocked', 'deleted') AND (COALESCE(d.status, 'active') = 'expired' OR (d.expire_date < '2090-01-01' AND d.expire_date < ?)) THEN 1 ELSE 0 END), 0) AS cnt_expired,
            COALESCE(SUM(CASE WHEN COALESCE(d.status, 'active') = 'blocked' THEN 1 ELSE 0 END), 0) AS cnt_blocked,
            COALESCE(SUM(CASE WHEN COALESCE(d.status, 'active') = 'deleted' THEN 1 ELSE 0 END), 0) AS cnt_deleted,
            COALESCE(SUM(CASE WHEN COALESCE(d.status, 'active') NOT IN ('expired', 'blocked', 'deleted') AND d.expire_date < '2090-01-01' AND d.expire_date < ? THEN 1 ELSE 0 END), 0) AS cnt_need_disable
            FROM devices d";
        $cntParams = [$today, $today, $today, $today];
        if ($resellerId !== null) {
            $cntSql .= " WHERE d.reseller_id = ?";
            $cntParams[] = $resellerId;
        }
        $cntStmt = $pdo->prepare($cntSql);
        $cntStmt->execute($cntParams);
        $cntRow = $cntStmt->fetch() ?: [];
        $counts = [
            'all'          => (int)($cntRow['cnt_all'] ?? 0),
            'active'       => (int)($cntRow['cnt_active'] ?? 0),
            'trial'        => (int)($cntRow['cnt_trial'] ?? 0),
            'expired'      => (int)($cntRow['cnt_expired'] ?? 0),
            'blocked'      => (int)($cntRow['cnt_blocked'] ?? 0),
            'deleted'      => (int)($cntRow['cnt_deleted'] ?? 0),
            'need_disable' => (int)($cntRow['cnt_need_disable'] ?? 0),
        ];

        // 2. Build dynamic WHERE clauses
        $where = [];
        $params = [];

        if ($resellerId !== null) {
            $where[] = "d.reseller_id = ?";
            $params[] = $resellerId;
        } elseif ($resellerFilter !== '') {
            if ($resellerFilter === 'direct') {
                $where[] = "COALESCE(d.reseller_id, 0) = 0";
            } elseif (ctype_digit($resellerFilter)) {
                $where[] = "d.reseller_id = ?";
                $params[] = (int)$resellerFilter;
            }
        }

        switch ($statusFilter) {
            case 'active':
                $where[] = "COALESCE(d.status, 'active') = 'active' AND (d.expire_date >= '2090-01-01' OR d.expire_date >= ?)";
                $params[] = $today;
                break;
            case 'trial':
                $where[] = "COALESCE(d.status, 'active') = 'active' AND COALESCE(d.is_trial, 0) = 1 AND (d.expire_date >= '2090-01-01' OR d.expire_date >= ?)";
                $params[] = $today;
                break;
            case 'expired':
                $where[] = "COALESCE(d.status, 'active') NOT IN ('blocked', 'deleted') AND (COALESCE(d.status, 'active') = 'expired' OR (d.expire_date < '2090-01-01' AND d.expire_date < ?))";
                $params[] = $today;
                break;
            case 'blocked':
                $where[] = "COALESCE(d.status, 'active') = 'blocked'";
                break;
            case 'deleted':
                $where[] = "COALESCE(d.status, 'active') = 'deleted'";
                break;
            case 'attention':
                $where[] = "COALESCE(d.status, 'active') != 'deleted' AND (d.status IN ('expired','blocked') OR (d.expire_date < '2090-01-01' AND d.expire_date < ?))";
                $params[] = $today;
                break;
            case 'inactive_all':
                $where[] = "(COALESCE(d.status, 'active') IN ('blocked', 'deleted', 'expired') OR (d.expire_date < '2090-01-01' AND d.expire_date < ?))";
                $params[] = $today;
                break;
            case 'all':
            default:
                $where[] = "COALESCE(d.status, 'active') != 'deleted'";
                break;
        }

        if ($platform === 'tv' || $platform === 'mobile') {
            $where[] = "LOWER(COALESCE(d.app_type, 'tv')) = ?";
            $params[] = $platform;
        }

        if ($search !== '' && !empty($opts['mac_only'])) {
            $mac = strtolower(str_replace([':', '-', ' ', '.'], '', $search));
            if (preg_match('/^[a-f0-9]{1,12}$/', $mac)) {
                $where[] = "LOWER(REPLACE(d.mac_address, ':', '')) LIKE ?";
                $params[] = '%' . $mac . '%';
            } else {
                $where[] = '1=0';
            }
        } elseif ($search !== '') {
            $like = '%' . $search . '%';
            $cleanLike = '%' . str_replace([':', '-', ' '], '', $search) . '%';
            $where[] = "(
                LOWER(d.mac_address) LIKE LOWER(?)
                OR LOWER(REPLACE(d.mac_address, ':', '')) LIKE LOWER(?)
                OR EXISTS (SELECT 1 FROM used_lines u WHERE u.mac_address = d.mac_address AND u.ip_address LIKE ?)
                OR LOWER(d.device_key) LIKE LOWER(?)
                OR LOWER(COALESCE(d.notes, '')) LIKE LOWER(?)
                OR LOWER(COALESCE(r.name, '')) LIKE LOWER(?)
                OR LOWER(COALESCE(r.username, '')) LIKE LOWER(?)
                OR EXISTS (
                    SELECT 1 FROM playlists p
                    WHERE (UPPER(p.mac_address) = UPPER(d.mac_address) OR p.device_id = d.id)
                      AND (LOWER(p.name) LIKE LOWER(?) OR LOWER(COALESCE(p.username, '')) LIKE LOWER(?) OR LOWER(COALESCE(p.url, '')) LIKE LOWER(?))
                )
            )";
            array_push($params, $like, $cleanLike, $like, $like, $like, $like, $like, $like, $like, $like);
        }

        $whereSql = !empty($where) ? ("WHERE " . implode(" AND ", $where)) : "";

        // 3. Total matching count
        $countQuery = "SELECT COUNT(*) FROM devices d LEFT JOIN resellers r ON d.reseller_id = r.id {$whereSql}";
        $stCount = $pdo->prepare($countQuery);
        $stCount->execute($params);
        $total = (int)$stCount->fetchColumn();

        $totalPages = max(1, (int)ceil($total / $perPage));
        if ($page > $totalPages) {
            $page = $totalPages;
        }
        $offset = ($page - 1) * $perPage;

        $orderSql = match ($sort) {
            'id_asc'         => 'd.id ASC',
            'last_seen_desc' => 'd.last_seen DESC, d.id DESC',
            'expire_asc'     => 'd.expire_date ASC, d.id DESC',
            'expire_desc'    => 'd.expire_date DESC, d.id DESC',
            'mac_asc'        => 'd.mac_address ASC',
            'status_asc'     => 'COALESCE(d.status, \'active\') ASC, d.expire_date ASC',
            default          => 'd.id DESC',
        };

        $dataQuery = "SELECT d.*, r.name AS reseller_name, r.username AS reseller_username
                      FROM devices d
                      LEFT JOIN resellers r ON d.reseller_id = r.id
                      {$whereSql}
                      ORDER BY {$orderSql}
                      LIMIT {$perPage} OFFSET {$offset}";
        $stData = $pdo->prepare($dataQuery);
        $stData->execute($params);
        $items = $stData->fetchAll();

        // Fetch the latest recorded address only for the visible accounts.
        if ($items) {
            $slots = implode(',', array_fill(0, count($items), '?'));
            $ips = $pdo->prepare("SELECT mac_address, ip_address FROM used_lines WHERE id IN
                (SELECT MAX(id) FROM used_lines WHERE mac_address IN ($slots) GROUP BY mac_address)");
            $ips->execute(array_column($items, 'mac_address'));
            $addresses = $ips->fetchAll(PDO::FETCH_KEY_PAIR);
            foreach ($items as $i => $item) {
                $items[$i]['last_ip'] = $addresses[$item['mac_address']] ?? null;
            }
        }

        // 4. Load playlists only for the devices in this page
        $playlistsByMac = [];
        if (!empty($items)) {
            $macs = [];
            $devIds = [];
            foreach ($items as $it) {
                $macs[] = strtoupper((string)$it['mac_address']);
                $devIds[] = (int)$it['id'];
            }
            $macPh = implode(',', array_fill(0, count($macs), '?'));
            $idPh = implode(',', array_fill(0, count($devIds), '?'));
            $plStmt = $pdo->prepare("SELECT * FROM playlists WHERE UPPER(mac_address) IN ({$macPh}) OR device_id IN ({$idPh}) ORDER BY id DESC");
            $plStmt->execute(array_merge($macs, $devIds));
            $allPagePls = $plStmt->fetchAll();

            // Index device_id -> mac for fallback linking
            $idToMac = [];
            foreach ($items as $it) {
                $idToMac[(int)$it['id']] = strtoupper((string)$it['mac_address']);
            }
            foreach ($allPagePls as $pl) {
                $kMac = strtoupper((string)$pl['mac_address']);
                if (!isset($playlistsByMac[$kMac])) {
                    $playlistsByMac[$kMac] = [];
                }
                $playlistsByMac[$kMac][] = $pl;
                $plDevId = (int)($pl['device_id'] ?? 0);
                if ($plDevId > 0 && isset($idToMac[$plDevId]) && $idToMac[$plDevId] !== $kMac) {
                    $playlistsByMac[$idToMac[$plDevId]][] = $pl;
                }
            }
        }

        return [
            'items'            => $items,
            'total'            => $total,
            'page'             => $page,
            'per_page'         => $perPage,
            'total_pages'      => $totalPages,
            'counts'           => $counts,
            'playlists_by_mac' => $playlistsByMac,
        ];
    }

    public static function getAllDevices(?int $resellerId = null): array {
        $pdo = self::getConnection();
        if ($resellerId !== null && $resellerId > 0) {
            $stmt = $pdo->prepare("SELECT d.*, r.name AS reseller_name, r.username AS reseller_username 
                                    FROM devices d 
                                    LEFT JOIN resellers r ON d.reseller_id = r.id 
                                    WHERE d.reseller_id = ? 
                                    ORDER BY d.id DESC");
            $stmt->execute([$resellerId]);
            return $stmt->fetchAll();
        }
        return $pdo->query("SELECT d.*, r.name AS reseller_name, r.username AS reseller_username 
                            FROM devices d 
                            LEFT JOIN resellers r ON d.reseller_id = r.id 
                            ORDER BY d.id DESC")->fetchAll();
    }

    public static function getDeviceById(int $id): ?array {
        $pdo = self::getConnection();
        $stmt = $pdo->prepare("SELECT * FROM devices WHERE id = ?");
        $stmt->execute([$id]);
        $res = $stmt->fetch();
        return $res ?: null;
    }

    public static function getDeviceByMac(string $mac): ?array {
        $mac = self::normalizeMac($mac);
        $pdo = self::getConnection();
        $stmt = $pdo->prepare("SELECT * FROM devices WHERE mac_address = ?");
        $stmt->execute([$mac]);
        $res = $stmt->fetch();
        return $res ?: null;
    }

    public static function getDeviceByMacAndKey(string $mac, string $deviceKey, bool $autoCreateIfMissing = false): ?array {
        $mac = self::normalizeMac($mac);
        $deviceKey = trim($deviceKey);
        $pdo = self::getConnection();
        $stmt = $pdo->prepare("SELECT * FROM devices WHERE mac_address = ?");
        $stmt->execute([$mac]);
        $device = $stmt->fetch();
        if ($device) {
            if ($device['device_key'] === $deviceKey) {
                return $device;
            }
            return null;
        }
        if ($autoCreateIfMissing && strlen($deviceKey) === 6 && ctype_digit($deviceKey)) {
            $trialDays = (int) self::getSetting('trial_days', '7');
            $expireDate = date('Y-m-d', strtotime("+{$trialDays} days"));
            $ins = $pdo->prepare("INSERT INTO devices (mac_address, device_key, android_id, app_type, app_version, expire_date, is_trial, is_paid, parent_control, status)
                                   VALUES (?, ?, '', 'tv', '1.0.0', ?, 1, 0, '0000', 'active')");
            $ins->execute([$mac, $deviceKey, $expireDate]);
            return self::getDeviceByMac($mac);
        }
        return null;
    }

    public static function updateDevice(int $id, array $data): bool {
        $pdo = self::getConnection();
        $fields = [];
        $params = [];
        foreach ($data as $k => $v) {
            $fields[] = "{$k} = ?";
            $params[] = $v;
        }
        $params[] = $id;
        $sql = "UPDATE devices SET " . implode(', ', $fields) . " WHERE id = ?";
        return $pdo->prepare($sql)->execute($params);
    }

    public static function deleteDevice(int $id, bool $permanent = false): bool {
        $pdo = self::getConnection();
        $stmt = $pdo->prepare("SELECT mac_address FROM devices WHERE id = ?");
        $stmt->execute([$id]);
        $mac = $stmt->fetchColumn();

        if ($permanent) {
            if ($mac) {
                $delP = $pdo->prepare("DELETE FROM playlists WHERE UPPER(mac_address) = UPPER(?) OR device_id = ?");
                $delP->execute([$mac, $id]);
            }
            $stmt = $pdo->prepare("DELETE FROM devices WHERE id = ?");
            return $stmt->execute([$id]);
        }

        // Soft-delete so deleted accounts can be audited/restored AND cannot auto-claim a new free trial
        $stmt = $pdo->prepare("UPDATE devices SET status = 'deleted', deleted_at = CURRENT_TIMESTAMP WHERE id = ?");
        return $stmt->execute([$id]);
    }

    public static function bulkDevices(array $ids, string $action, string $date, ?int $resellerId): int {
        if (!$ids || count($ids) > 100 || ($resellerId !== null && $resellerId <= 0)) {
            throw new Exception('Sélection invalide. Choisissez de 1 à 100 comptes.');
        }
        foreach ($ids as $id) {
            if (!is_string($id) || !ctype_digit($id) || (int)$id < 1) {
                throw new Exception('Identifiant invalide.');
            }
        }
        $params = [];
        $condition = "status <> 'deleted'";
        switch ($action) {
            case 'block':
                $set = "status = 'blocked'";
                $condition = "status IN ('active','expired')";
                break;
            case 'restore':
            case 'unblock':
                $condition = $action === 'restore' ? "status = 'deleted'" : "status = 'blocked'";
                $set = "status = CASE WHEN expire_date < ? THEN 'expired' ELSE 'active' END, deleted_at = NULL";
                $params[] = date('Y-m-d');
                break;
            case 'delete':
                $set = "status = 'deleted', deleted_at = CURRENT_TIMESTAMP";
                break;
            case 'expiry':
                $parsed = DateTimeImmutable::createFromFormat('!Y-m-d', $date);
                if ($resellerId !== null || !$parsed || $parsed->format('Y-m-d') !== $date) {
                    throw new Exception('Date invalide ou accès refusé.');
                }
                $set = "expire_date = ?, status = CASE WHEN status = 'blocked' THEN 'blocked' ELSE ? END";
                $params = [$date, $date < date('Y-m-d') ? 'expired' : 'active'];
                break;
            default:
                throw new Exception('Choisissez une action.');
        }
        $slots = implode(',', array_fill(0, count($ids), '?'));
        $sql = "UPDATE devices SET $set WHERE $condition AND id IN ($slots)";
        $params = array_merge($params, array_values($ids));
        if ($resellerId !== null) {
            $sql .= ' AND reseller_id = ?';
            $params[] = $resellerId;
        }
        $stmt = self::getConnection()->prepare($sql);
        $stmt->execute($params);
        return $stmt->rowCount();
    }

    public static function restoreDevice(int $id): bool {
        $device = self::getDeviceById($id);
        if (!$device) return false;
        $expireDate = trim((string)($device['expire_date'] ?? ''));
        $today = date('Y-m-d');
        $nextStatus = ($expireDate >= '2090-01-01' || $expireDate >= $today) ? 'active' : 'expired';
        $pdo = self::getConnection();
        $stmt = $pdo->prepare("UPDATE devices SET status = ?, deleted_at = NULL WHERE id = ?");
        return $stmt->execute([$nextStatus, $id]);
    }

    public static function activateSubscription(int $deviceId, string $type, ?int $resellerId = null): array {
        return self::atomic(fn() => self::runActivateSubscription($deviceId, $type, $resellerId));
    }

    private static function runActivateSubscription(int $deviceId, string $type, ?int $resellerId = null, ?int $orderId = null): array {
        $device = self::getDeviceById($deviceId);
        if (!$device) {
            return ['status' => false, 'message' => 'Device not found'];
        }

        $pdo = self::getConnection();

        // Check reseller credit requirements
        if ($resellerId !== null && $resellerId > 0) {
            $reseller = self::getReseller($resellerId);
            if (!$reseller) {
                return ['status' => false, 'message' => 'Unauthorized reseller'];
            }

            $creditCost = match($type) {
                'trial_7d' => 0,
                'sub_1y' => 1,
                'sub_lifetime' => 2,
                default => 0
            };

            if ($creditCost > 0 && ($reseller['credits'] < $creditCost)) {
                return ['status' => false, 'message' => "Insufficient credits. Required: {$creditCost}, Available: {$reseller['credits']}"];
            }

            if ($creditCost > 0) {
                $deduct = $pdo->prepare("UPDATE resellers SET credits = credits - ? WHERE id = ?");
                $deduct->execute([$creditCost, $resellerId]);
            }
        }

        $now = time();
        $currentExpiry = strtotime($device['expire_date']);
        $baseTime = ($currentExpiry > $now) ? $currentExpiry : $now;

        switch ($type) {
            case 'trial_7d':
                $newExpiry = date('Y-m-d', strtotime('+7 days', $now));
                self::updateDevice($deviceId, [
                    'expire_date' => $newExpiry,
                    'is_trial' => 1,
                    'is_paid' => 0,
                    'status' => 'active',
                    'deleted_at' => null
                ]);
                return ['status' => true, 'message' => "7-Day Trial activated successfully until {$newExpiry}"];

            case 'sub_1y':
                $newExpiry = date('Y-m-d', strtotime('+1 year', $baseTime));
                self::updateDevice($deviceId, [
                    'expire_date' => $newExpiry,
                    'is_trial' => 0,
                    'is_paid' => 1,
                    'status' => 'active',
                    'deleted_at' => null
                ]);
                self::logActivation('activated', $device['mac_address'], $type, $orderId);
                return ['status' => true, 'message' => "1-Year subscription activated until {$newExpiry}"];

            case 'sub_lifetime':
                $newExpiry = '2099-12-31';
                self::updateDevice($deviceId, [
                    'expire_date' => $newExpiry,
                    'is_trial' => 0,
                    'is_paid' => 1,
                    'status' => 'active',
                    'deleted_at' => null
                ]);
                self::logActivation('activated', $device['mac_address'], $type, $orderId);
                return ['status' => true, 'message' => "Lifetime subscription activated!"];

            case 'toggle_status':
                $today = date('Y-m-d');
                $exp = trim((string)($device['expire_date'] ?? ''));
                $isExp = ($exp < '2090-01-01' && $exp < $today);
                if ($device['status'] === 'blocked') {
                    $newStatus = $isExp ? 'expired' : 'active';
                } else {
                    $newStatus = 'blocked';
                }
                self::updateDevice($deviceId, ['status' => $newStatus, 'deleted_at' => null]);
                return ['status' => true, 'message' => "Device status changed to {$newStatus}"];

            default:
                return ['status' => false, 'message' => 'Unknown activation type'];
        }
    }

    // --- Reseller Operations ---

    public static function getAllResellers(): array {
        $pdo = self::getConnection();
        return $pdo->query("SELECT * FROM resellers ORDER BY id DESC")->fetchAll();
    }

    public static function getReseller(int $id): ?array {
        $pdo = self::getConnection();
        $stmt = $pdo->prepare("SELECT * FROM resellers WHERE id = ?");
        $stmt->execute([$id]);
        $res = $stmt->fetch();
        return $res ?: null;
    }

    public static function getResellerByUsername(string $username): ?array {
        $pdo = self::getConnection();
        $stmt = $pdo->prepare("SELECT * FROM resellers WHERE username = ?");
        $stmt->execute([trim($username)]);
        $res = $stmt->fetch();
        return $res ?: null;
    }

    public static function addReseller(string $username, string $password, string $name, int $credits): bool {
        $pdo = self::getConnection();
        $hash = password_hash($password, PASSWORD_BCRYPT);
        $stmt = $pdo->prepare("INSERT INTO resellers (username, password, name, credits, status) VALUES (?, ?, ?, ?, 'active')");
        return $stmt->execute([trim($username), $hash, trim($name), $credits]);
    }

    public static function updateReseller(int $id, string $name, int $credits, string $status, ?string $newPassword = null): bool {
        $pdo = self::getConnection();
        if (!empty($newPassword)) {
            $hash = password_hash($newPassword, PASSWORD_BCRYPT);
            $stmt = $pdo->prepare("UPDATE resellers SET name = ?, credits = ?, status = ?, password = ? WHERE id = ?");
            return $stmt->execute([$name, $credits, $status, $hash, $id]);
        }
        $stmt = $pdo->prepare("UPDATE resellers SET name = ?, credits = ?, status = ? WHERE id = ?");
        return $stmt->execute([$name, $credits, $status, $id]);
    }

    public static function deleteReseller(int $id): bool {
        $pdo = self::getConnection();
        $stmt = $pdo->prepare("DELETE FROM resellers WHERE id = ?");
        return $stmt->execute([$id]);
    }

    // --- Playlist Operations ---

    public static function getPlaylistsForDevice(string $mac): array {
        $mac = self::normalizeMac($mac);
        $cleanMac = str_replace([':', '-'], '', $mac);
        $pdo = self::getConnection();

        // 1. Direct match by mac_address (case-insensitive & stripped)
        $stmt = $pdo->prepare("SELECT * FROM playlists 
                               WHERE mac_address = ? 
                                  OR UPPER(mac_address) = UPPER(?) 
                                  OR REPLACE(REPLACE(mac_address, ':', ''), '-', '') = ? 
                               ORDER BY id DESC");
        $stmt->execute([$mac, $mac, $cleanMac]);
        $pls = $stmt->fetchAll();
        if (!empty($pls)) {
            return $pls;
        }

        // 2. Fallback: match via device_id link
        $stmtDev = $pdo->prepare("SELECT id FROM devices 
                                  WHERE mac_address = ? 
                                     OR UPPER(mac_address) = UPPER(?) 
                                     OR REPLACE(REPLACE(mac_address, ':', ''), '-', '') = ? 
                                  LIMIT 1");
        $stmtDev->execute([$mac, $mac, $cleanMac]);
        $devId = $stmtDev->fetchColumn();
        if ($devId) {
            $stmt2 = $pdo->prepare("SELECT * FROM playlists WHERE device_id = ? ORDER BY id DESC");
            $stmt2->execute([$devId]);
            $pls = $stmt2->fetchAll();
            if (!empty($pls)) {
                return $pls;
            }
        }

        return [];
    }

    public static function countPlaylists(?int $resellerId): int {
        $sql = "SELECT COUNT(*) FROM playlists p";
        if ($resellerId !== null) {
            $sql .= " JOIN devices d ON d.mac_address = p.mac_address WHERE d.reseller_id = ?";
        }
        $stmt = self::getConnection()->prepare($sql);
        $stmt->execute($resellerId === null ? [] : [$resellerId]);
        return (int)$stmt->fetchColumn();
    }

    public static function getAllPlaylists(?int $resellerId = null): array {
        $pdo = self::getConnection();
        if ($resellerId !== null && $resellerId > 0) {
            $stmt = $pdo->prepare("SELECT p.*, d.expire_date as device_expiry, d.is_paid, d.status as device_status 
                                   FROM playlists p 
                                   INNER JOIN devices d ON p.mac_address = d.mac_address 
                                   WHERE d.reseller_id = ? 
                                   ORDER BY p.id DESC");
            $stmt->execute([$resellerId]);
            return $stmt->fetchAll();
        }

        return $pdo->query("SELECT p.*, d.expire_date as device_expiry, d.is_paid, d.status as device_status 
                            FROM playlists p 
                            LEFT JOIN devices d ON p.mac_address = d.mac_address 
                            ORDER BY p.id DESC")->fetchAll();
    }

    public static function getPlaylistById(int $id): ?array {
        $pdo = self::getConnection();
        $stmt = $pdo->prepare("SELECT * FROM playlists WHERE id = ?");
        $stmt->execute([$id]);
        $p = $stmt->fetch();
        return $p ?: null;
    }

    public static function addIboUser(int $dnsId, string $mac, string $username, string $password, ?int $resellerId = null): bool {
        $mac = self::normalizeMac($mac);
        $device = self::getOrCreateDeviceManual($mac);

        if ($resellerId !== null && $resellerId > 0) {
            self::updateDevice($device['id'], ['reseller_id' => $resellerId]);
        }

        $pdo = self::getConnection();
        $dnsStmt = $pdo->prepare("SELECT * FROM dns WHERE id = ?");
        $dnsStmt->execute([$dnsId]);
        $dns = $dnsStmt->fetch();
        if (!$dns) {
            throw new Exception("Selected DNS not found.");
        }

        $dnsUrl = rtrim($dns['url'], '/');
        $playlistUrl = "{$dnsUrl}/player_api.php?username=" . urlencode($username) . "&password=" . urlencode($password);
        $name = $dns['name'] . " (" . $username . ")";

        $stmt = $pdo->prepare("INSERT INTO playlists (device_id, mac_address, name, type, url, dns_id, username, password, expiry)
                               VALUES (?, ?, ?, 'ibo', ?, ?, ?, ?, ?)");
        return $stmt->execute([
            $device['id'],
            $mac,
            $name,
            $playlistUrl,
            $dnsId,
            $username,
            $password,
            $device['expire_date']
        ]);
    }

    public static function addM3uUser(string $mac, string $name, string $m3uUrl, ?int $resellerId = null): bool {
        $mac = self::normalizeMac($mac);
        $device = self::getOrCreateDeviceManual($mac);

        if ($resellerId !== null && $resellerId > 0) {
            self::updateDevice($device['id'], ['reseller_id' => $resellerId]);
        }

        $pdo = self::getConnection();
        $stmt = $pdo->prepare("INSERT INTO playlists (device_id, mac_address, name, type, url, expiry)
                               VALUES (?, ?, ?, 'm3u', ?, ?)");
        return $stmt->execute([
            $device['id'],
            $mac,
            $name,
            $m3uUrl,
            $device['expire_date']
        ]);
    }

    public static function addXtreamPlaylist(string $mac, string $name, string $serverUrl, string $username, string $password, bool $isProtected = false): bool {
        $mac = self::normalizeMac($mac);
        $device = self::getOrCreateDeviceManual($mac);
        $pdo = self::getConnection();

        $serverUrl = rtrim(trim($serverUrl), '/');
        $stmtDns = $pdo->prepare("SELECT id FROM dns WHERE url = ? LIMIT 1");
        $stmtDns->execute([$serverUrl]);
        $dnsId = $stmtDns->fetchColumn();
        if (!$dnsId) {
            $host = parse_url($serverUrl, PHP_URL_HOST) ?: 'Custom Xtream Server';
            $insDns = $pdo->prepare("INSERT INTO dns (name, url) VALUES (?, ?)");
            $insDns->execute([$host, $serverUrl]);
            $dnsId = (int)$pdo->lastInsertId();
        }

        $playlistUrl = "{$serverUrl}/player_api.php?username=" . urlencode($username) . "&password=" . urlencode($password);
        $playlistName = trim($name) ?: ('Xtream (' . $username . ')');
        $prot = $isProtected ? '1' : '0';

        $stmt = $pdo->prepare("INSERT INTO playlists (device_id, mac_address, name, type, url, dns_id, username, password, is_protected, expiry)
                               VALUES (?, ?, ?, 'ibo', ?, ?, ?, ?, ?, ?)");
        return $stmt->execute([
            $device['id'],
            $mac,
            $playlistName,
            $playlistUrl,
            (int)$dnsId,
            $username,
            $password,
            $prot,
            $device['expire_date']
        ]);
    }

    public static function addM3uPlaylist(string $mac, string $name, string $m3uUrl, bool $isProtected = false): bool {
        $mac = self::normalizeMac($mac);
        $device = self::getOrCreateDeviceManual($mac);
        $pdo = self::getConnection();
        $prot = $isProtected ? '1' : '0';

        $stmt = $pdo->prepare("INSERT INTO playlists (device_id, mac_address, name, type, url, is_protected, expiry)
                               VALUES (?, ?, ?, 'm3u', ?, ?, ?)");
        return $stmt->execute([
            $device['id'],
            $mac,
            trim($name) ?: 'My M3U Playlist',
            trim($m3uUrl),
            $prot,
            $device['expire_date']
        ]);
    }

    public static function togglePlaylistProtection(int $id, string $mac): bool {
        $mac = self::normalizeMac($mac);
        $pdo = self::getConnection();
        $stmt = $pdo->prepare("SELECT is_protected FROM playlists WHERE id = ? AND mac_address = ?");
        $stmt->execute([$id, $mac]);
        $curr = $stmt->fetchColumn();
        if ($curr === false) return false;
        $next = ($curr === '1') ? '0' : '1';
        $up = $pdo->prepare("UPDATE playlists SET is_protected = ? WHERE id = ? AND mac_address = ?");
        return $up->execute([$next, $id, $mac]);
    }

    public static function updatePlaylist(int $id, array $data): bool {
        $pdo = self::getConnection();
        $fields = [];
        $params = [];
        foreach ($data as $k => $v) {
            $fields[] = "{$k} = ?";
            $params[] = $v;
        }
        $params[] = $id;
        $sql = "UPDATE playlists SET " . implode(', ', $fields) . " WHERE id = ?";
        return $pdo->prepare($sql)->execute($params);
    }

    public static function editPlaylistFromPanel(int $id, array $input, ?int $resellerId = null): array {
        $pl = self::getPlaylistById($id);
        if (!$pl) {
            return ['status' => false, 'message' => 'Playlist introuvable.'];
        }

        if ($resellerId !== null && $resellerId > 0) {
            $dev = !empty($pl['device_id']) ? self::getDeviceById((int)$pl['device_id']) : self::getDeviceByMac((string)$pl['mac_address']);
            if (!$dev || (int)$dev['reseller_id'] !== $resellerId) {
                return ['status' => false, 'message' => 'Accès refusé pour modifier cette playlist.'];
            }
        }

        $pdo = self::getConnection();
        $name = trim((string)($input['name'] ?? $pl['name']));
        if ($name === '') {
            $name = 'Ma Playlist';
        }
        $type = strtolower(trim((string)($input['type'] ?? $pl['type'])));
        if ($type !== 'ibo' && $type !== 'm3u') {
            $type = 'm3u';
        }
        $isProtected = !empty($input['is_protected']) ? '1' : '0';

        if ($type === 'ibo') {
            $dnsId = (int)($input['dns_id'] ?? 0);
            $serverUrl = rtrim(trim((string)($input['server_url'] ?? '')), '/');
            $username = trim((string)($input['username'] ?? ''));
            $password = trim((string)($input['password'] ?? ''));

            if ($dnsId > 0) {
                $stDns = $pdo->prepare("SELECT * FROM dns WHERE id = ?");
                $stDns->execute([$dnsId]);
                $dnsRow = $stDns->fetch();
                if ($dnsRow) {
                    $serverUrl = rtrim(trim((string)$dnsRow['url']), '/');
                }
            }

            if ($serverUrl === '' || $username === '' || $password === '') {
                return ['status' => false, 'message' => 'Serveur DNS, identifiant et mot de passe requis pour Xtream.'];
            }
            if (!str_starts_with(strtolower($serverUrl), 'http://') && !str_starts_with(strtolower($serverUrl), 'https://')) {
                $serverUrl = 'http://' . $serverUrl;
            }

            if ($dnsId <= 0) {
                $stFind = $pdo->prepare("SELECT id FROM dns WHERE url = ? LIMIT 1");
                $stFind->execute([$serverUrl]);
                $dnsId = (int)($stFind->fetchColumn() ?: 0);
                if ($dnsId <= 0) {
                    $host = parse_url($serverUrl, PHP_URL_HOST) ?: 'Custom Xtream Server';
                    $insDns = $pdo->prepare("INSERT INTO dns (name, url) VALUES (?, ?)");
                    $insDns->execute([$host, $serverUrl]);
                    $dnsId = (int)$pdo->lastInsertId();
                }
            }

            $url = "{$serverUrl}/player_api.php?username=" . urlencode($username) . "&password=" . urlencode($password);
            self::updatePlaylist($id, [
                'name'         => $name,
                'type'         => 'ibo',
                'url'          => $url,
                'dns_id'       => $dnsId,
                'username'     => $username,
                'password'     => $password,
                'is_protected' => $isProtected
            ]);
            return ['status' => true, 'message' => "Playlist Xtream '{$name}' mise à jour avec succès !"];
        } else {
            $url = trim((string)($input['url'] ?? ''));
            if ($url === '' || strlen($url) < 8) {
                return ['status' => false, 'message' => 'Veuillez fournir une URL M3U valide ou uploader un fichier.'];
            }
            if (!str_starts_with(strtolower($url), 'http://') && !str_starts_with(strtolower($url), 'https://')) {
                $url = 'http://' . $url;
            }

            self::updatePlaylist($id, [
                'name'         => $name,
                'type'         => 'm3u',
                'url'          => $url,
                'dns_id'       => null,
                'username'     => '',
                'password'     => '',
                'is_protected' => $isProtected
            ]);
            return ['status' => true, 'message' => "Playlist M3U '{$name}' mise à jour avec succès !"];
        }
    }

    public static function deletePlaylist(int $id, ?string $mac = null): bool {
        $pdo = self::getConnection();
        if ($mac !== null) {
            $mac = self::normalizeMac($mac);
            $stmt = $pdo->prepare("DELETE FROM playlists WHERE id = ? AND mac_address = ?");
            return $stmt->execute([$id, $mac]);
        }
        $stmt = $pdo->prepare("DELETE FROM playlists WHERE id = ?");
        return $stmt->execute([$id]);
    }

    // --- DNS Operations ---

    public static function getAllDns(): array {
        $pdo = self::getConnection();
        return $pdo->query("SELECT * FROM dns ORDER BY id ASC")->fetchAll();
    }

    public static function addDns(string $name, string $url): bool {
        $pdo = self::getConnection();
        $stmt = $pdo->prepare("INSERT INTO dns (name, url) VALUES (?, ?)");
        return $stmt->execute([$name, $url]);
    }

    public static function deleteDns(int $id): bool {
        $pdo = self::getConnection();
        $stmt = $pdo->prepare("DELETE FROM dns WHERE id = ?");
        return $stmt->execute([$id]);
    }

    // --- Used Lines Activity Tracking ---

    public static function recordLineActivity(string $mac, ?int $playlistId = null, ?string $streamId = null, ?string $type = null, ?string $ip = null, ?string $ua = null): void {
        try {
            $pdo = self::getConnection();
            $mac = self::normalizeMac($mac);
            $ip = $ip ?: ($_SERVER['REMOTE_ADDR'] ?? '127.0.0.1');
            $ua = $ua ?: ($_SERVER['HTTP_USER_AGENT'] ?? 'Dreamania Player');

            $stmt = $pdo->prepare("INSERT INTO used_lines (mac_address, playlist_id, stream_id, stream_type, ip_address, user_agent, last_active)
                                   VALUES (?, ?, ?, ?, ?, ?, CURRENT_TIMESTAMP)");
            $stmt->execute([$mac, $playlistId, $streamId, $type, $ip, $ua]);
        } catch (Throwable $e) {}
    }

    public static function getRecentLineActivity(int $limit = 50): array {
        $pdo = self::getConnection();
        $limit = max(1, min(500, $limit));
        $stmt = $pdo->query("SELECT * FROM used_lines ORDER BY id DESC LIMIT {$limit}");
        return $stmt->fetchAll();
    }

    // --- Order & Activation Operations ---

    private static function atomic(callable $action) {
        $pdo = self::getConnection();
        $pdo->beginTransaction();
        try {
            $result = $action();
            if (is_array($result) && !$result['status']) {
                $pdo->rollBack();
            } else {
                $pdo->commit();
            }
            return $result;
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            throw $e;
        }
    }

    private static function logActivation(string $kind, ?string $mac, string $plan, ?int $orderId): void {
        self::getConnection()->prepare("INSERT INTO activation_events (kind, mac_address, plan, order_id) VALUES (?, ?, ?, ?)")
            ->execute([$kind, $mac, $plan, $orderId]);
    }

    public static function activationFeed(): array {
        $pdo = self::getConnection();
        return [
            'events' => $pdo->query("SELECT * FROM activation_events ORDER BY id DESC LIMIT 30")->fetchAll(PDO::FETCH_ASSOC),
            'pending' => (int)$pdo->query("SELECT COUNT(*) FROM orders WHERE status = 'pending'")->fetchColumn()
        ];
    }

    public static function createOrder(array $data): int {
        return self::atomic(fn() => self::runCreateOrder($data));
    }

    private static function runCreateOrder(array $data): int {
        $pdo = self::getConnection();
        $stmt = $pdo->prepare("INSERT INTO orders (
            order_type, mac_address, device_key, reseller_id, plan, amount_dh, credits,
            payment_method, customer_name, customer_email, customer_phone, transaction_ref,
            proof_file, status, admin_notes, created_at, updated_at
        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'pending', ?, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP)" . (self::$driver === 'pgsql' ? ' RETURNING id' : ''));

        $stmt->execute([
            $data['order_type'] ?? 'client',
            !empty($data['mac_address']) ? self::normalizeMac($data['mac_address']) : null,
            $data['device_key'] ?? null,
            (int)($data['reseller_id'] ?? 0),
            $data['plan'] ?? 'sub_1y',
            (float)($data['amount_dh'] ?? 0.0),
            (int)($data['credits'] ?? 0),
            $data['payment_method'] ?? 'rib',
            $data['customer_name'] ?? null,
            $data['customer_email'] ?? null,
            $data['customer_phone'] ?? null,
            $data['transaction_ref'] ?? null,
            $data['proof_file'] ?? null,
            $data['admin_notes'] ?? null
        ]);

        $id = (int)(self::$driver === 'pgsql' ? $stmt->fetchColumn() : $pdo->lastInsertId());
        if (($data['order_type'] ?? 'client') === 'client') {
            self::logActivation('requested', self::normalizeMac($data['mac_address'] ?? ''), $data['plan'] ?? 'sub_1y', $id);
        }
        return $id;
    }

    public static function getAllOrders(?string $type = null, ?string $status = null): array {
        $pdo = self::getConnection();
        $sql = "SELECT o.*, r.username as reseller_username, r.name as reseller_name 
                FROM orders o 
                LEFT JOIN resellers r ON o.reseller_id = r.id";
        $where = [];
        $params = [];
        if ($type) {
            $where[] = "o.order_type = ?";
            $params[] = $type;
        }
        if ($status) {
            $where[] = "o.status = ?";
            $params[] = $status;
        }
        if (!empty($where)) {
            $sql .= " WHERE " . implode(' AND ', $where);
        }
        $sql .= " ORDER BY o.id DESC";

        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public static function getOrderById(int $id): ?array {
        $pdo = self::getConnection();
        $stmt = $pdo->prepare("SELECT o.*, r.username as reseller_username, r.name as reseller_name 
                               FROM orders o 
                               LEFT JOIN resellers r ON o.reseller_id = r.id 
                               WHERE o.id = ?");
        $stmt->execute([$id]);
        $order = $stmt->fetch();
        return $order ?: null;
    }

    public static function getOrdersForDevice(string $mac): array {
        $mac = self::normalizeMac($mac);
        $pdo = self::getConnection();
        $stmt = $pdo->prepare("SELECT * FROM orders WHERE mac_address = ? ORDER BY id DESC");
        $stmt->execute([$mac]);
        return $stmt->fetchAll();
    }

    public static function getOrdersForReseller(int $resellerId): array {
        $pdo = self::getConnection();
        $stmt = $pdo->prepare("SELECT * FROM orders WHERE reseller_id = ? ORDER BY id DESC");
        $stmt->execute([$resellerId]);
        return $stmt->fetchAll();
    }

    public static function approveOrder(int $id, ?string $adminNotes = null): array {
        return self::atomic(fn() => self::runApproveOrder($id, $adminNotes));
    }

    private static function runApproveOrder(int $id, ?string $adminNotes = null): array {
        $pdo = self::getConnection();
        $claim = $pdo->prepare("UPDATE orders SET status = 'approved', admin_notes = COALESCE(?, admin_notes), updated_at = CURRENT_TIMESTAMP WHERE id = ? AND status = 'pending'");
        $claim->execute([$adminNotes, $id]);
        if ($claim->rowCount() !== 1) {
            return ['status' => false, 'message' => 'Order missing or already processed'];
        }
        $order = self::getOrderById($id);

        if ($order['order_type'] === 'client') {
            if (empty($order['mac_address'])) {
                return ['status' => false, 'message' => 'No MAC address associated with this client order'];
            }
            $mac = self::normalizeMac($order['mac_address']);
            $device = self::getOrCreateDeviceManual($mac);
            $plan = $order['plan'] ?: 'sub_1y';
            if (!in_array($plan, ['sub_1y', 'sub_lifetime'], true)) {
                return ['status' => false, 'message' => 'Invalid plan'];
            }
            $actRes = self::runActivateSubscription($device['id'], $plan, null, $id);
            if (!$actRes['status']) {
                return ['status' => false, 'message' => 'Failed to activate device: ' . $actRes['message']];
            }
        } elseif ($order['order_type'] === 'reseller') {
            $resellerId = (int)$order['reseller_id'];
            $credits = (int)$order['credits'];
            if ($resellerId <= 0 || $credits <= 0) {
                return ['status' => false, 'message' => 'Invalid reseller order data'];
            }
            $up = $pdo->prepare("UPDATE resellers SET credits = credits + ? WHERE id = ?");
            $up->execute([$credits, $resellerId]);
            if (!$up->rowCount()) return ['status' => false, 'message' => 'Reseller missing'];
        } else {
            return ['status' => false, 'message' => 'Invalid order type'];
        }

        return ['status' => true, 'message' => 'Order approved and activated successfully'];
    }

    public static function rejectOrder(int $id, ?string $adminNotes = null): bool {
        $pdo = self::getConnection();
        $notes = $adminNotes ?: 'Rejected by admin';
        $stmt = $pdo->prepare("UPDATE orders SET status = 'rejected', admin_notes = ?, updated_at = CURRENT_TIMESTAMP WHERE id = ? AND status = 'pending'");
        $stmt->execute([$notes, $id]);
        return $stmt->rowCount() === 1;
    }

    public static function addResellerCredits(int $resellerId, int $credits): bool {
        $pdo = self::getConnection();
        $stmt = $pdo->prepare("UPDATE resellers SET credits = credits + ? WHERE id = ?");
        return $stmt->execute([$credits, $resellerId]);
    }

    // --- Reseller Announcements & Broadcast Messages ---

    public static function getLatestResellerMessage(): ?array {
        $pdo = self::getConnection();
        $stmt = $pdo->prepare("SELECT * FROM reseller_messages WHERE is_active = 1 ORDER BY id DESC LIMIT 1");
        $stmt->execute();
        $res = $stmt->fetch();
        return $res ?: null;
    }

    public static function getAllResellerMessages(bool $activeOnly = false): array {
        $pdo = self::getConnection();
        $sql = "SELECT * FROM reseller_messages " . ($activeOnly ? "WHERE is_active = 1 " : "") . "ORDER BY id DESC";
        return $pdo->query($sql)->fetchAll();
    }

    public static function getResellerMessageById(int $id): ?array {
        $pdo = self::getConnection();
        $stmt = $pdo->prepare("SELECT * FROM reseller_messages WHERE id = ?");
        $stmt->execute([$id]);
        $res = $stmt->fetch();
        return $res ?: null;
    }

    public static function addResellerMessage(string $type, string $badge, string $title, string $content, ?string $changelog = null, ?string $actionNotes = null, int $isActive = 1): int {
        $pdo = self::getConnection();
        $stmt = $pdo->prepare("INSERT INTO reseller_messages (type, badge, title, content, changelog, action_notes, is_active) VALUES (?, ?, ?, ?, ?, ?, ?)");
        $stmt->execute([$type, $badge, $title, $content, $changelog, $actionNotes, $isActive]);
        return (int)$pdo->lastInsertId();
    }

    public static function updateResellerMessage(int $id, string $type, string $badge, string $title, string $content, ?string $changelog = null, ?string $actionNotes = null, int $isActive = 1): bool {
        $pdo = self::getConnection();
        $stmt = $pdo->prepare("UPDATE reseller_messages SET type = ?, badge = ?, title = ?, content = ?, changelog = ?, action_notes = ?, is_active = ?, updated_at = CURRENT_TIMESTAMP WHERE id = ?");
        return $stmt->execute([$type, $badge, $title, $content, $changelog, $actionNotes, $isActive, $id]);
    }

    public static function toggleResellerMessageStatus(int $id): bool {
        $pdo = self::getConnection();
        $stmt = $pdo->prepare("UPDATE reseller_messages SET is_active = CASE WHEN is_active = 1 THEN 0 ELSE 1 END, updated_at = CURRENT_TIMESTAMP WHERE id = ?");
        return $stmt->execute([$id]);
    }

    public static function deleteResellerMessage(int $id): bool {
        $pdo = self::getConnection();
        $stmt = $pdo->prepare("DELETE FROM reseller_messages WHERE id = ?");
        return $stmt->execute([$id]);
    }

    // --- In-App Notifications (Popup alerts in Android App) ---

    public static function notificationToken(int $notification, int $device): ?string {
        $token = bin2hex(random_bytes(32));
        $stmt = self::getConnection()->prepare("INSERT INTO notification_delivery
            (notification_id,device_id,token_hash) VALUES (?,?,?)
            ON CONFLICT(notification_id,device_id) DO UPDATE SET token_hash=excluded.token_hash
            WHERE notification_delivery.received_at IS NULL");
        $stmt->execute([$notification, $device, hash('sha256', $token)]);
        return $stmt->rowCount() ? $token : null;
    }

    public static function confirmNotification(string $token): void {
        if (!preg_match('/^[a-f0-9]{64}$/D', $token)) return;
        $stmt = self::getConnection()->prepare("UPDATE notification_delivery
            SET received_at=CURRENT_TIMESTAMP, token_hash=NULL WHERE token_hash=? AND received_at IS NULL");
        $stmt->execute([hash('sha256', $token)]);
    }

    public static function needsAndroid130(string $version, string $model): bool {
        $v = ltrim(trim($version), 'vV');
        return !preg_match('/tizen|webos|amazon appstore/i', $model)
            && preg_match('/^[0-9]+(\.[0-9]+){1,3}$/D', $v)
            && $v !== '1.0.0' && version_compare($v, '1.3.0', '<');
    }

    public static function getActiveInAppNotification(int $deviceId = 0, string $version = '', string $model = '', string $language = ''): ?array {
        $pdo = self::getConnection();
        $eligible = $deviceId > 0 && self::needsAndroid130($version, $model);
        $stmt = $pdo->prepare("SELECT n.* FROM app_notifications n WHERE n.is_active = 1 AND
            (n.target_type='all' OR (n.target_type='android130' AND EXISTS (
              SELECT 1 FROM notification_audience a WHERE a.notification_id=n.id AND a.device_id=?
            ))) ORDER BY n.id DESC LIMIT 1");
        $stmt->execute([$eligible ? $deviceId : -1]);
        $res = $stmt->fetch();
        if ($res && $res['target_type'] === 'android130') {
            $lines = explode("\n", $res['message']);
            $key = strtolower(substr($language, 0, 2));
            $i = ['en'=>0, 'fr'=>1, 'ar'=>2][$key] ?? null;
            if ($i !== null && count($lines) === 4) $res['message'] = $lines[$i]."\n".$lines[3];
        }
        return $res ?: null;
    }

    public static function getAllAppNotifications(): array {
        $pdo = self::getConnection();
        return $pdo->query("SELECT * FROM app_notifications ORDER BY id DESC")->fetchAll();
    }

    public static function addAppNotification(string $type, string $title, string $message, string $targetType = 'all', string $targetValue = '', int $isActive = 1): int {
        $pdo = self::getConnection();
        $stmt = $pdo->prepare("INSERT INTO app_notifications (type, title, message, target_type, target_value, is_active) VALUES (?, ?, ?, ?, ?, ?)");
        $stmt->execute([$type, $title, $message, $targetType, $targetValue, $isActive]);
        return (int)$pdo->lastInsertId();
    }

    public static function updateAppNotification(int $id, string $type, string $title, string $message, string $targetType = 'all', string $targetValue = '', int $isActive = 1): bool {
        $pdo = self::getConnection();
        $stmt = $pdo->prepare("UPDATE app_notifications SET type = ?, title = ?, message = ?, target_type = ?, target_value = ?, is_active = ?, updated_at = CURRENT_TIMESTAMP WHERE id = ? AND target_type='all'");
        return $stmt->execute([$type, $title, $message, $targetType, $targetValue, $isActive, $id]);
    }

    public static function toggleAppNotification(int $id): bool {
        $pdo = self::getConnection();
        $stmt = $pdo->prepare("UPDATE app_notifications SET is_active = CASE WHEN is_active = 1 THEN 0 ELSE 1 END, updated_at = CURRENT_TIMESTAMP WHERE id = ?");
        return $stmt->execute([$id]);
    }

    public static function deleteAppNotification(int $id): bool {
        $pdo = self::getConnection();
        $stmt = $pdo->prepare("DELETE FROM app_notifications WHERE id = ?");
        return $stmt->execute([$id]);
    }

}
