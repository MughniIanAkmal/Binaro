@extends('layouts.guru')

@section('page_title', 'Ujian Online')

@section('header_actions')
    {{-- Akses cepat ke halaman Rekap Nilai (sebelumnya hanya lewat pintasan dashboard). --}}
    <a href="{{ route('rekap_nilai.index') }}"
       class="inline-flex items-center gap-2 px-4 h-10 rounded-xl text-[12px] font-bold text-slate-700 bg-white border border-slate-300 hover:bg-slate-50 transition">
        <i class="fas fa-chart-column text-[11px]"></i> Rekap Nilai
    </a>
@endsection

@section('content')
<div class="space-y-5">
    <!-- 3 KPI Summary Cards -->
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
        <div class="bg-white p-5 rounded-2xl border border-slate-200 shadow-sm flex items-center justify-between hover:border-primary/60 hover:shadow-md transition group">
            <div>
                <div class="text-2xl font-black text-slate-900">{{ number_format($totalUjian) }}</div>
                <div class="text-xs font-bold text-slate-600 mt-0.5">Total Ujian</div>
                <div class="text-[11px] text-slate-400">Semua mata pelajaran</div>
            </div>
            <div class="w-12 h-12 rounded-xl bg-sky-50 text-primary group-hover:bg-primary group-hover:text-white transition flex items-center justify-center text-xl font-bold">
                <i class="fas fa-file-signature"></i>
            </div>
        </div>

        <div class="bg-white p-5 rounded-2xl border border-slate-200 shadow-sm flex items-center justify-between hover:border-emerald-600/60 hover:shadow-md transition group">
            <div>
                <div class="text-2xl font-black text-emerald-600">{{ number_format($totalSoal) }}</div>
                <div class="text-xs font-bold text-slate-600 mt-0.5">Total Bank Soal</div>
                <div class="text-[11px] text-emerald-600 font-medium">Butir soal tersimpan</div>
            </div>
            <div class="w-12 h-12 rounded-xl bg-emerald-50 text-emerald-600 group-hover:bg-emerald-600 group-hover:text-white transition flex items-center justify-center text-xl font-bold">
                <i class="fas fa-list-check"></i>
            </div>
        </div>

        <div class="bg-white p-5 rounded-2xl border border-slate-200 shadow-sm flex items-center justify-between hover:border-purple-600/60 hover:shadow-md transition group">
            <div>
                <div class="text-2xl font-black text-purple-600">{{ number_format($totalHasil) }}</div>
                <div class="text-xs font-bold text-slate-600 mt-0.5">Siswa Sudah Mengerjakan</div>
                <div class="text-[11px] text-slate-400">Total pengerjaan ujian</div>
            </div>
            <div class="w-12 h-12 rounded-xl bg-purple-50 text-purple-600 group-hover:bg-purple-600 group-hover:text-white transition flex items-center justify-center text-xl font-bold">
                <i class="fas fa-user-check"></i>
            </div>
        </div>
    </div>

    <!-- Search Toolbar & Table Card -->
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
        <!-- Toolbar Header - Single Row Layout -->
        <div class="p-4 border-b border-slate-100 flex flex-wrap items-center justify-between gap-3">
            <form method="GET" action="{{ route('guru.ujian.index') }}" class="flex items-center gap-2 flex-wrap">
                <div class="relative">
                    <i class="fas fa-search absolute left-3 top-1/2 -translate-y-1/2 text-slate-400 text-xs"></i>
                    <input type="text" name="search" id="search-ujian" value="{{ $search }}" placeholder="Cari ujian..." maxlength="100"
                           oninput="this.value = this.value.replace(/[^a-zA-Z0-9\s]/g, '')"
                           class="pl-8 pr-8 py-1.5 text-xs bg-slate-50 border border-slate-200 rounded-lg text-slate-700 focus:outline-none focus:border-primary w-44">
                    @if($search)
                        <a href="{{ route('guru.ujian.index', array_filter(['level' => $level, 'mapel_id' => $mapelId])) }}"
                           title="Reset pencarian" aria-label="Reset pencarian"
                           class="absolute right-2 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-600 transition">
                            <i class="fas fa-xmark text-[11px]"></i>
                        </a>
                    @endif
                </div>
                <button type="submit" class="inline-flex items-center gap-2 px-4 h-9 rounded-xl text-[12px] font-bold text-white shadow-sm hover:opacity-90 transition bg-primary shrink-0">
                    <i class="fas fa-search text-[11px]"></i> Cari
                </button>
                <select name="level" onchange="this.form.submit()" class="px-3 py-1.5 text-xs bg-slate-50 border border-slate-200 rounded-lg text-slate-700 focus:outline-none focus:border-primary">
                    <option value="">Semua Level</option>
                    <option value="mudah" {{ $level === 'mudah' ? 'selected' : '' }}>Mudah</option>
                    <option value="sedang" {{ $level === 'sedang' ? 'selected' : '' }}>Sedang</option>
                    <option value="susah" {{ $level === 'susah' ? 'selected' : '' }}>Susah</option>
                </select>
                <select name="mapel_id" onchange="this.form.submit()" class="px-3 py-1.5 text-xs bg-slate-50 border border-slate-200 rounded-lg text-slate-700 focus:outline-none focus:border-primary">
                    <option value="">Semua Mapel</option>
                    @foreach($mapels as $mapel)
                        <option value="{{ $mapel->id_mapel }}" {{ (string)$mapelId === (string)$mapel->id_mapel ? 'selected' : '' }}>
                            {{ $mapel->nama_mapel }}{{ $mapel->kelas ? ' — Kelas '.$mapel->kelas->nama_kelas : '' }}
                        </option>
                    @endforeach
                </select>
                @if($search || $level || $mapelId)
                    <a href="{{ route('guru.ujian.index') }}" class="px-2.5 py-1.5 bg-slate-100 hover:bg-slate-200 text-slate-600 rounded-lg text-xs font-semibold" title="Reset Filter">
                        <i class="fas fa-rotate-left"></i>
                    </a>
                @endif
            </form>

            <a href="{{ route('guru.ujian.create') }}"
               class="inline-flex items-center gap-2 px-4 h-9 rounded-xl text-[12px] font-bold text-white shadow-sm hover:opacity-90 transition bg-primary shrink-0">
                <i class="fas fa-plus text-[11px]"></i> Buat Ujian Baru
            </a>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs text-slate-700">
                <thead class="bg-slate-50 text-slate-500 font-bold border-b border-slate-200">
                    <tr>
                        <th class="py-3 px-4 w-12 text-center">No</th>
                        <th class="py-3 px-4">Nama / Judul Ujian</th>
                        <th class="py-3 px-4">Mata Pelajaran</th>
                        <th class="py-3 px-4 text-center">Tingkat Level</th>
                        <th class="py-3 px-4 text-center">Jadwal &amp; Durasi</th>
                        <th class="py-3 px-4 text-center">Target Siswa</th>
                        <th class="py-3 px-4 text-center">Jumlah Soal</th>
                        <th class="py-3 px-4 text-center">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($ujians as $index => $ujian)
                    <tr class="hover:bg-slate-50/80 transition">
                        <td class="py-3 px-4 text-center font-bold text-slate-400">
                            {{ $ujians->firstItem() + $index }}
                        </td>
                        <td class="py-3.5 px-4">
                            <div class="font-bold text-slate-900">{{ $ujian->judul_quiz }}</div>
                            @if($ujian->deskripsi)
                                <p class="text-[11px] text-slate-500 line-clamp-1 mt-0.5">{{ $ujian->deskripsi }}</p>
                            @endif
                            @php
                                $totalPeserta = $ujian->hasilSiswa->count();
                                $menungguNilai = $ujian->hasilSiswa->where('status_kirim', false)->count();
                            @endphp
                            @if($totalPeserta > 0)
                                <div class="mt-1 flex items-center gap-1.5 flex-wrap">
                                    <span class="text-[10px] text-slate-500 font-medium">
                                        <i class="fas fa-users text-slate-400"></i> {{ $totalPeserta }} Siswa
                                    </span>
                                    <span class="text-slate-300">&bull;</span>
                                    @if($menungguNilai > 0)
                                        <span class="inline-flex items-center gap-1 px-1.5 py-0.5 rounded text-[10px] font-bold bg-amber-100 text-amber-800">
                                            <i class="fas fa-clock text-[8px]"></i> {{ $menungguNilai }} Menunggu Nilai
                                        </span>
                                    @else
                                        <span class="inline-flex items-center gap-1 px-1.5 py-0.5 rounded text-[10px] font-bold bg-emerald-100 text-emerald-800">
                                            <i class="fas fa-check text-[8px]"></i> Nilai Dirilis
                                        </span>
                                    @endif
                                </div>
                            @endif
                        </td>
                        <td class="py-3.5 px-4 font-medium text-slate-700">
                            {{ $ujian->mataPelajaran->nama_mapel ?? '-' }}
                        </td>
                        <td class="py-3.5 px-4 text-center">
                            @if($ujian->tingkat_level === 'mudah')
                                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[10px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">
                                    <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span> Mudah
                                </span>
                            @elseif($ujian->tingkat_level === 'sedang')
                                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[10px] font-bold bg-amber-50 text-amber-700 border border-amber-200">
                                    <span class="w-1.5 h-1.5 rounded-full bg-amber-500"></span> Sedang
                                </span>
                            @elseif($ujian->tingkat_level === 'susah')
                                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[10px] font-bold bg-rose-50 text-rose-700 border border-rose-200">
                                    <span class="w-1.5 h-1.5 rounded-full bg-rose-500"></span> Susah
                                </span>
                            @else
                                <span class="text-slate-400">-</span>
                            @endif
                        </td>
                        <td class="py-3.5 px-4 text-center text-slate-700">
                            <div class="inline-flex items-center gap-1 font-semibold">
                                <i class="far fa-clock text-slate-400"></i>
                                {{ $ujian->durasi_menit ?? 60 }} Menit
                            </div>
                            @if($ujian->waktu_mulai || $ujian->waktu_selesai)
                                @php $statusJadwal = $ujian->statusJadwal(); @endphp
                                <div class="mt-1 space-y-0.5 text-[10px]">
                                    @if($ujian->waktu_mulai)
                                        <div class="text-emerald-700 font-medium">
                                            Buka: {{ $ujian->waktu_mulai->translatedFormat('d M Y, H:i') }}
                                        </div>
                                    @endif
                                    @if($ujian->waktu_selesai)
                                        <div class="text-rose-700 font-medium">
                                            Tutup: {{ $ujian->waktu_selesai->translatedFormat('d M Y, H:i') }}
                                        </div>
                                    @endif
                                    <span class="inline-block px-1.5 py-0.5 rounded font-bold {{ $statusJadwal === 'dibuka' ? 'bg-emerald-100 text-emerald-700' : ($statusJadwal === 'belum_dibuka' ? 'bg-amber-100 text-amber-800' : 'bg-rose-100 text-rose-700') }}">
                                        {{ $statusJadwal === 'dibuka' ? 'Sedang Dibuka' : ($statusJadwal === 'belum_dibuka' ? 'Belum Dibuka' : 'Ditutup') }}
                                    </span>
                                </div>
                            @else
                                <div class="mt-1 text-[10px] text-slate-400">Tanpa batas jadwal</div>
                            @endif
                        </td>
                        <td class="py-3.5 px-4 text-center">
                            @if(($ujian->target_tipe ?? 'semua') === 'semua')
                                <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[10px] font-semibold bg-blue-50 text-blue-700 border border-blue-200">
                                    <i class="fas fa-users text-[10px]"></i> Semua Siswa
                                </span>
                            @else
                                @php
                                    $kelasTarget = $ujian->targetSiswa->map(fn($s) => $s->kelas->paralel ?? $s->kelas->nama_kelas ?? null)->filter()->unique()->values();
                                @endphp
                                @if($kelasTarget->count() === 1)
                                    <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[10px] font-semibold bg-purple-50 text-purple-700 border border-purple-200" title="{{ $ujian->targetSiswa->pluck('nama_siswa')->join(', ') }}">
                                        <i class="fas fa-users text-[10px]"></i> Siswa kelas {{ $kelasTarget->first() }}
                                    </span>
                                @else
                                    <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[10px] font-semibold bg-purple-50 text-purple-700 border border-purple-200" title="{{ $ujian->targetSiswa->pluck('nama_siswa')->join(', ') }}">
                                        <i class="fas fa-user-tag text-[10px]"></i> {{ $ujian->targetSiswa->count() }} Siswa Pilihan
                                    </span>
                                @endif
                            @endif
                        </td>
                        <td class="py-3.5 px-4 text-center">
                            <span class="font-bold text-slate-800 bg-slate-100 px-2 py-0.5 rounded-md text-[11px]">
                                {{ $ujian->soal_count }} Soal
                            </span>
                        </td>
                        <td class="py-3.5 px-4 text-center">
                            <div class="flex items-center justify-center gap-1.5 flex-wrap">
                                @if($menungguNilai > 0)
                                    <form action="{{ route('guru.ujian.rilis_nilai_semua', $ujian->id_quiz) }}" method="POST" onsubmit="return confirm('Tampilkan nilai ujian \'{{ $ujian->judul_quiz }}\' ke seluruh siswa sekarang?')">
                                        @csrf
                                        <button type="submit" class="p-1.5 px-2.5 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-[11px] transition flex items-center gap-1 shadow-xs" title="Tampilkan Nilai ke Seluruh Siswa">
                                            <i class="fas fa-bullhorn text-[10px]"></i> Tampilkan Nilai
                                        </button>
                                    </form>
                                @endif
                                <a href="{{ route('guru.ujian.show', $ujian->id_quiz) }}" class="p-1.5 px-2.5 rounded-lg bg-blue-50 hover:bg-blue-100 text-primary font-semibold text-[11px] transition flex items-center gap-1" title="Lihat & Kelola Soal">
                                    <i class="fas fa-eye"></i> Detail / Soal
                                </a>
                                <a href="{{ route('rekap_ujian.index', ['quiz_id' => $ujian->id_quiz]) }}" class="p-1.5 px-2 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 transition" title="Rekap Nilai Siswa">
                                    <i class="fas fa-chart-line"></i>
                                </a>
                                <a href="{{ route('guru.ujian.edit', $ujian->id_quiz) }}" class="p-1.5 px-2 rounded-lg bg-amber-50 hover:bg-amber-100 text-amber-700 transition" title="Edit Ujian">
                                    <i class="fas fa-pen-to-square"></i>
                                </a>
                                <button type="button"
                                        data-action="{{ route('guru.ujian.destroy', $ujian->id_quiz) }}"
                                        data-nama="{{ $ujian->judul_quiz }}"
                                        data-mapel="{{ $ujian->mataPelajaran->nama_mapel ?? '' }}"
                                        data-soal="{{ $ujian->soal_count ?? 0 }}"
                                        onclick="openDeleteUjianModal(this)"
                                        class="p-1.5 px-2 rounded-lg bg-rose-50 hover:bg-rose-100 text-rose-600 transition"
                                        title="Hapus Ujian">
                                    <i class="fas fa-trash-can"></i>
                                </button>
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="8" class="py-12 text-center text-slate-400">
                            <div class="w-16 h-16 bg-slate-50 text-slate-300 rounded-full flex items-center justify-center mx-auto mb-3 text-2xl">
                                <i class="fas fa-file-circle-question"></i>
                            </div>
                            <p class="font-bold text-slate-700 text-sm">Belum Ada Ujian Online</p>
                            <p class="text-xs text-slate-400 mt-1">Mulai buat ujian baru untuk menguji kemampuan dan pemahaman siswa.</p>
                            <a href="{{ route('guru.ujian.create') }}" class="inline-flex items-center gap-1.5 mt-4 px-4 py-2 bg-primary text-white text-xs font-semibold rounded-xl hover:bg-primary-hover transition">
                                <i class="fas fa-plus"></i> Buat Ujian Pertama
                            </a>
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($ujians->hasPages())
        <div class="p-4 border-t border-slate-100">
            {{ $ujians->links() }}
        </div>
        @endif
    </div>
</div>

{{-- Modal Konfirmasi Hapus Ujian Online --}}
<div id="hapusUjianModal" class="fixed inset-0 hidden items-center justify-center bg-slate-900/50 z-50 p-4 md:p-6" onclick="if (event.target === this) closeDeleteUjianModal()">
    <div class="bg-white rounded-2xl max-w-sm w-full p-6 shadow-2xl border border-slate-200 text-center" role="dialog" aria-modal="true" aria-labelledby="hapusUjianTitle">
        <div class="w-11 h-11 rounded-2xl bg-rose-50 text-rose-600 flex items-center justify-center text-lg mx-auto mb-3.5">
            <i class="fas fa-trash-can"></i>
        </div>
        <h3 id="hapusUjianTitle" class="font-extrabold text-base text-slate-900">Hapus Ujian Online?</h3>
        <p class="text-xs text-slate-500 mt-1.5 leading-relaxed">
            Ujian <strong id="hapusUjianNama" class="text-slate-800"></strong><span id="hapusUjianMapelWrap" class="hidden"> (<span id="hapusUjianMapel"></span>)</span> akan dihapus permanen.
            <span id="hapusUjianInfo" class="block mt-1 text-[11px] text-slate-400"></span>
        </p>

        <form id="hapusUjianForm" action="" method="POST" class="grid grid-cols-2 gap-2.5 mt-5 pt-4 border-t border-line">
            @csrf
            @method('DELETE')
            <button type="button" onclick="closeDeleteUjianModal()"
                    class="inline-flex items-center justify-center px-4 h-10 rounded-xl text-[12px] font-bold text-slate-700 bg-white border border-line hover:bg-slate-50 transition">
                Batal
            </button>
            <button type="submit" id="hapusUjianSubmit"
                    class="inline-flex items-center justify-center gap-1.5 px-4 h-10 rounded-xl text-[12px] font-bold text-white bg-rose-600 hover:bg-rose-700 transition shadow-sm">
                <span>Ya, Hapus</span>
            </button>
        </form>
    </div>
</div>

<script>
function openDeleteUjianModal(button) {
    const modal = document.getElementById('hapusUjianModal');
    const form = document.getElementById('hapusUjianForm');
    const namaEl = document.getElementById('hapusUjianNama');
    const mapelWrap = document.getElementById('hapusUjianMapelWrap');
    const mapelEl = document.getElementById('hapusUjianMapel');
    const infoEl = document.getElementById('hapusUjianInfo');
    const submitBtn = document.getElementById('hapusUjianSubmit');
    if (!button || !modal || !form) return;

    form.action = button.dataset.action || '';
    namaEl.textContent = button.dataset.nama || 'ini';

    const mapel = button.dataset.mapel || '';
    if (mapel) {
        mapelEl.textContent = mapel;
        mapelWrap.classList.remove('hidden');
    } else {
        mapelEl.textContent = '';
        mapelWrap.classList.add('hidden');
    }

    const soalCount = parseInt(button.dataset.soal || '0', 10);
    if (soalCount > 0) {
        infoEl.textContent = `Sebanyak ${soalCount} soal dan data terkait akan ikut terhapus.`;
    } else {
        infoEl.textContent = 'Data yang dihapus tidak dapat dikembalikan.';
    }

    if (submitBtn) {
        submitBtn.disabled = false;
        submitBtn.innerHTML = '<span>Ya, Hapus</span>';
    }

    modal.classList.remove('hidden');
    modal.classList.add('flex');
}

function closeDeleteUjianModal() {
    const modal = document.getElementById('hapusUjianModal');
    if (!modal) return;
    modal.classList.add('hidden');
    modal.classList.remove('flex');
}

document.getElementById('hapusUjianForm') && document.getElementById('hapusUjianForm').addEventListener('submit', function() {
    const submitBtn = document.getElementById('hapusUjianSubmit');
    if (submitBtn) {
        submitBtn.disabled = true;
        submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin text-[11px]"></i><span>Menghapus...</span>';
    }
});

document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') {
        const modal = document.getElementById('hapusUjianModal');
        if (modal && !modal.classList.contains('hidden')) {
            closeDeleteUjianModal();
        }
    }
});
</script>
@endsection
