<?php
$wg_uc = wglease_user_cache();
$wgx_members = [];
foreach ($sqcfg_squads as $s) $wgx_members[$s['uuid']] = (int) $s['members'];
$wgx_sizing = $sqcfg_sizing['rows'] ?? [];
$wgx_lz = []; $wgx_lany = [];
foreach ($sqcfg_leases as $l) {
    $lp = (int) $l['manual'] === 1 ? '__manual__' : (string) $l['pool_id'];
    $lk = $lp . ':' . (int) $l['config_id'];
    if (!isset($wgx_lz[$lk]) || (int) $l['manual'] === 1) $wgx_lz[$lk] = $l;
    $lc = (int) $l['config_id'];
    if (!isset($wgx_lany[$lc]) || (int) $l['manual'] === 1) $wgx_lany[$lc] = $l;
}
$wgx_cfg = [];
$wgx_cell = [];
$wgx_pools = [];
foreach ($sqcfg_squads as $s) $wgx_pools[$s['uuid']] = ['mode' => $sqcfg_modes[$s['uuid']] ?? wglease_mode($s['uuid']), 'groups' => [], 'vers' => [], 'n' => 0];
$wgx_kpi = ['all' => 0, 'used' => 0, 'free' => 0, 'shared' => 0, 'off' => 0, 'v3' => 0];
$wgx_cnt = ['' => 0, 'free' => 0, 'used' => 0, 'all' => 0, 'off' => 0];
$sqcfg_edit = [];
foreach ($sqcfg_wg as $c) {
    $id = (int) $c['id'];
    $pn = json_decode((string) ($c['parsed'] ?? ''), true);
    $pn = is_array($pn) ? $pn : [];
    $t = (string) ($c['type'] ?? '');
    $ver = $t === 'amneziawg' ? awg_version($pn) : '';
    $vl = $t === 'amneziawg' ? ('AWG ' . $ver) : 'WG';
    $sqs = squadconf_squads_of($c);
    if (!$sqs) $sqs = ['__manual__'];
    $grp = trim((string) ($c['grp'] ?? ''));
    $on = (int) $c['enabled'] === 1;
    $busy = false; $free = false; $shared = false;
    foreach ($sqs as $pk) {
        $mode = $pk === '__manual__' ? 'manual' : ($sqcfg_modes[$pk] ?? wglease_mode($pk));
        $lz = $mode === 'shared' ? null : ($wgx_lz[$pk . ':' . $id] ?? ($wgx_lany[$id] ?? null));
        $st = !$on ? 'off' : ($lz ? 'used' : ($mode === 'shared' ? 'all' : 'free'));
        if ($st === 'used') $busy = true;
        if ($st === 'free') $free = true;
        if ($st === 'all') $shared = true;
        $wgx_cnt[''] ++; $wgx_cnt[$st]++;
        $su = $lz ? trim((string) ($lz['short_uuid'] ?? '')) : '';
        $hw = $lz ? (string) ($lz['hwid'] ?? '') : '';
        $dev = ($su !== '' && $hw !== '' && !empty($wg_uc[$su]['d'][$hw])) ? $wg_uc[$su]['d'][$hw] : null;
        $lua = $lz ? trim((string) ($lz['ua'] ?? '')) : '';
        $wgx_cell[$pk . ':' . $id] = [
            'id' => $id, 'n' => (string) ($c['name'] ?? ''), 'v' => $vl, 'vc' => awg_ver_class($vl), 'p' => $pk, 'sq' => array_values($sqs), 'g' => $grp,
            'ep' => (string) ($pn['peer']['Endpoint'] ?? ''), 'st' => $st, 'on' => $on ? 1 : 0,
            'su' => $su, 'u' => ($su !== '' && !empty($wg_uc[$su]['u'])) ? (string) $wg_uc[$su]['u'] : '', 'hw' => $hw,
            'dm' => $dev ? (string) ($dev['m'] ?? '') : '', 'dp' => $hw !== '' ? (string) ($dev['p'] ?? ($sqcfg_hwid_plat[$hw] ?? '')) : '',
            'cl' => squadconf_client_label($lua), 'seen' => $lz ? (int) ($lz['seen_ts'] ?? 0) : 0,
            'man' => $lz ? (int) ($lz['manual'] ?? 0) : 0,
        ];
        if (!isset($wgx_pools[$pk])) $wgx_pools[$pk] = ['mode' => $mode, 'groups' => [], 'vers' => [], 'n' => 0];
        $gk = $grp !== '' ? $grp : ($t === 'amneziawg' ? 'AWG' : 'WG');
        if (!isset($wgx_pools[$pk]['groups'][$gk])) $wgx_pools[$pk]['groups'][$gk] = ['label' => $grp, 'ids' => [], 'on' => 0, 'free' => 0, 'vers' => []];
        $wgx_pools[$pk]['groups'][$gk]['ids'][] = $id;
        $wgx_pools[$pk]['groups'][$gk]['vers'][$vl] = true;
        if ($on) $wgx_pools[$pk]['groups'][$gk]['on']++;
        if ($st === 'free') $wgx_pools[$pk]['groups'][$gk]['free']++;
        $wgx_pools[$pk]['vers'][$vl] = true;
        $wgx_pools[$pk]['n']++;
    }
    $wgx_cfg[$id] = ['n' => (string) ($c['name'] ?? ''), 'v' => $vl, 'busy' => $busy];
    $sqcfg_edit[$id] = ['squads' => array_values($sqs), 'name' => (string) ($c['name'] ?? ''), 'raw' => (string) $c['raw'], 'grp' => $grp];
    $wgx_kpi['all']++;
    if (!$on) $wgx_kpi['off']++; elseif ($busy) $wgx_kpi['used']++; elseif ($free) $wgx_kpi['free']++; elseif ($shared) $wgx_kpi['shared']++;
    if ($ver === '3.0' || $ver === '3.1') $wgx_kpi['v3']++;
}
$wgx_order = array_values(array_filter(array_keys($wgx_pools), fn($pk) => $pk !== '__manual__'));
$wgx_filled = array_values(array_filter($wgx_order, fn($pk) => $wgx_pools[$pk]['n'] > 0));
$wgx_idle = fn($pk) => isset($wgx_members[$pk]) && $wgx_members[$pk] === 0;
$wgx_empty = array_values(array_filter($wgx_order, $wgx_idle));
$wgx_man = array_values(array_filter($sqcfg_leases, fn($l) => (int) $l['manual'] === 1));
$wgx_man_cfgs = $wgx_pools['__manual__']['n'] ?? 0;
$wgx_cards = array_merge(
    array_filter($wgx_filled, fn($pk) => !$wgx_idle($pk)),
    $wgx_man_cfgs || $wgx_man ? ['__manual__'] : [],
    array_filter($wgx_order, fn($pk) => !$wgx_idle($pk) && $wgx_pools[$pk]['n'] === 0)
);
$wgx_need = function ($pk) use ($wgx_sizing, $wgx_pools) {
    $r = $wgx_sizing[$pk] ?? null;
    if (!$r) return null;
    $m = $wgx_pools[$pk]['mode'] ?? 'shared';
    if ($m === 'users') return (int) ($r['active'] ?? 0);
    if ($m === 'devices') return (int) ($r['devices'] ?? 0);
    return null;
};
$wgx_panel_ok = $sqcfg_squads_err === '' && $sqcfg_squads;
$wgx_pname = fn($pk) => $pk === '__manual__' ? $sqcfg_names['__manual__'] : ($sqcfg_names[$pk] ?? ($wgx_panel_ok ? 'Сквад удалён из панели' : ('Сквад ' . mb_substr($pk, 0, 8) . '…')));
$wgx_except = squadconf_wg_except();
$wgx_sq_all = $sqcfg_squads;
foreach ($wgx_order as $pk) if (!isset($sqcfg_names[$pk])) $wgx_sq_all[] = ['uuid' => $pk, 'name' => $wgx_pname($pk), 'members' => ''];
$wgx_names = ['__manual__' => $wgx_pname('__manual__')];
foreach ($wgx_order as $pk) $wgx_names[$pk] = $wgx_pname($pk);
?>
    <?php include __DIR__ . '/_sqcfg_css.php'; ?>
    <link rel="stylesheet" href="assets/tab_wg_pool.css?v=<?= substr(@md5_file(__DIR__ . '/../assets/tab_wg_pool.css') ?: '0', 0, 10) ?>">

<div class="wgx">
    <div class="card">
        <div class="wgx-top">
            <div class="wgx-kpi">
                <span><b><?= (int) $wgx_kpi['all'] ?></b>конфигов</span>
                <span><b><?= (int) $wgx_kpi['used'] ?></b>выдано</span>
                <span><b><?= (int) $wgx_kpi['free'] ?></b>свободно</span>
                <?php if ($wgx_kpi['shared']): ?><span><b><?= (int) $wgx_kpi['shared'] ?></b>общих</span><?php endif; ?>
                <?php if ($wgx_kpi['off']): ?><span><b><?= (int) $wgx_kpi['off'] ?></b>выключено</span><?php endif; ?>
                <?php if ($wgx_man): ?><span><b><?= count($wgx_man) ?></b>вручную</span><?php endif; ?>
            </div>
            <div class="wgx-acts">
                <button type="button" class="wb" id="wgxManOpen"><svg viewBox="0 0 24 24" width="15" height="15" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><circle cx="12" cy="8" r="4"/><path d="M4 21a8 8 0 0 1 16 0"/></svg>Назначить вручную</button>
                <button type="button" class="wb pri" data-upload=""><svg viewBox="0 0 24 24" width="15" height="15" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4M7 9l5-5 5 5M12 4v12"/></svg>Загрузить .conf</button>
            </div>
        </div>
        <?php if ($wg_mig_note): ?>
            <div class="wgx-note"><div><b>После обновления прослойки</b><ul style="margin:.3rem 0 0;padding-left:1.1rem"><?php foreach ($wg_mig_note as $ln): ?><li><?= h($ln) ?></li><?php endforeach; ?></ul></div><form method="post" style="margin:0 0 0 auto"><input type="hidden" name="csrf" value="<?= h($token) ?>"><input type="hidden" name="action" value="wg_mig_ack"><button type="submit" class="wb sm">Понятно</button></form></div>
        <?php endif; ?>
        <?php if ($sqcfg_squads_err !== ''): ?>
            <div class="wgx-note bad"><span>Список сквадов недоступен: <?= h($sqcfg_squads_err) ?>. Проверьте URL панели и токен во вкладке «Подключение».</span></div>
        <?php endif; ?>
        <?php if ($sqcfg_dupes): ?>
            <div class="wgx-note bad"><span>Дубли выдачи: <b><?= count($sqcfg_dupes) ?></b> конфиг(ов) числятся выданными больше одного раза — это наследие прошлых версий.</span><form method="post" style="margin:0 0 0 auto" onsubmit="return uiConfirmForm(this,'Сбросить все автовыдачи? Ручные назначения останутся. Клиентам нужно будет один раз обновить подписку.','Сбросить')"><input type="hidden" name="csrf" value="<?= h($token) ?>"><input type="hidden" name="action" value="pool_reset_leases"><button type="submit" class="wb sm">Сбросить выдачи</button></form></div>
        <?php endif; ?>
        <?php if ($wgx_kpi['v3']): ?>
            <div class="wgx-note"><span><span class="wgx-vt wv-3">AWG 3.x</span> В пулах есть конфиги AmneziaWG 3.x — их получат: <b><?= h(implode(', ', squadconf_awg_audience('3.0'))) ?></b>. Throne до версии <?= h(awg_client_min('throne', '3.0')) ?> их не получает, а на mihomo до <?= h(awg_client_min('mihomo', '3.0')) ?> узел будет в списке, но не подключится.</span></div>
        <?php endif; ?>
    </div>

    <div class="wgx-grid">
        <div class="card">
            <div class="wgx-h"><h2>Пулы</h2><span class="wgx-pg" id="wgxPg" hidden><button type="button" class="wb sm" data-pg="-1" aria-label="Предыдущие пулы"><svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="m18 15-6-6-6 6"/></svg></button><span id="wgxPgN"></span><button type="button" class="wb sm" data-pg="1" aria-label="Следующие пулы"><svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="m6 9 6 6 6-6"/></svg></button></span></div>
            <?php if (!$wgx_order && !$wgx_man_cfgs): ?>
                <p class="wgx-empty"><?= $sqcfg_squads_err !== '' ? 'Сквады панели недоступны — пока можно загрузить конфиги только в ручную привязку.' : 'В панели нет внутренних сквадов. Конфиги можно загрузить в ручную привязку.' ?></p>
            <?php endif; ?>
            <form method="post" id="wgxModes" autocomplete="off">
                <input type="hidden" name="csrf" value="<?= h($token) ?>">
                <input type="hidden" name="action" value="save_pool_modes">
                <div class="wgx-pools">
                <?php foreach ($wgx_cards as $pk): if ($pk === '__manual__'): ?>
                    <div class="wgx-pool" data-pool="__manual__">
                        <div class="wgx-ph">
                            <button type="button" class="wgx-pname" data-pool="__manual__" data-tip="Показать конфиги ручной привязки">Ручная привязка</button>
                            <span class="wgx-pm" data-tip="Назначено <?= count($wgx_man) ?> из <?= (int) $wgx_man_cfgs ?> конфигов"><?= count($wgx_man) ?>/<?= (int) $wgx_man_cfgs ?> назначено</span>
                            <span class="wgx-vts"><?php foreach (array_keys($wgx_pools['__manual__']['vers'] ?? []) as $v): ?><span class="wgx-vt <?= awg_ver_class($v) ?>"><?= h($v) ?></span><?php endforeach; ?></span>
                            <?php $nzs = wgnoise_stored('__manual__'); ?><button type="button" class="wb sm wgx-nzb<?= $nzs['m'] !== 'off' ? ' on' : '' ?>" data-nz="<?= h('__manual__') ?>" data-nzn="<?= h('Ручная привязка') ?>" data-tip="Шум для WireGuard: <?= $nzs['m'] === 'fm' ? 'новый формат' : ($nzs['m'] === 'fr' ? 'старый формат' : 'выключен') ?>">Шум</button>
                            <button type="button" class="wb sm wgx-add" data-upload="__manual__" data-tip="Загрузить конфиги для ручной привязки" aria-label="Загрузить в ручную привязку">+</button>
                        </div>
                        <?php if ($wgx_man): ?>
                        <div class="wgx-man">
                            <?php foreach ($wgx_man as $l): $lc = $wgx_cfg[(int) $l['config_id']] ?? ['n' => '#' . (int) $l['config_id'] . ' — конфиг удалён']; $lsu = (string) $l['short_uuid']; $lhw = (string) ($l['hwid'] ?? ''); $ln = !empty($wg_uc[$lsu]['u']) ? (string) $wg_uc[$lsu]['u'] : $lsu; $ldev = $lhw !== '' ? (string) ($wg_uc[$lsu]['d'][$lhw]['m'] ?? ($sqcfg_hwid_plat[$lhw] ?? 'устройство')) : 'любое устройство'; ?>
                                <div>
                                    <span class="mu" data-tip="<?= h($lsu) ?>"><?= h($ln) ?></span>
                                    <span class="mc"><?= h($lc['n'] !== '' ? $lc['n'] : ('#' . (int) $l['config_id'])) ?> · <?= h($ldev) ?></span>
                                    <button type="button" class="wx" data-tip="Снять назначение" data-mandel="<?= (int) $l['id'] ?>" aria-label="Снять назначение">✕</button>
                                </div>
                            <?php endforeach; ?>
                        </div>
                        <?php endif; ?>
                        <div class="wgx-pf"><button type="button" class="wb sm" data-manopen>Назначить</button></div>
                    </div>
                <?php else: $pl = $wgx_pools[$pk]; $pm = $pl['mode']; $need = $wgx_need($pk); ?>
                    <div class="wgx-pool" data-pool="<?= h($pk) ?>">
                        <div class="wgx-ph">
                            <button type="button" class="wgx-pname" data-pool="<?= h($pk) ?>" data-tip="Показать конфиги этого пула"><?= h($wgx_pname($pk)) ?></button>
                            <span class="wgx-pm"><?= isset($wgx_members[$pk]) ? (int) $wgx_members[$pk] . ' польз.' : '' ?></span>
                            <span class="wgx-vts"><?php foreach (array_keys($pl['vers']) as $v): ?><span class="wgx-vt <?= awg_ver_class($v) ?>"><?= h($v) ?></span><?php endforeach; ?></span>
                            <?php $nzs = wgnoise_stored($pk); ?><button type="button" class="wb sm wgx-nzb<?= $nzs['m'] !== 'off' ? ' on' : '' ?>" data-nz="<?= h($pk) ?>" data-nzn="<?= h($wgx_pname($pk)) ?>" data-tip="Шум для WireGuard: <?= $nzs['m'] === 'fm' ? 'новый формат' : ($nzs['m'] === 'fr' ? 'старый формат' : 'выключен') ?>">Шум</button>
                            <button type="button" class="wb sm wgx-add" data-upload="<?= h($pk) ?>" data-tip="Загрузить конфиги в этот пул" aria-label="Загрузить в <?= h($wgx_pname($pk)) ?>">+</button>
                        </div>
                        <div class="wgx-seg" role="radiogroup" aria-label="Как выдавать в <?= h($wgx_pname($pk)) ?>">
                            <?php foreach (['shared' => 'Всем', 'users' => 'Пользователю', 'devices' => 'Устройству'] as $mv => $ml): ?>
                                <label data-tip="<?= $mv === 'shared' ? 'Одни и те же конфиги всем подписчикам сквада' : ($mv === 'users' ? 'Отдельный ключ каждому пользователю' : 'Отдельный ключ каждому устройству (нужен hwid)') ?>"><input type="radio" name="pool_mode[<?= h($pk) ?>]" value="<?= $mv ?>" data-was="<?= $pm === $mv ? '1' : '0' ?>"<?= $pm === $mv ? ' checked' : '' ?>><?= $ml ?></label>
                            <?php endforeach; ?>
                        </div>
                        <?php foreach ($pl['groups'] as $gk => $g): $tot = (int) $g['on']; $fr = (int) $g['free']; $short = $need !== null && $tot < $need; $low = $pm !== 'shared' && (($tot > 0 && $fr === 0) || $short); $pct = $tot > 0 ? (int) round(($pm === 'shared' ? $tot : $fr) * 100 / $tot) : 0; ?>
                            <div class="wgx-gr">
                                <span class="gn"><?= h($g['label'] !== '' ? $g['label'] : 'без группы') ?> <span class="wgx-pm">· <?= h(implode(', ', array_keys($g['vers']))) ?></span></span>
                                <?php if ($pm === 'shared'): ?>
                                    <span class="gc"><b><?= $tot ?></b> всем</span>
                                <?php else: ?>
                                    <span class="gc<?= $low ? ' low' : '' ?>"<?= $short ? ' data-tip="Нужно ~' . (int) $need . ', а конфигов ' . $tot . '"' : '' ?>><b><?= $fr ?></b> из <?= $tot ?> свободно<?= $short ? ' · нужно ~' . (int) $need : '' ?></span>
                                <?php endif; ?>
                                <span class="wgx-bar<?= $low ? ' low' : '' ?>"><i style="width:<?= $pct ?>%"></i></span>
                            </div>
                        <?php endforeach; ?>
                        <?php if (!$pl['groups']): ?><span class="wgx-pm">конфигов пока нет</span><?php endif; ?>
                        <?php if ($need !== null): ?><span class="wgx-pm">в каждую группу нужно ~<?= (int) $need ?> — по числу <?= $pm === 'devices' ? 'устройств' : 'активных' ?></span><?php endif; ?>
                    </div>
                <?php endif; endforeach; ?>
                <?php if ($wgx_empty): ?>
                    <details class="wgx-empties"<?= $wgx_cards ? '' : ' open' ?>>
                        <summary>Сквады без пользователей <span class="wgx-pm"><?= count($wgx_empty) ?></span></summary>
                        <?php foreach ($wgx_empty as $pk): $pm = $wgx_pools[$pk]['mode']; ?>
                            <div class="wgx-erow">
                                <span class="en" data-tip="<?= h($wgx_pname($pk)) ?>"><?= h($wgx_pname($pk)) ?></span>
                                <span class="wgx-pm"><?= $wgx_pools[$pk]['n'] ? (int) $wgx_pools[$pk]['n'] . ' конф.' : '' ?></span>
                                <select name="pool_mode[<?= h($pk) ?>]" data-empty aria-label="Режим <?= h($wgx_pname($pk)) ?>"><?php foreach (['shared' => 'Всем', 'users' => 'Пользователю', 'devices' => 'Устройству'] as $mv => $ml): ?><option value="<?= $mv ?>"<?= $pm === $mv ? ' selected' : '' ?>><?= $ml ?></option><?php endforeach; ?></select>
                                <button type="button" class="wb sm" data-upload="<?= h($pk) ?>" data-tip="Загрузить конфиги в этот сквад" aria-label="Загрузить в <?= h($wgx_pname($pk)) ?>">+</button>
                            </div>
                        <?php endforeach; ?>
                    </details>
                <?php endif; ?>
                </div>
                <div class="wgx-days" data-tip="Если клиент не обновлял подписку столько дней, его автовыдача освобождается для других">Слот вернётся в пул через <input type="number" name="wgpool_reclaim_days" id="wgxDays" value="<?= (int) $sqcfg_reclaim_days ?>" min="1" max="365" aria-label="Дней"> дн. тишины</div>
            </form>
            <?php if (!empty($sqcfg_sizing['warn'])): ?><div class="wgx-note bad" style="margin-top:.6rem"><span>Потребность посчитана не полностью: <?= h($sqcfg_sizing['warn']) ?></span></div><?php endif; ?>
            <?php if ($wgx_order): ?>
            <div class="wgx-pf" style="margin-top:.6rem">
                <button type="button" class="wb sm" id="wgxCalc" data-tip="Посчитать по панели, сколько активных пользователей и устройств в каждом скваде">Посчитать потребность</button>
                <form method="post" style="margin:0" onsubmit="return uiConfirmForm(this,'Сбросить все автовыдачи? Ручные назначения останутся. Клиентам нужно будет один раз обновить подписку.','Сбросить')"><input type="hidden" name="csrf" value="<?= h($token) ?>"><input type="hidden" name="action" value="pool_reset_leases"><button type="submit" class="wb sm">Сбросить автовыдачи</button></form>
                <span class="wgx-pm" id="wgxCalcMsg"></span>
            </div>
            <?php endif; ?>
        </div>

        <div class="card" id="wgxCfg">
            <div class="wgx-h">
                <h2>Конфиги</h2>
                <?php if ($sqcfg_wg): ?><button type="button" class="wb sm" id="wgxSelMode" aria-pressed="false">Выбрать</button><?php endif; ?>
            </div>
            <div class="wgx-tools">
                    <div class="wgx-chf" id="wgxSt" role="group" aria-label="Состояние">
                        <button type="button" class="on" data-st="">Все<span><?= (int) $wgx_cnt[''] ?></span></button>
                        <button type="button" data-st="free">Свободны<span><?= (int) $wgx_cnt['free'] ?></span></button>
                        <button type="button" data-st="used">Выданы<span><?= (int) $wgx_cnt['used'] ?></span></button>
                        <?php if ($wgx_cnt['all']): ?><button type="button" data-st="all">Общие<span><?= (int) $wgx_cnt['all'] ?></span></button><?php endif; ?>
                        <?php if ($wgx_cnt['off']): ?><button type="button" data-st="off">Выключены<span><?= (int) $wgx_cnt['off'] ?></span></button><?php endif; ?>
                    </div>
                    <select id="wgxPool" aria-label="Пул">
                        <option value="">Все пулы</option>
                        <?php foreach ($wgx_filled as $pk): ?><option value="<?= h($pk) ?>"><?= h($wgx_pname($pk)) ?></option><?php endforeach; ?>
                        <?php if ($wgx_man_cfgs): ?><option value="__manual__">Ручная привязка</option><?php endif; ?>
                    </select>
                    <input type="search" id="wgxQ" placeholder="метка, адрес, юзер" aria-label="Поиск">
            </div>
            <?php if (!$sqcfg_wg): ?>
                <p class="wgx-empty">Здесь будут конфиги. Загрузите .conf-файлы — можно сразу пачкой.</p>
            <?php endif; ?>
            <div id="wgxList">
            <?php foreach (array_merge($wgx_filled, $wgx_man_cfgs ? ['__manual__'] : []) as $pk): $pl = $wgx_pools[$pk]; ?>
                <div class="wgx-sec" data-pool="<?= h($pk) ?>">
                    <div class="wgx-sec-h"><?= h($wgx_pname($pk)) ?> <span style="text-transform:none;letter-spacing:0;font-weight:500"><?= $pl['mode'] === 'manual' ? '' : h(['shared' => '· всем', 'users' => '· на пользователя', 'devices' => '· на устройство'][$pl['mode']] ?? '') ?></span></div>
                    <?php foreach ($pl['groups'] as $gk => $g): $mixed = count($g['vers']) > 1; ?>
                        <div class="wgx-grp">
                            <div class="wgx-grp-h"><b><?= h($g['label'] !== '' ? $g['label'] : 'без группы') ?></b><?php if (!$mixed): ?><span class="wgx-vt <?= awg_ver_class(array_key_first($g['vers'])) ?>"><?= h(array_key_first($g['vers'])) ?></span><?php endif; ?><span><?= count($g['ids']) ?> шт.</span></div>
                            <div class="wgx-chips">
                            <?php foreach ($g['ids'] as $cid): $x = $wgx_cell[$pk . ':' . $cid]; $tip = $x['n'] . ($x['st'] === 'used' ? ' — ' . ($x['u'] !== '' ? $x['u'] : $x['su']) : ($x['st'] === 'free' ? ' — свободен' : ($x['st'] === 'off' ? ' — выключен' : ' — всем'))); ?>
                                <button type="button" class="wgx-chip st-<?= $x['st'] ?>" data-id="<?= $cid ?>" data-k="<?= h($pk . ':' . $cid) ?>" data-st="<?= $x['st'] ?>" data-q="<?= h(mb_strtolower($x['n'] . ' ' . $x['ep'] . ' ' . $x['u'] . ' ' . $x['su'])) ?>" data-tip="<?= h($tip) ?>"><i class="dt"></i><span class="lb"><?= h($x['n'] !== '' ? $x['n'] : ('#' . $cid)) ?></span><?php if ($mixed): ?><span class="wgx-vt <?= h($x['vc']) ?>"><?= h(str_replace('AWG ', '', $x['v'])) ?></span><?php endif; ?></button>
                            <?php endforeach; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endforeach; ?>
            </div>
            <?php if ($sqcfg_wg): ?>
            <p class="wgx-empty" id="wgxNone" hidden>Ничего не найдено — измените фильтр.</p>
            <div class="wgx-legend"><span><i style="background:var(--c-ok-fg)"></i>свободен</span><span><i style="background:var(--accent)"></i>выдан или общий</span><span><i style="background:var(--muted)"></i>выключен</span><span>нажмите на конфиг — подробности и действия</span></div>
            <div class="wgx-bulk" id="wgxBulk" hidden>
                <b id="wgxBulkN">0</b> выбрано
                <select id="wgxBulkAct" aria-label="Действие">
                    <option value="grp">Задать группу</option>
                    <option value="mtu">MTU</option>
                    <option value="keepalive">PersistentKeepalive</option>
                    <option value="dns">DNS</option>
                    <option value="allowedips">AllowedIPs</option>
                    <option value="del">Удалить</option>
                </select>
                <input type="text" id="wgxBulkVal" placeholder="значение (пусто — убрать)" aria-label="Значение">
                <button type="button" class="wb sm pri" id="wgxBulkGo">Применить</button>
                <button type="button" class="wb sm" id="wgxBulkAll">Выбрать видимые</button>
                <button type="button" class="wb sm" id="wgxBulkX">Отмена</button>
            </div>
            <?php endif; ?>
        </div>
    </div>

    <div class="card">
        <div class="wgx-h"><h2>Кто что получает</h2><span class="wgx-pm">решается само — по формату, который панель отдала клиенту</span></div>
        <div class="wgx-who">
            <div>
                <div class="wgx-fmt">
                    <span class="fh">Формат</span><span class="fh">Ядро</span><span class="fh">Добавляем</span>
                    <?php
                    $wgx_enc = ['wireguard' => 'wireguard://', 'wg' => 'wg://', 'incy_uri' => 'amneziawg://', 'incy_box' => 'JSON xray', 'amnezia_wg' => 'JSON sing-box', 'singbox' => 'JSON sing-box', 'xray' => 'JSON xray'];
                    foreach (squadconf_delivery_matrix() as $r):
                        $wgk = $r['wg'];
                        $wgh = array_values(array_unique(array_filter(array_map(fn($e) => ($r['core'] === 'свой' || str_ends_with($wgx_enc[$e] ?? '', '://')) ? ($wgx_enc[$e] ?? '') : '', $wgk))));
                        $awh = array_values(array_unique(array_filter(array_map(fn($e) => $r['core'] === 'свой' ? ($wgx_enc[$e] ?? '') : '', $r['awg']))));
                        $vh = $r['min'] !== '' ? awg_client_ranges($r['min']) : '';
                    ?>
                    <b><?= h($r['label']) ?></b><span><?= h($r['core']) ?></span><span><?php if ($wgk): ?><span class="wgx-ok">WG</span><?= $wgh ? ' <span class="wgx-pm">' . h(implode(', ', $wgh)) . '</span>' : '' ?><?php else: ?><span class="wgx-no">без WG</span><?= $r['wg_toggle'] ? ' <span class="wgx-pm">(включается на «Доп. конфигах»)</span>' : '' ?><?php endif; ?> · <?php if ($r['awg']): ?><span class="wgx-ok">AWG</span><?php $ah = array_filter([$r['note'] ?? '', $awh ? implode(', ', $awh) : '', $vh]); ?><?= $ah ? ' <span class="wgx-pm">' . h(implode('; ', $ah)) . '</span>' : '' ?><?php else: ?><span class="wgx-no">без AWG</span><?php endif; ?></span>
                    <?php endforeach; ?>
                </div>
                <p class="wgx-sub">Поддерживаются официальные ядра Xray, mihomo и sing-box, а также Throne и INCY — у них AmneziaWG в собственном движке. Другие сборки-форки (sing-box-extended, sing-box-lx, amnezia-box и прочие) получают то же, что официальный sing-box или Xray. Конфиг, который клиент не примет, не уходит ему и не занимает слот пула.</p>
            </div>
            <form method="post" autocomplete="off" id="wgxExForm">
                <input type="hidden" name="csrf" value="<?= h($token) ?>">
                <input type="hidden" name="action" value="save_wg_except">
                <div class="lbl" style="font-size:.8rem;font-weight:600;margin-bottom:.4rem">Исключения <span class="wgx-pm" style="font-weight:400">— подстрока User-Agent клиента</span></div>
                <div class="wgx-ex" id="wgxEx">
                    <?php foreach ($wgx_except as $r): ?>
                        <div class="wgx-ex-r"><input type="text" name="ex_ua[]" value="<?= h($r['ua']) ?>" maxlength="60" aria-label="Подстрока UA"><select name="ex_block[]" aria-label="Что не отдавать"><option value="awg"<?= $r['block'] === 'awg' ? ' selected' : '' ?>>без AWG</option><option value="all"<?= $r['block'] === 'all' ? ' selected' : '' ?>>без WG и AWG</option></select><button type="button" class="wx" data-exdel aria-label="Убрать">✕</button></div>
                    <?php endforeach; ?>
                </div>
                <div class="wgx-pf" style="margin-top:.45rem"><button type="button" class="wb sm" id="wgxExAdd">+ Исключение</button><button type="submit" class="wb sm pri" id="wgxExSave" hidden>Сохранить</button></div>
                <p class="wgx-sub" style="margin-top:.4rem">Например, Clash-клиент не на mihomo, который не тянет AmneziaWG, или Throne, если ему нужен только WG. Обычно список пуст.</p>
            </form>
        </div>
        <details style="margin-top:.6rem">
            <summary>Как работает пул</summary>
            <p>WireGuard и AmneziaWG узнают клиента по публичному ключу: если два устройства работают с одним ключом, соединение «прыгает» между ними. Поэтому прослойка раздаёт готовые конфиги из пула и закрепляет за пользователем или устройством отдельный ключ. Ключи она не создаёт — их делают в Amnezia, WG-панели или CLI.</p>
            <ul>
                <li><b>Всем</b> — конфиги сквада получают все его подписчики. Когда уникальный ключ не нужен.</li>
                <li><b>На пользователя</b> — каждому подписчику свой конфиг из каждой группы; hwid не нужен.</li>
                <li><b>На устройство</b> — свой конфиг на каждое устройство (hwid). Клиент без hwid конфиг не получает.</li>
                <li><b>Группа</b> делит пул сквада: загрузите германские конфиги с группой DE, нидерландские — с NL, и каждый получит 1 DE + 1 NL.</li>
                <li><b>Throne и INCY</b> получают AmneziaWG в своём формате. INCY на компьютере AWG не поддерживает — ему уходит только WG, и слот AWG он не занимает.</li>
                <li><b>Ручная привязка</b> — конфиг закрепляется за конкретным пользователем в обход сквадов. В грейсе не выдаётся.</li>
                <li><b>DNS в xray-json</b> — строка <code>DNS</code> из .conf туда пока не переносится: клиенты на Xray ищут адреса сайтов через 1.1.1.1 и 1.0.0.1, как задано в ядре по умолчанию (<a href="https://xtls.github.io/ru/config/outbounds/wireguard.html#outboundconfigurationobject" target="_blank" rel="noopener noreferrer">remoteDNS</a>). Из всех форматов подписки DNS из .conf сейчас попадает только в Clash.</li>
            </ul>
        </details>
    </div>
</div>

<div class="wgx"><div class="wgx-pop" id="wgxPop" hidden role="dialog" aria-label="Конфиг">
    <div class="pt"><span id="wgxPopN"></span><span class="wgx-vt" id="wgxPopV"></span><button type="button" class="wx" id="wgxPopX" style="margin-left:auto" aria-label="Закрыть">✕</button></div>
    <dl id="wgxPopD"></dl>
    <div class="pa">
        <button type="button" class="wb sm sqcfg-edit" id="wgxPopEdit" data-id="">Изменить</button>
        <button type="button" class="wb sm" id="wgxPopFree">Освободить</button>
        <button type="button" class="wb sm" id="wgxPopTog">Выключить</button>
        <button type="button" class="wb sm" id="wgxPopDl">Скачать .conf</button>
        <button type="button" class="wb sm bad" id="wgxPopDel">Удалить</button>
    </div>
</div></div>

<form method="post" id="wgxF1" hidden><input type="hidden" name="csrf" value="<?= h($token) ?>"><input type="hidden" name="action" value=""><input type="hidden" name="ret" value="wg_pool"><input type="hidden" name="id" value=""><input type="hidden" name="enabled" value=""></form>
<form method="post" id="wgxFB" hidden><input type="hidden" name="csrf" value="<?= h($token) ?>"><input type="hidden" name="action" value=""><input type="hidden" name="ret" value="wg_pool"><input type="hidden" name="ids" value=""><input type="hidden" name="param" value=""><input type="hidden" name="value" value=""><input type="hidden" name="group" value=""></form>

<div class="wgx-dr-ov" id="wgxDrOv" hidden></div>
<div class="wgx-dr" id="wgxDr" hidden role="dialog" aria-label="Загрузка конфигов">
    <form method="post" enctype="multipart/form-data" autocomplete="off" id="wgUpForm" style="display:contents">
        <input type="hidden" name="csrf" value="<?= h($token) ?>">
        <input type="hidden" name="action" value="batch_wg_config">
        <input type="hidden" name="files_json" id="wgFilesJson">
        <div class="wgx-dr-h"><span>Загрузка конфигов</span><button type="button" class="modal-x" id="wgxDrX" aria-label="Закрыть">×</button></div>
        <div class="wgx-dr-b wgx">
            <div class="wgx-drop" id="wgxDrop">
                <span>Перетащите .conf-файлы сюда — до 200 за раз</span>
                <label class="wb sm" style="margin:0;cursor:pointer"><input type="file" name="conf_files[]" id="wgFiles" accept=".conf,.txt" multiple hidden>Выбрать файлы</label>
            </div>
            <div>
                <div class="lbl">…или вставьте текст нескольких конфигов подряд</div>
                <textarea name="raw_batch" id="wgxRaw" rows="4" spellcheck="false" placeholder="[Interface]&#10;PrivateKey = …&#10;[Peer]&#10;…"></textarea>
            </div>
            <table class="wgx-prev" id="wgxPrev" hidden><tbody></tbody></table>
            <div>
                <div class="lbl">Куда</div>
                <div class="sq-grid" id="wgxDest">
                    <label class="sq-item sq-manual"><input type="checkbox" name="squads[]" value="__manual__"><span class="sq-mtxt"><span class="sq-n">Ручная привязка</span><span class="muted" style="font-size:.72rem">в обход сквадов</span></span></label>
                    <?php foreach ($sqcfg_squads as $s): ?>
                        <label class="sq-item"><input type="checkbox" name="squads[]" value="<?= h($s['uuid']) ?>"><span class="sq-n"><?= h($s['name']) ?></span><span class="muted" style="font-size:.78rem"><?= $s['members'] === '' ? '' : (int) $s['members'] ?></span></label>
                    <?php endforeach; ?>
                </div>
            </div>
            <div class="row2">
                <div><div class="lbl">Группа</div><input type="text" name="grp" maxlength="64" placeholder="напр. DE"></div>
                <div><div class="lbl">Префикс метки</div><input type="text" name="label_prefix" class="sqcfg-flag" maxlength="120" placeholder="напр. Германия"></div>
            </div>
            <p class="wgx-sub" style="margin:0">Флаг страны подставится сам: «Германия» → 🇩🇪. Без префикса метка берётся из имени файла. Битые и не WG/AWG конфиги пропускаются.</p>
        </div>
        <div class="wgx-dr-f wgx"><span class="wgx-pm" id="wgxUpSum">Выберите файлы или вставьте текст</span><button type="submit" class="wb pri" id="wgxUpGo" disabled>Загрузить</button></div>
    </form>
</div>

<div id="wgxManModal" class="modal-overlay">
    <div class="modal" role="dialog" aria-modal="true" aria-label="Назначить конфиг вручную">
        <div class="modal-head"><div>Назначить конфиг вручную</div><button type="button" class="modal-x" data-manclose aria-label="Закрыть">×</button></div>
        <div class="modal-body">
            <form method="post" autocomplete="off">
                <input type="hidden" name="csrf" value="<?= h($token) ?>">
                <input type="hidden" name="action" value="pool_manual_add">
                <input type="hidden" name="ret" value="wg_pool">
                <input type="hidden" name="short_uuid" id="wgm_short">
                <label>Пользователь</label>
                <div style="display:flex;gap:.4rem;margin-bottom:.4rem"><input type="text" id="wgm_q" placeholder="shortUuid или имя" style="flex:1"><button type="button" class="btn ghost" id="wgm_find">Найти</button></div>
                <div id="wgm_info" class="muted" style="font-size:.82rem;margin-bottom:.8rem"></div>
                <label>Конфиг</label>
                <select name="config_id" id="wgm_cfg" style="margin-bottom:.8rem">
                    <option value="">—</option>
                    <?php foreach ($sqcfg_wg as $c): if ((int) $c['enabled'] !== 1 || !in_array('__manual__', squadconf_squads_of($c), true)) continue; $mx = $wgx_cfg[(int) $c['id']]; ?><option value="<?= (int) $c['id'] ?>"><?= h(($mx['n'] !== '' ? $mx['n'] : ('#' . $c['id'])) . ' · ' . $mx['v'] . ($mx['busy'] ? ' · занят' : '')) ?></option><?php endforeach; ?>
                </select>
                <label>Устройство</label>
                <select id="wgm_hwid" name="hwid" style="margin-bottom:1rem"><option value="">любое (на пользователя)</option></select>
                <p class="muted" style="font-size:.78rem;margin:0 0 1rem">Конфиги для ручной привязки — загруженные в «Ручную привязку». Одно назначение на пользователя или устройство: новое заменяет прежнее. Один конфиг не назначайте двум людям — это один ключ на двоих.</p>
                <button type="submit" class="btn" id="wgm_submit" disabled>Назначить</button>
            </form>
        </div>
    </div>
</div>

<div id="wgxNzModal" class="modal-overlay">
    <div class="modal" role="dialog" aria-modal="true" aria-label="Шум для WireGuard">
        <div class="modal-head"><div>Шум для WireGuard · <span id="wgxNzN"></span></div><button type="button" class="modal-x" data-nzclose aria-label="Закрыть">×</button></div>
        <div class="modal-body wgx">
            <form method="post" autocomplete="off" id="wgxNzF">
                <input type="hidden" name="csrf" value="<?= h($token) ?>">
                <input type="hidden" name="action" value="save_pool_noise">
                <input type="hidden" name="pool" value="">
                <div class="wgx-seg" role="radiogroup" aria-label="Шум">
                    <label><input type="radio" name="nz_mode" value="off">Выключен</label>
                    <label data-tip="finalmask — Xray 26.2.6 и новее"><input type="radio" name="nz_mode" value="fm">Новый</label>
                    <label data-tip="freedom с noises — любая версия Xray, но формат устаревает"><input type="radio" name="nz_mode" value="fr">Старый</label>
                </div>
                <textarea name="nz_json" id="wgxNzJ" rows="7" spellcheck="false" aria-label="JSON шума"></textarea>
                <div class="wgx-pf" style="margin-top:.45rem"><button type="button" class="wb sm" id="wgxNzPre">Подставить пример</button><span class="wgx-pm" id="wgxNzErr" style="color:var(--c-bad-fg)"></span></div>
                <?php if (!squadconf_xray_json_enabled()): ?><div class="wgx-note bad"><span>Сейчас WireGuard не попадает в xray-json — включите «Инжект для xray-json» на вкладке «Доп. конфиги».</span></div><?php endif; ?>
                <p class="wgx-sub">Перед подключением клиент отправит несколько пакетов-мусора, чтобы WireGuard было труднее распознать. Работает только в клиентах на Xray (Happ, v2rayNG и другие) и только для WireGuard этого пула. Сервер менять не нужно.</p>
                <p class="wgx-sub"><b>Новый</b> формат — для Xray 26.2.6 и новее, на старых версиях шума не будет. <b>Старый</b> работает на любой версии, но Xray собирается его убрать — тогда клиент с ним не подключится. Можно вставить готовый конфиг целиком — прослойка возьмёт из него только шум. Поля шума — в документации Xray: <a href="https://xtls.github.io/ru/config/transports/finalmask.html#noise" target="_blank" rel="noopener noreferrer">новый формат</a>, <a href="https://github.com/XTLS/Xray-docs-next/blob/e42da10dbe1be23595c0876731187b62244fef7b/docs/ru/config/outbounds/freedom.md#noiseobject" target="_blank" rel="noopener noreferrer">старый формат</a>.</p>
                <div class="wgx-pf" style="margin-top:.6rem"><button type="submit" class="wb pri" id="wgxNzGo">Сохранить</button></div>
            </form>
        </div>
    </div>
</div>

<form method="post" id="wgxManDelF" hidden><input type="hidden" name="csrf" value="<?= h($token) ?>"><input type="hidden" name="action" value="pool_manual_del"><input type="hidden" name="ret" value="wg_pool"><input type="hidden" name="id" value=""></form>

<div id="sqEditModal" class="modal-overlay">
    <div class="modal" role="dialog" aria-modal="true" aria-label="Изменить конфиг">
        <div class="modal-head"><div>Изменить конфиг</div><button type="button" class="modal-x" onclick="sqEditClose()" aria-label="Закрыть">×</button></div>
        <div class="modal-body">
            <form method="post" autocomplete="off">
                <input type="hidden" name="csrf" value="<?= h($token) ?>">
                <input type="hidden" name="action" value="edit_squad_config">
                <input type="hidden" name="ret" value="wg_pool">
                <input type="hidden" name="id" id="sqedit_id" value="">
                <label>Куда</label>
                <div class="sq-grid" id="sqedit_chips" style="margin-bottom:.85rem">
                    <label class="sq-item sq-manual"><input type="checkbox" name="squads[]" value="__manual__"><span class="sq-mtxt"><span class="sq-n">Ручная привязка</span><span class="muted" style="font-size:.72rem">в обход сквадов</span></span></label>
                    <?php foreach ($wgx_sq_all as $s): ?>
                        <label class="sq-item"><input type="checkbox" name="squads[]" value="<?= h($s['uuid']) ?>"><span class="sq-n"><?= h($s['name']) ?></span><span class="muted" style="font-size:.78rem"><?= $s['members'] === '' ? '' : (int) $s['members'] ?></span></label>
                    <?php endforeach; ?>
                </div>
                <div style="display:grid;grid-template-columns:2fr 1fr;gap:.6rem;margin-bottom:.85rem">
                    <div><label>Метка</label><input type="text" name="name" id="sqedit_name" class="sqcfg-flag" maxlength="191" required></div>
                    <div><label>Группа</label><input type="text" name="grp" id="sqedit_grp" maxlength="64" placeholder="напр. NL"></div>
                </div>
                <label>Конфиг</label>
                <textarea name="raw" id="sqedit_raw" rows="11" spellcheck="false" required style="font-family:monospace;font-size:.8rem;margin-bottom:.85rem"></textarea>
                <div style="display:flex;gap:.6rem"><button type="submit" class="btn">Сохранить</button><button type="button" class="btn ghost" onclick="sqEditClose()">Отмена</button></div>
            </form>
        </div>
    </div>
</div>

<?php include __DIR__ . '/_sqcfg_js.php'; ?>
<?php
$wgx_nz = [];
foreach ($wgx_cards as $pk) $wgx_nz[$pk] = wgnoise_stored($pk);
$wgx_js = JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_INVALID_UTF8_SUBSTITUTE;
?>
<script>
window.SQCFG = <?= json_encode($sqcfg_edit, $wgx_js) ?>;
window.WGX_CFG = <?= json_encode(['cells' => $wgx_cell, 'names' => $wgx_names, 'csrf' => $token, 'noise' => (object) $wgx_nz, 'presets' => wgnoise_presets()], $wgx_js) ?>;
</script>
<script src="assets/tab_wg_pool.js?v=<?= substr(@md5_file(__DIR__ . '/../assets/tab_wg_pool.js') ?: '0', 0, 10) ?>"></script>
