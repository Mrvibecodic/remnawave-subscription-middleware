<?php
declare(strict_types=1);

// «Резерв от доп. подписки»: когда запомненные данные входа второй подписки подставляются, а когда стираются.
require __DIR__ . '/_boot.php';

$state = $tt_root . '/data/mock_state.json';
$mlog  = $tt_root . '/data/mock.log';
$A = 'MainUserAAAAAAA1';
$B = 'SubUserBBBBBBBB1';
$idA = 'aaaaaaaa-aaaa-4aaa-8aaa-aaaaaaaaaaaa';
$idB = 'bbbbbbbb-bbbb-4bbb-8bbb-bbbbbbbbbbbb';
$cfg = static fn(string $remarks, string $id) => [
    'remarks'   => $remarks,
    'outbounds' => [
        ['tag' => 'proxy', 'protocol' => 'vless',
         'settings' => ['vnext' => [['address' => 'r1.example.net', 'port' => 443, 'users' => [['id' => $id, 'encryption' => 'none']]]]],
         'streamSettings' => ['network' => 'tcp', 'security' => 'tls', 'tlsSettings' => ['serverName' => 'r1.example.net']]],
        ['tag' => 'direct', 'protocol' => 'freedom'],
    ],
];
$bodyA = json_encode([$cfg('Резерв', $idA)], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
$bodyB = json_encode([$cfg('Резерв B', $idB)], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
$userA = ['username' => 'alice', 'bodies' => ['xray' => $bodyA]];
$userB = ['username' => 'alice_addsub', 'bodies' => ['xray' => $bodyB]];
$put = static function (array $st) use ($state) { file_put_contents($state, json_encode($st, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)); };
$put(['users' => [$A => $userA, $B => $userB]]);
$panel = t_serve($tt_root . '/tools', $tt_root . '/tools/mock_panel.php', ['MOCK_STATE' => $state, 'MOCK_LOG' => $mlog]);
t_settings(['sub_source' => 'panel', 'remnawave_url' => $panel, 'remnawave_api_key' => 'test-token', 'geoip_auto' => '0', 'apisub_accept' => '1',
            'addsub_enabled' => '1', 'addsub_username_suffix' => '_addsub', 'addsub_merge_xray' => '1', 'addsub_xray_swap' => '1']);
set_setting('update_state', json_encode(['checked_at' => time()]));
$mw = t_serve($tt_root, $tt_root . '/tools/tests/_router.php');

addsub_ensure();
addsub_swap_ensure();
$fresh = static function () use ($tt_pdo) { $tt_pdo->exec('DELETE FROM addsub_cache'); rw_user_memo_drop(); };
$saved = static fn() => addsub_swap_load($A) !== [];
// Какие данные входа получил сервер-резерв в выдаче основной подписки
$who = static function () use ($mw, $A, $idA, $idB) {
    [$code, , $body] = t_http('GET', $mw . '/api/sub/' . $A, ['user-agent' => 'Happ/3.0.0']);
    $a = substr_count((string) $body, $idA); $b = substr_count((string) $body, $idB);
    return $code !== 200 ? 'http ' . $code : ($a && !$b ? 'A' : ($b && !$a ? 'B' : "A={$a} B={$b}"));
};

$fresh();
t_eq('вторая активна: резерв с данными второй, они запомнены', [$who(), $saved()], ['B', true]);

$put(['users' => [$A => $userA, $B => $userB + ['mode' => 'apidown']]]);
t_eq('вторая не ответила: подставлены запомненные', [$who(), $saved()], ['B', true]);

$put(['users' => [$A => $userA, $B => $userB + ['status' => 'EXPIRED']]]);
$fresh();
t_eq('вторая истекла: подставлены запомненные (сервер не подключится)', [$who(), $saved()], ['B', true]);

$put(['users' => [$A => $userA, $B => $userB], 'un_fail' => true]);
$fresh();
t_eq('панель не ответила на поиск второй: запомненные остаются', [$who(), $saved()], ['B', true]);

$put(['users' => [$A => $userA, $B => $userB + ['status' => 'DISABLED']]]);
$fresh();
t_eq('вторая отключена: подмены нет, запомненные стёрты', [$who(), $saved()], ['A', false]);
t_eq('вторая отключена: повторная выдача из кэша — подмены нет', $who(), 'A');

$put(['users' => [$A => $userA, $B => $userB]]);
$fresh();
t_eq('вторую включили обратно: подмена вернулась', [$who(), $saved()], ['B', true]);

$put(['users' => [$A => $userA]]);
$fresh();
t_eq('вторую удалили: подмены нет, запомненные стёрты', [$who(), $saved()], ['A', false]);

// Гонка: запрос, начатый до отключения второй, не возвращает стёртое, когда «второй нет» уже записано
$tt_pdo->exec('DELETE FROM addsub_swap');
addsub_cache_put($A, null);
addsub_swap_apply($bodyA, $bodyB, $A);
t_eq('гонка: после «второй нет» запомненное не записывается заново', $saved(), false);
$tt_pdo->exec('DELETE FROM addsub_cache');
addsub_swap_apply($bodyA, $bodyB, $A);
t_eq('без записи «второй нет» данные второй запоминаются', $saved(), true);
$tt_pdo->exec('DELETE FROM addsub_swap');

// Ручная привязка: снятие и смена стирают запомненное, сохранение того же адреса — нет
$put(['users' => [$A => $userA, $B => $userB]]);
$fresh();
$urlB = addsub_build_sub_url($B);
t_ok('ручная привязка сохранена', addsub_map_set($A, $urlB, ''));
t_eq('ручная привязка: резерв с данными второй', [$who(), $saved()], ['B', true]);
addsub_map_set($A, $urlB, 'заметка');
t_eq('ручная привязка: тот же адрес ещё раз — запомненное на месте', $saved(), true);
addsub_map_set($A, $urlB . '?x=1', '');
t_eq('ручная привязка: другой адрес — запомненное стёрто', $saved(), false);
addsub_map_set($A, $urlB, '');
$who();
t_ok('ручная привязка снята', addsub_map_del($A));
t_eq('ручная привязка снята: запомненное стёрто', $saved(), false);

// Вебхук удаления основной — её запомненное уходит вместе с ней
$fresh();
t_eq('перед вебхуком: запомнено', [$who(), $saved()], ['B', true]);
t_settings(['webhook_secret' => 'whsecret']);
$raw = json_encode(['scope' => 'user', 'event' => 'user.deleted', 'timestamp' => gmdate('c'), 'data' => ['shortUuid' => $A, 'username' => 'alice', 'status' => 'ACTIVE', 'id' => 1, 'uuid' => '00000000-0000-4000-8000-000000000000']]);
[$wc] = t_http('POST', $mw . '/webhook.php', ['content-type' => 'application/json', 'x-remnawave-signature' => hash_hmac('sha256', $raw, 'whsecret')], $raw);
t_eq('вебхук user.deleted основной: запомненное стёрто', [$wc, $saved()], [200, false]);

// Поиск по имени отдаёт код ответа панели, в том числе из memo
rw_user_memo_drop();
$e = ''; $c = 0;
remnawave_get_user_by_username('nobody_here', $e, $c);
$c2 = 0;
remnawave_get_user_by_username('nobody_here', $e, $c2);
t_eq('by-username: код 404 и из memo', [$c, $c2, $e], [404, 404, 'HTTP 404']);
remnawave_get_user_by_username('alice', $e, $c);
t_eq('by-username: найденный — код 200', [$c, $e], [200, '']);

t_done();
