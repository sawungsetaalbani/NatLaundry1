@extends('layouts.app')
@section('title', 'Riwayat Pesanan - NAT Laundry')

@push('styles')
<link rel="stylesheet" href="{{ asset('css/pesanan.css') }}">
<link rel="stylesheet" href="{{ asset('css/beranda.css') }}">
@endpush

@section('content')
<div class="container">
    <div class="title-row">
        <a href="/pesanan" id="btn-kembali" class="back" aria-label="Kembali">
            <i data-lucide="chevron-left"></i>
        </a>
        <h1><b>Riwayat</b> Pesanan</h1>
    </div>

    <div class="top-row">
        <div class="customer-box">
            <div>
                <i data-lucide="users"></i>
                <p>
                    <b id="info-nama">-</b><br>
                    <span id="info-telp">-</span>
                </p>
            </div>

            <div>
                <b>Alamat</b>
                <p id="info-alamat">-</p>
            </div>
        </div>

        <form class="search" onsubmit="return false">
            <a href="#" id="btn-pdf" class="btn pdf">
                <i data-lucide="download"></i> Export PDF
            </a>

            <input
                type="search"
                id="cari"
                placeholder="Cari riwayat berdasarkan layanan & status pesanan"
            >
        </form>
    </div>

    <hr style="border:1px dashed #9db6d3; margin-bottom: 50px;">

    <form class="filter" onsubmit="return false">
        <label for="bulan">Filter berdasarkan bulan</label>
        <select id="bulan"></select>
    </form>

    <div class="meta">
        <span class="total-data" id="total">TOTAL DATA : 0 DATA</span>

        <div class="pager">
            <span>
                Halaman <b id="p-sekarang">1</b>
                dari <b id="p-total">1</b>
            </span>

            <label for="per">Item per halaman</label>

            <select id="per">
                <option selected>5</option>
                <option>10</option>
                <option>20</option>
            </select>

            <a class="back" href="#" id="prev" aria-label="Sebelumnya">
                <i data-lucide="chevron-left"></i>
            </a>

            <a class="back" href="#" id="next" aria-label="Selanjutnya">
                <i data-lucide="chevron-right"></i>
            </a>
        </div>
    </div>

    <section class="history" id="daftar">
        <p>Memuat riwayat...</p>
    </section>
</div>
@endsection

@push('scripts')
<script src="https://unpkg.com/lucide@latest"></script>
<script>
// =========================================
// 1. KODE TRACKING DAN ENDPOINT
// =========================================

const $ = id => document.getElementById(id);

const KODE = ambilKodeTracking();   // dari layout: ?kode= atau sesi

const URL_RIWAYAT = k => `/pesanan/kode/${encodeURIComponent(k)}/riwayat`;
const URL_PDF     = k => `/pesanan/kode/${encodeURIComponent(k)}/riwayat/export-pdf`;

if (!KODE) {
    location.replace('/');          // tanpa kode: tidak boleh masuk
} else {
    $('btn-kembali').href = '/pesanan?kode=' + encodeURIComponent(KODE);
}


// =========================================
// 2. FORMAT TANGGAL DAN DATA PELANGGAN
// =========================================

const NAMA_BULAN = [
    'Januari', 'Februari', 'Maret', 'April',
    'Mei', 'Juni', 'Juli', 'Agustus',
    'September', 'Oktober', 'November', 'Desember'
];

const tglF = s => {
    if (!s) return '-';

    const [t, j] = String(s).replace('T', ' ').split(' ');
    const tgl = t.slice(0, 10).split('-').reverse().join('/');

    return j ? `${tgl} ${j.slice(0, 5).replace(':', '.')}` : tgl;
};

let pelanggan = {};

const namaPelanggan = x =>
    x.pengguna?.nama_pengguna ||
    pelanggan.nama_pengguna ||
    '';


// =========================================
// 3. FORMAT STATUS DAN LAYANAN
// =========================================

const labelBayar = s => {
    const t = String(s || '');
    const lunas = /lunas/i.test(t) && !/belum/i.test(t);

    return `<span class="${lunas ? 'lunas' : 'belum'}">${esc(t.toUpperCase())}</span>`;
};

const labelJenis = x => {
    const l = (x.detail_pesanan || [])[0]?.layanan;

    const jenis =
        l?.jenis_layanan?.nama_jenis ||
        l?.jenis?.nama_jenis ||
        '';

    const tipe = String(
        l?.tipe ||
        x.paket ||
        x.paket_layanan?.nama_paket ||
        ''
    ).replace(/(\d)\s*x\s*(\d)/gi, '$1x$2');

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


// =========================================
// 4. MEMBUAT KARTU RIWAYAT
// =========================================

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
// 5. FILTER, PENCARIAN, DAN PAGINATION
// =========================================

let semua = [];
let halaman = 1;

$('bulan').innerHTML =
    '<option value="0">Semua bulan</option>' +
    NAMA_BULAN.map((nama, i) => `<option value="${i + 1}">${nama}</option>`).join('');

const bulanDipilih = () => parseInt($('bulan').value, 10) || 0;

function tampil() {
    const kata = $('cari').value.trim().toLowerCase();
    const perHal = parseInt($('per').value, 10);
    const bln = bulanDipilih();

    const hasil = semua.filter(x => {
        const tanggal = String(x.tgl_pesanan || x.created_at).slice(0, 10);

        // Filter bulan
        if (bln && parseInt(tanggal.slice(5, 7), 10) !== bln) return false;

        if (kata) {
            const teks = [
                x.status_pesanan,                                    // status pesanan
                ...(x.detail_pesanan || []).flatMap(d => [
                    d.layanan?.nama_layanan,                         // nama layanan, mis. "Setrika"
                    d.layanan?.jenis_layanan?.nama_jenis,            // jenis, mis. "Cuci Kiloan"
                ]),
            ].join(' ').toLowerCase();

            if (!teks.includes(kata)) return false;
        }

        return true;
    });

    // Pagination
    const totalHal = Math.max(1, Math.ceil(hasil.length / perHal));
    halaman = Math.min(halaman, totalHal);

    const potong = hasil.slice((halaman - 1) * perHal, halaman * perHal);

    $('total').textContent = `TOTAL DATA : ${hasil.length} DATA`;
    $('daftar').innerHTML = potong.map(kartu).join('') || '<p>Tidak ada riwayat pesanan.</p>';
    $('p-sekarang').textContent = halaman;
    $('p-total').textContent = totalHal;

    [['prev', halaman <= 1], ['next', halaman >= totalHal]].forEach(([id, mati]) => {
        $(id).style.opacity = mati ? '.4' : '';
        $(id).style.pointerEvents = mati ? 'none' : '';
    });
}


// =========================================
// 6. EXPORT PDF
// =========================================

$('btn-pdf').addEventListener('click', async e => {
    e.preventDefault();

    const btn = e.currentTarget;
    if (btn.dataset.sibuk) return;          // cegah klik ganda

    const bln = bulanDipilih();

    if (!bln) {
        Popup.tampil('warning', 'Pilih Bulan Dulu', 'Pilih bulan terlebih dahulu untuk Export PDF.', { tombol: 'Oke' });
        return;
    }

    // Tahun terbaru yang punya data di bulan yang dipilih
    const tahunAda = semua
        .map(x => String(x.tgl_pesanan || x.created_at).slice(0, 10))
        .filter(t => parseInt(t.slice(5, 7), 10) === bln)
        .map(t => parseInt(t.slice(0, 4), 10));

    const thn = tahunAda.length ? Math.max(...tahunAda) : new Date().getFullYear();
    const bln2 = String(bln).padStart(2, '0');

    btn.dataset.sibuk = '1';
    const isiAsli = btn.innerHTML;
    btn.textContent = 'Menyiapkan...';

    try {
        await downloadFile(
            `${URL_PDF(KODE)}?bulan=${bln}&tahun=${thn}`,
            `riwayat-transaksi-${thn}-${bln2}.pdf`
        );
    } catch (err) {
        Popup.tampil('error', 'Export Gagal', err.message || 'PDF gagal dibuat, coba lagi.', { tombol: 'Oke' });
    }

    delete btn.dataset.sibuk;
    btn.innerHTML = isiAsli;
    lucide.createIcons();                   // ikon unduh dibuat ulang
});


// =========================================
// 7. EVENT LISTENER
// =========================================

$('cari').addEventListener('input', () => { halaman = 1; tampil(); });
$('per').addEventListener('change', () => { halaman = 1; tampil(); });
$('bulan').addEventListener('change', () => { halaman = 1; tampil(); });

$('prev').addEventListener('click', e => {
    e.preventDefault();
    if (halaman > 1) { halaman--; tampil(); }
});

$('next').addEventListener('click', e => {
    e.preventDefault();
    halaman++;
    tampil();
});


// =========================================
// 8. MENGAMBIL DATA RIWAYAT DARI API
// =========================================

(async () => {
    if (!KODE) return;

    try {
        const res = await api(URL_RIWAYAT(KODE));

        pelanggan = res.pelanggan || {};
        semua = res.data || [];

        // Kode valid: simpan di sesi, bersihkan alamat, tampilkan menu Pesanan
        try { sessionStorage.setItem('kode_pesanan', KODE); } catch (e) {}
        bersihkanUrlKode();
        sinkronMenuPesanan();

        // Informasi pelanggan
        const p0 = semua[0]?.pengguna || {};

        $('info-nama').textContent   = pelanggan.nama_pengguna || p0.nama_pengguna || '-';
        $('info-telp').textContent   = pelanggan.no_telpon || p0.no_telpon || '-';
        $('info-alamat').textContent = pelanggan.alamat || p0.alamat || '-';

        tampil();

    } catch (e) {
        if (e.status === 404) {
            hapusKodePesanan();
            $('daftar').innerHTML = '<p>Kode pesanan tidak ditemukan.</p>';
            Popup.tampil('error', 'Kode Tidak Ditemukan',
                'Kode pesanan tidak ditemukan. Periksa kembali kodenya.',
                { tombol: 'Ke Beranda', aksi: () => location.replace('/') });
        } else {
            $('daftar').innerHTML = `<p style="color:#dc2626">${esc(e.message)}</p>`;
        }
    }
})();

lucide.createIcons();
</script>
@endpush
