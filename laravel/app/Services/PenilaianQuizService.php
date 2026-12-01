<?php

namespace App\Services;

use App\Models\HasilKuisSiswa;
use App\Models\Quiz;

class PenilaianQuizService
{
    /**
     * Hitung ulang agregat dari jawaban per soal. Nilai ini bersifat sementara
     * sampai seluruh essay dinilai; endpoint siswa yang mengatur publikasinya.
     */
    public function hitungUlang(HasilKuisSiswa $hasil, Quiz $quiz): array
    {
        $quiz->loadMissing('soal');
        $jawaban = $hasil->jawabanSoal()->with('soal')->get()->keyBy('id_soal');

        $jumlahBenar = 0;
        $jumlahSalah = 0;
        $poinDiperoleh = 0.0;
        $totalPoin = 0.0;
        $essayBelumDinilai = false;

        foreach ($quiz->soal as $soal) {
            $bobot = (float) ($soal->bobot_nilai ?: 10);
            $totalPoin += $bobot;
            $jawabanSoal = $jawaban->get($soal->id_soal);

            if ($soal->tipe_soal === 'essay') {
                if (! $jawabanSoal || $jawabanSoal->nilai_diperoleh === null) {
                    $essayBelumDinilai = true;

                    continue;
                }

                $poinDiperoleh += (float) $jawabanSoal->nilai_diperoleh;

                continue;
            }

            $benar = $jawabanSoal
                && strtoupper(trim((string) $jawabanSoal->jawaban)) === strtoupper(trim((string) $soal->kunci_jawaban));

            if ($benar) {
                $jumlahBenar++;
                $poinDiperoleh += $bobot;
            } else {
                $jumlahSalah++;
            }
        }

        $nilai = $totalPoin > 0 ? round(($poinDiperoleh / $totalPoin) * 100, 2) : 0;
        $hasil->update([
            'jumlah_benar' => $jumlahBenar,
            'jumlah_salah' => $jumlahSalah,
            'nilai_akhir' => $nilai,
        ]);

        return [
            'nilai_akhir' => $nilai,
            'jumlah_benar' => $jumlahBenar,
            'jumlah_salah' => $jumlahSalah,
            'poin_diperoleh' => round($poinDiperoleh, 2),
            'total_poin' => round($totalPoin, 2),
            'essay_belum_dinilai' => $essayBelumDinilai,
        ];
    }
}
