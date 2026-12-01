@extends('layouts.guru')

@section('page_title', 'Bank Soal')
@section('page_subtitle', $quiz->judul_quiz.' · '.($quiz->subBab?->bab?->mataPelajaran?->nama_mapel ?? 'Mata Pelajaran').' · '.($quiz->subBab?->nama_sub_bab ?? 'Kuis'))

@section('header_actions')
    <button onclick="openModal('modal-import-soal')"
            class="inline-flex items-center gap-2 px-4 h-10 rounded-xl text-[12px] font-bold text-emerald-700 bg-emerald-50 border border-emerald-200 hover:bg-emerald-100 transition">
        <i class="fas fa-file-excel text-[11px]"></i> Import Excel / CSV
    </button>
@endsection

@php
    // P0: rehydrate komposer dari old input setelah submit gagal,
    // agar kerja guru tidak hilang dan error tampil tepat di kartunya.
    $existingByKey = [];
    foreach ($existingQuestions as $q) {
        $existingByKey[$q['id_soal']] = $q;
    }

    $oldSoal = old('soal');
    $seedSoal = $existingQuestions;
    $cardErrors = [];
    if (is_array($oldSoal)) {
        $seedSoal = [];
        foreach ($oldSoal as $index => $soalInput) {
            $soalInput = (array) $soalInput;
            $idSoal = ! empty($soalInput['id_soal'] ?? null) ? (string) $soalInput['id_soal'] : null;
            $existing = $idSoal ? ($existingByKey[$idSoal] ?? null) : null;

            // Gambar lama tetap ditampilkan selama guru tidak menghapus/menggantinya.
            $gambarUrl = null;
            if ($existing && ! empty($existing['gambar_url']) && empty($soalInput['hapus_gambar'] ?? null)) {
                $gambarUrl = $existing['gambar_url'];
            }

            $seedSoal[] = [
                'id_soal' => $idSoal ? (int) $idSoal : null,
                'tipe_soal' => $soalInput['tipe_soal'] ?? 'pilihan_ganda',
                'pertanyaan' => $soalInput['pertanyaan'] ?? '',
                'opsi_a' => $soalInput['opsi_a'] ?? '',
                'opsi_b' => $soalInput['opsi_b'] ?? '',
                'opsi_c' => $soalInput['opsi_c'] ?? '',
                'opsi_d' => $soalInput['opsi_d'] ?? '',
                'kunci_jawaban' => $soalInput['kunci_jawaban'] ?? '',
                'bobot_nilai' => $soalInput['bobot_nilai'] ?? 10,
                'gambar_url' => $gambarUrl,
            ];

            if (isset($errors)) {
                $cardErrors[] = [
                    'tipe_soal' => $errors->get('soal.'.$index.'.tipe_soal'),
                    'pertanyaan' => $errors->get('soal.'.$index.'.pertanyaan'),
                    'bobot_nilai' => $errors->get('soal.'.$index.'.bobot_nilai'),
                    'gambar' => $errors->get('soal.'.$index.'.gambar'),
                    'kunci_jawaban' => $errors->get('soal.'.$index.'.kunci_jawaban'),
                    'opsi_a' => $errors->get('soal.'.$index.'.opsi_a'),
                    'opsi_b' => $errors->get('soal.'.$index.'.opsi_b'),
                    'opsi_c' => $errors->get('soal.'.$index.'.opsi_c'),
                    'opsi_d' => $errors->get('soal.'.$index.'.opsi_d'),
                ];
            }
        }
    }

    // P1: default total poin lebih masuk akal (jumlah soal × 10, maks 100),
    // bukan 1 seperti sebelumnya.
    $defaultTotalPoin = $quiz->total_poin ?? min(100, max(1, $quiz->soal->count()) * 10);
@endphp

@section('content')
<div class="space-y-5">
    @if($quiz->hasilSiswa()->exists())
        <div class="rounded-xl border border-amber-200 bg-amber-50 p-4 text-xs text-amber-900">
            Susunan soal dikunci karena siswa sudah mengumpulkan kuis ini.
        </div>
    @else
        <section class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <div class="mb-4">
                <h2 class="text-sm font-bold text-slate-900">Susun soal manual</h2>
                <p class="mt-1 text-xs text-slate-500">Tentukan jumlah soal dan total poin. Poin tiap soal dibagi rata; sisa poin dibagikan satu per satu. Ubah poin satu soal dan soal lain menyesuaikan otomatis.</p>
            </div>

            <form id="form-soal-manual" action="{{ route('guru.quiz.store.soal', $quiz->id_quiz) }}" method="POST" enctype="multipart/form-data">
                @csrf
                @include('guru.quiz._komposer_soal_manual', [
                    'komposerKey' => 'bank',
                    'initialQuestions' => $seedSoal,
                    'initialCount' => old('jumlah_soal', max(1, $quiz->soal->count())),
                    'initialTotal' => old('total_poin', $defaultTotalPoin),
                    'showSubmit' => true,
                    'autoApply' => true,
                    'enableBeforeUnload' => true,
                    'cardErrors' => $cardErrors,
                ])
            </form>
        </section>
    @endif

    <section class="space-y-3">
        @forelse($quiz->soal as $idx => $soal)
            <article class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm">
                <div class="flex items-start justify-between gap-3">
                    <div class="flex gap-3">
                        <span class="flex h-6 w-6 shrink-0 items-center justify-center rounded-lg bg-primary/10 text-xs font-bold text-primary">{{ $idx + 1 }}</span>
                        <div>
                            <span class="text-[10px] font-bold uppercase tracking-wide text-slate-500">
                                {{ $soal->tipe_soal === 'essay' ? 'Essay' : 'Pilihan Ganda' }} · {{ $soal->bobot_nilai ?: 10 }} poin
                            </span>
                            <p class="mt-1 text-xs font-bold leading-relaxed text-slate-800">{{ $soal->pertanyaan }}</p>
                        </div>
                    </div>
                    @if(!$quiz->hasilSiswa()->exists())
                        <form action="{{ route('guru.quiz.destroy.soal', $soal->id_soal) }}" method="POST" onsubmit="return confirm('Hapus soal ini?')">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="text-xs text-slate-300 hover:text-rose-600" aria-label="Hapus soal">
                                <i class="fas fa-trash-can"></i>
                            </button>
                        </form>
                    @endif
                </div>
                @if($soal->gambar && !is_array(json_decode($soal->gambar, true)))
                    <img src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($soal->gambar) }}" alt="Gambar soal" class="ml-9 mt-3 max-h-48 rounded-lg object-contain">
                @endif
                @if($soal->tipe_soal !== 'essay')
                    <div class="mt-3 grid grid-cols-1 gap-2 pl-9 text-xs md:grid-cols-2">
                        @foreach(['A' => $soal->opsi_a, 'B' => $soal->opsi_b, 'C' => $soal->opsi_c, 'D' => $soal->opsi_d] as $huruf => $opsi)
                            <div class="rounded-lg border p-2 {{ $soal->kunci_jawaban === $huruf ? 'border-emerald-500 bg-emerald-50 font-bold text-emerald-900' : 'border-slate-100 bg-slate-50 text-slate-700' }}">
                                <span class="mr-1 text-[10px] text-slate-400">{{ $huruf }}.</span>{{ $opsi }}
                                @if($soal->kunci_jawaban === $huruf)<i class="fas fa-check ml-1 text-[10px] text-emerald-600"></i>@endif
                            </div>
                        @endforeach
                    </div>
                @endif
            </article>
        @empty
            <div class="rounded-xl border border-slate-200 bg-white p-8 text-center text-xs text-slate-400">
                Belum ada soal. Susun secara manual atau import file Excel/CSV.
            </div>
        @endforelse
    </section>
</div>

<div id="modal-import-soal" class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/40 p-4 backdrop-blur-sm">
    <div class="w-full max-w-md rounded-xl border border-slate-200 bg-white p-5 shadow-lg">
        <div class="mb-4 flex items-center justify-between">
            <h3 class="text-sm font-bold text-slate-900">Import Soal Excel / CSV</h3>
            <button onclick="closeModal('modal-import-soal')" class="text-slate-400 hover:text-slate-600"><i class="fas fa-times"></i></button>
        </div>
        <form action="{{ route('guru.quiz.import', $quiz->id_quiz) }}" method="POST" enctype="multipart/form-data" onsubmit="return validateBankExcelForm()" class="space-y-4 text-xs">
            @csrf
            <div class="rounded-lg border border-emerald-200 bg-emerald-50/60 p-3">
                <p class="mb-2 font-bold text-emerald-900">Import akan mempertahankan soal PG lama, maksimal 50 soal.</p>
                <a href="{{ route('guru.quiz.template.download') }}" class="font-bold text-primary hover:underline">
                    <i class="fas fa-file-excel mr-1 text-emerald-600"></i>Unduh Template Excel
                </a>
            </div>
            <div>
                <label for="bank-file-excel" class="mb-1 block font-bold text-slate-700">File Excel / CSV <span class="text-rose-500">*</span></label>
                <input type="file" name="file_excel" id="bank-file-excel" accept=".xlsx,.xls,.csv" required onchange="validateBankExcel(this)" class="w-full rounded-lg border border-slate-200 bg-slate-50 px-3 py-2">
                <p class="mt-1 text-[10px] text-slate-500">Format .xlsx, .xls, atau .csv, maksimal 5 MB.</p>
            </div>
            <div class="flex justify-end gap-2 border-t border-slate-100 pt-3">
                <button type="button" onclick="closeModal('modal-import-soal')" class="rounded-lg border border-slate-200 px-3 py-2 text-slate-600">Batal</button>
                <button type="submit" class="rounded-lg bg-emerald-600 px-3 py-2 font-semibold text-white">Proses Import</button>
            </div>
        </form>
    </div>
</div>

<script>
const existingQuestions = @json($existingQuestions);

function openModal(id) { document.getElementById(id).classList.remove('hidden'); document.getElementById(id).classList.add('flex'); }
function closeModal(id) { document.getElementById(id).classList.add('hidden'); document.getElementById(id).classList.remove('flex'); }
function evenPoints(total, count) {
    const base = Math.floor(total / count);
    const remainder = total % count;
    return Array.from({length: count}, (_, index) => base + (index < remainder ? 1 : 0));
}
function questionCard(data, index, points) {
    const card = document.createElement('article');
    card.className = 'question-card rounded-xl border border-slate-200 bg-slate-50 p-4';
    const idField = data?.id_soal ? `<input type="hidden" name="soal[${index}][id_soal]" value="${Number(data.id_soal)}">` : '';
    card.innerHTML = `${idField}
        <div class="mb-3 flex flex-wrap items-center justify-between gap-2">
            <strong class="text-xs text-slate-800">Soal <span class="question-number">${index + 1}</span></strong>
            <div class="flex items-center gap-2">
                <label class="text-[11px] font-semibold">Tipe
                    <select class="question-type rounded border border-slate-200 bg-white px-2 py-1" name="soal[${index}][tipe_soal]">
                        <option value="pilihan_ganda">Pilihan Ganda</option><option value="essay">Essay</option>
                    </select>
                </label>
                <label class="text-[11px] font-semibold">Poin
                    <input class="question-points w-16 rounded border border-slate-200 px-2 py-1 text-center" type="number" min="1" max="100" name="soal[${index}][bobot_nilai]" value="${points}">
                </label>
                <button type="button" class="remove-question rounded px-2 py-1 text-rose-600" title="Hapus kartu">Hapus</button>
            </div>
        </div>
        <label class="mb-3 block text-[11px] font-semibold">Pertanyaan
            <textarea required maxlength="1000" rows="2" name="soal[${index}][pertanyaan]" class="question-text mt-1 w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-xs"></textarea>
        </label>
        <div class="mb-3 rounded-lg border border-slate-200 bg-white p-3">
            <label class="mb-1 block text-[11px] font-semibold">Gambar (opsional, maks. 2 MB)</label>
            <input type="file" accept="image/png,image/jpeg,image/webp,image/gif" name="soal[${index}][gambar]" class="question-image text-xs">
            <label class="remove-old-image mt-2 hidden items-center gap-2 text-[10px] text-rose-700">
                <input type="checkbox" name="soal[${index}][hapus_gambar]" value="1"> Hapus gambar lama
            </label>
            <img class="question-preview mt-2 hidden max-h-40 rounded border border-slate-200 object-contain" alt="Preview gambar soal">
        </div>
        <div class="question-options grid grid-cols-1 gap-2 md:grid-cols-2">
            ${['a','b','c','d'].map(letter => `<label class="text-[11px] font-semibold">Opsi ${letter.toUpperCase()}
                <input type="text" maxlength="255" name="soal[${index}][opsi_${letter}]" class="option-${letter} mt-1 w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-xs">
            </label>`).join('')}
            <label class="text-[11px] font-semibold">Kunci jawaban
                <select name="soal[${index}][kunci_jawaban]" class="question-key mt-1 w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-xs">
                    <option value="">Pilih kunci</option><option>A</option><option>B</option><option>C</option><option>D</option>
                </select>
            </label>
        </div>`;
    card.querySelector('.question-text').value = data?.pertanyaan ?? '';
    card.querySelector('.question-type').value = data?.tipe_soal ?? 'pilihan_ganda';
    card.querySelector('.question-key').value = data?.kunci_jawaban ?? '';
    ['a','b','c','d'].forEach(letter => {
        card.querySelector(`.option-${letter}`).value = data?.[`opsi_${letter}`] ?? '';
    });

    const imageInput = card.querySelector('.question-image');
    const preview = card.querySelector('.question-preview');
    const removeOld = card.querySelector('.remove-old-image');
    if (data?.gambar_url) {
        preview.src = data.gambar_url;
        preview.classList.remove('hidden');
        removeOld.classList.remove('hidden');
        removeOld.classList.add('flex');
    }
    imageInput.addEventListener('change', () => {
        if (!imageInput.files.length) return;
        preview.src = URL.createObjectURL(imageInput.files[0]);
        preview.classList.remove('hidden');
        if (removeOld.querySelector('input')) removeOld.querySelector('input').checked = false;
    });
    card.querySelector('.question-type').addEventListener('change', () => toggleQuestionType(card));
    card.querySelector('.remove-question').addEventListener('click', () => {
        card.remove();
        renumberCards();
        rebalanceAfterRemoval();
    });
    toggleQuestionType(card);
    return card;
}
function toggleQuestionType(card) {
    const isEssay = card.querySelector('.question-type').value === 'essay';
    card.querySelectorAll('.question-options input, .question-options select').forEach(input => {
        input.disabled = isEssay;
        input.required = !isEssay && input.type !== 'radio';
        if (input.tagName === 'SELECT') input.required = !isEssay;
    });
    card.querySelector('.question-options').classList.toggle('hidden', isEssay);
}
function renderCards(data) {
    const count = Number(document.getElementById('jumlah-soal').value);
    const total = Number(document.getElementById('total-poin').value);
    if (!Number.isInteger(count) || count < 1 || count > 50 || !Number.isInteger(total) || total < count || total > 100) {
        alert('Jumlah soal harus 1–50 dan total poin harus antara jumlah soal dan 100.');
        return false;
    }
    const allocation = evenPoints(total, count);
    const container = document.getElementById('kartu-soal');
    container.replaceChildren();
    for (let index = 0; index < count; index++) {
        container.appendChild(questionCard(data[index] ?? null, index, data[index]?.bobot_nilai ?? allocation[index]));
    }
    updateSummary();
    return true;
}
function generateQuestionCards() {
    renderCards(existingQuestions.slice(0, Number(document.getElementById('jumlah-soal').value)));
}
function rebalanceAfterRemoval() {
    const count = document.querySelectorAll('.question-card').length;
    if (!count) {
        updateSummary();
        return;
    }
    const total = Number(document.getElementById('total-poin').value);
    if (total < count) {
        document.getElementById('total-poin').value = count;
    }
    const allocation = evenPoints(Number(document.getElementById('total-poin').value), count);
    document.querySelectorAll('.question-card').forEach((card, index) => {
        card.querySelector('.question-points').value = allocation[index];
    });
    document.getElementById('jumlah-soal').value = count;
    renumberCards();
}
function renumberCards() {
    document.querySelectorAll('.question-card').forEach((card, index) => {
        card.querySelector('.question-number').textContent = index + 1;
    });
    document.querySelectorAll('.question-card').forEach((card, index) => {
        card.querySelectorAll('[name]').forEach(input => {
            input.name = input.name.replace(/soal\[\d+\]/, `soal[${index}]`);
        });
    });
    updateSummary();
}
function redistributePoints(changedInput) {
    const cards = Array.from(document.querySelectorAll('.question-card'));
    const count = cards.length;
    const total = Number(document.getElementById('total-poin').value);
    const changed = Number(changedInput.value);
    if (!Number.isInteger(total) || total < count || total > 100 || !Number.isInteger(changed) || changed < 1 || changed > total - count + 1) {
        alert('Bobot harus positif dan menyisakan minimal 1 poin untuk setiap soal lainnya.');
        changedInput.value = changedInput.dataset.lastValid ?? '1';
        return;
    }
    changedInput.dataset.lastValid = changed;
    const others = cards.filter(card => card.querySelector('.question-points') !== changedInput);
    if (others.length) {
        const allocation = evenPoints(total - changed, others.length);
        others.forEach((card, index) => {
            const input = card.querySelector('.question-points');
            input.value = allocation[index];
            input.dataset.lastValid = allocation[index];
        });
    }
    updateSummary();
}
function updateSummary() {
    const cards = Array.from(document.querySelectorAll('.question-card'));
    const sum = cards.reduce((total, card) => total + Number(card.querySelector('.question-points').value || 0), 0);
    const target = Number(document.getElementById('total-poin').value || 0);
    document.getElementById('jumlah-soal-submit').value = cards.length;
    document.getElementById('total-poin-submit').value = target;
    document.getElementById('ringkasan-poin').textContent = `${sum} / ${target}`;
}
document.getElementById('total-poin').addEventListener('change', () => {
    const count = document.querySelectorAll('.question-card').length;
    const total = Number(document.getElementById('total-poin').value);
    if (!Number.isInteger(total) || total < count || total > 100) {
        alert('Total poin harus minimal sama dengan jumlah soal dan maksimal 100.');
        document.getElementById('total-poin').value = Math.max(count, 1);
        return;
    }
    const allocation = evenPoints(total, count);
    document.querySelectorAll('.question-card').forEach((card, index) => {
        const input = card.querySelector('.question-points');
        input.value = allocation[index];
        input.dataset.lastValid = allocation[index];
    });
    updateSummary();
});
document.getElementById('kartu-soal').addEventListener('change', event => {
    if (event.target.classList.contains('question-points')) redistributePoints(event.target);
});
document.getElementById('form-soal-manual')?.addEventListener('submit', event => {
    const cards = Array.from(document.querySelectorAll('.question-card'));
    const target = Number(document.getElementById('total-poin').value);
    const sum = cards.reduce((total, card) => total + Number(card.querySelector('.question-points').value), 0);
    if (cards.length !== Number(document.getElementById('jumlah-soal').value) || sum !== target || cards.some(card => Number(card.querySelector('.question-points').value) < 1)) {
        event.preventDefault();
        alert('Pastikan jumlah kartu sesuai dan total poin sama dengan pengaturan.');
        return;
    }
    cards.forEach(card => {
        const image = card.querySelector('.question-image');
        if (image.files[0] && image.files[0].size > 2 * 1024 * 1024) {
            event.preventDefault();
            alert('Ukuran gambar maksimal 2MB.');
        }
    });
});
function validateBankExcel(input) {
    if (!input.files?.[0]) return true;
    const extension = input.files[0].name.split('.').pop().toLowerCase();
    if (!['xlsx', 'xls', 'csv'].includes(extension)) {
        alert('File harus berformat .xlsx, .xls, atau .csv.');
        input.value = '';
        return false;
    }
    return true;
}
function validateBankExcelForm() {
    return validateBankExcel(document.getElementById('bank-file-excel'));
}
if (existingQuestions.length) {
    document.getElementById('total-poin').value = {{ $quiz->total_poin ?? max(1, $quiz->soal->sum('bobot_nilai')) }};
    renderCards(existingQuestions);
} else {
    renderCards([]);
}
</script>
@endsection
