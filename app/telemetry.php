<?php
declare(strict_types=1);

function cm_cpu_percent(): float
{
    $sample = static function (): array {
        $lines = @file('/proc/stat', FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [];
        foreach ($lines as $line) {
            if (str_starts_with($line, 'cpu ')) {
                $parts = preg_split('/\s+/', trim($line)) ?: [];
                $vals = array_map('floatval', array_slice($parts, 1));
                $idle = ($vals[3] ?? 0.0) + ($vals[4] ?? 0.0);
                return [$idle, array_sum($vals)];
            }
        }
        return [0.0, 1.0];
    };

    $a = $sample();
    usleep(90000);
    $b = $sample();
    $dTotal = max(1e-6, $b[1] - $a[1]);
    $pct = (1.0 - (($b[0] - $a[0]) / $dTotal)) * 100.0;
    return round(max(0.0, min(100.0, $pct)), 1);
}

function cm_memory_info(): array
{
    $map = [];
    foreach (@file('/proc/meminfo', FILE_IGNORE_NEW_LINES) ?: [] as $line) {
        if (preg_match('/^(\w+):\s+(\d+)/', $line, $m)) {
            $map[$m[1]] = (int)$m[2];
        }
    }
    $totalKb = max(1, $map['MemTotal'] ?? 1);
    $availKb = $map['MemAvailable'] ?? ($map['MemFree'] ?? 0);
    $usedKb = max(0, $totalKb - $availKb);

    return [
        'percent' => round(($usedKb / $totalKb) * 100, 1),
        'used_bytes' => $usedKb * 1024,
        'total_bytes' => $totalKb * 1024,
        'used_gb' => round($usedKb / 1048576, 1),
        'total_gb' => round($totalKb / 1048576, 1),
    ];
}

function cm_disk_info(string $path = '/'): array
{
    $total = max(1.0, (float)(@disk_total_space($path) ?: 1));
    $free = (float)(@disk_free_space($path) ?: 0);
    $used = max(0.0, $total - $free);

    return [
        'percent' => round(($used / $total) * 100, 1),
        'used_bytes' => (int)$used,
        'total_bytes' => (int)$total,
        'used_gb' => round($used / (1024 ** 3), 1),
        'total_gb' => round($total / (1024 ** 3), 1),
    ];
}

function cm_uptime_info(): array
{
    $raw = (string)@file_get_contents('/proc/uptime');
    $sec = max(0, (int)floor((float)(explode(' ', trim($raw))[0] ?? 0)));
    $days = intdiv($sec, 86400);
    $hours = intdiv($sec % 86400, 3600);
    $mins = intdiv($sec % 3600, 60);

    return [
        'seconds' => $sec,
        'formatted' => sprintf('%d д %02d ч %02d мин', $days, $hours, $mins),
    ];
}

function cm_process_count(): int
{
    $pids = glob('/proc/[0-9]*', GLOB_NOSORT) ?: [];
    return count($pids);
}

function cm_port_check(string $host, int $port, float $timeout = 0.25): bool
{
    $fp = @fsockopen($host, $port, $errno, $errstr, $timeout);
    if ($fp) {
        fclose($fp);
        return true;
    }
    return false;
}

function cm_log_event(string $message): void
{
    if (!isset($_SESSION['events']) || !is_array($_SESSION['events'])) {
        $_SESSION['events'] = [];
    }
    array_unshift($_SESSION['events'], [
        'time' => date('H:i:s'),
        'message' => $message,
    ]);
    $_SESSION['events'] = array_slice($_SESSION['events'], 0, 50);
}

function cm_collect_snapshot(string $actor): array
{
    $dbHost = getenv('DB_HOST') ?: 'db';
    $load = sys_getloadavg() ?: [0.0, 0.0, 0.0];
    $cpu = cm_cpu_percent();
    $mem = cm_memory_info();
    $disk = cm_disk_info('/');
    $uptime = cm_uptime_info();
    $httpOpen = cm_port_check('127.0.0.1', 80);
    $mysqlOpen = cm_port_check($dbHost, 3306);
    $powerOn = (bool)($_SESSION['power_on'] ?? true);

    return [
        'timestamp' => date(DATE_ATOM),
        'synced_at' => date('H:i:s'),
        'actor' => $actor,
        'power_on' => $powerOn,
        'host' => [
            'hostname' => gethostname() ?: 'WSL',
            'os' => 'Ubuntu 24.04.1 LTS',
            'kernel' => php_uname('r'),
            'arch' => php_uname('m'),
            'cpu_cores' => max(1, (int)shell_exec('nproc 2>/dev/null') ?: 1),
            'processes' => cm_process_count(),
            'uptime' => $uptime['formatted'],
            'uptime_seconds' => $uptime['seconds'],
            'loadavg' => [
                round((float)$load[0], 2),
                round((float)$load[1], 2),
                round((float)$load[2], 2),
            ],
        ],
        'services' => [
            'nginx' => ['running' => $httpOpen, 'version' => '1.28.3'],
            'php_fpm' => ['running' => true, 'version' => PHP_VERSION],
            'mysql' => ['running' => $mysqlOpen, 'host' => $dbHost, 'port' => 3306],
        ],
        'ports' => [
            'http_80' => $httpOpen,
            'mysql_3306' => $mysqlOpen,
        ],
        'metrics' => [
            'cpu_percent' => $cpu,
            'ram' => $mem,
            'disk' => $disk,
        ],
        'events' => $_SESSION['events'] ?? [],
    ];
}
