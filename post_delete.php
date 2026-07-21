<?php
require_once 'config.php';
require_once 'admin_common.php';

require_admin($pdo);

$message_id = filter_input(INPUT_GET, 'message_id', FILTER_VALIDATE_INT)
    ?: filter_input(INPUT_POST, 'message_id', FILTER_VALIDATE_INT);

if (!$message_id) {
    http_response_code(400);
    exit('投稿が指定されていません。');
}

$stmt = $pdo->prepare("
    SELECT
        m.message_id,
        m.message,
        su.name AS sender_name
    FROM messages m
    JOIN users su ON m.sender_user_id = su.user_id
    WHERE m.message_id = ?
");
$stmt->execute([$message_id]);
$message = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$message) {
    http_response_code(404);
    exit('投稿が見つかりません。');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $stmt = $pdo->prepare("DELETE FROM messages WHERE message_id = ?");
    $stmt->execute([$message_id]);

    header('Location: post_delete_done.php');
    exit;
}
?>
<!DOCTYPE html>
<html lang="ja">
<head>
<meta charset="UTF-8">
<title>投稿削除</title>
<style>
body {
    font-family: "Yu Gothic", "Meiryo", sans-serif;
    background: #f4f7fb;
    margin: 0;
    padding: 40px;
}
.container {
    max-width: 550px;
    margin: auto;
}
.card {
    background: white;
    padding: 30px;
    border-radius: 16px;
    box-shadow: 0 5px 14px rgba(0,0,0,0.1);
    border-top: 6px solid #e03131;
    text-align: center;
}
h1 {
    margin-top: 0;
}
.warn {
    background: #fff0f0;
    color: #c92a2a;
    padding: 14px;
    border-radius: 10px;
    margin: 15px 0 25px;
}
.content-preview {
    white-space: pre-wrap;
    background: #f7f8fa;
    border-radius: 10px;
    padding: 14px;
    text-align: left;
    margin-bottom: 20px;
}
.btn-row {
    display: flex;
    gap: 12px;
}
button, .cancel-btn {
    flex: 1;
    padding: 12px;
    border: none;
    border-radius: 8px;
    font-size: 15px;
    cursor: pointer;
    text-decoration: none;
    text-align: center;
}
.confirm-btn {
    background: #e03131;
    color: white;
}
.confirm-btn:hover {
    background: #c92a2a;
}
.cancel-btn {
    background: #777;
    color: white;
}
</style>
</head>
<body>

<div class="container">
    <div class="card">
        <h1>投稿削除の確認</h1>

        <p class="warn">この操作は取り消せません。本当に削除しますか？</p>

        <div class="content-preview">
            <strong><?php echo htmlspecialchars($message['sender_name'], ENT_QUOTES, 'UTF-8'); ?>の投稿：</strong><br>
            <?php echo htmlspecialchars($message['message'], ENT_QUOTES, 'UTF-8'); ?>
        </div>

        <form method="post">
            <input type="hidden" name="message_id" value="<?php echo $message['message_id']; ?>">
            <div class="btn-row">
                <button type="submit" class="confirm-btn">削除する</button>
                <a class="cancel-btn" href="post_manage.php">キャンセル</a>
            </div>
        </form>
    </div>
</div>

</body>
</html>
