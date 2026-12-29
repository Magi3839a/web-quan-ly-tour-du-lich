<?php
declare(strict_types=1);

require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/helpers.php';
require_once __DIR__ . '/includes/auth.php';

require_customer_account('profile.php');
$pdo = get_db();
$maKH = (string)current_user()['MaKH'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = $_POST['action'] ?? 'update_profile';

    if ($action === 'update_profile') {
        $hoTen = trim((string)($_POST['ho_ten'] ?? ''));
        $ngaySinh = $_POST['ngay_sinh'] ?: null;
        $gioiTinh = $_POST['gioi_tinh'] ?: null;
        $sdt = trim((string)($_POST['so_dien_thoai'] ?? ''));
        $email = trim((string)($_POST['email'] ?? ''));
        $diaChi = trim((string)($_POST['dia_chi'] ?? ''));

        if ($hoTen === '') {
            set_flash('danger', 'Họ tên không được để trống.');
        } else {
            try {
                $stmt = $pdo->prepare("UPDATE KHACH_HANG SET HoTen = ?, NgaySinh = ?, GioiTinh = ?, SoDienThoai = ?, Email = ?, DiaChi = ? WHERE MaKH = ?");
                $stmt->execute([$hoTen, $ngaySinh, $gioiTinh, $sdt, $email ?: null, $diaChi, $maKH]);
                refresh_user_session($pdo, $maKH);
                set_flash('success', 'Đã cập nhật thông tin cá nhân.');
            } catch (PDOException $ex) {
                set_flash('danger', friendly_db_error($ex));
            }
        }
        redirect('profile.php');
    }

    if ($action === 'change_password') {
        $currentPass = (string)($_POST['current_password'] ?? '');
        $newPass = (string)($_POST['new_password'] ?? '');
        $confirmPass = (string)($_POST['confirm_password'] ?? '');

        $stmt = $pdo->prepare("SELECT MatKhau FROM KHACH_HANG WHERE MaKH = ?");
        $stmt->execute([$maKH]);
        $hash = (string)$stmt->fetchColumn();

        if (!password_verify($currentPass, $hash)) {
            set_flash('danger', 'Mật khẩu hiện tại không chính xác.');
        } elseif (strlen($newPass) < 6) {
            set_flash('danger', 'Mật khẩu mới cần tối thiểu 6 ký tự.');
        } elseif ($newPass !== $confirmPass) {
            set_flash('danger', 'Xác nhận mật khẩu mới không khớp.');
        } else {
            $newHash = password_hash($newPass, PASSWORD_BCRYPT);
            $upd = $pdo->prepare("UPDATE KHACH_HANG SET MatKhau = ? WHERE MaKH = ?");
            $upd->execute([$newHash, $maKH]);
            set_flash('success', 'Đã đổi mật khẩu thành công.');
        }
        redirect('profile.php');
    }
}

$stmt = $pdo->prepare("SELECT * FROM KHACH_HANG WHERE MaKH = ?");
$stmt->execute([$maKH]);
$profile = $stmt->fetch();

$pageTitle = 'Thông tin cá nhân';
$activePage = '';
require_once __DIR__ . '/includes/header.php';
?>

<div class="container my-5">
    <div class="row g-4 justify-content-center">
        <div class="col-lg-7">
            <div class="card border-0 shadow-sm rounded-4 p-4 bg-white">
                <h4 class="fw-bold mb-4">Hồ sơ khách hàng</h4>
                <form method="post">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="update_profile">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Mã khách hàng</label>
                            <input type="text" class="form-control bg-light" value="<?= e($profile['MaKH']) ?>" readonly>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Tên đăng nhập</label>
                            <input type="text" class="form-control bg-light" value="<?= e($profile['TenDangNhap']) ?>" readonly>
                        </div>
                        <div class="col-md-8">
                            <label class="form-label small fw-semibold">Họ và tên</label>
                            <input type="text" name="ho_ten" class="form-control" value="<?= e($profile['HoTen']) ?>" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-semibold">Giới tính</label>
                            <select name="gioi_tinh" class="form-select">
                                <option value="Nam" <?= $profile['GioiTinh'] === 'Nam' ? 'selected' : '' ?>>Nam</option>
                                <option value="Nữ" <?= $profile['GioiTinh'] === 'Nữ' ? 'selected' : '' ?>>Nữ</option>
                                <option value="Khác" <?= $profile['GioiTinh'] === 'Khác' ? 'selected' : '' ?>>Khác</option>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Ngày sinh</label>
                            <input type="date" name="ngay_sinh" class="form-control" value="<?= e($profile['NgaySinh']) ?>">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Số điện thoại</label>
                            <input type="text" name="so_dien_thoai" class="form-control" value="<?= e($profile['SoDienThoai']) ?>">
                        </div>
                        <div class="col-12">
                            <label class="form-label small fw-semibold">Email</label>
                            <input type="email" name="email" class="form-control" value="<?= e($profile['Email']) ?>">
                        </div>
                        <div class="col-12">
                            <label class="form-label small fw-semibold">Địa chỉ</label>
                            <input type="text" name="dia_chi" class="form-control" value="<?= e($profile['DiaChi']) ?>">
                        </div>
                    </div>
                    <button type="submit" class="btn btn-brand rounded-pill px-4 mt-4">Lưu thay đổi</button>
                </form>
            </div>
        </div>

        <div class="col-lg-4">
            <div class="card border-0 shadow-sm rounded-4 p-4 bg-white">
                <h5 class="fw-bold mb-3">Đổi mật khẩu</h5>
                <form method="post">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="change_password">
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Mật khẩu hiện tại</label>
                        <input type="password" name="current_password" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Mật khẩu mới</label>
                        <input type="password" name="new_password" class="form-control" minlength="6" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Nhập lại mật khẩu mới</label>
                        <input type="password" name="confirm_password" class="form-control" minlength="6" required>
                    </div>
                    <button type="submit" class="btn btn-outline-dark rounded-pill w-100">Cập nhật mật khẩu</button>
                </form>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
