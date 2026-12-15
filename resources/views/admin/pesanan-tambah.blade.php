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

  /* Total + info diskon sebaris (diskon di samping angka total, warna merah) */
  .summary .t .total-row { display: flex; flex-wrap: wrap; align-items: baseline; gap: 6px 12px; }
  .summary .t .total-row .diskon-info { display: inline; font-size: 12px; font-weight: 600; color: #dc2626; }

  /* ===== Popup notifikasi (data belum lengkap / gagal / berhasil) ===== */
  .np { position: fixed; inset: 0; z-index: 999; display: none; align-items: center; justify-content: center; padding: 16px; background: rgba(15, 30, 55, .55); }
  .np.show { display: flex; }
  .np-box { width: 100%; max-width: 360px; padding: 28px 24px 24px; border-radius: 18px; background: #fff; text-align: center; box-shadow: 0 12px 32px rgba(49, 91, 140, .25); }
  .np-box.pop   { animation: npPop .3s ease; }
  .np-box.shake { animation: npShake .4s ease; }
  .np-icon { width: 56px; height: 56px; margin: 0 auto 14px; border-radius: 50%; display: flex; align-items: center; justify-content: center; }
  .np-icon svg { width: 28px; height: 28px; fill: none; stroke: currentColor; stroke-width: 2.5; stroke-linecap: round; stroke-linejoin: round; }
  .np-icon.success { background: #e3f4ea; color: #2e8b57; }
  .np-icon.error   { background: #fbe9e7; color: #c0392b; }
  .np-icon.warning { background: #fff4d6; color: #b7791f; }
  .np-title { font-size: 17px; font-weight: 600; color: #315B8C; }
  .np-text  { margin-top: 6px; font-size: 13px; line-height: 1.6; color: #4D8DBA; }
  .np-bar { display: none; height: 4px; margin-top: 18px; border-radius: 4px; background: #e3ecf6; overflow: hidden; }
  .np-bar.show { display: block; }
  .np-bar span { display: block; width: 0; height: 100%; background: #2e8b57; animation: npBar 1.6s linear forwards; }
  .np-btn { display: none; width: 100%; margin-top: 20px; padding: 11px 16px; border: 0; border-radius: 10px; background: #315B8C; color: #fff; font-family: inherit; font-size: 13px; font-weight: 600; cursor: pointer; }
  .np-btn.show { display: block; }
  .np-btn:hover { background: #244a78; }
  .np-btn.error { background: #c0392b; }
  .np-btn.error:hover { background: #a53125; }
  .np-btn.warning { background: #b7791f; }
  .np-btn.warning:hover { background: #9a6518; }
  @keyframes npPop   { 0% { transform: scale(.85); opacity: 0; } 100% { transform: scale(1); opacity: 1; } }
  @keyframes npShake { 0%, 100% { transform: translateX(0); } 20%, 60% { transform: translateX(-8px); } 40%, 80% { transform: translateX(8px); } }
  @keyframes npBar   { from { width: 0; } to { width: 100%; } }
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
    <div class="baris" style="margin-bottom: 40px;">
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
      <div class="total-row">
        <b id="total">Rp. 0</b>
        <small id="info-diskon" class="diskon-info hidden"></small>
      </div>
    </div>
    <div class="btns">
      <button type="submit" id="btn" class="btn lg">Simpan Data</button>
    </div>
  </div>
</form>

{{-- POPUP NOTIFIKASI --}}
<div id="np" class="np" role="dialog" aria-modal="true" aria-labelledby="np-title">
  <div id="np-box" class="np-box">
    <div id="np-icon" class="np-icon"></div>
    <h2 id="np-title" class="np-title"></h2>
    <p id="np-text" class="np-text"></p>
    <div id="np-bar" class="np-bar"><span></span></div>
    <button type="button" id="np-btn" class="np-btn"></button>
  </div>
</div>
@endsection

@push('scripts')
<script>
const $ = (id) => document.getElementById(id);
let layananList = [];
let jenisMap = {};
let items = []; // { id_layanan, qty }


const KELIPATAN_DISKON = 10;
let jumlahPesanan = {}; // id_pengguna -> jumlah pesanan yang sudah ada

/* ===== Popup notifikasi ===== */
const Notif = (() => {
  const root = $('np'), box = $('np-box'), ikon = $('np-icon');
  const judul = $('np-title'), teks = $('np-text'), bar = $('np-bar'), btn = $('np-btn');

  const IKON = {
    success: '<svg viewBox="0 0 24 24"><path d="M5 13l4 4L19 7"/></svg>',
    error:   '<svg viewBox="0 0 24 24"><path d="M6 6l12 12M18 6L6 18"/></svg>',
    warning: '<svg viewBox="0 0 24 24"><path d="M12 6v8m0 4h.01"/></svg>',
  };

  let kunci = false;      // popup sukses tidak boleh ditutup
  let aksiTutup = null;

  function tutup() { root.classList.remove('show'); }

  // opsi: { tombol, aksi, bar, kunci }
  function tampil(tipe, judulTeks, isi, { tombol = '', aksi = null, bar: pakaiBar = false, kunci: kunciPopup = false } = {}) {
    kunci = kunciPopup;
    aksiTutup = () => { tutup(); if (aksi) aksi(); };

    ikon.className = 'np-icon ' + tipe;
    ikon.innerHTML = IKON[tipe];
    judul.textContent = judulTeks;
    teks.textContent = isi;

    bar.classList.toggle('show', pakaiBar);

    btn.className = 'np-btn ' + tipe + (tombol ? ' show' : '');
    btn.textContent = tombol;
    btn.onclick = aksiTutup;

    box.classList.remove('pop', 'shake');
    void box.offsetWidth;   // restart animasi
    box.classList.add(tipe === 'success' ? 'pop' : 'shake');

    root.classList.add('show');
    if (tombol) btn.focus();
  }

  root.addEventListener('click', (e) => { if (e.target === root && !kunci) aksiTutup(); });
  document.addEventListener('keydown', (e) => {
    if (e.key === 'Escape' && root.classList.contains('show') && !kunci) aksiTutup();
  });

  return { tampil, tutup };
})();

// pesan dari API (validasi atau umum)
const pesanError = (e) =>
  e.errors ? Object.values(e.errors).flat().join(' ') : (e.message || 'Terjadi kesalahan, coba lagi.');

// peringatan: data belum lengkap, lalu fokus ke kolom yang kurang
const peringatan = (teks, fokus) =>
  Notif.tampil('warning', 'Data Belum Lengkap', teks, { tombol: 'Oke', aksi: () => fokus && $(fokus).focus() });

/* ===== Kode pesanan otomatis ===== */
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
      api('/admin/pesanan').catch(() => null),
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

    $('layanan').innerHTML = '<option value="" disabled selected>Pilih layanan laundry</option>' +
      layananList.map(x => `<option value="${x.id_layanan}">${esc(labelLayanan(x))}</option>`).join('');
  } catch (e) {
    Notif.tampil('error', 'Gagal Memuat Data', pesanError(e), { tombol: 'Oke' });
  }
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

function persenDiskon() {
  if (!$('pakai-diskon').checked) return 0;
  const v = parseFloat($('persen').value);
  return v > 0 ? Math.min(v, 100) : 0;
}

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

  lucide.createIcons();
}

function tambahItem() {
  const id = $('layanan').value;
  const qty = parseFloat($('berat').value);
  if (!id) return peringatan('Pilih layanan terlebih dahulu.', 'layanan');
  if (!(qty > 0)) return peringatan('Berat / jumlah harus lebih dari nol.', 'berat');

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

  const idPengguna = $('pelanggan').value;
  const bayar = $('bayar').value;

  if (!idPengguna) return peringatan('Pilih nama pelanggan terlebih dahulu.', 'pelanggan');
  if (!bayar)      return peringatan('Pilih status pembayaran terlebih dahulu.', 'bayar');
  if (!items.length) return peringatan('Tambahkan minimal satu layanan ke daftar pesanan.', 'layanan');
  if ($('pakai-diskon').checked && !(persenDiskon() > 0)) {
    return peringatan('Isi besar diskon (1 - 100%) atau hilangkan centang diskon.', 'persen');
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

    if (p > 0) {
      await api('/admin/pesanan/' + idPesanan, { method: 'PUT', body: { total_harga: akhir } });
    }

    // Berhasil: popup terkunci, lalu pindah ke daftar pesanan
    Notif.tampil('success', 'Pesanan Berhasil Disimpan!',
      `Pesanan ${kodeBaru} berhasil ditambahkan. Mengalihkan ke data pesanan...`,
      { bar: true, kunci: true });
    setTimeout(() => { location.href = '/admin/pesanan'; }, 1600);   // tombol Simpan tetap nonaktif

  } catch (ex) {
    if (idPesanan) { try { await api('/admin/pesanan/' + idPesanan, { method: 'DELETE' }); } catch {} }

    // kode bentrok dengan pesanan lain -> buat kode baru, admin tinggal klik simpan lagi
    if (ex.status === 422 && ex.errors?.kode_pesanan) {
      kodeBaru = buatKode();
      $('kode').textContent = kodeBaru;
    }

    Notif.tampil('error', 'Gagal Menyimpan', pesanError(ex), { tombol: 'Coba Lagi' });
    $('btn').disabled = false;
  }
});

gambar();
</script>
@endpush
