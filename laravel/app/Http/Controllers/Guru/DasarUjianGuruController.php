<?php

namespace App\Http\Controllers\Guru;

use App\Http\Controllers\Controller;
use App\Models\Guru;
use App\Models\Kelas;
use App\Models\Quiz;
use App\Models\Siswa;
use Illuminate\Support\Collection;

class DasarUjianGuruController extends Controller
{
    protected function authenticatedGuru(): Guru
    {
        return Guru::findOrFail(session('user_id'));
    }

    /**
     * Menyamakan istilah tingkat kesulitan soal dengan pilihan yang valid;
     * nilai di luar daftar digantikan oleh nilai fallback.
     */
    protected function normalisasiKesulitan(?string $nilai, ?string $fallback): string
    {
        $kesulitan = strtolower((string) $nilai);
        if (! in_array($kesulitan, ['mudah', 'sedang', 'susah', 'sulit'], true)) {
            $kesulitan = strtolower((string) $fallback);
        }

        if ($kesulitan === 'susah') {
            return 'sulit';
        }

        return in_array($kesulitan, ['mudah', 'sedang', 'sulit'], true) ? $kesulitan : 'sedang';
    }

    protected function ownedQuiz($id, array $relations = []): Quiz
    {
        return Quiz::where('id_guru', $this->authenticatedGuru()->id_guru)
            ->with($relations)
            ->findOrFail($id);
    }

    /**
     * Pesan error jika sudah ada ujian (bukan kuis materi) dengan judul
     * atau deskripsi yang serupa; null jika aman disimpan.
     */
    protected function pesanDuplikasiQuiz(string $judul, string $deskripsi, ?int $kecualiId = null): ?string
    {
        $duplicateQuiz = Quiz::whereNull('id_sub_bab')
            ->when($kecualiId !== null, fn ($q) => $q->where('id_quiz', '!=', $kecualiId))
            ->where(function ($q) use ($judul, $deskripsi) {
                $q->whereRaw('LOWER(TRIM(judul_quiz)) = ?', [mb_strtolower($judul)])
                    ->orWhereRaw('LOWER(TRIM(nama_quiz)) = ?', [mb_strtolower($judul)]);

                if ($deskripsi !== '') {
                    $q->orWhereRaw('LOWER(TRIM(deskripsi)) = ?', [mb_strtolower($deskripsi)]);
                }
            })
            ->first();

        if (! $duplicateQuiz) {
            return null;
        }

        $isDeskripsiSama = $deskripsi !== '' && mb_strtolower(trim((string) $duplicateQuiz->deskripsi)) === mb_strtolower($deskripsi);
        $judulLain = mb_strtolower(trim((string) $duplicateQuiz->judul_quiz)) !== mb_strtolower($judul)
            && mb_strtolower(trim((string) $duplicateQuiz->nama_quiz)) !== mb_strtolower($judul);

        if ($isDeskripsiSama && $judulLain) {
            return 'Ujian online dengan deskripsi yang serupa sudah ada pada ujian ('.$duplicateQuiz->judul_quiz.'). Silakan gunakan deskripsi yang berbeda.';
        }

        if ($isDeskripsiSama) {
            return 'Ujian online dengan judul dan deskripsi yang serupa sudah ada ('.$duplicateQuiz->judul_quiz.'). Silakan gunakan yang lain.';
        }

        return 'Ujian online dengan judul yang serupa sudah ada ('.$duplicateQuiz->judul_quiz.'). Silakan gunakan judul ujian lain.';
    }

    protected function mapelAmpuanIds(): Collection
    {
        return $this->authenticatedGuru()->taughtMapelIds();
    }

    /** Kelas yang diampu guru login (kosong = belum dibatasi admin). */
    protected function kelasAmpuan(): Collection
    {
        $ids = $this->authenticatedGuru()->kelasAmpuanIds();

        if ($ids->isEmpty()) {
            return collect();
        }

        return Kelas::whereIn('id_kelas', $ids)->orderBy('paralel')->get();
    }

    /** Daftar kelas untuk form ujian: hanya kelas yang diampu guru. */
    protected function kelasListUntukUjian(): Collection
    {
        $ids = $this->authenticatedGuru()->kelasAmpuanIds();
        $query = Kelas::with(['siswas' => function ($q) {
            $q->orderBy('nama_siswa');
        }])->orderBy('paralel');

        if ($ids->isNotEmpty()) {
            $query->whereIn('id_kelas', $ids);
        }

        return $query->get();
    }

    /** Daftar siswa untuk form ujian: hanya siswa dari kelas yang diampu. */
    protected function siswaUntukUjian(): Collection
    {
        $ids = $this->authenticatedGuru()->kelasAmpuanIds();
        $query = Siswa::with('kelas')->orderBy('nama_siswa');

        if ($ids->isNotEmpty()) {
            $query->whereIn('id_kelas', $ids);
        }

        return $query->get();
    }

    /**
     * Revisi 4: saring target siswa ke kelas yang diampu guru. Kalau admin
     * belum mengatur kelas, kembalikan apa adanya. ID dari kelas lain dibuang
     * diam-diam di sini, dan store()/update() menolak kalau hasilnya kosong.
     */
    protected function saringTargetSiswa(array $ids): array
    {
        $ids = array_values(array_unique(array_map('intval', $ids)));
        $kelasIds = $this->authenticatedGuru()->kelasAmpuanIds();
        if ($kelasIds->isEmpty() || empty($ids)) {
            return $ids;
        }

        return Siswa::whereIn('id_siswa', $ids)
            ->whereIn('id_kelas', $kelasIds)
            ->pluck('id_siswa')->map(fn ($id) => (int) $id)->all();
    }
}
