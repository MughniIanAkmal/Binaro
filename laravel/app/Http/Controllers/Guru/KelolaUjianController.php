<?php

namespace App\Http\Controllers\Guru;

use App\Http\Requests\Guru\StoreUjianRequest;
use App\Http\Requests\Guru\UpdateUjianRequest;
use App\Models\Quiz;
use App\Models\SoalQuiz;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

class KelolaUjianController extends DasarUjianGuruController
{
    /**
     * Menyimpan ujian online baru
     */
    public function store(StoreUjianRequest $request)
    {
        $guru = $this->authenticatedGuru();

        if (! $this->mapelAmpuanIds()->contains((int) $request->id_mapel)) {
            return back()->withInput()->withErrors([
                'id_mapel' => 'Mata pelajaran yang dipilih bukan mata pelajaran yang Anda ampu.',
            ]);
        }

        // Revisi 4: target siswa wajib dari kelas yang diampu (kalau admin sudah mengatur).
        $kelasAmpuan = $this->kelasAmpuan();
        $targetSiswa = $this->saringTargetSiswa($request->target_siswa ?? []);
        if ($kelasAmpuan->isNotEmpty() && $request->target_tipe === 'pilihan' && empty($targetSiswa)) {
            return back()->withInput()->withErrors([
                'target_siswa' => 'Pilih minimal satu siswa dari kelas Anda ('.$kelasAmpuan->pluck('nama_kelas')->join(', ').'). Siswa dari kelas lain tidak bisa dipilih.',
            ]);
        }
        if ($request->target_tipe === 'pilihan' && empty($request->target_siswa)) {
            return back()->withInput()->withErrors([
                'target_siswa' => 'Harap pilih minimal satu siswa jika memilih target siswa tertentu.',
            ]);
        }

        $judulQuiz = trim($request->judul_quiz);
        $deskripsi = trim((string) $request->deskripsi);

        $pesanDuplikat = $this->pesanDuplikasiQuiz($judulQuiz, $deskripsi);
        if ($pesanDuplikat !== null) {
            return back()->withInput()->withErrors(['judul_quiz' => $pesanDuplikat]);
        }

        // Validasi total bobot soal maximal 100 poin
        if ($request->has('soal') && is_array($request->soal)) {
            $totalBobot = 0;
            foreach ($request->soal as $item) {
                if (! empty($item['pertanyaan'])) {
                    $totalBobot += isset($item['bobot_nilai']) && is_numeric($item['bobot_nilai']) ? (int) $item['bobot_nilai'] : 10;
                }
            }
            if ($totalBobot > 100) {
                return back()->withInput()->withErrors([
                    'total_bobot' => "Total bobot soal ({$totalBobot} poin) melebihi batas maksimal 100 poin.",
                ])->with('error', "Total bobot soal ({$totalBobot} poin) melebihi batas maksimal 100 poin. Silakan sesuaikan bobot soal.");
            }
        }

        // Revisi 4: "Semua Siswa" untuk guru yang punya kelas ampu artinya semua
        // siswa di kelasnya saja — disimpan sebagai target 'pilihan' berisi
        // seluruh siswa kelas itu, supaya logika siswa (web & mobile) yang
        // membaca target_tipe/targetSiswa ikut terkunci ke kelas tersebut.
        $targetTipeSimpan = $request->target_tipe;
        if ($kelasAmpuan->isNotEmpty() && $request->target_tipe === 'semua') {
            $targetTipeSimpan = 'pilihan';
            $targetSiswa = $this->siswaUntukUjian()->pluck('id_siswa')->map(fn ($id) => (int) $id)->all();
        }

        DB::beginTransaction();
        try {
            $quiz = Quiz::create([
                'id_guru' => $guru->id_guru,
                'id_mapel' => $request->id_mapel,
                'judul_quiz' => $judulQuiz,
                'nama_quiz' => $judulQuiz,
                'tingkat_level' => $request->tingkat_level,
                'durasi_menit' => $request->durasi_menit,
                'waktu_mulai' => $request->waktuMulaiCarbon(),
                'waktu_selesai' => $request->waktuSelesaiCarbon(),
                'target_tipe' => $targetTipeSimpan,
                'deskripsi' => $request->deskripsi,
            ]);

            // Sync target siswa jika tipe pilihan
            if ($targetTipeSimpan === 'pilihan' && is_array($targetSiswa)) {
                $quiz->targetSiswa()->sync($targetSiswa);
            }

            // Simpan soal awal jika ada diinput langsung dari form create
            if ($request->has('soal') && is_array($request->soal)) {
                foreach ($request->soal as $index => $item) {
                    if (empty($item['pertanyaan'])) {
                        continue;
                    }
                    $tipeSoal = $item['tipe_soal'] ?? 'pilihan_ganda';
                    if ($tipeSoal === 'pilihan_ganda' && (
                        empty($item['opsi_a']) || empty($item['opsi_b']) || empty($item['opsi_c'])
                        || empty($item['opsi_d']) || empty($item['kunci_jawaban'])
                    )) {
                        continue;
                    }

                    $gambarPath = null;
                    if ($request->hasFile("soal.{$index}.gambar")) {
                        $gambarFile = $request->file("soal.{$index}.gambar");
                        $gambarPath = $gambarFile->store('soal_ujian', 'public');
                    }

                    SoalQuiz::create([
                        'id_quiz' => $quiz->id_quiz,
                        'pertanyaan' => trim($item['pertanyaan']),
                        'gambar' => $gambarPath,
                        'tipe_soal' => $tipeSoal,
                        'opsi_a' => $tipeSoal === 'pilihan_ganda' ? trim($item['opsi_a']) : null,
                        'opsi_b' => $tipeSoal === 'pilihan_ganda' ? trim($item['opsi_b']) : null,
                        'opsi_c' => $tipeSoal === 'pilihan_ganda' ? trim($item['opsi_c']) : null,
                        'opsi_d' => $tipeSoal === 'pilihan_ganda' ? trim($item['opsi_d']) : null,
                        'kunci_jawaban' => $tipeSoal === 'pilihan_ganda' ? strtoupper($item['kunci_jawaban']) : null,
                        'bobot_nilai' => isset($item['bobot_nilai']) && is_numeric($item['bobot_nilai']) ? (int) $item['bobot_nilai'] : 10,
                        'tingkat_kesulitan' => $this->normalisasiKesulitan($item['tingkat_kesulitan'] ?? null, $request->tingkat_level ?? 'sedang'),
                        'urutan' => $index + 1,
                    ]);
                }
                $soalTersimpan = $quiz->soal()->get();
                $quiz->update([
                    'jumlah_soal' => $soalTersimpan->count(),
                    'total_poin' => $soalTersimpan->isNotEmpty() ? $soalTersimpan->sum('bobot_nilai') : null,
                ]);
            }

            DB::commit();

            return redirect()->route('guru.ujian.index')
                ->with('success', 'Berhasil menambah ujian online.');
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Gagal menyimpan ujian online', ['exception' => $e]);

            return back()->withInput()->with('error', 'Terjadi kesalahan saat menyimpan ujian. Silakan periksa kembali data Anda dan coba lagi.');
        }
    }

    /**
     * Update ujian online
     */
    public function update(UpdateUjianRequest $request, $id)
    {
        $quiz = $this->ownedQuiz($id);
        if ($request->has('soal') && $quiz->hasilSiswa()->exists()) {
            return back()->withInput()->with('error', 'Susunan soal tidak dapat diubah setelah siswa mengumpulkan ujian.');
        }

        $mapelDiizinkan = $this->mapelAmpuanIds()->push((int) $quiz->id_mapel);
        if (! $mapelDiizinkan->contains((int) $request->id_mapel)) {
            return back()->withInput()->withErrors([
                'id_mapel' => 'Mata pelajaran yang dipilih bukan mata pelajaran yang Anda ampu.',
            ]);
        }

        // Revisi 4: target siswa wajib dari kelas yang diampu (kalau admin sudah mengatur).
        $kelasAmpuan = $this->kelasAmpuan();
        $targetSiswa = $this->saringTargetSiswa($request->target_siswa ?? []);
        if ($kelasAmpuan->isNotEmpty() && $request->target_tipe === 'pilihan' && empty($targetSiswa)) {
            return back()->withInput()->withErrors([
                'target_siswa' => 'Pilih minimal satu siswa dari kelas Anda ('.$kelasAmpuan->pluck('nama_kelas')->join(', ').'). Siswa dari kelas lain tidak bisa dipilih.',
            ]);
        }
        if ($request->target_tipe === 'pilihan' && empty($request->target_siswa)) {
            return back()->withInput()->withErrors([
                'target_siswa' => 'Harap pilih minimal satu siswa jika memilih target siswa tertentu.',
            ]);
        }

        // Revisi 4: "semua" untuk guru yang punya kelas ampu = semua siswa kelasnya saja.
        $targetTipeSimpan = $request->target_tipe;
        if ($kelasAmpuan->isNotEmpty() && $request->target_tipe === 'semua') {
            $targetTipeSimpan = 'pilihan';
            $targetSiswa = $this->siswaUntukUjian()->pluck('id_siswa')->map(fn ($id) => (int) $id)->all();
        }

        $judulQuiz = trim($request->judul_quiz);
        $deskripsi = trim((string) $request->deskripsi);

        $pesanDuplikat = $this->pesanDuplikasiQuiz($judulQuiz, $deskripsi, $quiz->id_quiz);
        if ($pesanDuplikat !== null) {
            return back()->withInput()->withErrors(['judul_quiz' => $pesanDuplikat]);
        }

        // Validasi total bobot jika ada soal yang dikirim dari form
        if ($request->has('soal') && is_array($request->soal)) {
            $totalBobot = 0;
            foreach ($request->soal as $item) {
                if (! empty($item['pertanyaan'])) {
                    $totalBobot += isset($item['bobot_nilai']) && is_numeric($item['bobot_nilai']) ? (int) $item['bobot_nilai'] : 10;
                }
            }
            if ($totalBobot > 100) {
                return back()->withInput()->withErrors([
                    'total_bobot' => "Total bobot soal ({$totalBobot} poin) melebihi batas maksimal 100 poin.",
                ])->with('error', "Total bobot soal ({$totalBobot} poin) melebihi batas maksimal 100 poin. Silakan sesuaikan bobot soal.");
            }
        }

        DB::beginTransaction();
        try {
            $quiz->update([
                'id_mapel' => $request->id_mapel,
                'judul_quiz' => $judulQuiz,
                'nama_quiz' => $judulQuiz,
                'tingkat_level' => $request->tingkat_level,
                'durasi_menit' => $request->durasi_menit,
                'waktu_mulai' => $request->waktuMulaiCarbon(),
                'waktu_selesai' => $request->waktuSelesaiCarbon(),
                'target_tipe' => $targetTipeSimpan,
                'deskripsi' => $request->deskripsi,
            ]);

            if ($targetTipeSimpan === 'pilihan') {
                $quiz->targetSiswa()->sync($targetSiswa ?? []);
            } else {
                $quiz->targetSiswa()->detach();
            }

            // Sync / update soal jika ada di form edit
            if ($request->has('soal') && is_array($request->soal)) {
                $existingSoalIds = $quiz->soal()->pluck('id_soal')->toArray();
                $keptSoalIds = [];

                foreach ($request->soal as $index => $item) {
                    if (empty($item['pertanyaan'])) {
                        continue;
                    }
                    $tipeSoal = $item['tipe_soal'] ?? 'pilihan_ganda';
                    if ($tipeSoal === 'pilihan_ganda' && (
                        empty($item['opsi_a']) || empty($item['opsi_b']) || empty($item['opsi_c'])
                        || empty($item['opsi_d']) || empty($item['kunci_jawaban'])
                    )) {
                        continue;
                    }

                    $idSoal = ! empty($item['id_soal']) ? (int) $item['id_soal'] : null;
                    $soal = $idSoal ? SoalQuiz::where('id_quiz', $quiz->id_quiz)->find($idSoal) : null;

                    $gambarPath = $soal ? $soal->gambar : null;

                    if ($request->hasFile("soal.{$index}.gambar")) {
                        if ($gambarPath && Storage::disk('public')->exists($gambarPath)) {
                            Storage::disk('public')->delete($gambarPath);
                        }
                        $gambarPath = $request->file("soal.{$index}.gambar")->store('soal_ujian', 'public');
                    } elseif (! empty($item['hapus_gambar']) && $gambarPath) {
                        if (Storage::disk('public')->exists($gambarPath)) {
                            Storage::disk('public')->delete($gambarPath);
                        }
                        $gambarPath = null;
                    }

                    $soalData = [
                        'pertanyaan' => trim($item['pertanyaan']),
                        'gambar' => $gambarPath,
                        'tipe_soal' => $tipeSoal,
                        'opsi_a' => $tipeSoal === 'pilihan_ganda' ? trim($item['opsi_a']) : null,
                        'opsi_b' => $tipeSoal === 'pilihan_ganda' ? trim($item['opsi_b']) : null,
                        'opsi_c' => $tipeSoal === 'pilihan_ganda' ? trim($item['opsi_c']) : null,
                        'opsi_d' => $tipeSoal === 'pilihan_ganda' ? trim($item['opsi_d']) : null,
                        'kunci_jawaban' => $tipeSoal === 'pilihan_ganda' ? strtoupper($item['kunci_jawaban']) : null,
                        'bobot_nilai' => isset($item['bobot_nilai']) && is_numeric($item['bobot_nilai']) ? (int) $item['bobot_nilai'] : 10,
                        'tingkat_kesulitan' => $this->normalisasiKesulitan($item['tingkat_kesulitan'] ?? null, $request->tingkat_level ?? 'sedang'),
                        'urutan' => $index + 1,
                    ];

                    if ($soal) {
                        $soal->update($soalData);
                        $keptSoalIds[] = $soal->id_soal;
                    } else {
                        $newSoal = SoalQuiz::create(array_merge($soalData, ['id_quiz' => $quiz->id_quiz]));
                        $keptSoalIds[] = $newSoal->id_soal;
                    }
                }

                // Hapus soal yang dihilangkan oleh guru dari daftar kartu
                $deletedSoalIds = array_diff($existingSoalIds, $keptSoalIds);
                if (! empty($deletedSoalIds)) {
                    $soalsToDelete = SoalQuiz::where('id_quiz', $quiz->id_quiz)->whereIn('id_soal', $deletedSoalIds)->get();
                    foreach ($soalsToDelete as $sDel) {
                        if ($sDel->gambar && Storage::disk('public')->exists($sDel->gambar)) {
                            Storage::disk('public')->delete($sDel->gambar);
                        }
                        $sDel->delete();
                    }
                }
                $soalTersimpan = $quiz->soal()->get();
                $quiz->update([
                    'jumlah_soal' => $soalTersimpan->count(),
                    'total_poin' => $soalTersimpan->isNotEmpty() ? $soalTersimpan->sum('bobot_nilai') : null,
                ]);
            }

            DB::commit();

            return redirect()->route('guru.ujian.show', $quiz->id_quiz)
                ->with('success', 'Data ujian online berhasil diperbarui.');
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Gagal memperbarui ujian online', ['exception' => $e]);

            return back()->withInput()->with('error', 'Gagal memperbarui ujian. Silakan periksa kembali data Anda dan coba lagi.');
        }
    }
}
