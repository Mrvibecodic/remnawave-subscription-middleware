<?php
declare(strict_types=1);

require __DIR__ . '/_boot.php';

$p = db();
ensure_chat_tables();
t_settings(['chat_tg_chat_id' => '5', 'chat_tg_enabled' => '0']);

$msgs = static fn(int $sid): array => $p->query('SELECT body FROM chat_messages WHERE session_id = ' . $sid . ' ORDER BY id')->fetchAll(PDO::FETCH_COLUMN);
$a = chat_session_create('10.0.0.1', 'ua');
$b = chat_session_create('10.0.0.2', 'ua');

// Имя посетителя не может увести ответ оператора в чужой диалог.
foreach (['x #s' . $b['id'], "#s{$b['id']}", "я\n#s{$b['id']} ", "##s{$b['id']}"] as $i => $name) {
    chat_session_set_name($a['id'], $name);
    chat_add_message($a['id'], 'visitor', 'site', 'вопрос');
    $s = chat_session_by_id($a['id']);
    $text = html_entity_decode(strip_tags(chat_tg_format_history($s, chat_messages_last($a['id']))), ENT_QUOTES);
    chat_tg_handle_update(['message' => ['chat' => ['id' => 5], 'message_id' => 1, 'text' => 'ответ ' . $i, 'reply_to_message' => ['message_id' => 2, 'text' => $text]]]);
    t_ok('имя ' . json_encode($name, JSON_UNESCAPED_UNICODE) . ': ответ в своём диалоге', in_array('ответ ' . $i, $msgs((int) $a['id']), true) && !$msgs((int) $b['id']));
}
t_eq('обычное имя не меняется', chat_tg_who(['name' => 'Анна Петрова', 'ip' => '1.1.1.1']), 'Анна Петрова');
t_eq('без имени — адрес', chat_tg_who(['name' => '', 'ip' => '1.1.1.1']), '1.1.1.1');
t_eq('имя из одних решёток — адрес', chat_tg_who(['name' => '###', 'ip' => '1.1.1.1']), '1.1.1.1');
t_eq('ни имени, ни адреса', chat_tg_who(['name' => null, 'ip' => null]), 'гость');

// Удаление диалога удаляет и его сообщения.
chat_add_message($b['id'], 'visitor', 'site', 'останется');
t_ok('диалог удалён', chat_session_delete($a['id']) && chat_session_by_id($a['id']) === null);
t_eq('его сообщения удалены', $msgs((int) $a['id']), []);
t_eq('чужие сообщения целы', $msgs((int) $b['id']), ['останется']);

// Сообщения, оставшиеся от прежних удалений, убирает уборка; без срока хранения диалоги она не трогает.
if (db_driver() === 'sqlite') $p->exec("INSERT INTO chat_messages (session_id, sender, body) VALUES (99999, 'visitor', 'хвост')");
chat_gc();
t_eq('уборка: хвосты убраны, живой диалог цел', $p->query('SELECT body FROM chat_messages')->fetchAll(PDO::FETCH_COLUMN), ['останется']);
t_ok('уборка: диалог на месте', chat_session_by_id($b['id']) !== null);

// Диалог, который не удалился, не мешает убрать остальные.
$c = chat_session_create('10.0.0.3', 'ua');
$p->exec("UPDATE chat_sessions SET last_msg_at = '2020-01-01 00:00:00'");
t_settings(['chat_retention_days' => '1']);
if (db_driver() === 'sqlite') $p->exec("CREATE TRIGGER t_keep BEFORE DELETE ON chat_sessions WHEN OLD.id = {$b['id']} BEGIN SELECT RAISE(ABORT, 'нельзя'); END");
else $p->exec("CREATE TRIGGER t_keep BEFORE DELETE ON chat_sessions FOR EACH ROW BEGIN IF OLD.id = {$b['id']} THEN SIGNAL SQLSTATE '45000'; END IF; END");
ini_set('error_log', '/dev/null');
chat_gc();
t_eq('уборка: ошибка на одном диалоге не останавливает её', [chat_session_by_id($b['id']) !== null, chat_session_by_id($c['id'])], [true, null]);
$p->exec('DROP TRIGGER t_keep');

// Клиентам пишет только чат операторов, а повтор того же обновления Telegram второго сообщения не даёт.
$d = chat_session_create('10.0.0.4', 'ua');
$did = (int) $d['id'];
$tg = static fn(int $chat, string $text, int $upd) => chat_tg_handle_update(['update_id' => $upd, 'message' => ['chat' => ['id' => $chat], 'message_id' => 10, 'text' => "/r {$did} {$text}"]]);
$del = static fn(int $chat) => chat_tg_handle_update(['callback_query' => ['id' => '1', 'data' => 'e' . $did, 'message' => ['message_id' => 1, 'chat' => ['id' => $chat]]]]);
t_settings(['chat_tg_chat_id' => '']);
$tg(5, 'без Chat ID', 1); $del(5);
t_settings(['chat_tg_chat_id' => '5']);
$tg(6, 'чужой чат', 2); $del(6);
t_eq('не из чата операторов: ни ответа, ни удаления', [$msgs($did), chat_session_by_id($did) !== null], [[], true]);
$tg(5, 'раз', 3); $tg(5, 'раз', 3); $tg(5, 'раз', 4); $tg(5, 'два', 3);
t_eq('повтор обновления — один ответ, одинаковый текст в новом — второй', $msgs($did), ['раз', 'раз']);

// Предел — на сообщения посетителя за сутки: ответы оператора и старые сообщения его не расходуют.
$p->prepare('DELETE FROM chat_messages WHERE session_id = ?')->execute([$did]);
t_settings(['chat_max_msgs' => '5', 'chat_enabled' => '1']);
$_COOKIE = [];
$add = static function (string $who, int $n, int $ago) use ($p, $did) {
    $st = $p->prepare('INSERT INTO chat_messages (session_id, sender, source, body, created_at) VALUES (?, ?, ?, ?, ' . (db_driver() === 'mysql' ? 'FROM_UNIXTIME(?)' : "datetime(?, 'unixepoch')") . ')');
    for ($i = 0; $i < $n; $i++) $st->execute([$did, $who, 'site', 'm', time() - $ago]);
};
$state = static fn() => chat_visitor_session(chat_session_by_id($did), "", null)[1];
$add('visitor', 50, 2 * 86400); $add('agent', 50, 60); $add('visitor', 4, 3600);
t_eq('четыре за сутки — можно', $state(), '');
$add('visitor', 1, 3600);
t_eq('пять за сутки — предел', $state(), 'limit');

t_done();
