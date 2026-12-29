<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/admin_layout.php';

use App\Repositories\CatalogRepository;

require_admin();
$pdo = get_db();

$dash = CatalogRepository::getDashboardStats($pdo);
$stats = [
    'tours' => $dash['totalTours'],
    'bookings' => $dash['totalOrders'],
    'pending' => $dash['pendingOrders'],
    'customers' => $dash['totalCustomers'],
    'revenue' => $dash['revenue'],
    'staff' => $dash['totalStaff'],
];
$revenueByTour = $dash['revByTour'];
$statusCounts = $dash['statusDist'];
$recentBookings = $dash['recentOrders'];
$occupancy = $dash['topTours'];

render_admin_header('Bảng điều khiển tổng quan', 'dashboard');
?>

<div class="row g-3 mb-4">
    <div class="col-sm-6 col-xl-3">
        <div class="kpi-card">
            <div class="small text-secondary fw-semibold">DOANH THU ĐÃ THU</div>
            <div class="fs-3 fw-bold text-success mt-1"><?= e(format_vnd($stats['revenue'])) ?></div>
            <div class="small text-muted mt-1">Từ hóa đơn đã thanh toán</div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="kpi-card">
            <div class="small text-secondary fw-semibold">ĐƠN ĐẶT TOUR</div>
            <div class="fs-3 fw-bold text-dark mt-1"><?= $stats['bookings'] ?></div>
            <div class="small text-warning mt-1"><?= $stats['pending'] ?> đơn đang chờ duyệt</div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="kpi-card">
            <div class="small text-secondary fw-semibold">CHƯƠNG TRÌNH TOUR</div>
            <div class="fs-3 fw-bold text-primary mt-1"><?= $stats['tours'] ?></div>
            <div class="small text-muted mt-1">Đang quản lý trên hệ thống</div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="kpi-card">
            <div class="small text-secondary fw-semibold">KHÁCH HÀNG &amp; NHÂN SỰ</div>
            <div class="fs-3 fw-bold text-dark mt-1"><?= $stats['customers'] ?> / <?= $stats['staff'] ?></div>
            <div class="small text-muted mt-1">Khách hàng / Nhân viên</div>
        </div>
    </div>
</div>

<div class="row g-4 mb-4">
    <div class="col-lg-8">
        <div class="card border-0 shadow-sm rounded-4 p-4 bg-white h-100">
            <h6 class="fw-bold mb-3">Doanh thu theo chương trình tour</h6>
            <canvas id="revenueChart" height="120"></canvas>
        </div>
    </div>
    <div class="col-lg-4">
        <div class="card border-0 shadow-sm rounded-4 p-4 bg-white h-100">
            <h6 class="fw-bold mb-3">Tỷ lệ trạng thái đơn đặt</h6>
            <canvas id="statusChart" height="220"></canvas>
        </div>
    </div>
</div>

<div class="row g-4">
    <div class="col-lg-7">
        <div class="card border-0 shadow-sm rounded-4 overflow-hidden bg-white h-100">
            <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
                <h6 class="fw-bold mb-0">Đơn đặt tour mới nhất</h6>
                <a href="<?= e(url('admin/bookings.php')) ?>" class="btn btn-sm btn-outline-primary rounded-pill">Xem tất cả</a>
            </div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0 small">
                    <thead class="table-light">
                        <tr>
                            <th class="ps-3">Mã đơn</th>
                            <th>Khách hàng</th>
                            <th>Tour</th>
                            <th class="text-end">Tổng tiền</th>
                            <th class="pe-3">Trạng thái</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($recentBookings as $rb): ?>
                            <tr>
                                <td class="ps-3 fw-bold"><?= e($rb['MaDon']) ?></td>
                                <td><?= e($rb['HoTen']) ?></td>
                                <td class="text-truncate" style="max-width: 190px;"><?= e($rb['TenTour']) ?></td>
                                <td class="text-end fw-semibold"><?= e(format_vnd($rb['TongTien'])) ?></td>
                                <td class="pe-3"><span class="badge <?= e(badge_status_class($rb['TrangThai'])) ?>"><?= e($rb['TrangThai']) ?></span></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="col-lg-5">
        <div class="card border-0 shadow-sm rounded-4 p-4 bg-white h-100">
            <h6 class="fw-bold mb-3">Tình trạng số chỗ các tour</h6>
            <div class="d-grid gap-3">
                <?php foreach ($occupancy as $occ): ?>
                    <?php
                        $pct = (int)$occ['SoLuongToiDa'] > 0 ? min(100, round(((int)$occ['DaDat'] / (int)$occ['SoLuongToiDa']) * 100)) : 0;
                    ?>
                    <div>
                        <div class="d-flex justify-content-between small mb-1">
                            <span class="fw-semibold text-truncate" style="max-width: 240px;"><?= e($occ['TenTour']) ?></span>
                            <span class="text-secondary"><?= (int)$occ['DaDat'] ?>/<?= (int)$occ['SoLuongToiDa'] ?></span>
                        </div>
                        <div class="progress" style="height: 8px;">
                            <div class="progress-bar <?= $pct >= 90 ? 'bg-danger' : 'bg-primary' ?>" style="width: <?= $pct ?>%"></div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
</div>

<script src="<?= e(url('assets/vendor/chartjs/chart.umd.min.js')) ?>"></script>
<script>
const revLabels = <?= json_encode(array_map(fn($r) => $r['MaTour'], $revenueByTour)) ?>;
const revValues = <?= json_encode(array_map(fn($r) => (float)$r['DoanhThu'], $revenueByTour)) ?>;
new Chart(document.getElementById('revenueChart'), {
    type: 'bar',
    data: {
        labels: revLabels,
        datasets: [{
            label: 'Doanh thu (VNĐ)',
            data: revValues,
            backgroundColor: '#0f4c5c',
            borderRadius: 6
        }]
    },
    options: {
        plugins: { legend: { display: false } },
        scales: { y: { beginAtZero: true } }
    }
});

const stLabels = <?= json_encode(array_column($statusCounts, 'TrangThai')) ?>;
const stValues = <?= json_encode(array_map(fn($s) => (int)$s['SoLuong'], $statusCounts)) ?>;
new Chart(document.getElementById('statusChart'), {
    type: 'doughnut',
    data: {
        labels: stLabels,
        datasets: [{
            data: stValues,
            backgroundColor: ['#198754', '#0d6efd', '#ffc107', '#dc3545']
        }]
    },
    options: {
        plugins: { legend: { position: 'bottom' } }
    }
});
</script>

<?php render_admin_footer(); ?>
