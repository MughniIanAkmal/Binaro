<?php

namespace Tests\Feature;

use App\Models\AbsensiSetting;
use App\Models\Admin;
use App\Models\Guru;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Pengaturan jam absen sekarang berupa pop-up di halaman Rekap Absensi,
 * bukan halaman terpisah. URL lama (/admin/absensi/settings dan halaman
 * /admin/qr-absensi yang sudah dihapus) tetap dialihkan ke sana.
 */
class AbsensiSettingsAdminTest extends TestCase
{
    use RefreshDatabase;

    protected $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = Admin::create([
            'nip' => '198001012005011001',
            'username' => 'admin_test',
            'password' => 'admin123',
            'nama_admin' => 'Admin Utama',
        ]);
    }

    private function sessionAdmin(): array
    {
        return ['user_id' => $this->admin->id_admin, 'user_type' => 'admin', 'user_name' => $this->admin->nama_admin];
    }

    public function test_halaman_lama_dialihkan_ke_modal_di_rekap_absensi()
    {
        $response = $this->withSession($this->sessionAdmin())
            ->get(route('admin.absensi.settings'));

        $response->assertRedirect(route('absensi.rekap', ['open_settings' => 1]));
    }

    public function test_halaman_qr_absensi_yang_dihapus_dialihkan_ke_rekap_absensi()
    {
        $response = $this->withSession($this->sessionAdmin())
            ->get('/admin/qr-absensi');

        $response->assertRedirect(route('absensi.rekap', ['open_settings' => 1]));
    }

    public function test_pintasan_jam_absen_di_dashboard_mengarah_ke_rekap_absensi()
    {
        $response = $this->withSession($this->sessionAdmin())
            ->get(route('admin.dashboard'));

        $response->assertOk();
        $response->assertSee(route('absensi.rekap', ['open_settings' => 1]), false);
        // Halaman QR & Absensi sudah tidak ada, jadi tidak ada tautan ke sana.
        $response->assertDontSee('/admin/qr-absensi"', false);
    }

    public function test_modal_pengaturan_tampil_di_halaman_rekap_absensi()
    {
        $response = $this->withSession($this->sessionAdmin())
            ->get(route('absensi.rekap'));

        $response->assertOk();
        $response->assertSee('id="settingsModal"', false);
        $response->assertSee('Pengaturan Jam Absen');
        $response->assertSee('Lebih Awal');
        $response->assertSee('Tepat Waktu');
        $response->assertSee('Terlambat');
        $response->assertSee('Sekolah Tutup');
        $response->assertSee('Simpan Pengaturan');
        // Tombol pembuka ada di header halaman Rekap Absensi.
        $response->assertSee('onclick="openSettingsModal()"', false);
        $response->assertSee('Jam Absen');
    }

    public function test_modal_dibuka_otomatis_saat_open_settings_ada_di_url()
    {
        $response = $this->withSession($this->sessionAdmin())
            ->get(route('absensi.rekap', ['open_settings' => 1]));

        $response->assertOk();
        $response->assertSee('openSettingsModal();', false);
    }

    public function test_sidebar_tidak_lagi_menautkan_halaman_pengaturan_jam()
    {
        $response = $this->withSession($this->sessionAdmin())
            ->get(route('admin.dashboard'));

        $response->assertOk();
        $response->assertDontSee(route('admin.absensi.settings'), false);
    }

    public function test_admin_can_update_pengaturan_absensi_successfully()
    {
        $response = $this->withSession($this->sessionAdmin())
            ->from(route('absensi.rekap'))
            ->post(route('admin.absensi.settings.update'), [
                'batas_awal' => '07:00',
                'batas_tepat' => '08:00',
                'batas_tutup' => '14:30',
            ]);

        // Kembali ke halaman asal (tempat modal dibuka), bukan halaman terpisah.
        $response->assertRedirect(route('absensi.rekap'));
        $response->assertSessionHas('success');

        $this->assertEquals('07:00', AbsensiSetting::get('batas_awal'));
        $this->assertEquals('08:00', AbsensiSetting::get('batas_tepat'));
        $this->assertEquals('14:30', AbsensiSetting::get('batas_tutup'));
    }

    public function test_admin_cannot_input_invalid_chronological_settings()
    {
        // batas_awal >= batas_tepat
        $response = $this->withSession($this->sessionAdmin())
            ->post(route('admin.absensi.settings.update'), [
                'batas_awal' => '08:30',
                'batas_tepat' => '08:00',
                'batas_tutup' => '15:00',
            ]);

        $response->assertSessionHas('error');
        $this->assertNotEquals('08:30', AbsensiSetting::get('batas_awal'));
    }

    public function test_perubahan_pengaturan_mengirim_notifikasi_ke_semua_guru_dan_admin_lain()
    {
        // Dua admin dan dua guru: perubahan harus dikirim ke admin
        // selain pelaku, dan ke seluruh guru.
        $adminLain = Admin::create([
            'nip' => '198001012005011002',
            'username' => 'admin_lain',
            'password' => 'admin123',
            'nama_admin' => 'Admin Lain',
        ]);
        $guruA = Guru::create([
            'nip' => 'GURU-A-001',
            'nama_guru' => 'Guru A',
            'password' => bcrypt('password'),
        ]);
        $guruB = Guru::create([
            'nip' => 'GURU-B-001',
            'nama_guru' => 'Guru B',
            'password' => bcrypt('password'),
        ]);

        $this->withSession($this->sessionAdmin())
            ->from(route('absensi.rekap'))
            ->post(route('admin.absensi.settings.update'), [
                'batas_awal' => '06:30',
                'batas_tepat' => '07:30',
                'batas_tutup' => '13:30',
            ])
            ->assertRedirect(route('absensi.rekap'))
            ->assertSessionHas('success');

        // Admin pelaku TIDAK dapat notifikasi untuk aksinya sendiri.
        $this->assertSame(0, $this->admin->notifications()->count());

        // Admin lain mendapat notifikasi.
        $this->assertSame(1, $adminLain->notifications()->count());
        $adminLainNotif = $adminLain->notifications()->first()->data;
        $this->assertSame('pengaturan_absensi_diubah', $adminLainNotif['jenis']);
        $this->assertSame('13:30', $adminLainNotif['metadata']['batas_tutup']);
        $this->assertSame(
            route('absensi.rekap', [], false),
            $adminLainNotif['url'],
        );

        // Kedua guru menerima notifikasi dengan pesan yang menyebut
        // kunci yang berubah dan menunjuk ke halaman scan guru.
        foreach ([$guruA, $guruB] as $guru) {
            $this->assertSame(1, $guru->notifications()->count(), 'guru harus menerima 1 notifikasi');
            $notif = $guru->notifications()->first()->data;
            $this->assertSame('pengaturan_absensi_diubah', $notif['jenis']);
            $this->assertSame('Jam absensi diperbarui', $notif['judul']);
            $this->assertStringContainsString('batas_tutup 12:00 → 13:30', $notif['pesan']);
            $this->assertStringContainsString('batas_awal 07:00 → 06:30', $notif['pesan']);
            $this->assertStringContainsString('batas_tepat 08:00 → 07:30', $notif['pesan']);
            $this->assertSame(
                route('guru.absen.index', [], false),
                $notif['url'],
            );
            $this->assertSame('13:30', $notif['metadata']['batas_tutup']);
            $this->assertSame(['lama' => '12:00', 'baru' => '13:30'], $notif['metadata']['perubahan']['batas_tutup']);
        }
    }

    public function test_perubahan_pengaturan_tidak_mengirim_notifikasi_jika_nilai_tidak_berubah()
    {
        $guru = Guru::create([
            'nip' => 'GURU-C-001',
            'nama_guru' => 'Guru C',
            'password' => bcrypt('password'),
        ]);

        // Simpan dengan nilai yang sama dengan default — bukan perubahan.
        $this->withSession($this->sessionAdmin())
            ->from(route('absensi.rekap'))
            ->post(route('admin.absensi.settings.update'), [
                'batas_awal' => '07:00',
                'batas_tepat' => '08:00',
                'batas_tutup' => '12:00',
            ])
            ->assertRedirect(route('absensi.rekap'))
            ->assertSessionHas('success');

        // Tidak ada notifikasi yang terkirim.
        $this->assertSame(0, $guru->notifications()->count());
        $this->assertSame(0, $this->admin->notifications()->count());
    }

    public function test_notifikasi_guru_tidak_terganggu_jika_database_guru_kosong()
    {
        // Simulasi sekolah tanpa guru (atau tabel guru ter-cascade saat
        // seed ulang): perubahan tetap berhasil dan admin lain tetap
        // dapat notifikasi, tanpa exception.
        $adminLain = Admin::create([
            'nip' => '198001012005011003',
            'username' => 'admin_lain2',
            'password' => 'admin123',
            'nama_admin' => 'Admin Lain 2',
        ]);

        $this->withSession($this->sessionAdmin())
            ->from(route('absensi.rekap'))
            ->post(route('admin.absensi.settings.update'), [
                'batas_awal' => '06:30',
                'batas_tepat' => '07:30',
                'batas_tutup' => '13:30',
            ])
            ->assertRedirect(route('absensi.rekap'))
            ->assertSessionHas('success');

        $this->assertSame(1, $adminLain->notifications()->count());
    }
}
