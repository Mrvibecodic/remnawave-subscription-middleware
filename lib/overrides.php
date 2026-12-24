<?php

function get_blocked_remarks() {
    $raw = setting('blocked_remarks', '');
    $arr = json_decode($raw, true);
    if (!is_array($arr) || !$arr) {
        $arr = ['🚫 Устройство заблокировано', 'Обратитесь в поддержку', '@your_support'];
    }
    return array_values(array_filter(array_map('strval', $arr), fn($s) => trim($s) !== ''));
}

function find_override($match_type, $match_value) {
    if ($match_value === '' || !($p = db())) return null;
    try {
        $stmt = $p->prepare('SELECT * FROM overrides WHERE match_type = ? AND match_value = ? LIMIT 1');
        $stmt->execute([$match_type, $match_value]);
        $row = $stmt->fetch();
        return $row ?: null;
    } catch (Throwable $e) {
        error_log('submw find_override: ' . $e->getMessage());
        return null;
    }
}

function find_override_in($match_type, array $candidates) {
    $candidates = array_values(array_unique(array_filter($candidates, fn($s) => $s !== '')));
    if (!$candidates || !($p = db())) return null;
    try {
        $in = implode(',', array_fill(0, count($candidates), '?'));
        $stmt = $p->prepare("SELECT * FROM overrides WHERE match_type = ? AND match_value IN ($in) LIMIT 1");
        $stmt->execute(array_merge([$match_type], $candidates));
        $row = $stmt->fetch();
        return $row ?: null;
    } catch (Throwable $e) {
        error_log('submw find_override_in: ' . $e->getMessage());
        return null;
    }
}

// Блокировки и ручные записи снимает только админ, поэтому они в списке всегда и все; отметок об истечении от
// вебхуков бывают тысячи — $auto последних. Возвращает [строки, сколько отметок не вошло].
function overrides_list($auto = 500) {
    if (!($p = db())) return [[], 0];
    $own = "(reason = 'blocked' OR source = 'manual')";
    $cols = '*, ' . sql_epoch('updated_at') . ' AS updated_ep';
    try {
        $rows = $p->query("SELECT $cols FROM overrides WHERE $own ORDER BY updated_at DESC, id DESC")->fetchAll(PDO::FETCH_ASSOC);
        $marks = $p->query("SELECT $cols FROM overrides WHERE NOT $own ORDER BY updated_at DESC, id DESC LIMIT " . (int) $auto)->fetchAll(PDO::FETCH_ASSOC);
        $all = (int) $p->query("SELECT COUNT(*) FROM overrides WHERE NOT $own")->fetchColumn();
        return [array_merge($rows, $marks), max(0, $all - count($marks))];
    } catch (Throwable $e) { error_log('submw overrides_list: ' . $e->getMessage()); return [[], 0]; }
}

function upsert_override($match_type, $match_value, $reason, $source, $username = null, $note = null) {
    if (!($p = db()) || mb_strlen((string) $match_value) > 191) return false;
    if ($username !== null) $username = mb_substr((string) $username, 0, 191);
    if ($note !== null) $note = mb_substr((string) $note, 0, 255);
    if (db_driver() === 'mysql') {
        $stmt = $p->prepare(
            'INSERT INTO overrides (match_type, match_value, reason, source, username, note)
             VALUES (?, ?, ?, ?, ?, ?)
             ON DUPLICATE KEY UPDATE reason = VALUES(reason), source = VALUES(source),
                username = VALUES(username), note = VALUES(note), updated_at = CURRENT_TIMESTAMP'
        );
    } else {
        $stmt = $p->prepare(
            'INSERT INTO overrides (match_type, match_value, reason, source, username, note)
             VALUES (?, ?, ?, ?, ?, ?)
             ON CONFLICT(match_type, match_value) DO UPDATE SET reason = excluded.reason, source = excluded.source,
                username = excluded.username, note = excluded.note, updated_at = CURRENT_TIMESTAMP'
        );
    }
    return $stmt->execute([$match_type, $match_value, $reason, $source, $username, $note]);
}

function delete_override($match_type, $match_value, $only_source = null) {
    if (!($p = db())) return false;
    if ($only_source !== null) {
        $stmt = $p->prepare('DELETE FROM overrides WHERE match_type = ? AND match_value = ? AND source = ?');
        return $stmt->execute([$match_type, $match_value, $only_source]);
    }
    $stmt = $p->prepare('DELETE FROM overrides WHERE match_type = ? AND match_value = ?');
    return $stmt->execute([$match_type, $match_value]);
}
