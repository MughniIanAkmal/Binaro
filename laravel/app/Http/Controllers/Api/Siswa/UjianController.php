<?php

namespace App\Http\Controllers\Api\Siswa;

use App\Http\Controllers\Api\ApiController;
use App\Models\HasilKuisSiswa;
use App\Models\Quiz;
use Illuminate\Http\Request;

class UjianController extends ApiController
{
    public function ujianIndex(Request $request)
    {
        $siswaId = $this->resolveSiswaId($request);
        if (! $siswaId) {
            return $this->error('User tidak terautentikasi', 401);
        }

        $allQuizzes = Quiz::whereNull('id_sub_bab')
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

            if (! $hasil) {
                $ujianTersedia[] = [
                    'id_quiz' => $q->id_quiz,
                    'judul_quiz' => $q->judul_quiz,
                    'sub_judul' => $q->deskripsi,
                    'mapel' => $mapelNama,
                    'guru' => $q->guru?->nama_guru ?? 'Guru Pengampu',
                    'durasi_menit' => $q->durasi_menit ?? 60,
                    'total_soal' => $soalCount,
                    'tipe_soal' => 'Pilihan Ganda',
                    'badge_mapel' => $mapelNama,
                    'badge_status' => $soalCount > 0 ? 'Bisa Dikerjakan' : 'Belum Ada Soal',
                    'badge_jadwal' => 'Hari Ini',
                    'is_bisa_dikerjakan' => ($soalCount > 0),
                    'keterangan_tombol' => $soalCount > 0 ? 'Mulai Ujian' : 'Belum Ada Soal',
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
                'tanggal' => $latestHasil->created_at?->format('d M') ?? ''.' • Selesai',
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

        return $this->success([
            'id_quiz' => (int) $quiz->id_quiz,
            'kategori_badge' => strtoupper($quiz->tingkat_level ?? 'Ujian Online'),
            'judul_quiz' => $quiz->judul_quiz,
            'guru' => $quiz->guru?->nama_guru ?? 'Guru Pengampu',
            'ringkasan' => [
                'waktu_menit' => $quiz->durasi_menit ?? 60,
                'total_soal' => $quiz->soal->count(),
                'target_kkm' => 75,
                'koreksi' => 'Otomatis',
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
            'footer' => 'Ada kendala saat membuka soal? Beritahu guru pengawasmu',
        ], 'Petunjuk ujian berhasil dimuat');
    }
}
