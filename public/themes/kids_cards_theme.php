<?php
$pageTitle = 'OMU 키즈 테마';
$pageDescription = '유아/어린이 노래를 빠르게 만드는 카드형 메인 페이지';

if (!function_exists('omu_kids_theme_safe_text')) {
    function omu_kids_theme_safe_text(string $value): string
    {
        return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
    }
}

if (!function_exists('omu_kids_theme_safe_class')) {
    function omu_kids_theme_safe_class(string $value): string
    {
        $clean = (string) preg_replace('/[^a-zA-Z0-9:\-_\s\/\[\]\.]/', '', $value);
        return trim($clean);
    }
}

$cards = [];
$cardsPath = __DIR__ . '/kids_cards_theme.cards.json';
if (is_file($cardsPath)) {
    $rawJson = (string) file_get_contents($cardsPath);
    // Allow UTF-8 BOM so admin/script saves do not break card loading.
    $rawJson = preg_replace('/^\xEF\xBB\xBF/', '', $rawJson) ?? $rawJson;
    $decoded = json_decode($rawJson, true);
    if (is_array($decoded)) {
        $cards = $decoded;
    }
}

if (empty($cards)) {
    $cards = [
        [
            'id' => 'morning_wakeup',
            'title' => '아침 기상',
            'subtitle' => '하루 시작을 돕는 밝은 노래',
            'thumb_text' => '기상송',
            'accent' => 'from-amber-300 via-orange-300 to-pink-300',
            'style' => 'kids pop, bright ukulele, hand claps, simple rhythm, child-friendly vocal',
            'title_suffix' => '아침 노래',
            'prompt' => '유아와 어린이를 위한 즐거운 기상 노래를 만들어 주세요. 짧고 반복적인 문장으로 쉽게 따라 부를 수 있게 구성해 주세요.',
        ],
    ];
}

require_once __DIR__ . '/../includes/header.php';
?>

<section class="relative pt-28 pb-12 px-4">
    <div class="max-w-7xl mx-auto">
        <div class="rounded-3xl border border-white/10 bg-white/5 backdrop-blur-xl p-6 md:p-8">
            <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-5">
                <div>
                    <span class="inline-flex items-center px-3 py-1 rounded-full bg-white/10 text-xs font-semibold text-cyan-100 border border-white/15">키즈 뮤직 테마</span>
                    <h1 class="mt-4 text-3xl md:text-5xl font-extrabold leading-tight text-white">반응형 카드 테마로 어린이 노래를 쉽게 만드세요</h1>
                    <p class="mt-3 text-sm md:text-base text-zinc-300 max-w-3xl">
                        카드를 선택하고 아이 이름만 입력하면 아동 친화형 노래를 빠르게 만들 수 있습니다. 관리자에서 켜고 끌 수 있는 모듈형 테마입니다.
                    </p>
                </div>
                <div class="grid grid-cols-2 gap-3 text-xs md:text-sm text-zinc-100">
                    <div class="rounded-2xl bg-white/10 border border-white/15 p-3">
                        <p class="font-semibold">카드형 빠른 제작</p>
                        <p class="mt-1 text-zinc-300">부모와 교사가 빠르게 선택 가능</p>
                    </div>
                    <div class="rounded-2xl bg-white/10 border border-white/15 p-3">
                        <p class="font-semibold">모바일 최적화</p>
                        <p class="mt-1 text-zinc-300">작은 화면에서도 보기 편한 구성</p>
                    </div>
                    <div class="rounded-2xl bg-white/10 border border-white/15 p-3">
                        <p class="font-semibold">아동 친화 프롬프트</p>
                        <p class="mt-1 text-zinc-300">쉽고 긍정적인 가사 방향</p>
                    </div>
                    <div class="rounded-2xl bg-white/10 border border-white/15 p-3">
                        <p class="font-semibold">원클릭 기본 복귀</p>
                        <p class="mt-1 text-zinc-300">언제든 기본 메인으로 전환 가능</p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<section class="pb-16 px-4">
    <div class="max-w-7xl mx-auto grid xl:grid-cols-3 gap-6">
        <div class="xl:col-span-2 rounded-3xl border border-white/10 bg-white/5 backdrop-blur-xl p-5 md:p-6">
            <div class="flex items-center justify-between gap-3 mb-4">
                <h2 class="text-xl md:text-2xl font-bold text-white">테마 카드</h2>
                <a href="/studio/" class="text-xs md:text-sm font-semibold text-cyan-200 hover:text-cyan-100 transition">스튜디오 열기</a>
            </div>
            <div id="kidsThemeCardGrid" class="grid grid-cols-2 lg:grid-cols-3 gap-4">
                <?php foreach ($cards as $card): ?>
                    <?php
                    $cardId = (string) ($card['id'] ?? '');
                    $title = (string) ($card['title'] ?? '테마');
                    $subtitle = (string) ($card['subtitle'] ?? '');
                    $thumbText = (string) ($card['thumb_text'] ?? $title);
                    $accent = omu_kids_theme_safe_class((string) ($card['accent'] ?? 'from-indigo-300 via-purple-300 to-pink-300'));
                    $imageUrl = trim((string) ($card['image_url'] ?? ''));
                    ?>
                    <button type="button"
                        class="kids-theme-card text-left rounded-2xl border border-white/15 bg-black/25 hover:bg-black/35 transition p-3 md:p-4"
                        data-card-id="<?php echo omu_kids_theme_safe_text($cardId); ?>">
                        <div class="relative overflow-hidden rounded-xl aspect-square flex items-end p-3">
                            <?php if ($imageUrl !== ''): ?>
                                <img src="<?php echo omu_kids_theme_safe_text($imageUrl); ?>" alt="<?php echo omu_kids_theme_safe_text($title); ?>" class="absolute inset-0 w-full h-full object-cover" loading="lazy">
                                <div class="absolute inset-0 bg-gradient-to-t from-black/50 via-black/15 to-transparent"></div>
                            <?php else: ?>
                                <div class="absolute inset-0 bg-gradient-to-br <?php echo $accent !== '' ? $accent : 'from-indigo-300 via-purple-300 to-pink-300'; ?>"></div>
                            <?php endif; ?>
                            <span class="relative inline-flex items-center px-2.5 py-1 rounded-full bg-black/45 text-[11px] font-semibold tracking-wide text-white"><?php echo omu_kids_theme_safe_text($thumbText); ?></span>
                        </div>
                        <h3 class="mt-3 text-sm md:text-base font-semibold text-white"><?php echo omu_kids_theme_safe_text($title); ?></h3>
                        <p class="mt-1 text-xs md:text-sm text-zinc-300 min-h-[2.3rem]"><?php echo omu_kids_theme_safe_text($subtitle); ?></p>
                    </button>
                <?php endforeach; ?>
            </div>
        </div>

        <aside class="rounded-3xl border border-white/10 bg-white/5 backdrop-blur-xl p-5 md:p-6 h-fit">
            <h2 class="text-xl font-bold text-white">간편 노래 만들기</h2>
            <p class="mt-2 text-sm text-zinc-300">카드를 고르고 짧은 입력만으로 바로 생성하세요.</p>

            <div class="mt-4 space-y-3">
                <div>
                    <label for="kidsThemeChildName" class="text-xs font-semibold text-zinc-300">아이 이름</label>
                    <input id="kidsThemeChildName" type="text" class="mt-1 w-full rounded-xl border border-white/15 bg-black/35 px-3 py-2.5 text-sm text-white focus:outline-none focus:ring-2 focus:ring-cyan-400/70" placeholder="예: 민서">
                </div>
                <div>
                    <label for="kidsThemeAgeRange" class="text-xs font-semibold text-zinc-300">연령대</label>
                    <select id="kidsThemeAgeRange" class="mt-1 w-full rounded-xl border border-white/15 bg-black/35 px-3 py-2.5 text-sm text-white focus:outline-none focus:ring-2 focus:ring-cyan-400/70">
                        <option value="2-4">2-4</option>
                        <option value="5-7">5-7</option>
                        <option value="8-10">8-10</option>
                    </select>
                </div>
                <div>
                    <label for="kidsThemeRequest" class="text-xs font-semibold text-zinc-300">보호자 메모 (선택)</label>
                    <textarea id="kidsThemeRequest" rows="3" class="mt-1 w-full rounded-xl border border-white/15 bg-black/35 px-3 py-2.5 text-sm text-white focus:outline-none focus:ring-2 focus:ring-cyan-400/70" placeholder="좋아하는 단어, 수업 주제, 가족 행사 등"></textarea>
                </div>
            </div>

            <div class="mt-4 rounded-2xl border border-cyan-300/35 bg-cyan-400/10 p-3">
                <p class="text-xs text-cyan-100">선택된 카드</p>
                <p id="kidsThemeSelectedCardTitle" class="mt-1 text-sm font-semibold text-white">-</p>
                <p id="kidsThemeSelectedCardSubtitle" class="mt-1 text-xs text-zinc-300">카드를 선택해 주세요.</p>
            </div>

            <button id="kidsThemeGenerateButton" type="button"
                class="mt-4 w-full rounded-xl bg-gradient-to-r from-cyan-500 to-blue-500 px-4 py-3 text-sm font-semibold text-white hover:opacity-90 transition">
                노래 생성
            </button>
            <p id="kidsThemeStatus" class="mt-3 text-xs text-zinc-300">준비 완료</p>
        </aside>
    </div>
</section>

<section class="pb-24 px-4">
    <div class="max-w-7xl mx-auto rounded-3xl border border-white/10 bg-white/5 backdrop-blur-xl p-5 md:p-6">
        <h2 class="text-xl md:text-2xl font-bold text-white">생성된 노래</h2>
        <p class="mt-2 text-sm text-zinc-300">재생 버튼을 눌러 바로 들어보세요.</p>
        <div id="kidsThemeResultList" class="mt-5 space-y-3">
            <div class="rounded-2xl border border-white/10 bg-black/20 p-4 text-sm text-zinc-400">아직 생성된 노래가 없습니다.</div>
        </div>
    </div>
</section>

<script>
window.__omuKidsThemeCards = <?php echo json_encode($cards, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); ?>;
</script>
<script>
(() => {
    const cards = Array.isArray(window.__omuKidsThemeCards) ? window.__omuKidsThemeCards : [];
    const cardGrid = document.getElementById('kidsThemeCardGrid');
    const selectedTitle = document.getElementById('kidsThemeSelectedCardTitle');
    const selectedSubtitle = document.getElementById('kidsThemeSelectedCardSubtitle');
    const childNameInput = document.getElementById('kidsThemeChildName');
    const ageRangeInput = document.getElementById('kidsThemeAgeRange');
    const requestInput = document.getElementById('kidsThemeRequest');
    const generateButton = document.getElementById('kidsThemeGenerateButton');
    const statusEl = document.getElementById('kidsThemeStatus');
    const resultList = document.getElementById('kidsThemeResultList');

    if (!cardGrid || !generateButton || !statusEl || !resultList) {
        return;
    }

    const state = {
        selectedCardId: cards.length > 0 ? String(cards[0].id || '') : '',
        busy: false,
        playlist: [],
    };

    const escapeHtml = (value) => String(value || '')
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#039;');

    const setStatus = (message, tone = 'info') => {
        statusEl.textContent = String(message || '');
        statusEl.className = 'mt-3 text-xs';
        if (tone === 'error') {
            statusEl.classList.add('text-rose-300');
            return;
        }
        if (tone === 'success') {
            statusEl.classList.add('text-emerald-300');
            return;
        }
        statusEl.classList.add('text-zinc-300');
    };

    const getCardById = (cardId) => cards.find((card) => String(card.id || '') === String(cardId || '')) || null;

    const syncSelectedCardUI = () => {
        const selectedCard = getCardById(state.selectedCardId);
        document.querySelectorAll('.kids-theme-card').forEach((buttonEl) => {
            const isSelected = String(buttonEl.dataset.cardId || '') === String(state.selectedCardId || '');
            buttonEl.classList.toggle('ring-2', isSelected);
            buttonEl.classList.toggle('ring-cyan-300', isSelected);
            buttonEl.classList.toggle('bg-cyan-500/10', isSelected);
        });

        if (!selectedCard) {
            selectedTitle.textContent = '-';
            selectedSubtitle.textContent = '카드를 선택해 주세요.';
            return;
        }

        selectedTitle.textContent = String(selectedCard.title || '테마');
        selectedSubtitle.textContent = String(selectedCard.subtitle || '');
    };

    const renderResults = (songs) => {
        if (!Array.isArray(songs) || songs.length === 0) {
            resultList.innerHTML = '<div class="rounded-2xl border border-white/10 bg-black/20 p-4 text-sm text-zinc-400">재생 가능한 결과가 없습니다.</div>';
            return;
        }

        resultList.innerHTML = songs.map((song, index) => {
            return `
                <div class="rounded-2xl border border-white/10 bg-black/20 p-4 flex flex-col sm:flex-row sm:items-center gap-3">
                    <div class="flex-1 min-w-0">
                        <p class="text-sm font-semibold text-white truncate">${escapeHtml(song.title || `Song ${index + 1}`)}</p>
                        <p class="text-xs text-zinc-300 truncate">${escapeHtml(song.artist || 'OMU 키즈 테마')}</p>
                    </div>
                    <button type="button"
                        class="kids-theme-play-btn inline-flex items-center justify-center rounded-lg border border-cyan-300/40 px-3 py-2 text-xs font-semibold text-cyan-100 hover:bg-cyan-400/10 transition"
                        data-play-index="${index}">
                        재생
                    </button>
                </div>
            `;
        }).join('');
    };

    const playByIndex = (index) => {
        const targetIndex = Number(index);
        if (!Number.isFinite(targetIndex) || targetIndex < 0 || targetIndex >= state.playlist.length) {
            return;
        }

        const song = state.playlist[targetIndex];
        if (!song || !song.audio_url) {
            return;
        }

        if (window.globalPlayer && typeof window.globalPlayer.setPlaylist === 'function') {
            window.globalPlayer.setPlaylist(state.playlist, targetIndex);
            return;
        }

        if (window.globalPlayer && typeof window.globalPlayer.play === 'function') {
            window.globalPlayer.play(song);
            return;
        }

        const fallback = new Audio(song.audio_url);
        fallback.play().catch(() => {});
    };

    const setBusy = (busy) => {
        state.busy = !!busy;
        generateButton.disabled = state.busy;
        generateButton.classList.toggle('opacity-60', state.busy);
        generateButton.classList.toggle('cursor-not-allowed', state.busy);
        generateButton.textContent = state.busy ? '생성 중...' : '노래 생성';
    };

    const composePrompt = (card, childName, ageRange, parentNote) => {
        const parts = [
            String(card.prompt || ''),
            `아이 이름: ${childName}.`,
            `대상 연령대: ${ageRange}.`,
            '어린이가 이해하기 쉬운 짧은 문장과 반복 구조로 작성해 주세요.',
            '성인 주제나 난해한 비유는 피하고 밝고 안전한 표현을 사용해 주세요.',
        ];
        if (parentNote) {
            parts.push(`보호자 메모: ${parentNote}.`);
        }
        return parts.join(' ');
    };

    const generateSong = async () => {
        if (state.busy) {
            return;
        }

        if (!window.isLoggedIn) {
            if (typeof window.openModal === 'function') {
                window.openModal('loginModal');
            }
            setStatus('노래 생성은 로그인 후 이용할 수 있습니다.', 'error');
            return;
        }

        const card = getCardById(state.selectedCardId);
        if (!card) {
            setStatus('테마 카드를 먼저 선택해 주세요.', 'error');
            return;
        }

        const childName = String(childNameInput.value || '').trim();
        if (childName === '') {
            childNameInput.focus();
            setStatus('아이 이름을 입력해 주세요.', 'error');
            return;
        }

        const ageRange = String(ageRangeInput.value || '2-4');
        const parentNote = String(requestInput.value || '').trim();
        const titleSuffix = String(card.title_suffix || card.title || '노래');
        const payload = {
            title: `${childName} - ${titleSuffix}`,
            style: String(card.style || 'kids pop, playful, positive, singalong'),
            prompt: composePrompt(card, childName, ageRange, parentNote),
        };

        setBusy(true);
        setStatus('노래를 생성하고 있습니다...', 'info');

        try {
            const response = await fetch('/api/generate.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify(payload),
            });

            const data = await response.json().catch(() => ({
                success: false,
                error: '서버 응답이 올바르지 않습니다.',
            }));

            if (data.requireLogin) {
                if (typeof window.openModal === 'function') {
                    window.openModal('loginModal');
                }
                setStatus('로그인 세션이 필요합니다.', 'error');
                return;
            }

            if (!data.success) {
                throw new Error(String(data.error || '노래 생성에 실패했습니다.'));
            }

            const rows = Array.isArray(data.songs) && data.songs.length > 0 ? data.songs : [data];
            const normalizedSongs = rows.map((row, idx) => {
                const audioUrl = String(row.audio_url || row.stream_url || '').trim();
                return {
                    id: row.id ?? row.song_id ?? null,
                    song_id: row.song_id ?? row.id ?? null,
                    title: String(row.title || data.title || `노래 ${idx + 1}`),
                    artist: 'OMU 키즈 테마',
                    audio_url: audioUrl,
                    stream_url: String(row.stream_url || audioUrl),
                    image_url: String(row.image_url || data.image_url || '/images/omu-logo.png'),
                    download_url: String(row.download_url || data.download_url || ''),
                };
            }).filter((song) => song.audio_url !== '');

            state.playlist = normalizedSongs;
            renderResults(normalizedSongs);

            if (normalizedSongs.length > 0) {
                playByIndex(0);
            }

            setStatus(`생성 완료: ${normalizedSongs.length}곡`, 'success');
        } catch (error) {
            const message = (error && error.message) ? error.message : '노래 생성에 실패했습니다.';
            setStatus(message, 'error');
        } finally {
            setBusy(false);
        }
    };

    cardGrid.addEventListener('click', (event) => {
        const target = event.target;
        if (!(target instanceof HTMLElement)) {
            return;
        }
        const cardEl = target.closest('.kids-theme-card');
        if (!(cardEl instanceof HTMLElement)) {
            return;
        }
        const cardId = String(cardEl.dataset.cardId || '');
        if (cardId === '') {
            return;
        }
        state.selectedCardId = cardId;
        syncSelectedCardUI();
    });

    resultList.addEventListener('click', (event) => {
        const target = event.target;
        if (!(target instanceof HTMLElement)) {
            return;
        }
        const playButton = target.closest('.kids-theme-play-btn');
        if (!(playButton instanceof HTMLElement)) {
            return;
        }
        playByIndex(playButton.dataset.playIndex || '-1');
    });

    generateButton.addEventListener('click', generateSong);

    syncSelectedCardUI();
    setStatus(cards.length > 0 ? '준비 완료' : '카드 데이터가 없습니다.', cards.length > 0 ? 'info' : 'error');
})();
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
