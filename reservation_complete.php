<?php
require_once 'config.php';
require_once 'reservation_common.php';

$teacher    = reservation_require_teacher($pdo);
$teacher_id = $teacher['teacher_id'];

$appointment_id = filter_input(INPUT_GET, 'appointment_id', FILTER_VALIDATE_INT);

if (!$appointment_id) {
    http_response_code(400);
    exit('予約が指定されていません。');
}

$stmt = $pdo->prepare("
    SELECT
        a.status,
        a.appointment_date,
        a.appointment_time,
        u.name AS student_name
    FROM appointments a
    JOIN students st ON a.student_id = st.student_id
    JOIN users u      ON st.user_id   = u.user_id
    WHERE a.appointment_id = ?
      AND a.teacher_id     = ?
");
$stmt->execute([$appointment_id, $teacher_id]);
$reservation = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$reservation) {
    http_response_code(404);
    exit('予約が見つかりません。');
}

$status_color = reservation_status_color($reservation['status']);
$status_label = reservation_status_label($reservation['status']);
?>
<!DOCTYPE html>
<html lang="ja">
<head>
<meta charset="UTF-8">
<title>処理完了</title>

<style>
body{
    margin:0;
    padding:40px;
    background:#eef1f7;
    font-family:"Yu Gothic","Meiryo",sans-serif;
    color:#25292e;
}

.container{
    max-width:520px;
    margin:auto;
}

.card{
    background:#ffffff;
    border-radius:18px;
    box-shadow:0 6px 18px rgba(20,30,60,.08);
    padding:40px 32px;
    text-align:center;
}

.result-badge{
    display:inline-block;
    padding:8px 20px;
    border-radius:999px;
    color:#ffffff;
    font-weight:bold;
    font-size:15px;
    background:<?php echo $status_color; ?>;
}

h1{
    margin:20px 0 10px;
    font-size:26px;
}

.summary{
    margin:18px 0 28px;
    padding:16px 18px;
    background:#f7f8fa;
    border-radius:12px;
    text-align:left;
    font-size:14px;
    line-height:1.8;
}

.summary strong{
    color:#767c86;
    display:inline-block;
    width:90px;
}

.back-btn{
    display:inline-block;
    padding:12px 26px;
    background:#3b6ef2;
    color:#ffffff;
    text-decoration:none;
    border-radius:10px;
    font-size:15px;
}

.back-btn:hover{
    opacity:.88;
}
</style>

</head>
<body>

<div class="container">

<div class="card">

    <span class="result-badge"><?php echo htmlspecialchars($status_label, ENT_QUOTES, 'UTF-8'); ?></span>

    <h1>処理が完了しました</h1>

    <div class="summary">
        <div><strong>学生名</strong><?php echo htmlspecialchars($reservation['student_name'], ENT_QUOTES, 'UTF-8'); ?></div>
        <div>
            <strong>日時</strong>
            <?php echo htmlspecialchars($reservation['appointment_date'], ENT_QUOTES, 'UTF-8'); ?>
            <?php echo htmlspecialchars(substr($reservation['appointment_time'], 0, 5), ENT_QUOTES, 'UTF-8'); ?>
        </div>
    </div>

    <a href="teacher_reservations.php" class="back-btn">予約一覧へ戻る</a>

</div>

</div>

</body>
</html>
