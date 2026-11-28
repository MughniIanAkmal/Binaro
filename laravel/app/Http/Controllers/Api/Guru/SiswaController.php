<?php

namespace App\Http\Controllers\Api\Guru;

use App\Http\Controllers\Api\ApiController;
use App\Models\Guru;
use App\Models\Siswa;
use Illuminate\Http\Request;

class SiswaController extends ApiController
{
    public function listSiswa(Request $request)
    {
        if (! $this->authGuruId($request)) {
            return $this->error('User tidak terautentikasi', 401);
        }
        $siswa = Siswa::with(['kelas', 'barcode'])->get();

        return $this->success($siswa, 'Data siswa berhasil dimuat');
    }
}
