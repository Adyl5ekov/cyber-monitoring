<?php
declare(strict_types=1);
session_start();
header('Content-Type: text/html; charset=utf-8');

if (!isset($_SESSION['user'])) {
    header('Location: ../login.php');
    exit;
}

$sockPath = '/var/run/docker.sock';
$containers = null;
$note = '';

if (file_exists($sockPath)) {
    $fp = @stream_socket_client("unix://{$sockPath}", $errno, $errstr, 2.0);
    if ($fp) {
        fwrite($fp, "GET /containers/json?all=1 HTTP/1.1\r\nHost: localhost\r\nConnection: close\r\n\r\n");
        $raw = stream_get_contents($fp);
        fclose($fp);
        $parts = explode("\r\n\r\n", (string)$raw, 2);
        $body = $parts[1] ?? '';
        $decoded = json_decode($body, true);
        if (is_array($decoded)) {
            $containers = $decoded;
        } else {
            $note = 'Не удалось распарсить ответ Docker Engine API.';
        }
    } else {
        $note = "Нет доступа к {$sockPath}: {$errstr}";
    }
} else {
    $note = 'Сокет /var/run/docker.sock не проброшен в контейнер app.';
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>Контейнеры Docker — Кибер-Мониторинг</title>
    <style>
        body { font-family: system-ui, sans-serif; background: #0f172a; color: #e2e8f0; margin: 0; padding: 28px; }
        .wrap { max-width: 900px; margin: 0 auto; }
        a { color: #38bdf8; text-decoration: none; }
        .box { background: #1e293b; border: 1px solid #334155; border-radius: 12px; padding: 20px; margin-top: 16px; }
        table { width: 100%; border-collapse: collapse; font-size: 14px; }
        th, td { padding: 10px; border-bottom: 1px solid #334155; text-align: left; }
    </style>
</head>
<body>
<div class="wrap">
    <p><a href="dashboard.php">← Назад в панель</a> · <a href="api_tokens.php">API-токены</a> · <a href="network_probe.php">Сетевой зонд</a></p>
    <h1>Контейнеры Docker Engine</h1>
    <div class="box">
        <?php if ($containers === null): ?>
            <p><?= htmlspecialchars($note, ENT_QUOTES, 'UTF-8') ?></p>
        <?php else: ?>
            <table>
                <thead><tr><th>Имя</th><th>Образ</th><th>Состояние</th><th>Статус</th></tr></thead>
                <tbody>
                <?php foreach ($containers as $c): ?>
                    <?php $name = ltrim((string)($c['Names'][0] ?? ''), '/'); ?>
                    <tr>
                        <td><?= htmlspecialchars($name, ENT_QUOTES, 'UTF-8') ?></td>
                        <td><?= htmlspecialchars((string)($c['Image'] ?? ''), ENT_QUOTES, 'UTF-8') ?></td>
                        <td><?= htmlspecialchars((string)($c['State'] ?? ''), ENT_QUOTES, 'UTF-8') ?></td>
                        <td><?= htmlspecialchars((string)($c['Status'] ?? ''), ENT_QUOTES, 'UTF-8') ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </div>
</div>
</body>
</html>
