<?php
declare(strict_types=1);

function cm_pdo(): ?PDO
{
    static $pdo = null;
    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $host = getenv('DB_HOST') ?: 'db';
    $name = getenv('DB_NAME') ?: 'cyber_monitoring';
    $user = getenv('DB_USER') ?: 'cyber_user';
    $pass = getenv('DB_PASSWORD') ?: '';

    if (!extension_loaded('pdo_mysql') || $pass === '') {
        return null;
    }

    try {
        $dsn = "mysql:host={$host};dbname={$name};charset=utf8mb4";
        $pdo = new PDO($dsn, $user, $pass, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]);
        return $pdo;
    } catch (Throwable) {
        return null;
    }
}

function cm_audit(string $actor, string $actionType, string $details): void
{
    $pdo = cm_pdo();
    if (!$pdo) {
        return;
    }

    $ip = (string)($_SERVER['REMOTE_ADDR'] ?? '0.0.0.0');
    try {
        $stmt = $pdo->prepare(
            'INSERT INTO audit_log (actor, action_type, details, ip_address) VALUES (:actor, :action_type, :details, :ip)'
        );
        $stmt->execute([
            'actor' => substr($actor, 0, 64),
            'action_type' => substr($actionType, 0, 48),
            'details' => substr($details, 0, 255),
            'ip' => substr($ip, 0, 45),
        ]);
    } catch (Throwable) {
        // Игнорируем сбой записи аудита, чтобы не блокировать основной запрос
    }
}
