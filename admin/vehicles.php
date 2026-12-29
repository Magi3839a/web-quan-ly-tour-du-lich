<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/admin_layout.php';

require_admin();
$pdo = get_db();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = $_POST['action'] ?? '';
    try {
        if ($action === 'create') {
            $ma = trim((string)$_POST['ma_pt']) ?: generate_code($pdo, 'PHUONG_TIEN', 'MaPhuongTien', 'PT');
            $ins = $pdo->prepare('INSERT INTO PHUONG_TIEN (MaPhuongTien, TenPhuongTien, TrangThai, BienSoXe, LoaiPhuongTien) VALUES (?, ?, ?, ?, ?)');
            $ins->execute([
                $ma,
                trim((string)$_POST['ten_pt']),
                trim((string)$_POST['trang_thai']),
                trim((string)$_POST['bien_so']),
                trim((string)$_POST['loai_pt']),
            ]);
            audit_log('ADMIN_VEHICLE_CREATE', $ma, 'Thêm phương tiện ' . trim((string)$_POST['ten_pt']));
            set_flash('success', "Đã thêm phương tiện {$ma}.");
        } elseif ($action === 'update') {
            $ma = trim((string)$_POST['ma_pt']);
            $upd = $pdo->prepare('UPDATE PHUONG_TIEN SET TenPhuongTien = ?, TrangThai = ?, BienSoXe = ?, LoaiPhuongTien = ? WHERE MaPhuongTien = ?');
            $upd->execute([
                trim((string)$_POST['ten_pt']),
                trim((string)$_POST['trang_thai']),
                trim((string)$_POST['bien_so']),
                trim((string)$_POST['loai_pt']),
                $ma,
            ]);
            audit_log('ADMIN_VEHICLE_UPDATE', $ma, 'Cập nhật phương tiện ' . trim((string)$_POST['ten_pt']));
            set_flash('success', "Đã cập nhật phương tiện {$ma}.");
        } elseif ($action === 'delete') {
            $ma = trim((string)$_POST['ma_pt']);
            $del = $pdo->prepare('DELETE FROM PHUONG_TIEN WHERE MaPhuongTien = ?');
            $del->execute([$ma]);
            audit_log('ADMIN_VEHICLE_DELETE', $ma, 'Xóa phương tiện');
            set_flash('info', 'Đã xóa phương tiện.');
        }
    } catch (PDOException $ex) {
        set_flash('danger', friendly_db_error($ex));
    }
    redirect('admin/vehicles.php');
}

$vehicles = $pdo->query('SELECT * FROM PHUONG_TIEN ORDER BY MaPhuongTien ASC')->fetchAll();
$editId = trim((string)($_GET['edit'] ?? ''));
$editVehicle = null;
foreach ($vehicles as $v) {
    if ($v['MaPhuongTien'] === $editId) {
        $editVehicle = $v;
        break;
    }
}

render_admin_header('Quản lý Phương tiện di chuyển', 'vehicles');
?>

<div class="row g-4">
    <div class="col-lg-8">
        <div class="card border-0 shadow-sm rounded-4 overflow-hidden bg-white">
            <div class="card-header bg-white py-3 fw-bold">Danh sách phương tiện (<?= count($vehicles) ?>)</div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0 small">
                    <thead class="table-light">
                        <tr>
                            <th class="ps-3">Mã PT</th>
                            <th>Tên phương tiện</th>
                            <th>Biển số</th>
                            <th>Loại phương tiện</th>
                            <th>Trạng thái</th>
                            <th class="pe-3 text-end">Thao tác</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($vehicles as $v): ?>
                            <tr>
                                <td class="ps-3 fw-bold"><?= e($v['MaPhuongTien']) ?></td>
                                <td class="fw-semibold"><?= e($v['TenPhuongTien']) ?></td>
                                <td><span class="badge text-bg-dark"><?= e($v['BienSoXe']) ?></span></td>
                                <td><?= e($v['LoaiPhuongTien']) ?></td>
                                <td><span class="badge <?= e(badge_status_class($v['TrangThai'])) ?>"><?= e($v['TrangThai']) ?></span></td>
                                <td class="pe-3 text-end text-nowrap">
                                    <a href="<?= e(url('admin/vehicles.php?edit=' . urlencode($v['MaPhuongTien']))) ?>" class="btn btn-sm btn-outline-primary me-1" title="Sửa">
                                        <i class="bi bi-pencil"></i>
                                    </a>
                                    <form method="post" onsubmit="return confirm('Xóa phương tiện này?');" class="d-inline">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="action" value="delete">
                                        <input type="hidden" name="ma_pt" value="<?= e($v['MaPhuongTien']) ?>">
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
                <h6 class="fw-bold mb-0 <?= $editVehicle ? 'text-primary' : '' ?>">
                    <?= $editVehicle ? 'Cập nhật phương tiện ' . e($editVehicle['MaPhuongTien']) : 'Thêm phương tiện mới' ?>
                </h6>
                <?php if ($editVehicle): ?>
                    <a href="<?= e(url('admin/vehicles.php')) ?>" class="small text-decoration-none">Hủy sửa</a>
                <?php endif; ?>
            </div>
            <form method="post">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="<?= $editVehicle ? 'update' : 'create' ?>">
                <div class="mb-2">
                    <label class="form-label small fw-semibold">Mã phương tiện</label>
                    <input type="text" name="ma_pt" value="<?= e($editVehicle ? $editVehicle['MaPhuongTien'] : generate_code($pdo, 'PHUONG_TIEN', 'MaPhuongTien', 'PT')) ?>" class="form-control form-control-sm <?= $editVehicle ? 'bg-light' : '' ?>" <?= $editVehicle ? 'readonly' : 'required' ?>>
                </div>
                <div class="mb-2">
                    <label class="form-label small fw-semibold">Tên phương tiện</label>
                    <input type="text" name="ten_pt" value="<?= e($editVehicle['TenPhuongTien'] ?? '') ?>" class="form-control form-control-sm" required>
                </div>
                <div class="mb-2">
                    <label class="form-label small fw-semibold">Biển số xe / số hiệu</label>
                    <input type="text" name="bien_so" value="<?= e($editVehicle['BienSoXe'] ?? '') ?>" class="form-control form-control-sm" placeholder="65B-..." required>
                </div>
                <div class="mb-2">
                    <label class="form-label small fw-semibold">Loại phương tiện</label>
                    <input type="text" name="loai_pt" value="<?= e($editVehicle['LoaiPhuongTien'] ?? '') ?>" class="form-control form-control-sm" placeholder="Xe khách 29 chỗ, Tàu cao tốc...">
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Trạng thái</label>
                    <select name="trang_thai" class="form-select form-select-sm">
                        <?php foreach (['Sẵn sàng', 'Đang chạy', 'Bảo trì'] as $st): ?>
                            <option value="<?= e($st) ?>" <?= ($editVehicle['TrangThai'] ?? 'Sẵn sàng') === $st ? 'selected' : '' ?>><?= e($st) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <button class="btn btn-<?= $editVehicle ? 'success' : 'primary' ?> rounded-pill w-100">
                    <?= $editVehicle ? 'Lưu cập nhật' : 'Thêm phương tiện' ?>
                </button>
            </form>
        </div>
    </div>
</div>

<?php render_admin_footer(); ?>
