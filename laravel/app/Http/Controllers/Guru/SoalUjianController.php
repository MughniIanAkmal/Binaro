<?php

namespace App\Http\Controllers\Guru;

use App\Http\Requests\Guru\SoalUjianRequest;
use App\Models\SoalQuiz;
use Illuminate\Support\Facades\Storage;

class SoalUjianController extends DasarUjianGuruController
{
    /**
     * Menambah soal ujian baru
     */
    public function storeSoal(SoalUjianRequest $request, $idQuiz)
    {
        $quiz = $this->ownedQuiz($idQuiz, ['soal']);

        // Limit total bobot soal maximal 100 poin
        $currentTotal = $quiz->soal->sum('bobot_nilai');
        $bobotBaru = (int) $request->bobot_nilai;
        if ($currentTotal + $bobotBaru > 100) {
            $sisa = max(0, 100 - $currentTotal);

            return back()->withInput()->with('error', "Total bobot soal melebihi batas maksimal 100 poin! Total bobot saat ini {$currentTotal} poin (sisa kuota: {$sisa} poin).");
        }

        // Anti-duplikasi pertanyaan pada ujian yang sama
        $pertanyaanTrim = trim($request->pertanyaan);
        $duplicateSoal = SoalQuiz::where('id_quiz', $quiz->id_quiz)
            ->whereRaw('LOWER(TRIM(pertanyaan)) = ?', [mb_strtolower($pertanyaanTrim)])
            ->exists();
        if ($duplicateSoal) {
            return back()->withInput()->with('error', 'Pertanyaan soal yang serupa sudah ada di ujian ini. Silakan buat pertanyaan yang berbeda.');
        }

        $gambarPath = null;
        if ($request->hasFile('gambar')) {
            $gambarPath = $request->file('gambar')->store('soal_ujian', 'public');
        }

        SoalQuiz::create([
            'id_quiz' => $quiz->id_quiz,
            'pertanyaan' => trim($request->pertanyaan),
            'gambar' => $gambarPath,
            'opsi_a' => trim($request->opsi_a),
            'opsi_b' => trim($request->opsi_b),
            'opsi_c' => trim($request->opsi_c),
            'opsi_d' => trim($request->opsi_d),
            'kunci_jawaban' => strtoupper($request->kunci_jawaban),
            'bobot_nilai' => $request->bobot_nilai,
            'tingkat_kesulitan' => $this->normalisasiKesulitan($request->input('tingkat_kesulitan'), $quiz->tingkat_level ?? 'sedang'),
        ]);

        return redirect()->route('guru.ujian.show', $quiz->id_quiz)
            ->with('success', 'Soal ujian baru berhasil ditambahkan.');
    }

    /**
     * Memperbarui soal ujian
     */
    public function updateSoal(SoalUjianRequest $request, $idQuiz, $idSoal)
    {
        $this->ownedQuiz($idQuiz);
        $soal = SoalQuiz::where('id_quiz', $idQuiz)->findOrFail($idSoal);

        // Limit total bobot soal maximal 100 poin
        $currentTotalLain = SoalQuiz::where('id_quiz', $idQuiz)
            ->where('id_soal', '!=', $idSoal)
            ->sum('bobot_nilai');
        $bobotBaru = (int) $request->bobot_nilai;
        if ($currentTotalLain + $bobotBaru > 100) {
            $sisa = max(0, 100 - $currentTotalLain);

            return back()->withInput()->with('error', "Total bobot soal melebihi batas maksimal 100 poin! Total bobot soal lain {$currentTotalLain} poin (sisa kuota: {$sisa} poin).");
        }

        // Anti-duplikasi pertanyaan pada ujian yang sama
        $pertanyaanTrim = trim($request->pertanyaan);
        $duplicateSoal = SoalQuiz::where('id_quiz', $idQuiz)
            ->where('id_soal', '!=', $idSoal)
            ->whereRaw('LOWER(TRIM(pertanyaan)) = ?', [mb_strtolower($pertanyaanTrim)])
            ->exists();
        if ($duplicateSoal) {
            return back()->withInput()->with('error', 'Pertanyaan soal yang serupa sudah ada di ujian ini.');
        }

        $data = [
            'pertanyaan' => trim($request->pertanyaan),
            'opsi_a' => trim($request->opsi_a),
            'opsi_b' => trim($request->opsi_b),
            'opsi_c' => trim($request->opsi_c),
            'opsi_d' => trim($request->opsi_d),
            'kunci_jawaban' => strtoupper($request->kunci_jawaban),
            'bobot_nilai' => $request->bobot_nilai,
            'tingkat_kesulitan' => $this->normalisasiKesulitan($request->input('tingkat_kesulitan'), $soal->tingkat_kesulitan ?? 'sedang'),
        ];

        // Jika minta hapus gambar lama
        if ($request->boolean('hapus_gambar') && $soal->gambar) {
            if (Storage::disk('public')->exists($soal->gambar)) {
                Storage::disk('public')->delete($soal->gambar);
            }
            $data['gambar'] = null;
        }

        // Jika upload gambar baru
        if ($request->hasFile('gambar')) {
            if ($soal->gambar && Storage::disk('public')->exists($soal->gambar)) {
                Storage::disk('public')->delete($soal->gambar);
            }
            $data['gambar'] = $request->file('gambar')->store('soal_ujian', 'public');
        }

        $soal->update($data);

        return redirect()->route('guru.ujian.show', $idQuiz)
            ->with('success', 'Soal ujian berhasil diperbarui.');
    }

    /**
     * Menghapus satu soal ujian
     */
    public function destroySoal($idQuiz, $idSoal)
    {
        $this->ownedQuiz($idQuiz);
        $soal = SoalQuiz::where('id_quiz', $idQuiz)->findOrFail($idSoal);

        if ($soal->gambar && Storage::disk('public')->exists($soal->gambar)) {
            Storage::disk('public')->delete($soal->gambar);
        }

        $soal->delete();

        return redirect()->route('guru.ujian.show', $idQuiz)
            ->with('success', 'Soal ujian berhasil dihapus.');
    }
}
