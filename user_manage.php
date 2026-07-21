<?php
require_once 'config.php';
require_once 'admin_common.php';

require_admin($pdo);

$stmt = $pdo->query("
    SELECT user_id, login_id, name, email, role_id, status
    FROM users
    ORDER BY user_id
");
$users = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="ja">
<head>
<meta charset="UTF-8">
<title>ユーザー管理</title>
<style>
body {
    font-family: "Yu Gothic", "Meiryo", sans-serif;
    background: #f4f7fb;
    margin: 0;
    padding: 40px;
}
.container {
    max-width: 1100px;
    margin: auto;
    background: white;
    padding: 30px;
    border-radius: 16px;
    box-shadow: 0 5px 14px rgba(0,0,0,0.1);
}
h1 {
    border-left: 6px solid #e74c3c;
    padding-left: 12px;
}
.top-actions {
    text-align: right;
    margin-top: 15px;
}
.new-btn {
    display: inline-block;
    padding: 10px 18px;
    background: #e74c3c;
    color: white;
    text-decoration: none;
    border-radius: 8px;
}
.new-btn:hover {
    background: #c0392b;
}
table {
    width: 100%;
    border-collapse: collapse;
    margin-top: 20px;
}
th, td {
    border: 1px solid #ddd;
    padding: 12px;
    text-align: center;
}
th {
    background: #ffecec;
}
.status-active {
    color: #2f9e44;
    font-weight: bold;
}
.status-inactive {
    color: #999;
}
.edit-link {
    color: #4a90e2;
    text-decoration: none;
    font-weight: bold;
}
.edit-link:hover {
    text-decoration: underline;
}
.back {
    display: inline-block;
    margin-top: 25px;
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
    <h1>ユーザー管理</h1>

    <div class="top-actions">
        <a class="new-btn" href="user_edit.php">＋ 新規ユーザー登録</a>
    </div>

    <table>
        <tr>
            <th>ID</th>
            <th>ログインID</th>
            <th>名前</th>
            <th>メール</th>
            <th>権限</th>
            <th>状態</th>
            <th>操作</th>
        </tr>

        <?php foreach ($users as $u): ?>
            <tr>
                <td><?php echo htmlspecialchars($u['user_id'], ENT_QUOTES, 'UTF-8'); ?></td>
                <td><?php echo htmlspecialchars($u['login_id'], ENT_QUOTES, 'UTF-8'); ?></td>
                <td><?php echo htmlspecialchars($u['name'], ENT_QUOTES, 'UTF-8'); ?></td>
                <td><?php echo htmlspecialchars($u['email'], ENT_QUOTES, 'UTF-8'); ?></td>
                <td><?php echo htmlspecialchars(admin_role_name((int)$u['role_id']), ENT_QUOTES, 'UTF-8'); ?></td>
                <td class="status-<?php echo htmlspecialchars($u['status'], ENT_QUOTES, 'UTF-8'); ?>">
                    <?php echo htmlspecialchars($u['status'], ENT_QUOTES, 'UTF-8'); ?>
                </td>
                <td>
                    <a class="edit-link" href="user_edit.php?user_id=<?php echo $u['user_id']; ?>">編集</a>
                </td>
            </tr>
        <?php endforeach; ?>
    </table>

    <a class="back" href="menu.php">メニューに戻る</a>
</div>

</body>
</html>
