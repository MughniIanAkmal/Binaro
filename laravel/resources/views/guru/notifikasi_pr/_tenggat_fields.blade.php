@php
    $prefix = $prefix ?? '';
    $alertPrefix = $alertPrefix ?? ($prefix . 'alert-tenggat-');
    $onChange = $onChange ?? 'syncDateTimeAndPreview()';
    $labelTanggal = $labelTanggal ?? 'Batas Waktu Pengumpulan';
    $labelJam = $labelJam ?? 'Jam Pengumpulan';
    $tanggalValue = $tanggalValue ?? old('tanggal_tenggat', $defaultTanggal ?? date('Y-m-d', strtotime('+1 day')));
    $jamSelected = $jamSelected ?? '07';
    $menitSelected = $menitSelected ?? '30';
    $tanggalTenggatValue = $tanggalTenggatValue ?? old('tanggal_tenggat', '');
    $showSchoolInfo = $showSchoolInfo ?? true;
    $menitPilihan = ['00', '05', '10', '15', '20', '25', '30', '35', '40', '45', '50', '55'];
@endphp

<!-- Tanggal & Jam Pengumpulan (Jam Operasional 07:00 - 14:00) -->
<div class="md:col-span-2 space-y-2.5">
    <div class="grid grid-cols-1 md:grid-cols-2 gap-4 items-start">
        <!-- Tanggal Pengumpulan -->
        <div>
            <div class="flex items-center justify-between min-h-[20px] mb-1.5">
                <label for="{{ $prefix }}input_tanggal" class="text-xs font-bold text-slate-700 whitespace-nowrap">
                    {{ $labelTanggal }} <span class="text-rose-500">*</span>
                </label>
            </div>
            <input type="date" id="{{ $prefix }}input_tanggal" name="tanggal_tenggat"
                   min="{{ date('Y-m-d') }}"
                   value="{{ $tanggalValue }}" required
                   onchange="{{ $onChange }}"
                   class="w-full h-10 px-3.5 bg-slate-50 border border-slate-200 rounded-xl text-xs font-semibold text-slate-800 focus:outline-none focus:border-primary transition">
        </div>

        <!-- Jam Pengumpulan (07:00 - 14:00 WIB) -->
        <div>
            <div class="flex items-center justify-between gap-2 min-h-[20px] mb-1.5">
                <label class="text-xs font-bold text-slate-700 whitespace-nowrap">
                    {{ $labelJam }} <span class="text-rose-500">*</span>
                </label>
                <span class="text-[10.5px] font-bold text-slate-400 whitespace-nowrap shrink-0">07:00 &ndash; 14:00 WIB</span>
            </div>
            <div class="flex items-center gap-2">
                <!-- Pilih Jam 07 s/d 14 -->
                <select id="{{ $prefix }}select_jam" onchange="{{ $onChange }}"
                        class="flex-1 min-w-0 h-10 px-3 bg-slate-50 border border-slate-200 rounded-xl text-xs font-bold text-slate-800 focus:outline-none focus:border-primary transition">
                    @for($h = 7; $h <= 14; $h++)
                        @php $hh = sprintf('%02d', $h); @endphp
                        <option value="{{ $hh }}" {{ $hh == $jamSelected ? 'selected' : '' }}>
                            {{ $hh }}
                        </option>
                    @endfor
                </select>
                <span class="font-extrabold text-slate-400 shrink-0">:</span>
                <!-- Pilih Menit 00-55 -->
                <select id="{{ $prefix }}select_menit" onchange="{{ $onChange }}"
                        class="flex-1 min-w-0 h-10 px-3 bg-slate-50 border border-slate-200 rounded-xl text-xs font-bold text-slate-800 focus:outline-none focus:border-primary transition">
                    @foreach($menitPilihan as $mm)
                        @php
                            $isMenitSelected = (string) $mm === (string) $menitSelected
                                || (abs((int) $mm - (int) $menitSelected) < 3 && (string) $menitSelected !== '55' && (string) $menitSelected !== '00');
                        @endphp
                        <option value="{{ $mm }}" {{ $isMenitSelected ? 'selected' : '' }}>
                            {{ $mm }}
                        </option>
                    @endforeach
                </select>
                <span class="inline-flex items-center justify-center h-10 px-3 bg-slate-100 text-slate-600 font-extrabold text-[11px] rounded-xl border border-slate-200 shrink-0">
                    WIB
                </span>
            </div>
        </div>
    </div>

    <!-- Hidden input tanggal_tenggat final (Format YYYY-MM-DD HH:mm:ss) -->
    <input type="hidden" name="tanggal_tenggat" id="{{ $prefix }}tanggal_tenggat" value="{{ $tanggalTenggatValue }}">

    @if($showSchoolInfo)
    <!-- Info Ketentuan Jam Operasi Sekolah -->
    <div class="text-[11px] text-slate-500 bg-slate-50 p-2.5 rounded-xl border border-slate-200 flex items-center gap-2">
        <i class="fas fa-school text-primary shrink-0"></i>
        <span><strong>Jam Operasi Sekolah:</strong> Pukul <strong>07:00 - 14:00 WIB</strong> (Hari Minggu libur). Tidak dapat memilih hari dan jam yang sudah lewat.</span>
    </div>
    @endif

    <!-- Alert Visual Human Error Warning -->
    <div id="{{ $alertPrefix }}warning" class="hidden p-3 bg-rose-50 border border-rose-200 text-rose-700 text-xs rounded-xl flex items-center gap-2">
        <i class="fas fa-triangle-exclamation text-rose-500 text-sm shrink-0"></i>
        <span id="{{ $alertPrefix }}text" class="font-medium"></span>
    </div>
</div>
