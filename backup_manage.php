<?php
require_once 'config.php';
require_once 'admin_common.php';
require_once 'backup_common.php';

require_admin($pdo);

$stmt = $pdo->query("
    SELECT
        bl.backup_id,
        bl.backup_name,
        bl.status,
        bl.started_at,
        bl.finished_at,
        u.name AS executed_by_name
    FROM backup_logs bl
    LEFT JOIN users u ON bl.executed_by_user_id = u.user_id
    ORDER BY bl.started_at DESC
    LIMIT 100
");
$backups = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="ja">
<head>
<meta charset="UTF-8">
<title>バックアップ管理</title>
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
.run-btn {
    display: inline-block;
    padding: 12px 22px;
    background: #e74c3c;
    color: white;
    text-decoration: none;
    border-radius: 8px;
}
.run-btn:hover {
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
.status-badge {
    display: inline-block;
    padding: 4px 10px;
    border-radius: 6px;
    font-size: 13px;
    color: white;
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
    <h1>バックアップ管理</h1>

    <div class="top-actions">
        <a class="run-btn" href="backup_run.php">＋ 新規バックアップを実行</a>
    </div>

    <?php if (!$backups): ?>
        <div class="empty">バックアップ履歴はまだありません。</div>
    <?php else: ?>
    <table>
        <tr>
            <th>ファイル名</th>
            <th>状態</th>
            <th>実行者</th>
            <th>開始日時</th>
            <th>終了日時</th>
        </tr>

        <?php foreach ($backups as $b): ?>
            <tr>
                <td><?php echo htmlspecialchars($b['backup_name'], ENT_QUOTES, 'UTF-8'); ?></td>
                <td>
                    <span class="status-badge" style="background:<?php echo backup_status_color($b['status']); ?>">
                        <?php echo htmlspecialchars(backup_status_label($b['status']), ENT_QUOTES, 'UTF-8'); ?>
                    </span>
                </td>
                <td><?php echo htmlspecialchars($b['executed_by_name'] ?? '不明', ENT_QUOTES, 'UTF-8'); ?></td>
                <td><?php echo htmlspecialchars($b['started_at'], ENT_QUOTES, 'UTF-8'); ?></td>
                <td><?php echo htmlspecialchars($b['finished_at'] ?? '-', ENT_QUOTES, 'UTF-8'); ?></td>
            </tr>
        <?php endforeach; ?>
    </table>
    <?php endif; ?>

    <a class="back" href="menu.php">メニューに戻る</a>
</div>

</body>
</html>
