<?php
require_once 'config.php';
require_once 'admin_common.php';

require_admin($pdo);

$message_id = filter_input(INPUT_GET, 'message_id', FILTER_VALIDATE_INT);

if (!$message_id) {
    http_response_code(400);
    exit('投稿が指定されていません。');
}

$stmt = $pdo->prepare("
    SELECT
        m.message_id,
        m.message,
        m.created_at,
        su.name AS sender_name,
        ru.name AS receiver_name
    FROM messages m
    JOIN users su ON m.sender_user_id = su.user_id
    JOIN users ru ON m.receiver_user_id = ru.user_id
    WHERE m.message_id = ?
");
$stmt->execute([$message_id]);
$message = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$message) {
    http_response_code(404);
    exit('投稿が見つかりません。');
}
?>
<!DOCTYPE html>
<html lang="ja">
<head>
<meta charset="UTF-8">
<title>不適切投稿確認</title>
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
.info {
    margin-bottom: 12px;
    font-size: 15px;
}
.content-box {
    white-space: pre-wrap;
    background: #f7f8fa;
    border-radius: 10px;
    padding: 16px;
    margin-top: 10px;
    line-height: 1.6;
}
.btn-row {
    display: flex;
    gap: 12px;
    margin-top: 25px;
}
.delete-btn {
    flex: 1;
    text-align: center;
    padding: 12px;
    background: #e03131;
    color: white;
    text-decoration: none;
    border-radius: 8px;
}
.delete-btn:hover {
    background: #c92a2a;
}
.back-btn {
    display: inline-block;
    margin-top: 20px;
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
        <h1>不適切投稿確認</h1>

        <div class="info"><strong>送信者：</strong><?php echo htmlspecialchars($message['sender_name'], ENT_QUOTES, 'UTF-8'); ?></div>
        <div class="info"><strong>宛先：</strong><?php echo htmlspecialchars($message['receiver_name'], ENT_QUOTES, 'UTF-8'); ?></div>
        <div class="info"><strong>投稿日時：</strong><?php echo htmlspecialchars($message['created_at'], ENT_QUOTES, 'UTF-8'); ?></div>

        <div class="content-box"><?php echo htmlspecialchars($message['message'], ENT_QUOTES, 'UTF-8'); ?></div>

        <div class="btn-row">
            <a class="delete-btn" href="post_delete.php?message_id=<?php echo $message['message_id']; ?>">この投稿を削除する</a>
        </div>
    </div>

    <a class="back-btn" href="post_manage.php">投稿管理へ戻る</a>
</div>

</body>
</html>
