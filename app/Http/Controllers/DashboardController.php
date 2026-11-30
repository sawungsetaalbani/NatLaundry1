<?php

namespace App\Http\Controllers;

use App\Models\Pesanan;
use App\Models\Pengguna;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        $tahun = (int) $request->query('year', now()->year);
        $bulan = (int) $request->query('month', now()->month);

        if (
            $tahun < 2000 ||
            $tahun > 2100 ||
            $bulan < 1 ||
            $bulan > 12
        ) {
            return response()->json([
                'message' => 'Bulan atau tahun tidak valid.'
            ], 422);
        }

        $pesananLunas = Pesanan::where('status_pembayaran', 'Lunas')
            ->where('status_pesanan', '!=', 'Dibatalkan');

        $totalPendapatan = (clone $pesananLunas)
            ->sum('total_harga');

        $pendapatanBulanan = (clone $pesananLunas)
            ->whereYear('created_at', $tahun)
            ->whereMonth('created_at', $bulan)
            ->sum('total_harga');

        return response()->json([
            'pesanan_diproses' => Pesanan::where(
                'status_pesanan',
                'Diproses'
            )->count(),

            'pelanggan_aktif' => Pengguna::where(
                'role',
                'pelanggan'
            )->count(),

            'total_pendapatan' => (float) $totalPendapatan,

            'pendapatan_bulanan' => [
                'bulan' => $bulan,
                'tahun' => $tahun,
                'total' => (float) $pendapatanBulanan,
            ],
        ]);
    }

    public function grafikPenjualan(Request $request)
    {
        $request->merge([
            'mode' => $request->query('mode') ?: 'bulan',
            'year' => $request->query('year') ?: now()->year,
        ]);

        $validated = $request->validate([
            'mode' => 'required|in:tahun,bulan,minggu',
            'start_year' => 'required_if:mode,tahun|integer|min:2000|max:2100',
            'end_year' => 'required_if:mode,tahun|integer|min:2000|max:2100',
            'year' => 'required_if:mode,bulan,minggu|integer|min:2000|max:2100',
            'month' => 'required_if:mode,minggu|integer|between:1,12',
        ]);
        $mode = $validated['mode'];

        if (
            $mode === 'tahun' &&
            $validated['start_year'] > $validated['end_year']
        ) {
            return response()->json([
                'message' => 'Tahun awal tidak boleh melebihi tahun akhir.'
            ], 422);
        }

        $query = Pesanan::where('status_pembayaran', 'Lunas')
            ->where('status_pesanan', '!=', 'Dibatalkan');

        $grafik = [];

        if ($mode === 'tahun') {
            $data = (clone $query)
                ->selectRaw(
                    'YEAR(created_at) as tahun, SUM(total_harga) as total'
                )
                ->whereBetween('created_at', [
                    $validated['start_year'] . '-01-01 00:00:00',
                    $validated['end_year'] . '-12-31 23:59:59',
                ])
                ->groupByRaw('YEAR(created_at)')
                ->get()
                ->keyBy('tahun');

            for ($tahun = $validated['start_year']; $tahun <= $validated['end_year']; $tahun++) {
                $grafik[] = [
                    'tahun' => $tahun,
                    'total' => (float) ($data->get($tahun)?->total ?? 0),
                ];
            }

        } elseif ($mode === 'bulan') {
            $tahun = $validated['year'];

            $data = (clone $query)
                ->selectRaw(
                    'MONTH(created_at) as bulan, SUM(total_harga) as total'
                )
                ->whereYear('created_at', $tahun)
                ->groupByRaw('MONTH(created_at)')
                ->get()
                ->keyBy('bulan');

            for ($bulan = 1; $bulan <= 12; $bulan++) {
                $grafik[] = [
                    'bulan' => $bulan,
                    'total' => (float) (
                        $data->get($bulan)?->total ?? 0
                    ),
                ];
            }

        } elseif ($mode === 'minggu') {
            $tahun = $validated['year'];
            $bulan = $validated['month'];

            $data = (clone $query)
                ->selectRaw("
                    CASE
                        WHEN DAY(created_at) BETWEEN 1 AND 7 THEN 1
                        WHEN DAY(created_at) BETWEEN 8 AND 14 THEN 2
                        WHEN DAY(created_at) BETWEEN 15 AND 21 THEN 3
                        WHEN DAY(created_at) BETWEEN 22 AND 28 THEN 4
                        ELSE 5
                    END as minggu,
                    SUM(total_harga) as total
                ")
                ->whereYear('created_at', $tahun)
                ->whereMonth('created_at', $bulan)
                ->groupByRaw("
                    CASE
                        WHEN DAY(created_at) BETWEEN 1 AND 7 THEN 1
                        WHEN DAY(created_at) BETWEEN 8 AND 14 THEN 2
                        WHEN DAY(created_at) BETWEEN 15 AND 21 THEN 3
                        WHEN DAY(created_at) BETWEEN 22 AND 28 THEN 4
                        ELSE 5
                    END
                ")
                ->get()
                ->keyBy('minggu');

            for ($minggu = 1; $minggu <= 5; $minggu++) {
                $grafik[] = [
                    'minggu' => $minggu,
                    'total' => (float) (
                        $data->get($minggu)?->total ?? 0
                    ),
                ];
            }
        }

        return response()->json([
            'mode' => $mode,
            'filter' => [
                'start_year' => $validated['start_year'] ?? null,
                'end_year' => $validated['end_year'] ?? null,
                'year' => $validated['year'] ?? null,
                'month' => $validated['month'] ?? null,
            ],
            'data' => $grafik,
        ]);
    }

    public function grafikPelangganBaru(Request $request)
    {
        $request->merge([
            'mode' => $request->query('mode') ?: 'bulan',
            'year' => $request->query('year') ?: now()->year,
        ]);

        $validated = $request->validate([
            'mode' => 'required|in:tahun,bulan,minggu',
            'start_year' => 'required_if:mode,tahun|integer|min:2000|max:2100',
            'end_year' => 'required_if:mode,tahun|integer|min:2000|max:2100',
            'year' => 'required_if:mode,bulan,minggu|integer|min:2000|max:2100',
            'month' => 'required_if:mode,minggu|integer|between:1,12',
        ]);

        $mode = $validated['mode'];

        if (
            $mode === 'tahun' &&
            $validated['start_year'] > $validated['end_year']
        ) {
            return response()->json([
                'message' => 'Tahun awal tidak boleh melebihi tahun akhir.'
            ], 422);
        }

        $query = Pengguna::where('role', 'pelanggan');

        $grafik = [];

        if ($mode === 'tahun') {
            $data = (clone $query)
                ->selectRaw(
                    'YEAR(created_at) as tahun, COUNT(*) as total'
                )
                ->whereBetween('created_at', [
                    $validated['start_year'] . '-01-01 00:00:00',
                    $validated['end_year'] . '-12-31 23:59:59',
                ])
                ->groupByRaw('YEAR(created_at)')
                ->get()
                ->keyBy('tahun');

            for (
                $tahun = $validated['start_year'];
                $tahun <= $validated['end_year'];
                $tahun++
            ) {
                $grafik[] = [
                    'tahun' => $tahun,
                    'total_pelanggan' => (int) (
                        $data->get($tahun)?->total ?? 0
                    ),
                ];
            }

        } elseif ($mode === 'bulan') {
            $tahun = $validated['year'];

            $data = (clone $query)
                ->selectRaw(
                    'MONTH(created_at) as bulan, COUNT(*) as total'
                )
                ->whereYear('created_at', $tahun)
                ->groupByRaw('MONTH(created_at)')
                ->get()
                ->keyBy('bulan');

            for ($bulan = 1; $bulan <= 12; $bulan++) {
                $grafik[] = [
                    'bulan' => $bulan,
                    'total_pelanggan' => (int) (
                        $data->get($bulan)?->total ?? 0
                    ),
                ];
            }

        } elseif ($mode === 'minggu') {
            $tahun = $validated['year'];
            $bulan = $validated['month'];

            $data = (clone $query)
                ->selectRaw("
                    CASE
                        WHEN DAY(created_at) BETWEEN 1 AND 7 THEN 1
                        WHEN DAY(created_at) BETWEEN 8 AND 14 THEN 2
                        WHEN DAY(created_at) BETWEEN 15 AND 21 THEN 3
                        WHEN DAY(created_at) BETWEEN 22 AND 28 THEN 4
                        ELSE 5
                    END as minggu,
                    COUNT(*) as total
                ")
                ->whereYear('created_at', $tahun)
                ->whereMonth('created_at', $bulan)
                ->groupByRaw("
                    CASE
                        WHEN DAY(created_at) BETWEEN 1 AND 7 THEN 1
                        WHEN DAY(created_at) BETWEEN 8 AND 14 THEN 2
                        WHEN DAY(created_at) BETWEEN 15 AND 21 THEN 3
                        WHEN DAY(created_at) BETWEEN 22 AND 28 THEN 4
                        ELSE 5
                    END
                ")
                ->get()
                ->keyBy('minggu');

            for ($minggu = 1; $minggu <= 5; $minggu++) {
                $grafik[] = [
                    'minggu' => $minggu,
                    'total_pelanggan' => (int) (
                        $data->get($minggu)?->total ?? 0
                    ),
                ];
            }
        }

        return response()->json([
            'mode' => $mode,
            'filter' => [
                'start_year' => $validated['start_year'] ?? null,
                'end_year' => $validated['end_year'] ?? null,
                'year' => $validated['year'] ?? null,
                'month' => $validated['month'] ?? null,
            ],
            'data' => $grafik,
        ]);
    }

    public function pesananDiproses()
    {
        $pesanan = Pesanan::with('pengguna:id_pengguna,nama_pengguna')
            ->select([
                'id_pesanan',
                'id_pengguna',
                'created_at',
                'status_pesanan',
                'total_harga',
                'status_pembayaran',
            ])
            ->where('status_pesanan', 'Diproses')
            ->orderByDesc('created_at')
            ->orderByDesc('id_pesanan')
            ->paginate(10);

        return response()->json($pesanan);
    }
}