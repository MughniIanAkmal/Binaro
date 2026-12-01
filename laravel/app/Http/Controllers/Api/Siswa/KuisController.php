<?php

namespace App\Http\Controllers\Api\Siswa;

use App\Http\Controllers\Api\ApiController;
use App\Models\HasilKuisSiswa;
use App\Models\Quiz;
use App\Models\Siswa;
use App\Services\NotifikasiService;
use App\Services\SimpanJawabanQuizService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;

class KuisController extends ApiController
{
    public function __construct(
        private readonly NotifikasiService $notifikasiService,
        private readonly SimpanJawabanQuizService $simpanJawabanService
    ) {}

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
            $metaGambar = $this->metadataGambar($s->gambar);

            $soals[] = [
                'id_soal' => $s->id_soal,
                'nomor' => $index + 1,
                'pertanyaan' => $s->pertanyaan,
                'tipe_soal' => $s->tipe_soal ?: 'pilihan_ganda',
                'gambar' => $this->urlGambar($s->gambar),
                'ilustrasi' => $metaGambar['diagram'] ?? $metaGambar['ilustrasi'] ?? null,
                'poin' => (int) ($s->bobot_nilai ?: 10),
                'opsi_a' => $s->opsi_a,
                'opsi_b' => $s->opsi_b,
                'opsi_c' => $s->opsi_c,
                'opsi_d' => $s->opsi_d,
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
            'total_poin' => (int) $quiz->soal->sum(fn ($soal) => $soal->bobot_nilai ?: 10),
            'soal' => $soals,
        ], 'Data kuis berhasil dimuat');
    }

    public function quizSubmit(Request $request, $id)
    {
        $quiz = Quiz::with('soal')->find($id);
        if (! $quiz) {
            return $this->error('Kuis tidak ditemukan', 404);
        }
        if ($quiz->soal->isEmpty()) {
            return $this->error('Guru belum menginput butir soal untuk kuis ini.', 400);
        }

        $idSiswa = $this->resolveSiswaId($request);
        if (! $idSiswa) {
            return $this->error('User tidak terautentikasi', 401);
        }

        $unexpectedFields = array_diff(array_keys($request->all()), ['jawaban', 'waktu_menit']);
        if ($unexpectedFields) {
            return $this->error('Permintaan memuat field yang tidak diizinkan.', 422, [
                'fields' => array_values($unexpectedFields),
            ]);
        }

        $validator = Validator::make($request->all(), [
            'jawaban' => 'present|array',
            'waktu_menit' => 'nullable|integer|min:0|max:1440',
        ]);
        if ($validator->fails()) {
            return $this->error('Data jawaban tidak valid.', 422, $validator->errors());
        }

        $jawaban = $validator->validated()['jawaban'];
        $errors = $this->simpanJawabanService->validasiJawaban($quiz, $jawaban);
        if ($errors) {
            return $this->error('Satu atau beberapa jawaban tidak valid.', 422, $errors);
        }

        [$hasil, $ringkasan] = $this->simpanJawabanService->simpan(
            $quiz,
            $idSiswa,
            $jawaban,
            (int) $request->input('waktu_menit', 3),
            $quiz->id_sub_bab !== null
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
                    "Nilai {$quiz->judul_quiz} Anda adalah ".number_format($ringkasan['nilai_akhir'], 0).'.',
                    url('/api/siswa/quiz/'.$quiz->id_quiz.'/result'),
                    ['id_hasil' => $hasil->id_hasil, 'id_quiz' => $quiz->id_quiz],
                );
            }
        }

        if ($ringkasan['essay_belum_dinilai']) {
            return $this->success([
                'id_quiz' => (int) $quiz->id_quiz,
                'is_complete' => false,
                'nilai_akhir' => null,
                'status_penilaian' => 'Menunggu penilaian essay oleh guru.',
                'total_soal' => $quiz->soal->count(),
            ], 'Kuis dikumpulkan; nilai akhir menunggu penilaian essay.');
        }

        $nilai = (float) $ringkasan['nilai_akhir'];

        return $this->success([
            'nilai_akhir' => $nilai,
            'jumlah_benar' => $ringkasan['jumlah_benar'],
            'jumlah_salah' => $ringkasan['jumlah_salah'],
            'total_soal' => $quiz->soal->count(),
            'bintang' => ($nilai >= 80) ? 3 : (($nilai >= 60) ? 2 : 1),
            'is_complete' => true,
            'pesan' => $nilai >= 80 ? 'Luar biasa! Kamu memahami materi dengan sangat baik!' : 'Bagus! Terus berlatih agar semakin hebat!',
        ], 'Kuis berhasil dikumpulkan!');
    }

    public function quizResult(Request $request, $id)
    {
        $idSiswa = $this->resolveSiswaId($request);
        if (! $idSiswa) {
            return $this->error('User tidak terautentikasi', 401);
        }

        $quiz = Quiz::find($id);
        if (! $quiz) {
            return $this->error('Kuis tidak ditemukan', 404);
        }
        $hasil = HasilKuisSiswa::where('id_quiz', $quiz->id_quiz)
            ->where('id_siswa', $idSiswa)
            ->first();
        if (! $hasil) {
            return $this->error('Hasil kuis belum tersedia.', 404);
        }

        $belumDinilai = $hasil->jawabanSoal()
            ->whereNull('nilai_diperoleh')
            ->whereHas('soal', fn ($query) => $query->where('tipe_soal', 'essay'))
            ->exists();
        if (! $hasil->status_kirim || $belumDinilai) {
            return $this->success([
                'id_quiz' => (int) $quiz->id_quiz,
                'is_complete' => false,
                'nilai_akhir' => null,
                'status_penilaian' => $belumDinilai ? 'Menunggu penilaian essay oleh guru.' : 'Nilai menunggu rilis guru.',
            ], 'Nilai kuis belum tersedia.');
        }

        return $this->success([
            'id_quiz' => (int) $quiz->id_quiz,
            'is_complete' => true,
            'nilai_akhir' => (float) $hasil->nilai_akhir,
            'jumlah_benar' => (int) $hasil->jumlah_benar,
            'jumlah_salah' => (int) $hasil->jumlah_salah,
            'total_soal' => $quiz->soal()->count(),
        ], 'Nilai kuis berhasil dimuat.');
    }

    private function metadataGambar(?string $gambar): array
    {
        if (! $gambar) {
            return [];
        }

        $metadata = json_decode($gambar, true);

        return is_array($metadata) ? $metadata : [];
    }

    private function urlGambar(?string $gambar): ?string
    {
        if (! $gambar || $this->metadataGambar($gambar)) {
            return null;
        }

        return Storage::disk('public')->url($gambar);
    }
}
