@php
  $namaBulan = ['', 'Januari','Februari','Maret','April','Mei','Juni','Juli','Agustus','September','Oktober','November','Desember'];
  $totalSemua = $data->sum('total_harga');

  // 4.00 -> 4 , 2.10 -> 2,1
  $angka = fn ($n) => rtrim(rtrim(number_format((float) $n, 2, ',', '.'), '0'), ',');
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <title>Riwayat Pesanan - NAT Laundry</title>
  <style>
    @page { margin: 28px 32px; }

    body { font-family: DejaVu Sans, sans-serif; font-size: 11px; color: #1e3a5f; }

    /* ===== Header ===== */
    table.head { width: 100%; border-collapse: collapse; border-bottom: 3px solid #2F5B8C; margin-bottom: 14px; }
    table.head td { padding: 0 0 8px; vertical-align: bottom; }
    .brand { font-size: 21px; font-weight: bold; color: #2F5B8C; }
    .brand span { font-weight: normal; }
    .tagline { font-size: 9px; color: #64748b; margin-top: 2px; }
    .judul { text-align: right; }
    .judul .t { font-size: 14px; font-weight: bold; color: #2F5B8C; }
    .judul .p { font-size: 11px; color: #64748b; margin-top: 2px; }

    /* ===== Info pelanggan ===== */
    table.info { width: 100%; border-collapse: collapse; background: #E3ECF6; margin-bottom: 14px; }
    table.info td { padding: 5px 12px; vertical-align: top; border: none; }
    table.info .label { width: 55px; color: #64748b; }
    table.info .nilai { font-weight: bold; }

    /* ===== Tabel data ===== */
    table.data { width: 100%; border-collapse: collapse; }
    table.data th {
      background: #2F5B8C; color: #fff; font-size: 11px; font-weight: bold;
      padding: 7px 8px; text-align: left; border: 1px solid #2F5B8C;
    }
    table.data td { padding: 7px 8px; border: 1px solid #cbd5e1; vertical-align: top; }
    table.data tr.selang td { background: #F4F8FC; }

    .tengah { text-align: center; }
    .kanan { text-align: right; }
    .kode { font-weight: bold; color: #2F5B8C; }
    .item { margin-bottom: 3px; }
    .item:last-child { margin-bottom: 0; }

    .lunas { color: #15803d; font-weight: bold; }
    .belum { color: #b91c1c; font-weight: bold; }

    .kosong { text-align: center; color: #64748b; padding: 18px; }

    /* ===== Ringkasan ===== */
    table.ringkas { width: 100%; border-collapse: collapse; margin-top: 12px; }
    table.ringkas td { padding: 8px 12px; background: #E3ECF6; border: none; }
    table.ringkas .tot { text-align: right; font-size: 10px; font-weight: bold; color: #2F5B8C; }

    .footer { margin-top: 22px; font-size: 7px; color: #64748b; text-align: center; }
  </style>
</head>
<body>

  <table class="head">
    <tr>
      <td>
        <div class="brand">NAT <span>Laundry</span></div>
        <div class="tagline">Pakaian Wangi ya NAT Laundry Solusinya</div>
      </td>
      <td class="judul">
        <div class="t">Riwayat Pesanan</div>
        <div class="p">Periode {{ $namaBulan[(int) $bulan] ?? $bulan }} {{ $tahun }}</div>
      </td>
    </tr>
  </table>

  <table class="info">
    <tr>
      <td class="label">Nama</td>
      <td class="nilai">: {{ $pelanggan->nama_pengguna ?? '-' }}</td>
    </tr>
    <tr>
      {{-- Nama kolom di database: no_telpon --}}
      <td class="label">Telepon</td>
      <td class="nilai">: {{ $pelanggan->no_telpon ?? '-' }}</td>
    </tr>
    <tr>
      <td class="label">Alamat</td>
      <td class="nilai">: {{ $pelanggan->alamat ?? '-' }}</td>
    </tr>
  </table>

  <table class="data">
    <thead>
      <tr>
        <th class="tengah" style="width:24px">No</th>
        <th style="width:62px">Kode</th>
        <th style="width:62px">Tanggal</th>
        <th>Layanan</th>
        <th style="width:68px">Pembayaran</th>
        <th class="kanan" style="width:78px">Total Harga</th>
      </tr>
    </thead>
    <tbody>
      @forelse ($data as $p)
        @php
          $lunas = stripos($p->status_pembayaran, 'lunas') !== false && stripos($p->status_pembayaran, 'belum') === false;
        @endphp
        <tr class="{{ $loop->even ? 'selang' : '' }}">
          <td class="tengah">{{ $loop->iteration }}</td>
          <td class="kode">{{ $p->kode_pesanan }}</td>
          <td>{{ \Carbon\Carbon::parse($p->tgl_pesanan)->format('d/m/Y') }}</td>
          <td>
            @forelse ($p->detailPesanan as $d)
              @php
                $l     = $d->layanan;
                $jenis = $l->jenisLayanan->nama_jenis ?? null;
                $nama  = $l->nama_layanan ?? '-';
              @endphp
              <div class="item">
                @if ($jenis)
                  <b>{{ $jenis }}</b> ({{ $nama }})
                @else
                  <b>{{ $nama }}</b>
                @endif
                - {{ $angka($d->kuantitas) }} {{ $l->satuan ?? '' }}
              </div>
            @empty
              -
            @endforelse
          </td>
          <td class="{{ $lunas ? 'lunas' : 'belum' }}">{{ strtoupper($p->status_pembayaran) }}</td>
          <td class="kanan">Rp {{ number_format($p->total_harga, 0, ',', '.') }}</td>
        </tr>
      @empty
        <tr><td colspan="6" class="kosong">Tidak ada riwayat pesanan pada periode ini.</td></tr>
      @endforelse
    </tbody>
  </table>

  @if ($data->count())
    <table class="ringkas">
      <tr>
        <td>Jumlah transaksi : <b>{{ $data->count() }}</b></td>
        <td class="tot">Total Keseluruhan : Rp {{ number_format($totalSemua, 0, ',', '.') }}</td>
      </tr>
    </table>
  @endif

  <p class="footer" style="font-size: 11px;">Dicetak pada {{ now()->setTimezone('Asia/Jakarta')->format('d/m/Y H.i') }} &middot; NAT Laundry</p>
</body>
</html>
