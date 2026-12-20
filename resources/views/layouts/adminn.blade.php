<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>@yield('title', 'Admin') - NAT Laundry</title>

  <script>
    try {
      const u = JSON.parse(localStorage.getItem('pengguna'));
      if (!localStorage.getItem('token') || !u || u.role !== 'admin') location.replace('/login');
    } catch (e) { location.replace('/login'); }
  </script>

  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="{{ asset('css/dashboard.css') }}">
  <link rel="stylesheet" href="{{ asset('css/admin.css') }}">
  @stack('styles')
  <style>
    /* Pop up konfirmasi logout */
    .modal-logout { position: fixed; inset: 0; z-index: 100; display: none; align-items: center; justify-content: center; padding: 16px; background: rgba(0,0,0,.4); }
    .modal-logout.show { display: flex; }
    .modal-logout .box { width: 100%; max-width: 384px; background: #fff; border-radius: 16px; padding: 24px; box-shadow: 0 20px 40px rgba(0,0,0,.2); }
    .modal-logout .head { display: flex; align-items: center; gap: 12px; color: #274C78; }
    .modal-logout .head h2 { margin: 0; font-size: 20px; font-weight: 700; }
    .modal-logout .head svg { width: 24px; height: 24px; flex-shrink: 0; }
    .modal-logout p { margin: 20px 0 0; font-size: 14px; color: #2F5B8C; }
    .modal-logout .aksi { margin-top: 32px; display: flex; justify-content: flex-end; gap: 12px; }
    .modal-logout .aksi button { border: 0; border-radius: 8px; padding: 8px 24px; font: inherit; font-size: 14px; font-weight: 500; cursor: pointer; }
    .modal-logout .batal { background: #E3ECF6; color: #4F94CD; }
    .modal-logout .batal:hover { background: #e2e8f0; }
    .modal-logout .ya { background: #2F5B8C; color: #fff; }
    .modal-logout .ya:hover { background: #274C78; }
  </style>
</head>
<body>

  @php
    $menu = [
      ['/admin',               'Dashboard',         'layout-dashboard', request()->is('admin')],
      ['/admin/pesanan',       'Data Pesanan',      'shopping-cart',    request()->is('admin/pesanan', 'admin/pesanan/*')],
      ['/admin/pengguna',      'Data Pelanggan',    'users',            request()->is('admin/pengguna', 'admin/pengguna/*')],
      ['/admin/layanan',       'Data Layanan',      'package',          request()->is('admin/layanan', 'admin/layanan/*')],
      ['/admin/jenis-layanan', 'Jenis Layanan',     'layers',           request()->is('admin/jenis-layanan')],
      ['/admin/laporan',       'Laporan Transaksi', 'file-text',        request()->is('admin/laporan')],
    ];
  @endphp

  <!-- SIDEBAR -->
  <input type="checkbox" id="toggle-sidebar" hidden>
  <aside class="sidebar">
    <div class="logo">
      <img src="{{ asset('images/nat-white.png') }}" alt="NAT Laundry" style="height: 40px; width: auto; display: block;">
    </div>
    <hr style="border: 1px dashed var(--sky); margin-bottom: 40px;">
    <nav>
      @foreach ($menu as [$url, $nama, $ikon, $aktif])
        <a href="{{ $url }}" @if ($aktif) class="active" @endif>
          <i data-lucide="{{ $ikon }}"></i>{{ $nama }}
        </a>
      @endforeach
    </nav>
  </aside>
  <label for="toggle-sidebar" class="overlay"></label>

  <main class="content">
    <div class="topbar">
      <label for="toggle-sidebar" class="menu-toggle" aria-label="Buka menu"><i data-lucide="menu"></i></label>
      <h1>@yield('heading')</h1>

      <details class="admin">
        <summary>
          <i data-lucide="user-round"></i>
          <div><b id="u-nama">-</b><small>Administrator</small></div>
          <i data-lucide="chevron-down"></i>
        </summary>
        <div class="dropdown">
          <p><b>Halo, <span id="u-nama-menu">-</span>!</b>Administrator</p>
          <a href="#" id="btn-logout" class="btn"><i data-lucide="log-out"></i>Logout</a>
        </div>
      </details>
    </div>

    @yield('content')
  </main>

  <!-- POP UP KONFIRMASI LOGOUT -->
  <div id="modal-logout" class="modal-logout">
    <div class="box" role="dialog" aria-modal="true" aria-labelledby="judul-logout">
      <div class="head">
        <i data-lucide="shield-alert"></i>
        <h2 id="judul-logout">Logout</h2>
      </div>
      <p>Apakah anda yakin ingin mengakhiri sesi ini?</p>
      <div class="aksi">
        <button type="button" id="batal-logout" class="batal">Batal</button>
        <button type="button" id="ya-logout" class="ya">Logout</button>
      </div>
    </div>
  </div>

  <!-- ICON LUCIDE -->
  <script src="https://unpkg.com/lucide@latest"></script>
  <script src="{{ asset('js/api.js') }}"></script>
  <script src="{{ asset('js/admin.js') }}"></script>
  <script>
    lucide.createIcons();

    // Nama admin di topbar & dropdown
    const namaUser = Auth.getUser()?.nama_pengguna || '-';
    document.getElementById('u-nama').textContent = namaUser;
    document.getElementById('u-nama-menu').textContent = namaUser;

    // Logout dengan pop up konfirmasi
    const modalLogout = document.getElementById('modal-logout');
    const bukaModal = (buka) => modalLogout.classList.toggle('show', buka);

    document.getElementById('btn-logout').addEventListener('click', (e) => {
      e.preventDefault();
      document.querySelector('details.admin').removeAttribute('open');  // tutup dropdown profil
      bukaModal(true);
    });
    document.getElementById('batal-logout').addEventListener('click', () => bukaModal(false));
    document.getElementById('ya-logout').addEventListener('click', () => logout());
    modalLogout.addEventListener('click', (e) => { if (e.target === modalLogout) bukaModal(false); });
    document.addEventListener('keydown', (e) => { if (e.key === 'Escape') bukaModal(false); });
  </script>
  @stack('scripts')
</body>
</html>
