    {{-- ===== MAIN TABLE CARD ===== --}}
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">

        {{-- Tab Bar + Search + Sort --}}
        <div class="border-b border-slate-200 px-6 pt-4 print:hidden">
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 mb-3">
                {{-- Tabs --}}
                <div class="flex items-center gap-1 overflow-x-auto" id="tab-bar">
                    <button onclick="switchTab('semua')" id="tab-semua"
                        class="tab-btn active-tab whitespace-nowrap px-4 py-2 text-[11px] font-bold rounded-t-lg border-b-2 border-primary text-primary transition">
                        Semua Siswa <span class="ml-1 bg-primary/10 text-primary px-1.5 py-0.5 rounded-full text-[10px]">{{ $totalSiswa }}</span>
                    </button>
                    <button onclick="switchTab('lulus')" id="tab-lulus"
                        class="tab-btn whitespace-nowrap px-4 py-2 text-[11px] font-medium rounded-t-lg border-b-2 border-transparent text-slate-500 hover:text-emerald-600 hover:border-emerald-400 transition">
                        {{ $isQuiz ? 'Tuntas KKM' : 'Lulus KKM' }} <span class="ml-1 bg-emerald-50 text-emerald-600 px-1.5 py-0.5 rounded-full text-[10px]">{{ $lulus }}</span>
                    </button>
                    @if($isUjian)
                    <button onclick="switchTab('remedial')" id="tab-remedial"
                        class="tab-btn whitespace-nowrap px-4 py-2 text-[11px] font-medium rounded-t-lg border-b-2 border-transparent text-slate-500 hover:text-rose-600 hover:border-rose-400 transition">
                        Remedial <span class="ml-1 bg-rose-50 text-rose-500 px-1.5 py-0.5 rounded-full text-[10px]">{{ $remedial }}</span>
                    </button>
                    @endif
                    <button onclick="switchTab('rekap')" id="tab-rekap"
                        class="tab-btn whitespace-nowrap px-4 py-2 text-[11px] font-medium rounded-t-lg border-b-2 border-transparent text-slate-500 hover:text-primary hover:border-primary transition">
                        Rekap + Keaktifan
                    </button>
                    <button onclick="switchTab('nilai')" id="tab-nilai"
                        class="tab-btn whitespace-nowrap px-4 py-2 text-[11px] font-medium rounded-t-lg border-b-2 border-transparent text-slate-500 hover:text-primary hover:border-primary transition">
                        Nilai {{ $isQuiz ? 'Kuis' : 'Ujian' }} Saja
                    </button>
                </div>

                {{-- Search + Sort --}}
                <div class="flex items-center gap-2 pb-1">
                    <div class="relative">
                        <i class="fas fa-search absolute left-2.5 top-1/2 -translate-y-1/2 text-slate-300 text-[10px]"></i>
                        <input type="text" id="search-input" placeholder="Cari siswa..."
                            oninput="filterTable()"
                            class="pl-7 pr-3 py-2 text-[11px] border border-slate-200 rounded-lg focus:outline-none focus:border-primary w-48 bg-slate-50">
                    </div>
                    <select id="sort-select" onchange="sortTable()" class="px-3 py-2 text-[11px] border border-slate-200 rounded-lg focus:outline-none focus:border-primary bg-slate-50 text-slate-600">
                        <option value="default">Urutan Default</option>
                        <option value="nilai_desc">Nilai Tertinggi</option>
                        <option value="nilai_asc">Nilai Terendah</option>
                        <option value="nama_asc">Nama A-Z</option>
                        <option value="nama_desc">Nama Z-A</option>
                    </select>
                </div>
            </div>
        </div>

        {{-- Table --}}
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse text-xs" id="rekap-table">
                <thead>
                    <tr class="bg-slate-50 border-b border-slate-200 text-slate-500 text-[11px] font-bold uppercase tracking-wide">
                        <th class="px-4 py-3.5 w-10 text-center">No</th>
                        <th class="px-4 py-3.5">Identitas Siswa</th>
                        <th class="px-4 py-3.5 text-center tab-col-rekap tab-col-semua">Durasi Waktu Pengerjaan</th>
                        <th class="px-4 py-3.5 text-center tab-col-semua">Benar / Salah</th>
                        <th class="px-4 py-3.5 text-center tab-col-rekap tab-col-semua">Nilai Keaktifan</th>
                        <th class="px-4 py-3.5 text-center">Nilai Akhir & Status</th>
                        <th class="px-4 py-3.5 tab-col-rekap tab-col-semua">Umpan Balik Guru</th>
                        <th class="px-4 py-3.5 text-center print:hidden">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100" id="rekap-tbody">
                    @forelse($hasils as $idx => $row)
                    @php
                        $essayAnswers = $row->jawabanSoal->filter(fn ($answer) => $answer->soal?->tipe_soal === 'essay');
                        $essayBelumDinilai = $essayAnswers->contains(fn ($answer) => $answer->nilai_diperoleh === null);
                        $isLulus = ! $essayBelumDinilai && ($row->nilai_akhir ?? 0) >= (float) config('binaro.kkm');
                        $namaInisial = strtoupper(substr($row->siswa?->nama_siswa ?? 'S', 0, 2));
                        $colors = ['bg-sky-500', 'bg-violet-500', 'bg-emerald-500', 'bg-amber-500', 'bg-rose-500', 'bg-pink-500'];
                        $avatarColor = $colors[$idx % count($colors)];
                    @endphp
                    <tr class="hover:bg-slate-50/70 transition rekap-row {{ $isLulus ? 'row-lulus' : 'row-remedial' }}"
                        data-nama="{{ strtolower($row->siswa?->nama_siswa ?? '') }}"
                        data-nilai="{{ $row->nilai_akhir ?? 0 }}">
                        {{-- No --}}
                        <td class="px-4 py-3.5 text-center font-bold text-slate-300 text-[11px]">{{ $idx + 1 }}</td>

                        {{-- Identitas --}}
                        <td class="px-4 py-3.5">
                            <div class="flex items-center gap-3">
                                <div class="w-8 h-8 rounded-xl {{ $avatarColor }} text-white flex items-center justify-center font-bold text-[10px] shrink-0 shadow-sm print:hidden">
                                    {{ $namaInisial }}
                                </div>
                                <div>
                                    <div class="font-semibold text-slate-900 text-xs">{{ $row->siswa?->nama_siswa ?? '-' }}</div>
                                    <div class="text-[10px] text-slate-400 font-mono">{{ $row->siswa?->nisn ?? '-' }}</div>
                                </div>
                            </div>
                        </td>

                        {{-- Durasi Waktu Pengerjaan --}}
                        <td class="px-4 py-3.5 text-center tab-col-rekap tab-col-semua">
                            <div class="flex flex-col items-center justify-center">
                                <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-slate-100/90 border border-slate-200 text-xs font-mono font-bold text-slate-700">
                                    <i class="fas fa-stopwatch text-slate-400 text-[10px]"></i>
                                    {{ $row->waktu_menit ? $row->waktu_menit . ' menit' : ($selectedQuiz->durasi_menit ? $selectedQuiz->durasi_menit . ' menit' : '–') }}
                                </span>
                                @if($selectedQuiz->durasi_menit && $row->waktu_menit)
                                <span class="text-[10px] text-slate-400 mt-0.5">
                                    dari alokasi {{ $selectedQuiz->durasi_menit }} mnt
                                </span>
                                @endif
                            </div>
                        </td>

                        {{-- Benar / Salah --}}
                        <td class="px-4 py-3.5 text-center tab-col-semua">
                            <div class="flex items-center justify-center gap-1.5">
                                <span class="px-2 py-0.5 rounded-md bg-emerald-50 text-emerald-700 font-bold text-[11px] border border-emerald-100">
                                    ✓ {{ $row->jumlah_benar ?? 0 }}
                                </span>
                                <span class="px-2 py-0.5 rounded-md bg-rose-50 text-rose-600 font-bold text-[11px] border border-rose-100">
                                    ✗ {{ $row->jumlah_salah ?? 0 }}
                                </span>
                            </div>
                        </td>

                        {{-- Nilai Keaktifan --}}
                        <td class="px-4 py-3.5 text-center tab-col-rekap tab-col-semua">
                            @php
                                $bintang = $row->nilai_keaktifan ? min(5, max(1, (int)round($row->nilai_keaktifan / 20))) : 3;
                            @endphp
                            <div class="flex items-center justify-center gap-0.5 text-amber-400 text-xs print:hidden">
                                @for($s = 1; $s <= 5; $s++)
                                    @if($s <= $bintang)
                                        <i class="fas fa-star"></i>
                                    @else
                                        <i class="far fa-star text-slate-300"></i>
                                    @endif
                                @endfor
                            </div>
                            <div class="text-[10px] text-slate-600 mt-0.5 font-medium">
                                {{ $row->nilai_keaktifan ? $row->nilai_keaktifan . ' poin' : '–' }}
                            </div>
                        </td>

                        {{-- Nilai Akhir & Status --}}
                        <td class="px-4 py-3.5 text-center">
                            <div class="flex flex-col items-center gap-1">
                                @if($essayBelumDinilai)
                                    <span class="text-xs font-bold text-amber-700">Sementara: {{ number_format($row->nilai_akhir ?? 0, 2) }}</span>
                                    <span class="rounded-full border border-amber-200 bg-amber-50 px-2 py-0.5 text-[10px] font-bold text-amber-700">Essay belum lengkap dinilai</span>
                                @else
                                    <span class="text-lg font-black {{ $isLulus ? 'text-emerald-600' : 'text-rose-500' }}">
                                        {{ number_format($row->nilai_akhir ?? 0, 0) }}
                                    </span>
                                @endif

                                @if(!$essayBelumDinilai && $isQuiz)
                                    @if($isLulus)
                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-100 text-emerald-700 border border-emerald-200">
                                        TUNTAS KKM
                                    </span>
                                    @elseif(!$essayBelumDinilai)
                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-rose-100 text-rose-600 border border-rose-200">
                                        BELUM TUNTAS
                                    </span>
                                    @endif
                                @else
                                    @if($isLulus)
                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-100 text-emerald-700 border border-emerald-200">
                                        LULUS KKM
                                    </span>
                                    @else
                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-rose-100 text-rose-600 border border-rose-200">
                                        REMEDIAL
                                    </span>
                                    @endif

                                    @if($row->status_kirim)
                                    <span class="px-2 py-0.5 rounded-md text-[10px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200 flex items-center gap-1 print:hidden">
                                        <i class="fas fa-check text-[8px]"></i> Terkirim
                                    </span>
                                    @else
                                    <span class="px-2 py-0.5 rounded-md text-[10px] font-bold bg-amber-50 text-amber-700 border border-amber-200 flex items-center gap-1 print:hidden">
                                        <i class="fas fa-clock text-[8px]"></i> Belum Dikirim
                                    </span>
                                    @endif
                                @endif
                            </div>
                        </td>

                        {{-- Umpan Balik --}}
                        <td class="px-4 py-3.5 tab-col-rekap tab-col-semua">
                            <span class="text-[11px] {{ $row->catatan_guru ? 'text-slate-700 font-medium' : 'text-slate-400 italic' }}">
                                {{ $row->catatan_guru ?? 'Belum ada catatan' }}
                            </span>
                        </td>

                        {{-- Aksi --}}
                        <td class="px-4 py-3.5 text-center print:hidden">
                            <div class="flex items-center justify-center gap-1.5">
                                <button title="Lihat Detail"
                                    onclick="openDetailModal({
                                        id: {{ $row->id_hasil }},
                                        nama: '{{ addslashes($row->siswa?->nama_siswa ?? '-') }}',
                                        nisn: '{{ $row->siswa?->nisn ?? '-' }}',
                                        nilai: '{{ number_format($row->nilai_akhir ?? 0, 0) }}',
                                        benar: {{ $row->jumlah_benar ?? 0 }},
                                        salah: {{ $row->jumlah_salah ?? 0 }},
                                        waktu: '{{ $row->waktu_menit ? $row->waktu_menit . ' menit' : '-' }}',
                                        keaktifan: '{{ $row->nilai_keaktifan ? $row->nilai_keaktifan . ' poin' : '-' }}',
                                        status: '{{ ($row->nilai_akhir ?? 0) >= config('binaro.kkm') ? ($isQuiz ? 'TUNTAS KKM' : 'LULUS KKM') : ($isQuiz ? 'BELUM TUNTAS' : 'REMEDIAL') }}',
                                        feedback: '{{ addslashes($row->catatan_guru ?? 'Belum ada catatan') }}'
                                    })"
                                    class="w-7 h-7 rounded-lg bg-sky-50 text-sky-600 hover:bg-sky-100 flex items-center justify-center transition border border-sky-100">
                                    <i class="fas fa-eye text-[10px]"></i>
                                </button>
                                <button title="Beri Umpan Balik"
                                    onclick="openFeedbackModal({{ $row->id_hasil }}, '{{ addslashes($row->siswa?->nama_siswa ?? '-') }}', '{{ addslashes($row->catatan_guru ?? '') }}')"
                                    class="w-7 h-7 rounded-lg bg-amber-50 text-amber-600 hover:bg-amber-100 flex items-center justify-center transition border border-amber-100">
                                    <i class="fas fa-pen text-[10px]"></i>
                                </button>
                                @if($isUjian)
                                <button title="Kirim Nilai / Pesan"
                                    onclick="openKirimModal({{ $row->id_hasil }}, '{{ addslashes($row->siswa?->nama_siswa ?? '-') }}')"
                                    class="w-7 h-7 rounded-lg bg-emerald-50 text-emerald-600 hover:bg-emerald-100 flex items-center justify-center transition border border-emerald-100">
                                    <i class="fas fa-paper-plane text-[10px]"></i>
                                </button>
                                @endif
                            </div>
                        </td>
                    </tr>
                    @if($essayAnswers->isNotEmpty())
                    <tr class="bg-slate-50/70">
                        <td colspan="8" class="px-4 pb-4">
                            <details>
                                <summary class="cursor-pointer py-2 text-[11px] font-bold text-primary">
                                    Lihat jawaban essay ({{ $essayAnswers->count() }})
                                </summary>
                                <div class="space-y-3">
                                    @foreach($essayAnswers as $answer)
                                    <form method="POST" action="{{ route('guru.quiz.rekap.essay.nilai', $answer->id_jawaban) }}" class="rounded-lg border border-slate-200 bg-white p-3">
                                        @csrf
                                        <p class="text-[11px] font-bold text-slate-800">{{ $answer->soal?->pertanyaan }}</p>
                                        <p class="my-2 whitespace-pre-wrap text-xs text-slate-700">{{ $answer->jawaban ?: '(Tidak ada jawaban)' }}</p>
                                        <div class="flex flex-wrap items-end gap-2">
                                            <label class="text-[10px] font-semibold text-slate-600">
                                                Nilai (0–{{ $answer->soal?->bobot_nilai ?: 10 }} poin)
                                                <input type="number" name="nilai_diperoleh" min="0" max="{{ $answer->soal?->bobot_nilai ?: 10 }}" step="0.01"
                                                       value="{{ $answer->nilai_diperoleh }}" required
                                                       class="mt-1 block w-28 rounded border border-slate-200 px-2 py-1 text-xs">
                                            </label>
                                            <button type="submit" class="rounded bg-primary px-3 py-1.5 text-[10px] font-bold text-white">Simpan Nilai</button>
                                            @if($answer->dinilai_pada)
                                                <span class="text-[10px] text-slate-400">Dinilai {{ $answer->dinilai_pada->format('d M Y H:i') }}</span>
                                            @endif
                                        </div>
                                    </form>
                                    @endforeach
                                </div>
                            </details>
                        </td>
                    </tr>
                    @endif
                    @empty
                    <tr>
                        <td colspan="8" class="py-16 text-center">
                            <div class="flex flex-col items-center gap-3 text-slate-400">
                                <div class="w-12 h-12 rounded-xl bg-slate-100 flex items-center justify-center">
                                    <i class="fas fa-users-slash text-lg text-slate-300"></i>
                                </div>
                                <p class="text-xs font-medium text-slate-500">Belum ada siswa yang mengerjakan {{ $isQuiz ? 'kuis' : 'ujian' }} ini</p>
                                <p class="text-[11px] text-slate-400">Nilai akan otomatis muncul setelah siswa menyelesaikan pengerjaan {{ $isQuiz ? 'kuis' : 'ujian' }}.</p>
                            </div>
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{-- Table Footer --}}
        @if($hasils->isNotEmpty())
        <div class="px-6 py-4 border-t border-slate-100 bg-slate-50/50 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
            <p class="text-[11px] text-slate-400">
                Menampilkan <strong>{{ $hasils->count() }}</strong> siswa
                <span class="mx-1">·</span>
                <span class="text-emerald-600 font-semibold">{{ $lulus }} {{ $isQuiz ? 'tuntas' : 'lulus' }}</span>
                <span class="mx-1">·</span>
                <span class="text-rose-500 font-semibold">{{ $remedial }} {{ $isQuiz ? 'belum tuntas' : 'remedial' }}</span>
                <span class="mx-1">·</span>
                <span class="text-slate-600 font-medium inline-flex items-center gap-1">
                    <i class="fas fa-stopwatch text-slate-400 text-[10px]"></i> Rata-rata durasi: <strong>{{ $rataWaktu }} menit</strong>
                </span>
            </p>
            <div class="flex items-center gap-3 text-[11px] text-slate-400">
                <span>Alokasi: <strong class="text-slate-700">{{ $selectedQuiz->durasi_menit ?? 60 }} mnt</strong></span>
                <span>·</span>
                <span>KKM: <strong class="text-slate-700">{{ config("binaro.kkm") }}</strong></span>
            </div>
        </div>
        @endif
    </div>
