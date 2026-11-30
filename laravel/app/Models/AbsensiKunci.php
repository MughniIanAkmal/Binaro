<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AbsensiKunci extends Model
{
    protected $table = 'absensi_kunci';

    protected $fillable = ['tanggal', 'id_kelas', 'id_guru', 'kunci_pada'];

    public function kelas()
    {
        return $this->belongsTo(Kelas::class, 'id_kelas', 'id_kelas');
    }

    public function guru()
    {
        return $this->belongsTo(Guru::class, 'id_guru', 'id_guru');
    }
}
