@extends('layouts.guru')

@section('page_title', 'Rekap Nilai Kuis')
@section('page_subtitle', 'Pantau hasil pengerjaan kuis siswa.')

@section('header_actions')
    <form method="GET" action="{{ route('guru.quiz.rekap') }}" class="flex items-center gap-2">
        <select name="quiz_id" onchange="this.form.submit()" class="px-4 h-10 bg-white border border-line rounded-xl text-[12px] font-bold text-slate-700 focus:outline-none focus:border-primary">
            <option value="">-- Pilih Kuis --</option>
            @foreach($quizzes as $q)
                <option value="{{ $q->id_quiz }}" {{ $selectedQuizId == $q->id_quiz ? 'selected' : '' }}>
                    {{ $q->judul_quiz }} ({{ $q->subBab?->bab?->mataPelajaran?->nama_mapel ?? '-' }})
                </option>
            @endforeach
        </select>
    </form>

    @if($selectedQuizId && $hasils->isNotEmpty())
        <a href="{{ route('guru.quiz.export', $selectedQuizId) }}"
           class="inline-flex items-center gap-2 px-4 h-10 rounded-xl text-[12px] font-bold text-emerald-700 bg-emerald-50 border border-emerald-200 hover:bg-emerald-100 transition">
            <i class="fas fa-file-export text-[11px]"></i> Export CSV
        </a>
        <form action="{{ route('rekap_ujian.kirim_semua', $selectedQuizId) }}" method="POST" onsubmit="return confirm('Tampilkan nilai ujian ini ke seluruh siswa?')">
            @csrf
            <button type="submit"
                    class="inline-flex items-center gap-2 px-4 h-10 rounded-xl text-[12px] font-bold text-white shadow-sm hover:opacity-90 transition bg-primary"
                    >
                <i class="fas fa-bullhorn text-[11px]"></i> Tampilkan Nilai
            </button>
        </form>
    @endif
@endsection

@section('content')
<div class="space-y-5">
    @if(!$selectedQuizId)
    <div class="bg-white rounded-xl shadow-sm border border-slate-200 p-8 text-center text-xs text-slate-400">
        Silakan pilih Kuis di atas untuk melihat daftar nilai siswa.
    </div>
    @else
    <!-- Table Nilai -->
    <div class="bg-white rounded-xl shadow-sm border border-slate-200 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse text-xs">
                <thead>
                    <tr class="bg-slate-50 border-b border-slate-200 text-slate-700 font-bold">
                        <th class="p-3.5 w-12 text-center">No</th>
                        <th class="p-3.5">NISN</th>
                        <th class="p-3.5">Nama Siswa</th>
                        <th class="p-3.5 text-center">Benar</th>
                        <th class="p-3.5 text-center">Salah</th>
                        <th class="p-3.5 text-center">Nilai Akhir</th>
                        <th class="p-3.5 text-right">Tanggal Submit</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($hasils as $idx => $row)
                    @php
                        $essayAnswers = $row->jawabanSoal->filter(fn ($answer) => $answer->soal?->tipe_soal === 'essay');
                        $essayBelumDinilai = $essayAnswers->contains(fn ($answer) => $answer->nilai_diperoleh === null);
                    @endphp
                    <tr class="hover:bg-slate-50/50 transition">
                        <td class="p-3.5 text-center font-bold text-slate-400">{{ $idx + 1 }}</td>
                        <td class="p-3.5 font-mono text-slate-600">{{ $row->siswa?->nisn ?? '-' }}</td>
                        <td class="p-3.5 font-semibold text-slate-900">{{ $row->siswa?->nama_siswa ?? '-' }}</td>
                        <td class="p-3.5 text-center text-emerald-600 font-bold">{{ $row->jumlah_benar }}</td>
                        <td class="p-3.5 text-center text-rose-600 font-bold">{{ $row->jumlah_salah }}</td>
                        <td class="p-3.5 text-center">
                            @if($essayBelumDinilai)
                                <span class="font-bold text-amber-700">Sementara {{ number_format($row->nilai_akhir, 2) }}</span>
                            @else
                                <span class="rounded-lg border px-2.5 py-1 font-black {{ $row->nilai_akhir >= 70 ? 'border-emerald-200 bg-emerald-50 text-emerald-700' : 'border-rose-200 bg-rose-50 text-rose-700' }}">
                                    {{ number_format($row->nilai_akhir, 0) }}
                                </span>
                            @endif
                        </td>
                        <td class="p-3.5 text-right text-slate-400 text-[11px]">
                            {{ $row->created_at?->format('d M Y H:i') ?? '-' }}
                        </td>
                    </tr>
                    @if($essayAnswers->isNotEmpty())
                    <tr class="bg-slate-50">
                        <td colspan="7" class="p-4">
                            <details>
                                <summary class="cursor-pointer text-[11px] font-bold text-primary">Lihat dan nilai essay ({{ $essayAnswers->count() }})</summary>
                                <div class="mt-3 space-y-3">
                                    @foreach($essayAnswers as $answer)
                                    <form method="POST" action="{{ route('guru.quiz.rekap.essay.nilai', $answer->id_jawaban) }}" class="rounded-lg border border-slate-200 bg-white p-3">
                                        @csrf
                                        <p class="text-[11px] font-bold">{{ $answer->soal?->pertanyaan }}</p>
                                        <p class="my-2 whitespace-pre-wrap text-xs">{{ $answer->jawaban ?: '(Tidak ada jawaban)' }}</p>
                                        <label class="text-[10px] font-semibold">Nilai (maks. {{ $answer->soal?->bobot_nilai ?: 10 }})
                                            <input type="number" name="nilai_diperoleh" min="0" max="{{ $answer->soal?->bobot_nilai ?: 10 }}" step="0.01" value="{{ $answer->nilai_diperoleh }}" required class="ml-1 w-24 rounded border border-slate-200 px-2 py-1">
                                        </label>
                                        <button type="submit" class="ml-2 rounded bg-primary px-3 py-1.5 text-[10px] font-bold text-white">Simpan Nilai</button>
                                    </form>
                                    @endforeach
                                </div>
                            </details>
                        </td>
                    </tr>
                    @endif
                    @empty
                    <tr>
                        <td colspan="7" class="p-8 text-center text-slate-400 italic">
                            Belum ada siswa yang mengerjakan kuis ini.
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
    @endif
</div>
@endsection
