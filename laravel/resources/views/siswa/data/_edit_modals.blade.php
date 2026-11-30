{{-- Modal Edit Siswa: satu modal per baris agar data yang diubah sudah terisi. --}}
@php
    $editGagalId = (string) ($editGagalId ?? '');
    $editGagalAda = (bool) ($editGagalAda ?? false);
    $tambahGagal = (bool) ($tambahGagal ?? false);
    $redirectTo = $redirectTo ?? null;
@endphp

@foreach($daftarSiswa as $item)
<div id="modal-edit-siswa-{{ $item->id_siswa }}" class="fixed inset-0 hidden items-center justify-center bg-slate-900/50 z-50 p-4 md:p-6" aria-hidden="true">
    <div class="w-[min(768px,94vw)] max-h-[90vh] flex flex-col bg-white rounded-2xl shadow-2xl overflow-hidden border border-slate-200" role="dialog" aria-modal="true" aria-labelledby="modalEditSiswaTitle-{{ $item->id_siswa }}">
        <div class="px-6 py-4 border-b border-slate-200 flex items-start justify-between gap-4 shrink-0">
            <div>
                <div id="modalEditSiswaTitle-{{ $item->id_siswa }}" class="font-extrabold text-base text-slate-900">Edit Data Siswa</div>
                <p class="text-xs text-slate-500 mt-0.5">Ubah informasi siswa {{ $item->nama_siswa }}.</p>
            </div>
            <button type="button" class="text-3xl leading-none text-slate-400 hover:text-slate-600 transition" aria-label="Tutup" data-close="modal-edit-siswa-{{ $item->id_siswa }}">&times;</button>
        </div>
        <div class="overflow-y-auto px-6 py-5">
            <form action="{{ route('siswa.data.update', $item->id_siswa) }}" method="POST" class="space-y-6">
                @csrf
                @method('PUT')
                <input type="hidden" name="edit_id" value="{{ $item->id_siswa }}">
                @if(! empty($redirectTo))
                    <input type="hidden" name="redirect_to" value="{{ $redirectTo }}">
                @endif
                @include('siswa.data._form', [
                    'siswa' => $item,
                    'kelas' => $kelas,
                    'pakaiOld' => $editGagalId === (string) $item->id_siswa,
                ])

                <div class="flex justify-end gap-2 pt-4 border-t border-line">
                    <button type="button" data-close="modal-edit-siswa-{{ $item->id_siswa }}"
                        class="inline-flex items-center px-4 h-10 rounded-xl text-[12px] font-bold text-slate-700 bg-white border border-line hover:bg-slate-50 transition">
                        Batal
                    </button>
                    <button type="submit"
                        class="inline-flex items-center gap-2 px-4 h-10 rounded-xl text-[12px] font-bold text-white shadow-sm hover:opacity-90 transition bg-primary">
                        <i class="fas fa-floppy-disk text-[11px]"></i> Simpan Perubahan
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endforeach

<script>
    function bukaModal(id) {
        const modal = document.getElementById(id);
        if (!modal) return;
        modal.classList.remove('hidden');
        modal.classList.add('flex');
        modal.setAttribute('aria-hidden', 'false');
    }

    function tutupModal(id) {
        const modal = document.getElementById(id);
        if (!modal) return;
        modal.classList.add('hidden');
        modal.classList.remove('flex');
        modal.setAttribute('aria-hidden', 'true');
    }

    function openTambahSiswaModal() {
        bukaModal('modal-tambah-siswa');
    }

    function closeTambahSiswaModal() {
        tutupModal('modal-tambah-siswa');
    }

    const btnTambahSiswa = document.getElementById('btn-tambah-siswa');
    if (btnTambahSiswa) {
        btnTambahSiswa.addEventListener('click', function () {
            openTambahSiswaModal();
        });
    }

    document.querySelectorAll('[data-open-edit-siswa]').forEach(function (button) {
        button.addEventListener('click', function (event) {
            // href tetap ada sebagai fallback bila JavaScript tidak berjalan.
            event.preventDefault();
            bukaModal('modal-edit-siswa-' + button.dataset.openEditSiswa);
        });
    });

    document.querySelectorAll('[data-close]').forEach(function (el) {
        el.addEventListener('click', function () {
            tutupModal(el.dataset.close);
        });
    });

    document.querySelectorAll('[id^="modal-tambah-siswa"], [id^="modal-edit-siswa-"]').forEach(function (modal) {
        modal.addEventListener('click', function (event) {
            if (event.target === modal) {
                tutupModal(modal.id);
            }
        });
    });

    document.addEventListener('keydown', function (event) {
        if (event.key !== 'Escape') return;

        document.querySelectorAll('[id^="modal-tambah-siswa"], [id^="modal-edit-siswa-"]').forEach(function (modal) {
            if (!modal.classList.contains('hidden')) {
                tutupModal(modal.id);
            }
        });
    });

    @if($errors->any() && $editGagalAda)
        // Update gagal: buka kembali modal edit milik data yang divalidasi.
        bukaModal('modal-edit-siswa-{{ $editGagalId }}');
    @elseif($tambahGagal)
        // Tambah siswa gagal: buka kembali modal tambah.
        openTambahSiswaModal();
    @endif
</script>
