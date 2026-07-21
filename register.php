<?php
require_once 'config.php';

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $login_id = $_POST['login_id'];
    $password = $_POST['password'];
    $name = $_POST['name'];
    $email = $_POST['email'];
    $student_number = $_POST['student_number'];
    $department_id = $_POST['department_id'];

    if ($login_id === '' || $password === '' || $name === '' || $email === '') {
        $error = 'すべての項目を入力してください';
    } else {

        $checkStmt = $pdo->prepare("SELECT COUNT(*) FROM users WHERE login_id = ?");
        $checkStmt->execute([$login_id]);

        $checkEmailStmt = $pdo->prepare("SELECT COUNT(*) FROM users WHERE email = ?");
        $checkEmailStmt->execute([$email]);

        $checkNumberStmt = $pdo->prepare("SELECT COUNT(*) FROM students WHERE student_number = ?");
        $checkNumberStmt->execute([$student_number]);

        if ($checkStmt->fetchColumn() > 0) {
            $error = 'このログインIDはすでに使われています。';
        } elseif ($checkEmailStmt->fetchColumn() > 0) {
            $error = 'このメールアドレスはすでに使われています。';
        } elseif ($student_number !== '' && $checkNumberStmt->fetchColumn() > 0) {
            $error = 'この学籍番号はすでに登録されています。';
        } else {
            try {
                $pdo->beginTransaction();

                // users 登録
                $stmt = $pdo->prepare("
                    INSERT INTO users (role_id, login_id, password_hash, name, email)
                    VALUES (1, ?, ?, ?, ?)
                ");
                $stmt->execute([
                    $login_id,
                    password_hash($password, PASSWORD_DEFAULT),
                    $name,
                    $email
                ]);

                $user_id = $pdo->lastInsertId();

                // students 登録
                $stmt2 = $pdo->prepare("
                    INSERT INTO students (user_id, student_number, department_id)
                    VALUES (?, ?, ?)
                ");
                $stmt2->execute([
                    $user_id,
                    $student_number,
                    $department_id
                ]);

                $pdo->commit();
                $success = '登録が完了しました。ログインしてください。';

            } catch (Exception $e) {
                $pdo->rollBack();
                $error = '登録中にエラーが発生しました。';
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="ja">
<head>
<meta charset="UTF-8">
<title>新規会員登録</title>
<link rel="stylesheet" href="style.css">
</head>
<body>

<h2>新規会員登録（学生）</h2>

<div class="card">

<?php if ($error): ?>
    <p style="color:red;"><?php echo htmlspecialchars($error, ENT_QUOTES, 'UTF-8'); ?></p>
<?php endif; ?>

<?php if ($success): ?>
    <p style="color:green;"><?php echo htmlspecialchars($success, ENT_QUOTES, 'UTF-8'); ?></p>
    <button onclick="location.href='login.php'">ログインへ戻る</button>
<?php endif; ?>

<form method="post">
    <label>ログインID</label>
    <input type="text" name="login_id">

    <label>パスワード</label>
    <input type="password" name="password">

    <label>氏名</label>
    <input type="text" name="name">

    <label>メールアドレス</label>
    <input type="email" name="email">

    <label>学籍番号</label>
    <input type="text" name="student_number">

    <label>学科</label>
    <select name="department_id">
        <option value="1">情報科</option>
        <option value="2">機械科</option>
        <option value="3">電気電子科</option>
        <option value="4">化学生物科</option>
    </select>

    <button type="submit">登録する</button>
</form>

</div>
</body>
</html>
