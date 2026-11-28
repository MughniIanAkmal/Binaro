<?php

namespace App\Features\Controllers\Guru;

use App\Features\Controllers\Controller;
use App\Features\Models\Absen;
use App\Features\Models\AbsensiKunci;
use App\Features\Models\Guru;
use App\Features\Models\Kelas;
use App\Features\Models\Siswa;
use App\Features\Services\AbsensiService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AbsenScanController extends Controller
{
    public function __construct(private AbsensiService $absensiService) {}

    public function index(Request $request)
    {
        $selectedDate = $request->input('tanggal', today()->toDateString());
        $today = $selectedDate;
        $guru = Guru::find(session('user_id')) ?? Guru::first();

        // Kelas dinamis: default kelas yang di-lock guru, bisa diganti via
        // dropdown kalau guru tidak di-lock. Tidak ada lagi hardcode 4B.
        $kelasId = (int) $request->input('id_rooms', $guru?->lockedKelasId() ?? 0);
        $kelas = $kelasId ? Kelas::find($kelasId) : Kelas::orderBy('tingkat')->orderBy('pararel')->first();
        $kelasId = $kelas?->id_rooms;

        // Dropdown kelas: guru yang di-lock hanya melihat kelasnya.
        $kelasList = ($guru?->lockedKelasId())
            ? Kelas::where('id_rooms', $guru->lockedKelasId())->orderBy('pararel')->get()
            : Kelas::orderBy('tingkat')->orderBy('pararel')->get();

        // Siswa kelas ini — tanpa fallback campur kelas.
        $siswas = Siswa::with('kelas', 'barcode')
            ->when($kelasId, fn ($q) => $q->where('id_rooms', $kelasId))
            ->orderBy('nm_siswa')->get();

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
                'nama' => $s->nm_siswa,
                'nisn' => $s->nisn,
                'kelas' => $s->nama_kelas,
                'status' => $status,
                'jam' => $jam,
                'keterangan' => $keterangan,
                'metode' => $metode,
                'berkas_surat' => $absen ? $absen->berkas_surat : null,
                'is_new' => $absen && $absen->waktu_absen && Carbon::parse($absen->waktu_absen)->diffInMinutes(now()) <= 2,
                'barcode' => $s->barcode ? $s->barcode->kode_barcode : ('BIN-'.$s->nisn),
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
        $absenTerakhir = $hariIni->first(fn ($a) => $a->siswa && $a->siswa->id_rooms === $kelasId);
        $terakhirPindai = $absenTerakhir ? $daftarKehadiran->firstWhere('id_siswa', $absenTerakhir->id_siswa) : null;

        $tercatatCount = $hariIni->count();
        $tanggalAbsen = today()->translatedFormat('d F Y');

        // Status kunci finalisasi dari database (per tanggal + kelas)
        $absensiKunci = AbsensiKunci::with('guru')
            ->where('tanggal', $today)
            ->when($kelasId, fn ($q) => $q->where('id_rooms', $kelasId))
            ->first();
        $isLocked = (bool) $absensiKunci;

        $daftarNama = $siswas->map(fn ($s) => [
            'id' => $s->id_siswa,
            'nama' => $s->nm_siswa,
            'nisn' => $s->nisn,
            'kelas' => $s->nama_kelas,
        ])->values();

        // Rekap presensi bulanan sungguhan untuk kelas ini (data nyata, bukan demo).
        $bulan = (int) $request->input('bulan', now()->month);
        $bulan = max(1, min(12, $bulan));
        $tahun = (int) $request->input('tahun', now()->year);
        $rekapBulananData = $this->hitungRekapBulanan($kelasId, $bulan, $tahun);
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
     * Hitung rekap presensi bulanan satu kelas (dipakai halaman scan & endpoint JSON).
     */
    private function hitungRekapBulanan(?int $kelasId, int $bulan, int $tahun): array
    {
        $mulaiBulan = Carbon::create($tahun, $bulan, 1)->startOfDay();
        $akhirBulan = (clone $mulaiBulan)->endOfMonth();
        if ($akhirBulan->gt(now())) {
            $akhirBulan = now()->endOfDay();
        }

        $absenBulanan = collect();
        $hariTercatat = 0;
        if ($kelasId) {
            $absenBulanan = Absen::whereHas('siswa', fn ($q) => $q->where('id_rooms', $kelasId))
                ->whereBetween('tanggal', [$mulaiBulan->toDateString(), $akhirBulan->toDateString()])
                ->get();
            $hariTercatat = $absenBulanan->pluck('tanggal')
                ->map(fn ($t) => $t instanceof Carbon ? $t->toDateString() : (string) $t)
                ->unique()->count();
        }

        $siswas = Siswa::where('id_rooms', $kelasId)->orderBy('nm_siswa')->get();
        $rekap = $siswas->map(function ($s) use ($absenBulanan, $hariTercatat) {
            $rows = $absenBulanan->where('id_siswa', $s->id_siswa);
            $hadir = $rows->where('status', 'Hadir')->count();
            $izin = $rows->where('status', 'Izin')->count();
            $sakit = $rows->where('status', 'Sakit')->count();
            $alpa = $rows->where('status', 'Alpa')->count();
            $persen = $hariTercatat > 0 ? round($hadir / $hariTercatat * 100) : 0;

            return [
                'nama' => $s->nm_siswa,
                'nisn' => $s->nisn,
                'hadir' => $hadir,
                'izin' => $izin,
                'sakit' => $sakit,
                'alpa' => $alpa,
                'persen' => $persen,
            ];
        })->sortBy('nama')->values();

        return [
            'rekap' => $rekap,
            'hari_tercatat' => $hariTercatat,
            'bulan_nama' => Carbon::create($tahun, $bulan, 1)->locale('id')->translatedFormat('F Y'),
        ];
    }

    /**
     * Endpoint JSON rekap bulanan — dipakai modal "Lihat Rekap 1 Bulan Penuh"
     * agar ganti bulan tidak perlu me-reload halaman.
     */
    public function rekapBulanan(Request $request)
    {
        $data = $request->validate([
            'id_rooms' => 'nullable|integer|exists:kelas,id_rooms',
            'bulan' => 'nullable|integer|min:1|max:12',
            'tahun' => 'nullable|integer|min:2000|max:2100',
        ]);

        $kelasId = $data['id_rooms'] ?? Guru::find(session('user_id'))?->lockedKelasId();
        $hasil = $this->hitungRekapBulanan($kelasId ? (int) $kelasId : null, (int) ($data['bulan'] ?? now()->month), (int) ($data['tahun'] ?? now()->year));

        return response()->json([
            'status' => 'ok',
            'bulan_nama' => $hasil['bulan_nama'],
            'hari_tercatat' => $hasil['hari_tercatat'],
            'rekap' => $hasil['rekap'],
        ]);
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

        $idRooms = (int) ($request->input('id_rooms') ?: ($guru?->lockedKelasId() ?? 0));
        $kelas = $idRooms ? Kelas::find($idRooms) : Kelas::orderBy('tingkat')->orderBy('pararel')->first();
        if (! $kelas) {
            return response()->json([
                'status' => 'error',
                'message' => 'Kelas tidak ditemukan — presensi tidak bisa dikunci.',
            ], 422);
        }

        // Siswa kelas ini yang belum discan langsung menjadi Alpa saat dikunci.
        $this->absensiService->ensureAlphaOtomatis($today, $kelas->id_rooms);

        AbsensiKunci::updateOrCreate(
            ['tanggal' => $today, 'id_rooms' => $kelas->id_rooms],
            ['id_guru' => $guru?->id_guru, 'kunci_pada' => now()]
        );

        if ($request->wantsJson()) {
            return response()->json([
                'status' => 'ok',
                'success' => true,
                'message' => 'Presensi '.$kelas->pararel.' hari ini berhasil disimpan & dikunci. Siswa yang belum discan ditetapkan Alpa.',
            ]);
        }

        return back()->with('success', 'Presensi kelas '.$kelas->pararel.' berhasil disimpan dan dikunci.');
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
            'berkas_surat' => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:5120',
        ]);

        $tanggal = $data['tanggal'] ?? today()->toDateString();

        // Presensi kelas yang sudah dikunci tidak bisa diubah lagi.
        $siswa = Siswa::find($data['id_siswa']);
        if ($this->absensiService->isTerkunci($tanggal, $siswa?->id_rooms)) {
            return response()->json([
                'status' => 'terkunci',
                'message' => 'Presensi '.$siswa->kelas->pararel.' tanggal tersebut sudah dikunci — status tidak dapat diubah.',
            ], 423);
        }

        // Izin & Sakit wajib disertai alasan/keterangan.
        if (in_array($data['status'], ['Izin', 'Sakit']) && trim((string) ($data['keterangan'] ?? '')) === '') {
            return response()->json([
                'status' => 'error',
                'message' => 'Keterangan wajib diisi untuk status '.$data['status'].'. Jelaskan alasan siswa.',
            ], 422);
        }

        $guruId = $this->absensiService->guruPencatatId();
        $waktu = now();

        $keterangan = $data['keterangan'] ?? $data['status'];

        $payload = [
            'id_guru' => $guruId,
            'status' => $data['status'],
            'keterangan' => $keterangan,
            'metode' => 'manual_guru',
            'waktu_absen' => $waktu,
        ];

        if ($request->hasFile('berkas_surat')) {
            $payload['berkas_surat'] = $request->file('berkas_surat')->store('surat_izin', 'public');
        }

        Absen::updateOrCreate(
            [
                'id_siswa' => $data['id_siswa'],
                'tanggal' => $tanggal,
            ],
            $payload
        );

        return response()->json([
            'status' => 'ok',
            'success' => true,
            'message' => "Status presensi {$siswa->nm_siswa} diperbarui menjadi {$data['status']}.",
            'siswa' => [
                'id_siswa' => $siswa->id_siswa,
                'nama' => $siswa->nm_siswa,
                'status' => $data['status'],
                'jam' => $waktu->format('H.i').' WIB',
                'keterangan' => $keterangan,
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
        if ($siswaAwal && $this->absensiService->isTerkunci(today()->toDateString(), $siswaAwal->id_rooms)) {
            return response()->json([
                'status' => 'terkunci',
                'message' => 'Presensi '.$siswaAwal->kelas->pararel.' hari ini sudah dikunci — scan tidak dapat dicatat lagi.',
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

        if ($hasil['hasil'] === 'duplikat') {
            return response()->json([
                'status' => 'duplikat',
                'success' => false,
                'message' => $hasil['message'],
            ], 200);
        }

        return response()->json([
            'status' => 'ok',
            'success' => true,
            'message' => $hasil['message'],
            'siswa' => [
                'id' => $hasil['siswa']->id_siswa,
                'nama' => $hasil['siswa']->nm_siswa,
                'nisn' => $hasil['siswa']->nisn,
                'kelas' => $hasil['siswa']->nama_kelas,
            ],
            'jam' => $hasil['jam'],
            'statusAbsen' => $hasil['statusTampil'],
            'keterangan' => $hasil['keterangan'],
            'metode' => $metode,
        ]);
    }

}
