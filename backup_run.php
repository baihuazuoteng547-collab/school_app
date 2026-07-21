<?php
require_once 'config.php';
require_once 'admin_common.php';
require_once 'backup_common.php';

require_admin($pdo);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $backup_dir = backup_storage_dir();

    if (!is_dir($backup_dir)) {
        mkdir($backup_dir, 0755, true);
    }

    $backup_name = BACKUP_DB_NAME . '_' . date('Ymd_His') . '.sql';
    $backup_path = $backup_dir . DIRECTORY_SEPARATOR . $backup_name;
    $error_path  = $backup_dir . DIRECTORY_SEPARATOR . 'tmp_' . uniqid() . '.err';

    $stmt = $pdo->prepare("
        INSERT INTO backup_logs (backup_name, backup_type, target_database, status, executed_by_user_id)
        VALUES (?, 'manual', ?, 'running', ?)
    ");
    $stmt->execute([$backup_name, BACKUP_DB_NAME, $_SESSION['user_id']]);
    $backup_id = (int)$pdo->lastInsertId();

    $command = escapeshellarg(BACKUP_MYSQLDUMP_PATH)
        . ' --host=' . escapeshellarg(BACKUP_DB_HOST)
        . ' --user=' . escapeshellarg(BACKUP_DB_USER)
        . ' --single-transaction '
        . escapeshellarg(BACKUP_DB_NAME)
        . ' > ' . escapeshellarg($backup_path)
        . ' 2> ' . escapeshellarg($error_path);

    exec($command, $output, $return_var);

    $note = '';
    if (is_file($error_path)) {
        $note = trim(file_get_contents($error_path));
        unlink($error_path);
    }

    $is_success = $return_var === 0 && is_file($backup_path) && filesize($backup_path) > 0;
    $status = $is_success ? 'success' : 'failed';

    $stmt = $pdo->prepare("
        UPDATE backup_logs
        SET status = ?, backup_path = ?, finished_at = NOW(), note = ?
        WHERE backup_id = ?
    ");
    $stmt->execute([$status, $backup_path, $note !== '' ? $note : null, $backup_id]);

    header('Location: backup_done.php?backup_id=' . $backup_id);
    exit;
}
?>
<!DOCTYPE html>
<html lang="ja">
<head>
<meta charset="UTF-8">
<title>バックアップ実行</title>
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
    padding: 30px;
    border-radius: 16px;
    box-shadow: 0 5px 14px rgba(0,0,0,0.1);
    border-top: 6px solid #e74c3c;
    text-align: center;
}
h1 {
    margin-top: 0;
}
.notice {
    background: #fff4f4;
    padding: 16px;
    border-radius: 10px;
    margin: 15px 0 25px;
    color: #555;
    text-align: left;
}
.btn-row {
    display: flex;
    gap: 12px;
}
button, .cancel-btn {
    flex: 1;
    padding: 12px;
    border: none;
    border-radius: 8px;
    font-size: 15px;
    cursor: pointer;
    text-decoration: none;
    text-align: center;
}
.confirm-btn {
    background: #e74c3c;
    color: white;
}
.confirm-btn:hover {
    background: #c0392b;
}
.cancel-btn {
    background: #777;
    color: white;
}
</style>
</head>
<body>

<div class="container">
    <div class="card">
        <h1>バックアップ実行</h1>

        <div class="notice">
            データベース「<?php echo htmlspecialchars(BACKUP_DB_NAME, ENT_QUOTES, 'UTF-8'); ?>」の
            バックアップを取得します。処理には数秒かかる場合があります。
        </div>

        <form method="post">
            <div class="btn-row">
                <button type="submit" class="confirm-btn">実行する</button>
                <a class="cancel-btn" href="backup_manage.php">キャンセル</a>
            </div>
        </form>
    </div>
</div>

</body>
</html>
