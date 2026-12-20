<?php
declare(strict_types=1);

require __DIR__ . '/_boot.php';

$elog = $tt_root . '/data/test_err.log';
ini_set('error_log', $elog);
$p = db();
$jpg = base64_decode('/9j/4AAQSkZJRgABAQAAAQABAAD/2wBDABQODxIPDRQSEBIXFRQYHjIhHhwcHj0sLiQySUBMS0dARkVQWnNiUFVtVkVGZIhlbXd7gYKBTmCNl4x9lnN+gXz/2wBDARUXFx4aHjshITt8U0ZTfHx8fHx8fHx8fHx8fHx8fHx8fHx8fHx8fHx8fHx8fHx8fHx8fHx8fHx8fHx8fHx8fHz/wAARCAAgADADASIAAhEBAxEB/8QAFgABAQEAAAAAAAAAAAAAAAAABgAF/8QAFBABAAAAAAAAAAAAAAAAAAAAAP/EABYBAQEBAAAAAAAAAAAAAAAAAAADBP/EABgRAAIDAAAAAAAAAAAAAAAAAAARMzRh/9oADAMBAAIRAxEAPwDPPUBNljERjI9QEWMQjI9QEWMQjI9QEWMQjI9QEWMQjI9QEWMQjP/Z');
$seg = static fn(int $m, string $d): string => "\xFF" . chr($m) . pack('n', strlen($d) + 2) . $d;
$ins = static fn(string $s): string => substr($jpg, 0, 2) . $s . substr($jpg, 2);
$dir = chat_photo_dir();
$files = static fn(): array => array_values(array_filter(scandir($dir) ?: [], static fn($f) => substr($f, -4) === '.jpg'));
$pic = static fn(int $id): array => chat_photo_of(chat_photo_row($id) ?? []) ?? ['f' => '', 'tg' => ''];

// Обновление: в базе прежней версии колонки photo нет
$p->exec('ALTER TABLE chat_messages DROP COLUMN photo');
t_ok('обновление: колонка добавлена', chat_photo_ready() && db_has_cols($p, 'chat_messages', ['photo']));

// Очистка снимка
t_eq('очистка: обычный снимок принят без изменений', jpeg_clean($jpg), ['bytes' => $jpg, 'w' => 48, 'h' => 32]);
$dirty = $ins($seg(0xE1, "Exif\0\0GPS-SECRET") . $seg(0xFE, '<?php system(1);?>') . $seg(0xEF, '<script>')) . 'PK' . "\x03\x04" . '<script>alert(1)</script>';
t_ok('очистка: метаданные, комментарии и хвост отброшены', (jpeg_clean($dirty)['bytes'] ?? '') === $jpg);
$sof = strpos($jpg, "\xFF\xC0");
$dim = static fn(int $w, int $h): string => substr($jpg, 0, $sof + 5) . pack('nn', $h, $w) . substr($jpg, $sof + 9);
$sos = strpos($jpg, "\xFF\xDA");
$scan = substr($jpg, $sos, -2);
foreach ([
    'не картинка'             => str_repeat('<html><script>', 40),
    'PNG под видом JPEG'      => "\x89PNG\r\n\x1a\n" . str_repeat('x', 300),
    'одна подпись JPEG'       => "\xFF\xD8\xFF\xE0" . str_repeat('<script>', 40),
    'обрезанный'              => substr($jpg, 0, -20),
    'огромные размеры'        => $dim(65500, 65500),
    'сторона больше предела'  => $dim(4097, 100),
    'площадь больше предела'  => $dim(4000, 4000),
    'нулевая высота'          => $dim(48, 0),
    'второй размер'           => substr($jpg, 0, $sof) . substr($jpg, $sof, 19) . substr($jpg, $sof),
    'текст в таблицах'        => $ins($seg(0xDB, str_repeat('<script>', 8))),
    'слишком много проходов'  => substr($jpg, 0, $sos) . str_repeat($scan, 21) . "\xFF\xD9",
    'неизвестная часть'       => $ins($seg(0xCC, 'abcd')),
    'больше 1,5 МБ'           => $jpg . str_repeat('x', JPEG_MAX_BYTES),
    'пусто'                   => '',
] as $name => $b) t_ok('очистка: ' . $name . ' — отказ', jpeg_clean($b) === null);
$t0 = microtime(true);
foreach ([["\xFF", 1], ["\xFF\x00", 2], ["\xFF\xD0", 2]] as [$x, $l]) jpeg_clean(substr($jpg, 0, -2) . str_repeat($x, intdiv(JPEG_MAX_BYTES - strlen($jpg), $l)) . "\xFF\xD9");
t_ok('очистка: самый неудобный файл не занимает процессор', microtime(true) - $t0 < 2);
foreach ([null, ['x'], "\xFF", "\xFF\xD8", "\xFF\xD8\xFF", "\xFF\xD8" . str_repeat("\xFF", 500)] as $i => $b) t_ok('очистка: край ' . $i . ' — отказ без ошибок', jpeg_clean($b) === null);

// Приём и выдача: страница подписки, чужой сайт с виджетом, заглушка
$mw = t_serve($tt_root, $tt_root . '/tools/tests/_router.php', [], ['opcache.enable' => '0']);
$own  = 'https://sub.example.org';
$shop = 'https://shop.example.com';
$ipn = 0;
$put = static function (string $q, string $body, array $h = []) use ($mw, &$ipn): array {
    [$c, $hd, $b] = t_http('POST', $mw . '/chat.php?api=photo' . $q, $h + ['content-type' => 'image/jpeg', 'x-real-ip' => '10.1.' . intdiv(++$ipn, 250) . '.' . ($ipn % 250)], $body);
    return [$c, json_decode($b, true), $hd];
};
$get = static fn(string $q, int $id, array $h = []): array => t_http('POST', $mw . '/chat.php?api=photo_get&id=' . $id . $q, $h + ['content-type' => 'text/plain'], '');
t_settings(['chat_enabled' => '1', 'chat_subpage' => '1', 'chat_embed_enabled' => '1', 'chat_embed_sites' => $shop, 'chat_max_sessions_ip' => '1000']);
[$c, $j] = $put('', $jpg);
t_ok('по умолчанию выключено', !chat_photo_on() && $c === 403 && ($j['error'] ?? '') === 'photo off');
t_ok('выключено: ни диалога, ни файла', (int) $p->query('SELECT COUNT(*) FROM chat_sessions')->fetchColumn() === 0 && !is_dir($dir));
[, , $b] = t_http('GET', $mw . '/chat.php?embed=1&site=' . rawurlencode($shop));
t_ok('выключено: окно об этом знает', strpos($b, '"pics":false') !== false);
t_settings(['chat_photo' => '1']);
[, $h, $b] = t_http('GET', $mw . '/chat.php?embed=1&site=' . rawurlencode($shop));
t_ok('включено: окно об этом знает, картинки blob разрешены', strpos($b, '"pics":true') !== false && strpos($h['content-security-policy'] ?? '', 'img-src https: data: blob:;') !== false);
t_ok('окно: без встроенных style и обработчиков', !preg_match('~\sstyle="|\son[a-z]+="~', $b));

[, , $b] = t_http('GET', $mw . '/');
t_ok('заглушка: в исходном коде страницы нет пояснений', strpos($b, 'var chatPhoto') !== false && !preg_match('~^\s*//|^\s*/\*|админк|заглушк|прослойк|submw~mu', $b), implode(' | ', preg_grep('~^\s*//|^\s*/\*|админк|заглушк|прослойк|submw~mu', explode("\n", $b))));

$eo = '&e=' . rawurlencode($own);
$es = '&e=' . rawurlencode($shop);
$places = [
    'страница подписки' => [$eo . '&u=' . chat_subpage_token('AbCdEfGhIjKlMnOp', 'alice_01'), ['origin' => $own, 'sec-fetch-site' => 'same-origin']],
    'чужой сайт'        => [$es, ['sec-fetch-site' => 'same-origin']],
    'заглушка'          => ['', ['sec-fetch-site' => 'same-origin']],
];
$ids = [];
foreach ($places as $name => [$q, $hh]) {
    [$c, $j, $hd] = $put($q, $dirty, $hh);
    $tok = $j['token'] ?? '';
    if ($tok === '' && preg_match('~submw_chat=([a-f0-9]{32})~', $hd['set-cookie'] ?? '', $m)) $tok = $m[1];
    $key = $q === '' ? ['cookie' => 'submw_chat=' . $tok] : ['x-chat-token' => $tok];
    t_ok($name . ': фото создаёт диалог', $c === 200 && $j['ok'] === true && $tok !== '', json_encode($j));
    [$c, $hd, $b] = $get($q, (int) $j['id'], $hh + $key);
    t_ok($name . ': своё фото отдаётся очищенным', $c === 200 && $b === $jpg);
    t_ok($name . ': заголовки выдачи', ($hd['content-type'] ?? '') === 'image/jpeg' && ($hd['x-content-type-options'] ?? '') === 'nosniff' && ($hd['cache-control'] ?? '') === 'no-store'
        && strpos($hd['content-security-policy'] ?? '', "default-src 'none'; sandbox") === 0 && !isset($hd['access-control-allow-origin']));
    $ids[$name] = [(int) $j['id'], $q, $hh + $key];
    [, , $b] = t_http('POST', $mw . '/chat.php?api=open' . $q, $hh + $key + ['content-type' => 'text/plain'], '');
    $last = json_decode($b, true)['messages'] ?? [];
    $last = end($last);
    t_ok($name . ': в переписке размеры, имени файла нет', ($last['photo'] ?? null) === ['w' => 48, 'h' => 32] && $last['body'] === CHAT_PHOTO_TEXT && strpos($b, '.jpg') === false);
}
t_ok('страница подписки: диалог подписан', $p->query("SELECT COUNT(*) FROM chat_sessions WHERE sub_user = 'alice_01'")->fetchColumn() == 1);
[$c] = t_http('GET', $mw . '/chat.php?api=photo_get&id=' . $ids['заглушка'][0], $ids['заглушка'][2]);
t_eq('выдача: GET не принимается', $c, 405);
foreach ($ids as $a => [$id]) foreach ($ids as $b1 => [, $q, $hh]) {
    if ($a === $b1) continue;
    [$c1, , $r1] = $get($q, $id, $hh);
    [$c2, , $r2] = $get($q, 999999, $hh);
    t_ok("чужое фото ($a → $b1): отказ как для несуществующего", $c1 === 404 && $c2 === 404 && $r1 === $r2);
}
[$c] = $get('', $ids['заглушка'][0]);
t_eq('без ключа диалога — отказ', $c, 404);

// Отказы при приёме
$n0 = [count($files()), (int) $p->query('SELECT COUNT(*) FROM chat_sessions')->fetchColumn()];
foreach ([
    'форма вместо снимка'     => [['content-type' => 'multipart/form-data; boundary=x'], $jpg, 415],
    'простой текст'           => [['content-type' => 'text/plain'], $jpg, 415],
    'PNG'                     => [['content-type' => 'image/png'], $jpg, 415],
    'запрос с чужого сайта'   => [['sec-fetch-site' => 'cross-site'], $jpg, 403],
    'соседний поддомен'       => [['sec-fetch-site' => 'same-site'], $jpg, 403],
    'не снимок'               => [[], str_repeat('<script>', 50), 400],
    'слишком большой'         => [[], str_repeat('x', JPEG_MAX_BYTES + 1), 413],
] as $name => [$hh, $body, $want]) {
    [$c, $j] = $put('', $body, $hh);
    t_ok('приём: ' . $name . ' — ' . $want, $c === $want && ($j['ok'] ?? null) === false, $c . ' ' . json_encode($j));
}
[$c, $h] = t_http('OPTIONS', $mw . '/chat.php?api=photo', ['origin' => 'https://evil.example.net', 'access-control-request-method' => 'POST', 'access-control-request-headers' => 'content-type']);
t_ok('приём: чужому сайту разрешение не выдаётся', !array_filter(array_keys($h), static fn($k) => strpos($k, 'access-control-') === 0));
t_eq('приём: отказы не оставили ни файлов, ни диалогов', [count($files()), (int) $p->query('SELECT COUNT(*) FROM chat_sessions')->fetchColumn()], $n0);

// Пределы: не зависят от адреса
$s = chat_session_create('10.9.0.1', 'ua');
$sx = chat_session_create('10.9.0.2', 'ua');
$ready = jpeg_clean($jpg);
$fill = static function (array $s, int $n, string $when) use ($p): void {
    $st = $p->prepare("INSERT INTO chat_messages (session_id, sender, body, photo, created_at) VALUES (?, 'visitor', 'набивка', '{}', ?)");
    for ($i = 0; $i < $n; $i++) $st->execute([(int) $s['id'], $when]);
};
$clear = static fn() => $p->exec("DELETE FROM chat_messages WHERE body = 'набивка'");
$old = '2020-01-02 00:00:00';
$fill($s, CHAT_PHOTO_PER_DIALOG - 1, $old);
t_eq('предел диалога: последнее фото ещё можно', chat_photo_refusal($s), '');
$fill($s, 1, $old);
t_eq('предел диалога: следующее — нет, другому диалогу и новому — можно', [chat_photo_refusal($s), chat_photo_refusal($sx), chat_photo_refusal(null)], ['limit', '', '']);
t_eq('предел диалога: оператора он не касается', chat_photo_from_agent((int) $s['id'], 'admin', $jpg)[1], '');
$clear();
$now = (string) $p->query('SELECT CURRENT_TIMESTAMP')->fetchColumn();
$had = (int) $p->query("SELECT COUNT(*) FROM chat_messages WHERE sender = 'visitor' AND photo IS NOT NULL")->fetchColumn();
$fill($sx, CHAT_PHOTO_PER_HOUR - $had - 1, $now);
t_eq('предел часа: последнее фото ещё можно', chat_photo_refusal(null), '');
$fill($sx, 1, $now);
t_eq('предел часа: на всю прослойку', [chat_photo_refusal(null), chat_photo_refusal($s)], ['photo busy', 'photo busy']);
$n1 = [count($files()), (int) $p->query('SELECT COUNT(*) FROM chat_sessions')->fetchColumn()];
[$c, $j] = $put('', $jpg, ['cf-connecting-ip' => '203.0.113.7']);
t_ok('предел часа: подмена адреса его не обходит, диалог не создаётся', $c === 429 && ($j['error'] ?? '') === 'photo busy' && $n1 === [count($files()), (int) $p->query('SELECT COUNT(*) FROM chat_sessions')->fetchColumn()]);
[$c] = t_http('POST', $mw . '/chat.php?api=send', ['content-type' => 'application/x-www-form-urlencoded', 'x-real-ip' => '10.8.0.1'], 'body=text');
t_ok('предел часа: текст при этом отправляется', $c === 200);
$clear();
$big = $dir . '/' . str_repeat('b', 32) . '.jpg';
$fh = fopen($big, 'w');
ftruncate($fh, CHAT_PHOTO_TOTAL - 1000);
fclose($fh);
t_eq('предел места: и для оператора', [chat_photo_refusal(null), chat_photo_from_agent((int) $s['id'], 'admin', $jpg)[1]], ['photo busy', 'photo busy']);
unlink($big);
t_ok('пределы: причина названа в журнале', strpos((string) file_get_contents($elog), 'занято всё место') !== false);

// С подключённым приложением сообщение поднимает событие: запись фото от этого не рвётся (отдельный процесс сам проверяет таблицы приложения)
app_ensure();
t_settings(['app_enabled' => '1']);
$p->exec("INSERT INTO app_dev (did, dpub, name, created, last_seen) VALUES ('tdev', 'x', 't', 1, 1)");
$n1 = count($files());
[$c, $j] = $put('', $jpg);
t_ok('приложение подключено: фото записано целиком', $c === 200 && $j['ok'] === true && count($files()) === $n1 + 1 && chat_photo_path($pic((int) $j['id'])['f']) !== '', json_encode($j));
if (app_ext_ok()) t_ok('приложение подключено: событие записано', (int) $p->query("SELECT COUNT(*) FROM app_ev WHERE k = 'chat'")->fetchColumn() > 0);
t_settings(['app_enabled' => '0']);
$p->exec("DELETE FROM app_dev WHERE did = 'tdev'");

// Сбой записи не оставляет половины: ни сообщения без фото, ни файла без сообщения
$n1 = [count($files()), (int) $p->query('SELECT COUNT(*) FROM chat_messages')->fetchColumn()];
$p->exec('ALTER TABLE chat_messages RENAME TO chat_messages_x');
t_eq('сбой базы: фото не записано', chat_photo_save((int) $s['id'], 'visitor', 'site', $ready), 0);
$p->exec('ALTER TABLE chat_messages_x RENAME TO chat_messages');
t_eq('сбой базы: ни сообщения, ни файла не осталось', [count($files()), (int) $p->query('SELECT COUNT(*) FROM chat_messages')->fetchColumn()], $n1);

// Имя файла из базы не уводит за пределы папки
$name = $pic($ids['заглушка'][0])['f'];
foreach (['../submw.sqlite', '../../config.php', $name . "\n", strtoupper($name), '.lock', '', $name . '/../' . $name] as $f) t_eq('имя файла ' . json_encode($f), chat_photo_path($f), '');
t_ok('имя файла: своё находится', chat_photo_path($name) !== '');
t_eq('папка фото закрыта для других пользователей сервера', fileperms($dir) & 07, 0);

// Ссылка вебхука
[$id] = $ids['заглушка'];
$link = chat_photo_link($id);
[$c, $h, $b] = t_http('GET', $mw . $link);
t_ok('ссылка вебхука: открывает фото', $c === 200 && $b === $jpg && ($h['x-robots-tag'] ?? '') === 'noindex');
[, $q] = explode('pic=', $link);
[$a1, $a2, $a3] = explode('.', $q);
$sign = static fn(string $x): string => $x . '.' . chat_photo_link_sign($x);
foreach (['другое фото' => ($id - 1) . ".$a2.$a3", 'продлённая' => "$a1." . ($a2 + 1) . ".$a3", 'просроченная' => $sign($id . '.' . (time() - 1)), 'без подписи' => "$a1.$a2.", 'мусор' => 'x'] as $name1 => $v) {
    [$c] = t_http('GET', $mw . '/chat.php?pic=' . rawurlencode($v));
    t_eq('ссылка вебхука: ' . $name1, $c, 404);
}
[$c] = t_http('GET', $mw . '/chat.php?pic[]=x');
t_eq('ссылка вебхука: массив', $c, 404);

// Telegram и вебхук
$log = $tt_root . '/data/mock_tg.log';
$cfg = $tt_root . '/data/mock_tg.json';
$mdir = $tt_root . '/data/mock_tg_dir';
@mkdir($mdir);
file_put_contents($cfg, '{}');
file_put_contents($log, '');
@unlink($tt_root . '/data/mock_hook.log');
file_put_contents($mdir . '/src.jpg', $dirty);
file_put_contents($tt_root . '/data/mock_hook.php', '<?php file_put_contents(__DIR__ . "/mock_hook.log", file_get_contents("php://input") . "\n", FILE_APPEND); echo "ok";');
$tg = t_serve($tt_root . '/tools', $tt_root . '/tools/tests/_mock_tg.php', ['MOCK_TG' => $cfg, 'MOCK_TG_LOG' => $log, 'MOCK_TG_DIR' => $mdir]);
$wh = t_serve($tt_root . '/data', $tt_root . '/data/mock_hook.php');
$calls = static function () use ($log): array { $r = array_map(static fn($l) => json_decode($l, true), file($log) ?: []); file_put_contents($log, ''); return $r; };
$by = static fn(array $c, string $m): array => array_values(array_filter($c, static fn($x) => $x['m'] === $m));
t_settings(['chat_tg_enabled' => '1', 'chat_tg_bot_token' => '123456789:' . str_repeat('A', 35), 'chat_tg_chat_id' => '-100123', 'chat_tg_api_base' => $tg, 'chat_tg_down_ts' => '0',
            'chat_webhook_enabled' => '1', 'chat_webhook_url' => $wh . '/hook', 'chat_webhook_secret' => 'whsec']);
[$c, $j] = $put($es, $jpg, ['sec-fetch-site' => 'same-origin']);
$tok = $j['token'];
$sid = (int) $p->query("SELECT id FROM chat_sessions WHERE token = '$tok'")->fetchColumn();
$cs = $calls();
$ph = $by($cs, 'sendPhoto');
t_ok('бот: фото ушло с меткой диалога в начале подписи', $c === 200 && count($ph) === 1 && strpos($ph[0]['text'], '#s' . $sid . ' ') === 0 && $ph[0]['file'] === md5($jpg));
t_ok('бот: карточка после фото', count($by($cs, 'sendMessage')) === 1 && array_search('sendPhoto', array_column($cs, 'm')) < array_search('sendMessage', array_column($cs, 'm')));
$hook = json_decode((string) @file($tt_root . '/data/mock_hook.log')[0], true);
[$c, , $b] = t_http('GET', $mw . ($hook['photo'] ?? ''));
t_ok('вебхук: ссылка на фото без домена', strpos($hook['photo'] ?? '', '/chat.php?pic=') === 0 && $c === 200 && $b === $jpg);
t_http('POST', $mw . '/chat.php?api=send' . $es, ['content-type' => 'application/x-www-form-urlencoded', 'x-chat-token' => $tok], 'body=text');
$hk = file($tt_root . '/data/mock_hook.log');
t_ok('вебхук: у текста поля photo нет', !array_key_exists('photo', json_decode((string) end($hk), true)));
$calls();

file_put_contents($cfg, '{"photo_fail":1}');
$put($es, $jpg, ['x-chat-token' => $tok]);
$cs = $calls();
t_ok('бот: фото не ушло — в карточке об этом сказано', strpos($by($cs, 'sendMessage')[0]['text'] ?? '', 'не удалось переслать') !== false);
unset($GLOBALS['submw_settings_cache']);
file_put_contents($cfg, '{"slow":2}');
chat_tg_api('sendPhoto', ['chat_id' => '1', 'photo' => new CURLFile($dir . '/' . $name, 'image/jpeg', 'photo.jpg')], null, 1);
unset($GLOBALS['submw_settings_cache']);
t_ok('бот: не успевшее фото не выключает пересылку', !chat_tg_is_down());
sleep(2);
file_put_contents($cfg, '{}');
$calls();

$mid = 900;
$msg = static function (array $m) use ($mw, &$mid): int {
    [$c] = t_http('POST', $mw . '/chat.php?tg=1', ['content-type' => 'application/json', 'x-telegram-bot-api-secret-token' => chat_tg_secret()], json_encode(['message' => $m + ['message_id' => ++$mid, 'chat' => ['id' => -100123]]]));
    return $c;
};
$agent = static fn(): array => $p->query("SELECT m.id, m.body, m.photo FROM chat_messages m WHERE m.session_id = $sid AND m.sender = 'agent' AND m.source = 'telegram' ORDER BY m.id")->fetchAll(PDO::FETCH_ASSOC);
$sizes = [['file_id' => 's', 'width' => 90, 'height' => 60, 'file_size' => 900], ['file_id' => 'm', 'width' => 800, 'height' => 600, 'file_size' => 90000], ['file_id' => 'xl', 'width' => 5000, 'height' => 4000, 'file_size' => 900000]];
$msg(['photo' => $sizes, 'caption' => 'вот так', 'reply_to_message' => ['message_id' => 5, 'text' => "💬 гость  #s$sid"]]);
$a = $agent();
$cs = $calls();
t_ok('бот: фото оператора с подписью доходит', count($a) === 2 && $a[0]['body'] === CHAT_PHOTO_TEXT && $a[1]['body'] === 'вот так');
t_ok('бот: файл оператора тоже очищен', $a && file_get_contents(chat_photo_path(chat_photo_of($a[0])['f'])) === $jpg);
t_ok('бот: фото оператора из Telegram не удаляется, карточка — удаляется', !in_array((string) $mid, array_column($by($cs, 'deleteMessage'), 'text'), true) && count($by($cs, 'sendMessage')) === 1);
$mid--;
$msg(['photo' => $sizes, 'caption' => 'вот так', 'reply_to_message' => ['message_id' => 5, 'text' => "💬 гость  #s$sid"]]);
t_eq('бот: повтор того же сообщения ничего не добавляет', count($agent()), 2);
$msg(['photo' => $sizes, 'reply_to_message' => ['message_id' => 6, 'caption' => "#s$sid · гость", 'photo' => $sizes]]);
t_eq('бот: ответ фото на фото находит диалог по подписи', count($agent()), 3);
$msg(['photo' => $sizes, 'caption' => "/r $sid"]);
t_eq('бот: команда /r с одним фото', count($agent()), 4);
$msg(['video' => ['file_id' => 'v'], 'caption' => 'подпись к видео', 'reply_to_message' => ['message_id' => 5, 'text' => "#s$sid"]]);
$msg(['text' => '/r ' . $sid, 'reply_to_message' => ['message_id' => 5, 'text' => "#s$sid"]]);
$a = $agent();
t_ok('бот: подпись к видео клиенту не уходит, текст обрабатывается как раньше', count($a) === 5 && $a[4]['body'] === '/r ' . $sid);
$p->exec('DELETE FROM chat_messages WHERE id = ' . (int) $a[4]['id']);
$calls();
$msg(['document' => ['mime_type' => 'image/png', 'file_id' => 'd'], 'reply_to_message' => ['message_id' => 5, 'text' => "#s$sid"]]);
t_ok('бот: картинка файлом — оператору объяснено', count($agent()) === 4 && strpos($by($calls(), 'sendMessage')[0]['text'] ?? '', 'как фото, а не файлом') !== false);
foreach (['../../etc/passwd.jpg', '/etc/passwd.jpg', 'http://127.0.0.1/x.jpg', 'photos/a b.jpg', 'photos/../x.jpg', 'photos/x.jpg?y=1', ''] as $fp) {
    file_put_contents($cfg, json_encode(['file_path' => $fp]));
    $msg(['photo' => $sizes, 'reply_to_message' => ['message_id' => 5, 'text' => "#s$sid"]]);
    t_ok('бот: подставленный путь ' . json_encode($fp) . ' не запрашивается', !$by($calls(), 'file') && count($agent()) === 4);
}
file_put_contents($cfg, json_encode(['redirect' => $wh . '/hook?ssrf=1']));
$n = count(file($tt_root . '/data/mock_hook.log'));
$msg(['photo' => $sizes, 'reply_to_message' => ['message_id' => 5, 'text' => "#s$sid"]]);
t_ok('бот: перенаправление не выполняется', count(file($tt_root . '/data/mock_hook.log')) === $n && count($agent()) === 4);
file_put_contents($cfg, '{}');
foreach (['не снимок' => str_repeat('<script>', 99), 'больше предела' => $jpg . str_repeat('x', JPEG_MAX_BYTES)] as $k => $b) {
    file_put_contents($mdir . '/src.jpg', $b);
    $msg(['photo' => $sizes, 'reply_to_message' => ['message_id' => 5, 'text' => "#s$sid"]]);
    t_eq('бот: файл «' . $k . '» не принят', count($agent()), 4);
}
$logs = implode('', array_map('file_get_contents', $GLOBALS['tt_logs']));
t_ok('журнал: токена бота нет', strpos($logs, str_repeat('A', 35)) === false && strpos($logs, 'файл не скачан') !== false);
file_put_contents($mdir . '/src.jpg', $jpg);

// Админка
$jar = t_admin_login($mw);
[, , $page] = t_http('GET', $mw . '/admin/index.php?tab=chat', [], null, $jar);
t_ok('админка: настройка и скрепка', strpos($page, 'name="chat_photo"') !== false && strpos($page, 'on:true') !== false);
preg_match('~CB_CSRF = "([0-9a-f]+)"~', $page, $m);
$csrf = $m[1] ?? '';
$up = static function (string $url, string $jar, string $csrf, string $body) use ($sid): array {
    $f = tempnam(sys_get_temp_dir(), 'tph');
    file_put_contents($f, $body);
    $ch = curl_init($url . '/admin/index.php?ajax=chat_reply');
    curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_COOKIEFILE => $jar, CURLOPT_POSTFIELDS => ['csrf' => $csrf, 'sid' => (string) $sid, 'photo' => new CURLFile($f, 'image/jpeg', 'a.jpg')]]);
    $r = (string) curl_exec($ch);
    unlink($f);
    return [(int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE), json_decode($r, true)];
};
[$c, $j] = $up($mw, $jar, $csrf, $dirty);
$aid = (int) ($j['id'] ?? 0);
t_ok('админка: ответ с фото', $c === 200 && $aid > 0, json_encode($j));
[$c, $h, $b] = t_http('GET', $mw . '/admin/index.php?ajax=chat_photo&id=' . $aid, [], null, $jar);
t_ok('админка: фото открывается', $c === 200 && $b === $jpg && ($h['content-type'] ?? '') === 'image/jpeg' && ($h['cache-control'] ?? '') === 'no-store');
[$c, $h, $b] = t_http('GET', $mw . '/admin/index.php?ajax=chat_photo&id=' . $aid);
t_ok('админка: без входа фото нет', $b !== $jpg && ($h['content-type'] ?? '') !== 'image/jpeg');
[$c] = $up($mw, $jar, 'bad', $jpg);
t_eq('админка: без CSRF — отказ', $c, 400);
[, $j] = $up($mw, $jar, $csrf, str_repeat('<script>', 50));
t_ok('админка: не снимок — отказ', ($j['ok'] ?? null) === false && $j['error'] === 'bad photo');
[$c, , $b] = $get($es, $aid, ['x-chat-token' => $tok]);
t_ok('админка: клиент видит фото оператора', $c === 200 && $b === $jpg);
$form = static fn(array $f) => t_http('POST', $mw . '/admin/index.php', ['content-type' => 'application/x-www-form-urlencoded'], http_build_query(['csrf' => $csrf, 'action' => 'save_chat_cfg', 'xhr' => '1'] + $f), $jar);
t_settings(['chat_tg_enabled' => '0']);
$form(['chat_photo_days' => '99999', 'chat_photo' => 'on', 'chat_tg_chat_id' => '-100777']);
unset($GLOBALS['submw_settings_cache']);
t_eq('админка: срок ограничен', [chat_photo_on(), chat_photo_days()], [true, 3650]);
$form([]);
unset($GLOBALS['submw_settings_cache']);
t_ok('админка: форма без полей фото их не трогает', chat_photo_on());
$form(['chat_photo_days' => '30']);
unset($GLOBALS['submw_settings_cache']);
t_ok('админка: выключение', !chat_photo_on());
[, $j] = $up($mw, $jar, $csrf, $jpg);
t_ok('админка: при выключенных фото — отказ', ($j['error'] ?? '') === 'photo off');
// Форма выше очистила поля бота.
t_settings(['chat_photo' => '1', 'chat_tg_enabled' => '1', 'chat_tg_chat_id' => '-100777', 'chat_tg_api_base' => $tg, 'chat_tg_down_ts' => '0', 'chat_webhook_enabled' => '0']);

// Админка в приложении: тот же показ
$app = t_serve($tt_root, $tt_root . '/tools/tests/_router_app.php', [], ['opcache.enable' => '0']);
[, $h, $b] = t_http('GET', $app . '/admin/index.php?ajax=chat_photo&id=' . $aid, [], null, $jar);
t_ok('приложение: фото отдаётся без кэша', $b === $jpg && ($h['cache-control'] ?? '') === 'no-store');

// Загрузка через канал приложения: файл приходит не от PHP, а из разобранного тела
$bd = 'xxBOUNDxx';
app_multipart("--$bd\r\nContent-Disposition: form-data; name=\"sid\"\r\n\r\n5\r\n--$bd\r\nContent-Disposition: form-data; name=\"photo\"; filename=\"p.jpg\"\r\nContent-Type: image/jpeg\r\n\r\n" . $dirty . "\r\n--$bd--\r\n", $bd);
$t = (string) ($_FILES['photo']['tmp_name'] ?? '');
t_ok('приложение: файл принят и не испорчен', ($_POST['sid'] ?? '') === '5' && submw_upload_ok($t) && (jpeg_clean((string) file_get_contents($t))['bytes'] ?? '') === $jpg);
t_ok('приложение: посторонний путь не принимается', !submw_upload_ok($dir . '/' . $name));
foreach (array_keys($GLOBALS['app_uploads']) as $f) @unlink($f);

// Удаление, срок, уборка
$calls();
$rows = chat_photo_rows('session_id = ?', [$sid]);
$mine = array_map(static fn($r) => chat_photo_of($r)['f'], $rows);
$tgids = array_filter(array_map(static fn($r) => chat_photo_of($r)['tg'], $rows));
$rest = count($files()) - count($mine);
chat_session_delete($sid);
t_ok('удаление диалога: файлы и записи убраны, чужие целы', $mine && !array_filter($mine, 'chat_photo_path') && count($files()) === $rest && (int) $p->query("SELECT COUNT(*) FROM chat_messages WHERE session_id = $sid")->fetchColumn() === 0);
$del = $by($calls(), 'deleteMessages');
t_ok('удаление диалога: фото удаляются из Telegram', count($del) === 1 && count($tgids) >= 3 && count(json_decode($del[0]['text'], true)) === count($tgids));
t_eq('удаление диалога: в том чате, куда уходили, а не в нынешнем', [$del[0]['chat'] ?? '', chat_tg_chat_id()], ['-100123', '-100777']);
[$id, $q, $hh] = $ids['чужой сайт'];
$old = $pic($id)['f'];
$new = $pic($ids['заглушка'][0])['f'];
$lost = [];
foreach (['давний' => 31, 'недавний' => 29] as $k => $days) {
    $lost[$k] = bin2hex(random_bytes(16)) . '.jpg';
    file_put_contents($dir . '/' . $lost[$k], $jpg);
    touch($dir . '/' . $lost[$k], time() - $days * 86400);
}
file_put_contents($dir . '/чужой.txt', 'x');
touch($dir . '/чужой.txt', 1);
touch($dir . '/' . $old, time() - 31 * 86400);
clearstatcache();
$there = static fn(string $f): bool => chat_photo_path($f) !== '';
t_settings(['chat_retention_days' => '0', 'chat_photo_days' => '0']);
chat_gc();
t_eq('уборка без срока: остаются все фото из переписки, без сообщения — месяц', [$there($old), $there($new), $there($lost['давний']), $there($lost['недавний'])], [true, true, false, true]);
t_settings(['chat_photo_days' => '30']);
chat_gc();
t_eq('уборка по сроку: давнее удалено, хотя диалоги хранятся без срока', [$there($old), $there($new), $there($lost['недавний'])], [false, true, true]);
t_ok('уборка: посторонний файл не тронут', is_file($dir . '/чужой.txt'));
$ms = array_values(array_filter(chat_messages_since((int) chat_photo_row($id)['session_id'], 0), static fn($m) => (int) $m['id'] === $id));
t_eq('удалённое по сроку фото помечено', $ms[0]['photo'] ?? null, ['gone' => true]);
[$c] = $get($q, $id, $hh);
t_eq('удалённое по сроку фото не отдаётся', $c, 404);
$p->exec("UPDATE chat_sessions SET last_msg_at = NULL, last_seen = '2020-01-02 00:00:00', created_at = '2020-01-02 00:00:00'");
t_settings(['chat_retention_days' => '30']);
chat_gc();
t_eq('уборка: срок диалогов уносит и их фото', $files(), [$lost['недавний']]);

// Бэкап: записи переносятся, файлов в нём нет, чужое имя из бэкапа безопасно
$s = chat_session_create('10.0.0.9', 'ua');
$id = chat_photo_save((int) $s['id'], 'visitor', 'site', $ready);
$id2 = chat_photo_save((int) $s['id'], 'visitor', 'site', $ready);
$p->prepare('UPDATE chat_messages SET photo = ? WHERE id = ?')->execute([json_encode(['f' => '../submw.sqlite', 'w' => 1, 'h' => 1]), $id]);
$bk = backup_create('manual', '', false, null, $err);
$p->exec('DELETE FROM chat_messages');
t_ok('бэкап: восстановление прошло', backup_restore($bk, '', ['keep_login' => true], null, $err) !== null, (string) $err);
$ms = chat_messages_since((int) $s['id'], 0);
t_eq('бэкап: записи на месте, подставленный путь не открывается', array_column(array_slice($ms, -2), 'photo'), [['gone' => true], ['w' => 48, 'h' => 32]]);
foreach (['{"f":["x"],"w":{},"tg":[1]}', '{"f":1}', '[]', '5', '"x"', 'мусор', ''] as $bad) $p->prepare("INSERT INTO chat_messages (session_id, sender, body, photo) VALUES (?, 'visitor', 'порча', ?)")->execute([(int) $s['id'], $bad]);
$bad = array_filter(chat_messages_since((int) $s['id'], 0), static fn($m) => $m['body'] === 'порча');
t_ok('бэкап: испорченные записи показываются текстом', count($bad) === 7 && !array_column($bad, 'photo'));
$x = $dir . '/' . str_repeat('c', 32) . '.jpg';
file_put_contents($x, $jpg);
touch($x, time() - 40 * 86400);
t_settings(['chat_retention_days' => '0', 'chat_photo_days' => '0']);
chat_photo_gc();
clearstatcache();
t_ok('бэкап: испорченные записи не мешают уборке', !is_file($x) && $there($pic($id2)['f']));
chat_session_delete((int) $s['id']);
t_ok('бэкап: удаление диалога не тронуло базу', db_driver() !== 'sqlite' || is_file($tt_root . '/data/submw.sqlite'));

t_ok('журнал теста без ошибок PHP', !preg_match('~PHP (Warning|Notice|Deprecated|Fatal)~', (string) @file_get_contents($elog)));

t_done();
