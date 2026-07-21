<?php
require_once 'config.php';
require_once 'admin_common.php';

require_admin($pdo);

$teacher_id = filter_input(INPUT_GET, 'teacher_id', FILTER_VALIDATE_INT);

if (!$teacher_id) {
    http_response_code(400);
    exit('教員が指定されていません。');
}

$stmt = $pdo->prepare("
    SELECT
        t.teacher_id,
        t.user_id,
        t.department_id,
        t.lab_room,
        t.office_room,
        t.teams_chat_url,
        t.profile_text,
        u.name,
        u.email,
        u.status
    FROM teachers t
    JOIN users u ON t.user_id = u.user_id
    WHERE t.teacher_id = ?
");
$stmt->execute([$teacher_id]);
$teacher = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$teacher) {
    http_response_code(404);
    exit('教員が見つかりません。');
}

$departments = $pdo->query("SELECT department_id, department_name FROM departments ORDER BY department_id")->fetchAll(PDO::FETCH_ASSOC);

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $name           = trim($_POST['name'] ?? '');
    $email          = trim($_POST['email'] ?? '');
    $department_id  = $_POST['department_id'] ?? '';
    $lab_room       = trim($_POST['lab_room'] ?? '');
    $office_room    = trim($_POST['office_room'] ?? '');
    $teams_chat_url = trim($_POST['teams_chat_url'] ?? '');
    $profile_text   = trim($_POST['profile_text'] ?? '');
    $status         = $_POST['status'] ?? 'active';

    $teacher = array_merge($teacher, compact(
        'name', 'email', 'department_id', 'lab_room', 'office_room', 'teams_chat_url', 'profile_text', 'status'
    ));

    if ($name === '' || $email === '') {
        $error = '氏名とメールアドレスは必須です。';
    } else {
        $pdo->beginTransaction();

        $stmt = $pdo->prepare("UPDATE users SET name = ?, email = ?, status = ? WHERE user_id = ?");
        $stmt->execute([$name, $email, $status, $teacher['user_id']]);

        $stmt = $pdo->prepare("
            UPDATE teachers
            SET department_id = ?, lab_room = ?, office_room = ?, teams_chat_url = ?, profile_text = ?
            WHERE teacher_id = ?
        ");
        $stmt->execute([
            $department_id !== '' ? $department_id : null,
            $lab_room !== '' ? $lab_room : null,
            $office_room !== '' ? $office_room : null,
            $teams_chat_url !== '' ? $teams_chat_url : null,
            $profile_text !== '' ? $profile_text : null,
            $teacher_id,
        ]);

        $pdo->commit();

        header('Location: teacher_save_done.php?teacher_id=' . $teacher_id);
        exit;
    }
}
?>
<!DOCTYPE html>
<html lang="ja">
<head>
<meta charset="UTF-8">
<title>教員情報編集</title>
<style>
body {
    font-family: "Yu Gothic", "Meiryo", sans-serif;
    background: #f4f7fb;
    margin: 0;
    padding: 40px;
}
.container {
    max-width: 650px;
    margin: auto;
}
.card {
    background: white;
    padding: 30px;
    border-radius: 16px;
    box-shadow: 0 5px 14px rgba(0,0,0,0.1);
    border-top: 6px solid #e74c3c;
}
h1 {
    text-align: center;
    font-size: 30px;
    margin-top: 0;
}
label {
    display: block;
    margin-top: 16px;
    margin-bottom: 6px;
    font-weight: bold;
}
input, select, textarea {
    width: 100%;
    padding: 12px;
    font-size: 16px;
    box-sizing: border-box;
    border: 1px solid #ccc;
    border-radius: 8px;
    font-family: inherit;
}
textarea {
    resize: vertical;
}
button {
    width: 100%;
    margin-top: 25px;
    padding: 14px;
    font-size: 16px;
    background: #e74c3c;
    color: white;
    border: none;
    border-radius: 8px;
    cursor: pointer;
}
button:hover {
    background: #c0392b;
}
.message-error {
    color: red;
    background: #ffecec;
    padding: 12px;
    border-radius: 8px;
    text-align: center;
}
.back-btn {
    display: inline-block;
    margin-top: 20px;
    padding: 12px 20px;
    background: #777;
    color: white;
    text-decoration: none;
    border-radius: 8px;
}
</style>
</head>
<body>

<div class="container">
    <h1>教員情報編集</h1>

    <div class="card">

        <?php if ($error): ?>
            <p class="message-error"><?php echo htmlspecialchars($error, ENT_QUOTES, 'UTF-8'); ?></p>
        <?php endif; ?>

        <form method="post">

            <label>氏名</label>
            <input type="text" name="name" required value="<?php echo htmlspecialchars($teacher['name'], ENT_QUOTES, 'UTF-8'); ?>">

            <label>メールアドレス</label>
            <input type="email" name="email" required value="<?php echo htmlspecialchars($teacher['email'], ENT_QUOTES, 'UTF-8'); ?>">

            <label>学科</label>
            <select name="department_id">
                <option value="">未設定</option>
                <?php foreach ($departments as $d): ?>
                    <option value="<?php echo $d['department_id']; ?>" <?php echo (string)$teacher['department_id'] === (string)$d['department_id'] ? 'selected' : ''; ?>>
                        <?php echo htmlspecialchars($d['department_name'], ENT_QUOTES, 'UTF-8'); ?>
                    </option>
                <?php endforeach; ?>
            </select>

            <label>研究室</label>
            <input type="text" name="lab_room" value="<?php echo htmlspecialchars($teacher['lab_room'] ?? '', ENT_QUOTES, 'UTF-8'); ?>">

            <label>オフィス</label>
            <input type="text" name="office_room" value="<?php echo htmlspecialchars($teacher['office_room'] ?? '', ENT_QUOTES, 'UTF-8'); ?>">

            <label>Teamsチャットリンク</label>
            <input type="text" name="teams_chat_url" value="<?php echo htmlspecialchars($teacher['teams_chat_url'] ?? '', ENT_QUOTES, 'UTF-8'); ?>">

            <label>プロフィール</label>
            <textarea name="profile_text" rows="4"><?php echo htmlspecialchars($teacher['profile_text'] ?? '', ENT_QUOTES, 'UTF-8'); ?></textarea>

            <label>状態</label>
            <select name="status">
                <option value="active" <?php echo $teacher['status'] === 'active' ? 'selected' : ''; ?>>active（有効）</option>
                <option value="inactive" <?php echo $teacher['status'] === 'inactive' ? 'selected' : ''; ?>>inactive（無効）</option>
            </select>

            <button type="submit">更新する</button>

        </form>

    </div>

    <a class="back-btn" href="teacher_manage.php">教員情報管理へ戻る</a>
</div>

</body>
</html>
