<?php
require_once 'config.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

if ((int)$_SESSION['role_id'] !== 2) {
    header('Location: menu.php');
    exit;
}

/* ログイン中の教員取得 */
$stmt = $pdo->prepare("
    SELECT teacher_id
    FROM teachers
    WHERE user_id = ?
");
$stmt->execute([$_SESSION['user_id']]);
$teacher = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$teacher) {
    exit('教員情報が見つかりません。');
}

$teacher_id = $teacher['teacher_id'];

/* 予約一覧取得 */
$stmt = $pdo->prepare("
    SELECT
        a.appointment_id,
        a.reason,
        a.status,
        a.appointment_date,
        a.appointment_time,
        u.name AS student_name
    FROM appointments a
    JOIN students st
        ON a.student_id = st.student_id
    JOIN users u
        ON st.user_id = u.user_id
    WHERE a.teacher_id = ?
    ORDER BY a.appointment_date, a.appointment_time
");
$stmt->execute([$teacher_id]);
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
    max-width:900px;
    margin:auto;
}

.card{
    background:white;
    padding:30px;
    border-radius:16px;
    box-shadow:0 4px 12px rgba(0,0,0,.1);
}

h1{
    text-align:center;
    margin-bottom:30px;
    font-size:32px;
}

.reserve-item{
    background:#ffffff;
    padding:18px 20px;
    border-radius:12px;
    box-shadow:0 2px 6px rgba(0,0,0,.08);
    margin-bottom:15px;
}

.reserve-item:hover{
    background:#f0f6ff;
}

.reserve-title{
    font-size:20px;
    font-weight:bold;
    margin-bottom:8px;
}

.reserve-info{
    margin-bottom:6px;
    font-size:15px;
    color:#444;
}

.status-badge{
    display:inline-block;
    padding:4px 10px;
    border-radius:6px;
    font-size:13px;
    color:white;
}

.status-申請中{ background:#3498db; }
.status-承認{ background:#27ae60; }
.status-拒否{ background:#e74c3c; }

.detail-btn{
    display:inline-block;
    margin-top:10px;
    padding:8px 16px;
    background:#4a90e2;
    color:white;
    text-decoration:none;
    border-radius:8px;
    font-size:14px;
}

.detail-btn:hover{
    background:#357abd;
}

.empty{
    text-align:center;
    color:#666;
    padding:30px 0;
    font-size:18px;
}

.back-btn{
    display:inline-block;
    margin-top:25px;
    padding:12px 20px;
    background:#777;
    color:white;
    text-decoration:none;
    border-radius:8px;
}

.back-btn:hover{
    background:#555;
}
</style>

</head>
<body>

<div class="container">

<div class="card">

<h1>予約一覧</h1>

<?php if (!$reservations): ?>

<div class="empty">
    現在予約はありません。
</div>

<?php else: ?>

<?php foreach($reservations as $r): ?>

<div class="reserve-item">

    <div class="reserve-title">
        <?php echo htmlspecialchars($r['student_name'], ENT_QUOTES, 'UTF-8'); ?>
    </div>

    <div class="reserve-info">
        <strong>日時：</strong>
        <?php echo htmlspecialchars($r['appointment_date'], ENT_QUOTES, 'UTF-8'); ?>
        <?php echo htmlspecialchars($r['appointment_time'], ENT_QUOTES, 'UTF-8'); ?>
    </div>

    <div class="reserve-info">
        <strong>相談内容：</strong>
        <?php echo htmlspecialchars($r['reason'], ENT_QUOTES, 'UTF-8'); ?>
    </div>

    <div class="reserve-info">
        <strong>状態：</strong>
        <span class="status-badge status-<?php echo htmlspecialchars($r['status']); ?>">
            <?php echo htmlspecialchars($r['status'], ENT_QUOTES, 'UTF-8'); ?>
        </span>
    </div>

    <a class="detail-btn" href="reservation_detail.php?appointment_id=<?php echo $r['appointment_id']; ?>">
        詳細を見る
    </a>

</div>

<?php endforeach; ?>

<?php endif; ?>

<a href="teacher_menu.php" class="back-btn">
    教員メニューへ戻る
</a>

</div>

</div>

</body>
</html>
