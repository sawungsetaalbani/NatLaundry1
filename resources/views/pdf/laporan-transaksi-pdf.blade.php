@php
  $fmtTgl = fn ($t) => $t ? \Carbon\Carbon::parse($t)->format('d/m/Y') : null;
  $mulai = $fmtTgl($tanggalMulai);
  $akhir = $fmtTgl($tanggalAkhir);

  if ($mulai && $akhir)      $periode = $mulai . ' s/d ' . $akhir;
  elseif ($mulai)            $periode = 'Mulai ' . $mulai;
  elseif ($akhir)            $periode = 'Sampai ' . $akhir;
  else                       $periode = 'Semua tanggal';

  // Rekap pendapatan (lunas) per tanggal
  $isLunas = fn ($p) => stripos($p->status_pembayaran, 'lunas') !== false
                     && stripos($p->status_pembayaran, 'belum') === false;

  $perTanggal = $pesanan
    ->filter($isLunas)
    ->groupBy(fn ($p) => \Carbon\Carbon::parse($p->tgl_pesanan)->format('Y-m-d'))
    ->sortKeys()
    ->map(fn ($grup) => [
        'jumlah' => $grup->count(),
        'total'  => $grup->sum('total_harga'),
    ]);

  // "Cuci Kiloan (Regular 3x24 jam) - Cuci Kering"
  $labelLayanan = function ($d) {
      $l      = $d->layanan;
      $jenis  = $l?->jenisLayanan?->nama_jenis ?? '';
      $tipe   = preg_replace('/(\d)\s*x\s*(\d)/i', '$1x$2', trim($l?->tipe ?? ''));
      $kepala = trim($jenis . ($tipe !== '' ? " ($tipe)" : ''));
      return implode(' - ', array_filter([$kepala, $l?->nama_layanan]));
  };

  // "3 kg" / "1 pcs" (nol di belakang koma dihilangkan)
  $fmtQty = fn ($d) => rtrim(rtrim(number_format((float) $d->kuantitas, 2, ',', '.'), '0'), ',')
                       . ' ' . ($d->layanan?->satuan ?? '');

  // "Berat" untuk kg, selain itu "Jumlah"
  $labelQty = fn ($d) => stripos($d->layanan?->satuan ?? '', 'kg') !== false ? 'Berat' : 'Jumlah';
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <title>Laporan Transaksi - NAT Laundry</title>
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

    /* ===== Info filter ===== */
    table.info { width: 100%; border-collapse: collapse; background: #E3ECF6; margin-bottom: 14px; }
    table.info td { padding: 5px 12px; vertical-align: top; border: none; }
    table.info .label { width: 95px; color: #64748b; }
    table.info .nilai { font-weight: bold; }

    /* ===== Tabel data ===== */
    table.data { width: 100%; border-collapse: collapse; }
    table.data th {
      background: #2F5B8C; color: #fff; font-size: 11px; font-weight: bold;
      padding: 7px 8px; text-align: left; border: 1px solid #2F5B8C;
    }
    table.data td { padding: 7px 8px; border: 1px solid #cbd5e1; vertical-align: top; }
    table.data tr { page-break-inside: avoid; }
    table.data tr.selang td { background: #F4F8FC; }
    table.data tr.subtotal td { background: #E3ECF6; font-weight: bold; color: #2F5B8C; }

    .tengah { text-align: center; }
    .kanan { text-align: right; }
    .kode { font-weight: bold; color: #2F5B8C; }
    .lunas { color: #15803d; font-weight: bold; }

    /* Rincian layanan di dalam satu transaksi */
    .item { margin-bottom: 6px; }
    .item:last-child { margin-bottom: 0; }
    .item .nama { font-weight: bold; }
    .item .qty { color: #475569; margin-top: 1px; }

    .kosong { text-align: center; color: #64748b; padding: 18px; }
    .sub-judul { font-size: 12px; font-weight: bold; color: #2F5B8C; margin: 18px 0 6px; }

    /* ===== Ringkasan ===== */
    table.ringkas { width: 100%; border-collapse: collapse; margin-top: 12px; }
    table.ringkas td { padding: 8px 12px; background: #E3ECF6; border: none; }
    table.ringkas .tot { text-align: right; font-size: 10px; font-weight: bold; color: #2F5B8C; }

    .footer { margin-top: 22px; font-size: 11px; color: #64748b; text-align: center; }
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
        <div class="t">Laporan Transaksi</div>
        <div class="p">Periode {{ $periode }}</div>
      </td>
    </tr>
  </table>

  <table class="info">
    <tr>
      <td class="label">Status Pesanan</td>
      <td class="nilai">: Selesai</td>
    </tr>
    <tr>
      <td class="label">Pembayaran</td>
      <td class="nilai">: {{ $statusPembayaran ?: 'LUNAS' }}</td>
    </tr>
    <tr>
      <td class="label">Jumlah Pesanan</td>
      <td class="nilai">: {{ $pesanan->count() }}</td>
    </tr>
  </table>

  {{-- ===== Daftar transaksi ===== --}}
  <table class="data">
    <thead>
      <tr>
        <th class="tengah" style="width:28px">No</th>
        <th style="width:75px">Kode</th>
        <th style="width:110px">Pelanggan</th>
        <th style="width:62px">Tanggal</th>
        <th>Layanan</th>
        <th style="width:80px">Pembayaran</th>
        <th class="kanan" style="width:85px">Total Harga</th>
      </tr>
    </thead>
    <tbody>
      @forelse ($pesanan as $p)
        <tr class="{{ $loop->even ? 'selang' : '' }}">
          <td class="tengah">{{ $loop->iteration }}</td>
          <td class="kode">{{ $p->kode_pesanan ?? '-' }}</td>
          <td>{{ $p->pengguna->nama_pengguna ?? '-' }}</td>
          <td>{{ \Carbon\Carbon::parse($p->tgl_pesanan)->format('d/m/Y') }}</td>
          <td>
            @forelse ($p->detailPesanan as $d)
              <div class="item">
                <div class="nama">{{ $labelLayanan($d) }}</div>
                <div class="qty">{{ $labelQty($d) }} : {{ $fmtQty($d) }}</div>
              </div>
            @empty
              -
            @endforelse
          </td>
          <td class="{{ $isLunas($p) ? 'lunas' : '' }}">{{ strtoupper($p->status_pembayaran) }}</td>
          <td class="kanan">Rp {{ number_format($p->total_harga, 0, ',', '.') }}</td>
        </tr>
      @empty
        <tr><td colspan="7" class="kosong">Tidak ada transaksi pada periode ini.</td></tr>
      @endforelse
    </tbody>
  </table>

  {{-- ===== Rekap pendapatan per tanggal ===== --}}
  @if ($perTanggal->count())
    <div class="sub-judul">Rekap Pendapatan per Tanggal</div>
    <table class="data">
      <thead>
        <tr>
          <th class="tengah" style="width:28px">No</th>
          <th>Tanggal</th>
          <th class="tengah" style="width:110px">Jumlah Pesanan</th>
          <th class="kanan" style="width:140px">Total Pendapatan</th>
        </tr>
      </thead>
      <tbody>
        @foreach ($perTanggal as $tgl => $row)
          <tr class="{{ $loop->even ? 'selang' : '' }}">
            <td class="tengah">{{ $loop->iteration }}</td>
            <td>{{ \Carbon\Carbon::parse($tgl)->format('d/m/Y') }}</td>
            <td class="tengah">{{ $row['jumlah'] }}</td>
            <td class="kanan">Rp {{ number_format($row['total'], 0, ',', '.') }}</td>
          </tr>
        @endforeach
        <tr class="subtotal">
          <td colspan="2" class="kanan">Total</td>
          <td class="tengah">{{ $perTanggal->sum('jumlah') }}</td>
          <td class="kanan">Rp {{ number_format($perTanggal->sum('total'), 0, ',', '.') }}</td>
        </tr>
      </tbody>
    </table>
  @endif

  @if ($pesanan->count())
    <table class="ringkas">
      <tr>
        <td>Jumlah transaksi : <b>{{ $pesanan->count() }}</b></td>
        <td class="tot">Total Pendapatan (Lunas) : Rp {{ number_format($totalPendapatan, 0, ',', '.') }}</td>
      </tr>
    </table>
  @endif

  <p class="footer">Dicetak pada {{ now()->setTimezone('Asia/Jakarta')->format('d/m/Y H.i') }} &middot; NAT Laundry</p>
</body>
</html>
