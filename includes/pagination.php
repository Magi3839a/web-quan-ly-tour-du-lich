<?php
declare(strict_types=1);

/**
 * Shared server-side pagination metadata and HTML renderer.
 */
function build_pagination(int $totalItems, int $requestedPage, int $perPage = 9): array
{
    $perPage = max(1, $perPage);
    $totalItems = max(0, $totalItems);
    $totalPages = max(1, (int)ceil($totalItems / $perPage));
    $currentPage = max(1, min($requestedPage, $totalPages));
    $offset = ($currentPage - 1) * $perPage;

    return [
        'totalItems' => $totalItems,
        'perPage' => $perPage,
        'totalPages' => $totalPages,
        'currentPage' => $currentPage,
        'offset' => $offset,
    ];
}

function render_pagination(array $meta, array $queryParams = [], string $pageParam = 'page'): string
{
    if (($meta['totalPages'] ?? 1) <= 1) {
        return '';
    }

    $current = (int)$meta['currentPage'];
    $total = (int)$meta['totalPages'];
    unset($queryParams[$pageParam]);

    $buildLink = static function (int $targetPage) use ($queryParams, $pageParam): string {
        $params = $queryParams;
        $params[$pageParam] = $targetPage;
        return '?' . http_build_query($params);
    };

    $start = max(1, $current - 2);
    $end = min($total, $current + 2);

    $html = '<nav aria-label="Phân trang" class="mt-4 d-flex flex-wrap justify-content-between align-items-center gap-2">';
    $html .= '<span class="small text-muted">Trang ' . $current . ' / ' . $total . ' (' . (int)$meta['totalItems'] . ' mục)</span>';
    $html .= '<ul class="pagination pagination-sm mb-0">';

    $prevDisabled = $current <= 1 ? ' disabled' : '';
    $html .= '<li class="page-item' . $prevDisabled . '"><a class="page-link" href="' . e($buildLink(max(1, $current - 1))) . '">&laquo; Trước</a></li>';

    if ($start > 1) {
        $html .= '<li class="page-item"><a class="page-link" href="' . e($buildLink(1)) . '">1</a></li>';
        if ($start > 2) {
            $html .= '<li class="page-item disabled"><span class="page-link">...</span></li>';
        }
    }

    for ($p = $start; $p <= $end; $p++) {
        $active = $p === $current ? ' active' : '';
        $html .= '<li class="page-item' . $active . '"><a class="page-link" href="' . e($buildLink($p)) . '">' . $p . '</a></li>';
    }

    if ($end < $total) {
        if ($end < $total - 1) {
            $html .= '<li class="page-item disabled"><span class="page-link">...</span></li>';
        }
        $html .= '<li class="page-item"><a class="page-link" href="' . e($buildLink($total)) . '">' . $total . '</a></li>';
    }

    $nextDisabled = $current >= $total ? ' disabled' : '';
    $html .= '<li class="page-item' . $nextDisabled . '"><a class="page-link" href="' . e($buildLink(min($total, $current + 1))) . '">Sau &raquo;</a></li>';

    $html .= '</ul></nav>';
    return $html;
}
