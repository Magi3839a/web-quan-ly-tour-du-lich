<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/admin_layout.php';

require_admin();
$pdo = get_db();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_id'])) {
    verify_csrf();
    $maTour = trim((string)$_POST['delete_id']);
    try {
        $stmt = $pdo->prepare("DELETE FROM TOUR WHERE MaTour = ?");
        $stmt->execute([$maTour]);
        audit_log('ADMIN_TOUR_DELETE', $maTour, 'Xóa chương trình tour');
        set_flash('success', "Đã xóa tour {$maTour}.");
    } catch (PDOException $ex) {
        set_flash('danger', friendly_db_error($ex));
    }
    redirect('admin/tours.php');
}

$tours = $pdo->query("
    SELECT t.*,
           (SELECT h.DuongDan FROM HINH_ANH_TOUR h WHERE h.MaTour = t.MaTour ORDER BY h.MaHinhAnh ASC LIMIT 1) AS AnhDaiDien,
           COALESCE((SELECT SUM(d.SoNguoi) FROM DON_DAT_TOUR d WHERE d.MaTour = t.MaTour AND d.TrangThai <> 'Đã hủy'), 0) AS DaDat
    FROM TOUR t
    ORDER BY t.MaTour ASC
")->fetchAll();

render_admin_header('Quản lý Tour du lịch', 'tours');
?>

<div class="d-flex justify-content-between align-items-center mb-3">
    <p class="small text-secondary mb-0">Quản lý thông tin tour, hình ảnh và lịch trình tham quan, lưu trú, ăn uống.</p>
    <a href="<?= e(url('admin/tour-form.php')) ?>" class="btn btn-primary rounded-pill px-4">
        <i class="bi bi-plus-lg me-1"></i>Thêm tour mới
    </a>
</div>

<div class="card border-0 shadow-sm rounded-4 overflow-hidden bg-white">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0 small">
            <thead class="table-light">
                <tr>
                    <th class="ps-3">Mã tour</th>
                    <th>Hình ảnh</th>
                    <th>Tên tour</th>
                    <th>Thời lượng</th>
                    <th>Khởi hành</th>
                    <th class="text-end">Giá tour</th>
                    <th class="text-center">Đã đặt / Tối đa</th>
                    <th>Trạng thái</th>
                    <th class="text-end pe-3">Thao tác</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($tours as $t): ?>
                    <tr>
                        <td class="ps-3 fw-bold"><?= e($t['MaTour']) ?></td>
                        <td>
                            <?php if ($t['AnhDaiDien']): ?>
                                <img src="<?= e(url($t['AnhDaiDien'])) ?>" alt="" style="width: 64px; height: 42px; object-fit: cover; border-radius: 6px;">
                            <?php endif; ?>
                        </td>
                        <td>
                            <div class="fw-semibold"><?= e($t['TenTour']) ?></div>
                            <div class="text-muted text-truncate" style="max-width: 280px;"><?= e($t['MoTa']) ?></div>
                        </td>
                        <td><?= (int)$t['SoNgay'] ?>N <?= (int)$t['SoDem'] ?>Đ</td>
                        <td><?= e(format_date($t['NgayKhoiHanh'])) ?></td>
                        <td class="text-end fw-bold text-danger"><?= e(format_vnd($t['GiaTour'])) ?></td>
                        <td class="text-center"><?= (int)$t['DaDat'] ?> / <?= (int)$t['SoLuongToiDa'] ?></td>
                        <td><span class="badge <?= e(badge_status_class($t['TrangThai'])) ?>"><?= e($t['TrangThai']) ?></span></td>
                        <td class="text-end pe-3">
                            <div class="btn-group btn-group-sm">
                                <a href="<?= e(url('admin/tour-itinerary.php?id=' . urlencode($t['MaTour']))) ?>" class="btn btn-outline-primary" title="Lịch trình & Dịch vụ">
                                    <i class="bi bi-calendar2-week"></i> Lịch trình
                                </a>
                                <a href="<?= e(url('admin/tour-form.php?id=' . urlencode($t['MaTour']))) ?>" class="btn btn-outline-secondary" title="Sửa tour">
                                    <i class="bi bi-pencil"></i>
                                </a>
                                <a href="<?= e(url('tour-detail.php?id=' . urlencode($t['MaTour']))) ?>" target="_blank" class="btn btn-outline-info" title="Xem trên web">
                                    <i class="bi bi-eye"></i>
                                </a>
                                <form method="post" onsubmit="return confirm('Xóa tour này?');" class="d-inline">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="delete_id" value="<?= e($t['MaTour']) ?>">
                                    <button type="submit" class="btn btn-outline-danger" title="Xóa">
                                        <i class="bi bi-trash"></i>
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<?php render_admin_footer(); ?>
