async function loadRecentSongs() {
            try {
                const res = await fetch('/api/songs.php?action=list');
                const data = await res.json();
                if (!data.success) return;

                const rightPanelCredits = document.getElementById('rightPanelCredits');
                const sidebarCredits = document.getElementById('sidebarCredits');
                if (rightPanelCredits) rightPanelCredits.textContent = data.credits || 0;
                if (sidebarCredits) sidebarCredits.textContent = data.credits || 0;

                const container = document.getElementById('recentSongs');
                if (container && data.songs && data.songs.length > 0) {
                    const recentThree = data.songs.slice(0, 3);
                    container.innerHTML = recentThree.map(song => {
                        const safeSong = {
                            title: song.title,
                            style: song.style || 'Korean Ballad',
                            created_at: song.created_at,
                            lyrics: song.lyrics,
                            image_url: song.image_url,
                            audio_url: song.audio_url || song.stream_url
                        };
                        return `
                    <div class="flex items-center gap-3 p-2 rounded-lg hover:bg-zinc-700/30 transition cursor-pointer" onclick='studioPlayPanelSong(${JSON.stringify(safeSong).replace(/'/g, "&#39;")})'>
                        <div class="w-10 h-10 rounded-lg bg-zinc-800 flex-shrink-0 flex items-center justify-center overflow-hidden">
                            ${song.image_url ? `<img src="${song.image_url}" alt="" class="w-full h-full object-cover">` : `<span class="text-sm">&#127925;</span>`}
                        </div>
                        <div class="flex-1 min-w-0">
                            <p class="text-sm font-medium truncate">${escapeHtml(song.title)}</p>
                            <p class="text-xs text-zinc-500">${formatTimeAgo(song.created_at)}</p>
                        </div>
                    </div>
                `;
                    }).join('');
                }
            } catch (err) {
                console.error('Failed to load recent songs:', err);
            }
        }

        function escapeHtml(text) {
            const div = document.createElement('div');
            div.textContent = text || '';
            return div.innerHTML;
        }

        function formatTimeAgo(dateStr) {
            const date = new Date(dateStr);
            const now = new Date();
            const diff = Math.floor((now - date) / 1000);
            if (diff < 60) return '방금 전';
            if (diff < 3600) return `${Math.floor(diff / 60)}분 전`;
            if (diff < 86400) return `${Math.floor(diff / 3600)}시간 전`;
            if (diff < 604800) return `${Math.floor(diff / 86400)}일 전`;
            return date.toLocaleDateString('ko-KR');
        }

        function normalizeResultSongs(statusData) {
            if (Array.isArray(statusData?.songs) && statusData.songs.length > 0) {
                return statusData.songs.map(song => ({
                    title: song.title || statusData.title || '생성된 노래',
                    audio_url: song.audio_url || song.stream_url || '',
                    stream_url: song.stream_url || song.audio_url || '',
                    image_url: song.image_url || statusData.image_url || '',
                    lyrics: song.lyrics || statusData.lyrics || '',
                    duration: song.duration || statusData.duration || 0,
                    style: song.style || statusData.style || 'Korean Ballad'
                }));
            }

            return [{
                title: statusData.title || '생성된 노래',
                audio_url: statusData.audio_url || statusData.stream_url || '',
                stream_url: statusData.stream_url || statusData.audio_url || '',
                image_url: statusData.image_url || '',
                lyrics: statusData.lyrics || '',
                duration: statusData.duration || 0,
                style: statusData.style || 'Korean Ballad'
            }];
        }

        let resultSongsCache = [];
        let resultActiveIndex = 0;

        function renderResultSongTabs(songs) {
            const tabs = document.getElementById('resultSongTabs');
            if (!tabs) return;

            if (!Array.isArray(songs) || songs.length <= 1) {
                tabs.classList.add('hidden');
                tabs.innerHTML = '';
                return;
            }

            tabs.classList.remove('hidden');
            tabs.innerHTML = songs.map((song, index) => {
                const isActive = index === resultActiveIndex;
                return `
                    <button type="button"
                        data-song-index="${index}"
                        class="result-song-tab px-3 py-2 rounded-xl text-sm font-semibold border transition ${isActive ? 'bg-purple-600/20 border-purple-500/60 text-white' : 'bg-zinc-800/70 border-zinc-700/70 text-zinc-300 hover:border-purple-500/40 hover:text-white'}">
                        ${escapeHtml(song.title || `노래 ${index + 1}`)}
                    </button>
                `;
            }).join('');

            tabs.querySelectorAll('.result-song-tab').forEach(btn => {
                btn.addEventListener('click', () => {
                    const nextIndex = Number(btn.dataset.songIndex || 0);
                    applyResultSong(nextIndex);
                });
            });
        }

        function updateResultCategoryChips(song) {
            const categoryWrap = document.getElementById('resultCategory');
            if (!categoryWrap) return;

            const selectedCategory = document.getElementById('selectedCategoryName')?.textContent?.trim() || '';
            const style = String(song?.style || '').trim();
            const styleParts = style
                ? style.split(',').map(part => part.trim()).filter(Boolean).slice(0, 3)
                : [];

            const chips = [];
            if (selectedCategory && selectedCategory !== '카테고리를 선택해주세요') {
                chips.push(`<span class="px-2.5 py-1 rounded-full text-xs font-semibold bg-purple-500/15 border border-purple-500/30 text-purple-200">${escapeHtml(selectedCategory)}</span>`);
            }
            styleParts.forEach(part => {
                chips.push(`<span class="px-2.5 py-1 rounded-full text-xs font-semibold bg-pink-500/12 border border-pink-400/30 text-pink-200">${escapeHtml(part)}</span>`);
            });

            categoryWrap.innerHTML = chips.join('');
        }

        function buildDownloadFilename(song) {
            const baseTitle = String(song?.title || 'omu-song')
                .replace(/[\\/:*?"<>|]+/g, ' ')
                .trim();
            return `${baseTitle || 'omu-song'}.mp3`;
        }

        function resolveDownloadUrlForModal(song) {
            if (typeof globalPlayer !== 'undefined' && typeof globalPlayer.resolveDownloadUrl === 'function') {
                const resolvedByPlayer = globalPlayer.resolveDownloadUrl(song);
                if (resolvedByPlayer && String(resolvedByPlayer).trim() !== '') {
                    return resolvedByPlayer;
                }
            }
            const id = song?.id ?? song?.song_id ?? null;
            if (id !== null && id !== undefined && String(id).trim() !== '') {
                return `/api/songs.php?action=download&id=${encodeURIComponent(String(id))}`;
            }
            return song?.download_url || song?.audio_url || song?.stream_url || '#';
        }

        function applyResultSong(index) {
            if (!Array.isArray(resultSongsCache) || resultSongsCache.length === 0) return;
            const safeIndex = Math.max(0, Math.min(index, resultSongsCache.length - 1));
            resultActiveIndex = safeIndex;
            const song = resultSongsCache[safeIndex];

            const resultTitle = document.getElementById('resultTitle');
            const resultDownload = document.getElementById('resultDownload');
            const resultLyrics = document.getElementById('resultLyrics');
            const lyricsContainer = document.getElementById('lyricsContainer');
            const resultImage = document.getElementById('resultImage');
            const resultPlaceholder = document.getElementById('resultPlaceholder');

            if (resultTitle) resultTitle.textContent = song.title || '노래 생성 완료';
            if (resultDownload) {
                resultDownload.href = resolveDownloadUrlForModal(song);
                resultDownload.setAttribute('download', buildDownloadFilename(song));
            }

            if (lyricsContainer && resultLyrics) {
                if (song.lyrics && String(song.lyrics).trim()) {
                    resultLyrics.textContent = song.lyrics;
                    lyricsContainer.classList.remove('hidden');
                } else {
                    lyricsContainer.classList.add('hidden');
                }
            }

            if (resultImage && resultPlaceholder) {
                if (song.image_url) {
                    resultImage.src = song.image_url;
                    resultImage.classList.remove('hidden');
                    resultPlaceholder.classList.add('hidden');
                } else {
                    resultImage.classList.add('hidden');
                    resultPlaceholder.classList.remove('hidden');
                }
            }

            updateResultCategoryChips(song);
            renderResultSongTabs(resultSongsCache);
        }

        
