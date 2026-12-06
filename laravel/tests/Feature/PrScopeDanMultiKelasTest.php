<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\Guru;
use App\Models\Kelas;
use App\Models\MataPelajaran;
use App\Models\Notifikasi;
use App\Models\Pr;
use App\Models\Siswa;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Dua perbaikan sekaligus:
 * 1. Daftar PR & log notifikasi di halaman guru hanya berisi data milik guru itu.
 * 2. Guru boleh mengampu lebih dari satu kelas (pivot guru_kelas).
 */
class PrScopeDanMultiKelasTest extends TestCase
{
    use RefreshDatabase;

    protected $admin;

    protected $guruA;

    protected $guruB;

    protected $kelas1;

    protected $kelas2;

    protected $kelas3;

    protected $mapelA1;

    protected $mapelA2;

    protected $mapelB;

    protected $siswa1;

    protected $siswa2;

    protected $siswa3;

    protected $prA;

    protected $prB;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = Admin::create([
            'nip' => 'ADMIN-PR-SCOPE',
            'nama_admin' => 'Admin PR Scope',
            'password' => 'password',
        ]);

        // Guru A mengampu dua kelas (1A dan 2A), guru B hanya kelas 3A.
        $this->guruA = Guru::create([
            'nip' => 'GURU-MULTI-KELAS',
            'nama_guru' => 'Guru Multi Kelas',
            'email' => 'guru.multi@example.test',
            'password' => 'password',
        ]);
        $this->guruB = Guru::create([
            'nip' => 'GURU-KELAS-TIGA',
            'nama_guru' => 'Guru Kelas Tiga',
            'email' => 'guru.tiga@example.test',
            'password' => 'password',
        ]);

        $this->kelas1 = Kelas::create(['paralel' => '1A Multi', 'tingkat' => 1]);
        $this->kelas2 = Kelas::create(['paralel' => '2A Multi', 'tingkat' => 2]);
        $this->kelas3 = Kelas::create(['paralel' => '3A Multi', 'tingkat' => 3]);

        $this->guruA->kelasAmpuan()->sync([$this->kelas1->id_kelas, $this->kelas2->id_kelas]);
        $this->guruA->update(['id_kelas' => $this->kelas1->id_kelas]);
        $this->guruB->kelasAmpuan()->sync([$this->kelas3->id_kelas]);

        $this->mapelA1 = MataPelajaran::create(['nama_mapel' => 'Matematika', 'id_kelas' => $this->kelas1->id_kelas]);
        $this->mapelA2 = MataPelajaran::create(['nama_mapel' => 'Matematika', 'id_kelas' => $this->kelas2->id_kelas]);
        $this->mapelB = MataPelajaran::create(['nama_mapel' => 'Bahasa Indonesia', 'id_kelas' => $this->kelas3->id_kelas]);
        $this->guruA->mapel()->sync([$this->mapelA1->id_mapel, $this->mapelA2->id_mapel]);
        $this->guruB->mapel()->sync([$this->mapelB->id_mapel]);

        $this->siswa1 = Siswa::create(['nama_siswa' => 'Siswa Satu', 'nisn' => '9300001001', 'id_kelas' => $this->kelas1->id_kelas, 'password' => 'password']);
        $this->siswa2 = Siswa::create(['nama_siswa' => 'Siswa Dua', 'nisn' => '9300001002', 'id_kelas' => $this->kelas2->id_kelas, 'password' => 'password']);
        $this->siswa3 = Siswa::create(['nama_siswa' => 'Siswa Tiga', 'nisn' => '9300001003', 'id_kelas' => $this->kelas3->id_kelas, 'password' => 'password']);

        $tenggat = Carbon::now()->addDays(3)->setTime(9, 0);

        $this->prA = Pr::create([
            'id_mapel' => $this->mapelA1->id_mapel,
            'id_guru' => $this->guruA->id_guru,
            'nama_pr' => 'PR Matematika Kelas Satu',
            'deskripsi' => 'Kerjakan latihan bab satu',
            'tanggal_tenggat' => $tenggat->format('Y-m-d H:i:s'),
        ]);

        $this->prB = Pr::create([
            'id_mapel' => $this->mapelB->id_mapel,
            'id_guru' => $this->guruB->id_guru,
            'nama_pr' => 'PR Bahasa Kelas Tiga',
            'deskripsi' => 'Kerjakan latihan bab tiga',
            'tanggal_tenggat' => $tenggat->format('Y-m-d H:i:s'),
        ]);

        Notifikasi::create([
            'id_guru' => $this->guruA->id_guru,
            'id_siswa' => $this->siswa1->id_siswa,
            'id_pr' => $this->prA->id_pr,
            'pesan' => 'Pesan untuk kelas satu',
        ]);

        Notifikasi::create([
            'id_guru' => $this->guruB->id_guru,
            'id_siswa' => $this->siswa3->id_siswa,
            'id_pr' => $this->prB->id_pr,
            'pesan' => 'Pesan untuk kelas tiga',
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

    // ----------------------------------------------------------------
    // Bagian 1: daftar PR & log notifikasi ter-scope per guru
    // ----------------------------------------------------------------

    public function test_daftar_pr_guru_hanya_berisi_pr_miliknya(): void
    {
        $response = $this->withSession($this->sesiGuru($this->guruA))->get(route('guru.notifikasi_pr.index'));

        $response->assertOk();
        $response->assertSee('PR Matematika Kelas Satu');
        $response->assertDontSee('PR Bahasa Kelas Tiga');
        $this->assertSame(1, (int) $response->viewData('totalPr'));
    }

    public function test_guru_tanpa_pr_melihat_daftar_kosong_tanpa_kebocoran(): void
    {
        $guruKosong = Guru::create([
            'nip' => 'GURU-TANPA-PR',
            'nama_guru' => 'Guru Tanpa PR',
            'email' => 'guru.kosong@example.test',
            'password' => 'password',
        ]);

        $response = $this->withSession($this->sesiGuru($guruKosong))->get(route('guru.notifikasi_pr.index'));

        $response->assertOk();
        $response->assertDontSee('PR Matematika Kelas Satu');
        $response->assertDontSee('PR Bahasa Kelas Tiga');
        $response->assertDontSee('Pesan untuk kelas satu');
        $response->assertDontSee('Pesan untuk kelas tiga');
        $this->assertSame(0, (int) $response->viewData('totalPr'));
        $this->assertSame(0, (int) $response->viewData('totalNotifikasi'));
    }

    public function test_log_notifikasi_guru_tidak_menampilkan_notifikasi_guru_lain(): void
    {
        $response = $this->withSession($this->sesiGuru($this->guruA))->get(route('guru.notifikasi_pr.index', ['tab' => 'notifikasi']));

        $response->assertOk();
        $response->assertSee('Pesan untuk kelas satu');
        $response->assertDontSee('Pesan untuk kelas tiga');
        $this->assertSame(1, (int) $response->viewData('totalNotifikasi'));
    }

    public function test_guru_tidak_bisa_membuka_detail_atau_form_edit_pr_guru_lain(): void
    {
        $this->withSession($this->sesiGuru($this->guruA))
            ->get(route('guru.notifikasi_pr.show', $this->prB->id_pr))
            ->assertForbidden();

        $this->withSession($this->sesiGuru($this->guruA))
            ->get(route('guru.notifikasi_pr.edit', $this->prB->id_pr))
            ->assertForbidden();

        // PR milik sendiri tetap bisa dibuka.
        $this->withSession($this->sesiGuru($this->guruA))
            ->get(route('guru.notifikasi_pr.show', $this->prA->id_pr))
            ->assertOk();
    }

    public function test_guru_tidak_bisa_mengubah_atau_menghapus_pr_guru_lain(): void
    {
        $this->withSession($this->sesiGuru($this->guruA))
            ->put(route('guru.notifikasi_pr.update', $this->prB->id_pr), [
                'nama_pr' => 'PR Diambil Alih',
                'id_mapel' => $this->mapelB->id_mapel,
                'tanggal_tenggat' => Carbon::now()->addDays(4)->setTime(9, 0)->format('Y-m-d H:i:s'),
                'deskripsi' => 'Percobaan ubah PR guru lain',
            ])
            ->assertForbidden();

        $this->withSession($this->sesiGuru($this->guruA))
            ->delete(route('guru.notifikasi_pr.destroy', $this->prB->id_pr))
            ->assertForbidden();

        $this->assertDatabaseHas('pr', ['id_pr' => $this->prB->id_pr, 'nama_pr' => 'PR Bahasa Kelas Tiga']);
    }

    public function test_guru_tidak_bisa_mengirim_notifikasi_untuk_pr_guru_lain(): void
    {
        $this->withSession($this->sesiGuru($this->guruA))
            ->post(route('guru.notifikasi_pr.kirim'), [
                'id_pr' => $this->prB->id_pr,
                'target_tipe' => 'siswa',
                'target_siswa' => [$this->siswa3->id_siswa],
                'pesan' => 'Pesan menyusup',
            ])
            ->assertForbidden();

        $this->assertSame(0, Notifikasi::where('pesan', 'Pesan menyusup')->count());
    }

    // ----------------------------------------------------------------
    // Bagian 2: guru boleh mengampu lebih dari satu kelas
    // ----------------------------------------------------------------

    public function test_guru_bisa_mengampu_beberapa_kelas(): void
    {
        $ids = $this->guruA->kelasAmpuanIds()->sort()->values()->all();

        $this->assertSame([(int) $this->kelas1->id_kelas, (int) $this->kelas2->id_kelas], $ids);
        $this->assertTrue($this->guruA->isLockedToKelas((int) $this->kelas1->id_kelas));
        $this->assertTrue($this->guruA->isLockedToKelas((int) $this->kelas2->id_kelas));
        $this->assertFalse($this->guruA->isLockedToKelas((int) $this->kelas3->id_kelas));
    }

    public function test_kelas_lama_di_kolom_guru_tetap_dipakai_kalau_pivot_kosong(): void
    {
        $guruLama = Guru::create([
            'nip' => 'GURU-DATA-LAMA',
            'nama_guru' => 'Guru Data Lama',
            'email' => 'guru.lama@example.test',
            'password' => 'password',
            'id_kelas' => $this->kelas3->id_kelas,
        ]);

        $this->assertSame([(int) $this->kelas3->id_kelas], $guruLama->kelasAmpuanIds()->all());
        $this->assertSame((int) $this->kelas3->id_kelas, $guruLama->lockedKelasId());
    }

    public function test_admin_bisa_menugaskan_guru_ke_beberapa_kelas_di_form_guru(): void
    {
        $this->withSession($this->sesiAdmin())
            ->post(route('guru.data.store'), [
                'nama' => 'Guru Baru Multi',
                'nip' => '777001',
                'email' => 'guru.baru@example.test',
                'username' => 'guru.baru',
                'password' => 'password123',
                'password_confirmation' => 'password123',
                'kelas_ids' => [$this->kelas1->id_kelas, $this->kelas3->id_kelas],
            ])
            ->assertRedirect(route('guru.data.index'));

        $guruBaru = Guru::where('email', 'guru.baru@example.test')->firstOrFail();
        $this->assertSame(
            [(int) $this->kelas1->id_kelas, (int) $this->kelas3->id_kelas],
            $guruBaru->kelasAmpuanIds()->sort()->values()->all()
        );
        // Kolom lama menyimpan kelas utama (kelas pertama).
        $this->assertSame((int) $this->kelas1->id_kelas, (int) $guruBaru->id_kelas);

        // Ubah jadi kelas 2 & 3 saja.
        $this->withSession($this->sesiAdmin())
            ->put(route('guru.data.update', $guruBaru->id_guru), [
                'nama' => 'Guru Baru Multi',
                'nip' => '777001',
                'email' => 'guru.baru@example.test',
                'username' => 'guru.baru',
                'kelas_ids' => [$this->kelas2->id_kelas, $this->kelas3->id_kelas],
            ])
            ->assertRedirect(route('guru.data.index'));

        $guruBaru->refresh();
        $this->assertSame(
            [(int) $this->kelas2->id_kelas, (int) $this->kelas3->id_kelas],
            $guruBaru->kelasAmpuanIds()->sort()->values()->all()
        );
        $this->assertSame((int) $this->kelas2->id_kelas, (int) $guruBaru->id_kelas);
    }

    public function test_halaman_data_guru_menampilkan_semua_kelas_yang_diampu(): void
    {
        $response = $this->withSession($this->sesiAdmin())->get(route('guru.data.index'));

        $response->assertOk();
        $response->assertSee('1A Multi, 2A Multi');

        $edit = $this->withSession($this->sesiAdmin())->get(route('guru.data.edit', $this->guruA->id_guru));
        $edit->assertOk();
        $edit->assertSee('name="kelas_ids[]"', false);
    }

    public function test_form_ujian_guru_menampilkan_semua_kelas_yang_diampu(): void
    {
        $response = $this->withSession($this->sesiGuru($this->guruA))->get(route('guru.ujian.create'));

        $response->assertOk();
        $kelasList = collect($response->viewData('kelasList'))->pluck('id_kelas')->map(fn ($id) => (int) $id)->sort()->values()->all();
        $this->assertSame([(int) $this->kelas1->id_kelas, (int) $this->kelas2->id_kelas], $kelasList);

        $siswaIds = collect($response->viewData('allSiswas'))->pluck('id_siswa')->map(fn ($id) => (int) $id)->sort()->values()->all();
        $this->assertSame([(int) $this->siswa1->id_siswa, (int) $this->siswa2->id_siswa], $siswaIds);
    }

    public function test_ujian_hanya_bisa_menargetkan_siswa_dari_kelas_yang_diampu(): void
    {
        $payload = [
            'judul_quiz' => 'Ulangan Harian Satu',
            'id_mapel' => $this->mapelA2->id_mapel,
            'tingkat_level' => 'mudah',
            'durasi_menit' => 30,
            'target_tipe' => 'pilihan',
            'deskripsi' => 'Ulangan kelas dua',
        ];

        // Siswa dari kelas yang tidak diampu ditolak.
        $this->withSession($this->sesiGuru($this->guruA))
            ->post(route('guru.ujian.store'), $payload + ['target_siswa' => [$this->siswa3->id_siswa]])
            ->assertSessionHasErrors('target_siswa');

        // Siswa dari kelas yang diampu diterima.
        $this->withSession($this->sesiGuru($this->guruA))
            ->post(route('guru.ujian.store'), $payload + ['target_siswa' => [$this->siswa2->id_siswa]])
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('quiz_target_siswa', ['id_siswa' => $this->siswa2->id_siswa]);
    }

    public function test_dropdown_absensi_guru_berisi_semua_kelas_yang_diampu(): void
    {
        $response = $this->withSession($this->sesiGuru($this->guruA))->get(route('guru.absen.index'));

        $response->assertOk();
        $ids = collect($response->viewData('kelasList'))->pluck('id_kelas')->map(fn ($id) => (int) $id)->sort()->values()->all();
        $this->assertSame([(int) $this->kelas1->id_kelas, (int) $this->kelas2->id_kelas], $ids);
    }
}
