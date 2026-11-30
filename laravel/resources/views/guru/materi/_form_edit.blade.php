            <!-- ================= TAB 2: EDIT ================= -->
            <div id="tab-content-edit" class="space-y-5 hidden">
                <!-- Cascading Search Materi Eksisting PRD 4.2.B -->
                <div class="bg-slate-50 p-4 rounded-xl border border-slate-200 space-y-3">
                    <span class="text-xs font-bold text-slate-700 block">1. Cari Materi yang Ingin Diedit:</span>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block text-[11px] text-slate-500 mb-1">Pilih Mapel</label>
                            <select id="edit-filter-mapel" onchange="loadBabsForSelect(this.value, 'edit-filter-bab', 'edit-filter-subbab', 'edit-filter-materi')" class="w-full px-2.5 py-2 bg-white border border-slate-200 rounded-xl text-xs text-slate-800 focus:outline-none focus:border-primary">
                                <option value="">-- Pilih Mapel --</option>
                                @forelse($mapelAmpuanModal as $m)
                                    <option value="{{ $m->id_mapel }}">{{ $m->nama_mapel }}</option>
                                @empty
                                    <option value="" disabled>Belum ada mata pelajaran yang Anda ampu</option>
                                @endforelse
                            </select>
                        </div>
                        <div>
                            <label class="block text-[11px] text-slate-500 mb-1">Pilih Bab</label>
                            <select id="edit-filter-bab" onchange="loadSubBabsForSelect(this.value, 'edit-filter-subbab', 'edit-filter-materi')" class="w-full px-2.5 py-2 bg-white border border-slate-200 rounded-xl text-xs text-slate-800 focus:outline-none focus:border-primary">
                                <option value="">-- Pilih Mapel Dahulu --</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-[11px] text-slate-500 mb-1">Pilih Sub-Bab</label>
                            <select id="edit-filter-subbab" onchange="loadMaterisForSelect(this.value, 'edit-filter-materi')" class="w-full px-2.5 py-2 bg-white border border-slate-200 rounded-xl text-xs text-slate-800 focus:outline-none focus:border-primary">
                                <option value="">-- Pilih Bab Dahulu --</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-[11px] text-slate-500 mb-1">Pilih Materi Target</label>
                            <select id="edit-filter-materi" onchange="fetchAndPopulateEditMateri(this.value)" class="w-full px-2.5 py-2 bg-white border border-primary rounded-xl text-xs font-bold text-slate-800 focus:outline-none focus:ring-1 focus:ring-primary">
                                <option value="">-- Pilih Sub-Bab Dahulu --</option>
                            </select>
                        </div>
                    </div>
                </div>

                <!-- Form Edit Dinamis Menyesuaikan Tipe Terpilih -->
                <form id="form-edit-materi" action="" method="POST" enctype="multipart/form-data" onsubmit="return validateFormMateri(this, 'edit-judul-materi')" class="space-y-4 hidden">
                    @csrf
                    @method('PUT')

                    <input type="hidden" name="tipe_materi" id="edit-materi-tipe-hidden">

                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Judul / Nama Materi (Video / PDF / Kuis) <span class="text-rose-500">*</span></label>
                        <input type="text" name="judul_materi" id="edit-judul-materi" required maxlength="100" oninput="sanitizeInputAlphanumeric(this, 'counter-edit-materi')" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs text-slate-800 focus:outline-none focus:border-primary">
                        <div class="flex items-center justify-between mt-1 text-[10px]">
                            <span class="text-slate-500"><i class="fas fa-shield-halved mr-1 text-primary"></i>Hanya huruf, angka, dan spasi (tanpa simbol).</span>
                            <span id="counter-edit-materi" class="font-bold text-slate-600">0/100</span>
                        </div>
                    </div>

                    <!-- Edit Video UI -->
                    <div id="edit-container-video" class="space-y-2 hidden">
                        <label class="block text-xs font-bold text-slate-700">Link Video Saat Ini</label>
                        <div class="p-3 bg-slate-50 rounded-xl border border-slate-200 text-xs text-slate-700 break-all flex items-center justify-between">
                            <span id="edit-current-video-url" class="truncate mr-2 font-mono text-[11px]">-</span>
                        </div>
                        <label class="block text-xs font-bold text-slate-700 mt-2">Ganti URL Video / Kode Embed (YouTube & MP4)</label>
                        <input type="text" name="url_video" id="edit-new-video-url" onblur="validateVideoUrlInput(this)" oninput="validateVideoUrlInput(this, true)" placeholder="https://www.youtube.com/watch?v=... atau tempelkan kode embed <iframe>" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs text-slate-800 focus:outline-none focus:border-primary">
                        <div class="p-2.5 rounded-lg bg-amber-50 border border-amber-200 text-amber-800 text-[11px] leading-relaxed flex items-start gap-2">
                            <i class="fas fa-triangle-exclamation text-amber-600 mt-0.5 shrink-0"></i>
                            <span>Hanya menerima link YouTube resmi atau file video langsung .mp4. Jika video YouTube dibatasi penyematannya oleh pemilik, siswa tetap dapat menonton melalui tombol <strong>Buka di YouTube</strong>. Link Google Drive dilarang.</span>
                        </div>
                    </div>

                    <!-- Edit Dokumen UI -->
                    <div id="edit-container-dokumen" class="space-y-2 hidden">
                        <label class="block text-xs font-bold text-slate-700">Berkas Dokumen PDF Saat Ini</label>
                        <div class="p-3 bg-slate-50 rounded-xl border border-slate-200 text-xs flex items-center justify-between">
                            <span id="edit-current-pdf-name" class="text-slate-700 font-medium">PDF Terunggah</span>
                            <a id="edit-current-pdf-link" href="#" target="_blank" class="text-xs font-bold text-primary hover:underline flex items-center gap-1">
                                <i class="fas fa-eye"></i> Lihat PDF
                            </a>
                        </div>
                        <label class="block text-xs font-bold text-slate-700 mt-2">Unggah PDF Pengganti (Opsional, Max 10MB)</label>
                        <input type="file" name="file_pdf" accept="application/pdf,.pdf" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs text-slate-800 focus:outline-none focus:border-primary">
                    </div>

                    <!-- Edit Kuis UI -->
                    <div id="edit-container-kuis" class="space-y-3 hidden">
                        <div class="p-4 bg-emerald-50 rounded-xl border border-emerald-200">
                            <h5 class="text-xs font-bold text-emerald-800 mb-1">Informasi Kuis</h5>
                            <p class="text-xs text-slate-600" id="edit-current-quiz-info">Memuat data kuis...</p>
                            <div class="mt-3 flex gap-2">
                                <a id="edit-btn-bank-soal" href="#" class="px-3 py-1.5 bg-primary text-white rounded-lg text-xs font-bold">
                                    <i class="fas fa-tasks mr-1"></i> Buka Bank Soal
                                </a>
                                <a href="{{ route('guru.quiz.template.download') }}" class="px-3 py-1.5 bg-white border border-slate-200 text-slate-700 rounded-lg text-xs font-bold hover:bg-slate-50">
                                    <i class="fas fa-download mr-1"></i> Download Template Excel (.xlsx)
                                </a>
                            </div>
                        </div>

                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Timpa / Tambah Bank Soal dengan File Excel / CSV Baru:</label>
                            <input type="file" name="file_excel" id="edit-file-excel" accept=".xlsx, .xls, .csv, application/vnd.openxmlformats-officedocument.spreadsheetml.sheet, application/vnd.ms-excel, text/csv" onchange="validateExcelFileOnly(this)" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs text-slate-800 focus:outline-none focus:border-primary">
                            <p class="text-[10px] text-slate-400 mt-1">Menerima format spreadsheet Excel (.xlsx, .xls) atau CSV (.csv). Format file lainnya ditolak.</p>
                        </div>
                    </div>

                    <!-- Keterangan -->
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Keterangan / Deskripsi</label>
                        <textarea name="isi_materi" id="edit-isi-materi" rows="2" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs text-slate-800 focus:outline-none focus:border-primary"></textarea>
                    </div>

                    <div class="flex justify-between items-center pt-3 border-t border-slate-100">
                        <span id="edit-loading-hint" class="text-xs text-slate-400 italic hidden">Menyimpan...</span>
                        <div class="flex justify-end gap-2 w-full">
                            <button type="button" onclick="closeModalAction()" class="px-4 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold rounded-xl transition">
                                Batal
                            </button>
                            <button type="submit" class="px-5 py-2 bg-primary hover:bg-primary-hover text-white text-xs font-bold rounded-xl shadow-sm transition">
                                Simpan Perubahan Materi
                            </button>
                        </div>
                    </div>
                </form>

                <div id="edit-empty-placeholder" class="p-8 text-center bg-slate-50 rounded-xl border border-dashed border-slate-200 text-slate-400 text-xs">
                    <i class="fas fa-magnifying-glass text-2xl mb-2 text-slate-300"></i>
                    <p>Silakan pilih Mapel, Bab, Sub-Bab, dan Materi di atas untuk mulai mengedit.</p>
                </div>
            </div>

        </div>
    </div>
</div>
