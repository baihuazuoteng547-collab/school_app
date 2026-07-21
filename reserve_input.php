<?php
require_once 'config.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

if ((int)$_SESSION['role_id'] !== 1) { // 学生のみ予約可能
    header('Location: menu.php');
    exit;
}

$teacher_id = $_GET['teacher_id'] ?? '';

if ($teacher_id === '') {
    exit('教員が指定されていません。');
}

$prefill_date = $_GET['date'] ?? '';

/* 教員取得 */
$stmt = $pdo->prepare("
    SELECT
        t.teacher_id,
        u.name
    FROM teachers t
    JOIN users u
        ON t.user_id = u.user_id
    WHERE t.teacher_id = ?
");
$stmt->execute([$teacher_id]);
$teacher = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$teacher) {
    exit('教員が見つかりません。');
}

/* 学生取得 */
$stmt = $pdo->prepare("
    SELECT student_id
    FROM students
    WHERE user_id = ?
");
$stmt->execute([$_SESSION['user_id']]);
$student = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$student) {
    exit('学生情報が見つかりません。');
}

/* 予約登録 */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $appointment_date = $_POST['appointment_date'] ?? '';
    $appointment_time = $_POST['appointment_time'] ?? '';
    $reason = trim($_POST['reason'] ?? '');

    $stmt = $pdo->prepare("
        INSERT INTO appointments
        (
            teacher_id,
            student_id,
            appointment_date,
            appointment_time,
            reason,
            status
        )
        VALUES (?, ?, ?, ?, ?, ?)
    ");

    $stmt->execute([
        $teacher_id,
        $student['student_id'],
        $appointment_date,
        $appointment_time,
        $reason,
        '申請中'
    ]);

    header('Location: reserve_done.php');
    exit;
}
?>
<!DOCTYPE html>
<html lang="ja">
<head>
<meta charset="UTF-8">
<title>予約入力</title>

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
    padding:30px;
    border-radius:16px;
    box-shadow:0 4px 12px rgba(0,0,0,.1);
}

h1{
    text-align:center;
    margin-bottom:25px;
    font-size:32px;
}

label{
    display:block;
    margin-top:20px;
    font-weight:bold;
}

input,
textarea{
    width:100%;
    padding:12px;
    border-radius:8px;
    border:1px solid #ccc;
    box-sizing:border-box;
    margin-top:5px;
}

button{
    margin-top:25px;
    padding:12px 20px;
    border:none;
    border-radius:8px;
    background:#27ae60;
    color:white;
    cursor:pointer;
    font-size:16px;
}

button:hover{
    background:#1f8a4d;
}

.back-btn{
    display:inline-block;
    margin-top:25px;
    margin-right:10px;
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

<h1>予約入力</h1>

<p>
担当教員：
<strong><?php echo htmlspecialchars($teacher['name'], ENT_QUOTES, 'UTF-8'); ?></strong>
</p>

<form method="post">

<label>希望日</label>
<input type="date" name="appointment_date" required value="<?php echo htmlspecialchars($prefill_date, ENT_QUOTES, 'UTF-8'); ?>">

<label>希望時間</label>
<input type="time" name="appointment_time" required>

<label>相談内容</label>
<textarea name="reason" rows="5" required></textarea>

<button type="submit">
予約を確定する
</button>

</form>

<a href="teacher_availability.php?teacher_id=<?php echo $teacher_id; ?>" class="back-btn">
空き状況へ戻る
</a>

<a href="teachers.php" class="back-btn">
教員一覧へ戻る
</a>

</div>

</div>

</body>
</html>
