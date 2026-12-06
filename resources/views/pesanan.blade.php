
@extends('layouts.app')
@section('title', 'Pesanan - NAT Laundry')

@push('styles')
<link rel="stylesheet" href="{{ asset('css/pesanan.css') }}">
<link rel="stylesheet" href="{{ asset('css/beranda.css') }}">
@endpush

@section('content')
<main class="container">
    <div class="top">
        <div>
            <h1><b>Pesanan</b> <span id="judul-kode"></span></h1>
            <div class="date">
                <i data-lucide="calendar-days"></i>
                <span id="tgl-sekarang"></span>
            </div>
        </div>

        <div class="acts">
            <a href="#" id="btn-pdf" class="btn pdf">Export PDF</a>
            <a href="/riwayat" id="btn-riwayat" class="btn">Riwayat Pesanan</a>
        </div>
    </div>

    <section class="orders" id="daftar">
        <p>Memuat pesanan...</p>
    </section>
</main>
@endsection

@push('scripts')
<script>
// =========================================
// 1. KODE TRACKING
// =========================================

let KODE = (
    new URLSearchParams(location.search).get('kode') || ''
).trim().toUpperCase();

// Jika kode tidak ada di URL, ambil dari session
if (!KODE) {
    try {
        KODE = (sessionStorage.getItem('kode_pesanan') || '')
            .trim()
            .toUpperCase();
    } catch (e) {}
}

// Endpoint API
const URL_PESANAN = k =>
    `/pesanan/kode/${encodeURIComponent(k)}`;

const URL_PDF = k =>
    `/pesanan/kode/${encodeURIComponent(k)}/export-pdf`;

// Jika tidak ada kode, kembali ke beranda
if (!KODE) {
    location.replace('/');
} else {
    document.getElementById('judul-kode').textContent = '#' + KODE;

    document.getElementById('btn-riwayat').href =
        '/riwayat?kode=' + encodeURIComponent(KODE);
}


// =========================================
// 2. TANGGAL DAN FORMAT TAMPILAN
// =========================================

const $ = id => document.getElementById(id);

const NAMA_BULAN = [
    'Januari', 'Februari', 'Maret', 'April',
    'Mei', 'Juni', 'Juli', 'Agustus',
    'September', 'Oktober', 'November', 'Desember'
];

const pad = n => String(n).padStart(2, '0');

// Tanggal dan jam saat ini
(() => {
    const d = new Date();

    $('tgl-sekarang').textContent =
        `${d.getDate()} ${NAMA_BULAN[d.getMonth()]} ${d.getFullYear()} ` +
        `${pad(d.getHours())}:${pad(d.getMinutes())}`;
})();

// Format tanggal pesanan
const tglF = s => {
    if (!s) return '-';

    const [t, j] = String(s).replace('T', ' ').split(' ');
    const tgl = t.slice(0, 10).split('-').reverse().join('/');

    return j
        ? `${tgl} ${j.slice(0, 5).replace(':', '.')}`
        : tgl;
};


// =========================================
// 3. DATA PELANGGAN DAN PESANAN
// =========================================

const namaPelanggan = x =>
    x.pengguna?.nama_pengguna ||
    x.pengguna?.nama ||
    '';

const labelBayar = s => {
    const t = String(s || '');
    const lunas = /lunas/i.test(t) && !/belum/i.test(t);

    return `<span${lunas ? '' : ' class="belum"'}>${esc(t.toUpperCase())}</span>`;
};

// Jenis layanan dan paket
const labelJenis = x => {
    const l = (x.detail_pesanan || [])[0]?.layanan;

    const jenis = l?.jenis_layanan?.nama_jenis || '';

    const tipe = String(l?.tipe || x.paket || '')
        .replace(/(\d)\s*x\s*(\d)/gi, '$1x$2');

    return [jenis, tipe]
        .filter(Boolean)
        .join(' - ')
        .toUpperCase();
};

// Detail layanan
const baris = d => {
    const satuan = d.layanan?.satuan || '';
    const kg = /kg/i.test(satuan);

    return `
        <div class="detail">
            <span>Layanan</span>
            <span>${esc(d.layanan?.nama_layanan || '-')}</span>

            <span>${kg ? 'Berat' : 'Jumlah'}</span>
            <span>${esc(d.kuantitas)} ${esc(satuan)}</span>
        </div>
    `;
};

// Kartu pesanan
const kartu = x => `
    <article class="order">
        <div class="head">
            <div>
                <div class="name">${esc(namaPelanggan(x))}</div>
                <div class="sub">
                    Pemesanan : ${tglF(x.tgl_pesanan || x.created_at)}
                </div>
            </div>

            <span class="badge">
                ${esc(String(x.status_pesanan).toUpperCase())}
            </span>
        </div>

        <div class="line">
            ${labelBayar(x.status_pembayaran)}
            <span>${esc(labelJenis(x))}</span>
        </div>

        ${(x.detail_pesanan || []).map(baris).join('') ||
            '<div class="detail"><span>Layanan</span><span>-</span></div>'}

        <div class="total">
            <span>Total Harga</span>
            <b>${rupiah(x.total_harga)}</b>
        </div>
    </article>
`;


// =========================================
// 4. EXPORT PDF
// =========================================

$('btn-pdf').addEventListener('click', async e => {
    e.preventDefault();

    try {
        await downloadFile(
            URL_PDF(KODE),
            `pesanan-${KODE}.pdf`
        );
    } catch (err) {
        alert(err.message);
    }
});


// =========================================
// 5. SINKRONISASI MENU PESANAN
// =========================================

const tampilMenu = ya => {
    document.querySelectorAll('[data-menu-pesanan]').forEach(el => {
        el.style.display = ya ? '' : 'none';

        if (ya) {
            el.href = '/pesanan?kode=' + encodeURIComponent(KODE);
        }
    });
};


// =========================================
// 6. MENGAMBIL DATA DARI API
// =========================================

(async () => {
    const box = $('daftar');

    try {
        const res = await api(URL_PESANAN(KODE));

        // Mendukung respons berupa objek maupun array
        const data = Array.isArray(res.data)
            ? res.data
            : (res.data ? [res.data] : []);

        // Simpan kode tracking jika valid
        try {
            sessionStorage.setItem('kode_pesanan', KODE);
        } catch (e) {}

        // Tampilkan menu Pesanan
        tampilMenu(true);

        // Tampilkan daftar pesanan
        box.innerHTML = data.map(kartu).join('') ||
            '<p>Pesanan dengan kode ini tidak ditemukan.</p>';

    } catch (e) {
        if (e.status === 404) {
            sessionStorage.removeItem('kode_pesanan');

            tampilMenu(false);

            box.innerHTML =
                '<p>Pesanan dengan kode ini tidak ditemukan.</p>';
        } else {
            box.innerHTML =
                `<p style="color:#dc2626">${esc(e.message)}</p>`;
        }
    }
})();
</script>
@endpush
