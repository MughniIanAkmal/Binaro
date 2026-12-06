<?php

namespace App\Http\Controllers;

use App\Models\AbsensiSetting;
use App\Models\Guru;
use App\Models\JadwalMataPelajaran as Jadwal;
use App\Models\Kelas;
use App\Models\MataPelajaran;
use App\Models\Siswa;
use App\Models\TimeSlot;
use App\Services\NotifikasiService;
use Illuminate\Http\Request;

class JadwalController extends Controller
{
    public function __construct(private readonly NotifikasiService $notifikasiService) {}

    /**
     * Urutan hari untuk pengurutan di PHP (tidak bergantung FIELD() MySQL).
     */
    private const URUTAN_HARI = [
        'Senin' => 0, 'Selasa' => 1, 'Rabu' => 2, 'Kamis' => 3,
        'Jumat' => 4, 'Sabtu' => 5, 'Minggu' => 6,
    ];

    // Menampilkan semua jadwal (bisa difilter per kelas & per hari)
    public function index(Request $request)
    {
        if (session('user_type') === 'guru') {
            return redirect()->route('guru.jadwal.index');
        }

        $daftarHari = ['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
        $kelasList = Kelas::orderBy('tingkat')->orderBy('paralel')->get();

        // Filter opsional supaya halaman tidak memanjang kalau jadwal sudah
        // banyak: satu kelas / satu hari, atau kombinasi keduanya.
        $kelasFilter = (int) $request->query('kelas');
        $kelasFilter = $kelasList->contains('id_kelas', $kelasFilter) ? $kelasFilter : null;

        $hariFilter = $request->query('hari');
        $hariFilter = in_array($hariFilter, $daftarHari, true) ? $hariFilter : null;

        $jadwals = Jadwal::query()
            ->with(['mataPelajaran', 'guru', 'kelas', 'timeSlot'])
            ->when($kelasFilter, fn ($q, $idKelas) => $q->where('id_kelas', $idKelas))
            ->when($hariFilter, fn ($q, $hari) => $q->where('hari', $hari))
            ->get()
            ->sortBy(fn ($j) => [
                self::URUTAN_HARI[$j->hari] ?? 99,
                $j->timeSlot?->urutan ?? 99,
                $j->jam,
            ])
            ->values();

        // Grid mingguan: baris = slot waktu, kolom = hari.
        $slots = TimeSlot::orderBy('urutan')->get();

        // Kalau satu hari dipilih, grid cukup menampilkan kolom hari itu saja.
        $hariTampil = $hariFilter ? [$hariFilter] : $daftarHari;

        // Peta [hari][slot_id] => koleksi jadwal (bisa >1 bila beda kelas).
        $grid = [];
        foreach ($jadwals as $j) {
            if ($j->id_slot_waktu) {
                $grid[$j->hari][$j->id_slot_waktu][] = $j;
            }
        }

        $kelasTerpilih = $kelasFilter ? $kelasList->firstWhere('id_kelas', $kelasFilter) : null;

        return view('jadwal.index', compact(
            'jadwals', 'slots', 'daftarHari', 'hariTampil', 'grid',
            'kelasList', 'kelasFilter', 'kelasTerpilih', 'hariFilter'
        ));
    }

    // Menampilkan form tambah jadwal
    public function create()
    {
        $kelas = Kelas::all();
        $guru = Guru::all();
        $mapel = MataPelajaran::all();
        $jamTutup = AbsensiSetting::get('batas_tutup', '12:00');
        $jamAwal = AbsensiSetting::get('batas_awal', '07:00');
        $slots = TimeSlot::orderBy('urutan')->get();

        return view('jadwal.create', compact('kelas', 'guru', 'mapel', 'jamTutup', 'jamAwal', 'slots'));
    }

    // Menampilkan detail jadwal
    public function show($id)
    {
        $jadwal = Jadwal::with(['mataPelajaran', 'guru', 'kelas', 'timeSlot'])->findOrFail($id);

        return view('jadwal.show', compact('jadwal'));
    }

    /**
     * Validasi bentrok berbasis slot waktu (lebih akurat daripada parsing teks).
     *
     * Aturan:
     *  - guru sama tidak boleh di hari+slot yang sama
     *  - kelas sama tidak boleh di hari+slot yang sama
     *  - ruang sama tidak boleh di hari+slot yang sama
     *  - slot istirahat tidak boleh dipakai mengajar
     *
     * @return string|null pesan error, atau null bila tidak ada bentrok
     */
    private function cekBentrokSlot(string $hari, TimeSlot $slot, int $idGuru, int $idKelas, ?string $ruang = null, ?int $excludeId = null): ?string
    {
        if ($slot->is_break) {
            return "Slot \"{$slot->nama}\" ({$slot->jam_mulai}-{$slot->jam_selesai}) adalah waktu istirahat dan tidak bisa dipakai untuk pelajaran.";
        }

        $base = Jadwal::with(['guru', 'kelas', 'mapel'])
            ->where('hari', $hari)
            ->where('id_slot_waktu', $slot->id_slot);

        if ($excludeId !== null) {
            $base->where('id_jadwal', '!=', $excludeId);
        }

        $existing = $base->get();

        foreach ($existing as $j) {
            if ((int) $j->id_guru === $idGuru) {
                $mapel = $j->mapel->nama_mapel ?? 'mata pelajaran';
                $kelas = $j->kelas->paralel ?? '-';

                return "Bentrok guru — {$j->guru->nama_guru} sudah mengajar {$mapel} di {$kelas} pada hari {$hari}, {$slot->nama} ({$slot->jam_mulai}-{$slot->jam_selesai}).";
            }
        }

        foreach ($existing as $j) {
            if ((int) $j->id_kelas === $idKelas) {
                $mapel = $j->mapel->nama_mapel ?? 'mata pelajaran';
                $guru = $j->guru->nama_guru ?? 'guru lain';

                return "Bentrok kelas — {$j->kelas->paralel} sudah punya {$mapel} ({$guru}) pada hari {$hari}, {$slot->nama} ({$slot->jam_mulai}-{$slot->jam_selesai}).";
            }
        }

        if ($ruang) {
            foreach ($existing as $j) {
                if ($j->ruang && strcasecmp((string) $j->ruang, $ruang) === 0) {
                    return "Bentrok ruang — {$ruang} sudah dipakai {$j->kelas->paralel} pada hari {$hari}, {$slot->nama} ({$slot->jam_mulai}-{$slot->jam_selesai}).";
                }
            }
        }

        return null;
    }

    /**
     * Aturan validasi bersama untuk store & update.
     */
    private function aturanValidasi(): array
    {
        return [
            'hari' => ['required', 'string', 'in:Senin,Selasa,Rabu,Kamis,Jumat,Sabtu,Minggu'],
            'id_slot_waktu' => ['required', 'exists:slot_waktu,id_slot'],
            'id_mapel' => ['required', 'exists:mata_pelajaran,id_mapel'],
            'id_guru' => ['required', 'exists:guru,id_guru'],
            'id_kelas' => ['required', 'exists:kelas,id_kelas'],
            'ruang' => ['nullable', 'string', 'max:50'],
        ];
    }

    private function pesanValidasi(): array
    {
        return [
            'hari.in' => 'Pilihan hari tidak valid!',
            'id_slot_waktu.required' => 'Slot jam pelajaran wajib dipilih!',
            'id_slot_waktu.exists' => 'Slot jam yang dipilih tidak valid!',
            'id_mapel.exists' => 'Mata pelajaran yang dipilih tidak valid!',
            'id_guru.exists' => 'Guru yang dipilih tidak valid!',
            'id_kelas.required' => 'Kelas wajib dipilih!',
            'id_kelas.exists' => 'Kelas yang dipilih tidak valid!',
        ];
    }

    // Menyimpan jadwal baru
    public function store(Request $request)
    {
        $request->validate($this->aturanValidasi(), $this->pesanValidasi());

        $slot = TimeSlot::findOrFail($request->id_slot_waktu);

        $bentrok = $this->cekBentrokSlot(
            $request->hari,
            $slot,
            (int) $request->id_guru,
            (int) $request->id_kelas,
            $request->ruang ?: null
        );

        if ($bentrok) {
            return back()->withInput()->withErrors(['id_slot_waktu' => $bentrok]);
        }

        $jadwal = Jadwal::create([
            'hari' => $request->hari,
            'jam' => $slot->jam_teks,       // tetap diisi untuk kompatibilitas view guru/siswa
            'id_slot_waktu' => $slot->id_slot,
            'ruang' => $request->ruang ?: null,
            'id_mapel' => $request->id_mapel,
            'id_guru' => $request->id_guru,
            'id_kelas' => $request->id_kelas,
        ]);

        $this->kirimNotifikasiPerubahan(
            'jadwal_ditambahkan',
            'Jadwal pelajaran baru',
            'Jadwal pelajaran baru telah ditambahkan. Periksa jadwal kelas dan guru terkait.',
            [(int) $request->id_kelas],
            [(int) $request->id_guru],
            ['id_jadwal' => $jadwal->id_jadwal, 'id_mapel' => (int) $request->id_mapel],
        );

        return redirect()
            ->route('jadwal.index')
            ->with('success', 'Jadwal berhasil ditambahkan.');
    }

    // Menampilkan form edit
    public function edit($id)
    {
        $jadwal = Jadwal::findOrFail($id);

        $kelas = Kelas::all();
        $guru = Guru::all();
        $mapel = MataPelajaran::all();
        $jamTutup = AbsensiSetting::get('batas_tutup', '12:00');
        $jamAwal = AbsensiSetting::get('batas_awal', '07:00');
        $slots = TimeSlot::orderBy('urutan')->get();

        return view('jadwal.edit', compact('jadwal', 'kelas', 'guru', 'mapel', 'jamTutup', 'jamAwal', 'slots'));
    }

    // Mengupdate jadwal
    public function update(Request $request, $id)
    {
        $jadwal = Jadwal::findOrFail($id);

        $request->validate($this->aturanValidasi(), $this->pesanValidasi());

        $slot = TimeSlot::findOrFail($request->id_slot_waktu);

        $bentrok = $this->cekBentrokSlot(
            $request->hari,
            $slot,
            (int) $request->id_guru,
            (int) $request->id_kelas,
            $request->ruang ?: null,
            (int) $jadwal->id_jadwal
        );

        if ($bentrok) {
            return back()->withInput()->withErrors(['id_slot_waktu' => $bentrok]);
        }

        $dataBaru = [
            'hari' => $request->hari,
            'jam' => $slot->jam_teks,
            'id_slot_waktu' => $slot->id_slot,
            'ruang' => $request->ruang ?: null,
            'id_mapel' => $request->id_mapel,
            'id_guru' => $request->id_guru,
            'id_kelas' => $request->id_kelas,
        ];
        $idKelasLama = (int) $jadwal->id_kelas;
        $idGuruLama = (int) $jadwal->id_guru;
        $jadwal->fill($dataBaru);
        $berubah = $jadwal->isDirty();
        $jadwal->save();

        if ($berubah) {
            $this->kirimNotifikasiPerubahan(
                'jadwal_diperbarui',
                'Jadwal pelajaran berubah',
                'Jadwal pelajaran telah diperbarui. Periksa kembali waktu, mata pelajaran, dan kelas terkait.',
                [$idKelasLama, (int) $jadwal->id_kelas],
                [$idGuruLama, (int) $jadwal->id_guru],
                ['id_jadwal' => $jadwal->id_jadwal, 'id_mapel' => (int) $jadwal->id_mapel],
            );
        }

        return redirect()
            ->route('jadwal.index')
            ->with('success', 'Jadwal berhasil diperbarui.');
    }

    // Mengupdate jadwal
    // Menghapus jadwal
    public function destroy($id)
    {
        $jadwal = Jadwal::findOrFail($id);
        $idKelas = (int) $jadwal->id_kelas;
        $idGuru = (int) $jadwal->id_guru;
        $idMapel = (int) $jadwal->id_mapel;
        $jadwal->delete();

        $this->kirimNotifikasiPerubahan(
            'jadwal_dihapus',
            'Jadwal pelajaran dihapus',
            'Satu jadwal pelajaran telah dihapus. Periksa kembali jadwal kelas dan guru terkait.',
            [$idKelas],
            [$idGuru],
            ['id_jadwal' => (int) $id],
        );

        return redirect()
            ->route('jadwal.index')
            ->with('success', 'Jadwal berhasil dihapus.');
    }

    private function kirimNotifikasiPerubahan(
        string $jenis,
        string $judul,
        string $pesan,
        array $idKelas,
        array $idGuru,
        array $metadata,
    ): void {
        $idKelas = array_values(array_unique(array_filter($idKelas)));
        $idGuru = array_values(array_unique(array_filter($idGuru)));
        $data = $metadata + ['id_kelas' => $idKelas, 'id_guru' => $idGuru];

        if ($idKelas !== []) {
            $siswas = Siswa::query()->whereIn('id_kelas', $idKelas)->get();
            // Siswa memakai aplikasi mobile (tidak ada halaman web siswa), jadi
            // tautan notifikasi menunjuk ke endpoint jadwal milik siswa. Sebelumnya
            // memakai route('siswa.jadwal_mapel.index') yang tidak terdaftar
            // sehingga simpan/ubah/hapus jadwal gagal 500 RouteNotFoundException.
            $this->notifikasiService->kirim(
                $siswas,
                $jenis,
                $judul,
                $pesan,
                url('/api/siswa/jadwal'),
                $data,
            );
        }

        $guru = collect();
        foreach ($idKelas as $idRooms) {
            $guru = $guru->merge($this->notifikasiService->guruUntukKelas($idRooms));
        }
        if ($idGuru !== []) {
            $guru = $guru->merge(Guru::query()->whereIn('id_guru', $idGuru)->get());
        }

        $guru = $guru->unique('id_guru')->reject(
            fn (Guru $penerima) => session('user_type') === 'guru'
                && (int) session('user_id') === (int) $penerima->id_guru
        );
        $this->notifikasiService->kirim(
            $guru,
            $jenis,
            $judul,
            $pesan,
            route('guru.jadwal.index', [], false),
            $data,
        );

        $idAdminPelaku = session('user_type') === 'admin' ? (int) session('user_id') : null;
        $admins = $this->notifikasiService->adminLain($idAdminPelaku);
        $this->notifikasiService->kirim(
            $admins,
            $jenis,
            $judul,
            $pesan,
            route('admin.dashboard', [], false),
            $data,
        );
    }
}
