<?php
header('Content-Type: text/html; charset=utf-8');
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>Кибер-Мониторинг</title>
</head>
<body>
    <h1>Кибер-Мониторинг</h1>
    <h2>PHP работает</h2>
    <p>Веб-сервер Nginx успешно передаёт PHP-код в PHP-FPM (версия PHP: <?= htmlspecialchars(PHP_VERSION, ENT_QUOTES, 'UTF-8') ?>).</p>
    <p>Практическая работа №6.</p>
</body>
</html>
