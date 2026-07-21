<?php
require_once 'config.php';
require_once 'schedule_common.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$teacher_id = filter_input(INPUT_GET, 'teacher_id', FILTER_VALIDATE_INT);

if (!$teacher_id) {
    http_response_code(400);
    exit('教員が指定されていません。');
}

$stmt = $pdo->prepare("
    SELECT t.teacher_id, u.name
    FROM teachers t
    JOIN users u ON t.user_id = u.user_id
    WHERE t.teacher_id = ?
");
$stmt->execute([$teacher_id]);
$teacher = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$teacher) {
    http_response_code(404);
    exit('教員が見つかりません。');
}

$year  = filter_input(INPUT_GET, 'year', FILTER_VALIDATE_INT) ?: (int)date('Y');
$month = filter_input(INPUT_GET, 'month', FILTER_VALIDATE_INT) ?: (int)date('n');

if ($month < 1) { $month = 12; $year--; }
if ($month > 12) { $month = 1; $year++; }

$selected_date = $_GET['date'] ?? '';

$days = schedule_month_grid($year, $month);
$month_start = $days[0]['ymd'];
$month_end   = $days[count($days) - 1]['ymd'];

/* 公開設定されている「対応不可」の予定だけを取得 */
$stmt = $pdo->prepare("
    SELECT start_at, end_at
    FROM teacher_schedules
    WHERE teacher_id = ?
      AND visibility = 'public'
      AND DATE(start_at) BETWEEN ? AND ?
    ORDER BY start_at
");
$stmt->execute([$teacher_id, $month_start, $month_end]);
$busy_entries = $stmt->fetchAll(PDO::FETCH_ASSOC);

$busy_by_date = [];
foreach ($busy_entries as $e) {
    $d = substr($e['start_at'], 0, 10);
    $busy_by_date[$d][] = [
        'start' => substr($e['start_at'], 11, 8),
        'end'   => substr($e['end_at'], 11, 8),
    ];
}

/* 日ごとの空き時間を計算 */
$free_by_date = [];
foreach ($days as $d) {
    if (!$d['in_month']) {
        continue;
    }
    $busy = $busy_by_date[$d['ymd']] ?? [];
    $free_by_date[$d['ymd']] = schedule_free_windows($busy);
}

$selected_busy = $selected_date !== '' ? ($busy_by_date[$selected_date] ?? []) : [];
$selected_free = $selected_date !== '' ? ($free_by_date[$selected_date] ?? []) : [];

$prev = $month === 1 ? ['year' => $year - 1, 'month' => 12] : ['year' => $year, 'month' => $month - 1];
$next = $month === 12 ? ['year' => $year + 1, 'month' => 1] : ['year' => $year, 'month' => $month + 1];
?>
<!DOCTYPE html>
<html lang="ja">
<head>
<meta charset="UTF-8">
<meta http-equiv="refresh" content="20">
<title>空き状況確認</title>

<style>
* { box-sizing: border-box; }

body{
    margin:0;
    padding:40px 20px;
    background:#f4f7fb;
    font-family:"Yu Gothic","Meiryo",sans-serif;
    color:#222;
}

.container{
    max-width:1000px;
    margin:auto;
}

.card{
    background:white;
    padding:28px;
    border-radius:16px;
    box-shadow:0 4px 12px rgba(0,0,0,.08);
    margin-bottom:24px;
}

h1{
    text-align:center;
    margin:0 0 6px;
    font-size:28px;
}

.sub{
    text-align:center;
    color:#767c86;
    margin-bottom:20px;
}

.legend{
    display:flex;
    justify-content:center;
    gap:20px;
    margin-bottom:20px;
    font-size:13px;
    color:#555;
}

.legend span{
    display:inline-flex;
    align-items:center;
    gap:6px;
}

.dot{
    width:10px;
    height:10px;
    border-radius:50%;
    display:inline-block;
}

.dot.free{ background:#2f9e44; }
.dot.busy{ background:#e03131; }

.cal-nav{
    display:flex;
    align-items:center;
    justify-content:space-between;
    margin-bottom:16px;
}

.cal-nav a{
    padding:8px 16px;
    border-radius:8px;
    background:#f1f3f6;
    color:#444;
    text-decoration:none;
    font-size:14px;
}

.cal-nav a:hover{
    background:#e4e8ee;
}

.cal-nav .cal-title{
    font-size:20px;
    font-weight:bold;
}

.cal-grid{
    display:grid;
    grid-template-columns:repeat(7,1fr);
    gap:6px;
}

.cal-head{
    text-align:center;
    font-size:13px;
    color:#888;
    padding-bottom:6px;
}

.cal-cell{
    min-height:90px;
    border-radius:10px;
    padding:6px;
    background:#f7f8fa;
    text-decoration:none;
    color:#222;
    display:block;
    border:2px solid transparent;
}

.cal-cell:hover{
    background:#eef3fb;
}

.cal-cell.out{
    opacity:.35;
    pointer-events:none;
}

.cal-cell.past{
    opacity:.4;
}

.cal-cell.today{
    border-color:#4a90e2;
}

.cal-cell.selected{
    background:#e8f0fe;
    border-color:#357abd;
}

.cal-day-num{
    font-size:13px;
    font-weight:bold;
}

.cal-chip{
    margin-top:4px;
    font-size:11px;
    border-radius:5px;
    padding:2px 5px;
    overflow:hidden;
    text-overflow:ellipsis;
    white-space:nowrap;
}

.cal-chip.free{
    background:#e6f7ea;
    color:#2f9e44;
}

.cal-chip.busy{
    background:#fdeaea;
    color:#e03131;
}

.day-detail h2{
    font-size:18px;
    margin-top:0;
}

.slot-chip{
    display:inline-block;
    margin:0 8px 8px 0;
    padding:8px 14px;
    border-radius:8px;
    font-size:14px;
}

.slot-chip.free{
    background:#e6f7ea;
    color:#2f9e44;
}

.slot-chip.busy{
    background:#fdeaea;
    color:#e03131;
}

.reserve-btn{
    display:inline-block;
    margin-top:20px;
    padding:12px 24px;
    background:#27ae60;
    color:white;
    text-decoration:none;
    border-radius:8px;
}

.reserve-btn:hover{
    background:#1f8a4d;
}

.back-btn{
    display:inline-block;
    padding:12px 20px;
    background:#777;
    color:white;
    text-decoration:none;
    border-radius:8px;
}

.empty-day{
    color:#888;
    font-size:14px;
}
</style>

</head>
<body>

<div class="container">

<h1><?php echo htmlspecialchars($teacher['name'], ENT_QUOTES, 'UTF-8'); ?> 先生の空き状況</h1>
<p class="sub">営業時間 <?php echo schedule_time_short(SCHEDULE_BUSINESS_START); ?>〜<?php echo schedule_time_short(SCHEDULE_BUSINESS_END); ?> の範囲で空き時間を表示しています</p>

<div class="legend">
    <span><span class="dot free"></span>空きあり</span>
    <span><span class="dot busy"></span>対応不可</span>
</div>

<div class="card">

    <div class="cal-nav">
        <a href="?teacher_id=<?php echo $teacher_id; ?>&year=<?php echo $prev['year']; ?>&month=<?php echo $prev['month']; ?>">← 前月</a>
        <span class="cal-title"><?php echo $year; ?>年<?php echo $month; ?>月</span>
        <a href="?teacher_id=<?php echo $teacher_id; ?>&year=<?php echo $next['year']; ?>&month=<?php echo $next['month']; ?>">次月 →</a>
    </div>

    <div class="cal-grid">
        <?php foreach (SCHEDULE_WEEKDAY_LABELS as $w): ?>
            <div class="cal-head"><?php echo $w; ?></div>
        <?php endforeach; ?>

        <?php foreach ($days as $d): ?>
            <a class="cal-cell<?php echo !$d['in_month'] ? ' out' : ''; ?><?php echo $d['is_past'] ? ' past' : ''; ?><?php echo $d['is_today'] ? ' today' : ''; ?><?php echo $d['ymd'] === $selected_date ? ' selected' : ''; ?>"
               href="?teacher_id=<?php echo $teacher_id; ?>&year=<?php echo $year; ?>&month=<?php echo $month; ?>&date=<?php echo $d['ymd']; ?>">
                <div class="cal-day-num"><?php echo $d['day']; ?></div>

                <?php if ($d['in_month']):
                    $free = $free_by_date[$d['ymd']] ?? [];
                ?>
                    <?php if ($free): ?>
                        <?php foreach (array_slice($free, 0, 2) as $f): ?>
                        <div class="cal-chip free">
                            <?php echo schedule_time_short($f['start']); ?>-<?php echo schedule_time_short($f['end']); ?>
                        </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <div class="cal-chip busy">空きなし</div>
                    <?php endif; ?>
                <?php endif; ?>
            </a>
        <?php endforeach; ?>
    </div>

</div>

<?php if ($selected_date !== ''): ?>
<div class="card day-detail">
    <h2><?php echo htmlspecialchars($selected_date, ENT_QUOTES, 'UTF-8'); ?> の空き状況</h2>

    <?php foreach ($selected_free as $f): ?>
        <span class="slot-chip free"><?php echo schedule_time_short($f['start']); ?>〜<?php echo schedule_time_short($f['end']); ?>（空き）</span>
    <?php endforeach; ?>

    <?php foreach ($selected_busy as $b): ?>
        <span class="slot-chip busy"><?php echo schedule_time_short($b['start']); ?>〜<?php echo schedule_time_short($b['end']); ?>（対応不可）</span>
    <?php endforeach; ?>

    <?php if (!$selected_free && !$selected_busy): ?>
        <p class="empty-day">終日空いています。</p>
    <?php endif; ?>

    <div>
        <a class="reserve-btn" href="reserve_input.php?teacher_id=<?php echo $teacher_id; ?>&date=<?php echo htmlspecialchars($selected_date, ENT_QUOTES, 'UTF-8'); ?>">
            この日で予約する
        </a>
    </div>
</div>
<?php endif; ?>

<a href="teacher_detail.php?teacher_id=<?php echo $teacher_id; ?>" class="back-btn">教員詳細へ戻る</a>

</div>

</body>
</html>
