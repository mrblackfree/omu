let loadingAutoCloseTimer = null;
        let loadingCountdownTimer = null;

        function showLoadingModal() {
            const modal = document.getElementById('loadingModal');
            const countdownEl = document.getElementById('loadingCountdown');
            if (!modal) return;

            modal.classList.remove('hidden');
            if (loadingAutoCloseTimer) clearTimeout(loadingAutoCloseTimer);
            if (loadingCountdownTimer) clearInterval(loadingCountdownTimer);

            let remaining = 3;
            if (countdownEl) countdownEl.textContent = String(remaining);

            loadingCountdownTimer = setInterval(() => {
                remaining -= 1;
                if (countdownEl) countdownEl.textContent = String(Math.max(remaining, 0));
                if (remaining <= 0 && loadingCountdownTimer) {
                    clearInterval(loadingCountdownTimer);
                    loadingCountdownTimer = null;
                }
            }, 1000);

            loadingAutoCloseTimer = setTimeout(() => {
                closeLoadingModal();
            }, 3000);
        }

        function closeLoadingModal() {
            const modal = document.getElementById('loadingModal');
            if (modal) modal.classList.add('hidden');
            if (loadingAutoCloseTimer) {
                clearTimeout(loadingAutoCloseTimer);
                loadingAutoCloseTimer = null;
            }
            if (loadingCountdownTimer) {
                clearInterval(loadingCountdownTimer);
                loadingCountdownTimer = null;
            }
        }
        function closeResultModal() {
            document.getElementById('resultModal')?.classList.add('hidden');
        }
        function closeErrorModal() { document.getElementById('errorModal')?.classList.add('hidden'); }

        function resetForm() {
            const nameInput = document.getElementById('nameInput');
            const addPrompt = document.getElementById('additionalPromptInput');
            if (nameInput) nameInput.value = '';
            if (addPrompt) addPrompt.value = '';
            if (nameInput) nameInput.focus();
        }

        function openLyricsInfoModal(song) {
            if (!song) return;

            document.getElementById('lyricsInfoModal')?.classList.remove('hidden');
            document.getElementById('lyricsInfoTitle').textContent = song.title || '제목 없음';
            document.getElementById('lyricsInfoStyle').textContent = song.style || 'Korean Ballad';
            document.getElementById('lyricsInfoDate').textContent = formatTimeAgo(song.created_at);
            document.getElementById('lyricsInfoText').textContent = song.lyrics || '가사가 없습니다.';

            const imgEl = document.getElementById('lyricsInfoImage');
            const phEl = document.getElementById('lyricsInfoPlaceholder');
            if (song.image_url) {
                imgEl.src = song.image_url;
                imgEl.classList.remove('hidden');
                phEl.classList.add('hidden');
            } else {
                imgEl.classList.add('hidden');
                phEl.classList.remove('hidden');
            }

            const downloadBtn = document.getElementById('lyricsInfoDownloadBtn');
            if (downloadBtn) {
                downloadBtn.href = resolveDownloadUrlForModal(song);
                downloadBtn.setAttribute('download', buildDownloadFilename(song));
            }

            const pBtn = document.getElementById('lyricsInfoPlayBtn');
            const newBtn = pBtn.cloneNode(true);
            pBtn.parentNode.replaceChild(newBtn, pBtn);
            newBtn.onclick = () => {
                closeLyricsInfoModal();
                if (typeof studioPlayPanelSong === 'function') {
                    studioPlayPanelSong({
                        ...song,
                        download_url: resolveDownloadUrlForModal(song)
                    });
                } else if (typeof globalPlayer !== 'undefined' && globalPlayer && typeof globalPlayer.play === 'function') {
                    globalPlayer.play({
                        ...song,
                        audio_url: song.audio_url || song.stream_url || '',
                        download_url: resolveDownloadUrlForModal(song),
                        artist: song.artist || 'OMU Studio'
                    });
                }
            };
        }

        function closeLyricsInfoModal() {
            document.getElementById('lyricsInfoModal')?.classList.add('hidden');
        }
    
