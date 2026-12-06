<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Barcode;
use App\Models\Kelas;
use App\Models\Siswa;
use App\Services\NotifikasiService;
use Illuminate\Http\Request;

class BarcodeSiswaController extends Controller
{
    public function __construct(private readonly NotifikasiService $notifikasiService) {}

    public function index(Request $request)
    {
        $siswas = Siswa::with('barcode', 'kelas')
            ->when($request->q, function ($query, $q) {
                $query->where(function ($w) use ($q) {
                    $w->where('nama_siswa', 'like', "%{$q}%")
                        ->orWhere('nisn', 'like', "%{$q}%");
                });
            })
            ->when($request->kelas, fn ($query, $kelas) => $query->whereHas('kelas', function ($q) use ($kelas) {
                $q->where('paralel', $kelas);
            }))
            ->orderBy('id_kelas')
            ->orderBy('nama_siswa')
            ->paginate(15)
            ->withQueryString();

        return view('admin.qr_siswa.index', [
            'siswas' => $siswas,
            'total' => Siswa::count(),
            'sudah' => Barcode::count(),
            'daftarKelas' => Kelas::query()
                ->select('paralel')
                ->distinct()
                ->orderBy('paralel')
                ->pluck('paralel'),
        ]);
    }

    /** Buat QR untuk satu siswa (aman ditekan berulang: tidak membuat ganda). */
    public function store(Siswa $siswa)
    {
        $barcode = Barcode::firstOrCreate(
            ['id_siswa' => $siswa->id_siswa],
            ['kode_barcode' => Barcode::buatKodeUnik($siswa->nisn)]
        );

        if ($barcode->wasRecentlyCreated) {
            $this->kirimKepadaAdmin(
                'qr_siswa_dibuat',
                'QR siswa dibuat',
                "QR untuk siswa {$siswa->nama_siswa} berhasil dibuat.",
                ['id_siswa' => $siswa->id_siswa],
            );
        }

        return back()->with('success', "QR code untuk {$siswa->nama_siswa} berhasil dibuat.");
    }

    /** Buat QR untuk semua siswa yang belum punya. */
    public function storeAll()
    {
        $dibuat = 0;

        Siswa::doesntHave('barcode')->get()->each(function ($siswa) use (&$dibuat) {
            Barcode::create([
                'id_siswa' => $siswa->id_siswa,
                'kode_barcode' => Barcode::buatKodeUnik($siswa->nisn),
            ]);
            $dibuat++;
        });

        if ($dibuat > 0) {
            $this->kirimKepadaAdmin(
                'qr_siswa_dibuat',
                'QR siswa dibuat',
                "{$dibuat} QR code siswa baru saja dibuat.",
                ['jumlah' => $dibuat],
            );
        }

        return back()->with('success', "{$dibuat} QR code berhasil dibuat.");
    }

    /** Ganti kode (misal kartu hilang). Kode lama otomatis tidak berlaku. */
    public function regenerate(Siswa $siswa)
    {
        Barcode::updateOrCreate(
            ['id_siswa' => $siswa->id_siswa],
            ['kode_barcode' => Barcode::buatKodeUnik($siswa->nisn)]
        );

        $this->kirimKepadaAdmin(
            'qr_siswa_diperbarui',
            'QR siswa diperbarui',
            "Kode QR untuk siswa {$siswa->nama_siswa} telah diganti. Kartu lama tidak lagi berlaku.",
            ['id_siswa' => $siswa->id_siswa],
        );

        return back()->with('success', "Kode baru untuk {$siswa->nama_siswa} dibuat. Kartu lama tidak bisa dipakai lagi.");
    }

    private function kirimKepadaAdmin(string $jenis, string $judul, string $pesan, array $metadata): void
    {
        $idAdminPelaku = session('user_type') === 'admin' ? (int) session('user_id') : null;
        $this->notifikasiService->kirim(
            $this->notifikasiService->adminLain($idAdminPelaku),
            $jenis,
            $judul,
            $pesan,
            route('admin.qr.index', [], false),
            $metadata,
        );
    }

    /** Kartu satu siswa. */
    public function cetak(Siswa $siswa)
    {
        $siswa->load('barcode');
        abort_unless($siswa->barcode, 404, 'Siswa ini belum punya QR code.');

        return view('admin.qr_siswa.cetak', ['siswas' => collect([$siswa])]);
    }

    /** Kartu banyak siswa sekaligus (opsional per kelas: ?kelas=3A). */
    public function cetakKelas(Request $request)
    {
        $siswas = Siswa::has('barcode')
            ->with('barcode', 'kelas')
            ->when($request->kelas, fn ($query, $kelas) => $query->whereHas('kelas', function ($q) use ($kelas) {
                $q->where('paralel', $kelas);
            }))
            ->orderBy('id_kelas')
            ->orderBy('nama_siswa')
            ->get();

        return view('admin.qr_siswa.cetak', compact('siswas'));
    }
}
