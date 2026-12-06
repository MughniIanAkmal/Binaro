<?php

namespace App\Services;

use App\Models\HasilKuisSiswa;
use App\Models\JawabanQuiz;
use App\Models\Quiz;
use Illuminate\Support\Facades\DB;

class SimpanJawabanQuizService
{
    public function __construct(private readonly PenilaianQuizService $penilaianService) {}

    public function validasiJawaban(Quiz $quiz, array $jawaban): array
    {
        $errors = [];
        $soals = $quiz->soal->keyBy(fn ($soal) => (string) $soal->id_soal);

        foreach (array_keys($jawaban) as $idSoal) {
            if (! $soals->has((string) $idSoal)) {
                $errors['jawaban.'.$idSoal][] = 'Jawaban berisi ID soal yang tidak termasuk dalam kuis ini.';
            }
        }

        foreach ($soals as $idSoal => $soal) {
            $nilai = $jawaban[$idSoal] ?? null;
            if ($nilai !== null && ! is_string($nilai)) {
                $errors['jawaban.'.$idSoal][] = 'Jawaban harus berupa teks.';

                continue;
            }

            if ($soal->tipe_soal === 'essay') {
                if (is_string($nilai) && mb_strlen($nilai) > 5000) {
                    $errors['jawaban.'.$idSoal][] = 'Jawaban essay maksimal 5000 karakter.';
                }

                continue;
            }

            if ($nilai !== null && $nilai !== '' && ! in_array(strtoupper(trim($nilai)), ['A', 'B', 'C', 'D'], true)) {
                $errors['jawaban.'.$idSoal][] = 'Jawaban pilihan ganda harus berupa A, B, C, atau D.';
            }
        }

        return $errors;
    }

    public function simpan(
        Quiz $quiz,
        int $idSiswa,
        array $jawaban,
        int $waktuMenit,
        bool $rilisOtomatis
    ): array {
        return DB::transaction(function () use ($quiz, $idSiswa, $jawaban, $waktuMenit, $rilisOtomatis): array {
            $hasil = HasilKuisSiswa::updateOrCreate(
                ['id_quiz' => $quiz->id_quiz, 'id_siswa' => $idSiswa],
                [
                    'jumlah_benar' => 0,
                    'jumlah_salah' => 0,
                    'nilai_akhir' => 0,
                    'waktu_menit' => $waktuMenit,
                    'status_kirim' => false,
                    'waktu_kirim' => null,
                ]
            );

            foreach ($quiz->soal as $soal) {
                $nilai = $jawaban[$soal->id_soal] ?? $jawaban[(string) $soal->id_soal] ?? null;
                $nilai = is_string($nilai) ? trim($nilai) : null;
                $nilaiOtomatis = null;

                if ($soal->tipe_soal !== 'essay') {
                    $nilaiOtomatis = $nilai !== null
                        && $nilai !== ''
                        && strtoupper($nilai) === strtoupper(trim((string) $soal->kunci_jawaban))
                        ? (float) ($soal->bobot_nilai ?: 10)
                        : 0;
                }

                JawabanQuiz::updateOrCreate(
                    ['id_hasil' => $hasil->id_hasil, 'id_soal' => $soal->id_soal],
                    [
                        'jawaban' => $nilai,
                        'nilai_diperoleh' => $nilaiOtomatis,
                        'dinilai_oleh' => null,
                        'dinilai_pada' => null,
                    ]
                );
            }

            $ringkasan = $this->penilaianService->hitungUlang($hasil, $quiz);
            if ($rilisOtomatis && ! $ringkasan['essay_belum_dinilai']) {
                $hasil->update(['status_kirim' => true, 'waktu_kirim' => now()]);
            }

            // fresh() selalu mengembalikan instance baru dengan
            // wasRecentlyCreated = false, padahal pemanggil memakai flag itu
            // untuk tahu ini pengumpulan pertama (dasar kirim notifikasi ke guru).
            $baru = $hasil->wasRecentlyCreated;
            $hasilSegar = $hasil->fresh();
            $hasilSegar->wasRecentlyCreated = $baru;

            return [$hasilSegar, $ringkasan];
        });
    }
}
