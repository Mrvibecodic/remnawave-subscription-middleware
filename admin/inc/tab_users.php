<?php
$ux_list = [];
foreach ($users as $__u) { $__n = ua_norm($__u); if ($__n && $__n['su'] !== '') $ux_list[] = $__n; }
$ux_ovb = [];
foreach ($ov_index as $__s => $__o) if (($__o['reason'] ?? '') === 'blocked') $ux_ovb[$__s] = 1;
$ux_nl = [];
foreach ($nolog_set as $__k => $__v) $ux_nl[(string) $__k] = 1;
$ux_ts = [];
$__tc = tokscope_cached();
if ($__tc) foreach ($__tc['rows'] as $__r) if (isset($__r['s'], $__r['st'])) $ux_ts[(string) $__r['s']] = (string) $__r['st'];
$ux_hwb = [];
foreach ($overrides as $__o) if (($__o['match_type'] ?? '') === 'hwid' && ($__o['reason'] ?? '') === 'blocked') $ux_hwb[] = mb_strtolower((string) $__o['match_value']);
$ux_cfg = [
    'csrf'  => $token,
    't0'    => (int) ($users_t0 ?? time()),
    'gsq'   => grace_squad_uuid(),
    'reset' => grace_reset_traffic_on_exit(),
    'gr'    => (object) ua_grace_map(),
    'ovb'   => (object) $ux_ovb,
    'as'    => (object) $addsub_links,
    'nl'    => (object) $ux_nl,
    'ts'    => (object) $ux_ts,
    'hwb'   => $ux_hwb,
    'mirror'=> $mirror !== '',
    'fc'    => (object) fc_map(),
    'wh'    => webhook_secret() !== '',
    'sort'  => ua_sort(),
    'hide'  => ua_cols_hidden(),
    'quick' => ua_quick(),
    'quickdef' => ua_quick_default(),
    'qr'    => 'assets/qrcode.js?v=' . substr(md5_file(__DIR__ . '/../assets/qrcode.js'), 0, 10),
    'sess'  => null,
    'sx'    => (object) [],
    'nodes' => (object) [],
    'usage' => function_exists('usage_fetch') ? ['sc' => usage_scope(), 'opts' => usage_days_opts()] : null,
    'utd'   => function_exists('usage_today_cfg') ? usage_today_cfg() : null,
    'hvfp'  => function_exists('hostov_fp_values') ? hostov_fp_values() : [],
    'hvfpr' => function_exists('hostov_fp_values') ? hostov_fp_values('reality') : [],
    'hvpr'  => function_exists('hostov_presets') ? hostov_presets() : ['frag' => [], 'noise' => []],
    'hvlv'  => function_exists('hostov_log_values') ? hostov_log_values() : [],
];
$ux_sess = function_exists('sess_enabled');
if ($ux_sess) {
    $ux_an_rules = sess_anom_rules();
    $ux_cfg['sess'] = ['on' => sess_enabled(), 'alive' => function_exists('cron_alive') && cron_alive(), 'sc' => sess_scopes(), 'nolim' => sess_nolim(), 'win' => sess_win_days(), 'ankeep' => sess_anom_keep_days(), 'every' => sess_every(), 'gap' => sess_gap(), 'city' => geoip_city_ready(), 'glim' => sess_enabled() ? sess_hwid_cached() : null, 'geo' => function_exists('geoip_geo_ready') ? geoip_geo_ready() : geoip_reader('asn') !== null,
        'an' => $ux_an_rules, 'anm' => sess_anom_metrics(), 'ank' => sess_anom_kinds(), 'andef' => sess_anom_default()];
    if (sess_enabled()) { $ux_cfg['sx'] = (object) sess_metrics(); $ux_cfg['ano'] = (object) sess_anom_open_map(); $ux_cfg['anh'] = (object) sess_anom_hist_map(); }
    $ux_sst = sess_state();
    $ux_go = function_exists('go_view') ? go_view() : null;
    if ($ux_go !== null && sess_enabled()) $ux_cfg['go'] = ['on' => 1];
    $ux_sc = sess_scopes();
    $ux_sc_miss = array_values(array_filter([$ux_sc['node'], $ux_sc['node_res']], fn($s) => ($ux_ts[$s] ?? '') === 'miss'));
    if (array_filter(array_column($ux_list, 'node'))) {
        $ux_nodes = [];
        $__kn = sess_nodes_fresh();
        foreach ($__kn as $__id => $__n) $ux_nodes[(string) $__id] = ['n' => (string) ($__n['n'] ?? ''), 'h' => array_values((array) ($__n['h'] ?? []))];
        $ux_cfg['nodes'] = (object) $ux_nodes;
        // Ключ «нода|сквады» строится так же, как uSq() в JS; в конфиг идут только подписи, отличные от подписи ноды.
        $__sqi = [];
        $__nh = [];
        foreach ($ux_list as $__r) {
            $__nu = (string) $__r['node'];
            if ($__nu === '' || !isset($__kn[$__nu])) continue;
            $__sq = ua_sq_all($__r['sq'], $ux_cfg['gr']->{$__r['su']} ?? null);
            $__k = $__nu . '|' . implode(',', $__sq);
            if (isset($__nh[$__k])) continue;
            $__sk = implode(',', $__sq);
            if (!array_key_exists($__sk, $__sqi)) $__sqi[$__sk] = sess_sq_inb($__sq);
            $__nh[$__k] = sess_user_hosts($__nu, $__kn[$__nu], $__sqi[$__sk]);
        }
        $__nh = array_filter($__nh, static fn($h, $k) => $h !== $ux_nodes[strstr($k, '|', true)]['h'], ARRAY_FILTER_USE_BOTH);
        if ($__nh) $ux_cfg['nh'] = (object) $__nh;
    }
}
$__jf = JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT;
?>
    <link rel="stylesheet" href="assets/tab_users.css?v=<?= substr(@md5_file(__DIR__ . '/../assets/tab_users.css') ?: '0', 0, 10) ?>">
<?php $ux_map = function_exists('cmap_view') && function_exists('sess_ensure'); $ux_apps = function_exists('uapps_view') && function_exists('cmap_send'); ?>
<?php if ($ux_map || $ux_apps): ?>
<div class="seg">
    <a class="on" href="?tab=users">Список</a>
<?php if ($ux_map): ?>
    <a href="?tab=users&amp;view=map">Карта подключений</a>
<?php endif; ?>
<?php if ($ux_apps): ?>
    <a href="?tab=users&amp;view=apps">Приложения</a>
<?php endif; ?>
</div>
<?php endif; ?>
<div class="ux" id="ux">
    <?php if ($users_err): ?>
    <div class="warn">API недоступен: <?= h($users_err) ?>. Проверьте URL панели и токен во вкладке «Подключение».</div>
    <?php elseif (!$__tc && remnawave_url() !== '' && remnawave_token() !== ''): ?>
    <div class="info">Права API-токена ещё не проверены — кнопки записи могут не сработать. Нажмите «Проверить» в разделе «Права API-токена» на вкладке <a href="?tab=connection">«Подключение»</a>.</div>
    <?php endif; ?>
    <div class="card">
        <div class="ux-kpis" id="uxKpis"></div>
    </div>

    <div class="card">
        <div class="ux-h">
            <h2>Пользователи панели<span class="ux-cnt" id="uxCnt"></span></h2>
            <div class="ux-acts">
                <a class="wb" href="?tab=users" id="uxRefresh"><svg viewBox="0 0 24 24" width="15" height="15" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 12a9 9 0 1 1-3-6.7L21 8"/><path d="M21 3v5h-5"/></svg>Обновить</a>
                <button type="button" class="qh" onclick="help('userflags')" aria-label="Справка по вкладке">?</button>
                <button type="button" class="wb pri" id="uxCreate" data-w="users:create"><svg viewBox="0 0 24 24" width="15" height="15" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" aria-hidden="true"><path d="M12 5v14M5 12h14"/></svg>Создать пользователя</button>
            </div>
        </div>
        <div class="ux-flt">
            <input type="text" id="uxQ" role="searchbox" placeholder="Имя, shortUuid, Telegram, email…" autocomplete="off" spellcheck="false">
            <select id="uxSq" aria-label="Сквад"><option value="">Все сквады</option></select>
            <select id="uxTag" aria-label="Тег" hidden><option value="">Все теги</option></select>
            <span id="uxChips"></span>
            <?php if ($ux_sess && sess_enabled()): ?><button type="button" class="wb ux-an" id="uxAn" aria-pressed="false" aria-haspopup="true" aria-expanded="false" data-tip="Срез аномалий: сейчас или за период"><svg viewBox="0 0 24 24" width="15" height="15" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M10.3 3.9 1.8 18a2 2 0 0 0 1.7 3h17a2 2 0 0 0 1.7-3L13.7 3.9a2 2 0 0 0-3.4 0z"/><path d="M12 9v4M12 17h.01"/></svg>Аномалии<span class="pd" id="uxAnP"></span><span class="n" id="uxAnN" hidden></span><svg class="cv" viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg></button><?php endif; ?>
            <span class="sp"></span>
            <div class="ux-seg" id="uxColsSeg"><button type="button" id="uxColsBtn" aria-haspopup="true" aria-expanded="false"><svg viewBox="0 0 24 24" width="15" height="15" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect width="18" height="18" x="3" y="3" rx="2"/><path d="M9 3v18"/><path d="M15 3v18"/></svg>Колонки</button></div>
            <div class="ux-seg" data-tip="Плотность строк">
                <button type="button" class="on" data-dens="0" aria-label="Обычная плотность"><svg viewBox="0 0 24 24" width="15" height="15" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M4 6h16M4 12h16M4 18h16"/></svg></button>
                <button type="button" data-dens="1" aria-label="Компактная плотность"><svg viewBox="0 0 24 24" width="15" height="15" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M4 5h16M4 9.7h16M4 14.3h16M4 19h16"/></svg></button>
            </div>
        </div>
        <div class="ux-wrap">
            <table class="ux-tbl" id="uxTbl">
                <thead><tr>
                    <th class="srt" data-s="name">Пользователь<span class="sar"></span></th>
                    <th class="srt c-id" data-s="id" data-tip="Сортировка запоминается">ID<span class="sar"></span></th>
                    <th class="srt c-st" data-s="st">Статус<span class="sar"></span></th>
                    <th class="srt c-tr" data-s="tr">Трафик<span class="sar"></span></th>
                    <th class="srt c-ex" data-s="exp">Истекает<span class="sar"></span></th>
                    <th class="c-sq">Сквады</th>
                    <th class="srt c-on" data-s="on">Онлайн<span class="sar"></span></th>
                    <th class="acts"></th>
                </tr></thead>
                <tbody id="uxBody" class="lp-cap"></tbody>
            </table>
        </div>
        <div class="ux-pgr" id="uxPgr"></div>
    </div>

    <?php if ($ux_sess): ?>
    <section class="<?= coll_cls('users_sess', true) ?>" data-coll="users_sess" id="uxSess">
        <button type="button" class="coll-head" onclick="collToggle(this)"><span>Сессии <?php if (!sess_enabled()): ?><span class="tag expired">выключено</span><?php elseif (!function_exists('cron_alive') || !cron_alive()): ?><span class="tag blocked">планировщик не запущен</span><?php elseif ($ux_sc_miss): ?><span class="tag blocked">нет прав токена</span><?php else: ?><span class="tag normal">собирается</span><?php endif; ?><?php if (sess_enabled() && $ux_go !== null): $ux_gm = $ux_go['mode']; ?><?php if ($ux_gm === 'go'): ?><span class="ux-eng go" data-tip="Ноды опрашивает Go-сервис">Go</span><?php elseif ($ux_gm === 'warn'): ?><span class="ux-eng wn" data-tip="<?= h('PHP вместо Go: ' . $ux_go['err']) ?>"><?= ($ux_go['kind'] ?? '') === 'down' ? 'PHP · Go не отвечает' : 'PHP вместо Go' ?></span><?php else: ?><span class="ux-eng php" data-tip="<?= $ux_gm === 'off' ? 'Ноды опрашивает PHP — Go выключен вручную' : 'Ноды опрашивает PHP' ?>">PHP</span><?php endif; ?><?php endif; ?></span>
            <span class="coll-hr"><svg width="30" height="30" class="chev" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="6 9 12 15 18 9"/></svg></span>
        </button>
        <div class="coll-body">
        <?php if (!function_exists('cron_alive')): ?>
        <div class="warn">Нужен планировщик — обновите прослойку.</div>
        <?php elseif (sess_enabled() && !cron_alive()): ?>
        <div class="warn">Планировщик не запущен — история не собирается. Строки для cron — на вкладке <a href="?tab=sysinfo">«О системе»</a>, блок «Планировщик».</div>
        <?php endif; ?>
        <?php if (sess_enabled() && $ux_sc_miss): ?>
        <div class="warn">У API-токена нет прав <?= h(implode(', ', $ux_sc_miss)) ?> — опрос нод не сработает. Выдайте права токену в панели и нажмите «Проверить» на вкладке <a href="?tab=connection">«Подключение»</a>.</div>
        <?php endif; ?>
        <p class="muted ux-sgp">Планировщик спрашивает у панели, кто сейчас онлайн на каждой ноде и с каких IP, и складывает ответы в сессии: нода, IP, провайдер и регион по GeoIP, с какого по какое время. Сама панель историю не хранит. Что короче интервала опроса — в историю не попадёт.</p>
        <form method="post" data-autosave class="ux-sgf">
            <input type="hidden" name="csrf" value="<?= h($token) ?>">
            <input type="hidden" name="action" value="save_sess">
            <div class="ux-sgg">
            <div class="set-row">
                <div class="set-info"><div class="set-t">Собирать историю сессий</div><div class="set-d">Хранятся IP пользователей. Накопленное остаётся до чистки.</div></div>
                <label class="switch"><input type="checkbox" name="sess_enabled" <?= sess_enabled() ? 'checked' : '' ?> data-reload><span class="sl"></span></label>
            </div>
            <div class="set-row">
                <div class="set-info"><div class="set-t">Как часто опрашивать ноды</div><div class="set-d">Каждый опрос — запросы к панели на каждую ноду. Это же — разрешение истории.<?php if (($ux_go['mode'] ?? '') === 'go'): ?> С Go по умолчанию — 1 минута.<?php endif; ?></div></div>
                <select name="sess_every"><?php foreach (sess_every_opts() as $ux_e): ?><option value="<?= $ux_e ?>" <?= sess_every() === $ux_e ? 'selected' : '' ?>><?= $ux_e < 60 ? $ux_e . ' с' : ($ux_e / 60) . ' мин' ?></option><?php endforeach; ?></select>
            </div>
            <div class="set-row">
                <div class="set-info"><div class="set-t">Сколько дней хранить</div><div class="set-d">От 7 до 365. Старше — удаляет планировщик.</div></div>
                <input type="number" name="sess_keep_days" min="7" max="365" value="<?= (int) sess_keep_days() ?>">
            </div>
            <div class="set-row">
                <div class="set-info"><div class="set-t">Статистика в карточке за дней</div><div class="set-d">Окно плиток «IP / провайдеров / нод». 1 — за сутки.</div></div>
                <input type="number" name="sess_win_days" min="1" max="30" value="<?= (int) sess_win_days() ?>">
            </div>
            </div>
        </form>
        <?php if (sess_enabled()): $ux_st = $ux_sst ?? []; ?>
        <p class="muted" style="font-size:.8rem;margin:.8rem 0 0"><?php if (!empty($ux_st['ts'])): ?>Последний опрос <span class="ct-time" data-ts="<?= (int) $ux_st['ts'] ?>"><?= h(date('Y-m-d H:i', (int) $ux_st['ts'])) ?></span>: нод <?= (int) ($ux_st['ok'] ?? 0) ?> из <?= (int) ($ux_st['nodes'] ?? 0) ?>, подключений <?= (int) ($ux_st['rows'] ?? 0) ?>, <?= (int) ($ux_st['ms'] ?? 0) ?> мс.<?php if (!empty($ux_st['fail'])): ?> Не ответили: <?= h(implode(', ', (array) $ux_st['fail'])) ?>.<?php endif; ?><?php if (!empty($ux_st['err'])): ?> Ошибка: <?= h((string) $ux_st['err']) ?>.<?php endif; ?><?php else: ?>Опроса ещё не было — планировщик сделает его в ближайший тик.<?php endif; ?>
        Страна, провайдер и регион берутся из баз GeoIP — их настройки на вкладке <a href="?tab=geoip">«Геобазы»</a>.</p>
        <?php if ($ux_go !== null): ?>
        <p class="muted ux-gol">Ноды опрашивает <?= $ux_go['mode'] === 'go' ? 'Go-сервис' : 'PHP' ?>. Состояние, адрес и секрет Go-сервиса — на вкладке <a href="?tab=sysinfo#siGo">«О системе»</a>.</p>
        <div class="ux-sxh"><h3>Журнал опросов</h3><span class="seg ux-plh" role="group" aria-label="Период сводки"><button type="button" class="on" data-h="24">24 ч</button><button type="button" data-h="72">3 дня</button></span></div>
        <div id="uxPlog" class="ux-plog"><p class="muted" style="font-size:.82rem;margin:.6rem 0 0">Загружаю…</p></div>
        <?php endif; ?>
        <?php endif; ?>
        </div>
    </section>
    <section class="<?= coll_cls('users_anom', true) ?>" data-coll="users_anom" id="uxAnom">
        <button type="button" class="coll-head" onclick="collToggle(this)"><span>Аномалии <?php if (!sess_enabled()): ?><span class="tag expired">сбор сессий выключен</span><?php elseif ($ux_an_rules): ?><span class="tag normal">отслеживается</span><?php else: ?><span class="tag blocked">не отслеживается</span><?php endif; ?></span>
            <span class="coll-hr"><svg width="30" height="30" class="chev" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="6 9 12 15 18 9"/></svg></span>
        </button>
        <div class="coll-body">
        <p class="muted ux-sgp">После каждого опроса снимок «кто сейчас онлайн» сверяется со схемой. Сработала любая группа — событие в журнале пользователя и значок в списке; перестала — событие закрывается, но остаётся. Что не добавлено в группу, не учитывается.</p>
        <form method="post" data-autosave class="ux-sgf">
            <input type="hidden" name="csrf" value="<?= h($token) ?>">
            <input type="hidden" name="action" value="save_anom">
            <input type="hidden" name="sess_anom" id="uxAnJson" value="<?= h(json_encode($ux_an_rules, JSON_UNESCAPED_UNICODE)) ?>">
            <div id="uxAnB" class="ux-anb"></div>
            <div class="ux-sgg">
            <div class="set-row">
                <div class="set-info"><div class="set-t">Устройств, если лимит не задан</div><div class="set-d">«Устройства» в условиях — лимит HWID пользователя; без лимита — это число.</div></div>
                <input type="number" name="sess_nolim" min="1" max="50" value="<?= (int) sess_nolim() ?>">
            </div>
            <div class="set-row">
                <div class="set-info"><div class="set-t">Хранить аномалии, дней</div><div class="set-d">От 7 до 30. Закрытые остаются в журнале до этого срока.</div></div>
                <input type="number" name="sess_anom_keep" min="7" max="30" value="<?= (int) sess_anom_keep_days() ?>">
            </div>
            </div>
        </form>
        </div>
    </section>
    <?php endif; ?>

    <div class="ux-menu" id="uxMenu" role="menu"></div>
    <div class="ux-menu" id="uxAnM" role="menu" aria-label="Аномалии"></div>
    <div class="ux-menu" id="uxCols" aria-label="Колонки таблицы">
        <div class="ux-mt">Колонки</div>
        <?php foreach (['id' => 'ID', 'st' => 'Статус', 'tr' => 'Трафик', 'ex' => 'Истекает', 'sq' => 'Сквады', 'on' => 'Онлайн'] as $ux_k => $ux_l): ?>
        <label class="ux-colr"><input type="checkbox" data-col="<?= h($ux_k) ?>" checked><?= h($ux_l) ?></label>
        <?php endforeach; ?>
    </div>

    <div class="ux-ov" id="uxOv">
        <aside class="ux-dr" id="uxDr" role="dialog" aria-modal="true" aria-label="Пользователь"></aside>
    </div>

    <div class="modal-overlay" id="uxQrOv">
        <div class="modal" style="max-width:380px" role="dialog" aria-modal="true" aria-labelledby="uxQrT">
            <div class="modal-head"><span id="uxQrT">QR-код подписки</span><button type="button" class="modal-x" data-close="qr" aria-label="Закрыть">×</button></div>
            <div class="modal-body"><div class="ux-qr"><div class="box" id="uxQrBox"></div><code id="uxQrL"></code><button type="button" class="btn" id="uxQrCopy">Скопировать ссылку</button></div></div>
        </div>
    </div>

    <div class="modal-overlay" id="uxPickOv">
        <div class="modal" style="max-width:520px" role="dialog" aria-modal="true" aria-labelledby="uxPickT">
            <div class="modal-head"><span id="uxPickT"></span><button type="button" class="modal-x" data-close="pick" aria-label="Закрыть">×</button></div>
            <div class="modal-body" id="uxPickB"></div>
        </div>
    </div>

    <div class="modal-overlay" id="uxCfOv">
        <div class="modal ux-cf" role="alertdialog" aria-modal="true" aria-labelledby="uxCfT">
            <div class="ux-cfh"><span class="ux-cfi" id="uxCfI"></span><div style="min-width:0"><div class="t" id="uxCfT"></div><div class="s" id="uxCfS"></div></div><button type="button" class="modal-x" data-close="cf" aria-label="Закрыть">×</button></div>
            <div class="ux-cfb" id="uxCfB"></div>
            <div class="ux-cff"><span class="h" id="uxCfH"></span><span class="sp"></span><button type="button" class="btn ghost" data-close="cf">Отмена</button><button type="button" class="btn" id="uxCfOk"></button></div>
        </div>
    </div>

    <div class="modal-overlay" id="uxQkOv">
        <div class="modal ux-cf ux-qk" role="dialog" aria-modal="true" aria-labelledby="uxQkT">
            <div class="ux-cfh"><span class="ux-cfi tn-acc" id="uxQkI"></span><div style="min-width:0"><div class="t" id="uxQkT">Быстрые действия</div><div class="s">Кнопки в карточке пользователя · общие для всех админов</div></div><button type="button" class="modal-x" data-close="qk" aria-label="Закрыть">×</button></div>
            <div class="ux-cfb" id="uxQkB"></div>
            <div class="ux-cff"><span class="h" id="uxQkH"></span><span class="sp"></span><button type="button" class="btn ghost" data-qk="def">По умолчанию</button><button type="button" class="btn ghost" data-close="qk">Отмена</button><button type="button" class="btn" id="uxQkOk">Сохранить</button></div>
        </div>
    </div>
</div>
    <script>
    window.UX_CFG = <?= json_encode($ux_cfg, $__jf) ?>;
    window.UX_USERS = <?= json_encode($ux_list, $__jf) ?>;
    </script>
    <script src="assets/tab_users.js?v=<?= substr(@md5_file(__DIR__ . '/../assets/tab_users.js') ?: '0', 0, 10) ?>"></script>
