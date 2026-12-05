<?php

namespace App\Services;

use App\Models\Absen;
use App\Models\AbsensiKunci;
use App\Models\AbsensiSetting;
use App\Models\Barcode;
use App\Models\Guru;
use App\Models\Siswa;
use Illuminate\Database\QueryException;

class AbsensiService
{
    /**
     * Pola toleransi payload QR: hasil scan kadang membawa karakter
     * tambahan (URL, newline, spasi) di sekitar kode kartu siswa.
     */
    private const POLA_KODE_QR = '/\b((?:QR|BIN)-[A-Z0-9-]{4,40})\b/';

    /**
     * ID guru pencatat absensi: guru yang sedang login (sesi),
     * lalu nilai dari request jika valid, terakhir guru pertama
     * agar kolom id_guru yang NOT NULL tetap terisi.
     */
    public function guruPencatatId(?int $requestId = null): ?int
    {
        if (session('user_type') === 'guru' && session('user_id')) {
            return (int) session('user_id');
        }

        if ($requestId && Guru::where('id_guru', $requestId)->exists()) {
            return $requestId;
        }

        return Guru::query()->value('id_guru');
    }

    /**
     * Keterangan kehadiran berdasarkan jam scan dan pengaturan
     * batas jam absensi (batas_awal / batas_tepat / batas_tutup).
     *
     * Catatan: method ini hanya dipakai untuk memberi label "Tepat Waktu"
     * / "Terlambat" / "Datang Lebih Awal" pada catatan yang SUDAH ditulis.
     * Pemblokiran scan setelah batas_tutup dilakukan di catatScan(),
     * bukan di sini — agar label bisa tetap dihitung untuk data historis.
     */
    public function keteranganWaktu(?string $jam = null): string
    {
        $jam = $jam ?? now()->format('H:i');
        $batasAwal = AbsensiSetting::get('batas_awal', '07:00');
        $batasTepat = AbsensiSetting::get('batas_tepat', '08:00');

        if ($jam < $batasAwal) {
            return 'Datang Lebih Awal';
        }

        if ($jam <= $batasTepat) {
            return 'Tepat Waktu';
        }

        return 'Terlambat';
    }

    /**
     * Apakah jam absensi sudah ditutup (melewati batas_tutup / jam tutup
     * sekolah) pada tanggal tertentu? Dipakai untuk memblokir scan QR
     * lewat batas waktu yang diatur admin.
     */
    public function isDiluarJamAbsen(?string $jam = null, ?string $tanggal = null): bool
    {
        $tanggal = $tanggal ?? today()->toDateString();

        // Hanya berlaku untuk hari ini. Tanggal lampau tetap boleh
        // dicatat lewat flow "Alpa otomatis -> Hadir" atau koreksi manual.
        if ($tanggal !== today()->toDateString()) {
            return false;
        }

        $jam = $jam ?? now()->format('H:i');
        $batasTutup = AbsensiSetting::get('batas_tutup', '12:00');

        return $jam > $batasTutup;
    }

    /**
     * Resolusi kode QR/barcode menjadi barcode siswa (dengan toleransi pola
     * payload QR dan NISN). Tax dipakai catatScan dan pengecekan lock
     * sebelum menulis data.
     */
    public function resolusiBarcode(string $kode): ?Barcode
    {
        $kode = strtoupper(trim($kode));
        $barcode = Barcode::with('siswa.kelas')->where('kode_barcode', $kode)->first();

        if (! $barcode && preg_match(self::POLA_KODE_QR, $kode, $m)) {
            $barcode = Barcode::with('siswa.kelas')->where('kode_barcode', $m[1])->first();
        }

        // Toleransi deteksi via NISN jika kode tidak cocok dengan kode_barcode
        if (! $barcode) {
            $cleanNisn = preg_replace('/[^0-9]/', '', $kode);
            $siswaMatch = null;
            if (! empty($cleanNisn)) {
                $siswaMatch = Siswa::where('nisn', $cleanNisn)->orWhere('nisn', $kode)->first();
            }
            if ($siswaMatch) {
                $barcode = Barcode::firstOrCreate(
                    ['id_siswa' => $siswaMatch->id_siswa],
                    ['kode_barcode' => 'BIN-'.$siswaMatch->nisn.'-'.strtoupper(substr(md5((string) $siswaMatch->id_siswa), 0, 6))]
                );
                $barcode->load('siswa.kelas');
            }
        }

        return $barcode ?: null;
    }

    /**
     * Apakah presensi tanggal+kelas sudah dikunci guru (finalisasi harian)?
     */
    public function isTerkunci(string $tanggal, ?int $idRooms): bool
    {
        if (! $idRooms) {
            return false;
        }

        return AbsensiKunci::where('tanggal', $tanggal)->where('id_kelas', $idRooms)->exists();
    }

    /**
     * Mencatat presensi dari satu kali scan/ketik kode QR siswa.
     * Satu-satunya tempat aturan absensi scan: toleransi kode,
     * batas jam, anti-duplikat, dan peningkatan Alpa otomatis
     * menjadi Hadir. Dipakai bersama oleh halaman web dan API.
     *
     * Struktur hasil:
     * - hasil         : 'ok' | 'duplikat' | 'tidak_dikenal' | 'diluar_jam'
     * - message       : pesan siap tampil untuk pengguna
     * - siswa         : model Siswa (null jika kode tidak dikenal)
     * - absen         : model Absen (null jika tidak dikenal/duplikat/diluar_jam)
     * - jam           : jam pencatatan format 'H:i'
     * - statusTampil  : 'Hadir' | 'Terlambat' (untuk badge UI)
     * - keterangan    : teks keterangan yang tersimpan
     * - upgrade       : true jika Alpa otomatis ditingkatkan jadi Hadir
     * - batas_tutup   : nilai batas_tutup aktif (saat hasil = 'diluar_jam')
     */
    public function catatScan(string $kode, ?int $idGuru = null, string $metode = 'scan_qr'): array
    {
        $barcode = $this->resolusiBarcode($kode);

        if (! $barcode || ! $barcode->siswa) {
            return [
                'hasil' => 'tidak_dikenal',
                'message' => 'Kode tidak dikenal. Pastikan kartu siswa masih berlaku.',
                'siswa' => null,
                'absen' => null,
            ];
        }

        $siswa = $barcode->siswa;
        $today = today()->toDateString();
        $waktu = now();
        $metode = in_array($metode, ['scan_qr', 'manual_guru'], true) ? $metode : 'scan_qr';

        // Absensi sudah ditutup (melewati jam tutup sekolah / batas_tutup).
        // Tolak scan apa pun kondisinya — siswa yang sudah tercatat,
        // yang Alpa, maupun yang baru pertama scan — agar konsisten
        // dengan pengaturan admin dan tidak lagi menerima absensi lewat
        // jam tutup sekolah.
        if ($this->isDiluarJamAbsen($waktu->format('H:i'), $today)) {
            $batasTutup = AbsensiSetting::get('batas_tutup', '12:00');

            return [
                'hasil' => 'diluar_jam',
                'message' => "Absensi sudah ditutup (melewati jam tutup sekolah {$batasTutup}). Scan tidak dapat dicatat.",
                'siswa' => $siswa,
                'absen' => null,
                'batas_tutup' => $batasTutup,
                'jam' => $waktu->format('H:i'),
            ];
        }

        $existing = Absen::where('id_siswa', $siswa->id_siswa)
            ->whereDate('tanggal', $today)
            ->first();

        if ($existing && $existing->status !== 'Alpa') {
            return [
                'hasil' => 'duplikat',
                'message' => "{$siswa->nama_siswa} sudah absen hari ini.",
                'siswa' => $siswa,
                'absen' => $existing,
            ];
        }

        $keterangan = $this->keteranganWaktu($waktu->format('H:i'));
        $idGuru = $idGuru ?? $this->guruPencatatId();

        if ($existing) {
            // Scan susulan: Alpa otomatis ditingkatkan menjadi Hadir.
            $existing->update([
                'id_guru' => $idGuru,
                'id_barcode' => $barcode->id_barcode,
                'metode' => $metode,
                'status' => 'Hadir',
                'keterangan' => $keterangan,
                'waktu_absen' => $waktu,
            ]);
            $absen = $existing;
            $message = "Hadir: {$siswa->nama_siswa} (Alpa otomatis diperbarui)";
        } else {
            $absen = Absen::create([
                'id_guru' => $idGuru,
                'id_siswa' => $siswa->id_siswa,
                'id_barcode' => $barcode->id_barcode,
                'metode' => $metode,
                'status' => 'Hadir',
                'keterangan' => $keterangan,
                'tanggal' => $today,
                'waktu_absen' => $waktu,
            ]);
            $message = "Hadir: {$siswa->nama_siswa}";
        }

        return [
            'hasil' => 'ok',
            'message' => $message,
            'siswa' => $siswa,
            'absen' => $absen,
            'jam' => $waktu->format('H:i'),
            'statusTampil' => $keterangan === 'Terlambat' ? 'Terlambat' : 'Hadir',
            'keterangan' => $keterangan,
            'upgrade' => (bool) $existing,
        ];
    }

    /**
     * Alpha otomatis: siswa tanpa baris absen pada $tanggal
     * dianggap Alpa dan dibuatkan record Alpa.
     *
     * Aturan:
     * - tanggal future ( > hari ini ) -> dilewati, return 0.
     * - tanggal lalu ( < hari ini ) -> langsung dibuatkan Alpa.
     * - tanggal hari ini -> hanya dibuatkan Alpa jika sudah
     *   melewati batas_tutup absensi (default 12:00), agar siswa
     *   yang datang terlambat masih bisa scan QR.
     *
     * @return int jumlah record Alpa otomatis yang dibuat
     */
    public function ensureAlphaOtomatis(string $tanggal, ?int $idRooms = null): int
    {
        $today = now()->toDateString();

        if ($tanggal > $today) {
            return 0;
        }

        // Saat guru mengunci presensi, siswa yang belum discan langsung
        // dijadikan Alpa walau belum melewati batas_tutup.
        $dipaksa = func_num_args() >= 2;

        if (! $dipaksa && $tanggal === $today && now()->format('H:i') <= AbsensiSetting::get('batas_tutup', '12:00')) {
            return 0;
        }

        $existingIds = Absen::whereDate('tanggal', $tanggal)
            ->when($idRooms, fn ($q) => $q->whereHas('siswa', fn ($s) => $s->where('id_kelas', $idRooms)))
            ->pluck('id_siswa')->toArray();

        $missing = Siswa::when($idRooms, fn ($q) => $q->where('id_kelas', $idRooms))
            ->when(! empty($existingIds), fn ($q) => $q->whereNotIn('id_siswa', $existingIds))
            ->get(['id_siswa']);

        if ($missing->isEmpty()) {
            return 0;
        }

        $guruId = $this->guruPencatatId();
        if (! $guruId) {
            return 0;
        }

        $now = now();
        $created = 0;
        foreach ($missing as $siswa) {
            try {
                $baru = Absen::whereDate('tanggal', $tanggal)
                    ->firstOrCreate(
                        ['id_siswa' => $siswa->id_siswa],
                        [
                            'id_guru' => $guruId,
                            'id_barcode' => null,
                            'metode' => 'manual_guru',
                            'status' => 'Alpa',
                            'keterangan' => 'Alpha otomatis - tanpa keterangan',
                            'waktu_absen' => $now,
                            'tanggal' => $tanggal,
                        ]
                    );

                if ($baru->wasRecentlyCreated) {
                    $created++;
                }
            } catch (QueryException $e) {
                // Abaikan hanya race-condition duplikat; error lain dilempar.
                if (! str_contains($e->getMessage(), 'Duplicate entry')) {
                    throw $e;
                }
            }
        }

        return $created;
    }
}
