<!-- ================= MODAL UNDUH REKAP (EXCEL / PDF) ================= -->
<div id="modalUnduh" class="fixed inset-0 bg-slate-900/50 backdrop-blur-sm z-50 hidden flex items-center justify-center p-4">
    <div class="bg-white rounded-2xl max-w-md w-full p-6 shadow-2xl border border-slate-200 space-y-5 animate-in fade-in duration-200">
        <div class="flex justify-between items-center pb-3 border-b border-slate-100">
            <div>
                <h3 class="font-extrabold text-base text-slate-900">Unduh Rekap Presensi</h3>
                <p class="text-xs text-slate-500 mt-0.5">Pilih format unduhan rekap absensi {{ $kelas->paralel ?? '4B' }}</p>
            </div>
            <button onclick="closeModalUnduh()" class="text-slate-400 hover:text-slate-600 text-lg">
                <i class="fas fa-times"></i>
            </button>
        </div>

        <div class="space-y-3">
            <!-- Format 1: Excel -->
            <a href="{{ route('absensi.rekap.export.excel', ['tanggal' => $selectedDate, 'id_kelas' => $kelasId]) }}"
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
            <a href="{{ route('absensi.rekap.export.pdf', ['tanggal' => $selectedDate, 'id_kelas' => $kelasId]) }}" target="_blank"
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
                <h3 class="font-extrabold text-base text-slate-900">Rekap Presensi Bulanan - {{ $kelas->paralel ?? '-' }}</h3>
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
                <a href="{{ route('absensi.rekap.export.excel', ['tanggal' => $selectedDate, 'id_kelas' => $kelasId]) }}" class="px-4 py-2 bg-emerald-600 text-white rounded-xl font-bold text-xs hover:bg-emerald-700 transition">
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
                <p class="text-xs text-slate-400 mt-0.5"><span id="popupSiswaJumlah">{{ $totalSiswa }} siswa</span> • kelas {{ $kelas->paralel ?? '-' }}</p>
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
