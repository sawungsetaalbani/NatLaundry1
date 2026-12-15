@extends('layouts.adminn')
@section('title', 'Jenis Layanan')
@section('heading')<b>Jenis</b> Layanan @endsection

@section('content')
    <div class="split">
      <form class="add-card" id="form-tambah" novalidate>
        <h2>Tambah Layanan</h2>
        <p>Jenis Layanan</p>
        <input type="text" id="jenis" placeholder="Masukkan jenis layanan laundry" autocomplete="off">
        <div class="btn-row"><button type="submit" id="btn-tambah" class="btn lg"><i data-lucide="plus"></i>Simpan Data</button></div>
      </form>

      <div>
        <form class="search" onsubmit="return false">
          <div class="search-wrap">
              <i data-lucide="search"></i>
              <input type="search" id="cari" placeholder="Cari jenis layanan disini">
          </div>
        </form>
        <section class="card table-wrap">
          <table class="light-th" id="tabel"></table>
        </section>
      </div>
    </div>

    <input type="checkbox" id="open-edit" hidden>
    <div class="edit-overlay">
        <label for="open-edit" class="edit-backdrop"></label>

        <div class="edit-popup">
            <div class="edit-head">
                <h2>Ubah Data Layanan</h2>
                <label for="open-edit" class="edit-close" aria-label="Tutup">
                    <i data-lucide="x"></i>
                </label>
            </div>

            <form id="form-ubah" novalidate>
                <div class="edit-preview">
                    <label>Jenis Layanan Sebelumnya</label>
                    <label id="jenis-lama" style="font-weight: 600; font-size: 18px;"></label>
                </div>
                <div class="filter-divider"></div>
                <div class="edit-field">
                    <label for="jenis-baru">Jenis Layanan Baru</label>
                    <input type="text" id="jenis-baru" placeholder="Masukkan jenis layanan baru" autocomplete="off">
                </div>

                <div class="edit-actions">
                    <button type="submit" id="btn-ubah" class="btn lg">Ubah Data</button>
                </div>
            </form>
        </div>
    </div>

    @include('partials.notif')
@endsection

@push('scripts')
<script>
const $ = (id) => document.getElementById(id);
const HEAD = `<tr><th class="c">No.</th><th class="c">Aksi</th><th class="c">Jenis Layanan</th></tr>`;
const kosong = (teks) => `<tr><td colspan="3" class="c">${teks}</td></tr>`;

let daftar = [];
let editId = null;

// ---- tabel (dengan pencarian) ----
function gambar() {
    const kata = $('cari').value.trim().toLowerCase();
    const hasil = daftar.filter(x => String(x.nama_jenis).toLowerCase().includes(kata));

    $('tabel').innerHTML = HEAD + (hasil.map((x, i) => `
        <tr>
            <td class="c">${i + 1}.</td>
            <td>
                <div class="acts">
                    <button type="button" class="ib" title="Ubah" data-ubah="${x.id_jenis}"><i data-lucide="pencil"></i></button>
                    <button type="button" class="ib" title="Hapus" data-hapus="${x.id_jenis}"><i data-lucide="trash"></i></button>
                </div>
            </td>
            <td class="c">${esc(x.nama_jenis)}</td>
        </tr>`).join('') || kosong('Belum ada jenis layanan.'));

    lucide.createIcons();
}

async function muat() {
    $('tabel').innerHTML = HEAD + kosong('Memuat jenis layanan...');
    try {
        const res = await api('/jenis-layanan');
        daftar = res.data || [];
        gambar();
    } catch (e) {
        $('tabel').innerHTML = HEAD + kosong(esc(e.message));
    }
}

// ---- tambah ----
$('form-tambah').addEventListener('submit', async (e) => {
    e.preventDefault();

    const nama = $('jenis').value.trim();
    if (!nama) return peringatan('Jenis layanan wajib diisi.', 'jenis');

    $('btn-tambah').disabled = true;
    try {
        await api('/admin/jenis-layanan', { method: 'POST', body: { nama_jenis: nama } });
        $('jenis').value = '';
        muat();
        Notif.tampil('success', 'Berhasil Disimpan!',
            `Jenis layanan "${nama}" berhasil ditambahkan.`, { otomatis: 1800 });
    } catch (ex) {
        Notif.tampil('error', 'Gagal Menyimpan', pesanError(ex), { tombol: 'Coba Lagi' });
    }
    $('btn-tambah').disabled = false;
});

// ---- klik tombol ubah / hapus di tabel ----
$('tabel').addEventListener('click', (e) => {
    const bUbah = e.target.closest('[data-ubah]');
    const bHapus = e.target.closest('[data-hapus]');

    // buka popup ubah (popup dari FE)
    if (bUbah) {
        const x = daftar.find(d => String(d.id_jenis) === bUbah.dataset.ubah);
        if (!x) return;
        editId = x.id_jenis;
        $('jenis-lama').textContent = x.nama_jenis;
        $('jenis-baru').value = '';
        $('open-edit').checked = true;
        $('jenis-baru').focus();
    }

    // konfirmasi hapus dulu
    if (bHapus) {
        const x = daftar.find(d => String(d.id_jenis) === bHapus.dataset.hapus);
        if (!x) return;

        Notif.tampil('warning', 'Hapus Jenis Layanan?',
            `Jenis layanan "${x.nama_jenis}" akan dihapus dan tidak bisa dikembalikan.`, {
            tombol: 'Ya, Hapus',
            tombolGaya: 'error',
            batal: 'Batal',
            aksi: () => prosesHapus(x),
        });
    }
});

async function prosesHapus(x) {
    try {
        await api('/admin/jenis-layanan/' + x.id_jenis, { method: 'DELETE' });
        muat();
        Notif.tampil('success', 'Berhasil Dihapus!',
            `Jenis layanan "${x.nama_jenis}" berhasil dihapus.`, { otomatis: 1800 });
    } catch (ex) {
        Notif.tampil('error', 'Gagal Menghapus', pesanError(ex), { tombol: 'Oke' });
    }
}

// ---- simpan perubahan ----
$('form-ubah').addEventListener('submit', async (e) => {
    e.preventDefault();

    const nama = $('jenis-baru').value.trim();
    if (!nama) return peringatan('Jenis layanan baru wajib diisi.', 'jenis-baru');

    $('btn-ubah').disabled = true;
    try {
        await api('/admin/jenis-layanan/' + editId, { method: 'PUT', body: { nama_jenis: nama } });
        $('open-edit').checked = false;
        editId = null;
        muat();
        Notif.tampil('success', 'Berhasil Diubah!',
            `Jenis layanan berhasil diubah menjadi "${nama}".`, { otomatis: 1800 });
    } catch (ex) {
        Notif.tampil('error', 'Gagal Mengubah', pesanError(ex), { tombol: 'Coba Lagi' });
    }
    $('btn-ubah').disabled = false;
});

$('cari').addEventListener('input', gambar);

muat();
</script>
@endpush
