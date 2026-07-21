<?php
// 予約承認フロー（reservation_detail / reservation_process / reservation_complete）で共有する定義

const RESERVATION_STATUS_PENDING  = '申請中';
const RESERVATION_STATUS_APPROVED = '承認';
const RESERVATION_STATUS_REJECTED = '拒否';

function reservation_status_label(string $status): string
{
    return match ($status) {
        RESERVATION_STATUS_PENDING  => '返答待ち',
        RESERVATION_STATUS_APPROVED => '承認済み',
        RESERVATION_STATUS_REJECTED => '拒否',
        default                     => $status,
    };
}

function reservation_status_color(string $status): string
{
    return match ($status) {
        RESERVATION_STATUS_PENDING  => '#f0a500',
        RESERVATION_STATUS_APPROVED => '#2f9e44',
        RESERVATION_STATUS_REJECTED => '#e03131',
        default                     => '#868e96',
    };
}

/**
 * ログイン中ユーザーが教員であることを確認し、teachers テーブルの行を返す。
 * 条件を満たさない場合はリダイレクト、もしくは終了する。
 */
function reservation_require_teacher(PDO $pdo): array
{
    if (!isset($_SESSION['user_id'])) {
        header('Location: login.php');
        exit;
    }

    if ((int)($_SESSION['role_id'] ?? 0) !== 2) {
        header('Location: menu.php');
        exit;
    }

    $stmt = $pdo->prepare('SELECT teacher_id FROM teachers WHERE user_id = ?');
    $stmt->execute([$_SESSION['user_id']]);
    $teacher = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$teacher) {
        http_response_code(403);
        exit('教員情報が見つかりません。');
    }

    return $teacher;
}
