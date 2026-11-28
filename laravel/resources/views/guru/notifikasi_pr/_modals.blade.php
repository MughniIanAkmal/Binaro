<!-- MODAL 1: TAMBAH PR -->
<div id="modal-create-pr" class="fixed inset-0 z-50 bg-slate-900/60 backdrop-blur-sm hidden flex items-center justify-center p-4">
    <div class="bg-white w-full max-w-4xl rounded-2xl shadow-2xl border border-slate-100 overflow-hidden transform transition-all animate-scale-up flex flex-col max-h-[90vh]">
        <!-- Modal Header -->
        <div class="bg-primary px-6 py-4 text-white flex items-center justify-between shrink-0">
            <h3 class="font-bold text-sm flex items-center gap-2">
                <i class="fas fa-book-open text-sky-300"></i> Tambah Pekerjaan Rumah (PR) Baru
            </h3>
            <button onclick="closeCreateModal()" class="text-white/70 hover:text-white text-lg">
                <i class="fas fa-times"></i>
            </button>
        </div>
        <!-- Modal Body (Scrollable) -->
        <div class="p-6 overflow-y-auto flex-1 space-y-6">
            <form action="{{ route('guru.notifikasi_pr.store') }}" method="POST" id="form-create-pr-modal" onsubmit="return validateBeforeSubmit()" novalidate>
                @csrf

                <!-- Card 1: Informasi Tugas PR -->
                <div class="space-y-5">
                    <div class="flex items-center gap-3 pb-3 border-b border-slate-100">
                        <div class="w-9 h-9 rounded-xl bg-sky-50 text-primary flex items-center justify-center font-bold text-sm">
                            <i class="fas fa-book-open"></i>
                        </div>
                        <div>
                            <h2 class="text-sm font-bold text-slate-900">Rincian Pekerjaan Rumah (PR)</h2>
                            <p class="text-[11px] text-slate-400">Isi judul tugas, pilih mata pelajaran, dan tentukan batas pengumpulannya.</p>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <!-- Judul PR -->
                        <div class="md:col-span-2">
                            <label for="modal-nama_pr" class="block text-xs font-bold text-slate-700 mb-1">
                                Judul / Nama Tugas PR <span class="text-rose-500">*</span>
                            </label>
                            <input type="text" name="nama_pr" id="modal-nama_pr" value="" required maxlength="100"
                                   oninput="this.value = this.value.replace(/[^a-zA-Z0-9\s\-_.,()]/g, ''); document.getElementById('counter-pr-nama').textContent = this.value.length + '/100'; updateLivePreview();"
                                   placeholder="Contoh: Latihan Soal Cerita Operasi Hitung Campuran"
                                   class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-xs font-semibold text-slate-800 focus:outline-none focus:border-primary">
                            <div class="flex items-center justify-between mt-1 text-[10px]">
                                <span class="text-slate-500"><i class="fas fa-shield-halved mr-1 text-primary"></i>Hanya huruf, angka, spasi, dan tanda baca (- . , _ ()). Simbol dilarang.</span>
                                <span id="counter-pr-nama" class="font-bold text-slate-600">0/100</span>
                            </div>
                        </div>

                        <!-- Mata Pelajaran -->
                        <div>
                            <label for="modal-id_mapel" class="block text-xs font-bold text-slate-700 mb-1">
                                Mata Pelajaran <span class="text-rose-500">*</span>
                            </label>
                            <select name="id_mapel" id="modal-id_mapel" required onchange="updateLivePreview()"
                                    class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-xs font-semibold text-slate-800 focus:outline-none focus:border-primary">
                                <option value="">-- Pilih Mata Pelajaran --</option>
                                @foreach($mapels as $mapel)
                                    <option value="{{ $mapel->id_mapel }}">{{ $mapel->nama_mapel }}</option>
                                @endforeach
                            </select>
                        </div>

                        <!-- Tanggal & Jam Pengumpulan -->
                        <div class="space-y-2">
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                <div>
                                    <label for="modal-input_tanggal" class="block text-xs font-bold text-slate-700 mb-1">
                                        Batas Waktu Pengumpulan <span class="text-rose-500">*</span>
                                    </label>
                                    <input type="date" id="modal-input_tanggal" name="tanggal_tenggat"
                                           min="{{ date('Y-m-d') }}"
                                           value="{{ $defaultTanggal ?? date('Y-m-d', strtotime('+1 day')) }}" required
                                           onchange="syncDateTimeAndPreview()"
                                           class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-xs font-semibold text-slate-800 focus:outline-none focus:border-primary">
                                </div>

                                <div>
                                    <div class="flex items-center justify-between mb-1">
                                        <label class="text-xs font-bold text-slate-700">Jam Pengumpulan <span class="text-rose-500">*</span></label>
                                        <span class="text-[10px] font-bold text-slate-400">07:00 - 14:00 WIB</span>
                                    </div>
                                    <div class="flex items-center gap-1.5">
                                        <select id="modal-select_jam" onchange="syncDateTimeAndPreview()"
                                                class="w-1/2 px-2.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-xs font-bold text-slate-800 focus:outline-none focus:border-primary">
                                            @for($h = 7; $h <= 14; $h++)
                                                @php $hh = sprintf('%02d', $h); @endphp
                                                <option value="{{ $hh }}" {{ $hh == '07' ? 'selected' : '' }}>{{ $hh }}</option>
                                            @endfor
                                        </select>
                                        <span class="font-extrabold text-slate-400">:</span>
                                        <select id="modal-select_menit" onchange="syncDateTimeAndPreview()"
                                                class="w-1/2 px-2.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-xs font-bold text-slate-800 focus:outline-none focus:border-primary">
                                            @foreach(['00', '05', '10', '15', '20', '25', '30', '35', '40', '45', '50', '55'] as $mm)
                                                <option value="{{ $mm }}" {{ $mm == '30' ? 'selected' : '' }}>{{ $mm }}</option>
                                            @endforeach
                                        </select>
                                        <span class="px-2 py-2.5 bg-slate-100 text-slate-600 font-extrabold text-[11px] rounded-xl border border-slate-200 shrink-0">WIB</span>
                                    </div>
                                </div>
                            </div>

                            <input type="hidden" name="tgl_tenggat" id="modal-tgl_tenggat" value="">

                            <div class="text-[11px] text-slate-500 bg-slate-50 p-2.5 rounded-xl border border-slate-200 flex items-center gap-2">
                                <i class="fas fa-school text-primary shrink-0"></i>
                                <span><strong>Jam Operasi Sekolah:</strong> Pukul <strong>07:00 - 14:00 WIB</strong> (Hari Minggu libur). Tidak dapat memilih hari dan jam yang sudah lewat.</span>
                            </div>

                            <div id="modal-alert-tenggat-warning" class="hidden p-3 bg-rose-50 border border-rose-200 text-rose-700 text-xs rounded-xl flex items-center gap-2">
                                <i class="fas fa-triangle-exclamation text-rose-500 text-sm shrink-0"></i>
                                <span id="modal-alert-tenggat-text" class="font-medium"></span>
                            </div>
                        </div>

                        <!-- Deskripsi -->
                        <div class="md:col-span-2">
                            <label for="modal-deskripsi" class="block text-xs font-bold text-slate-700 mb-1">
                                Deskripsi & Petunjuk Pengerjaan
                            </label>
                            <textarea name="deskripsi" id="modal-deskripsi" rows="3" maxlength="1000"
                                      placeholder="Tuliskan petunjuk pengerjaan tugas, nomor halaman buku paket, atau instruksi khusus untuk siswa..."
                                      class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-xs text-slate-800 focus:outline-none focus:border-primary"></textarea>
                        </div>
                    </div>
                </div>

                <!-- Card 2: Pengaturan Notifikasi Siswa -->
                <div class="space-y-4">
                    <div class="flex items-center justify-between pb-3 border-b border-slate-100 flex-wrap gap-2">
                        <div class="flex items-center gap-3">
                            <div class="w-9 h-9 rounded-xl bg-amber-50 text-amber-600 flex items-center justify-center font-bold text-sm">
                                <i class="fas fa-paper-plane"></i>
                            </div>
                            <div>
                                <h2 class="text-sm font-bold text-slate-900">Pengiriman Pemberitahuan ke Siswa</h2>
                                <p class="text-[11px] text-slate-400">Siswa akan menerima pesan pemberitahuan langsung di akun portal mereka.</p>
                            </div>
                        </div>

                        <label class="relative inline-flex items-center cursor-pointer">
                            <input type="checkbox" name="kirim_notifikasi" id="modal-kirim_notifikasi" value="1" checked onchange="toggleNotifSection(this.checked)" class="sr-only peer">
                            <div class="w-11 h-6 bg-slate-200 peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-slate-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-primary"></div>
                            <span class="ml-2.5 text-xs font-bold text-slate-700">Beritahu Siswa Sekarang</span>
                        </label>
                    </div>

                    <div id="modal-notif-settings-body" class="space-y-4">
                        <!-- Target Penerima -->
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1.5">Siapa yang ingin di beri tahu?</label>
                            <div class="grid grid-cols-1 sm:grid-cols-3 gap-2.5">
                                <label class="border-2 border-primary/30 bg-sky-50/50 rounded-xl p-3 flex items-center gap-2.5 cursor-pointer hover:bg-sky-50 transition" id="modal-lbl-target-semua">
                                    <input type="radio" name="target_tipe" value="semua" checked onchange="handleTargetChange(this.value)" class="text-primary">
                                    <div>
                                        <div class="font-bold text-slate-900 text-xs">Semua Siswa</div>
                                        <div class="text-[10px] text-slate-500">Kirim pesan ke seluruh siswa</div>
                                    </div>
                                </label>
                                <label class="border border-slate-200 rounded-xl p-3 flex items-center gap-2.5 cursor-pointer hover:bg-slate-50 transition" id="modal-lbl-target-kelas">
                                    <input type="radio" name="target_tipe" value="kelas" onchange="handleTargetChange(this.value)" class="text-primary">
                                    <div>
                                        <div class="font-bold text-slate-900 text-xs">Per Kelas</div>
                                        <div class="text-[10px] text-slate-500">Pilih kelas tertentu saja</div>
                                    </div>
                                </label>
                                <label class="border border-slate-200 rounded-xl p-3 flex items-center gap-2.5 cursor-pointer hover:bg-slate-50 transition" id="modal-lbl-target-siswa">
                                    <input type="radio" name="target_tipe" value="siswa" onchange="handleTargetChange(this.value)" class="text-primary">
                                    <div>
                                        <div class="font-bold text-slate-900 text-xs">Siswa Tertentu</div>
                                        <div class="text-[10px] text-slate-500">Centang siswa satu per satu</div>
                                    </div>
                                </label>
                            </div>
                        </div>

                        <!-- Dropdown Pilih Kelas -->
                        <div id="modal-target-kelas-container" class="hidden">
                            <label class="block text-xs font-bold text-slate-700 mb-1">Pilih Kelas <span class="text-rose-500">*</span></label>
                            <select name="target_kelas" id="modal-target_kelas" class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-xs font-semibold text-slate-800 focus:outline-none focus:border-primary">
                                <option value="">-- Pilih Kelas --</option>
                                @foreach($kelas as $k)
                                    <option value="{{ $k->id_rooms }}">{{ $k->pararel }} ({{ $k->siswas_count }} Siswa)</option>
                                @endforeach
                            </select>
                        </div>

                        <!-- Multi-select Siswa -->
                        <div id="modal-target-siswa-container" class="hidden space-y-1.5">
                            <label class="block text-xs font-bold text-slate-700">Pilih Siswa <span class="text-rose-500">*</span></label>
                            <div class="max-h-48 overflow-y-auto border border-slate-200 rounded-xl p-2.5 space-y-1 bg-slate-50">
                                @foreach($siswas as $s)
                                <label class="flex items-center gap-2.5 p-1.5 hover:bg-white rounded-lg text-xs cursor-pointer">
                                    <input type="checkbox" name="target_siswa[]" value="{{ $s->id_siswa }}" class="rounded text-primary">
                                    <span class="font-bold text-slate-800">{{ $s->nm_siswa }}</span>
                                    <span class="text-[10px] text-slate-400">NISN: {{ $s->nisn }} &bull; {{ $s->kelas->pararel ?? 'Siswa' }}</span>
                                </label>
                                @endforeach
                            </div>
                        </div>

                        <!-- Kustomisasi Pesan -->
                        <div>
                            <div class="flex items-center justify-between mb-1">
                                <label for="modal-pesan_kustom" class="text-xs font-bold text-slate-700">Isi Pesan yang Akan Dikirim ke Siswa</label>
                                <button type="button" onclick="resetDefaultPesan()" class="text-[10px] font-bold text-primary hover:underline">
                                    <i class="fas fa-magic mr-1"></i> Gunakan Format Otomatis
                                </button>
                            </div>
                            <textarea name="pesan_kustom" id="modal-pesan_kustom" rows="3"
                                      class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-xs text-slate-800 focus:outline-none focus:border-primary"
                                      placeholder="Ketik pesan pemberitahuan Anda sendiri, atau gunakan format otomatis di bawah..."></textarea>
                        </div>

                        <!-- Live Preview -->
                        <div class="p-4 bg-gradient-to-r from-amber-50 to-orange-50 border border-amber-200 rounded-xl text-xs space-y-2">
                            <div class="flex items-center gap-2 font-bold text-amber-900 text-[11px] uppercase tracking-wider">
                                <i class="fas fa-mobile-alt"></i> Contoh Pesan yang Diterima Siswa:
                            </div>
                            <div class="bg-white p-3 rounded-lg border border-amber-200/80 shadow-xs space-y-1">
                                <div class="flex items-center justify-between">
                                    <span class="text-[10px] font-extrabold text-primary" id="modal-preview-tag-mapel">Matematika</span>
                                    <span class="text-[10px] text-slate-400">Baru Saja</span>
                                </div>
                                <p class="text-xs font-medium text-slate-800 leading-relaxed" id="modal-preview-text-body">
                                    Halo! Ada tugas baru nih — '...'. Yuk segera disusul sesuai batas waktunya! 📚
                                </p>
                            </div>
                        </div>
                    </div>
                </div>
            </form>
        </div>

        <!-- Modal Footer -->
        <div class="px-6 py-4 border-t border-slate-100 flex items-center justify-end gap-3 shrink-0">
            <button type="button" onclick="closeCreateModal()" class="px-5 py-2.5 border border-slate-200 text-slate-700 rounded-xl text-xs font-bold hover:bg-slate-50 transition">
                Batal
            </button>
            <button type="button" onclick="document.getElementById('form-create-pr-modal').requestSubmit()" class="px-6 py-2.5 bg-primary hover:bg-primary-hover text-white rounded-xl text-xs font-extrabold shadow-md hover:shadow-lg transition flex items-center gap-2">
                <i class="fas fa-save"></i>
                <span id="modal-btn-submit-text">Simpan dan Beritahu Siswa</span>
            </button>
        </div>
    </div>
</div>

<!-- MODAL 2: DETAIL PESAN NOTIFIKASI -->
<div id="modal-detail-pesan" class="fixed inset-0 z-50 bg-slate-900/60 backdrop-blur-sm hidden flex items-center justify-center p-4">
    <div class="bg-white w-full max-w-md rounded-2xl shadow-2xl border border-slate-100 overflow-hidden transform transition-all animate-scale-up">
        <div class="bg-slate-800 px-6 py-4 text-white flex items-center justify-between">
            <h3 class="font-bold text-sm flex items-center gap-2">
                <i class="fas fa-envelope-open-text text-amber-400"></i> Detail Notifikasi Terkirim
            </h3>
            <button onclick="document.getElementById('modal-detail-pesan').classList.add('hidden')" class="text-white/70 hover:text-white text-lg">
                <i class="fas fa-times"></i>
            </button>
        </div>
        <div class="p-6 space-y-4 text-xs">
            <div class="bg-slate-50 p-3.5 rounded-xl border border-slate-200 space-y-1.5">
                <div class="flex justify-between">
                    <span class="text-slate-400">Penerima:</span>
                    <span id="detail-siswa" class="font-bold text-slate-800"></span>
                </div>
                <div class="flex justify-between">
                    <span class="text-slate-400">Tugas PR:</span>
                    <span id="detail-pr" class="font-bold text-primary"></span>
                </div>
                <div class="flex justify-between">
                    <span class="text-slate-400">Waktu Kirim:</span>
                    <span id="detail-waktu" class="font-semibold text-slate-700"></span>
                </div>
                <div class="flex justify-between">
                    <span class="text-slate-400">Status Keterbacaan:</span>
                    <span id="detail-status" class="font-bold"></span>
                </div>
            </div>

            <div>
                <label class="block font-bold text-slate-700 mb-1">Isi Pesan:</label>
                <div id="detail-pesan-body" class="p-3.5 bg-amber-50/50 border border-amber-200 rounded-xl text-slate-800 leading-relaxed whitespace-pre-wrap"></div>
            </div>

            <div class="text-right pt-2">
                <button type="button" onclick="document.getElementById('modal-detail-pesan').classList.add('hidden')"
                        class="px-4 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold rounded-xl text-xs transition">
                    Tutup
                </button>
            </div>
        </div>
    </div>
</div>

<!-- MODAL 3: DAFTAR SISWA PENERIMA PER BATCH -->
<div id="modal-daftar-siswa" class="fixed inset-0 z-50 bg-slate-900/60 backdrop-blur-sm hidden flex items-center justify-center p-4">
    <div class="bg-white w-full max-w-lg rounded-2xl shadow-2xl border border-slate-100 overflow-hidden flex flex-col max-h-[90vh]">
        <div class="bg-primary px-6 py-4 text-white flex items-center justify-between shrink-0">
            <div>
                <h3 class="font-bold text-sm flex items-center gap-2">
                    <i class="fas fa-users text-sky-300"></i> <span id="siswa-modal-title">Daftar Siswa Penerima</span>
                </h3>
                <p id="siswa-modal-subtitle" class="text-[11px] text-sky-200 mt-0.5"></p>
            </div>
            <button onclick="document.getElementById('modal-daftar-siswa').classList.add('hidden')" class="text-white/70 hover:text-white text-lg">
                <i class="fas fa-times"></i>
            </button>
        </div>
        <div class="p-4 border-b border-slate-100 shrink-0">
            <div class="relative">
                <i class="fas fa-search absolute left-3 top-2.5 text-slate-400 text-xs"></i>
                <input type="text" id="siswa-modal-search" oninput="filterSiswaModal()" placeholder="Cari nama / NISN..."
                    class="w-full pl-8 pr-3 py-2 text-xs bg-slate-50 border border-slate-200 rounded-xl text-slate-700 focus:outline-none focus:border-primary">
            </div>
        </div>
        <div class="p-4 overflow-y-auto flex-1">
            <ul id="siswa-modal-list" class="divide-y divide-slate-100"></ul>
        </div>
        <div class="p-4 border-t border-slate-100 text-right shrink-0">
            <button type="button" onclick="document.getElementById('modal-daftar-siswa').classList.add('hidden')"
                class="px-4 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold rounded-xl text-xs transition">
                Tutup
            </button>
        </div>
    </div>
</div>
