<?php
declare(strict_types=1);

require __DIR__ . '/_boot.php';

// Плитки лога запросов считают за сегодня, стрелки — против вчера к этому же времени.

// Окна «сегодня» привязаны к полуночи: у самой границы суток не стартуем.
$left = 86400 - (time() - reqlog_day_start());
if ($left < 30) sleep($left + 1);
if (time() - reqlog_day_start() < 10) sleep(10);
$now = time();
$ds  = reqlog_day_start();
$mid = intdiv($now - $ds, 2);
$cur = $ds + $mid;
$yd  = $ds - 86400 + $mid;

$at  = db_driver() === 'mysql' ? 'FROM_UNIXTIME(?)' : "datetime(?, 'unixepoch')";
$ins = db()->prepare("INSERT INTO request_log (ts, short_uuid, decision, hwid, is_app) VALUES ($at, ?, ?, ?, ?)");
$add = static function (int $ts, ?string $su, string $dec = 'normal', ?string $hw = null, int $app = 1) use ($ins): void { $ins->execute([$ts, $su, $dec, $hw, $app]); };
$ep  = sql_epoch('ts');

t_eq('пустой лог: сравнения за сутки нет', reqlog_overview()['prev_total'], null);
$st = reqlog_today_stats();
t_ok('пустой лог: сравнения за сегодня нет', $st['prev_users'] === null && $st['prev_devices'] === null);

$add($now - 3 * 86400, 'OldOldOldOldOld0', 'normal', 'hw-old');
$add($yd, 'UserAAAAAAAAAAA1', 'normal', 'hw-a');
$add($yd, 'UserBBBBBBBBBBB2', 'normal', 'hw-b');
$add($yd, 'UserCCCCCCCCCCC3', 'error');
$add($yd, null, 'browser', null, 0);
$add($cur, 'UserAAAAAAAAAAA1', 'normal', 'hw-a');
for ($i = 0; $i < 3; $i++) $add($ds - 10, 'UserDDDDDDDDDDD4', 'blocked');

$ov = reqlog_overview();
$st = reqlog_today_stats();
t_eq('запросы: только с полуночи', $ov['total'], 1);
t_eq('запросы: вчера к этому времени без браузеров и старых строк', $ov['prev_total'], 3);
t_eq('блокировки: только с полуночи', [$ov['blocked'], $ov['blocked_users']], [0, 0]);
t_eq('пик: час до полуночи с бо́льшим числом не берётся', [$ov['day_peak'], $ov['day_peak_h']], [1, $ds + intdiv($cur - $ds, 3600) * 3600]);
t_eq('сегодня: обновили подписку как раньше', $st['today_users'], 1);
t_eq('сегодня: вчера к этому времени без ошибок', $st['prev_users'], 2);
t_eq('сегодня: устройства и вчерашние устройства', [$st['today_devices'], $st['prev_devices']], [1, 2]);

$mw  = t_serve($tt_root, $tt_root . '/tools/tests/_router.php');
$jar = t_admin_login($mw);
[$c, , $p] = t_http('GET', $mw . '/admin/index.php?tab=reqlog', [], null, $jar);
t_ok('страница: открывается целиком', $c === 200 && strpos($p, '</html>') !== false, 'код ' . $c);
t_ok('страница: запросов меньше, чем вчера к этому времени — красная вниз', preg_match('~<span id="rlTrTotal"> <span class="kpi-tr down bad" data-tip="Вчера к этому времени: 3"><svg[^>]*><path d="M12 5v14"/>.*?</svg>67%</span></span>~', $p) === 1);
t_ok('страница: меньше, чем вчера к этому времени — красная вниз', preg_match('~<span id="rlTrUsers"> <span class="kpi-tr down bad" data-tip="Вчера к этому времени: 2"><svg[^>]*>.*?</svg>50%</span></span>~', $p) === 1 && strpos($p, '<span id="rlTrDev"> <span class="kpi-tr down bad" data-tip="Вчера к этому времени: 2">') !== false);
t_ok('страница: числа плиток на месте', strpos($p, '<span id="rlKpiTotal">1</span>') !== false && strpos($p, '<span id="rlKpiDev">1</span>') !== false && strpos($p, '<span id="rlKpiUsers">1</span>') !== false);
t_eq('страница: у блокировок стрелки нет', substr_count($p, 'class="kpi-tr '), 3);

$ajax = static function () use ($mw, $jar): array { [, , $b] = t_http('GET', $mw . '/admin/index.php?tab=reqlog&ajax=reqlog', [], null, $jar); return json_decode($b, true)['trend'] ?? []; };
for ($i = 0; $i < 5; $i++) $add($cur, 'UserBBBBBBBBBBB2', 'normal', 'hw-b2');
$tr = $ajax();
t_ok('автообновление: больше — зелёная вверх с процентом', preg_match('~^ <span class="kpi-tr up good" data-tip="Вчера к этому времени: 3"><svg[^>]*><path d="M12 19V5"/>.*?</svg>100%</span>$~', $tr['total'] ?? '') === 1);
t_ok('автообновление: столько же — серая с 0%', preg_match('~^ <span class="kpi-tr eq" data-tip="Вчера к этому времени: 2"><svg[^>]*>.*?</svg>0%</span>$~', $tr['users'] ?? '') === 1);

db()->exec("DELETE FROM request_log WHERE $ep >= " . ($ds - 86400) . " AND $ep < " . ($now - 86400));
$tr = $ajax();
t_ok('вчера ноль, сегодня есть — зелёная вверх без процента', preg_match('~^ <span class="kpi-tr up good ico" data-tip="Вчера к этому времени: 0"><svg[^>]*>.*?</svg></span>$~', $tr['dev'] ?? '') === 1);
db()->exec("DELETE FROM request_log WHERE $ep >= " . ($now - 86400));
$tr = $ajax();
t_ok('ноль и там, и там — серая без процента', preg_match('~^ <span class="kpi-tr eq ico" data-tip="Вчера к этому времени: 0"><svg[^>]*>.*?</svg></span>$~', $tr['total'] ?? '') === 1);

db()->exec("DELETE FROM request_log WHERE short_uuid = 'OldOldOldOldOld0'");
$add($cur, 'UserAAAAAAAAAAA1', 'normal', 'hw-a');
$tr = $ajax();
t_ok('лог короче прошлых суток (очистка, лимит хранения) — стрелок нет', ($tr['users'] ?? null) === '' && ($tr['dev'] ?? null) === '' && ($tr['total'] ?? null) === '');
[, , $p] = t_http('GET', $mw . '/admin/index.php?tab=reqlog', [], null, $jar);
t_ok('страница без стрелок: контейнеры пустые', strpos($p, '<span id="rlTrUsers"></span>') !== false && strpos($p, '<span id="rlTrTotal"></span>') !== false && strpos($p, 'class="kpi-tr ') === false);

t_done();
