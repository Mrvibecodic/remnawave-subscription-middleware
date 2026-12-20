<?php

// Снимок от посетителя собирается заново из частей, нужных для показа: таблиц, кадра и проходов.
// Метаданные (место съёмки, модель телефона), комментарии и всё после конца снимка отбрасываются,
// непривычное устройство файла — отказ. GD не нужен: его нет в образе и на многих хостингах.

const JPEG_MAX_BYTES  = 1572864;
const JPEG_MAX_SIDE   = 4096;
const JPEG_MAX_PIXELS = 9000000;
const JPEG_MAX_SCANS  = 20;
const JPEG_MAX_PARTS  = 400;

// ['bytes' => очищенный снимок, 'w' => ширина, 'h' => высота] или null.
function jpeg_clean($src) {
    if (!is_string($src) || strlen($src) > JPEG_MAX_BYTES || strncmp($src, "\xFF\xD8", 2) !== 0) return null;
    $out   = "\xFF\xD8";
    $pos   = 2;
    $size  = null;
    $scans = 0;
    for ($n = 0; $n < JPEG_MAX_PARTS; $n++) {
        $part = jpeg_next($src, $pos);
        if ($part === null) return null;
        [$marker, $data] = $part;
        switch ($marker) {
            case 0xD9:
                return $scans ? ['bytes' => $out . "\xFF\xD9", 'w' => $size[0], 'h' => $size[1]] : null;
            case 0xC0: case 0xC1: case 0xC2:
                if ($size || !($size = jpeg_size($data))) return null;
                break;
            case 0xDA:
                if (!$size || ++$scans > JPEG_MAX_SCANS || !jpeg_scan_ok($data)) return null;
                break;
            case 0xDB:
                if (!jpeg_quant_ok($data)) return null;
                break;
            case 0xC4:
                if (!jpeg_huffman_ok($data)) return null;
                break;
            case 0xDD:
                if (strlen($data) !== 2) return null;
                break;
            case 0xE0:
                if (strncmp($data, "JFIF\0", 5) !== 0 || strlen($data) < 14) continue 2;
                $data = substr($data, 0, 12) . "\0\0";
                break;
            case 0xEE:
                if (strncmp($data, 'Adobe', 5) !== 0 || strlen($data) !== 12) continue 2;
                break;
            default:
                if ($marker === 0xFE || ($marker > 0xE0 && $marker <= 0xEF)) continue 2;
                return null;
        }
        $out .= "\xFF" . chr($marker) . pack('n', strlen($data) + 2) . $data;
        if ($marker === 0xDA) {
            $end = jpeg_scan_end($src, $pos);
            if ($end === null) return null;
            $out .= substr($src, $pos, $end - $pos);
            $pos = $end;
        }
    }
    return null;
}

// Следующая часть файла: [метка, данные]. У конца снимка данных нет.
function jpeg_next($src, &$pos) {
    $fill = strspn($src, "\xFF", $pos);
    if (!$fill || !isset($src[$pos + $fill])) return null;
    $marker = ord($src[$pos + $fill]);
    $pos += $fill + 1;
    if ($marker === 0xD9) return [$marker, ''];
    if (!isset($src[$pos + 1])) return null;
    $len = unpack('n', $src, $pos)[1];
    if ($len < 2 || $pos + $len > strlen($src)) return null;
    $data = substr($src, $pos + 2, $len - 2);
    $pos += $len;
    return [$marker, $data];
}

// Проход кончается на первом FF, за которым не 00 и не метка перезапуска.
function jpeg_scan_end($src, $pos) {
    while (($pos = strpos($src, "\xFF", $pos)) !== false && isset($src[$pos + 1])) {
        $next = ord($src[$pos + 1]);
        if ($next !== 0 && ($next < 0xD0 || $next > 0xD7)) return $pos;
        $pos += 2;
    }
    return null;
}

function jpeg_size($data) {
    if (strlen($data) < 6) return null;
    ['bits' => $bits, 'h' => $h, 'w' => $w, 'n' => $n] = unpack('Cbits/nh/nw/Cn', $data);
    if ($bits !== 8 || ($n !== 1 && $n !== 3) || strlen($data) !== 6 + 3 * $n) return null;
    if (!$w || !$h || max($w, $h) > JPEG_MAX_SIDE || $w * $h > JPEG_MAX_PIXELS) return null;
    for ($i = 0; $i < $n; $i++) {
        $sampling = ord($data[7 + 3 * $i]);
        foreach ([$sampling >> 4, $sampling & 15] as $f) if ($f < 1 || $f > 4) return null;
    }
    return [$w, $h];
}

function jpeg_scan_ok($data) {
    $n = $data === '' ? 0 : ord($data[0]);
    return $n >= 1 && $n <= 3 && strlen($data) === 4 + 2 * $n;
}

// Таблицы идут подряд, у каждой — байт с видом и номером, затем данные; лишних байт быть не должно.
function jpeg_quant_ok($data) {
    for ($i = 0, $len = strlen($data); $i < $len; $i += $head >> 4 ? 129 : 65) {
        $head = ord($data[$i]);
        if ($head >> 4 > 1 || ($head & 15) > 3) return false;
    }
    return $len && $i === $len;
}

function jpeg_huffman_ok($data) {
    for ($i = 0, $len = strlen($data); $i < $len; $i += 17 + $codes) {
        if ($i + 17 > $len) return false;
        $head  = ord($data[$i]);
        $codes = array_sum(unpack('C16', $data, $i + 1));
        if ($head >> 4 > 1 || ($head & 15) > 3 || $codes > 256) return false;
    }
    return $len && $i === $len;
}
