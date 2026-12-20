<?php

require_once __DIR__ . '/jpeg_clean.php';

// Фото в чате — обычное сообщение, у которого в колонке photo записано {"f":имя файла,"w":ширина,"h":высота,"tg":"чат:номер"}.
// Файлы лежат в data/chat. Сколько занято места и что просрочено, видно по самим файлам — отдельного учёта нет.

const CHAT_PHOTO_TEXT       = '📷 Фото';
const CHAT_PHOTO_PER_DIALOG = 30;
const CHAT_PHOTO_PER_HOUR   = 100;
const CHAT_PHOTO_TOTAL      = 524288000;
const CHAT_PHOTO_DISK_FREE  = 1073741824;
const CHAT_PHOTO_LINK_TTL   = 86400;

function chat_photo_ready() { return ensure_chat_tables() && setting('chat_photo_col', '') === '1'; }
function chat_photo_on() { return setting('chat_photo', '0') === '1' && chat_photo_ready(); }
function chat_photo_days() { return max(0, min(3650, (int) setting('chat_photo_days', '30'))); }

// ---- файлы ----

function chat_photo_dir() { return dirname(default_db_path()) . '/chat'; }

// Имя приходит из базы, а базу могли восстановить из чужого бэкапа: годится только такое, какое даём мы сами.
function chat_photo_path($file) {
    if (!is_string($file) || !preg_match('~^[a-f0-9]{32}\.jpg$~D', $file)) return '';
    $path = chat_photo_dir() . '/' . $file;
    return is_file($path) && !is_link($path) ? $path : '';
}

function chat_photo_write($bytes) {
    $dir  = chat_photo_dir();
    $name = bin2hex(random_bytes(16)) . '.jpg';
    if (!is_dir($dir)) @mkdir($dir, 0750, true);
    if (@file_put_contents($dir . '/' . $name, $bytes) === strlen($bytes)) return $name;
    @unlink($dir . '/' . $name);
    error_log('submw chat photo: не записать файл в ' . $dir);
    return '';
}

function chat_photo_unlink($file) {
    $path = chat_photo_path($file);
    if ($path !== '') @unlink($path);
}

// Имя файла => [размер, время записи].
function chat_photo_files() {
    $out = [];
    foreach (@scandir(chat_photo_dir()) ?: [] as $f) {
        $path = chat_photo_path($f);
        if ($path !== '') $out[$f] = [(int) @filesize($path), (int) @filemtime($path)];
    }
    return $out;
}

// ---- приём ----

// Можно ли принять фото от посетителя: код отказа или пусто. $session — null, если диалога ещё нет.
// Адрес посетителя подделывается заголовком, поэтому пределы — на диалог и на всю прослойку, не на IP.
// Одновременные загрузки могут превысить предел на число рабочих процессов PHP — это допустимо.
function chat_photo_refusal($session) {
    $from = "chat_messages WHERE sender = 'visitor' AND photo IS NOT NULL";
    if ($session && chat_recent_count($from . ' AND session_id = ?', [(int) $session['id']], CHAT_PHOTO_PER_DIALOG, time()) >= CHAT_PHOTO_PER_DIALOG) return 'limit';
    if (chat_recent_count($from, [], CHAT_PHOTO_PER_HOUR, 3600) >= CHAT_PHOTO_PER_HOUR) {
        error_log('submw chat photo: больше ' . CHAT_PHOTO_PER_HOUR . ' фото от клиентов за час, новые не принимаются');
        return 'photo busy';
    }
    return chat_photo_has_room() ? '' : 'photo busy';
}

function chat_photo_has_room() {
    if (array_sum(array_column(chat_photo_files(), 0)) + JPEG_MAX_BYTES > CHAT_PHOTO_TOTAL) {
        error_log('submw chat photo: занято всё место, отведённое под фото');
        return false;
    }
    $free = function_exists('disk_free_space') ? @disk_free_space(dirname(chat_photo_dir())) : false;
    if ($free !== false && $free < CHAT_PHOTO_DISK_FREE) {
        error_log('submw chat photo: на диске меньше 1 ГБ, фото не принимаются');
        return false;
    }
    return true;
}

// $jpeg — результат jpeg_clean(), $tg — «чат:номер» сообщения в Telegram. Номер нового сообщения или 0.
function chat_photo_save($session_id, $sender, $source, array $jpeg, $tg = '') {
    $file = chat_photo_write($jpeg['bytes']);
    if ($file === '') return 0;
    $id = chat_add_message($session_id, $sender, $source, CHAT_PHOTO_TEXT, json_encode(['f' => $file, 'w' => $jpeg['w'], 'h' => $jpeg['h'], 'tg' => $tg]));
    if (!$id) chat_photo_unlink($file);
    return $id;
}

// Фото оператора из админки или Telegram. [номер сообщения, код отказа]
function chat_photo_from_agent($session_id, $source, $bytes, $tg = '') {
    if (!chat_photo_on()) return [0, 'photo off'];
    $jpeg = jpeg_clean($bytes);
    if (!$jpeg) return [0, 'bad photo'];
    if (!chat_photo_has_room()) return [0, 'photo busy'];
    $id = chat_photo_save($session_id, 'agent', $source, $jpeg, $tg);
    return [$id, $id ? '' : 'store failed'];
}

// ---- показ ----

// Строка сообщения => данные фото или null. Базу могли восстановить из чужого бэкапа, поэтому типы проверяются.
function chat_photo_of(array $row) {
    $f = json_decode((string) ($row['photo'] ?? ''), true);
    if (!is_array($f) || !is_string($f['f'] ?? null)) return null;
    return ['f' => $f['f'], 'w' => (int) ($f['w'] ?? 0), 'h' => (int) ($f['h'] ?? 0), 'tg' => is_string($f['tg'] ?? null) ? $f['tg'] : ''];
}

// Для окон чата: вместо колонки — размеры снимка или отметка, что файла уже нет. Имя файла наружу не уходит.
function chat_photo_present(array $row) {
    $f = chat_photo_of($row);
    unset($row['photo']);
    if ($f) $row['photo'] = chat_photo_path($f['f']) !== '' ? ['w' => $f['w'], 'h' => $f['h']] : ['gone' => true];
    return $row;
}

function chat_photo_rows($where, array $args) {
    if (!chat_photo_ready() || !($p = db())) return [];
    try {
        $st = $p->prepare('SELECT id, session_id, photo FROM chat_messages WHERE photo IS NOT NULL AND ' . $where);
        $st->execute($args);
        return $st->fetchAll(PDO::FETCH_ASSOC);
    } catch (Throwable $e) { error_log('submw chat photo: ' . $e->getMessage()); return []; }
}

function chat_photo_row($message_id) { return chat_photo_rows('id = ?', [(int) $message_id])[0] ?? null; }

// Отдаёт снимок сообщения; false — отдавать нечего. Кэш запрещён: в приложении расшифрованное фото легло бы на диск телефона.
function chat_photo_output($row) {
    $path = $row ? chat_photo_path(chat_photo_of($row)['f'] ?? '') : '';
    if ($path === '') return false;
    header('Content-Type: image/jpeg');
    header('Content-Length: ' . filesize($path));
    header('Content-Disposition: inline; filename="photo.jpg"');
    header('X-Content-Type-Options: nosniff');
    header("Content-Security-Policy: default-src 'none'; sandbox");
    header('Cross-Origin-Resource-Policy: same-origin');
    header('X-Robots-Tag: noindex');
    header('Cache-Control: no-store');
    readfile($path);
    return true;
}

// Ссылка для вебхука: открывается без входа, сутки. Домена в ней нет — он пришёл бы из запроса посетителя.
function chat_photo_link($message_id) {
    $p = (int) $message_id . '.' . (time() + CHAT_PHOTO_LINK_TTL);
    return '/chat.php?pic=' . $p . '.' . chat_photo_link_sign($p);
}

function chat_photo_link_sign($p) { return chat_b64u(hash_hmac('sha256', 'pic.' . $p, chat_subpage_key(), true)); }

function chat_photo_link_row($v) {
    if (!is_string($v) || !preg_match('~^((\d{1,18})\.(\d{1,12}))\.([A-Za-z0-9_-]{43})$~D', $v, $m)) return null;
    return hash_equals(chat_photo_link_sign($m[1]), $m[4]) && (int) $m[3] >= time() ? chat_photo_row($m[2]) : null;
}

// ---- уборка ----

// Просроченные файлы удаляются. Без срока остаются только те, у которых есть сообщение: диалог могла стереть прежняя
// версия прослойки, а сообщения — исчезнуть после восстановления из бэкапа. Месяц запаса — восстановление можно отменить.
function chat_photo_gc() {
    $files = chat_photo_files();
    if (!$files || !chat_photo_ready() || !($p = db())) return;
    $days  = chat_photo_days();
    $known = [];
    if (!$days) {
        $days = 30;
        foreach ($p->query('SELECT photo FROM chat_messages WHERE photo IS NOT NULL') as $row) $known[chat_photo_of($row)['f'] ?? ''] = true;
    }
    foreach ($files as $f => [, $mtime]) if (!isset($known[$f]) && $mtime < time() - $days * 86400) chat_photo_unlink($f);
}

// ---- Telegram ----

// Вид картинки в сообщении оператора: photo, file (прислана файлом) или пусто.
function chat_photo_tg_kind(array $msg) {
    if (!empty($msg['photo']) && is_array($msg['photo'])) return 'photo';
    return stripos((string) ($msg['document']['mime_type'] ?? ''), 'image/') === 0 ? 'file' : '';
}

function chat_photo_tg_send($session, $message_id) {
    $row  = chat_photo_row($message_id);
    $f    = $row ? chat_photo_of($row) : null;
    $path = $f ? chat_photo_path($f['f']) : '';
    if ($path === '') return false;
    [$ok, $res, $err] = chat_tg_api('sendPhoto', [
        'chat_id' => chat_tg_chat_id(),
        'photo'   => new CURLFile($path, 'image/jpeg', 'photo.jpg'),
        'caption' => '#s' . (int) $session['id'] . ' · ' . chat_tg_who($session),
    ], null, 20);
    if (!$ok) { error_log('submw chat tg: фото не отправлено: ' . $err); return false; }
    if (isset($res['chat']['id'], $res['message_id'])) {
        $f['tg'] = $res['chat']['id'] . ':' . $res['message_id'];
        try { db()->prepare('UPDATE chat_messages SET photo = ? WHERE id = ?')->execute([json_encode($f), (int) $message_id]); }
        catch (Throwable $e) { error_log('submw chat photo: ' . $e->getMessage()); }
    }
    return true;
}

// Номера сообщений у каждого чата свои, поэтому удаляется там, куда уходило, а не в нынешнем чате операторов.
function chat_photo_tg_delete(array $rows) {
    if (!chat_tg_enabled() || chat_tg_is_down()) return;
    $chats = [];
    foreach ($rows as $row) if (preg_match('~^(-?\d+):(\d+)$~D', chat_photo_of($row)['tg'] ?? '', $m)) $chats[$m[1]][] = (int) $m[2];
    foreach ($chats as $chat => $ids) {
        foreach (array_chunk($ids, 100) as $part) chat_tg_api('deleteMessages', ['chat_id' => $chat, 'message_ids' => json_encode($part)]);
    }
}

// Передаёт клиенту картинку оператора. Пусто — передана, repeat — уже была, иначе причина отказа.
function chat_photo_tg_take($session_id, array $msg) {
    if (chat_photo_tg_kind($msg) === 'file') return 'пришлите картинку как фото, а не файлом';
    $tg = ($msg['chat']['id'] ?? '') . ':' . ($msg['message_id'] ?? '');
    // Не дождавшись ответа, Telegram присылает то же сообщение ещё раз.
    foreach (chat_photo_rows('session_id = ?', [(int) $session_id]) as $row) if ((chat_photo_of($row)['tg'] ?? '') === $tg) return 'repeat';
    $file_id = chat_photo_tg_best($msg['photo']);
    if ($file_id === '') return 'фото слишком большое';
    $bytes = chat_photo_tg_download($file_id);
    if ($bytes === '') return 'не удалось забрать его из Telegram';
    [, $err] = chat_photo_from_agent($session_id, 'telegram', $bytes, $tg);
    return [
        ''           => '',
        'photo off'  => 'фото в чате выключены в настройках',
        'bad photo'  => 'файл не похож на фото',
        'photo busy' => 'на сервере нет места для фото',
    ][$err] ?? 'не удалось сохранить';
}

// Telegram присылает одно фото в нескольких размерах — берётся самый большой из подходящих.
function chat_photo_tg_best(array $sizes) {
    $best = '';
    $area = 0;
    foreach ($sizes as $s) {
        $w = (int) ($s['width'] ?? 0);
        $h = (int) ($s['height'] ?? 0);
        if (max($w, $h) > JPEG_MAX_SIDE || $w * $h > JPEG_MAX_PIXELS || (int) ($s['file_size'] ?? 0) > JPEG_MAX_BYTES) continue;
        if ($w * $h > $area && is_string($s['file_id'] ?? null)) { $best = $s['file_id']; $area = $w * $h; }
    }
    return $best;
}

// Содержимое файла или пусто. В адресе — токен бота, поэтому в журнал адрес не пишется.
function chat_photo_tg_download($file_id) {
    [$ok, $res, $err] = chat_tg_api('getFile', ['file_id' => $file_id]);
    if (!$ok) { error_log('submw chat tg: getFile: ' . $err); return ''; }
    $path = $res['file_path'] ?? '';
    if (!is_string($path) || strlen($path) > 200 || !preg_match('~^[A-Za-z0-9_-]+(/[A-Za-z0-9_-]+)*\.[A-Za-z0-9]{1,5}$~D', $path)) {
        error_log('submw chat tg: неожиданный путь файла');
        return '';
    }
    $buf = '';
    $ch = curl_init(chat_tg_api_base() . '/file/bot' . chat_tg_token() . '/' . $path);
    curl_setopt_array($ch, [
        CURLOPT_TIMEOUT        => 20,
        CURLOPT_CONNECTTIMEOUT => 3,
        CURLOPT_FOLLOWLOCATION => false,
        CURLOPT_SSL_VERIFYPEER => api_tls_verify(),
        CURLOPT_SSL_VERIFYHOST => api_tls_verify() ? 2 : 0,
        CURLOPT_WRITEFUNCTION  => static function ($ch, $part) use (&$buf) {
            $buf .= $part;
            return strlen($buf) > JPEG_MAX_BYTES ? 0 : strlen($part);
        },
    ]);
    $done = curl_exec($ch);
    $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    if ($done && $code === 200) return $buf;
    error_log('submw chat tg: файл не скачан: ' . ($done ? 'HTTP ' . $code : 'ошибка curl ' . curl_errno($ch)));
    return '';
}

// ---- окна чата ----

// Общая часть трёх окон. Вставляется в саму страницу: CSP виджета разрешает только встроенное, а папка lib/ снаружи закрыта.
// Пояснения к скрипту — здесь: его видят посетители, и страница-заглушка не должна рассказывать, что она такое.
//   Снимок до 700 КБ: nginx по умолчанию принимает до 1 МБ, а приложение передаёт его в base64, на треть длиннее.
//   TRIES — пары «размер, качество»: снимок пересжимается, пока не уложится. Выше 2,5 ширин он режется на части, иначе нечитаем.
//   canvasWorks: браузеры с защитой от отпечатков возвращают из canvas шум вместо картинки.
//   Холст после себя обнуляется: Safari на iPhone ограничивает их общую память и сам освобождает её поздно.
//   isRichText: Excel и Word кладут в буфер текст и его снимок — вставить нужно текст; один простой текст рядом с файлом — это имя файла.
//   clear() открывает новый черновик; то, что уже отправляется или готовится, доводит до конца прежний.
//   onShow/onLeave — для окна, которое ведёт свою историю «Назад».
function chat_photo_js() { return (string) file_get_contents(__DIR__ . '/chat_photo.js'); }
function chat_photo_css() { return (string) file_get_contents(__DIR__ . '/chat_photo.css'); }
