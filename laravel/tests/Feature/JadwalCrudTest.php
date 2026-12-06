<?php

namespace Tests\Feature;

use App\Models\Guru;
use App\Models\JadwalMataPelajaran as Jadwal;
use App\Models\Kelas;
use App\Models\MataPelajaran;
use App\Models\Siswa;
use App\Models\TimeSlot;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class JadwalCrudTest extends TestCase
{
    use RefreshDatabase;

    protected $guru;

    protected $kelas;

    protected $mapel;

    private function slot(string $jamMulai, string $jamSelesai): TimeSlot
    {
        return TimeSlot::where('jam_mulai', $jamMulai)
            ->where('jam_selesai', $jamSelesai)
            ->firstOrFail();
    }

    protected function setUp(): void
    {
        parent::setUp();

        $this->mapel = MataPelajaran::firstOrCreate(
            ['nama_mapel' => 'Matematika Test'],
            ['deskripsi' => 'Deskripsi Mapel Matematika']
        );

        $this->guru = Guru::firstOrCreate(
            ['nip' => '198501012010011009'],
            ['nama_guru' => 'Guru Penguji', 'email' => 'guru.test@school.id', 'password' => 'password']
        );

        $this->kelas = Kelas::firstOrCreate(
            ['paralel' => 'Kelas 1-A Test'],
            ['tingkat' => 1]
        );
    }

    public function test_admin_can_view_jadwal_index()
    {
        $response = $this->withSession(['user_type' => 'admin', 'user_id' => 1])
            ->get(route('jadwal.index'));

        $response->assertStatus(200);
        $response->assertSee('Jadwal Mata Pelajaran');
    }

    public function test_guru_schedule_only_shows_the_authenticated_gurus_jadwal()
    {
        $guruLain = Guru::create([
            'nip' => '198501012010011010',
            'nama_guru' => 'Guru Lain',
            'email' => 'guru.lain@school.id',
            'password' => 'password',
        ]);

        Jadwal::create([
            'hari' => 'Senin',
            'jam' => '07.30-08.00',
            'id_mapel' => $this->mapel->id_mapel,
            'id_guru' => $this->guru->id_guru,
            'id_kelas' => $this->kelas->id_kelas,
        ]);
        Jadwal::create([
            'hari' => 'Senin',
            'jam' => '09.00-10.00',
            'id_mapel' => $this->mapel->id_mapel,
            'id_guru' => $guruLain->id_guru,
            'id_kelas' => $this->kelas->id_kelas,
        ]);

        $response = $this->withSession(['user_type' => 'guru', 'user_id' => $this->guru->id_guru])
            ->get(route('guru.jadwal.index'));

        $response->assertOk();
        $response->assertSee('07.30-08.00');
        $response->assertDontSee('09.00-10.00');
    }

    public function test_guru_schedule_clears_invalid_teacher_session()
    {
        Jadwal::create([
            'hari' => 'Senin',
            'jam' => '07.30-08.00',
            'id_mapel' => $this->mapel->id_mapel,
            'id_guru' => $this->guru->id_guru,
            'id_kelas' => $this->kelas->id_kelas,
        ]);

        $response = $this->withSession(['user_type' => 'guru', 'user_id' => 999999])
            ->get(route('guru.jadwal.index'));

        $response->assertRedirect(route('login'));
        $response->assertSessionHas('error');
        $response->assertSessionMissing('user_id');
    }

    public function test_admin_can_view_jadwal_detail()
    {
        $jadwal = Jadwal::create([
            'hari' => 'Senin',
            'jam' => '07.30-09.00',
            'id_mapel' => $this->mapel->id_mapel,
            'id_guru' => $this->guru->id_guru,
            'id_kelas' => $this->kelas->id_kelas,
        ]);

        $response = $this->withSession(['user_type' => 'admin', 'user_id' => 1])
            ->get(route('jadwal.show', $jadwal->id_jadwal));

        $response->assertStatus(200);
        $response->assertSee('Detail Jadwal Mata Pelajaran');
        $response->assertSee('Matematika Test');
        $response->assertSee('07.30-09.00');

        $jadwal->delete();
    }

    public function test_admin_can_create_valid_jadwal()
    {
        $slot = $this->slot('08:00', '09:00');

        $response = $this->withSession(['user_type' => 'admin', 'user_id' => 1])
            ->post(route('jadwal.store'), [
                'hari' => 'Selasa',
                'id_slot_waktu' => $slot->id_slot,
                'id_mapel' => $this->mapel->id_mapel,
                'id_guru' => $this->guru->id_guru,
                'id_kelas' => $this->kelas->id_kelas,
            ]);

        $response->assertRedirect(route('jadwal.index'));
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('jadwal_mata_pelajaran', [
            'hari' => 'Selasa',
            'jam' => $slot->jam_teks,
            'id_slot_waktu' => $slot->id_slot,
            'id_mapel' => $this->mapel->id_mapel,
        ]);

        Jadwal::where('id_slot_waktu', $slot->id_slot)->delete();
    }

    public function test_perubahan_jadwal_mengirim_notifikasi_tanpa_error_rute_siswa()
    {
        $siswa = Siswa::create([
            'nama_siswa' => 'Siswa Jadwal',
            'nisn' => '9100000001',
            'id_kelas' => $this->kelas->id_kelas,
            'password' => 'password',
        ]);

        $slot = $this->slot('08:00', '09:00');

        // Dulu berakhir 500 "Route [siswa.jadwal_mapel.index] not defined".
        $response = $this->withSession(['user_type' => 'admin', 'user_id' => 1])
            ->post(route('jadwal.store'), [
                'hari' => 'Selasa',
                'id_slot_waktu' => $slot->id_slot,
                'id_mapel' => $this->mapel->id_mapel,
                'id_guru' => $this->guru->id_guru,
                'id_kelas' => $this->kelas->id_kelas,
            ]);

        $response->assertRedirect(route('jadwal.index'));
        $response->assertSessionHas('success');

        $notifSiswa = $siswa->notifications()->latest()->first();
        $this->assertNotNull($notifSiswa);
        $this->assertSame('jadwal_ditambahkan', $notifSiswa->data['jenis']);
        $this->assertSame(url('/api/siswa/jadwal'), $notifSiswa->data['url']);

        $notifGuru = $this->guru->notifications()->latest()->first();
        $this->assertNotNull($notifGuru);
        $this->assertSame(route('guru.jadwal.index', [], false), $notifGuru->data['url']);

        Jadwal::where('id_slot_waktu', $slot->id_slot)->delete();
    }

    public function test_admin_cannot_select_a_nonexistent_time_slot()
    {
        $response = $this->withSession(['user_type' => 'admin', 'user_id' => 1])
            ->from(route('jadwal.create'))
            ->post(route('jadwal.store'), [
                'hari' => 'Rabu',
                'id_slot_waktu' => 999999,
                'id_mapel' => $this->mapel->id_mapel,
                'id_guru' => $this->guru->id_guru,
                'id_kelas' => $this->kelas->id_kelas,
            ]);

        $response->assertRedirect(route('jadwal.create'));
        $response->assertSessionHasErrors('id_slot_waktu');
    }

    public function test_admin_cannot_assign_a_break_time_slot()
    {
        $breakSlot = TimeSlot::where('is_break', true)->firstOrFail();

        $response = $this->withSession(['user_type' => 'admin', 'user_id' => 1])
            ->from(route('jadwal.create'))
            ->post(route('jadwal.store'), [
                'hari' => 'Kamis',
                'id_slot_waktu' => $breakSlot->id_slot,
                'id_mapel' => $this->mapel->id_mapel,
                'id_guru' => $this->guru->id_guru,
                'id_kelas' => $this->kelas->id_kelas,
            ]);

        $response->assertRedirect(route('jadwal.create'));
        $response->assertSessionHasErrors('id_slot_waktu');
    }

    public function test_admin_can_update_jadwal()
    {
        $slotAwal = $this->slot('07:00', '08:00');
        $slotBaru = $this->slot('08:00', '09:00');
        $jadwal = Jadwal::create([
            'hari' => 'Jumat',
            'jam' => $slotAwal->jam_teks,
            'id_slot_waktu' => $slotAwal->id_slot,
            'id_mapel' => $this->mapel->id_mapel,
            'id_guru' => $this->guru->id_guru,
            'id_kelas' => $this->kelas->id_kelas,
        ]);

        $response = $this->withSession(['user_type' => 'admin', 'user_id' => 1])
            ->put(route('jadwal.update', $jadwal->id_jadwal), [
                'hari' => 'Jumat',
                'id_slot_waktu' => $slotBaru->id_slot,
                'id_mapel' => $this->mapel->id_mapel,
                'id_guru' => $this->guru->id_guru,
                'id_kelas' => $this->kelas->id_kelas,
            ]);

        $response->assertRedirect(route('jadwal.index'));
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('jadwal_mata_pelajaran', [
            'id_jadwal' => $jadwal->id_jadwal,
            'jam' => $slotBaru->jam_teks,
            'id_slot_waktu' => $slotBaru->id_slot,
        ]);

        $jadwal->delete();
    }

    public function test_admin_cannot_update_jadwal_to_a_break_slot()
    {
        $slotAwal = $this->slot('07:00', '08:00');
        $breakSlot = TimeSlot::where('is_break', true)->firstOrFail();
        $jadwal = Jadwal::create([
            'hari' => 'Sabtu',
            'jam' => $slotAwal->jam_teks,
            'id_slot_waktu' => $slotAwal->id_slot,
            'id_mapel' => $this->mapel->id_mapel,
            'id_guru' => $this->guru->id_guru,
            'id_kelas' => $this->kelas->id_kelas,
        ]);

        $response = $this->withSession(['user_type' => 'admin', 'user_id' => 1])
            ->from(route('jadwal.edit', $jadwal->id_jadwal))
            ->put(route('jadwal.update', $jadwal->id_jadwal), [
                'hari' => 'Sabtu',
                'id_slot_waktu' => $breakSlot->id_slot,
                'id_mapel' => $this->mapel->id_mapel,
                'id_guru' => $this->guru->id_guru,
                'id_kelas' => $this->kelas->id_kelas,
            ]);

        $response->assertRedirect(route('jadwal.edit', $jadwal->id_jadwal));
        $response->assertSessionHasErrors('id_slot_waktu');

        $jadwal->delete();
    }

    public function test_admin_can_delete_jadwal()
    {
        $jadwal = Jadwal::create([
            'hari' => 'Senin',
            'jam' => '10.00-11.30',
            'id_mapel' => $this->mapel->id_mapel,
            'id_guru' => $this->guru->id_guru,
            'id_kelas' => $this->kelas->id_kelas,
        ]);

        $response = $this->withSession(['user_type' => 'admin', 'user_id' => 1])
            ->delete(route('jadwal.destroy', $jadwal->id_jadwal));

        $response->assertRedirect(route('jadwal.index'));
        $response->assertSessionHas('success');

        $this->assertDatabaseMissing('jadwal_mata_pelajaran', [
            'id_jadwal' => $jadwal->id_jadwal,
        ]);
    }

    public function test_admin_cannot_input_overlapping_schedule_for_different_guru_in_same_class()
    {
        $slot = $this->slot('07:00', '08:00');
        $guruLain = Guru::create([
            'nip' => '198701012010011999',
            'nama_guru' => 'Guru Kedua',
            'email' => 'guru.kedua@school.id',
            'password' => 'password',
        ]);

        Jadwal::create([
            'hari' => 'Senin',
            'jam' => $slot->jam_teks,
            'id_slot_waktu' => $slot->id_slot,
            'id_mapel' => $this->mapel->id_mapel,
            'id_guru' => $this->guru->id_guru,
            'id_kelas' => $this->kelas->id_kelas,
        ]);

        $response = $this->withSession(['user_type' => 'admin', 'user_id' => 1])
            ->from(route('jadwal.create'))
            ->post(route('jadwal.store'), [
                'hari' => 'Senin',
                'id_slot_waktu' => $slot->id_slot,
                'id_mapel' => $this->mapel->id_mapel,
                'id_guru' => $guruLain->id_guru,
                'id_kelas' => $this->kelas->id_kelas,
            ]);

        $response->assertRedirect(route('jadwal.create'));
        $response->assertSessionHasErrors('id_slot_waktu');

        $this->assertDatabaseMissing('jadwal_mata_pelajaran', [
            'id_guru' => $guruLain->id_guru,
            'id_slot_waktu' => $slot->id_slot,
        ]);
    }
}
