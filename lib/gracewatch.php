<?php

// Грейс ведёт бот, прослойка только смотрит: в грейсе тот, кто стоит в грейс-скваде с действующей подпиской.
// В панель этот режим ничего не пишет. Строки лежат отдельно от grace_users — по тем прослойка сама возвращает тариф.
// Грейс идёт, пока grace_until в будущем; вышел раньше — grace_until становится временем выхода.

const GRACE_WATCH_EVERY = 600;
const GRACE_WATCH_KEEP = 30 * 86400;

function grace_watch_ddl($drv) {
    if ($drv === 'mysql') {
        return ["CREATE TABLE IF NOT EXISTS grace_watch (
            short_uuid VARCHAR(191) NOT NULL, user_uuid VARCHAR(191) NOT NULL, username VARCHAR(191) NOT NULL,
            orig MEDIUMTEXT NULL, since_ts INT NOT NULL DEFAULT 0, grace_until INT NOT NULL DEFAULT 0,
            upd VARCHAR(40) NOT NULL DEFAULT '', PRIMARY KEY (short_uuid)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"];
    }
    return ["CREATE TABLE IF NOT EXISTS grace_watch (
        short_uuid TEXT NOT NULL PRIMARY KEY, user_uuid TEXT NOT NULL, username TEXT NOT NULL,
        orig TEXT NULL, since_ts INTEGER NOT NULL DEFAULT 0, grace_until INTEGER NOT NULL DEFAULT 0,
        upd TEXT NOT NULL DEFAULT ''
    )"];
}

function grace_watch_ensure() {
    static $ok = null;
    if ($ok !== null) return $ok;
    if (!($p = db())) return false;
    if (setting('grace_watch_table', '') === '1') return $ok = true;
    try { foreach (grace_watch_ddl(db_driver()) as $sql) $p->exec($sql); set_setting('grace_watch_table', '1'); $ok = true; }
    catch (Throwable $e) { error_log('submw grace_watch table: ' . $e->getMessage()); $ok = false; }
    return $ok;
}

function grace_watch_find($short) {
    if ((string) $short === '' || !grace_watch_ensure()) return null;
    try {
        $st = db()->prepare('SELECT * FROM grace_watch WHERE short_uuid = ?');
        $st->execute([(string) $short]);
        return $st->fetch(PDO::FETCH_ASSOC) ?: null;
    } catch (Throwable $e) { return null; }
}

function grace_watch_live($row) { return is_array($row) && (int) $row['grace_until'] > time(); }

function grace_watch_end(array $row, $upd) {
    db()->prepare('UPDATE grace_watch SET grace_until = ?, upd = ? WHERE short_uuid = ?')->execute([min(time(), (int) $row['grace_until']), $upd, $row['short_uuid']]);
}

function grace_watch_delete($short) {
    if (!grace_watch_ensure()) return;
    try { db()->prepare('DELETE FROM grace_watch WHERE short_uuid = ?')->execute([(string) $short]); }
    catch (Throwable $e) { error_log('submw grace watch: ' . $e->getMessage()); }
}

// До какого времени пользователь в грейсе по данным панели; 0 — не в грейсе.
function grace_watch_until(array $u) {
    if (!in_array(grace_squad_uuid(), grace_squads_from_user($u), true)) return 0;
    if (!in_array(strtoupper((string) ($u['status'] ?? '')), ['ACTIVE', 'LIMITED'], true)) return 0;
    $exp = (int) strtotime((string) ($u['expireAt'] ?? ''));
    return $exp > time() ? $exp : 0;
}

// Тариф до грейса и время перевода — из лога вебхуков: последняя запись без грейс-сквада и первая с ним.
function grace_watch_before($short) {
    $since = time();
    $st = db()->prepare('SELECT meta, ' . sql_epoch('ts') . " AS e FROM webhook_log WHERE short_uuid = ? AND meta IS NOT NULL AND meta <> '' ORDER BY id DESC LIMIT 50");
    $st->execute([(string) $short]);
    foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $r) {
        $s = json_decode((string) $r['meta'], true)['s'] ?? [];
        $sq = whlog_squad_ids($s['sq'] ?? []);
        if (in_array(grace_squad_uuid(), $sq, true)) $since = (int) $r['e'];
        elseif ($sq) return [json_encode(['sq' => $sq] + $s), $since];
    }
    return [null, 0];
}

// Пользователь, как его отдаёт панель: из вебхука, ответа на запись или общего списка.
function grace_watch_see($u) {
    if (!grace_watch_active() || !is_array($u) || !is_array($u['activeInternalSquads'] ?? null)) return;
    $short = (string) ($u['shortUuid'] ?? '');
    if ($short === '' || !grace_watch_ensure()) return;
    $row = grace_watch_find($short);
    // Вебхуки и список приходят не по порядку: то, что старше уже известного, не слушаем.
    $upd = (string) ($u['updatedAt'] ?? '');
    if ($row && $upd !== '' && strcmp($upd, (string) $row['upd']) < 0) return;
    $until = grace_watch_until($u);
    try {
        if ($until === 0) {
            if ($row) grace_watch_end($row, $upd);
            return;
        }
        [$orig, $since] = grace_watch_live($row) && $row['orig'] !== null ? [$row['orig'], $row['since_ts']] : grace_watch_before($short);
        $verb = db_driver() === 'mysql' ? 'REPLACE' : 'INSERT OR REPLACE';
        db()->prepare("$verb INTO grace_watch (short_uuid, user_uuid, username, orig, since_ts, grace_until, upd) VALUES (?, ?, ?, ?, ?, ?, ?)")
            ->execute([$short, (string) rw_user_ref($u)['val'], (string) ($u['username'] ?? ''), $orig, (int) $since, $until, $upd]);
    } catch (Throwable $e) { error_log('submw grace watch: ' . $e->getMessage()); }
}

// Сверка со списком пользователей панели: те, кто был в грейсе до включения режима, и потерянные вебхуки.
function grace_watch_sync(array $users) {
    if (!grace_watch_active() || !grace_watch_ensure()) return;
    try {
        db()->prepare('DELETE FROM grace_watch WHERE grace_until < ?')->execute([time() - GRACE_WATCH_KEEP]);
        $live = array_column(grace_watch_rows(true), null, 'short_uuid');
        foreach ($users as $u) {
            $short = (string) ($u['shortUuid'] ?? '');
            if (grace_watch_until($u) !== (int) ($live[$short]['grace_until'] ?? 0)) grace_watch_see($u);
            unset($live[$short]);
        }
        // Остались те, кого в панели больше нет.
        foreach ($live as $row) grace_watch_end($row, $row['upd']);
    } catch (Throwable $e) { error_log('submw grace watch sync: ' . $e->getMessage()); }
}

function grace_watch_refresh() {
    $err = '';
    $users = panel_users(GRACE_WATCH_EVERY, $err);
    if ($err === '' && is_array($users)) grace_watch_sync($users);
    return $err;
}

function grace_watch_rows($live = false) {
    if (!grace_watch_active() || !grace_watch_ensure()) return [];
    try {
        $st = db()->prepare('SELECT * FROM grace_watch WHERE grace_until > ? ORDER BY grace_until DESC' . ($live ? '' : ' LIMIT 500'));
        $st->execute([$live ? time() : 0]);
        return $st->fetchAll(PDO::FETCH_ASSOC);
    } catch (Throwable $e) { error_log('submw grace watch: ' . $e->getMessage()); return []; }
}

// Для карточки пользователя: w — грейс ведёт бот, k — прежний тариф известен.
function grace_watch_info($row) {
    if (!grace_watch_live($row)) return null;
    $o = json_decode((string) $row['orig'], true) ?: [];
    $exp = ua_ts($o['exp'] ?? null);
    return [
        'w' => 1, 'k' => $o ? 1 : 0,
        'until' => (int) $row['grace_until'],
        'oexp'  => $exp <= time() ? $exp : 0,
        'sq'    => $o['sq'] ?? [],
        'tl'    => (int) ($o['tl'] ?? 0),
        'ts'    => (string) ($o['ts'] ?? 'NO_RESET'),
        'hw'    => $o['hw'] ?? null,
        'ex'    => (string) ($o['ex'] ?? ''),
        'since' => (int) $row['since_ts'],
    ];
}
