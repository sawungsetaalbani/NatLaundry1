@extends('layouts.adminn')
@section('title', 'Ubah Data Pesanan')

@section('heading')
  <b>Ubah</b> Data Pesanan
@endsection

@section('content')
<a href="/admin/pesanan" class="kembali" aria-label="Kembali">
  <i data-lucide="chevron-left"></i>
</a>

<form id="form" class="card form-card" onsubmit="return false" novalidate>
  <div class="ordhead">
    <span id="nama">-</span>
    <span id="kode" style="color:#D9A468;padding-left:30px"></span><br>
    <small id="tgl"></small>
  </div>

  <div class="fgrid">
    <div>
      <label for="status_pesanan">Status Pesanan</label>
      <select id="status_pesanan" class="fld">
        <option value="Diproses">DIPROSES</option>
        <option value="Selesai">SELESAI</option>
        <option value="Dibatalkan">DIBATALKAN</option>
      </select>
    </div>
    <div>
      <label for="status_bayar">Status Pembayaran</label>
      <select id="status_bayar" class="fld">
        <option value="Belum Lunas">BELUM LUNAS</option>
        <option value="Lunas">LUNAS</option>
      </select>
    </div>
  </div>

  <div class="section-title">LIST PESANAN LAUNDRY</div>
  <div class="table-wrap">
    <table>
      <thead>
        <tr>
          <th class="c">No.</th>
          <th>Layanan</th>
          <th class="c">Berat / Jumlah</th>
          <th class="c">Harga</th>
          <th class="c">Subtotal</th>
          <th class="c">Aksi</th>
        </tr>
      </thead>
      <tbody id="tbody"></tbody>
    </table>
  </div>

  <div class="summary">
    <div class="t">
      <small>TOTAL BIAYA LAUNDRY</small>
      <b id="total">Rp. 0</b>
    </div>
    <div class="btns">
      <a href="/admin/pesanan" class="btn lg light">Batal</a>
      <button type="submit" id="btn" class="btn lg" style="background:var(--blue);color:#fff;font-weight:600">Simpan Perubahan</button>
    </div>
  </div>
</form>

@include('partials.notif')
@endsection

@push('scripts')
<script>
const $ = (id) => document.getElementById(id);
const id = (location.pathname.match(/\/pesanan\/(\d+)\/ubah/) || [])[1];

let detail = [];
let jenisMap = {};
let terkunci = false;         // true kalau pesanan sudah dibatalkan
const dihapus = new Set();    // indeks baris yang ditandai hapus (belum dikirim ke server)
const terhapus = new Set();   // indeks baris yang sudah berhasil dihapus di server

// Pilih opsi select; bila nilainya belum ada di daftar, tambahkan dulu
function isiSelect(sel, nilai) {
  if (nilai && ![...sel.options].some(o => o.value.toLowerCase() === nilai.toLowerCase())) {
    sel.add(new Option(nilai.toUpperCase(), nilai));
  }
  const cocok = [...sel.options].find(o => o.value.toLowerCase() === String(nilai).toLowerCase());
  if (cocok) sel.value = cocok.value;
}

// Pesanan batal: semua kolom dikunci
function kunciBatal() {
  terkunci = true;
  $('status_pesanan').disabled = true;
  $('status_bayar').disabled = true;
  $('btn').disabled = true;
}

// Pilih Dibatalkan -> pembayaran otomatis Belum Lunas
$('status_pesanan').addEventListener('change', () => {
  const batal = $('status_pesanan').value === 'Dibatalkan';
  if (batal) $('status_bayar').value = 'Belum Lunas';
  $('status_bayar').disabled = batal;
});

function gambar() {
  let total = 0, no = 0;

  $('tbody').innerHTML = detail.map((d, i) => {
    if (dihapus.has(i) || terhapus.has(i)) return '';
    no++;
    total += Number(d.subtotal);
    const l = d.layanan || {};
    const jenis = l.jenis_layanan?.nama_jenis || jenisMap[l.id_jenis] || '';
    return `
    <tr>
      <td class="c">${no}.</td>
      <td>${esc(jenis)} (${esc(l.tipe || '')})<br>${esc(l.nama_layanan || '-')}</td>
      <td class="c">${angka(d.kuantitas)} ${esc(l.satuan || '')}</td>
      <td class="c">${rp(d.harga_satuan)}/${esc(l.satuan || '')}</td>
      <td class="c">${rp(d.subtotal)}</td>
      <td class="c">
        ${terkunci
          ? '-'
          : `<button type="button" class="ib" title="Hapus" onclick="tandaiHapus(${i})"><i data-lucide="trash-2"></i></button>`}
      </td>
    </tr>`;
  }).join('') || rowsKosong(6, 'Tidak ada layanan pada pesanan ini.');

  $('total').textContent = rp(total);
  $('total').style.textDecoration = terkunci ? 'line-through' : '';
  lucide.createIcons();
}

function tandaiHapus(i) { dihapus.add(i); gambar(); }

// ===== Muat data pesanan =====
(async () => {
  if (!id) {
    Notif.tampil('error', 'Pesanan Tidak Ditemukan', 'ID pesanan tidak ditemukan pada alamat halaman.',
      { tombol: 'Kembali', aksi: () => { location.href = '/admin/pesanan'; } });
    $('btn').disabled = true;
    return;
  }
  try {
    const [res, j] = await Promise.all([
      api('/admin/pesanan/' + id),
      api('/jenis-layanan').catch(() => null),
    ]);
    ((j && j.data) || []).forEach(x => { jenisMap[x.id_jenis] = x.nama_jenis; });

    const p = res.data;
    $('nama').textContent = (p.pengguna?.nama_pengguna || '-').toUpperCase();
    $('kode').textContent = p.kode_pesanan || kodePesanan(p.id_pesanan);
    $('tgl').textContent  = 'Tanggal Pesan : ' + tglGaris(p.tgl_pesanan);
    isiSelect($('status_pesanan'), p.status_pesanan);
    isiSelect($('status_bayar'), p.status_pembayaran);

    detail = p.detail_pesanan || [];

    if (/batal/i.test(p.status_pesanan || '')) {
      kunciBatal();
      Notif.tampil('warning', 'Pesanan Dibatalkan',
        'Pesanan ini sudah dibatalkan dan tidak dapat diubah lagi.', { tombol: 'Oke' });
    }

    gambar();
  } catch (e) {
    Notif.tampil('error', 'Gagal Memuat Data', pesanError(e),
      { tombol: 'Kembali', aksi: () => { location.href = '/admin/pesanan'; } });
    $('btn').disabled = true;
  }
})();

// ===== Simpan perubahan =====
$('form').addEventListener('submit', (e) => {
  e.preventDefault();
  if (terkunci) return;

  if ($('status_pesanan').value === 'Dibatalkan') {
    Notif.tampil('warning', 'Batalkan Pesanan?',
      'Pesanan yang dibatalkan tidak dapat dibuka kembali dan tidak dihitung dalam pendapatan.',
      { tombol: 'Ya, Batalkan', tombolGaya: 'error', batal: 'Kembali', aksi: simpan });
    return;
  }
  simpan();
});

async function simpan() {
  $('btn').disabled = true;
  const batal = $('status_pesanan').value === 'Dibatalkan';

  try {
    for (const i of [...dihapus]) {
      const kid = idDetail(detail[i]);
      if (kid == null) throw new Error('ID rincian layanan tidak ditemukan.');
      await api('/admin/detail-pesanan/' + kid, { method: 'DELETE' });
      terhapus.add(i);
      dihapus.delete(i);
    }
    await api('/admin/pesanan/' + id, { method: 'PUT', body: {
      status_pesanan: $('status_pesanan').value,
      status_pembayaran: batal ? 'Belum Lunas' : $('status_bayar').value,
    } });

    Notif.tampil('success', batal ? 'Pesanan Dibatalkan' : 'Perubahan Berhasil Disimpan!',
      `Pesanan ${$('kode').textContent} berhasil diperbarui. Mengalihkan ke data pesanan...`,
      { bar: true, kunci: true });
    setTimeout(() => { location.href = '/admin/pesanan'; }, 1600);   // tombol tetap nonaktif

  } catch (ex) {
    gambar();
    Notif.tampil('error', 'Gagal Menyimpan Perubahan', pesanError(ex), { tombol: 'Coba Lagi' });
    $('btn').disabled = false;
  }
}
</script>
@endpush
