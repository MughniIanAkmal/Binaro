<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Quiz extends Model
{
    protected $table = 'quiz';

    protected $primaryKey = 'id_quiz';

    protected $guarded = ['id_quiz'];

    protected $casts = [
        'waktu_mulai' => 'datetime',
        'waktu_selesai' => 'datetime',
    ];

    public function isJadwalBelumMulai(): bool
    {
        return $this->waktu_mulai !== null && now()->lt($this->waktu_mulai);
    }

    public function isJadwalBerakhir(): bool
    {
        return $this->waktu_selesai !== null && now()->gt($this->waktu_selesai);
    }

    public function isDalamJadwal(): bool
    {
        return ! $this->isJadwalBelumMulai() && ! $this->isJadwalBerakhir();
    }

    /**
     * Ringkasan status jadwal pelaksanaan ujian: 'belum_dibuka' | 'dibuka' | 'ditutup' | 'fleksibel'.
     */
    public function statusJadwal(): string
    {
        if ($this->isJadwalBelumMulai()) {
            return 'belum_dibuka';
        }
        if ($this->isJadwalBerakhir()) {
            return 'ditutup';
        }
        if ($this->waktu_mulai !== null || $this->waktu_selesai !== null) {
            return 'dibuka';
        }

        return 'fleksibel';
    }

    protected static function booted()
    {
        static::saving(function ($quiz) {
            if (! $quiz->id_mapel && $quiz->id_sub_bab) {
                $subBab = SubBab::with('bab')->find($quiz->id_sub_bab);
                if ($subBab && $subBab->bab) {
                    $quiz->id_mapel = $subBab->bab->id_mapel;
                }
            }
            if (! $quiz->nama_quiz && ! empty($quiz->judul_quiz)) {
                $quiz->nama_quiz = $quiz->judul_quiz;
            }
            if (! $quiz->judul_quiz && ! empty($quiz->nama_quiz)) {
                $quiz->judul_quiz = $quiz->nama_quiz;
            }
        });
    }

    public function getJudulQuizAttribute($value)
    {
        return $value ?: ($this->attributes['nama_quiz'] ?? '');
    }

    public function setJudulQuizAttribute($value)
    {
        $this->attributes['judul_quiz'] = $value;
        $this->attributes['nama_quiz'] = $value;
    }

    public function getNamaQuizAttribute($value)
    {
        return $value ?: ($this->attributes['judul_quiz'] ?? '');
    }

    public function setNamaQuizAttribute($value)
    {
        $this->attributes['nama_quiz'] = $value;
        $this->attributes['judul_quiz'] = $value;
    }

    public function subBab()
    {
        return $this->belongsTo(SubBab::class, 'id_sub_bab', 'id_sub_bab');
    }

    public function soal()
    {
        return $this->hasMany(SoalQuiz::class, 'id_quiz', 'id_quiz')->orderBy('urutan')->orderBy('id_soal');
    }

    public function hasilSiswa()
    {
        return $this->hasMany(HasilKuisSiswa::class, 'id_quiz', 'id_quiz');
    }

    public function hasil()
    {
        return $this->hasMany(HasilKuisSiswa::class, 'id_quiz', 'id_quiz');
    }

    public function materi()
    {
        return $this->hasOne(Materi::class, 'id_quiz', 'id_quiz');
    }

    public function mataPelajaran()
    {
        return $this->belongsTo(MataPelajaran::class, 'id_mapel', 'id_mapel');
    }

    public function guru()
    {
        return $this->belongsTo(Guru::class, 'id_guru', 'id_guru');
    }

    public function targetSiswa()
    {
        return $this->belongsToMany(Siswa::class, 'quiz_target_siswa', 'id_quiz', 'id_siswa')->withTimestamps();
    }
}
