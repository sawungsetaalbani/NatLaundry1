<?php

namespace App\Http\Controllers;

use App\Models\Pesanan;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;

class LaporanController extends Controller
{
    // Hanya pesanan berstatus ini yang masuk laporan
    private const STATUS_LAPORAN = 'Selesai';

    // Aturan validasi filter (dipakai index & exportPdf)
    private function aturanFilter(): array
    {
        return [
            'tanggal_mulai'     => ['nullable', 'date'],
            'tanggal_akhir'     => ['nullable', 'date', 'after_or_equal:tanggal_mulai'],
            'status_pembayaran' => ['nullable', 'in:Lunas,Belum Lunas'],
        ];
    }

    // Query dasar laporan: hanya Selesai + filter tanggal/pembayaran
    private function queryLaporan(array $filter)
    {
        $query = Pesanan::with([
            'pengguna:id_pengguna,nama_pengguna',
            'detailPesanan.layanan.jenisLayanan',
        ])->where('status_pesanan', self::STATUS_LAPORAN);

        if (!empty($filter['tanggal_mulai'])) {
            $query->whereDate('tgl_pesanan', '>=', $filter['tanggal_mulai']);
        }

        if (!empty($filter['tanggal_akhir'])) {
            $query->whereDate('tgl_pesanan', '<=', $filter['tanggal_akhir']);
        }

        if (!empty($filter['status_pembayaran'])) {
            $query->where('status_pembayaran', $filter['status_pembayaran']);
        }

        return $query;
    }

    public function index(Request $request)
    {
        $validated = $request->validate($this->aturanFilter() + [
            'page'     => ['nullable', 'integer', 'min:1'],
            'per_page' => ['nullable', 'integer', 'in:5,10,20'],
        ]);

        $query = $this->queryLaporan($validated);

        // tanpa eager load supaya hitungan ringkasan tetap ringan
        $ringkasan = (clone $query)
            ->setEagerLoads([])
            ->selectRaw('COUNT(*) as jumlah_pesanan')
            ->selectRaw("SUM(CASE WHEN status_pembayaran = 'Lunas' THEN total_harga ELSE 0 END) as total_pendapatan")
            ->selectRaw("SUM(CASE WHEN status_pembayaran = 'Lunas' THEN 1 ELSE 0 END) as jumlah_lunas")
            ->selectRaw("SUM(CASE WHEN status_pembayaran = 'Belum Lunas' THEN 1 ELSE 0 END) as jumlah_belum_lunas")
            ->first();

        $pesanan = $query
            ->orderByDesc('tgl_pesanan')
            ->orderByDesc('id_pesanan')
            ->paginate($validated['per_page'] ?? 10)
            ->withQueryString();

        return response()->json([
            'message' => 'Laporan transaksi berhasil diambil.',
            'filter' => [
                'tanggal_mulai'     => $validated['tanggal_mulai'] ?? null,
                'tanggal_akhir'     => $validated['tanggal_akhir'] ?? null,
                'status_pembayaran' => $validated['status_pembayaran'] ?? null,
            ],
            'ringkasan' => [
                'jumlah_pesanan'     => (int) $ringkasan->jumlah_pesanan,
                'total_pendapatan'   => (float) ($ringkasan->total_pendapatan ?? 0),
                'jumlah_lunas'       => (int) $ringkasan->jumlah_lunas,
                'jumlah_belum_lunas' => (int) $ringkasan->jumlah_belum_lunas,
            ],
            'data' => $pesanan,
        ]);
    }

    public function exportPdf(Request $request)
    {
        $validated = $request->validate($this->aturanFilter());

        $pesanan = $this->queryLaporan($validated)
            ->orderBy('tgl_pesanan')
            ->orderBy('id_pesanan')
            ->get();

        $totalPendapatan = $pesanan
            ->where('status_pembayaran', 'Lunas')
            ->sum('total_harga');

        // File: resources/views/pdf/laporan-transaksi-pdf.blade.php
        $pdf = Pdf::loadView('pdf.laporan-transaksi-pdf', [
            'pesanan'          => $pesanan,
            'tanggalMulai'     => $validated['tanggal_mulai'] ?? null,
            'tanggalAkhir'     => $validated['tanggal_akhir'] ?? null,
            'statusPembayaran' => $validated['status_pembayaran'] ?? null,
            'totalPendapatan'  => $totalPendapatan,
        ])->setPaper('a4', 'landscape');

        return $pdf->download('laporan-transaksi.pdf');
    }
}
