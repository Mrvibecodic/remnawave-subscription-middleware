<?php

function detect_client_format() {
    $ua = strtolower($_SERVER['HTTP_USER_AGENT'] ?? '');
    $q  = strtolower($_SERVER['QUERY_STRING'] ?? '');
    if (preg_match('/clash|mihomo|meta|stash|flclash|clashx|verge|koala/', $ua) || strpos($q, 'clash') !== false) {
        return 'clash';
    }
    return 'base64';
}

function detect_body_format($body, $format) {
    $t = ltrim((string) $body);
    if ($t === '' || $t[0] === '<') return $format;
    if ($t[0] === '{' || $t[0] === '[') return 'base64';
    if (preg_match('/^(proxies|proxy-groups|proxy-providers|mixed-port|port|socks-port|allow-lan|mode|dns|rules)[ \t]*:(?!\/\/)/m', $t)) return 'clash';
    if ($format === 'clash' && preg_match('~^[A-Za-z0-9+/=\r\n]+$~', $t)) {
        $d = base64_decode($t, true);
        if (is_string($d) && strpos($d, '://') !== false) return 'base64';
    }
    return $format;
}

function build_override_body($reason, $format = 'base64') {
    if ($format === 'clash') return build_clash_body($reason);

    $lines = [];
    foreach (get_blocked_remarks() as $r) {
        $lines[] = 'vless://00000000-0000-0000-0000-000000000000@0.0.0.0:1?security=none&type=tcp&encryption=none&flow=#'
                 . rawurlencode($r);
    }
    return base64_encode(implode("\n", $lines));
}

function yaml_q($s) {
    return '"' . str_replace(['\\', '"'], ['\\\\', '\\"'], (string) $s) . '"';
}

// Значение строки YAML без кавычек и комментария.
function yaml_scalar($s) {
    $s = trim((string) $s);
    if ($s === '') return '';
    if ($s[0] === "'") {
        $e = strrpos($s, "'");
        return str_replace("''", "'", substr($s, 1, $e > 0 ? $e - 1 : strlen($s) - 1));
    }
    if ($s[0] === '"') {
        $e = strrpos($s, '"');
        $in = substr($s, 1, $e > 0 ? $e - 1 : strlen($s) - 1);
        // \xNN и \UNNNNNNNN есть только в YAML, остальное совпадает с JSON.
        $js = preg_replace_callback('~\\\\(?:x([0-9A-Fa-f]{2})|U([0-9A-Fa-f]{8})|.)~s', static function ($m) {
            if (($m[2] ?? '') !== '') return (string) mb_chr((int) hexdec($m[2]), 'UTF-8');
            return ($m[1] ?? '') !== '' ? '\u00' . $m[1] : $m[0];
        }, $in);
        $j = json_decode('"' . $js . '"');
        return is_string($j) ? $j : stripcslashes($in);
    }
    $c = strpos($s, ' #');
    return rtrim($c === false ? $s : substr($s, 0, $c));
}

// Список YAML, который начинается со строки $from под ключом с отступом $key_ind: отступ элементов (null — список пуст)
// и их границы [первая строка, строка за последней].
function yaml_list(array $lines, $from, $key_ind) {
    $ind = null; $cur = null; $items = [];
    for ($i = $from, $n = count($lines); $i < $n; $i++) {
        $ln = $lines[$i];
        if (trim($ln) === '' || preg_match('~^\s*#~', $ln)) continue;
        $x = strlen($ln) - strlen(ltrim($ln));
        $dash = (bool) preg_match('~^\s*-(\s|$)~', $ln);
        if ($ind === null) {
            if (!$dash || $x < $key_ind) break;
            $ind = $x;
        }
        if ($dash && $x === $ind) {
            if ($cur !== null) $items[] = $cur;
            $cur = [$i, $i + 1];
            continue;
        }
        if ($x <= $ind) break;
        $cur[1] = $i + 1;
    }
    if ($cur !== null) $items[] = $cur;
    return [$ind, $items];
}

function clash_unique($names) {
    $seen = []; $out = [];
    foreach ($names as $n) {
        $k = $n; $i = 0;
        while (isset($seen[$k])) { $i++; $k = $n . str_repeat("\u{200B}", $i); }
        $seen[$k] = true; $out[] = $k;
    }
    return $out;
}

function build_clash_body($reason) {
    $names = clash_unique(get_blocked_remarks());

    $out = [];
    foreach ($names as $n) {
        $out[] = '  - {name: ' . yaml_q($n) . ', type: ss, server: 127.0.0.1, port: 1, cipher: aes-128-gcm, password: "1", udp: false}';
    }

    $group = 'Информация';
    $grp = "proxy-groups:\n  - name: " . $group . "\n    type: select\n    proxies:\n";
    foreach ($names as $n) $grp .= '      - ' . yaml_q($n) . "\n";

    return "proxies:\n" . implode("\n", $out) . "\n" . $grp . "rules:\n  - MATCH," . $group . "\n";
}
