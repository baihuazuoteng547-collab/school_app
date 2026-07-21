<?php
require_once 'config.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}
?>
<!DOCTYPE html>
<html lang="ja">
<head>
<meta charset="UTF-8">
<title>予約完了</title>

<style>
body{
    background:#f4f7fb;
    padding:40px;
    font-family:"Yu Gothic","Meiryo",sans-serif;
}

.container{
    max-width:700px;
    margin:auto;
}

.card{
    background:white;
    padding:40px;
    border-radius:16px;
    box-shadow:0 4px 12px rgba(0,0,0,.1);
    text-align:center;
}

h1{
    font-size:32px;
    margin-bottom:20px;
}

.message{
    font-size:18px;
    margin-bottom:30px;
    color:#333;
}

.done-icon{
    font-size:60px;
    margin-bottom:20px;
    color:#27ae60;
}

.back-btn{
    display:inline-block;
    padding:12px 25px;
    background:#3498db;
    color:white;
    text-decoration:none;
    border-radius:8px;
    font-size:16px;
}

.back-btn:hover{
    background:#2c82c9;
}
</style>

</head>
<body>

<div class="container">

<div class="card">

<div class="done-icon">✔</div>

<h1>予約完了</h1>

<p class="message">
予約が正常に完了しました。<br>
担当教員からの返信をお待ちください。
</p>

<a href="menu.php" class="back-btn">
メニューに戻る
</a>

</div>

</div>

</body>
</html>
