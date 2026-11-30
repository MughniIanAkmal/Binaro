<?php

namespace App\Http\Controllers\Guru;

use App\Http\Controllers\Controller;
use App\Models\Guru;
use App\Models\JadwalMataPelajaran;
use App\Models\Kelas;
use App\Models\MataPelajaran;
use App\Services\NotifikasiService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class DataGuruController extends Controller
{
    public function __construct(private readonly NotifikasiService $notifikasiService) {}

    public function dashboard()
    {
        $guru = null;
        if (session()->has('user_id') && session('user_type') === 'guru') {
            $guru = Guru::find(session('user_id'));
        }
        $mapels = MataPelajaran::withCount(['bab'])->get();

        return view('guru.mapel.index', compact('mapels', 'guru'));
    }

    public function index(Request $request)
    {
        if (session('user_type') === 'guru') {
            return redirect()->route('guru.dashboard');
        }
        $search = $request->get('search') ?? $request->get('q');
        $guru = Guru::with(['kelas', 'mapel'])->when($search, function ($query, $search) {
            $query->where('nama_guru', 'like', "%{$search}%")
                ->orWhere('nip', 'like', "%{$search}%")
                ->orWhere('email', 'like', "%{$search}%");
        })->latest('id_guru')->paginate(10)->withQueryString();

        $kelasList = Kelas::orderBy('paralel')->get();
        $mapelList = MataPelajaran::with('kelas')->orderBy('nama_mapel')->get();

        return view('guru.data.index', compact('guru', 'search', 'kelasList', 'mapelList'));
    }

    public function create()
    {
        $kelasList = Kelas::orderBy('paralel')->get();
        $mapelList = MataPelajaran::with('kelas')->orderBy('nama_mapel')->get();

        return view('guru.data.create', compact('kelasList', 'mapelList'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'nama' => ['required', 'string', 'max:100', 'regex:/^[\p{L}\s]+$/u'],
            'nip' => ['nullable', 'string', 'max:15', 'regex:/^[0-9]*$/', 'unique:guru,nip'],
            'email' => ['required', 'string', 'email:rfc', 'max:100', 'regex:/@/', 'unique:guru,email'],
            'nomor_hp' => ['nullable', 'string', 'max:12', 'regex:/^[0-9]*$/'],
            'jenis_kelamin' => 'nullable|in:L,P',
            'alamat' => 'nullable|string|max:500',
            'username' => ['required', 'string', 'max:50', 'regex:/^[a-zA-Z0-9._]+$/', 'unique:guru,username'],
            'password' => 'required|string|min:6|max:100|confirmed',
            // Revisi 2: lock 1 kelas. Revisi 3: mapel yang boleh diajar.
            'id_kelas' => 'nullable|exists:kelas,id_kelas',
            'mapel_ids' => 'nullable|array',
            'mapel_ids.*' => 'exists:mata_pelajaran,id_mapel',
        ], [
            'nama.required' => 'Nama guru wajib diisi.',
            'nama.max' => 'Nama guru maksimal 100 karakter.',
            'nama.regex' => 'Nama lengkap hanya boleh berisi huruf dan spasi, tanpa angka atau simbol.',
            'nip.max' => 'NIP maksimal 15 angka.',
            'nip.regex' => 'NIP hanya boleh berisi angka (0-9).',
            'email.required' => 'Email wajib diisi.',
            'email.email' => 'Email harus valid dan mengandung tanda @, contoh: nama@email.com.',
            'email.regex' => 'Email harus mengandung tanda @, contoh: nama@email.com.',
            'email.unique' => 'Email sudah dipakai guru lain.',
            'nomor_hp.max' => 'No. HP maksimal 12 angka.',
            'nomor_hp.regex' => 'No. HP hanya boleh berisi angka (0-9).',
            'username.regex' => 'Username hanya boleh berisi huruf, angka, titik, dan underscore.',
            'alamat.max' => 'Alamat maksimal 500 karakter.',
            'password.max' => 'Password maksimal 100 karakter.',
        ]);

        $data = [
            'nama_guru' => trim($validated['nama']),
            'nip' => $validated['nip'] ?? null,
            'email' => $validated['email'],
            'nomor_hp' => $validated['nomor_hp'] ?? null,
            'jenis_kelamin' => $validated['jenis_kelamin'] ?? null,
            'alamat' => $validated['alamat'] ?? null,
            'username' => $validated['username'],
            'password' => Hash::make($validated['password']),
            'id_kelas' => $validated['id_kelas'] ?? null,
        ];

        $guruBaru = Guru::create($data);
        $guruBaru->mapel()->sync($validated['mapel_ids'] ?? []);

        $this->kirimKepadaAdmin(
            'akun_guru_ditambahkan',
            'Akun guru baru',
            "Akun guru {$guruBaru->nama_guru} telah ditambahkan.",
            ['id_guru' => $guruBaru->id_guru],
        );
        $this->notifikasiService->kirim(
            $guruBaru,
            'penugasan_guru_diperbarui',
            'Akun dan penugasan guru',
            'Akun guru Anda telah dibuat. Periksa kelas dan mata pelajaran yang ditugaskan.',
            route('guru.dashboard', [], false),
            ['id_kelas' => $guruBaru->id_kelas, 'id_mapel' => $validated['mapel_ids'] ?? []],
        );

        return redirect()->route('guru.data.index')->with('success', 'Data guru berhasil ditambahkan.');
    }

    public function edit(Guru $guru)
    {
        $guru->load('mapel');
        $kelasList = Kelas::orderBy('paralel')->get();
        $mapelList = MataPelajaran::with('kelas')->orderBy('nama_mapel')->get();

        return view('guru.data.edit', compact('guru', 'kelasList', 'mapelList'));
    }

    public function update(Request $request, Guru $guru)
    {
        $kelasLama = $guru->id_kelas;
        $mapelLama = $guru->mapel()->pluck('mata_pelajaran.id_mapel')->map(fn ($id) => (int) $id)->sort()->values()->all();

        $validated = $request->validate([
            'nama' => ['required', 'string', 'max:100', 'regex:/^[\p{L}\s]+$/u'],
            'nip' => ['nullable', 'string', 'max:15', 'regex:/^[0-9]*$/', Rule::unique('guru', 'nip')->ignore($guru->id_guru, 'id_guru')],
            'email' => ['required', 'string', 'email:rfc', 'max:100', 'regex:/@/', Rule::unique('guru', 'email')->ignore($guru->id_guru, 'id_guru')],
            'nomor_hp' => ['nullable', 'string', 'max:12', 'regex:/^[0-9]*$/'],
            'jenis_kelamin' => 'nullable|in:L,P',
            'alamat' => 'nullable|string|max:500',
            'username' => ['required', 'string', 'max:50', 'regex:/^[a-zA-Z0-9._]+$/', Rule::unique('guru', 'username')->ignore($guru->id_guru, 'id_guru')],
            'password' => 'nullable|string|min:6|max:100|confirmed',
            'id_kelas' => 'nullable|exists:kelas,id_kelas',
            'mapel_ids' => 'nullable|array',
            'mapel_ids.*' => 'exists:mata_pelajaran,id_mapel',
        ], [
            'nama.required' => 'Nama guru wajib diisi.',
            'nama.max' => 'Nama guru maksimal 100 karakter.',
            'nama.regex' => 'Nama lengkap hanya boleh berisi huruf dan spasi, tanpa angka atau simbol.',
            'nip.max' => 'NIP maksimal 15 angka.',
            'nip.regex' => 'NIP hanya boleh berisi angka (0-9).',
            'email.required' => 'Email wajib diisi.',
            'email.email' => 'Email harus valid dan mengandung tanda @, contoh: nama@email.com.',
            'email.regex' => 'Email harus mengandung tanda @, contoh: nama@email.com.',
            'email.unique' => 'Email sudah dipakai guru lain.',
            'nomor_hp.max' => 'No. HP maksimal 12 angka.',
            'nomor_hp.regex' => 'No. HP hanya boleh berisi angka (0-9).',
            'username.regex' => 'Username hanya boleh berisi huruf, angka, titik, dan underscore.',
            'alamat.max' => 'Alamat maksimal 500 karakter.',
            'password.max' => 'Password maksimal 100 karakter.',
        ]);

        $data = [
            'nama_guru' => trim($validated['nama']),
            'nip' => $validated['nip'] ?? null,
            'email' => $validated['email'],
            'nomor_hp' => $validated['nomor_hp'] ?? null,
            'jenis_kelamin' => $validated['jenis_kelamin'] ?? null,
            'alamat' => $validated['alamat'] ?? null,
            'username' => $validated['username'],
            'id_kelas' => $validated['id_kelas'] ?? null,
        ];

        if (! empty($validated['password'])) {
            $data['password'] = Hash::make($validated['password']);
        }

        $guru->update($data);
        // Kosongkan checkbox = cabut semua mapel (sync([])), bukan "tidak diubah".
        $guru->mapel()->sync($request->has('mapel_ids') ? ($validated['mapel_ids'] ?? []) : []);

        $mapelBaru = $guru->mapel()->pluck('mata_pelajaran.id_mapel')->map(fn ($id) => (int) $id)->sort()->values()->all();
        $penugasanBerubah = (int) $kelasLama !== (int) $guru->id_kelas || $mapelLama !== $mapelBaru;
        if ($guru->wasChanged() || $penugasanBerubah) {
            $this->kirimKepadaAdmin(
                'akun_guru_diperbarui',
                'Data akun guru berubah',
                "Data akun guru {$guru->nama_guru} telah diperbarui.",
                ['id_guru' => $guru->id_guru, 'penugasan_berubah' => $penugasanBerubah],
            );
        }

        if ($penugasanBerubah) {
            $this->notifikasiService->kirim(
                $guru,
                'penugasan_guru_diperbarui',
                'Penugasan guru diperbarui',
                'Kelas atau mata pelajaran yang menjadi tanggung jawab Anda telah diperbarui.',
                route('guru.jadwal.index', [], false),
                ['id_kelas' => $guru->id_kelas, 'id_mapel' => $mapelBaru],
            );
        }

        return redirect()->route('guru.data.index')->with('success', 'Data guru berhasil diperbarui.');
    }

    public function destroy(Guru $guru)
    {
        $namaGuru = $guru->nama_guru;
        $idGuru = $guru->id_guru;
        $guru->mapel()->detach();
        $guru->delete();

        $this->kirimKepadaAdmin(
            'akun_guru_dihapus',
            'Akun guru dihapus',
            "Akun guru {$namaGuru} telah dihapus.",
            ['id_guru' => $idGuru],
        );

        return redirect()->route('guru.data.index')->with('success', 'Data guru berhasil dihapus.');
    }

    private function kirimKepadaAdmin(string $jenis, string $judul, string $pesan, array $metadata): void
    {
        $idAdminPelaku = session('user_type') === 'admin' ? (int) session('user_id') : null;
        $this->notifikasiService->kirim(
            $this->notifikasiService->adminLain($idAdminPelaku),
            $jenis,
            $judul,
            $pesan,
            route('admin.dashboard', [], false),
            $metadata,
        );
    }

    /**
     * Jadwal Mengajar Guru (read-only, Senin–Sabtu).
     * Menampilkan apa saja yang diajar guru tersebut,
     * jam ke-berapa, dan keterangan jam (dari–sampai).
     */
    public function jadwalMengajar()
    {
        $guru = null;
        if (session()->has('user_id') && session('user_type') === 'guru') {
            $guru = Guru::find(session('user_id'));
        }

        if (! $guru) {
            session()->flush();

            return redirect()->route('login')->with('error', 'Sesi guru tidak valid. Silakan login kembali.');
        }

        // Urutan hari Senin->Sabtu diurut di PHP agar tidak bergantung
        // pada fungsi FIELD() yang hanya ada di MySQL (gagal di sqlite).
        $urutanHari = ['Senin' => 0, 'Selasa' => 1, 'Rabu' => 2, 'Kamis' => 3, 'Jumat' => 4, 'Sabtu' => 5, 'Minggu' => 6];

        $jadwals = JadwalMataPelajaran::with(['mataPelajaran', 'kelas', 'guru'])
            ->when($guru, fn ($q) => $q->where('id_guru', $guru->id_guru))
            ->orderBy('jam')
            ->get()
            ->sortBy(fn ($j) => [($urutanHari[$j->hari] ?? 99), $j->jam])
            ->values();

        $jadwalPerHari = [
            'Senin' => $jadwals->where('hari', 'Senin')->values(),
            'Selasa' => $jadwals->where('hari', 'Selasa')->values(),
            'Rabu' => $jadwals->where('hari', 'Rabu')->values(),
            'Kamis' => $jadwals->where('hari', 'Kamis')->values(),
            'Jumat' => $jadwals->where('hari', 'Jumat')->values(),
            'Sabtu' => $jadwals->where('hari', 'Sabtu')->values(),
        ];

        $hariMap = [
            'Monday' => 'Senin',
            'Tuesday' => 'Selasa',
            'Wednesday' => 'Rabu',
            'Thursday' => 'Kamis',
            'Friday' => 'Jumat',
            'Saturday' => 'Sabtu',
            'Sunday' => 'Minggu',
        ];

        $hariIni = $hariMap[date('l')] ?? 'Senin';
        $totalSesi = $jadwals->count();
        $totalMapel = $jadwals->pluck('id_mapel')->unique()->count();
        $totalKelas = $jadwals->pluck('id_kelas')->unique()->count();

        return view('guru.jadwal.index', compact(
            'guru', 'jadwals', 'jadwalPerHari', 'hariIni',
            'totalSesi', 'totalMapel', 'totalKelas'
        ));
    }
}
