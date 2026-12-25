<?php

ini_set('display_errors', 0);
error_reporting(E_ALL);

require __DIR__ . '/../lib.php';
if (is_file(dirname(__DIR__) . '/lib/connmap.php')) require_once dirname(__DIR__) . '/lib/connmap.php';
if (is_file(dirname(__DIR__) . '/lib/userapps.php')) require_once dirname(__DIR__) . '/lib/userapps.php';

header('X-Robots-Tag: noindex, nofollow');
if (function_exists('apistat_src')) apistat_src('admin:' . preg_replace('~[^a-z0-9_]~i', '', (string) ($_GET['tab'] ?? 'users')));

if (is_installed() && app_only_closed()) {
    header('X-Robots-Tag: noindex, nofollow');
    landing_render();
    exit();
}

function h($s) { return htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8'); }

const KPI_TREND_ICO = ['up' => '<path d="M12 19V5"/><path d="m5 12 7-7 7 7"/>', 'down' => '<path d="M12 5v14"/><path d="m19 12-7 7-7-7"/>', 'eq' => '<path d="M5 12h14"/><path d="m12 5 7 7-7 7"/>'];

function kpi_trend($cur, $prev, $tip, $up_good) {
    if ($prev === null) return '';
    $cur = (int) $cur; $prev = (int) $prev;
    $pct = $prev > 0 ? (int) round(abs($cur - $prev) * 100 / $prev) : -1;
    $dir = $pct === 0 || $cur === $prev ? 'eq' : ($cur > $prev ? 'up' : 'down');
    $cls = $dir === 'eq' ? 'eq' : $dir . (($dir === 'up') === (bool) $up_good ? ' good' : ' bad');
    return ' <span class="kpi-tr ' . $cls . ($pct < 0 ? ' ico' : '') . '" data-tip="' . h($tip . ': ' . number_format($prev, 0, '', ' ')) . '"><svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">' . KPI_TREND_ICO[$dir] . '</svg>' . ($pct < 0 ? '' : $pct . '%') . '</span>';
}

if (!is_installed()) {
    require __DIR__ . '/inc/install.php';
    exit();
}

$C = cfg();

// Гейт — до сессии и защитных заголовков: без секретной куки /admin/ неотличим от корня сайта
// (приманка корня не ставит cookie и не шлёт X-Frame-Options). Приложение входит по своему каналу.
if (!app_tunnel() && !admin_gate_pass()) {
    landing_render();
    exit();
}
header('X-Frame-Options: DENY');
header('Referrer-Policy: same-origin');

admin_session_boot();
session_start();

function csrf_token() {
    if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(16));
    return $_SESSION['csrf'];
}
function csrf_ok() { return isset($_POST['csrf'], $_SESSION['csrf']) && is_string($_POST['csrf']) && hash_equals((string) $_SESSION['csrf'], $_POST['csrf']); }
function csrf_ok_get() { return isset($_GET['csrf'], $_SESSION['csrf']) && is_string($_GET['csrf']) && hash_equals((string) $_SESSION['csrf'], $_GET['csrf']); }
// Самый лёгкий файл из docs/: по нему браузер админки проверяет, открыта ли папка снаружи.
function docs_note_file() {
    if (submw_in_docker() || setting('docs_note', '') === 'ok') return null;
    $dir = dirname(__DIR__) . '/docs';
    if (!is_dir($dir)) return null;
    $best = null;
    foreach (@scandir($dir) ?: [] as $n) {
        if (!preg_match('~^[A-Za-z0-9][A-Za-z0-9._-]*$~', $n) || !is_file($dir . '/' . $n)) continue;
        $size = (int) @filesize($dir . '/' . $n);
        if ($size > 0 && ($best === null || $size < $best[1])) $best = [$n, $size];
    }
    return $best;
}
function is_auth() {
    if (empty($_SESSION['auth'])) return false;
    // Восстановление бэкапа с другим входом поднимает эпоху — сессии, открытые раньше, закрываются.
    if ((int) ($_SESSION['ae'] ?? 0) < (int) setting('admin_sess_epoch', '0')) { unset($_SESSION['auth']); return false; }
    $did = (string) ($_SESSION['app_did'] ?? '');
    if ($did === '') return true;
    $alive = app_dev_alive($did);
    if ($alive === false) unset($_SESSION['auth'], $_SESSION['app_did']);
    return $alive === true;
}
function flash($m) { $_SESSION['flash'] = $m; }
function take_flash() { $m = $_SESSION['flash'] ?? null; unset($_SESSION['flash']); return $m; }
function nav_hidden_get() {
    $v = json_decode((string) setting('nav_hidden', ''), true);
    $out = ['g' => [], 't' => []];
    foreach (['g', 't'] as $f) {
        foreach ((is_array($v) && is_array($v[$f] ?? null)) ? $v[$f] : [] as $k) {
            if (is_string($k) && preg_match('/^[a-z_]{1,32}$/', $k)) $out[$f][$k] = true;
        }
    }
    return $out;
}
function form_saved($tab) { if (!empty($_POST['xhr'])) { header('Content-Type: application/json; charset=utf-8'); echo json_encode(['ok' => true, 'msg' => take_flash()], JSON_UNESCAPED_UNICODE); exit(); } header('Location: index.php?tab=' . $tab); exit(); }

function adm_tok($name) {
    static $css = null;
    if ($css === null) $css = (string) @file_get_contents(__DIR__ . '/assets/admin.css');
    return preg_match('/--' . preg_quote($name, '/') . ':(#[0-9a-fA-F]{3,8})\b/', $css, $m) ? $m[1] : '';
}

if (isset($_GET['manifest'])) {
    $mf_bg = adm_tok('bg');
    $mf_name = 'Прослойка';
    $mf_icons = [];
    if (is_auth()) {
        try {
            $mf_b = service_brand();
            $mf_name = (string) $mf_b['name'];
            $mf_lf = (string) $mf_b['logo_file'];
            if ($mf_lf !== '' && strpos($mf_lf, '..') === false && is_file(__DIR__ . '/' . $mf_lf)) {
                $mf_gi = @getimagesize(__DIR__ . '/' . $mf_lf);
                if ($mf_gi && $mf_gi[0] >= 144 && $mf_gi[0] === $mf_gi[1]) {
                    $mf_icons[] = ['src' => $mf_lf, 'sizes' => $mf_gi[0] . 'x' . $mf_gi[1], 'type' => (string) $mf_gi['mime'], 'purpose' => 'any'];
                }
            }
        } catch (Throwable $e) {}
    }
    if (!$mf_icons) {
        $mf_icons[] = ['src' => 'assets/icon-192.png', 'sizes' => '192x192', 'type' => 'image/png', 'purpose' => 'any'];
        $mf_icons[] = ['src' => 'assets/icon-512.png', 'sizes' => '512x512', 'type' => 'image/png', 'purpose' => 'any'];
        $mf_icons[] = ['src' => 'assets/icon.svg', 'sizes' => 'any', 'type' => 'image/svg+xml', 'purpose' => 'any'];
    }
    $mf_icons[] = ['src' => 'assets/icon-mask-512.png', 'sizes' => '512x512', 'type' => 'image/png', 'purpose' => 'maskable'];
    $mf = [
        'id'         => './index.php',
        'name'       => $mf_name . ' · админка',
        'short_name' => mb_strlen($mf_name) > 12 ? mb_substr($mf_name, 0, 12) : $mf_name,
        'lang'       => 'ru',
        'start_url'  => './index.php',
        'scope'      => './',
        'display'    => 'standalone',
        'icons'      => $mf_icons,
    ];
    if ($mf_bg !== '') { $mf['background_color'] = $mf_bg; $mf['theme_color'] = $mf_bg; }
    header('Content-Type: application/manifest+json; charset=utf-8');
    header('Cache-Control: private, no-cache');
    echo json_encode($mf, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE);
    exit();
}

if (isset($_GET['inst_pending_ack']) && is_auth() && csrf_ok_get()) {
    set_setting('install_pending', '');
    header('Location: index.php?tab=' . preg_replace('~[^a-z_]~', '', (string) ($_GET['tab'] ?? 'users'))); exit();
}

if (isset($_GET['logout'])) {
    if (!is_auth() || csrf_ok_get()) { $_SESSION = []; session_destroy(); }
    header('Location: index.php'); exit();
}

if (!is_auth()) {
    $err = '';
    $just_installed = isset($_GET['installed']);
    if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && !csrf_ok()) {
        $err = 'Страница входа устарела. Попробуйте ещё раз.';
    } elseif (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
        $lip = login_remote_ip();
        if (login_is_locked($lip)) {
            $err = 'Слишком много попыток входа. Подождите 15 минут и попробуйте снова.';
            usleep(500000);
        } else {
            $u = $_POST['user'] ?? '';
            $p = $_POST['pass'] ?? '';
            if (hash_equals((string) $C['admin_user'], (string) $u) && password_verify($p, $C['admin_pass_hash'])) {
                login_clear($lip);
                session_regenerate_id(true);
                unset($_SESSION['csrf']);
                $_SESSION['auth'] = true;
                $_SESSION['ae'] = (int) setting('admin_sess_epoch', '0');
                header('Location: index.php'); exit();
            }
            login_record_fail($lip);
            $err = 'Неверный логин или пароль';
            usleep(500000);
        }
    }
    ?>
    <!DOCTYPE html><html lang="ru"><head><meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="color-scheme" content="light dark">
    <meta name="robots" content="noindex, nofollow">
    <title>Админка · вход</title>
    <script>(function(){try{var t=localStorage.getItem('submw_theme');if(!t||t==='system')t=matchMedia('(prefers-color-scheme: dark)').matches?'dark':'light';document.documentElement.setAttribute('data-theme',t);}catch(e){document.documentElement.setAttribute('data-theme','dark');}})();</script>
    <script>window.rwTC=function(){var c=getComputedStyle(document.documentElement).getPropertyValue('--bg').trim();if(!c)return;var m=document.querySelector('meta[name="theme-color"]');if(!m){m=document.createElement('meta');m.name='theme-color';document.head.appendChild(m);}m.content=c;};document.addEventListener('DOMContentLoaded',rwTC);</script>
    <link rel="manifest" href="index.php?manifest=1" crossorigin="use-credentials">
    <link rel="icon" href="assets/icon.svg" type="image/svg+xml">
    <link rel="stylesheet" href="assets/fonts.css?v=<?= substr(@md5_file(__DIR__ . '/assets/fonts.css') ?: '0', 0, 10) ?>">
    <link rel="stylesheet" href="assets/admin.css?v=<?= substr(@md5_file(__DIR__ . '/assets/admin.css') ?: '0', 0, 10) ?>">
    <style>
        html[data-theme=light]{color-scheme:light}
        html[data-theme=dark],html[data-theme=black]{color-scheme:dark}
        .lg{min-height:100vh;min-height:100dvh;display:flex;align-items:center;justify-content:center;padding:max(24px,env(safe-area-inset-top)) max(16px,env(safe-area-inset-right)) max(24px,env(safe-area-inset-bottom)) max(16px,env(safe-area-inset-left));background:radial-gradient(120% 80% at 50% 0%,var(--accent-light),transparent 60%),var(--bg)}
        .lg-card{width:min(360px,100%);background:var(--card);border:1px solid var(--line);border-radius:18px;box-shadow:var(--shadow);padding:1.35rem 1.35rem 1.35rem}
        .lg-card h1{font-size:1.25rem;margin:0 0 1rem;text-align:center;color:var(--text-strong);font-weight:700;letter-spacing:-.01em}
        .lg-fields{display:flex;flex-direction:column;gap:.6rem}
        .lg-f{position:relative;display:block}
        .lg-f label{position:absolute;left:0;top:0;width:1px;height:1px;margin:0;padding:0;overflow:hidden;clip:rect(0 0 0 0);white-space:nowrap;border:0}
        .lg-f input{display:block;width:100%;margin:0;min-height:46px;font-size:16px;padding-left:42px;border-radius:11px}
        .lg-f input::placeholder{color:var(--muted);opacity:.9}
        .lg-f>svg{position:absolute;left:14px;top:50%;width:18px;height:18px;transform:translateY(-50%);color:var(--muted);pointer-events:none}
        .lg-f input:focus~svg{color:var(--accent-text)}
        .lg-pw input{padding-right:48px}
        .lg-eye{position:absolute;top:0;right:0;width:46px;height:46px;padding:0;display:flex;align-items:center;justify-content:center;background:none;border:0;border-radius:11px;color:var(--muted);min-height:0}
        .lg-eye:hover,.lg-eye:active{background:none;color:var(--text-strong);filter:none;transform:none}
        .lg-eye[aria-pressed=true]{color:var(--accent-text)}
        .lg-go{width:100%;min-height:46px;margin-top:.9rem;font-size:.95rem;font-weight:700;border-radius:11px;display:flex;align-items:center;justify-content:center;gap:.5rem}
        .lg-go svg{width:17px;height:17px;transition:transform .16s}
        .lg-go:hover svg{transform:translateX(2px)}
        .lg-go:disabled{opacity:.6;cursor:default}
        .lg-err{display:flex;align-items:center;gap:.5rem;margin-top:.75rem;padding:.55rem .75rem;border-radius:10px;background:var(--c-bad-bg);color:var(--c-bad-fg);font-size:.86rem;font-weight:500}
        .lg-err:empty{display:none}
        .lg-err svg{flex:none;width:16px;height:16px}
        .lg-ok{display:flex;align-items:center;gap:.5rem;background:var(--c-ok-bg);color:var(--c-ok-fg);border-radius:10px;padding:.55rem .75rem;font-size:.86rem;font-weight:500;margin:0 0 .75rem}
        .lg-ok svg{flex:none;width:16px;height:16px}
    </style></head><body class="lg">
    <form class="lg-card" method="post">
        <h1>Вход</h1>
        <?php if ($just_installed): ?><div class="lg-ok"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 6 9 17l-5-5"/></svg>Установка завершена. Войдите.</div><?php endif; ?>
        <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>">
        <div class="lg-fields">
        <div class="lg-f"><label for="username">Логин</label><input id="username" name="user" type="text" autocomplete="username" autocapitalize="none" autocorrect="off" spellcheck="false" enterkeyhint="next" placeholder="Логин" value="<?= h(is_string($_POST['user'] ?? null) ? $_POST['user'] : '') ?>" required autofocus><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="8" r="4"/><path d="M4 21v-1a6 6 0 0 1 6-6h4a6 6 0 0 1 6 6v1"/></svg></div>
        <div class="lg-f lg-pw"><label for="password">Пароль</label><input id="password" name="pass" type="password" autocomplete="current-password" enterkeyhint="go" placeholder="Пароль" required><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="4" y="11" width="16" height="10" rx="2"/><path d="M8 11V7a4 4 0 0 1 8 0v4"/></svg><button type="button" class="lg-eye" aria-label="Показать пароль" aria-pressed="false"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/></svg></button></div>
        </div>
        <button type="submit" class="lg-go">Войти<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6"/></svg></button>
        <div class="lg-err" role="alert"><?php if ($err !== ''): ?><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"/><path d="M12 8v4M12 16h.01"/></svg><?= h($err) ?><?php endif; ?></div>
    </form>
    <script>
    (function(){
        var f = document.querySelector('form.lg-card'), b = f.querySelector('.lg-go'), pw = document.getElementById('password'), eye = f.querySelector('.lg-eye');
        f.addEventListener('submit', function () { pw.type = 'password'; b.disabled = true; });
        addEventListener('pageshow', function (e) { if (e.persisted) b.disabled = false; });
        if (document.getElementById('username').value) pw.focus();
        eye.addEventListener('click', function () { var on = pw.type === 'password'; pw.type = on ? 'text' : 'password'; eye.setAttribute('aria-pressed', on ? 'true' : 'false'); eye.setAttribute('aria-label', on ? 'Скрыть пароль' : 'Показать пароль'); pw.focus(); });
    })();
    </script>
    </body></html>
    <?php
    exit();
}

if (isset($_GET['sess_plog_csv']) && is_auth() && function_exists('sess_plog_rows')) {
    session_write_close();
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="sessions_polls_' . date('Ymd_His') . '.csv"');
    header('Cache-Control: private, no-store');
    $pl_out = fopen('php://output', 'w');
    fwrite($pl_out, "\xEF\xBB\xBF");
    fputcsv($pl_out, ['ts', 'time_utc', 'engine', 'nodes', 'nodes_ok', 'poll_ms', 'panel_requests', 'connections', 'error', 'not_answered', 'retried'], ';', '"', '\\');
    $pl_eng = ['go' => 'go', 'php' => 'php', 'fb' => 'php_instead_of_go'];
    for ($pl_off = 0; ; $pl_off += 2000) {
        $pl_rows = sess_plog_rows('all', $pl_off, 2000);
        foreach ($pl_rows as $r) fputcsv($pl_out, [$r['ts'], gmdate('Y-m-d H:i:s', $r['ts']), $pl_eng[$r['eng']] ?? $r['eng'], $r['nodes'], $r['ok'], $r['ms'], $r['reqs'], $r['conns'], $r['err'], implode(', ', $r['fail']), implode(', ', $r['retry'])], ';', '"', '\\');
        if (count($pl_rows) < 2000) break;
    }
    exit();
}

if (isset($_GET['app_apk_dl']) && is_auth()) {
    session_write_close();
    $apk_path = app_apk_path();
    if ($apk_path === '') { http_response_code(404); echo 'APK ещё не скачан'; exit(); }
    header('Content-Type: application/vnd.android.package-archive');
    header('Content-Disposition: attachment; filename="' . basename($apk_path) . '"');
    header('Content-Length: ' . filesize($apk_path));
    header('Cache-Control: private, no-store');
    readfile($apk_path);
    exit();
}

if (isset($_GET['bk_dl']) && is_auth()) {
    session_write_close();
    $bk_q = is_string($_GET['bk_dl']) ? $_GET['bk_dl'] : '';
    $bk_path = function_exists('backup_path') ? backup_path($bk_q) : '';
    header('Cache-Control: private, no-store');
    if ($bk_path === '' || !backup_dl_ok($bk_q, csrf_token(), $_GET['k'] ?? '')) { http_response_code(404); header('Content-Type: text/plain; charset=utf-8'); echo 'Файл не найден'; exit(); }
    $bk_i = backup_info(basename($bk_path), $bk_path);
    // Ответ туннеля приложения собирается в памяти целиком.
    if (app_tunnel() && $bk_i['size'] > 33554432) { http_response_code(413); header('Content-Type: text/plain; charset=utf-8'); echo 'Файл слишком большой для приложения — скачайте его из браузера'; exit(); }
    $bk_fn = $bk_i['kind'] === 'dl' ? ('submw-backup-' . gmdate('Ymd-Hi', $bk_i['ts']) . '.json.gz' . ($bk_i['enc'] ? '.enc' : '')) : basename($bk_path);
    if ($bk_i['kind'] === 'dl') register_shutdown_function(static function () use ($bk_path) { @unlink($bk_path); });
    header('Content-Type: application/octet-stream');
    header('Content-Disposition: attachment; filename="' . $bk_fn . '"');
    header('Content-Length: ' . $bk_i['size']);
    header('X-Content-Type-Options: nosniff');
    readfile($bk_path);
    exit();
}

if (isset($_GET['ajax']) && is_auth()) {
    session_write_close();
    header('Content-Type: application/json; charset=utf-8');
    $a = $_GET['ajax'];
    if (function_exists('apistat_src')) apistat_src('ajax:' . preg_replace('~[^a-z0-9_]~i', '', (string) $a));

    if ($a === 'hwids') {
        $uuid = $_GET['uuid'] ?? '';
        $err = '';
        $devices = $uuid !== '' ? remnawave_user_hwids($uuid, $err) : [];
        // для выбора «кому» в подмене параметров: ключ устройства, его клиент и что ядру клиента не отправить
        if (function_exists('hostov_dev_info')) foreach ($devices as $i => $d) if (is_array($d)) $devices[$i]['hv'] = hostov_dev_info($d);
        echo json_encode(['ok' => $err === '', 'error' => $err, 'devices' => $devices], JSON_UNESCAPED_UNICODE);
        exit();
    }

    if (strpos($a, 'pr_') === 0 && function_exists('pr_state')) {
        $isPost = ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST';
        if ($isPost && !csrf_ok()) { http_response_code(400); echo json_encode(['ok' => false, 'error' => 'CSRF']); exit(); }
        @set_time_limit(90);
        $e = '';
        $out = ['ok' => false, 'error' => 'Неизвестное действие'];
        $cfgIn = $isPost ? json_decode((string) ($_POST['cfg'] ?? ''), true) : null;
        $unknown = [];
        $cfg = is_array($cfgIn) ? pr_normalize($cfgIn, $unknown) : null;
        $ctxOf = static function () {
            $s = panel_ref('subset', 3600);
            return pr_ctx(is_array($s) ? $s + ['custom_remarks' => false, 'serve_json' => false] : ['custom_remarks' => false, 'serve_json' => false, 'hwid' => null]);
        };
        if ($a === 'pr_load') {
            $st = pr_state($e);
            $cl = pr_clients(168);
            $out = ['ok' => $st !== null, 'error' => $e, 'state' => $st !== null ? pr_state_public($st) : null, 'ver' => panel_version(), 'scopes' => pr_scopes(),
                    'tags' => pr_tags($e2), 'templates' => pr_templates($e3), 'clients' => $cl, 'presence' => pr_header_presence(168), 'paths' => pr_paths_stat(30),
                    'snaps' => pr_snap_list(), 'pushed' => (int) setting('pr_pushed_ts', '0')];
            if ($st !== null) { $v = pr_validate(pr_normalize($st['rules'] ?? [], $unknown), pr_ctx($st)); $out['check'] = $v + ['unknown' => $unknown]; }
        } elseif ($a === 'pr_check' && $cfg !== null) {
            $out = ['ok' => true] + pr_validate($cfg, $ctxOf()) + ['unknown' => $unknown];
        } elseif ($a === 'pr_test' && $cfg !== null) {
            $hdr = json_decode((string) ($_POST['headers'] ?? ''), true);
            $r = pr_test($cfg, is_array($hdr) ? $hdr : [], $e);
            $out = $r === null ? ['ok' => false, 'error' => $e] : ['ok' => true] + $r;
        } elseif ($a === 'pr_map' && $cfg !== null) {
            $mode = !empty($_POST['force']) ? 'force' : (!empty($_POST['cached']) ? 'cached' : '');
            $r = pr_map($cfg, (int) ($_POST['hours'] ?? 168), $e, $mode);
            $out = $r === null ? ['ok' => false, 'error' => $e, 'nocache' => $mode === 'cached' && $e === ''] : ['ok' => true] + $r;
        } elseif ($a === 'pr_push' && $cfg !== null) {
            $out = pr_push($cfg, (string) ($_POST['base_hash'] ?? ''));
        } elseif ($a === 'pr_clients') {
            $out = ['ok' => true] + pr_clients((int) ($_GET['hours'] ?? 168)) + ['presence' => pr_header_presence((int) ($_GET['hours'] ?? 168))];
        } elseif ($a === 'pr_snaps') {
            $out = ['ok' => true, 'snaps' => pr_snap_list()];
        } elseif ($a === 'pr_snap') {
            $sn = pr_snap_get((int) ($_GET['id'] ?? 0));
            $out = $sn === null ? ['ok' => false, 'error' => 'Снимок не найден'] : ['ok' => true, 'snap' => $sn];
        } elseif ($a === 'pr_snap_add' && $isPost) {
            $st = pr_state($e);
            if ($st === null) $out = ['ok' => false, 'error' => $e];
            else { $id = pr_snap_add($st['rules'], 'manual', trim((string) ($_POST['note'] ?? '')), (string) $st['upd']); $out = ['ok' => $id > 0, 'error' => $id > 0 ? '' : 'Не удалось сохранить снимок', 'id' => $id, 'snaps' => pr_snap_list()]; }
        } elseif ($a === 'pr_snap_restore' && $isPost) {
            $sn = pr_snap_get((int) ($_POST['id'] ?? 0));
            $out = $sn === null ? ['ok' => false, 'error' => 'Снимок не найден'] : pr_push(pr_normalize($sn['rules'], $unknown), (string) ($_POST['base_hash'] ?? ''), 'restore');
            if (!empty($out['ok'])) $out['snaps'] = pr_snap_list();
        } elseif ($a === 'pr_snap_del' && $isPost) {
            $out = ['ok' => pr_snap_delete((int) ($_POST['id'] ?? 0)), 'snaps' => pr_snap_list()];
        } elseif ($a === 'pr_user') {
            $u = pr_user_find((string) ($_GET['q'] ?? ''), $e);
            $out = $u === null ? ['ok' => false, 'error' => $e] : ['ok' => true, 'user' => $u];
        } elseif ($a === 'pr_devices') {
            $d = pr_user_devices(rw_ref('uuid', (string) ($_GET['uuid'] ?? '')), $e);
            $out = ['ok' => $e === '', 'error' => $e, 'devices' => $d];
        }
        echo json_encode($out, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
        exit();
    }

    if (($a === 'cmap' || $a === 'cmap_user') && function_exists('cmap_view')) {
        $per = cmap_period((string) ($_GET['p'] ?? '1'), (int) ($_GET['f'] ?? 0), (int) ($_GET['t'] ?? 0));
        if ($per === null) { echo json_encode(['ok' => false, 'error' => 'Неверный период']); exit(); }
        if ($a === 'cmap') {
            $stale = false;
            $d = cmap_view($per, $stale);
            $out = $d === null ? ['ok' => false, 'error' => 'Сводка не построилась — нет связи с БД'] : ['ok' => true, 'stale' => $stale, 'ttl' => CMAP_TTL] + $d;
        } else {
            $d = cmap_user((int) ($_GET['id'] ?? 0), $per);
            $out = $d === null ? ['ok' => false, 'error' => 'Нет связи с БД'] : ['ok' => true] + $d;
        }
        cmap_send(json_encode($out, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE));
        exit();
    }

    if ($a === 'uapps' && function_exists('uapps_view') && function_exists('cmap_send')) {
        $e = '';
        $d = uapps_view($e);
        cmap_send(json_encode($d === null ? ['ok' => false, 'error' => $e !== '' ? $e : 'список устройств не получен'] : ['ok' => true, 'error' => $e] + $d, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE));
        exit();
    }

    if ($a === 'sess_user' && function_exists('sess_user_data')) {
        echo json_encode(['ok' => true] + sess_user_data((int) ($_GET['id'] ?? 0), (string) ($_GET['su'] ?? ''), sess_sq_param($_GET['sq'] ?? null)), JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
        exit();
    }

    if ($a === 'go_check' && ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && function_exists('go_hello')) {
        if (!csrf_ok()) { http_response_code(400); echo json_encode(['ok' => false, 'error' => 'CSRF']); exit(); }
        $ge = '';
        $gh = go_hello($ge);
        // Список пользователей отключён после неудачной сверки — по кнопке сверяем снова, не дожидаясь суток.
        // При открытии страницы (auto) — только проверка Go: сверка тяжёлая, она — по кнопке.
        if ($gh !== null && empty($_POST['auto']) && function_exists('go_users_blocked') && go_users_blocked()) { @set_time_limit(200); go_users_compare($gd); }
        echo json_encode(['ok' => true, 'alive' => $gh !== null, 'err' => $ge, 'go' => go_view(), 'users' => function_exists('go_users_view') ? go_users_view() : null], JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
        exit();
    }

    if ($a === 'go_rotate' && ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && function_exists('go_secret_rotate')) {
        if (!csrf_ok()) { http_response_code(400); echo json_encode(['ok' => false, 'error' => 'CSRF']); exit(); }
        echo json_encode(['ok' => true, 'secret' => go_secret_rotate()], JSON_UNESCAPED_UNICODE);
        exit();
    }

    if ($a === 'docs_note' && ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
        if (!csrf_ok()) { http_response_code(400); echo json_encode(['ok' => false, 'error' => 'CSRF']); exit(); }
        $dn_st = (string) ($_POST['st'] ?? '');
        // «ok» окончательно: дальше не проверяем.
        if ($dn_st === 'ok' || ($dn_st === 'open' && setting('docs_note', '') !== 'ok')) set_setting('docs_note', $dn_st);
        echo json_encode(['ok' => true]);
        exit();
    }

    if ($a === 'sess_plog' && function_exists('sess_plog_rows')) {
        $pf = (string) ($_GET['f'] ?? 'all');
        $pp = max(1, (int) ($_GET['p'] ?? 1));
        $per = 20;
        $cnt = sess_plog_counts();
        $tot = (int) ($cnt[$pf] ?? $cnt['all']);
        echo json_encode(['ok' => true, 'rows' => sess_plog_rows($pf, ($pp - 1) * $per, $per), 'counts' => $cnt, 'total' => $tot, 'per' => $per, 'p' => $pp,
            'sum' => sess_plog_summary((int) ($_GET['h'] ?? 24) === 72 ? 72 : 24)], JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
        exit();
    }

    if ($a === 'sess_live' && function_exists('sess_live')) {
        @set_time_limit(40);
        $se = '';
        $live = sess_live((string) ($_GET['rv'] ?? ''), $se, sess_sq_param($_GET['sq'] ?? null));
        echo json_encode($live === null ? ['ok' => false, 'error' => $se] : ['ok' => true, 'nodes' => $live, 'ts' => time()], JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
        exit();
    }

    if ($a === 'usage' && function_exists('usage_fetch')) {
        @set_time_limit(40);
        $ue = '';
        $us = usage_fetch((string) ($_GET['rv'] ?? ''), (int) ($_GET['d'] ?? 30), $ue, function_exists('sess_sq_param') ? sess_sq_param($_GET['sq'] ?? null) : null);
        echo json_encode($us === null ? ['ok' => false, 'error' => $ue] : ['ok' => true] + $us, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
        exit();
    }

    if ($a === 'utoday' && function_exists('usage_today')) {
        $ue = '';
        $ut = usage_today($ue);
        echo json_encode($ut === null ? ['ok' => false, 'error' => $ue] : ['ok' => true, 'day' => $ut['day'], 'm' => (object) $ut['m']], JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
        exit();
    }

    if ($a === 'sess_drop' && ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && function_exists('sess_drop')) {
        if (!csrf_ok()) { http_response_code(400); echo json_encode(['ok' => false, 'error' => 'CSRF']); exit(); }
        $se = '';
        $ip = trim((string) ($_POST['ip'] ?? ''));
        // Невалидный IP не должен молча превращаться в «сбросить все соединения пользователя».
        if ($ip !== '' && !sess_ip_ok($ip)) { echo json_encode(['ok' => false, 'error' => 'Некорректный IP-адрес'], JSON_UNESCAPED_UNICODE); exit(); }
        $ok = sess_drop((string) ($_POST['rv'] ?? ''), $ip !== '' ? [$ip] : [], $se);
        echo json_encode(['ok' => $ok, 'error' => $se], JSON_UNESCAPED_UNICODE);
        exit();
    }

    if ($a === 'del_hwid' && ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
        if (!csrf_ok()) { http_response_code(400); echo json_encode(['ok' => false, 'error' => 'CSRF']); exit(); }
        $uuid = $_POST['uuid'] ?? '';
        $hwid = $_POST['hwid'] ?? '';
        [$ok, $code, $data, $e] = remnawave_delete_hwid($uuid, $hwid);
        echo json_encode(['ok' => $ok, 'error' => $e]);
        exit();
    }

    if ($a === 'block_hwid' && ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
        if (!csrf_ok()) { http_response_code(400); echo json_encode(['ok' => false, 'error' => 'CSRF']); exit(); }
        $hwid  = trim($_POST['hwid'] ?? '');
        $uname = trim($_POST['username'] ?? '');
        if ($hwid === '') { echo json_encode(['ok' => false, 'error' => 'empty hwid']); exit(); }
        if (($_POST['block'] ?? '1') === '1') {
            if (!upsert_override('hwid', $hwid, 'blocked', 'manual', $uname !== '' ? $uname : null, 'HWID-бан из «Устройств»')) { echo json_encode(['ok' => false, 'error' => 'Не получилось заблокировать'], JSON_UNESCAPED_UNICODE); exit(); }
        } else {
            delete_override('hwid', $hwid);
        }
        echo json_encode(['ok' => true]);
        exit();
    }

    if ($a === 'users_sort' && ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
        if (!csrf_ok()) { http_response_code(400); echo json_encode(['ok' => false, 'error' => 'CSRF']); exit(); }
        $s = ua_sort_parse($_POST['sort'] ?? '');
        if ($s === null) { echo json_encode(['ok' => false, 'error' => 'bad sort']); exit(); }
        set_setting('users_sort', $s['k'] . ':' . ($s['d'] > 0 ? 'asc' : 'desc'));
        echo json_encode(['ok' => true, 'sort' => $s]);
        exit();
    }

    if ($a === 'users_cols' && ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
        if (!csrf_ok()) { http_response_code(400); echo json_encode(['ok' => false, 'error' => 'CSRF']); exit(); }
        $hide = ua_cols_parse($_POST['hide'] ?? '');
        set_setting('users_cols_hide', implode(',', $hide));
        echo json_encode(['ok' => true, 'hide' => $hide]);
        exit();
    }

    if ($a === 'users_quick' && ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
        if (!csrf_ok()) { http_response_code(400); echo json_encode(['ok' => false, 'error' => 'CSRF']); exit(); }
        $l = ua_quick_parse((string) ($_POST['list'] ?? ''));
        if ($l === null) { echo json_encode(['ok' => false, 'error' => 'Неверный список действий'], JSON_UNESCAPED_UNICODE); exit(); }
        if (!set_setting('users_quick', json_encode($l, JSON_UNESCAPED_UNICODE))) { echo json_encode(['ok' => false, 'error' => 'База данных недоступна'], JSON_UNESCAPED_UNICODE); exit(); }
        echo json_encode(['ok' => true, 'list' => $l], JSON_UNESCAPED_UNICODE);
        exit();
    }

    if ($a === 'toggle_nolog' && ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
        if (!csrf_ok()) { http_response_code(400); echo json_encode(['ok' => false, 'error' => 'CSRF']); exit(); }
        $su = trim($_POST['short_uuid'] ?? '');
        if ($su === '') { echo json_encode(['ok' => false, 'error' => 'empty short_uuid']); exit(); }
        $on = ($_POST['nolog'] ?? '1') === '1';
        nolog_set($su, $on);
        echo json_encode(['ok' => true, 'nolog' => $on]);
        exit();
    }

    if ($a === 'ua_meta') {
        echo json_encode(['ok' => true] + ua_meta(), JSON_UNESCAPED_UNICODE);
        exit();
    }

    if ($a === 'ua_user') {
        $su = trim((string) ($_GET['su'] ?? ''));
        $ue = ''; $uc = 0;
        $u = $su !== '' ? ua_fetch($su, $ue, $uc) : null;
        $r = $u ? ['ok' => true, 'user' => ua_norm($u), 'mw' => ua_mw($su, (string) ($u['username'] ?? ''), (int) ($u['id'] ?? 0))] : ['ok' => false, 'error' => $ue ?: 'Пустой shortUuid'];
        if (is_array($r['user'] ?? null)) $r['user']['nh'] = ua_user_nh($r['user'], $r['mw']['grace'] ?? null);
        echo json_encode($r, JSON_UNESCAPED_UNICODE);
        exit();
    }

    if ($a === 'hv_list') {
        echo json_encode(['ok' => function_exists('hostov_list'), 'hv' => function_exists('hostov_list') ? hostov_list(trim((string) ($_GET['su'] ?? ''))) : []], JSON_UNESCAPED_UNICODE);
        exit();
    }

    if ($a === 'hv_hosts') {
        $why = '';
        $r = function_exists('hostov_hosts') ? hostov_hosts((int) ($_GET['uid'] ?? 0), $why) : null;
        echo json_encode($r ? ['ok' => true] + $r : ['ok' => false, 'why' => $why ?: 'panel'], JSON_UNESCAPED_UNICODE);
        exit();
    }

    if (in_array($a, ['hv_save', 'hv_set', 'hv_del', 'hv_scope', 'hv_clear'], true)) {
        if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST' || !csrf_ok() || !function_exists('hostov_rescope')) { http_response_code(400); echo json_encode(['ok' => false, 'error' => 'CSRF']); exit(); }
        $err = ''; $warn = '';
        $su = trim((string) ($_POST['su'] ?? ''));
        // Подмена на несколько устройств — несколько строк: срок, значение, снятие и смена «кому» приходят списком id.
        $ids = array_values(array_unique(array_filter(array_map('intval', explode(',', (string) ($_POST['id'] ?? ''))))));
        $id = $ids[0] ?? 0;
        if ($id > 0) $su = hostov_short_of($id);
        $apps = json_decode((string) ($_POST['apps'] ?? ''), true);
        $apps = is_array($apps) ? $apps : [];
        if ($a === 'hv_save') {
            $hj = json_decode((string) ($_POST['host'] ?? ''), true);
            $ok = hostov_save($su, is_array($hj) ? $hj : [], (string) ($_POST['p'] ?? 'fp'), (string) ($_POST['v'] ?? ''), (int) ($_POST['till'] ?? 0), (int) ($_POST['uid'] ?? 0), (string) ($_POST['un'] ?? ''), $err, isset($_POST['mask']) ? (string) $_POST['mask'] : null, $warn, $apps);
        } elseif ($a === 'hv_set') {
            $ok = $id > 0;
            foreach ($ids as $one) {
                if (hostov_short_of($one) !== $su) continue;
                $ok = hostov_set($one, isset($_POST['v']) ? (string) $_POST['v'] : null, (int) ($_POST['till'] ?? 0), isset($_POST['till']), $err, isset($_POST['mask']) ? (string) $_POST['mask'] : null, $warn) && $ok;
            }
        } elseif ($a === 'hv_del') {
            $ok = $id > 0;
            foreach ($ids as $one) if (hostov_short_of($one) === $su) $ok = hostov_del($one) && $ok;
        } elseif ($a === 'hv_scope') {
            $ok = $id > 0 && hostov_rescope($ids, $apps, $err);
        } else {
            $n = hostov_clear_off();
            echo json_encode(['ok' => true, 'n' => $n, 'all' => hostov_list()], JSON_UNESCAPED_UNICODE);
            exit();
        }
        echo json_encode(['ok' => (bool) $ok, 'error' => $ok ? '' : ($err ?: 'Не сохранилось'), 'warn' => $ok ? (string) $warn : '', 'hv' => $su !== '' ? hostov_list($su) : [], 'all' => ($_POST['all'] ?? '') === '1' ? hostov_list() : null], JSON_UNESCAPED_UNICODE);
        exit();
    }

    if ($a === 'ua_hist') {
        echo json_encode(['ok' => true, 'ev' => ua_history(trim((string) ($_GET['su'] ?? '')))], JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
        exit();
    }

    if (in_array($a, ['ua_save', 'ua_act', 'ua_create'], true)) {
        if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST' || !csrf_ok()) { http_response_code(400); echo json_encode(['ok' => false, 'error' => 'CSRF']); exit(); }
        @set_time_limit(60);
        $su = trim((string) ($_POST['su'] ?? ''));
        $fj = json_decode((string) ($_POST['fields'] ?? '{}'), true);
        if (!is_array($fj)) $fj = [];
        if ($a === 'ua_save') $r = $su !== '' ? ua_save($su, $fj, (string) ($_POST['upd'] ?? ''), ($_POST['reset'] ?? '') === '1') : ['ok' => false, 'error' => 'Пустой shortUuid'];
        elseif ($a === 'ua_act') $r = $su !== '' ? ua_action($su, (string) ($_POST['act'] ?? '')) : ['ok' => false, 'error' => 'Пустой shortUuid'];
        else $r = ua_create($fj, ['addsub' => (string) ($_POST['addsub'] ?? ''), 'nolog' => ($_POST['nolog'] ?? '') === '1', 'fcdur' => (int) ($_POST['fcdur'] ?? 0)]);
        if (is_array($r['user'] ?? null)) $r['user']['nh'] = ua_user_nh($r['user'], $r['mw']['grace'] ?? null);
        echo json_encode($r, JSON_UNESCAPED_UNICODE);
        exit();
    }

    if ($a === 'parse_config' && ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
        if (!csrf_ok()) { http_response_code(400); echo json_encode(['ok' => false, 'error' => 'CSRF']); exit(); }
        $parsed = squadconf_parse_any($_POST['raw'] ?? '');
        echo json_encode([
            'ok'       => $parsed['ok'],
            'type'     => $parsed['type'],
            'version'  => $parsed['version'],
            'summary'  => squadconf_summary($parsed),
            'clients'  => $parsed['clients'],
            'warnings' => $parsed['warnings'],
            'notes'    => $parsed['notes'] ?? [],
        ], JSON_UNESCAPED_UNICODE);
        exit();
    }

    if ($a === 'parse_batch' && ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
        if (!csrf_ok()) { http_response_code(400); echo json_encode(['ok' => false, 'error' => 'CSRF']); exit(); }
        $b = squadconf_batch_rows(squadconf_batch_items((string) ($_POST['files_json'] ?? ''), (string) ($_POST['raw_batch'] ?? '')), (string) ($_POST['label_prefix'] ?? ''));
        $out = []; $n = 0;
        foreach ($b['rows'] as $r) {
            $n++;
            $out[] = ['n' => $r['ok'] ? $r['name'] : ($r['src'] !== '' ? $r['src'] : 'фрагмент ' . $n), 'ok' => $r['ok'], 'v' => $r['ver'], 'vc' => $r['ver'] !== '' ? awg_ver_class($r['ver']) : '', 'ep' => (string) ($r['parsed']['peer']['Endpoint'] ?? ''), 'w' => $r['warn']];
        }
        echo json_encode(['ok' => true, 'items' => $out, 'cut' => $b['cut']], JSON_UNESCAPED_UNICODE);
        exit();
    }

    if ($a === 'test_forward' && ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
        if (!csrf_ok()) { http_response_code(400); echo json_encode(['ok' => false, 'error' => 'CSRF']); exit(); }
        $targets = null;
        $tj = (string) ($_POST['targets'] ?? '');
        if ($tj !== '') {
            $arr = json_decode($tj, true);
            if (is_array($arr)) {
                $targets = [];
                foreach ($arr as $t) {
                    if (!is_array($t)) continue;
                    if (array_key_exists('enabled', $t) && $t['enabled'] === false) continue;
                    $url = trim((string) ($t['url'] ?? ''));
                    if ($url === '' || !preg_match('~^https?://~i', $url)) continue;
                    $targets[] = ['name' => trim((string) ($t['name'] ?? '')), 'url' => $url, 'secret' => (string) ($t['secret'] ?? ''), 'enabled' => true];
                }
            }
        }
        $payload = json_encode(['event' => 'test.ping', 'data' => ['ts' => time(), 'source' => 'middleware']], JSON_UNESCAPED_UNICODE);
        $results = forward_webhook($payload, 'test.ping', true, $targets);
        echo json_encode(['ok' => true, 'results' => $results], JSON_UNESCAPED_UNICODE);
        exit();
    }

    if ($a === 'reqlog') {
        require_once __DIR__ . '/inc/_reqlog_rows.php';
        [$rl_f, $rl_rows, $rl_ctx, $rl_tusers] = reqlog_prepare(!empty($_GET['fresh']));
        $st   = reqlog_today_stats();
        $ov   = reqlog_overview();
        $spark = rl_spark_html($ov);
        echo json_encode([
            'ok'    => true,
            'html'  => reqlog_render_rows($rl_rows, $rl_ctx),
            'count' => count($rl_rows),
            'spark' => $spark,
            'kpi'   => [
                'users'   => (int) $st['today_users'],
                'utotal'  => (int) $rl_tusers,
                'devices' => (int) $st['today_devices'],
                'total'   => (int) $ov['total'],
                'blocked' => (int) $ov['blocked'],
                'blocked_users' => (int) $ov['blocked_users'],
                'errors'  => (int) $ov['errors'],
                'peak'    => (int) $ov['day_peak'],
                'peak_h'  => (int) $ov['day_peak_h'],
            ],
            'trend' => rl_trend_set($st, $ov),
        ], JSON_UNESCAPED_UNICODE);
        exit();
    }

    if ($a === 'sysinfo') {
        $si = metrics_system_info();
        echo json_encode([
            'ok'     => true,
            'load'   => metrics_load_summary(),
            'series' => metrics_minute_series(60),
            'peaks'  => metrics_recent_peaks(200),
            'sys'    => ['load' => $si['load'], 'cores' => $si['cores'], 'mem_peak' => memory_get_peak_usage(true)],
            'db'     => ['size' => metrics_db_size()],
        ], JSON_UNESCAPED_UNICODE);
        exit();
    }

    if ($a === 'cv_autocheck') {
        $cv_n = 0;
        if (clientver_enabled() && time() - (int) setting('clientver_tick', '0') >= 300) {
            set_setting('clientver_tick', (string) time());
            ignore_user_abort(true);
            @set_time_limit(60);
            $cv_n = clientver_autocheck(100, 25);
        }
        echo json_encode(['ok' => true, 'checked' => $cv_n, 'outdated' => ($cv_n > 0 && db()) ? clientver_outdated(24) : 0], JSON_UNESCAPED_UNICODE);
        exit();
    }

    if ($a === 'clod_stars') {
        echo json_encode(['ok' => true, 'stars' => chan_stars_refresh(false)], JSON_UNESCAPED_UNICODE);
        exit();
    }

    if ($a === 'clod_names') {
        echo json_encode(['ok' => true, 'names' => chan_names_refresh(!empty($_GET['force']))], JSON_UNESCAPED_UNICODE);
        exit();
    }

    if ($a === 'app_code' && ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
        if (!csrf_ok()) { http_response_code(400); echo json_encode(['ok' => false, 'error' => 'CSRF']); exit(); }
        $ac = app_enabled() ? app_code_create() : null;
        echo json_encode($ac ? ['ok' => true, 'code' => app_code_fmt($ac['code']), 'raw' => $ac['code'], 'ttl' => max(0, $ac['expires'] - time())] : ['ok' => false, 'error' => app_enabled() ? 'Код не создан, подробности в логе' : 'Сначала включите приложение'], JSON_UNESCAPED_UNICODE);
        exit();
    }

    if ($a === 'app_code_del' && ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
        if (!csrf_ok()) { http_response_code(400); echo json_encode(['ok' => false, 'error' => 'CSRF']); exit(); }
        echo json_encode(['ok' => app_code_drop((string) ($_POST['code'] ?? ''))]);
        exit();
    }

    if ($a === 'app_devs') {
        echo json_encode(['ok' => true, 'n' => count(app_devs()), 'codes' => count(app_codes())]);
        exit();
    }

    if ($a === 'app_apk') {
        if (!app_enabled()) { echo json_encode(['ok' => false, 'apk' => app_apk_public(), 'err' => 'Сначала включите приложение'], JSON_UNESCAPED_UNICODE); exit(); }
        @set_time_limit(180);
        $am = app_apk_refresh(!empty($_GET['force']));
        echo json_encode(['ok' => true, 'apk' => app_apk_public(), 'err' => (string) ($am['err'] ?? '')], JSON_UNESCAPED_UNICODE);
        exit();
    }

    if ($a === 'rep_client') {
        $rf = rep_view_filters($_GET);
        $card = rep_view_client_card((string) ($_GET['q'] ?? ''), rep_view_since($rf));
        if ($card !== null) {
            $card['name'] = (string) (chan_names_map()[$card['short']] ?? '');
            $card['nodes'] = array_values(rep_view_nodelist(rep_panel_index(), $card['short']));
        }
        echo json_encode(['ok' => $card !== null, 'card' => $card], JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
        exit();
    }

    if ($a === 'rep_raw_list') {
        $list = rep_raw_list((string) ($_GET['s'] ?? ''), (string) ($_GET['hw'] ?? ''), 60);
        echo json_encode(['ok' => true, 'items' => $list], JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
        exit();
    }

    if ($a === 'rep_raw_get') {
        $r = rep_raw_row((int) ($_GET['id'] ?? 0));
        $json = $r === null ? null : rep_raw_json($r);
        if ($json === null) { http_response_code(404); echo json_encode(['ok' => false]); exit(); }
        header('Content-Type: application/json; charset=utf-8');
        header('Content-Disposition: attachment; filename="report-' . (int) $r['id'] . '-' . gmdate('Ymd-His', (int) $r['ts']) . '.json"');
        header('Cache-Control: no-store');
        echo $json;
        exit();
    }

    if ($a === 'geo_stat') {
        if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST' || !csrf_ok()) { http_response_code(400); echo json_encode(['ok' => false, 'error' => 'CSRF']); exit(); }
        // Без планировщика очередь двигает открытая вкладка, понемногу на каждый опрос.
        if (geoip_ipinfo() && !(function_exists('cron_alive') && cron_alive())) { @set_time_limit(30); geonet_step(microtime(true) + 6, 16); }
        echo json_encode(['ok' => true, 'v' => geonet_view()], JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
        exit();
    }

    if ($a === 'rep_rebuild') {
        if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST' || !csrf_ok()) { http_response_code(400); echo json_encode(['ok' => false, 'error' => 'CSRF']); exit(); }
        ignore_user_abort(true);
        @set_time_limit(60);
        if (!empty($_POST['start']) && !rep_rebuild_start()) { echo json_encode(['ok' => false]); exit(); }
        echo json_encode(['ok' => true] + rep_rebuild_step(5.0) + ['raw' => rep_raw_stats()], JSON_UNESCAPED_UNICODE);
        exit();
    }

    if ($a === 'rep_news') {
        $news = rep_view_news(12);
        rep_mark_seen();
        echo json_encode(['ok' => true, 'items' => $news['items'], 'fresh' => $news['fresh'], 'off' => !rep_enabled(), 'tip' => rep_unseen_tip(0)], JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
        exit();
    }

    if ($a === 'rep_frz') {
        $rf  = rep_view_filters($_GET);
        $frz = rep_view_frz($rf, rep_view_since($rf), (string) ($_GET['v'] ?? ''), (string) ($_GET['nk'] ?? ''), (int) ($_GET['asn'] ?? 0));
        $names = chan_names_map();
        foreach ($frz['rows'] as &$x) $x['nm'] = (string) ($names[$x['s']] ?? '');
        unset($x);
        echo json_encode(['ok' => true] + $frz, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
        exit();
    }

    if ($a === 'rep_unseen') {
        $n = rep_unseen();
        echo json_encode(['ok' => true, 'n' => $n, 'tip' => rep_unseen_tip($n)], JSON_UNESCAPED_UNICODE);
        exit();
    }

    if ($a === 'rep_mx') {
        $rf = rep_view_filters($_GET);
        echo json_encode(['ok' => true] + rep_view_matrix($rf, rep_view_since($rf)), JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
        exit();
    }

    if ($a === 'rep_cell') {
        $rf = rep_view_filters($_GET);
        $nk = (string) ($_GET['nk'] ?? '');
        $rows = preg_match('~^[0-9a-f]{12}$~', $nk) ? rep_view_cell($rf, rep_view_since($rf), $nk, (int) ($_GET['asn'] ?? 0)) : [];
        $names = chan_names_map();
        foreach ($rows as &$r) $r['name'] = (string) ($names[$r['s']] ?? '');
        unset($r);
        echo json_encode(['ok' => true, 'rows' => $rows], JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
        exit();
    }

    if ($a === 'linkcheck') {
        if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST' || !csrf_ok()) { http_response_code(400); echo json_encode(['ok' => false, 'error' => 'CSRF']); exit(); }
        require_once dirname(__DIR__) . '/lib/install_probe.php';
        @set_time_limit(180);
        $lc_conn = ['url' => remnawave_url(), 'token' => remnawave_token(), 'cookie' => remnawave_cookie(), 'xkey' => remnawave_xapikey(), 'tls' => api_tls_verify()];
        $lc_user = inst_first_user($lc_conn) ?: ['short' => '', 'username' => ''];
        $lc = ['panel' => inst_panel_probe($lc_conn, submw_in_docker() && setting('install_scenario', '') === 'panel' ? 'panel' : 'standalone'), 'user' => $lc_user['username']];
        if (subpage_active() && subpage_external_url() !== '') $lc['subpage'] = inst_subpage_probe(subpage_external_url(), $lc_user['short']);
        if (sub_source() === 'mirror' && target_domain() !== '') $lc['origin'] = inst_origin_probe(['domain' => target_domain(), 'prefix' => sub_prefix(), 'short' => $lc_user['short'], 'is_panel_link' => false], api_tls_verify(), mirror_domain(), '');
        $lc['e2e'] = inst_e2e('https://' . mirror_domain(), $lc_user['short'], sub_prefix(), api_tls_verify());
        echo json_encode($lc, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit();
    }

    if ($a === 'tokscopes') {
        if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST' || !csrf_ok()) { http_response_code(400); echo json_encode(['ok' => false, 'error' => 'CSRF']); exit(); }
        $r = tokscope_run();
        echo json_encode($r['rows'] ? (tokscope_cached() ?: $r) : $r, JSON_UNESCAPED_UNICODE);
        exit();
    }

    if ($a === 'panelstats') {
        $perr = '';
        $age = !empty($_GET['force']) ? 0 : 45;
        echo json_encode(['ok' => true, 'stats' => remnawave_system_stats($age, $perr)], JSON_UNESCAPED_UNICODE);
        exit();
    }

    if ($a === 'panelmeta') {
        $merr = '';
        $age = !empty($_GET['force']) ? 0 : 600;
        $meta = remnawave_panel_meta($age, $merr);
        $cerr = '';
        $conf = null;
        if (!empty($meta['ok'])) $conf = remnawave_panel_config($age > 0 ? 600 : 0, $cerr);
        echo json_encode([
            'ok'        => true,
            'meta'      => $meta,
            'conf'      => $conf,
            'conf_sig'  => panel_config_sig(panel_config_cached()),
            'supported' => panel_version_supported(),
            'min'       => panel_min_supported(),
        ], JSON_UNESCAPED_UNICODE);
        exit();
    }

    if ($a === 'chat_check' && ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
        if (!csrf_ok()) { http_response_code(400); echo json_encode(['ok' => false, 'error' => 'CSRF']); exit(); }
        $tok = trim($_POST['token'] ?? '');
        echo json_encode(chat_tg_check($tok !== '' ? $tok : null), JSON_UNESCAPED_UNICODE);
        exit();
    }

    if ($a === 'chat_setwh' && ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
        if (!csrf_ok()) { http_response_code(400); echo json_encode(['ok' => false, 'error' => 'CSRF']); exit(); }
        [$ok, $res, $err] = chat_tg_set_webhook(chat_tg_webhook_url());
        echo json_encode(['ok' => $ok, 'error' => $err, 'url' => chat_tg_webhook_url(), 'hook_ok' => chat_tg_hook_ok()], JSON_UNESCAPED_UNICODE);
        exit();
    }

    if ($a === 'chat_delwh' && ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
        if (!csrf_ok()) { http_response_code(400); echo json_encode(['ok' => false, 'error' => 'CSRF']); exit(); }
        [$ok, $res, $err] = chat_tg_delete_webhook();
        echo json_encode(['ok' => $ok, 'error' => $err, 'hook_ok' => chat_tg_hook_ok()], JSON_UNESCAPED_UNICODE);
        exit();
    }

    if ($a === 'chat_whinfo' && ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
        if (!csrf_ok()) { http_response_code(400); echo json_encode(['ok' => false, 'error' => 'CSRF']); exit(); }
        $wh_known = chat_tg_hook_known();
        $wi = chat_tg_webhook_info();
        if ($wi['ok']) {
            $wu = (string) ($wi['info']['url'] ?? '');
            // Без домена зеркала адрес собран из хоста админки: чужой адрес мог поставить другой её хост.
            if ($wu === chat_tg_webhook_url()) chat_tg_hook_mark(true);
            elseif ($wh_known || !preg_match('~^https://[^/?#]+/chat\.php\?tg=1$~', $wu)) chat_tg_hook_mark(false);
        }
        echo json_encode($wi + ['expected' => $wh_known ? chat_tg_webhook_url() : '', 'hook_ok' => chat_tg_hook_ok()], JSON_UNESCAPED_UNICODE);
        exit();
    }

    if ($a === 'chat_sessions') {
        echo json_encode(['ok' => true, 'sessions' => chat_sessions_list(100)], JSON_UNESCAPED_UNICODE);
        exit();
    }

    if ($a === 'chat_msgs') {
        $sid   = (int) ($_GET['sid'] ?? 0);
        $after = (int) ($_GET['after'] ?? 0);
        if ($after === 0 && csrf_ok_get()) chat_mark_read($sid);
        echo json_encode(['ok' => true, 'messages' => chat_messages_since($sid, $after, 300)], JSON_UNESCAPED_UNICODE);
        exit();
    }

    if ($a === 'chat_reply' && ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
        if (!csrf_ok()) { http_response_code(400); echo json_encode(['ok' => false, 'error' => 'CSRF']); exit(); }
        $sid  = (int) ($_POST['sid'] ?? 0);
        $body = trim($_POST['body'] ?? '');
        $sess = chat_session_by_id($sid);
        if ($sess && isset($_FILES['photo'])) {
            $tmp = $_FILES['photo']['tmp_name'] ?? '';
            $ok  = is_string($tmp) && submw_upload_ok($tmp) && filesize($tmp) <= JPEG_MAX_BYTES;
            [$id, $err] = $ok ? chat_photo_from_agent($sid, 'admin', file_get_contents($tmp)) : [0, 'size'];
            echo json_encode(['ok' => (bool) $id, 'id' => $id, 'error' => $err]);
            exit();
        }
        if (!$sess || $body === '') { echo json_encode(['ok' => false, 'error' => 'bad request']); exit(); }
        $id = chat_add_message($sid, 'agent', 'admin', $body);
        echo json_encode(['ok' => (bool) $id, 'id' => $id], JSON_UNESCAPED_UNICODE);
        exit();
    }

    if ($a === 'chat_photo') {
        if (!chat_photo_output(chat_photo_row($_GET['id'] ?? 0))) { http_response_code(404); echo json_encode(['ok' => false, 'error' => 'not found']); }
        exit();
    }

    if ($a === 'chat_delete' && ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
        if (!csrf_ok()) { http_response_code(400); echo json_encode(['ok' => false, 'error' => 'CSRF']); exit(); }
        $sid = (int) ($_POST['sid'] ?? 0);
        echo json_encode(['ok' => $sid > 0 && chat_session_delete($sid)], JSON_UNESCAPED_UNICODE);
        exit();
    }

    if ($a === 'addsub_map_set' && ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
        if (!csrf_ok()) { http_response_code(400); echo json_encode(['ok' => false, 'error' => 'CSRF']); exit(); }
        $su  = trim($_POST['short_uuid'] ?? '');
        $url = trim($_POST['url'] ?? '');
        $note = trim($_POST['note'] ?? '');
        if ($su === '' || $url === '') { echo json_encode(['ok' => false, 'error' => 'empty']); exit(); }
        if (!preg_match('~^https?://~i', $url)) { echo json_encode(['ok' => false, 'error' => 'URL должен начинаться с http:// или https://']); exit(); }
        $ok = addsub_map_set($su, $url, $note);
        echo json_encode(['ok' => $ok], JSON_UNESCAPED_UNICODE);
        exit();
    }

    if ($a === 'addsub_map_del' && ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
        if (!csrf_ok()) { http_response_code(400); echo json_encode(['ok' => false, 'error' => 'CSRF']); exit(); }
        $su = trim($_POST['short_uuid'] ?? '');
        if ($su === '') { echo json_encode(['ok' => false, 'error' => 'empty']); exit(); }
        echo json_encode(['ok' => addsub_map_del($su)], JSON_UNESCAPED_UNICODE);
        exit();
    }

    if ($a === 'pool_sizing') {
        if (!csrf_ok_get()) { http_response_code(400); echo json_encode(['ok' => false, 'error' => 'CSRF']); exit(); }
        $perr = ''; $pwarn = ''; $ptot = null;
        $rows = wglease_sizing($perr, $pwarn, $ptot);
        if ($perr === '') wglease_sizing_save($rows, $ptot, $pwarn);
        $sc = wglease_sizing_cached();
        echo json_encode(['ok' => $perr === '', 'error' => $perr, 'warn' => $pwarn, 'rows' => $rows, 'ts' => $sc['ts'], 'totals' => $sc['totals']], JSON_UNESCAPED_UNICODE);
        exit();
    }

    if ($a === 'pool_user') {
        $q = trim($_GET['q'] ?? '');
        $pe = '';
        $u = $q !== '' ? remnawave_get_user_by_short($q, $pe) : null;
        if (!is_array($u)) { $pe2 = ''; $u = $q !== '' ? remnawave_get_user_by_username($q, $pe2) : null; }
        if (!is_array($u)) { echo json_encode(['ok' => false, 'error' => 'Пользователь не найден']); exit(); }
        $uref = rw_user_ref($u);
        $uuid = rw_ref_ok($uref) ? (string) $uref['val'] : '';
        $devs = [];
        if ($uuid !== '') { $de = ''; $devs = remnawave_user_hwids($uref, $de); }
        $sq = [];
        foreach (($u['activeInternalSquads'] ?? []) as $s) if (is_array($s)) $sq[] = ['uuid' => (string) ($s['uuid'] ?? ''), 'name' => (string) ($s['name'] ?? '')];
        $cu_su = (string) ($u['shortUuid'] ?? '');
        if ($cu_su !== '') {
            $cu_d = [];
            foreach ($devs as $cu_dv) { if (!is_array($cu_dv)) continue; $cu_h = (string) ($cu_dv['hwid'] ?? ''); if ($cu_h !== '') $cu_d[$cu_h] = ['p' => (string) ($cu_dv['platform'] ?? ''), 'm' => (string) ($cu_dv['deviceModel'] ?? '')]; }
            wglease_user_cache_put($cu_su, ['u' => (string) ($u['username'] ?? ''), 'lim' => $u['hwidDeviceLimit'] ?? null, 'd' => $cu_d]);
        }
        echo json_encode(['ok' => true, 'user' => [
            'uuid'            => $uuid,
            'shortUuid'       => (string) ($u['shortUuid'] ?? ''),
            'username'        => (string) ($u['username'] ?? ''),
            'hwidDeviceLimit' => $u['hwidDeviceLimit'] ?? null,
            'squads'          => $sq,
        ], 'devices' => $devs], JSON_UNESCAPED_UNICODE);
        exit();
    }

    if (strpos($a, 'bk_') === 0 && function_exists('backup_create')) {
        if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST' || !csrf_ok()) { http_response_code(400); echo json_encode(['ok' => false, 'error' => 'Страница устарела — обновите её']); exit(); }
        $bk_name = is_string($_POST['name'] ?? null) ? $_POST['name'] : '';
        $bk_pass = is_string($_POST['pass'] ?? null) ? $_POST['pass'] : '';
        $bk_err = '';
        if ($a === 'bk_preview') {
            $bk_v = backup_preview($bk_name, $bk_pass, $bk_err);
            echo json_encode($bk_v === null ? ['ok' => false, 'error' => $bk_err] : ['ok' => true] + $bk_v, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
            exit();
        }
        if ($a === 'bk_upload') {
            $bk_n = backup_upload(is_array($_FILES['file'] ?? null) ? $_FILES['file'] : [], $bk_err);
            echo json_encode($bk_n === '' ? ['ok' => false, 'error' => $bk_err] : ['ok' => true, 'name' => $bk_n], JSON_UNESCAPED_UNICODE);
            exit();
        }
        if ($a === 'bk_create') {
            backup_stream_begin();
            $bk_kind = ($_POST['dl'] ?? '') === '1' ? 'dl' : 'manual';
            $bk_n = backup_create($bk_kind, $bk_pass, ($_POST['lite'] ?? '') === '1', backup_ticker(), $bk_err);
            backup_stream_out($bk_n === '' ? ['ok' => false, 'error' => $bk_err] : ['ok' => true, 'name' => $bk_n, 'dl' => $bk_kind === 'dl' ? backup_dl_url($bk_n, csrf_token()) : '']);
            exit();
        }
        if ($a === 'bk_restore') {
            if (mb_strtolower(trim(is_string($_POST['word'] ?? null) ? $_POST['word'] : '')) !== 'восстановить') { echo json_encode(['ok' => false, 'error' => 'Введите слово «восстановить»'], JSON_UNESCAPED_UNICODE) . "\n"; exit(); }
            // Сессия снова открыта до вывода: если вход сменится, её нужно будет закрыть насовсем.
            @session_start();
            backup_stream_begin();
            $bk_r = backup_restore($bk_name, $bk_pass, ['keep_login' => ($_POST['keep_login'] ?? '') === '1', 'no_logs' => ($_POST['no_logs'] ?? '') === '1'], backup_ticker(), $bk_err);
            if ($bk_r === null) {
                session_write_close();
                backup_stream_out(['ok' => false, 'error' => $bk_err]);
                exit();
            }
            $bk_next = '';
            // Новая секретная ссылка ставит куку этому браузеру — иначе следующая страница покажет приманку.
            if ((string) $bk_r['gate'] !== '') $bk_next = 'index.php?' . $bk_r['gate'];
            if ($bk_r['relogin']) { $_SESSION = []; @session_destroy(); }
            else session_write_close();
            backup_stream_out(['ok' => true, 'rows' => $bk_r['rows'], 'snap' => $bk_r['snap'], 'skipped' => $bk_r['skipped'], 'relogin' => $bk_r['relogin'], 'next' => $bk_next, 'gate' => $bk_r['gate'], 'warn' => $bk_r['warn']]);
            exit();
        }
    }

    http_response_code(400);
    echo json_encode(['ok' => false, 'error' => 'unknown ajax']);
    exit();
}

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && is_auth()) {
    if (!csrf_ok()) { http_response_code(400); die('CSRF'); }
    $action = $_POST['action'] ?? '';
    if (function_exists('apistat_src')) apistat_src('post:' . preg_replace('~[^a-z0-9_]~i', '', (string) $action));

    if ($action === 'save_clod') {
        set_setting('chan_enabled',      isset($_POST['chan_enabled']) ? '1' : '0');
        set_setting('chan_pad',          isset($_POST['chan_pad']) ? '1' : '0');
        set_setting('chan_hard_default', isset($_POST['chan_hard_default']) ? '1' : '0');
        set_setting('chan_page_404',     isset($_POST['chan_page_404']) ? '1' : '0');
        $split = fn($v) => array_values(array_filter(array_map('trim', explode("\n", str_replace("\r", '', (string) $v))), fn($s) => $s !== ''));
        set_setting('chan_hard_remarks', json_encode($split($_POST['chan_hard_remarks'] ?? ''), JSON_UNESCAPED_UNICODE));
        flash('Настройки защищённого канала сохранены');
        form_saved('clod');
    }

    if ($action === 'save_clod_rep') {
        set_setting('rep_enabled', isset($_POST['rep_enabled']) ? '1' : '0');
        set_setting('rep_keep_days', (string) max(7, min(365, (int) ($_POST['rep_keep_days'] ?? 90))));
        @set_time_limit(120);
        rep_purge();
        flash(isset($_POST['rep_enabled']) ? 'Приём отчётов клиентов включён' : 'Приём отчётов клиентов выключен');
        if (isset($_POST['rep_enabled'])) register_shutdown_function('geoip_update_after_response');
        form_saved('reports');
    }

    if ($action === 'rep_clear' && function_exists('rep_clear_all')) {
        ignore_user_abort(true);
        if (mb_strtolower(trim((string) ($_POST['word'] ?? ''))) !== 'очистить') flash('Статистика не очищена: не введено слово «очистить»');
        elseif (!rep_clear_all($rc_err)) flash($rc_err);
        else flash('Статистика Clod Clash очищена' . (db_driver() === 'mysql' ? '' : '. Чтобы файл базы стал меньше, нажмите «Сжать базу» на вкладке «База данных»'));
        header('Location: index.php?tab=reports'); exit();
    }

    if ($action === 'save_geoip_mode') {
        $gm = (string) ($_POST['geoip_mode'] ?? '');
        if (isset(geoip_modes()[$gm]) && ($gm !== geoip_mode() || setting('geoip_mode', '') === '')) {
            set_setting('geoip_mode', $gm);
            set_setting('geoip_try', '0');
        }
        if (isset($_POST['ipinfo_cap'])) set_setting('ipinfo_cap', (string) max(10, min(ipinfo_cap_max(), (int) $_POST['ipinfo_cap'])));
        flash(geoip_ipinfo() ? 'Гео — через ipinfo.io' : 'Гео — по локальным базам');
        register_shutdown_function('geoip_update_after_response');
        form_saved('geoip');
    }

    if ($action === 'save_ipinfo_token') {
        $gt = trim((string) ($_POST['ipinfo_token'] ?? ''));
        if (!empty($_POST['del'])) { set_setting('ipinfo_token', ''); flash('Токен ipinfo удалён'); }
        elseif ($gt !== '' && preg_match('~^[A-Za-z0-9_-]{6,64}$~', $gt)) { set_setting('ipinfo_token', $gt); flash('Токен ipinfo сохранён'); }
        else flash('Токен не похож на токен ipinfo — не сохранён');
        set_setting('ipinfo_cap', (string) max(10, min(ipinfo_cap_max(), ipinfo_cap())));
        // Токен сменили — прежняя пауза из-за токена и счётчик ответов без регионов больше не про него.
        $gs = ipinfo_stat(); $gs['block'] = 0; $gs['noreg'] = 0; ipinfo_stat_put($gs);
        form_saved('geoip');
    }

    if ($action === 'geo_recheck') {
        $gn = geonet_recheck_start();
        flash($gn > 0 ? 'Перепроверка запущена: подсетей — ' . $gn : 'Адресов для перепроверки нет');
        form_saved('geoip');
    }

    if ($action === 'geo_recheck_stop') {
        geonet_recheck_stop();
        flash('Перепроверка остановлена');
        form_saved('geoip');
    }

    if ($action === 'save_geoip') {
        set_setting('geoip_auto', isset($_POST['geoip_auto']) ? '1' : '0');
        set_setting('geoip_city', isset($_POST['geoip_city']) ? '1' : '0');
        if (!isset($_POST['geoip_city'])) geoip_city_drop();
        elseif (!is_file(geoip_files()['city'])) set_setting('geoip_try', '0');
        $src_changed = false;
        foreach (['geoip_asn_src' => [geoip_asn_srcs(), geoip_asn_src()], 'geoip_geo_src' => [geoip_geo_srcs(), geoip_geo_src()]] as $sk => [$opts, $cur]) {
            $v = (string) ($_POST[$sk] ?? $cur);
            if (isset($opts[$v]) && $v !== $cur) { set_setting($sk, $v); $src_changed = true; }
        }
        if ($src_changed) set_setting('geoip_try', '0');
        flash('Настройки баз GeoIP сохранены');
        register_shutdown_function('geoip_update_after_response');
        form_saved('geoip');
    }

    if ($action === 'geoip_update') {
        $gerr = '';
        flash(geoip_update($gerr) ? 'Базы GeoIP обновлены' : 'Не все базы GeoIP обновились: ' . $gerr);
        form_saved('geoip');
    }

    if ($action === 'save_clod_debug') {
        set_setting('chan_debug', isset($_POST['chan_debug']) ? '1' : '0');
        set_setting('chan_debug_keep', (string) max(5, min(500, (int) ($_POST['chan_debug_keep'] ?? 50))));
        flash(isset($_POST['chan_debug']) ? 'Диагностический журнал включён — не забудьте выключить после разбора' : 'Диагностический журнал выключен');
        form_saved('clod');
    }

    if ($action === 'clod_debug_clear') {
        chan_debug_clear();
        flash('Диагностический журнал очищен');
        form_saved('clod');
    }

    if ($action === 'clod_rotate') {
        flash(chan_rotate() ? 'Ключ прослойки сменён, отпечаток: ' . chan_fingerprint() : 'Сменить ключ не удалось, подробности в логе');
        form_saved('clod');
    }

    if ($action === 'save_sess' && function_exists('sess_enabled')) {
        $was = sess_enabled();
        set_setting('sess_enabled', isset($_POST['sess_enabled']) ? '1' : '0');
        $ev = (int) ($_POST['sess_every'] ?? 120);
        set_setting('sess_every', (string) (in_array($ev, sess_every_opts(), true) ? $ev : 120));
        set_setting('sess_keep_days', (string) max(7, min(365, (int) ($_POST['sess_keep_days'] ?? 30))));
        set_setting('sess_win_days', (string) max(1, min(30, (int) ($_POST['sess_win_days'] ?? 1))));
        if (sess_enabled()) sess_ensure();
        flash(sess_enabled() ? ($was ? 'Настройки сессий сохранены' : 'Сбор сессий включён — планировщик начнёт опрашивать ноды') : 'Сбор сессий выключен — история остаётся');
        if (sess_enabled() && !$was) register_shutdown_function('geoip_update_after_response');
        form_saved('users');
    }

    if ($action === 'save_go' && function_exists('go_url_norm')) {
        $gu = go_url_norm((string) ($_POST['go_url'] ?? ''), $ge);
        if ($gu === null) {
            flash($ge);
        } else {
            $gchanged = $gu !== go_url_set();
            set_setting('go_url', $gu);
            set_setting('go_off', isset($_POST['go_off']) ? '1' : '0');
            if ($gchanged) { $gs = go_state(); $gs['ok'] = false; go_state_put($gs); }
            $gm = 'Настройки Go-сервиса сохранены';
            if (!go_off() && $gchanged) $gm = go_hello($ge) !== null ? 'Go-сервис отвечает' : 'Сохранено, но Go не ответил: ' . $ge;
            flash(go_off() ? 'Go-сервис не используется — всё делает PHP' : $gm);
        }
        form_saved('sysinfo');
    }

    if ($action === 'save_anom' && function_exists('sess_anom_save')) {
        set_setting('sess_nolim', (string) max(1, min(50, (int) ($_POST['sess_nolim'] ?? 3))));
        set_setting('sess_anom_keep', (string) max(7, min(30, (int) ($_POST['sess_anom_keep'] ?? 30))));
        $anBefore = json_encode(sess_anom_rules());
        $rules = sess_anom_save(json_decode((string) ($_POST['sess_anom'] ?? '[]'), true));
        // Схема изменилась — открытые события пересчитываются по последнему снимку сразу, не дожидаясь опроса.
        $later = sess_enabled() && json_encode($rules) !== $anBefore && !sess_anom_recalc();
        flash($rules ? ('Схема аномалий сохранена' . ($later ? ' — сейчас идёт опрос, события пересчитаются в нём' : '')) : 'Схема пуста — аномалии не отслеживаются');
        form_saved('users');
    }

    if ($action === 'cron_secret_rotate' && function_exists('cron_secret_rotate')) {
        cron_secret_rotate();
        flash('Секрет планировщика сменён — замените строку cron');
        form_saved('sysinfo');
    }

    if ($action === 'clod_reindex') {
        $ok = chan_index_rebuild(true);
        $ci = chan_index_info();
        flash($ok ? 'Индекс меток пересобран: ' . (int) $ci['count'] . ' подписок' : 'Пересобрать индекс не удалось — проверьте URL панели и API-токен');
        form_saved('clod');
    }

    if ($action === 'clod_hard') {
        chan_hard_set((string) ($_POST['short'] ?? ''), ($_POST['on'] ?? '0') === '1');
        flash(($_POST['on'] ?? '0') === '1' ? 'Жёсткий режим включён' : 'Жёсткий режим выключен');
        form_saved('clod');
    }

    if ($action === 'save_app') {
        set_setting('app_enabled', isset($_POST['app_enabled']) ? '1' : '0');
        set_setting('app_ev_wait_max', (string) max(25, min(290, (int) ($_POST['app_ev_wait_max'] ?? 280))));
        set_setting('app_ev_slots', (string) max(1, min(32, (int) ($_POST['app_ev_slots'] ?? 2))));
        if (!isset($_POST['app_enabled'])) set_setting('app_only', '0');
        flash(isset($_POST['app_enabled']) ? 'Приложение включено' : 'Приложение выключено');
        form_saved('app');
    }

    if ($action === 'save_app_only') {
        $ao = isset($_POST['app_only']) && app_enabled() && app_dev_count() > 0;
        set_setting('app_only', $ao ? '1' : '0');
        flash($ao ? 'Админка открывается только из приложения' : 'Админка снова открывается в браузере');
        form_saved('app');
    }

    if ($action === 'app_dev_drop') {
        flash(app_dev_drop((string) ($_POST['did'] ?? '')) ? 'Телефон отключён' : 'Отключить не удалось');
        form_saved('app');
    }

    if ($action === 'app_rotate') {
        flash(app_rotate() ? 'Ключ сменён, отпечаток: ' . app_fingerprint() : 'Сменить ключ не удалось, подробности в логе');
        form_saved('app');
    }

    if ($action === 'save_hwid') {
        $split = fn($v) => array_values(array_filter(array_map('trim', explode("\n", str_replace("\r", '', (string) $v))), fn($s) => $s !== ''));
        set_setting('blocked_remarks', json_encode($split($_POST['blocked_remarks'] ?? ''), JSON_UNESCAPED_UNICODE));
        flash('Настройки HWID-блокировки сохранены');
        form_saved('hwid');
    }

    if ($action === 'save_grace') {
        set_setting('grace_squad_enabled', isset($_POST['grace_squad_enabled']) ? '1' : '0');
        set_setting('grace_watch', isset($_POST['grace_watch']) && !isset($_POST['grace_squad_enabled']) ? '1' : '0');
        // Поля сквада нет, когда панель не отдала список: выбранный остаётся.
        if (isset($_POST['grace_squad_uuid'])) set_setting('grace_squad_uuid', trim((string) $_POST['grace_squad_uuid']));
        $gb = (float) str_replace(',', '.', (string) ($_POST['grace_traffic_gb'] ?? '0'));
        set_setting('grace_traffic_bytes', (string) (int) round(max(0, $gb) * 1073741824));
        $strat = (string) ($_POST['grace_traffic_strategy'] ?? 'NO_RESET');
        set_setting('grace_traffic_strategy', in_array($strat, ['NO_RESET', 'DAY', 'WEEK', 'MONTH', 'MONTH_ROLLING'], true) ? $strat : 'NO_RESET');
        set_setting('grace_reset_traffic_exit', isset($_POST['grace_reset_traffic_exit']) ? '1' : '0');
        $gh = trim((string) ($_POST['grace_hwid_limit'] ?? ''));
        set_setting('grace_hwid_limit', $gh === '' ? '' : (string) max(0, (int) $gh));
        set_setting('grace_days', ($_POST['grace_days'] ?? '') === '' ? '' : (string) max(0, (int) $_POST['grace_days']));
        set_setting('grace_external_enabled', isset($_POST['grace_external_enabled']) ? '1' : '0');
        if (isset($_POST['grace_external_squad_uuid'])) set_setting('grace_external_squad_uuid', trim((string) $_POST['grace_external_squad_uuid']));
        set_setting('grace_announce', grace_announce_normalize($_POST['grace_announce'] ?? ''));
        flash('Настройки грейс-сквада сохранены');
        form_saved('subst');
    }

    if ($action === 'grace_refresh_refs') {
        $r = grace_refresh_refs();
        if ($r['error'] !== '') {
            flash('Не удалось обновить идентификаторы: ' . $r['error']);
        } elseif ($r['total'] === 0) {
            flash('В грейсе сейчас никого — обновлять нечего');
        } else {
            flash('Идентификаторы: обновлено ' . $r['updated'] . ' из ' . $r['total']
                . ', без изменений ' . $r['same']
                . ($r['missing'] > 0 ? ', не найдено в панели ' . $r['missing'] : '')
                . (($r['errors'] ?? 0) > 0 ? ', панель не ответила по ' . $r['errors'] . ' (' . $r['error_net'] . ') — эти записи не проверены' : '')
                . ($r['left'] > 0 ? '. Осталось ' . $r['left'] . ' — нажмите ещё раз' : ''));
        }
        form_saved('subst');
    }

    if ($action === 'admin_gate') {
        $op = (string) ($_POST['op'] ?? '');
        if ($op === 'off') { set_setting('admin_gate_key', ''); flash('Секретная ссылка выключена: /admin/ открывается по обычному адресу.'); }
        else {
            $key = admin_gate_new();
            admin_gate_setcookie($key);
            flash(($op === 'new' ? 'Ссылка перевыпущена — старая больше не работает, скопируйте новую: ' : 'Вход по секретной ссылке включён, без неё /admin/ показывает приманку. Ссылка: ') . admin_gate_link());
            // Через ?<имя> — если новая кука не прижилась, вместо молчаливой приманки будет страница с подсказкой.
            if (empty($_POST['xhr'])) { header('Location: index.php?tab=connection&' . explode('=', $key, 2)[0]); exit(); }
        }
        form_saved('connection');
    }

    if ($action === 'save_connection') {
        $cn_old = [remnawave_url(), remnawave_token()];
        set_setting('target_domain', trim($_POST['target_domain'] ?? ''));
        set_setting('mirror_domain', trim($_POST['mirror_domain'] ?? ''));
        set_setting('remnawave_url', rtrim(trim($_POST['remnawave_url'] ?? ''), '/'));
        set_setting('remnawave_cookie', trim($_POST['remnawave_cookie'] ?? ''));
        set_setting('remnawave_xapikey', trim($_POST['remnawave_xapikey'] ?? ''));
        if (($_POST['remnawave_api_key'] ?? '') !== '') set_setting('remnawave_api_key', trim($_POST['remnawave_api_key']));
        if ([remnawave_url(), remnawave_token()] !== $cn_old) { set_setting('tokscopes_json', ''); panel_snapshots_drop(); }
        if (($_POST['webhook_secret'] ?? '') !== '')   set_setting('webhook_secret', trim($_POST['webhook_secret']));
        set_setting('trust_header_expire', isset($_POST['trust_header_expire']) ? '1' : '0');
        set_setting('tls_verify', isset($_POST['tls_verify']) ? '1' : '0');
        set_setting('proxy_timeout', (string) max(5, (int) ($_POST['proxy_timeout'] ?? 30)));
        set_setting('sub_source', ($_POST['sub_source'] ?? 'mirror') === 'panel' ? 'panel' : 'mirror');
        set_setting('subpage_external_url', rtrim(trim($_POST['subpage_external_url'] ?? ''), '/'));
        set_setting('mask_notfound', isset($_POST['mask_notfound']) ? '1' : '0');
        set_setting('subpage_mirror', isset($_POST['subpage_mirror']) ? '1' : '0');
        set_setting('sub_link_apisub', isset($_POST['sub_link_apisub']) ? '1' : '0');
        set_setting('sub_prefix_enabled', isset($_POST['sub_prefix_enabled']) ? '1' : '0');
        set_setting('sub_prefix', trim((string) ($_POST['sub_prefix'] ?? ''), "/ \t\r\n"));
        set_setting('sub_link_prefix', isset($_POST['sub_link_prefix']) ? '1' : '0');
        set_setting('ua_hwid_parse', isset($_POST['ua_hwid_parse']) ? '1' : '0');
        $ua_keys = [];
        foreach ((array) ($_POST['ua_hwid_keys'] ?? []) as $uk) {
            $uk = strtolower(trim((string) $uk));
            if (in_array($uk, ua_hwid_keys_all(), true) && !in_array($uk, $ua_keys, true)) $ua_keys[] = $uk;
        }
        set_setting('ua_hwid_keys', json_encode($ua_keys ?: ['x-hwid'], JSON_UNESCAPED_SLASHES));
        flash('Настройки подключения сохранены');
        form_saved('connection');
    }

    if ($action === 'save_branding') {
        set_setting('service_name', trim($_POST['service_name'] ?? ''));
        set_setting('service_logo_url', trim($_POST['service_logo_url'] ?? ''));
        $be = '';
        brand_refresh($be);
        flash($be !== '' ? ('Брендинг сохранён. API панели: ' . $be) : 'Брендинг сохранён и обновлён');
        form_saved('branding');
    }

    if ($action === 'save_forward') {
        set_setting('forward_enabled', isset($_POST['forward_enabled']) ? '1' : '0');
        set_setting('forward_timeout', (string) max(2, (int) ($_POST['forward_timeout'] ?? 8)));
        $arr   = json_decode((string) ($_POST['forward_targets_json'] ?? '[]'), true);
        $clean = [];
        if (is_array($arr)) {
            foreach ($arr as $t) {
                if (!is_array($t)) continue;
                $url = trim((string) ($t['url'] ?? ''));
                if ($url === '') continue;
                $clean[] = [
                    'name'    => trim((string) ($t['name'] ?? '')),
                    'url'     => $url,
                    'secret'  => (string) ($t['secret'] ?? ''),
                    'enabled' => !empty($t['enabled']),
                ];
            }
        }
        set_setting('forward_targets', json_encode($clean, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
        ensure_forward_log();
        flash('Настройки раздвоения сохранены');
        form_saved('webhooks');
    }

    if ($action === 'clear_fwdlog') {
        if ($pdo = db()) { try { $pdo->exec('DELETE FROM forward_log'); } catch (Throwable $e) {} flash('Лог пересылки очищен'); }
        header('Location: index.php?tab=fwdlog'); exit();
    }

    if ($action === 'update_switch_branch') {
        $br = trim($_POST['branch'] ?? '');
        flash(update_set_branch($br, $e) ? ('Ветка обновлений переключена на ' . $br) : ('Ошибка: ' . $e));
        header('Location: index.php?tab=update'); exit();
    }

    if ($action === 'update_check') {
        $e = '';
        $r = update_refresh($e);
        flash($r !== null ? 'Проверка обновлений выполнена' : ('Ошибка проверки: ' . ($e !== '' ? $e : 'нет связи с GitHub')));
        header('Location: index.php?tab=update'); exit();
    }

    if ($action === 'update_set_current') {
        $e = '';
        flash(update_set_current($e) ? 'Текущая версия отмечена базовым коммитом' : ('Ошибка: ' . $e));
        header('Location: index.php?tab=update'); exit();
    }

    if ($action === 'update_apply') {
        $e = ''; $log = [];
        $ok = update_apply($log, $e);
        set_setting('update_last_log', json_encode($log, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
        flash($ok ? ('Обновление применено, файлов: ' . count($log)) : ('Обновление не выполнено: ' . $e));
        header('Location: index.php?tab=update'); exit();
    }

    if ($action === 'update_rollback') {
        $e = ''; $log = [];
        $ok = update_rollback($log, $e);
        set_setting('update_last_log', json_encode($log, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
        flash($ok ? ('Откат выполнен, файлов: ' . count($log)) : ('Откат не выполнен: ' . $e));
        header('Location: index.php?tab=update'); exit();
    }

    if ($action === 'add_override') {
        $mt = $_POST['match_type'] === 'hwid' ? 'hwid' : 'shortuuid';
        $mv = trim($_POST['match_value'] ?? '');
        $rs = $_POST['reason'] === 'blocked' ? 'blocked' : 'expired';
        $note = trim($_POST['note'] ?? '');
        if (mb_strlen($mv) > 191) flash('Не добавлен: значение длиннее 191 символа');
        elseif ($mv !== '') flash(upsert_override($mt, $mv, $rs, 'manual', null, $note !== '' ? $note : 'manual') ? 'Оверрайд добавлен' : 'Не получилось сохранить оверрайд');
        header('Location: index.php?tab=overrides'); exit();
    }

    if ($action === 'del_override') {
        $id = (int) ($_POST['id'] ?? 0);
        if ($id && ($pdo = db())) { $pdo->prepare('DELETE FROM overrides WHERE id = ?')->execute([$id]); flash('Оверрайд удалён'); }
        header('Location: index.php?tab=overrides'); exit();
    }

    if ($action === 'save_clientver') {
        set_setting('clientver_enabled', empty($_POST['cv_enabled']) ? '0' : '1');
        $cv_in = is_array($_POST['cv_k'] ?? null) ? $_POST['cv_k'] : [];
        $cv_s = fn($v, $d = '') => is_scalar($v) ? (string) $v : $d;
        $cv_new = [];
        foreach ($cv_in as $cv_i => $cv_k) {
            $cv_new[] = [
                'k'   => $cv_s($cv_k),
                'n'   => $cv_s($_POST['cv_n'][$cv_i] ?? ''),
                'os'  => $cv_s($_POST['cv_os'][$cv_i] ?? ''),
                'src' => $cv_s($_POST['cv_src'][$cv_i] ?? 'man', 'man'),
                'ref' => $cv_s($_POST['cv_ref'][$cv_i] ?? ''),
                'how' => $cv_s($_POST['cv_how'][$cv_i] ?? 'latest', 'latest'),
                'cmp' => $cv_s($_POST['cv_cmp'][$cv_i] ?? 'auto', 'auto'),
                'man' => $cv_s($_POST['cv_man'][$cv_i] ?? ''),
                'on'  => empty($_POST['cv_on'][$cv_i]) ? 0 : 1,
            ];
        }
        flash('Каталог версий сохранён, строк: ' . clientver_save_catalog($cv_new));
        header('Location: index.php?tab=reqlog&view=clients'); exit();
    }

    if ($action === 'clientver_refresh') {
        [$cv_ok, $cv_bad, $cv_left] = clientver_refresh_all();
        $cv_msg = 'Проверено источников: ' . $cv_ok;
        if ($cv_bad)  $cv_msg .= ', с ошибкой: ' . $cv_bad;
        if ($cv_left) $cv_msg .= '. Осталось на следующий раз: ' . $cv_left . ' — проверка прервана по времени';
        flash($cv_msg);
        header('Location: index.php?tab=reqlog&view=clients'); exit();
    }

    if ($action === 'clientver_reset') {
        clientver_reset_catalog();
        flash('Каталог версий возвращён к встроенному');
        header('Location: index.php?tab=reqlog&view=clients'); exit();
    }

    if ($action === 'clear_reqlog') {
        if ($pdo = db()) { $pdo->exec('DELETE FROM request_log'); flash('Лог запросов очищен'); }
        header('Location: index.php?tab=reqlog'); exit();
    }

    if ($action === 'junk_exclude') {
        $pth = (string) ($_POST['path'] ?? '');
        if ($pth !== '') { junk_whitelist_add($pth); junk_forget($pth); flash('Путь исключён из мусорных — теперь обрабатывается как обычная подписка'); }
        header('Location: index.php?tab=reqlog' . (($_POST['ret'] ?? '') === 'junk' ? '&view=junk#paths' : '')); exit();
    }

    if ($action === 'junk_rule_add') {
        $ttl = (int) ($_POST['ttl'] ?? 0);
        $e = '';
        $ok = junk_rule_add((string) ($_POST['kind'] ?? ''), (string) ($_POST['val'] ?? ''), (string) ($_POST['resp'] ?? ''), (string) ($_POST['mode'] ?? ''), in_array($ttl, [3600, 86400], true) ? $ttl : 0, $e);
        flash($ok ? 'Правило добавлено' : 'Правило не добавлено: ' . $e);
        header('Location: index.php?tab=reqlog&view=junk#' . preg_replace('~[^a-z]~', '', (string) ($_POST['ret'] ?? 'rules'))); exit();
    }

    if ($action === 'junk_rule_mode' || $action === 'junk_rule_del') {
        $action === 'junk_rule_mode' ? junk_rule_mode((int) ($_POST['id'] ?? 0)) : junk_rule_del((int) ($_POST['id'] ?? 0));
        flash($action === 'junk_rule_mode' ? 'Режим правила изменён' : 'Правило удалено');
        header('Location: index.php?tab=reqlog&view=junk#rules'); exit();
    }

    if ($action === 'junk_cfg') {
        foreach (['paths', 'bots'] as $jset) {
            junk_set_save($jset, !empty($_POST['set_' . $jset . '_on']), (string) ($_POST['set_' . $jset . '_mode'] ?? 'dry'), (string) ($_POST['set_' . $jset . '_resp'] ?? 'copy404'));
        }
        set_setting('junk_protect_live', empty($_POST['protect_live']) ? '0' : '1');
        flash('Настройки мусора сохранены');
        form_saved('reqlog&view=junk#rules');
    }

    if ($action === 'junk_clear') {
        junk_clear_stats();
        flash('Статистика мусора очищена');
        header('Location: index.php?tab=reqlog&view=junk'); exit();
    }

    if ($action === 'junk_include') {
        $pth = (string) ($_POST['path'] ?? '');
        if ($pth !== '') { junk_whitelist_del($pth); flash('Путь возвращён в мусорные'); }
        header('Location: index.php?tab=reqlog'); exit();
    }

    if ($action === 'clear_peaks') {
        ensure_metrics_tables();
        if ($pdo = db()) { try { $pdo->exec('DELETE FROM metrics_peak'); } catch (Throwable $e) {} flash('Лог пиков нагрузки очищен'); }
        header('Location: index.php?tab=sysinfo'); exit();
    }

    if ($action === 'save_junk_cfg') {
        set_setting('junk_short_len', empty($_POST['junk_short_len']) ? '0' : '1');
        set_setting('reqlog_log_pages', empty($_POST['reqlog_log_pages']) ? '0' : '1');
        flash('Настройки лога сохранены');
        form_saved('reqlog');
    }

    if ($action === 'save_reqlog_refresh') {
        if (isset($_POST['reqlog_refresh']) && in_array((int) $_POST['reqlog_refresh'], reqlog_refresh_options(), true)) set_setting('reqlog_refresh', (string) (int) $_POST['reqlog_refresh']);
        flash('Автообновление: ' . ((int) setting('reqlog_refresh', '60') === 0 ? 'при открытии' : 'каждые ' . reqlog_refresh_secs() . ' с'));
        form_saved('reqlog');
    }

    if ($action === 'save_nav_hidden') {
        $nh_old = nav_hidden_get();
        $nh_ok  = fn($k) => is_string($k) && preg_match('/^[a-z_]{1,32}$/', $k);
        $nh_new = [];
        foreach (['g', 't'] as $f) {
            $all = array_filter(is_array($_POST['nk_' . $f] ?? null) ? $_POST['nk_' . $f] : [], $nh_ok);
            $vis = array_filter(is_array($_POST['nv_' . $f] ?? null) ? $_POST['nv_' . $f] : [], $nh_ok);
            $keep = array_diff(array_keys($nh_old[$f]), $all);
            $nh_new[$f] = array_slice(array_values(array_unique(array_merge($keep, array_diff($all, $vis)))), 0, 64);
        }
        set_setting('nav_hidden', json_encode($nh_new));
        flash('Меню обновлено');
        if (!empty($_POST['xhr'])) form_saved('sysinfo');
        header('Location: index.php?tab=sysinfo&seg=custom'); exit();
    }

    if ($action === 'save_metrics_cfg') {
        $f = (float) str_replace(',', '.', (string) ($_POST['metrics_peak_factor'] ?? '3'));
        set_setting('metrics_peak_factor', (string) ($f >= 1.5 ? $f : 3));
        set_setting('metrics_peak_floor', (string) max(5, (int) ($_POST['metrics_peak_floor'] ?? 30)));
        flash('Пороги детектора пиков сохранены');
        form_saved('sysinfo');
    }

    if ($action === 'gc_purge') {
        $gc_days = (int) ($_POST['gc_days'] ?? 0);
        if (!in_array($gc_days, gc_periods(), true)) $gc_days = 0;
        $gc_sel  = is_array($_POST['gc_t'] ?? null) ? $_POST['gc_t'] : [];
        $gc_all  = gc_tables();
        $gc_done = 0; $gc_left = 0; $gc_any = false;
        @set_time_limit(60);
        $gc_t0 = microtime(true);
        foreach ($gc_sel as $gc_name) {
            $gc_name = (string) $gc_name;
            if (!isset($gc_all[$gc_name])) continue;
            $gc_any = true;
            $gc_budget = 15.0 - (microtime(true) - $gc_t0);
            if ($gc_budget > 0) $gc_done += gc_purge($gc_name, $gc_days, $gc_budget);
            $gc_left += (int) gc_count($gc_name, $gc_days);
        }
        if (!$gc_any) flash('Не выбрано ни одной таблицы');
        elseif ($gc_left > 0) flash('Удалено строк: ' . $gc_done . '. Осталось ' . $gc_left . ' — нажмите «Очистить» ещё раз');
        else flash('Удалено строк: ' . $gc_done . '. Больше удалять нечего');
        header('Location: index.php?tab=migrate'); exit();
    }

    if ($action === 'bk_delete' && function_exists('backup_path')) {
        $bk_path = backup_path(is_string($_POST['name'] ?? null) ? $_POST['name'] : '');
        flash($bk_path !== '' && @unlink($bk_path) ? 'Бэкап удалён' : 'Не удалось удалить файл');
        header('Location: index.php?tab=backup'); exit();
    }

    if ($action === 'save_backup_auto' && function_exists('backup_auto_hours')) {
        $bk_was = backup_auto_on();
        $bk_h0 = backup_auto_hours();
        $bk_on = isset($_POST['backup_auto']);
        set_setting('backup_auto', $bk_on ? '1' : '0');
        // Пустое поле — не «1»: иначе стёртое «Сколько хранить» удалило бы все бэкапы по расписанию, кроме одного.
        $bk_num = static function ($k) { $v = is_string($_POST[$k] ?? null) ? trim($_POST[$k]) : ''; return preg_match('~^[0-9]{1,6}$~', $v) ? (int) $v : null; };
        if (($bk_v = $bk_num('backup_auto_hours')) !== null) set_setting('backup_auto_hours', (string) max(1, min(24, $bk_v)));
        if (($bk_v = $bk_num('backup_auto_keep')) !== null) set_setting('backup_auto_keep', (string) max(1, min(200, $bk_v)));
        $bk_h = backup_auto_hours();
        $bk_soon = function_exists('cron_alive') && cron_alive() ? ' — первый бэкап в течение минуты' : '';
        if ($bk_on && (!$bk_was || $bk_h !== $bk_h0) && function_exists('cron_kick')) cron_kick('backup');
        if ($bk_on && !$bk_was) flash('Бэкап по расписанию включён' . $bk_soon);
        elseif (!$bk_on && $bk_was) flash('Бэкап по расписанию выключен');
        elseif ($bk_on && $bk_h !== $bk_h0) flash('Бэкап каждые ' . $bk_h . ' ч' . ($bk_soon !== '' ? ' — следующий в течение минуты' : ''));
        else flash('Сохранено');
        form_saved('backup');
    }

    if ($action === 'save_backup_pass') {
        if (!empty($_POST['del'])) {
            set_setting('backup_auto_pass', '');
            $bk_tgoff = setting('backup_tg', '0') === '1';
            if ($bk_tgoff) { set_setting('backup_tg', '0'); set_setting('backup_tg_q', ''); }
            flash('Пароль для бэкапов по расписанию удалён' . ($bk_tgoff ? ', отправка в Telegram выключена' : ''));
        }
        elseif (is_string($_POST['backup_auto_pass'] ?? null) && $_POST['backup_auto_pass'] !== '' && function_exists('backup_crypto_ok') && backup_crypto_ok()) { set_setting('backup_auto_pass', $_POST['backup_auto_pass']); flash('Пароль для бэкапов по расписанию сохранён'); }
        header('Location: index.php?tab=backup'); exit();
    }

    if ($action === 'bk_tg_check' && function_exists('backup_tg_check')) {
        $bk_tok = trim((string) (is_string($_POST['backup_tg_token'] ?? null) ? $_POST['backup_tg_token'] : ''));
        if ($bk_tok === '') $bk_tok = backup_tg_token();
        if ($bk_tok === '') { flash('Вставьте токен бота'); header('Location: index.php?tab=backup'); exit(); }
        if (!backup_tg_token_ok($bk_tok)) { flash('Это не похоже на токен бота — скопируйте его у @BotFather целиком'); header('Location: index.php?tab=backup'); exit(); }
        @set_time_limit(60);
        $bk_prev = backup_tg_chat() !== '' ? (string) setting('backup_tg_title', backup_tg_chat()) : '';
        $bk_prevId = backup_tg_chat();
        if ($bk_tok !== backup_tg_token()) {
            set_setting('backup_tg_token', $bk_tok);
            foreach (['backup_tg_chat', 'backup_tg_title', 'backup_tg_bot', 'backup_tg_uid', 'backup_tg_who', 'backup_tg_q', 'backup_tg_last'] as $bk_k) set_setting($bk_k, '');
        }
        $bk_pin0 = backup_tg_uid();
        $bk_r = backup_tg_check($bk_tok, $bk_err);
        if ($bk_r === null) flash($bk_err);
        else {
            set_setting('backup_tg_chat', $bk_r['chat']);
            set_setting('backup_tg_title', $bk_r['title']);
            set_setting('backup_tg_bot', $bk_r['bot']);
            set_setting('backup_tg_uid', $bk_r['uid']);
            set_setting('backup_tg_who', $bk_r['who']);
            flash(($bk_prevId !== '' && $bk_prevId !== $bk_r['chat']
                ? 'Чат сменён: был «' . $bk_prev . '», теперь «' . $bk_r['title'] . '». Тестовое сообщение отправлено туда'
                : 'Связь есть: тестовое сообщение отправлено в чат «' . $bk_r['title'] . '»')
                . ($bk_pin0 === '' && $bk_r['uid'] !== '' ? '. Чат закреплён за ' . $bk_r['who'] . ' — сообщения боту от других людей его не поменяют' : '')
                . ($bk_r['others'] > 0 ? '. Боту писали и другие люди — их сообщения не учтены' : ''));
        }
        header('Location: index.php?tab=backup'); exit();
    }

    if ($action === 'bk_tg_unpin' && function_exists('backup_tg_uid')) {
        foreach (['backup_tg_chat', 'backup_tg_title', 'backup_tg_uid', 'backup_tg_who', 'backup_tg_q'] as $bk_k) set_setting($bk_k, '');
        flash('Привязка сброшена, бэкапы в Telegram не отправляются. Напишите боту из нужного чата и нажмите «Проверить связь»');
        header('Location: index.php?tab=backup'); exit();
    }

    if ($action === 'save_backup_tg' && function_exists('backup_tg_ready')) {
        $bk_want = isset($_POST['backup_tg']);
        if ($bk_want && backup_auto_pass() === '') { set_setting('backup_tg', '0'); flash('Сначала задайте пароль на бэкапы по расписанию'); }
        elseif ($bk_want && !backup_tg_ready()) { set_setting('backup_tg', '0'); flash('Сначала проверьте связь с ботом'); }
        else {
            set_setting('backup_tg', $bk_want ? '1' : '0');
            if (!$bk_want) set_setting('backup_tg_q', '');
            flash($bk_want ? 'Бэкапы по расписанию будут приходить в Telegram' : 'Отправка в Telegram выключена');
        }
        form_saved('backup');
    }

    if ($action === 'gc_compact') {
        @set_time_limit(0);
        $gc_err = '';
        flash(gc_compact($gc_err) ? 'База сжата' : ('Сжать не удалось: ' . $gc_err));
        header('Location: index.php?tab=migrate'); exit();
    }

    if ($action === 'migrate_db') {
        @set_time_limit(0);
        ignore_user_abort(true);
        $to  = $_POST['to'] ?? '';
        $cur = db_driver();
        $e = '';
        if ($to === 'mysql' && $cur !== 'mysql') {
            $envdb = submw_in_docker() ? submw_env_db() : null;
            $mc = $envdb ?: [
                'driver' => 'mysql',
                'host'   => (trim($_POST['m_host'] ?? '') ?: '127.0.0.1'),
                'port'   => (int) (trim($_POST['m_port'] ?? '') ?: 3306),
                'name'   => trim($_POST['m_name'] ?? ''),
                'user'   => trim($_POST['m_user'] ?? ''),
                'pass'   => (string) ($_POST['m_pass'] ?? ''),
            ];
            if ($mc['name'] === '' || $mc['user'] === '') flash($envdb ? 'БД из compose задана не полностью (SUBMW_DB_NAME / SUBMW_DB_USER).' : 'Укажите имя БД и пользователя MySQL.');
            else flash(db_migrate(db_conf(), $mc, $e) ? 'Миграция на MySQL завершена. Прослойка переключена на MySQL.' : ('Ошибка миграции: ' . $e));
        } elseif ($to === 'sqlite' && $cur !== 'sqlite') {
            flash(db_migrate(db_conf(), ['driver' => 'sqlite', 'path' => default_db_path()], $e) ? 'Миграция на SQLite завершена. Прослойка переключена на SQLite.' : ('Ошибка миграции: ' . $e));
        } else {
            flash('Нечего мигрировать — уже на этой БД.');
        }
        header('Location: index.php?tab=migrate'); exit();
    }

    if ($action === 'save_chat_cfg') {
        set_setting('chat_enabled', isset($_POST['chat_enabled']) ? '1' : '0');
        set_setting('chat_agent_name', trim($_POST['chat_agent_name'] ?? ''));
        set_setting('chat_agent_photo', trim($_POST['chat_agent_photo'] ?? ''));
        set_setting('chat_greeting', trim($_POST['chat_greeting'] ?? ''));
        $preset = (int) ($_POST['chat_widget_preset'] ?? 1);
        set_setting('chat_widget_preset', (string) (($preset >= 1 && $preset <= 3) ? $preset : 1));
        set_setting('chat_widget_position', ($_POST['chat_widget_position'] ?? 'right') === 'left' ? 'left' : 'right');
        $color = trim($_POST['chat_widget_color'] ?? '');
        set_setting('chat_widget_color', preg_match('/^#[0-9a-fA-F]{6}$/', $color) ? $color : '#4f46e5');
        set_setting('chat_widget_text', trim($_POST['chat_widget_text'] ?? ''));
        set_setting('chat_poll_interval', (string) max(2, min(30, (int) ($_POST['chat_poll_interval'] ?? 4))));
        set_setting('chat_tg_enabled', isset($_POST['chat_tg_enabled']) ? '1' : '0');
        if (($_POST['chat_tg_bot_token'] ?? '') !== '') set_setting('chat_tg_bot_token', trim($_POST['chat_tg_bot_token']));
        set_setting('chat_tg_chat_id', trim($_POST['chat_tg_chat_id'] ?? ''));
        set_setting('chat_tg_api_base', rtrim(trim($_POST['chat_tg_api_base'] ?? ''), '/'));
        $hook_base = rtrim(preg_replace('~/chat\.php.*$~is', '', trim($_POST['chat_tg_hook_base'] ?? '')), '/');
        if ($hook_base !== '' && !preg_match('~^[a-z][a-z0-9+.-]*://~i', $hook_base)) $hook_base = 'https://' . $hook_base;
        $hook_bad = $hook_base !== '' && !preg_match('~^https://[^/\s?#]+(/[^\s?#]*)?$~i', $hook_base);
        if (!$hook_bad) set_setting('chat_tg_hook_base', $hook_base);
        set_setting('chat_webhook_enabled', isset($_POST['chat_webhook_enabled']) ? '1' : '0');
        set_setting('chat_webhook_url', trim($_POST['chat_webhook_url'] ?? ''));
        if (($_POST['chat_webhook_secret'] ?? '') !== '') set_setting('chat_webhook_secret', trim($_POST['chat_webhook_secret']));
        if (isset($_POST['chat_photo_days'])) {
            set_setting('chat_photo', isset($_POST['chat_photo']) ? '1' : '0');
            set_setting('chat_photo_days', (string) max(0, min(3650, (int) $_POST['chat_photo_days'])));
        }
        $msg = 'Настройки чата сохранены';
        if ($hook_bad) $msg .= ' · адрес для вебхука бота не сохранён: нужен вид https://домен — оставлен прежний';
        if (isset($_POST['chat_embed_sites'])) {
            set_setting('chat_embed_enabled', isset($_POST['chat_embed_enabled']) ? '1' : '0');
            set_setting('chat_embed_design', in_array($_POST['chat_embed_design'] ?? '', chat_embed_designs(), true) ? $_POST['chat_embed_design'] : 'rw');
            set_setting('chat_embed_autoopen', (string) max(0, min(60, (int) ($_POST['chat_embed_autoopen'] ?? 2))));
            set_setting('chat_subpage', isset($_POST['chat_subpage']) ? '1' : '0');
            set_setting('chat_subpage_design', in_array($_POST['chat_subpage_design'] ?? '', chat_embed_designs(), true) ? $_POST['chat_subpage_design'] : 'rw');
            [$es_ok, $es_bad] = chat_embed_parse_sites($_POST['chat_embed_sites']);
            set_setting('chat_embed_sites', implode("\n", $es_ok));
            if ($es_bad) $msg .= ' · не похоже на адрес сайта, пропущено: ' . implode(', ', $es_bad);
        }
        if (chat_tg_enabled() && chat_tg_chat_id() === '') $msg .= ' · впишите Chat ID: без него бот ничего не пересылает и не принимает';
        if (chat_tg_enabled() && chat_tg_token() !== '') {
            [$wok, $wres, $werr] = chat_tg_set_webhook(chat_tg_webhook_url());
            $msg .= $wok ? ' · вебхук бота установлен' : (' · вебхук НЕ установлен: ' . $werr);
        }
        flash($msg);
        form_saved('chat');
    }

    if ($action === 'save_landing') {
        $lp = (int) ($_POST['landing_preset'] ?? 1);
        set_setting('landing_preset', (string) (($lp >= 1 && $lp <= 4) ? $lp : 1));
        flash('Дизайн страницы-заглушки сохранён');
        form_saved('branding');
    }

    if ($action === 'landing_regen_fp') {
        landing_fp_regenerate();
        flash('Отпечаток страницы-заглушки перегенерирован — установка стала уникальной');
        header('Location: index.php?tab=branding'); exit();
    }

    if ($action === 'landing_ack_fp') {
        set_setting('landing_fp_ack', '1');
        header('Location: index.php?tab=branding'); exit();
    }

    if ($action === 'save_squad_config') {
        $squads = array_values(array_filter(array_map('strval', (array) ($_POST['squads'] ?? [])), fn($s) => trim($s) !== ''));
        $raw   = (string) ($_POST['raw'] ?? '');
        $name  = trim($_POST['name'] ?? '');
        $grp   = trim($_POST['grp'] ?? '');
        $kind  = (($_POST['kind'] ?? 'simple') === 'wg') ? 'wg' : 'simple';
        $name  = mb_substr(squadconf_flag_label($name), 0, 191);
        $ret   = (($_POST['ret'] ?? '') === 'wg_pool') ? 'wg_pool' : 'squad_configs';
        if (!$squads || $name === '' || trim($raw) === '') {
            flash('Выберите хотя бы один сквад, укажите метку и вставьте конфиг');
        } else {
            $parsed = squadconf_parse_any($raw);
            $isWg = is_array($parsed) && in_array($parsed['type'] ?? '', ['wireguard', 'amneziawg'], true);
            if (!$parsed['ok']) {
                flash('Конфиг не распознан: ' . (implode(' ', $parsed['warnings']) ?: 'неизвестный формат'));
            } elseif ($kind === 'wg' && !$isWg) {
                flash('Это не WG/AWG — добавьте во вкладке «Доп. конфиги»');
            } elseif ($kind === 'simple' && $isWg) {
                flash('Это WG/AWG — добавляйте во вкладке «WG / AWG»');
            } else {
                squadconf_add($squads, $parsed['type'], $name, $raw, json_encode($parsed, JSON_UNESCAPED_UNICODE), $grp);
                flash('Конфиг добавлен (' . squadconf_summary($parsed) . ')');
            }
        }
        header('Location: index.php?tab=' . $ret); exit();
    }

    if ($action === 'batch_wg_config') {
        $squads = array_values(array_filter(array_map('strval', (array) ($_POST['squads'] ?? [])), fn($s) => trim($s) !== ''));
        $prefix = trim($_POST['label_prefix'] ?? '');
        $grp    = trim($_POST['grp'] ?? '');
        $items = [];
        if (!empty($_FILES['conf_files']) && is_array($_FILES['conf_files']['tmp_name'] ?? null)) {
            foreach ($_FILES['conf_files']['tmp_name'] as $i => $tmp) {
                if (!is_string($tmp) || !submw_upload_ok($tmp)) continue;
                $raw = (string) file_get_contents($tmp);
                if (trim($raw) === '') continue;
                $fn  = (string) ($_FILES['conf_files']['name'][$i] ?? '');
                $lbl = preg_replace('/\.[A-Za-z0-9]+$/', '', $fn);
                $items[] = [trim((string) $lbl), $raw];
            }
        }
        $items = array_merge($items, squadconf_batch_items((string) ($_POST['files_json'] ?? ''), (string) ($_POST['raw_batch'] ?? '')));
        if (!$squads || !$items) {
            flash('Выберите сквад и добавьте файлы или вставьте конфиги');
        } else {
            $b = squadconf_batch_rows($items, $prefix);
            $added = 0; $skipped = 0;
            foreach ($b['rows'] as $r) {
                if (!$r['ok']) { $skipped++; continue; }
                squadconf_add($squads, $r['parsed']['type'], $r['name'], $r['raw'], json_encode($r['parsed'], JSON_UNESCAPED_UNICODE), $grp);
                $added++;
            }
            flash('Добавлено WG/AWG: ' . $added . ($skipped ? (', пропущено (не WG/AWG или ошибка): ' . $skipped) : '') . ($b['cut'] ? (', не загружено сверх лимита в 200: ' . $b['cut']) : ''));
        }
        header('Location: index.php?tab=wg_pool'); exit();
    }

    if ($action === 'edit_squad_config') {
        $id     = (int) ($_POST['id'] ?? 0);
        $squads = array_values(array_filter(array_map('strval', (array) ($_POST['squads'] ?? [])), fn($s) => trim($s) !== ''));
        $raw    = (string) ($_POST['raw'] ?? '');
        $name   = trim($_POST['name'] ?? '');
        $grp    = trim($_POST['grp'] ?? '');
        if ($id <= 0 || !$squads || $name === '' || trim($raw) === '') {
            flash('Выберите хотя бы один сквад, укажите метку и конфиг');
        } else {
            $parsed = squadconf_parse_any($raw);
            if (!$parsed['ok']) {
                flash('Конфиг не распознан: ' . (implode(' ', $parsed['warnings']) ?: 'неизвестный формат'));
            } else {
                squadconf_update($id, $squads, $parsed['type'], mb_substr(squadconf_flag_label($name), 0, 191), $raw, json_encode($parsed, JSON_UNESCAPED_UNICODE), $grp);
                flash('Конфиг обновлён (' . squadconf_summary($parsed) . ')');
            }
        }
        header('Location: index.php?tab=' . ((($_POST['ret'] ?? '') === 'wg_pool') ? 'wg_pool' : 'squad_configs')); exit();
    }

    if ($action === 'del_squad_config') {
        squadconf_delete((int) ($_POST['id'] ?? 0));
        flash('Конфиг удалён');
        header('Location: index.php?tab=' . ((($_POST['ret'] ?? '') === 'wg_pool') ? 'wg_pool' : 'squad_configs')); exit();
    }

    if ($action === 'del_squad_configs') {
        $ids = array_values(array_filter(array_map('intval', explode(',', (string) ($_POST['ids'] ?? ''))), fn($i) => $i > 0));
        $n = 0;
        foreach ($ids as $id) { squadconf_delete($id); $n++; }
        flash($n ? ('Удалено конфигов: ' . $n) : 'Ничего не выбрано');
        header('Location: index.php?tab=' . ((($_POST['ret'] ?? '') === 'squad_configs') ? 'squad_configs' : 'wg_pool')); exit();
    }

    if ($action === 'pool_reset_leases') {
        $n = wglease_reset_auto();
        flash('Сброшено авто-выдач: ' . $n . '. Пул переразложится при следующем чтении подписок.');
        header('Location: index.php?tab=wg_pool'); exit();
    }

    if ($action === 'pool_free_slot') {
        $n = wglease_free((int) ($_POST['id'] ?? 0));
        flash($n ? 'Слот освобождён' : 'Слот уже свободен (или ручная привязка)');
        header('Location: index.php?tab=wg_pool'); exit();
    }

    if ($action === 'bulk_edit_param') {
        $ids = array_values(array_filter(array_map('intval', explode(',', (string) ($_POST['ids'] ?? ''))), fn($i) => $i > 0));
        $param = (string) ($_POST['param'] ?? '');
        $value = trim((string) ($_POST['value'] ?? ''));
        $map = ['mtu' => ['interface', 'MTU', 'int'], 'dns' => ['interface', 'DNS', 'str'], 'keepalive' => ['peer', 'PersistentKeepalive', 'int'], 'allowedips' => ['peer', 'AllowedIPs', 'str']];
        $n = 0;
        if (isset($map[$param]) && $ids) {
            [$sec, $key, $kind] = $map[$param];
            $val = $kind === 'int' ? ($value === '' ? '' : (string) (int) $value) : $value;
            foreach (squadconf_by_ids($ids) as $c) {
                if (!in_array((string) ($c['type'] ?? ''), ['wireguard', 'amneziawg'], true)) continue;
                $new = conf_set_param((string) $c['raw'], $sec, $key, $val);
                $pp = squadconf_parse_any($new);
                if (!is_array($pp) || empty($pp['ok'])) continue;
                squadconf_update((int) $c['id'], squadconf_squads_of($c), $pp['type'], (string) ($c['name'] ?? ''), $new, json_encode($pp, JSON_UNESCAPED_UNICODE));
                $n++;
            }
        }
        flash($n ? ('Изменён параметр у конфигов: ' . $n) : 'Ничего не изменено (проверьте параметр и выбор)');
        header('Location: index.php?tab=wg_pool'); exit();
    }

    if ($action === 'bulk_set_group') {
        $ids = array_values(array_filter(array_map('intval', explode(',', (string) ($_POST['ids'] ?? ''))), fn($i) => $i > 0));
        $grp = trim((string) ($_POST['group'] ?? ''));
        $n = $ids ? squadconf_set_group($ids, $grp) : 0;
        flash($n ? ('Группа проставлена конфигам: ' . $n . ($grp === '' ? ' (очищена)' : ' → «' . $grp . '»')) : 'Ничего не изменено (выберите конфиги)');
        header('Location: index.php?tab=wg_pool'); exit();
    }

    if ($action === 'toggle_squad_config') {
        squadconf_toggle((int) ($_POST['id'] ?? 0), ($_POST['enabled'] ?? '0') === '1');
        header('Location: index.php?tab=' . ((($_POST['ret'] ?? '') === 'wg_pool') ? 'wg_pool' : 'squad_configs')); exit();
    }

    if ($action === 'save_pool_modes') {
        $modes = is_array($_POST['pool_mode'] ?? null) ? $_POST['pool_mode'] : [];
        foreach ($modes as $sq => $m) {
            $sq = (string) $sq;
            $old_mode = wglease_mode($sq);
            wglease_set_mode($sq, (string) $m);
            if (wglease_mode($sq) !== $old_mode) wglease_clear_pool_auto($sq);
        }
        set_setting('wgpool_reclaim_days', (string) max(1, (int) ($_POST['wgpool_reclaim_days'] ?? 14)));
        flash('Режимы пула сохранены');
        form_saved('wg_pool');
    }

    if ($action === 'save_pool_noise') {
        $pool = (string) ($_POST['pool'] ?? '');
        $m = (string) ($_POST['nz_mode'] ?? 'off');
        $j = trim((string) ($_POST['nz_json'] ?? ''));
        $err = '';
        if (!wgnoise_pool_ok($pool)) $err = 'неизвестный пул';
        elseif (!in_array($m, ['off', 'fm', 'fr'], true)) $err = 'неизвестный формат';
        elseif (strlen($j) > 262144) $err = 'слишком большой текст';
        elseif ($m !== 'off' && ($nz = wgnoise_parse($m, $j, $err)) !== null) $j = wgnoise_text($m, $nz);
        elseif ($m === 'off' && strlen($j) > 8000) $j = '';
        if ($err === '') {
            set_setting('wgnoise_' . $pool, ($m === 'off' && $j === '') ? '' : json_encode(['m' => $m, 'j' => $j], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
            flash($m === 'off' ? 'Шум выключен' : 'Шум сохранён');
            form_saved('wg_pool');
        }
        if (!empty($_POST['xhr'])) { header('Content-Type: application/json; charset=utf-8'); echo json_encode(['ok' => false, 'error' => $err], JSON_UNESCAPED_UNICODE); exit(); }
        flash('Шум не сохранён: ' . $err);
        header('Location: index.php?tab=wg_pool'); exit();
    }

    if ($action === 'pool_manual_add') {
        $cid = (int) ($_POST['config_id'] ?? 0);
        $su  = trim($_POST['short_uuid'] ?? '');
        $hw  = trim($_POST['hwid'] ?? '');
        if ($cid <= 0 || $su === '') {
            flash('Выберите конфиг и пользователя');
        } else {
            [$pok, $perr] = wglease_manual_add($cid, $su, $hw);
            flash($pok ? 'Конфиг закреплён за пользователем' : ('Не удалось: ' . $perr));
        }
        header('Location: index.php?tab=' . ((($_POST['ret'] ?? '') === 'squad_configs') ? 'squad_configs' : 'wg_pool')); exit();
    }

    if ($action === 'pool_manual_del') {
        wglease_del((int) ($_POST['id'] ?? 0));
        flash('Привязка снята');
        header('Location: index.php?tab=' . ((($_POST['ret'] ?? '') === 'squad_configs') ? 'squad_configs' : 'wg_pool')); exit();
    }

    if ($action === 'save_addsub') {
        set_setting('addsub_enabled', isset($_POST['addsub_enabled']) ? '1' : '0');
        $suf = trim((string) ($_POST['addsub_username_suffix'] ?? '_addsub'));
        set_setting('addsub_username_suffix', $suf === '' ? '_addsub' : $suf);
        set_setting('addsub_cache_ttl', (string) max(30, (int) ($_POST['addsub_cache_ttl'] ?? 600)));
        set_setting('addsub_label', trim((string) ($_POST['addsub_label'] ?? '')));
        set_setting('addsub_stub_on_traffic', isset($_POST['addsub_stub_on_traffic']) ? '1' : '0');
        $sl = trim((string) ($_POST['addsub_stub_label'] ?? ''));
        set_setting('addsub_stub_label', $sl);
        set_setting('addsub_traffic_from_b', isset($_POST['addsub_traffic_from_b']) ? '1' : '0');
        set_setting('addsub_merge_xray', isset($_POST['addsub_merge_xray']) ? '1' : '0');
        set_setting('addsub_xray_swap', isset($_POST['addsub_xray_swap']) ? '1' : '0');
        set_setting('addsub_parallel_fetch', isset($_POST['addsub_parallel_fetch']) ? '1' : '0');
        flash('Настройки слияния подписок сохранены');
        form_saved('addsub');
    }

    if ($action === 'save_pagekeys') {
        $pm = (string) ($_POST['pagekeys_mode'] ?? 'off');
        set_setting('pagekeys_mode', in_array($pm, ['off', 'all', 'sel'], true) ? $pm : 'off');
        set_setting('pagekeys_panel', isset($_POST['pagekeys_panel']) ? '1' : '0');
        set_setting('pagekeys_extra', isset($_POST['pagekeys_extra']) ? '1' : '0');
        set_setting('pagekeys_addsub', isset($_POST['pagekeys_addsub']) ? '1' : '0');
        set_setting('pagekeys_addsub_labels', isset($_POST['pagekeys_addsub_labels']) ? '1' : '0');
        if (isset($_POST['pagekeys_squads_sent'])) {
            $pq = is_array($_POST['pagekeys_squads'] ?? null) ? $_POST['pagekeys_squads'] : [];
            $pq = array_values(array_unique(array_filter(array_map(fn($x) => mb_substr(trim((string) $x), 0, 64), $pq), fn($x) => $x !== '')));
            set_setting('pagekeys_squads', json_encode($pq, JSON_UNESCAPED_SLASHES));
        }
        if (array_key_exists('pagekeys_users', $_POST)) set_setting('pagekeys_users', pagekeys_users_norm($_POST['pagekeys_users']));
        flash('Настройки ключей на странице сохранены');
        form_saved('pagekeys');
    }

    if ($action === 'wg_mig_ack') {
        set_setting('wg_v3_mig_note', '');
        header('Location: index.php?tab=wg_pool'); exit();
    }

    if ($action === 'save_wg_except') {
        $ex = squadconf_wg_except_from_post(is_array($_POST['ex_ua'] ?? null) ? $_POST['ex_ua'] : [], is_array($_POST['ex_block'] ?? null) ? $_POST['ex_block'] : []);
        set_setting('wg_ua_except', json_encode($ex, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
        flash($ex ? 'Исключения сохранены' : 'Исключений нет — WG и AWG уходят по формату');
        form_saved('wg_pool');
    }

    if ($action === 'save_sqcfg_settings') {
        set_setting('squad_xray_json_inject', isset($_POST['squad_xray_json_inject']) ? '1' : '0');
        if (array_key_exists('squad_xray_tpl_name', $_POST)) {
            set_setting('squad_xray_tpl_name', mb_substr(trim((string) $_POST['squad_xray_tpl_name']), 0, 120));
            squadconf_xray_tpl_drop();
        }
        flash('Настройки доп-конфигов сохранены');
        form_saved('squad_configs');
    }
}

$tab   = $_GET['tab'] ?? 'users';
if ($tab === 'settings') $tab = 'connection';
if ($tab === 'headers' || $tab === 'rules') $tab = 'panel_rules';
if (function_exists('apistat_src')) apistat_src('admin:' . preg_replace('~[^a-z0-9_]~i', '', (string) $tab));
if (function_exists('cron_note_web_user')) cron_note_web_user();
$ux_view = ($tab === 'users' && ($_GET['view'] ?? '') === 'map' && function_exists('cmap_view') && function_exists('sess_ensure')) ? 'map' : '';
if ($tab === 'users' && ($_GET['view'] ?? '') === 'apps' && function_exists('uapps_view') && function_exists('cmap_send')) $ux_view = 'apps';
$rl_view = ($tab === 'reqlog' && in_array($_GET['view'] ?? '', ['clients', 'junk'], true)) ? (string) $_GET['view'] : '';
rules_settings_cleanup();
squadconf_migrate_v3();
update_autocheck();
$token = csrf_token();
$flash = take_flash();
$pdo   = db();
$db_ok = $pdo !== null;
if ($tab === 'reports' && $db_ok) rep_mark_seen();

$overrides = []; $ov_hidden = 0;
if (($tab === 'users' && $ux_view === '') || $tab === 'overrides') [$overrides, $ov_hidden] = overrides_list($tab === 'overrides' ? 500 : 0);
$ov_index = [];
foreach ($overrides as $o) if ($o['match_type'] === 'shortuuid') $ov_index[$o['match_value']] = $o;
$ov_expire = [];
$ov_need_exp = false;
foreach ($overrides as $o) if (($o['reason'] ?? '') === 'expired' && ($o['match_type'] ?? '') === 'shortuuid') { $ov_need_exp = true; break; }
if ($tab === 'overrides' && $ov_need_exp && remnawave_url() !== '' && remnawave_token() !== '') {
    $ov_e = '';
    foreach ((array) panel_users(20, $ov_e) as $u) {
        if (!empty($u['shortUuid']) && !empty($u['expireAt'])) {
            $ov_ts = strtotime((string) $u['expireAt']);
            if ($ov_ts !== false) $ov_expire[(string) $u['shortUuid']] = $ov_ts;
        }
    }
}

$users = []; $users_err = '';
$nolog_set = [];
if ($tab === 'users' && $ux_view === '') {
    $users_t0 = time();
    $users = remnawave_all_users($users_err);
    if ($users_err === '' && remnawave_url() !== '' && remnawave_token() !== '') {
        panel_users_feed($users, $users_t0);
        if (function_exists('grace_watch_sync')) grace_watch_sync($users);
    }
    $nolog_set = nolog_shortuuids();
}
$addsub_links = [];
if ($tab === 'users' && $ux_view === '') { foreach (addsub_map_all() as $__r) $addsub_links[(string) $__r['main_short']] = (string) $__r['add_url']; }

$reqlog = [];
$rl_over = ['total' => 0, 'prev_total' => null, 'blocked' => 0, 'blocked_users' => 0, 'errors' => 0, 'hourly' => array_fill(0, 24, 0), 'peak' => 0, 'peak_h' => 0, 'day_peak' => 0, 'day_peak_h' => 0];
$rl_ctx  = [];
$rl_f = reqlog_filters();
if ($db_ok && $tab === 'reqlog' && $rl_view === '') {
    require_once __DIR__ . '/inc/_reqlog_rows.php';
    [$rl_f, $reqlog, $rl_ctx] = reqlog_prepare();
    $rl_over = reqlog_overview();
}
$whlog = [];
$wh_user_cond = "(event LIKE 'user.%' OR short_uuid IS NOT NULL OR username IS NOT NULL)";
$wh_flt   = trim((string) ($_GET['wh_user'] ?? ''));
$wh_event = trim((string) ($_GET['wh_event'] ?? ''));
$wh_act   = trim((string) ($_GET['wh_act'] ?? ''));
$wh_sig   = (string) ($_GET['wh_sig'] ?? '');
$wh_hours = (int) ($_GET['wh_hours'] ?? 0);
if (!in_array($wh_hours, [0, 1, 24, 168], true)) $wh_hours = 0;
$wh_events = []; $wh_actions = []; $wh_total = 0; $wh_matched = 0;
if ($db_ok && ($tab === 'whlog' || $tab === 'whlog_other')) {
    $wh_scope = $tab === 'whlog' ? $wh_user_cond : "NOT $wh_user_cond";
    $wh_conds = [$wh_scope]; $wh_args = [];
    if ($wh_event !== '') { $wh_conds[] = 'event = ?'; $wh_args[] = $wh_event; }
    if ($wh_sig === '1' || $wh_sig === '0') { $wh_conds[] = 'sig_ok = ?'; $wh_args[] = (int) $wh_sig; }
    if ($wh_hours > 0) { $wh_conds[] = sql_epoch('ts') . ' >= ?'; $wh_args[] = time() - $wh_hours * 3600; }
    if ($tab === 'whlog' && $wh_act !== '') { $wh_conds[] = 'action = ?'; $wh_args[] = $wh_act; }
    if ($tab === 'whlog' && $wh_flt !== '') {
        $wh_like = '%' . strtr($wh_flt, ['!' => '!!', '%' => '!%', '_' => '!_']) . '%';
        $wh_conds[] = "(short_uuid LIKE ? ESCAPE '!' OR username LIKE ? ESCAPE '!')";
        $wh_args[] = $wh_like; $wh_args[] = $wh_like;
    }
    $wh_where = implode(' AND ', $wh_conds);
    try {
        $wh_bf_cond = "event LIKE 'user_hwid%' AND (username IS NULL OR username = '') AND short_uuid IS NOT NULL AND short_uuid <> ''";
        $wh_bf = $tab === 'whlog' ? $pdo->query("SELECT DISTINCT short_uuid FROM webhook_log WHERE $wh_bf_cond LIMIT 200")->fetchAll(PDO::FETCH_COLUMN) : [];
        if ($wh_bf) {
            $wh_nm = $pdo->prepare("SELECT username FROM webhook_log WHERE short_uuid = ? AND username IS NOT NULL AND username <> '' ORDER BY id DESC LIMIT 1");
            $wh_up = $pdo->prepare("UPDATE webhook_log SET username = ? WHERE short_uuid = ? AND (username IS NULL OR username = '')");
            $wh_miss = [];
            foreach ($wh_bf as $wh_bs) {
                $wh_bs = (string) $wh_bs;
                $wh_nm->execute([$wh_bs]);
                $wh_bn = $wh_nm->fetchColumn();
                $wh_nm->closeCursor();
                if (is_string($wh_bn) && $wh_bn !== '') $wh_up->execute([$wh_bn, $wh_bs]);
                else $wh_miss[] = $wh_bs;
            }
            foreach (array_slice($wh_miss, 0, 10) as $wh_bs) {
                $wh_be = ''; $wh_bc = 0;
                $wh_bu = remnawave_get_user_by_short($wh_bs, $wh_be, $wh_bc);
                if (is_array($wh_bu)) {
                    $wh_bn = trim((string) ($wh_bu['username'] ?? ''));
                    if ($wh_bn !== '') $wh_up->execute([$wh_bn, $wh_bs]);
                } elseif ($wh_bc < 200 || $wh_bc >= 500) {
                    break;
                }
            }
        }
        foreach ($pdo->query("SELECT event, COUNT(*) AS c FROM webhook_log WHERE $wh_scope GROUP BY event ORDER BY c DESC, event") as $r) $wh_events[(string) $r['event']] = (int) $r['c'];
        $wh_total = array_sum($wh_events);
        if ($tab === 'whlog') foreach ($pdo->query("SELECT DISTINCT action FROM webhook_log WHERE $wh_scope AND action IS NOT NULL ORDER BY action") as $r) $wh_actions[] = (string) $r['action'];
        $wh_st = $pdo->prepare("SELECT COUNT(*) FROM webhook_log WHERE $wh_where");
        $wh_st->execute($wh_args);
        $wh_matched = (int) $wh_st->fetchColumn();
        if (isset($_GET['wh_csv'])) {
            $wh_mask = isset($_GET['wh_mask']);
            $wh_st = $pdo->prepare("SELECT ts, event, short_uuid, username, status, sig_ok, action, meta FROM webhook_log WHERE $wh_where ORDER BY id DESC LIMIT 20000");
            $wh_st->execute($wh_args);
            header('Content-Type: text/csv; charset=utf-8');
            header('Content-Disposition: attachment; filename="webhook_log_' . ($tab === 'whlog' ? 'users' : 'other') . ($wh_mask ? '_anon' : '') . '_' . date('Ymd_His') . '.csv"');
            $wh_out = fopen('php://output', 'w');
            fwrite($wh_out, "\xEF\xBB\xBF");
            fputcsv($wh_out, ['ts', 'event', 'short_uuid', 'username', 'status', 'sig_ok', 'action', 'changed', 'by', 'diff', 'snapshot'], ';', '"', '\\');
            foreach ($wh_st as $r) {
                $wm = whlog_meta($r);
                $wsnap = $wm ? $wm['s'] : null;
                $wdiff = $wm ? $wm['d'] : [];
                if ($wh_mask) { $wsnap = whlog_mask_snapshot($wsnap); $wdiff = whlog_mask_diff($wdiff); }
                $wby = ($wm === null || $wm['mw'] === null) ? '' : ($wm['mw'] ? ('прослойка' . ($wm['src'] !== '' ? ' / ' . $wm['src'] : '')) : 'извне');
                fputcsv($wh_out, [
                    $r['ts'], $r['event'],
                    $wh_mask ? whlog_mask_id($r['short_uuid'], 'su') : $r['short_uuid'],
                    $wh_mask ? whlog_mask_id($r['username'], 'un') : $r['username'],
                    $r['status'], $r['sig_ok'], $r['action'],
                    $wdiff ? implode(',', array_map('whlog_field_label', array_keys($wdiff))) : '',
                    $wby,
                    $wdiff ? json_encode($wdiff, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) : '',
                    $wsnap ? json_encode($wsnap, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) : '',
                ], ';', '"', '\\');
            }
            exit();
        }
        $wh_st = $pdo->prepare("SELECT *, " . sql_epoch('ts') . " AS ts_epoch FROM webhook_log WHERE $wh_where ORDER BY id DESC LIMIT 3000");
        $wh_st->execute($wh_args);
        $whlog = $wh_st->fetchAll(PDO::FETCH_ASSOC);
    } catch (Throwable $e) { error_log('submw whlog: ' . $e->getMessage()); }
}
$fwdlog = [];
if ($db_ok && $tab === 'fwdlog') {
    ensure_forward_log();
    try { foreach ($pdo->query('SELECT *, ' . sql_epoch('ts') . ' AS ts_epoch FROM forward_log ORDER BY id DESC LIMIT 300') as $r) $fwdlog[] = $r; } catch (Throwable $e) {}
}
$chat_sessions = [];
if ($db_ok && $tab === 'chat') { $chat_sessions = chat_sessions_list(100); }

$rl_total_users = 0; $rl_today_users = 0; $rl_today_devices = 0; $rl_total_devices = 0; $rl_today_label = date('d.m.Y'); $rl_stats = [];
$junk_wl = []; $jk = null;
$rl_outdated = 0;
$cv_rows = []; $cv_builtin = []; $cv_groups = []; $cv_seen = []; $cv_checked = 0;
if ($tab === 'reqlog') {
    if ($db_ok) $rl_outdated = clientver_outdated(24);
}
if ($rl_view === 'clients') {
    require_once __DIR__ . '/inc/_reqlog_rows.php';
    clientver_firstrun();
    $cv_rows    = clientver_catalog();
    $cv_builtin = clientver_builtin();
    $cv_seen    = $db_ok ? clientver_unknown_seen(168) : [];
    $cv_checked = (int) (clientver_state()['checked_at'] ?? 0);
    $cv_cores = [
        'На ядре xray'     => ['happ', 'incy', 'v2rayng', 'v2rayn', 'streisand', 'v2box', 'hiddifynextx', 'foxray'],
        'На ядре sing-box' => ['sfa', 'sfi', 'sfm', 'sft', 'sing-box', 'nekobox', 'husi', 'exclave', 'throne', 'karing', 'hiddifynext', 'matsuri'],
        'На ядре mihomo'   => ['flclash', 'flclashx', 'clash-verge', 'clash.meta', 'clashmetaforandroid', 'clashx', 'koala-clash', 'clodclash', 'clash-meta/rabbithole'],
    ];
    $cv_groups = ['На ядре xray' => [], 'На ядре sing-box' => [], 'На ядре mihomo' => [], 'Прочие' => []];
    foreach ($cv_builtin as $cv_b) {
        $cv_g = 'Прочие';
        foreach ($cv_cores as $cv_gl => $cv_keys) { if (in_array($cv_b['k'], $cv_keys, true)) { $cv_g = $cv_gl; break; } }
        $cv_groups[$cv_g][] = $cv_b;
    }
}
if ($rl_view === 'junk') $jk = junk_view();
if ($tab === 'reqlog' && $rl_view === '') {
    $junk_wl  = junk_whitelist();
    require_once __DIR__ . '/inc/_reqlog_rows.php';
    [, , , $rl_total_users] = reqlog_prepare();
    if ($db_ok) {
        $rl_stats = reqlog_today_stats();
        $rl_today_users   = $rl_stats['today_users'];
        $rl_today_devices = $rl_stats['today_devices'];
        $rl_total_devices = $rl_stats['total_devices'];
        $rl_today_label   = $rl_stats['label'];
    }
}

$sys_info = []; $sys_db = []; $sys_load = []; $sys_series = []; $sys_peaks = [];
// Базы GeoIP для отчётов клиентов: раз в месяц, после отдачи страницы. Запрос
// клиента качает их только под php-fpm, где ответ уже ушёл; здесь — везде.
if ($tab === 'geoip' || ($tab === 'reports' && rep_enabled()) || ($tab === 'users' && $ux_view === '' && function_exists('sess_enabled') && sess_enabled())) register_shutdown_function('geoip_update_after_response');
if ($tab === 'sysinfo') {
    ensure_metrics_tables();
    $sys_info   = metrics_system_info();
    $sys_db     = metrics_db_info();
    $sys_load   = metrics_load_summary();
    $sys_series = metrics_minute_series(60);
    $sys_peaks  = metrics_recent_peaks(200);
}

$grace_list = [];
$grace_watch_err = '';
if ($db_ok && $tab === 'grace_users') {
    ensure_grace_table();
    $gr_tail = ', ' . sql_epoch('created_at') . ' AS created_epoch FROM grace_users ORDER BY grace_until DESC LIMIT 500';
    try { $grace_list = $pdo->query('SELECT short_uuid, username, grace_until, ended_ts, created_at' . $gr_tail)->fetchAll(); }
    catch (Throwable $e) { try { foreach ($pdo->query('SELECT *' . $gr_tail) as $r) $grace_list[] = $r; } catch (Throwable $e) {} }
    if (grace_watch_active()) {
        // Из своего грейса остаются только незаконченные: их тариф ещё вернёт прослойка.
        $grace_watch_err = grace_watch_refresh();
        $grace_list = array_column(array_filter($grace_list, static fn($r) => (int) ($r['ended_ts'] ?? 0) <= 0), null, 'short_uuid');
        foreach (grace_watch_rows() as $r) $grace_list[$r['short_uuid']] ??= $r + ['ended_ts' => grace_watch_live($r) ? 0 : 1,
            'created_at' => $r['since_ts'] ? date('Y-m-d H:i', (int) $r['since_ts']) : '—', 'created_epoch' => $r['since_ts']];
    }
}

$blocked_text  = implode("\n", get_blocked_remarks());
$grace_squads  = []; $grace_squads_err = '';
$ext_squads    = []; $ext_squads_err = '';
if ($tab === 'subst' && remnawave_url() !== '' && remnawave_token() !== '') {
    $grace_squads = remnawave_internal_squads($grace_squads_err);
    $ext_squads   = remnawave_external_squads($ext_squads_err);
}

$sqcfg_squads = []; $sqcfg_squads_err = ''; $sqcfg_names = [];
$sqcfg_simple = []; $sqcfg_wg = [];
$sqcfg_modes = []; $sqcfg_leases = []; $sqcfg_hwid_plat = []; $sqcfg_dupes = []; $sqcfg_reclaim_days = 14; $sqcfg_sizing = ['rows' => [], 'ts' => 0];
if ($tab === 'squad_configs' || $tab === 'wg_pool') {
    if (remnawave_url() !== '' && remnawave_token() !== '') $sqcfg_squads = remnawave_internal_squads($sqcfg_squads_err);
    foreach ($sqcfg_squads as $s) $sqcfg_names[$s['uuid']] = $s['name'];
    $sqcfg_names['__manual__'] = 'Ручная привязка';
    foreach (squadconf_all() as $c) {
        if (in_array((string) ($c['type'] ?? ''), ['wireguard', 'amneziawg'], true)) $sqcfg_wg[] = $c;
        else $sqcfg_simple[] = $c;
    }
    if ($tab === 'wg_pool') {
        $sqcfg_leases = wglease_list();
    } else {
        wglease_ensure();
        if ($db_ok) { try { $sqcfg_leases = $pdo->query('SELECT * FROM wg_lease WHERE manual = 1 ORDER BY pool_id, seen_ts DESC')->fetchAll(); } catch (Throwable $e) {} }
    }
}
if ($tab === 'wg_pool') {
    $sqcfg_reclaim_days = wglease_reclaim_days();
    foreach ($sqcfg_squads as $s) $sqcfg_modes[$s['uuid']] = wglease_mode($s['uuid']);
    $sqcfg_lease_n = [];
    foreach ($sqcfg_leases as $l) $sqcfg_lease_n[(int) $l['config_id']] = ($sqcfg_lease_n[(int) $l['config_id']] ?? 0) + 1;
    $sqcfg_hwid_plat = wglease_hwid_platforms();
    $sqcfg_dupes = array_filter($sqcfg_lease_n, fn($n) => $n > 1);
    $sqcfg_sizing = wglease_sizing_cached();
}
$addsub_list = [];
if ($tab === 'addsub') $addsub_list = addsub_map_all();
$pk_squads = []; $pk_squads_err = ''; $pk_probe = null;
if ($tab === 'pagekeys') {
    if (remnawave_url() !== '' && remnawave_token() !== '') $pk_squads = remnawave_internal_squads($pk_squads_err);
    if (pagekeys_active() && pagekeys_with_panel()) $pk_probe = pagekeys_probe();
}
$mirror        = mirror_domain();
$wh_url        = ($mirror !== '' ? ('https://' . $mirror . '/webhook.php') : '/webhook.php');

$tab_titles = ['users' => 'Пользователи', 'branding' => 'Брендинг', 'connection' => 'Подключение', 'webhooks' => 'Вебхуки', 'subst' => 'Грейс-сквад для истёкших', 'panel_rules' => 'Правила ответа панели', 'hwid' => 'HWID — заблокированные', 'overrides' => 'Оверрайды', 'hostov' => 'Подмена параметров', 'reqlog' => 'Лог запросов', 'whlog' => 'Лог вебхуков', 'whlog_other' => 'Лог вебхуков', 'fwdlog' => 'Лог пересылки', 'grace_users' => 'Грейс-юзеры', 'sysinfo' => 'О системе', 'update' => 'Обновление', 'migrate' => 'База данных', 'backup' => 'Бэкап и восстановление', 'chat' => 'Чат поддержки', 'squad_configs' => 'Доп. конфиги (простые)', 'wg_pool' => 'WG / AWG конфиги', 'addsub' => 'Слияние подписок', 'pagekeys' => 'Ключи на странице подписки', 'clod' => 'Clod Clash · Защищённый канал', 'reports' => 'Clod Clash · Статистика', 'app' => 'Приложение для Android', 'geoip' => 'Геобазы'];
$tab_title  = $tab_titles[$tab] ?? 'Админка';
// function_exists: прежний апдейтер пишет admin/index.php раньше lib/branding.php.
if ($db_ok && function_exists('brand_refresh_if_stale')) brand_refresh_if_stale();
$brand      = service_brand();
$brand_icon = $brand['logo_file'] !== '' ? $brand['logo_file'] : '';
$brand_emoji = (string) ($brand['emoji'] ?? '');
$default_logo = "data:image/svg+xml,%3Csvg%20xmlns='http://www.w3.org/2000/svg'%20viewBox='0%200%2024%2024'%20fill='%2322b8cf'%3E%3Cpath%20d='M12%202l8%203v6c0%205-3.5%208.5-8%2010-4.5-1.5-8-5-8-10V5z'/%3E%3C/svg%3E";
$emoji_favicon = ($brand_icon === '' && $brand_emoji !== '')
    ? 'data:image/svg+xml,' . rawurlencode("<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 64 64'><text x='32' y='36' font-size='50' text-anchor='middle' dominant-baseline='central'>" . $brand_emoji . "</text></svg>")
    : '';
$fav_href = $brand_icon !== '' ? $brand_icon : ($emoji_favicon !== '' ? $emoji_favicon : $default_logo);
?>
<!DOCTYPE html><html lang="ru" class="lp"><head><meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<title><?= h($brand['name']) ?> · админка</title>
<link rel="icon" href="<?= h($fav_href) ?>">
<?php
foreach (['cyrillic', 'latin'] as $f_sub) {
    echo '<link rel="preload" as="font" type="font/woff2" crossorigin href="assets/fonts/onest-'
        . $f_sub . ".woff2\">\n";
}
?>
<script>(function(){try{var t=localStorage.getItem('submw_theme');if(!t||t==='system')t=matchMedia('(prefers-color-scheme: dark)').matches?'dark':'light';document.documentElement.setAttribute('data-theme',t);}catch(e){document.documentElement.setAttribute('data-theme','dark');}})();</script>
<script>window.rwTC=function(){var c=getComputedStyle(document.documentElement).getPropertyValue('--bg').trim();if(!c)return;var m=document.querySelector('meta[name="theme-color"]');if(!m){m=document.createElement('meta');m.name='theme-color';document.head.appendChild(m);}m.content=c;};document.addEventListener('DOMContentLoaded',rwTC);</script>
<link rel="manifest" href="index.php?manifest=1" crossorigin="use-credentials">
<?php
$lp_map = [
    'users'       => ['utbl_size', 50],
    'reqlog'      => ['pg_reqlog', 25],
    'whlog'       => ['pg_whlog_user', 25],
    'whlog_other' => ['pg_whlog_other', 25],
    'fwdlog'      => ['pg_fwdlog', 25],
    'grace_users' => ['pg_grace', 25],
    'overrides'   => ['pg_overrides', 25],
    'backup'      => ['pg_backup', 25],
];
$lp_cfg = $lp_map[$tab] ?? null;
?>
<?php if ($lp_cfg): ?>
<script>(function(){var d=document.documentElement,n=<?= (int) $lp_cfg[1] ?>;
try{var v=parseInt(localStorage.getItem(<?= json_encode($lp_cfg[0]) ?>),10);if(!isNaN(v)&&v>=0&&[0,10,25,50].indexOf(v)>-1)n=v;}catch(e){}
if(n===0){d.classList.remove('lp');return;}
var st=document.createElement('style');st.textContent='html.lp tbody.lp-cap>tr:nth-child(n+'+(n+1)+'){display:none!important}';document.head.appendChild(st);
document.addEventListener('DOMContentLoaded',function(){d.classList.remove('lp');});})();</script>
<?php else: ?>
<script>document.documentElement.classList.remove('lp')</script>
<?php endif; ?>
<script src="assets/ui.js?v=<?= substr(@md5_file(__DIR__ . '/assets/ui.js') ?: '0', 0, 10) ?>"></script>
<link rel="stylesheet" href="assets/fonts.css?v=<?= substr(@md5_file(__DIR__ . '/assets/fonts.css') ?: '0', 0, 10) ?>">
<link rel="stylesheet" href="assets/admin.css?v=<?= substr(@md5_file(__DIR__ . '/assets/admin.css') ?: '0', 0, 10) ?>">
<?php // Широкие таблицы не помещаются рядом с боковым меню и на экране шире телефона — в карточки они сворачиваются раньше.
$cards_w = ['overrides' => 1240, 'whlog' => 1240, 'clod' => 1180, 'fwdlog' => 1100, 'squad_configs' => 1024, 'app' => 1024][$tab] ?? 900; ?>
<link rel="stylesheet" href="assets/cards.css?v=<?= substr(@md5_file(__DIR__ . '/assets/cards.css') ?: '0', 0, 10) ?>" media="(max-width:<?= $cards_w ?>px)">
<style>
    .qh{display:inline-flex;align-items:center;justify-content:center;width:18px;height:18px;border-radius:50%;border:1px solid var(--line);color:var(--muted);font-size:.7rem;font-weight:700;cursor:pointer;background:transparent;vertical-align:middle;margin-left:.3rem;padding:0;line-height:1}
    .qh:hover{border-color:var(--accent);color:var(--accent-text)}
    .hint{display:block;font-weight:400;color:var(--muted);font-size:.84rem;margin-top:.25rem;line-height:1.5}
    .hint code{font-size:.92em}
    .help-ov{display:none;position:fixed;inset:0;background:rgba(0,0,0,.45);z-index:140}
    .help-ov.open{display:block}
    .help-drawer{position:fixed;top:0;right:0;height:100vh;width:390px;max-width:92vw;background:var(--card);border-left:1px solid var(--line);box-shadow:var(--shadow);display:flex;flex-direction:column;transform:translateX(100%);transition:transform .2s}
    .help-ov.open .help-drawer{transform:none}
    .help-h{display:flex;align-items:center;justify-content:space-between;gap:1rem;padding:1rem 1.1rem;border-bottom:1px solid var(--line);color:var(--text-strong);font-weight:700}
    .help-b{padding:1rem 1.1rem;overflow:auto;font-size:.88rem;line-height:1.6;flex:1}
    .help-b h4{color:var(--text-strong);margin:1rem 0 .3rem;font-size:.9rem}
    .help-b p{margin:.5rem 0}
    .help-b ul{margin:.4rem 0;padding-left:1.15rem}
    .help-b li{margin:.25rem 0}
    .help-b code{background:var(--bg2);padding:.1rem .35rem;border-radius:5px;border:1px solid var(--line);font-size:.85em;overflow-wrap:break-word;word-break:normal}
    .help-b>.muted{color:var(--text);font-size:inherit}
    .help-more{margin-top:.9rem}
    @media(max-width:600px){
        .help-drawer{top:auto;bottom:0;left:0;width:100%;max-width:none;height:auto;max-height:88vh;max-height:88dvh;padding-top:0;border-left:0;border-top:1px solid var(--line);border-radius:16px 16px 0 0;transform:translateY(100%)}
        .help-b{flex:1 1 auto;min-height:0}
    }
</style>
</head><body>
<?php
$nav = [
    'users'     => ['Пользователи', '<g transform="scale(.09375)" fill="currentColor" stroke="none"><path d="M244.8,150.4a8,8,0,0,1-11.2-1.6A51.6,51.6,0,0,0,192,128a8,8,0,0,1-7.37-4.89,8,8,0,0,1,0-6.22A8,8,0,0,1,192,112a24,24,0,1,0-23.24-30,8,8,0,1,1-15.5-4A40,40,0,1,1,219,117.51a67.94,67.94,0,0,1,27.43,21.68A8,8,0,0,1,244.8,150.4ZM190.92,212a8,8,0,1,1-13.84,8,57,57,0,0,0-98.16,0,8,8,0,1,1-13.84-8,72.06,72.06,0,0,1,33.74-29.92,48,48,0,1,1,58.36,0A72.06,72.06,0,0,1,190.92,212ZM128,176a32,32,0,1,0-32-32A32,32,0,0,0,128,176ZM72,120a8,8,0,0,0-8-8A24,24,0,1,1,87.24,82a8,8,0,1,0,15.5-4A40,40,0,1,0,37,117.51,67.94,67.94,0,0,0,9.6,139.19a8,8,0,1,0,12.8,9.61A51.6,51.6,0,0,1,64,128,8,8,0,0,0,72,120Z"/></g>'],
    'branding'  => ['Брендинг', '<g transform="scale(.09375)" fill="currentColor" stroke="none"><path d="M200.77,53.89A103.27,103.27,0,0,0,128,24h-1.07A104,104,0,0,0,24,128c0,43,26.58,79.06,69.36,94.17A32,32,0,0,0,136,192a16,16,0,0,1,16-16h46.21a31.81,31.81,0,0,0,31.2-24.88,104.43,104.43,0,0,0,2.59-24A103.28,103.28,0,0,0,200.77,53.89Zm13,93.71A15.89,15.89,0,0,1,198.21,160H152a32,32,0,0,0-32,32,16,16,0,0,1-21.31,15.07C62.49,194.3,40,164,40,128a88,88,0,0,1,87.09-88h.9a88.35,88.35,0,0,1,88,87.25A88.86,88.86,0,0,1,213.81,147.6ZM140,76a12,12,0,1,1-12-12A12,12,0,0,1,140,76ZM96,100A12,12,0,1,1,84,88,12,12,0,0,1,96,100Zm0,56a12,12,0,1,1-12-12A12,12,0,0,1,96,156Zm88-56a12,12,0,1,1-12-12A12,12,0,0,1,184,100Z"/></g>'],
    'connection'=> ['Подключение', '<path d="m19 5 3-3" /> <path d="m2 22 3-3" /> <path d="M6.3 20.3a2.4 2.4 0 0 0 3.4 0L12 18l-6-6-2.3 2.3a2.4 2.4 0 0 0 0 3.4Z" /> <path d="M7.5 13.5 10 11" /> <path d="M10.5 16.5 13 14" /> <path d="m12 6 6 6 2.3-2.3a2.4 2.4 0 0 0 0-3.4l-2.6-2.6a2.4 2.4 0 0 0-3.4 0Z" />'],
    'webhooks'  => ['Настройки', '<g transform="scale(.09375)" fill="currentColor" stroke="none"><path d="M40,88H73a32,32,0,0,0,62,0h81a8,8,0,0,0,0-16H135a32,32,0,0,0-62,0H40a8,8,0,0,0,0,16Zm64-24A16,16,0,1,1,88,80,16,16,0,0,1,104,64ZM216,168H199a32,32,0,0,0-62,0H40a8,8,0,0,0,0,16h97a32,32,0,0,0,62,0h17a8,8,0,0,0,0-16Zm-48,24a16,16,0,1,1,16-16A16,16,0,0,1,168,192Z"/></g>'],
    'subst'     => ['Грейс-сквад', '<path d="M5 22h14" /> <path d="M5 2h14" /> <path d="M17 22v-4.172a2 2 0 0 0-.586-1.414L12 12l-4.414 4.414A2 2 0 0 0 7 17.828V22" /> <path d="M7 2v4.172a2 2 0 0 0 .586 1.414L12 12l4.414-4.414A2 2 0 0 0 17 6.172V2" />'],
    'panel_rules' => ['Правила панели', '<path d="m3 16 4 4 4-4" /> <path d="M7 20V4" /> <path d="M11 4h10" /> <path d="M11 8h7" /> <path d="M11 12h4" />'],
    'hwid'      => ['HWID', '<path d="M18.9 7a8 8 0 0 1 1.1 5v1a6 6 0 0 0 .8 3" /> <path d="M8 11a4 4 0 0 1 8 0v1a10 10 0 0 0 2 6" /> <path d="M12 11v2a14 14 0 0 0 2.5 8" /> <path d="M8 15a18 18 0 0 0 1.8 6" /> <path d="M4.9 19a22 22 0 0 1 -.9 -7v-1a8 8 0 0 1 12 -6.95" />'],
    'overrides' => ['Оверрайды', '<path d="M3 4a1 1 0 0 1 1 -1h4a1 1 0 0 1 1 1v4a1 1 0 0 1 -1 1h-4a1 1 0 0 1 -1 -1l0 -4" /> <path d="M15 16a1 1 0 0 1 1 -1h4a1 1 0 0 1 1 1v4a1 1 0 0 1 -1 1h-4a1 1 0 0 1 -1 -1l0 -4" /> <path d="M21 11v-3a2 2 0 0 0 -2 -2h-6l3 3m0 -6l-3 3" /> <path d="M3 13v3a2 2 0 0 0 2 2h6l-3 -3m0 6l3 -3" />'],
    'hostov'    => ['Подмена параметров', '<rect x="2" y="2" width="20" height="8" rx="2" /> <rect x="2" y="14" width="20" height="8" rx="2" /> <path d="M6 6h.01" /> <path d="M6 18h.01" />'],
    'squad_configs' => ['Доп. конфиги', '<path d="M11.35 22H6a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2h8a2.4 2.4 0 0 1 1.706.706l3.588 3.588A2.4 2.4 0 0 1 20 8v5.35" /> <path d="M14 2v5a1 1 0 0 0 1 1h5" /> <path d="M14 19h6" /> <path d="M17 16v6" />'],
    'wg_pool'   => ['WG / AWG', '<rect x="16" y="16" width="6" height="6" rx="1" /> <rect x="2" y="16" width="6" height="6" rx="1" /> <rect x="9" y="2" width="6" height="6" rx="1" /> <path d="M5 16v-3a1 1 0 0 1 1-1h12a1 1 0 0 1 1 1v3" /> <path d="M12 12V8" />'],
    'addsub'    => ['Слияние подписок', '<path d="M3 7h5l3.5 5h9.5" /> <path d="M3 17h5l3.495 -5" /> <path d="M18 15l3 -3l-3 -3" />'],
    'pagekeys'  => ['Ключи на странице', '<path d="M2.586 17.414A2 2 0 0 0 2 18.828V21a1 1 0 0 0 1 1h3a1 1 0 0 0 1-1v-1a1 1 0 0 1 1-1h1a1 1 0 0 0 1-1v-1a1 1 0 0 1 1-1h.172a2 2 0 0 0 1.414-.586l.814-.814a6.5 6.5 0 1 0-4-4z" /> <circle cx="16.5" cy="7.5" r=".5" fill="currentColor" />'],
    'geoip'     => ['Геобазы', '<circle cx="12" cy="12" r="10" /> <path d="M12 2a14.5 14.5 0 0 0 0 20 14.5 14.5 0 0 0 0-20" /> <path d="M2 12h20" />'],
    'app'       => ['Приложение', '<rect x="5" y="2" width="14" height="20" rx="2" ry="2" /> <path d="M12 18h.01" />'],
    'clod'      => ['Защищённый канал', '<circle cx="12" cy="16" r="1" /> <rect x="3" y="10" width="18" height="12" rx="2" /> <path d="M7 10V7a5 5 0 0 1 10 0v3" />'],
    'reports'   => ['Статистика', '<path d="M22 12h-4l-3 9L9 3l-3 9H2" />'],
    'reqlog'    => ['Лог запросов', '<path d="M15 12h-5" /> <path d="M15 8h-5" /> <path d="M19 17V5a2 2 0 0 0-2-2H4" /> <path d="M8 21h12a2 2 0 0 0 2-2v-1a1 1 0 0 0-1-1H11a1 1 0 0 0-1 1v1a2 2 0 1 1-4 0V5a2 2 0 1 0-4 0v2a1 1 0 0 0 1 1h3" />'],
    'whlog'       => ['Лог вебхуков', '<g transform="scale(.09375)" fill="currentColor" stroke="none"><path d="M178.16,176H111.32A48,48,0,1,1,25.6,139.19a8,8,0,0,1,12.8,9.61A31.69,31.69,0,0,0,32,168a32,32,0,0,0,64,0,8,8,0,0,1,8-8h74.16a16,16,0,1,1,0,16ZM64,184a16,16,0,0,0,14.08-23.61l35.77-58.14a8,8,0,0,0-2.62-11,32,32,0,1,1,46.1-40.06A8,8,0,1,0,172,44.79a48,48,0,1,0-75.62,55.33L64.44,152c-.15,0-.29,0-.44,0a16,16,0,0,0,0,32Zm128-64a48.18,48.18,0,0,0-18,3.49L142.08,71.6A16,16,0,1,0,128,80l.44,0,35.78,58.15a8,8,0,0,0,11,2.61A32,32,0,1,1,192,200a8,8,0,0,0,0,16,48,48,0,0,0,0-96Z"/></g>'],
    'fwdlog'    => ['Лог пересылки', '<g transform="scale(.09375)" fill="currentColor" stroke="none"><path d="M229.66,109.66l-48,48a8,8,0,0,1-11.32-11.32L204.69,112H128a88.1,88.1,0,0,0-88,88,8,8,0,0,1-16,0A104.11,104.11,0,0,1,128,96h76.69L170.34,61.66a8,8,0,0,1,11.32-11.32l48,48A8,8,0,0,1,229.66,109.66Z"/></g>'],
    'grace_users' => ['Грейс-юзеры', '<circle cx="9" cy="7" r="3"/><path d="M3 21v-1a5 5 0 0 1 5-5h2.5"/><circle cx="17" cy="16" r="4"/><path d="M17 14.4V16l1.2 1"/>'],
    'sysinfo'   => ['О системе', '<path d="M3 12a9 9 0 1 0 18 0a9 9 0 0 0 -18 0" /> <path d="M12 9h.01" /> <path d="M11 12h1v4h1" />'],
    'update'    => ['Обновление', '<path d="M12 13v8l-4-4" /> <path d="m12 21 4-4" /> <path d="M4.393 15.269A7 7 0 1 1 15.71 8h1.79a4.5 4.5 0 0 1 2.436 8.284" />'],
    'migrate'   => ['База данных', '<ellipse cx="12" cy="5" rx="9" ry="3" /> <path d="M3 5V19A9 3 0 0 0 21 19V5" /> <path d="M3 12A9 3 0 0 0 21 12" />'],
    'backup'    => ['Бэкап', '<rect width="20" height="5" x="2" y="3" rx="1" /> <path d="M4 8v11a2 2 0 0 0 2 2h2" /> <path d="M20 8v11a2 2 0 0 1-2 2h-2" /> <path d="m9 15 3-3 3 3" /> <path d="M12 12v9" />'],
    'chat'      => ['Чат поддержки', '<path d="M16 10a2 2 0 0 1-2 2H6.828a2 2 0 0 0-1.414.586l-2.202 2.202A.71.71 0 0 1 2 14.286V4a2 2 0 0 1 2-2h10a2 2 0 0 1 2 2z" /> <path d="M20 9a2 2 0 0 1 2 2v10.286a.71.71 0 0 1-1.212.502l-2.202-2.202A2 2 0 0 0 17.172 19H10a2 2 0 0 1-2-2v-1" />'],
];
?>
<?php
$upd_avail = update_available();
$wg_mig_note = json_decode((string) setting('wg_v3_mig_note', ''), true);
$wg_mig_note = is_array($wg_mig_note) ? array_values(array_filter($wg_mig_note, 'is_string')) : [];
$nav_badge = array_filter(['update' => $upd_avail ? 'Доступно обновление' : '', 'wg_pool' => $wg_mig_note ? 'Есть заметки после обновления — откройте вкладку' : '']);
$nav_sections = [
    ['l' => 'Главное',          'coll' => false, 'k' => 'main',   'items' => ['users', 'chat', 'reqlog']],
    ['l' => 'Настройки',        'coll' => true,  'k' => 'set',    'items' => ['connection', 'branding', 'geoip', 'app']],
    ['l' => 'Clod Clash',       'coll' => true,  'k' => 'clod',   'items' => ['clod', 'reports']],
    ['l' => 'Вебхуки',          'coll' => true,  'k' => 'wh',     'items' => forward_enabled() ? ['webhooks', 'fwdlog', 'whlog'] : ['webhooks', 'whlog']],
    ['l' => 'Грейс',            'coll' => true,  'k' => 'grace',  'items' => ['subst', 'grace_users']],
    ['l' => 'Доступ / подмена', 'coll' => true,  'k' => 'access', 'items' => ['panel_rules', 'hwid', 'overrides', 'hostov', 'squad_configs', 'wg_pool', 'addsub', 'pagekeys']],
    ['l' => 'Обслуживание',     'coll' => false, 'k' => 'maint',  'items' => array_merge(['sysinfo', 'update', 'migrate'], function_exists('backup_create') ? ['backup'] : [])],
];
function submw_ui_cookie() {
    static $m = null;
    if ($m !== null) return $m;
    $m = [];
    foreach (explode(';', (string) ($_COOKIE['submw_ui'] ?? '')) as $kv) {
        $kv = trim($kv); if ($kv === '') continue;
        $p = explode(':', $kv, 2); if (count($p) !== 2) continue;
        $m[$p[0]] = ($p[1] === '1');
    }
    return $m;
}
function coll_cls($key, $default_collapsed = false) {
    $m = submw_ui_cookie();
    $c = array_key_exists('c_' . $key, $m) ? $m['c_' . $key] : (bool) $default_collapsed;
    return 'coll' . ($c ? ' collapsed' : '');
}
function navacc_cls($key, $active_in) {
    if ($active_in) return 'navacc';
    $m = submw_ui_cookie();
    $closed = array_key_exists('n_' . $key, $m) ? $m['n_' . $key] : true;
    return 'navacc' . ($closed ? ' closed' : '');
}
function pager_cookie_size($store_key, $default = 25) {
    $v = (int) ($_COOKIE['pgr_' . $store_key] ?? 0);
    return in_array($v, [25, 50, 100, 200], true) ? $v : $default;
}
function nav_link($key, $it, $active, $badge = '', $grp = '', $off = false) {
    $svg = '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">' . $it[1] . '</svg>';
    $dot = $badge !== '' ? '<span class="nav-dot" role="img" aria-label="' . h($badge) . '" data-tip="' . h($badge) . '"></span>' : '';
    return '<a href="?tab=' . $key . '" class="' . ($active ? 'active' : '') . '" data-nk="' . h($key) . '" data-ng="' . h($grp) . '"' . ($off ? ' hidden' : '') . '>' . $svg . '<span>' . h($it[0]) . '</span>' . $dot . '</a>';
}
$nav_hid = nav_hidden_get();
$nav_off = [];
$nav_goff = [];
foreach ($nav_sections as $sec) {
    $vis = 0;
    foreach ($sec['items'] as $key) {
        if (isset($nav_hid['g'][$sec['k']]) || isset($nav_hid['t'][$key])) $nav_off[$key] = true;
        else $vis++;
    }
    $nav_goff[$sec['k']] = $vis === 0;
}
$nav_off_n = count($nav_off);
$nav_off_alert = array_intersect_key($nav_badge, $nav_off);
?>
<div class="rw-app">
    <aside class="rw-side">
        <div class="rw-brand"><?php if ($brand_icon !== ''): ?><img src="<?= h($brand_icon) ?>" alt=""><?php elseif ($brand_emoji !== ''): ?><span class="rw-emoji"><?= $brand_emoji ?></span><?php else: ?><img src="<?= $default_logo ?>" alt=""><?php endif; ?><b><?= h($brand['name']) ?></b></div>
        <nav class="rw-nav">
            <?php $tab_nav = $tab === 'whlog_other' ? 'whlog' : $tab;?>
            <?php foreach ($nav_sections as $sec): $sec_vis = array_values(array_filter($sec['items'], fn($k) => empty($nav_off[$k]))); $active_in = in_array($tab_nav, $sec_vis, true) || array_intersect($sec_vis, array_keys($nav_badge)); $g_attr = ' data-ng="' . h($sec['k']) . '"' . ($nav_goff[$sec['k']] ? ' hidden' : ''); ?>
                <?php if (empty($sec['coll'])): ?>
                    <div class="navgroup"<?= $g_attr ?>><?= h($sec['l']) ?></div>
                    <?php foreach ($sec['items'] as $key): ?>
                        <?= nav_link($key, $nav[$key], $tab_nav === $key, $nav_badge[$key] ?? '', $sec['k'], !empty($nav_off[$key])) ?>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div class="<?= navacc_cls($sec['k'], $active_in) ?>" data-acc="<?= h($sec['k']) ?>"<?= $g_attr ?>>
                        <button type="button" class="navacc-h" onclick="navAcc(this)">
                            <span><?= h($sec['l']) ?></span>
                            <svg width="12" height="12" class="navacc-chev" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><polyline points="6 9 12 15 18 9"/></svg>
                        </button>
                        <div class="navacc-b">
                            <?php foreach ($sec['items'] as $key): ?>
                                <?= nav_link($key, $nav[$key], $tab_nav === $key, $nav_badge[$key] ?? '', $sec['k'], !empty($nav_off[$key])) ?>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php endif; ?>
            <?php endforeach; ?>
        </nav>
        <div class="rw-foot">
            <a class="rw-out" href="?logout=1&amp;csrf=<?= h($token) ?>"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/></svg>Выйти</a>
            <div class="theme-seg" role="group" aria-label="Тема оформления">
                <button type="button" data-theme-set="light" onclick="setTheme('light')" aria-label="Светлая тема" data-tip="Светлая"><svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="4"/><path d="M12 2v2M12 20v2M4.9 4.9l1.4 1.4M17.7 17.7l1.4 1.4M2 12h2M20 12h2M4.9 19.1l1.4-1.4M17.7 6.3l1.4-1.4"/></svg><span>Свет</span></button>
                <button type="button" data-theme-set="system" onclick="setTheme('system')" aria-label="Системная тема" data-tip="Как в системе"><svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="4" width="18" height="12" rx="2"/><path d="M8 20h8M12 16v4"/></svg><span>Авто</span></button>
                <button type="button" data-theme-set="dark" onclick="setTheme('dark')" aria-label="Тёмная тема" data-tip="Тёмная"><svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 12.8A9 9 0 1 1 11.2 3a7 7 0 0 0 9.8 9.8z"/></svg><span>Тьма</span></button>
                <button type="button" data-theme-set="black" onclick="setTheme('black')" aria-label="Чёрная тема (OLED)" data-tip="Чёрная — для OLED"><svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="8" fill="currentColor" stroke="none"/></svg><span>Чёрн.</span></button>
            </div>
        </div>
    </aside>
    <script>(function(){var n=document.querySelector('.rw-nav');if(!n)return;var K='submw_navscroll',v=null,q=0,lock=1,t0=0;
try{v=sessionStorage.getItem(K);}catch(e){}
function put(){if(v==='b'){n.scrollTop=n.scrollHeight;}else if(v){n.scrollTop=parseFloat(v)||0;}else{var a=n.querySelector('a.active');if(a&&a.offsetTop+a.offsetHeight>n.clientHeight)n.scrollTop=Math.max(0,a.offsetTop-(n.clientHeight-a.offsetHeight)/2);}}
function save(){q=0;if(lock)return;try{sessionStorage.setItem(K,n.scrollTop>=n.scrollHeight-n.clientHeight-1?'b':String(n.scrollTop));}catch(e){}}
function free(){lock=0;}
put();
requestAnimationFrame(function tick(ts){if(!lock)return;put();if(!t0)t0=ts;if(ts-t0<600)requestAnimationFrame(tick);else free();});
n.addEventListener('scroll',function(){if(q)return;q=setTimeout(save,150);},{passive:true});
['wheel','pointerdown','keydown','touchstart'].forEach(function(e){window.addEventListener(e,free,{passive:true,once:true});});
window.addEventListener('pagehide',function(){lock=0;save();});})();</script>
    <main class="rw-main">
        <header class="rw-header">
            <div style="display:flex;align-items:center;gap:.7rem;min-width:0">
                <button type="button" class="navtoggle" aria-label="Меню" onclick="document.querySelector('.rw-app').classList.toggle('nav-open')">☰</button>
                <h1 class="pagetitle"><?= h($tab_title) ?></h1>
            </div>
            <div class="rw-hcontrols">
                <a class="hbtn hbtn-hid" href="?tab=sysinfo&amp;seg=custom" id="navHidBadge" data-tip="Скрыто из меню: <?= (int) $nav_off_n ?>. Нажмите, чтобы настроить" aria-label="Скрыто разделов: <?= (int) $nav_off_n ?> — открыть настройку меню"<?= $nav_off_n ? '' : ' hidden' ?>><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M10.733 5.076a10.744 10.744 0 0 1 11.205 6.575 1 1 0 0 1 0 .696 10.747 10.747 0 0 1-1.444 2.49"/><path d="M14.084 14.158a3 3 0 0 1-4.242-4.242"/><path d="M17.479 17.499a10.75 10.75 0 0 1-15.417-5.151 1 1 0 0 1 0-.696 10.75 10.75 0 0 1 4.446-5.143"/><path d="m2 2 20 20"/></svg><span class="hbtn-hid-l">Скрыто разделов:</span><b id="navHidN"><?= (int) $nav_off_n ?></b><?php if ($nav_off_alert): ?><span class="hbtn-dot"></span><?php endif; ?></a>
                <a class="hbtn" href="https://github.com/Mrvibecodic/remnawave-subscription-middleware" target="_blank" rel="noopener" data-tip="GitHub — поставьте звезду ⭐"><svg width="20" height="20" class="hbtn-star" viewBox="0 0 24 24" fill="#f5b50a" stroke="#1a1a1a" stroke-width="1.4" stroke-linejoin="round" stroke-linecap="round"><polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/></svg><span id="ghStarCount"></span></a>
<?php if (defined('DOC_URL')): ?>
                <a class="hbtn hbtn-doc" href="<?= h(DOC_URL) ?>" target="_blank" rel="noopener" data-tip="Документация" aria-label="Документация"><svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 7v14"/><path d="M3 18a1 1 0 0 1-1-1V4a1 1 0 0 1 1-1h5a4 4 0 0 1 4 4 4 4 0 0 1 4-4h5a1 1 0 0 1 1 1v13a1 1 0 0 1-1 1h-6a3 3 0 0 0-3 3 3 3 0 0 0-3-3z"/></svg></a>
<?php endif; ?>
                <svg class="tgb-defs" width="0" height="0" aria-hidden="true" focusable="false"><defs><linearGradient id="tgbU" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#fff7d6"/><stop offset=".28" stop-color="#ffd85e"/><stop offset=".62" stop-color="#e9a91c"/><stop offset="1" stop-color="#9a6206"/></linearGradient><linearGradient id="tgbS" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#d79a16"/><stop offset="1" stop-color="#5e3b02"/></linearGradient><linearGradient id="tgbC" x1="0" y1="0" x2="1" y2="0"><stop offset="0" stop-color="#ffe9a0"/><stop offset="1" stop-color="#c88a10"/></linearGradient><linearGradient id="tgbH" x1="0" y1="0" x2="1" y2="0"><stop offset="0" stop-color="#fff" stop-opacity="0"/><stop offset=".5" stop-color="#fff" stop-opacity=".75"/><stop offset="1" stop-color="#fff" stop-opacity="0"/></linearGradient><radialGradient id="tgbA"><stop offset="0" stop-color="#ffd24a" stop-opacity=".75"/><stop offset=".55" stop-color="#ffb81f" stop-opacity=".22"/><stop offset="1" stop-color="#ffb81f" stop-opacity="0"/></radialGradient><filter id="tgbF" x="-50%" y="-50%" width="200%" height="200%"><feGaussianBlur stdDeviation="2.4"/></filter><path id="tgbSp" d="M0-6C.5-1.2 1.2-.5 6 0 1.2.5.5 1.2 0 6-.5 1.2-1.2.5-6 0-1.2-.5-.5-1.2 0-6Z"/><symbol id="tgbSil" overflow="visible" viewBox="0 0 64 64"><path d="M15 5.5h19.5l1.4 2.3.6 21.2c.2 2.5 1.2 4.5 3.7 5.5l10 3.6c6 1.6 9 5 9.3 9.9H62v5.5c0 1.7-1.3 3-3 3H9.5C8.6 56.5 8 56 8 55V49c0-.6.4-1 1-1h2c0-4 1.5-10 1.5-18L13 8.2Z"/></symbol><symbol id="tgbBoot" overflow="visible" viewBox="0 0 64 64"><g stroke="#5c3a02" stroke-width="1.1" stroke-linejoin="round" stroke-linecap="round"><path d="M12.6 3.2c.6-.9 2.2-.9 2.6.1l.5 5.2-2.6.5Z" fill="url(#tgbS)"/><path d="M15 6C14 6 13 7 13 8L12.5 30C12.5 38 11 44 11 48H59C59 43 56 39.5 50 38L40 34.5C37.5 33.5 36.5 31.5 36.3 29L35.5 8C35.5 7 34.5 6 33.5 6Z" fill="url(#tgbU)"/><path d="M30.5 6.5 31 2.8C31.3 1.7 35.2 1.6 35.8 2.7L36 8.2" fill="url(#tgbC)"/><path d="M12.5 31.5C17.5 32.6 21.6 36.6 22.6 48H11C11.4 42 12.4 37 12.5 31.5Z" fill="url(#tgbS)" opacity=".85"/><path d="M46.2 36.8C51.5 37.6 58.3 41 59 48H46.6C45.6 44.2 45.4 40.2 46.2 36.8Z" fill="url(#tgbC)"/><path d="M13 7.2C20 9.6 29 9.8 35.6 7.4L35.7 10.6C29 13 20 12.8 12.9 10.4Z" fill="url(#tgbC)"/><path d="M9 48H60C61.4 48 62 48.8 62 50.2V53.6C62 55.3 60.7 56.5 59 56.5H9.6C8.6 56.5 8 56 8 55V49C8 48.4 8.4 48 9 48Z" fill="url(#tgbS)"/></g><g fill="none" stroke="#7a4d04" stroke-width=".7" stroke-dasharray="1.4 1.1" opacity=".9"><path d="M14 33.6C17.8 35 20.4 38.6 21 47"/><path d="M47.6 38.3C52 39.2 56.6 42 57.4 46.6"/><path d="M9.8 50.4H60.2"/></g><g fill="#3b2501"><rect x="12" y="54.4" width="4" height="2.1" rx=".4"/><rect x="19" y="54.4" width="4" height="2.1" rx=".4"/><rect x="34" y="54.4" width="4" height="2.1" rx=".4"/><rect x="41" y="54.4" width="4" height="2.1" rx=".4"/><rect x="48" y="54.4" width="4" height="2.1" rx=".4"/><rect x="55" y="54.4" width="3.5" height="2.1" rx=".4"/></g><g stroke="#fff4c8" stroke-width="1.15" stroke-linecap="round" fill="none"><path d="M31.6 13 36 17.4M35.8 13 31.9 17.4M32 18.2 36.2 22.6M36 18.2 32.3 22.6M32.5 23.4 36.4 27.6M36.3 23.4 32.8 27.6M33.4 28.8 38.6 32.6M37.4 29 34.6 32.4"/><path d="M34 7.6C31.5 4.4 28.5 5.4 30.4 7.3M34 7.6C36.6 4.2 39.6 5.6 37.4 7.6M34 7.6 31.6 11.4M34 7.6 36.8 11.2"/></g><g fill="#5c3a02" stroke="#ffeaa0" stroke-width=".5"><circle cx="31.6" cy="13" r=".9"/><circle cx="35.8" cy="13" r=".9"/><circle cx="32" cy="18.2" r=".9"/><circle cx="36" cy="18.2" r=".9"/><circle cx="32.5" cy="23.4" r=".9"/><circle cx="36.3" cy="23.4" r=".9"/><circle cx="33.4" cy="28.8" r=".9"/><circle cx="37.4" cy="29" r=".9"/></g><path d="M16.5 12.5C16 20 15.6 28 15.2 33" stroke="url(#tgbH)" stroke-width="2.2" stroke-linecap="round" fill="none" opacity=".9"/><path d="M48 39.2C52 40 55.4 42 56.6 44.6" stroke="#fff" stroke-opacity=".7" stroke-width="1.3" stroke-linecap="round" fill="none"/></symbol><symbol id="tgbGlow" overflow="visible" viewBox="-14 -14 92 92"><circle cx="34" cy="34" r="44" fill="url(#tgbA)"/><use href="#tgbSil" width="64" height="64" fill="#ffc933" filter="url(#tgbF)" opacity=".9"/><use href="#tgbBoot" width="64" height="64"/><g style="fill:var(--tgb-sp,#fffbe6)"><use href="#tgbSp" transform="translate(58 10) scale(.85)"/><use href="#tgbSp" transform="translate(4 20) scale(.5)"/><use href="#tgbSp" transform="translate(66 34) scale(.42)"/><use href="#tgbSp" transform="translate(44 4) scale(.38)"/><use href="#tgbSp" transform="translate(2 54) scale(.35)"/></g></symbol></defs></svg>
                <?php $tg_chat = 'https://t.me/+8BJQXYXYLqM4YWYy'; ?>
                <a class="hbtn hbtn-tg" href="<?= h($tg_chat) ?>" target="_blank" rel="noopener" id="tgChatBtn" aria-haspopup="dialog" aria-expanded="false" data-tip="Наш чат в Telegram" aria-label="Наш чат в Telegram"><svg width="20" height="20" viewBox="6 0 58 58" aria-hidden="true"><use href="#tgbBoot" width="64" height="64"/></svg><span class="hbtn-tg-l">Чат</span></a>
                <?php $rep_new = $db_ok ? rep_unseen() : 0; $rep_tip = rep_unseen_tip($rep_new); ?>
                <a class="hbtn hbtn-mail" href="?tab=reports" id="repMail" aria-haspopup="dialog" aria-expanded="false" data-tip="<?= h($rep_tip) ?>" aria-label="<?= h($rep_tip) ?>"><svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="2" y="4" width="20" height="16" rx="2"/><path d="m22 7-8.97 5.7a1.94 1.94 0 0 1-2.06 0L2 7"/></svg><?php if ($rep_new > 0): ?><span class="hbtn-badge"><?= $rep_new > 99 ? '99+' : (int) $rep_new ?></span><?php endif; ?></a>
                <a class="hbtn hbtn-ver" href="?tab=update" data-tip="<?= $upd_avail ? 'Доступно обновление прослойки' : 'Версия прослойки' ?>"><?php [$hv_v, $hv_b] = function_exists('update_version_label') ? update_version_label() : [substr((string) update_installed_commit(), 0, 7), update_branch()]; ?>Версия <code><?= h($hv_v !== '' ? $hv_v : '—') ?></code><?= $hv_b !== '' ? ' (' . h($hv_b) . ')' : '' ?><?php if ($upd_avail): ?><span class="hbtn-dot" data-tip="Доступно обновление"></span><?php endif; ?></a>
<?php
    $pm_meta = panel_meta_cached();
    $pm_ver  = trim((string) ($pm_meta['version'] ?? ''));
    $pm_sup  = panel_version_supported();
    $pm_ttl  = $pm_ver === ''
        ? 'Версия панели пока не получена — проверьте URL и API-токен во вкладке «Подключение»'
        : ('Версия панели Remnawave'
            . (!empty($pm_meta['build_time']) ? ' · сборка ' . $pm_meta['build_time'] : '')
            . (!empty($pm_meta['commit']) ? ' · ' . substr((string) $pm_meta['commit'], 0, 7) : '')
            . (!$pm_sup ? ' · ниже минимально поддерживаемой ' . panel_min_supported() : ''));
?>
                <a class="hbtn hbtn-ver hbtn-panel" href="?tab=sysinfo" id="panelVerBadge" data-min="<?= h(panel_min_supported()) ?>" data-tip="<?= h($pm_ttl) ?>">Панель <code id="panelVerText"><?= $pm_ver !== '' ? h($pm_ver) : '—' ?></code><?php if ($pm_ver !== '' && !$pm_sup): ?><span class="hbtn-dot" id="panelVerDot" data-tip="Версия панели ниже поддерживаемой"></span><?php endif; ?></a>
                <a class="hbtn hbtn-out" href="?logout=1&amp;csrf=<?= h($token) ?>" data-tip="Выйти" aria-label="Выйти"><svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/></svg></a>
            </div>
        </header>
        <script>(function(){
var nav=document.querySelector('.rw-nav'),bd=document.getElementById('navHidBadge'),nn=document.getElementById('navHidN');
if(!nav||!bd||!nn)return;
var heads=function(){return nav.querySelectorAll('.navgroup[data-ng],.navacc[data-ng]');};
var links=function(g){return nav.querySelectorAll('a[data-ng="'+g+'"]');};
var label=function(h){var e=h.classList.contains('navacc')?h.querySelector('.navacc-h span'):h;return e?e.textContent.trim():'';};
window.navHidSync=function(){var n=0,parts=[],alerts=[];
heads().forEach(function(h){var ls=links(h.getAttribute('data-ng')),off=[];ls.forEach(function(a){if(a.hidden){var t=a.querySelector('span'),nm=t?t.textContent.trim():'',d=a.querySelector('.nav-dot');off.push(nm);if(d)alerts.push('! '+nm+': '+(d.getAttribute('aria-label')||''));}});if(!off.length)return;n+=off.length;parts.push('• '+label(h)+(off.length===ls.length?' — вся группа':': '+off.join(', ')));});
nn.textContent=n;bd.hidden=!n;
var dot=bd.querySelector('.hbtn-dot');if(alerts.length&&!dot){dot=document.createElement('span');dot.className='hbtn-dot';bd.appendChild(dot);}else if(!alerts.length&&dot)dot.remove();
bd.setAttribute('data-tip','Скрыто из меню слева:\n'+parts.join('\n')+(alerts.length?'\n\nВ скрытых разделах есть уведомления:\n'+alerts.join('\n'):'')+'\n\nРазделы работают как обычно, прямые ссылки открываются. Нажмите, чтобы настроить.');
bd.setAttribute('aria-label','Скрыто разделов: '+n+' — открыть настройку меню');};
window.navHidApply=function(G,T){nav.querySelectorAll('a[data-nk]').forEach(function(a){a.hidden=!!(G[a.getAttribute('data-ng')]||T[a.getAttribute('data-nk')]);});
heads().forEach(function(h){var g=h.getAttribute('data-ng'),any=false;links(g).forEach(function(a){if(!a.hidden)any=true;});h.hidden=!any;});
navHidSync();};
navHidSync();
})();</script>
        <div class="rw-content">
<?php if (!$db_ok): ?><div class="warn">Нет связи с БД. Проверьте config.php.</div><?php endif; ?>
<?php if ($flash): ?><div id="flashMsg" data-msg="<?= h($flash) ?>" style="display:none"></div><?php endif; ?>
<?php $inst_pend = json_decode((string) setting('install_pending', ''), true); if (is_array($inst_pend) && $inst_pend): ?>
<div class="warn warn-bar"><div><b>Установка завершена с предупреждениями:</b> <?= h(implode('; ', array_map(fn($k, $v) => (['subpage' => 'страница подписки', 'origin' => 'origin', 'webhook' => 'вебхук'][$k] ?? $k) . ' — ' . $v, array_keys($inst_pend), $inst_pend))) ?>. Проверки повторяются на вкладке <a href="?tab=connection">«Подключение»</a>.</div><a class="btn ghost" href="?tab=<?= h($tab) ?>&amp;inst_pending_ack=1&amp;csrf=<?= h(csrf_token()) ?>">Закрыть</a></div>
<?php endif; ?>
<?php // В приложении всё вне /admin/ отвечает 404: проверка пути оттуда ничего не значит, показываем только уже найденное.
$dn_file = docs_note_file(); $dn_app = app_tunnel(); if ($dn_file !== null && (!$dn_app || setting('docs_note', '') === 'open')): ?>
<div id="docsNote" data-f="<?= $dn_app ? '' : h($dn_file[0]) ?>" data-s="<?= (int) $dn_file[1] ?>" data-csrf="<?= h(csrf_token()) ?>"<?= setting('docs_note', '') === 'open' ? '' : ' hidden' ?>>
<div class="warn warn-bar mid"><div><b>Папка docs открыта снаружи:</b> по адресу <code>/docs/</code> её видит любой. Закройте этот путь в веб-сервере.</div><div class="warn-bar-act"><button type="button" class="btn" onclick="help('docs_close')">Как закрыть</button><button type="button" class="btn ghost" id="docsNoteX">Закрыть</button></div></div>
</div>
<script>(function(){var w=document.getElementById('docsNote'),off=false;
function save(st){var f=new FormData();f.append('csrf',w.dataset.csrf);f.append('st',st);fetch('?ajax=docs_note',{method:'POST',body:f,credentials:'same-origin'}).catch(function(){});}
document.getElementById('docsNoteX').addEventListener('click',function(){off=true;w.hidden=true;save('ok');});
// Открыто, только если пришёл сам файл; сбой сервера или сети ничего не решает.
function ask(cred){return fetch('../docs/'+encodeURIComponent(w.dataset.f)+'?_='+Date.now(),{cache:'no-store',credentials:cred}).then(function(r){
if(r.status===200)return r.arrayBuffer().then(function(b){return b.byteLength===+w.dataset.s;});
return r.status>=400&&r.status<500&&r.status!==408&&r.status!==429?false:null;
});}
// Сначала без cookie, как посторонний. Отказ перепроверяем с cookie: защита перед сайтом может отсекать только запросы без них.
if(w.dataset.f)ask('omit').then(function(open){return open===false?ask('same-origin'):open;}).then(function(open){if(off||open===null)return;if(!open){w.hidden=true;save('ok');}else if(w.hidden){w.hidden=false;save('open');}}).catch(function(){});
})();</script>
<?php endif; ?>

<?php if ($tab === 'users'): ?>
    <?php include __DIR__ . ($ux_view === 'map' ? '/inc/tab_users_map.php' : ($ux_view === 'apps' ? '/inc/tab_users_apps.php' : '/inc/tab_users.php')); ?>
<?php elseif ($tab === 'branding'): ?>
    <?php include __DIR__ . '/inc/tab_branding.php'; ?>
<?php elseif ($tab === 'connection'): ?>
    <?php include __DIR__ . '/inc/tab_connection.php'; ?>
<?php elseif ($tab === 'webhooks'): ?>
    <?php include __DIR__ . '/inc/tab_webhooks.php'; ?>

<?php elseif ($tab === 'subst'): ?>
    <?php include __DIR__ . '/inc/tab_subst.php'; ?>

<?php elseif ($tab === 'panel_rules'): ?>
    <?php include __DIR__ . '/inc/tab_panel_rules.php'; ?>

<?php elseif ($tab === 'hwid'): ?>
    <?php include __DIR__ . '/inc/tab_hwid.php'; ?>

<?php elseif ($tab === 'overrides'): ?>
    <?php include __DIR__ . '/inc/tab_overrides.php'; ?>
<?php elseif ($tab === 'hostov'): ?>
    <?php include __DIR__ . '/inc/tab_hostov.php'; ?>

<?php elseif ($tab === 'squad_configs'): ?>
    <?php include __DIR__ . '/inc/tab_squad_configs.php'; ?>
<?php elseif ($tab === 'wg_pool'): ?>
    <?php include __DIR__ . '/inc/tab_wg_pool.php'; ?>
<?php elseif ($tab === 'addsub'): ?>
    <?php include __DIR__ . '/inc/tab_addsub.php'; ?>
<?php elseif ($tab === 'pagekeys'): ?>
    <?php include __DIR__ . '/inc/tab_pagekeys.php'; ?>
<?php elseif ($tab === 'clod'): ?>
    <?php include __DIR__ . '/inc/tab_clod.php'; ?>
<?php elseif ($tab === 'app'): ?>
    <?php include __DIR__ . '/inc/tab_app.php'; ?>
<?php elseif ($tab === 'geoip'): ?>
    <?php include __DIR__ . '/inc/tab_geoip.php'; ?>
<?php elseif ($tab === 'reports'): ?>
    <?php include __DIR__ . '/inc/tab_reports.php'; ?>

<?php elseif ($tab === 'reqlog'): ?>
    <?php include __DIR__ . '/inc/' . ($rl_view === 'clients' ? 'tab_reqlog_clients.php' : ($rl_view === 'junk' ? 'tab_reqlog_junk.php' : 'tab_reqlog.php')); ?>

<?php elseif ($tab === 'whlog' || $tab === 'whlog_other'): ?>
    <?php include __DIR__ . '/inc/tab_whlog.php'; ?>

<?php elseif ($tab === 'fwdlog'): ?>
    <?php include __DIR__ . '/inc/tab_fwdlog.php'; ?>

<?php elseif ($tab === 'grace_users'): ?>
    <?php include __DIR__ . '/inc/tab_grace_users.php'; ?>
<?php elseif ($tab === 'migrate'): ?>
    <?php include __DIR__ . '/inc/tab_migrate.php'; ?>
<?php elseif ($tab === 'backup' && function_exists('backup_create')): ?>
    <?php include __DIR__ . '/inc/tab_backup.php'; ?>

<?php elseif ($tab === 'sysinfo'): ?>
    <?php include __DIR__ . '/inc/tab_sysinfo.php'; ?>
<?php elseif ($tab === 'update'): ?>
    <?php include __DIR__ . '/inc/tab_update.php'; ?>
<?php elseif ($tab === 'chat'): ?>
    <?php include __DIR__ . '/inc/tab_chat.php'; ?>
<?php endif; ?>
    </div>
    </main>
</div>

<div id="helpOv" class="help-ov" onclick="if(event.target===this)helpClose()">
    <aside class="help-drawer" role="dialog" aria-label="Справка">
        <div class="help-h"><span id="helpTitle">Справка</span><button type="button" class="modal-x" onclick="helpClose()" aria-label="Закрыть">×</button></div>
        <div class="help-b" id="helpBody"></div>
        <div style="padding:.8rem 1.1rem;border-top:1px solid var(--line)"><button type="button" class="btn ghost" style="width:100%" onclick="helpClose()">Закрыть</button></div>
    </aside>
</div>
<div id="uiToast" class="toast"></div>

<div id="uiDlg" class="modal-overlay" onclick="if(event.target===this)uiDlgClose()">
    <div class="modal" style="max-width:430px" role="dialog" aria-modal="true" aria-labelledby="uiDlgTitle">
        <div class="modal-head"><span id="uiDlgTitle">Подтверждение</span><button type="button" class="modal-x" onclick="uiDlgClose()" aria-label="Закрыть">×</button></div>
        <div class="modal-body">
            <div id="uiDlgMsg" style="white-space:pre-wrap;font-size:.9rem;color:var(--text)"></div>
            <div class="dlg-actions">
                <button type="button" class="btn ghost" id="uiDlgCancel" onclick="uiDlgClose()">Отмена</button>
                <button type="button" class="btn" id="uiDlgOk">OK</button>
            </div>
        </div>
    </div>
</div>
<div id="tgDlg" class="modal-overlay" onclick="if(event.target===this)tgDlgClose()">
    <div class="modal tgdlg" role="dialog" aria-modal="true" aria-labelledby="tgDlgT">
        <div class="tgdlg-hero">
            <button type="button" class="modal-x" onclick="tgDlgClose()" aria-label="Закрыть">×</button>
            <div class="tgdlg-art"><span class="tgdlg-rays"></span><svg width="170" height="170" viewBox="-14 -14 92 92" aria-hidden="true"><use href="#tgbGlow"/></svg></div>
            <h2 id="tgDlgT">Вступай в наш чат</h2>
            <p>Общаемся про прослойку в Telegram</p>
        </div>
        <ul class="tgdlg-list">
            <li><span class="tgdlg-ic tg-vi"><svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M15 14c.2-1 .7-1.7 1.5-2.5 1-.9 1.5-2.2 1.5-3.5A6 6 0 0 0 6 8c0 1 .2 2.2 1.5 3.5.7.7 1.3 1.5 1.5 2.5"/><path d="M9 18h6"/><path d="M10 22h4"/></svg></span>Участвуй в разработке</li>
            <li><span class="tgdlg-ic tg-ok"><svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M4.5 16.5c-1.5 1.26-2 5-2 5s3.74-.5 5-2c.71-.84.7-2.13-.09-2.91a2.18 2.18 0 0 0-2.91-.09z"/><path d="m12 15-3-3a22 22 0 0 1 2-3.95A12.88 12.88 0 0 1 22 2c0 2.72-.78 7.5-6 11a22.35 22.35 0 0 1-4 2z"/></svg></span>Узнавай первым о планах и изменениях</li>
            <li><span class="tgdlg-ic tg-info"><svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><path d="M9.09 9a3 3 0 0 1 5.83 1c0 2-3 3-3 3"/><path d="M12 17h.01"/></svg></span>Получай помощь и советы по настройке</li>
        </ul>
        <div class="tgdlg-act">
            <a class="btn" href="<?= h($tg_chat) ?>" target="_blank" rel="noopener" onclick="tgDlgClose(1)"><svg width="17" height="17" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M21.9 4.6 18.7 19.7c-.2 1-.9 1.3-1.8.8l-4.8-3.6-2.3 2.2c-.3.3-.5.5-1 .5l.3-4.9 8.9-8c.4-.3-.1-.5-.6-.2L6.4 13.4l-4.7-1.5c-1-.3-1-1 .2-1.5L20.6 3.3c.9-.3 1.6.2 1.3 1.3z"/></svg>Открыть в Telegram</a>
            <button type="button" class="btn ghost" onclick="tgDlgClose()">Позже</button>
        </div>
    </div>
</div>
<script src="assets/shell.js?v=<?= substr(@md5_file(__DIR__ . '/assets/shell.js') ?: '0', 0, 10) ?>"></script>
<?php if ($tab !== 'app' && $db_ok && app_enabled() && app_apk_stale()): ?>
<script>fetch('?ajax=app_apk').catch(function(){});</script>
<?php endif; ?>
</body></html>
