<?php
require_once 'config.php';
require_once 'admin_common.php';

require_admin($pdo);

$user_id = filter_input(INPUT_GET, 'user_id', FILTER_VALIDATE_INT);
$is_new  = !$user_id;

$user = [
    'login_id' => '',
    'name'     => '',
    'email'    => '',
    'role_id'  => '1',
    'status'   => 'active',
];

if (!$is_new) {
    $stmt = $pdo->prepare("SELECT user_id, login_id, name, email, role_id, status FROM users WHERE user_id = ?");
    $stmt->execute([$user_id]);
    $found = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$found) {
        http_response_code(404);
        exit('ユーザーが見つかりません。');
    }

    $user = $found;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $login_id = trim($_POST['login_id'] ?? '');
    $name     = trim($_POST['name'] ?? '');
    $email    = trim($_POST['email'] ?? '');
    $role_id  = $_POST['role_id'] ?? '';
    $status   = $_POST['status'] ?? 'active';
    $password = $_POST['password'] ?? '';

    $user = compact('login_id', 'name', 'email', 'role_id', 'status');

    if ($login_id === '' || $name === '' || $email === '' || $role_id === '') {
        $error = 'すべての必須項目を入力してください。';
    } elseif ($is_new && $password === '') {
        $error = '新規登録にはパスワードを入力してください。';
    } else {

        $checkStmt = $pdo->prepare("SELECT COUNT(*) FROM users WHERE login_id = ? AND user_id != ?");
        $checkStmt->execute([$login_id, $user_id ?: 0]);

        if ($checkStmt->fetchColumn() > 0) {
            $error = 'このログインIDはすでに使われています。';
        } else {

            if ($is_new) {
                $stmt = $pdo->prepare("
                    INSERT INTO users (role_id, login_id, password_hash, name, email, status)
                    VALUES (?, ?, ?, ?, ?, ?)
                ");
                $stmt->execute([
                    $role_id,
                    $login_id,
                    password_hash($password, PASSWORD_DEFAULT),
                    $name,
                    $email,
                    $status,
                ]);
                $user_id = (int)$pdo->lastInsertId();
            } else {

                if ($password !== '') {
                    $stmt = $pdo->prepare("
                        UPDATE users
                        SET role_id = ?, login_id = ?, name = ?, email = ?, status = ?, password_hash = ?
                        WHERE user_id = ?
                    ");
                    $stmt->execute([$role_id, $login_id, $name, $email, $status, password_hash($password, PASSWORD_DEFAULT), $user_id]);
                } else {
                    $stmt = $pdo->prepare("
                        UPDATE users
                        SET role_id = ?, login_id = ?, name = ?, email = ?, status = ?
                        WHERE user_id = ?
                    ");
                    $stmt->execute([$role_id, $login_id, $name, $email, $status, $user_id]);
                }
            }

            header('Location: user_save_done.php?user_id=' . $user_id);
            exit;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="ja">
<head>
<meta charset="UTF-8">
<title><?php echo $is_new ? 'ユーザー新規登録' : 'ユーザー編集'; ?></title>
<style>
body {
    font-family: "Yu Gothic", "Meiryo", sans-serif;
    background: #f4f7fb;
    margin: 0;
    padding: 40px;
}
.container {
    max-width: 600px;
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
input, select {
    width: 100%;
    padding: 12px;
    font-size: 16px;
    box-sizing: border-box;
    border: 1px solid #ccc;
    border-radius: 8px;
}
.note {
    font-size: 13px;
    color: #666;
    margin-top: 6px;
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
    <h1><?php echo $is_new ? 'ユーザー新規登録' : 'ユーザー編集'; ?></h1>

    <div class="card">

        <?php if ($error): ?>
            <p class="message-error"><?php echo htmlspecialchars($error, ENT_QUOTES, 'UTF-8'); ?></p>
        <?php endif; ?>

        <form method="post">

            <label>ログインID</label>
            <input type="text" name="login_id" required value="<?php echo htmlspecialchars($user['login_id'], ENT_QUOTES, 'UTF-8'); ?>">

            <label>パスワード<?php echo $is_new ? '' : '（変更する場合のみ入力）'; ?></label>
            <input type="password" name="password" <?php echo $is_new ? 'required' : ''; ?>>

            <label>氏名</label>
            <input type="text" name="name" required value="<?php echo htmlspecialchars($user['name'], ENT_QUOTES, 'UTF-8'); ?>">

            <label>メールアドレス</label>
            <input type="email" name="email" required value="<?php echo htmlspecialchars($user['email'], ENT_QUOTES, 'UTF-8'); ?>">

            <label>権限</label>
            <select name="role_id" required>
                <option value="1" <?php echo (string)$user['role_id'] === '1' ? 'selected' : ''; ?>>学生</option>
                <option value="2" <?php echo (string)$user['role_id'] === '2' ? 'selected' : ''; ?>>教員</option>
                <option value="3" <?php echo (string)$user['role_id'] === '3' ? 'selected' : ''; ?>>管理者</option>
            </select>

            <label>状態</label>
            <select name="status" required>
                <option value="active" <?php echo $user['status'] === 'active' ? 'selected' : ''; ?>>active（有効）</option>
                <option value="inactive" <?php echo $user['status'] === 'inactive' ? 'selected' : ''; ?>>inactive（無効）</option>
            </select>

            <button type="submit"><?php echo $is_new ? '登録する' : '更新する'; ?></button>

        </form>

    </div>

    <a class="back-btn" href="user_manage.php">ユーザー管理へ戻る</a>
</div>

</body>
</html>
