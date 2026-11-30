<?php

namespace App\Http\Controllers;

use App\Models\Guru;
use App\Models\Kelas;
use App\Models\MataPelajaran;
use App\Services\NotifikasiService;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Validation\Rule;

class MataPelajaranController extends Controller
{
    public function __construct(private readonly NotifikasiService $notifikasiService) {}

    public function index(Request $request)
    {
        $search = $request->get('search');
        $userType = session('user_type');

        $mapelList = MataPelajaran::with(['kelas', 'gurus'])->withCount('bab')
            ->when($search, function ($q) use ($search) {
                $q->where(function ($sub) use ($search) {
                    $sub->where('nama_mapel', 'like', "%{$search}%")
                        ->orWhere('deskripsi', 'like', "%{$search}%");
                });
            })
            // Guru hanya melihat mapel yang dia ampu (pivot guru_mata_pelajaran).
            ->when($userType === 'guru', function ($q) {
                $q->whereHas('gurus', fn ($sub) => $sub->where('guru.id_guru', session('user_id')));
            })
            ->orderBy('nama_mapel')->paginate(10)->withQueryString();

        $total = $userType === 'guru'
            ? $mapelList->total()
            : MataPelajaran::count();

        $kelasList = Kelas::orderBy('tingkat')->orderBy('paralel')->get();
        $guruList = Guru::orderBy('nama_guru')->get(['id_guru', 'nama_guru']);

        if ($userType === 'admin') {
            return view('admin.mapel.index', compact('mapelList', 'total', 'search', 'kelasList', 'guruList'));
        }

        return view('mapel.index', compact('mapelList', 'total', 'search'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'nama_mapel' => [
                'required',
                'string',
                'min:2',
                'max:100',
                'regex:/^[a-zA-Z0-9\s\&\-\(\)\/\.]+$/u',
                Rule::unique('mata_pelajaran', 'nama_mapel')->where(
                    fn ($q) => $q->where('id_kelas', $request->id_kelas)
                ),
            ],
            'deskripsi' => 'nullable|string|max:1000',
            'id_kelas' => ['nullable', 'integer', 'exists:kelas,id_kelas'],
            'id_guru' => ['nullable', 'integer', 'exists:guru,id_guru'],
        ], [
            'nama_mapel.required' => 'Nama mata pelajaran wajib diisi.',
            'nama_mapel.min' => 'Nama mata pelajaran minimal 2 karakter.',
            'nama_mapel.max' => 'Nama mata pelajaran maksimal 100 karakter.',
            'nama_mapel.unique' => 'Mata pelajaran dengan nama dan kelas yang sama sudah terdaftar.',
            'nama_mapel.regex' => 'Nama mata pelajaran hanya boleh mengandung huruf, angka, spasi, dan karakter (&, -, (, ), /, .).',
            'deskripsi.max' => 'Deskripsi mata pelajaran maksimal 1000 karakter.',
            'id_kelas.exists' => 'Kelas yang dipilih tidak ditemukan.',
            'id_guru.exists' => 'Guru yang dipilih tidak ditemukan.',
        ]);

        $mapel = MataPelajaran::create([
            'nama_mapel' => trim($request->nama_mapel),
            'deskripsi' => $request->deskripsi,
            'id_kelas' => $request->id_kelas,
        ]);

        // Guru pengampu disimpan di pivot guru_mata_pelajaran (1 mapel = 1 guru).
        $mapel->gurus()->sync($request->filled('id_guru') ? [$request->integer('id_guru')] : []);

        $this->kirimPerubahanMapel(
            'mata_pelajaran_ditambahkan',
            'Mata pelajaran baru',
            "Mata pelajaran {$mapel->nama_mapel} telah ditambahkan.",
            $mapel->gurus()->get(),
            ['id_mapel' => $mapel->id_mapel, 'id_kelas' => $mapel->id_kelas],
        );

        $redirectUrl = $request->header('referer');
        if ($redirectUrl && (str_contains($redirectUrl, 'mapel-belajar') || str_contains($redirectUrl, 'guru/mapel'))) {
            return redirect($redirectUrl)->with('success', 'Mata pelajaran berhasil ditambahkan.');
        }

        return redirect()->route('mapel.index')->with('success', 'Mata pelajaran berhasil ditambahkan.');
    }

    public function update(Request $request, $id)
    {
        $mapel = MataPelajaran::findOrFail($id);
        $guruLama = $mapel->gurus()->get();
        $guruLamaIds = $guruLama->pluck('id_guru')->map(fn ($id) => (int) $id)->sort()->values()->all();

        $request->validate([
            'nama_mapel' => [
                'required',
                'string',
                'min:2',
                'max:100',
                'regex:/^[a-zA-Z0-9\s\&\-\(\)\/\.]+$/u',
                Rule::unique('mata_pelajaran', 'nama_mapel')
                    ->ignore($id, 'id_mapel')
                    ->where(
                        fn ($q) => $q->where('id_kelas', $request->id_kelas)
                    ),
            ],
            'deskripsi' => 'nullable|string|max:1000',
            'id_kelas' => ['nullable', 'integer', 'exists:kelas,id_kelas'],
            'id_guru' => ['nullable', 'integer', 'exists:guru,id_guru'],
        ], [
            'nama_mapel.required' => 'Nama mata pelajaran wajib diisi.',
            'nama_mapel.min' => 'Nama mata pelajaran minimal 2 karakter.',
            'nama_mapel.max' => 'Nama mata pelajaran maksimal 100 karakter.',
            'nama_mapel.unique' => 'Mata pelajaran dengan nama dan kelas yang sama sudah terdaftar.',
            'nama_mapel.regex' => 'Nama mata pelajaran hanya boleh mengandung huruf, angka, spasi, dan karakter (&, -, (, ), /, .).',
            'deskripsi.max' => 'Deskripsi mata pelajaran maksimal 1000 karakter.',
            'id_kelas.exists' => 'Kelas yang dipilih tidak ditemukan.',
            'id_guru.exists' => 'Guru yang dipilih tidak ditemukan.',
        ]);

        $mapel->update([
            'nama_mapel' => trim($request->nama_mapel),
            'deskripsi' => $request->deskripsi,
            'id_kelas' => $request->id_kelas,
        ]);

        $mapel->gurus()->sync($request->filled('id_guru') ? [$request->integer('id_guru')] : []);

        $guruBaru = $mapel->gurus()->get();
        $guruBaruIds = $guruBaru->pluck('id_guru')->map(fn ($id) => (int) $id)->sort()->values()->all();
        if ($mapel->wasChanged() || $guruLamaIds !== $guruBaruIds) {
            $this->kirimPerubahanMapel(
                'mata_pelajaran_diperbarui',
                'Mata pelajaran diperbarui',
                "Informasi atau penugasan mata pelajaran {$mapel->nama_mapel} telah diperbarui.",
                $guruLama->merge($guruBaru)->unique('id_guru'),
                ['id_mapel' => $mapel->id_mapel, 'id_kelas' => $mapel->id_kelas],
            );
        }

        return redirect()->route('mapel.index')->with('success', 'Mata pelajaran berhasil diperbarui.');
    }

    public function destroy($id)
    {
        $mapel = MataPelajaran::findOrFail($id);
        $guruTerkait = $mapel->gurus()->get();
        $namaMapel = $mapel->nama_mapel;
        $idMapel = $mapel->id_mapel;

        try {
            $mapel->delete();

            $this->kirimPerubahanMapel(
                'mata_pelajaran_dihapus',
                'Mata pelajaran dihapus',
                "Mata pelajaran {$namaMapel} telah dihapus.",
                $guruTerkait,
                ['id_mapel' => $idMapel],
            );

            return redirect()->route('mapel.index')->with('success', 'Mata pelajaran berhasil dihapus.');
        } catch (\Exception $e) {
            return redirect()->route('mapel.index')->with('error', 'Gagal menghapus. Mata pelajaran masih digunakan oleh data lain.');
        }
    }

    private function kirimPerubahanMapel(string $jenis, string $judul, string $pesan, Collection $guru, array $metadata): void
    {
        $this->notifikasiService->kirim(
            $guru,
            $jenis,
            $judul,
            $pesan,
            route('guru.jadwal.index', [], false),
            $metadata,
        );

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
}
