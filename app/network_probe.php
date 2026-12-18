<?php
declare(strict_types=1);
session_start();
header('Content-Type: text/html; charset=utf-8');

if (!isset($_SESSION['user'])) {
    header('Location: ../login.php');
    exit;
}

require_once __DIR__ . '/db_audit.php';

$host = trim((string)($_POST['host'] ?? 'github.com'));
$port = (int)($_POST['port'] ?? 443);
$result = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!preg_match('/^[a-zA-Z0-9.-]{1,120}$/', $host) || $port < 1 || $port > 65535) {
        $result = ['ok' => false, 'error' => 'Некорректный хост или порт.'];
    } else {
        $t0 = microtime(true);
        $ctx = stream_context_create([
            'ssl' => ['capture_peer_cert' => true, 'verify_peer' => false, 'verify_peer_name' => false],
        ]);
        $transport = $port === 443 ? "tls://{$host}:{$port}" : "tcp://{$host}:{$port}";
        $fp = @stream_socket_client($transport, $errno, $errstr, 3.0, STREAM_CLIENT_CONNECT, $ctx);
        $rttMs = round((microtime(true) - $t0) * 1000, 1);

        if (!$fp) {
            $result = ['ok' => false, 'error' => "Ошибка {$errno}: {$errstr}", 'rtt_ms' => $rttMs];
        } else {
            $certExpiry = null;
            if ($port === 443) {
                $params = stream_context_get_params($fp);
                if (!empty($params['options']['ssl']['peer_certificate'])) {
                    $parsed = openssl_x509_parse($params['options']['ssl']['peer_certificate']);
                    if (!empty($parsed['validTo_time_t'])) {
                        $certExpiry = date('Y-m-d H:i:s', (int)$parsed['validTo_time_t']);
                    }
                }
            }
            fclose($fp);
            $result = ['ok' => true, 'rtt_ms' => $rttMs, 'tls_until' => $certExpiry];
            cm_audit((string)$_SESSION['user'], 'net_probe', "Зонд {$host}:{$port} ({$rttMs} ms)");
        }
    }
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>Сетевой зонд — Кибер-Мониторинг</title>
    <style>
        body { font-family: system-ui, sans-serif; background: #0f172a; color: #e2e8f0; margin: 0; padding: 28px; }
        .wrap { max-width: 720px; margin: 0 auto; }
        a { color: #38bdf8; text-decoration: none; }
        .box { background: #1e293b; border: 1px solid #334155; border-radius: 12px; padding: 20px; margin-top: 16px; }
        input, button { padding: 10px 14px; border-radius: 8px; border: 1px solid #475569; font-size: 14px; }
        input { background: #0f172a; color: #fff; }
        button { background: #0284c7; color: #fff; border: 0; cursor: pointer; font-weight: 600; }
    </style>
</head>
<body>
<div class="wrap">
    <p><a href="dashboard.php">← Назад в панель</a> · <a href="api_tokens.php">API-токены</a> · <a href="docker_inspect.php">Контейнеры</a></p>
    <h1>TCP / TLS зонд</h1>
    <form class="box" method="post">
        <input type="text" name="host" value="<?= htmlspecialchars($host, ENT_QUOTES, 'UTF-8') ?>" required>
        <input type="number" name="port" value="<?= $port ?>" min="1" max="65535" style="width:100px" required>
        <button type="submit">Проверить</button>
    </form>
    <?php if ($result !== null): ?>
        <div class="box">
            <?php if ($result['ok']): ?>
                <div>Доступен · RTT: <strong><?= $result['rtt_ms'] ?> мс</strong></div>
                <?php if (!empty($result['tls_until'])): ?>
                    <div>TLS действителен до: <strong><?= htmlspecialchars((string)$result['tls_until'], ENT_QUOTES, 'UTF-8') ?></strong></div>
                <?php endif; ?>
            <?php else: ?>
                <div style="color:#fca5a5"><?= htmlspecialchars((string)$result['error'], ENT_QUOTES, 'UTF-8') ?></div>
            <?php endif; ?>
        </div>
    <?php endif; ?>
</div>
</body>
</html>
