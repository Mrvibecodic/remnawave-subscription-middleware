<?php
declare(strict_types=1);

require __DIR__ . '/_boot.php';

$state = $tt_root . '/data/mock_state.json';
file_put_contents($state, json_encode(['users' => ['AbCdEfGhIjKlMnOp' => ['status' => 'ACTIVE']]]));
$plog  = $tt_root . '/data/mock_panel.log';
$panel = t_serve($tt_root . '/tools', $tt_root . '/tools/mock_panel.php', ['MOCK_STATE' => $state, 'MOCK_LOG' => $plog]);
t_settings(['sub_source' => 'panel', 'remnawave_url' => $panel, 'remnawave_api_key' => 'test-token', 'geoip_auto' => '0']);
// Проверка обновлений ходит на GitHub — в тесте она уже «была».
set_setting('update_state', json_encode(['checked_at' => time()]));

$mw  = t_serve($tt_root, $tt_root . '/tools/tests/_router.php', [], ['opcache.enable' => '0']);
$jar = t_admin_login($mw);
[$c, $hd, $b] = t_http('GET', $mw . '/admin/index.php', [], null, $jar);
t_eq('админка: главная после входа', $c, 200);
t_eq('админка: адрес не уходит на внешние сайты', $hd['referrer-policy'] ?? '', 'same-origin');
t_ok('шапка: ссылка на документацию', strpos($b, 'class="hbtn hbtn-doc" href="' . DOC_URL . '"') !== false);
preg_match_all('~[?&]tab=([a-z_]+)~', $b, $m);
$tabs = array_values(array_unique($m[1]));
t_ok('админка: в меню есть вкладки', count($tabs) >= 10, implode(',', $tabs));
foreach ($tabs as $tab) {
    [$c, , $page] = t_http('GET', $mw . '/admin/index.php?tab=' . $tab, [], null, $jar);
    t_ok('вкладка ' . $tab . ' открывается', $c === 200 && strpos($page, '</html>') !== false, 'код ' . $c);
}

$ulist = static function () use ($plog): int { return substr_count((string) @file_get_contents($plog), ' /api/users' . "\n"); };
db()->exec('DELETE FROM admin_cache');
$n0 = $ulist();
[$c, , $page] = t_http('GET', $mw . '/admin/index.php?tab=reqlog', [], null, $jar);
t_ok('лог запросов: открытие тянет список пользователей панели', $c === 200 && $ulist() > $n0);
$n1 = $ulist();
// Снимок пользователей старше 20 с, но моложе 5 минут: тики читают его, кнопка «Обновить» идёт в панель
$pu = admin_cache_get('pref_users', PHP_INT_MAX); $pu['ts'] -= 60; admin_cache_put('pref_users', $pu);
for ($i = 0; $i < 3; $i++) {
    [$c, , $b] = t_http('GET', $mw . '/admin/index.php?tab=reqlog&ajax=reqlog', [], null, $jar);
    $j = json_decode($b, true);
    t_ok('лог запросов: тик автообновления ' . ($i + 1), $c === 200 && !empty($j['ok']) && isset($j['html']));
}
t_eq('лог запросов: тики автообновления живут кэшем, панель не опрашивают', $ulist(), $n1);
[$c, , $b] = t_http('GET', $mw . '/admin/index.php?tab=reqlog&ajax=reqlog&fresh=1', [], null, $jar);
t_ok('лог запросов: кнопка «Обновить» тянет свежий список', $c === 200 && $ulist() > $n1);
t_ok('лог запросов: по умолчанию обновление раз в 60 с', strpos($page, 'value="60" selected') !== false);
preg_match('~name="csrf" value="([0-9a-f]+)"~', $page, $m);
$save = static function (string $v) use ($mw, $jar, $m): string {
    t_http('POST', $mw . '/admin/index.php', ['content-type' => 'application/x-www-form-urlencoded'], http_build_query(['csrf' => $m[1], 'action' => 'save_reqlog_refresh', 'reqlog_refresh' => $v, 'xhr' => '1']), $jar);
    [, , $p] = t_http('GET', $mw . '/admin/index.php?tab=reqlog', [], null, $jar);
    return preg_match('~<select name="reqlog_refresh".*?<option value="(\d+)" selected>~s', $p, $mm) ? $mm[1] : '';
};
t_eq('лог запросов: «при открытии» сохраняется', $save('0'), '0');
t_eq('лог запросов: чужое значение интервала не принимается', $save('7'), '0');

[, , $page] = t_http('GET', $mw . '/admin/index.php?tab=users', [], null, $jar);
t_ok('пользователи: по умолчанию сортировка по ID, новые сверху', strpos($page, '"sort":{"k":"id","d":-1}') !== false);
preg_match('~"csrf":"([0-9a-f]+)"~', $page, $m);
$usort = static function (string $v) use ($mw, $jar, $m): string {
    [, , $r] = t_http('POST', $mw . '/admin/index.php?ajax=users_sort', ['content-type' => 'application/x-www-form-urlencoded'], http_build_query(['csrf' => $m[1], 'sort' => $v]), $jar);
    [, , $p] = t_http('GET', $mw . '/admin/index.php?tab=users', [], null, $jar);
    return preg_match('~"sort":(\{[^}]*\})~', $p, $mm) ? $mm[1] : '';
};
t_eq('пользователи: сортировка сохраняется в настройках', $usort('name:asc'), '{"k":"name","d":1}');
t_eq('пользователи: чужой ключ сортировки не принимается', $usort('hack:asc'), '{"k":"name","d":1}');
$ucols = static function (string $v) use ($mw, $jar, $m): string {
    t_http('POST', $mw . '/admin/index.php?ajax=users_cols', ['content-type' => 'application/x-www-form-urlencoded'], http_build_query(['csrf' => $m[1], 'hide' => $v]), $jar);
    [, , $p] = t_http('GET', $mw . '/admin/index.php?tab=users', [], null, $jar);
    return preg_match('~"hide":(\[[^\]]*\])~', $p, $mm) ? $mm[1] : '';
};
t_ok('пользователи: по умолчанию все колонки видны', strpos($page, '"hide":[]') !== false);
t_eq('пользователи: скрытые колонки сохраняются', $ucols('sq,on'), '["sq","on"]');
t_eq('пользователи: чужие колонки отбрасываются, имя скрыть нельзя', $ucols('nm,hack,id'), '["id"]');
t_eq('пользователи: пустой список — все видны', $ucols(''), '[]');
$uquick = static function (string $v) use ($mw, $jar, $m): array {
    [, , $r] = t_http('POST', $mw . '/admin/index.php?ajax=users_quick', ['content-type' => 'application/x-www-form-urlencoded'], http_build_query(['csrf' => $m[1], 'list' => $v]), $jar);
    [, , $p] = t_http('GET', $mw . '/admin/index.php?tab=users', [], null, $jar);
    return [json_decode($r, true)['ok'] ?? null, preg_match('~"quick":(\[[^\]]*\])~', $p, $mm) ? $mm[1] : ''];
};
t_ok('пользователи: быстрые действия по умолчанию', strpos($page, '"quick":[{"n":"","tm":1,"tu":"m","hw":0,"tl":0,"rs":0},{"n":"","tm":3,') !== false);
t_eq('пользователи: быстрые действия сохраняются', $uquick('[{"n":"  Квартал ","tm":3,"tu":"m","rs":1},{"tm":7,"tu":"d","hw":2,"tl":50}]'), [true, '[{"n":"Квартал","tm":3,"tu":"m","hw":0,"tl":0,"rs":1},{"n":"","tm":7,"tu":"d","hw":2,"tl":50,"rs":0}]']);
t_eq('пользователи: действие без изменений не принимается', $uquick('[{"n":"пусто"}]')[0], false);
t_eq('пользователи: срок больше допустимого не принимается', $uquick('[{"tm":121,"tu":"m"}]')[0], false);
t_eq('пользователи: больше 8 действий не принимается', $uquick(json_encode(array_fill(0, 9, ['tm' => 1])))[0], false);
t_eq('пользователи: имя не строкой — пустое, без предупреждений', $uquick('[{"n":[1],"tm":1}]'), [true, '[{"n":"","tm":1,"tu":"m","hw":0,"tl":0,"rs":0}]']);
t_eq('пользователи: число строкой из цифр принимается', $uquick('[{"tm":"5","tu":"d"}]'), [true, '[{"n":"","tm":5,"tu":"d","hw":0,"tl":0,"rs":0}]']);
t_eq('пользователи: число массивом не принимается', $uquick('[{"tm":[5]}]')[0], false);
t_eq('пользователи: дробное число не принимается', $uquick('[{"hw":1.5}]')[0], false);
t_eq('пользователи: пустой список действий сохраняется', $uquick('[]'), [true, '[]']);
t_ok('пользователи: «Сессии и аномалии» по умолчанию свёрнуты', strpos($page, '<section class="coll collapsed" data-coll="users_sess"') !== false);
$N = '11111111-1111-4111-8111-111111111111';
file_put_contents($state, json_encode(['users' => ['AbCdEfGhIjKlMnOp' => ['status' => 'ACTIVE', 'node' => $N]], 'nodes' => [$N => ['name' => 'Amsterdam', 'cc' => 'NL']], 'hosts' => [['remark' => 'NL · WS', 'address' => 'ams.example.net', 'nodes' => [$N]]]]));
// Вкладки выше уже сняли справочники панели без нод — снимок устарел, как через 10 минут.
db()->exec("DELETE FROM admin_cache WHERE k IN ('pref_nodes', 'pref_hosts', 'sess_nodes')");
[, , $page] = t_http('GET', $mw . '/admin/index.php?tab=users', [], null, $jar);
t_ok('пользователи: последняя нода — имя ноды и хосты панели в конфиге списка', strpos($page, '"nodes":{"' . $N . '":{"n":"Amsterdam","h":["NL · WS"]}}') !== false);

[, , $page] = t_http('GET', $mw . '/admin/index.php?tab=sysinfo', [], null, $jar);
t_ok('OPcache выключен — предупреждение на «О системе»', strpos($page, '<b>OPcache выключен.</b>') !== false);

if (extension_loaded('Zend OPcache')) {
    $mw2 = t_serve($tt_root, $tt_root . '/tools/tests/_router.php', [], ['opcache.enable' => '1']);
    $jar2 = t_admin_login($mw2);
    [, , $page] = t_http('GET', $mw2 . '/admin/index.php?tab=sysinfo', [], null, $jar2);
    t_ok('OPcache включён — предупреждения нет', strpos($page, 'Окружение') !== false && strpos($page, 'OPcache выключен') === false);
    @mkdir($tt_root . '/data/opcache', 0700);
    $mw3 = t_serve($tt_root, $tt_root . '/tools/tests/_router.php', [], ['opcache.enable' => '1', 'opcache.file_cache' => $tt_root . '/data/opcache', 'opcache.file_cache_only' => '1']);
    $jar3 = t_admin_login($mw3);
    [, , $page] = t_http('GET', $mw3 . '/admin/index.php?tab=sysinfo', [], null, $jar3);
    t_ok('только файловый кэш OPcache — предупреждения нет', strpos($page, 'Окружение') !== false && strpos($page, 'OPcache выключен') === false);
}

// Вебхуки об устройствах: модель, ОС и клиент попадают в историю карточки и в лог вебхуков, hwid — нет
t_settings(['webhook_secret' => 'whsec']);
unset($GLOBALS['submw_settings_cache']);
$whPost = static function (array $payload) use ($mw): int {
    $raw = json_encode($payload, JSON_UNESCAPED_UNICODE);
    [$c] = t_http('POST', $mw . '/webhook.php', ['content-type' => 'application/json', 'x-remnawave-signature' => hash_hmac('sha256', $raw, 'whsec')], $raw);
    return $c;
};
$whUser = ['uuid' => '00000000-0000-4000-8000-000000000000', 'id' => 1, 'shortUuid' => 'AbCdEfGhIjKlMnOp', 'username' => 'user0', 'status' => 'ACTIVE'];
t_eq('hwid-вебхук принят', $whPost(['event' => 'user_hwid_devices.added', 'timestamp' => gmdate('c'), 'data' => ['user' => $whUser, 'hwidUserDevice' => ['hwid' => 'HW-SECRET-1', 'platform' => 'android', 'osVersion' => '14', 'deviceModel' => 'Pixel 8', 'userAgent' => "Happ/2.1.0\x01"]]]), 200);
t_eq('hwid-вебхук об удалении принят', $whPost(['event' => 'user_hwid_devices.deleted', 'timestamp' => gmdate('c'), 'data' => ['user' => $whUser, 'hwidUserDevice' => ['hwid' => 'HW-SECRET-1', 'platform' => 'ios', 'osVersion' => '17.4', 'deviceModel' => 'iPhone15,2']]]), 200);
$hist = ua_history('AbCdEfGhIjKlMnOp');
$hw = array_values(array_filter($hist, static fn($e) => $e['k'] === 'wh' && strpos($e['ev'], 'user_hwid') === 0));
t_eq('история: устройство из вебхука — модель, платформа, версия ОС, клиент', array_map(static fn($e) => $e['dev'], $hw), ['iPhone15,2 · ios 17.4', 'Pixel 8 · android 14 · Happ/2.1.0']);
$st = $tt_pdo->query("SELECT meta FROM webhook_log WHERE event LIKE 'user_hwid%'");
$metas = implode("\n", $st->fetchAll(PDO::FETCH_COLUMN));
t_ok('hwid в журнал вебхуков не пишется', strpos($metas, 'HW-SECRET') === false && strpos($metas, '"hw"') !== false);
[, , $page] = t_http('GET', $mw . '/admin/index.php?tab=whlog', [], null, $jar);
t_ok('лог вебхуков показывает устройство', strpos($page, 'Pixel 8 · android 14 · Happ/2.1.0') !== false && strpos($page, 'HW-SECRET') === false);

// Слияние подписок: вебхук о новой второй учётке стирает «второй учётки нет» у основной
t_settings(['addsub_enabled' => '1', 'addsub_username_suffix' => '_addsub']);
unset($GLOBALS['submw_settings_cache']);
addsub_ensure();
$tt_pdo->prepare('INSERT INTO addsub_cache (main_short, add_url, ts) VALUES (?, NULL, ?)')->execute(['AbCdEfGhIjKlMnOp', time()]);
file_put_contents($state, json_encode(['users' => ['AbCdEfGhIjKlMnOp' => ['status' => 'ACTIVE', 'username' => 'user0'], 'SecondUser000001' => ['status' => 'ACTIVE', 'username' => 'user0_addsub']]]));
t_eq('вебхук о второй учётке принят', $whPost(['event' => 'user.created', 'timestamp' => gmdate('c'), 'data' => ['uuid' => '00000000-0000-4000-8000-000000000001', 'id' => 2, 'shortUuid' => 'SecondUser000001', 'username' => 'user0_addsub', 'status' => 'ACTIVE']]), 200);
t_eq('отрицательная запись основной учётки стёрта', (int) $tt_pdo->query("SELECT COUNT(*) FROM addsub_cache WHERE main_short = 'AbCdEfGhIjKlMnOp'")->fetchColumn(), 0);
unset($GLOBALS['submw_settings_cache']);
t_ok('принятый вебхук отмечен как живой', time() - (int) setting('webhook_seen_ts', '0') < 60);
t_settings(['addsub_enabled' => '0']);

// Грейс-сквад: форма уходит ровно с теми полями, что есть на странице.
$gsv = static function (array $squads, array $x = []) use ($mw, $jar, $state): array {
    file_put_contents($state, json_encode(['users' => []] + $squads));
    db()->exec("DELETE FROM admin_cache WHERE k LIKE 'pref%'");
    [, , $p] = t_http('GET', $mw . '/admin/index.php?tab=subst', [], null, $jar);
    $p = substr($p, (int) strpos($p, 'value="save_grace"'));
    preg_match('~name="csrf" value="([0-9a-f]+)"~', $p, $m);
    $f = ['csrf' => $m[1], 'action' => 'save_grace', 'xhr' => '1'];
    foreach (['grace_squad_uuid', 'grace_external_squad_uuid'] as $k) {
        if (strpos($p, 'type="hidden" name="' . $k . '"') !== false) $f[$k] = '';
        if (preg_match('~type="radio" name="' . $k . '" value="([^"]*)" checked~', $p, $r)) $f[$k] = $r[1];
    }
    t_http('POST', $mw . '/admin/index.php', ['content-type' => 'application/x-www-form-urlencoded'], http_build_query($x + $f), $jar);
    unset($GLOBALS['submw_settings_cache']);
    return [setting('grace_squad_uuid'), setting('grace_external_squad_uuid')];
};
$gl = ['squads' => [['uuid' => 'sq-1', 'name' => 'A'], ['uuid' => 'sq-2', 'name' => 'B']], 'esquads' => [['uuid' => 'ex-1', 'name' => 'E']]];
set_setting('grace_squad_uuid', ''); set_setting('grace_external_squad_uuid', '');
t_eq('грейс-сквад: не выбран — пусто', $gsv($gl), ['', '']);
t_eq('грейс-сквад: выбор сохраняется', $gsv($gl, ['grace_squad_uuid' => 'sq-2', 'grace_external_squad_uuid' => 'ex-1']), ['sq-2', 'ex-1']);
t_eq('грейс-сквад: другая правка на вкладке выбор не трогает', $gsv($gl, ['grace_days' => '5']), ['sq-2', 'ex-1']);
t_eq('грейс-сквад: панель не отдала список — выбор на месте', $gsv([], ['grace_days' => '6']), ['sq-2', 'ex-1']);
t_eq('грейс-сквад: выбранный удалён в панели — сбрасывается', $gsv(['squads' => [['uuid' => 'sq-1', 'name' => 'A']]] + $gl), ['', 'ex-1']);

t_done();
