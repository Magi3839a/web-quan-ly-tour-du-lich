<?php
declare(strict_types=1);

require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/helpers.php';
require_once __DIR__ . '/includes/auth.php';

use App\Repositories\AccountRepository;

if (is_logged_in()) {
    $u = current_user();
    if (in_array($u['VaiTro'] ?? '', ['Quản trị', 'Điều hành'], true)) {
        redirect('admin/index.php');
    }
    if (($u['AccountType'] ?? '') === 'staff') {
        redirect('staff/index.php');
    }
    redirect('index.php');
}

$pdo = get_db();
$errorMsg = '';
$next = trim((string)($_GET['next'] ?? $_POST['next'] ?? ''));
if ($next !== '' && (preg_match('#^https?://#i', $next) || str_contains($next, '//') || str_contains($next, "\n"))) {
    $next = '';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $username = trim((string)($_POST['username'] ?? ''));
    $password = (string)($_POST['password'] ?? '');

    if ($username === '' || $password === '') {
        $errorMsg = 'Vui lòng nhập đầy đủ tên đăng nhập và mật khẩu.';
    } else {
        $candidate = AccountRepository::findLoginCandidate($pdo, $username);

        if ($candidate && password_verify($password, (string)$candidate['MatKhau'])) {
            if (!$candidate['IsActive']) {
                $errorMsg = 'Tài khoản này đang bị tạm khóa hoặc ngưng công tác. Vui lòng liên hệ quản trị viên.';
                audit_log('LOGIN_BLOCKED_INACTIVE', $username, 'Đăng nhập bị từ chối do tài khoản không hoạt động');
            } else {
                if (password_needs_rehash((string)$candidate['MatKhau'], PASSWORD_BCRYPT)) {
                    $newHash = password_hash($password, PASSWORD_BCRYPT);
                    if ($candidate['AccountType'] === 'staff') {
                        $pdo->prepare('UPDATE NHAN_VIEN SET MatKhau = ? WHERE MaNhanVien = ?')
                            ->execute([$newHash, $candidate['AccountId']]);
                    } else {
                        $pdo->prepare('UPDATE KHACH_HANG SET MatKhau = ? WHERE MaKH = ?')
                            ->execute([$newHash, $candidate['AccountId']]);
                    }
                }

                session_regenerate_id(true);
                refresh_user_session($pdo, $candidate['AccountId'], $candidate['AccountType']);
                $logged = current_user();

                audit_log('LOGIN_SUCCESS', (string)$candidate['AccountId'], "Đăng nhập thành công với vai trò {$candidate['VaiTro']}", $logged);
                set_flash('success', 'Đăng nhập thành công. Chào mừng ' . ($logged['HoTen'] ?? $username) . '.');

                if ($next !== '') {
                    redirect($next);
                }
                if (in_array($candidate['VaiTro'], ['Quản trị', 'Điều hành'], true)) {
                    redirect('admin/index.php');
                }
                if ($candidate['AccountType'] === 'staff') {
                    redirect('staff/index.php');
                }
                redirect('index.php');
            }
        } else {
            audit_log('LOGIN_FAILED', $username, 'Sai tên đăng nhập hoặc mật khẩu');
            $errorMsg = 'Tên đăng nhập hoặc mật khẩu không đúng.';
        }
    }
}

$pageTitle = 'Đăng nhập';
$activePage = '';
require_once __DIR__ . '/includes/header.php';
?>

<div class="container my-5">
    <div class="row justify-content-center">
        <div class="col-md-6 col-lg-5">
            <div class="card border-0 shadow-sm rounded-4 p-4 bg-white">
                <div class="text-center mb-4">
                    <i class="bi bi-compass-fill fs-1 text-primary"></i>
                    <h4 class="fw-bold mt-2 mb-1">Đăng nhập hệ thống</h4>
                    <p class="small text-secondary mb-0">Dành cho Khách hàng, Hướng dẫn viên, Tài xế và Quản trị viên</p>
                </div>

                <?php if ($errorMsg !== ''): ?>
                    <div class="alert alert-danger small"><?= e($errorMsg) ?></div>
                <?php endif; ?>

                <form method="post">
                    <?= csrf_field() ?>
                    <input type="hidden" name="next" value="<?= e($next) ?>">
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Tên đăng nhập</label>
                        <input type="text" name="username" class="form-control" value="<?= e($_POST['username'] ?? '') ?>" required autofocus>
                    </div>
                    <div class="mb-4">
                        <label class="form-label small fw-semibold">Mật khẩu</label>
                        <input type="password" name="password" class="form-control" required>
                    </div>
                    <button type="submit" class="btn btn-brand w-100 rounded-pill py-2 fw-semibold">Đăng nhập</button>
                </form>

                <div class="text-center mt-3 small">
                    Chưa có tài khoản khách hàng? <a href="<?= e(url('register.php')) ?>" class="fw-semibold text-decoration-none">Đăng ký ngay</a>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
