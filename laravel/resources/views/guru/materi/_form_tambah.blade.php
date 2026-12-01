            <!-- ================= TAB 1: TAMBAH ================= -->
            <div id="tab-content-tambah" class="space-y-5">
                <!-- Target Selector: Bab, Sub-Bab, Materi -->
                <div id="wrapper-target-selector">
                    <label class="block text-xs font-bold text-slate-700 mb-2">Pilih Target yang Ingin Ditambahkan:</label>
                    <div class="grid grid-cols-3 gap-2">
                        <button type="button" onclick="setTambahTarget('bab')" id="target-btn-bab" class="py-2.5 px-3 rounded-xl border border-slate-200 text-xs font-bold text-slate-700 hover:border-primary transition text-center flex flex-col items-center gap-1">
                            <i class="fas fa-folder text-base text-primary"></i>
                            <span>1. Bab Baru</span>
                        </button>
                        <button type="button" onclick="setTambahTarget('sub_bab')" id="target-btn-sub_bab" class="py-2.5 px-3 rounded-xl border border-slate-200 text-xs font-bold text-slate-700 hover:border-primary transition text-center flex flex-col items-center gap-1">
                            <i class="fas fa-folder-tree text-base text-sky-600"></i>
                            <span>2. Sub-Bab</span>
                        </button>
                        <button type="button" onclick="setTambahTarget('materi')" id="target-btn-materi" class="py-2.5 px-3 rounded-xl border border-slate-200 text-xs font-bold text-slate-700 hover:border-primary transition text-center flex flex-col items-center gap-1">
                            <i class="fas fa-file-circle-plus text-base text-emerald-600"></i>
                            <span>3. Konten Materi</span>
                        </button>
                    </div>
                </div>

                <!-- Form Tambah Bab -->
                <form id="form-tambah-bab" action="{{ route('guru.materi.store.bab') }}" method="POST" onsubmit="return validateFormNoSymbols(this, 'tambah-nama-bab', 'Nama Bab')" class="space-y-4">
                    @csrf

                    <!-- Dropdown Bebas Mapel -->
                    <div id="wrapper-tambah-bab-mapel-select">
                        <label class="block text-xs font-bold text-slate-700 mb-1">Mata Pelajaran <span class="text-rose-500">*</span></label>
                        <select name="id_mapel" id="tambah-bab-mapel" required class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs text-slate-800 focus:outline-none focus:border-primary">
                            <option value="">-- Pilih Mata Pelajaran --</option>
                            @forelse($mapelAmpuanModal as $m)
                                <option value="{{ $m->id_mapel }}">{{ $m->nama_mapel }}</option>
                            @empty
                                <option value="" disabled>Belum ada mata pelajaran yang Anda ampu</option>
                            @endforelse
                        </select>
                    </div>

                    <!-- Badge Info Terkunci Mapel -->
                    <div id="wrapper-tambah-bab-mapel-locked" class="hidden p-3.5 bg-sky-50/70 border border-sky-200 rounded-xl flex items-center justify-between text-xs">
                        <div class="flex items-center gap-2.5">
                            <div class="w-8 h-8 rounded-lg bg-primary/10 text-primary flex items-center justify-center text-sm font-bold shrink-0">
                                <i class="fas fa-book"></i>
                            </div>
                            <div>
                                <span class="text-[10px] uppercase font-bold tracking-wider text-slate-400 block">Mata Pelajaran</span>
                                <span id="label-tambah-bab-mapel" class="font-bold text-slate-800 text-xs">-</span>
                            </div>
                        </div>
                        <span class="inline-flex items-center gap-1.5 px-2.5 py-1 bg-amber-100 text-amber-800 font-bold text-[10px] rounded-lg border border-amber-200 shrink-0">
                            <i class="fas fa-lock text-[10px]"></i> Terkunci Otomatis
                        </span>
                        <input type="hidden" name="id_mapel" id="tambah-bab-mapel-hidden" disabled>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Nama Bab <span class="text-rose-500">*</span></label>
                        <input type="text" name="nama_bab" id="tambah-nama-bab" required maxlength="100" placeholder="Contoh: Bab 1 Operasi Hitung Bilangan Cacah" oninput="sanitizeInputAlphanumeric(this, 'counter-tambah-bab')" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs text-slate-800 focus:outline-none focus:border-primary">
                        <div class="flex items-center justify-between mt-1 text-[10px]">
                            <span class="text-slate-500"><i class="fas fa-shield-halved mr-1 text-primary"></i>Hanya huruf, angka, dan spasi (tanpa simbol).</span>
                            <span id="counter-tambah-bab" class="font-bold text-slate-600">0/100</span>
                        </div>
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Semester <span class="text-rose-500">*</span></label>
                        <select name="semester" id="tambah-bab-semester" required class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs text-slate-800 focus:outline-none focus:border-primary">
                            <option value="1">Semester Ganjil</option>
                            <option value="2">Semester Genap</option>
                        </select>
                        <p class="text-[10px] text-slate-500 mt-1">Bab hanya tampil di aplikasi siswa pada semester ini (diatur admin lewat Pengaturan Semester).</p>
                    </div>
                    <div class="flex justify-end pt-2">
                        <button type="submit" class="px-5 py-2.5 bg-primary hover:bg-primary-hover text-white text-xs font-bold rounded-xl shadow-sm transition">
                            Simpan Bab
                        </button>
                    </div>
                </form>

                <!-- Form Tambah Sub-Bab -->
                <form id="form-tambah-sub_bab" action="{{ route('guru.materi.store.sub-bab') }}" method="POST" onsubmit="return validateFormNoSymbols(this, 'tambah-nama-subbab', 'Nama Sub-Bab')" class="space-y-4 hidden">
                    @csrf

                    <!-- Dropdown Bebas Mapel & Bab -->
                    <div id="wrapper-tambah-subbab-selects" class="space-y-4">
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Pilih Mata Pelajaran <span class="text-rose-500">*</span></label>
                            <select id="tambah-subbab-mapel" onchange="loadBabsForSelect(this.value, 'tambah-subbab-bab')" required class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs text-slate-800 focus:outline-none focus:border-primary">
                                <option value="">-- Pilih Mata Pelajaran --</option>
                                @forelse($mapelAmpuanModal as $m)
                                    <option value="{{ $m->id_mapel }}">{{ $m->nama_mapel }}</option>
                                @empty
                                    <option value="" disabled>Belum ada mata pelajaran yang Anda ampu</option>
                                @endforelse
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Pilih Bab Induk <span class="text-rose-500">*</span></label>
                            <select name="id_bab" id="tambah-subbab-bab" required class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs text-slate-800 focus:outline-none focus:border-primary">
                                <option value="">-- Pilih Mapel Terlebih Dahulu --</option>
                            </select>
                        </div>
                    </div>

                    <!-- Badge Info Terkunci Hierarki Sub-Bab -->
                    <div id="wrapper-tambah-subbab-locked" class="hidden p-3.5 bg-sky-50/70 border border-sky-200 rounded-xl flex items-center justify-between text-xs">
                        <div class="flex items-center gap-2.5">
                            <div class="w-8 h-8 rounded-lg bg-primary/10 text-primary flex items-center justify-center text-sm font-bold shrink-0">
                                <i class="fas fa-folder-tree"></i>
                            </div>
                            <div>
                                <span class="text-[10px] uppercase font-bold tracking-wider text-slate-400 block">Hierarki Induk</span>
                                <div class="flex items-center gap-1.5 font-bold text-slate-800 text-xs">
                                    <span id="label-tambah-subbab-mapel">-</span>
                                    <i class="fas fa-chevron-right text-[10px] text-slate-400"></i>
                                    <span id="label-tambah-subbab-bab" class="text-primary">-</span>
                                </div>
                            </div>
                        </div>
                        <span class="inline-flex items-center gap-1.5 px-2.5 py-1 bg-amber-100 text-amber-800 font-bold text-[10px] rounded-lg border border-amber-200 shrink-0">
                            <i class="fas fa-lock text-[10px]"></i> Terkunci Otomatis
                        </span>
                        <input type="hidden" name="id_bab" id="tambah-subbab-bab-hidden" disabled>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Nama Sub-Bab <span class="text-rose-500">*</span></label>
                        <input type="text" name="nama_sub_bab" id="tambah-nama-subbab" required maxlength="100" placeholder="Contoh: Sub Bab A Penjumlahan Ribuan" oninput="sanitizeInputAlphanumeric(this, 'counter-tambah-subbab')" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs text-slate-800 focus:outline-none focus:border-primary">
                        <div class="flex items-center justify-between mt-1 text-[10px]">
                            <span class="text-slate-500"><i class="fas fa-shield-halved mr-1 text-primary"></i>Hanya huruf, angka, dan spasi (tanpa simbol).</span>
                            <span id="counter-tambah-subbab" class="font-bold text-slate-600">0/100</span>
                        </div>
                    </div>
                    <div class="flex justify-end pt-2">
                        <button type="submit" class="px-5 py-2.5 bg-primary hover:bg-primary-hover text-white text-xs font-bold rounded-xl shadow-sm transition">
                            Simpan Sub-Bab
                        </button>
                    </div>
                </form>

                <!-- Form Tambah Materi (3 Tipe) -->
                <form id="form-tambah-materi" action="{{ route('guru.materi.store') }}" method="POST" enctype="multipart/form-data" onsubmit="return validateFormMateri(this, 'tambah-judul-materi')" class="space-y-4 hidden">
                    @csrf

                    <!-- Cascading Dropdown: Mapel -> Bab -> Sub-Bab -->
                    <div id="wrapper-tambah-materi-selects" class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                        <div>
                            <label class="block text-[11px] font-bold text-slate-700 mb-1">1. Mapel <span class="text-rose-500">*</span></label>
                            <select id="tambah-materi-mapel" onchange="loadBabsForSelect(this.value, 'tambah-materi-bab', 'tambah-materi-subbab')" required class="w-full px-2.5 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs text-slate-800 focus:outline-none focus:border-primary">
                                <option value="">-- Mapel --</option>
                                @forelse($mapelAmpuanModal as $m)
                                    <option value="{{ $m->id_mapel }}">{{ $m->nama_mapel }}</option>
                                @empty
                                    <option value="" disabled>Belum ada mapel</option>
                                @endforelse
                            </select>
                        </div>
                        <div>
                            <label class="block text-[11px] font-bold text-slate-700 mb-1">2. Bab <span class="text-rose-500">*</span></label>
                            <select id="tambah-materi-bab" onchange="loadSubBabsForSelect(this.value, 'tambah-materi-subbab')" required class="w-full px-2.5 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs text-slate-800 focus:outline-none focus:border-primary">
                                <option value="">-- Pilih Mapel Dulu --</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-[11px] font-bold text-slate-700 mb-1">3. Sub-Bab <span class="text-rose-500">*</span></label>
                            <select name="id_sub_bab" id="tambah-materi-subbab" required class="w-full px-2.5 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs text-slate-800 focus:outline-none focus:border-primary">
                                <option value="">-- Pilih Bab Dulu --</option>
                            </select>
                        </div>
                    </div>

                    <!-- Badge Info Terkunci Hierarki Materi -->
                    <div id="wrapper-tambah-materi-locked" class="hidden p-3.5 bg-sky-50/70 border border-sky-200 rounded-xl flex items-center justify-between text-xs">
                        <div class="flex items-center gap-2.5">
                            <div class="w-8 h-8 rounded-lg bg-primary/10 text-primary flex items-center justify-center text-sm font-bold shrink-0">
                                <i class="fas fa-layer-group"></i>
                            </div>
                            <div>
                                <span class="text-[10px] uppercase font-bold tracking-wider text-slate-400 block">Hierarki Induk</span>
                                <div class="flex items-center gap-1.5 font-bold text-slate-800 text-xs flex-wrap">
                                    <span id="label-tambah-materi-mapel">-</span>
                                    <i class="fas fa-chevron-right text-[10px] text-slate-400"></i>
                                    <span id="label-tambah-materi-bab">-</span>
                                    <i class="fas fa-chevron-right text-[10px] text-slate-400"></i>
                                    <span id="label-tambah-materi-subbab" class="text-primary">-</span>
                                </div>
                            </div>
                        </div>
                        <span class="inline-flex items-center gap-1.5 px-2.5 py-1 bg-amber-100 text-amber-800 font-bold text-[10px] rounded-lg border border-amber-200 shrink-0">
                            <i class="fas fa-lock text-[10px]"></i> Terkunci Otomatis
                        </span>
                        <input type="hidden" name="id_sub_bab" id="tambah-materi-subbab-hidden" disabled>
                    </div>

                    <!-- Judul Materi -->
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Judul / Nama Materi (Video / PDF / Kuis) <span class="text-rose-500">*</span></label>
                        <input type="text" name="judul_materi" id="tambah-judul-materi" required maxlength="100" placeholder="Contoh: Video Penjelasan Nilai Tempat" oninput="sanitizeInputAlphanumeric(this, 'counter-tambah-materi')" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs text-slate-800 focus:outline-none focus:border-primary">
                        <div class="flex items-center justify-between mt-1 text-[10px]">
                            <span class="text-slate-500"><i class="fas fa-shield-halved mr-1 text-primary"></i>Hanya huruf, angka, dan spasi (tanpa simbol).</span>
                            <span id="counter-tambah-materi" class="font-bold text-slate-600">0/100</span>
                        </div>
                    </div>

                    <!-- Tipe Materi Selector -->
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Tipe Konten Materi <span class="text-rose-500">*</span></label>
                        <div class="grid grid-cols-3 gap-2">
                            <label class="flex items-center gap-2 p-3 rounded-xl border border-slate-200 cursor-pointer hover:bg-slate-50 transition">
                                <input type="radio" name="tipe_materi" value="video" checked onchange="toggleTipeInput('tambah', 'video')" class="text-primary focus:ring-primary">
                                <span class="text-xs font-bold text-slate-700"><i class="fas fa-video text-sky-500 mr-1"></i> Video</span>
                            </label>
                            <label class="flex items-center gap-2 p-3 rounded-xl border border-slate-200 cursor-pointer hover:bg-slate-50 transition">
                                <input type="radio" name="tipe_materi" value="dokumen" onchange="toggleTipeInput('tambah', 'dokumen')" class="text-primary focus:ring-primary">
                                <span class="text-xs font-bold text-slate-700"><i class="fas fa-file-pdf text-rose-500 mr-1"></i> PDF</span>
                            </label>
                            <label class="flex items-center gap-2 p-3 rounded-xl border border-slate-200 cursor-pointer hover:bg-slate-50 transition">
                                <input type="radio" name="tipe_materi" value="kuis" onchange="toggleTipeInput('tambah', 'kuis')" class="text-primary focus:ring-primary">
                                <span class="text-xs font-bold text-slate-700"><i class="fas fa-circle-question text-emerald-500 mr-1"></i> Kuis</span>
                            </label>
                        </div>
                    </div>

                    <!-- Tipe Form Input: Video -->
                    <div id="tambah-input-video" class="space-y-1.5">
                        <label class="block text-xs font-bold text-slate-700">Link URL Video / Kode Embed (YouTube & MP4) <span class="text-rose-500">*</span></label>
                        <input type="text" name="url_video" id="tambah-url-video" onblur="validateVideoUrlInput(this)" oninput="validateVideoUrlInput(this, true)" placeholder="https://www.youtube.com/watch?v=... atau tempelkan kode embed <iframe>" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs text-slate-800 focus:outline-none focus:border-primary">
                        <div class="p-2.5 rounded-lg bg-amber-50 border border-amber-200 text-amber-800 text-[11px] leading-relaxed flex items-start gap-2">
                            <i class="fas fa-triangle-exclamation text-amber-600 mt-0.5 shrink-0"></i>
                            <span><strong>PENTING:</strong> Anda bisa langsung menempelkan tautan YouTube biasa ATAU kode embed <code>&lt;iframe&gt;</code>. Sistem akan otomatis membersihkannya agar video dapat diputar langsung di aplikasi siswa.</span>
                        </div>
                    </div>

                    <!-- Tipe Form Input: Dokumen PDF -->
                    <div id="tambah-input-dokumen" class="space-y-1 hidden">
                        <label class="block text-xs font-bold text-slate-700">Berkas Dokumen PDF <span class="text-rose-500">*</span></label>
                        <input type="file" name="file_pdf" id="tambah-file-pdf" accept="application/pdf,.pdf" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs text-slate-800 focus:outline-none focus:border-primary">
                        <p class="text-[10px] text-slate-400">Format wajib .pdf, batas ukuran maksimal 10 MB.</p>
                    </div>

                    <!-- Tipe Form Input: Kuis -->
                    <div id="tambah-input-kuis" class="space-y-3 hidden bg-emerald-50/50 p-4 rounded-xl border border-emerald-200">
                        <div class="flex items-center justify-between">
                            <span class="text-xs font-bold text-emerald-800">
                                <i class="fas fa-circle-info mr-1"></i> Pilih Cara Menyusun Kuis
                            </span>
                        </div>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                            <label class="flex items-start gap-2 p-3 rounded-xl border border-emerald-200 bg-white cursor-pointer">
                                <input type="radio" name="metode_kuis" value="manual" checked onchange="toggleMetodeKuis('manual')" class="mt-0.5 text-primary focus:ring-primary">
                                <span>
                                    <span class="block text-xs font-bold text-slate-800">Susun manual</span>
                                    <span class="block text-[10px] text-slate-500 mt-1">Buat kartu Pilihan Ganda dan Essay di Bank Soal.</span>
                                </span>
                            </label>
                            <label class="flex items-start gap-2 p-3 rounded-xl border border-emerald-200 bg-white cursor-pointer">
                                <input type="radio" name="metode_kuis" value="import" onchange="toggleMetodeKuis('import')" class="mt-0.5 text-primary focus:ring-primary">
                                <span>
                                    <span class="block text-xs font-bold text-slate-800">Import Excel / CSV</span>
                                    <span class="block text-[10px] text-slate-500 mt-1">Gunakan template soal Pilihan Ganda yang tersedia.</span>
                                </span>
                            </label>
                        </div>
                        <div id="tambah-import-kuis" class="hidden space-y-2">
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1">File Excel / CSV (.xlsx, .xls, .csv) <span class="text-rose-500">*</span></label>
                                <input type="file" name="file_excel" id="tambah-file-excel" accept=".xlsx, .xls, .csv, application/vnd.openxmlformats-officedocument.spreadsheetml.sheet, application/vnd.ms-excel, text/csv" onchange="validateExcelFileOnly(this)" class="w-full px-3 py-2 bg-white border border-emerald-300 rounded-xl text-xs text-slate-800 focus:outline-none focus:border-primary">
                                <p class="text-[10px] text-slate-500 mt-1">Maksimal 50 soal per kuis. File selain Excel/CSV ditolak.</p>
                            </div>
                            <a href="{{ route('guru.quiz.template.download') }}" class="inline-flex text-[11px] font-bold text-primary hover:underline items-center gap-1">
                                <i class="fas fa-download"></i> Unduh Template Excel (.xlsx)
                            </a>
                        </div>

                        {{-- Composer soal manual: muncul di bawah pilihan saat metode manual dipilih --}}
                        <div id="tambah-soal-manual" class="hidden space-y-3 border-t border-emerald-200 pt-3">
                            <p class="text-[11px] font-bold text-emerald-800">
                                <i class="fas fa-list-ol mr-1"></i> Buat soal langsung di sini (Pilihan Ganda & Essay)
                            </p>
                            @include('guru.quiz._komposer_soal_manual', [
                                'komposerKey' => 'tambah',
                                'initialCount' => 1,
                                'initialTotal' => 10,
                                'showSubmit' => false,
                                'autoApply' => true,
                            ])
                        </div>
                    </div>

                    <!-- Deskripsi / Catatan Tambahan -->
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Keterangan / Catatan Materi (Opsional)</label>
                        <textarea name="isi_materi" rows="2" placeholder="Petunjuk pengerjaan atau ringkasan..." class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs text-slate-800 focus:outline-none focus:border-primary"></textarea>
                    </div>

                    <div class="flex justify-end pt-2">
                        <button type="submit" class="px-5 py-2.5 bg-primary hover:bg-primary-hover text-white text-xs font-bold rounded-xl shadow-sm transition">
                            Simpan Konten Materi
                        </button>
                    </div>
                </form>
            </div>
