<?php
declare(strict_types=1);

require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/helpers.php';
require_once __DIR__ . '/includes/auth.php';

if ($u = current_user()) {
    audit_log('LOGOUT', (string)($u['AccountId'] ?? ''), 'Đăng xuất khỏi hệ thống', $u);
}

$_SESSION = [];
if (ini_get('session.use_cookies')) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
}
session_destroy();

session_start();
set_flash('info', 'Bạn đã đăng xuất khỏi hệ thống.');
redirect('index.php');
