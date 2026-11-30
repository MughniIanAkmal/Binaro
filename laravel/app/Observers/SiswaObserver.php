<?php

namespace App\Observers;

use App\Models\Barcode;
use App\Models\Siswa;
use Illuminate\Support\Str;

class SiswaObserver
{
    /** Generates a unique barcode record for every newly created student. */
    public function created(Siswa $siswa): void
    {
        if (Barcode::where('id_siswa', $siswa->id_siswa)->exists()) {
            return;
        }

        $data = [
            'id_siswa' => $siswa->id_siswa,
            'kode_barcode' => 'BIN-'.$siswa->nisn.'-'.Str::upper(Str::random(6)),
        ];

        Barcode::create($data);
    }
}
