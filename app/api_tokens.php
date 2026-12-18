<?php
declare(strict_types=1);
session_start();
header('Content-Type: text/html; charset=utf-8');

if (!isset($_SESSION['user'])) {
    header('Location: ../login.php');
    exit;
}

require_once __DIR__ . '/db_audit.php';

$user = (string)$_SESSION['user'];
$pdo = cm_pdo();
$plainToken = null;
$message = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $pdo) {
    $op = (string)($_POST['op'] ?? '');

    if ($op === 'create') {
        $name = trim((string)($_POST['token_name'] ?? ''));
        if (!preg_match('/^[a-zA-Z0-9_-]{2,40}$/', $name)) {
            $error = 'Имя токена: 2–40 символов (латиница, цифры, _, -).';
        } else {
            $plainToken = 'cm_' . bin2hex(random_bytes(24));
            $hash = hash('sha256', $plainToken);
            $stmt = $pdo->prepare(
                'INSERT INTO api_tokens (username, token_name, token_hash) VALUES (:u, :n, :h)'
            );
            $stmt->execute(['u' => $user, 'n' => $name, 'h' => $hash]);
            cm_audit($user, 'token_create', "Создан токен {$name}");
            $message = 'Токен создан. Сохраните его сейчас — повторно он не отобразится.';
        }
    } elseif ($op === 'revoke') {
        $id = (int)($_POST['token_id'] ?? 0);
        if ($id > 0) {
            $stmt = $pdo->prepare(
                'UPDATE api_tokens SET revoked = 1 WHERE id = :id AND username = :u'
            );
            $stmt->execute(['id' => $id, 'u' => $user]);
            cm_audit($user, 'token_revoke', "Отозван токен #{$id}");
            $message = 'Токен отозван.';
        }
    }
}

$tokens = [];
if ($pdo) {
    try {
        $stmt = $pdo->prepare(
            'SELECT id, token_name, revoked, created_at, last_used_at FROM api_tokens WHERE username = :u ORDER BY id DESC'
        );
        $stmt->execute(['u' => $user]);
        $tokens = $stmt->fetchAll();
    } catch (Throwable) {
        $error = 'Таблица api_tokens ещё не применена (выполните migrations_v2.sql).';
    }
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>API-токены — Кибер-Мониторинг</title>
    <style>
        body { font-family: system-ui, sans-serif; background: #0f172a; color: #e2e8f0; margin: 0; padding: 28px; }
        .wrap { max-width: 860px; margin: 0 auto; }
        a { color: #38bdf8; text-decoration: none; }
        .box { background: #1e293b; border: 1px solid #334155; border-radius: 12px; padding: 20px; margin-top: 16px; }
        input, button { padding: 10px 14px; border-radius: 8px; border: 1px solid #475569; font-size: 14px; }
        input { background: #0f172a; color: #fff; }
        button { background: #0284c7; color: #fff; border: 0; cursor: pointer; font-weight: 600; }
        table { width: 100%; border-collapse: collapse; margin-top: 14px; font-size: 14px; }
        th, td { padding: 10px; border-bottom: 1px solid #334155; text-align: left; }
        .secret { background: #064e3b; color: #a7f3d0; padding: 12px; border-radius: 8px; font-family: monospace; word-break: break-all; margin-top: 10px; }
    </style>
</head>
<body>
<div class="wrap">
    <p><a href="dashboard.php">← Назад в панель</a> · <a href="network_probe.php">Сетевой зонд</a> · <a href="docker_inspect.php">Контейнеры</a> · <a href="audit_export.php">Аудит CSV</a></p>
    <h1>API-токены доступа</h1>

    <?php if ($error !== ''): ?><div class="box" style="border-color:#f87171;color:#fecaca;"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></div><?php endif; ?>
    <?php if ($message !== ''): ?><div class="box" style="border-color:#34d399;color:#a7f3d0;"><?= htmlspecialchars($message, ENT_QUOTES, 'UTF-8') ?></div><?php endif; ?>
    <?php if ($plainToken !== null): ?><div class="secret"><?= htmlspecialchars($plainToken, ENT_QUOTES, 'UTF-8') ?></div><?php endif; ?>

    <form class="box" method="post">
        <input type="hidden" name="op" value="create">
        <input type="text" name="token_name" placeholder="ci_runner_01" required>
        <button type="submit">Выпустить токен</button>
    </form>

    <div class="box">
        <table>
            <thead><tr><th>ID</th><th>Имя</th><th>Статус</th><th>Создан</th><th>Действие</th></tr></thead>
            <tbody>
            <?php foreach ($tokens as $t): ?>
                <tr>
                    <td><?= (int)$t['id'] ?></td>
                    <td><?= htmlspecialchars((string)$t['token_name'], ENT_QUOTES, 'UTF-8') ?></td>
                    <td><?= (int)$t['revoked'] === 1 ? 'Отозван' : 'Активен' ?></td>
                    <td><?= htmlspecialchars((string)$t['created_at'], ENT_QUOTES, 'UTF-8') ?></td>
                    <td>
                        <?php if ((int)$t['revoked'] === 0): ?>
                            <form method="post" style="display:inline">
                                <input type="hidden" name="op" value="revoke">
                                <input type="hidden" name="token_id" value="<?= (int)$t['id'] ?>">
                                <button type="submit" style="background:#b91c1c">Отозвать</button>
                            </form>
                        <?php else: ?>—<?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
</body>
</html>
