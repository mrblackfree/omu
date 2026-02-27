<?php
require_once __DIR__ . '/_guard.php';

$stats = $engagementStats ?? [];
$totalSongs = (int) ($stats['total_songs'] ?? 0);
$publicSongs = (int) ($stats['public_songs'] ?? 0);
$totalLikes = (int) ($stats['total_likes'] ?? 0);
$likesToday = (int) ($stats['likes_today'] ?? 0);
$totalReviews = (int) ($stats['total_reviews'] ?? 0);
$reviewsToday = (int) ($stats['reviews_today'] ?? 0);
$avgRating = (float) ($stats['avg_rating'] ?? 0);
$topLikedSongs = $stats['top_liked_songs'] ?? [];
$topReviewedSongs = $stats['top_reviewed_songs'] ?? [];
$recentReviews = $stats['recent_reviews'] ?? [];

$generation = $generationStats ?? [];
$gaTotal = (int) ($generation['total_requests_30d'] ?? 0);
$gaCompleted = (int) ($generation['completed_30d'] ?? 0);
$gaFailed = (int) ($generation['failed_30d'] ?? 0);
$gaSuccessRate = (float) ($generation['success_rate_30d'] ?? 0);
$gaAvgLatency = (float) ($generation['avg_latency_seconds'] ?? 0);
$gaAvgSongCount = (float) ($generation['avg_song_count'] ?? 0);
$gaByKind = is_array($generation['by_kind'] ?? null) ? $generation['by_kind'] : [];
$gaTopCategories = is_array($generation['top_categories'] ?? null) ? $generation['top_categories'] : [];

$kindLabelMap = [
    'theme' => '테마별 제작',
    'genre' => '장르별 제작',
    'situation' => '상황별 제작',
    'emotion' => '감정별 제작',
    'purpose' => '목적별 제작',
];

$toKindLabel = static function ($kind) use ($kindLabelMap): string {
    $key = strtolower(trim((string) $kind));
    return $kindLabelMap[$key] ?? '테마별 제작';
};
?>

<div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-4 gap-6 mb-8">
    <div class="bg-white p-6 rounded-xl shadow-sm border border-gray-100">
        <p class="text-sm text-gray-500 mb-2">전체 노래</p>
        <p class="text-3xl font-bold text-gray-900"><?php echo number_format($totalSongs); ?></p>
        <p class="text-xs text-gray-500 mt-2">공개 노래: <?php echo number_format($publicSongs); ?></p>
    </div>

    <div class="bg-white p-6 rounded-xl shadow-sm border border-gray-100">
        <p class="text-sm text-gray-500 mb-2">좋아요</p>
        <p class="text-3xl font-bold text-gray-900"><?php echo number_format($totalLikes); ?></p>
        <p class="text-xs text-gray-500 mt-2">오늘: <?php echo number_format($likesToday); ?></p>
    </div>

    <div class="bg-white p-6 rounded-xl shadow-sm border border-gray-100">
        <p class="text-sm text-gray-500 mb-2">리뷰</p>
        <p class="text-3xl font-bold text-gray-900"><?php echo number_format($totalReviews); ?></p>
        <p class="text-xs text-gray-500 mt-2">오늘: <?php echo number_format($reviewsToday); ?></p>
    </div>

    <div class="bg-white p-6 rounded-xl shadow-sm border border-gray-100">
        <p class="text-sm text-gray-500 mb-2">평균 평점</p>
        <p class="text-3xl font-bold text-gray-900"><?php echo number_format($avgRating, 2); ?></p>
        <p class="text-xs text-gray-500 mt-2">리뷰 기준</p>
    </div>
</div>

<div class="grid grid-cols-1 xl:grid-cols-2 gap-6 mb-8">
    <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6">
        <h3 class="text-lg font-bold text-gray-800 mb-4">좋아요 많은 노래 Top 10</h3>
        <?php if (empty($topLikedSongs)): ?>
            <p class="text-sm text-gray-500">데이터가 없습니다.</p>
        <?php else: ?>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead>
                        <tr class="text-gray-500 border-b">
                            <th class="pb-2 font-medium">노래</th>
                            <th class="pb-2 font-medium">작성자</th>
                            <th class="pb-2 font-medium text-right">좋아요</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($topLikedSongs as $row): ?>
                            <tr class="border-b last:border-0">
                                <td class="py-3"><?php echo htmlspecialchars((string) ($row['title'] ?? ''), ENT_QUOTES, 'UTF-8'); ?></td>
                                <td class="py-3 text-gray-600"><?php echo htmlspecialchars((string) ($row['user_name'] ?? '-'), ENT_QUOTES, 'UTF-8'); ?></td>
                                <td class="py-3 text-right font-semibold"><?php echo number_format((int) ($row['like_count'] ?? 0)); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>

    <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6">
        <h3 class="text-lg font-bold text-gray-800 mb-4">리뷰 많은 노래 Top 10</h3>
        <?php if (empty($topReviewedSongs)): ?>
            <p class="text-sm text-gray-500">데이터가 없습니다.</p>
        <?php else: ?>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead>
                        <tr class="text-gray-500 border-b">
                            <th class="pb-2 font-medium">노래</th>
                            <th class="pb-2 font-medium">작성자</th>
                            <th class="pb-2 font-medium text-right">리뷰</th>
                            <th class="pb-2 font-medium text-right">평점</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($topReviewedSongs as $row): ?>
                            <tr class="border-b last:border-0">
                                <td class="py-3"><?php echo htmlspecialchars((string) ($row['title'] ?? ''), ENT_QUOTES, 'UTF-8'); ?></td>
                                <td class="py-3 text-gray-600"><?php echo htmlspecialchars((string) ($row['user_name'] ?? '-'), ENT_QUOTES, 'UTF-8'); ?></td>
                                <td class="py-3 text-right font-semibold"><?php echo number_format((int) ($row['review_count'] ?? 0)); ?></td>
                                <td class="py-3 text-right"><?php echo number_format((float) ($row['avg_rating'] ?? 0), 2); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>

<div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6">
    <h3 class="text-lg font-bold text-gray-800 mb-4">최근 리뷰</h3>
    <?php if (empty($recentReviews)): ?>
        <p class="text-sm text-gray-500">최근 리뷰가 없습니다.</p>
    <?php else: ?>
        <div class="space-y-3">
            <?php foreach ($recentReviews as $review): ?>
                <div class="p-4 rounded-lg border border-gray-100 bg-gray-50">
                    <div class="flex items-center justify-between gap-4 mb-1">
                        <p class="text-sm font-semibold text-gray-800">
                            <?php echo htmlspecialchars((string) ($review['song_title'] ?? '제목 없음'), ENT_QUOTES, 'UTF-8'); ?>
                        </p>
                        <p class="text-xs text-gray-500">
                            <?php echo htmlspecialchars((string) ($review['created_at'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>
                        </p>
                    </div>
                    <p class="text-xs text-gray-500 mb-2">
                        작성자: <?php echo htmlspecialchars((string) ($review['reviewer_name'] ?? '-'), ENT_QUOTES, 'UTF-8'); ?> |
                        평점: <?php echo $review['rating'] !== null ? (int) $review['rating'] : '-'; ?>
                    </p>
                    <p class="text-sm text-gray-700 whitespace-pre-wrap break-words"><?php echo htmlspecialchars((string) ($review['content'] ?? ''), ENT_QUOTES, 'UTF-8'); ?></p>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>

<div class="mt-8 grid grid-cols-1 md:grid-cols-2 xl:grid-cols-4 gap-6">
    <div class="bg-white p-6 rounded-xl shadow-sm border border-gray-100">
        <p class="text-sm text-gray-500 mb-2">생성 요청 (최근 30일)</p>
        <p class="text-3xl font-bold text-gray-900"><?php echo number_format($gaTotal); ?></p>
        <p class="text-xs text-gray-500 mt-2">완료: <?php echo number_format($gaCompleted); ?> / 실패: <?php echo number_format($gaFailed); ?></p>
    </div>
    <div class="bg-white p-6 rounded-xl shadow-sm border border-gray-100">
        <p class="text-sm text-gray-500 mb-2">성공률</p>
        <p class="text-3xl font-bold text-gray-900"><?php echo number_format($gaSuccessRate, 1); ?>%</p>
        <p class="text-xs text-gray-500 mt-2">최근 30일 기준</p>
    </div>
    <div class="bg-white p-6 rounded-xl shadow-sm border border-gray-100">
        <p class="text-sm text-gray-500 mb-2">평균 지연시간</p>
        <p class="text-3xl font-bold text-gray-900"><?php echo number_format($gaAvgLatency, 1); ?>초</p>
        <p class="text-xs text-gray-500 mt-2">완료된 작업 기준</p>
    </div>
    <div class="bg-white p-6 rounded-xl shadow-sm border border-gray-100">
        <p class="text-sm text-gray-500 mb-2">작업당 평균 생성 곡수</p>
        <p class="text-3xl font-bold text-gray-900"><?php echo number_format($gaAvgSongCount, 2); ?></p>
        <p class="text-xs text-gray-500 mt-2">완료된 작업 기준</p>
    </div>
</div>

<div class="mt-6 grid grid-cols-1 xl:grid-cols-2 gap-6">
    <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6">
        <h3 class="text-lg font-bold text-gray-800 mb-4">제작 유형별 통계 (최근 30일)</h3>
        <?php if (empty($gaByKind)): ?>
            <p class="text-sm text-gray-500">생성 통계 데이터가 없습니다.</p>
        <?php else: ?>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead>
                        <tr class="text-gray-500 border-b">
                            <th class="pb-2 font-medium">제작 유형</th>
                            <th class="pb-2 font-medium text-right">요청 수</th>
                            <th class="pb-2 font-medium text-right">성공률</th>
                            <th class="pb-2 font-medium text-right">평균 지연시간</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($gaByKind as $row): ?>
                            <tr class="border-b last:border-0">
                                <td class="py-3"><?php echo htmlspecialchars($toKindLabel($row['creation_kind'] ?? 'theme'), ENT_QUOTES, 'UTF-8'); ?></td>
                                <td class="py-3 text-right"><?php echo number_format((int) ($row['requests'] ?? 0)); ?></td>
                                <td class="py-3 text-right"><?php echo number_format((float) ($row['success_rate'] ?? 0), 1); ?>%</td>
                                <td class="py-3 text-right"><?php echo number_format((float) ($row['avg_latency'] ?? 0), 1); ?>초</td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>

    <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6">
        <h3 class="text-lg font-bold text-gray-800 mb-4">상위 카테고리 (최근 30일)</h3>
        <?php if (empty($gaTopCategories)): ?>
            <p class="text-sm text-gray-500">카테고리 통계 데이터가 없습니다.</p>
        <?php else: ?>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead>
                        <tr class="text-gray-500 border-b">
                            <th class="pb-2 font-medium">카테고리</th>
                            <th class="pb-2 font-medium">제작 유형</th>
                            <th class="pb-2 font-medium text-right">요청 수</th>
                            <th class="pb-2 font-medium text-right">성공률</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($gaTopCategories as $row): ?>
                            <tr class="border-b last:border-0">
                                <td class="py-3"><?php echo htmlspecialchars((string) ($row['category_name'] ?? '(미지정)'), ENT_QUOTES, 'UTF-8'); ?></td>
                                <td class="py-3 text-gray-600"><?php echo htmlspecialchars($toKindLabel($row['creation_kind'] ?? 'theme'), ENT_QUOTES, 'UTF-8'); ?></td>
                                <td class="py-3 text-right"><?php echo number_format((int) ($row['requests'] ?? 0)); ?></td>
                                <td class="py-3 text-right"><?php echo number_format((float) ($row['success_rate'] ?? 0), 1); ?>%</td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>
