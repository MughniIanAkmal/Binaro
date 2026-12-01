<?php

namespace App\Http\Controllers\Guru;

use App\Models\HasilKuisSiswa;
use App\Models\Notifikasi;
use App\Models\Siswa;
use App\Services\NotifikasiService;
use Illuminate\Http\Request;

class RilisNilaiUjianController extends DasarUjianGuruController
{
    public function __construct(private readonly NotifikasiService $notifikasiService) {}

    /**
     * Rilis / Tampilkan nilai ujian ke seluruh siswa yang sudah mengerjakan
     */
    public function rilisNilaiSemua(Request $request, $id)
    {
        $guru = $this->authenticatedGuru();
        $quiz = $this->ownedQuiz($id);

        $hasils = HasilKuisSiswa::with('siswa')->where('id_quiz', $id)->get();
        if ($hasils->isEmpty()) {
            return back()->with('error', 'Belum ada siswa yang mengerjakan ujian ini.');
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
                'id_guru' => $guru->id_guru,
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
                url('/api/siswa/ujian/'.$id.'/result'),
                ['id_hasil' => $h->id_hasil, 'id_quiz' => (int) $id],
            );

            $terkirim++;
        }

        $pesan = "Berhasil merilis & menampilkan nilai ujian ke {$terkirim} siswa.";
        if ($belumDinilai > 0) {
            $pesan .= " {$belumDinilai} siswa menunggu penilaian essay.";
        }

        return back()->with($belumDinilai > 0 ? 'warning' : 'success', $pesan);
    }

    /**
     * Toggle status tampilkan/sembunyikan nilai per siswa
     */
    public function toggleRilisNilai(Request $request, $idHasil)
    {
        $guru = $this->authenticatedGuru();
        $hasil = HasilKuisSiswa::with('quiz')->findOrFail($idHasil);

        if ($hasil->quiz && $hasil->quiz->id_guru != $guru->id_guru) {
            abort(403, 'Akses ditolak.');
        }
        if ($this->essayBelumDinilai($hasil)) {
            return back()->with('error', 'Nilai belum dapat dirilis karena masih ada jawaban essay yang belum dinilai.');
        }

        $newStatus = ! $hasil->status_kirim;
        $hasil->update([
            'status_kirim' => $newStatus,
            'waktu_kirim' => $newStatus ? now() : null,
        ]);

        if ($newStatus) {
            $pesan = "Hasil Ujian [{$hasil->quiz?->judul_quiz}]: Nilai akhir Anda adalah ".number_format($hasil->nilai_akhir, 0).'. ';
            if ($hasil->catatan_guru) {
                $pesan .= "Catatan: {$hasil->catatan_guru}";
            }

            Notifikasi::create([
                'id_guru' => $guru->id_guru,
                'id_siswa' => $hasil->id_siswa,
                'id_pr' => null,
                'pesan' => trim($pesan),
                'status_baca' => false,
            ]);

            $siswa = Siswa::findOrFail($hasil->id_siswa);
            $this->notifikasiService->kirim(
                $siswa,
                'nilai_ujian_dirilis',
                'Nilai ujian telah dirilis',
                trim($pesan),
                url('/api/siswa/ujian/'.$hasil->quiz->id_quiz.'/result'),
                ['id_hasil' => $hasil->id_hasil, 'id_quiz' => $hasil->quiz->id_quiz],
            );
        }

        $statusMsg = $newStatus ? 'berhasil ditampilkan ke siswa' : 'berhasil disembunyikan (siswa kembali menunggu nilai)';

        return back()->with('success', "Nilai siswa {$statusMsg}.");
    }

    private function essayBelumDinilai(HasilKuisSiswa $hasil): bool
    {
        return $hasil->jawabanSoal()
            ->whereNull('nilai_diperoleh')
            ->whereHas('soal', fn ($query) => $query->where('tipe_soal', 'essay'))
            ->exists();
    }
}
