<?php

// Список — из общего снимка пользователей: при открытии страницы и по кнопке не старше 20 с, тики автообновления — до 5 минут.
function reqlog_users_ttl($fresh = true) { return $fresh ? 20 : 300; }

function reqlog_users($fresh = true) {
    $names = []; $users = []; $total_users = 0;
    if (remnawave_url() === '' || remnawave_token() === '') return [$names, $users, $total_users];
    $err = '';
    foreach ((array) panel_users(reqlog_users_ttl($fresh), $err) as $u) {
        $su = (string) ($u['shortUuid'] ?? '');
        $total_users++;
        if ($su === '') continue;
        $names[$su] = (string) ($u['username'] ?? '');
        $users[$su] = [
            'status' => (string) ($u['status'] ?? ''),
            'lim'    => (isset($u['hwidDeviceLimit']) && $u['hwidDeviceLimit'] !== '') ? (int) $u['hwidDeviceLimit'] : '',
        ];
    }
    return [$names, $users, $total_users];
}

function reqlog_prepare($fresh = true) {
    static $cache = null;
    if ($cache !== null) return $cache;
    $f = reqlog_filters();
    [$names, $users, $total_users] = reqlog_users($fresh);
    $name2short = [];
    foreach ($names as $su => $nm) $name2short[$nm] = $su;
    $rows = reqlog_fetch($f, $name2short, 300);
    $ov = [];
    $ov_rows = [];
    if ($p = db()) {
        try { $ov_rows = $p->query("SELECT match_value, username, note FROM overrides WHERE match_type = 'hwid'")->fetchAll(PDO::FETCH_ASSOC); }
        catch (Throwable $e) { $ov_rows = []; }
    }
    foreach ($ov_rows as $o) {
        $lbl = trim((string) ($o['username'] ?? ''));
        if ($lbl === '') $lbl = trim((string) ($o['note'] ?? ''));
        $ov[mb_strtolower((string) $o['match_value'])] = $lbl;
    }
    $ctx = [
        'names' => $names,
        'users' => $users,
        'idx'   => reqlog_user_index(array_column($rows, 'short_uuid')),
        'hist'  => reqlog_history($rows),
        'ov'    => $ov,
        'base'  => ['tab' => 'reqlog'],
    ];
    $cache = [$f, $rows, $ctx, $total_users];
    return $cache;
}

// Короткая метка и расшифровка сбоя из meta.er: c — код ответа панели (0 — ответа не было), r — причина.
function rl_err_info($meta) {
    $er = is_array($meta['er'] ?? null) ? $meta['er'] : [];
    $c  = (int) ($er['c'] ?? 0);
    $r  = (string) ($er['r'] ?? '');
    if ($r === 'http' && $c > 0) return [(string) $c, 'панель ответила ' . $c . ($c === 404 ? ' — подписка не найдена' : '')];
    if ($r === 'timeout') return ['таймаут', 'панель не ответила за отведённое время'];
    if ($r === 'connect') return ['сеть', 'не удалось соединиться с панелью'];
    if ($r === 'reset')   return ['сеть', 'панель оборвала соединение, не ответив'];
    if ($r === 'tls')     return ['TLS', 'не удалось установить TLS-соединение с панелью'];
    if (strpos($r, 'chan:') === 0) {
        $why = substr($r, 5);
        $map = [
            'time'   => 'часы клиента расходятся с сервером',
            'nonce'  => 'повтор запроса — nonce уже использован',
            'replay' => 'повтор запроса — nonce уже использован',
            'spid'   => 'клиент шифрует на старый ключ прослойки',
            'dh'     => 'конверт не открылся — ключ не подошёл',
            'aead'   => 'конверт не открылся — повреждён или подделан',
            'json'   => 'конверт открылся, но содержимое не разобрано',
        ];
        return ['канал', 'защищённый канал: ' . ($map[$why] ?? 'конверт не открылся (' . $why . ')')];
    }
    if (strpos($r, 'curl') === 0) return ['сеть', 'ошибка соединения с панелью (curl ' . substr($r, 4) . ')'];
    return ['', 'панель не ответила или вернула ошибку'];
}

function rl_dec_names() {
    return ['normal' => 'обычный', 'blocked' => 'блок', 'grace' => 'грейс', 'expired' => 'истёк', 'error' => 'ошибка'];
}

function rl_dec_tag($dec, $short = false, $meta = []) {
    if ($dec === 'blocked') return '<span class="tag blocked" data-tip="запрос от неразрешённого устройства">' . ($short ? 'блок' : 'блок по HWID') . '</span>';
    if ($dec === 'grace')   return $short
        ? '<span class="tag grace" data-tip="выдан грейс-сквад">грейс</span>'
        : '<span class="tag normal">обычный <span style="opacity:.6">(грейс)</span></span>';
    if ($dec === 'expired') return '<span class="tag expired">истёк</span>';
    if ($dec === 'hwid_limit' || $dec === 'hwid_none') return '<span class="tag expired"' . ($short ? ' data-tip="' . h(rl_dec_why($dec, $meta)) . '"' : '') . '>' . ($dec === 'hwid_none' ? 'нет HWID' : 'лимит HWID') . '</span>';
    if ($dec === 'error') {
        [$lbl] = rl_err_info($meta);
        return '<span class="tag error">ошибка' . ($lbl !== '' ? ' <span class="tag-x">' . h($lbl) . '</span>' : '') . '</span>';
    }
    return '<span class="tag normal">' . h(rl_dec_names()[$dec] ?? $dec) . '</span>';
}

function rl_dec_why($dec, $meta) {
    if ($dec === 'blocked') return 'устройство не в списке разрешённых';
    if ($dec === 'grace')   return 'грейс-сквад активен';
    if ($dec === 'expired') return 'срок подписки вышел';
    if ($dec === 'hwid_limit') return 'панель не выдала подписку: превышен лимит устройств';
    if ($dec === 'hwid_none')  return 'панель не выдала подписку: приложение не прислало HWID';
    if ($dec === 'error')   return rl_err_info($meta)[1];
    if (!empty($meta['wg']))   return 'подписка активна, добавлены конфиги пула';
    return 'подписка активна';
}

function rl_as_badge($as) {
    $s = (string) ($as['s'] ?? '');
    $n = (int) ($as['n'] ?? 0);
    if ($s === 'on')   return '<span class="as on">' . ($n > 0 ? '+' . $n . ' слита' : 'слита') . '</span>';
    if ($s === 'stub') return '<span class="as stub">трафик</span>';
    if ($s === 'err')  return '<span class="as err">ошибка</span>';
    if ($s === 'off')  return '<span class="as off">выкл</span>';
    if ($s === 'no')   return '<span class="as no">нет</span>';
    if ($s === 'grace') return '<span class="as no">грейс</span>';
    return '<span class="as no">—</span>';
}

function rl_size($b) {
    $b = (int) $b;
    if ($b <= 0) return '—';
    if ($b < 1024) return $b . ' Б';
    if ($b < 1048576) return number_format($b / 1024, 1, ',', ' ') . ' КБ';
    return number_format($b / 1048576, 2, ',', ' ') . ' МБ';
}

function rl_left($ts) {
    $ts = (int) $ts;
    if ($ts <= 0) return ['—', ''];
    $d = $ts - time();
    $days = (int) floor(abs($d) / 86400);
    $hrs  = (int) floor(abs($d) / 3600);
    if ($d < 0) return [$days > 0 ? ('истёк ' . $days . ' дн. назад') : ('истёк ' . max(1, $hrs) . ' ч назад'), 'exp-bad'];
    if ($days <= 3) return [$days > 0 ? ('через ' . $days . ' дн.') : ('через ' . max(1, $hrs) . ' ч'), 'exp-soon'];
    return ['через ' . $days . ' дн.', 'exp-ok'];
}

function rl_hist_bar($list) {
    if (!$list) return '<span class="dim">—</span>';
    $out = '';
    foreach ($list as $d) {
        $c = $d === 'blocked' ? 'b' : ($d === 'grace' ? 'g' : ($d === 'expired' || $d === 'error' || $d === 'hwid_limit' || $d === 'hwid_none' ? 'e' : ''));
        $out .= '<i' . ($c !== '' ? ' class="' . $c . '"' : '') . ' data-tip="' . h($d === 'hwid_limit' ? 'лимит HWID' : ($d === 'hwid_none' ? 'нет HWID' : $d)) . '"></i>';
    }
    return '<span class="hist">' . $out . '</span>';
}

function rl_spark_html(array $ov, ?int $hour = null) {
    $peak  = max(1, (int) ($ov['peak'] ?? 0));
    $hbase = ($hour ?? intdiv(time(), 3600)) - 23;
    $out   = '';
    foreach (($ov['hourly'] ?? []) as $hi => $hv) {
        $ts = ($hbase + $hi) * 3600;
        $out .= '<i class="' . ($hv >= $peak * .75 ? 'hi' : '') . '" style="height:' . max(6, (int) round(pow($hv / $peak, .62) * 100)) . '%" data-ts="' . $ts . '" data-c="' . (int) $hv . '" data-tip="' . h(date('H:i', $ts)) . ' — ' . (int) $hv . '"></i>';
    }
    return $out;
}

function rl_trend_set(array $st, array $ov) {
    return [
        'users' => kpi_trend($st['today_users'] ?? 0, $st['prev_users'] ?? null, 'Вчера к этому времени', true),
        'dev'   => kpi_trend($st['today_devices'] ?? 0, $st['prev_devices'] ?? null, 'Вчера к этому времени', true),
        'total' => kpi_trend($ov['total'] ?? 0, $ov['prev_total'] ?? null, 'Вчера к этому времени', true),
    ];
}

function rl_cv_dot($cv) {
    $s = (string) ($cv['s'] ?? '');
    if ($s !== 'patch' && $s !== 'minor') return '';
    $t = ($cv['cur'] !== '' ? $cv['cur'] . ' → ' : '') . $cv['latest'] . ' · ' . clientver_label($s);
    return '<i class="cv ' . ($s === 'patch' ? 'cv-p' : 'cv-m') . '" data-tip="' . h($t) . '" aria-label="' . h($t) . '"></i>';
}

function rl_cv_row($cv) {
    $s = (string) ($cv['s'] ?? '');
    if ($s === '' || $s === 'none') return '';
    $link = '?tab=reqlog&view=clients#' . (string) ($cv['anchor'] ?? '');
    if ($s === 'ok')                   $v = '<span class="cvl">актуальная <b>' . h($cv['latest']) . '</b></span>';
    elseif ($s === 'ahead')            $v = '<span class="cvl"><b>' . h($cv['cur']) . '</b> — новее известной релизной ' . h($cv['latest']) . '</span>';
    elseif ($s === 'patch')            $v = '<span class="cvl old">' . h($cv['cur']) . ' → <b>' . h($cv['latest']) . '</b></span>';
    elseif ($s === 'minor')            $v = '<span class="cvl far">' . h($cv['cur']) . ' → <b>' . h($cv['latest']) . '</b></span>';
    else                               $v = '<span class="cvl">' . h(clientver_label($s)) . '</span>';
    return '<div class="xr"><span class="l">Версия</span><span class="v"><a href="' . h($link) . '">' . $v . '</a></span></div>';
}

function rl_link(array $over, array $base) {
    $q = array_filter(array_merge($base, $over), fn($v) => $v !== '' && $v !== null);
    return '?' . http_build_query($q);
}

function reqlog_render_rows(array $rows, array $ctx) {
    $names = $ctx['names'] ?? [];
    $users = $ctx['users'] ?? [];
    $idx   = $ctx['idx'] ?? [];
    $hist  = $ctx['hist'] ?? [];
    $ov    = $ctx['ov'] ?? [];
    $base  = $ctx['base'] ?? ['tab' => 'reqlog'];

    if (!$rows) return '<tr><td colspan="7" class="muted">Пусто</td></tr>';

    $max = 1;
    foreach ($rows as $r) {
        $su = (string) ($r['short_uuid'] ?? '');
        if ($su !== '' && isset($idx[$su]['day'])) $max = max($max, (int) $idx[$su]['day']);
    }

    $out = '';
    foreach ($rows as $r) {
        $su   = (string) ($r['short_uuid'] ?? '');
        $dec  = (string) ($r['decision'] ?? 'normal');
        $meta = reqlog_meta($r);
        $as   = is_array($meta['as'] ?? null) ? $meta['as'] : [];
        $cl   = reqlog_client((string) ($r['user_agent'] ?? ''), $meta['dv'] ?? null);
        $cos  = (string) ($cl['os'] ?? '');
        if ($cos === '') $cos = reqlog_os_norm((string) ($meta['dv']['o'] ?? ''));
        $cv   = clientver_status($cl['key'] ?? '', $cl['ver'] ?? '', $cos);
        $dvl  = reqlog_device_label($meta['dv'] ?? null);
        if ($dvl !== '') $cl['dev'] = $dvl;
        $name = $su !== '' && isset($names[$su]) ? (string) $names[$su] : '';
        $u    = $users[$su] ?? [];
        $day  = (int) ($idx[$su]['day'] ?? 0);
        $hwid = (string) ($r['hwid'] ?? '');
        $dup  = (int) ($r['dup'] ?? 1);
        $exp  = (int) ($r['expire_ts'] ?? 0);
        [$left, $lcls] = rl_left($exp);

        $who = $name !== '' ? h($name) : ($su !== '' ? '<code>' . h($su) . '</code>' : '<span class="muted">—</span>');
        $hv = is_array($meta['hv'] ?? null) ? $meta['hv'] : [];
        $hv_n = (int) ($hv['c'] ?? 0);
        $hv_na = 0;
        foreach ((array) ($hv['h'] ?? []) as $x) if (is_array($x) && !empty($x[4])) $hv_na++;
        $hv_tag = $hv_n > 0 ? ' <span class="tag hv-tag" data-tip="Подмены: ' . h($hv_n > $hv_na ? ($hv_n - $hv_na) . ' — применено' . ($hv_na ? ', ещё ' . $hv_na . ' — в этом формате не действуют' : '') : 'не применены — в этом формате не действуют') . '">подмена</span>' : '';
        $hv_row = '';
        if ($hv_n > 0) {
            $hv_l = []; $hv_nl = [];
            $hv_pn = ['fp' => 'отпечаток TLS', 'frag' => 'фрагментация', 'noise' => 'шум', 'log' => 'уровень логов'];
            $hv_lv = static fn($v) => (string) $v === 'off' ? 'выключены' : (string) $v;
            foreach ((array) ($hv['h'] ?? []) as $x) {
                if (!is_array($x) || count($x) < 3) continue;
                $p = (string) ($x[3] ?? 'fp');
                $hd = ($p === 'log' ? 'Вся подписка' : h((string) $x[0])) . ' · ' . ($hv_pn[$p] ?? h($p)) . (!empty($x[7]) ? ' <span class="dim">· не для всех устройств</span>' : '');
                $hv_nl[] = !empty($x[4]);
                if (!empty($x[4])) {
                    $hv_l[] = '<span>' . $hd . ' <span class="dim">— ' . ($p === 'log' ? 'не применён: в ссылках настроек ядра нет' : 'не ' . ($p === 'noise' ? 'применён' : 'применена') . ': в формате ' . h((string) ($x[6] ?? '') ?: 'клиента') . ' масок Xray нет, хост ушёл как в панели') . '</span></span>';
                    continue;
                }
                if ($p === 'log') {
                    $hv_l[] = '<span>' . $hd . ' <span class="hv-was">' . h((string) $x[1] !== '' ? $hv_lv($x[1]) : 'нет') . '</span> → <b class="mono">' . h($hv_lv($x[2])) . '</b></span>';
                    continue;
                }
                $was = (string) $x[1] !== '' ? '<span class="hv-was">' . h((string) $x[1]) . '</span> → ' : ($p === 'fp' ? '' : '<span class="hv-was">нет</span> → ');
                $hv_l[] = '<span>' . $hd . ' ' . $was . '<b class="mono">' . h((string) $x[2]) . '</b>' . ((string) ($x[5] ?? '') !== '' ? ' <span class="dim mono">' . h((string) $x[5]) . '</span>' : '') . '</span>';
            }
            // Видна последняя созданная подмена (она в списке первая), остальные свёрнуты.
            $hv_more = max(0, $hv_n - 1);
            $hv_rest = array_slice($hv_l, 1);
            if ($hv_n > count($hv_l)) $hv_rest[] = '<span class="dim">и ещё ' . ($hv_n - count($hv_l)) . '</span>';
            $hv_mna = count(array_filter(array_slice($hv_nl, 1)));
            $hv_row = $hv_l ? '<div class="xr"><span class="l">Подмены</span><span class="v hv-xv">' . $hv_l[0]
                . ($hv_more > 0 && $hv_rest ? '<details class="hv-xd"><summary><span class="a">Ещё ' . $hv_more . ($hv_mna ? ' · ' . $hv_mna . ' не ' . ($hv_mna === 1 ? 'применена' : 'применены') : '') . '</span><span class="b">Свернуть</span></summary><div class="r">' . implode('', $hv_rest) . '</div></details>' : '')
                . '</span></div>' : '';
        }
        $sub = $name !== '' && $su !== '' ? '<span class="su">' . h($su) . '</span>' : '';

        $hwl  = mb_strtolower($hwid);
        $ovl  = $hwid !== '' && isset($ov[$hwl]) ? (string) $ov[$hwl] : '';
        $asn = (int) ($as['n'] ?? 0);
        $asb = (int) ($as['b'] ?? 0);
        $asm = (int) ($as['ms'] ?? 0);

        $chan_v   = $meta['chan'] ?? null;
        $chan_row = $chan_v === 'down' ? 'жёсткий режим: запрос пришёл в открытую, выдана заглушка' : ((int) $chan_v === 1 ? 'защищённый (c1)' : '');
        if ($chan_row !== '') $chan_row = '<div class="xr"><span class="l">Канал</span><span class="v">' . $chan_row . '</span></div>';

        $as_s    = (string) ($as['s'] ?? '');
        $as_full = in_array($as_s, ['on', 'stub', 'err'], true);
        $as_rows = '';
        if ($as_full) {
            $as_rows = '<div class="xr"><span class="l">Режим</span><span class="v">' . (($as['m'] ?? '') === 'manual' ? 'ручная привязка' : (($as['m'] ?? '') === 'auto' ? 'авто (по суффиксу)' : '—')) . '</span></div>'
                     . '<div class="xr"><span class="l">Вторая пара</span><span class="v mono">' . ((string) ($as['su'] ?? '') !== '' ? h((string) $as['su']) : '—') . '</span></div>'
                     . '<div class="xr"><span class="l">Источник</span><span class="v mono">' . ((string) ($as['h'] ?? '') !== '' ? h((string) $as['h']) : '—') . '</span></div>'
                     . '<div class="xr"><span class="l">Слито</span><span class="v">' . ($asn > 0 ? $asn . ' конфиг(ов)' : ($asb > 0 ? rl_size($asb) : '—')) . ($asm > 0 ? ' · ' . $asm . ' мс' : '') . '</span></div>'
                     . '<div class="xr"><span class="l">Кэш</span><span class="v">' . (!isset($as['c']) ? '—' : ((int) $as['c'] === 1 ? 'ответ из кэша' : 'загружено при запросе')) . '</span></div>';
        }
        if ((int) ($as['r'] ?? 0) > 0) {
            $as_rows .= '<div class="xr"><span class="l">Резерв</span><span class="v">' . (int) $as['r'] . ' подменено · ' . ((int) ($as['rm'] ?? 0) === 1 ? 'запомненные данные' : 'данные второй подписки') . '</span></div>';
        }

        // Подробности — в template: строка с ними появляется в таблице, только когда запись раскрыли.
        $det = '<div class="xin">'
              . '<div class="xcol"><div class="xh">Подписка</div>'
              . '<div class="xr"><span class="l">Пользователь</span><span class="v">' . ($name !== '' ? h($name) . ' · ' : '') . '<span class="mono">' . h($su !== '' ? $su : '—') . '</span></span></div>'
              . '<div class="xr"><span class="l">Статус</span><span class="v">' . (($u['status'] ?? '') !== '' ? '<span class="tag ' . h((string) $u['status']) . '">' . h((string) $u['status']) . '</span>' : '<span class="dim">неизвестен</span>') . '</span></div>'
              . '<div class="xr"><span class="l">Expire</span><span class="v">' . ($exp > 0 ? '<span class="mono" data-fmt="Y-m-d H:i" data-ts="' . $exp . '">' . h(date('Y-m-d H:i', $exp)) . '</span> · <span class="' . $lcls . '">' . h($left) . '</span>' : '—') . '</span></div>'
              . '<div class="xr"><span class="l">Решение</span><span class="v">' . rl_dec_tag($dec, false, $meta) . ' — ' . h(rl_dec_why($dec, $meta)) . '</span></div>'
              . $hv_row
              . '</div>'
              . '<div class="xcol"><div class="xh">Клиент</div>'
              . '<div class="xr"><span class="l">Приложение</span><span class="v">' . ($cl['app'] !== '' ? h($cl['app']) : '—') . '</span></div>'
              . rl_cv_row($cv)
              . '<div class="xr"><span class="l">Устройство</span><span class="v">' . ($cl['dev'] !== '' ? h($cl['dev']) : '<span class="dim">клиент не прислал</span>') . '</span></div>'
              . '<div class="xr"><span class="l">HWID</span><span class="v mono">' . ($hwid !== '' ? h($hwid) . ($ovl !== '' ? ' <span class="dim">· ' . h($ovl) . '</span>' : '') : '—') . '</span></div>'
              . '</div>'
              . '<div class="xcol"><div class="xh">Запрос</div>'
              . '<div class="xr"><span class="l">Время</span><span class="v mono" data-fmt="Y-m-d H:i:s" data-ts="' . (int) ($r['ts_epoch'] ?? 0) . '">' . h((string) ($r['ts'] ?? '')) . '</span></div>'
              . '<div class="xr"><span class="l">IP</span><span class="v mono">' . h((string) ($r['ip'] ?? '')) . '</span></div>'
              . '<div class="xr"><span class="l">Путь</span><span class="v mono">' . h((string) ($r['path'] ?? '')) . '</span></div>'
              . '<div class="xr"><span class="l">User-Agent</span><span class="v mono">' . ((string) ($r['user_agent'] ?? '') !== '' ? h((string) $r['user_agent']) : '—') . '</span></div>'
              . $chan_row
              . '</div>'
              . '<div class="xcol"><div class="xh">Доп. подписка</div>'
              . '<div class="xr"><span class="l">Состояние</span><span class="v">' . rl_as_badge($as) . '</span></div>'
              . $as_rows
              . '</div>'
              . '<div class="xcol"><div class="xh">История</div>'
              . '<div class="xr"><span class="l">Последние</span><span class="v">' . rl_hist_bar($hist[$su] ?? []) . '</span></div>'
              . '<div class="xr"><span class="l">За сутки</span><span class="v">' . $day . '</span></div>'
              . '<div class="xr"><span class="l">Устройств</span><span class="v">' . (int) ($idx[$su]['dev'] ?? 0) . ((string) ($u['lim'] ?? '') !== '' ? ' <span class="dim">· лимит ' . (int) $u['lim'] . '</span>' : '') . '</span></div>'
              . '<div class="xr"><span class="l">Первый заход</span><span class="v mono">' . (!empty($idx[$su]['first']) ? '<span data-fmt="Y-m-d" data-ts="' . (int) $idx[$su]['first'] . '">' . h(date('Y-m-d', (int) $idx[$su]['first'])) . '</span>' : '—') . '</span></div>'
              . '</div>'
              . ($su !== '' ? '<div class="xacts">'
                  . '<a class="btn ghost" href="' . h(rl_link(['rl_q' => $su], $base)) . '">Фильтр по этому пользователю</a>'
                  . ($hwid !== '' ? '<button type="button" class="btn ghost rl-copy" data-copy="' . h($hwid) . '">Копировать HWID</button>' : '')
                  . '</div>' : '')
              . '</div>';

        $out .= '<tr class="rowb">'
              . '<td><span class="tgl">›</span><template>' . $det . '</template></td>'
              . '<td class="dim mono" data-label="Время"><span data-fmt="H:i:s" data-ts="' . (int) ($r['ts_epoch'] ?? 0) . '">' . h(mb_substr((string) ($r['ts'] ?? ''), 11)) . '</span>' . ($dup > 1 ? '<span class="rep">×' . $dup . '</span>' : '') . '</td>'
              . '<td data-label="Решение">' . rl_dec_tag($dec, true, $meta) . $hv_tag . '</td>'
              . '<td data-label="Доп. подписка">' . rl_as_badge($as) . '</td>'
              . '<td data-label="Пользователь"><span class="u-cell"><span class="nm">' . $who . '</span>' . $sub . '</span></td>'
              . '<td data-label="Клиент"><span class="cl"><span class="c1"><span class="nm">' . ($cl['app'] !== '' ? h($cl['app']) : '<span class="dim">—</span>') . '</span>' . rl_cv_dot($cv) . '</span>'
              . ($cl['dev'] !== '' ? '<span class="c2">' . h($cl['dev']) . '</span>' : '') . '</span></td>'
              . '<td data-label="Запросов / сутки"><span class="cnt"><b>' . $day . '</b><span class="bar"><i style="width:' . (int) round($day / $max * 100) . '%"></i></span></span></td>'
              . '</tr>';
    }
    return $out;
}
