<?php
if (isset($_COOKIE['tzoff']) && (string) setting('rep_tzoff', '') === '') set_setting('rep_tzoff', (string) (max(-720, min(840, (int) $_COOKIE['tzoff'])) * 60));
if (rep_rebuild_active()) rep_rebuild_step(3.0);
rep_dday_backfill(2.0);
$rv_f      = rep_view_filters($_GET);
$rv_now    = time();
$rv_since  = rep_view_since($rv_f, $rv_now);
$rv_tot    = rep_view_totals($rv_f, $rv_since);
$rv_series = rep_view_series($rv_f, $rv_since, $rv_now);
$rv_isps   = rep_view_isps($rv_f, $rv_since);
$rv_panel  = rep_panel_index();
$rv_nodes  = rep_view_nodes($rv_f, $rv_since, $rv_panel);
rep_geo_backfill($rv_since);
rep_dev_fill();
$rv_mapd   = rep_view_map($rv_f, $rv_since, $rv_panel);
$rv_mx     = rep_view_matrix($rv_f, $rv_since);
$rv_hst    = rep_view_hist_stat($rv_since);
$rep_st    = rep_stats();
$rep_raw   = rep_raw_stats();
$rep_geo   = geoip_status();
$rv_node   = null;
foreach ($rv_nodes as $n) if ($n['nkey'] === $rv_f['node']) $rv_node = $n;
if ($rv_f['node'] !== '' && $rv_node === null) {
    foreach (rep_view_rows('SELECT nkey, type, server, port, name FROM rep_node WHERE nkey = ?', [$rv_f['node']]) as $n) {
        $rv_node = ['nkey' => $n['nkey'], 'name' => (string) (rep_view_node_names($rv_panel)[$n['nkey']] ?? $n['name']), 'type' => $n['type'], 'server' => $n['server'], 'port' => (int) $n['port']];
    }
}

$rv_dead_node = [];
$rv_dead_cl   = [];
foreach ($rv_mapd['nets'] as $x) {
    if (!$x[10]) continue;
    $rv_dead_cl[$rv_mapd['devs'][$x[0]]['s']] = true;
    foreach ($x[10] as $ni) $rv_dead_node[$rv_mapd['nodes'][$ni]['k']][$rv_mapd['devs'][$x[0]]['h']] = true;
}
$rv_names = [];
$rv_all_names = chan_names_map();
foreach ($rv_mapd['devs'] as $d) $rv_names[$d['s']] = (string) ($rv_all_names[$d['s']] ?? '');

$rv_url = function (array $over = []) use ($rv_f) {
    $q = ['tab' => 'reports'] + array_filter(array_merge(['p' => $rv_f['p'], 'kind' => $rv_f['kind'], 'plat' => $rv_f['plat'], 'cc' => $rv_f['cc'], 'node' => $rv_f['node']], $over), static fn($v) => $v !== '' && $v !== null);

    return '?' . http_build_query($q);
};
$rv_pct = static fn($x) => $x === null ? '—' : (($x * 100 < 10 ? number_format($x * 100, 1, ',', ' ') : (string) round($x * 100)) . ' %');
$rv_num = static fn($n) => number_format((int) $n, 0, ',', ' ');
$rv_bytes = static function ($b) {
    $b = (int) $b;
    foreach (['Б', 'КБ', 'МБ', 'ГБ', 'ТБ'] as $i => $u) {
        if ($b < 1024 ** ($i + 1) || $u === 'ТБ') return ($i === 0 ? $b : number_format($b / 1024 ** $i, $b / 1024 ** $i < 10 ? 1 : 0, ',', ' ')) . ' ' . $u;
    }
};
$rv_med = static fn($m) => [-1 => '—', 0 => '< 100 мс', 1 => '100–200 мс', 2 => '200–400 мс', 3 => '400–800 мс', 4 => '0,8–1,5 с', 5 => '> 1,5 с'][$m] ?? '—';
$rv_qfail = static function ($x) {
    if ($x === null) return 'q0';
    if ($x < .01) return 'q1';
    if ($x < .03) return 'q2';
    if ($x < .10) return 'q3';
    if ($x < .25) return 'q4';
    return 'q5';
};
$rv_qmed = static fn($m) => $m < 0 ? 'q0' : 'q' . min(5, $m + 1);
$rv_frz = static function ($s) {
    if ($s['fok'] + $s['ffr'] === 0) return '<span class="muted">—</span>';
    $out = [];
    if ($s['ffr'] > 0) $out[] = '<span class="rq q4" data-tip="Режется">✂ ' . (int) $s['ffr'] . '</span>';
    if ($s['fok'] > 0) $out[] = '<span class="rq q1" data-tip="Работает">✓ ' . (int) $s['fok'] . '</span>';

    return implode(' ', $out);
};
$rv_frzb = static function ($s, $nk = '', $asn = 0) use ($rv_frz) {
    if ($s['fok'] + $s['ffr'] === 0) return $rv_frz($s);
    $at = ($nk !== '' ? ' data-nk="' . h($nk) . '"' : '') . ((int) $asn > 0 ? ' data-asn="' . (int) $asn . '"' : '');
    $b  = static fn($v, $q, $ic, $n, $t) => '<button type="button" class="rq ' . $q . ' rv-frzbtn" data-v="' . $v . '"' . $at . ' data-tip="' . h($t . ': ' . $n . ' — показать устройства') . '">' . $ic . ' ' . (int) $n . '</button>';
    $out = [];
    if ($s['ffr'] > 0) $out[] = $b('fr', 'q4', '✂', $s['ffr'], 'Режется');
    if ($s['fok'] > 0) $out[] = $b('ok', 'q1', '✓', $s['fok'], 'Работает');

    return implode(' ', $out);
};
$rv_flag = static function ($cc) {
    if (!preg_match('~^[A-Z]{2}$~', (string) $cc)) return '';

    return '<span class="rv-fl">' . mb_chr(0x1F1E6 + ord($cc[0]) - 65) . mb_chr(0x1F1E6 + ord($cc[1]) - 65) . '</span>';
};
$rv_nflag = static fn($cc, $name) => preg_match('~^\s*[\x{1F1E6}-\x{1F1FF}]{2}~u', (string) $name) ? '' : $rv_flag($cc);
$rv_panel_of = static function ($server) use ($rv_panel) {
    $hit = $rv_panel[strtolower((string) $server)] ?? [];

    return is_array($hit) ? $hit : [];
};

$rv_per_t = [1 => 'за 24 часа', 7 => 'за 7 дней', 30 => 'за 30 дней'][$rv_f['p']] ?? 'за период';
$rv_win = static function ($w) use ($rv_per_t) {
    $t = [
        'p'  => [$rv_per_t, 'Сумма всех часов с замерами за выбранный период, с учётом фильтров сети и платформы.'],
        'pd' => [$rv_per_t, 'Считается целыми сутками, поэтому захватывает и начало первых суток периода. Фильтр платформы здесь не применяется.'],
        '48' => ['последние 48 ч устройств', 'В каждой сети устройства — 48 часов до её последнего часа с замерами, а не весь период. Период лишь отбирает сети, по которым пришёл отчёт. Проверка 16–20 — последняя, не старше 5 суток.'],
        '6'  => ['по последним отчётам', 'Молчание узла — по последним (до 6) часам с замерами в каждой сети устройства: ни одного ответа за эти часы. «Режется» — по последней проверке 16–20 не старше 5 суток: клиент повторяет её не раньше чем через 3 суток, а новый итог с того же устройства сразу заменяет прежний. Отчёт приходит не чаще раза в 6 часов, при плановом обновлении подписки, так что это не «прямо сейчас».'],
    ][$w];

    return '<span class="rv-win" data-tip="' . h($t[1]) . '"><svg class="rvi"><use href="#rvi-clock"/></svg>' . h($t[0]) . '</span>';
};

$rv_max = 1;
foreach ($rv_series['points'] as $pt) $rv_max = max($rv_max, $pt['pn']);
$rv_js = JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_INVALID_UTF8_SUBSTITUTE;
?>
    <link rel="stylesheet" href="assets/tab_reports.css?v=<?= substr(@md5_file(__DIR__ . '/../assets/tab_reports.css') ?: '0', 0, 10) ?>">

<svg width="0" height="0" style="position:absolute" aria-hidden="true">
  <symbol id="rvi-wifi" viewBox="0 0 24 24"><path d="M5 12.55a11 11 0 0 1 14.08 0"/><path d="M1.42 9a16 16 0 0 1 21.16 0"/><path d="M8.53 16.11a6 6 0 0 1 6.95 0"/><path d="M12 20h.01"/></symbol>
  <symbol id="rvi-mobile" viewBox="0 0 24 24"><path d="M2 20h.01"/><path d="M7 20v-4"/><path d="M12 20v-8"/><path d="M17 20V8"/><path d="M22 4v16"/></symbol>
  <symbol id="rvi-wired" viewBox="0 0 24 24"><rect x="16" y="16" width="6" height="6" rx="1"/><rect x="2" y="16" width="6" height="6" rx="1"/><rect x="9" y="2" width="6" height="6" rx="1"/><path d="M5 16v-3a1 1 0 0 1 1-1h12a1 1 0 0 1 1 1v3"/><path d="M12 12V8"/></symbol>
  <symbol id="rvi-other" viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"/><path d="M12 16v-4"/><path d="M12 8h.01"/></symbol>
  <symbol id="rvi-android" viewBox="0 0 24 24"><rect x="5" y="2" width="14" height="20" rx="2"/><path d="M12 18h.01"/></symbol>
  <symbol id="rvi-pc" viewBox="0 0 24 24"><rect x="2" y="3" width="20" height="14" rx="2"/><path d="M8 21h8"/><path d="M12 17v4"/></symbol>
  <symbol id="rvi-globe" viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"/><path d="M2 12h20"/><path d="M12 2a15.3 15.3 0 0 1 4 10 15.3 15.3 0 0 1-4 10 15.3 15.3 0 0 1-4-10 15.3 15.3 0 0 1 4-10z"/></symbol>
  <symbol id="rvi-xoct" viewBox="0 0 24 24"><polygon points="7.86 2 16.14 2 22 7.86 22 16.14 16.14 22 7.86 22 2 16.14 2 7.86 7.86 2"/><path d="m15 9-6 6"/><path d="m9 9 6 6"/></symbol>
  <symbol id="rvi-scissors" viewBox="0 0 24 24"><circle cx="6" cy="6" r="3"/><path d="M8.12 8.12 12 12"/><path d="M20 4 8.12 15.88"/><circle cx="6" cy="18" r="3"/><path d="M14.8 14.8 20 20"/></symbol>
  <symbol id="rvi-clock" viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"/><path d="M12 6v6l4 2"/></symbol>
  <symbol id="rvi-phone" viewBox="0 0 24 24"><rect x="5" y="2" width="14" height="20" rx="2"/><path d="m9 9 6 6"/><path d="m15 9-6 6"/></symbol>
  <symbol id="rvi-server" viewBox="0 0 24 24"><rect x="2" y="2" width="20" height="8" rx="2"/><rect x="2" y="14" width="20" height="8" rx="2"/><path d="M6 6h.01"/><path d="M6 18h.01"/></symbol>
  <symbol id="rvi-check" viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"/><path d="m9 12 2 2 4-4"/></symbol>
  <symbol id="rvi-x" viewBox="0 0 24 24"><path d="M18 6 6 18"/><path d="m6 6 12 12"/></symbol>
  <symbol id="rvi-chev" viewBox="0 0 24 24"><path d="m9 18 6-6-6-6"/></symbol>
  <symbol id="rvi-list" viewBox="0 0 24 24"><path d="M8 6h13"/><path d="M8 12h13"/><path d="M8 18h13"/><path d="M3 6h.01"/><path d="M3 12h.01"/><path d="M3 18h.01"/></symbol>
  <symbol id="rvi-pin" viewBox="0 0 24 24"><path d="M20 10c0 4.99-5.54 10.19-7.4 11.8a1 1 0 0 1-1.2 0C9.54 20.19 4 14.99 4 10a8 8 0 0 1 16 0"/><circle cx="12" cy="10" r="3"/></symbol>
  <symbol id="rvi-plus" viewBox="0 0 24 24"><path d="M5 12h14"/><path d="M12 5v14"/></symbol>
  <symbol id="rvi-minus" viewBox="0 0 24 24"><path d="M5 12h14"/></symbol>
  <symbol id="rvi-full" viewBox="0 0 24 24"><path d="M8 3H5a2 2 0 0 0-2 2v3"/><path d="M21 8V5a2 2 0 0 0-2-2h-3"/><path d="M3 16v3a2 2 0 0 0 2 2h3"/><path d="M16 21h3a2 2 0 0 0 2-2v-3"/></symbol>
  <symbol id="rvi-shrink" viewBox="0 0 24 24"><path d="M8 3v3a2 2 0 0 1-2 2H3"/><path d="M21 8h-3a2 2 0 0 1-2-2V3"/><path d="M3 16h3a2 2 0 0 1 2 2v3"/><path d="M16 21v-3a2 2 0 0 1 2-2h3"/></symbol>
  <symbol id="rvi-reset" viewBox="0 0 24 24"><path d="M3 12a9 9 0 1 0 9-9 9.75 9.75 0 0 0-6.74 2.74L3 8"/><path d="M3 3v5h5"/></symbol>
  <symbol id="rvi-user" viewBox="0 0 24 24"><path d="M19 21v-2a4 4 0 0 0-4-4H9a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></symbol>
</svg>

<div class="rvp">
<?php if (!rep_enabled()): ?>
    <div class="warn">Приём отчётов выключен — новые данные не приходят. Включается ниже, в блоке <a href="#repSettings">«Приём отчётов»</a><?= chan_enabled() ? '' : ', и нужен включённый <a href="?tab=clod">защищённый канал</a>' ?>.</div>
<?php endif; ?>
<?php if (rep_rebuild_active()): ?>
    <div class="warn" id="rvRbNote">Статистика пересобирается из сохранённых отчётов клиентов — цифры ниже пока неполные. <span id="rvRbProg"></span></div>
<?php elseif (rep_rebuild_need()): ?>
    <div class="warn" id="rvRbNote">После обновления узлы считаются по точке входа, а не по имени хоста: до пересборки один узел может числиться под несколькими именами. Сохранённые отчёты целы — пересборка ничего не потеряет. <button type="button" class="btn ghost" id="rvRbGo" style="margin-left:.4rem">Пересобрать статистику</button> <span id="rvRbProg"></span></div>
<?php endif; ?>

    <div class="card">
        <div class="rv-flt">
            <form method="get" class="rv-flt">
                <input type="hidden" name="tab" value="reports">
                <?php foreach (['cc', 'node'] as $k): if ($rv_f[$k] !== ''): ?><input type="hidden" name="<?= $k ?>" value="<?= h($rv_f[$k]) ?>"><?php endif; endforeach; ?>
                <span class="rv-seg">
                    <?php foreach ([1 => '24 часа', 7 => '7 дней', 30 => '30 дней'] as $p => $pt): ?>
                    <a class="<?= $rv_f['p'] === $p ? 'on' : '' ?>" href="<?= h($rv_url(['p' => $p])) ?>"><?= h($pt) ?></a>
                    <?php endforeach; ?>
                </span>
                <input type="hidden" name="p" value="<?= (int) $rv_f['p'] ?>">
                <select name="kind" onchange="this.form.submit()">
                    <option value="">Все сети</option>
                    <?php foreach (['home' => 'Домашний (Wi-Fi и кабель)', 'mobile' => 'Мобильная'] + ($rv_f['kind'] !== '' && !in_array($rv_f['kind'], ['home', 'mobile'], true) ? [$rv_f['kind'] => REP_VIEW_KINDS[$rv_f['kind']] ?? $rv_f['kind']] : []) as $k => $kt): ?><option value="<?= h($k) ?>"<?= $rv_f['kind'] === $k ? ' selected' : '' ?>><?= h($kt) ?></option><?php endforeach; ?>
                </select>
                <select name="plat" onchange="this.form.submit()">
                    <option value="">Все платформы</option>
                    <?php foreach (REP_VIEW_PLATS as $k => $kt): ?><option value="<?= h($k) ?>"<?= $rv_f['plat'] === $k ? ' selected' : '' ?>><?= h($kt) ?></option><?php endforeach; ?>
                </select>
                <?php if ($rv_f['cc'] !== ''): ?><a class="rv-chip" href="<?= h($rv_url(['cc' => ''])) ?>" data-tip="Снять фильтр"><?= $rv_flag($rv_f['cc']) ?> <span data-ccname="<?= h($rv_f['cc']) ?>"><?= h($rv_f['cc']) ?></span> ✕</a><?php endif; ?>
                <?php if ($rv_f['node'] !== ''): ?><a class="rv-chip" href="<?= h($rv_url(['node' => ''])) ?>" data-tip="Снять фильтр">Узел: <?= h($rv_node['name'] ?? $rv_f['node']) ?> ✕</a><?php endif; ?>
            </form>
            <span class="sp"></span>
            <form class="rv-flt" id="rvFind">
                <input type="text" id="rvQ" value="<?= h($rv_f['q']) ?>" placeholder="Имя, shortUuid или HWID" autocomplete="off">
                <button type="submit" class="btn ghost">Найти</button>
            </form>
        </div>

        <div class="rv-kpis">
            <div class="rv-kpi"><span class="k">Устройств</span><span class="v"><?= $rv_num($rv_tot['devices']) ?></span><span class="d">прислали отчёт за период</span></div>
            <div class="rv-kpi"><span class="k">Не отвечает узел</span><span class="v<?= $rv_dead_cl ? ' bad' : '' ?>"><?= $rv_num(count($rv_dead_cl)) ?></span><span class="d" data-tip="По последним (до 6) часам с замерами в каждой сети устройства, приславшего отчёт за период: узел не ответил ни на один пинг. Сеть, в которой устройство давно не было, тоже учитывается, пока её последний отчёт попадает в период.">клиентов, у кого узел молчит</span></div>
            <div class="rv-kpi"><span class="k">Пинги</span><span class="v"><?= $rv_num($rv_tot['pn']) ?></span><span class="d">неудачных <span class="rq <?= $rv_qfail($rv_tot['fail']) ?>"><?= h($rv_pct($rv_tot['fail'])) ?></span></span></div>
            <div class="rv-kpi"><span class="k">Медианный пинг</span><span class="v" style="font-size:1.15rem"><?= h($rv_med($rv_tot['med'])) ?></span><span class="d">по <?= $rv_num($rv_tot['nodes']) ?> узлам</span></div>
            <div class="rv-kpi"><span class="k">Проверка 16–20</span><span class="v" style="font-size:1.05rem"><?= $rv_frzb($rv_tot) ?></span><span class="d" data-tip="Сколько проверок за период закончились так. Это число проверок, а не устройств. Нажмите на число — у каких устройств, в какой сети и до какого узла.">проверок за период: режется · работает</span></div>
            <div class="rv-kpi"><span class="k">Трафик через узлы</span><span class="v"><?= h($rv_bytes($rv_tot['bytes'])) ?></span><span class="d">у клиентов с отчётами</span></div>
        </div>
        <?php if ((int) $rep_st['last'] > 0): ?><p class="muted rv-fresh"><svg class="rvi"><use href="#rvi-clock"/></svg><span>Последний отчёт пришёл <b class="ct-ago" data-ts="<?= (int) $rep_st['last'] ?>"><?= h(date('d.m H:i', (int) $rep_st['last'])) ?></b>. Устройство присылает отчёт не чаще раза в 6 часов, при плановом обновлении подписки, и только за закрытые часы, поэтому данные отстают от реального времени минимум на час, обычно на несколько часов.</span></p><?php endif; ?>
    </div>

    <div class="card">
        <div class="loghead"><h2>Карта клиентов</h2><?= $rv_win('48') ?>
            <div class="rv-flt"><span class="rv-seg" id="rvMetric"><button type="button" class="on" data-m="fail">Неудачные пинги</button><button type="button" data-m="med">Медианный пинг</button><button type="button" data-m="frz">Проверка 16–20</button></span></div>
        </div>
        <p class="muted" style="font-size:.82rem">Точка — клиенты в регионе. Регион устройства — где оно провело больше всего часов, по домашним сетям (Wi-Fi, кабель), если они есть: динамические адреса и мобильный оператор устройство не переносят, сеть в другой стране показывается отдельно; число — устройств, цвет — худшее состояние среди них. Регион закрашен по выбранной метрике. Нажмите на точку или регион — список клиентов, на клиента — его устройства, сети и пинги.</p>
        <div class="rv-mgrid">
            <div>
                <div class="rv-mapbox" id="rvMapBox">
                    <svg class="rv-map" id="rvMap" viewBox="0 0 1000 540" xmlns="http://www.w3.org/2000/svg"><g id="rvGR"></g><g id="rvGC"></g></svg>
                    <div class="rv-dots" id="rvDots"></div>
                    <div class="rv-tip" id="rvTip"></div>
                    <div class="rv-pop" id="rvPop"></div>
                    <div class="rv-zoom" role="group" aria-label="Масштаб карты">
                        <button type="button" id="rvZin" aria-label="Приблизить" data-tip="Приблизить"><svg class="rvi"><use href="#rvi-plus"/></svg></button>
                        <button type="button" id="rvZout" aria-label="Отдалить" data-tip="Отдалить" disabled><svg class="rvi"><use href="#rvi-minus"/></svg></button>
                        <button type="button" id="rvZreset" aria-label="Вся карта" data-tip="Вся карта" hidden><svg class="rvi"><use href="#rvi-reset"/></svg></button>
                        <button type="button" id="rvZfs" aria-label="Во весь экран" data-tip="Во весь экран"><svg class="rvi"><use href="#rvi-full"/></svg></button>
                    </div>
                    <div class="rv-zhint" id="rvZhint">Нажмите на карту или держите Ctrl, чтобы приближать колёсиком</div>
                </div>
                <div class="rv-legend" id="rvLegend"></div>
                <p class="muted" style="font-size:.78rem;margin:.4rem 0 0">Регион — <?= function_exists('geoip_ipinfo') && geoip_ipinfo() ? 'по ipinfo.io (новые адреса появляются на карте, когда ipinfo ответит)' : 'по базе городов' . (!empty($rep_geo['city']['ok']) ? '' : ' (базы сейчас нет — точки появятся после её скачивания и новых отчётов)') ?>. У мобильных операторов адрес часто числится в точке выхода оператора (Москва, Санкт-Петербург, Новосибирск), а не там, где абонент.<?= $rv_mapd['cut'] ? ' Показана часть данных — сузьте период или фильтры.' : '' ?></p>
            </div>
            <div class="rv-side" id="rvSide"></div>
        </div>
    </div>

    <div class="card">
        <div class="loghead"><h2>Что не работает сейчас</h2><?= $rv_win('6') ?></div>
        <p class="muted" style="font-size:.82rem">По последним отчётам устройств. Узел молчит у большинства клиентов одного провайдера, а у других провайдеров работает — блок у провайдера; молчит только у одного клиента во всех его сетях — дело в устройстве; пинг есть, а проверка 16–20 режется — DPI рвёт соединение после первых килобайт.</p>
        <div id="rvIncs"></div>
    </div>

    <div class="card" id="rvMxCard">
        <div class="loghead"><h2>Узлы × провайдеры</h2><?= $rv_win('48') ?></div>
        <p class="muted" style="font-size:.82rem">Строка — узел, столбец — провайдер клиентов (AS), по последнему состоянию устройств за период. В ячейке — доля неудачных пингов и медиана; заштриховано и «N/M» — в стольких сетях из M узел не отвечает совсем. Нажмите на ячейку — кто именно, в какой сети и как менялось за 48 часов.</p>
        <div class="rv-mxbar"><span class="rv-seg" id="rvMxKind"><button type="button" data-k="">Все сети</button><button type="button" data-k="home" data-tip="Wi-Fi и кабель — домашний интернет">Домашний</button><button type="button" data-k="mobile">Мобильная</button></span><span class="muted" id="rvMxNote"></span></div>
        <div id="rvMxT"></div>
        <div class="rv-mxd" id="rvMxd"><span class="muted" style="font-size:.82rem">Выберите ячейку — здесь появятся сети этого провайдера и их пинги до узла.</span></div>
    </div>

    <div class="card">
        <div class="loghead"><h2>Пинги по <?= $rv_series['step'] === 3600 ? 'часам' : 'суткам' ?><?= $rv_node ? ' — ' . h($rv_node['name'] !== '' ? $rv_node['name'] : $rv_node['server']) : '' ?></h2><?= $rv_win('p') ?></div>
        <?php
        $pts = $rv_series['points'];
        $cnt = max(1, count($pts));
        $W = 1000; $H = 150; $bw = $W / $cnt;
        $rv_dt = static fn($fmt, $t) => $rv_series['step'] === 3600 ? date($fmt, $t) : gmdate($fmt, $t + $rv_series['tz']);
        ?>
        <?php $rv_any = array_sum(array_column($pts, 'pn')) > 0; ?>
        <?php if (!$rv_any): ?><p class="muted" style="margin:.4rem 0 0">Нет пингов за период.</p><?php endif; ?>
        <div<?= $rv_any ? '' : ' hidden' ?>>
        <svg class="rv-chart" viewBox="0 0 <?= $W ?> <?= $H ?>" preserveAspectRatio="none" data-n="<?= $cnt ?>">
            <line class="gl" x1="0" y1="<?= $H ?>" x2="<?= $W ?>" y2="<?= $H ?>"/>
            <?php foreach ($pts as $i => $pt):
                if ($pt['pn'] <= 0) continue;
                $x = $i * $bw + $bw * .1;
                $w = max(1, $bw * .8);
                $hOk = ($pt['pn'] - $pt['pf']) / $rv_max * ($H - 6);
                $hBad = $pt['pf'] / $rv_max * ($H - 6);
                $tr = ' — пингов ' . $pt['pn'] . ', неудачных ' . $pt['pf'] . ($pt['fail'] !== null ? ' (' . $rv_pct($pt['fail']) . ')' : '') . ', медиана ' . $rv_med($pt['med']);
                $tt = $rv_dt($rv_series['step'] === 3600 ? 'd.m H:00' : 'd.m', $pt['t']) . $tr;
            ?>
            <g data-i="<?= $i ?>" data-tip="<?= h($tt) ?>"<?= $rv_series['step'] === 3600 ? ' data-ts="' . (int) $pt['t'] . '" data-tipr="' . h($tr) . '"' : '' ?>>
                <rect class="hit" x="<?= round($i * $bw, 1) ?>" y="0" width="<?= round(max(1, $bw), 1) ?>" height="<?= $H ?>"/>
                <rect class="ok" x="<?= round($x, 1) ?>" y="<?= round($H - $hOk - $hBad, 1) ?>" width="<?= round($w, 1) ?>" height="<?= round($hOk, 1) ?>"/>
                <?php if ($hBad > 0): ?><rect class="bad" x="<?= round($x, 1) ?>" y="<?= round($H - $hBad, 1) ?>" width="<?= round($w, 1) ?>" height="<?= round(max($hBad, 1), 1) ?>"/><?php endif; ?>
            </g>
            <?php endforeach; ?>
        </svg>
        <div class="rv-cax">
            <?php
            $marks = $rv_series['step'] === 3600 ? ($rv_f['p'] === 1 ? 6 : 24) : 5;
            foreach ($pts as $i => $pt):
                if ($i % $marks !== 0 || $i * $bw > $W - 40) continue; ?>
            <span style="left:<?= round($i / $cnt * 100, 2) ?>%"<?= $rv_series['step'] === 3600 ? ' data-ts="' . (int) $pt['t'] . '" data-f="' . ($rv_f['p'] === 1 ? 'hm' : 'dm') . '"' : '' ?>><?= h($rv_dt($rv_series['step'] === 3600 && $rv_f['p'] === 1 ? 'H:00' : 'd.m', $pt['t'])) ?></span>
            <?php endforeach; ?>
        </div>
        <div class="rv-csel" id="rvCsel" aria-live="polite"></div>
        <div class="rv-legend"><span><i style="background:var(--accent);opacity:.55"></i>удачные</span><span><i style="background:var(--rq5)"></i>неудачные</span><span class="rv-hint-m">Наведите на столбец — подробности.</span><span class="rv-hint-t">Нажмите на столбец или проведите пальцем — подробности над легендой.</span></div>
        </div>
    </div>

    <div class="card">
        <div class="loghead"><h2>Провайдеры клиентов (<?= count($rv_isps) ?>)</h2><?= $rv_win('pd') ?></div>
        <p class="muted" style="font-size:.82rem">Провайдер — номер автономной системы (AS) по адресу клиента; название из базы GeoIP может ошибаться, номер AS и адрес — нет. Нажмите на строку, чтобы увидеть адреса.<?= $rv_f['plat'] !== '' ? ' Фильтр по платформе к провайдерам не применяется.' : '' ?></p>
        <?php if (!$rv_isps): ?>
        <p class="muted">Нет данных за период.</p>
        <?php else: ?>
        <div class="rv-wrap"><table class="logtbl rv-tbl">
            <thead><tr><th>Страна</th><th>Провайдер (AS)</th><th class="num">Адресов</th><th class="num">Устройств</th><th class="num">Пингов</th><th class="num">Неудачи</th><th>Медиана</th><th>16–20</th><th class="num">Трафик</th></tr></thead>
            <tbody>
            <?php foreach ($rv_isps as $isp): ?>
            <tr>
                <td><a href="<?= h($rv_url(['cc' => $isp['cc']])) ?>" style="text-decoration:none"><?= $rv_flag($isp['cc']) ?> <span data-ccname="<?= h($isp['cc']) ?>"><?= h($isp['cc'] ?: '—') ?></span></a></td>
                <td><details><summary><b><?= $isp['asn'] > 0 ? 'AS' . (int) $isp['asn'] : 'AS —' ?></b> <?= h($isp['org'] ?: '—') ?> <span class="muted">▾</span></summary>
                    <table class="rv-ips"><tbody>
                    <?php foreach ($isp['ips'] as $ip): ?>
                    <tr><td><code><?= h($ip['ip']) ?></code><span class="sub"><?= $isp['asn'] > 0 ? 'AS' . (int) $isp['asn'] : '' ?> <?= h($ip['org']) ?></span></td>
                        <td class="num"><?= $rv_num($ip['pn']) ?></td>
                        <td><span class="rq <?= $rv_qfail($ip['fail']) ?>"><?= h($rv_pct($ip['fail'])) ?></span></td>
                        <td><span class="rq <?= $rv_qmed($ip['med']) ?>"><?= h($rv_med($ip['med'])) ?></span></td>
                        <td><?= $rv_frz($ip) ?></td>
                        <td class="muted"><?= h(gmdate('d.m', $ip['last'] + rep_tzoff())) ?></td></tr>
                    <?php endforeach; ?>
                    </tbody></table></details></td>
                <td class="num"><?= $rv_num(count($isp['ips'])) ?></td>
                <td class="num"><?= $rv_num($isp['devices']) ?></td>
                <td class="num"><?= $rv_num($isp['pn']) ?></td>
                <td class="num"><span class="rq <?= $rv_qfail($isp['fail']) ?>"><?= h($rv_pct($isp['fail'])) ?></span></td>
                <td><span class="rq <?= $rv_qmed($isp['med']) ?>"><?= h($rv_med($isp['med'])) ?></span></td>
                <td><?= $rv_frzb($isp, '', (int) $isp['asn']) ?></td>
                <td class="num"><?= h($rv_bytes($isp['bytes'])) ?></td>
            </tr>
            <?php endforeach; ?>
            </tbody>
        </table></div>
        <?php endif; ?>
    </div>

    <div class="card">
        <div class="loghead"><h2>Узлы (<?= count($rv_nodes) ?>)</h2><?= $rv_win('p') ?><span class="sp" style="flex:1"></span><?php if (count($rv_nodes) > 1): ?><span class="rv-seg" id="rvNdSort"><button type="button" class="on" data-s="fail">Сначала проблемные</button><button type="button" data-s="b">Сначала популярные</button></span><?php endif; ?></div>
        <p class="muted" style="font-size:.82rem">«Трафик» — сколько прошло через узел у клиентов с отчётами и его доля от трафика всех узлов: видно, какими узлами реально пользуются. Сверху — узлы с наибольшей долей неудачных пингов. «Молчит у» — у скольких устройств узел не ответил ни на один пинг в последних часах с замерами (до 6). «Хуже всего» — страна и провайдер клиентов, у которых этому узлу хуже всего (от <?= REP_VIEW_MIN_PINGS ?> пингов); адреса, у которых провайдер не определился, тут не учитываются. Нажмите на узел — график и провайдеры только по нему.</p>
        <?php if (!$rv_nodes): ?>
        <p class="muted">Нет данных за период.</p>
        <?php else: ?>
        <div class="rv-wrap"><table class="logtbl rv-tbl">
            <thead><tr><th>Узел</th><th>В панели</th><th class="num">Пингов</th><th class="num">Неудачи</th><th>Медиана</th><th>16–20</th><th class="num" data-tip="По последним (до 6) часам с замерами в каждой сети устройства, приславшего отчёт за период: узел не ответил ни на один пинг. Сеть, в которой устройство давно не было, тоже учитывается, пока её последний отчёт попадает в период.">Молчит у</th><th class="num" data-tip="<?= $rv_f['node'] !== '' ? 'Трафик через узел за период.' : 'Трафик через узел за период и его доля от трафика всех узлов при тех же фильтрах.' ?>">Трафик<?= $rv_f['node'] !== '' ? '' : ' · доля' ?></th><th>Хуже всего</th></tr></thead>
            <tbody id="rvNdBody">
            <?php $rv_btot = max(1, array_sum(array_column($rv_nodes, 'bytes'))); foreach ($rv_nodes as $n): $pnl = $rv_panel_of($n['server']); $nd = count($rv_dead_node[$n['nkey']] ?? []); $rv_sh = $n['bytes'] / $rv_btot; ?>
            <tr data-b="<?= (int) $n['bytes'] ?>">
                <td class="rv-node"><a href="<?= h($rv_url(['node' => $n['nkey']])) ?>"><?= h($n['name'] !== '' ? $n['name'] : $n['server']) ?></a>
                    <span class="sub"><?= h(rep_proto_label($n['type'], $n['server'], $n['port'])) ?></span></td>
                <td><?php if ($pnl): foreach ($pnl as $pn): ?><div><?= $rv_nflag($pn['cc'], $pn['name']) ?> <?= h($pn['name']) ?></div><?php endforeach; else: ?><span class="muted">—</span><?php endif; ?></td>
                <td class="num"><?= $rv_num($n['pn']) ?></td>
                <td class="num"><span class="rq <?= $rv_qfail($n['fail']) ?>"><?= h($rv_pct($n['fail'])) ?></span></td>
                <td><span class="rq <?= $rv_qmed($n['med']) ?>"><?= h($rv_med($n['med'])) ?></span></td>
                <td><?= $rv_frzb($n, $n['nkey']) ?></td>
                <td class="num"><?= $nd > 0 ? '<button type="button" class="rq q5 rv-deadbtn" data-nk="' . h($n['nkey']) . '" data-tip="Показать, у кого">' . $rv_num($nd) . ' устр.</button>' : '<span class="muted">—</span>' ?></td>
                <td class="num"><?php if ($n['bytes'] > 0 && $rv_f['node'] !== ''): ?><?= h($rv_bytes($n['bytes'])) ?><?php elseif ($n['bytes'] > 0): ?><div class="rv-share"><?= h($rv_bytes($n['bytes'])) ?><span class="bar"><i style="width:<?= round($rv_sh * 100, 1) ?>%"></i></span><span class="pc"><?= h($rv_pct($rv_sh)) ?></span></div><?php else: ?><span class="muted">—</span><?php endif; ?></td>
                <td><?php if ($n['worst'] && $n['worst']['fail'] > 0): ?><?= $rv_flag($n['worst']['cc']) ?> <span data-tip="<?= h('AS' . (int) $n['worst']['asn'] . ($n['worst']['org'] !== '' ? ' · ' . $n['worst']['org'] : '') . ' — ' . $rv_num($n['worst']['pn']) . ' пингов') ?>"><?= h($n['worst']['org'] !== '' ? $n['worst']['org'] : 'AS' . (int) $n['worst']['asn']) ?></span> <span class="rq <?= $rv_qfail($n['worst']['fail']) ?>"><?= h($rv_pct($n['worst']['fail'])) ?></span><?php else: ?><span class="muted">—</span><?php endif; ?></td>
            </tr>
            <?php endforeach; ?>
            </tbody>
        </table></div>
        <?php endif; ?>
    </div>

    <div class="card" id="repSettings">
        <h2 style="margin-top:0;font-size:1rem">Приём отчётов</h2>
        <p class="muted">Клиенты Clod Clash с защищённой подпиской после планового обновления, не чаще раза в 6 часов, присылают отчёт: итоги проверки 16–20, пинги узлов, трафик по узлам, тип сети (Wi-Fi, мобильная, провод) и внешний IP, с которого делались замеры. Отчёт едет только по защищённому каналу. Пока тумблер выключен, прослойка отвечает клиенту «не принимаю», и он ничего не теряет — данные полежат у него до следующей попытки.</p>
        <form method="post" data-autosave>
            <input type="hidden" name="csrf" value="<?= h($token) ?>">
            <input type="hidden" name="action" value="save_clod_rep">
            <div class="ctg">
            <div class="set-row">
                <div class="set-info"><div class="set-t">Принимать отчёты</div><div class="set-d">Работает только при включённом главном выключателе защищённого канала. Клиенты копят замеры, только пока приём включён: узнают об этом при обновлении подписки, а выключенный приём стирает у них накопленное.</div></div>
                <label class="switch"><input type="checkbox" name="rep_enabled" <?= setting('rep_enabled', '0') === '1' ? 'checked' : '' ?> <?= chan_ext_ok() ? '' : 'disabled' ?>><span class="sl"></span></label>
            </div>
            <div class="set-row">
                <div class="set-info"><div class="set-t">Сколько дней хранить</div><div class="set-d">Старше — удаляется само. От 7 до 365.</div></div>
                <input type="number" name="rep_keep_days" min="7" max="365" value="<?= (int) rep_keep_days() ?>">
            </div>
            </div>
        </form>
        <table class="logtbl" style="margin-top:1rem">
            <tbody>
            <tr><td style="width:2.2rem"><?= (int) $rep_st['week'] > 0 ? '✅' : '—' ?></td>
                <td>Устройств с отчётами: за сутки <b><?= (int) $rep_st['day'] ?></b>, за неделю <b><?= (int) $rep_st['week'] ?></b><?php if ((int) $rep_st['last'] > 0): ?> · последний отчёт <span class="ct-time" data-ts="<?= (int) $rep_st['last'] ?>"><?= h(date('Y-m-d H:i', (int) $rep_st['last'])) ?></span><?php endif; ?></td></tr>
            </tbody>
        </table>
        <p class="muted" style="font-size:.8rem;margin-top:.6rem">Страна, провайдер и регион в отчётах — по базам GeoIP; их настройки и обновление — на вкладке <a href="?tab=geoip">«Геобазы»</a>.</p>
        <div class="set-row" style="margin-top:1rem">
            <div class="set-info"><div class="set-t">Сырые отчёты</div><div class="set-d" id="rvRawInfo"><?php if ($rep_raw['n'] > 0): ?>Хранится <b><?= $rv_num($rep_raw['n']) ?></b> <?= h(['отчёт', 'отчёта', 'отчётов'][($rep_raw['n'] % 10 === 1 && $rep_raw['n'] % 100 !== 11) ? 0 : (($rep_raw['n'] % 10 >= 2 && $rep_raw['n'] % 10 <= 4 && ($rep_raw['n'] % 100 < 10 || $rep_raw['n'] % 100 >= 20)) ? 1 : 2)]) ?> с <span class="ct-time" data-ts="<?= (int) $rep_raw['first'] ?>"><?= h(date('Y-m-d H:i', (int) $rep_raw['first'])) ?></span>, <?= h($rv_bytes($rep_raw['bytes'])) ?> до сжатия.<?php if ($rep_raw['old'] > 0): ?> Из них <b><?= $rv_num($rep_raw['old']) ?></b> — от клиентов старее Android 0.1.23-alpha.7 и ПК 0.1.12-alpha.5: они не различают узлы на одном адресе и порту (мосты), поэтому в статистику не идут.<?php endif; ?><?php else: ?>Пока нет ни одного.<?php endif; ?> Каждый отчёт клиента хранится как пришёл, вся статистика строится из них. Срок хранения — тот же.</div></div>
            <div class="rv-rbb">
                <button type="button" class="btn ghost" id="rvRebuild" data-csrf="<?= h($token) ?>" data-active="<?= rep_rebuild_active() ? '1' : '' ?>" data-tip="Сводки стираются и заново раскладываются из сохранённых сырых отчётов по порядку. Что пришло до появления сырых отчётов, пересобрать не из чего — это удалится."><?= rep_rebuild_active() ? 'Продолжить пересборку' : 'Пересобрать статистику' ?></button>
                <button type="button" class="btn ghost" id="rvClear" data-tip="Удалить сырые отчёты и всю статистику, собранную из них">Очистить статистику</button>
            </div>
        </div>
    </div>
</div>

<div id="rvClrDlg" class="modal-overlay">
    <div class="modal" role="dialog" aria-modal="true" aria-labelledby="rvClrT">
        <div class="modal-head"><span id="rvClrT">Очистить статистику</span><button type="button" class="modal-x" id="rvClrX" aria-label="Закрыть">×</button></div>
        <div class="modal-body">
            <form method="post" id="rvClrForm">
                <input type="hidden" name="csrf" value="<?= h($token) ?>">
                <input type="hidden" name="action" value="rep_clear">
                <div class="rv-clr">
                    <div class="bad"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 6h18"/><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6"/><path d="M8 6V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/></svg><span><b>Удалятся все отчёты Clod Clash</b> — сырые отчёты и всё, что из них собрано: карта, узлы, устройства, провайдеры.</span></div>
                    <div class="bad"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 12a9 9 0 1 0 9-9 9.75 9.75 0 0 0-6.74 2.74L3 8"/><path d="M3 3v5h5"/></svg><span>Вернуть можно только из бэкапа.</span></div>
                    <div><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"/><path d="M12 16v-4"/><path d="M12 8h.01"/></svg><span>Настройки приёма не меняются<?= rep_enabled() ? ', новые отчёты клиентов продолжат приходить' : '' ?>.</span></div>
                </div>
                <div class="rv-clrw"><label for="rvClrWord">Чтобы подтвердить, введите слово <b>очистить</b></label><input type="text" id="rvClrWord" name="word" autocomplete="off"></div>
                <div class="dlg-actions"><button type="button" class="btn ghost" id="rvClrNo">Отменить</button><button type="submit" class="btn danger" id="rvClrGo" disabled>Очистить</button></div>
            </form>
        </div>
    </div>
</div>

<div class="rv-drw-bg" id="rvDrwBg"></div>
<div class="rv-mod rvp" id="rvMod" role="dialog" aria-modal="true" aria-label="Устройства"></div>
<aside class="rv-drw rvp" id="rvDrw" aria-label="Клиент"></aside>

    <script src="assets/cis.js?v=<?= substr(@md5_file(__DIR__ . '/../assets/cis.js') ?: '0', 0, 10) ?>"></script>
    <script src="assets/cisname.js?v=<?= substr(@md5_file(__DIR__ . '/../assets/cisname.js') ?: '0', 0, 10) ?>"></script>
    <script>window.RV_CFG = <?= json_encode([
        'map' => $rv_mapd,
        'hst' => $rv_hst,
        'names' => (object) $rv_names,
        'q' => $rv_f['q'],
        'per' => $rv_per_t,
        'mx' => $rv_mx,
        'mxKind' => $rv_f['kind'],
        'mxQuery' => http_build_query(array_filter(['p' => $rv_f['p'], 'plat' => $rv_f['plat'], 'cc' => $rv_f['cc'], 'node' => $rv_f['node']], static fn($v) => $v !== '' && $v !== null)),
        'cellQuery' => http_build_query(array_filter(['p' => $rv_f['p'], 'kind' => $rv_f['kind'], 'plat' => $rv_f['plat'], 'cc' => $rv_f['cc']], static fn($v) => $v !== '' && $v !== null)),
        'recheck' => REP_VIEW_RECHECK,
    ], $rv_js) ?>;</script>
    <script src="assets/tab_reports.js?v=<?= substr(@md5_file(__DIR__ . '/../assets/tab_reports.js') ?: '0', 0, 10) ?>"></script>
