@extends('layouts.adminn')
@section('title', 'Jenis Layanan')
@section('heading')<b>Jenis</b> Layanan @endsection

@section('content')
    <div class="split">
      <form class="add-card" id="form-tambah" novalidate>
        <h2>Tambah Layanan</h2>
        <p>Jenis Layanan</p>
        <input type="text" id="jenis" placeholder="Masukkan jenis layanan laundry" autocomplete="off">
        <p id="error-tambah" class="form-error" hidden></p>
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
                <p id="error-ubah" class="form-error" hidden></p>

                <div class="edit-actions">
                    <button type="submit" id="btn-ubah" class="btn lg">Ubah Data</button>
                </div>
            </form>
        </div>
    </div>
@endsection

@push('scripts')
<script>
const $ = (id) => document.getElementById(id);
const HEAD = `<tr><th class="c">No.</th><th class="c">Aksi</th><th class="c">Jenis Layanan</th></tr>`;
const kosong = (teks) => `<tr><td colspan="3" class="c">${teks}</td></tr>`;

let daftar = [];
let editId = null;

const tampilError = (el, e) => {
    el.textContent = e.errors ? Object.values(e.errors).flat().join(' ') : e.message;
    el.hidden = false;
};
const sembunyiError = (el) => { el.hidden = true; };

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

$('form-tambah').addEventListener('submit', async (e) => {
    e.preventDefault();
    sembunyiError($('error-tambah'));

    const nama = $('jenis').value.trim();
    if (!nama) { tampilError($('error-tambah'), new Error('Jenis layanan wajib diisi.')); return; }

    $('btn-tambah').disabled = true;
    try {
        await api('/admin/jenis-layanan', { method: 'POST', body: { nama_jenis: nama } });
        $('jenis').value = '';
        muat();
    } catch (ex) {
        tampilError($('error-tambah'), ex);
    }
    $('btn-tambah').disabled = false;
});

$('tabel').addEventListener('click', async (e) => {
    const bUbah = e.target.closest('[data-ubah]');
    const bHapus = e.target.closest('[data-hapus]');

    if (bUbah) {
        const x = daftar.find(d => String(d.id_jenis) === bUbah.dataset.ubah);
        if (!x) return;
        editId = x.id_jenis;
        $('jenis-lama').textContent = x.nama_jenis;
        $('jenis-baru').value = '';
        sembunyiError($('error-ubah'));
        $('open-edit').checked = true;
        $('jenis-baru').focus();
    }

    if (bHapus) {
        const x = daftar.find(d => String(d.id_jenis) === bHapus.dataset.hapus);
        if (!confirm(`Hapus jenis layanan ${x ? x.nama_jenis : 'ini'}?`)) return;
        try {
            await api('/admin/jenis-layanan/' + bHapus.dataset.hapus, { method: 'DELETE' });
            muat();
        } catch (err) {
            alert(err.message);
        }
    }
});

$('form-ubah').addEventListener('submit', async (e) => {
    e.preventDefault();
    sembunyiError($('error-ubah'));

    const nama = $('jenis-baru').value.trim();
    if (!nama) { tampilError($('error-ubah'), new Error('Jenis layanan baru wajib diisi.')); return; }

    $('btn-ubah').disabled = true;
    try {
        await api('/admin/jenis-layanan/' + editId, { method: 'PUT', body: { nama_jenis: nama } });
        $('open-edit').checked = false;         // tutup popup
        editId = null;
        muat();
    } catch (ex) {
        tampilError($('error-ubah'), ex);
    }
    $('btn-ubah').disabled = false;
});

$('cari').addEventListener('input', gambar);

muat();
</script>
@endpush
