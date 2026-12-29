<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/admin_layout.php';

require_admin();
$pdo = get_db();

$editId = trim((string)($_GET['id'] ?? ''));
$isEdit = $editId !== '';
$tour = [
    'MaTour' => generate_code($pdo, 'TOUR', 'MaTour', 'TOUR'),
    'TenTour' => '',
    'MoTa' => '',
    'SoNgay' => 3,
    'SoDem' => 2,
    'GiaTour' => 2500000,
    'NgayKhoiHanh' => '',
    'NgayKetThuc' => '',
    'SoLuongToiDa' => 30,
    'TrangThai' => 'Đang mở bán',
];

if ($isEdit) {
    $stmt = $pdo->prepare("SELECT * FROM TOUR WHERE MaTour = ?");
    $stmt->execute([$editId]);
    $found = $stmt->fetch();
    if (!$found) {
        set_flash('warning', 'Không tìm thấy tour cần sửa.');
        redirect('admin/tours.php');
    }
    $tour = $found;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = $_POST['action'] ?? 'save_tour';

    if ($action === 'save_tour') {
        $maTour = trim((string)($_POST['ma_tour'] ?? ''));
        $tenTour = trim((string)($_POST['ten_tour'] ?? ''));
        $moTa = trim((string)($_POST['mo_ta'] ?? ''));
        $soNgay = max(1, (int)($_POST['so_ngay'] ?? 1));
        $soDem = max(0, (int)($_POST['so_dem'] ?? 0));
        $giaTour = max(0, (float)($_POST['gia_tour'] ?? 0));
        $ngayKH = $_POST['ngay_khoi_hanh'] ?: null;
        $ngayKT = $_POST['ngay_ket_thuc'] ?: null;
        $soLuong = max(1, (int)($_POST['so_luong_toi_da'] ?? 30));
        $trangThai = trim((string)($_POST['trang_thai'] ?? 'Đang mở bán'));

        try {
            if ($isEdit) {
                $upd = $pdo->prepare("
                    UPDATE TOUR
                    SET TenTour = ?, MoTa = ?, SoNgay = ?, SoDem = ?, GiaTour = ?,
                        NgayKhoiHanh = ?, NgayKetThuc = ?, SoLuongToiDa = ?, TrangThai = ?
                    WHERE MaTour = ?
                ");
                $upd->execute([$tenTour, $moTa, $soNgay, $soDem, $giaTour, $ngayKH, $ngayKT, $soLuong, $trangThai, $editId]);
                audit_log('ADMIN_TOUR_UPDATE', $editId, "Cập nhật tour {$tenTour}");
                set_flash('success', "Đã cập nhật thông tin tour {$editId}.");
            } else {
                $ins = $pdo->prepare("
                    INSERT INTO TOUR (MaTour, TenTour, MoTa, SoNgay, SoDem, GiaTour, NgayKhoiHanh, NgayKetThuc, SoLuongToiDa, TrangThai)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
                ");
                $ins->execute([$maTour, $tenTour, $moTa, $soNgay, $soDem, $giaTour, $ngayKH, $ngayKT, $soLuong, $trangThai]);
                audit_log('ADMIN_TOUR_CREATE', $maTour, "Tạo mới tour {$tenTour}");
                set_flash('success', "Đã tạo mới tour {$maTour}.");
                $editId = $maTour;
            }

            // Upload anh dai dien neu co
            if (!empty($_FILES['image_file']['name'])) {
                $uploaded = handle_tour_image_upload($_FILES['image_file']);
                if ($uploaded !== null) {
                    $maHA = generate_code($pdo, 'HINH_ANH_TOUR', 'MaHinhAnh', 'IMG');
                    $insImg = $pdo->prepare("INSERT INTO HINH_ANH_TOUR (MaHinhAnh, DuongDan, MoTa, MaTour) VALUES (?, ?, ?, ?)");
                    $insImg->execute([$maHA, $uploaded, $tenTour, $editId]);
                }
            }
            redirect('admin/tour-form.php?id=' . urlencode($editId));
        } catch (PDOException $ex) {
            set_flash('danger', friendly_db_error($ex));
        }
    }

    if ($action === 'add_image' && $isEdit) {
        $moTaAnh = trim((string)($_POST['mo_ta_anh'] ?? ''));
        $duongDan = trim((string)($_POST['duong_dan'] ?? ''));
        if (!empty($_FILES['image_file']['name'])) {
            $uploaded = handle_tour_image_upload($_FILES['image_file']);
            if ($uploaded !== null) {
                $duongDan = $uploaded;
            }
        }
        if ($duongDan !== '') {
            $maHA = generate_code($pdo, 'HINH_ANH_TOUR', 'MaHinhAnh', 'IMG');
            $insImg = $pdo->prepare("INSERT INTO HINH_ANH_TOUR (MaHinhAnh, DuongDan, MoTa, MaTour) VALUES (?, ?, ?, ?)");
            $insImg->execute([$maHA, $duongDan, $moTaAnh, $editId]);
            set_flash('success', 'Đã thêm hình ảnh cho tour.');
        } else {
            set_flash('warning', 'Vui lòng chọn tệp ảnh hoặc nhập đường dẫn hợp lệ.');
        }
        redirect('admin/tour-form.php?id=' . urlencode($editId));
    }

    if ($action === 'delete_image' && $isEdit) {
        $maHA = trim((string)($_POST['ma_hinh_anh'] ?? ''));
        $del = $pdo->prepare("DELETE FROM HINH_ANH_TOUR WHERE MaHinhAnh = ? AND MaTour = ?");
        $del->execute([$maHA, $editId]);
        set_flash('info', 'Đã xóa hình ảnh.');
        redirect('admin/tour-form.php?id=' . urlencode($editId));
    }
}

$images = [];
if ($isEdit) {
    $stmtImg = $pdo->prepare("SELECT * FROM HINH_ANH_TOUR WHERE MaTour = ? ORDER BY MaHinhAnh ASC");
    $stmtImg->execute([$editId]);
    $images = $stmtImg->fetchAll();
}

render_admin_header($isEdit ? 'Chỉnh sửa Tour ' . $tour['MaTour'] : 'Thêm Tour mới', 'tours');
?>

<div class="d-flex justify-content-between align-items-center mb-3">
    <a href="<?= e(url('admin/tours.php')) ?>" class="btn btn-outline-secondary btn-sm rounded-pill px-3">
        <i class="bi bi-arrow-left me-1"></i>Danh sách tour
    </a>
    <?php if ($isEdit): ?>
        <a href="<?= e(url('admin/tour-itinerary.php?id=' . urlencode($editId))) ?>" class="btn btn-primary btn-sm rounded-pill px-3">
            <i class="bi bi-calendar2-week me-1"></i>Thiết lập lịch trình
        </a>
    <?php endif; ?>
</div>

<div class="row g-4">
    <div class="col-lg-8">
        <div class="card border-0 shadow-sm rounded-4 p-4 bg-white">
            <form method="post" enctype="multipart/form-data">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="save_tour">
                <div class="row g-3">
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">Mã tour</label>
                        <input type="text" name="ma_tour" value="<?= e($tour['MaTour']) ?>" class="form-control <?= $isEdit ? 'bg-light' : '' ?>" <?= $isEdit ? 'readonly' : 'required' ?>>
                    </div>
                    <div class="col-md-8">
                        <label class="form-label small fw-semibold">Tên chương trình tour</label>
                        <input type="text" name="ten_tour" value="<?= e($tour['TenTour']) ?>" class="form-control" required>
                    </div>
                    <div class="col-12">
                        <label class="form-label small fw-semibold">Mô tả chi tiết</label>
                        <textarea name="mo_ta" rows="4" class="form-control"><?= e($tour['MoTa']) ?></textarea>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small fw-semibold">Số ngày</label>
                        <input type="number" name="so_ngay" value="<?= (int)$tour['SoNgay'] ?>" min="1" class="form-control" required>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small fw-semibold">Số đêm</label>
                        <input type="number" name="so_dem" value="<?= (int)$tour['SoDem'] ?>" min="0" class="form-control" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Giá tour (VNĐ)</label>
                        <input type="number" name="gia_tour" value="<?= (float)$tour['GiaTour'] ?>" min="0" step="10000" class="form-control" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">Ngày khởi hành</label>
                        <input type="date" name="ngay_khoi_hanh" value="<?= e($tour['NgayKhoiHanh']) ?>" class="form-control">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">Ngày kết thúc</label>
                        <input type="date" name="ngay_ket_thuc" value="<?= e($tour['NgayKetThuc']) ?>" class="form-control">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">Số lượng tối đa</label>
                        <input type="number" name="so_luong_toi_da" value="<?= (int)$tour['SoLuongToiDa'] ?>" min="1" class="form-control" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Trạng thái</label>
                        <select name="trang_thai" class="form-select">
                            <?php foreach (['Đang mở bán', 'Hết chỗ', 'Tạm ngưng'] as $st): ?>
                                <option value="<?= e($st) ?>" <?= $tour['TrangThai'] === $st ? 'selected' : '' ?>><?= e($st) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <?php if (!$isEdit): ?>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Ảnh đại diện (tùy chọn)</label>
                            <input type="file" name="image_file" accept=".jpg,.jpeg,.png,.webp" class="form-control">
                        </div>
                    <?php endif; ?>
                </div>
                <button type="submit" class="btn btn-primary rounded-pill px-4 mt-4">
                    <?= $isEdit ? 'Lưu cập nhật' : 'Tạo tour mới' ?>
                </button>
            </form>
        </div>
    </div>

    <div class="col-lg-4">
        <div class="card border-0 shadow-sm rounded-4 p-4 bg-white">
            <h6 class="fw-bold mb-3">Thư viện hình ảnh tour</h6>
            <?php if (!$isEdit): ?>
                <p class="small text-secondary mb-0">Sau khi tạo tour, bạn có thể tải thêm nhiều hình ảnh minh họa cho bộ sưu tập của tour.</p>
            <?php else: ?>
                <div class="d-grid gap-2 mb-3">
                    <?php foreach ($images as $img): ?>
                        <div class="d-flex align-items-center justify-content-between border rounded-3 p-2">
                            <div class="d-flex align-items-center gap-2 overflow-hidden">
                                <img src="<?= e(url($img['DuongDan'])) ?>" style="width: 56px; height: 40px; object-fit: cover; border-radius: 6px;">
                                <div class="small text-truncate"><?= e($img['MoTa'] ?: $img['MaHinhAnh']) ?></div>
                            </div>
                            <form method="post" class="ms-2">
                                <?= csrf_field() ?>
                                <input type="hidden" name="action" value="delete_image">
                                <input type="hidden" name="ma_hinh_anh" value="<?= e($img['MaHinhAnh']) ?>">
                                <button type="submit" class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button>
                            </form>
                        </div>
                    <?php endforeach; ?>
                </div>

                <form method="post" enctype="multipart/form-data">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="add_image">
                    <div class="mb-2">
                        <label class="form-label small fw-semibold">Tải ảnh mới từ máy</label>
                        <input type="file" name="image_file" accept=".jpg,.jpeg,.png,.webp" class="form-control form-control-sm">
                    </div>
                    <div class="mb-2">
                        <label class="form-label small fw-semibold">Hoặc đường dẫn ảnh có sẵn</label>
                        <input type="text" name="duong_dan" class="form-control form-control-sm" placeholder="assets/images/tours/phuquoc.jpg">
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Chú thích ảnh</label>
                        <input type="text" name="mo_ta_anh" class="form-control form-control-sm" placeholder="Mô tả cảnh điểm">
                    </div>
                    <button type="submit" class="btn btn-outline-primary btn-sm rounded-pill w-100">Thêm hình ảnh</button>
                </form>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php render_admin_footer(); ?>
