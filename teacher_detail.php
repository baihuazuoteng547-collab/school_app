<?php
require_once 'config.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$teacher_id = $_GET['teacher_id'] ?? '';

if ($teacher_id === '') {
    exit('教員が指定されていません。');
}

/* 教員取得 */
$stmt = $pdo->prepare("
SELECT
    t.teacher_id,
    u.name,
    d.department_name,
    ts.available_status,
    ts.mood
FROM teachers t
JOIN users u
    ON t.user_id = u.user_id
LEFT JOIN departments d
    ON t.department_id = d.department_id
LEFT JOIN teacher_statuses ts
    ON t.teacher_id = ts.teacher_id
WHERE t.teacher_id = ?
");

$stmt->execute([$teacher_id]);
$teacher = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$teacher) {
    exit('教員が見つかりません');
}
?>
<!DOCTYPE html>
<html lang="ja">
<head>
<meta charset="UTF-8">
<title>教員詳細</title>

<style>
body{
    margin:0;
    padding:40px;
    background:#f4f7fb;
    font-family:"Yu Gothic","Meiryo",sans-serif;
}

.container{
    max-width:800px;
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
    margin-bottom:25px;
    font-size:32px;
}

.info{
    margin-bottom:15px;
    font-size:18px;
}

.btn{
    display:inline-block;
    margin-top:20px;
    padding:12px 20px;
    border-radius:8px;
    text-decoration:none;
    color:white;
}

.chat-btn{
    background:#3498db;
}

.chat-btn:hover{
    background:#2c82c9;
}

.reserve-btn{
    background:#27ae60;
}

.reserve-btn:hover{
    background:#1f8a4d;
}

.availability-btn{
    background:#f0a500;
}

.availability-btn:hover{
    background:#cc8a00;
}

.back-btn{
    background:#777;
}

.back-btn:hover{
    background:#555;
}
</style>

</head>
<body>

<div class="container">

<div class="card">

<h1>教員詳細</h1>

<div class="info">
    <strong>氏名：</strong>
    <?php echo htmlspecialchars($teacher['name']); ?>
</div>

<div class="info">
    <strong>学科：</strong>
    <?php echo htmlspecialchars($teacher['department_name'] ?? '未設定'); ?>
</div>

<div class="info">
    <strong>対応状況：</strong>
    <?php echo htmlspecialchars($teacher['available_status'] ?? '不明'); ?>
</div>

<div class="info">
    <strong>機嫌：</strong>
    <?php echo htmlspecialchars($teacher['mood'] ?? '不明'); ?>
</div>

<!-- チャット -->
<a href="chat.php?teacher_id=<?php echo $teacher['teacher_id']; ?>" class="btn chat-btn">
    チャットを送る
</a>

<!-- 空き状況 -->
<a href="teacher_availability.php?teacher_id=<?php echo $teacher['teacher_id']; ?>" class="btn availability-btn">
    空き状況を見る
</a>

<!-- 予約 -->
<a href="reserve_input.php?teacher_id=<?php echo $teacher['teacher_id']; ?>" class="btn reserve-btn">
    予約する
</a>

<!-- 戻る -->
<a href="teachers.php" class="btn back-btn">
    戻る
</a>

</div>

</div>

</body>
</html>
