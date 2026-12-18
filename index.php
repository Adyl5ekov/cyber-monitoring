<?php
session_start();
header('Content-Type: text/html; charset=utf-8');
$isLoggedIn = isset($_SESSION['user']);
$user = $isLoggedIn ? htmlspecialchars((string)$_SESSION['user'], ENT_QUOTES, 'UTF-8') : '';
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Кибер-Мониторинг</title>
    <style>
        :root { --navy: #0b2545; --blue: #134074; --bg: #f4f7fb; --card: #ffffff; --border: #dce4ee; --text: #162232; }
        * { box-sizing: border-box; }
        body { margin: 0; font-family: system-ui, -apple-system, sans-serif; background: var(--bg); color: var(--text); }
        .hero { background: linear-gradient(135deg, var(--navy), var(--blue)); color: #fff; padding: 24px 0 56px; }
        .wrap { max-width: 1120px; margin: 0 auto; padding: 0 20px; }
        nav { display: flex; justify-content: space-between; align-items: center; gap: 16px; flex-wrap: wrap; }
        .nav-links { display: flex; gap: 20px; flex-wrap: wrap; }
        a { color: inherit; text-decoration: none; }
        .btn { display: inline-block; padding: 10px 18px; border-radius: 6px; font-weight: 600; border: 1px solid rgba(255,255,255,.35); }
        .btn-primary { background: #1d6fd6; border-color: #1d6fd6; }
        .hero-grid { display: grid; grid-template-columns: 1.2fr 1fr; gap: 32px; align-items: center; margin-top: 36px; }
        h1 { margin: 0 0 12px; font-size: 40px; }
        .section { padding: 36px 0; }
        .grid-3 { display: grid; grid-template-columns: repeat(3, 1fr); gap: 16px; }
        .grid-5 { display: grid; grid-template-columns: repeat(5, 1fr); gap: 12px; align-items: center; text-align: center; }
        .card { background: var(--card); border: 1px solid var(--border); border-radius: 10px; padding: 18px; }
        .arch-about { display: grid; grid-template-columns: 2fr 1fr; gap: 16px; }
        .flow { display: flex; justify-content: space-between; align-items: center; gap: 8px; flex-wrap: wrap; margin-top: 14px; }
        .node { flex: 1; min-width: 90px; text-align: center; padding: 12px 8px; border: 1px solid var(--border); border-radius: 8px; background: #f9fbfe; font-weight: 600; }
        footer { background: var(--navy); color: #fff; padding: 20px 0; margin-top: 24px; }
        @media (max-width: 860px) { .hero-grid, .grid-3, .arch-about, .grid-5 { grid-template-columns: 1fr; } }
    </style>
</head>
<body>
<header class="hero">
    <div class="wrap">
        <nav>
            <strong>Кибер-Мониторинг</strong>
            <div class="nav-links">
                <a href="#top">Главная</a>
                <a href="#features">Возможности</a>
                <a href="#architecture">Архитектура</a>
                <a href="#about">О проекте</a>
            </div>
            <?php if ($isLoggedIn): ?>
                <div><span><?= $user ?></span> · <a class="btn" href="logout.php">Выйти</a></div>
            <?php else: ?>
                <a class="btn" href="login.php">Войти в систему</a>
            <?php endif; ?>
        </nav>
        <div class="hero-grid" id="top">
            <div>
                <h1>Кибер-Мониторинг</h1>
                <h2>Мониторинг и управление инфраструктурой Linux-сервера</h2>
                <p>Учебная система для контроля сервисов, анализа состояния сервера и выполнения DevOps-операций.</p>
                <div style="display:flex;gap:12px;margin-top:20px;flex-wrap:wrap;">
                    <a class="btn btn-primary" href="<?= $isLoggedIn ? 'app/dashboard.php' : 'login.php' ?>">
                        <?= $isLoggedIn ? 'Открыть панель' : 'Войти в систему' ?>
                    </a>
                    <a class="btn" href="#about">Подробнее</a>
                </div>
            </div>
            <div class="card" style="background:rgba(255,255,255,.08);border-color:rgba(255,255,255,.2);">
                <div><strong>PHP:</strong> <?= htmlspecialchars(PHP_VERSION, ENT_QUOTES, 'UTF-8') ?></div>
                <div><strong>Среда:</strong> Ubuntu WSL / Docker</div>
                <div><strong>Статус:</strong> <?= $isLoggedIn ? 'Сессия активна' : 'Ожидает вход' ?></div>
            </div>
        </div>
    </div>
</header>

<main class="wrap">
    <section class="section" id="features">
        <h2>Возможности системы</h2>
        <div class="grid-3">
            <div class="card"><h3>Мониторинг сервисов</h3><p>Контроль работы Nginx, PHP, MySQL и других компонентов.</p></div>
            <div class="card"><h3>Состояние сервера</h3><p>Загрузка CPU, RAM, Disk, время работы (Uptime).</p></div>
            <div class="card"><h3>Анализ журналов</h3><p>Просмотр и анализ системных логов.</p></div>
            <div class="card"><h3>Резервное копирование</h3><p>Создание и управление резервными копиями данных.</p></div>
            <div class="card"><h3>Контроль сервисов</h3><p>Управление Nginx, PHP-FPM, MySQL, SSH.</p></div>
            <div class="card"><h3>Мониторинг ресурсов</h3><p>Отслеживание нагрузки и производительности сервера.</p></div>
        </div>
    </section>

    <section class="section arch-about" id="architecture">
        <div class="card">
            <h2>Архитектура системы</h2>
            <div class="flow">
                <div class="node">Браузер</div><span>→</span>
                <div class="node">Nginx</div><span>→</span>
                <div class="node">PHP-FPM</div><span>→</span>
                <div class="node">PHP</div><span>→</span>
                <div class="node">MySQL</div>
            </div>
        </div>
        <div class="card" id="about">
            <h2>О проекте</h2>
            <p>«Кибер-Мониторинг» — учебный проект по дисциплине Linux и технологии DevOps. Проект демонстрирует полный цикл развёртывания, настройки и мониторинга инфраструктуры на базе Ubuntu Linux.</p>
        </div>
    </section>
</main>

<footer>
    <div class="wrap grid-5">
        <div><strong>Nginx</strong><br><small>Веб-сервер</small></div>
        <div><strong>PHP</strong><br><small>Сервер приложений</small></div>
        <div><strong>MySQL</strong><br><small>База данных</small></div>
        <div><strong>Ubuntu Linux</strong><br><small>Операционная система</small></div>
        <div><strong>DevOps</strong><br><small>Автоматизация и управление</small></div>
    </div>
</footer>
</body>
</html>
