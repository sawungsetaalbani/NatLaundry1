@extends('layouts.adminn')
@section('title', 'Form Pelanggan')

@php $edit = !request()->is('admin/pengguna/tambah'); @endphp

@section('heading')
  <b>{{ $edit ? 'Ubah Data' : 'Tambah' }}</b> Pelanggan
@endsection

@push('styles')
<style>
  .telp-box { display: flex; align-items: center; background: #EDF0F5; border-radius: 8px; }
  .telp-box:focus-within { box-shadow: 0 0 0 2px #4F8DB8; }
  .telp-box .pre { padding: 0 12px; font-size: 12px; font-weight: 600; color: #2F5B8C; border-right: 1px solid #cbd5e1; align-self: stretch; display: flex; align-items: center; }
  .telp-box input { flex: 1; width: 100%; min-width: 0; background: transparent; border: 0; outline: 0; box-shadow: none; color: #2F5B8C; padding: 15px 12px; font: inherit; font-size: 12px; }
  .telp-box input::placeholder { color: #4F8DB8; }

  #btn { background: var(--blue); color: #fff; font-weight: 600; transition: opacity .2s; }
  #btn:disabled { background: #9aa8ba; opacity: .55; cursor: not-allowed; }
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

  <div class="form-actions">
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
const editId = (location.pathname.match(/\/pengguna\/(\d+)\/ubah/) || [])[1];
let usernameLama = '';
let awal = null;   // isi form dari server / kondisi awal, pembanding perubahan

// Password acak untuk pelanggan baru
function buatPasswordAcak() {
  const h = 'ABCDEFGHJKLMNPQRSTUVWXYZabcdefghijkmnopqrstuvwxyz23456789';
  const a = new Uint32Array(16);
  crypto.getRandomValues(a);
  return Array.from(a, n => h[n % h.length]).join('');
}

// Nomor telepon: buang +62 / 62 / 0 di depan, sisakan angkanya saja
const bersihkanNomor = (s) => String(s || '').replace(/\D/g, '').replace(/^62/, '').replace(/^0+/, '');

const nilai = () => JSON.stringify([
  $('nama_pengguna').value.trim(),
  bersihkanNomor($('no_telpon').value),
  $('alamat').value.trim(),
]);

// Tombol aktif hanya kalau form sudah siap dan ada perubahan
const aturTombol = () => { $('btn').disabled = awal === null || nilai() === awal; };

$('form').addEventListener('input', aturTombol);
$('form').addEventListener('change', aturTombol);

// ===== Isi form saat mode ubah =====
(async () => {
  if (!editId) {            // mode tambah: kondisi awal = form kosong
    awal = nilai();
    aturTombol();
    return;
  }
  try {
    const r = await api('/admin/pengguna/' + editId);
    const x = r.data || r;
    $('nama_pengguna').value = x.nama_pengguna || '';
    $('no_telpon').value = bersihkanNomor(x.no_telpon);
    $('alamat').value = x.alamat || '';
    usernameLama = x.username || '';

    awal = nilai();         // simpan kondisi awal setelah form terisi
    aturTombol();
  } catch (e) {
    Notif.tampil('error', 'Gagal Memuat Data', pesanError(e),
      { tombol: 'Kembali', aksi: () => { location.href = '/admin/pengguna'; } });
    $('btn').disabled = true;
  }
})();

// ===== Simpan =====
$('form').addEventListener('submit', async (e) => {
  e.preventDefault();
  if ($('btn').disabled) return;

  const nama = $('nama_pengguna').value.trim();
  const nomor = bersihkanNomor($('no_telpon').value);
  const alamat = $('alamat').value.trim();

  if (!nama)   return peringatan('Nama pelanggan wajib diisi.', 'nama_pengguna');
  if (!nomor)  return peringatan('Nomor telepon wajib diisi.', 'no_telpon');
  if (!alamat) return peringatan('Alamat wajib diisi.', 'alamat');

  const body = { nama_pengguna: nama, no_telpon: '+62' + nomor, alamat };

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

    Notif.tampil('success',
      editId ? 'Data Berhasil Diubah!' : 'Pelanggan Berhasil Disimpan!',
      editId
        ? `Data pelanggan "${nama}" berhasil diperbarui. Mengalihkan ke data pelanggan...`
        : `Pelanggan "${nama}" berhasil ditambahkan. Mengalihkan ke data pelanggan...`,
      { bar: true, kunci: true });
    setTimeout(() => { location.href = '/admin/pengguna'; }, 1600);   // tombol tetap nonaktif

  } catch (ex) {
    Notif.tampil('error', editId ? 'Gagal Mengubah Data' : 'Gagal Menyimpan', pesanError(ex), { tombol: 'Coba Lagi' });
    aturTombol();
  }
});
</script>
@endpush
