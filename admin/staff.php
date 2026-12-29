<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/admin_layout.php';

use App\Repositories\StaffRepository;

require_admin();
$pdo = get_db();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = $_POST['action'] ?? '';

    try {
        if ($action === 'create') {
            $loaiCode = $_POST['loai_nv'] ?? 'VP';
            $loai = match ($loaiCode) {
                'HDV' => 'hdv',
                'TX' => 'taixe',
                default => 'vp',
            };
            $maNV = StaffRepository::createStaff($pdo, [
                'LoaiNV' => $loai,
                'HoTen' => trim((string)$_POST['ho_ten']),
                'NgaySinh' => $_POST['ngay_sinh'] ?: null,
                'GioiTinh' => $_POST['gioi_tinh'] ?: null,
                'SoDienThoai' => trim((string)$_POST['so_dien_thoai']),
                'Email' => trim((string)$_POST['email']),
                'DiaChi' => trim((string)$_POST['dia_chi']),
                'SoCCCD' => trim((string)$_POST['so_cccd']),
                'TenDangNhap' => trim((string)($_POST['ten_dang_nhap'] ?? '')),
                'MatKhau' => (string)($_POST['mat_khau'] ?? ''),
                'VaiTro' => trim((string)($_POST['vai_tro'] ?? 'Điều hành')),
                'BangCap' => trim((string)($_POST['bang_cap'] ?? '')),
                'KinhNghiem' => (int)($_POST['kinh_nghiem'] ?? 0),
                'SoHieuBangLai' => trim((string)($_POST['so_hieu_bang_lai'] ?? '')),
                'ThoiHan' => $_POST['thoi_han'] ?? null,
            ]);
            set_flash('success', "Đã thêm nhân sự {$maNV} cùng tài khoản đăng nhập.");
        } elseif ($action === 'update') {
            $maNV = trim((string)$_POST['ma_nhan_vien']);
            $loaiCode = $_POST['loai_nv'] ?? 'VP';
            $loai = match ($loaiCode) {
                'HDV' => 'hdv',
                'TX' => 'taixe',
                default => 'vp',
            };
            StaffRepository::updateStaff($pdo, $maNV, [
                'LoaiNV' => $loai,
                'HoTen' => trim((string)$_POST['ho_ten']),
                'NgaySinh' => $_POST['ngay_sinh'] ?: null,
                'GioiTinh' => $_POST['gioi_tinh'] ?: null,
                'SoDienThoai' => trim((string)$_POST['so_dien_thoai']),
                'Email' => trim((string)$_POST['email']),
                'DiaChi' => trim((string)$_POST['dia_chi']),
                'SoCCCD' => trim((string)$_POST['so_cccd']),
                'TenDangNhap' => trim((string)($_POST['ten_dang_nhap'] ?? '')),
                'MatKhau' => (string)($_POST['mat_khau'] ?? ''),
                'VaiTro' => trim((string)($_POST['vai_tro'] ?? 'Điều hành')),
                'BangCap' => trim((string)($_POST['bang_cap'] ?? '')),
                'KinhNghiem' => (int)($_POST['kinh_nghiem'] ?? 0),
                'SoHieuBangLai' => trim((string)($_POST['so_hieu_bang_lai'] ?? '')),
                'ThoiHan' => $_POST['thoi_han'] ?? null,
            ]);
            set_flash('success', "Đã cập nhật hồ sơ & tài khoản nhân sự {$maNV}.");
        } elseif ($action === 'toggle_status') {
            $maNV = trim((string)$_POST['ma_nhan_vien']);
            $newStatus = trim((string)($_POST['trang_thai'] ?? 'Đang làm việc'));
            StaffRepository::setStaffStatus($pdo, $maNV, $newStatus);
            set_flash('success', "Đã cập nhật trạng thái nhân sự {$maNV}.");
        } elseif ($action === 'delete') {
            $maNV = trim((string)$_POST['ma_nhan_vien']);
            $del = $pdo->prepare('DELETE FROM NHAN_VIEN WHERE MaNhanVien = ?');
            $del->execute([$maNV]);
            audit_log('STAFF_DELETE', $maNV, 'Xóa hồ sơ nhân viên');
            set_flash('info', 'Đã xóa nhân sự.');
        }
    } catch (\RuntimeException $ex) {
        set_flash('danger', $ex->getMessage());
    } catch (PDOException $ex) {
        set_flash('danger', friendly_db_error($ex));
    }
    redirect('admin/staff.php');
}

$employees = StaffRepository::listStaff($pdo);
$editId = trim((string)($_GET['edit'] ?? ''));
$editEmp = null;
$editLoai = 'HDV';
foreach ($employees as $nv) {
    if ($nv['MaNhanVien'] === $editId) {
        $editEmp = $nv;
        $editLoai = !empty($nv['BangCap']) || $nv['KinhNghiem'] !== null
            ? 'HDV'
            : (!empty($nv['SoHieuBangLai']) ? 'TX' : 'VP');
        break;
    }
}

render_admin_header('Quản lý Nhân sự & Tài khoản nội bộ', 'staff');
?>

<div class="row g-4">
    <div class="col-lg-8">
        <div class="card border-0 shadow-sm rounded-4 overflow-hidden bg-white">
            <div class="card-header bg-white py-3 fw-bold">Danh sách nhân viên (<?= count($employees) ?>)</div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0 small">
                    <thead class="table-light">
                        <tr>
                            <th class="ps-3">Mã NV</th>
                            <th>Họ tên &amp; Tài khoản</th>
                            <th>Vai trò</th>
                            <th>Thông tin nghiệp vụ</th>
                            <th>Liên hệ</th>
                            <th>Trạng thái</th>
                            <th class="pe-3 text-end">Thao tác</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($employees as $nv): ?>
                            <?php
                            $isHDV = $nv['KinhNghiem'] !== null || !empty($nv['BangCap']);
                            $isTX = !empty($nv['SoHieuBangLai']);
                            ?>
                            <tr>
                                <td class="ps-3 fw-bold"><?= e($nv['MaNhanVien']) ?></td>
                                <td>
                                    <div class="fw-semibold"><?= e($nv['HoTen']) ?></div>
                                    <div class="text-muted">
                                        User: <code><?= e($nv['TenDangNhap'] ?: 'Chưa cấp') ?></code>
                                    </div>
                                </td>
                                <td>
                                    <span class="badge <?= $isHDV ? 'text-bg-success' : ($isTX ? 'text-bg-warning' : 'text-bg-primary') ?>">
                                        <?= e($nv['VaiTro'] ?: 'Nhân viên') ?>
                                    </span>
                                </td>
                                <td>
                                    <?php if ($isHDV): ?>
                                        <div><?= e($nv['BangCap']) ?></div>
                                        <div class="text-muted"><?= (int)$nv['KinhNghiem'] ?> năm kinh nghiệm</div>
                                    <?php elseif ($isTX): ?>
                                        <div>GPLX: <?= e($nv['SoHieuBangLai']) ?></div>
                                        <div class="text-muted">HSD: <?= e(format_date($nv['ThoiHan'])) ?></div>
                                    <?php else: ?>
                                        <span class="text-muted">Điều hành tour</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <div><?= e($nv['SoDienThoai']) ?></div>
                                    <div class="text-muted"><?= e($nv['Email']) ?></div>
                                </td>
                                <td>
                                    <form method="post" class="d-inline">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="action" value="toggle_status">
                                        <input type="hidden" name="ma_nhan_vien" value="<?= e($nv['MaNhanVien']) ?>">
                                        <select name="trang_thai" onchange="this.form.submit()" class="form-select form-select-sm">
                                            <option value="Đang làm việc" <?= $nv['TrangThai'] === 'Đang làm việc' ? 'selected' : '' ?>>Đang làm việc</option>
                                            <option value="Tạm khóa" <?= $nv['TrangThai'] === 'Tạm khóa' ? 'selected' : '' ?>>Tạm khóa</option>
                                            <option value="Nghỉ việc" <?= $nv['TrangThai'] === 'Nghỉ việc' ? 'selected' : '' ?>>Nghỉ việc</option>
                                        </select>
                                    </form>
                                </td>
                                <td class="pe-3 text-end text-nowrap">
                                    <a href="<?= e(url('admin/staff.php?edit=' . urlencode($nv['MaNhanVien']))) ?>" class="btn btn-sm btn-outline-primary me-1" title="Sửa & cấp lại mật khẩu">
                                        <i class="bi bi-pencil"></i>
                                    </a>
                                    <form method="post" onsubmit="return confirm('Xóa nhân viên này?');" class="d-inline">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="action" value="delete">
                                        <input type="hidden" name="ma_nhan_vien" value="<?= e($nv['MaNhanVien']) ?>">
                                        <button class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="col-lg-4">
        <div class="card border-0 shadow-sm rounded-4 p-4 bg-white">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h6 class="fw-bold mb-0 <?= $editEmp ? 'text-primary' : '' ?>">
                    <?= $editEmp ? 'Cập nhật nhân sự ' . e($editEmp['MaNhanVien']) : 'Thêm nhân sự mới' ?>
                </h6>
                <?php if ($editEmp): ?>
                    <a href="<?= e(url('admin/staff.php')) ?>" class="small text-decoration-none">Hủy sửa</a>
                <?php endif; ?>
            </div>
            <form method="post">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="<?= $editEmp ? 'update' : 'create' ?>">
                <?php if ($editEmp): ?>
                    <input type="hidden" name="ma_nhan_vien" value="<?= e($editEmp['MaNhanVien']) ?>">
                <?php endif; ?>
                <div class="row g-2 mb-2">
                    <div class="col-5">
                        <label class="form-label small fw-semibold">Mã NV</label>
                        <input type="text" class="form-control form-control-sm bg-light" value="<?= e($editEmp ? $editEmp['MaNhanVien'] : generate_code($pdo, 'NHAN_VIEN', 'MaNhanVien', 'NV')) ?>" readonly>
                    </div>
                    <div class="col-7">
                        <label class="form-label small fw-semibold">Phân loại chuyên môn</label>
                        <select name="loai_nv" id="staffTypeSelect" class="form-select form-select-sm">
                            <option value="HDV" <?= $editLoai === 'HDV' ? 'selected' : '' ?>>Hướng dẫn viên</option>
                            <option value="TX" <?= $editLoai === 'TX' ? 'selected' : '' ?>>Tài xế</option>
                            <option value="VP" <?= $editLoai === 'VP' ? 'selected' : '' ?>>Điều hành / Quản trị</option>
                        </select>
                    </div>
                </div>
                <div class="mb-2">
                    <label class="form-label small fw-semibold">Họ và tên</label>
                    <input type="text" name="ho_ten" value="<?= e($editEmp['HoTen'] ?? '') ?>" class="form-control form-control-sm" required>
                </div>
                <div class="row g-2 mb-2">
                    <div class="col-6">
                        <label class="form-label small fw-semibold">Ngày sinh</label>
                        <input type="date" name="ngay_sinh" value="<?= e($editEmp['NgaySinh'] ?? '') ?>" class="form-control form-control-sm">
                    </div>
                    <div class="col-6">
                        <label class="form-label small fw-semibold">Giới tính</label>
                        <select name="gioi_tinh" class="form-select form-select-sm">
                            <option value="Nam" <?= ($editEmp['GioiTinh'] ?? 'Nam') === 'Nam' ? 'selected' : '' ?>>Nam</option>
                            <option value="Nữ" <?= ($editEmp['GioiTinh'] ?? '') === 'Nữ' ? 'selected' : '' ?>>Nữ</option>
                        </select>
                    </div>
                </div>
                <div class="row g-2 mb-2">
                    <div class="col-6">
                        <label class="form-label small fw-semibold">Số điện thoại</label>
                        <input type="text" name="so_dien_thoai" value="<?= e($editEmp['SoDienThoai'] ?? '') ?>" class="form-control form-control-sm">
                    </div>
                    <div class="col-6">
                        <label class="form-label small fw-semibold">Số CCCD</label>
                        <input type="text" name="so_cccd" value="<?= e($editEmp['SoCCCD'] ?? '') ?>" class="form-control form-control-sm">
                    </div>
                </div>
                <div class="mb-2">
                    <label class="form-label small fw-semibold">Email</label>
                    <input type="email" name="email" value="<?= e($editEmp['Email'] ?? '') ?>" class="form-control form-control-sm">
                </div>
                <div class="mb-2">
                    <label class="form-label small fw-semibold">Địa chỉ</label>
                    <input type="text" name="dia_chi" value="<?= e($editEmp['DiaChi'] ?? '') ?>" class="form-control form-control-sm">
                </div>

                <div class="p-2 bg-light rounded-3 mb-2">
                    <div class="small fw-bold mb-1">Tài khoản đăng nhập nội bộ</div>
                    <div class="row g-2">
                        <div class="col-6">
                            <label class="form-label small">Tên đăng nhập</label>
                            <input type="text" name="ten_dang_nhap" value="<?= e($editEmp['TenDangNhap'] ?? '') ?>" class="form-control form-control-sm" placeholder="hdv_...">
                        </div>
                        <div class="col-6">
                            <label class="form-label small">Quyền VP</label>
                            <select name="vai_tro" class="form-select form-select-sm">
                                <option value="Điều hành" <?= ($editEmp['VaiTro'] ?? '') === 'Điều hành' ? 'selected' : '' ?>>Điều hành</option>
                                <option value="Quản trị" <?= ($editEmp['VaiTro'] ?? '') === 'Quản trị' ? 'selected' : '' ?>>Quản trị</option>
                            </select>
                        </div>
                        <div class="col-12">
                            <label class="form-label small"><?= $editEmp ? 'Mật khẩu mới (để trống nếu giữ nguyên)' : 'Mật khẩu (mặc định 123456 nếu để trống)' ?></label>
                            <input type="password" name="mat_khau" class="form-control form-control-sm" minlength="6">
                        </div>
                    </div>
                </div>

                <div id="hdvSection" class="p-3 bg-light rounded-3 mb-3 <?= $editLoai !== 'HDV' ? 'd-none' : '' ?>">
                    <div class="small fw-bold mb-2">Thông tin Hướng dẫn viên</div>
                    <div class="mb-2">
                        <label class="form-label small">Bằng cấp / Thẻ HDV</label>
                        <input type="text" name="bang_cap" value="<?= e($editEmp['BangCap'] ?? '') ?>" class="form-control form-control-sm">
                    </div>
                    <div>
                        <label class="form-label small">Kinh nghiệm (năm)</label>
                        <input type="number" name="kinh_nghiem" value="<?= (int)($editEmp['KinhNghiem'] ?? 2) ?>" min="0" class="form-control form-control-sm">
                    </div>
                </div>

                <div id="txSection" class="p-3 bg-light rounded-3 mb-3 <?= $editLoai !== 'TX' ? 'd-none' : '' ?>">
                    <div class="small fw-bold mb-2">Thông tin Tài xế</div>
                    <div class="mb-2">
                        <label class="form-label small">Số hiệu bằng lái</label>
                        <input type="text" name="so_hieu_bang_lai" id="inputBangLai" value="<?= e($editEmp['SoHieuBangLai'] ?? '') ?>" class="form-control form-control-sm">
                    </div>
                    <div>
                        <label class="form-label small">Thời hạn bằng lái</label>
                        <input type="date" name="thoi_han" id="inputThoiHan" value="<?= e($editEmp['ThoiHan'] ?? '') ?>" class="form-control form-control-sm">
                    </div>
                </div>

                <button class="btn btn-<?= $editEmp ? 'success' : 'primary' ?> rounded-pill w-100">
                    <?= $editEmp ? 'Lưu cập nhật nhân sự' : 'Lưu nhân sự mới' ?>
                </button>
            </form>
        </div>
    </div>
</div>

<script>
(function () {
    const sel = document.getElementById('staffTypeSelect');
    const syncSections = () => {
        const hdv = document.getElementById('hdvSection');
        const tx = document.getElementById('txSection');
        const bl = document.getElementById('inputBangLai');
        const th = document.getElementById('inputThoiHan');
        if (sel.value === 'HDV') {
            hdv.classList.remove('d-none');
            tx.classList.add('d-none');
            bl.required = false;
            th.required = false;
        } else if (sel.value === 'TX') {
            hdv.classList.add('d-none');
            tx.classList.remove('d-none');
            bl.required = true;
            th.required = true;
        } else {
            hdv.classList.add('d-none');
            tx.classList.add('d-none');
            bl.required = false;
            th.required = false;
        }
    };
    sel.addEventListener('change', syncSections);
    syncSections();
})();
</script>

<?php render_admin_footer(); ?>
