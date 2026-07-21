<?php
// チャットの未読・既読管理 共通処理

function unread_message_count(PDO $pdo, int $user_id): int
{
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM messages WHERE receiver_user_id = ? AND is_read = 0");
    $stmt->execute([$user_id]);
    return (int)$stmt->fetchColumn();
}

function mark_thread_read(PDO $pdo, int $my_user_id, int $other_user_id): void
{
    $stmt = $pdo->prepare("
        UPDATE messages
        SET is_read = 1
        WHERE receiver_user_id = ?
          AND sender_user_id = ?
          AND is_read = 0
    ");
    $stmt->execute([$my_user_id, $other_user_id]);
}

function unread_badge(int $count): string
{
    if ($count <= 0) {
        return '';
    }
    $label = $count > 9 ? '9+' : (string)$count;
    return '<span class="unread-badge">' . $label . '</span>';
}

// --- チャット添付ファイル関連 ---

const CHAT_ATTACHMENT_MAX_SIZE = 10 * 1024 * 1024; // 10MB

const CHAT_ATTACHMENT_ALLOWED_EXT = [
    'jpg', 'jpeg', 'png', 'gif',
    'pdf', 'txt',
    'doc', 'docx', 'xls', 'xlsx', 'ppt', 'pptx',
    'zip',
];

const CHAT_ATTACHMENT_IMAGE_EXT = ['jpg', 'jpeg', 'png', 'gif'];

// htdocs の外（Webから直接アクセスできない場所）に保存する
function chat_attachment_dir(): string
{
    $dir = dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . 'school_app_chat_uploads';

    if (!is_dir($dir)) {
        mkdir($dir, 0777, true);
    }

    return $dir;
}

function chat_attachment_is_image(string $filename): bool
{
    $ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
    return in_array($ext, CHAT_ATTACHMENT_IMAGE_EXT, true);
}

/**
 * アップロードされたファイルを検証・保存する。
 * 戻り値: ['path' => 保存名, 'name' => 元のファイル名] / ファイル未選択なら null
 * 検証エラー時は例外(RuntimeException)を投げる
 */
function chat_handle_upload(array $file): ?array
{
    if (!isset($file['error']) || $file['error'] === UPLOAD_ERR_NO_FILE) {
        return null;
    }

    if ($file['error'] !== UPLOAD_ERR_OK) {
        throw new RuntimeException('ファイルのアップロードに失敗しました。');
    }

    if ($file['size'] > CHAT_ATTACHMENT_MAX_SIZE) {
        throw new RuntimeException('ファイルサイズは10MBまでです。');
    }

    $originalName = $file['name'];
    $ext = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));

    if (!in_array($ext, CHAT_ATTACHMENT_ALLOWED_EXT, true)) {
        throw new RuntimeException('このファイル形式は送信できません。');
    }

    $storedName = bin2hex(random_bytes(16)) . '.' . $ext;
    $destination = chat_attachment_dir() . DIRECTORY_SEPARATOR . $storedName;

    if (!move_uploaded_file($file['tmp_name'], $destination)) {
        throw new RuntimeException('ファイルの保存に失敗しました。');
    }

    return ['path' => $storedName, 'name' => $originalName];
}
