<?php
require_once 'config.php';
require_once 'admin_common.php';
require_once 'reservation_common.php';

require_admin($pdo);

$counts = [
    RESERVATION_STATUS_PENDING  => 0,
    RESERVATION_STATUS_APPROVED => 0,
    RESERVATION_STATUS_REJECTED => 0,
];

$stmt = $pdo->query("SELECT status, COUNT(*) AS cnt FROM appointments GROUP BY status");
foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
    $counts[$row['status']] = (int)$row['cnt'];
}

$total = array_sum($counts);
?>
<!DOCTYPE html>
<html lang="ja">
<head>
<meta charset="UTF-8">
<title>予約管理</title>
<style>
body {
    font-family: "Yu Gothic", "Meiryo", sans-serif;
    background: #f4f7fb;
    margin: 0;
    padding: 40px;
}
.container {
    max-width: 900px;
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
.summary-grid {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    gap: 15px;
    margin-top: 25px;
}
.summary-card {
    background: #f7f8fa;
    border-radius: 12px;
    padding: 20px;
    text-align: center;
}
.summary-card .num {
    font-size: 32px;
    font-weight: bold;
}
.summary-card .label {
    color: #666;
    margin-top: 6px;
}
.list-btn {
    display: inline-block;
    margin-top: 30px;
    padding: 14px 26px;
    background: #e74c3c;
    color: white;
    text-decoration: none;
    border-radius: 8px;
    font-size: 16px;
}
.list-btn:hover {
    background: #c0392b;
}
.back {
    display: inline-block;
    margin-top: 25px;
    margin-left: 12px;
    padding: 14px 20px;
    background: #777;
    color: white;
    text-decoration: none;
    border-radius: 8px;
}
</style>
</head>
<body>

<div class="container">
    <h1>予約管理</h1>

    <div class="summary-grid">
        <div class="summary-card">
            <div class="num"><?php echo $total; ?></div>
            <div class="label">全予約件数</div>
        </div>
        <div class="summary-card">
            <div class="num"><?php echo $counts[RESERVATION_STATUS_PENDING]; ?></div>
            <div class="label">返答待ち</div>
        </div>
        <div class="summary-card">
            <div class="num"><?php echo $counts[RESERVATION_STATUS_APPROVED]; ?></div>
            <div class="label">承認済み</div>
        </div>
        <div class="summary-card">
            <div class="num"><?php echo $counts[RESERVATION_STATUS_REJECTED]; ?></div>
            <div class="label">拒否</div>
        </div>
    </div>

    <a class="list-btn" href="admin_reservation_list.php">予約一覧を見る</a>
    <a class="back" href="menu.php">メニューに戻る</a>
</div>

</body>
</html>
