<?php /* Library dan fungsi bersama: dipakai layout utama serta halaman Susun/Paparan */ ?>
    <!-- Urutan HARUS seperti ini: -->
    <script src="/assets/lib/jquery.min.js"></script>
    <script src="/assets/lib/bootstrap.bundle.min.js"></script>
    <script src="/assets/lib/axios.min.js"></script>
    <script src="/assets/lib/toastr.min.js"></script>
    <script src="/assets/lib/sweetalert2.all.min.js"></script>
    <script src="/assets/lib/socket.io.min.js"></script>

    <script>
    // ── Toastr config ──
    toastr.options = {
        positionClass: 'toast-bottom-right',
        timeOut: 3000,
        progressBar: true,
        closeButton: true,
        escapeHtml: true,
    };

    // ── Keamanan teks: pakai escHtml() setiap menaruh data ke innerHTML ──
    function escHtml(value) {
        return String(value ?? '').replace(/[&<>"']/g, (c) => ({
            '&': '&amp;',
            '<': '&lt;',
            '>': '&gt;',
            '"': '&quot;',
            "'": '&#39;'
        } [c]));
    }

    // ── CSRF & penanganan error API ──
    const CSRF_NAME = <?= js_value(csrf_token()) ?>;
    const CSRF_HASH = <?= js_value(csrf_hash()) ?>;
    axios.defaults.headers.common['X-CSRF-TOKEN'] = CSRF_HASH;
    axios.defaults.headers.common['X-Requested-With'] = 'XMLHttpRequest';

    axios.interceptors.response.use((res) => {
        // Server lama membalas 200 walau gagal, jadi status-nya tetap dicek
        if (res.data && res.data.status === 'error') {
            return Promise.reject(Object.assign(new Error(res.data.message), {
                response: res
            }));
        }
        return res;
    }, (err) => {
        if (err.response && err.response.status === 401) {
            window.location = '/auth/login';
        }
        return Promise.reject(err);
    });

    function apiError(err, fallback) {
        return err?.response?.data?.message || fallback;
    }

    // Aksi ubah/hapus dikirim sebagai POST + CSRF, bukan link biasa
    function postTo(url) {
        const form = document.createElement('form');
        form.method = 'POST';
        form.action = url;
        const input = document.createElement('input');
        input.type = 'hidden';
        input.name = CSRF_NAME;
        input.value = CSRF_HASH;
        form.appendChild(input);
        document.body.appendChild(form);
        form.submit();
    }

    // Tombol di topbar: jalankan langsung di Live Map, atau pindah dulu ke sana
    function openFromTopbar(fnName, param) {
        if (typeof window[fnName] === 'function') {
            window[fnName]();
        } else {
            window.location = '/dashboard?' + param + '=1';
        }
    }

    // ── Flash messages → Toastr ──
    <?php if (session()->getFlashdata('success')): ?>
    toastr.success(<?= js_value(session()->getFlashdata('success')) ?>);
    <?php endif; ?>
    <?php if (session()->getFlashdata('error')): ?>
    toastr.error(<?= js_value(session()->getFlashdata('error')) ?>);
    <?php endif; ?>

    // ── Socket.io Global Init ──
    // Default: komputer yang sama dengan alamat halaman ini, port 3000.
    // Bisa diganti lewat socket.url di .env
    const SOCKET_URL = <?= js_value(env('socket.url') ?: '') ?> ||
        `${window.location.protocol}//${window.location.hostname}:3000`;
    const MAP_CHANGED = <?= session()->getFlashdata('map_changed') ? 'true' : 'false' ?>;
    let socket = null;

    function initSocket() {
        socket = io(SOCKET_URL, {
            transports: ['websocket', 'polling'],
            reconnection: true,
            reconnectionDelay: 2000,
            // Minta tiket baru setiap kali (re)connect
            auth: (cb) => {
                axios.get('/api/socket-token')
                    .then((res) => cb({
                        token: res.data.token
                    }))
                    .catch(() => cb({
                        token: ''
                    }));
            },
        });

        let mapChangeSent = false;
        socket.on('connect', () => {
            window.setStatus && setStatus(true);
            // Peta baru saja diganti dari halaman ini: suruh layar lain memuat ulang
            if (MAP_CHANGED && !mapChangeSent) {
                mapChangeSent = true;
                socket.emit('map_changed', {});
            }
        });

        socket.on('disconnect', () => {
            window.setStatus && setStatus(false);
        });

        socket.on('connect_error', (err) => {
            window.setStatus && setStatus(false);
            // Ditolak server (tiket salah/kedaluwarsa) tidak otomatis dicoba ulang
            if (err.message === 'unauthorized') {
                setTimeout(() => socket.connect(), 5000);
            }
        });

        // Update jumlah user online di stats bar
        socket.on('online_count', (count) => {
            const el = document.getElementById('statOnline');
            if (el) el.textContent = count;
        });
    }

    </script>
