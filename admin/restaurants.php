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
        if ($action === 'add_restaurant') {
            $ma = trim((string)$_POST['ma_nh']) ?: generate_code($pdo, 'NHA_HANG', 'MaNhaHang', 'NH');
            $pdo->prepare('INSERT INTO NHA_HANG (MaNhaHang, TenNhaHang, DiaChi, SoDienThoai, LoaiAmThuc, MoTa, TrangThai) VALUES (?, ?, ?, ?, ?, ?, ?)')
                ->execute([
                    $ma,
                    trim((string)$_POST['ten_nh']),
                    trim((string)$_POST['dia_chi']),
                    trim((string)$_POST['so_dien_thoai']),
                    trim((string)$_POST['loai_am_thuc']),
                    trim((string)$_POST['mo_ta']),
                    trim((string)($_POST['trang_thai'] ?? 'Hoạt động')),
                ]);
            audit_log('ADMIN_RESTAURANT_CREATE', $ma, 'Thêm nhà hàng ' . trim((string)$_POST['ten_nh']));
            set_flash('success', "Đã thêm nhà hàng {$ma}.");
        } elseif ($action === 'edit_restaurant') {
            $ma = trim((string)$_POST['ma_nh']);
            $pdo->prepare('UPDATE NHA_HANG SET TenNhaHang = ?, DiaChi = ?, SoDienThoai = ?, LoaiAmThuc = ?, MoTa = ?, TrangThai = ? WHERE MaNhaHang = ?')
                ->execute([
                    trim((string)$_POST['ten_nh']),
                    trim((string)$_POST['dia_chi']),
                    trim((string)$_POST['so_dien_thoai']),
                    trim((string)$_POST['loai_am_thuc']),
                    trim((string)$_POST['mo_ta']),
                    trim((string)($_POST['trang_thai'] ?? 'Hoạt động')),
                    $ma,
                ]);
            audit_log('ADMIN_RESTAURANT_UPDATE', $ma, 'Cập nhật nhà hàng ' . trim((string)$_POST['ten_nh']));
            set_flash('success', "Đã cập nhật nhà hàng {$ma}.");
        } elseif ($action === 'del_restaurant') {
            $ma = trim((string)$_POST['ma_nh']);
            $pdo->prepare('DELETE FROM NHA_HANG WHERE MaNhaHang = ?')->execute([$ma]);
            audit_log('ADMIN_RESTAURANT_DELETE', $ma, 'Xóa nhà hàng');
            set_flash('info', 'Đã xóa nhà hàng.');
        } elseif ($action === 'add_menu') {
            $ma = trim((string)$_POST['ma_td']) ?: generate_code($pdo, 'THUC_DON', 'MaThucDon', 'TD');
            $pdo->prepare('INSERT INTO THUC_DON (MaThucDon, TenThucDon, MoTa) VALUES (?, ?, ?)')
                ->execute([$ma, trim((string)$_POST['ten_td']), trim((string)$_POST['mo_ta'])]);
            audit_log('ADMIN_MENU_CREATE', $ma, 'Thêm thực đơn ' . trim((string)$_POST['ten_td']));
            set_flash('success', "Đã thêm thực đơn {$ma}.");
        } elseif ($action === 'edit_menu') {
            $ma = trim((string)$_POST['ma_td']);
            $pdo->prepare('UPDATE THUC_DON SET TenThucDon = ?, MoTa = ? WHERE MaThucDon = ?')
                ->execute([trim((string)$_POST['ten_td']), trim((string)$_POST['mo_ta']), $ma]);
            audit_log('ADMIN_MENU_UPDATE', $ma, 'Cập nhật thực đơn ' . trim((string)$_POST['ten_td']));
            set_flash('success', "Đã cập nhật thực đơn {$ma}.");
        } elseif ($action === 'del_menu') {
            $ma = trim((string)$_POST['ma_td']);
            $pdo->prepare('DELETE FROM THUC_DON WHERE MaThucDon = ?')->execute([$ma]);
            audit_log('ADMIN_MENU_DELETE', $ma, 'Xóa thực đơn');
            set_flash('info', 'Đã xóa thực đơn.');
        } elseif ($action === 'add_dish') {
            $ma = trim((string)$_POST['ma_mon']) ?: generate_code($pdo, 'MON_AN', 'MaMonAn', 'MA');
            $pdo->prepare('INSERT INTO MON_AN (MaMonAn, TenMonAn, MoTa, DonGia, MaThucDon) VALUES (?, ?, ?, ?, ?)')
                ->execute([
                    $ma,
                    trim((string)$_POST['ten_mon']),
                    trim((string)$_POST['mo_ta']),
                    max(0, (float)$_POST['don_gia']),
                    $_POST['ma_td'],
                ]);
            audit_log('ADMIN_DISH_CREATE', $ma, 'Thêm món ăn ' . trim((string)$_POST['ten_mon']));
            set_flash('success', "Đã thêm món ăn {$ma}.");
        } elseif ($action === 'edit_dish') {
            $ma = trim((string)$_POST['ma_mon']);
            $pdo->prepare('UPDATE MON_AN SET TenMonAn = ?, MoTa = ?, DonGia = ?, MaThucDon = ? WHERE MaMonAn = ?')
                ->execute([
                    trim((string)$_POST['ten_mon']),
                    trim((string)$_POST['mo_ta']),
                    max(0, (float)$_POST['don_gia']),
                    $_POST['ma_td'],
                    $ma,
                ]);
            audit_log('ADMIN_DISH_UPDATE', $ma, 'Cập nhật món ăn ' . trim((string)$_POST['ten_mon']));
            set_flash('success', "Đã cập nhật món ăn {$ma}.");
        } elseif ($action === 'del_dish') {
            $ma = trim((string)$_POST['ma_mon']);
            $pdo->prepare('DELETE FROM MON_AN WHERE MaMonAn = ?')->execute([$ma]);
            audit_log('ADMIN_DISH_DELETE', $ma, 'Xóa món ăn');
            set_flash('info', 'Đã xóa món ăn.');
        }
    } catch (PDOException $ex) {
        set_flash('danger', friendly_db_error($ex));
    }
    redirect('admin/restaurants.php');
}

$restaurants = $pdo->query('SELECT * FROM NHA_HANG ORDER BY MaNhaHang')->fetchAll();
$menus = $pdo->query('
    SELECT td.*, COUNT(ma.MaMonAn) AS SoMon, COALESCE(SUM(ma.DonGia), 0) AS TongGia
    FROM THUC_DON td
    LEFT JOIN MON_AN ma ON td.MaThucDon = ma.MaThucDon
    GROUP BY td.MaThucDon
    ORDER BY td.MaThucDon
')->fetchAll();
$dishes = $pdo->query('
    SELECT ma.*, td.TenThucDon
    FROM MON_AN ma
    JOIN THUC_DON td ON ma.MaThucDon = td.MaThucDon
    ORDER BY ma.MaThucDon, ma.MaMonAn
')->fetchAll();

$editRest = null;
$editMenu = null;
$editDish = null;
foreach ($restaurants as $r) {
    if ($r['MaNhaHang'] === ($_GET['edit_rest'] ?? '')) {
        $editRest = $r;
        break;
    }
}
foreach ($menus as $m) {
    if ($m['MaThucDon'] === ($_GET['edit_menu'] ?? '')) {
        $editMenu = $m;
        break;
    }
}
foreach ($dishes as $d) {
    if ($d['MaMonAn'] === ($_GET['edit_dish'] ?? '')) {
        $editDish = $d;
        break;
    }
}

render_admin_header('Quản lý Nhà hàng, Thực đơn & Món ăn', 'restaurants');
?>

<div class="row g-4 mb-4">
    <div class="col-lg-8">
        <div class="card border-0 shadow-sm rounded-4 overflow-hidden bg-white">
            <div class="card-header bg-white py-3 fw-bold">Danh sách nhà hàng đối tác (<?= count($restaurants) ?>)</div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0 small">
                    <thead class="table-light">
                        <tr>
                            <th class="ps-3">Mã NH</th>
                            <th>Tên nhà hàng</th>
                            <th>Ẩm thực</th>
                            <th>Liên hệ</th>
                            <th>Trạng thái</th>
                            <th class="pe-3 text-end">Thao tác</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($restaurants as $nh): ?>
                            <tr>
                                <td class="ps-3 fw-bold"><?= e($nh['MaNhaHang']) ?></td>
                                <td>
                                    <div class="fw-semibold"><?= e($nh['TenNhaHang']) ?></div>
                                    <div class="text-muted"><?= e($nh['DiaChi']) ?></div>
                                </td>
                                <td><?= e($nh['LoaiAmThuc']) ?></td>
                                <td><?= e($nh['SoDienThoai']) ?></td>
                                <td><span class="badge <?= e(badge_status_class($nh['TrangThai'])) ?>"><?= e($nh['TrangThai']) ?></span></td>
                                <td class="pe-3 text-end text-nowrap">
                                    <a href="<?= e(url('admin/restaurants.php?edit_rest=' . urlencode($nh['MaNhaHang']))) ?>" class="btn btn-sm btn-outline-primary me-1"><i class="bi bi-pencil"></i></a>
                                    <form method="post" onsubmit="return confirm('Xóa nhà hàng này?');" class="d-inline">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="action" value="del_restaurant">
                                        <input type="hidden" name="ma_nh" value="<?= e($nh['MaNhaHang']) ?>">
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
                <h6 class="fw-bold mb-0 <?= $editRest ? 'text-primary' : '' ?>"><?= $editRest ? 'Sửa nhà hàng ' . e($editRest['MaNhaHang']) : 'Thêm nhà hàng' ?></h6>
                <?php if ($editRest): ?>
                    <a href="<?= e(url('admin/restaurants.php')) ?>" class="small text-decoration-none">Hủy sửa</a>
                <?php endif; ?>
            </div>
            <form method="post">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="<?= $editRest ? 'edit_restaurant' : 'add_restaurant' ?>">
                <div class="mb-2">
                    <label class="form-label small">Mã nhà hàng</label>
                    <input type="text" name="ma_nh" value="<?= e($editRest ? $editRest['MaNhaHang'] : generate_code($pdo, 'NHA_HANG', 'MaNhaHang', 'NH')) ?>" class="form-control form-control-sm <?= $editRest ? 'bg-light' : '' ?>" <?= $editRest ? 'readonly' : 'required' ?>>
                </div>
                <div class="mb-2">
                    <label class="form-label small">Tên nhà hàng</label>
                    <input type="text" name="ten_nh" value="<?= e($editRest['TenNhaHang'] ?? '') ?>" class="form-control form-control-sm" required>
                </div>
                <div class="row g-2 mb-2">
                    <div class="col-6">
                        <label class="form-label small">Loại ẩm thực</label>
                        <input type="text" name="loai_am_thuc" value="<?= e($editRest['LoaiAmThuc'] ?? '') ?>" class="form-control form-control-sm">
                    </div>
                    <div class="col-6">
                        <label class="form-label small">Trạng thái</label>
                        <select name="trang_thai" class="form-select form-select-sm">
                            <?php foreach (['Hoạt động', 'Ngưng hoạt động'] as $st): ?>
                                <option value="<?= e($st) ?>" <?= ($editRest['TrangThai'] ?? 'Hoạt động') === $st ? 'selected' : '' ?>><?= e($st) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <div class="mb-2">
                    <label class="form-label small">Số điện thoại</label>
                    <input type="text" name="so_dien_thoai" value="<?= e($editRest['SoDienThoai'] ?? '') ?>" class="form-control form-control-sm">
                </div>
                <div class="mb-2">
                    <label class="form-label small">Địa chỉ</label>
                    <input type="text" name="dia_chi" value="<?= e($editRest['DiaChi'] ?? '') ?>" class="form-control form-control-sm">
                </div>
                <div class="mb-3">
                    <label class="form-label small">Mô tả</label>
                    <input type="text" name="mo_ta" value="<?= e($editRest['MoTa'] ?? '') ?>" class="form-control form-control-sm">
                </div>
                <button class="btn btn-<?= $editRest ? 'success' : 'primary' ?> rounded-pill w-100"><?= $editRest ? 'Cập nhật nhà hàng' : 'Lưu nhà hàng' ?></button>
            </form>
        </div>
    </div>
</div>

<div class="row g-4">
    <div class="col-lg-5">
        <div class="card border-0 shadow-sm rounded-4 p-4 bg-white h-100">
            <h6 class="fw-bold mb-3">Thực đơn (<?= count($menus) ?>)</h6>
            <table class="table table-sm align-middle small mb-3">
                <thead class="table-light">
                    <tr><th>Mã</th><th>Tên thực đơn</th><th>Số món</th><th class="text-end">Tổng giá</th><th class="text-end">Thao tác</th></tr>
                </thead>
                <tbody>
                    <?php foreach ($menus as $td): ?>
                        <tr>
                            <td class="fw-bold"><?= e($td['MaThucDon']) ?></td>
                            <td><?= e($td['TenThucDon']) ?></td>
                            <td><?= (int)$td['SoMon'] ?></td>
                            <td class="text-end text-danger fw-semibold"><?= e(format_vnd($td['TongGia'])) ?></td>
                            <td class="text-end text-nowrap">
                                <a href="<?= e(url('admin/restaurants.php?edit_menu=' . urlencode($td['MaThucDon']))) ?>" class="btn btn-sm btn-outline-primary me-1"><i class="bi bi-pencil"></i></a>
                                <form method="post" class="d-inline" onsubmit="return confirm('Xóa thực đơn và các món thuộc thực đơn này?');">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="action" value="del_menu">
                                    <input type="hidden" name="ma_td" value="<?= e($td['MaThucDon']) ?>">
                                    <button class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
            <form method="post" class="row g-2 border-top pt-3">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="<?= $editMenu ? 'edit_menu' : 'add_menu' ?>">
                <?php if ($editMenu): ?>
                    <div class="col-12 d-flex justify-content-between"><span class="small fw-bold text-primary">Sửa thực đơn <?= e($editMenu['MaThucDon']) ?></span><a href="<?= e(url('admin/restaurants.php')) ?>" class="small text-decoration-none">Hủy</a></div>
                <?php endif; ?>
                <div class="col-4"><input type="text" name="ma_td" value="<?= e($editMenu ? $editMenu['MaThucDon'] : generate_code($pdo, 'THUC_DON', 'MaThucDon', 'TD')) ?>" class="form-control form-control-sm <?= $editMenu ? 'bg-light' : '' ?>" <?= $editMenu ? 'readonly' : 'required' ?>></div>
                <div class="col-8"><input type="text" name="ten_td" value="<?= e($editMenu['TenThucDon'] ?? '') ?>" placeholder="Tên thực đơn" class="form-control form-control-sm" required></div>
                <div class="col-8"><input type="text" name="mo_ta" value="<?= e($editMenu['MoTa'] ?? '') ?>" placeholder="Mô tả thực đơn" class="form-control form-control-sm"></div>
                <div class="col-4 d-grid"><button class="btn btn-outline-primary btn-sm"><?= $editMenu ? 'Cập nhật' : 'Thêm thực đơn' ?></button></div>
            </form>
        </div>
    </div>

    <div class="col-lg-7">
        <div class="card border-0 shadow-sm rounded-4 p-4 bg-white h-100">
            <h6 class="fw-bold mb-3">Chi tiết món ăn theo thực đơn (<?= count($dishes) ?>)</h6>
            <div class="table-responsive mb-3" style="max-height: 360px;">
                <table class="table table-sm align-middle small mb-0">
                    <thead class="table-light">
                        <tr><th>Mã</th><th>Tên món ăn</th><th>Thực đơn</th><th class="text-end">Đơn giá</th><th class="text-end">Thao tác</th></tr>
                    </thead>
                    <tbody>
                        <?php foreach ($dishes as $m): ?>
                            <tr>
                                <td class="fw-bold"><?= e($m['MaMonAn']) ?></td>
                                <td>
                                    <div class="fw-semibold"><?= e($m['TenMonAn']) ?></div>
                                    <div class="text-muted"><?= e($m['MoTa']) ?></div>
                                </td>
                                <td><?= e($m['TenThucDon']) ?></td>
                                <td class="text-end text-danger fw-semibold"><?= e(format_vnd($m['DonGia'])) ?></td>
                                <td class="text-end text-nowrap">
                                    <a href="<?= e(url('admin/restaurants.php?edit_dish=' . urlencode($m['MaMonAn']))) ?>" class="btn btn-sm btn-outline-primary me-1"><i class="bi bi-pencil"></i></a>
                                    <form method="post" class="d-inline">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="action" value="del_dish">
                                        <input type="hidden" name="ma_mon" value="<?= e($m['MaMonAn']) ?>">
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
                <input type="hidden" name="action" value="<?= $editDish ? 'edit_dish' : 'add_dish' ?>">
                <?php if ($editDish): ?>
                    <div class="col-12 d-flex justify-content-between"><span class="small fw-bold text-primary">Sửa món <?= e($editDish['MaMonAn']) ?></span><a href="<?= e(url('admin/restaurants.php')) ?>" class="small text-decoration-none">Hủy</a></div>
                <?php endif; ?>
                <div class="col-3"><input type="text" name="ma_mon" value="<?= e($editDish ? $editDish['MaMonAn'] : generate_code($pdo, 'MON_AN', 'MaMonAn', 'MA')) ?>" class="form-control form-control-sm <?= $editDish ? 'bg-light' : '' ?>" <?= $editDish ? 'readonly' : 'required' ?>></div>
                <div class="col-5"><input type="text" name="ten_mon" value="<?= e($editDish['TenMonAn'] ?? '') ?>" placeholder="Tên món ăn" class="form-control form-control-sm" required></div>
                <div class="col-4"><input type="number" name="don_gia" value="<?= (int)($editDish['DonGia'] ?? 120000) ?>" step="5000" placeholder="Đơn giá" class="form-control form-control-sm" required></div>
                <div class="col-5">
                    <select name="ma_td" class="form-select form-select-sm" required>
                        <?php foreach ($menus as $td): ?>
                            <option value="<?= e($td['MaThucDon']) ?>" <?= ($editDish['MaThucDon'] ?? '') === $td['MaThucDon'] ? 'selected' : '' ?>><?= e($td['TenThucDon']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-4"><input type="text" name="mo_ta" value="<?= e($editDish['MoTa'] ?? '') ?>" placeholder="Mô tả món" class="form-control form-control-sm"></div>
                <div class="col-3 d-grid"><button class="btn btn-outline-success btn-sm"><?= $editDish ? 'Cập nhật' : 'Thêm món' ?></button></div>
            </form>
        </div>
    </div>
</div>

<?php render_admin_footer(); ?>
