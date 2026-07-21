<?php
require_once 'config.php';
require_once 'reservation_common.php';

$teacher    = reservation_require_teacher($pdo);
$teacher_id = $teacher['teacher_id'];

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: teacher_reservations.php');
    exit;
}

$appointment_id  = filter_input(INPUT_POST, 'appointment_id', FILTER_VALIDATE_INT);
$action          = $_POST['action'] ?? '';
$teacher_comment = trim($_POST['teacher_comment'] ?? '');

$action_to_status = [
    'approve' => RESERVATION_STATUS_APPROVED,
    'reject'  => RESERVATION_STATUS_REJECTED,
];

if (!$appointment_id || !isset($action_to_status[$action])) {
    http_response_code(400);
    exit('不正なリクエストです。');
}

$new_status = $action_to_status[$action];

$stmt = $pdo->prepare("
    UPDATE appointments
    SET status = ?,
        teacher_comment = ?,
        updated_at = NOW()
    WHERE appointment_id = ?
      AND teacher_id = ?
      AND status = ?
");
$stmt->execute([
    $new_status,
    $teacher_comment !== '' ? $teacher_comment : null,
    $appointment_id,
    $teacher_id,
    RESERVATION_STATUS_PENDING,
]);

if ($stmt->rowCount() === 0) {
    http_response_code(409);
    exit('予約が見つからないか、既に処理済みです。');
}

$stmt = $pdo->prepare("
    INSERT INTO appointment_histories (appointment_id, changed_by_user_id, old_status, new_status, change_reason)
    VALUES (?, ?, ?, ?, ?)
");
$stmt->execute([
    $appointment_id,
    $_SESSION['user_id'],
    RESERVATION_STATUS_PENDING,
    $new_status,
    $teacher_comment !== '' ? $teacher_comment : null,
]);

header('Location: reservation_complete.php?appointment_id=' . $appointment_id);
exit;
