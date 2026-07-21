<?php
require_once 'config.php';
require_once 'chat_common.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

if ((int)$_SESSION['role_id'] !== 2) {
    header('Location: menu.php');
    exit;
}

$teacher_user_id = $_SESSION['user_id'];

/* チャット一覧取得 */
$stmt = $pdo->prepare("
    SELECT
        m.sender_user_id,
        u.name,
        MAX(m.created_at) AS last_message_time,
        SUM(CASE WHEN m.is_read = 0 THEN 1 ELSE 0 END) AS unread_count
    FROM messages m
    JOIN users u
        ON m.sender_user_id = u.user_id
    WHERE m.receiver_user_id = ?
    GROUP BY m.sender_user_id, u.name
    ORDER BY last_message_time DESC
");

$stmt->execute([$teacher_user_id]);
$students = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="ja">
<head>
<meta charset="UTF-8">
<title>チャット一覧</title>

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

.chat-item{
    position:relative;
    background:#ffffff;
    padding:18px 20px;
    border-radius:12px;
    box-shadow:0 2px 6px rgba(0,0,0,.08);
    margin-bottom:15px;
}

.unread-badge{
    position:absolute;
    top:16px;
    right:20px;
    min-width:22px;
    height:22px;
    padding:0 6px;
    border-radius:11px;
    background:#e74c3c;
    color:white;
    font-size:12px;
    font-weight:bold;
    display:flex;
    align-items:center;
    justify-content:center;
}

.chat-item:hover{
    background:#f0f6ff;
}

.student-name{
    font-size:18px;
    font-weight:bold;
    margin-bottom:8px;
}

.last-time{
    font-size:14px;
    color:#555;
    margin-bottom:10px;
}

.chat-btn{
    display:inline-block;
    padding:10px 15px;
    border-radius:8px;
    text-decoration:none;
    background:#3498db;
    color:white;
}

.chat-btn:hover{
    background:#2c82c9;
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

.empty{
    text-align:center;
    color:#666;
    padding:30px 0;
    font-size:18px;
}
</style>

</head>
<body>

<div class="container">

<div class="card">

<h1>チャット一覧</h1>

<?php if (!$students): ?>

<div class="empty">
    まだメッセージはありません。
</div>

<?php else: ?>

<?php foreach($students as $student): ?>

<div class="chat-item">

    <?php echo unread_badge((int)$student['unread_count']); ?>

    <div class="student-name">
        <?php echo htmlspecialchars($student['name'], ENT_QUOTES, 'UTF-8'); ?>
    </div>

    <div class="last-time">
        最終メッセージ：<?php echo htmlspecialchars($student['last_message_time'], ENT_QUOTES, 'UTF-8'); ?>
    </div>

    <a class="chat-btn"
       href="teacher_chat.php?student_id=<?php echo $student['sender_user_id']; ?>">
       チャットを開く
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
