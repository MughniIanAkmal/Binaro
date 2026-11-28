        <!-- ================= LEFT COLUMN (~45%) ================= -->
        <div class="lg:col-span-5 space-y-5">

            <!-- Card Scanner Barcode / QR -->
            <div class="bg-white rounded-2xl border border-slate-200/90 p-5 shadow-sm space-y-4">
                <div class="flex items-center justify-between pb-2 border-b border-slate-100">
                    <div class="flex items-center gap-2">
                        <span class="w-2.5 h-2.5 rounded-full bg-emerald-500 animate-pulse"></span>
                        <h3 class="font-extrabold text-sm text-slate-900">Pemindai Barcode / QR</h3>
                    </div>
                    <span class="bg-sky-50 text-primary border border-sky-100 text-[10px] font-extrabold px-2.5 py-0.5 rounded-full">
                        Kamera Aktif
                    </span>
                </div>

                <!-- Viewport Kamera -->
                <div class="relative w-full rounded-2xl overflow-hidden bg-slate-950 aspect-[4/3] flex items-center justify-center shadow-inner">
                    <div id="reader" class="w-full h-full object-cover"></div>

                    <!-- Overlay Frame -->
                    <div class="scan-overlay">
                        <!-- Top Pill Overlay -->
                        <div class="absolute top-3 left-3 bg-slate-900/75 backdrop-blur-sm text-white text-[11px] font-bold px-3 py-1 rounded-full flex items-center gap-1.5 shadow">
                            <i class="fas fa-arrows-to-eye text-emerald-400 text-xs"></i>
                            <span>Arahkan ke Kartu Pelajar</span>
                        </div>

                        <!-- Top Right Controls: Toggle Mirror / Non-Mirror -->
                        <div class="absolute top-3 right-3 flex items-center gap-2">
                            <button type="button" id="btnGantiKamera" title="Non-Mirror aktif &mdash; klik untuk Mirror" aria-pressed="false"
                                    class="w-8 h-8 rounded-full bg-slate-900/75 backdrop-blur-sm text-white hover:text-emerald-400 flex items-center justify-center text-xs shadow transition pointer-events-auto">
                                <i class="fas fa-arrows-left-right"></i>
                            </button>
                        </div>

                        <!-- Laser & Corners -->
                        <span class="corner tl"></span>
                        <span class="corner tr"></span>
                        <span class="corner bl"></span>
                        <span class="corner br"></span>
                        <div class="scan-laser"></div>

                        <!-- Bottom Info Bar inside Camera -->
                        <div class="absolute bottom-3 inset-x-3 bg-slate-900/80 backdrop-blur-sm text-slate-300 text-[10px] font-semibold py-1 px-3 rounded-lg flex items-center justify-between">
                            <span><i class="fas fa-barcode text-white mr-1"></i> QR / Barcode 1D & 2D</span>
                            <span>Bunyi bip : Aktif</span>
                            <span>FPS : 30 &bull; 1080p</span>
                        </div>
                    </div>
                </div>

                <!-- Status Feedback Bar -->
                <div id="hasil" role="status"
                     class="px-4 py-2.5 rounded-xl text-xs font-bold text-center bg-slate-50 text-slate-500 border border-slate-100 min-h-[40px] flex items-center justify-center transition">
                    Arahkan kartu barcode/QR siswa ke kamera.
                </div>

                <!-- Input kehadiran manual: untuk siswa yang QR-nya rusak atau tidak membawa kartu -->
                <div class="pt-2">
                    <label class="block text-xs font-bold text-slate-700 mb-1.5">
                        Input Kehadiran Manual <span class="text-[10px] font-semibold text-emerald-600">— untuk QR rusak / tidak membawa kartu</span>
                    </label>
                    <form id="formManual" autocomplete="off" class="flex gap-2">
                        <div class="relative flex-1">
                            <input type="text" id="kodeManual" list="daftarNamaSiswa"
                                   placeholder="Ketik Nama atau NISN Siswa..."
                                   class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200/90 rounded-xl text-xs font-medium text-slate-800 placeholder:text-slate-400 focus:bg-white focus:outline-none focus:ring-1 focus:ring-primary transition">
                            <datalist id="daftarNamaSiswa">
                                @foreach ($daftarNama as $n)
                                <option value="{{ $n['nama'] }}">{{ $n['kelas'] }} ({{ $n['nisn'] }})</option>
                                @endforeach
                            </datalist>
                        </div>
                        <button type="submit"
                                class="bg-primary hover:bg-primary-hover text-white text-xs font-bold px-5 py-2.5 rounded-xl shadow-sm transition flex items-center gap-1.5">
                            <i class="fas fa-check text-[10px]"></i> Catat Hadir
                        </button>
                    </form>
                    <p class="text-[10px] text-slate-400 mt-1">
                        Untuk siswa yang <span class="font-bold">tidak hadir</span> (izin/sakit/alpa), <span class="font-bold">jangan</span> gunakan input ini — tandai lewat tombol <span class="font-bold text-sky-600">Izin / Sakit</span> atau <span class="font-bold text-rose-600">Tetapkan Alpa</span> di daftar kehadiran di kanan.
                    </p>
                </div>
            </div>

            <!-- Card HASIL PINDAIAN TERAKHIR -->
            <div class="bg-white rounded-2xl border border-slate-200/90 p-5 shadow-sm space-y-3.5">
                <div class="flex items-center justify-between pb-2 border-b border-slate-100">
                    <div class="flex items-center gap-2">
                        <span class="w-2 h-2 rounded-full bg-emerald-500"></span>
                        <h3 class="font-extrabold text-xs text-slate-900 tracking-wide uppercase">HASIL PINDAIAN TERAKHIR</h3>
                    </div>
                    <span id="lastScanTime" class="bg-slate-100 text-slate-700 text-[10px] font-bold px-2 py-0.5 rounded">
                        {{ $terakhirPindai['jam'] ?? '-' }}
                    </span>
                </div>

                <!-- Info Siswa Terpindai -->
                <div id="boxSiswaTerpindai" class="bg-slate-50 border border-slate-200/70 rounded-xl p-3.5 flex items-center gap-3.5">
                    <div class="w-12 h-12 rounded-xl bg-slate-200 overflow-hidden flex items-center justify-center font-bold text-base text-primary shrink-0 border border-white shadow-sm">
                        <span id="lastScanAvatar">{{ strtoupper(substr($terakhirPindai['nama'] ?? '--', 0, 2)) }}</span>
                    </div>
                    <div class="min-w-0 flex-1">
                        <div class="flex items-center gap-2">
                            <span class="text-[10px] font-extrabold text-primary bg-sky-100 px-1.5 py-0.2 rounded">
                                No. <span id="lastScanNo">{{ $terakhirPindai['no_urut'] ?? '-' }}</span>
                            </span>
                            <h4 id="lastScanNama" class="font-extrabold text-sm text-slate-900 truncate">
                                {{ $terakhirPindai['nama'] ?? 'Belum ada pindaian hari ini' }}
                            </h4>
                        </div>
                        <p class="text-xs text-slate-500 mt-0.5">
                            NISN : <span id="lastScanNisn">{{ $terakhirPindai['nisn'] ?? '-' }}</span> &bull; {{ $kelas->pararel ?? '-' }}
                        </p>
                        <div class="mt-1">
                            <span id="lastScanBadge" class="bg-slate-200 text-slate-600 text-[10px] font-bold px-2 py-0.5 rounded inline-block">
                                {{ $terakhirPindai['keterangan'] ?? 'Arahkan kartu siswa ke kamera, atau ketik nama/NISN di bawah' }}
                            </span>
                        </div>
                    </div>
                </div>
            </div>

        </div>
