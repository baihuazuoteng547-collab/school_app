<?php
// 管理者ページ共通処理

function require_admin(PDO $pdo): void
{
    if (!isset($_SESSION['user_id'])) {
        header('Location: login.php');
        exit;
    }

    if ((int)($_SESSION['role_id'] ?? 0) !== 3) {
        header('Location: menu.php');
        exit;
    }
}

function admin_role_name(int $role_id): string
{
    return match ($role_id) {
        1       => '学生',
        2       => '教員',
        3       => '管理者',
        default => '不明',
    };
}
