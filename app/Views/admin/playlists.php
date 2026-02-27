<?php require_once __DIR__ . '/_guard.php'; ?>
<?php
$playlists = is_array($playlists ?? null) ? $playlists : [];
$playlistSongsMap = is_array($playlistSongsMap ?? null) ? $playlistSongsMap : [];
$summary = is_array($summary ?? null) ? $summary : [
    'total_playlists' => 0,
    'total_songs' => 0,
    'users' => 0,
];
$search = (string) ($search ?? '');

if (!function_exists('admin_playlist_h')) {
    function admin_playlist_h($value): string
    {
        return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
    }
}
?>

<div class="space-y-6">
    <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-3 gap-4">
        <div class="bg-white p-5 rounded-xl shadow-sm border border-gray-100">
            <p class="text-sm text-gray-500">전체 플레이리스트</p>
            <p class="mt-1 text-2xl font-bold text-gray-800"><?php echo number_format((int) ($summary['total_playlists'] ?? 0)); ?></p>
        </div>
        <div class="bg-white p-5 rounded-xl shadow-sm border border-gray-100">
            <p class="text-sm text-gray-500">저장된 전체 곡</p>
            <p class="mt-1 text-2xl font-bold text-cyan-600"><?php echo number_format((int) ($summary['total_songs'] ?? 0)); ?></p>
        </div>
        <div class="bg-white p-5 rounded-xl shadow-sm border border-gray-100">
            <p class="text-sm text-gray-500">플레이리스트 사용자</p>
            <p class="mt-1 text-2xl font-bold text-violet-600"><?php echo number_format((int) ($summary['users'] ?? 0)); ?></p>
        </div>
    </div>

    <?php if (!empty($message)): ?>
        <div class="p-4 rounded-lg bg-green-50 text-green-700 border border-green-200">
            <?php echo admin_playlist_h($message); ?>
        </div>
    <?php endif; ?>

    <?php if (!empty($error)): ?>
        <div class="p-4 rounded-lg bg-red-50 text-red-700 border border-red-200">
            <?php echo admin_playlist_h($error); ?>
        </div>
    <?php endif; ?>

    <div class="bg-white p-5 rounded-xl shadow-sm border border-gray-100">
        <form method="GET" class="flex flex-wrap items-center gap-2">
            <input type="hidden" name="page" value="playlists">
            <input
                type="text"
                name="search"
                value="<?php echo admin_playlist_h($search); ?>"
                placeholder="플레이리스트명, 사용자명, 이메일 검색"
                class="w-full md:w-80 px-3 py-2 border border-gray-200 rounded-lg text-sm"
            >
            <button type="submit" class="px-4 py-2 rounded-lg bg-gray-900 text-white text-sm hover:bg-gray-800 transition">검색</button>
            <?php if ($search !== ''): ?>
                <a href="/omu-admin/?page=playlists" class="text-sm text-gray-500 hover:text-gray-800">초기화</a>
            <?php endif; ?>
        </form>
    </div>

    <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left">
                <thead class="bg-gray-50 border-b border-gray-100">
                    <tr>
                        <th class="px-6 py-4 text-xs font-bold text-gray-500 uppercase tracking-wider">플레이리스트</th>
                        <th class="px-6 py-4 text-xs font-bold text-gray-500 uppercase tracking-wider">사용자</th>
                        <th class="px-6 py-4 text-xs font-bold text-gray-500 uppercase tracking-wider">곡 목록</th>
                        <th class="px-6 py-4 text-xs font-bold text-gray-500 uppercase tracking-wider">수정일</th>
                        <th class="px-6 py-4 text-xs font-bold text-gray-500 uppercase tracking-wider text-right">관리</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 text-sm">
                    <?php if (empty($playlists)): ?>
                        <tr>
                            <td colspan="5" class="px-6 py-12 text-center text-gray-500">플레이리스트 데이터가 없습니다.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($playlists as $playlist): ?>
                            <?php
                            $playlistId = (int) ($playlist['id'] ?? 0);
                            $songs = $playlistSongsMap[$playlistId] ?? [];
                            $songCount = (int) ($playlist['song_count'] ?? count($songs));
                            $thumbnail = trim((string) ($playlist['thumbnail_url'] ?? ''));
                            if ($thumbnail === '') {
                                $thumbnail = '/images/omu-logo.png';
                            }
                            ?>
                            <tr class="hover:bg-gray-50">
                                <td class="px-6 py-4 min-w-[280px]">
                                    <div class="flex items-center gap-3">
                                        <img src="<?php echo admin_playlist_h($thumbnail); ?>" alt="" class="w-11 h-11 rounded-lg object-cover border border-gray-200">
                                        <div class="min-w-0">
                                            <p class="font-semibold text-gray-800 truncate"><?php echo admin_playlist_h($playlist['name'] ?? 'My Playlist'); ?></p>
                                            <p class="text-xs text-gray-500">ID: <?php echo $playlistId; ?></p>
                                        </div>
                                    </div>
                                </td>
                                <td class="px-6 py-4 min-w-[220px]">
                                    <p class="font-medium text-gray-800"><?php echo admin_playlist_h($playlist['user_name'] ?? 'Unknown'); ?></p>
                                    <p class="text-xs text-gray-500"><?php echo admin_playlist_h($playlist['user_email'] ?? '-'); ?></p>
                                    <p class="text-xs text-gray-400 mt-1">UID: <?php echo (int) ($playlist['user_id'] ?? 0); ?></p>
                                </td>
                                <td class="px-6 py-4 min-w-[260px]">
                                    <p class="text-xs font-semibold text-cyan-700 mb-2"><?php echo number_format($songCount); ?>곡</p>
                                    <details class="rounded-lg border border-gray-200 bg-gray-50">
                                        <summary class="cursor-pointer px-3 py-2 text-xs text-gray-700 font-medium">목록 보기</summary>
                                        <div class="px-3 pb-3 space-y-1 max-h-44 overflow-y-auto">
                                            <?php if (empty($songs)): ?>
                                                <p class="text-xs text-gray-500 py-2">곡 정보가 없습니다.</p>
                                            <?php else: ?>
                                                <?php foreach ($songs as $song): ?>
                                                    <div class="rounded-md border border-gray-200 bg-white px-2 py-1.5">
                                                        <p class="text-xs font-medium text-gray-800 truncate"><?php echo admin_playlist_h($song['title'] ?? 'Untitled'); ?></p>
                                                        <p class="text-[11px] text-gray-500 truncate"><?php echo admin_playlist_h($song['artist'] ?? 'OMU Studio'); ?></p>
                                                    </div>
                                                <?php endforeach; ?>
                                            <?php endif; ?>
                                        </div>
                                    </details>
                                </td>
                                <td class="px-6 py-4 text-gray-500">
                                    <?php echo !empty($playlist['updated_at']) ? admin_playlist_h(date('Y-m-d H:i', strtotime((string) $playlist['updated_at']))) : '-'; ?>
                                </td>
                                <td class="px-6 py-4 text-right">
                                    <form method="POST" onsubmit="return confirm('이 플레이리스트를 삭제하시겠습니까?');" class="inline">
                                        <input type="hidden" name="action" value="delete_playlist">
                                        <input type="hidden" name="playlist_id" value="<?php echo $playlistId; ?>">
                                        <button type="submit" class="px-3 py-1.5 rounded-lg text-xs border border-red-200 text-red-600 hover:bg-red-50">
                                            삭제
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
