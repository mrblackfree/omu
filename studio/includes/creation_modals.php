<!-- Loading Modal -->
<div id="loadingModal" class="fixed inset-0 z-50 hidden">
    <div class="absolute inset-0 bg-black/70 backdrop-blur-md"></div>
    <div class="relative flex items-center justify-center min-h-screen p-4">
        <div
            class="relative bg-zinc-900/95 border border-zinc-700/70 rounded-2xl p-5 max-w-sm w-full shadow-2xl overflow-hidden">
            <div
                class="absolute inset-x-0 top-0 h-px bg-gradient-to-r from-transparent via-purple-400/80 to-transparent">
            </div>
            <button onclick="closeLoadingModal()"
                class="absolute top-3 right-3 w-8 h-8 rounded-full bg-zinc-800/80 hover:bg-zinc-700 text-zinc-400 hover:text-white flex items-center justify-center transition"
                title="창 닫기">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                        d="M6 18L18 6M6 6l12 12" />
                </svg>
            </button>

            <div class="flex items-start gap-4 pr-8">
                <div class="relative w-12 h-12 flex-shrink-0">
                    <div class="absolute inset-0 rounded-full border-2 border-purple-500/25"></div>
                    <div
                        class="absolute inset-0 rounded-full border-2 border-transparent border-t-purple-400 animate-spin">
                    </div>
                    <div
                        class="absolute inset-2 rounded-full bg-gradient-to-br from-purple-500/30 to-pink-500/20 flex items-center justify-center text-lg">
                        &#127925;
                    </div>
                </div>
                <div class="min-w-0">
                    <h3 class="text-base font-bold text-white leading-snug">OMU가 세상에 하나뿐인 노래를 만들고 있어요</h3>
                    <p class="text-xs text-zinc-400 mt-1.5 leading-relaxed">잠시만 기다려주세요. 창을 닫아도 백그라운드에서 생성이 계속됩니다.
                    </p>
                </div>
            </div>

            <div class="mt-4 flex items-center justify-between gap-3">
                <div
                    class="inline-flex items-center gap-1.5 text-xs text-purple-200 bg-purple-500/15 border border-purple-500/30 rounded-full px-2.5 py-1">
                    <span id="loadingCountdown" class="font-bold">3</span>초 후 자동 닫힘
                </div>
                <button onclick="closeLoadingModal()"
                    class="px-3 py-1.5 rounded-lg bg-zinc-800 hover:bg-zinc-700 text-zinc-200 transition text-xs font-semibold">
                    백그라운드로 전환
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Result Modal -->
<div id="resultModal" class="fixed inset-0 z-[205] hidden">
    <div class="absolute inset-0 bg-black/80 backdrop-blur-md"></div>
    <div class="relative flex items-center justify-center min-h-screen p-4">
        <div
            class="omu-result-modal-panel relative w-full max-w-2xl overflow-hidden rounded-3xl border border-white/15 bg-[radial-gradient(circle_at_top,_rgba(147,51,234,0.22),_rgba(24,24,27,0.96)_55%)] shadow-[0_30px_120px_rgba(0,0,0,0.7)]">
            <div class="pointer-events-none absolute -top-20 -right-16 h-56 w-56 rounded-full bg-pink-400/20 blur-3xl"></div>
            <div class="pointer-events-none absolute -bottom-24 -left-20 h-64 w-64 rounded-full bg-indigo-400/20 blur-3xl"></div>
            <div class="pointer-events-none absolute inset-x-0 top-0 h-px bg-gradient-to-r from-transparent via-fuchsia-300/80 to-transparent"></div>

            <button onclick="closeResultModal()"
                class="absolute right-4 top-4 z-10 inline-flex h-10 w-10 items-center justify-center rounded-full border border-white/10 bg-black/35 text-zinc-300 transition hover:bg-black/60 hover:text-white"
                aria-label="닫기">
                <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                </svg>
            </button>

            <div class="p-6 sm:p-8">
                <div class="mb-5 inline-flex items-center gap-2 rounded-full border border-emerald-300/30 bg-emerald-400/15 px-3 py-1 text-[11px] font-semibold tracking-[0.16em] text-emerald-100">
                    GENERATION COMPLETE
                </div>

                <div class="flex flex-col gap-5 sm:flex-row sm:items-center">
                    <div id="resultArtworkWrap"
                        class="mx-auto h-28 w-28 shrink-0 overflow-hidden rounded-2xl border border-white/10 bg-zinc-900/70 shadow-[0_16px_45px_rgba(0,0,0,0.45)] sm:mx-0">
                        <img id="resultImage" src="" alt="" class="hidden h-full w-full object-cover">
                        <div id="resultPlaceholder" class="flex h-full w-full items-center justify-center text-fuchsia-200/55">
                            <svg class="h-12 w-12" fill="currentColor" viewBox="0 0 24 24">
                                <path d="M12 3v10.55c-.59-.34-1.27-.55-2-.55-2.21 0-4 1.79-4 4s1.79 4 4 4 4-1.79 4-4V7h4V3h-6z" />
                            </svg>
                        </div>
                    </div>

                    <div class="min-w-0 flex-1 text-center sm:text-left">
                        <h3 id="resultTitle" class="text-2xl font-bold leading-tight text-white sm:text-[30px]">노래 생성 완료</h3>
                        <p id="resultSubtitle" class="mt-2 text-sm leading-relaxed text-zinc-300">완성된 곡을 바로 들어보세요.</p>
                        <p id="resultSongMeta" class="mt-2 text-xs text-zinc-400"></p>
                    </div>
                </div>

                <div id="resultSongTabs" class="mt-5 hidden gap-2 overflow-x-auto pb-1"></div>

                <div id="resultLyricsWrap" class="mt-5 hidden">
                    <p class="mb-2 text-xs font-semibold uppercase tracking-[0.14em] text-zinc-400">Lyrics Preview</p>
                    <div id="resultLyrics"
                        class="max-h-40 overflow-y-auto rounded-2xl border border-white/10 bg-black/25 p-4 text-sm leading-relaxed text-zinc-200 whitespace-pre-wrap">
                    </div>
                </div>

                <div class="mt-6 grid grid-cols-2 gap-3 sm:grid-cols-4">
                    <button id="resultPlayBtn" type="button"
                        class="inline-flex items-center justify-center gap-2 rounded-xl bg-gradient-to-r from-purple-500 to-fuchsia-500 px-3 py-3 text-sm font-semibold text-white transition hover:brightness-110">
                        지금 재생
                    </button>
                    <a id="resultDownload" href="#" download
                        class="inline-flex items-center justify-center gap-2 rounded-xl border border-white/15 bg-white/5 px-3 py-3 text-sm font-semibold text-white transition hover:bg-white/15">
                        다운로드
                    </a>
                    <a href="/studio/library.php"
                        class="inline-flex items-center justify-center gap-2 rounded-xl border border-white/15 bg-white/5 px-3 py-3 text-sm font-semibold text-white transition hover:bg-white/15">
                        라이브러리
                    </a>
                    <button type="button" onclick="closeResultModal();"
                        class="inline-flex items-center justify-center gap-2 rounded-xl border border-white/15 bg-white/5 px-3 py-3 text-sm font-semibold text-white transition hover:bg-white/15">
                        새로 만들기
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Lyrics Info Modal -->
<div id="lyricsInfoModal" class="fixed inset-0 z-[80] hidden">
    <div class="absolute inset-0 bg-black/90 backdrop-blur-md" onclick="closeLyricsInfoModal()"></div>
    <div class="relative flex items-center justify-center min-h-screen p-3 sm:p-4">
        <div
            class="bg-zinc-900 border border-zinc-800 rounded-2xl sm:rounded-3xl w-full max-w-2xl max-h-[92vh] sm:max-h-[85vh] flex flex-col shadow-2xl relative overflow-hidden">
            <div
                class="sticky top-0 z-20 flex items-center justify-between pl-4 pr-16 sm:px-6 py-4 sm:py-6 border-b border-zinc-800/50 bg-zinc-900/95 backdrop-blur">
                <h3 class="text-base sm:text-lg font-bold text-white flex items-center gap-2">
                    <span class="text-purple-400">&#127925;</span> 노래 정보 &amp; 가사
                </h3>
                <button onclick="closeLyricsInfoModal()" aria-label="닫기"
                    class="absolute right-3 top-1/2 -translate-y-1/2 w-11 h-11 sm:w-9 sm:h-9 rounded-full bg-zinc-800/95 hover:bg-zinc-700 text-zinc-300 hover:text-white flex items-center justify-center transition z-30 touch-manipulation">
                    <svg class="w-5 h-5 text-zinc-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>

            <div class="flex-1 overflow-y-auto p-4 sm:p-6 scrollbar-thin scrollbar-thumb-zinc-700">
                <div class="flex flex-col md:flex-row gap-5 sm:gap-6 mb-8">
                    <div id="lyricsInfoImageContainer"
                        class="w-36 h-36 sm:w-40 sm:h-40 md:w-48 md:h-48 rounded-2xl bg-zinc-800 flex-shrink-0 overflow-hidden shadow-lg mx-auto md:mx-0">
                        <img id="lyricsInfoImage" src="" alt="" class="w-full h-full object-cover hidden">
                        <div id="lyricsInfoPlaceholder" class="w-full h-full flex items-center justify-center text-purple-500/30">
                            <svg class="w-16 h-16" fill="currentColor" viewBox="0 0 24 24">
                                <path d="M12 3v10.55c-.59-.34-1.27-.55-2-.55-2.21 0-4 1.79-4 4s1.79 4 4 4 4-1.79 4-4V7h4V3h-6z" />
                            </svg>
                        </div>
                    </div>

                    <div class="flex-1 text-center md:text-left">
                        <h2 id="lyricsInfoTitle" class="text-2xl md:text-3xl font-bold text-white mb-2 leading-tight"></h2>

                        <div class="space-y-2 text-sm text-zinc-400 mb-4">
                            <p class="flex items-center justify-center md:justify-start gap-2">
                                <span class="w-20 text-zinc-500">스타일</span>
                                <span id="lyricsInfoStyle" class="text-zinc-300"></span>
                            </p>
                            <p class="flex items-center justify-center md:justify-start gap-2">
                                <span class="w-20 text-zinc-500">생성일</span>
                                <span id="lyricsInfoDate" class="text-zinc-300"></span>
                            </p>
                        </div>

                        <div class="flex flex-wrap justify-center md:justify-start gap-3">
                            <button id="lyricsInfoPlayBtn"
                                class="min-h-[44px] px-6 py-2.5 rounded-xl bg-purple-600 hover:bg-purple-500 text-white font-medium transition flex items-center gap-2">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                        d="M14.752 11.168l-3.197-2.132A1 1 0 0010 9.87v4.263a1 1 0 001.555.832l3.197-2.132a1 1 0 000-1.664z" />
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                        d="M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                                </svg>
                                재생하기
                            </button>
                            <a id="lyricsInfoDownloadBtn" href="#" download
                                class="min-h-[44px] px-4 py-2.5 rounded-xl bg-zinc-800 hover:bg-zinc-700 text-zinc-300 transition flex items-center gap-2">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                        d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4" />
                                </svg>
                            </a>
                        </div>
                    </div>
                </div>

                <div class="border-t border-zinc-800/50 pt-6">
                    <h4 class="text-sm font-bold text-zinc-400 mb-4 flex items-center gap-2">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                        </svg>
                        가사
                    </h4>
                    <div id="lyricsInfoText" class="text-base md:text-lg text-zinc-300 leading-relaxed whitespace-pre-wrap font-medium">
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Error Modal -->
<div id="errorModal" class="fixed inset-0 z-50 hidden">
    <div class="absolute inset-0 bg-black/80 backdrop-blur-sm" onclick="closeErrorModal()"></div>
    <div class="relative flex items-center justify-center min-h-screen p-4">
        <div class="bg-zinc-900 border border-red-500/30 rounded-3xl p-8 max-w-md w-full shadow-2xl text-center">
            <div class="w-16 h-16 rounded-full bg-red-500/20 flex items-center justify-center mx-auto mb-4">
                <svg class="w-8 h-8 text-red-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                        d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
            </div>
            <h3 class="text-xl font-bold mb-2 text-red-400">오류 발생</h3>
            <p id="errorMessage" class="text-zinc-400 text-sm mb-6"></p>
            <button onclick="closeErrorModal()"
                class="px-6 py-3 rounded-xl bg-zinc-800 hover:bg-zinc-700 transition font-medium">
                확인
            </button>
        </div>
    </div>
</div>
