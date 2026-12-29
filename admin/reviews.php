<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/pagination.php';
require_once __DIR__ . '/../includes/admin_layout.php';

use App\Repositories\CatalogRepository;

require_admin();
$pdo = get_db();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_id'])) {
    verify_csrf();
    $delId = trim((string)$_POST['delete_id']);
    $del = $pdo->prepare('DELETE FROM DANH_GIA WHERE MaDanhGia = ?');
    $del->execute([$delId]);
    audit_log('ADMIN_REVIEW_DELETE', $delId, 'Xóa đánh giá tour');
    set_flash('info', 'Đã xóa đánh giá.');
    redirect('admin/reviews.php');
}

$starFilter = (int)($_GET['stars'] ?? 0);
$page = max(1, (int)($_GET['page'] ?? 1));

$totalReviews = CatalogRepository::countReviews($pdo, $starFilter);
$pagination = build_pagination($totalReviews, $page, 12);
$reviews = CatalogRepository::listReviewsPaginated($pdo, $starFilter, $pagination['perPage'], $pagination['offset']);

render_admin_header('Quản lý Đánh giá khách hàng', 'reviews');
?>

<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <div class="btn-group btn-group-sm">
        <a href="<?= e(url('admin/reviews.php')) ?>" class="btn <?= $starFilter === 0 ? 'btn-dark' : 'btn-outline-secondary' ?>">Tất cả</a>
        <?php for ($s = 5; $s >= 1; $s--): ?>
            <a href="<?= e(url('admin/reviews.php?stars=' . $s)) ?>" class="btn <?= $starFilter === $s ? 'btn-dark' : 'btn-outline-secondary' ?>"><?= $s ?> ★</a>
        <?php endfor; ?>
    </div>
    <div class="small text-secondary">Tổng số: <strong><?= (int)$totalReviews ?></strong> đánh giá</div>
</div>

<div class="card border-0 shadow-sm rounded-4 overflow-hidden bg-white">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0 small">
            <thead class="table-light">
                <tr>
                    <th class="ps-3">Mã ĐG</th>
                    <th>Khách hàng</th>
                    <th>Tour</th>
                    <th>Số sao</th>
                    <th>Nội dung</th>
                    <th>Ngày gửi</th>
                    <th class="pe-3 text-end">Xóa</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($reviews)): ?>
                    <tr><td colspan="7" class="text-center text-muted py-4">Chưa có đánh giá phù hợp.</td></tr>
                <?php else: ?>
                    <?php foreach ($reviews as $r): ?>
                        <tr>
                            <td class="ps-3 fw-bold"><?= e($r['MaDanhGia']) ?></td>
                            <td class="fw-semibold"><?= e($r['HoTen']) ?></td>
                            <td><?= e($r['TenTour']) ?></td>
                            <td class="text-warning fw-bold"><?= (int)$r['SoSao'] ?> <i class="bi bi-star-fill"></i></td>
                            <td><?= e($r['NoiDung']) ?></td>
                            <td><?= e(format_date($r['NgayDanhGia'])) ?></td>
                            <td class="pe-3 text-end">
                                <form method="post" onsubmit="return confirm('Xóa đánh giá này?');" class="d-inline">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="delete_id" value="<?= e($r['MaDanhGia']) ?>">
                                    <button class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button>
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
