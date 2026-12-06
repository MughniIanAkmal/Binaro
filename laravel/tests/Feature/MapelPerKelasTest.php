<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\Guru;
use App\Models\Kelas;
use App\Models\MataPelajaran;
use App\Models\Pr;
use App\Models\Siswa;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/**
 * Mata pelajaran dibagi per kelas: "Bahasa Inggris" kelas 1 dan kelas 2
 * adalah dua mapel terpisah sehingga gurunya bisa berbeda.
 */
class MapelPerKelasTest extends TestCase
{
    use RefreshDatabase;

    protected $guruKelas1;

    protected $guruKelas2;

    protected $admin;

    protected $kelas1;

    protected $kelas2;

    protected $mapelKelas1;

    protected $mapelKelas2;

    protected $siswa1;

    protected $siswa2;

    protected function setUp(): void
    {
        parent::setUp();

        $this->guruKelas1 = Guru::create([
            'nip' => 'GURU-ING-KELAS-1',
            'nama_guru' => 'Guru Inggris Kelas Satu',
            'email' => 'guru.ing1@example.test',
            'password' => 'password',
        ]);

        $this->guruKelas2 = Guru::create([
            'nip' => 'GURU-ING-KELAS-2',
            'nama_guru' => 'Guru Inggris Kelas Dua',
            'email' => 'guru.ing2@example.test',
            'password' => 'password',
        ]);

        $this->admin = Admin::create([
            'nip' => 'ADMIN-MAPEL-PER-KELAS',
            'nama_admin' => 'Admin Mapel Per Kelas',
            'password' => 'password',
        ]);

        $this->kelas1 = Kelas::create(['paralel' => '1A Per Kelas', 'tingkat' => 1]);
        $this->kelas2 = Kelas::create(['paralel' => '2A Per Kelas', 'tingkat' => 2]);

        $this->mapelKelas1 = MataPelajaran::create([
            'nama_mapel' => 'Bahasa Inggris',
            'id_kelas' => $this->kelas1->id_kelas,
        ]);
        $this->mapelKelas1->gurus()->sync([$this->guruKelas1->id_guru]);

        $this->mapelKelas2 = MataPelajaran::create([
            'nama_mapel' => 'Bahasa Inggris',
            'id_kelas' => $this->kelas2->id_kelas,
        ]);
        $this->mapelKelas2->gurus()->sync([$this->guruKelas2->id_guru]);

        $this->siswa1 = Siswa::create([
            'nama_siswa' => 'Siswa Kelas Satu',
            'nisn' => '9200001001',
            'id_kelas' => $this->kelas1->id_kelas,
            'password' => 'password',
        ]);

        $this->siswa2 = Siswa::create([
            'nama_siswa' => 'Siswa Kelas Dua',
            'nisn' => '9200001002',
            'id_kelas' => $this->kelas2->id_kelas,
            'password' => 'password',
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

    /** Tenggat PR yang lolos guardrail: besok (bukan Minggu) pukul 09:00. */
    private function tenggatValid(): string
    {
        $tenggat = Carbon::now()->addDay()->setTime(9, 0);

        while ($tenggat->isSunday()) {
            $tenggat->addDay()->setTime(9, 0);
        }

        return $tenggat->format('Y-m-d H:i:s');
    }

    public function test_admin_bisa_membuat_mapel_sama_untuk_kelas_berbeda_dengan_guru_berbeda(): void
    {
        $kelas3 = Kelas::create(['paralel' => '3A Per Kelas', 'tingkat' => 3]);

        $this->withSession($this->sesiAdmin())
            ->post(route('mapel.store'), [
                'nama_mapel' => 'Bahasa Inggris',
                'id_kelas' => $kelas3->id_kelas,
                'id_guru' => $this->guruKelas2->id_guru,
            ])
            ->assertRedirect(route('mapel.index'));

        $this->assertSame(3, MataPelajaran::where('nama_mapel', 'Bahasa Inggris')->count());

        $mapel = MataPelajaran::where('nama_mapel', 'Bahasa Inggris')->where('id_kelas', $kelas3->id_kelas)->first();
        $this->assertNotNull($mapel);
        $this->assertSame([(int) $this->guruKelas2->id_guru], $mapel->gurus()->pluck('guru.id_guru')->map(fn ($id) => (int) $id)->all());
    }

    public function test_nama_mapel_yang_sama_di_kelas_sama_tetap_ditolak(): void
    {
        $this->withSession($this->sesiAdmin())
            ->post(route('mapel.store'), [
                'nama_mapel' => 'Bahasa Inggris',
                'id_kelas' => $this->kelas1->id_kelas,
            ])
            ->assertSessionHasErrors('nama_mapel');

        $this->assertSame(2, MataPelajaran::where('nama_mapel', 'Bahasa Inggris')->count());
    }

    public function test_halaman_mapel_guru_hanya_berisi_mapel_kelas_yang_dia_ampu(): void
    {
        $response = $this->withSession($this->sesiGuru($this->guruKelas1))->get(route('mapel.index'));

        $response->assertOk();
        $ids = collect($response->viewData('mapelList')->items())->pluck('id_mapel')->map(fn ($id) => (int) $id)->all();
        $this->assertSame([(int) $this->mapelKelas1->id_mapel], $ids);
        $response->assertSee('1A Per Kelas');
        $response->assertDontSee('2A Per Kelas');
    }

    public function test_form_pr_guru_hanya_menampilkan_mapel_miliknya_beserta_label_kelas(): void
    {
        $response = $this->withSession($this->sesiGuru($this->guruKelas1))->get(route('guru.notifikasi_pr.create'));

        $response->assertOk();
        $ids = collect($response->viewData('mapels'))->pluck('id_mapel')->map(fn ($id) => (int) $id)->all();
        $this->assertSame([(int) $this->mapelKelas1->id_mapel], $ids);
        $response->assertSee('Bahasa Inggris — Kelas 1A Per Kelas');
        $response->assertDontSee('Bahasa Inggris — Kelas 2A Per Kelas');
    }

    public function test_guru_tidak_bisa_membuat_pr_untuk_mapel_kelas_lain(): void
    {
        $this->withSession($this->sesiGuru($this->guruKelas1))
            ->post(route('guru.notifikasi_pr.store'), [
                'nama_pr' => 'PR Bahasa Inggris Kelas Dua',
                'id_mapel' => $this->mapelKelas2->id_mapel,
                'tanggal_tenggat' => $this->tenggatValid(),
                'deskripsi' => 'PR untuk kelas lain',
            ])
            ->assertSessionHas('error');

        $this->assertSame(0, Pr::where('nama_pr', 'PR Bahasa Inggris Kelas Dua')->count());
    }

    public function test_guru_bisa_membuat_pr_untuk_mapel_kelas_yang_dia_ampu(): void
    {
        $this->withSession($this->sesiGuru($this->guruKelas1))
            ->post(route('guru.notifikasi_pr.store'), [
                'nama_pr' => 'PR Bahasa Inggris Kelas Satu',
                'id_mapel' => $this->mapelKelas1->id_mapel,
                'tanggal_tenggat' => $this->tenggatValid(),
                'deskripsi' => 'PR kelas satu',
            ]);

        $pr = Pr::where('nama_pr', 'PR Bahasa Inggris Kelas Satu')->first();
        $this->assertNotNull($pr);
        $this->assertSame((int) $this->mapelKelas1->id_mapel, (int) $pr->id_mapel);
        $this->assertSame((int) $this->guruKelas1->id_guru, (int) $pr->id_guru);
    }

    public function test_dropdown_mapel_ujian_guru_menampilkan_label_kelas(): void
    {
        $response = $this->withSession($this->sesiGuru($this->guruKelas2))->get(route('guru.ujian.create'));

        $response->assertOk();
        $response->assertSee('Bahasa Inggris — Kelas 2A Per Kelas');
        $response->assertDontSee('Bahasa Inggris — Kelas 1A Per Kelas');
    }

    public function test_filter_mapel_di_halaman_pr_hanya_berisi_mapel_guru_sendiri(): void
    {
        $response = $this->withSession($this->sesiGuru($this->guruKelas2))->get(route('guru.notifikasi_pr.index'));

        $response->assertOk();
        $ids = collect($response->viewData('mapels'))->pluck('id_mapel')->map(fn ($id) => (int) $id)->all();
        $this->assertSame([(int) $this->mapelKelas2->id_mapel], $ids);
        $response->assertSee('Bahasa Inggris — Kelas 2A Per Kelas');
        $response->assertDontSee('Bahasa Inggris — Kelas 1A Per Kelas');
    }

    public function test_siswa_hanya_melihat_mapel_dan_guru_sesuai_kelasnya(): void
    {
        Sanctum::actingAs($this->siswa1);
        $res1 = $this->getJson('/api/siswa/mapel')->assertOk();
        $res1->assertJsonCount(1, 'data.mapel');
        $res1->assertJsonPath('data.mapel.0.id_mapel', (int) $this->mapelKelas1->id_mapel);
        $res1->assertJsonPath('data.mapel.0.guru', $this->guruKelas1->nama_guru);

        Sanctum::actingAs($this->siswa2);
        $res2 = $this->getJson('/api/siswa/mapel')->assertOk();
        $res2->assertJsonCount(1, 'data.mapel');
        $res2->assertJsonPath('data.mapel.0.id_mapel', (int) $this->mapelKelas2->id_mapel);
        $res2->assertJsonPath('data.mapel.0.guru', $this->guruKelas2->nama_guru);
    }
}
