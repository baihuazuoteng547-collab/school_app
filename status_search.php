<?php
require_once 'config.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$status = $_GET['status'] ?? '';
$mood = $_GET['mood'] ?? '';

$sql = "
SELECT DISTINCT
    t.teacher_id,
    u.name,
    ts.available_status,
    ts.mood
FROM teachers t
JOIN users u
    ON t.user_id = u.user_id
LEFT JOIN teacher_statuses ts
    ON t.teacher_id = ts.teacher_id
WHERE u.status = 'active'
";

$params = [];

if ($status !== '') {
    $sql .= " AND ts.available_status = ? ";
    $params[] = $status;
}

if ($mood !== '') {
    $sql .= " AND ts.mood = ? ";
    $params[] = $mood;
}

$sql .= " ORDER BY u.name ";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);

$teachers = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="ja">
<head>
<meta charset="UTF-8">
<meta http-equiv="refresh" content="15">
<title>対応状況検索</title>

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

.title{
    text-align:center;
    margin-bottom:30px;
}

.search-box{
    background:white;
    padding:25px;
    border-radius:16px;
    border:1px solid #ccc;
    margin-bottom:25px;
}

.form-group{
    margin-bottom:15px;
}

label{
    display:block;
    margin-bottom:5px;
    font-weight:bold;
}

select{
    width:100%;
    padding:10px;
}

.search-btn{
    display:block;
    margin:20px auto 0;
    padding:12px 25px;
    border:none;
    border-radius:8px;
    background:#4a90e2;
    color:white;
    cursor:pointer;
}

.teacher-card{
    background:white;
    padding:20px;
    border-radius:16px;
    margin-bottom:15px;
    box-shadow:0 4px 12px rgba(0,0,0,.1);
}

.teacher-name{
    font-size:22px;
    font-weight:bold;
}

.back-btn{
    display:inline-block;
    margin-top:20px;
    padding:12px 20px;
    background:#777;
    color:white;
    text-decoration:none;
    border-radius:8px;
}

</style>

</head>
<body>

<div class="container">

<h1 class="title">対応状況検索</h1>

<div class="search-box">

<form method="get">

<div class="form-group">

<label>ステータス</label>

<select name="status">

<option value="">選択してください</option>

<option value="相談可能" <?php if($status=="相談可能") echo "selected"; ?>>相談可能</option>
<option value="対応中" <?php if($status=="対応中") echo "selected"; ?>>対応中</option>
<option value="対応不可" <?php if($status=="対応不可") echo "selected"; ?>>対応不可</option>

</select>

</div>

<div class="form-group">

<label>機嫌</label>

<select name="mood">

<option value="">選択してください</option>

<option value="良い" <?php if($mood=="良い") echo "selected"; ?>>良い</option>
<option value="普通" <?php if($mood=="普通") echo "selected"; ?>>普通</option>
<option value="悪い" <?php if($mood=="悪い") echo "selected"; ?>>悪い</option>

</select>

</div>

<button class="search-btn" type="submit">
🔍 検索する
</button>

</form>

</div>

<?php foreach($teachers as $teacher): ?>

<div class="teacher-card">

<div class="teacher-name">
<?php echo htmlspecialchars($teacher['name']); ?>
</div>

<p>
対応状況：
<?php echo htmlspecialchars($teacher['available_status'] ?? '不明'); ?>
</p>

<p>
機嫌：
<?php echo htmlspecialchars($teacher['mood'] ?? '不明'); ?>
</p>

</div>

<?php endforeach; ?>

<a class="back-btn" href="menu.php">
メニューへ戻る
</a>

</div>

</body>
</html>