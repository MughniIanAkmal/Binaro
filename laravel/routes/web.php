<?php

use App\Http\Controllers\AbsensiController;
use App\Http\Controllers\Admin\AdminController;
use App\Http\Controllers\Admin\BarcodeSiswaController;
use App\Http\Controllers\Admin\QrAbsensiController;
use App\Http\Controllers\Admin\SemesterController;
use App\Http\Controllers\Auth\AutentikasiController;
use App\Http\Controllers\Guru\DashboardGuruController;
use App\Http\Controllers\Guru\DataGuruController;
use App\Http\Controllers\Guru\JelajahMateriController;
use App\Http\Controllers\Guru\KelolaPrController;
use App\Http\Controllers\Guru\KelolaUjianController;
use App\Http\Controllers\Guru\KirimNotifikasiPrController;
use App\Http\Controllers\Guru\MateriGuruController;
use App\Http\Controllers\Guru\NotifikasiPrController;
use App\Http\Controllers\Guru\PindaiAbsensiController;
use App\Http\Controllers\Guru\RekapAbsensiController;
use App\Http\Controllers\Guru\RilisNilaiUjianController;
use App\Http\Controllers\Guru\SoalUjianController;
use App\Http\Controllers\Guru\UjianGuruController;
use App\Http\Controllers\JadwalController;
use App\Http\Controllers\KuisController;
use App\Http\Controllers\MataPelajaranController;
use App\Http\Controllers\NotifikasiController;
use App\Http\Controllers\RekapKuisController;
use App\Http\Controllers\Siswa\EvaluasiSiswaController;
use App\Http\Controllers\Siswa\NotifikasiPrSiswaController;
use App\Http\Controllers\Siswa\PembelajaranSiswaController;
use App\Http\Controllers\Siswa\SiswaController;
use App\Http\Middleware\EnsureAuthenticated;
use App\Http\Middleware\EnsureRole;
use Illuminate\Support\Facades\Route;

Route::get('/login', [AutentikasiController::class, 'showLogin'])->name('login');
Route::post('/login', [AutentikasiController::class, 'login'])->name('login.post');
Route::post('/logout', [AutentikasiController::class, 'logout'])->name('logout');

Route::get('/beranda', function () {
    if (! session()->has('user_id') && ! session()->has('id_user')) {
        return redirect('/login');
    }
    $type = session('user_type');
    if ($type === 'admin') {
        return redirect('/admin/dashboard');
    }
    if ($type === 'siswa') {
        return redirect('/siswa/dashboard');
    }

    return redirect('/guru/dashboard');
})->name('beranda');

Route::get('/', function () {
    if (! session()->has('user_id')) {
        return redirect('/login');
    }
    $type = session('user_type');
    if ($type === 'admin') {
        return redirect('/admin/dashboard');
    }
    if ($type === 'siswa') {
        return redirect('/siswa/dashboard');
    }

    return redirect('/guru/dashboard');
});

Route::get('/dashboard', function () {
    if (! session()->has('user_id')) {
        return redirect('/login');
    }
    $type = session('user_type');
    if ($type === 'admin') {
        return redirect('/admin/dashboard');
    }
    if ($type === 'siswa') {
        return redirect('/siswa/dashboard');
    }

    return redirect('/guru/dashboard');
})->name('dashboard');

Route::middleware([EnsureAuthenticated::class, EnsureRole::class.':admin,guru,siswa'])->prefix('notifikasi')->name('notifikasi.')->group(function () {
    Route::get('/jumlah', [NotifikasiController::class, 'jumlah'])->name('jumlah');
    Route::get('/', [NotifikasiController::class, 'index'])->name('index');
    Route::post('/{id}/baca', [NotifikasiController::class, 'tandaiBaca'])->name('baca');
    Route::post('/baca-semua', [NotifikasiController::class, 'tandaiSemuaBaca'])->name('baca_semua');
});

Route::middleware([EnsureAuthenticated::class])->group(function () {
    // 1. Absensi Harian - Admin & Guru
    Route::middleware([EnsureRole::class.':admin,guru'])->prefix('absensi')->name('absensi.')->group(function () {
        Route::get('/rekap', [AbsensiController::class, 'rekap'])->name('rekap');
        Route::get('/rekap/export/excel', [AbsensiController::class, 'exportExcel'])->name('rekap.export.excel');
        Route::get('/rekap/export/pdf', [AbsensiController::class, 'exportPdf'])->name('rekap.export.pdf');
        Route::post('/settings', [AbsensiController::class, 'updateSettings'])->name('settings');
    });

    // 2. Kelola Mata Pelajaran - guru melihat mapel yang dia ampu,
    //    operasi tulis (tambah/ubah/hapus) khusus admin.
    Route::middleware([EnsureRole::class.':admin,guru'])->get('/mapel', [MataPelajaranController::class, 'index'])->name('mapel.index');
    Route::middleware([EnsureRole::class.':admin'])->prefix('mapel')->name('mapel.')->group(function () {
        Route::post('/', [MataPelajaranController::class, 'store'])->name('store');
        Route::put('/{id}', [MataPelajaranController::class, 'update'])->name('update');
        Route::delete('/{id}', [MataPelajaranController::class, 'destroy'])->name('destroy');
    });

    // 3. Guru Dashboard & Pembelajaran (Role: Guru)
    Route::middleware([EnsureRole::class.':guru'])->prefix('guru')->name('guru.')->group(function () {
        Route::get('/dashboard', [DashboardGuruController::class, 'index'])->name('dashboard');
        Route::get('/jadwal-mengajar', [DataGuruController::class, 'jadwalMengajar'])->name('jadwal.index');
        Route::get('/jadwal', [DataGuruController::class, 'jadwalMengajar'])->name('jadwal');

        // Materi Management & Learning Hierarchy (PRD 4.1)
        Route::get('/mapel-belajar', [JelajahMateriController::class, 'mapelGrid'])->name('mapel.browse');
        Route::get('/mapel-belajar/{idMapel}/bab', [JelajahMateriController::class, 'babList'])->name('bab.index');
        Route::get('/bab/{idBab}/sub-bab', [JelajahMateriController::class, 'subBabList'])->name('sub_bab.index');
        Route::get('/sub-bab/{idSubBab}/materi', [JelajahMateriController::class, 'materiList'])->name('materi.sub_bab');

        Route::prefix('materi')->name('materi.')->group(function () {
            Route::get('/', [MateriGuruController::class, 'index'])->name('index');
            Route::get('/{id}/download', [MateriGuruController::class, 'downloadPdf'])->name('download');
            Route::post('/bab', [MateriGuruController::class, 'storeBab'])->name('store.bab');
            Route::post('/sub-bab', [MateriGuruController::class, 'storeSubBab'])->name('store.sub-bab');
            Route::post('/store', [MateriGuruController::class, 'storeMateri'])->name('store');
            Route::put('/{id}', [MateriGuruController::class, 'updateMateri'])->name('update');
            Route::delete('/{id}', [MateriGuruController::class, 'destroyMateri'])->name('destroy');
            Route::delete('/bab/{id}', [MateriGuruController::class, 'destroyBab'])->name('destroy.bab');
            Route::delete('/sub-bab/{id}', [MateriGuruController::class, 'destroySubBab'])->name('destroy.sub-bab');
            // Toggle Lock Bab & Sub-Bab (Dukung POST dan PATCH)
            Route::match(['POST', 'PATCH'], '/bab/{id}/toggle-lock', [MateriGuruController::class, 'toggleBabLock'])->name('toggle-lock.bab');
            Route::patch('/bab/{id}/semester', [MateriGuruController::class, 'updateBabSemester'])->name('bab.semester');
            Route::match(['POST', 'PATCH'], '/sub-bab/{id}/toggle-lock', [MateriGuruController::class, 'toggleSubBabLock'])->name('toggle-lock.sub-bab');
        });

        // Cascading Dropdown API Helpers for Modal Action (PRD 4.2)
        Route::prefix('api/cascading')->name('cascading.')->group(function () {
            Route::get('/babs/{idMapel}', [JelajahMateriController::class, 'getBabsByMapel'])->name('babs');
            Route::get('/sub-babs/{idBab}', [JelajahMateriController::class, 'getSubBabsByBab'])->name('sub_babs');
            Route::get('/materis/{idSubBab}', [JelajahMateriController::class, 'getMaterisBySubBab'])->name('materis');
            Route::get('/materi/{idMateri}', [JelajahMateriController::class, 'getMateriDetail'])->name('materi_detail');
        });

        // Quiz Management
        Route::prefix('quiz')->name('quiz.')->group(function () {
            Route::get('/{idQuiz}/bank', [KuisController::class, 'bankSoal'])->name('bank');
            Route::post('/{idQuiz}/soal', [KuisController::class, 'storeSoal'])->name('store.soal');
            Route::delete('/soal/{idSoal}', [KuisController::class, 'destroySoal'])->name('destroy.soal');
            Route::post('/{idQuiz}/import', [KuisController::class, 'importSoal'])->name('import');
            Route::get('/template/download', [KuisController::class, 'downloadTemplate'])->name('template.download');
            Route::get('/rekap', [RekapKuisController::class, 'rekap'])->name('rekap');
            Route::get('/export/{idQuiz}', [RekapKuisController::class, 'exportRekap'])->name('export');
            Route::post('/rekap/feedback', [RekapKuisController::class, 'simpanFeedback'])->name('rekap.feedback');
            Route::post('/rekap/kirim', [RekapKuisController::class, 'kirimNilai'])->name('rekap.kirim');
            Route::post('/rekap/kirim-semua/{idQuiz}', [RekapKuisController::class, 'kirimNilaiSemua'])->name('rekap.kirim_semua');
            Route::post('/rekap/jadwalkan-remedial/{idQuiz}', [RekapKuisController::class, 'jadwalkanRemedial'])->name('rekap.jadwalkan_remedial');
        });

        // CRUD Ujian Online (Guru)
        Route::prefix('ujian')->name('ujian.')->group(function () {
            Route::get('/', [UjianGuruController::class, 'index'])->name('index');
            Route::get('/create', [UjianGuruController::class, 'create'])->name('create');
            Route::post('/', [KelolaUjianController::class, 'store'])->name('store');
            Route::get('/{id}', [UjianGuruController::class, 'show'])->name('show');
            Route::get('/{id}/edit', [UjianGuruController::class, 'edit'])->name('edit');
            Route::put('/{id}', [KelolaUjianController::class, 'update'])->name('update');
            Route::delete('/{id}', [UjianGuruController::class, 'destroy'])->name('destroy');
            // Soal management
            Route::post('/{idQuiz}/soal', [SoalUjianController::class, 'storeSoal'])->name('soal.store');
            Route::put('/{idQuiz}/soal/{idSoal}', [SoalUjianController::class, 'updateSoal'])->name('soal.update');
            Route::delete('/{idQuiz}/soal/{idSoal}', [SoalUjianController::class, 'destroySoal'])->name('soal.destroy');
            // Rilis nilai ujian ke siswa
            Route::post('/{id}/rilis-nilai-semua', [RilisNilaiUjianController::class, 'rilisNilaiSemua'])->name('rilis_nilai_semua');
            Route::post('/hasil/{idHasil}/toggle-rilis', [RilisNilaiUjianController::class, 'toggleRilisNilai'])->name('toggle_rilis_nilai');
        });

        // Kelola Notifikasi PR (CRUD + Kirim Notifikasi ke Siswa)
        Route::prefix('notifikasi-pr')->name('notifikasi_pr.')->group(function () {
            Route::get('/', [NotifikasiPrController::class, 'index'])->name('index');
            Route::get('/create', [NotifikasiPrController::class, 'create'])->name('create');
            Route::post('/', [KelolaPrController::class, 'store'])->name('store');
            Route::get('/{id}', [NotifikasiPrController::class, 'show'])->name('show');
            Route::get('/{id}/edit', [NotifikasiPrController::class, 'edit'])->name('edit');
            Route::put('/{id}', [KelolaPrController::class, 'update'])->name('update');
            Route::delete('/{id}', [KelolaPrController::class, 'destroy'])->name('destroy');
            Route::post('/kirim', [KirimNotifikasiPrController::class, 'kirim'])->name('kirim');
            Route::delete('/notifikasi/{id}', [KirimNotifikasiPrController::class, 'destroyNotifikasi'])->name('destroy_notifikasi');
        });
    });

    Route::middleware([EnsureRole::class.':admin,guru'])->get('/rekap-nilai', [RekapKuisController::class, 'rekap'])->name('rekap_nilai.index');
    Route::middleware([EnsureRole::class.':admin,guru'])->get('/rekap-ujian', [RekapKuisController::class, 'rekap'])->name('rekap_ujian.index');
    Route::middleware([EnsureRole::class.':admin,guru'])->post('/rekap-nilai/feedback', [RekapKuisController::class, 'simpanFeedback'])->name('rekap_nilai.feedback');
    Route::middleware([EnsureRole::class.':admin,guru'])->post('/rekap-ujian/feedback', [RekapKuisController::class, 'simpanFeedback'])->name('rekap_ujian.feedback');
    Route::middleware([EnsureRole::class.':admin,guru'])->post('/rekap-nilai/kirim', [RekapKuisController::class, 'kirimNilai'])->name('rekap_nilai.kirim');
    Route::middleware([EnsureRole::class.':admin,guru'])->post('/rekap-ujian/kirim', [RekapKuisController::class, 'kirimNilai'])->name('rekap_ujian.kirim');
    Route::middleware([EnsureRole::class.':admin,guru'])->post('/rekap-nilai/kirim-semua/{idQuiz}', [RekapKuisController::class, 'kirimNilaiSemua'])->name('rekap_nilai.kirim_semua');
    Route::middleware([EnsureRole::class.':admin,guru'])->post('/rekap-ujian/kirim-semua/{idQuiz}', [RekapKuisController::class, 'kirimNilaiSemua'])->name('rekap_ujian.kirim_semua');
    Route::middleware([EnsureRole::class.':admin,guru'])->post('/rekap-nilai/jadwalkan-remedial/{idQuiz}', [RekapKuisController::class, 'jadwalkanRemedial'])->name('rekap_nilai.jadwalkan_remedial');
    Route::middleware([EnsureRole::class.':admin,guru'])->post('/rekap-ujian/jadwalkan-remedial/{idQuiz}', [RekapKuisController::class, 'jadwalkanRemedial'])->name('rekap_ujian.jadwalkan_remedial');

    // 5. Akun Guru CRUD (Role: Admin)
    Route::middleware([EnsureRole::class.':admin'])->prefix('guru')->name('guru.')->group(function () {
        Route::get('/', [DataGuruController::class, 'index'])->name('index');
        Route::get('/create', [DataGuruController::class, 'create'])->name('create');
        Route::post('/', [DataGuruController::class, 'store'])->name('store');
        Route::get('/{guru}/edit', [DataGuruController::class, 'edit'])->name('edit');
        Route::put('/{guru}', [DataGuruController::class, 'update'])->name('update');
        Route::delete('/{guru}', [DataGuruController::class, 'destroy'])->name('destroy');
        // Aliases guru.data.*
        Route::get('/data/list', [DataGuruController::class, 'index'])->name('data.index');
        Route::get('/data/create', [DataGuruController::class, 'create'])->name('data.create');
        Route::post('/data', [DataGuruController::class, 'store'])->name('data.store');
        Route::get('/data/{guru}/edit', [DataGuruController::class, 'edit'])->name('data.edit');
        Route::put('/data/{guru}', [DataGuruController::class, 'update'])->name('data.update');
        Route::delete('/data/{guru}', [DataGuruController::class, 'destroy'])->name('data.destroy');
    });

    // 6. Siswa Dashboard & Learning Engine (Role: Siswa)
    Route::middleware([EnsureRole::class.':siswa'])->prefix('siswa')->name('siswa.')->group(function () {
        Route::get('/dashboard', [SiswaController::class, 'dashboard'])->name('dashboard');
        Route::get('/beranda', [SiswaController::class, 'dashboard']);
        Route::get('/profil', [SiswaController::class, 'profile'])->name('profile');
        Route::put('/profil', [SiswaController::class, 'updateProfile'])->name('profile.update');
        Route::put('/password', [SiswaController::class, 'updatePassword'])->name('password.update');
        Route::get('/mapel', [PembelajaranSiswaController::class, 'mapelIndex'])->name('mapel.index');
        Route::get('/mapel/{idMapel}', [PembelajaranSiswaController::class, 'materiIndex'])->name('materi.index');
        Route::get('/sub-bab/{idSubBab}/materi', [PembelajaranSiswaController::class, 'subBabMateri'])->name('sub_bab.materi');
        Route::get('/materi/{idMateri}', [PembelajaranSiswaController::class, 'viewMateri'])->name('materi.view');
        Route::get('/materi/{idMateri}/download', [PembelajaranSiswaController::class, 'downloadPdf'])->name('materi.download');

        // Ujian Online Resmi CBT Siswa (Sahabat Belajar)
        Route::get('/ujian', [EvaluasiSiswaController::class, 'daftarUjian'])->name('ujian.index');
        Route::get('/ujian/{idQuiz}/petunjuk', [EvaluasiSiswaController::class, 'petunjukUjian'])->name('ujian.petunjuk');
        Route::get('/ujian/{idQuiz}/play', [EvaluasiSiswaController::class, 'playUjian'])->name('ujian.play');
        Route::post('/ujian/{idQuiz}/submit', [EvaluasiSiswaController::class, 'submitUjian'])->name('ujian.submit');
        Route::get('/ujian/{idQuiz}/result', [EvaluasiSiswaController::class, 'resultUjian'])->name('ujian.result');

        // Kuis Evaluasi Materi Pembelajaran (Sub-Bab)
        Route::get('/quiz/{idQuiz}/play', [EvaluasiSiswaController::class, 'playQuiz'])->name('quiz.play');
        Route::post('/quiz/{idQuiz}/submit', [EvaluasiSiswaController::class, 'submitQuiz'])->name('quiz.submit');
        Route::get('/quiz/{idQuiz}/result', [EvaluasiSiswaController::class, 'resultQuiz'])->name('quiz.result');

        // Jadwal Mapel Siswa (read-only)
        Route::get('/jadwal-mapel', [PembelajaranSiswaController::class, 'jadwalIndex'])->name('jadwal_mapel.index');
        Route::get('/jadwal', [PembelajaranSiswaController::class, 'jadwalIndex'])->name('jadwal.index');

    }); // end siswa group

    // Notifikasi PR Siswa (Role: Siswa, serta Guru & Admin untuk pengujian portal siswa)
    Route::middleware([EnsureRole::class.':siswa,guru,admin'])->prefix('siswa/notifikasi-pr')->name('siswa.notifikasi_pr.')->group(function () {
        Route::get('/', [NotifikasiPrSiswaController::class, 'index'])->name('index');
        Route::get('/{id}', [NotifikasiPrSiswaController::class, 'show'])->name('show');
        Route::post('/{id}/baca', [NotifikasiPrSiswaController::class, 'tandaiBaca'])->name('tandai_baca');
        Route::post('/baca-semua', [NotifikasiPrSiswaController::class, 'tandaiBacaSemua'])->name('baca_semua');
    });

    // 7. Akun Siswa CRUD (Role: Admin & Guru)
    Route::middleware([EnsureRole::class.':admin,guru'])->prefix('siswa')->name('siswa.')->group(function () {
        Route::get('/', [SiswaController::class, 'index'])->name('index');
        Route::get('/create', [SiswaController::class, 'create'])->name('create');
        Route::post('/', [SiswaController::class, 'store'])->name('store');
        Route::get('/{siswa}/edit', [SiswaController::class, 'edit'])->name('edit');
        Route::put('/{siswa}', [SiswaController::class, 'update'])->name('update');
        Route::delete('/{siswa}', [SiswaController::class, 'destroy'])->name('destroy');
        // Aliases siswa.data.*
        Route::get('/data/list', [SiswaController::class, 'index'])->name('data.index');
        Route::get('/data/create', [SiswaController::class, 'create'])->name('data.create');
        Route::post('/data', [SiswaController::class, 'store'])->name('data.store');
        Route::get('/data/{siswa}/edit', [SiswaController::class, 'edit'])->name('data.edit');
        Route::put('/data/{siswa}', [SiswaController::class, 'update'])->name('data.update');
        Route::delete('/data/{siswa}', [SiswaController::class, 'destroy'])->name('data.destroy');
    });

    // 8. Admin Dashboard & Pengaturan (Role: Admin)
    Route::middleware([EnsureRole::class.':admin'])->prefix('admin')->name('admin.')->group(function () {
        Route::get('/dashboard', [AdminController::class, 'dashboard'])->name('dashboard');
        Route::get('/', function () {
            return redirect()->route('admin.dashboard');
        });
        // Revisi 5: QR & Absensi digabung — halaman utama admin untuk keduanya.
        Route::get('/qr-absensi', [QrAbsensiController::class, 'index'])->name('qr_absensi.index');
        Route::get('/absensi/settings', [AbsensiController::class, 'settingsView'])->name('absensi.settings');
        Route::post('/absensi/settings', [AbsensiController::class, 'updateSettings'])->name('absensi.settings.update');
        Route::get('/semester', [SemesterController::class, 'index'])->name('semester.index');
        Route::post('/semester', [SemesterController::class, 'update'])->name('semester.update');
    });

    // 9. Jadwal (Role: Admin & Guru)
    Route::middleware([EnsureRole::class.':admin,guru'])->prefix('jadwal')->name('jadwal.')->group(function () {
        Route::get('/', [JadwalController::class, 'index'])->name('index');
        Route::get('/create', [JadwalController::class, 'create'])->name('create');
        Route::post('/', [JadwalController::class, 'store'])->name('store');
        Route::get('/{jadwal}', [JadwalController::class, 'show'])->name('show');
        Route::get('/{jadwal}/edit', [JadwalController::class, 'edit'])->name('edit');
        Route::put('/{jadwal}', [JadwalController::class, 'update'])->name('update');
        Route::delete('/{jadwal}', [JadwalController::class, 'destroy'])->name('destroy');
    });
});

// 10. QR Absensi (kelola QR siswa: Admin; scan absensi: Guru & Admin)
Route::middleware([EnsureAuthenticated::class, EnsureRole::class.':admin'])->prefix('admin/qr-siswa')->name('admin.qr.')->group(function () {
    Route::get('/', [BarcodeSiswaController::class, 'index'])->name('index');
    Route::post('/buat-semua', [BarcodeSiswaController::class, 'storeAll'])->name('storeAll');
    Route::get('/cetak', [BarcodeSiswaController::class, 'cetakKelas'])->name('cetakKelas');

    Route::post('/{siswa}', [BarcodeSiswaController::class, 'store'])->name('store');
    Route::post('/{siswa}/buat-ulang', [BarcodeSiswaController::class, 'regenerate'])->name('regenerate');
    Route::get('/{siswa}/cetak', [BarcodeSiswaController::class, 'cetak'])->name('cetak');
});

Route::middleware([EnsureAuthenticated::class, EnsureRole::class.':admin,guru'])->prefix('guru/absen')->name('guru.absen.')->group(function () {
    Route::get('/', [PindaiAbsensiController::class, 'index'])->name('index');
    Route::get('/rekap-bulanan', [RekapAbsensiController::class, 'rekapBulanan'])->name('rekap_bulanan');
    Route::post('/scan', [PindaiAbsensiController::class, 'store'])->name('scan');
    Route::post('/kunci', [PindaiAbsensiController::class, 'kunciAbsensi'])->name('kunci');
    Route::post('/update-status', [PindaiAbsensiController::class, 'updateStatusCepat'])->name('update_status');
});
