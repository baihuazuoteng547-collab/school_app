<?php
require_once 'config.php';
require_once 'admin_common.php';

require_admin($pdo);

$stmt = $pdo->query("
    SELECT
        al.access_log_id,
        al.action,
        al.ip_address,
        al.created_at,
        u.name AS user_name
    FROM access_logs al
    LEFT JOIN users u ON al.user_id = u.user_id
    ORDER BY al.created_at DESC
    LIMIT 200
");
$logs = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="ja">
<head>
<meta charset="UTF-8">
<title>アクセスログ確認</title>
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
.hint {
    color: #666;
    font-size: 14px;
    margin-top: 10px;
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
.detail-link {
    color: #4a90e2;
    text-decoration: none;
    font-weight: bold;
}
.detail-link:hover {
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
    <h1>アクセスログ確認</h1>
    <p class="hint">ログイン・ログアウトなどの操作履歴を新しい順に表示しています（最大200件）。</p>

    <?php if (!$logs): ?>
        <div class="empty">ログはまだありません。</div>
    <?php else: ?>
    <table>
        <tr>
            <th>日時</th>
            <th>ユーザー</th>
            <th>操作内容</th>
            <th>IPアドレス</th>
            <th>操作</th>
        </tr>

        <?php foreach ($logs as $log): ?>
            <tr>
                <td><?php echo htmlspecialchars($log['created_at'], ENT_QUOTES, 'UTF-8'); ?></td>
                <td><?php echo htmlspecialchars($log['user_name'] ?? '不明', ENT_QUOTES, 'UTF-8'); ?></td>
                <td><?php echo htmlspecialchars($log['action'], ENT_QUOTES, 'UTF-8'); ?></td>
                <td><?php echo htmlspecialchars($log['ip_address'] ?? '-', ENT_QUOTES, 'UTF-8'); ?></td>
                <td>
                    <a class="detail-link" href="access_log_detail.php?access_log_id=<?php echo $log['access_log_id']; ?>">詳細</a>
                </td>
            </tr>
        <?php endforeach; ?>
    </table>
    <?php endif; ?>

    <a class="back" href="menu.php">メニューに戻る</a>
</div>

</body>
</html>
