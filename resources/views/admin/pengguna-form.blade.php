@extends('layouts.adminn')
@section('title', 'Form Pelanggan')

@php $edit = !request()->is('admin/pengguna/tambah'); @endphp

@section('heading')
  <b>{{ $edit ? 'Ubah Data' : 'Tambah' }}</b> Pelanggan
@endsection

@push('styles')
<style>
  .hidden { display: none !important; }
  .alert-error { margin-top: 14px; font-size: 13px; color: #dc2626; background: #fef2f2; border-radius: 8px; padding: 8px 12px; }

  .telp-box { display: flex; align-items: center; background: #EDF0F5; border-radius: 8px; }
  .telp-box:focus-within { box-shadow: 0 0 0 2px #4F8DB8; }
  .telp-box .pre { padding: 0 12px; font-size: 12px; font-weight: 600; color: #2F5B8C; border-right: 1px solid #cbd5e1; align-self: stretch; display: flex; align-items: center; }
  .telp-box input { flex: 1; width: 100%; min-width: 0; background: transparent; border: 0; outline: 0; box-shadow: none; color: #2F5B8C; padding: 15px 12px; font: inherit; font-size: 12px; }
  .telp-box input::placeholder { color: #4F8DB8; }
</style>
@endpush

@section('content')
<a href="/admin/pengguna" class="kembali" aria-label="Kembali">
  <i data-lucide="chevron-left"></i>
</a>

<form id="form" class="card form-card" onsubmit="return false" novalidate>
  <div class="fgrid">
    <div class="col-stack">
      <div>
        <label for="nama_pengguna">Nama Pelanggan</label>
        <input type="text" id="nama_pengguna" autocomplete="off" placeholder="Masukkan nama pelanggan">
      </div>
      <div>
        <label for="no_telpon">Nomor Telepon</label>
        <div class="telp-box">
          <span class="pre">+62</span>
          <input id="no_telpon" type="tel" inputmode="numeric" autocomplete="off" placeholder="Nomor telepon">
        </div>
      </div>
    </div>
    <div class="col-stack">
      <div class="stretch" style="flex:1">
        <label for="alamat">Alamat</label>
        <textarea id="alamat" placeholder="Masukkan alamat pelanggan"></textarea>
      </div>
    </div>
  </div>

  <p id="error" class="alert-error hidden" role="alert"></p>

  <div class="form-actions">
    <button type="submit" id="btn" class="btn lg" style="background:var(--blue);color:#fff;font-weight:600">
      {{ $edit ? 'Ubah Data' : 'Simpan Data' }}
    </button>
  </div>
</form>
@endsection

@push('scripts')
<script>
const $ = (id) => document.getElementById(id);
const editId = (location.pathname.match(/\/pengguna\/(\d+)\/ubah/) || [])[1];
let usernameLama = '';   // dipertahankan saat mengubah data

// Password acak untuk pelanggan baru (pelanggan tidak login lewat akun ini)
function buatPasswordAcak() {
  const h = 'ABCDEFGHJKLMNPQRSTUVWXYZabcdefghijkmnopqrstuvwxyz23456789';
  const a = new Uint32Array(16);
  crypto.getRandomValues(a);
  return Array.from(a, n => h[n % h.length]).join('');
}

// Nomor telepon: buang +62 / 62 / 0 di depan, sisakan angkanya saja
const bersihkanNomor = (s) => String(s || '').replace(/\D/g, '').replace(/^62/, '').replace(/^0+/, '');

// ===== Isi form saat mode ubah =====
(async () => {
  if (!editId) return;
  try {
    const r = await api('/admin/pengguna/' + editId);
    const x = r.data || r;   // dukung respons dibungkus {data} maupun langsung
    $('nama_pengguna').value = x.nama_pengguna || '';
    $('no_telpon').value = bersihkanNomor(x.no_telpon);
    $('alamat').value = x.alamat || '';
    usernameLama = x.username || '';
  } catch (e) {
    showError($('error'), e);
    $('btn').disabled = true;
  }
})();

// ===== Simpan =====
$('form').addEventListener('submit', async (e) => {
  e.preventDefault();
  hideError($('error'));

  const nomor = bersihkanNomor($('no_telpon').value);
  const body = {
    nama_pengguna: $('nama_pengguna').value.trim(),
    no_telpon: nomor ? '+62' + nomor : '',
    alamat: $('alamat').value.trim(),
  };
  if (!body.nama_pengguna || !body.no_telpon || !body.alamat) {
    return showError($('error'), new Error('Nama, nomor telepon, dan alamat wajib diisi.'));
  }

  if (editId) {
    body.username = usernameLama;            // tidak diubah
  } else {
    body.username = 'p' + nomor;             // dibuat otomatis dari nomor telepon
    body.password = buatPasswordAcak();
    body.role = 'pelanggan';
  }

  $('btn').disabled = true;
  try {
    await api(editId ? '/admin/pengguna/' + editId : '/admin/pengguna', {
      method: editId ? 'PUT' : 'POST',
      body,
    });
    location.href = '/admin/pengguna';
  } catch (ex) {
    showError($('error'), ex);
    $('btn').disabled = false;
  }
});
</script>
@endpush
