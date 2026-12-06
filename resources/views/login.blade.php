@extends('layouts.auth')

@section('title', 'Login Admin - NAT Laundry')

@section('content')
<div class="wrapper">
    <div class="header">
        <div class="header-left">
            <a href="{{ url('/') }}" class="back" aria-label="Kembali">
                <i data-lucide="chevron-left"></i>
            </a>
            <div>
                <small>Selamat datang,</small>
                <h1>Silahkan Login</h1>
            </div>
        </div>
        <span class="brand">NAT Laundry</span>
    </div>

    <form id="form" class="card login" novalidate>
        <div class="group">
            <label for="username">Username</label>
            <input
                type="text"
                id="username"
                name="username"
                placeholder="Masukkan username anda disini"
                autocomplete="username"
                required
            >
        </div>

        <div class="group">
            <label for="password">Password</label>
            <div class="input-wrap">
                <input
                    type="password"
                    id="password"
                    name="password"
                    placeholder="Masukkan password anda"
                    autocomplete="current-password"
                    required
                >
                <span class="toggle" id="togglePassword">
                    <i data-lucide="eye"></i>
                </span>
            </div>
        </div>

        <button type="submit" id="btn" class="btn">
            Login
        </button>

        <p class="foot">Khusus Admin NAT Laundry</p>
    </form>
</div>

{{-- POPUP --}}
<div id="modal" class="modal" role="dialog" aria-modal="true" aria-labelledby="modal-title">
    <div id="modal-box" class="modal-box">
        <div id="modal-icon" class="modal-icon"></div>
        <h2 id="modal-title" class="modal-title"></h2>
        <p id="modal-text" class="modal-text"></p>

        <div id="modal-bar" class="modal-bar"><span></span></div>

        <button type="button" id="modal-btn" class="btn modal-btn"></button>
    </div>
</div>
@endsection

@push('scripts')
<script>
const hapusCookieAdmin = () => {
    document.cookie = 'admin_token=; path=/; max-age=0; SameSite=Lax';
};

// Pengecekan sesi login
if (new URLSearchParams(location.search).has('sesi')) {
    Auth.clear();
    hapusCookieAdmin();
} else if (Auth.isLoggedIn()) {
    if (Auth.getUser()?.role === 'admin') {
        location.href = '/admin';
    } else {
        Auth.clear();
        hapusCookieAdmin();
    }
}

// ===== Popup =====
const modal     = document.getElementById('modal');
const modalBox  = document.getElementById('modal-box');
const modalIcon = document.getElementById('modal-icon');
const modalTtl  = document.getElementById('modal-title');
const modalTxt  = document.getElementById('modal-text');
const modalBar  = document.getElementById('modal-bar');
const modalBtn  = document.getElementById('modal-btn');

const IKON = {
    success: '<svg viewBox="0 0 24 24"><path d="M5 13l4 4L19 7"/></svg>',
    error:   '<svg viewBox="0 0 24 24"><path d="M6 6l12 12M18 6L6 18"/></svg>',
    warning: '<svg viewBox="0 0 24 24"><path d="M12 6v8m0 4h.01"/></svg>',
};

let kunci = false; // popup sukses tidak boleh ditutup

function tampilPopup(tipe, judul, teks, { tombol = '', bar = false } = {}) {
    modalIcon.className = 'modal-icon ' + tipe;
    modalIcon.innerHTML = IKON[tipe];
    modalTtl.textContent = judul;
    modalTxt.textContent = teks;

    modalBar.classList.toggle('show', bar);

    modalBtn.className = 'btn modal-btn ' + tipe + (tombol ? ' show' : '');
    modalBtn.textContent = tombol;

    modalBox.classList.remove('pop', 'shake');
    void modalBox.offsetWidth; // restart animasi
    modalBox.classList.add(tipe === 'success' ? 'pop' : 'shake');

    modal.classList.add('show');
    if (tombol) modalBtn.focus();
}

function tutupPopup() {
    modal.classList.remove('show');
}

modalBtn.addEventListener('click', () => {
    tutupPopup();
    document.getElementById('password').focus();
});
modal.addEventListener('click', (e) => { if (e.target === modal && !kunci) tutupPopup(); });
document.addEventListener('keydown', (e) => { if (e.key === 'Escape' && !kunci) tutupPopup(); });

// ===== Proses login =====
document.getElementById('form').addEventListener('submit', async (e) => {
    e.preventDefault();

    const btn = document.getElementById('btn');
    const username = document.getElementById('username').value.trim();
    const password = document.getElementById('password').value;

    if (!username || !password) {
        tampilPopup('warning', 'Data Belum Lengkap', 'Username dan password wajib diisi.', { tombol: 'Oke' });
        return;
    }

    btn.disabled = true;
    btn.textContent = 'Memproses...';

    try {
        const res = await api('/auth/login', {
            method: 'POST',
            body: { username, password }
        });

        const { pengguna, token } = res.data;

        // Hanya admin yang boleh masuk
        if (pengguna?.role !== 'admin') {
            Auth.clear();
            hapusCookieAdmin();
            throw new Error('Akun ini tidak punya akses admin.');
        }

        // Simpan sesi admin
        Auth.setSession(token, pengguna);

        // Cookie untuk middleware AdminOnly
        document.cookie = 'admin_token=' + encodeURIComponent(token) +
            '; path=/; max-age=604800; SameSite=Lax';

        kunci = true;
        tampilPopup(
            'success',
            'Login Berhasil!',
            'Selamat datang, ' + (pengguna.nama_pengguna || pengguna.username || 'Admin') + '. Mengalihkan ke dashboard...',
            { bar: true }
        );
        setTimeout(() => { location.href = '/admin'; }, 1600);

    } catch (ex) {
        const pesan = ex.errors
            ? Object.values(ex.errors).flat().join(' ')
            : (ex.message || 'Username atau password salah.');

        tampilPopup('error', 'Login Gagal', pesan, { tombol: 'Coba Lagi' });

        document.getElementById('password').value = '';
        btn.disabled = false;
        btn.textContent = 'Login';
    }
});

// Tampilkan / sembunyikan password
document.getElementById('togglePassword').addEventListener('click', () => {
    const password = document.getElementById('password');
    const tampil = password.type === 'password';

    password.type = tampil ? 'text' : 'password';
    // buat ulang <i>, karena lucide mengubah <i> lama menjadi <svg>
    document.getElementById('togglePassword').innerHTML =
        '<i data-lucide="' + (tampil ? 'eye-off' : 'eye') + '"></i>';

    lucide.createIcons();
});

lucide.createIcons();
</script>
@endpush
