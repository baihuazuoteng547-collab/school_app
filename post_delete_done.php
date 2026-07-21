<?php
require_once 'config.php';
require_once 'admin_common.php';

require_admin($pdo);
?>
<!DOCTYPE html>
<html lang="ja">
<head>
<meta charset="UTF-8">
<title>削除完了</title>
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
        <h1>投稿を削除しました</h1>
        <a class="back-btn" href="post_manage.php">投稿管理へ戻る</a>
    </div>
</div>

</body>
</html>
