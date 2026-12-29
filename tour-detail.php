<?php
declare(strict_types=1);

require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/helpers.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/recommender.php';
require_once __DIR__ . '/includes/tour_card.php';

$pdo = get_db();
$maTour = trim((string)($_GET['id'] ?? ''));

if ($maTour === '') {
    redirect('tours.php');
}

$stmtTour = $pdo->prepare("SELECT * FROM TOUR WHERE MaTour = ?");
$stmtTour->execute([$maTour]);
$tour = $stmtTour->fetch();

if (!$tour) {
    set_flash('warning', 'Không tìm thấy thông tin tour.');
    redirect('tours.php');
}

// Xu ly gui danh gia
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'add_review') {
    verify_csrf();
    require_customer_account('tour-detail.php?id=' . urlencode($maTour));

    $soSao = max(1, min(5, (int)($_POST['so_sao'] ?? 5)));
    $noiDung = trim((string)($_POST['noi_dung'] ?? ''));

    if ($noiDung === '') {
        set_flash('warning', 'Vui lòng nhập nội dung nhận xét trước khi gửi.');
    } else {
        $maDG = generate_code($pdo, 'DANH_GIA', 'MaDanhGia', 'DG');
        $ins = $pdo->prepare("INSERT INTO DANH_GIA (MaDanhGia, SoSao, NoiDung, NgayDanhGia, MaKH, MaTour) VALUES (?, ?, ?, CURDATE(), ?, ?)");
        $ins->execute([$maDG, $soSao, $noiDung, current_user()['MaKH'], $maTour]);
        audit_log('TOUR_REVIEW_ADD', $maTour, "Gửi đánh giá {$soSao} sao ({$maDG})");
        set_flash('success', 'Cảm ơn bạn đã chia sẻ đánh giá về chuyến đi.');
    }
    redirect('tour-detail.php?id=' . urlencode($maTour) . '#reviews');
}

track_viewed_tour($maTour);

$remainingSeats = get_tour_remaining_seats($pdo, $maTour);

$stmtImgs = $pdo->prepare("SELECT * FROM HINH_ANH_TOUR WHERE MaTour = ? ORDER BY MaHinhAnh ASC");
$stmtImgs->execute([$maTour]);
$images = $stmtImgs->fetchAll();

// Lich trinh tham quan theo ngay
$stmtTQ = $pdo->prepare("
    SELECT tq.*, n.TieuDe AS TieuDeNgay, n.NoiDung AS NoiDungNgay,
           dd.TenDiaDiem, dd.TinhThanh, dd.MoTa AS MoTaDiaDiem
    FROM THAM_QUAN tq
    JOIN NGAY n ON tq.NgayThu = n.NgayThu
    JOIN DIA_DIEM dd ON tq.MaDiaDiem = dd.MaDiaDiem
    WHERE tq.MaTour = ?
    ORDER BY tq.NgayThu ASC, tq.ThoiGianBatDau ASC
");
$stmtTQ->execute([$maTour]);
$sightseeing = $stmtTQ->fetchAll();

// Luu tru khach san + loai phong
$stmtStay = $pdo->prepare("
    SELECT o.*, ks.TenKhachSan, ks.DiaChi, ks.SoDienThoai, ks.HangSao,
           lks.TenLoaiKS, lp.TenLoaiPhong, lp.SucChua, lp.DonGia AS GiaPhong
    FROM O o
    JOIN KHACH_SAN ks ON o.MaKhachSan = ks.MaKhachSan
    JOIN LOAI_KHACH_SAN lks ON ks.MaLoaiKS = lks.MaLoaiKS
    JOIN LOAI_PHONG lp ON o.MaLoaiPhong = lp.MaLoaiPhong
    WHERE o.MaTour = ?
    ORDER BY o.NgayNhanPhong ASC
");
$stmtStay->execute([$maTour]);
$stays = $stmtStay->fetchAll();

// Chi tiet an uong + nha hang + thuc don + mon an
$stmtMeals = $pdo->prepare("
    SELECT ct.*, n.TieuDe AS TieuDeNgay, nh.TenNhaHang, nh.DiaChi AS DiaChiNH, nh.LoaiAmThuc,
           td.TenThucDon, td.MoTa AS MoTaThucDon
    FROM CHI_TIET_AN_UONG ct
    JOIN NGAY n ON ct.NgayThu = n.NgayThu
    JOIN NHA_HANG nh ON ct.MaNhaHang = nh.MaNhaHang
    JOIN THUC_DON td ON ct.MaThucDon = td.MaThucDon
    WHERE ct.MaTour = ?
    ORDER BY ct.NgayThu ASC, ct.NgayAn ASC
");
$stmtMeals->execute([$maTour]);
$meals = $stmtMeals->fetchAll();

$dishesByMenu = [];
$stmtDishes = $pdo->prepare("SELECT * FROM MON_AN WHERE MaThucDon = ? ORDER BY MaMonAn ASC");
foreach ($meals as $m) {
    $tdId = $m['MaThucDon'];
    if (!isset($dishesByMenu[$tdId])) {
        $stmtDishes->execute([$tdId]);
        $dishesByMenu[$tdId] = $stmtDishes->fetchAll();
    }
}

// Phan cong HDV & Tai xe
$stmtAssign = $pdo->prepare("
    SELECT pc.*, nv1.HoTen AS TenHDV, hdv.BangCap, hdv.KinhNghiem,
           nv2.HoTen AS TenTaiXe, pt.TenPhuongTien, pt.BienSoXe
    FROM PHAN_CONG pc
    JOIN HUONG_DAN_VIEN hdv ON pc.MaNhanVien_HDV = hdv.MaNhanVien
    JOIN NHAN_VIEN nv1 ON hdv.MaNhanVien = nv1.MaNhanVien
    JOIN TAI_XE tx ON pc.MaNhanVien_TX = tx.MaNhanVien
    JOIN NHAN_VIEN nv2 ON tx.MaNhanVien = nv2.MaNhanVien
    JOIN PHUONG_TIEN pt ON pc.MaPhuongTien = pt.MaPhuongTien
    WHERE pc.MaTour = ?
");
$stmtAssign->execute([$maTour]);
$assignments = $stmtAssign->fetchAll();

// Danh gia
$stmtReviews = $pdo->prepare("
    SELECT dg.*, kh.HoTen
    FROM DANH_GIA dg
    JOIN KHACH_HANG kh ON dg.MaKH = kh.MaKH
    WHERE dg.MaTour = ?
    ORDER BY dg.NgayDanhGia DESC, dg.MaDanhGia DESC
");
$stmtReviews->execute([$maTour]);
$reviews = $stmtReviews->fetchAll();

$avgRating = 5.0;
if (!empty($reviews)) {
    $avgRating = round(array_sum(array_column($reviews, 'SoSao')) / count($reviews), 1);
}

$relatedTours = get_recommended_tours($pdo, current_user()['MaKH'] ?? null, $maTour, 3);

$mainImg = $images[0]['DuongDan'] ?? 'assets/images/tours/phuquoc.jpg';

$pageTitle = $tour['TenTour'];
$activePage = 'tours';
require_once __DIR__ . '/includes/header.php';
?>

<div class="container my-4">
    <nav aria-label="breadcrumb" class="mb-3">
        <ol class="breadcrumb small">
            <li class="breadcrumb-item"><a href="<?= e(url('index.php')) ?>" class="text-decoration-none">Trang chủ</a></li>
            <li class="breadcrumb-item"><a href="<?= e(url('tours.php')) ?>" class="text-decoration-none">Tour du lịch</a></li>
            <li class="breadcrumb-item active"><?= e($tour['TenTour']) ?></li>
        </ol>
    </nav>

    <div class="row g-4">
        <div class="col-lg-8">
            <div class="card border-0 shadow-sm rounded-4 p-3 bg-white mb-4">
                <img id="mainGalleryImg" src="<?= e(url($mainImg)) ?>" alt="<?= e($tour['TenTour']) ?>" class="w-100 gallery-main mb-3">
                <?php if (count($images) > 1): ?>
                    <div class="d-flex flex-wrap gap-2">
                        <?php foreach ($images as $idx => $img): ?>
                            <img src="<?= e(url($img['DuongDan'])) ?>"
                                 data-src="<?= e(url($img['DuongDan'])) ?>"
                                 alt="<?= e($img['MoTa'] ?: $tour['TenTour']) ?>"
                                 class="gallery-thumb <?= $idx === 0 ? 'active' : '' ?>">
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>

            <div class="card border-0 shadow-sm rounded-4 p-4 bg-white mb-4">
                <div class="d-flex flex-wrap align-items-center gap-2 mb-2">
                    <span class="badge <?= e(badge_status_class($tour['TrangThai'])) ?> rounded-pill px-3"><?= e($tour['TrangThai']) ?></span>
                    <span class="text-warning small fw-semibold">
                        <i class="bi bi-star-fill me-1"></i><?= number_format($avgRating, 1) ?>/5 (<?= count($reviews) ?> đánh giá)
                    </span>
                </div>
                <h1 class="h3 fw-bold mb-3"><?= e($tour['TenTour']) ?></h1>
                <p class="text-secondary mb-4"><?= nl2br(e($tour['MoTa'])) ?></p>

                <div class="row g-3">
                    <div class="col-6 col-md-3">
                        <div class="p-3 bg-light rounded-3 text-center h-100">
                            <i class="bi bi-clock text-primary fs-4"></i>
                            <div class="small text-secondary mt-1">Thời lượng</div>
                            <div class="fw-bold"><?= (int)$tour['SoNgay'] ?>N <?= (int)$tour['SoDem'] ?>Đ</div>
                        </div>
                    </div>
                    <div class="col-6 col-md-3">
                        <div class="p-3 bg-light rounded-3 text-center h-100">
                            <i class="bi bi-calendar-check text-success fs-4"></i>
                            <div class="small text-secondary mt-1">Khởi hành</div>
                            <div class="fw-bold"><?= $tour['NgayKhoiHanh'] ? e(format_date($tour['NgayKhoiHanh'])) : 'Linh hoạt' ?></div>
                        </div>
                    </div>
                    <div class="col-6 col-md-3">
                        <div class="p-3 bg-light rounded-3 text-center h-100">
                            <i class="bi bi-calendar-x text-danger fs-4"></i>
                            <div class="small text-secondary mt-1">Kết thúc</div>
                            <div class="fw-bold"><?= $tour['NgayKetThuc'] ? e(format_date($tour['NgayKetThuc'])) : 'Theo lịch' ?></div>
                        </div>
                    </div>
                    <div class="col-6 col-md-3">
                        <div class="p-3 bg-light rounded-3 text-center h-100">
                            <i class="bi bi-people text-warning fs-4"></i>
                            <div class="small text-secondary mt-1">Chỗ trống</div>
                            <div class="fw-bold"><?= $remainingSeats ?> / <?= (int)$tour['SoLuongToiDa'] ?></div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="card border-0 shadow-sm rounded-4 p-4 bg-white mb-4">
                <ul class="nav nav-pills gap-2 mb-4" id="detailTabs" role="tablist">
                    <li class="nav-item">
                        <button class="nav-link active rounded-pill" data-bs-toggle="pill" data-bs-target="#tab-itinerary" type="button">
                            <i class="bi bi-geo-alt me-1"></i>Lịch trình tham quan (<?= count($sightseeing) ?>)
                        </button>
                    </li>
                    <li class="nav-item">
                        <button class="nav-link rounded-pill" data-bs-toggle="pill" data-bs-target="#tab-stay" type="button">
                            <i class="bi bi-building me-1"></i>Lưu trú khách sạn (<?= count($stays) ?>)
                        </button>
                    </li>
                    <li class="nav-item">
                        <button class="nav-link rounded-pill" data-bs-toggle="pill" data-bs-target="#tab-food" type="button">
                            <i class="bi bi-cup-hot me-1"></i>Ẩm thực &amp; Thực đơn (<?= count($meals) ?>)
                        </button>
                    </li>
                </ul>

                <div class="tab-content">
                    <div class="tab-pane fade show active" id="tab-itinerary">
                        <?php if (!empty($assignments)): ?>
                            <div class="alert alert-light border small d-flex flex-wrap align-items-center gap-3 mb-4">
                                <span class="fw-semibold text-dark"><i class="bi bi-bus-front me-1 text-primary"></i>Phương tiện phục vụ tour:</span>
                                <?php foreach ($assignments as $a): ?>
                                    <span class="badge text-bg-white border text-dark fw-normal px-2 py-1">
                                        <?= e($a['TenPhuongTien']) ?> (<?= e($a['BienSoXe']) ?>)
                                    </span>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                        <?php if (empty($sightseeing)): ?>
                            <p class="text-muted mb-0">Lịch trình chi tiết đang được cập nhật.</p>
                        <?php else: ?>
                            <?php foreach ($sightseeing as $item): ?>
                                <div class="timeline-day pb-4">
                                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-1">
                                        <div>
                                            <span class="badge text-bg-primary me-2">Ngày <?= (int)$item['NgayThu'] ?></span>
                                            <strong class="fs-6"><?= e($item['TenDiaDiem']) ?></strong>
                                            <span class="text-secondary small ms-1">(<?= e($item['TinhThanh']) ?>)</span>
                                        </div>
                                        <?php if ($item['ThoiGianBatDau']): ?>
                                            <span class="badge text-bg-light border">
                                                <i class="bi bi-clock me-1"></i><?= e(format_time_short($item['ThoiGianBatDau'])) ?> - <?= e(format_time_short($item['ThoiGianKetThuc'])) ?>
                                            </span>
                                        <?php endif; ?>
                                    </div>
                                    <div class="small text-primary fw-medium mb-1"><?= e($item['TieuDeNgay']) ?></div>
                                    <?php if (!empty($item['GhiChu'])): ?>
                                        <p class="small text-muted mb-0"><?= e($item['GhiChu']) ?></p>
                                    <?php endif; ?>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>

                    <div class="tab-pane fade" id="tab-stay">
                        <?php if (empty($stays)): ?>
                            <p class="text-muted mb-0">Thông tin lưu trú đang được cập nhật.</p>
                        <?php else: ?>
                            <div class="d-grid gap-3">
                                <?php foreach ($stays as $s): ?>
                                    <div class="border rounded-3 p-3">
                                        <div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-2">
                                            <div>
                                                <h6 class="fw-bold mb-1">
                                                    <?= e($s['TenKhachSan']) ?>
                                                    <span class="text-warning ms-1">
                                                        <?php for ($i = 0; $i < (int)$s['HangSao']; $i++): ?>
                                                            <i class="bi bi-star-fill small"></i>
                                                        <?php endfor; ?>
                                                    </span>
                                                </h6>
                                                <div class="small text-secondary">
                                                    <i class="bi bi-geo-alt me-1"></i><?= e($s['DiaChi']) ?>
                                                </div>
                                            </div>
                                            <span class="badge text-bg-light border"><?= e($s['TenLoaiKS']) ?></span>
                                        </div>
                                        <div class="row g-2 small mt-2 pt-2 border-top">
                                            <div class="col-md-4">
                                                <span class="text-secondary">Loại phòng:</span>
                                                <strong><?= e($s['TenLoaiPhong']) ?></strong> (<?= (int)$s['SucChua'] ?> khách)
                                            </div>
                                            <div class="col-md-4">
                                                <span class="text-secondary">Nhận - Trả:</span>
                                                <strong><?= e(format_date($s['NgayNhanPhong'])) ?> - <?= e(format_date($s['NgayTraPhong'])) ?></strong>
                                            </div>
                                            <div class="col-md-4">
                                                <span class="text-secondary">Giá phòng tham khảo:</span>
                                                <strong class="text-danger"><?= e(format_vnd($s['GiaPhong'])) ?>/đêm</strong>
                                            </div>
                                        </div>
                                        <?php if (!empty($s['GhiChu'])): ?>
                                            <div class="small text-muted mt-2"><?= e($s['GhiChu']) ?></div>
                                        <?php endif; ?>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>

                    <div class="tab-pane fade" id="tab-food">
                        <?php if (empty($meals)): ?>
                            <p class="text-muted mb-0">Thực đơn chi tiết đang được cập nhật.</p>
                        <?php else: ?>
                            <div class="row g-3">
                                <?php foreach ($meals as $m): ?>
                                    <?php
                                        $dishes = $dishesByMenu[$m['MaThucDon']] ?? [];
                                        $menuTotal = array_sum(array_column($dishes, 'DonGia'));
                                    ?>
                                    <div class="col-md-6">
                                        <div class="border rounded-3 p-3 h-100 d-flex flex-column">
                                            <div class="d-flex justify-content-between align-items-center mb-2">
                                                <span class="badge text-bg-success">Ngày <?= (int)$m['NgayThu'] ?> - Bữa <?= e($m['BuaAn']) ?></span>
                                                <span class="small text-muted"><?= $m['NgayAn'] ? e(format_date($m['NgayAn'])) : '' ?></span>
                                            </div>
                                            <h6 class="fw-bold mb-1"><?= e($m['TenThucDon']) ?></h6>
                                            <div class="small text-secondary mb-2">
                                                <i class="bi bi-shop me-1"></i><?= e($m['TenNhaHang']) ?> (<?= e($m['LoaiAmThuc']) ?>)
                                            </div>
                                            <?php if (!empty($dishes)): ?>
                                                <ul class="list-unstyled small bg-light rounded-3 p-2 mb-2 flex-grow-1">
                                                    <?php foreach ($dishes as $dish): ?>
                                                        <li class="d-flex justify-content-between py-1 border-bottom border-white">
                                                            <span><?= e($dish['TenMonAn']) ?></span>
                                                            <span class="text-secondary"><?= e(format_vnd($dish['DonGia'])) ?></span>
                                                        </li>
                                                    <?php endforeach; ?>
                                                </ul>
                                            <?php endif; ?>
                                            <div class="d-flex justify-content-between small text-secondary pt-1">
                                                <span>Suất đoàn: <strong><?= (int)$m['SoLuongSuat'] ?> suất</strong></span>
                                                <span>Tổng giá trị món: <strong class="text-danger"><?= e(format_vnd($menuTotal)) ?></strong></span>
                                            </div>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <?php if (!empty($assignments)): ?>
                <div class="card border-0 shadow-sm rounded-4 p-4 bg-white mb-4">
                    <h5 class="fw-bold mb-3">Đội ngũ phụ trách đoàn</h5>
                    <div class="row g-3">
                        <?php foreach ($assignments as $a): ?>
                            <div class="col-md-6">
                                <div class="p-3 bg-light rounded-3 small">
                                    <div class="mb-1"><strong>Hướng dẫn viên:</strong> <?= e($a['TenHDV']) ?> (<?= (int)$a['KinhNghiem'] ?> năm kinh nghiệm)</div>
                                    <div class="mb-1"><strong>Chuyên môn:</strong> <?= e($a['BangCap']) ?></div>
                                    <div class="mb-1"><strong>Tài xế:</strong> <?= e($a['TenTaiXe']) ?></div>
                                    <div><strong>Phương tiện:</strong> <?= e($a['TenPhuongTien']) ?> (<?= e($a['BienSoXe']) ?>)</div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endif; ?>

            <div id="reviews" class="card border-0 shadow-sm rounded-4 p-4 bg-white">
                <h5 class="fw-bold mb-4">Đánh giá từ khách hàng (<?= count($reviews) ?>)</h5>
                <div class="row g-4">
                    <div class="col-md-7">
                        <?php if (empty($reviews)): ?>
                            <p class="text-muted small">Chưa có đánh giá nào cho tour này.</p>
                        <?php else: ?>
                            <?php foreach ($reviews as $rv): ?>
                                <div class="border-bottom pb-3 mb-3">
                                    <div class="d-flex justify-content-between align-items-center">
                                        <strong class="small"><?= e($rv['HoTen']) ?></strong>
                                        <span class="small text-muted"><?= e(format_date($rv['NgayDanhGia'])) ?></span>
                                    </div>
                                    <div class="text-warning small my-1">
                                        <?php for ($i = 1; $i <= 5; $i++): ?>
                                            <i class="bi <?= $i <= (int)$rv['SoSao'] ? 'bi-star-fill' : 'bi-star' ?>"></i>
                                        <?php endfor; ?>
                                    </div>
                                    <p class="small text-secondary mb-0"><?= e($rv['NoiDung']) ?></p>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                    <div class="col-md-5">
                        <div class="p-3 bg-light rounded-3">
                            <h6 class="fw-bold mb-3">Viết nhận xét của bạn</h6>
                            <?php if (is_logged_in()): ?>
                                <form method="post">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="action" value="add_review">
                                    <div class="mb-3">
                                        <label class="form-label small fw-semibold">Số sao hài lòng</label>
                                        <select name="so_sao" class="form-select form-select-sm">
                                            <option value="5">5 sao - Rất hài lòng</option>
                                            <option value="4">4 sao - Hài lòng</option>
                                            <option value="3">3 sao - Bình thường</option>
                                            <option value="2">2 sao - Chưa tốt</option>
                                            <option value="1">1 sao - Không hài lòng</option>
                                        </select>
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label small fw-semibold">Cảm nhận chuyến đi</label>
                                        <textarea name="noi_dung" class="form-control form-control-sm" rows="3" placeholder="Chia sẻ trải nghiệm thực tế của bạn..." required></textarea>
                                    </div>
                                    <button type="submit" class="btn btn-brand btn-sm w-100 rounded-pill">Gửi đánh giá</button>
                                </form>
                            <?php else: ?>
                                <p class="small text-secondary mb-3">Vui lòng đăng nhập tài khoản khách hàng để gửi đánh giá.</p>
                                <a href="<?= e(url('login.php?next=' . urlencode('tour-detail.php?id=' . $maTour))) ?>" class="btn btn-outline-primary btn-sm rounded-pill w-100">Đăng nhập ngay</a>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-4">
            <div class="card border-0 shadow-sm rounded-4 p-4 bg-white sticky-top" style="top: 84px;">
                <div class="small text-secondary">Giá trọn gói mỗi khách</div>
                <div class="fs-2 fw-bold price-text mb-3" id="bookingUnitPrice" data-price="<?= (float)$tour['GiaTour'] ?>">
                    <?= e(format_vnd($tour['GiaTour'])) ?>
                </div>

                <?php if ($remainingSeats > 0 && $tour['TrangThai'] === 'Đang mở bán'): ?>
                    <form method="get" action="<?= e(url('booking.php')) ?>">
                        <input type="hidden" name="id" value="<?= e($tour['MaTour']) ?>">
                        <div class="mb-3">
                            <label class="form-label small fw-semibold">Số lượng khách tham gia</label>
                            <div class="input-group">
                                <button type="button" id="btnGuestMinus" class="btn btn-outline-secondary">-</button>
                                <input type="number" name="guests" id="bookingGuestCount" class="form-control text-center fw-bold" value="1" min="1" max="<?= $remainingSeats ?>">
                                <button type="button" id="btnGuestPlus" class="btn btn-outline-secondary">+</button>
                            </div>
                            <div class="form-text">Còn nhận tối đa <?= $remainingSeats ?> khách.</div>
                        </div>

                        <div class="bg-light rounded-3 p-3 small mb-3">
                            <div class="d-flex justify-content-between mb-1">
                                <span>Tạm tính vé tour:</span>
                                <strong id="bookingSubtotal"><?= e(format_vnd($tour['GiaTour'])) ?></strong>
                            </div>
                            <div class="d-flex justify-content-between mb-2">
                                <span>Thuế GTGT (10%):</span>
                                <strong id="bookingVat"><?= e(format_vnd((float)$tour['GiaTour'] * 0.1)) ?></strong>
                            </div>
                            <div class="d-flex justify-content-between border-top pt-2 fs-6">
                                <span class="fw-bold">Tổng thanh toán:</span>
                                <strong class="price-text" id="bookingTotal"><?= e(format_vnd((float)$tour['GiaTour'] * 1.1)) ?></strong>
                            </div>
                        </div>

                        <button type="submit" class="btn btn-accent btn-lg w-100 rounded-pill fw-semibold">
                            Đặt tour ngay
                        </button>
                    </form>
                <?php else: ?>
                    <div class="alert alert-secondary small mb-0">
                        Tour hiện đã hết chỗ hoặc tạm ngưng nhận khách. Vui lòng chọn lịch khởi hành khác.
                    </div>
                <?php endif; ?>

                <hr class="my-4">
                <div class="small text-secondary d-grid gap-2">
                    <div><i class="bi bi-check2-circle text-success me-2"></i>Đã bao gồm lưu trú khách sạn &amp; ăn uống theo chương trình</div>
                    <div><i class="bi bi-check2-circle text-success me-2"></i>Xe du lịch đưa đón suốt tuyến</div>
                    <div><i class="bi bi-check2-circle text-success me-2"></i>Hướng dẫn viên đồng hành và bảo hiểm du lịch</div>
                </div>
            </div>
        </div>
    </div>

    <?php if (!empty($relatedTours)): ?>
        <section class="mt-5">
            <div class="section-heading mb-4">
                <span class="text-uppercase small fw-bold text-secondary">Có thể bạn quan tâm</span>
                <h2 class="h4 fw-bold mb-0">Hành trình tương tự</h2>
            </div>
            <div class="row g-4">
                <?php foreach ($relatedTours as $rt): ?>
                    <?php render_tour_card($rt, true); ?>
                <?php endforeach; ?>
            </div>
        </section>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
