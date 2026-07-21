<?php
require_once 'config.php';
require_once 'chat_common.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

if ((int)$_SESSION['role_id'] !== 1) {
    header('Location: menu.php');
    exit;
}

$my_user_id = $_SESSION['user_id'];

$teacher_id = filter_input(INPUT_GET, 'teacher_id', FILTER_VALIDATE_INT);

/* --- 会話相手が指定されている場合 --- */
if ($teacher_id) {

    $stmt = $pdo->prepare("
        SELECT t.teacher_id, u.user_id, u.name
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

    $teacher_user_id = $teacher['user_id'];
    $upload_error = '';

    /* 送信処理 */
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
                INSERT INTO messages (sender_user_id, receiver_user_id, message, attachment_path, attachment_name)
                VALUES (?, ?, ?, ?, ?)
            ");
            $stmt->execute([
                $my_user_id,
                $teacher_user_id,
                $message,
                $attachment['path'] ?? null,
                $attachment['name'] ?? null,
            ]);

            header('Location: chat.php?teacher_id=' . $teacher_id);
            exit;
        }
    }

    /* 会話履歴取得(両方向) */
    $stmt = $pdo->prepare("
        SELECT message_id, sender_user_id, message, attachment_path, attachment_name, created_at
        FROM messages
        WHERE (sender_user_id = ? AND receiver_user_id = ?)
           OR (sender_user_id = ? AND receiver_user_id = ?)
        ORDER BY created_at
    ");
    $stmt->execute([$my_user_id, $teacher_user_id, $teacher_user_id, $my_user_id]);
    $thread = $stmt->fetchAll(PDO::FETCH_ASSOC);

    /* この会話を開いたので、相手からの未読メッセージを既読にする */
    mark_thread_read($pdo, $my_user_id, $teacher_user_id);
}

/* --- 会話相手一覧・新規開始用の教員一覧（会話画面が未選択のときに使用） --- */
if (!$teacher_id) {

    $stmt = $pdo->prepare("
        SELECT
            t.teacher_id,
            u.name AS teacher_name,
            MAX(m.created_at) AS last_time,
            SUM(CASE WHEN m.receiver_user_id = :me AND m.is_read = 0 THEN 1 ELSE 0 END) AS unread_count
        FROM messages m
        JOIN users u ON u.user_id = IF(m.sender_user_id = :me, m.receiver_user_id, m.sender_user_id)
        JOIN teachers t ON t.user_id = u.user_id
        WHERE m.sender_user_id = :me OR m.receiver_user_id = :me
        GROUP BY t.teacher_id, u.name
        ORDER BY last_time DESC
    ");
    $stmt->execute(['me' => $my_user_id]);
    $conversations = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $stmt = $pdo->query("
        SELECT t.teacher_id, u.name
        FROM teachers t
        JOIN users u ON t.user_id = u.user_id
        WHERE u.status = 'active'
        ORDER BY u.name
    ");
    $all_teachers = $stmt->fetchAll(PDO::FETCH_ASSOC);
}
?>

<!DOCTYPE html>
<html lang="ja">
<head>
<meta charset="UTF-8">
<title>チャット</title>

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

.card-pad{
    padding:26px;
}

h1{
    border-left:6px solid #4a90e2;
    padding-left:12px;
    font-size:24px;
    margin:0 0 20px;
}

/* --- 会話一覧 --- */
.conv-item{
    display:flex;
    align-items:center;
    gap:14px;
    padding:14px 16px;
    border-radius:12px;
    text-decoration:none;
    color:#222;
    margin-bottom:10px;
    background:#f7f8fa;
    position:relative;
}

.conv-item:hover{
    background:#eef3fb;
}

.conv-avatar{
    width:44px;
    height:44px;
    border-radius:50%;
    background:#4a90e2;
    color:white;
    font-weight:bold;
    display:flex;
    align-items:center;
    justify-content:center;
    flex-shrink:0;
}

.conv-name{
    font-weight:bold;
}

.conv-time{
    font-size:12px;
    color:#888;
}

.unread-badge{
    margin-left:auto;
    flex-shrink:0;
    min-width:20px;
    height:20px;
    padding:0 6px;
    border-radius:10px;
    background:#e74c3c;
    color:white;
    font-size:11px;
    font-weight:bold;
    display:flex;
    align-items:center;
    justify-content:center;
}

.empty{
    color:#888;
    padding:10px 0 25px;
}

.new-conv{
    margin-top:10px;
    padding-top:20px;
    border-top:1px solid #eee;
}

.new-conv label{
    display:block;
    font-weight:bold;
    margin-bottom:8px;
    font-size:14px;
}

.new-conv select{
    width:100%;
    padding:11px;
    border-radius:8px;
    border:1px solid #ccc;
}

.new-conv button{
    display:block;
    width:100%;
    margin-top:12px;
    padding:12px;
    border:none;
    border-radius:8px;
    background:#4a90e2;
    color:white;
    font-size:15px;
    cursor:pointer;
}

.new-conv button:hover{
    background:#357abd;
}

/* --- スレッド（LINE風） --- */
.thread-header{
    display:flex;
    align-items:center;
    gap:12px;
    padding:16px 20px;
    border-bottom:1px solid #eee;
    background:#fff;
}

.thread-header .conv-avatar{
    width:40px;
    height:40px;
    font-size:15px;
}

.thread-header .t-name{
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
    background:#4a90e2;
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
    background:#4a90e2;
    color:white;
    font-size:14px;
    cursor:pointer;
}

.send-form button:hover{
    background:#357abd;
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
    padding:14px 20px;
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

<?php if (!$teacher_id): ?>

<h1>チャット</h1>

<div class="card">
<div class="card-pad">

    <?php if (!$conversations): ?>
        <p class="empty">まだ会話はありません。下から相手を選んで話しかけてみましょう。</p>
    <?php else: ?>
        <?php foreach ($conversations as $c): ?>
        <a class="conv-item" href="chat.php?teacher_id=<?php echo $c['teacher_id']; ?>">
            <div class="conv-avatar"><?php echo htmlspecialchars(mb_substr($c['teacher_name'], 0, 1), ENT_QUOTES, 'UTF-8'); ?></div>
            <div>
                <div class="conv-name"><?php echo htmlspecialchars($c['teacher_name'], ENT_QUOTES, 'UTF-8'); ?></div>
                <div class="conv-time"><?php echo htmlspecialchars($c['last_time'], ENT_QUOTES, 'UTF-8'); ?></div>
            </div>
            <?php echo unread_badge((int)$c['unread_count']); ?>
        </a>
        <?php endforeach; ?>
    <?php endif; ?>

    <div class="new-conv">
        <form method="get">
            <label>新しく話しかける先生を選ぶ</label>
            <select name="teacher_id" required>
                <option value="">選択してください</option>
                <?php foreach ($all_teachers as $t): ?>
                <option value="<?php echo $t['teacher_id']; ?>">
                    <?php echo htmlspecialchars($t['name'], ENT_QUOTES, 'UTF-8'); ?>
                </option>
                <?php endforeach; ?>
            </select>
            <button type="submit">会話を開く</button>
        </form>
    </div>

</div>
</div>

<div class="back-bar">
    <a href="menu.php" class="back-btn">← メニューに戻る</a>
</div>

<?php else: ?>

<div class="card">

    <div class="thread-header">
        <div class="conv-avatar"><?php echo htmlspecialchars(mb_substr($teacher['name'], 0, 1), ENT_QUOTES, 'UTF-8'); ?></div>
        <div class="t-name"><?php echo htmlspecialchars($teacher['name'], ENT_QUOTES, 'UTF-8'); ?> 先生</div>
    </div>

    <?php if ($upload_error): ?>
        <div class="upload-error"><?php echo htmlspecialchars($upload_error, ENT_QUOTES, 'UTF-8'); ?></div>
    <?php endif; ?>

    <div class="thread-body" id="thread-body" data-teacher-id="<?php echo $teacher_id; ?>" data-last-id="<?php echo $thread ? (int)end($thread)['message_id'] : 0; ?>">
        <?php if (!$thread): ?>
            <p class="empty">まだメッセージがありません。最初のメッセージを送ってみましょう。</p>
        <?php endif; ?>

        <?php foreach ($thread as $m):
            $is_me = (int)$m['sender_user_id'] === (int)$my_user_id;
        ?>
        <div class="bubble-row <?php echo $is_me ? 'me' : 'them'; ?>" data-message-id="<?php echo $m['message_id']; ?>">
            <div class="bubble">
                <?php if ($m['message'] !== ''): ?>
                    <div><?php echo nl2br(htmlspecialchars($m['message'], ENT_QUOTES, 'UTF-8')); ?></div>
                <?php endif; ?>
                <?php if ($m['attachment_path']): ?>
                    <?php if (chat_attachment_is_image($m['attachment_name'])): ?>
                        <a href="chat_download.php?message_id=<?php echo $m['message_id']; ?>" target="_blank">
                            <img class="bubble-image" src="chat_download.php?message_id=<?php echo $m['message_id']; ?>" alt="<?php echo htmlspecialchars($m['attachment_name'], ENT_QUOTES, 'UTF-8'); ?>">
                        </a>
                    <?php else: ?>
                        <a class="bubble-file" href="chat_download.php?message_id=<?php echo $m['message_id']; ?>">📎 <?php echo htmlspecialchars($m['attachment_name'], ENT_QUOTES, 'UTF-8'); ?></a>
                    <?php endif; ?>
                <?php endif; ?>
            </div>
            <div class="bubble-time"><?php echo htmlspecialchars(substr($m['created_at'], 5, 11), ENT_QUOTES, 'UTF-8'); ?></div>
        </div>
        <?php endforeach; ?>
    </div>

    <form method="post" class="send-form" enctype="multipart/form-data" id="send-form">
        <label class="file-btn" title="ファイルを添付">
            📎
            <input type="file" name="attachment" id="attachment-input">
        </label>
        <textarea name="message" placeholder="メッセージを入力"></textarea>
        <button type="submit">送信</button>
    </form>
    <div class="file-name" id="file-name"></div>

</div>

<div class="back-bar">
    <a href="chat.php" class="back-btn">← 会話一覧へ戻る</a>
</div>

<script>
var box = document.getElementById('thread-body');

if (box) {
    box.scrollTop = box.scrollHeight;

    var teacherId = box.getAttribute('data-teacher-id');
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
        fetch('chat_poll.php?teacher_id=' + encodeURIComponent(teacherId) + '&after_id=' + lastId)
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

<?php endif; ?>

</div>

</body>
</html>
