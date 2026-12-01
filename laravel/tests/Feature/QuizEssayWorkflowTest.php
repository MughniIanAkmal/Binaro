<?php

namespace Tests\Feature;

use App\Models\Bab;
use App\Models\Guru;
use App\Models\JawabanQuiz;
use App\Models\Kelas;
use App\Models\MataPelajaran;
use App\Models\Quiz;
use App\Models\Siswa;
use App\Models\SoalQuiz;
use App\Models\SubBab;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class QuizEssayWorkflowTest extends TestCase
{
    use RefreshDatabase;

    private Guru $guru;

    private Siswa $siswa;

    private Quiz $quizMateri;

    private Quiz $ujian;

    protected function setUp(): void
    {
        parent::setUp();

        $mapel = MataPelajaran::create(['nama_mapel' => 'Bahasa Indonesia']);
        $this->guru = Guru::create([
            'nama_guru' => 'Guru Bahasa',
            'nip' => '198201010001',
            'email' => 'guru-bahasa@example.test',
            'password' => 'password',
        ]);
        $kelas = Kelas::create(['paralel' => 'Kelas 5-A', 'tingkat' => 5]);
        $this->siswa = Siswa::create([
            'nama_siswa' => 'Siswa Uji',
            'nisn' => '1234567890',
            'id_kelas' => $kelas->id_kelas,
            'jk' => 'L',
            'tgl_lahir' => '2012-01-01',
            'password' => 'password',
        ]);
        $bab = Bab::create(['id_mapel' => $mapel->id_mapel, 'nama_bab' => 'Bab Bahasa']);
        $subBab = SubBab::create(['id_bab' => $bab->id_bab, 'nama_sub_bab' => 'Sub Bab']);

        $this->quizMateri = Quiz::create([
            'id_sub_bab' => $subBab->id_sub_bab,
            'id_mapel' => $mapel->id_mapel,
            'id_guru' => $this->guru->id_guru,
            'judul_quiz' => 'Kuis Campuran',
        ]);
        $this->ujian = Quiz::create([
            'id_mapel' => $mapel->id_mapel,
            'id_guru' => $this->guru->id_guru,
            'judul_quiz' => 'Ujian Campuran',
        ]);
    }

    public function test_guru_can_save_manual_multiple_choice_and_essay_questions_with_exact_points_and_image(): void
    {
        Storage::fake('public');
        $png = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+/p2sAAAAASUVORK5CYII=');
        $response = $this->withSession($this->sessionGuru())
            ->from(route('guru.quiz.bank', $this->quizMateri->id_quiz))
            ->post(route('guru.quiz.store.soal', $this->quizMateri->id_quiz), [
                'jumlah_soal' => 2,
                'total_poin' => 10,
                'soal' => [
                    [
                        'tipe_soal' => 'pilihan_ganda',
                        'pertanyaan' => 'Apa ibu kota Indonesia?',
                        'opsi_a' => 'Jakarta',
                        'opsi_b' => 'Bandung',
                        'opsi_c' => 'Surabaya',
                        'opsi_d' => 'Medan',
                        'kunci_jawaban' => 'A',
                        'bobot_nilai' => 5,
                        'gambar' => UploadedFile::fake()->createWithContent('peta.png', $png),
                    ],
                    [
                        'tipe_soal' => 'essay',
                        'pertanyaan' => 'Jelaskan alasan pentingnya membaca.',
                        'bobot_nilai' => 5,
                    ],
                ],
            ]);

        $response->assertRedirect(route('guru.quiz.bank', $this->quizMateri->id_quiz));
        $response->assertSessionHasNoErrors();
        $this->assertDatabaseHas('quiz', [
            'id_quiz' => $this->quizMateri->id_quiz,
            'jumlah_soal' => 2,
            'total_poin' => 10,
        ]);
        $essay = SoalQuiz::where('id_quiz', $this->quizMateri->id_quiz)
            ->where('tipe_soal', 'essay')
            ->firstOrFail();
        $this->assertNull($essay->kunci_jawaban);
        $this->assertNull($essay->opsi_a);

        $pilihanGanda = SoalQuiz::where('id_quiz', $this->quizMateri->id_quiz)
            ->where('tipe_soal', 'pilihan_ganda')
            ->firstOrFail();
        $this->assertTrue(Storage::disk('public')->exists($pilihanGanda->gambar));
    }

    public function test_manual_question_points_must_equal_the_configured_total(): void
    {
        $response = $this->withSession($this->sessionGuru())
            ->from(route('guru.quiz.bank', $this->quizMateri->id_quiz))
            ->post(route('guru.quiz.store.soal', $this->quizMateri->id_quiz), [
                'jumlah_soal' => 1,
                'total_poin' => 10,
                'soal' => [[
                    'tipe_soal' => 'essay',
                    'pertanyaan' => 'Tuliskan jawaban.',
                    'bobot_nilai' => 9,
                ]],
            ]);

        $response->assertSessionHasErrors('total_poin');
        $this->assertDatabaseCount('soal_quiz', 0);
    }

    public function test_api_hides_answer_keys_and_waits_for_manual_essay_grading_before_final_score(): void
    {
        $pg = $this->createQuestion($this->quizMateri, 'pilihan_ganda', 25, 'A');
        $essay = $this->createQuestion($this->quizMateri, 'essay', 75);
        Sanctum::actingAs($this->siswa);

        $detail = $this->getJson('/api/siswa/quiz/'.$this->quizMateri->id_quiz);
        $detail->assertOk()
            ->assertJsonMissingPath('data.soal.0.kunci_jawaban')
            ->assertJsonPath('data.soal.1.tipe_soal', 'essay')
            ->assertJsonPath('data.soal.1.poin', 75);

        $submit = $this->postJson('/api/siswa/quiz/'.$this->quizMateri->id_quiz.'/submit', [
            'jawaban' => [
                $pg->id_soal => 'A',
                $essay->id_soal => 'Jawaban yang diserahkan siswa.',
            ],
        ]);
        $submit->assertOk()
            ->assertJsonPath('data.is_complete', false)
            ->assertJsonPath('data.nilai_akhir', null);

        $this->assertDatabaseHas('jawaban_quiz', [
            'id_soal' => $essay->id_soal,
            'jawaban' => 'Jawaban yang diserahkan siswa.',
            'nilai_diperoleh' => null,
        ]);

        $grade = $this->withSession($this->sessionGuru())
            ->post(route('guru.quiz.rekap.essay.nilai', [
                'idJawaban' => JawabanQuiz::where('id_soal', $essay->id_soal)->value('id_jawaban'),
            ]), ['nilai_diperoleh' => 50]);
        $grade->assertRedirect();

        $result = $this->getJson('/api/siswa/quiz/'.$this->quizMateri->id_quiz.'/result');
        $result->assertOk()
            ->assertJsonPath('data.is_complete', true)
            ->assertJsonPath('data.nilai_akhir', 75);
    }

    public function test_api_rejects_answer_keys_and_illegal_fields(): void
    {
        $soal = $this->createQuestion($this->quizMateri, 'pilihan_ganda', 10, 'A');
        Sanctum::actingAs($this->siswa);

        $this->postJson('/api/siswa/quiz/'.$this->quizMateri->id_quiz.'/submit', [
            'jawaban' => [$soal->id_soal => 'Z'],
        ])->assertUnprocessable();

        $this->postJson('/api/siswa/quiz/'.$this->quizMateri->id_quiz.'/submit', [
            'jawaban' => [$soal->id_soal => 'A'],
            'kunci_jawaban' => 'A',
        ])->assertUnprocessable();
    }

    public function test_exam_api_keeps_weighted_score_hidden_until_teacher_releases_it(): void
    {
        $soal = $this->createQuestion($this->ujian, 'essay', 20);
        Sanctum::actingAs($this->siswa);

        $this->postJson('/api/siswa/ujian/'.$this->ujian->id_quiz.'/submit', [
            'jawaban' => [$soal->id_soal => 'Jawaban essay ujian.'],
        ])->assertOk()
            ->assertJsonPath('data.essay_belum_dinilai', true);

        $this->getJson('/api/siswa/ujian/'.$this->ujian->id_quiz.'/result')
            ->assertOk()
            ->assertJsonPath('data.is_published', false)
            ->assertJsonPath('data.nilai_akhir', null);

        $idJawaban = JawabanQuiz::where('id_soal', $soal->id_soal)->value('id_jawaban');
        $this->withSession($this->sessionGuru())
            ->post(route('guru.quiz.rekap.essay.nilai', ['idJawaban' => $idJawaban]), ['nilai_diperoleh' => 15])
            ->assertRedirect();

        $this->getJson('/api/siswa/ujian/'.$this->ujian->id_quiz.'/result')
            ->assertOk()
            ->assertJsonPath('data.is_published', false);

        $this->withSession($this->sessionGuru())
            ->post(route('guru.ujian.rilis_nilai_semua', $this->ujian->id_quiz))
            ->assertRedirect();

        $this->getJson('/api/siswa/ujian/'.$this->ujian->id_quiz.'/result')
            ->assertOk()
            ->assertJsonPath('data.is_published', true)
            ->assertJsonPath('data.nilai_akhir', 75);
    }

    private function createQuestion(Quiz $quiz, string $type, int $points, ?string $key = null): SoalQuiz
    {
        return SoalQuiz::create([
            'id_quiz' => $quiz->id_quiz,
            'pertanyaan' => 'Pertanyaan '.uniqid(),
            'tipe_soal' => $type,
            'opsi_a' => $type === 'pilihan_ganda' ? 'A' : null,
            'opsi_b' => $type === 'pilihan_ganda' ? 'B' : null,
            'opsi_c' => $type === 'pilihan_ganda' ? 'C' : null,
            'opsi_d' => $type === 'pilihan_ganda' ? 'D' : null,
            'kunci_jawaban' => $key,
            'bobot_nilai' => $points,
        ]);
    }

    private function sessionGuru(): array
    {
        return [
            'user_id' => $this->guru->id_guru,
            'user_type' => 'guru',
            'user_name' => $this->guru->nama_guru,
        ];
    }
}
