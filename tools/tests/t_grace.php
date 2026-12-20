<?php
declare(strict_types=1);

// Грейс при сбоях панели, перевыпуске ссылки и обрыве посреди завершения.
require __DIR__ . '/_boot.php';

// Сбои панели здесь нарочные: их записи в журнал — не ошибка теста.
ini_set('error_log', $tt_root . '/data/grace.log');

$f = $tt_root . '/data/mock_grace.json';
$G = '99999999-9999-4999-8999-999999999999'; $P = '11111111-1111-4111-8111-111111111111'; $Q = '22222222-2222-4222-8222-222222222222';
$O = 'OldShort00000001'; $N = 'NewShort00000002';
$user = static fn(array $x = []) => $x + ['id' => 7, 'shortUuid' => $O, 'username' => 'vasya', 'status' => 'EXPIRED', 'expireAt' => grace_iso(time() - 10),
    'trafficLimitBytes' => 5, 'trafficLimitStrategy' => 'MONTH', 'hwidDeviceLimit' => null, 'externalSquadUuid' => null, 'sq' => [$P, $Q]];
$get = static fn() => json_decode((string) file_get_contents($f), true);
$put = static function (array $s) use ($f) { file_put_contents($f . '.t', json_encode($s)); rename($f . '.t', $f); rw_user_memo_drop(); };
$set = static function (array $x, array $s = []) use ($get, $put) { $c = $get(); $c['u'] = $x + $c['u']; $put($s + ['u' => $c['u']]); };
$put(['u' => $user()]);
$panel = t_serve($tt_root . '/tools', $tt_root . '/tools/mock_grace.php', ['MOCK_STATE' => $f]);
$sec = str_repeat('a', 64);
t_settings(['sub_source' => 'panel', 'remnawave_url' => $panel, 'remnawave_api_key' => 'x', 'webhook_secret' => $sec, 'geoip_auto' => '0',
            'grace_squad_enabled' => '1', 'grace_squad_uuid' => $G, 'grace_days' => '3', 'grace_reset_traffic_exit' => '0', 'addsub_enabled' => '1']);
set_setting('update_state', json_encode(['checked_at' => time()]));
ensure_grace_table(); grace_queue_ensure(); addsub_ensure(); addsub_swap_ensure(); wglease_ensure(); fc_ensure(); hostov_ensure(); chan_ensure(); ensure_chat_tables(); squadconf_ensure();
$mw = t_serve($tt_root, $tt_root . '/tools/tests/_router.php');
$hook = static function (string $ev) use ($mw, $sec, $get): string {
    $u = $get()['u'];
    $u['activeInternalSquads'] = array_map(static fn($q) => ['uuid' => $q], $u['sq']);
    $b = json_encode(['scope' => 'user', 'event' => $ev, 'timestamp' => gmdate('c'), 'data' => $u]);
    [$c] = t_http('POST', $mw . '/webhook.php', ['content-type' => 'application/json', 'x-remnawave-signature' => hash_hmac('sha256', $b, $sec)], $b);
    // Сервер однопоточный: следующий запрос дождётся хвоста вебхука, и тот не вмешается в проверку.
    t_http('GET', $mw . '/robots.txt');
    grace_memo(); rw_user_memo_drop();
    return $c === 200 ? (string) db()->query('SELECT action FROM webhook_log ORDER BY id DESC LIMIT 1')->fetchColumn() : 'http ' . $c;
};
$row = static function (string $short) { grace_memo(); $r = grace_find($short); return $r ? (((int) $r['ended_ts']) <=> 0) : null; };
$ov = static fn(string $s) => find_override('shortuuid', $s)['reason'] ?? null;
$cron = static function () use ($tt_pdo) {
    $tt_pdo->exec('UPDATE grace_queue SET retry_ts = 0'); $tt_pdo->exec('UPDATE grace_users SET retry_ts = 0');
    rw_user_memo_drop();
    return grace_retry_pending(5);
};
$reset = static function (array $s = []) use ($tt_pdo, $put, $user) {
    foreach (['grace_users', 'grace_queue', 'overrides', 'webhook_log', 'wg_lease', 'addsub_map'] as $t) $tt_pdo->exec("DELETE FROM $t");
    $put($s + ['u' => $user()]); grace_memo();
};
$sq = static fn() => $get()['u']['sq'];
$orig = [$P, $Q];

// --- как раньше: старт, эхо, оплата
t_eq('истёк: грейс', [$hook('user.expired'), $sq(), $get()['u']['status'], $row($O)], ['grace_started', [$G], 'ACTIVE', 0]);
t_eq('эхо своей записи', [$hook('user.modified'), $row($O)], ['reactivate', 0]);
$set(['expireAt' => grace_iso(time() + 30 * 86400)]);
t_eq('оплата: прежние сквады и лимит', [$hook('user.modified'), $sq(), $get()['u']['trafficLimitBytes'], $row($O)], ['grace_renewed', $orig, 5, 1]);
t_eq('повтор вебхука ничего не меняет', [$hook('user.modified'), $sq(), $row($O)], ['reactivate', $orig, null]);

// --- панель не ответила на старте
foreach (['лежит целиком' => ['down' => 1], 'не приняла запись' => ['fail' => ['PATCH' => 500]]] as $how => $s) {
    $reset($s);
    t_eq("старт, панель {$how}: отметка об истечении", [$hook('user.expired'), $sq(), $ov($O)], ['set_expired', $orig, 'expired']);
    t_eq("старт, панель {$how}: повтор тоже не удался", [$cron(), $sq()], [['n' => 1, 'err' => 1], $orig]);
    $set([], []);
    t_eq("старт, панель {$how}: ожила — грейс начался", [$cron(), $sq(), $row($O), $ov($O)], [['n' => 1, 'err' => 0], [$G], 0, null]);
    t_eq("старт, панель {$how}: очередь пуста", $cron()['n'], 0);
}
$reset(['fail' => ['PATCH applied' => 504, 'GET ref' => 500]]);
$hook('user.expired');
t_eq('запись дошла, ответ потерян: грейс сохранён', [$sq(), $row($O)], [[$G], 0]);

// Панель применила запись и тут же легла: прежние сквады не должны пропасть.
$reset();
$tt_pdo->exec('DELETE FROM grace_users');
grace_save($O, '7', 'vasya', $orig, 5, 'MONTH', grace_iso(time() - 10), null, null, time() + 3 * 86400, json_encode(['sq' => [$G], 'tl' => 0, 'ts' => 'NO_RESET']));
$set(['sq' => [$G], 'status' => 'ACTIVE', 'expireAt' => grace_iso(time() + 3 * 86400), 'trafficLimitBytes' => 0, 'trafficLimitStrategy' => 'NO_RESET']);
grace_queue_put($O, 'vasya');
t_eq('исход старта выяснился позже: грейс идёт', [$cron(), $row($O)], [['n' => 1, 'err' => 0], 0]);

$reset(['down' => 1]); $hook('user.expired');
$set(['expireAt' => grace_iso(time() + 86400), 'status' => 'ACTIVE']);
t_eq('оплатил до повтора: грейс не начинается', [$cron()['n'], $sq(), $row($O), $cron()['n']], [1, $orig, null, 0]);
$reset(['down' => 1]); $hook('user.expired');
$set(['status' => 'DISABLED']);
t_eq('выключен до повтора: грейс не начинается', [$cron()['n'], $sq(), $row($O)], [1, $orig, null]);
$reset(['down' => 1]); $hook('user.expired');
$tt_pdo->exec('UPDATE grace_queue SET since = since - ' . (GRACE_QUEUE_KEEP + 5));
$set([], []);
t_eq('прошло три дня: старт больше не повторяется', [$cron()['n'], $sq()], [0, $orig]);

// --- перевыпуск ссылки
$reset();
$hook('user.expired');
upsert_override('shortuuid', $O, 'blocked', 'manual', null, 'вручную');
nolog_set($O, true);
addsub_map_set($O, 'https://sub.example.com/ThirdShort000003', '');
addsub_map_set('MainShort0000009', 'https://sub.example.com/api/sub/' . $O . '?x=1', '');
$tt_pdo->exec("INSERT INTO squad_configs (id, squad_uuid, type, name, enabled, raw) VALUES (501, '__manual__', 'wireguard', 'W', 1, 'x'), (502, '__manual__', 'wireguard', 'W2', 1, 'x')");
wglease_manual_add(501, $O); wglease_manual_add(502, $O, 'hw-1');
fc_put($O, 86400, time() + 999, time());
$set(['shortUuid' => $N]);
$hook('user.revoked');
unset($GLOBALS['submw_settings_cache']);
t_eq('новая ссылка: грейс, блокировка, лог, отложенный срок', [$row($O), $row($N), $ov($O), $ov($N), isset(nolog_shortuuids()[$O]), (bool) fc_get($N)], [null, 0, null, 'blocked', false, true]);
t_eq('новая ссылка: привязки', [addsub_map_get($O), addsub_map_get($N), addsub_map_get('MainShort0000009')],
    ['', 'https://sub.example.com/ThirdShort000003', 'https://sub.example.com/api/sub/' . $N . '?x=1']);
t_eq('новая ссылка: ручные конфиги', [count(wglease_manual_for_user($O, 'hw-1')), count(wglease_manual_for_user($N, 'hw-1'))], [0, 2]);
wglease_manual_add(501, $N);
t_eq('новая ссылка: ручная привязка заменяется, а не двоится', (int) $tt_pdo->query("SELECT COUNT(*) FROM wg_lease WHERE short_uuid = '$N'")->fetchColumn(), 2);
t_eq('повтор события ничего не портит', [$hook('user.revoked') !== '', $row($N), $ov($N), addsub_map_get($N)], [true, 0, 'blocked', 'https://sub.example.com/ThirdShort000003']);
$set(['expireAt' => grace_iso(time() + 30 * 86400)]);
t_eq('оплата по новой ссылке: прежние сквады', [$hook('user.modified'), $sq()], ['grace_renewed', $orig]);
nolog_set($O, false); nolog_set($N, false); fc_del($N);

$due = static function () use ($tt_pdo) { $tt_pdo->exec('UPDATE grace_users SET grace_until = ' . (time() - 600)); grace_memo(); };
$reset(); $hook('user.expired');
$set(['shortUuid' => $N, 'expireAt' => grace_iso(time() + 30 * 86400)]); $due();
t_eq('вебхук о новой ссылке не дошёл: вернулось по сроку', [$cron(), $sq(), $row($O), $row($N)], [['n' => 1, 'err' => 0], $orig, null, 1]);
$reset(); $hook('user.expired');
$set(['shortUuid' => $N], ['fail' => ['GET ref' => 403]]); $due();
t_eq('нет права смотреть по id: всё равно вернулось', [$cron()['err'], $sq(), $row($O)], [0, $orig, 1]);
$reset(); $hook('user.expired');
$set(['shortUuid' => $N], ['fail' => ['GET ref' => 502]]); $due();
t_eq('сбой при поиске по id: ждём', [$cron()['err'], $sq(), $row($O)], [1, [$G], 0]);
$reset(); $hook('user.expired');
$set(['shortUuid' => $N, 'id' => 8]); $due();
t_eq('пользователя нет: грейс забыт', [$cron()['err'], $row($O)], [0, null]);

// Ссылку меняли дважды, первый раз прослойка об этом не узнала, и под новым адресом уже есть свои строки.
$reset();
$M = 'MiddleShort00003';
$tt_pdo->exec('DELETE FROM hwid_devices');
$dev = $tt_pdo->prepare("INSERT INTO hwid_devices (user_uuid, hwid, short_uuid, seen_ts) VALUES ('7', ?, ?, ?)");
$dev->execute(['hw-1', $O, 100]); $dev->execute(['hw-2', $M, 200]);
upsert_override('shortuuid', $O, 'blocked', 'manual');
upsert_override('shortuuid', $M, 'expired', 'webhook');
upsert_override('shortuuid', $N, 'expired', 'webhook');
addsub_map_set($O, 'https://sub.example.com/ThirdShort000003', '');
addsub_map_set($M, 'https://sub.example.com/FourthShort00004', '');
grace_save($O, '7', 'vasya', $orig, 5, 'MONTH', grace_iso(time()), null, null, time() + 99, null);
grace_save($N, '7', 'vasya', [$G], 0, 'MONTH', grace_iso(time()), null, null, time() + 99, null);
$tt_pdo->exec("UPDATE grace_users SET ended_ts = 5 WHERE short_uuid = '$N'");
user_moved($user(['shortUuid' => $N]));
t_eq('две смены ссылки: блокировка важнее отметки', [$ov($O), $ov($M), $ov($N)], [null, null, 'blocked']);
t_eq('две смены ссылки: привязка — последняя', [addsub_map_get($O), addsub_map_get($M), addsub_map_get($N)], ['', '', 'https://sub.example.com/FourthShort00004']);
t_eq('две смены ссылки: идущий грейс важнее законченного', [$row($O), $row($N), json_decode((string) grace_find($N)['orig_squads'], true)], [null, 0, $orig]);
t_eq('две смены ссылки: устройства', $tt_pdo->query('SELECT DISTINCT short_uuid FROM hwid_devices')->fetchAll(PDO::FETCH_COLUMN), [$N]);
$tt_pdo->exec('DELETE FROM hwid_devices');

// Тёзка удалённого пользователя его блокировку не получает.
$reset();
upsert_override('shortuuid', $O, 'blocked', 'manual');
log_webhook('user.deleted', $O, 'vasya', 'ACTIVE', true, 'clear', []);
$set(['shortUuid' => $N, 'id' => 8]);
$hook('user.revoked');
t_eq('тёзка удалённого: чужая блокировка не переехала', $ov($N), 'expired');

// --- процесс убит посреди завершения
$reset(); $hook('user.expired');
$set(['expireAt' => grace_iso(time() + 30 * 86400)]);
t_eq('завершение захвачено один раз', [grace_claim_end($O), grace_claim_end($O), $row($O)], [true, false, -1]);
t_eq('завершение идёт: другой процесс не вмешивается', [$cron()['n'], $sq()], [0, [$G]]);
$tt_pdo->exec('UPDATE grace_users SET ended_ts = ended_ts + ' . (GRACE_END_WAIT + 5));
t_eq('завершение брошено: доводится до конца', [$cron(), $sq(), $row($O)], [['n' => 1, 'err' => 0], $orig, 1]);

t_done();
