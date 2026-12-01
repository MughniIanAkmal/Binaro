<?php

namespace App\Http\Requests\Guru;

class StoreMateriRequest extends MateriRequest
{
    public function rules(): array
    {
        return [
            // Validasi soal untuk metode kuis manual
            'id_sub_bab' => 'required|exists:sub_bab,id_sub_bab',
            'judul_materi' => [
                'required',
                'string',
                'min:3',
                'max:100',
                'regex:/^[a-zA-Z0-9\s]+$/u',
            ],
            'tipe_materi' => 'required|in:video,dokumen,kuis',
            'metode_kuis' => 'nullable|in:manual,import',
            // Komposer soal manual: input selalu hadir di DOM (meski tersembunyi
            // pada mode import), jadi aturan dibuat nullable. Requiredness untuk
            // metode manual ditangani controller via validasiSoalManualKuis().
            'jumlah_soal' => 'nullable|integer|min:1|max:50',
            'total_poin' => 'nullable|integer|min:1|max:100',
            'soal' => 'nullable|array|min:1|max:50',
            'soal.*.tipe_soal' => 'nullable|in:pilihan_ganda,essay',
            'soal.*.pertanyaan' => 'nullable|string|max:1000',
            'soal.*.bobot_nilai' => 'nullable|integer|min:1|max:100',
            'soal.*.opsi_a' => 'nullable|string|max:255',
            'soal.*.opsi_b' => 'nullable|string|max:255',
            'soal.*.opsi_c' => 'nullable|string|max:255',
            'soal.*.opsi_d' => 'nullable|string|max:255',
            'soal.*.kunci_jawaban' => 'nullable|in:A,B,C,D',
            'soal.*.gambar' => 'nullable|image|mimes:jpeg,png,jpg,webp,gif|max:2048',
            'soal.*.hapus_gambar' => 'nullable|boolean',
            'url_video' => $this->aturanUrlVideo(),
            'file_pdf' => 'nullable|required_if:tipe_materi,dokumen|file|mimes:pdf|max:10240',
            'file_excel' => array_merge($this->aturanFileExcel(), [
                function (string $attribute, mixed $value, \Closure $fail) {
                    if ($this->input('tipe_materi') === 'kuis'
                        && $this->input('metode_kuis') === 'import'
                        && ! $value) {
                        $fail('Pilih file Excel atau CSV untuk mengimpor soal.');
                    }
                },
            ]),
            'isi_materi' => 'nullable|string',
        ];
    }

    public function messages(): array
    {
        return parent::messages() + [
            'file_pdf.required_if' => 'File dokumen PDF wajib diunggah jika memilih tipe Dokumen.',
        ];
    }
}
