<?php
declare(strict_types=1);

require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/helpers.php';
require_once __DIR__ . '/includes/auth.php';

use App\Repositories\BookingRepository;

require_customer_account('my-bookings.php');
$pdo = get_db();
$user = current_user();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['cancel_madon'])) {
    verify_csrf();
    $maDon = trim((string)$_POST['cancel_madon']);
    try {
        if (BookingRepository::cancelCustomerBooking($pdo, $maDon, (string)$user['MaKH'])) {
            set_flash('info', "Đã hủy đơn đặt tour {$maDon} và đồng bộ trạng thái hóa đơn.");
        } else {
            set_flash('warning', 'Chỉ có thể hủy đơn đang ở trạng thái chờ xác nhận.');
        }
    } catch (PDOException $ex) {
        set_flash('danger', friendly_db_error($ex));
    }
    redirect('my-bookings.php');
}

$bookings = BookingRepository::listCustomerBookings($pdo, (string)$user['MaKH']);

$pageTitle = 'Đơn đặt tour của tôi';
$activePage = 'bookings';
require_once __DIR__ . '/includes/header.php';
?>

<div class="container my-5">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
        <div>
            <h1 class="h3 fw-bold mb-1">Lịch sử đặt tour của tôi</h1>
            <p class="small text-secondary mb-0">Theo dõi trạng thái xác nhận, thanh toán và hóa đơn cho các chuyến đi đã đặt.</p>
        </div>
        <a href="<?= e(url('tours.php')) ?>" class="btn btn-brand btn-sm rounded-pill px-4">Đặt thêm tour</a>
    </div>

    <?php if (empty($bookings)): ?>
        <div class="card border-0 shadow-sm rounded-4 p-5 text-center bg-white">
            <i class="bi bi-suitcase fs-1 text-secondary mb-3"></i>
            <h5>Bạn chưa có đơn đặt tour nào</h5>
            <p class="small text-secondary mb-3">Khám phá các hành trình đang mở bán để bắt đầu chuyến đi mới.</p>
            <div><a href="<?= e(url('tours.php')) ?>" class="btn btn-brand rounded-pill px-4">Xem danh sách tour</a></div>
        </div>
    <?php else: ?>
        <div class="card border-0 shadow-sm rounded-4 overflow-hidden bg-white">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light small">
                        <tr>
                            <th class="ps-4">Mã đơn</th>
                            <th>Chương trình tour</th>
                            <th>Ngày đặt</th>
                            <th class="text-center">Số khách</th>
                            <th class="text-end">Tổng tiền</th>
                            <th>Trạng thái đơn</th>
                            <th>Thanh toán</th>
                            <th class="text-end pe-4">Thao tác</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($bookings as $b): ?>
                            <tr>
                                <td class="ps-4 fw-bold"><?= e($b['MaDon']) ?></td>
                                <td>
                                    <a href="<?= e(url('tour-detail.php?id=' . urlencode($b['MaTour']))) ?>" class="fw-semibold text-decoration-none text-dark">
                                        <?= e($b['TenTour']) ?>
                                    </a>
                                    <div class="small text-secondary">Khởi hành: <?= e(format_date($b['NgayKhoiHanh'])) ?></div>
                                </td>
                                <td class="small"><?= e(format_date($b['NgayDat'])) ?></td>
                                <td class="text-center fw-bold"><?= (int)$b['SoNguoi'] ?></td>
                                <td class="text-end fw-bold price-text"><?= e(format_vnd($b['TongTien'] ?? ((float)$b['GiaTour'] * (int)$b['SoNguoi'] * 1.1))) ?></td>
                                <td><span class="badge <?= e(badge_status_class($b['TrangThai'])) ?> rounded-pill"><?= e($b['TrangThai']) ?></span></td>
                                <td>
                                    <span class="badge <?= e(badge_status_class($b['TrangThaiThanhToan'] ?? 'Chưa thanh toán')) ?> rounded-pill">
                                        <?= e($b['TrangThaiThanhToan'] ?? 'Chưa thanh toán') ?>
                                    </span>
                                </td>
                                <td class="text-end pe-4">
                                    <div class="d-inline-flex gap-1">
                                        <?php if ($b['TrangThai'] !== 'Đã hủy' && ($b['TrangThaiThanhToan'] ?? '') !== 'Đã thanh toán'): ?>
                                            <a href="<?= e(url('checkout.php?madon=' . urlencode($b['MaDon']))) ?>" class="btn btn-accent btn-sm rounded-pill px-3">Thanh toán</a>
                                        <?php endif; ?>
                                        <a href="<?= e(url('invoice.php?madon=' . urlencode($b['MaDon']))) ?>" class="btn btn-outline-secondary btn-sm rounded-pill px-3">Hóa đơn</a>
                                        <?php if ($b['TrangThai'] === 'Chờ xác nhận'): ?>
                                            <form method="post" onsubmit="return confirm('Xác nhận hủy đơn đặt tour này?');" class="d-inline">
                                                <?= csrf_field() ?>
                                                <input type="hidden" name="cancel_madon" value="<?= e($b['MaDon']) ?>">
                                                <button type="submit" class="btn btn-outline-danger btn-sm rounded-pill">Hủy</button>
                                            </form>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
