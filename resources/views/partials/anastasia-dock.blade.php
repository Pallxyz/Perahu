{{--
    ANASTASIA DOCK
    Command bar + chat + karakter 3D untuk dashboard.

    - Desktop: bar di bawah kokpit (posisinya tetap), panel chat melebar ke bawah bar saat dibuka.
    - HP: tombol bulat mengambang -> panel naik dari bawah (bottom sheet).
    - Karakter 3D (VRM ~17 MB) BARU diunduh saat panel pertama kali dibuka & 3D aktif.
    - Perintah sederhana ("maju", "stop", "lampu nyala") diproses lokal (instan, tanpa AI & tanpa kuota TTS).
      Kalimat kompleks dikirim ke /api/chat; server membalas { reply, actions } dan aksi dijalankan
      lewat event 'boat-actions' yang didengar tab-control (memakai fungsi kendali yang sudah ada).
    - Tombol STOP merah selalu terlihat: batalkan semua aksi AI + hentikan perahu.
--}}
<script>
window.anastasiaDock = function () {
    // Objek berat disimpan di closure, BUKAN di data Alpine (supaya tidak di-proxy oleh Alpine)
    let stage = null, recognition = null, currentAudio = null;
    let audioCtx = null, analyser = null, analyserData = null;
    let typeTimer = null, typeResolve = null, typeFull = null, speechResolver = null, poseTimer = null;
    let abortCtrl = null, histPromise = null;
    const AKSI = /<aksi>[\s\S]*?<\/aksi>/g;

    // Kalimat khas Anastasia untuk perintah lokal
    const R = {
        forward:   ['Siap kapten! Anastasia gaskan maju{S} 🚤', 'Aye aye! Maju{S}, layar terkembang!', 'Berlayar maju{S}, pegangan ya kapten!'],
        reverse:   ['Mundur pelan-pelan{S}, awas buritan! ⚓', 'Siap! Mundur{S}, hati-hati ya kapten.'],
        left:      ['Belok kiri, kapten! ↰', 'Kemudi ke kiri, siap!'],
        right:     ['Belok kanan, kapten! ↱', 'Kemudi ke kanan, siap!'],
        center:    ['Kemudi diluruskan ✨', 'Lurus lagi, kapten!'],
        stop:      ['Berhenti! Perahu sudah kuhentikan ⚓', 'Siap, stop sekarang!'],
        emergency: ['Mode darurat! Semua dimatikan 🛑'],
        engineOn:  ['Mesin dinyalakan! Siap berlayar 🚢'],
        engineOff: ['Mesin dimatikan. Istirahat dulu ya ⚓'],
        lightOn:   ['Lampu navigasi menyala 💡'],
        lightOff:  ['Lampu navigasi dimatikan.'],
        horn:      ['Tut tut! 📯'],
    };
    const pick = (k, s = '') => {
        const a = R[k];
        return a[Math.floor(Math.random() * a.length)].replace('{S}', s);
    };

    // Intensitas mulut dari volume suara TTS (0..1)
    const mouthFn = () => {
        if (!analyser || !analyserData) return 0;
        analyser.getByteFrequencyData(analyserData);
        let sum = 0;
        for (let i = 0; i < analyserData.length; i++) sum += analyserData[i];
        return Math.min(sum / analyserData.length / 60, 1);
    };

    // ======================= KARAKTER 3D (lazy) =======================
    async function createStage(canvas, onProgress) {
        const THREE = await import('three');
        const { GLTFLoader } = await import('three/addons/loaders/GLTFLoader.js');
        const { VRMLoaderPlugin, VRMUtils } = await import('@pixiv/three-vrm');

        const VRM_PATH = '/vrm/anastasia.vrm';
        // Atur framing kamera di sini kalau badan terpotong / terlalu jauh
        const CAM = { pos: [0, 1.38, 1.7], look: [0, 1.3, 0], fov: 28 };

        const renderer = new THREE.WebGLRenderer({ canvas, alpha: true, antialias: true });
        renderer.setPixelRatio(Math.min(window.devicePixelRatio || 1, 2));
        const scene = new THREE.Scene();
        const camera = new THREE.PerspectiveCamera(CAM.fov, 1, 0.1, 20);
        camera.position.set(...CAM.pos);
        camera.lookAt(...CAM.look);
        scene.add(new THREE.DirectionalLight(0xffffff, 2).translateY(1).translateZ(1));
        scene.add(new THREE.AmbientLight(0xffffff, 1.2));

        const resize = () => {
            const w = canvas.clientWidth, h = canvas.clientHeight;
            if (!w || !h) return;
            renderer.setSize(w, h, false);
            camera.aspect = w / h;
            camera.updateProjectionMatrix();
        };
        if (window.ResizeObserver) new ResizeObserver(resize).observe(canvas);

        const vrm = await new Promise((resolve, reject) => {
            const loader = new GLTFLoader();
            loader.register((p) => new VRMLoaderPlugin(p));
            loader.load(
                VRM_PATH,
                (gltf) => {
                    VRMUtils.removeUnnecessaryVertices(gltf.scene);
                    VRMUtils.removeUnnecessaryJoints(gltf.scene);
                    resolve(gltf.userData.vrm);
                },
                (pr) => { if (pr.total) onProgress(Math.round((pr.loaded / pr.total) * 100)); },
                reject
            );
        });

        vrm.scene.rotation.y = 0; // kalau menghadap belakang, ganti jadi Math.PI
        const hum = vrm.humanoid;
        const rightUpper = hum?.getNormalizedBoneNode('rightUpperArm');
        const leftUpper = hum?.getNormalizedBoneNode('leftUpperArm');
        const head = hum?.getNormalizedBoneNode('head');
        const spine = hum?.getNormalizedBoneNode('spine');
        if (rightUpper) rightUpper.rotation.z = 1.2;   // turunkan tangan dari T-pose
        if (leftUpper) leftUpper.rotation.z = -1.2;
        scene.add(vrm.scene);

        let mode = 'idle', running = false, raf = 0, happy = 0;
        const clock = new THREE.Clock();
        const visemes = ['aa', 'ih', 'ou', 'ee', 'oh'];
        const mouth = { aa: 0, ih: 0, ou: 0, ee: 0, oh: 0 };

        function frame() {
            if (!running) return;
            raf = requestAnimationFrame(frame);
            const dt = clock.getDelta();
            const t = clock.elapsedTime;
            const expr = vrm.expressionManager;

            if (expr) {
                const talking = mode === 'talk';
                const intensity = talking ? mouthFn() : 0;
                const active = talking ? Math.floor(t * 4) % visemes.length : -1;
                visemes.forEach((v, i) => {
                    mouth[v] = THREE.MathUtils.lerp(mouth[v], i === active ? intensity : 0, 0.35);
                    expr.setValue(v, mouth[v]);
                });
                expr.setValue('blink', (t % 4) > 3.85 ? 1 : 0);
                happy = Math.max(0, happy - dt * 0.6);
                expr.setValue('happy', happy);
            }
            if (spine) spine.rotation.x = Math.sin(t * 1.6) * 0.012;               // napas halus
            if (head) head.rotation.z = THREE.MathUtils.lerp(head.rotation.z, mode === 'think' ? 0.12 : 0, 0.08); // miring saat berpikir

            vrm.update(dt);
            renderer.render(scene, camera);
        }

        return {
            setMode(m) { mode = m; },
            pulseHappy() { happy = 1; },
            start() { if (running) return; running = true; clock.start(); resize(); frame(); },
            stop() { running = false; cancelAnimationFrame(raf); },
        };
    }

    return {
        // ---------- state ----------
        open: false, input: '', busy: false, listening: false, micSupported: false,
        muted: false, show3d: true,
        status: 'Siap berlayar', mode: 'idle', pose: 'idle',
        stageState: 'idle', stageProgress: 0,
        messages: [], sessionId: '', stopRequested: false,

        // ---------- lifecycle ----------
        init() {
            try { this.sessionId = localStorage.getItem('perahu_session_id') || ''; } catch (e) {}
            if (!this.sessionId) {
                this.sessionId = 'sesi-' + Math.random().toString(36).slice(2, 10);
                try { localStorage.setItem('perahu_session_id', this.sessionId); } catch (e) {}
            }
            try {
                this.muted = localStorage.getItem('anastasia_muted') === '1';
                const pref = localStorage.getItem('anastasia_3d');
                this.show3d = pref === null ? window.innerWidth >= 768 : pref === '1'; // di HP default mati (hemat kuota)
            } catch (e) {}
            this.setupMic();
        },

        toggle() {
            this.open = !this.open;
            if (this.open) this.onOpen(); else if (stage) stage.stop();
        },

        onOpen() {
            this.loadHistory();
            if (this.show3d) this.$nextTick(() => this.ensureStage());
            this.scroll();
        },

        toggle3d() {
            this.show3d = !this.show3d;
            try { localStorage.setItem('anastasia_3d', this.show3d ? '1' : '0'); } catch (e) {}
            if (this.show3d) this.$nextTick(() => this.ensureStage()); else if (stage) stage.stop();
        },

        toggleMute() {
            this.muted = !this.muted;
            try { localStorage.setItem('anastasia_muted', this.muted ? '1' : '0'); } catch (e) {}
            if (this.muted) this.stopSpeech();
        },

        async ensureStage() {
            if (!this.show3d || !this.open) return;
            if (stage) { stage.start(); return; }
            if (this.stageState === 'loading') return;
            const canvas = this.$refs.canvas;
            if (!canvas) return;
            this.stageState = 'loading';
            this.stageProgress = 0;
            try {
                stage = await createStage(canvas, (p) => { this.stageProgress = p; });
                this.stageState = 'ready';
                stage.setMode(this.mode);
                if (this.open && this.show3d) stage.start();
            } catch (e) {
                console.error('Gagal memuat karakter 3D:', e);
                this.stageState = 'error';
            }
        },

        // ---------- status / pose ----------
        setMode(m) {
            this.mode = m;
            if (stage) stage.setMode(m);
            clearInterval(poseTimer);
            if (m === 'talk') {
                let flip = false;
                this.pose = 'talk1';
                poseTimer = setInterval(() => { flip = !flip; this.pose = flip ? 'talk2' : 'talk1'; }, 220);
            } else {
                this.pose = m === 'think' ? 'think' : 'idle';
            }
        },

        finishTalk() {
            this.setMode('idle');
            if (['Berbicara...', 'Berpikir...'].includes(this.status)) this.status = 'Siap berlayar';
        },

        // ---------- pesan ----------
        push(role, text = '', extra = {}) {
            this.messages.push({ id: Date.now() + Math.random(), role, text, tags: [], note: '', typing: false, ...extra });
            this.scroll();
            return this.messages[this.messages.length - 1];
        },

        scroll() {
            this.$nextTick(() => { const el = this.$refs.msgs; if (el) el.scrollTop = el.scrollHeight; });
        },

        loadHistory() {
            if (histPromise) return histPromise;
            histPromise = (async () => {
                try {
                    const r = await fetch('/api/chat/history?session_id=' + encodeURIComponent(this.sessionId));
                    const d = await r.json();
                    (d.messages || []).slice(-10).forEach((m) => {
                        const text = (m.content || '').replace(AKSI, '').trim();
                        if (text) this.push(m.role === 'user' ? 'user' : 'bot', text);
                    });
                } catch (e) { /* riwayat gagal dimuat: lanjut saja */ }
                if (!this.messages.length) {
                    this.push('bot', 'Halo kapten! Anastasia siap berlayar 🚤 Mau ke mana hari ini? Bilang saja "maju pelan 3 detik", atau tanya apa pun soal perahu ini.');
                    this.pose = 'wave';
                    setTimeout(() => { if (this.mode === 'idle') this.pose = 'idle'; }, 2500);
                }
            })();
            return histPromise;
        },

        // ---------- kirim ----------
        async send(textArg) {
            const text = (typeof textArg === 'string' ? textArg : this.input).trim();
            if (!text || this.busy) return;
            this.input = '';
            if (!this.open) { this.open = true; this.onOpen(); }
            await this.loadHistory();
            this.stopSpeech();
            this.push('user', text);

            const local = this.parseLocal(text);
            if (local) { this.runLocal(local); return; }
            await this.askAI(text);
        },

        // Perintah sederhana -> diproses di browser (instan)
        runLocal(local) {
            const blocked = this.guard(local.actions);
            if (blocked) {
                this.push('bot', blocked, { note: '⚠️ Perintah tidak dijalankan' });
                return;
            }
            this.dispatch(local.actions);
            this.push('bot', local.reply, { tags: local.actions.map((a) => this.label(a)) });
            if (stage) stage.pulseHappy();
        },

        async askAI(text) {
            this.busy = true;
            this.stopRequested = false;
            abortCtrl = new AbortController();
            const bubble = this.push('bot', 'Anastasia berpikir…', { typing: true });
            this.status = 'Berpikir...';
            this.setMode('think');

            const t = this.telemetry || {};
            try {
                const res = await fetch('/api/chat', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({
                        message: text,
                        session_id: this.sessionId,
                        boat: { ...(window.boatState || {}), connected: !!this.wsConnected },
                        telemetry: {
                            batteryPercentage: t.batteryPercentage, voltage: t.voltage, speed: t.speed,
                            satellites: t.satellites, rssi: t.rssi, heading: t.heading,
                        },
                    }),
                    signal: abortCtrl.signal,
                });
                const data = await res.json();
                bubble.typing = false;
                if (this.stopRequested) { bubble.text = 'Dihentikan.'; return; }
                if (!res.ok) {
                    bubble.text = data.error || 'Maaf, ada gangguan. Coba lagi ya.';
                    this.finishTalk();
                    return;
                }

                let actions = Array.isArray(data.actions) ? data.actions : [];
                const reply = (data.reply || '').trim() || (actions.length ? 'Siap, kapten! 🚤' : 'Maaf, aku belum punya jawaban.');

                if (actions.length) {
                    const blocked = this.guard(actions);
                    if (blocked) {
                        actions = [];
                        bubble.note = '⚠️ ' + blocked;
                    } else {
                        bubble.tags = actions.map((a) => this.label(a));
                        this.dispatch(actions);
                        if (stage) stage.pulseHappy();
                    }
                }
                await this.say(bubble, reply);
            } catch (err) {
                bubble.typing = false;
                if (this.stopRequested || err.name === 'AbortError') {
                    bubble.text = 'Dihentikan.';
                } else {
                    bubble.text = 'Gagal terhubung ke server. Pastikan backend sedang berjalan.';
                    this.status = 'Koneksi gagal';
                }
                this.setMode('idle');
            } finally {
                this.busy = false;
                abortCtrl = null;
                if (this.status === 'Berpikir...') this.status = 'Siap berlayar';
                this.$nextTick(() => this.$refs.input && this.$refs.input.focus());
            }
        },

        // ---------- suara balasan (ElevenLabs lewat /api/tts) + efek mengetik ----------
        typeInto(b, text, dur) {
            return new Promise((resolve) => {
                clearInterval(typeTimer);
                const n = text.length;
                if (!n) { resolve(); return; }
                let i = 0;
                const step = Math.max(10, dur / n);
                typeFull = { b, text };
                typeResolve = resolve;
                typeTimer = setInterval(() => {
                    i++;
                    b.text = text.slice(0, i);
                    this.scroll();
                    if (i >= n) { clearInterval(typeTimer); typeFull = null; typeResolve = null; resolve(); }
                }, step);
            });
        },

        async say(bubble, text) {
            bubble.text = '';
            if (this.muted) {
                await this.typeInto(bubble, text, Math.max(500, text.length * 25));
                this.finishTalk();
                return;
            }
            let url = null;
            try {
                const res = await fetch('/api/tts', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ text }),
                    signal: abortCtrl ? abortCtrl.signal : undefined,
                });
                if (!res.ok) throw new Error('TTS HTTP ' + res.status);
                const blob = await res.blob();
                if (this.stopRequested) { bubble.text = text; return; }

                url = URL.createObjectURL(blob);
                const audio = new Audio(url);
                currentAudio = audio;
                await new Promise((ok, bad) => {
                    audio.addEventListener('loadedmetadata', ok, { once: true });
                    audio.addEventListener('error', () => bad(new Error('Audio tidak bisa dimuat')), { once: true });
                    audio.load();
                });
                if (this.stopRequested) { bubble.text = text; return; }

                if (!audioCtx) audioCtx = new (window.AudioContext || window.webkitAudioContext)();
                if (audioCtx.state === 'suspended') await audioCtx.resume();
                const source = audioCtx.createMediaElementSource(audio);
                analyser = audioCtx.createAnalyser();
                analyser.fftSize = 256;
                analyserData = new Uint8Array(analyser.frequencyBinCount);
                source.connect(analyser);
                analyser.connect(audioCtx.destination);

                const dur = Number.isFinite(audio.duration) && audio.duration > 0 ? audio.duration * 1000 : Math.max(2000, text.length * 55);
                audio.onplay = () => { this.setMode('talk'); this.status = 'Berbicara...'; };

                const typing = this.typeInto(bubble, text, dur);
                await audio.play();
                await Promise.all([
                    typing,
                    new Promise((resolve) => {
                        speechResolver = resolve;
                        if (audio.ended) return resolve();
                        audio.addEventListener('ended', resolve, { once: true });
                        audio.addEventListener('error', resolve, { once: true });
                    }),
                ]);
            } catch (err) {
                if (this.stopRequested || err.name === 'AbortError') { bubble.text = text; return; }
                console.warn('Suara gagal:', err);
                this.status = 'Suara gagal diputar';
                await this.typeInto(bubble, text, Math.max(800, text.length * 25));
            } finally {
                speechResolver = null;
                if (url) URL.revokeObjectURL(url);
                currentAudio = null;
                this.finishTalk();
            }
        },

        stopSpeech() {
            if (currentAudio) { currentAudio.pause(); currentAudio = null; }
            clearInterval(typeTimer);
            if (typeFull) { typeFull.b.text = typeFull.text; typeFull = null; }
            if (typeResolve) { typeResolve(); typeResolve = null; }
            if (speechResolver) { speechResolver(); speechResolver = null; }
            this.finishTalk();
        },

        // STOP: batalkan AI, suara, mic, DAN hentikan perahu
        panicStop() {
            this.stopRequested = true;
            if (abortCtrl) abortCtrl.abort();
            this.stopSpeech();
            if (recognition && this.listening) { try { recognition.abort(); } catch (e) {} }
            window.dispatchEvent(new CustomEvent('boat-cancel'));
            this.status = 'Berhenti!';
            setTimeout(() => { if (this.status === 'Berhenti!') this.status = 'Siap berlayar'; }, 1500);
        },

        // ---------- mic ----------
        setupMic() {
            const SR = window.SpeechRecognition || window.webkitSpeechRecognition;
            if (!SR) return;
            this.micSupported = true;
            recognition = new SR();
            recognition.lang = 'id-ID';
            recognition.continuous = false;
            recognition.interimResults = true;
            let heard = false, finalT = '';

            recognition.onstart = () => { this.listening = true; heard = false; finalT = ''; this.status = 'Mendengarkan...'; };
            recognition.onresult = (e) => {
                let interim = '';
                for (let i = e.resultIndex; i < e.results.length; i++) {
                    const tr = e.results[i][0].transcript;
                    if (e.results[i].isFinal) finalT += tr; else interim += tr;
                }
                heard = true;
                this.input = (finalT + interim).trim();
            };
            recognition.onerror = (e) => {
                heard = false;
                if (e.error === 'not-allowed' || e.error === 'service-not-allowed') this.status = 'Izin mikrofon ditolak';
                else if (e.error === 'no-speech') this.status = 'Tidak ada suara terdeteksi';
                else if (e.error !== 'aborted') this.status = 'Mic error: ' + e.error;
            };
            recognition.onend = () => {
                this.listening = false;
                if (heard && this.input.trim() && !this.busy) this.send();
                else if (this.status === 'Mendengarkan...') this.status = 'Siap berlayar';
            };
        },

        toggleMic() {
            if (!recognition) return;
            if (this.listening) { recognition.stop(); return; }
            this.stopSpeech();
            this.input = '';
            if (!this.open) { this.open = true; this.onOpen(); }
            try { recognition.start(); } catch (e) { console.warn(e); }
        },

        // ---------- jembatan ke kontrol perahu ----------
        // Pengaman lapis pertama di browser (server juga sudah memvalidasi)
        guard(actions) {
            if (actions.every((a) => a.do === 'stop' || a.do === 'emergency')) return null;
            if (!this.wsConnected) return 'ESP32 belum terhubung, jadi perintah tidak dikirim. Cek koneksi di bagian atas dulu ya, kapten.';
            let eng = !!(window.boatState && window.boatState.engineOn);
            for (const a of actions) {
                if (a.do === 'engine') eng = a.state === 'start';
                if ((a.do === 'drive' || a.do === 'steer') && !eng) {
                    return 'Mesin belum menyala. Tekan START (atau bilang "nyalakan mesin") dulu ya, kapten.';
                }
            }
            return null;
        },

        dispatch(actions) {
            window.dispatchEvent(new CustomEvent('boat-actions', { detail: { actions } }));
        },

        label(a) {
            const s = a.seconds ? ' ' + a.seconds + ' dtk' : '';
            const amt = { slight: 'sedikit', sharp: 'tajam' };
            switch (a.do) {
                case 'drive':
                    return (a.dir === 'reverse' ? '⬇ Mundur' : '⬆ Maju') + s + (a.power ? ' · ' + a.power + '%' : '') +
                        (a.steer ? ' · ke ' + (a.steer === 'left' ? 'kiri' : 'kanan') : '');
                case 'steer':
                    return a.dir === 'center' ? '↕ Kemudi lurus'
                        : (a.dir === 'left' ? '↰ Kiri' : '↱ Kanan') + (amt[a.amount] ? ' ' + amt[a.amount] : '') + s;
                case 'light': return a.state === 'on' ? '💡 Lampu ON' : '💡 Lampu OFF';
                case 'horn': return '📯 Klakson' + s;
                case 'engine': return a.state === 'start' ? '🟢 Mesin START' : '⚫ Mesin OFF';
                case 'stop': return '⏹ Stop';
                case 'emergency': return '🛑 Darurat';
            }
            return a.do;
        },

        // Parser perintah sederhana. Kalau kalimat kompleks / pertanyaan -> return null (diserahkan ke AI)
        parseLocal(raw) {
            const t = raw.toLowerCase().replace(/[.,!?]/g, ' ').replace(/\s+/g, ' ').trim();
            if (!t || t.split(' ').length > 7) return null;
            if (/\b(lalu|terus|kemudian|habis|setelah|sambil|dan|kenapa|apa|berapa|gimana|bagaimana|siapa|bisa|kah)\b/.test(t)) return null;

            const secM = t.match(/(\d+(?:[.,]\d+)?)\s*(?:detik|dtk|s)\b/);
            const seconds = secM ? Math.min(10, Math.max(1, parseFloat(secM[1].replace(',', '.')))) : null;
            const power = /\b(pelan|lambat|santai)\b/.test(t) ? 30 : (/\b(cepat|ngebut|kencang|full)\b/.test(t) ? 100 : 50);
            const amount = /\bsedikit\b/.test(t) ? 'slight' : (/\b(tajam|penuh)\b/.test(t) ? 'sharp' : 'normal');
            const S = (n) => (n ? ' ' + n + ' detik' : '');

            if (/\b(darurat|emergency)\b/.test(t) || /matikan mesin|mesin mati/.test(t)) {
                const engineOff = /mesin/.test(t);
                return { actions: [{ do: engineOff ? 'engine' : 'emergency', ...(engineOff ? { state: 'stop' } : {}) }], reply: pick(engineOff ? 'engineOff' : 'emergency') };
            }
            if (/^(stop|berhenti|henti|diam|rem|setop)\b/.test(t)) return { actions: [{ do: 'stop' }], reply: pick('stop') };
            if (/^(nyalakan|hidupkan|start|mulai)( mesin)?$/.test(t)) return { actions: [{ do: 'engine', state: 'start' }], reply: pick('engineOn') };

            if (/\bmundur\b/.test(t)) {
                const s = seconds || 3;
                return { actions: [{ do: 'drive', dir: 'reverse', power, seconds: s }], reply: pick('reverse', S(s)) };
            }
            if (/\b(maju|gas|jalan)\b/.test(t)) {
                const s = seconds || 3;
                return { actions: [{ do: 'drive', dir: 'forward', power, seconds: s }], reply: pick('forward', S(s)) };
            }
            if (/\bkiri\b/.test(t)) return { actions: [{ do: 'steer', dir: 'left', amount, seconds: seconds || 2 }], reply: pick('left') };
            if (/\bkanan\b/.test(t)) return { actions: [{ do: 'steer', dir: 'right', amount, seconds: seconds || 2 }], reply: pick('right') };
            if (/\b(lurus|tengah)\b/.test(t)) return { actions: [{ do: 'steer', dir: 'center' }], reply: pick('center') };

            if (/\blampu\b/.test(t)) {
                if (/\b(nyala|nyalakan|hidup|hidupkan|on)\b/.test(t)) return { actions: [{ do: 'light', state: 'on' }], reply: pick('lightOn') };
                if (/\b(mati|matikan|off|padam)\b/.test(t)) return { actions: [{ do: 'light', state: 'off' }], reply: pick('lightOff') };
                return null;
            }
            if (/\b(klakson|bunyikan)\b/.test(t)) return { actions: [{ do: 'horn', seconds: 1 }], reply: pick('horn') };
            return null;
        },
    };
};
</script>

<div x-data="anastasiaDock()" @keydown.escape.window="if (open || busy) panicStop()" class="contents">

    <!-- Tombol bulat (khusus HP, saat panel tertutup) -->
    <button type="button" x-show="!open" x-cloak @click="toggle()"
        class="md:hidden fixed bottom-4 right-4 z-40 w-14 h-14 rounded-full overflow-hidden shadow-lg shadow-indigo-500/30 ring-2 ring-indigo-500 bg-white dark:bg-[#1a1a2e]"
        aria-label="Buka Anastasia AI">
        <img :src="'/img/pose_' + pose + '.png'" alt="Anastasia" class="w-full h-full object-cover object-top">
    </button>

    <div :class="open ? 'max-md:fixed max-md:inset-x-0 max-md:bottom-0 max-md:z-50 max-md:p-2 max-md:bg-slate-100/95 max-md:dark:bg-[#0f0f1a]/95 max-md:backdrop-blur' : 'max-md:hidden'">
        <div class="flex flex-col rounded-2xl border border-gray-200 dark:border-gray-800 bg-white dark:bg-[#1a1a2e] text-gray-800 dark:text-gray-100 shadow-sm overflow-hidden transition-colors duration-300">

            <!-- PANEL: karakter 3D + riwayat chat -->
            <div x-show="open" x-cloak x-transition.opacity
                class="flex flex-col sm:flex-row h-[48vh] sm:h-64 max-md:order-1 max-md:border-b md:order-2 md:border-t border-gray-200 dark:border-gray-800">

                <!-- Karakter -->
                <div x-show="show3d" class="relative shrink-0 h-32 sm:h-auto sm:w-52 bg-gradient-to-b from-indigo-500/10 to-transparent">
                    <canvas x-ref="canvas" class="w-full h-full block" x-show="stageState === 'ready'"></canvas>
                    <img x-show="stageState !== 'ready'" :src="'/img/pose_' + pose + '.png'" alt="Anastasia"
                        class="absolute inset-0 w-full h-full object-contain object-bottom opacity-90">
                    <div x-show="stageState === 'loading'" class="absolute bottom-2 inset-x-2 text-center text-[11px] font-semibold text-indigo-600 dark:text-indigo-300">
                        Memuat karakter 3D<span x-show="stageProgress > 0" x-text="' ' + stageProgress + '%'"></span>…
                    </div>
                    <div x-show="stageState === 'error'" class="absolute bottom-2 inset-x-2 text-center text-[11px] text-red-500">
                        3D gagal dimuat (cek console F12)
                    </div>
                </div>

                <!-- Chat -->
                <div class="flex-1 min-w-0 flex flex-col min-h-0">
                    <div x-ref="msgs" class="flex-1 overflow-y-auto p-3 space-y-2">
                        <template x-for="m in messages" :key="m.id">
                            <div :class="m.role === 'user' ? 'flex justify-end' : 'flex justify-start'">
                                <div class="max-w-[88%]">
                                    <div class="px-3 py-1.5 rounded-2xl text-sm whitespace-pre-wrap break-words"
                                        :class="[
                                            m.role === 'user'
                                                ? 'bg-indigo-600 text-white rounded-br-md'
                                                : 'bg-slate-100 dark:bg-[#252542] text-gray-800 dark:text-gray-100 rounded-bl-md',
                                            m.typing ? 'opacity-60 animate-pulse' : ''
                                        ]"
                                        x-text="m.text"></div>
                                    <div x-show="m.tags && m.tags.length" class="flex flex-wrap gap-1 mt-1">
                                        <template x-for="(tg, i) in m.tags" :key="i">
                                            <span class="text-[10px] font-bold px-2 py-0.5 rounded-full bg-emerald-500/10 text-emerald-600 dark:text-emerald-400 border border-emerald-500/30" x-text="tg"></span>
                                        </template>
                                    </div>
                                    <p x-show="m.note" class="text-[11px] mt-1 text-amber-600 dark:text-amber-400" x-text="m.note"></p>
                                </div>
                            </div>
                        </template>
                    </div>

                    <!-- Tombol cepat -->
                    <div class="flex gap-1.5 overflow-x-auto px-3 pb-2 pt-1 border-t border-gray-100 dark:border-gray-800/70">
                        <template x-for="c in ['Maju', 'Mundur', 'Belok kiri', 'Belok kanan', 'Lurus', 'Lampu nyala', 'Lampu mati', 'Klakson']" :key="c">
                            <button type="button" :disabled="busy" @click="send(c)"
                                class="shrink-0 text-[11px] font-bold px-2.5 py-1 rounded-full border border-gray-200 dark:border-gray-700 text-gray-600 dark:text-slate-300 hover:border-indigo-500 hover:text-indigo-600 dark:hover:text-indigo-300 disabled:opacity-40 transition"
                                x-text="c"></button>
                        </template>
                    </div>
                </div>
            </div>

            <!-- BAR PERINTAH (selalu terlihat di desktop) -->
            <div class="flex items-center gap-2 p-2.5 max-md:order-2 md:order-1">
                <button type="button" @click="toggle()" class="relative w-10 h-10 shrink-0 rounded-full ring-2 ring-indigo-500/40 bg-indigo-500/10" aria-label="Buka/tutup Anastasia AI">
                    <img :src="'/img/pose_' + pose + '.png'" alt="Anastasia" class="w-full h-full rounded-full object-cover object-top">
                    <span class="absolute -bottom-0.5 -right-0.5 w-3 h-3 rounded-full ring-2 ring-white dark:ring-[#1a1a2e]"
                        :class="listening ? 'bg-red-500 animate-pulse' : (busy ? 'bg-amber-400 animate-pulse' : 'bg-emerald-500')"></span>
                </button>

                <div class="hidden sm:block w-28 shrink-0 leading-tight">
                    <p class="text-xs font-bold truncate">Anastasia AI</p>
                    <p class="text-[10px] text-gray-500 dark:text-gray-400 truncate" x-text="status"></p>
                </div>

                <input x-ref="input" x-model="input" @keydown.enter.prevent="send()" :disabled="busy" type="text" autocomplete="off"
                    placeholder="Perintah atau tanya apa saja… mis. maju pelan 3 detik"
                    class="flex-1 min-w-0 text-sm rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-[#2d2d44] text-gray-800 dark:text-gray-100 px-3 py-2 focus:outline-none focus:ring-2 focus:ring-indigo-500 disabled:opacity-60 transition">

                <button type="button" @click="toggleMic()" :disabled="!micSupported"
                    :title="micSupported ? 'Bicara' : 'Browser belum mendukung input suara (pakai Chrome/Edge)'"
                    :class="listening ? 'bg-red-500 text-white animate-pulse border-red-500' : 'bg-white dark:bg-[#1a1a2e] text-gray-600 dark:text-slate-300 border-gray-200 dark:border-gray-700 hover:border-indigo-500'"
                    class="w-9 h-9 shrink-0 flex items-center justify-center rounded-xl border disabled:opacity-40 transition">
                    <span class="material-symbols-outlined text-lg">mic</span>
                </button>

                <button type="button" @click="send()" :disabled="busy || !input.trim()"
                    class="w-9 h-9 shrink-0 flex items-center justify-center rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white disabled:opacity-40 transition" title="Kirim">
                    <span class="material-symbols-outlined text-lg">send</span>
                </button>

                <button type="button" @click="panicStop()"
                    class="h-9 px-3 shrink-0 flex items-center gap-1 rounded-xl bg-red-600 hover:bg-red-700 active:scale-95 text-white text-xs font-black tracking-wide transition"
                    title="Hentikan perahu & batalkan perintah AI (Esc)">
                    <span class="material-symbols-outlined text-base">stop_circle</span>
                    <span class="hidden sm:inline">STOP</span>
                </button>

                <div class="hidden sm:flex items-center gap-1 shrink-0">
                    <button type="button" @click="toggleMute()" class="w-8 h-8 flex items-center justify-center rounded-lg text-gray-500 dark:text-slate-400 hover:bg-gray-100 dark:hover:bg-gray-800" :title="muted ? 'Suara mati' : 'Suara hidup'">
                        <span class="material-symbols-outlined text-lg" x-text="muted ? 'volume_off' : 'volume_up'"></span>
                    </button>
                    <button type="button" @click="toggle3d()" class="w-8 h-8 flex items-center justify-center rounded-lg hover:bg-gray-100 dark:hover:bg-gray-800"
                        :class="show3d ? 'text-indigo-600 dark:text-indigo-300' : 'text-gray-400'" :title="show3d ? 'Sembunyikan karakter 3D' : 'Tampilkan karakter 3D'">
                        <span class="material-symbols-outlined text-lg">view_in_ar</span>
                    </button>
                    <button type="button" @click="toggle()" class="w-8 h-8 flex items-center justify-center rounded-lg text-gray-500 dark:text-slate-400 hover:bg-gray-100 dark:hover:bg-gray-800" :title="open ? 'Tutup panel' : 'Buka panel'">
                        <span class="material-symbols-outlined text-lg" x-text="open ? 'expand_more' : 'expand_less'"></span>
                    </button>
                </div>

                <!-- HP: tutup panel -->
                <button type="button" x-show="open" @click="toggle()" class="sm:hidden w-8 h-8 shrink-0 flex items-center justify-center rounded-lg text-gray-500 dark:text-slate-400">
                    <span class="material-symbols-outlined text-lg">close</span>
                </button>
            </div>
        </div>
    </div>
</div>
