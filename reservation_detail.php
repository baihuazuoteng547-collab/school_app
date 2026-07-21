<?php
require_once 'config.php';
require_once 'reservation_common.php';

$teacher    = reservation_require_teacher($pdo);
$teacher_id = $teacher['teacher_id'];

$appointment_id = filter_input(INPUT_GET, 'appointment_id', FILTER_VALIDATE_INT);

if (!$appointment_id) {
    http_response_code(400);
    exit('予約が指定されていません。');
}

$stmt = $pdo->prepare("
    SELECT
        a.appointment_id,
        a.reason,
        a.status,
        a.teacher_comment,
        a.appointment_date,
        a.appointment_time,
        u.name AS student_name
    FROM appointments a
    JOIN students st ON a.student_id = st.student_id
    JOIN users u      ON st.user_id   = u.user_id
    WHERE a.appointment_id = ?
      AND a.teacher_id     = ?
");
$stmt->execute([$appointment_id, $teacher_id]);
$reservation = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$reservation) {
    http_response_code(404);
    exit('予約が見つかりません。');
}

$is_pending = $reservation['status'] === RESERVATION_STATUS_PENDING;
?>
<!DOCTYPE html>
<html lang="ja">
<head>
<meta charset="UTF-8">
<title>予約詳細</title>

<style>
body{
    margin:0;
    padding:40px;
    background:#eef1f7;
    font-family:"Yu Gothic","Meiryo",sans-serif;
    color:#25292e;
}

.container{
    max-width:640px;
    margin:auto;
}

.card{
    background:#ffffff;
    border-radius:18px;
    box-shadow:0 6px 18px rgba(20,30,60,.08);
    overflow:hidden;
}

.card-head{
    padding:28px 32px;
    border-bottom:1px solid #eef0f4;
}

.card-head h1{
    margin:0 0 6px;
    font-size:24px;
}

.card-head .sub{
    color:#767c86;
    font-size:14px;
}

.timeline{
    display:flex;
    align-items:center;
    gap:8px;
    margin-top:18px;
}

.timeline .step{
    flex:1;
    text-align:center;
    padding:8px 6px;
    border-radius:10px;
    font-size:13px;
    font-weight:bold;
    background:#f1f3f6;
    color:#9aa1ac;
}

.timeline .step.active{
    background:<?php echo reservation_status_color($reservation['status']); ?>;
    color:#ffffff;
}

.card-body{
    padding:28px 32px;
}

dl.detail-list{
    margin:0;
    display:grid;
    grid-template-columns:120px 1fr;
    row-gap:14px;
}

dl.detail-list dt{
    color:#767c86;
    font-size:14px;
}

dl.detail-list dd{
    margin:0;
    font-size:15px;
}

.reason-box{
    white-space:pre-wrap;
    background:#f7f8fa;
    border-radius:10px;
    padding:14px 16px;
    line-height:1.6;
}

.comment-box{
    white-space:pre-wrap;
    background:#fff9e8;
    border:1px solid #f3e2a9;
    border-radius:10px;
    padding:14px 16px;
    line-height:1.6;
}

.action-area{
    margin-top:26px;
    padding-top:24px;
    border-top:1px dashed #e1e4ea;
}

label{
    display:block;
    font-size:14px;
    font-weight:bold;
    margin-bottom:8px;
}

textarea{
    width:100%;
    padding:12px;
    border-radius:10px;
    border:1px solid #d7dbe2;
    box-sizing:border-box;
    font-family:inherit;
    resize:vertical;
}

.btn-row{
    display:flex;
    gap:12px;
    margin-top:18px;
}

button{
    flex:1;
    padding:13px 18px;
    border:none;
    border-radius:10px;
    color:#ffffff;
    font-size:15px;
    font-weight:bold;
    cursor:pointer;
    transition:opacity .15s;
}

button:hover{
    opacity:.88;
}

.btn-approve{ background:#2f9e44; }
.btn-reject{ background:#e03131; }

.footer-link{
    display:inline-block;
    margin-top:22px;
    color:#5c6370;
    text-decoration:none;
    font-size:14px;
}

.footer-link:hover{
    text-decoration:underline;
}
</style>

</head>
<body>

<div class="container">

<div class="card">

    <div class="card-head">
        <h1>予約詳細</h1>
        <div class="sub">申請 No.<?php echo $reservation['appointment_id']; ?></div>

        <div class="timeline">
            <div class="step<?php echo $is_pending ? ' active' : ''; ?>">① 申請中</div>
            <div class="step<?php echo !$is_pending ? ' active' : ''; ?>">
                ② <?php echo htmlspecialchars(reservation_status_label($reservation['status']), ENT_QUOTES, 'UTF-8'); ?>
            </div>
        </div>
    </div>

    <div class="card-body">

        <dl class="detail-list">
            <dt>学生名</dt>
            <dd><?php echo htmlspecialchars($reservation['student_name'], ENT_QUOTES, 'UTF-8'); ?></dd>

            <dt>希望日時</dt>
            <dd>
                <?php echo htmlspecialchars($reservation['appointment_date'], ENT_QUOTES, 'UTF-8'); ?>
                <?php echo htmlspecialchars(substr($reservation['appointment_time'], 0, 5), ENT_QUOTES, 'UTF-8'); ?>
            </dd>

            <dt>相談内容</dt>
            <dd><div class="reason-box"><?php echo htmlspecialchars($reservation['reason'], ENT_QUOTES, 'UTF-8'); ?></div></dd>

            <?php if ($reservation['teacher_comment'] !== null && $reservation['teacher_comment'] !== ''): ?>
            <dt>教員コメント</dt>
            <dd><div class="comment-box"><?php echo htmlspecialchars($reservation['teacher_comment'], ENT_QUOTES, 'UTF-8'); ?></div></dd>
            <?php endif; ?>
        </dl>

        <?php if ($is_pending): ?>
        <div class="action-area">

            <form method="post" action="reservation_process.php" onsubmit="return confirm('この内容で処理を確定しますか？');">
                <input type="hidden" name="appointment_id" value="<?php echo $reservation['appointment_id']; ?>">

                <label for="teacher_comment">学生へのコメント（任意）</label>
                <textarea id="teacher_comment" name="teacher_comment" rows="4" maxlength="500" placeholder="日時変更のお願いなど、学生への一言があれば入力してください"></textarea>

                <div class="btn-row">
                    <button type="submit" name="action" value="approve" class="btn-approve">承認する</button>
                    <button type="submit" name="action" value="reject" class="btn-reject">拒否する</button>
                </div>
            </form>

        </div>
        <?php endif; ?>

        <a href="teacher_reservations.php" class="footer-link">&larr; 予約一覧へ戻る</a>

    </div>

</div>

</div>

</body>
</html>
