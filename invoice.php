<?php
declare(strict_types=1);

require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/helpers.php';
require_once __DIR__ . '/includes/auth.php';

use App\Repositories\BookingRepository;

$maDon = trim((string)($_GET['madon'] ?? ''));
require_login('invoice.php?madon=' . urlencode($maDon));

$pdo = get_db();
$user = current_user();
$inv = BookingRepository::findInvoiceView($pdo, $maDon);

if (!$inv || (($inv['MaKH'] !== ($user['MaKH'] ?? '')) && !is_admin())) {
    set_flash('warning', 'Không tìm thấy hóa đơn yêu cầu.');
    redirect('my-bookings.php');
}

$isPaid = ($inv['TrangThaiThanhToan'] === 'Đã thanh toán');
$pageTitle = 'Hóa đơn ' . ($inv['MaHoaDon'] ?: $maDon);
$activePage = 'bookings';
require_once __DIR__ . '/includes/header.php';
?>

<div class="container my-5">
    <div class="row justify-content-center">
        <div class="col-lg-8">
            <div class="d-flex justify-content-between align-items-center mb-3 no-print">
                <a href="<?= e(url(is_admin() ? 'admin/bookings.php' : 'my-bookings.php')) ?>" class="btn btn-outline-secondary btn-sm rounded-pill px-3">
                    <i class="bi bi-arrow-left me-1"></i>Quay lại
                </a>
                <div class="d-flex gap-2">
                    <?php if (!$isPaid && $inv['TrangThai'] !== 'Đã hủy'): ?>
                        <a href="<?= e(url('checkout.php?madon=' . urlencode($maDon))) ?>" class="btn btn-accent btn-sm rounded-pill px-3">
                            Thanh toán ngay
                        </a>
                    <?php endif; ?>
                    <button onclick="window.print()" class="btn btn-brand btn-sm rounded-pill px-3">
                        <i class="bi bi-printer me-1"></i>In hóa đơn
                    </button>
                </div>
            </div>

            <div class="card border-0 shadow-sm rounded-4 p-4 p-md-5 bg-white">
                <div class="d-flex flex-wrap justify-content-between align-items-start border-bottom pb-4 mb-4 gap-3">
                    <div>
                        <h3 class="fw-bold text-dark mb-1"><?= e(APP_NAME) ?></h3>
                        <div class="small text-secondary">Đường 3/2, Ninh Kiều, TP. Cần Thơ</div>
                        <div class="small text-secondary">Điện thoại: <?= e(SUPPORT_PHONE) ?></div>
                    </div>
                    <div class="text-md-end">
                        <div class="text-uppercase small text-secondary fw-bold">Hóa đơn đặt tour</div>
                        <h4 class="fw-bold mb-1"><?= e($inv['MaHoaDon'] ?: 'Chưa lập') ?></h4>
                        <span class="badge <?= e(badge_status_class($inv['TrangThaiThanhToan'] ?: 'Chưa thanh toán')) ?> rounded-pill px-3">
                            <?= e($inv['TrangThaiThanhToan'] ?: 'Chưa thanh toán') ?>
                        </span>
                    </div>
                </div>

                <div class="row g-3 mb-4 small">
                    <div class="col-sm-6">
                        <div class="text-secondary">Khách hàng</div>
                        <div class="fw-bold fs-6"><?= e($inv['HoTen']) ?></div>
                        <div>SĐT: <?= e($inv['SoDienThoai']) ?></div>
                        <div>Email: <?= e($inv['Email']) ?></div>
                        <div>Địa chỉ: <?= e($inv['DiaChi']) ?></div>
                    </div>
                    <div class="col-sm-6 text-sm-end">
                        <div><strong>Mã đơn đặt:</strong> <?= e($inv['MaDon']) ?></div>
                        <div><strong>Ngày đặt:</strong> <?= e(format_date($inv['NgayDat'])) ?></div>
                        <div><strong>Ngày lập hóa đơn:</strong> <?= e(format_date($inv['NgayLap'])) ?></div>
                        <div><strong>Hình thức thanh toán:</strong> <?= e($inv['HinhThucThanhToan'] ?: 'Chưa chọn') ?></div>
                        <?php if ($inv['NgayThanhToan']): ?>
                            <div><strong>Ngày thanh toán:</strong> <?= e(format_date($inv['NgayThanhToan'])) ?></div>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="table-responsive mb-4">
                    <table class="table table-bordered align-middle mb-0">
                        <thead class="table-light small">
                            <tr>
                                <th>Chương trình tour</th>
                                <th class="text-center">Khởi hành</th>
                                <th class="text-center">Số khách</th>
                                <th class="text-end">Đơn giá</th>
                                <th class="text-end">Thành tiền</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr>
                                <td>
                                    <div class="fw-semibold"><?= e($inv['TenTour']) ?></div>
                                    <div class="small text-secondary"><?= (int)$inv['SoNgay'] ?> ngày <?= (int)$inv['SoDem'] ?> đêm</div>
                                </td>
                                <td class="text-center small"><?= e(format_date($inv['NgayKhoiHanh'])) ?></td>
                                <td class="text-center fw-bold"><?= (int)$inv['SoNguoi'] ?></td>
                                <td class="text-end"><?= e(format_vnd($inv['GiaTour'])) ?></td>
                                <td class="text-end fw-semibold"><?= e(format_vnd((float)$inv['GiaTour'] * (int)$inv['SoNguoi'])) ?></td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <div class="row justify-content-end">
                    <div class="col-md-6">
                        <div class="d-flex justify-content-between small mb-2">
                            <span class="text-secondary">Tiền dịch vụ tour:</span>
                            <span><?= e(format_vnd((float)$inv['GiaTour'] * (int)$inv['SoNguoi'])) ?></span>
                        </div>
                        <div class="d-flex justify-content-between small mb-2">
                            <span class="text-secondary">Thuế GTGT (10%):</span>
                            <span><?= e(format_vnd($inv['Thue'])) ?></span>
                        </div>
                        <div class="d-flex justify-content-between border-top pt-2 fs-5 fw-bold">
                            <span>Tổng cộng:</span>
                            <span class="price-text"><?= e(format_vnd($inv['TongTien'])) ?></span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
