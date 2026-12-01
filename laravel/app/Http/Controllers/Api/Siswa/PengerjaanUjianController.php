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

class PengerjaanUjianController extends ApiController
{
    public function __construct(
        private readonly NotifikasiService $notifikasiService,
        private readonly SimpanJawabanQuizService $simpanJawabanService
    ) {}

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
            $meta = $this->metadataGambar($s->gambar);
            $soals[] = [
                'id_soal' => $s->id_soal,
                'nomor' => $index + 1,
                'tag' => $meta['tag'] ?? ($quiz->mataPelajaran?->nama_mapel ?? 'Soal Ujian'),
                'poin' => $s->bobot_nilai ?? 10,
                'tipe_soal' => $s->tipe_soal ?: 'pilihan_ganda',
                'pertanyaan' => $s->pertanyaan,
                'gambar' => $this->urlGambar($s->gambar),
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
            'total_poin' => (int) $quiz->soal->sum(fn ($soal) => $soal->bobot_nilai ?: 10),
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

        $waktuMenit = (int) $request->input('waktu_menit', 10);
        [$hasil, $ringkasan] = $this->simpanJawabanService->simpan(
            $quiz,
            $idSiswa,
            $jawaban,
            $waktuMenit,
            false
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
            'sub_pesan' => $ringkasan['essay_belum_dinilai']
                ? 'Jawaban tersimpan. Nilai akhir menunggu penilaian essay oleh guru dan pengumuman nilai.'
                : 'Jawabanmu telah tersimpan dengan aman. Nilai akan muncul setelah diumumkan oleh guru.',
            'durasi_menit' => $waktuMenit,
            'essay_belum_dinilai' => $ringkasan['essay_belum_dinilai'],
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
        $essayBelumDinilai = $hasil->jawabanSoal()
            ->whereNull('nilai_diperoleh')
            ->whereHas('soal', fn ($query) => $query->where('tipe_soal', 'essay'))
            ->exists();
        $waktu = $hasil->waktu_menit ?? 10;

        if (! $isPublished || $essayBelumDinilai) {
            return $this->success([
                'id_quiz' => (int) ($quiz?->id_quiz ?? $hasil->id_quiz),
                'nama_siswa' => $siswa?->nama_siswa ?? 'Siswa',
                'is_published' => false,
                'status_publikasi' => $essayBelumDinilai ? 'Menunggu Penilaian Essay' : 'Menunggu Pengumuman Nilai dari Guru',
                'pesan_banner' => 'Ujian Selesai Dikumpulkan!',
                'sub_pesan' => $essayBelumDinilai
                    ? 'Jawabanmu sudah tersimpan. Nilai akhir akan tersedia setelah guru selesai menilai semua jawaban essay dan merilis nilai.'
                    : 'Jawabanmu telah tersimpan rapi di sistem. Nilai dan rincian benar/salah akan muncul setelah guru mengumumkan nilai.',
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
