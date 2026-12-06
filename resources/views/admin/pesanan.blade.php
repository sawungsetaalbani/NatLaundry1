@extends('layouts.adminn')
@section('title', 'Data Pesanan')

@section('heading')
  <b>Data</b> Pesanan
@endsection

@section('content')
<div class="toolbar">
  <a href="/admin/pesanan/tambah" class="btn lg"><i data-lucide="plus"></i>Tambah Pesanan</a>
  <form class="search" onsubmit="return false">
    <div class="search-wrap">
      <i data-lucide="search"></i>
      <input id="cari" type="search" name="q" placeholder="Cari berdasarkan nama atau kode pesanan">
    </div>
  </form>
</div>

<section class="card table-wrap">
  <table>
    <thead>
      <tr>
        <th class="c">No.</th>
        <th class="c">Aksi</th>
        <th class="c">Kode Pesanan</th>
        <th>Pemesan</th>
        <th>Layanan</th>
        <th class="c">Berat / Jumlah</th>
        <th class="c">Total</th>
      </tr>
    </thead>
    <tbody id="tbody">
      <tr><td colspan="7" class="c">Memuat pesanan...</td></tr>
    </tbody>
  </table>
</section>
@endsection

@push('scripts')
<script>
const $ = (id) => document.getElementById(id);
let daftar = [];

// Kode yang dipakai di seluruh halaman: kode tersimpan, atau turunan dari id bila kosong
const kodeDari = (x) => x.kode_pesanan || kodePesanan(x.id_pesanan);

// Huruf besar aman untuk ditampilkan (nilai kosong -> '')
const kapital = (s) => esc(String(s || '').toUpperCase());

// Kelas warna status: merah bila pesanan batal atau pembayaran belum lunas
const kelasStatus = (x) => {
  const bayar = String(x.status_pembayaran || '');
  const pesan = String(x.status_pesanan || '');
  return (/batal/i.test(pesan) || /belum/i.test(bayar)) ? 'st red' : 'st';
};

// ===== Jenis layanan (id_jenis -> nama_jenis) untuk pesan WhatsApp =====
const WEBSITE = 'https://natlaundry.netlify.app/beranda';   // alamat website yang ditampilkan di pesan
let JENIS = {};

async function muatJenis() {
  try {
    const res = await api('/jenis-layanan');
    (res.data || []).forEach(j => { JENIS[j.id_jenis] = j.nama_jenis; });
  } catch (e) { /* kalau gagal, pesan WA tetap jalan tanpa nama jenis */ }
}

// ===== Tautan WhatsApp ke pelanggan berisi struk pesanan =====
function linkWa(x) {
  let no = String(x.pengguna?.no_telpon || '').replace(/\D/g, '');
  if (!no) return null; // pelanggan tanpa nomor telepon
  if (no.startsWith('0')) no = '62' + no.slice(1);
  else if (!no.startsWith('62')) no = '62' + no;

  const rincian = (x.detail_pesanan || []).map(d => {
    const l      = d.layanan || {};
    const jenis  = l.jenis_layanan?.nama_jenis || JENIS[l.id_jenis] || '';
    const tipe   = String(l.tipe || '').replace(/(\d)\s*x\s*(\d)/gi, '$1x$2');
    const qty    = Number(d.kuantitas || 0);
    const harga  = Number(l.harga || 0);
    const total  = d.subtotal ?? harga * qty;

    const kepala = [jenis, tipe && `(${tipe})`].filter(Boolean).join(' ');
    const nama   = [kepala, l.nama_layanan].filter(Boolean).join(' - ');

    return `- ${nama}, ${angka(qty)} ${l.satuan || ''}, @ Rp.${angka(harga)}, Total ${rp(total)}`;
  }).join('\n') || '-';

  const garis = '===========================================';

  const teks = [
    `Halo ${x.pengguna?.nama_pengguna || ''}, Terimakasih sudah melakukan pemesanan di NAT Laundry hari ini!`,
    garis,
    '',
    `*Tanggal Pemesanan :* ${tglGaris(x.tgl_pesanan || x.created_at)}`,
    `*Status Pesanan :* ${String(x.status_pesanan || '').toUpperCase()}`,
    '',
    '*Kode Tracking Pesanan :*',
    kodeDari(x),
    '',
    `Untuk memantau pesanan laundry anda, masukkan kode pesanan diatas dan redeem pada halaman kode tracking yang dapat anda akses di website ${WEBSITE}`,
    '',
    garis,
    '',
    '*DETAIL PESANAN*',
    rincian,
    '',
    `TOTAL TAGIHAN : ${rp(x.total_harga)}`,
    `STATUS PEMBAYARAN : ${String(x.status_pembayaran || '').toUpperCase()}`,
    '',
    '',
    'Terimakasih telah menggunakan jasa layanan kami! Sampai jumpa di pemesanan berikutnya!',
    'Salam, NAT Laundry!',
  ].join('\n');

  return 'https://wa.me/' + no + '?text=' + encodeURIComponent(teks);
}

// ===== Tampilkan tabel (dengan pencarian) =====
function gambar() {
  const kata = $('cari').value.trim().toLowerCase();
  const hasil = daftar.filter(x =>
    (x.pengguna?.nama_pengguna || '').toLowerCase().includes(kata) ||
    kodeDari(x).toLowerCase().includes(kata));

  $('tbody').innerHTML = hasil.map((x, i) => {
    const dts = x.detail_pesanan || [];
    const wa = linkWa(x);
    const tombolWa = wa
      ? `<a href="${wa}" target="_blank" rel="noopener" class="ib green" title="Kirim WhatsApp"><i data-lucide="messages-circle"></i></a>`
      : `<span class="ib green" title="Nomor telepon pelanggan belum ada" style="opacity:.4;cursor:not-allowed"><i data-lucide="messages-circle"></i></span>`;

    return `
    <tr>
      <td class="c">${i + 1}</td>
      <td>
        <div class="acts">
          <a href="/admin/pesanan/${x.id_pesanan}/ubah" class="ib" title="Ubah"><i data-lucide="pencil"></i></a>
          <button type="button" class="ib" title="Hapus" onclick="hapus(${x.id_pesanan})"><i data-lucide="trash"></i></button>
          ${tombolWa}
        </div>
      </td>
      <td class="c">${esc(kodeDari(x))}</td>
      <td>
        ${esc(x.pengguna?.nama_pengguna || '-')}
        <div class="sub">${tglGaris(x.tgl_pesanan || x.created_at)}</div>
      </td>
      <td>
        ${dts.map(d => `<div>${esc(d.layanan?.nama_layanan || '-')} - ${esc(d.layanan?.tipe || '')}</div>`).join('') || '<div>-</div>'}
        <div class="${kelasStatus(x)}">${kapital(x.status_pesanan)} | ${kapital(x.status_pembayaran)}</div>
      </td>
      <td class="c">
        ${dts.map(d => `<div>${angka(d.kuantitas)} ${esc(d.layanan?.satuan || '')}</div>`).join('') || '-'}
      </td>
      <td class="c">${rp(x.total_harga)}</td>
    </tr>`;
  }).join('') || rowsKosong(7, 'Belum ada pesanan.');

  lucide.createIcons();   // gambar ulang ikon setelah tabel diisi
}

// ===== Ambil data =====
async function muat() {
  try {
    const [, res] = await Promise.all([muatJenis(), api('/admin/pesanan')]);
    const list = Array.isArray(res.data) ? res.data : (res.data?.data || []);   // biasa / paginasi
    daftar = list.sort((a, b) => b.id_pesanan - a.id_pesanan);                  // terbaru di atas
    gambar();
  } catch (e) {
    $('tbody').innerHTML = rowsKosong(7, esc(e.message));
  }
}

// ===== Hapus pesanan =====
async function hapus(id) {
  const x = daftar.find(d => String(d.id_pesanan) === String(id));
  if (!x) return;
  if (!confirm('Hapus pesanan ' + kodeDari(x) + '?')) return;

  try {
    // Hapus rincian layanannya dulu, baru pesanannya
    for (const d of (x.detail_pesanan || [])) {
      await api('/admin/detail-pesanan/' + idDetail(d), { method: 'DELETE' });
    }
    await api('/admin/pesanan/' + id, { method: 'DELETE' });
  } catch (e) {
    alert(e.message);
  }
  muat();   // segarkan tabel, berhasil maupun gagal sebagian
}

$('cari').addEventListener('input', gambar);
muat();
</script>
@endpush
