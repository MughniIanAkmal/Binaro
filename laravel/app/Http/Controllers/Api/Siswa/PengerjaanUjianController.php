<?php

namespace App\Http\Controllers\Api\Siswa;

use App\Http\Controllers\Api\ApiController;
use App\Models\HasilKuisSiswa;
use App\Models\Quiz;
use App\Models\Siswa;
use App\Services\NotifikasiService;
use Illuminate\Http\Request;

class PengerjaanUjianController extends ApiController
{
    public function __construct(private readonly NotifikasiService $notifikasiService) {}

    public function ujianPlay(Request $request, $id)
    {
        $quiz = Quiz::with(['mataPelajaran', 'soal'])->find($id);
        if (! $quiz) {
            $quiz = Quiz::whereNull('id_sub_bab')->with(['mataPelajaran', 'soal'])->first();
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
        if ($quiz->soal->isEmpty()) {
            return $this->error('Guru belum menginput butir soal untuk ujian ini.', 400);
        }

        $soals = [];
        foreach ($quiz->soal as $index => $s) {
            $meta = [];
            if ($s->gambar) {
                $meta = json_decode($s->gambar, true) ?: [];
            }
            $soals[] = [
                'id_soal' => $s->id_soal,
                'nomor' => $index + 1,
                'tag' => $meta['tag'] ?? ($quiz->mataPelajaran?->nama_mapel ?? 'Soal Ujian'),
                'poin' => $s->bobot_nilai ?? 10,
                'pertanyaan' => $s->pertanyaan,
                'diagram' => $meta['diagram'] ?? null,
                'foto' => $meta['foto'] ?? null,
                'opsi_a' => $s->opsi_a,
                'opsi_b' => $s->opsi_b,
                'opsi_c' => $s->opsi_c,
                'opsi_d' => $s->opsi_d,
            ];
        }

        $durasiMenit = $quiz->durasi_menit ?? 60;
        $durasiDetik = $durasiMenit * 60;
        $sisaDetik = $durasiDetik;
        if ($quiz->waktu_selesai) {
            $sisaKeTutup = (int) now()->diffInSeconds($quiz->waktu_selesai, false);
            $sisaDetik = min($durasiDetik, max(1, $sisaKeTutup));
        }

        return $this->success([
            'id_quiz' => (int) $quiz->id_quiz,
            'judul_quiz' => $quiz->judul_quiz,
            'durasi_menit' => $durasiMenit,
            'durasi_detik' => $durasiDetik,
            'countdown_display' => sprintf('%02d:00', $durasiMenit),
            'sisa_detik' => $sisaDetik,
            'total_soal' => count($soals),
            'default_index' => 0,
            'soal' => $soals,
        ], 'Soal ujian berhasil dimuat');
    }

    public function ujianSubmit(Request $request, $id)
    {
        $quiz = Quiz::with('soal')->find($id);
        if (! $quiz) {
            $quiz = Quiz::whereNull('id_sub_bab')->with('soal')->first();
        }
        if (! $quiz) {
            return $this->error('Ujian tidak ditemukan di database', 404);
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
        $waktuMenit = $request->input('waktu_menit', 10);

        $hasil = HasilKuisSiswa::updateOrCreate(
            ['id_quiz' => (int) $quiz->id_quiz, 'id_siswa' => $idSiswa],
            [
                'jumlah_benar' => $benar,
                'jumlah_salah' => $salah,
                'nilai_akhir' => $nilai,
                'waktu_menit' => $waktuMenit,
                'status_kirim' => 0,
                'catatan_guru' => $nilai >= 75 ? 'Hasil ujian sangat baik, pertahankan!' : 'Perlu belajar lebih giat lagi.',
                'waktu_kirim' => null,
            ]
        );

        if ($hasil->wasRecentlyCreated) {
            $siswa = Siswa::find($idSiswa);
            $guru = $this->notifikasiService->guruUntukKuis((int) $quiz->id_quiz);

            if ($siswa && $guru->isNotEmpty()) {
                $this->notifikasiService->kirim(
                    $guru,
                    'ujian_dikumpulkan',
                    'Pengumpulan ujian baru',
                    "{$siswa->nama_siswa} telah mengumpulkan {$quiz->judul_quiz}. Silakan periksa hasilnya.",
                    route('rekap_ujian.index', ['quiz_id' => $quiz->id_quiz], false),
                    ['id_hasil' => $hasil->id_hasil, 'id_quiz' => $quiz->id_quiz, 'id_siswa' => $idSiswa],
                );
            }
        }

        return $this->success([
            'id_quiz' => (int) $quiz->id_quiz,
            'is_published' => false,
            'status_publikasi' => 'Menunggu Pengumuman Nilai dari Guru',
            'pesan_banner' => 'Ujian Berhasil Dikumpulkan!',
            'sub_pesan' => 'Jawabanmu telah tersimpan dengan aman. Nilai dan rincian benar/salah akan muncul setelah diumumkan oleh guru.',
            'durasi_menit' => $waktuMenit,
            'target_kkm' => 75,
        ], 'Ujian berhasil dikumpulkan! Menunggu pengumuman nilai dari guru.');
    }

    public function ujianResult(Request $request, $id)
    {
        $quiz = Quiz::with(['guru', 'mataPelajaran'])->find($id);
        if (! $quiz) {
            $quiz = Quiz::whereNull('id_sub_bab')->with(['guru', 'mataPelajaran'])->first();
        }

        $siswaId = $this->resolveSiswaId($request);
        if (! $siswaId) {
            return $this->error('User tidak terautentikasi', 401);
        }
        $siswa = Siswa::find($siswaId);

        $hasil = null;
        if ($quiz) {
            $hasil = HasilKuisSiswa::where('id_quiz', $quiz->id_quiz)
                ->where('id_siswa', $siswaId)->latest('id_hasil')->first();
        }
        if (! $hasil) {
            $hasil = HasilKuisSiswa::where('id_siswa', $siswaId)->latest('id_hasil')->first();
        }
        if (! $hasil) {
            return $this->error('Hasil ujian belum ditemukan untuk siswa ini', 404);
        }

        $isPublished = (bool) ($hasil->status_kirim ?? false);
        $waktu = $hasil->waktu_menit ?? 10;

        if (! $isPublished) {
            return $this->success([
                'id_quiz' => (int) ($quiz?->id_quiz ?? $hasil->id_quiz),
                'nama_siswa' => $siswa?->nama_siswa ?? 'Siswa',
                'is_published' => false,
                'status_publikasi' => 'Menunggu Pengumuman Nilai dari Guru',
                'pesan_banner' => 'Ujian Selesai Dikumpulkan!',
                'sub_pesan' => 'Jawabanmu telah tersimpan rapi di sistem. Nilai dan rincian benar/salah akan muncul secara otomatis segera setelah guru mengumumkan nilai ke seluruh siswa.',
                'durasi_menit' => $waktu,
                'nilai_akhir' => null,
                'jumlah_benar' => null,
                'jumlah_salah' => null,
                'is_lulus_kkm' => null,
                'label_kkm' => 'Menunggu Pengumuman',
                'status_teks' => 'Menunggu Nilai dari Guru',
                'mapel' => [
                    'nama' => $quiz?->judul_quiz ?? 'Ujian Online',
                    'guru' => $quiz?->guru?->nama_guru ?? 'Guru Pengampu',
                    'catatan_guru' => 'Nilai ujian sedang dalam proses verifikasi oleh bapak/ibu guru pengampu.',
                ],
            ], 'Ujian telah dikumpulkan, nilai menunggu pengumuman dari guru');
        }

        $nilai = (int) $hasil->nilai_akhir;
        $benar = (int) $hasil->jumlah_benar;
        $salah = (int) $hasil->jumlah_salah;

        return $this->success([
            'id_quiz' => (int) ($quiz?->id_quiz ?? $hasil->id_quiz),
            'nama_siswa' => $siswa?->nama_siswa ?? 'Siswa',
            'is_published' => true,
            'status_publikasi' => 'Nilai Resmi Diumumkan',
            'pesan_banner' => 'Nilai Ujian Telah Diumumkan!',
            'sub_pesan' => 'Berikut adalah hasil skor resmi dari bapak/ibu guru pengampu.',
            'target_kkm' => 75,
            'is_lulus_kkm' => ($nilai >= 75),
            'label_kkm' => ($nilai >= 75) ? 'LULUS KKM (Target: 75)' : 'BELUM LULUS (Target: 75)',
            'nilai_akhir' => $nilai,
            'status_teks' => $nilai >= 85 ? 'Sangat Baik & Membanggakan' : ($nilai >= 75 ? 'Lulus & Memuaskan' : 'Perlu Remedial'),
            'jumlah_benar' => $benar,
            'jumlah_salah' => $salah,
            'durasi_menit' => $waktu,
            'mapel' => [
                'nama' => $quiz?->judul_quiz ?? 'Ujian Online',
                'guru' => $quiz?->guru?->nama_guru ?? 'Guru Pengampu',
                'catatan_guru' => $hasil->catatan_guru ?? 'Tetap semangat dalam belajar!',
            ],
        ], 'Hasil ujian berhasil dimuat');
    }
}
