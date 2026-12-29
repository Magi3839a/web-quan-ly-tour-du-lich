<?php
declare(strict_types=1);

require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/helpers.php';
require_once __DIR__ . '/includes/auth.php';

use App\Repositories\BookingRepository;
use App\Repositories\TourRepository;

$maTour = trim((string)($_GET['id'] ?? $_POST['ma_tour'] ?? ''));
$guestsDefault = max(1, (int)($_GET['guests'] ?? 1));

require_customer_account('booking.php?id=' . urlencode($maTour) . '&guests=' . $guestsDefault);

$pdo = get_db();
$user = current_user();
$tour = TourRepository::findPublicTour($pdo, $maTour);

if (!$tour) {
    set_flash('warning', 'Không tìm thấy tour cần đặt.');
    redirect('tours.php');
}

$remaining = get_tour_remaining_seats($pdo, $maTour);
$errorMsg = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    $soNguoi = max(1, (int)($_POST['so_nguoi'] ?? 1));
    $hoTen = trim((string)($_POST['ho_ten'] ?? $user['HoTen']));
    $sdt = trim((string)($_POST['so_dien_thoai'] ?? $user['SoDienThoai']));
    $diaChi = trim((string)($_POST['dia_chi'] ?? $user['DiaChi']));

    if ($hoTen === '' || $sdt === '') {
        $errorMsg = 'Vui lòng điền đầy đủ họ tên và số điện thoại liên hệ.';
    } else {
        try {
            $created = BookingRepository::createBookingWithInvoice(
                $pdo,
                (string)$user['MaKH'],
                $maTour,
                $soNguoi,
                $hoTen,
                $sdt,
                $diaChi
            );
            refresh_user_session($pdo, (string)$user['MaKH'], 'customer');
            $maDon = $created['MaDon'];
            set_flash('success', "Đã tạo đơn đặt tour {$maDon}. Vui lòng chọn phương thức thanh toán.");
            redirect('checkout.php?madon=' . urlencode($maDon));
        } catch (RuntimeException $ex) {
            $errorMsg = $ex->getMessage();
        } catch (PDOException $ex) {
            $errorMsg = friendly_db_error($ex);
        }
    }
}

$guestsDefault = min(max(1, $remaining), $guestsDefault);
$pageTitle = 'Đặt tour';
$activePage = 'tours';
require_once __DIR__ . '/includes/header.php';
?>

<div class="container my-5">
    <div class="row justify-content-center">
        <div class="col-lg-9">
            <h1 class="h3 fw-bold mb-4">Xác nhận thông tin đặt tour</h1>

            <?php if ($errorMsg !== ''): ?>
                <div class="alert alert-danger"><?= e($errorMsg) ?></div>
            <?php endif; ?>

            <div class="row g-4">
                <div class="col-md-7">
                    <div class="card border-0 shadow-sm rounded-4 p-4 bg-white">
                        <form method="post">
                            <?= csrf_field() ?>
                            <input type="hidden" name="ma_tour" value="<?= e($tour['MaTour']) ?>">

                            <h6 class="fw-bold mb-3">Thông tin người đặt</h6>
                            <div class="mb-3">
                                <label class="form-label small fw-semibold">Họ và tên</label>
                                <input type="text" name="ho_ten" value="<?= e($user['HoTen']) ?>" class="form-control" required>
                            </div>
                            <div class="row g-3 mb-3">
                                <div class="col-sm-6">
                                    <label class="form-label small fw-semibold">Số điện thoại</label>
                                    <input type="text" name="so_dien_thoai" value="<?= e($user['SoDienThoai']) ?>" class="form-control" required>
                                </div>
                                <div class="col-sm-6">
                                    <label class="form-label small fw-semibold">Email</label>
                                    <input type="email" value="<?= e($user['Email']) ?>" class="form-control bg-light" readonly>
                                </div>
                            </div>
                            <div class="mb-4">
                                <label class="form-label small fw-semibold">Địa chỉ liên hệ</label>
                                <input type="text" name="dia_chi" value="<?= e($user['DiaChi']) ?>" class="form-control">
                            </div>

                            <h6 class="fw-bold mb-3">Số lượng hành khách</h6>
                            <div class="mb-4">
                                <div class="input-group" style="max-width: 220px;">
                                    <button type="button" id="btnGuestMinus" class="btn btn-outline-secondary">-</button>
                                    <input type="number" name="so_nguoi" id="bookingGuestCount" class="form-control text-center fw-bold"
                                           value="<?= $guestsDefault ?>" min="1" max="<?= max(1, $remaining) ?>" required>
                                    <button type="button" id="btnGuestPlus" class="btn btn-outline-secondary">+</button>
                                </div>
                                <div class="form-text">Số chỗ còn nhận: <?= $remaining ?> khách.</div>
                            </div>

                            <div class="d-flex justify-content-between pt-2">
                                <a href="<?= e(url('tour-detail.php?id=' . urlencode($tour['MaTour']))) ?>" class="btn btn-outline-secondary rounded-pill px-4">Quay lại</a>
                                <?php if ($remaining > 0): ?>
                                    <button type="submit" class="btn btn-accent rounded-pill px-4 fw-semibold">Tiếp tục thanh toán</button>
                                <?php endif; ?>
                            </div>
                        </form>
                    </div>
                </div>

                <div class="col-md-5">
                    <div class="card border-0 shadow-sm rounded-4 overflow-hidden bg-white">
                        <img src="<?= e(url($tour['AnhDaiDien'] ?: 'assets/images/tours/phuquoc.jpg')) ?>" alt="<?= e($tour['TenTour']) ?>" style="height: 180px; object-fit: cover;">
                        <div class="p-4">
                            <h6 class="fw-bold mb-2"><?= e($tour['TenTour']) ?></h6>
                            <div class="small text-secondary mb-3">
                                <div><i class="bi bi-calendar me-1"></i>Khởi hành: <?= e(format_date($tour['NgayKhoiHanh'])) ?></div>
                                <div><i class="bi bi-clock me-1"></i>Thời lượng: <?= (int)$tour['SoNgay'] ?> ngày <?= (int)$tour['SoDem'] ?> đêm</div>
                            </div>
                            <div class="border-top pt-3 small">
                                <div class="d-flex justify-content-between mb-1">
                                    <span>Đơn giá vé:</span>
                                    <strong id="bookingUnitPrice" data-price="<?= (float)$tour['GiaTour'] ?>"><?= e(format_vnd($tour['GiaTour'])) ?></strong>
                                </div>
                                <div class="d-flex justify-content-between mb-1">
                                    <span>Tạm tính:</span>
                                    <strong id="bookingSubtotal"><?= e(format_vnd((float)$tour['GiaTour'] * $guestsDefault)) ?></strong>
                                </div>
                                <div class="d-flex justify-content-between mb-2">
                                    <span>Thuế VAT (10%):</span>
                                    <strong id="bookingVat"><?= e(format_vnd((float)$tour['GiaTour'] * $guestsDefault * 0.1)) ?></strong>
                                </div>
                                <div class="d-flex justify-content-between border-top pt-2 fs-6">
                                    <span class="fw-bold">Tổng thanh toán:</span>
                                    <strong class="price-text" id="bookingTotal"><?= e(format_vnd((float)$tour['GiaTour'] * $guestsDefault * 1.1)) ?></strong>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
