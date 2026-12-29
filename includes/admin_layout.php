<?php
declare(strict_types=1);

function render_admin_header(string $title, string $activeNav): void
{
    $user = current_user();
    $flash = get_flash();
    $navItems = [
        'Quản trị chung' => [
            'dashboard' => ['url' => 'admin/index.php', 'icon' => 'bi-speedometer2', 'label' => 'Tổng quan'],
            'bookings' => ['url' => 'admin/bookings.php', 'icon' => 'bi-receipt-cutoff', 'label' => 'Đơn đặt & Hóa đơn'],
            'tours' => ['url' => 'admin/tours.php', 'icon' => 'bi-map', 'label' => 'Quản lý Tour'],
            'assignments' => ['url' => 'admin/assignments.php', 'icon' => 'bi-person-check', 'label' => 'Phân công điều hành'],
        ],
        'Danh mục dịch vụ' => [
            'destinations' => ['url' => 'admin/destinations.php', 'icon' => 'bi-geo-alt', 'label' => 'Địa điểm & Ngày'],
            'hotels' => ['url' => 'admin/hotels.php', 'icon' => 'bi-building', 'label' => 'Khách sạn & Loại phòng'],
            'restaurants' => ['url' => 'admin/restaurants.php', 'icon' => 'bi-cup-hot', 'label' => 'Nhà hàng & Thực đơn'],
        ],
        'Nhân sự & Khách hàng' => [
            'staff' => ['url' => 'admin/staff.php', 'icon' => 'bi-people', 'label' => 'Nhân viên (HDV, Tài xế)'],
            'vehicles' => ['url' => 'admin/vehicles.php', 'icon' => 'bi-bus-front', 'label' => 'Phương tiện'],
            'customers' => ['url' => 'admin/customers.php', 'icon' => 'bi-person-lines-fill', 'label' => 'Khách hàng'],
            'reviews' => ['url' => 'admin/reviews.php', 'icon' => 'bi-chat-square-quote', 'label' => 'Đánh giá tour'],
            'logs' => ['url' => 'admin/logs.php', 'icon' => 'bi-journal-text', 'label' => 'Nhật ký hệ thống'],
        ],
    ];
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($title) ?> | Quản trị <?= e(APP_NAME) ?></title>
    <link rel="stylesheet" href="<?= e(url('assets/vendor/bootstrap/bootstrap.min.css')) ?>">
    <link rel="stylesheet" href="<?= e(url('assets/vendor/bootstrap-icons/bootstrap-icons.min.css')) ?>">
    <link rel="stylesheet" href="<?= e(url('assets/css/admin.css')) ?>">
</head>
<body>
<div class="admin-wrapper">
    <aside class="admin-sidebar">
        <div class="admin-brand d-flex justify-content-between align-items-center">
            <span><i class="bi bi-compass me-2 text-warning"></i><?= e(APP_NAME) ?></span>
        </div>
        <nav class="admin-nav">
            <?php foreach ($navItems as $section => $items): ?>
                <div class="nav-section"><?= e($section) ?></div>
                <?php foreach ($items as $key => $item): ?>
                    <a href="<?= e(url($item['url'])) ?>" class="<?= $activeNav === $key ? 'active' : '' ?>">
                        <i class="bi <?= e($item['icon']) ?>"></i>
                        <span><?= e($item['label']) ?></span>
                    </a>
                <?php endforeach; ?>
            <?php endforeach; ?>
            <div class="nav-section">Hệ thống</div>
            <a href="<?= e(url('index.php')) ?>">
                <i class="bi bi-house"></i>
                <span>Về trang khách hàng</span>
            </a>
            <a href="<?= e(url('logout.php')) ?>">
                <i class="bi bi-box-arrow-right"></i>
                <span>Đăng xuất</span>
            </a>
        </nav>
    </aside>

    <div class="admin-content">
        <header class="admin-topbar d-flex justify-content-between align-items-center">
            <h5 class="mb-0 fw-bold text-dark"><?= e($title) ?></h5>
            <div class="d-flex align-items-center gap-3 small">
                <span class="text-secondary"><i class="bi bi-person-circle me-1"></i><?= e($user['HoTen'] ?? 'Quản trị') ?></span>
                <a href="<?= e(url('index.php')) ?>" class="btn btn-sm btn-outline-secondary rounded-pill">Xem website</a>
            </div>
        </header>
        <div class="p-4 flex-grow-1">
            <?php if ($flash): ?>
                <div class="alert alert-<?= e($flash['type']) ?> alert-dismissible fade show shadow-sm" role="alert">
                    <?= e($flash['message']) ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>
<?php
}

function render_admin_footer(): void
{
?>
        </div>
    </div>
</div>
<script src="<?= e(url('assets/vendor/bootstrap/bootstrap.bundle.min.js')) ?>"></script>
</body>
</html>
<?php
}
