<?php

function config_path() {
    if (getenv('SUBMW_DOCKER') === '1') return dirname(__DIR__) . '/data/config.php';
    return dirname(__DIR__) . '/config.php';
}

function default_db_path() { return dirname(__DIR__) . '/data/submw.sqlite'; }

function submw_env_db() {
    $host = getenv('SUBMW_DB_HOST');
    if ($host === false || $host === '') return null;
    return [
        'driver' => 'mysql',
        'host'   => (string) $host,
        'port'   => (int) (getenv('SUBMW_DB_PORT') ?: 3306),
        'name'   => (string) getenv('SUBMW_DB_NAME'),
        'user'   => (string) getenv('SUBMW_DB_USER'),
        'pass'   => (string) getenv('SUBMW_DB_PASSWORD'),
    ];
}

function db_conf() { return cfg()['db'] ?? null; }

function db_driver() {
    $c = db_conf();
    $d = is_array($c) ? ($c['driver'] ?? 'sqlite') : 'sqlite';
    return $d === 'mysql' ? 'mysql' : 'sqlite';
}

function ddl_settings($drv) {
    if ($drv === 'mysql') {
        return "CREATE TABLE IF NOT EXISTS settings (
            k VARCHAR(64) NOT NULL,
            v MEDIUMTEXT NOT NULL,
            updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (k)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";
    }
    return "CREATE TABLE IF NOT EXISTS settings (
        k TEXT NOT NULL PRIMARY KEY,
        v TEXT NOT NULL,
        updated_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
    )";
}

function ddl_forward_log($drv) {
    if ($drv === 'mysql') {
        return "CREATE TABLE IF NOT EXISTS forward_log (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            ts TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            event VARCHAR(64) NULL,
            target VARCHAR(255) NULL,
            http_code INT NULL,
            ok TINYINT(1) NOT NULL DEFAULT 0,
            error VARCHAR(255) NULL,
            PRIMARY KEY (id), KEY idx_fw_ts (ts)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";
    }
    return "CREATE TABLE IF NOT EXISTS forward_log (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        ts TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
        event TEXT NULL, target TEXT NULL, http_code INTEGER NULL,
        ok INTEGER NOT NULL DEFAULT 0, error TEXT NULL
    )";
}

function ddl_panel_write_log($drv) {
    if ($drv === 'mysql') {
        return "CREATE TABLE IF NOT EXISTS panel_write_log (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            ts TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            short_uuid VARCHAR(191) NULL,
            ref_key VARCHAR(16) NULL,
            ref_val VARCHAR(191) NULL,
            op VARCHAR(32) NULL,
            src VARCHAR(32) NULL,
            fields VARCHAR(255) NULL,
            body MEDIUMTEXT NULL,
            ok TINYINT(1) NOT NULL DEFAULT 0,
            http_code INT NULL,
            error VARCHAR(255) NULL,
            PRIMARY KEY (id), KEY idx_pw_ts (ts), KEY idx_pw_short (short_uuid)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";
    }
    return "CREATE TABLE IF NOT EXISTS panel_write_log (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        ts TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
        short_uuid TEXT NULL, ref_key TEXT NULL, ref_val TEXT NULL,
        op TEXT NULL, src TEXT NULL, fields TEXT NULL, body TEXT NULL,
        ok INTEGER NOT NULL DEFAULT 0, http_code INTEGER NULL, error TEXT NULL
    )";
}

function install_statements($drv = null) {
    $drv = $drv ?: db_driver();
    if ($drv === 'mysql') return install_statements_mysql();
    return install_statements_sqlite();
}

function install_seed_values() {
    return [
        'blocked_remarks'       => '["🚫 Устройство заблокировано","Обратитесь в поддержку","@your_support"]',
        'trust_header_expire'   => '1',
        'tls_verify'            => '1',
        'proxy_timeout'         => '30',
        'request_log_retention' => '50000',
        'forward_enabled'       => '0',
        'forward_targets'       => '[]',
        'forward_timeout'       => '8',
        'expired_grace_days'    => '7',
        'service_name'          => '',
        'service_logo_url'      => '',
        'brand_cache'           => '{}',
        'landing_preset'        => '1',
        'landing_fp'            => '',
        'landing_fp_ack'        => '',
        'chat_enabled'          => '0',
        'chat_tg_api_base'      => '',
        'chat_tg_hook_base'     => '',
        'chan_enabled'          => '0',
        'chan_pad'              => '1',
        'chan_hard_default'     => '0',
        'chan_page_404'         => '0',
        'chan_debug'            => '0',
        'chan_debug_keep'       => '50',
        'app_enabled'           => '0',
        'app_only'              => '0',
        'app_ev_wait_max'       => '280',
        'app_ev_slots'          => '2',
        'rep_enabled'           => '0',
        'rep_keep_days'         => '90',
        'geoip_auto'            => '1',
        'geoip_city'            => '1',
    ];
}

function install_statements_sqlite() {
    return [
        ddl_settings('sqlite'),
        "CREATE TABLE IF NOT EXISTS overrides (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            match_type TEXT NOT NULL, match_value TEXT NOT NULL,
            reason TEXT NOT NULL, source TEXT NOT NULL DEFAULT 'manual',
            username TEXT NULL, note TEXT NULL,
            created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
            UNIQUE(match_type, match_value)
        )",
        "CREATE INDEX IF NOT EXISTS idx_ov_value ON overrides(match_value)",
        "CREATE TABLE IF NOT EXISTS request_log (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            ts TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
            ip TEXT NULL, short_uuid TEXT NULL, path TEXT NULL, user_agent TEXT NULL,
            decision TEXT NOT NULL DEFAULT 'normal', expire_ts INTEGER NULL, hwid TEXT NULL,
            is_app INTEGER NOT NULL DEFAULT 1,
            fmt TEXT NULL, ctype TEXT NULL, bytes INTEGER NULL, meta TEXT NULL
        )",
        "CREATE INDEX IF NOT EXISTS idx_rl_ts ON request_log(ts)",
        "CREATE INDEX IF NOT EXISTS idx_rl_short ON request_log(short_uuid)",
        "CREATE INDEX IF NOT EXISTS idx_rl_hwid ON request_log(hwid)",
        "CREATE TABLE IF NOT EXISTS webhook_log (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            ts TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
            event TEXT NULL, short_uuid TEXT NULL, username TEXT NULL, status TEXT NULL,
            sig_ok INTEGER NOT NULL DEFAULT 0, action TEXT NULL, meta TEXT NULL
        )",
        "CREATE INDEX IF NOT EXISTS idx_wh_ts ON webhook_log(ts)",
        "CREATE INDEX IF NOT EXISTS idx_wh_short ON webhook_log(short_uuid)",
        ddl_forward_log('sqlite'),
        "CREATE INDEX IF NOT EXISTS idx_fw_ts ON forward_log(ts)",
        ddl_panel_write_log('sqlite'),
        "CREATE INDEX IF NOT EXISTS idx_pw_ts ON panel_write_log(ts)",
        "CREATE INDEX IF NOT EXISTS idx_pw_short ON panel_write_log(short_uuid)",
        "CREATE TABLE IF NOT EXISTS grace_users (
            short_uuid TEXT NOT NULL PRIMARY KEY, user_uuid TEXT NOT NULL, username TEXT NULL,
            orig_squads TEXT NULL, orig_traffic_bytes INTEGER NOT NULL DEFAULT 0,
            orig_traffic_strategy TEXT NOT NULL DEFAULT 'NO_RESET', orig_expire TEXT NULL,
            orig_hwid_limit INTEGER NULL, orig_external_squad TEXT NULL, grace_patch TEXT NULL, grace_until INTEGER NOT NULL DEFAULT 0,
            ended_ts INTEGER NOT NULL DEFAULT 0, retry_ts INTEGER NOT NULL DEFAULT 0,
            created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
        )",
        "CREATE TABLE IF NOT EXISTS chat_sessions (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            token TEXT NOT NULL, name TEXT NULL, ip TEXT NULL, user_agent TEXT NULL,
            status TEXT NOT NULL DEFAULT 'open',
            created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
            last_seen TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
            last_msg_at TEXT NULL, unread_agent INTEGER NOT NULL DEFAULT 0,
            tg_msg_id INTEGER NULL, site TEXT NULL, sub_user TEXT NULL, sub_short TEXT NULL, UNIQUE(token)
        )",
        "CREATE INDEX IF NOT EXISTS idx_chat_last ON chat_sessions(last_msg_at)",
        "CREATE TABLE IF NOT EXISTS chat_messages (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            session_id INTEGER NOT NULL,
            sender TEXT NOT NULL, source TEXT NOT NULL DEFAULT 'site',
            body TEXT NOT NULL, created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP, photo TEXT NULL,
            FOREIGN KEY (session_id) REFERENCES chat_sessions (id) ON DELETE CASCADE
        )",
        "CREATE INDEX IF NOT EXISTS idx_chat_msg_session ON chat_messages(session_id, id)",
        seed_sql('sqlite'),
    ];
}

function install_statements_mysql() {
    return [
        ddl_settings('mysql'),
        "CREATE TABLE IF NOT EXISTS overrides (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT,
            match_type VARCHAR(16) NOT NULL, match_value VARCHAR(191) NOT NULL,
            reason VARCHAR(16) NOT NULL, source VARCHAR(16) NOT NULL DEFAULT 'manual',
            username VARCHAR(191) NULL, note VARCHAR(255) NULL,
            created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (id), UNIQUE KEY uniq_match (match_type, match_value), KEY idx_ov_value (match_value)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
        "CREATE TABLE IF NOT EXISTS request_log (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            ts TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            ip VARCHAR(45) NULL, short_uuid VARCHAR(191) NULL, path VARCHAR(255) NULL, user_agent VARCHAR(255) NULL,
            decision VARCHAR(16) NOT NULL DEFAULT 'normal', expire_ts INT NULL, hwid VARCHAR(191) NULL,
            is_app TINYINT(1) NOT NULL DEFAULT 1,
            fmt VARCHAR(16) NULL, ctype VARCHAR(128) NULL, bytes INT UNSIGNED NULL, meta TEXT NULL,
            PRIMARY KEY (id), KEY idx_rl_ts (ts), KEY idx_rl_short (short_uuid), KEY idx_rl_hwid (hwid)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
        "CREATE TABLE IF NOT EXISTS webhook_log (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            ts TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            event VARCHAR(64) NULL, short_uuid VARCHAR(191) NULL, username VARCHAR(191) NULL, status VARCHAR(32) NULL,
            sig_ok TINYINT(1) NOT NULL DEFAULT 0, action VARCHAR(64) NULL, meta MEDIUMTEXT NULL,
            PRIMARY KEY (id), KEY idx_wh_ts (ts), KEY idx_wh_short (short_uuid)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
        ddl_forward_log('mysql'),
        ddl_panel_write_log('mysql'),
        "CREATE TABLE IF NOT EXISTS grace_users (
            short_uuid VARCHAR(191) NOT NULL, user_uuid VARCHAR(191) NOT NULL, username VARCHAR(191) NULL,
            orig_squads MEDIUMTEXT NULL, orig_traffic_bytes BIGINT NOT NULL DEFAULT 0,
            orig_traffic_strategy VARCHAR(32) NOT NULL DEFAULT 'NO_RESET', orig_expire VARCHAR(40) NULL,
            orig_hwid_limit INT NULL, orig_external_squad VARCHAR(191) NULL, grace_patch MEDIUMTEXT NULL, grace_until INT NOT NULL DEFAULT 0,
            ended_ts INT NOT NULL DEFAULT 0, retry_ts INT NOT NULL DEFAULT 0,
            created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP, PRIMARY KEY (short_uuid)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
        "CREATE TABLE IF NOT EXISTS chat_sessions (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            token CHAR(32) NOT NULL, name VARCHAR(120) NULL, ip VARCHAR(45) NULL, user_agent VARCHAR(255) NULL,
            status ENUM('open','closed') NOT NULL DEFAULT 'open',
            created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            last_seen TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            last_msg_at TIMESTAMP NULL, unread_agent INT UNSIGNED NOT NULL DEFAULT 0,
            tg_msg_id BIGINT NULL, site VARCHAR(190) NULL, sub_user VARCHAR(190) NULL, sub_short VARCHAR(64) NULL,
            PRIMARY KEY (id), UNIQUE KEY uniq_token (token), KEY idx_chat_last (last_msg_at)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
        "CREATE TABLE IF NOT EXISTS chat_messages (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            session_id BIGINT UNSIGNED NOT NULL,
            sender ENUM('visitor','agent','system') NOT NULL,
            source ENUM('site','telegram','webhook','admin','system') NOT NULL DEFAULT 'site',
            body TEXT NOT NULL, created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP, photo TEXT NULL,
            PRIMARY KEY (id), KEY idx_chat_msg_session (session_id, id),
            CONSTRAINT fk_chat_msg_session FOREIGN KEY (session_id) REFERENCES chat_sessions (id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
        seed_sql('mysql'),
    ];
}

function seed_sql($drv) {
    $rows = [];
    foreach (install_seed_values() as $k => $v) {
        $rows[] = "('" . $k . "', '" . str_replace("'", "''", $v) . "')";
    }
    $vals = implode(",\n            ", $rows);
    if ($drv === 'mysql') {
        return "INSERT INTO settings (k, v) VALUES\n            " . $vals . "\n         ON DUPLICATE KEY UPDATE k = k";
    }
    return "INSERT INTO settings (k, v) VALUES\n            " . $vals . "\n         ON CONFLICT(k) DO NOTHING";
}

function ensure_forward_log() {
    static $done = false;
    if ($done) return;
    $done = true;
    if (!($p = db())) return;
    try { $p->exec(ddl_forward_log(db_driver())); }
    catch (Throwable $e) { error_log('submw ensure_forward_log: ' . $e->getMessage()); }
}

function ensure_panel_write_log() {
    static $done = false;
    if ($done) return;
    $done = true;
    if (!($p = db())) return;
    try {
        $p->exec(ddl_panel_write_log(db_driver()));
        if (db_driver() !== 'mysql') {
            $p->exec('CREATE INDEX IF NOT EXISTS idx_pw_ts ON panel_write_log(ts)');
            $p->exec('CREATE INDEX IF NOT EXISTS idx_pw_short ON panel_write_log(short_uuid)');
        }
    } catch (Throwable $e) { error_log('submw ensure_panel_write_log: ' . $e->getMessage()); }
}

function cfg() {
    static $c = null;
    if ($c === null) {
        $path = config_path();
        $c = is_file($path) ? (require $path) : ['installed' => false];
        if (!is_array($c)) $c = ['installed' => false];
    }
    return $c;
}

function is_installed() {
    $c = cfg();
    return !empty($c['installed']) && !empty($c['db']);
}

function pdo_connect(array $c, &$err = '') {
    $err = '';
    try {
        if (($c['driver'] ?? 'sqlite') === 'mysql') {
            $charset = $c['charset'] ?? 'utf8mb4';
            $port    = $c['port'] ?? 3306;
            $dsn = "mysql:host={$c['host']};port={$port};dbname={$c['name']};charset={$charset}";
            $pdo = new PDO($dsn, $c['user'], $c['pass'], [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
            ]);
            return $pdo;
        }
        $path = !empty($c['path']) ? $c['path'] : default_db_path();
        $dir = dirname($path);
        if (!is_dir($dir)) @mkdir($dir, 0775, true);
        $pdo = new PDO('sqlite:' . $path, null, null, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]);
        $pdo->exec('PRAGMA journal_mode=WAL');
        $pdo->exec('PRAGMA busy_timeout=5000');
        $pdo->exec('PRAGMA synchronous=NORMAL');
        return $pdo;
    } catch (Throwable $e) {
        $err = $e->getMessage();
        return null;
    }
}

// С PHP 8.4 атрибуты драйвера есть в Pdo\Mysql, в 8.5 старые константы устарели.
function db_mysql_buffered_attr(): ?int {
    if (defined('Pdo\Mysql::ATTR_USE_BUFFERED_QUERY')) return \Pdo\Mysql::ATTR_USE_BUFFERED_QUERY;
    return defined('PDO::MYSQL_ATTR_USE_BUFFERED_QUERY') ? PDO::MYSQL_ATTR_USE_BUFFERED_QUERY : null;
}

function db() {
    static $pdo = null;
    static $tried = false;
    if ($pdo !== null || $tried) return $pdo;
    $tried = true;
    $c = db_conf();
    if (!$c) return null;
    $e = '';
    $pdo = pdo_connect($c, $e);
    if ($pdo === null) error_log('submw db connect failed: ' . $e);
    return $pdo;
}

function setting($key, $default = null) {
    if (!isset($GLOBALS['submw_settings_cache'])) {
        $GLOBALS['submw_settings_cache'] = [];
        if ($p = db()) {
            try {
                foreach ($p->query('SELECT k, v FROM settings') as $row) {
                    $GLOBALS['submw_settings_cache'][$row['k']] = $row['v'];
                }
            } catch (Throwable $e) { error_log('submw settings read: ' . $e->getMessage()); }
        }
    }
    return array_key_exists($key, $GLOBALS['submw_settings_cache']) ? $GLOBALS['submw_settings_cache'][$key] : $default;
}

function set_setting($key, $value) {
    if (!($p = db())) return false;
    if (db_driver() === 'mysql') {
        $stmt = $p->prepare('INSERT INTO settings (k, v) VALUES (?, ?) ON DUPLICATE KEY UPDATE v = VALUES(v)');
    } else {
        $stmt = $p->prepare('INSERT INTO settings (k, v) VALUES (?, ?) ON CONFLICT(k) DO UPDATE SET v = excluded.v, updated_at = CURRENT_TIMESTAMP');
    }
    // База может быть занята (восстановление бэкапа держит запись на SQLite): запрос подписки не должен падать из-за настройки.
    try { $ok = $stmt->execute([$key, (string) $value]); }
    catch (PDOException $e) { error_log('submw set_setting ' . $key . ': ' . $e->getMessage()); return false; }
    if ($ok && isset($GLOBALS['submw_settings_cache'])) $GLOBALS['submw_settings_cache'][$key] = (string) $value;
    return $ok;
}

// Кэш админки и планировщика — отдельная таблица, не settings: settings целиком читаются на каждом запросе подписки.
function admin_cache_ddl($drv) {
    if ($drv === 'mysql') {
        return "CREATE TABLE IF NOT EXISTS admin_cache (
                k VARCHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
                v LONGTEXT NOT NULL,
                ts INT UNSIGNED NOT NULL DEFAULT 0,
                PRIMARY KEY (k)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";
    }
    return "CREATE TABLE IF NOT EXISTS admin_cache (k TEXT NOT NULL PRIMARY KEY, v TEXT NOT NULL, ts INTEGER NOT NULL DEFAULT 0)";
}

function admin_cache_ensure($p) {
    static $done = false;
    if ($done) return true;
    try {
        $p->exec(admin_cache_ddl(db_driver()));
        return $done = true;
    } catch (Throwable $e) { error_log('submw admin_cache ensure: ' . $e->getMessage()); return false; }
}

function admin_cache_get($key, $maxAge) {
    if (!($p = db()) || !admin_cache_ensure($p)) return null;
    try {
        $st = $p->prepare('SELECT v, ts FROM admin_cache WHERE k = ?');
        $st->execute([$key]);
        $row = $st->fetch(PDO::FETCH_ASSOC);
        $st->closeCursor();
        if (!$row || time() - (int) $row['ts'] >= $maxAge) return null;
        $d = json_decode((string) $row['v'], true);
        return is_array($d) ? $d : null;
    } catch (Throwable $e) { return null; }
}

function admin_cache_put($key, array $data) {
    if (!($p = db()) || !admin_cache_ensure($p)) return false;
    $v = json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE);
    if ($v === false) return false;
    try {
        if (db_driver() === 'mysql') {
            $st = $p->prepare('INSERT INTO admin_cache (k, v, ts) VALUES (?, ?, ?) ON DUPLICATE KEY UPDATE v = VALUES(v), ts = VALUES(ts)');
        } else {
            $st = $p->prepare('INSERT INTO admin_cache (k, v, ts) VALUES (?, ?, ?) ON CONFLICT(k) DO UPDATE SET v = excluded.v, ts = excluded.ts');
        }
        return $st->execute([$key, $v, time()]);
    } catch (Throwable $e) { error_log('submw admin_cache put: ' . $e->getMessage()); return false; }
}

function db_has_cols($p, $table, array $cols) {
    try { $p->query('SELECT ' . implode(', ', $cols) . ' FROM ' . $table . ' LIMIT 1'); return true; }
    catch (Throwable $e) { return false; }
}

function db_table_columns($pdo, $drv, $table) {
    $out = [];
    try {
        if ($drv === 'mysql') {
            foreach ($pdo->query('SHOW COLUMNS FROM ' . $table) as $r) $out[] = (string) $r['Field'];
        } else {
            foreach ($pdo->query('PRAGMA table_info(' . $table . ')') as $r) $out[] = (string) $r['name'];
        }
    } catch (Throwable $e) { return []; }
    return $out;
}

// Вся схема прослойки одним списком, без заполнения настроек: перенос базы, восстановление бэкапа и выбор
// «своих» таблиц берут её отсюда, чтобы таблица новой функции не потерялась ни в одном из них.
function db_schema_ddl($drv) {
    $ddl = array_merge(install_statements($drv), [ddl_metrics_minute($drv), ddl_metrics_peak($drv), admin_cache_ddl($drv)], migrate_extra_ddl($drv), rep_ddl($drv));
    foreach (['grace_queue_ddl', 'grace_watch_ddl', 'app_ddl', 'fc_ddl', 'addsub_swap_ddl', 'sess_ddl', 'apistat_ddl', 'geonet_ddl', 'pr_snap_ddl', 'junk_ddl', 'hostov_ddl'] as $f) {
        if (function_exists($f)) $ddl = array_merge($ddl, (array) $f($drv));
    }
    return array_values(array_filter($ddl, static function ($sql) { return !preg_match('~^\s*INSERT\b~i', (string) $sql); }));
}

function db_schema_tables($drv) {
    $out = [];
    foreach (db_schema_ddl($drv) as $sql) {
        if (preg_match('~CREATE\s+TABLE\s+IF\s+NOT\s+EXISTS\s+`?(\w+)~i', (string) $sql, $m)) $out[$m[1]] = true;
    }
    return array_keys($out);
}

// Колонки с двоичными данными (сжатые отчёты): их байты переносятся как есть, правка кодировки их бы испортила.
function db_bin_cols($pdo, $drv, $table) {
    $out = [];
    try {
        if ($drv === 'mysql') {
            foreach ($pdo->query('SHOW COLUMNS FROM ' . $table) as $r) if (preg_match('~blob|binary~i', (string) $r['Type'])) $out[] = (string) $r['Field'];
        } else {
            foreach ($pdo->query('PRAGMA table_info(' . $table . ')') as $r) if (preg_match('~blob~i', (string) $r['type'])) $out[] = (string) $r['name'];
        }
    } catch (Throwable $e) { return []; }
    return $out;
}

function sql_epoch($col) {
    return db_driver() === 'mysql' ? "UNIX_TIMESTAMP($col)" : "CAST(strftime('%s', $col) AS INTEGER)";
}

function migrate_extra_ddl($drv) {
    if ($drv === 'mysql') {
        return [
            "CREATE TABLE IF NOT EXISTS squad_configs (
                id INT UNSIGNED NOT NULL AUTO_INCREMENT,
                squad_uuid VARCHAR(64) NOT NULL,
                type VARCHAR(32) NOT NULL DEFAULT 'amneziawg',
                name VARCHAR(191) NULL,
                enabled TINYINT(1) NOT NULL DEFAULT 1,
                raw MEDIUMTEXT NOT NULL,
                parsed MEDIUMTEXT NULL,
                squads MEDIUMTEXT NULL,
                grp VARCHAR(64) NULL,
                created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
                updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                PRIMARY KEY (id), KEY idx_squad (squad_uuid)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
            "CREATE TABLE IF NOT EXISTS squad_cache (
                su VARCHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
                squads TEXT NULL, st VARCHAR(32) NULL, ts INT UNSIGNED NOT NULL DEFAULT 0, PRIMARY KEY (su)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
            "CREATE TABLE IF NOT EXISTS wg_lease (
                id INT UNSIGNED NOT NULL AUTO_INCREMENT,
                pool_id VARCHAR(96) NOT NULL, lease_key VARCHAR(191) NOT NULL,
                config_id INT UNSIGNED NOT NULL, short_uuid VARCHAR(64) NULL, hwid VARCHAR(191) NULL,
                manual TINYINT(1) NOT NULL DEFAULT 0, created_ts INT UNSIGNED NOT NULL DEFAULT 0,
                seen_ts INT UNSIGNED NOT NULL DEFAULT 0, ua VARCHAR(255) NULL,
                PRIMARY KEY (id), UNIQUE KEY uq_wgl_key (lease_key),
                UNIQUE KEY uq_wgl_slot (pool_id, config_id), UNIQUE KEY uq_wgl_cfg (config_id),
                KEY idx_wgl_pool (pool_id), KEY idx_wgl_short (short_uuid)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
            "CREATE TABLE IF NOT EXISTS hwid_devices (
                user_uuid VARCHAR(64) NOT NULL, hwid VARCHAR(191) NOT NULL, short_uuid VARCHAR(64) NULL,
                platform VARCHAR(64) NULL, seen_ts INT UNSIGNED NOT NULL DEFAULT 0,
                PRIMARY KEY (user_uuid, hwid), KEY idx_hwd_hwid (hwid)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
            "CREATE TABLE IF NOT EXISTS wg_user_cache (
                short_uuid VARCHAR(64) NOT NULL, data TEXT NOT NULL, ts INT UNSIGNED NOT NULL DEFAULT 0,
                PRIMARY KEY (short_uuid), KEY idx_wguc_ts (ts)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
            "CREATE TABLE IF NOT EXISTS addsub_map (
                main_short VARCHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
                add_url TEXT NOT NULL, note VARCHAR(191) NULL,
                created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP, PRIMARY KEY (main_short)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
            "CREATE TABLE IF NOT EXISTS addsub_cache (
                main_short VARCHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
                add_url TEXT NULL, ts INT UNSIGNED NOT NULL DEFAULT 0, PRIMARY KEY (main_short)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
            "CREATE TABLE IF NOT EXISTS login_attempts (
                id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT, ip VARCHAR(45) NOT NULL,
                ts TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (id), KEY idx_la_ip (ip), KEY idx_la_ts (ts)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
            "CREATE TABLE IF NOT EXISTS junk_hits (
                path VARCHAR(191) NOT NULL, hits BIGINT UNSIGNED NOT NULL DEFAULT 0,
                last_ts INT UNSIGNED NOT NULL DEFAULT 0, PRIMARY KEY (path)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
            "CREATE TABLE IF NOT EXISTS chan_kid (
                kid VARCHAR(16) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
                short_uuid VARCHAR(64) NOT NULL, epoch INT NOT NULL,
                PRIMARY KEY (kid), KEY idx_chan_kid_epoch (epoch), KEY idx_chan_kid_short (short_uuid)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
            "CREATE TABLE IF NOT EXISTS chan_nonce (
                n VARCHAR(32) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
                ts INT UNSIGNED NOT NULL DEFAULT 0,
                PRIMARY KEY (n), KEY idx_chan_nonce_ts (ts)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
            "CREATE TABLE IF NOT EXISTS chan_key (
                spid VARCHAR(16) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
                secret VARCHAR(64) NOT NULL, created INT UNSIGNED NOT NULL DEFAULT 0,
                is_current TINYINT(1) NOT NULL DEFAULT 0, PRIMARY KEY (spid)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
            "CREATE TABLE IF NOT EXISTS chan_state (
                short_uuid VARCHAR(64) NOT NULL, first_seen INT UNSIGNED NOT NULL DEFAULT 0,
                last_seen INT UNSIGNED NOT NULL DEFAULT 0, hits BIGINT UNSIGNED NOT NULL DEFAULT 0,
                downgrades BIGINT UNSIGNED NOT NULL DEFAULT 0, hard TINYINT(1) NOT NULL DEFAULT 0,
                ua VARCHAR(255) NULL, PRIMARY KEY (short_uuid)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
            "CREATE TABLE IF NOT EXISTS chan_debug (
                id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT, ts INT UNSIGNED NOT NULL DEFAULT 0,
                ok TINYINT(1) NOT NULL DEFAULT 0, why VARCHAR(32) NULL, short_uuid VARCHAR(64) NULL,
                kid VARCHAR(16) NULL, spid VARCHAR(16) NULL, req_path TEXT NULL, req_head TEXT NULL,
                req_json TEXT NULL, req_fwd TEXT NULL, res_st INT NULL, res_meta TEXT NULL,
                res_body MEDIUMTEXT NULL, res_wire MEDIUMTEXT NULL, res_outer TEXT NULL,
                body_bytes INT UNSIGNED NULL, wire_bytes INT UNSIGNED NULL,
                PRIMARY KEY (id), KEY idx_chan_debug_ts (ts)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
            "CREATE TABLE IF NOT EXISTS chan_seen (
                short_uuid VARCHAR(64) CHARACTER SET utf8mb4 COLLATE utf8mb4_bin NOT NULL,
                ts INT UNSIGNED NOT NULL DEFAULT 0,
                PRIMARY KEY (short_uuid), KEY idx_chan_seen_ts (ts)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
            "ALTER TABLE grace_users ADD COLUMN orig_external_squad VARCHAR(191) NULL",
            "ALTER TABLE grace_users ADD COLUMN grace_patch MEDIUMTEXT NULL",
            "ALTER TABLE grace_users ADD COLUMN ended_ts INT NOT NULL DEFAULT 0",
            "ALTER TABLE grace_users ADD COLUMN retry_ts INT NOT NULL DEFAULT 0",
        ];
    }
    return [
        "CREATE TABLE IF NOT EXISTS squad_configs (
            id INTEGER PRIMARY KEY AUTOINCREMENT, squad_uuid TEXT NOT NULL,
            type TEXT NOT NULL DEFAULT 'amneziawg', name TEXT NULL, enabled INTEGER NOT NULL DEFAULT 1,
            raw TEXT NOT NULL, parsed TEXT NULL, squads TEXT NULL, grp TEXT NULL,
            created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP, updated_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
        )",
        "CREATE INDEX IF NOT EXISTS idx_squad_cfg ON squad_configs(squad_uuid)",
        "CREATE TABLE IF NOT EXISTS squad_cache (su TEXT NOT NULL PRIMARY KEY, squads TEXT NULL, st TEXT NULL, ts INTEGER NOT NULL DEFAULT 0)",
        "CREATE TABLE IF NOT EXISTS wg_lease (
            id INTEGER PRIMARY KEY AUTOINCREMENT, pool_id TEXT NOT NULL, lease_key TEXT NOT NULL,
            config_id INTEGER NOT NULL, short_uuid TEXT NULL, hwid TEXT NULL, manual INTEGER NOT NULL DEFAULT 0,
            created_ts INTEGER NOT NULL DEFAULT 0, seen_ts INTEGER NOT NULL DEFAULT 0, ua TEXT NULL
        )",
        "CREATE UNIQUE INDEX IF NOT EXISTS uq_wgl_key ON wg_lease(lease_key)",
        "CREATE UNIQUE INDEX IF NOT EXISTS uq_wgl_slot ON wg_lease(pool_id, config_id)",
        "CREATE UNIQUE INDEX IF NOT EXISTS uq_wgl_cfg ON wg_lease(config_id)",
        "CREATE INDEX IF NOT EXISTS idx_wgl_pool ON wg_lease(pool_id)",
        "CREATE INDEX IF NOT EXISTS idx_wgl_short ON wg_lease(short_uuid)",
        "CREATE TABLE IF NOT EXISTS hwid_devices (
            user_uuid TEXT NOT NULL, hwid TEXT NOT NULL, short_uuid TEXT NULL, platform TEXT NULL,
            seen_ts INTEGER NOT NULL DEFAULT 0, PRIMARY KEY (user_uuid, hwid)
        )",
        "CREATE INDEX IF NOT EXISTS idx_hwd_hwid ON hwid_devices(hwid)",
        "CREATE TABLE IF NOT EXISTS wg_user_cache (short_uuid TEXT PRIMARY KEY, data TEXT NOT NULL, ts INTEGER NOT NULL DEFAULT 0)",
        "CREATE INDEX IF NOT EXISTS idx_wguc_ts ON wg_user_cache(ts)",
        "CREATE TABLE IF NOT EXISTS addsub_map (main_short TEXT NOT NULL PRIMARY KEY, add_url TEXT NOT NULL, note TEXT NULL, created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP)",
        "CREATE TABLE IF NOT EXISTS addsub_cache (main_short TEXT NOT NULL PRIMARY KEY, add_url TEXT NULL, ts INTEGER NOT NULL DEFAULT 0)",
        "CREATE TABLE IF NOT EXISTS login_attempts (id INTEGER PRIMARY KEY AUTOINCREMENT, ip TEXT NOT NULL, ts TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP)",
        "CREATE INDEX IF NOT EXISTS idx_la_ip ON login_attempts(ip)",
        "CREATE INDEX IF NOT EXISTS idx_la_ts ON login_attempts(ts)",
        "CREATE TABLE IF NOT EXISTS junk_hits (path TEXT NOT NULL PRIMARY KEY, hits INTEGER NOT NULL DEFAULT 0, last_ts INTEGER NOT NULL DEFAULT 0)",
        "CREATE TABLE IF NOT EXISTS chan_kid (kid TEXT NOT NULL PRIMARY KEY, short_uuid TEXT NOT NULL, epoch INTEGER NOT NULL)",
        "CREATE INDEX IF NOT EXISTS idx_chan_kid_epoch ON chan_kid(epoch)",
        "CREATE INDEX IF NOT EXISTS idx_chan_kid_short ON chan_kid(short_uuid)",
        "CREATE TABLE IF NOT EXISTS chan_nonce (n TEXT NOT NULL PRIMARY KEY, ts INTEGER NOT NULL DEFAULT 0)",
        "CREATE INDEX IF NOT EXISTS idx_chan_nonce_ts ON chan_nonce(ts)",
        "CREATE TABLE IF NOT EXISTS chan_key (spid TEXT NOT NULL PRIMARY KEY, secret TEXT NOT NULL, created INTEGER NOT NULL DEFAULT 0, is_current INTEGER NOT NULL DEFAULT 0)",
        "CREATE TABLE IF NOT EXISTS chan_state (short_uuid TEXT NOT NULL PRIMARY KEY, first_seen INTEGER NOT NULL DEFAULT 0, last_seen INTEGER NOT NULL DEFAULT 0, hits INTEGER NOT NULL DEFAULT 0, downgrades INTEGER NOT NULL DEFAULT 0, hard INTEGER NOT NULL DEFAULT 0, ua TEXT NULL)",
        "CREATE TABLE IF NOT EXISTS chan_debug (
            id INTEGER PRIMARY KEY AUTOINCREMENT, ts INTEGER NOT NULL DEFAULT 0,
            ok INTEGER NOT NULL DEFAULT 0, why TEXT NULL, short_uuid TEXT NULL,
            kid TEXT NULL, spid TEXT NULL, req_path TEXT NULL, req_head TEXT NULL,
            req_json TEXT NULL, req_fwd TEXT NULL, res_st INTEGER NULL, res_meta TEXT NULL,
            res_body TEXT NULL, res_wire TEXT NULL, res_outer TEXT NULL,
            body_bytes INTEGER NULL, wire_bytes INTEGER NULL
        )",
        "CREATE INDEX IF NOT EXISTS idx_chan_debug_ts ON chan_debug(ts)",
        "CREATE TABLE IF NOT EXISTS chan_seen (short_uuid TEXT NOT NULL PRIMARY KEY, ts INTEGER NOT NULL DEFAULT 0)",
        "CREATE INDEX IF NOT EXISTS idx_chan_seen_ts ON chan_seen(ts)",
        "ALTER TABLE grace_users ADD COLUMN orig_external_squad TEXT NULL",
        "ALTER TABLE grace_users ADD COLUMN grace_patch TEXT NULL",
        "ALTER TABLE grace_users ADD COLUMN ended_ts INTEGER NOT NULL DEFAULT 0",
        "ALTER TABLE grace_users ADD COLUMN retry_ts INTEGER NOT NULL DEFAULT 0",
    ];
}

function db_list_tables($pdo, $drv) {
    $out = [];
    try {
        if ($drv === 'mysql') {
            foreach ($pdo->query('SHOW TABLES') as $row) { $out[] = array_values($row)[0]; }
        } else {
            foreach ($pdo->query("SELECT name FROM sqlite_master WHERE type='table' AND name NOT LIKE 'sqlite_%'") as $row) { $out[] = $row['name']; }
        }
    } catch (Throwable $e) { return []; }
    return $out;
}

function db_table_exists($pdo, $drv, $name) {
    try {
        if ($drv === 'mysql') {
            $st = $pdo->prepare('SELECT 1 FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name = ?');
        } else {
            $st = $pdo->prepare("SELECT 1 FROM sqlite_master WHERE type='table' AND name = ?");
        }
        $st->execute([$name]);
        return (bool) $st->fetchColumn();
    } catch (Throwable $e) { return false; }
}

// config.php пишется рядом и подменяется целиком: обрыв не оставит половину файла. Возвращает путь к готовому файлу.
function config_prepare(array $conf, &$err = '') {
    $php = "<?php\nreturn " . var_export($conf, true) . ";\n";
    $tmp = dirname(config_path()) . '/.config-' . bin2hex(random_bytes(6)) . '.php';
    if (@file_put_contents($tmp, $php, LOCK_EX) !== strlen($php)) { @unlink($tmp); $err = 'Не удалось записать config.php: нет прав на запись в папку ' . dirname($tmp); return ''; }
    @chmod($tmp, 0640);
    if ((static function ($f) { return include $f; })($tmp) !== $conf) { @unlink($tmp); $err = 'Не удалось записать config.php'; return ''; }
    return $tmp;
}

function config_commit($tmp) {
    if (!@rename($tmp, config_path())) { @unlink($tmp); return false; }
    if (function_exists('opcache_invalidate')) @opcache_invalidate(config_path(), true);
    return true;
}

// SQLite не следит за длиной и кодировкой колонок: в строгом режиме MySQL одна такая строка откатила бы весь перенос или
// восстановление, без него MySQL подгоняет значение под колонку, как при обычной записи. Возвращает, как вернуть режим.
function db_lenient(PDO $p, $drv) {
    if ($drv !== 'mysql') return static function () {};
    try {
        $mode = (string) $p->query('SELECT @@SESSION.sql_mode')->fetchColumn();
        $p->exec('SET SESSION sql_mode = ' . $p->quote(implode(',', array_diff(explode(',', $mode), ['STRICT_TRANS_TABLES', 'STRICT_ALL_TABLES']))));
    } catch (Throwable $e) { return static function () {}; }
    return static function () use ($p, $mode) {
        try { $p->exec('SET SESSION sql_mode = ' . $p->quote($mode)); } catch (Throwable $e) {}
    };
}

// Удаляет все строки внутри открытой транзакции; $tick зовётся между порциями.
function db_wipe(PDO $p, $drv, $table, ?callable $tick = null) {
    if ($drv !== 'mysql') { $p->exec('DELETE FROM "' . $table . '"'); return; }
    do {
        $n = $p->exec('DELETE FROM `' . $table . '` LIMIT 5000');
        if ($tick) $tick();
    } while ($n >= 5000);
}

// Приёмник после переноса — точная копия источника: его прежние строки в таблицах прослойки удаляются.
function db_migrate(array $from, array $to, &$err = '') {
    $err = '';
    $e1 = ''; $e2 = '';
    $src = pdo_connect($from, $e1);
    if (!$src) { $err = 'источник недоступен: ' . $e1; return false; }
    $dst = pdo_connect($to, $e2);
    if (!$dst) { $err = 'приёмник недоступен: ' . $e2; return false; }
    $drv  = $to['driver'] ?? 'sqlite';
    $sdrv = $from['driver'] ?? 'sqlite';
    try {
        foreach (install_statements($drv) as $sql) $dst->exec($sql);
        // Флаги «таблица создана» переезжают вместе с settings, поэтому приёмник получает всю схему, а не только то, что есть в источнике.
        foreach (db_schema_ddl($drv) as $sql) { try { $dst->exec($sql); } catch (Throwable $e) {} }
    } catch (Throwable $e) { $err = 'подготовка приёмника: ' . $e->getMessage(); return false; }

    $tables = db_list_tables($src, $sdrv);
    if (!$tables) $tables = db_schema_tables($sdrv);
    $verb = ($drv === 'mysql') ? 'REPLACE' : 'INSERT OR REPLACE';
    $dst_cols = [];
    foreach ($tables as $t) {
        if (!db_table_exists($dst, $drv, $t)) continue;
        $scols = db_table_columns($src, $sdrv, $t);
        $dcols = db_table_columns($dst, $drv, $t);
        if (!$scols || !$dcols) continue;
        foreach ($scols as $c) {
            if (in_array($c, $dcols, true)) continue;
            try { $dst->exec('ALTER TABLE ' . $t . ' ADD COLUMN ' . $c . ($drv === 'mysql' ? ' TEXT NULL' : ' TEXT')); } catch (Throwable $e) {}
        }
        $dst_cols[$t] = db_table_columns($dst, $drv, $t);
    }
    $conf = cfg();
    $conf['db'] = $to;
    $cfg_tmp = config_prepare($conf, $err);
    if ($cfg_tmp === '') return false;
    $strict = db_lenient($dst, $drv);
    $tx = false;
    try {
        $dst->beginTransaction(); $tx = true;
        if ($drv === 'mysql') { try { $dst->exec('SET FOREIGN_KEY_CHECKS=0'); } catch (Throwable $e) {} }
        foreach (array_intersect(db_list_tables($dst, $drv), array_merge(db_schema_tables($drv), $tables)) as $t) db_wipe($dst, $drv, $t);
        $unbuf = $sdrv === 'mysql' ? db_mysql_buffered_attr() : null;
        foreach ($tables as $t) {
            if (!db_table_exists($dst, $drv, $t)) continue;
            if ($unbuf !== null) $src->setAttribute($unbuf, false);
            try { $sel = $src->query("SELECT * FROM $t"); }
            catch (Throwable $e) { if ($unbuf !== null) $src->setAttribute($unbuf, true); continue; }
            $ins = null;
            $keep = null;
            $text = [];
            while (($row = $sel->fetch(PDO::FETCH_ASSOC)) !== false) {
                if ($ins === null) {
                    $cols = array_keys($row);
                    if (isset($dst_cols[$t]) && $dst_cols[$t]) $cols = array_values(array_filter($cols, fn($c) => in_array($c, $dst_cols[$t], true)));
                    if (!$cols) break;
                    $keep = array_flip($cols);
                    $ins = $dst->prepare("$verb INTO $t (" . implode(',', $cols) . ') VALUES (' . implode(',', array_fill(0, count($cols), '?')) . ')');
                    $bin = $drv === 'mysql' ? db_bin_cols($dst, $drv, $t) : $cols;
                    foreach (array_values($cols) as $i => $c) if (!in_array($c, $bin, true)) $text[] = $i;
                }
                $vals = array_values(array_intersect_key($row, $keep));
                // MySQL отвергает невалидный UTF-8 в текстовых колонках, который SQLite хранит молча: одна такая строка откатила бы весь перенос.
                foreach ($text as $i) {
                    $v = $vals[$i];
                    if (is_string($v) && $v !== '' && !preg_match('//u', $v)) $vals[$i] = mb_scrub($v, 'UTF-8');
                }
                $ins->execute($vals);
            }
            $sel->closeCursor();
            if ($unbuf !== null) $src->setAttribute($unbuf, true);
        }
        if ($drv === 'mysql') { try { $dst->exec('SET FOREIGN_KEY_CHECKS=1'); } catch (Throwable $e) {} }
        $dst->commit(); $tx = false;
    } catch (Throwable $e) {
        if ($tx) { try { $dst->rollBack(); } catch (Throwable $e2) {} }
        @unlink($cfg_tmp);
        $err = 'копирование: ' . $e->getMessage();
        return false;
    } finally {
        $strict();
    }
    if (!config_commit($cfg_tmp)) { $err = 'не удалось записать config.php'; return false; }
    return true;
}
