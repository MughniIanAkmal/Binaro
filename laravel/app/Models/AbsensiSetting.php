<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Fluent;

class AbsensiSetting extends Model
{
    protected $table = 'pengaturan_absensi';

    protected $fillable = ['kunci', 'nilai'];

    public static function get(string $kunci, ?string $default = null): ?string
    {
        $row = static::where('kunci', $kunci)->first();

        return $row?->nilai ?? $default;
    }

    public static function set(string $kunci, string $nilai): void
    {
        static::updateOrCreate(['kunci' => $kunci], ['nilai' => $nilai]);
    }

    public static function getSettings(): Fluent
    {
        return new Fluent([
            'batas_awal' => static::get('batas_awal', '07:00'),
            'batas_tepat' => static::get('batas_tepat', '08:00'),
            'batas_tutup' => static::get('batas_tutup', '12:00'),
        ]);
    }
}
