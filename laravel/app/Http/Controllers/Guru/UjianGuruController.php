<?php

namespace App\Http\Controllers\Guru;

use App\Models\Guru;
use App\Models\Kelas;
use App\Models\MataPelajaran;
use App\Models\Quiz;
use App\Models\Siswa;
use App\Models\SoalQuiz;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

class UjianGuruController extends DasarUjianGuruController
{
    /**
     * Menampilkan daftar semua ujian online
     */
    public function index(Request $request)
    {
        $guru = $this->authenticatedGuru();
        $search = $request->get('search');
        if ($search) {
            $search = preg_replace('/[^a-zA-Z0-9\s]/u', '', (string) $search);
        }
        $level = $request->get('level');
        $mapelId = $request->get('mapel_id');

        $query = Quiz::whereNull('id_sub_bab')
            ->where('id_guru', $guru->id_guru)
            ->with(['mataPelajaran', 'guru', 'soal', 'targetSiswa.kelas', 'hasilSiswa'])
            ->withCount(['soal', 'hasilSiswa']);

        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('judul_quiz', 'like', "%{$search}%")
                    ->orWhere('nama_quiz', 'like', "%{$search}%")
                    ->orWhere('deskripsi', 'like', "%{$search}%");
            });
        }

        if ($level && in_array($level, ['mudah', 'sedang', 'susah'])) {
            $query->where('tingkat_level', $level);
        }

        if ($mapelId) {
            $query->where('id_mapel', $mapelId);
        }

        $ujians = $query->latest('id_quiz')->paginate(10)->withQueryString();
        $mapels = $this->mapelAmpuan();

        // Statistik singkat (khusus ujian online resmi)
        $totalUjian = Quiz::whereNull('id_sub_bab')
            ->where('id_guru', $guru->id_guru)
            ->count();
        $totalSoal = SoalQuiz::whereHas('quiz', function ($q) use ($guru) {
            $q->whereNull('id_sub_bab')
                ->where('id_guru', $guru->id_guru);
        })->count();
        $totalHasil = DB::table('hasil_kuis_siswa')
            ->join('quiz', 'hasil_kuis_siswa.id_quiz', '=', 'quiz.id_quiz')
            ->whereNull('quiz.id_sub_bab')
            ->where('quiz.id_guru', $guru->id_guru)
            ->count();

        return view('guru.ujian.index', compact('ujians', 'mapels', 'search', 'level', 'mapelId', 'totalUjian', 'totalSoal', 'totalHasil'));
    }

    /**
     * Menampilkan form pembuatan ujian baru
     */
    public function create()
    {
        $mapels = $this->mapelAmpuan();
        // Revisi 4: kalau admin sudah menentukan kelas guru, daftar kelas & siswa
        // di form ujian hanya kelas yang diampu (bukan semua kelas di sekolah).
        $kelasAmpuan = $this->kelasAmpuan();
        $kelasList = $this->kelasListUntukUjian();
        $allSiswas = $this->siswaUntukUjian();

        return view('guru.ujian.create', compact('mapels', 'kelasList', 'allSiswas', 'kelasAmpuan'));
    }

    /**
     * Menampilkan detail ujian online beserta daftar soal dan peserta
     */
    public function show($id)
    {
        $quiz = $this->ownedQuiz($id, [
            'mataPelajaran',
            'guru',
            'soal',
            'targetSiswa.kelas',
            'hasilSiswa.siswa.kelas',
        ]);

        $totalBobot = $quiz->soal->sum('bobot_nilai');
        $kelasList = $this->kelasListUntukUjian();

        return view('guru.ujian.show', compact('quiz', 'totalBobot', 'kelasList'));
    }

    /**
     * Form edit ujian online
     */
    public function edit($id)
    {
        $quiz = $this->ownedQuiz($id, ['targetSiswa', 'soal']);
        $mapels = $this->mapelAmpuan();
        // Pertahankan mapel ujian saat ini agar tetap bisa diedit
        // walau sudah tidak lagi termasuk ampuan guru.
        if ($quiz->id_mapel && ! $mapels->contains('id_mapel', $quiz->id_mapel)) {
            $mapelSaatIni = MataPelajaran::find($quiz->id_mapel);
            if ($mapelSaatIni) {
                $mapels->push($mapelSaatIni);
            }
        }
        $kelasAmpuan = $this->kelasAmpuan();
        $kelasList = $this->kelasListUntukUjian();
        $allSiswas = $this->siswaUntukUjian();

        $selectedSiswaIds = $quiz->targetSiswa->pluck('id_siswa')->toArray();

        return view('guru.ujian.edit', compact('quiz', 'mapels', 'kelasList', 'allSiswas', 'selectedSiswaIds', 'kelasAmpuan'));
    }

    /**
     * Menghapus ujian online beserta relasinya
     */
    public function destroy($id)
    {
        $quiz = $this->ownedQuiz($id, ['soal']);

        try {
            // Hapus file gambar soal di storage jika ada
            foreach ($quiz->soal as $soal) {
                if ($soal->gambar && Storage::disk('public')->exists($soal->gambar)) {
                    Storage::disk('public')->delete($soal->gambar);
                }
            }

            $quiz->delete();

            return redirect()->route('guru.ujian.index')
                ->with('success', 'Ujian online berhasil dihapus beserta seluruh soal dan data terkait.');
        } catch (\Exception $e) {
            Log::error('Gagal menghapus ujian online', ['exception' => $e]);

            return back()->with('error', 'Gagal menghapus ujian. Data ujian masih terhubung dengan data lain atau terjadi gangguan sistem.');
        }
    }

    /**
     * Mata pelajaran yang diampu guru.
     * Revisi 3: kalau admin sudah mengatur pivot guru_mata_pelajaran, pivot itu yang
     * berlaku; kalau belum, fallback ke mapel dari jadwal mengajar.
     */
    private function mapelAmpuan(): Collection
    {
        return MataPelajaran::with('kelas')->whereIn('id_mapel', $this->mapelAmpuanIds())->orderBy('nama_mapel')->get();
    }
}
