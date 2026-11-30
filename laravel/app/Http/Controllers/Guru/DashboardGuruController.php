<?php

namespace App\Http\Controllers\Guru;

use App\Http\Controllers\Controller;
use App\Models\Guru;
use App\Models\JadwalMataPelajaran as Jadwal;
use App\Models\MataPelajaran;
use App\Models\Pr;
use Carbon\Carbon;

class DashboardGuruController extends Controller
{
    private const HARI_INDONESIA = [
        'Sunday' => 'Minggu',
        'Monday' => 'Senin',
        'Tuesday' => 'Selasa',
        'Wednesday' => 'Rabu',
        'Thursday' => 'Kamis',
        'Friday' => 'Jumat',
        'Saturday' => 'Sabtu',
    ];

    public function index()
    {
        if (session('user_type') !== 'guru') {
            return redirect()->route('login');
        }

        $guru = Guru::find(session('user_id'));
        if (! $guru) {
            session()->flush();

            return redirect()->route('login')->with('error', 'Sesi guru tidak valid. Silakan login kembali.');
        }

        $guruId = (int) $guru->getKey();
        $prAktifQuery = Pr::where('id_guru', $guruId)
            ->where(function ($query) {
                $query->whereNull('tanggal_tenggat')->orWhere('tanggal_tenggat', '>=', Carbon::now());
            });

        $prAktif = (clone $prAktifQuery)->count();
        $prs = (clone $prAktifQuery)
            ->with('mataPelajaran')
            ->withCount('notifikasi')
            ->latest('id_pr')
            ->take(2)
            ->get();

        $hariIni = self::HARI_INDONESIA[now()->format('l')] ?? now()->format('l');
        $jadwalHariIni = Jadwal::where('id_guru', $guruId)
            ->where('hari', $hariIni)
            ->orderBy('jam')
            ->get();
        $mapelById = MataPelajaran::whereIn('id_mapel', $jadwalHariIni->pluck('id_mapel'))
            ->pluck('nama_mapel', 'id_mapel');

        return view('guru.dashboard', compact(
            'guru',
            'prAktif',
            'prs',
            'jadwalHariIni',
            'mapelById',
        ));
    }
}
