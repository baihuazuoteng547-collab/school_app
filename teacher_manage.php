<?php
require_once 'config.php';
require_once 'admin_common.php';

require_admin($pdo);

$stmt = $pdo->query("
    SELECT
        t.teacher_id,
        u.name,
        u.email,
        u.status,
        d.department_name
    FROM teachers t
    JOIN users u ON t.user_id = u.user_id
    LEFT JOIN departments d ON t.department_id = d.department_id
    ORDER BY t.teacher_id
");
$teachers = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="ja">
<head>
<meta charset="UTF-8">
<title>教員情報管理</title>
<style>
body {
    font-family: "Yu Gothic", "Meiryo", sans-serif;
    background: #f4f7fb;
    margin: 0;
    padding: 40px;
}
.container {
    max-width: 1000px;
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
.edit-link {
    color: #4a90e2;
    text-decoration: none;
    font-weight: bold;
}
.edit-link:hover {
    text-decoration: underline;
}
.empty {
    text-align: center;
    color: #666;
    padding: 30px 0;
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
    <h1>教員情報管理</h1>

    <div class="top-actions">
        <a class="new-btn" href="teacher_register.php">＋ 新規教員登録</a>
    </div>

    <?php if (!$teachers): ?>
        <div class="empty">登録されている教員はいません。</div>
    <?php else: ?>
    <table>
        <tr>
            <th>ID</th>
            <th>氏名</th>
            <th>メール</th>
            <th>学科</th>
            <th>状態</th>
            <th>操作</th>
        </tr>

        <?php foreach ($teachers as $t): ?>
            <tr>
                <td><?php echo htmlspecialchars($t['teacher_id'], ENT_QUOTES, 'UTF-8'); ?></td>
                <td><?php echo htmlspecialchars($t['name'], ENT_QUOTES, 'UTF-8'); ?></td>
                <td><?php echo htmlspecialchars($t['email'], ENT_QUOTES, 'UTF-8'); ?></td>
                <td><?php echo htmlspecialchars($t['department_name'] ?? '未設定', ENT_QUOTES, 'UTF-8'); ?></td>
                <td><?php echo htmlspecialchars($t['status'], ENT_QUOTES, 'UTF-8'); ?></td>
                <td>
                    <a class="edit-link" href="teacher_edit.php?teacher_id=<?php echo $t['teacher_id']; ?>">編集</a>
                </td>
            </tr>
        <?php endforeach; ?>
    </table>
    <?php endif; ?>

    <a class="back" href="menu.php">メニューに戻る</a>
</div>

</body>
</html>
