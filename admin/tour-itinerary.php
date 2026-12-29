<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/admin_layout.php';

require_admin();
$pdo = get_db();

$maTour = trim((string)($_GET['id'] ?? $_POST['ma_tour'] ?? ''));
$stmtTour = $pdo->prepare('SELECT * FROM TOUR WHERE MaTour = ?');
$stmtTour->execute([$maTour]);
$tour = $stmtTour->fetch();

if (!$tour) {
    set_flash('warning', 'Không tìm thấy tour cần quản lý lịch trình.');
    redirect('admin/tours.php');
}

/**
 * Helper: ensure a NGAY milestone exists when adding an unseeded day inline.
 */
$ensureDayExists = static function (PDO $pdo, int $ngayThu, string $customTitle = '', string $customDesc = ''): void {
    $chk = $pdo->prepare('SELECT NgayThu FROM NGAY WHERE NgayThu = ?');
    $chk->execute([$ngayThu]);
    if ($chk->fetchColumn() !== false) {
        return;
    }
    $title = trim($customTitle) !== '' ? trim($customTitle) : "Lịch trình Ngày {$ngayThu}";
    $desc = trim($customDesc);
    $ins = $pdo->prepare('INSERT INTO NGAY (NgayThu, TieuDe, NoiDung) VALUES (?, ?, ?)');
    $ins->execute([$ngayThu, $title, $desc]);
};

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = $_POST['action'] ?? '';
    try {
        if ($action === 'add_visit') {
            $pdo->beginTransaction();

            $ngayVal = trim((string)($_POST['ngay_thu'] ?? '1'));
            if ($ngayVal === '__new__') {
                $ngayThu = max(1, (int)($_POST['ngay_thu_moi'] ?? 1));
                $ensureDayExists($pdo, $ngayThu, (string)($_POST['tieu_de_ngay_moi'] ?? ''));
            } else {
                $ngayThu = max(1, (int)$ngayVal);
            }

            $ddVal = trim((string)($_POST['ma_dia_diem'] ?? ''));
            $isNewDest = ($ddVal === '__new__');
            if ($isNewDest) {
                $tenDD = trim((string)($_POST['ten_dd_moi'] ?? ''));
                $tinhThanh = trim((string)($_POST['tinh_thanh_moi'] ?? ''));
                $moTaDD = trim((string)($_POST['mo_ta_dd_moi'] ?? ''));
                if ($tenDD === '' || $tinhThanh === '') {
                    throw new RuntimeException('Vui lòng nhập đầy đủ Tên địa điểm và Tỉnh/Thành phố.');
                }
                $maDiaDiem = generate_code($pdo, 'DIA_DIEM', 'MaDiaDiem', 'DD', 2, true);
                $insDD = $pdo->prepare('INSERT INTO DIA_DIEM (MaDiaDiem, TenDiaDiem, TinhThanh, MoTa) VALUES (?, ?, ?, ?)');
                $insDD->execute([$maDiaDiem, $tenDD, $tinhThanh, $moTaDD]);
                $destNote = "tạo mới {$tenDD} ({$maDiaDiem})";
            } else {
                if ($ddVal === '') {
                    throw new RuntimeException('Vui lòng chọn địa điểm tham quan.');
                }
                $maDiaDiem = $ddVal;
                $destNote = $maDiaDiem;
            }

            $ins = $pdo->prepare('
                INSERT INTO THAM_QUAN (MaTour, NgayThu, MaDiaDiem, ThoiGianBatDau, ThoiGianKetThuc, GhiChu)
                VALUES (?, ?, ?, ?, ?, ?)
            ');
            $ins->execute([
                $maTour,
                $ngayThu,
                $maDiaDiem,
                $_POST['gio_bat_dau'] ?: null,
                $_POST['gio_ket_thuc'] ?: null,
                trim((string)($_POST['ghi_chu'] ?? '')),
            ]);

            $pdo->commit();
            release_code_locks($pdo);
            audit_log('ADMIN_ITINERARY_ADD_VISIT', $maTour, "Ngày {$ngayThu}: thêm điểm tham quan ({$destNote})");
            set_flash('success', 'Đã thêm điểm tham quan vào lịch trình' . ($isNewDest ? ' và lưu địa điểm mới vào danh mục.' : '.'));
        } elseif ($action === 'del_visit') {
            $ngayThu = (int)$_POST['ngay_thu'];
            $maDD = trim((string)$_POST['ma_dia_diem']);
            $pdo->prepare('DELETE FROM THAM_QUAN WHERE MaTour = ? AND NgayThu = ? AND MaDiaDiem = ?')
                ->execute([$maTour, $ngayThu, $maDD]);
            audit_log('ADMIN_ITINERARY_DEL_VISIT', $maTour, "Ngày {$ngayThu}: xóa điểm {$maDD}");
            set_flash('info', 'Đã xóa điểm tham quan khỏi lịch trình.');
        } elseif ($action === 'add_stay') {
            $pdo->beginTransaction();

            $ksVal = trim((string)($_POST['ma_khach_san'] ?? ''));
            if ($ksVal === '__new__') {
                $tenKS = trim((string)($_POST['ten_ks_moi'] ?? ''));
                $maLoaiKS = trim((string)($_POST['ma_loai_ks_moi'] ?? ''));
                if ($tenKS === '' || $maLoaiKS === '') {
                    throw new RuntimeException('Vui lòng nhập Tên khách sạn và chọn Loại khách sạn.');
                }
                $maKS = generate_code($pdo, 'KHACH_SAN', 'MaKhachSan', 'KS', 2, true);
                $insKS = $pdo->prepare('INSERT INTO KHACH_SAN (MaKhachSan, TenKhachSan, DiaChi, SoDienThoai, SoPhong, HangSao, MoTa, MaLoaiKS) VALUES (?, ?, ?, ?, ?, ?, ?, ?)');
                $insKS->execute([
                    $maKS,
                    $tenKS,
                    trim((string)($_POST['dia_chi_ks_moi'] ?? '')),
                    trim((string)($_POST['sdt_ks_moi'] ?? '')),
                    max(1, (int)($_POST['so_phong_ks_moi'] ?? 50)),
                    max(1, min(5, (int)($_POST['hang_sao_moi'] ?? 4))),
                    'Khách sạn bổ sung từ lịch trình tour',
                    $maLoaiKS,
                ]);
            } else {
                $maKS = $ksVal;
            }

            $lpVal = trim((string)($_POST['ma_loai_phong'] ?? ''));
            if ($lpVal === '__new__') {
                $tenLP = trim((string)($_POST['ten_lp_moi'] ?? ''));
                if ($tenLP === '') {
                    throw new RuntimeException('Vui lòng nhập Tên loại phòng mới.');
                }
                $maLP = generate_code($pdo, 'LOAI_PHONG', 'MaLoaiPhong', 'LP', 2, true);
                $insLP = $pdo->prepare('INSERT INTO LOAI_PHONG (MaLoaiPhong, TenLoaiPhong, SucChua, DonGia, MoTa) VALUES (?, ?, ?, ?, ?)');
                $insLP->execute([
                    $maLP,
                    $tenLP,
                    max(1, (int)($_POST['suc_chua_moi'] ?? 2)),
                    max(0, (float)($_POST['don_gia_moi'] ?? 1200000)),
                    trim((string)($_POST['mo_ta_lp_moi'] ?? '')),
                ]);
            } else {
                $maLP = $lpVal;
            }

            $ins = $pdo->prepare('
                INSERT INTO O (MaTour, MaKhachSan, MaLoaiPhong, NgayNhanPhong, NgayTraPhong, GhiChu)
                VALUES (?, ?, ?, ?, ?, ?)
            ');
            $ins->execute([
                $maTour,
                $maKS,
                $maLP,
                $_POST['ngay_nhan_phong'],
                $_POST['ngay_tra_phong'],
                trim((string)($_POST['ghi_chu'] ?? '')),
            ]);

            $pdo->commit();
            release_code_locks($pdo);
            audit_log('ADMIN_ITINERARY_ADD_STAY', $maTour, "Thêm lưu trú {$maKS} / {$maLP}");
            set_flash('success', 'Đã thêm thông tin lưu trú khách sạn và loại phòng.');
        } elseif ($action === 'del_stay') {
            $maKS = trim((string)$_POST['ma_khach_san']);
            $maLP = trim((string)$_POST['ma_loai_phong']);
            $pdo->prepare('DELETE FROM O WHERE MaTour = ? AND MaKhachSan = ? AND MaLoaiPhong = ?')
                ->execute([$maTour, $maKS, $maLP]);
            audit_log('ADMIN_ITINERARY_DEL_STAY', $maTour, "Xóa lưu trú {$maKS} / {$maLP}");
            set_flash('info', 'Đã xóa nơi lưu trú khỏi tour.');
        } elseif ($action === 'add_meal') {
            $pdo->beginTransaction();

            $ngayVal = trim((string)($_POST['ngay_thu'] ?? '1'));
            if ($ngayVal === '__new__') {
                $ngayThu = max(1, (int)($_POST['ngay_thu_moi'] ?? 1));
                $ensureDayExists($pdo, $ngayThu, (string)($_POST['tieu_de_ngay_moi'] ?? ''));
            } else {
                $ngayThu = max(1, (int)$ngayVal);
            }

            $nhVal = trim((string)($_POST['ma_nha_hang'] ?? ''));
            if ($nhVal === '__new__') {
                $tenNH = trim((string)($_POST['ten_nh_moi'] ?? ''));
                if ($tenNH === '') {
                    throw new RuntimeException('Vui lòng nhập Tên nhà hàng mới.');
                }
                $maNH = generate_code($pdo, 'NHA_HANG', 'MaNhaHang', 'NH', 2, true);
                $insNH = $pdo->prepare("INSERT INTO NHA_HANG (MaNhaHang, TenNhaHang, DiaChi, SoDienThoai, LoaiAmThuc, MoTa, TrangThai) VALUES (?, ?, ?, ?, ?, ?, 'Hoạt động')");
                $insNH->execute([
                    $maNH,
                    $tenNH,
                    trim((string)($_POST['dia_chi_nh_moi'] ?? '')),
                    trim((string)($_POST['sdt_nh_moi'] ?? '')),
                    trim((string)($_POST['loai_am_thuc_moi'] ?? 'Đặc sản địa phương')),
                    'Nhà hàng bổ sung từ lịch trình tour',
                ]);
            } else {
                $maNH = $nhVal;
            }

            $tdVal = trim((string)($_POST['ma_thuc_don'] ?? ''));
            if ($tdVal === '__new__') {
                $tenTD = trim((string)($_POST['ten_td_moi'] ?? ''));
                if ($tenTD === '') {
                    throw new RuntimeException('Vui lòng nhập Tên thực đơn mới.');
                }
                $maTD = generate_code($pdo, 'THUC_DON', 'MaThucDon', 'TD', 2, true);
                $insTD = $pdo->prepare('INSERT INTO THUC_DON (MaThucDon, TenThucDon, MoTa) VALUES (?, ?, ?)');
                $insTD->execute([
                    $maTD,
                    $tenTD,
                    trim((string)($_POST['mo_ta_td_moi'] ?? '')),
                ]);
            } else {
                $maTD = $tdVal;
            }

            $buaAn = trim((string)$_POST['bua_an']);
            $ins = $pdo->prepare('
                INSERT INTO CHI_TIET_AN_UONG (MaTour, NgayThu, MaNhaHang, MaThucDon, BuaAn, NgayAn, SoLuongSuat, GhiChu)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?)
            ');
            $ins->execute([
                $maTour,
                $ngayThu,
                $maNH,
                $maTD,
                $buaAn,
                $_POST['ngay_an'] ?: null,
                max(1, (int)$_POST['so_luong_suat']),
                trim((string)($_POST['ghi_chu'] ?? '')),
            ]);

            $pdo->commit();
            release_code_locks($pdo);
            audit_log('ADMIN_ITINERARY_ADD_MEAL', $maTour, "Ngày {$ngayThu} ({$buaAn}): {$maNH} - {$maTD}");
            set_flash('success', 'Đã thêm kế hoạch bữa ăn vào lịch trình.');
        } elseif ($action === 'del_meal') {
            $ngayThu = (int)$_POST['ngay_thu'];
            $maNH = trim((string)$_POST['ma_nha_hang']);
            $maTD = trim((string)$_POST['ma_thuc_don']);
            $buaAn = trim((string)$_POST['bua_an']);
            $pdo->prepare('DELETE FROM CHI_TIET_AN_UONG WHERE MaTour = ? AND NgayThu = ? AND MaNhaHang = ? AND MaThucDon = ? AND BuaAn = ?')
                ->execute([$maTour, $ngayThu, $maNH, $maTD, $buaAn]);
            audit_log('ADMIN_ITINERARY_DEL_MEAL', $maTour, "Ngày {$ngayThu} ({$buaAn}): xóa bữa ăn");
            set_flash('info', 'Đã xóa kế hoạch bữa ăn.');
        }
    } catch (\RuntimeException $ex) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        release_code_locks($pdo);
        set_flash('danger', $ex->getMessage());
    } catch (PDOException $ex) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        release_code_locks($pdo);
        set_flash('danger', friendly_db_error($ex));
    }
    redirect('admin/tour-itinerary.php?id=' . urlencode($maTour));
}

$days = $pdo->query('SELECT * FROM NGAY ORDER BY NgayThu ASC')->fetchAll();
$destinations = $pdo->query('SELECT * FROM DIA_DIEM ORDER BY TinhThanh, TenDiaDiem')->fetchAll();
$hotels = $pdo->query('SELECT * FROM KHACH_SAN ORDER BY TenKhachSan')->fetchAll();
$hotelTypes = $pdo->query('SELECT * FROM LOAI_KHACH_SAN ORDER BY MaLoaiKS')->fetchAll();
$roomTypes = $pdo->query('SELECT * FROM LOAI_PHONG ORDER BY DonGia ASC')->fetchAll();
$restaurants = $pdo->query('SELECT * FROM NHA_HANG ORDER BY TenNhaHang')->fetchAll();
$menus = $pdo->query('SELECT * FROM THUC_DON ORDER BY TenThucDon')->fetchAll();

$visits = $pdo->prepare('
    SELECT tq.*, dd.TenDiaDiem, dd.TinhThanh
    FROM THAM_QUAN tq
    JOIN DIA_DIEM dd ON tq.MaDiaDiem = dd.MaDiaDiem
    WHERE tq.MaTour = ?
    ORDER BY tq.NgayThu, tq.ThoiGianBatDau
');
$visits->execute([$maTour]);
$visitList = $visits->fetchAll();

$assignStmt = $pdo->prepare('
    SELECT pc.*, nv1.HoTen AS TenHDV, nv2.HoTen AS TenTX, pt.TenPhuongTien, pt.BienSoXe
    FROM PHAN_CONG pc
    JOIN HUONG_DAN_VIEN hdv ON pc.MaNhanVien_HDV = hdv.MaNhanVien
    JOIN NHAN_VIEN nv1 ON hdv.MaNhanVien = nv1.MaNhanVien
    JOIN TAI_XE tx ON pc.MaNhanVien_TX = tx.MaNhanVien
    JOIN NHAN_VIEN nv2 ON tx.MaNhanVien = nv2.MaNhanVien
    JOIN PHUONG_TIEN pt ON pc.MaPhuongTien = pt.MaPhuongTien
    WHERE pc.MaTour = ?
');
$assignStmt->execute([$maTour]);
$tourAssignments = $assignStmt->fetchAll();

$stays = $pdo->prepare('
    SELECT o.*, ks.TenKhachSan, lp.TenLoaiPhong, lp.DonGia
    FROM O o
    JOIN KHACH_SAN ks ON o.MaKhachSan = ks.MaKhachSan
    JOIN LOAI_PHONG lp ON o.MaLoaiPhong = lp.MaLoaiPhong
    WHERE o.MaTour = ?
');
$stays->execute([$maTour]);
$stayList = $stays->fetchAll();

$meals = $pdo->prepare('
    SELECT ct.*, nh.TenNhaHang, td.TenThucDon
    FROM CHI_TIET_AN_UONG ct
    JOIN NHA_HANG nh ON ct.MaNhaHang = nh.MaNhaHang
    JOIN THUC_DON td ON ct.MaThucDon = td.MaThucDon
    WHERE ct.MaTour = ?
    ORDER BY ct.NgayThu, ct.NgayAn
');
$meals->execute([$maTour]);
$mealList = $meals->fetchAll();

$nextDayDefault = count($days) + 1;

render_admin_header('Lịch trình Tour ' . $tour['MaTour'], 'tours');
?>

<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <div>
        <h6 class="fw-bold mb-0"><?= e($tour['TenTour']) ?></h6>
        <span class="small text-secondary"><?= (int)$tour['SoNgay'] ?> ngày <?= (int)$tour['SoDem'] ?> đêm | Khởi hành: <?= e(format_date($tour['NgayKhoiHanh'])) ?></span>
    </div>
    <div class="d-flex gap-2">
        <a href="<?= e(url('admin/tour-form.php?id=' . urlencode($maTour))) ?>" class="btn btn-outline-secondary btn-sm rounded-pill px-3">Sửa tour</a>
        <a href="<?= e(url('admin/tours.php')) ?>" class="btn btn-secondary btn-sm rounded-pill px-3">Danh sách tour</a>
    </div>
</div>

<div class="alert alert-light border shadow-sm rounded-4 d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4 small">
    <div>
        <span class="fw-bold text-dark me-2"><i class="bi bi-bus-front me-1 text-primary"></i>Phân công điều hành tour:</span>
        <?php if (empty($tourAssignments)): ?>
            <span class="text-muted">Chưa phân công HDV, tài xế và phương tiện.</span>
        <?php else: ?>
            <?php foreach ($tourAssignments as $ta): ?>
                <span class="badge text-bg-white border text-dark fw-normal me-1">
                    HDV: <strong><?= e($ta['TenHDV']) ?></strong> | Tài xế: <strong><?= e($ta['TenTX']) ?></strong> | Phương tiện: <strong><?= e($ta['TenPhuongTien']) ?> (<?= e($ta['BienSoXe']) ?>)</strong>
                </span>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
    <a href="<?= e(url('admin/assignments.php')) ?>" class="btn btn-outline-primary btn-sm rounded-pill px-3">Quản lý phân công</a>
</div>

<!-- 1. Diem tham quan -->
<div class="row g-4 mb-4">
    <div class="col-lg-8">
        <div class="card border-0 shadow-sm rounded-4 overflow-hidden bg-white h-100">
            <div class="card-header bg-white py-3 fw-bold">1. Điểm tham quan theo ngày</div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0 small">
                    <thead class="table-light">
                        <tr>
                            <th class="ps-3">Ngày</th>
                            <th>Địa điểm</th>
                            <th>Khung giờ</th>
                            <th>Ghi chú</th>
                            <th class="pe-3 text-end">Xóa</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($visitList)): ?>
                            <tr><td colspan="5" class="text-center text-muted py-3">Chưa có điểm tham quan.</td></tr>
                        <?php endif; ?>
                        <?php foreach ($visitList as $v): ?>
                            <tr>
                                <td class="ps-3 fw-bold">Ngày <?= (int)$v['NgayThu'] ?></td>
                                <td><?= e($v['TenDiaDiem']) ?> <span class="text-muted">(<?= e($v['TinhThanh']) ?>)</span></td>
                                <td><?= e(format_time_short($v['ThoiGianBatDau'])) ?> - <?= e(format_time_short($v['ThoiGianKetThuc'])) ?></td>
                                <td><?= e($v['GhiChu']) ?></td>
                                <td class="pe-3 text-end">
                                    <form method="post" class="d-inline">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="action" value="del_visit">
                                        <input type="hidden" name="ngay_thu" value="<?= (int)$v['NgayThu'] ?>">
                                        <input type="hidden" name="ma_dia_diem" value="<?= e($v['MaDiaDiem']) ?>">
                                        <button class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    <div class="col-lg-4">
        <div class="card border-0 shadow-sm rounded-4 p-3 bg-white">
            <h6 class="fw-bold mb-3">Thêm điểm tham quan</h6>
            <form method="post">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="add_visit">

                <div class="mb-2">
                    <label class="form-label small fw-semibold" for="visitDaySelect">Ngày thứ</label>
                    <select id="visitDaySelect" name="ngay_thu" class="form-select form-select-sm" data-custom-target="visitDayCustomPane" required>
                        <?php foreach ($days as $d): ?>
                            <option value="<?= (int)$d['NgayThu'] ?>">Ngày <?= (int)$d['NgayThu'] ?>: <?= e($d['TieuDe']) ?></option>
                        <?php endforeach; ?>
                        <optgroup label="Tạo mới">
                            <option value="__new__">+ Tự nhập mốc ngày mới...</option>
                        </optgroup>
                    </select>
                    <div id="visitDayCustomPane" class="border-start border-3 border-primary ps-2 mt-2" hidden>
                        <div class="row g-1">
                            <div class="col-4">
                                <input type="number" name="ngay_thu_moi" value="<?= $nextDayDefault ?>" min="1" class="form-control form-control-sm" placeholder="Ngày #" data-req="1" disabled>
                            </div>
                            <div class="col-8">
                                <input type="text" name="tieu_de_ngay_moi" class="form-control form-control-sm" placeholder="Tiêu đề ngày mới" data-req="1" disabled>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="mb-2">
                    <label class="form-label small fw-semibold" for="visitDestSelect">Địa điểm</label>
                    <select id="visitDestSelect" name="ma_dia_diem" class="form-select form-select-sm" data-custom-target="visitDestCustomPane" required>
                        <?php foreach ($destinations as $dd): ?>
                            <option value="<?= e($dd['MaDiaDiem']) ?>"><?= e($dd['TenDiaDiem']) ?> (<?= e($dd['TinhThanh']) ?>)</option>
                        <?php endforeach; ?>
                        <optgroup label="Tạo mới">
                            <option value="__new__">+ Tự nhập địa điểm mới...</option>
                        </optgroup>
                    </select>
                    <div id="visitDestCustomPane" class="border-start border-3 border-primary ps-2 mt-2" hidden>
                        <input type="text" name="ten_dd_moi" class="form-control form-control-sm mb-1" placeholder="Tên địa điểm mới *" data-req="1" disabled>
                        <input type="text" name="tinh_thanh_moi" class="form-control form-control-sm mb-1" placeholder="Tỉnh / Thành phố *" data-req="1" disabled>
                        <input type="text" name="mo_ta_dd_moi" class="form-control form-control-sm" placeholder="Mô tả điểm tham quan (tùy chọn)" disabled>
                    </div>
                </div>

                <div class="row g-2 mb-2">
                    <div class="col-6">
                        <label class="form-label small">Từ giờ</label>
                        <input type="time" name="gio_bat_dau" value="08:00" class="form-control form-control-sm">
                    </div>
                    <div class="col-6">
                        <label class="form-label small">Đến giờ</label>
                        <input type="time" name="gio_ket_thuc" value="11:30" class="form-control form-control-sm">
                    </div>
                </div>
                <div class="mb-3">
                    <label class="form-label small">Ghi chú</label>
                    <input type="text" name="ghi_chu" class="form-control form-control-sm" placeholder="Hoạt động tham quan...">
                </div>
                <button class="btn btn-primary btn-sm rounded-pill w-100">Thêm điểm tham quan</button>
            </form>
        </div>
    </div>
</div>

<!-- 2. Luu tru khach san va loai phong -->
<div class="row g-4 mb-4">
    <div class="col-lg-8">
        <div class="card border-0 shadow-sm rounded-4 overflow-hidden bg-white h-100">
            <div class="card-header bg-white py-3 fw-bold">2. Lưu trú khách sạn &amp; Loại phòng</div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0 small">
                    <thead class="table-light">
                        <tr>
                            <th class="ps-3">Khách sạn</th>
                            <th>Loại phòng</th>
                            <th>Nhận - Trả phòng</th>
                            <th>Ghi chú</th>
                            <th class="pe-3 text-end">Xóa</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($stayList)): ?>
                            <tr><td colspan="5" class="text-center text-muted py-3">Chưa có khách sạn lưu trú.</td></tr>
                        <?php endif; ?>
                        <?php foreach ($stayList as $s): ?>
                            <tr>
                                <td class="ps-3 fw-semibold"><?= e($s['TenKhachSan']) ?></td>
                                <td><?= e($s['TenLoaiPhong']) ?> (<?= e(format_vnd($s['DonGia'])) ?>)</td>
                                <td><?= e(format_date($s['NgayNhanPhong'])) ?> - <?= e(format_date($s['NgayTraPhong'])) ?></td>
                                <td><?= e($s['GhiChu']) ?></td>
                                <td class="pe-3 text-end">
                                    <form method="post" class="d-inline">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="action" value="del_stay">
                                        <input type="hidden" name="ma_khach_san" value="<?= e($s['MaKhachSan']) ?>">
                                        <input type="hidden" name="ma_loai_phong" value="<?= e($s['MaLoaiPhong']) ?>">
                                        <button class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    <div class="col-lg-4">
        <div class="card border-0 shadow-sm rounded-4 p-3 bg-white">
            <h6 class="fw-bold mb-3">Thêm lưu trú</h6>
            <form method="post">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="add_stay">

                <div class="mb-2">
                    <label class="form-label small fw-semibold" for="stayHotelSelect">Khách sạn</label>
                    <select id="stayHotelSelect" name="ma_khach_san" class="form-select form-select-sm" data-custom-target="stayHotelCustomPane" required>
                        <?php foreach ($hotels as $ks): ?>
                            <option value="<?= e($ks['MaKhachSan']) ?>"><?= e($ks['TenKhachSan']) ?> (<?= (int)$ks['HangSao'] ?>*)</option>
                        <?php endforeach; ?>
                        <optgroup label="Tạo mới">
                            <option value="__new__">+ Tự nhập khách sạn mới...</option>
                        </optgroup>
                    </select>
                    <div id="stayHotelCustomPane" class="border-start border-3 border-success ps-2 mt-2" hidden>
                        <input type="text" name="ten_ks_moi" class="form-control form-control-sm mb-1" placeholder="Tên khách sạn mới *" data-req="1" disabled>
                        <div class="row g-1 mb-1">
                            <div class="col-8">
                                <select name="ma_loai_ks_moi" class="form-select form-select-sm" data-req="1" disabled>
                                    <?php foreach ($hotelTypes as $lt): ?>
                                        <option value="<?= e($lt['MaLoaiKS']) ?>"><?= e($lt['TenLoaiKS']) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-4">
                                <select name="hang_sao_moi" class="form-select form-select-sm" disabled>
                                    <?php for ($st = 5; $st >= 1; $st--): ?>
                                        <option value="<?= $st ?>" <?= $st === 4 ? 'selected' : '' ?>><?= $st ?> ★</option>
                                    <?php endfor; ?>
                                </select>
                            </div>
                        </div>
                        <input type="text" name="dia_chi_ks_moi" class="form-control form-control-sm mb-1" placeholder="Địa chỉ khách sạn" disabled>
                        <input type="text" name="sdt_ks_moi" class="form-control form-control-sm" placeholder="Số điện thoại" disabled>
                    </div>
                </div>

                <div class="mb-2">
                    <label class="form-label small fw-semibold" for="stayRoomSelect">Loại phòng</label>
                    <select id="stayRoomSelect" name="ma_loai_phong" class="form-select form-select-sm" data-custom-target="stayRoomCustomPane" required>
                        <?php foreach ($roomTypes as $lp): ?>
                            <option value="<?= e($lp['MaLoaiPhong']) ?>"><?= e($lp['TenLoaiPhong']) ?> - <?= e(format_vnd($lp['DonGia'])) ?></option>
                        <?php endforeach; ?>
                        <optgroup label="Tạo mới">
                            <option value="__new__">+ Tự nhập loại phòng mới...</option>
                        </optgroup>
                    </select>
                    <div id="stayRoomCustomPane" class="border-start border-3 border-success ps-2 mt-2" hidden>
                        <input type="text" name="ten_lp_moi" class="form-control form-control-sm mb-1" placeholder="Tên loại phòng mới *" data-req="1" disabled>
                        <div class="row g-1">
                            <div class="col-5">
                                <input type="number" name="suc_chua_moi" value="2" min="1" class="form-control form-control-sm" placeholder="Số khách" disabled>
                            </div>
                            <div class="col-7">
                                <input type="number" name="don_gia_moi" value="1500000" step="50000" min="0" class="form-control form-control-sm" placeholder="Đơn giá (đ)" disabled>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="row g-2 mb-2">
                    <div class="col-6">
                        <label class="form-label small">Nhận phòng</label>
                        <input type="date" name="ngay_nhan_phong" value="<?= e($tour['NgayKhoiHanh']) ?>" class="form-control form-control-sm" required>
                    </div>
                    <div class="col-6">
                        <label class="form-label small">Trả phòng</label>
                        <input type="date" name="ngay_tra_phong" value="<?= e($tour['NgayKetThuc']) ?>" class="form-control form-control-sm" required>
                    </div>
                </div>
                <div class="mb-3">
                    <label class="form-label small">Ghi chú</label>
                    <input type="text" name="ghi_chu" class="form-control form-control-sm" placeholder="Buffet sáng, nhận phòng 14h...">
                </div>
                <button class="btn btn-success btn-sm rounded-pill w-100">Thêm lưu trú</button>
            </form>
        </div>
    </div>
</div>

<!-- 3. Chi tiet an uong -->
<div class="row g-4">
    <div class="col-lg-8">
        <div class="card border-0 shadow-sm rounded-4 overflow-hidden bg-white h-100">
            <div class="card-header bg-white py-3 fw-bold">3. Chi tiết ăn uống &amp; Thực đơn</div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0 small">
                    <thead class="table-light">
                        <tr>
                            <th class="ps-3">Ngày / Bữa</th>
                            <th>Nhà hàng</th>
                            <th>Thực đơn</th>
                            <th>Số suất</th>
                            <th>Ngày ăn</th>
                            <th class="pe-3 text-end">Xóa</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($mealList)): ?>
                            <tr><td colspan="6" class="text-center text-muted py-3">Chưa có lịch ăn uống.</td></tr>
                        <?php endif; ?>
                        <?php foreach ($mealList as $m): ?>
                            <tr>
                                <td class="ps-3 fw-bold">Ngày <?= (int)$m['NgayThu'] ?> - <?= e($m['BuaAn']) ?></td>
                                <td><?= e($m['TenNhaHang']) ?></td>
                                <td><?= e($m['TenThucDon']) ?></td>
                                <td><?= (int)$m['SoLuongSuat'] ?> suất</td>
                                <td><?= e(format_date($m['NgayAn'])) ?></td>
                                <td class="pe-3 text-end">
                                    <form method="post" class="d-inline">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="action" value="del_meal">
                                        <input type="hidden" name="ngay_thu" value="<?= (int)$m['NgayThu'] ?>">
                                        <input type="hidden" name="ma_nha_hang" value="<?= e($m['MaNhaHang']) ?>">
                                        <input type="hidden" name="ma_thuc_don" value="<?= e($m['MaThucDon']) ?>">
                                        <input type="hidden" name="bua_an" value="<?= e($m['BuaAn']) ?>">
                                        <button class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    <div class="col-lg-4">
        <div class="card border-0 shadow-sm rounded-4 p-3 bg-white">
            <h6 class="fw-bold mb-3">Thêm bữa ăn</h6>
            <form method="post">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="add_meal">

                <div class="row g-2 mb-2">
                    <div class="col-6">
                        <label class="form-label small fw-semibold" for="mealDaySelect">Ngày thứ</label>
                        <select id="mealDaySelect" name="ngay_thu" class="form-select form-select-sm" data-custom-target="mealDayCustomPane" required>
                            <?php foreach ($days as $d): ?>
                                <option value="<?= (int)$d['NgayThu'] ?>">Ngày <?= (int)$d['NgayThu'] ?></option>
                            <?php endforeach; ?>
                            <optgroup label="Tạo mới">
                                <option value="__new__">+ Ngày mới...</option>
                            </optgroup>
                        </select>
                    </div>
                    <div class="col-6">
                        <label class="form-label small fw-semibold" for="mealTypeSelect">Bữa ăn</label>
                        <select id="mealTypeSelect" name="bua_an" class="form-select form-select-sm">
                            <option value="Sáng">Sáng</option>
                            <option value="Trưa" selected>Trưa</option>
                            <option value="Tối">Tối</option>
                        </select>
                    </div>
                </div>
                <div id="mealDayCustomPane" class="border-start border-3 border-warning ps-2 mb-2" hidden>
                    <input type="number" name="ngay_thu_moi" value="<?= $nextDayDefault ?>" min="1" class="form-control form-control-sm" placeholder="Nhập số thứ tự ngày *" data-req="1" disabled>
                </div>

                <div class="mb-2">
                    <label class="form-label small fw-semibold" for="mealRestSelect">Nhà hàng</label>
                    <select id="mealRestSelect" name="ma_nha_hang" class="form-select form-select-sm" data-custom-target="mealRestCustomPane" required>
                        <?php foreach ($restaurants as $nh): ?>
                            <option value="<?= e($nh['MaNhaHang']) ?>"><?= e($nh['TenNhaHang']) ?></option>
                        <?php endforeach; ?>
                        <optgroup label="Tạo mới">
                            <option value="__new__">+ Tự nhập nhà hàng mới...</option>
                        </optgroup>
                    </select>
                    <div id="mealRestCustomPane" class="border-start border-3 border-warning ps-2 mt-2" hidden>
                        <input type="text" name="ten_nh_moi" class="form-control form-control-sm mb-1" placeholder="Tên nhà hàng mới *" data-req="1" disabled>
                        <input type="text" name="loai_am_thuc_moi" class="form-control form-control-sm mb-1" placeholder="Loại ẩm thực (Hải sản, Cơm niêu...)" disabled>
                        <input type="text" name="dia_chi_nh_moi" class="form-control form-control-sm mb-1" placeholder="Địa chỉ nhà hàng" disabled>
                        <input type="text" name="sdt_nh_moi" class="form-control form-control-sm" placeholder="Số điện thoại" disabled>
                    </div>
                </div>

                <div class="mb-2">
                    <label class="form-label small fw-semibold" for="mealMenuSelect">Thực đơn</label>
                    <select id="mealMenuSelect" name="ma_thuc_don" class="form-select form-select-sm" data-custom-target="mealMenuCustomPane" required>
                        <?php foreach ($menus as $td): ?>
                            <option value="<?= e($td['MaThucDon']) ?>"><?= e($td['TenThucDon']) ?></option>
                        <?php endforeach; ?>
                        <optgroup label="Tạo mới">
                            <option value="__new__">+ Tự nhập thực đơn mới...</option>
                        </optgroup>
                    </select>
                    <div id="mealMenuCustomPane" class="border-start border-3 border-warning ps-2 mt-2" hidden>
                        <input type="text" name="ten_td_moi" class="form-control form-control-sm mb-1" placeholder="Tên thực đơn mới *" data-req="1" disabled>
                        <input type="text" name="mo_ta_td_moi" class="form-control form-control-sm" placeholder="Mô tả các món chính" disabled>
                    </div>
                </div>

                <div class="row g-2 mb-2">
                    <div class="col-6">
                        <label class="form-label small">Ngày ăn</label>
                        <input type="date" name="ngay_an" value="<?= e($tour['NgayKhoiHanh']) ?>" class="form-control form-control-sm">
                    </div>
                    <div class="col-6">
                        <label class="form-label small">Số suất</label>
                        <input type="number" name="so_luong_suat" value="<?= (int)$tour['SoLuongToiDa'] ?>" min="1" class="form-control form-control-sm">
                    </div>
                </div>
                <div class="mb-3">
                    <label class="form-label small">Ghi chú</label>
                    <input type="text" name="ghi_chu" class="form-control form-control-sm">
                </div>
                <button class="btn btn-warning btn-sm rounded-pill w-100 fw-semibold">Thêm bữa ăn</button>
            </form>
        </div>
    </div>
</div>

<script>
(function () {
    const syncCustomPane = (selectEl) => {
        const targetId = selectEl.getAttribute('data-custom-target');
        const pane = targetId ? document.getElementById(targetId) : null;
        if (!pane) return;
        const isNew = (selectEl.value === '__new__');
        pane.hidden = !isNew;
        pane.querySelectorAll('input, select, textarea').forEach((el) => {
            el.disabled = !isNew;
            el.required = isNew && el.getAttribute('data-req') === '1';
        });
    };

    document.querySelectorAll('select[data-custom-target]').forEach((sel) => {
        syncCustomPane(sel);
        sel.addEventListener('change', () => syncCustomPane(sel));
    });
})();
</script>

<?php render_admin_footer(); ?>
