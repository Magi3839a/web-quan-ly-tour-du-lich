<?php
declare(strict_types=1);

require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/helpers.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/pagination.php';
require_once __DIR__ . '/includes/tour_card.php';

use App\Repositories\TourRepository;

$pdo = get_db();

$keyword = trim((string)($_GET['keyword'] ?? ''));
$province = trim((string)($_GET['province'] ?? ''));
$duration = trim((string)($_GET['duration'] ?? ''));
$maxPrice = trim((string)($_GET['max_price'] ?? ''));
$sort = trim((string)($_GET['sort'] ?? 'date_asc'));
$page = max(1, (int)($_GET['page'] ?? 1));

$filters = [
    'keyword' => $keyword,
    'province' => $province,
    'duration' => $duration,
    'max_price' => $maxPrice,
    'sort' => $sort,
];

$provinces = TourRepository::listProvinces($pdo);
$totalTours = TourRepository::countActiveTours($pdo, $filters);
$pagination = build_pagination($totalTours, $page, 6);
$tours = TourRepository::searchActiveTours($pdo, $filters, $pagination['perPage'], $pagination['offset']);

$pageTitle = 'Danh sách tour du lịch';
$activePage = 'tours';
require_once __DIR__ . '/includes/header.php';
?>

<div class="container my-4">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
        <div>
            <h1 class="h3 fw-bold mb-1">Danh sách tour du lịch</h1>
            <p class="text-secondary small mb-0">Tìm thấy <?= (int)$totalTours ?> chương trình tour phù hợp.</p>
        </div>
        <a href="<?= e(url('tours.php')) ?>" class="btn btn-outline-secondary btn-sm rounded-pill">Đặt lại bộ lọc</a>
    </div>

    <div class="card border-0 shadow-sm rounded-4 p-3 mb-4 bg-white">
        <form method="get" class="row g-2 align-items-end">
            <div class="col-md-3">
                <label class="form-label small fw-semibold mb-1">Tìm kiếm</label>
                <input type="text" name="keyword" value="<?= e($keyword) ?>" class="form-control" placeholder="Tên tour, địa danh...">
            </div>
            <div class="col-md-2">
                <label class="form-label small fw-semibold mb-1">Tỉnh / Thành</label>
                <select name="province" class="form-select">
                    <option value="">Tất cả</option>
                    <?php foreach ($provinces as $prov): ?>
                        <option value="<?= e($prov) ?>" <?= $province === $prov ? 'selected' : '' ?>><?= e($prov) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label small fw-semibold mb-1">Thời lượng</label>
                <select name="duration" class="form-select">
                    <option value="">Tất cả</option>
                    <option value="short" <?= $duration === 'short' ? 'selected' : '' ?>>1 - 2 ngày</option>
                    <option value="medium" <?= $duration === 'medium' ? 'selected' : '' ?>>3 - 4 ngày</option>
                    <option value="long" <?= $duration === 'long' ? 'selected' : '' ?>>Từ 5 ngày</option>
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label small fw-semibold mb-1">Giá tối đa</label>
                <select name="max_price" class="form-select">
                    <option value="">Tất cả</option>
                    <option value="2000000" <?= $maxPrice === '2000000' ? 'selected' : '' ?>>Dưới 2 triệu</option>
                    <option value="3500000" <?= $maxPrice === '3500000' ? 'selected' : '' ?>>Dưới 3,5 triệu</option>
                    <option value="5000000" <?= $maxPrice === '5000000' ? 'selected' : '' ?>>Dưới 5 triệu</option>
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label small fw-semibold mb-1">Sắp xếp</label>
                <select name="sort" class="form-select">
                    <option value="date_asc" <?= $sort === 'date_asc' ? 'selected' : '' ?>>Khởi hành sớm nhất</option>
                    <option value="price_asc" <?= $sort === 'price_asc' ? 'selected' : '' ?>>Giá thấp đến cao</option>
                    <option value="price_desc" <?= $sort === 'price_desc' ? 'selected' : '' ?>>Giá cao đến thấp</option>
                    <option value="rating_desc" <?= $sort === 'rating_desc' ? 'selected' : '' ?>>Đánh giá cao nhất</option>
                </select>
            </div>
            <div class="col-md-1 d-grid">
                <button type="submit" class="btn btn-brand fw-semibold"><i class="bi bi-funnel"></i></button>
            </div>
        </form>
    </div>

    <?php if (empty($tours)): ?>
        <div class="card border-0 shadow-sm rounded-4 p-5 text-center bg-white">
            <i class="bi bi-search fs-1 text-secondary mb-3"></i>
            <h5>Không có tour phù hợp điều kiện lọc</h5>
            <p class="text-secondary small">Bạn hãy thử thay đổi tỉnh thành hoặc nới rộng mức giá tìm kiếm.</p>
            <div>
                <a href="<?= e(url('tours.php')) ?>" class="btn btn-brand rounded-pill px-4">Xem toàn bộ tour</a>
            </div>
        </div>
    <?php else: ?>
        <div class="row g-4">
            <?php foreach ($tours as $tour): ?>
                <?php render_tour_card($tour, false); ?>
            <?php endforeach; ?>
        </div>
        <?= render_pagination($pagination, $_GET) ?>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
