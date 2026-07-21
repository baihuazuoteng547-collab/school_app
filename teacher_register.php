<?php
require_once 'config.php';

// ログインしていない場合はログインページへ
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

// 管理者以外はメニューへ戻す
$role_id = isset($_SESSION['role_id']) ? (int)$_SESSION['role_id'] : 0;

if ($role_id !== 3) {
    header('Location: menu.php');
    exit;
}

$error = '';
$success = '';

// 学科一覧を取得
$deptStmt = $pdo->query("
    SELECT department_id, department_name
    FROM departments
    ORDER BY department_id
");
$departments = $deptStmt->fetchAll(PDO::FETCH_ASSOC);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $login_id = $_POST['login_id'] ?? '';
    $password = $_POST['password'] ?? '';
    $name = $_POST['name'] ?? '';
    $email = $_POST['email'] ?? '';
    $department_id = $_POST['department_id'] ?? '';

    if ($login_id === '' || $password === '' || $name === '' || $email === '' || $department_id === '') {
        $error = 'すべての項目を入力してください。';
    } else {
        try {
            $pdo->beginTransaction();

            // ログインIDの重複チェック
            $checkStmt = $pdo->prepare("
                SELECT COUNT(*) 
                FROM users 
                WHERE login_id = ?
            ");
            $checkStmt->execute([$login_id]);
            $count = $checkStmt->fetchColumn();

            if ($count > 0) {
                $error = 'このログインIDはすでに使われています。';
                $pdo->rollBack();
            } else {

                // users テーブルに教員ユーザーを登録
                $userStmt = $pdo->prepare("
                    INSERT INTO users 
                        (role_id, login_id, password_hash, name, email, status)
                    VALUES
                        (2, ?, ?, ?, ?, 'active')
                ");

                $userStmt->execute([
                    $login_id,
                    password_hash($password, PASSWORD_DEFAULT),
                    $name,
                    $email
                ]);

                $user_id = $pdo->lastInsertId();

                // teachers テーブルに教員情報を登録
                $teacherStmt = $pdo->prepare("
                    INSERT INTO teachers
                        (user_id, department_id)
                    VALUES
                        (?, ?)
                ");

                $teacherStmt->execute([
                    $user_id,
                    $department_id
                ]);

                $pdo->commit();

                $success = '教員登録が完了しました。';

                // 入力欄を空にする
                $login_id = '';
                $password = '';
                $name = '';
                $email = '';
                $department_id = '';
            }

        } catch (Exception $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            $error = '登録中にエラーが発生しました。';
        }
    }
}
?>

<!DOCTYPE html>
<html lang="ja">
<head>
<meta charset="UTF-8">
<title>教員登録</title>

<style>
body {
    margin: 0;
    padding: 0;
    font-family: "Yu Gothic", "Meiryo", sans-serif;
    background: #f4f7fb;
    color: #222;
}

.container {
    max-width: 700px;
    margin: 40px auto;
    padding: 20px;
}

.page-title {
    text-align: center;
    font-size: 36px;
    margin-bottom: 25px;
}

.card {
    background: #ffffff;
    padding: 30px;
    border-radius: 16px;
    box-shadow: 0 5px 14px rgba(0,0,0,0.10);
    border-top: 6px solid #e74c3c;
}

label {
    display: block;
    margin-top: 16px;
    margin-bottom: 6px;
    font-weight: bold;
}

input,
select {
    width: 100%;
    padding: 12px;
    font-size: 16px;
    box-sizing: border-box;
    border: 1px solid #ccc;
    border-radius: 8px;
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

.message-success {
    color: green;
    background: #eaffea;
    padding: 12px;
    border-radius: 8px;
    text-align: center;
}

.back-btn {
    display: inline-block;
    margin-top: 25px;
    padding: 12px 20px;
    background: #777;
    color: white;
    text-decoration: none;
    border-radius: 8px;
}

.back-btn:hover {
    background: #555;
}

.note {
    font-size: 14px;
    color: #666;
    margin-top: 8px;
}
</style>
</head>

<body>

<div class="container">

    <h1 class="page-title">教員登録</h1>

    <div class="card">

        <?php if ($error): ?>
            <p class="message-error">
                <?php echo htmlspecialchars($error, ENT_QUOTES, 'UTF-8'); ?>
            </p>
        <?php endif; ?>

        <?php if ($success): ?>
            <p class="message-success">
                <?php echo htmlspecialchars($success, ENT_QUOTES, 'UTF-8'); ?>
            </p>
        <?php endif; ?>

        <form method="post">

            <label>ログインID</label>
            <input 
                type="text" 
                name="login_id" 
                required
                value="<?php echo htmlspecialchars($login_id ?? '', ENT_QUOTES, 'UTF-8'); ?>"
            >

            <label>パスワード</label>
            <input 
                type="password" 
                name="password" 
                required
            >
            <p class="note">※ 教員がログインするときに使うパスワードです。</p>

            <label>教員名</label>
            <input 
                type="text" 
                name="name" 
                required
                value="<?php echo htmlspecialchars($name ?? '', ENT_QUOTES, 'UTF-8'); ?>"
            >

            <label>メールアドレス</label>
            <input 
                type="email" 
                name="email" 
                required
                value="<?php echo htmlspecialchars($email ?? '', ENT_QUOTES, 'UTF-8'); ?>"
            >

            <label>学科</label>
            <select name="department_id" required>
                <option value="">選択してください</option>

                <?php foreach ($departments as $dept): ?>
                    <option 
                        value="<?php echo htmlspecialchars($dept['department_id'], ENT_QUOTES, 'UTF-8'); ?>"
                        <?php if (($department_id ?? '') == $dept['department_id']) echo 'selected'; ?>
                    >
                        <?php echo htmlspecialchars($dept['department_name'], ENT_QUOTES, 'UTF-8'); ?>
                    </option>
                <?php endforeach; ?>

            </select>

            <button type="submit">教員を登録する</button>

        </form>

    </div>

    <a class="back-btn" href="menu.php">メニューに戻る</a>

</div>

</body>
</html>