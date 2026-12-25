<?php

function addsub_enabled() { return setting('addsub_enabled', '0') === '1'; }

function addsub_suffix() {
    $s = trim((string) setting('addsub_username_suffix', '_addsub'));
    return $s !== '' ? $s : '_addsub';
}

function addsub_cache_ttl() { return max(30, (int) (setting('addsub_cache_ttl', '600') ?: 600)); }

function addsub_label() { return trim((string) setting('addsub_label', '')); }

function addsub_stub_on_traffic() { return setting('addsub_stub_on_traffic', '1') === '1'; }

function addsub_stub_label() {
    $s = trim((string) setting('addsub_stub_label', ''));
    return $s !== '' ? $s : 'Трафик доп-сервера истёк';
}

function addsub_xray_enabled() { return setting('addsub_merge_xray', '0') === '1'; }

function addsub_parallel_enabled() { return setting('addsub_parallel_fetch', '0') === '1'; }

function addsub_swap_enabled() { return addsub_xray_enabled() && setting('addsub_xray_swap', '0') === '1'; }

function addsub_traffic_from_b() { return setting('addsub_traffic_from_b', '0') === '1'; }

function addsub_ensure() {
    static $done = false;
    if ($done) return;
    $done = true;
    if (!($p = db())) return;
    try {
        if (db_driver() === 'mysql') {
            $p->exec("CREATE TABLE IF NOT EXISTS addsub_map (
                main_short VARCHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
                add_url TEXT NOT NULL,
                note VARCHAR(191) NULL,
                created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (main_short)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
            $p->exec("CREATE TABLE IF NOT EXISTS addsub_cache (
                main_short VARCHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
                add_url TEXT NULL,
                ts INT UNSIGNED NOT NULL DEFAULT 0,
                PRIMARY KEY (main_short)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
        } else {
            $p->exec("CREATE TABLE IF NOT EXISTS addsub_map (
                main_short TEXT NOT NULL PRIMARY KEY,
                add_url TEXT NOT NULL,
                note TEXT NULL,
                created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
            )");
            $p->exec("CREATE TABLE IF NOT EXISTS addsub_cache (
                main_short TEXT NOT NULL PRIMARY KEY,
                add_url TEXT NULL,
                ts INTEGER NOT NULL DEFAULT 0
            )");
        }
    } catch (Throwable $e) { error_log('submw addsub ensure: ' . $e->getMessage()); }
}

function addsub_map_get($short) {
    $short = trim((string) $short);
    if ($short === '' || !($p = db())) return '';
    addsub_ensure();
    try {
        $st = $p->prepare('SELECT add_url FROM addsub_map WHERE main_short = ?');
        $st->execute([$short]);
        $v = $st->fetchColumn();
        return $v !== false ? (string) $v : '';
    } catch (Throwable $e) { return ''; }
}

function addsub_map_set($short, $url, $note = '') {
    $short = trim((string) $short); $url = trim((string) $url);
    if ($short === '' || $url === '' || !($p = db())) return false;
    addsub_ensure();
    $was = addsub_map_get($short);
    try {
        if (db_driver() === 'mysql') {
            $st = $p->prepare('INSERT INTO addsub_map (main_short, add_url, note) VALUES (?, ?, ?) ON DUPLICATE KEY UPDATE add_url = VALUES(add_url), note = VALUES(note)');
        } else {
            $st = $p->prepare('INSERT INTO addsub_map (main_short, add_url, note) VALUES (?, ?, ?) ON CONFLICT(main_short) DO UPDATE SET add_url = excluded.add_url, note = excluded.note');
        }
        $ok = $st->execute([$short, $url, ($note !== '' ? mb_substr((string) $note, 0, 191) : null)]);
        addsub_cache_drop($short);
        if ($ok && $was !== $url) addsub_swap_drop($short);
        return $ok;
    } catch (Throwable $e) { error_log('submw addsub map_set: ' . $e->getMessage()); return false; }
}

function addsub_map_del($short) {
    $short = trim((string) $short);
    if ($short === '' || !($p = db())) return false;
    addsub_ensure();
    try { $p->prepare('DELETE FROM addsub_map WHERE main_short = ?')->execute([$short]); addsub_cache_drop($short); addsub_swap_drop($short); return true; }
    catch (Throwable $e) { return false; }
}

function addsub_map_all() {
    if (!($p = db())) return [];
    addsub_ensure();
    try { $out = []; foreach ($p->query('SELECT * FROM addsub_map ORDER BY created_at DESC, main_short') as $r) $out[] = $r; return $out; }
    catch (Throwable $e) { return []; }
}

// У второй подписки сменилась ссылка: ручные привязки и кэш, которые вели на прежнюю.
function addsub_map_retarget(PDO $p, $old, $new) {
    $st = $p->prepare('SELECT main_short, add_url FROM addsub_map WHERE add_url LIKE ?');
    $st->execute(['%' . $old . '%']);
    foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $r) {
        $url = preg_replace('~/' . preg_quote($old, '~') . '(?=/?(?:[?#]|$))~', '/' . $new, (string) $r['add_url']);
        if ($url !== $r['add_url']) $p->prepare('UPDATE addsub_map SET add_url = ? WHERE main_short = ?')->execute([$url, $r['main_short']]);
    }
    $p->prepare('DELETE FROM addsub_cache WHERE add_url LIKE ?')->execute(['%' . $old . '%']);
}

function addsub_map_is_target($short) {
    $short = trim((string) $short);
    if ($short === '' || !($p = db())) return false;
    addsub_ensure();
    try {
        $st = $p->prepare('SELECT add_url FROM addsub_map WHERE add_url LIKE ?');
        $st->execute(['%' . $short . '%']);
        foreach ($st as $r) {
            $segs = path_segments((string) parse_url((string) $r['add_url'], PHP_URL_PATH));
            if ($segs && end($segs) === $short) return true;
        }
    } catch (Throwable $e) {}
    return false;
}

function addsub_is_secondary($short, $username) {
    static $memo = [];
    if (!addsub_enabled()) return false;
    $u   = trim((string) $username);
    $suf = addsub_suffix();
    if ($u !== '' && $suf !== '' && strlen($u) > strlen($suf) && substr($u, -strlen($suf)) === $suf) return true;
    $k = (string) $short;
    if (array_key_exists($k, $memo)) return $memo[$k];
    return $memo[$k] = addsub_map_is_target($k);
}

function addsub_webhook_alive() { return time() - (int) setting('webhook_seen_ts', '0') < 86400; }

// hit — запись свежая; иначе в url остаётся прежний адрес второй: он нужен, если панель не ответит на поиск.
function addsub_cache_get($short) {
    $short = trim((string) $short);
    $miss = ['hit' => false, 'url' => null];
    if ($short === '' || !($p = db())) return $miss;
    addsub_ensure();
    try {
        $st = $p->prepare('SELECT add_url, ts FROM addsub_cache WHERE main_short = ?');
        $st->execute([$short]);
        $row = $st->fetch();
        if ($row) {
            $u = $row['add_url'];
            $none = ($u === null || $u === '');
            // «Второй учётки нет» живёт дольше, только пока вебхуки реально приходят: тогда её появление сбросит запись сразу.
            $ttl = $none && addsub_webhook_alive() ? max(addsub_cache_ttl(), 3600) : addsub_cache_ttl();
            return ['hit' => time() - (int) $row['ts'] < $ttl, 'url' => $none ? null : (string) $u];
        }
    } catch (Throwable $e) {}
    return $miss;
}

function addsub_cache_put($short, $url) {
    $short = trim((string) $short);
    if ($short === '' || !($p = db())) return;
    addsub_ensure();
    try {
        if (db_driver() === 'mysql') {
            $st = $p->prepare('INSERT INTO addsub_cache (main_short, add_url, ts) VALUES (?, ?, ?) ON DUPLICATE KEY UPDATE add_url = VALUES(add_url), ts = VALUES(ts)');
        } else {
            $st = $p->prepare('INSERT INTO addsub_cache (main_short, add_url, ts) VALUES (?, ?, ?) ON CONFLICT(main_short) DO UPDATE SET add_url = excluded.add_url, ts = excluded.ts');
        }
        $st->execute([$short, ($url !== null && $url !== '' ? (string) $url : null), time()]);
    } catch (Throwable $e) {}
}

function addsub_cache_drop_by_target($short) {
    $short = trim((string) $short);
    if ($short === '' || !($p = db())) return;
    addsub_ensure();
    try { $p->prepare('DELETE FROM addsub_cache WHERE add_url LIKE ?')->execute(['%' . $short . '%']); }
    catch (Throwable $e) {}
}

// Появилась или изменилась вторая учётка — основной с тем же именем без суффикса надо переискать её.
function addsub_cache_drop_main_of($username) {
    $u = trim((string) $username);
    $suf = addsub_suffix();
    if ($u === '' || strlen($u) <= strlen($suf) || substr($u, -strlen($suf)) !== $suf) return;
    $err = '';
    $main = remnawave_get_user_by_username(substr($u, 0, -strlen($suf)), $err);
    $short = is_array($main) ? (string) ($main['shortUuid'] ?? '') : '';
    if ($short !== '') addsub_cache_drop($short);
}

function addsub_cache_drop($short) {
    $short = trim((string) $short);
    if ($short === '' || !($p = db())) return;
    addsub_ensure();
    try { $p->prepare('DELETE FROM addsub_cache WHERE main_short = ?')->execute([$short]); }
    catch (Throwable $e) {}
}

function addsub_build_sub_url($short) {
    $short = (string) $short;
    if ($short === '') return '';
    $enc = rawurlencode($short);
    if (function_exists('subpage_active') && subpage_active()) {
        $base = remnawave_url();
        return $base === '' ? '' : $base . '/api/sub/' . $enc;
    }
    $dom = target_domain();
    return $dom === '' ? '' : 'https://' . $dom . '/' . sub_prefix_seg() . $enc;
}

function addsub_normalize_host($h) {
    $h = strtolower(trim((string) $h));
    if ($h === '' || $h[0] === '[') return $h;
    $pos = strpos($h, ':');
    if ($pos !== false) $h = substr($h, 0, $pos);
    return $h;
}

function addsub_self_hosts() {
    $out = [];
    foreach ([mirror_domain(), $_SERVER['HTTP_HOST'] ?? '', $_SERVER['SERVER_NAME'] ?? ''] as $h) {
        $h = addsub_normalize_host($h);
        if ($h !== '') $out[$h] = true;
    }
    return $out;
}

function addsub_rewrite_selfurl($url) {
    $url = trim((string) $url);
    if ($url === '') return $url;
    $p = parse_url($url);
    if (!is_array($p) || empty($p['host'])) return $url;
    $host = addsub_normalize_host($p['host']);
    if ($host === '' || !isset(addsub_self_hosts()[$host])) return $url;
    $path = ltrim((string) ($p['path'] ?? ''), '/');
    if (preg_match('~^api/sub/(.+)$~is', $path, $m)) $path = $m[1];
    else [$path] = sub_prefix_strip($path);
    if ($path === '') return $url;
    if (function_exists('subpage_active') && subpage_active()) {
        $base = remnawave_url();
        if ($base === '') return $url;
        if (addsub_normalize_host((string) (parse_url($base)['host'] ?? '')) === $host) return $url;
        $new = $base . '/api/sub/' . $path;
    } else {
        $dom = target_domain();
        if ($dom === '' || addsub_normalize_host($dom) === $host) return $url;
        $new = 'https://' . $dom . '/' . sub_prefix_seg() . $path;
    }
    if (!empty($p['query'])) $new .= '?' . $p['query'];
    return $new;
}

function addsub_resolve($short) {
    $short = trim((string) $short);
    if ($short === '') return null;

    $manual = addsub_map_get($short);
    if ($manual !== '') return ['url' => addsub_rewrite_selfurl($manual), 'mode' => 'manual'];

    $c = addsub_cache_get($short);
    if ($c['hit']) return $c['url'] === null ? null : ['url' => $c['url'], 'mode' => 'auto'];

    if (remnawave_url() === '' || remnawave_token() === '') return null;

    $old = $c['url'] === null ? null : ['url' => $c['url'], 'mode' => 'auto'];
    $err = ''; $codeA = 0;
    $userA = remnawave_get_user_by_short($short, $err, $codeA);
    if (!is_array($userA)) return $codeA === 404 ? null : $old;
    $uname = (string) ($userA['username'] ?? '');
    if ($uname === '') { addsub_cache_put($short, null); return null; }

    $suf = addsub_suffix();
    if ($suf !== '' && substr($uname, -strlen($suf)) === $suf) { addsub_cache_put($short, null); return null; }

    if (function_exists('apistat_expect')) apistat_expect(404);
    $codeB = 0;
    $userB = remnawave_get_user_by_username($uname . $suf, $err, $codeB);
    if (!is_array($userB)) {
        // Второй нет: запоминаем это и стираем запомненное «Резервом».
        if ($err === '' || $codeB === 404) {
            addsub_cache_put($short, null);
            addsub_swap_drop($short);
            return null;
        }
        // Запрос не принят (нет права, недопустимое имя): повтор даст то же, поэтому запоминаем. Сбой панели — нет.
        if ($codeB >= 400 && $codeB < 500 && !in_array($codeB, [401, 408, 429], true)) {
            addsub_cache_put($short, null);
            return null;
        }
        return $old;
    }

    $status = strtoupper((string) ($userB['status'] ?? ''));
    if ($status === 'DISABLED' || $status === 'EXPIRED') {
        addsub_cache_put($short, null);
        if ($status === 'DISABLED') addsub_swap_drop($short);
        return null;
    }

    $shortB = (string) ($userB['shortUuid'] ?? '');
    if ($shortB === '') { addsub_cache_put($short, null); return null; }

    $url = addsub_build_sub_url($shortB);
    if ($url === '') { addsub_cache_put($short, null); return null; }

    addsub_cache_put($short, $url);
    return ['url' => $url, 'mode' => 'auto'];
}

function addsub_parse_userinfo($v) {
    $out = ['up' => 0.0, 'down' => 0.0, 'total' => 0.0];
    foreach (explode(';', (string) $v) as $part) {
        $kv = explode('=', trim($part), 2);
        if (count($kv) !== 2) continue;
        $k = strtolower(trim($kv[0])); $n = (float) trim($kv[1]);
        if ($k === 'upload') $out['up'] = $n;
        elseif ($k === 'download') $out['down'] = $n;
        elseif ($k === 'total') $out['total'] = $n;
    }
    $out['raw'] = (string) $v;
    return $out;
}

function addsub_userinfo_kv($v) {
    $out = [];
    foreach (explode(';', (string) $v) as $part) {
        $kv = explode('=', trim($part), 2);
        if (count($kv) !== 2) continue;
        $k = strtolower(trim($kv[0]));
        if ($k === '' || isset($out[$k])) continue;
        $out[$k] = trim($kv[1]);
    }
    return $out;
}

function addsub_userinfo_from_b(array $headers, $info) {
    if (!is_array($info) || !isset($headers['subscription-userinfo'])) return $headers;
    $b = addsub_userinfo_kv($info['raw'] ?? '');
    if (!isset($b['upload']) && !isset($b['download'])) return $headers;
    $a = addsub_userinfo_kv($headers['subscription-userinfo']);
    foreach (['upload', 'download', 'total'] as $k) {
        $n = (float) ($b[$k] ?? 0);
        $a[$k] = sprintf('%.0f', (is_finite($n) && $n > 0) ? floor($n) : 0);
    }
    $parts = [];
    foreach ($a as $k => $v) $parts[] = $k . '=' . $v;
    $headers['subscription-userinfo'] = implode('; ', $parts);
    $refill = (string) ($info['refill'] ?? '');
    if ($refill !== '') $headers['subscription-refill-date'] = $refill;
    else unset($headers['subscription-refill-date']);
    return $headers;
}

function addsub_traffic_exhausted($info) {
    if (!is_array($info)) return false;
    $total = (float) ($info['total'] ?? 0);
    if ($total <= 0) return false;
    return ((float) ($info['up'] ?? 0) + (float) ($info['down'] ?? 0)) >= $total;
}

function addsub_fetch_prepare($url, $client_override = null) {
    $url = trim((string) $url);
    if ($url === '') return [null, null];
    $skip = [
        'host', 'connection', 'content-length', 'transfer-encoding', 'content-type', 'accept-encoding',
        'cookie', 'authorization', 'x-forwarded-for', 'x-forwarded-proto',
        'x-remnawave-real-ip',
        'if-none-match', 'if-modified-since', 'if-match', 'if-unmodified-since', 'if-range',
    ];
    $client_headers = [];
    if (is_array($client_override)) {
        foreach ($client_override as $k => $v) $client_headers[(string) $k] = $v;
    } elseif (!empty($GLOBALS['chan_headers']) && is_array($GLOBALS['chan_headers'])) {
        foreach ($GLOBALS['chan_headers'] as $k => $v) $client_headers[(string) $k] = $v;
    } elseif (function_exists('getallheaders')) {
        foreach (getallheaders() as $k => $v) $client_headers[(string) $k] = $v;
    } else {
        foreach ($_SERVER as $sk => $sv) {
            if (strpos($sk, 'HTTP_') !== 0) continue;
            $hn = str_replace(' ', '-', ucwords(strtolower(str_replace('_', ' ', substr($sk, 5)))));
            $client_headers[$hn] = $sv;
        }
    }
    $headers = [];
    $seen_ua = false; $seen_accept = false;
    $seen = []; $ua_val = '';
    foreach ($client_headers as $k => $v) {
        $lk = strtolower((string) $k);
        if (in_array($lk, $skip, true)) continue;
        if ($lk === 'user-agent') { $seen_ua = true; $ua_val = (string) $v; }
        if ($lk === 'accept')     $seen_accept = true;
        $seen[$lk] = true;
        $headers[] = $k . ': ' . $v;
    }
    if ($ua_val !== '' && function_exists('ua_hwid_parse') && ua_hwid_parse()) {
        foreach (ua_hwid_keys() as $uk) {
            if (isset($seen[$uk])) continue;
            $uv = ua_hwid_extract($ua_val, $uk);
            if ($uv !== '') $headers[] = $uk . ': ' . $uv;
        }
    }
    if (!$seen_ua)     $headers[] = 'User-Agent: submw';
    if (!$seen_accept) $headers[] = 'Accept: */*';
    if (strpos($url, 'http://') === 0) {
        $headers[] = 'x-forwarded-proto: https';
        $headers[] = 'x-forwarded-for: 127.0.0.1';
    }
    if (function_exists('client_ip')) $headers[] = 'x-remnawave-real-ip: ' . client_ip();

    $st = new stdClass();
    $st->info = null;
    $st->refill = null;
    $ch = curl_init();
    curl_setopt_array($ch, [
        CURLOPT_URL            => $url,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_MAXREDIRS      => 5,
        CURLOPT_CONNECTTIMEOUT => 5,
        CURLOPT_TIMEOUT        => min(proxy_timeout(), 15),
        CURLOPT_SSL_VERIFYPEER => api_tls_verify(),
        CURLOPT_SSL_VERIFYHOST => api_tls_verify() ? 2 : 0,
        CURLOPT_HTTP_VERSION   => CURL_HTTP_VERSION_1_1,
        CURLOPT_ENCODING       => '',
        CURLOPT_HTTPHEADER     => $headers,
        CURLOPT_HEADER         => false,
        CURLOPT_HEADERFUNCTION => function ($curl, $h) use ($st) {
            $t = trim($h);
            if (strpos($t, 'HTTP/') === 0) { $st->info = null; $st->refill = null; return strlen($h); }
            $parts = explode(':', $t, 2);
            if (count($parts) === 2 && strtolower(trim($parts[0])) === 'subscription-userinfo') {
                $st->info = addsub_parse_userinfo(trim($parts[1]));
            } elseif (count($parts) === 2 && strtolower(trim($parts[0])) === 'subscription-refill-date') {
                $st->refill = trim($parts[1]);
            }
            return strlen($h);
        },
    ]);
    return [$ch, $st];
}

function addsub_fetch_collect($ch, $st, $body) {
    $err  = curl_error($ch);
    $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    if ($err || $code < 200 || $code >= 300 || !is_string($body)) return [null, null];
    $info = ($st instanceof stdClass) ? $st->info : null;
    if (is_array($info)) $info['refill'] = $st->refill;
    return [$body, $info];
}

function addsub_fetch_body($url, $client_override = null) {
    [$ch, $st] = addsub_fetch_prepare($url, $client_override);
    if (!$ch) return [null, null];
    $body = curl_exec($ch);
    $out  = addsub_fetch_collect($ch, $st, is_string($body) ? $body : null);
    return $out;
}

function addsub_label_uri($line, $label) {
    if ($label === '') return $line;
    if (stripos($line, 'vmess://') === 0) return addsub_label_vmess($line, $label);
    if (stripos($line, 'ssr://') === 0) return $line;
    $hash = strpos($line, '#');
    if ($hash === false) return $line . '#' . rawurlencode($label);
    $rem = rawurldecode(substr($line, $hash + 1));
    return substr($line, 0, $hash) . '#' . rawurlencode($label . ' ' . $rem);
}

function addsub_merge($a, $b, $format, $short = '', $swap = true) {
    if (!is_string($a) || $a === '' || !is_string($b) || $b === '') return $a;
    try {
        if ($format === 'clash') return addsub_merge_clash($a, $b);
        $t = ltrim($b);
        if ($t === '' || ($t[0] !== '[' && $t[0] !== '{')) return addsub_merge_base64($a, $b);
        $ob = json_decode($b, true);
        if (squadconf_is_singbox($ob)) return addsub_merge_singbox($a, $b);
        if (addsub_xray_enabled()) return ($swap && addsub_swap_enabled()) ? addsub_swap_merge($a, $b, $short) : addsub_merge_xray($a, $b);
        return $a;
    } catch (Throwable $e) { error_log('submw addsub merge: ' . $e->getMessage()); return $a; }
}

function addsub_decode_uri_list($b) {
    $t = trim(preg_replace('~^\xEF\xBB\xBF~', '', ltrim((string) $b)));
    $d = base64_decode($t, true);
    return ($d !== false && strpos($d, '://') !== false) ? preg_replace('~^\xEF\xBB\xBF~', '', $d) : $t;
}

function addsub_merge_base64($a, $b) {
    $da = base64_decode(trim($a), true);
    if ($da === false) return $a;
    $db = addsub_decode_uri_list($b);
    if ($db === '') return $a;
    $label = addsub_label();
    $existing = [];
    foreach (preg_split('/\r\n|\r|\n/', $da) as $ln) { $ln = trim($ln); if ($ln !== '') $existing[$ln] = true; }
    $add = [];
    foreach (preg_split('/\r\n|\r|\n/', $db) as $ln) {
        $ln = trim($ln);
        if (!preg_match('~^[a-z][a-z0-9+.-]*://\S~i', $ln)) continue;
        $ln2 = addsub_label_uri($ln, $label);
        if (isset($existing[$ln]) || isset($existing[$ln2])) continue;
        $existing[$ln2] = true;
        $add[] = $ln2;
    }
    if (!$add) return $a;
    $sep = (strpos($da, "\r\n") !== false) ? "\r\n" : "\n";
    return base64_encode(rtrim($da, "\r\n") . $sep . implode($sep, $add));
}

// Где в элементе списка Clash (узел или группа) стоит имя: [позиция, длина] или null.
function addsub_clash_name_pos($item) {
    if (preg_match('~^\s*-\s*\{~', $item)) {
        $re = '~[{,]\s*"?name"?:\s*("(?:[^"\\\\]|\\\\.)*"|\'(?:[^\']|\'\')*\'|[^,}]+)~';
    } else {
        // Ключи элемента стоят под первым из них: «- type: ss», ниже «  name: …».
        if (!preg_match('~^(\s*)-(\s*)~', $item, $m)) return null;
        $pad = strlen(substr((string) strrchr("\n" . $m[0], "\n"), 1));
        $re = '~(?:\A\s*-\s*|^ {' . $pad . '})"?name"?:[ \t]*(\S.*)$~m';
    }
    return preg_match($re, $item, $m, PREG_OFFSET_CAPTURE) ? [$m[1][1], strlen($m[1][0])] : null;
}

function addsub_clash_item_name($item) {
    $at = addsub_clash_name_pos($item);
    return $at ? yaml_scalar(substr($item, $at[0], $at[1])) : '';
}

// Элементы списка верхнего уровня («proxies», «proxy-groups») целиком, строками.
function addsub_clash_items($yaml, $key) {
    $lines = preg_split('/\r\n|\r|\n/', (string) $yaml);
    $out = [];
    foreach ($lines as $i => $ln) {
        if (!preg_match('~^' . $key . ':\s*(?:#.*)?$~', $ln)) continue;
        foreach (yaml_list($lines, $i + 1, 0)[1] as [$from, $to]) $out[] = implode("\n", array_slice($lines, $from, $to - $from));
    }
    return $out;
}

function addsub_label_vmess($line, $label) {
    $raw = substr($line, 8);
    $frag = '';
    if (($h = strpos($raw, '#')) !== false) { $frag = substr($raw, $h + 1); $raw = substr($raw, 0, $h); }
    $b64 = strtr(trim($raw), '-_', '+/');
    $pad = strlen($b64) % 4;
    if ($pad) $b64 .= str_repeat('=', 4 - $pad);
    $dec = base64_decode($b64, true);
    $o = is_string($dec) ? json_decode($dec) : null;
    if (!is_object($o)) {
        if ($frag === '') return $line;
        return substr($line, 0, 8) . $raw . '#' . rawurlencode($label . ' ' . rawurldecode($frag));
    }
    $ps = isset($o->ps) ? trim((string) $o->ps) : '';
    $o->ps = $ps !== '' ? ($label . ' ' . $ps) : $label;
    $enc = json_encode($o, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    if ($enc === false) return $line;
    return 'vmess://' . base64_encode($enc);
}

function addsub_merge_clash($a, $b) {
    $label = addsub_label();
    $taken = [];
    foreach (array_merge(addsub_clash_items($a, 'proxies'), addsub_clash_items($a, 'proxy-groups')) as $item) $taken[addsub_clash_item_name($item)] = true;
    $blocks = []; $names = [];
    foreach (addsub_clash_items($b, 'proxies') as $item) {
        $at = addsub_clash_name_pos($item);
        $name = addsub_clash_item_name($item);
        if ($name === '') continue;
        if ($label !== '') $name = $label . ' ' . $name;
        if (isset($taken[$name])) continue;
        $taken[$name] = true;
        // Имя в узле и в группах пишется одинаково, каким бы способом его ни записала вторая подписка.
        $blocks[] = substr_replace($item, yaml_q($name), $at[0], $at[1]);
        $names[] = $name;
    }
    return $blocks ? clash_insert_proxies($a, $blocks, $names) : $a;
}

function addsub_singbox_is_node($o) {
    if (!is_object($o)) return false;
    $t = (string) ($o->type ?? '');
    if ($t === '' || !isset($o->tag)) return false;
    return !in_array($t, ['selector', 'urltest', 'direct', 'block', 'dns'], true);
}

function addsub_merge_singbox($a, $b) {
    if (!squadconf_is_singbox(json_decode((string) $a, true))) return $a;
    $oa = json_decode((string) $a);
    $ob = json_decode((string) $b);
    if (!is_object($oa) || !isset($oa->outbounds) || !is_array($oa->outbounds)) return $a;
    if (!is_object($ob) || !isset($ob->outbounds) || !is_array($ob->outbounds)) return $a;
    $label = addsub_label();
    $existing = [];
    foreach ($oa->outbounds as $o) if (is_object($o) && isset($o->tag)) $existing[(string) $o->tag] = true;
    $added = [];
    foreach ($ob->outbounds as $o) {
        if (!addsub_singbox_is_node($o)) continue;
        $tag = (string) $o->tag;
        if ($label !== '') $tag = $label . ' ' . $tag;
        $base = $tag; $i = 1;
        while (isset($existing[$tag])) { $i++; $tag = $base . ' ' . $i; }
        $o->tag = $tag;
        $existing[$tag] = true;
        $oa->outbounds[] = $o;
        $added[] = $tag;
    }
    if (!$added) return $a;
    foreach ($oa->outbounds as $o) {
        if (is_object($o) && in_array(($o->type ?? ''), ['selector', 'urltest'], true) && isset($o->outbounds) && is_array($o->outbounds)) {
            foreach ($added as $tg) if (!in_array($tg, $o->outbounds, true)) $o->outbounds[] = $tg;
        }
    }
    $enc = json_encode($oa, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    return $enc === false ? $a : $enc;
}

function addsub_xray_is_node($o) {
    if (!is_object($o)) return false;
    $proto = (string) ($o->protocol ?? '');
    if ($proto === '') return false;
    return !in_array($proto, ['freedom', 'blackhole', 'dns'], true);
}

function addsub_xray_collect($ob) {
    $nodes = [];
    if (is_object($ob) && isset($ob->outbounds) && is_array($ob->outbounds)) {
        foreach ($ob->outbounds as $o) if (addsub_xray_is_node($o)) $nodes[] = $o;
        return $nodes;
    }
    if (is_array($ob)) {
        foreach ($ob as $el) {
            if (is_object($el) && isset($el->outbounds) && is_array($el->outbounds)) {
                foreach ($el->outbounds as $o) if (addsub_xray_is_node($o)) $nodes[] = $o;
            }
        }
    }
    return $nodes;
}

function addsub_xray_configs($o) {
    if (is_object($o) && isset($o->outbounds) && is_array($o->outbounds)) return [$o];
    $out = [];
    if (is_array($o)) {
        foreach ($o as $el) {
            if (is_object($el) && isset($el->outbounds) && is_array($el->outbounds)) $out[] = $el;
        }
    }
    return $out;
}

function addsub_merge_xray($a, $b) {
    $oa = json_decode((string) $a);
    $ob = json_decode((string) $b);
    if ((!is_object($oa) && !is_array($oa)) || (!is_object($ob) && !is_array($ob))) return $a;
    if (is_array($oa)) {
        $cfgs = addsub_xray_configs($ob);
        if (!$cfgs) return $a;
        $label = addsub_label();
        $existing = [];
        foreach ($oa as $el) if (is_object($el) && isset($el->remarks)) $existing[(string) $el->remarks] = true;
        foreach ($cfgs as $el) {
            $nm = trim((string) ($el->remarks ?? ''));
            if ($label !== '') $nm = trim($label . ' ' . $nm);
            if ($nm !== '') {
                $base = $nm; $i = 1;
                while (isset($existing[$nm])) { $i++; $nm = $base . ' ' . $i; }
                $el->remarks = $nm;
                $existing[$nm] = true;
            }
            $oa[] = $el;
        }
        $enc = json_encode($oa, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        return $enc === false ? $a : $enc;
    }
    $nodes = addsub_xray_collect($ob);
    if (!$nodes) return $a;
    if (!isset($oa->outbounds) || !is_array($oa->outbounds)) return $a;
    $used = [];
    foreach ($oa->outbounds as $ex) { if (is_object($ex) && isset($ex->tag) && $ex->tag !== '') $used[(string) $ex->tag] = true; }
    foreach ($nodes as $n) {
        if (is_object($n) && isset($n->tag) && $n->tag !== '') {
            $base = (string) $n->tag; $nm = $base; $i = 1;
            while (isset($used[$nm])) { $i++; $nm = $base . '-' . $i; }
            if ($nm !== $base) $n->tag = $nm;
            $used[$nm] = true;
        }
        $oa->outbounds[] = $n;
    }
    $enc = json_encode($oa, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    return $enc === false ? $a : $enc;
}

function addsub_swap_ddl($drv) {
    if ($drv === 'mysql') {
        return "CREATE TABLE IF NOT EXISTS addsub_swap (
            main_short VARCHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
            data MEDIUMTEXT NOT NULL,
            ts INT UNSIGNED NOT NULL DEFAULT 0,
            PRIMARY KEY (main_short)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";
    }
    return "CREATE TABLE IF NOT EXISTS addsub_swap (
        main_short TEXT NOT NULL PRIMARY KEY,
        data TEXT NOT NULL,
        ts INTEGER NOT NULL DEFAULT 0
    )";
}

function addsub_swap_ensure() {
    static $done = false;
    if ($done) return;
    $done = true;
    if (!($p = db())) return;
    try { $p->exec(addsub_swap_ddl(db_driver())); }
    catch (Throwable $e) { error_log('submw addsub swap ensure: ' . $e->getMessage()); }
}

function addsub_swap_str($v) { return is_scalar($v) ? (string) $v : ''; }

function addsub_swap_load($short) {
    $short = trim((string) $short);
    if ($short === '' || !($p = db())) return [];
    addsub_swap_ensure();
    try {
        $st = $p->prepare('SELECT data FROM addsub_swap WHERE main_short = ?');
        $st->execute([$short]);
        $v = $st->fetchColumn();
        if ($v === false || $v === null) return [];
        $d = json_decode((string) $v, true);
        return is_array($d) ? $d : [];
    } catch (Throwable $e) { return []; }
}

function addsub_swap_save($short, array $map, array $old) {
    $short = trim((string) $short);
    if ($short === '' || !($p = db())) return;
    ksort($map); ksort($old);
    $enc = json_encode($map, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    if ($enc === false || $enc === json_encode($old, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)) return;
    // Параллельный запрос уже признал вторую отсутствующей и стёр запомненное — не возвращать его.
    $c = addsub_cache_get($short);
    if ($c['hit'] && $c['url'] === null) return;
    addsub_swap_ensure();
    try {
        if (db_driver() === 'mysql') {
            $st = $p->prepare('INSERT INTO addsub_swap (main_short, data, ts) VALUES (?, ?, ?) ON DUPLICATE KEY UPDATE data = VALUES(data), ts = VALUES(ts)');
        } else {
            $st = $p->prepare('INSERT INTO addsub_swap (main_short, data, ts) VALUES (?, ?, ?) ON CONFLICT(main_short) DO UPDATE SET data = excluded.data, ts = excluded.ts');
        }
        $st->execute([$short, $enc, time()]);
    } catch (Throwable $e) { error_log('submw addsub swap save: ' . $e->getMessage()); }
}

function addsub_swap_drop($short) {
    $short = trim((string) $short);
    if ($short === '' || !($p = db())) return;
    addsub_swap_ensure();
    try { $p->prepare('DELETE FROM addsub_swap WHERE main_short = ?')->execute([$short]); }
    catch (Throwable $e) { error_log('submw addsub swap drop: ' . $e->getMessage()); }
}

function addsub_swap_is_label_addr($addr) {
    $a = strtolower(trim((string) $addr, " []"));
    if ($a === '' || $a === 'localhost') return true;
    if (filter_var($a, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4) !== false) return $a === '0.0.0.0' || strpos($a, '127.') === 0;
    if (filter_var($a, FILTER_VALIDATE_IP, FILTER_FLAG_IPV6) !== false) return inet_pton($a) === inet_pton('::') || inet_pton($a) === inet_pton('::1');
    return false;
}

function addsub_swap_target($o) {
    if (!is_object($o) || !isset($o->protocol) || !is_string($o->protocol)) return null;
    if (!addsub_xray_is_node($o)) return null;
    $proto = strtolower((string) $o->protocol);
    $s = (isset($o->settings) && is_object($o->settings)) ? $o->settings : null;
    if (!$s) return null;
    $t = null;
    if ($proto === 'vless' || $proto === 'vmess') {
        if (isset($s->vnext) && is_array($s->vnext)) {
            $v = $s->vnext[0] ?? null;
            $u = (is_object($v) && isset($v->users) && is_array($v->users)) ? ($v->users[0] ?? null) : null;
            if (!is_object($u)) return null;
            $t = ['addr' => $v->address ?? '', 'port' => $v->port ?? 0, 'cred' => $u, 'field' => 'id', 'extra' => ''];
        } elseif (isset($s->address)) {
            $t = ['addr' => $s->address, 'port' => $s->port ?? 0, 'cred' => $s, 'field' => 'id', 'extra' => ''];
        }
    } elseif ($proto === 'trojan' || $proto === 'shadowsocks') {
        if (isset($s->servers) && is_array($s->servers)) {
            $v = $s->servers[0] ?? null;
            if (!is_object($v)) return null;
            $t = ['addr' => $v->address ?? '', 'port' => $v->port ?? 0, 'cred' => $v, 'field' => 'password', 'extra' => addsub_swap_str($v->method ?? '')];
        } elseif (isset($s->address)) {
            $t = ['addr' => $s->address, 'port' => $s->port ?? 0, 'cred' => $s, 'field' => 'password', 'extra' => addsub_swap_str($s->method ?? '')];
        }
    } elseif ($proto === 'hysteria') {
        $hs = (isset($o->streamSettings) && is_object($o->streamSettings) && isset($o->streamSettings->hysteriaSettings) && is_object($o->streamSettings->hysteriaSettings)) ? $o->streamSettings->hysteriaSettings : null;
        if ($hs && isset($s->address)) $t = ['addr' => $s->address, 'port' => $s->port ?? 0, 'cred' => $hs, 'field' => 'auth', 'extra' => ''];
    }
    if (!$t) return null;
    $f = $t['field'];
    if (!isset($t['cred']->$f) || !is_string($t['cred']->$f) || $t['cred']->$f === '') return null;
    if ($f === 'id' && trim($t['cred']->$f, '0-') === '') return null;
    $t['proto'] = $proto;
    return $t;
}

function addsub_swap_key($o) {
    $t = addsub_swap_target($o);
    if (!$t || !is_scalar($t['addr']) || !is_scalar($t['port'])) return ['', null];
    $addr = strtolower(trim((string) $t['addr']));
    $port = (int) $t['port'];
    if ($port <= 0 || addsub_swap_is_label_addr($addr)) return ['', null];
    $ss = (isset($o->streamSettings) && is_object($o->streamSettings)) ? $o->streamSettings : new stdClass();
    $net = strtolower(addsub_swap_str($ss->network ?? ''));
    if ($net === '' || $net === 'raw') $net = 'tcp';
    if ($net === 'splithttp') $net = 'xhttp';
    $sec = strtolower(addsub_swap_str($ss->security ?? ''));
    if ($sec === '') $sec = 'none';
    $sni = ''; $pbk = '';
    if ($sec === 'tls' && isset($ss->tlsSettings) && is_object($ss->tlsSettings)) {
        $sni = addsub_swap_str($ss->tlsSettings->serverName ?? '');
    } elseif ($sec === 'reality' && isset($ss->realitySettings) && is_object($ss->realitySettings)) {
        $sni = addsub_swap_str($ss->realitySettings->serverName ?? '');
        $pbk = addsub_swap_str($ss->realitySettings->publicKey ?? '');
    }
    $path = '';
    $where = [
        'ws'          => [['wsSettings', 'path']],
        'httpupgrade' => [['httpupgradeSettings', 'path']],
        'xhttp'       => [['xhttpSettings', 'path'], ['splithttpSettings', 'path']],
        'grpc'        => [['grpcSettings', 'serviceName']],
    ];
    foreach ($where[$net] ?? [] as [$sk, $sf]) {
        if (isset($ss->$sk) && is_object($ss->$sk) && isset($ss->$sk->$sf) && is_scalar($ss->$sk->$sf)) { $path = (string) $ss->$sk->$sf; break; }
    }
    $key = implode("\x1f", [$t['proto'], $addr, (string) $port, $net, $sec, strtolower($sni), $pbk, $path, $t['extra']]);
    return [$key, $t];
}

function addsub_swap_collect($ob) {
    $map = [];
    foreach (addsub_xray_configs($ob) as $cfg) {
        foreach ($cfg->outbounds as $o) {
            [$k, $t] = addsub_swap_key($o);
            if ($k === '' || isset($map[$k])) continue;
            $map[$k] = (string) $t['cred']->{$t['field']};
        }
    }
    return $map;
}

function addsub_swap_apply($a, $b, $short) {
    if (!is_string($a) || $a === '') return [$a, []];
    $t = ltrim($a);
    if ($t === '' || ($t[0] !== '[' && $t[0] !== '{')) return [$a, []];
    $map = [];
    if (is_string($b) && $b !== '') {
        $ob = json_decode($b);
        if (is_object($ob) || is_array($ob)) $map = addsub_swap_collect($ob);
    }
    $saved = addsub_swap_load($short);
    $from_saved = !$map;
    if ($map) addsub_swap_save($short, $map, $saved);
    else $map = $saved;
    if (!$map) return [$a, []];
    $oa = json_decode($a);
    $cfgs = addsub_xray_configs($oa);
    if (!$cfgs) return [$a, []];
    $hit = []; $changed = false; $cnt = 0;
    foreach ($cfgs as $cfg) {
        foreach ($cfg->outbounds as $o) {
            [$k, $tg] = addsub_swap_key($o);
            if ($k === '' || !isset($map[$k]) || !is_string($map[$k]) || $map[$k] === '') continue;
            $hit[$k] = true;
            $cnt++;
            $f = $tg['field'];
            if ($tg['cred']->$f !== $map[$k]) { $tg['cred']->$f = $map[$k]; $changed = true; }
        }
    }
    if ($cnt > 0) $GLOBALS['addsub_swap_stat'] = ['r' => $cnt, 'rm' => $from_saved ? 1 : 0];
    if (!$changed) return [$a, $hit];
    $enc = json_encode($oa, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    return [$enc === false ? $a : $enc, $hit];
}

function addsub_swap_merge($a, $b, $short) {
    [$a2, $hit] = addsub_swap_apply($a, $b, $short);
    if (!$hit) return addsub_merge_xray($a2, $b);
    $oa = json_decode((string) $a2);
    $ob = json_decode((string) $b);
    $keep = [];
    foreach (addsub_xray_configs($ob) as $cfg) {
        $rest = []; $real = 0; $gone = 0;
        foreach ($cfg->outbounds as $o) {
            [$k] = addsub_swap_key($o);
            if ($k !== '') {
                $real++;
                if (isset($hit[$k])) { $gone++; continue; }
            }
            $rest[] = $o;
        }
        if ($real > 0 && $gone === $real) continue;
        if (!is_array($oa)) $cfg->outbounds = $rest;
        $keep[] = $cfg;
    }
    if (!$keep) return $a2;
    $enc = json_encode($keep, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    return $enc === false ? $a2 : addsub_merge_xray($a2, $enc);
}

function addsub_inject_stub($a, $format, $label) {
    if (!is_string($a) || $a === '' || $label === '') return $a;
    try {
        if ($format === 'clash') return addsub_stub_clash($a, $label);
        $t = ltrim($a);
        if ($t === '' || ($t[0] !== '[' && $t[0] !== '{')) return addsub_stub_base64($a, $label);
        $obj = json_decode($a, true);
        if (squadconf_is_singbox($obj)) return addsub_stub_singbox($a, $label);
        if (addsub_xray_enabled()) return addsub_stub_xray($a, $label);
        return $a;
    } catch (Throwable $e) { error_log('submw addsub stub: ' . $e->getMessage()); return $a; }
}

function addsub_stub_base64($a, $label) {
    $da = base64_decode(trim($a), true);
    if ($da === false) return $a;
    $line = 'vless://00000000-0000-0000-0000-000000000000@0.0.0.0:1?security=none&type=tcp&encryption=none&flow=#' . rawurlencode($label);
    $sep = (strpos($da, "\r\n") !== false) ? "\r\n" : "\n";
    return base64_encode(rtrim($da, "\r\n") . $sep . $line);
}

function addsub_stub_clash($a, $label) {
    $block = '  - {name: ' . yaml_q($label) . ', type: ss, server: 127.0.0.1, port: 1, cipher: aes-128-gcm, password: "1", udp: false}';
    return clash_insert_proxies($a, [$block], [$label]);
}

function addsub_stub_singbox($a, $label) {
    if (!squadconf_is_singbox(json_decode((string) $a, true))) return $a;
    $oa = json_decode((string) $a);
    if (!is_object($oa) || !isset($oa->outbounds) || !is_array($oa->outbounds)) return $a;
    $tag = $label; $existing = [];
    foreach ($oa->outbounds as $o) if (is_object($o) && isset($o->tag)) $existing[(string) $o->tag] = true;
    $base = $tag; $i = 1;
    while (isset($existing[$tag])) { $i++; $tag = $base . ' ' . $i; }
    $oa->outbounds[] = [
        'type'        => 'shadowsocks',
        'tag'         => $tag,
        'server'      => '127.0.0.1',
        'server_port' => 1,
        'method'      => 'aes-128-gcm',
        'password'    => '1',
    ];
    foreach ($oa->outbounds as $o) {
        if (is_object($o) && in_array(($o->type ?? ''), ['selector', 'urltest'], true) && isset($o->outbounds) && is_array($o->outbounds)) {
            if (!in_array($tag, $o->outbounds, true)) $o->outbounds[] = $tag;
        }
    }
    $enc = json_encode($oa, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    return $enc === false ? $a : $enc;
}

function addsub_stub_xray($a, $label) {
    $oa = json_decode((string) $a);
    $node = [
        'protocol'       => 'vless',
        'tag'            => $label,
        'settings'       => ['vnext' => [[
            'address' => '0.0.0.0',
            'port'    => 1,
            'users'   => [['id' => '00000000-0000-0000-0000-000000000000', 'encryption' => 'none']],
        ]]],
        'streamSettings' => ['network' => 'tcp', 'security' => 'none'],
    ];
    if (is_object($oa) && isset($oa->outbounds) && is_array($oa->outbounds)) {
        $oa->outbounds[] = $node;
    } elseif (is_array($oa)) {
        $existing = [];
        foreach ($oa as $el) if (is_object($el) && isset($el->remarks)) $existing[(string) $el->remarks] = true;
        $nm = $label; $base = $nm; $i = 1;
        while (isset($existing[$nm])) { $i++; $nm = $base . ' ' . $i; }
        $oa[] = (object) ['remarks' => $nm, 'outbounds' => [$node]];
    } else {
        return $a;
    }
    $enc = json_encode($oa, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    return $enc === false ? $a : $enc;
}
