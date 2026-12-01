<?php

namespace App\Http\Controllers\Guru;

use App\Http\Controllers\Controller;
use App\Http\Requests\Guru\StoreMateriRequest;
use App\Http\Requests\Guru\UpdateMateriRequest;
use App\Models\Bab;
use App\Models\Guru;
use App\Models\MataPelajaran;
use App\Models\Materi;
use App\Models\Quiz;
use App\Models\Siswa;
use App\Models\SoalQuiz;
use App\Models\SubBab;
use App\Services\ExcelService;
use App\Services\NotifikasiService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class MateriGuruController extends Controller
{
    public function __construct(private readonly NotifikasiService $notifikasiService) {}

    private function authenticatedGuru(): Guru
    {
        return Guru::findOrFail(session('user_id'));
    }

    private function abortIfCannotTeachMapel(?int $idMapel): void
    {
        if (! $this->authenticatedGuru()->canTeachMapel($idMapel)) {
            abort(403, 'Anda tidak memiliki akses ke mata pelajaran ini.');
        }
    }

    public function index(Request $request)
    {
        $taughtIds = $this->authenticatedGuru()->taughtMapelIds();
        $mapels = $taughtIds->isNotEmpty()
            ? MataPelajaran::whereIn('id_mapel', $taughtIds)->orderBy('nama_mapel')->get()
            : collect();
        $selectedMapelId = $request->query('mapel_id', $mapels->first()?->id_mapel);

        if ($selectedMapelId && ! $taughtIds->contains((int) $selectedMapelId)) {
            abort(403, 'Anda tidak memiliki akses ke mata pelajaran ini.');
        }

        $babs = collect();
        if ($selectedMapelId) {
            $babs = Bab::with(['subBab.materi.quiz'])
                ->where('id_mapel', $selectedMapelId)
                ->get();
        }

        return view('guru.materi.index', compact('mapels', 'selectedMapelId', 'babs'));
    }

    // 4.1 Hierarchy: Grid Mapel

    // 4.1 Hierarchy: List Bab per Mapel

    // 4.1 Hierarchy: List Sub-Bab per Bab

    // 4.1 Hierarchy: Materi under Sub-Bab

    // Cascading Dropdown API Helpers for Modal Action (Tambah / Edit)

    public function storeBab(Request $request)
    {
        $request->validate([
            'id_mapel' => 'required|exists:mata_pelajaran,id_mapel',
            'semester' => 'nullable|in:1,2',
            'nama_bab' => [
                'required',
                'string',
                'min:3',
                'max:100',
                'regex:/^[a-zA-Z0-9\s]+$/u',
            ],
        ], [
            'nama_bab.required' => 'Nama Bab wajib diisi.',
            'nama_bab.min' => 'Nama Bab minimal terdiri dari 3 karakter.',
            'nama_bab.max' => 'Nama Bab maksimal 100 karakter.',
            'nama_bab.regex' => 'Nama Bab hanya boleh berisi huruf, angka, dan spasi (tidak boleh mengandung simbol atau karakter khusus).',
        ]);

        $this->abortIfCannotTeachMapel((int) $request->id_mapel);

        // Guardrail: Anti-duplikasi nama bab di mapel sama (case-insensitive & trimmed)
        $exists = Bab::where('id_mapel', $request->id_mapel)
            ->whereRaw('LOWER(TRIM(nama_bab)) = ?', [mb_strtolower(trim($request->nama_bab))])
            ->exists();

        if ($exists) {
            return back()->withInput()->with('error', 'Nama Bab sudah ada di Mata Pelajaran ini. Silakan gunakan nama bab lain. Yo Rek');
        }

        Bab::create([
            'id_mapel' => $request->id_mapel,
            'nama_bab' => trim($request->nama_bab),
            'semester' => (int) ($request->semester ?? 1),
        ]);

        return back()->with('success', 'Bab berhasil ditambahkan.');
    }

    public function updateBabSemester(Request $request, $id)
    {
        $request->validate([
            'semester' => 'required|in:1,2',
        ]);

        $bab = Bab::findOrFail($id);
        $this->abortIfCannotTeachMapel((int) $bab->id_mapel);
        $bab->update(['semester' => (int) $request->semester]);

        return back()->with('success', 'Semester bab "'.$bab->nama_bab.'" berhasil diubah.');
    }

    public function storeSubBab(Request $request)
    {
        $request->validate([
            'id_bab' => 'required|exists:bab,id_bab',
            'nama_sub_bab' => [
                'required',
                'string',
                'min:3',
                'max:100',
                'regex:/^[a-zA-Z0-9\s]+$/u',
            ],
        ], [
            'nama_sub_bab.required' => 'Nama Sub-Bab wajib diisi.',
            'nama_sub_bab.min' => 'Nama Sub-Bab minimal terdiri dari 3 karakter.',
            'nama_sub_bab.max' => 'Nama Sub-Bab maksimal 100 karakter.',
            'nama_sub_bab.regex' => 'Nama Sub-Bab hanya boleh berisi huruf, angka, dan spasi (tidak boleh mengandung simbol atau karakter khusus).',
        ]);

        $bab = Bab::findOrFail($request->id_bab);
        $this->abortIfCannotTeachMapel((int) $bab->id_mapel);

        // Guardrail: Anti-duplikasi nama sub-bab di bab sama (case-insensitive & trimmed)
        $exists = SubBab::where('id_bab', $request->id_bab)
            ->whereRaw('LOWER(TRIM(nama_sub_bab)) = ?', [mb_strtolower(trim($request->nama_sub_bab))])
            ->exists();

        if ($exists) {
            return back()->withInput()->with('error', 'Nama Sub-Bab sudah ada di Bab ini. Silakan gunakan nama sub-bab lain.');
        }

        SubBab::create([
            'id_bab' => $request->id_bab,
            'nama_sub_bab' => trim($request->nama_sub_bab),
        ]);

        return back()->with('success', 'Sub-Bab berhasil ditambahkan.');
    }

    public function storeMateri(StoreMateriRequest $request)
    {
        $subBab = SubBab::with('bab')->findOrFail($request->id_sub_bab);
        $this->abortIfCannotTeachMapel((int) $subBab->bab?->id_mapel);

        // Guardrail: Anti-duplikasi judul materi di sub-bab yang sama
        $duplicateMateri = Materi::where('id_sub_bab', $request->id_sub_bab)
            ->whereRaw('LOWER(TRIM(judul_materi)) = ?', [mb_strtolower(trim($request->judul_materi))])
            ->exists();
        if ($duplicateMateri) {
            return back()->withInput()->with('error', 'Materi dengan judul yang sama sudah ada di Sub-Bab ini. Silakan gunakan judul materi lain.');
        }

        $filePdfPath = null;
        if ($request->tipe_materi === 'dokumen' && $request->hasFile('file_pdf')) {
            $filePdfPath = $request->file('file_pdf')->store('materi_pdf', 'public');
        }

        // Quiz, soal, dan materi harus berhasil bersama atau dibatalkan bersama.
        $idQuizDibuat = null;

        if ($request->tipe_materi === 'kuis' && $request->input('metode_kuis') === 'manual' && $request->has('soal')) {
            $errorsSoalManual = $this->validasiSoalManualKuis($request);
            if (! empty($errorsSoalManual)) {
                return back()->withInput()->withErrors($errorsSoalManual)
                    ->with('error', reset($errorsSoalManual) ?: 'Susunan soal kuis belum valid. Silakan perbaiki isian yang ditandai.');
            }
        }

        $materi = DB::transaction(function () use ($request, $subBab, $filePdfPath, &$idQuizDibuat) {
            $idQuiz = null;

            if ($request->tipe_materi === 'kuis') {
                $quiz = Quiz::create([
                    'id_sub_bab' => $subBab->id_sub_bab,
                    'id_mapel' => $subBab->bab?->id_mapel,
                    'id_guru' => session('user_type') === 'guru' ? session('user_id') : null,
                    'judul_quiz' => 'Kuis: '.$request->judul_materi,
                ]);
                $idQuiz = $quiz->id_quiz;
                $idQuizDibuat = $idQuiz;

                if ($request->hasFile('file_excel')) {
                    $ext = strtolower($request->file('file_excel')->getClientOriginalExtension());
                    $rows = ExcelService::parseFile(
                        $request->file('file_excel')->getRealPath(),
                        $ext
                    );
                    if (! empty($rows)) {
                        array_shift($rows); // skip header
                        foreach ($rows as $r) {
                            if (count($r) >= 6 && $quiz->soal()->count() < 50) {
                                [$pertanyaan, $a, $b, $c, $d, $kunci] = array_map('trim', array_slice($r, 0, 6));
                                $kUpper = strtoupper($kunci);
                                if ($pertanyaan && $a && $b && $c && $d && in_array($kUpper, ['A', 'B', 'C', 'D'])) {
                                    SoalQuiz::create([
                                        'id_quiz' => $idQuiz,
                                        'pertanyaan' => $pertanyaan,
                                        'tipe_soal' => 'pilihan_ganda',
                                        'opsi_a' => $a,
                                        'opsi_b' => $b,
                                        'opsi_c' => $c,
                                        'opsi_d' => $d,
                                        'kunci_jawaban' => $kUpper,
                                        'urutan' => $quiz->soal()->count() + 1,
                                    ]);
                                }
                            }
                        }
                    }

                    $soals = $quiz->soal()->orderBy('urutan')->get();
                    if ($soals->isNotEmpty()) {
                        $totalPoin = min(100, $soals->count() * 10);
                        $poinDasar = intdiv($totalPoin, $soals->count());
                        $sisaPoin = $totalPoin % $soals->count();
                        foreach ($soals as $index => $soal) {
                            $soal->update(['bobot_nilai' => $poinDasar + ($index < $sisaPoin ? 1 : 0)]);
                        }
                        $quiz->update([
                            'jumlah_soal' => $soals->count(),
                            'total_poin' => $totalPoin,
                        ]);
                    }
                }
            }

            if ($request->tipe_materi === 'kuis' && $request->input('metode_kuis') === 'manual' && $request->has('soal')) {
                $this->simpanSoalManualKuis($quiz, $request);
            }
            return Materi::create([
                'id_bab' => $subBab->id_bab,
                'id_sub_bab' => $subBab->id_sub_bab,
                'judul_materi' => trim($request->judul_materi),
                'isi_materi' => $request->isi_materi,
                'tipe_materi' => $request->tipe_materi,
                'url_video' => $request->tipe_materi === 'video' ? $request->url_video : null,
                'file_pdf' => $filePdfPath,
                'id_quiz' => $idQuiz,
            ]);
        });

        $this->notifikasiService->kirim(
            Siswa::query()->get(),
            'materi_baru',
            'Materi pembelajaran baru',
            "Materi \"{$materi->judul_materi}\" telah ditambahkan. Silakan buka materi untuk mempelajarinya.",
            '/api/siswa/materi/'.$materi->id_materi,
            ['id_materi' => $materi->id_materi, 'id_sub_bab' => $materi->id_sub_bab],
        );

        if ($request->tipe_materi === 'kuis' && $request->input('metode_kuis') === 'manual' && $idQuizDibuat) {
            return redirect()->route('guru.quiz.bank', $idQuizDibuat)
                ->with('success', 'Materi dan soal kuis berhasil ditambahkan.');
        }

        return back()->with('success', 'Materi berhasil ditambahkan.');
    }

    /**
     * Validasi susunan soal manual kuis di luar transaction (agar error
     * dapat dikembalikan ke form tanpa memicu 500). Berarti mengembalikan
     * array kunci -> pesan (kosong jika valid).
     */
    private function validasiSoalManualKuis(Request $request): array
    {
        $rules = [
            'jumlah_soal' => 'nullable|integer|min:1|max:50',
            'total_poin' => 'nullable|integer|min:1|max:100',
            'soal' => 'required|array|min:1|max:50',
            'soal.*.tipe_soal' => 'required|in:pilihan_ganda,essay',
            'soal.*.pertanyaan' => 'required|string|max:1000',
            'soal.*.bobot_nilai' => 'required|integer|min:1|max:100',
            'soal.*.opsi_a' => 'nullable|string|max:255',
            'soal.*.opsi_b' => 'nullable|string|max:255',
            'soal.*.opsi_c' => 'nullable|string|max:255',
            'soal.*.opsi_d' => 'nullable|string|max:255',
            'soal.*.kunci_jawaban' => 'nullable|in:A,B,C,D',
            'soal.*.gambar' => 'nullable|image|mimes:jpeg,png,jpg,webp,gif|max:2048',
        ];
        $messages = [
            'soal.*.tipe_soal.in' => 'Jenis soal wajib Pilihan Ganda atau Essay.',
            'soal.*.pertanyaan.required' => 'Pertanyaan soal wajib diisi.',
            'soal.*.bobot_nilai.required' => 'Poin soal wajib diisi.',
            'soal.*.gambar.image' => 'Berkas gambar soal harus berupa gambar yang valid.',
            'soal.*.gambar.max' => 'Ukuran gambar soal maksimal 2 MB.',
        ];

        $validator = \Illuminate\Support\Facades\Validator::make($request->all(), $rules, $messages);
        if ($validator->fails()) {
            return $validator->errors()->toArray();
        }

        $data = $validator->validated();
        $soals = $data['soal'];
        $jumlah = count($soals);

        $errors = [];
        if ((int) ($data['jumlah_soal'] ?? $jumlah) !== $jumlah) {
            $errors['jumlah_soal'][] = 'Jumlah kartu soal harus sama dengan pengaturan jumlah soal.';
        }

        foreach ($soals as $index => $soal) {
            $n = $index + 1;
            if ($soal['tipe_soal'] === 'pilihan_ganda') {
                foreach (['opsi_a' => 'A', 'opsi_b' => 'B', 'opsi_c' => 'C', 'opsi_d' => 'D'] as $opsi => $huruf) {
                    if (trim((string) ($soal[$opsi] ?? '')) === '') {
                        $errors["soal.$index.$opsi"][] = "Pilihan $huruf wajib diisi untuk soal #$n (Pilihan Ganda).";
                    }
                }
                if (! in_array(strtoupper((string) ($soal['kunci_jawaban'] ?? '')), ['A', 'B', 'C', 'D'], true)) {
                    $errors["soal.$index.kunci_jawaban"][] = "Kunci jawaban soal #$n wajib A, B, C, atau D.";
                }
            }
        }

        // Tandai tiap soal pertamanya yang pertanyaan duplikat dengan soal lain.
        $pelihat = array_map(fn ($s) => mb_strtolower(trim($s['pertanyaan'])), $soals);
        $jumlahPelihat = array_count_values($pelihat);
        $indexPertama = [];
        foreach ($pelihat as $index => $pelihatSoal) {
            if ($jumlahPelihat[$pelihatSoal] > 1 && ! isset($indexPertama[$pelihatSoal])) {
                $indexPertama[$pelihatSoal] = $index;
            }
        }
        foreach ($pelihat as $index => $pelihatSoal) {
            if ($jumlahPelihat[$pelihatSoal] > 1 && $index === $indexPertama[$pelihatSoal]) {
                $errors["soal.$index.pertanyaan"][] = 'Pertanyaan duplikat dengan soal lain. Pastikan tiap soal berbeda.';
            }
        }

        $totalBobot = (int) array_sum(array_map(fn ($s) => (int) $s['bobot_nilai'], $soals));
        if ((int) ($data['total_poin'] ?? $totalBobot) !== $totalBobot) {
            $errors['total_poin'][] = 'Jumlah poin kuis tidak sesuai dengan total bobot soal yang diisikan.';
        }

        return $errors;
    }

    /**
     * Simpan susunan soal manual kuis (sudah teruji valid) di dalam
     * transaction yang sedang berjalan. Gambar disimpan ke disk public
     * dan dibersihkan otomatis bila transaksi batal.
     */
    private function simpanSoalManualKuis(Quiz $quiz, Request $request): void
    {
        $soals = $request->soal;
        $newFiles = [];
        $urutanAwal = $quiz->soal()->count();
        $totalBobot = 0;

        try {
            foreach ($soals as $index => $soal) {
                $gambar = ! empty($soal['gambar']) ? $soal['gambar']->store('soal_kuis', 'public') : null;
                if ($gambar) {
                    $newFiles[] = $gambar;
                }

                $adalahPG = $soal['tipe_soal'] === 'pilihan_ganda';
                $ambilOpsi = fn (string $k) => $adalahPG && ! empty($soal[$k]) ? trim((string) $soal[$k]) : null;
                $totalBobot += (int) $soal['bobot_nilai'];

                SoalQuiz::create([
                    'id_quiz' => $quiz->id_quiz,
                    'pertanyaan' => trim($soal['pertanyaan']),
                    'tipe_soal' => $soal['tipe_soal'],
                    'gambar' => $gambar,
                    'opsi_a' => $ambilOpsi('opsi_a'),
                    'opsi_b' => $ambilOpsi('opsi_b'),
                    'opsi_c' => $ambilOpsi('opsi_c'),
                    'opsi_d' => $ambilOpsi('opsi_d'),
                    'kunci_jawaban' => $adalahPG ? strtoupper($soal['kunci_jawaban']) : null,
                    'bobot_nilai' => (int) $soal['bobot_nilai'],
                    'urutan' => $urutanAwal + $index + 1,
                ]);
            }

            $quiz->update([
                'jumlah_soal' => $urutanAwal + count($soals),
                'total_poin' => (int) $totalBobot,
            ]);
        } catch (\Throwable $exception) {
            foreach (array_unique($newFiles) as $path) {
                Storage::disk('public')->delete($path);
            }

            throw $exception;
        }
    }

    public function updateMateri(UpdateMateriRequest $request, $id)
    {
        $materi = Materi::with(['subBab.bab', 'bab'])->findOrFail($id);
        $this->abortIfCannotTeachMapel((int) ($materi->subBab?->bab?->id_mapel ?? $materi->bab?->id_mapel));

        // Guardrail: Anti-duplikasi judul materi di sub-bab yang sama
        $duplicateMateri = Materi::where('id_sub_bab', $materi->id_sub_bab)
            ->where('id_materi', '!=', $id)
            ->whereRaw('LOWER(TRIM(judul_materi)) = ?', [mb_strtolower(trim($request->judul_materi))])
            ->exists();
        if ($duplicateMateri) {
            return back()->withInput()->with('error', 'Materi dengan judul yang sama sudah ada di Sub-Bab ini.');
        }

        $data = [
            'judul_materi' => trim($request->judul_materi),
            'tipe_materi' => $request->tipe_materi,
            'isi_materi' => $request->isi_materi,
        ];

        if ($request->tipe_materi === 'video') {
            $data['url_video'] = $request->url_video;
        } elseif ($request->tipe_materi === 'dokumen') {
            if ($request->hasFile('file_pdf')) {
                if ($materi->file_pdf && Storage::disk('public')->exists($materi->file_pdf)) {
                    Storage::disk('public')->delete($materi->file_pdf);
                }
                $data['file_pdf'] = $request->file('file_pdf')->store('materi_pdf', 'public');
            }
        }

        $materi->update($data);

        if ($materi->wasChanged()) {
            $this->notifikasiService->kirim(
                Siswa::query()->get(),
                'materi_diperbarui',
                'Materi pembelajaran diperbarui',
                "Materi \"{$materi->judul_materi}\" telah diperbarui. Silakan periksa materi terbaru.",
                '/api/siswa/materi/'.$materi->id_materi,
                ['id_materi' => $materi->id_materi, 'id_sub_bab' => $materi->id_sub_bab],
            );
        }

        return back()->with('success', 'Materi berhasil diperbarui.');
    }

    public function destroyMateri($id)
    {
        $materi = Materi::with(['subBab.bab', 'bab'])->findOrFail($id);
        $this->abortIfCannotTeachMapel((int) ($materi->subBab?->bab?->id_mapel ?? $materi->bab?->id_mapel));
        if ($materi->file_pdf && Storage::disk('public')->exists($materi->file_pdf)) {
            Storage::disk('public')->delete($materi->file_pdf);
        }

        // Quiz dan materi dihapus bersama agar tidak ada data yang tertinggal.
        DB::transaction(function () use ($materi) {
            if ($materi->quiz) {
                $materi->quiz->delete();
            }
            $materi->delete();
        });

        return back()->with('success', 'Materi berhasil dihapus.');
    }

    public function destroyBab($id)
    {
        $bab = Bab::findOrFail($id);
        $this->abortIfCannotTeachMapel((int) $bab->id_mapel);
        $bab->delete();

        return back()->with('success', 'Bab berhasil dihapus.');
    }

    public function toggleBabLock($id)
    {
        $bab = Bab::findOrFail($id);
        $this->abortIfCannotTeachMapel((int) $bab->id_mapel);
        $bab->is_locked = ! $bab->is_locked;
        $bab->save();

        $statusText = $bab->is_locked ? 'dikunci (siswa tidak dapat mengakses)' : 'dibuka kuncinya (siswa dapat mengakses)';

        return back()->with('success', "Bab \"{$bab->nama_bab}\" berhasil {$statusText}.");
    }

    public function toggleSubBabLock($id)
    {
        $subBab = SubBab::with('bab')->findOrFail($id);
        $this->abortIfCannotTeachMapel((int) $subBab->bab?->id_mapel);
        $subBab->is_locked = ! $subBab->is_locked;
        $subBab->save();

        $statusText = $subBab->is_locked ? 'dikunci' : 'dibuka kuncinya';

        return back()->with('success', "Sub-Bab \"{$subBab->nama_sub_bab}\" berhasil {$statusText}.");
    }

    public function destroySubBab($id)
    {
        $subBab = SubBab::with('bab')->findOrFail($id);
        $this->abortIfCannotTeachMapel((int) $subBab->bab?->id_mapel);
        $subBab->delete();

        return back()->with('success', 'Sub-Bab berhasil dihapus.');
    }

    public function downloadPdf($id)
    {
        $materi = Materi::with(['subBab.bab', 'bab'])->findOrFail($id);
        $this->abortIfCannotTeachMapel((int) ($materi->subBab?->bab?->id_mapel ?? $materi->bab?->id_mapel));

        if (empty($materi->file_pdf) || ! Storage::disk('public')->exists($materi->file_pdf)) {
            return back()->with('error', 'Berkas PDF materi tidak ditemukan atau belum diunggah.');
        }

        $cleanTitle = Str::slug($materi->judul_materi) ?: 'materi-'.$materi->id_materi;
        $fileName = $cleanTitle.'.pdf';

        return Storage::disk('public')->download(
            $materi->file_pdf,
            $fileName,
            ['Content-Type' => 'application/pdf']
        );
    }
}
