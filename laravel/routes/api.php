<?php

use App\Http\Controllers\Api\AdminApiController;
use App\Http\Controllers\Api\AutentikasiApiController;
use App\Http\Controllers\Api\Guru\AbsensiController as GuruAbsensiController;
use App\Http\Controllers\Api\Guru\ProfilController as GuruProfileController;
use App\Http\Controllers\Api\Guru\SiswaController as GuruSiswaController;
use App\Http\Controllers\Api\Siswa\AbsensiController;
use App\Http\Controllers\Api\Siswa\BabController;
use App\Http\Controllers\Api\Siswa\DashboardController;
use App\Http\Controllers\Api\Siswa\JadwalController;
use App\Http\Controllers\Api\Siswa\MataPelajaranController;
use App\Http\Controllers\Api\Siswa\MateriController;
use App\Http\Controllers\Api\Siswa\NotifikasiController;
use App\Http\Controllers\Api\Siswa\ProfilController;
use App\Http\Controllers\Api\Siswa\KuisController;
use App\Http\Controllers\Api\Siswa\SubBabController;
use App\Http\Controllers\Api\Siswa\PengerjaanUjianController;
use App\Http\Controllers\Api\Siswa\UjianController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
*/

// Public Authentication
Route::post('/login', [AutentikasiApiController::class, 'login']);
Route::post('/logout', [AutentikasiApiController::class, 'logout']);

// Authenticated Routes (Sanctum + Role-Based Access Control)
Route::middleware('auth:sanctum')->group(function () {
    // Siswa API (Authenticated & Role: siswa)
    Route::middleware('api.role:siswa')->prefix('siswa')->group(function () {
        Route::get('/dashboard', [DashboardController::class, 'dashboard']);
        Route::get('/profile', [ProfilController::class, 'profile']);
        Route::post('/profile', [ProfilController::class, 'updateProfile']);
        Route::post('/update-password', [ProfilController::class, 'updatePassword']);
        Route::post('/foto-profil', [ProfilController::class, 'uploadFotoProfil']);
        Route::post('/foto-profil/hapus', [ProfilController::class, 'hapusFotoProfil']);

        Route::get('/mapel', [MataPelajaranController::class, 'mapelList']);
        Route::get('/jadwal', [JadwalController::class, 'jadwalList']);
        Route::get('/mapel/{id}/bab', [BabController::class, 'babList']);
        Route::get('/bab/{id}/sub-bab', [SubBabController::class, 'subBabList']);
        Route::get('/sub-bab/{id}/materi', [MateriController::class, 'materiList']);
        Route::get('/materi/{id}', [MateriController::class, 'materiDetail']);
        Route::get('/quiz/{id?}', [KuisController::class, 'quizDetail']);
        Route::post('/quiz/{id}/submit', [KuisController::class, 'quizSubmit']);
        Route::get('/quiz/{id}/result', [KuisController::class, 'quizResult']);

        Route::get('/ujian', [UjianController::class, 'ujianIndex']);
        Route::get('/ujian/{id}/petunjuk', [UjianController::class, 'ujianPetunjuk']);
        Route::get('/ujian/{id}/play', [PengerjaanUjianController::class, 'ujianPlay']);
        Route::post('/ujian/{id}/submit', [PengerjaanUjianController::class, 'ujianSubmit']);
        Route::get('/ujian/{id}/result', [PengerjaanUjianController::class, 'ujianResult']);

        Route::get('/notifikasi', [NotifikasiController::class, 'notifikasiList']);
        Route::post('/notifikasi/baca', [NotifikasiController::class, 'notifikasiBaca']);

        Route::get('/absensi-hari-ini', [AbsensiController::class, 'todayAttendance']);
        Route::post('/absensi-scan', [AbsensiController::class, 'selfScan']);
    });

    // Guru API (Authenticated & Role: guru)
    Route::middleware('api.role:guru')->prefix('guru')->group(function () {
        Route::get('/profile', [GuruProfileController::class, 'profile']);
        Route::post('/profile', [GuruProfileController::class, 'updateProfile']);
        Route::get('/siswa', [GuruSiswaController::class, 'listSiswa']);
        Route::post('/absensi/scan-qr', [GuruAbsensiController::class, 'scanQr']);
        Route::post('/absen-massal', [GuruAbsensiController::class, 'massAttendance']);
    });

    // Admin API (Authenticated & Role: admin)
    Route::middleware('api.role:admin')->prefix('admin')->group(function () {
        Route::get('/absensi/rekap', [AdminApiController::class, 'rekapAbsensi']);
        Route::get('/qr/regenerate/{siswa_id}', [AdminApiController::class, 'regenerateQr']);
    });
});
