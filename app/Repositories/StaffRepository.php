<?php
declare(strict_types=1);

namespace App\Repositories;

use PDO;
use RuntimeException;

final class StaffRepository
{
    public static function listStaff(PDO $pdo): array
    {
        return $pdo->query("
            SELECT nv.*, hdv.BangCap, hdv.KinhNghiem, tx.SoHieuBangLai, tx.ThoiHan
            FROM NHAN_VIEN nv
            LEFT JOIN HUONG_DAN_VIEN hdv ON nv.MaNhanVien = hdv.MaNhanVien
            LEFT JOIN TAI_XE tx ON nv.MaNhanVien = tx.MaNhanVien
            ORDER BY nv.MaNhanVien ASC
        ")->fetchAll();
    }

    public static function findStaff(PDO $pdo, string $maNV): ?array
    {
        $stmt = $pdo->prepare("
            SELECT nv.*, hdv.BangCap, hdv.KinhNghiem, tx.SoHieuBangLai, tx.ThoiHan
            FROM NHAN_VIEN nv
            LEFT JOIN HUONG_DAN_VIEN hdv ON nv.MaNhanVien = hdv.MaNhanVien
            LEFT JOIN TAI_XE tx ON nv.MaNhanVien = tx.MaNhanVien
            WHERE nv.MaNhanVien = ?
        ");
        $stmt->execute([$maNV]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public static function createStaff(PDO $pdo, array $data): string
    {
        $username = trim((string)($data['TenDangNhap'] ?? ''));
        if ($username !== '' && AccountRepository::usernameExistsAnywhere($pdo, $username)) {
            throw new RuntimeException('Tên đăng nhập này đã tồn tại trên hệ thống.');
        }

        $pdo->beginTransaction();
        try {
            $maNV = generate_code($pdo, 'NHAN_VIEN', 'MaNhanVien', 'NV', 2, true);
            $vaiTro = match ($data['LoaiNV']) {
                'hdv' => 'Hướng dẫn viên',
                'taixe' => 'Tài xế',
                default => ($data['VaiTro'] ?: 'Điều hành'),
            };
            $passPlain = (string)($data['MatKhau'] ?? '');
            $passHash = ($username !== '' && $passPlain !== '')
                ? password_hash($passPlain, PASSWORD_BCRYPT)
                : ($username !== '' ? password_hash('123456', PASSWORD_BCRYPT) : null);

            $stmt = $pdo->prepare("
                INSERT INTO NHAN_VIEN (MaNhanVien, HoTen, NgaySinh, GioiTinh, SoDienThoai, Email, DiaChi, SoCCCD, TenDangNhap, MatKhau, VaiTro, TrangThai)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'Đang làm việc')
            ");
            $stmt->execute([
                $maNV,
                $data['HoTen'],
                $data['NgaySinh'] ?: null,
                $data['GioiTinh'] ?: null,
                $data['SoDienThoai'] ?: null,
                $data['Email'] ?: null,
                $data['DiaChi'] ?: null,
                $data['SoCCCD'] ?: null,
                $username ?: null,
                $passHash,
                $vaiTro,
            ]);

            if ($data['LoaiNV'] === 'hdv') {
                $pdo->prepare('INSERT INTO HUONG_DAN_VIEN (MaNhanVien, BangCap, KinhNghiem) VALUES (?, ?, ?)')
                    ->execute([$maNV, $data['BangCap'] ?: null, max(0, (int)($data['KinhNghiem'] ?? 0))]);
            } elseif ($data['LoaiNV'] === 'taixe') {
                $pdo->prepare('INSERT INTO TAI_XE (MaNhanVien, SoHieuBangLai, ThoiHan) VALUES (?, ?, ?)')
                    ->execute([$maNV, $data['SoHieuBangLai'], $data['ThoiHan']]);
            }

            $pdo->commit();
            release_code_locks($pdo);
            audit_log('STAFF_CREATE', $maNV, "Thêm nhân sự {$data['HoTen']} ({$vaiTro})");
            return $maNV;
        } catch (\Throwable $ex) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            release_code_locks($pdo);
            throw $ex;
        }
    }

    public static function updateStaff(PDO $pdo, string $maNV, array $data): void
    {
        $username = trim((string)($data['TenDangNhap'] ?? ''));
        if ($username !== '' && AccountRepository::usernameExistsAnywhere($pdo, $username, 'staff', $maNV)) {
            throw new RuntimeException('Tên đăng nhập này đã được sử dụng cho tài khoản khác.');
        }

        $pdo->beginTransaction();
        try {
            $vaiTro = match ($data['LoaiNV']) {
                'hdv' => 'Hướng dẫn viên',
                'taixe' => 'Tài xế',
                default => ($data['VaiTro'] ?: 'Điều hành'),
            };

            $stmt = $pdo->prepare('
                UPDATE NHAN_VIEN
                SET HoTen = ?, NgaySinh = ?, GioiTinh = ?, SoDienThoai = ?, Email = ?, DiaChi = ?, SoCCCD = ?, TenDangNhap = ?, VaiTro = ?
                WHERE MaNhanVien = ?
            ');
            $stmt->execute([
                $data['HoTen'],
                $data['NgaySinh'] ?: null,
                $data['GioiTinh'] ?: null,
                $data['SoDienThoai'] ?: null,
                $data['Email'] ?: null,
                $data['DiaChi'] ?: null,
                $data['SoCCCD'] ?: null,
                $username ?: null,
                $vaiTro,
                $maNV,
            ]);

            if (!empty($data['MatKhau'])) {
                $pdo->prepare('UPDATE NHAN_VIEN SET MatKhau = ? WHERE MaNhanVien = ?')
                    ->execute([password_hash((string)$data['MatKhau'], PASSWORD_BCRYPT), $maNV]);
            }

            // Sync specialization rows cleanly without deleting if PK already assigned
            if ($data['LoaiNV'] === 'hdv') {
                $pdo->prepare('DELETE FROM TAI_XE WHERE MaNhanVien = ?')->execute([$maNV]);
                $exists = $pdo->prepare('SELECT 1 FROM HUONG_DAN_VIEN WHERE MaNhanVien = ?');
                $exists->execute([$maNV]);
                if ($exists->fetchColumn()) {
                    $pdo->prepare('UPDATE HUONG_DAN_VIEN SET BangCap = ?, KinhNghiem = ? WHERE MaNhanVien = ?')
                        ->execute([$data['BangCap'] ?: null, max(0, (int)($data['KinhNghiem'] ?? 0)), $maNV]);
                } else {
                    $pdo->prepare('INSERT INTO HUONG_DAN_VIEN (MaNhanVien, BangCap, KinhNghiem) VALUES (?, ?, ?)')
                        ->execute([$maNV, $data['BangCap'] ?: null, max(0, (int)($data['KinhNghiem'] ?? 0))]);
                }
            } elseif ($data['LoaiNV'] === 'taixe') {
                $pdo->prepare('DELETE FROM HUONG_DAN_VIEN WHERE MaNhanVien = ?')->execute([$maNV]);
                $exists = $pdo->prepare('SELECT 1 FROM TAI_XE WHERE MaNhanVien = ?');
                $exists->execute([$maNV]);
                if ($exists->fetchColumn()) {
                    $pdo->prepare('UPDATE TAI_XE SET SoHieuBangLai = ?, ThoiHan = ? WHERE MaNhanVien = ?')
                        ->execute([$data['SoHieuBangLai'], $data['ThoiHan'], $maNV]);
                } else {
                    $pdo->prepare('INSERT INTO TAI_XE (MaNhanVien, SoHieuBangLai, ThoiHan) VALUES (?, ?, ?)')
                        ->execute([$maNV, $data['SoHieuBangLai'], $data['ThoiHan']]);
                }
            } else {
                $pdo->prepare('DELETE FROM HUONG_DAN_VIEN WHERE MaNhanVien = ?')->execute([$maNV]);
                $pdo->prepare('DELETE FROM TAI_XE WHERE MaNhanVien = ?')->execute([$maNV]);
            }

            $pdo->commit();
            audit_log('STAFF_UPDATE', $maNV, "Cập nhật thông tin nhân viên {$data['HoTen']} ({$vaiTro})");
        } catch (\Throwable $ex) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $ex;
        }
    }

    public static function setStaffStatus(PDO $pdo, string $maNV, string $status): void
    {
        $pdo->prepare('UPDATE NHAN_VIEN SET TrangThai = ? WHERE MaNhanVien = ?')->execute([$status, $maNV]);
        audit_log('STAFF_STATUS', $maNV, "Chuyển trạng thái nhân sự sang '{$status}'");
    }

    public static function resetStaffPassword(PDO $pdo, string $maNV, string $plainPassword): void
    {
        $pdo->prepare('UPDATE NHAN_VIEN SET MatKhau = ? WHERE MaNhanVien = ?')
            ->execute([password_hash($plainPassword, PASSWORD_BCRYPT), $maNV]);
        audit_log('STAFF_RESET_PW', $maNV, 'Quản trị viên đặt lại mật khẩu nhân viên');
    }

    public static function listAssignedToursForStaff(PDO $pdo, string $maNV, bool $includeAllForManager = false): array
    {
        $where = $includeAllForManager ? '' : 'WHERE pc.MaNhanVien_HDV = ? OR pc.MaNhanVien_TX = ?';
        $sql = "
            SELECT pc.*, t.TenTour, t.SoNgay, t.SoDem, t.NgayKhoiHanh, t.NgayKetThuc, t.SoLuongToiDa, t.TrangThai AS TrangThaiTour,
                   hdv_nv.HoTen AS TenHDV, hdv_nv.SoDienThoai AS SdtHDV,
                   tx_nv.HoTen AS TenTX, tx_nv.SoDienThoai AS SdtTX,
                   pt.TenPhuongTien, pt.BienSoXe, pt.LoaiPhuongTien,
                   COALESCE((SELECT SUM(d.SoNguoi) FROM DON_DAT_TOUR d WHERE d.MaTour = t.MaTour AND d.TrangThai <> 'Đã hủy'), 0) AS TongKhach,
                   (SELECT COUNT(*) FROM DON_DAT_TOUR d WHERE d.MaTour = t.MaTour AND d.TrangThai <> 'Đã hủy') AS SoDonHoatDong
            FROM PHAN_CONG pc
            JOIN TOUR t ON pc.MaTour = t.MaTour
            JOIN NHAN_VIEN hdv_nv ON pc.MaNhanVien_HDV = hdv_nv.MaNhanVien
            JOIN NHAN_VIEN tx_nv ON pc.MaNhanVien_TX = tx_nv.MaNhanVien
            JOIN PHUONG_TIEN pt ON pc.MaPhuongTien = pt.MaPhuongTien
            {$where}
            ORDER BY t.NgayKhoiHanh ASC, pc.NgayPhanCong ASC
        ";
        $stmt = $pdo->prepare($sql);
        if ($includeAllForManager) {
            $stmt->execute();
        } else {
            $stmt->execute([$maNV, $maNV]);
        }
        return $stmt->fetchAll();
    }

    public static function getStaffTourManifest(PDO $pdo, string $maNV, string $maTour, bool $isManager = false): ?array
    {
        $tours = self::listAssignedToursForStaff($pdo, $maNV, $isManager);
        $assigned = null;
        foreach ($tours as $row) {
            if ($row['MaTour'] === $maTour) {
                $assigned = $row;
                break;
            }
        }
        if (!$assigned) {
            return null;
        }

        $stmtGuests = $pdo->prepare("
            SELECT d.MaDon, d.NgayDat, d.SoNguoi, d.TrangThai, kh.HoTen, kh.SoDienThoai, kh.Email,
                   hd.TrangThaiThanhToan
            FROM DON_DAT_TOUR d
            JOIN KHACH_HANG kh ON d.MaKH = kh.MaKH
            LEFT JOIN HOA_DON hd ON d.MaDon = hd.MaDon
            WHERE d.MaTour = ? AND d.TrangThai <> 'Đã hủy'
            ORDER BY d.NgayDat ASC
        ");
        $stmtGuests->execute([$maTour]);

        return [
            'assignment' => $assigned,
            'itinerary' => TourRepository::getTourItinerary($pdo, $maTour),
            'stays' => TourRepository::getTourStays($pdo, $maTour),
            'meals' => TourRepository::getTourMeals($pdo, $maTour),
            'guests' => $stmtGuests->fetchAll(),
        ];
    }

    public static function updateOwnProfile(PDO $pdo, string $maNV, string $sdt, string $email, string $diaChi): void
    {
        $stmt = $pdo->prepare('UPDATE NHAN_VIEN SET SoDienThoai = ?, Email = ?, DiaChi = ? WHERE MaNhanVien = ?');
        $stmt->execute([$sdt ?: null, $email ?: null, $diaChi ?: null, $maNV]);
        audit_log('STAFF_SELF_PROFILE', $maNV, 'Nhân viên cập nhật thông tin liên hệ');
    }

    public static function changeOwnPassword(PDO $pdo, string $maNV, string $currentPlain, string $newPlain): bool
    {
        $stmt = $pdo->prepare('SELECT MatKhau FROM NHAN_VIEN WHERE MaNhanVien = ?');
        $stmt->execute([$maNV]);
        $hash = (string)$stmt->fetchColumn();
        if (!password_verify($currentPlain, $hash)) {
            return false;
        }
        $pdo->prepare('UPDATE NHAN_VIEN SET MatKhau = ? WHERE MaNhanVien = ?')
            ->execute([password_hash($newPlain, PASSWORD_BCRYPT), $maNV]);
        audit_log('STAFF_SELF_PW', $maNV, 'Nhân viên tự đổi mật khẩu');
        return true;
    }
}
