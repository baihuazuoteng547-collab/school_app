<?php
// バックアップ関連の共通設定

const BACKUP_DB_HOST = 'localhost';
const BACKUP_DB_USER = 'root';
const BACKUP_DB_NAME = 'teacher_reservation_db';
const BACKUP_MYSQLDUMP_PATH = 'C:\\xampp\\mysql\\bin\\mysqldump.exe';

// htdocs の外（Webから直接アクセスできない場所）に保存する
function backup_storage_dir(): string
{
    // __DIR__ = C:\xampp\htdocs\school_app → 2階層上 = C:\xampp
    return dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . 'school_app_backups';
}

function backup_status_label(string $status): string
{
    return match ($status) {
        'success' => '成功',
        'failed'  => '失敗',
        'running' => '実行中',
        default   => $status,
    };
}

function backup_status_color(string $status): string
{
    return match ($status) {
        'success' => '#2f9e44',
        'failed'  => '#e03131',
        'running' => '#f0a500',
        default   => '#868e96',
    };
}
