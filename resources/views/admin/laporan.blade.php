@extends('layouts.adminn')
@section('title', 'Laporan Transaksi')
@section('heading')<b>Laporan</b> Transaksi @endsection

@push('styles')
<style>
  /* Filter tanggal: tidak kepanjangan di HP */
  .flt-row { flex-wrap: wrap; gap: 8px; }
  .flt-row input[type="date"] { min-width: 0; }

  @media (max-width: 600px) {
    .flt-row { display: grid; grid-template-columns: minmax(0, 1fr) auto minmax(0, 1fr); align-items: center; }
    .flt-row input[type="date"] { width: 100%; font-size: 12px; padding: 7px 8px; }
    .flt-row .reset { grid-column: 1 / -1; text-align: right; font-size: 12px; }
  }
</style>
@endpush

@section('content')
    <section class="report-top">
      <form class="rcard" onsubmit="return false">
        <div class="flt-title">Filtering Data</div>
        <div class="flt-row">
          <input type="date" id="f-mulai" aria-label="Dari tanggal">
          <span>s/d</span>
          <input type="date" id="f-akhir" aria-label="Sampai tanggal">
          <a href="#" id="reset" class="reset">Reset filter &nbsp;&#10005;</a>
        </div>
        <div class="info"><b>Data Filter :</b> <span id="info-filter">Semua tanggal</span></div>
      </form>

      <div class="rcard center">
        <div class="lbl">Total Pendapatan</div>
        <div class="big" id="r-total">Rp. 0</div>
        <div class="small" id="r-rentang">Semua tanggal</div>
      </div>

      <div class="rcard center">
        <div class="lbl">Total Data</div>
        <div class="big" id="r-jumlah">0 transaksi</div>
      </div>

      <a href="#" id="btn-pdf" class="btn lg"><i data-lucide="arrow-down-to-line"></i>Export PDF</a>
    </section>

    <div class="bar-row">
      <form class="search" onsubmit="return false">
          <div class="search-wrap">
              <i data-lucide="search"></i>
              <input type="search" id="cari" placeholder="Cari berdasarkan pemesan, kode dan layanan">
          </div>
      </form>
      <div class="pager">
        <span>Halaman <b id="p-sekarang">1</b> dari <b id="p-total">1</b></span>
        <label for="per" style="margin:0;font-weight:400; font-size:12px;">Item per halaman</label>
        <select id="per"><option selected>5</option><option>10</option><option>20</option></select>
        <a class="back" href="#" id="prev" aria-label="Sebelumnya"><i data-lucide="chevron-left"></i></a>
        <a class="back" href="#" id="next" aria-label="Selanjutnya"><i data-lucide="chevron-right"></i></a>
      </div>
    </div>

    <section class="card table-wrap">
      <table class="light-th" id="tabel"></table>
    </section>
@endsection

@push('scripts')
<script>
const $ = (id) => document.getElementById(id);
const BULAN = ['Januari','Februari','Maret','April','Mei','Juni','Juli','Agustus','September','Oktober','November','Desember'];
const HEAD = `<tr><th class="c">No.</th><th class="c">Kode Pesanan</th><th class="c">Pemesan</th><th class="c">Layanan</th><th class="c">Berat / Jumlah</th><th class="c">Total</th><th class="c">Pembayaran</th></tr>`;
const kosong = (teks) => `<tr><td colspan="7" class="c">${teks}</td></tr>`;

let halaman = 1;
let dataHalaman = [];   

// ---- helper ----
const kodeDari = (x) => x.kode_pesanan || kodePesanan(x.id_pesanan);
const tipeOf = (d) => String(d.layanan?.tipe || '').replace(/(\d)\s*x\s*(\d)/gi, '$1x$2');
const jenisOf = (d) => d.layanan?.jenis_layanan?.nama_jenis || d.layanan?.nama_layanan || '-';

// "2026-09-10 10:11:00" -> "10/09/2026 &nbsp;10.11"
const tglJam = (s) => {
    if (!s) return '-';
    const [t, j] = String(s).replace('T', ' ').split(' ');
    return t.slice(0, 10).split('-').reverse().join('/') + (j ? ' &nbsp;' + j.slice(0, 5).replace(':', '.') : '');
};

const pecah = (s) => { const [t, b, h] = s.split('-').map(Number); return { h, b: BULAN[b - 1], t }; };

// teks rentang: "10 - 12 September 2026"
function rentangTeks(mulai, akhir) {
    if (!mulai && !akhir) return 'Semua tanggal';
    if (mulai && !akhir) { const a = pecah(mulai); return `Mulai ${a.h} ${a.b} ${a.t}`; }
    if (!mulai && akhir) { const z = pecah(akhir); return `Sampai ${z.h} ${z.b} ${z.t}`; }
    const a = pecah(mulai), z = pecah(akhir);
    if (a.b === z.b && a.t === z.t) return mulai === akhir ? `${a.h} ${a.b} ${a.t}` : `${a.h} - ${z.h} ${z.b} ${z.t}`;
    return `${a.h} ${a.b} ${a.t} - ${z.h} ${z.b} ${z.t}`;
}

// ---- query ke API (controller sudah memaksa status Selesai) ----
function filterQuery(denganHalaman) {
    const q = new URLSearchParams();
    if ($('f-mulai').value) q.set('tanggal_mulai', $('f-mulai').value);
    if ($('f-akhir').value) q.set('tanggal_akhir', $('f-akhir').value);
    if (denganHalaman) {
        q.set('page', halaman);
        q.set('per_page', $('per').value);
    }
    const s = q.toString();
    return s ? '?' + s : '';
}

// ---- satu baris tabel ----
const baris = (x, no) => {
    const detail = x.detail_pesanan || [];
    const bayar = String(x.status_pembayaran || '');
    const lunas = /lunas/i.test(bayar) && !/belum/i.test(bayar);

    const layanan = detail.map(d => {
        const tipe = tipeOf(d);
        return esc(jenisOf(d)) + (tipe ? ' - ' + esc(tipe) : '');
    }).join('<br>') || '-';
    const jumlah = detail.map(d => `${angka(d.kuantitas)} ${esc(d.layanan?.satuan || '')}`).join('<br>') || '-';

    return `
        <tr>
            <td class="c">${no}.</td>
            <td class="c">${esc(kodeDari(x))}</td>
            <td class="c">${esc(x.pengguna?.nama_pengguna || '-')}<div class="sub">${tglJam(x.created_at || x.tgl_pesanan)}</div></td>
            <td class="c">${layanan}<span class="ok-text">STATUS : SELESAI</span></td>
            <td class="c">${jumlah}</td>
            <td class="c">${rp(x.total_harga)}</td>
            <td class="c"><span class="ok-text"${lunas ? '' : ' style="color:var(--danger)"'}>${esc(bayar.toUpperCase())}</span></td>
        </tr>`;
};

function gambarTabel(noAwal) {
    const q = $('cari').value.trim().toLowerCase();
    const hasil = !q ? dataHalaman : dataHalaman.filter(x =>
        [kodeDari(x), x.pengguna?.nama_pengguna,
         ...(x.detail_pesanan || []).flatMap(d => [d.layanan?.nama_layanan, d.layanan?.jenis_layanan?.nama_jenis])]
            .join(' ').toLowerCase().includes(q));

    $('tabel').innerHTML = HEAD + (hasil.map((x, i) => baris(x, noAwal + i)).join('') || kosong('Tidak ada transaksi.'));
}

// ---- ambil data dari API ----
async function muat() {
    $('tabel').innerHTML = HEAD + kosong('Memuat laporan...');
    try {
        const res = await api('/admin/laporan' + filterQuery(true));
        const r = res.ringkasan || res.data?.ringkasan || {};
        const isiData = Array.isArray(res.data) ? res.data : (res.data?.data || []);
        const p = res.meta || res.pagination || (Array.isArray(res.data) ? {} : res.data) || {};

        const sekarang = p.current_page || 1;
        const total = p.last_page || 1;

        // kartu ringkasan
        const rentang = rentangTeks($('f-mulai').value, $('f-akhir').value);
        $('r-total').textContent = rp(r.total_pendapatan);
        $('r-jumlah').textContent = (r.jumlah_pesanan ?? isiData.length) + ' transaksi';
        $('r-rentang').textContent = $('info-filter').textContent = rentang;

        // tabel + halaman
        dataHalaman = isiData;
        gambarTabel((sekarang - 1) * (p.per_page || Number($('per').value)) + 1);

        $('p-sekarang').textContent = sekarang;
        $('p-total').textContent = total;
        for (const [id, mati] of [['prev', sekarang <= 1], ['next', sekarang >= total]]) {
            $(id).style.opacity = mati ? '.4' : '';
            $(id).style.pointerEvents = mati ? 'none' : '';
        }
    } catch (e) {
        $('tabel').innerHTML = HEAD + kosong(esc(e.message));
    }
}

// ---- event ----
const ulang = () => { halaman = 1; muat(); };
$('f-mulai').addEventListener('change', ulang);
$('f-akhir').addEventListener('change', ulang);
$('per').addEventListener('change', ulang);
$('cari').addEventListener('input', () => gambarTabel(($('p-sekarang').textContent - 1) * $('per').value + 1));

$('reset').addEventListener('click', (e) => {
    e.preventDefault();
    $('f-mulai').value = $('f-akhir').value = '';
    ulang();
});
$('prev').addEventListener('click', (e) => { e.preventDefault(); halaman--; muat(); });
$('next').addEventListener('click', (e) => { e.preventDefault(); halaman++; muat(); });

$('btn-pdf').addEventListener('click', async (e) => {
    e.preventDefault();

    const btn = e.currentTarget;
    if (btn.dataset.sibuk) return;
    btn.dataset.sibuk = '1';

    try {
        await downloadFile('/admin/laporan/export-pdf' + filterQuery(false), 'laporan-transaksi.pdf');
    } catch (err) {
        alert(err.message || 'PDF gagal dibuat, coba lagi.');
    }

    delete btn.dataset.sibuk;
});

muat();
</script>
@endpush
