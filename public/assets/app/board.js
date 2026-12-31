/**
 * Halaman Susun (operator) dan Paparan (proyektor).
 *
 * Satu skenario = daftar fase. Bentuk fase dijelaskan di app/Libraries/PhaseDocument.php.
 * Titik [a, b]: [x, y] skala 0..1 pada peta gambar, atau [lat, lng] pada Google Maps.
 * Semua yang tampil dihitung ulang ke piksel layar di render(), jadi ukuran unit
 * dan garis tetap sama walau peta diperbesar.
 */
(() => {
    'use strict';

    const B = window.BOARD;
    const MAP = B.map;
    const EDIT = B.mode === 'susun';
    const $ = (id) => document.getElementById(id);
    const stage = $('stage');
    const overlay = $('overlay');
    const layer = $('unitLayer');
    const clone = (v) => JSON.parse(JSON.stringify(v));
    const uid = () => Math.random().toString(36).slice(2, 10);
    const DAY = 1440;

    const SIDES = {
        kawan: { name: 'Kawan', color: '#1459A8', shape: 'M-25 -18H25V18H-25Z' },
        lawan: { name: 'Lawan', color: '#B92B1A', shape: 'M0 -27L27 0L0 27L-27 0Z' },
        netral: { name: 'Netral', color: '#2F6B3C', shape: 'M-20 -20H20V20H-20Z' },
    };
    const sideOf = (u) => SIDES[u.side] || SIDES.kawan;

    // ── Keadaan halaman ──
    let units = {}; // id → data unit dari server
    let phases = [];
    let revision = 0;
    let cur = 0;
    let shown = {}; // id → posisi yang sedang tampil (berubah saat animasi)
    let selected = null;
    let tool = 'geser';
    let drawType = 'panah';
    let drawColor = SIDES.kawan.color;
    let draft = null; // coretan yang sedang ditarik
    let measure = null; // [titik awal, titik akhir]
    let knots = 15;
    let recording = false;
    let playing = false;
    let anim = 0;

    // ════════════════════════════════════════
    // PETA: ubah titik ↔ piksel layar
    // ════════════════════════════════════════
    const view = { W: 1, H: 1, s: 1, x: 0, y: 0 };
    let gmap = null;
    let gproj = null;

    const clamp = (v, a, b) => Math.min(b, Math.max(a, v));

    function toScreen(p) {
        if (!MAP.google) return [view.x + p[0] * view.W * view.s, view.y + p[1] * view.H * view.s];
        const q = gproj && gproj.fromLatLngToContainerPixel(new google.maps.LatLng(p[0], p[1]));
        return q ? [q.x, q.y] : [-9999, -9999];
    }

    function toMap(x, y) {
        if (!MAP.google) {
            return [clamp((x - view.x) / (view.W * view.s), 0, 1), clamp((y - view.y) / (view.H * view.s), 0, 1)];
        }
        const q = gproj.fromContainerPixelToLatLng(new google.maps.Point(x, y));
        return [q.lat(), q.lng()];
    }

    const fitScale = () => Math.min(stage.clientWidth / view.W, stage.clientHeight / view.H);

    function fitMap() {
        view.s = fitScale();
        view.x = (stage.clientWidth - view.W * view.s) / 2;
        view.y = (stage.clientHeight - view.H * view.s) / 2;
        render();
    }

    function zoomAt(x, y, factor) {
        const min = fitScale() * 0.5;
        const s = clamp(view.s * factor, min, min * 24);
        view.x = x - (x - view.x) * (s / view.s);
        view.y = y - (y - view.y) * (s / view.s);
        view.s = s;
        render();
    }

    function initMap() {
        return MAP.google ? initGoogle() : initImage();
    }

    function initImage() {
        return new Promise((resolve, reject) => {
            const img = $('mapImage');
            img.onload = () => {
                view.W = img.naturalWidth;
                view.H = img.naturalHeight;
                img.style.width = view.W + 'px';
                let size = [stage.clientWidth, stage.clientHeight];
                fitMap();
                new ResizeObserver(() => {
                    // Pertahankan titik tengah dan perbesaran saat ukuran layar berubah
                    const [w, h] = size;
                    const old = Math.min(w / view.W, h / view.H);
                    const mid = [(w / 2 - view.x) / view.s, (h / 2 - view.y) / view.s];
                    size = [stage.clientWidth, stage.clientHeight];
                    view.s *= fitScale() / old;
                    view.x = size[0] / 2 - mid[0] * view.s;
                    view.y = size[1] / 2 - mid[1] * view.s;
                    render();
                }).observe(stage);
                resolve();
            };
            img.onerror = () => reject(new Error('Gambar peta tidak bisa dimuat.'));
            img.src = '/' + MAP.image;
        });
    }

    function initGoogle() {
        document.body.classList.add('google');
        return new Promise((resolve, reject) => {
            window.initGoogleMapsCallback = () => {
                gmap = new google.maps.Map($('gmap'), {
                    center: { lat: MAP.lat, lng: MAP.lng },
                    zoom: MAP.zoom || 10,
                    streetViewControl: false,
                    fullscreenControl: false,
                    mapTypeControl: false,
                });
                const o = new google.maps.OverlayView();
                o.onAdd = o.onRemove = () => {};
                o.draw = () => {
                    gproj = o.getProjection();
                    render();
                    resolve();
                };
                o.setMap(gmap);
                gmap.addListener('bounds_changed', () => o.draw());
            };
            const script = document.createElement('script');
            script.src = `https://maps.googleapis.com/maps/api/js?key=${encodeURIComponent(MAP.key)}&callback=initGoogleMapsCallback`;
            script.onerror = () => reject(new Error('Google Maps tidak bisa dimuat. Periksa koneksi internet.'));
            document.head.appendChild(script);
        });
    }

    // Jarak dalam mil laut. null bila skala peta gambar belum diatur.
    function distance(a, b) {
        if (MAP.google) {
            const r = Math.PI / 180;
            const h = Math.sin((b[0] - a[0]) * r / 2) ** 2 +
                Math.cos(a[0] * r) * Math.cos(b[0] * r) * Math.sin((b[1] - a[1]) * r / 2) ** 2;
            return 2 * 3440.065 * Math.asin(Math.min(1, Math.sqrt(h)));
        }
        return MAP.width_nm ? rawLength(a, b) * MAP.width_nm : null;
    }

    // Panjang relatif terhadap lebar peta gambar
    const rawLength = (a, b) => Math.hypot(b[0] - a[0], (b[1] - a[1]) * view.H / view.W);

    function pathDistance(points) {
        let sum = 0;
        for (let i = 1; i < points.length; i++) {
            const d = distance(points[i - 1], points[i]);
            if (d === null) return null;
            sum += d;
        }
        return sum;
    }

    // ════════════════════════════════════════
    // WAKTU & ANGKA
    // ════════════════════════════════════════
    const pad = (n) => String(n).padStart(2, '0');

    function timeLabel(m) {
        const d = Math.floor(m / DAY);
        const r = m - d * DAY;
        return `H${d ? (d > 0 ? '+' : '') + d : ''} pukul ${pad(Math.floor(r / 60))}.${pad(r % 60)}`;
    }

    const numText = (n) => n.toLocaleString('id-ID', { maximumFractionDigits: n < 10 ? 1 : 0 });

    function durationText(minutes) {
        const m = Math.round(minutes);
        const h = Math.floor(m / 60);
        return [h ? h + ' jam' : '', m % 60 || !h ? (m % 60) + ' menit' : ''].filter(Boolean).join(' ');
    }

    // ════════════════════════════════════════
    // GAMBAR ULANG
    // ════════════════════════════════════════
    const nodes = {};

    function unitSvg(u, size) {
        const s = sideOf(u);
        const body = u.icon_path ?
            `<image href="/${escHtml(u.icon_path)}" x="-15" y="-15" width="30" height="30"/>` :
            `<text text-anchor="middle" y="5" font-size="14" font-weight="600" fill="${s.color}">${escHtml((u.type_name || '?').slice(0, 3))}</text>`;
        return `<svg width="${size}" height="${size}" viewBox="-31 -31 62 62" aria-hidden="true">
            <path d="${s.shape}" fill="#fff" stroke="${s.color}" stroke-width="5" stroke-linejoin="round"/>${body}</svg>`;
    }

    // Paparan di TV/proyektor: ukuran ikut lebar layar (4,4%)
    const bigScreen = (min) => Math.max(min, innerWidth * 0.044);

    // Buat ulang tombol unit. Dipanggil saat daftar unit atau datanya berubah.
    function buildUnits() {
        const size = EDIT ? 50 : bigScreen(64);
        Object.values(nodes).forEach((n) => n.remove());
        Object.keys(nodes).forEach((k) => delete nodes[k]);
        Object.values(units).filter((u) => inScenario(u.id)).forEach((u) => {
            const n = document.createElement(EDIT ? 'button' : 'div');
            n.className = 'unit' + (u.id == selected ? ' on' : '');
            n.style.marginTop = -size / 2 + 'px';
            n.innerHTML = unitSvg(u, size) + `<span>${escHtml(u.name)}</span>`;
            if (EDIT) bindUnit(n, String(u.id));
            layer.appendChild(n);
            nodes[u.id] = n;
        });
    }

    const inScenario = (id) => phases.some((p) => p.pos[id]);

    function polyline(points) {
        return points.map((p, i) => (i ? 'L' : 'M') + p[0].toFixed(1) + ' ' + p[1].toFixed(1)).join('');
    }

    // Garis halus melewati titik-titik tengah
    function smooth(pts, closed) {
        if (pts.length < 3) return polyline(pts);
        const mid = (a, b) => [(a[0] + b[0]) / 2, (a[1] + b[1]) / 2];
        const f = (p) => p[0].toFixed(1) + ' ' + p[1].toFixed(1);
        if (closed) {
            let d = 'M' + f(mid(pts[pts.length - 1], pts[0]));
            pts.forEach((p, i) => { d += `Q${f(p)} ${f(mid(p, pts[(i + 1) % pts.length]))}`; });
            return d + 'Z';
        }
        let d = 'M' + f(pts[0]);
        for (let i = 1; i < pts.length - 1; i++) {
            d += `Q${f(pts[i])} ${f(i === pts.length - 2 ? pts[i + 1] : mid(pts[i], pts[i + 1]))}`;
        }
        return d;
    }

    function shapeSvg(s) {
        const pts = s.pts.map(toScreen);
        const wide = EDIT ? 1 : bigScreen(64) / 46;
        const c = s.color;
        const id = `data-shape="${escHtml(s.id)}"`;

        if (s.type === 'teks') {
            return `<text ${id} x="${pts[0][0]}" y="${pts[0][1]}" text-anchor="middle" font-family="Barlow Condensed, sans-serif"
                font-size="${22 * wide}" font-weight="600" fill="${c}" stroke="#fff" stroke-width="5" paint-order="stroke" stroke-linejoin="round">${escHtml(s.text)}</text>`;
        }
        if (s.type === 'area') {
            return `<path d="${smooth(pts, true)}" fill="#fff" fill-opacity=".25" stroke="#fff" stroke-opacity=".8" stroke-width="${6 * wide}"/>
                <path ${id} d="${smooth(pts, true)}" fill="${c}" fill-opacity=".25" stroke="${c}" stroke-width="${3 * wide}" stroke-dasharray="10 6"/>`;
        }
        let head = '';
        let line = pts;
        if (s.type === 'panah') {
            // Arah kepala panah diambil dari titik yang cukup jauh supaya tidak bergetar
            const L = 22 * wide;
            const end = pts[pts.length - 1];
            let from = pts[0];
            for (let i = pts.length - 2; i >= 0; i--) {
                if (Math.hypot(end[0] - pts[i][0], end[1] - pts[i][1]) > L) { from = pts[i]; break; }
            }
            const a = Math.atan2(end[1] - from[1], end[0] - from[0]);
            const at = (d, w) => [end[0] - Math.cos(a) * d + Math.sin(a) * w, end[1] - Math.sin(a) * d - Math.cos(a) * w];
            head = `<path ${id} d="${polyline([end, at(L, L * .62), at(L, -L * .62)])}Z" fill="${c}" stroke="#fff" stroke-width="${3 * wide}" paint-order="stroke" stroke-linejoin="round"/>`;
            line = pts.filter((p) => Math.hypot(end[0] - p[0], end[1] - p[1]) > L * .8);
            line.push(at(L * .8, 0));
            if (line.length < 2) line.unshift(pts[0]);
        }
        const w = (s.type === 'panah' ? 8 : 4) * wide;
        const d = smooth(line, false);
        return `<path ${id} d="${d}" fill="none" stroke="transparent" stroke-width="24"/>
            <path d="${d}" fill="none" stroke="#fff" stroke-width="${w + 4 * wide}" stroke-linejoin="round" pointer-events="none"/>
            <path ${id} d="${d}" fill="none" stroke="${c}" stroke-width="${w}" stroke-linecap="${s.type === 'panah' ? 'butt' : 'round'}" stroke-linejoin="round"/>${head}`;
    }

    // Jalur unit dari fase sebelumnya ke fase i
    function legPath(id, i) {
        const a = i > 0 ? phases[i - 1].pos[id] : null;
        const b = phases[i].pos[id];
        return a && b ? [a, ...(phases[i].via[id] || []), b] : null;
    }

    function render() {
        if (!phases.length) return;
        const p = phases[cur];

        if (!MAP.google) $('mapImage').style.transform = `translate(${view.x}px, ${view.y}px) scale(${view.s})`;

        let svg = p.draw.map(shapeSvg).join('');
        Object.keys(nodes).forEach((id) => {
            const at = shown[id];
            nodes[id].style.display = at ? '' : 'none';
            if (!at) return;
            const [x, y] = toScreen(at);
            nodes[id].style.transform = `translate(${x}px, ${y}px)`;

            const leg = legPath(id, cur);
            if (!leg) return;
            const on = EDIT && id === selected;
            const pts = leg.map(toScreen);
            // Alas putih supaya garis terbaca di peta gelap maupun terang
            svg += `<path d="${polyline(pts)}" fill="none" stroke="#fff" stroke-opacity=".8" stroke-width="${on ? 8 : 6}" stroke-linejoin="round"/>
                <path d="${polyline(pts)}" fill="none" stroke="${sideOf(units[id]).color}" stroke-width="${on ? 4 : 3}" stroke-dasharray="9 7"/>`;
            if (on && tool === 'rute') {
                svg += pts.slice(1, -1).map((q, n) =>
                    `<circle data-via="${n}" cx="${q[0]}" cy="${q[1]}" r="8" fill="#fff" stroke="#B3126A" stroke-width="3"/>`).join('');
            }
        });

        if (draft && draft.pts.length > 1) svg += shapeSvg(draft);
        if (measure) svg += measureSvg();
        overlay.innerHTML = svg;
    }

    function measureSvg() {
        const [a, b] = measure.map(toScreen);
        const nm = distance(measure[0], measure[1]);
        const text = nm === null ? 'Skala belum diatur' : `${numText(nm)} mil laut, ${durationText(nm / knots * 60)}`;
        const w = text.length * 8 + 16;
        const x = clamp((a[0] + b[0]) / 2, w / 2, Math.max(w / 2, stage.clientWidth - w / 2));
        const y = Math.max(34, (a[1] + b[1]) / 2 - 14);
        return `<path d="${polyline([a, b])}" stroke="#B3126A" stroke-width="3" fill="none"/>
            <circle cx="${a[0]}" cy="${a[1]}" r="5" fill="#B3126A"/><circle cx="${b[0]}" cy="${b[1]}" r="5" fill="#B3126A"/>
            <rect x="${x - w / 2}" y="${y - 20}" width="${w}" height="28" rx="5" fill="#B3126A"/>
            <text x="${x}" y="${y}" text-anchor="middle" font-size="15" font-weight="600" fill="#fff">${text}</text>`;
    }

    // ════════════════════════════════════════
    // PINDAH FASE & ANIMASI
    // ════════════════════════════════════════
    const still = matchMedia('(prefers-reduced-motion: reduce)');

    // Fungsi posisi sepanjang jalur, k = 0..1
    function along(points) {
        const len = [0];
        for (let i = 1; i < points.length; i++) {
            const [a, b] = [points[i - 1], points[i]];
            len.push(len[i - 1] + (MAP.google ? Math.hypot(b[0] - a[0], b[1] - a[1]) : rawLength(a, b)));
        }
        const total = len[len.length - 1];
        return (k) => {
            if (k >= 1 || !total) return points[points.length - 1];
            const d = k * total;
            let i = 1;
            while (i < len.length - 1 && len[i] < d) i++;
            const t = (d - len[i - 1]) / (len[i] - len[i - 1] || 1);
            return [0, 1].map((n) => points[i - 1][n] + (points[i][n] - points[i - 1][n]) * t);
        };
    }

    // Selesai (true) atau dibatalkan oleh perpindahan lain (false)
    function goTo(index, ms = 900) {
        const from = cur;
        const token = ++anim;
        cur = clamp(index, 0, phases.length - 1);
        measure = null;
        refresh();

        const target = phases[cur].pos;
        const moves = {};
        Object.keys(target).forEach((id) => {
            let mid = [];
            if (cur === from + 1) mid = phases[cur].via[id] || [];
            if (cur === from - 1) mid = [...(phases[from].via[id] || [])].reverse();
            moves[id] = along([shown[id] || target[id], ...mid, target[id]]);
        });
        const frame = (k) => {
            shown = {};
            Object.keys(moves).forEach((id) => { shown[id] = moves[id](k); });
            render();
        };

        return new Promise((resolve) => {
            if (!ms || still.matches) {
                frame(1);
                setTimeout(() => resolve(token === anim), ms ? 700 : 0);
                return;
            }
            const start = performance.now();
            const step = (now) => {
                if (token !== anim) return resolve(false);
                const k = clamp((now - start) / ms, 0, 1);
                frame(k < 0.5 ? 2 * k * k : 1 - 2 * (1 - k) ** 2);
                if (k < 1) requestAnimationFrame(step);
                else resolve(true);
            };
            requestAnimationFrame(step);
        });
    }

    // Hentikan animasi, tampilkan posisi akhir fase ini
    function settle() {
        anim++;
        shown = { ...phases[cur].pos };
        render();
    }

    async function playAll(speed, before) {
        if (playing) {
            playing = false;
            settle();
            refresh();
            return;
        }
        playing = true;
        if (cur >= phases.length - 1) {
            if (before) before(0, 0);
            await goTo(0, 0);
            await new Promise((r) => setTimeout(r, 600));
        }
        refresh();
        while (playing && cur < phases.length - 1) {
            if (before) before(cur + 1, speed);
            if (!await goTo(cur + 1, speed)) break;
            await new Promise((r) => setTimeout(r, 700)); // jeda singkat di tiap fase
        }
        playing = false;
        refresh();
    }

    // ════════════════════════════════════════
    // MEMUAT SKENARIO
    // ════════════════════════════════════════
    async function load() {
        const { data } = await axios.get(`/api/scenarios/${B.id}/phases`);
        units = {};
        data.units.forEach((u) => { units[u.id] = u; });
        revision = data.revision;
        phases = data.phases && data.phases.length ? data.phases : convertWaypoints(data);
        normalize();
        cur = clamp(cur, 0, phases.length - 1);
        shown = { ...phases[cur].pos };
        return data;
    }

    // Buang unit yang sudah dihapus, isi posisi yang kosong dari fase terdekat
    function normalize() {
        const asMap = (v) => (v && !Array.isArray(v) ? v : {});
        phases.forEach((p) => {
            p.pos = asMap(p.pos);
            p.via = asMap(p.via);
            p.draw = p.draw || [];
        });
        const ids = new Set(phases.flatMap((p) => Object.keys(p.pos)));
        ids.forEach((id) => {
            if (!units[id]) {
                phases.forEach((p) => { delete p.pos[id]; delete p.via[id]; });
                return;
            }
            let last = phases.find((p) => p.pos[id]).pos[id];
            phases.forEach((p) => {
                if (p.pos[id]) last = p.pos[id];
                else p.pos[id] = [...last];
            });
        });
    }

    const livePoint = (u) => {
        const p = MAP.google ? [u.lat, u.lng] : [u.pos_x, u.pos_y];
        return p[0] === null || p[1] === null ? null : p.map(Number);
    };

    // Skenario versi lama (daftar waypoint berjam) → fase per jam
    function convertWaypoints(data) {
        const key = MAP.google ? ['lat', 'lng'] : ['pos_x', 'pos_y'];
        const sec = (t) => t.split(':').reduce((s, v) => s * 60 + Number(v), 0) * (t.split(':').length < 3 ? 60 : 1);
        const start = sec(data.start_time || '08:00:00');
        const tracks = {};

        data.waypoints.forEach((w) => {
            if (!units[w.unit_id] || w[key[0]] === null || w[key[1]] === null) return;
            const track = tracks[w.unit_id] = tracks[w.unit_id] || [];
            let t = sec(w.scheduled_time);
            // Jam lebih kecil dari titik sebelumnya berarti lewat tengah malam
            if (!track.length && start - t > DAY * 30) t += DAY * 60;
            while (track.length && t < track[track.length - 1].t) t += DAY * 60;
            track.push({ t, p: [Number(w[key[0]]), Number(w[key[1]])], label: w.label || '' });
        });

        const times = [...new Set(Object.values(tracks).flat().map((w) => w.t))].sort((a, b) => a - b).slice(0, 100);
        if (!times.length) {
            const pos = {};
            Object.values(units).forEach((u) => { const p = livePoint(u); if (p) pos[u.id] = p; });
            return [{ id: uid(), name: 'Posisi awal', note: '', m: 480, pos, via: {}, draw: [] }];
        }

        let last = -Infinity;
        return times.map((t, n) => {
            const pos = {};
            const labels = new Set();
            Object.entries(tracks).forEach(([id, track]) => {
                let i = track.findIndex((w) => w.t >= t);
                if (i < 0) i = track.length - 1;
                const [b, a] = [track[i], track[i - 1]];
                if (b.t === t && b.label && !b.label.startsWith('History #')) labels.add(b.label);
                pos[id] = a && b.t > t ? along([a.p, b.p])((t - a.t) / (b.t - a.t)) : [...b.p];
            });
            last = Math.max(last + 1, Math.floor(t / 60));
            return { id: uid(), name: [...labels].join(', ').slice(0, 100) || 'Titik ' + (n + 1), note: '', m: last, pos, via: {}, draw: [] };
        });
    }

    // ════════════════════════════════════════
    // MODE SUSUN
    // ════════════════════════════════════════
    let undoStack = [];
    let redoStack = [];
    let dirty = false;
    let saving = false;
    let saveTimer = 0;
    let fieldMark = null; // satu langkah undo per kolom isian

    const snapshot = () => JSON.stringify({ phases, cur });

    // Panggil SEBELUM mengubah phases
    function mark(snap = snapshot()) {
        undoStack.push(snap);
        if (undoStack.length > 100) undoStack.shift();
        redoStack = [];
        fieldMark = null;
    }

    // Panggil SESUDAH mengubah phases
    function changed() {
        dirty = true;
        setSave('Menyimpan');
        clearTimeout(saveTimer);
        saveTimer = setTimeout(save, 700);
        refresh();
        render();
    }

    function timeTravel(from, to) {
        if (!from.length || recording) return;
        stopPlay();
        to.push(snapshot());
        const s = JSON.parse(from.pop());
        phases = s.phases;
        cur = s.cur;
        fieldMark = null;
        shown = { ...phases[cur].pos };
        anim++;
        buildUnits();
        changed();
    }

    function setSave(text, bad = false) {
        $('saveState').textContent = text;
        $('saveState').classList.toggle('bad', bad);
    }

    async function save() {
        if (saving) return; // disimpan lagi setelah yang ini selesai
        clearTimeout(saveTimer);
        saving = true;
        dirty = false;
        let retry = 0;
        try {
            const name = $('scenarioName').value.trim() || 'Tanpa nama';
            const { data } = await axios.post(`/api/scenarios/${B.id}/phases`, { name, revision, phases });
            revision = data.revision;
            if (!dirty) setSave('Tersimpan');
        } catch (e) {
            dirty = true;
            setSave('Belum tersimpan', true);
            const code = e.response && e.response.status;
            if (code === 409) {
                saving = false;
                return conflict();
            }
            if (code === 403) toastr.error('Sesi berubah. Muat ulang halaman lalu coba lagi.');
            else if (code) toastr.error(apiError(e, 'Skenario gagal disimpan.'));
            if (!code || code >= 500) retry = 5000; // jaringan putus: coba lagi sendiri
        }
        saving = false;
        if (retry) saveTimer = setTimeout(save, retry);
        else if (dirty && $('saveState').textContent === 'Menyimpan') save();
    }

    async function conflict() {
        const r = await Swal.fire({
            title: 'Diubah di layar lain',
            text: 'Orang lain menyimpan skenario ini lebih dulu. Mau pakai versi yang mana?',
            showDenyButton: true,
            allowOutsideClick: false,
            allowEscapeKey: false,
            confirmButtonText: 'Muat versi terbaru',
            denyButtonText: 'Timpa dengan versi saya',
            confirmButtonColor: '#F2B233',
            denyButtonColor: '#FF8A78',
        });
        if (r.isDenied) {
            const { data } = await axios.get(`/api/scenarios/${B.id}/phases`);
            revision = data.revision;
            return save();
        }
        dirty = false;
        location.reload();
    }

    // ── Unit ──
    function select(id) {
        selected = id;
        Object.keys(nodes).forEach((k) => nodes[k].classList.toggle('on', k === id));
        refresh();
        render();
    }

    const local = (e) => {
        const r = stage.getBoundingClientRect();
        return [e.clientX - r.left, e.clientY - r.top];
    };

    function bindUnit(node, id) {
        let drag = null;

        node.addEventListener('pointerdown', (e) => {
            if (e.button || tool === 'gambar' || tool === 'ukur') return;
            e.stopPropagation();
            if (playing) return;
            settle();
            select(id);
            if (tool === 'rute' || (tool === 'rekam' && !recording)) return;
            const at = toScreen(phases[cur].pos[id]);
            const p = local(e);
            drag = { off: [at[0] - p[0], at[1] - p[1]], start: p, snap: snapshot(), old: phases[cur].pos[id], trail: [], moved: false };
            node.setPointerCapture(e.pointerId);
        });

        node.addEventListener('pointermove', (e) => {
            if (!drag) return;
            const p = local(e);
            if (!drag.moved && Math.hypot(p[0] - drag.start[0], p[1] - drag.start[1]) < 4) return;
            drag.moved = true;
            const at = toMap(p[0] + drag.off[0], p[1] + drag.off[1]);
            drag.trail.push(at);
            phases[cur].pos[id] = at;
            shown[id] = at;
            render();
        });

        const end = () => {
            if (!drag) return;
            const d = drag;
            drag = null;
            if (!d.moved) return;
            if (recording) {
                // Jejak tarikan jadi rute menuju fase rekaman ini
                const path = simplify([d.old, ...d.trail], 4, 120).slice(1, -1);
                const via = phases[cur].via[id] || [];
                const again = phases[cur].rec && phases[cur].rec[id];
                phases[cur].via[id] = thin([...via, ...(again ? [d.old] : []), ...path], 190);
                (phases[cur].rec = phases[cur].rec || {})[id] = true;
            } else {
                mark(d.snap);
            }
            changed();
        };
        node.addEventListener('pointerup', end);
        node.addEventListener('pointercancel', end);

        node.addEventListener('keydown', (e) => {
            const step = { ArrowLeft: [-8, 0], ArrowRight: [8, 0], ArrowUp: [0, -8], ArrowDown: [0, 8] }[e.key];
            if (!step || playing) return;
            e.preventDefault();
            settle();
            mark();
            const p = toScreen(phases[cur].pos[id]);
            phases[cur].pos[id] = toMap(p[0] + step[0], p[1] + step[1]);
            shown[id] = phases[cur].pos[id];
            selected = id;
            changed();
        });
        node.addEventListener('click', () => { if (selected !== id) select(id); });
    }

    // Kurangi jumlah titik (Ramer-Douglas-Peucker), toleransi dalam piksel layar
    function simplify(points, tolerance, max) {
        const px = points.map(toScreen);
        const keep = new Set([0, points.length - 1]);
        const stack = [[0, points.length - 1]];
        while (stack.length) {
            const [a, b] = stack.pop();
            const [A, C] = [px[a], px[b]];
            const L = Math.hypot(C[0] - A[0], C[1] - A[1]);
            let far = -1;
            let best = tolerance;
            for (let i = a + 1; i < b; i++) {
                const d = L ? Math.abs((C[0] - A[0]) * (A[1] - px[i][1]) - (A[0] - px[i][0]) * (C[1] - A[1])) / L :
                    Math.hypot(px[i][0] - A[0], px[i][1] - A[1]);
                if (d > best) { best = d; far = i; }
            }
            if (far > 0) {
                keep.add(far);
                stack.push([a, far], [far, b]);
            }
        }
        return thin(points.filter((_, i) => keep.has(i)), max);
    }

    function thin(points, max) {
        if (points.length <= max) return points;
        return Array.from({ length: max }, (_, i) => points[Math.round(i * (points.length - 1) / (max - 1))]);
    }

    function joinUnit(id, point) {
        mark();
        phases.forEach((p) => { p.pos[id] = [...point]; });
        shown[id] = point;
        selected = String(id);
        buildUnits();
        changed();
    }

    const centerPoint = () => toMap(stage.clientWidth / 2, stage.clientHeight / 2);

    function leaveUnit(id) {
        mark();
        phases.forEach((p) => { delete p.pos[id]; delete p.via[id]; });
        delete shown[id];
        selected = null;
        buildUnits();
        changed();
    }

    async function setSide(id, side) {
        const u = units[id];
        if (u.side === side) return;
        try {
            await axios.post('/api/units/update/' + id, { name: u.name, side });
            u.side = side;
            if (socket && socket.connected) socket.emit('unit_edited', { unit_id: id, name: u.name, description: u.description || '', side });
            buildUnits();
            refresh();
            render();
        } catch (e) {
            toastr.error(apiError(e, 'Pihak unit gagal diubah.'));
        }
    }

    async function newUnit() {
        const { data } = await axios.get('/api/unit-types');
        if (!data.types.length) return toastr.warning('Tambahkan jenis unsur dulu di menu Unit Types.');
        const r = await Swal.fire({
            title: 'Unit baru',
            html: `<input id="nuName" class="swal2-input" maxlength="100" placeholder="Nama unit" aria-label="Nama unit">
                <select id="nuType" class="swal2-select" aria-label="Jenis unsur">${data.types.map((t) => `<option value="${t.id}">${escHtml(t.name)}</option>`).join('')}</select>
                <select id="nuSide" class="swal2-select" aria-label="Pihak">${Object.keys(SIDES).map((k) => `<option value="${k}">${SIDES[k].name}</option>`).join('')}</select>`,
            showCancelButton: true,
            confirmButtonText: 'Tambah',
            cancelButtonText: 'Batal',
            confirmButtonColor: '#F2B233',
            preConfirm: () => {
                const name = $('nuName').value.trim();
                if (!name) return Swal.showValidationMessage('Nama unit wajib diisi.');
                return { name, unit_type_id: $('nuType').value, side: $('nuSide').value };
            },
        });
        if (!r.isConfirmed) return;
        try {
            const at = centerPoint();
            // Unit dibuat di peta aktif, jadi peta skenario ini harus yang aktif
            const active = (await axios.get('/api/map/active')).data.map;
            if (!active || active.id != MAP.id) return toastr.warning('Aktifkan dulu peta skenario ini di Map Settings.');
            const res = await axios.post('/api/units/store', { ...r.value, ...(MAP.google ? { lat: at[0], lng: at[1] } : {}) });
            units[res.data.unit.id] = res.data.unit;
            joinUnit(res.data.unit.id, at);
            if (socket && socket.connected) socket.emit('unit_added', { name: res.data.unit.name });
        } catch (e) {
            toastr.error(apiError(e, 'Unit gagal ditambahkan.'));
        }
    }

    // ── Fase ──
    function addPhase(name) {
        settle();
        mark();
        const p = phases[cur];
        const next = phases[cur + 1];
        let m = p.m + 120;
        if (next) {
            m = p.m + Math.floor((next.m - p.m) / 2);
            if (m <= p.m) { // tidak ada celah: geser semua fase sesudahnya 1 jam
                m = p.m + 30;
                phases.slice(cur + 1).forEach((q) => { q.m += 60; });
            }
        }
        phases.splice(cur + 1, 0, { id: uid(), name: name || 'Fase ' + (phases.length + 1), note: '', m, pos: clone(p.pos), via: {}, draw: [] });
        // Rute lama fase sesudahnya berangkat dari posisi yang sama, jadi tetap berlaku
        cur++;
        shown = { ...phases[cur].pos };
        changed();
        const card = $('phaseList').children[cur];
        if (card) card.scrollIntoView({ inline: 'nearest', block: 'nearest' });
    }

    function removePhase() {
        if (phases.length < 2) return;
        settle();
        mark();
        phases.splice(cur, 1);
        if (phases[cur]) phases[cur].via = {}; // titik berangkatnya sudah berbeda
        cur = Math.min(cur, phases.length - 1);
        shown = { ...phases[cur].pos };
        changed();
    }

    // Tukar isi fase. Jamnya tetap di tempat supaya urutan waktu terjaga.
    function movePhase(dir) {
        const to = cur + dir;
        if (!phases[to]) return;
        settle();
        mark();
        const [a, b] = [phases[cur], phases[to]];
        [a.m, b.m] = [b.m, a.m];
        phases[to] = a;
        phases[cur] = b;
        const first = Math.min(cur, to);
        [first, first + 1, first + 2].forEach((i) => { if (phases[i]) phases[i].via = {}; });
        cur = to;
        shown = { ...phases[cur].pos };
        changed();
    }

    function setTime() {
        const day = parseInt($('fDay').value, 10);
        const [h, i] = $('fClock').value.split(':').map(Number);
        const m = day * DAY + h * 60 + i;
        const [prev, next] = [phases[cur - 1], phases[cur + 1]];
        if (!Number.isInteger(m) || Math.abs(m) > 500000) return refresh(true);
        if (m === phases[cur].m) return;
        if ((prev && m <= prev.m) || (next && m >= next.m)) {
            toastr.warning(prev && m <= prev.m ? `Harus setelah ${timeLabel(prev.m)}.` : `Harus sebelum ${timeLabel(next.m)}.`);
            return refresh(true);
        }
        mark();
        phases[cur].m = m;
        changed();
    }

    function setField(key, value) {
        const token = key + phases[cur].id;
        if (fieldMark !== token) {
            mark();
            fieldMark = token;
        }
        phases[cur][key] = value;
        changed();
    }

    function stopPlay() {
        if (!playing) return;
        playing = false;
        settle();
    }

    // ── Rekam ──
    function startRecording() {
        stopPlay();
        addPhase('Rekaman');
        recording = true;
        refresh();
    }

    function stopRecording() {
        if (!recording) return;
        recording = false;
        const moved = phases[cur].rec;
        delete phases[cur].rec;
        if (moved) {
            changed();
            toastr.success('Rekaman disimpan sebagai fase. Tekan Putar untuk melihatnya.');
        } else {
            timeTravel(undoStack, []); // tidak ada gerakan: batalkan fase kosongnya
            redoStack = [];
            refresh();
        }
    }

    // ── Alat ──
    const HINTS = {
        geser: 'Geser unit di peta. Posisinya langsung tersimpan di fase ini.',
        rute: 'Pilih unit, lalu klik titik belok di peta. Klik titiknya lagi untuk menghapus.',
        rekam: 'Tekan Mulai, lalu geser unit. Jalur tarikannya menjadi rute di fase baru.',
        gambar: 'Tarik di peta untuk menggambar di fase ini.',
        ukur: 'Tarik garis di peta untuk melihat jarak dan waktu tempuh.',
    };

    function setTool(t) {
        if (t !== 'rekam') stopRecording();
        tool = t;
        measure = null;
        document.body.className = document.body.className.replace(/\btool-\w+/g, '').trim() + ' tool-' + t;
        refresh();
        render();
    }

    function toolOptions() {
        const box = $('toolOptions');
        const btn = (attr, on, label, cls = '') => `<button ${attr} class="${cls}" aria-pressed="${on}">${label}</button>`;
        let html = '';
        if (tool === 'rekam') {
            html = `<button data-act="rec" class="rec">${recording ? 'Selesai merekam' : 'Mulai merekam'}</button>`;
        } else if (tool === 'gambar') {
            html = [['panah', 'Panah'], ['garis', 'Garis'], ['area', 'Area'], ['teks', 'Teks'], ['hapus', 'Hapus']]
                .map(([k, n]) => btn(`data-draw="${k}"`, drawType === k, n)).join('');
            if (drawType !== 'hapus') {
                html += [['Biru', SIDES.kawan.color], ['Merah', SIDES.lawan.color], ['Hijau', SIDES.netral.color], ['Hitam', '#10263B']]
                    .map(([n, c]) => `<button data-color="${c}" class="swatch" style="background:${c}" aria-label="${n}" aria-pressed="${drawColor === c}"></button>`).join('');
            }
        } else if (tool === 'ukur') {
            html = `<label>Kecepatan <input id="knots" type="number" min="1" max="2000" value="${knots}"> knot</label>`;
            if (!MAP.google) html += `<button data-act="scale">${MAP.width_nm ? 'Atur ulang skala' : 'Atur skala'}</button>`;
        }
        if (box.dataset.html === html) return;
        box.dataset.html = html;
        box.innerHTML = html;
    }

    async function setScale() {
        if (!measure) return toastr.info('Tarik dulu garis di atas skala peta atau jarak yang sudah diketahui.');
        const len = rawLength(measure[0], measure[1]);
        const r = await Swal.fire({
            title: 'Panjang garis ini?',
            input: 'text',
            inputLabel: 'Dalam mil laut (1 mil laut = 1,852 km)',
            inputAttributes: { inputmode: 'decimal' },
            showCancelButton: true,
            confirmButtonText: 'Simpan skala',
            cancelButtonText: 'Batal',
            confirmButtonColor: '#F2B233',
            inputValidator: (v) => (Number(String(v).replace(',', '.')) > 0 ? null : 'Isi dengan angka lebih dari 0.'),
        });
        if (!r.isConfirmed) return;
        const width = Number(r.value.replace(',', '.')) / len;
        try {
            await axios.post(`/api/map/${MAP.id}/scale`, { width_nm: width });
            MAP.width_nm = width;
            toastr.success('Skala peta tersimpan untuk semua skenario di peta ini.');
            refresh();
            render();
        } catch (e) {
            toastr.error(apiError(e, 'Skala gagal disimpan.'));
        }
    }

    // ── Panel ──
    function unitPanel() {
        const groups = Object.entries(SIDES).map(([k, s]) => {
            const list = Object.values(units).filter((u) => (SIDES[u.side] ? u.side : 'kawan') === k);
            if (!list.length) return '';
            return `<h2 style="color:${s.color}">${s.name}</h2>` + list.map((u) => {
                const inside = inScenario(u.id);
                return `<div class="unit-row ${String(u.id) === selected ? 'on' : ''} ${inside ? '' : 'out'}">
                    <button class="pick" data-unit="${u.id}" ${inside ? '' : 'disabled'}>${unitSvg(u, 28)}<span>${escHtml(u.name)}</span></button>
                    ${inside ? '' : `<button class="join" data-join="${u.id}" aria-label="Masukkan ${escHtml(u.name)}">Pakai</button>`}</div>`;
            }).join('');
        }).join('');
        $('unitGroups').innerHTML = groups || '<p>Belum ada unit di peta ini.</p>';

        const u = selected && units[selected] && inScenario(selected) ? units[selected] : null;
        if (!u) {
            $('unitInfo').innerHTML = '<div class="leg">Pilih unit untuk melihat jarak dan kecepatannya.</div>';
            return;
        }
        let leg = 'Titik awal di fase pertama';
        let knot = '';
        const path = legPath(selected, cur);
        if (path) {
            const nm = pathDistance(path);
            const min = phases[cur].m - phases[cur - 1].m;
            if (nm === null) leg = 'Atur skala di alat Ukur untuk melihat jarak';
            else {
                leg = `${numText(nm)} mil laut dalam ${durationText(min)}`;
                if (nm >= 0.05) knot = `Perlu ${numText(nm / (min / 60))} knot`;
            }
        }
        $('unitInfo').innerHTML = `<h2>${escHtml(u.name)}</h2><div class="leg">${leg}</div><div class="knot">${knot}</div>
            <div class="sides">${Object.entries(SIDES).map(([k, s]) => `<button data-side="${k}" aria-pressed="${sideOf(u) === s}">${s.name}</button>`).join('')}</div>
            <div class="acts">${(phases[cur].via[selected] || []).length ? '<button data-act="clear-route">Luruskan rute</button>' : ''}
            <button data-act="leave">Keluarkan</button></div>`;
    }

    function phaseCards() {
        const list = $('phaseList');
        const scroll = list.scrollLeft;
        list.innerHTML = phases.map((p, i) => `<button class="phase" data-phase="${i}" aria-pressed="${i === cur}">
            <small>${timeLabel(p.m)}</small><b>${escHtml(p.name || 'Fase ' + (i + 1))}</b></button>`).join('');
        list.scrollLeft = scroll;
    }

    // Samakan semua tombol dan isian dengan keadaan sekarang
    function refresh(force = false) {
        if (!EDIT) return caption();
        const p = phases[cur];
        phaseCards();
        unitPanel();
        toolOptions();
        document.querySelectorAll('[data-tool]').forEach((b) => b.setAttribute('aria-pressed', b.dataset.tool === tool));
        $('toolHint').textContent = recording ? 'Sedang merekam. Geser unit satu per satu, lalu tekan Selesai merekam.' : HINTS[tool];

        const put = (id, v) => { if (force || document.activeElement !== $(id)) $(id).value = v; };
        const day = Math.floor(p.m / DAY);
        const r = p.m - day * DAY;
        put('fName', p.name);
        put('fNote', p.note);
        put('fDay', day);
        put('fClock', pad(Math.floor(r / 60)) + ':' + pad(r % 60));

        $('btnPlay').textContent = playing ? 'Berhenti' : 'Putar';
        $('btnPlay').disabled = recording || phases.length < 2;
        $('btnUndo').disabled = !undoStack.length || recording;
        $('btnRedo').disabled = !redoStack.length || recording;
        $('btnLeft').disabled = recording || cur === 0;
        $('btnRight').disabled = recording || cur === phases.length - 1;
        $('btnDelPhase').disabled = recording || phases.length < 2;
        $('btnAddPhase').disabled = recording || phases.length >= 100;
    }

    function bindEditor() {
        document.addEventListener('click', (e) => {
            const b = e.target.closest('button');
            if (!b || b.disabled) return;
            const d = b.dataset;
            if (d.tool) setTool(d.tool);
            else if (d.draw) { drawType = d.draw; refresh(); }
            else if (d.color) { drawColor = d.color; refresh(); }
            else if (d.unit) select(d.unit);
            else if (d.join) joinUnit(d.join, livePoint(units[d.join]) || centerPoint());
            else if (d.side) setSide(selected, d.side);
            else if (d.phase) {
                stopRecording();
                playing = false;
                document.activeElement.blur();
                goTo(Number(d.phase));
            } else if (d.act === 'rec') recording ? stopRecording() : startRecording();
            else if (d.act === 'scale') setScale();
            else if (d.act === 'leave') leaveUnit(selected);
            else if (d.act === 'clear-route') {
                mark();
                delete phases[cur].via[selected];
                changed();
            }
        });

        $('btnPlay').onclick = () => playAll(Number($('fSpeed').value));
        $('btnAddPhase').onclick = () => { stopPlay(); addPhase(); };
        $('btnDelPhase').onclick = () => { stopPlay(); removePhase(); };
        $('btnLeft').onclick = () => { stopPlay(); movePhase(-1); };
        $('btnRight').onclick = () => { stopPlay(); movePhase(1); };
        $('btnUndo').onclick = () => timeTravel(undoStack, redoStack);
        $('btnRedo').onclick = () => timeTravel(redoStack, undoStack);
        $('btnNewUnit').onclick = () => { stopRecording(); newUnit(); };
        $('fName').oninput = (e) => setField('name', e.target.value);
        $('fNote').oninput = (e) => setField('note', e.target.value);
        $('fDay').onchange = setTime;
        $('fClock').onchange = setTime;
        $('scenarioName').oninput = () => changed();
        $('toolOptions').addEventListener('input', (e) => {
            if (e.target.id === 'knots' && Number(e.target.value) > 0) {
                knots = Number(e.target.value);
                render();
            }
        });
        $('btnPresent').onclick = async () => {
            stopRecording();
            if (dirty || saving) {
                while (saving) await new Promise((r) => setTimeout(r, 50));
                if (dirty) await save();
            }
            if (!dirty) location = `/scenarios/paparan/${B.id}?fase=${cur}`;
        };

        document.addEventListener('keydown', (e) => {
            if (!(e.ctrlKey || e.metaKey) || e.target.matches('input, textarea')) return;
            const k = e.key.toLowerCase();
            if (k === 'z' || k === 'y') {
                e.preventDefault();
                (k === 'y' || e.shiftKey) ? timeTravel(redoStack, undoStack) : timeTravel(undoStack, redoStack);
            }
        });
        window.addEventListener('beforeunload', (e) => { if (dirty || saving) e.preventDefault(); });
    }

    // ════════════════════════════════════════
    // SENTUHAN DI PETA: geser, cubit, gambar, ukur, rute
    // ════════════════════════════════════════
    function bindStage() {
        const fingers = new Map();

        if (!MAP.google) {
            stage.addEventListener('wheel', (e) => {
                e.preventDefault();
                const p = local(e);
                zoomAt(p[0], p[1], Math.exp(-clamp(e.deltaY, -120, 120) * 0.0022));
            }, { passive: false });
            $('zoomIn').onclick = () => zoomAt(stage.clientWidth / 2, stage.clientHeight / 2, 1.3);
            $('zoomOut').onclick = () => zoomAt(stage.clientWidth / 2, stage.clientHeight / 2, 1 / 1.3);
            $('zoomFit').onclick = fitMap;
        }

        // Posisi kursor: lat/lng di Google Maps, mil laut dari pojok kiri atas atau persen di peta gambar
        const pos = $('cursorPos');
        if (pos) {
            stage.addEventListener('pointermove', (e) => {
                const p = toMap(...local(e));
                if (MAP.google) pos.textContent = `${p[0].toFixed(4)}, ${p[1].toFixed(4)}`;
                else if (MAP.width_nm) pos.textContent = `X ${(p[0] * MAP.width_nm).toFixed(1)}  Y ${(p[1] * MAP.width_nm * view.H / view.W).toFixed(1)} mil laut`;
                else pos.textContent = `X ${(p[0] * 100).toFixed(1)}%  Y ${(p[1] * 100).toFixed(1)}%`;
            });
            stage.addEventListener('pointerleave', () => { pos.textContent = ''; });
        }

        overlay.addEventListener('pointerdown', (e) => {
            const p = local(e);
            fingers.set(e.pointerId, p);
            overlay.setPointerCapture(e.pointerId);
            if (fingers.size > 1) { // jari kedua: batalkan coretan, jadi cubit
                draft = null;
                return render();
            }
            if (!EDIT || e.button || playing) return;

            const via = e.target.dataset.via;
            const shape = e.target.dataset.shape;
            if (tool === 'rute') return routeClick(p, via);
            if (tool === 'gambar') {
                if (drawType === 'hapus') {
                    if (shape) {
                        mark();
                        phases[cur].draw = phases[cur].draw.filter((s) => s.id !== shape);
                        changed();
                    }
                } else if (drawType === 'teks') addText(toMap(p[0], p[1]));
                else draft = { id: uid(), type: drawType, color: drawColor, pts: [toMap(p[0], p[1])], text: '' };
            } else if (tool === 'ukur') measure = [toMap(p[0], p[1]), toMap(p[0], p[1])];
        });

        overlay.addEventListener('pointermove', (e) => {
            const old = fingers.get(e.pointerId);
            if (!old) return;
            const p = local(e);

            if (fingers.size === 2 && !MAP.google) {
                const other = [...fingers.entries()].find(([k]) => k !== e.pointerId)[1];
                const gap = (a) => Math.hypot(a[0] - other[0], a[1] - other[1]) || 1;
                view.x += (p[0] - old[0]) / 2;
                view.y += (p[1] - old[1]) / 2;
                fingers.set(e.pointerId, p);
                return zoomAt((p[0] + other[0]) / 2, (p[1] + other[1]) / 2, gap(p) / gap(old));
            }
            fingers.set(e.pointerId, p);
            if (draft) draft.pts.push(toMap(p[0], p[1]));
            else if (EDIT && tool === 'ukur' && measure) measure[1] = toMap(p[0], p[1]);
            else if (!MAP.google && (!EDIT || tool === 'geser' || tool === 'rekam' || tool === 'rute')) {
                view.x += p[0] - old[0];
                view.y += p[1] - old[1];
            }
            render();
        });

        const up = (e) => {
            fingers.delete(e.pointerId);
            if (draft) {
                const d = draft;
                draft = null;
                const px = d.pts.map(toScreen);
                const size = Math.max(...px.map((q) => Math.hypot(q[0] - px[0][0], q[1] - px[0][1])));
                if (size > 12) {
                    d.pts = simplify(d.pts, 3, 150);
                    mark();
                    phases[cur].draw.push(d);
                    changed();
                }
            }
            render();
        };
        overlay.addEventListener('pointerup', up);
        overlay.addEventListener('pointercancel', up);
    }

    function routeClick(p, via) {
        if (!selected || !inScenario(selected)) return toastr.info('Pilih unit dulu.');
        if (cur === 0) return toastr.info('Fase pertama tidak punya rute. Pindah ke fase berikutnya.');
        const list = phases[cur].via[selected] || [];
        if (via === undefined && list.length >= 190) return;
        mark();
        phases[cur].via[selected] = via !== undefined ? list.filter((_, i) => i !== Number(via)) : [...list, toMap(p[0], p[1])];
        changed();
    }

    async function addText(at) {
        const r = await Swal.fire({
            title: 'Teks di peta',
            input: 'text',
            inputAttributes: { maxlength: 100, 'aria-label': 'Teks di peta' },
            showCancelButton: true,
            confirmButtonText: 'Tambah',
            cancelButtonText: 'Batal',
            confirmButtonColor: '#F2B233',
        });
        const text = (r.value || '').trim();
        if (!r.isConfirmed || !text) return;
        mark();
        phases[cur].draw.push({ id: uid(), type: 'teks', color: drawColor, pts: [at], text });
        changed();
    }

    // ════════════════════════════════════════
    // MODE PAPARAN
    // ════════════════════════════════════════
    const params = new URLSearchParams(location.search);
    let leading = false; // layar ini yang memimpin
    let following = false; // layar ini mengikuti
    const STEP = 2500;

    function caption() {
        const p = phases[cur];
        $('capTime').textContent = timeLabel(p.m);
        $('capName').textContent = p.name || 'Fase ' + (cur + 1);
        $('capNote').textContent = p.note;
        $('capNote').hidden = !p.note;
        $('capCount').textContent = `${cur + 1} dari ${phases.length}`;
        $('capPrev').disabled = cur === 0;
        $('capNext').disabled = cur === phases.length - 1;
        $('capPlay').disabled = phases.length < 2;
        $('capPlay').textContent = playing ? 'Berhenti' : 'Putar semua';
        document.body.classList.toggle('follow', following);
    }

    function announce(index, ms) {
        if (!leading || !socket || !socket.connected) return;
        socket.emit('paparan_fase', { scenario_id: B.id, name: document.title.replace(/ \| TFG$/, ''), index, ms, revision });
    }

    function step(dir) {
        if (following) return;
        playing = false;
        const to = clamp(cur + dir, 0, phases.length - 1);
        if (to === cur) return settle();
        announce(to, STEP);
        goTo(to, STEP);
    }

    function bindPresenter() {
        $('capPrev').onclick = () => step(-1);
        $('capNext').onclick = () => step(1);
        $('capPlay').onclick = () => {
            const wasPlaying = playing;
            playAll(STEP, announce);
            if (wasPlaying) announce(cur, 0);
        };
        $('capHide').onclick = () => {
            const off = document.body.classList.toggle('no-caption');
            $('capHide').textContent = off ? 'Tampilkan teks' : 'Sembunyikan teks';
        };
        $('capFull').onclick = () => (document.fullscreenElement ? document.exitFullscreen() : document.documentElement.requestFullscreen());
        window.addEventListener('resize', () => { buildUnits(); render(); });
        document.addEventListener('fullscreenchange', () => {
            $('capFull').textContent = document.fullscreenElement ? 'Keluar layar penuh' : 'Layar penuh';
        });
        $('capClose').onclick = () => {
            if (leading && socket && socket.connected) socket.emit('paparan_tutup', {});
            setTimeout(() => { location = leading ? `/scenarios/susun/${B.id}` : '/scenarios'; }, 150);
        };

        // Papan ketik dan remote presentasi
        document.addEventListener('keydown', (e) => {
            if (e.target.closest('button') && (e.key === ' ' || e.key === 'Enter')) return;
            if (['ArrowRight', 'PageDown', ' '].includes(e.key)) { e.preventDefault(); step(1); }
            if (['ArrowLeft', 'PageUp'].includes(e.key)) { e.preventDefault(); step(-1); }
        });

        // Sembunyikan tombol pojok bila mouse diam
        let idle = 0;
        const wake = () => {
            document.body.classList.remove('idle');
            clearTimeout(idle);
            idle = setTimeout(() => document.body.classList.add('idle'), 4000);
        };
        ['pointermove', 'pointerdown', 'keydown'].forEach((n) => document.addEventListener(n, wake));
        wake();

        // Sinkron antar layar. Yang mengikuti tidak pernah mengirim balik.
        socket.on('paparan_fase', async (d) => {
            // Saat menyambung ulang, pemimpin menerima keadaannya sendiri
            if (d.scenario_id !== B.id) {
                if (B.canEdit && !following && !leading) return lead();
                location = `/scenarios/paparan/${d.scenario_id}?ikuti=1`;
                return;
            }
            if (B.canEdit && !following && !params.has('ikuti') && d.ms === 0 && !leading) {
                if (!params.has('fase')) await goTo(d.index, 0);
                return lead();
            }
            if (leading) toastr.info('Paparan diambil alih layar lain.');
            leading = false;
            following = true;
            playing = false;
            if (d.revision !== revision) {
                try { await load(); buildUnits(); } catch (e) { /* tetap pakai data yang ada */ }
            }
            goTo(d.index, d.ms);
        });
        socket.on('paparan_kosong', () => {
            if (following) return leaveFollow();
            if (B.canEdit && !params.has('ikuti')) lead();
        });
        socket.on('paparan_tutup', () => { if (following) leaveFollow(); });
        const sync = () => (leading ? announce(cur, 0) : socket.emit('paparan_sync'));
        socket.on('connect', sync);
        if (socket.connected) sync();
    }

    function lead() {
        leading = true;
        following = false;
        history.replaceState(null, '', location.pathname); // refresh melanjutkan fase terakhir
        announce(cur, 0);
        caption();
    }

    function leaveFollow() {
        location = '/dashboard';
    }

    // Redupkan peta, diingat per perangkat
    function bindTheme() {
        const root = document.documentElement;
        const label = () => { $('btnTheme').textContent = root.classList.contains('dark') ? 'Terangkan peta' : 'Redupkan peta'; };
        label();
        $('btnTheme').onclick = () => {
            const dark = root.classList.toggle('dark');
            try { localStorage.setItem('tfg_gelap', dark ? '1' : '0'); } catch (e) { /* tidak apa-apa */ }
            label();
        };
    }

    // ════════════════════════════════════════
    // MULAI
    // ════════════════════════════════════════
    toastr.options.positionClass = 'toast-top-center'; // jangan menutupi garis waktu
    bindTheme();
    (async () => {
        try {
            await initMap();
            cur = EDIT ? 0 : parseInt(params.get('fase'), 10) || 0;
            await load();
        } catch (e) {
            if (EDIT) setSave('Gagal memuat', true);
            toastr.error(apiError(e, e.message || 'Skenario gagal dimuat.'), '', { timeOut: 0 });
            return;
        }
        buildUnits();
        bindStage();
        if (EDIT) {
            bindEditor();
            setTool('geser');
            setSave('Tersimpan');
        } else {
            following = params.has('ikuti');
            caption();
            bindPresenter();
        }
        render();
    })();
})();
