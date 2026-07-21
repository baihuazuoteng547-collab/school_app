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

$name = $_SESSION['name'] ?? '';
$initial = mb_substr($name, 0, 1);
$unread_count = unread_message_count($pdo, $_SESSION['user_id']);
?>

<!DOCTYPE html>
<html lang="ja">

<head>
<meta charset="UTF-8">
<title>教員メニュー</title>

<style>
* {
    box-sizing: border-box;
}

body{
    margin:0;
    padding:0;
    background:#f4f7fb;
    font-family:"Yu Gothic","Meiryo",sans-serif;
    color:#222;
}

.container{
    max-width:1100px;
    margin:0 auto;
    padding:50px 20px;
}

.menu-title{
    text-align:center;
    font-size:36px;
    margin-bottom:30px;
}

.welcome-box{
    max-width:520px;
    margin:0 auto 40px auto;
    background:white;
    padding:24px 28px;
    border-radius:18px;
    box-shadow:0 6px 18px rgba(20,30,60,.08);
    display:flex;
    align-items:center;
    gap:18px;
}

.avatar{
    flex-shrink:0;
    width:56px;
    height:56px;
    border-radius:50%;
    background:#27ae60;
    color:white;
    font-size:22px;
    font-weight:bold;
    display:flex;
    align-items:center;
    justify-content:center;
}

.welcome-text{
    text-align:left;
}

.welcome-text .name{
    font-size:18px;
    font-weight:bold;
}

.role-badge{
    display:inline-block;
    margin-top:4px;
    padding:3px 12px;
    border-radius:999px;
    font-size:12px;
    color:white;
    background:#27ae60;
}

.menu-grid{
    display:grid;
    grid-template-columns:repeat(auto-fit,minmax(200px,1fr));
    gap:20px;
}

.menu-card{
    display:flex;
    flex-direction:column;
    align-items:center;
    gap:12px;
    padding:28px 15px;
    min-height:130px;
    background:white;
    border-radius:16px;
    text-decoration:none;
    color:#222;
    box-shadow:0 4px 12px rgba(0,0,0,.07);
    transition:transform .15s, box-shadow .15s;
}

.menu-card:hover{
    transform:translateY(-4px);
    box-shadow:0 10px 22px rgba(0,0,0,.12);
}

.menu-icon{
    position:relative;
    width:56px;
    height:56px;
    border-radius:50%;
    display:flex;
    align-items:center;
    justify-content:center;
    font-size:26px;
    background:#eafaf1;
}

.unread-badge{
    position:absolute;
    top:-4px;
    right:-4px;
    min-width:20px;
    height:20px;
    padding:0 5px;
    border-radius:10px;
    background:#e74c3c;
    color:white;
    font-size:11px;
    font-weight:bold;
    display:flex;
    align-items:center;
    justify-content:center;
    box-shadow:0 0 0 2px white;
}

.logout .menu-icon{
    background:#f0f0f0;
}
</style>

</head>

<body>

<div class="container">

<h1 class="menu-title">教員メニュー</h1>

<div class="welcome-box">
    <div class="avatar"><?php echo htmlspecialchars($initial, ENT_QUOTES, 'UTF-8'); ?></div>
    <div class="welcome-text">
        <div class="name"><?php echo htmlspecialchars($name, ENT_QUOTES, 'UTF-8'); ?> 先生</div>
        <span class="role-badge">教員</span>
    </div>
</div>

<div class="menu-grid">

    <!-- 教員検索 -->
    <a class="menu-card" href="teachers.php">
        <span class="menu-icon">📚</span>
        <span>教員検索</span>
    </a>

    <!-- 対応状況管理 -->
    <a class="menu-card" href="teacher_status.php">
        <span class="menu-icon">🟢</span>
        <span>対応状況管理</span>
    </a>

    <!-- スケジュール管理 -->
    <a class="menu-card" href="teacher_schedule.php">
        <span class="menu-icon">📅</span>
        <span>スケジュール管理</span>
    </a>

    <!-- 予約一覧 -->
    <a class="menu-card" href="teacher_reservations.php">
        <span class="menu-icon">📋</span>
        <span>予約一覧</span>
    </a>

    <!-- チャット一覧 -->
    <a class="menu-card" href="teacher_messages.php">
        <span class="menu-icon">💬<?php echo unread_badge($unread_count); ?></span>
        <span>チャット一覧</span>
    </a>

    <!-- ログアウト -->
    <a class="menu-card logout" href="logout.php">
        <span class="menu-icon">🚪</span>
        <span>ログアウト</span>
    </a>

</div>

</div>

</body>
</html>
