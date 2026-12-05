<?php

namespace App\Http\Controllers;

use App\Models\Absen;
use App\Models\AbsensiSetting;
use App\Models\Guru;
use App\Models\Kelas;
use App\Models\Siswa;
use App\Services\AbsensiService;
use App\Services\NotifikasiService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AbsensiController extends Controller
{
    public function __construct(
        private AbsensiService $absensiService,
        private NotifikasiService $notifikasiService,
    ) {}

    public function rekap(Request $request)
    {
        $guru = Guru::find(session('user_id'));
        $selectedDate = $request->input('tanggal', now()->toDateString());
        $selectedKelas = $request->input('id_kelas');
        $selectedStatus = $request->input('status');

        // Alpha otomatis untuk hari ini (lewat batas tutup) & hari lalu
        $this->absensiService->ensureAlphaOtomatis($selectedDate);

        // Status finalisasi (kunci) untuk tanggal+kelas yang sedang dilihat
        $isTerkunciRekap = $this->absensiService->isTerkunci($selectedDate, $selectedKelas ? (int) $selectedKelas : null);

        $totalSiswa = Siswa::when($selectedKelas, fn ($q) => $q->where('id_kelas', $selectedKelas))->count();

        $absensToday = Absen::whereDate('tanggal', $selectedDate)
            ->when($selectedKelas, fn ($q) => $q->whereHas('siswa', fn ($s) => $s->where('id_kelas', $selectedKelas)))
            ->get();

        $hadir = $absensToday->where('status', 'Hadir')->count();
        $izin = $absensToday->where('status', 'Izin')->count();
        $sakit = $absensToday->where('status', 'Sakit')->count();
        $alpa = $absensToday->where('status', 'Alpa')->count();
        $persentase = $totalSiswa > 0 ? round(($hadir / $totalSiswa) * 100, 1) : 0;

        $summary = [
            'total_siswa' => $totalSiswa,
            'hadir' => $hadir,
            'izin' => $izin,
            'sakit' => $sakit,
            'alpa' => $alpa,
            'persentase' => $persentase,
        ];

        $query = Siswa::with('kelas')
            ->join('absen', function ($join) use ($selectedDate) {
                $join->on('siswa.id_siswa', '=', 'absen.id_siswa')->whereDate('absen.tanggal', $selectedDate);
            })
            ->leftJoin('guru as pencatat', 'absen.id_guru', '=', 'pencatat.id_guru')
            ->leftJoin('kelas', 'siswa.id_kelas', '=', 'kelas.id_kelas')
            ->select([
                'siswa.id_siswa', 'siswa.nama_siswa', 'siswa.nisn', 'siswa.id_kelas',
                'kelas.paralel as nama_kelas', 'absen.id_absen', 'absen.metode',
                'absen.status', 'absen.keterangan', 'absen.waktu_absen', 'pencatat.nama_guru as nama_guru_pencatat',
            ]);

        if ($selectedKelas) {
            $query->where('siswa.id_kelas', $selectedKelas);
        }
        if ($selectedStatus) {
            $query->where('absen.status', $selectedStatus);
        }

        $siswaList = $query->orderBy('siswa.nama_siswa')->paginate(20)->withQueryString();

        $alpaAlertSiswaIds = Absen::where('status', 'Alpa')
            ->where('tanggal', '>=', now()->subDays(7)->toDateString())
            ->selectRaw('id_siswa, count(*) as total')
            ->groupBy('id_siswa')->having('total', '>', 2)->pluck('id_siswa')->toArray();

        $kelasList = Kelas::all();

        return view('admin.absensi.rekap', compact('summary', 'siswaList', 'kelasList', 'selectedDate', 'selectedKelas', 'selectedStatus', 'alpaAlertSiswaIds', 'guru', 'isTerkunciRekap'));
    }

    /**
     * Ekspor rekap absensi ke format CSV (bisa dibuka di Excel).
     */
    public function exportExcel(Request $request)
    {
        $guru = Guru::find(session('user_id'));
        $selectedDate = $request->input('tanggal', now()->toDateString());
        $selectedKelas = $request->input('id_kelas');
        $selectedStatus = $request->input('status');

        $this->absensiService->ensureAlphaOtomatis($selectedDate);

        $query = Siswa::with('kelas')
            ->join('absen', function ($join) use ($selectedDate) {
                $join->on('siswa.id_siswa', '=', 'absen.id_siswa')->whereDate('absen.tanggal', $selectedDate);
            })
            ->leftJoin('guru as pencatat', 'absen.id_guru', '=', 'pencatat.id_guru')
            ->leftJoin('kelas', 'siswa.id_kelas', '=', 'kelas.id_kelas')
            ->select([
                'siswa.id_siswa', 'siswa.nama_siswa', 'siswa.nisn', 'siswa.id_kelas',
                'kelas.paralel as nama_kelas', 'absen.metode',
                'absen.status', 'absen.keterangan', 'absen.waktu_absen',
                'pencatat.nama_guru as nama_guru_pencatat',
            ]);

        if ($selectedKelas) {
            $query->where('siswa.id_kelas', $selectedKelas);
        }
        if ($selectedStatus) {
            $query->where('absen.status', $selectedStatus);
        }

        $rows = $query->orderBy('siswa.nama_siswa')->get();

        $namaKelas = Kelas::find($selectedKelas)?->paralel ?? 'Semua Kelas';
        $filename = "Rekap_Absensi_{$namaKelas}_".str_replace('-', '', $selectedDate).'.csv';

        $headers = [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
            'Pragma' => 'no-cache',
            'Cache-Control' => 'must-revalidate, post-check=0, pre-check=0',
            'Expires' => '0',
        ];

        return new StreamedResponse(function () use ($rows, $selectedDate) {
            $output = fopen('php://output', 'w');
            fprintf($output, chr(0xEF).chr(0xBB).chr(0xBF));

            fputcsv($output, ['REKAPITULASI ABSENSI SISWA']);
            fputcsv($output, ['Tanggal', Carbon::parse($selectedDate)->translatedFormat('l, d F Y')]);
            fputcsv($output, []);

            fputcsv($output, [
                'No', 'NISN', 'Nama Siswa', 'Kelas', 'Status',
                'Jam Masuk', 'Guru Pencatat', 'Metode', 'Keterangan',
            ]);

            $no = 1;
            foreach ($rows as $row) {
                fputcsv($output, [
                    $no++,
                    "'".$row->nisn,
                    $row->nama_siswa,
                    $row->nama_kelas ?? '-',
                    $row->status,
                    $row->waktu_absen ? Carbon::parse($row->waktu_absen)->format('H:i:s') : '-',
                    $row->nama_guru_pencatat ?? '-',
                    $row->metode === 'scan_qr' ? 'Scan QR' : 'Manual',
                    $row->keterangan ?? '-',
                ]);
            }

            fclose($output);
        }, 200, $headers);
    }

    /**
     * Cetak rekap absensi ke halaman HTML yang siap dicetak sebagai PDF.
     * Menggunakan view dedicated untuk print dengan styling minimal.
     */
    public function exportPdf(Request $request)
    {
        $guru = Guru::find(session('user_id'));
        $selectedDate = $request->input('tanggal', now()->toDateString());
        $selectedKelas = $request->input('id_kelas');
        $selectedStatus = $request->input('status');

        $this->absensiService->ensureAlphaOtomatis($selectedDate);

        $totalSiswa = Siswa::when($selectedKelas, fn ($q) => $q->where('id_kelas', $selectedKelas))->count();
        $absensToday = Absen::whereDate('tanggal', $selectedDate)
            ->when($selectedKelas, fn ($q) => $q->whereHas('siswa', fn ($s) => $s->where('id_kelas', $selectedKelas)))
            ->get();

        $hadir = $absensToday->where('status', 'Hadir')->count();
        $izin = $absensToday->where('status', 'Izin')->count();
        $sakit = $absensToday->where('status', 'Sakit')->count();
        $alpa = $absensToday->where('status', 'Alpa')->count();

        $query = Siswa::with('kelas')
            ->join('absen', function ($join) use ($selectedDate) {
                $join->on('siswa.id_siswa', '=', 'absen.id_siswa')->whereDate('absen.tanggal', $selectedDate);
            })
            ->leftJoin('guru as pencatat', 'absen.id_guru', '=', 'pencatat.id_guru')
            ->leftJoin('kelas', 'siswa.id_kelas', '=', 'kelas.id_kelas')
            ->select([
                'siswa.id_siswa', 'siswa.nama_siswa', 'siswa.nisn', 'siswa.id_kelas',
                'kelas.paralel as nama_kelas', 'absen.metode',
                'absen.status', 'absen.keterangan', 'absen.waktu_absen',
                'pencatat.nama_guru as nama_guru_pencatat',
            ]);

        if ($selectedKelas) {
            $query->where('siswa.id_kelas', $selectedKelas);
        }
        if ($selectedStatus) {
            $query->where('absen.status', $selectedStatus);
        }

        $rows = $query->orderBy('siswa.nama_siswa')->get();

        return view('admin.absensi.rekap_pdf', compact(
            'rows', 'selectedDate', 'selectedKelas', 'selectedStatus',
            'totalSiswa', 'hadir', 'izin', 'sakit', 'alpa', 'guru'
        ));
    }

    /**
     * Halaman pengaturan jam absen lama. Sekarang pengaturan berupa pop-up di
     * halaman Presensi Siswa / QR & Absensi, jadi URL lama dialihkan ke sana
     * dengan penanda agar modalnya langsung terbuka.
     */
    public function settingsView()
    {
        return redirect()
            ->route('admin.qr_absensi.index', ['open_settings' => 1])
            ->with('info', 'Pengaturan jam absen sekarang tersedia sebagai pop-up di halaman QR & Absensi.');
    }

    public function updateSettings(Request $request)
    {
        $request->validate([
            'batas_awal' => 'required|date_format:H:i',
            'batas_tepat' => 'required|date_format:H:i',
            'batas_tutup' => 'required|date_format:H:i',
        ], [
            'batas_awal.required' => 'Jam awal wajib diisi.',
            'batas_tepat.required' => 'Jam tepat waktu wajib diisi.',
            'batas_tutup.required' => 'Jam tutup sekolah wajib diisi.',
        ]);

        $awal = strtotime($request->batas_awal);
        $tepat = strtotime($request->batas_tepat);
        $tutup = strtotime($request->batas_tutup);

        if ($awal >= $tepat) {
            return back()->withInput()->withErrors(['batas_tepat' => 'Batas jam tepat waktu harus lebih lambat dari batas datang lebih awal.'])->with('error', 'Batas jam tepat waktu harus lebih lambat dari batas datang lebih awal.');
        }

        if ($tepat >= $tutup) {
            return back()->withInput()->withErrors(['batas_tutup' => 'Jam tutup sekolah harus lebih lambat dari batas jam tepat waktu.'])->with('error', 'Jam tutup sekolah harus lebih lambat dari batas jam tepat waktu.');
        }

        $pengaturanLama = [
            'batas_awal' => AbsensiSetting::get('batas_awal', '07:00'),
            'batas_tepat' => AbsensiSetting::get('batas_tepat', '08:00'),
            'batas_tutup' => AbsensiSetting::get('batas_tutup', '12:00'),
        ];
        $pengaturanBaru = [
            'batas_awal' => $request->batas_awal,
            'batas_tepat' => $request->batas_tepat,
            'batas_tutup' => $request->batas_tutup,
        ];

        AbsensiSetting::set('batas_awal', $request->batas_awal);
        AbsensiSetting::set('batas_tepat', $request->batas_tepat);
        AbsensiSetting::set('batas_tutup', $request->batas_tutup);

        if ($pengaturanLama !== $pengaturanBaru) {
            $idAdminPelaku = session('user_type') === 'admin' ? (int) session('user_id') : null;

            // Ringkasan perubahan per-kunci (lama → baru) supaya pesan
            // yang dikirim ke guru menjelaskan apa yang berubah, bukan
            // sekadar "ada perubahan".
            $perubahan = [];
            foreach ($pengaturanBaru as $kunci => $baru) {
                $lama = $pengaturanLama[$kunci] ?? null;
                if ($lama !== $baru) {
                    $perubahan[$kunci] = ['lama' => $lama, 'baru' => $baru];
                }
            }

            $metadata = array_merge($pengaturanBaru, ['perubahan' => $perubahan]);

            // Notifikasi ke admin lain (admin yang mengubah tidak diberi
            // notifikasi untuk aksinya sendiri).
            $this->notifikasiService->kirim(
                $this->notifikasiService->adminLain($idAdminPelaku),
                'pengaturan_absensi_diubah',
                'Pengaturan absensi berubah',
                'Jam operasional absensi sekolah telah diperbarui.',
                route('admin.qr_absensi.index', [], false),
                $metadata,
            );

            // Notifikasi ke semua guru karena perubahan jam absensi
            // langsung memengaruhi alur scan mereka. Pesan menyebut
            // kunci yang berubah agar guru tahu efek praktisnya.
            $pesanGuru = empty($perubahan)
                ? 'Jam operasional absensi sekolah telah diperbarui.'
                : 'Pengaturan jam absensi berubah: '.collect($perubahan)
                    ->map(fn (array $p, string $k) => "{$k} {$p['lama']} → {$p['baru']}")
                    ->join('; ');

            $this->notifikasiService->kirim(
                $this->notifikasiService->semuaGuru(),
                'pengaturan_absensi_diubah',
                'Jam absensi diperbarui',
                $pesanGuru,
                route('guru.absen.index', [], false),
                $metadata,
            );
        }

        // Kembali ke halaman tempat modal dibuka agar admin tetap di konteks tabel.
        return back()->with('success', 'Pengaturan jam absensi & jam operasional sekolah berhasil disimpan.');
    }
}
