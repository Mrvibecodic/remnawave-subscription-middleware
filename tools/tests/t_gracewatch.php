<?php
declare(strict_types=1);

// Грейс ведёт бот: прослойка видит его по скваду и ничего не пишет в панель.
require __DIR__ . '/_boot.php';
ini_set('error_log', $tt_root . '/data/gracewatch.log');

$f = $tt_root . '/data/mock_grace.json';
$G = '99999999-9999-4999-8999-999999999999'; $P = '11111111-1111-4111-8111-111111111111'; $Q = '22222222-2222-4222-8222-222222222222';
$O = 'OldShort00000001'; $N = 'NewShort00000002';
$ms = 0;
$put = static function (array $u) use ($f) { file_put_contents($f . '.t', json_encode(['u' => $u])); rename($f . '.t', $f); rw_user_memo_drop(); };
$get = static fn() => json_decode((string) file_get_contents($f), true)['u'];
$user = static function (array $x = []) use (&$ms, $O, $P, $Q) {
    $ms++;
    return $x + ['id' => 7, 'shortUuid' => $O, 'username' => 'vasya', 'status' => 'EXPIRED', 'expireAt' => grace_iso(time() - 10), 'trafficLimitBytes' => 5,
        'trafficLimitStrategy' => 'MONTH', 'hwidDeviceLimit' => 3, 'externalSquadUuid' => null, 'updatedAt' => gmdate('Y-m-d\TH:i:s', time() - 3600) . sprintf('.%03dZ', $ms), 'sq' => [$P, $Q]];
};
$until = time() + 3 * 86400;
$inG = static fn(array $x = []) => $user($x + ['status' => 'ACTIVE', 'sq' => [$G], 'expireAt' => grace_iso($until), 'trafficLimitBytes' => 1073741824, 'trafficLimitStrategy' => 'NO_RESET', 'hwidDeviceLimit' => 1]);
$put($user());
$panel = t_serve($tt_root . '/tools', $tt_root . '/tools/mock_grace.php', ['MOCK_STATE' => $f]);
$sec = str_repeat('a', 64);
t_settings(['sub_source' => 'panel', 'remnawave_url' => $panel, 'remnawave_api_key' => 'x', 'webhook_secret' => $sec, 'geoip_auto' => '0',
            'grace_squad_enabled' => '0', 'grace_watch' => '1', 'grace_squad_uuid' => $G]);
set_setting('update_state', json_encode(['checked_at' => time()]));
ensure_grace_table(); grace_queue_ensure(); addsub_ensure(); wglease_ensure(); fc_ensure(); hostov_ensure(); squadconf_ensure(); grace_watch_ensure();
$mw = t_serve($tt_root, $tt_root . '/tools/tests/_router.php');
$hook = static function (string $ev, array $u) use ($mw, $sec, $put): string {
    $put($u);
    $u['activeInternalSquads'] = array_map(static fn($q) => ['uuid' => $q, 'name' => $q], $u['sq']);
    unset($u['sq']);
    $b = json_encode(['scope' => 'user', 'event' => $ev, 'timestamp' => gmdate('c'), 'data' => $u]);
    [$c] = t_http('POST', $mw . '/webhook.php', ['content-type' => 'application/json', 'x-remnawave-signature' => hash_hmac('sha256', $b, $sec)], $b);
    t_http('GET', $mw . '/robots.txt');
    return $c === 200 ? (string) db()->query('SELECT action FROM webhook_log ORDER BY id DESC LIMIT 1')->fetchColumn() : 'http ' . $c;
};
// null — строки нет, 1 — в грейсе, 0 — нет.
$live = static function (string $s) { $r = grace_watch_find($s); return $r ? (int) grace_watch_live($r) : null; };
$reset = static function () use ($tt_pdo) { foreach (['grace_watch', 'grace_users', 'grace_queue', 'overrides', 'webhook_log'] as $t) $tt_pdo->exec("DELETE FROM $t"); };
$writes = static fn() => (int) $tt_pdo->query('SELECT COUNT(*) FROM panel_write_log')->fetchColumn();
ensure_panel_write_log();

// --- вход и выход по вебхукам
t_eq('истёк: своего грейса нет', [$hook('user.expired', $user()), $live($O)], ['set_expired', null]);
$late = $user();
t_eq('бот перевёл в грейс-сквад', [$hook('user.modified', $inG()), $live($O), find_override('shortuuid', $O)], ['reactivate', 1, null]);
$i = ua_grace_info($O);
t_eq('прежний тариф — из лога вебхуков', [$i['w'], $i['k'], $i['until'], $i['sq'], $i['tl'], $i['ts'], $i['hw'], $i['ex']], [1, 1, $until, [$P, $Q], 5, 'MONTH', 3, '']);
t_ok('когда истекла и когда начался', $i['oexp'] > 0 && $i['oexp'] <= time() && abs($i['since'] - time()) < 30);
t_eq('общий список карточек', array_keys(ua_grace_map()), [$O]);
t_eq('повтор вебхука', [$hook('user.modified', $inG()), $live($O), ua_grace_info($O)['sq']], ['reactivate', 1, [$P, $Q]]);
$hook('user.expired', $late);
t_eq('опоздавший вебхук «истёк» грейс не снимает', $live($O), 1);
$hook('user.limited', $inG(['status' => 'LIMITED']));
t_eq('кончился трафик грейса: всё ещё в грейсе', $live($O), 1);
$hook('user.disabled', $inG(['status' => 'DISABLED']));
t_eq('выключен: не в грейсе', $live($O), 0);
$hook('user.enabled', $inG());
t_eq('включён снова: тот же грейс, тариф не забыт', [$live($O), ua_grace_info($O)['sq']], [1, [$P, $Q]]);
$hook('user.expired', $inG(['status' => 'EXPIRED', 'expireAt' => grace_iso(time() - 1)]));
t_eq('грейс истёк', [$live($O), ua_grace_info($O)], [0, null]);
$hook('user.modified', $user());
t_eq('бот вернул тариф: строка осталась в истории', $live($O), 0);

// --- оплата
$reset(); $hook('user.expired', $user()); $hook('user.modified', $inG());
$paid = grace_iso(time() + 30 * 86400);
$hook('user.modified', $user(['status' => 'ACTIVE', 'expireAt' => $paid]));
t_eq('оплатил: вышел', $live($O), 0);
$reset(); $hook('user.expired', $user()); $hook('user.modified', $inG());
$hook('user.modified', $inG(['expireAt' => $paid]));
t_eq('срок продлили вручную: пока бот не снял сквад — в грейсе, тариф помним', [$live($O), ua_grace_info($O)['until'], ua_grace_info($O)['sq']], [1, strtotime($paid), [$P, $Q]]);
$late = $inG(['expireAt' => $paid]);
$hook('user.modified', $user(['status' => 'ACTIVE', 'expireAt' => $paid]));
t_eq('бот снял сквад: вышел', $live($O), 0);
$hook('user.modified', $late);
t_eq('опоздавший вебхук со сквадом в грейс не возвращает', $live($O), 0);
$hook('user.expired', $user(['sq' => [$Q]]));
$hook('user.modified', $inG(['expireAt' => grace_iso($until + 9000)]));
t_eq('следующий грейс сразу после прежнего — новый, тариф уже новый', [$live($O), ua_grace_info($O)['until'], ua_grace_info($O)['sq']], [1, $until + 9000, [$Q]]);

// --- вебхуков не было
$reset();
$row = static function (array $u) { $u['activeInternalSquads'] = $u['sq']; unset($u['sq']); return $u; };
$other = $row($user(['id' => 8, 'shortUuid' => 'Other00000000003', 'username' => 'petya', 'status' => 'ACTIVE', 'expireAt' => $paid]));
$old = $row($user(['status' => 'ACTIVE', 'expireAt' => $paid]));
grace_watch_sync([$row($inG()), $other]);
$i = ua_grace_info($O);
t_eq('сверка нашла грейс, прежний тариф неизвестен', [$live($O), $live('Other00000000003'), $i['k'], $i['sq'], $i['since']], [1, null, 0, [], 0]);
grace_watch_sync([$old, $other]);
t_eq('список старше последнего известного не действует', $live($O), 1);
grace_watch_sync([$row($user(['status' => 'ACTIVE', 'expireAt' => $paid])), $other]);
t_eq('сверка сняла грейс', $live($O), 0);
$reset(); grace_watch_sync([$row($inG())]); grace_watch_sync([$other]);
t_eq('пользователя в панели больше нет', $live($O), 0);
$reset(); $hook('user.expired', $user());
grace_watch_sync([$row($inG())]);
t_eq('потерян вебхук о переводе: тариф всё равно из лога', [$live($O), ua_grace_info($O)['sq']], [1, [$P, $Q]]);
$tt_pdo->exec('UPDATE grace_watch SET grace_until = ' . (time() - 40 * 86400));
grace_watch_sync([$other]);
t_eq('старые строки убираются', $live($O), null);

// --- перевыпуск ссылки и удаление
$reset(); $hook('user.expired', $user()); $hook('user.modified', $inG());
$hook('user.revoked', $inG(['shortUuid' => $N]));
t_eq('новая ссылка: грейс переехал с тарифом', [$live($O), $live($N), ua_grace_info($N)['sq']], [null, 1, [$P, $Q]]);
$hook('user.deleted', $inG(['shortUuid' => $N]));
t_eq('удалён: забыт', $live($N), null);

t_eq('в панель не ушло ни одной записи', $writes(), 0);

// --- настройка
$reset(); $hook('user.expired', $user()); $hook('user.modified', $inG());
t_ok('задача планировщика есть', isset(cron_tasks()['gwatch']));
$own = static function (string $sh) { return trim((string) shell_exec(escapeshellarg(PHP_BINARY) . ' -r ' . escapeshellarg('require $argv[1]; var_export(grace_is_active($argv[2]));') . ' ' . escapeshellarg(dirname(__DIR__, 2) . '/lib.php') . ' ' . escapeshellarg($sh))); };
t_eq('grace_is_active: в грейсе и нет', [$own($O), $own('Other00000000003')], ['true', 'false']);
set_setting('grace_watch', '0');
t_eq('режим выключен: никого и задачи нет', [$own($O), ua_grace_info($O), ua_grace_map(), isset(cron_tasks()['gwatch'])], ['false', null, [], false]);
set_setting('grace_watch', '1'); set_setting('grace_squad_enabled', '1');
t_eq('включён свой грейс: отслеживание не работает', [grace_watch_active(), ua_grace_info($O)], [false, null]);
set_setting('grace_squad_enabled', '0');
// Свой грейс выключили, но кто-то в нём ещё остался: тариф возвращает прослойка.
grace_save($O, '7', 'vasya', [$P], 9, 'DAY', grace_iso(time() - 10), null, null, $until, null);
t_ok('незаконченный свой грейс важнее', !isset(ua_grace_info($O)['w']) && ua_grace_info($O)['tl'] === 9 && !isset(ua_grace_map()[$O]['w']));

// --- подписка и админка
$A = 'AbCdEfGhIjKlMnOp'; $B = 'QrStUvWxYz012345';
$state = $tt_root . '/data/mock_state.json';
$mock = static function (array $sq) use ($state, $A, $B) { file_put_contents($state, json_encode(['users' => [$A => ['username' => 'alice', 'sq' => $sq], $B => ['username' => 'alice_addsub', 'sq' => []]]])); rw_user_memo_drop(); };
$mock([$G]);
$panel2 = t_serve($tt_root . '/tools', $tt_root . '/tools/mock_panel.php', ['MOCK_STATE' => $state]);
$reset();
foreach (['remnawave_url' => $panel2, 'addsub_enabled' => '1', 'addsub_username_suffix' => '_addsub', 'grace_announce' => 'Продлите', 'request_log_enabled' => '1'] as $k => $v) set_setting($k, $v);
$jar = t_admin_login($mw);
[$c, , $page] = t_http('GET', $mw . '/admin/index.php?tab=grace_users', [], null, $jar);
t_ok('вкладка «Грейс-юзеры» без планировщика сверяется сама', $c === 200 && strpos($page, '<b>alice</b>') !== false && strpos($page, 'Грейс ведёт бот') !== false && $live($A) === 1);
[$c, , $page] = t_http('GET', $mw . '/admin/index.php?tab=users', [], null, $jar);
t_ok('«Пользователи»: грейс бота в данных страницы', $c === 200 && strpos($page, '"gw":true') !== false && preg_match('~"gr":\{"' . $A . '":\{"w":1,"k":0~', $page) === 1);
$sub = static function () use ($mw, $A, $tt_pdo) {
    $tt_pdo->exec('DELETE FROM squad_cache');
    [$c, $h, $b] = t_http('GET', $mw . '/' . $A, ['User-Agent' => 'v2rayN/7.0']);
    return [$c, count(explode("\n", trim((string) base64_decode($b, true)))), isset($h['announce']), (string) $tt_pdo->query('SELECT decision FROM request_log ORDER BY id DESC LIMIT 1')->fetchColumn()];
};
squadconf_cache_ensure();
t_eq('подписка в грейсе бота: без второй, анонс панели не тронут', $sub(), [200, 3, false, 'grace']);
$tt_pdo->exec('DELETE FROM grace_watch'); panel_snapshots_drop();
t_eq('задача планировщика находит грейс', [cron_task_gwatch([]), $live($A)], ['', 1]);
file_put_contents($state, json_encode(['users' => [], 'users_fail' => true])); panel_snapshots_drop();
t_ok('панель не ответила: ошибка задачи, грейс не тронут', cron_task_gwatch([]) !== '' && $live($A) === 1);
panel_snapshots_drop();
$mock([$P]);
t_http('GET', $mw . '/admin/index.php?tab=users', [], null, $jar);
t_eq('список пользователей снял грейс', $live($A), 0);
t_eq('подписка после грейса: вторая вернулась', $sub(), [200, 6, false, 'normal']);

[, , $page] = t_http('GET', $mw . '/admin/index.php?tab=subst', [], null, $jar);
preg_match('~name="csrf" value="([0-9a-f]+)"~', $page, $m);
$save = static function (array $x) use ($mw, $jar, $m, $G) {
    t_http('POST', $mw . '/admin/index.php', ['content-type' => 'application/x-www-form-urlencoded'], http_build_query($x + ['csrf' => $m[1], 'action' => 'save_grace', 'grace_squad_uuid' => $G, 'grace_days' => '4', 'xhr' => '1']), $jar);
    unset($GLOBALS['submw_settings_cache']);
    return [setting('grace_squad_enabled'), setting('grace_watch'), setting('grace_days')];
};
t_eq('настройки: только отслеживание', $save(['grace_watch' => 'on']), ['0', '1', '4']);
t_eq('настройки: свой грейс важнее', $save(['grace_watch' => 'on', 'grace_squad_enabled' => 'on']), ['1', '0', '4']);
t_eq('настройки: всё выключено', $save([]), ['0', '0', '4']);
t_done();
