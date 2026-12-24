<?php
// Библиотека примеров нужна только этой вкладке — на запросах подписки её не грузим.
require_once dirname(__DIR__, 2) . '/lib/panelrules_recipes.php';
$pr_j = static fn($v) => json_encode($v, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
$pr_types = [];
foreach (pr_types() as $t) {
    $d = ['XRAY_BASE64' => 'понимают все приложения', 'XRAY_JSON' => 'с маршрутизацией · Happ, v2rayNG, Streisand', 'MIHOMO' => 'YAML · FlClash, Clash Verge, Koala',
          'STASH' => 'YAML для Stash', 'CLASH' => 'YAML старого Clash', 'SINGBOX' => 'JSON · Karing, SFA, Hiddify', 'BROWSER' => 'для браузера; через страницу подписки — только если это первое совпавшее правило',
          'BLOCK' => '403 Forbidden', 'STATUS_CODE_404' => '404, как будто ссылки нет', 'STATUS_CODE_451' => '451', 'SOCKET_DROP' => 'без ответа, как сканерам'][$t];
    $pr_types[] = ['v' => $t, 'l' => pr_type_label($t), 'k' => pr_type_kind($t), 'd' => $d];
}
$pr_scopes = pr_scopes();
?>
    <link rel="stylesheet" href="assets/tab_panel_rules.css?v=<?= substr(@md5_file(__DIR__ . '/../assets/tab_panel_rules.css') ?: '0', 0, 10) ?>">
    <div class="pr-wrap pr-x" id="prRoot">
    <section class="<?= coll_cls('pr_help', true) ?>" data-coll="pr_help">
        <button type="button" class="coll-head" onclick="collToggle(this)"><span>Как работают правила</span>
            <span class="coll-hr"><svg width="30" height="30" class="chev" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="6 9 12 15 18 9"/></svg></span>
        </button>
        <div class="coll-body">
            <div class="pr-help">
                <div class="pr-hc"><div class="n">1</div><div class="t">Сверху вниз, первое совпавшее</div><div class="d">Панель читает правила по порядку и выполняет первое, которое подошло. Что ниже — не смотрит. Порядок меняется перетаскиванием.</div></div>
                <div class="pr-hc"><div class="n">2</div><div class="t">Кому · что отдать · что поменять</div><div class="d">Условия смотрят только на заголовки запроса: приложение, устройство, домен. Ответ — формат конфига, страница или отказ. Модификации — заголовки, шаблон, серверы.</div></div>
                <div class="pr-hc"><div class="n">3</div><div class="t">Последним — правило без условий</div><div class="d">Кто не подошёл ни под одно правило, получает 403. Поэтому в конце всегда стоит правило «всем остальным».</div></div>
            </div>
            <p class="pr-hl">Правила хранятся в панели — прослойка их читает, помогает редактировать и отправляет обратно, перед отправкой сохраняя снимок. На выдачу подписки через прослойку они влияют так же, как и без неё. Цифры «за 7 дней» считает тестер самой панели по настоящим клиентам из лога запросов.</p>
        </div>
    </section>

    <div id="prRo" class="pr-ro" hidden>
        <div class="ic"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg></div>
        <div><div class="t">Только просмотр</div><div class="d" id="prRoText"></div></div>
        <div class="act"><a class="pr-ghost" href="?tab=connection#tokscopes">Права API-токена</a></div>
    </div>

    <div class="card" id="prCard">
        <div class="pr-top">
            <h2>Правила ответа панели</h2>
            <span class="pr-sub" id="prSub">читаю правила из панели…</span>
            <span class="sp"></span>
            <span class="pr-seg" id="prView"><button type="button" class="on" data-v="wf">Водопад</button><button type="button" data-v="json">JSON</button></span>
            <button type="button" class="pr-ghost" id="prSnapsBtn"><svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 8v4l3 3"/><circle cx="12" cy="12" r="9"/></svg>Снимки <span id="prSnapsN" style="font-size:.72rem;color:var(--muted)"></span></button>
        </div>
        <div class="pr-ctx" id="prCtx"></div>
        <div class="pr-in" id="prIn" hidden>
            <div class="n" id="prInN"></div>
            <div><div class="stack" id="prStack"></div><div class="leg" id="prLeg"></div></div>
            <div class="r"><span class="pr-seg" id="prHours"><button type="button" class="on" data-h="168">7 дн</button><button type="button" data-h="720">30 дн</button></span><span id="prStale"></span></div>
        </div>
        <p class="pr-how">Запрос входит сверху и идёт вниз, пока не подойдёт под первое правило — там и остаётся. Что ниже — для него не существует. Поэтому порядок и есть приоритет, а последним стоит правило без условий.</p>
        <div id="prGlint" class="pr-glint"></div>
        <div id="prWf" class="pr-wf"></div>
        <div id="prJson" class="pr-json" hidden>
            <textarea id="prJsonTa" spellcheck="false"></textarea>
            <div class="pr-jst"><span class="st" id="prJsonSt"></span><span class="pr-sub">Неизвестные поля панель молча выкинет — прослойка их покажет.</span><span class="sp"></span><button type="button" class="pr-ghost" id="prJsonFile">Загрузить из файла</button><input type="file" id="prJsonInput" accept="application/json,.json" hidden><button type="button" class="pr-ghost" id="prJsonDl">Скачать</button><button type="button" class="pr-prim" id="prJsonApply">Применить к водопаду</button></div>
        </div>
        <div class="pr-foot">
            <button type="button" class="pr-prim" id="prAdd"><svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round"><path d="M12 5v14M5 12h14"/></svg>Правило</button>
            <button type="button" class="pr-ghost" id="prLibBtn"><svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"/><path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2z"/></svg>Из примера</button>
            <button type="button" class="pr-ghost" id="prTestBtn"><svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M9 11l3 3L22 4"/><path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"/></svg>Проверить запросом</button>
            <button type="button" class="pr-ghost" id="prMapBtn">Прогнать по клиентам</button>
            <span class="sp"></span>
            <span class="pr-dirty" id="prDirty"></span>
            <button type="button" class="pr-ghost" id="prRevert" hidden>Отменить правки</button>
            <button type="button" class="pr-prim" id="prPush" disabled><svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 2 11 13"/><path d="M22 2 15 22l-4-9-9-4z"/></svg>Отправить в панель</button>
        </div>
    </div>

    <div class="pr-popov" id="prPopOv"></div>
    <div class="pr-pop" id="prPop" hidden></div>

    <div class="modal-overlay" id="prLib"><div class="modal pr-modal" role="dialog" aria-modal="true" aria-label="Добавить из примера"><div class="modal-head"><span>Добавить из примера</span><button type="button" class="modal-x" data-close="prLib" aria-label="Закрыть">×</button></div><div class="modal-body" id="prLibBody"></div></div></div>
    <div class="modal-overlay" id="prSnaps"><div class="modal pr-modal" role="dialog" aria-modal="true" aria-label="Снимки правил панели"><div class="modal-head"><span>Снимки правил панели</span><button type="button" class="modal-x" data-close="prSnaps" aria-label="Закрыть">×</button></div><div class="modal-body" id="prSnapsBody"></div></div></div>
    <div class="modal-overlay" id="prTest"><div class="modal pr-modal" role="dialog" aria-modal="true" aria-label="Проверка черновика одним запросом"><div class="modal-head"><span>Проверка черновика одним запросом</span><button type="button" class="modal-x" data-close="prTest" aria-label="Закрыть">×</button></div><div class="modal-body" id="prTestBody"></div></div></div>
    <div class="modal-overlay" id="prConfirm"><div class="modal pr-modal sm" role="dialog" aria-modal="true" aria-label="Отправить в панель"><div class="modal-head"><span>Отправить в панель</span><button type="button" class="modal-x" data-close="prConfirm" aria-label="Закрыть">×</button></div><div class="modal-body" id="prConfirmBody"></div></div></div>
    </div>

    <script>
    var PR = {
        csrf: <?= $pr_j($token) ?>,
        types: <?= $pr_j($pr_types) ?>,
        ops: {EQUALS:'равно',NOT_EQUALS:'не равно',CONTAINS:'содержит',NOT_CONTAINS:'не содержит',STARTS_WITH:'начинается с',NOT_STARTS_WITH:'не начинается с',ENDS_WITH:'заканчивается на',NOT_ENDS_WITH:'не заканчивается на',REGEX:'подходит под выражение',NOT_REGEX:'не подходит под выражение'},
        hdrs: [['user-agent','Приложение (User-Agent)'],['accept','Чем открыли (Accept)'],['x-device-os','ОС устройства'],['x-ver-os','Версия ОС'],['x-device-model','Модель устройства'],['x-hwid','Номер устройства (HWID)'],['host','Домен подписки (Host)'],['cf-ipcountry','Страна (Cloudflare)'],['x-remnawave-injected-short-uuid','Ссылка подписки (shortUuid)']],
        modMin: <?= $pr_j(pr_mod_min()) ?>,
        modLbl: <?= $pr_j(array_combine(pr_mod_keys(), array_map('pr_mod_label', pr_mod_keys()))) ?>,
        apps: <?= $pr_j(pr_app_catalog()) ?>,
        known: <?= $pr_j(pr_known_headers()) ?>,
        vars: <?= $pr_j(pr_vars()) ?>,
        recipes: <?= $pr_j(pr_recipes()) ?>,
        sections: <?= $pr_j(pr_recipe_sections()) ?>,
        b64: <?= $pr_j(function_exists('rules_b64_headers') ? rules_b64_headers() : ['profile-title', 'announce']) ?>,
        scopes: <?= $pr_j($pr_scopes) ?>
    };
    </script>
    <script src="assets/tab_panel_rules.js?v=<?= substr(@md5_file(__DIR__ . '/../assets/tab_panel_rules.js') ?: '0', 0, 10) ?>"></script>
