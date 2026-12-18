<?php
session_start();
$tz = getenv('TZ') ?: 'Asia/Bishkek'; if (@date_default_timezone_set($tz) === false) { date_default_timezone_set('Asia/Bishkek'); }
header('Content-Type: text/html; charset=utf-8');

if (!isset($_SESSION['user'])) {
    header('Location: ../login.php');
    exit;
}

require_once __DIR__ . '/telemetry.php';

$actor = (string)$_SESSION['user'];
$user = htmlspecialchars($actor, ENT_QUOTES, 'UTF-8');
if (!isset($_SESSION['power_on'])) {
    $_SESSION['power_on'] = true;
}
if (empty($_SESSION['events'])) {
    cm_log_event("Сессия оператора {$actor} открыта.");
}

$action = (string)($_GET['action'] ?? '');

if ($action === 'telemetry') {
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(cm_collect_snapshot($actor), JSON_UNESCAPED_UNICODE);
    exit;
}

if ($action === 'power' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    header('Content-Type: application/json; charset=utf-8');
    $_SESSION['power_on'] = !((bool)($_SESSION['power_on'] ?? true));
    $state = $_SESSION['power_on'] ? 'включено' : 'переведено в режим ожидания';
    cm_log_event("Питание сервера {$state} администратором {$actor}.");
    echo json_encode([
        'power_on' => $_SESSION['power_on'],
        'events' => $_SESSION['events'],
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

if ($action === 'report') {
    $snap = cm_collect_snapshot($actor);
    cm_log_event("Сформирован JSON-отчёт администратором {$actor}.");
    header('Content-Type: application/json; charset=utf-8');
    header('Content-Disposition: attachment; filename="cyber-monitoring-report-' . date('Y-m-d_H-i-s') . '.json"');
    echo json_encode($snap, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
    exit;
}

if ($action === 'console' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    header('Content-Type: application/json; charset=utf-8');
    $cmd = strtolower(trim((string)($_POST['cmd'] ?? '')));
    $snap = cm_collect_snapshot($actor);

    if ($cmd === 'clear') {
        echo json_encode(['clear' => true]);
        exit;
    }

    $map = [
        'help' => 'Команды: help, status, uptime, ports, mem, disk, services, clear',
        'status' => sprintf(
            'ONLINE | CPU %.1f%% | RAM %.1f%% | Disk %.1f%% | Load %.2f %.2f %.2f',
            $snap['metrics']['cpu_percent'],
            $snap['metrics']['ram']['percent'],
            $snap['metrics']['disk']['percent'],
            $snap['host']['loadavg'][0],
            $snap['host']['loadavg'][1],
            $snap['host']['loadavg'][2]
        ),
        'uptime' => 'Uptime: ' . $snap['host']['uptime'],
        'ports' => 'HTTP 80: ' . ($snap['ports']['http_80'] ? 'Открыт' : 'Закрыт') . ' | MySQL 3306: ' . ($snap['ports']['mysql_3306'] ? 'Открыт' : 'Закрыт'),
        'mem' => sprintf('RAM: %.1f / %.1f ГБ (%.1f%%)', $snap['metrics']['ram']['used_gb'], $snap['metrics']['ram']['total_gb'], $snap['metrics']['ram']['percent']),
        'disk' => sprintf('Disk: %.1f / %.1f ГБ (%.1f%%)', $snap['metrics']['disk']['used_gb'], $snap['metrics']['disk']['total_gb'], $snap['metrics']['disk']['percent']),
        'services' => 'nginx: active | php8.5-fpm: active | mysql: ' . ($snap['services']['mysql']['running'] ? 'active' : 'check'),
    ];

    cm_log_event("Консоль: выполнена команда '{$cmd}'.");
    echo json_encode(['output' => $map[$cmd] ?? "Неизвестная команда: {$cmd}"], JSON_UNESCAPED_UNICODE);
    exit;
}

$snap = cm_collect_snapshot($actor);
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Кибер-Мониторинг — Контур управления</title>
    <style>
        *, *::before, *::after { box-sizing: border-box; }
        body { margin: 0; display: flex; min-height: 100vh; font-family: system-ui, -apple-system, sans-serif; background: #eef3f8; color: #0f172a; }
        aside { width: 235px; background: #0b1f38; color: #e2e8f0; display: flex; flex-direction: column; justify-content: space-between; padding: 18px 12px; flex-shrink: 0; }
        .brand { padding: 0 8px 14px; border-bottom: 1px solid rgba(255,255,255,.12); font-weight: 700; }
        .brand small { display: block; color: #94a3b8; font-weight: 400; font-size: 11px; margin-top: 2px; }
        .nav { display: flex; flex-direction: column; gap: 4px; margin-top: 14px; }
        .nav button { width: 100%; text-align: left; background: none; border: 0; color: #cbd5e1; padding: 9px 12px; border-radius: 7px; cursor: pointer; font-size: 13px; }
        .nav button.active, .nav button:hover { background: #1d4ed8; color: #fff; }
        .foot { font-size: 11px; color: #94a3b8; padding: 10px 8px 0; border-top: 1px solid rgba(255,255,255,.12); }
        .main { flex: 1; display: flex; flex-direction: column; min-width: 0; }
        header { background: #fff; border-bottom: 1px solid #dbe4ee; padding: 12px 22px; display: flex; justify-content: space-between; align-items: center; gap: 12px; flex-wrap: wrap; }
        .live { color: #15803d; font-weight: 700; font-size: 12px; background: #dcfce7; padding: 3px 9px; border-radius: 999px; }
        .content { padding: 18px 22px; display: flex; flex-direction: column; gap: 14px; }
        .panel-head { background: #fff; border: 1px solid #dbe4ee; border-radius: 10px; padding: 16px 20px; display: flex; justify-content: space-between; align-items: center; gap: 12px; flex-wrap: wrap; }
        .btn { padding: 8px 13px; border-radius: 7px; border: 1px solid #cbd5e1; background: #fff; color: #0f172a; font-size: 13px; font-weight: 600; cursor: pointer; text-decoration: none; }
        .btn-dark { background: #0f172a; color: #fff; border-color: #0f172a; }
        .services { display: grid; grid-template-columns: repeat(4, 1fr); gap: 12px; }
        .card { background: #fff; border: 1px solid #dbe4ee; border-radius: 10px; padding: 16px; }
        .pill { display: inline-block; font-size: 11px; font-weight: 700; padding: 2px 8px; border-radius: 999px; background: #dcfce7; color: #15803d; }
        .grid-main { display: grid; grid-template-columns: 1.6fr 1fr; gap: 12px; align-items: start; }
        .meters { display: grid; grid-template-columns: repeat(3, 1fr); gap: 10px; margin: 10px 0 12px; }
        .meter { border: 1px solid #e2e8f0; border-radius: 8px; padding: 10px; }
        .bar { height: 7px; background: #e2e8f0; border-radius: 999px; overflow: hidden; margin-top: 6px; }
        .bar > i { display: block; height: 100%; background: #1d4ed8; transition: width .35s ease; }
        canvas { width: 100%; height: 140px; border: 1px solid #e2e8f0; border-radius: 8px; background: #f8fafc; }
        table { width: 100%; border-collapse: collapse; font-size: 13px; }
        td { padding: 7px 2px; border-bottom: 1px solid #f1f5f9; }
        td:last-child { text-align: right; font-weight: 600; }
        .tab { display: none; }
        .tab.active { display: block; }
        .console-box { background: #0f172a; color: #e2e8f0; border-radius: 10px; padding: 16px; font-family: ui-monospace, monospace; }
        .console-out { min-height: 170px; white-space: pre-wrap; font-size: 13px; margin-bottom: 12px; }
        .console-row { display: flex; gap: 8px; }
        .console-row input { flex: 1; padding: 9px 12px; border-radius: 7px; border: 1px solid #334155; background: #1e293b; color: #fff; }
        .switch-row { display: flex; justify-content: space-between; align-items: center; padding: 12px 0; border-bottom: 1px solid #e2e8f0; }
        .ev-list { margin: 8px 0 0; padding: 0; list-style: none; font-size: 13px; }
        .ev-list li { padding: 6px 0; border-bottom: 1px solid #f1f5f9; }
        @media (max-width: 980px) { .services, .grid-main, .meters { grid-template-columns: 1fr; } }
    
        .standby-dim .card, .standby-dim .meter { opacity: .65; }
        .pill.standby { background: #fef3c7; color: #92400e; }
        .btn-standby { background: #fef3c7; border-color: #d97706; color: #92400e; }
</style>
</head>
<body>
<aside>
    <div>
        <div class="brand">Кибер-Мониторинг<small>Контур управления инфраструктурой</small></div>
        <div class="nav">
            <button class="active" data-tab="overview">Обзор контура</button>
            <button data-tab="telemetry">Телеметрия live</button>
            <button data-tab="services">Управление службами</button>
            <button data-tab="console">Веб-консоль</button>
            <button data-tab="passport">Паспорт узла</button>
            <button data-tab="logs">Журнал событий</button>
            <button data-tab="settings">Параметры</button>
        </div>
    </div>
    <div class="foot">Версия 1.0 · Учебный стенд<br>Web · PHP-FPM · MySQL</div>
</aside>

<div class="main">
    <header>
        <div><strong>Кибер-Мониторинг</strong> <small style="color:#64748b;">Штаб управления инфраструктурой сервера</small></div>
        <div style="display:flex;gap:12px;align-items:center;font-size:13px;">
            <span class="live">● LIVE 10s</span>
            <span id="clockStr"><?= date('d.m.Y, H:i:s') ?></span>
            <strong><?= $user ?></strong>
            <a class="btn" href="../logout.php">Выйти ↗</a>
        </div>
    </header>

    <div class="content<?= $snap['power_on'] ? '' : ' standby-dim' ?>" id="contentWrap">
        <div class="panel-head">
            <div>
                <div style="font-size:11px;color:#64748b;letter-spacing:.08em;">КОНТУР УПРАВЛЕНИЯ ИНФРАСТРУКТУРОЙ</div>
                <strong style="font-size:19px;" id="powerTitle"><?= $snap['power_on'] ? 'Сервер в сети' : 'Режим ожидания' ?> · Узел <?= htmlspecialchars($snap['host']['hostname'], ENT_QUOTES, 'UTF-8') ?></strong>
            </div>
            <div style="display:flex;gap:8px;align-items:center;">
                <button class="btn" id="powerBtn" type="button">Питание сервера: <?= $snap['power_on'] ? 'ON' : 'STANDBY' ?></button>
                <a class="btn btn-dark" href="?action=report">Экспорт JSON</a>
            </div>
        </div>

        <section class="tab active" id="tab-overview">
            <div class="services">
                <div class="card"><strong>Nginx</strong> <span class="pill">Работает</span><p style="font-size:12px;color:#64748b;margin-top:8px;">Веб-сервер 1.28.3</p></div>
                <div class="card"><strong>PHP-FPM</strong> <span class="pill">Работает</span><p style="font-size:12px;color:#64748b;margin-top:8px;">Пул обработчика <?= htmlspecialchars(PHP_VERSION, ENT_QUOTES, 'UTF-8') ?></p></div>
                <div class="card"><strong>MySQL</strong> <span class="pill"><?= $snap['services']['mysql']['running'] ? 'Online' : 'Локально' ?></span><p style="font-size:12px;color:#64748b;margin-top:8px;">База данных 8.4</p></div>
                <div class="card"><strong>Linux</strong> <span class="pill">Online</span><p style="font-size:12px;color:#64748b;margin-top:8px;">Ubuntu WSL / Docker</p></div>
            </div>

            <div class="grid-main" style="margin-top:12px;">
                <div class="card">
                    <strong>Ресурсы и нагрузка в реальном времени</strong>
                    <div class="meters">
                        <div class="meter"><div>CPU</div><strong id="cpuVal"><?= $snap['metrics']['cpu_percent'] ?>%</strong><div class="bar"><i id="cpuBar" style="width:<?= $snap['metrics']['cpu_percent'] ?>%"></i></div></div>
                        <div class="meter"><div>Память (RAM)</div><strong id="ramVal"><?= $snap['metrics']['ram']['percent'] ?>%</strong><div class="bar"><i id="ramBar" style="width:<?= $snap['metrics']['ram']['percent'] ?>%"></i></div></div>
                        <div class="meter"><div>Диск (/)</div><strong id="diskVal"><?= $snap['metrics']['disk']['percent'] ?>%</strong><div class="bar"><i id="diskBar" style="width:<?= $snap['metrics']['disk']['percent'] ?>%"></i></div></div>
                    </div>
                    <canvas id="telemetryChart" width="760" height="140"></canvas>
                    <small style="color:#64748b;display:block;margin-top:8px;" id="syncNote">Синхронизировано: <?= htmlspecialchars($snap['synced_at'], ENT_QUOTES, 'UTF-8') ?></small>
                </div>

                <div style="display:flex;flex-direction:column;gap:12px;">
                    <div class="card">
                        <strong>Параметры вычислительного узла</strong>
                        <table>
                            <tr><td>ОС</td><td><?= htmlspecialchars($snap['host']['os'], ENT_QUOTES, 'UTF-8') ?></td></tr>
                            <tr><td>Ядро</td><td><?= htmlspecialchars($snap['host']['kernel'], ENT_QUOTES, 'UTF-8') ?></td></tr>
                            <tr><td>Load Average</td><td id="loadVal"><?= implode(' / ', $snap['host']['loadavg']) ?></td></tr>
                            <tr><td>Процессы</td><td id="procVal"><?= $snap['host']['processes'] ?></td></tr>
                            <tr><td>Uptime</td><td id="uptimeVal"><?= htmlspecialchars($snap['host']['uptime'], ENT_QUOTES, 'UTF-8') ?></td></tr>
                        </table>
                    </div>
                    <div class="card">
                        <strong>Оперативный журнал</strong>
                        <ul class="ev-list" id="miniEvents">
                            <?php foreach (array_slice($snap['events'], 0, 4) as $ev): ?>
                                <li><strong><?= htmlspecialchars($ev['time'], ENT_QUOTES, 'UTF-8') ?></strong> <?= htmlspecialchars($ev['message'], ENT_QUOTES, 'UTF-8') ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                </div>
            </div>
        </section>

        <section class="tab" id="tab-telemetry">
            <div class="card">
                <strong>Телеметрия live</strong>
                <p id="liveSummary" style="color:#64748b;font-size:13px;">CPU: <?= $snap['metrics']['cpu_percent'] ?>% · RAM: <?= $snap['metrics']['ram']['used_gb'] ?> / <?= $snap['metrics']['ram']['total_gb'] ?> ГБ · Disk: <?= $snap['metrics']['disk']['used_gb'] ?> / <?= $snap['metrics']['disk']['total_gb'] ?> ГБ</p>
            </div>
        </section>

        <section class="tab" id="tab-services">
            <div class="card">
                <strong>Управление службами стека</strong>
                <div class="switch-row"><div><strong>Nginx</strong><br><small>Веб-сервер 1.28.3</small></div><span class="pill">Работает</span></div>
                <div class="switch-row"><div><strong>PHP-FPM</strong><br><small>PHP <?= htmlspecialchars(PHP_VERSION, ENT_QUOTES, 'UTF-8') ?></small></div><span class="pill">Работает</span></div>
                <div class="switch-row"><div><strong>MySQL</strong><br><small>Порт 3306</small></div><span class="pill"><?= $snap['services']['mysql']['running'] ? 'Online' : 'Проверка' ?></span></div>
            </div>
        </section>

        <section class="tab" id="tab-console">
            <div class="console-box">
                <div class="console-out" id="consoleOut">root@cyber-monitoring:~# help
Команды: help, status, uptime, ports, mem, disk, services, clear</div>
                <form class="console-row" id="consoleForm">
                    <input id="consoleInput" type="text" placeholder="Введите команду, например: status">
                    <button class="btn btn-dark" type="submit">Выполнить</button>
                </form>
            </div>
        </section>

        <section class="tab" id="tab-passport">
            <div class="card">
                <strong>Системная спецификация узла</strong>
                <table>
                    <tr><td>Hostname</td><td><?= htmlspecialchars($snap['host']['hostname'], ENT_QUOTES, 'UTF-8') ?></td></tr>
                    <tr><td>ОС</td><td><?= htmlspecialchars($snap['host']['os'], ENT_QUOTES, 'UTF-8') ?></td></tr>
                    <tr><td>Ядро</td><td><?= htmlspecialchars($snap['host']['kernel'], ENT_QUOTES, 'UTF-8') ?></td></tr>
                    <tr><td>Архитектура</td><td><?= htmlspecialchars($snap['host']['arch'], ENT_QUOTES, 'UTF-8') ?></td></tr>
                    <tr><td>Ядер CPU</td><td><?= $snap['host']['cpu_cores'] ?></td></tr>
                    <tr><td>Процессов</td><td><?= $snap['host']['processes'] ?></td></tr>
                </table>
            </div>
        </section>

        <section class="tab" id="tab-logs">
            <div class="card">
                <strong>Журнал проверок и инцидентов</strong>
                <ul class="ev-list" id="fullEvents">
                    <?php foreach ($snap['events'] as $ev): ?>
                        <li><strong><?= htmlspecialchars($ev['time'], ENT_QUOTES, 'UTF-8') ?></strong> <?= htmlspecialchars($ev['message'], ENT_QUOTES, 'UTF-8') ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        </section>

        <section class="tab" id="tab-settings">
            <div class="card">
                <strong>Параметры наблюдаемости</strong>
                <label style="display:flex;gap:8px;align-items:center;margin-top:10px;font-size:14px;">
                    <input type="checkbox" id="autoPoll" checked> Автоматический опрос телеметрии каждые 10 секунд
                </label>
            </div>
        </section>
    </div>
</div>

<script>
const buttons = document.querySelectorAll('.nav button');
const tabs = document.querySelectorAll('.tab');
buttons.forEach(btn => btn.addEventListener('click', () => {
    buttons.forEach(b => b.classList.remove('active'));
    tabs.forEach(t => t.classList.remove('active'));
    btn.classList.add('active');
    document.getElementById('tab-' + btn.dataset.tab).classList.add('active');
}));

const cpuHist = [<?= $snap['metrics']['cpu_percent'] ?>];
const ramHist = [<?= $snap['metrics']['ram']['percent'] ?>];
const canvas = document.getElementById('telemetryChart');
const ctx = canvas.getContext('2d');

function drawChart() {
    const w = canvas.width, h = canvas.height;
    ctx.clearRect(0, 0, w, h);
    const drawSeries = (arr, color) => {
        if (arr.length < 2) return;
        ctx.beginPath();
        ctx.strokeStyle = color;
        ctx.lineWidth = 2;
        arr.forEach((v, i) => {
            const x = (i / Math.max(1, arr.length - 1)) * (w - 24) + 12;
            const y = h - 14 - (Math.min(100, Math.max(0, v)) / 100) * (h - 28);
            if (i === 0) ctx.moveTo(x, y); else ctx.lineTo(x, y);
        });
        ctx.stroke();
    };
    drawSeries(cpuHist, '#1d4ed8');
    drawSeries(ramHist, '#0d9488');
}
drawChart();

function renderEvents(events) {
    const html = (events || []).map(e => `<li><strong>${e.time}</strong> ${e.message}</li>`).join('');
    document.getElementById('fullEvents').innerHTML = html;
    document.getElementById('miniEvents').innerHTML = (events || []).slice(0, 4).map(e => `<li><strong>${e.time}</strong> ${e.message}</li>`).join('');
}

async function pollTelemetry() {
    const res = await fetch('?action=telemetry');
    const d = await res.json();
    const cpu = d.metrics.cpu_percent, ram = d.metrics.ram.percent, disk = d.metrics.disk.percent;
    document.getElementById('cpuVal').textContent = cpu + '%';
    document.getElementById('ramVal').textContent = ram + '%';
    document.getElementById('diskVal').textContent = disk + '%';
    document.getElementById('cpuBar').style.width = cpu + '%';
    document.getElementById('ramBar').style.width = ram + '%';
    document.getElementById('diskBar').style.width = disk + '%';
    document.getElementById('loadVal').textContent = d.host.loadavg.join(' / ');
    document.getElementById('procVal').textContent = d.host.processes;
    document.getElementById('uptimeVal').textContent = d.host.uptime;
    document.getElementById('syncNote').textContent = 'Синхронизировано: ' + d.synced_at;
    document.getElementById('liveSummary').textContent = `CPU: ${cpu}% · RAM: ${d.metrics.ram.used_gb} / ${d.metrics.ram.total_gb} ГБ · Disk: ${d.metrics.disk.used_gb} / ${d.metrics.disk.total_gb} ГБ`;
    cpuHist.push(cpu); ramHist.push(ram);
    if (cpuHist.length > 30) cpuHist.shift();
    if (ramHist.length > 30) ramHist.shift();
    drawChart();
    renderEvents(d.events);
}


const hostName = <?= json_encode($snap['host']['hostname'], JSON_UNESCAPED_UNICODE) ?>;
let isPowerOn = <?= $snap['power_on'] ? 'true' : 'false' ?>;

function applyPowerState(on) {
    isPowerOn = Boolean(on);
    const btn = document.getElementById('powerBtn');
    const title = document.getElementById('powerTitle');
    const wrap = document.getElementById('contentWrap');
    if (btn) {
        btn.textContent = 'Питание сервера: ' + (isPowerOn ? 'ON' : 'STANDBY');
        btn.classList.toggle('btn-standby', !isPowerOn);
    }
    if (wrap) wrap.classList.toggle('standby-dim', !isPowerOn);
    if (title) {
        title.textContent = (isPowerOn ? 'Сервер в сети' : 'Режим ожидания (STANDBY)') + ' · Узел ' + hostName;
    }
    document.querySelectorAll('#tab-overview .services .pill, #tab-services .pill').forEach(pill => {
        if (!pill.dataset.origText) pill.dataset.origText = pill.textContent;
        if (isPowerOn) {
            pill.textContent = pill.dataset.origText;
            pill.classList.remove('standby');
        } else {
            pill.textContent = 'Standby';
            pill.classList.add('standby');
        }
    });
}

applyPowerState(isPowerOn);

document.getElementById('powerBtn').addEventListener('click', async () => {
    const res = await fetch('?action=power', { method: 'POST' });
    const d = await res.json();
    applyPowerState(d.power_on);
    if (typeof renderEvents === 'function') renderEvents(d.events);
});
    const d = await res.json();
    e.target.textContent = 'Питание сервера: ' + (d.power_on ? 'ON' : 'STANDBY');
    renderEvents(d.events);
});

const consoleOut = document.getElementById('consoleOut');
document.getElementById('consoleForm').addEventListener('submit', async (e) => {
    e.preventDefault();
    const input = document.getElementById('consoleInput');
    const cmd = input.value.trim();
    if (!cmd) return;
    const res = await fetch('?action=console', { method: 'POST', body: new URLSearchParams({ cmd }) });
    const d = await res.json();
    if (d.clear) { consoleOut.textContent = ''; input.value = ''; return; }
    consoleOut.textContent += `\nroot@cyber-monitoring:~# ${cmd}\n${d.output}`;
    input.value = '';
    consoleOut.scrollTop = consoleOut.scrollHeight;
});

setInterval(() => {
    if (document.getElementById('autoPoll')?.checked) pollTelemetry().catch(() => {});
}, 10000);
</script>
</body>
</html>
