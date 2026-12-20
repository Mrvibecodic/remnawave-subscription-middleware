<?php
declare(strict_types=1);

// Оверрайды: блокировка видна и снимается из админки, сколько бы ни было отметок об истечении; длинные значения не роняют запись.
require __DIR__ . '/_boot.php';

t_settings(['geoip_auto' => '0', 'sub_source' => 'panel', 'remnawave_url' => '', 'remnawave_api_key' => '']);
set_setting('update_state', json_encode(['checked_at' => time()]));
$mw = t_serve($tt_root, $tt_root . '/tools/tests/_router.php');
$jar = t_admin_login($mw);
$page = static fn(string $tab = 'overrides') => t_http('GET', $mw . '/admin/index.php?tab=' . $tab, [], null, $jar)[2];
$post = static function (array $f) use ($mw, $jar, $page) {
    preg_match('~name="csrf" value="([0-9a-f]+)"~', $page(), $m);
    return t_http('POST', $mw . '/admin/index.php', ['content-type' => 'application/x-www-form-urlencoded'], http_build_query($f + ['csrf' => $m[1] ?? '']), $jar)[0];
};

upsert_override('shortuuid', 'OldBlocked', 'blocked', 'manual', 'vasya', 'старая');
upsert_override('shortuuid', 'OldManual', 'expired', 'manual', null, 'вручную');
$tt_pdo->exec("UPDATE overrides SET updated_at = '2026-01-01 00:00:00'");
$tt_pdo->beginTransaction();
for ($i = 0; $i < 520; $i++) upsert_override('shortuuid', 'Auto' . $i, 'expired', 'webhook', 'u' . $i, 'auto');
$tt_pdo->commit();

[$rows, $hidden] = overrides_list(500);
t_eq('все свои и 500 отметок', [count($rows), $hidden, $rows[0]['reason'] === 'blocked' || $rows[1]['reason'] === 'blocked'], [502, 20, true]);
$h = $page();
t_ok('старая блокировка в списке', strpos($h, 'OldBlocked') !== false && strpos($h, 'OldManual') !== false);
t_ok('в заголовке — всего', strpos($h, 'Активные оверрайды (522)') !== false);
t_ok('сказано, сколько не показано', strpos($h, 'Ещё 20 старых отметок') !== false);
$id = (int) $tt_pdo->query("SELECT id FROM overrides WHERE match_value = 'OldBlocked'")->fetchColumn();
t_eq('снимается из админки', [$post(['action' => 'del_override', 'id' => $id]), find_override('shortuuid', 'OldBlocked')], [302, null]);

t_eq('длинная заметка', [$post(['action' => 'add_override', 'match_type' => 'shortuuid', 'match_value' => 'LongNote', 'reason' => 'blocked', 'note' => str_repeat('я', 300)]),
    mb_strlen((string) (find_override('shortuuid', 'LongNote')['note'] ?? ''))], [302, 255]);
t_eq('слишком длинное значение не записывается', [$post(['action' => 'add_override', 'match_type' => 'hwid', 'match_value' => str_repeat('h', 200), 'reason' => 'blocked', 'note' => '']),
    (int) $tt_pdo->query("SELECT COUNT(*) FROM overrides WHERE match_type = 'hwid'")->fetchColumn()], [302, 0]);
t_ok('и об этом сказано', strpos($page(), 'значение длиннее 191 символа') !== false);

t_done();
