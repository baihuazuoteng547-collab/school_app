<?php
// アクセスログ記録用の共通処理

function record_access_log(PDO $pdo, ?int $user_id, string $action): void
{
    $stmt = $pdo->prepare("
        INSERT INTO access_logs (user_id, action, ip_address, user_agent)
        VALUES (?, ?, ?, ?)
    ");
    $stmt->execute([
        $user_id,
        $action,
        $_SERVER['REMOTE_ADDR'] ?? null,
        $_SERVER['HTTP_USER_AGENT'] ?? null,
    ]);
}
