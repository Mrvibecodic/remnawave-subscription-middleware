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

t_done();
