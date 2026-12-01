<!-- MODAL TAMBAH SOAL -->
<div id="modal-tambah-soal" class="fixed inset-0 bg-slate-900/50 backdrop-blur-xs z-50 hidden flex items-center justify-center p-4 overflow-y-auto">
    <div class="bg-white rounded-2xl shadow-xl max-w-2xl w-full p-6 border border-slate-200 my-8">
        <div class="flex items-center justify-between pb-3 border-b border-slate-100 mb-4">
            <div class="flex items-center gap-2">
                <span class="w-7 h-7 rounded-lg bg-primary/10 text-primary flex items-center justify-center font-bold text-xs"><i class="fas fa-plus"></i></span>
                <h3 class="text-sm font-bold text-slate-900">Tambah Soal Ujian Baru</h3>
            </div>
            <button onclick="closeModal('modal-tambah-soal')" class="text-slate-400 hover:text-slate-600"><i class="fas fa-times"></i></button>
        </div>

        <form action="{{ route('guru.ujian.soal.store', $quiz->id_quiz) }}" method="POST" enctype="multipart/form-data" id="form-tambah-soal" class="space-y-4">
            @csrf

            <!-- Info Batas Bobot Soal -->
            <div class="p-3 bg-gradient-to-r from-slate-50 to-sky-50 rounded-xl border border-slate-200 flex items-center justify-between text-xs">
                <div class="flex items-center gap-2">
                    <span class="w-6 h-6 rounded-md bg-primary text-white flex items-center justify-center text-[11px] font-bold">
                        <i class="fas fa-scale-balanced"></i>
                    </span>
                    <span class="text-slate-700">Total Bobot Saat Ini: <strong>{{ $totalBobot }} / 100 Poin</strong></span>
                </div>
                <div>
                    @if($totalBobot >= 100)
                        <span class="px-2 py-0.5 rounded-full text-[10px] font-extrabold bg-emerald-100 text-emerald-800 border border-emerald-200">
                            Limit 100 Poin Tercapai
                        </span>
                    @else
                        <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-sky-100 text-sky-800 border border-sky-200">
                            Sisa: {{ 100 - $totalBobot }} Poin
                        </span>
                    @endif
                </div>
            </div>

            @if($totalBobot >= 100)
            <div class="p-3 bg-amber-50 border border-amber-300 rounded-xl text-xs text-amber-900 flex items-start gap-2">
                <i class="fas fa-triangle-exclamation text-amber-600 mt-0.5 text-sm shrink-0"></i>
                <p>Total bobot ujian sudah mencapai <strong>100 Poin</strong>. Kurangi bobot soal yang sudah ada terlebih dahulu sebelum menambah butir soal baru.</p>
            </div>
            @endif

            <div id="add-modal-bobot-alert" class="hidden p-3 bg-rose-50 border border-rose-300 rounded-xl text-xs text-rose-900 flex items-start gap-2">
                <i class="fas fa-circle-exclamation text-rose-600 mt-0.5 text-sm shrink-0"></i>
                <p id="add-modal-alert-text"></p>
            </div>

            <!-- Bobot Nilai & Tingkat Kesulitan -->
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 bg-slate-50 p-3 rounded-xl border border-slate-200">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-bold text-slate-700">Bobot Nilai:</span>
                    <div class="flex items-center gap-1.5">
                        <input type="number" id="add-bobot-nilai" name="bobot_nilai" value="{{ min(10, max(1, 100 - $totalBobot)) }}" min="1" max="100" required oninput="handleModalAddBobot(this)" class="w-16 px-2 py-1 text-xs font-bold text-center border border-slate-300 rounded-lg bg-white focus:outline-none focus:border-primary">
                        <span class="text-xs text-slate-500 font-semibold">Poin</span>
                    </div>
                </div>
                <div class="flex items-center justify-between sm:justify-end gap-2">
                    <span class="text-xs font-bold text-slate-700">Tingkat Kesulitan:</span>
                    <select name="tingkat_kesulitan" class="px-2.5 py-1 text-xs font-bold bg-white border border-slate-300 rounded-lg focus:outline-none focus:border-primary">
                        <option value="mudah"><i class="fas fa-circle text-emerald-500"></i>  Mudah</option>
                        <option value="sedang" selected><i class="fas fa-circle text-amber-400"></i>  Sedang</option>
                        <option value="sulit"><i class="fas fa-circle text-rose-500"></i>  Sulit</option>
                    </select>
                </div>
            </div>

            <!-- Teks Pertanyaan -->
            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1">Pertanyaan Soal <span class="text-rose-500">*</span></label>
                <textarea name="pertanyaan" rows="3" required maxlength="2000" placeholder="Tuliskan pertanyaan ujian secara lengkap (maksimal 2000 karakter)..." class="w-full px-3 py-2 text-xs bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:border-primary focus:bg-white transition"></textarea>
            </div>

            <label class="block text-xs font-bold text-slate-700">Tipe Soal
                <select name="tipe_soal" class="question-type-select mt-1 rounded-lg border border-slate-200 bg-white px-3 py-2 text-xs" onchange="toggleTipeSoal(this)">
                    <option value="pilihan_ganda">Pilihan Ganda</option>
                    <option value="essay">Essay</option>
                </select>
            </label>

            <!-- Upload Gambar Pendukung (Opsional) -->
            <div class="bg-slate-50 p-3 rounded-xl border border-slate-200">
                <label class="block text-xs font-bold text-slate-700 mb-1">
                    <i class="far fa-image text-slate-400 mr-1"></i> Gambar Pendukung Soal <span class="text-slate-400 font-normal">(Opsional)</span>
                </label>
                <input type="file" name="gambar" accept="image/png,image/jpeg,image/jpg,image/webp,image/gif" class="text-xs text-slate-500 file:mr-3 file:py-1 file:px-2.5 file:rounded-lg file:border-0 file:text-[11px] file:font-semibold file:bg-white file:text-slate-700 hover:file:bg-slate-100 cursor-pointer" onchange="previewImage(this, 'preview-modal-add')">
                <div id="preview-modal-add" class="mt-2 hidden">
                    <img src="" alt="Preview Gambar" class="max-h-36 rounded-lg border border-slate-200 object-contain">
                </div>
            </div>

            <!-- Opsi Jawaban A, B, C, D dan Kunci Jawaban -->
            <div class="space-y-2 question-options-container">
                <label class="block text-xs font-bold text-slate-700">Pilihan Jawaban & Tandai Kunci Jawaban yang Benar <span class="text-rose-500">*</span></label>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                    @foreach(['A', 'B', 'C', 'D'] as $huruf)
                    <div class="flex items-center gap-2 bg-slate-50 p-2.5 rounded-xl border border-slate-200 focus-within:border-primary focus-within:bg-white">
                        <label class="flex items-center gap-1.5 cursor-pointer shrink-0">
                            <input type="radio" name="kunci_jawaban" value="{{ $huruf }}" {{ $huruf === 'A' ? 'checked' : '' }} class="text-emerald-600 focus:ring-0">
                            <span class="w-5 h-5 rounded-full bg-slate-200 text-slate-700 text-[10px] font-bold flex items-center justify-center">{{ $huruf }}</span>
                        </label>
                        <input type="text" name="opsi_{{ strtolower($huruf) }}" required maxlength="255" placeholder="Pilihan {{ $huruf }}" class="w-full text-xs border-0 bg-transparent focus:ring-0 p-0 text-slate-800">
                    </div>
                    @endforeach
                </div>
                <p class="text-[10px] text-slate-400 italic">Pilih radio button di samping huruf yang merupakan jawaban yang benar.</p>
            </div>

            <!-- Footer Modal -->
            <div class="flex items-center justify-end gap-2.5 pt-3 border-t border-slate-100">
                <button type="button" onclick="closeModal('modal-tambah-soal')" class="px-4 py-2 text-xs font-semibold text-slate-600 hover:bg-slate-100 rounded-xl transition">
                    Batal
                </button>
                <button type="submit" class="px-5 py-2 text-xs font-bold text-white bg-primary hover:bg-primary-hover rounded-xl transition shadow-sm">
                    Simpan Soal
                </button>
            </div>
        </form>
    </div>
</div>

<!-- MODAL EDIT SOAL -->
<div id="modal-edit-soal" class="fixed inset-0 bg-slate-900/50 backdrop-blur-xs z-50 hidden flex items-center justify-center p-4 overflow-y-auto">
    <div class="bg-white rounded-2xl shadow-xl max-w-2xl w-full p-6 border border-slate-200 my-8">
        <div class="flex items-center justify-between pb-3 border-b border-slate-100 mb-4">
            <div class="flex items-center gap-2">
                <span class="w-7 h-7 rounded-lg bg-amber-100 text-amber-800 flex items-center justify-center font-bold text-xs"><i class="fas fa-pen-to-square"></i></span>
                <h3 class="text-sm font-bold text-slate-900">Sunting / Edit Soal Ujian</h3>
            </div>
            <button onclick="closeModal('modal-edit-soal')" class="text-slate-400 hover:text-slate-600"><i class="fas fa-times"></i></button>
        </div>

        <form id="form-edit-soal" method="POST" enctype="multipart/form-data" class="space-y-4">
            @csrf
            @method('PUT')

            <!-- Info Batas Bobot Soal Edit -->
            <div id="edit-modal-bobot-info" class="p-3 bg-gradient-to-r from-slate-50 to-sky-50 rounded-xl border border-slate-200 flex items-center justify-between text-xs">
                <div class="flex items-center gap-2">
                    <span class="w-6 h-6 rounded-md bg-amber-500 text-white flex items-center justify-center text-[11px] font-bold">
                        <i class="fas fa-scale-balanced"></i>
                    </span>
                    <span class="text-slate-700">Total Akumulasi: <strong id="edit-modal-total-calc">{{ $totalBobot }}</strong> <strong>/ 100 Poin</strong></span>
                </div>
                <span id="edit-modal-status-badge" class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-slate-200 text-slate-700">
                    Maks. 100 Poin
                </span>
            </div>
            <div id="edit-modal-bobot-alert" class="hidden p-3 bg-rose-50 border border-rose-300 rounded-xl text-xs text-rose-900 flex items-start gap-2">
                <i class="fas fa-circle-exclamation text-rose-600 mt-0.5 text-base shrink-0"></i>
                <p id="edit-modal-alert-text"></p>
            </div>

            <!-- Bobot Nilai & Tingkat Kesulitan -->
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 bg-slate-50 p-3 rounded-xl border border-slate-200">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-bold text-slate-700">Bobot Nilai:</span>
                    <div class="flex items-center gap-1.5">
                        <input type="number" id="edit-bobot-nilai" name="bobot_nilai" min="1" max="100" required oninput="handleModalEditBobot(this)" class="w-16 px-2 py-1 text-xs font-bold text-center border border-slate-300 rounded-lg bg-white focus:outline-none focus:border-primary">
                        <span class="text-xs text-slate-500 font-semibold">Poin</span>
                    </div>
                </div>
                <div class="flex items-center justify-between sm:justify-end gap-2">
                    <span class="text-xs font-bold text-slate-700">Tingkat Kesulitan:</span>
                    <select id="edit-tingkat-kesulitan" name="tingkat_kesulitan" class="px-2.5 py-1 text-xs font-bold bg-white border border-slate-300 rounded-lg focus:outline-none focus:border-primary">
                        <option value="mudah"><i class="fas fa-circle text-emerald-500"></i>  Mudah</option>
                        <option value="sedang"><i class="fas fa-circle text-amber-400"></i>  Sedang</option>
                        <option value="sulit"><i class="fas fa-circle text-rose-500"></i>  Sulit</option>
                    </select>
                </div>
            </div>

            <!-- Teks Pertanyaan -->
            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1">Pertanyaan Soal <span class="text-rose-500">*</span></label>
                <textarea id="edit-pertanyaan" name="pertanyaan" rows="3" required maxlength="2000" placeholder="Tuliskan pertanyaan ujian secara lengkap (maksimal 2000 karakter)..." class="w-full px-3 py-2 text-xs bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:border-primary focus:bg-white transition"></textarea>
            </div>

            <label class="block text-xs font-bold text-slate-700">Tipe Soal
                <select id="edit-tipe-soal" name="tipe_soal" class="question-type-select mt-1 rounded-lg border border-slate-200 bg-white px-3 py-2 text-xs" onchange="toggleTipeSoal(this)">
                    <option value="pilihan_ganda">Pilihan Ganda</option>
                    <option value="essay">Essay</option>
                </select>
            </label>

            <!-- Gambar Pendukung -->
            <div class="bg-slate-50 p-3 rounded-xl border border-slate-200 space-y-2">
                <label class="block text-xs font-bold text-slate-700 mb-1">
                    <i class="far fa-image text-slate-400 mr-1"></i> Gambar Pendukung Soal <span class="text-slate-400 font-normal">(Opsional)</span>
                </label>

                <!-- Gambar Lama Jika Ada -->
                <div id="container-gambar-lama" class="hidden pb-2 border-b border-slate-200">
                    <p class="text-[10px] text-slate-500 mb-1">Gambar saat ini:</p>
                    <div class="flex items-center gap-3">
                        <img id="img-gambar-lama" src="" alt="Gambar Saat Ini" class="max-h-24 rounded-lg border border-slate-200 object-contain">
                        <label class="flex items-center gap-1.5 text-xs text-rose-600 cursor-pointer font-semibold">
                            <input type="checkbox" name="hapus_gambar" value="1" class="text-rose-600 rounded">
                            <span>Hapus gambar ini</span>
                        </label>
                    </div>
                </div>

                <div>
                    <label class="text-[11px] text-slate-500 block mb-1">Ganti / Unggah Gambar Baru:</label>
                    <input type="file" name="gambar" accept="image/png,image/jpeg,image/jpg,image/webp,image/gif" class="text-xs text-slate-500 file:mr-3 file:py-1 file:px-2.5 file:rounded-lg file:border-0 file:text-[11px] file:font-semibold file:bg-white file:text-slate-700 hover:file:bg-slate-100 cursor-pointer" onchange="previewImage(this, 'preview-modal-edit')">
                </div>
                <div id="preview-modal-edit" class="mt-2 hidden">
                    <img src="" alt="Preview Gambar Baru" class="max-h-36 rounded-lg border border-slate-200 object-contain">
                </div>
            </div>

            <!-- Opsi Jawaban A, B, C, D dan Kunci Jawaban -->
            <div class="space-y-2 question-options-container">
                <label class="block text-xs font-bold text-slate-700">Pilihan Jawaban & Tandai Kunci Jawaban yang Benar <span class="text-rose-500">*</span></label>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                    @foreach(['A', 'B', 'C', 'D'] as $huruf)
                    <div class="flex items-center gap-2 bg-slate-50 p-2.5 rounded-xl border border-slate-200 focus-within:border-primary focus-within:bg-white">
                        <label class="flex items-center gap-1.5 cursor-pointer shrink-0">
                            <input type="radio" id="edit-kunci-{{ $huruf }}" name="kunci_jawaban" value="{{ $huruf }}" class="text-emerald-600 focus:ring-0">
                            <span class="w-5 h-5 rounded-full bg-slate-200 text-slate-700 text-[10px] font-bold flex items-center justify-center">{{ $huruf }}</span>
                        </label>
                        <input type="text" id="edit-opsi-{{ strtolower($huruf) }}" name="opsi_{{ strtolower($huruf) }}" required maxlength="255" class="w-full text-xs border-0 bg-transparent focus:ring-0 p-0 text-slate-800">
                    </div>
                    @endforeach
                </div>
            </div>

            <!-- Footer Modal -->
            <div class="flex items-center justify-end gap-2.5 pt-3 border-t border-slate-100">
                <button type="button" onclick="closeModal('modal-edit-soal')" class="px-4 py-2 text-xs font-semibold text-slate-600 hover:bg-slate-100 rounded-xl transition">
                    Batal
                </button>
                <button type="submit" class="px-5 py-2 text-xs font-bold text-white bg-primary hover:bg-primary-hover rounded-xl transition shadow-sm">
                    Simpan Perubahan
                </button>
            </div>
        </form>
    </div>
</div>
