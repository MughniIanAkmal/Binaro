<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\Bab;
use App\Models\Guru;
use App\Models\HasilKuisSiswa;
use App\Models\Kelas;
use App\Models\MataPelajaran;
use App\Models\Materi;
use App\Models\Pengaturan;
use App\Models\Quiz;
use App\Models\Siswa;
use App\Models\SoalQuiz;
use App\Models\SubBab;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class OwnedFeaturesRegressionTest extends TestCase
{
    use RefreshDatabase;

    public function test_pengaturan_semester_syncs_guru_header_and_siswa_mapel_progress(): void
    {
        $admin = Admin::create([
            'nip' => 'ADMIN900',
            'nama_admin' => 'Admin Sekolah',
            'password' => 'secret123',
        ]);
        $kelas = Kelas::create(['paralel' => 'Kelas 3A', 'tingkat' => 3]);
        $guru = Guru::create([
            'nip' => '198501012010019999',
            'nama_guru' => 'Bu Sari',
            'password' => 'secret123',
        ]);
        $mapel = MataPelajaran::create([
            'nama_mapel' => 'Matematika 3A',
            'id_kelas' => $kelas->id_kelas,
        ]);
        $guru->mapel()->attach($mapel->id_mapel);

        $babGanjil = Bab::create([
            'id_mapel' => $mapel->id_mapel,
            'nama_bab' => 'Bab Ganjil Bilangan',
            'semester' => 1,
            'is_locked' => false,
        ]);
        $subGanjil = SubBab::create([
            'id_bab' => $babGanjil->id_bab,
            'nama_sub_bab' => 'Sub Ganjil',
        ]);
        $quizGanjil = Quiz::create([
            'id_sub_bab' => $subGanjil->id_sub_bab,
            'id_mapel' => $mapel->id_mapel,
            'id_guru' => $guru->id_guru,
            'judul_quiz' => 'Kuis Ganjil',
        ]);

        Bab::create([
            'id_mapel' => $mapel->id_mapel,
            'nama_bab' => 'Bab Genap Pecahan',
            'semester' => 2,
            'is_locked' => false,
        ]);

        $siswa = Siswa::create([
            'nisn' => '3344556677',
            'nama_siswa' => 'Andi',
            'id_kelas' => $kelas->id_kelas,
            'password' => 'secret123',
        ]);
        HasilKuisSiswa::create([
            'id_quiz' => $quizGanjil->id_quiz,
            'id_siswa' => $siswa->id_siswa,
            'jumlah_benar' => 1,
            'jumlah_salah' => 0,
            'nilai_akhir' => 100,
        ]);

        // Set semester aktif = 1 (Ganjil) -> Guru header & Siswa mapel progress must reflect Semester 1 only
        Pengaturan::simpan('semester_aktif', 1);

        $this->withSession(['user_id' => $guru->id_guru, 'user_type' => 'guru'])
            ->get(route('guru.bab.index', $mapel->id_mapel))
            ->assertOk()
            ->assertSee('Semester Ganjil')
            ->assertSee('Bab Ganjil Bilangan');

        Sanctum::actingAs($siswa);
        $this->getJson('/api/siswa/mapel')
            ->assertOk()
            ->assertJsonPath('data.semester', 'Semester Ganjil')
            ->assertJsonPath('data.mapel.0.bab_total', 1)
            ->assertJsonPath('data.mapel.0.bab_unlocked', 1)
            ->assertJsonPath('data.mapel.0.bab_selesai', 1)
            ->assertJsonPath('data.mapel.0.persen', 100);

        // Admin switches active semester to Genap (2)
        $this->withSession(['user_id' => $admin->id_admin, 'user_type' => 'admin'])
            ->post(route('admin.semester.update'), ['semester_aktif' => '2'])
            ->assertRedirect();

        $this->withSession(['user_id' => $guru->id_guru, 'user_type' => 'guru'])
            ->get(route('guru.mapel.browse'))
            ->assertOk()
            ->assertSee('Semester Genap');

        $this->getJson('/api/siswa/mapel')
            ->assertOk()
            ->assertJsonPath('data.semester', 'Semester Genap')
            ->assertJsonPath('data.mapel.0.bab_total', 1)
            ->assertJsonPath('data.mapel.0.bab_unlocked', 1)
            ->assertJsonPath('data.mapel.0.bab_selesai', 0)
            ->assertJsonPath('data.mapel.0.persen', 0);
    }

    public function test_daftar_ujian_siswa_filters_target_and_formats_essay_and_tanggal(): void
    {
        $kelasA = Kelas::create(['paralel' => 'Kelas 4A', 'tingkat' => 4]);
        $kelasB = Kelas::create(['paralel' => 'Kelas 4B', 'tingkat' => 4]);
        $mapelA = MataPelajaran::create(['nama_mapel' => 'IPA 4A', 'id_kelas' => $kelasA->id_kelas]);
        $mapelB = MataPelajaran::create(['nama_mapel' => 'IPA 4B', 'id_kelas' => $kelasB->id_kelas]);
        $guru = Guru::create(['nip' => '198601012010019998', 'nama_guru' => 'Pak Doni', 'password' => 'secret123']);

        $siswaA = Siswa::create(['nisn' => '4455667788', 'nama_siswa' => 'Sari', 'id_kelas' => $kelasA->id_kelas, 'password' => 'secret123']);
        $siswaB = Siswa::create(['nisn' => '4455667789', 'nama_siswa' => 'Tono', 'id_kelas' => $kelasB->id_kelas, 'password' => 'secret123']);

        $ujianPilihanA = Quiz::create([
            'id_guru' => $guru->id_guru,
            'id_mapel' => $mapelA->id_mapel,
            'judul_quiz' => 'Ujian Khusus Sari',
            'target_tipe' => 'pilihan',
            'durasi_menit' => 60,
        ]);
        $ujianPilihanA->targetSiswa()->attach($siswaA->id_siswa);
        SoalQuiz::create([
            'id_quiz' => $ujianPilihanA->id_quiz,
            'pertanyaan' => 'Jelaskan siklus air.',
            'tipe_soal' => 'essay',
            'bobot_nilai' => 20,
            'urutan' => 1,
        ]);

        $ujianKelasB = Quiz::create([
            'id_guru' => $guru->id_guru,
            'id_mapel' => $mapelB->id_mapel,
            'judul_quiz' => 'Ujian Khusus Kelas B',
            'target_tipe' => 'semua',
            'durasi_menit' => 60,
        ]);
        SoalQuiz::create([
            'id_quiz' => $ujianKelasB->id_quiz,
            'pertanyaan' => 'Soal kelas B',
            'tipe_soal' => 'pilihan_ganda',
            'opsi_a' => 'A',
            'opsi_b' => 'B',
            'opsi_c' => 'C',
            'opsi_d' => 'D',
            'kunci_jawaban' => 'A',
            'bobot_nilai' => 10,
            'urutan' => 1,
        ]);

        $ujianSelesaiA = Quiz::create([
            'id_guru' => $guru->id_guru,
            'id_mapel' => $mapelA->id_mapel,
            'judul_quiz' => 'Ujian Selesai Sari',
            'target_tipe' => 'semua',
            'durasi_menit' => 45,
        ]);
        SoalQuiz::create([
            'id_quiz' => $ujianSelesaiA->id_quiz,
            'pertanyaan' => '1+1?',
            'tipe_soal' => 'pilihan_ganda',
            'opsi_a' => '2',
            'opsi_b' => '3',
            'opsi_c' => '4',
            'opsi_d' => '5',
            'kunci_jawaban' => 'A',
            'bobot_nilai' => 10,
            'urutan' => 1,
        ]);
        HasilKuisSiswa::create([
            'id_quiz' => $ujianSelesaiA->id_quiz,
            'id_siswa' => $siswaA->id_siswa,
            'jumlah_benar' => 1,
            'jumlah_salah' => 0,
            'nilai_akhir' => 90,
            'status_kirim' => true,
        ]);

        Sanctum::actingAs($siswaA);
        $res = $this->getJson('/api/siswa/ujian')
            ->assertOk()
            ->assertJsonPath('data.tersedia_count', 1)
            ->assertJsonPath('data.ujian_tersedia.0.judul_quiz', 'Ujian Khusus Sari')
            ->assertJsonPath('data.ujian_tersedia.0.tipe_soal', 'Essay')
            ->assertJsonPath('data.selesai_count', 1)
            ->assertJsonMissing(['judul_quiz' => 'Ujian Khusus Kelas B']);

        $tanggalTerakhir = $res->json('data.nilai_terakhir.tanggal');
        $this->assertStringContainsString('• Selesai', $tanggalTerakhir);

        $this->getJson("/api/siswa/ujian/{$ujianPilihanA->id_quiz}/petunjuk")
            ->assertOk()
            ->assertJsonPath('data.ringkasan.koreksi', 'PG Otomatis + Essay Manual');

        // Siswa B must NOT see Ujian Khusus Sari
        Sanctum::actingAs($siswaB);
        $this->getJson('/api/siswa/ujian')
            ->assertOk()
            ->assertJsonMissing(['judul_quiz' => 'Ujian Khusus Sari']);
    }

    public function test_guru_tambah_materi_modal_renders_sync_guards_and_stores_all_types(): void
    {
        Storage::fake('public');

        $guru = Guru::create([
            'nip' => '198701012010019997',
            'nama_guru' => 'Pak Anton',
            'password' => 'secret123',
        ]);
        $mapel = MataPelajaran::create(['nama_mapel' => 'IPAS Kelas 5']);
        $guru->mapel()->attach($mapel->id_mapel);
        $bab = Bab::create(['id_mapel' => $mapel->id_mapel, 'nama_bab' => 'Bab 1 Ekosistem']);
        $subBab = SubBab::create(['id_bab' => $bab->id_bab, 'nama_sub_bab' => 'Sub 1 Rantai Makanan']);

        $session = ['user_id' => $guru->id_guru, 'user_type' => 'guru', 'user_name' => $guru->nama_guru];

        // Page renders syncTambahMateriInputs and hidden composer submit guard
        $this->withSession($session)
            ->get(route('guru.materi.sub_bab', $subBab->id_sub_bab))
            ->assertOk()
            ->assertSee('syncTambahMateriInputs', false)
            ->assertSee("komposerSection.closest('.hidden')", false);

        // 1. Video
        $this->withSession($session)
            ->post(route('guru.materi.store'), [
                'id_sub_bab' => $subBab->id_sub_bab,
                'judul_materi' => 'Video Rantai Makanan',
                'tipe_materi' => 'video',
                'url_video' => 'https://www.youtube.com/watch?v=dQw4w9WgXcQ',
            ])
            ->assertSessionHas('success');

        // 2. Dokumen PDF
        $this->withSession($session)
            ->post(route('guru.materi.store'), [
                'id_sub_bab' => $subBab->id_sub_bab,
                'judul_materi' => 'Modul PDF Ekosistem',
                'tipe_materi' => 'dokumen',
                'file_pdf' => UploadedFile::fake()->create('modul.pdf', 120, 'application/pdf'),
            ])
            ->assertSessionHas('success');

        // 3. Kuis Manual PG + Essay
        $this->withSession($session)
            ->post(route('guru.materi.store'), [
                'id_sub_bab' => $subBab->id_sub_bab,
                'judul_materi' => 'Kuis Rantai Makanan',
                'tipe_materi' => 'kuis',
                'metode_kuis' => 'manual',
                'jumlah_soal' => 2,
                'total_poin' => 10,
                'soal' => [
                    [
                        'tipe_soal' => 'pilihan_ganda',
                        'pertanyaan' => 'Produsen dalam ekosistem adalah?',
                        'opsi_a' => 'Tumbuhan',
                        'opsi_b' => 'Singa',
                        'opsi_c' => 'Ular',
                        'opsi_d' => 'Elang',
                        'kunci_jawaban' => 'A',
                        'bobot_nilai' => 5,
                    ],
                    [
                        'tipe_soal' => 'essay',
                        'pertanyaan' => 'Jelaskan peran pengurai.',
                        'bobot_nilai' => 5,
                    ],
                ],
            ])
            ->assertRedirect();

        $this->assertEquals(3, Materi::where('id_sub_bab', $subBab->id_sub_bab)->count());
    }
}
