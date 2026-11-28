<?php

namespace App\Features\Models;

use Illuminate\Database\Eloquent\Model;

class AbsensiKunci extends Model
{
    protected $table = 'absensi_kunci';

    protected $fillable = ['tanggal', 'id_rooms', 'id_guru', 'kunci_pada'];

    public function kelas()
    {
        return $this->belongsTo(Kelas::class, 'id_rooms', 'id_rooms');
    }

    public function guru()
    {
        return $this->belongsTo(Guru::class, 'id_guru', 'id_guru');
    }
}
