<?php
require_once 'config.php';
require_once 'admin_common.php';

require_admin($pdo);

$user_id = filter_input(INPUT_GET, 'user_id', FILTER_VALIDATE_INT);

if (!$user_id) {
    http_response_code(400);
    exit('ユーザーが指定されていません。');
}

$stmt = $pdo->prepare("SELECT login_id, name FROM users WHERE user_id = ?");
$stmt->execute([$user_id]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$user) {
    http_response_code(404);
    exit('ユーザーが見つかりません。');
}
?>
<!DOCTYPE html>
<html lang="ja">
<head>
<meta charset="UTF-8">
<title>保存完了</title>
<style>
body {
    font-family: "Yu Gothic", "Meiryo", sans-serif;
    background: #f4f7fb;
    margin: 0;
    padding: 40px;
}
.container {
    max-width: 500px;
    margin: auto;
}
.card {
    background: white;
    padding: 40px;
    border-radius: 16px;
    box-shadow: 0 5px 14px rgba(0,0,0,0.1);
    text-align: center;
}
.done-icon {
    font-size: 56px;
    color: #2f9e44;
    margin-bottom: 15px;
}
h1 {
    margin: 0 0 15px;
    font-size: 26px;
}
.summary {
    color: #444;
    margin-bottom: 25px;
}
.back-btn {
    display: inline-block;
    padding: 12px 24px;
    background: #4a90e2;
    color: white;
    text-decoration: none;
    border-radius: 8px;
}
</style>
</head>
<body>

<div class="container">
    <div class="card">
        <div class="done-icon">✔</div>
        <h1>保存が完了しました</h1>
        <p class="summary">
            <?php echo htmlspecialchars($user['name'], ENT_QUOTES, 'UTF-8'); ?>
            （<?php echo htmlspecialchars($user['login_id'], ENT_QUOTES, 'UTF-8'); ?>）
            の情報を保存しました。
        </p>
        <a class="back-btn" href="user_manage.php">ユーザー管理へ戻る</a>
    </div>
</div>

</body>
</html>
