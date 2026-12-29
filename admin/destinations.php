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
        if ($action === 'add_dest') {
            $ma = trim((string)$_POST['ma_dd']) ?: generate_code($pdo, 'DIA_DIEM', 'MaDiaDiem', 'DD');
            $ins = $pdo->prepare('INSERT INTO DIA_DIEM (MaDiaDiem, TenDiaDiem, TinhThanh, MoTa) VALUES (?, ?, ?, ?)');
            $ins->execute([$ma, trim((string)$_POST['ten_dd']), trim((string)$_POST['tinh_thanh']), trim((string)$_POST['mo_ta'])]);
            audit_log('ADMIN_DEST_CREATE', $ma, 'Thêm địa điểm ' . trim((string)$_POST['ten_dd']));
            set_flash('success', "Đã thêm địa điểm {$ma}.");
        } elseif ($action === 'edit_dest') {
            $ma = trim((string)$_POST['ma_dd']);
            $upd = $pdo->prepare('UPDATE DIA_DIEM SET TenDiaDiem = ?, TinhThanh = ?, MoTa = ? WHERE MaDiaDiem = ?');
            $upd->execute([trim((string)$_POST['ten_dd']), trim((string)$_POST['tinh_thanh']), trim((string)$_POST['mo_ta']), $ma]);
            audit_log('ADMIN_DEST_UPDATE', $ma, 'Cập nhật địa điểm ' . trim((string)$_POST['ten_dd']));
            set_flash('success', "Đã cập nhật địa điểm {$ma}.");
        } elseif ($action === 'del_dest') {
            $ma = trim((string)$_POST['ma_dd']);
            $del = $pdo->prepare('DELETE FROM DIA_DIEM WHERE MaDiaDiem = ?');
            $del->execute([$ma]);
            audit_log('ADMIN_DEST_DELETE', $ma, 'Xóa địa điểm');
            set_flash('info', 'Đã xóa địa điểm.');
        } elseif ($action === 'add_day') {
            $ngayThu = max(1, (int)$_POST['ngay_thu']);
            $ins = $pdo->prepare('INSERT INTO NGAY (NgayThu, TieuDe, NoiDung) VALUES (?, ?, ?) ON DUPLICATE KEY UPDATE TieuDe = VALUES(TieuDe), NoiDung = VALUES(NoiDung)');
            $ins->execute([$ngayThu, trim((string)$_POST['tieu_de']), trim((string)$_POST['noi_dung'])]);
            audit_log('ADMIN_DAY_SAVE', 'Ngày ' . $ngayThu, 'Lưu mốc ngày ' . trim((string)$_POST['tieu_de']));
            set_flash('success', "Đã lưu thông tin Ngày {$ngayThu}.");
        } elseif ($action === 'del_day') {
            $ngayThu = (int)$_POST['ngay_thu'];
            $del = $pdo->prepare('DELETE FROM NGAY WHERE NgayThu = ?');
            $del->execute([$ngayThu]);
            audit_log('ADMIN_DAY_DELETE', 'Ngày ' . $ngayThu, 'Xóa mốc ngày');
            set_flash('info', 'Đã xóa mốc ngày.');
        }
    } catch (PDOException $ex) {
        set_flash('danger', friendly_db_error($ex));
    }
    redirect('admin/destinations.php');
}

$destinations = $pdo->query('SELECT * FROM DIA_DIEM ORDER BY MaDiaDiem')->fetchAll();
$days = $pdo->query('SELECT * FROM NGAY ORDER BY NgayThu')->fetchAll();

$editDestId = trim((string)($_GET['edit_dest'] ?? ''));
$editDest = null;
foreach ($destinations as $d) {
    if ($d['MaDiaDiem'] === $editDestId) {
        $editDest = $d;
        break;
    }
}

$editDayNum = (int)($_GET['edit_day'] ?? 0);
$editDay = null;
foreach ($days as $ng) {
    if ((int)$ng['NgayThu'] === $editDayNum) {
        $editDay = $ng;
        break;
    }
}

render_admin_header('Quản lý Địa điểm & Mốc ngày lịch trình', 'destinations');
?>

<div class="row g-4">
    <div class="col-lg-7">
        <div class="card border-0 shadow-sm rounded-4 p-4 bg-white mb-4">
            <h6 class="fw-bold mb-3">Danh sách địa điểm tham quan (<?= count($destinations) ?>)</h6>
            <div class="table-responsive">
                <table class="table table-hover align-middle small mb-3">
                    <thead class="table-light">
                        <tr><th>Mã</th><th>Tên địa điểm</th><th>Tỉnh/Thành</th><th>Mô tả</th><th class="text-end">Thao tác</th></tr>
                    </thead>
                    <tbody>
                        <?php foreach ($destinations as $d): ?>
                            <tr>
                                <td class="fw-bold"><?= e($d['MaDiaDiem']) ?></td>
                                <td class="fw-semibold"><?= e($d['TenDiaDiem']) ?></td>
                                <td><span class="badge text-bg-light border"><?= e($d['TinhThanh']) ?></span></td>
                                <td class="text-muted"><?= e($d['MoTa']) ?></td>
                                <td class="text-end text-nowrap">
                                    <a href="<?= e(url('admin/destinations.php?edit_dest=' . urlencode($d['MaDiaDiem']))) ?>" class="btn btn-sm btn-outline-primary me-1" title="Sửa">
                                        <i class="bi bi-pencil"></i>
                                    </a>
                                    <form method="post" class="d-inline" onsubmit="return confirm('Xóa địa điểm này?');">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="action" value="del_dest">
                                        <input type="hidden" name="ma_dd" value="<?= e($d['MaDiaDiem']) ?>">
                                        <button class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <form method="post" class="row g-2 border-top pt-3">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="<?= $editDest ? 'edit_dest' : 'add_dest' ?>">
                <div class="col-12 d-flex justify-content-between align-items-center">
                    <span class="small fw-bold text-<?= $editDest ? 'primary' : 'dark' ?>">
                        <?= $editDest ? 'Chỉnh sửa địa điểm: ' . e($editDest['MaDiaDiem']) : 'Thêm địa điểm mới' ?>
                    </span>
                    <?php if ($editDest): ?>
                        <a href="<?= e(url('admin/destinations.php')) ?>" class="small text-decoration-none">Hủy sửa</a>
                    <?php endif; ?>
                </div>
                <div class="col-3">
                    <input type="text" name="ma_dd" value="<?= e($editDest ? $editDest['MaDiaDiem'] : generate_code($pdo, 'DIA_DIEM', 'MaDiaDiem', 'DD')) ?>" class="form-control form-control-sm <?= $editDest ? 'bg-light' : '' ?>" <?= $editDest ? 'readonly' : 'required' ?>>
                </div>
                <div class="col-5">
                    <input type="text" name="ten_dd" value="<?= e($editDest['TenDiaDiem'] ?? '') ?>" placeholder="Tên địa điểm" class="form-control form-control-sm" required>
                </div>
                <div class="col-4">
                    <input type="text" name="tinh_thanh" value="<?= e($editDest['TinhThanh'] ?? '') ?>" placeholder="Tỉnh/Thành phố" class="form-control form-control-sm" required>
                </div>
                <div class="col-9">
                    <input type="text" name="mo_ta" value="<?= e($editDest['MoTa'] ?? '') ?>" placeholder="Mô tả cảnh điểm" class="form-control form-control-sm">
                </div>
                <div class="col-3 d-grid">
                    <button class="btn btn-<?= $editDest ? 'success' : 'primary' ?> btn-sm"><?= $editDest ? 'Cập nhật' : 'Thêm điểm' ?></button>
                </div>
            </form>
        </div>
    </div>

    <div class="col-lg-5">
        <div class="card border-0 shadow-sm rounded-4 p-4 bg-white">
            <h6 class="fw-bold mb-3">Mốc ngày trong lịch trình (<?= count($days) ?>)</h6>
            <table class="table table-hover align-middle small mb-3">
                <thead class="table-light">
                    <tr><th>Ngày thứ</th><th>Tiêu đề &amp; Nội dung</th><th class="text-end">Thao tác</th></tr>
                </thead>
                <tbody>
                    <?php foreach ($days as $ng): ?>
                        <tr>
                            <td class="fw-bold">Ngày <?= (int)$ng['NgayThu'] ?></td>
                            <td>
                                <div class="fw-semibold"><?= e($ng['TieuDe']) ?></div>
                                <div class="text-muted"><?= e($ng['NoiDung']) ?></div>
                            </td>
                            <td class="text-end text-nowrap">
                                <a href="<?= e(url('admin/destinations.php?edit_day=' . (int)$ng['NgayThu'])) ?>" class="btn btn-sm btn-outline-primary me-1"><i class="bi bi-pencil"></i></a>
                                <form method="post" class="d-inline" onsubmit="return confirm('Xóa ngày này?');">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="action" value="del_day">
                                    <input type="hidden" name="ngay_thu" value="<?= (int)$ng['NgayThu'] ?>">
                                    <button class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
            <form method="post" class="row g-2 border-top pt-3">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="add_day">
                <div class="col-12 d-flex justify-content-between align-items-center">
                    <span class="small fw-bold"><?= $editDay ? 'Cập nhật Ngày ' . (int)$editDay['NgayThu'] : 'Thêm / Cập nhật mốc ngày' ?></span>
                    <?php if ($editDay): ?>
                        <a href="<?= e(url('admin/destinations.php')) ?>" class="small text-decoration-none">Hủy sửa</a>
                    <?php endif; ?>
                </div>
                <div class="col-4"><input type="number" name="ngay_thu" value="<?= $editDay ? (int)$editDay['NgayThu'] : (count($days) + 1) ?>" min="1" class="form-control form-control-sm <?= $editDay ? 'bg-light' : '' ?>" <?= $editDay ? 'readonly' : 'required' ?>></div>
                <div class="col-8"><input type="text" name="tieu_de" value="<?= e($editDay['TieuDe'] ?? '') ?>" placeholder="Tiêu đề ngày" class="form-control form-control-sm" required></div>
                <div class="col-12"><textarea name="noi_dung" rows="2" placeholder="Mô tả chung lịch trình ngày" class="form-control form-control-sm"><?= e($editDay['NoiDung'] ?? '') ?></textarea></div>
                <div class="col-12 d-grid"><button class="btn btn-outline-primary btn-sm">Lưu mốc ngày</button></div>
            </form>
        </div>
    </div>
</div>

<?php render_admin_footer(); ?>
