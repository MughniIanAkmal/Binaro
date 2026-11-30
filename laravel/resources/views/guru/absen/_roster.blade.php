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
                        Menampilkan {{ $totalSiswa }} siswa kelas {{ $kelas->paralel ?? '-' }}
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
