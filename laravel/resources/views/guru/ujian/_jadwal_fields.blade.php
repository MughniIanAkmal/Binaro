@php
    $quiz = $quiz ?? null;
    $isCreate = $quiz === null;

    $sekarang = now();
    $defaultStart = $sekarang->copy()->setSeconds(0);
    // Beri jeda 5 menit dibulatkan ke kelipatan 5 menit agar guru sempat mengisi form sebelum disimpan.
    $roundedMinute = (int) (ceil(($sekarang->minute + 5) / 5) * 5);
    $defaultStart->setMinutes(0)->addMinutes($roundedMinute);

    // Jika sudah mendekati pergantian hari (lewat 23:55), default diarahkan ke besok 07:00 - 23:59 agar jam tutup tetap valid.
    if ($defaultStart->toDateString() !== $sekarang->toDateString() || $defaultStart->format('H:i') >= '23:59') {
        $defaultTgl = $sekarang->copy()->addDay()->format('Y-m-d');
        $defaultJamMulai = '07:00';
    } else {
        $defaultTgl = $defaultStart->format('Y-m-d');
        $defaultJamMulai = $defaultStart->format('H:i');
    }

    $valTglMulai = old('tanggal_mulai', $quiz?->waktu_mulai?->format('Y-m-d') ?? ($isCreate ? $defaultTgl : ''));
    $valJamMulai = old('jam_mulai', $quiz?->waktu_mulai?->format('H:i') ?? ($isCreate ? $defaultJamMulai : ''));
    $valTglSelesai = old('tanggal_selesai', $quiz?->waktu_selesai?->format('Y-m-d') ?? ($isCreate ? $defaultTgl : ''));
    $valJamSelesai = old('jam_selesai', $quiz?->waktu_selesai?->format('H:i') ?? ($isCreate ? '23:59' : ''));

    $origMulai = $quiz?->waktu_mulai?->format('Y-m-d H:i') ?? '';
    $origSelesai = $quiz?->waktu_selesai?->format('Y-m-d H:i') ?? '';
@endphp

<!-- Jadwal Tanggal & Jam (1 Rentang Tanggal & 1 Rentang Jam) -->
<div id="ujian-jadwal-wrapper"
     data-today="{{ $sekarang->format('Y-m-d') }}"
     data-orig-mulai="{{ $origMulai }}"
     data-orig-selesai="{{ $origSelesai }}"
     class="md:col-span-2 p-4 bg-slate-50/80 rounded-2xl border border-slate-200 space-y-3.5 relative">

    {{-- Hidden inputs tetap menjaga nama field untuk controller & validasi backend --}}
    <input type="hidden" name="tanggal_mulai" id="ujian-tgl-mulai" value="{{ $valTglMulai }}">
    <input type="hidden" name="jam_mulai" id="ujian-jam-mulai" value="{{ $valJamMulai }}">
    <input type="hidden" name="tanggal_selesai" id="ujian-tgl-selesai" value="{{ $valTglSelesai }}">
    <input type="hidden" name="jam_selesai" id="ujian-jam-selesai" value="{{ $valJamSelesai }}">

    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 pb-2.5 border-b border-slate-200/80">
        <div>
            <span class="text-xs font-bold text-slate-800 flex items-center gap-2">
                <i class="fas fa-calendar-days text-primary"></i>
                <span>Jadwal Ujian (Rentang Tanggal &amp; Jam Pelaksanaan)</span>
            </span>
            <p class="text-[10.5px] text-slate-500 mt-0.5">
                Pilih rentang tanggal dan jam pelaksanaan (bisa di tanggal yang sama). Tanggal lampau &amp; jam mundur otomatis dinonaktifkan.
            </p>
        </div>
        <button type="button" id="btn-kosongkan-jadwal"
                class="text-[10.5px] font-bold text-slate-600 hover:text-rose-600 bg-white border border-slate-200 px-2.5 py-1.5 rounded-lg transition self-start sm:self-auto shrink-0">
            <i class="fas fa-eraser mr-1"></i> Kosongkan Jadwal
        </button>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-2 gap-4 items-start">
        <!-- Trigger 1: Rentang Tanggal -->
        <div>
            <label class="block text-[11px] font-bold text-slate-700 mb-1.5">
                Rentang Tanggal Ujian (Mulai &ndash; Selesai)
            </label>
            <button type="button" id="btn-toggle-kalender"
                    class="w-full px-3.5 py-2.5 bg-white border border-slate-200 hover:border-primary rounded-xl flex items-center justify-between gap-2 text-left transition shadow-2xs">
                <span class="flex items-center gap-2.5 min-w-0">
                    <span class="w-8 h-8 rounded-lg bg-primary/10 text-primary flex items-center justify-center shrink-0">
                        <i class="fas fa-calendar-week text-xs"></i>
                    </span>
                    <span class="min-w-0">
                        <span id="display-rentang-tanggal" class="block text-xs font-bold text-slate-800 truncate">Pilih rentang tanggal...</span>
                        <span id="display-meta-tanggal" class="block text-[10px] text-slate-400">Klik untuk memilih tanggal mulai &amp; selesai</span>
                    </span>
                </span>
                <i class="fas fa-chevron-down text-[10px] text-slate-400 shrink-0"></i>
            </button>

            @if($errors->has('tanggal_mulai') || $errors->has('tanggal_selesai'))
                <p class="text-[10.5px] text-rose-600 font-semibold mt-1">
                    {{ $errors->first('tanggal_mulai') ?: $errors->first('tanggal_selesai') }}
                </p>
            @endif
        </div>

        <!-- Trigger 2: Rentang Jam -->
        <div>
            <label class="block text-[11px] font-bold text-slate-700 mb-1.5">
                Rentang Jam Ujian (Dari &rarr; Sampai)
            </label>
            <button type="button" id="btn-toggle-jam"
                    class="w-full px-3.5 py-2.5 bg-white border border-slate-200 hover:border-primary rounded-xl flex items-center justify-between gap-2 text-left transition shadow-2xs">
                <span class="flex items-center gap-2.5 min-w-0">
                    <span class="w-8 h-8 rounded-lg bg-emerald-50 text-emerald-600 flex items-center justify-center shrink-0">
                        <i class="fas fa-clock text-xs"></i>
                    </span>
                    <span class="min-w-0">
                        <span id="display-rentang-jam" class="block text-xs font-bold text-slate-800 truncate">Pilih rentang jam...</span>
                        <span id="display-meta-jam" class="block text-[10px] text-slate-400">Klik untuk atur jam dibuka &amp; ditutup</span>
                    </span>
                </span>
                <i class="fas fa-chevron-down text-[10px] text-slate-400 shrink-0"></i>
            </button>

            @if($errors->has('jam_mulai') || $errors->has('jam_selesai'))
                <p class="text-[10.5px] text-rose-600 font-semibold mt-1">
                    {{ $errors->first('jam_mulai') ?: $errors->first('jam_selesai') }}
                </p>
            @endif
        </div>
    </div>

    <!-- PANEL 1: PEMILIH RENTANG TANGGAL TERPADU (Pola identik dengan panel jam) -->
    <div id="panel-kalender-ujian"
         class="hidden p-4 bg-white border border-slate-200 rounded-2xl shadow-lg space-y-3.5">

        <div id="tgl-warning-note" class="hidden px-2.5 py-1.5 rounded-lg bg-amber-50 border border-amber-200 text-[10.5px] font-semibold text-amber-800 flex items-center gap-1.5">
            <i class="fas fa-triangle-exclamation text-amber-500 shrink-0"></i>
            <span id="tgl-warning-text"></span>
        </div>

        <!-- Baris Utama Rentang Tanggal Berdampingan (hanya tampilan baca, pilih lewat kalender di bawah) -->
        <div class="grid grid-cols-[1fr_auto_1fr] items-end gap-2 bg-slate-50 p-2.5 rounded-xl border border-slate-200/80">
            <div>
                <span class="block text-[10px] font-extrabold text-emerald-700 uppercase tracking-wide mb-1">
                    Dari Tanggal
                </span>
                <div id="ui-tgl-mulai"
                     class="w-full px-2.5 py-1.5 text-xs font-bold bg-white border border-slate-200 rounded-lg text-slate-800 select-none">
                    {{ $valTglMulai ?: 'Pilih di kalender' }}
                </div>
            </div>
            <div class="pb-2 text-slate-400 font-bold text-xs px-1">
                <i class="fas fa-arrow-right"></i>
            </div>
            <div>
                <span class="block text-[10px] font-extrabold text-rose-700 uppercase tracking-wide mb-1">
                    Sampai Tanggal
                </span>
                <div id="ui-tgl-selesai"
                     class="w-full px-2.5 py-1.5 text-xs font-bold bg-white border border-slate-200 rounded-lg text-slate-800 select-none">
                    {{ $valTglSelesai ?: 'Pilih di kalender' }}
                </div>
            </div>
        </div>

        <!-- Kalender Berdampingan (Pilih Tanggal Mulai | Pilih Tanggal Selesai) -->
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4 pt-1">
            <!-- Kolom Kiri: Pilih Tanggal Mulai -->
            <div class="space-y-2">
                <div class="flex items-center justify-between">
                    <span class="text-[10px] font-bold text-slate-500 uppercase">Pilih Tanggal Mulai</span>
                    <div class="flex items-center gap-1.5">
                        <button type="button" id="btn-prev-month-mulai"
                                class="w-6 h-6 rounded-md border border-slate-200 flex items-center justify-center text-[10px] text-slate-600 hover:bg-slate-100 disabled:opacity-35 disabled:cursor-not-allowed transition"
                                aria-label="Bulan Mulai Sebelumnya">
                            <i class="fas fa-chevron-left"></i>
                        </button>
                        <span id="label-month-mulai" class="text-[11px] font-extrabold text-slate-800 min-w-[96px] text-center"></span>
                        <button type="button" id="btn-next-month-mulai"
                                class="w-6 h-6 rounded-md border border-slate-200 flex items-center justify-center text-[10px] text-slate-600 hover:bg-slate-100 transition"
                                aria-label="Bulan Mulai Berikutnya">
                            <i class="fas fa-chevron-right"></i>
                        </button>
                    </div>
                </div>
                <div class="grid grid-cols-7 gap-1 text-center text-[10px] font-bold text-slate-400">
                    <span>Min</span><span>Sen</span><span>Sel</span><span>Rab</span><span>Kam</span><span>Jum</span><span>Sab</span>
                </div>
                <div id="grid-tgl-mulai" class="grid grid-cols-7 gap-1 text-center"></div>
            </div>

            <!-- Kolom Kanan: Pilih Tanggal Selesai -->
            <div class="space-y-2 md:border-l md:border-slate-100 md:pl-4">
                <div class="flex items-center justify-between">
                    <span class="text-[10px] font-bold text-slate-500 uppercase">Pilih Tanggal Selesai</span>
                    <div class="flex items-center gap-1.5">
                        <button type="button" id="btn-prev-month-selesai"
                                class="w-6 h-6 rounded-md border border-slate-200 flex items-center justify-center text-[10px] text-slate-600 hover:bg-slate-100 disabled:opacity-35 disabled:cursor-not-allowed transition"
                                aria-label="Bulan Selesai Sebelumnya">
                            <i class="fas fa-chevron-left"></i>
                        </button>
                        <span id="label-month-selesai" class="text-[11px] font-extrabold text-slate-800 min-w-[96px] text-center"></span>
                        <button type="button" id="btn-next-month-selesai"
                                class="w-6 h-6 rounded-md border border-slate-200 flex items-center justify-center text-[10px] text-slate-600 hover:bg-slate-100 transition"
                                aria-label="Bulan Selesai Berikutnya">
                            <i class="fas fa-chevron-right"></i>
                        </button>
                    </div>
                </div>
                <div class="grid grid-cols-7 gap-1 text-center text-[10px] font-bold text-slate-400">
                    <span>Min</span><span>Sen</span><span>Sel</span><span>Rab</span><span>Kam</span><span>Jum</span><span>Sab</span>
                </div>
                <div id="grid-tgl-selesai" class="grid grid-cols-7 gap-1 text-center"></div>
            </div>
        </div>

        <!-- Preset Tanggal Cepat -->
        <div class="flex flex-wrap items-center justify-between gap-2 pt-2 border-t border-slate-100">
            <div class="flex flex-wrap items-center gap-1">
                <span class="text-[10px] font-semibold text-slate-400 mr-1">Cepat:</span>
                <button type="button" data-quick-date="today" class="px-2 py-1 rounded-lg bg-slate-100 hover:bg-primary hover:text-white text-[10px] font-bold text-slate-700 transition">Hari Ini</button>
                <button type="button" data-quick-date="tomorrow" class="px-2 py-1 rounded-lg bg-slate-100 hover:bg-primary hover:text-white text-[10px] font-bold text-slate-700 transition">Besok</button>
                <button type="button" data-quick-date="same" class="px-2 py-1 rounded-lg bg-slate-100 hover:bg-primary hover:text-white text-[10px] font-bold text-slate-700 transition">Tanggal Sama</button>
                <button type="button" data-quick-date="1" class="px-2 py-1 rounded-lg bg-slate-100 hover:bg-primary hover:text-white text-[10px] font-bold text-slate-700 transition">+1 Hari</button>
                <button type="button" data-quick-date="3" class="px-2 py-1 rounded-lg bg-slate-100 hover:bg-primary hover:text-white text-[10px] font-bold text-slate-700 transition">+3 Hari</button>
                <button type="button" data-quick-date="7" class="px-2 py-1 rounded-lg bg-slate-100 hover:bg-primary hover:text-white text-[10px] font-bold text-slate-700 transition">+7 Hari</button>
            </div>
            <button type="button" id="btn-tutup-kalender" class="px-2.5 py-1 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 text-[10px] font-bold">
                Selesai
            </button>
        </div>
    </div>

    <!-- PANEL 2: PEMILIH RENTANG JAM TERPADU -->
    <div id="panel-jam-ujian"
         class="hidden p-4 bg-white border border-slate-200 rounded-2xl shadow-lg space-y-3.5">

        <div id="jam-warning-note" class="hidden px-2.5 py-1.5 rounded-lg bg-amber-50 border border-amber-200 text-[10.5px] font-semibold text-amber-800 flex items-center gap-1.5">
            <i class="fas fa-triangle-exclamation text-amber-500 shrink-0"></i>
            <span id="jam-warning-text"></span>
        </div>

        <!-- Baris Utama Rentang Jam Berdampingan -->
        <div class="grid grid-cols-[1fr_auto_1fr] items-end gap-2 bg-slate-50 p-2.5 rounded-xl border border-slate-200/80">
            <div>
                <label for="ui-jam-mulai" class="block text-[10px] font-extrabold text-emerald-700 uppercase tracking-wide mb-1">
                    Dari Jam
                </label>
                <input type="time" id="ui-jam-mulai" value="{{ $valJamMulai }}"
                       class="w-full px-2.5 py-1.5 text-xs font-bold bg-white border border-slate-200 rounded-lg focus:outline-none focus:border-primary">
            </div>
            <div class="pb-2 text-slate-400 font-bold text-xs px-1">
                <i class="fas fa-arrow-right"></i>
            </div>
            <div>
                <label for="ui-jam-selesai" class="block text-[10px] font-extrabold text-rose-700 uppercase tracking-wide mb-1">
                    Sampai Jam
                </label>
                <input type="time" id="ui-jam-selesai" value="{{ $valJamSelesai }}"
                       class="w-full px-2.5 py-1.5 text-xs font-bold bg-white border border-slate-200 rounded-lg focus:outline-none focus:border-primary">
            </div>
        </div>

        <!-- Pemilih Cepat Jam & Menit Terpadu -->
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4 pt-1">
            <!-- Grid Pilih Jam Mulai -->
            <div class="space-y-1.5">
                <div class="text-[10px] font-bold text-slate-500 uppercase">Pilih Jam Mulai</div>
                <div id="grid-hour-mulai" class="grid grid-cols-6 gap-1"></div>
                <div id="grid-min-mulai" class="grid grid-cols-4 gap-1 pt-0.5"></div>
            </div>

            <!-- Grid Pilih Jam Selesai -->
            <div class="space-y-1.5 md:border-l md:border-slate-100 md:pl-4">
                <div class="text-[10px] font-bold text-slate-500 uppercase">Pilih Jam Selesai</div>
                <div id="grid-hour-selesai" class="grid grid-cols-6 gap-1"></div>
                <div id="grid-min-selesai" class="grid grid-cols-5 gap-1 pt-0.5"></div>
            </div>
        </div>

        <!-- Preset Durasi Rentang Cepat -->
        <div class="flex flex-wrap items-center justify-between gap-2 pt-2 border-t border-slate-100">
            <div class="flex flex-wrap items-center gap-1">
                <span class="text-[10px] font-semibold text-slate-400 mr-1">Cepat:</span>
                <button type="button" data-quick-duration="60" class="px-2 py-1 rounded-lg bg-slate-100 hover:bg-primary hover:text-white disabled:opacity-35 disabled:cursor-not-allowed text-[10px] font-bold text-slate-700 transition">+1 Jam</button>
                <button type="button" data-quick-duration="120" class="px-2 py-1 rounded-lg bg-slate-100 hover:bg-primary hover:text-white disabled:opacity-35 disabled:cursor-not-allowed text-[10px] font-bold text-slate-700 transition">+2 Jam</button>
                <button type="button" data-quick-duration="180" class="px-2 py-1 rounded-lg bg-slate-100 hover:bg-primary hover:text-white disabled:opacity-35 disabled:cursor-not-allowed text-[10px] font-bold text-slate-700 transition">+3 Jam</button>
                <button type="button" data-quick-duration="eod" class="px-2 py-1 rounded-lg bg-slate-100 hover:bg-primary hover:text-white disabled:opacity-35 disabled:cursor-not-allowed text-[10px] font-bold text-slate-700 transition">s/d 23:59</button>
            </div>
            <button type="button" id="btn-tutup-jam" class="px-2.5 py-1 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 text-[10px] font-bold">
                Selesai
            </button>
        </div>
    </div>
</div>

<script>
(function () {
    const wrapper = document.getElementById('ujian-jadwal-wrapper');
    if (!wrapper) return;

    const hidTglMulai = document.getElementById('ujian-tgl-mulai');
    const hidJamMulai = document.getElementById('ujian-jam-mulai');
    const hidTglSelesai = document.getElementById('ujian-tgl-selesai');
    const hidJamSelesai = document.getElementById('ujian-jam-selesai');

    // Elemen Panel Tanggal
    const btnCal = document.getElementById('btn-toggle-kalender');
    const panelCal = document.getElementById('panel-kalender-ujian');
    const uiTglMulai = document.getElementById('ui-tgl-mulai');
    const uiTglSelesai = document.getElementById('ui-tgl-selesai');
    const gridTglMulai = document.getElementById('grid-tgl-mulai');
    const gridTglSelesai = document.getElementById('grid-tgl-selesai');
    const labelMonthMulai = document.getElementById('label-month-mulai');
    const labelMonthSelesai = document.getElementById('label-month-selesai');
    const btnPrevMonthMulai = document.getElementById('btn-prev-month-mulai');
    const btnNextMonthMulai = document.getElementById('btn-next-month-mulai');
    const btnPrevMonthSelesai = document.getElementById('btn-prev-month-selesai');
    const btnNextMonthSelesai = document.getElementById('btn-next-month-selesai');
    const tglWarnBox = document.getElementById('tgl-warning-note');
    const tglWarnText = document.getElementById('tgl-warning-text');

    // Elemen Panel Jam
    const btnJam = document.getElementById('btn-toggle-jam');
    const panelJam = document.getElementById('panel-jam-ujian');
    const uiJamMulai = document.getElementById('ui-jam-mulai');
    const uiJamSelesai = document.getElementById('ui-jam-selesai');
    const gridHourMulai = document.getElementById('grid-hour-mulai');
    const gridMinMulai = document.getElementById('grid-min-mulai');
    const gridHourSelesai = document.getElementById('grid-hour-selesai');
    const gridMinSelesai = document.getElementById('grid-min-selesai');
    const jamWarnBox = document.getElementById('jam-warning-note');
    const jamWarnText = document.getElementById('jam-warning-text');

    const dispTgl = document.getElementById('display-rentang-tanggal');
    const metaTgl = document.getElementById('display-meta-tanggal');
    const dispJam = document.getElementById('display-rentang-jam');
    const metaJam = document.getElementById('display-meta-jam');

    const MONTHS_ID = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
    const MONTHS_SHORT = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agt', 'Sep', 'Okt', 'Nov', 'Des'];
    const DAYS_SHORT = ['Min', 'Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab'];
    const MINUTE_CHIPS_START = ['00', '15', '30', '45'];
    const MINUTE_CHIPS_END = ['00', '15', '30', '45', '59'];

    const origMulai = wrapper.dataset.origMulai || '';
    const origSelesai = wrapper.dataset.origSelesai || '';

    function pad(n) {
        return String(n).padStart(2, '0');
    }

    function getNow() {
        const d = new Date();
        const todayStr = `${d.getFullYear()}-${pad(d.getMonth() + 1)}-${pad(d.getDate())}`;
        return {
            date: d,
            todayStr,
            year: d.getFullYear(),
            month: d.getMonth(),
            hour: d.getHours(),
            minute: d.getMinutes(),
            nowMinTotal: d.getHours() * 60 + d.getMinutes(),
            nowTimeStr: `${pad(d.getHours())}:${pad(d.getMinutes())}`,
        };
    }

    function parseYmd(str) {
        if (!str || !/^\d{4}-\d{2}-\d{2}$/.test(str)) return null;
        const [y, m, d] = str.split('-').map(Number);
        return new Date(y, m - 1, d);
    }

    function formatYmd(dateObj) {
        return `${dateObj.getFullYear()}-${pad(dateObj.getMonth() + 1)}-${pad(dateObj.getDate())}`;
    }

    function formatPrettyDate(str, withDay = false) {
        const d = parseYmd(str);
        if (!d) return '';
        const base = `${pad(d.getDate())} ${MONTHS_SHORT[d.getMonth()]} ${d.getFullYear()}`;
        return withDay ? `${DAYS_SHORT[d.getDay()]}, ${base}` : base;
    }

    function addDaysStr(str, days) {
        const d = parseYmd(str);
        if (!d) return str;
        d.setDate(d.getDate() + days);
        return formatYmd(d);
    }

    function timeToMins(str) {
        if (!str || !/^\d{2}:\d{2}$/.test(str)) return null;
        const [h, m] = str.split(':').map(Number);
        return h * 60 + m;
    }

    function minsToTime(total) {
        const clamped = Math.max(0, Math.min(23 * 60 + 59, total));
        return `${pad(Math.floor(clamped / 60))}:${pad(clamped % 60)}`;
    }

    function setTglWarning(msg) {
        if (!msg) {
            tglWarnBox.classList.add('hidden');
            tglWarnText.textContent = '';
            return;
        }
        tglWarnText.textContent = msg;
        tglWarnBox.classList.remove('hidden');
    }

    function setJamWarning(msg) {
        if (!msg) {
            jamWarnBox.classList.add('hidden');
            jamWarnText.textContent = '';
            return;
        }
        jamWarnText.textContent = msg;
        jamWarnBox.classList.remove('hidden');
    }

    function isOriginalMulai() {
        return origMulai !== '' && `${hidTglMulai.value} ${hidJamMulai.value}` === origMulai;
    }

    function isOriginalSelesai() {
        return origSelesai !== '' && `${hidTglSelesai.value} ${hidJamSelesai.value}` === origSelesai;
    }

    // Menjaga seluruh tanggal & jam selalu valid (tidak lampau & tidak mundur)
    function enforceConstraints(userAction = false) {
        const now = getNow();
        let tglM = hidTglMulai.value;
        let tglS = hidTglSelesai.value;
        let jamM = hidJamMulai.value;
        let jamS = hidJamSelesai.value;
        let tglWarn = '';
        let jamWarn = '';

        if (!tglM && !tglS && !jamM && !jamS) {
            uiTglMulai.textContent = 'Pilih di kalender';
            uiTglSelesai.textContent = 'Pilih di kalender';
            uiJamMulai.value = '';
            uiJamSelesai.value = '';
            uiJamMulai.min = '';
            uiJamSelesai.min = '';
            setTglWarning('');
            setJamWarning('');
            return;
        }

        if (!tglM) tglM = tglS && tglS >= now.todayStr ? tglS : now.todayStr;
        if (!tglS) tglS = tglM;
        if (!jamM) jamM = tglM === now.todayStr ? now.nowTimeStr : '07:00';
        if (!jamS) jamS = '23:59';

        if (!isOriginalMulai() && tglM < now.todayStr) {
            tglM = now.todayStr;
            if (userAction) tglWarn = 'Tanggal mulai tidak boleh memilih tanggal lampau.';
        }
        if (tglS < tglM) {
            tglS = tglM;
            if (userAction) tglWarn = tglWarn || 'Tanggal selesai disesuaikan agar tidak mundur dari tanggal mulai.';
        }
        if (!isOriginalSelesai() && tglS < now.todayStr) {
            tglS = tglM >= now.todayStr ? tglM : now.todayStr;
            if (userAction) tglWarn = tglWarn || 'Tanggal selesai tidak boleh memilih tanggal lampau.';
        }

        let minStartTotal = 0;
        if (tglM === now.todayStr && !isOriginalMulai()) {
            minStartTotal = now.nowMinTotal;
            const curStartTotal = timeToMins(jamM);
            if (curStartTotal === null || curStartTotal < minStartTotal) {
                if (minStartTotal >= 23 * 60 + 59 && tglM === tglS && userAction) {
                    tglM = addDaysStr(now.todayStr, 1);
                    tglS = tglM;
                    jamM = '07:00';
                    minStartTotal = 0;
                    tglWarn = 'Hari ini hampir berakhir, tanggal dialihkan ke besok mulai 07:00.';
                } else {
                    jamM = minsToTime(minStartTotal);
                    if (userAction) jamWarn = `Jam dibuka pada hari ini minimal pukul ${jamM}.`;
                }
            }
        }

        if (tglM === tglS) {
            const startTotal = timeToMins(jamM);
            if (startTotal >= 23 * 60 + 59) {
                jamM = '23:58';
            }
        }

        let minEndTotal = 0;
        if (tglS === now.todayStr && !isOriginalSelesai()) {
            minEndTotal = Math.max(minEndTotal, now.nowMinTotal + 1);
        }
        if (tglM === tglS) {
            minEndTotal = Math.max(minEndTotal, (timeToMins(jamM) ?? 0) + 1);
        }

        const curEndTotal = timeToMins(jamS);
        if (curEndTotal === null || curEndTotal < minEndTotal) {
            const target = (tglM === tglS)
                ? Math.min(23 * 60 + 59, Math.max(minEndTotal, (timeToMins(jamM) ?? 0) + 60))
                : minEndTotal;
            jamS = minsToTime(target);
            if (userAction) {
                jamWarn = jamWarn || 'Jam ditutup disesuaikan agar tidak mundur dari jam dibuka.';
            }
        }

        hidTglMulai.value = tglM;
        hidTglSelesai.value = tglS;
        hidJamMulai.value = jamM;
        hidJamSelesai.value = jamS;

        uiTglMulai.textContent = formatPrettyDate(tglM, true);
        uiTglSelesai.textContent = formatPrettyDate(tglS, true);

        uiJamMulai.value = jamM;
        uiJamSelesai.value = jamS;
        uiJamMulai.min = (tglM === now.todayStr && !isOriginalMulai()) ? now.nowTimeStr : '00:00';
        uiJamSelesai.min = (tglM === tglS || (tglS === now.todayStr && !isOriginalSelesai())) ? minsToTime(minEndTotal) : '00:00';

        setTglWarning(tglWarn);
        setJamWarning(jamWarn);
    }

    function updateSummaryDisplays() {
        const tglM = hidTglMulai.value;
        const tglS = hidTglSelesai.value;
        const jamM = hidJamMulai.value;
        const jamS = hidJamSelesai.value;

        if (!tglM || !tglS) {
            dispTgl.textContent = 'Tanpa batas tanggal';
            dispTgl.className = 'block text-xs font-semibold text-slate-400 truncate';
            metaTgl.textContent = 'Klik untuk memilih rentang tanggal ujian';
        } else if (tglM === tglS) {
            dispTgl.textContent = formatPrettyDate(tglM, true);
            dispTgl.className = 'block text-xs font-bold text-slate-800 truncate';
            metaTgl.textContent = '1 hari (tanggal dibuka & ditutup sama)';
        } else {
            const d1 = parseYmd(tglM);
            const d2 = parseYmd(tglS);
            const diffDays = Math.round((d2 - d1) / 86400000) + 1;
            dispTgl.textContent = `${formatPrettyDate(tglM)}  →  ${formatPrettyDate(tglS)}`;
            dispTgl.className = 'block text-xs font-bold text-slate-800 truncate';
            metaTgl.textContent = `Rentang ${diffDays} hari pelaksanaan`;
        }

        if (!jamM || !jamS) {
            dispJam.textContent = 'Tanpa batas jam';
            dispJam.className = 'block text-xs font-semibold text-slate-400 truncate';
            metaJam.textContent = 'Klik untuk mengatur jam dibuka & ditutup';
        } else {
            dispJam.textContent = `${jamM}  →  ${jamS}`;
            dispJam.className = 'block text-xs font-bold text-slate-800 truncate';
            const m1 = timeToMins(jamM);
            const m2 = timeToMins(jamS);
            if (tglM && tglS && tglM === tglS && m2 > m1) {
                const dur = m2 - m1;
                const j = Math.floor(dur / 60);
                const m = dur % 60;
                const parts = [];
                if (j > 0) parts.push(`${j} jam`);
                if (m > 0) parts.push(`${m} menit`);
                metaJam.textContent = `Di hari yang sama · Rentang ${parts.join(' ')}`;
            } else if (tglM && tglS && tglS > tglM) {
                metaJam.textContent = `Dibuka pukul ${jamM}, ditutup pukul ${jamS}`;
            } else {
                metaJam.textContent = 'Jam pelaksanaan ujian';
            }
        }
    }

    // State bulan kalender Mulai & Selesai
    const nowInit = getNow();
    const initStart = parseYmd(hidTglMulai.value);
    const initEnd = parseYmd(hidTglSelesai.value);
    let viewStartYear = initStart && formatYmd(initStart) >= nowInit.todayStr ? initStart.getFullYear() : nowInit.year;
    let viewStartMonth = initStart && formatYmd(initStart) >= nowInit.todayStr ? initStart.getMonth() : nowInit.month;
    let viewEndYear = initEnd && formatYmd(initEnd) >= nowInit.todayStr ? initEnd.getFullYear() : viewStartYear;
    let viewEndMonth = initEnd && formatYmd(initEnd) >= nowInit.todayStr ? initEnd.getMonth() : viewStartMonth;

    function renderSingleDateColumn({
        gridEl, labelEl, prevBtn, viewYear, viewMonth,
        minSelectableDate, selectedDate, rangeStart, rangeEnd, role
    }) {
        const now = getNow();
        const minDateObj = parseYmd(minSelectableDate) || now.date;
        const minY = minDateObj.getFullYear();
        const minM = minDateObj.getMonth();

        labelEl.textContent = `${MONTHS_ID[viewMonth]} ${viewYear}`;
        prevBtn.disabled = viewYear < minY || (viewYear === minY && viewMonth <= minM);

        const firstDay = new Date(viewYear, viewMonth, 1).getDay();
        const daysInMonth = new Date(viewYear, viewMonth + 1, 0).getDate();
        gridEl.innerHTML = '';

        for (let i = 0; i < firstDay; i++) {
            const empty = document.createElement('span');
            empty.className = 'h-7';
            gridEl.appendChild(empty);
        }

        for (let day = 1; day <= daysInMonth; day++) {
            const dateStr = `${viewYear}-${pad(viewMonth + 1)}-${pad(day)}`;
            const disabled = dateStr < minSelectableDate;
            const isSelected = selectedDate && dateStr === selectedDate;
            const isToday = dateStr === now.todayStr;
            const inRange = rangeStart && rangeEnd && dateStr >= rangeStart && dateStr <= rangeEnd && !isSelected;

            const btn = document.createElement('button');
            btn.type = 'button';
            btn.textContent = day;
            btn.disabled = disabled;

            let cls = 'h-7 rounded text-[10.5px] font-bold border transition flex items-center justify-center ';
            if (disabled) {
                cls += 'bg-slate-50 text-slate-300 border-slate-100 cursor-not-allowed';
            } else if (isSelected) {
                cls += role === 'mulai'
                    ? 'bg-emerald-600 text-white border-emerald-600 shadow-2xs'
                    : 'bg-rose-600 text-white border-rose-600 shadow-2xs';
            } else if (inRange) {
                cls += role === 'mulai'
                    ? 'bg-emerald-50 text-emerald-700 border-emerald-200 hover:border-emerald-400'
                    : 'bg-rose-50 text-rose-700 border-rose-200 hover:border-rose-400';
            } else {
                cls += role === 'mulai'
                    ? 'bg-white text-slate-700 border-slate-200 hover:border-emerald-500 hover:text-emerald-700'
                    : 'bg-white text-slate-700 border-slate-200 hover:border-rose-500 hover:text-rose-700';
            }

            if (isToday && !isSelected && !disabled) {
                cls += ' ring-1 ring-primary/40';
            }
            btn.className = cls;

            if (!disabled) {
                btn.addEventListener('click', function () {
                    if (role === 'mulai') {
                        hidTglMulai.value = dateStr;
                        if (!hidTglSelesai.value || hidTglSelesai.value < dateStr) {
                            hidTglSelesai.value = dateStr;
                        }
                        if (!hidJamMulai.value) {
                            hidJamMulai.value = dateStr === now.todayStr ? now.nowTimeStr : '07:00';
                        }
                        if (!hidJamSelesai.value) {
                            hidJamSelesai.value = '23:59';
                        }
                        // Pastikan bulan kalender selesai tidak tertinggal di belakang tanggal mulai baru
                        const dMulai = parseYmd(dateStr);
                        if (viewEndYear < dMulai.getFullYear() || (viewEndYear === dMulai.getFullYear() && viewEndMonth < dMulai.getMonth())) {
                            viewEndYear = dMulai.getFullYear();
                            viewEndMonth = dMulai.getMonth();
                        }
                    } else {
                        if (!hidTglMulai.value) {
                            hidTglMulai.value = now.todayStr;
                        }
                        hidTglSelesai.value = dateStr;
                        if (!hidJamMulai.value) {
                            hidJamMulai.value = hidTglMulai.value === now.todayStr ? now.nowTimeStr : '07:00';
                        }
                        if (!hidJamSelesai.value) {
                            hidJamSelesai.value = '23:59';
                        }
                    }
                    enforceConstraints(true);
                    updateSummaryDisplays();
                    renderDatePickers();
                    renderTimePickers();
                });
            }

            gridEl.appendChild(btn);
        }
    }

    function renderDatePickers() {
        const now = getNow();
        const tglM = hidTglMulai.value || now.todayStr;
        const tglS = hidTglSelesai.value || tglM;
        const minEnd = tglM >= now.todayStr ? tglM : now.todayStr;

        renderSingleDateColumn({
            gridEl: gridTglMulai,
            labelEl: labelMonthMulai,
            prevBtn: btnPrevMonthMulai,
            viewYear: viewStartYear,
            viewMonth: viewStartMonth,
            minSelectableDate: now.todayStr,
            selectedDate: hidTglMulai.value,
            rangeStart: hidTglMulai.value,
            rangeEnd: hidTglSelesai.value,
            role: 'mulai',
        });

        renderSingleDateColumn({
            gridEl: gridTglSelesai,
            labelEl: labelMonthSelesai,
            prevBtn: btnPrevMonthSelesai,
            viewYear: viewEndYear,
            viewMonth: viewEndMonth,
            minSelectableDate: minEnd,
            selectedDate: hidTglSelesai.value,
            rangeStart: hidTglMulai.value,
            rangeEnd: hidTglSelesai.value,
            role: 'selesai',
        });
    }

    function renderTimePickers() {
        const now = getNow();
        const tglM = hidTglMulai.value || now.todayStr;
        const tglS = hidTglSelesai.value || tglM;
        const sameDay = tglM === tglS;

        const jamM = hidJamMulai.value || (tglM === now.todayStr ? now.nowTimeStr : '07:00');
        const jamS = hidJamSelesai.value || '23:59';
        const [curStartH, curStartM] = jamM.split(':').map(Number);
        const [curEndH, curEndM] = jamS.split(':').map(Number);

        const minStartTotal = (tglM === now.todayStr) ? now.nowMinTotal : 0;
        const maxStartTotal = sameDay ? 23 * 60 + 58 : 23 * 60 + 59;

        gridHourMulai.innerHTML = '';
        for (let h = 0; h < 24; h++) {
            const disabled = (h * 60 + 59) < minStartTotal || (h * 60) > maxStartTotal;
            const active = h === curStartH;

            const btn = document.createElement('button');
            btn.type = 'button';
            btn.textContent = pad(h);
            btn.disabled = disabled;
            btn.className = 'py-1 rounded text-[10px] font-bold border transition ' + (
                disabled
                    ? 'bg-slate-50 text-slate-300 border-slate-100 cursor-not-allowed'
                    : active
                        ? 'bg-emerald-600 text-white border-emerald-600 shadow-2xs'
                        : 'bg-white text-slate-700 border-slate-200 hover:border-emerald-500 hover:text-emerald-700'
            );

            if (!disabled) {
                btn.addEventListener('click', function () {
                    let targetMin = isNaN(curStartM) ? 0 : curStartM;
                    let total = h * 60 + targetMin;
                    if (total < minStartTotal) total = minStartTotal;
                    if (total > maxStartTotal) total = maxStartTotal;
                    if (!hidTglMulai.value) {
                        hidTglMulai.value = tglM;
                        hidTglSelesai.value = tglS;
                    }
                    hidJamMulai.value = minsToTime(total);
                    enforceConstraints(true);
                    updateSummaryDisplays();
                    renderTimePickers();
                });
            }
            gridHourMulai.appendChild(btn);
        }

        gridMinMulai.innerHTML = '';
        MINUTE_CHIPS_START.forEach((mStr) => {
            const mVal = Number(mStr);
            const total = (isNaN(curStartH) ? 7 : curStartH) * 60 + mVal;
            const disabled = total < minStartTotal || total > maxStartTotal;
            const active = mVal === curStartM;

            const btn = document.createElement('button');
            btn.type = 'button';
            btn.textContent = ':' + mStr;
            btn.disabled = disabled;
            btn.className = 'py-1 rounded text-[10px] font-bold border transition ' + (
                disabled
                    ? 'bg-slate-50 text-slate-300 border-slate-100 cursor-not-allowed'
                    : active
                        ? 'bg-emerald-100 text-emerald-800 border-emerald-400'
                        : 'bg-slate-50 text-slate-600 border-slate-200 hover:border-emerald-400'
            );
            if (!disabled) {
                btn.addEventListener('click', function () {
                    if (!hidTglMulai.value) {
                        hidTglMulai.value = tglM;
                        hidTglSelesai.value = tglS;
                    }
                    hidJamMulai.value = `${pad(isNaN(curStartH) ? 7 : curStartH)}:${mStr}`;
                    enforceConstraints(true);
                    updateSummaryDisplays();
                    renderTimePickers();
                });
            }
            gridMinMulai.appendChild(btn);
        });

        let minEndTotal = 0;
        if (tglS === now.todayStr) minEndTotal = Math.max(minEndTotal, now.nowMinTotal + 1);
        if (sameDay) minEndTotal = Math.max(minEndTotal, (timeToMins(jamM) ?? 0) + 1);

        gridHourSelesai.innerHTML = '';
        for (let h = 0; h < 24; h++) {
            const disabled = (h * 60 + 59) < minEndTotal;
            const active = h === curEndH;

            const btn = document.createElement('button');
            btn.type = 'button';
            btn.textContent = pad(h);
            btn.disabled = disabled;
            btn.className = 'py-1 rounded text-[10px] font-bold border transition ' + (
                disabled
                    ? 'bg-slate-50 text-slate-300 border-slate-100 cursor-not-allowed'
                    : active
                        ? 'bg-rose-600 text-white border-rose-600 shadow-2xs'
                        : 'bg-white text-slate-700 border-slate-200 hover:border-rose-500 hover:text-rose-700'
            );

            if (!disabled) {
                btn.addEventListener('click', function () {
                    let targetMin = isNaN(curEndM) ? 0 : curEndM;
                    let total = h * 60 + targetMin;
                    if (total < minEndTotal) total = minEndTotal;
                    if (!hidTglMulai.value) {
                        hidTglMulai.value = tglM;
                        hidTglSelesai.value = tglS;
                    }
                    hidJamSelesai.value = minsToTime(Math.min(23 * 60 + 59, total));
                    enforceConstraints(true);
                    updateSummaryDisplays();
                    renderTimePickers();
                });
            }
            gridHourSelesai.appendChild(btn);
        }

        gridMinSelesai.innerHTML = '';
        MINUTE_CHIPS_END.forEach((mStr) => {
            const mVal = Number(mStr);
            const total = (isNaN(curEndH) ? 23 : curEndH) * 60 + mVal;
            const disabled = total < minEndTotal;
            const active = mVal === curEndM;

            const btn = document.createElement('button');
            btn.type = 'button';
            btn.textContent = ':' + mStr;
            btn.disabled = disabled;
            btn.className = 'py-1 rounded text-[10px] font-bold border transition ' + (
                disabled
                    ? 'bg-slate-50 text-slate-300 border-slate-100 cursor-not-allowed'
                    : active
                        ? 'bg-rose-100 text-rose-800 border-rose-400'
                        : 'bg-slate-50 text-slate-600 border-slate-200 hover:border-rose-400'
            );
            if (!disabled) {
                btn.addEventListener('click', function () {
                    if (!hidTglMulai.value) {
                        hidTglMulai.value = tglM;
                        hidTglSelesai.value = tglS;
                    }
                    hidJamSelesai.value = `${pad(isNaN(curEndH) ? 23 : curEndH)}:${mStr}`;
                    enforceConstraints(true);
                    updateSummaryDisplays();
                    renderTimePickers();
                });
            }
            gridMinSelesai.appendChild(btn);
        });

        const startMins = timeToMins(jamM) ?? 0;
        wrapper.querySelectorAll('[data-quick-duration]').forEach((qBtn) => {
            const mode = qBtn.dataset.quickDuration;
            if (mode === 'eod') {
                qBtn.disabled = sameDay && startMins >= 23 * 60 + 59;
            } else {
                const target = startMins + Number(mode);
                qBtn.disabled = sameDay && target > 23 * 60 + 59;
            }
        });
    }

    // Event toggle & navigasi Panel Tanggal
    btnCal.addEventListener('click', function () {
        const willOpen = panelCal.classList.contains('hidden');
        panelJam.classList.add('hidden');
        if (willOpen) {
            enforceConstraints(false);
            updateSummaryDisplays();
            renderDatePickers();
            panelCal.classList.remove('hidden');
        } else {
            panelCal.classList.add('hidden');
        }
    });

    document.getElementById('btn-tutup-kalender').addEventListener('click', function () {
        panelCal.classList.add('hidden');
    });

    btnPrevMonthMulai.addEventListener('click', function () {
        if (btnPrevMonthMulai.disabled) return;
        viewStartMonth--;
        if (viewStartMonth < 0) { viewStartMonth = 11; viewStartYear--; }
        renderDatePickers();
    });

    btnNextMonthMulai.addEventListener('click', function () {
        viewStartMonth++;
        if (viewStartMonth > 11) { viewStartMonth = 0; viewStartYear++; }
        renderDatePickers();
    });

    btnPrevMonthSelesai.addEventListener('click', function () {
        if (btnPrevMonthSelesai.disabled) return;
        viewEndMonth--;
        if (viewEndMonth < 0) { viewEndMonth = 11; viewEndYear--; }
        renderDatePickers();
    });

    btnNextMonthSelesai.addEventListener('click', function () {
        viewEndMonth++;
        if (viewEndMonth > 11) { viewEndMonth = 0; viewEndYear++; }
        renderDatePickers();
    });

    wrapper.querySelectorAll('[data-quick-date]').forEach((btn) => {
        btn.addEventListener('click', function () {
            const now = getNow();
            const mode = btn.dataset.quickDate;
            if (mode === 'today') {
                hidTglMulai.value = now.todayStr;
                hidTglSelesai.value = now.todayStr;
            } else if (mode === 'tomorrow') {
                const tom = addDaysStr(now.todayStr, 1);
                hidTglMulai.value = tom;
                hidTglSelesai.value = tom;
            } else if (mode === 'same') {
                const base = hidTglMulai.value && hidTglMulai.value >= now.todayStr ? hidTglMulai.value : now.todayStr;
                hidTglMulai.value = base;
                hidTglSelesai.value = base;
            } else {
                const base = hidTglMulai.value && hidTglMulai.value >= now.todayStr ? hidTglMulai.value : now.todayStr;
                hidTglMulai.value = base;
                hidTglSelesai.value = addDaysStr(base, Number(mode));
            }
            enforceConstraints(true);
            const dM = parseYmd(hidTglMulai.value);
            const dS = parseYmd(hidTglSelesai.value);
            if (dM) { viewStartYear = dM.getFullYear(); viewStartMonth = dM.getMonth(); }
            if (dS) { viewEndYear = dS.getFullYear(); viewEndMonth = dS.getMonth(); }
            updateSummaryDisplays();
            renderDatePickers();
            renderTimePickers();
        });
    });

    // Event toggle & navigasi Panel Jam
    btnJam.addEventListener('click', function () {
        const willOpen = panelJam.classList.contains('hidden');
        panelCal.classList.add('hidden');
        if (willOpen) {
            enforceConstraints(false);
            updateSummaryDisplays();
            renderTimePickers();
            panelJam.classList.remove('hidden');
        } else {
            panelJam.classList.add('hidden');
        }
    });

    document.getElementById('btn-tutup-jam').addEventListener('click', function () {
        panelJam.classList.add('hidden');
    });

    uiJamMulai.addEventListener('change', function () {
        if (!uiJamMulai.value) {
            uiJamMulai.value = hidJamMulai.value;
            return;
        }
        if (!hidTglMulai.value) {
            const now = getNow();
            hidTglMulai.value = now.todayStr;
            hidTglSelesai.value = now.todayStr;
        }
        hidJamMulai.value = uiJamMulai.value;
        enforceConstraints(true);
        updateSummaryDisplays();
        renderTimePickers();
    });

    uiJamSelesai.addEventListener('change', function () {
        if (!uiJamSelesai.value) {
            uiJamSelesai.value = hidJamSelesai.value;
            return;
        }
        if (!hidTglMulai.value) {
            const now = getNow();
            hidTglMulai.value = now.todayStr;
            hidTglSelesai.value = now.todayStr;
        }
        hidJamSelesai.value = uiJamSelesai.value;
        enforceConstraints(true);
        updateSummaryDisplays();
        renderTimePickers();
    });

    wrapper.querySelectorAll('[data-quick-duration]').forEach((btn) => {
        btn.addEventListener('click', function () {
            if (btn.disabled) return;
            const now = getNow();
            if (!hidTglMulai.value) {
                hidTglMulai.value = now.todayStr;
                hidTglSelesai.value = now.todayStr;
                hidJamMulai.value = now.nowTimeStr;
            }
            const startMins = timeToMins(hidJamMulai.value) ?? 0;
            const mode = btn.dataset.quickDuration;
            hidJamSelesai.value = mode === 'eod'
                ? '23:59'
                : minsToTime(startMins + Number(mode));
            enforceConstraints(true);
            updateSummaryDisplays();
            renderTimePickers();
        });
    });

    document.getElementById('btn-kosongkan-jadwal').addEventListener('click', function () {
        hidTglMulai.value = '';
        hidJamMulai.value = '';
        hidTglSelesai.value = '';
        hidJamSelesai.value = '';
        uiTglMulai.textContent = 'Pilih di kalender';
        uiTglSelesai.textContent = 'Pilih di kalender';
        uiJamMulai.value = '';
        uiJamSelesai.value = '';
        setTglWarning('');
        setJamWarning('');
        updateSummaryDisplays();
        panelCal.classList.add('hidden');
        panelJam.classList.add('hidden');
    });

    document.addEventListener('click', function (event) {
        if (!wrapper.contains(event.target)) {
            panelCal.classList.add('hidden');
            panelJam.classList.add('hidden');
        }
    });

    enforceConstraints(false);
    updateSummaryDisplays();
})();
</script>
