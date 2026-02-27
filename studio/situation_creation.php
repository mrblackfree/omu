<?php
require_once __DIR__ . '/includes/creation_bootstrap.php';

$studioBootstrap = studio_creation_bootstrap();
$user = $studioBootstrap['user'];
$userName = $studioBootstrap['userName'];
$userCredits = $studioBootstrap['userCredits'];
$sidebarSongs = $studioBootstrap['sidebarSongs'];
$isAdmin = $studioBootstrap['isAdmin'];
?>
<!DOCTYPE html>
<html lang="ko">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <?php echo omu_render_seo_meta(['title' => '상황별 제작 - OMU Studio']); ?>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap"
        rel="stylesheet">
    <link rel="icon" href="/images/omu-logo.png">
    <?php include __DIR__ . '/includes/creation_common_styles.php'; ?>
</head>

<?php
studio_render_creation_shell_start([
    'active' => 'situation_creation',
    'userName' => $userName,
    'profileImage' => $user['profile_image'] ?? '',
    'userCredits' => $userCredits,
    'isAdmin' => $isAdmin,
    'showUser' => true,
    'logoutUrl' => '/api/auth/logout.php?redirect=/',
    'showCategorySidebar' => false,
]);
?>

<div
    class="relative mb-8 overflow-hidden rounded-3xl border border-zinc-700/50 bg-[linear-gradient(120deg,rgba(254,205,211,0.28),rgba(15,23,42,0.9),rgba(191,219,254,0.24))]">
    <div
        class="absolute inset-0 bg-[radial-gradient(circle_at_18%_20%,rgba(253,230,138,0.22),transparent_48%),radial-gradient(circle_at_78%_28%,rgba(196,181,253,0.22),transparent_52%)]">
    </div>
    <div class="relative px-6 lg:px-10 py-8 lg:py-12 flex flex-col md:flex-row md:items-center justify-between gap-6">
        <div class="flex items-center gap-3">
            <div
                class="w-12 h-12 rounded-2xl bg-gradient-to-br from-rose-300 to-sky-300 flex items-center justify-center shadow-lg shadow-rose-300/30 ring-1 ring-white/20">
                <svg class="w-6 h-6 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                        d="M9 19V6l12-3v13M9 19c0 1.105-1.343 2-3 2s-3-.895-3-2 1.343-2 3-2 3 .895 3 2zm12-3c0 1.105-1.343 2-3 2s-3-.895-3-2 1.343-2 3-2 3 .895 3 2zM9 10l12-3" />
                </svg>
            </div>
            <div>
                <h1 class="text-2xl lg:text-3xl font-bold tracking-tight">상황별 제작</h1>
                <p class="text-sm text-zinc-200/90">장면과 장소, 시간대에 맞춘 음악을 빠르게 제작합니다.</p>
                <div class="mt-3 flex flex-wrap gap-2 text-xs font-semibold">
                    <span class="px-2.5 py-1 rounded-full bg-rose-200/30 text-rose-100 border border-rose-200/50">테마
                        프리셋</span>
                    <span class="px-2.5 py-1 rounded-full bg-sky-200/30 text-sky-100 border border-sky-200/50">감정
                        톤</span>
                    <span class="px-2.5 py-1 rounded-full bg-amber-200/20 text-amber-100 border border-amber-200/40">스토리
                        강조</span>
                </div>
            </div>
        </div>

        <div class="hidden lg:flex items-center gap-4">
            <button onclick="toggleNotificationBox()"
                class="notif-trigger group relative flex items-center gap-3 px-4 py-2.5 rounded-2xl bg-zinc-900/70 border border-zinc-700/60 hover:bg-zinc-800/70 transition shadow-[0_8px_20px_rgba(0,0,0,0.35)]">
                <span class="flex items-center justify-center w-9 h-9 rounded-xl bg-white/5 border border-white/10">
                    <svg class="w-5 h-5 text-zinc-300 group-hover:text-white transition" fill="none"
                        stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9" />
                    </svg>
                </span>
                <div class="flex flex-col leading-tight">
                    <span class="text-[10px] uppercase tracking-[0.2em] text-zinc-500">메세지함</span>
                    <span class="text-sm font-semibold text-zinc-100 group-hover:text-white transition">메세지함</span>
                </div>
                <span id="notifBadgeDesktop"
                    class="ml-auto text-[11px] font-semibold px-2.5 py-1 rounded-full bg-rose-500/20 text-rose-100 border border-rose-300/40 hidden">0</span>
            </button>
        </div>
    </div>
</div>

<form id="generateForm" class="mb-10">
    <div class="grid grid-cols-1 xl:grid-cols-12 gap-6">
        <section class="xl:col-span-7 rounded-3xl border border-white/10 bg-white/[0.03] backdrop-blur-xl p-5 lg:p-7">
            <div class="flex items-center justify-between gap-3 mb-4">
                <div>
                    <h2 class="text-lg lg:text-xl font-bold text-white">분류 카드 선택</h2>
                    <p class="text-xs lg:text-sm text-zinc-400 mt-1">메인페이지처럼 카드로 분류를 고르고 바로 제작하세요.</p>
                </div>
            </div>

            <div id="topCategoryCardContainer"
                class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-5 lg:grid-cols-5 gap-2 lg:gap-1.5">
                <div class="h-20 rounded-2xl bg-zinc-800/60 animate-pulse"></div>
                <div class="h-20 rounded-2xl bg-zinc-800/60 animate-pulse"></div>
                <div class="h-20 rounded-2xl bg-zinc-800/60 animate-pulse"></div>
                <div class="h-20 rounded-2xl bg-zinc-800/60 animate-pulse"></div>
                <div class="h-20 rounded-2xl bg-zinc-800/60 animate-pulse"></div>
            </div>

            <div id="categoryInlineContainer" class="mt-5 space-y-4">
                <div class="animate-pulse space-y-3">
                    <div class="h-8 w-52 bg-zinc-800/70 rounded-xl"></div>
                    <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-3">
                        <div class="h-20 rounded-2xl bg-zinc-800/60"></div>
                        <div class="h-20 rounded-2xl bg-zinc-800/60"></div>
                        <div class="h-20 rounded-2xl bg-zinc-800/60"></div>
                    </div>
                </div>
            </div>
        </section>

        <div id="creationFormSection" class="xl:col-span-5 space-y-4">
            <section class="rounded-3xl border border-white/10 bg-white/[0.03] backdrop-blur-xl p-5">
                <div class="flex items-center gap-3 mb-4">
                    <span
                        class="flex items-center justify-center w-8 h-8 rounded-xl bg-gradient-to-br from-purple-600 to-pink-600 text-sm font-bold shadow-lg shadow-purple-500/20">1</span>
                    <h3 class="text-lg font-semibold text-white">분류 확인 및 기본 정보</h3>
                </div>

                <div class="space-y-4">
                    <div id="selectedCategoryDisplay"
                        class="text-left rounded-2xl border border-white/15 bg-zinc-900/55 p-4 flex items-start justify-between gap-3">
                        <div class="flex items-center gap-4 min-w-0">
                            <div id="selectedCategoryIcon"
                                class="w-14 h-14 rounded-2xl bg-gradient-to-br from-violet-500/30 to-rose-400/30 border border-white/15 flex items-center justify-center text-3xl">
                                &#127925;
                            </div>
                            <div class="min-w-0">
                                <h4 id="selectedCategoryName" class="text-lg font-bold text-white truncate">카테고리를 선택해주세요
                                </h4>
                                <p id="selectedCategoryDesc" class="text-sm text-zinc-400 mt-1 line-clamp-2">분류 카드 아래 하위
                                    카테고리에서 원하는 테마를 선택하세요.</p>
                            </div>
                        </div>
                        <span
                            class="shrink-0 text-[11px] px-2.5 py-1 rounded-lg border border-white/20 bg-white/5 text-zinc-300">선택됨</span>
                    </div>

                    <div class="rounded-2xl border border-zinc-700/60 bg-zinc-900/45 p-4">
                        <div class="space-y-4">
                            <div>
                                <label id="nameFieldLabel" class="text-sm font-bold text-zinc-200 block">주인공 이름 <span
                                        class="text-purple-400">*</span></label>
                                <input type="text" id="nameInput" required
                                    class="mt-2 w-full rounded-xl border border-zinc-700/60 bg-zinc-900/60 px-3 py-3 text-base text-white placeholder-zinc-500 focus:outline-none focus:border-purple-500"
                                    placeholder="예: 지우">
                                <p id="nameFieldHint" class="text-xs text-purple-300/80 font-medium mt-2">노래의 중심이 되는 이름을
                                    입력하세요.</p>
                            </div>

                            <div id="modeDetailWrap">
                                <label id="modeDetailLabel" class="text-xs font-semibold text-zinc-300 block mb-2">추가 설명
                                    (선택)</label>
                                <textarea id="additionalPromptInput" rows="3"
                                    class="w-full rounded-xl border border-zinc-700/60 bg-zinc-900/45 p-3 text-sm text-white placeholder-zinc-500 focus:outline-none focus:border-purple-500 transition resize-none"
                                    placeholder="예: 엄마 생일, 결혼 10주년, 졸업식 축하"></textarea>
                                <p id="modeDetailHint" class="text-xs text-zinc-500 mt-2">관계, 상황, 분위기를 짧게 적으면 결과가 더
                                    정교해집니다.</p>
                            </div>
                        </div>
                    </div>
                </div>

                <input type="hidden" id="selectedCategoryId" name="category_id" required>
                <input type="hidden" id="selectedPromptTemplate" name="prompt_template">
                <input type="hidden" id="selectedCategoryMode" name="category_mode" value="default">
            </section>

            <section class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-1 gap-4">
                <div id="voiceStepCard" class="rounded-2xl border border-zinc-700/50 bg-zinc-900/45 p-5">
                    <div class="flex items-center gap-3 mb-3">
                        <span
                            class="flex items-center justify-center w-8 h-8 rounded-xl bg-gradient-to-br from-purple-600 to-pink-600 text-sm font-bold shadow-lg shadow-purple-500/20">2</span>
                        <h3 class="text-lg font-bold text-white">보컬 선택</h3>
                    </div>
                    <p class="text-xs text-zinc-400 mb-3">카테고리 분위기에 맞는 보컬 구성을 선택합니다.</p>
                    <label for="voiceSelect" class="block text-xs font-semibold text-zinc-300 mb-2">보컬 타입</label>
                    <select id="voiceSelect" class="lux-select">
                        <option value="female">여성 솔로</option>
                        <option value="male">남성 솔로</option>
                        <option value="duet">듀엣 (2인)</option>
                        <option value="group">3인 이상 단체</option>
                    </select>
                </div>

                <div id="languageStepCard" class="rounded-2xl border border-zinc-700/50 bg-zinc-900/45 p-5">
                    <div class="flex items-center gap-3 mb-3">
                        <span
                            class="flex items-center justify-center w-8 h-8 rounded-xl bg-gradient-to-br from-purple-600 to-pink-600 text-sm font-bold shadow-lg shadow-purple-500/20">3</span>
                        <h3 class="text-lg font-bold text-white">언어 선택</h3>
                    </div>
                    <p class="text-xs text-zinc-400 mb-3">가사 생성 언어를 선택합니다.</p>
                    <label for="languageSelect" class="block text-xs font-semibold text-zinc-300 mb-2">가사 언어</label>
                    <select id="languageSelect" class="lux-select">
                        <option value="ko">한국어</option>
                        <option value="en">English</option>
                        <option value="ja">일본어</option>
                        <option value="zh">中文</option>
                    </select>
                </div>
            </section>

            <div id="bgmModeNotice" class="hidden rounded-2xl border border-cyan-500/30 bg-cyan-500/10 px-5 py-4">
                <p class="text-sm text-cyan-200 font-semibold">BGM 모드: 보컬과 언어 설정 없이 기악곡으로 생성됩니다.</p>
                <p class="text-xs text-cyan-200/80 mt-1">원하는 장면과 분위기를 추가 설명에 구체적으로 입력해 주세요.</p>
            </div>

            <section
                class="rounded-2xl border border-white/10 bg-gradient-to-r from-purple-600/20 via-fuchsia-500/10 to-sky-500/10 p-5">
                <div class="flex flex-col lg:flex-row xl:flex-col gap-4">
                    <div>
                        <p class="text-sm font-semibold text-white">선택한 분류 기준으로 곡 생성</p>
                        <p class="text-xs text-zinc-300 mt-1">생성 시 1크레딧이 차감되며 약 1~2분이 소요됩니다.</p>
                    </div>
                    <button type="submit" id="generateBtn"
                        class="group relative w-full h-14 rounded-2xl bg-gradient-to-r from-purple-600 to-pink-600 text-white font-bold text-base shadow-xl shadow-purple-500/20 hover:scale-[1.02] active:scale-[0.98] transition-all overflow-hidden">
                        <div
                            class="absolute inset-0 bg-white/20 transform translate-y-full group-hover:translate-y-0 transition-transform duration-300">
                        </div>
                        <span class="relative flex items-center justify-center gap-2">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M14.752 11.168l-3.197-2.132A1 1 0 0010 9.87v4.263a1 1 0 001.555.832l3.197-2.132a1 1 0 000-1.664z" />
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                            </svg>
                            노래 생성하기
                        </span>
                    </button>
                </div>
            </section>
        </div>
    </div>

    <div class="hidden">
        <textarea id="promptInput"></textarea>
        <div id="moodButtons">
            <button class="mood-btn active" data-mood="warm"></button>
        </div>
    </div>
</form>

<?php
studio_render_creation_shell_end([
    'songs' => $sidebarSongs,
    'userCredits' => $userCredits,
    'recentContainerId' => 'recentSongs',
]);
?>

<?php include __DIR__ . '/includes/creation_modals.php'; ?>
<script>window.__CREATION_CATEGORY_KIND = 'situation';</script>
<?php
$creationScriptPath = __DIR__ . '/js/creation_index_script.js';
if (is_file($creationScriptPath)) {
    echo "<script>\n";
    readfile($creationScriptPath);
    echo "\n</script>\n";
} else {
    echo "<script>console.error('Missing script: /studio/js/creation_index_script.js');</script>\n";
}
?>

<?php include_once __DIR__ . '/../public/includes/site_footer.php'; ?>
<?php include_once __DIR__ . '/../public/includes/player.php'; ?>
<?php include_once __DIR__ . '/includes/notification_ui.php'; ?>
</body>

</html>
