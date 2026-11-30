@extends('layouts.guru')

@section('page_title', $quiz->judul_quiz)

@section('page_subtitle')
    {{ $quiz->mataPelajaran->nama_mapel ?? 'Semua Mapel' }} · Durasi: {{ $quiz->durasi_menit ?? 60 }} Menit · Dibuat oleh: {{ $quiz->guru->nama_guru ?? 'Guru' }}
@endsection

@section('header_actions')
    @if($quiz->tingkat_level === 'mudah')
        <span class="inline-flex items-center gap-2 px-4 h-10 rounded-xl text-[12px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200 whitespace-nowrap">Level Mudah</span>
    @elseif($quiz->tingkat_level === 'sedang')
        <span class="inline-flex items-center gap-2 px-4 h-10 rounded-xl text-[12px] font-bold bg-amber-50 text-amber-700 border border-amber-200 whitespace-nowrap">Level Sedang</span>
    @elseif($quiz->tingkat_level === 'susah')
        <span class="inline-flex items-center gap-2 px-4 h-10 rounded-xl text-[12px] font-bold bg-rose-50 text-rose-700 border border-rose-200 whitespace-nowrap">Level Susah (HOTS)</span>
    @endif
    <a href="{{ route('guru.ujian.edit', $quiz->id_quiz) }}"
       class="inline-flex items-center gap-2 px-4 h-10 rounded-xl text-[12px] font-bold text-amber-700 bg-amber-50 border border-amber-200 hover:bg-amber-100 transition">
        <i class="fas fa-pen-to-square text-[11px]"></i> Edit Ujian
    </a>
    <button onclick="openModal('modal-tambah-soal')"
            class="inline-flex items-center gap-2 px-4 h-10 rounded-xl text-[12px] font-bold text-white shadow-sm hover:opacity-90 transition bg-primary"
            >
        <i class="fas fa-plus text-[11px]"></i> Tambah Soal
    </button>
@endsection

@section('content')
<div class="space-y-5 pb-6">
    <!-- Info Banner Grid -->
    <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
        <div class="bg-white p-3.5 rounded-2xl border border-slate-200/80 shadow-sm">
            <div class="text-[10px] font-bold text-slate-400 uppercase">Jumlah Soal</div>
            <div class="text-lg font-bold text-slate-800 mt-0.5">{{ $quiz->soal->count() }} <span class="text-xs font-normal text-slate-500">Soal</span></div>
        </div>

        <div class="bg-white p-3.5 rounded-2xl border border-slate-200/80 shadow-sm">
            <div class="flex items-center justify-between">
                <div class="text-[10px] font-bold text-slate-400 uppercase">Total Bobot Nilai</div>
                @if($totalBobot >= 100)
                    <span class="px-1.5 py-0.5 rounded text-[10px] font-bold bg-emerald-100 text-emerald-800">Limit 100 Poin</span>
                @else
                    <span class="px-1.5 py-0.5 rounded text-[10px] font-bold bg-sky-100 text-sky-800">Sisa {{ 100 - $totalBobot }} Poin</span>
                @endif
            </div>
            <div class="text-lg font-bold {{ $totalBobot >= 100 ? 'text-emerald-700' : 'text-primary' }} mt-0.5">
                {{ $totalBobot }} <span class="text-xs font-semibold text-slate-400">/ 100 Poin</span>
            </div>
            <div class="w-full h-1.5 bg-slate-100 rounded-full mt-2 overflow-hidden">
                <div class="h-full {{ $totalBobot >= 100 ? 'bg-emerald-600' : 'bg-primary' }}" style="width: {{ min(100, $totalBobot) }}%"></div>
            </div>
        </div>

        <div class="bg-white p-3.5 rounded-2xl border border-slate-200/80 shadow-sm">
            <div class="text-[10px] font-bold text-slate-400 uppercase">Durasi & Waktu Per Soal</div>
            <div class="text-lg font-bold text-slate-800 mt-0.5">{{ $quiz->durasi_menit ?? 60 }} <span class="text-xs font-normal text-slate-500">Menit</span></div>
            @php
                $soalCount = $quiz->soal->count();
                $durasiMenit = $quiz->durasi_menit ?? 60;
                $detikPerSoal = $soalCount > 0 ? round(($durasiMenit * 60) / $soalCount) : 0;
                $menitPerSoal = floor($detikPerSoal / 60);
                $sisaDetik = $detikPerSoal % 60;
            @endphp
            <div class="text-[10px] font-semibold text-primary mt-0.5 flex items-center gap-1">
                <i class="fas fa-stopwatch text-[10px]"></i>
                @if($soalCount > 0)
                    <span>Rata-rata: {{ $menitPerSoal > 0 ? $menitPerSoal . 'm ' : '' }}{{ $sisaDetik > 0 ? $sisaDetik . 's' : '' }} / soal</span>
                @else
                    <span>(Belum ada butir soal)</span>
                @endif
            </div>
        </div>

        <div class="bg-white p-3.5 rounded-2xl border border-slate-200/80 shadow-sm">
            <div class="text-[10px] font-bold text-slate-400 uppercase">Sasaran Siswa</div>
            <div class="text-xs font-bold text-slate-800 mt-1.5 truncate">
                @if(($quiz->target_tipe ?? 'semua') === 'semua')
                    <span class="text-blue-600"><i class="fas fa-users mr-1"></i> Semua Siswa</span>
                @else
                    @php
                        $kelasQuiz = $quiz->targetSiswa->map(fn($s) => $s->kelas->paralel ?? $s->kelas->nama_kelas ?? null)->filter()->unique()->values();
                    @endphp
                    @if($kelasQuiz->count() === 1)
                        <span class="text-purple-600" title="{{ $quiz->targetSiswa->pluck('nama_siswa')->join(', ') }}"><i class="fas fa-users mr-1"></i> Siswa kelas {{ $kelasQuiz->first() }}</span>
                    @else
                        <span class="text-purple-600"><i class="fas fa-user-tag mr-1"></i> {{ $quiz->targetSiswa->count() }} Siswa Pilihan</span>
                    @endif
                @endif
            </div>
        </div>
    </div>

    @if($quiz->waktu_mulai || $quiz->waktu_selesai)
    @php $statusJadwal = $quiz->statusJadwal(); @endphp
    <div class="bg-white border border-slate-200/80 p-4 rounded-2xl text-xs flex flex-col sm:flex-row sm:items-center justify-between gap-3 shadow-xs">
        <div class="flex flex-wrap items-center gap-4">
            <div class="flex items-center gap-2">
                <span class="w-8 h-8 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center"><i class="fas fa-calendar-check"></i></span>
                <div>
                    <div class="text-[10px] font-bold text-slate-400 uppercase">Waktu Dibuka</div>
                    <div class="font-bold text-slate-800">{{ $quiz->waktu_mulai ? $quiz->waktu_mulai->translatedFormat('d M Y · H:i') . ' WIB' : 'Langsung Terbuka' }}</div>
                </div>
            </div>
            <div class="flex items-center gap-2">
                <span class="w-8 h-8 rounded-xl bg-rose-50 text-rose-600 flex items-center justify-center"><i class="fas fa-calendar-xmark"></i></span>
                <div>
                    <div class="text-[10px] font-bold text-slate-400 uppercase">Waktu Ditutup</div>
                    <div class="font-bold text-slate-800">{{ $quiz->waktu_selesai ? $quiz->waktu_selesai->translatedFormat('d M Y · H:i') . ' WIB' : 'Tanpa Batas Tutup' }}</div>
                </div>
            </div>
        </div>
        <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-[11px] font-bold self-start sm:self-auto {{ $statusJadwal === 'dibuka' ? 'bg-emerald-100 text-emerald-700' : ($statusJadwal === 'belum_dibuka' ? 'bg-amber-100 text-amber-800' : 'bg-rose-100 text-rose-700') }}">
            <span class="w-1.5 h-1.5 rounded-full {{ $statusJadwal === 'dibuka' ? 'bg-emerald-500' : ($statusJadwal === 'belum_dibuka' ? 'bg-amber-500' : 'bg-rose-500') }}"></span>
            {{ $statusJadwal === 'dibuka' ? 'Sedang Dibuka' : ($statusJadwal === 'belum_dibuka' ? 'Belum Dibuka' : 'Sudah Ditutup') }}
        </span>
    </div>
    @endif

    @if($quiz->deskripsi)
    <div class="bg-blue-50/60 border border-blue-200/70 p-4 rounded-2xl text-xs text-blue-900 flex items-start gap-3">
        <i class="fas fa-circle-info text-blue-500 mt-0.5 text-sm"></i>
        <div>
            <strong class="font-semibold block mb-0.5">Petunjuk Pengerjaan:</strong>
            <p class="text-blue-800/90 leading-relaxed">{{ $quiz->deskripsi }}</p>
        </div>
    </div>
    @endif

    <!-- TABS: Bank Soal & Target Peserta / Hasil -->
    <div class="space-y-4">
        <div class="flex items-center justify-between border-b border-slate-200">
            <div class="flex items-center gap-4">
                <button type="button" onclick="switchTab('tab-soal')" id="btn-tab-soal" class="py-2.5 px-3 text-xs font-bold border-b-2 border-primary text-primary transition flex items-center gap-1.5">
                    <i class="fas fa-list-check"></i>
                    <span>Daftar Soal Ujian ({{ $quiz->soal->count() }})</span>
                </button>
                <button type="button" onclick="switchTab('tab-peserta')" id="btn-tab-peserta" class="py-2.5 px-3 text-xs font-bold border-b-2 border-transparent text-slate-500 hover:text-slate-800 transition flex items-center gap-1.5">
                    <i class="fas fa-users"></i>
                    <span>Peserta & Hasil Ujian ({{ $quiz->hasilSiswa->count() }})</span>
                </button>
            </div>

            <button onclick="openModal('modal-tambah-soal')" class="text-xs font-semibold text-primary hover:underline flex items-center gap-1">
                <i class="fas fa-plus-circle"></i> Tambah Soal Baru
            </button>
        </div>

        <!-- TAB CONTENT: SOAL -->
        <div id="tab-soal" class="space-y-4">
            @forelse($quiz->soal as $index => $soal)
            <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm p-5 space-y-3.5 hover:border-slate-300 transition">
                <div class="flex items-start justify-between gap-4">
                    <div class="flex items-start gap-3">
                        <span class="w-7 h-7 rounded-lg bg-primary/10 text-primary text-xs font-bold flex items-center justify-center shrink-0">
                            {{ $index + 1 }}
                        </span>
                        <div class="space-y-1">
                            <p class="text-xs font-semibold text-slate-800 leading-relaxed">
                                {{ $soal->pertanyaan }}
                            </p>
                        </div>
                    </div>

                    <div class="flex items-center gap-2 shrink-0 flex-wrap justify-end">
                        @php
                            $soalLevel = strtolower($soal->tingkat_kesulitan ?? 'sedang');
                        @endphp
                        @if($soalLevel === 'mudah')
                            <span class="px-2 py-0.5 rounded-lg bg-emerald-50 text-emerald-700 border border-emerald-200 text-[11px] font-bold">
                                <i class="fas fa-circle text-emerald-500"></i>  Mudah
                            </span>
                        @elseif($soalLevel === 'sulit' || $soalLevel === 'susah')
                            <span class="px-2 py-0.5 rounded-lg bg-rose-50 text-rose-700 border border-rose-200 text-[11px] font-bold">
                                <i class="fas fa-circle text-rose-500"></i>  Sulit
                            </span>
                        @else
                            <span class="px-2 py-0.5 rounded-lg bg-amber-50 text-amber-700 border border-amber-200 text-[11px] font-bold">
                                <i class="fas fa-circle text-amber-400"></i>  Sedang
                            </span>
                        @endif

                        <span class="px-2.5 py-1 rounded-lg bg-blue-50 text-primary border border-blue-200 text-[11px] font-bold">
                            Bobot: {{ $soal->bobot_nilai ?? 10 }} Poin
                        </span>

                        <!-- Tombol Edit Soal -->
                        <button type="button" onclick="editSoal({{ json_encode($soal) }})" class="p-1.5 px-2 text-xs text-amber-700 bg-amber-50 hover:bg-amber-100 rounded-lg transition" title="Edit Soal">
                            <i class="fas fa-pen-to-square"></i>
                        </button>

                        <!-- Tombol Hapus Soal -->
                        <form action="{{ route('guru.ujian.soal.destroy', [$quiz->id_quiz, $soal->id_soal]) }}" method="POST" onsubmit="return confirm('Hapus soal nomor {{ $index + 1 }}?')" class="inline">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="p-1.5 px-2 text-xs text-rose-600 bg-rose-50 hover:bg-rose-100 rounded-lg transition" title="Hapus Soal">
                                <i class="fas fa-trash-can"></i>
                            </button>
                        </form>
                    </div>
                </div>

                <!-- Gambar Pendukung Jika Ada -->
                @if($soal->gambar)
                <div class="pl-10">
                    <div class="inline-block p-1.5 bg-slate-50 border border-slate-200 rounded-xl">
                        <p class="text-[10px] font-semibold text-slate-500 mb-1 flex items-center gap-1">
                            <i class="far fa-image"></i> Gambar Pendukung Soal:
                        </p>
                        <a href="{{ asset('storage/' . $soal->gambar) }}" target="_blank" class="block group relative">
                            <img src="{{ asset('storage/' . $soal->gambar) }}" alt="Gambar Soal" class="max-h-48 rounded-lg object-contain group-hover:opacity-90 transition">
                            <span class="absolute bottom-1 right-1 bg-black/60 text-white text-[10px] px-1.5 py-0.5 rounded opacity-0 group-hover:opacity-100 transition">
                                <i class="fas fa-magnifying-glass-plus"></i> Lihat Penuh
                            </span>
                        </a>
                    </div>
                </div>
                @endif

                <!-- Pilihan Jawaban A, B, C, D -->
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2 pl-10">
                    @foreach(['A' => $soal->opsi_a, 'B' => $soal->opsi_b, 'C' => $soal->opsi_c, 'D' => $soal->opsi_d] as $huruf => $teks)
                    <div class="p-2.5 rounded-xl border text-xs flex items-center justify-between {{ $soal->kunci_jawaban === $huruf ? 'bg-emerald-50 border-emerald-300 text-emerald-900 font-bold shadow-xs' : 'bg-slate-50/70 border-slate-200 text-slate-700' }}">
                        <div class="flex items-center gap-2">
                            <span class="w-5 h-5 rounded-full flex items-center justify-center text-[10px] {{ $soal->kunci_jawaban === $huruf ? 'bg-emerald-600 text-white' : 'bg-slate-200 text-slate-700 font-bold' }}">
                                {{ $huruf }}
                            </span>
                            <span>{{ $teks }}</span>
                        </div>
                        @if($soal->kunci_jawaban === $huruf)
                            <span class="text-[10px] bg-emerald-200/80 text-emerald-800 px-2 py-0.5 rounded-full font-bold flex items-center gap-1">
                                <i class="fas fa-check"></i> Kunci Benar
                            </span>
                        @endif
                    </div>
                    @endforeach
                </div>
            </div>
            @empty
            <div class="bg-white rounded-2xl border border-slate-200/80 p-12 text-center shadow-sm">
                <div class="w-16 h-16 bg-slate-100 text-slate-400 rounded-full flex items-center justify-center mx-auto mb-3 text-2xl">
                    <i class="fas fa-layer-group"></i>
                </div>
                <h3 class="text-sm font-bold text-slate-800">Belum Ada Soal di Ujian Ini</h3>
                <p class="text-xs text-slate-400 mt-1 max-w-md mx-auto">Tambahkan butir soal pilihan ganda, tentukan bobot nilai masing-masing, dan lampirkan gambar pendukung jika diperlukan.</p>
                <button onclick="openModal('modal-tambah-soal')" class="inline-flex items-center gap-1.5 mt-4 px-4 py-2 bg-primary text-white text-xs font-semibold rounded-xl hover:bg-primary-hover transition shadow-sm">
                    <i class="fas fa-plus"></i> Tambah Soal Pertama
                </button>
            </div>
            @endforelse
        </div>

        <!-- TAB CONTENT: PESERTA & HASIL -->
        <div id="tab-peserta" class="hidden space-y-4">
            <!-- Sasaran Siswa -->
            <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm p-5 space-y-3">
                <h3 class="text-xs font-bold text-slate-800 uppercase tracking-wider flex items-center gap-2">
                    <i class="fas fa-bullseye text-primary"></i>
                    Sasaran Peserta Ujian:
                </h3>
                @if(($quiz->target_tipe ?? 'semua') === 'semua')
                    <div class="p-3 bg-blue-50/50 rounded-xl border border-blue-200 text-xs text-blue-900 flex items-center gap-2">
                        <i class="fas fa-users text-blue-600"></i>
                        <span>Ujian ini ditujukan untuk <strong>Seluruh Siswa Aktif</strong> sekolah.</span>
                    </div>
                @else
                    <div class="space-y-2">
                        @php
                            $kelasPeserta = $quiz->targetSiswa->map(fn($s) => $s->kelas->paralel ?? $s->kelas->nama_kelas ?? null)->filter()->unique()->values();
                        @endphp
                        @if($kelasPeserta->count() === 1)
                            <p class="text-xs text-slate-600">Daftar <strong>siswa kelas {{ $kelasPeserta->first() }}</strong> ({{ $quiz->targetSiswa->count() }} siswa) yang ditugaskan mengerjakan ujian ini:</p>
                        @else
                            <p class="text-xs text-slate-600">Daftar {{ $quiz->targetSiswa->count() }} siswa yang ditugaskan mengerjakan ujian ini:</p>
                        @endif
                        <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 gap-2">
                            @foreach($quiz->targetSiswa as $ts)
                            <div class="p-2.5 bg-slate-50 border border-slate-200 rounded-xl text-xs flex items-center gap-2">
                                <div class="w-6 h-6 rounded-full bg-purple-100 text-purple-700 flex items-center justify-center font-bold text-[10px]">
                                    {{ substr($ts->nama_siswa, 0, 1) }}
                                </div>
                                <div class="truncate">
                                    <div class="font-bold text-slate-800 truncate">{{ $ts->nama_siswa }}</div>
                                    <div class="text-[10px] text-slate-400">Kelas {{ $ts->kelas->nama_kelas ?? '-' }} &bull; NISN: {{ $ts->nisn ?? '-' }}</div>
                                </div>
                            </div>
                            @endforeach
                        </div>
                    </div>
                @endif
            </div>

            <!-- Hasil Siswa Yang Mengerjakan -->
            <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm overflow-hidden">
                @php
                    $menungguCount = $quiz->hasilSiswa->where('status_kirim', false)->count();
                    $terkirimCount = $quiz->hasilSiswa->where('status_kirim', true)->count();
                @endphp
                <div class="p-4 border-b border-slate-100 flex flex-col md:flex-row md:items-center md:justify-between gap-3 bg-gradient-to-r from-slate-50/70 to-white">
                    <div>
                        <h3 class="text-xs font-bold text-slate-800 uppercase tracking-wider flex items-center gap-2">
                            <i class="fas fa-square-poll-vertical text-emerald-600"></i>
                            Riwayat Pengerjaan Siswa ({{ $quiz->hasilSiswa->count() }})
                        </h3>
                        <p class="text-[11px] text-slate-500 mt-1 flex items-center gap-2 flex-wrap">
                            <span class="inline-flex items-center gap-1 font-semibold text-emerald-700">
                                <i class="fas fa-check-double text-[10px]"></i> {{ $terkirimCount }} Nilai Ditampilkan ke Siswa
                            </span>
                            @if($menungguCount > 0)
                                <span class="text-slate-300">&bull;</span>
                                <span class="inline-flex items-center gap-1 font-bold text-amber-600 animate-pulse">
                                    <i class="fas fa-hourglass-half text-[10px]"></i> {{ $menungguCount }} Siswa Menunggu Nilai Dirilis
                                </span>
                            @endif
                        </p>
                    </div>

                    <div class="flex items-center gap-2 flex-wrap">
                        @if($quiz->hasilSiswa->isNotEmpty())
                        <form action="{{ route('guru.ujian.rilis_nilai_semua', $quiz->id_quiz) }}" method="POST" onsubmit="return confirm('Apakah Anda yakin ingin merilis & menampilkan nilai ujian ini ke SELURUH siswa yang telah mengerjakan? Siswa akan langsung melihat nilai di aplikasi mobile & portal.')">
                            @csrf
                            <button type="submit" class="inline-flex items-center gap-1.5 px-3.5 py-2 bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold rounded-xl transition shadow-sm hover:shadow">
                                <i class="fas fa-bullhorn"></i>
                                <span>Tampilkan Nilai ke Seluruh Siswa</span>
                            </button>
                        </form>
                        @endif
                        <a href="{{ route('rekap_ujian.index', ['quiz_id' => $quiz->id_quiz]) }}" class="inline-flex items-center gap-1.5 px-3 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-semibold rounded-xl transition">
                            <i class="fas fa-chart-line text-primary"></i>
                            <span>Rekap Lengkap</span>
                        </a>
                    </div>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs">
                        <thead class="bg-slate-50 text-slate-600 font-bold uppercase tracking-wider text-[10px]">
                            <tr>
                                <th class="py-3 px-4">Nama Siswa</th>
                                <th class="py-3 px-4">Kelas</th>
                                <th class="py-3 px-4 text-center">Skor Nilai</th>
                                <th class="py-3 px-4 text-center">Kelulusan</th>
                                <th class="py-3 px-4 text-center">Status di Siswa</th>
                                <th class="py-3 px-4 text-center">Waktu Submit</th>
                                <th class="py-3 px-4 text-center">Aksi Rilis</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @forelse($quiz->hasilSiswa as $hasil)
                            <tr class="hover:bg-slate-50/60 transition">
                                <td class="py-3 px-4 font-bold text-slate-800">
                                    {{ $hasil->siswa->nama_siswa ?? 'Siswa' }}
                                    <div class="text-[10px] text-slate-400 font-mono font-normal">{{ $hasil->siswa->nisn ?? '-' }}</div>
                                </td>
                                <td class="py-3 px-4 text-slate-600">
                                    {{ $hasil->siswa->kelas->nama_kelas ?? '-' }}
                                </td>
                                <td class="py-3 px-4 text-center font-bold text-sm text-primary">
                                    {{ (int)($hasil->nilai_akhir ?? $hasil->skor_nilai ?? $hasil->nilai ?? 0) }}
                                </td>
                                <td class="py-3 px-4 text-center">
                                    @php
                                        $skor = (float)($hasil->nilai_akhir ?? $hasil->skor_nilai ?? $hasil->nilai ?? 0);
                                    @endphp
                                    @if($skor >= 75)
                                        <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">
                                            Lulus KKM
                                        </span>
                                    @else
                                        <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-rose-50 text-rose-700 border border-rose-200">
                                            Remedial
                                        </span>
                                    @endif
                                </td>
                                <td class="py-3 px-4 text-center">
                                    @if($hasil->status_kirim)
                                        <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">
                                            <i class="fas fa-check-circle text-[10px]"></i> Nilai Ditampilkan
                                        </span>
                                    @else
                                        <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-amber-50 text-amber-700 border border-amber-200 animate-pulse">
                                            <i class="fas fa-clock text-[10px]"></i> Menunggu Nilai
                                        </span>
                                    @endif
                                </td>
                                <td class="py-3 px-4 text-center text-slate-500 text-[11px]">
                                    {{ $hasil->created_at ? $hasil->created_at->format('d M Y H:i') : '-' }}
                                </td>
                                <td class="py-3 px-4 text-center">
                                    <form action="{{ route('guru.ujian.toggle_rilis_nilai', $hasil->id_hasil) }}" method="POST" class="inline">
                                        @csrf
                                        @if($hasil->status_kirim)
                                            <button type="submit" class="p-1 px-2.5 text-[10px] font-semibold text-slate-600 bg-slate-100 hover:bg-slate-200 rounded-lg transition" title="Sembunyikan nilai dari siswa ini">
                                                <i class="fas fa-eye-slash mr-1"></i> Sembunyikan
                                            </button>
                                        @else
                                            <button type="submit" class="p-1 px-2.5 text-[10px] font-bold text-white bg-emerald-600 hover:bg-emerald-700 rounded-lg transition shadow-xs" title="Tampilkan nilai ke siswa ini">
                                                <i class="fas fa-paper-plane mr-1"></i> Tampilkan Nilai
                                            </button>
                                        @endif
                                    </form>
                                </td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="7" class="py-8 text-center text-slate-400 italic">
                                    Belum ada siswa yang menyelesaikan ujian online ini.
                                </td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

@include('guru.ujian._modals_show')
@include('guru.ujian._skrip_show')

@endsection
