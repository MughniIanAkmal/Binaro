<?php

namespace App\Http\Controllers;

use App\Models\Guru;
use App\Models\HasilKuisSiswa;
use App\Models\JawabanQuiz;
use App\Models\Notifikasi;
use App\Models\Quiz;
use App\Services\NotifikasiService;
use App\Services\PenilaianQuizService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class RekapKuisController extends Controller
{
    public function __construct(
        private readonly NotifikasiService $notifikasiService,
        private readonly PenilaianQuizService $penilaianService
    ) {}

    /**
     * Kuis/ujian yang boleh dilihat pengguna aktif. Guru hanya melihat miliknya
     * sendiri (plus data lama yang tidak punya pemilik), admin melihat semua.
     */
    private function kuisTerlihat(): Builder
    {
        $query = Quiz::with(['subBab.bab.mataPelajaran', 'mataPelajaran'])->orderBy('id_quiz', 'desc');

        if (session('user_type') === 'guru') {
            $guruId = (int) session('user_id');
            $query->where(function ($q) use ($guruId) {
                $q->where('id_guru', $guruId)->orWhereNull('id_guru');
            });
        }

        return $query;
    }

    /** Tolak akses bila guru mencoba membuka/mengelola ujian milik guru lain. */
    private function pastikanBolehKelola(?Quiz $quiz): void
    {
        if (session('user_type') !== 'guru') {
            return; // admin boleh mengelola semua
        }

        abort_if(
            $quiz !== null && $quiz->id_guru !== null && (int) $quiz->id_guru !== (int) session('user_id'),
            403,
            'Anda tidak memiliki akses ke ujian milik guru lain.'
        );
    }

    public function rekap(Request $request)
    {
        $quizzes = $this->kuisTerlihat()->get();
        $selectedQuizId = $request->query('quiz_id', $quizzes->first()?->id_quiz);

        $hasils = collect();
        $selectedQuiz = null;
        if ($selectedQuizId) {
            $selectedQuiz = $this->kuisTerlihat()->find($selectedQuizId);

            // Kuis/ujian ada di database tetapi bukan milik guru yang login.
            abort_if(
                $selectedQuiz === null
                    && session('user_type') === 'guru'
                    && Quiz::where('id_quiz', $selectedQuizId)->exists(),
                403,
                'Anda tidak memiliki akses ke rekap nilai ujian milik guru lain.'
            );

            if ($selectedQuiz) {
                $hasils = HasilKuisSiswa::with(['siswa', 'jawabanSoal.soal'])
                    ->where('id_quiz', $selectedQuizId)
                    ->latest()
                    ->get();
            }
        }

        // Use rich rekap-ujian view when accessed via /rekap-ujian or /rekap-nilai URL
        $view = (request()->routeIs('rekap_ujian.*') || request()->routeIs('rekap_nilai.*') || request()->is('rekap-nilai*') || request()->is('rekap-ujian*'))
            ? 'rekap_ujian.index'
            : 'guru.quiz.rekap';

        return view($view, compact('quizzes', 'selectedQuizId', 'selectedQuiz', 'hasils'));
    }

    public function exportRekap($idQuiz)
    {
        $quiz = Quiz::with('subBab.bab.mataPelajaran')->findOrFail($idQuiz);
        $this->pastikanBolehKelola($quiz);

        $hasils = HasilKuisSiswa::with('siswa')->where('id_quiz', $idQuiz)->get();

        $filename = 'rekap_nilai_kuis_'.preg_replace('/[^a-zA-Z0-9]/', '_', strtolower($quiz->judul_quiz)).'.csv';
        $headers = [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"$filename\"",
        ];

        $callback = function () use ($quiz, $hasils) {
            $file = fopen('php://output', 'w');
            // Title block
            fputcsv($file, ['REKAP NILAI KUIS: '.strtoupper($quiz->judul_quiz)]);
            fputcsv($file, ['Mata Pelajaran', $quiz->subBab?->bab?->mataPelajaran?->nama_mapel ?? '-']);
            fputcsv($file, ['Bab / Sub-Bab', ($quiz->subBab?->bab?->nama_bab ?? '-').' / '.($quiz->subBab?->nama_sub_bab ?? '-')]);
            fputcsv($file, []);
            // Headers
            fputcsv($file, ['No', 'NISN', 'Nama Siswa', 'Benar', 'Salah', 'Nilai Akhir', 'Waktu (Menit)', 'Keaktifan', 'Catatan Guru', 'Waktu Submit']);

            foreach ($hasils as $idx => $row) {
                fputcsv($file, [
                    $idx + 1,
                    $row->siswa?->nisn ?? '-',
                    $row->siswa?->nama_siswa ?? '-',
                    $row->jumlah_benar,
                    $row->jumlah_salah,
                    $row->nilai_akhir,
                    $row->waktu_menit ?? '-',
                    $row->nilai_keaktifan ? $row->nilai_keaktifan.' Poin' : '-',
                    $row->catatan_guru ?? '-',
                    $row->created_at?->format('Y-m-d H:i:s') ?? '-',
                ]);
            }
            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }

    public function simpanFeedback(Request $request)
    {
        $request->validate([
            'id_hasil' => 'required|exists:hasil_kuis_siswa,id_hasil',
            'catatan_guru' => [
                'required',
                'string',
                'max:1000',
            ],
        ], [
            'catatan_guru.required' => 'Catatan umpan balik tidak boleh kosong.',
        ]);

        $hasil = HasilKuisSiswa::with('quiz')->findOrFail($request->id_hasil);
        $this->pastikanBolehKelola($hasil->quiz);

        $hasil->update([
            'catatan_guru' => $request->catatan_guru,
        ]);

        if ($request->ajax() || $request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Umpan balik berhasil disimpan.',
                'catatan_guru' => $hasil->catatan_guru,
            ]);
        }

        return back()->with('success', 'Umpan balik berhasil disimpan.');
    }

    public function nilaiEssay(Request $request, $idJawaban)
    {
        $request->validate([
            'nilai_diperoleh' => 'required|numeric|min:0|max:100',
        ]);

        $jawaban = JawabanQuiz::with(['soal', 'hasil.quiz', 'hasil.jawabanSoal.soal'])->findOrFail($idJawaban);
        $quiz = $jawaban->hasil->quiz;
        $this->pastikanBolehKelola($quiz);
        if ($jawaban->soal?->tipe_soal !== 'essay') {
            abort(422, 'Hanya jawaban essay yang dapat diberi nilai manual.');
        }

        $nilai = (float) $request->input('nilai_diperoleh');
        $bobot = (float) ($jawaban->soal->bobot_nilai ?: 10);
        if ($nilai > $bobot) {
            return back()->withInput()->withErrors([
                'nilai_diperoleh' => "Nilai maksimal untuk soal ini adalah {$bobot} poin.",
            ]);
        }

        $sebelumnyaBelumDinilai = $jawaban->nilai_diperoleh === null;
        $ringkasan = DB::transaction(function () use ($jawaban, $nilai, $quiz): array {
            $jawaban->update([
                'nilai_diperoleh' => $nilai,
                'dinilai_oleh' => session('user_type') === 'guru' ? session('user_id') : null,
                'dinilai_pada' => now(),
            ]);

            $ringkasan = $this->penilaianService->hitungUlang($jawaban->hasil, $quiz);
            if ($quiz->id_sub_bab !== null && ! $ringkasan['essay_belum_dinilai']) {
                $jawaban->hasil->update(['status_kirim' => true, 'waktu_kirim' => now()]);
            }

            return $ringkasan;
        });

        if ($sebelumnyaBelumDinilai && $quiz->id_sub_bab !== null && ! $ringkasan['essay_belum_dinilai']) {
            $siswa = $jawaban->hasil->siswa;
            if ($siswa) {
                $this->notifikasiService->kirim(
                    $siswa,
                    'nilai_kuis_dirilis',
                    'Penilaian kuis selesai',
                    "Nilai akhir {$quiz->judul_quiz} Anda adalah ".number_format($ringkasan['nilai_akhir'], 0).'.',
                    url('/api/siswa/quiz/'.$quiz->id_quiz.'/result'),
                    ['id_hasil' => $jawaban->hasil->id_hasil, 'id_quiz' => $quiz->id_quiz],
                );
            }
        }

        return back()->with('success', 'Nilai essay berhasil disimpan.');
    }

    public function kirimNilai(Request $request)
    {
        $request->validate([
            'id_hasil' => 'required|exists:hasil_kuis_siswa,id_hasil',
            'pesan_tambahan' => [
                'nullable',
                'string',
                'max:500',
            ],
        ]);

        $hasil = HasilKuisSiswa::with(['siswa', 'quiz'])->findOrFail($request->id_hasil);
        $this->pastikanBolehKelola($hasil->quiz);

        // Kuis materi tidak menggunakan fitur kirim nilai
        if (! empty($hasil->quiz?->id_sub_bab)) {
            return back()->with('error', 'Kuis materi pembelajaran tidak memerlukan rilis nilai. Fitur kirim nilai hanya tersedia untuk Ujian Online resmi.');
        }
        if ($this->essayBelumDinilai($hasil)) {
            return back()->with('error', 'Nilai belum dapat dirilis karena masih ada jawaban essay yang belum dinilai.');
        }

        $guruId = session('user_id');
        if (session('user_type') !== 'guru' || ! $guruId) {
            $guruId = Guru::value('id_guru');
        }

        $pesan = "Hasil Ujian [{$hasil->quiz?->judul_quiz}]: Nilai Anda adalah ".number_format($hasil->nilai_akhir, 0).'. ';
        if ($hasil->catatan_guru) {
            $pesan .= "Catatan Guru: {$hasil->catatan_guru}. ";
        }
        if ($request->filled('pesan_tambahan')) {
            $pesan .= 'Pesan: '.$request->pesan_tambahan;
        }

        if (! $hasil->status_kirim) {
            $hasil->update([
                'status_kirim' => true,
                'waktu_kirim' => now(),
            ]);

            Notifikasi::create([
                'id_guru' => $guruId,
                'id_siswa' => $hasil->id_siswa,
                'id_pr' => null,
                'pesan' => trim($pesan),
                'status_baca' => false,
            ]);

            $this->notifikasiService->kirim(
                $hasil->siswa,
                'nilai_ujian_dirilis',
                'Nilai ujian telah dirilis',
                trim($pesan),
                url('/api/siswa/ujian/'.$hasil->quiz?->id_quiz.'/result'),
                ['id_hasil' => $hasil->id_hasil, 'id_quiz' => $hasil->quiz?->id_quiz],
            );

        }

        if ($request->ajax() || $request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Nilai dan umpan balik berhasil dikirim ke siswa.',
            ]);
        }

        return back()->with('success', 'Nilai dan umpan balik berhasil dikirim ke siswa.');
    }

    public function kirimNilaiSemua(Request $request, $idQuiz)
    {
        $quiz = Quiz::findOrFail($idQuiz);
        $this->pastikanBolehKelola($quiz);

        // Kuis materi tidak menggunakan fitur kirim nilai
        if (! empty($quiz->id_sub_bab)) {
            return back()->with('error', 'Kuis materi pembelajaran tidak memerlukan rilis nilai. Fitur kirim nilai hanya tersedia untuk Ujian Online resmi.');
        }

        $hasils = HasilKuisSiswa::with('siswa')->where('id_quiz', $idQuiz)->get();

        $guruId = session('user_id');
        if (session('user_type') !== 'guru' || ! $guruId) {
            $guruId = Guru::value('id_guru');
        }

        $terkirim = 0;
        $belumDinilai = 0;
        foreach ($hasils as $h) {
            if ($h->status_kirim) {
                continue;
            }
            if ($this->essayBelumDinilai($h)) {
                $belumDinilai++;

                continue;
            }

            $pesan = "Hasil Ujian [{$quiz->judul_quiz}]: Nilai akhir Anda adalah ".number_format($h->nilai_akhir, 0).'. ';
            if ($h->catatan_guru) {
                $pesan .= "Catatan: {$h->catatan_guru}";
            }

            $h->update([
                'status_kirim' => true,
                'waktu_kirim' => now(),
            ]);

            Notifikasi::create([
                'id_guru' => $guruId,
                'id_siswa' => $h->id_siswa,
                'id_pr' => null,
                'pesan' => trim($pesan),
                'status_baca' => false,
            ]);

            $this->notifikasiService->kirim(
                $h->siswa,
                'nilai_ujian_dirilis',
                'Nilai ujian telah dirilis',
                trim($pesan),
                url('/api/siswa/ujian/'.$quiz->id_quiz.'/result'),
                ['id_hasil' => $h->id_hasil, 'id_quiz' => $quiz->id_quiz],
            );

            $terkirim++;
        }

        $pesan = "Berhasil mengirim nilai ujian ke {$terkirim} siswa.";
        if ($belumDinilai > 0) {
            $pesan .= " {$belumDinilai} siswa belum dapat dirilis karena essay belum dinilai.";
        }

        return back()->with($belumDinilai > 0 ? 'warning' : 'success', $pesan);
    }

    public function jadwalkanRemedial(Request $request, $idQuiz)
    {
        $quiz = Quiz::findOrFail($idQuiz);
        $this->pastikanBolehKelola($quiz);

        // Kuis materi tidak memiliki opsi remidi
        if (! empty($quiz->id_sub_bab)) {
            return back()->with('error', 'Kuis materi pembelajaran tidak menyediakan opsi remedial. Sesi remedial hanya berlaku untuk Ujian Online resmi.');
        }

        // Ambang remedial mengikuti KKM di config agar konsisten dengan
        // angka yang ditampilkan di halaman rekap (config/binaro.php: kkm).
        $remedials = HasilKuisSiswa::with('siswa')->where('id_quiz', $idQuiz)
            ->where('nilai_akhir', '<', (float) config('binaro.kkm'))
            ->get();

        if ($remedials->isEmpty()) {
            return back()->with('info', 'Tidak ada siswa yang memerlukan remedial untuk ujian ini.');
        }

        $guruId = session('user_id');
        if (session('user_type') !== 'guru' || ! $guruId) {
            $guruId = Guru::value('id_guru');
        }

        $jumlahDijadwalkan = 0;
        foreach ($remedials as $h) {
            $metadata = ['id_quiz' => (int) $idQuiz, 'id_siswa' => (int) $h->id_siswa];
            if ($this->notifikasiService->sudahDikirim($h->siswa, 'remedial_dijadwalkan', $metadata)) {
                continue;
            }

            $pesan = "Pemberitahuan Remedial [{$quiz->judul_quiz}]: Anda dijadwalkan mengikuti sesi remedial penguatan materi. Silakan pelajari kembali bab terkait di menu Pembelajaran.";
            Notifikasi::create([
                'id_guru' => $guruId,
                'id_siswa' => $h->id_siswa,
                'id_pr' => null,
                'pesan' => $pesan,
                'status_baca' => false,
            ]);

            $this->notifikasiService->kirim(
                $h->siswa,
                'remedial_dijadwalkan',
                'Jadwal remedial',
                $pesan,
                // Tidak ada halaman web siswa: arahkan ke endpoint ujian mobile.
                url('/api/siswa/ujian'),
                $metadata,
            );
            $jumlahDijadwalkan++;
        }

        return back()->with('success', "Jadwal remedial berhasil diterbitkan dan dinotifikasikan ke {$jumlahDijadwalkan} siswa.");
    }

    private function essayBelumDinilai(HasilKuisSiswa $hasil): bool
    {
        return $hasil->jawabanSoal()
            ->whereNull('nilai_diperoleh')
            ->whereHas('soal', fn ($query) => $query->where('tipe_soal', 'essay'))
            ->exists();
    }
}
