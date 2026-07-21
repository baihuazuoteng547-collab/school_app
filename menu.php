<?php
require_once 'config.php';
require_once 'chat_common.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$name = $_SESSION['name'] ?? 'ゲスト';
$role_id = (int)($_SESSION['role_id'] ?? 0);
$unread_count = $role_id !== 3 ? unread_message_count($pdo, $_SESSION['user_id']) : 0;

if ($role_id === 3) {
    $role_name = '管理者';
    $role_color = '#e74c3c';
} elseif ($role_id === 2) {
    $role_name = '教員';
    $role_color = '#27ae60';
} else {
    $role_name = '学生';
    $role_color = '#4a90e2';
}

$initial = mb_substr($name, 0, 1);
?>

<!DOCTYPE html>
<html lang="ja">
<head>
<meta charset="UTF-8">
<title>メニュー</title>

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
    background:<?php echo $role_color; ?>;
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
    background:<?php echo $role_color; ?>;
}

.section-title{
    font-size:22px;
    border-left:6px solid #4a90e2;
    padding-left:12px;
    margin:36px 0 20px;
}

.section-title.admin{
    border-left-color:#e74c3c;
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

.common .menu-icon{
    background:#eaf3ff;
}

.admin .menu-icon{
    background:#fdeaea;
}

.logout .menu-icon{
    background:#f0f0f0;
}

.card-label{
    font-size:15px;
    font-weight:bold;
}
</style>

</head>
<body>

<div class="container">

<h1 class="menu-title">メニュー</h1>

<div class="welcome-box">
    <div class="avatar"><?php echo htmlspecialchars($initial, ENT_QUOTES, 'UTF-8'); ?></div>
    <div class="welcome-text">
        <div class="name"><?php echo htmlspecialchars($name, ENT_QUOTES, 'UTF-8'); ?> さん</div>
        <span class="role-badge"><?php echo htmlspecialchars($role_name, ENT_QUOTES, 'UTF-8'); ?></span>
    </div>
</div>

<?php if ($role_id !== 3): ?>
<h2 class="section-title">共通メニュー</h2>

<div class="menu-grid">

    <a class="menu-card common" href="teachers.php">
        <span class="menu-icon">👨‍🏫</span>
        <span class="card-label">教員検索</span>
    </a>

    <a class="menu-card common" href="status_search.php">
        <span class="menu-icon">🔍</span>
        <span class="card-label">対応状況検索</span>
    </a>

    <a class="menu-card common" href="chat.php">
        <span class="menu-icon">💬<?php echo unread_badge($unread_count); ?></span>
        <span class="card-label">チャット</span>
    </a>

    <a class="menu-card common" href="reservations.php">
        <span class="menu-icon">📋</span>
        <span class="card-label">予約一覧</span>
    </a>

</div>
<?php endif; ?>

<?php if ($role_id === 3): ?>
<h2 class="section-title admin">管理者メニュー</h2>

<div class="menu-grid">

    <a class="menu-card admin" href="user_manage.php">
        <span class="menu-icon">👥</span>
        <span class="card-label">ユーザー管理</span>
    </a>

    <a class="menu-card admin" href="teacher_manage.php">
        <span class="menu-icon">👨‍🏫</span>
        <span class="card-label">教員情報管理</span>
    </a>

    <a class="menu-card admin" href="post_manage.php">
        <span class="menu-icon">📝</span>
        <span class="card-label">投稿管理</span>
    </a>

    <a class="menu-card admin" href="admin_reservations.php">
        <span class="menu-icon">🛠️</span>
        <span class="card-label">予約管理</span>
    </a>

    <a class="menu-card admin" href="access_log.php">
        <span class="menu-icon">📜</span>
        <span class="card-label">アクセスログ確認</span>
    </a>

    <a class="menu-card admin" href="backup_manage.php">
        <span class="menu-icon">💾</span>
        <span class="card-label">バックアップ管理</span>
    </a>

</div>
<?php endif; ?>

<h2 class="section-title">その他</h2>

<div class="menu-grid">
    <a class="menu-card logout" href="logout.php">
        <span class="menu-icon">🚪</span>
        <span class="card-label">ログアウト</span>
    </a>
</div>

</div>

</body>
</html>
