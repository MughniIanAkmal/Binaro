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
                Absensi & Presensi Siswa {{ $kelas->paralel ?? 'Tanpa Kelas' }}
            </h1>
            <p class="text-xs text-slate-500 mt-1">
                Pindai QR code siswa atau status kehadiran siswa
            </p>
        </div>

        <div class="flex items-center gap-3 flex-wrap">
            {{-- Pilih kelas: guru ter-lock hanya melihat kelasnya --}}
            <form method="GET" action="{{ route('guru.absen.index') }}" class="flex items-center gap-2">
                <label class="text-[11px] font-bold text-slate-500">Kelas</label>
                <select name="id_kelas" onchange="this.form.submit()" {{ count($kelasList) <= 1 ? 'disabled title="Guru ini ter-lock ke satu kelas"' : '' }}
                        class="px-3 py-2 text-xs bg-white border border-slate-200/90 rounded-xl text-slate-700 font-semibold focus:outline-none focus:border-primary {{ count($kelasList) <= 1 ? 'opacity-70 cursor-not-allowed' : '' }}">
                    @foreach($kelasList as $k)
                        <option value="{{ $k->id_kelas }}" {{ ($kelasId ?? null) === $k->id_kelas ? 'selected' : '' }}>{{ $k->paralel }}</option>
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
            Presensi {{ $kelas->paralel }} tanggal {{ $selectedDate ? \Carbon\Carbon::parse($selectedDate)->translatedFormat('d F Y') : $tanggalAbsen }} telah dikunci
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
        
        @include('guru.absen._kamera')


        @include('guru.absen._roster')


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

@include('guru.absen._modals')
@include('guru.absen._skrip')

@endsection
