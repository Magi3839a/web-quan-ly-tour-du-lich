<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/pagination.php';
require_once __DIR__ . '/../includes/admin_layout.php';

use App\Repositories\AccountRepository;

require_admin();
$pdo = get_db();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    verify_csrf();
    $action = $_POST['action'];
    $maKH = trim((string)($_POST['ma_kh'] ?? ''));

    try {
        if ($action === 'update_status') {
            $trangThai = trim((string)($_POST['trang_thai'] ?? 'Hoạt động'));
            $vaiTro = trim((string)($_POST['vai_tro'] ?? 'Khách hàng'));

            if ($maKH === (current_user()['MaKH'] ?? '') && $trangThai !== 'Hoạt động') {
                set_flash('warning', 'Không thể tự khóa tài khoản quản trị đang đăng nhập.');
            } else {
                $pdo->prepare('UPDATE KHACH_HANG SET TrangThai = ?, VaiTro = ? WHERE MaKH = ?')
                    ->execute([$trangThai, $vaiTro, $maKH]);
                audit_log('ADMIN_CUSTOMER_ROLE', $maKH, "Đặt vai trò '{$vaiTro}', trạng thái '{$trangThai}'");
                set_flash('success', "Đã cập nhật trạng thái tài khoản {$maKH}.");
            }
        } elseif ($action === 'update_profile') {
            $hoTen = trim((string)($_POST['ho_ten'] ?? ''));
            if ($hoTen === '') {
                set_flash('danger', 'Họ và tên không được để trống.');
            } else {
                AccountRepository::updateCustomerByAdmin($pdo, $maKH, [
                    'HoTen' => $hoTen,
                    'NgaySinh' => $_POST['ngay_sinh'] ?? null,
                    'GioiTinh' => $_POST['gioi_tinh'] ?? null,
                    'SoDienThoai' => trim((string)($_POST['so_dien_thoai'] ?? '')),
                    'Email' => trim((string)($_POST['email'] ?? '')),
                    'DiaChi' => trim((string)($_POST['dia_chi'] ?? '')),
                    'VaiTro' => trim((string)($_POST['vai_tro'] ?? 'Khách hàng')),
                ]);
                if (!empty($_POST['new_password'])) {
                    if (strlen((string)$_POST['new_password']) < 6) {
                        set_flash('warning', 'Đã lưu thông tin nhưng mật khẩu mới phải từ 6 ký tự (chưa đổi mật khẩu).');
                        redirect('admin/customers.php');
                    }
                    AccountRepository::resetCustomerPassword($pdo, $maKH, (string)$_POST['new_password']);
                }
                set_flash('success', "Đã cập nhật hồ sơ khách hàng {$maKH}.");
            }
        }
    } catch (PDOException $ex) {
        set_flash('danger', friendly_db_error($ex));
    }
    redirect('admin/customers.php');
}

$keyword = trim((string)($_GET['keyword'] ?? ''));
$editId = trim((string)($_GET['edit'] ?? ''));
$page = max(1, (int)($_GET['page'] ?? 1));

$editCustomer = null;
if ($editId !== '') {
    $stmtEdit = $pdo->prepare('SELECT * FROM KHACH_HANG WHERE MaKH = ?');
    $stmtEdit->execute([$editId]);
    $editCustomer = $stmtEdit->fetch() ?: null;
}

$totalItems = AccountRepository::countCustomers($pdo, $keyword);
$pagination = build_pagination($totalItems, $page, 12);
$customers = AccountRepository::listCustomers($pdo, $keyword, $pagination['perPage'], $pagination['offset']);

render_admin_header('Quản lý Tài khoản khách hàng', 'customers');
?>

<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <div class="small text-secondary">Tổng số: <strong><?= (int)$totalItems ?></strong> tài khoản khách hàng / quản trị</div>
    <form method="get" class="d-flex gap-2">
        <input type="text" name="keyword" value="<?= e($keyword) ?>" class="form-control form-control-sm" placeholder="Tìm mã KH, tên, SĐT, email..." style="width: 250px;">
        <button class="btn btn-sm btn-primary">Tìm kiếm</button>
        <?php if ($keyword !== ''): ?>
            <a href="<?= e(url('admin/customers.php')) ?>" class="btn btn-sm btn-outline-secondary">Đặt lại</a>
        <?php endif; ?>
    </form>
</div>

<?php if ($editCustomer): ?>
    <div class="card border-primary shadow-sm rounded-4 p-4 mb-4 bg-white">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h6 class="fw-bold mb-0 text-primary">Chỉnh sửa thông tin tài khoản: <?= e($editCustomer['MaKH']) ?> (<?= e($editCustomer['TenDangNhap']) ?>)</h6>
            <a href="<?= e(url('admin/customers.php')) ?>" class="btn btn-sm btn-outline-secondary rounded-pill">Hủy sửa</a>
        </div>
        <form method="post" class="row g-3">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="update_profile">
            <input type="hidden" name="ma_kh" value="<?= e($editCustomer['MaKH']) ?>">
            <div class="col-md-4">
                <label class="form-label small fw-semibold">Họ và tên</label>
                <input type="text" name="ho_ten" class="form-control form-control-sm" value="<?= e($editCustomer['HoTen']) ?>" required>
            </div>
            <div class="col-md-2">
                <label class="form-label small fw-semibold">Ngày sinh</label>
                <input type="date" name="ngay_sinh" class="form-control form-control-sm" value="<?= e($editCustomer['NgaySinh']) ?>">
            </div>
            <div class="col-md-2">
                <label class="form-label small fw-semibold">Giới tính</label>
                <select name="gioi_tinh" class="form-select form-select-sm">
                    <?php foreach (['Nam', 'Nữ', 'Khác'] as $gt): ?>
                        <option value="<?= e($gt) ?>" <?= $editCustomer['GioiTinh'] === $gt ? 'selected' : '' ?>><?= e($gt) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-4">
                <label class="form-label small fw-semibold">Vai trò hệ thống</label>
                <select name="vai_tro" class="form-select form-select-sm">
                    <option value="Khách hàng" <?= $editCustomer['VaiTro'] === 'Khách hàng' ? 'selected' : '' ?>>Khách hàng</option>
                    <option value="Quản trị" <?= $editCustomer['VaiTro'] === 'Quản trị' ? 'selected' : '' ?>>Quản trị</option>
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label small fw-semibold">Số điện thoại</label>
                <input type="text" name="so_dien_thoai" class="form-control form-control-sm" value="<?= e($editCustomer['SoDienThoai']) ?>">
            </div>
            <div class="col-md-3">
                <label class="form-label small fw-semibold">Email</label>
                <input type="email" name="email" class="form-control form-control-sm" value="<?= e($editCustomer['Email']) ?>">
            </div>
            <div class="col-md-3">
                <label class="form-label small fw-semibold">Địa chỉ</label>
                <input type="text" name="dia_chi" class="form-control form-control-sm" value="<?= e($editCustomer['DiaChi']) ?>">
            </div>
            <div class="col-md-3">
                <label class="form-label small fw-semibold">Đặt lại mật khẩu mới (tùy chọn)</label>
                <input type="password" name="new_password" class="form-control form-control-sm" placeholder="Để trống nếu giữ nguyên" minlength="6">
            </div>
            <div class="col-12">
                <button type="submit" class="btn btn-primary btn-sm rounded-pill px-4">Lưu thay đổi hồ sơ</button>
            </div>
        </form>
    </div>
<?php endif; ?>

<div class="card border-0 shadow-sm rounded-4 overflow-hidden bg-white">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0 small">
            <thead class="table-light">
                <tr>
                    <th class="ps-3">Mã KH</th>
                    <th>Họ và tên</th>
                    <th>Tài khoản</th>
                    <th>Liên hệ</th>
                    <th class="text-center">Số đơn</th>
                    <th>Vai trò &amp; Trạng thái</th>
                    <th class="pe-3 text-end">Thao tác</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($customers as $kh): ?>
                    <tr>
                        <td class="ps-3 fw-bold"><?= e($kh['MaKH']) ?></td>
                        <td>
                            <div class="fw-semibold"><?= e($kh['HoTen']) ?></div>
                            <div class="text-muted"><?= e($kh['DiaChi']) ?></div>
                        </td>
                        <td><?= e($kh['TenDangNhap']) ?></td>
                        <td>
                            <div><?= e($kh['SoDienThoai']) ?></div>
                            <div class="text-muted"><?= e($kh['Email']) ?></div>
                        </td>
                        <td class="text-center fw-bold"><?= (int)$kh['SoDon'] ?></td>
                        <td>
                            <span class="badge text-bg-light border"><?= e($kh['VaiTro']) ?></span>
                            <span class="badge <?= e(badge_status_class($kh['TrangThai'])) ?>"><?= e($kh['TrangThai']) ?></span>
                        </td>
                        <td class="pe-3 text-end">
                            <div class="d-inline-flex gap-1 align-items-center">
                                <a href="<?= e(url('admin/customers.php?edit=' . urlencode($kh['MaKH']))) ?>" class="btn btn-sm btn-outline-secondary" title="Sửa hồ sơ & đặt lại mật khẩu">
                                    <i class="bi bi-pencil"></i>
                                </a>
                                <form method="post" class="d-inline-flex gap-1">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="action" value="update_status">
                                    <input type="hidden" name="ma_kh" value="<?= e($kh['MaKH']) ?>">
                                    <select name="vai_tro" class="form-select form-select-sm" style="width: 110px;">
                                        <option value="Khách hàng" <?= $kh['VaiTro'] === 'Khách hàng' ? 'selected' : '' ?>>Khách hàng</option>
                                        <option value="Quản trị" <?= $kh['VaiTro'] === 'Quản trị' ? 'selected' : '' ?>>Quản trị</option>
                                    </select>
                                    <select name="trang_thai" class="form-select form-select-sm" style="width: 110px;">
                                        <option value="Hoạt động" <?= $kh['TrangThai'] === 'Hoạt động' ? 'selected' : '' ?>>Hoạt động</option>
                                        <option value="Tạm khóa" <?= $kh['TrangThai'] === 'Tạm khóa' ? 'selected' : '' ?>>Tạm khóa</option>
                                    </select>
                                    <button class="btn btn-sm btn-outline-primary">Lưu</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<?= render_pagination($pagination, $_GET) ?>

<?php render_admin_footer(); ?>
