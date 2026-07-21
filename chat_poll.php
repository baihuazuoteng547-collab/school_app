<?php
require_once 'config.php';
require_once 'chat_common.php';

header('Content-Type: application/json; charset=utf-8');

if (!isset($_SESSION['user_id']) || (int)$_SESSION['role_id'] !== 1) {
    http_response_code(403);
    echo json_encode(['error' => 'forbidden']);
    exit;
}

$my_user_id = (int)$_SESSION['user_id'];
$teacher_id = filter_input(INPUT_GET, 'teacher_id', FILTER_VALIDATE_INT);
$after_id = filter_input(INPUT_GET, 'after_id', FILTER_VALIDATE_INT) ?: 0;

if (!$teacher_id) {
    http_response_code(400);
    echo json_encode(['error' => 'bad_request']);
    exit;
}

$stmt = $pdo->prepare("SELECT user_id FROM teachers WHERE teacher_id = ?");
$stmt->execute([$teacher_id]);
$teacher_user_id = $stmt->fetchColumn();

if (!$teacher_user_id) {
    http_response_code(404);
    echo json_encode(['error' => 'not_found']);
    exit;
}

$stmt = $pdo->prepare("
    SELECT message_id, sender_user_id, message, attachment_path, attachment_name, created_at
    FROM messages
    WHERE message_id > ?
      AND (
          (sender_user_id = ? AND receiver_user_id = ?)
          OR (sender_user_id = ? AND receiver_user_id = ?)
      )
    ORDER BY message_id
");
$stmt->execute([$after_id, $my_user_id, $teacher_user_id, $teacher_user_id, $my_user_id]);
$rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

mark_thread_read($pdo, $my_user_id, (int)$teacher_user_id);

$messages = array_map(function ($m) use ($my_user_id) {
    return [
        'message_id'           => (int)$m['message_id'],
        'is_me'                => (int)$m['sender_user_id'] === $my_user_id,
        'message'              => $m['message'],
        'attachment_name'      => $m['attachment_name'],
        'attachment_is_image'  => $m['attachment_name'] ? chat_attachment_is_image($m['attachment_name']) : false,
        'download_url'         => $m['attachment_path'] ? ('chat_download.php?message_id=' . (int)$m['message_id']) : null,
        'time'                 => substr($m['created_at'], 5, 11),
    ];
}, $rows);

echo json_encode(['messages' => $messages]);
