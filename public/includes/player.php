<?php
if (defined('OMU_GLOBAL_PLAYER_INCLUDED')) {
    return;
}
define('OMU_GLOBAL_PLAYER_INCLUDED', true);

$isEmbeddedStudioFrame = isset($_GET['embedded']) && (string) $_GET['embedded'] === '1';
if ($isEmbeddedStudioFrame): ?>
<script>
    (function () {
        const isTopLevel = window.top === window;
        const currentUrl = new URL(window.location.href);

        if (isTopLevel) {
            currentUrl.searchParams.delete('embedded');
            window.location.replace(currentUrl.pathname + currentUrl.search + currentUrl.hash);
            return;
        }

        const getEmbeddedHref = (rawHref) => {
            if (!rawHref) return '';
            if (/^(javascript:|mailto:|tel:|#)/i.test(rawHref)) return '';
            try {
                const url = new URL(rawHref, window.location.origin);
                if (url.origin !== window.location.origin) return '';
                if (!/^\/studio(\/|$)/.test(url.pathname)) return '';
                if (url.pathname === '/studio/shell.php') return '';
                url.searchParams.set('embedded', '1');
                return url.pathname + url.search + url.hash;
            } catch (err) {
                return '';
            }
        };

        const markStudioLinks = () => {
            document.querySelectorAll('a[href]').forEach((anchor) => {
                const embeddedHref = getEmbeddedHref(anchor.getAttribute('href') || '');
                if (embeddedHref) {
                    anchor.setAttribute('href', embeddedHref);
                }
            });
        };

        const relayTopPlayer = () => {
            if (!window.top || !window.top.globalPlayer) return;
            window.globalPlayer = window.top.globalPlayer;
            if (typeof window.top.playSong === 'function') {
                window.playSong = window.top.playSong;
            }
            if (window.top.MusicTaskManager) {
                window.MusicTaskManager = window.top.MusicTaskManager;
            }
        };

        document.addEventListener('DOMContentLoaded', () => {
            relayTopPlayer();
            markStudioLinks();
        });

        const relayTimer = window.setInterval(() => {
            relayTopPlayer();
            if (window.globalPlayer) {
                window.clearInterval(relayTimer);
            }
        }, 250);
        window.setTimeout(() => window.clearInterval(relayTimer), 10000);

        const observer = new MutationObserver(() => {
            markStudioLinks();
            relayTopPlayer();
        });
        observer.observe(document.documentElement, { childList: true, subtree: true });
    })();
</script>
<?php
    return;
endif;
?>

<!-- Global Audio Player -->
<style>
    #globalPlayer {
        right: 0.375rem;
        bottom: max(0.5rem, env(safe-area-inset-bottom));
    }

    #globalPlayer.player-expanded {
        width: min(calc(100vw - 0.75rem), 22rem);
        max-width: 22rem;
    }

    #globalPlayer.player-expanded #playerContainer {
        max-height: min(88dvh, 42rem);
    }

    #globalPlayer:not(.player-expanded) {
        width: 3.5rem;
        height: 3.5rem;
        pointer-events: none;
    }

    #globalPlayer:not(.player-expanded) #minimizedPlayer {
        pointer-events: auto;
    }

    @media (min-width: 640px) {
        #globalPlayer {
            right: 1.5rem;
            bottom: max(1.5rem, env(safe-area-inset-bottom));
        }

        #globalPlayer.player-expanded {
            width: 20rem;
            max-width: none;
        }

        #globalPlayer:not(.player-expanded) {
            width: 4rem;
            height: 4rem;
        }
    }

    @media (max-width: 639px) {
        #globalPlayer.player-expanded {
            width: calc(100vw - 0.75rem);
            max-width: none;
        }

        #globalPlayer.player-expanded #playerContainer {
            max-height: calc(100dvh - 0.75rem);
        }

        #globalPlayer.player-expanded #playerThumbnailArea {
            min-height: 120px;
            max-height: 32dvh;
        }

        #globalPlayer.player-expanded #playerPlaylistPanel:not(.hidden) {
            max-height: min(52dvh, 24rem);
            display: flex;
            flex-direction: column;
        }

        #globalPlayer.player-expanded #playerPlaylistItems {
            flex: 1 1 auto;
            max-height: none;
            min-height: 0;
        }
    }

    @media (max-width: 420px) {
        #playerPlaylistPanel .playlist-actions {
            grid-template-columns: 1fr 1fr;
        }

        #playerPlaylistPanel #savedPlaylistSelect {
            grid-column: 1 / -1;
        }

        #playerPlaylistPanel #deletePlaylistBtn {
            grid-column: 1 / -1;
        }
    }

    #playerPlaylistPanel {
        padding: 10px;
        gap: 8px;
        min-height: 0;
        max-height: min(46dvh, 22rem);
    }

    #playerPlaylistPanel:not(.hidden) {
        display: flex;
        flex-direction: column;
    }

    #playerPlaylistPanel .playlist-header {
        padding: 0;
    }

    #playerPlaylistPanel .playlist-title {
        font-size: 11px;
        letter-spacing: 0.08em;
        text-transform: uppercase;
        color: #a1a1aa;
    }

    #playerPlaylistPanel #playlistCount {
        font-size: 11px;
        color: #71717a;
    }

    #playerPlaylistPanel #savePlaylistBtn {
        min-width: 52px;
        padding: 5px 9px;
        border-radius: 999px;
        border-width: 1px;
        font-size: 11px;
        line-height: 1;
    }

    #playerPlaylistPanel #playlistNameInput,
    #playerPlaylistPanel #savedPlaylistSelect,
    #playerPlaylistPanel .playlist-actions button {
        border-radius: 8px;
        border-width: 1px;
    }

    #playerPlaylistPanel #playlistNameInput {
        padding: 7px 9px;
        font-size: 12px;
        line-height: 1.2;
    }

    #playerPlaylistPanel .playlist-actions {
        display: grid;
        grid-template-columns: repeat(3, minmax(0, 1fr));
        gap: 6px;
    }

    #playerPlaylistPanel #savedPlaylistSelect {
        grid-column: 1 / -1;
        min-height: 34px;
        max-height: none;
        padding: 7px 8px;
        font-size: 12px;
        line-height: 1.2;
    }

    #playerPlaylistPanel .playlist-actions button {
        padding: 6px 7px;
        font-size: 11px;
        line-height: 1.1;
    }

    #playerPlaylistItems {
        flex: 1 1 auto;
        min-height: 96px;
        max-height: none;
        overflow-y: auto;
        padding-right: 2px;
        display: flex;
        flex-direction: column;
        gap: 6px;
    }

    #playerPlaylistItems [data-playlist-item="1"] {
        min-height: 36px;
        border-radius: 8px;
        border: 1px solid rgba(63, 63, 70, 0.7);
        background: rgba(24, 24, 27, 0.66);
        transition: background-color 0.18s ease, border-color 0.18s ease;
    }

    #playerPlaylistItems [data-playlist-item="1"]:hover {
        border-color: rgba(113, 113, 122, 0.85);
        background: rgba(39, 39, 42, 0.75);
    }

    #playerPlaylistItems [data-playlist-item="1"] .playlist-item-index {
        width: 18px;
        text-align: center;
        font-size: 10px;
        color: #a1a1aa;
        flex: 0 0 auto;
    }

    #playerPlaylistItems [data-playlist-item="1"] .playlist-item-title {
        font-size: 12px;
        line-height: 1.15;
    }

    #playerPlaylistItems [data-playlist-item="1"] .playlist-item-artist {
        margin-top: 2px;
        font-size: 10px;
        line-height: 1.1;
    }

    #playerPlaylistItems [data-playlist-item="1"].is-active {
        border-color: rgba(167, 139, 250, 0.75);
        background: rgba(124, 58, 237, 0.14);
    }

    #minimizedPlayer {
        right: 0;
        bottom: 0;
    }
</style>
<div id="globalPlayer"
    class="fixed z-[100] player-expanded transform translate-y-[120%] transition-transform duration-300">
    <div id="playerContainer"
        class="bg-zinc-900 border border-zinc-800 rounded-2xl shadow-2xl overflow-hidden flex flex-col group relative transition-all duration-300">

        <!-- Display Area (Thumbnail) -->
        <div id="playerThumbnailArea" class="relative w-full aspect-video bg-zinc-950 transition-all duration-300">
            <video id="playerDisplayVideo" preload="metadata" playsinline
                class="hidden w-full h-full object-cover"></video>
            <!-- Image -->
            <img id="playerDisplayImage" src="/images/omu-logo.png"
                class="w-full h-full object-cover transition-opacity duration-300">
            <div class="absolute inset-0 bg-black/40 group-hover:bg-black/50 transition-colors"></div>

            <!-- Top Controls (Minimize & Close) -->
            <div class="absolute top-2 right-2 sm:top-3 sm:right-3 flex gap-2 z-20">
                <!-- Minimize Button -->
                <button onclick="globalPlayer.toggleMinimize()"
                    class="p-1 sm:p-1.5 rounded-full bg-black/40 text-white/70 hover:text-white hover:bg-black/60 transition backdrop-blur-md">
                    <svg id="minimizeIcon" class="w-3.5 h-3.5 sm:w-4 sm:h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                    </svg>
                    <svg id="maximizeIcon" class="w-3.5 h-3.5 sm:w-4 sm:h-4 hidden" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 15l7-7 7 7" />
                    </svg>
                </button>
                <!-- Close Button -->
                <button onclick="globalPlayer.close()"
                    class="p-1 sm:p-1.5 rounded-full bg-black/40 text-white/70 hover:text-white hover:bg-black/60 transition backdrop-blur-md">
                    <svg class="w-3.5 h-3.5 sm:w-4 sm:h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>

            <!-- Center Controls Overlay -->
            <div id="playerControlsOverlay"
                class="absolute inset-0 flex items-center justify-center gap-3 sm:gap-5 opacity-0 group-hover:opacity-100 transition-opacity duration-300 z-10">
                <!-- Prev -->
                <button onclick="globalPlayer.previous()"
                    class="text-white/80 hover:text-white hover:scale-110 transition p-2">
                    <svg class="w-6 h-6 sm:w-8 sm:h-8" fill="currentColor" viewBox="0 0 24 24">
                        <path d="M6 6h2v12H6zm3.5 6l8.5 6V6z" />
                    </svg>
                </button>

                <!-- Play/Pause (Central Big Button) -->
                <button id="playPauseBtn" onclick="globalPlayer.togglePlay()"
                    class="w-11 h-11 sm:w-14 sm:h-14 rounded-full bg-white text-black flex items-center justify-center hover:scale-105 transition shadow-lg shadow-black/50">
                    <svg id="playIcon" class="w-5 h-5 sm:w-6 sm:h-6 ml-0.5 sm:ml-1" fill="currentColor" viewBox="0 0 24 24">
                        <path d="M8 5v14l11-7z" />
                    </svg>
                    <svg id="pauseIcon" class="w-5 h-5 sm:w-6 sm:h-6 hidden" fill="currentColor" viewBox="0 0 24 24">
                        <path d="M6 19h4V5H6v14zm8-14v14h4V5h-4z" />
                    </svg>
                </button>

                <!-- Next -->
                <button onclick="globalPlayer.next()"
                    class="text-white/80 hover:text-white hover:scale-110 transition p-2">
                    <svg class="w-6 h-6 sm:w-8 sm:h-8" fill="currentColor" viewBox="0 0 24 24">
                        <path d="M6 18l8.5-6L6 6v12zM16 6v12h2V6h-2z" />
                    </svg>
                </button>
            </div>

            <!-- Bottom Info Overlay -->
            <div id="playerInfoOverlay"
                class="absolute bottom-0 left-0 right-0 p-3 pt-9 sm:p-4 sm:pt-12 bg-gradient-to-t from-zinc-900 via-zinc-900/80 to-transparent pointer-events-none">
                <h3 id="playerTitle" class="text-white font-bold text-base sm:text-lg truncate leading-tight drop-shadow-md">Not
                    Playing</h3>
                <p id="playerArtist" class="text-zinc-400 text-xs mt-0.5 truncate drop-shadow-md">OMU Studio</p>
            </div>
        </div>

        <!-- Progress Bar -->
        <div id="progressContainer" class="h-1 bg-zinc-800 cursor-pointer group/progress relative w-full">
            <div id="progressBar" class="h-full bg-purple-500 relative" style="width: 0%">
                <div
                    class="absolute right-0 top-1/2 -translate-y-1/2 w-2 h-2 bg-white rounded-full opacity-0 group-hover/progress:opacity-100 transition shadow-sm">
                </div>
            </div>
        </div>

        <div id="playerKakaoExternalBanner" class="hidden border-t border-amber-300/30 bg-amber-500/10 px-3 py-2 sm:px-4">
            <div class="flex items-center justify-between gap-2">
                <p class="text-[11px] sm:text-xs text-amber-100">카카오 인앱에서는 재생이 끊길 수 있어요.</p>
                <div class="flex items-center gap-1.5">
                    <button
                        id="playerKakaoExternalOpenBtn"
                        type="button"
                        class="px-2.5 py-1 rounded-md bg-amber-300 text-zinc-900 text-[11px] sm:text-xs font-semibold hover:bg-amber-200 transition">
                        외부에서 열기
                    </button>
                    <button
                        id="playerKakaoExternalDismissBtn"
                        type="button"
                        class="px-2 py-1 rounded-md border border-zinc-600 text-zinc-200 text-[11px] sm:text-xs hover:bg-zinc-800/60 transition">
                        닫기
                    </button>
                </div>
            </div>
        </div>

        <!-- Bottom Controls (Details) -->
        <div id="playerBottomControls"
            class="px-3 py-2 sm:px-4 sm:py-3 bg-zinc-900 flex items-center justify-between border-t border-zinc-800/50 transition-all duration-300">
            <div class="text-[9px] sm:text-[10px] text-zinc-500 font-medium tabular-nums tracking-wide">
                <span id="currentTime">0:00</span> / <span id="totalTime">0:00</span>
            </div>

            <div class="flex items-center gap-2 sm:gap-3">
                <!-- Volume -->
                <div class="relative flex items-center gap-2 group/vol">
                    <button type="button" onclick="globalPlayer.toggleMute()"
                        class="text-zinc-500 hover:text-zinc-200 transition" title="음소거">
                        <svg id="volumeIcon" class="w-3.5 h-3.5 sm:w-4 sm:h-4" fill="currentColor" viewBox="0 0 24 24">
                            <path
                                d="M3 9v6h4l5 5V4L7 9H3zm13.5 3c0-1.77-1.02-3.29-2.5-4.03v8.05c1.48-.73 2.5-2.25 2.5-4.02zM14 3.23v2.06c2.89.86 5 3.54 5 6.71s-2.11 5.85-5 6.71v2.06c4.01-.91 7-4.49 7-8.77s-2.99-7.86-7-8.77z" />
                        </svg>
                        <svg id="muteIcon" class="w-3.5 h-3.5 sm:w-4 sm:h-4 hidden" fill="currentColor" viewBox="0 0 24 24">
                            <path
                                d="M16.5 12c0-1.77-1.02-3.29-2.5-4.03v2.21l2.45 2.45c.03-.2.05-.41.05-.63zm2.5 0c0 .94-.2 1.82-.54 2.64l1.51 1.51C20.63 14.91 21 13.5 21 12c0-4.28-2.99-7.86-7-8.77v2.06c2.89.86 5 3.54 5 6.71zM4.27 3L3 4.27 7.73 9H3v6h4l5 5v-6.73l4.25 4.25c-.67.52-1.42.93-2.25 1.18v2.06c1.38-.31 2.63-.95 3.69-1.81L19.73 21 21 19.73l-9-9L4.27 3zM12 4L9.91 6.09 12 8.18V4z" />
                        </svg>
                    </button>
                    <div
                        class="absolute bottom-full left-1/2 z-20 mb-2 -translate-x-1/2 rounded-lg border border-zinc-700 bg-zinc-900/95 px-2 py-1.5 opacity-0 invisible transition-all duration-150 group-hover/vol:opacity-100 group-hover/vol:visible">
                        <input id="volumeSlider" type="range" min="0" max="1" step="0.05" value="1"
                            class="h-1.5 w-24 cursor-pointer appearance-none rounded-full bg-zinc-700 accent-emerald-400">
                    </div>
                </div>

                <!-- Lyrics -->
                <button id="lyricsBtn" onclick="globalPlayer.toggleLyrics()"
                    class="text-zinc-500 hover:text-purple-400 transition" title="가사 보기/끄기">
                    <svg class="w-3.5 h-3.5 sm:w-4 sm:h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                    </svg>
                </button>

                <!-- Playlist -->
                <button id="playlistBtn" onclick="globalPlayer.togglePlaylist()"
                    class="text-zinc-500 hover:text-purple-400 transition" title="Playlist">
                    <svg class="w-3.5 h-3.5 sm:w-4 sm:h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M4 6h16M4 12h16M4 18h10" />
                    </svg>
                </button>

                <!-- Shuffle -->
                <button id="shuffleBtn" onclick="globalPlayer.toggleShuffle()"
                    class="text-zinc-500 hover:text-emerald-400 transition" title="셔플: 끔">
                    <svg class="w-3.5 h-3.5 sm:w-4 sm:h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M4 4h2.586a1 1 0 01.707.293l3.414 3.414a1 1 0 00.707.293H20m0 0l-3-3m3 3l-3 3M4 20h2.586a1 1 0 00.707-.293l10-10A1 1 0 0118 9h2m0 0l-3-3m3 3l-3 3M4 12h2" />
                    </svg>
                </button>

                <!-- Repeat Mode -->
                <div class="relative">
                    <button id="repeatBtn" onclick="globalPlayer.toggleRepeatMode()"
                        class="text-zinc-500 hover:text-purple-400 transition" title="반복: 끔">
                        <svg class="w-3.5 h-3.5 sm:w-4 sm:h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M17 1l4 4-4 4M3 11V9a4 4 0 014-4h14M7 23l-4-4 4-4m14-2v2a4 4 0 01-4 4H3" />
                        </svg>
                    </button>
                    <span id="repeatOneBadge"
                        class="hidden absolute -top-1 -right-1 min-w-[12px] h-3 px-[2px] rounded-full bg-purple-500 text-white text-[8px] leading-3 text-center font-bold">1</span>
                </div>

                <button id="addSongToPlaylistBtn" onclick="globalPlayer.addCurrentSongToPlaylist()"
                    class="text-zinc-500 hover:text-emerald-400 transition" title="노래 담기">
                    <svg class="w-3.5 h-3.5 sm:w-4 sm:h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                    </svg>
                </button>

                <button id="kakaoShareBtn" onclick="globalPlayer.shareCurrentSongToKakao()"
                    class="text-zinc-500 hover:text-yellow-300 transition opacity-40 cursor-not-allowed"
                    title="카카오톡으로 공유" disabled>
                    <svg class="w-3.5 h-3.5 sm:w-4 sm:h-4" viewBox="0 0 24 24" aria-hidden="true">
                        <path fill="#FEE500" d="M12 3C7.03 3 3 6.13 3 10c0 2.48 1.66 4.66 4.15 5.93L6.1 21l4.76-3.12c.37.05.75.09 1.14.09 4.97 0 9-3.13 9-7s-4.03-6.97-9-6.97z" />
                        <circle cx="9" cy="10.5" r="1.1" fill="#3C1E1E" />
                        <circle cx="12" cy="10.5" r="1.1" fill="#3C1E1E" />
                        <circle cx="15" cy="10.5" r="1.1" fill="#3C1E1E" />
                    </svg>
                </button>
            </div>
        </div>

        <!-- Playlist Panel -->
        <div id="playerPlaylistPanel" class="hidden border-t border-zinc-800/50 bg-zinc-900/95">
            <div class="playlist-header flex items-center justify-between">
                <div class="flex items-center gap-2">
                    <p class="playlist-title font-semibold">Queue</p>
                    <p id="playlistCount" class="text-xs">0곡</p>
                </div>
                <button id="savePlaylistBtn" type="button" onclick="globalPlayer.saveCurrentPlaylist()"
                    class="hidden border border-zinc-700 text-zinc-200 hover:bg-zinc-800 transition"
                    title="플레이리스트 저장">
                    저장
                </button>
            </div>
            <div class="playlist-name-wrap">
                <input id="playlistNameInput" type="text" maxlength="120"
                    class="w-full border border-zinc-700 bg-zinc-900 text-xs text-zinc-100 focus:outline-none focus:border-zinc-500"
                    placeholder="이름 입력">
            </div>
            <div class="playlist-actions">
                <select id="savedPlaylistSelect"
                    class="border border-zinc-700 bg-zinc-900 text-xs text-zinc-100 focus:outline-none focus:border-zinc-500 overflow-y-auto">
                    <option value="">저장된 플레이리스트</option>
                </select>
                <button id="loadPlaylistBtn" type="button" onclick="globalPlayer.loadSelectedSavedPlaylist()"
                    class="border border-zinc-600 text-zinc-200 text-xs font-semibold hover:bg-zinc-800 transition disabled:border-zinc-700 disabled:bg-zinc-800/60 disabled:text-zinc-500 disabled:cursor-not-allowed">
                    불러오기
                </button>
                <button id="updatePlaylistBtn" type="button" onclick="globalPlayer.updateSelectedSavedPlaylist()"
                    class="border border-zinc-600 text-zinc-200 text-xs font-semibold hover:bg-zinc-800 transition disabled:border-zinc-700 disabled:bg-zinc-800/60 disabled:text-zinc-500 disabled:cursor-not-allowed">
                    수정
                </button>
                <button id="deletePlaylistBtn" type="button" onclick="globalPlayer.deleteSelectedSavedPlaylist()"
                    class="border border-zinc-700 text-zinc-400 text-xs font-semibold hover:bg-zinc-800 transition disabled:border-zinc-700 disabled:bg-zinc-800/60 disabled:text-zinc-600 disabled:cursor-not-allowed">
                    삭제
                </button>
            </div>
            <div id="playerPlaylistItems" class="overflow-y-auto scrollbar-thin scrollbar-thumb-zinc-700"></div>
        </div>
    </div>

    <!-- CD Mode (Minimized) -->
    <div id="minimizedPlayer" class="hidden absolute bottom-0 right-0 z-[101] group cursor-pointer"
        onclick="globalPlayer.toggleMinimize()">
        <div
            class="relative w-14 h-14 sm:w-16 sm:h-16 rounded-full overflow-hidden border-2 border-zinc-700 shadow-2xl animate-spin-slow bg-black">
            <img id="cdImage" src="/images/omu-logo.png"
                class="w-full h-full object-cover opacity-80 group-hover:opacity-100 transition-opacity">
            <div
                class="absolute inset-0 bg-gradient-to-tr from-transparent via-white/10 to-transparent rounded-full rotate-45">
            </div>
            <div class="absolute inset-[35%] bg-zinc-900 rounded-full border border-zinc-700"></div>
        </div>

        <!-- Hover Controls for CD -->
        <div
            class="absolute -top-11 left-1/2 -translate-x-1/2 w-28 h-12 opacity-0 group-hover:opacity-100 transition-opacity pointer-events-none group-hover:pointer-events-auto">
            <!-- Hover bridge: keeps hover alive while moving from CD to buttons -->
            <div class="absolute left-1/2 -translate-x-1/2 bottom-0 w-20 h-4" onclick="event.stopPropagation()"></div>

            <div
                class="absolute top-0 left-1/2 -translate-x-1/2 flex items-center gap-2 bg-zinc-900/80 backdrop-blur rounded-full px-2 py-1 shadow-lg">
                <button onclick="event.stopPropagation(); globalPlayer.togglePlay()"
                    class="text-white hover:text-purple-400">
                    <svg id="cdPlayIcon" class="w-5 h-5" fill="currentColor" viewBox="0 0 24 24">
                        <path d="M8 5v14l11-7z" />
                    </svg>
                    <svg id="cdPauseIcon" class="w-5 h-5 hidden" fill="currentColor" viewBox="0 0 24 24">
                        <path d="M6 19h4V5H6v14zm8-14v14h4V5h-4z" />
                    </svg>
                </button>
                <button onclick="event.stopPropagation(); globalPlayer.close()" class="text-white hover:text-red-400">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>
        </div>
    </div>

    <!-- Global Lyrics Panel -->
    <div id="globalLyricsPanel" class="fixed inset-0 z-[110] hidden">
        <div class="absolute inset-0 bg-black/60 backdrop-blur-sm" onclick="globalPlayer.toggleLyrics()"></div>
        <div
            class="absolute bottom-24 right-2 left-2 lg:bottom-28 lg:left-auto lg:right-6 lg:w-96 bg-zinc-900 border border-zinc-800 rounded-2xl lg:rounded-3xl shadow-2xl p-4 sm:p-6 animate-slide-up">
            <div class="flex items-center justify-between mb-4">
                <h3 class="font-bold text-lg flex items-center gap-2">
                    <svg class="w-5 h-5 text-purple-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                    </svg>
                    가사 보기
                </h3>
                <button onclick="globalPlayer.toggleLyrics()" class="text-zinc-500 hover:text-white">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>
            <div id="globalLyricsContent"
                class="text-zinc-300 text-sm leading-relaxed max-h-[60vh] overflow-y-auto whitespace-pre-wrap pr-2 scrollbar-thin scrollbar-thumb-zinc-700">
                가사 정보가 없습니다.
            </div>
        </div>
    </div>
</div>

<!-- Hidden Audio Element -->
<audio id="globalAudio" preload="auto"></audio>

<?php
$omuPlaylistUserId = intval($_SESSION['user_id'] ?? $_SESSION['admin_user_id'] ?? $_SESSION['admin_id'] ?? 0);
$omuPlaylistLoggedIn = $omuPlaylistUserId > 0 || !empty($_SESSION['admin_logged_in']);
$omuPlanKey = strtolower((string)($_SESSION['plan_key'] ?? $_SESSION['membership'] ?? ''));
$omuPlaylistPaid = in_array($omuPlanKey, ['pro', 'studio', 'premium', 'paid'], true) || !empty($_SESSION['is_paid']);
$omuKakaoJsKey = '';
try {
    if (!class_exists('Settings')) {
        $settingsPath = __DIR__ . '/../../app/Core/Settings.php';
        if (file_exists($settingsPath)) {
            require_once $settingsPath;
        }
    }
    if (class_exists('Settings')) {
        $omuKakaoJsKey = (string) Settings::get('KAKAO_JAVASCRIPT_KEY', '');
        if ($omuKakaoJsKey === '') {
            $omuKakaoJsKey = (string) Settings::get('KAKAO_JS_KEY', '');
        }
    }
} catch (Throwable $e) {
    $omuKakaoJsKey = '';
}
if ($omuKakaoJsKey === '') {
    $omuKakaoJsKey = (string) (getenv('KAKAO_JAVASCRIPT_KEY') ?: getenv('KAKAO_JS_KEY') ?: '');
}
?>
<script>
    (function enforceStudioShellRouting() {
        if (window.top !== window.self) return;
        const pathname = window.location.pathname || '';
        if (!/^\/studio(\/|$)/.test(pathname)) return;
        if (pathname === '/studio/shell.php') return;

        const searchParams = new URLSearchParams(window.location.search || '');
        if (searchParams.get('embedded') === '1') return;
        if (searchParams.get('no_shell') === '1') return;

        const sourcePath = pathname + window.location.search + window.location.hash;
        const shellUrl = new URL('/studio/shell.php', window.location.origin);
        shellUrl.searchParams.set('path', sourcePath);
        window.location.replace(shellUrl.toString());
    })();

    window.omuPlaylistConfig = {
        isLoggedIn: <?php echo $omuPlaylistLoggedIn ? 'true' : 'false'; ?>,
        canSave: <?php echo $omuPlaylistLoggedIn ? 'true' : 'false'; ?>,
        isPaid: <?php echo $omuPlaylistPaid ? 'true' : 'false'; ?>,
        apiUrl: '/api/playlists.php'
    };
    window.omuKakaoJsKey = <?php echo json_encode($omuKakaoJsKey, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); ?>;

    // Global Player Object
    const globalPlayer = {
        audio: null,
        video: null,
        isVideoMode: false,
        isPlaying: false,
        isMinimized: false,
        isClosed: false,
        currentSong: null,
        playlist: [],
        currentIndex: 0,
        isShuffle: false,
        shuffleOrder: [],
        shufflePosition: 0,
        lastVolume: 1,
        repeatMode: 'off', // off | all | one
        isPlaylistOpen: false,
        isLyricsOpen: false,
        tabId: null,
        tabIdKey: 'omu_player_tab_id',
        lockKey: 'omu_player_lock',
        stateKey: 'omu_player_state',
        syncKey: 'omu_player_sync',
        lockRefreshTimer: null,
        mediaSyncTimer: null,
        playlistToastTimer: null,
        playlistFeatureLoggedIn: false,
        playlistCanSave: false,
        playlistIsPaidUser: false,
        playlistApiUrl: '/api/playlists.php',
        kakaoJsKey: '',
        kakaoReady: false,
        kakaoLoadPromise: null,
        savedPlaylists: [],
        selectedSavedPlaylistId: null,
        isLoadingSavedPlaylists: false,
        playlistDragIndex: null,
        pendingUserGestureResume: false,
        pendingGestureResumeHandlers: null,
        kakaoExternalDismissKey: 'omu_kakao_player_external_dismissed_v1',
        kakaoExternalBannerBound: false,

        init() {
            this.tabId = this.getOrCreateTabId();
            this.audio = document.getElementById('globalAudio');
            this.video = document.getElementById('playerDisplayVideo');
            if (this.video) {
                this.video.muted = true;
                this.video.playsInline = true;
            }
            this.bindEvents();
            this.updateShuffleButton();
            this.updateRepeatButton();
            this.updateLyricsButton();
            this.restoreState();
            this.bindCrossTabEvents();
            this.startLockRefresh();

            const playlistConfig = (window.omuPlaylistConfig && typeof window.omuPlaylistConfig === 'object')
                ? window.omuPlaylistConfig
                : {};
            this.playlistFeatureLoggedIn = !!playlistConfig.isLoggedIn;
            this.playlistCanSave = !!playlistConfig.canSave;
            this.playlistIsPaidUser = !!playlistConfig.isPaid;
            this.playlistApiUrl = String(playlistConfig.apiUrl || '/api/playlists.php');
            this.kakaoJsKey = String(window.omuKakaoJsKey || '');
            this.updatePlaylistSaveButton();
            this.updateAddSongToPlaylistButton();
            this.bindPlaylistManagerEvents();
            this.renderSavedPlaylists();
            if (this.playlistFeatureLoggedIn) {
                this.fetchSavedPlaylists();
            }
            this.bindKakaoExternalBannerEvents();
            this.updateKakaoExternalBanner();
        },

        toAbsoluteUrl(url) {
            const raw = String(url || '').trim();
            if (!raw) return '';
            try {
                return new URL(raw, window.location.origin).toString();
            } catch (err) {
                return '';
            }
        },

        getCurrentSongShareUrl(song) {
            const source = song || this.currentSong;
            if (!source) return window.location.href;
            const songId = source.id ?? source.song_id ?? null;
            if (songId !== null && songId !== undefined && String(songId).trim() !== '') {
                return `${window.location.origin}/studio/explore.php?song=${encodeURIComponent(String(songId))}&autoplay=1&source=player_kakao`;
            }

            const audioUrl = this.toAbsoluteUrl(this.resolveAudioUrl(source));
            if (audioUrl) return audioUrl;
            return window.location.href;
        },

        getCurrentSongSharePayload(song) {
            const source = song || this.currentSong || {};
            const shareUrl = this.getCurrentSongShareUrl(source);
            const title = String(source.title || '지금 재생 중인 노래');
            const artist = String(source.artist || source.user_name || 'OMU Studio');
            const description = `${artist} · OMU Studio`;
            const imageUrl = this.toAbsoluteUrl(source.image_url || '/images/omu-logo.png');
            return { shareUrl, title, artist, description, imageUrl };
        },

        isKakaoInAppBrowser() {
            return /KAKAOTALK/i.test(String(navigator.userAgent || ''));
        },

        isKakaoExternalBannerDismissed() {
            try {
                return sessionStorage.getItem(this.kakaoExternalDismissKey) === '1';
            } catch (err) {
                return false;
            }
        },

        setKakaoExternalBannerDismissed(value) {
            try {
                if (value) {
                    sessionStorage.setItem(this.kakaoExternalDismissKey, '1');
                } else {
                    sessionStorage.removeItem(this.kakaoExternalDismissKey);
                }
            } catch (err) {
                // Ignore storage failure
            }
        },

        buildChromeIntentUrl(rawUrl) {
            try {
                const parsed = new URL(String(rawUrl || ''), window.location.origin);
                const scheme = parsed.protocol === 'http:' ? 'http' : 'https';
                const pathWithQuery = `${parsed.host}${parsed.pathname}${parsed.search}${parsed.hash}`;
                return `intent://${pathWithQuery}#Intent;scheme=${scheme};package=com.android.chrome;end`;
            } catch (err) {
                return '';
            }
        },

        openCurrentSongInExternalBrowser() {
            const targetUrl = this.getCurrentSongShareUrl(this.currentSong);
            if (!targetUrl) {
                this.showPlaylistToast('외부 브라우저로 열 URL을 확인할 수 없습니다.');
                return;
            }

            const encodedUrl = encodeURIComponent(targetUrl);
            const ua = String(navigator.userAgent || '');
            const isAndroid = /Android/i.test(ua);

            if (this.isKakaoInAppBrowser()) {
                if (isAndroid) {
                    const intentUrl = this.buildChromeIntentUrl(targetUrl);
                    if (intentUrl) {
                        window.location.href = intentUrl;
                    }
                    window.setTimeout(() => {
                        window.location.href = `kakaotalk://web/openExternal?url=${encodedUrl}`;
                    }, 250);
                    window.setTimeout(() => {
                        window.open(targetUrl, '_blank');
                    }, 750);
                    return;
                }

                window.location.href = `kakaotalk://web/openExternal?url=${encodedUrl}`;
                window.setTimeout(() => {
                    window.open(targetUrl, '_blank');
                }, 600);
                return;
            }

            window.open(targetUrl, '_blank');
        },

        bindKakaoExternalBannerEvents() {
            if (this.kakaoExternalBannerBound) return;

            const openBtn = document.getElementById('playerKakaoExternalOpenBtn');
            const dismissBtn = document.getElementById('playerKakaoExternalDismissBtn');
            if (!openBtn || !dismissBtn) return;

            openBtn.addEventListener('click', () => {
                this.openCurrentSongInExternalBrowser();
            });
            dismissBtn.addEventListener('click', () => {
                this.setKakaoExternalBannerDismissed(true);
                this.updateKakaoExternalBanner();
            });

            this.kakaoExternalBannerBound = true;
        },

        updateKakaoExternalBanner() {
            const banner = document.getElementById('playerKakaoExternalBanner');
            if (!banner) return;

            const hasPlayableSong = !!(this.currentSong && this.resolveAudioUrl(this.currentSong));
            const shouldShow = this.isKakaoInAppBrowser() && hasPlayableSong && !this.isKakaoExternalBannerDismissed();
            banner.classList.toggle('hidden', !shouldShow);
        },

        async ensureKakaoReady() {
            if (this.kakaoReady && window.Kakao && window.Kakao.isInitialized()) {
                return true;
            }
            if (!this.kakaoJsKey) {
                return false;
            }

            if (!window.Kakao) {
                if (!this.kakaoLoadPromise) {
                    this.kakaoLoadPromise = new Promise((resolve) => {
                        const existing = document.querySelector('script[data-omu-kakao-sdk="1"]');
                        if (existing) {
                            existing.addEventListener('load', () => resolve(true), { once: true });
                            existing.addEventListener('error', () => resolve(false), { once: true });
                            return;
                        }
                        const script = document.createElement('script');
                        script.src = 'https://developers.kakao.com/sdk/js/kakao.min.js';
                        script.async = true;
                        script.dataset.omuKakaoSdk = '1';
                        script.onload = () => resolve(true);
                        script.onerror = () => resolve(false);
                        document.head.appendChild(script);
                    });
                }
                const loaded = await this.kakaoLoadPromise;
                if (!loaded || !window.Kakao) {
                    return false;
                }
            }

            try {
                if (!window.Kakao.isInitialized()) {
                    window.Kakao.init(this.kakaoJsKey);
                }
                this.kakaoReady = !!window.Kakao.isInitialized();
            } catch (err) {
                this.kakaoReady = false;
            }
            return this.kakaoReady;
        },

        async shareCurrentSongToKakao() {
            const hasCurrentSong = !!this.currentSong && !!String(this.currentSong.audio_url || '').trim();
            if (!hasCurrentSong) {
                this.showPlaylistToast('현재 재생 중인 곡이 없습니다.');
                return;
            }

            const payload = this.getCurrentSongSharePayload(this.currentSong);
            const shareText = `${payload.title}\n${payload.description}\n${payload.shareUrl}`;

            const kakaoReady = await this.ensureKakaoReady();
            if (kakaoReady && window.Kakao && window.Kakao.Share && typeof window.Kakao.Share.sendDefault === 'function') {
                try {
                    window.Kakao.Share.sendDefault({
                        objectType: 'feed',
                        content: {
                            title: payload.title,
                            description: payload.description,
                            imageUrl: payload.imageUrl,
                            link: {
                                mobileWebUrl: payload.shareUrl,
                                webUrl: payload.shareUrl
                            }
                        },
                        buttons: [
                            {
                                title: '노래 보러가기',
                                link: {
                                    mobileWebUrl: payload.shareUrl,
                                    webUrl: payload.shareUrl
                                }
                            }
                        ]
                    });
                    return;
                } catch (err) {
                    // fallback below
                }
            }

            try {
                if (navigator.clipboard && typeof navigator.clipboard.writeText === 'function') {
                    await navigator.clipboard.writeText(shareText);
                    this.showPlaylistToast('카카오톡 공유용 링크를 복사했습니다.');
                }
            } catch (err) {
                // ignore clipboard failure
            }

            const kakaoSchemeUrl = 'kakaotalk://share?text=' + encodeURIComponent(shareText);
            const opened = window.open(kakaoSchemeUrl, '_blank');
            if (!opened) {
                this.showPlaylistToast('카카오톡 공유를 열지 못했습니다. 링크를 붙여넣어 공유해주세요.');
            }
        },

        resolveAudioUrl(song) {
            if (!song || typeof song !== 'object') return '';
            return song.audio_url || song.stream_url || song.stream_audio_url || song.source_audio_url || '';
        },

        resolveVideoUrl(song) {
            if (!song || typeof song !== 'object') return '';
            return song.video_url || song.videoUrl || '';
        },

        setDisplayImage(imageUrl) {
            const safeImageUrl = imageUrl || '/images/omu-logo.png';
            const imgDisplay = document.getElementById('playerDisplayImage');
            const cdImage = document.getElementById('cdImage');
            if (imgDisplay) imgDisplay.src = safeImageUrl;
            if (cdImage) cdImage.src = safeImageUrl;
        },

        setVideoMode(enabled, song = null, resetPosition = true) {
            this.isVideoMode = !!enabled;
            if (!this.video) return;

            const imageUrl = song?.video_image_url || song?.image_url || '/images/omu-logo.png';
            this.setDisplayImage(imageUrl);

            if (!this.isVideoMode) {
                this.video.pause();
                if (this.video.getAttribute('src')) {
                    this.video.removeAttribute('src');
                    this.video.load();
                }
                this.video.classList.add('hidden');
                const imageEl = document.getElementById('playerDisplayImage');
                if (imageEl) imageEl.classList.remove('hidden');
                this.stopVideoSyncLoop();
                return;
            }

            const videoUrl = this.resolveVideoUrl(song);
            if (!videoUrl) {
                this.isVideoMode = false;
                return;
            }

            if (this.video.getAttribute('src') !== videoUrl) {
                this.video.setAttribute('src', videoUrl);
            }
            if (resetPosition) {
                this.video.currentTime = 0;
            }
            this.video.classList.remove('hidden');
            const imageEl = document.getElementById('playerDisplayImage');
            if (imageEl) imageEl.classList.add('hidden');
        },

        syncVideoToAudio(forceSeek = false) {
            if (!this.isVideoMode || !this.video || !this.audio) return;
            if (!this.video.getAttribute('src')) return;

            try {
                const drift = Math.abs((this.video.currentTime || 0) - (this.audio.currentTime || 0));
                if (forceSeek || drift > 0.35) {
                    this.video.currentTime = this.audio.currentTime || 0;
                }
            } catch (err) {
                // ignore currentTime sync errors
            }

            if (this.audio.paused || !this.isPlaying) {
                if (!this.video.paused) this.video.pause();
                return;
            }

            if (this.video.paused) {
                const playPromise = this.video.play();
                if (playPromise && typeof playPromise.catch === 'function') {
                    playPromise.catch(() => {
                        // ignore autoplay restrictions for visual-only video
                    });
                }
            }
        },

        startVideoSyncLoop() {
            this.stopVideoSyncLoop();
            if (!this.isVideoMode) return;
            this.mediaSyncTimer = setInterval(() => {
                this.syncVideoToAudio(false);
            }, 450);
        },

        stopVideoSyncLoop() {
            if (this.mediaSyncTimer) {
                clearInterval(this.mediaSyncTimer);
                this.mediaSyncTimer = null;
            }
            if (this.video && !this.video.paused) {
                this.video.pause();
            }
        },

        clearPendingGestureResume() {
            if (!this.pendingGestureResumeHandlers) return;
            this.pendingGestureResumeHandlers.forEach(({ name, handler }) => {
                window.removeEventListener(name, handler, true);
            });
            this.pendingGestureResumeHandlers = null;
            this.pendingUserGestureResume = false;
        },

        bindResumeOnFirstInteraction() {
            if (this.pendingUserGestureResume) return;
            this.pendingUserGestureResume = true;

            const resume = () => {
                this.clearPendingGestureResume();
                if (!this.currentSong) return;
                this.attemptPlayWithRecovery(true);
            };

            const events = ['pointerdown', 'touchstart', 'keydown', 'click'];
            this.pendingGestureResumeHandlers = events.map((name) => {
                const handler = () => resume();
                window.addEventListener(name, handler, { once: true, capture: true });
                return { name, handler };
            });
        },

        attemptPlayWithRecovery(fromUserGesture = false) {
            const playPromise = this.audio.play();
            if (!playPromise || typeof playPromise.then !== 'function') {
                this.clearPendingGestureResume();
                this.isPlaying = !this.audio.paused;
                if (this.isPlaying) {
                    this.startVideoSyncLoop();
                    this.syncVideoToAudio(true);
                } else {
                    this.stopVideoSyncLoop();
                }
                this.updatePlayButton();
                this.saveState();
                return;
            }

            playPromise.then(() => {
                this.clearPendingGestureResume();
                this.isPlaying = true;
                this.startVideoSyncLoop();
                this.syncVideoToAudio(true);
                this.updatePlayButton();
                this.saveState();
            }).catch(() => {
                this.isPlaying = false;
                this.stopVideoSyncLoop();
                this.updatePlayButton();
                this.saveState();
                if (!fromUserGesture) {
                    this.bindResumeOnFirstInteraction();
                }
            });
        },

        resolveDownloadUrl(song) {
            if (!song || typeof song !== 'object') return '#';
            if (song.download_url && String(song.download_url).trim() !== '') return song.download_url;

            const id = song.id ?? song.song_id ?? null;
            if (id !== null && id !== undefined && String(id).trim() !== '') {
                return `/api/songs.php?action=download&id=${encodeURIComponent(String(id))}`;
            }

            const audioUrl = this.resolveAudioUrl(song);
            return audioUrl || '#';
        },

        normalizeSong(song) {
            if (!song || typeof song !== 'object') return null;
            const audioUrl = this.resolveAudioUrl(song);
            if (!audioUrl) return null;
            return {
                ...song,
                audio_url: audioUrl,
                video_url: this.resolveVideoUrl(song),
                video_image_url: song.video_image_url || song.videoImageUrl || song.image_url || '/images/omu-logo.png',
                download_url: this.resolveDownloadUrl(song),
                title: song.title || '제목 없음',
                artist: song.artist || song.user_name || 'OMU Studio',
                lyrics: song.lyrics || '',
                image_url: song.image_url || '/images/omu-logo.png'
            };
        },

        bindEvents() {
            const audio = this.audio;

            // Time update
            audio.addEventListener('timeupdate', () => {
                const progress = (audio.currentTime / audio.duration) * 100 || 0;
                document.getElementById('progressBar').style.width = progress + '%';
                document.getElementById('currentTime').textContent = this.formatTime(audio.currentTime);
                this.syncVideoToAudio(false);
                this.saveState();
            });

            // Duration loaded
            audio.addEventListener('loadedmetadata', () => {
                document.getElementById('totalTime').textContent = this.formatTime(audio.duration);
                this.syncVideoToAudio(true);
            });

            // Ended
            audio.addEventListener('ended', () => {
                this.handleEnded();
            });

            // Progress bar click
            document.getElementById('progressContainer').addEventListener('click', (e) => {
                const rect = e.currentTarget.getBoundingClientRect();
                const percent = (e.clientX - rect.left) / rect.width;
                audio.currentTime = percent * audio.duration;
                this.syncVideoToAudio(true);
            });

            const volumeSlider = document.getElementById('volumeSlider');
            if (volumeSlider) {
                volumeSlider.addEventListener('input', (e) => {
                    const nextVolume = Math.min(1, Math.max(0, parseFloat(e.target.value)));
                    if (Number.isNaN(nextVolume)) return;

                    audio.volume = nextVolume;
                    audio.muted = nextVolume === 0;
                    if (nextVolume > 0) this.lastVolume = nextVolume;
                    this.updateVolumeIcon();
                    this.saveState();
                });
            }

            // Save latest player state right before page navigation/unload.
            window.addEventListener('pagehide', () => {
                this.saveState();
            });
            document.addEventListener('visibilitychange', () => {
                if (document.hidden) this.saveState();
            });
            document.addEventListener('click', (e) => {
                const target = e.target;
                if (!(target instanceof Element)) return;
                const anchor = target.closest('a[href]');
                if (!anchor) return;
                const href = anchor.getAttribute('href') || '';
                if (!href || href.startsWith('#') || href.startsWith('javascript:')) return;
                this.saveState();
            }, true);

        },

        getOrCreateTabId() {
            try {
                const existing = sessionStorage.getItem(this.tabIdKey);
                if (existing && existing.trim() !== '') return existing;
                const next = `${Date.now()}-${Math.random().toString(36).slice(2, 8)}`;
                sessionStorage.setItem(this.tabIdKey, next);
                return next;
            } catch (err) {
                return `${Date.now()}-${Math.random().toString(36).slice(2, 8)}`;
            }
        },

        bindCrossTabEvents() {
            window.addEventListener('storage', (e) => {
                if (e.key === this.syncKey && e.newValue) {
                    try {
                        const payload = JSON.parse(e.newValue);
                        if (!payload || payload.tabId === this.tabId) return;
                        if (payload.type === 'play' && this.isPlaying) {
                            this.pause(true);
                        }
                        if (payload.type === 'close') {
                            this.pause(true);
                            this.applyClosedState();
                            this.persistClosedState();
                        }
                    } catch (err) {
                        // Ignore malformed sync payload
                    }
                }

                if (e.key === this.lockKey && e.newValue && this.isPlaying) {
                    try {
                        const lock = JSON.parse(e.newValue);
                        if (lock.tabId !== this.tabId && lock.expiresAt > Date.now()) {
                            this.pause(true);
                        }
                    } catch (err) {
                        // Ignore malformed lock payload
                    }
                }
            });

            window.addEventListener('beforeunload', () => {
                this.releasePlaybackLock();
            });
        },

        startLockRefresh() {
            if (this.lockRefreshTimer) return;
            this.lockRefreshTimer = setInterval(() => {
                if (this.isPlaying) {
                    this.claimPlaybackLock();
                }
            }, 2000);
        },

        claimPlaybackLock() {
            const now = Date.now();
            const nextLock = {
                tabId: this.tabId,
                updatedAt: now,
                expiresAt: now + 5000
            };

            try {
                const raw = localStorage.getItem(this.lockKey);
                if (raw) {
                    const current = JSON.parse(raw);
                    if (
                        current.tabId &&
                        current.tabId !== this.tabId &&
                        current.expiresAt &&
                        current.expiresAt > now
                    ) {
                        return false;
                    }
                }
                localStorage.setItem(this.lockKey, JSON.stringify(nextLock));
                return true;
            } catch (err) {
                return true;
            }
        },

        releasePlaybackLock() {
            try {
                const raw = localStorage.getItem(this.lockKey);
                if (!raw) return;
                const current = JSON.parse(raw);
                if (current.tabId === this.tabId) {
                    localStorage.removeItem(this.lockKey);
                }
            } catch (err) {
                // Ignore malformed lock payload
            }
        },

        broadcastSync(type) {
            try {
                localStorage.setItem(this.syncKey, JSON.stringify({
                    type,
                    tabId: this.tabId,
                    at: Date.now()
                }));
            } catch (err) {
                // Ignore storage errors
            }
        },

        persistClosedState() {
            try {
                const normalizedPlaylist = Array.isArray(this.playlist)
                    ? this.playlist.map((song) => this.normalizeSong(song)).filter(Boolean)
                    : [];
                const normalizedCurrentSong = this.normalizeSong(this.currentSong)
                    || normalizedPlaylist[this.currentIndex]
                    || normalizedPlaylist[0]
                    || null;
                const safeCurrentIndex = normalizedPlaylist.length > 0
                    ? Math.min(
                        Math.max(Number.isInteger(this.currentIndex) ? this.currentIndex : 0, 0),
                        normalizedPlaylist.length - 1
                    )
                    : 0;

                localStorage.setItem(this.stateKey, JSON.stringify({
                    closed: true,
                    closedAt: Date.now(),
                    song: normalizedCurrentSong,
                    playlist: normalizedPlaylist,
                    currentIndex: safeCurrentIndex,
                    isShuffle: this.isShuffle,
                    shuffleOrder: this.shuffleOrder,
                    shufflePosition: this.shufflePosition,
                    repeatMode: this.repeatMode
                }));
            } catch (err) {
                // Ignore storage errors
            }
        },

        applyClosedState() {
            this.clearPendingGestureResume();
            this.isClosed = true;
            this.isPlaying = false;
            this.isMinimized = false;
            this.isPlaylistOpen = false;
            this.isLyricsOpen = false;
            this.playlistDragIndex = null;
            this.stopVideoSyncLoop();
            this.setVideoMode(false, null);

            const normalizedPlaylist = Array.isArray(this.playlist)
                ? this.playlist.map((song) => this.normalizeSong(song)).filter(Boolean)
                : [];
            const normalizedCurrentSong = this.normalizeSong(this.currentSong);
            if (normalizedPlaylist.length > 0) {
                this.playlist = normalizedPlaylist;
                if (normalizedCurrentSong) {
                    const foundIndex = this.playlist.findIndex((song) => song.audio_url === normalizedCurrentSong.audio_url);
                    if (foundIndex >= 0) {
                        this.currentIndex = foundIndex;
                    } else {
                        const safeIndex = Number.isInteger(this.currentIndex) ? this.currentIndex : 0;
                        this.currentIndex = Math.min(Math.max(safeIndex, 0), this.playlist.length - 1);
                    }
                } else {
                    const safeIndex = Number.isInteger(this.currentIndex) ? this.currentIndex : 0;
                    this.currentIndex = Math.min(Math.max(safeIndex, 0), this.playlist.length - 1);
                }
                this.currentSong = this.playlist[this.currentIndex] || normalizedCurrentSong || null;
            } else if (normalizedCurrentSong) {
                this.playlist = [normalizedCurrentSong];
                this.currentSong = normalizedCurrentSong;
                this.currentIndex = 0;
            } else {
                this.playlist = [];
                this.currentSong = null;
                this.currentIndex = 0;
            }

            if (this.isShuffle && this.playlist.length > 0) {
                this.syncShufflePositionByCurrentIndex();
            } else if (!this.playlist.length) {
                this.shuffleOrder = [];
                this.shufflePosition = 0;
            }
            this.updateShuffleButton();
            this.updateRepeatButton();

            const playlistPanel = document.getElementById('playerPlaylistPanel');
            if (playlistPanel) playlistPanel.classList.add('hidden');
            const playlistBtn = document.getElementById('playlistBtn');
            if (playlistBtn) playlistBtn.classList.remove('text-purple-400');
            const lyricsPanel = document.getElementById('globalLyricsPanel');
            if (lyricsPanel) lyricsPanel.classList.add('hidden');
            this.updateLyricsButton();

            const main = document.getElementById('playerContainer');
            const mini = document.getElementById('minimizedPlayer');
            const wrapper = document.getElementById('globalPlayer');
            if (main) main.classList.remove('hidden');
            if (mini) mini.classList.add('hidden');
            if (wrapper) {
                wrapper.classList.add('player-expanded');
            }
            this.hide();
            this.renderPlaylist();
            this.updatePlayButton();
            this.updateAddSongToPlaylistButton();
            this.updateKakaoExternalBanner();
        },

        play(song) {
            const normalizedSong = this.normalizeSong(song);
            if (!normalizedSong) return;
            if (!this.claimPlaybackLock()) return;
            this.clearPendingGestureResume();
            this.isClosed = false;

            this.currentSong = normalizedSong;
            const playlistIndex = this.playlist.findIndex(item => item.audio_url === normalizedSong.audio_url);
            if (playlistIndex >= 0) {
                this.currentIndex = playlistIndex;
            } else {
                this.playlist.push(normalizedSong);
                this.currentIndex = this.playlist.length - 1;
                if (this.isShuffle) {
                    this.buildShuffleOrder(this.currentIndex);
                } else {
                    this.shuffleOrder = [];
                    this.shufflePosition = 0;
                }
            }
            if (this.isShuffle && this.playlist.length > 0) {
                this.syncShufflePositionByCurrentIndex();
            }
            this.setVideoMode(!!normalizedSong.video_url, normalizedSong);
            this.audio.src = normalizedSong.audio_url;
            this.attemptPlayWithRecovery(false);

            // Update UI
            document.getElementById('playerTitle').textContent = normalizedSong.title || '제목 없음';
            document.getElementById('playerArtist').textContent = normalizedSong.artist || 'OMU Studio';
            this.updateAddSongToPlaylistButton();
            this.updateKakaoExternalBanner();

            const playlistNameInput = document.getElementById('playlistNameInput');
            if (playlistNameInput && String(playlistNameInput.value || '').trim() === '') {
                playlistNameInput.value = `${normalizedSong.title || '제목 없음'} Playlist`;
            }

            // Update artwork/CD image
            this.setDisplayImage(normalizedSong.image_url || '/images/omu-logo.png');

            // Lyrics update
            const lyBtn = document.getElementById('lyricsBtn');
            const lyContent = document.getElementById('globalLyricsContent');
            if (normalizedSong.lyrics && String(normalizedSong.lyrics).trim() !== '') {
                lyContent.textContent = normalizedSong.lyrics;
                lyBtn.classList.remove('hidden');
                lyBtn.removeAttribute('disabled');
            } else {
                lyContent.textContent = '가사 정보가 없습니다.';
                lyBtn.classList.add('hidden');
                lyBtn.setAttribute('disabled', 'disabled');
                this.isLyricsOpen = false;
                document.getElementById('globalLyricsPanel').classList.add('hidden');
            }
            this.updateLyricsButton();
            this.updatePlayButton();
            this.show();
            // If it was minimized, auto-expand on new play? Or keep state? Let's expand to show content.
            if (this.isMinimized) this.toggleMinimize();

            this.renderPlaylist();
            this.saveState();
            this.broadcastSync('play');
        },

        togglePlay() {
            if (!this.currentSong) return;

            if (this.isPlaying) {
                this.pause();
                return;
            } else {
                if (!this.claimPlaybackLock()) return;
                this.attemptPlayWithRecovery(true);
            }
            this.updatePlayButton();
            this.saveState();
            this.broadcastSync('play');
        },

        pause(silent = false) {
            this.clearPendingGestureResume();
            this.audio.pause();
            this.stopVideoSyncLoop();
            this.isPlaying = false;
            this.updatePlayButton();
            this.saveState();
            this.releasePlaybackLock();
            if (!silent) this.broadcastSync('pause');
        },

        previous() {
            if (!this.playlist.length) return;

            if (this.isShuffle) {
                const previousIndex = this.getPreviousShuffleIndex();
                if (previousIndex >= 0) {
                    this.currentIndex = previousIndex;
                    this.play(this.playlist[this.currentIndex]);
                }
                return;
            }

            if (this.playlist.length > 0 && this.currentIndex > 0) {
                this.currentIndex--;
                this.play(this.playlist[this.currentIndex]);
                return;
            }

            if (this.playlist.length > 1 && this.repeatMode === 'all') {
                this.currentIndex = this.playlist.length - 1;
                this.play(this.playlist[this.currentIndex]);
            }
        },

        next() {
            if (!this.playlist.length) return;

            if (this.isShuffle) {
                const nextIndex = this.getNextShuffleIndex();
                if (nextIndex >= 0) {
                    this.currentIndex = nextIndex;
                    this.play(this.playlist[this.currentIndex]);
                }
                return;
            }

            if (this.playlist.length > 0 && this.currentIndex < this.playlist.length - 1) {
                this.currentIndex++;
                this.play(this.playlist[this.currentIndex]);
                return;
            }

            if (this.playlist.length > 0 && this.repeatMode === 'all') {
                this.currentIndex = 0;
                this.play(this.playlist[this.currentIndex]);
            }
        },

        handleEnded() {
            const canLoopSingle = this.repeatMode === 'one' || (this.repeatMode === 'all' && this.playlist.length <= 1);
            if (canLoopSingle && this.currentSong) {
                if (!this.claimPlaybackLock()) {
                    this.isPlaying = false;
                    this.stopVideoSyncLoop();
                    this.updatePlayButton();
                    this.releasePlaybackLock();
                    return;
                }
                this.audio.currentTime = 0;
                const playPromise = this.audio.play();
                if (playPromise && typeof playPromise.catch === 'function') {
                    playPromise.catch(() => {
                        this.isPlaying = false;
                        this.stopVideoSyncLoop();
                        this.updatePlayButton();
                        this.releasePlaybackLock();
                    });
                }
                this.isPlaying = true;
                this.startVideoSyncLoop();
                this.updatePlayButton();
                this.saveState();
                return;
            }

            if (this.playlist.length > 0 && this.isShuffle) {
                const nextIndex = this.getNextShuffleIndex();
                if (nextIndex >= 0) {
                    this.currentIndex = nextIndex;
                    this.play(this.playlist[this.currentIndex]);
                    return;
                }
            }

            if (this.playlist.length > 0 && this.currentIndex < this.playlist.length - 1) {
                this.currentIndex++;
                this.play(this.playlist[this.currentIndex]);
                return;
            }

            if (this.playlist.length > 0 && this.repeatMode === 'all') {
                this.currentIndex = 0;
                this.play(this.playlist[this.currentIndex]);
                return;
            }

            this.isPlaying = false;
            this.stopVideoSyncLoop();
            this.updatePlayButton();
            this.releasePlaybackLock();
            this.saveState();
            this.broadcastSync('pause');
        },

        toggleShuffle() {
            this.isShuffle = !this.isShuffle;
            if (this.isShuffle) {
                this.buildShuffleOrder(this.currentIndex);
            } else {
                this.shuffleOrder = [];
                this.shufflePosition = 0;
            }
            this.updateShuffleButton();
            this.saveState();
        },

        updateShuffleButton() {
            const btn = document.getElementById('shuffleBtn');
            if (!btn) return;

            btn.classList.remove('text-zinc-500', 'text-emerald-400');
            if (this.isShuffle) {
                btn.classList.add('text-emerald-400');
                btn.title = '셔플: 켬';
            } else {
                btn.classList.add('text-zinc-500');
                btn.title = '셔플: 끔';
            }
        },

        buildShuffleOrder(startIndex = 0) {
            const length = this.playlist.length;
            if (!length) {
                this.shuffleOrder = [];
                this.shufflePosition = 0;
                return;
            }

            const safeStartIndex = Math.min(Math.max(startIndex, 0), length - 1);
            const rest = [];
            for (let i = 0; i < length; i++) {
                if (i !== safeStartIndex) rest.push(i);
            }

            for (let i = rest.length - 1; i > 0; i--) {
                const j = Math.floor(Math.random() * (i + 1));
                [rest[i], rest[j]] = [rest[j], rest[i]];
            }

            this.shuffleOrder = [safeStartIndex, ...rest];
            this.shufflePosition = 0;
        },

        syncShufflePositionByCurrentIndex() {
            if (!this.isShuffle || !this.playlist.length) return;

            if (!Array.isArray(this.shuffleOrder) || this.shuffleOrder.length !== this.playlist.length) {
                this.buildShuffleOrder(this.currentIndex);
                return;
            }

            const position = this.shuffleOrder.indexOf(this.currentIndex);
            if (position >= 0) {
                this.shufflePosition = position;
                return;
            }

            this.buildShuffleOrder(this.currentIndex);
        },

        getNextShuffleIndex() {
            if (!this.playlist.length) return -1;

            this.syncShufflePositionByCurrentIndex();

            if (this.shufflePosition < this.shuffleOrder.length - 1) {
                this.shufflePosition++;
                return this.shuffleOrder[this.shufflePosition];
            }

            if (this.repeatMode === 'all') {
                this.buildShuffleOrder(this.currentIndex);
                if (this.shuffleOrder.length > 1) {
                    this.shufflePosition = 1;
                }
                return this.shuffleOrder[this.shufflePosition] ?? -1;
            }

            return -1;
        },

        getPreviousShuffleIndex() {
            if (!this.playlist.length) return -1;

            this.syncShufflePositionByCurrentIndex();

            if (this.shufflePosition > 0) {
                this.shufflePosition--;
                return this.shuffleOrder[this.shufflePosition];
            }

            if (this.repeatMode === 'all') {
                this.buildShuffleOrder(this.currentIndex);
                this.shufflePosition = Math.max(this.shuffleOrder.length - 1, 0);
                return this.shuffleOrder[this.shufflePosition] ?? -1;
            }

            return -1;
        },

        toggleRepeatMode() {
            if (this.repeatMode === 'off') {
                this.repeatMode = 'all';
            } else if (this.repeatMode === 'all') {
                this.repeatMode = 'one';
            } else {
                this.repeatMode = 'off';
            }
            this.updateRepeatButton();
            this.saveState();
        },

        updateRepeatButton() {
            const btn = document.getElementById('repeatBtn');
            const oneBadge = document.getElementById('repeatOneBadge');
            if (!btn || !oneBadge) return;

            btn.classList.remove('text-zinc-500', 'text-purple-400');
            oneBadge.classList.add('hidden');

            if (this.repeatMode === 'off') {
                btn.classList.add('text-zinc-500');
                btn.title = '반복: 끔';
                return;
            }

            btn.classList.add('text-purple-400');
            if (this.repeatMode === 'all') {
                btn.title = '반복: 전체';
                return;
            }

            btn.title = '반복: 한 곡';
            oneBadge.classList.remove('hidden');
        },

        toggleMute() {
            if (this.audio.muted || this.audio.volume === 0) {
                this.audio.muted = false;
                if (this.audio.volume === 0) {
                    this.audio.volume = this.lastVolume > 0 ? this.lastVolume : 1;
                }
            } else {
                this.lastVolume = this.audio.volume > 0 ? this.audio.volume : 1;
                this.audio.muted = true;
            }
            const volumeSlider = document.getElementById('volumeSlider');
            if (volumeSlider) volumeSlider.value = String(this.audio.volume);
            this.updateVolumeIcon();
            this.saveState();
        },

        updatePlayButton() {
            // Main Player Buttons
            document.getElementById('playIcon').classList.toggle('hidden', this.isPlaying);
            document.getElementById('pauseIcon').classList.toggle('hidden', !this.isPlaying);

            // CD Mode Buttons
            document.getElementById('cdPlayIcon').classList.toggle('hidden', this.isPlaying);
            document.getElementById('cdPauseIcon').classList.toggle('hidden', !this.isPlaying);

            // CD Spinning Animation
            const cdContainer = document.querySelector('#minimizedPlayer .animate-spin-slow');
            if (cdContainer) {
                cdContainer.style.animationPlayState = this.isPlaying ? 'running' : 'paused';
            }
        },

        updateVolumeIcon() {
            const isMuted = this.audio.muted || this.audio.volume === 0;
            document.getElementById('volumeIcon').classList.toggle('hidden', isMuted);
            document.getElementById('muteIcon').classList.toggle('hidden', !isMuted);
        },

        toggleMinimize() {
            this.isMinimized = !this.isMinimized;
            const main = document.getElementById('playerContainer');
            const mini = document.getElementById('minimizedPlayer');
            const wrapper = document.getElementById('globalPlayer'); // For width adjustment if needed
            const minimizeIcon = document.getElementById('minimizeIcon');
            const maximizeIcon = document.getElementById('maximizeIcon');
            const playlistPanel = document.getElementById('playerPlaylistPanel');
            const playlistBtn = document.getElementById('playlistBtn');

            if (this.isMinimized) {
                main.classList.add('hidden');
                mini.classList.remove('hidden');
                wrapper.classList.remove('player-expanded');
                this.isPlaylistOpen = false;
                if (playlistPanel) playlistPanel.classList.add('hidden');
                if (playlistBtn) playlistBtn.classList.remove('text-purple-400');
            } else {
                main.classList.remove('hidden');
                mini.classList.add('hidden');
                wrapper.classList.add('player-expanded');
            }

            if (minimizeIcon && maximizeIcon) {
                minimizeIcon.classList.toggle('hidden', this.isMinimized);
                maximizeIcon.classList.toggle('hidden', !this.isMinimized);
            }

            this.saveState();
        },

        show() {
            document.getElementById('globalPlayer').classList.remove('translate-y-[120%]');
        },

        hide() {
            document.getElementById('globalPlayer').classList.add('translate-y-[120%]');
        },

        close() {
            this.pause();
            this.applyClosedState();
            this.persistClosedState();
            this.releasePlaybackLock();
            this.broadcastSync('close');
        },

        toggleLyrics() {
            const btn = document.getElementById('lyricsBtn');
            if (btn && (btn.classList.contains('hidden') || btn.hasAttribute('disabled'))) return;
            const panel = document.getElementById('globalLyricsPanel');
            this.isLyricsOpen = panel.classList.contains('hidden');
            panel.classList.toggle('hidden', !this.isLyricsOpen);
            this.updateLyricsButton();
            this.saveState();
        },

        updateLyricsButton() {
            const btn = document.getElementById('lyricsBtn');
            if (!btn) return;
            btn.classList.remove('text-zinc-500', 'text-purple-400');
            if (this.isLyricsOpen) {
                btn.classList.add('text-purple-400');
                btn.title = '가사 끄기';
            } else {
                btn.classList.add('text-zinc-500');
                btn.title = '가사 보기';
            }
        },

        formatTime(seconds) {
            if (isNaN(seconds)) return '0:00';
            const mins = Math.floor(seconds / 60);
            const secs = Math.floor(seconds % 60);
            return `${mins}:${secs.toString().padStart(2, '0')}`;
        },

        escapeHtml(text) {
            const div = document.createElement('div');
            div.textContent = text || '';
            return div.innerHTML;
        },

        togglePlaylist() {
            const panel = document.getElementById('playerPlaylistPanel');
            const btn = document.getElementById('playlistBtn');
            if (!panel || !btn) return;

            const shouldOpen = panel.classList.contains('hidden');
            this.isPlaylistOpen = shouldOpen;
            panel.classList.toggle('hidden', !this.isPlaylistOpen);
            btn.classList.toggle('text-purple-400', this.isPlaylistOpen);
            this.renderPlaylist();
            if (this.isPlaylistOpen && this.playlistFeatureLoggedIn) {
                this.fetchSavedPlaylists();
            }
            this.saveState();
        },

        playFromPlaylist(index) {
            if (index < 0 || index >= this.playlist.length) return;
            this.currentIndex = index;
            this.play(this.playlist[index]);
        },

        renderPlaylist() {
            const items = document.getElementById('playerPlaylistItems');
            const count = document.getElementById('playlistCount');
            if (!items || !count) return;

            count.textContent = `${this.playlist.length}곡`;
            this.updatePlaylistSaveButton();

            if (!this.playlist.length) {
                items.innerHTML = '<p class="rounded-md border border-zinc-800 bg-zinc-900/70 px-2.5 py-2 text-[11px] text-zinc-500">대기열이 비어 있습니다.</p>';
                return;
            }

            items.innerHTML = this.playlist.map((song, index) => {
                const isActive = index === this.currentIndex;
                return `
                    <div data-playlist-item="1"
                        draggable="true"
                        ondragstart="globalPlayer.handlePlaylistDragStart(event, ${index})"
                        ondragover="globalPlayer.handlePlaylistDragOver(event, ${index})"
                        ondrop="globalPlayer.handlePlaylistDrop(event, ${index})"
                        ondragend="globalPlayer.handlePlaylistDragEnd(event)"
                        class="${isActive ? 'is-active' : ''} flex items-center gap-1 px-2 py-1.5">
                        <button type="button"
                            onclick="globalPlayer.playFromPlaylist(${index})"
                            class="flex-1 min-w-0 text-left">
                            <div class="flex items-start gap-1.5">
                                <span class="playlist-item-index">${index + 1}</span>
                                <span class="min-w-0">
                                    <p class="playlist-item-title font-medium truncate ${isActive ? 'text-zinc-100' : 'text-zinc-200'}">${this.escapeHtml(song.title || '제목 없음')}</p>
                                    <p class="playlist-item-artist truncate ${isActive ? 'text-zinc-300' : 'text-zinc-500'}">${this.escapeHtml(song.artist || 'OMU Studio')}</p>
                                </span>
                            </div>
                        </button>
                        <span class="cursor-grab text-zinc-500 hover:text-zinc-300 transition px-1" title="드래그로 순서 변경">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 6h.01M8 12h.01M8 18h.01M16 6h.01M16 12h.01M16 18h.01" />
                            </svg>
                        </span>
                    </div>
                `;
            }).join('');
        },

        clearPlaylistDropIndicators() {
            document.querySelectorAll('#playerPlaylistItems [data-playlist-item="1"]').forEach((el) => {
                el.classList.remove('ring-1', 'ring-zinc-300/40', 'border-zinc-500/80');
            });
        },

        movePlaylistItem(fromIndex, toIndex) {
            const from = Number(fromIndex);
            const to = Number(toIndex);
            if (!Number.isInteger(from) || !Number.isInteger(to)) return;
            if (from < 0 || to < 0 || from >= this.playlist.length || to >= this.playlist.length) return;
            if (from === to) return;

            const [moved] = this.playlist.splice(from, 1);
            this.playlist.splice(to, 0, moved);

            if (this.currentSong && this.currentSong.audio_url) {
                const currentAudio = String(this.currentSong.audio_url);
                const nextIndex = this.playlist.findIndex((song) => String(song.audio_url || '') === currentAudio);
                if (nextIndex >= 0) {
                    this.currentIndex = nextIndex;
                }
            } else {
                this.currentIndex = Math.min(Math.max(this.currentIndex, 0), Math.max(0, this.playlist.length - 1));
            }

            if (this.isShuffle) {
                this.buildShuffleOrder(this.currentIndex);
            }

            this.renderPlaylist();
            this.saveState();
            this.showPlaylistToast('플레이리스트 순서를 변경했습니다.');
        },

        handlePlaylistDragStart(event, index) {
            this.playlistDragIndex = Number(index);
            if (event && event.dataTransfer) {
                event.dataTransfer.effectAllowed = 'move';
                event.dataTransfer.setData('text/plain', String(index));
            }
            if (event && event.currentTarget && event.currentTarget.classList) {
                event.currentTarget.classList.add('opacity-60');
            }
        },

        handlePlaylistDragOver(event, index) {
            if (event) event.preventDefault();
            if (event && event.dataTransfer) {
                event.dataTransfer.dropEffect = 'move';
            }
            this.clearPlaylistDropIndicators();
            if (event && event.currentTarget && event.currentTarget.classList) {
                event.currentTarget.classList.add('ring-1', 'ring-zinc-300/40', 'border-zinc-500/80');
            }
        },

        handlePlaylistDrop(event, index) {
            if (event) event.preventDefault();
            let fromIndex = this.playlistDragIndex;
            if (!Number.isInteger(fromIndex) && event && event.dataTransfer) {
                const raw = event.dataTransfer.getData('text/plain');
                const parsed = Number(raw);
                fromIndex = Number.isInteger(parsed) ? parsed : null;
            }
            const toIndex = Number(index);
            this.handlePlaylistDragEnd(event);
            if (!Number.isInteger(fromIndex) || !Number.isInteger(toIndex)) return;
            this.movePlaylistItem(fromIndex, toIndex);
        },

        handlePlaylistDragEnd(event) {
            if (event && event.currentTarget && event.currentTarget.classList) {
                event.currentTarget.classList.remove('opacity-60');
            }
            this.playlistDragIndex = null;
            this.clearPlaylistDropIndicators();
        },

        bindPlaylistManagerEvents() {
            const select = document.getElementById('savedPlaylistSelect');
            if (!select || select.dataset.bound === '1') return;
            select.dataset.bound = '1';

            const syncSelection = () => {
                const id = Number(select.value || 0);
                this.selectedSavedPlaylistId = Number.isFinite(id) && id > 0 ? id : null;
                const selected = this.savedPlaylists.find((item) => Number(item.id) === Number(this.selectedSavedPlaylistId));
                const nameInput = document.getElementById('playlistNameInput');
                if (nameInput && selected && selected.name) {
                    nameInput.value = String(selected.name);
                }
                this.updateSavedPlaylistActionButtons();
            };

            select.addEventListener('change', syncSelection);
            select.addEventListener('input', syncSelection);
            select.addEventListener('click', syncSelection);
        },

        resolveSelectedSavedPlaylistId() {
            let id = Number(this.selectedSavedPlaylistId || 0);
            if (!Number.isFinite(id) || id <= 0) {
                const select = document.getElementById('savedPlaylistSelect');
                const selected = Number((select && typeof select.value !== 'undefined') ? select.value : 0);
                id = Number.isFinite(selected) && selected > 0 ? selected : 0;
            }
            this.selectedSavedPlaylistId = id > 0 ? id : null;
            return this.selectedSavedPlaylistId;
        },

        updateSavedPlaylistActionButtons() {
            const updateBtn = document.getElementById('updatePlaylistBtn');
            const deleteBtn = document.getElementById('deletePlaylistBtn');
            const loadBtn = document.getElementById('loadPlaylistBtn');
            const shouldDisable = !this.playlistFeatureLoggedIn;
            [updateBtn, deleteBtn, loadBtn].forEach((btn) => {
                if (!btn) return;
                btn.disabled = shouldDisable;
            });
        },

        renderSavedPlaylists() {
            const select = document.getElementById('savedPlaylistSelect');
            if (!select) return;

            const options = ['<option value="">저장 목록</option>'];
            this.savedPlaylists.forEach((playlist) => {
                const id = Number(playlist.id || 0);
                if (id <= 0) return;
                const name = this.escapeHtml(String(playlist.name || `Playlist ${id}`));
                options.push(`<option value="${id}">${name}</option>`);
            });
            select.innerHTML = options.join('');

            if (this.selectedSavedPlaylistId) {
                const exists = this.savedPlaylists.some((item) => Number(item.id) === Number(this.selectedSavedPlaylistId));
                if (exists) {
                    select.value = String(this.selectedSavedPlaylistId);
                } else {
                    this.selectedSavedPlaylistId = null;
                    select.value = '';
                }
            } else {
                select.value = '';
            }

            if (!this.selectedSavedPlaylistId) {
                const first = this.savedPlaylists.find((item) => Number(item && item.id ? item.id : 0) > 0);
                if (first) {
                    this.selectedSavedPlaylistId = Number(first.id);
                    select.value = String(this.selectedSavedPlaylistId);
                }
            }

            this.updateSavedPlaylistActionButtons();
        },

        getPlaylistSongsPayload() {
            return this.playlist.map((song) => ({
                id: song.id ?? song.song_id ?? null,
                song_id: song.song_id ?? song.id ?? null,
                title: song.title || '',
                artist: song.artist || song.user_name || 'OMU Studio',
                audio_url: song.audio_url || '',
                image_url: song.image_url || '',
                video_url: song.video_url || '',
                lyrics: song.lyrics || ''
            }));
        },

        async fetchSavedPlaylists() {
            if (!this.playlistFeatureLoggedIn || this.isLoadingSavedPlaylists) return;
            this.isLoadingSavedPlaylists = true;
            try {
                const res = await fetch(`${this.playlistApiUrl}?action=list`, {
                    credentials: 'same-origin'
                });
                const data = await res.json().catch(() => ({}));
                if (!res.ok || !data.success) {
                    throw new Error(data.error || '플레이리스트 목록을 불러오지 못했습니다.');
                }

                this.savedPlaylists = Array.isArray(data.playlists) ? data.playlists : [];
                if (Object.prototype.hasOwnProperty.call(data, 'can_save')) {
                    this.playlistCanSave = !!data.can_save;
                }
                if (Object.prototype.hasOwnProperty.call(data, 'is_paid')) {
                    this.playlistIsPaidUser = !!data.is_paid;
                }
                this.updatePlaylistSaveButton();
                this.renderSavedPlaylists();
            } catch (err) {
                this.showPlaylistToast((err && err.message) ? err.message : '플레이리스트 목록을 불러오지 못했습니다.');
            } finally {
                this.isLoadingSavedPlaylists = false;
            }
        },

        async loadSelectedSavedPlaylist() {
            const playlistId = this.resolveSelectedSavedPlaylistId();
            if (!playlistId) {
                this.showPlaylistToast('불러올 플레이리스트를 선택해 주세요.');
                return;
            }
            try {
                const res = await fetch(`${this.playlistApiUrl}?action=detail&id=${encodeURIComponent(String(playlistId))}`, {
                    credentials: 'same-origin'
                });
                const data = await res.json().catch(() => ({}));
                if (!res.ok || !data.success || !data.playlist) {
                    throw new Error(data.error || '플레이리스트를 불러오지 못했습니다.');
                }

                const playlist = data.playlist;
                const songs = Array.isArray(playlist.songs) ? playlist.songs : [];
                if (!songs.length) {
                    throw new Error('선택한 플레이리스트에 곡이 없습니다.');
                }

                const nameInput = document.getElementById('playlistNameInput');
                if (nameInput) {
                    nameInput.value = String(playlist.name || '');
                }

                this.setPlaylist(songs, 0);
                this.showPlaylistToast('선택한 플레이리스트를 불러왔습니다.');
            } catch (err) {
                this.showPlaylistToast((err && err.message) ? err.message : '플레이리스트를 불러오지 못했습니다.');
            }
        },

        async updateSelectedSavedPlaylist() {
            const playlistId = this.resolveSelectedSavedPlaylistId();
            if (!playlistId) {
                this.showPlaylistToast('수정할 플레이리스트를 선택해 주세요.');
                return;
            }
            if (!Array.isArray(this.playlist) || this.playlist.length === 0) {
                this.showPlaylistToast('수정할 곡 목록이 없습니다.');
                return;
            }

            const nameInput = document.getElementById('playlistNameInput');
            const name = String(nameInput?.value || '').trim();
            if (name === '') {
                this.showPlaylistToast('제목을 입력해 주세요.');
                return;
            }

            try {
                const res = await fetch(`${this.playlistApiUrl}?action=update`, {
                    method: 'POST',
                    credentials: 'same-origin',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({
                        id: Number(playlistId),
                        name,
                        songs: this.getPlaylistSongsPayload()
                    })
                });
                const data = await res.json().catch(() => ({}));
                if (!res.ok || !data.success) {
                    throw new Error(data.error || '플레이리스트 수정에 실패했습니다.');
                }
                if (Object.prototype.hasOwnProperty.call(data, 'can_save')) {
                    this.playlistCanSave = !!data.can_save;
                }
                if (Object.prototype.hasOwnProperty.call(data, 'is_paid')) {
                    this.playlistIsPaidUser = !!data.is_paid;
                }
                this.updatePlaylistSaveButton();
                await this.fetchSavedPlaylists();
                this.showPlaylistToast('플레이리스트를 수정했습니다.');
            } catch (err) {
                this.showPlaylistToast((err && err.message) ? err.message : '플레이리스트 수정에 실패했습니다.');
            }
        },

        async deleteSelectedSavedPlaylist() {
            const playlistId = this.resolveSelectedSavedPlaylistId();
            if (!playlistId) {
                this.showPlaylistToast('삭제할 플레이리스트를 선택해 주세요.');
                return;
            }
            if (!confirm('선택한 플레이리스트를 삭제할까요?')) {
                return;
            }

            try {
                const res = await fetch(`${this.playlistApiUrl}?action=delete&id=${encodeURIComponent(String(playlistId))}`, {
                    credentials: 'same-origin'
                });
                const data = await res.json().catch(() => ({}));
                if (!res.ok || !data.success) {
                    throw new Error(data.error || '플레이리스트 삭제에 실패했습니다.');
                }
                this.selectedSavedPlaylistId = null;
                this.renderSavedPlaylists();
                await this.fetchSavedPlaylists();
                this.showPlaylistToast('플레이리스트를 삭제했습니다.');
            } catch (err) {
                this.showPlaylistToast((err && err.message) ? err.message : '플레이리스트 삭제에 실패했습니다.');
            }
        },

        saveState() {
            if (this.isClosed) {
                this.persistClosedState();
                return;
            }
            if (!this.currentSong) return;

            const state = {
                closed: false,
                song: this.currentSong,
                currentTime: this.audio.currentTime,
                isPlaying: this.isPlaying,
                volume: this.audio.volume,
                muted: this.audio.muted,
                isMinimized: this.isMinimized,
                playlist: this.playlist,
                currentIndex: this.currentIndex,
                isShuffle: this.isShuffle,
                shuffleOrder: this.shuffleOrder,
                shufflePosition: this.shufflePosition,
                repeatMode: this.repeatMode,
                isPlaylistOpen: this.isPlaylistOpen,
                isLyricsOpen: this.isLyricsOpen
            };
            localStorage.setItem(this.stateKey, JSON.stringify(state));
        },

        restoreState() {
            const saved = localStorage.getItem(this.stateKey);
            if (!saved) return;

            try {
                const state = JSON.parse(saved);
                if (state && state.closed) {
                    this.currentSong = state.song ? this.normalizeSong(state.song) : null;
                    this.playlist = Array.isArray(state.playlist)
                        ? state.playlist.map((song) => this.normalizeSong(song)).filter(Boolean)
                        : [];
                    if (!this.playlist.length && this.currentSong) {
                        this.playlist = [this.currentSong];
                    }

                    const safeIndex = Number.isInteger(state.currentIndex) ? state.currentIndex : 0;
                    this.currentIndex = this.playlist.length > 0
                        ? Math.min(Math.max(safeIndex, 0), this.playlist.length - 1)
                        : 0;

                    if (!this.currentSong && this.playlist.length > 0) {
                        this.currentSong = this.playlist[this.currentIndex] || this.playlist[0] || null;
                    }

                    this.isShuffle = !!state.isShuffle;
                    if (this.isShuffle && this.playlist.length > 0) {
                        const used = new Set();
                        const validOrder = Array.isArray(state.shuffleOrder)
                            ? state.shuffleOrder.filter((idx) => {
                                if (!Number.isInteger(idx) || idx < 0 || idx >= this.playlist.length || used.has(idx)) {
                                    return false;
                                }
                                used.add(idx);
                                return true;
                            })
                            : [];
                        if (validOrder.length === this.playlist.length) {
                            this.shuffleOrder = validOrder;
                            const safePosition = Number.isInteger(state.shufflePosition) ? state.shufflePosition : 0;
                            this.shufflePosition = Math.min(Math.max(safePosition, 0), this.shuffleOrder.length - 1);
                            this.syncShufflePositionByCurrentIndex();
                        } else {
                            this.buildShuffleOrder(this.currentIndex);
                        }
                    } else {
                        this.shuffleOrder = [];
                        this.shufflePosition = 0;
                    }
                    if (['off', 'all', 'one'].includes(state.repeatMode)) {
                        this.repeatMode = state.repeatMode;
                    }
                    this.updateShuffleButton();
                    this.updateRepeatButton();
                    this.applyClosedState();
                    return;
                }
                if (state.song) {
                    this.isClosed = false;
                    this.currentSong = this.normalizeSong(state.song);
                    if (!this.currentSong) return;
                    this.playlist = Array.isArray(state.playlist)
                        ? state.playlist.map((song) => this.normalizeSong(song)).filter(Boolean)
                        : [this.currentSong];
                    if (!this.playlist.length) this.playlist = [this.currentSong];
                    const safeIndex = Number.isInteger(state.currentIndex) ? state.currentIndex : 0;
                    this.currentIndex = Math.min(Math.max(safeIndex, 0), this.playlist.length - 1);
                    this.isShuffle = !!state.isShuffle;
                    if (this.isShuffle) {
                        const used = new Set();
                        const validOrder = Array.isArray(state.shuffleOrder)
                            ? state.shuffleOrder.filter((idx) => {
                                if (!Number.isInteger(idx) || idx < 0 || idx >= this.playlist.length || used.has(idx)) {
                                    return false;
                                }
                                used.add(idx);
                                return true;
                            })
                            : [];
                        if (validOrder.length === this.playlist.length) {
                            this.shuffleOrder = validOrder;
                            const safePosition = Number.isInteger(state.shufflePosition) ? state.shufflePosition : 0;
                            this.shufflePosition = Math.min(Math.max(safePosition, 0), this.shuffleOrder.length - 1);
                            this.syncShufflePositionByCurrentIndex();
                        } else {
                            this.buildShuffleOrder(this.currentIndex);
                        }
                    } else {
                        this.shuffleOrder = [];
                        this.shufflePosition = 0;
                    }
                    if (['off', 'all', 'one'].includes(state.repeatMode)) {
                        this.repeatMode = state.repeatMode;
                    }
                    this.isPlaylistOpen = !!state.isPlaylistOpen;
                    this.updateShuffleButton();
                    this.updateRepeatButton();

                    this.setVideoMode(!!this.currentSong.video_url, this.currentSong, false);
                    this.audio.src = this.currentSong.audio_url;
                    const restoredVolume = (typeof state.volume === 'number' && state.volume >= 0 && state.volume <= 1)
                        ? state.volume
                        : 1;
                    this.audio.volume = restoredVolume;
                    this.audio.muted = !!state.muted;
                    if (!this.audio.muted && this.audio.volume > 0) {
                        this.lastVolume = this.audio.volume;
                    }
                    const volumeSlider = document.getElementById('volumeSlider');
                    if (volumeSlider) {
                        volumeSlider.value = String(this.audio.volume);
                    }
                    this.updateVolumeIcon();

                    // Update UI
                    document.getElementById('playerTitle').textContent = this.currentSong.title || '제목 없음';
                    document.getElementById('playerArtist').textContent = this.currentSong.artist || 'OMU Studio';
                    this.updateAddSongToPlaylistButton();
                    this.updateKakaoExternalBanner();

                    const playlistNameInput = document.getElementById('playlistNameInput');
                    if (playlistNameInput && String(playlistNameInput.value || '').trim() === '') {
                        playlistNameInput.value = `${this.currentSong.title || '제목 없음'} Playlist`;
                    }
                    this.setDisplayImage(this.currentSong.image_url || '/images/omu-logo.png');

                    const lyBtn = document.getElementById('lyricsBtn');
                    const lyContent = document.getElementById('globalLyricsContent');
                    if (this.currentSong.lyrics && String(this.currentSong.lyrics).trim() !== '') {
                        lyContent.textContent = this.currentSong.lyrics;
                        lyBtn.classList.remove('hidden');
                        lyBtn.removeAttribute('disabled');
                    } else {
                        lyContent.textContent = '가사 정보가 없습니다.';
                        lyBtn.classList.add('hidden');
                        lyBtn.setAttribute('disabled', 'disabled');
                    }
                    this.isLyricsOpen = !!state.isLyricsOpen && !(lyBtn.classList.contains('hidden'));
                    document.getElementById('globalLyricsPanel').classList.toggle('hidden', !this.isLyricsOpen);
                    this.updateLyricsButton();

                    // Restore minimized state
                    if (state.isMinimized) {
                        this.toggleMinimize();
                    }

                    const playlistPanel = document.getElementById('playerPlaylistPanel');
                    const playlistBtn = document.getElementById('playlistBtn');
                    if (playlistPanel && playlistBtn) {
                        playlistPanel.classList.toggle('hidden', !this.isPlaylistOpen);
                        playlistBtn.classList.toggle('text-purple-400', this.isPlaylistOpen);
                    }
                    this.renderPlaylist();

                    // Wait for audio to be ready then seek
                    this.audio.addEventListener('loadedmetadata', () => {
                        this.audio.currentTime = state.currentTime || 0;
                        if (state.isPlaying && this.claimPlaybackLock()) {
                            this.audio.play().catch(() => {
                                // Autoplay blocked, user needs to interact
                                this.isPlaying = false;
                                this.stopVideoSyncLoop();
                                this.updatePlayButton();
                            });
                            this.isPlaying = true;
                            this.startVideoSyncLoop();
                            this.syncVideoToAudio(true);
                            this.broadcastSync('play');
                        } else {
                            this.stopVideoSyncLoop();
                        }
                        this.updatePlayButton();
                    }, { once: true });

                    this.show();
                }
            } catch (e) {
                console.error('Failed to restore player state:', e);
            }
        },

        showPlaylistToast(message) {
            const safeMessage = String(message || '').trim();
            if (!safeMessage) return;

            const existing = document.getElementById('globalPlaylistToast');
            if (existing) existing.remove();
            if (this.playlistToastTimer) {
                clearTimeout(this.playlistToastTimer);
                this.playlistToastTimer = null;
            }

            const toast = document.createElement('div');
            toast.id = 'globalPlaylistToast';
            toast.className = 'fixed left-1/2 bottom-24 z-[210] -translate-x-1/2 px-4 py-2 rounded-full bg-zinc-900/95 border border-zinc-700 text-sm text-white shadow-xl opacity-0 transition-opacity duration-200';
            toast.textContent = safeMessage;
            document.body.appendChild(toast);

            requestAnimationFrame(() => {
                toast.classList.remove('opacity-0');
                toast.classList.add('opacity-100');
            });

            this.playlistToastTimer = setTimeout(() => {
                toast.classList.remove('opacity-100');
                toast.classList.add('opacity-0');
                setTimeout(() => toast.remove(), 220);
            }, 1600);
        },

        updateAddSongToPlaylistButton() {
            const addBtn = document.getElementById('addSongToPlaylistBtn');
            const kakaoBtn = document.getElementById('kakaoShareBtn');
            if (!addBtn) return;

            const hasCurrentSong = !!this.currentSong && !!String(this.currentSong.audio_url || '').trim();
            addBtn.disabled = !hasCurrentSong;
            addBtn.classList.toggle('opacity-40', !hasCurrentSong);
            addBtn.classList.toggle('cursor-not-allowed', !hasCurrentSong);
            if (kakaoBtn) {
                kakaoBtn.disabled = !hasCurrentSong;
                kakaoBtn.classList.toggle('opacity-40', !hasCurrentSong);
                kakaoBtn.classList.toggle('cursor-not-allowed', !hasCurrentSong);
            }
        },

        updatePlaylistSaveButton() {
            const saveBtn = document.getElementById('savePlaylistBtn');
            if (!saveBtn) return;

            if (!this.playlistFeatureLoggedIn) {
                saveBtn.classList.add('hidden');
                return;
            }
            saveBtn.classList.remove('hidden');

            if (this.playlistCanSave) {
                saveBtn.textContent = this.playlistIsPaidUser ? '저장' : '무료 1회';
                saveBtn.title = this.playlistIsPaidUser
                    ? '현재 플레이리스트 저장'
                    : '무료 플랜은 플레이리스트 1개까지 저장할 수 있어요.';
                saveBtn.classList.remove('text-amber-300', 'border-amber-400/40', 'hover:bg-amber-500/10');
                saveBtn.classList.add('text-emerald-300', 'border-emerald-400/40', 'hover:bg-emerald-500/10');
            } else {
                saveBtn.textContent = '업그레이드';
                saveBtn.title = '무료 플랜 저장 한도에 도달했습니다. 업그레이드 후 추가 저장할 수 있어요.';
                saveBtn.classList.remove('text-emerald-300', 'border-emerald-400/40', 'hover:bg-emerald-500/10');
                saveBtn.classList.add('text-amber-300', 'border-amber-400/40', 'hover:bg-amber-500/10');
            }
        },

        async saveCurrentPlaylist() {
            if (!this.playlistFeatureLoggedIn) {
                this.showPlaylistToast('로그인 후 이용할 수 있어요.');
                return;
            }
            if (!this.playlistCanSave) {
                this.showPlaylistToast('무료 한도 도달: 업그레이드 페이지로 이동합니다.');
                setTimeout(() => {
                    if (window.location.pathname !== '/studio/pricing.php') {
                        window.location.href = '/studio/pricing.php';
                    }
                }, 320);
                return;
            }
            if (!Array.isArray(this.playlist) || this.playlist.length === 0) {
                this.showPlaylistToast('저장할 곡이 없습니다.');
                return;
            }

            const playlistNameInput = document.getElementById('playlistNameInput');
            const trimmedName = String(playlistNameInput?.value || '').trim();
            if (trimmedName === '') {
                this.showPlaylistToast('이름을 입력해 주세요.');
                return;
            }

            const songs = this.playlist.map((song) => ({
                id: song.id ?? song.song_id ?? null,
                song_id: song.song_id ?? song.id ?? null,
                title: song.title || '',
                artist: song.artist || song.user_name || 'OMU Studio',
                audio_url: song.audio_url || '',
                image_url: song.image_url || '',
                video_url: song.video_url || '',
                lyrics: song.lyrics || ''
            }));

            try {
                const res = await fetch(`${this.playlistApiUrl}?action=create`, {
                    method: 'POST',
                    credentials: 'same-origin',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({
                        name: trimmedName,
                        songs
                    })
                });
                const data = await res.json().catch(() => ({}));
                if (!res.ok || !data.success) {
                    throw new Error(data.error || '플레이리스트 저장에 실패했습니다.');
                }
                if (Object.prototype.hasOwnProperty.call(data, 'can_save')) {
                    this.playlistCanSave = !!data.can_save;
                }
                if (Object.prototype.hasOwnProperty.call(data, 'is_paid')) {
                    this.playlistIsPaidUser = !!data.is_paid;
                }
                this.updatePlaylistSaveButton();
                if (data.playlist && data.playlist.id) {
                    this.selectedSavedPlaylistId = Number(data.playlist.id);
                }
                await this.fetchSavedPlaylists();
                this.showPlaylistToast('플레이리스트를 저장했습니다.');
                if (playlistNameInput) {
                    playlistNameInput.value = trimmedName;
                }
            } catch (err) {
                this.showPlaylistToast((err && err.message) ? err.message : '플레이리스트 저장에 실패했습니다.');
            }
        },

        addCurrentSongToPlaylist() {
            if (!this.currentSong) {
                this.showPlaylistToast('현재 재생 중인 곡이 없습니다.');
                return;
            }
            this.addToPlaylist(this.currentSong, { notify: true });
        },

        // Add song to playlist
        addToPlaylist(song, options = {}) {
            const normalizedSong = this.normalizeSong(song);
            if (!normalizedSong) return;
            const exists = this.playlist.some(item => item.audio_url === normalizedSong.audio_url);
            if (!exists) this.playlist.push(normalizedSong);
            if (this.isShuffle && !exists) {
                this.buildShuffleOrder(this.currentIndex);
            }
            this.renderPlaylist();
            this.saveState();

            if (options.notify !== false) {
                this.showPlaylistToast(exists ? '이미 플레이리스트에 담겨 있어요.' : '플레이리스트에 담았어요.');
            }

            return !exists;
        },

        // Set entire playlist
        setPlaylist(songs, startIndex = 0) {
            this.playlist = Array.isArray(songs)
                ? songs.map((song) => this.normalizeSong(song)).filter(Boolean)
                : [];
            if (!this.playlist.length) {
                this.shuffleOrder = [];
                this.shufflePosition = 0;
                this.renderPlaylist();
                return;
            }
            this.currentIndex = Math.min(Math.max(startIndex, 0), this.playlist.length - 1);
            if (this.isShuffle) {
                this.buildShuffleOrder(this.currentIndex);
            } else {
                this.shuffleOrder = [];
                this.shufflePosition = 0;
            }
            this.renderPlaylist();
            if (this.playlist.length > 0) {
                this.play(this.playlist[this.currentIndex]);
            }
        }
    };

    // Initialize on DOM ready
    document.addEventListener('DOMContentLoaded', () => {
        globalPlayer.init();
    });
    window.globalPlayer = globalPlayer;

    // Global function to play a song from anywhere
    function playSong(song) {
        globalPlayer.play(song);
    }
    window.playSong = playSong;

    // === MusicTaskManager Integration ===
</script>
<script>
/**
 * OMU Music Task Manager
 * Handles background polling and notifications across all pages
 */

const MusicTaskManager = {
    STORAGE_KEY: 'omu_pending_tasks',
    POLL_INTERVAL: 4000,
    callbacks: [],

    init() {
        // Request notification permission on first interaction if supported
        if ("Notification" in window && Notification.permission === "default") {
            document.addEventListener('click', () => {
                Notification.requestPermission();
            }, { once: true });
        }

        // Start checking for existing tasks
        this.run();
    },

    register(taskId, title, prompt, style) {
        const tasks = this.getTasks();
        tasks.push({
            taskId,
            title,
            prompt,
            style,
            startTime: Date.now()
        });
        localStorage.setItem(this.STORAGE_KEY, JSON.stringify(tasks));

        console.log(`[MusicTask] Registered task: ${taskId}`);
        if (!this.isPolling) {
            this.run();
        }
    },

    getTasks() {
        const stored = localStorage.getItem(this.STORAGE_KEY);
        return stored ? JSON.parse(stored) : [];
    },

    removeTask(taskId) {
        const tasks = this.getTasks().filter(t => t.taskId !== taskId);
        localStorage.setItem(this.STORAGE_KEY, JSON.stringify(tasks));
    },

    onComplete(callback) {
        this.callbacks.push(callback);
    },

    async run() {
        const tasks = this.getTasks();
        if (tasks.length === 0) {
            this.isPolling = false;
            return;
        }

        this.isPolling = true;

        for (const task of tasks) {
            await this.checkStatus(task);
        }

        // Continue polling if tasks remain
        if (this.getTasks().length > 0) {
            setTimeout(() => this.run(), this.POLL_INTERVAL);
        } else {
            this.isPolling = false;
        }
    },

    async checkStatus(task) {
        // Timeout check: 10 minutes
        if (Date.now() - task.startTime > 600000) {
            console.log(`[MusicTask] Task ${task.taskId} timed out.`);
            this.removeTask(task.taskId);
            this.notify('노래 생성 시간 초과 (10분). 나중에 다시 확인해주세요.', true);
            // Trigger callbacks with failed status so UI knows to stop
            this.callbacks.forEach(cb => cb({ status: 'failed', error: '시간 초과 (10분)' }));
            return;
        }

        try {
            const url = `/api/check_status.php?taskId=${task.taskId}&prompt=${encodeURIComponent(task.prompt || '')}&style=${encodeURIComponent(task.style || '')}`;
            const res = await fetch(url);

            if (!res.ok) {
                const errorData = await res.json().catch(() => ({}));
                console.error(`[MusicTask] API Error for ${task.taskId}:`, errorData);
                // If it's a permanent error (like 400 with a message), we should stop
                if (res.status === 400) {
                    this.removeTask(task.taskId);
                    this.notify('생성 중 오류 발생: ' + (errorData.error || '잠시 후 다시 시도해주세요.'), true);
                    this.callbacks.forEach(cb => cb({ status: 'failed', error: errorData.error }));
                }
                return;
            }

            const data = await res.json();

            if (data.status === 'complete') {
                console.log(`[MusicTask] Task ${task.taskId} completed!`);
                this.removeTask(task.taskId);
                this.notify(data.title || task.title || '노래 생성 완료');

                // Trigger callbacks for active page UI
                this.callbacks.forEach(cb => cb(data));

                // Refresh persistent notifications if system exists
                if (typeof refreshNotifications === 'function') {
                    refreshNotifications();
                }
            } else if (data.status === 'failed') {
                console.error(`[MusicTask] Task ${task.taskId} failed: ${data.error}`);
                this.removeTask(task.taskId);
                this.notify('노래 생성 실패: ' + (data.error || '알 수 없는 오류'), true);
                this.callbacks.forEach(cb => cb(data));
            }
        } catch (err) {
            console.error(`[MusicTask] Connection error for ${task.taskId}`, err);
        }
    },

    notify(message, isError = false) {
        // 1. Browser Notification
        if ("Notification" in window && Notification.permission === "granted") {
            new Notification(isError ? "OMU 에러" : "OMU 소식", {
                body: message,
                icon: '/favicon.ico'
            });
        }

        // 2. Simple Toast (If available or just alert)
        console.log(`[MusicTask Notification] ${message}`);

        // Optional: Dispatch custom event for global UI listeners
        window.dispatchEvent(new CustomEvent('omu-music-complete', {
            detail: { message, isError }
        }));
    }
};

// Initialize manager
MusicTaskManager.init();
</script>
<script>
    function isStudioRoute() {
        return /^\/studio(\/|$)/.test(window.location.pathname || '');
    }

    const OMU_PENDING_TASK_NOTICE_KEY = 'omu_pending_task_notice_v1';

    function sanitizeGlobalTaskNoticeData(data = {}) {
        const rawStatus = String(data?.status || '').toLowerCase();
        const status = rawStatus === 'failed' ? 'failed' : 'complete';
        const songs = Array.isArray(data?.songs)
            ? data.songs.slice(0, 8).map((song) => {
                const source = (song && typeof song === 'object') ? song : {};
                const idValue = source.id ?? source.song_id ?? null;
                return {
                    id: idValue !== null && idValue !== undefined && String(idValue).trim() !== '' ? String(idValue) : null,
                    song_id: idValue !== null && idValue !== undefined && String(idValue).trim() !== '' ? String(idValue) : null,
                    title: String(source.title || '').trim().slice(0, 180),
                    audio_url: String(source.audio_url || source.stream_url || '').trim(),
                    stream_url: String(source.stream_url || source.audio_url || '').trim(),
                    image_url: String(source.image_url || '').trim(),
                    lyrics: String(source.lyrics || '').trim().slice(0, 8000),
                    duration: Number(source.duration || 0) || 0,
                    style: String(source.style || '').trim().slice(0, 180),
                    download_url: String(source.download_url || '').trim()
                };
            }).filter((song) => song.title !== '' || song.audio_url !== '' || song.download_url !== '')
            : [];
        const fallbackTitle = songs.length > 0 ? String(songs[0].title || '').trim() : '';
        const title = String(data?.title || fallbackTitle || '').trim().slice(0, 180);
        const error = String(data?.error || '').trim().slice(0, 400);
        const storedAt = Number(data?.stored_at || data?.storedAt || 0);
        const idValue = data?.id ?? data?.song_id ?? null;
        return {
            status,
            title,
            error,
            songs,
            audio_url: String(data?.audio_url || data?.stream_url || '').trim(),
            stream_url: String(data?.stream_url || data?.audio_url || '').trim(),
            image_url: String(data?.image_url || '').trim(),
            lyrics: String(data?.lyrics || '').trim().slice(0, 8000),
            duration: Number(data?.duration || 0) || 0,
            download_url: String(data?.download_url || '').trim(),
            id: idValue !== null && idValue !== undefined && String(idValue).trim() !== '' ? String(idValue) : null,
            song_id: idValue !== null && idValue !== undefined && String(idValue).trim() !== '' ? String(idValue) : null,
            stored_at: Number.isFinite(storedAt) && storedAt > 0 ? storedAt : Date.now()
        };
    }

    function persistGlobalTaskNotice(data = {}) {
        try {
            const sanitized = sanitizeGlobalTaskNoticeData(data);
            if (sanitized.status !== 'complete') {
                return;
            }
            window.localStorage.setItem(OMU_PENDING_TASK_NOTICE_KEY, JSON.stringify(sanitized));
        } catch (e) {
            // Ignore storage failures (private mode, quota, etc.)
        }
    }

    function readPersistedGlobalTaskNotice() {
        try {
            const raw = window.localStorage.getItem(OMU_PENDING_TASK_NOTICE_KEY);
            if (!raw) return null;
            const parsed = JSON.parse(raw);
            if (!parsed || typeof parsed !== 'object') return null;
            return sanitizeGlobalTaskNoticeData(parsed);
        } catch (e) {
            return null;
        }
    }

    function clearPersistedGlobalTaskNotice() {
        try {
            window.localStorage.removeItem(OMU_PENDING_TASK_NOTICE_KEY);
        } catch (e) {
            // Ignore storage failures
        }
    }

    function canRenderCreationResultModal() {
        return typeof showResult === 'function' && !!document.getElementById('resultModal');
    }

    function showGlobalTaskNotice(data = {}, options = {}) {
        const persist = options.persist !== false;
        const existing = document.getElementById('globalTaskNoticeModal');
        if (existing) existing.remove();

        if (persist) {
            persistGlobalTaskNotice(data);
        }

        const isError = String(data?.status || '').toLowerCase() === 'failed';
        const title = isError
            ? '노래 생성에 문제가 발생했어요'
            : (data?.title || '노래 생성이 완료되었어요');
        const message = isError
            ? (data?.error || '잠시 후 다시 시도해 주세요.')
            : '메세지함과 라이브러리에서 결과를 바로 확인할 수 있어요.';

        const wrap = document.createElement('div');
        wrap.id = 'globalTaskNoticeModal';
        wrap.className = 'fixed inset-0 z-[220]';
        wrap.innerHTML = `
            <div class="absolute inset-0 bg-black/65 backdrop-blur-sm"></div>
            <div class="relative min-h-screen flex items-center justify-center p-4">
                <div class="w-full max-w-sm rounded-2xl border ${isError ? 'border-red-500/40' : 'border-purple-500/40'} bg-zinc-900/95 shadow-2xl p-5">
                    <div class="flex items-start gap-3">
                        <div class="w-10 h-10 rounded-xl flex items-center justify-center ${isError ? 'bg-red-500/20 text-red-300' : 'bg-purple-500/20 text-purple-200'}">
                            ${isError
                ? '<svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>'
                : '<svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>'}
                        </div>
                        <div class="min-w-0 flex-1">
                            <p class="text-sm font-bold text-white leading-snug">${String(title).replace(/</g, '&lt;').replace(/>/g, '&gt;')}</p>
                            <p class="text-xs text-zinc-400 mt-1.5 leading-relaxed">${String(message).replace(/</g, '&lt;').replace(/>/g, '&gt;')}</p>
                        </div>
                    </div>
                    <div class="mt-4 flex items-center justify-end gap-2">
                        <button type="button" data-action="open-notif" class="px-3 py-1.5 rounded-lg bg-zinc-800 hover:bg-zinc-700 text-zinc-200 text-xs font-semibold transition">메세지함</button>
                        <a href="/studio/library.php" data-action="open-library" class="px-3 py-1.5 rounded-lg bg-purple-600 hover:bg-purple-500 text-white text-xs font-semibold transition">라이브러리</a>
                        <button type="button" data-action="close" class="px-3 py-1.5 rounded-lg bg-zinc-800 hover:bg-zinc-700 text-zinc-300 text-xs font-semibold transition">닫기</button>
                    </div>
                </div>
            </div>
        `;

        document.body.appendChild(wrap);

        const close = (acknowledged = false) => {
            if (acknowledged) {
                clearPersistedGlobalTaskNotice();
            }
            const modal = document.getElementById('globalTaskNoticeModal');
            if (modal) modal.remove();
        };

        wrap.querySelector('[data-action="close"]')?.addEventListener('click', () => close(true));
        wrap.querySelector('[data-action="open-notif"]')?.addEventListener('click', (event) => {
            if (event) event.preventDefault();
            if (typeof toggleNotificationBox === 'function') {
                toggleNotificationBox();
            }
        });
        wrap.querySelector('[data-action="open-library"]')?.addEventListener('click', () => {
            // Keep pending state so the modal keeps appearing until user explicitly acknowledges.
        });
    }

    function restorePersistedGlobalTaskNotice() {
        const pending = readPersistedGlobalTaskNotice();
        if (!pending) return;
        if (typeof restorePendingResultModal === 'function') {
            try {
                const restoredByCreation = !!restorePendingResultModal();
                if (restoredByCreation) {
                    return;
                }
            } catch (err) {
                console.error('restorePendingResultModal callback error:', err);
            }
        }
        if (pending.status === 'complete' && canRenderCreationResultModal()) {
            try {
                showResult(pending);
                return;
            } catch (err) {
                console.error('restore showResult callback error:', err);
            }
        }
        showGlobalTaskNotice(pending, { persist: false });
    }

    // Listen for MusicTaskManager completion to hide loading modal if present
    if (typeof MusicTaskManager !== 'undefined') {
        MusicTaskManager.onComplete((data) => {
            const normalizedData = sanitizeGlobalTaskNoticeData(data || {});
            if (normalizedData.status === 'complete') {
                persistGlobalTaskNotice(normalizedData);
            }
            const lm = document.getElementById('loadingModal');
            if (lm) lm.classList.add('hidden');
            const gb = document.getElementById('generateBtn');
            if (gb) gb.disabled = false;

            // If on the studio page and showResult exists, call it
            let handledByPageModal = false;
            if (canRenderCreationResultModal()) {
                try {
                    showResult(normalizedData);
                    handledByPageModal = true;
                } catch (err) {
                    console.error('showResult callback error:', err);
                }
            }

            // Fallback: if page-specific result modal didn't show, always show global notice modal.
            setTimeout(() => {
                const resultModal = document.getElementById('resultModal');
                const pageModalVisible = !!(resultModal && !resultModal.classList.contains('hidden'));
                if (!handledByPageModal || !pageModalVisible) {
                    showGlobalTaskNotice(normalizedData);
                }
            }, 180);
        });
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', restorePersistedGlobalTaskNotice, { once: true });
    } else {
        restorePersistedGlobalTaskNotice();
    }

    // Request notification permission on first visit
    if ('Notification' in window && Notification.permission === 'default') {
        // Will ask when user first generates
        document.addEventListener('click', function requestNotifPerm() {
            if (Notification.permission === 'default') {
                Notification.requestPermission();
            }
            document.removeEventListener('click', requestNotifPerm);
        }, { once: true });
    }
</script>

<style>
    #volumeSlider::-webkit-slider-thumb {
        -webkit-appearance: none;
        width: 10px;
        height: 10px;
        border-radius: 9999px;
        background: #34d399;
        border: 0;
    }

    #volumeSlider::-moz-range-thumb {
        width: 10px;
        height: 10px;
        border-radius: 9999px;
        background: #34d399;
        border: 0;
    }

    /* Slow spin animation for CD */
    @keyframes spin-slow {
        from {
            transform: rotate(0deg);
        }

        to {
            transform: rotate(360deg);
        }
    }

    .animate-spin-slow {
        animation: spin-slow 8s linear infinite;
        animation-play-state: paused;
    }
</style>
    ﻿
