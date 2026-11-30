<?php

namespace App\Http\Controllers\Guru;

use App\Http\Controllers\Controller;
use App\Models\Guru;
use App\Models\Kelas;
use App\Models\MataPelajaran;
use App\Models\Notifikasi;
use App\Models\Pr;
use App\Models\Siswa;
use Carbon\Carbon;
use Illuminate\Http\Request;

class NotifikasiPrController extends Controller
{
    /**
     * Tampilkan halaman utama Kelola Notifikasi & PR (Dashboard CRUD).
     */
    public function index(Request $request)
    {
        $guruId = session('user_id');
        $guru = $guruId ? Guru::find($guruId) : Guru::first();
        if (! $guru) {
            $guru = Guru::first();
        }

        $search = $request->query('search');
        $mapelFilter = $request->query('mapel_id');
        $dashboardFilter = $request->query('filter');
        $activeTab = $request->query('tab', $dashboardFilter === 'notifications' || $dashboardFilter === 'students' ? 'notifikasi' : 'pr');

        // 1. Query PR
        // Daftar utama hanya menampilkan PR aktif; PR yang tenggatnya sudah
        // lewat masuk ke daftar riwayat (filter=riwayat). filter=all tetap
        // menampilkan semua termasuk riwayat.
        $prQuery = Pr::with(['mataPelajaran', 'guru'])
            ->withCount('notifikasi');

        if ($dashboardFilter === 'riwayat') {
            $prQuery->where('tanggal_tenggat', '<', Carbon::now());
        } elseif ($dashboardFilter !== 'all') {
            // Default & filter=active: hanya PR yang belum lewat tenggat
            $prQuery->where('tanggal_tenggat', '>=', Carbon::now());
        }

        if ($search) {
            $prQuery->where(function ($q) use ($search) {
                $q->where('nama_pr', 'like', "%{$search}%")
                    ->orWhere('deskripsi', 'like', "%{$search}%")
                    ->orWhereHas('mataPelajaran', fn ($m) => $m->where('nama_mapel', 'like', "%{$search}%"));
            });
        }

        if ($mapelFilter) {
            $prQuery->where('id_mapel', $mapelFilter);
        }

        $prs = $prQuery->latest('id_pr')->paginate(8, ['*'], 'pr_page')->withQueryString();

        // 2. Query Log Notifikasi
        $notifikasiQuery = Notifikasi::with(['guru', 'siswa.kelas', 'pr.mataPelajaran']);

        if ($search) {
            $notifikasiQuery->where(function ($q) use ($search) {
                $q->where('pesan', 'like', "%{$search}%")
                    ->orWhereHas('siswa', fn ($s) => $s->where('nama_siswa', 'like', "%{$search}%")->orWhere('nisn', 'like', "%{$search}%"))
                    ->orWhereHas('pr', fn ($p) => $p->where('nama_pr', 'like', "%{$search}%"));
            });
        }

        $notifikasis = $notifikasiQuery->latest('id_notifikasi')->paginate(12, ['*'], 'notif_page')->withQueryString();

        // 2b. Kelompokkan riwayat per batch pengiriman (id_pr + isi pesan sama).
        // Tujuannya: kalau kirim ke 1 kelas, tampil ringkas "Siswa kelas 1A" + tombol popup daftar siswa.
        $grupQuery = Notifikasi::with(['guru', 'siswa.kelas', 'pr.mataPelajaran']);

        if ($search) {
            $grupQuery->where(function ($q) use ($search) {
                $q->where('pesan', 'like', "%{$search}%")
                    ->orWhereHas('siswa', fn ($s) => $s->where('nama_siswa', 'like', "%{$search}%")->orWhere('nisn', 'like', "%{$search}%"))
                    ->orWhereHas('pr', fn ($p) => $p->where('nama_pr', 'like', "%{$search}%"));
            });
        }

        $semuaNotifikasi = $grupQuery->latest('id_notifikasi')->take(500)->get();

        $grupNotifikasi = $semuaNotifikasi->groupBy(function ($n) {
            return ($n->id_pr ?? 0).'||'.trim($n->pesan ?? '');
        })->map(function ($items) {
            $pertama = $items->first();
            $daftarKelas = $items->map(fn ($i) => $i->siswa->kelas->paralel ?? null)->filter()->unique()->values();
            $total = $items->count();
            $dibaca = $items->where('status_baca', 1)->count();
            $waktuKirim = $items->min('created_at');

            if ($total === 1) {
                $label = $pertama->siswa->nama_siswa ?? 'Siswa';
                $subLabel = 'NISN: '.($pertama->siswa->nisn ?? '-').' • '.($pertama->siswa->kelas->paralel ?? 'Kelas');
            } elseif ($daftarKelas->count() === 1) {
                $label = 'Siswa kelas '.$daftarKelas->first();
                $subLabel = $total.' siswa penerima • '.$dibaca.' sudah dibaca';
            } else {
                $label = $total.' siswa ('.$daftarKelas->count().' kelas)';
                $subLabel = $daftarKelas->take(3)->join(', ').($daftarKelas->count() > 3 ? ', ...' : '').' • '.$dibaca.' sudah dibaca';
            }

            return [
                'key' => ($pertama->id_pr ?? 0).'||'.md5(trim($pertama->pesan ?? '')),
                'id_pr' => $pertama->id_pr,
                'pr' => $pertama->pr,
                'pesan' => $pertama->pesan,
                'waktu_kirim' => $waktuKirim,
                'waktu_label' => $waktuKirim ? $waktuKirim->translatedFormat('d M Y').', '.$waktuKirim->format('H:i').' WIB' : '-',
                'nama_pr' => $pertama->pr->nama_pr ?? 'Tugas PR',
                'total' => $total,
                'dibaca' => $dibaca,
                'label' => $label,
                'sub_label' => $subLabel,
                'satu_kelas' => $daftarKelas->count() === 1 ? $daftarKelas->first() : null,
                'daftar_kelas' => $daftarKelas,
                'items' => $items->map(fn ($i) => [
                    'id_notifikasi' => $i->id_notifikasi,
                    'nama' => $i->siswa->nama_siswa ?? 'Siswa',
                    'nisn' => $i->siswa->nisn ?? '-',
                    'kelas' => $i->siswa->kelas->paralel ?? '-',
                    'status_baca' => (bool) $i->status_baca,
                    'waktu' => $i->created_at ? $i->created_at->translatedFormat('d M Y, H:i').' WIB' : '-',
                ])->sortBy('nama')->values(),
            ];
        })->sortByDesc(fn ($g) => $g['waktu_kirim'])->values();

        // 3. KPI Statistics
        $totalPr = Pr::count();
        $prAktif = Pr::where('tanggal_tenggat', '>=', Carbon::now())->count();
        $prRiwayat = Pr::where('tanggal_tenggat', '<', Carbon::now())->count();
        $totalNotifikasi = Notifikasi::count();

        // Data Master untuk Form & Modal
        $mapels = MataPelajaran::orderBy('nama_mapel')->get();
        $kelas = Kelas::withCount('siswas')->get();
        $siswas = Siswa::with('kelas')->orderBy('nama_siswa')->get();

        // Hitung default tanggal tenggat (besok atau hari sekolah terdekat, lewati Minggu)
        $defaultDate = Carbon::now()->addDay();
        while ($defaultDate->isSunday() || ($defaultDate->isToday() && Carbon::now()->hour >= 14)) {
            $defaultDate->addDay();
        }
        $defaultTanggal = $defaultDate->format('Y-m-d');

        return view('guru.notifikasi_pr.index', compact(
            'guru',
            'prs',
            'notifikasis',
            'totalPr',
            'prAktif',
            'prRiwayat',
            'totalNotifikasi',
            'mapels',
            'kelas',
            'siswas',
            'search',
            'mapelFilter',
            'activeTab',
            'grupNotifikasi',
            'defaultTanggal'
        ));
    }

    /**
     * Form Tambah Tugas PR Baru & Kirim Notifikasi.
     */
    public function create()
    {
        $guruId = session('user_id');
        $guru = $guruId ? Guru::find($guruId) : Guru::first();
        $mapels = MataPelajaran::orderBy('nama_mapel')->get();
        $kelas = Kelas::withCount('siswas')->get();
        $siswas = Siswa::with('kelas')->orderBy('nama_siswa')->get();

        // Hitung default tanggal tenggat (besok atau hari sekolah terdekat, lewati Minggu)
        $defaultDate = Carbon::now()->addDay();
        while ($defaultDate->isSunday() || ($defaultDate->isToday() && Carbon::now()->hour >= 14)) {
            $defaultDate->addDay();
        }
        $defaultTanggal = $defaultDate->format('Y-m-d');

        return view('guru.notifikasi_pr.create', compact('guru', 'mapels', 'kelas', 'siswas', 'defaultTanggal'));
    }

    /**
     * Tampilkan detail PR beserta daftar siswa yang sudah menerima notifikasi.
     */
    public function show($id)
    {
        $pr = Pr::with(['mataPelajaran', 'guru', 'notifikasi.siswa.kelas'])->findOrFail($id);
        $guruId = session('user_id');
        $guru = $guruId ? Guru::find($guruId) : Guru::first();
        $kelas = Kelas::withCount('siswas')->get();
        $siswas = Siswa::with('kelas')->orderBy('nama_siswa')->get();

        return view('guru.notifikasi_pr.show', compact('pr', 'guru', 'kelas', 'siswas'));
    }

    /**
     * Form Edit Tugas PR.
     */
    public function edit($id)
    {
        $pr = Pr::with('mataPelajaran')->findOrFail($id);
        $guruId = session('user_id');
        $guru = $guruId ? Guru::find($guruId) : Guru::first();
        $mapels = MataPelajaran::orderBy('nama_mapel')->get();

        return view('guru.notifikasi_pr.edit', compact('pr', 'guru', 'mapels'));
    }
}
