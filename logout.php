<?php
require_once 'config.php';
require_once 'access_log_common.php';

if (isset($_SESSION['user_id'])) {
    record_access_log($pdo, (int)$_SESSION['user_id'], 'ログアウト');
}

session_destroy();

header('Location: login.php');
exit;