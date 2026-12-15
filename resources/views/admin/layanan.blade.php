@extends('layouts.adminn')
@section('title', 'Data Layanan')

@section('heading')
  <b>Data</b> Layanan
@endsection

@section('content')
<div class="toolbar">
  <a href="/admin/layanan/tambah" class="btn lg"><i data-lucide="plus"></i>Tambah Layanan</a>
  <form class="search" onsubmit="return false">
    <div class="search-wrap">
      <i data-lucide="search"></i>
      <input id="cari" type="search" name="q" placeholder="Cari data layanan disini">
    </div>
  </form>
</div>

<section class="card table-wrap">
  <table>
    <thead>
      <tr>
        <th class="c">No.</th>
        <th class="c">Aksi</th>
        <th class="c">Jenis Layanan</th>
        <th class="c">Tipe</th>
        <th class="c">Nama Layanan</th>
        <th class="c">Harga</th>
        <th class="c">Satuan</th>
      </tr>
    </thead>
    <tbody id="tbody">
      <tr><td colspan="7" class="c">Memuat layanan...</td></tr>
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
    [x.nama_layanan, x.tipe, x.satuan, x.jenis_layanan?.nama_jenis]
      .join(' ').toLowerCase().includes(kata));

  $('tbody').innerHTML = hasil.map((x, i) => `
    <tr>
      <td class="c">${i + 1}.</td>
      <td>
        <div class="acts">
          <a href="/admin/layanan/${x.id_layanan}/ubah" class="ib" title="Ubah"><i data-lucide="pencil"></i></a>
          <button type="button" class="ib" title="Hapus" onclick="hapus(${x.id_layanan})"><i data-lucide="trash"></i></button>
        </div>
      </td>
      <td class="c">${esc(x.jenis_layanan?.nama_jenis || '-')}</td>
      <td class="c">${esc(x.tipe)}</td>
      <td class="c">${esc(x.nama_layanan)}</td>
      <td class="c">${rp(x.harga)}</td>
      <td class="c">${esc(x.satuan)}</td>
    </tr>`).join('') || rowsKosong(7, 'Belum ada layanan.');

  lucide.createIcons();
}

async function muat() {
  try {
    const res = await api('/layanan');
    daftar = res.data || [];
    gambar();
  } catch (e) { $('tbody').innerHTML = rowsKosong(7, esc(e.message)); }
}

// ===== Hapus: konfirmasi dulu =====
function hapus(id) {
  const x = daftar.find(d => String(d.id_layanan) === String(id));
  if (!x) return;

  Notif.tampil('warning', 'Hapus Layanan?',
    `Apakah data yakin ingin menghapus layanan "${x.nama_layanan}"${x.tipe ? ' (' + x.tipe + ')' : ''} ?`,
    {
      tombol: 'Ya, Hapus',
      tombolGaya: 'error',
      batal: 'Batal',
      aksi: () => prosesHapus(x),
    });
}

async function prosesHapus(x) {
  try {
    await api('/admin/layanan/' + x.id_layanan, { method: 'DELETE' });
    muat();
    Notif.tampil('success', 'Berhasil Dihapus', `Layanan "${x.nama_layanan}" berhasil dihapus.`, { otomatis: 1800 });
  } catch (e) {
    Notif.tampil('error', 'Gagal Menghapus', pesanError(e), { tombol: 'Oke' });
  }
}

$('cari').addEventListener('input', gambar);
muat();
</script>
@endpush
