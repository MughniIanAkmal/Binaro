<?php

namespace App\Http\Controllers;

use App\Models\Guru;
use App\Models\HasilKuisSiswa;
use App\Models\Notifikasi;
use App\Models\Quiz;
use App\Services\NotifikasiService;
use Illuminate\Http\Request;

class RekapKuisController extends Controller
{
    public function __construct(private readonly NotifikasiService $notifikasiService) {}

    public function rekap(Request $request)
    {
        $quizzes = Quiz::with(['subBab.bab.mataPelajaran', 'mataPelajaran'])->orderBy('id_quiz', 'desc')->get();
        $selectedQuizId = $request->query('quiz_id', $quizzes->first()?->id_quiz);

        $hasils = collect();
        $selectedQuiz = null;
        if ($selectedQuizId) {
            $selectedQuiz = Quiz::with(['subBab.bab.mataPelajaran', 'mataPelajaran'])->find($selectedQuizId);
            $hasils = HasilKuisSiswa::with('siswa')
                ->where('id_quiz', $selectedQuizId)
                ->latest()
                ->get();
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

        $hasil = HasilKuisSiswa::findOrFail($request->id_hasil);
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

        // Kuis materi tidak menggunakan fitur kirim nilai
        if (! empty($hasil->quiz?->id_sub_bab)) {
            return back()->with('error', 'Kuis materi pembelajaran tidak memerlukan rilis nilai. Fitur kirim nilai hanya tersedia untuk Ujian Online resmi.');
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
                route('siswa.ujian.result', $hasil->quiz?->id_quiz, false),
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
        foreach ($hasils as $h) {
            if ($h->status_kirim) {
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
                route('siswa.ujian.result', $quiz->id_quiz, false),
                ['id_hasil' => $h->id_hasil, 'id_quiz' => $quiz->id_quiz],
            );

            $terkirim++;
        }

        return back()->with('success', "Berhasil mengirim nilai ujian ke {$terkirim} siswa.");
    }

    public function jadwalkanRemedial(Request $request, $idQuiz)
    {
        $quiz = Quiz::findOrFail($idQuiz);

        // Kuis materi tidak memiliki opsi remidi
        if (! empty($quiz->id_sub_bab)) {
            return back()->with('error', 'Kuis materi pembelajaran tidak menyediakan opsi remedial. Sesi remedial hanya berlaku untuk Ujian Online resmi.');
        }

        $remedials = HasilKuisSiswa::with('siswa')->where('id_quiz', $idQuiz)
            ->where('nilai_akhir', '<', 70)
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
                route('siswa.ujian.index', [], false),
                $metadata,
            );
            $jumlahDijadwalkan++;
        }

        return back()->with('success', "Jadwal remedial berhasil diterbitkan dan dinotifikasikan ke {$jumlahDijadwalkan} siswa.");
    }
}
