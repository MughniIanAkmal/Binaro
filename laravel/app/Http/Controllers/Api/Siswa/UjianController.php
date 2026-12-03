<?php

namespace App\Http\Controllers\Api\Siswa;

use App\Http\Controllers\Api\ApiController;
use App\Models\HasilKuisSiswa;
use App\Models\Quiz;
use App\Models\Siswa;
use Illuminate\Http\Request;

class UjianController extends ApiController
{
    public function ujianIndex(Request $request)
    {
        $siswaId = $this->resolveSiswaId($request);
        if (! $siswaId) {
            return $this->error('User tidak terautentikasi', 401);
        }

        $siswa = Siswa::find($siswaId);
        $idKelasSiswa = $siswa?->id_kelas;

        $allQuizzes = Quiz::whereNull('id_sub_bab')
            ->where(function ($query) use ($siswaId) {
                $query->whereNull('target_tipe')
                    ->orWhere('target_tipe', '!=', 'pilihan')
                    ->orWhereHas('targetSiswa', fn ($q) => $q->where('siswa.id_siswa', $siswaId));
            })
            ->when($idKelasSiswa, function ($query) use ($idKelasSiswa) {
                $query->where(function ($q) use ($idKelasSiswa) {
                    $q->where('target_tipe', 'pilihan')
                        ->orWhereNull('id_mapel')
                        ->orWhereHas('mataPelajaran', function ($m) use ($idKelasSiswa) {
                            $m->whereNull('id_kelas')->orWhere('id_kelas', $idKelasSiswa);
                        });
                });
            })
            ->with(['mataPelajaran', 'guru', 'soal',
                'hasilSiswa' => function ($q) use ($siswaId) {
                    if ($siswaId) {
                        $q->where('id_siswa', $siswaId);
                    }
                },
            ])->latest('id_quiz')->get();

        $ujianTersedia = [];
        $ujianSelesai = [];

        foreach ($allQuizzes as $q) {
            $hasil = $q->hasilSiswa->first();
            $mapelNama = $q->mataPelajaran?->nama_mapel ?? 'Umum';
            $soalCount = $q->soal->count();

            $hasPg = $q->soal->contains(fn ($s) => ($s->tipe_soal ?: 'pilihan_ganda') !== 'essay');
            $hasEssay = $q->soal->contains(fn ($s) => $s->tipe_soal === 'essay');
            $tipeSoalLabel = ($hasPg && $hasEssay) ? 'PG & Essay' : ($hasEssay ? 'Essay' : 'Pilihan Ganda');

            if (! $hasil) {
                $jadwalInfo = $this->formatJadwalTersedia($q, $soalCount);
                $ujianTersedia[] = [
                    'id_quiz' => $q->id_quiz,
                    'judul_quiz' => $q->judul_quiz,
                    'sub_judul' => $q->deskripsi,
                    'mapel' => $mapelNama,
                    'guru' => $q->guru?->nama_guru ?? 'Guru Pengampu',
                    'durasi_menit' => $q->durasi_menit ?? 60,
                    'total_soal' => $soalCount,
                    'tipe_soal' => $tipeSoalLabel,
                    'badge_mapel' => $mapelNama,
                    'waktu_mulai' => $q->waktu_mulai?->toIso8601String(),
                    'waktu_selesai' => $q->waktu_selesai?->toIso8601String(),
                    'badge_status' => $jadwalInfo['badge_status'],
                    'badge_jadwal' => $jadwalInfo['badge_jadwal'],
                    'is_bisa_dikerjakan' => $jadwalInfo['can_start'],
                    'keterangan_tombol' => $jadwalInfo['tombol'],
                ];
            } else {
                $isPublished = (bool) ($hasil->status_kirim ?? false);
                $nilai = (int) $hasil->nilai_akhir;
                $ujianSelesai[] = [
                    'id_quiz' => $q->id_quiz,
                    'id_hasil' => $hasil->id_hasil,
                    'judul_quiz' => $q->judul_quiz,
                    'mapel' => $mapelNama,
                    'tanggal' => $hasil->created_at?->format('d M') ?? 'Baru saja',
                    'is_published' => $isPublished,
                    'keterangan' => $isPublished ? 'Selesai' : 'Terkumpul (Menunggu Nilai)',
                    'nilai' => $isPublished ? $nilai : null,
                    'badge_nilai' => $isPublished ? "★ {$nilai}" : 'Menunggu Nilai',
                ];
            }
        }

        $latestHasil = HasilKuisSiswa::with(['quiz.mataPelajaran'])
            ->whereHas('quiz', fn ($q) => $q->whereNull('id_sub_bab'))
            ->where('id_siswa', $siswaId)
            ->where('status_kirim', true)
            ->latest('id_hasil')
            ->first();

        $nilaiTerakhirData = null;
        if ($latestHasil && $latestHasil->quiz) {
            $nilaiAkhir = (int) $latestHasil->nilai_akhir;
            $nilaiTerakhirData = [
                'id_quiz' => $latestHasil->id_quiz,
                'mapel' => $latestHasil->quiz->mataPelajaran?->nama_mapel ?? 'Umum',
                'judul' => $latestHasil->quiz->judul_quiz,
                'tanggal' => ($latestHasil->created_at?->format('d M') ?? 'Baru saja').' • Selesai',
                'nilai' => $nilaiAkhir,
                'badge' => "{$nilaiAkhir} – ".($nilaiAkhir >= 75 ? 'Lulus' : 'Remedial'),
            ];
        }

        return $this->success([
            'banner' => [
                'judul' => 'Penilaian Semester Siswa',
                'subjudul' => 'Baca soal dengan teliti dan jangan lupa berdoa ya!',
            ],
            'tersedia_count' => count($ujianTersedia),
            'selesai_count' => count($ujianSelesai),
            'ujian_tersedia' => $ujianTersedia,
            'ujian_selesai' => $ujianSelesai,
            'nilai_terakhir' => $nilaiTerakhirData,
            'tips' => 'Kerjakan soal yang mudah dulu ya, agar waktumu cukup dan nilaimu maksimal!',
        ], 'Daftar ujian berhasil dimuat');
    }

    public function ujianPetunjuk(Request $request, $id)
    {
        $quiz = Quiz::with(['guru', 'mataPelajaran', 'soal'])->find($id);
        if (! $quiz) {
            $quiz = Quiz::whereNull('id_sub_bab')->with(['guru', 'mataPelajaran', 'soal'])->first();
        }
        if (! $quiz) {
            return $this->error('Ujian tidak ditemukan di database', 404);
        }

        if ($quiz->isJadwalBelumMulai()) {
            return $this->error(
                'Ujian belum dibuka. Jadwal dibuka pada '.$quiz->waktu_mulai->translatedFormat('d M Y, H:i').' WIB.',
                403
            );
        }

        if ($quiz->isJadwalBerakhir()) {
            return $this->error('Waktu pelaksanaan ujian sudah ditutup.', 403);
        }

        $footer = $quiz->waktu_selesai
            ? 'Batas akhir pengerjaan: '.$quiz->waktu_selesai->translatedFormat('d M Y, H:i').' WIB'
            : 'Ada kendala saat membuka soal? Beritahu guru pengawasmu';

            $hasEssay = $quiz->soal->contains(fn ($s) => $s->tipe_soal === 'essay');

            return $this->success([
                'id_quiz' => (int) $quiz->id_quiz,
                'kategori_badge' => strtoupper($quiz->tingkat_level ?? 'Ujian Online'),
                'judul_quiz' => $quiz->judul_quiz,
                'guru' => $quiz->guru?->nama_guru ?? 'Guru Pengampu',
                'waktu_mulai' => $quiz->waktu_mulai?->toIso8601String(),
                'waktu_selesai' => $quiz->waktu_selesai?->toIso8601String(),
                'ringkasan' => [
                    'waktu_menit' => $quiz->durasi_menit ?? 60,
                    'total_soal' => $quiz->soal->count(),
                    'target_kkm' => 75,
                    'koreksi' => $hasEssay ? 'PG Otomatis + Essay Manual' : 'Otomatis',
                ],
            'petunjuk_pengerjaan' => [
                ['nomor' => 1, 'warna' => 'blue', 'teks' => 'Berdoa sebelum mulai.'],
                ['nomor' => 2, 'warna' => 'orange', 'teks' => 'Pilih salah satu jawaban A, B, C, atau D.'],
                ['nomor' => 3, 'warna' => 'green', 'teks' => 'Periksa kembali lalu kumpulkan.'],
            ],
            'tips_semangat' => [
                'judul' => 'Tips Semangat Belajar',
                'pesan' => 'Tenang, teliti, dan jangan lupa berdoa ya!',
            ],
            'footer' => $footer,
        ], 'Petunjuk ujian berhasil dimuat');
    }

    private function formatJadwalTersedia(Quiz $quiz, int $soalCount): array
    {
        if ($soalCount <= 0) {
            return [
                'can_start' => false,
                'badge_status' => 'Belum Ada Soal',
                'badge_jadwal' => $quiz->waktu_mulai
                    ? $quiz->waktu_mulai->translatedFormat('d M, H:i').' WIB'
                    : 'Hari Ini',
                'tombol' => 'Belum Ada Soal',
            ];
        }

        if ($quiz->isJadwalBelumMulai()) {
            $bukaText = $quiz->waktu_mulai->translatedFormat('d M Y, H:i').' WIB';

            return [
                'can_start' => false,
                'badge_status' => 'Belum Dibuka',
                'badge_jadwal' => 'Buka '.$quiz->waktu_mulai->translatedFormat('d M, H:i').' WIB',
                'tombol' => 'Dibuka '.$bukaText,
            ];
        }

        if ($quiz->isJadwalBerakhir()) {
            return [
                'can_start' => false,
                'badge_status' => 'Ditutup',
                'badge_jadwal' => 'Tutup '.$quiz->waktu_selesai->translatedFormat('d M, H:i').' WIB',
                'tombol' => 'Waktu Ujian Berakhir',
            ];
        }

        $badgeJadwal = $quiz->waktu_selesai
            ? 'Tutup '.$quiz->waktu_selesai->translatedFormat('d M, H:i').' WIB'
            : ($quiz->waktu_mulai ? 'Dibuka '.$quiz->waktu_mulai->translatedFormat('d M, H:i') : 'Hari Ini');

        return [
            'can_start' => true,
            'badge_status' => 'Bisa Dikerjakan',
            'badge_jadwal' => $badgeJadwal,
            'tombol' => 'Mulai Ujian',
        ];
    }
}
