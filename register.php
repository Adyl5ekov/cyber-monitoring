<?php
session_start();
header('Content-Type: text/html; charset=utf-8');

if (isset($_SESSION['user'])) {
    header('Location: app/dashboard.php');
    exit;
}

$error = '';
$success = '';
$usernameInput = '';

function getDbConnection(): ?PDO
{
    $dbHost = getenv('DB_HOST') ?: 'db';
    $dbName = getenv('DB_NAME') ?: 'cyber_monitoring';
    $dbUser = getenv('DB_USER') ?: 'cyber_user';
    $dbPass = getenv('DB_PASSWORD') ?: '';

    if (!extension_loaded('pdo_mysql') || $dbPass === '') {
        return null;
    }

    $dsn = "mysql:host={$dbHost};dbname={$dbName};charset=utf8mb4";
    return new PDO($dsn, $dbUser, $dbPass, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $usernameInput = trim((string)($_POST['username'] ?? ''));
    $password = (string)($_POST['password'] ?? '');
    $passwordConfirm = (string)($_POST['password_confirm'] ?? '');

    if (!preg_match('/^[a-zA-Z0-9_.-]{3,32}$/', $usernameInput)) {
        $error = 'Логин: 3–32 символа (латиница, цифры, _, ., -).';
    } elseif (strlen($password) < 8) {
        $error = 'Пароль должен быть не короче 8 символов.';
    } elseif ($password !== $passwordConfirm) {
        $error = 'Пароли не совпадают.';
    } else {
        try {
            $pdo = getDbConnection();
            if (!$pdo) {
                $error = 'База данных не настроена (проверьте переменные DB_HOST, DB_NAME, DB_USER, DB_PASSWORD).';
            } else {
                $pdo->exec(
                    'CREATE TABLE IF NOT EXISTS users (
                        id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                        username VARCHAR(64) NOT NULL UNIQUE,
                        password_hash VARCHAR(255) NOT NULL,
                        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
                    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
                );

                $check = $pdo->prepare('SELECT id FROM users WHERE username = :username LIMIT 1');
                $check->execute(['username' => $usernameInput]);

                if ($check->fetch()) {
                    $error = 'Пользователь с таким логином уже существует.';
                } else {
                    $hash = password_hash($password, PASSWORD_DEFAULT);
                    $insert = $pdo->prepare('INSERT INTO users (username, password_hash) VALUES (:username, :hash)');
                    $insert->execute([
                        'username' => $usernameInput,
                        'hash' => $hash,
                    ]);

                    session_regenerate_id(true);
                    $_SESSION['user'] = $usernameInput;
                    header('Location: app/dashboard.php');
                    exit;
                }
            }
        } catch (Throwable $e) {
            $error = 'Ошибка при сохранении пользователя в MySQL.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Регистрация — CYBERMONITORING</title>
    <style>
        *, *::before, *::after { box-sizing: border-box; }
        body {
            margin: 0;
            min-height: 100vh;
            display: flex;
            flex-direction: column;
            font-family: system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif;
            background: radial-gradient(circle at 50% 15%, #122d4d 0%, #060d16 65%, #03070c 100%);
            color: #f8fafc;
        }
        .topbar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 18px 36px;
            border-bottom: 1px solid rgba(148, 163, 184, 0.28);
            background: rgba(4, 9, 15, 0.92);
        }
        .brand { font-weight: 800; letter-spacing: 0.08em; font-size: 16px; color: #ffffff; text-decoration: none; }
        .topbar-label { font-size: 14px; color: #e2e8f0; font-weight: 500; }
        .main { flex: 1; display: flex; align-items: center; justify-content: center; padding: 32px 16px; }
        .card {
            width: 100%;
            max-width: 450px;
            background: #0b1522;
            border: 1.5px solid #334e68;
            border-radius: 16px;
            padding: 36px 34px;
            box-shadow: 0 24px 60px rgba(0, 0, 0, 0.65);
        }
        .badge {
            display: inline-block;
            padding: 5px 12px;
            border-radius: 999px;
            background: #082f49;
            border: 1px solid #38bdf8;
            color: #7dd3fc;
            font-size: 11px;
            font-weight: 700;
            letter-spacing: 0.08em;
            text-transform: uppercase;
            margin-bottom: 18px;
        }
        h1 { margin: 0 0 8px; font-size: 30px; font-weight: 700; color: #ffffff; }
        .subtitle { margin: 0 0 24px; font-size: 14px; line-height: 1.5; color: #cbd5e1; }
        .alert {
            margin-bottom: 18px;
            padding: 12px 14px;
            border-radius: 10px;
            background: #3b0d14;
            border: 1.5px solid #f87171;
            color: #fee2e2;
            font-size: 14px;
            font-weight: 500;
        }
        .field { margin-bottom: 16px; }
        label { display: block; margin-bottom: 8px; font-size: 14px; font-weight: 600; color: #f1f5f9; }
        input {
            width: 100%;
            padding: 13px 15px;
            border-radius: 10px;
            border: 1.5px solid #475569;
            background: #040911;
            color: #ffffff;
            font-size: 15px;
            outline: none;
        }
        input::placeholder { color: #94a3b8; }
        input:focus { border-color: #38bdf8; box-shadow: 0 0 0 3px rgba(56, 189, 248, 0.3); }
        .btn-submit {
            width: 100%;
            margin-top: 8px;
            padding: 14px 18px;
            border: 1px solid #7dd3fc;
            border-radius: 10px;
            background: #0369a1;
            color: #ffffff;
            font-size: 15px;
            font-weight: 700;
            cursor: pointer;
        }
        .btn-submit:hover { background: #0284c7; }
        .links { display: flex; flex-direction: column; gap: 10px; margin-top: 22px; text-align: center; font-size: 14px; }
        .links a { color: #bae6fd; text-decoration: none; font-weight: 500; }
        .links a:hover { color: #ffffff; text-decoration: underline; }
    </style>
</head>
<body>
    <header class="topbar">
        <a class="brand" href="index.php">CYBERMONITORING</a>
        <span class="topbar-label">Регистрация</span>
    </header>

    <main class="main">
        <section class="card">
            <div class="badge">Новый оператор</div>
            <h1>Регистрация</h1>
            <p class="subtitle">Создайте учётную запись для входа в панель мониторинга.</p>

            <?php if ($error !== ''): ?>
                <div class="alert"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></div>
            <?php endif; ?>

            <form method="post" action="register.php" autocomplete="off">
                <div class="field">
                    <label for="username">Логин</label>
                    <input id="username" type="text" name="username" placeholder="например, operator_01" value="<?= htmlspecialchars($usernameInput, ENT_QUOTES, 'UTF-8') ?>" required>
                </div>
                <div class="field">
                    <label for="password">Пароль (от 8 символов)</label>
                    <input id="password" type="password" name="password" placeholder="Придумайте пароль" required>
                </div>
                <div class="field">
                    <label for="password_confirm">Повторите пароль</label>
                    <input id="password_confirm" type="password" name="password_confirm" placeholder="Повторите пароль" required>
                </div>
                <button class="btn-submit" type="submit">Создать аккаунт →</button>
            </form>

            <div class="links">
                <a href="login.php">Уже есть аккаунт? Войти</a>
                <a href="index.php">← Вернуться на главную</a>
            </div>
        </section>
    </main>
</body>
</html>
