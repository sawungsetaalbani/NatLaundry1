@extends('layouts.adminn')
@section('title', 'Data Pelanggan')

@section('heading')
  <b>Data</b> Pelanggan
@endsection

@section('content')
<div class="toolbar">
  <a href="/admin/pengguna/tambah" class="btn lg"><i data-lucide="plus"></i>Tambah Pelanggan</a>
  <form class="search" onsubmit="return false">
    <div class="search-wrap">
      <i data-lucide="search"></i>
      <input id="cari" type="search" name="q" placeholder="Cari data pelanggan disini">
    </div>
  </form>
</div>

<section class="card table-wrap">
  <table>
    <thead>
      <tr>
        <th class="c">No.</th>
        <th class="c">Aksi</th>
        <th class="c">Nama Pelanggan</th>
        <th class="c">Alamat</th>
        <th class="c">No. Telp</th>
      </tr>
    </thead>
    <tbody id="tbody">
      <tr><td colspan="5" class="c">Memuat pelanggan...</td></tr>
    </tbody>
  </table>
</section>

@include('partials.notif')
@endsection

@push('scripts')
<script>
const $ = (id) => document.getElementById(id);
let daftar = [];

function gambar() {
  const kata = $('cari').value.trim().toLowerCase();
  const hasil = daftar.filter(x =>
    [x.nama_pengguna, x.alamat, x.no_telpon].map(v => v || '').join(' ').toLowerCase().includes(kata));

  $('tbody').innerHTML = hasil.map((x, i) => `
    <tr>
      <td class="c">${i + 1}.</td>
      <td>
        <div class="acts">
          <a href="/admin/pengguna/${x.id_pengguna}/ubah" class="ib" title="Ubah"><i data-lucide="pencil"></i></a>
          <button type="button" class="ib" title="Hapus" onclick="hapus(${x.id_pengguna})"><i data-lucide="trash"></i></button>
        </div>
      </td>
      <td class="c">${esc(x.nama_pengguna || '-')}</td>
      <td class="c">${esc(x.alamat || '-')}</td>
      <td class="c">${esc(x.no_telpon || '-')}</td>
    </tr>`).join('') || rowsKosong(5, 'Belum ada pelanggan.');

  lucide.createIcons();
}

async function muat() {
  try {
    const res = await api('/admin/pengguna');
    const semua = Array.isArray(res) ? res : (res.data || []);
    daftar = semua.filter(u => u.role === 'pelanggan');
    gambar();
  } catch (e) { $('tbody').innerHTML = rowsKosong(5, esc(e.message)); }
}

// Popup: pelanggan masih punya data pesanan
function tolakHapus(x, pesan) {
  Notif.tampil('warning', 'Pelanggan Tidak Dapat Dihapus',
    pesan || `Pelanggan "${x.nama_pengguna || '-'}" tidak dapat dihapus karena masih memiliki data pesanan.`,
    { tombol: 'Oke' });
}

// Cek ke daftar pesanan: apakah pelanggan ini pernah memesan
async function punyaPesanan(idPengguna) {
  const res = await api('/admin/pesanan');
  const semua = Array.isArray(res) ? res : (res.data || []);
  return semua.some(p => String(p.id_pengguna ?? p.pengguna?.id_pengguna) === String(idPengguna));
}

async function hapus(id) {
  const x = daftar.find(d => String(d.id_pengguna) === String(id));
  if (!x) return;

  // Kalau pengecekan gagal (mis. koneksi), lanjut saja ke konfirmasi:
  // server tetap menolak kalau pelanggan masih punya pesanan.
  try {
    if (await punyaPesanan(x.id_pengguna)) return tolakHapus(x);
  } catch (_) { /* diabaikan, dijaga oleh server */ }

  Notif.tampil('warning', 'Hapus Pelanggan?',
    `Apakah anda yakin ingin menghapus pelanggan "${x.nama_pengguna || '-'}" ?`,
    {
      tombol: 'Ya, Hapus',
      tombolGaya: 'error',
      batal: 'Batal',
      aksi: () => prosesHapus(x),
    });
}

async function prosesHapus(x) {
  try {
    await api('/admin/pengguna/' + x.id_pengguna, { method: 'DELETE' });
    muat();
    Notif.tampil('success', 'Berhasil Dihapus', `Pelanggan "${x.nama_pengguna || '-'}" berhasil dihapus.`, { otomatis: 1800 });
  } catch (e) {
    // Server menolak karena pelanggan masih punya pesanan
    if (e && (e.status === 409 || e.status === 422)) return tolakHapus(x, pesanError(e));
    Notif.tampil('error', 'Gagal Menghapus', pesanError(e), { tombol: 'Oke' });
  }
}

$('cari').addEventListener('input', gambar);
muat();
</script>
@endpush
