<?php
declare(strict_types=1);

namespace App\Repositories;

use PDO;

final class AccountRepository
{
    public static function findLoginCandidate(PDO $pdo, string $username): ?array
    {
        $stmtKh = $pdo->prepare('SELECT * FROM KHACH_HANG WHERE TenDangNhap = ? LIMIT 1');
        $stmtKh->execute([$username]);
        $kh = $stmtKh->fetch();
        if ($kh) {
            return [
                'AccountType' => 'customer',
                'AccountId' => $kh['MaKH'],
                'MaKH' => $kh['MaKH'],
                'MaNhanVien' => null,
                'HoTen' => $kh['HoTen'],
                'TenDangNhap' => $kh['TenDangNhap'],
                'MatKhau' => $kh['MatKhau'],
                'VaiTro' => $kh['VaiTro'],
                'Email' => $kh['Email'],
                'SoDienThoai' => $kh['SoDienThoai'],
                'DiaChi' => $kh['DiaChi'],
                'TrangThai' => $kh['TrangThai'],
                'IsActive' => ($kh['TrangThai'] === 'Hoạt động'),
            ];
        }

        $stmtNv = $pdo->prepare('SELECT * FROM NHAN_VIEN WHERE TenDangNhap = ? LIMIT 1');
        $stmtNv->execute([$username]);
        $nv = $stmtNv->fetch();
        if ($nv && !empty($nv['MatKhau'])) {
            return [
                'AccountType' => 'staff',
                'AccountId' => $nv['MaNhanVien'],
                'MaKH' => null,
                'MaNhanVien' => $nv['MaNhanVien'],
                'HoTen' => $nv['HoTen'],
                'TenDangNhap' => $nv['TenDangNhap'],
                'MatKhau' => $nv['MatKhau'],
                'VaiTro' => $nv['VaiTro'],
                'Email' => $nv['Email'],
                'SoDienThoai' => $nv['SoDienThoai'],
                'DiaChi' => $nv['DiaChi'],
                'TrangThai' => $nv['TrangThai'],
                'IsActive' => ($nv['TrangThai'] === 'Đang làm việc'),
            ];
        }

        return null;
    }

    public static function loadSessionPayload(PDO $pdo, string $accountType, string $accountId): ?array
    {
        if ($accountType === 'staff') {
            $stmt = $pdo->prepare('SELECT MaNhanVien, HoTen, TenDangNhap, VaiTro, Email, SoDienThoai, DiaChi, TrangThai FROM NHAN_VIEN WHERE MaNhanVien = ? LIMIT 1');
            $stmt->execute([$accountId]);
            $nv = $stmt->fetch();
            if (!$nv) {
                return null;
            }
            return [
                'AccountType' => 'staff',
                'AccountId' => $nv['MaNhanVien'],
                'MaKH' => null,
                'MaNhanVien' => $nv['MaNhanVien'],
                'HoTen' => $nv['HoTen'],
                'TenDangNhap' => $nv['TenDangNhap'],
                'VaiTro' => $nv['VaiTro'],
                'Email' => $nv['Email'],
                'SoDienThoai' => $nv['SoDienThoai'],
                'DiaChi' => $nv['DiaChi'],
                'TrangThai' => $nv['TrangThai'],
            ];
        }

        $stmt = $pdo->prepare('SELECT MaKH, HoTen, TenDangNhap, VaiTro, Email, SoDienThoai, DiaChi, TrangThai FROM KHACH_HANG WHERE MaKH = ? LIMIT 1');
        $stmt->execute([$accountId]);
        $kh = $stmt->fetch();
        if (!$kh) {
            return null;
        }
        return [
            'AccountType' => 'customer',
            'AccountId' => $kh['MaKH'],
            'MaKH' => $kh['MaKH'],
            'MaNhanVien' => null,
            'HoTen' => $kh['HoTen'],
            'TenDangNhap' => $kh['TenDangNhap'],
            'VaiTro' => $kh['VaiTro'],
            'Email' => $kh['Email'],
            'SoDienThoai' => $kh['SoDienThoai'],
            'DiaChi' => $kh['DiaChi'],
            'TrangThai' => $kh['TrangThai'],
        ];
    }

    public static function usernameExistsAnywhere(PDO $pdo, string $username, string $excludeType = '', string $excludeId = ''): bool
    {
        $sqlKh = 'SELECT MaKH FROM KHACH_HANG WHERE TenDangNhap = ?';
        $paramsKh = [$username];
        if ($excludeType === 'customer' && $excludeId !== '') {
            $sqlKh .= ' AND MaKH <> ?';
            $paramsKh[] = $excludeId;
        }
        $stmt = $pdo->prepare($sqlKh . ' LIMIT 1');
        $stmt->execute($paramsKh);
        if ($stmt->fetchColumn()) {
            return true;
        }

        $sqlNv = 'SELECT MaNhanVien FROM NHAN_VIEN WHERE TenDangNhap = ?';
        $paramsNv = [$username];
        if ($excludeType === 'staff' && $excludeId !== '') {
            $sqlNv .= ' AND MaNhanVien <> ?';
            $paramsNv[] = $excludeId;
        }
        $stmt2 = $pdo->prepare($sqlNv . ' LIMIT 1');
        $stmt2->execute($paramsNv);
        return (bool)$stmt2->fetchColumn();
    }

    public static function registerCustomer(PDO $pdo, array $data): string
    {
        $pdo->beginTransaction();
        try {
            $maKH = generate_code($pdo, 'KHACH_HANG', 'MaKH', 'KH', 2, true);
            $stmt = $pdo->prepare("
                INSERT INTO KHACH_HANG (MaKH, HoTen, NgaySinh, GioiTinh, SoDienThoai, DiaChi, Email, TenDangNhap, MatKhau, VaiTro, TrangThai)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 'Khách hàng', 'Hoạt động')
            ");
            $stmt->execute([
                $maKH,
                $data['HoTen'],
                $data['NgaySinh'] ?: null,
                $data['GioiTinh'] ?: null,
                $data['SoDienThoai'],
                $data['DiaChi'],
                $data['Email'],
                $data['TenDangNhap'],
                password_hash($data['MatKhau'], PASSWORD_BCRYPT),
            ]);
            $pdo->commit();
            release_code_locks($pdo);
            audit_log('CUSTOMER_REGISTER', $maKH, "Đăng ký tài khoản mới {$data['TenDangNhap']}");
            return $maKH;
        } catch (\Throwable $ex) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            release_code_locks($pdo);
            throw $ex;
        }
    }

    public static function countCustomers(PDO $pdo, string $keyword = ''): int
    {
        $where = '';
        $params = [];
        if ($keyword !== '') {
            $where = 'WHERE kh.MaKH LIKE ? OR kh.HoTen LIKE ? OR kh.TenDangNhap LIKE ? OR kh.Email LIKE ? OR kh.SoDienThoai LIKE ?';
            $kw = '%' . $keyword . '%';
            array_push($params, $kw, $kw, $kw, $kw, $kw);
        }
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM KHACH_HANG kh {$where}");
        $stmt->execute($params);
        return (int)$stmt->fetchColumn();
    }

    public static function listCustomers(PDO $pdo, string $keyword = '', int $limit = 15, int $offset = 0): array
    {
        $where = '';
        $params = [];
        if ($keyword !== '') {
            $where = 'WHERE kh.MaKH LIKE ? OR kh.HoTen LIKE ? OR kh.TenDangNhap LIKE ? OR kh.Email LIKE ? OR kh.SoDienThoai LIKE ?';
            $kw = '%' . $keyword . '%';
            array_push($params, $kw, $kw, $kw, $kw, $kw);
        }
        $sql = "
            SELECT kh.*,
                   (SELECT COUNT(*) FROM DON_DAT_TOUR d WHERE d.MaKH = kh.MaKH) AS SoDon
            FROM KHACH_HANG kh
            {$where}
            ORDER BY kh.MaKH ASC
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

    public static function updateCustomerByAdmin(PDO $pdo, string $maKH, array $data): void
    {
        $stmt = $pdo->prepare('
            UPDATE KHACH_HANG
            SET HoTen = ?, NgaySinh = ?, GioiTinh = ?, SoDienThoai = ?, Email = ?, DiaChi = ?, VaiTro = ?
            WHERE MaKH = ?
        ');
        $stmt->execute([
            $data['HoTen'],
            $data['NgaySinh'] ?: null,
            $data['GioiTinh'] ?: null,
            $data['SoDienThoai'] ?: null,
            $data['Email'] ?: null,
            $data['DiaChi'] ?: null,
            $data['VaiTro'],
            $maKH,
        ]);
        audit_log('ADMIN_CUSTOMER_UPDATE', $maKH, "Cập nhật hồ sơ khách hàng {$data['HoTen']}");
    }

    public static function resetCustomerPassword(PDO $pdo, string $maKH, string $newPlainPassword): void
    {
        $stmt = $pdo->prepare('UPDATE KHACH_HANG SET MatKhau = ? WHERE MaKH = ?');
        $stmt->execute([password_hash($newPlainPassword, PASSWORD_BCRYPT), $maKH]);
        audit_log('ADMIN_CUSTOMER_RESET_PW', $maKH, 'Đặt lại mật khẩu tài khoản');
    }

    public static function setCustomerStatus(PDO $pdo, string $maKH, string $newStatus): void
    {
        $stmt = $pdo->prepare('UPDATE KHACH_HANG SET TrangThai = ? WHERE MaKH = ?');
        $stmt->execute([$newStatus, $maKH]);
        audit_log('ADMIN_CUSTOMER_STATUS', $maKH, "Chuyển trạng thái tài khoản sang '{$newStatus}'");
    }
}
