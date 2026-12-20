@extends('layouts.adminn')
@section('title', 'Ubah Data Pesanan')

@section('heading')
  <b>Ubah</b> Data Pesanan
@endsection

@push('styles')
<style>
  #btn { background: var(--blue); color: #fff; font-weight: 600; transition: opacity .2s; }
  #btn:disabled { background: #9aa8ba; opacity: .55; cursor: not-allowed; }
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
      <button type="submit" id="btn" class="btn lg" disabled>Simpan Perubahan</button>
    </div>
  </div>
</form>

@include('partials.notif')
@endsection

@push('scripts')
<script>
const $ = (id) => document.getElementById(id);
const id = (location.pathname.match(/\/pesanan\/(\d+)\/ubah/) || [])[1];
const KEMBALI = () => { location.href = '/admin/pesanan'; };

let terkunci = false;       // pesanan batal / selesai + lunas
let awal = '';              // "status|bayar" dari server, pembanding perubahan

const nilai = () => $('status_pesanan').value + '|' + $('status_bayar').value;
const lunas = (s) => /lunas/i.test(s || '') && !/belum/i.test(s || '');

// Tombol aktif hanya kalau ada perubahan dan pesanan tidak terkunci
const aturTombol = () => { $('btn').disabled = terkunci || nilai() === awal; };

// Dibatalkan -> pembayaran otomatis Belum Lunas
$('status_pesanan').addEventListener('change', () => {
  const batal = $('status_pesanan').value === 'Dibatalkan';
  if (batal) $('status_bayar').value = 'Belum Lunas';
  $('status_bayar').disabled = batal;
  aturTombol();
});
$('status_bayar').addEventListener('change', aturTombol);

// Pilih opsi select; kalau nilainya belum ada di daftar, tambahkan dulu
function isiSelect(sel, v) {
  const cocok = [...sel.options].find(o => o.value.toLowerCase() === String(v).toLowerCase());
  if (cocok) sel.value = cocok.value;
  else if (v) { sel.add(new Option(String(v).toUpperCase(), v)); sel.value = v; }
}

// ===== Muat data pesanan =====
(async () => {
  if (!id) return Notif.tampil('error', 'Pesanan Tidak Ditemukan',
    'ID pesanan tidak ditemukan pada alamat halaman.', { tombol: 'Kembali', aksi: KEMBALI });

  try {
    const [res, j] = await Promise.all([
      api('/admin/pesanan/' + id),
      api('/jenis-layanan').catch(() => null),
    ]);
    const jenisMap = Object.fromEntries(((j && j.data) || []).map(x => [x.id_jenis, x.nama_jenis]));
    const p = res.data;

    $('nama').textContent = (p.pengguna?.nama_pengguna || '-').toUpperCase();
    $('kode').textContent = p.kode_pesanan || kodePesanan(p.id_pesanan);
    $('tgl').textContent  = 'Tanggal Pesan : ' + tglGaris(p.tgl_pesanan);
    isiSelect($('status_pesanan'), p.status_pesanan);
    isiSelect($('status_bayar'), p.status_pembayaran);
    awal = nilai();

    // Daftar layanan
    const detail = p.detail_pesanan || [];
    $('tbody').innerHTML = detail.map((d, i) => {
      const l = d.layanan || {};
      const jenis = l.jenis_layanan?.nama_jenis || jenisMap[l.id_jenis] || '';
      return `<tr>
        <td class="c">${i + 1}.</td>
        <td>${esc(jenis)} (${esc(l.tipe || '')})<br>${esc(l.nama_layanan || '-')}</td>
        <td class="c">${angka(d.kuantitas)} ${esc(l.satuan || '')}</td>
        <td class="c">${rp(d.harga_satuan)}/${esc(l.satuan || '')}</td>
        <td class="c">${rp(d.subtotal)}</td>
      </tr>`;
    }).join('') || rowsKosong(5, 'Tidak ada layanan pada pesanan ini.');
    $('total').textContent = rp(detail.reduce((t, d) => t + Number(d.subtotal), 0));
    lucide.createIcons();

    // Pengaman: dibuka lewat URL langsung padahal pesanan sudah terkunci
    const batal = /batal/i.test(p.status_pesanan || '');
    terkunci = batal || (/selesai/i.test(p.status_pesanan || '') && lunas(p.status_pembayaran));
    aturTombol();

    if (terkunci) Notif.tampil('warning', 'Pesanan Tidak Dapat Diubah',
      batal ? 'Pesanan ini sudah dibatalkan dan tidak dapat diubah lagi.'
            : 'Pesanan ini sudah selesai dan lunas, sehingga tidak dapat diubah lagi.',
      { tombol: 'Oke', aksi: KEMBALI });
  } catch (e) {
    Notif.tampil('error', 'Gagal Memuat Data', pesanError(e), { tombol: 'Kembali', aksi: KEMBALI });
  }
})();

// ===== Simpan perubahan (dengan konfirmasi) =====
$('form').addEventListener('submit', (e) => {
  e.preventDefault();
  if ($('btn').disabled) return;

  const status = $('status_pesanan').value;
  const bayar  = $('status_bayar').value;

  if (status === 'Dibatalkan') {
    return Notif.tampil('warning', 'Batalkan Pesanan?',
      'Apakah Anda yakin ingin membatalkan pesanan ini? Jika ya, pesanan tidak dapat diubah lagi dan tidak dihitung dalam pendapatan.',
      { tombol: 'Ya, Batalkan', tombolGaya: 'error', batal: 'Kembali', aksi: simpan });
  }
  if (status === 'Selesai' && bayar === 'Lunas') {
    return Notif.tampil('warning', 'Pesanan Selesai & Lunas?',
      'Apakah Anda yakin pesanan ini sudah selesai dan lunas? Jika menekan Oke, Anda menyetujui bahwa pesanan masuk ke dalam pendapatan dan tidak dapat diubah lagi.',
      { tombol: 'Oke', batal: 'Kembali', aksi: simpan });
  }
  simpan();
});

async function simpan() {
  $('btn').disabled = true;
  const batal = $('status_pesanan').value === 'Dibatalkan';

  try {
    await api('/admin/pesanan/' + id, { method: 'PUT', body: {
      status_pesanan: $('status_pesanan').value,
      status_pembayaran: batal ? 'Belum Lunas' : $('status_bayar').value,
    } });

    Notif.tampil('success', batal ? 'Pesanan Dibatalkan' : 'Perubahan Berhasil Disimpan!',
      `Pesanan ${$('kode').textContent} berhasil diperbarui. Mengalihkan ke data pesanan...`,
      { bar: true, kunci: true });
    setTimeout(KEMBALI, 1600);   // tombol tetap nonaktif
  } catch (ex) {
    Notif.tampil('error', 'Gagal Menyimpan Perubahan', pesanError(ex), { tombol: 'Coba Lagi' });
    aturTombol();
  }
}
</script>
@endpush
