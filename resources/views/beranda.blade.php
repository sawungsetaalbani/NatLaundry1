@extends('layouts.app')
@section('title', 'Beranda - NAT Laundry')

@push('styles')
<link rel="stylesheet" href="{{ asset('css/beranda.css') }}">
@endpush

@section('content')
<div class="container" id="beranda">

    {{-- HERO --}}
    <section class="hero">
        <div>
            <h1><b>Cucian Lebih Higienis,</b> Rapi Sempurna Tanpa Khawatir.</h1>
            <p>Pencucian khusus tanpa dicampur dengan cucian lain yang aman untuk segala jenis pakaian. Pakaian awet, rapi, dan wangi sepanjang hari.</p>
            <div class="hero-actions">
                <a href="{{ url('/layanan') }}" class="btn">Lihat Layanan</a>
                {{-- <a href="{{ url('/login') }}" class="join-link">
                    <span>Gabung sekarang!</span>
                    <span class="join-icon">
                        <i data-lucide="arrow-down-right"></i>
                    </span>
                </a> --}}
            </div>
        </div>
        <div class="hero-art">
            <img src="{{ asset('images/hero.png') }}" alt="Mesin cuci NAT Laundry" onerror="this.style.display='none'">
        </div>
    </section>

    {{-- FITUR (marquee) --}}
    @php
        $fitur = [
            ['washing-machine', '1 Mesin',       '1 Pelanggan'],
            ['hand',            'Request Cuci',  'Manual'],
            ['wind',            'Menggunakan',   'Setrika Uap'],
            ['shirt',           'Pakaian Rapi',  '& Wangi'],
            ['truck',           'Free Delivery', 'Radius 3km'],
        ];
    @endphp
    <section class="features" aria-label="Keunggulan NAT Laundry">
        <div class="features-track">
            @for ($g = 0; $g < 2; $g++)
                <div class="features-group" @if ($g) aria-hidden="true" @endif>
                    @for ($r = 0; $r < 2; $r++)
                        @foreach ($fitur as [$ikon, $baris1, $baris2])
                            <div class="feature">
                                <i data-lucide="{{ $ikon }}"></i>
                                <span>{{ $baris1 }}<br>{{ $baris2 }}</span>
                            </div>
                        @endforeach
                    @endfor
                </div>
            @endfor
        </div>
    </section>

    {{-- KODE TRACKING --}}
    <section class="tracking">
        <div class="tracking-heading">
            <h2>Kode Tracking</h2>
            <p>Masukkan kode dan pantau status cucian laundry Anda dengan mudah!</p>
        </div>
        <form id="form-redeem" class="tracking-form">
            <input id="kode-pesanan" type="text" placeholder="Input kode pesanan di sini" autocomplete="off" aria-label="Kode pesanan">
            <button id="btn-redeem" type="submit">
                <i data-lucide="ticket"></i>
                <span id="btn-redeem-text">Redeem</span>
            </button>
        </form>
    </section>

    {{-- LAYANAN --}}
    <section id="layanan">
        <div class="sec-head">
            <div class="sec-title">
                <img src="{{ asset('images/layananicon.png') }}" alt="Ikon layanan" onerror="this.style.display='none'">
                <div>
                    <h2>Layanan Kami</h2>
                    <p>Banyak pilihan, sesuaikan dengan kebutuhan Anda!</p>
                </div>
            </div>
            <div class="sec-actions">
                <a href="{{ url('/layanan') }}" class="btn">
                    Detail Layanan
                    <i data-lucide="arrow-up-right"></i>
                </a>
            </div>
        </div>
        <div id="layanan-grid" class="cards">
            <p class="loading-text">Memuat layanan...</p>
        </div>
    </section>

    {{-- ALUR LAUNDRY --}}
    <section id="alur">
        <div class="sec-head">
            <div class="sec-title">
                <img src="{{ asset('images/alur.png') }}" alt="Ikon alur" onerror="this.style.display='none'">
                <div>
                    <h2>Alur Cara Kerja</h2>
                    <p>Pengecekan mudah dan lebih aman!</p>
                </div>
            </div>
        </div>
        <div class="steps">
            <div class="step">
                <div class="pic">
                    <img src="{{ asset('images/Fresh Laundry Counter Exchange.png') }}" alt="Penyerahan pakaian">
                </div>
                <div class="txt">
                    <h4>Datang & Serahkan Pakaian</h4>
                    <p>Bawa pakaian kotor Anda langsung ke outlet kami. Kami akan mengecek dan menimbang pakaian Anda.</p>
                </div>
            </div>
            <span class="arrow">→</span>
            <div class="step">
                <div class="pic">
                    <img src="{{ asset('images/Tracking.png') }}" alt="">
                </div>
                <div class="txt">
                    <h4>Kode Tracking</h4>
                    <p>Dapatkan kode tracking setelah menyerahkan pakaian untuk mengecek status pesanan.</p>
                </div>
            </div>
            <span class="arrow">→</span>
            <div class="step">
                <div class="pic">
                    <img src="{{ asset('images/PantauViaWeb.png') }}" alt="Memantau pesanan melalui website">
                </div>
                <div class="txt">
                    <h4>Pantau via Web</h4>
                    <p>Cek status cucian melalui website kapan saja dan di mana pun Anda berada.</p>
                </div>
            </div>
            <span class="arrow">→</span>
            <div class="step">
                <div class="pic">
                    <img src="{{ asset('images/AmbilPakaian.png') }}" alt="Pengambilan pakaian">
                </div>
                <div class="txt">
                    <h4>Ambil Pakaian Rapi & Wangi</h4>
                    <p>Saat status pesanan Selesai, Anda bisa langsung mengambil pakaian yang sudah rapi dan harum.</p>
                </div>
            </div>
        </div>
    </section>

    {{-- KUNJUNGI KAMI --}}
    <section class="visit">
        <div class="visit-grid">
            <div class="visit-col-left">
                <div>
                    <h2>Kunjungi Kami</h2>
                    <p>Informasi kontak dan alamat laundry</p>
                </div>
                <div class="box">
                    <div class="operational-title">Jam Operasional</div>
                    <div class="hours">
                        <span>Senin - Sabtu</span>
                        <span>08.00 - 18.00</span>
                        <span>Minggu</span>
                        <span style="color: #8C3131;">Tutup</span>
                    </div>
                </div>
                <div class="contact">
                    <span class="ic">
                        <i data-lucide="phone"></i>
                    </span>
                    <div>Kontak<br><b style="font-size: 15px; font-weight: 600;">0813-8251-8435</b></div>
                </div>
            </div>

            <div class="visit-col-right">
                <div class="map">
                    <iframe src="https://maps.google.com/maps?q=-7.9146412,112.6340265&z=17&output=embed" loading="lazy" referrerpolicy="no-referrer-when-downgrade" allowfullscreen title="Lokasi NAT Laundry"></iframe>
                </div>
                <div class="box address">
                    <span class="address-icon">
                        <i data-lucide="map-pin"></i>
                    </span>
                    <div>
                        <b>Alamat</b>
                        <p>Gemurung, Tanjungtirto, Kec. Singosari, Kabupaten Malang, Jawa Timur 65153, Indonesia</p>
                        <a href="https://www.google.com/maps/search/?api=1&query=-7.9146412,112.6340265" target="_blank" rel="noopener" class="maplink">Buka di Google Maps →</a>
                    </div>
                </div>
            </div>
        </div>
    </section>

</div>
@endsection

@push('scripts')
{{-- ICON LUCIDE --}}
<script src="https://unpkg.com/lucide@latest"></script>
<script>
    lucide.createIcons();
</script>

<script>
// REDEEM KODE PESANAN
document.getElementById('form-redeem').addEventListener('submit', async (e) => {
    e.preventDefault();

    const input = document.getElementById('kode-pesanan');
    const btn = document.getElementById('btn-redeem');
    const txt = document.getElementById('btn-redeem-text');
    const kode = input.value.trim().toUpperCase();

    if (!kode) {
        Popup.tampil('warning', 'Kode Belum Diisi', 'Masukkan kode pesanan terlebih dahulu.', {
            tombol: 'Oke',
            aksi: () => input.focus()
        });
        return;
    }

    btn.disabled = true;
    txt.textContent = 'Memeriksa...';

    try {
        await api('/pesanan/kode/' + encodeURIComponent(kode));
        sessionStorage.setItem('kode_pesanan', kode);
        sinkronMenuPesanan();

        window.location.href = '/pesanan?kode=' + encodeURIComponent(kode);
    } catch (ex) {
        hapusKodePesanan();

        const tidakAda = ex.status === 404;
        Popup.tampil(
            'error',
            tidakAda ? 'Kode Tidak Ditemukan' : 'Terjadi Kesalahan',
            tidakAda
                ? 'Kode pesanan tidak ditemukan. Periksa kembali kodenya.'
                : (ex.message || 'Terjadi kesalahan, coba lagi.'),
            { tombol: 'Coba Lagi', aksi: () => { input.focus(); input.select(); } }
        );

        btn.disabled = false;
        txt.textContent = 'Redeem';
    }
});

// FORMAT NAMA PAKET DAN DURASI
const paketOf = (l) => {
    const nama = l.paket?.nama_paket || l.nama_paket || (typeof l.paket === 'string' ? l.paket : '');
    const durasi = l.paket?.durasi || l.durasi || '';
    return [nama, durasi].filter(Boolean).join(' ');
};

// AMBIL DATA LAYANAN DARI API
(async () => {
    const grid = document.getElementById('layanan-grid');

    try {
        const res = await api('/jenis-layanan');
        const list = res.data || [];

        if (!list.length) {
            grid.innerHTML = '<p class="loading-text">Belum ada layanan.</p>';
            return;
        }

        grid.innerHTML = list.slice(0, 3).map(j => {
            const paket = [...new Set((j.layanan || []).map(paketOf).filter(Boolean))];
            const item = paket.length
                ? paket
                : (j.layanan || []).slice(0, 3).map(l => l.nama_layanan).filter(Boolean);

            return `
                <div class="service">
                    <h3>${esc(j.nama_jenis)}</h3>
                    <ul>
                        ${item.length
                            ? item.map(t => `<li>${esc(t)}</li>`).join('')
                            : '<li>Belum ada layanan.</li>'}
                    </ul>
                </div>
            `;
        }).join('');
    } catch (e) {
        grid.innerHTML = `<p class="loading-text error-text">${esc(e.message)}</p>`;
    }
})();
</script>
@endpush
