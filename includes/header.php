<?php
declare(strict_types=1);

$pageTitle = $pageTitle ?? APP_NAME;
$activePage = $activePage ?? '';
$user = current_user();
$flash = get_flash();
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($pageTitle) ?> | <?= e(APP_NAME) ?></title>
    <link rel="stylesheet" href="<?= e(url('assets/vendor/bootstrap/bootstrap.min.css')) ?>">
    <link rel="stylesheet" href="<?= e(url('assets/vendor/bootstrap-icons/bootstrap-icons.min.css')) ?>">
    <link rel="stylesheet" href="<?= e(url('assets/css/style.css')) ?>">
</head>
<body>
<div class="topbar py-2">
    <div class="container d-flex flex-wrap justify-content-between align-items-center gap-2">
        <div class="d-flex flex-wrap gap-3">
            <span><i class="bi bi-telephone me-1"></i> Hotline: <?= e(SUPPORT_PHONE) ?></span>
            <span class="d-none sm-inline d-sm-inline"><i class="bi bi-envelope me-1"></i> <?= e(SUPPORT_EMAIL) ?></span>
        </div>
        <div>
            <span><i class="bi bi-geo-alt me-1"></i> Ninh Kiều, TP. Cần Thơ</span>
        </div>
    </div>
</div>

<header class="bg-white border-bottom sticky-top shadow-sm">
    <nav class="navbar navbar-expand-lg py-2">
        <div class="container">
            <a class="navbar-brand fs-4" href="<?= e(url('index.php')) ?>">
                <i class="bi bi-compass me-1 text-warning"></i>Kakarot<span class="brand-dot"> Traval</span>
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#mainNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="mainNav">
                <ul class="navbar-nav me-auto ms-lg-4 gap-lg-2">
                    <li class="nav-item">
                        <a class="nav-link <?= $activePage === 'home' ? 'active fw-bold' : '' ?>" href="<?= e(url('index.php')) ?>">Trang chủ</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link <?= $activePage === 'tours' ? 'active fw-bold' : '' ?>" href="<?= e(url('tours.php')) ?>">Tour du lịch</a>
                    </li>
                    <?php if (is_customer_account()): ?>
                        <li class="nav-item">
                            <a class="nav-link <?= $activePage === 'bookings' ? 'active fw-bold' : '' ?>" href="<?= e(url('my-bookings.php')) ?>">Đơn đặt của tôi</a>
                        </li>
                    <?php endif; ?>
                    <?php if (is_staff()): ?>
                        <li class="nav-item">
                            <a class="nav-link text-success fw-semibold <?= $activePage === 'staff' ? 'active fw-bold' : '' ?>" href="<?= e(url('staff/index.php')) ?>">
                                <i class="bi bi-briefcase me-1"></i>Cổng nhân viên
                            </a>
                        </li>
                    <?php endif; ?>
                    <?php if (is_admin()): ?>
                        <li class="nav-item">
                            <a class="nav-link text-danger fw-semibold" href="<?= e(url('admin/index.php')) ?>">
                                <i class="bi bi-speedometer2 me-1"></i>Trang quản trị
                            </a>
                        </li>
                    <?php endif; ?>
                </ul>

                <div class="d-flex align-items-center gap-2 mt-2 mt-lg-0">
                    <?php if ($user): ?>
                        <div class="dropdown">
                            <button class="btn btn-outline-secondary btn-sm dropdown-toggle rounded-pill px-3" type="button" data-bs-toggle="dropdown">
                                <i class="bi bi-person-circle me-1"></i> <?= e($user['HoTen']) ?>
                            </button>
                            <ul class="dropdown-menu dropdown-menu-end shadow-sm">
                                <?php if (is_customer_account()): ?>
                                    <li><a class="dropdown-item" href="<?= e(url('profile.php')) ?>"><i class="bi bi-person-vcard me-2"></i>Thông tin cá nhân</a></li>
                                    <li><a class="dropdown-item" href="<?= e(url('my-bookings.php')) ?>"><i class="bi bi-receipt me-2"></i>Lịch sử đặt tour</a></li>
                                <?php endif; ?>
                                <?php if (is_staff()): ?>
                                    <li><a class="dropdown-item text-success" href="<?= e(url('staff/index.php')) ?>"><i class="bi bi-briefcase me-2"></i>Lịch phân công &amp; Vận hành</a></li>
                                <?php endif; ?>
                                <?php if (is_admin()): ?>
                                    <li><hr class="dropdown-divider"></li>
                                    <li><a class="dropdown-item text-danger" href="<?= e(url('admin/index.php')) ?>"><i class="bi bi-shield-lock me-2"></i>Khu vực quản trị</a></li>
                                <?php endif; ?>
                                <li><hr class="dropdown-divider"></li>
                                <li><a class="dropdown-item text-muted" href="<?= e(url('logout.php')) ?>"><i class="bi bi-box-arrow-right me-2"></i>Đăng xuất</a></li>
                            </ul>
                        </div>
                    <?php else: ?>
                        <a href="<?= e(url('login.php')) ?>" class="btn btn-outline-dark btn-sm rounded-pill px-3">Đăng nhập</a>
                        <a href="<?= e(url('register.php')) ?>" class="btn btn-brand btn-sm rounded-pill px-3">Đăng ký</a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </nav>
</header>

<main>
<?php if ($flash): ?>
    <div class="container mt-3 no-print">
        <div class="alert alert-<?= e($flash['type']) ?> alert-dismissible fade show shadow-sm" role="alert">
            <?= e($flash['message']) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    </div>
<?php endif; ?>
