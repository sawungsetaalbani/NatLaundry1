<style>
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

  .np-actions { display: none; gap: 10px; margin-top: 20px; }
  .np-actions.show { display: flex; }
  .np-btn { flex: 1; padding: 11px 16px; border: 0; border-radius: 10px; background: #315B8C; color: #fff; font-family: inherit; font-size: 13px; font-weight: 600; cursor: pointer; transition: background .2s ease; }
  .np-btn:hover { background: #244a78; }
  .np-btn.success { background: #2e8b57; }
  .np-btn.success:hover { background: #26744a; }
  .np-btn.error { background: #c0392b; }
  .np-btn.error:hover { background: #a53125; }
  .np-btn.warning { background: #b7791f; }
  .np-btn.warning:hover { background: #9a6518; }
  .np-btn.ghost { background: #C2D0E7; color: #315B8C; }
  .np-btn.ghost:hover { background: #b5c7e2; }

  @keyframes npPop   { 0% { transform: scale(.85); opacity: 0; } 100% { transform: scale(1); opacity: 1; } }
  @keyframes npShake { 0%, 100% { transform: translateX(0); } 20%, 60% { transform: translateX(-8px); } 40%, 80% { transform: translateX(8px); } }
  @keyframes npBar   { from { width: 0; } to { width: 100%; } }
</style>

<div id="np" class="np" role="dialog" aria-modal="true" aria-labelledby="np-title">
  <div id="np-box" class="np-box">
    <div id="np-icon" class="np-icon"></div>
    <h2 id="np-title" class="np-title"></h2>
    <p id="np-text" class="np-text"></p>
    <div id="np-bar" class="np-bar"><span></span></div>
    <div id="np-actions" class="np-actions">
      <button type="button" id="np-batal" class="np-btn ghost" hidden></button>
      <button type="button" id="np-btn" class="np-btn" hidden></button>
    </div>
  </div>
</div>

<script>
(() => {
  const el = (id) => document.getElementById(id);
  const root = el('np'), box = el('np-box'), ikon = el('np-icon');
  const judul = el('np-title'), teks = el('np-text'), bar = el('np-bar');
  const actions = el('np-actions'), btnOk = el('np-btn'), btnNo = el('np-batal');

  const IKON = {
    success: '<svg viewBox="0 0 24 24"><path d="M5 13l4 4L19 7"/></svg>',
    error:   '<svg viewBox="0 0 24 24"><path d="M6 6l12 12M18 6L6 18"/></svg>',
    warning: '<svg viewBox="0 0 24 24"><path d="M12 6v8m0 4h.01"/></svg>',
  };

  let kunci = false;
  let aksiLuar = null;
  let timer = null;

  function tutup() {
    clearTimeout(timer);
    root.classList.remove('show');
  }

  function tampil(tipe, judulTeks, isi, {
    tombol = '', tombolGaya = '', aksi = null,
    batal = '', aksiBatal = null,
    bar: pakaiBar = false, kunci: kunciPopup = false, otomatis = 0,
  } = {}) {
    clearTimeout(timer);
    kunci = kunciPopup;

    const aksiOk = () => { tutup(); if (aksi) aksi(); };
    const aksiNo = () => { tutup(); if (aksiBatal) aksiBatal(); };
    aksiLuar = batal ? aksiNo : aksiOk;

    ikon.className = 'np-icon ' + tipe;
    ikon.innerHTML = IKON[tipe];
    judul.textContent = judulTeks;
    teks.textContent = isi;

    bar.classList.toggle('show', pakaiBar);

    btnOk.hidden = !tombol;
    btnOk.className = 'np-btn ' + (tombolGaya || tipe);
    btnOk.textContent = tombol;
    btnOk.onclick = aksiOk;

    btnNo.hidden = !batal;
    btnNo.textContent = batal;
    btnNo.onclick = aksiNo;

    actions.classList.toggle('show', !!(tombol || batal));

    box.classList.remove('pop', 'shake');
    void box.offsetWidth;   // restart animasi
    box.classList.add(tipe === 'error' ? 'shake' : 'pop');

    root.classList.add('show');
    if (batal) btnNo.focus();
    else if (tombol) btnOk.focus();

    if (otomatis) timer = setTimeout(tutup, otomatis);
  }

  root.addEventListener('click', (e) => { if (e.target === root && !kunci) aksiLuar(); });
  document.addEventListener('keydown', (e) => {
    if (e.key === 'Escape' && root.classList.contains('show') && !kunci) aksiLuar();
  });

  window.Notif = { tampil, tutup };
  window.pesanError = (e) =>
    e.errors ? Object.values(e.errors).flat().join(' ') : (e.message || 'Terjadi kesalahan, coba lagi.');

  window.peringatan = (isi, fokus) =>
    tampil('warning', 'Data Belum Lengkap', isi, { tombol: 'Oke', aksi: () => { if (fokus) el(fokus).focus(); } });
})();
</script>
