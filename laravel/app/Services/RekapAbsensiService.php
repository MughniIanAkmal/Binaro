<?php

namespace App\Services;

use App\Models\Absen;
use App\Models\Siswa;
use Carbon\Carbon;

class RekapAbsensiService
{
    /**
     * Hitung rekap presensi bulanan satu kelas.
     */
    public function hitungRekapBulanan(?int $kelasId, int $bulan, int $tahun): array
    {
        $mulaiBulan = Carbon::create($tahun, $bulan, 1)->startOfDay();
        $akhirBulan = (clone $mulaiBulan)->endOfMonth();
        if ($akhirBulan->gt(now())) {
            $akhirBulan = now()->endOfDay();
        }

        $absenBulanan = collect();
        $hariTercatat = 0;
        if ($kelasId) {
            $absenBulanan = Absen::whereHas('siswa', fn ($query) => $query->where('id_kelas', $kelasId))
                ->whereBetween('tanggal', [$mulaiBulan->toDateString(), $akhirBulan->toDateString()])
                ->get();
            $hariTercatat = $absenBulanan->pluck('tanggal')
                ->map(fn ($tanggal) => $tanggal instanceof Carbon ? $tanggal->toDateString() : (string) $tanggal)
                ->unique()
                ->count();
        }

        $siswas = Siswa::where('id_kelas', $kelasId)->orderBy('nama_siswa')->get();
        $rekap = $siswas->map(function ($siswa) use ($absenBulanan, $hariTercatat) {
            $rows = $absenBulanan->where('id_siswa', (int) $siswa->getKey());
            $hadir = $rows->where('status', 'Hadir')->count();
            $izin = $rows->where('status', 'Izin')->count();
            $sakit = $rows->where('status', 'Sakit')->count();
            $alpa = $rows->where('status', 'Alpa')->count();
            $persen = $hariTercatat > 0 ? round($hadir / $hariTercatat * 100) : 0;

            return [
                'nama' => (string) $siswa->getAttribute('nama_siswa'),
                'nisn' => (string) $siswa->getAttribute('nisn'),
                'hadir' => $hadir,
                'izin' => $izin,
                'sakit' => $sakit,
                'alpa' => $alpa,
                'persen' => $persen,
            ];
        })->sortBy('nama')->values();

        return [
            'rekap' => $rekap,
            'hari_tercatat' => $hariTercatat,
            'bulan_nama' => Carbon::create($tahun, $bulan, 1)->locale('id')->translatedFormat('F Y'),
        ];
    }
}
