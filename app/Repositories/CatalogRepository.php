<?php
declare(strict_types=1);

namespace App\Repositories;

use PDO;

final class CatalogRepository
{
    public static function getDashboardStats(PDO $pdo): array
    {
        $revenue = (float)$pdo->query("SELECT COALESCE(SUM(TongTien), 0) FROM HOA_DON WHERE TrangThai = 'Hợp lệ' AND TrangThaiThanhToan = 'Đã thanh toán'")->fetchColumn();
        $totalOrders = (int)$pdo->query('SELECT COUNT(*) FROM DON_DAT_TOUR')->fetchColumn();
        $pendingOrders = (int)$pdo->query("SELECT COUNT(*) FROM DON_DAT_TOUR WHERE TrangThai = 'Chờ xác nhận'")->fetchColumn();
        $activeTours = (int)$pdo->query("SELECT COUNT(*) FROM TOUR WHERE TrangThai = 'Đang mở bán'")->fetchColumn();
        $totalTours = (int)$pdo->query('SELECT COUNT(*) FROM TOUR')->fetchColumn();
        $totalCustomers = (int)$pdo->query("SELECT COUNT(*) FROM KHACH_HANG WHERE VaiTro = 'Khách hàng'")->fetchColumn();
        $totalStaff = (int)$pdo->query('SELECT COUNT(*) FROM NHAN_VIEN')->fetchColumn();

        $revByTour = $pdo->query("
            SELECT t.MaTour, t.TenTour, COALESCE(SUM(hd.TongTien), 0) AS DoanhThu
            FROM TOUR t
            LEFT JOIN DON_DAT_TOUR d ON t.MaTour = d.MaTour AND d.TrangThai <> 'Đã hủy'
            LEFT JOIN HOA_DON hd ON d.MaDon = hd.MaDon AND hd.TrangThaiThanhToan = 'Đã thanh toán'
            GROUP BY t.MaTour, t.TenTour
            ORDER BY DoanhThu DESC
        ")->fetchAll();

        $statusDist = $pdo->query('SELECT TrangThai, COUNT(*) AS SoLuong FROM DON_DAT_TOUR GROUP BY TrangThai')->fetchAll();

        $recentOrders = $pdo->query("
            SELECT d.*, kh.HoTen, t.TenTour, hd.MaHoaDon, hd.TongTien, hd.TrangThaiThanhToan
            FROM DON_DAT_TOUR d
            JOIN KHACH_HANG kh ON d.MaKH = kh.MaKH
            JOIN TOUR t ON d.MaTour = t.MaTour
            LEFT JOIN HOA_DON hd ON d.MaDon = hd.MaDon
            ORDER BY d.NgayDat DESC, d.MaDon DESC
            LIMIT 6
        ")->fetchAll();

        $topTours = $pdo->query("
            SELECT t.MaTour, t.TenTour, t.NgayKhoiHanh, t.SoLuongToiDa,
                   COALESCE(SUM(CASE WHEN d.TrangThai <> 'Đã hủy' THEN d.SoNguoi ELSE 0 END), 0) AS DaDat
            FROM TOUR t
            LEFT JOIN DON_DAT_TOUR d ON t.MaTour = d.MaTour
            GROUP BY t.MaTour, t.TenTour, t.NgayKhoiHanh, t.SoLuongToiDa
            ORDER BY DaDat DESC
            LIMIT 5
        ")->fetchAll();

        return compact(
            'revenue',
            'totalOrders',
            'pendingOrders',
            'activeTours',
            'totalTours',
            'totalCustomers',
            'totalStaff',
            'revByTour',
            'statusDist',
            'recentOrders',
            'topTours'
        );
    }

    public static function countReviews(PDO $pdo, int $starFilter = 0): int
    {
        if ($starFilter >= 1 && $starFilter <= 5) {
            $stmt = $pdo->prepare('SELECT COUNT(*) FROM DANH_GIA WHERE SoSao = ?');
            $stmt->execute([$starFilter]);
            return (int)$stmt->fetchColumn();
        }
        return (int)$pdo->query('SELECT COUNT(*) FROM DANH_GIA')->fetchColumn();
    }

    public static function listReviewsPaginated(PDO $pdo, int $starFilter = 0, int $limit = 12, int $offset = 0): array
    {
        $where = ($starFilter >= 1 && $starFilter <= 5) ? 'WHERE dg.SoSao = ?' : '';
        $sql = "
            SELECT dg.*, kh.HoTen, t.TenTour
            FROM DANH_GIA dg
            JOIN KHACH_HANG kh ON dg.MaKH = kh.MaKH
            JOIN TOUR t ON dg.MaTour = t.MaTour
            {$where}
            ORDER BY dg.NgayDanhGia DESC, dg.MaDanhGia DESC
            LIMIT ? OFFSET ?
        ";
        $stmt = $pdo->prepare($sql);
        $i = 1;
        if ($starFilter >= 1 && $starFilter <= 5) {
            $stmt->bindValue($i++, $starFilter, PDO::PARAM_INT);
        }
        $stmt->bindValue($i++, max(1, $limit), PDO::PARAM_INT);
        $stmt->bindValue($i, max(0, $offset), PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }
}
