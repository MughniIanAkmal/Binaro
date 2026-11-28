@extends(session('user_type') === 'guru' ? 'layouts.guru' : 'layouts.app')

@section('page_title', 'Scan Absensi')

@section('content')
<style>
    /* Styling Kamera & Scanner */
    #reader video { max-width: 100%; border-radius: 1rem; object-fit: cover; }
    .scan-overlay { position: absolute; inset: 0; pointer-events: none; z-index: 20; }
    .scan-overlay .corner { position: absolute; width: 28px; height: 28px; border: 3px solid #22c55e; }
    .scan-overlay .corner.tl { top: 16px; left: 16px; border-right: none; border-bottom: none; border-top-left-radius: 8px; }
    .scan-overlay .corner.tr { top: 16px; right: 16px; border-left: none; border-bottom: none; border-top-right-radius: 8px; }
    .scan-overlay .corner.bl { bottom: 16px; left: 16px; border-right: none; border-top: none; border-bottom-left-radius: 8px; }
    .scan-overlay .corner.br { bottom: 16px; right: 16px; border-left: none; border-top: none; border-bottom-right-radius: 8px; }
    .scan-laser {
        position: absolute; left: 20px; right: 20px; height: 2px; border-radius: 2px;
        background: linear-gradient(90deg, transparent, #22c55e, transparent);
        box-shadow: 0 0 12px rgba(34, 197, 94, .9);
        animation: scanLaser 2.2s ease-in-out infinite;
    }
    @keyframes scanLaser { 0%, 100% { top: 20px; } 50% { top: calc(100% - 24px); } }
</style>

<div class="space-y-6">

    <!-- 1. Header & Action Buttons: Exactly matching Image 2 -->
    <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
        <div>
            <h1 class="text-xl font-black text-slate-900 leading-tight">
                Absensi & Presensi Siswa {{ $kelas->pararel ?? 'Tanpa Kelas' }}
            </h1>
            <p class="text-xs text-slate-500 mt-1">
                Pindai QR code siswa atau status kehadiran siswa
            </p>
        </div>

        <div class="flex items-center gap-3 flex-wrap">
            {{-- Pilih kelas: guru ter-lock hanya melihat kelasnya --}}
            <form method="GET" action="{{ route('guru.absen.index') }}" class="flex items-center gap-2">
                <label class="text-[11px] font-bold text-slate-500">Kelas</label>
                <select name="id_rooms" onchange="this.form.submit()" {{ count($kelasList) <= 1 ? 'disabled title="Guru ini ter-lock ke satu kelas"' : '' }}
                        class="px-3 py-2 text-xs bg-white border border-slate-200/90 rounded-xl text-slate-700 font-semibold focus:outline-none focus:border-primary {{ count($kelasList) <= 1 ? 'opacity-70 cursor-not-allowed' : '' }}">
                    @foreach($kelasList as $k)
                        <option value="{{ $k->id_rooms }}" {{ ($kelasId ?? null) === $k->id_rooms ? 'selected' : '' }}>{{ $k->pararel }}</option>
                    @endforeach
                </select>
            </form>

            <!-- Tombol Unduh Rekap (Excel/PDF) -->
            <button type="button" onclick="openModalUnduh()"
                    class="bg-white hover:bg-slate-50 text-slate-700 border border-slate-200/90 text-xs font-bold px-4 py-2.5 rounded-xl shadow-sm flex items-center gap-2 transition">
                <i class="fas fa-arrow-down-to-line text-xs text-slate-500"></i>
                <span>Unduh Rekap (Excel/PDF)</span>
            </button>

            <!-- Tombol Simpan & Kunci Absensi -->
            <button type="button" onclick="kunciAbsensiHariIni()"
                    id="btnKunciAbsen"
                    title="{{ $isLocked ? 'Presensi hari ini sudah dikunci — scan dan ubah status diblokir' : 'Finalisasi: siswa belum discan jadi Alpa, lalu presensi dikunci' }}"
                    class="{{ $isLocked ? 'bg-slate-300 text-slate-600 cursor-not-allowed' : 'bg-amber-500 hover:bg-accent-deep text-slate-950' }} text-xs font-extrabold px-4 py-2.5 rounded-xl shadow-sm flex items-center gap-2 transition">
                <i class="fas fa-lock text-xs"></i>
                <span id="labelKunciAbsen">{{ $isLocked ? 'Absensi Terkunci' : 'Simpan & Kunci Absensi' }}</span>
            </button>
        </div>
    </div>

    @if($isLocked && $absensiKunci)
    {{-- Banner finalisasi: presensi kelas+tanggal ini sudah dikunci --}}
    <div class="bg-slate-900 text-white rounded-2xl px-5 py-3.5 flex items-center justify-between gap-3 flex-wrap">
        <p class="text-xs font-bold">
            <i class="fas fa-lock text-[11px] mr-1.5"></i>
            Presensi {{ $kelas->pararel }} tanggal {{ $selectedDate ? \Carbon\Carbon::parse($selectedDate)->translatedFormat('d F Y') : $tanggalAbsen }} telah dikunci
            @if($absensiKunci->guru)
                &mdash; oleh {{ $absensiKunci->guru->nama_guru }} pukul {{ \Carbon\Carbon::parse($absensiKunci->kunci_pada)->format('H.i') }} WIB
            @endif
            . Scan dan ubah status diblokir sampai dikunci ulang.
        </p>
        <button type="button" onclick="kunciAbsensiHariIni(true)"
                class="text-[11px] font-bold bg-white/15 hover:bg-white/25 px-3 py-1.5 rounded-lg transition">
            <i class="fas fa-rotate mr-1"></i> Kunci Ulang
        </button>
    </div>
    @endif

    <!-- 2. Four KPI Summary Cards: Total Siswa, Sudah Hadir, Izin & Sakit, Belum Presensi -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        
        <!-- Card 1: Total Siswa Terdaftar -->
        <div class="bg-white rounded-2xl border border-slate-200/90 p-5 shadow-sm flex items-center justify-between">
            <div>
                <p class="text-[10px] font-bold text-slate-400 uppercase tracking-wider">TOTAL SISWA TERDAFTAR</p>
                <div class="text-2xl font-black text-slate-900 mt-1">
                    <span id="kpiTotal">{{ $totalSiswa }}</span> <span class="text-sm font-semibold text-slate-600">Siswa</span>
                </div>
                <p class="text-[11px] text-slate-500 font-medium mt-1">
                    Wali Kelas: {{ $guru->nama_guru ? explode(',', $guru->nama_guru)[0] : '-' }}
                </p>
            </div>
            <div class="w-12 h-12 rounded-2xl bg-sky-50 text-primary flex items-center justify-center text-xl shrink-0">
                <i class="fas fa-users"></i>
            </div>
        </div>

        <!-- Card 2: Sudah Hadir -->
        <div class="bg-white rounded-2xl border border-slate-200/90 p-5 shadow-sm flex items-center justify-between">
            <div>
                <p class="text-[10px] font-bold text-emerald-600 uppercase tracking-wider">SUDAH HADIR</p>
                <div class="flex items-center gap-2 mt-1">
                    <span id="kpiHadir" class="text-2xl font-black text-slate-900">{{ $hadirCount }}</span>
                    <span id="kpiPersen" class="bg-emerald-100 text-emerald-800 text-[10px] font-extrabold px-2 py-0.5 rounded-md">
                        {{ $persenHadir }}% Masuk
                    </span>
                </div>
                <p class="text-[11px] text-slate-500 font-medium mt-1">
                    <span id="kpiTepat">{{ $tepatWaktuCount }}</span> Tepat Waktu &bull; <span id="kpiToleransi">{{ $terlambatCount }}</span> Terlambat
                </p>
            </div>
            <div class="w-12 h-12 rounded-2xl bg-emerald-50 text-emerald-600 flex items-center justify-center text-xl shrink-0">
                <i class="fas fa-circle-check"></i>
            </div>
        </div>

        <!-- Card 3: Izin & Sakit -->
        <div class="bg-white rounded-2xl border border-slate-200/90 p-5 shadow-sm flex items-center justify-between">
            <div>
                <p class="text-[10px] font-bold text-amber-600 uppercase tracking-wider">IZIN & SAKIT</p>
                <div class="text-2xl font-black text-slate-900 mt-1">
                    <span id="kpiIzinSakit">{{ $izinSakitCount }}</span> <span class="text-sm font-semibold text-slate-600">Siswa</span>
                </div>
                <div class="flex items-center gap-1.5 mt-1 text-[10px]">
                    <span class="bg-sky-50 text-sky-700 font-bold px-2 py-0.5 rounded border border-sky-100">
                        <span id="kpiIzin">{{ $izinCount }}</span> Izin
                    </span>
                    <span class="bg-amber-50 text-amber-700 font-bold px-2 py-0.5 rounded border border-amber-100">
                        <span id="kpiSakit">{{ $sakitCount }}</span> Sakit
                    </span>
                </div>
            </div>
            <div class="w-12 h-12 rounded-2xl bg-amber-50 text-amber-600 flex items-center justify-center text-xl shrink-0">
                <i class="fas fa-briefcase-medical"></i>
            </div>
        </div>

        <!-- Card 4: Belum Presensi -->
        <div class="bg-white rounded-2xl border border-slate-200/90 p-5 shadow-sm flex items-center justify-between">
            <div>
                <p class="text-[10px] font-bold text-rose-500 uppercase tracking-wider">BELUM PRESENSI</p>
                <div class="text-2xl font-black text-slate-900 mt-1">
                    <span id="kpiBelum">{{ $belumCount }}</span> <span class="text-sm font-semibold text-slate-600">Siswa</span>
                </div>
                <p id="kpiNamaBelum" class="text-[11px] text-rose-500 font-semibold mt-1 truncate max-w-[130px]">
                    {{ $namaBelumAbsen }}
                </p>
            </div>
            <div class="w-12 h-12 rounded-2xl bg-rose-50 text-rose-600 flex items-center justify-center text-xl shrink-0">
                <i class="fas fa-calendar-xmark"></i>
            </div>
        </div>

    </div>

    <!-- 3. Two Columns: Left (Scanner & Manual Input & Last Scan) : Right (Daftar Kehadiran Siswa) -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
        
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

        <!-- ================= RIGHT COLUMN (~55%) ================= -->
        <div class="lg:col-span-7 space-y-4">
            
            <div class="bg-white rounded-2xl border border-slate-200/90 p-6 shadow-sm space-y-4">
                
                <!-- Title & Search Bar -->
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                    <div>
                        <h3 class="font-extrabold text-base text-slate-900 leading-tight">Daftar Kehadiran Siswa</h3>
                        <p class="text-xs text-slate-400 mt-0.5">Update otomatis setiap kali kartu dipindai</p>
                    </div>

                    <div class="relative w-full sm:w-60">
                        <i class="fas fa-magnifying-glass absolute left-3 top-1/2 -translate-y-1/2 text-slate-400 text-xs"></i>
                        <input type="text" id="searchSiswa" onkeyup="filterDaftarSiswa()" 
                               placeholder="Cari nama / NISN..."
                               class="w-full pl-8 pr-3 py-1.5 bg-slate-50 border border-slate-200/90 rounded-xl text-xs text-slate-700 placeholder:text-slate-400 focus:bg-white focus:outline-none focus:ring-1 focus:ring-primary transition">
                    </div>
                </div>

                <!-- Filter Tabs: Semua, Hadir, Izin, Sakit, Belum Absen -->
                <div class="flex flex-wrap items-center gap-2 pt-1 border-b border-slate-100 pb-3 text-xs">
                    <button type="button" onclick="setTabFilter('semua')" id="tabSemua" 
                            class="px-3 py-1.5 rounded-lg font-bold bg-primary text-white shadow-sm transition">
                        Semua (<span id="cntTabSemua">{{ $totalSiswa }}</span>)
                    </button>
                    <button type="button" onclick="setTabFilter('Hadir')" id="tabHadir" 
                            class="px-3 py-1.5 rounded-lg font-semibold bg-slate-100 text-slate-600 hover:bg-slate-200 transition">
                        Hadir (<span id="cntTabHadir">{{ $hadirCount }}</span>)
                    </button>
                    <button type="button" onclick="setTabFilter('Izin')" id="tabIzin" 
                            class="px-3 py-1.5 rounded-lg font-semibold bg-slate-100 text-slate-600 hover:bg-slate-200 transition">
                        Izin (<span id="cntTabIzin">{{ $izinCount }}</span>)
                    </button>
                    <button type="button" onclick="setTabFilter('Sakit')" id="tabSakit" 
                            class="px-3 py-1.5 rounded-lg font-semibold bg-slate-100 text-slate-600 hover:bg-slate-200 transition">
                        Sakit (<span id="cntTabSakit">{{ $sakitCount }}</span>)
                    </button>
                    <button type="button" onclick="setTabFilter('Belum Absen')" id="tabBelum" 
                            class="px-3 py-1.5 rounded-lg font-semibold bg-slate-100 text-slate-600 hover:bg-slate-200 transition">
                        Belum Absen (<span id="cntTabBelum">{{ $belumCount }}</span>)
                    </button>
                </div>

                <!-- Students Roster List: dirender via JS dari STATE_SISWA agar aksi tanpa reload -->
                <div id="rosterList" class="space-y-2.5">
                    <div class="p-6 text-center text-slate-400 text-xs italic">Memuat daftar siswa...</div>
                </div>

                <!-- Footer Summary: paginasi 5 siswa per halaman + lihat semua -->
                <div class="pt-3 border-t border-slate-100 flex items-center justify-between gap-2 text-xs text-slate-500">
                    <span id="footerCountText">
                        Menampilkan {{ $totalSiswa }} siswa kelas {{ $kelas->pararel ?? '-' }}
                    </span>
                    <div class="flex items-center gap-1.5">
                        <button type="button" id="btnRosterPrev" onclick="gantiHalamanRoster(-1)" aria-label="Halaman sebelumnya"
                                class="w-7 h-7 rounded-lg border border-slate-200 bg-white text-slate-600 hover:bg-slate-50 transition disabled:opacity-40 disabled:cursor-not-allowed">
                            <i class="fas fa-chevron-left text-[10px]"></i>
                        </button>
                        <span id="pageInfoRoster" class="font-bold text-slate-600 px-1"></span>
                        <button type="button" id="btnRosterNext" onclick="gantiHalamanRoster(1)" aria-label="Halaman berikutnya"
                                class="w-7 h-7 rounded-lg border border-slate-200 bg-white text-slate-600 hover:bg-slate-50 transition disabled:opacity-40 disabled:cursor-not-allowed">
                            <i class="fas fa-chevron-right text-[10px]"></i>
                        </button>
                        <button type="button" onclick="bukaPopupSiswa()"
                                class="ml-1 px-3 py-1.5 rounded-lg border border-sky-200 bg-sky-50 text-primary font-bold hover:bg-sky-100 transition flex items-center gap-1.5">
                            <i class="fas fa-list text-[10px]"></i> Lihat Semua
                        </button>
                    </div>
                </div>

            </div>

        </div>

    </div>

    <!-- 4. Bottom Banner: Sinkronisasi Presensi Otomatis & Lihat Rekap 1 Bulan Penuh -->
    <div class="bg-white rounded-2xl border border-slate-200/90 p-5 shadow-sm flex flex-col md:flex-row md:items-center justify-between gap-4">
        <div class="flex items-center gap-3.5">
            <div class="w-12 h-12 rounded-2xl bg-sky-50 text-primary flex items-center justify-center text-xl shrink-0">
                <i class="fas fa-arrows-rotate"></i>
            </div>
            <div>
                <h4 class="font-black text-sm text-slate-900 leading-tight">Sinkronisasi Presensi Otomatis</h4>
                <p class="text-xs text-slate-500 mt-0.5 max-w-2xl">
                    Data yang dikunci akan langsung terhubung ke Buku Induk Rapor Semester, Rekap Bulanan Kurikulum Merdeka, dan portal notifikasi orang tua siswa.
                </p>
            </div>
        </div>

        <button type="button" onclick="openModalBulanPenuh()" 
                class="bg-sky-50/70 hover:bg-sky-100/70 text-primary border border-sky-200/80 font-bold text-xs px-4 py-2.5 rounded-xl shadow-sm flex items-center gap-2 transition shrink-0">
            <i class="far fa-calendar text-xs"></i>
            <span>Lihat Rekap 1 Bulan Penuh</span>
        </button>
    </div>

</div>

<!-- ================= MODAL UNDUH REKAP (EXCEL / PDF) ================= -->
<div id="modalUnduh" class="fixed inset-0 bg-slate-900/50 backdrop-blur-sm z-50 hidden flex items-center justify-center p-4">
    <div class="bg-white rounded-2xl max-w-md w-full p-6 shadow-2xl border border-slate-200 space-y-5 animate-in fade-in duration-200">
        <div class="flex justify-between items-center pb-3 border-b border-slate-100">
            <div>
                <h3 class="font-extrabold text-base text-slate-900">Unduh Rekap Presensi</h3>
                <p class="text-xs text-slate-500 mt-0.5">Pilih format unduhan rekap absensi {{ $kelas->pararel ?? '4B' }}</p>
            </div>
            <button onclick="closeModalUnduh()" class="text-slate-400 hover:text-slate-600 text-lg">
                <i class="fas fa-times"></i>
            </button>
        </div>

        <div class="space-y-3">
            <!-- Format 1: Excel -->
            <a href="{{ route('absensi.rekap.export.excel', ['tanggal' => $selectedDate, 'id_rooms' => $kelasId]) }}" 
               class="p-4 rounded-xl border border-slate-200 hover:border-emerald-500 hover:bg-emerald-50/40 transition flex items-center gap-4 group">
                <div class="w-12 h-12 rounded-xl bg-emerald-100 text-emerald-700 flex items-center justify-center text-2xl shrink-0 group-hover:scale-105 transition">
                    <i class="fas fa-file-excel"></i>
                </div>
                <div class="flex-1 min-w-0">
                    <h4 class="font-extrabold text-sm text-slate-900 group-hover:text-emerald-700 transition">
                        Format Microsoft Excel / CSV
                    </h4>
                    <p class="text-xs text-slate-500 mt-0.5">
                        Lengkap dengan tabel siswa, NISN, status, jam scan, dan keterangan (UTF-8 Excel siap olah).
                    </p>
                </div>
                <i class="fas fa-download text-slate-400 group-hover:text-emerald-600"></i>
            </a>

            <!-- Format 2: PDF Resmi -->
            <a href="{{ route('absensi.rekap.export.pdf', ['tanggal' => $selectedDate, 'id_rooms' => $kelasId]) }}" target="_blank"
               class="p-4 rounded-xl border border-slate-200 hover:border-primary hover:bg-sky-50/40 transition flex items-center gap-4 group">
                <div class="w-12 h-12 rounded-xl bg-sky-100 text-primary flex items-center justify-center text-2xl shrink-0 group-hover:scale-105 transition">
                    <i class="fas fa-file-pdf"></i>
                </div>
                <div class="flex-1 min-w-0">
                    <h4 class="font-extrabold text-sm text-slate-900 group-hover:text-primary transition">
                        Dokumen PDF Resmi (Kop Sekolah)
                    </h4>
                    <p class="text-xs text-slate-500 mt-0.5">
                        Siap cetak & tanda tangan Kepala Sekolah & Wali Kelas dengan kop surat resmi.
                    </p>
                </div>
                <i class="fas fa-arrow-up-right-from-square text-slate-400 group-hover:text-primary"></i>
            </a>
        </div>

        <div class="pt-2 text-right">
            <button onclick="closeModalUnduh()" class="px-4 py-2 text-xs font-bold text-slate-600 hover:bg-slate-100 rounded-xl transition">
                Tutup
            </button>
        </div>
    </div>
</div>

<!-- ================= MODAL REKAP 1 BULAN PENUH ================= -->
<div id="modalBulanPenuh" class="fixed inset-0 bg-slate-900/50 backdrop-blur-sm z-50 hidden flex items-center justify-center p-4">
    <div class="bg-white rounded-2xl max-w-3xl w-full p-6 shadow-2xl border border-slate-200 space-y-4 max-h-[90vh] flex flex-col">
        <div class="flex justify-between items-start pb-3 border-b border-slate-100 gap-3 flex-wrap">
            <div>
                <h3 class="font-extrabold text-base text-slate-900">Rekap Presensi Bulanan - {{ $kelas->pararel ?? '-' }}</h3>
                <p class="text-xs text-slate-500 mt-0.5">Data nyata presensi kelas ini dari database.</p>
            </div>
            {{-- Pilih bulan: fetch JSON, tanpa reload halaman --}}
            <div class="flex items-center gap-2">
                <label class="text-[11px] font-bold text-slate-500">Bulan</label>
                <select id="rekapBulanPilih" onchange="gantiBulanRekap(this.value)" class="px-3 py-2 text-xs bg-white border border-slate-200 rounded-xl text-slate-700 font-semibold focus:outline-none focus:border-primary">
                    @for ($m = 1; $m <= 12; $m++)
                        @php
                            $terlampau = $m < now()->month || $tahun < now()->year;
                            $berjalan = $m === now()->month && $tahun === now()->year;
                        @endphp
                        <option value="{{ $m }}" {{ $m === $bulan ? 'selected' : '' }} {{ (! $terlampau && ! $berjalan) ? 'disabled' : '' }}>
                            {{ Carbon\Carbon::create($tahun, $m, 1)->locale('id')->translatedFormat('F') }}
                        </option>
                    @endfor
                </select>
            </div>
            <button onclick="closeModalBulanPenuh()" class="text-slate-400 hover:text-slate-600 text-lg">
                <i class="fas fa-times"></i>
            </button>
        </div>

        <div class="flex-1 overflow-y-auto space-y-4 text-xs">
            <div class="grid grid-cols-4 gap-3 text-center">
                <div class="p-3 bg-slate-50 rounded-xl border border-slate-200">
                    <p class="text-[10px] text-slate-400 font-bold uppercase">Hari Tercatat</p>
                    <p id="rekapHari" class="text-lg font-black text-slate-900 mt-0.5">{{ $hariTercatatBulan }} Hari</p>
                </div>
                <div class="p-3 bg-emerald-50 rounded-xl border border-emerald-100">
                    <p class="text-[10px] text-emerald-700 font-bold uppercase">Total Hadir</p>
                    <p id="rekapHadir" class="text-lg font-black text-emerald-800 mt-0.5">{{ $rekapBulanan->sum('hadir') }}</p>
                </div>
                <div class="p-3 bg-sky-50 rounded-xl border border-sky-100">
                    <p class="text-[10px] text-sky-700 font-bold uppercase">Total Izin / Sakit</p>
                    <p id="rekapIzinSakit" class="text-lg font-black text-sky-800 mt-0.5">{{ $rekapBulanan->sum('izin') + $rekapBulanan->sum('sakit') }} Kasus</p>
                </div>
                <div class="p-3 bg-rose-50 rounded-xl border border-rose-100">
                    <p class="text-[10px] text-rose-700 font-bold uppercase">Total Alpa</p>
                    <p id="rekapAlpa" class="text-lg font-black text-rose-800 mt-0.5">{{ $rekapBulanan->sum('alpa') }} Kali</p>
                </div>
            </div>

            <div class="border border-slate-200 rounded-xl overflow-hidden">
                <table class="w-full text-left text-xs">
                    <thead class="bg-slate-50 border-b border-slate-200 text-slate-600 font-bold">
                        <tr>
                            <th class="p-2.5">Nama Siswa</th>
                            <th class="p-2.5 text-center">Hadir</th>
                            <th class="p-2.5 text-center">Izin</th>
                            <th class="p-2.5 text-center">Sakit</th>
                            <th class="p-2.5 text-center">Alpa</th>
                            <th class="p-2.5 text-center">% Kehadiran</th>
                        </tr>
                    </thead>
                    <tbody id="rekapBulananTbody" class="divide-y divide-slate-100">
                        @forelse($rekapBulanan as $s)
                        <tr class="hover:bg-slate-50/70">
                            <td class="p-2.5 font-bold text-slate-900">{{ $s['nama'] }}</td>
                            <td class="p-2.5 text-center text-emerald-700 font-bold">{{ $s['hadir'] }}</td>
                            <td class="p-2.5 text-center text-sky-700 font-semibold">{{ $s['izin'] }}</td>
                            <td class="p-2.5 text-center text-amber-700 font-semibold">{{ $s['sakit'] }}</td>
                            <td class="p-2.5 text-center text-rose-600 font-semibold">{{ $s['alpa'] }}</td>
                            <td class="p-2.5 text-center font-bold {{ $s['persen'] >= 75 ? 'text-emerald-700' : ($s['persen'] >= 50 ? 'text-amber-600' : 'text-rose-600') }}">{{ $s['persen'] }}%</td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="6" class="p-6 text-center text-slate-400 italic">
                                Belum ada data presensi untuk bulan ini.
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div class="pt-3 border-t border-slate-100 flex justify-between items-center">
            <span id="rekapFooter" class="text-xs text-slate-400">Data nyata presensi {{ $bulanNama }} — {{ $hariTercatatBulan }} hari sekolah tercatat.</span>
            <div class="flex gap-2">
                <a href="{{ route('absensi.rekap.export.excel', ['tanggal' => $selectedDate, 'id_rooms' => $kelasId]) }}" class="px-4 py-2 bg-emerald-600 text-white rounded-xl font-bold text-xs hover:bg-emerald-700 transition">
                    <i class="fas fa-file-excel mr-1"></i> Unduh Excel
                </a>
                <button onclick="closeModalBulanPenuh()" class="px-4 py-2 text-xs font-bold text-slate-600 hover:bg-slate-100 rounded-xl transition">
                    Tutup
                </button>
            </div>
        </div>
    </div>
</div>

<!-- ================= MODAL UBAH STATUS SISWA ================= -->
<div id="modalEditSiswa" class="fixed inset-0 bg-slate-900/50 backdrop-blur-sm z-50 hidden flex items-center justify-center p-4">
    <div class="bg-white rounded-2xl max-w-sm w-full p-6 shadow-2xl border border-slate-200 space-y-4">
        <div class="flex justify-between items-center pb-2 border-b border-slate-100">
            <h3 class="font-extrabold text-sm text-slate-900">Ubah Presensi Siswa</h3>
            <button onclick="closeModalEditSiswa()" class="text-slate-400 hover:text-slate-600">
                <i class="fas fa-times"></i>
            </button>
        </div>

        <div class="space-y-3 text-xs">
            <div>
                <label class="text-[10px] font-bold text-slate-400 uppercase">Nama Siswa</label>
                <p id="editNamaSiswa" class="font-extrabold text-sm text-slate-900"></p>
                <input type="hidden" id="editIdSiswa">
            </div>

            <div>
                <label class="block font-bold text-slate-700 mb-1.5">Pilih Status Kehadiran</label>
                {{-- Hadir tidak tersedia: kehadiran hanya dicatat lewat scan QR / input kode QR --}}
                <select id="editPilihStatus" onchange="sinkronKeteranganModal()" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs font-semibold focus:outline-none focus:ring-1 focus:ring-primary">
                    <option value="Izin">Izin</option>
                    <option value="Sakit">Sakit</option>
                    <option value="Alpa">Alpa</option>
                </select>
                <p class="text-[10px] text-slate-400 mt-1">Hadir hanya dicatat otomatis lewat scan QR atau input kode QR.</p>
            </div>

            <div>
                <label class="block font-bold text-slate-700 mb-1.5">
                    Keterangan <span id="editKetWajib" class="text-rose-500">*</span>
                </label>
                <input type="text" id="editKeterangan" maxlength="255" placeholder="Contoh: Acara keluarga..."
                       class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs focus:outline-none focus:ring-1 focus:ring-primary">
                <p id="editKetHint" class="text-[10px] text-slate-400 mt-0.5">Wajib diisi untuk status Izin atau Sakit.</p>
            </div>
        </div>

        <div class="pt-2 flex justify-end gap-2">
            <button onclick="closeModalEditSiswa()" class="px-3 py-1.5 text-xs font-bold text-slate-500 hover:bg-slate-100 rounded-lg">
                Batal
            </button>
            <button onclick="simpanPerubahanStatus()" class="px-4 py-1.5 bg-primary text-white text-xs font-bold rounded-lg hover:bg-primary-hover transition">
                Simpan
            </button>
        </div>
    </div>
</div>

<!-- ================= POPUP DAFTAR LENGKAP SISWA ================= -->
<div id="popupSiswa" class="fixed inset-0 bg-slate-900/50 backdrop-blur-sm z-50 hidden flex items-center justify-center p-4">
    <div class="bg-white rounded-2xl max-w-lg w-full p-6 shadow-2xl border border-slate-200 max-h-[90vh] flex flex-col">
        <div class="flex justify-between items-center pb-3 border-b border-slate-100">
            <div>
                <h3 class="font-extrabold text-base text-slate-900">Daftar Lengkap Siswa</h3>
                <p class="text-xs text-slate-400 mt-0.5"><span id="popupSiswaJumlah">{{ $totalSiswa }} siswa</span> • kelas {{ $kelas->pararel ?? '-' }}</p>
            </div>
            <button onclick="tutupPopupSiswa()" class="text-slate-400 hover:text-slate-600 text-lg">
                <i class="fas fa-times"></i>
            </button>
        </div>
        <div id="popupSiswaList" class="flex-1 overflow-y-auto space-y-2.5 mt-3">
            <!-- Diisi via JS: klon semua baris siswa, aksi tetap berfungsi -->
        </div>
        <div class="pt-3 border-t border-slate-100 text-center">
            <button onclick="tutupPopupSiswa()" class="px-4 py-2 text-xs font-bold text-slate-600 hover:bg-slate-100 rounded-xl transition">
                Tutup
            </button>
        </div>
    </div>
</div>

<!-- Script Library Scanner & Logika Presensi Terpadu -->
<script src="https://cdn.jsdelivr.net/npm/html5-qrcode@2.3.8/html5-qrcode.min.js"></script>
<script>
    const ENDPOINT_SCAN = @json(route('guru.absen.scan'));
    const ENDPOINT_STATUS = @json(route('guru.absen.update_status'));
    const ENDPOINT_KUNCI = @json(route('guru.absen.kunci'));
    const ENDPOINT_REKAP_BULANAN = @json(route('guru.absen.rekap_bulanan'));
    const CSRF_TOKEN = document.querySelector('meta[name="csrf-token"]').content;
    // State siswa kelas ini — semua aksi memperbarui UI langsung dari state tanpa reload
    const STATE_SISWA = @json($daftarKehadiran);
    const REKAP_BULANAN_KELAS_ID = {{ (int) ($kelasId ?? 0) }};
    let rekapBulananTahun = {{ (int) $tahun }};
    let rekapBulananMemuat = false;

    let sibuk = false;
    let scanner = null;
    let isMirror = false; // Default non-mirror setiap halaman scan dibuka; tidak disimpan antar sesi
    const KONFIG_KAMERA = { fps: 15, qrbox: { width: 220, height: 220 }, aspectRatio: 1.33, disableFlip: true };

    // Web Audio API: Sound Beep when scanned
    function playBeep() {
        try {
            const AudioContext = window.AudioContext || window.webkitAudioContext;
            if (!AudioContext) return;
            const audioCtx = new AudioContext();
            const osc = audioCtx.createOscillator();
            const gain = audioCtx.createGain();
            osc.type = 'sine';
            osc.frequency.setValueAtTime(880, audioCtx.currentTime); // 880Hz (A5)
            gain.gain.setValueAtTime(0.2, audioCtx.currentTime);
            gain.gain.exponentialRampToValueAtTime(0.01, audioCtx.currentTime + 0.15);
            osc.connect(gain);
            gain.connect(audioCtx.destination);
            osc.start();
            osc.stop(audioCtx.currentTime + 0.15);
        } catch (e) {
            console.log('AudioContext not allowed yet:', e);
        }
    }

    // Modal Handlers
    function openModalUnduh() { document.getElementById('modalUnduh').classList.remove('hidden'); }
    function closeModalUnduh() { document.getElementById('modalUnduh').classList.add('hidden'); }
    function openModalBulanPenuh() { document.getElementById('modalBulanPenuh').classList.remove('hidden'); }
    function closeModalBulanPenuh() { document.getElementById('modalBulanPenuh').classList.add('hidden'); }

    // Ganti bulan rekap bulanan via fetch — tanpa reload halaman
    async function gantiBulanRekap(bulan) {
        if (rekapBulananMemuat) return;
        rekapBulananMemuat = true;
        const select = document.getElementById('rekapBulanPilih');
        select.disabled = true;
        const tbody = document.getElementById('rekapBulananTbody');
        tbody.innerHTML = '<tr><td colspan="6" class="p-6 text-center text-slate-400 italic">Memuat rekap...</td></tr>';
        setText('rekapFooter', 'Memuat data rekap...');

        try {
            const params = new URLSearchParams({
                bulan: bulan,
                tahun: rekapBulananTahun,
                id_rooms: REKAP_BULANAN_KELAS_ID,
            });
            const res = await fetch(ENDPOINT_REKAP_BULANAN + '?' + params.toString(), {
                headers: { 'Accept': 'application/json' },
            });
            const data = await res.json();
            if (data.status !== 'ok') throw new Error(data.message || 'Gagal memuat rekap');
            renderIsiRekapBulan(data);
        } catch (e) {
            tbody.innerHTML = '<tr><td colspan="6" class="p-6 text-center text-rose-500 italic">Gagal memuat rekap bulan ini. Coba lagi.</td></tr>';
            setText('rekapFooter', 'Gagal memuat data rekap.');
        } finally {
            rekapBulananMemuat = false;
            select.disabled = false;
        }
    }

    function renderIsiRekapBulan(data) {
        setText('rekapHari', data.hari_tercatat + ' Hari');
        setText('rekapHadir', data.rekap.reduce((t, s) => t + s.hadir, 0));
        setText('rekapIzinSakit', data.rekap.reduce((t, s) => t + s.izin + s.sakit, 0));
        setText('rekapAlpa', data.rekap.reduce((t, s) => t + s.alpa, 0));
        setText('rekapFooter', `Data nyata presensi ${data.bulan_nama} — ${data.hari_tercatat} hari sekolah tercatat.`);

        if (!data.rekap.length) {
            document.getElementById('rekapBulananTbody').innerHTML =
                '<tr><td colspan="6" class="p-6 text-center text-slate-400 italic">Belum ada data presensi untuk bulan ini.</td></tr>';
            return;
        }
        document.getElementById('rekapBulananTbody').innerHTML = data.rekap.map(s =>
            `<tr class="hover:bg-slate-50/70">
                <td class="p-2.5 font-bold text-slate-900">${escapeJs(s.nama)}</td>
                <td class="p-2.5 text-center text-emerald-700 font-bold">${s.hadir}</td>
                <td class="p-2.5 text-center text-sky-700 font-semibold">${s.izin}</td>
                <td class="p-2.5 text-center text-amber-700 font-semibold">${s.sakit}</td>
                <td class="p-2.5 text-center text-rose-600 font-semibold">${s.alpa}</td>
                <td class="p-2.5 text-center font-bold ${s.persen >= 75 ? 'text-emerald-700' : (s.persen >= 50 ? 'text-amber-600' : 'text-rose-600')}">${s.persen}%</td>
            </tr>`
        ).join('');
    }

    // Ubah Status Siswa Modal
    function bukaModalEditSiswa(id, nama, status, ket) {
        document.getElementById('editIdSiswa').value = id;
        document.getElementById('editNamaSiswa').textContent = nama;
        document.getElementById('editPilihStatus').value = status === 'Belum Absen' ? 'Izin' : status;
        document.getElementById('editKeterangan').value = ket === 'Belum Pindai' ? '' : ket;
        sinkronKeteranganModal();
        document.getElementById('modalEditSiswa').classList.remove('hidden');
    }
    function closeModalEditSiswa() { document.getElementById('modalEditSiswa').classList.add('hidden'); }

    // Placeholder + keharusan keterangan mengikuti status di modal
    const KET_PLACEHOLDER = {
        Izin: 'Contoh: Acara keluarga, keperluan keluar sekolah...',
        Sakit: 'Contoh: Demam, sakit perut, surat dokter terlampir...',
        Alpa: 'Contoh: Tidak hadir tanpa kabar (opsional)...'
    };
    function sinkronKeteranganModal() {
        const st = document.getElementById('editPilihStatus').value;
        const input = document.getElementById('editKeterangan');
        input.placeholder = KET_PLACEHOLDER[st] || '';
        const wajib = st === 'Izin' || st === 'Sakit';
        document.getElementById('editKetWajib').classList.toggle('hidden', !wajib);
        document.getElementById('editKetHint').textContent = wajib
            ? 'Wajib diisi untuk status ' + st + '.'
            : 'Opsional untuk status Alpa.';
    }

    async function simpanPerubahanStatus() {
        const idSiswa = document.getElementById('editIdSiswa').value;
        const status = document.getElementById('editPilihStatus').value;
        const ket = document.getElementById('editKeterangan').value.trim();

        if ((status === 'Izin' || status === 'Sakit') && !ket) {
            alert('Keterangan wajib diisi untuk status ' + status + '. Jelaskan alasan ' + (status === 'Izin' ? 'izin' : 'sakit') + ' siswa.');
            document.getElementById('editKeterangan').focus();
            return;
        }

        try {
            const res = await fetch(ENDPOINT_STATUS, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': CSRF_TOKEN },
                body: JSON.stringify({ id_siswa: idSiswa, status: status, keterangan: ket })
            });
            const data = await res.json();
            if (data.status === 'ok') {
                closeModalEditSiswa();
                // Update UI langsung — tanpa reload halaman
                terapkanAbsenKeState(idSiswa, {
                    status: data.siswa.status,
                    jam: data.siswa.jam,
                    keterangan: data.siswa.keterangan,
                    metode: data.siswa.metode,
                });
            } else {
                alert(data.message || 'Gagal memperbarui status');
            }
        } catch (e) {
            alert('Gagal memperbarui status');
        }
    }

    // Quick Actions
    async function alpaCepat(id, nama) {
        if (!confirm(`Tetapkan ${nama} sebagai Alpa (tidak hadir)?`)) return;
        try {
            const res = await fetch(ENDPOINT_STATUS, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': CSRF_TOKEN },
                body: JSON.stringify({ id_siswa: id, status: 'Alpa', keterangan: 'Alpa tanpa keterangan' })
            });
            const data = await res.json();
            if (data.status === 'ok') {
                playBeep();
                terapkanAbsenKeState(id, {
                    status: data.siswa.status,
                    jam: data.siswa.jam,
                    keterangan: data.siswa.keterangan,
                    metode: data.siswa.metode,
                });
            }
        } catch(e) {}
    }

    function lihatSuratSakit(nama, ket) {
        alert(`Surat Sakit Terlampir\nSiswa: ${nama}\nKeterangan: ${ket}\nStatus: Terverifikasi oleh Guru.`);
    }

    function lihatDetailIzin(nama, ket) {
        alert(`Detail Permohonan Izin\nSiswa: ${nama}\nKeterangan: ${ket}\nStatus: Disetujui Wali Kelas.`);
    }

    // Kunci Presensi
    async function kunciAbsensiHariIni(kunciUlang = false) {
        const pesan = kunciUlang
            ? 'Kunci ulang presensi hari ini? Siswa yang belum discan akan ditetapkan Alpa dan scan/ubah status tetap diblokir.'
            : 'Simpan dan kunci presensi kelas {{ ($kelas->pararel ?? '-') }} untuk hari ini?\n\nSiswa yang belum discan akan langsung ditetapkan Alpa, dan setelah dikunci scan serta ubah status tidak bisa dilakukan lagi.';
        if (!confirm(pesan)) return;
        try {
            const res = await fetch(ENDPOINT_KUNCI, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': CSRF_TOKEN },
                body: JSON.stringify({ id_rooms: {{ (int) ($kelasId ?? 0) }} })
            });
            const data = await res.json();
            if (data.status === 'ok') {
                location.reload();
            } else {
                alert(data.message || 'Gagal mengunci presensi.');
            }
        } catch(e) {
            alert('Gagal terhubung ke server saat mengunci presensi.');
        }
    }

    // Filter Roster List by Search or Tab
    let activeTabFilter = 'semua';
    function setTabFilter(tab) {
        activeTabFilter = tab;
        const tabs = ['Semua', 'Hadir', 'Izin', 'Sakit', 'Belum'];
        tabs.forEach(t => {
            const btn = document.getElementById('tab' + t);
            if (!btn) return;
            if ((t === 'Semua' && tab === 'semua') || (t === 'Belum' && tab === 'Belum Absen') || t === tab) {
                btn.className = 'px-3 py-1.5 rounded-lg font-bold bg-primary text-white shadow-sm transition';
            } else {
                btn.className = 'px-3 py-1.5 rounded-lg font-semibold bg-slate-100 text-slate-600 hover:bg-slate-200 transition';
            }
        });
        filterDaftarSiswa();
    }
    // Paginasi daftar kehadiran: maksimal 5 siswa per halaman, dirender dari state.
    const ROSTER_PAGE_SIZE = 5;
    let rosterHalaman = 1;

    function escapeJs(s) {
        return String(s ?? '').replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;')
            .replace(/'/g, '&#39;').replace(/"/g, '&quot;');
    }

    function badgeSiswaHtml(item) {
        switch (item.status) {
            case 'Hadir':
                return `<span class="bg-emerald-50 text-emerald-700 text-[10px] font-bold px-2 py-0.5 rounded flex items-center gap-1">
                    <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                    <span>${escapeJs(item.jam || '')}</span>
                    ${item.is_new ? '<span class="text-sky-700 font-extrabold">(Baru)</span>' : ''}</span>`;
            case 'Sakit':
                return `<span class="bg-amber-100 text-amber-800 text-[10px] font-bold px-2 py-0.5 rounded flex items-center gap-1"><i class="fas fa-plus text-[10px]"></i> Sakit</span>`;
            case 'Izin':
                return `<span class="bg-sky-100 text-sky-800 text-[10px] font-bold px-2 py-0.5 rounded flex items-center gap-1"><i class="fas fa-info text-[10px]"></i> ${(item.keterangan || '').includes('Keluarga') ? 'Izin Keluarga' : 'Izin'}</span>`;
            case 'Alpa':
                return `<span class="bg-rose-100 text-rose-800 text-[10px] font-bold px-2 py-0.5 rounded flex items-center gap-1"><i class="fas fa-times text-[10px]"></i> Alpa</span>`;
            default:
                return `<span class="bg-rose-50 text-rose-600 border border-rose-200 text-[10px] font-bold px-2 py-0.5 rounded flex items-center gap-1"><i class="far fa-clock text-[10px]"></i> Belum Pindai</span>`;
        }
    }

    function aksiSiswaHtml(item) {
        const st = item.status;
        const namaAman = escapeJs(item.nama).replace(/&#39;/g, "\\'");
        const ketAman = escapeJs(item.keterangan).replace(/&#39;/g, "\\'");
        const tombolUbah = `<button type="button" onclick="bukaModalEditSiswa(${item.id_siswa}, '${namaAman}', '${st}', '${ketAman}')"
                class="border border-slate-200 hover:bg-slate-50 text-slate-600 text-[11px] font-semibold px-2.5 py-1 rounded-lg transition">Ubah</button>`;
        if (st === 'Belum Absen') {
            return `<button type="button" onclick="bukaModalEditSiswa(${item.id_siswa}, '${namaAman}', 'Belum Absen', '')"
                    class="bg-sky-50 hover:bg-sky-100 text-primary border border-sky-200 text-[11px] font-bold px-2.5 py-1 rounded-lg transition flex items-center gap-1">
                <i class="fas fa-user-pen text-[10px]"></i> Izin / Sakit</button>
            <button type="button" onclick="alpaCepat(${item.id_siswa}, '${namaAman}')"
                    class="bg-rose-50 hover:bg-rose-100 text-rose-600 border border-rose-200 text-[11px] font-bold px-2.5 py-1 rounded-lg transition flex items-center gap-1">
                <i class="fas fa-times text-[10px]"></i> Tetapkan Alpa</button>`;
        }
        if (st === 'Sakit') {
            return `<button type="button" onclick="lihatSuratSakit('${namaAman}', '${ketAman}')"
                    class="border border-slate-200 hover:bg-slate-50 text-slate-600 text-[11px] font-semibold px-2.5 py-1 rounded-lg transition">Lihat Surat</button>` + tombolUbah;
        }
        if (st === 'Izin') {
            return `<button type="button" onclick="lihatDetailIzin('${namaAman}', '${ketAman}')"
                    class="border border-slate-200 hover:bg-slate-50 text-slate-600 text-[11px] font-semibold px-2.5 py-1 rounded-lg transition">Detail Izin</button>` + tombolUbah;
        }
        return tombolUbah;
    }

    function barisSiswaHtml(item) {
        const klip = item.status === 'Sakit' ? '<i class="fas fa-paperclip text-[10px] ml-1 text-slate-400"></i>' : '';
        const nama = escapeJs(item.nama);
        return `<div class="item-siswa p-3 rounded-xl border transition flex items-center justify-between gap-3 ${item.is_new ? 'border-sky-300 bg-sky-50/40' : 'border-slate-100 bg-white hover:bg-slate-50/80'}"
             data-id="${item.id_siswa}" data-nama="${nama.toLowerCase()}" data-nisn="${item.nisn || ''}" data-status="${item.status}" data-no="${item.no_urut}">
            <div class="flex items-center gap-3 min-w-0">
                <span class="text-xs font-bold text-slate-400 w-5 text-center shrink-0">${item.no_urut}</span>
                <div class="w-9 h-9 rounded-xl bg-slate-100 text-primary font-bold text-xs flex items-center justify-center shrink-0 border border-slate-200">${nama.substring(0, 2).toUpperCase()}</div>
                <div class="min-w-0">
                    <div class="flex items-center gap-2 flex-wrap">
                        <h4 class="font-extrabold text-xs text-slate-900 truncate">${nama}</h4>
                        ${badgeSiswaHtml(item)}
                    </div>
                    <p class="text-[11px] text-slate-400 mt-0.5 truncate">NISN: ${escapeJs(item.nisn)} &bull; ${escapeJs(item.keterangan)}${klip}</p>
                </div>
            </div>
            <div class="flex items-center gap-1.5 shrink-0">${aksiSiswaHtml(item)}</div>
        </div>`;
    }

    function renderKpi() {
        const total = STATE_SISWA.length;
        const hadir = STATE_SISWA.filter(s => s.status === 'Hadir').length;
        const izin = STATE_SISWA.filter(s => s.status === 'Izin').length;
        const sakit = STATE_SISWA.filter(s => s.status === 'Sakit').length;
        const alpa = STATE_SISWA.filter(s => s.status === 'Alpa').length;
        const belum = STATE_SISWA.filter(s => s.status === 'Belum Absen').length;
        const terlambat = STATE_SISWA.filter(s => s.status === 'Hadir' && (s.keterangan || '').toLowerCase().includes('terlambat')).length;
        const tepat = Math.max(0, hadir - terlambat);
        const persen = total > 0 ? Math.round(hadir / total * 100) : 0;
        const siswaBelum = STATE_SISWA.find(s => s.status === 'Belum Absen');

        setText('kpiHadir', hadir);
        setText('kpiPersen', persen + '% Masuk');
        setText('kpiTepat', tepat);
        setText('kpiToleransi', terlambat);
        setText('kpiIzinSakit', izin + sakit);
        setText('kpiIzin', izin);
        setText('kpiSakit', sakit);
        setText('kpiBelum', belum);
        setText('kpiNamaBelum', siswaBelum ? siswaBelum.nama : 'Semua sudah presensi');
        setText('cntTabSemua', total);
        setText('cntTabHadir', hadir);
        setText('cntTabIzin', izin);
        setText('cntTabSakit', sakit);
        setText('cntTabBelum', belum);
    }

    function setText(id, value) {
        const el = document.getElementById(id);
        if (el) el.textContent = value;
    }

    function barisCocokFilter(item) {
        const query = (document.getElementById('searchSiswa').value || '').toLowerCase().trim();
        const matchQuery = !query || (item.nama || '').toLowerCase().includes(query) || (item.nisn || '').includes(query);
        const matchTab = activeTabFilter === 'semua' || item.status === activeTabFilter;
        return matchQuery && matchTab;
    }

    function renderRoster() {
        const cocok = STATE_SISWA.filter(barisCocokFilter);
        const totalHalaman = Math.max(1, Math.ceil(cocok.length / ROSTER_PAGE_SIZE));
        if (rosterHalaman > totalHalaman) rosterHalaman = totalHalaman;
        if (rosterHalaman < 1) rosterHalaman = 1;

        const awal = (rosterHalaman - 1) * ROSTER_PAGE_SIZE;
        const daftarHalaman = cocok.slice(awal, awal + ROSTER_PAGE_SIZE);
        document.getElementById('rosterList').innerHTML = daftarHalaman.length
            ? daftarHalaman.map(barisSiswaHtml).join('')
            : '<div class="p-6 text-center text-slate-400 text-xs italic">Tidak ada siswa yang cocok dengan filter.</div>';

        const dari = cocok.length === 0 ? 0 : awal + 1;
        const sampai = Math.min(awal + ROSTER_PAGE_SIZE, cocok.length);
        setText('footerCountText', `Menampilkan ${dari}–${sampai} dari ${cocok.length} siswa kelas`);
        setText('pageInfoRoster', cocok.length === 0 ? '—' : `Hal. ${rosterHalaman}/${totalHalaman}`);
        document.getElementById('btnRosterPrev').disabled = rosterHalaman <= 1;
        document.getElementById('btnRosterNext').disabled = rosterHalaman >= totalHalaman;
    }

    function terapkanAbsenKeState(idSiswa, data) {
        const item = STATE_SISWA.find(s => s.id_siswa === Number(idSiswa));
        if (!item) return;
        STATE_SISWA.forEach(s => { if (s.id_siswa !== Number(idSiswa)) s.is_new = false; });
        item.status = data.status;
        item.jam = data.jam || item.jam;
        item.keterangan = data.keterangan || item.status;
        item.metode = data.metode || 'manual_guru';
        item.is_new = true;
        renderKpi();
        renderRoster();
        if (!document.getElementById('popupSiswa').classList.contains('hidden')) isiPopupSiswa();
    }

    function filterDaftarSiswa() {
        rosterHalaman = 1;
        renderRoster();
    }

    function gantiHalamanRoster(delta) {
        rosterHalaman += delta;
        renderRoster();
        window.scrollTo({ top: document.getElementById('rosterList').offsetTop - 100, behavior: 'smooth' });
    }

    function isiPopupSiswa() {
        const target = document.getElementById('popupSiswaList');
        target.innerHTML = STATE_SISWA.map(barisSiswaHtml).join('');
        setText('popupSiswaJumlah', STATE_SISWA.length + ' siswa');
    }

    function bukaPopupSiswa() {
        isiPopupSiswa();
        const m = document.getElementById('popupSiswa');
        m.classList.remove('hidden');
        m.classList.add('flex');
    }

    function tutupPopupSiswa() {
        const m = document.getElementById('popupSiswa');
        m.classList.add('hidden');
        m.classList.remove('flex');
    }


    // Send Scan Result to Backend
    async function kirimScan(kode, metode) {
        if (metode === 'scan' && sibuk) return;
        sibuk = true;
        const elHasil = document.getElementById('hasil');

        try {
            const res = await fetch(ENDPOINT_SCAN, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': CSRF_TOKEN },
                body: JSON.stringify({ kode: kode, metode: metode }),
            });
            const data = await res.json();
            const sukses = res.ok && (data.status === 'ok' || data.status === 'duplikat');

            elHasil.className = 'px-4 py-2.5 rounded-xl text-xs font-bold text-center min-h-[40px] flex items-center justify-center transition ' +
                (sukses ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : 'bg-rose-50 text-rose-700 border border-rose-200');
            elHasil.textContent = data.message || 'Presensi diproses.';

            if (data.status === 'ok') {
                playBeep();
                if (data.siswa) {
                    document.getElementById('lastScanNama').textContent = data.siswa.nama;
                    document.getElementById('lastScanNisn').textContent = data.siswa.nisn;
                    document.getElementById('lastScanAvatar').textContent = data.siswa.nama.substring(0, 2).toUpperCase();
                    document.getElementById('lastScanBadge').textContent = data.statusAbsen + ' (' + data.jam + ')';
                    document.getElementById('lastScanTime').textContent = data.jam + ' WIB';
                    // Update UI langsung dari state — tanpa reload halaman
                    terapkanAbsenKeState(data.siswa.id, {
                        status: 'Hadir',
                        jam: data.jam,
                        keterangan: data.keterangan,
                        metode: data.metode,
                    });
                }
            }
        } catch (e) {
            elHasil.className = 'px-4 py-2.5 rounded-xl text-xs font-bold text-center min-h-[40px] flex items-center justify-center bg-rose-50 text-rose-700 border border-rose-200';
            elHasil.textContent = 'Gagal terhubung ke server.';
        } finally {
            setTimeout(() => { sibuk = false; }, 2000);
        }
    }

    // Manual Form Submit: siswa dipilih (nama) atau NISN diketik → jadi Hadir hari itu
    const DAFTAR_SISWA_KELAS = @json($daftarNama);

    function tampilkanFeedbackScan(pesan, sukses) {
        const elHasil = document.getElementById('hasil');
        elHasil.className = 'px-4 py-2.5 rounded-xl text-xs font-bold text-center min-h-[40px] flex items-center justify-center transition ' +
            (sukses ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : 'bg-rose-50 text-rose-700 border border-rose-200');
        elHasil.textContent = pesan;
    }

    document.getElementById('formManual').addEventListener('submit', function(e) {
        e.preventDefault();
        const input = document.getElementById('kodeManual');
        const val = input.value.trim();
        if (!val) return;
        input.value = '';

        // Angka (NISN / kode kartu) → langsung ke endpoint scan (server yang memvalidasi)
        const angkaOnly = val.replace(/[^0-9]/g, '');
        if (angkaOnly.length >= 4 && angkaOnly === val.replace(/\s/g, '')) {
            kirimScan(val, 'manual');
            return;
        }

        // Teks nama → cocokkan dengan daftar siswa kelas ini
        const kata = val.toLowerCase();
        const persis = DAFTAR_SISWA_KELAS.filter(s => s.nama.toLowerCase() === kata);
        const mengandung = persis.length ? persis : DAFTAR_SISWA_KELAS.filter(s => s.nama.toLowerCase().includes(kata));

        if (mengandung.length === 0) {
            tampilkanFeedbackScan('Siswa "' + val + '" tidak ditemukan di kelas ini. Cek nama atau gunakan NISN.', false);
            return;
        }
        if (mengandung.length > 1) {
            tampilkanFeedbackScan('Ada ' + mengandung.length + ' siswa dengan nama mirip "' + val + '". Tulis NISN-nya: ' +
                mengandung.map(s => s.nama + ' (' + s.nisn + ')').join(', '), false);
            return;
        }

        // Satu siswa cocok → catat Hadir hari ini lewat endpoint scan (metode manual)
        kirimScan(mengandung[0].nisn, 'manual');
    });

    // Mirror / Non-Mirror: flip hanya transform video, stream kamera tidak di-restart
    function terapkanCermin() {
        const video = document.querySelector('#reader video');
        if (video) video.style.transform = isMirror ? 'scaleX(-1)' : 'scaleX(1)';
    }
    new MutationObserver(terapkanCermin).observe(document.getElementById('reader'), { childList: true, subtree: true });

    function tampilkanErrorKamera(pesan) {
        const elHasil = document.getElementById('hasil');
        if (!elHasil) return;
        elHasil.className = 'px-4 py-2.5 rounded-xl text-xs font-bold text-center min-h-[40px] flex items-center justify-center transition bg-rose-50 text-rose-700 border border-rose-200';
        elHasil.textContent = pesan;
    }

    // Scanner Camera Initialization
    async function initKamera() {
        if (typeof Html5Qrcode === 'undefined') {
            tampilkanErrorKamera('Library scanner belum termuat. Periksa koneksi internet lalu muat ulang halaman.');
            return;
        }
        if (typeof window.isSecureContext !== 'undefined' && !window.isSecureContext) {
            tampilkanErrorKamera('Kamera diblokir browser karena akses via HTTP. Gunakan input manual di bawah.');
            return;
        }
        try {
            if (!scanner) scanner = new Html5Qrcode('reader');
            await scanner.start(
                { facingMode: 'user' },
                KONFIG_KAMERA,
                function onScanSuccess(decodedText) {
                    kirimScan(decodedText, 'scan');
                },
                function onScanFailure() {}
            );
            terapkanCermin();
            return;
        } catch (err) {
            console.log('Scanner error (facingMode user):', err);
        }
        // Fallback browser lama: pilih kamera depan dari daftar perangkat
        try {
            const devices = await Html5Qrcode.getCameras();
            if (!devices || !devices.length) throw new Error('Tidak ada kamera');
            const cocok = devices.find(function (d) { return /front|user|selfie|depan/i.test(d.label || ''); });
            try { await scanner.stop(); } catch (e) {}
            await scanner.start(
                cocok ? cocok.id : devices[0].id,
                KONFIG_KAMERA,
                function onScanSuccess(decodedText) {
                    kirimScan(decodedText, 'scan');
                },
                function onScanFailure() {}
            );
            terapkanCermin();
        } catch (err) {
            console.log('Scanner error:', err);
            tampilkanErrorKamera('Kamera tidak bisa dibuka. Izinkan akses kamera pada browser, atau gunakan input manual di bawah.');
        }
    }

    // Toggle Mirror via ikon kamera kanan atas: real-time, tanpa restart stream
    const btnMirror = document.getElementById('btnGantiKamera');
    btnMirror.addEventListener('click', function() {
        isMirror = !isMirror;
        terapkanCermin();
        btnMirror.setAttribute('aria-pressed', isMirror ? 'true' : 'false');
        btnMirror.title = isMirror ? 'Mirror aktif — klik untuk Non-Mirror' : 'Non-Mirror aktif — klik untuk Mirror';
        btnMirror.classList.toggle('bg-slate-900/75', !isMirror);
        btnMirror.classList.toggle('bg-emerald-600', isMirror);
    });

    document.addEventListener('DOMContentLoaded', function() {
        renderKpi();
        renderRoster();
        initKamera();
    });
</script>
@endsection
