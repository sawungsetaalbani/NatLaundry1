@extends('layouts.adminn')
@section('title', 'Ubah Data Pesanan')

@section('heading')
  <b>Ubah</b> Data Pesanan
@endsection

@push('styles')
<style>
  .hidden { display: none !important; }
  .alert-error { margin-top: 14px; font-size: 13px; color: #dc2626; background: #fef2f2; border-radius: 8px; padding: 8px 12px; }
</style>
@endpush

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
        <option value="Belum Lunas">BELUM BAYAR</option>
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

  <p id="error" class="alert-error hidden" role="alert"></p>
</form>
@endsection

@push('scripts')
<script>
const $ = (id) => document.getElementById(id);
const id = (location.pathname.match(/\/pesanan\/(\d+)\/ubah/) || [])[1];

let detail = [];
let jenisMap = {};
const dihapus = new Set();   // indeks baris yang ditandai hapus

// Pilih opsi select; bila nilainya belum ada di daftar, tambahkan dulu
function isiSelect(sel, nilai) {
  if (nilai && ![...sel.options].some(o => o.value.toLowerCase() === nilai.toLowerCase())) {
    sel.add(new Option(nilai.toUpperCase(), nilai));
  }
  const cocok = [...sel.options].find(o => o.value.toLowerCase() === String(nilai).toLowerCase());
  if (cocok) sel.value = cocok.value;
}

function gambar() {
  let total = 0, no = 0;

  $('tbody').innerHTML = detail.map((d, i) => {
    if (dihapus.has(i)) return '';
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
        <button type="button" class="ib" title="Hapus" onclick="tandaiHapus(${i})"><i data-lucide="trash-2"></i></button>
      </td>
    </tr>`;
  }).join('') || rowsKosong(6, 'Tidak ada layanan pada pesanan ini.');

  $('total').textContent = rp(total);
  lucide.createIcons();
}

function tandaiHapus(i) { dihapus.add(i); gambar(); }

// ===== Muat data pesanan =====
(async () => {
  if (!id) {
    showError($('error'), new Error('ID pesanan tidak ditemukan pada alamat halaman.'));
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
    gambar();
  } catch (e) {
    showError($('error'), e);
    $('btn').disabled = true;
  }
})();

// ===== Simpan perubahan =====
$('form').addEventListener('submit', async (e) => {
  e.preventDefault();
  hideError($('error'));
  $('btn').disabled = true;

  try {
    // Hapus layanan yang ditandai (total dihitung ulang otomatis oleh API)
    for (const i of dihapus) {
      const kid = idDetail(detail[i]);
      if (kid == null) throw new Error('ID rincian layanan tidak ditemukan.');
      await api('/admin/detail-pesanan/' + kid, { method: 'DELETE' });
    }
    await api('/admin/pesanan/' + id, { method: 'PUT', body: {
      status_pesanan: $('status_pesanan').value,
      status_pembayaran: $('status_bayar').value,
    } });
    location.href = '/admin/pesanan';
  } catch (ex) {
    showError($('error'), ex);
    $('btn').disabled = false;
  }
});
</script>
@endpush
