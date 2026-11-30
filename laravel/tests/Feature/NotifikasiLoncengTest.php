<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\Guru;
use App\Models\HasilKuisSiswa;
use App\Models\MataPelajaran;
use App\Models\Notifikasi;
use App\Models\Pr;
use App\Models\Quiz;
use App\Models\Siswa;
use App\Models\SoalQuiz;
use App\Notifications\NotifikasiBinaro;
use App\Services\NotifikasiService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Collection;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class NotifikasiLoncengTest extends TestCase
{
    use RefreshDatabase;

    public function test_pengguna_terautentikasi_dapat_memuat_data_lonceng(): void
    {
        $admin = $this->buatAdmin('ADMIN-TEST-1');

        $response = $this->withSession([
            'user_id' => $admin->id_admin,
            'user_type' => 'admin',
        ])->getJson('/notifikasi');

        $response->assertOk()
            ->assertJsonPath('jumlah_belum_dibaca', 0)
            ->assertJsonPath('notifikasi', []);
    }

    public function test_penerima_hanya_dapat_melihat_dan_mengubah_notifikasi_miliknya(): void
    {
        $admin = $this->buatAdmin('ADMIN-TEST-2');
        $adminLain = $this->buatAdmin('ADMIN-TEST-3');
        $admin->notify($this->notifikasi('Notifikasi milik saya'));
        $adminLain->notify($this->notifikasi('Notifikasi milik pengguna lain'));
        $idNotifikasiAdminLain = $adminLain->notifications()->firstOrFail()->id;
        $idNotifikasiAdmin = $admin->notifications()->firstOrFail()->id;

        $this->withSession(['user_id' => $admin->id_admin, 'user_type' => 'admin'])
            ->getJson(route('notifikasi.jumlah'))
            ->assertOk()
            ->assertJsonPath('jumlah_belum_dibaca', 1);

        $this->withSession(['user_id' => $admin->id_admin, 'user_type' => 'admin'])
            ->getJson(route('notifikasi.index'))
            ->assertOk()
            ->assertJsonCount(1, 'notifikasi')
            ->assertJsonPath('notifikasi.0.id', $idNotifikasiAdmin);

        $this->withSession(['user_id' => $admin->id_admin, 'user_type' => 'admin'])
            ->postJson(route('notifikasi.baca', $idNotifikasiAdminLain))
            ->assertNotFound();

        $this->withSession(['user_id' => $admin->id_admin, 'user_type' => 'admin'])
            ->postJson(route('notifikasi.baca', $idNotifikasiAdmin))
            ->assertOk();

        $this->assertDatabaseHas('notifications', [
            'id' => $idNotifikasiAdmin,
            'read_at' => now()->toDateTimeString(),
        ]);
        $this->assertDatabaseHas('notifications', [
            'id' => $idNotifikasiAdminLain,
            'read_at' => null,
        ]);
    }

    public function test_tandai_semua_dibaca_hanya_mengubah_notifikasi_penerima_aktif(): void
    {
        $admin = $this->buatAdmin('ADMIN-TEST-4');
        $adminLain = $this->buatAdmin('ADMIN-TEST-5');
        $admin->notify($this->notifikasi('Satu'));
        $admin->notify($this->notifikasi('Dua'));
        $adminLain->notify($this->notifikasi('Milik admin lain'));
        $idAdminLain = $adminLain->notifications()->firstOrFail()->id;

        $this->withSession(['user_id' => $admin->id_admin, 'user_type' => 'admin'])
            ->postJson(route('notifikasi.baca_semua'))
            ->assertOk()
            ->assertJsonPath('jumlah_belum_dibaca', 0);

        $this->assertSame(0, $admin->unreadNotifications()->count());
        $this->assertSame(1, $adminLain->unreadNotifications()->count());
        $this->assertDatabaseHas('notifications', ['id' => $idAdminLain, 'read_at' => null]);
    }

    public function test_notifikasi_dapat_dikirim_ke_semua_model_penerima_dan_admin_pelaku_dikecualikan(): void
    {
        $adminPelaku = $this->buatAdmin('ADMIN-TEST-8');
        $adminLain = $this->buatAdmin('ADMIN-TEST-9');
        $guru = Guru::create(['nip' => 'GURU-TEST-2', 'nama_guru' => 'Guru Uji']);
        $siswa = Siswa::create([
            'nisn' => 'SISWA-TEST-2',
            'nama_siswa' => 'Siswa Uji',
            'password' => 'password123',
        ]);
        $layanan = app(NotifikasiService::class);

        $layanan->kirim(
            new Collection([$adminPelaku, $guru, $siswa]),
            'event_uji',
            'Event uji',
            'Pesan uji',
            '/admin/dashboard',
        );
        $layanan->kirim(
            $layanan->adminLain($adminPelaku->id_admin),
            'perubahan_admin',
            'Perubahan admin',
            'Aksi admin lain',
            '/admin/dashboard',
        );

        $this->assertSame(1, $adminPelaku->notifications()->count());
        $this->assertSame(1, $adminLain->notifications()->count());
        $this->assertSame(1, $guru->notifications()->count());
        $this->assertSame(1, $siswa->notifications()->count());
        $this->assertSame('perubahan_admin', $adminLain->notifications()->latest()->first()->data['jenis']);

        $layanan->kirim(
            $siswa,
            'remedial_dijadwalkan',
            'Remedial',
            'Jadwal remedial tersedia.',
            '/siswa/ujian',
            ['id_quiz' => 42, 'id_siswa' => $siswa->id_siswa],
        );
        $this->assertTrue($layanan->sudahDikirim(
            $siswa,
            'remedial_dijadwalkan',
            ['id_quiz' => 42, 'id_siswa' => $siswa->id_siswa],
        ));
        $this->assertFalse($layanan->sudahDikirim(
            $siswa,
            'remedial_dijadwalkan',
            ['id_quiz' => 43, 'id_siswa' => $siswa->id_siswa],
        ));
    }

    public function test_url_di_luar_aplikasi_tidak_dikirim_ke_browser(): void
    {
        $admin = $this->buatAdmin('ADMIN-TEST-6');
        $admin->notify($this->notifikasi('URL luar', 'https://example.invalid/tujuan'));

        $this->withSession(['user_id' => $admin->id_admin, 'user_type' => 'admin'])
            ->getJson(route('notifikasi.index'))
            ->assertOk()
            ->assertJsonPath('notifikasi.0.url', null);
    }

    public function test_perubahan_semester_dikirim_ke_admin_lain_saja_dan_tidak_berulang(): void
    {
        $adminPelaku = $this->buatAdmin('ADMIN-TEST-10');
        $adminLain = $this->buatAdmin('ADMIN-TEST-11');
        $dataSesi = ['user_id' => $adminPelaku->id_admin, 'user_type' => 'admin'];

        $this->withSession($dataSesi)
            ->post(route('admin.semester.update'), ['semester_aktif' => 2])
            ->assertRedirect();
        $this->withSession($dataSesi)
            ->post(route('admin.semester.update'), ['semester_aktif' => 2])
            ->assertRedirect();

        $this->assertSame(0, $adminPelaku->notifications()->count());
        $this->assertSame(1, $adminLain->notifications()->count());
        $this->assertSame(
            'semester_diubah',
            $adminLain->notifications()->first()->data['jenis'],
        );
    }

    public function test_tiga_dashboard_merender_pemicu_notifikasi(): void
    {
        $admin = $this->buatAdmin('ADMIN-TEST-7');
        $guru = Guru::create(['nip' => 'GURU-TEST-1', 'nama_guru' => 'Guru Uji']);
        $siswa = Siswa::create([
            'nisn' => 'SISWA-TEST-1',
            'nama_siswa' => 'Siswa Uji',
            'password' => 'password123',
        ]);

        $this->withSession(['user_id' => $admin->id_admin, 'user_type' => 'admin'])
            ->get('/admin/dashboard')
            ->assertOk()
            ->assertSee('data-notifikasi-lonceng', false);

        $this->withSession(['user_id' => $guru->id_guru, 'user_type' => 'guru'])
            ->get('/guru/dashboard')
            ->assertOk()
            ->assertSee('data-notifikasi-lonceng', false);

        $this->withSession(['user_id' => $siswa->id_siswa, 'user_type' => 'siswa'])
            ->get('/siswa/dashboard')
            ->assertOk()
            ->assertSee('data-notifikasi-lonceng', false)
            ->assertSee(route('siswa.notifikasi_pr.index'), false);

        $this->withSession(['user_id' => $siswa->id_siswa, 'user_type' => 'siswa'])
            ->get(route('siswa.notifikasi_pr.index'))
            ->assertOk();
    }

    public function test_api_notifikasi_pr_lama_tetap_mengembalikan_data_legacy(): void
    {
        $siswa = Siswa::create([
            'nisn' => 'SISWA-TEST-4',
            'nama_siswa' => 'Siswa Uji',
            'password' => 'password123',
        ]);
        $notifikasi = Notifikasi::create([
            'id_siswa' => $siswa->id_siswa,
            'pesan' => 'Pengingat PR lama',
            'status_baca' => false,
        ]);
        Sanctum::actingAs($siswa);

        $this->getJson('/api/siswa/notifikasi')
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.notifikasi.0.id_notifikasi', $notifikasi->id_notifikasi);
    }

    public function test_pengiriman_pr_menulis_penyimpanan_lama_dan_laravel_tanpa_duplikasi(): void
    {
        $guru = Guru::create(['nip' => 'GURU-TEST-3', 'nama_guru' => 'Guru Uji']);
        $siswa = Siswa::create([
            'nisn' => 'SISWA-TEST-3',
            'nama_siswa' => 'Siswa Uji',
            'password' => 'password123',
        ]);
        $mapel = MataPelajaran::create(['nama_mapel' => 'Matematika']);
        $tenggat = now()->next(Carbon::MONDAY)->setTime(10, 0)->format('Y-m-d H:i:s');

        $this->withSession(['user_id' => $guru->id_guru, 'user_type' => 'guru'])
            ->post(route('guru.notifikasi_pr.store'), [
                'nama_pr' => 'Latihan Matematika',
                'id_mapel' => $mapel->id_mapel,
                'tanggal_tenggat' => $tenggat,
                'deskripsi' => 'Kerjakan soal latihan.',
                'kirim_notifikasi' => true,
                'target_tipe' => 'siswa',
                'target_siswa' => [$siswa->id_siswa],
            ])
            ->assertRedirect(route('guru.notifikasi_pr.index'));

        $this->assertDatabaseCount('notifikasi', 1);
        $this->assertSame(1, $siswa->notifications()->count());
        $this->assertSame('pr_baru', $siswa->notifications()->first()->data['jenis']);

        $pr = Pr::firstOrFail();
        $dataKirim = [
            'id_pr' => $pr->id_pr,
            'target_tipe' => 'siswa',
            'target_siswa' => [$siswa->id_siswa],
            'pesan' => 'Instruksi tambahan.',
        ];

        $this->withSession(['user_id' => $guru->id_guru, 'user_type' => 'guru'])
            ->post(route('guru.notifikasi_pr.kirim'), $dataKirim);
        $this->withSession(['user_id' => $guru->id_guru, 'user_type' => 'guru'])
            ->post(route('guru.notifikasi_pr.kirim'), $dataKirim);

        $this->assertDatabaseCount('notifikasi', 2);
        $this->assertSame(2, $siswa->notifications()->count());
    }

    public function test_submit_ujian_api_memberi_tahu_guru_hanya_satu_kali(): void
    {
        $guru = Guru::create(['nip' => 'GURU-TEST-4', 'nama_guru' => 'Guru Uji']);
        $siswa = Siswa::create([
            'nisn' => 'SISWA-TEST-5',
            'nama_siswa' => 'Siswa Uji',
            'password' => 'password123',
        ]);
        $mapel = MataPelajaran::create(['nama_mapel' => 'Bahasa Indonesia']);
        $quiz = Quiz::create([
            'id_mapel' => $mapel->id_mapel,
            'id_guru' => $guru->id_guru,
            'judul_quiz' => 'Ujian Bahasa Indonesia',
        ]);
        $soal = SoalQuiz::create([
            'id_quiz' => $quiz->id_quiz,
            'pertanyaan' => 'Pilih jawaban yang benar.',
            'opsi_a' => 'Jawaban benar',
            'opsi_b' => 'Jawaban salah',
            'opsi_c' => 'Jawaban salah',
            'opsi_d' => 'Jawaban salah',
            'kunci_jawaban' => 'A',
        ]);
        Sanctum::actingAs($siswa);
        $jawaban = ['jawaban' => [$soal->id_soal => 'A'], 'waktu_menit' => 10];

        $this->postJson("/api/siswa/ujian/{$quiz->id_quiz}/submit", $jawaban)->assertOk();
        $this->postJson("/api/siswa/ujian/{$quiz->id_quiz}/submit", $jawaban)->assertOk();

        $this->assertSame(1, $guru->notifications()->count());
        $this->assertSame('ujian_dikumpulkan', $guru->notifications()->first()->data['jenis']);
        $this->assertSame(0, $siswa->notifications()->count());
    }

    public function test_rilis_nilai_memberi_tahu_siswa_dan_pengiriman_ulang_tidak_menduplikasi(): void
    {
        $guru = Guru::create(['nip' => 'GURU-TEST-5', 'nama_guru' => 'Guru Uji']);
        $siswa = Siswa::create([
            'nisn' => 'SISWA-TEST-6',
            'nama_siswa' => 'Siswa Uji',
            'password' => 'password123',
        ]);
        $mapel = MataPelajaran::create(['nama_mapel' => 'Ilmu Pengetahuan Alam']);
        $quiz = Quiz::create([
            'id_mapel' => $mapel->id_mapel,
            'id_guru' => $guru->id_guru,
            'judul_quiz' => 'Ujian IPA',
        ]);
        $hasil = HasilKuisSiswa::create([
            'id_quiz' => $quiz->id_quiz,
            'id_siswa' => $siswa->id_siswa,
            'jumlah_benar' => 8,
            'jumlah_salah' => 2,
            'nilai_akhir' => 80,
            'status_kirim' => false,
        ]);
        $sesi = ['user_id' => $guru->id_guru, 'user_type' => 'guru'];

        $this->withSession($sesi)
            ->post(route('rekap_ujian.kirim'), ['id_hasil' => $hasil->id_hasil])
            ->assertRedirect();
        $this->withSession($sesi)
            ->post(route('rekap_ujian.kirim'), ['id_hasil' => $hasil->id_hasil])
            ->assertRedirect();

        $this->assertSame(1, $siswa->notifications()->count());
        $this->assertSame('nilai_ujian_dirilis', $siswa->notifications()->first()->data['jenis']);
        $this->assertTrue((bool) $hasil->fresh()->status_kirim);
        $this->assertDatabaseCount('notifikasi', 1);
    }

    private function buatAdmin(string $nip): Admin
    {
        return Admin::create([
            'nip' => $nip,
            'nama_admin' => 'Admin Uji',
            'password' => 'password123',
        ]);
    }

    private function notifikasi(string $judul, string $url = '/admin/dashboard'): NotifikasiBinaro
    {
        return new NotifikasiBinaro('uji', $judul, 'Pesan uji', $url);
    }
}
