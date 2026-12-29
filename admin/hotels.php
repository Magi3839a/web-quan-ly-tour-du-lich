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
        if ($action === 'add_hotel_type') {
            $ma = trim((string)$_POST['ma_loai_ks']) ?: generate_code($pdo, 'LOAI_KHACH_SAN', 'MaLoaiKS', 'LKS');
            $pdo->prepare('INSERT INTO LOAI_KHACH_SAN (MaLoaiKS, TenLoaiKS, MoTa) VALUES (?, ?, ?)')
                ->execute([$ma, trim((string)$_POST['ten_loai_ks']), trim((string)$_POST['mo_ta'])]);
            audit_log('ADMIN_HOTEL_TYPE_CREATE', $ma, 'Thêm loại khách sạn ' . trim((string)$_POST['ten_loai_ks']));
            set_flash('success', "Đã thêm loại khách sạn {$ma}.");
        } elseif ($action === 'edit_hotel_type') {
            $ma = trim((string)$_POST['ma_loai_ks']);
            $pdo->prepare('UPDATE LOAI_KHACH_SAN SET TenLoaiKS = ?, MoTa = ? WHERE MaLoaiKS = ?')
                ->execute([trim((string)$_POST['ten_loai_ks']), trim((string)$_POST['mo_ta']), $ma]);
            audit_log('ADMIN_HOTEL_TYPE_UPDATE', $ma, 'Cập nhật loại khách sạn');
            set_flash('success', "Đã cập nhật loại khách sạn {$ma}.");
        } elseif ($action === 'del_hotel_type') {
            $ma = trim((string)$_POST['ma_loai_ks']);
            $pdo->prepare('DELETE FROM LOAI_KHACH_SAN WHERE MaLoaiKS = ?')->execute([$ma]);
            audit_log('ADMIN_HOTEL_TYPE_DELETE', $ma, 'Xóa loại khách sạn');
            set_flash('info', 'Đã xóa loại khách sạn.');
        } elseif ($action === 'add_hotel') {
            $ma = trim((string)$_POST['ma_ks']) ?: generate_code($pdo, 'KHACH_SAN', 'MaKhachSan', 'KS');
            $pdo->prepare('INSERT INTO KHACH_SAN (MaKhachSan, TenKhachSan, DiaChi, SoDienThoai, SoPhong, HangSao, MoTa, MaLoaiKS) VALUES (?, ?, ?, ?, ?, ?, ?, ?)')
                ->execute([
                    $ma,
                    trim((string)$_POST['ten_ks']),
                    trim((string)$_POST['dia_chi']),
                    trim((string)$_POST['so_dien_thoai']),
                    max(0, (int)$_POST['so_phong']),
                    max(1, min(5, (int)$_POST['hang_sao'])),
                    trim((string)$_POST['mo_ta']),
                    $_POST['ma_loai_ks'],
                ]);
            audit_log('ADMIN_HOTEL_CREATE', $ma, 'Thêm khách sạn ' . trim((string)$_POST['ten_ks']));
            set_flash('success', "Đã thêm khách sạn {$ma}.");
        } elseif ($action === 'edit_hotel') {
            $ma = trim((string)$_POST['ma_ks']);
            $pdo->prepare('UPDATE KHACH_SAN SET TenKhachSan = ?, DiaChi = ?, SoDienThoai = ?, SoPhong = ?, HangSao = ?, MoTa = ?, MaLoaiKS = ? WHERE MaKhachSan = ?')
                ->execute([
                    trim((string)$_POST['ten_ks']),
                    trim((string)$_POST['dia_chi']),
                    trim((string)$_POST['so_dien_thoai']),
                    max(0, (int)$_POST['so_phong']),
                    max(1, min(5, (int)$_POST['hang_sao'])),
                    trim((string)$_POST['mo_ta']),
                    $_POST['ma_loai_ks'],
                    $ma,
                ]);
            audit_log('ADMIN_HOTEL_UPDATE', $ma, 'Cập nhật khách sạn ' . trim((string)$_POST['ten_ks']));
            set_flash('success', "Đã cập nhật khách sạn {$ma}.");
        } elseif ($action === 'del_hotel') {
            $ma = trim((string)$_POST['ma_ks']);
            $pdo->prepare('DELETE FROM KHACH_SAN WHERE MaKhachSan = ?')->execute([$ma]);
            audit_log('ADMIN_HOTEL_DELETE', $ma, 'Xóa khách sạn');
            set_flash('info', 'Đã xóa khách sạn.');
        } elseif ($action === 'add_room_type') {
            $ma = trim((string)$_POST['ma_loai_phong']) ?: generate_code($pdo, 'LOAI_PHONG', 'MaLoaiPhong', 'LP');
            $pdo->prepare('INSERT INTO LOAI_PHONG (MaLoaiPhong, TenLoaiPhong, SucChua, DonGia, MoTa) VALUES (?, ?, ?, ?, ?)')
                ->execute([
                    $ma,
                    trim((string)$_POST['ten_loai_phong']),
                    max(1, (int)$_POST['suc_chua']),
                    max(0, (float)$_POST['don_gia']),
                    trim((string)$_POST['mo_ta']),
                ]);
            audit_log('ADMIN_ROOM_TYPE_CREATE', $ma, 'Thêm loại phòng ' . trim((string)$_POST['ten_loai_phong']));
            set_flash('success', "Đã thêm loại phòng {$ma}.");
        } elseif ($action === 'edit_room_type') {
            $ma = trim((string)$_POST['ma_loai_phong']);
            $pdo->prepare('UPDATE LOAI_PHONG SET TenLoaiPhong = ?, SucChua = ?, DonGia = ?, MoTa = ? WHERE MaLoaiPhong = ?')
                ->execute([
                    trim((string)$_POST['ten_loai_phong']),
                    max(1, (int)$_POST['suc_chua']),
                    max(0, (float)$_POST['don_gia']),
                    trim((string)$_POST['mo_ta']),
                    $ma,
                ]);
            audit_log('ADMIN_ROOM_TYPE_UPDATE', $ma, 'Cập nhật loại phòng ' . trim((string)$_POST['ten_loai_phong']));
            set_flash('success', "Đã cập nhật loại phòng {$ma}.");
        } elseif ($action === 'del_room_type') {
            $ma = trim((string)$_POST['ma_loai_phong']);
            $pdo->prepare('DELETE FROM LOAI_PHONG WHERE MaLoaiPhong = ?')->execute([$ma]);
            audit_log('ADMIN_ROOM_TYPE_DELETE', $ma, 'Xóa loại phòng');
            set_flash('info', 'Đã xóa loại phòng.');
        }
    } catch (PDOException $ex) {
        set_flash('danger', friendly_db_error($ex));
    }
    redirect('admin/hotels.php');
}

$hotelTypes = $pdo->query('SELECT * FROM LOAI_KHACH_SAN ORDER BY MaLoaiKS')->fetchAll();
$hotels = $pdo->query('
    SELECT ks.*, lks.TenLoaiKS
    FROM KHACH_SAN ks
    JOIN LOAI_KHACH_SAN lks ON ks.MaLoaiKS = lks.MaLoaiKS
    ORDER BY ks.MaKhachSan
')->fetchAll();
$roomTypes = $pdo->query('SELECT * FROM LOAI_PHONG ORDER BY MaLoaiPhong')->fetchAll();

$editHotel = null;
$editType = null;
$editRoom = null;
foreach ($hotels as $h) {
    if ($h['MaKhachSan'] === ($_GET['edit_hotel'] ?? '')) {
        $editHotel = $h;
        break;
    }
}
foreach ($hotelTypes as $t) {
    if ($t['MaLoaiKS'] === ($_GET['edit_type'] ?? '')) {
        $editType = $t;
        break;
    }
}
foreach ($roomTypes as $r) {
    if ($r['MaLoaiPhong'] === ($_GET['edit_room'] ?? '')) {
        $editRoom = $r;
        break;
    }
}

render_admin_header('Quản lý Khách sạn & Loại phòng', 'hotels');
?>

<div class="row g-4 mb-4">
    <div class="col-lg-8">
        <div class="card border-0 shadow-sm rounded-4 overflow-hidden bg-white">
            <div class="card-header bg-white py-3 fw-bold">Danh sách khách sạn (<?= count($hotels) ?>)</div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0 small">
                    <thead class="table-light">
                        <tr>
                            <th class="ps-3">Mã KS</th>
                            <th>Tên khách sạn</th>
                            <th>Loại hình</th>
                            <th>Hạng sao</th>
                            <th>Số phòng</th>
                            <th>Liên hệ</th>
                            <th class="pe-3 text-end">Thao tác</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($hotels as $ks): ?>
                            <tr>
                                <td class="ps-3 fw-bold"><?= e($ks['MaKhachSan']) ?></td>
                                <td>
                                    <div class="fw-semibold"><?= e($ks['TenKhachSan']) ?></div>
                                    <div class="text-muted"><?= e($ks['DiaChi']) ?></div>
                                </td>
                                <td><?= e($ks['TenLoaiKS']) ?></td>
                                <td class="text-warning"><?= (int)$ks['HangSao'] ?> <i class="bi bi-star-fill"></i></td>
                                <td><?= (int)$ks['SoPhong'] ?></td>
                                <td><?= e($ks['SoDienThoai']) ?></td>
                                <td class="pe-3 text-end text-nowrap">
                                    <a href="<?= e(url('admin/hotels.php?edit_hotel=' . urlencode($ks['MaKhachSan']))) ?>" class="btn btn-sm btn-outline-primary me-1"><i class="bi bi-pencil"></i></a>
                                    <form method="post" onsubmit="return confirm('Xóa khách sạn này?');" class="d-inline">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="action" value="del_hotel">
                                        <input type="hidden" name="ma_ks" value="<?= e($ks['MaKhachSan']) ?>">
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
                <h6 class="fw-bold mb-0 <?= $editHotel ? 'text-primary' : '' ?>">
                    <?= $editHotel ? 'Sửa khách sạn ' . e($editHotel['MaKhachSan']) : 'Thêm khách sạn mới' ?>
                </h6>
                <?php if ($editHotel): ?>
                    <a href="<?= e(url('admin/hotels.php')) ?>" class="small text-decoration-none">Hủy sửa</a>
                <?php endif; ?>
            </div>
            <form method="post">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="<?= $editHotel ? 'edit_hotel' : 'add_hotel' ?>">
                <div class="row g-2 mb-2">
                    <div class="col-5">
                        <label class="form-label small">Mã KS</label>
                        <input type="text" name="ma_ks" value="<?= e($editHotel ? $editHotel['MaKhachSan'] : generate_code($pdo, 'KHACH_SAN', 'MaKhachSan', 'KS')) ?>" class="form-control form-control-sm <?= $editHotel ? 'bg-light' : '' ?>" <?= $editHotel ? 'readonly' : 'required' ?>>
                    </div>
                    <div class="col-7">
                        <label class="form-label small">Loại khách sạn</label>
                        <select name="ma_loai_ks" class="form-select form-select-sm" required>
                            <?php foreach ($hotelTypes as $l): ?>
                                <option value="<?= e($l['MaLoaiKS']) ?>" <?= ($editHotel['MaLoaiKS'] ?? '') === $l['MaLoaiKS'] ? 'selected' : '' ?>><?= e($l['TenLoaiKS']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <div class="mb-2">
                    <label class="form-label small">Tên khách sạn</label>
                    <input type="text" name="ten_ks" value="<?= e($editHotel['TenKhachSan'] ?? '') ?>" class="form-control form-control-sm" required>
                </div>
                <div class="row g-2 mb-2">
                    <div class="col-4">
                        <label class="form-label small">Hạng sao</label>
                        <input type="number" name="hang_sao" value="<?= (int)($editHotel['HangSao'] ?? 4) ?>" min="1" max="5" class="form-control form-control-sm">
                    </div>
                    <div class="col-4">
                        <label class="form-label small">Số phòng</label>
                        <input type="number" name="so_phong" value="<?= (int)($editHotel['SoPhong'] ?? 80) ?>" min="1" class="form-control form-control-sm">
                    </div>
                    <div class="col-4">
                        <label class="form-label small">SĐT</label>
                        <input type="text" name="so_dien_thoai" value="<?= e($editHotel['SoDienThoai'] ?? '') ?>" class="form-control form-control-sm">
                    </div>
                </div>
                <div class="mb-2">
                    <label class="form-label small">Địa chỉ</label>
                    <input type="text" name="dia_chi" value="<?= e($editHotel['DiaChi'] ?? '') ?>" class="form-control form-control-sm">
                </div>
                <div class="mb-3">
                    <label class="form-label small">Mô tả</label>
                    <input type="text" name="mo_ta" value="<?= e($editHotel['MoTa'] ?? '') ?>" class="form-control form-control-sm">
                </div>
                <button class="btn btn-<?= $editHotel ? 'success' : 'primary' ?> rounded-pill w-100"><?= $editHotel ? 'Cập nhật khách sạn' : 'Lưu khách sạn' ?></button>
            </form>
        </div>
    </div>
</div>

<div class="row g-4">
    <div class="col-lg-6">
        <div class="card border-0 shadow-sm rounded-4 p-4 bg-white h-100">
            <h6 class="fw-bold mb-3">Loại khách sạn (<?= count($hotelTypes) ?>)</h6>
            <table class="table table-sm align-middle small mb-3">
                <thead class="table-light">
                    <tr><th>Mã</th><th>Tên loại</th><th>Mô tả</th><th class="text-end">Thao tác</th></tr>
                </thead>
                <tbody>
                    <?php foreach ($hotelTypes as $l): ?>
                        <tr>
                            <td class="fw-bold"><?= e($l['MaLoaiKS']) ?></td>
                            <td><?= e($l['TenLoaiKS']) ?></td>
                            <td class="text-muted"><?= e($l['MoTa']) ?></td>
                            <td class="text-end text-nowrap">
                                <a href="<?= e(url('admin/hotels.php?edit_type=' . urlencode($l['MaLoaiKS']))) ?>" class="btn btn-sm btn-outline-primary me-1"><i class="bi bi-pencil"></i></a>
                                <form method="post" class="d-inline">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="action" value="del_hotel_type">
                                    <input type="hidden" name="ma_loai_ks" value="<?= e($l['MaLoaiKS']) ?>">
                                    <button class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
            <form method="post" class="row g-2 border-top pt-3">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="<?= $editType ? 'edit_hotel_type' : 'add_hotel_type' ?>">
                <?php if ($editType): ?>
                    <div class="col-12 d-flex justify-content-between"><span class="small fw-bold text-primary">Sửa <?= e($editType['MaLoaiKS']) ?></span><a href="<?= e(url('admin/hotels.php')) ?>" class="small text-decoration-none">Hủy</a></div>
                <?php endif; ?>
                <div class="col-3"><input type="text" name="ma_loai_ks" value="<?= e($editType ? $editType['MaLoaiKS'] : generate_code($pdo, 'LOAI_KHACH_SAN', 'MaLoaiKS', 'LKS')) ?>" class="form-control form-control-sm <?= $editType ? 'bg-light' : '' ?>" <?= $editType ? 'readonly' : 'required' ?>></div>
                <div class="col-5"><input type="text" name="ten_loai_ks" value="<?= e($editType['TenLoaiKS'] ?? '') ?>" placeholder="Tên loại khách sạn" class="form-control form-control-sm" required></div>
                <div class="col-4 d-grid"><button class="btn btn-outline-primary btn-sm"><?= $editType ? 'Cập nhật' : 'Thêm loại KS' ?></button></div>
                <div class="col-12"><input type="text" name="mo_ta" value="<?= e($editType['MoTa'] ?? '') ?>" placeholder="Mô tả thêm" class="form-control form-control-sm"></div>
            </form>
        </div>
    </div>

    <div class="col-lg-6">
        <div class="card border-0 shadow-sm rounded-4 p-4 bg-white h-100">
            <h6 class="fw-bold mb-3">Loại phòng lưu trú (<?= count($roomTypes) ?>)</h6>
            <table class="table table-sm align-middle small mb-3">
                <thead class="table-light">
                    <tr><th>Mã</th><th>Tên loại phòng</th><th>Sức chứa</th><th class="text-end">Đơn giá</th><th class="text-end">Thao tác</th></tr>
                </thead>
                <tbody>
                    <?php foreach ($roomTypes as $lp): ?>
                        <tr>
                            <td class="fw-bold"><?= e($lp['MaLoaiPhong']) ?></td>
                            <td><?= e($lp['TenLoaiPhong']) ?></td>
                            <td><?= (int)$lp['SucChua'] ?> khách</td>
                            <td class="text-end fw-semibold text-danger"><?= e(format_vnd($lp['DonGia'])) ?></td>
                            <td class="text-end text-nowrap">
                                <a href="<?= e(url('admin/hotels.php?edit_room=' . urlencode($lp['MaLoaiPhong']))) ?>" class="btn btn-sm btn-outline-primary me-1"><i class="bi bi-pencil"></i></a>
                                <form method="post" class="d-inline">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="action" value="del_room_type">
                                    <input type="hidden" name="ma_loai_phong" value="<?= e($lp['MaLoaiPhong']) ?>">
                                    <button class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
            <form method="post" class="row g-2 border-top pt-3">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="<?= $editRoom ? 'edit_room_type' : 'add_room_type' ?>">
                <?php if ($editRoom): ?>
                    <div class="col-12 d-flex justify-content-between"><span class="small fw-bold text-primary">Sửa <?= e($editRoom['MaLoaiPhong']) ?></span><a href="<?= e(url('admin/hotels.php')) ?>" class="small text-decoration-none">Hủy</a></div>
                <?php endif; ?>
                <div class="col-3"><input type="text" name="ma_loai_phong" value="<?= e($editRoom ? $editRoom['MaLoaiPhong'] : generate_code($pdo, 'LOAI_PHONG', 'MaLoaiPhong', 'LP')) ?>" class="form-control form-control-sm <?= $editRoom ? 'bg-light' : '' ?>" <?= $editRoom ? 'readonly' : 'required' ?>></div>
                <div class="col-5"><input type="text" name="ten_loai_phong" value="<?= e($editRoom['TenLoaiPhong'] ?? '') ?>" placeholder="Tên loại phòng" class="form-control form-control-sm" required></div>
                <div class="col-4"><input type="number" name="suc_chua" value="<?= (int)($editRoom['SucChua'] ?? 2) ?>" min="1" placeholder="Sức chứa" class="form-control form-control-sm" required></div>
                <div class="col-4"><input type="number" name="don_gia" value="<?= (int)($editRoom['DonGia'] ?? 1200000) ?>" step="50000" placeholder="Đơn giá" class="form-control form-control-sm" required></div>
                <div class="col-5"><input type="text" name="mo_ta" value="<?= e($editRoom['MoTa'] ?? '') ?>" placeholder="Mô tả phòng" class="form-control form-control-sm"></div>
                <div class="col-3 d-grid"><button class="btn btn-outline-success btn-sm"><?= $editRoom ? 'Cập nhật' : 'Thêm phòng' ?></button></div>
            </form>
        </div>
    </div>
</div>

<?php render_admin_footer(); ?>
