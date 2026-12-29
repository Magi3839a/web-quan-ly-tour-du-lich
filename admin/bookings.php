<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/pagination.php';
require_once __DIR__ . '/../includes/admin_layout.php';

use App\Repositories\BookingRepository;

require_admin();
$pdo = get_db();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['ma_don'])) {
    verify_csrf();
    $maDon = trim((string)$_POST['ma_don']);
    $trangThai = trim((string)($_POST['trang_thai'] ?? 'Chờ xác nhận'));
    $hinhThuc = trim((string)($_POST['hinh_thuc'] ?? 'Chuyển khoản VietQR'));

    try {
        $pdo->beginTransaction();
        $updDon = $pdo->prepare('UPDATE DON_DAT_TOUR SET TrangThai = ? WHERE MaDon = ?');
        $updDon->execute([$trangThai, $maDon]);

        $chkHD = $pdo->prepare('SELECT MaHoaDon FROM HOA_DON WHERE MaDon = ?');
        $chkHD->execute([$maDon]);
        $maHD = $chkHD->fetchColumn();

        if (!$maHD) {
            $calc = $pdo->prepare('SELECT d.SoNguoi * t.GiaTour FROM DON_DAT_TOUR d JOIN TOUR t ON d.MaTour = t.MaTour WHERE d.MaDon = ?');
            $calc->execute([$maDon]);
            $sub = (float)$calc->fetchColumn();
            $thue = round($sub * 0.1, 2);
            $maHD = generate_code($pdo, 'HOA_DON', 'MaHoaDon', 'HD', 2, true);
            $insHD = $pdo->prepare("
                INSERT INTO HOA_DON (MaHoaDon, NgayLap, TongTien, Thue, TrangThai, HinhThucThanhToan, NgayThanhToan, TrangThaiThanhToan, MaDon)
                VALUES (?, CURDATE(), ?, ?, 'Hợp lệ', ?, ?, ?, ?)
            ");
            $isPaid = ($trangThai === 'Đã thanh toán');
            $insHD->execute([
                $maHD,
                $sub + $thue,
                $thue,
                $hinhThuc,
                $isPaid ? date('Y-m-d') : null,
                $isPaid ? 'Đã thanh toán' : 'Chưa thanh toán',
                $maDon,
            ]);
        } else {
            if ($trangThai === 'Đã thanh toán') {
                $updHD = $pdo->prepare("UPDATE HOA_DON SET TrangThaiThanhToan = 'Đã thanh toán', TrangThai = 'Hợp lệ', HinhThucThanhToan = ?, NgayThanhToan = COALESCE(NgayThanhToan, CURDATE()) WHERE MaHoaDon = ?");
                $updHD->execute([$hinhThuc, $maHD]);
            } elseif ($trangThai === 'Đã hủy') {
                $updHD = $pdo->prepare("UPDATE HOA_DON SET TrangThai = 'Đã hủy' WHERE MaHoaDon = ?");
                $updHD->execute([$maHD]);
            } else {
                $updHD = $pdo->prepare("UPDATE HOA_DON SET TrangThai = 'Hợp lệ', TrangThaiThanhToan = 'Chưa thanh toán', NgayThanhToan = NULL, HinhThucThanhToan = ? WHERE MaHoaDon = ?");
                $updHD->execute([$hinhThuc, $maHD]);
            }
        }

        $pdo->commit();
        release_code_locks($pdo);
        audit_log('ADMIN_BOOKING_UPDATE', $maDon, "Cập nhật trạng thái '{$trangThai}' ({$hinhThuc})");
        set_flash('success', "Đã cập nhật đơn {$maDon} sang trạng thái {$trangThai}.");
    } catch (PDOException $ex) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        release_code_locks($pdo);
        set_flash('danger', friendly_db_error($ex));
    }
    redirect('admin/bookings.php?' . http_build_query([
        'status' => $_GET['status'] ?? '',
        'keyword' => $_GET['keyword'] ?? '',
        'page' => $_GET['page'] ?? 1,
    ]));
}

$filterStatus = trim((string)($_GET['status'] ?? ''));
$keyword = trim((string)($_GET['keyword'] ?? ''));
$page = max(1, (int)($_GET['page'] ?? 1));

$totalItems = BookingRepository::countAdminBookings($pdo, $filterStatus, $keyword);
$pagination = build_pagination($totalItems, $page, 12);
$bookings = BookingRepository::listAdminBookings($pdo, $filterStatus, $keyword, $pagination['perPage'], $pagination['offset']);

render_admin_header('Quản lý Đơn đặt tour & Hóa đơn', 'bookings');
?>

<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <div class="btn-group btn-group-sm">
        <a href="<?= e(url('admin/bookings.php')) ?>" class="btn <?= $filterStatus === '' ? 'btn-dark' : 'btn-outline-secondary' ?>">Tất cả</a>
        <?php foreach (['Chờ xác nhận', 'Đã xác nhận', 'Đã thanh toán', 'Đã hủy'] as $st): ?>
            <a href="<?= e(url('admin/bookings.php?' . http_build_query(['status' => $st, 'keyword' => $keyword]))) ?>" class="btn <?= $filterStatus === $st ? 'btn-dark' : 'btn-outline-secondary' ?>"><?= e($st) ?></a>
        <?php endforeach; ?>
    </div>

    <form method="get" class="d-flex gap-2">
        <?php if ($filterStatus !== ''): ?>
            <input type="hidden" name="status" value="<?= e($filterStatus) ?>">
        <?php endif; ?>
        <input type="text" name="keyword" value="<?= e($keyword) ?>" class="form-control form-control-sm" placeholder="Tìm mã đơn, khách hàng, tour..." style="width: 240px;">
        <button class="btn btn-sm btn-primary">Tìm</button>
    </form>
</div>

<div class="card border-0 shadow-sm rounded-4 overflow-hidden bg-white">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0 small">
            <thead class="table-light">
                <tr>
                    <th class="ps-3">Mã đơn</th>
                    <th>Khách hàng</th>
                    <th>Chương trình tour</th>
                    <th>Ngày đặt</th>
                    <th class="text-center">Số khách</th>
                    <th class="text-end">Tổng hóa đơn</th>
                    <th>Thanh toán</th>
                    <th class="text-end pe-3">Cập nhật trạng thái</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($bookings)): ?>
                    <tr><td colspan="8" class="text-center text-muted py-4">Không tìm thấy đơn đặt tour phù hợp.</td></tr>
                <?php else: ?>
                    <?php foreach ($bookings as $b): ?>
                        <tr>
                            <td class="ps-3 fw-bold"><?= e($b['MaDon']) ?></td>
                            <td>
                                <div class="fw-semibold"><?= e($b['HoTen']) ?></div>
                                <div class="text-muted"><?= e($b['SoDienThoai']) ?></div>
                            </td>
                            <td style="max-width: 240px;">
                                <div class="fw-semibold text-truncate"><?= e($b['TenTour']) ?></div>
                                <div class="text-muted">Trạng thái: <span class="badge <?= e(badge_status_class($b['TrangThai'])) ?>"><?= e($b['TrangThai']) ?></span></div>
                            </td>
                            <td><?= e(format_date($b['NgayDat'])) ?></td>
                            <td class="text-center fw-bold"><?= (int)$b['SoNguoi'] ?></td>
                            <td class="text-end fw-bold text-danger">
                                <?= e(format_vnd($b['TongTien'] ?? 0)) ?>
                            </td>
                            <td>
                                <span class="badge <?= e(badge_status_class($b['TrangThaiThanhToan'] ?? 'Chưa thanh toán')) ?>">
                                    <?= e($b['TrangThaiThanhToan'] ?? 'Chưa thanh toán') ?>
                                </span>
                                <div class="text-muted mt-1"><?= e($b['HinhThucThanhToan'] ?? '') ?></div>
                                <?php if ($b['MaHoaDon']): ?>
                                    <a href="<?= e(url('invoice.php?madon=' . urlencode($b['MaDon']))) ?>" target="_blank" class="text-decoration-none">
                                        Xem <?= e($b['MaHoaDon']) ?>
                                    </a>
                                <?php endif; ?>
                            </td>
                            <td class="text-end pe-3">
                                <form method="post" class="d-inline-flex gap-1 align-items-center">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="ma_don" value="<?= e($b['MaDon']) ?>">
                                    <select name="hinh_thuc" class="form-select form-select-sm" style="width: 140px;">
                                        <?php foreach (['Chuyển khoản VietQR', 'Ví MoMo', 'Thẻ quốc tế / PayPal', 'Tiền mặt'] as $pm): ?>
                                            <option value="<?= e($pm) ?>" <?= ($b['HinhThucThanhToan'] ?? '') === $pm ? 'selected' : '' ?>><?= e($pm) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                    <select name="trang_thai" class="form-select form-select-sm" style="width: 135px;">
                                        <?php foreach (['Chờ xác nhận', 'Đã xác nhận', 'Đã thanh toán', 'Đã hủy'] as $st): ?>
                                            <option value="<?= e($st) ?>" <?= $b['TrangThai'] === $st ? 'selected' : '' ?>><?= e($st) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                    <button class="btn btn-sm btn-primary">Lưu</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?= render_pagination($pagination, $_GET) ?>

<?php render_admin_footer(); ?>
