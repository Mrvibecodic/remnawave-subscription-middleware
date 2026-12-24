<?php
$cm_on = function_exists('sess_enabled') && sess_enabled();
$cm_stale = false;
$cm_d = cmap_view(cmap_period((string) (cmap_presets()[0] ?? 1)), $cm_stale);
$cm_has = is_array($cm_d) && !empty($cm_d['U']);
$cm_keep = sess_keep_days();
$cm_js = JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_INVALID_UTF8_SUBSTITUTE;
$cm_cfg = ['on' => $cm_on, 'keep' => $cm_keep, 'presets' => cmap_presets(), 'ttl' => CMAP_TTL, 'tr' => KPI_TREND_ICO, 'd' => is_array($cm_d) ? ['stale' => $cm_stale] + $cm_d : null];
// Большая сводка в HTML не встраивается — её приносит сжатый ajax из того же кэша.
if ($cm_cfg['d'] !== null && strlen((string) json_encode($cm_cfg['d'], $cm_js)) > 200000) $cm_cfg['d'] = null;
?>
    <link rel="stylesheet" href="assets/tab_users_map.css?v=<?= substr(@md5_file(__DIR__ . '/../assets/tab_users_map.css') ?: '0', 0, 10) ?>">

    <svg width="0" height="0" style="position:absolute" aria-hidden="true">
        <symbol id="cmi-clock" viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></symbol>
        <symbol id="cmi-cal" viewBox="0 0 24 24"><rect x="3" y="5" width="18" height="16" rx="2"/><path d="M16 3v4M8 3v4M3 10h18"/></symbol>
        <symbol id="cmi-plus" viewBox="0 0 24 24"><path d="M12 5v14M5 12h14"/></symbol>
        <symbol id="cmi-minus" viewBox="0 0 24 24"><path d="M5 12h14"/></symbol>
        <symbol id="cmi-reset" viewBox="0 0 24 24"><path d="M3 12a9 9 0 1 0 3-6.7L3 8"/><path d="M3 3v5h5"/></symbol>
        <symbol id="cmi-full" viewBox="0 0 24 24"><path d="M15 3h6v6M9 21H3v-6M21 3l-7 7M3 21l7-7"/></symbol>
        <symbol id="cmi-x" viewBox="0 0 24 24"><path d="M18 6 6 18M6 6l12 12"/></symbol>
        <symbol id="cmi-back" viewBox="0 0 24 24"><path d="m15 18-6-6 6-6"/></symbol>
        <symbol id="cmi-next" viewBox="0 0 24 24"><path d="m9 18 6-6-6-6"/></symbol>
        <symbol id="cmi-ext" viewBox="0 0 24 24"><path d="M15 3h6v6M10 14 21 3M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6"/></symbol>
        <symbol id="cmi-users" viewBox="0 0 24 24"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87M16 3.13a4 4 0 0 1 0 7.75"/></symbol>
        <symbol id="cmi-globe" viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"/><path d="M3 12h18M12 3a14 14 0 0 1 0 18M12 3a14 14 0 0 0 0 18"/></symbol>
        <symbol id="cmi-pin" viewBox="0 0 24 24"><path d="M20 10c0 6-8 12-8 12s-8-6-8-12a8 8 0 0 1 16 0Z"/><circle cx="12" cy="10" r="3"/></symbol>
    </svg>

    <div class="seg">
        <a href="?tab=users">Список</a>
        <a class="on" href="?tab=users&amp;view=map">Карта подключений</a>
<?php if (function_exists('uapps_view') && function_exists('cmap_send')): ?>
        <a href="?tab=users&amp;view=apps">Приложения</a>
<?php endif; ?>
    </div>

<?php if (!$cm_on && !$cm_has): ?>
    <div class="card">
        <div class="loghead"><h2>Карта подключений</h2></div>
        <p class="muted" style="margin:.7rem 0 0">Карта строится из «Сессий» — включите сбор в блоке <a href="?tab=users#uxSess">«Сессии»</a> на вкладке «Список». Первые данные появятся после нескольких опросов нод.</p>
    </div>
<?php else: ?>
    <div class="card cmw" id="cmCard">
        <div class="loghead">
            <h2>Карта подключений <span class="cm-sub" id="cmPerT">за 24 часа</span></h2>
            <div class="loghead-r">
                <div class="cm-per">
                    <div class="seg" id="cmPer">
<?php foreach (cmap_presets() as $__i => $__d): ?>
                        <button type="button"<?= $__i === 0 ? ' class="on"' : '' ?> data-p="<?= (int) $__d ?>"><?= $__d === 1 ? '24 часа' : (int) $__d . ' дней' ?></button>
<?php endforeach; ?>
                        <button type="button" data-p="c" id="cmPerC" aria-haspopup="dialog" data-tip="Свой период"><svg class="cmi" width="15" height="15"><use href="#cmi-cal"/></svg><span>Период</span></button>
                    </div>
                    <div class="cm-pp" id="cmPP" role="dialog" aria-label="Свой период">
                        <h4><svg class="cmi" width="15" height="15"><use href="#cmi-cal"/></svg>Свой период</h4>
                        <div class="r">
                            <label for="cmFrom">С<input type="date" id="cmFrom"></label>
                            <label for="cmTo">По<input type="date" id="cmTo"></label>
                        </div>
                        <div class="q" id="cmPQ">
                            <button type="button" data-q="y">Вчера</button>
                            <button type="button" data-q="w">Прошлая неделя</button>
                            <button type="button" data-q="m">Этот месяц</button>
                        </div>
                        <div class="e" id="cmPE"></div>
                        <div class="f">
                            <button type="button" class="btn ghost" id="cmPX">Отмена</button>
                            <button type="button" class="btn" id="cmPOk">Показать</button>
                        </div>
                    </div>
                </div>
                <select class="cm-sel" id="cmNode" aria-label="Нода"><option value="-1">Все ноды</option></select>
            </div>
        </div>
        <p class="cm-fresh" id="cmFresh"></p>
<?php if (!$cm_on): ?>
        <div class="warn cm-off">Сбор «Сессий» выключен — новых данных нет, показана накопленная история. Включить можно в блоке <a href="?tab=users#uxSess">«Сессии»</a> на вкладке «Список».</div>
<?php endif; ?>

        <div class="cm-kpis" id="cmKpi"></div>

        <div class="cm-grid">
            <div>
                <div class="cm-box" id="cmBox">
                    <div class="cm-mapw" id="cmMapW">
                    <svg class="cm-map" id="cmMap" viewBox="0 0 1000 540" xmlns="http://www.w3.org/2000/svg"><g id="cmGR"></g><g id="cmGC"></g></svg>
                    <div class="cm-ov" id="cmOv"></div>
                    <div class="cm-focus" id="cmFocus"><span class="cm-fl" id="cmFocusF"></span><b id="cmFocusT"></b><button type="button" id="cmFocusX" aria-label="Снять выделение" data-tip="Снять выделение"><svg class="cmi" width="15" height="15"><use href="#cmi-x"/></svg></button></div>
                    <div class="cm-zoom">
                        <button type="button" id="cmZin" aria-label="Приблизить" data-tip="Приблизить"><svg class="cmi" width="15" height="15"><use href="#cmi-plus"/></svg></button>
                        <button type="button" id="cmZout" aria-label="Отдалить" data-tip="Отдалить" disabled><svg class="cmi" width="15" height="15"><use href="#cmi-minus"/></svg></button>
                        <button type="button" id="cmZreset" aria-label="Вся карта" data-tip="Вся карта" hidden><svg class="cmi" width="15" height="15"><use href="#cmi-reset"/></svg></button>
                        <button type="button" id="cmZfs" aria-label="Во весь экран" data-tip="Во весь экран"><svg class="cmi" width="15" height="15"><use href="#cmi-full"/></svg></button>
                    </div>
                    <div class="cm-tip" id="cmTip"></div>
                    <div class="cm-pop" id="cmPop" role="dialog"></div>
                    <div class="cm-hint" id="cmHint">Ctrl + колесо — масштаб</div>
                    </div>
                </div>
                <div class="cm-legend" id="cmLeg"></div>
                <p class="cm-note">Регион — по адресу клиента (ipinfo.io или база городов). У мобильных операторов адрес часто числится в городе, где оператор выходит в интернет, а не там, где абонент. История хранится столько же, сколько сессии — <?= (int) $cm_keep ?> <?= ($cm_keep % 10 === 1 && $cm_keep % 100 !== 11) ? 'день' : (($cm_keep % 10 >= 2 && $cm_keep % 10 <= 4 && ($cm_keep % 100 < 10 || $cm_keep % 100 >= 20)) ? 'дня' : 'дней') ?>.</p>
            </div>
            <div class="cm-side" id="cmSide"></div>
        </div>
    </div>

    <script>window.CMAP_CFG = <?= json_encode($cm_cfg, $cm_js) ?>;</script>
    <script src="assets/cis.js?v=<?= substr(@md5_file(__DIR__ . '/../assets/cis.js') ?: '0', 0, 10) ?>"></script>
    <script src="assets/cisname.js?v=<?= substr(@md5_file(__DIR__ . '/../assets/cisname.js') ?: '0', 0, 10) ?>"></script>
    <script src="assets/tab_users_map.js?v=<?= substr(@md5_file(__DIR__ . '/../assets/tab_users_map.js') ?: '0', 0, 10) ?>"></script>
<?php endif; ?>
