<?php

ini_set('display_errors', 0);
error_reporting(E_ALL);

require __DIR__ . '/lib.php';

// function_exists: прежний апдейтер пишет index.php раньше lib/cron.php.
if (function_exists('cron_intercept') && cron_intercept()) exit();
$api_src = function_exists('apistat_src') ? 'apistat_src' : static function ($s) {};
$api_src('chan');
chan_intercept();
$api_src('app');
if (app_intercept() === 'web') {
    require __DIR__ . '/admin/index.php';
    exit();
}
// Установки через мастер работают только за реверсом по домену; по IP — приманка.
if (setting('install_scenario', '') !== '' && submw_host_is_local()) {
    header('X-Robots-Tag: noindex, nofollow');
    landing_render();
    exit();
}

$target_domain = target_domain();

$request_uri = $_SERVER['REQUEST_URI'] ?? '/';
$parsed_url  = parse_url($request_uri);
$path        = isset($parsed_url['path']) ? ltrim($parsed_url['path'], '/') : '';
$query       = isset($parsed_url['query']) ? $parsed_url['query'] : '';
$path_pct    = strpos($path, '%') !== false;
if ($path_pct) $path = rawurldecode($path);
if ($path !== '' && preg_match('~(^|/)\.{1,2}(/|$)~', $path)) {
    header_remove('X-Powered-By');
    http_response_code(404);
    exit();
}
$path_wire = function ($p) use ($path_pct) {
    return $path_pct ? implode('/', array_map('rawurlencode', explode('/', (string) $p))) : (string) $p;
};

$apisub_in = false;
if ($path !== '' && apisub_accept_active() && remnawave_url() !== '' && preg_match('~^api/sub/(.+)~is', $path, $m)) {
    $path = $m[1];
    $apisub_in = true;
}

$prefix_in = false;
if (!$apisub_in) [$path, $prefix_in] = sub_prefix_strip($path);
$wire_path = ($prefix_in ? sub_prefix_seg() : '') . $path;

$api_src('page');
if (empty($path) || $path === 'index.php') {
    header('X-Robots-Tag: noindex, nofollow');
    landing_render();
    exit();
}

register_shutdown_function(function () {
    if (!function_exists('metrics_tick') || !empty($GLOBALS['submw_skip_metric'])) return;
    $t0 = $_SERVER['REQUEST_TIME_FLOAT'] ?? microtime(true);
    if (function_exists('fastcgi_finish_request')) @fastcgi_finish_request();
    metrics_tick((microtime(true) - $t0) * 1000, memory_get_peak_usage(true), !empty($GLOBALS['submw_real_sub']));
});
register_shutdown_function(function () {
    if (!function_exists('grace_retry_pending') || !empty($GLOBALS['submw_skip_metric'])) return;
    if (function_exists('fastcgi_finish_request')) @fastcgi_finish_request();
    if (!empty($GLOBALS['submw_grace_touch'])) {
        try { grace_touch($GLOBALS['submw_grace_touch'][0], $GLOBALS['submw_grace_touch'][1]); } catch (Throwable $e) { error_log('submw grace touch: ' . $e->getMessage()); }
    }
    if (!function_exists('cron_owns_grace') || !cron_owns_grace()) grace_retry_pending();
});

$skip_log =
    $path === ''
    || preg_match('~(^|/)(\.[^/]*|cdn-cgi/|assets/|static/|_next/)~i', $path)
    || preg_match('~\.(js|mjs|css|map|json|png|jpe?g|gif|svg|webp|ico|woff2?|ttf|eot|txt|xml|html?|env|bak|old|orig|save|swp|swo|copy|backup|tmp|sql|ya?ml|ini|conf|cfg|config|log|pem|key|crt|pfx|p12|zip|tar|gz|tgz|rar|7z|asp|aspx|jsp|cgi|exe|sh|bat|php\d?)$~i', $path)
    || substr($path, -1) === '~'
    || preg_match('~^(app|api|backend|frontend|server|config|credentials|secrets|keyfile|phpinfo\.php|wp-login\.php|wp-admin|xmlrpc\.php)$~i', $path)
    || preg_match('~(^|/)(favicon\.ico|robots\.txt|sitemap\.xml|browserconfig\.xml|apple-touch-icon[\w-]*\.png)$~i', $path)
    || junk_short_len_mismatch($path)
    || (function_exists('junk_set_paths_match') && junk_set_paths_match($path));

$junk_path = $skip_log && !junk_excluded($path);

// До страницы подписки: иначе мусор с браузерным User-Agent уходит туда мимо статистики и правил.
// function_exists: прежний апдейтер пишет index.php раньше lib/junk.php.
// Запрос канала c1 уже расшифрован и отвечается внутри канала — правила его не трогают.
if (function_exists('junk_gate') && !chan_active()) {
    $junk_ip   = client_ip();
    $junk_ua   = $_SERVER['HTTP_USER_AGENT'] ?? '';
    $junk_rule = junk_gate($path, $junk_ua);
    if ($junk_rule || ($junk_path && !junk_protected($path))) {
        junk_note($path, $junk_ip, $junk_ua, $junk_rule ? $junk_rule['mode'] : 'pass', $junk_rule);
        register_shutdown_function('junk_flush');
    }
    if ($junk_rule && $junk_rule['mode'] === 'cut') {
        junk_respond($junk_rule['resp']);
        exit();
    }
}

if (!$apisub_in && subpage_dispatch($path, $query, $path_wire($wire_path))) {
    exit();
}

$api_src($junk_path ? 'junk' : 'sub');

$to_panel = subpage_active() || $apisub_in;
if ($to_panel) {
    $target_url = remnawave_url() . '/api/sub/' . $path_wire($path);
} else {
    $target_url = 'https://' . $target_domain . '/' . $path_wire($wire_path);
}
if ($query) $target_url .= '?' . $query;

$chat_page = function_exists('chat_subpage_enabled') && chat_subpage_enabled();
$strip_conditional = !$junk_path && (addsub_enabled() || squadconf_any() || ((pagekeys_active() || $chat_page) && subpage_is_browser($_SERVER['HTTP_USER_AGENT'] ?? '')));
// Подмена параметров меняет тело: на 304 от панели приложение так и осталось бы с телом без подмены.
// Устройству, которому подмен не назначено, 304 проходит как раньше.
// function_exists('hostov_req_hwid'): если index.php сменился раньше lib/hostov.php, подмены не применяются — тело уходит как от панели.
if (!$strip_conditional && !$junk_path && function_exists('hostov_req_hwid') && hostov_any()) {
    $hv_segs = path_segments($path);
    $strip_conditional = $hv_segs && hostov_pick(hostov_rows_for($hv_segs[0]), hostov_req_hwid());
}
$conditional_hdrs = ['if-none-match', 'if-modified-since', 'if-match', 'if-unmodified-since', 'if-range'];

// Наверх всегда уходит GET без тела: с этими заголовками сервер ждёт тело и отвечает 400.
$drop_hdrs = ['host', 'content-length', 'transfer-encoding'];
$request_headers = [];
$strip_fwd = $to_panel;
if (!empty($GLOBALS['chan_headers'])) {
    foreach ($GLOBALS['chan_headers'] as $key => $value) {
        $request_headers[] = $key . ': ' . $value;
    }
} elseif (function_exists('getallheaders')) {
    foreach (getallheaders() as $key => $value) {
        $lk = strtolower($key);
        if (in_array($lk, $drop_hdrs, true)) continue;
        if ($strip_fwd && ($lk === 'x-forwarded-for' || $lk === 'x-forwarded-proto')) continue;
        if ($strip_conditional && in_array($lk, $conditional_hdrs, true)) continue;
        $request_headers[] = "$key: $value";
    }
} else {
    foreach ($_SERVER as $key => $value) {
        if (substr($key, 0, 5) === 'HTTP_') {
            $hn = str_replace(' ', '-', ucwords(strtolower(str_replace('_', ' ', substr($key, 5)))));
            $lh = strtolower($hn);
            if (in_array($lh, $drop_hdrs, true)) continue;
            if ($strip_fwd && ($lh === 'x-forwarded-for' || $lh === 'x-forwarded-proto')) continue;
            if ($strip_conditional && in_array($lh, $conditional_hdrs, true)) continue;
            $request_headers[] = "$hn: $value";
        }
    }
}

if ($to_panel) {
    if (strpos(remnawave_url(), 'http://') === 0) {
        $request_headers[] = 'x-forwarded-proto: https';
        $request_headers[] = 'x-forwarded-for: 127.0.0.1';
    }
    $request_headers[] = 'x-remnawave-real-ip: ' . client_ip();
    $request_headers = panel_auth_headers($request_headers);
}

$ua_hwid_value = '';
$ua_hwid_vals = [];
$ua_string = $_SERVER['HTTP_USER_AGENT'] ?? '';
if (ua_hwid_parse() && $ua_string !== '') {
    foreach (ua_hwid_keys() as $uk) {
        $sk = 'HTTP_' . strtoupper(str_replace('-', '_', $uk));
        if (isset($_SERVER[$sk]) && trim((string) $_SERVER[$sk]) !== '') continue;
        $uv = ua_hwid_extract($ua_string, $uk);
        if ($uv === '') continue;
        $request_headers[] = $uk . ': ' . $uv;
        $ua_hwid_vals[$uk] = $uv;
        if ($uk === 'x-hwid') $ua_hwid_value = $uv;
    }
}

$grabbed_headers = [];
$ch = curl_init();
curl_setopt_array($ch, [
    CURLOPT_URL            => $target_url,
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_FOLLOWLOCATION => true,
    CURLOPT_MAXREDIRS      => 5,
    CURLOPT_TIMEOUT        => proxy_timeout(),
    CURLOPT_SSL_VERIFYPEER => api_tls_verify(),
    CURLOPT_SSL_VERIFYHOST => api_tls_verify() ? 2 : 0,
    CURLOPT_HTTP_VERSION   => CURL_HTTP_VERSION_1_1,
    CURLOPT_ENCODING       => '',
    CURLOPT_HTTPHEADER     => $request_headers,
    CURLOPT_HEADER         => false,
    CURLOPT_HEADERFUNCTION => function ($curl, $header) use (&$grabbed_headers) {
        $len = strlen($header);
        $trim = trim($header);
        if ($trim === '') return $len;
        if (strpos($trim, 'HTTP/') === 0) { $grabbed_headers = []; return $len; }
        $parts = explode(':', $trim, 2);
        if (count($parts) === 2) {
            $grabbed_headers[strtolower(trim($parts[0]))] = trim($parts[1]);
        }
        return $len;
    },
]);
$addsub_pre = null;
if (!$junk_path && addsub_enabled() && addsub_parallel_enabled()) {
    $addsub_segs = path_segments($path);
    if ($addsub_segs && !grace_is_active($addsub_segs[0])) {
        try {
            $addsub_pre = ['short' => $addsub_segs[0],
                           'cached' => addsub_map_get($addsub_segs[0]) === '' && addsub_cache_get($addsub_segs[0])['hit'],
                           'src' => addsub_resolve($addsub_segs[0]),
                           'ch' => null, 'st' => null, 'body' => null, 'info' => null, 'ms' => 0];
            if ($addsub_pre['src']) {
                [$addsub_pre['ch'], $addsub_pre['st']] = addsub_fetch_prepare($addsub_pre['src']['url']);
            }
        } catch (Throwable $e) { error_log('submw addsub prefetch: ' . $e->getMessage()); $addsub_pre = null; }
    }
}

if ($addsub_pre !== null && $addsub_pre['ch'] !== null) {
    $mh = curl_multi_init();
    curl_multi_add_handle($mh, $ch);
    curl_multi_add_handle($mh, $addsub_pre['ch']);
    do {
        $mrc = curl_multi_exec($mh, $mactive);
        if ($mactive && curl_multi_select($mh, 1.0) === -1) usleep(10000);
    } while ($mactive && $mrc === CURLM_OK);
    $ch_res = CURLE_OK;
    while (($mi = curl_multi_info_read($mh)) !== false) {
        if ($mi['handle'] === $ch) $ch_res = $mi['result'];
    }
    $curl_errno = $ch_res;
    $response  = curl_multi_getcontent($ch);
    if ($response === null) $response = false;
    $curl_err  = curl_error($ch);
    $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $proxy_ms  = curl_getinfo($ch, CURLINFO_TOTAL_TIME) * 1000;
    if ($curl_err === '' && $ch_res !== CURLE_OK) $curl_err = curl_strerror($ch_res);
    if ($curl_err === '' && (int) $http_code === 0) $curl_err = 'no response';
    [$addsub_pre['body'], $addsub_pre['info']] = addsub_fetch_collect($addsub_pre['ch'], $addsub_pre['st'], curl_multi_getcontent($addsub_pre['ch']));
    $addsub_pre['ms'] = (int) round(((float) curl_getinfo($addsub_pre['ch'], CURLINFO_TOTAL_TIME)) * 1000);
    curl_multi_remove_handle($mh, $addsub_pre['ch']);
    $addsub_pre['ch'] = null;
    curl_multi_remove_handle($mh, $ch);
    curl_multi_close($mh);
} else {
    $response  = curl_exec($ch);
    $curl_err  = curl_error($ch);
    $curl_errno = curl_errno($ch);
    $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $proxy_ms  = curl_getinfo($ch, CURLINFO_TOTAL_TIME) * 1000;
}
if (function_exists('apistat_hit')) apistat_hit('GET', $to_panel ? '/api/sub/{x}' : '/{x}', $curl_err ? 0 : $http_code, $proxy_ms);
if ($junk_path && !$curl_err && (int) $http_code === 404 && function_exists('junk_404_capture')) junk_404_capture($response, $grabbed_headers['content-type'] ?? '');

$ip     = client_ip();
$ua     = $_SERVER['HTTP_USER_AGENT'] ?? '';
$segs   = path_segments($path);
$format = ((int) $http_code >= 200 && (int) $http_code < 300 && is_string($response)) ? detect_body_format($response, detect_client_format()) : detect_client_format();

$short_ov = find_override_in('shortuuid', $segs);

$current_hwid = $_SERVER['HTTP_X_HWID'] ?? '';
if ($current_hwid === '' && $ua_hwid_value !== '') $current_hwid = $ua_hwid_value;

$fail_log = function ($reason) use ($skip_log, $short_ov, $segs, $ip, $path, $ua, $current_hwid, $ua_hwid_vals, $http_code) {
    $short = $short_ov ? (string) $short_ov['match_value'] : (string) ($segs[0] ?? '');
    // function_exists: прежний апдейтер пишет index.php раньше lib/.
    if ($skip_log || nolog_is_set($short) || !function_exists('reqlog_known_token') || !reqlog_known_token($short, $short_ov)) return;
    log_request($ip, $short, $path, $ua, 'error', null, $current_hwid, [
        'er'   => ['c' => (int) $http_code, 'r' => $reason],
        'dv'   => reqlog_device($ua_hwid_vals),
        'chan' => chan_active() ? 1 : null,
    ]);
};

if ($curl_err) {
    // nginx с `return 444` закрывает соединение без ответа и на несуществующий адрес, и на сбой
    // панели. Адрес подписки — токен с префиксом и типом клиента, не больше трёх частей (ведущий
    // api/sub/ не считается): ему по-прежнему 502. Путь из четырёх частей и длиннее, в том числе
    // неоткрывшийся запрос канала (/c1/…), на обрыв без единого байта (52, а у старого libcurl с
    // OpenSSL 3 — 56) получает 404, как несуществующий адрес: иначе приложение сочтёт сервер
    // упавшим и не загрузит подписку обычным путём. Таймаут и отказ соединения — 502, как раньше.
    $hung_up = in_array($curl_errno, [CURLE_GOT_NOTHING, CURLE_RECV_ERROR], true) && (int) $http_code === 0;
    $long    = count(path_segments(preg_replace('~^api/sub/~i', '', $path))) >= 4;
    if ($hung_up && $long && !chan_active()) {
        header_remove('X-Powered-By');
        http_response_code(404);
    } else {
        http_response_code(502);
    }
    $fail_log(function_exists('reqlog_fail_reason') ? reqlog_fail_reason($curl_errno) : 'curl');
    die();
}

if (mask_notfound() && $http_code === 404) {
    header_remove('X-Powered-By');
    http_response_code(404);
    $fail_log('http');
    die();
}
$expire_ts    = parse_expire_from_userinfo($grabbed_headers['subscription-userinfo'] ?? null);
$now          = time();
$trust_header = trust_header_expire();

$decision   = 'normal';
$short_uuid = '';

$blocked = false;
if ($current_hwid !== '') {
    $hwid_ov = find_override('hwid', $current_hwid);
    if ($hwid_ov && $hwid_ov['reason'] === 'blocked') $blocked = true;
}
if ($short_ov) {
    $short_uuid = $short_ov['match_value'];
    if ($short_ov['reason'] === 'blocked') $blocked = true;
}

if ($short_uuid === '' && $segs) $short_uuid = $segs[0];

$panel_hwid_block = isset($grabbed_headers['x-hwid-limit'])
    || isset($grabbed_headers['x-hwid-max-devices-reached'])
    || isset($grabbed_headers['x-hwid-not-supported']);
$gate_short = $junk_path ? '' : $short_uuid;

$expired = false;
$header_says_expired = ($expire_ts !== null && $expire_ts < $now);
$header_says_valid   = ($expire_ts !== null && $expire_ts >= $now);
$db_says_expired     = ($short_ov && $short_ov['reason'] === 'expired');

if ($trust_header) {
    if ($header_says_expired) {
        $expired = true;
    } elseif ($db_says_expired && !$header_says_valid) {
        $expired = true;
    }
} else {
    $expired = $db_says_expired;
}

if ($db_says_expired && $header_says_valid && $short_ov['source'] === 'webhook' && !squadconf_user_inactive($gate_short)) {
    delete_override('shortuuid', $short_ov['match_value'], 'webhook');
}

if (!$expired && $db_says_expired && squadconf_user_inactive($gate_short)) {
    $expired = true;
}

$ov_created = is_array($short_ov) ? ($short_ov['created_at'] ?? null) : null;
if ($expired && expired_grace_passed($expire_ts, $ov_created, $now) && !squadconf_user_inactive($gate_short)) {
    $expired = false;
}

if ($blocked)      $decision = 'blocked';
elseif ($expired)  $decision = 'expired';

if (!$skip_log && nolog_is_set($short_uuid)) $skip_log = true;

$passthrough = ['profile-title', 'support-url', 'profile-update-interval',
                'profile-web-page-url', 'subscription-userinfo', 'content-disposition',
                'announce', 'announce-url'];

$is_page = stripos($grabbed_headers['content-type'] ?? '', 'text/html') === 0;
if ($is_page || preg_match('~^(assets|\.well-known|cdn-cgi)(/|$)~i', $path)) $GLOBALS['submw_skip_metric'] = true;

if (!chan_active() && $is_page && chan_page_404() && $short_uuid !== '' && !$junk_path
    && chan_state_get($short_uuid) !== null) {
    header_remove('X-Powered-By');
    http_response_code(404);
    die();
}

if (!chan_active() && $decision === 'normal' && $short_uuid !== '' && !$junk_path
    && chan_hard($short_uuid)) {
    chan_state_downgrade($short_uuid);
    http_response_code(200);
    header('Content-Type: ' . ($grabbed_headers['content-type'] ?? 'text/plain; charset=utf-8'));
    foreach ($passthrough as $h) {
        if (isset($grabbed_headers[$h])) header($h . ': ' . $grabbed_headers[$h]);
    }
    $chan_stub = chan_stub_body($format);
    echo $chan_stub;
    if (!$skip_log && !$is_page) {
        $GLOBALS['submw_real_sub'] = true;
        log_request($ip, $short_uuid, $path, $ua, $decision, $expire_ts, $current_hwid, [
            'bytes' => strlen($chan_stub),
            'as'    => ['s' => 'skip'],
            'dv'    => reqlog_device($ua_hwid_vals),
            'chan'  => 'down',
        ]);
    }
    die();
}

$do_substitute = ($decision === 'blocked');
if ($do_substitute) {
    header('HTTP/1.1 200 OK');
    if (isset($grabbed_headers['content-type'])) {
        header('Content-Type: ' . $grabbed_headers['content-type']);
    } else {
        header('Content-Type: text/plain; charset=utf-8');
    }

    foreach ($passthrough as $h) {
        if (isset($grabbed_headers[$h])) header($h . ': ' . $grabbed_headers[$h]);
    }

    $sub_body = build_override_body($decision, $format);
    echo $sub_body;
    if (!$skip_log && !$is_page && reqlog_is_real($grabbed_headers, $decision, $short_ov)) {
        $GLOBALS['submw_real_sub'] = true;
        log_request($ip, $short_uuid, $path, $ua, $decision, $expire_ts, $current_hwid, [
            'bytes' => strlen($sub_body),
            'as'    => ['s' => 'skip'],
            'dv'    => reqlog_device($ua_hwid_vals),
        ]);
    }
    exit();
}

$response_premod = $response;

$log_hv = [];
$hv_notes = [];
$hv_sub = [];
// В грейсе у пользователя хосты грейс-сквада — его подменам там не к чему относиться.
if ($decision === 'normal' && $short_uuid !== '' && !$junk_path && !$is_page && !$panel_hwid_block
    && (int) $http_code >= 200 && (int) $http_code < 300 && function_exists('hostov_req_hwid')
    && ($hv_rows = hostov_rows_for($short_uuid)) && !grace_is_active($short_uuid)) {
    [$hv_rows, $hv_sub] = hostov_split(hostov_pick($hv_rows, $current_hwid));
    if ($hv_rows) {
        [$response, $hv_hits] = hostov_apply($response, $format, $hv_rows, $ua);
        $hv_notes[] = [$hv_rows, $hv_hits];
        foreach ($hv_hits as $hv) $log_hv[] = hostov_log_row($hv);
    }
}

$log_wg = 0;
$log_as = ['s' => 'off'];
if ($decision === 'normal' && $short_uuid !== '' && !$junk_path && squadconf_any()
    && !$panel_hwid_block && !squadconf_user_inactive($gate_short)) {
    $u_state = squadconf_user_state($short_uuid);
    if ($u_state['squads'] || $u_state['status'] !== '') {
        $u_prof = squadconf_profile($response, $format);
        $u_cfgs = wglease_select($short_uuid, $current_hwid, $u_state['squads'], $u_prof);
        if ($u_cfgs) {
            $u_body = squadconf_inject($response, $format, $u_cfgs, $u_prof, $u_sent);
            if ($u_body !== $response) $log_wg = count($u_sent);
            $response = $u_body;
        }
    }
}

if ($decision === 'normal' && $short_uuid !== '' && !$junk_path && addsub_enabled()
    && ($panel_hwid_block || squadconf_user_inactive($gate_short))) {
    $log_as = ['s' => 'skip'];
} elseif ($decision === 'normal' && $short_uuid !== '' && !$junk_path && addsub_enabled()
    && grace_is_active($short_uuid)) {
    $log_as = ['s' => 'grace'];
} elseif ($decision === 'normal' && $short_uuid !== '' && !$junk_path && addsub_enabled()) {
    $log_as = ['s' => 'no'];
    try {
        $as_cached = false;
        if ($addsub_pre !== null && $addsub_pre['short'] === $short_uuid) {
            $addsub_src  = $addsub_pre['src'];
            $addsub_body = $addsub_pre['body'];
            $addsub_info = $addsub_pre['info'];
            $as_ms = (int) ($addsub_pre['ms'] ?? 0);
            $as_cached = !empty($addsub_pre['cached']);
        } else {
            $as_cached = addsub_map_get($short_uuid) === '' && addsub_cache_get($short_uuid)['hit'];
            $addsub_src  = addsub_resolve($short_uuid);
            $addsub_body = null; $addsub_info = null; $as_ms = 0;
            if ($addsub_src) {
                $as_t0 = microtime(true);
                [$addsub_body, $addsub_info] = addsub_fetch_body($addsub_src['url']);
                $as_ms = (int) round((microtime(true) - $as_t0) * 1000);
            }
        }
        if ($addsub_src) {
            $as_seg = path_segments((string) parse_url($addsub_src['url'], PHP_URL_PATH));
            $log_as = [
                's'  => 'err',
                'm'  => (string) ($addsub_src['mode'] ?? ''),
                'h'  => (string) parse_url($addsub_src['url'], PHP_URL_HOST),
                'su' => (string) ($as_seg ? end($as_seg) : ''),
                'ms' => $as_ms,
                'c'  => $as_cached ? 1 : 0,
            ];
        }
        $as_in = false;
        if ($addsub_src && $addsub_body !== null && $addsub_body !== '') {
            if (addsub_traffic_exhausted($addsub_info)) {
                $log_as['s'] = 'stub';
                if (addsub_traffic_from_b()) $as_in = addsub_merge($response, $addsub_body, $format, '', false) !== $response;
                if (addsub_swap_enabled()) $response = addsub_swap_apply($response, $addsub_body, $short_uuid)[0];
                if (addsub_stub_on_traffic()) $response = addsub_inject_stub($response, $format, addsub_stub_label());
            } else {
                $as_pre = $response;
                $hv_b = (string) ($log_as['su'] ?? '');
                // Уровень логов пользователя B сюда не идёт: это параметр всего конфига, а конфиг — пользователя A.
                if ($hv_b !== '' && $hv_b !== $short_uuid && !$is_page && function_exists('hostov_req_hwid') && ($hv_rows = hostov_split(hostov_pick(hostov_rows_for($hv_b), $current_hwid))[0])) {
                    [$addsub_body, $hv_hits] = hostov_apply($addsub_body, detect_body_format($addsub_body, $format), $hv_rows, $ua);
                    $hv_notes[] = [$hv_rows, $hv_hits];
                    foreach ($hv_hits as $hv) $log_hv[] = hostov_log_row($hv);
                }
                $response = addsub_merge($response, $addsub_body, $format, $short_uuid);
                $as_in = $response !== $as_pre;
                $log_as['s'] = 'on';
                $log_as['n'] = reqlog_addsub_count($addsub_body, $format);
                $log_as['b'] = strlen($addsub_body);
            }
        } elseif (addsub_swap_enabled()) {
            $response = addsub_swap_apply($response, null, $short_uuid)[0];
        }
        if ($addsub_src && !$is_page && addsub_traffic_from_b() && ($as_in || !empty($GLOBALS['addsub_swap_stat']))) {
            $grabbed_headers = addsub_userinfo_from_b($grabbed_headers, $addsub_info);
        }
        if (!empty($GLOBALS['addsub_swap_stat']) && addsub_swap_enabled()) {
            $log_as['r']  = (int) $GLOBALS['addsub_swap_stat']['r'];
            $log_as['rm'] = (int) $GLOBALS['addsub_swap_stat']['rm'];
        }
    } catch (Throwable $e) { $log_as['s'] = 'err'; error_log('submw addsub: ' . $e->getMessage()); }
}

if ($hv_sub && is_string($response)) {
    [$response, $hv_hits] = hostov_apply_log($response, $format, $hv_sub);
    $hv_notes[] = [$hv_sub, $hv_hits];
    foreach ($hv_hits as $hv) $log_hv[] = hostov_log_row($hv);
}

if ($is_page && $decision === 'normal' && !$junk_path && (int) $http_code === 200 && is_string($response)) {
    $response = pagekeys_apply($response);
    if ($chat_page) $response = chat_subpage_apply($response);
}

$unsafe = ['host', 'connection', 'transfer-encoding', 'content-length', 'content-encoding'];
$body_modified = ($response !== $response_premod);
http_response_code($http_code ?: 200);
// Защищённый канал: панель сама отдала подписку по этому токену — он жив.
if (chan_active() && $decision === 'normal' && !$is_page && !$junk_path && (int) $http_code >= 200 && (int) $http_code < 300) {
    $GLOBALS['chan_panel_ok'] = true;
}
foreach ($grabbed_headers as $name => $value) {
    if (in_array($name, $unsafe, true)) continue;
    if ($body_modified && ($name === 'etag' || $name === 'last-modified')) continue;
    header($name . ': ' . $value);
}
$is_grace = ($short_uuid !== '' && grace_is_active($short_uuid));
// Когда грейс ведёт бот, заголовки остаются такими, как их отдала панель.
if ($is_grace && !grace_watch_active() && !grace_external_active() && ($ga = grace_announce()) !== '') {
    header('announce: ' . rules_encode_value('announce', $ga));
}
echo $response;
if (!$skip_log) {
    $log_decision = $is_grace ? 'grace' : $decision;
    $log_meta = [
        'bytes' => strlen($response),
        'as'    => $log_as,
        'wg'    => $log_wg,
        'grace' => $is_grace ? 1 : 0,
        'dv'    => reqlog_device($ua_hwid_vals),
        'chan'  => chan_active() ? 1 : null,
        'hv'    => $log_hv && function_exists('hostov_log_meta') ? hostov_log_meta($log_hv) : null,
    ];
    if ((int) $http_code >= 400) {
        // Ответ панели ушёл клиенту как есть, но выдачей это не было — «error», а не «normal».
        // Браузер на странице подписки пишется только вместе с остальными страницами.
        if (!($is_page && !reqlog_pages_enabled() && is_browser_ua($ua)) && function_exists('reqlog_known_token') && reqlog_known_token($short_uuid, $short_ov)) {
            log_request($ip, $short_uuid, $path, $ua, 'error', $expire_ts, $current_hwid, [
                'bytes' => strlen($response),
                'er'    => ['c' => (int) $http_code, 'r' => 'http'],
                'dv'    => $log_meta['dv'],
                'chan'  => $log_meta['chan'],
            ]);
        }
    } elseif (!$is_page && reqlog_is_real($grabbed_headers, $log_decision, $short_ov)) {
        $GLOBALS['submw_real_sub'] = true;
        // Панель ответила 200, но подписку не выдала: в логе это отказ, а не выдача.
        if ($panel_hwid_block && $decision === 'normal') $log_decision = isset($grabbed_headers['x-hwid-not-supported']) ? 'hwid_none' : 'hwid_limit';
        log_request($ip, $short_uuid, $path, $ua, $log_decision, $expire_ts, $current_hwid, $log_meta);
    } elseif ($is_page && $short_uuid !== '' && !$junk_path && reqlog_pages_enabled()) {
        log_request($ip, $short_uuid, $path, $ua, $log_decision, $expire_ts, $current_hwid, $log_meta);
    }
}

if ($short_uuid !== '' && !$junk_path) $GLOBALS['submw_grace_touch'] = [$short_uuid, $expire_ts];

if ($hv_notes) {
    $hv_cl  = reqlog_client($ua, reqlog_device($ua_hwid_vals));
    $hv_app = trim(implode(' · ', array_filter([(string) ($hv_cl['app'] ?? ''), (string) ($hv_cl['os'] ?? '')])));
    register_shutdown_function(static function () use ($hv_notes, $hv_app) {
        if (function_exists('fastcgi_finish_request')) @fastcgi_finish_request();
        foreach ($hv_notes as [$rows, $hits]) hostov_note($rows, $hits, $hv_app);
    });
}
