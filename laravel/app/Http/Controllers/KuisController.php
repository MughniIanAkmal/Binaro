<?php

namespace App\Http\Controllers;

use App\Models\Guru;
use App\Models\Notifikasi;
use App\Models\Quiz;
use App\Models\SoalQuiz;
use App\Services\ExcelService;
use Illuminate\Http\Request;

class KuisController extends Controller
{
    // Bank soal index
    public function bankSoal($idQuiz)
    {
        $quiz = Quiz::with(['subBab.bab.mataPelajaran', 'soal'])->findOrFail($idQuiz);

        return view('guru.quiz.bank', compact('quiz'));
    }

    // Store manual soal
    public function storeSoal(Request $request, $idQuiz)
    {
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

        SoalQuiz::create([
            'id_quiz' => $idQuiz,
            'pertanyaan' => trim($request->pertanyaan),
            'opsi_a' => trim($request->opsi_a),
            'opsi_b' => trim($request->opsi_b),
            'opsi_c' => trim($request->opsi_c),
            'opsi_d' => trim($request->opsi_d),
            'kunci_jawaban' => strtoupper($request->kunci_jawaban),
        ]);

        return back()->with('success', 'Soal berhasil ditambahkan.');
    }

    // Delete single soal
    public function destroySoal($idSoal)
    {
        SoalQuiz::findOrFail($idSoal)->delete();

        return back()->with('success', 'Soal berhasil dihapus.');
    }

    public function importSoal(Request $request, $idQuiz)
    {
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
        $errors = [];

        foreach ($rows as $data) {
            $rowCount++;
            if ($rowCount > 50) {
                $errors[] = 'Batas maksimal 50 soal terlampaui.';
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

            SoalQuiz::create([
                'id_quiz' => $idQuiz,
                'pertanyaan' => $pertanyaan,
                'opsi_a' => $a,
                'opsi_b' => $b,
                'opsi_c' => $c,
                'opsi_d' => $d,
                'kunci_jawaban' => $kunciUpper,
            ]);
            $inserted++;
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

    // Rekap Nilai Kuis & Ujian Guru

    // Export Rekap Nilai to Excel / CSV stream

    // Simpan Umpan Balik Guru untuk Siswa

    // Kirim Nilai & Umpan Balik ke Notifikasi Siswa

    // Kirim Nilai ke Seluruh Siswa

    // Jadwalkan Remedial Otomatis untuk Siswa Nilai < KKM (70)

}
