@extends('layouts.guru')

@section('page_title', 'Sunting Pengaturan Ujian')

@section('header_actions')
    <a href="{{ route('guru.ujian.show', $quiz->id_quiz) }}"
       class="inline-flex items-center gap-2 px-4 h-10 rounded-xl text-[12px] font-bold text-slate-700 bg-white border border-line hover:bg-slate-50 transition">
        <i class="fas fa-arrow-left text-[11px]"></i> Edit Soal
    </a>
@endsection

@section('content')
<div class="space-y-5 pb-6">
    @if(session('error') || $errors->has('total_bobot'))
    <div class="p-4 bg-rose-50 border border-rose-200 rounded-2xl text-xs text-rose-800 flex items-start gap-3 shadow-xs">
        <i class="fas fa-circle-exclamation text-rose-600 mt-0.5 text-base shrink-0"></i>
        <div>
            <strong class="font-bold block mb-0.5">Peringatan Validasi:</strong>
            <p>{{ $errors->first('total_bobot') ?: session('error') }}</p>
        </div>
    </div>
    @endif

    <form action="{{ route('guru.ujian.update', $quiz->id_quiz) }}" method="POST" enctype="multipart/form-data" id="form-ujian" class="space-y-6">
        @csrf
        @method('PUT')

        <!-- SECTION 1: Informasi Dasar Ujian -->
        <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm p-6 space-y-5">
            <div class="flex items-center gap-2.5 pb-3 border-b border-slate-100">
                <span class="w-7 h-7 rounded-lg bg-primary/10 text-primary flex items-center justify-center font-bold text-xs"><i class="fas fa-sliders"></i></span>
                <div>
                    <h2 class="text-sm font-bold text-slate-800">Informasi & Pengaturan Ujian</h2>
                    <p class="text-[11px] text-slate-400">Atur judul ujian, mata pelajaran, tingkat kesulitan, dan alokasi waktu.</p>
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <!-- Judul Ujian -->
                <div class="md:col-span-2">
                    <label class="block text-xs font-bold text-slate-700 mb-1.5">
                        Judul Ujian <span class="text-rose-500">*</span>
                    </label>
                    <input type="text" name="judul_quiz" id="edit-ujian-judul-quiz" value="{{ old('judul_quiz', $quiz->judul_quiz) }}" required maxlength="100" placeholder="Contoh: Penilaian Harian Matematika Operasi Hitung" oninput="this.value = this.value.replace(/[^a-zA-Z\s]/g, ''); document.getElementById('counter-edit-ujian-judul').textContent = this.value.length + '/100';" class="w-full px-3.5 py-2.5 text-xs bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:border-primary focus:bg-white transition font-medium">
                    <div class="flex items-center justify-between mt-1 text-[10px]">
                        <span class="text-slate-500"><i class="fas fa-shield-halved mr-1 text-primary"></i>Hanya huruf dan spasi (angka dan simbol tidak diperbolehkan).</span>
                        <span id="counter-edit-ujian-judul" class="font-bold text-slate-600">{{ strlen(old('judul_quiz', $quiz->judul_quiz)) }}/100</span>
                    </div>
                </div>

                <!-- Mata Pelajaran -->
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1.5">
                        Mata Pelajaran <span class="text-rose-500">*</span>
                    </label>
                    <select name="id_mapel" required class="w-full px-3.5 py-2.5 text-xs bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:border-primary focus:bg-white transition font-medium">
                        <option value="">-- Pilih Mata Pelajaran --</option>
                        @foreach($mapels as $mapel)
                            <option value="{{ $mapel->id_mapel }}" {{ old('id_mapel', $quiz->id_mapel) == $mapel->id_mapel ? 'selected' : '' }}>
                                {{ $mapel->nama_mapel }}{{ $mapel->kelas ? ' — Kelas '.$mapel->kelas->nama_kelas : '' }}
                            </option>
                        @endforeach
                    </select>
                    <p class="mt-1 text-[10px] text-slate-400">Hanya menampilkan mata pelajaran yang Anda ampu.</p>
                </div>

                <!-- Durasi Ujian -->
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1.5">
                        Durasi Ujian (Menit) <span class="text-rose-500">*</span>
                    </label>
                    <div class="relative">
                        <input type="number" id="input-durasi-menit" name="durasi_menit" value="{{ old('durasi_menit', $quiz->durasi_menit ?? 60) }}" min="5" max="300" required oninput="calculateWaktuPerSoal()" class="w-full pl-3.5 pr-14 py-2.5 text-xs bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:border-primary focus:bg-white transition font-medium">
                        <span class="absolute inset-y-0 right-0 pr-3.5 flex items-center text-xs text-slate-400 font-semibold pointer-events-none">Menit</span>
                    </div>
                </div>

                @include('guru.ujian._jadwal_fields', ['quiz' => $quiz])

                <!-- KALKULASI OTOMATIS WAKTU PER SOAL -->
                <div class="md:col-span-2">
                    <div class="p-4 bg-gradient-to-r from-sky-50 to-indigo-50/60 rounded-2xl border border-sky-200 shadow-xs">
                        <div class="flex items-center justify-between pb-2 border-b border-sky-200/60">
                            <span class="text-xs font-bold text-slate-800 flex items-center gap-2">
                                <i class="fas fa-stopwatch text-primary"></i>
                                <span>Kalkulasi Otomatis Alokasi Waktu per Soal</span>
                            </span>
                            <span class="text-[10px] font-semibold text-sky-800 bg-sky-100 px-2 py-0.5 rounded-full border border-sky-200">
                                Sistem Otomatis
                            </span>
                        </div>
                        
                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 pt-3 items-center">
                            <div>
                                <label class="block text-[11px] font-bold text-slate-600 mb-1">Durasi Total Ujian:</label>
                                <div class="text-xs font-extrabold text-primary bg-white px-3 py-2 rounded-xl border border-sky-200 flex items-center justify-between">
                                    <span id="badge-durasi-menit">{{ $quiz->durasi_menit ?? 60 }}</span>
                                    <span class="text-[10px] font-semibold text-slate-400">Menit</span>
                                </div>
                            </div>

                            <div>
                                <label class="block text-[11px] font-bold text-slate-600 mb-1">Target / Jumlah Soal:</label>
                                <div class="relative">
                                    <input type="number" id="calc-input-soal" min="1" max="200" value="{{ $quiz->soal->count() > 0 ? $quiz->soal->count() : 20 }}" oninput="calculateWaktuPerSoal()" class="w-full pl-3 pr-12 py-2 text-xs font-bold text-slate-800 bg-white border border-sky-200 rounded-xl focus:outline-none focus:border-primary">
                                    <span class="absolute inset-y-0 right-0 pr-3 flex items-center text-[10px] text-slate-400 font-semibold pointer-events-none">Soal</span>
                                </div>
                            </div>

                            <div>
                                <label class="block text-[11px] font-bold text-slate-600 mb-1">Rata-rata Waktu Tiap Soal:</label>
                                <div class="p-2 bg-white rounded-xl border-2 border-primary shadow-xs flex items-center justify-between">
                                    <div>
                                        <span id="result-waktu-per-soal" class="text-xs font-black text-primary">3 Menit</span>
                                        <span id="result-detik-per-soal" class="block text-[10px] font-bold text-slate-500">(180 Detik / Soal)</span>
                                    </div>
                                    <div class="w-8 h-8 rounded-lg bg-primary text-white flex items-center justify-center text-xs">
                                        <i class="fas fa-hourglass-half"></i>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="mt-2.5 pt-2 border-t border-sky-200/50 flex flex-col sm:flex-row sm:items-center justify-between text-[11px] text-slate-600 gap-1.5">
                            <span id="calc-formula-desc">
                                <i class="fas fa-circle-check text-emerald-600 mr-1"></i>
                                Rumus: <strong class="text-slate-800">Durasi ÷ Jumlah Soal = Waktu per Butir Soal</strong>
                            </span>
                            @if($quiz->soal->count() > 0)
                            <button type="button" onclick="document.getElementById('calc-input-soal').value = {{ $quiz->soal->count() }}; calculateWaktuPerSoal();" class="text-[10px] font-bold text-primary hover:underline flex items-center gap-1 self-start sm:self-auto">
                                <i class="fas fa-arrows-rotate"></i>
                                <span>Reset ke jumlah soal saat ini ({{ $quiz->soal->count() }} soal)</span>
                            </button>
                            @endif
                        </div>
                    </div>
                </div>

                <!-- Tingkatan Level Ujian (Mudah, Sedang, Susah) -->
                <div class="md:col-span-2">
                    <label class="block text-xs font-bold text-slate-700 mb-2">
                        Tingkatan Level Ujian <span class="text-rose-500">*</span>
                    </label>
                    @php
                        $curLevel = old('tingkat_level', $quiz->tingkat_level ?? 'sedang');
                    @endphp
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                        <label class="flex items-center p-3 rounded-xl border border-slate-200 bg-white hover:border-emerald-400 cursor-pointer transition">
                            <input type="radio" name="tingkat_level" value="mudah" class="w-4 h-4 text-emerald-600 focus:ring-0 mr-3 accent-emerald-600" {{ $curLevel === 'mudah' ? 'checked' : '' }} required>
                            <div>
                                <span class="block text-xs font-bold text-emerald-800"><i class="fas fa-circle text-emerald-500"></i>  Level Mudah</span>
                                <span class="block text-[10px] text-slate-500">Pemahaman konsep dasar</span>
                            </div>
                        </label>

                        <label class="flex items-center p-3 rounded-xl border border-slate-200 bg-white hover:border-amber-400 cursor-pointer transition">
                            <input type="radio" name="tingkat_level" value="sedang" class="w-4 h-4 text-amber-600 focus:ring-0 mr-3 accent-amber-600" {{ $curLevel === 'sedang' ? 'checked' : '' }}>
                            <div>
                                <span class="block text-xs font-bold text-amber-800"><i class="fas fa-circle text-amber-400"></i>  Level Sedang</span>
                                <span class="block text-[10px] text-slate-500">Aplikasi & pemahaman standar</span>
                            </div>
                        </label>

                        <label class="flex items-center p-3 rounded-xl border border-slate-200 bg-white hover:border-rose-400 cursor-pointer transition">
                            <input type="radio" name="tingkat_level" value="susah" class="w-4 h-4 text-rose-600 focus:ring-0 mr-3 accent-rose-600" {{ $curLevel === 'susah' ? 'checked' : '' }}>
                            <div>
                                <span class="block text-xs font-bold text-rose-800"><i class="fas fa-circle text-rose-500"></i>  Level Susah (HOTS)</span>
                                <span class="block text-[10px] text-slate-500">Analisis tingkat tinggi</span>
                            </div>
                        </label>
                    </div>
                </div>

                <!-- Deskripsi / Petunjuk -->
                <div class="md:col-span-2">
                    <label class="block text-xs font-bold text-slate-700 mb-1.5">
                        Deskripsi / Petunjuk Pengerjaan <span class="text-slate-400 font-normal">(Opsional)</span>
                    </label>
                    <textarea name="deskripsi" rows="2" maxlength="1000" placeholder="Tuliskan petunjuk pengerjaan ujian bagi siswa (maksimal 1000 karakter)..." class="w-full px-3.5 py-2.5 text-xs bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:border-primary focus:bg-white transition">{{ old('deskripsi', $quiz->deskripsi) }}</textarea>
                </div>
            </div>
        </div>

        <!-- SECTION 2: Target Peserta Ujian -->
        <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm p-6 space-y-4">
            <div class="flex items-center gap-2.5 pb-3 border-b border-slate-100">
                <span class="w-7 h-7 rounded-lg bg-primary/10 text-primary flex items-center justify-center font-bold text-xs"><i class="fas fa-users"></i></span>
                <div>
                    <h2 class="text-sm font-bold text-slate-800">Target Peserta Ujian</h2>
                    <p class="text-[11px] text-slate-400">@if(isset($kelasAmpuan) && $kelasAmpuan->isNotEmpty()) Ujian ini hanya untuk Kelas {{ $kelasAmpuan->pluck('nama_kelas')->join(', ') }} (kelas yang diampu Anda). @else Pilih apakah ujian ditujukan untuk seluruh siswa atau hanya siswa-siswa tertentu. @endif</p>
                </div>
            </div>

            @php
                $curTargetTipe = old('target_tipe', $quiz->target_tipe ?? 'semua');
                $curSelectedSiswa = old('target_siswa', $selectedSiswaIds);
            @endphp

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <label class="flex items-center p-3.5 rounded-xl border border-slate-200 bg-white hover:border-primary cursor-pointer transition">
                    <input type="radio" name="target_tipe" value="semua" class="w-4 h-4 text-primary focus:ring-0 mr-3 accent-primary target-radio" {{ $curTargetTipe === 'semua' ? 'checked' : '' }} onchange="toggleTargetSiswa(false)">
                    <div>
                        <span class="block text-xs font-bold text-slate-800">Semua Siswa @if(isset($kelasAmpuan) && $kelasAmpuan->isNotEmpty()) Kelas {{ $kelasAmpuan->pluck('nama_kelas')->join(', ') }} @endif</span>
                        <span class="block text-[10px] text-slate-500">@if(isset($kelasAmpuan) && $kelasAmpuan->isNotEmpty()) Seluruh siswa di Kelas {{ $kelasAmpuan->pluck('nama_kelas')->join(', ') }} dapat mengerjakan ujian ini @else Seluruh siswa aktif dapat mengerjakan ujian ini @endif</span>
                    </div>
                </label>

                <label class="flex items-center p-3.5 rounded-xl border border-slate-200 bg-white hover:border-primary cursor-pointer transition">
                    <input type="radio" name="target_tipe" value="pilihan" class="w-4 h-4 text-primary focus:ring-0 mr-3 accent-primary target-radio" {{ $curTargetTipe === 'pilihan' ? 'checked' : '' }} onchange="toggleTargetSiswa(true)">
                    <div>
                        <span class="block text-xs font-bold text-slate-800">Pilih Siswa Tertentu</span>
                        <span class="block text-[10px] text-slate-500">Hanya siswa-siswa terpilih yang dapat mengakses</span>
                    </div>
                </label>
            </div>

            <!-- Panel Pemilihan Siswa Tertentu -->
            <div id="panel-pilih-siswa" class="{{ $curTargetTipe === 'pilihan' ? '' : 'hidden' }} space-y-3 pt-3 border-t border-slate-100">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-bold text-slate-700">Daftar Pilihan Siswa:</span>
                    <div class="flex items-center gap-2">
                        <button type="button" onclick="checkAllSiswa(true)" class="text-[11px] text-primary hover:underline font-semibold">Pilih Semua</button>
                        <span class="text-slate-300">|</span>
                        <button type="button" onclick="checkAllSiswa(false)" class="text-[11px] text-rose-600 hover:underline font-semibold">Batal Pilih</button>
                    </div>
                </div>

                <!-- Per Kelas -->
                <div class="space-y-4 max-h-80 overflow-y-auto pr-1">
                    @foreach($kelasList as $kelas)
                    <div class="bg-slate-50/80 rounded-xl p-3 border border-slate-200">
                        <div class="flex items-center justify-between pb-2 mb-2 border-b border-slate-200">
                            <span class="font-bold text-xs text-slate-800">Kelas {{ $kelas->nama_kelas }} ({{ $kelas->siswas->count() }} Siswa)</span>
                            <button type="button" onclick="checkClassSiswa('kelas-{{ $kelas->id_kelas }}')" class="text-[10px] font-semibold text-primary hover:underline">
                                Pilih 1 Kelas Ini
                            </button>
                        </div>
                        <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 gap-2">
                            @forelse($kelas->siswas as $siswa)
                            <label class="flex items-center gap-2 p-2 rounded-lg bg-white border border-slate-100 hover:border-slate-300 cursor-pointer text-xs transition">
                                <input type="checkbox" name="target_siswa[]" value="{{ $siswa->id_siswa }}" class="rounded text-primary focus:ring-0 siswa-cb kelas-{{ $kelas->id_kelas }}" {{ in_array($siswa->id_siswa, $curSelectedSiswa) ? 'checked' : '' }}>
                                <span class="truncate font-medium text-slate-700" title="{{ $siswa->nama_siswa }}">{{ $siswa->nama_siswa }}</span>
                            </label>
                            @empty
                            <span class="text-[11px] text-slate-400 italic col-span-3">Tidak ada data siswa di kelas ini.</span>
                            @endforelse
                        </div>
                    </div>
                    @endforeach
                </div>
            </div>
        </div>

        <!-- SECTION 3: Input Soal Ujian & Bobot Nilai -->
        <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm p-6 space-y-4">
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 pb-3 border-b border-slate-100">
                <div class="flex items-center gap-2.5">
                    <span class="w-7 h-7 rounded-lg bg-primary/10 text-primary flex items-center justify-center font-bold text-xs"><i class="fas fa-list-check"></i></span>
                    <div>
                        <h2 class="text-sm font-bold text-slate-800">Daftar Soal Ujian, Gambar Pendukung & Bobot Nilai</h2>
                        <p class="text-[11px] text-slate-400">Sunting butir pertanyaan, bobot poin tiap soal, tambahkan butir soal baru, atau impor dari file CSV.</p>
                    </div>
                </div>
                <button type="button" onclick="addQuestionCard()" class="inline-flex items-center gap-1.5 px-3 py-2 bg-emerald-50 hover:bg-emerald-100 text-emerald-700 text-xs font-bold rounded-xl transition border border-emerald-200 shrink-0">
                    <i class="fas fa-plus"></i> Tambah Soal Baru
                </button>
            </div>

            <!-- IMPORT SOAL VIA FILE CSV -->
            <div id="csv-import-panel" class="p-4 rounded-2xl border border-dashed border-sky-300 bg-sky-50/40 space-y-3">
                <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2.5">
                    <div class="flex items-center gap-2.5">
                        <div class="w-9 h-9 rounded-xl bg-sky-600 text-white flex items-center justify-center text-sm shadow-xs shrink-0">
                            <i class="fas fa-file-csv"></i>
                        </div>
                        <div>
                            <h3 class="text-xs font-bold text-slate-800">Import Soal dari File CSV</h3>
                            <p class="text-[11px] text-slate-500">Unggah file <code class="px-1 py-0.5 bg-white rounded border border-slate-200 text-[10px]">.csv</code> untuk menambahkan atau mengganti daftar soal secara otomatis.</p>
                        </div>
                    </div>
                    <button type="button" onclick="downloadCsvTemplate()" class="inline-flex items-center gap-1.5 px-3 py-1.5 bg-white hover:bg-slate-50 text-sky-700 text-[11px] font-bold rounded-xl border border-sky-200 transition shadow-xs self-start sm:self-auto shrink-0">
                        <i class="fas fa-download"></i> Unduh Template CSV
                    </button>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-12 gap-2.5 items-center">
                    <div class="md:col-span-5">
                        <input type="file" id="csv-soal-file" accept=".csv,text/csv" class="w-full text-xs text-slate-600 bg-white border border-slate-200 rounded-xl p-1.5 file:mr-2.5 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:text-[11px] file:font-bold file:bg-sky-100 file:text-sky-800 hover:file:bg-sky-200 cursor-pointer">
                    </div>
                    <div class="md:col-span-4">
                        <select id="csv-import-mode" class="w-full px-3 py-2 text-xs font-semibold text-slate-700 bg-white border border-slate-200 rounded-xl focus:outline-none focus:border-primary">
                            <option value="append">Tambahkan ke daftar soal</option>
                            <option value="replace">Ganti semua soal saat ini</option>
                        </select>
                    </div>
                    <div class="md:col-span-3">
                        <button type="button" onclick="importSoalFromCsv()" class="w-full inline-flex items-center justify-center gap-1.5 px-3.5 py-2 bg-sky-600 hover:bg-sky-700 text-white text-xs font-bold rounded-xl transition shadow-xs">
                            <i class="fas fa-file-import"></i> Import Soal CSV
                        </button>
                    </div>
                </div>

                <p class="text-[10px] text-slate-500 leading-relaxed">
                    <strong class="text-slate-700">Format kolom CSV:</strong>
                    <code class="px-1 py-0.5 bg-white rounded border border-slate-200">pertanyaan</code>,
                    <code class="px-1 py-0.5 bg-white rounded border border-slate-200">tipe_soal</code> (pilihan_ganda / essay),
                    <code class="px-1 py-0.5 bg-white rounded border border-slate-200">opsi_a</code>,
                    <code class="px-1 py-0.5 bg-white rounded border border-slate-200">opsi_b</code>,
                    <code class="px-1 py-0.5 bg-white rounded border border-slate-200">opsi_c</code>,
                    <code class="px-1 py-0.5 bg-white rounded border border-slate-200">opsi_d</code>,
                    <code class="px-1 py-0.5 bg-white rounded border border-slate-200">kunci_jawaban</code> (A/B/C/D),
                    <code class="px-1 py-0.5 bg-white rounded border border-slate-200">bobot_nilai</code> (1-100). Mendukung pemisah koma (<code class="px-1 bg-white rounded">,</code>) maupun titik koma (<code class="px-1 bg-white rounded">;</code>).
                </p>

                <div id="csv-import-feedback" class="hidden"></div>
            </div>

            <!-- INDIKATOR TOTAL BOBOT SOAL (MAKSIMAL 100 POINT) -->
            <div id="bobot-indicator-card" class="p-4 rounded-2xl border transition-all duration-300 bg-gradient-to-r from-slate-50 to-sky-50/50 border-slate-200">
                <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 pb-3 border-b border-slate-200/80">
                    <div class="flex items-center gap-2.5">
                        <div id="bobot-icon-badge" class="w-9 h-9 rounded-xl bg-primary text-white flex items-center justify-center text-sm shadow-xs transition shrink-0">
                            <i class="fas fa-scale-balanced"></i>
                        </div>
                        <div>
                            <div class="flex items-center gap-2 flex-wrap">
                                <span class="text-xs font-bold text-slate-800">Indikator Total Bobot Soal</span>
                                <span id="bobot-status-badge" class="px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-slate-200 text-slate-700">
                                    0 / 100 Poin
                                </span>
                            </div>
                            <p class="text-[11px] text-slate-500 mt-0.5">Batas akumulasi bobot seluruh butir soal maksimal adalah <strong class="text-slate-700">100 Poin</strong>.</p>
                        </div>
                    </div>

                    <!-- Metrik Bobot -->
                    <div class="flex items-center gap-3 self-end sm:self-auto bg-white px-3 py-1.5 rounded-xl border border-slate-200 shadow-xs">
                        <div class="text-right">
                            <span class="text-[10px] font-bold text-slate-400 uppercase tracking-wider block">Total Terkumpul</span>
                            <span class="text-sm font-black text-slate-800" id="bobot-total-display">0 <span class="text-[10px] font-bold text-slate-400">/ 100</span></span>
                        </div>
                        <div class="h-6 w-px bg-slate-200"></div>
                        <div class="text-right">
                            <span class="text-[10px] font-bold text-slate-400 uppercase tracking-wider block">Sisa Kuota</span>
                            <span class="text-sm font-black text-emerald-600" id="bobot-sisa-display">100 <span class="text-[10px] font-bold text-slate-400">Poin</span></span>
                        </div>
                    </div>
                </div>

                <!-- Progress Bar -->
                <div class="pt-3 space-y-1.5">
                    <div class="flex items-center justify-between text-[11px] font-bold">
                        <span class="text-slate-600 flex items-center gap-1.5">
                            <i class="fas fa-chart-pie text-slate-400 text-[10px]"></i>
                            <span>Akumulasi Bobot Soal:</span>
                        </span>
                        <span id="bobot-percent-text" class="text-slate-700">0% dari 100 Poin</span>
                    </div>
                    <div class="w-full h-3 bg-slate-200/80 rounded-full overflow-hidden p-0.5 shadow-inner">
                        <div id="bobot-progress-bar" class="h-full rounded-full transition-all duration-300 bg-primary" style="width: 0%;"></div>
                    </div>
                </div>

                <!-- Pesan / Alert Box (Limit 100 Point & Try-Catch Feedback) -->
                <div id="bobot-alert-box" class="mt-3 hidden transition-all duration-300">
                    <!-- Ditampilkan dinamis via JavaScript -->
                </div>
            </div>

            <!-- Wadah Kartu Soal -->
            <div id="soal-container" class="space-y-4">
                <!-- Diisi otomatis dari daftar soal ujian yang sudah ada -->
            </div>

            <div class="text-center pt-2">
                <button type="button" onclick="addQuestionCard()" class="inline-flex items-center gap-2 px-4 py-2 border-2 border-dashed border-slate-300 hover:border-primary hover:text-primary text-slate-500 text-xs font-semibold rounded-xl transition">
                    <i class="fas fa-plus-circle"></i> Tambah Satu Soal Lagi
                </button>
            </div>
        </div>

        <!-- Submit Bar -->
        <div class="flex items-center justify-end gap-3 pt-2">
            <a href="{{ route('guru.ujian.show', $quiz->id_quiz) }}" class="px-5 py-2.5 text-xs font-semibold text-slate-600 bg-white border border-slate-200 rounded-xl hover:bg-slate-50 transition shadow-sm">
                Batal
            </a>
            <button type="submit" class="px-6 py-2.5 text-xs font-bold text-white bg-primary hover:bg-primary-hover rounded-xl transition shadow-md hover:shadow-lg flex items-center gap-2">
                <i class="fas fa-check"></i>
                <span>Simpan Perubahan</span>
            </button>
        </div>
    </form>
</div>

@include('guru.ujian._skrip_edit')

@endsection
