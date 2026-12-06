<?php

namespace App\Http\Controllers\Siswa;

use App\Http\Controllers\Controller;
use App\Http\Requests\Siswa\StoreSiswaRequest;
use App\Http\Requests\Siswa\UpdateSiswaRequest;
use App\Models\Barcode;
use App\Models\Kelas;
use App\Models\Siswa;
use Illuminate\Http\Request;

class SiswaController extends Controller
{
    public function index(Request $request)
    {
        $search = $request->get('search') ?? $request->get('q');
        $idRooms = $request->get('id_kelas');

        $siswa = Siswa::with(['kelas', 'barcode'])
            ->when($search, function ($query, $search) {
                $query->where(function ($q) use ($search) {
                    $q->where('nama_siswa', 'like', "%{$search}%")
                        ->orWhere('nisn', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%");
                });
            })
            ->when($idRooms, fn ($q) => $q->where('id_kelas', $idRooms))
            ->latest('id_siswa')
            ->paginate(10)
            ->withQueryString();

        $kelasList = Kelas::all();
        $kelas = $kelasList;

        return view('siswa.data.index', compact('siswa', 'search', 'kelasList', 'idRooms', 'kelas'));
    }

    public function create()
    {
        $kelas = Kelas::all();

        return view('siswa.data.create', compact('kelas'));
    }

    public function store(StoreSiswaRequest $request)
    {
        $validated = $request->validated();

        $data = [
            'nama_siswa' => trim($validated['nama']),
            'nisn' => trim($validated['nis']),
            'email' => $validated['email'],
            'nomor_hp' => $validated['nomor_hp'] ?? null,
            'jenis_kelamin' => $validated['jenis_kelamin'] ?? null,
            'alamat' => $validated['alamat'] ?? null,
            'username' => $validated['username'],
            'password' => $validated['password'], // store plain-text password for backward compatibility
            'id_kelas' => $validated['id_kelas'] ?? null,
        ];

        $newSiswa = Siswa::create($data);

        // Auto generate QR code
        Barcode::firstOrCreate(
            ['id_siswa' => $newSiswa->id_siswa],
            ['kode_barcode' => Barcode::buatKodeUnik($newSiswa->nisn)]
        );

        return redirect()->route('siswa.data.index')->with('success', 'Data siswa berhasil ditambahkan.');
    }

    public function edit(Siswa $siswa)
    {
        $kelas = Kelas::all();

        return view('siswa.data.edit', compact('siswa', 'kelas'));
    }

    public function update(UpdateSiswaRequest $request, Siswa $siswa)
    {
        $validated = $request->validated();

        $data = [
            'nama_siswa' => trim($validated['nama']),
            'nisn' => trim($validated['nis']),
            'email' => $validated['email'],
            'nomor_hp' => $validated['nomor_hp'] ?? null,
            'jenis_kelamin' => $validated['jenis_kelamin'] ?? null,
            'alamat' => $validated['alamat'] ?? null,
            'username' => $validated['username'],
            'id_kelas' => $validated['id_kelas'] ?? null,
        ];

        if (! empty($validated['password'])) {
            $data['password'] = $validated['password'];
        }

        $siswa->update($data);

        $redirectRoute = $request->input('redirect_to') === 'admin.dashboard'
            ? 'admin.dashboard'
            : 'siswa.data.index';

        return redirect()->route($redirectRoute)->with('success', 'Data siswa berhasil diperbarui.');
    }

    public function destroy(Siswa $siswa)
    {
        $siswa->delete();

        return redirect()->route('siswa.data.index')->with('success', 'Data siswa berhasil dihapus.');
    }
}
