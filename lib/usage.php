<?php

// Трафик пользователя по дням и нодам — статистика панели (/api/bandwidth-stats/users):
// до 3.0 адрес по uuid пользователя, с 3.0 — по числовому id; формат ответа одинаковый.

function usage_scope() { return 'bandwidth-stats:user-usage'; }

function usage_days_opts() { return [7, 30, 90]; }

function usage_days($d) {
    $d = (int) $d;
    return in_array($d, usage_days_opts(), true) ? $d : 30;
}

function usage_path($ref, $days) {
    $end = gmdate('Y-m-d');
    $start = gmdate('Y-m-d', time() - (usage_days($days) - 1) * 86400);
    return '/api/bandwidth-stats/users/' . rawurlencode((string) $ref) . '?start=' . $start . '&end=' . $end . '&topNodesLimit=100';
}

function usage_fetch($ref, $days, &$err = '', $sq = null) {
    $err = '';
    $ref = rw_ref_coerce($ref);
    if (!rw_ref_ok($ref)) { $err = 'Пустой идентификатор пользователя'; return null; }
    [$ok, $code, $data, $e] = remnawave_api_get(usage_path($ref['val'], $days));
    if (!$ok) {
        $msg = is_array($data) ? (string) ($data['message'] ?? '') : '';
        if ($code === 404 && strpos($msg, 'Cannot GET') === 0) $err = 'Панель не отдаёт статистику трафика по этому адресу — нужна Remnawave 2.7 или новее';
        else $err = $msg !== '' ? $msg : ($e ?: ('HTTP ' . $code));
        return null;
    }
    $r = is_array($data) ? ($data['response'] ?? null) : null;
    if (!is_array($r)) { $err = 'Панель вернула неожиданный ответ'; return null; }
    $known = function_exists('sess_nodes_fresh') ? sess_nodes_for(sess_nodes_fresh(), sess_sq_inb($sq)) : [];
    $cats = array_values(array_map('strval', (array) ($r['categories'] ?? [])));
    $n = count($cats);
    $series = [];
    $tot = array_fill(0, $n, 0);
    foreach ((array) ($r['series'] ?? []) as $s) {
        if (!is_array($s)) continue;
        $nu = (string) ($s['uuid'] ?? '');
        $vals = array_values(array_map('intval', (array) ($s['data'] ?? [])));
        $vals = array_slice(array_pad($vals, $n, 0), 0, $n);
        $total = (int) ($s['total'] ?? array_sum($vals));
        if ($total <= 0 && !array_filter($vals)) continue;
        foreach ($vals as $i => $v) $tot[$i] += $v;
        $col = (string) ($s['color'] ?? '');
        $series[] = [
            'node'  => $nu,
            'c'     => preg_match('/^#[0-9a-f]{6}$/i', $col) ? strtolower($col) : '',
            'name'  => mb_substr((string) ($s['name'] ?? ($known[$nu]['n'] ?? '')), 0, 64),
            'cc'    => strtoupper(mb_substr((string) ($s['countryCode'] ?? ($known[$nu]['cc'] ?? '')), 0, 2)),
            'h'     => array_values((array) ($known[$nu]['h'] ?? [])),
            'total' => $total,
            'data'  => $vals,
        ];
    }
    if (!$series) {
        $sp = array_values(array_map('intval', (array) ($r['sparklineData'] ?? [])));
        if (count($sp) === $n) $tot = $sp;
    }
    usort($series, fn($a, $b) => $b['total'] <=> $a['total']);
    return ['days' => $cats, 'tot' => $tot, 'series' => $series, 'sum' => array_sum($tot), 'd' => usage_days($days), 'ts' => time()];
}

// Трафик всех пользователей за текущие сутки панели (UTC) — для списка «Пользователи».
// Один запрос: POST /api/bandwidth-stats/nodes/usage (Remnawave 3.0+) по всем нодам,
// панель отдаёт суммы по нодам и числовому id пользователя, здесь они складываются.

const USAGE_TODAY_TTL = 60;

function usage_today_scope() { return 'bandwidth-stats:node-usage'; }

function usage_today_path() {
    $d = gmdate('Y-m-d');
    return '/api/bandwidth-stats/nodes/usage?start=' . $d . '&end=' . $d . '&minTotalBytes=1';
}

// Свежий результат из кэша (тех же суток и той же панели) или null.
function usage_today_cached($maxAge = USAGE_TODAY_TTL) {
    $c = admin_cache_get('usage_today', max(1, (int) $maxAge));
    if (!is_array($c) || ($c['day'] ?? '') !== gmdate('Y-m-d') || ($c['src'] ?? '') !== panel_users_src()) return null;
    return $c;
}

function usage_today(&$err = '', $maxAge = USAGE_TODAY_TTL) {
    $err = '';
    $c = usage_today_cached($maxAge);
    if ($c === null) $c = usage_today_fetch();
    if (isset($c['err'])) { $err = (string) $c['err']; return null; }
    return ['day' => (string) $c['day'], 'm' => (array) ($c['m'] ?? []), 'ts' => (int) ($c['ts'] ?? 0)];
}

function usage_today_fetch() {
    $c = ['day' => gmdate('Y-m-d'), 'src' => panel_users_src(), 'ts' => time()];
    $ne = '';
    $list = panel_ref('nodes', USAGE_TODAY_TTL, $ne);
    $nodes = [];
    if (is_array($list)) foreach ($list as $n) if (is_array($n) && !empty($n['uuid'])) $nodes[] = (string) $n['uuid'];
    if (!is_array($list)) {
        $c += ['err' => $ne !== '' ? $ne : 'Список нод недоступен', 'code' => 0];
    } elseif (!$nodes) {
        $c['m'] = [];
    } else {
        [$ok, $code, $data, $e] = remnawave_api_request('POST', usage_today_path(), ['nodesUuids' => $nodes], ['timeout' => 15]);
        $r = $ok && is_array($data) ? ($data['response']['nodes'] ?? null) : null;
        if (!is_array($r)) {
            $msg = is_array($data) ? (string) ($data['message'] ?? '') : '';
            $c += ['err' => $code === 403 ? 'Нет права ' . usage_today_scope() . ' у API-токена' : ($msg !== '' ? $msg : ($e !== '' ? $e : 'Панель вернула неожиданный ответ')), 'code' => (int) $code];
        } else {
            $m = [];
            foreach ($r as $n) {
                if (!is_array($n)) continue;
                foreach ((array) ($n['users'] ?? []) as $u) {
                    if (!is_array($u) || !isset($u['id'])) continue;
                    $id = (string) $u['id'];
                    $b = (int) ($u['totalBytes'] ?? 0);
                    if ($id !== '' && $b > 0) $m[$id] = ($m[$id] ?? 0) + $b;
                }
            }
            $c['m'] = $m;
        }
    }
    // Ключи — id пользователей; объект, чтобы числовые id не превратились в JSON-массив.
    admin_cache_put('usage_today', isset($c['m']) ? ['m' => (object) $c['m']] + $c : $c);
    return $c;
}

// Для страницы: свежие данные сразу (без лишнего запроса и мигания) и признак «права нет» —
// тогда место под цифру в строке не резервируется, пока запрос не пройдёт.
function usage_today_cfg() {
    $c = usage_today_cached();
    $d = is_array($c) && isset($c['m']) ? ['day' => (string) $c['day'], 'm' => (object) (array) $c['m']] : null;
    $last = $d ? null : admin_cache_get('usage_today', 86400);
    $off = is_array($last) && ($last['src'] ?? '') === panel_users_src() && (int) ($last['code'] ?? 0) === 403;
    return ['sc' => usage_today_scope(), 'd' => $d, 'off' => $off];
}
