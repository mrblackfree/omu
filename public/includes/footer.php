<?php
/**
 * OMU - Footer Component
 * 공통 푸터
 */
include_once __DIR__ . '/site_footer.php';
?>

    <script>
        // Quick tags
        document.querySelectorAll('.tag').forEach(tag => {
            tag.addEventListener('click', () => {
                document.getElementById('promptInput').value = tag.dataset.prompt;
            });
        });

        // Scroll to create section
        function scrollToCreate() {
            document.getElementById('createSection').scrollIntoView({ behavior: 'smooth' });
        }
        window.scrollToCreate = scrollToCreate;

        // Voice button selection
        const voiceButtons = document.querySelectorAll('.voice-btn');
        voiceButtons.forEach(btn => {
            btn.addEventListener('click', () => {
                voiceButtons.forEach(b => {
                    b.classList.remove('active', 'bg-purple-600/20', 'border-purple-500/50');
                    b.classList.add('bg-white/5', 'border-white/10');
                    b.querySelector('span:last-child').classList.add('text-gray-400');
                    b.querySelector('span:last-child').classList.remove('text-white');
                });
                btn.classList.add('active', 'bg-purple-600/20', 'border-purple-500/50');
                btn.classList.remove('bg-white/5', 'border-white/10');
                btn.querySelector('span:last-child').classList.remove('text-gray-400');
                btn.querySelector('span:last-child').classList.add('text-white');
            });
        });

        // Mood button selection
        const moodButtons = document.querySelectorAll('.mood-btn');
        moodButtons.forEach(btn => {
            btn.addEventListener('click', () => {
                moodButtons.forEach(b => {
                    b.classList.remove('active', 'bg-purple-600/20', 'border-purple-500/50', 'text-purple-300');
                    b.classList.add('bg-white/5', 'border-white/10', 'text-gray-400');
                });
                btn.classList.add('active', 'bg-purple-600/20', 'border-purple-500/50', 'text-purple-300');
                btn.classList.remove('bg-white/5', 'border-white/10', 'text-gray-400');
            });
        });

        // Category Data Storage
        let categoryData = [];
        let selectedMainCategory = null;
        let selectedSubCategory = null;

        // Load categories from API
        async function loadCategories() {
            try {
                const response = await fetch('/api/categories.php?action=for-frontend');
                const result = await response.json();
                if (result.success) {
                    categoryData = result.data;
                    populateMainCategorySelect();
                }
            } catch (error) {
                console.error('Failed to load categories:', error);
            }
        }

        // Populate main category dropdown
        function populateMainCategorySelect() {
            const mainSelect = document.getElementById('mainCategorySelect');
            if (!mainSelect) return;
            
            mainSelect.innerHTML = '<option value="">선택...</option>' + 
                categoryData.map((cat, index) => 
                    `<option value="${index}">${cat.icon || '🎵'} ${cat.name}</option>`
                ).join('');
        }

        // Handle main category change
        document.addEventListener('DOMContentLoaded', () => {
            const mainSelect = document.getElementById('mainCategorySelect');
            const subSelect = document.getElementById('subCategorySelect');
            const itemSelect = document.getElementById('itemCategorySelect');

            if (mainSelect) {
                mainSelect.addEventListener('change', () => {
                    const index = mainSelect.value;
                    if (index === '') {
                        subSelect.disabled = true;
                        subSelect.innerHTML = '<option value="">먼저 메인 선택</option>';
                        itemSelect.disabled = true;
                        itemSelect.innerHTML = '<option value="">먼저 서브 선택</option>';
                        selectedMainCategory = null;
                        selectedSubCategory = null;
                        return;
                    }

                    selectedMainCategory = categoryData[index];
                    subSelect.disabled = false;
                    
                    if (selectedMainCategory.subcategories && selectedMainCategory.subcategories.length > 0) {
                        subSelect.innerHTML = '<option value="">선택...</option>' + 
                            selectedMainCategory.subcategories.map((sub, i) => 
                                `<option value="${i}">${sub.icon || '📂'} ${sub.name}</option>`
                            ).join('');
                    } else {
                        subSelect.innerHTML = '<option value="">서브 카테고리 없음</option>';
                    }
                    
                    // Reset item select
                    itemSelect.disabled = true;
                    itemSelect.innerHTML = '<option value="">먼저 서브 선택</option>';
                    selectedSubCategory = null;
                });
            }

            if (subSelect) {
                subSelect.addEventListener('change', () => {
                    const index = subSelect.value;
                    if (index === '' || !selectedMainCategory) {
                        itemSelect.disabled = true;
                        itemSelect.innerHTML = '<option value="">먼저 서브 선택</option>';
                        selectedSubCategory = null;
                        return;
                    }

                    selectedSubCategory = selectedMainCategory.subcategories[index];
                    
                    if (selectedSubCategory.items && selectedSubCategory.items.length > 0) {
                        itemSelect.disabled = false;
                        itemSelect.innerHTML = selectedSubCategory.items.map(item => 
                            `<option value="${item.id}" data-prompt="${encodeURIComponent(item.prompt_template || '')}">${item.icon || '🎵'} ${item.name}</option>`
                        ).join('');
                        updateSelectedPrompt();
                    } else {
                        itemSelect.disabled = true;
                        itemSelect.innerHTML = '<option value="">상세 항목 없음</option>';
                    }
                });
            }

            if (itemSelect) {
                itemSelect.addEventListener('change', updateSelectedPrompt);
            }

            loadCategories();
        });

        // Update selected prompt template when item changes
        function updateSelectedPrompt() {
            const itemSelect = document.getElementById('itemCategorySelect');
            const selectedOption = itemSelect.options[itemSelect.selectedIndex];
            if (selectedOption) {
                const promptTemplate = decodeURIComponent(selectedOption.dataset.prompt || '');
                document.getElementById('selectedPromptTemplate').value = promptTemplate;
                document.getElementById('selectedCategoryId').value = itemSelect.value;
            }
        }

        // Form submit
        const generateForm = document.getElementById('generateForm');
        if (generateForm) {
            generateForm.addEventListener('submit', async (e) => {
                e.preventDefault();

                // Check Login State
                if (!isLoggedIn) {
                    openModal('loginModal');
                    return;
                }

                const name = document.getElementById('nameInput')?.value.trim();
                if (!name) return alert('이름을 입력해 주세요');

                const dateInput = document.getElementById('dateInput')?.value || '';
                const activeVoice = document.querySelector('.voice-btn.active');
                const voice = activeVoice ? activeVoice.dataset.voice : 'female';
                const activeMood = document.querySelector('.mood-btn.active');
                const mood = activeMood ? activeMood.dataset.mood : 'warm';
                
                // Get the selected prompt template
                let promptTemplate = document.getElementById('selectedPromptTemplate')?.value || '';
                
                // Replace placeholders with actual values
                let prompt = promptTemplate
                    .replace(/\{\{name\}\}/g, name)
                    .replace(/\{\{date\}\}/g, dateInput || 'unspecified date');

                // Fallback prompt if template is empty
                if (!prompt) {
                    prompt = `Create a warm, heartfelt Korean song for ${name}. The song should express love and celebration.`;
                }

                const voiceMap = {
                    'female': 'Female vocalist',
                    'male': 'Male vocalist',
                    'child': 'Child vocalist',
                    'duet': 'Duet'
                };

                const moodMap = {
                    'warm': 'warm, heartfelt',
                    'happy': 'upbeat, joyful',
                    'emotional': 'emotional, touching',
                    'calm': 'calm, peaceful',
                    'powerful': 'powerful, energetic',
                    'romantic': 'romantic, sweet',
                    'cute': 'cute, playful',
                    'hopeful': 'hopeful, inspiring'
                };

                const style = `${moodMap[mood] || 'warm'}, K-pop ballad, ${voiceMap[voice] || 'Female vocalist'}`;
                const title = `${name}를 위한 노래`;

                // Show loading modal
                openModal('loadingModal');
                document.getElementById('progressBar').style.width = '0%';
                document.getElementById('loadingStatus').textContent = '프롬프트 분석 중...';

                // Update loading status messages and progress
                const statusMessages = [
                    '프롬프트 분석 중...',
                    'AI 모델 준비 중...',
                    '멜로디 생성 중...',
                    '가사 작성 중...',
                    '보컬 합성 중...',
                    '마무리 작업 중...'
                ];
                let statusIndex = 0;
                let progress = 0;
                const statusInterval = setInterval(() => {
                    statusIndex = (statusIndex + 1) % statusMessages.length;
                    progress = Math.min(progress + 15, 90);
                    document.getElementById('loadingStatus').textContent = statusMessages[statusIndex];
                    document.getElementById('progressBar').style.width = progress + '%';
                }, 5000);

                try {
                    const res = await fetch('/api/generate.php', {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json' },
                        body: JSON.stringify({ prompt, style, title })
                    });
                    
                    // Check if response is JSON
                    const contentType = res.headers.get('content-type');
                    if (!contentType || !contentType.includes('application/json')) {
                        throw new Error('서버 응답 오류. 잠시 후 다시 시도해 주세요.');
                    }
                    
                    const data = await res.json();
                    
                    clearInterval(statusInterval);
                    closeModal('loadingModal');

                    // Handle require login
                    if (data.requireLogin) {
                        openModal('loginModal');
                        return;
                    }
                    
                    // Handle require upgrade
                    if (data.requireUpgrade) {
                        openModal('upgradeModal');
                        return;
                    }

                    if (data.success) {
                        // Update result modal
                        document.getElementById('modalSongTitle').textContent = data.title || title;
                        document.getElementById('modalSongCategory').textContent = 
                            `${selectedMainCategory?.name || ''} > ${selectedSubCategory?.name || ''}`;
                        document.getElementById('modalSongStyle').textContent = 
                            `${activeMood?.textContent || '따뜻한'} • ${activeVoice?.querySelector('span:last-child')?.textContent || '여성'} 보컬`;
                        
                        const generatedSongs = Array.isArray(data.songs) && data.songs.length > 0
                            ? data.songs
                            : [data];

                        if (typeof globalPlayer !== 'undefined') {
                            const playlistSongs = generatedSongs.map((song, index) => ({
                                title: song.title || data.title || `생성된 노래 ${index + 1}`,
                                audio_url: song.audio_url || song.stream_url || '',
                                stream_url: song.stream_url || song.audio_url || '',
                                image_url: song.image_url || data.image_url || '/images/omu-logo.png',
                                id: song.id ?? song.song_id ?? null,
                                song_id: song.song_id ?? song.id ?? null,
                                download_url: song.download_url || data.download_url || '',
                                artist: 'OMU Studio'
                            })).filter((song) => String(song.audio_url || '').trim() !== '');

                            if (playlistSongs.length > 0) {
                                if (typeof globalPlayer.setPlaylist === 'function') {
                                    globalPlayer.setPlaylist(playlistSongs, 0);
                                } else {
                                    globalPlayer.play(playlistSongs[0]);
                                }
                            }
                        }
                        
                        // Set album art if available
                        if (data.image_url) {
                            const albumArt = document.getElementById('modalAlbumArt');
                            albumArt.innerHTML = `<img src="${data.image_url}" alt="Album Art" class="w-full h-full object-cover rounded-2xl">`;
                        }
                        
                        // Show remaining credits
                        if (data.remainingCredits !== undefined) {
                            document.getElementById('creditsInfo').classList.remove('hidden');
                            document.getElementById('remainingCredits').textContent = data.remainingCredits;
                        }
                        
                        // Show result modal
                        openModal('resultModal');
                    } else {
                        throw new Error(data.error || '생성 실패');
                    }
                } catch (err) {
                    clearInterval(statusInterval);
                    closeModal('loadingModal');
                    alert('오류: ' + err.message);
                }
            });
        }

        // Close result modal
        function closeResultModal() {
            closeModal('resultModal');
        }
        window.closeResultModal = closeResultModal;

        function resetGenerator() {
            document.getElementById('nameInput').value = '';
            document.getElementById('createSection').scrollIntoView({ behavior: 'smooth' });
        }
        window.resetGenerator = resetGenerator;

        // Particle Effect
        function createParticles(event, type) {
            const symbols = {
                'music': ['🎵', '🎶', '🎼'],
                'love': ['💖', '💕', '💞', '❤️'],
                'memory': ['⭐', '✨', '🌟', '💫'],
                'record': ['🎬', '📹', '📼', '🎞️']
            };
            const particles = symbols[type] || symbols['music'];
            const rect = event.currentTarget.getBoundingClientRect();
            const centerX = rect.left + rect.width / 2;
            const centerY = rect.top + rect.height / 2;

            for (let i = 0; i < 20; i++) {
                const span = document.createElement('span');
                span.textContent = particles[Math.floor(Math.random() * particles.length)];
                span.style.position = 'fixed';
                span.style.left = centerX + 'px';
                span.style.top = centerY + 'px';
                span.style.fontSize = Math.random() * 20 + 15 + 'px';
                span.style.pointerEvents = 'none';
                span.style.zIndex = '1000';
                span.style.transition = 'transform 1.5s cubic-bezier(0, .9, .57, 1), opacity 1.5s';

                const angle = Math.random() * Math.PI * 2;
                const velocity = Math.random() * 150 + 50;
                const tx = Math.cos(angle) * velocity;
                const ty = Math.sin(angle) * velocity + (Math.random() * 200);

                document.body.appendChild(span);
                requestAnimationFrame(() => {
                    span.style.transform = `translate(${tx}px, ${ty}px) rotate(${Math.random() * 360}deg) scale(0)`;
                    span.style.opacity = '0';
                });
                setTimeout(() => span.remove(), 1500);
            }
        }
        window.createParticles = createParticles;
        window.resetGenerator = resetGenerator;

        // Hero icon hover sound (popcorn-like pop)
        let heroSfxContext = null;
        let heroSfxLastAt = 0;
        function playHeroIconSfx(event, type) {
            if (event) event.stopPropagation();
            const nowPerf = performance.now();
            if (nowPerf - heroSfxLastAt < 80) return;
            heroSfxLastAt = nowPerf;

            const AudioCtx = window.AudioContext || window.webkitAudioContext;
            if (!AudioCtx) return;

            if (!heroSfxContext) heroSfxContext = new AudioCtx();
            if (heroSfxContext.state === 'suspended') heroSfxContext.resume();

            const now = heroSfxContext.currentTime;
            const basePitchMap = {
                music: 880,
                love: 740,
                memory: 680,
                record: 820
            };
            const base = basePitchMap[type] || 820;

            const popOffsets = [0, 0.05 + Math.random() * 0.015, 0.105 + Math.random() * 0.02];

            popOffsets.forEach((offset, idx) => {
                const t = now + offset;

                // Soft tonal pop body
                const osc = heroSfxContext.createOscillator();
                const toneGain = heroSfxContext.createGain();
                osc.type = 'triangle';
                const startFreq = base * (1.7 - idx * 0.2) * (0.95 + Math.random() * 0.1);
                const endFreq = base * (1.05 - idx * 0.1);
                osc.frequency.setValueAtTime(startFreq, t);
                osc.frequency.exponentialRampToValueAtTime(Math.max(120, endFreq), t + 0.07);
                toneGain.gain.setValueAtTime(0.0001, t);
                toneGain.gain.exponentialRampToValueAtTime(0.07 - idx * 0.01, t + 0.008);
                toneGain.gain.exponentialRampToValueAtTime(0.0001, t + 0.09);
                osc.connect(toneGain).connect(heroSfxContext.destination);
                osc.start(t);
                osc.stop(t + 0.1);

                // Crisp popcorn crack
                const noiseDuration = 0.03;
                const noiseBuffer = heroSfxContext.createBuffer(1, Math.floor(heroSfxContext.sampleRate * noiseDuration), heroSfxContext.sampleRate);
                const noiseData = noiseBuffer.getChannelData(0);
                for (let i = 0; i < noiseData.length; i++) {
                    noiseData[i] = (Math.random() * 2 - 1) * 0.55;
                }

                const noiseSource = heroSfxContext.createBufferSource();
                const noiseGain = heroSfxContext.createGain();
                const noiseFilter = heroSfxContext.createBiquadFilter();
                noiseFilter.type = 'highpass';
                noiseFilter.frequency.value = 1200 + idx * 250;
                noiseSource.buffer = noiseBuffer;
                noiseGain.gain.setValueAtTime(0.0001, t);
                noiseGain.gain.exponentialRampToValueAtTime(0.032, t + 0.004);
                noiseGain.gain.exponentialRampToValueAtTime(0.0001, t + 0.03);
                noiseSource.connect(noiseFilter).connect(noiseGain).connect(heroSfxContext.destination);
                noiseSource.start(t);
                noiseSource.stop(t + noiseDuration);
            });
        }
        window.playHeroIconSfx = playHeroIconSfx;

        // Modal Handling
        function openModal(modalId) {
            const modal = document.getElementById(modalId);
            if (modal) {
                modal.classList.remove('hidden');
                document.body.style.overflow = 'hidden'; // Prevent scrolling
            }
        }

        function closeModal(modalId) {
            const modal = document.getElementById(modalId);
            if (modal) {
                modal.classList.add('hidden');
                document.body.style.overflow = ''; // Restore scrolling
            }
        }

        function switchModal(closeId, openId) {
            closeModal(closeId);
            setTimeout(() => {
                openModal(openId);
            }, 100); // Slight delay for smoother transition
        }

        // Typing Effect
        const typingTexts = ["예: 지인", "예: JEIN", "예: 지온", "예: JEON"];
        let textIndex = 0, charIndex = 0, isDeleting = false;
        function typeWriter() {
            const currentText = typingTexts[textIndex];
            const input = document.getElementById('promptInput');
            if (!input) return;
            if (!isDeleting && charIndex < currentText.length) {
                input.setAttribute('placeholder', currentText.substring(0, charIndex + 1));
                charIndex++;
                setTimeout(typeWriter, 100);
            } else if (isDeleting && charIndex > 0) {
                input.setAttribute('placeholder', currentText.substring(0, charIndex - 1));
                charIndex--;
                setTimeout(typeWriter, 50);
            } else {
                if (!isDeleting) { isDeleting = true; setTimeout(typeWriter, 2000); }
                else { isDeleting = false; textIndex = (textIndex + 1) % typingTexts.length; setTimeout(typeWriter, 500); }
            }
        }
        document.addEventListener('DOMContentLoaded', typeWriter);

        // Three.js Background Animation
        document.addEventListener('DOMContentLoaded', () => {
            const container = document.getElementById('bg-canvas');
            if (!container) return;
            container.innerHTML = '';
            const scene = new THREE.Scene();
            const camera = new THREE.PerspectiveCamera(75, window.innerWidth / window.innerHeight, 0.1, 1000);
            camera.position.set(0, 3, 14);
            camera.lookAt(0, 0, 0);
            const renderer = new THREE.WebGLRenderer({ alpha: true, antialias: true });
            renderer.setSize(window.innerWidth, window.innerHeight);
            renderer.setPixelRatio(Math.min(window.devicePixelRatio, 2));
            container.appendChild(renderer.domElement);

            function createNoteTexture(char, hue) {
                const canvas = document.createElement('canvas');
                canvas.width = 128; canvas.height = 128;
                const ctx = canvas.getContext('2d');
                ctx.font = 'bold 80px sans-serif';
                ctx.textAlign = 'center';
                ctx.textBaseline = 'middle';
                ctx.fillStyle = `hsl(${hue}, 100%, 75%)`;
                ctx.shadowColor = `hsl(${hue}, 100%, 50%)`;
                ctx.shadowBlur = 20;
                ctx.fillText(char, 64, 64);
                return new THREE.CanvasTexture(canvas);
            }

            const noteChars = ['♪', '♫', '♬', '♩', '♭', '♯'];
            const noteTextures = noteChars.map((c, i) => createNoteTexture(c, (i * 60) % 360));
            const staffLines = [];
            const segments = 100, width = 80;

            for (let i = 0; i < 5; i++) {
                const geo = new THREE.BufferGeometry();
                const positions = new Float32Array(segments * 3);
                geo.setAttribute('position', new THREE.BufferAttribute(positions, 3));
                const mat = new THREE.LineBasicMaterial({ color: 0xffffff, transparent: true, opacity: 0.15 + (i % 2) * 0.1 });
                const line = new THREE.Line(geo, mat);
                line.userData = { yBase: (i - 2) * 1.0, phase: i * 0.5 };
                staffLines.push(line);
                scene.add(line);
            }

            const notes = [];
            for (let i = 0; i < 50; i++) {
                const mat = new THREE.SpriteMaterial({ map: noteTextures[Math.floor(Math.random() * noteTextures.length)], transparent: true, opacity: 0.9, blending: THREE.AdditiveBlending });
                const sprite = new THREE.Sprite(mat);
                resetNote(sprite);
                sprite.position.x = (Math.random() - 0.5) * width;
                notes.push(sprite);
                scene.add(sprite);
            }

            function resetNote(s) {
                s.position.x = width / 2 + Math.random() * 10;
                s.userData = { speed: 0.05 + Math.random() * 0.05, yBase: (Math.random() - 0.5) * 6, zBase: (Math.random() - 0.5) * 5, wobbleSpeed: 2 + Math.random(), wobbleAmp: 0.5 + Math.random() * 0.5 };
                const sc = 0.8 + Math.random() * 0.6;
                s.scale.set(sc, sc, sc);
            }

            let time = 0;
            function animate() {
                requestAnimationFrame(animate);
                time += 0.02;
                staffLines.forEach(line => {
                    const pos = line.geometry.attributes.position.array;
                    const { yBase, phase } = line.userData;
                    for (let i = 0; i < segments; i++) {
                        const x = (i / (segments - 1)) * width - (width / 2);
                        pos[i * 3] = x;
                        pos[i * 3 + 1] = yBase + Math.sin(x * 0.15 + time + phase) * 2;
                        pos[i * 3 + 2] = Math.cos(x * 0.1 + time * 0.7) * 4;
                    }
                    line.geometry.attributes.position.needsUpdate = true;
                });
                notes.forEach(n => {
                    n.position.x -= n.userData.speed;
                    const x = n.position.x;
                    n.position.y = n.userData.yBase + Math.sin(x * 0.15 + time) * 2 + Math.sin(time * n.userData.wobbleSpeed) * n.userData.wobbleAmp;
                    n.position.z = n.userData.zBase + Math.cos(x * 0.1 + time * 0.7) * 4;
                    if (n.position.x < -width / 2 - 5) resetNote(n);
                });
                scene.rotation.y = Math.sin(time * 0.05) * 0.1;
                renderer.render(scene, camera);
            }
            animate();

            window.addEventListener('resize', () => {
                camera.aspect = window.innerWidth / window.innerHeight;
                camera.updateProjectionMatrix();
                renderer.setSize(window.innerWidth, window.innerHeight);
            });
        });
    </script>

<?php include_once __DIR__ . '/player.php'; ?>

</body>
</html>
