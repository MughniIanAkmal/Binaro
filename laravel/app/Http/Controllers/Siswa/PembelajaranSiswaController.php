<?php

namespace App\Http\Controllers\Siswa;

use App\Http\Controllers\Controller;
use App\Models\Bab;
use App\Models\HasilKuisSiswa;
use App\Models\JadwalMataPelajaran;
use App\Models\MataPelajaran;
use App\Models\Materi;
use App\Models\Quiz;
use App\Models\Siswa;
use App\Models\SubBab;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class PembelajaranSiswaController extends Controller
{
    // 1. Mapel list for Siswa
    public function mapelIndex()
    {
        $mapels = MataPelajaran::withCount(['bab'])->get();

        return view('siswa.mapel.index', compact('mapels'));
    }

    // 2. View Sub-Bab list for selected Mapel
    public function materiIndex(Request $request, $idMapel)
    {
        $mapel = MataPelajaran::findOrFail($idMapel);
        $babs = Bab::with(['subBab.materi'])
            ->where('id_mapel', $idMapel)
            ->get();

        return view('siswa.materi.index', compact('mapel', 'babs'));
    }

    // 2.1 View Materi page under selected Sub-Bab
    public function subBabMateri($idSubBab)
    {
        $subBab = SubBab::with(['bab.mataPelajaran', 'materi.quiz'])->findOrFail($idSubBab);
        $siswaId = session('user_id');

        return view('siswa.sub_bab.materi', compact('subBab', 'siswaId'));
    }

    // 3. View individual Materi (Video Player or PDF Viewer)
    public function viewMateri($idMateri)
    {
        $materi = Materi::with(['subBab.bab.mataPelajaran', 'quiz'])->findOrFail($idMateri);
        $siswaId = session('user_id');

        $hasilKuis = null;
        if ($materi->tipe_materi === 'kuis' && $materi->id_quiz) {
            $hasilKuis = HasilKuisSiswa::where('id_quiz', $materi->id_quiz)
                ->where('id_siswa', $siswaId)
                ->first();
        }

        return view('siswa.materi.view', compact('materi', 'hasilKuis'));
    }

    // 3.1 Unduh Berkas PDF Materi Pembelajaran
    public function downloadPdf($idMateri)
    {
        $materi = Materi::findOrFail($idMateri);

        if (empty($materi->file_pdf) || ! Storage::disk('public')->exists($materi->file_pdf)) {
            return back()->with('error', 'Berkas PDF materi tidak ditemukan atau belum diunggah.');
        }

        $cleanTitle = Str::slug($materi->judul_materi) ?: 'materi-'.$materi->id_materi;
        $fileName = $cleanTitle.'.pdf';

        return Storage::disk('public')->download(
            $materi->file_pdf,
            $fileName,
            ['Content-Type' => 'application/pdf']
        );
    }

    // 3.5 Daftar Ujian Siswa (Online Exams)
    // 3.5 Daftar Ujian Siswa (Online Exams Resmi - Bukan Kuis Materi)

    // 3.6 Petunjuk Ujian Resmi (Exam Instructions before Start)

    // 4. Play Quiz / Ujian (Menampilkan Soal)

    // 4.1 Play Ujian Online CBT Resmi

    // 5. Submit Quiz & Auto-grading

    // 5.1 Submit Ujian Online CBT Resmi

    // 6. View Quiz Result / Review

    // 6.1 View Ujian Online Result

    // 7. Jadwal Mapel Siswa (read-only, tersambung ke jadwal yang dibuat admin)
    public function jadwalIndex()
    {
        $siswaId = session('user_id');
        $siswa = Siswa::with('kelas')->find($siswaId);

        // Query jadwal berdasarkan kelas siswa
        $query = JadwalMataPelajaran::with(['mataPelajaran', 'guru', 'kelas']);
        if ($siswa && $siswa->id_rooms) {
            $query->where('id_rooms', $siswa->id_rooms);
        }

        $jadwals = $query
            ->orderByRaw("CASE hari WHEN 'Senin' THEN 1 WHEN 'Selasa' THEN 2 WHEN 'Rabu' THEN 3 WHEN 'Kamis' THEN 4 WHEN 'Jumat' THEN 5 WHEN 'Sabtu' THEN 6 ELSE 7 END")
            ->orderBy('jam')
            ->get();

        // Fallback: tampilkan semua jadwal jika kelas siswa kosong
        if ($jadwals->isEmpty()) {
            $jadwals = JadwalMataPelajaran::with(['mataPelajaran', 'guru', 'kelas'])
                ->orderByRaw("CASE hari WHEN 'Senin' THEN 1 WHEN 'Selasa' THEN 2 WHEN 'Rabu' THEN 3 WHEN 'Kamis' THEN 4 WHEN 'Jumat' THEN 5 WHEN 'Sabtu' THEN 6 ELSE 7 END")
                ->orderBy('jam')
                ->get();
        }

        // Kelompokkan per hari
        $jadwalPerHari = [
            'Senin' => $jadwals->where('hari', 'Senin')->values(),
            'Selasa' => $jadwals->where('hari', 'Selasa')->values(),
            'Rabu' => $jadwals->where('hari', 'Rabu')->values(),
            'Kamis' => $jadwals->where('hari', 'Kamis')->values(),
            'Jumat' => $jadwals->where('hari', 'Jumat')->values(),
            'Sabtu' => $jadwals->where('hari', 'Sabtu')->values(),
        ];

        $hariMap = [
            'Monday' => 'Senin',
            'Tuesday' => 'Selasa',
            'Wednesday' => 'Rabu',
            'Thursday' => 'Kamis',
            'Friday' => 'Jumat',
            'Saturday' => 'Sabtu',
            'Sunday' => 'Minggu',
        ];

        $hariIni = $hariMap[date('l')] ?? 'Senin';
        $totalSesi = $jadwals->count();
        $totalMapel = $jadwals->pluck('id_mapel')->unique()->count();
        $totalGuru = $jadwals->pluck('id_guru')->unique()->count();

        return view('siswa.jadwal_mapel.index', compact(
            'siswa', 'jadwals', 'jadwalPerHari', 'hariIni',
            'totalSesi', 'totalMapel', 'totalGuru'
        ));
    }
}
