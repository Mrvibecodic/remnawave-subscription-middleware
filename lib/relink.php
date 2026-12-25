<?php

// Панель перевыпустила ссылку подписки: у пользователя новый shortUuid, а прослойка хранит его данные по прежнему.

// Прежние shortUuid, от последнего к старым. Панель их не сообщает, поэтому ищем там, где прослойка уже видела
// пользователя: в логе вебхуков — по имени (в панели оно не меняется), дальше — по номеру.
function relink_olds(PDO $p, array $u) {
    $new = (string) ($u['shortUuid'] ?? '');
    $id = (string) ($u['id'] ?? '');
    $ids = array_values(array_diff([$id, (string) ($u['uuid'] ?? '')], ['']));
    if ($new === '' || !$ids) return [];
    $have = db_list_tables($p, db_driver());
    $out = [];
    if ((string) ($u['username'] ?? '') !== '') {
        $st = $p->prepare("SELECT short_uuid, event FROM webhook_log WHERE username = ? AND short_uuid <> '' AND short_uuid <> ? ORDER BY id DESC LIMIT 1");
        $st->execute([(string) $u['username'], $new]);
        $r = $st->fetch(PDO::FETCH_ASSOC);
        $st->closeCursor();
        // Тёзка, которого удалили раньше, — другой человек.
        if ($r && $r['event'] !== 'user.deleted') $out[] = $r['short_uuid'];
    }
    foreach ((array) panel_users_cached() as $r) {
        foreach (['id', 'uuid'] as $k) if (in_array((string) ($r[$k] ?? ''), $ids, true)) $out[] = $r['shortUuid'] ?? '';
    }
    $in = implode(',', array_fill(0, count($ids), '?'));
    foreach (['hwid_devices' => 'seen_ts DESC', 'grace_users' => 'grace_until DESC', 'grace_watch' => 'grace_until DESC'] as $t => $order) {
        if (!in_array($t, $have, true)) continue;
        $st = $p->prepare("SELECT short_uuid FROM $t WHERE user_uuid IN ($in) ORDER BY $order");
        $st->execute($ids);
        $out = array_merge($out, $st->fetchAll(PDO::FETCH_COLUMN));
    }
    if ($id !== '' && in_array('host_ovr', $have, true)) {
        $st = $p->prepare('SELECT short_uuid FROM host_ovr WHERE user_id = ? ORDER BY vat DESC');
        $st->execute([(int) $id]);
        $out = array_merge($out, $st->fetchAll(PDO::FETCH_COLUMN));
    }
    return array_values(array_diff(array_unique(array_map('strval', $out)), ['', $new]));
}

// Из строк таблицы с ключами $new и $olds остаётся одна — под ключом $new: с наименьшим $rank, при равенстве —
// с самым свежим ключом.
function relink_row(PDO $p, $table, $col, array $olds, $new, $where = '', ?callable $rank = null) {
    $keys = array_merge([$new], $olds);
    $st = $p->prepare("SELECT * FROM $table WHERE $where $col IN (" . implode(',', array_fill(0, count($keys), '?')) . ')');
    $st->execute($keys);
    $found = [];
    foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $r) {
        $at = array_search((string) $r[$col], $keys, true);
        if ($at !== false) $found[(string) $r[$col]] = [$rank ? $rank($r) : 0, $at];
    }
    if (!$found) return;
    asort($found);
    $keep = (string) array_key_first($found);
    $del = $p->prepare("DELETE FROM $table WHERE $where $col = ?");
    foreach (array_keys($found) as $k) if ((string) $k !== $keep) $del->execute([(string) $k]);
    if ($keep !== $new) $p->prepare("UPDATE $table SET $col = ? WHERE $where $col = ?")->execute([$new, $keep]);
}

// Переносит на новый shortUuid всё, что относится к пользователю. $u — пользователь, как его отдаёт панель.
function user_moved(array $u) {
    $new = (string) ($u['shortUuid'] ?? '');
    if ($new === '' || !($p = db())) return;
    try {
        $olds = relink_olds($p, $u);
        if ($olds) {
            $have = array_flip(db_list_tables($p, db_driver()));
            $p->beginTransaction();
            relink_row($p, 'overrides', 'match_value', $olds, $new, "match_type = 'shortuuid' AND", static fn($r) => $r['reason'] === 'blocked' ? 0 : 1);
            relink_row($p, 'grace_users', 'short_uuid', $olds, $new, '', static fn($r) => (int) $r['ended_ts'] > 0 ? 1 : 0);
            if (isset($have['grace_watch'])) relink_row($p, 'grace_watch', 'short_uuid', $olds, $new, '', static fn($r) => -(int) $r['grace_until']);
            foreach (['grace_queue' => 'short_uuid', 'first_conn' => 'short_uuid', 'chan_state' => 'short_uuid', 'addsub_map' => 'main_short', 'addsub_swap' => 'main_short'] as $t => $col) {
                if (isset($have[$t])) relink_row($p, $t, $col, $olds, $new);
            }
            foreach ($olds as $old) {
                foreach (['addsub_cache' => 'main_short', 'wg_user_cache' => 'short_uuid', 'squad_cache' => 'su'] as $t => $col) {
                    if (isset($have[$t])) $p->prepare("DELETE FROM $t WHERE $col = ?")->execute([$old]);
                }
                if (isset($have['addsub_map'])) addsub_map_retarget($p, $old, $new);
                if (isset($have['wg_lease'])) wglease_move($p, $old, $new);
                if (isset($have['hwid_devices'])) $p->prepare('UPDATE hwid_devices SET short_uuid = ? WHERE short_uuid = ?')->execute([$new, $old]);
                if (setting('chat_acct_col', '') === '1') $p->prepare('UPDATE chat_sessions SET sub_short = ? WHERE sub_short = ?')->execute([$new, $old]);
                if (nolog_is_set($old)) { nolog_set($old, false); nolog_set($new, true); }
            }
            $p->commit();
        }
    } catch (Throwable $e) {
        if ($p->inTransaction()) $p->rollBack();
        unset($GLOBALS['submw_settings_cache']);
        error_log('submw relink: ' . $e->getMessage());
    }
    if (function_exists('hostov_rekey')) hostov_rekey((int) ($u['id'] ?? 0), $new);
    grace_memo();
}
