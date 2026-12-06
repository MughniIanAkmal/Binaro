<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\Guru;
use App\Models\HasilKuisSiswa;
use App\Models\Kelas;
use App\Models\MataPelajaran;
use App\Models\Quiz;
use App\Models\Siswa;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Guru hanya boleh melihat dan mengelola rekap nilai ujian miliknya sendiri.
 */
class RekapNilaiAksesGuruTest extends TestCase
{
    use RefreshDatabase;

    protected $guruA;

    protected $guruB;

    protected $admin;

    protected $siswa;

    protected $ujianA;

    protected $ujianB;

    protected $hasilA;

    protected function setUp(): void
    {
        parent::setUp();

        $this->guruA = Guru::create([
            'nip' => 'GURU-A-REKAP',
            'nama_guru' => 'Guru Pemilik Ujian',
            'email' => 'guru.a.rekap@example.test',
            'password' => 'password',
        ]);

        $this->guruB = Guru::create([
            'nip' => 'GURU-B-REKAP',
            'nama_guru' => 'Guru Lain',
            'email' => 'guru.b.rekap@example.test',
            'password' => 'password',
        ]);

        $this->admin = Admin::create([
            'nip' => 'ADMIN-REKAP',
            'nama_admin' => 'Administrator Rekap',
            'password' => 'password',
        ]);

        $kelas = Kelas::create(['paralel' => 'Kelas Akses Rekap']);

        $this->siswa = Siswa::create([
            'nama_siswa' => 'Siswa Akses Rekap',
            'nisn' => '9200000002',
            'id_kelas' => $kelas->id_kelas,
            'password' => 'password',
        ]);

        $mapel = MataPelajaran::create(['nama_mapel' => 'IPA Akses Rekap']);

        $this->ujianA = Quiz::create([
            'id_guru' => $this->guruA->id_guru,
            'id_mapel' => $mapel->id_mapel,
            'judul_quiz' => 'Ujian Milik Guru A',
            'nama_quiz' => 'Ujian Milik Guru A',
            'durasi_menit' => 60,
        ]);

        $this->ujianB = Quiz::create([
            'id_guru' => $this->guruB->id_guru,
            'id_mapel' => $mapel->id_mapel,
            'judul_quiz' => 'Ujian Milik Guru B',
            'nama_quiz' => 'Ujian Milik Guru B',
            'durasi_menit' => 60,
        ]);

        $this->hasilA = HasilKuisSiswa::create([
            'id_quiz' => $this->ujianA->id_quiz,
            'id_siswa' => $this->siswa->id_siswa,
            'jumlah_benar' => 4,
            'jumlah_salah' => 1,
            'nilai_akhir' => 80,
            'waktu_menit' => 30,
            'status_kirim' => false,
        ]);
    }

    private function sesiGuru(Guru $guru): array
    {
        return [
            'user_id' => $guru->id_guru,
            'user_type' => 'guru',
            'user_name' => $guru->nama_guru,
        ];
    }

    private function sesiAdmin(): array
    {
        return [
            'user_id' => $this->admin->id_admin,
            'user_type' => 'admin',
            'user_name' => $this->admin->nama_admin,
        ];
    }

    public function test_dropdown_rekap_hanya_memuat_ujian_milik_guru_sendiri(): void
    {
        $response = $this->withSession($this->sesiGuru($this->guruB))->get(route('rekap_nilai.index'));

        $response->assertOk();
        $response->assertSee('Ujian Milik Guru B');
        $response->assertDontSee('Ujian Milik Guru A');
    }

    public function test_guru_tidak_bisa_membuka_rekap_ujian_guru_lain(): void
    {
        $this->withSession($this->sesiGuru($this->guruB))
            ->get(route('rekap_nilai.index', ['quiz_id' => $this->ujianA->id_quiz]))
            ->assertForbidden();
    }

    public function test_guru_bisa_membuka_rekap_ujian_miliknya_sendiri(): void
    {
        $response = $this->withSession($this->sesiGuru($this->guruA))
            ->get(route('rekap_nilai.index', ['quiz_id' => $this->ujianA->id_quiz]));

        $response->assertOk();
        $response->assertSee('Ujian Milik Guru A');
        $response->assertSee('Siswa Akses Rekap');
    }

    public function test_guru_tidak_bisa_mengirim_nilai_ujian_guru_lain(): void
    {
        $this->withSession($this->sesiGuru($this->guruB))
            ->post(route('rekap_nilai.kirim_semua', $this->ujianA->id_quiz))
            ->assertForbidden();

        $this->assertFalse((bool) $this->hasilA->fresh()->status_kirim);
    }

    public function test_guru_tidak_bisa_menjadwalkan_remedial_ujian_guru_lain(): void
    {
        $this->withSession($this->sesiGuru($this->guruB))
            ->post(route('rekap_nilai.jadwalkan_remedial', $this->ujianA->id_quiz))
            ->assertForbidden();
    }

    public function test_guru_tidak_bisa_mengunduh_rekap_ujian_guru_lain(): void
    {
        $this->withSession($this->sesiGuru($this->guruB))
            ->get(route('guru.quiz.export', $this->ujianA->id_quiz))
            ->assertForbidden();
    }

    public function test_guru_tidak_bisa_memberi_umpan_balik_pada_hasil_ujian_guru_lain(): void
    {
        $this->withSession($this->sesiGuru($this->guruB))
            ->post(route('rekap_nilai.feedback'), [
                'id_hasil' => $this->hasilA->id_hasil,
                'catatan_guru' => 'Catatan dari guru lain.',
            ])
            ->assertForbidden();

        $this->assertNull($this->hasilA->fresh()->catatan_guru);
    }

    public function test_admin_tetap_melihat_semua_ujian_di_rekap(): void
    {
        $response = $this->withSession($this->sesiAdmin())->get(route('rekap_nilai.index'));

        $response->assertOk();
        $response->assertSee('Ujian Milik Guru A');
        $response->assertSee('Ujian Milik Guru B');
    }
}
