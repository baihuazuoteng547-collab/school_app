<?php
require_once 'config.php';
require_once 'admin_common.php';
require_once 'reservation_common.php';

require_admin($pdo);

$status_filter = $_GET['status'] ?? '';

$sql = "
    SELECT
        a.appointment_id,
        a.status,
        a.appointment_date,
        a.appointment_time,
        st_u.name AS student_name,
        te_u.name AS teacher_name
    FROM appointments a
    JOIN students st ON a.student_id = st.student_id
    JOIN users st_u ON st.user_id = st_u.user_id
    JOIN teachers te ON a.teacher_id = te.teacher_id
    JOIN users te_u ON te.user_id = te_u.user_id
";

$params = [];

if ($status_filter !== '') {
    $sql .= " WHERE a.status = ? ";
    $params[] = $status_filter;
}

$sql .= " ORDER BY a.appointment_date DESC, a.appointment_time DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$reservations = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="ja">
<head>
<meta charset="UTF-8">
<title>予約一覧</title>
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
.filter-bar {
    margin-top: 15px;
}
.filter-bar a {
    display: inline-block;
    margin-right: 10px;
    padding: 8px 16px;
    border-radius: 20px;
    background: #f1f3f6;
    color: #444;
    text-decoration: none;
    font-size: 14px;
}
.filter-bar a.active {
    background: #e74c3c;
    color: white;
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
    <h1>予約一覧</h1>

    <div class="filter-bar">
        <a href="admin_reservation_list.php" class="<?php echo $status_filter === '' ? 'active' : ''; ?>">すべて</a>
        <a href="admin_reservation_list.php?status=<?php echo urlencode(RESERVATION_STATUS_PENDING); ?>" class="<?php echo $status_filter === RESERVATION_STATUS_PENDING ? 'active' : ''; ?>">返答待ち</a>
        <a href="admin_reservation_list.php?status=<?php echo urlencode(RESERVATION_STATUS_APPROVED); ?>" class="<?php echo $status_filter === RESERVATION_STATUS_APPROVED ? 'active' : ''; ?>">承認済み</a>
        <a href="admin_reservation_list.php?status=<?php echo urlencode(RESERVATION_STATUS_REJECTED); ?>" class="<?php echo $status_filter === RESERVATION_STATUS_REJECTED ? 'active' : ''; ?>">拒否</a>
    </div>

    <?php if (!$reservations): ?>
        <div class="empty">該当する予約はありません。</div>
    <?php else: ?>
    <table>
        <tr>
            <th>学生</th>
            <th>担当教員</th>
            <th>日時</th>
            <th>状態</th>
            <th>操作</th>
        </tr>

        <?php foreach ($reservations as $r): ?>
            <tr>
                <td><?php echo htmlspecialchars($r['student_name'], ENT_QUOTES, 'UTF-8'); ?></td>
                <td><?php echo htmlspecialchars($r['teacher_name'], ENT_QUOTES, 'UTF-8'); ?></td>
                <td>
                    <?php echo htmlspecialchars($r['appointment_date'], ENT_QUOTES, 'UTF-8'); ?>
                    <?php echo htmlspecialchars(substr($r['appointment_time'], 0, 5), ENT_QUOTES, 'UTF-8'); ?>
                </td>
                <td>
                    <span class="status-badge" style="background:<?php echo reservation_status_color($r['status']); ?>">
                        <?php echo htmlspecialchars(reservation_status_label($r['status']), ENT_QUOTES, 'UTF-8'); ?>
                    </span>
                </td>
                <td>
                    <a class="detail-link" href="admin_reservation_detail.php?appointment_id=<?php echo $r['appointment_id']; ?>">詳細</a>
                </td>
            </tr>
        <?php endforeach; ?>
    </table>
    <?php endif; ?>

    <a class="back" href="admin_reservations.php">予約管理へ戻る</a>
</div>

</body>
</html>
