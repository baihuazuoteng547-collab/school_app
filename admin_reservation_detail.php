<?php
require_once 'config.php';
require_once 'admin_common.php';
require_once 'reservation_common.php';

require_admin($pdo);

$appointment_id = filter_input(INPUT_GET, 'appointment_id', FILTER_VALIDATE_INT);

if (!$appointment_id) {
    http_response_code(400);
    exit('予約が指定されていません。');
}

$stmt = $pdo->prepare("
    SELECT
        a.appointment_id,
        a.reason,
        a.status,
        a.teacher_comment,
        a.appointment_date,
        a.appointment_time,
        a.created_at,
        a.updated_at,
        st_u.name AS student_name,
        te_u.name AS teacher_name
    FROM appointments a
    JOIN students st ON a.student_id = st.student_id
    JOIN users st_u ON st.user_id = st_u.user_id
    JOIN teachers te ON a.teacher_id = te.teacher_id
    JOIN users te_u ON te.user_id = te_u.user_id
    WHERE a.appointment_id = ?
");
$stmt->execute([$appointment_id]);
$reservation = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$reservation) {
    http_response_code(404);
    exit('予約が見つかりません。');
}
?>
<!DOCTYPE html>
<html lang="ja">
<head>
<meta charset="UTF-8">
<title>予約詳細</title>
<style>
body {
    font-family: "Yu Gothic", "Meiryo", sans-serif;
    background: #f4f7fb;
    margin: 0;
    padding: 40px;
}
.container {
    max-width: 650px;
    margin: auto;
}
.card {
    background: white;
    padding: 30px;
    border-radius: 16px;
    box-shadow: 0 5px 14px rgba(0,0,0,0.1);
    border-top: 6px solid #e74c3c;
}
h1 {
    margin-top: 0;
}
.status-badge {
    display: inline-block;
    padding: 4px 12px;
    border-radius: 6px;
    font-size: 13px;
    color: white;
    margin-bottom: 15px;
}
dl.detail-list {
    margin: 0;
    display: grid;
    grid-template-columns: 120px 1fr;
    row-gap: 14px;
}
dl.detail-list dt {
    color: #767c86;
    font-size: 14px;
}
dl.detail-list dd {
    margin: 0;
    font-size: 15px;
}
.reason-box, .comment-box {
    white-space: pre-wrap;
    background: #f7f8fa;
    border-radius: 10px;
    padding: 14px 16px;
    line-height: 1.6;
}
.back-btn {
    display: inline-block;
    margin-top: 25px;
    padding: 12px 20px;
    background: #777;
    color: white;
    text-decoration: none;
    border-radius: 8px;
}
</style>
</head>
<body>

<div class="container">
    <div class="card">
        <h1>予約詳細</h1>

        <span class="status-badge" style="background:<?php echo reservation_status_color($reservation['status']); ?>">
            <?php echo htmlspecialchars(reservation_status_label($reservation['status']), ENT_QUOTES, 'UTF-8'); ?>
        </span>

        <dl class="detail-list">
            <dt>学生</dt>
            <dd><?php echo htmlspecialchars($reservation['student_name'], ENT_QUOTES, 'UTF-8'); ?></dd>

            <dt>担当教員</dt>
            <dd><?php echo htmlspecialchars($reservation['teacher_name'], ENT_QUOTES, 'UTF-8'); ?></dd>

            <dt>希望日時</dt>
            <dd>
                <?php echo htmlspecialchars($reservation['appointment_date'], ENT_QUOTES, 'UTF-8'); ?>
                <?php echo htmlspecialchars(substr($reservation['appointment_time'], 0, 5), ENT_QUOTES, 'UTF-8'); ?>
            </dd>

            <dt>相談内容</dt>
            <dd><div class="reason-box"><?php echo htmlspecialchars($reservation['reason'], ENT_QUOTES, 'UTF-8'); ?></div></dd>

            <?php if ($reservation['teacher_comment'] !== null && $reservation['teacher_comment'] !== ''): ?>
            <dt>教員コメント</dt>
            <dd><div class="comment-box"><?php echo htmlspecialchars($reservation['teacher_comment'], ENT_QUOTES, 'UTF-8'); ?></div></dd>
            <?php endif; ?>

            <dt>申請日時</dt>
            <dd><?php echo htmlspecialchars($reservation['created_at'], ENT_QUOTES, 'UTF-8'); ?></dd>

            <dt>更新日時</dt>
            <dd><?php echo htmlspecialchars($reservation['updated_at'], ENT_QUOTES, 'UTF-8'); ?></dd>
        </dl>

        <a class="back-btn" href="admin_reservation_list.php">予約一覧へ戻る</a>
    </div>
</div>

</body>
</html>
