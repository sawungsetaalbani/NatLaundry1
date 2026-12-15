@extends('layouts.app')
@section('title', 'Pesanan - NAT Laundry')

@push('styles')
<link rel="stylesheet" href="{{ asset('css/pesanan.css') }}">
<link rel="stylesheet" href="{{ asset('css/beranda.css') }}">
@endpush

@section('content')
<div class="container">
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
</div>
@endsection

@push('scripts')
<script src="https://unpkg.com/lucide@latest"></script>
<script>
const $ = id => document.getElementById(id);

// =========================================
// 1. KODE TRACKING
// =========================================

const KODE = ambilKodeTracking();   // dari layout: ?kode= atau sesi

const URL_PESANAN = k => `/pesanan/kode/${encodeURIComponent(k)}`;
const URL_PDF     = k => `/pesanan/kode/${encodeURIComponent(k)}/export-pdf`;

if (!KODE) {
    location.replace('/');          // tanpa kode: tidak boleh masuk
} else {
    $('judul-kode').textContent = '#' + KODE;
    $('btn-riwayat').href = '/riwayat?kode=' + encodeURIComponent(KODE);
}

// =========================================
// 2. TANGGAL DAN FORMAT TAMPILAN
// =========================================

const NAMA_BULAN = ['Januari','Februari','Maret','April','Mei','Juni','Juli','Agustus','September','Oktober','November','Desember'];
const pad = n => String(n).padStart(2, '0');

(() => {
    const d = new Date();
    $('tgl-sekarang').textContent =
        `${d.getDate()} ${NAMA_BULAN[d.getMonth()]} ${d.getFullYear()} ${pad(d.getHours())}:${pad(d.getMinutes())}`;
})();

const tglF = s => {
    if (!s) return '-';
    const [t, j] = String(s).replace('T', ' ').split(' ');
    const tgl = t.slice(0, 10).split('-').reverse().join('/');
    return j ? `${tgl} ${j.slice(0, 5).replace(':', '.')}` : tgl;
};

// =========================================
// 3. DATA PELANGGAN DAN PESANAN
// =========================================

const namaPelanggan = x => x.pengguna?.nama_pengguna || x.pengguna?.nama || '';

const labelBayar = s => {
    const t = String(s || '');
    const lunas = /lunas/i.test(t) && !/belum/i.test(t);
    return `<span class="${lunas ? 'lunas' : 'belum'}">${esc(t.toUpperCase())}</span>`;
};

const labelJenis = x => {
    const l = (x.detail_pesanan || [])[0]?.layanan;
    const jenis = l?.jenis_layanan?.nama_jenis || '';
    const tipe = String(l?.tipe || x.paket || '').replace(/(\d)\s*x\s*(\d)/gi, '$1x$2');
    return [jenis, tipe].filter(Boolean).join(' - ').toUpperCase();
};

const baris = d => {
    const satuan = d.layanan?.satuan || '';
    const kg = /kg/i.test(satuan);
    return `
        <div class="detail">
            <span>Layanan</span>
            <span>${esc(d.layanan?.nama_layanan || '-')}</span>

            <span>${kg ? 'Berat' : 'Jumlah'}</span>
            <span>${esc(d.kuantitas)} ${esc(satuan)}</span>
        </div>`;
};

const kartu = x => `
    <article class="order">
        <div class="head">
            <div>
                <div class="name">${esc(namaPelanggan(x))}</div>
                <div class="sub">Pemesanan : ${tglF(x.tgl_pesanan || x.created_at)}</div>
            </div>
            <span class="badge">${esc(String(x.status_pesanan).toUpperCase())}</span>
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
    </article>`;

// =========================================
// 4. EXPORT PDF
// =========================================

$('btn-pdf').addEventListener('click', async e => {
    e.preventDefault();

    const btn = e.currentTarget;
    if (btn.dataset.sibuk) return;          // cegah klik ganda

    btn.dataset.sibuk = '1';
    btn.textContent = 'Menyiapkan...';

    try {
        await downloadFile(URL_PDF(KODE), `pesanan-${KODE}.pdf`);
    } catch (err) {
        Popup.tampil('error', 'Export Gagal', err.message || 'PDF gagal dibuat, coba lagi.', { tombol: 'Oke' });
    }

    delete btn.dataset.sibuk;
    btn.textContent = 'Export PDF';
});

// =========================================
// 5. MENGAMBIL DATA DARI API
// =========================================

(async () => {
    if (!KODE) return;

    const box = $('daftar');

    try {
        const res = await api(URL_PESANAN(KODE));
        const data = Array.isArray(res.data) ? res.data : (res.data ? [res.data] : []);

        // Kode valid: simpan di sesi, bersihkan alamat, tampilkan menu Pesanan
        try { sessionStorage.setItem('kode_pesanan', KODE); } catch (e) {}
        bersihkanUrlKode();
        sinkronMenuPesanan();

        box.innerHTML = data.map(kartu).join('') ||
            '<p>Pesanan dengan kode ini tidak ditemukan.</p>';

        lucide.createIcons();
    } catch (e) {
        if (e.status === 404) {
            hapusKodePesanan();
            box.innerHTML = '<p>Pesanan dengan kode ini tidak ditemukan.</p>';
            Popup.tampil('error', 'Kode Tidak Ditemukan',
                'Kode pesanan tidak ditemukan. Periksa kembali kodenya.',
                { tombol: 'Ke Beranda', aksi: () => location.replace('/') });
        } else {
            box.innerHTML = `<p style="color:#dc2626">${esc(e.message)}</p>`;
        }
    }
})();

lucide.createIcons();
</script>
@endpush
