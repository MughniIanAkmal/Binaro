<?php

namespace App\Http\Controllers\Guru;

use App\Http\Controllers\Controller;
use App\Models\Guru;
use App\Services\RekapAbsensiService;
use Illuminate\Http\Request;

class RekapAbsensiController extends Controller
{
    public function __construct(private RekapAbsensiService $rekapAbsensiService) {}

    /**
     * Endpoint JSON rekap bulanan — dipakai modal "Lihat Rekap 1 Bulan Penuh"
     * agar ganti bulan tidak perlu me-reload halaman.
     */
    public function rekapBulanan(Request $request)
    {
        $data = $request->validate([
            'id_rooms' => 'nullable|integer|exists:kelas,id_rooms',
            'bulan' => 'nullable|integer|min:1|max:12',
            'tahun' => 'nullable|integer|min:2000|max:2100',
        ]);

        $kelasId = $data['id_rooms'] ?? Guru::find(session('user_id'))?->lockedKelasId();
        $hasil = $this->rekapAbsensiService->hitungRekapBulanan(
            $kelasId ? (int) $kelasId : null,
            (int) ($data['bulan'] ?? now()->month),
            (int) ($data['tahun'] ?? now()->year)
        );

        return response()->json([
            'status' => 'ok',
            'bulan_nama' => $hasil['bulan_nama'],
            'hari_tercatat' => $hasil['hari_tercatat'],
            'rekap' => $hasil['rekap'],
        ]);
    }
}
