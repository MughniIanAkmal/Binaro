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

    /** Revisi 2: kelas yang di-lock admin untuk guru yang login (null = belum di-lock). */
    protected function lockedKelas(): ?Kelas
    {
        $guru = $this->authenticatedGuru();
        $lockedId = $guru->lockedKelasId();

        return $lockedId ? Kelas::find($lockedId) : null;
    }

    /** Daftar kelas untuk form ujian: 1 kelas saja kalau guru sudah di-lock. */
    protected function kelasListUntukUjian(): Collection
    {
        $locked = $this->lockedKelas();
        $query = Kelas::with(['siswas' => function ($q) {
            $q->orderBy('nama_siswa');
        }])->orderBy('paralel');

        if ($locked) {
            $query->where('id_kelas', $locked->id_kelas);
        }

        return $query->get();
    }

    /** Daftar siswa untuk form ujian: hanya siswa kelas yang di-lock. */
    protected function siswaUntukUjian(): Collection
    {
        $locked = $this->lockedKelas();
        $query = Siswa::with('kelas')->orderBy('nama_siswa');

        if ($locked) {
            $query->where('id_kelas', $locked->id_kelas);
        }

        return $query->get();
    }

    /**
     * Revisi 4: saring target siswa ke kelas yang di-lock. Kalau guru belum
     * di-lock, kembalikan apa adanya. ID dari kelas lain dibuang diam-diam
     * di sini, dan store()/update() menolak kalau hasilnya kosong.
     */
    protected function saringTargetSiswa(array $ids): array
    {
        $ids = array_values(array_unique(array_map('intval', $ids)));
        $locked = $this->lockedKelas();
        if (! $locked || empty($ids)) {
            return $ids;
        }

        return Siswa::whereIn('id_siswa', $ids)
            ->where('id_kelas', $locked->id_kelas)
            ->pluck('id_siswa')->map(fn ($id) => (int) $id)->all();
    }
}
