<?php
require_once 'config.php';  // ← ここで session_start() が実行される
require_once 'access_log_common.php';

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $login_id = $_POST['login_id'] ?? '';
    $password = $_POST['password'] ?? '';

    // status = active のユーザーだけログイン可能
    $sql = "SELECT * FROM users WHERE login_id = ? AND status = 'active'";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$login_id]);
    $user = $stmt->fetch();

    // パスワード照合（password_hash方式）
    if ($user && password_verify($password, $user['password_hash'])) {

        $_SESSION['user_id'] = $user['user_id'];
        $_SESSION['role_id'] = $user['role_id'];
        $_SESSION['name'] = $user['name'];

        record_access_log($pdo, (int)$user['user_id'], 'ログイン成功');

       if ((int)$user['role_id'] === 3) {

    header('Location: menu.php');

} elseif ((int)$user['role_id'] === 2) {

    header('Location: teacher_menu.php');

} else {

    header('Location: menu.php');
}

exit;

    } else {
        $error = 'IDまたはパスワードが正しくありません';
        record_access_log($pdo, $user['user_id'] ?? null, 'ログイン失敗（ID: ' . $login_id . '）');
    }
}
?>
<!DOCTYPE html>
<html lang="ja">
<head>
<meta charset="UTF-8">
<title>ログイン</title>

<style>
* {
    box-sizing: border-box;
}

body {
    margin: 0;
    min-height: 100vh;
    display: flex;
    align-items: center;
    justify-content: center;
    padding: 20px;
    font-family: "Yu Gothic", "Meiryo", sans-serif;
    background: linear-gradient(160deg, #eef3fb 0%, #e4ecf9 100%);
}

.login-card {
    width: 100%;
    max-width: 380px;
    background: #ffffff;
    border-radius: 20px;
    padding: 40px 36px;
    box-shadow: 0 12px 32px rgba(30, 60, 110, 0.12);
    text-align: center;
}

.brand-icon {
    width: 64px;
    height: 64px;
    margin: 0 auto 16px;
    border-radius: 16px;
    background: #4a90e2;
    color: #ffffff;
    font-size: 30px;
    display: flex;
    align-items: center;
    justify-content: center;
}

.login-card h2 {
    margin: 0 0 6px;
    font-size: 24px;
    color: #222;
}

.subtitle {
    margin: 0 0 28px;
    font-size: 14px;
    color: #8a92a1;
}

.error-banner {
    background: #fdecea;
    color: #c0392b;
    border-radius: 10px;
    padding: 12px 14px;
    font-size: 14px;
    margin-bottom: 20px;
    text-align: left;
}

.field {
    text-align: left;
    margin-bottom: 18px;
}

.field label {
    display: block;
    font-size: 13px;
    font-weight: bold;
    color: #555;
    margin-bottom: 6px;
}

.field input {
    width: 100%;
    padding: 13px 14px;
    font-size: 15px;
    border: 1px solid #dde3ee;
    border-radius: 10px;
    background: #f9fafc;
    transition: border-color .15s, background .15s;
}

.field input:focus {
    outline: none;
    border-color: #4a90e2;
    background: #ffffff;
}

.submit-btn {
    width: 100%;
    margin-top: 8px;
    padding: 14px;
    font-size: 16px;
    font-weight: bold;
    background: #4a90e2;
    color: white;
    border: none;
    border-radius: 10px;
    cursor: pointer;
    transition: background .15s;
}

.submit-btn:hover {
    background: #357abd;
}

.register-link {
    display: block;
    margin-top: 24px;
    font-size: 14px;
    color: #4a90e2;
    text-decoration: none;
}

.register-link:hover {
    text-decoration: underline;
}
</style>

</head>
<body>

<div class="login-card">

    <div class="brand-icon">🎓</div>
    <h2>教員面談予約システム</h2>
    <p class="subtitle">ログインしてください</p>

    <?php if ($error): ?>
        <div class="error-banner"><?php echo htmlspecialchars($error, ENT_QUOTES, 'UTF-8'); ?></div>
    <?php endif; ?>

    <form method="post">

        <div class="field">
            <label for="login_id">ログインID</label>
            <input type="text" id="login_id" name="login_id" placeholder="ログインIDを入力" required autofocus>
        </div>

        <div class="field">
            <label for="password">パスワード</label>
            <input type="password" id="password" name="password" placeholder="パスワードを入力" required>
        </div>

        <button type="submit" class="submit-btn">ログイン</button>

    </form>

    <a href="register.php" class="register-link">新規会員登録はこちら</a>

</div>

</body>
</html>
