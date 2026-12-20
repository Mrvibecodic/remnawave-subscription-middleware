<?php
declare(strict_types=1);

// Мок панели с состоянием одного пользователя: php -S 127.0.0.1:<порт> tools/mock_grace.php
// MOCK_STATE — JSON: u — пользователь (sq — внутренние сквады), down — всё отвечает 502, fail — {"GET ref": код, "PATCH": код,
// "PATCH applied": код — запись принята, но ответ потерян}.

if (PHP_SAPI !== 'cli-server') { http_response_code(404); exit; }

$file = (string) getenv('MOCK_STATE');
$s = json_decode((string) file_get_contents($file), true);
$path = (string) parse_url((string) $_SERVER['REQUEST_URI'], PHP_URL_PATH);
$method = (string) $_SERVER['REQUEST_METHOD'];
$fail = (array) ($s['fail'] ?? []);
$out = static function (int $code, $data) { http_response_code($code); header('content-type: application/json'); echo json_encode($data, JSON_UNESCAPED_UNICODE); exit; };
if (!empty($s['down'])) $out(502, ['message' => 'Bad Gateway']);

$u = $s['u'] ?? null;
$view = static function (array $u) { $sq = $u['sq']; unset($u['sq']); return ['response' => $u + ['activeInternalSquads' => array_map(static fn($q) => ['uuid' => $q, 'name' => $q], $sq)]]; };
$none = ['message' => 'User not found', 'errorCode' => 'A063'];

if (preg_match('~^/api/users/by-short-uuid/(.+)$~', $path, $m)) is_array($u) && $u['shortUuid'] === $m[1] ? $out(200, $view($u)) : $out(404, $none);
if ($method === 'PATCH' && $path === '/api/users') {
    if (isset($fail['PATCH'])) $out((int) $fail['PATCH'], ['message' => 'fail']);
    $b = json_decode((string) file_get_contents('php://input'), true);
    if (!is_array($u) || (string) ($b['id'] ?? '') !== (string) $u['id']) $out(404, $none);
    foreach ($b as $k => $v) if ($k === 'activeInternalSquads') $u['sq'] = $v; elseif ($k !== 'id') $u[$k] = $v;
    $s['u'] = $u;
    file_put_contents($file . '.new', json_encode($s, JSON_UNESCAPED_UNICODE));
    rename($file . '.new', $file);
    if (isset($fail['PATCH applied'])) $out((int) $fail['PATCH applied'], ['message' => 'fail']);
    $out(200, $view($u));
}
if ($method === 'POST' && preg_match('~^/api/users/\d+/actions/reset-traffic$~', $path)) $out(200, $view($u));
if ($method === 'GET' && preg_match('~^/api/users/([^/]+)$~', $path, $m)) {
    if (isset($fail['GET ref'])) $out((int) $fail['GET ref'], ['message' => 'fail']);
    is_array($u) && (string) $u['id'] === $m[1] ? $out(200, $view($u)) : $out(404, $none);
}
$out(404, ['message' => 'Cannot ' . $method . ' ' . $path]);
