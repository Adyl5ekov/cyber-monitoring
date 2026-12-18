<?php
declare(strict_types=1);
session_start();

if (!isset($_SESSION['user'])) {
    http_response_code(403);
    exit('Forbidden');
}

require_once __DIR__ . '/db_audit.php';
$pdo = cm_pdo();

header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="audit_log_' . date('Ymd_His') . '.csv"');

$out = fopen('php://output', 'w');
fputcsv($out, ['id', 'actor', 'action_type', 'details', 'ip_address', 'created_at']);

if ($pdo) {
    try {
        $stmt = $pdo->query(
            'SELECT id, actor, action_type, details, ip_address, created_at FROM audit_log ORDER BY id DESC LIMIT 500'
        );
        foreach ($stmt as $row) {
            fputcsv($out, [
                $row['id'],
                $row['actor'],
                $row['action_type'],
                $row['details'],
                $row['ip_address'],
                $row['created_at'],
            ]);
        }
    } catch (Throwable) {
        // Пустой CSV при отсутствии таблицы
    }
}
fclose($out);
