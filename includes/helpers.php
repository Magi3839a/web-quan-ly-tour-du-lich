<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/db.php';

function e(?string $value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

function url(string $path = ''): string
{
    $clean = ltrim($path, '/');
    return BASE_URL . ($clean !== '' ? '/' . $clean : '');
}

function redirect(string $path): never
{
    if (preg_match('#^https?://#i', $path) || str_starts_with($path, BASE_URL)) {
        header('Location: ' . $path);
    } else {
        header('Location: ' . url($path));
    }
    exit;
}

function format_vnd($amount): string
{
    return number_format((float)$amount, 0, ',', '.') . ' đ';
}

function format_date(?string $date): string
{
    if (!$date) {
        return '-';
    }
    $ts = strtotime($date);
    return $ts ? date('d/m/Y', $ts) : $date;
}

function format_time_short(?string $time): string
{
    if (!$time) {
        return '';
    }
    return substr($time, 0, 5);
}

function set_flash(string $type, string $message): void
{
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

function get_flash(): ?array
{
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    if (!empty($_SESSION['flash'])) {
        $flash = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $flash;
    }
    return null;
}

function &held_code_locks(): array
{
    static $locks = [];
    return $locks;
}

function release_code_locks(PDO $pdo): void
{
    $locks =& held_code_locks();
    foreach (array_keys($locks) as $lockName) {
        try {
            $rel = $pdo->prepare('SELECT RELEASE_LOCK(?)');
            $rel->execute([$lockName]);
        } catch (Throwable $ex) {
        }
        unset($locks[$lockName]);
    }
}

/**
 * Generates sequential domain codes (e.g., DON07, HD07, TOUR07) with advisory locking
 * to avoid duplicate-key race conditions during concurrent submissions.
 */
function generate_code(PDO $pdo, string $table, string $column, string $prefix, int $padLength = 2, bool $holdUntilCommit = false): string
{
    if (!preg_match('/^[A-Za-z0-9_]+$/', $table) || !preg_match('/^[A-Za-z0-9_]+$/', $column)) {
        throw new InvalidArgumentException('Invalid identifier passed to generate_code');
    }

    $lockName = 'kakarot_code_' . strtolower($table . '_' . $column);
    $locks =& held_code_locks();
    if (!isset($locks[$lockName])) {
        $lockStmt = $pdo->prepare('SELECT GET_LOCK(?, 5)');
        $lockStmt->execute([$lockName]);
        $locks[$lockName] = true;
    }

    try {
        $sql = sprintf(
            "SELECT MAX(CAST(SUBSTRING(%s, %d) AS UNSIGNED)) AS max_num FROM %s WHERE %s REGEXP ?",
            $column,
            strlen($prefix) + 1,
            $table,
            $column
        );
        if ($pdo->inTransaction()) {
            $sql .= ' FOR UPDATE';
        }
        $stmt = $pdo->prepare($sql);
        $stmt->execute(['^' . preg_quote($prefix, '/') . '[0-9]+$']);
        $next = (int)$stmt->fetchColumn() + 1;
        return $prefix . str_pad((string)$next, $padLength, '0', STR_PAD_LEFT);
    } finally {
        if (!$holdUntilCommit) {
            try {
                $rel = $pdo->prepare('SELECT RELEASE_LOCK(?)');
                $rel->execute([$lockName]);
            } catch (Throwable $ex) {
            }
            unset($locks[$lockName]);
        }
    }
}

function get_tour_remaining_seats(PDO $pdo, string $maTour): int
{
    $stmt = $pdo->prepare("
        SELECT GREATEST(
            t.SoLuongToiDa - COALESCE(
                (SELECT SUM(d.SoNguoi) FROM DON_DAT_TOUR d WHERE d.MaTour = t.MaTour AND d.TrangThai <> 'Đã hủy'),
                0
            ),
            0
        ) AS ConCho
        FROM TOUR t
        WHERE t.MaTour = ?
    ");
    $stmt->execute([$maTour]);
    $val = $stmt->fetchColumn();
    return $val === false ? 0 : (int)$val;
}

function friendly_db_error(PDOException $ex): string
{
    $msg = $ex->getMessage();
    $code = (int)($ex->errorInfo[1] ?? 0);

    if ($code === 1644) {
        if (preg_match('/1644\s+(.+)$/u', $msg, $m)) {
            return trim($m[1]);
        }
        return $msg;
    }
    if ($code === 1062) {
        if (str_contains($msg, 'uq_nhanvien_tendangnhap') || str_contains($msg, 'TenDangNhap')) {
            return 'Tên đăng nhập này đã được sử dụng trong hệ thống.';
        }
        if (str_contains($msg, 'Email')) {
            return 'Email này đã tồn tại trong hệ thống.';
        }
        if (str_contains($msg, 'SoCCCD')) {
            return 'Số CCCD đã được sử dụng cho hồ sơ khác.';
        }
        if (str_contains($msg, 'BienSoXe')) {
            return 'Biển số xe đã tồn tại.';
        }
        if (str_contains($msg, 'uq_thamquan')) {
            return 'Địa điểm này đã có trong ngày tham quan được chọn.';
        }
        if (str_contains($msg, 'uq_o_tour_ks')) {
            return 'Khách sạn này đã được gắn cho tour.';
        }
        return 'Dữ liệu bị trùng lặp khóa duy nhất, vui lòng kiểm tra lại.';
    }
    if ($code === 1451 || $code === 1452) {
        return 'Dữ liệu đang được liên kết ở nghiệp vụ khác nên không thể xóa hoặc thay đổi trực tiếp.';
    }
    return 'Lỗi xử lý dữ liệu: ' . $msg;
}

function handle_tour_image_upload(array $file, string $targetDir = ''): ?string
{
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
        return null;
    }
    if ($targetDir === '') {
        $targetDir = dirname(__DIR__) . '/assets/uploads/tours';
    }
    $allowed = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
    ];
    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = $finfo->file($file['tmp_name']);
    if (!isset($allowed[$mime])) {
        throw new RuntimeException('Chỉ hỗ trợ ảnh định dạng JPG, PNG hoặc WEBP.');
    }
    if (($file['size'] ?? 0) > 5 * 1024 * 1024) {
        throw new RuntimeException('Kích thước ảnh không được vượt quá 5MB.');
    }
    if (!is_dir($targetDir)) {
        mkdir($targetDir, 0775, true);
    }
    $fileName = 'tour_' . date('Ymd_His') . '_' . bin2hex(random_bytes(3)) . '.' . $allowed[$mime];
    $dest = rtrim($targetDir, '/\\') . DIRECTORY_SEPARATOR . $fileName;
    if (!move_uploaded_file($file['tmp_name'], $dest)) {
        throw new RuntimeException('Không thể lưu tệp hình ảnh tải lên.');
    }
    return 'assets/uploads/tours/' . $fileName;
}

function badge_status_class(string $status): string
{
    return match ($status) {
        'Đang mở bán', 'Hoạt động', 'Đang làm việc', 'Sẵn sàng', 'Đã thanh toán', 'Đã xác nhận', 'Hoàn thành' => 'badge-soft-success',
        'Chờ xác nhận', 'Chưa thanh toán', 'Đang phục vụ', 'Đang chạy' => 'badge-soft-warning',
        'Đã hủy', 'Tạm khóa', 'Ngưng hoạt động', 'Nghỉ việc', 'Bảo trì' => 'badge-soft-danger',
        default => 'badge-soft-neutral',
    };
}

function payment_signature(string $maHoaDon, float $amount, string $ref, string $status): string
{
    $payload = $maHoaDon . '|' . number_format($amount, 2, '.', '') . '|' . $ref . '|' . $status;
    return hash_hmac('sha256', $payload, PAYMENT_HMAC_SECRET);
}
