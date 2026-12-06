<?php

namespace App\Http\Controllers\Guru;

use App\Http\Controllers\Controller;
use App\Models\Guru;
use App\Models\MataPelajaran;
use App\Models\Notifikasi;
use App\Models\Pr;
use App\Models\Siswa;
use App\Services\NotifikasiService;
use Carbon\Carbon;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class KelolaPrController extends Controller
{
    public function __construct(private readonly NotifikasiService $notifikasiService) {}

    /** Guru tidak boleh mengubah atau menghapus PR milik guru lain. */
    private function pastikanPrMilikGuru(Pr $pr): void
    {
        $idGuru = session('user_type') === 'guru' && session('user_id') ? (int) session('user_id') : null;

        if ($idGuru !== null && (int) $pr->id_guru !== $idGuru) {
            abort(403, 'Anda tidak memiliki akses ke PR milik guru lain.');
        }
    }

    /**
     * Guru hanya boleh memakai mapel yang dia ampu.
     *
     * Mapel disimpan per kelas (mata_pelajaran.id_kelas), sehingga bahasa
     * Inggris kelas 1 dan kelas 2 adalah dua mapel berbeda dengan guru yang
     * bisa berbeda pula. Guru tanpa penugasan sama sekali dibiarkan memakai
     * perilaku lama agar data lama tidak terkunci.
     */
    private function mapelBukanMilikGuru($idMapel): bool
    {
        $guruId = session('user_id');
        $guru = $guruId ? Guru::find($guruId) : null;

        if (! $guru) {
            return false;
        }

        $mapelIds = $guru->taughtMapelIds();

        return $mapelIds->isNotEmpty() && ! $mapelIds->contains((int) $idMapel);
    }

    /**
     * Validasi Human Error Batas Waktu Tenggat PR:
     * 1. Tidak boleh di masa lalu (harus lebih besar dari waktu realtime saat ini).
     * 2. Tidak boleh hari Minggu (hari libur sekolah).
     * 3. Harus di dalam jam operasional sekolah (07:00 - 14:00 WIB).
     */
    private function validateTenggatWaktu($tglTenggat)
    {
        $dt = Carbon::parse($tglTenggat);
        $now = Carbon::now();

        // 1. Lewat hari dan jam realtime
        if ($dt->lessThanOrEqualTo($now)) {
            return 'Batas waktu pengumpulan PR ('.$dt->format('d/m/Y H:i').' WIB) tidak diperbolehkan karena sudah lewat dari waktu realtime sekarang. Silakan tentukan waktu tenggat di masa depan.';
        }

        // 2. Hari Minggu libur (Sunday = 0)
        if ($dt->dayOfWeek === Carbon::SUNDAY) {
            return 'Batas pengumpulan PR tidak boleh jatuh pada hari Minggu ('.$dt->translatedFormat('d F Y').') karena hari libur sekolah. Silakan pilih hari operasional sekolah (Senin s/d Sabtu).';
        }

        // 3. Jam operasional sekolah 07:00 - 14:00 WIB
        $timeNumber = (int) $dt->format('Hi');
        if ($timeNumber < 700 || $timeNumber > 1400) {
            return 'Jam batas pengumpulan PR ('.$dt->format('H:i').' WIB) berada di luar jam operasional sekolah. Jam operasional sekolah SDN Kalitapen 01 adalah pukul 07:00 sampai 14:00 WIB.';
        }

        return null;
    }

    /**
     * Simpan PR baru dan langsung kirim notifikasi ke siswa jika dipilih.
     */
    public function store(Request $request)
    {
        $request->validate([
            'nama_pr' => [
                'required',
                'string',
                'min:3',
                'max:100',
                'regex:/^[a-zA-Z0-9\s\-_.,()]+$/u',
            ],
            'id_mapel' => 'required|exists:mata_pelajaran,id_mapel',
            'tanggal_tenggat' => 'required|date',
            'deskripsi' => 'nullable|string|max:1000',
            'kirim_notifikasi' => 'nullable|boolean',
            'target_tipe' => 'nullable|in:semua,kelas,siswa',
            'target_kelas' => 'nullable|exists:kelas,id_kelas',
            'target_siswa' => 'nullable|array',
            'target_siswa.*' => 'exists:siswa,id_siswa',
            'pesan_kustom' => 'nullable|string|max:1000',
        ], [
            'nama_pr.required' => 'Nama tugas PR wajib diisi.',
            'nama_pr.min' => 'Nama tugas PR minimal 3 karakter.',
            'nama_pr.max' => 'Nama tugas PR maksimal 100 karakter.',
            'nama_pr.regex' => 'Nama tugas PR hanya boleh berisi huruf, angka, spasi, dan tanda baca standar (- . , _ ()).',
            'deskripsi.max' => 'Deskripsi petunjuk PR maksimal 1000 karakter.',
        ]);

        if ($this->mapelBukanMilikGuru($request->id_mapel)) {
            return back()->withInput()->with('error', 'Mata pelajaran tersebut bukan mata pelajaran yang Anda ampu. Silakan pilih mata pelajaran milik Anda.');
        }

        // Human Error Guardrail: Validasi Tenggat Waktu
        $errorTenggat = $this->validateTenggatWaktu($request->tanggal_tenggat);
        if ($errorTenggat) {
            return back()->withInput()->with('error', $errorTenggat);
        }

        // Human Error Guardrail: Cegah PR yang sama persis pada mata pelajaran yang sama jika masih aktif
        $isPrDuplicate = Pr::where('id_mapel', $request->id_mapel)
            ->where('nama_pr', trim($request->nama_pr))
            ->where('tanggal_tenggat', '>=', Carbon::now())
            ->exists();

        if ($isPrDuplicate) {
            return back()->withInput()->with('error', "Tugas PR dengan nama '".trim($request->nama_pr)."' pada mata pelajaran ini sudah ada dan tenggatnya masih aktif. Gunakan nama PR yang berbeda untuk menghindari duplikasi tugas.");
        }

        DB::beginTransaction();
        try {
            $guruId = session('user_id');
            if (! $guruId) {
                $firstGuru = Guru::first();
                $guruId = $firstGuru ? $firstGuru->id_guru : 1;
            }

            $pr = Pr::create([
                'id_mapel' => $request->id_mapel,
                'id_guru' => $guruId,
                'nama_pr' => trim($request->nama_pr),
                'deskripsi' => $request->deskripsi,
                'tanggal_tenggat' => Carbon::parse($request->tanggal_tenggat)->format('Y-m-d H:i:s'),
            ]);

            $countSent = 0;
            $countDuplicates = 0;

            // Cek apakah opsi kirim notifikasi dicentang
            if ($request->boolean('kirim_notifikasi')) {
                $siswaIds = [];

                if ($request->target_tipe === 'kelas' && $request->filled('target_kelas')) {
                    $siswaIds = Siswa::where('id_kelas', $request->target_kelas)->pluck('id_siswa')->toArray();
                } elseif ($request->target_tipe === 'siswa' && ! empty($request->target_siswa)) {
                    $siswaIds = $request->target_siswa;
                } else {
                    // Default: Semua siswa
                    $siswaIds = Siswa::pluck('id_siswa')->toArray();
                }

                if (! empty($siswaIds)) {
                    $mapel = MataPelajaran::find($request->id_mapel);
                    $mapelNama = $mapel ? $mapel->nama_mapel : 'Mata Pelajaran';
                    $tenggatCarbon = Carbon::parse($pr->tanggal_tenggat);
                    $tenggatFormat = $tenggatCarbon->translatedFormat('d M Y').', '.$tenggatCarbon->format('H:i').' WIB';

                    $pesanDefault = "Tugas PR Baru: '{$pr->nama_pr}' ({$mapelNama}). Batas pengumpulan: {$tenggatFormat}. Silakan periksa instruksi tugas dan kumpulkan tepat waktu.";
                    $pesanFinal = $request->filled('pesan_kustom') ? trim($request->pesan_kustom) : $pesanDefault;

                    // Human Error Guardrail: Cegah notifikasi yang sama persis
                    $notifSudahAda = Notifikasi::where('pesan', $pesanFinal)
                        ->whereIn('id_siswa', $siswaIds)
                        ->exists();

                    if ($notifSudahAda) {
                        DB::rollBack();

                        return back()->withInput()
                            ->with('error', 'Gagal menyimpan: Notifikasi dengan isi pesan yang sama persis sudah pernah dikirimkan kepada siswa yang dituju sebelumnya. Ubah isi pesan notifikasi agar berbeda dari yang sudah ada, atau matikan opsi kirim notifikasi.');
                    }

                    [$countSent, $countDuplicates] = $this->kirimNotifikasiBatch(
                        $pr,
                        (int) $guruId,
                        $siswaIds,
                        $pesanFinal,
                        'pr_baru',
                        'Pekerjaan rumah baru',
                    );
                }
            }

            DB::commit();

            $pesanSukses = "Tugas PR '{$pr->nama_pr}' berhasil ditambahkan.";
            if ($countSent > 0) {
                $pesanSukses .= " Notifikasi berhasil dikirimkan kepada {$countSent} siswa.";
                if ($countDuplicates > 0) {
                    $pesanSukses .= " ({$countDuplicates} siswa dilewati karena sudah menerima notifikasi yang sama).";
                }
            }

            return redirect()->route('guru.notifikasi_pr.index')->with('success', $pesanSukses);

        } catch (QueryException $e) {
            DB::rollBack();
            // Tangani error constraint database (misalnya duplikasi unique key)
            $errorCode = $e->errorInfo[1] ?? 0;
            if ($errorCode == 1062) {
                return back()->withInput()->with('error', 'Gagal menyimpan: Data tugas PR atau notifikasi serupa sudah ada. Periksa kembali nama PR dan penerima notifikasi.');
            }

            Log::error('Gagal menyimpan tugas PR (database)', ['exception' => $e]);

            return back()->withInput()->with('error', 'Gagal menyimpan tugas PR. Silakan coba kembali.');
        } catch (\Throwable $e) {
            DB::rollBack();
            // Tangani error umum lainnya
            Log::error('Gagal menyimpan tugas PR', ['exception' => $e]);

            return back()->withInput()->with('error', 'Terjadi kesalahan saat menyimpan tugas PR. Silakan coba kembali beberapa saat lagi.');
        }
    }

    /**
     * Simpan perubahan PR dan opsi kirim notifikasi pembaruan.
     */
    public function update(Request $request, $id)
    {
        $pr = Pr::findOrFail($id);
        $this->pastikanPrMilikGuru($pr);

        $request->validate([
            'nama_pr' => [
                'required',
                'string',
                'min:3',
                'max:100',
                'regex:/^[a-zA-Z0-9\s\-_.,()]+$/u',
            ],
            'id_mapel' => 'required|exists:mata_pelajaran,id_mapel',
            'tanggal_tenggat' => 'required|date',
            'deskripsi' => 'nullable|string|max:1000',
            'kirim_notifikasi_update' => 'nullable|boolean',
            'pesan_update' => 'nullable|string|max:1000',
        ], [
            'nama_pr.required' => 'Nama tugas PR wajib diisi.',
            'nama_pr.min' => 'Nama tugas PR minimal 3 karakter.',
            'nama_pr.max' => 'Nama tugas PR maksimal 100 karakter.',
            'nama_pr.regex' => 'Nama tugas PR hanya boleh berisi huruf, angka, spasi, dan tanda baca standar (- . , _ ()).',
            'deskripsi.max' => 'Deskripsi petunjuk PR maksimal 1000 karakter.',
        ]);

        if ($this->mapelBukanMilikGuru($request->id_mapel)) {
            return back()->withInput()->with('error', 'Mata pelajaran tersebut bukan mata pelajaran yang Anda ampu. Silakan pilih mata pelajaran milik Anda.');
        }

        // Human Error Guardrail: Validasi Tenggat Waktu
        $errorTenggat = $this->validateTenggatWaktu($request->tanggal_tenggat);
        if ($errorTenggat) {
            return back()->withInput()->with('error', $errorTenggat);
        }

        DB::beginTransaction();
        try {
            $pr->update([
                'nama_pr' => trim($request->nama_pr),
                'id_mapel' => $request->id_mapel,
                'tanggal_tenggat' => Carbon::parse($request->tanggal_tenggat)->format('Y-m-d H:i:s'),
                'deskripsi' => $request->deskripsi,
            ]);

            $countSent = 0;
            $countDuplicates = 0;

            if ($request->boolean('kirim_notifikasi_update')) {
                $guruId = session('user_id') ?? $pr->id_guru;
                $recipientIds = Notifikasi::where('id_pr', $pr->id_pr)->pluck('id_siswa')->unique()->toArray();

                // Jika belum ada riwayat notifikasi sebelumnya, kirim ke semua siswa
                if (empty($recipientIds)) {
                    $recipientIds = Siswa::pluck('id_siswa')->toArray();
                }

                $mapel = MataPelajaran::find($pr->id_mapel);
                $tenggatCarbon = Carbon::parse($pr->tanggal_tenggat);
                $tenggatFormat = $tenggatCarbon->translatedFormat('d M Y').', '.$tenggatCarbon->format('H:i').' WIB';
                $pesanDefault = "Pembaruan Tugas: PR '{$pr->nama_pr}' ({$mapel?->nama_mapel}) diperbarui. Tenggat pengumpulan: {$tenggatFormat}. Silakan cek catatan tugas terbaru.";
                $pesanFinal = $request->filled('pesan_update') ? trim($request->pesan_update) : $pesanDefault;

                // Human Error Guardrail: Cek batch duplikasi notifikasi - apakah pesan ini sudah pernah dikirim ke semua penerima?
                $sudahDuplikatSemua = Notifikasi::where('id_pr', $pr->id_pr)
                    ->where('pesan', $pesanFinal)
                    ->whereIn('id_siswa', $recipientIds)
                    ->count() >= count($recipientIds);

                if ($sudahDuplikatSemua) {
                    DB::commit();

                    return redirect()->route('guru.notifikasi_pr.index')
                        ->with('error', "PR '{$pr->nama_pr}' berhasil diperbarui, namun notifikasi revisi tidak dikirim karena notifikasi dengan isi pesan yang sama sudah pernah dikirimkan kepada seluruh penerima yang dituju.");
                }

                [$countSent, $countDuplicates] = $this->kirimNotifikasiBatch(
                    $pr,
                    (int) $guruId,
                    $recipientIds,
                    $pesanFinal,
                    'pr_diperbarui',
                    'Pekerjaan rumah diperbarui',
                );
            }

            DB::commit();

            $pesanSukses = "Tugas PR '{$pr->nama_pr}' berhasil diperbarui.";
            if ($countSent > 0) {
                $pesanSukses .= " Notifikasi pembaruan terkirim ke {$countSent} siswa.";
                if ($countDuplicates > 0) {
                    $pesanSukses .= " ({$countDuplicates} siswa dilewati karena sudah menerima notifikasi yang sama).";
                }
            }

            return redirect()->route('guru.notifikasi_pr.index')->with('success', $pesanSukses);

        } catch (QueryException $e) {
            DB::rollBack();
            // Tangani error constraint database (misalnya duplikasi unique key)
            $errorCode = $e->errorInfo[1] ?? 0;
            if ($errorCode == 1062) {
                return back()->withInput()->with('error', 'Gagal menyimpan perubahan: Notifikasi serupa sudah ada di dalam sistem (duplikasi terdeteksi oleh database). Ubah isi pesan atau pilih penerima yang berbeda.');
            }

            Log::error('Gagal memperbarui tugas PR (database)', ['exception' => $e]);

            return back()->withInput()->with('error', 'Gagal menyimpan perubahan PR. Terjadi gangguan pada sistem penyimpanan data, silakan coba lagi.');
        } catch (\Throwable $e) {
            DB::rollBack();
            // Tangani error umum lainnya
            Log::error('Gagal memperbarui tugas PR', ['exception' => $e]);

            return back()->withInput()->with('error', 'Terjadi kesalahan saat menyimpan perubahan PR. Silakan coba kembali beberapa saat lagi.');
        }
    }

    /**
     * Kirim notifikasi PR (tabel legacy + Laravel notifications) secara batch tanpa duplikasi.
     */
    private function kirimNotifikasiBatch(
        Pr $pr,
        int $guruId,
        array $recipientIds,
        string $pesanFinal,
        string $jenis,
        string $judulNotif,
    ): array {
        $siswas = Siswa::query()->whereIn('id_siswa', $recipientIds)->get()->keyBy('id_siswa');
        $countSent = 0;
        $countDuplicates = 0;

        foreach ($recipientIds as $idSiswa) {
            $alreadySent = Notifikasi::where('id_siswa', $idSiswa)
                ->where('id_pr', $pr->id_pr)
                ->where('pesan', $pesanFinal)
                ->exists();

            if ($alreadySent) {
                $countDuplicates++;

                continue;
            }

            $notifikasiLama = Notifikasi::create([
                'id_guru' => $guruId,
                'id_siswa' => $idSiswa,
                'id_pr' => $pr->id_pr,
                'pesan' => $pesanFinal,
                'status_baca' => 0,
            ]);

            $siswa = $siswas->get($idSiswa);
            if ($siswa) {
                $this->notifikasiService->kirim(
                    $siswa,
                    $jenis,
                    $judulNotif,
                    $pesanFinal,
                    "/siswa/notifikasi-pr/{$notifikasiLama->id_notifikasi}",
                    [
                        'id_pr' => $pr->id_pr,
                        'id_notifikasi_legacy' => $notifikasiLama->id_notifikasi,
                    ],
                );
            }

            $countSent++;
        }

        return [$countSent, $countDuplicates];
    }

    /**
     * Hapus Tugas PR beserta seluruh notifikasi yang terkait.
     */
    public function destroy($id)
    {
        $pr = Pr::findOrFail($id);
        $this->pastikanPrMilikGuru($pr);
        $namaPr = $pr->nama_pr;

        DB::transaction(function () use ($pr): void {
            // Hapus semua notifikasi terkait PR ini
            Notifikasi::where('id_pr', $pr->id_pr)->delete();

            $pr->delete();
        });

        return redirect()->route('guru.notifikasi_pr.index')->with('success', "Tugas PR '{$namaPr}' dan seluruh riwayat notifikasinya berhasil dihapus.");
    }
}
