@extends('layouts.app')
@section('title', 'Layanan - NAT Laundry')

@push('styles')
<link rel="stylesheet" href="{{ asset('css/layanan.css') }}">
@endpush

@section('content')
<div class="container">
    <h1 class="page-title"><b>Daftar</b> Layanan</h1>

    {{-- diganti JS dengan <section class="category"> hasil dari API --}}
    <p id="status" class="state-msg">Memuat layanan...</p>
</div>
@endsection

@push('scripts')
{{-- ICON LUCIDE --}}
<script src="https://unpkg.com/lucide@latest"></script>
<script>
const IKON = "{{ asset('images/layananicon.png') }}";
const angka = (n) => Number(n).toLocaleString('id-ID');                                  // 6000 -> 6.000
const tipeOf = (l) => String(l.tipe || '').replace(/(\d)\s*x\s*(\d)/gi, '$1x$2');       // "3 x 24" -> "3x24"

// Satu kartu layanan
const kartu = (l) => {
    const tipe = tipeOf(l);
    return `
        <div class="item">
            <span class="tag${/express/i.test(tipe) ? ' express' : ''}">${esc(tipe)}</span>
            <h3>${esc(l.nama_layanan)}</h3>
            <div class="price">
                <span>Harga Layanan</span>
                <b>${angka(l.harga)} <small>/ ${esc(l.satuan)}</small></b>
            </div>
        </div>`;
};

// Satu kategori (Cuci Kiloan, Cuci Satuan, dst)
const kategori = (j) => `
    <section class="category">
        <div class="cat-head">
            <img src="${IKON}" alt="Ikon layanan">
            <div>
                <h2>${esc(j.nama_jenis)}</h2><p>${esc(j.deskripsi || '')}</p>
            </div>
        </div>
        ${j.layanan?.length ? `
        <div class="row">
            <div class="arrows">
                <a href="#" data-arah="1" aria-label="Selanjutnya"><i data-lucide="chevron-right"></i></a>
                <a href="#" data-arah="-1" aria-label="Sebelumnya"><i data-lucide="chevron-left"></i></a>
            </div>
            <div class="slider">
                <div class="items">${j.layanan.map(kartu).join('')}</div>
            </div>
        </div>` : '<p class="empty-msg">Layanan belum tersedia.</p>'}
    </section>`;

// Panah: geser slider saja, halaman tidak ikut bergerak
document.addEventListener('click', (e) => {
    const tombol = e.target.closest('[data-arah]');
    if (!tombol) return;
    e.preventDefault();

    const baris = tombol.closest('.row');
    const el = [...baris.querySelectorAll('.slider, .items')].find(x => x.scrollWidth > x.clientWidth);
    el?.scrollBy({ left: tombol.dataset.arah * el.clientWidth * 0.8, behavior: 'smooth' });
});

// Ambil data dari API
(async () => {
    const status = document.getElementById('status');
    try {
        const list = (await api('/jenis-layanan')).data || [];

        if (!list.length) {
            status.textContent = 'Layanan belum tersedia.';
            return;
        }
        status.outerHTML = list.map(kategori).join('');
        lucide.createIcons();   // setelah konten dibuat
    } catch (e) {
        status.textContent = e.message;
        status.classList.add('error');
    }
})();
</script>
@endpush
