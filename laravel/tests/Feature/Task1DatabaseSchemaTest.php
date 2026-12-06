<?php

namespace Tests\Feature;

use App\Models\Barcode;
use App\Models\Siswa;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class Task1DatabaseSchemaTest extends TestCase
{
    use RefreshDatabase;

    public function test_academic_system_tables_exist(): void
    {
        $tables = ['admin', 'guru', 'mata_pelajaran', 'kelas', 'siswa', 'barcode', 'absen'];
        foreach ($tables as $table) {
            $this->assertTrue(Schema::hasTable($table), "Table {$table} missing from schema.");
        }
    }

    public function test_table_columns_and_defaults(): void
    {
        $this->assertTrue(Schema::hasColumns('guru', ['id_guru', 'nip', 'nama_guru', 'nomor_hp', 'password']));
        $this->assertTrue(Schema::hasColumns('siswa', ['id_siswa', 'id_kelas', 'nisn', 'nama_siswa', 'nomor_hp', 'password', 'foto_profil']));
        $this->assertFalse(Schema::hasColumn('siswa', 'id_mapel'));
        $this->assertTrue(Schema::hasColumns('kelas', ['id_kelas', 'paralel']));
        $this->assertTrue(Schema::hasColumns('barcode', ['id_barcode', 'id_siswa', 'kode_barcode']));
        $this->assertFalse(Schema::hasColumn('barcode', 'qr_image_path'));
        $this->assertFalse(Schema::hasColumn('barcode', 'is_active'));
        $this->assertTrue(Schema::hasTable('pengaturan_absensi'));
        $this->assertTrue(Schema::hasTable('slot_waktu'));
        $this->assertTrue(Schema::hasTable('guru_mata_pelajaran'));
        $this->assertFalse(Schema::hasTable('absensi_settings'));
        $this->assertFalse(Schema::hasTable('time_slots'));
        $this->assertFalse(Schema::hasTable('guru_mapel'));
        $this->assertFalse(Schema::hasTable('nilai'));
        $this->assertFalse(Schema::hasTable('hasil_nilai'));
        $this->assertTrue(Schema::hasColumns('absen', ['id_absen', 'id_guru', 'id_siswa', 'id_barcode', 'status', 'keterangan', 'berkas_surat', 'metode', 'waktu_absen', 'tanggal']));
    }

    public function test_siswa_observer_auto_creates_barcode(): void
    {
        $siswa = Siswa::create([
            'nisn' => '1234567890',
            'nama_siswa' => 'Budi Santoso',
            'password' => bcrypt('password'),
        ]);

        $this->assertDatabaseHas('barcode', [
            'id_siswa' => $siswa->id_siswa,
        ]);

        $barcode = Barcode::where('id_siswa', $siswa->id_siswa)->first();
        $this->assertNotNull($barcode);
        $this->assertStringStartsWith('SK1-1234567890-', $barcode->kode_barcode);
    }
}
