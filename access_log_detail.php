<?php
require_once 'config.php';
require_once 'admin_common.php';

require_admin($pdo);

$access_log_id = filter_input(INPUT_GET, 'access_log_id', FILTER_VALIDATE_INT);

if (!$access_log_id) {
    http_response_code(400);
    exit('ログが指定されていません。');
}

$stmt = $pdo->prepare("
    SELECT
        al.access_log_id,
        al.action,
        al.ip_address,
        al.user_agent,
        al.created_at,
        u.name AS user_name,
        u.login_id
    FROM access_logs al
    LEFT JOIN users u ON al.user_id = u.user_id
    WHERE al.access_log_id = ?
");
$stmt->execute([$access_log_id]);
$log = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$log) {
    http_response_code(404);
    exit('ログが見つかりません。');
}
?>
<!DOCTYPE html>
<html lang="ja">
<head>
<meta charset="UTF-8">
<title>ログ詳細</title>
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
    margin-top: 0;
}
dl.detail-list {
    margin: 0;
    display: grid;
    grid-template-columns: 120px 1fr;
    row-gap: 14px;
}
dl.detail-list dt {
    color: #767c86;
    font-size: 14px;
}
dl.detail-list dd {
    margin: 0;
    font-size: 15px;
    word-break: break-all;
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
</style>
</head>
<body>

<div class="container">
    <div class="card">
        <h1>ログ詳細</h1>

        <dl class="detail-list">
            <dt>日時</dt>
            <dd><?php echo htmlspecialchars($log['created_at'], ENT_QUOTES, 'UTF-8'); ?></dd>

            <dt>ユーザー</dt>
            <dd>
                <?php echo htmlspecialchars($log['user_name'] ?? '不明', ENT_QUOTES, 'UTF-8'); ?>
                <?php if ($log['login_id']): ?>
                    （<?php echo htmlspecialchars($log['login_id'], ENT_QUOTES, 'UTF-8'); ?>）
                <?php endif; ?>
            </dd>

            <dt>操作内容</dt>
            <dd><?php echo htmlspecialchars($log['action'], ENT_QUOTES, 'UTF-8'); ?></dd>

            <dt>IPアドレス</dt>
            <dd><?php echo htmlspecialchars($log['ip_address'] ?? '-', ENT_QUOTES, 'UTF-8'); ?></dd>

            <dt>User-Agent</dt>
            <dd><?php echo htmlspecialchars($log['user_agent'] ?? '-', ENT_QUOTES, 'UTF-8'); ?></dd>
        </dl>

        <a class="back-btn" href="access_log.php">アクセスログ確認へ戻る</a>
    </div>
</div>

</body>
</html>
