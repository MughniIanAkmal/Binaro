<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Collection;
use Laravel\Sanctum\HasApiTokens;

class Guru extends Authenticatable
{
    use HasApiTokens, Notifiable;

    protected $table = 'guru';

    protected $primaryKey = 'id_guru';

    public $timestamps = true;

    protected $hidden = ['password'];

    protected $fillable = [
        'nip',
        'nama_guru',
        'nomor_hp',
        'email',
        'alamat',
        'jenis_kelamin',
        'username',
        'password',
        // Kelas utama guru (kelas pertama yang dipilih admin, nullable).
        // Daftar lengkap kelas ampu ada di pivot guru_kelas -> kelasAmpuan().
        'id_kelas',
    ];

    protected $appends = ['nama'];

    public function getNamaAttribute()
    {
        return $this->attributes['nama_guru'] ?? null;
    }

    public function setNamaAttribute($value)
    {
        $this->attributes['nama_guru'] = $value;
    }

    /** Kelas utama guru (kolom lama). Untuk semua kelas ampu pakai kelasAmpuan(). */
    public function kelas()
    {
        return $this->belongsTo(Kelas::class, 'id_kelas', 'id_kelas');
    }

    /** Mapel yang diizinkan admin untuk guru ini (pivot guru_mata_pelajaran). */
    public function mapel()
    {
        // Tanpa withTimestamps(): tidak ada kode yang membaca pivot
        // created_at/updated_at, dan tabel guru_mata_pelajaran di database lama
        // bisa saja sudah ada tanpa kedua kolom itu (migrasi hanya
        // membuat tabel kalau belum ada) — withTimestamps() bikin query
        // ikut select kedua kolom itu dan halaman daftar guru jadi 500.
        return $this->belongsToMany(MataPelajaran::class, 'guru_mata_pelajaran', 'id_guru', 'id_mapel');
    }

    /** Kelas yang diampu guru (bisa lebih dari satu, diatur admin lewat pivot guru_kelas). */
    public function kelasAmpuan()
    {
        // Tanpa withTimestamps(): sama seperti relasi mapel(), kolom timestamps
        // di pivot boleh kosong dan tidak ada kode yang membacanya.
        return $this->belongsToMany(Kelas::class, 'guru_kelas', 'id_guru', 'id_kelas');
    }

    /**
     * ID kelas yang boleh diakses guru ini.
     * Pivot guru_kelas dipakai lebih dulu; kalau belum diisi, fallback ke
     * kolom lama guru.id_kelas supaya data lama tetap jalan.
     */
    public function kelasAmpuanIds(): Collection
    {
        $ids = $this->kelasAmpuan()->pluck('kelas.id_kelas')->map(fn ($id) => (int) $id);

        if ($ids->isNotEmpty()) {
            return $ids->values();
        }

        return $this->id_kelas ? collect([(int) $this->id_kelas]) : collect();
    }

    /** Kelas utama (pertama). null = belum di-lock admin. */
    public function lockedKelasId(): ?int
    {
        return $this->kelasAmpuanIds()->first();
    }

    public function isLockedToKelas(?int $idRooms): bool
    {
        if ($idRooms === null) {
            return false;
        }

        return $this->kelasAmpuanIds()->contains((int) $idRooms);
    }

    /**
     * Mapel yang boleh diajar guru ini.
     * Kalau admin sudah mengisi pivot guru_mata_pelajaran, pivot itu yang berlaku.
     * Kalau belum pernah diisi, fallback ke mapel dari jadwal mengajar
     * (perilaku lama) supaya guru lama tidak tiba-tiba kehilangan akses.
     */
    public function taughtMapelIds(): Collection
    {
        $pivotIds = $this->mapel()->pluck('mata_pelajaran.id_mapel')->map(fn ($id) => (int) $id);

        if ($pivotIds->isNotEmpty()) {
            return $pivotIds->values();
        }

        return JadwalMataPelajaran::where('id_guru', $this->id_guru)
            ->distinct()->pluck('id_mapel')->map(fn ($id) => (int) $id)->values();
    }

    public function canTeachMapel(?int $idMapel): bool
    {
        if ($idMapel === null) {
            return false;
        }

        return $this->taughtMapelIds()->contains($idMapel);
    }

    /** true kalau admin sudah pernah mengisi pivot guru_mata_pelajaran untuk guru ini. */
    public function isMapelCustomized(): bool
    {
        return $this->mapel()->exists();
    }

    public function jadwal()
    {
        return $this->hasMany(JadwalMataPelajaran::class, 'id_guru', 'id_guru');
    }

    public function jadwalMataPelajaran()
    {
        return $this->hasMany(JadwalMataPelajaran::class, 'id_guru', 'id_guru');
    }

    public function absens()
    {
        return $this->hasMany(Absen::class, 'id_guru', 'id_guru');
    }

    public function pr()
    {
        return $this->hasMany(Pr::class, 'id_guru', 'id_guru');
    }

    public function quiz()
    {
        return $this->hasMany(Quiz::class, 'id_guru', 'id_guru');
    }
}
