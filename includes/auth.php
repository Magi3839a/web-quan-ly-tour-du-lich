<?php
declare(strict_types=1);

require_once __DIR__ . '/repositories.php';

use App\Repositories\AccountRepository;

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

function verify_csrf(): void
{
    $token = $_POST['csrf_token'] ?? '';
    if (!is_string($token) || !hash_equals(csrf_token(), $token)) {
        http_response_code(403);
        die('Phiên làm việc không hợp lệ hoặc đã hết hạn (CSRF). Vui lòng tải lại trang.');
    }
}

function current_user(): ?array
{
    return $_SESSION['user'] ?? null;
}

function is_logged_in(): bool
{
    return !empty($_SESSION['user']);
}

function is_admin(): bool
{
    $u = current_user();
    return $u !== null && in_array($u['VaiTro'] ?? '', ['Quản trị', 'Điều hành'], true);
}

function is_staff(): bool
{
    $u = current_user();
    if ($u === null) {
        return false;
    }
    if (($u['AccountType'] ?? '') === 'staff') {
        return true;
    }
    return is_admin();
}

function is_customer_account(): bool
{
    $u = current_user();
    return $u !== null && !empty($u['MaKH']) && ($u['AccountType'] ?? 'customer') === 'customer';
}

function refresh_user_session(PDO $pdo, ?string $accountId = null, ?string $accountType = null): void
{
    $sess = current_user();
    $type = $accountType ?? ($sess['AccountType'] ?? 'customer');
    $id = $accountId ?? ($sess['AccountId'] ?? ($sess['MaKH'] ?? null));
    if (!$id) {
        return;
    }

    $payload = AccountRepository::loadSessionPayload($pdo, (string)$type, (string)$id);
    if ($payload !== null) {
        $_SESSION['user'] = $payload;
    }
}

function require_login(string $redirectBack = ''): void
{
    if (!is_logged_in()) {
        set_flash('warning', 'Vui lòng đăng nhập để tiếp tục.');
        $target = 'login.php' . ($redirectBack !== '' ? '?next=' . urlencode($redirectBack) : '');
        redirect($target);
    }
}

function require_admin(): void
{
    require_login($_SERVER['REQUEST_URI'] ?? 'admin/index.php');
    if (!is_admin()) {
        audit_log('UNAUTHORIZED_ADMIN_ACCESS', $_SERVER['REQUEST_URI'] ?? 'admin', 'Từ chối truy cập khu vực quản trị');
        set_flash('danger', 'Bạn không có quyền truy cập trang quản trị.');
        $u = current_user();
        if (($u['AccountType'] ?? '') === 'staff') {
            redirect('staff/index.php');
        }
        redirect('index.php');
    }
}

function require_staff(): void
{
    require_login($_SERVER['REQUEST_URI'] ?? 'staff/index.php');
    if (!is_staff()) {
        audit_log('UNAUTHORIZED_STAFF_ACCESS', $_SERVER['REQUEST_URI'] ?? 'staff', 'Từ chối truy cập cổng nhân viên');
        set_flash('danger', 'Khu vực này dành riêng cho nhân sự điều hành, hướng dẫn viên và tài xế.');
        redirect('index.php');
    }
}

function require_customer_account(string $redirectBack = ''): void
{
    require_login($redirectBack);
    if (!is_customer_account()) {
        set_flash('info', 'Chức năng đặt tour và quản lý đơn dành cho tài khoản khách hàng.');
        redirect(is_staff() ? 'staff/index.php' : 'index.php');
    }
}
