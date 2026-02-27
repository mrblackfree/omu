<?php
/**
 * Library modals renderer
 */
if (!function_exists('studio_render_library_modals')) {
    function studio_render_library_modals(): void
    {
        ?>
        <!-- Audio Player Modal -->
        <div id="playerModal" class="fixed inset-0 z-50 hidden">
            <div class="absolute inset-0 bg-black/80 backdrop-blur-sm" onclick="closePlayerModal()"></div>
            <div class="relative flex items-center justify-center min-h-screen p-2 sm:p-4">
                <div
                    class="glass rounded-2xl md:rounded-3xl p-4 sm:p-5 md:p-7 max-w-3xl w-full max-h-[90vh] overflow-y-auto glow-purple relative border border-zinc-700/60">
                    <p id="playerSongMeta"
                        class="absolute top-4 left-4 text-[11px] sm:text-xs text-zinc-400 bg-zinc-900/70 border border-zinc-700/70 rounded-full px-2.5 py-1">
                        제작일 -
                    </p>
                    <button onclick="closePlayerModal()"
                        class="absolute top-4 right-4 w-9 h-9 rounded-full bg-zinc-800 hover:bg-zinc-700 flex items-center justify-center transition">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>

                    <div class="grid md:grid-cols-[220px_1fr] gap-4 md:gap-6 pt-10">
                        <div class="space-y-3 md:space-y-4 max-w-[260px] md:max-w-none mx-auto md:mx-0 w-full">
                            <div id="playerAlbumArt"
                                class="w-full aspect-square rounded-2xl bg-gradient-to-br from-purple-600 to-pink-600 flex items-center justify-center shadow-xl relative overflow-hidden">
                                <div id="playerAlbumMedia" class="absolute inset-0 flex items-center justify-center">
                                    <svg class="w-12 h-12 text-white/80" fill="currentColor" viewBox="0 0 24 24">
                                        <path
                                            d="M12 3v10.55c-.59-.34-1.27-.55-2-.55-2.21 0-4 1.79-4 4s1.79 4 4 4 4-1.79 4-4V7h4V3h-6z" />
                                    </svg>
                                </div>
                            </div>
                            <button id="playerVisibilityBtn" type="button" onclick="toggleCurrentSongVisibility()"
                                class="group w-full px-3 py-2.5 rounded-xl text-left transition border border-zinc-600/60 bg-zinc-800/80 hover:bg-zinc-700/80">
                                <span class="flex items-center justify-between gap-2">
                                    <span class="text-[11px] uppercase tracking-[0.18em] text-zinc-400">음원 공개 설정</span>
                                    <span class="text-[11px] text-zinc-500 group-hover:text-zinc-300 transition">변경</span>
                                </span>
                                <span class="mt-0.5 block text-sm font-semibold text-zinc-100">상태 확인</span>
                            </button>
                            <button id="playerVideoVisibilityBtn" type="button" onclick="handleVideoPrimaryAction()"
                                class="group w-full px-3 py-2.5 rounded-xl text-left transition border border-zinc-600/60 bg-zinc-800/80 hover:bg-zinc-700/80 disabled:opacity-40 disabled:cursor-not-allowed">
                                <span class="flex items-center justify-between gap-2">
                                    <span class="text-[11px] uppercase tracking-[0.18em] text-zinc-400">뮤직비디오 설정</span>
                                    <span class="text-[11px] text-zinc-500 group-hover:text-zinc-300 transition">변경</span>
                                </span>
                                <span class="mt-0.5 block text-sm font-semibold text-zinc-100">상태 확인</span>
                            </button>
                            <button id="playerVideoKakaoBtn" type="button" onclick="handlePlayerKakaoShare()"
                                class="w-full py-2.5 rounded-xl text-sm font-semibold bg-[#FEE500] text-zinc-900 hover:brightness-95 transition disabled:opacity-40 disabled:cursor-not-allowed">
                                카카오톡으로 보내기
                            </button>
                            <button id="playerDeleteBtn" type="button" onclick="deleteSong()"
                                class="w-full py-2.5 rounded-xl text-sm font-semibold bg-red-500/10 text-red-400 hover:bg-red-500/20 transition">
                                삭제
                            </button>
                            <p id="playerVideoStatus"
                                class="text-xs text-zinc-400 text-center leading-relaxed min-h-[1.25rem]"></p>
                        </div>

                        <div class="min-w-0 flex flex-col">
                            <h3 id="playerSongTitle" class="text-xl md:text-2xl font-bold mb-1">노래 제목</h3>
                            <p id="playerSongStyle" class="text-sm text-zinc-400 mb-4"></p>

                            <div id="playerLyricsContainer" class="mb-5 flex-1 min-h-0 flex flex-col">
                                <h4 class="text-sm font-bold text-zinc-300 mb-3 flex items-center gap-2">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                            d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                                    </svg>
                                    가사
                                </h4>
                                <div id="playerLyrics"
                                    class="player-lyrics-panel rounded-2xl p-4 md:p-6 max-h-[28vh] md:max-h-[46vh] overflow-y-auto scrollbar-thin scrollbar-thumb-zinc-700">
                                </div>
                            </div>

                            <div class="grid grid-cols-2 gap-3">
                                <a id="playerDownloadMp3Btn" href="#" download
                                    class="flex items-center justify-center gap-2 py-3 rounded-xl border border-rose-100/30 bg-gradient-to-r from-rose-200/25 via-amber-100/20 to-fuchsia-200/20 text-rose-100 hover:from-rose-200/35 hover:to-fuchsia-200/30 transition font-semibold shadow-[0_8px_20px_rgba(244,114,182,0.14)]">
                                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                            d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4" />
                                    </svg>
                                    <span id="playerDownloadMp3Label">MP3 다운로드</span>
                                </a>
                                <a id="playerDownloadMp4Btn" href="#" download
                                    class="flex items-center justify-center gap-2 py-3 rounded-xl border border-cyan-100/30 bg-gradient-to-r from-cyan-200/20 via-sky-100/20 to-emerald-200/20 text-cyan-100 hover:from-cyan-200/30 hover:to-emerald-200/28 transition font-semibold shadow-[0_8px_20px_rgba(56,189,248,0.14)] opacity-40 pointer-events-none"
                                    aria-disabled="true">
                                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                            d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4" />
                                    </svg>
                                    <span id="playerDownloadMp4Label">MP4 다운로드</span>
                                </a>
                                <div id="playerPremiumDownloadPanel"
                                    class="col-span-2 rounded-xl border border-zinc-700/70 bg-zinc-900/70 p-3 space-y-3">
                                    <div class="flex items-center justify-between gap-2">
                                        <div class="flex items-center gap-2">
                                            <p class="text-xs font-semibold text-zinc-200">고급 다운로드 (Premium)</p>
                                            <span id="playerPremiumPlanBadge"
                                                class="px-2 py-0.5 rounded-full border border-zinc-600 text-[10px] text-zinc-300">
                                                FREE
                                            </span>
                                        </div>
                                        <button id="playerPremiumDownloadReloadBtn" type="button"
                                            onclick="reloadCurrentSongDownloadOptions()"
                                            class="px-2.5 py-1 rounded-md border border-zinc-600 text-[11px] text-zinc-200 hover:bg-zinc-800 transition">
                                            새로고침
                                        </button>
                                    </div>
                                    <p id="playerPremiumDownloadStatus" class="text-[11px] text-zinc-400">
                                        다운로드 옵션을 불러오는 중...
                                    </p>
                                    <div id="playerPremiumQualityList" class="grid grid-cols-2 gap-2"></div>
                                    <div id="playerStemSection" class="space-y-2"></div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div id="videoCreateModal" class="fixed inset-0 z-[70] hidden">
            <div class="absolute inset-0 bg-black/75 backdrop-blur-sm" onclick="closeVideoCreateModal()"></div>
            <div class="relative min-h-screen flex items-center justify-center p-4">
                <div class="w-full max-w-md rounded-2xl border border-zinc-700 bg-zinc-900 shadow-2xl p-5">
                    <h3 class="text-lg font-semibold text-white">뮤직비디오 생성</h3>
                    <p class="text-sm text-zinc-400 mt-2 leading-relaxed">생성 후 공개 여부를 설정할 수 있습니다.</p>

                    <div class="mt-4 space-y-2">
                        <label class="flex items-center gap-2 text-sm text-zinc-200">
                            <input type="radio" name="videoVisibility" value="1" id="videoVisibilityPublic"
                                class="accent-emerald-400">
                            공개
                        </label>
                        <label class="flex items-center gap-2 text-sm text-zinc-200">
                            <input type="radio" name="videoVisibility" value="0" id="videoVisibilityPrivate"
                                class="accent-emerald-400" checked>
                            비공개
                        </label>
                    </div>

                    <div class="mt-5 flex justify-end gap-2">
                        <button type="button" onclick="closeVideoCreateModal()"
                            class="px-4 py-2 rounded-lg bg-zinc-800 hover:bg-zinc-700 text-zinc-200 text-sm transition">
                            취소
                        </button>
                        <button id="videoCreateConfirmBtn" type="button" onclick="confirmCreateVideo()"
                            class="px-4 py-2 rounded-lg bg-emerald-600 hover:bg-emerald-500 text-white text-sm font-semibold transition">
                            생성 시작
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <div id="kakaoShareChoiceModal" class="fixed inset-0 z-[75] hidden">
            <div class="absolute inset-0 bg-black/75 backdrop-blur-sm" onclick="closeKakaoShareChoiceModal()"></div>
            <div class="relative min-h-screen flex items-center justify-center p-4">
                <div class="w-full max-w-sm rounded-2xl border border-zinc-700 bg-zinc-900 shadow-2xl p-5">
                    <h3 class="text-lg font-semibold text-white">카카오톡 공유 선택</h3>
                    <p class="text-sm text-zinc-400 mt-2 leading-relaxed">공유할 콘텐츠를 선택해 주세요.</p>
                    <div class="mt-5 space-y-2">
                        <button type="button" onclick="shareCurrentSongToKakaoFromChoice()"
                            class="w-full px-4 py-2.5 rounded-lg bg-zinc-800 hover:bg-zinc-700 text-zinc-100 text-sm font-semibold transition">
                            MP3(노래) 공유
                        </button>
                        <button type="button" onclick="shareCurrentVideoToKakaoFromChoice()" id="kakaoShareVideoOptionBtn"
                            class="w-full px-4 py-2.5 rounded-lg bg-cyan-600/20 border border-cyan-400/30 hover:bg-cyan-500/25 text-cyan-100 text-sm font-semibold transition">
                            뮤직비디오 공유
                        </button>
                    </div>
                    <div class="mt-4 flex justify-end">
                        <button type="button" onclick="closeKakaoShareChoiceModal()"
                            class="px-4 py-2 rounded-lg bg-zinc-800 hover:bg-zinc-700 text-zinc-200 text-sm transition">
                            닫기
                        </button>
                    </div>
                </div>
            </div>
        </div>
        <?php
    }
}
