@php
    $guruModal = session('user_type') === 'guru' ? \App\Models\Guru::find(session('user_id')) : null;
    $taughtMapelIdsModal = $guruModal ? $guruModal->taughtMapelIds() : collect();
    $mapelAmpuanModal = $taughtMapelIdsModal->isNotEmpty()
        ? \App\Models\MataPelajaran::whereIn('id_mapel', $taughtMapelIdsModal)->orderBy('nama_mapel')->get()
        : collect();
@endphp
<!-- Modal Action Pembelajaran (Tambah / Edit) PRD 4.2 -->
<div id="modal-learning-action" style="display: none;" class="fixed inset-0 z-50 bg-slate-900/60 backdrop-blur-sm hidden items-center justify-center p-4 overflow-y-auto">
    <div class="bg-white rounded-2xl shadow-2xl border border-slate-200 w-full max-w-2xl my-8 overflow-hidden transform transition-all flex flex-col max-h-[90vh]">
        <!-- Modal Header with Mode Tabs -->
        <div class="bg-primary text-white p-5 flex items-center justify-between shrink-0">
            <div>
                <h3 class="text-base font-bold flex items-center gap-2" id="modal-action-title">
                    <i class="fas fa-layer-group text-sky-300"></i> Kelola Materi & Silabus
                </h3>
                <p class="text-xs text-sky-100 mt-0.5" id="modal-action-subtitle">
                    {{ config('binaro.nama_sekolah') }} &bull; Modul Guru
                </p>
            </div>
            <div class="flex items-center gap-3">
                <!-- Mode Switcher -->
                <div id="modal-mode-switcher" class="bg-primary-hover p-1 rounded-xl flex items-center text-xs">
                    <button type="button" id="tab-btn-tambah" onclick="switchActionTab('tambah')" class="px-3 py-1.5 rounded-lg font-bold bg-white text-primary shadow-sm transition">
                        <i class="fas fa-plus mr-1"></i> Tambah
                    </button>
                    <button type="button" id="tab-btn-edit" onclick="switchActionTab('edit')" class="px-3 py-1.5 rounded-lg font-semibold text-white/80 hover:text-white transition">
                        <i class="fas fa-pen-to-square mr-1"></i> Edit
                    </button>
                </div>
                <button type="button" onclick="closeModalAction()" class="w-8 h-8 rounded-lg bg-white/10 hover:bg-white/20 text-white flex items-center justify-center transition">
                    <i class="fas fa-times text-sm"></i>
                </button>
            </div>
        </div>

        <!-- Modal Body (Scrollable) -->
        <div class="p-6 overflow-y-auto flex-1 space-y-6">

            @include('guru.materi._form_tambah')

            @include('guru.materi._form_edit')

@include('guru.materi._skrip')
