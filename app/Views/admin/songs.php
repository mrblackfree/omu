<?php
require_once __DIR__ . '/_guard.php';
$songs = is_array($songs ?? null) ? $songs : [];
$summary = is_array($summary ?? null) ? $summary : ['total' => 0, 'public' => 0, 'private' => 0];
$visibility = $visibility ?? 'all';
$search = $search ?? '';

$visibilityLinks = [
    'all' => '/omu-admin/?page=songs&visibility=all',
    'public' => '/omu-admin/?page=songs&visibility=public',
    'private' => '/omu-admin/?page=songs&visibility=private',
];
?>

<div class="space-y-6">
    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
        <div class="bg-white p-5 rounded-xl shadow-sm border border-gray-100">
            <p class="text-sm text-gray-500">전체 노래</p>
            <p class="text-2xl font-bold text-gray-800 mt-1"><?php echo number_format((int)($summary['total'] ?? 0)); ?></p>
        </div>
        <div class="bg-white p-5 rounded-xl shadow-sm border border-gray-100">
            <p class="text-sm text-gray-500">공개 노래</p>
            <p class="text-2xl font-bold text-emerald-600 mt-1"><?php echo number_format((int)($summary['public'] ?? 0)); ?></p>
        </div>
        <div class="bg-white p-5 rounded-xl shadow-sm border border-gray-100">
            <p class="text-sm text-gray-500">비공개 노래</p>
            <p class="text-2xl font-bold text-zinc-700 mt-1"><?php echo number_format((int)($summary['private'] ?? 0)); ?></p>
        </div>
    </div>

    <?php if (!empty($message)): ?>
    <div class="p-4 rounded-lg bg-green-50 text-green-700 border border-green-200">
        <?php echo htmlspecialchars($message); ?>
    </div>
    <?php endif; ?>

    <?php if (!empty($error)): ?>
    <div class="p-4 rounded-lg bg-red-50 text-red-700 border border-red-200">
        <?php echo htmlspecialchars($error); ?>
    </div>
    <?php endif; ?>

    <div class="bg-white p-6 rounded-xl shadow-sm border border-gray-100">
        <div class="flex flex-wrap items-center gap-2 mb-4">
            <a href="<?php echo $visibilityLinks['all']; ?>" class="px-3 py-1.5 rounded-lg text-sm border <?php echo $visibility === 'all' ? 'bg-gray-900 text-white border-gray-900' : 'text-gray-600 border-gray-200 hover:border-gray-300'; ?>">전체</a>
            <a href="<?php echo $visibilityLinks['public']; ?>" class="px-3 py-1.5 rounded-lg text-sm border <?php echo $visibility === 'public' ? 'bg-emerald-600 text-white border-emerald-600' : 'text-gray-600 border-gray-200 hover:border-gray-300'; ?>">공개</a>
            <a href="<?php echo $visibilityLinks['private']; ?>" class="px-3 py-1.5 rounded-lg text-sm border <?php echo $visibility === 'private' ? 'bg-zinc-700 text-white border-zinc-700' : 'text-gray-600 border-gray-200 hover:border-gray-300'; ?>">비공개</a>
        </div>

        <form method="GET" class="flex flex-wrap items-center gap-2">
            <input type="hidden" name="page" value="songs">
            <input type="hidden" name="visibility" value="<?php echo htmlspecialchars($visibility); ?>">
            <input type="text" name="search" value="<?php echo htmlspecialchars($search); ?>" placeholder="노래 제목/스타일/사용자 검색" class="w-full md:w-80 px-3 py-2 border rounded-lg text-sm">
            <button type="submit" class="bg-gray-900 text-white px-4 py-2 rounded-lg text-sm hover:bg-gray-800 transition">검색</button>
            <a href="/omu-admin/?page=songs&visibility=<?php echo htmlspecialchars($visibility); ?>" class="text-sm text-gray-500 hover:text-gray-800">초기화</a>
        </form>
    </div>

    <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left">
                <thead class="bg-gray-50 border-b border-gray-100">
                    <tr>
                        <th class="px-6 py-4 text-xs font-bold text-gray-500 uppercase tracking-wider">노래</th>
                        <th class="px-6 py-4 text-xs font-bold text-gray-500 uppercase tracking-wider">사용자</th>
                        <th class="px-6 py-4 text-xs font-bold text-gray-500 uppercase tracking-wider">공개</th>
                        <th class="px-6 py-4 text-xs font-bold text-gray-500 uppercase tracking-wider">반응</th>
                        <th class="px-6 py-4 text-xs font-bold text-gray-500 uppercase tracking-wider">생성일</th>
                        <th class="px-6 py-4 text-xs font-bold text-gray-500 uppercase tracking-wider text-right">작업</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 text-sm">
                    <?php if (empty($songs)): ?>
                    <tr>
                        <td colspan="6" class="px-6 py-12 text-center text-gray-500">표시할 노래가 없습니다.</td>
                    </tr>
                    <?php else: ?>
                    <?php foreach ($songs as $song): ?>
                        <?php
                        $isPublic = (int)($song['is_public'] ?? 0) === 1;
                        $duration = (int)($song['duration'] ?? 0);
                        $mm = floor($duration / 60);
                        $ss = $duration % 60;
                        $durationLabel = $duration > 0 ? sprintf('%d:%02d', $mm, $ss) : '-';
                        ?>
                        <tr class="hover:bg-gray-50">
                            <td class="px-6 py-4 min-w-[260px]">
                                <p class="font-semibold text-gray-800"><?php echo htmlspecialchars((string)($song['title'] ?? 'Untitled')); ?></p>
                                <p class="text-xs text-gray-500 mt-1 truncate max-w-[360px]"><?php echo htmlspecialchars((string)($song['style'] ?? '')); ?></p>
                                <p class="text-xs text-gray-400 mt-1">ID: <?php echo (int)($song['id'] ?? 0); ?> · 길이 <?php echo $durationLabel; ?> · 다운로드 <?php echo number_format((int)($song['download_count'] ?? 0)); ?></p>
                            </td>
                            <td class="px-6 py-4 min-w-[220px]">
                                <p class="font-medium text-gray-800"><?php echo htmlspecialchars((string)($song['user_name'] ?? '-')); ?></p>
                                <p class="text-xs text-gray-500"><?php echo htmlspecialchars((string)($song['user_email'] ?? '-')); ?></p>
                            </td>
                            <td class="px-6 py-4">
                                <?php if ($isPublic): ?>
                                    <span class="inline-flex px-2.5 py-1 rounded-full text-xs font-semibold bg-emerald-100 text-emerald-700">공개</span>
                                <?php else: ?>
                                    <span class="inline-flex px-2.5 py-1 rounded-full text-xs font-semibold bg-zinc-100 text-zinc-700">비공개</span>
                                <?php endif; ?>
                            </td>
                            <td class="px-6 py-4 text-gray-600">
                                <span class="inline-flex items-center gap-2">좋아요 <?php echo number_format((int)($song['like_count'] ?? 0)); ?></span>
                                <span class="inline-flex items-center gap-2 ml-3">리뷰 <?php echo number_format((int)($song['review_count'] ?? 0)); ?></span>
                            </td>
                            <td class="px-6 py-4 text-gray-500">
                                <?php echo !empty($song['created_at']) ? date('Y-m-d H:i', strtotime((string)$song['created_at'])) : '-'; ?>
                            </td>
                            <td class="px-6 py-4">
                                <div class="flex flex-wrap items-center justify-end gap-2">
                                    <a href="/api/songs.php?action=download&id=<?php echo (int)($song['id'] ?? 0); ?>" class="px-2.5 py-1.5 rounded-lg text-xs border border-gray-200 text-gray-600 hover:bg-gray-50" target="_blank">다운로드</a>

                                    <form method="POST" class="inline">
                                        <input type="hidden" name="action" value="set_visibility">
                                        <input type="hidden" name="song_id" value="<?php echo (int)($song['id'] ?? 0); ?>">
                                        <input type="hidden" name="is_public" value="<?php echo $isPublic ? '0' : '1'; ?>">
                                        <button type="submit" class="px-2.5 py-1.5 rounded-lg text-xs border <?php echo $isPublic ? 'border-zinc-300 text-zinc-700 hover:bg-zinc-50' : 'border-emerald-300 text-emerald-700 hover:bg-emerald-50'; ?>">
                                            <?php echo $isPublic ? '비공개로' : '공개로'; ?>
                                        </button>
                                    </form>

                                    <form method="POST" onsubmit="return confirm('이 노래를 삭제하시겠습니까?');" class="inline">
                                        <input type="hidden" name="action" value="delete_song">
                                        <input type="hidden" name="song_id" value="<?php echo (int)($song['id'] ?? 0); ?>">
                                        <button type="submit" class="px-2.5 py-1.5 rounded-lg text-xs border border-red-200 text-red-600 hover:bg-red-50">삭제</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
