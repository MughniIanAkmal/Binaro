<?php

namespace Tests\Feature;

use App\Models\Guru;
use App\Models\JadwalMataPelajaran;
use App\Models\Kelas;
use App\Models\MataPelajaran;
use App\Models\Notifikasi;
use App\Models\Pr;
use App\Models\Siswa;
use Carbon\Carbon;
use Database\Seeders\SiswaSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RoutingAuditTest extends TestCase
{
    use RefreshDatabase;

    protected $guru;

    protected $siswa;

    protected $kelas;

    protected $mapel;

    protected function setUp(): void
    {
        parent::setUp();

        $this->kelas = Kelas::create(['paralel' => '4A']);
        $this->mapel = MataPelajaran::create(['nama_mapel' => 'Matematika']);

        $this->guru = Guru::create([
            'nama_guru' => 'Guru Penguji',
            'nip' => '198501012010011099',
            'email' => 'guru.test@school.id',
            'username' => 'gurutest',
            'password' => bcrypt('password123'),
        ]);

        $this->siswa = Siswa::create([
            'nama_siswa' => 'Siswa Penguji',
            'nisn' => '9988776655',
            'email' => 'siswa.test@school.id',
            'id_kelas' => $this->kelas->id_kelas,
            'username' => 'siswatest',
            'password' => bcrypt('password123'),
        ]);
    }

    public function test_guest_is_redirected_to_login()
    {
        $response = $this->get('/guru/dashboard');
        $response->assertRedirect('/login');

        $response = $this->get('/siswa/dashboard');
        $response->assertRedirect('/login');

        $response = $this->get('/admin/dashboard');
        $response->assertRedirect('/login');
    }

    public function test_commit_login_form_authenticates_students_and_guru_dashboards()
    {
        $this->get('/login')
            ->assertOk()
            ->assertSee('Binaro')
            ->assertSee(route('login.post'), false);

        $this->post('/login', [
            'role' => 'siswa',
            'username' => '',
            'identity' => $this->siswa->nisn,
            'password' => 'password123',
        ])->assertRedirect('/siswa/dashboard');

        $this->withSession([])->post('/login', [
            'role' => 'guru',
            'username' => '',
            'identity' => $this->siswa->nisn,
            'password' => 'password123',
        ])->assertRedirect('/login')
            ->assertSessionHas('error');

        $this->withSession([])->post('/login', [
            'role' => 'siswa',
            'username' => '',
            'identity' => $this->guru->nip,
            'password' => 'password123',
        ])->assertRedirect('/login')
            ->assertSessionHas('error');

        $this->withSession([])->get('/siswa/dashboard')
            ->assertOk()
            ->assertSee('Halo, Siswa Penguji!');

        $this->post('/login', [
            'role' => 'guru',
            'username' => '',
            'identity' => $this->guru->nip,
            'password' => 'password123',
        ])->assertRedirect('/guru/dashboard');

        $this->withSession([
            'user_id' => $this->guru->id_guru,
            'user_type' => 'guru',
            'user_name' => $this->guru->nama_guru,
        ])->get('/guru/dashboard')
            ->assertOk()
            ->assertSee('Guru Penguji');
    }

    public function test_student_seeder_runs_repeatedly_with_current_schema()
    {
        $this->seed(SiswaSeeder::class);
        $this->seed(SiswaSeeder::class);

        $this->assertDatabaseHas('siswa', [
            'nisn' => '0012345601',
            'nama_siswa' => 'Aditya Pratama',
        ]);
        $this->assertSame(5, Siswa::whereIn('nisn', [
            '0012345601',
            '0012345602',
            '0012345603',
            '0012345604',
            '0012345605',
        ])->count());
    }

    public function test_siswa_role_route_protections()
    {
        // Login as siswa
        $session = [
            'user_id' => $this->siswa->id_siswa,
            'user_type' => 'siswa',
            'user_name' => $this->siswa->nama_siswa,
        ];

        // Access Siswa Dashboard
        $response = $this->withSession($session)->get('/siswa/dashboard');
        $response->assertStatus(200);

        // Access Siswa Mapel
        $response = $this->withSession($session)->get('/siswa/mapel');
        $response->assertStatus(200);

        // Unauthorized access to Guru routes -> redirected to siswa dashboard
        $response = $this->withSession($session)->get('/guru/dashboard');
        $response->assertRedirect('/siswa/dashboard');

        // Unauthorized access to Admin routes -> redirected to siswa dashboard
        $response = $this->withSession($session)->get('/admin/dashboard');
        $response->assertRedirect('/siswa/dashboard');

        // Visiting /siswa as siswa redirects to /siswa/dashboard
        $response = $this->withSession($session)->get('/siswa');
        $response->assertRedirect('/siswa/dashboard');
    }

    public function test_guru_role_route_protections()
    {
        // Login as guru
        $session = [
            'user_id' => $this->guru->id_guru,
            'user_type' => 'guru',
            'user_name' => $this->guru->nama_guru,
        ];

        // Access Guru Dashboard
        $response = $this->withSession($session)->get('/guru/dashboard');
        $response->assertStatus(200);

        // Access Guru Materi Index
        $response = $this->withSession($session)->get('/guru/materi');
        $response->assertStatus(200);

        // Access Mapel
        $response = $this->withSession($session)->get('/mapel');
        $response->assertStatus(200);

        // Access Absensi
        $response = $this->withSession($session)->get(route('absensi.rekap'));
        $response->assertStatus(200);

        // Access Siswa Management (Allowed for Guru & Admin)
        $response = $this->withSession($session)->get('/siswa');
        $response->assertStatus(200);

        // Unauthorized access to Admin QR Management
        $response = $this->withSession($session)->get('/admin/qr-siswa');
        $response->assertRedirect('/guru/dashboard');

        // Unauthorized access to Guru Account Creation (Admin only)
        $response = $this->withSession($session)->get('/guru/create');
        $response->assertRedirect('/guru/dashboard');

        // Access Guru Jadwal Mengajar
        $response = $this->withSession($session)->get('/guru/jadwal-mengajar');
        $response->assertStatus(200);

        // Access Guru Rekap Absensi
        $response = $this->withSession($session)->get(route('absensi.rekap'));
        $response->assertStatus(200);
    }

    public function test_admin_role_route_access()
    {
        // Login as admin
        $session = [
            'user_id' => 1,
            'user_type' => 'admin',
            'user_name' => 'Administrator',
        ];

        // Access Admin Dashboard & root admin
        $response = $this->withSession($session)->get('/admin/dashboard');
        $response->assertStatus(200);

        $response = $this->withSession($session)->get('/admin');
        $response->assertRedirect('/admin/dashboard');

        // Access Admin Rekap
        $response = $this->withSession($session)->get('/absensi/rekap');
        $response->assertStatus(200);

        // Access Admin QR Siswa
        $response = $this->withSession($session)->get('/admin/qr-siswa');
        $response->assertStatus(200);

        // Access Guru CRUD
        $response = $this->withSession($session)->get('/guru');
        $response->assertStatus(200);

        $response = $this->withSession($session)->get('/guru/create');
        $response->assertStatus(200);

        // Access Siswa CRUD
        $response = $this->withSession($session)->get('/siswa');
        $response->assertStatus(200);

        $response = $this->withSession($session)->get('/siswa/create');
        $response->assertStatus(200);

        // Access Absensi
        $response = $this->withSession($session)->get(route('absensi.rekap'));
        $response->assertStatus(200);
    }

    public function test_guru_dashboard_shows_learning_shortcuts_and_schedule_context()
    {
        $response = $this->withSession([
            'user_id' => $this->guru->id_guru,
            'user_type' => 'guru',
            'user_name' => $this->guru->nama_guru,
        ])->get('/guru/dashboard');

        $response->assertOk()
            ->assertSee('Mata Pelajaran')
            ->assertSee('Jadwal Mengajar')
            ->assertSee('Kelola PR')
            ->assertViewHas('jadwalHariIni')
            ->assertViewHas('mapelById');
    }

    public function test_guru_dashboard_shows_schedule_for_current_day_and_date()
    {
        $this->travelTo(Carbon::create(2026, 11, 10, 8, 0, 0, 'Asia/Jakarta'));

        JadwalMataPelajaran::create([
            'id_mapel' => $this->mapel->id_mapel,
            'id_guru' => $this->guru->id_guru,
            'id_kelas' => $this->kelas->id_kelas,
            'hari' => 'Selasa',
            'jam' => '07:00-08:00',
        ]);
        JadwalMataPelajaran::create([
            'id_mapel' => $this->mapel->id_mapel,
            'id_guru' => $this->guru->id_guru,
            'id_kelas' => $this->kelas->id_kelas,
            'hari' => 'Senin',
            'jam' => '09:00-10:00',
        ]);

        $response = $this->withSession([
            'user_id' => $this->guru->id_guru,
            'user_type' => 'guru',
            'user_name' => $this->guru->nama_guru,
        ])->get('/guru/dashboard');

        $response->assertOk()
            ->assertSee('Selasa, 10 November 2026')
            ->assertViewHas('jadwalHariIni', function ($jadwalHariIni) {
                return $jadwalHariIni->count() === 1
                    && $jadwalHariIni->first()->hari === 'Selasa'
                    && $jadwalHariIni->first()->jam === '07:00-08:00';
            });
    }

    public function test_guru_dashboard_shows_only_active_prs_from_notification_data()
    {
        $this->travelTo(Carbon::create(2026, 11, 10, 8, 0, 0, 'Asia/Jakarta'));

        $prAktif = Pr::create([
            'id_mapel' => $this->mapel->id_mapel,
            'id_guru' => $this->guru->id_guru,
            'nama_pr' => 'PR Masih Berjalan',
            'tanggal_tenggat' => Carbon::now()->addDay(),
        ]);
        Pr::create([
            'id_mapel' => $this->mapel->id_mapel,
            'id_guru' => $this->guru->id_guru,
            'nama_pr' => 'PR Sudah Berakhir',
            'tanggal_tenggat' => Carbon::now()->subMinute(),
        ]);
        $guruLain = Guru::create([
            'nama_guru' => 'Guru Lain',
            'nip' => '198501012010011100',
            'password' => bcrypt('password123'),
        ]);
        Pr::create([
            'id_mapel' => $this->mapel->id_mapel,
            'id_guru' => $guruLain->id_guru,
            'nama_pr' => 'PR Guru Lain',
            'tanggal_tenggat' => Carbon::now()->addDay(),
        ]);

        foreach (['Notifikasi pertama', 'Notifikasi kedua'] as $pesan) {
            Notifikasi::create([
                'id_guru' => $this->guru->id_guru,
                'id_siswa' => $this->siswa->id_siswa,
                'id_pr' => $prAktif->id_pr,
                'pesan' => $pesan,
            ]);
        }

        $response = $this->withSession([
            'user_id' => $this->guru->id_guru,
            'user_type' => 'guru',
            'user_name' => $this->guru->nama_guru,
        ])->get('/guru/dashboard');

        $response->assertOk()
            ->assertSee('PR Masih Berjalan')
            ->assertDontSee('PR Sudah Berakhir')
            ->assertDontSee('PR Guru Lain')
            ->assertSee('Notifikasi terkirim')
            ->assertViewHas('prAktif', 1)
            ->assertViewHas('prs', function ($prs) use ($prAktif) {
                return $prs->count() === 1
                    && $prs->first()->id_pr === $prAktif->id_pr
                    && $prs->first()->notifikasi_count === 2;
            });
    }
}
