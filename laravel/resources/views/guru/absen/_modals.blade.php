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
    <div class="bg-white rounded-2xl max-w-md w-full p-6 shadow-2xl border border-slate-200 space-y-4">
        <div class="flex justify-between items-center pb-2 border-b border-slate-100">
            <h3 class="font-extrabold text-sm text-slate-900">Ubah Presensi Siswa</h3>
            <button type="button" onclick="closeModalEditSiswa()" class="text-slate-400 hover:text-slate-600">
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

            <div id="editSuratWrapper" class="space-y-1.5">
                <label class="block font-bold text-slate-700">
                    <span id="editSuratLabel">Upload Surat Izin</span> <span id="editSuratWajib" class="text-rose-500">*</span>
                </label>

                <div id="editSuratSaatIni" class="hidden p-2.5 rounded-xl bg-sky-50/70 border border-sky-200 text-[11px] flex items-center justify-between gap-2">
                    <div class="flex items-center gap-2 min-w-0">
                        <i class="fas fa-paperclip text-primary shrink-0"></i>
                        <span class="text-slate-600 truncate">Surat saat ini: <a id="editSuratSaatIniLink" href="#" target="_blank" class="font-bold text-primary hover:underline"></a></span>
                    </div>
                </div>

                <div class="flex items-center w-full min-w-0 bg-slate-50 border border-slate-200 rounded-xl overflow-hidden focus-within:ring-1 focus-within:ring-primary">
                    <input type="file" id="editBerkasSurat" name="berkas_surat" onchange="previewNamaSurat()"
                           accept=".jpg,.jpeg,.png,.gif,.webp,.pdf,.doc,.docx,image/jpeg,image/png,image/gif,image/webp,application/pdf,application/msword,application/vnd.openxmlformats-officedocument.wordprocessingml.document"
                           class="sr-only">
                    <label for="editBerkasSurat" class="shrink-0 px-3 py-2 text-xs font-bold text-primary bg-sky-50 hover:bg-sky-100 border-r border-slate-300 cursor-pointer transition">
                        Choose File
                    </label>
                    <span id="editBerkasSuratNama" class="min-w-0 px-3 py-2 text-xs text-slate-500 truncate">No file chosen</span>
                </div>

                <p id="editSuratDipilih" class="hidden text-[11px] font-semibold text-emerald-700 flex items-center gap-1.5">
                    <i class="fas fa-circle-check"></i>
                    <span id="editSuratDipilihNama" class="truncate"></span>
                </p>

                <p id="editSuratError" class="hidden text-[11px] font-semibold text-rose-600"></p>

                <p id="editSuratHint" class="text-[10px] text-slate-400">
                    Wajib mengunggah surat izin/sakit. Format: Gambar (JPG, PNG, WEBP), PDF, atau DOCX (Maks. 5MB).
                </p>
            </div>
        </div>

        <div class="pt-2 flex justify-end gap-2">
            <button type="button" onclick="closeModalEditSiswa()" class="px-3 py-1.5 text-xs font-bold text-slate-500 hover:bg-slate-100 rounded-lg">
                Batal
            </button>
            <button type="button" id="btnSimpanEditSiswa" onclick="simpanPerubahanStatus()" class="px-4 py-1.5 bg-primary text-white text-xs font-bold rounded-lg hover:bg-primary-hover transition disabled:opacity-50 disabled:cursor-not-allowed">
                Simpan
            </button>
        </div>
    </div>
</div>

<!-- ================= MODAL PREVIEW SURAT IZIN / SAKIT ================= -->
<div id="modalLihatSurat" class="fixed inset-0 bg-slate-900/50 backdrop-blur-sm z-50 hidden flex items-center justify-center p-4">
    <div class="bg-white rounded-2xl max-w-lg w-full p-6 shadow-2xl border border-slate-200 space-y-4 max-h-[90vh] flex flex-col">
        <div class="flex justify-between items-center pb-2 border-b border-slate-100">
            <div>
                <h3 id="lihatSuratJudul" class="font-extrabold text-sm text-slate-900">Surat Keterangan</h3>
                <p id="lihatSuratSiswa" class="text-xs text-slate-500 mt-0.5"></p>
            </div>
            <button type="button" onclick="closeModalLihatSurat()" class="text-slate-400 hover:text-slate-600 text-lg">
                <i class="fas fa-times"></i>
            </button>
        </div>

        <div id="lihatSuratKonten" class="flex-1 overflow-y-auto space-y-3 text-xs"></div>

        <div class="pt-2 border-t border-slate-100 flex justify-between items-center gap-2">
            <a id="lihatSuratUnduhBtn" href="#" target="_blank" class="hidden px-4 py-2 bg-primary text-white text-xs font-bold rounded-xl hover:bg-primary-hover transition inline-flex items-center gap-1.5">
                <i class="fas fa-arrow-up-right-from-square text-[11px]"></i>
                <span>Buka / Unduh File</span>
            </a>
            <button type="button" onclick="closeModalLihatSurat()" class="ml-auto px-4 py-2 text-xs font-bold text-slate-600 hover:bg-slate-100 rounded-xl transition">
                Tutup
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
