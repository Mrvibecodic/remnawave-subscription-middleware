<?php
declare(strict_types=1);

// Клиент прислал запрос с телом: панель, страница подписки и вторая подписка получают GET без заголовков тела.
require __DIR__ . '/_boot.php';
require __DIR__ . '/_c1.php';

$log = $tt_root . '/data/headers.log';
$up  = t_serve($tt_root . '/tools', $tt_root . '/tools/tests/_mock_headers.php', ['HDR_LOG' => $log, 'PHP_CLI_SERVER_WORKERS' => '4']);
$A   = 'AbCdEfGhIjKlMnOp';
$B   = 'SubUserBBBBBBBB1';
t_settings(['sub_source' => 'panel', 'remnawave_url' => $up, 'remnawave_api_key' => 'test-token', 'subpage_external_url' => $up, 'geoip_auto' => '0', 'proxy_timeout' => '3', 'addsub_enabled' => '1', 'chan_enabled' => '1']);
set_setting('update_state', json_encode(['checked_at' => time()]));
addsub_ensure();
addsub_map_set($A, $up . '/api/sub/' . $B);
$mw = t_serve($tt_root, $tt_root . '/tools/tests/_router.php');

$ask = static function (string $method, string $path, array $h, ?string $body) use ($mw, $log, $tt_pdo): array {
    @unlink($log);
    $tt_pdo->exec('DELETE FROM addsub_cache');
    [$code, , $b] = t_http($method, $mw . $path, $h, $body);
    $up = [];
    foreach (@file($log) ?: [] as $l) { $r = json_decode($l, true); $up[$r['p']] = $r; }
    return [$code, $up, $b];
};
$extra = static fn(?array $r) => $r === null ? 'запрос не дошёл' : array_values(array_intersect(['content-length', 'transfer-encoding'], array_keys($r['h'])));
$json  = ['content-type' => 'application/json', 'x-hwid' => 'hw-1'];
$kinds = [
    'без тела'            => ['GET', $json, null],
    'Content-Length: 0'   => ['GET', $json + ['content-length' => '0'], null],
    'GET с телом'         => ['GET', $json, '{}'],
    'GET с телом chunked' => ['GET', $json + ['transfer-encoding' => 'chunked'], '{}'],
    'POST с телом'        => ['POST', $json, '{}'],
];
foreach (['0' => 'по очереди', '1' => 'параллельно'] as $par => $pn) {
    set_setting('addsub_parallel_fetch', (string) $par);
    foreach ($kinds as $n => [$m, $h, $body]) {
        [$code, $got] = $ask($m, '/' . $A, ['user-agent' => 'Happ/3.6.1'] + $h, $body);
        $main = $got['/api/sub/' . $A] ?? null;
        t_eq("подписка, {$pn}, {$n}: код", $code, 200);
        t_eq("подписка, {$pn}, {$n}: наверх GET без заголовков тела", [$main['m'] ?? null, $extra($main)], ['GET', []]);
        t_eq("подписка, {$pn}, {$n}: остальные заголовки на месте", [$main['h']['x-hwid'] ?? null, $main['h']['content-type'] ?? null], ['hw-1', 'application/json']);
        t_eq("вторая подписка, {$pn}, {$n}: без заголовков тела", $extra($got['/api/sub/' . $B] ?? null), []);
    }
}
foreach ($kinds as $n => [$m, $h, $body]) {
    [$code, $got] = $ask($m, '/' . $A, ['user-agent' => 'Mozilla/5.0 Safari/604.1'] + $h, $body);
    t_eq("страница подписки, {$n}", [$code, $extra($got['/' . $A] ?? null)], [200, []]);
}

if (extension_loaded('sodium')) {
    // Канал c1: заголовки берутся из конверта, тело внешнего запроса наверх не попадает.
    chan_index_add($A);
    foreach ($kinds as $n => [$m, $h, $body]) {
        [$path, $ctx] = c1_request($A, null, ['hwid' => 'hw-c1', 'ua' => 'Happ/3.6.1', 'acc' => '*/*']);
        [, $got, $b] = $ask($m, $path, $h, $body);
        $main = $got['/api/sub/' . $A] ?? null;
        t_eq("c1, {$n}: код внутри", c1_open($ctx, $b)['st'] ?? null, 200);
        t_eq("c1, {$n}: наверх заголовки из конверта", [$extra($main), $main['h']['x-hwid'] ?? null], [[], 'hw-c1']);
    }
}
t_done();
