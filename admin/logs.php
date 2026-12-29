<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/pagination.php';
require_once __DIR__ . '/../includes/admin_layout.php';

require_admin();

$actionFilter = trim((string)($_GET['act'] ?? ''));
$roleFilter = trim((string)($_GET['role'] ?? ''));
$keyword = trim((string)($_GET['keyword'] ?? ''));
$page = max(1, (int)($_GET['page'] ?? 1));

$logsData = read_audit_logs($page, 25, $actionFilter, $roleFilter, $keyword);
$actions = list_audit_actions();

render_admin_header('Nhật ký hoạt động hệ thống', 'logs');
?>

<div class="card border-0 shadow-sm rounded-4 p-3 mb-4 bg-white">
    <form method="get" class="row g-2 align-items-end">
        <div class="col-md-4">
            <label class="form-label small fw-semibold mb-1">Tìm kiếm</label>
            <input type="text" name="keyword" value="<?= e($keyword) ?>" class="form-control form-control-sm" placeholder="Tên đăng nhập, mã đối tượng, nội dung...">
        </div>
        <div class="col-md-3">
            <label class="form-label small fw-semibold mb-1">Hành động</label>
            <select name="act" class="form-select form-select-sm">
                <option value="">Tất cả hành động</option>
                <?php foreach ($actions as $act): ?>
                    <option value="<?= e($act) ?>" <?= $actionFilter === $act ? 'selected' : '' ?>><?= e($act) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-3">
            <label class="form-label small fw-semibold mb-1">Vai trò</label>
            <select name="role" class="form-select form-select-sm">
                <option value="">Tất cả vai trò</option>
                <?php foreach (['Quản trị', 'Điều hành', 'Hướng dẫn viên', 'Tài xế', 'Khách hàng', 'Khách vãng lai'] as $rl): ?>
                    <option value="<?= e($rl) ?>" <?= $roleFilter === $rl ? 'selected' : '' ?>><?= e($rl) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-2 d-flex gap-2">
            <button type="submit" class="btn btn-primary btn-sm flex-fill">Lọc</button>
            <a href="<?= e(url('admin/logs.php')) ?>" class="btn btn-outline-secondary btn-sm">Đặt lại</a>
        </div>
    </form>
</div>

<div class="card border-0 shadow-sm rounded-4 overflow-hidden bg-white">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0 small">
            <thead class="table-light">
                <tr>
                    <th class="ps-3">Thời gian</th>
                    <th>Người thực hiện</th>
                    <th>Vai trò</th>
                    <th>Sự kiện</th>
                    <th>Đối tượng</th>
                    <th>Chi tiết</th>
                    <th class="pe-3">IP</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($logsData['items'])): ?>
                    <tr>
                        <td colspan="7" class="text-center text-muted py-4">Chưa có bản ghi nhật ký phù hợp bộ lọc.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($logsData['items'] as $item): ?>
                        <tr>
                            <td class="ps-3 text-nowrap"><?= e($item['timestamp'] ?? '') ?></td>
                            <td>
                                <span class="fw-semibold"><?= e($item['username'] ?? 'anonymous') ?></span>
                                <div class="text-muted" style="font-size: 0.75rem;"><?= e($item['actorId'] ?? '') ?></div>
                            </td>
                            <td><span class="badge text-bg-light border"><?= e($item['role'] ?? '') ?></span></td>
                            <td><code><?= e($item['action'] ?? '') ?></code></td>
                            <td class="fw-semibold"><?= e($item['target'] ?? '-') ?></td>
                            <td><?= e($item['summary'] ?? '') ?></td>
                            <td class="pe-3 text-muted"><?= e($item['ip'] ?? '') ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?= render_pagination([
    'totalItems' => $logsData['total'],
    'perPage' => $logsData['perPage'],
    'currentPage' => $logsData['currentPage'],
    'totalPages' => $logsData['totalPages'],
], $_GET) ?>

<?php render_admin_footer(); ?>
