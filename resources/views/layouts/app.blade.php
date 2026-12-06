
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'NAT Laundry')</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/global.css') }}">
    @stack('styles')
    @stack('head')
</head>
<body>
    @php
        $menuPublik = [
            ['/', 'Beranda', request()->is('/')],
            ['/layanan', 'Layanan', request()->is('layanan')],
            ['/pesanan', 'Pesanan', request()->is('pesanan')],
        ];
    @endphp

    {{-- NAVBAR --}}
    <header class="navbar">
        <span class="logo"><b style="font-style: normal;">NAT</b> Laundry</span>

        <input type="checkbox" id="menu-toggle" class="menu-toggle">
        <label for="menu-toggle" class="hamburger" aria-label="Buka menu">
            <span></span>
            <span></span>
            <span></span>
        </label>

        <nav>
            @foreach ($menuPublik as [$url, $nama, $aktif])
                <a href="{{ $url }}"
                   @if ($url === '/pesanan') data-menu-pesanan style="display:none" @endif>
                    @if ($aktif)
                        <b>{{ $nama }}</b>
                    @else
                        {{ $nama }}
                    @endif
                </a>
            @endforeach
        </nav>

        <div id="nav-auth" hidden></div>
    </header>

    <main>
        @yield('content')
    </main>

    {{-- FOOTER --}}
    <footer>
        <b>NAT Laundry | <i>Pakaian Wangi ya NAT Laundry Solusinya</i></b><br>
        Dikembangkan oleh Tim Capstone {{ date('Y') }}
    </footer>

    {{-- POPUP GLOBAL --}}
    <div id="popup" class="popup" role="dialog" aria-modal="true" aria-labelledby="popup-title">
        <div id="popup-box" class="popup-box">
            <div id="popup-icon" class="popup-icon"></div>
            <h2 id="popup-title" class="popup-title"></h2>
            <p id="popup-text" class="popup-text"></p>

            <div class="popup-actions">
                <button type="button" id="popup-batal" class="popup-btn ghost" hidden></button>
                <button type="button" id="popup-ok" class="popup-btn"></button>
            </div>
        </div>
    </div>

    <script src="/js/api.js"></script>

    <script>
        // =========================================
        // 1. SINKRONISASI MENU PESANAN
        // =========================================

        function sinkronMenuPesanan() {
            let kode = null;

            try {
                kode = sessionStorage.getItem('kode_pesanan');
            } catch (e) {}

            document.querySelectorAll('[data-menu-pesanan]').forEach(el => {
                el.style.display = kode ? '' : 'none';

                if (kode) {
                    el.href = '/pesanan?kode=' + encodeURIComponent(kode);
                }
            });
        }

        function hapusKodePesanan() {
            try {
                sessionStorage.removeItem('kode_pesanan');
                localStorage.removeItem('kode_pesanan');
            } catch (e) {}

            sinkronMenuPesanan();
        }

        sinkronMenuPesanan();
        window.addEventListener('pageshow', sinkronMenuPesanan);


        // =========================================
        // 2. POPUP GLOBAL
        // =========================================

        const Popup = (() => {
            const root = document.getElementById('popup');
            const box = document.getElementById('popup-box');
            const ikon = document.getElementById('popup-icon');
            const judul = document.getElementById('popup-title');
            const teks = document.getElementById('popup-text');
            const btnOk = document.getElementById('popup-ok');
            const btnBatal = document.getElementById('popup-batal');

            const IKON = {
                success: '<svg viewBox="0 0 24 24"><path d="M5 13l4 4L19 7"/></svg>',
                error: '<svg viewBox="0 0 24 24"><path d="M6 6l12 12M18 6L6 18"/></svg>',
                warning: '<svg viewBox="0 0 24 24"><path d="M12 6v8m0 4h.01"/></svg>'
            };

            let aksiTutup = null;

            function tutup() {
                root.classList.remove('show');
            }

            function tampil(tipe, judulTeks, isi, opsi = {}) {
                const {
                    tombol = 'Oke',
                    aksi = null,
                    batal = '',
                    aksiBatal = null
                } = opsi;

                ikon.className = 'popup-icon ' + tipe;
                ikon.innerHTML = IKON[tipe];

                judul.textContent = judulTeks;
                teks.textContent = isi;

                btnOk.className = 'popup-btn ' + tipe;
                btnOk.textContent = tombol;

                btnOk.onclick = () => {
                    tutup();
                    if (aksi) aksi();
                };

                btnBatal.hidden = !batal;
                btnBatal.textContent = batal;

                btnBatal.onclick = () => {
                    tutup();
                    if (aksiBatal) aksiBatal();
                };

                aksiTutup = batal ? btnBatal.onclick : tutup;

                box.classList.remove('pop', 'shake');
                void box.offsetWidth;
                box.classList.add(tipe === 'error' ? 'shake' : 'pop');

                root.classList.add('show');
                btnOk.focus();
            }

            root.addEventListener('click', e => {
                if (e.target === root && aksiTutup) {
                    aksiTutup();
                }
            });

            document.addEventListener('keydown', e => {
                if (e.key === 'Escape' && root.classList.contains('show') && aksiTutup) {
                    aksiTutup();
                }
            });

            return { tampil, tutup };
        })();


        // =========================================
        // 3. PENGAMAN NAVIGASI PESANAN & RIWAYAT
        // =========================================

        @if (request()->is('pesanan') || request()->is('riwayat'))

        (() => {
            let izinKeluar = false;
            let halamanTracking = location.href;

            // Cek apakah URL termasuk bagian tracking
            function halamanTrackingUrl(url) {
                return url.origin === location.origin &&
                    /^\/(pesanan|riwayat)(\/|$)/.test(url.pathname);
            }

            // Menampilkan konfirmasi keluar
            function konfirmasiKeluar(lanjut) {
                Popup.tampil(
                    'warning',
                    'Tinggalkan Halaman Pesanan?',
                    'Kode tracking akan dihapus dari sesi ini dan menu Pesanan akan disembunyikan. Anda perlu memasukkan kode lagi untuk melihat pesanan.',
                    {
                        tombol: 'Ya, Keluar',
                        aksi: lanjut,
                        batal: 'Tetap Disini'
                    }
                );
            }

            // Menyiapkan riwayat browser untuk pengamanan tombol Back
            if (!history.state || !history.state.jagaTracking) {
                history.pushState(
                    { ...(history.state || {}), jagaTracking: true },
                    '',
                    location.href
                );
            }

            // =====================================
            // A. KLIK LINK / MENU
            // =====================================

            document.addEventListener('click', e => {
                const a = e.target.closest('a[href]');

                if (
                    !a ||
                    a.target === '_blank' ||
                    e.ctrlKey ||
                    e.metaKey ||
                    e.shiftKey ||
                    e.altKey
                ) {
                    return;
                }

                const url = new URL(a.href, location.href);

                // Abaikan link ke luar website
                if (url.origin !== location.origin) return;

                // Pesanan dan Riwayat dianggap satu bagian
                if (halamanTrackingUrl(url)) return;

                // Abaikan link yang masih di halaman yang sama
                if (
                    url.pathname === location.pathname &&
                    url.search === location.search
                ) {
                    return;
                }

                // Hanya halaman di luar tracking yang dikonfirmasi
                e.preventDefault();

                konfirmasiKeluar(() => {
                    izinKeluar = true;
                    hapusKodePesanan();
                    location.href = url.href;
                });
            });

            // =====================================
            // B. TOMBOL BACK BROWSER
            // =====================================

            window.addEventListener('popstate', () => {
                // Jika sudah diizinkan keluar, lanjutkan
                if (izinKeluar) return;

                // Kembali ke Pesanan/Riwayat tidak perlu konfirmasi
                const urlTujuan = new URL(location.href);

                if (halamanTrackingUrl(urlTujuan)) {
                    halamanTracking = location.href;
                    return;
                }

                // Jika keluar dari bagian tracking,
                // kembalikan posisi browser ke halaman sebelumnya
                history.pushState(
                    { jagaTracking: true },
                    '',
                    halamanTracking
                );

                konfirmasiKeluar(() => {
                    izinKeluar = true;
                    hapusKodePesanan();
                    history.back();
                });
            });

        })();

        @endif
    </script>

    @stack('scripts')
</body>
</html>
