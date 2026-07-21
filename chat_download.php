<?php
require_once 'config.php';
require_once 'chat_common.php';

if (!isset($_SESSION['user_id'])) {
    http_response_code(403);
    exit;
}

$message_id = filter_input(INPUT_GET, 'message_id', FILTER_VALIDATE_INT);

if (!$message_id) {
    http_response_code(400);
    exit;
}

$my_user_id = (int)$_SESSION['user_id'];

$stmt = $pdo->prepare("
    SELECT sender_user_id, receiver_user_id, attachment_path, attachment_name
    FROM messages
    WHERE message_id = ?
");
$stmt->execute([$message_id]);
$row = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$row || !$row['attachment_path']) {
    http_response_code(404);
    exit;
}

if ($my_user_id !== (int)$row['sender_user_id'] && $my_user_id !== (int)$row['receiver_user_id']) {
    http_response_code(403);
    exit('この添付ファイルを表示する権限がありません。');
}

$filePath = chat_attachment_dir() . DIRECTORY_SEPARATOR . $row['attachment_path'];

if (!is_file($filePath)) {
    http_response_code(404);
    exit;
}

$ext = strtolower(pathinfo($row['attachment_path'], PATHINFO_EXTENSION));

$mime = match ($ext) {
    'jpg', 'jpeg' => 'image/jpeg',
    'png' => 'image/png',
    'gif' => 'image/gif',
    'pdf' => 'application/pdf',
    'txt' => 'text/plain',
    default => 'application/octet-stream',
};

$disposition = chat_attachment_is_image($row['attachment_name']) ? 'inline' : 'attachment';

header('Content-Type: ' . $mime);
header('Content-Disposition: ' . $disposition . '; filename="' . rawurlencode($row['attachment_name']) . '"');
header('Content-Length: ' . filesize($filePath));
header('X-Content-Type-Options: nosniff');
readfile($filePath);
exit;
