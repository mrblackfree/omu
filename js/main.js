// Quick tags
document.querySelectorAll('.tag').forEach(tag => {
    tag.addEventListener('click', () => {
        document.getElementById('promptInput').value = tag.dataset.prompt;
    });
});

// Form submit
const generateForm = document.getElementById('generateForm');
if (generateForm) {
    generateForm.addEventListener('submit', async (e) => {
        e.preventDefault();
        const prompt = document.getElementById('promptInput').value.trim();
        if (!prompt) return alert('프롬프트를 입력해주세요');

        document.getElementById('resultSection').classList.remove('hidden');
        document.getElementById('loadingState').classList.remove('hidden');
        document.getElementById('resultContent').classList.add('hidden');

        try {
            // API 경로: 루트 기준 /api/generate.php
            const res = await fetch('/api/generate.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ prompt })
            });
            const data = await res.json();

            if (data.success) {
                document.getElementById('songTitle').textContent = data.title || '생성된 노래';
                document.getElementById('songPrompt').textContent = prompt;
                document.getElementById('audioPlayer').src = data.audio_url;
                document.getElementById('downloadBtn').href = data.audio_url;
                document.getElementById('loadingState').classList.add('hidden');
                document.getElementById('resultContent').classList.remove('hidden');
            } else {
                throw new Error(data.error || '생성 실패');
            }
        } catch (err) {
            alert('오류: ' + err.message);
            document.getElementById('loadingState').classList.add('hidden');
        }
    });
}

function resetGenerator() {
    document.getElementById('promptInput').value = '';
    document.getElementById('resultSection').classList.add('hidden');
}

// Particle Effect
function createParticles(event, type) {
    const symbols = {
        'music': ['🎵', '🎶', '🎼'],
        'love': ['❤️', '💖', '💗', '💕'],
        'memory': ['⭐', '✨', '💫', '🌟'],
        'record': ['🎬', '📼', '📷', '📹']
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

        // Random explosion movement
        const angle = Math.random() * Math.PI * 2;
        const velocity = Math.random() * 150 + 50;
        const tx = Math.cos(angle) * velocity;
        const ty = Math.sin(angle) * velocity + (Math.random() * 200); // Fall down with gravity

        document.body.appendChild(span);

        // Start animation
        requestAnimationFrame(() => {
            span.style.transform = `translate(${tx}px, ${ty}px) rotate(${Math.random() * 360}deg) scale(0)`;
            span.style.opacity = '0';
        });

        // Cleanup
        setTimeout(() => {
            span.remove();
        }, 1500);
    }
}
// 전역 함수로 등록 (HTML onmouseenter에서 호출하므로)
window.createParticles = createParticles;
window.resetGenerator = resetGenerator;

// Typing Effect
const typingTexts = [
    "예: 제인",
    "예: JEIN",
    "예: 제온",
    "예: JEON"
];
const typingSpeed = 100;
const erasingSpeed = 50;
const delayBetweenTexts = 2000;
let textIndex = 0;
let charIndex = 0;
let isDeleting = false;

function typeWriter() {
    const currentText = typingTexts[textIndex];
    const input = document.getElementById('promptInput');
    if (!input) return;

    if (!isDeleting && charIndex < currentText.length) {
        // Typing
        input.setAttribute('placeholder', currentText.substring(0, charIndex + 1));
        charIndex++;
        setTimeout(typeWriter, typingSpeed);
    } else if (isDeleting && charIndex > 0) {
        // Erasing
        input.setAttribute('placeholder', currentText.substring(0, charIndex - 1));
        charIndex--;
        setTimeout(typeWriter, erasingSpeed);
    } else {
        // Change state
        if (!isDeleting) {
            isDeleting = true;
            setTimeout(typeWriter, delayBetweenTexts);
        } else {
            isDeleting = false;
            textIndex = (textIndex + 1) % typingTexts.length;
            setTimeout(typeWriter, 500);
        }
    }
}

// Start typing effect on load
document.addEventListener('DOMContentLoaded', typeWriter);

// Three.js Background Animation (Musical Flow)
document.addEventListener('DOMContentLoaded', () => {
    const container = document.getElementById('bg-canvas');
    if (!container) return;

    // 기존 캔버스 제거 (중복 방지)
    container.innerHTML = '';

    const scene = new THREE.Scene();
    // 카메라: 약간 위에서 아래로, 오선지가 잘 보이게
    const camera = new THREE.PerspectiveCamera(75, window.innerWidth / window.innerHeight, 0.1, 1000);
    camera.position.set(0, 3, 14);
    camera.lookAt(0, 0, 0);

    const renderer = new THREE.WebGLRenderer({ alpha: true, antialias: true });
    renderer.setSize(window.innerWidth, window.innerHeight);
    renderer.setPixelRatio(Math.min(window.devicePixelRatio, 2));
    container.appendChild(renderer.domElement);

    // --- 1. Note Textures ---
    function createNoteTexture(char, hue) {
        const canvas = document.createElement('canvas');
        canvas.width = 128; canvas.height = 128;
        const ctx = canvas.getContext('2d');
        ctx.font = 'bold 80px sans-serif'; // 시스템 폰트 사용
        ctx.textAlign = 'center';
        ctx.textBaseline = 'middle';
        const color = `hsl(${hue}, 100%, 75%)`;
        ctx.fillStyle = color;
        ctx.shadowColor = `hsl(${hue}, 100%, 50%)`;
        ctx.shadowBlur = 20;
        ctx.fillText(char, 64, 64);
        return new THREE.CanvasTexture(canvas);
    }

    const noteChars = ['♪', '♫', '♩', '♬', '♭', '♯'];
    const noteTextures = noteChars.map((c, i) => createNoteTexture(c, (i * 60) % 360));

    // --- 2. Staff System (오선지) ---
    const staffLines = [];
    const segments = 100;
    const width = 80; // 더 넓게

    for (let i = 0; i < 5; i++) {
        const geo = new THREE.BufferGeometry();
        const positions = new Float32Array(segments * 3);
        geo.setAttribute('position', new THREE.BufferAttribute(positions, 3));

        const mat = new THREE.LineBasicMaterial({
            color: 0xffffff,
            transparent: true,
            opacity: 0.15 + (i % 2) * 0.1
        });

        const line = new THREE.Line(geo, mat);
        line.userData = {
            yBase: (i - 2) * 1.0,  // 간격 넓힘
            phase: i * 0.5
        };
        staffLines.push(line);
        scene.add(line);
    }

    // --- 3. Floating Notes ---
    const notes = [];
    const noteCount = 50;

    for (let i = 0; i < noteCount; i++) {
        const mat = new THREE.SpriteMaterial({
            map: noteTextures[Math.floor(Math.random() * noteTextures.length)],
            transparent: true,
            opacity: 0.9,
            blending: THREE.AdditiveBlending
        });
        const sprite = new THREE.Sprite(mat);
        resetNote(sprite);
        // 초기 분산 배치
        sprite.position.x = (Math.random() - 0.5) * width;
        notes.push(sprite);
        scene.add(sprite);
    }

    function resetNote(s) {
        s.position.x = width / 2 + Math.random() * 10; // 오른쪽 끝에서 생성
        s.userData = {
            speed: 0.05 + Math.random() * 0.05,
            yBase: (Math.random() - 0.5) * 6,
            zBase: (Math.random() - 0.5) * 5,
            wobbleSpeed: 2 + Math.random(),
            wobbleAmp: 0.5 + Math.random() * 0.5
        };
        const sc = 0.8 + Math.random() * 0.6;
        s.scale.set(sc, sc, sc);
    }

    // --- Animation ---
    let time = 0;

    function animate() {
        requestAnimationFrame(animate);
        time += 0.02;

        // Update Staff Lines
        staffLines.forEach(line => {
            const pos = line.geometry.attributes.position.array;
            const { yBase, phase } = line.userData;

            for (let i = 0; i < segments; i++) {
                const x = (i / (segments - 1)) * width - (width / 2);
                // 흐르는 파동
                const yWave = Math.sin(x * 0.15 + time + phase) * 2;
                const zWave = Math.cos(x * 0.1 + time * 0.7) * 4; // 입체적인 굴곡

                pos[i * 3] = x;
                pos[i * 3 + 1] = yBase + yWave;
                pos[i * 3 + 2] = zWave;
            }
            line.geometry.attributes.position.needsUpdate = true;
        });

        // Update Notes
        notes.forEach(n => {
            n.position.x -= n.userData.speed; // 왼쪽으로 이동

            // 파동에 맞춰 춤추듯 움직임
            const x = n.position.x;
            const fluidY = Math.sin(x * 0.15 + time) * 2;
            const wobble = Math.sin(time * n.userData.wobbleSpeed) * n.userData.wobbleAmp;

            n.position.y = n.userData.yBase + fluidY + wobble;
            n.position.z = n.userData.zBase + Math.cos(x * 0.1 + time * 0.7) * 4;

            if (n.position.x < -width / 2 - 5) resetNote(n);
        });

        // 전체 장면 회전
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
