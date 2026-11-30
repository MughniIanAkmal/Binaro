<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Absen;
use App\Models\Admin;
use App\Models\Guru;
use App\Models\Kelas;
use App\Models\Siswa;

class AdminController extends Controller
{
    public function dashboard()
    {
        $admin = null;
        if (session()->has('user_id') && session('user_type') === 'admin') {
            $admin = Admin::find(session('user_id'));
        }

        $totalSiswa = Siswa::count();

        $today = now()->toDateString();
        $hadirHariIni = Absen::where('tanggal', $today)->where('status', 'Hadir')->count();
        $izinSakitHariIni = Absen::where('tanggal', $today)->whereIn('status', ['Izin', 'Sakit'])->count();
        $alpaHariIni = max(0, $totalSiswa - ($hadirHariIni + $izinSakitHariIni));
        $persentaseHadir = $totalSiswa > 0 ? round(($hadirHariIni / $totalSiswa) * 100, 1) : 0;

        $stats = [
            'total_siswa' => $totalSiswa,
            'hadir_hari_ini' => $hadirHariIni,
            'izin_sakit_hari_ini' => $izinSakitHariIni,
            'alpa_hari_ini' => $alpaHariIni,
            'persentase_hadir' => $persentaseHadir,
        ];

        $recentGuru = Guru::latest()->take(5)->get();
        $recentSiswa = Siswa::with('kelas')->latest()->take(5)->get();
        $kelas = Kelas::all();

        return view('admin.dashboard', compact('admin', 'stats', 'recentGuru', 'recentSiswa', 'kelas'));
    }
}
