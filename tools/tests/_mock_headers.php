<?php
// Мок для t_bodyhdrs: пишет пришедшие заголовки в HDR_LOG. На заявленное, но не пришедшее тело php -S не отвечает.
if (PHP_SAPI !== 'cli-server') { http_response_code(404); exit; }
$path = (string) parse_url((string) ($_SERVER['REQUEST_URI'] ?? '/'), PHP_URL_PATH);
$h = array_change_key_case(getallheaders());
file_put_contents((string) getenv('HDR_LOG'), json_encode(['m' => $_SERVER['REQUEST_METHOD'], 'p' => $path, 'h' => $h]) . "\n", FILE_APPEND | LOCK_EX);
if (strpos($path, '/api/sub/') === 0) {
    header('content-type: text/plain; charset=utf-8');
    echo base64_encode('vless://11111111-2222-4333-8444-555555555550@n0.example.net:443?type=tcp#n0');
} elseif (strpos($path, '/api/') === 0) {
    http_response_code(404);
    header('content-type: application/json');
    echo '{"message":"Not found"}';
} else {
    header('content-type: text/html; charset=utf-8');
    echo '<html><body>page</body></html>';
}
