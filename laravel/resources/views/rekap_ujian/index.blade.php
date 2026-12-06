@extends(session('user_type') === 'guru' ? 'layouts.guru' : 'layouts.app')

@php
    $isQuiz = !empty($selectedQuiz?->id_sub_bab);
    $isUjian = empty($selectedQuiz?->id_sub_bab);
@endphp

@section('page_title', 'Rekap Nilai')

@section('page_subtitle')
    @if($selectedQuiz)
        {{ $selectedQuiz->judul_quiz }} · {{ $selectedQuiz->mataPelajaran?->nama_mapel ?? ($selectedQuiz->subBab?->bab?->mataPelajaran?->nama_mapel ?? '-') }} · Durasi {{ $selectedQuiz->durasi_menit ?? ($selectedQuiz->durasi ?? '60') }} menit
    @else
        Pilih kuis atau ujian untuk melihat rekap nilai dan statistik siswa.
    @endif
@endsection

@section('header_actions')
    <form method="GET" action="{{ route('rekap_nilai.index') }}" class="flex items-center gap-2 print:hidden">
        <select name="quiz_id" onchange="this.form.submit()"
            class="px-4 h-10 bg-white border border-line rounded-xl text-[12px] font-bold text-slate-700 focus:outline-none focus:border-primary">
            <option value="">-- Pilih Rekap Nilai --</option>
            @foreach($quizzes as $q)
            @php
                $tipeLabel = !empty($q->id_sub_bab) ? 'Kuis' : 'Ujian';
                $mapelLabel = $q->mataPelajaran?->nama_mapel ?? ($q->subBab?->bab?->mataPelajaran?->nama_mapel ?? '-');
            @endphp
            <option value="{{ $q->id_quiz }}" {{ $selectedQuizId == $q->id_quiz ? 'selected' : '' }}>
                [{{ $tipeLabel }}] {{ $q->judul_quiz }} ({{ $mapelLabel }})
            </option>
            @endforeach
        </select>
    </form>

    @if($selectedQuizId && $hasils->isNotEmpty())
        <button type="button" onclick="window.print()"
            class="inline-flex items-center gap-2 px-4 h-10 rounded-xl text-[12px] font-bold text-slate-700 bg-white border border-line hover:bg-slate-50 transition print:hidden">
            <i class="fas fa-print text-[11px]"></i> {{ $isQuiz ? 'Cetak Daftar Nilai' : 'Cetak Rekap' }}
        </button>
        <a href="{{ route('guru.quiz.export', $selectedQuizId) }}"
            class="inline-flex items-center gap-2 px-4 h-10 rounded-xl text-[12px] font-bold text-emerald-700 bg-emerald-50 border border-emerald-200 hover:bg-emerald-100 transition print:hidden">
            <i class="fas fa-file-excel text-[11px]"></i> Unduh Excel
        </a>
        @if($isUjian)
        <form method="POST" action="{{ route('rekap_ujian.kirim_semua', $selectedQuizId) }}" class="inline print:hidden" onsubmit="return confirm('Kirimkan nilai ujian ini ke seluruh siswa?')">
            @csrf
            <button type="submit"
                class="inline-flex items-center gap-2 px-4 h-10 rounded-xl text-[12px] font-bold text-white shadow-sm hover:opacity-90 transition bg-primary"
                >
                <i class="fas fa-paper-plane text-[11px]"></i> Kirim Nilai
            </button>
        </form>
        @endif
    @endif
@endsection

@section('content')
<div class="space-y-5">
    {{-- ===== PRINT LETTERHEAD (KOP RESMI SDN KALITAPEN 01) ===== --}}
    @if($selectedQuiz)
    <div class="hidden print:block mb-6 border-b-2 border-slate-900 pb-3">
        <div class="text-center space-y-0.5">
            <h2 class="text-base font-black uppercase tracking-wider text-slate-900">{{ config('binaro.kabupaten_kop') }}</h2>
            <h3 class="text-sm font-bold uppercase text-slate-800">DINAS PENDIDIKAN - {{ strtoupper(config('binaro.nama_sekolah')) }}</h3>
            <p class="text-[10px] text-slate-600">{{ config('binaro.alamat_kop') }}</p>
        </div>
        <div class="mt-4 pt-2 border-t border-slate-300 flex items-center justify-between text-xs font-semibold text-slate-800">
            <div>
                <div><strong>Daftar Nilai:</strong> {{ $selectedQuiz->judul_quiz }}</div>
                <div><strong>Kategori:</strong> {{ $isQuiz ? 'Kuis Materi Pembelajaran' : 'Ujian Online CBT' }}</div>
                <div><strong>Durasi Waktu Ujian:</strong> {{ $selectedQuiz->durasi_menit ?? ($selectedQuiz->durasi ?? 60) }} Menit</div>
            </div>
            <div class="text-right">
                <div><strong>Mata Pelajaran:</strong> {{ $selectedQuiz->mataPelajaran?->nama_mapel ?? ($selectedQuiz->subBab?->bab?->mataPelajaran?->nama_mapel ?? '-') }}</div>
                <div><strong>Waktu Cetak:</strong> {{ now()->format('d/m/Y H:i') }} WIB</div>
            </div>
        </div>
    </div>
    @endif

    {{-- ===== PAGE HEADER ===== --}}
    {{-- ===== NO QUIZ SELECTED EMPTY STATE ===== --}}
    @if(!$selectedQuizId)
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-16 flex flex-col items-center justify-center text-center gap-4 print:hidden">
        <div class="w-16 h-16 rounded-2xl bg-primary/10 flex items-center justify-center">
            <i class="fas fa-clipboard-list text-2xl text-primary/60"></i>
        </div>
        <div>
            <h3 class="font-bold text-slate-700 text-sm mb-1">Belum Ada Kuis atau Ujian Dipilih</h3>
            <p class="text-xs text-slate-400 max-w-xs">Silakan pilih kuis atau ujian dari dropdown di atas untuk melihat rekap nilai dan statistik siswa.</p>
        </div>
    </div>

    @else

    {{-- ===== KPI STAT CARDS (MURNI DARI DATABASE) ===== --}}
    @php
        $totalSiswa    = $hasils->count();
        $rataRata      = $totalSiswa ? round($hasils->avg('nilai_akhir'), 1) : 0;
        $kkm           = (float) config('binaro.kkm');
        $lulus         = $hasils->where('nilai_akhir', '>=', $kkm)->count();
        $remedial      = $hasils->where('nilai_akhir', '<', $kkm)->count();
        $tertinggi     = $totalSiswa ? round($hasils->max('nilai_akhir'), 1) : 0;
        $terendah      = $totalSiswa ? round($hasils->min('nilai_akhir'), 1) : 0;
        $pctLulus      = $totalSiswa ? round(($lulus / $totalSiswa) * 100) : 0;
        $keaktifanList = $hasils->whereNotNull('nilai_keaktifan');
        $rataKeaktifan = $keaktifanList->count() ? round($keaktifanList->avg('nilai_keaktifan')) : null;
        $waktuList     = $hasils->whereNotNull('waktu_menit');
        $rataWaktu     = $waktuList->count() ? round($waktuList->avg('waktu_menit')) : ($selectedQuiz->durasi_menit ?? 60);
    @endphp

    <div class="grid grid-cols-2 md:grid-cols-3 xl:grid-cols-6 gap-3.5 print:hidden">
        {{-- Rata-rata Nilai --}}
        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-4 flex flex-col justify-between h-full col-span-1 hover:shadow-md transition">
            <div>
                <div class="flex items-start justify-between gap-1 mb-2">
                    <span class="text-[10px] sm:text-[11px] text-slate-500 font-bold uppercase tracking-wider leading-tight">Rata-rata Nilai</span>
                    <div class="w-7 h-7 rounded-lg bg-sky-100 flex items-center justify-center shrink-0">
                        <i class="fas fa-chart-line text-sky-600 text-xs"></i>
                    </div>
                </div>
                <div class="text-2xl font-black text-primary tracking-tight leading-none">{{ $rataRata }}</div>
            </div>
            <div class="text-[10px] text-slate-400 mt-2 font-medium">Dari {{ $totalSiswa }} peserta</div>
        </div>

        {{-- Durasi Waktu Pengerjaan --}}
        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-4 flex flex-col justify-between h-full col-span-1 hover:shadow-md transition">
            <div>
                <div class="flex items-start justify-between gap-1 mb-2">
                    <span class="text-[10px] sm:text-[11px] text-slate-500 font-bold uppercase tracking-wider leading-tight">Durasi Pengerjaan</span>
                    <div class="w-7 h-7 rounded-lg bg-blue-100 flex items-center justify-center shrink-0">
                        <i class="fas fa-stopwatch text-blue-600 text-xs"></i>
                    </div>
                </div>
                <div class="text-2xl font-black text-blue-600 tracking-tight leading-none">{{ $rataWaktu }} <span class="text-xs font-bold text-slate-400">mnt</span></div>
            </div>
            <div class="text-[10px] text-slate-400 mt-2 font-medium">Alokasi: {{ $selectedQuiz->durasi_menit ?? ($selectedQuiz->durasi ?? 60) }} mnt</div>
        </div>

        {{-- Rata-rata Keaktifan --}}
        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-4 flex flex-col justify-between h-full col-span-1 hover:shadow-md transition">
            <div>
                <div class="flex items-start justify-between gap-1 mb-2">
                    <span class="text-[10px] sm:text-[11px] text-slate-500 font-bold uppercase tracking-wider leading-tight">Rata Keaktifan</span>
                    <div class="w-7 h-7 rounded-lg bg-amber-100 flex items-center justify-center shrink-0">
                        <i class="fas fa-star text-amber-500 text-xs"></i>
                    </div>
                </div>
                @if($rataKeaktifan)
                <div class="text-2xl font-black text-amber-500 tracking-tight leading-none">{{ $rataKeaktifan }}</div>
                @else
                <div class="text-2xl font-black text-amber-500 tracking-tight leading-none">–</div>
                @endif
            </div>
            <div class="text-[10px] text-slate-400 mt-2 font-medium">
                {{ $rataKeaktifan ? 'Poin rata-rata' : 'Belum ada data' }}
            </div>
        </div>

        {{-- Tingkat Kelulusan / Ketuntasan --}}
        <div class="bg-white rounded-2xl border border-emerald-200 shadow-sm p-4 flex flex-col justify-between h-full col-span-1 hover:shadow-md transition">
            <div>
                <div class="flex items-start justify-between gap-1 mb-2">
                    <span class="text-[10px] sm:text-[11px] text-slate-500 font-bold uppercase tracking-wider leading-tight">{{ $isQuiz ? 'Ketuntasan' : 'Kelulusan' }}</span>
                    <div class="w-7 h-7 rounded-lg bg-emerald-100 flex items-center justify-center shrink-0">
                        <i class="fas fa-medal text-emerald-600 text-xs"></i>
                    </div>
                </div>
                <div class="text-2xl font-black text-emerald-600 tracking-tight leading-none">{{ $pctLulus }}%</div>
            </div>
            <div class="text-[10px] text-slate-400 mt-2 font-medium">
                @if($isQuiz)
                    {{ $lulus }} tuntas · {{ $remedial }} blm
                @else
                    {{ $lulus }} lulus · {{ $remedial }} rem
                @endif
            </div>
        </div>

        {{-- Nilai Tertinggi --}}
        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-4 flex flex-col justify-between h-full col-span-1 hover:shadow-md transition">
            <div>
                <div class="flex items-start justify-between gap-1 mb-2">
                    <span class="text-[10px] sm:text-[11px] text-slate-500 font-bold uppercase tracking-wider leading-tight">Nilai Tertinggi</span>
                    <div class="w-7 h-7 rounded-lg bg-violet-100 flex items-center justify-center shrink-0">
                        <i class="fas fa-trophy text-violet-500 text-xs"></i>
                    </div>
                </div>
                <div class="text-2xl font-black text-violet-600 tracking-tight leading-none">{{ number_format($tertinggi, 0) }}</div>
            </div>
            <div class="text-[10px] text-slate-400 mt-2 font-medium">Skor maksimum</div>
        </div>

        {{-- Nilai Terendah --}}
        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-4 flex flex-col justify-between h-full col-span-1 hover:shadow-md transition">
            <div>
                <div class="flex items-start justify-between gap-1 mb-2">
                    <span class="text-[10px] sm:text-[11px] text-slate-500 font-bold uppercase tracking-wider leading-tight">Nilai Terendah</span>
                    <div class="w-7 h-7 rounded-lg bg-rose-100 flex items-center justify-center shrink-0">
                        <i class="fas fa-arrow-trend-down text-rose-500 text-xs"></i>
                    </div>
                </div>
                <div class="text-2xl font-black text-rose-500 tracking-tight leading-none">{{ number_format($terendah, 0) }}</div>
            </div>
            <div class="text-[10px] text-slate-400 mt-2 font-medium">Skor minimum</div>
        </div>
    </div>

    @include('rekap_ujian._tabel')

    {{-- ===== PRINT SIGNATURE BLOCK (HANYA MUNCUL SAAT CETAK) ===== --}}
    @if($selectedQuiz)
    <div class="hidden print:flex justify-between items-end mt-12 pt-8 text-xs text-slate-800">
        <div class="text-center">
            <p>Mengetahui,</p>
            <p class="font-bold">Kepala Sekolah {{ config('binaro.nama_sekolah') }}</p>
            <div class="h-20"></div>
            <p class="font-bold underline">{{ config("binaro.kepala_sekolah") }}</p>
            <p class="text-[10px] text-slate-500">NIP. {{ config('binaro.kepala_sekolah_nip') }}</p>
        </div>
        <div class="text-center">
            <p>{{ config('binaro.kota') }}, {{ now()->translatedFormat('d F Y') }}</p>
            <p class="font-bold">Guru Pengampu</p>
            <div class="h-20"></div>
            <p class="font-bold underline">{{ session('user_name', 'Guru Mata Pelajaran') }}</p>
            <p class="text-[10px] text-slate-500">NIP. -</p>
        </div>
    </div>
    @endif

    {{-- ===== REMEDIAL BANNER (KHUSUS UJIAN) ===== --}}
    @if($isUjian && $remedial > 0)
    <div class="bg-gradient-to-r from-rose-500 to-rose-600 rounded-2xl shadow-md p-5 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 print:hidden">
        <div class="flex items-start gap-4">
            <div class="w-10 h-10 rounded-xl bg-white/20 flex items-center justify-center shrink-0">
                <i class="fas fa-calendar-plus text-white text-base"></i>
            </div>
            <div>
                <h3 class="text-white font-bold text-sm">Jadwalkan Remedial Otomatis untuk {{ $remedial }} Siswa</h3>
                <p class="text-white/80 text-[11px] mt-0.5">
                    Ada {{ $remedial }} siswa yang belum mencapai KKM ({{ config('binaro.kkm') }}). Anda dapat menerbitkan jadwal remedial dan notifikasi otomatis ke siswa bersangkutan.
                </p>
            </div>
        </div>
        <form method="POST" action="{{ route('rekap_ujian.jadwalkan_remedial', $selectedQuizId) }}" onsubmit="return confirm('Jadwalkan sesi remedial untuk {{ $remedial }} siswa dan kirim notifikasi ke akun mereka?')">
            @csrf
            <button type="submit"
                class="shrink-0 inline-flex items-center gap-2 px-5 py-2.5 bg-white text-rose-600 font-bold text-xs rounded-xl shadow hover:shadow-md transition">
                <i class="fas fa-calendar-check"></i>
                Jadwalkan Remedial
            </button>
        </form>
    </div>
    @endif

    @endif {{-- end $selectedQuizId --}}

    {{-- ===== PRINT CSS STYLES ===== --}}
    @include('rekap_ujian._styles')


</div>

@include('rekap_ujian._skrip')


{{-- ===== MODALS + JAVASCRIPT ===== --}}
@include('rekap_ujian.modals')

@endsection
