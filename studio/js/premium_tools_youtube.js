(function () {
    if (window.__omuPremiumToolsYoutubeLoaded) {
        return;
    }
    window.__omuPremiumToolsYoutubeLoaded = true;

    const STORAGE_KEY = 'omu_premium_youtube_credentials_v2';

    function parseTagList(raw) {
        const source = Array.isArray(raw) ? raw : String(raw || '').split(/[,\n#]+/g);
        const out = [];
        const seen = new Set();
        for (const item of source) {
            const value = String(item || '').trim();
            if (!value) {
                continue;
            }
            const normalized = value.replace(/\s+/g, ' ').slice(0, 30);
            const key = normalized.toLowerCase();
            if (seen.has(key)) {
                continue;
            }
            seen.add(key);
            out.push(normalized);
            if (out.length >= 20) {
                break;
            }
        }
        return out;
    }

    function ready(fn) {
        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', fn);
            return;
        }
        fn();
    }

    ready(() => {
        const tools = window.omuPremiumTools;
        if (!tools) {
            return;
        }

        const { $, E, req, post, hold, toast, API, ensurePremiumAction, applyPremiumGate } = tools;
        const apiKeyInput = $('ytApiKey');
        const songSelect = $('ytSong');
        const refreshBtn = $('ytRefreshVideos');
        const generateBtn = $('ytGenerateMeta');
        const titleInput = $('ytTitle');
        const descInput = $('ytDescription');
        const tagsInput = $('ytTags');
        const privacySelect = $('ytPrivacy');
        const uploadBtn = $('ytUpload');
        const resultBox = $('ytResult');
        const statusEl = $('ytConnectionStatus');
        const connectBtn = $('ytConnect');
        const disconnectBtn = $('ytDisconnect');

        if (!apiKeyInput || !songSelect || !refreshBtn || !generateBtn || !titleInput || !descInput || !tagsInput || !privacySelect || !uploadBtn || !resultBox || !statusEl || !connectBtn || !disconnectBtn) {
            return;
        }

        const state = {
            oauthConnected: false,
            oauthStartUrl: '/api/youtube_oauth.php?action=start',
            oauthDisconnectUrl: '/api/youtube_oauth.php?action=disconnect',
            channelTitle: '',
        };

        function renderResult(message, type) {
            const map = {
                info: 'border-zinc-700 bg-zinc-900/70 text-zinc-200',
                success: 'border-emerald-400/35 bg-emerald-500/10 text-emerald-100',
                warn: 'border-amber-300/35 bg-amber-500/10 text-amber-100',
                error: 'border-red-400/35 bg-red-500/10 text-red-100',
            };
            const cls = map[type] || map.info;
            resultBox.innerHTML = `<div class="rounded-lg border ${cls} px-3 py-2 text-xs leading-relaxed">${message}</div>`;
        }

        function renderOAuthStatus() {
            if (state.oauthConnected) {
                const label = state.channelTitle ? `연결됨: ${E(state.channelTitle)}` : '연결됨: YouTube 계정';
                statusEl.className = 'text-xs text-emerald-200';
                statusEl.innerHTML = label;
                connectBtn.textContent = '다시 연결';
            } else {
                statusEl.className = 'text-xs text-amber-100';
                statusEl.textContent = '연결 안 됨: 유튜브 연결하기 버튼으로 먼저 인증하세요.';
                connectBtn.textContent = '유튜브 연결하기';
            }
        }

        function loadCredentialInputs() {
            try {
                const saved = JSON.parse(localStorage.getItem(STORAGE_KEY) || '{}');
                if (saved && typeof saved === 'object') {
                    apiKeyInput.value = String(saved.api_key || '');
                }
            } catch (_e) {
            }
        }

        async function persistApiKey() {
            const apiKey = apiKeyInput.value.trim();
            try {
                localStorage.setItem(STORAGE_KEY, JSON.stringify({ api_key: apiKey }));
            } catch (_e) {
            }
            if (!apiKey) {
                return;
            }
            try {
                await post(API.youtube, { action: 'save_key', api_key: apiKey });
            } catch (_e) {
            }
        }

        function fillVideoSelect(videos) {
            const current = Number(songSelect.value || 0);
            songSelect.innerHTML = '<option value="">뮤직비디오 선택</option>';
            for (const row of videos) {
                const id = Number(row.id || 0);
                if (!id) {
                    continue;
                }
                const title = String(row.title || `노래 #${id}`);
                const option = document.createElement('option');
                option.value = String(id);
                option.textContent = title;
                songSelect.appendChild(option);
            }
            if (current > 0) {
                songSelect.value = String(current);
            }
        }

        async function loadOAuthStatus(showToast = false) {
            try {
                const data = await req(`${API.youtube}?action=status`);
                const oauth = data.oauth || {};
                state.oauthConnected = !!oauth.connected;
                state.oauthStartUrl = String(oauth.oauth_start_url || '/api/youtube_oauth.php?action=start');
                state.oauthDisconnectUrl = String(oauth.oauth_disconnect_url || '/api/youtube_oauth.php?action=disconnect');
                state.channelTitle = String(oauth.channel_title || '');
                renderOAuthStatus();
                if (showToast) {
                    toast(state.oauthConnected ? '유튜브 연결 상태를 확인했습니다.' : '유튜브 계정 연결이 필요합니다.', state.oauthConnected ? 'success' : 'warn');
                }
            } catch (error) {
                state.oauthConnected = false;
                state.channelTitle = '';
                renderOAuthStatus();
                if (showToast) {
                    toast(error.message || '연결 상태 확인 실패', 'error');
                }
            }
        }

        async function loadVideoList(showToast) {
            renderResult('업로드 가능한 뮤직비디오를 확인하는 중입니다.', 'info');
            try {
                const data = await req(`${API.youtube}?action=videos`);
                const videos = Array.isArray(data.videos) ? data.videos : [];
                fillVideoSelect(videos);

                if (videos.length === 0) {
                    renderResult('업로드 가능한 뮤직비디오가 없습니다. 먼저 뮤직비디오를 생성해 주세요.', 'warn');
                    if (showToast) {
                        toast('업로드 가능한 뮤직비디오가 없습니다.', 'warn');
                    }
                    return;
                }

                renderResult(`총 ${videos.length}개의 뮤직비디오를 불러왔습니다.`, 'success');
                if (showToast) {
                    toast('뮤직비디오 목록을 새로고침했습니다.', 'success');
                }
            } catch (error) {
                renderResult(`영상 목록을 불러오지 못했습니다: ${E(error.message || '오류')}`, 'error');
                if (showToast) {
                    toast(error.message || '영상 목록 로딩 실패', 'error');
                }
            }
        }

        async function generateYoutubeMetadata() {
            if (!ensurePremiumAction()) {
                return;
            }
            const songId = Number(songSelect.value || 0);
            if (!songId) {
                toast('업로드할 뮤직비디오를 먼저 선택해 주세요.', 'warn');
                return;
            }

            await hold('ytGenerateMeta', async () => {
                try {
                    const data = await post(API.youtube, {
                        action: 'metadata',
                        song_id: songId,
                        tags: parseTagList(tagsInput.value),
                    });
                    const metadata = data.metadata || {};
                    titleInput.value = String(metadata.title || '');
                    descInput.value = String(metadata.description || '');
                    tagsInput.value = Array.isArray(metadata.tags) ? metadata.tags.join(', ') : '';
                    renderResult(`자동 생성 완료 (품질 점수 ${Number(metadata.quality_score || 0)}점)`, 'success');
                    toast('유튜브 제목/설명을 자동 생성했습니다.', 'success');
                } catch (error) {
                    renderResult(`메타데이터 생성 실패: ${E(error.message || '오류')}`, 'error');
                    toast(error.message || '메타데이터 생성 실패', 'error');
                }
            });
        }

        async function uploadToYoutube() {
            if (!ensurePremiumAction()) {
                return;
            }
            const songId = Number(songSelect.value || 0);
            const apiKey = apiKeyInput.value.trim();
            const title = titleInput.value.trim();
            const description = descInput.value.trim();
            const tags = parseTagList(tagsInput.value);
            const privacyStatus = String(privacySelect.value || 'public').trim();

            if (!songId) {
                toast('업로드할 뮤직비디오를 선택해 주세요.', 'warn');
                return;
            }
            if (!state.oauthConnected) {
                toast('먼저 유튜브 연결하기를 진행해 주세요.', 'warn');
                return;
            }

            renderResult('유튜브 업로드를 시작합니다. 파일 크기에 따라 시간이 걸릴 수 있습니다.', 'info');

            await hold(uploadBtn, async () => {
                try {
                    const data = await post(API.youtube, {
                        action: 'upload',
                        song_id: songId,
                        api_key: apiKey,
                        title,
                        description,
                        tags,
                        privacy_status: privacyStatus,
                    });
                    const youtubeUrl = String(data.youtube_url || '');
                    const studioUrl = String(data.youtube_studio_url || '');
                    const lines = [
                        '유튜브 업로드가 완료되었습니다.',
                    ];
                    if (youtubeUrl) {
                        lines.push(`<a href="${E(youtubeUrl)}" target="_blank" class="underline text-sky-300">유튜브에서 보기</a>`);
                    }
                    if (studioUrl) {
                        lines.push(`<a href="${E(studioUrl)}" target="_blank" class="underline text-amber-200">YouTube Studio에서 수정하기</a>`);
                    }
                    renderResult(lines.join('<br>'), 'success');
                    toast('유튜브 업로드가 완료되었습니다.', 'success');
                } catch (error) {
                    renderResult(`업로드 실패: ${E(error.message || '오류')}`, 'error');
                    toast(error.message || '유튜브 업로드 실패', 'error');
                    await loadOAuthStatus(false);
                }
            });
        }

        function showOAuthResultFromQuery() {
            const url = new URL(window.location.href);
            const stateValue = url.searchParams.get('yt_oauth');
            if (!stateValue) {
                return;
            }
            const message = String(url.searchParams.get('yt_msg') || '');
            if (stateValue === 'connected') {
                toast(message || '유튜브 계정 연결이 완료되었습니다.', 'success');
            } else if (stateValue === 'disconnected') {
                toast(message || '유튜브 계정 연결이 해제되었습니다.', 'info');
            } else {
                toast(message || '유튜브 계정 연결 중 오류가 발생했습니다.', 'error');
            }

            url.searchParams.delete('yt_oauth');
            url.searchParams.delete('yt_msg');
            window.history.replaceState({}, document.title, url.pathname + (url.search ? url.search : '') + url.hash);
        }

        connectBtn.addEventListener('click', () => {
            if (!ensurePremiumAction()) {
                return;
            }
            window.location.href = state.oauthStartUrl || '/api/youtube_oauth.php?action=start';
        });

        disconnectBtn.addEventListener('click', async () => {
            if (!ensurePremiumAction()) {
                return;
            }
            if (!confirm('연결된 유튜브 계정을 해제할까요?')) {
                return;
            }
            await hold(disconnectBtn, async () => {
                try {
                    await post(API.youtube, { action: 'disconnect' });
                    state.oauthConnected = false;
                    state.channelTitle = '';
                    renderOAuthStatus();
                    renderResult('유튜브 계정 연결이 해제되었습니다.', 'info');
                    toast('유튜브 연결이 해제되었습니다.', 'success');
                } catch (error) {
                    toast(error.message || '연결 해제 실패', 'error');
                }
            });
        });

        apiKeyInput.addEventListener('change', persistApiKey);
        refreshBtn.addEventListener('click', () => loadVideoList(true));
        generateBtn.addEventListener('click', generateYoutubeMetadata);
        uploadBtn.addEventListener('click', uploadToYoutube);

        showOAuthResultFromQuery();
        loadCredentialInputs();
        loadOAuthStatus(false).finally(() => {
            applyPremiumGate();
        });
        loadVideoList(false);
    });
})();

