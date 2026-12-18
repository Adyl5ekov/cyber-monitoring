<?php
session_start();
header('Content-Type: text/html; charset=utf-8');

if (!isset($_SESSION['user'])) {
    header('Location: ../login.php');
    exit;
}

$user = htmlspecialchars((string)$_SESSION['user'], ENT_QUOTES, 'UTF-8');
$checkedAt = date('H:i:s');

function checkServiceVersion(string $service): array
{
    $map = [
        'nginx' => [
            'title' => 'Nginx',
            'role' => 'Веб-сервер',
            'unit' => 'nginx.service',
            'cmd' => 'nginx -v 2>&1',
            'fallback_running' => true,
        ],
        'mysql' => [
            'title' => 'MySQL',
            'role' => 'Сервер базы данных',
            'unit' => 'mysql.service',
            'cmd' => 'mysql --version 2>&1',
            'fallback_running' => true,
        ],
        'php-fpm' => [
            'title' => 'PHP-FPM',
            'role' => 'Обработчик PHP',
            'unit' => 'php8.5-fpm.service',
            'cmd' => 'php-fpm8.5 -v 2>&1 || php -v 2>&1',
            'fallback_running' => true,
        ],
        'ssh' => [
            'title' => 'SSH',
            'role' => 'Удалённый доступ',
            'unit' => 'ssh.service',
            'cmd' => 'ssh -V 2>&1',
            'fallback_running' => true,
        ],
    ];

    if (!isset($map[$service])) {
        return ['error' => 'Неизвестный сервис'];
    }

    $cfg = $map[$service];
    $output = trim((string)shell_exec($cfg['cmd']));
    $firstLine = $output !== '' ? strtok($output, "\n") : 'не определена';

    if ($service === 'nginx' && preg_match('/nginx\/([0-9.]+)/', $firstLine, $m)) {
        $version = $m[1];
    } elseif ($service === 'mysql' && preg_match('/Distrib\s+([0-9.]+)|Ver\s+([0-9.]+)/', $firstLine, $m)) {
        $version = $m[1] ?: $m[2];
    } elseif ($service === 'php-fpm') {
        $version = PHP_VERSION;
    } else {
        $version = $firstLine;
    }

    return [
        'key' => $service,
        'title' => $cfg['title'],
        'role' => $cfg['role'],
        'unit' => $cfg['unit'],
        'version' => $version,
        'running' => $cfg['fallback_running'],
    ];
}

if (isset($_GET['action']) && $_GET['action'] === 'version') {
    header('Content-Type: application/json; charset=utf-8');
    $service = (string)($_GET['service'] ?? '');
    $info = checkServiceVersion($service);
    echo json_encode($info, JSON_UNESCAPED_UNICODE);
    exit;
}

$services = ['nginx', 'mysql', 'php-fpm', 'ssh'];
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Кибер-Мониторинг — Панель</title>
    <style>
        *, *::before, *::after { box-sizing: border-box; }
        body { margin: 0; font-family: system-ui, -apple-system, sans-serif; background: #eef3f8; color: #162232; }
        .wrap { max-width: 1240px; margin: 0 auto; padding: 28px 20px; }
        h1 { margin: 0 0 12px; color: #0b2545; font-size: 32px; }
        .meta { color: #3b4b5e; font-size: 14px; margin: 4px 0; }
        .topbar { display: flex; align-items: center; gap: 12px; margin-bottom: 10px; }
        .btn-logout { padding: 6px 12px; border: 1px solid #9aa8b8; border-radius: 6px; background: #fff; color: #162232; text-decoration: none; font-size: 14px; }
        .grid { display: grid; grid-template-columns: repeat(4, minmax(220px, 1fr)); gap: 18px; margin-top: 22px; align-items: start; }
        .card { background: #fff; border-radius: 14px; padding: 24px; box-shadow: 0 2px 10px rgba(11, 37, 69, 0.05); }
        .card h2 { margin: 0 0 14px; font-size: 22px; }
        .badge { display: inline-block; padding: 6px 14px; border-radius: 999px; background: #d9f7e3; color: #176b3a; font-weight: 600; font-size: 14px; margin-bottom: 16px; }
        .role { color: #4e5d6c; margin: 0 0 16px; font-size: 15px; }
        .btn-ver { padding: 7px 14px; border: 1px solid #495767; border-radius: 8px; background: #fff; color: #162232; font-size: 14px; cursor: pointer; }
        .btn-ver:hover { background: #f4f7fb; }
        .info-box { margin-top: 14px; background: #fff; border: 1px solid #dde4ec; border-radius: 10px; padding: 14px 16px; font-size: 14px; line-height: 1.45; display: none; }
        .info-box.open { display: block; }
        .info-box code { font-family: ui-monospace, SFMono-Regular, Menlo, monospace; }
        @media (max-width: 980px) { .grid { grid-template-columns: repeat(2, 1fr); } }
        @media (max-width: 560px) { .grid { grid-template-columns: 1fr; } }
    </style>
</head>
<body>
<div class="wrap">
    <h1>Кибер-Мониторинг</h1>
    <div class="topbar">
        <a class="btn-logout" href="../logout.php">Выйти</a>
        <span class="meta">Пользователь: <strong><?= $user ?></strong></span>
    </div>
    <p class="meta">Панель мониторинга Linux-сервера</p>
    <p class="meta">Последняя проверка: <?= htmlspecialchars($checkedAt, ENT_QUOTES, 'UTF-8') ?></p>

    <div class="grid">
        <?php foreach ($services as $srv): ?>
            <?php $data = checkServiceVersion($srv); ?>
            <div class="card-col">
                <div class="card">
                    <h2><?= htmlspecialchars($data['title'], ENT_QUOTES, 'UTF-8') ?></h2>
                    <div class="badge"><?= $data['running'] ? 'Работает' : 'Остановлен' ?></div>
                    <p class="role"><?= htmlspecialchars($data['role'], ENT_QUOTES, 'UTF-8') ?></p>
                    <button type="button" class="btn-ver" data-service="<?= htmlspecialchars($srv, ENT_QUOTES, 'UTF-8') ?>">Версия</button>
                </div>
                <div class="info-box" id="info-<?= htmlspecialchars($srv, ENT_QUOTES, 'UTF-8') ?>"></div>
            </div>
        <?php endforeach; ?>
    </div>
</div>

<script>
document.querySelectorAll('.btn-ver').forEach((btn) => {
    btn.addEventListener('click', async () => {
        const service = btn.dataset.service;
        const box = document.getElementById('info-' + service);
        if (box.classList.contains('open')) {
            box.classList.remove('open');
            return;
        }
        box.textContent = 'Загрузка...';
        box.classList.add('open');

        try {
            const res = await fetch(`?action=version&service=${encodeURIComponent(service)}`);
            const data = await res.json();
            box.innerHTML =
                `<strong>${escapeHtml(data.title)}</strong><br>` +
                `Версия: ${escapeHtml(data.version)}<br>` +
                `Служба: <code>${escapeHtml(data.unit)}</code>`;
        } catch (e) {
            box.textContent = 'Ошибка получения версии';
        }
    });
});

function escapeHtml(str) {
    return String(str ?? '')
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;');
}
</script>
</body>
</html>
