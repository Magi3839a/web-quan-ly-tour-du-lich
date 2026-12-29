<?php
declare(strict_types=1);

require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/helpers.php';
require_once __DIR__ . '/includes/auth.php';

use App\Repositories\AccountRepository;

if (is_logged_in()) {
    redirect('index.php');
}

$pdo = get_db();
$errorMsg = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    $hoTen = trim((string)($_POST['ho_ten'] ?? ''));
    $ngaySinh = $_POST['ngay_sinh'] ?: null;
    $gioiTinh = $_POST['gioi_tinh'] ?: 'Nam';
    $sdt = trim((string)($_POST['so_dien_thoai'] ?? ''));
    $email = trim((string)($_POST['email'] ?? ''));
    $diaChi = trim((string)($_POST['dia_chi'] ?? ''));
    $username = trim((string)($_POST['ten_dang_nhap'] ?? ''));
    $password = (string)($_POST['mat_khau'] ?? '');

    if ($hoTen === '' || $username === '' || strlen($password) < 6) {
        $errorMsg = 'Vui lòng nhập đầy đủ họ tên, tên đăng nhập và mật khẩu từ 6 ký tự trở lên.';
    } elseif (!preg_match('/^[A-Za-z0-9_.-]{3,50}$/', $username)) {
        $errorMsg = 'Tên đăng nhập chỉ được chứa chữ, số và ký tự _ . - (3 đến 50 ký tự).';
    } elseif (AccountRepository::usernameExistsAnywhere($pdo, $username)) {
        $errorMsg = 'Tên đăng nhập này đã được sử dụng trong hệ thống.';
    } else {
        try {
            AccountRepository::registerCustomer($pdo, [
                'HoTen' => $hoTen,
                'NgaySinh' => $ngaySinh,
                'GioiTinh' => $gioiTinh,
                'SoDienThoai' => $sdt,
                'DiaChi' => $diaChi,
                'Email' => $email ?: null,
                'TenDangNhap' => $username,
                'MatKhau' => $password,
            ]);
            set_flash('success', 'Đăng ký tài khoản thành công. Bạn có thể đăng nhập ngay bây giờ.');
            redirect('login.php');
        } catch (PDOException $ex) {
            $errorMsg = friendly_db_error($ex);
        }
    }
}

$pageTitle = 'Đăng ký tài khoản';
$activePage = '';
require_once __DIR__ . '/includes/header.php';
?>

<div class="container my-5">
    <div class="row justify-content-center">
        <div class="col-md-7">
            <div class="card border-0 shadow-sm rounded-4 p-4 bg-white">
                <div class="text-center mb-4">
                    <i class="bi bi-person-plus fs-1 text-success"></i>
                    <h4 class="fw-bold mt-2 mb-1">Đăng ký tài khoản khách hàng</h4>
                    <p class="small text-secondary mb-0">Tạo tài khoản để đặt tour và theo dõi hóa đơn trực tuyến</p>
                </div>

                <?php if ($errorMsg !== ''): ?>
                    <div class="alert alert-danger small"><?= e($errorMsg) ?></div>
                <?php endif; ?>

                <form method="post">
                    <?= csrf_field() ?>
                    <div class="row g-3">
                        <div class="col-md-8">
                            <label class="form-label small fw-semibold">Họ và tên <span class="text-danger">*</span></label>
                            <input type="text" name="ho_ten" class="form-control" value="<?= e($_POST['ho_ten'] ?? '') ?>" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-semibold">Giới tính</label>
                            <select name="gioi_tinh" class="form-select">
                                <option value="Nam">Nam</option>
                                <option value="Nữ">Nữ</option>
                                <option value="Khác">Khác</option>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Ngày sinh</label>
                            <input type="date" name="ngay_sinh" class="form-control" value="<?= e($_POST['ngay_sinh'] ?? '') ?>">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Số điện thoại</label>
                            <input type="text" name="so_dien_thoai" class="form-control" value="<?= e($_POST['so_dien_thoai'] ?? '') ?>" placeholder="09...">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Email</label>
                            <input type="email" name="email" class="form-control" value="<?= e($_POST['email'] ?? '') ?>" placeholder="ten@domain.com">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Địa chỉ</label>
                            <input type="text" name="dia_chi" class="form-control" value="<?= e($_POST['dia_chi'] ?? '') ?>" placeholder="Quận/Huyện, Tỉnh/Thành">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Tên đăng nhập <span class="text-danger">*</span></label>
                            <input type="text" name="ten_dang_nhap" class="form-control" value="<?= e($_POST['ten_dang_nhap'] ?? '') ?>" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Mật khẩu <span class="text-danger">*</span></label>
                            <input type="password" name="mat_khau" class="form-control" minlength="6" required>
                        </div>
                        <div class="col-12 mt-4">
                            <button type="submit" class="btn btn-brand w-100 rounded-pill py-2 fw-semibold">Tạo tài khoản</button>
                        </div>
                    </div>
                </form>
                <div class="text-center mt-3 small">
                    Đã có tài khoản? <a href="<?= e(url('login.php')) ?>" class="fw-semibold text-decoration-none">Đăng nhập</a>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
