<?php
require_once 'config.php';
require_once 'admin_common.php';

require_admin($pdo);

$stmt = $pdo->query("
    SELECT
        m.message_id,
        m.message,
        m.created_at,
        su.name AS sender_name,
        ru.name AS receiver_name
    FROM messages m
    JOIN users su ON m.sender_user_id = su.user_id
    JOIN users ru ON m.receiver_user_id = ru.user_id
    ORDER BY m.created_at DESC
    LIMIT 200
");
$messages = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="ja">
<head>
<meta charset="UTF-8">
<title>投稿管理</title>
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
.snippet {
    text-align: left;
    max-width: 380px;
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
}
.review-link {
    color: #4a90e2;
    text-decoration: none;
    font-weight: bold;
}
.review-link:hover {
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
    <h1>投稿管理</h1>
    <p class="hint">直近のチャット投稿を新しい順に表示しています（最大200件）。不適切な投稿は内容を確認のうえ削除できます。</p>

    <?php if (!$messages): ?>
        <div class="empty">投稿はありません。</div>
    <?php else: ?>
    <table>
        <tr>
            <th>送信者</th>
            <th>宛先</th>
            <th>内容</th>
            <th>投稿日時</th>
            <th>操作</th>
        </tr>

        <?php foreach ($messages as $m): ?>
            <tr>
                <td><?php echo htmlspecialchars($m['sender_name'], ENT_QUOTES, 'UTF-8'); ?></td>
                <td><?php echo htmlspecialchars($m['receiver_name'], ENT_QUOTES, 'UTF-8'); ?></td>
                <td class="snippet"><?php echo htmlspecialchars($m['message'], ENT_QUOTES, 'UTF-8'); ?></td>
                <td><?php echo htmlspecialchars($m['created_at'], ENT_QUOTES, 'UTF-8'); ?></td>
                <td>
                    <a class="review-link" href="post_review.php?message_id=<?php echo $m['message_id']; ?>">内容を確認</a>
                </td>
            </tr>
        <?php endforeach; ?>
    </table>
    <?php endif; ?>

    <a class="back" href="menu.php">メニューに戻る</a>
</div>

</body>
</html>
