
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <title>Detail Pesanan - NAT Laundry</title>

  <style>
    @page { margin: 28px 32px; }

    body {
      font-family: DejaVu Sans, sans-serif;
      font-size: 11px;
      color: #1e3a5f;
    }

    /* ===== Header ===== */
    table.head {
      width: 100%;
      border-collapse: collapse;
      border-bottom: 3px solid #2F5B8C;
      margin-bottom: 14px;
    }

    table.head td {
      padding: 0 0 8px;
      vertical-align: bottom;
    }

    .brand {
      font-size: 21px;
      font-weight: bold;
      color: #2F5B8C;
    }

    .brand span { font-weight: normal; }

    .tagline {
      font-size: 9px;
      color: #64748b;
      margin-top: 2px;
    }

    .judul { text-align: right; }

    .judul .t {
      font-size: 14px;
      font-weight: bold;
      color: #2F5B8C;
    }

    .judul .p {
      font-size: 11px;
      color: #64748b;
      margin-top: 2px;
    }

    /* ===== Informasi Pesanan ===== */
    table.info {
      width: 100%;
      border-collapse: collapse;
      background: #E3ECF6;
      margin-bottom: 14px;
    }

    table.info td {
      padding: 5px 12px;
      vertical-align: top;
      border: none;
    }

    table.info .label {
      width: 105px;
      color: #64748b;
    }

    table.info .nilai {
      font-weight: bold;
    }

    /* ===== Tabel Detail Layanan ===== */
    table.data {
      width: 100%;
      border-collapse: collapse;
    }

    table.data th {
      background: #2F5B8C;
      color: #fff;
      font-size: 11px;
      font-weight: bold;
      padding: 7px 8px;
      text-align: left;
      border: 1px solid #2F5B8C;
    }

    table.data td {
      padding: 7px 8px;
      border: 1px solid #cbd5e1;
      vertical-align: top;
    }

    table.data tr.selang td {
      background: #F4F8FC;
    }

    .tengah { text-align: center; }
    .kanan { text-align: right; }

    .kode {
      font-weight: bold;
      color: #2F5B8C;
    }

    /* ===== Status ===== */
    .lunas {
      color: #15803d;
      font-weight: bold;
    }

    .belum {
      color: #b91c1c;
      font-weight: bold;
    }

    /* ===== Data Kosong ===== */
    .kosong {
      text-align: center;
      color: #64748b;
      padding: 18px;
    }

    /* ===== Ringkasan ===== */
    table.ringkas {
      width: 100%;
      border-collapse: collapse;
      margin-top: 12px;
    }

    table.ringkas td {
      padding: 9px 12px;
      background: #E3ECF6;
      border: none;
    }

    table.ringkas .tot {
      text-align: right;
      font-size: 12px;
      font-weight: bold;
      color: #2F5B8C;
    }

    /* ===== Footer ===== */
    .footer {
      margin-top: 22px;
      font-size: 7px;
      color: #64748b;
      text-align: center;
    }
  </style>
</head>

<body>

  {{-- Header --}}
  <table class="head">
    <tr>
      <td>
        <div class="brand">NAT <span>Laundry</span></div>
        <div class="tagline">Pakaian Wangi ya NAT Laundry Solusinya</div>
      </td>

      <td class="judul">
        <div class="t">Detail Pesanan</div>
        <div class="p">
          Kode: {{ $pesanan->kode_pesanan }}
        </div>
      </td>
    </tr>
  </table>

  {{-- Informasi Pesanan --}}
  <table class="info">
    <tr>
      <td class="label">Kode Pesanan</td>
      <td class="nilai">: {{ $pesanan->kode_pesanan }}</td>
    </tr>

    <tr>
      <td class="label">Nama Pelanggan</td>
      <td class="nilai">
        : {{ $pesanan->pengguna->nama_pengguna ?? '-' }}
      </td>
    </tr>

    <tr>
      <td class="label">Telepon</td>
      <td class="nilai">
        : {{ $pesanan->pengguna->no_telpon ?? '-' }}
      </td>
    </tr>

    <tr>
      <td class="label">Tanggal Pesanan</td>
      <td class="nilai">
        : {{ \Carbon\Carbon::parse($pesanan->tgl_pesanan ?? $pesanan->created_at)->format('d/m/Y H.i') }}
      </td>
    </tr>

    <tr>
      <td class="label">Status Pesanan</td>
      <td class="nilai">
        : {{ strtoupper($pesanan->status_pesanan) }}
      </td>
    </tr>

    <tr>
      <td class="label">Pembayaran</td>
      <td class="nilai">
        : {{ strtoupper($pesanan->status_pembayaran) }}
      </td>
    </tr>
  </table>

  {{-- Tabel Detail Layanan --}}
  <table class="data">
    <thead>
      <tr>
        <th class="tengah" style="width: 28px;">No</th>
        <th>Layanan</th>
        <th class="tengah" style="width: 85px;">Jumlah</th>
        <th class="kanan" style="width: 95px;">Harga</th>
        <th class="kanan" style="width: 100px;">Subtotal</th>
      </tr>
    </thead>

    <tbody>
      @forelse ($pesanan->detailPesanan as $d)
        @php
          $layanan = $d->layanan;
          $jenis = $layanan->jenisLayanan->nama_jenis ?? null;
          $tipe = $layanan->tipe_layanan ?? null;
          $nama = $layanan->nama_layanan ?? '-';
        @endphp

        <tr class="{{ $loop->even ? 'selang' : '' }}">
          <td class="tengah">
            {{ $loop->iteration }}
          </td>

          <td>
            @if ($jenis)
              <b>{{ $jenis }}</b>
            @else
              <b>Layanan</b>
            @endif

            @if ($tipe)
              ({{ ucfirst($tipe) }})
            @endif

            - {{ $nama }}
          </td>

          <td class="tengah">
            {{ $d->kuantitas }} {{ $layanan->satuan ?? '' }}
          </td>

          <td class="kanan">
            Rp {{ number_format($d->harga_satuan ?? 0, 0, ',', '.') }}
          </td>

          <td class="kanan">
            Rp {{ number_format($d->subtotal ?? 0, 0, ',', '.') }}
          </td>
        </tr>

      @empty
        <tr>
          <td colspan="5" class="kosong">
            Tidak ada detail layanan pada pesanan ini.
          </td>
        </tr>
      @endforelse
    </tbody>
  </table>

  {{-- Ringkasan Total --}}
  <table class="ringkas">
    <tr>
      <td>
        Jumlah Layanan :
        <b>{{ $pesanan->detailPesanan->count() }}</b>
      </td>

      <td class="tot">
        Total Harga :
        Rp {{ number_format($pesanan->total_harga, 0, ',', '.') }}
      </td>
    </tr>
  </table>

  {{-- Footer --}}
  <p class="footer" style="font-size: 11px;">Dicetak pada {{ now()->setTimezone('Asia/Jakarta')->format('d/m/Y H.i') }} &middot; NAT Laundry</p>

</body>
</html>
