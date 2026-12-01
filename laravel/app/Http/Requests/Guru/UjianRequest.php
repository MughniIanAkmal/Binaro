<?php

namespace App\Http\Requests\Guru;

use App\Models\Quiz;
use Carbon\Carbon;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

/**
 * Aturan validasi dasar data ujian online, dipakai bersama
 * oleh StoreUjianRequest dan UpdateUjianRequest.
 */
abstract class UjianRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'judul_quiz' => [
                'required',
                'string',
                'min:3',
                'max:100',
                'regex:/^[a-zA-Z\s]+$/u',
            ],
            'id_mapel' => 'required|exists:mata_pelajaran,id_mapel',
            'tingkat_level' => 'required|in:mudah,sedang,susah',
            'durasi_menit' => 'required|integer|min:5|max:300',
            'tanggal_mulai' => 'nullable|date|required_with:jam_mulai,tanggal_selesai,jam_selesai',
            'jam_mulai' => 'nullable|date_format:H:i|required_with:tanggal_mulai,tanggal_selesai,jam_selesai',
            'tanggal_selesai' => 'nullable|date|required_with:tanggal_mulai,jam_mulai,jam_selesai',
            'jam_selesai' => 'nullable|date_format:H:i|required_with:tanggal_mulai,jam_mulai,tanggal_selesai',
            'target_tipe' => 'required|in:semua,pilihan',
            'target_siswa' => 'nullable|array',
            'target_siswa.*' => 'exists:siswa,id_siswa',
            'deskripsi' => 'nullable|string|max:1000',
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            $mulai = $this->parseJadwal($this->input('tanggal_mulai'), $this->input('jam_mulai'));
            $selesai = $this->parseJadwal($this->input('tanggal_selesai'), $this->input('jam_selesai'));

            if (! $mulai && ! $selesai) {
                return;
            }

            $existingQuiz = $this->route('id') ? Quiz::find($this->route('id')) : null;
            $sekarang = now()->startOfMinute();

            if ($mulai) {
                $mulaiSamaDenganSebelumnya = $existingQuiz?->waktu_mulai !== null
                    && $existingQuiz->waktu_mulai->format('Y-m-d H:i') === $mulai->format('Y-m-d H:i');

                if (! $mulaiSamaDenganSebelumnya) {
                    if ($mulai->toDateString() < $sekarang->toDateString()) {
                        $validator->errors()->add(
                            'tanggal_mulai',
                            'Tanggal ujian dibuka tidak boleh memilih tanggal lampau.'
                        );
                    } elseif ($mulai->lt($sekarang)) {
                        $validator->errors()->add(
                            'jam_mulai',
                            'Jam ujian dibuka pada hari ini tidak boleh lebih awal dari waktu sekarang.'
                        );
                    }
                }
            }

            if ($selesai) {
                $selesaiSamaDenganSebelumnya = $existingQuiz?->waktu_selesai !== null
                    && $existingQuiz->waktu_selesai->format('Y-m-d H:i') === $selesai->format('Y-m-d H:i');

                if (! $selesaiSamaDenganSebelumnya) {
                    if ($selesai->toDateString() < $sekarang->toDateString()) {
                        $validator->errors()->add(
                            'tanggal_selesai',
                            'Tanggal ujian ditutup tidak boleh memilih tanggal lampau.'
                        );
                    } elseif ($selesai->lt($sekarang)) {
                        $validator->errors()->add(
                            'jam_selesai',
                            'Jam ujian ditutup tidak boleh lebih awal dari waktu sekarang.'
                        );
                    }
                }
            }

            if ($mulai && $selesai) {
                if ($selesai->toDateString() < $mulai->toDateString()) {
                    $validator->errors()->add(
                        'tanggal_selesai',
                        'Tanggal ujian ditutup tidak boleh lebih awal (mundur) dari tanggal dibuka.'
                    );
                } elseif ($selesai->lte($mulai)) {
                    $validator->errors()->add(
                        'jam_selesai',
                        'Jam ujian ditutup harus lebih akhir (tidak boleh mundur) dari jam dibuka.'
                    );
                }
            }
        });

        $validator->after(function (Validator $validator): void {
            $soals = $this->input('soal', []);
            if (! is_array($soals)) {
                return;
            }

            foreach ($soals as $index => $item) {
                if (! is_array($item)) {
                    continue;
                }

                if (empty($item['pertanyaan'])) {
                    continue;
                }

                $tipe = $item['tipe_soal'] ?? 'pilihan_ganda';
                if ($tipe === 'pilihan_ganda') {
                    foreach (['opsi_a', 'opsi_b', 'opsi_c', 'opsi_d', 'kunci_jawaban'] as $field) {
                        if (empty($item[$field])) {
                            $validator->errors()->add("soal.{$index}.{$field}", 'Pilihan ganda harus memiliki empat opsi dan satu kunci jawaban.');
                        }
                    }
                } elseif ($tipe === 'essay') {
                    foreach (['opsi_a', 'opsi_b', 'opsi_c', 'opsi_d', 'kunci_jawaban'] as $field) {
                        if (! empty($item[$field])) {
                            $validator->errors()->add("soal.{$index}.{$field}", 'Soal essay tidak boleh memiliki opsi atau kunci pilihan ganda.');
                        }
                    }
                }
            }

        });
    }

    public function waktuMulaiCarbon(): ?Carbon
    {
        return $this->parseJadwal($this->input('tanggal_mulai'), $this->input('jam_mulai'));
    }

    public function waktuSelesaiCarbon(): ?Carbon
    {
        return $this->parseJadwal($this->input('tanggal_selesai'), $this->input('jam_selesai'));
    }

    private function parseJadwal(?string $tanggal, ?string $jam): ?Carbon
    {
        if (! $tanggal || ! $jam) {
            return null;
        }

        try {
            return Carbon::createFromFormat('Y-m-d H:i', trim($tanggal).' '.trim($jam));
        } catch (\Throwable) {
            return null;
        }
    }

    public function messages(): array
    {
        return [
            'judul_quiz.required' => 'Judul ujian wajib diisi.',
            'judul_quiz.min' => 'Judul ujian minimal 3 karakter.',
            'judul_quiz.max' => 'Judul ujian maksimal 100 karakter.',
            'judul_quiz.regex' => 'Judul ujian hanya boleh berisi huruf dan spasi (tidak boleh mengandung angka maupun simbol).',
            'id_mapel.required' => 'Mata pelajaran wajib dipilih.',
            'tingkat_level.required' => 'Tingkatan level ujian wajib dipilih.',
            'durasi_menit.required' => 'Durasi ujian wajib diisi.',
            'tanggal_mulai.required_with' => 'Tanggal ujian dibuka wajib dilengkapi bersama rentang jadwal.',
            'jam_mulai.required_with' => 'Jam ujian dibuka wajib dilengkapi bersama rentang jadwal.',
            'jam_mulai.date_format' => 'Format jam ujian dibuka tidak valid (JJ:MM).',
            'tanggal_selesai.required_with' => 'Tanggal ujian ditutup wajib dilengkapi bersama rentang jadwal.',
            'jam_selesai.required_with' => 'Jam ujian ditutup wajib dilengkapi bersama rentang jadwal.',
            'jam_selesai.date_format' => 'Format jam ujian ditutup tidak valid (JJ:MM).',
            'target_tipe.required' => 'Pilih sasaran peserta ujian (Semua Siswa atau Siswa Tertentu).',
            'deskripsi.max' => 'Deskripsi ujian maksimal 1000 karakter.',
        ];
    }
}
