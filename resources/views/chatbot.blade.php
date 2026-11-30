<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Asisten AI Perahu IoT</title>
<style>
    /* ===== Tema: variabel warna (terang = default, gelap = html.dark) ===== */
    :root {
        color-scheme: light;
        --bg: #f1f5f9;            /* slate-100 */
        --stage-glow: rgba(99, 102, 241, 0.14);
        --panel: #ffffff;
        --panel-border: #e5e7eb;  /* gray-200 */
        --text: #1f2937;          /* gray-800 */
        --muted: #6b7280;         /* gray-500 */
        --pill-bg: #ffffff;
        --pill-border: #e5e7eb;
        --accent-text: #4f46e5;   /* indigo-600 */
        --bubble-bot-bg: #f1f5f9;
        --bubble-bot-text: #1f2937;
        --bubble-bot-border: #e2e8f0;
        --bubble-user-bg: #4f46e5;
        --bubble-user-text: #ffffff;
        --input-bg: #f1f5f9;
        --input-text: #1f2937;
        --input-border: #e2e8f0;
        --focus: #6366f1;
        --seg-bg: #f1f5f9;
        --seg-active-bg: #4f46e5;
        --seg-active-text: #ffffff;
    }

    html.dark {
        color-scheme: dark;
        --bg: #0f0f1a;
        --stage-glow: rgba(99, 102, 241, 0.18);
        --panel: #1a1a2e;
        --panel-border: #1f2937;  /* gray-800 */
        --text: #f3f4f6;          /* gray-100 */
        --muted: #9ca3af;         /* gray-400 */
        --pill-bg: #1a1a2e;
        --pill-border: #2d2d44;
        --accent-text: #a5b4fc;   /* indigo-300 */
        --bubble-bot-bg: #2d2d44;
        --bubble-bot-text: #f3f4f6;
        --bubble-bot-border: #3a3a55;
        --bubble-user-bg: #4f46e5;
        --bubble-user-text: #ffffff;
        --input-bg: #121222;
        --input-text: #f3f4f6;
        --input-border: #2d2d44;
        --focus: #818cf8;
        --seg-bg: #121222;
        --seg-active-bg: #4f46e5;
        --seg-active-text: #ffffff;
    }

    * {
        box-sizing: border-box;
        margin: 0;
        padding: 0;
    }

    body {
        height: 100vh;
        height: 100dvh;
        background: var(--bg);
        color: var(--text);
        font-family: 'Segoe UI', sans-serif;
        display: flex;
        overflow: hidden;
        transition: background-color 0.3s, color 0.3s;
    }

    .stage {
        flex: 1;
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        position: relative;
        background: radial-gradient(circle at 50% 42%, var(--stage-glow), transparent 65%);
    }

    .stage-status {
        position: absolute;
        top: 24px;
        left: 50%;
        transform: translateX(-50%);
        font-size: 13px;
        color: var(--muted);
        background: var(--pill-bg);
        padding: 6px 16px;
        border-radius: 20px;
        border: 1px solid var(--pill-border);
        z-index: 10;
        transition: background-color 0.3s, border-color 0.3s;
    }

    #vrm-canvas-wrap {
        width: 100%;
        height: 100%;
        position: relative;
    }

    #vrm-canvas {
        width: 100%;
        height: 100%;
        display: block;
    }

    #vrm-loading {
        position: absolute;
        top: 50%;
        left: 50%;
        transform: translate(-50%, -50%);
        color: var(--muted);
        font-size: 13px;
        text-align: center;
    }

    .char-name {
        position: absolute;
        bottom: 24px;
        left: 50%;
        transform: translateX(-50%);
        font-size: 16px;
        font-weight: 600;
        color: var(--accent-text);
        text-align: center;
    }

    .char-hint {
        position: absolute;
        bottom: 4px;
        left: 50%;
        transform: translateX(-50%);
        font-size: 12px;
        color: var(--muted);
        text-align: center;
        max-width: 280px;
    }

    .chat-panel {
        width: 400px;
        min-width: 340px;
        display: flex;
        flex-direction: column;
        background: var(--panel);
        border-left: 1px solid var(--panel-border);
        transition: background-color 0.3s, border-color 0.3s;
    }

    .chat-header {
        padding: 14px 20px;
        border-bottom: 1px solid var(--panel-border);
        font-size: 15px;
        font-weight: 600;
        color: var(--text);
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
    }

    /* ===== Switch tema: Terang / Gelap / Auto ===== */
    .theme-switch {
        display: flex;
        gap: 2px;
        padding: 3px;
        border-radius: 10px;
        background: var(--seg-bg);
        border: 1px solid var(--input-border);
    }

    .theme-switch button {
        border: none;
        background: transparent;
        color: var(--muted);
        font-size: 13px;
        line-height: 1;
        padding: 6px 9px;
        border-radius: 7px;
        cursor: pointer;
        transition: background-color 0.2s, color 0.2s;
    }

    .theme-switch button:hover {
        color: var(--text);
    }

    .theme-switch button.active {
        background: var(--seg-active-bg);
        color: var(--seg-active-text);
    }

    .messages {
        flex: 1;
        overflow-y: auto;
        padding: 16px;
        display: flex;
        flex-direction: column;
        gap: 10px;
    }

    .bubble {
        max-width: 85%;
        padding: 10px 14px;
        border-radius: 14px;
        font-size: 14px;
        line-height: 1.4;
        overflow-wrap: anywhere;
        white-space: pre-wrap;
    }

    .bubble.user {
        align-self: flex-end;
        background: var(--bubble-user-bg);
        color: var(--bubble-user-text);
        border-bottom-right-radius: 4px;
    }

    .bubble.bot {
        align-self: flex-start;
        background: var(--bubble-bot-bg);
        color: var(--bubble-bot-text);
        border: 1px solid var(--bubble-bot-border);
        border-bottom-left-radius: 4px;
    }

    .bubble.typing {
        color: var(--muted);
        font-style: italic;
    }

    .input-bar {
        display: flex;
        gap: 8px;
        padding: 14px;
        border-top: 1px solid var(--panel-border);
    }

    .input-bar input {
        flex: 1;
        min-width: 0;
        padding: 12px 14px;
        border-radius: 10px;
        border: 1px solid var(--input-border);
        background: var(--input-bg);
        color: var(--input-text);
        font-size: 14px;
        outline: none;
    }

    .input-bar input::placeholder {
        color: var(--muted);
    }

    .input-bar input:focus {
        border-color: var(--focus);
        box-shadow: 0 0 0 2px var(--focus);
    }

    .input-bar button {
        padding: 0 18px;
        border: none;
        border-radius: 10px;
        background: #22c55e;
        color: #062910;
        font-weight: bold;
        cursor: pointer;
    }

    .input-bar button:disabled {
        opacity: 0.5;
        cursor: not-allowed;
    }

    /* ===== Tombol mic ===== */
    .input-bar button.mic-btn {
        padding: 0 14px;
        font-size: 18px;
        background: #4f46e5;
        color: #fff;
    }

    .input-bar button.mic-btn.listening {
        background: #ef4444;
        animation: micPulse 1.2s infinite;
    }

    .input-bar button[hidden] {
        display: none;
    }

    /* Tombol undo (batalkan & edit pesan terakhir) */
    .input-bar button.undo-btn {
        padding: 0 12px;
        font-size: 18px;
        background: #f59e0b;
        color: #1f1300;
    }

    /* Saat bot sedang berpikir/bicara, tombol mic berubah jadi tombol STOP */
    .input-bar button.mic-btn.stop-mode {
        background: #ef4444;
        animation: none;
    }

    @keyframes micPulse {
        0%   { box-shadow: 0 0 0 0 rgba(239, 68, 68, 0.6); }
        70%  { box-shadow: 0 0 0 12px rgba(239, 68, 68, 0); }
        100% { box-shadow: 0 0 0 0 rgba(239, 68, 68, 0); }
    }

    @media (max-width: 760px) {
        body {
            flex-direction: column;
        }

        .chat-panel {
            width: 100%;
            min-width: 0;
            height: 45vh;
            border-left: none;
            border-top: 1px solid var(--panel-border);
        }

        .stage {
            height: 55vh;
            flex: none;
        }

        .char-name {
            bottom: 20px;
        }
    }
</style>

<!-- Terapkan tema SEBELUM halaman tampil (anti-kedip). Pakai kunci 'theme' yang sama dengan dashboard -->
<script>
    window.applyTheme = function (theme) {
        var html = document.documentElement;
        var dark = theme === 'dark' ||
            (theme !== 'light' && window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches);
        html.classList.remove('light', 'dark');
        html.classList.add(dark ? 'dark' : 'light');
    };
    (function () {
        var t = 'auto';
        try { t = localStorage.getItem('theme') || 'auto'; } catch (e) {}
        window.applyTheme(t);
    })();
</script>

<script type="importmap">
{
    "imports": {
        "three": "https://cdn.jsdelivr.net/npm/three@0.180.0/build/three.module.js",
        "three/addons/": "https://cdn.jsdelivr.net/npm/three@0.180.0/examples/jsm/",
        "@pixiv/three-vrm": "https://cdn.jsdelivr.net/npm/@pixiv/three-vrm@3/lib/three-vrm.module.min.js"
    }
}
</script>
</head>
<body>

<div class="stage">
    <div class="stage-status" id="statusText">Siap membantu</div>
    <div id="vrm-canvas-wrap">
        <canvas id="vrm-canvas"></canvas>
        <div id="vrm-loading">Memuat karakter 3D...</div>
    </div>
    <div class="char-name">Asisten Perahu IoT</div>
    <div class="char-hint">Tanya apa aja soal komponen, cara kontrol, atau perawatan produk ini</div>
</div>

<div class="chat-panel">
    <div class="chat-header">
        <span>Chat</span>
        <div class="theme-switch" id="themeSwitch" role="group" aria-label="Tema">
            <button type="button" data-theme="light" title="Terang">☀️</button>
            <button type="button" data-theme="dark" title="Gelap">🌙</button>
            <button type="button" data-theme="auto" title="Ikuti sistem">🖥️</button>
        </div>
    </div>
    <div class="messages" id="messages"></div>
    <div class="input-bar">
        <input type="text" id="messageInput" placeholder="Tulis pesan..." autocomplete="off">
        <button id="undoBtn" class="undo-btn" type="button" title="Batalkan & edit pesan terakhir" hidden>↩</button>
        <button id="micBtn" class="mic-btn" type="button" title="Bicara">🎤</button>
        <button id="sendBtn">Kirim</button>
    </div>
</div>

<!-- ============ SWITCH TEMA (sinkron dengan dashboard lewat localStorage 'theme') ============ -->
<script>
(function () {
    var buttons = document.querySelectorAll('#themeSwitch button');
    function current() {
        try { return localStorage.getItem('theme') || 'auto'; } catch (e) { return 'auto'; }
    }
    function mark(theme) {
        buttons.forEach(function (b) { b.classList.toggle('active', b.dataset.theme === theme); });
    }
    buttons.forEach(function (b) {
        b.addEventListener('click', function () {
            var t = b.dataset.theme;
            try { localStorage.setItem('theme', t); } catch (e) {}
            window.applyTheme(t);
            mark(t);
        });
    });
    // Kalau mode Auto, ikuti perubahan tema sistem secara langsung
    if (window.matchMedia) {
        window.matchMedia('(prefers-color-scheme: dark)').addEventListener('change', function () {
            if (current() === 'auto') window.applyTheme('auto');
        });
    }
    mark(current());
})();
</script>

<!-- ============ MODUL 3D: load & animasiin karakter VRM ============ -->
<script type="module">
import * as THREE from 'three';
import { GLTFLoader } from 'three/addons/loaders/GLTFLoader.js';
import { VRMLoaderPlugin, VRMUtils } from '@pixiv/three-vrm';

const canvas = document.getElementById('vrm-canvas');
const wrap = document.getElementById('vrm-canvas-wrap');
const loadingEl = document.getElementById('vrm-loading');

const renderer = new THREE.WebGLRenderer({ canvas, alpha: true, antialias: true });
renderer.setPixelRatio(window.devicePixelRatio);
renderer.setSize(wrap.clientWidth, wrap.clientHeight);

const scene = new THREE.Scene();
const camera = new THREE.PerspectiveCamera(30, wrap.clientWidth / wrap.clientHeight, 0.1, 20);
camera.position.set(0, 1.3, 2.2);
camera.lookAt(0, 1.25, 0);

scene.add(new THREE.DirectionalLight(0xffffff, 2).translateY(1).translateZ(1));
scene.add(new THREE.AmbientLight(0xffffff, 1.2));

let currentVrm = null;
let mode = 'idle'; // 'idle' | 'think' | 'talk' -- dipakai buat mulut aja, tangan gak ikut berubah
const clock = new THREE.Clock();

// Nilai mulut saat ini per vokal, dipakai buat transisi halus (lerp), bukan loncat mendadak
const visemes = ['aa', 'ih', 'ou', 'ee', 'oh'];
const currentMouthValues = { aa: 0, ih: 0, ou: 0, ee: 0, oh: 0 };

// Referensi tulang lengan (masih diambil, dipakai cuma buat pose diam yang natural)
let bones = { rightUpper: null, rightLower: null, leftUpper: null, leftLower: null };

const REST_RIGHT_Z = 1.2;
const REST_LEFT_Z = -1.2;

const loader = new GLTFLoader();
loader.register((parser) => new VRMLoaderPlugin(parser));

// ====== GANTI PATH INI SESUAI LOKASI FILE .vrm KAMU ======
const VRM_PATH = '/vrm/anastasia.vrm';

loader.load(
    VRM_PATH,
    (gltf) => {
        const vrm = gltf.userData.vrm;
        VRMUtils.removeUnnecessaryVertices(gltf.scene);
        VRMUtils.removeUnnecessaryJoints(gltf.scene);

        // Kalau karakternya masih menghadap belakang, ganti 0 jadi Math.PI (atau sebaliknya)
        vrm.scene.rotation.y = 0;

        bones.rightUpper = vrm.humanoid?.getNormalizedBoneNode('rightUpperArm');
        bones.leftUpper  = vrm.humanoid?.getNormalizedBoneNode('leftUpperArm');

        // Turunin tangan dari T-pose default SEKALI SAJA, diem di situ terus (gak dianimasiin lagi)
        if (bones.rightUpper) bones.rightUpper.rotation.z = REST_RIGHT_Z;
        if (bones.leftUpper)  bones.leftUpper.rotation.z  = REST_LEFT_Z;

        scene.add(vrm.scene);
        currentVrm = vrm;
        loadingEl.style.display = 'none';
    },
    (progress) => {
        if (progress.total) {
            const pct = Math.round((progress.loaded / progress.total) * 100);
            loadingEl.textContent = `Memuat karakter 3D... ${pct}%`;
        }
    },
    (error) => {
        loadingEl.textContent = 'Gagal load karakter 3D. Cek console (F12).';
        console.error('Gagal load VRM:', error);
    }
);

function animate() {
    requestAnimationFrame(animate);
    const t = clock.getElapsedTime();
    const dt = clock.getDelta();

    if (currentVrm) {
        const expr = currentVrm.expressionManager;
        if (expr) {
            // MULUT: gonta-ganti bentuk vokal (A I U E O) ngikutin volume suara asli, pas mode 'talk'
            // Transisinya di-lerp (halus), gak loncat mendadak antar bentuk - ini yang bikin keliatan natural
            let targetIntensity = 0;
            let activeIndex = -1;

            if (mode === 'talk') {
                targetIntensity = (typeof window.getMouthIntensity === 'function')
                    ? window.getMouthIntensity()
                    : (Math.sin(t * 14) + 1) / 2; // fallback kalau analyser belum siap
                // ganti vokal yang aktif tiap ~250ms (lebih pelan dari sebelumnya, biar gak buru-buru)
                activeIndex = Math.floor(t * 4) % visemes.length;
            }

            const mouthSmooth = 0.35; // makin besar = makin cepat ngikutin, makin kecil = makin halus/lembut
            visemes.forEach((v, i) => {
                const target = (i === activeIndex) ? targetIntensity : 0;
                currentMouthValues[v] = THREE.MathUtils.lerp(currentMouthValues[v], target, mouthSmooth);
                expr.setValue(v, currentMouthValues[v]);
            });

            // MATA: kedipan otomatis berkala, jalan terus di semua mode
            const blinkCycle = (t % 4);
            expr.setValue('blink', blinkCycle > 3.85 ? 1 : 0);
        }
        currentVrm.update(dt);
    }

    renderer.render(scene, camera);
}
animate();

window.addEventListener('resize', () => {
    renderer.setSize(wrap.clientWidth, wrap.clientHeight);
    camera.aspect = wrap.clientWidth / wrap.clientHeight;
    camera.updateProjectionMatrix();
});

// Fungsi ini dipanggil dari kode chat di bawah buat ganti mode animasi
let modeLocked = false;
window.setVrmMode = function (newMode) {
    if (modeLocked) {
        console.log('Mode LOCKED, abaikan perubahan ke:', newMode);
        return;
    }
    mode = newMode;
    console.log('Mode diganti jadi:', mode);
};
window.getVrmMode = function () {
    return mode;
};
window.lockVrmMode = function (locked) {
    modeLocked = locked;
    console.log(locked ? 'Mode DIKUNCI di: ' + mode : 'Mode dibuka lagi (auto)');
};

// ===== ALAT DEBUG: tuning posisi tangan langsung dari Console (F12) =====
// Cara pakai di Console: window.tuneArm(upperZ, upperX, lowerX)
// Contoh: window.tuneArm(0.3, -0.5, -1.2)
// Ketik window.stopTune() buat balikin ke animasi normal lagi
let debugOverride = null;
window.tuneArm = function (upperZ, upperX, lowerX) {
    debugOverride = { upperZ, upperX, lowerX };
    console.log('Tuning aktif. Coba angka lain kalau belum pas, atau window.stopTune() buat berhenti.');
};
window.stopTune = function () {
    debugOverride = null;
    console.log('Tuning dimatikan, balik ke animasi normal.');
};
</script>

<!-- ============ LOGIC CHAT (sama seperti sebelumnya, tinggal panggil setVrmMode) ============ -->
<script>
    const API_URL = "/api/chat";

    const sessionId = localStorage.getItem("perahu_session_id") ||
        (() => {
            const id = "sesi-" + Math.random().toString(36).slice(2, 10);
            localStorage.setItem("perahu_session_id", id);
            return id;
        })();

    const messagesEl = document.getElementById("messages");
    const inputEl = document.getElementById("messageInput");
    const sendBtn = document.getElementById("sendBtn");
    const statusEl = document.getElementById("statusText");
    const undoBtn = document.getElementById("undoBtn");

    // State untuk fitur STOP & UNDO
    let abortCtrl = null;        // buat membatalkan request yang lagi jalan
    let stopRequested = false;   // penanda: user menekan stop
    let typingState = null;      // efek mengetik yang sedang berjalan
    let audioEndResolver = null; // buat "melepas" await saat audio dihentikan paksa
    let lastUserText = "";       // pesan user terakhir (buat di-edit lewat undo)
    let lastUserBubble = null;

    function addBubble(text, role) {
        const div = document.createElement("div");
        div.className = "bubble " + role;
        div.textContent = text;
        messagesEl.appendChild(div);
        messagesEl.scrollTop = messagesEl.scrollHeight;
        return div;
    }

    // Mengetik teks selama durasi audio agar teks dan suara berjalan bersamaan
    function typeBubble(text, role, durationMs) {
        const div = document.createElement("div");
        div.className = "bubble " + role;
        messagesEl.appendChild(div);

        return new Promise((resolve) => {
            const totalChars = text.length;
            if (!totalChars) {
                div.textContent = text;
                resolve(div);
                return;
            }

            let i = 0;
            const intervalMs = Math.max(10, durationMs / totalChars);
            const interval = setInterval(() => {
                i++;
                div.textContent = text.slice(0, i);
                messagesEl.scrollTop = messagesEl.scrollHeight;

                if (i >= totalChars) {
                    clearInterval(interval);
                    typingState = null;
                    resolve(div);
                }
            }, intervalMs);

            typingState = { interval, resolve: () => resolve(div) };
        });
    }

    // Hentikan efek mengetik di tempat (teks berhenti di huruf terakhir yang sudah muncul)
    function haltTyping() {
        if (!typingState) return;
        clearInterval(typingState.interval);
        typingState.resolve();
        typingState = null;
    }

    // Ubah tampilan tombol mic <-> stop, dan atur tombol undo
    function setBusyUI(busy) {
        sendBtn.disabled = busy;
        undoBtn.hidden = busy || !lastUserBubble;

        if (busy) {
            micBtn.classList.add("stop-mode");
            micBtn.textContent = "⏹";
            micBtn.title = "Hentikan (Esc)";
            micBtn.disabled = false;
        } else {
            micBtn.classList.remove("stop-mode");
            micBtn.textContent = "🎤";
            micBtn.title = "Bicara";
            micBtn.disabled = !recognition;
        }
    }

    // STOP: hentikan suara, teks yang sedang mengetik, dan request yang masih menunggu
    function stopAll() {
        if (!isSending) return;
        stopRequested = true;

        if (abortCtrl) abortCtrl.abort();

        if (currentAudio) {
            currentAudio.pause();
            currentAudio = null;
        }
        haltTyping();
        if (audioEndResolver) {
            audioEndResolver();
            audioEndResolver = null;
        }

        window.setVrmMode('idle');
        statusEl.textContent = 'Dihentikan';
        setTimeout(() => {
            if (statusEl.textContent === 'Dihentikan') statusEl.textContent = 'Siap membantu';
        }, 1500);
    }

    let currentAudio = null;
    let audioContext = null;
    let analyser = null;
    let analyserData = null;

    function setupAnalyser(audioEl) {
        if (!audioContext) {
            audioContext = new (window.AudioContext || window.webkitAudioContext)();
        }
        const source = audioContext.createMediaElementSource(audioEl);
        analyser = audioContext.createAnalyser();
        analyser.fftSize = 256;
        analyserData = new Uint8Array(analyser.frequencyBinCount);
        source.connect(analyser);
        analyser.connect(audioContext.destination);
    }

    // Dipanggil terus-terusan dari animation loop VRM (window.getMouthIntensity)
    window.getMouthIntensity = function () {
        if (!analyser || !analyserData) return 0;
        analyser.getByteFrequencyData(analyserData);
        let sum = 0;
        for (let i = 0; i < analyserData.length; i++) sum += analyserData[i];
        const avg = sum / analyserData.length; // 0-255
        return Math.min(avg / 60, 1); // normalisasi kasar ke 0-1
    };

    // Siapkan audio terlebih dahulu, lalu mulai mengetik tepat saat suara mulai diputar
    async function speakAndType(text, signal) {
        if (currentAudio) {
            currentAudio.pause();
            currentAudio = null;
        }

        let audioUrl = null;

        try {
            const res = await fetch('/api/tts', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ text }),
                signal
            });

            if (!res.ok) {
                throw new Error('TTS gagal: HTTP ' + res.status);
            }

            const audioBlob = await res.blob();
            if (stopRequested) return;

            audioUrl = URL.createObjectURL(audioBlob);
            const audio = new Audio(audioUrl);
            currentAudio = audio;

            // Tunggu metadata supaya durasi audio bisa dipakai untuk menyamakan animasi teks
            await new Promise((resolve, reject) => {
                audio.addEventListener('loadedmetadata', resolve, { once: true });
                audio.addEventListener('error', () => reject(new Error('Audio tidak bisa dimuat')), { once: true });
                audio.load();
            });
            if (stopRequested) return;

            if (!audioContext) {
                audioContext = new (window.AudioContext || window.webkitAudioContext)();
            }
            if (audioContext.state === 'suspended') {
                await audioContext.resume();
            }
            if (stopRequested) return;
            setupAnalyser(audio);

            const durationMs = Number.isFinite(audio.duration) && audio.duration > 0
                ? audio.duration * 1000
                : Math.max(2000, text.length * 55);

            audio.onplay = () => {
                window.setVrmMode('talk');
                statusEl.textContent = 'Berbicara...';
            };

            audio.onended = () => {
                window.setVrmMode('idle');
                statusEl.textContent = 'Siap membantu';
                if (audioUrl) URL.revokeObjectURL(audioUrl);
            };

            // Mulai suara dan efek mengetik hampir bersamaan
            const typingPromise = typeBubble(text, 'bot', durationMs);
            await audio.play();
            await Promise.all([
                typingPromise,
                new Promise((resolve) => {
                    audioEndResolver = resolve; // supaya tombol stop bisa "melepas" await ini
                    if (audio.ended) return resolve();
                    audio.addEventListener('ended', resolve, { once: true });
                    audio.addEventListener('error', resolve, { once: true });
                })
            ]);
            audioEndResolver = null;
            if (audioUrl) URL.revokeObjectURL(audioUrl);
        } catch (err) {
            if (audioUrl) URL.revokeObjectURL(audioUrl);

            // Dihentikan user -> bukan error, jangan tampilkan apa-apa lagi
            if (stopRequested || err.name === 'AbortError') return;

            console.warn('Gagal memutar suara:', err);
            window.setVrmMode('idle');
            statusEl.textContent = 'Suara gagal diputar';

            // Kalau TTS gagal, jawaban tetap muncul dan tidak membuat chat macet
            await typeBubble(text, 'bot', Math.max(1000, text.length * 25));
        }
    }

    let isSending = false;

    async function sendMessage() {
        if (isSending) return; // cegah spam kirim sebelum respons sebelumnya kelar
        const text = inputEl.value.trim();
        if (!text) return;
        isSending = true;
        stopRequested = false;
        abortCtrl = new AbortController();

        lastUserText = text;
        lastUserBubble = addBubble(text, "user");
        inputEl.value = "";
        setBusyUI(true); // tombol mic berubah jadi STOP selama bot berpikir & bicara

        const typingBubble = addBubble("Mengetik...", "bot typing");
        statusEl.textContent = "Berpikir...";
        window.setVrmMode('think');

        try {
            const res = await fetch(API_URL, {
                method: "POST",
                headers: { "Content-Type": "application/json" },
                body: JSON.stringify({ message: text, session_id: sessionId }),
                signal: abortCtrl.signal
            });
            const data = await res.json();
            typingBubble.remove();
            if (stopRequested) return;

            if (!res.ok) {
                addBubble(data.error || "Maaf, terjadi kesalahan.", "bot");
                statusEl.textContent = "Siap membantu";
                window.setVrmMode('idle');
            } else {
                await speakAndType(data.reply, abortCtrl.signal);
            }
        } catch (err) {
            typingBubble.remove();
            if (stopRequested || err.name === 'AbortError') {
                window.setVrmMode('idle');
            } else {
                addBubble("Gagal terhubung ke server. Pastikan backend sedang berjalan.", "bot");
                statusEl.textContent = "Koneksi gagal";
                window.setVrmMode('idle');
            }
        } finally {
            isSending = false;
            abortCtrl = null;
            setBusyUI(false);
            inputEl.focus();
        }
    }

    // ================== UNDO: batalkan & edit pesan terakhir ==================
    undoBtn.addEventListener("click", () => {
        if (isSending || !lastUserBubble) return;

        const textBack = lastUserText;

        // Hapus bubble user terakhir + semua bubble balasan setelahnya
        let node = lastUserBubble;
        while (node) {
            const next = node.nextSibling;
            node.remove();
            node = next;
        }

        // Kembalikan teksnya ke kolom input biar bisa dibenerin
        inputEl.value = textBack;
        inputEl.focus();
        inputEl.setSelectionRange(textBack.length, textBack.length);

        lastUserBubble = null;
        lastUserText = "";
        undoBtn.hidden = true;
        statusEl.textContent = "Siap membantu";

        // Hapus juga dari riwayat di server supaya AI tidak "ingat" pesan yang dibatalkan
        fetch("/api/chat/undo", {
            method: "POST",
            headers: { "Content-Type": "application/json" },
            body: JSON.stringify({ session_id: sessionId })
        }).catch(() => {});
    });

    // Tombol Esc = stop (atau batalkan perekaman mic)
    document.addEventListener("keydown", (e) => {
        if (e.key !== "Escape") return;
        if (isSending) {
            stopAll();
        } else if (isListening && recognition) {
            heardSpeech = false;
            recognition.abort();
        }
    });

    // ================== INPUT SUARA (MIC) ==================
    const micBtn = document.getElementById("micBtn");
    const SpeechRecognition = window.SpeechRecognition || window.webkitSpeechRecognition;

    let recognition = null;
    let isListening = false;
    let heardSpeech = false;
    let finalTranscript = "";

    if (!SpeechRecognition) {
        micBtn.disabled = true;
        micBtn.title = "Browser ini belum mendukung input suara (pakai Chrome atau Edge)";
    } else {
        recognition = new SpeechRecognition();
        recognition.lang = "id-ID";
        recognition.continuous = false;     // berhenti otomatis begitu kamu selesai ngomong
        recognition.interimResults = true;  // teks muncul live di kolom input saat kamu bicara

        recognition.onstart = () => {
            isListening = true;
            heardSpeech = false;
            finalTranscript = "";
            micBtn.classList.add("listening");
            statusEl.textContent = "Mendengarkan...";
        };

        recognition.onresult = (e) => {
            let interim = "";
            for (let i = e.resultIndex; i < e.results.length; i++) {
                const t = e.results[i][0].transcript;
                if (e.results[i].isFinal) finalTranscript += t;
                else interim += t;
            }
            heardSpeech = true;
            inputEl.value = (finalTranscript + interim).trim();
        };

        recognition.onerror = (e) => {
            heardSpeech = false;
            if (e.error === "not-allowed" || e.error === "service-not-allowed") {
                statusEl.textContent = "Izin mikrofon ditolak";
            } else if (e.error === "no-speech") {
                statusEl.textContent = "Tidak ada suara terdeteksi";
            } else if (e.error !== "aborted") {
                statusEl.textContent = "Mic error: " + e.error;
            }
        };

        // Dipanggil saat kamu berhenti ngomong -> langsung kirim ke chatbot
        recognition.onend = () => {
            isListening = false;
            micBtn.classList.remove("listening");

            if (heardSpeech && inputEl.value.trim() && !isSending) {
                sendMessage();
            } else if (statusEl.textContent === "Mendengarkan...") {
                statusEl.textContent = "Siap membantu";
            }
        };
    }

    micBtn.addEventListener("click", () => {
        if (isSending) { stopAll(); return; } // saat bot sibuk, tombol ini = STOP
        if (!recognition) return;

        if (isListening) {
            recognition.stop(); // berhenti manual -> hasil tetap diproses & dikirim
            return;
        }

        inputEl.value = "";
        try { recognition.start(); } catch (err) { console.warn(err); }
    });
    // =======================================================

    sendBtn.addEventListener("click", sendMessage);
    inputEl.addEventListener("keydown", (e) => { if (e.key === "Enter") sendMessage(); });

    addBubble("Halo! Aku asisten produk perahu kendali jarak jauh ini. Mau tanya soal apa?", "bot");
</script>
</body>
</html>