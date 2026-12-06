<?php

namespace App\Http\Controllers\Guru;

use App\Http\Controllers\Controller;
use App\Models\Absen;
use App\Models\AbsensiKunci;
use App\Models\Guru;
use App\Models\Kelas;
use App\Models\Siswa;
use App\Services\AbsensiService;
use App\Services\NotifikasiService;
use App\Services\RekapAbsensiService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class PindaiAbsensiController extends Controller
{
    public function __construct(
        private AbsensiService $absensiService,
        private RekapAbsensiService $rekapAbsensiService,
        private NotifikasiService $notifikasiService,
    ) {}

    public function index(Request $request)
    {
        $selectedDate = $request->input('tanggal', today()->toDateString());
        $today = $selectedDate;
        $guru = Guru::find(session('user_id')) ?? Guru::first();

        // Kelas dinamis: default kelas yang diampu guru, bisa diganti via
        // dropdown kalau guru belum punya kelas ampu. Tidak ada lagi hardcode 4B.
        $kelasAmpuanIds = $guru?->kelasAmpuanIds() ?? collect();
        $kelasId = (int) $request->input('id_kelas', $kelasAmpuanIds->first() ?? 0);
        $kelas = $kelasId ? Kelas::find($kelasId) : Kelas::orderBy('tingkat')->orderBy('paralel')->first();
        $kelasId = $kelas?->id_kelas;

        // Dropdown kelas: guru dengan kelas ampu hanya melihat kelas-kelasnya.
        $kelasList = $kelasAmpuanIds->isNotEmpty()
            ? Kelas::whereIn('id_kelas', $kelasAmpuanIds)->orderBy('paralel')->get()
            : Kelas::orderBy('tingkat')->orderBy('paralel')->get();

        // Siswa kelas ini — tanpa fallback campur kelas.
        $siswas = Siswa::with('kelas', 'barcode')
            ->when($kelasId, fn ($q) => $q->where('id_kelas', $kelasId))
            ->orderBy('nama_siswa')->get();

        // Ambil data absensi hari ini
        $hariIni = Absen::with('siswa.kelas')
            ->where(function ($q) use ($today) {
                $q->where('tanggal', $today)
                    ->orWhereDate('waktu_absen', $today);
            })
            ->orderByDesc('waktu_absen')
            ->get();

        $absensiMap = $hariIni->keyBy('id_siswa');

        $daftarKehadiran = $siswas->map(function ($s, $idx) use ($absensiMap) {
            $absen = $absensiMap->get($s->id_siswa);
            $status = $absen ? $absen->status : 'Belum Absen';
            $jam = $absen && $absen->waktu_absen ? Carbon::parse($absen->waktu_absen)->format('H.i').' WIB' : null;
            $keterangan = $absen ? ($absen->keterangan ?? $status) : 'Belum Pindai';
            $metode = $absen ? $absen->metode : null;

            // Prioritaskan nomor urut 2 digit
            $noUrut = str_pad($idx + 1, 2, '0', STR_PAD_LEFT);

            return [
                'id_siswa' => $s->id_siswa,
                'no_urut' => $noUrut,
                'nama' => $s->nama_siswa,
                'nisn' => $s->nisn,
                'kelas' => $s->nama_kelas,
                'status' => $status,
                'jam' => $jam,
                'keterangan' => $keterangan,
                'metode' => $metode,
                'berkas_surat' => $absen ? $absen->berkas_surat : null,
                'is_new' => $absen && $absen->waktu_absen && Carbon::parse($absen->waktu_absen)->diffInMinutes(now()) <= 2,
                'barcode' => $s->barcode ? $s->barcode->kode_barcode : ('SK1-'.$s->nisn),
            ];
        });

        $totalSiswa = $daftarKehadiran->count();
        $hadirCount = $daftarKehadiran->where('status', 'Hadir')->count();
        $izinCount = $daftarKehadiran->where('status', 'Izin')->count();
        $sakitCount = $daftarKehadiran->where('status', 'Sakit')->count();
        $alpaCount = $daftarKehadiran->where('status', 'Alpa')->count();
        $izinSakitCount = $izinCount + $sakitCount;
        $belumCount = $daftarKehadiran->where('status', 'Belum Absen')->count();

        // Hitung tepat waktu & terlambat — dari keterangan asli, tanpa angka fiktif
        $terlambatCount = $daftarKehadiran->filter(function ($item) {
            return $item['status'] === 'Hadir' && str_contains(strtolower($item['keterangan']), 'terlambat');
        })->count();
        $tepatWaktuCount = max(0, $hadirCount - $terlambatCount);

        $persenHadir = $totalSiswa > 0 ? round(($hadirCount / $totalSiswa) * 100) : 0;

        $siswaBelum = $daftarKehadiran->firstWhere('status', 'Belum Absen');
        $namaBelumAbsen = $siswaBelum ? $siswaBelum['nama'] : 'Semua sudah presensi';

        // Pindaian terakhir yang nyata untuk kelas ini (waktu_absen paling akhir) — tanpa data demo
        $absenTerakhir = $hariIni->first(fn ($a) => $a->siswa && $a->siswa->id_kelas === $kelasId);
        $terakhirPindai = $absenTerakhir ? $daftarKehadiran->firstWhere('id_siswa', $absenTerakhir->id_siswa) : null;

        $tercatatCount = $hariIni->count();
        $tanggalAbsen = today()->translatedFormat('d F Y');

        // Status kunci finalisasi dari database (per tanggal + kelas)
        $absensiKunci = AbsensiKunci::with('guru')
            ->where('tanggal', $today)
            ->when($kelasId, fn ($q) => $q->where('id_kelas', $kelasId))
            ->first();
        $isLocked = (bool) $absensiKunci;

        $daftarNama = $siswas->map(fn ($s) => [
            'id' => $s->id_siswa,
            'nama' => $s->nama_siswa,
            'nisn' => $s->nisn,
            'kelas' => $s->nama_kelas,
        ])->values();

        // Rekap presensi bulanan sungguhan untuk kelas ini (data nyata, bukan demo).
        $bulan = (int) $request->input('bulan', now()->month);
        $bulan = max(1, min(12, $bulan));
        $tahun = (int) $request->input('tahun', now()->year);
        $rekapBulananData = $this->rekapAbsensiService->hitungRekapBulanan($kelasId, $bulan, $tahun);
        $rekapBulanan = $rekapBulananData['rekap'];
        $hariTercatatBulan = $rekapBulananData['hari_tercatat'];
        $bulanNama = $rekapBulananData['bulan_nama'];
        $recordedIds = $hariIni->pluck('id_siswa')->toArray();
        $filteredKehadiran = $daftarKehadiran->filter(fn ($item) => in_array($item['id_siswa'], $recordedIds));

        // Wrap in LengthAwarePaginator so tests expecting 'siswaList' work correctly
        $totalFiltered = $filteredKehadiran->count();
        $perPage = max(1, $totalFiltered);
        $siswaList = new LengthAwarePaginator(
            $filteredKehadiran->forPage(1, $perPage),
            $totalFiltered,
            $perPage,
            1,
            ['path' => request()->url(), 'query' => request()->query()]
        );

        return view('guru.absen.scan', compact(
            'guru',
            'kelas',
            'kelasId',
            'kelasList',
            'absensiKunci',
            'daftarKehadiran',
            'siswaList',
            'totalSiswa',
            'hadirCount',
            'izinCount',
            'sakitCount',
            'izinSakitCount',
            'alpaCount',
            'belumCount',
            'tepatWaktuCount',
            'terlambatCount',
            'persenHadir',
            'namaBelumAbsen',
            'terakhirPindai',
            'tercatatCount',
            'hariIni',
            'daftarNama',
            'tanggalAbsen',
            'isLocked',
            'selectedDate',
            'rekapBulanan',
            'bulanNama',
            'bulan',
            'tahun',
            'hariTercatatBulan',
        ));
    }

    /**
     * Kunci Presensi Hari Ini — finalisasi harian per kelas.
     * Siswa yang belum discan langsung dijadikan Alpa, lalu tanggal+kelas
     * dikunci di database: scan dan ubah status diblokir setelahnya.
     */
    public function kunciAbsensi(Request $request)
    {
        $today = today()->toDateString();
        $guru = Guru::find(session('user_id')) ?? Guru::first();

        $idRooms = (int) ($request->input('id_kelas') ?: ($guru?->kelasAmpuanIds()->first() ?? 0));
        $kelas = $idRooms ? Kelas::find($idRooms) : Kelas::orderBy('tingkat')->orderBy('paralel')->first();
        if (! $kelas) {
            return response()->json([
                'status' => 'error',
                'message' => 'Kelas tidak ditemukan — presensi tidak bisa dikunci.',
            ], 422);
        }

        // Siswa kelas ini yang belum discan langsung menjadi Alpa saat dikunci.
        $jumlahAlpaBaru = $this->absensiService->ensureAlphaOtomatis($today, $kelas->id_kelas);

        AbsensiKunci::updateOrCreate(
            ['tanggal' => $today, 'id_kelas' => $kelas->id_kelas],
            ['id_guru' => $guru?->id_guru, 'kunci_pada' => now()]
        );

        if ($jumlahAlpaBaru > 0) {
            $this->kirimAbsensiPenting(
                $kelas->id_kelas,
                'presensi_dikunci',
                'Presensi kelas dikunci',
                "Presensi kelas {$kelas->paralel} dikunci. {$jumlahAlpaBaru} siswa yang belum tercatat ditetapkan Alpa.",
                ['id_kelas' => $kelas->id_kelas, 'tanggal' => $today, 'jumlah_alpa' => $jumlahAlpaBaru],
            );
        }

        if ($request->wantsJson()) {
            return response()->json([
                'status' => 'ok',
                'success' => true,
                'message' => 'Presensi '.$kelas->paralel.' hari ini berhasil disimpan & dikunci. Siswa yang belum discan ditetapkan Alpa.',
            ]);
        }

        return back()->with('success', 'Presensi kelas '.$kelas->paralel.' berhasil disimpan dan dikunci.');
    }

    /**
     * Update Status Cepat (Hadirkan Manual, Tetapkan Alpa, Ubah Status Siswa)
     */
    public function updateStatusCepat(Request $request)
    {
        // Hadir tidak boleh di-set manual di sini — kehadiran hanya dicatat
        // lewat scan QR / input kode QR (endpoint store/catatScan).
        $data = $request->validate([
            'id_siswa' => 'required|exists:siswa,id_siswa',
            'status' => 'required|in:Izin,Sakit,Alpa',
            'tanggal' => 'nullable|date|before_or_equal:today',
            'keterangan' => 'nullable|string|max:255',
            'berkas_surat' => [
                'nullable',
                'file',
                'max:5120',
                function (string $attribute, mixed $value, \Closure $fail) {
                    if (! $value) {
                        return;
                    }

                    $ext = strtolower((string) $value->getClientOriginalExtension());
                    $allowedExt = ['jpg', 'jpeg', 'png', 'gif', 'webp', 'pdf', 'doc', 'docx'];
                    if (! in_array($ext, $allowedExt, true)) {
                        $fail('Format surat harus berupa gambar (JPG, PNG, WEBP), PDF, atau DOCX.');

                        return;
                    }

                    $mime = '';
                    $pathname = $value->getPathname();
                    if ($pathname !== '' && is_file($pathname)) {
                        if (is_readable($pathname)) {
                            $mime = strtolower((string) $value->getMimeType());
                        } elseif (function_exists('finfo_open')) {
                            $finfo = @finfo_open(FILEINFO_MIME_TYPE);
                            if ($finfo) {
                                $mime = strtolower((string) @finfo_file($finfo, $pathname));
                                @finfo_close($finfo);
                            }
                        }
                    }
                    $allowedMimesByExt = [
                        'jpg' => ['image/jpeg', 'image/pjpeg'],
                        'jpeg' => ['image/jpeg', 'image/pjpeg'],
                        'png' => ['image/png'],
                        'gif' => ['image/gif'],
                        'webp' => ['image/webp'],
                        'pdf' => ['application/pdf', 'application/x-pdf'],
                        'doc' => ['application/msword', 'application/vnd.ms-office', 'application/cdfv2'],
                        'docx' => [
                            'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
                            'application/zip',
                        ],
                    ];

                    if ($mime !== '' && ! in_array($mime, $allowedMimesByExt[$ext] ?? [], true)) {
                        $fail('Isi file surat tidak sesuai dengan format gambar, PDF, atau DOCX yang diizinkan.');
                    }
                },
            ],
        ], [
            'berkas_surat.file' => 'Lampiran surat tidak valid.',
            'berkas_surat.max' => 'Ukuran file surat maksimal 5MB.',
        ]);

        $tanggal = $data['tanggal'] ?? today()->toDateString();

        // Presensi kelas yang sudah dikunci tidak bisa diubah lagi.
        $siswa = Siswa::with('kelas')->find($data['id_siswa']);
        if ($this->absensiService->isTerkunci($tanggal, $siswa?->id_kelas)) {
            return response()->json([
                'status' => 'terkunci',
                'message' => 'Presensi '.$siswa->kelas->paralel.' tanggal tersebut sudah dikunci — status tidak dapat diubah.',
            ], 423);
        }

        $absenSebelumnya = Absen::where('id_siswa', $siswa->id_siswa)
            ->whereDate('tanggal', $tanggal)
            ->first();

        $hasUploadedFile = $request->hasFile('berkas_surat');
        $hasExistingFile = ! empty($absenSebelumnya?->berkas_surat);
        $keteranganInput = trim((string) ($data['keterangan'] ?? ''));

        // Izin & Sakit wajib disertai unggahan surat (atau keterangan manual dari rekap admin).
        if (in_array($data['status'], ['Izin', 'Sakit'], true)
            && ! $hasUploadedFile
            && ! $hasExistingFile
            && $keteranganInput === ''
        ) {
            return response()->json([
                'status' => 'error',
                'message' => 'Surat '.strtolower($data['status']).' wajib diunggah (gambar, PDF, atau DOCX).',
            ], 422);
        }

        $guruId = $this->absensiService->guruPencatatId();
        $waktu = now();
        $statusSebelumnya = $absenSebelumnya?->status;
        $keteranganSebelumnya = $absenSebelumnya?->keterangan;
        $berkasPath = $absenSebelumnya?->berkas_surat;

        if ($hasUploadedFile) {
            if ($berkasPath && Storage::disk('public')->exists($berkasPath)) {
                Storage::disk('public')->delete($berkasPath);
            }
            $uploaded = $request->file('berkas_surat');
            $ext = strtolower((string) $uploaded->getClientOriginalExtension());
            $berkasPath = $uploaded->storeAs('surat_izin', Str::random(40).'.'.$ext, 'public');
            $keterangan = $keteranganInput !== ''
                ? $keteranganInput
                : 'Surat '.$data['status'].': '.Str::limit($uploaded->getClientOriginalName(), 200, '...');
        } elseif ($data['status'] === 'Alpa') {
            if ($berkasPath && Storage::disk('public')->exists($berkasPath)) {
                Storage::disk('public')->delete($berkasPath);
            }
            $berkasPath = null;
            $keterangan = $keteranganInput !== '' ? $keteranganInput : 'Alpa tanpa keterangan';
        } else {
            $keterangan = $keteranganInput !== ''
                ? $keteranganInput
                : ($berkasPath ? 'Surat '.$data['status'].' terlampir' : $data['status']);
        }

        $payload = [
            'id_guru' => $guruId,
            'status' => $data['status'],
            'keterangan' => $keterangan,
            'berkas_surat' => $berkasPath,
            'metode' => 'manual_guru',
            'waktu_absen' => $waktu,
        ];

        if ($absenSebelumnya) {
            $absenSebelumnya->update($payload);
        } else {
            Absen::create(array_merge([
                'id_siswa' => $data['id_siswa'],
                'tanggal' => $tanggal,
            ], $payload));
        }

        $perluNotifikasi = ! $absenSebelumnya
            || $statusSebelumnya !== $data['status']
            || $keteranganSebelumnya !== $keterangan
            || $hasUploadedFile;

        if ($perluNotifikasi) {
            $idKelas = (int) $siswa->id_kelas;
            $idSiswa = (int) $siswa->id_siswa;
            $namaSiswa = $siswa->nama_siswa;
            $statusBaru = $data['status'];
            $metadata = [
                'id_siswa' => $idSiswa,
                'id_kelas' => $idKelas,
                'status' => $statusBaru,
                'tanggal' => $tanggal,
            ];

            // Notifikasi tidak boleh menahan respons simpan absensi.
            app()->terminating(function () use ($idKelas, $namaSiswa, $statusBaru, $metadata): void {
                $this->kirimAbsensiPenting(
                    $idKelas,
                    'status_absensi_berubah',
                    'Status absensi siswa berubah',
                    "Status absensi {$namaSiswa} berubah menjadi {$statusBaru}.",
                    $metadata,
                );
            });
        }

        return response()->json([
            'status' => 'ok',
            'success' => true,
            'message' => "Status presensi {$siswa->nama_siswa} diperbarui menjadi {$data['status']}.",
            'siswa' => [
                'id_siswa' => $siswa->id_siswa,
                'nama' => $siswa->nama_siswa,
                'status' => $data['status'],
                'jam' => $waktu->format('H.i').' WIB',
                'keterangan' => $keterangan,
                'berkas_surat' => $berkasPath,
                'metode' => 'manual_guru',
            ],
        ]);
    }

    /**
     * Endpoint Scan QR
     */
    public function store(Request $request)
    {
        $data = $request->validate([
            'kode' => 'required|string|max:50',
            'metode' => 'nullable|in:scan,manual',
        ]);

        // Presensi kelas yang sudah dikunci tidak bisa menerima scan baru.
        $barcodeAwal = $this->absensiService->resolusiBarcode($data['kode']);
        $siswaAwal = $barcodeAwal?->siswa;
        if ($siswaAwal && $this->absensiService->isTerkunci(today()->toDateString(), $siswaAwal->id_kelas)) {
            return response()->json([
                'status' => 'terkunci',
                'message' => 'Presensi '.$siswaAwal->kelas->paralel.' hari ini sudah dikunci — scan tidak dapat dicatat lagi.',
            ], 423);
        }

        $metode = ($data['metode'] ?? 'scan') === 'manual' ? 'manual_guru' : 'scan_qr';
        $hasil = $this->absensiService->catatScan($data['kode'], null, $metode);

        if ($hasil['hasil'] === 'tidak_dikenal') {
            return response()->json([
                'status' => 'tidak_dikenal',
                'message' => $hasil['message'],
            ], 404);
        }

        if ($hasil['hasil'] === 'diluar_jam') {
            return response()->json([
                'status' => 'diluar_jam',
                'success' => false,
                'message' => $hasil['message'],
                'batas_tutup' => $hasil['batas_tutup'] ?? null,
                'jam' => $hasil['jam'] ?? null,
            ], 422);
        }

        if ($hasil['hasil'] === 'duplikat') {
            return response()->json([
                'status' => 'duplikat',
                'success' => false,
                'message' => $hasil['message'],
            ], 200);
        }

        if (($hasil['statusTampil'] ?? null) === 'Terlambat' || ($hasil['upgrade'] ?? false)) {
            $siswa = $hasil['siswa'];
            $status = $hasil['upgrade'] ? 'hadir_dari_alpa' : 'terlambat';
            $pesan = $hasil['upgrade']
                ? "Absensi {$siswa->nama_siswa} diperbarui dari Alpa menjadi Hadir melalui pemindaian QR."
                : "Absensi {$siswa->nama_siswa} tercatat terlambat melalui pemindaian QR.";
            $this->kirimAbsensiPenting(
                (int) $siswa->id_kelas,
                'absensi_qr_penting',
                'Perubahan penting absensi',
                $pesan,
                [
                    'id_siswa' => $siswa->id_siswa,
                    'id_kelas' => $siswa->id_kelas,
                    'status' => $status,
                    'tanggal' => today()->toDateString(),
                ],
            );
        }

        return response()->json([
            'status' => 'ok',
            'success' => true,
            'message' => $hasil['message'],
            'siswa' => [
                'id' => $hasil['siswa']->id_siswa,
                'nama' => $hasil['siswa']->nama_siswa,
                'nisn' => $hasil['siswa']->nisn,
                'kelas' => $hasil['siswa']->nama_kelas,
            ],
            'jam' => $hasil['jam'],
            'statusAbsen' => $hasil['statusTampil'],
            'keterangan' => $hasil['keterangan'],
            'metode' => $metode,
        ]);
    }

    private function kirimAbsensiPenting(int $idRooms, string $jenis, string $judul, string $pesan, array $metadata): void
    {
        $idGuruPelaku = session('user_type') === 'guru' ? (int) session('user_id') : null;
        $guru = $this->notifikasiService->guruUntukKelas($idRooms, $idGuruPelaku);
        $this->notifikasiService->kirim(
            $guru,
            $jenis,
            $judul,
            $pesan,
            route('guru.absen.index', [], false),
            $metadata,
        );

        $idAdminPelaku = session('user_type') === 'admin' ? (int) session('user_id') : null;
        $admins = $this->notifikasiService->adminLain($idAdminPelaku);
        $this->notifikasiService->kirim(
            $admins,
            $jenis,
            $judul,
            $pesan,
            route('absensi.rekap', [], false),
            $metadata,
        );
    }
}
