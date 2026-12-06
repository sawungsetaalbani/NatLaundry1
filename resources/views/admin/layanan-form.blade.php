@extends('layouts.adminn')
@section('title', 'Form Layanan')

@php $edit = !request()->is('admin/layanan/tambah'); @endphp

@section('heading')
  <b>{{ $edit ? 'Ubah Data' : 'Tambah' }}</b> Layanan
@endsection

@push('styles')
<style>
  .hidden { display: none !important; }
  .alert-error { margin-top: 14px; font-size: 13px; color: #dc2626; background: #fef2f2; border-radius: 8px; padding: 8px 12px; }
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
    <p id="error" class="alert-error hidden" role="alert"></p>
  </div>

  <div class="below">
    <button type="submit" id="btn" class="btn lg" style="background:var(--blue);color:#fff;font-weight:600">
      {{ $edit ? 'Ubah Data' : 'Simpan Data' }}
    </button>
  </div>
</form>
@endsection

@push('scripts')
<script>
const $ = (id) => document.getElementById(id);
const editId = (location.pathname.match(/\/layanan\/(\d+)\/ubah/) || [])[1];

// Bila nilai dari database belum ada di pilihan, tambahkan agar tidak hilang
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
  } catch (e) {
    showError($('error'), e);
    if (editId) $('btn').disabled = true;
  }
})();

$('form').addEventListener('submit', async (e) => {
  e.preventDefault();
  hideError($('error'));

  const body = {
    id_jenis: $('id_jenis').value,
    tipe: $('tipe').value,
    nama_layanan: $('nama_layanan').value.trim(),
    harga: $('harga').value,
    satuan: $('satuan').value,
  };
  if (!body.id_jenis || !body.nama_layanan || body.harga === '') {
    return showError($('error'), new Error('Jenis layanan, nama layanan, dan harga wajib diisi.'));
  }

  $('btn').disabled = true;
  try {
    await api(editId ? '/admin/layanan/' + editId : '/admin/layanan', {
      method: editId ? 'PUT' : 'POST',
      body,
    });
    location.href = '/admin/layanan';
  } catch (ex) {
    showError($('error'), ex);
    $('btn').disabled = false;
  }
});
</script>
@endpush
