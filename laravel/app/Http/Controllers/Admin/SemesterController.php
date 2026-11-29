<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Kelas;
use App\Models\Pengaturan;
use App\Services\NotifikasiService;
use Illuminate\Http\Request;

class SemesterController extends Controller
{
    public function __construct(private readonly NotifikasiService $notifikasiService) {}

    /**
     * Pengaturan semester aktif SATU sekolah (bukan per kelas).
     * Satu sekolah selalu berjalan di satu semester yang sama, jadi
     * cukup satu saklar global agar tidak ada kelas yang tertinggal
     * atau berbeda sendiri karena lupa diubah.
     */
    public function index()
    {
        $semesterAktif = (int) Pengaturan::ambil('semester_aktif', 1);
        $kelasList = Kelas::orderBy('id_rooms')->get();

        return view('admin.semester.index', compact('semesterAktif', 'kelasList'));
    }

    public function update(Request $request)
    {
        $data = $request->validate([
            'semester_aktif' => 'required|in:1,2',
        ]);

        $semesterSebelumnya = (int) Pengaturan::ambil('semester_aktif', 1);
        $semesterBaru = (int) $data['semester_aktif'];
        Pengaturan::simpan('semester_aktif', $semesterBaru);

        $label = $semesterBaru === 2 ? 'Semester Genap' : 'Semester Ganjil';

        if ($semesterBaru !== $semesterSebelumnya) {
            $idAdminPelaku = session('user_type') === 'admin' ? (int) session('user_id') : null;
            $this->notifikasiService->kirim(
                $this->notifikasiService->adminLain($idAdminPelaku),
                'semester_diubah',
                'Semester aktif berubah',
                "Semester aktif sekolah diubah ke {$label}.",
                route('admin.semester.index', [], false),
                ['semester_lama' => $semesterSebelumnya, 'semester_baru' => $semesterBaru],
            );
        }

        return back()->with('success', "Semester aktif sekolah berhasil diubah ke {$label}.");
    }
}
