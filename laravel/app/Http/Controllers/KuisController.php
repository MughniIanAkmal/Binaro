<?php

namespace App\Http\Controllers;

use App\Models\Guru;
use App\Models\Notifikasi;
use App\Models\Quiz;
use App\Models\SoalQuiz;
use App\Services\ExcelService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class KuisController extends Controller
{
    // Bank soal index
    public function bankSoal($idQuiz)
    {
        $quiz = Quiz::with(['subBab.bab.mataPelajaran', 'soal'])->findOrFail($idQuiz);
        $this->pastikanAksesQuiz($quiz);
        $existingQuestions = $quiz->soal->map(function (SoalQuiz $soal): array {
            $metadata = json_decode($soal->gambar ?? '', true);

            return [
                'id_soal' => $soal->id_soal,
                'tipe_soal' => $soal->tipe_soal ?: 'pilihan_ganda',
                'pertanyaan' => $soal->pertanyaan,
                'opsi_a' => $soal->opsi_a,
                'opsi_b' => $soal->opsi_b,
                'opsi_c' => $soal->opsi_c,
                'opsi_d' => $soal->opsi_d,
                'kunci_jawaban' => $soal->kunci_jawaban,
                'bobot_nilai' => $soal->bobot_nilai ?: 10,
                'gambar_url' => $soal->gambar && ! is_array($metadata)
                    ? Storage::disk('public')->url($soal->gambar)
                    : null,
            ];
        })->values();

        return view('guru.quiz.bank', compact('quiz', 'existingQuestions'));
    }

    // Store manual soal
    public function storeSoal(Request $request, $idQuiz)
    {
        if ($request->has('soal')) {
            return $this->storeSoalManual($request, (int) $idQuiz);
        }

        $quiz = Quiz::with('soal')->findOrFail($idQuiz);
        $this->pastikanAksesQuiz($quiz);
        if ($quiz->hasilSiswa()->exists()) {
            return back()->withInput()->with('error', 'Soal tidak dapat diubah setelah ada siswa yang mengumpulkan kuis.');
        }
        if ($quiz->soal->count() >= 50 || $quiz->soal->sum('bobot_nilai') + 10 > 100) {
            return back()->withInput()->with('error', 'Kuis sudah mencapai batas 50 soal atau 100 poin.');
        }

        $request->validate([
            'pertanyaan' => 'required|string|max:1000',
            'opsi_a' => 'required|string|max:255',
            'opsi_b' => 'required|string|max:255',
            'opsi_c' => 'required|string|max:255',
            'opsi_d' => 'required|string|max:255',
            'kunci_jawaban' => 'required|in:A,B,C,D',
        ], [
            'pertanyaan.required' => 'Pertanyaan soal wajib diisi.',
            'pertanyaan.max' => 'Pertanyaan soal maksimal 1000 karakter.',
            'opsi_a.max' => 'Pilihan A maksimal 255 karakter.',
            'opsi_b.max' => 'Pilihan B maksimal 255 karakter.',
            'opsi_c.max' => 'Pilihan C maksimal 255 karakter.',
            'opsi_d.max' => 'Pilihan D maksimal 255 karakter.',
        ]);

        $pertanyaanTrim = trim($request->pertanyaan);
        $duplicateSoal = SoalQuiz::where('id_quiz', $idQuiz)
            ->whereRaw('LOWER(TRIM(pertanyaan)) = ?', [mb_strtolower($pertanyaanTrim)])
            ->exists();
        if ($duplicateSoal) {
            return back()->withInput()->with('error', 'Pertanyaan soal yang serupa sudah ada di kuis ini. Silakan buat pertanyaan yang berbeda.');
        }

        $soal = SoalQuiz::create([
            'id_quiz' => $idQuiz,
            'pertanyaan' => trim($request->pertanyaan),
            'tipe_soal' => 'pilihan_ganda',
            'opsi_a' => trim($request->opsi_a),
            'opsi_b' => trim($request->opsi_b),
            'opsi_c' => trim($request->opsi_c),
            'opsi_d' => trim($request->opsi_d),
            'kunci_jawaban' => strtoupper($request->kunci_jawaban),
            'bobot_nilai' => 10,
            'urutan' => $quiz->soal->count() + 1,
        ]);
        $quiz->update([
            'jumlah_soal' => $quiz->soal->count() + 1,
            'total_poin' => $quiz->soal->sum('bobot_nilai') + (int) $soal->bobot_nilai,
        ]);

        return back()->with('success', 'Soal berhasil ditambahkan.');
    }

    private function storeSoalManual(Request $request, int $idQuiz)
    {
        $quiz = Quiz::with('soal')->findOrFail($idQuiz);
        $this->pastikanAksesQuiz($quiz);
        if ($quiz->hasilSiswa()->exists()) {
            return back()->withInput()->with('error', 'Soal tidak dapat diubah setelah ada siswa yang mengumpulkan kuis.');
        }

        $data = $request->validate([
            'jumlah_soal' => 'required|integer|min:1|max:50',
            'total_poin' => 'required|integer|min:1|max:100',
            'soal' => 'required|array|min:1|max:50',
            'soal.*.id_soal' => 'nullable|integer',
            'soal.*.tipe_soal' => 'required|in:pilihan_ganda,essay',
            'soal.*.pertanyaan' => 'required|string|max:1000',
            'soal.*.bobot_nilai' => 'required|integer|min:1|max:100',
            'soal.*.opsi_a' => 'nullable|string|max:255',
            'soal.*.opsi_b' => 'nullable|string|max:255',
            'soal.*.opsi_c' => 'nullable|string|max:255',
            'soal.*.opsi_d' => 'nullable|string|max:255',
            'soal.*.kunci_jawaban' => 'nullable|string|in:A,B,C,D',
            'soal.*.gambar' => 'nullable|image|mimes:jpeg,png,jpg,webp,gif|max:2048',
            'soal.*.hapus_gambar' => 'nullable|boolean',
        ], [
            'jumlah_soal.max' => 'Jumlah soal maksimal 50.',
            'total_poin.max' => 'Total poin maksimal 100.',
            'soal.*.gambar.image' => 'Berkas gambar soal harus berupa gambar yang valid.',
            'soal.*.gambar.max' => 'Ukuran gambar maksimal 2MB.',
        ]);

        $soals = $data['soal'];
        if (count($soals) !== (int) $data['jumlah_soal']) {
            return back()->withInput()->with('error', 'Jumlah kartu soal harus sama dengan jumlah soal yang ditentukan.');
        }
        if ((int) $data['total_poin'] < count($soals)) {
            return back()->withInput()->with('error', 'Total poin harus minimal sama dengan jumlah soal agar setiap soal mendapat poin positif.');
        }

        $totalBobot = 0;
        $pertanyaanUnik = [];
        $errors = [];
        foreach ($soals as $index => $soal) {
            $totalBobot += (int) $soal['bobot_nilai'];
            $pertanyaan = mb_strtolower(trim($soal['pertanyaan']));
            if (in_array($pertanyaan, $pertanyaanUnik, true)) {
                $errors["soal.{$index}.pertanyaan"][] = 'Pertanyaan soal harus berbeda.';
            }
            $pertanyaanUnik[] = $pertanyaan;

            if ($soal['tipe_soal'] === 'pilihan_ganda') {
                foreach (['opsi_a', 'opsi_b', 'opsi_c', 'opsi_d'] as $opsi) {
                    if (empty(trim((string) ($soal[$opsi] ?? '')))) {
                        $errors["soal.{$index}.{$opsi}"][] = 'Semua pilihan jawaban wajib diisi untuk soal pilihan ganda.';
                    } elseif (mb_strlen((string) $soal[$opsi]) > 255) {
                        $errors["soal.{$index}.{$opsi}"][] = 'Pilihan jawaban maksimal 255 karakter.';
                    }
                }
                if (! in_array(strtoupper((string) ($soal['kunci_jawaban'] ?? '')), ['A', 'B', 'C', 'D'], true)) {
                    $errors["soal.{$index}.kunci_jawaban"][] = 'Pilih kunci jawaban A, B, C, atau D.';
                }
            } elseif (
                ! empty($soal['opsi_a'] ?? null)
                || ! empty($soal['opsi_b'] ?? null)
                || ! empty($soal['opsi_c'] ?? null)
                || ! empty($soal['opsi_d'] ?? null)
                || ! empty($soal['kunci_jawaban'] ?? null)
            ) {
                $errors["soal.{$index}.tipe_soal"][] = 'Soal essay tidak boleh memiliki pilihan atau kunci jawaban pilihan ganda.';
            }

            if (! empty($soal['id_soal']) && ! $quiz->soal->contains('id_soal', (int) $soal['id_soal'])) {
                $errors["soal.{$index}.id_soal"][] = 'Soal tidak termasuk dalam kuis ini.';
            }
        }

        if ($totalBobot !== (int) $data['total_poin']) {
            $errors['total_poin'][] = 'Jumlah bobot poin harus sama dengan total poin kuis.';
        }
        if ($errors) {
            return back()->withInput()->withErrors($errors);
        }

        $newFiles = [];
        $oldFilesToDelete = [];
        try {
            DB::transaction(function () use ($quiz, $data, $soals, &$newFiles, &$oldFilesToDelete): void {
                $keptIds = [];
                foreach ($soals as $index => $item) {
                    $soal = ! empty($item['id_soal'])
                        ? $quiz->soal->firstWhere('id_soal', (int) $item['id_soal'])
                        : null;
                    $soal = $soal ?: new SoalQuiz(['id_quiz' => $quiz->id_quiz]);
                    $gambarLama = $soal->gambar;
                    $gambarBaru = $gambarLama;

                    if (! empty($item['hapus_gambar'])) {
                        $gambarBaru = null;
                    }
                    if (isset($item['gambar'])) {
                        $gambarBaru = $item['gambar']->store('soal_kuis', 'public');
                        $newFiles[] = $gambarBaru;
                    }

                    if ($gambarLama && $gambarLama !== $gambarBaru) {
                        $oldFilesToDelete[] = $gambarLama;
                    }

                    $soal->fill([
                        'id_quiz' => $quiz->id_quiz,
                        'pertanyaan' => trim($item['pertanyaan']),
                        'tipe_soal' => $item['tipe_soal'],
                        'gambar' => $gambarBaru,
                        'opsi_a' => $item['tipe_soal'] === 'pilihan_ganda' ? trim($item['opsi_a']) : null,
                        'opsi_b' => $item['tipe_soal'] === 'pilihan_ganda' ? trim($item['opsi_b']) : null,
                        'opsi_c' => $item['tipe_soal'] === 'pilihan_ganda' ? trim($item['opsi_c']) : null,
                        'opsi_d' => $item['tipe_soal'] === 'pilihan_ganda' ? trim($item['opsi_d']) : null,
                        'kunci_jawaban' => $item['tipe_soal'] === 'pilihan_ganda' ? strtoupper($item['kunci_jawaban']) : null,
                        'bobot_nilai' => (int) $item['bobot_nilai'],
                        'urutan' => $index + 1,
                    ])->save();
                    $keptIds[] = $soal->id_soal;
                }

                foreach ($quiz->soal as $soalLama) {
                    if (! in_array($soalLama->id_soal, $keptIds, true)) {
                        if ($soalLama->gambar) {
                            $oldFilesToDelete[] = $soalLama->gambar;
                        }
                        $soalLama->delete();
                    }
                }

                $quiz->update([
                    'jumlah_soal' => count($soals),
                    'total_poin' => (int) $data['total_poin'],
                ]);
            });
        } catch (\Throwable $exception) {
            foreach (array_unique($newFiles) as $path) {
                Storage::disk('public')->delete($path);
            }

            throw $exception;
        }

        foreach (array_unique($newFiles) as $path) {
            if (! Storage::disk('public')->exists($path)) {
                throw new \RuntimeException('Gambar soal gagal tersimpan pada penyimpanan publik.');
            }
        }
        foreach (array_unique($oldFilesToDelete) as $path) {
            Storage::disk('public')->delete($path);
        }

        return back()->with('success', 'Susunan soal kuis berhasil disimpan.');
    }

    // Delete single soal
    public function destroySoal($idSoal)
    {
        $soal = SoalQuiz::findOrFail($idSoal);
        $quiz = $soal->quiz;
        if ($quiz) {
            $this->pastikanAksesQuiz($quiz);
        }
        if ($quiz?->hasilSiswa()->exists()) {
            return back()->with('error', 'Soal tidak dapat dihapus setelah ada siswa yang mengumpulkan kuis.');
        }
        $gambar = $soal->gambar;
        DB::transaction(function () use ($soal, $quiz): void {
            $soal->delete();
            if ($quiz) {
                $soalLain = $quiz->soal()->get();
                $quiz->update([
                    'jumlah_soal' => $soalLain->count(),
                    'total_poin' => $soalLain->isNotEmpty() ? $soalLain->sum('bobot_nilai') : null,
                ]);
            }
        });
        if ($gambar) {
            Storage::disk('public')->delete($gambar);
        }

        return back()->with('success', 'Soal berhasil dihapus.');
    }

    public function importSoal(Request $request, $idQuiz)
    {
        $quiz = Quiz::with('soal')->findOrFail($idQuiz);
        $this->pastikanAksesQuiz($quiz);
        if ($quiz->hasilSiswa()->exists()) {
            return back()->with('error', 'Soal tidak dapat diubah setelah ada siswa yang mengumpulkan kuis.');
        }
        $excelExtensionValidator = function ($attribute, $value, $fail) {
            if ($value) {
                $ext = strtolower($value->getClientOriginalExtension());
                if (! in_array($ext, ['xlsx', 'xls', 'csv'])) {
                    $fail('File kuis wajib berformat spreadsheet Excel / CSV (.xlsx, .xls, atau .csv). Format selain Excel/CSV tidak diperbolehkan.');
                }
            }
        };

        $request->validate([
            'file_excel' => ['required', 'file', 'max:5120', $excelExtensionValidator],
        ], [
            'file_excel.required' => 'Silakan pilih file Excel / CSV (.xlsx, .xls, .csv) untuk diunggah.',
            'file_excel.file' => 'File kuis yang diunggah tidak valid.',
            'file_excel.max' => 'Ukuran file Excel / CSV maksimal 5 MB.',
        ]);

        $file = $request->file('file_excel');
        $filePath = $file->getRealPath();
        $ext = strtolower($file->getClientOriginalExtension());

        $rows = ExcelService::parseFile($filePath, $ext);

        if (empty($rows)) {
            return back()->with('error', 'Gagal membaca isi data file Excel / CSV. Pastikan format tabel sesuai template.');
        }

        // Baris pertama diasumsikan sebagai Header kolom
        $header = array_shift($rows);
        $rowCount = 0;
        $inserted = 0;
        $newSoalIds = [];
        $errors = [];
        $currentCount = $quiz->soal->count();

        foreach ($rows as $data) {
            $rowCount++;
            if ($currentCount + $inserted >= 50) {
                $errors[] = 'Batas maksimal 50 soal per kuis terlampaui.';
                break;
            }

            if (count($data) < 6) {
                $errors[] = "Baris #{$rowCount}: Kolom kurang dari 6 (Pertanyaan, Opsi A-D, Kunci).";

                continue;
            }

            [$pertanyaan, $a, $b, $c, $d, $kunci] = array_map('trim', array_slice($data, 0, 6));
            $kunciUpper = strtoupper($kunci);

            if (empty($pertanyaan) || empty($a) || empty($b) || empty($c) || empty($d)) {
                $errors[] = "Baris #{$rowCount}: Pertanyaan atau pilihan jawaban tidak boleh kosong.";

                continue;
            }

            if (! in_array($kunciUpper, ['A', 'B', 'C', 'D'])) {
                $errors[] = "Baris #{$rowCount}: Kunci jawaban ('{$kunci}') tidak valid. Wajib diisi huruf A, B, C, atau D.";

                continue;
            }

            $isDuplicate = SoalQuiz::where('id_quiz', $idQuiz)
                ->whereRaw('LOWER(TRIM(pertanyaan)) = ?', [mb_strtolower($pertanyaan)])
                ->exists();
            if ($isDuplicate) {
                $errors[] = "Baris #{$rowCount}: Pertanyaan sudah ada di kuis ini (dilewati).";

                continue;
            }

            $soalBaru = SoalQuiz::create([
                'id_quiz' => $idQuiz,
                'pertanyaan' => $pertanyaan,
                'tipe_soal' => 'pilihan_ganda',
                'opsi_a' => $a,
                'opsi_b' => $b,
                'opsi_c' => $c,
                'opsi_d' => $d,
                'kunci_jawaban' => $kunciUpper,
                'bobot_nilai' => 10,
                'urutan' => $currentCount + $inserted + 1,
            ]);
            $newSoalIds[] = $soalBaru->id_soal;
            $inserted++;
        }

        if ($inserted > 0) {
            $soalEksisting = SoalQuiz::where('id_quiz', $idQuiz)
                ->whereNotIn('id_soal', $newSoalIds)
                ->get();
            $bobotEksisting = (int) $soalEksisting->sum('bobot_nilai');
            // Soal lama dipertahankan bobotnya; sisa total (maks. 100)
            // dibagikan ke soal yang baru diimpor.
            $totalPoin = min(100, $bobotEksisting + $inserted * 10);
            $sisaPoin = $totalPoin - $bobotEksisting;
            $bobotDasar = $inserted > 0 ? intdiv($sisaPoin, $inserted) : 0;
            $sisaKoreksi = $sisaPoin % $inserted;
            $soalBaru = SoalQuiz::whereIn('id_soal', $newSoalIds)
                ->orderBy('urutan')->orderBy('id_soal')->get();
            foreach ($soalBaru as $index => $soal) {
                $soal->update(['bobot_nilai' => $bobotDasar + ($index < $sisaKoreksi ? 1 : 0)]);
            }
            $quiz->update([
                'jumlah_soal' => $currentCount + $inserted,
                'total_poin' => $totalPoin,
            ]);
        }

        if (! empty($errors)) {
            return back()->with('error', 'Import selesai dengan catatan: '.implode(' ', array_slice($errors, 0, 3)));
        }

        return back()->with('success', "Berhasil mengimpor {$inserted} soal dari file Excel.");
    }

    // Download template Excel (.xlsx)
    public function downloadTemplate()
    {
        $content = ExcelService::generateQuizTemplate();

        return response($content, 200, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => 'attachment; filename="template_soal_kuis.xlsx"',
            'Cache-Control' => 'max-age=0',
        ]);
    }

    private function pastikanAksesQuiz(Quiz $quiz): void
    {
        if (session('user_type') === 'guru' && $quiz->id_guru
            && (int) $quiz->id_guru !== (int) session('user_id')) {
            abort(403, 'Akses ditolak.');
        }
    }

    // Rekap Nilai Kuis & Ujian Guru

    // Export Rekap Nilai to Excel / CSV stream

    // Simpan Umpan Balik Guru untuk Siswa

    // Kirim Nilai & Umpan Balik ke Notifikasi Siswa

    // Kirim Nilai ke Seluruh Siswa

    // Jadwalkan Remedial Otomatis untuk Siswa Nilai < KKM (70)

}
