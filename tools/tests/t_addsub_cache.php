<?php
declare(strict_types=1);

// Поиск второй подписки: запоминается только ответ панели, а не её сбой; известная вторая при сбое не теряется.
require __DIR__ . '/_boot.php';

$state = $tt_root . '/data/mock_state.json';
$mlog  = $tt_root . '/data/mock.log';
$A = 'MainUserAAAAAAA1'; $B = 'SubUserBBBBBBBB1';
$both  = ['users' => [$A => ['username' => 'alice'], $B => ['username' => 'alice_addsub']]];
$alone = ['users' => [$A => ['username' => 'alice']]];
$put = static function (array $st) use ($state) { file_put_contents($state, json_encode($st)); };
$put($both);
$panel = t_serve($tt_root . '/tools', $tt_root . '/tools/mock_panel.php', ['MOCK_STATE' => $state, 'MOCK_LOG' => $mlog]);
t_settings(['sub_source' => 'panel', 'remnawave_url' => $panel, 'remnawave_api_key' => 'test-token', 'geoip_auto' => '0', 'apisub_accept' => '1',
            'addsub_enabled' => '1', 'addsub_username_suffix' => '_addsub', 'webhook_seen_ts' => time()]);
set_setting('update_state', json_encode(['checked_at' => time()]));
addsub_ensure();
$mw = t_serve($tt_root, $tt_root . '/tools/tests/_router.php');
$n = static function () use ($mw, $A) {
    [$c, , $b] = t_http('GET', $mw . '/api/sub/' . $A, ['user-agent' => 'v2rayNG/1.8']);
    return $c === 200 ? count(explode("\n", (string) base64_decode($b))) : 'http ' . $c;
};
$age = static function (int $sec) use ($tt_pdo) { $tt_pdo->exec('UPDATE addsub_cache SET ts = ' . (time() - $sec)); };
$asked = static function () use ($mlog) { $k = substr_count((string) @file_get_contents($mlog), '/by-username/'); @unlink($mlog); return $k; };

foreach ([502, 401, 429] as $code) {
    $tt_pdo->exec('DELETE FROM addsub_cache');
    $put($both + ['un_fail' => $code]);
    t_eq("ответ {$code}: выдача основной", $n(), 3);
    $put($both);
    t_eq("после {$code}: вторая вернулась со следующим запросом", $n(), 6);
}

$age(86400);
$put($both + ['un_fail' => true]);
t_eq('запись устарела, панель не ответила: вторая прежняя', $n(), 6);
$put($both);

$put($alone);
$age(86400); $asked();
t_eq('второй больше нет', [$n(), $asked()], [3, 1]);
t_eq('«второй нет» помнится', [$n(), $asked()], [3, 0]);
$age(3000);
t_eq('пока вебхуки приходят — до часа', [$n(), $asked()], [3, 0]);
$age(3700);
t_eq('потом проверяется снова', [$n(), $asked()], [3, 1]);

$put($both + ['un_fail' => 403]);
$tt_pdo->exec('DELETE FROM addsub_cache'); $asked();
t_eq('нет права на поиск: панель не спрашивается на каждый запрос', [$n(), $n(), $asked()], [3, 3, 1]);

t_done();
