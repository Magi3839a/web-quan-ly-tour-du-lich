<?php
declare(strict_types=1);

/**
 * Hybrid Tour Recommendation Engine (Content-Based + Collaborative Filtering).
 * Combines:
 *  1) Content similarity: province overlap, duration, and price affinity derived from
 *     customer booking/review history plus session view history.
 *  2) Collaborative filtering: peer customers who booked or highly rated (>= 4 stars)
 *     the same seed tours contribute weighted co-occurrence recommendations.
 *  3) Quality & seat availability prior.
 */
function track_viewed_tour(string $maTour): void
{
    if (session_status() === PHP_SESSION_NONE && !headers_sent()) {
        session_start();
    }
    $list = $_SESSION['viewed_tours'] ?? [];
    $list = array_values(array_filter($list, static fn($id) => $id !== $maTour));
    array_unshift($list, $maTour);
    $_SESSION['viewed_tours'] = array_slice($list, 0, 10);
}

function get_recommended_tours(PDO $pdo, ?string $maKH = null, ?string $excludeMaTour = null, int $limit = 3): array
{
    if (session_status() === PHP_SESSION_NONE && !headers_sent()) {
        session_start();
    }
    $viewed = $_SESSION['viewed_tours'] ?? [];

    $tours = $pdo->query("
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
        WHERE t.TrangThai = 'Đang mở bán'
        GROUP BY t.MaTour
    ")->fetchAll();

    if (!$tours) {
        return [];
    }

    $tourMap = [];
    foreach ($tours as $t) {
        $t['Provinces'] = array_values(array_filter(array_map('trim', explode(',', (string)$t['DanhSachTinh']))));
        $tourMap[$t['MaTour']] = $t;
    }

    // Build implicit/explicit user preference signals
    $bookedIds = [];
    $bookedProvinces = [];
    $avgPreferredPrice = null;
    $avgPreferredDays = null;

    if ($maKH) {
        $stmtHist = $pdo->prepare("
            SELECT DISTINCT d.MaTour, t.GiaTour, t.SoNgay, dd.TinhThanh
            FROM DON_DAT_TOUR d
            JOIN TOUR t ON d.MaTour = t.MaTour
            LEFT JOIN THAM_QUAN tq ON t.MaTour = tq.MaTour
            LEFT JOIN DIA_DIEM dd ON tq.MaDiaDiem = dd.MaDiaDiem
            WHERE d.MaKH = ? AND d.TrangThai <> 'Đã hủy'
        ");
        $stmtHist->execute([$maKH]);
        $priceSum = 0.0;
        $daysSum = 0;
        $seenHistTours = [];
        foreach ($stmtHist->fetchAll() as $h) {
            $tid = $h['MaTour'];
            $bookedIds[] = $tid;
            if (!isset($seenHistTours[$tid])) {
                $seenHistTours[$tid] = true;
                $priceSum += (float)$h['GiaTour'];
                $daysSum += (int)$h['SoNgay'];
            }
            if (!empty($h['TinhThanh'])) {
                $bookedProvinces[$h['TinhThanh']] = ($bookedProvinces[$h['TinhThanh']] ?? 0) + 2;
            }
        }

        // Boost provinces/tours rated >= 4 stars by this customer
        $stmtRat = $pdo->prepare("
            SELECT DISTINCT dg.MaTour, dd.TinhThanh, t.GiaTour, t.SoNgay
            FROM DANH_GIA dg
            JOIN TOUR t ON dg.MaTour = t.MaTour
            LEFT JOIN THAM_QUAN tq ON t.MaTour = tq.MaTour
            LEFT JOIN DIA_DIEM dd ON tq.MaDiaDiem = dd.MaDiaDiem
            WHERE dg.MaKH = ? AND dg.SoSao >= 4
        ");
        $stmtRat->execute([$maKH]);
        foreach ($stmtRat->fetchAll() as $r) {
            $tid = $r['MaTour'];
            $bookedIds[] = $tid;
            if (!empty($r['TinhThanh'])) {
                $bookedProvinces[$r['TinhThanh']] = ($bookedProvinces[$r['TinhThanh']] ?? 0) + 2;
            }
            if (!isset($seenHistTours[$tid])) {
                $seenHistTours[$tid] = true;
                $priceSum += (float)$r['GiaTour'];
                $daysSum += (int)$r['SoNgay'];
            }
        }

        if ($seenHistTours) {
            $avgPreferredPrice = $priceSum / count($seenHistTours);
            $avgPreferredDays = $daysSum / count($seenHistTours);
        }
    }
    $bookedIds = array_values(array_unique($bookedIds));

    // Add viewed session tours to content profile
    $viewedProvinces = [];
    $viewPrices = [];
    $viewDays = [];
    foreach ($viewed as $vid) {
        if (isset($tourMap[$vid])) {
            $viewPrices[] = (float)$tourMap[$vid]['GiaTour'];
            $viewDays[] = (int)$tourMap[$vid]['SoNgay'];
            foreach ($tourMap[$vid]['Provinces'] as $p) {
                $viewedProvinces[$p] = ($viewedProvinces[$p] ?? 0) + 1;
            }
        }
    }
    if ($avgPreferredPrice === null && $viewPrices) {
        $avgPreferredPrice = array_sum($viewPrices) / count($viewPrices);
        $avgPreferredDays = array_sum($viewDays) / count($viewDays);
    }

    // Collaborative Filtering: build user-tour positive interaction weights from DB
    $interactionRows = $pdo->query("
        SELECT MaKH, MaTour, 2.0 AS Weight FROM DON_DAT_TOUR WHERE TrangThai <> 'Đã hủy'
        UNION ALL
        SELECT MaKH, MaTour, CASE WHEN SoSao >= 5 THEN 2.0 WHEN SoSao >= 4 THEN 1.5 ELSE 0.0 END AS Weight
        FROM DANH_GIA
    ")->fetchAll();

    $userVectors = [];
    $tourPeers = [];
    foreach ($interactionRows as $ir) {
        $w = (float)$ir['Weight'];
        if ($w <= 0) {
            continue;
        }
        $uid = $ir['MaKH'];
        $tid = $ir['MaTour'];
        $userVectors[$uid][$tid] = ($userVectors[$uid][$tid] ?? 0.0) + $w;
        $tourPeers[$tid][$uid] = ($tourPeers[$tid][$uid] ?? 0.0) + $w;
    }

    // Seed tours = current tour + user's past bookings/likes + recently viewed
    $seedWeights = [];
    if ($excludeMaTour && isset($tourMap[$excludeMaTour])) {
        $seedWeights[$excludeMaTour] = 3.0;
    }
    foreach ($bookedIds as $bid) {
        $seedWeights[$bid] = max($seedWeights[$bid] ?? 0.0, 2.5);
    }
    foreach (array_slice($viewed, 0, 5) as $idx => $vid) {
        if ($vid !== $excludeMaTour) {
            $seedWeights[$vid] = max($seedWeights[$vid] ?? 0.0, 2.0 - ($idx * 0.25));
        }
    }

    $collabScores = [];
    $collabSupportCount = [];
    if ($seedWeights) {
        $peerOverlap = [];
        foreach ($seedWeights as $seedTour => $seedW) {
            if (empty($tourPeers[$seedTour])) {
                continue;
            }
            foreach ($tourPeers[$seedTour] as $peerId => $peerW) {
                if ($maKH && $peerId === $maKH) {
                    continue;
                }
                $peerOverlap[$peerId] = ($peerOverlap[$peerId] ?? 0.0) + ($seedW * $peerW);
            }
        }
        foreach ($peerOverlap as $peerId => $similarity) {
            if (empty($userVectors[$peerId])) {
                continue;
            }
            foreach ($userVectors[$peerId] as $candidateTour => $w) {
                if (isset($seedWeights[$candidateTour])) {
                    continue;
                }
                $collabScores[$candidateTour] = ($collabScores[$candidateTour] ?? 0.0) + ($similarity * $w);
                $collabSupportCount[$candidateTour] = ($collabSupportCount[$candidateTour] ?? 0) + 1;
            }
        }
    }

    $maxCollab = $collabScores ? max($collabScores) : 0.0;

    $scored = [];
    foreach ($tours as $t) {
        $id = $t['MaTour'];
        if ($excludeMaTour && $id === $excludeMaTour) {
            continue;
        }
        if (in_array($id, $bookedIds, true)) {
            continue;
        }
        $remaining = (int)$t['SoLuongToiDa'] - (int)$t['DaDat'];
        if ($remaining <= 0) {
            continue;
        }

        // 1. Content-Based score (0..10 scale)
        $contentScore = 0.0;
        $reasonParts = [];
        foreach ($tourMap[$id]['Provinces'] as $p) {
            if (isset($viewedProvinces[$p])) {
                $contentScore += 2.6 * $viewedProvinces[$p];
                $reasonParts['view_dest'] = 'Cùng khu vực bạn quan tâm';
            }
            if (isset($bookedProvinces[$p])) {
                $contentScore += 2.4 * $bookedProvinces[$p];
                $reasonParts['hist_dest'] = 'Phù hợp điểm đến bạn từng yêu thích';
            }
        }

        if ($avgPreferredPrice !== null && $avgPreferredPrice > 0) {
            $diffRatio = abs((float)$t['GiaTour'] - $avgPreferredPrice) / $avgPreferredPrice;
            if ($diffRatio <= 0.35) {
                $contentScore += 2.5 * (1.0 - $diffRatio);
                $reasonParts['price'] = 'Phù hợp mức ngân sách';
            }
        }

        if ($avgPreferredDays !== null && abs((int)$t['SoNgay'] - $avgPreferredDays) <= 1.5) {
            $contentScore += 1.2;
        }

        // 2. Collaborative Filtering normalized score (0..10 scale)
        $collabNorm = ($maxCollab > 0 && isset($collabScores[$id]))
            ? 10.0 * ($collabScores[$id] / $maxCollab)
            : 0.0;
        if (($collabSupportCount[$id] ?? 0) > 0 && $collabNorm >= 2.0) {
            $reasonParts['collab'] = 'Được khách có cùng sở thích lựa chọn';
        }

        // 3. Quality & Popularity prior (0..10 scale)
        $ratingScore = ((float)$t['DiemTB'] / 5.0) * 6.0;
        $popScore = min(4.0, (float)$t['DaDat'] * 0.45);
        $qualityScore = $ratingScore + $popScore;

        $totalScore = (0.45 * min(10.0, $contentScore))
            + (0.40 * $collabNorm)
            + (0.15 * $qualityScore);

        if (!$reasonParts) {
            if ((float)$t['DiemTB'] >= 4.7) {
                $reason = 'Đánh giá cao (' . number_format((float)$t['DiemTB'], 1) . '★)';
            } elseif ((int)$t['DaDat'] >= 3) {
                $reason = 'Khởi hành nổi bật nhiều khách chọn';
            } else {
                $reason = 'Lịch trình cân đối & còn nhiều chỗ';
            }
        } else {
            $priority = ['collab', 'hist_dest', 'view_dest', 'price'];
            $chosen = [];
            foreach ($priority as $k) {
                if (isset($reasonParts[$k])) {
                    $chosen[] = $reasonParts[$k];
                }
            }
            $reason = implode(' • ', array_slice($chosen, 0, 2));
        }

        $t['recommend_score'] = round($totalScore, 2);
        $t['recommend_reason'] = $reason;
        $scored[] = $t;
    }

    usort($scored, static fn($a, $b) => $b['recommend_score'] <=> $a['recommend_score']);
    return array_slice($scored, 0, $limit);
}
