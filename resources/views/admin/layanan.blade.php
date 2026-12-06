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

async function hapus(id) {
  if (!confirm('Hapus layanan ini?')) return;
  try { await api('/admin/layanan/' + id, { method: 'DELETE' }); muat(); }
  catch (e) { alert(e.message); }
}

$('cari').addEventListener('input', gambar);
muat();
</script>
@endpush
