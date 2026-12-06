<?php

namespace Tests\Feature;

use App\Models\Guru;
use App\Models\HasilKuisSiswa;
use App\Models\Kelas;
use App\Models\MataPelajaran;
use App\Models\Quiz;
use App\Models\Siswa;
use App\Models\SoalQuiz;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/**
 * Membuktikan halaman Rekap Nilai benar-benar memakai data dari modul
 * Ujian Online: ujian yang dibuat guru -> dikerjakan siswa lewat API ->
 * muncul di rekap -> nilai dirilis -> siswa melihat nilainya.
 */
class RekapNilaiTerhubungUjianTest extends TestCase
{
    use RefreshDatabase;

    protected $guru;

    protected $siswa;

    protected $ujian;

    protected $soal;

    protected function setUp(): void
    {
        parent::setUp();

        $this->guru = Guru::create([
            'nip' => 'GURU-REKAP-1',
            'nama_guru' => 'Guru Rekap Ujian',
            'email' => 'guru.rekap.ujian@example.test',
            'password' => 'password',
        ]);

        $kelas = Kelas::create(['paralel' => 'Kelas Rekap Ujian']);

        $this->siswa = Siswa::create([
            'nama_siswa' => 'Siswa Rekap Ujian',
            'nisn' => '9200000001',
            'id_kelas' => $kelas->id_kelas,
            'password' => 'password',
        ]);

        $mapel = MataPelajaran::create(['nama_mapel' => 'Matematika Rekap']);

        $this->ujian = Quiz::create([
            'id_guru' => $this->guru->id_guru,
            'id_mapel' => $mapel->id_mapel,
            'judul_quiz' => 'Ujian Tengah Semester',
            'nama_quiz' => 'Ujian Tengah Semester',
            'durasi_menit' => 45,
        ]);

        $this->soal = SoalQuiz::create([
            'id_quiz' => $this->ujian->id_quiz,
            'pertanyaan' => 'Pilih jawaban yang benar.',
            'opsi_a' => 'Jawaban benar',
            'opsi_b' => 'Jawaban salah',
            'opsi_c' => 'Jawaban salah',
            'opsi_d' => 'Jawaban salah',
            'kunci_jawaban' => 'A',
        ]);
    }

    private function sesiGuru(): array
    {
        return [
            'user_id' => $this->guru->id_guru,
            'user_type' => 'guru',
            'user_name' => $this->guru->nama_guru,
        ];
    }

    private function kumpulkanUjian(): void
    {
        Sanctum::actingAs($this->siswa);

        $this->postJson("/api/siswa/ujian/{$this->ujian->id_quiz}/submit", [
            'jawaban' => [$this->soal->id_soal => 'A'],
            'waktu_menit' => 12,
        ])->assertOk();
    }

    public function test_ujian_yang_dikumpulkan_siswa_muncul_di_halaman_rekap_nilai(): void
    {
        $this->kumpulkanUjian();

        $response = $this->withSession($this->sesiGuru())
            ->get(route('rekap_nilai.index', ['quiz_id' => $this->ujian->id_quiz]));

        $response->assertOk();
        $response->assertSee('Ujian Tengah Semester');
        $response->assertSee('Siswa Rekap Ujian');

        $hasils = $response->viewData('hasils');
        $this->assertCount(1, $hasils);
        $this->assertSame((int) $this->siswa->id_siswa, (int) $hasils->first()->id_siswa);
        $this->assertGreaterThan(0, (int) $hasils->first()->nilai_akhir);
    }

    public function test_ujian_baru_langsung_terpilih_di_dropdown_rekap_nilai(): void
    {
        $response = $this->withSession($this->sesiGuru())->get(route('rekap_nilai.index'));

        $response->assertOk();
        $response->assertSee('Ujian Tengah Semester');
        $this->assertSame((int) $this->ujian->id_quiz, (int) $response->viewData('selectedQuizId'));
    }

    public function test_kirim_nilai_dari_rekap_membuat_hasil_terlihat_oleh_siswa(): void
    {
        $this->kumpulkanUjian();

        $hasil = HasilKuisSiswa::firstOrFail();
        $this->assertFalse((bool) $hasil->status_kirim);

        $this->withSession($this->sesiGuru())
            ->post(route('rekap_nilai.kirim_semua', $this->ujian->id_quiz))
            ->assertSessionHas('success');

        $hasil->refresh();
        $this->assertTrue((bool) $hasil->status_kirim);
        $this->assertNotNull($hasil->waktu_kirim);

        $notifikasi = $this->siswa->notifications()->latest()->first();
        $this->assertNotNull($notifikasi);
        $this->assertSame('nilai_ujian_dirilis', $notifikasi->data['jenis']);

        Sanctum::actingAs($this->siswa);
        $result = $this->getJson("/api/siswa/ujian/{$this->ujian->id_quiz}/result");
        $result->assertOk();
        $this->assertTrue($result->json('data.is_published'));
        $this->assertNotNull($result->json('data.nilai_akhir'));
    }

    public function test_ambang_lulus_dan_remedial_mengikuti_kkm_di_config(): void
    {
        // KKM aplikasi = 75, jadi nilai 72 harus masuk daftar remedial.
        $this->assertSame(75.0, (float) config('binaro.kkm'));

        HasilKuisSiswa::create([
            'id_quiz' => $this->ujian->id_quiz,
            'id_siswa' => $this->siswa->id_siswa,
            'jumlah_benar' => 7,
            'jumlah_salah' => 3,
            'nilai_akhir' => 72,
            'waktu_menit' => 20,
            'status_kirim' => false,
        ]);

        $response = $this->withSession($this->sesiGuru())
            ->get(route('rekap_nilai.index', ['quiz_id' => $this->ujian->id_quiz]));

        $response->assertOk();
        $response->assertSee('Jadwalkan Remedial Otomatis untuk 1 Siswa');
    }

    public function test_rekap_nilai_menolak_quiz_id_yang_tidak_ada_tanpa_error_500(): void
    {
        $response = $this->withSession($this->sesiGuru())->get(route('rekap_nilai.index', ['quiz_id' => 999999]));

        $response->assertStatus(200);
    }
}
