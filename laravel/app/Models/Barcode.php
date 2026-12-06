<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class Barcode extends Model
{
    protected $table = 'barcode';

    protected $primaryKey = 'id_barcode';

    public $timestamps = true;

    protected $fillable = ['id_siswa', 'kode_barcode'];

    protected $casts = [
        'created_at' => 'datetime',
    ];

    /**
     * Kode QR/barcode standar aplikasi: SK1-{NISN}-{6 karakter acak},
     * sama dengan format yang dibuat SiswaObserver saat siswa baru dibuat.
     * NISN opsional supaya pemanggil lama tetap berjalan.
     */
    public static function buatKodeUnik(?string $nisn = null): string
    {
        do {
            $kode = 'SK1-'.($nisn ? $nisn.'-' : '').strtoupper(Str::random(6));
        } while (static::where('kode_barcode', $kode)->exists());

        return $kode;
    }

    public function siswa()
    {
        return $this->belongsTo(Siswa::class, 'id_siswa', 'id_siswa');
    }

    public function getKodeAttribute()
    {
        return $this->kode_barcode;
    }

    public function setKodeAttribute($value)
    {
        $this->attributes['kode_barcode'] = $value;
    }
}
