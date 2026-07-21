<?php
require_once 'config.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

/* ログイン中の学生取得 */
$stmt = $pdo->prepare("
    SELECT student_id
    FROM students
    WHERE user_id = ?
");

$stmt->execute([$_SESSION['user_id']]);

$student = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$student) {
    exit('学生情報が見つかりません。');
}

/* 自分の予約一覧取得 */
$stmt = $pdo->prepare("
    SELECT
        a.appointment_id,
        a.reason,
        a.status,
        a.appointment_date,
        a.appointment_time,
        u.name AS teacher_name
    FROM appointments a
    JOIN teachers t
        ON a.teacher_id = t.teacher_id
    JOIN users u
        ON t.user_id = u.user_id
    WHERE a.student_id = ?
    ORDER BY a.appointment_date, a.appointment_time
");

$stmt->execute([$student['student_id']]);

$reservations = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="ja">
<head>
<meta charset="UTF-8">
<title>予約一覧</title>

<style>

body{
    margin:0;
    padding:40px;
    background:#f4f7fb;
    font-family:"Yu Gothic","Meiryo",sans-serif;
}

.container{
    max-width:1000px;
    margin:auto;
}

.title{
    text-align:center;
    margin-bottom:30px;
}

.card{
    background:white;
    padding:20px;
    border-radius:16px;
    box-shadow:0 4px 12px rgba(0,0,0,.1);
    margin-bottom:20px;
}

.teacher{
    font-size:22px;
    font-weight:bold;
}

.status{
    display:inline-block;
    padding:5px 10px;
    border-radius:20px;
    background:#eaf3ff;
}

.back-btn{
    display:inline-block;
    padding:12px 20px;
    background:#777;
    color:white;
    text-decoration:none;
    border-radius:8px;
}

.back-btn:hover{
    background:#555;
}

.empty{
    background:white;
    padding:30px;
    border-radius:16px;
    text-align:center;
    box-shadow:0 4px 12px rgba(0,0,0,.1);
}

</style>

</head>
<body>

<div class="container">

<h1 class="title">予約一覧</h1>

<?php if (!$reservations): ?>

<div class="empty">
    現在予約はありません。
</div>

<?php else: ?>

<?php foreach($reservations as $r): ?>

<div class="card">

<div class="teacher">
    <?php echo htmlspecialchars($r['teacher_name'], ENT_QUOTES, 'UTF-8'); ?>
</div>

<p>
日時：
<?php echo htmlspecialchars($r['appointment_date'], ENT_QUOTES, 'UTF-8'); ?>
<?php echo htmlspecialchars($r['appointment_time'], ENT_QUOTES, 'UTF-8'); ?>
</p>

<p>
相談内容：
<?php echo nl2br(htmlspecialchars($r['reason'], ENT_QUOTES, 'UTF-8')); ?>
</p>

<p>
状態：
<span class="status">
<?php echo htmlspecialchars($r['status'], ENT_QUOTES, 'UTF-8'); ?>
</span>
</p>

</div>

<?php endforeach; ?>

<?php endif; ?>

<a class="back-btn" href="menu.php">
    メニューに戻る
</a>

</div>

</body>
</html>