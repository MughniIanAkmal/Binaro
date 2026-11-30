<?php

namespace App\Http\Controllers\Api\Siswa;

use App\Http\Controllers\Api\ApiController;
use App\Models\HasilKuisSiswa;
use App\Models\Quiz;
use App\Models\Siswa;
use App\Services\NotifikasiService;
use Carbon\Carbon;
use Illuminate\Http\Request;

class KuisController extends ApiController
{
    public function __construct(private readonly NotifikasiService $notifikasiService) {}

    public function quizDetail(Request $request, $id = null)
    {
        $quiz = null;
        if ($id) {
            $quiz = Quiz::with(['mataPelajaran', 'soal'])->find($id);
        }
        if (! $quiz) {
            $quiz = Quiz::with(['mataPelajaran', 'soal'])->first();
        }
        if (! $quiz) {
            return $this->error('Kuis belum tersedia di database', 404);
        }

        $soals = [];
        foreach ($quiz->soal as $index => $s) {
            $metaGambar = null;
            if ($s->gambar) {
                $metaGambar = json_decode($s->gambar, true);
            }
            $tips = $metaGambar['tips'] ?? 'Pilih jawaban yang paling tepat sesuai materi yang telah kamu pelajari.';

            $soals[] = [
                'id_soal' => $s->id_soal,
                'nomor' => $index + 1,
                'pertanyaan' => $s->pertanyaan,
                'ilustrasi' => $metaGambar['diagram'] ?? $metaGambar['ilustrasi'] ?? null,
                'opsi_a' => $s->opsi_a,
                'opsi_b' => $s->opsi_b,
                'opsi_c' => $s->opsi_c,
                'opsi_d' => $s->opsi_d,
                'tips' => $tips,
            ];
        }

        return $this->success([
            'id_quiz' => $quiz->id_quiz,
            'judul_quiz' => $quiz->judul_quiz,
            'sub_judul' => $quiz->mataPelajaran?->nama_mapel ?? 'Kuis Mandiri',
            'durasi_menit' => $quiz->durasi_menit ?? 15,
            'durasi_detik' => ($quiz->durasi_menit ?? 15) * 60,
            'countdown_display' => sprintf('%02d:00', $quiz->durasi_menit ?? 15),
            'total_soal' => count($soals),
            'soal' => $soals,
        ], 'Data kuis berhasil dimuat');
    }

    public function quizSubmit(Request $request, $id)
    {
        $quiz = Quiz::with('soal')->find($id);
        if (! $quiz) {
            return $this->error('Kuis tidak ditemukan', 404);
        }

        $jawaban = $request->input('jawaban', []);
        $idSiswa = $this->resolveSiswaId($request);
        if (! $idSiswa) {
            return $this->error('User tidak terautentikasi', 401);
        }

        $totalSoal = $quiz->soal->count();
        $benar = $salah = 0;

        foreach ($quiz->soal as $s) {
            $jawab = strtoupper(trim($jawaban[$s->id_soal] ?? $jawaban[(string) $s->id_soal] ?? ''));
            if ($jawab && $jawab === strtoupper(trim($s->kunci_jawaban))) {
                $benar++;
            } else {
                $salah++;
            }
        }

        $nilai = $totalSoal > 0 ? round(($benar / $totalSoal) * 100) : 0;
        $bintang = ($nilai >= 80) ? 3 : (($nilai >= 60) ? 2 : 1);

        $hasil = HasilKuisSiswa::updateOrCreate(
            ['id_quiz' => $quiz->id_quiz, 'id_siswa' => $idSiswa],
            [
                'jumlah_benar' => $benar,
                'jumlah_salah' => $salah,
                'nilai_akhir' => $nilai,
                'waktu_menit' => $request->input('waktu_menit', 3),
                'status_kirim' => 1,
                'waktu_kirim' => Carbon::now(),
            ]
        );

        if ($hasil->wasRecentlyCreated) {
            $siswa = Siswa::find($idSiswa);
            $guru = $this->notifikasiService->guruUntukKuis((int) $quiz->id_quiz);

            if ($siswa && $guru->isNotEmpty()) {
                $this->notifikasiService->kirim(
                    $guru,
                    'kuis_dikumpulkan',
                    'Pengumpulan kuis baru',
                    "{$siswa->nama_siswa} telah mengumpulkan {$quiz->judul_quiz}. Silakan periksa hasilnya.",
                    route('rekap_ujian.index', ['quiz_id' => $quiz->id_quiz], false),
                    ['id_hasil' => $hasil->id_hasil, 'id_quiz' => $quiz->id_quiz, 'id_siswa' => $idSiswa],
                );
            }

            if ($siswa && $hasil->status_kirim) {
                $this->notifikasiService->kirim(
                    $siswa,
                    'nilai_kuis_dirilis',
                    'Nilai kuis telah tersedia',
                    "Nilai {$quiz->judul_quiz} Anda adalah ".number_format($nilai, 0).'.',
                    route('siswa.quiz.result', $quiz->id_quiz, false),
                    ['id_hasil' => $hasil->id_hasil, 'id_quiz' => $quiz->id_quiz],
                );
            }
        }

        return $this->success([
            'nilai_akhir' => $nilai,
            'jumlah_benar' => $benar,
            'jumlah_salah' => $salah,
            'total_soal' => $totalSoal,
            'bintang' => $bintang,
            'pesan' => $nilai >= 80 ? 'Luar biasa! Kamu memahami materi dengan sangat baik!' : 'Bagus! Terus berlatih agar semakin hebat!',
        ], 'Kuis berhasil dikumpulkan!');
    }
}
