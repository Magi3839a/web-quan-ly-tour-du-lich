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
            $ins = $pdo->prepare("
                INSERT INTO PHAN_CONG (MaTour, MaNhanVien_HDV, MaNhanVien_TX, MaPhuongTien, NgayPhanCong, GhiChu)
                VALUES (?, ?, ?, ?, ?, ?)
            ");
            $ins->execute([
                $_POST['ma_tour'],
                $_POST['ma_hdv'],
                $_POST['ma_tx'],
                $_POST['ma_pt'],
                $_POST['ngay_phan_cong'] ?: date('Y-m-d'),
                trim((string)$_POST['ghi_chu']),
            ]);
            audit_log('ADMIN_ASSIGN_CREATE', (string)$_POST['ma_tour'], "Phân công HDV {$_POST['ma_hdv']}, TX {$_POST['ma_tx']}, PT {$_POST['ma_pt']}");
            set_flash('success', 'Đã lưu phân công điều hành tour.');
        } elseif ($action === 'delete') {
            $del = $pdo->prepare("DELETE FROM PHAN_CONG WHERE MaTour = ? AND MaNhanVien_HDV = ? AND MaNhanVien_TX = ? AND MaPhuongTien = ?");
            $del->execute([$_POST['ma_tour'], $_POST['ma_hdv'], $_POST['ma_tx'], $_POST['ma_pt']]);
            audit_log('ADMIN_ASSIGN_DELETE', (string)$_POST['ma_tour'], 'Xóa phân công điều hành');
            set_flash('info', 'Đã xóa phân công.');
        }
    } catch (PDOException $ex) {
        set_flash('danger', friendly_db_error($ex));
    }
    redirect('admin/assignments.php');
}

$assignments = $pdo->query("
    SELECT pc.*, t.TenTour, t.NgayKhoiHanh, t.NgayKetThuc,
           nv1.HoTen AS TenHDV, hdv.BangCap,
           nv2.HoTen AS TenTX, tx.SoHieuBangLai, tx.ThoiHan,
           pt.TenPhuongTien, pt.BienSoXe
    FROM PHAN_CONG pc
    JOIN TOUR t ON pc.MaTour = t.MaTour
    JOIN HUONG_DAN_VIEN hdv ON pc.MaNhanVien_HDV = hdv.MaNhanVien
    JOIN NHAN_VIEN nv1 ON hdv.MaNhanVien = nv1.MaNhanVien
    JOIN TAI_XE tx ON pc.MaNhanVien_TX = tx.MaNhanVien
    JOIN NHAN_VIEN nv2 ON tx.MaNhanVien = nv2.MaNhanVien
    JOIN PHUONG_TIEN pt ON pc.MaPhuongTien = pt.MaPhuongTien
    ORDER BY pc.NgayPhanCong DESC
")->fetchAll();

$tours = $pdo->query("SELECT MaTour, TenTour, NgayKhoiHanh, NgayKetThuc FROM TOUR ORDER BY MaTour")->fetchAll();
$guides = $pdo->query("SELECT h.MaNhanVien, nv.HoTen, h.BangCap FROM HUONG_DAN_VIEN h JOIN NHAN_VIEN nv ON h.MaNhanVien = nv.MaNhanVien ORDER BY nv.HoTen")->fetchAll();
$drivers = $pdo->query("SELECT t.MaNhanVien, nv.HoTen, t.SoHieuBangLai, t.ThoiHan FROM TAI_XE t JOIN NHAN_VIEN nv ON t.MaNhanVien = nv.MaNhanVien ORDER BY nv.HoTen")->fetchAll();
$vehicles = $pdo->query("SELECT * FROM PHUONG_TIEN ORDER BY TenPhuongTien")->fetchAll();

render_admin_header('Phân công điều hành tour', 'assignments');
?>

<div class="row g-4">
    <div class="col-lg-8">
        <div class="card border-0 shadow-sm rounded-4 overflow-hidden bg-white">
            <div class="card-header bg-white py-3 fw-bold">Danh sách phân công hiện hành</div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0 small">
                    <thead class="table-light">
                        <tr>
                            <th class="ps-3">Tour</th>
                            <th>Hướng dẫn viên</th>
                            <th>Tài xế</th>
                            <th>Phương tiện</th>
                            <th>Ngày PC</th>
                            <th class="pe-3 text-end">Xóa</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($assignments as $pc): ?>
                            <tr>
                                <td class="ps-3">
                                    <div class="fw-bold"><?= e($pc['MaTour']) ?></div>
                                    <div class="text-muted text-truncate" style="max-width: 190px;"><?= e($pc['TenTour']) ?></div>
                                    <div class="text-muted"><?= e(format_date($pc['NgayKhoiHanh'])) ?> - <?= e(format_date($pc['NgayKetThuc'])) ?></div>
                                </td>
                                <td>
                                    <div class="fw-semibold"><?= e($pc['TenHDV']) ?></div>
                                    <div class="text-muted"><?= e($pc['BangCap']) ?></div>
                                </td>
                                <td>
                                    <div class="fw-semibold"><?= e($pc['TenTX']) ?></div>
                                    <div class="text-muted">GPLX: <?= e($pc['SoHieuBangLai']) ?> (HSD: <?= e(format_date($pc['ThoiHan'])) ?>)</div>
                                </td>
                                <td>
                                    <div><?= e($pc['TenPhuongTien']) ?></div>
                                    <span class="badge text-bg-light border"><?= e($pc['BienSoXe']) ?></span>
                                </td>
                                <td>
                                    <div><?= e(format_date($pc['NgayPhanCong'])) ?></div>
                                    <div class="text-muted"><?= e($pc['GhiChu']) ?></div>
                                </td>
                                <td class="pe-3 text-end">
                                    <form method="post" onsubmit="return confirm('Xóa phân công này?');" class="d-inline">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="action" value="delete">
                                        <input type="hidden" name="ma_tour" value="<?= e($pc['MaTour']) ?>">
                                        <input type="hidden" name="ma_hdv" value="<?= e($pc['MaNhanVien_HDV']) ?>">
                                        <input type="hidden" name="ma_tx" value="<?= e($pc['MaNhanVien_TX']) ?>">
                                        <input type="hidden" name="ma_pt" value="<?= e($pc['MaPhuongTien']) ?>">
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
            <h6 class="fw-bold mb-3">Tạo phân công mới</h6>
            <form method="post">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="create">
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Chương trình tour</label>
                    <select name="ma_tour" class="form-select form-select-sm" required>
                        <?php foreach ($tours as $t): ?>
                            <option value="<?= e($t['MaTour']) ?>">[<?= e($t['MaTour']) ?>] <?= e($t['TenTour']) ?> (<?= e(format_date($t['NgayKhoiHanh'])) ?> - <?= e(format_date($t['NgayKetThuc'])) ?>)</option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Hướng dẫn viên</label>
                    <select name="ma_hdv" class="form-select form-select-sm" required>
                        <?php foreach ($guides as $g): ?>
                            <option value="<?= e($g['MaNhanVien']) ?>"><?= e($g['HoTen']) ?> (<?= e($g['BangCap']) ?>)</option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Tài xế</label>
                    <select name="ma_tx" class="form-select form-select-sm" required>
                        <?php foreach ($drivers as $d): ?>
                            <option value="<?= e($d['MaNhanVien']) ?>"><?= e($d['HoTen']) ?> - HSD <?= e(format_date($d['ThoiHan'])) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Phương tiện</label>
                    <select name="ma_pt" class="form-select form-select-sm" required>
                        <?php foreach ($vehicles as $v): ?>
                            <option value="<?= e($v['MaPhuongTien']) ?>"><?= e($v['TenPhuongTien']) ?> (<?= e($v['BienSoXe']) ?>)</option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Ngày phân công</label>
                    <input type="date" name="ngay_phan_cong" value="<?= date('Y-m-d') ?>" class="form-control form-control-sm">
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Ghi chú nhiệm vụ</label>
                    <input type="text" name="ghi_chu" class="form-control form-control-sm" placeholder="Đón đoàn tại điểm hẹn...">
                </div>
                <button class="btn btn-primary rounded-pill w-100">Lưu phân công</button>
            </form>
        </div>
    </div>
</div>

<?php render_admin_footer(); ?>
