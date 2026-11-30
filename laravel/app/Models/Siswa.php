<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class Siswa extends Authenticatable
{
    use HasApiTokens, Notifiable;

    protected $table = 'siswa';

    protected $primaryKey = 'id_siswa';

    public $timestamps = true;

    protected $hidden = ['password'];

    protected $fillable = [
        'id_kelas',
        'nisn',
        'nama_siswa',
        'nama',
        'nis',
        'nomor_hp',
        'email',
        'alamat',
        'jenis_kelamin',
        'username',
        'password',
        'foto_profil',
    ];

    protected $appends = ['nama_siswa', 'nama', 'nis', 'nisn', 'nama_kelas'];

    public function barcode()
    {
        return $this->hasOne(Barcode::class, 'id_siswa', 'id_siswa');
    }

    public function absens()
    {
        return $this->hasMany(Absen::class, 'id_siswa', 'id_siswa');
    }

    public function kelas()
    {
        return $this->belongsTo(Kelas::class, 'id_kelas', 'id_kelas');
    }

    public function mataPelajaran()
    {
        return $this->hasMany(MataPelajaran::class, 'id_kelas', 'id_kelas');
    }

    public function notifikasis()
    {
        return $this->hasMany(Notifikasi::class, 'id_siswa', 'id_siswa');
    }

    public function getNamaSiswaAttribute()
    {
        return $this->attributes['nama_siswa'] ?? null;
    }

    public function getNamaAttribute()
    {
        return $this->attributes['nama_siswa'] ?? null;
    }

    public function setNamaAttribute($value)
    {
        $this->attributes['nama_siswa'] = $value;
    }

    public function getNisnAccessorAttribute()
    {
        return $this->attributes['nisn'] ?? null;
    }

    public function getNisnAttribute()
    {
        return $this->attributes['nisn'] ?? null;
    }

    public function getNisAttribute()
    {
        return $this->attributes['nisn'] ?? null;
    }

    public function setNisAttribute($value)
    {
        $this->attributes['nisn'] = $value;
    }

    public function getNamaKelasAttribute()
    {
        return $this->kelas?->paralel ?? $this->kelas?->nama_kelas ?? '-';
    }
}
