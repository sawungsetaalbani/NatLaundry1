@extends('layouts.adminn')
@section('title', 'Form Layanan')

@php $edit = !request()->is('admin/layanan/tambah'); @endphp

@section('heading')
  <b>{{ $edit ? 'Ubah Data' : 'Tambah' }}</b> Layanan
@endsection

@push('styles')
<style>
  #btn { background: var(--blue); color: #fff; font-weight: 600; transition: opacity .2s; }
  #btn:disabled { background: #9aa8ba; opacity: .55; cursor: not-allowed; }
</style>
@endpush

@section('content')
<a href="/admin/layanan" class="kembali" aria-label="Kembali">
  <i data-lucide="chevron-left"></i>
</a>

<form id="form" onsubmit="return false" novalidate>
  <div class="card form-card">
    <div class="fgrid">
      <div>
        <label for="id_jenis">Jenis Layanan</label>
        <select id="id_jenis" class="fld"></select>
      </div>
      <div>
        <label for="tipe">Tipe Laundry</label>
        <select id="tipe" class="fld">
          <option value="Regular 3x24 jam">REGULAR 3X24 JAM</option>
          <option value="Express 1x24 jam">EXPRESS 1X24 JAM</option>
        </select>
      </div>
      <div>
        <label for="nama_layanan">Nama Layanan</label>
        <input type="text" id="nama_layanan" autocomplete="off" placeholder="Masukkan nama layanan">
      </div>
      <div class="two-in">
        <div>
          <label for="harga">Harga</label>
          <div class="price-input">
            <span>Rp.</span>
            <input type="number" id="harga" min="0" step="any" placeholder="Harga layanan">
          </div>
        </div>
        <div>
          <label for="satuan">Satuan</label>
          <select id="satuan" class="fld">
            <option value="kg">kg</option>
            <option value="pcs">pcs</option>
          </select>
        </div>
      </div>
    </div>
  </div>

  <div class="below">
    <button type="submit" id="btn" class="btn lg" disabled>
      {{ $edit ? 'Ubah Data' : 'Simpan Data' }}
    </button>
  </div>
</form>

@include('partials.notif')
@endsection

@push('scripts')
<script>
const $ = (id) => document.getElementById(id);
const editId = (location.pathname.match(/\/layanan\/(\d+)\/ubah/) || [])[1];

let awal = null;   // isi form dari server / kondisi awal, pembanding perubahan

const nilai = () => JSON.stringify([
  $('id_jenis').value,
  $('tipe').value,
  $('nama_layanan').value.trim(),
  $('harga').value,
  $('satuan').value,
]);

// Tombol aktif hanya kalau form sudah siap dan ada perubahan
const aturTombol = () => { $('btn').disabled = awal === null || nilai() === awal; };

$('form').addEventListener('input', aturTombol);
$('form').addEventListener('change', aturTombol);

function setPilihan(sel, nilai) {
  if (nilai && ![...sel.options].some(o => o.value === nilai)) sel.add(new Option(nilai, nilai));
  sel.value = nilai;
}

(async () => {
  try {
    const j = await api('/jenis-layanan');
    $('id_jenis').innerHTML =
      '<option value="" disabled selected>Pilih jenis layanan</option>' +
      (j.data || []).map(x => `<option value="${x.id_jenis}">${esc(x.nama_jenis)}</option>`).join('');

    if (editId) {
      const x = (await api('/layanan/' + editId)).data;
      $('id_jenis').value = x.id_jenis;
      setPilihan($('tipe'), x.tipe);
      $('nama_layanan').value = x.nama_layanan;
      $('harga').value = Number(x.harga);
      setPilihan($('satuan'), x.satuan);
    }

    awal = nilai();   // simpan kondisi awal setelah form terisi
    aturTombol();
  } catch (e) {
    Notif.tampil('error', 'Gagal Memuat Data', pesanError(e),
      editId ? { tombol: 'Kembali', aksi: () => { location.href = '/admin/layanan'; } } : { tombol: 'Oke' });
    $('btn').disabled = true;
  }
})();

$('form').addEventListener('submit', async (e) => {
  e.preventDefault();
  if ($('btn').disabled) return;

  const nama = $('nama_layanan').value.trim();
  const harga = $('harga').value;

  if (!$('id_jenis').value) return peringatan('Pilih jenis layanan terlebih dahulu.', 'id_jenis');
  if (!nama)                return peringatan('Nama layanan wajib diisi.', 'nama_layanan');
  if (harga === '')         return peringatan('Harga layanan wajib diisi.', 'harga');
  if (Number(harga) < 0)    return peringatan('Harga tidak boleh kurang dari nol.', 'harga');

  const body = {
    id_jenis: $('id_jenis').value,
    tipe: $('tipe').value,
    nama_layanan: nama,
    harga,
    satuan: $('satuan').value,
  };

  $('btn').disabled = true;
  try {
    await api(editId ? '/admin/layanan/' + editId : '/admin/layanan', {
      method: editId ? 'PUT' : 'POST',
      body,
    });

    Notif.tampil('success',
      editId ? 'Data Berhasil Diubah!' : 'Layanan Berhasil Disimpan!',
      editId
        ? `Layanan "${nama}" berhasil diperbarui. Mengalihkan ke data layanan...`
        : `Layanan "${nama}" berhasil ditambahkan. Mengalihkan ke data layanan...`,
      { bar: true, kunci: true });
    setTimeout(() => { location.href = '/admin/layanan'; }, 1600);   // tombol tetap nonaktif

  } catch (ex) {
    Notif.tampil('error', editId ? 'Gagal Mengubah Data' : 'Gagal Menyimpan', pesanError(ex), { tombol: 'Coba Lagi' });
    aturTombol();
  }
});
</script>
@endpush
