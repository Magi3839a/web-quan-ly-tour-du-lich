<?php
declare(strict_types=1);

namespace App\Repositories;

use PDO;

final class TourRepository
{
    public static function listProvinces(PDO $pdo): array
    {
        return $pdo->query('SELECT DISTINCT TinhThanh FROM DIA_DIEM ORDER BY TinhThanh')->fetchAll(PDO::FETCH_COLUMN);
    }

    private static function buildWhere(array $filters, array &$params): string
    {
        $where = ["t.TrangThai <> 'Tạm ngưng'"];

        $keyword = trim((string)($filters['keyword'] ?? ''));
        if ($keyword !== '') {
            $where[] = "(t.TenTour LIKE ? OR t.MoTa LIKE ? OR EXISTS (SELECT 1 FROM THAM_QUAN tqk JOIN DIA_DIEM ddk ON tqk.MaDiaDiem = ddk.MaDiaDiem WHERE tqk.MaTour = t.MaTour AND ddk.TenDiaDiem LIKE ?))";
            $kw = '%' . $keyword . '%';
            array_push($params, $kw, $kw, $kw);
        }

        $province = trim((string)($filters['province'] ?? ''));
        if ($province !== '') {
            $where[] = 'EXISTS (SELECT 1 FROM THAM_QUAN tq2 JOIN DIA_DIEM dd2 ON tq2.MaDiaDiem = dd2.MaDiaDiem WHERE tq2.MaTour = t.MaTour AND dd2.TinhThanh = ?)';
            $params[] = $province;
        }

        $duration = trim((string)($filters['duration'] ?? ''));
        if ($duration === 'short') {
            $where[] = 't.SoNgay <= 2';
        } elseif ($duration === 'medium') {
            $where[] = 't.SoNgay BETWEEN 3 AND 4';
        } elseif ($duration === 'long') {
            $where[] = 't.SoNgay >= 5';
        }

        $maxPrice = trim((string)($filters['max_price'] ?? ''));
        if ($maxPrice !== '' && is_numeric($maxPrice)) {
            $where[] = 't.GiaTour <= ?';
            $params[] = (float)$maxPrice;
        }

        return implode(' AND ', $where);
    }

    public static function countActiveTours(PDO $pdo, array $filters): int
    {
        $params = [];
        $whereSql = self::buildWhere($filters, $params);
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM TOUR t WHERE {$whereSql}");
        $stmt->execute($params);
        return (int)$stmt->fetchColumn();
    }

    public static function searchActiveTours(PDO $pdo, array $filters, int $limit = 9, int $offset = 0): array
    {
        $params = [];
        $whereSql = self::buildWhere($filters, $params);

        $orderBy = match ((string)($filters['sort'] ?? 'date_asc')) {
            'price_asc' => 't.GiaTour ASC',
            'price_desc' => 't.GiaTour DESC',
            'rating_desc' => 'DiemTB DESC',
            default => 't.NgayKhoiHanh ASC',
        };

        $sql = "
            SELECT
                t.*,
                (SELECT h.DuongDan FROM HINH_ANH_TOUR h WHERE h.MaTour = t.MaTour ORDER BY h.MaHinhAnh ASC LIMIT 1) AS AnhDaiDien,
                COALESCE((SELECT AVG(dg.SoSao) FROM DANH_GIA dg WHERE dg.MaTour = t.MaTour), 5.0) AS DiemTB,
                (SELECT COUNT(*) FROM DANH_GIA dg WHERE dg.MaTour = t.MaTour) AS SoDanhGia,
                COALESCE((SELECT SUM(d.SoNguoi) FROM DON_DAT_TOUR d WHERE d.MaTour = t.MaTour AND d.TrangThai <> 'Đã hủy'), 0) AS DaDat,
                GROUP_CONCAT(DISTINCT dd.TinhThanh SEPARATOR ', ') AS DanhSachTinh
            FROM TOUR t
            LEFT JOIN THAM_QUAN tq ON t.MaTour = tq.MaTour
            LEFT JOIN DIA_DIEM dd ON tq.MaDiaDiem = dd.MaDiaDiem
            WHERE {$whereSql}
            GROUP BY t.MaTour
            ORDER BY {$orderBy}
            LIMIT ? OFFSET ?
        ";

        $stmt = $pdo->prepare($sql);
        $idx = 1;
        foreach ($params as $val) {
            $stmt->bindValue($idx++, $val);
        }
        $stmt->bindValue($idx++, max(1, $limit), PDO::PARAM_INT);
        $stmt->bindValue($idx, max(0, $offset), PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public static function listFeaturedTours(PDO $pdo, int $limit = 6): array
    {
        return self::searchActiveTours($pdo, ['sort' => 'date_asc'], $limit, 0);
    }

    public static function findPublicTour(PDO $pdo, string $maTour): ?array
    {
        $stmt = $pdo->prepare("
            SELECT t.*,
                   (SELECT h.DuongDan FROM HINH_ANH_TOUR h WHERE h.MaTour = t.MaTour ORDER BY h.MaHinhAnh ASC LIMIT 1) AS AnhDaiDien,
                   COALESCE((SELECT AVG(dg.SoSao) FROM DANH_GIA dg WHERE dg.MaTour = t.MaTour), 5.0) AS DiemTB,
                   (SELECT COUNT(*) FROM DANH_GIA dg WHERE dg.MaTour = t.MaTour) AS SoDanhGia,
                   COALESCE((SELECT SUM(d.SoNguoi) FROM DON_DAT_TOUR d WHERE d.MaTour = t.MaTour AND d.TrangThai <> 'Đã hủy'), 0) AS DaDat,
                   GROUP_CONCAT(DISTINCT dd.TinhThanh SEPARATOR ', ') AS DanhSachTinh
            FROM TOUR t
            LEFT JOIN THAM_QUAN tq ON t.MaTour = tq.MaTour
            LEFT JOIN DIA_DIEM dd ON tq.MaDiaDiem = dd.MaDiaDiem
            WHERE t.MaTour = ?
            GROUP BY t.MaTour
        ");
        $stmt->execute([$maTour]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public static function getTourImages(PDO $pdo, string $maTour): array
    {
        $stmt = $pdo->prepare('SELECT * FROM HINH_ANH_TOUR WHERE MaTour = ? ORDER BY MaHinhAnh ASC');
        $stmt->execute([$maTour]);
        return $stmt->fetchAll();
    }

    public static function getTourItinerary(PDO $pdo, string $maTour): array
    {
        $stmt = $pdo->prepare("
            SELECT tq.*, n.TieuDe, n.NoiDung AS NoiDungNgay, dd.TenDiaDiem, dd.TinhThanh, dd.MoTa AS MoTaDiaDiem
            FROM THAM_QUAN tq
            JOIN NGAY n ON tq.NgayThu = n.NgayThu
            JOIN DIA_DIEM dd ON tq.MaDiaDiem = dd.MaDiaDiem
            WHERE tq.MaTour = ?
            ORDER BY tq.NgayThu ASC, tq.ThoiGianBatDau ASC
        ");
        $stmt->execute([$maTour]);
        return $stmt->fetchAll();
    }

    public static function getTourStays(PDO $pdo, string $maTour): array
    {
        $stmt = $pdo->prepare("
            SELECT o.*, ks.TenKhachSan, ks.DiaChi, ks.SoDienThoai, ks.HangSao,
                   lks.TenLoaiKS, lp.TenLoaiPhong, lp.SucChua, lp.DonGia
            FROM O o
            JOIN KHACH_SAN ks ON o.MaKhachSan = ks.MaKhachSan
            JOIN LOAI_KHACH_SAN lks ON ks.MaLoaiKS = lks.MaLoaiKS
            JOIN LOAI_PHONG lp ON o.MaLoaiPhong = lp.MaLoaiPhong
            WHERE o.MaTour = ?
            ORDER BY o.NgayNhanPhong ASC
        ");
        $stmt->execute([$maTour]);
        return $stmt->fetchAll();
    }

    public static function getTourMeals(PDO $pdo, string $maTour): array
    {
        $stmt = $pdo->prepare("
            SELECT ct.*, n.TieuDe AS TieuDeNgay, nh.TenNhaHang, nh.DiaChi AS DiaChiNH, nh.LoaiAmThuc,
                   td.TenThucDon, td.MoTa AS MoTaTD,
                   (SELECT GROUP_CONCAT(CONCAT(ma.TenMonAn, ' (', FORMAT(ma.DonGia, 0), ' đ)') SEPARATOR ', ')
                    FROM MON_AN ma WHERE ma.MaThucDon = td.MaThucDon) AS DanhSachMonAn
            FROM CHI_TIET_AN_UONG ct
            JOIN NGAY n ON ct.NgayThu = n.NgayThu
            JOIN NHA_HANG nh ON ct.MaNhaHang = nh.MaNhaHang
            JOIN THUC_DON td ON ct.MaThucDon = td.MaThucDon
            WHERE ct.MaTour = ?
            ORDER BY ct.NgayThu ASC, FIELD(ct.BuaAn, 'Sáng', 'Trưa', 'Tối', 'Phụ'), ct.NgayAn ASC
        ");
        $stmt->execute([$maTour]);
        return $stmt->fetchAll();
    }

    public static function getTourAssignments(PDO $pdo, string $maTour): array
    {
        $stmt = $pdo->prepare("
            SELECT pc.*, hdv_nv.HoTen AS TenHDV, hdv_nv.SoDienThoai AS SdtHDV, hdv.BangCap, hdv.KinhNghiem,
                   tx_nv.HoTen AS TenTaiXe, tx_nv.SoDienThoai AS SdtTX, tx.SoHieuBangLai, tx.ThoiHan,
                   pt.TenPhuongTien, pt.BienSoXe, pt.LoaiPhuongTien
            FROM PHAN_CONG pc
            JOIN HUONG_DAN_VIEN hdv ON pc.MaNhanVien_HDV = hdv.MaNhanVien
            JOIN NHAN_VIEN hdv_nv ON hdv.MaNhanVien = hdv_nv.MaNhanVien
            JOIN TAI_XE tx ON pc.MaNhanVien_TX = tx.MaNhanVien
            JOIN NHAN_VIEN tx_nv ON tx.MaNhanVien = tx_nv.MaNhanVien
            JOIN PHUONG_TIEN pt ON pc.MaPhuongTien = pt.MaPhuongTien
            WHERE pc.MaTour = ?
            ORDER BY pc.NgayPhanCong ASC
        ");
        $stmt->execute([$maTour]);
        return $stmt->fetchAll();
    }

    public static function getTourReviews(PDO $pdo, string $maTour): array
    {
        $stmt = $pdo->prepare("
            SELECT dg.*, kh.HoTen
            FROM DANH_GIA dg
            JOIN KHACH_HANG kh ON dg.MaKH = kh.MaKH
            WHERE dg.MaTour = ?
            ORDER BY dg.NgayDanhGia DESC, dg.MaDanhGia DESC
        ");
        $stmt->execute([$maTour]);
        return $stmt->fetchAll();
    }
}
