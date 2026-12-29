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
    set_flash('warning', 'Không tìm thấy đơn đặt tour cần xác thực thanh toán.');
    redirect('my-bookings.php');
}

if ($order['TrangThai'] === 'Đã hủy') {
    set_flash('warning', 'Đơn đặt tour đã bị hủy.');
    redirect('my-bookings.php');
}

if ($order['TrangThaiThanhToan'] === 'Đã thanh toán') {
    set_flash('info', "Hóa đơn {$order['MaHoaDon']} đã hoàn tất thanh toán trước đó.");
    redirect('invoice.php?madon=' . urlencode($maDon));
}

$maHD = (string)$order['MaHoaDon'];
$amount = (float)$order['TongTien'];
$method = trim((string)($_GET['method'] ?? $_POST['method'] ?? 'Chuyển khoản VietQR'));
$ref = trim((string)($_GET['ref'] ?? $_POST['ref'] ?? ''));
$sig = trim((string)($_GET['sig'] ?? $_POST['sig'] ?? ''));

$expectedInitSig = payment_signature($maHD, $amount, $ref, 'INIT');
if ($ref === '' || !hash_equals($expectedInitSig, $sig)) {
    audit_log('PAYMENT_SIGNATURE_INVALID', $maHD, "Từ chối callback thanh toán sai chữ ký HMAC cho đơn {$maDon}");
    http_response_code(403);
    $pageTitle = 'Lỗi xác thực thanh toán';
    $activePage = 'bookings';
    require_once __DIR__ . '/includes/header.php';
    echo '<div class="container my-5"><div class="alert alert-danger rounded-4 p-4"><strong>403 - Từ chối xác thực:</strong> Chữ ký giao dịch HMAC-SHA256 không hợp lệ. <div class="mt-3"><a href="' . e(url('checkout.php?madon=' . urlencode($maDon))) . '" class="btn btn-outline-danger btn-sm rounded-pill">Quay lại thanh toán</a></div></div></div>';
    require_once __DIR__ . '/includes/footer.php';
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $gatewayResult = trim((string)($_POST['gateway_result'] ?? 'CANCEL'));
    $callbackSig = trim((string)($_POST['callback_sig'] ?? ''));
    $expectedPaidSig = payment_signature($maHD, $amount, $ref, 'PAID');

    if ($gatewayResult === 'PAID') {
        if (!hash_equals($expectedPaidSig, $callbackSig)) {
            audit_log('PAYMENT_CALLBACK_FORGED', $maHD, "Phát hiện giả mạo trạng thái callback cho {$ref}");
            http_response_code(403);
            die('Chữ ký xác nhận giao dịch không hợp lệ.');
        }

        try {
            BookingRepository::markInvoicePaid($pdo, $maHD, $maDon, $method, $ref);
            set_flash('success', "Cổng thanh toán xác nhận thành công giao dịch {$ref} cho hóa đơn {$maHD}.");
            redirect('invoice.php?madon=' . urlencode($maDon));
        } catch (PDOException $ex) {
            set_flash('danger', friendly_db_error($ex));
            redirect('checkout.php?madon=' . urlencode($maDon));
        }
    }

    audit_log('PAYMENT_GATEWAY_CANCEL', $maHD, "Người dùng hủy giao dịch {$ref} tại cổng thanh toán");
    set_flash('warning', "Giao dịch {$ref} chưa hoàn tất. Bạn có thể chọn lại phương thức thanh toán khác.");
    redirect('checkout.php?madon=' . urlencode($maDon));
}

$paidSig = payment_signature($maHD, $amount, $ref, 'PAID');

$pageTitle = 'Cổng xác thực thanh toán - ' . $ref;
$activePage = 'bookings';
require_once __DIR__ . '/includes/header.php';
?>

<div class="container my-5">
    <div class="row justify-content-center">
        <div class="col-lg-7">
            <div class="card border-0 shadow-sm rounded-4 overflow-hidden bg-white">
                <div class="p-4 bg-dark text-white d-flex justify-content-between align-items-center">
                    <div>
                        <span class="badge bg-success-subtle text-success mb-1"><i class="bi bi-shield-check me-1"></i>HMAC-SHA256 Verified</span>
                        <h4 class="fw-bold mb-0">Cổng thanh toán mô phỏng</h4>
                        <div class="small text-white-50">Mã giao dịch đối soát: <?= e($ref) ?></div>
                    </div>
                    <div class="text-end">
                        <div class="small text-white-50">Số tiền thanh toán</div>
                        <div class="fs-4 fw-bold text-warning"><?= e(format_vnd($amount)) ?></div>
                    </div>
                </div>

                <div class="p-4">
                    <div class="row g-3 small mb-4">
                        <div class="col-sm-6">
                            <div class="p-3 bg-light rounded-3 h-100">
                                <div class="text-secondary mb-1">Đơn đặt tour</div>
                                <div class="fw-bold"><?= e($maDon) ?> - <?= e($order['TenTour']) ?></div>
                                <div class="text-muted mt-1">Hóa đơn: <?= e($maHD) ?></div>
                            </div>
                        </div>
                        <div class="col-sm-6">
                            <div class="p-3 bg-light rounded-3 h-100">
                                <div class="text-secondary mb-1">Kênh thanh toán</div>
                                <div class="fw-bold"><?= e($method) ?></div>
                                <div class="text-muted mt-1">Trạng thái: Đang chờ xác thực callback</div>
                            </div>
                        </div>
                    </div>

                    <div class="alert alert-info small mb-4">
                        <i class="bi bi-lock-fill me-1"></i>
                        Chữ ký giao dịch hợp lệ (<code><?= e(substr($paidSig, 0, 18)) ?>...</code>). Sau khi cổng thanh toán phản hồi thành công, hệ thống sẽ tự động cập nhật hóa đơn sang <strong>Đã thanh toán</strong> và xác nhận đơn đặt tour.
                    </div>

                    <form method="post" class="d-flex flex-wrap gap-2 justify-content-between">
                        <?= csrf_field() ?>
                        <input type="hidden" name="ma_don" value="<?= e($maDon) ?>">
                        <input type="hidden" name="method" value="<?= e($method) ?>">
                        <input type="hidden" name="ref" value="<?= e($ref) ?>">
                        <input type="hidden" name="sig" value="<?= e($sig) ?>">
                        <input type="hidden" name="callback_sig" value="<?= e($paidSig) ?>">

                        <button type="submit" name="gateway_result" value="CANCEL" class="btn btn-outline-danger rounded-pill px-4">
                            <i class="bi bi-x-circle me-1"></i>Hủy giao dịch
                        </button>
                        <button type="submit" name="gateway_result" value="PAID" class="btn btn-success rounded-pill px-4 fw-semibold">
                            <i class="bi bi-check-circle me-1"></i>Xác nhận thanh toán thành công
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
