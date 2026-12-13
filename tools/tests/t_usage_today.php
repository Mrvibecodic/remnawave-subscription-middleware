<?php
declare(strict_types=1);

require __DIR__ . '/_boot.php';

$state = $tt_root . '/data/mock_state.json';
$mlog  = $tt_root . '/data/mock.log';
$N1 = '11111111-1111-4111-8111-111111111111';
$N2 = '22222222-2222-4222-8222-222222222222';
$GB = 1073741824;
$mock = static function ($today) use ($state, $N1, $N2) {
    file_put_contents($state, json_encode([
        'users' => ['AbCdEfGhIjKlMnOp' => ['username' => 'ivan'], 'QrStUvWxYz012345' => ['username' => 'olga']],
        'nodes' => [$N1 => ['name' => 'Amsterdam', 'cc' => 'NL'], $N2 => ['name' => 'Frankfurt', 'cc' => 'DE']],
        'today' => $today,
    ]));
    admin_cache_put('usage_today', ['day' => '1970-01-01']);
};
$mock([$N1 => ['1' => $GB, '2' => 2 * $GB], $N2 => ['1' => 512 * 1048576, '2' => 0]]);
$panel = t_serve($tt_root . '/tools', $tt_root . '/tools/mock_panel.php', ['MOCK_STATE' => $state, 'MOCK_LOG' => $mlog]);
t_settings(['sub_source' => 'panel', 'remnawave_url' => $panel, 'remnawave_api_key' => 'test-token', 'geoip_auto' => '0']);
set_setting('update_state', json_encode(['checked_at' => time()]));
$mw = t_serve($tt_root, $tt_root . '/tools/tests/_router.php');
$today = static fn() => substr_count((string) @file_get_contents($mlog), 'TODAY ');
$d0 = gmdate('Y-m-d');

$cat = array_values(array_filter(tokscope_catalog(), fn($r) => $r['s'] === usage_today_scope()));
t_ok('каталог прав: POST с телом', count($cat) === 1 && $cat[0]['m'] === 'POST' && isset($cat[0]['b']));

$e = '';
$d = usage_today($e);
t_ok('сумма по нодам по id пользователя, нули пропущены', is_array($d) && $d['m'] == ['1' => $GB + 512 * 1048576, '2' => 2 * $GB] && count($d['m']) === 2, $e . ' ' . json_encode($d));
t_ok('один запрос за сутки UTC по всем нодам', $today() === 1 && strpos((string) file_get_contents($mlog), 'TODAY ' . $d0 . ' ' . $d0 . ' 1 ' . $N1 . ',' . $N2) !== false);

$d = usage_today($e);
t_ok('повтор в течение минуты — из кэша', is_array($d) && $today() === 1);

$cfg = usage_today_cfg();
t_ok('страница получает свежие данные сразу', is_array($cfg['d']) && $cfg['d']['day'] === $d0 && !$cfg['off'] && json_encode($cfg['d']['m']) === json_encode(['1' => $GB + 512 * 1048576, '2' => 2 * $GB]), json_encode($cfg));

admin_cache_put('usage_today', ['day' => $d0, 'src' => 'другая-панель', 'm' => ['1' => 5], 'ts' => time()]);
$d = usage_today($e);
t_ok('кэш другой панели не используется', is_array($d) && ($d['m']['1'] ?? 0) === $GB + 512 * 1048576 && $today() === 2);

admin_cache_put('usage_today', ['day' => '2000-01-01', 'src' => panel_users_src(), 'm' => ['1' => 5], 'ts' => time()]);
t_ok('кэш прошлых суток не используется', usage_today_cfg()['d'] === null && (usage_today($e)['m']['1'] ?? 0) === $GB + 512 * 1048576);

$mock([]);
$d = usage_today($e);
t_ok('трафика нет — пусто', is_array($d) && $d['m'] === [], $e);
t_eq('пустой результат в конфиге — объект', json_encode(usage_today_cfg()['d']['m']), '{}');

$mock('403');
t_ok('нет права — ошибка с названием права', usage_today($e) === null && strpos($e, usage_today_scope()) !== false, $e);
$cfg = usage_today_cfg();
t_ok('нет права — место под цифру не резервируется', $cfg['d'] === null && $cfg['off'] === true, json_encode($cfg));

$mock([$N2 => ['2' => 3 * $GB]]);
$jar = t_admin_login($mw);
[$c, , $page] = t_http('GET', $mw . '/admin/index.php?tab=users', [], null, $jar);
t_ok('конфиг вкладки', $c === 200 && strpos($page, '"utd":{"sc":"bandwidth-stats:node-usage","d":null,"off":false}') !== false);
[$c, , $b] = t_http('GET', $mw . '/admin/index.php?ajax=utoday', [], null, $jar);
$j = json_decode($b, true);
t_ok('ajax utoday', $c === 200 && !empty($j['ok']) && $j['m'] === ['2' => 3 * $GB] && $j['day'] === $d0, $b);
[$c, , $page] = t_http('GET', $mw . '/admin/index.php?tab=users', [], null, $jar);
t_ok('после запроса страница берёт данные из кэша', strpos($page, '"d":{"day":"' . $d0 . '","m":{"2":' . (3 * $GB) . '}}') !== false);
[, , $b2] = t_http('GET', $mw . '/admin/index.php?ajax=utoday');
t_ok('без входа данных нет', strpos($b2, '"m"') === false);

t_done();
