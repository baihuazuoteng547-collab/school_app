<?php
require_once 'config.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$keyword = $_GET['keyword'] ?? '';
$department_id = $_GET['department_id'] ?? '';
$mood = $_GET['mood'] ?? '';

$deptStmt = $pdo->query("
    SELECT department_id, department_name
    FROM departments
    ORDER BY department_name
");

$departments = $deptStmt->fetchAll(PDO::FETCH_ASSOC);

$sql = "
SELECT
    t.teacher_id,
    u.name,
    d.department_name,
    ts.available_status,
    ts.mood
FROM teachers t
JOIN users u
    ON t.user_id = u.user_id
LEFT JOIN departments d
    ON t.department_id = d.department_id
LEFT JOIN teacher_statuses ts
    ON t.teacher_id = ts.teacher_id
WHERE u.status = 'active'
";

$params = [];

if ($keyword !== '') {
    $sql .= " AND u.name LIKE ? ";
    $params[] = "%{$keyword}%";
}

if ($department_id !== '') {
    $sql .= " AND t.department_id = ? ";
    $params[] = $department_id;
}

if ($mood !== '') {
    $sql .= " AND ts.mood = ? ";
    $params[] = $mood;
}

$sql .= " ORDER BY u.name";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);

$teachers = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="ja">
<head>
<meta charset="UTF-8">
<title>教員検索</title>

<style>
/* ここは元のCSSそのまま */
body{
    margin:0;
    padding:40px;
    background:#f4f7fb;
    font-family:"Yu Gothic","Meiryo",sans-serif;
}

.container{
    max-width:1200px;
    margin:auto;
}

.page-title{
    text-align:center;
    font-size:40px;
    margin-bottom:30px;
}

.search-box{
    background:white;
    padding:25px;
    border-radius:16px;
    box-shadow:0 4px 12px rgba(0,0,0,.1);
    margin-bottom:30px;
}

.search-box h2{
    margin-top:0;
}

.form-group{
    margin-bottom:15px;
}

label{
    display:block;
    margin-bottom:5px;
    font-weight:bold;
}

input,
select{
    width:100%;
    padding:12px;
    box-sizing:border-box;
    border:1px solid #ccc;
    border-radius:8px;
}

.search-btn{
    display:block;
    margin:20px auto 0;
    padding:12px 30px;
    border:none;
    border-radius:8px;
    background:#4a90e2;
    color:white;
    cursor:pointer;
    font-size:16px;
}

.search-btn:hover{
    background:#357abd;
}

.teacher-grid{
    display:grid;
    grid-template-columns:repeat(auto-fill,minmax(320px,1fr));
    gap:20px;
}

.teacher-card{
    background:white;
    padding:20px;
    border-radius:16px;
    box-shadow:0 4px 12px rgba(0,0,0,.1);
    border-top:6px solid #4a90e2;
    min-height:250px;

    display:flex;
    flex-direction:column;
}

.teacher-name{
    font-size:26px;
    font-weight:bold;
    margin-bottom:15px;
}

.teacher-info{
    margin-bottom:10px;
}

.detail-btn{
    margin-top:auto;
    display:block;
    text-align:center;
    padding:12px;
    border-radius:8px;
    text-decoration:none;
    background:#4a90e2;
    color:white;
}

.detail-btn:hover{
    background:#357abd;
}

.back-btn{
    display:inline-block;
    margin-top:30px;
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

<h1 class="page-title">教員検索</h1>

<div class="search-box">

<h2>絞り込み条件</h2>

<form method="get">

<div class="form-group">
<label>教員名</label>
<input
type="text"
name="keyword"
value="<?php echo htmlspecialchars($keyword, ENT_QUOTES, 'UTF-8'); ?>"
placeholder="教員名を入力">
</div>

<div class="form-group">
<label>学科</label>
<select name="department_id">
<option value="">すべて</option>
<?php foreach($departments as $dept): ?>
<option
value="<?php echo $dept['department_id']; ?>"
<?php if($department_id == $dept['department_id']) echo 'selected'; ?>>
<?php echo htmlspecialchars($dept['department_name']); ?>
</option>
<?php endforeach; ?>
</select>
</div>

<div class="form-group">
<label>機嫌</label>
<select name="mood">
<option value="">すべて</option>
<option value="良い" <?php if($mood=="良い") echo "selected"; ?>>😊 良い</option>
<option value="普通" <?php if($mood=="普通") echo "selected"; ?>>😐 普通</option>
<option value="悪い" <?php if($mood=="悪い") echo "selected"; ?>>😞 悪い</option>
</select>
</div>

<button type="submit" class="search-btn">
🔍 検索する
</button>

</form>

</div>

<div class="teacher-grid">

<?php foreach($teachers as $teacher): ?>
<div class="teacher-card">

<div class="teacher-name">
<?php echo htmlspecialchars($teacher['name']); ?>
</div>

<div class="teacher-info">
学科：
<?php echo htmlspecialchars($teacher['department_name'] ?? '未設定'); ?>
</div>

<div class="teacher-info">
状態：
<?php echo htmlspecialchars($teacher['available_status'] ?? '不明'); ?>
</div>

<div class="teacher-info">
機嫌：
<?php echo htmlspecialchars($teacher['mood'] ?? '不明'); ?>
</div>

<!-- 修正済み：正しいリンク -->
<a class="detail-btn"
href="teacher_detail.php?teacher_id=<?php echo $teacher['teacher_id']; ?>">
詳細を見る
</a>

</div>
<?php endforeach; ?>

</div>

</div>

</body>
</html>
