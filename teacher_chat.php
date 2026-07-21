<?php
require_once 'config.php';
require_once 'chat_common.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

if ((int)$_SESSION['role_id'] !== 2) {
    header('Location: teacher_menu.php');
    exit;
}

$teacher_user_id = $_SESSION['user_id'];

$student_id = $_GET['student_id'] ?? 0;

if (!$student_id) {
    exit('学生が選択されていません。');
}

/* 学生情報取得（学生であることを確認） */
$stmt = $pdo->prepare("
    SELECT name
    FROM users
    WHERE user_id = ?
      AND role_id = 1
");

$stmt->execute([$student_id]);

$student = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$student) {
    exit('学生が見つかりません。');
}

/* 返信送信 */
$upload_error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $message = trim($_POST['message'] ?? '');
    $attachment = null;

    try {
        $attachment = chat_handle_upload($_FILES['attachment'] ?? []);
    } catch (RuntimeException $e) {
        $upload_error = $e->getMessage();
    }

    if ($upload_error === '' && $message === '' && $attachment === null) {
        $upload_error = 'メッセージまたはファイルを入力してください。';
    }

    if ($upload_error === '') {

        $stmt = $pdo->prepare("
            INSERT INTO messages
            (
                sender_user_id,
                receiver_user_id,
                message,
                attachment_path,
                attachment_name
            )
            VALUES
            (
                ?, ?, ?, ?, ?
            )
        ");

        $stmt->execute([
            $teacher_user_id,
            $student_id,
            $message,
            $attachment['path'] ?? null,
            $attachment['name'] ?? null,
        ]);

        header('Location: teacher_chat.php?student_id=' . $student_id);
        exit;
    }
}

/* 会話履歴取得 */
$stmt = $pdo->prepare("
    SELECT
        m.message_id,
        m.sender_user_id,
        m.message,
        m.attachment_path,
        m.attachment_name,
        m.created_at
    FROM messages m
    WHERE
    (
        m.sender_user_id = ?
        AND m.receiver_user_id = ?
    )
    OR
    (
        m.sender_user_id = ?
        AND m.receiver_user_id = ?
    )
    ORDER BY m.created_at
");

$stmt->execute([
    $teacher_user_id,
    $student_id,
    $student_id,
    $teacher_user_id
]);

$messages = $stmt->fetchAll(PDO::FETCH_ASSOC);

/* この会話を開いたので、学生からの未読メッセージを既読にする */
mark_thread_read($pdo, (int)$teacher_user_id, (int)$student_id);
?>

<!DOCTYPE html>
<html lang="ja">
<head>
<meta charset="UTF-8">
<title>チャット返信</title>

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
    max-width:700px;
    margin:auto;
}

.card{
    background:#fff;
    border-radius:16px;
    box-shadow:0 4px 12px rgba(0,0,0,.08);
    overflow:hidden;
}

.thread-header{
    display:flex;
    align-items:center;
    gap:12px;
    padding:16px 20px;
    border-bottom:1px solid #eee;
}

.conv-avatar{
    width:40px;
    height:40px;
    border-radius:50%;
    background:#27ae60;
    color:white;
    font-weight:bold;
    font-size:15px;
    display:flex;
    align-items:center;
    justify-content:center;
    flex-shrink:0;
}

.t-name{
    font-weight:bold;
    font-size:16px;
}

.thread-body{
    background:#e9edf3;
    padding:20px;
    min-height:300px;
    max-height:520px;
    overflow-y:auto;
    display:flex;
    flex-direction:column;
    gap:10px;
}

.empty{
    color:#888;
}

.bubble-row{
    display:flex;
}

.bubble-row.me{
    justify-content:flex-end;
}

.bubble-row.them{
    justify-content:flex-start;
}

.bubble{
    max-width:72%;
    padding:10px 15px;
    font-size:14px;
    line-height:1.5;
    word-break:break-word;
}

.bubble-row.me .bubble{
    background:#27ae60;
    color:white;
    border-radius:18px 18px 4px 18px;
}

.bubble-row.them .bubble{
    background:#ffffff;
    color:#222;
    border-radius:18px 18px 18px 4px;
    box-shadow:0 1px 3px rgba(0,0,0,.1);
}

.bubble-image{
    display:block;
    max-width:100%;
    max-height:240px;
    border-radius:12px;
    margin-top:4px;
}

.bubble-file{
    display:inline-block;
    margin-top:4px;
    padding:8px 12px;
    border-radius:10px;
    background:rgba(255,255,255,.25);
    color:inherit;
    text-decoration:none;
    font-size:13px;
    word-break:break-all;
}

.bubble-row.them .bubble-file{
    background:#f0f3f8;
}

.bubble-time{
    align-self:flex-end;
    font-size:10px;
    color:#8a92a1;
    margin:0 8px;
    white-space:nowrap;
}

.bubble-row.me .bubble-time{
    order:-1;
}

.send-form{
    display:flex;
    gap:10px;
    padding:16px 20px;
    background:#fff;
    border-top:1px solid #eee;
}

.send-form textarea{
    flex:1;
    resize:none;
    padding:11px 14px;
    border-radius:20px;
    border:1px solid #ccc;
    font-family:inherit;
    font-size:14px;
    height:44px;
}

.send-form button{
    padding:0 22px;
    border:none;
    border-radius:20px;
    background:#27ae60;
    color:white;
    font-size:14px;
    cursor:pointer;
}

.send-form button:hover{
    background:#1f8a4d;
}

.file-btn{
    display:flex;
    align-items:center;
    justify-content:center;
    width:44px;
    height:44px;
    border-radius:50%;
    background:#f1f3f6;
    cursor:pointer;
    font-size:18px;
    flex-shrink:0;
}

.file-btn:hover{
    background:#e4e8ee;
}

.file-btn input{
    display:none;
}

.file-name{
    font-size:12px;
    color:#555;
    padding:0 20px 10px;
}

.upload-error{
    color:#c0392b;
    background:#ffecec;
    padding:10px 14px;
    font-size:13px;
}

.back-bar{
    padding:14px 20px 0;
}

.back-btn{
    display:inline-block;
    padding:10px 18px;
    background:#777;
    color:white;
    text-decoration:none;
    border-radius:8px;
    font-size:14px;
}
</style>

</head>
<body>

<div class="container">

<div class="card">

    <div class="thread-header">
        <div class="conv-avatar"><?php echo htmlspecialchars(mb_substr($student['name'], 0, 1), ENT_QUOTES, 'UTF-8'); ?></div>
        <div class="t-name"><?php echo htmlspecialchars($student['name'], ENT_QUOTES, 'UTF-8'); ?> さん</div>
    </div>

    <?php if ($upload_error): ?>
        <div class="upload-error"><?php echo htmlspecialchars($upload_error, ENT_QUOTES, 'UTF-8'); ?></div>
    <?php endif; ?>

    <div class="thread-body" id="thread-body" data-student-id="<?php echo $student_id; ?>" data-last-id="<?php echo $messages ? (int)end($messages)['message_id'] : 0; ?>">
        <?php if (!$messages): ?>
            <p class="empty">まだメッセージがありません。</p>
        <?php endif; ?>

        <?php foreach ($messages as $msg):
            $is_me = (int)$msg['sender_user_id'] === (int)$teacher_user_id;
        ?>
        <div class="bubble-row <?php echo $is_me ? 'me' : 'them'; ?>" data-message-id="<?php echo $msg['message_id']; ?>">
            <div class="bubble">
                <?php if ($msg['message'] !== ''): ?>
                    <div><?php echo nl2br(htmlspecialchars($msg['message'], ENT_QUOTES, 'UTF-8')); ?></div>
                <?php endif; ?>
                <?php if ($msg['attachment_path']): ?>
                    <?php if (chat_attachment_is_image($msg['attachment_name'])): ?>
                        <a href="chat_download.php?message_id=<?php echo $msg['message_id']; ?>" target="_blank">
                            <img class="bubble-image" src="chat_download.php?message_id=<?php echo $msg['message_id']; ?>" alt="<?php echo htmlspecialchars($msg['attachment_name'], ENT_QUOTES, 'UTF-8'); ?>">
                        </a>
                    <?php else: ?>
                        <a class="bubble-file" href="chat_download.php?message_id=<?php echo $msg['message_id']; ?>">📎 <?php echo htmlspecialchars($msg['attachment_name'], ENT_QUOTES, 'UTF-8'); ?></a>
                    <?php endif; ?>
                <?php endif; ?>
            </div>
            <div class="bubble-time"><?php echo htmlspecialchars(substr($msg['created_at'], 5, 11), ENT_QUOTES, 'UTF-8'); ?></div>
        </div>
        <?php endforeach; ?>
    </div>

    <form method="post" class="send-form" enctype="multipart/form-data">
        <label class="file-btn" title="ファイルを添付">
            📎
            <input type="file" name="attachment" id="attachment-input">
        </label>
        <textarea name="message" placeholder="返信を入力"></textarea>
        <button type="submit">送信</button>
    </form>
    <div class="file-name" id="file-name"></div>

</div>

<div class="back-bar">
    <a href="teacher_messages.php" class="back-btn">← 受信メッセージへ戻る</a>
</div>

<script>
var box = document.getElementById('thread-body');

if (box) {
    box.scrollTop = box.scrollHeight;

    var studentId = box.getAttribute('data-student-id');
    var lastId = parseInt(box.getAttribute('data-last-id'), 10) || 0;

    var fileInput = document.getElementById('attachment-input');
    var fileNameBox = document.getElementById('file-name');
    if (fileInput) {
        fileInput.addEventListener('change', function () {
            fileNameBox.textContent = fileInput.files.length ? '選択中: ' + fileInput.files[0].name : '';
        });
    }

    function renderMessage(m) {
        var row = document.createElement('div');
        row.className = 'bubble-row ' + (m.is_me ? 'me' : 'them');
        row.setAttribute('data-message-id', m.message_id);

        var bubble = document.createElement('div');
        bubble.className = 'bubble';

        if (m.message) {
            var textDiv = document.createElement('div');
            textDiv.textContent = m.message;
            textDiv.innerHTML = textDiv.innerHTML.replace(/\n/g, '<br>');
            bubble.appendChild(textDiv);
        }

        if (m.download_url) {
            if (m.attachment_is_image) {
                var a = document.createElement('a');
                a.href = m.download_url;
                a.target = '_blank';
                var img = document.createElement('img');
                img.className = 'bubble-image';
                img.src = m.download_url;
                a.appendChild(img);
                bubble.appendChild(a);
            } else {
                var link = document.createElement('a');
                link.className = 'bubble-file';
                link.href = m.download_url;
                link.textContent = '📎 ' + m.attachment_name;
                bubble.appendChild(link);
            }
        }

        var time = document.createElement('div');
        time.className = 'bubble-time';
        time.textContent = m.time;

        row.appendChild(bubble);
        row.appendChild(time);
        return row;
    }

    function poll() {
        fetch('teacher_chat_poll.php?student_id=' + encodeURIComponent(studentId) + '&after_id=' + lastId)
            .then(function (res) { return res.json(); })
            .then(function (data) {
                if (data.messages && data.messages.length) {
                    var emptyMsg = box.querySelector('.empty');
                    if (emptyMsg) { emptyMsg.remove(); }

                    data.messages.forEach(function (m) {
                        box.appendChild(renderMessage(m));
                        lastId = m.message_id;
                    });
                    box.scrollTop = box.scrollHeight;
                }
            })
            .catch(function () {});
    }

    setInterval(poll, 4000);
}
</script>

</div>

</body>
</html>
