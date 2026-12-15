<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }

// Тесты идут на копии кода во временном каталоге: config.php и база установки не трогаются.
// php tools/test.php [часть имени теста] [--keep] [-v]
// На MySQL/MariaDB: SUBMW_TEST_MYSQL='host=127.0.0.1;port=3306;name=submw_test;user=…;pass=…' — база очищается.

$src    = dirname(__DIR__);
$keep   = in_array('--keep', $argv, true);
$loud   = in_array('-v', $argv, true);
$filter = '';
foreach (array_slice($argv, 1) as $a) {
    if ($a !== '--keep' && $a !== '-v') $filter = $a;
}

$box = rtrim(sys_get_temp_dir(), '/\\') . '/submw-test-' . bin2hex(random_bytes(4));
$skip = ['.git', '.github', 'data', 'backups', '.backups', 'docs', 'go', 'config.php', 'install.json'];

function tt_copy(string $from, string $to, array $skip, bool $top = true): void
{
    if (!is_dir($to) && !mkdir($to, 0700, true)) throw new RuntimeException("не создать {$to}");
    foreach (scandir($from) ?: [] as $name) {
        if ($name === '.' || $name === '..') continue;
        if ($top && in_array($name, $skip, true)) continue;
        $a = $from . '/' . $name;
        $b = $to . '/' . $name;
        if (is_link($a)) continue;
        if (is_dir($a)) tt_copy($a, $b, $skip, false);
        elseif (!copy($a, $b)) throw new RuntimeException("не скопировать {$a}");
    }
}

function tt_rm(string $dir): void
{
    if (!is_dir($dir)) return;
    foreach (scandir($dir) ?: [] as $name) {
        if ($name === '.' || $name === '..') continue;
        $p = $dir . '/' . $name;
        if (is_dir($p) && !is_link($p)) tt_rm($p);
        else @unlink($p);
    }
    @rmdir($dir);
}

// Linux: setsid из util-linux запускает отдельную группу для каждого теста.
function tt_setsid(): ?string
{
    if (PHP_OS_FAMILY !== 'Linux' || !function_exists('posix_getpgid') || !function_exists('posix_kill')) return null;
    foreach (['/usr/bin/setsid', '/bin/setsid'] as $path) {
        if (is_executable($path)) return $path;
    }
    return null;
}

function tt_stop_timed_out($proc, int $pid, bool $session): bool
{
    // Отрицательный PID — вся группа. Не сигналим группе раннера:
    // сначала убеждаемся, что отдельная группа действительно создана.
    if ($session && $pid > 1 && @posix_getpgid($pid) === $pid && @posix_kill(-$pid, 15)) {
        $grace = hrtime(true) + 1000000000;
        do {
            usleep(50000);
            if (!@posix_kill(-$pid, 0)) return true;
        } while (hrtime(true) < $grace);
        if (@posix_kill(-$pid, 9) || !@posix_kill(-$pid, 0)) return true;
    }

    // На других системах или без setsid можно остановить только сам тест.
    if (proc_get_status($proc)['running']) {
        proc_terminate($proc);
        $grace = hrtime(true) + 1000000000;
        while (proc_get_status($proc)['running'] && hrtime(true) < $grace) usleep(50000);
        if (proc_get_status($proc)['running']) proc_terminate($proc, 9);
    }
    return false;
}

tt_copy($src, $box, $skip);
mkdir($box . '/data', 0700, true);
$db = "['driver' => 'sqlite', 'path' => __DIR__ . '/data/submw.sqlite']";
if ((string) getenv('SUBMW_TEST_MYSQL') !== '') {
    parse_str(str_replace(';', '&', (string) getenv('SUBMW_TEST_MYSQL')), $my);
    $db = var_export(['driver' => 'mysql', 'host' => (string) ($my['host'] ?? '127.0.0.1'), 'port' => (int) ($my['port'] ?? 3306), 'name' => (string) ($my['name'] ?? ''), 'user' => (string) ($my['user'] ?? ''), 'pass' => (string) ($my['pass'] ?? '')], true);
}
file_put_contents($box . '/config.php', "<?php\nreturn ['installed' => true, 'db' => {$db}, 'admin_user' => 'admin', 'admin_pass_hash' => password_hash('test', PASSWORD_DEFAULT)];\n");

$tests = [];
foreach (glob($src . '/tools/tests/t_*.php') ?: [] as $f) $tests[] = 'tools/tests/' . basename($f);
if (extension_loaded('sodium')) {
    $tests[] = 'tools/chan_selftest.php';
    $tests[] = 'tools/app_selftest.php';
}
sort($tests);
if ($filter !== '') $tests = array_values(array_filter($tests, static fn($t) => strpos($t, $filter) !== false));

echo 'PHP ' . PHP_VERSION . ((string) getenv('SUBMW_TEST_MYSQL') !== '' ? ', MySQL' : ', SQLite') . ', каталог ' . $box . "\n";
$bad = [];
$t0  = microtime(true);
$ran = 0;
$setsid = tt_setsid();
foreach ($tests as $t) {
    $ran++;
    echo "старт  {$t}\n";
    fflush(STDOUT);
    $env = getenv();
    $env['SUBMW_TEST_BOX'] = $box;
    unset($env['SUBMW_DOCKER']);
    // Временные файлы вместо двух последовательно читаемых pipe: stderr не заблокирует stdout.
    $stdout = tmpfile();
    $stderr = tmpfile();
    if ($stdout === false || $stderr === false) throw new RuntimeException('Не создать файлы вывода теста');
    $cmd = [PHP_BINARY, '-d', 'display_errors=stderr', '-d', 'error_reporting=-1', $box . '/' . $t];
    if ($setsid !== null) array_unshift($cmd, $setsid, '--');
    $proc = proc_open($cmd, [1 => $stdout, 2 => $stderr], $pipes, $box, $env);
    if (!is_resource($proc)) {
        fclose($stdout);
        fclose($stderr);
        $bad[] = $t;
        echo "ПРОВАЛ {$t}: не запустился\n";
        continue;
    }
    $deadline = hrtime(true) + 180 * 1000000000;
    $timedOut = false;
    while (($status = proc_get_status($proc))['running']) {
        if (hrtime(true) >= $deadline) {
            $timedOut = true;
            if (!tt_stop_timed_out($proc, (int) $status['pid'], $setsid !== null)) {
                echo "Группа теста недоступна: завершение дочерних процессов не гарантировано.\n";
            }
            break;
        }
        usleep(100000);
    }
    $closed = proc_close($proc);
    $code = $timedOut ? 124 : ($status['exitcode'] >= 0 ? $status['exitcode'] : $closed);
    rewind($stdout);
    rewind($stderr);
    $out = stream_get_contents($stdout);
    $err = stream_get_contents($stderr);
    fclose($stdout);
    fclose($stderr);
    $ok = !$timedOut && $code === 0 && trim($err) === '';
    echo ($ok ? 'ок     ' : 'ПРОВАЛ ') . $t . ($timedOut ? ' (таймаут 180 с)' : '') . "\n";
    if (!$ok) {
        $bad[] = $t;
        foreach (explode("\n", rtrim($out . "\n" . $err)) as $line) {
            if ($line !== '') echo '       ' . $line . "\n";
        }
    } elseif ($loud) {
        echo rtrim($out) . "\n";
    }
    // После принудительной остановки дочерние серверы могут ещё держать тестовую БД.
    // Не продолжаем на потенциально повреждённом стенде и явно считаем непройденные тесты.
    if ($timedOut) {
        echo "Прогон остановлен после таймаута; оставшиеся тесты не запускались.\n";
        break;
    }
}
if ($ran < count($tests)) {
    echo 'Не запущено: ' . (count($tests) - $ran) . "\n";
}

if ($keep) echo "Каталог оставлен: {$box}\n";
else tt_rm($box);

printf("\nТестов: %d, запущено: %d, провалов: %d, %.1f с\n", count($tests), $ran, count($bad), microtime(true) - $t0);
exit($bad ? 1 : 0);
