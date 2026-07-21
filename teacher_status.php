<?php
require_once 'config.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

if ((int)$_SESSION['role_id'] !== 2) {
    header('Location: teacher_menu.php');
    exit;
}

$user_id = $_SESSION['user_id'];

$stmt = $pdo->prepare("
    SELECT teacher_id
    FROM teachers
    WHERE user_id = ?
");
$stmt->execute([$user_id]);
$teacher = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$teacher) {
    exit('教員情報が見つかりません。');
}

$teacher_id = $teacher['teacher_id'];
$success = '';

/* 現在の設定取得 */
$stmt = $pdo->prepare("
    SELECT available_status, mood
    FROM teacher_statuses
    WHERE teacher_id = ?
");
$stmt->execute([$teacher_id]);
$current = $stmt->fetch(PDO::FETCH_ASSOC);

$current_status = $current['available_status'] ?? '相談可能';
$current_mood   = $current['mood'] ?? '普通';

/* 保存処理 */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $status = $_POST['available_status'] ?? $current_status;
    $mood   = $_POST['mood'] ?? $current_mood;

    $check = $pdo->prepare("
        SELECT teacher_id
        FROM teacher_statuses
        WHERE teacher_id = ?
    ");
    $check->execute([$teacher_id]);

    if ($check->fetch()) {
        $update = $pdo->prepare("
            UPDATE teacher_statuses
            SET
                available_status = ?,
                mood = ?
            WHERE teacher_id = ?
        ");
        $update->execute([
            $status,
            $mood,
            $teacher_id
        ]);
    } else {
        $insert = $pdo->prepare("
            INSERT INTO teacher_statuses
            (
                teacher_id,
                available_status,
                mood
            )
            VALUES
            (
                ?, ?, ?
            )
        ");
        $insert->execute([
            $teacher_id,
            $status,
            $mood
        ]);
    }

    $current_status = $status;
    $current_mood   = $mood;
    $success        = '対応状況を更新しました。';
}
?>
<!DOCTYPE html>
<html lang="ja">
<head>
<meta charset="UTF-8">
<title>対応状況管理</title>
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
    margin-bottom:30px;
}
.form-group{
    margin-bottom:25px;
}
label{
    display:block;
    font-weight:bold;
    margin-bottom:10px;
}
select{
    width:100%;
    padding:12px;
    border-radius:8px;
    border:1px solid #ccc;
}
.success{
    background:#e8ffe8;
    color:#008000;
    padding:12px;
    border-radius:8px;
    margin-bottom:20px;
}
.update-btn{
    display:block;
    margin:20px auto 0;
    padding:12px 30px;
    border:none;
    border-radius:8px;
    background:#4a90e2;
    color:white;
    cursor:pointer;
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
.back-btn:hover{
    background:#555;
}
</style>
</head>
<body>

<div class="container">
<div class="card">

<h1>対応状況管理</h1>

<?php if ($success): ?>
<div class="success">
    <?php echo htmlspecialchars($success, ENT_QUOTES, 'UTF-8'); ?>
</div>
<?php endif; ?>

<form method="post">

<div class="form-group">
<label>現在の対応状況を設定してください</label>
<select name="available_status">
    <option value="相談可能"
        <?php if ($current_status === '相談可能') echo 'selected'; ?>>
        相談可能
    </option>
    <option value="対応中"
        <?php if ($current_status === '対応中') echo 'selected'; ?>>
        対応中
    </option>
    <option value="対応不可"
        <?php if ($current_status === '対応不可') echo 'selected'; ?>>
        対応不可
    </option>
</select>
</div>

<div class="form-group">
<label>現在の機嫌を設定してください</label>
<select name="mood">
    <option value="良い"
        <?php if ($current_mood === '良い') echo 'selected'; ?>>
        良い
    </option>
    <option value="普通"
        <?php if ($current_mood === '普通') echo 'selected'; ?>>
        普通
    </option>
    <option value="悪い"
        <?php if ($current_mood === '悪い') echo 'selected'; ?>>
        悪い
    </option>
</select>
</div>

<button type="submit" class="update-btn">
    更新する
</button>

</form>

<a href="teacher_menu.php" class="back-btn">
    教員メニューへ戻る
</a>

</div>
</div>

</body>
</html>
