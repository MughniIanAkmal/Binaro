        <!-- Tab 2: TABEL LOG NOTIFIKASI (dikelompokkan per batch pengiriman) -->
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs text-slate-700">
                <thead class="bg-slate-50 text-slate-500 font-bold border-b border-slate-200">
                    <tr>
                        <th class="py-3 px-4 w-12 text-center">No</th>
                        <th class="py-3 px-4">Siswa Penerima</th>
                        <th class="py-3 px-4">Tugas PR Terkait</th>
                        <th class="py-3 px-4">Pesan Notifikasi</th>
                        <th class="py-3 px-4 text-center">Status Baca</th>
                        <th class="py-3 px-4">Waktu Dikirim</th>
                        <th class="py-3 px-4 text-center">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($grupNotifikasi ?? [] as $gi => $grup)
                    <tr class="hover:bg-slate-50/80 transition">
                        <td class="py-3 px-4 text-center font-bold text-slate-400">
                            {{ $gi + 1 }}
                        </td>
                        <td class="py-3 px-4">
                            <div class="font-bold text-slate-900 flex items-center gap-1.5">
                                <i class="fas fa-users text-primary text-[11px]"></i>
                                {{ $grup['label'] }}
                            </div>
                            <div class="text-[10px] text-slate-400 mt-0.5">
                                {{ $grup['sub_label'] }}
                            </div>
                            @if($grup['total'] > 1)
                            <button type="button" onclick="openSiswaModal({{ $gi }})"
                                class="mt-1.5 inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-sky-50 text-primary font-bold hover:bg-sky-100 transition text-[11px] border border-sky-100">
                                <i class="fas fa-list-ul text-[10px]"></i>
                                Lihat {{ $grup['total'] }} siswa
                            </button>
                            @endif
                        </td>
                        <td class="py-3 px-4">
                            @if($grup['pr'])
                                <a href="{{ route('guru.notifikasi_pr.show', $grup['id_pr']) }}" class="font-bold text-primary hover:underline block truncate max-w-xs">
                                    {{ $grup['pr']->nama_pr }}
                                </a>
                                <span class="text-[10px] text-slate-400">{{ $grup['pr']->mataPelajaran->nama_mapel ?? '' }}</span>
                            @else
                                <span class="text-slate-400 italic">Tugas PR Dihapus</span>
                            @endif
                        </td>
                        <td class="py-3 px-4 max-w-sm">
                            <p class="line-clamp-2 text-slate-700 leading-relaxed">{{ $grup['pesan'] }}</p>
                        </td>
                        <td class="py-3 px-4 text-center">
                            @if($grup['total'] === 1)
                                @if($grup['items'][0]['status_baca'])
                                    <span class="bg-emerald-50 text-emerald-700 font-extrabold text-[10px] px-2 py-0.5 rounded-full inline-flex items-center gap-1">
                                        <i class="fas fa-check-double text-[10px]"></i> Sudah Dibaca
                                    </span>
                                @else
                                    <span class="bg-amber-50 text-amber-700 font-extrabold text-[10px] px-2 py-0.5 rounded-full inline-flex items-center gap-1">
                                        <i class="fas fa-envelope text-[10px]"></i> Belum Dibaca
                                    </span>
                                @endif
                            @else
                                <span class="bg-sky-50 text-primary font-extrabold text-[10px] px-2 py-0.5 rounded-full inline-flex items-center gap-1">
                                    <i class="fas fa-check-double text-[10px]"></i> {{ $grup['dibaca'] }} / {{ $grup['total'] }} dibaca
                                </span>
                            @endif
                        </td>
                        <td class="py-3 px-4 text-slate-500 whitespace-nowrap">
                            <div class="font-semibold text-slate-700">{{ $grup['waktu_kirim'] ? $grup['waktu_kirim']->translatedFormat('d M Y') : '-' }}</div>
                            <div class="text-[10px] text-slate-400">{{ $grup['waktu_kirim'] ? $grup['waktu_kirim']->format('H:i') : '' }} WIB</div>
                        </td>
                        <td class="py-3 px-4 text-center">
                            <div class="flex items-center justify-center gap-1">
                                @if($grup['total'] > 1)
                                <button type="button" onclick="openSiswaModal({{ $gi }})"
                                        class="p-1.5 bg-sky-50 hover:bg-sky-100 text-primary rounded-lg transition" title="Lihat daftar siswa penerima">
                                    <i class="fas fa-users text-xs"></i>
                                </button>
                                @endif
                                <button type="button"
                                        onclick="showPesanGrup({{ $gi }})"
                                        class="p-1.5 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-lg transition" title="Lihat Isi Pesan">
                                    <i class="fas fa-eye text-xs"></i>
                                </button>
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="7" class="py-12 text-center">
                            <div class="w-12 h-12 rounded-full bg-slate-100 text-slate-400 flex items-center justify-center mx-auto mb-3 text-lg">
                                <i class="fas fa-bell-slash"></i>
                            </div>
                            <p class="font-bold text-slate-700">Belum ada riwayat notifikasi PR yang dikirimkan.</p>
                            <p class="text-slate-400 text-xs mt-1">Kirim notifikasi untuk PR yang aktif agar siswa segera mengetahuinya.</p>
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <p class="text-[11px] text-slate-400 pt-3 border-t border-slate-100">
            Menampilkan {{ count($grupNotifikasi ?? []) }} batch pengiriman (dari {{ $notifikasis->total() }} notifikasi ke siswa). Klik “Lihat N siswa” untuk rincian penerima.
        </p>
