<?php

namespace App\Services;

use App\Models\Admin;
use App\Models\Guru;
use App\Models\Quiz;
use App\Models\Siswa;
use App\Notifications\NotifikasiBinaro;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Notification;

class NotifikasiService
{
    private const MODEL_PERAN = [
        'admin' => Admin::class,
        'guru' => Guru::class,
        'siswa' => Siswa::class,
    ];

    public function penerima(string $peran, int $id): ?Model
    {
        $model = self::MODEL_PERAN[$peran] ?? null;

        return $model ? $model::query()->find($id) : null;
    }

    public function kirim(
        Model|Collection $penerima,
        string $jenis,
        string $judul,
        string $pesan,
        string $url,
        array $metadata = [],
    ): void {
        $penerima = $penerima instanceof Collection ? $penerima->filter() : collect([$penerima]);

        if ($penerima->isEmpty()) {
            return;
        }

        Notification::send($penerima, new NotifikasiBinaro($jenis, $judul, $pesan, $url, $metadata));
    }

    public function adminLain(?int $adminId): Collection
    {
        return Admin::query()
            ->when($adminId, fn ($query) => $query->where('id_admin', '!=', $adminId))
            ->get();
    }

    /**
     * Semua guru yang ada di sekolah. Dipakai saat perubahan berlaku
     * global (mis. pengaturan jam absensi) sehingga tidak spesifik ke
     * satu kelas/mapel.
     */
    public function semuaGuru(): Collection
    {
        return Guru::query()->get();
    }

    public function guruUntukKelas(int $idRooms, ?int $kecualiGuruId = null): Collection
    {
        return Guru::query()
            ->where(function ($query) use ($idRooms) {
                $query->where('id_kelas', $idRooms)
                    ->orWhereHas('jadwalMataPelajaran', fn ($jadwal) => $jadwal->where('id_kelas', $idRooms));
            })
            ->when($kecualiGuruId, fn ($query) => $query->where('id_guru', '!=', $kecualiGuruId))
            ->distinct()
            ->get();
    }

    public function guruUntukKuis(int $idQuiz): Collection
    {
        $quiz = Quiz::query()->find($idQuiz);
        if (! $quiz) {
            return collect();
        }

        if ($quiz->id_guru) {
            return Guru::query()->whereKey($quiz->id_guru)->get();
        }

        $idMapel = $quiz->id_mapel
            ?? $quiz->subBab?->bab?->id_mapel
            ?? null;

        if (! $idMapel) {
            return collect();
        }

        return Guru::query()
            ->whereHas('jadwalMataPelajaran', fn ($query) => $query->where('id_mapel', $idMapel))
            ->distinct()
            ->get();
    }

    public function sudahDikirim(Model $penerima, string $jenis, array $metadata): bool
    {
        $query = $penerima->notifications()->where('data->jenis', $jenis);

        foreach ($metadata as $kunci => $nilai) {
            $query->where('data->metadata->'.$kunci, $nilai);
        }

        return $query->exists();
    }
}
