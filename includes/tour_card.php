<?php
declare(strict_types=1);

function render_tour_card(array $tour, bool $showReason = false): void
{
    $img = !empty($tour['AnhDaiDien']) ? $tour['AnhDaiDien'] : 'assets/images/tours/phuquoc.jpg';
    $remaining = max(0, (int)$tour['SoLuongToiDa'] - (int)($tour['DaDat'] ?? 0));
    $rating = isset($tour['DiemTB']) ? number_format((float)$tour['DiemTB'], 1) : '5.0';
    $reviewCount = (int)($tour['SoDanhGia'] ?? 0);
?>
<div class="col-md-6 col-lg-4">
    <div class="card tour-card h-100">
        <div class="tour-thumb">
            <a href="<?= e(url('tour-detail.php?id=' . urlencode($tour['MaTour']))) ?>">
                <img src="<?= e(url($img)) ?>" alt="<?= e($tour['TenTour']) ?>">
            </a>
            <?php if ($showReason && !empty($tour['GoiY'])): ?>
                <span class="tour-recommend-badge">
                    <i class="bi bi-bookmark-check me-1"></i><?= e($tour['GoiY']) ?>
                </span>
            <?php endif; ?>
            <span class="tour-duration-badge">
                <i class="bi bi-clock me-1"></i><?= (int)$tour['SoNgay'] ?> ngày <?= (int)$tour['SoDem'] ?> đêm
            </span>
        </div>
        <div class="card-body d-flex flex-column p-3">
            <div class="d-flex justify-content-between align-items-center small text-secondary mb-2">
                <span>
                    <i class="bi bi-calendar-event me-1 text-primary"></i>
                    <?= $tour['NgayKhoiHanh'] ? e(format_date($tour['NgayKhoiHanh'])) : 'Khởi hành linh hoạt' ?>
                </span>
                <span class="text-warning fw-semibold">
                    <i class="bi bi-star-fill me-1"></i><?= e($rating) ?>
                    <span class="text-muted fw-normal">(<?= $reviewCount ?>)</span>
                </span>
            </div>

            <h6 class="card-title fw-bold mb-2">
                <a href="<?= e(url('tour-detail.php?id=' . urlencode($tour['MaTour']))) ?>" class="text-decoration-none text-dark">
                    <?= e($tour['TenTour']) ?>
                </a>
            </h6>

            <?php if (!empty($tour['DanhSachTinh'])): ?>
                <p class="small text-secondary mb-2">
                    <i class="bi bi-geo-alt me-1 text-danger"></i><?= e($tour['DanhSachTinh']) ?>
                </p>
            <?php endif; ?>

            <p class="small text-muted mb-3 flex-grow-1" style="display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden;">
                <?= e($tour['MoTa']) ?>
            </p>

            <div class="d-flex justify-content-between align-items-end pt-2 border-top">
                <div>
                    <div class="small text-secondary">
                        <?php if ($remaining > 0): ?>
                            <span class="text-success fw-medium">Còn <?= $remaining ?> chỗ</span>
                        <?php else: ?>
                            <span class="text-danger fw-medium">Hết chỗ</span>
                        <?php endif; ?>
                    </div>
                    <div class="price-text fs-5"><?= e(format_vnd($tour['GiaTour'])) ?></div>
                </div>
                <div class="d-flex gap-1">
                    <a href="<?= e(url('tour-detail.php?id=' . urlencode($tour['MaTour']))) ?>" class="btn btn-outline-secondary btn-sm rounded-pill px-3">
                        Chi tiết
                    </a>
                    <?php if ($remaining > 0 && $tour['TrangThai'] === 'Đang mở bán'): ?>
                        <a href="<?= e(url('booking.php?id=' . urlencode($tour['MaTour']))) ?>" class="btn btn-brand btn-sm rounded-pill px-3">
                            Đặt tour
                        </a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>
<?php
}
