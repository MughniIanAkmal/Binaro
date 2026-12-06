<?php

namespace App\Http\Controllers\Guru;

use App\Http\Controllers\Controller;
use App\Models\Guru;
use App\Models\Notifikasi;
use App\Models\Pr;
use App\Models\Siswa;
use App\Services\NotifikasiService;
use Illuminate\Http\Request;

class KirimNotifikasiPrController extends Controller
{
    public function __construct(private readonly NotifikasiService $notifikasiService) {}

    /**
     * Endpoint khusus untuk mengirim / menyiarkan (broadcast) notifikasi PR ke siswa kapan saja.
     */
    public function kirim(Request $request)
    {
        $request->validate([
            'id_pr' => 'required|exists:pr,id_pr',
            'target_tipe' => 'required|in:semua,kelas,siswa',
            'target_kelas' => 'nullable|exists:kelas,id_kelas',
            'target_siswa' => 'nullable|array',
            'target_siswa.*' => 'exists:siswa,id_siswa',
            'pesan' => 'required|string|max:1000',
        ]);

        $guruId = session('user_id');
        if (! $guruId) {
            $firstGuru = Guru::first();
            $guruId = $firstGuru ? $firstGuru->id_guru : 1;
        }

        $pr = Pr::with('mataPelajaran')->findOrFail($request->id_pr);

        // Guru tidak boleh mengirim notifikasi untuk PR milik guru lain.
        $idGuruLogin = session('user_type') === 'guru' && session('user_id') ? (int) session('user_id') : null;
        if ($idGuruLogin !== null && (int) $pr->id_guru !== $idGuruLogin) {
            abort(403, 'Anda tidak memiliki akses ke PR milik guru lain.');
        }

        $siswaIds = [];
        if ($request->target_tipe === 'kelas' && $request->filled('target_kelas')) {
            $siswaIds = Siswa::where('id_kelas', $request->target_kelas)->pluck('id_siswa')->toArray();
        } elseif ($request->target_tipe === 'siswa' && ! empty($request->target_siswa)) {
            $siswaIds = $request->target_siswa;
        } else {
            // Semua Siswa
            $siswaIds = Siswa::pluck('id_siswa')->toArray();
        }

        if (empty($siswaIds)) {
            return back()->with('error', 'Tidak ada siswa yang dipilih atau ditemukan pada target tersebut.');
        }

        $pesanTrimmed = trim($request->pesan);
        $countSent = 0;
        $countDuplicates = 0;
        $siswas = Siswa::query()->whereIn('id_siswa', $siswaIds)->get()->keyBy('id_siswa');

        foreach ($siswaIds as $idSiswa) {
            // Human Error Guardrail: Cegah notifikasi yang sama persis
            $alreadySent = Notifikasi::where('id_siswa', $idSiswa)
                ->where('id_pr', $pr->id_pr)
                ->where('pesan', $pesanTrimmed)
                ->exists();

            if ($alreadySent) {
                $countDuplicates++;

                continue;
            }

            $notifikasiLama = Notifikasi::create([
                'id_guru' => $guruId,
                'id_siswa' => $idSiswa,
                'id_pr' => $pr->id_pr,
                'pesan' => $pesanTrimmed,
                'status_baca' => 0,
            ]);

            $siswa = $siswas->get($idSiswa);
            if ($siswa) {
                $this->notifikasiService->kirim(
                    $siswa,
                    'pr_instruksi',
                    'Pesan baru untuk pekerjaan rumah',
                    $pesanTrimmed,
                    "/siswa/notifikasi-pr/{$notifikasiLama->id_notifikasi}",
                    [
                        'id_pr' => $pr->id_pr,
                        'id_notifikasi_legacy' => $notifikasiLama->id_notifikasi,
                    ],
                );
            }

            $countSent++;
        }

        if ($countSent === 0 && $countDuplicates > 0) {
            return back()->with('error', 'Gagal mengirim: Notifikasi dengan isi pesan yang sama persis sudah pernah dikirimkan sebelumnya kepada seluruh siswa yang dipilih.');
        }

        $msg = "Notifikasi PR '{$pr->nama_pr}' berhasil dikirimkan ke {$countSent} siswa.";
        if ($countDuplicates > 0) {
            $msg .= " ({$countDuplicates} siswa dilewati karena sudah menerima notifikasi yang sama).";
        }

        return back()->with('success', $msg);
    }

    /**
     * Hapus satu item notifikasi dari riwayat.
     */
    public function destroyNotifikasi($id)
    {
        $notif = Notifikasi::findOrFail($id);
        $notif->delete();

        return back()->with('success', 'Riwayat notifikasi berhasil dihapus.');
    }
}
