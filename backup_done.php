<?php
require_once 'config.php';
require_once 'admin_common.php';
require_once 'backup_common.php';

require_admin($pdo);

$backup_id = filter_input(INPUT_GET, 'backup_id', FILTER_VALIDATE_INT);

if (!$backup_id) {
    http_response_code(400);
    exit('バックアップが指定されていません。');
}

$stmt = $pdo->prepare("SELECT * FROM backup_logs WHERE backup_id = ?");
$stmt->execute([$backup_id]);
$backup = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$backup) {
    http_response_code(404);
    exit('バックアップが見つかりません。');
}

$is_success = $backup['status'] === 'success';
$file_size  = ($is_success && $backup['backup_path'] && is_file($backup['backup_path']))
    ? round(filesize($backup['backup_path']) / 1024, 1) . ' KB'
    : '-';
?>
<!DOCTYPE html>
<html lang="ja">
<head>
<meta charset="UTF-8">
<title>完了</title>
<style>
body {
    font-family: "Yu Gothic", "Meiryo", sans-serif;
    background: #f4f7fb;
    margin: 0;
    padding: 40px;
}
.container {
    max-width: 550px;
    margin: auto;
}
.card {
    background: white;
    padding: 40px;
    border-radius: 16px;
    box-shadow: 0 5px 14px rgba(0,0,0,0.1);
    text-align: center;
}
.done-icon {
    font-size: 56px;
    margin-bottom: 15px;
    color: <?php echo $is_success ? '#2f9e44' : '#e03131'; ?>;
}
h1 {
    margin: 0 0 15px;
    font-size: 26px;
}
.summary {
    text-align: left;
    background: #f7f8fa;
    border-radius: 10px;
    padding: 16px 18px;
    margin: 15px 0 25px;
    font-size: 14px;
    line-height: 1.8;
}
.summary strong {
    color: #767c86;
    display: inline-block;
    width: 100px;
}
.note-box {
    text-align: left;
    background: #fff4f4;
    border-radius: 10px;
    padding: 14px;
    margin-bottom: 20px;
    font-size: 13px;
    color: #c0392b;
    white-space: pre-wrap;
}
.back-btn {
    display: inline-block;
    padding: 12px 24px;
    background: #4a90e2;
    color: white;
    text-decoration: none;
    border-radius: 8px;
}
</style>
</head>
<body>

<div class="container">
    <div class="card">
        <div class="done-icon"><?php echo $is_success ? '✔' : '✕'; ?></div>
        <h1><?php echo $is_success ? 'バックアップが完了しました' : 'バックアップに失敗しました'; ?></h1>

        <div class="summary">
            <div><strong>ファイル名</strong><?php echo htmlspecialchars($backup['backup_name'], ENT_QUOTES, 'UTF-8'); ?></div>
            <div><strong>サイズ</strong><?php echo htmlspecialchars($file_size, ENT_QUOTES, 'UTF-8'); ?></div>
            <div><strong>開始日時</strong><?php echo htmlspecialchars($backup['started_at'], ENT_QUOTES, 'UTF-8'); ?></div>
            <div><strong>終了日時</strong><?php echo htmlspecialchars($backup['finished_at'] ?? '-', ENT_QUOTES, 'UTF-8'); ?></div>
        </div>

        <?php if (!$is_success && $backup['note']): ?>
        <div class="note-box"><?php echo htmlspecialchars($backup['note'], ENT_QUOTES, 'UTF-8'); ?></div>
        <?php endif; ?>

        <a class="back-btn" href="backup_manage.php">バックアップ管理へ戻る</a>
    </div>
</div>

</body>
</html>
