<?php
declare(strict_types=1);

require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/helpers.php';
require_once __DIR__ . '/includes/auth.php';

use App\Repositories\BookingRepository;

$maDon = trim((string)($_GET['madon'] ?? $_POST['ma_don'] ?? ''));
require_login('checkout.php?madon=' . urlencode($maDon));

$pdo = get_db();
$user = current_user();
$order = BookingRepository::findBookingForCheckout($pdo, $maDon);

if (!$order || (($order['MaKH'] !== ($user['MaKH'] ?? '')) && !is_admin())) {
    set_flash('warning', 'Không tìm thấy đơn đặt tour hợp lệ.');
    redirect('my-bookings.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    $method = trim((string)($_POST['hinh_thuc'] ?? 'Chuyển khoản VietQR'));
    $allowedMethods = ['Chuyển khoản VietQR', 'Ví MoMo', 'Thẻ quốc tế / PayPal', 'Tiền mặt'];
    if (!in_array($method, $allowedMethods, true)) {
        $method = 'Chuyển khoản VietQR';
    }

    if ($order['TrangThai'] === 'Đã hủy') {
        set_flash('warning', 'Đơn đặt tour đã bị hủy, không thể thanh toán.');
        redirect('my-bookings.php');
    }

    if ($method === 'Tiền mặt') {
        $updHD = $pdo->prepare('UPDATE HOA_DON SET HinhThucThanhToan = ? WHERE MaHoaDon = ?');
        $updHD->execute([$method, $order['MaHoaDon']]);
        audit_log('PAYMENT_CASH_SELECTED', (string)$order['MaHoaDon'], "Chọn thanh toán tiền mặt cho đơn {$maDon}");
        set_flash('info', "Đã ghi nhận hình thức thanh toán tiền mặt tại văn phòng cho đơn {$maDon}.");
        redirect('invoice.php?madon=' . urlencode($maDon));
    }

    // Tạo phiên xác thực cổng thanh toán với chữ ký HMAC-SHA256 trước khi ghi nhận đã thanh toán
    $refPrefix = match ($method) {
        'Ví MoMo' => 'MOMO',
        'Thẻ quốc tế / PayPal' => 'INTL',
        default => 'VQR',
    };
    $gatewayRef = 'KRT-' . $refPrefix . '-' . date('YmdHis') . '-' . strtoupper(bin2hex(random_bytes(2)));
    $amount = (float)$order['TongTien'];
    $sig = payment_signature((string)$order['MaHoaDon'], $amount, $gatewayRef, 'INIT');

    audit_log('PAYMENT_GATEWAY_INIT', (string)$order['MaHoaDon'], "Khởi tạo giao dịch {$gatewayRef} qua {$method}");
    redirect('payment-callback.php?' . http_build_query([
        'madon' => $maDon,
        'hd' => (string)$order['MaHoaDon'],
        'method' => $method,
        'ref' => $gatewayRef,
        'sig' => $sig,
    ]));
}

$isPaid = ($order['TrangThaiThanhToan'] === 'Đã thanh toán');
$hash = md5($maDon . $order['MaHoaDon']);

$pageTitle = 'Thanh toán trực tuyến - ' . $maDon;
$activePage = 'bookings';
require_once __DIR__ . '/includes/header.php';
?>

<div class="container my-5">
    <div class="row justify-content-center">
        <div class="col-lg-9">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <div>
                    <h1 class="h3 fw-bold mb-1">Thanh toán đơn đặt tour</h1>
                    <p class="small text-secondary mb-0">Mã đơn: <strong><?= e($order['MaDon']) ?></strong> | Mã hóa đơn: <strong><?= e($order['MaHoaDon']) ?></strong></p>
                </div>
                <a href="<?= e(url('invoice.php?madon=' . urlencode($maDon))) ?>" class="btn btn-outline-secondary btn-sm rounded-pill px-3">
                    Xem hóa đơn
                </a>
            </div>

            <?php if ($isPaid): ?>
                <div class="alert alert-success rounded-4 p-4">
                    <h5 class="fw-bold mb-1"><i class="bi bi-check-circle-fill me-2"></i>Đơn đặt tour này đã được thanh toán</h5>
                    <p class="small mb-3">Phương thức: <?= e($order['HinhThucThanhToan']) ?> | Ngày thanh toán: <?= e(format_date($order['NgayThanhToan'])) ?></p>
                    <a href="<?= e(url('invoice.php?madon=' . urlencode($maDon))) ?>" class="btn btn-success btn-sm rounded-pill px-4">Xem &amp; in hóa đơn</a>
                </div>
            <?php else: ?>
                <div class="row g-4">
                    <div class="col-md-7">
                        <div class="card border-0 shadow-sm rounded-4 p-4 bg-white">
                            <h5 class="fw-bold mb-3">Chọn phương thức thanh toán</h5>
                            <form method="post">
                                <?= csrf_field() ?>
                                <input type="hidden" name="ma_don" value="<?= e($order['MaDon']) ?>">

                                <div class="d-grid gap-3 mb-4">
                                    <label class="payment-option">
                                        <div class="d-flex align-items-center gap-3">
                                            <input class="form-check-input mt-0" type="radio" name="hinh_thuc" value="Chuyển khoản VietQR" checked>
                                            <div>
                                                <div class="fw-bold">Chuyển khoản ngân hàng (VietQR)</div>
                                                <div class="small text-secondary">Quét mã QR hoặc chuyển khoản trực tiếp theo mã đơn hàng</div>
                                            </div>
                                        </div>
                                    </label>

                                    <label class="payment-option">
                                        <div class="d-flex align-items-center gap-3">
                                            <input class="form-check-input mt-0" type="radio" name="hinh_thuc" value="Ví MoMo">
                                            <div>
                                                <div class="fw-bold text-danger">Ví điện tử MoMo</div>
                                                <div class="small text-secondary">Thanh toán nhanh qua ứng dụng ví MoMo</div>
                                            </div>
                                        </div>
                                    </label>

                                    <label class="payment-option">
                                        <div class="d-flex align-items-center gap-3">
                                            <input class="form-check-input mt-0" type="radio" name="hinh_thuc" value="Thẻ quốc tế / PayPal">
                                            <div>
                                                <div class="fw-bold text-primary">Thẻ quốc tế / PayPal</div>
                                                <div class="small text-secondary">Visa, Mastercard hoặc cổng thanh toán PayPal</div>
                                            </div>
                                        </div>
                                    </label>

                                    <label class="payment-option">
                                        <div class="d-flex align-items-center gap-3">
                                            <input class="form-check-input mt-0" type="radio" name="hinh_thuc" value="Tiền mặt">
                                            <div>
                                                <div class="fw-bold">Thanh toán tiền mặt tại văn phòng</div>
                                                <div class="small text-secondary">Giữ chỗ và thanh toán trực tiếp tại quầy giao dịch Cần Thơ</div>
                                            </div>
                                        </div>
                                    </label>
                                </div>

                                <div class="border rounded-3 p-3 bg-light mb-4">
                                    <div class="row align-items-center g-3">
                                        <div class="col-4 text-center">
                                            <svg viewBox="0 0 100 100" class="img-fluid bg-white p-2 border rounded" style="max-width: 110px;">
                                                <rect x="4" y="4" width="24" height="24" fill="#0f4c5c"/>
                                                <rect x="9" y="9" width="14" height="14" fill="#fff"/>
                                                <rect x="13" y="13" width="6" height="6" fill="#0f4c5c"/>
                                                <rect x="72" y="4" width="24" height="24" fill="#0f4c5c"/>
                                                <rect x="77" y="9" width="14" height="14" fill="#fff"/>
                                                <rect x="81" y="13" width="6" height="6" fill="#0f4c5c"/>
                                                <rect x="4" y="72" width="24" height="24" fill="#0f4c5c"/>
                                                <rect x="9" y="77" width="14" height="14" fill="#fff"/>
                                                <rect x="13" y="81" width="6" height="6" fill="#0f4c5c"/>
                                                <?php for ($i = 0; $i < 24; $i++): ?>
                                                    <?php if (hexdec($hash[$i % 32]) % 2 === 0): ?>
                                                        <rect x="<?= 34 + ($i % 6) * 6 ?>" y="<?= 34 + intdiv($i, 6) * 8 ?>" width="4" height="6" fill="#111827"/>
                                                    <?php endif; ?>
                                                <?php endfor; ?>
                                            </svg>
                                        </div>
                                        <div class="col-8 small">
                                            <div class="fw-bold mb-1">Thông tin nhận thanh toán</div>
                                            <div>Ngân hàng: Vietcombank CN Cần Thơ</div>
                                            <div>Số tài khoản: <strong>1018899999</strong></div>
                                            <div>Chủ tài khoản: <strong>KAKAROT TRAVAL</strong></div>
                                            <div>Nội dung: <strong class="text-danger"><?= e($order['MaDon']) ?></strong></div>
                                        </div>
                                    </div>
                                </div>

                                <button type="submit" class="btn btn-accent btn-lg w-100 rounded-pill fw-semibold">
                                    Xác nhận thanh toán <?= e(format_vnd($order['TongTien'])) ?>
                                </button>
                            </form>
                        </div>
                    </div>

                    <div class="col-md-5">
                        <div class="card border-0 shadow-sm rounded-4 p-4 bg-white">
                            <h6 class="fw-bold mb-3">Tóm tắt đơn đặt</h6>
                            <div class="small d-grid gap-2 mb-3">
                                <div><strong>Tour:</strong> <?= e($order['TenTour']) ?></div>
                                <div><strong>Khởi hành:</strong> <?= e(format_date($order['NgayKhoiHanh'])) ?></div>
                                <div><strong>Số lượng khách:</strong> <?= (int)$order['SoNguoi'] ?> người</div>
                                <div><strong>Đơn giá:</strong> <?= e(format_vnd($order['GiaTour'])) ?>/khách</div>
                            </div>
                            <div class="border-top pt-3 small">
                                <div class="d-flex justify-content-between mb-1">
                                    <span>Tiền tour gốc:</span>
                                    <span><?= e(format_vnd((float)$order['GiaTour'] * (int)$order['SoNguoi'])) ?></span>
                                </div>
                                <div class="d-flex justify-content-between mb-2">
                                    <span>Thuế VAT (10%):</span>
                                    <span><?= e(format_vnd($order['Thue'])) ?></span>
                                </div>
                                <div class="d-flex justify-content-between border-top pt-2 fs-5">
                                    <span class="fw-bold">Tổng cộng:</span>
                                    <strong class="price-text"><?= e(format_vnd($order['TongTien'])) ?></strong>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
