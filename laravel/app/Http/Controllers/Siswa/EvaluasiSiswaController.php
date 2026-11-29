<?php

namespace App\Http\Controllers\Siswa;

use App\Http\Controllers\Controller;
use App\Models\HasilKuisSiswa;
use App\Models\Notifikasi;
use App\Models\Quiz;
use App\Models\Siswa;
use App\Models\SoalQuiz;
use App\Services\NotifikasiService;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;

class EvaluasiSiswaController extends Controller
{
    public function __construct(private readonly NotifikasiService $notifikasiService) {}

    public function daftarUjian(Request $request)
    {
        $siswaId = session('user_id');
        $siswa = Siswa::with('kelas')->find($siswaId);

        // Fetch all official exams (where id_sub_bab is NULL)
        $allQuizzes = Quiz::whereNull('id_sub_bab')
            ->with([
                'mataPelajaran',
                'guru',
                'soal',
                'targetSiswa',
                'hasilSiswa' => function ($q) use ($siswaId) {
                    if ($siswaId) {
                        $q->where('id_siswa', $siswaId);
                    }
                },
            ])->latest('id_quiz')->get();

        // Filter target siswa jika tipe pilihan
        $accessibleQuizzes = $allQuizzes->filter(function ($q) use ($siswaId) {
            if ($q->target_tipe === 'pilihan' && $siswaId) {
                return $q->targetSiswa->contains('id_siswa', $siswaId);
            }

            return true;
        })->values();

        $accessibleQuizzes->each(function ($q) {
            $q->mudah_count = $q->soal->where('tingkat_kesulitan', 'mudah')->count();
            $q->sedang_count = $q->soal->filter(fn ($s) => ($s->tingkat_kesulitan === 'sedang' || empty($s->tingkat_kesulitan)))->count();
            $q->sulit_count = $q->soal->filter(fn ($s) => in_array($s->tingkat_kesulitan, ['sulit', 'susah']))->count();
        });

        $ujianTersedia = $accessibleQuizzes->filter(function ($q) {
            return $q->hasilSiswa->isEmpty();
        })->values();

        $ujianSelesai = $accessibleQuizzes->filter(function ($q) {
            return $q->hasilSiswa->isNotEmpty();
        })->values();

        // Latest result for the "Nilai Ujian Terakhir" section (hanya ujian resmi yang sudah dirilis/dikirim oleh guru)
        $latestHasil = HasilKuisSiswa::with(['quiz.mataPelajaran'])
            ->whereHas('quiz', function ($q) {
                $q->whereNull('id_sub_bab');
            })
            ->where('id_siswa', $siswaId)
            ->where('status_kirim', true)
            ->latest('id_hasil')
            ->first();

        return view('siswa.ujian.index', compact('siswa', 'ujianTersedia', 'ujianSelesai', 'latestHasil'));
    }

    public function petunjukUjian($idQuiz)
    {
        $quiz = Quiz::with(['mataPelajaran', 'guru', 'subBab.bab.mataPelajaran', 'soal'])->findOrFail($idQuiz);
        $siswaId = session('user_id');
        $siswa = Siswa::with('kelas')->find($siswaId);

        // Jika ini adalah kuis materi, arahkan ke kuis materi play langsung
        if (! empty($quiz->id_sub_bab)) {
            return redirect()->route('siswa.quiz.play', $idQuiz);
        }

        // Check if already taken
        $alreadySubmitted = HasilKuisSiswa::where('id_quiz', $idQuiz)
            ->where('id_siswa', $siswaId)
            ->first();

        if ($alreadySubmitted) {
            return redirect()->route('siswa.ujian.result', $idQuiz);
        }

        $totalSoal = $quiz->soal()->count();
        $countMudah = $quiz->soal->where('tingkat_kesulitan', 'mudah')->count();
        $countSedang = $quiz->soal->filter(fn ($s) => ($s->tingkat_kesulitan === 'sedang' || empty($s->tingkat_kesulitan)))->count();
        $countSulit = $quiz->soal->filter(fn ($s) => in_array($s->tingkat_kesulitan, ['sulit', 'susah']))->count();

        return view('siswa.ujian.petunjuk', compact('quiz', 'siswa', 'totalSoal', 'countMudah', 'countSedang', 'countSulit'));
    }

    public function playQuiz(Request $request, $idQuiz)
    {
        $quiz = Quiz::with(['mataPelajaran', 'guru', 'subBab.bab.mataPelajaran', 'materi'])->findOrFail($idQuiz);
        $siswaId = session('user_id');

        // Guardrail: UNIQUE(id_quiz, id_siswa) session lock
        $alreadySubmitted = HasilKuisSiswa::where('id_quiz', $idQuiz)
            ->where('id_siswa', $siswaId)
            ->first();

        if ($alreadySubmitted) {
            $targetRoute = ! empty($quiz->id_sub_bab) ? 'siswa.quiz.result' : (request()->routeIs('siswa.ujian.*') ? 'siswa.ujian.result' : 'siswa.quiz.result');
            $infoMsg = ! empty($quiz->id_sub_bab) ? 'Anda telah menyelesaikan kuis materi ini sebelumnya.' : 'Anda telah mengumpulkan lembar ujian ini sebelumnya.';

            return redirect()->route($targetRoute, $idQuiz)->with('info', $infoMsg);
        }

        $pilihanKesulitan = strtolower($request->query('kesulitan', 'sedang'));
        if ($pilihanKesulitan === 'susah') {
            $pilihanKesulitan = 'sulit';
        }
        if (! in_array($pilihanKesulitan, ['mudah', 'sedang', 'sulit'])) {
            $pilihanKesulitan = 'sedang';
        }

        // Ambil butir soal
        // Jika kuis sub-bab materi dan memiliki bank soal > 5, ambil 5 soal sesuai rule PRD kuis sub-bab.
        // Jika ujian resmi CBT:
        if ($quiz->id_sub_bab && SoalQuiz::where('id_quiz', $idQuiz)->count() > 5) {
            $soals = SoalQuiz::where('id_quiz', $idQuiz)->inRandomOrder()->take(5)->get();
        } else {
            $soalQuery = SoalQuiz::where('id_quiz', $idQuiz);
            if ($pilihanKesulitan === 'sulit') {
                $soalQuery->whereIn('tingkat_kesulitan', ['sulit', 'susah']);
            } else {
                $soalQuery->where('tingkat_kesulitan', $pilihanKesulitan);
            }

            $filteredSoals = $soalQuery->orderBy('id_soal', 'asc')->get();

            // Jika kosong, JANGAN fallback ke level lain untuk ujian resmi:
            // guru hanya menyediakan soal pada level tertentu, siswa wajib
            // mengerjakan level yang tersedia.
            if ($filteredSoals->isEmpty()) {
                $labelLevel = ['mudah' => 'mudah', 'sedang' => 'sedang', 'sulit' => 'sulit'][$pilihanKesulitan] ?? $pilihanKesulitan;
                $totalTersedia = SoalQuiz::where('id_quiz', $idQuiz)->count();
                if ($totalTersedia === 0) {
                    $errorMsg = ! empty($quiz->id_sub_bab)
                        ? 'Guru belum menginput butir soal untuk kuis ini.'
                        : 'Guru belum menginput butir soal untuk ujian ini. Silakan hubungi guru pengampu.';
                } else {
                    $errorMsg = "Level {$labelLevel} tidak tersedia untuk ujian ini (0 soal). Guru hanya menyediakan soal pada level lain. Silakan pilih level yang memiliki soal.";
                }

                return back()->with('error', $errorMsg);
            }

            $soals = $filteredSoals;
        }

        if ($soals->isEmpty()) {
            $errorMsg = ! empty($quiz->id_sub_bab)
                ? 'Guru belum menginput butir soal untuk kuis ini.'
                : 'Guru belum menginput butir soal untuk ujian ini. Silakan hubungi guru pengampu.';

            return back()->with('error', $errorMsg);
        }

        // Pisahkan tampilan: Kuis Materi vs Ujian Online Resmi CBT
        if (empty($quiz->id_sub_bab)) {
            return view('siswa.ujian.play', compact('quiz', 'soals', 'pilihanKesulitan'));
        }

        return view('siswa.quiz.play', compact('quiz', 'soals', 'pilihanKesulitan'));
    }

    public function playUjian(Request $request, $idQuiz)
    {
        $quiz = Quiz::with(['mataPelajaran', 'guru', 'subBab.bab.mataPelajaran'])->findOrFail($idQuiz);
        if (! empty($quiz->id_sub_bab)) {
            return redirect()->route('siswa.quiz.play', $idQuiz);
        }

        return $this->playQuiz($request, $idQuiz);
    }

    public function submitQuiz(Request $request, $idQuiz)
    {
        $quiz = Quiz::findOrFail($idQuiz);
        $siswaId = session('user_id');

        $request->validate([
            'jawaban' => 'nullable|array',
            'jawaban.*' => 'nullable|string|max:5',
        ]);

        $isKuis = ! empty($quiz->id_sub_bab);
        $targetResultRoute = $isKuis
            ? 'siswa.quiz.result'
            : ($request->routeIs('siswa.ujian.*') ? 'siswa.ujian.result' : 'siswa.quiz.result');

        // Prevent double submit
        $existing = HasilKuisSiswa::where('id_quiz', $idQuiz)
            ->where('id_siswa', $siswaId)
            ->first();
        if ($existing) {
            return redirect()->route($targetResultRoute, $idQuiz)->with('info', 'Lembar jawaban Anda telah tersimpan sebelumnya.');
        }

        $answers = $request->input('jawaban', []); // array [id_soal => 'A']
        $soalIds = $request->input('soal_ids', []);

        if (! empty($soalIds) && is_array($soalIds)) {
            $allQuizSoals = SoalQuiz::where('id_quiz', $idQuiz)->whereIn('id_soal', $soalIds)->orderBy('id_soal', 'asc')->get();
        } elseif ($quiz->id_sub_bab && count($answers) <= 5 && SoalQuiz::where('id_quiz', $idQuiz)->count() > 5) {
            $allQuizSoals = SoalQuiz::whereIn('id_soal', array_keys($answers))->get();
        } elseif (! empty($answers)) {
            $allQuizSoals = SoalQuiz::where('id_quiz', $idQuiz)->whereIn('id_soal', array_keys($answers))->orderBy('id_soal', 'asc')->get();
        } else {
            $allQuizSoals = SoalQuiz::where('id_quiz', $idQuiz)->orderBy('id_soal', 'asc')->get();
        }

        $totalSoal = $allQuizSoals->count();
        if ($totalSoal === 0) {
            return back()->with('error', 'Kuis atau ujian ini belum memiliki butir soal yang dapat dikerjakan.');
        }

        $jumlahBenar = 0;
        $jumlahSalah = 0;
        $reviewDetails = [];

        foreach ($allQuizSoals as $soal) {
            $rawAns = strtoupper(trim((string) ($answers[$soal->id_soal] ?? '')));
            // Guard: Hanya izinkan opsi A, B, C, D murni (bersihkan simbol / karakter liar)
            $userAns = in_array($rawAns, ['A', 'B', 'C', 'D']) ? $rawAns : '';
            $kunci = strtoupper(trim((string) $soal->kunci_jawaban));
            $isCorrect = (! empty($userAns) && $userAns === $kunci);

            if ($isCorrect) {
                $jumlahBenar++;
            } else {
                $jumlahSalah++;
            }

            $reviewDetails[] = [
                'id_soal' => $soal->id_soal,
                'pertanyaan' => $soal->pertanyaan,
                'gambar' => $soal->gambar,
                'tingkat_kesulitan' => $soal->tingkat_kesulitan ?? 'sedang',
                'opsi_a' => $soal->opsi_a,
                'opsi_b' => $soal->opsi_b,
                'opsi_c' => $soal->opsi_c,
                'opsi_d' => $soal->opsi_d,
                'user_answer' => $userAns,
                'kunci_jawaban' => $kunci,
                'is_correct' => $isCorrect,
            ];
        }

        $nilaiAkhir = round(($jumlahBenar / $totalSoal) * 100, 2);

        // Nilai ujian online (tanpa id_sub_bab) ditahan sampai guru merilis nilai melalui fitur 'Kirim Nilai ke Semua Siswa'.
        // Untuk kuis materi latihan sub-bab mandiri, nilai langsung ditampilkan agar siswa tahu pemahamannya.
        $statusKirim = $isKuis;

        $waktuMenit = $request->input('waktu_menit');
        if (! $waktuMenit) {
            $waktuMenit = $quiz->durasi_menit ?? ($quiz->durasi ?? 60);
        }
        $waktuMenit = max(1, (int) $waktuMenit);

        try {
            $hasil = HasilKuisSiswa::create([
                'id_quiz' => $idQuiz,
                'id_siswa' => $siswaId,
                'jumlah_benar' => $jumlahBenar,
                'jumlah_salah' => $jumlahSalah,
                'nilai_akhir' => $nilaiAkhir,
                'waktu_menit' => $waktuMenit,
                'status_kirim' => $statusKirim,
                'waktu_kirim' => $statusKirim ? now() : null,
            ]);
        } catch (QueryException $e) {
            // Jika terjadi double submission simultan di tingkat database
            return redirect()->route($targetResultRoute, $idQuiz)->with('info', 'Lembar jawaban Anda telah tersimpan sebelumnya.');
        }

        $siswa = Siswa::find($siswaId);
        $guru = $this->notifikasiService->guruUntukKuis((int) $idQuiz);
        if ($siswa && $guru->isNotEmpty()) {
            $this->notifikasiService->kirim(
                $guru,
                $isKuis ? 'kuis_dikumpulkan' : 'ujian_dikumpulkan',
                $isKuis ? 'Pengumpulan kuis baru' : 'Pengumpulan ujian baru',
                "{$siswa->nm_siswa} telah mengumpulkan {$quiz->judul_quiz}. Silakan periksa hasilnya.",
                route('rekap_ujian.index', ['quiz_id' => $idQuiz], false),
                [
                    'id_hasil' => $hasil->id_hasil,
                    'id_quiz' => (int) $idQuiz,
                    'id_siswa' => (int) $siswaId,
                ],
            );
        }

        if ($siswa && $isKuis) {
            $this->notifikasiService->kirim(
                $siswa,
                'nilai_kuis_dirilis',
                'Nilai kuis telah tersedia',
                "Nilai {$quiz->judul_quiz} Anda adalah ".number_format($nilaiAkhir, 0).'.',
                route('siswa.quiz.result', $idQuiz, false),
                ['id_hasil' => $hasil->id_hasil, 'id_quiz' => (int) $idQuiz],
            );
        }

        session()->flash('quiz_review_'.$idQuiz, $reviewDetails);

        $pesan = $isKuis
            ? 'Kuis materi berhasil diselesaikan! Berikut ringkasan nilai dan pembahasannya.'
            : 'Lembar jawaban ujian berhasil dikumpulkan.';

        return redirect()->route($targetResultRoute, $idQuiz)->with('success', $pesan);
    }

    public function submitUjian(Request $request, $idQuiz)
    {
        return $this->submitQuiz($request, $idQuiz);
    }

    public function resultQuiz($idQuiz)
    {
        $quiz = Quiz::with(['mataPelajaran', 'guru', 'subBab.bab.mataPelajaran', 'materi'])->findOrFail($idQuiz);
        $siswaId = session('user_id');

        $hasil = HasilKuisSiswa::where('id_quiz', $idQuiz)
            ->where('id_siswa', $siswaId)
            ->firstOrFail();

        // Pesan nilai terbaru dari guru untuk ujian ini (jika ada).
        $notifNilai = Notifikasi::where('id_siswa', $siswaId)
            ->where('pesan', 'like', '%'.$quiz->judul_quiz.'%')
            ->latest('id_notifikasi')
            ->first();

        $reviewDetails = session('quiz_review_'.$idQuiz, null);
        if (! $reviewDetails) {
            $quizSoals = SoalQuiz::where('id_quiz', $idQuiz)->orderBy('id_soal', 'asc')->get();
            $reviewDetails = $quizSoals->map(function ($s) {
                return [
                    'id_soal' => $s->id_soal,
                    'pertanyaan' => $s->pertanyaan,
                    'gambar' => $s->gambar,
                    'opsi_a' => $s->opsi_a,
                    'opsi_b' => $s->opsi_b,
                    'opsi_c' => $s->opsi_c,
                    'opsi_d' => $s->opsi_d,
                    'user_answer' => null,
                    'kunci_jawaban' => $s->kunci_jawaban,
                    'is_correct' => null,
                ];
            })->toArray();
        }

        // Pisahkan tampilan: Kuis Materi vs Ujian Online Resmi CBT
        if (empty($quiz->id_sub_bab)) {
            return view('siswa.ujian.result', compact('quiz', 'hasil', 'reviewDetails', 'notifNilai'));
        }

        return view('siswa.quiz.result', compact('quiz', 'hasil', 'reviewDetails', 'notifNilai'));
    }

    public function resultUjian($idQuiz)
    {
        $quiz = Quiz::with(['mataPelajaran', 'guru', 'subBab.bab.mataPelajaran'])->findOrFail($idQuiz);
        if (! empty($quiz->id_sub_bab)) {
            return redirect()->route('siswa.quiz.result', $idQuiz);
        }

        return $this->resultQuiz($idQuiz);
    }
}
