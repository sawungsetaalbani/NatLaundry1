@extends('layouts.adminn')
@section('title', 'Tambah Pesanan')

@section('heading')
  <b>Tambah</b> Pesanan
@endsection

@push('styles')
<style>
  .hidden { display: none !important; }
  .kode-line { display: flex; flex-wrap: wrap; align-items: center; gap: 12px; margin-bottom: 14px; font-size: 12px; }
  .kode-line .lbl { font-weight: 600; color: #94a3b8; }
  .kode-line #kode { font-size: 15px; font-weight: 700; letter-spacing: .15em; color: #2F5B8C; user-select: all; }
  .kode-line button { font: inherit; font-size: 11px; color: #2F5B8C; background: transparent; border: 1px solid #4F8DB8; border-radius: 6px; padding: 3px 12px; cursor: pointer; }
  .kode-line button:hover { background: #EDF0F5; }
  .blok-diskon { margin: 18px 0 4px; }
  .blok-diskon .baris { display: flex; flex-wrap: wrap; align-items: center; gap: 16px; }
  .blok-diskon label.cek { display: flex; align-items: flex-start; gap: 10px; cursor: pointer; }
  .blok-diskon input[type=checkbox] { margin-top: 3px; width: 16px; height: 16px; accent-color: #2F5B8C; }
  .blok-diskon .judul { display: block; font-size: 12px; font-weight: 600; font-style: italic; color: #2F5B8C; }
  .blok-diskon .ket { display: block; font-size: 11px; font-style: italic; color: #4F8DB8; }
  .blok-diskon .input-unit { width: 190px; }
  .blok-diskon .input-unit input:disabled { opacity: .6; }
  .summary .diskon-info { display: block; font-size: 11px; color: #4F8DB8; }
  .alert-error { margin-top: 14px; font-size: 13px; color: #dc2626; background: #fef2f2; border-radius: 8px; padding: 8px 12px; }
</style>
@endpush

@section('content')
<a href="/admin/pesanan" class="kembali" aria-label="Kembali">
  <i data-lucide="chevron-left"></i>
</a>

<form id="form" class="card form-card" onsubmit="return false" novalidate>

  {{-- Kode redeem (otomatis) --}}
  <div class="kode-line">
    <span class="lbl">KODE PESANAN</span>
    <span id="kode">-</span>
    <button type="button" id="btn-salin" title="Salin kode">Salin</button>
  </div>

  <div class="status-line">STATUS PESANAN <b>DIPROSES</b></div>

  <div class="fgrid">
    <div>
      <label for="pelanggan">Nama Pelanggan</label>
      <select id="pelanggan" name="pelanggan" class="fld">
        <option value="" disabled selected>Pilih nama pelanggan</option>
      </select>
    </div>
    <div>
      <label for="bayar">Status Pembayaran</label>
      <select id="bayar" name="bayar" class="fld">
        <option value="" disabled selected>Pilih status pembayaran</option>
        <option value="Belum Lunas">Belum Lunas</option>
        <option value="Lunas">Lunas</option>
      </select>
    </div>
    <div>
      <label for="layanan">Layanan</label>
      <select id="layanan" name="layanan" class="fld">
        <option value="" disabled selected>Pilih layanan laundry</option>
      </select>
    </div>
    <div class="weight-row">
      <div>
        <label for="berat">Kuantitas Laundry</label>
        <div class="input-unit">
          <input type="number" id="berat" name="berat" step="any" min="0" placeholder="Masukkan kuantitas">
          <span id="satuan">kg</span>
        </div>
      </div>
      <div class="price-box">
        <small>Harga Satuan</small>
        <b id="harga-satuan">Rp. -</b>
      </div>
    </div>
  </div>

  {{-- Diskon loyalitas: hanya muncul jika pelanggan sudah mencapai kelipatan 10 pesanan --}}
  <div id="blok-diskon" class="blok-diskon hidden">
    <div class="baris">
      <label class="cek">
        <input id="pakai-diskon" type="checkbox">
        <span>
          <span class="judul"><span id="info-pesanan">10 Pesanan Tercapai</span> &#127881;</span>
          <span class="ket">Terapkan diskon pesanan laundry</span>
        </span>
      </label>
      <div class="input-unit">
        <input id="persen" type="number" min="0" max="100" step="any" placeholder="Besar diskon" disabled>
        <span>%</span>
      </div>
    </div>
  </div>

  <button type="button" id="btn-tambah" class="btn lg save-service">
    <i data-lucide="plus"></i>Simpan Layanan
  </button>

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
      <small id="info-diskon" class="diskon-info hidden"></small>
      <b id="total">Rp. 0</b>
    </div>
    <div class="btns">
      <button type="submit" id="btn" class="btn lg">Simpan Data</button>
    </div>
  </div>

  <p id="error" class="alert-error hidden" role="alert"></p>
</form>
@endsection

@push('scripts')
<script>
const $ = (id) => document.getElementById(id);
let layananList = [];
let jenisMap = {};
let items = []; // { id_layanan, qty }

/* ===== Diskon loyalitas =====
   Diskon bisa dipakai bila jumlah pesanan pelanggan sebelumnya adalah kelipatan
   KELIPATAN_DISKON (10, 20, 30, ...), jadi pesanan ini adalah yang ke-11, 21, dst.
   Ubah angka ini bila aturannya berbeda. */
const KELIPATAN_DISKON = 10;
let jumlahPesanan = {}; // id_pengguna -> jumlah pesanan yang sudah ada

/* ===== Kode redeem otomatis (8 karakter, tanpa 0/O/1/I agar mudah dibaca) =====
   Catatan: variabelnya dinamai kodeBaru, BUKAN kodePesanan, karena kodePesanan
   sudah dipakai sebagai fungsi global (layout) di halaman lain. Memakai nama yang
   sama dengan `let` membuat seluruh script error dan kode tidak muncul. */
const HURUF_KODE = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
function buatKode() {
  const acak = new Uint32Array(8);
  crypto.getRandomValues(acak);
  return Array.from(acak, n => HURUF_KODE[n % HURUF_KODE.length]).join('');
}
let kodeBaru = buatKode();
$('kode').textContent = kodeBaru;

$('btn-salin').addEventListener('click', async () => {
  try {
    await navigator.clipboard.writeText(kodeBaru);
  } catch {
    const t = document.createElement('textarea');
    t.value = kodeBaru; document.body.appendChild(t); t.select();
    document.execCommand('copy'); t.remove();
  }
  $('btn-salin').textContent = 'Tersalin';
  setTimeout(() => { $('btn-salin').textContent = 'Salin'; }, 1500);
});

const cari = (id) => layananList.find(l => String(l.id_layanan) === String(id));
const daftarDari = (r) => Array.isArray(r) ? r : (r && r.data) || [];

// Label layanan: "Jenis (Tipe) - Nama Layanan", contoh: Cuci Kiloan (Regular 3x24 jam) - Setrika
const labelLayanan = (l) => {
  const jenis  = l.jenis_layanan?.nama_jenis || jenisMap[l.id_jenis] || '';
  const tipe   = String(l.tipe || '').trim();
  const kepala = [jenis, tipe && `(${tipe})`].filter(Boolean).join(' ');
  return [kepala, l.nama_layanan].filter(Boolean).join(' - ');
};

(async () => {
  try {
    const [l, p, j, ps] = await Promise.all([
      api('/layanan'),
      api('/admin/pengguna'),
      api('/jenis-layanan').catch(() => null),
      api('/admin/pesanan').catch(() => null), // untuk menghitung jumlah pesanan tiap pelanggan
    ]);
    layananList = daftarDari(l);
    daftarDari(j).forEach(x => { jenisMap[x.id_jenis] = x.nama_jenis; });
    daftarDari(ps).forEach(x => {
      const idp = x.id_pengguna ?? x.pengguna?.id_pengguna;
      if (idp != null) jumlahPesanan[idp] = (jumlahPesanan[idp] || 0) + 1;
    });

    $('pelanggan').innerHTML = '<option value="" disabled selected>Pilih nama pelanggan</option>' +
      daftarDari(p).filter(u => u.role === 'pelanggan')
       .map(u => `<option value="${u.id_pengguna}">${esc(u.nama_pengguna)}</option>`).join('');

    // jenisMap sudah terisi di atas, jadi label jenis layanan pasti muncul
    $('layanan').innerHTML = '<option value="" disabled selected>Pilih layanan laundry</option>' +
      layananList.map(x => `<option value="${x.id_layanan}">${esc(labelLayanan(x))}</option>`).join('');
  } catch (e) { showError($('error'), e); }
})();

$('layanan').addEventListener('change', () => {
  const l = cari($('layanan').value);
  $('satuan').textContent = l ? l.satuan : 'kg';
  $('harga-satuan').textContent = l ? `${rp(l.harga)}/${l.satuan}` : 'Rp. -';
});

/* ===== Diskon: tampil / sembunyi sesuai pelanggan yang dipilih ===== */
$('pelanggan').addEventListener('change', () => {
  const n = jumlahPesanan[$('pelanggan').value] || 0;
  const layak = n > 0 && n % KELIPATAN_DISKON === 0;

  $('blok-diskon').classList.toggle('hidden', !layak);
  $('info-pesanan').textContent = n + ' Pesanan Tercapai';

  // ganti pelanggan = reset diskon
  $('pakai-diskon').checked = false;
  $('persen').value = '';
  $('persen').disabled = true;
  gambar();
});

$('pakai-diskon').addEventListener('change', () => {
  const on = $('pakai-diskon').checked;
  $('persen').disabled = !on;
  if (on) $('persen').focus(); else $('persen').value = '';
  gambar();
});

$('persen').addEventListener('input', () => {
  let v = parseFloat($('persen').value);
  if (v > 100) { v = 100; $('persen').value = '100'; }
  if (v < 0) { v = 0; $('persen').value = '0'; }
  gambar();
});

// Persen diskon yang berlaku saat ini (0 bila tidak dipakai)
function persenDiskon() {
  if (!$('pakai-diskon').checked) return 0;
  const v = parseFloat($('persen').value);
  return v > 0 ? Math.min(v, 100) : 0;
}

// Subtotal semua layanan, lalu total setelah diskon
function hitungTotal() {
  const sub = items.reduce((t, it) => {
    const l = cari(it.id_layanan) || {};
    return t + Math.round(Number(l.harga || 0) * it.qty * 100) / 100;
  }, 0);
  const p = persenDiskon();
  const akhir = Math.round(sub * (1 - p / 100));
  return { sub, p, akhir: p > 0 ? akhir : sub };
}

function gambar() {
  $('tbody').innerHTML = items.map((it, i) => {
    const l = cari(it.id_layanan) || {};
    const sub = Math.round(Number(l.harga || 0) * it.qty * 100) / 100;
    const jenis = l.jenis_layanan?.nama_jenis || jenisMap[l.id_jenis] || '';
    return `
    <tr>
      <td class="c">${i + 1}.</td>
      <td>${esc(jenis)} (${esc(l.tipe || '')})<br>${esc(l.nama_layanan || '-')}</td>
      <td class="c">${angka(it.qty)} ${esc(l.satuan || '')}</td>
      <td class="c">${rp(l.harga)}/${esc(l.satuan || '')}</td>
      <td class="c">${rp(sub)}</td>
      <td class="c">
        <button type="button" class="ib" title="Hapus" onclick="hapusItem(${i})">
          <i data-lucide="trash-2"></i>
        </button>
      </td>
    </tr>`;
  }).join('') || rowsKosong(6, 'Belum ada layanan yang ditambahkan.');

  const t = hitungTotal();
  $('total').textContent = rp(t.akhir);
  const info = $('info-diskon');
  if (t.p > 0 && t.sub > 0) {
    info.textContent = `Diskon ${angka(t.p)}% (-${rp(t.sub - t.akhir)})`;
    info.classList.remove('hidden');
  } else {
    info.classList.add('hidden');
  }

  lucide.createIcons();   // gambar ulang ikon setelah tabel diisi
}

function tambahItem() {
  hideError($('error'));
  const id = $('layanan').value;
  const qty = parseFloat($('berat').value);
  if (!id) return showError($('error'), new Error('Pilih layanan terlebih dahulu.'));
  if (!(qty > 0)) return showError($('error'), new Error('Berat / jumlah harus lebih dari nol.'));

  const ada = items.find(it => String(it.id_layanan) === String(id));
  if (ada) ada.qty = Math.round((ada.qty + qty) * 100) / 100;
  else items.push({ id_layanan: id, qty });

  $('layanan').selectedIndex = 0;
  $('berat').value = '';
  $('satuan').textContent = 'kg';
  $('harga-satuan').textContent = 'Rp. -';
  gambar();
}

function hapusItem(i) { items.splice(i, 1); gambar(); }

$('btn-tambah').addEventListener('click', tambahItem);
$('berat').addEventListener('keydown', (e) => { if (e.key === 'Enter') { e.preventDefault(); tambahItem(); } });

$('form').addEventListener('submit', async (e) => {
  e.preventDefault();
  hideError($('error'));

  const idPengguna = $('pelanggan').value;
  const bayar = $('bayar').value;
  if (!idPengguna || !bayar) return showError($('error'), new Error('Pilih nama pelanggan dan status pembayaran.'));
  if (!items.length) return showError($('error'), new Error('Tambahkan minimal satu layanan.'));
  if ($('pakai-diskon').checked && !(persenDiskon() > 0)) {
    return showError($('error'), new Error('Isi besar diskon (1 - 100%) atau hilangkan centang diskon.'));
  }

  const { p, akhir } = hitungTotal();

  $('btn').disabled = true;
  let idPesanan = null;
  try {
    const res = await api('/admin/pesanan', { method: 'POST', body: {
      kode_pesanan: kodeBaru,
      id_pengguna: idPengguna,
      tgl_pesanan: hariIni(),
      status_pesanan: 'Diproses',
      status_pembayaran: bayar,
      total_harga: 0,
    } });
    idPesanan = res.data.id_pesanan;

    for (const it of items) {
      await api('/admin/detail-pesanan', { method: 'POST', body: {
        id_pesanan: idPesanan, id_layanan: it.id_layanan, kuantitas: it.qty,
      } });
    }

    // API menghitung total dari rincian layanan (tanpa diskon).
    // Bila diskon dipakai, total pesanan dikoreksi setelah semua rincian tersimpan.
    if (p > 0) {
      await api('/admin/pesanan/' + idPesanan, { method: 'PUT', body: { total_harga: akhir } });
    }

    location.href = '/admin/pesanan';
  } catch (ex) {
    if (idPesanan) { try { await api('/admin/pesanan/' + idPesanan, { method: 'DELETE' }); } catch {} }
    // kode bentrok dengan pesanan lain -> buat kode baru, admin tinggal klik simpan lagi
    if (ex.status === 422 && ex.errors?.kode_pesanan) {
      kodeBaru = buatKode();
      $('kode').textContent = kodeBaru;
    }
    showError($('error'), ex);
    $('btn').disabled = false;
  }
});

gambar();
</script>
@endpush
