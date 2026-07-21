<?php
require_once 'config.php';
require_once 'schedule_common.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

if ((int)$_SESSION['role_id'] !== 2) {
    header('Location: menu.php');
    exit;
}

$stmt = $pdo->prepare("SELECT teacher_id FROM teachers WHERE user_id = ?");
$stmt->execute([$_SESSION['user_id']]);
$teacher = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$teacher) {
    exit('教員情報が見つかりません。');
}

$teacher_id = $teacher['teacher_id'];
$error = '';

/* --- 登録・削除処理 --- */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $action = $_POST['action'] ?? '';

    if ($action === 'add') {

        $title       = trim($_POST['title'] ?? '');
        $description = trim($_POST['description'] ?? '');
        $date        = $_POST['date'] ?? '';
        $start_time  = $_POST['start_time'] ?? '';
        $end_time    = $_POST['end_time'] ?? '';
        $visibility  = ($_POST['visibility'] ?? '') === 'public' ? 'public' : 'private';

        if ($title === '' || $date === '' || $start_time === '' || $end_time === '') {
            $error = 'タイトル・日付・時間はすべて入力してください。';
        } elseif ($start_time >= $end_time) {
            $error = '終了時間は開始時間より後にしてください。';
        } else {
            $stmt = $pdo->prepare("
                INSERT INTO teacher_schedules (teacher_id, title, description, start_at, end_at, visibility)
                VALUES (?, ?, ?, ?, ?, ?)
            ");
            $stmt->execute([
                $teacher_id,
                $title,
                $description !== '' ? $description : null,
                $date . ' ' . $start_time,
                $date . ' ' . $end_time,
                $visibility,
            ]);

            header('Location: teacher_schedule.php?' . http_build_query([
                'year'  => substr($date, 0, 4),
                'month' => (int)substr($date, 5, 2),
                'date'  => $date,
            ]));
            exit;
        }

    } elseif ($action === 'delete') {

        $schedule_id = filter_input(INPUT_POST, 'schedule_id', FILTER_VALIDATE_INT);
        $back_date   = $_POST['date'] ?? '';

        if ($schedule_id) {
            $stmt = $pdo->prepare("DELETE FROM teacher_schedules WHERE schedule_id = ? AND teacher_id = ?");
            $stmt->execute([$schedule_id, $teacher_id]);
        }

        header('Location: teacher_schedule.php?' . http_build_query([
            'year'  => substr($back_date, 0, 4) ?: date('Y'),
            'month' => $back_date ? (int)substr($back_date, 5, 2) : date('n'),
            'date'  => $back_date,
        ]));
        exit;
    }
}

/* --- 表示する年月の決定 --- */
$year  = filter_input(INPUT_GET, 'year', FILTER_VALIDATE_INT) ?: (int)date('Y');
$month = filter_input(INPUT_GET, 'month', FILTER_VALIDATE_INT) ?: (int)date('n');

if ($month < 1) { $month = 12; $year--; }
if ($month > 12) { $month = 1; $year++; }

$selected_date = $_GET['date'] ?? '';

$days = schedule_month_grid($year, $month);
$month_start = $days[0]['ymd'];
$month_end   = $days[count($days) - 1]['ymd'];

/* --- この月の予定を取得し、日付ごとにグループ化 --- */
$stmt = $pdo->prepare("
    SELECT schedule_id, title, description, start_at, end_at, visibility
    FROM teacher_schedules
    WHERE teacher_id = ?
      AND DATE(start_at) BETWEEN ? AND ?
    ORDER BY start_at
");
$stmt->execute([$teacher_id, $month_start, $month_end]);
$entries = $stmt->fetchAll(PDO::FETCH_ASSOC);

$entries_by_date = [];
foreach ($entries as $e) {
    $d = substr($e['start_at'], 0, 10);
    $entries_by_date[$d][] = $e;
}

$selected_entries = $selected_date !== '' ? ($entries_by_date[$selected_date] ?? []) : [];

$prev = $month === 1 ? ['year' => $year - 1, 'month' => 12] : ['year' => $year, 'month' => $month - 1];
$next = $month === 12 ? ['year' => $year + 1, 'month' => 1] : ['year' => $year, 'month' => $month + 1];
?>
<!DOCTYPE html>
<html lang="ja">
<head>
<meta charset="UTF-8">
<title>スケジュール管理</title>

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
    margin:0 0 20px;
    font-size:28px;
}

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
    background:#4a90e2;
    color:white;
    border-radius:5px;
    padding:2px 5px;
    overflow:hidden;
    text-overflow:ellipsis;
    white-space:nowrap;
}

.cal-chip.private{
    background:#999;
}

.day-detail h2{
    font-size:18px;
    margin-top:0;
}

.entry-item{
    display:flex;
    justify-content:space-between;
    align-items:center;
    background:#f7f8fa;
    border-radius:10px;
    padding:12px 14px;
    margin-bottom:10px;
}

.entry-time{
    font-weight:bold;
    margin-right:10px;
}

.entry-vis{
    display:inline-block;
    margin-left:8px;
    font-size:11px;
    padding:2px 8px;
    border-radius:999px;
    background:#eaf3ff;
    color:#357abd;
}

.entry-vis.private{
    background:#f0f0f0;
    color:#777;
}

.delete-btn{
    border:none;
    background:#e74c3c;
    color:white;
    padding:8px 14px;
    border-radius:8px;
    cursor:pointer;
    font-size:13px;
}

.delete-btn:hover{
    background:#c0392b;
}

.empty-day{
    color:#888;
    font-size:14px;
}

label{
    display:block;
    font-weight:bold;
    margin-top:16px;
    margin-bottom:6px;
}

input, textarea{
    width:100%;
    padding:11px;
    border-radius:8px;
    border:1px solid #ccc;
    box-sizing:border-box;
    font-family:inherit;
}

.time-row{
    display:flex;
    gap:12px;
}

.time-row > div{
    flex:1;
}

.checkbox-row{
    margin-top:14px;
    display:flex;
    align-items:center;
    gap:8px;
}

.checkbox-row input{
    width:auto;
}

.submit-btn{
    display:block;
    margin:22px auto 0;
    padding:12px 30px;
    border:none;
    border-radius:8px;
    background:#4a90e2;
    color:white;
    cursor:pointer;
    font-size:16px;
}

.submit-btn:hover{
    background:#357abd;
}

.message-error{
    color:red;
    background:#ffecec;
    padding:12px;
    border-radius:8px;
    margin-bottom:16px;
}

.back-btn{
    display:inline-block;
    padding:12px 20px;
    background:#777;
    color:white;
    text-decoration:none;
    border-radius:8px;
}
</style>

</head>
<body>

<div class="container">

<h1>スケジュール管理</h1>

<?php if ($error): ?>
<div class="message-error"><?php echo htmlspecialchars($error, ENT_QUOTES, 'UTF-8'); ?></div>
<?php endif; ?>

<div class="card">

    <div class="cal-nav">
        <a href="?year=<?php echo $prev['year']; ?>&month=<?php echo $prev['month']; ?>">← 前月</a>
        <span class="cal-title"><?php echo $year; ?>年<?php echo $month; ?>月</span>
        <a href="?year=<?php echo $next['year']; ?>&month=<?php echo $next['month']; ?>">次月 →</a>
    </div>

    <div class="cal-grid">
        <?php foreach (SCHEDULE_WEEKDAY_LABELS as $w): ?>
            <div class="cal-head"><?php echo $w; ?></div>
        <?php endforeach; ?>

        <?php foreach ($days as $d): ?>
            <a class="cal-cell<?php echo !$d['in_month'] ? ' out' : ''; ?><?php echo $d['is_today'] ? ' today' : ''; ?><?php echo $d['ymd'] === $selected_date ? ' selected' : ''; ?>"
               href="?year=<?php echo $year; ?>&month=<?php echo $month; ?>&date=<?php echo $d['ymd']; ?>">
                <div class="cal-day-num"><?php echo $d['day']; ?></div>
                <?php foreach (($entries_by_date[$d['ymd']] ?? []) as $e): ?>
                    <div class="cal-chip<?php echo $e['visibility'] === 'private' ? ' private' : ''; ?>">
                        <?php echo schedule_time_short(substr($e['start_at'], 11, 8)); ?>
                        <?php echo htmlspecialchars($e['title'], ENT_QUOTES, 'UTF-8'); ?>
                    </div>
                <?php endforeach; ?>
            </a>
        <?php endforeach; ?>
    </div>

</div>

<?php if ($selected_date !== ''): ?>
<div class="card day-detail">
    <h2><?php echo htmlspecialchars($selected_date, ENT_QUOTES, 'UTF-8'); ?> の予定</h2>

    <?php if (!$selected_entries): ?>
        <p class="empty-day">この日の予定はまだ登録されていません。</p>
    <?php else: ?>
        <?php foreach ($selected_entries as $e): ?>
        <div class="entry-item">
            <div>
                <span class="entry-time">
                    <?php echo schedule_time_short(substr($e['start_at'], 11, 8)); ?>〜<?php echo schedule_time_short(substr($e['end_at'], 11, 8)); ?>
                </span>
                <?php echo htmlspecialchars($e['title'], ENT_QUOTES, 'UTF-8'); ?>
                <span class="entry-vis<?php echo $e['visibility'] === 'private' ? ' private' : ''; ?>">
                    <?php echo $e['visibility'] === 'private' ? '非公開' : '学生に公開'; ?>
                </span>
            </div>
            <form method="post" onsubmit="return confirm('この予定を削除しますか？');">
                <input type="hidden" name="action" value="delete">
                <input type="hidden" name="schedule_id" value="<?php echo $e['schedule_id']; ?>">
                <input type="hidden" name="date" value="<?php echo htmlspecialchars($selected_date, ENT_QUOTES, 'UTF-8'); ?>">
                <button type="submit" class="delete-btn">削除</button>
            </form>
        </div>
        <?php endforeach; ?>
    <?php endif; ?>

    <form method="post">
        <input type="hidden" name="action" value="add">

        <label>タイトル</label>
        <input type="text" name="title" required placeholder="例：授業、会議、出張など">

        <label>日付</label>
        <input type="date" name="date" required value="<?php echo htmlspecialchars($selected_date, ENT_QUOTES, 'UTF-8'); ?>">

        <div class="time-row">
            <div>
                <label>開始時間</label>
                <input type="time" name="start_time" required>
            </div>
            <div>
                <label>終了時間</label>
                <input type="time" name="end_time" required>
            </div>
        </div>

        <label>メモ（任意）</label>
        <textarea name="description" rows="3"></textarea>

        <div class="checkbox-row">
            <input type="checkbox" id="visibility" name="visibility" value="public" checked>
            <label for="visibility" style="margin:0;">学生の空き状況確認画面にも「対応不可」として表示する</label>
        </div>

        <button type="submit" class="submit-btn">この予定を登録する</button>
    </form>
</div>
<?php endif; ?>

<a href="teacher_menu.php" class="back-btn">教員メニューへ戻る</a>

</div>

</body>
</html>
