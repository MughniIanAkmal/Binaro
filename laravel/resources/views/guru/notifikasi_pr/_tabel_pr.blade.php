        @if(request('filter') === 'riwayat')
        <div class="px-4 py-2.5 bg-rose-50/60 border-b border-rose-100 flex items-center justify-between gap-3 flex-wrap">
            <p class="text-[11px] font-bold text-rose-700">
                <i class="fas fa-box-archive mr-1"></i> Menampilkan riwayat PR — semua tugas di daftar ini sudah melewati batas tenggat.
            </p>
            <a href="{{ route('guru.notifikasi_pr.index', ['filter' => 'active']) }}"
               class="text-[11px] font-bold text-rose-600 hover:text-rose-800 transition inline-flex items-center gap-1">
                <i class="fas fa-arrow-left text-[10px]"></i> Kembali ke PR Aktif
            </a>
        </div>
        @endif
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs text-slate-700">
                <thead class="bg-slate-50 text-slate-500 font-bold border-b border-slate-200">
                    <tr>
                        <th class="py-3 px-4 w-12 text-center">No</th>
                        <th class="py-3 px-4">Tugas PR & Mata Pelajaran</th>
                        <th class="py-3 px-4">Deskripsi / Catatan</th>
                        <th class="py-3 px-4">Batas Tenggat</th>
                        <th class="py-3 px-4 text-center">Notifikasi</th>
                        <th class="py-3 px-4 text-center">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($prs as $idx => $pr)
                    @php
                        $isExpired = \Carbon\Carbon::parse($pr->tanggal_tenggat)->isPast();
                        $diffForHumans = \Carbon\Carbon::parse($pr->tanggal_tenggat)->diffForHumans();
                    @endphp
                    <tr class="hover:bg-slate-50/80 transition">
                        <td class="py-3 px-4 text-center font-bold text-slate-400">
                            {{ $prs->firstItem() + $idx }}
                        </td>
                        <td class="py-3 px-4">
                            <div class="font-extrabold text-slate-900 text-sm flex items-center gap-2">
                                <a href="{{ route('guru.notifikasi_pr.show', $pr->id_pr) }}" class="hover:text-primary hover:underline">
                                    {{ $pr->nama_pr }}
                                </a>
                            </div>
                            <div class="flex items-center gap-2 mt-1">
                                <span class="bg-sky-50 text-primary font-bold text-[10px] px-2 py-0.5 rounded border border-sky-100">
                                    {{ $pr->mataPelajaran->nama_mapel ?? 'Mata Pelajaran' }}
                                </span>
                                <span class="text-[10px] text-slate-400">
                                    <i class="fas fa-user-tie text-[10px] mr-0.5"></i> {{ $pr->guru->nama_guru ?? 'Guru' }}
                                </span>
                            </div>
                        </td>
                        <td class="py-3 px-4 max-w-xs text-slate-600">
                            <p class="truncate text-xs">{{ $pr->deskripsi ?: 'Tidak ada instruksi tambahan.' }}</p>
                        </td>
                        <td class="py-3 px-4">
                            <div class="font-bold text-slate-800">
                                {{ \Carbon\Carbon::parse($pr->tanggal_tenggat)->translatedFormat('d M Y') }}, {{ \Carbon\Carbon::parse($pr->tanggal_tenggat)->format('H:i') }} WIB
                            </div>
                            <div class="mt-0.5">
                                @if($isExpired)
                                    <span class="bg-rose-50 text-rose-700 font-extrabold text-[10px] px-2 py-0.5 rounded-full inline-flex items-center gap-1">
                                        <i class="fas fa-times-circle text-[10px]"></i> Berakhir {{ $diffForHumans }}
                                    </span>
                                @else
                                    <span class="bg-emerald-50 text-emerald-700 font-extrabold text-[10px] px-2 py-0.5 rounded-full inline-flex items-center gap-1">
                                        <i class="fas fa-clock text-[10px]"></i> Tenggat {{ $diffForHumans }}
                                    </span>
                                @endif
                            </div>
                        </td>
                        <td class="py-3 px-4 text-center">
                            <a href="{{ route('guru.notifikasi_pr.show', $pr->id_pr) }}" class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-amber-50 text-amber-800 font-bold hover:bg-amber-100 transition" title="Lihat siswa penerima">
                                <i class="fas fa-paper-plane text-[10px] text-amber-500"></i>
                                <span>{{ $pr->notifikasi_count }} Terkirim</span>
                            </a>
                        </td>
                        <td class="py-3 px-4 text-center">
                            <div class="flex items-center justify-center gap-1.5">
                                <!-- Detail -->
                                <a href="{{ route('guru.notifikasi_pr.show', $pr->id_pr) }}"
                                   class="p-1.5 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-lg transition" title="Detail & Siswa Penerima">
                                    <i class="fas fa-eye text-xs"></i>
                                </a>
                                <!-- Edit -->
                                <a href="{{ route('guru.notifikasi_pr.edit', $pr->id_pr) }}"
                                   class="p-1.5 bg-sky-50 hover:bg-sky-100 text-primary rounded-lg transition" title="Edit PR">
                                    <i class="fas fa-pen-to-square text-xs"></i>
                                </a>
                                <!-- Delete -->
                                <button type="button"
                                        data-action="{{ route('guru.notifikasi_pr.destroy', $pr->id_pr) }}"
                                        data-nama="{{ $pr->nama_pr }}"
                                        data-mapel="{{ $pr->mataPelajaran->nama_mapel ?? '' }}"
                                        data-notifikasi="{{ $pr->notifikasi_count ?? 0 }}"
                                        onclick="openDeletePrModal(this)"
                                        class="p-1.5 bg-rose-50 hover:bg-rose-100 text-rose-600 rounded-lg transition"
                                        title="Hapus PR">
                                    <i class="fas fa-trash-can text-xs"></i>
                                </button>
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="6" class="py-12 text-center">
                            <div class="w-12 h-12 rounded-full bg-slate-100 text-slate-400 flex items-center justify-center mx-auto mb-3 text-lg">
                                <i class="fas fa-inbox"></i>
                            </div>
                            @if(request('filter') === 'riwayat')
                            <p class="font-bold text-slate-700">Belum ada PR yang masuk riwayat.</p>
                            <p class="text-slate-400 text-xs mt-1">PR akan otomatis pindah ke daftar ini setelah batas tenggatnya terlewati.</p>
                            @else
                            <p class="font-bold text-slate-700">Belum ada Pekerjaan Rumah (PR) aktif.</p>
                            <p class="text-slate-400 text-xs mt-1">Mulai dengan membuat PR baru dan kirimkan notifikasi kepada siswa. PR yang tenggatnya lewat otomatis masuk ke Riwayat PR.</p>
                            @endif
                            <button type="button" onclick="openCreateModal()" class="mt-4 inline-flex items-center gap-2 px-4 py-2 bg-primary text-white text-xs font-bold rounded-xl hover:bg-primary-hover transition">
                                <i class="fas fa-plus"></i> Tambah PR Sekarang
                            </button>
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($prs->hasPages())
        <div class="pt-4 border-t border-slate-100">
            {{ $prs->links() }}
        </div>
        @endif
