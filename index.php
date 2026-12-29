<?php
declare(strict_types=1);

require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/helpers.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/recommender.php';
require_once __DIR__ . '/includes/tour_card.php';

use App\Repositories\TourRepository;

$pdo = get_db();

$provinces = TourRepository::listProvinces($pdo);

$recommendedTours = get_recommended_tours($pdo, current_user()['MaKH'] ?? null, null, 3);

$tours = TourRepository::listFeaturedTours($pdo, 6);

$destinations = $pdo->query("
    SELECT dd.TinhThanh, COUNT(DISTINCT tq.MaTour) AS SoTour, GROUP_CONCAT(DISTINCT dd.TenDiaDiem SEPARATOR ', ') AS CacDiem
    FROM DIA_DIEM dd
    LEFT JOIN THAM_QUAN tq ON dd.MaDiaDiem = tq.MaDiaDiem
    GROUP BY dd.TinhThanh
    ORDER BY SoTour DESC, dd.TinhThanh ASC
    LIMIT 8
")->fetchAll();

$reviews = $pdo->query("
    SELECT dg.*, kh.HoTen, t.TenTour
    FROM DANH_GIA dg
    JOIN KHACH_HANG kh ON dg.MaKH = kh.MaKH
    JOIN TOUR t ON dg.MaTour = t.MaTour
    ORDER BY dg.NgayDanhGia DESC
    LIMIT 3
")->fetchAll();

$pageTitle = 'Trang chủ';
$activePage = 'home';
require_once __DIR__ . '/includes/header.php';
?>

<section class="hero-section" style="background-image: url('<?= e(url('assets/images/hero-vietnam.jpg')) ?>');">
    <div class="hero-overlay"></div>
    <div class="container hero-content">
        <div class="row justify-content-center text-center mb-4">
            <div class="col-lg-9">
                <h1 class="display-5 fw-bold mb-3 hero-title">Trải nghiệm hành trình trọn vẹn khắp Việt Nam</h1>
                <p class="lead text-white mb-0 hero-subtitle">
                    Lịch trình tham quan rõ ràng, khách sạn tiêu chuẩn, thực đơn địa phương chọn lọc và đặt vé trực tuyến nhanh chóng.
                </p>
            </div>
        </div>

        <div class="search-panel p-3 p-md-4 mx-auto" style="max-width: 960px;">
            <form method="get" action="<?= e(url('tours.php')) ?>" class="row g-2 align-items-end">
                <div class="col-md-4">
                    <label class="form-label small fw-semibold text-secondary mb-1">Từ khóa hoặc tên tour</label>
                    <input type="text" name="keyword" class="form-control" placeholder="Phú Quốc, Đà Lạt, Cái Răng...">
                </div>
                <div class="col-md-3">
                    <label class="form-label small fw-semibold text-secondary mb-1">Điểm đến</label>
                    <select name="province" class="form-select">
                        <option value="">Tất cả địa điểm</option>
                        <?php foreach ($provinces as $prov): ?>
                            <option value="<?= e($prov) ?>"><?= e($prov) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label small fw-semibold text-secondary mb-1">Ngân sách tối đa</label>
                    <select name="max_price" class="form-select">
                        <option value="">Không giới hạn</option>
                        <option value="2000000">Dưới 2.000.000 đ</option>
                        <option value="3500000">Dưới 3.500.000 đ</option>
                        <option value="5000000">Dưới 5.000.000 đ</option>
                    </select>
                </div>
                <div class="col-md-2 d-grid">
                    <button type="submit" class="btn btn-accent fw-semibold">
                        <i class="bi bi-search me-1"></i>Tìm tour
                    </button>
                </div>
            </form>
        </div>
    </div>
</section>

<?php if (!empty($recommendedTours)): ?>
<section class="container mt-5">
    <div class="d-flex flex-wrap justify-content-between align-items-end gap-2 mb-4">
        <div class="section-heading">
            <span class="text-uppercase small fw-bold text-secondary">Đề xuất phù hợp</span>
            <h2 class="h4 fw-bold mb-0">Gợi ý hành trình dành cho bạn</h2>
        </div>
        <a href="<?= e(url('tours.php')) ?>" class="btn btn-outline-secondary btn-sm rounded-pill px-3">
            Xem tất cả tour <i class="bi bi-arrow-right ms-1"></i>
        </a>
    </div>
    <div class="row g-4">
        <?php foreach ($recommendedTours as $tour): ?>
            <?php render_tour_card($tour, true); ?>
        <?php endforeach; ?>
    </div>
</section>
<?php endif; ?>

<section class="container mt-5">
    <div class="d-flex flex-wrap justify-content-between align-items-end gap-2 mb-4">
        <div class="section-heading">
            <span class="text-uppercase small fw-bold text-secondary">Lịch khởi hành mới nhất</span>
            <h2 class="h4 fw-bold mb-0">Các tour du lịch đang mở bán</h2>
        </div>
        <a href="<?= e(url('tours.php')) ?>" class="btn btn-brand btn-sm rounded-pill px-3">
            Khám phá thêm
        </a>
    </div>
    <div class="row g-4">
        <?php foreach ($tours as $tour): ?>
            <?php render_tour_card($tour, false); ?>
        <?php endforeach; ?>
    </div>
</section>

<section class="bg-white border-top border-bottom py-5 mt-5">
    <div class="container">
        <div class="section-heading mb-4">
            <span class="text-uppercase small fw-bold text-secondary">Điểm đến nổi bật</span>
            <h2 class="h4 fw-bold mb-0">Khám phá theo tỉnh thành</h2>
        </div>
        <div class="row g-3">
            <?php foreach ($destinations as $dest): ?>
                <div class="col-6 col-md-4 col-lg-3">
                    <a href="<?= e(url('tours.php?province=' . urlencode($dest['TinhThanh']))) ?>" class="text-decoration-none text-dark">
                        <div class="destination-chip p-3 h-100">
                            <div class="d-flex justify-content-between align-items-center mb-1">
                                <span class="fw-bold"><?= e($dest['TinhThanh']) ?></span>
                                <span class="badge text-bg-light border"><?= (int)$dest['SoTour'] ?> tour</span>
                            </div>
                            <div class="small text-muted text-truncate"><?= e($dest['CacDiem']) ?></div>
                        </div>
                    </a>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<?php if (!empty($reviews)): ?>
<section class="container mt-5">
    <div class="section-heading mb-4">
        <span class="text-uppercase small fw-bold text-secondary">Phản hồi thực tế</span>
        <h2 class="h4 fw-bold mb-0">Khách hàng nói về chuyến đi</h2>
    </div>
    <div class="row g-4">
        <?php foreach ($reviews as $rv): ?>
            <div class="col-md-4">
                <div class="card border-0 shadow-sm rounded-4 p-4 h-100 bg-white">
                    <div class="text-warning mb-2">
                        <?php for ($i = 1; $i <= 5; $i++): ?>
                            <i class="bi <?= $i <= (int)$rv['SoSao'] ? 'bi-star-fill' : 'bi-star' ?>"></i>
                        <?php endfor; ?>
                    </div>
                    <p class="small text-secondary flex-grow-1">"<?= e($rv['NoiDung']) ?>"</p>
                    <div class="border-top pt-3 mt-2">
                        <div class="fw-bold small"><?= e($rv['HoTen']) ?></div>
                        <div class="small text-muted text-truncate"><?= e($rv['TenTour']) ?></div>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
</section>
<?php endif; ?>

<section class="container mt-5">
    <div class="row g-4">
        <div class="col-md-4">
            <div class="p-4 bg-white border rounded-4 h-100">
                <i class="bi bi-calendar2-check fs-2 text-primary mb-3 d-block"></i>
                <h6 class="fw-bold">Lịch trình minh bạch từng ngày</h6>
                <p class="small text-secondary mb-0">Hiển thị đầy đủ giờ tham quan, phương tiện đưa đón, thực đơn từng bữa ăn và hạng phòng khách sạn.</p>
            </div>
        </div>
        <div class="col-md-4">
            <div class="p-4 bg-white border rounded-4 h-100">
                <i class="bi bi-person-badge fs-2 text-success mb-3 d-block"></i>
                <h6 class="fw-bold">Đội ngũ điều hành chuyên nghiệp</h6>
                <p class="small text-secondary mb-0">Mỗi đoàn đều được bố trí hướng dẫn viên có thẻ hành nghề, tài xế kinh nghiệm và xe du lịch đời mới.</p>
            </div>
        </div>
        <div class="col-md-4">
            <div class="p-4 bg-white border rounded-4 h-100">
                <i class="bi bi-credit-card fs-2 text-warning mb-3 d-block"></i>
                <h6 class="fw-bold">Thanh toán linh hoạt, rõ ràng</h6>
                <p class="small text-secondary mb-0">Hỗ trợ chuyển khoản VietQR, ví MoMo, thẻ thanh toán trực tuyến hoặc thanh toán trực tiếp tại văn phòng.</p>
            </div>
        </div>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
