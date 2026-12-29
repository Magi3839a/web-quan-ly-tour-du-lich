<?php
declare(strict_types=1);

namespace App\Repositories;

use PDO;
use RuntimeException;

final class BookingRepository
{
    public static function createBookingWithInvoice(
        PDO $pdo,
        string $maKH,
        string $maTour,
        int $soNguoi,
        string $hoTen,
        string $sdt,
        string $diaChi
    ): array {
        $pdo->beginTransaction();
        try {
            $lockStmt = $pdo->prepare('SELECT TenTour, SoLuongToiDa, GiaTour, TrangThai FROM TOUR WHERE MaTour = ? FOR UPDATE');
            $lockStmt->execute([$maTour]);
            $lockedTour = $lockStmt->fetch();

            if (!$lockedTour) {
                throw new RuntimeException('Không tìm thấy chương trình tour yêu cầu.');
            }
            if ($lockedTour['TrangThai'] !== 'Đang mở bán') {
                throw new RuntimeException('Tour hiện không còn mở bán.');
            }

            $bookedStmt = $pdo->prepare("SELECT COALESCE(SUM(SoNguoi), 0) FROM DON_DAT_TOUR WHERE MaTour = ? AND TrangThai <> 'Đã hủy' FOR UPDATE");
            $bookedStmt->execute([$maTour]);
            $booked = (int)$bookedStmt->fetchColumn();
            $avail = (int)$lockedTour['SoLuongToiDa'] - $booked;

            if ($soNguoi > $avail) {
                throw new RuntimeException("Tour chỉ còn {$avail} chỗ trống, không đủ cho {$soNguoi} khách.");
            }

            $updKh = $pdo->prepare('UPDATE KHACH_HANG SET HoTen = ?, SoDienThoai = ?, DiaChi = ? WHERE MaKH = ?');
            $updKh->execute([$hoTen, $sdt, $diaChi, $maKH]);

            $maDon = generate_code($pdo, 'DON_DAT_TOUR', 'MaDon', 'DON', 2, true);
            $insDon = $pdo->prepare("
                INSERT INTO DON_DAT_TOUR (MaDon, NgayDat, SoNguoi, TrangThai, MaKH, MaTour)
                VALUES (?, CURDATE(), ?, 'Chờ xác nhận', ?, ?)
            ");
            $insDon->execute([$maDon, $soNguoi, $maKH, $maTour]);

            $subTotal = (float)$lockedTour['GiaTour'] * $soNguoi;
            $thue = round($subTotal * 0.1, 2);
            $tongTien = $subTotal + $thue;

            $maHD = generate_code($pdo, 'HOA_DON', 'MaHoaDon', 'HD', 2, true);
            $insHD = $pdo->prepare("
                INSERT INTO HOA_DON (MaHoaDon, NgayLap, TongTien, Thue, TrangThai, HinhThucThanhToan, NgayThanhToan, TrangThaiThanhToan, MaDon)
                VALUES (?, CURDATE(), ?, ?, 'Hợp lệ', 'Chuyển khoản VietQR', NULL, 'Chưa thanh toán', ?)
            ");
            $insHD->execute([$maHD, $tongTien, $thue, $maDon]);

            $pdo->commit();
            release_code_locks($pdo);

            audit_log('BOOKING_CREATE', $maDon, "Đặt {$soNguoi} khách cho tour {$maTour} ({$maHD})");

            return [
                'MaDon' => $maDon,
                'MaHoaDon' => $maHD,
                'TongTien' => $tongTien,
            ];
        } catch (\Throwable $ex) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            release_code_locks($pdo);
            throw $ex;
        }
    }

    public static function findBookingForCheckout(PDO $pdo, string $maDon): ?array
    {
        $stmt = $pdo->prepare("
            SELECT d.*, t.TenTour, t.GiaTour, t.NgayKhoiHanh, t.NgayKetThuc,
                   hd.MaHoaDon, hd.TongTien, hd.Thue, hd.TrangThai AS TrangThaiHD,
                   hd.HinhThucThanhToan, hd.TrangThaiThanhToan, hd.NgayThanhToan
            FROM DON_DAT_TOUR d
            JOIN TOUR t ON d.MaTour = t.MaTour
            LEFT JOIN HOA_DON hd ON d.MaDon = hd.MaDon
            WHERE d.MaDon = ?
        ");
        $stmt->execute([$maDon]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public static function findInvoiceView(PDO $pdo, string $maDon): ?array
    {
        $stmt = $pdo->prepare("
            SELECT d.*, t.TenTour, t.SoNgay, t.SoDem, t.GiaTour, t.NgayKhoiHanh, t.NgayKetThuc,
                   kh.HoTen, kh.SoDienThoai, kh.Email, kh.DiaChi,
                   hd.MaHoaDon, hd.NgayLap, hd.TongTien, hd.Thue, hd.TrangThai AS TrangThaiHD,
                   hd.HinhThucThanhToan, hd.NgayThanhToan, hd.TrangThaiThanhToan
            FROM DON_DAT_TOUR d
            JOIN TOUR t ON d.MaTour = t.MaTour
            JOIN KHACH_HANG kh ON d.MaKH = kh.MaKH
            LEFT JOIN HOA_DON hd ON d.MaDon = hd.MaDon
            WHERE d.MaDon = ?
        ");
        $stmt->execute([$maDon]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public static function listCustomerBookings(PDO $pdo, string $maKH): array
    {
        $stmt = $pdo->prepare("
            SELECT d.*, t.TenTour, t.NgayKhoiHanh, t.SoNgay, t.SoDem, t.GiaTour,
                   (SELECT h.DuongDan FROM HINH_ANH_TOUR h WHERE h.MaTour = t.MaTour ORDER BY h.MaHinhAnh ASC LIMIT 1) AS AnhDaiDien,
                   hd.MaHoaDon, hd.TongTien, hd.TrangThai AS TrangThaiHD, hd.TrangThaiThanhToan, hd.HinhThucThanhToan
            FROM DON_DAT_TOUR d
            JOIN TOUR t ON d.MaTour = t.MaTour
            LEFT JOIN HOA_DON hd ON d.MaDon = hd.MaDon
            WHERE d.MaKH = ?
            ORDER BY d.NgayDat DESC, d.MaDon DESC
        ");
        $stmt->execute([$maKH]);
        return $stmt->fetchAll();
    }

    /**
     * Atomically cancels a customer's pending booking and voids its matching invoice.
     */
    public static function cancelCustomerBooking(PDO $pdo, string $maDon, string $maKH): bool
    {
        $pdo->beginTransaction();
        try {
            $chk = $pdo->prepare('SELECT MaDon, TrangThai FROM DON_DAT_TOUR WHERE MaDon = ? AND MaKH = ? FOR UPDATE');
            $chk->execute([$maDon, $maKH]);
            $row = $chk->fetch();

            if (!$row || $row['TrangThai'] !== 'Chờ xác nhận') {
                $pdo->rollBack();
                return false;
            }

            $updDon = $pdo->prepare("UPDATE DON_DAT_TOUR SET TrangThai = 'Đã hủy' WHERE MaDon = ?");
            $updDon->execute([$maDon]);

            $updHd = $pdo->prepare("UPDATE HOA_DON SET TrangThai = 'Đã hủy' WHERE MaDon = ? AND TrangThaiThanhToan <> 'Đã thanh toán'");
            $updHd->execute([$maDon]);

            $pdo->commit();
            audit_log('BOOKING_CANCEL_CUSTOMER', $maDon, 'Khách hàng tự hủy đơn và đồng bộ hủy hóa đơn');
            return true;
        } catch (\Throwable $ex) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $ex;
        }
    }

    public static function markInvoicePaid(PDO $pdo, string $maHoaDon, string $maDon, string $method, string $gatewayRef = ''): void
    {
        $pdo->beginTransaction();
        try {
            $updHd = $pdo->prepare("
                UPDATE HOA_DON
                SET TrangThai = 'Hợp lệ',
                    HinhThucThanhToan = ?,
                    NgayThanhToan = COALESCE(NgayThanhToan, CURDATE()),
                    TrangThaiThanhToan = 'Đã thanh toán'
                WHERE MaHoaDon = ?
            ");
            $updHd->execute([$method, $maHoaDon]);

            $updDon = $pdo->prepare("
                UPDATE DON_DAT_TOUR
                SET TrangThai = CASE WHEN TrangThai = 'Chờ xác nhận' THEN 'Đã xác nhận' ELSE TrangThai END
                WHERE MaDon = ?
            ");
            $updDon->execute([$maDon]);

            $pdo->commit();
            $refNote = $gatewayRef !== '' ? " (Ref: {$gatewayRef})" : '';
            audit_log('PAYMENT_SUCCESS', $maHoaDon, "Thanh toán đơn {$maDon} qua {$method}{$refNote}");
        } catch (\Throwable $ex) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $ex;
        }
    }

    public static function countAdminBookings(PDO $pdo, string $statusFilter = '', string $keyword = ''): int
    {
        $where = [];
        $params = [];
        if ($statusFilter !== '') {
            $where[] = 'd.TrangThai = ?';
            $params[] = $statusFilter;
        }
        if ($keyword !== '') {
            $where[] = '(d.MaDon LIKE ? OR kh.HoTen LIKE ? OR t.TenTour LIKE ? OR hd.MaHoaDon LIKE ?)';
            $kw = '%' . $keyword . '%';
            array_push($params, $kw, $kw, $kw, $kw);
        }
        $sqlWhere = $where ? 'WHERE ' . implode(' AND ', $where) : '';
        $stmt = $pdo->prepare("
            SELECT COUNT(*)
            FROM DON_DAT_TOUR d
            JOIN KHACH_HANG kh ON d.MaKH = kh.MaKH
            JOIN TOUR t ON d.MaTour = t.MaTour
            LEFT JOIN HOA_DON hd ON d.MaDon = hd.MaDon
            {$sqlWhere}
        ");
        $stmt->execute($params);
        return (int)$stmt->fetchColumn();
    }

    public static function listAdminBookings(PDO $pdo, string $statusFilter = '', string $keyword = '', int $limit = 15, int $offset = 0): array
    {
        $where = [];
        $params = [];
        if ($statusFilter !== '') {
            $where[] = 'd.TrangThai = ?';
            $params[] = $statusFilter;
        }
        if ($keyword !== '') {
            $where[] = '(d.MaDon LIKE ? OR kh.HoTen LIKE ? OR t.TenTour LIKE ? OR hd.MaHoaDon LIKE ?)';
            $kw = '%' . $keyword . '%';
            array_push($params, $kw, $kw, $kw, $kw);
        }
        $sqlWhere = $where ? 'WHERE ' . implode(' AND ', $where) : '';
        $sql = "
            SELECT d.*, kh.HoTen, kh.SoDienThoai, t.TenTour,
                   hd.MaHoaDon, hd.TongTien, hd.TrangThai AS TrangThaiHD, hd.TrangThaiThanhToan, hd.HinhThucThanhToan
            FROM DON_DAT_TOUR d
            JOIN KHACH_HANG kh ON d.MaKH = kh.MaKH
            JOIN TOUR t ON d.MaTour = t.MaTour
            LEFT JOIN HOA_DON hd ON d.MaDon = hd.MaDon
            {$sqlWhere}
            ORDER BY d.NgayDat DESC, d.MaDon DESC
            LIMIT ? OFFSET ?
        ";
        $stmt = $pdo->prepare($sql);
        $i = 1;
        foreach ($params as $v) {
            $stmt->bindValue($i++, $v);
        }
        $stmt->bindValue($i++, max(1, $limit), PDO::PARAM_INT);
        $stmt->bindValue($i, max(0, $offset), PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public static function updateAdminBookingStatus(PDO $pdo, string $maDon, string $newStatus): void
    {
        $pdo->beginTransaction();
        try {
            $upd = $pdo->prepare('UPDATE DON_DAT_TOUR SET TrangThai = ? WHERE MaDon = ?');
            $upd->execute([$newStatus, $maDon]);

            if ($newStatus === 'Đã hủy') {
                $pdo->prepare("UPDATE HOA_DON SET TrangThai = 'Đã hủy' WHERE MaDon = ?")->execute([$maDon]);
            } else {
                $pdo->prepare("UPDATE HOA_DON SET TrangThai = 'Hợp lệ' WHERE MaDon = ?")->execute([$maDon]);
            }
            $pdo->commit();
            audit_log('ADMIN_BOOKING_STATUS', $maDon, "Chuyển trạng thái đơn sang '{$newStatus}'");
        } catch (\Throwable $ex) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $ex;
        }
    }

    public static function updateAdminPaymentStatus(PDO $pdo, string $maHoaDon, string $newPayStatus): void
    {
        if ($newPayStatus === 'Đã thanh toán') {
            $upd = $pdo->prepare("UPDATE HOA_DON SET TrangThaiThanhToan = 'Đã thanh toán', TrangThai = 'Hợp lệ', NgayThanhToan = COALESCE(NgayThanhToan, CURDATE()) WHERE MaHoaDon = ?");
            $upd->execute([$maHoaDon]);
        } else {
            $upd = $pdo->prepare("UPDATE HOA_DON SET TrangThaiThanhToan = 'Chưa thanh toán', NgayThanhToan = NULL WHERE MaHoaDon = ?");
            $upd->execute([$maHoaDon]);
        }
        audit_log('ADMIN_PAYMENT_STATUS', $maHoaDon, "Cập nhật thanh toán sang '{$newPayStatus}'");
    }
}
