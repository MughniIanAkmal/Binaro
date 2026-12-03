@extends('layouts.app')

@section('page_title', 'Kelola Mata Pelajaran')
@section('page_subtitle', 'Daftar mata pelajaran ' . config('binaro.nama_sekolah') . ' beserta kelas dan guru pengampunya.')

@section('content')
<div class="space-y-6">

    <!-- Data Table Card -->
    <div class="bg-white rounded-xl border border-slate-200 overflow-hidden shadow-sm">
        <!-- Search & Filter Bar -->
        <div class="p-4 border-b border-slate-200 flex flex-col sm:flex-row items-center gap-3 bg-slate-50/50">
            <div class="flex flex-1 flex-wrap items-center justify-center sm:justify-start gap-2.5">
                <form method="GET" action="{{ route('mapel.index') }}" class="flex gap-2 items-center flex-1 max-w-md">
                    <div class="relative flex-1">
                        <i class="fas fa-search absolute left-3 top-2.5 text-slate-400 text-xs"></i>
                        <input type="text" name="search" value="{{ $search }}" placeholder="Cari nama mata pelajaran atau deskripsi..."
                               class="w-full {{ $search ? 'pr-8' : 'pr-3' }} pl-8 py-2 bg-white border border-slate-200 rounded-xl text-xs font-medium focus:ring-2 focus:ring-primary focus:border-transparent outline-none transition">
                        @if($search)
                        {{-- Reset dibuat tipis, lalu menguat saat diarahkan agar tetap terlihat sebagai aksi sekunder. --}}
                        <a href="{{ route('mapel.index') }}" title="Reset pencarian" aria-label="Reset pencarian"
                           class="absolute right-2 top-1/2 -translate-y-1/2 w-5 h-5 flex items-center justify-center rounded-full text-slate-400 opacity-45 hover:opacity-100 hover:bg-slate-100 hover:text-slate-600 transition">
                            <i class="fas fa-xmark text-[11px]"></i>
                        </a>
                        @endif
                    </div>
                    <button type="submit" class="px-4 py-2 bg-primary hover:bg-primary-hover text-white rounded-xl text-xs font-bold transition flex items-center gap-1.5 shadow-sm">
                        <i class="fas fa-magnifying-glass"></i> Cari
                    </button>
                </form>

                <span class="inline-flex items-center gap-1.5 px-3 py-2 rounded-xl bg-white border border-slate-200 text-xs text-slate-500 whitespace-nowrap">
                    <i class="fas fa-book-bookmark text-[10px] text-slate-400"></i>
                    Total Mapel: <span class="font-bold text-slate-800">{{ $total }}</span>
                </span>
            </div>

            <div class="flex justify-center sm:justify-end shrink-0">
                <button type="button" onclick="openCreateModal()" class="inline-flex items-center gap-2 px-4 h-9 rounded-xl text-[12px] font-bold text-white shadow-sm hover:opacity-90 transition bg-primary">
                    <i class="fas fa-plus text-[11px]"></i> Tambah Mapel
                </button>
            </div>
        </div>

        <!-- Table View -->
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="bg-slate-50 text-[11px] font-bold text-slate-500 uppercase border-b border-slate-200">
                        <th class="p-3.5 pl-6">No</th>
                        <th class="p-3.5">Nama Mata Pelajaran</th>
                        <th class="p-3.5 whitespace-nowrap">Kelas</th>
                        <th class="p-3.5 whitespace-nowrap">Guru Pengampu</th>
                        <th class="p-3.5">Deskripsi</th>
                        <th class="p-3.5 text-center whitespace-nowrap">Total Bab</th>
                        <th class="p-3.5 text-center sticky right-0 bg-slate-50 z-10 shadow-[-4px_0_8px_-4px_rgba(0,0,0,0.08)]">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-xs">
                    @forelse($mapelList as $index => $mapel)
                    <tr class="group hover:bg-slate-50/80 transition">
                        <td class="p-3.5 pl-6 text-slate-400 font-semibold">
                            {{ $mapelList->firstItem() + $index }}
                        </td>
                        <td class="p-3.5 whitespace-nowrap">
                            <div class="font-bold text-slate-900">{{ $mapel->nama_mapel }}</div>
                            <div class="text-[10px] text-slate-400 font-mono">ID: MAPEL-{{ str_pad($mapel->id_mapel, 3, '0', STR_PAD_LEFT) }}</div>
                        </td>
                        <td class="p-3.5 whitespace-nowrap">
                            @if($mapel->kelas)
                            <span class="px-2.5 py-0.5 rounded-full bg-indigo-50 text-indigo-700 font-bold text-[10px]">
                                Kelas {{ $mapel->kelas->nama_kelas }}
                            </span>
                            @else
                            <span class="px-2.5 py-0.5 rounded-full bg-amber-50 text-amber-600 font-semibold text-[10px]" title="Kelas belum diatur — mapel tidak akan muncul di aplikasi siswa">
                                Belum diatur
                            </span>
                            @endif
                        </td>
                        <td class="p-3.5 text-slate-600 whitespace-nowrap">
                            @php $pengampu = $mapel->gurus->first(); @endphp
                            @if($pengampu)
                            <span class="font-semibold text-slate-700">{{ $pengampu->nama_guru }}</span>
                            @else
                            <span class="text-slate-400 italic">Belum ada guru</span>
                            @endif
                        </td>
                        <td class="p-3.5 text-slate-600 min-w-[200px] max-w-[260px]">
                            <p class="truncate" title="{{ $mapel->deskripsi ?? 'Tidak ada deskripsi.' }}">
                                {{ $mapel->deskripsi ?: '-' }}
                            </p>
                        </td>
                        <td class="p-3.5 text-center whitespace-nowrap">
                            <span class="px-2.5 py-0.5 rounded-full bg-emerald-50 text-emerald-700 font-bold text-[10px]">
                                {{ $mapel->bab_count ?? $mapel->bab()->count() }} Bab
                            </span>
                        </td>
                        <td class="p-3.5 text-center sticky right-0 bg-white group-hover:bg-slate-50 z-10 shadow-[-4px_0_8px_-4px_rgba(0,0,0,0.08)] whitespace-nowrap">
                            <div class="inline-flex gap-1.5">
                                <!-- Edit (kelas, guru, nama, deskripsi) -->
                                {{-- @json di-escape untuk HTML (HEX_TAG/AMP/APOS/QUOT), aman di atribut single-quote --}}
                                <button type="button" data-mapel='@json($mapel->toArray())' onclick="openEditModal(JSON.parse(this.dataset.mapel))"
                                        title="Edit Mata Pelajaran"
                                        class="px-2.5 py-1 bg-amber-500 hover:bg-accent-deep text-white rounded-lg text-xs font-semibold transition">
                                    <i class="fas fa-edit mr-1"></i>Edit
                                </button>
                                <!-- Delete Action -->
                                <button type="button"
                                        data-action="{{ route('mapel.destroy', $mapel->id_mapel) }}"
                                        data-nama="{{ $mapel->nama_mapel }}"
                                        data-kelas="{{ $mapel->kelas ? 'Kelas ' . $mapel->kelas->nama_kelas : '' }}"
                                        data-bab="{{ $mapel->bab_count ?? $mapel->bab()->count() }}"
                                        onclick="openDeleteMapelModal(this)"
                                        title="Hapus Mata Pelajaran"
                                        class="px-2.5 py-1 bg-rose-600 hover:bg-rose-700 text-white rounded-lg text-xs font-semibold transition">
                                    <i class="fas fa-trash mr-1"></i>Hapus
                                </button>
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="7" class="p-2"><x-empty-state icon="fa-inbox" title="Belum ada mata pelajaran terdaftar." /></td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($mapelList->hasPages())
        <div class="p-4 border-t border-slate-200">
            {{ $mapelList->links() }}
        </div>
        @endif
    </div>
</div>

{{-- Kelas & guru hanya relevan untuk form admin; tidak diload untuk role lain. --}}
@php
    $kelasOptions = $kelasList->map(fn ($k) => ['id' => $k->id_kelas, 'label' => 'Kelas '.$k->nama_kelas])->values();
    $guruOptions = $guruList->map(fn ($g) => ['id' => $g->id_guru, 'label' => $g->nama_guru])->values();
@endphp

{{-- Modal Tambah / Edit Mapel (Admin) --}}
<div id="mapelModal" class="fixed inset-0 hidden items-center justify-center bg-slate-900/50 z-50 p-4 md:p-6" onclick="if (event.target === this) closeMapelModal()">
    <div class="w-[min(560px,94vw)] max-h-[90vh] flex flex-col bg-white rounded-2xl shadow-2xl overflow-hidden border border-slate-200" role="dialog" aria-modal="true" aria-labelledby="mapelModalTitle">
        <div class="px-6 py-4 border-b border-slate-200 flex items-start justify-between gap-4 shrink-0">
            <div>
                <h3 id="mapelModalTitle" class="font-extrabold text-base text-slate-900">Tambah Mata Pelajaran</h3>
                <p class="text-xs text-slate-500 mt-0.5" id="mapelModalSubtitle">Tambahkan mata pelajaran baru ke sistem</p>
            </div>
            <button type="button" onclick="closeMapelModal()" class="text-3xl leading-none text-slate-400 hover:text-slate-600 transition" aria-label="Tutup">&times;</button>
        </div>
        <div class="overflow-y-auto px-6 py-5">
            <form id="mapelModalForm" action="{{ route('mapel.store') }}" method="POST" class="space-y-4 text-xs">
                @csrf
                <input type="hidden" name="_method" value="POST" id="mapelModalMethod">
                <div>
                    <label class="block font-bold text-slate-700 mb-1">
                        Nama Mata Pelajaran <span class="text-rose-500">*</span>
                    </label>
                    <input type="text" name="nama_mapel" id="mapelNama" required maxlength="100"
                           placeholder="Contoh: Matematika, IPA, PJOK, Seni Budaya..."
                           oninput="this.value = this.value.replace(/[^a-zA-Z0-9\s\&\-\(\)\/\.]/g, '');"
                           class="w-full px-3 py-2.5 border border-slate-200 rounded-xl focus:outline-none focus:border-primary focus:ring-1 focus:ring-primary/20 transition">
                    <span class="text-[10px] text-slate-400 mt-1 block">Maksimal 100 karakter.</span>
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block font-bold text-slate-700 mb-1">
                            Kelas <span class="text-rose-500">*</span>
                        </label>
                        <select name="id_kelas" id="mapelKelas" required
                                class="w-full px-3 py-2.5 border border-slate-200 rounded-xl bg-white focus:outline-none focus:border-primary focus:ring-1 focus:ring-primary/20 transition">
                            <option value="" disabled>Pilih kelas...</option>
                            @foreach($kelasOptions as $opt)
                            <option value="{{ $opt['id'] }}">{{ $opt['label'] }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block font-bold text-slate-700 mb-1">
                            Guru Pengampu <span class="text-rose-500">*</span>
                        </label>
                        <select name="id_guru" id="mapelGuru" required
                                class="w-full px-3 py-2.5 border border-slate-200 rounded-xl bg-white focus:outline-none focus:border-primary focus:ring-1 focus:ring-primary/20 transition">
                            <option value="" disabled>Pilih guru...</option>
                            @foreach($guruOptions as $opt)
                            <option value="{{ $opt['id'] }}">{{ $opt['label'] }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <p class="text-[10px] text-slate-400 -mt-2">
                    Satu mata pelajaran untuk satu kelas dengan satu guru pengampu. Mapel yang sama di kelas lain dibuat sebagai entri terpisah.
                </p>
                <div>
                    <label class="block font-bold text-slate-700 mb-1">
                        Deskripsi Singkat
                    </label>
                    <textarea name="deskripsi" id="mapelDeskripsi" rows="3" maxlength="1000"
                              placeholder="Tuliskan cakupan mata pelajaran atau keterangan tambahan..."
                              class="w-full px-3 py-2 border border-slate-200 rounded-xl focus:outline-none focus:border-primary focus:ring-1 focus:ring-primary/20 transition"></textarea>
                </div>
                <div class="flex justify-end gap-2 pt-4 border-t border-line">
                    <button type="button" onclick="closeMapelModal()"
                            class="inline-flex items-center px-4 h-10 rounded-xl text-[12px] font-bold text-slate-700 bg-white border border-line hover:bg-slate-50 transition">
                        Batal
                    </button>
                    <button type="submit" id="mapelModalSubmit"
                            class="inline-flex items-center gap-2 px-4 h-10 rounded-xl text-[12px] font-bold text-white shadow-sm hover:opacity-90 transition bg-primary">
                        <i class="fas fa-floppy-disk text-[11px]"></i> Simpan Mapel
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

{{-- Modal Konfirmasi Hapus Mapel (Admin) --}}
<div id="hapusMapelModal" class="fixed inset-0 hidden items-center justify-center bg-slate-900/50 z-50 p-4 md:p-6" onclick="if (event.target === this) closeDeleteMapelModal()">
    <div class="bg-white rounded-2xl max-w-sm w-full p-6 shadow-2xl border border-slate-200 text-center" role="dialog" aria-modal="true" aria-labelledby="hapusMapelTitle">
        <div class="w-11 h-11 rounded-2xl bg-rose-50 text-rose-600 flex items-center justify-center text-lg mx-auto mb-3.5">
            <i class="fas fa-trash-can"></i>
        </div>
        <h3 id="hapusMapelTitle" class="font-extrabold text-base text-slate-900">Hapus Mata Pelajaran?</h3>
        <p class="text-xs text-slate-500 mt-1.5 leading-relaxed">
            Mata pelajaran <strong id="hapusMapelNama" class="text-slate-800"></strong><span id="hapusMapelKelasWrap" class="hidden"> (<span id="hapusMapelKelas"></span>)</span> akan dihapus permanen.
            <span id="hapusMapelInfo" class="block mt-1 text-[11px] text-slate-400"></span>
        </p>

        <form id="hapusMapelForm" action="" method="POST" class="grid grid-cols-2 gap-2.5 mt-5 pt-4 border-t border-line">
            @csrf
            @method('DELETE')
            <button type="button" onclick="closeDeleteMapelModal()"
                    class="inline-flex items-center justify-center px-4 h-10 rounded-xl text-[12px] font-bold text-slate-700 bg-white border border-line hover:bg-slate-50 transition">
                Batal
            </button>
            <button type="submit" id="hapusMapelSubmit"
                    class="inline-flex items-center justify-center gap-1.5 px-4 h-10 rounded-xl text-[12px] font-bold text-white bg-rose-600 hover:bg-rose-700 transition shadow-sm">
                <span>Ya, Hapus</span>
            </button>
        </form>
    </div>
</div>

<script>
    const formMapel = document.getElementById('mapelModalForm');
    const modalMapel = document.getElementById('mapelModal');
    const titleMapel = document.getElementById('mapelModalTitle');
    const subtitleMapel = document.getElementById('mapelModalSubtitle');
    const methodMapel = document.getElementById('mapelModalMethod');
    const submitBtnMapel = document.getElementById('mapelModalSubmit');

    const modalHapusMapel = document.getElementById('hapusMapelModal');
    const formHapusMapel = document.getElementById('hapusMapelForm');
    const namaHapusMapel = document.getElementById('hapusMapelNama');
    const kelasWrapHapusMapel = document.getElementById('hapusMapelKelasWrap');
    const kelasHapusMapel = document.getElementById('hapusMapelKelas');
    const infoHapusMapel = document.getElementById('hapusMapelInfo');
    const submitBtnHapusMapel = document.getElementById('hapusMapelSubmit');

    function openMapelModal() {
        modalMapel.classList.remove('hidden');
        modalMapel.classList.add('flex');
    }

    function closeMapelModal() {
        modalMapel.classList.add('hidden');
        modalMapel.classList.remove('flex');
    }

    function resetMapelForm() {
        formMapel.reset();
        formMapel.action = "{{ route('mapel.store') }}";
        methodMapel.setAttribute('value', 'POST');
    }

    function openCreateModal() {
        resetMapelForm();
        titleMapel.textContent = 'Tambah Mata Pelajaran';
        subtitleMapel.textContent = 'Tambahkan mata pelajaran baru ke sistem';
        submitBtnMapel.innerHTML = '<i class="fas fa-save"></i> Simpan Mapel';
        openMapelModal();
    }

    function openEditModal(mapel) {
        resetMapelForm();
        formMapel.action = "{{ url('mapel') }}/" + mapel.id_mapel;
        methodMapel.setAttribute('value', 'PUT');
        document.getElementById('mapelNama').value = mapel.nama_mapel ?? '';
        document.getElementById('mapelKelas').value = mapel.id_kelas ?? '';
        document.getElementById('mapelGuru').value = mapel.gurus?.[0]?.id_guru ?? '';
        document.getElementById('mapelDeskripsi').value = mapel.deskripsi ?? '';
        titleMapel.textContent = 'Edit Mata Pelajaran';
        subtitleMapel.textContent = 'Perbarui data mata pelajaran';
        submitBtnMapel.innerHTML = '<i class="fas fa-save"></i> Simpan Perubahan';
        openMapelModal();
    }

    function openDeleteMapelModal(button) {
        if (!button || !modalHapusMapel || !formHapusMapel) return;

        const actionUrl = button.dataset.action || '';
        const nama = button.dataset.nama || 'ini';
        const kelas = button.dataset.kelas || '';
        const babCount = parseInt(button.dataset.bab || '0', 10);

        formHapusMapel.action = actionUrl;
        namaHapusMapel.textContent = nama;

        if (kelas) {
            kelasHapusMapel.textContent = kelas;
            kelasWrapHapusMapel.classList.remove('hidden');
        } else {
            kelasHapusMapel.textContent = '';
            kelasWrapHapusMapel.classList.add('hidden');
        }

        if (babCount > 0) {
            infoHapusMapel.textContent = `Terdapat ${babCount} bab terkait yang juga akan terpengaruh.`;
        } else {
            infoHapusMapel.textContent = 'Data yang dihapus tidak dapat dikembalikan.';
        }

        submitBtnHapusMapel.disabled = false;
        submitBtnHapusMapel.innerHTML = '<span>Ya, Hapus</span>';

        modalHapusMapel.classList.remove('hidden');
        modalHapusMapel.classList.add('flex');
    }

    function closeDeleteMapelModal() {
        if (!modalHapusMapel) return;
        modalHapusMapel.classList.add('hidden');
        modalHapusMapel.classList.remove('flex');
    }

    if (formHapusMapel) {
        formHapusMapel.addEventListener('submit', function() {
            if (submitBtnHapusMapel) {
                submitBtnHapusMapel.disabled = true;
                submitBtnHapusMapel.innerHTML = '<i class="fas fa-spinner fa-spin text-[11px]"></i><span>Menghapus...</span>';
            }
        });
    }

    document.addEventListener('keydown', function(event) {
        if (event.key === 'Escape' && modalHapusMapel && !modalHapusMapel.classList.contains('hidden')) {
            closeDeleteMapelModal();
        }
    });
</script>
@endsection
