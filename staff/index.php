<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/auth.php';

use App\Repositories\StaffRepository;

require_staff();
$pdo = get_db();
$user = current_user();
$maNV = (string)($user['MaNhanVien'] ?? '');
$isManager = is_admin();

// Nếu Quản trị viên đăng nhập bằng KH01 không gắn MaNhanVien vẫn xem được toàn bộ lịch điều hành
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $maNV !== '') {
    verify_csrf();
    $action = $_POST['action'] ?? '';

    if ($action === 'update_profile') {
        try {
            StaffRepository::updateOwnProfile(
                $pdo,
                $maNV,
                trim((string)($_POST['so_dien_thoai'] ?? '')),
                trim((string)($_POST['email'] ?? '')),
                trim((string)($_POST['dia_chi'] ?? ''))
            );
            refresh_user_session($pdo, $maNV, 'staff');
            set_flash('success', 'Đã cập nhật thông tin liên hệ nhân sự.');
        } catch (PDOException $ex) {
            set_flash('danger', friendly_db_error($ex));
        }
        redirect('staff/index.php');
    }

    if ($action === 'change_password') {
        $curr = (string)($_POST['current_password'] ?? '');
        $newPw = (string)($_POST['new_password'] ?? '');
        $conf = (string)($_POST['confirm_password'] ?? '');
        if (strlen($newPw) < 6) {
            set_flash('danger', 'Mật khẩu mới cần tối thiểu 6 ký tự.');
        } elseif ($newPw !== $conf) {
            set_flash('danger', 'Xác nhận mật khẩu mới không khớp.');
        } elseif (!StaffRepository::changeOwnPassword($pdo, $maNV, $curr, $newPw)) {
            set_flash('danger', 'Mật khẩu hiện tại không chính xác.');
        } else {
            set_flash('success', 'Đổi mật khẩu thành công.');
        }
        redirect('staff/index.php');
    }
}

$staffRecord = $maNV !== '' ? StaffRepository::findStaff($pdo, $maNV) : null;
$assignedTours = StaffRepository::listAssignedToursForStaff($pdo, $maNV, $isManager);

$selectedTour = trim((string)($_GET['tour'] ?? ''));
$manifest = null;
if ($selectedTour !== '') {
    $manifest = StaffRepository::getStaffTourManifest($pdo, $maNV, $selectedTour, $isManager);
    if (!$manifest) {
        set_flash('warning', 'Bạn không được phân công trên tour này hoặc tour không tồn tại.');
        redirect('staff/index.php');
    }
}

$pageTitle = 'Cổng nhân viên & Điều hành tour';
$activePage = 'staff';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="container my-4">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
        <div>
            <h1 class="h3 fw-bold mb-1">Cổng tác nghiệp nhân viên</h1>
            <p class="small text-secondary mb-0">
                Xin chào <strong><?= e($user['HoTen']) ?></strong>
                <span class="badge bg-success-subtle text-success rounded-pill ms-1"><?= e($user['VaiTro']) ?></span>
                <?php if ($maNV !== ''): ?>
                    <span class="text-muted ms-2">Mã NV: <?= e($maNV) ?></span>
                <?php endif; ?>
            </p>
        </div>
        <div class="d-flex gap-2">
            <?php if ($isManager): ?>
                <a href="<?= e(url('admin/index.php')) ?>" class="btn btn-outline-danger btn-sm rounded-pill px-3">
                    <i class="bi bi-speedometer2 me-1"></i>Khu vực quản trị
                </a>
            <?php endif; ?>
            <a href="<?= e(url('tours.php')) ?>" class="btn btn-outline-secondary btn-sm rounded-pill px-3">Xem trang chủ tour</a>
        </div>
    </div>

    <?php if ($manifest): ?>
        <?php $as = $manifest['assignment']; ?>
        <div class="card border-0 shadow-sm rounded-4 p-4 bg-white mb-4">
            <div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-3 pb-3 border-bottom">
                <div>
                    <a href="<?= e(url('staff/index.php')) ?>" class="small text-decoration-none"><i class="bi bi-arrow-left me-1"></i>Quay lại danh sách phân công</a>
                    <h4 class="fw-bold mt-2 mb-1"><?= e($as['TenTour']) ?> (<?= e($as['MaTour']) ?>)</h4>
                    <div class="small text-secondary">
                        Khởi hành: <strong><?= e(format_date($as['NgayKhoiHanh'])) ?></strong> - <?= e(format_date($as['NgayKetThuc'])) ?>
                        | Phương tiện: <strong><?= e($as['TenPhuongTien']) ?> (<?= e($as['BienSoXe']) ?>)</strong>
                    </div>
                </div>
                <span class="badge <?= e(badge_status_class($as['TrangThaiTour'])) ?> rounded-pill px-3 py-2">
                    <?= (int)$as['TongKhach'] ?> / <?= (int)$as['SoLuongToiDa'] ?> khách
                </span>
            </div>

            <div class="row g-3 small mb-4">
                <div class="col-md-4">
                    <div class="p-3 bg-light rounded-3 h-100">
                        <div class="text-secondary mb-1">Hướng dẫn viên</div>
                        <div class="fw-bold"><?= e($as['TenHDV']) ?></div>
                        <div>SĐT: <?= e($as['SdtHDV']) ?></div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="p-3 bg-light rounded-3 h-100">
                        <div class="text-secondary mb-1">Tài xế phụ trách</div>
                        <div class="fw-bold"><?= e($as['TenTX']) ?></div>
                        <div>SĐT: <?= e($as['SdtTX']) ?></div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="p-3 bg-light rounded-3 h-100">
                        <div class="text-secondary mb-1">Ghi chú điều hành</div>
                        <div><?= e($as['GhiChu'] ?: 'Thực hiện theo lịch trình chuẩn') ?></div>
                    </div>
                </div>
            </div>

            <h6 class="fw-bold mb-2">Danh sách khách hàng theo đoàn (<?= count($manifest['guests']) ?> đơn hoạt động)</h6>
            <div class="table-responsive mb-4">
                <table class="table table-sm table-bordered align-middle mb-0">
                    <thead class="table-light small">
                        <tr>
                            <th>Mã đơn</th>
                            <th>Khách đặt</th>
                            <th>Số điện thoại</th>
                            <th class="text-center">Số khách</th>
                            <th>Trạng thái đơn</th>
                            <th>Thanh toán</th>
                        </tr>
                    </thead>
                    <tbody class="small">
                        <?php if (empty($manifest['guests'])): ?>
                            <tr><td colspan="6" class="text-center text-muted py-3">Chưa có khách đặt cho tour này.</td></tr>
                        <?php else: ?>
                            <?php foreach ($manifest['guests'] as $g): ?>
                                <tr>
                                    <td class="fw-semibold"><?= e($g['MaDon']) ?></td>
                                    <td><?= e($g['HoTen']) ?></td>
                                    <td><?= e($g['SoDienThoai']) ?></td>
                                    <td class="text-center fw-bold"><?= (int)$g['SoNguoi'] ?></td>
                                    <td><span class="badge <?= e(badge_status_class($g['TrangThai'])) ?> rounded-pill"><?= e($g['TrangThai']) ?></span></td>
                                    <td><span class="badge <?= e(badge_status_class($g['TrangThaiThanhToan'] ?? 'Chưa thanh toán')) ?> rounded-pill"><?= e($g['TrangThaiThanhToan'] ?? 'Chưa thanh toán') ?></span></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

            <div class="row g-4">
                <div class="col-lg-6">
                    <h6 class="fw-bold mb-2">Lịch trình tham quan</h6>
                    <ul class="list-group list-group-flush small border rounded-3">
                        <?php foreach ($manifest['itinerary'] as $it): ?>
                            <li class="list-group-item">
                                <span class="badge bg-dark me-1">Ngày <?= (int)$it['NgayThu'] ?></span>
                                <strong><?= e($it['TenDiaDiem']) ?></strong> (<?= e($it['TinhThanh']) ?>)
                                <div class="text-muted mt-1"><?= e(format_time_short($it['ThoiGianBatDau'])) ?> - <?= e(format_time_short($it['ThoiGianKetThuc'])) ?> | <?= e($it['GhiChu']) ?></div>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                </div>
                <div class="col-lg-6">
                    <h6 class="fw-bold mb-2">Lưu trú &amp; Ăn uống</h6>
                    <ul class="list-group list-group-flush small border rounded-3 mb-3">
                        <?php foreach ($manifest['stays'] as $st): ?>
                            <li class="list-group-item">
                                <strong><?= e($st['TenKhachSan']) ?></strong> - <?= e($st['TenLoaiPhong']) ?>
                                <div class="text-muted"><?= e(format_date($st['NgayNhanPhong'])) ?> &rarr; <?= e(format_date($st['NgayTraPhong'])) ?></div>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                    <ul class="list-group list-group-flush small border rounded-3">
                        <?php foreach ($manifest['meals'] as $ml): ?>
                            <li class="list-group-item">
                                <span class="badge bg-secondary me-1">Ngày <?= (int)$ml['NgayThu'] ?> - <?= e($ml['BuaAn']) ?></span>
                                <strong><?= e($ml['TenNhaHang']) ?></strong> (<?= e($ml['TenThucDon']) ?>)
                            </li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            </div>
        </div>
    <?php endif; ?>

    <div class="row g-4">
        <div class="col-lg-8">
            <div class="card border-0 shadow-sm rounded-4 p-4 bg-white">
                <h5 class="fw-bold mb-3">
                    <?= $isManager ? 'Lịch phân công toàn hệ thống' : 'Lịch tour được phân công của bạn' ?>
                </h5>
                <?php if (empty($assignedTours)): ?>
                    <p class="text-muted small mb-0">Hiện chưa có tour nào được phân công cho tài khoản này.</p>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="table-light small">
                                <tr>
                                    <th>Tour</th>
                                    <th>Khởi hành</th>
                                    <th>Đội ngũ &amp; Phương tiện</th>
                                    <th class="text-center">Khách</th>
                                    <th></th>
                                </tr>
                            </thead>
                            <tbody class="small">
                                <?php foreach ($assignedTours as $t): ?>
                                    <tr>
                                        <td>
                                            <div class="fw-bold"><?= e($t['TenTour']) ?></div>
                                            <div class="text-muted"><?= e($t['MaTour']) ?> (<?= (int)$t['SoNgay'] ?>N<?= (int)$t['SoDem'] ?>Đ)</div>
                                        </td>
                                        <td>
                                            <div><?= e(format_date($t['NgayKhoiHanh'])) ?></div>
                                            <div class="text-muted">Phân công: <?= e(format_date($t['NgayPhanCong'])) ?></div>
                                        </td>
                                        <td>
                                            <div>HDV: <strong><?= e($t['TenHDV']) ?></strong></div>
                                            <div>Tài xế: <strong><?= e($t['TenTX']) ?></strong></div>
                                            <div class="text-muted"><?= e($t['TenPhuongTien']) ?> (<?= e($t['BienSoXe']) ?>)</div>
                                        </td>
                                        <td class="text-center">
                                            <span class="badge bg-primary-subtle text-primary rounded-pill">
                                                <?= (int)$t['TongKhach'] ?> / <?= (int)$t['SoLuongToiDa'] ?>
                                            </span>
                                        </td>
                                        <td class="text-end">
                                            <a href="<?= e(url('staff/index.php?tour=' . urlencode($t['MaTour']))) ?>" class="btn btn-sm btn-outline-dark rounded-pill px-3">
                                                Chi tiết đoàn
                                            </a>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <div class="col-lg-4">
            <?php if ($staffRecord): ?>
                <div class="card border-0 shadow-sm rounded-4 p-4 bg-white mb-4">
                    <h6 class="fw-bold mb-3">Hồ sơ nhân sự</h6>
                    <form method="post">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="update_profile">
                        <div class="mb-2">
                            <label class="form-label small fw-semibold">Họ và tên</label>
                            <input type="text" class="form-control form-control-sm bg-light" value="<?= e($staffRecord['HoTen']) ?>" readonly>
                        </div>
                        <div class="mb-2">
                            <label class="form-label small fw-semibold">Số điện thoại</label>
                            <input type="text" name="so_dien_thoai" class="form-control form-control-sm" value="<?= e($staffRecord['SoDienThoai']) ?>">
                        </div>
                        <div class="mb-2">
                            <label class="form-label small fw-semibold">Email công tác</label>
                            <input type="email" name="email" class="form-control form-control-sm" value="<?= e($staffRecord['Email']) ?>">
                        </div>
                        <div class="mb-3">
                            <label class="form-label small fw-semibold">Địa chỉ</label>
                            <input type="text" name="dia_chi" class="form-control form-control-sm" value="<?= e($staffRecord['DiaChi']) ?>">
                        </div>
                        <button type="submit" class="btn btn-brand btn-sm rounded-pill w-100">Lưu thông tin</button>
                    </form>
                </div>

                <div class="card border-0 shadow-sm rounded-4 p-4 bg-white">
                    <h6 class="fw-bold mb-3">Đổi mật khẩu nhân viên</h6>
                    <form method="post">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="change_password">
                        <div class="mb-2">
                            <label class="form-label small fw-semibold">Mật khẩu hiện tại</label>
                            <input type="password" name="current_password" class="form-control form-control-sm" required>
                        </div>
                        <div class="mb-2">
                            <label class="form-label small fw-semibold">Mật khẩu mới</label>
                            <input type="password" name="new_password" class="form-control form-control-sm" minlength="6" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label small fw-semibold">Xác nhận mật khẩu</label>
                            <input type="password" name="confirm_password" class="form-control form-control-sm" minlength="6" required>
                        </div>
                        <button type="submit" class="btn btn-outline-dark btn-sm rounded-pill w-100">Cập nhật mật khẩu</button>
                    </form>
                </div>
            <?php else: ?>
                <div class="card border-0 shadow-sm rounded-4 p-4 bg-white">
                    <h6 class="fw-bold mb-2">Tài khoản điều hành</h6>
                    <p class="small text-secondary mb-0">Bạn đang truy cập cổng điều hành dưới quyền quản trị hệ thống.</p>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
