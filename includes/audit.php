<?php
declare(strict_types=1);

/**
 * File-backed JSONL audit logging for security and operational traceability
 * without adding extra tables beyond the 22 normalized LDM tables.
 */
function audit_log_path(): string
{
    $dir = dirname(__DIR__) . '/storage/logs';
    if (!is_dir($dir)) {
        @mkdir($dir, 0750, true);
    }
    $htaccess = dirname(__DIR__) . '/storage/.htaccess';
    if (!is_file($htaccess)) {
        @file_put_contents($htaccess, "Require all denied\n");
    }
    return $dir . '/audit.log';
}

function audit_log(string $action, string $target = '', string $summary = '', ?array $actor = null): void
{
    $sessionUser = $actor ?? ($_SESSION['user'] ?? null);
    $entry = [
        'timestamp' => date('Y-m-d H:i:s'),
        'actorId' => $sessionUser['AccountId'] ?? ($sessionUser['MaKH'] ?? 'GUEST'),
        'actorType' => $sessionUser['AccountType'] ?? 'guest',
        'username' => $sessionUser['TenDangNhap'] ?? 'anonymous',
        'role' => $sessionUser['VaiTro'] ?? 'Khách vãng lai',
        'action' => $action,
        'target' => $target,
        'ip' => $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1',
        'summary' => $summary,
    ];
    $line = json_encode($entry, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . PHP_EOL;
    @file_put_contents(audit_log_path(), $line, FILE_APPEND | LOCK_EX);
}

function read_audit_logs(int $page = 1, int $perPage = 20, string $actionFilter = '', string $roleFilter = '', string $keyword = ''): array
{
    $path = audit_log_path();
    $entries = [];
    if (is_file($path)) {
        $lines = @file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        if (is_array($lines)) {
            $lines = array_reverse($lines);
            $kwLower = mb_strtolower(trim($keyword));
            foreach ($lines as $line) {
                $decoded = json_decode($line, true);
                if (!is_array($decoded)) {
                    continue;
                }
                if ($actionFilter !== '' && ($decoded['action'] ?? '') !== $actionFilter) {
                    continue;
                }
                if ($roleFilter !== '' && ($decoded['role'] ?? '') !== $roleFilter) {
                    continue;
                }
                if ($kwLower !== '') {
                    $haystack = mb_strtolower(
                        ($decoded['username'] ?? '') . ' ' .
                        ($decoded['target'] ?? '') . ' ' .
                        ($decoded['summary'] ?? '') . ' ' .
                        ($decoded['actorId'] ?? '')
                    );
                    if (!str_contains($haystack, $kwLower)) {
                        continue;
                    }
                }
                $entries[] = $decoded;
            }
        }
    }

    $total = count($entries);
    $perPage = max(1, $perPage);
    $totalPages = max(1, (int)ceil($total / $perPage));
    $currentPage = max(1, min($page, $totalPages));
    $offset = ($currentPage - 1) * $perPage;

    return [
        'items' => array_slice($entries, $offset, $perPage),
        'total' => $total,
        'perPage' => $perPage,
        'currentPage' => $currentPage,
        'totalPages' => $totalPages,
    ];
}

function list_audit_actions(): array
{
    $path = audit_log_path();
    if (!is_file($path)) {
        return [];
    }
    $lines = @file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    if (!is_array($lines)) {
        return [];
    }
    $actions = [];
    foreach ($lines as $line) {
        $row = json_decode($line, true);
        if (is_array($row) && !empty($row['action'])) {
            $actions[$row['action']] = true;
        }
    }
    $keys = array_keys($actions);
    sort($keys);
    return $keys;
}
