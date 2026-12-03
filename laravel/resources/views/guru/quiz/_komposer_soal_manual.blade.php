{{--
    Komposer soal manual (Pilihan Ganda & Essay) untuk kuis.
    Dipakai di:
      - popup Tambah Materi (metode "Susun manual") di resources/views/guru/materi/_form_tambah.blade.php
      - halaman Bank Soal di resources/views/guru/quiz/bank.blade.php

    Parameter (variabel Blade opsional):
      $komposerKey       -> key unik per instance agar id & listener JS tidak bentrok (default: 'kuis')
      $initialQuestions  -> array data soal untuk rehydrate kartu (default: [])
      $initialCount      -> nilai awal input jumlah soal (default: 1)
      $initialTotal      -> nilai awal input total poin (default: 10)
      $showSubmit        -> tampilkan tombol submit milik komposer; false jika form induk
                            sudah punya tombol submit (default: true)
--}}
@php
    $komposerKey = $komposerKey ?? 'kuis';
    $initialQuestions = $initialQuestions ?? [];
    $initialCount = $initialCount ?? 1;
    $initialTotal = $initialTotal ?? 10;
    $showSubmit = $showSubmit ?? true;
    $autoApply = $autoApply ?? true;
    $enableBeforeUnload = $enableBeforeUnload ?? false;
    $cardErrors = $cardErrors ?? [];
@endphp
<section id="komposer-soal-{{ $komposerKey }}" class="space-y-3">
    <div class="grid grid-cols-1 gap-3 sm:grid-cols-3">
        <label class="text-xs font-semibold text-slate-700">
            Jumlah soal
            <input id="{{ $komposerKey }}-jumlah-soal" type="number" min="1" max="50" value="{{ $initialCount }}"
                   class="mt-1 w-full rounded-lg border border-slate-200 bg-slate-50 px-3 py-2">
        </label>
        <label class="text-xs font-semibold text-slate-700">
            Total poin (maks. 100)
            <input id="{{ $komposerKey }}-total-poin" type="number" min="1" max="100" value="{{ $initialTotal }}"
                   class="mt-1 w-full rounded-lg border border-slate-200 bg-slate-50 px-3 py-2">
        </label>
        <div class="flex items-end">
            <button type="button" onclick="komposerTerapkan('{{ $komposerKey }}')"
                    class="w-full rounded-lg bg-slate-100 px-4 py-2 text-xs font-bold text-slate-700 hover:bg-slate-200">
                Terapkan jumlah soal
            </button>
        </div>
    </div>
    <p id="{{ $komposerKey }}-pengaturan-error" class="hidden text-[11px] font-bold text-rose-600"></p>
    @error('jumlah_soal')<p class="text-[11px] font-bold text-rose-600">{{ $message }}</p>@enderror
    @error('total_poin')<p class="text-[11px] font-bold text-rose-600">{{ $message }}</p>@enderror
    <input type="hidden" name="jumlah_soal" id="{{ $komposerKey }}-jumlah-soal-submit">
    <input type="hidden" name="total_poin" id="{{ $komposerKey }}-total-poin-submit">
    <div id="{{ $komposerKey }}-kartu-soal" class="space-y-4"></div>
    <div class="flex flex-wrap items-center justify-between gap-3 border-t border-slate-100 pt-3">
        <p class="text-xs text-slate-500">
            Total teralokasi: <strong id="{{ $komposerKey }}-ringkasan-poin">0 / 0</strong>
            <span id="{{ $komposerKey }}-poin-error" class="ml-2 hidden text-[11px] font-bold text-rose-600"></span>
        </p>
        @if($showSubmit)
        <button type="submit" class="rounded-lg bg-primary px-4 py-2.5 text-xs font-bold text-white hover:opacity-90">
            Simpan Susunan Soal
        </button>
        @endif
    </div>
</section>

<script>
// Komposer soal manual: fungsi global ber-prefix "komposer" yang menerima key
// instance agar beberapa komposer dapat hidup di satu halaman. Partial ini
// bisa di-include di lebih dari satu tempat; definisi fungsi di-guard agar
// tidak ditimpa oleh include kedua.
(function () {
    if (window.komposerTerapkan) return; // sudah didefinisikan oleh include sebelumnya
    const komposerStates = {};

    function komposerState(ck) {
        if (!komposerStates[ck]) {
            komposerStates[ck] = { seed: [], dirty: false };
        }
        return komposerStates[ck];
    }
    window.komposerStateOf = komposerState;

    function kEl(ck, id) { return document.getElementById(ck + '-' + id); }

    function kError(ck, id, pesan) {
        const el = kEl(ck, id);
        if (pesan) { el.textContent = pesan; el.classList.remove('hidden'); }
        else { el.classList.add('hidden'); }
    }

    window.komposerEvenPoints = function (total, count) {
        const base = Math.floor(total / count);
        const remainder = total % count;
        return Array.from({length: count}, (_, index) => base + (index < remainder ? 1 : 0));
    };

    window.komposerCard = function (ck, data, index, points, cardErrors) {
        const st = komposerState(ck);
        const card = document.createElement('article');
        cardErrors = cardErrors || {};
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
                        <span class="card-error card-error-bobot_nilai ml-1 hidden text-[10px] font-bold text-rose-600"></span>
                    </label>
                    <button type="button" class="remove-question rounded px-2 py-1 text-rose-600" title="Hapus kartu (poin soal lain tidak diubah)">Hapus</button>
                </div>
            </div>
            <p class="card-error card-error-tipe mb-2 hidden text-[11px] font-bold text-rose-600"></p>
            <label class="mb-3 block text-[11px] font-semibold">Pertanyaan
                <textarea required maxlength="1000" rows="2" name="soal[${index}][pertanyaan]" class="question-text mt-1 w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-xs"></textarea>
                <p class="card-error card-error-pertanyaan mt-1 hidden text-[11px] font-bold text-rose-600"></p>
            </label>
            <div class="mb-3 rounded-lg border border-slate-200 bg-white p-3">
                <label class="mb-1 block text-[11px] font-semibold">Gambar (opsional, maks. 2 MB)</label>
                <input type="file" accept="image/png,image/jpeg,image/webp,image/gif" name="soal[${index}][gambar]" class="question-image text-xs">
                <label class="remove-old-image mt-2 hidden items-center gap-2 text-[10px] text-rose-700">
                    <input type="checkbox" name="soal[${index}][hapus_gambar]" value="1"> Hapus gambar lama
                </label>
                <img class="question-preview mt-2 hidden max-h-40 rounded border border-slate-200 object-contain" alt="Preview gambar soal">
                <p class="card-error card-error-gambar mt-1 hidden text-[11px] font-bold text-rose-600"></p>
            </div>
            <div class="question-options grid grid-cols-1 gap-2 md:grid-cols-2">
                ${['a','b','c','d'].map(letter => `<div class="grid grid-cols-2 gap-2">
                    <label class="text-[11px] font-semibold">Opsi ${letter.toUpperCase()}
                        <input type="text" maxlength="255" name="soal[${index}][opsi_${letter}]" class="option-${letter} mt-1 w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-xs">
                    </label>
                    <p class="card-error card-error-opsi_${letter} mt-1 hidden text-[11px] font-bold text-rose-600"></p>
                </div>`).join('')}
                <label class="text-[11px] font-semibold md:col-span-2">Kunci jawaban
                    <select name="soal[${index}][kunci_jawaban]" class="question-key mt-1 w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-xs">
                        <option value="">Pilih kunci</option><option>A</option><option>B</option><option>C</option><option>D</option>
                    </select>
                    <p class="card-error card-error-kunci_jawaban mt-1 hidden text-[11px] font-bold text-rose-600"></p>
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
        // Tampilkan pesan error per kartu (mis. dari validasi server setelah submit gagal).
        if (cardErrors) {
            const isian = (nama, pesan) => {
                const el = card.querySelector('.card-error-' + nama);
                if (!el) return;
                if (pesan) { el.textContent = pesan; el.classList.remove('hidden'); }
                else { el.textContent = ''; el.classList.add('hidden'); }
            };
            isian('tipe', cardErrors.tipe_soal);
            isian('pertanyaan', cardErrors.pertanyaan);
            isian('bobot_nilai', cardErrors.bobot_nilai);
            isian('gambar', cardErrors.gambar);
            isian('kunci_jawaban', cardErrors.kunci_jawaban);
            ['a','b','c','d'].forEach(letter => isian('opsi_' + letter, cardErrors['opsi_' + letter]));
        }
        komposerToggleTipe(ck, card);
        return card;
    };

    window.komposerToggleTipe = function (ck, card) {
        const isEssay = card.querySelector('.question-type').value === 'essay';
        card.querySelectorAll('.question-options input, .question-options select').forEach(input => {
            input.disabled = isEssay;
            if (input.tagName === 'SELECT') input.required = !isEssay;
        });
        card.querySelector('.question-options').classList.toggle('hidden', isEssay);
    };

    window.komposerRenumber = function (ck) {
        const cards = Array.from(kEl(ck, 'kartu-soal').querySelectorAll('.question-card'));
        cards.forEach((card, index) => {
            card.querySelector('.question-number').textContent = index + 1;
            card.querySelectorAll('[name]').forEach(input => {
                input.name = input.name.replace(/soal\[\d+\]/, `soal[${index}]`);
            });
        });
    };

    window.komposerUpdateSummary = function (ck) {
        const cards = Array.from(kEl(ck, 'kartu-soal').querySelectorAll('.question-card'));
        const sum = cards.reduce((total, card) => total + Number(card.querySelector('.question-points').value || 0), 0);
        const target = Number(kEl(ck, 'total-poin').value || 0);
        kEl(ck, 'jumlah-soal-submit').value = cards.length;
        kEl(ck, 'total-poin-submit').value = target;
        kEl(ck, 'ringkasan-poin').textContent = `${sum} / ${target}`;
    };

    // Hapus kartu: hanya renumber + sinkronkan jumlah; poin soal lain TIDAK diubah
    // (sesuai keputusan: penghapusan tidak memicu rebalance).
    window.komposerHapusKartu = function (ck, card) {
        card.remove();
        const count = kEl(ck, 'kartu-soal').querySelectorAll('.question-card').length;
        kEl(ck, 'jumlah-soal').value = count;
        komposerRenumber(ck);
        komposerUpdateSummary(ck);
        komposerState(ck).dirty = true;
    };

    // Ubah poin satu soal: pertahankan nilai inputan, bagi rata sisa total ke soal lain.
    window.komposerRedistribusi = function (ck, changedInput) {
        const cards = Array.from(kEl(ck, 'kartu-soal').querySelectorAll('.question-card'));
        const count = cards.length;
        const total = Number(kEl(ck, 'total-poin').value);
        const changed = Number(changedInput.value);
        if (!Number.isInteger(total) || total < count || total > 100 || !Number.isInteger(changed) || changed < 1 || changed > total - count + 1) {
            kError(ck, 'pengaturan-error', `Poin soal ini harus 1–${Math.max(1, total - count + 1)} agar ${Math.max(0, count - 1)} soal lain tetap minimal 1 poin (total ${total}).`);
            changedInput.value = changedInput.dataset.lastValid ?? '1';
            return;
        }
        kError(ck, 'pengaturan-error', null);
        changedInput.dataset.lastValid = changed;
        const others = cards.filter(card => card.querySelector('.question-points') !== changedInput);
        if (others.length) {
            const allocation = komposerEvenPoints(total - changed, others.length);
            others.forEach((card, index) => {
                const input = card.querySelector('.question-points');
                input.value = allocation[index];
                input.dataset.lastValid = allocation[index];
            });
        }
        komposerUpdateSummary(ck);
    };

    window.komposerTerapkan = function (ck) {
        const st = komposerState(ck);
        const count = Number(kEl(ck, 'jumlah-soal').value);
        const total = Number(kEl(ck, 'total-poin').value);
        if (!Number.isInteger(count) || count < 1 || count > 50) {
            kError(ck, 'pengaturan-error', 'Jumlah soal harus 1–50.');
            return;
        }
        if (!Number.isInteger(total) || total < 1 || total > 100) {
            kError(ck, 'pengaturan-error', 'Total poin harus 1–100.');
            return;
        }
        if (total < count) {
            kError(ck, 'pengaturan-error', 'Total poin minimal sama dengan jumlah soal agar tiap soal mendapat poin.');
            return;
        }
        kError(ck, 'pengaturan-error', null);

        const allocation = komposerEvenPoints(total, count);
        const container = kEl(ck, 'kartu-soal');
        container.replaceChildren();
        for (let index = 0; index < count; index++) {
            container.appendChild(komposerCard(ck, st.seed[index] ?? null, index, st.seed[index]?.bobot_nilai ?? allocation[index], st.cardErrors?.[index]));
        }
        komposerUpdateSummary(ck);
        st.dirty = true;
    };

    const komposerInit = (ck, seed, autoApply = true, cardErrors = []) => {
        const st = komposerState(ck);
        st.seed = seed;
        komposerUpdateSummary(ck);
        // Simpan error server per kartu agar dapat ditampilkan saat kartu dirender ulang.
        st.cardErrors = cardErrors;

        const container = kEl(ck, 'kartu-soal');
        container.addEventListener('change', event => {
            const card = event.target.closest('.question-card');
            if (!card) return;
            st.dirty = true;
            if (event.target.classList.contains('question-points')) komposerRedistribusi(ck, event.target);
            else if (event.target.classList.contains('question-type')) komposerToggleTipe(ck, card);
            else if (event.target.classList.contains('question-image')) {
                if (!event.target.files.length) return;
                const preview = card.querySelector('.question-preview');
                preview.src = URL.createObjectURL(event.target.files[0]);
                preview.classList.remove('hidden');
                const removeOld = card.querySelector('.remove-old-image');
                if (removeOld.querySelector('input')) removeOld.querySelector('input').checked = false;
            }
        });
        container.addEventListener('click', event => {
            if (event.target.classList.contains('remove-question')) {
                komposerHapusKartu(ck, event.target.closest('.question-card'));
            }
        });
        container.addEventListener('input', event => {
            if (event.target.closest('.question-card')) st.dirty = true;
        });
        ['jumlah-soal', 'total-poin'].forEach(id => {
            kEl(ck, id).addEventListener('input', () => {
                st.dirty = true;
                kError(ck, 'pengaturan-error', null);
            });
        });

        const form = document.getElementById('komposer-soal-' + ck).closest('form');
        if (form) {
            form.addEventListener('submit', event => {
                const komposerSection = document.getElementById('komposer-soal-' + ck);
                const jumlahInput = kEl(ck, 'jumlah-soal');
                if (!komposerSection || jumlahInput?.disabled || komposerSection.closest('.hidden')) {
                    return;
                }

                const cards = Array.from(container.querySelectorAll('.question-card'));
                const target = Number(kEl(ck, 'total-poin').value || 0);
                const sum = cards.reduce((t, card) => t + Number(card.querySelector('.question-points').value || 0), 0);
                const count = Number(kEl(ck, 'jumlah-soal').value || 0);
                let pesan = null;
                if (cards.length === 0) {
                    pesan = 'Minimal 1 soal wajib dibuat sebelum materi disimpan.';
                } else if (cards.length !== count || sum !== target) {
                    pesan = 'Pastikan jumlah kartu sesuai dengan pengaturan dan total poin teralokasi sama dengan total poin.';
                } else {
                    for (const card of cards) {
                        const img = card.querySelector('.question-image');
                        if (img.files[0] && img.files[0].size > 2 * 1024 * 1024) {
                            pesan = 'Ukuran gambar soal maksimal 2 MB.';
                            break;
                        }
                    }
                }
                if (pesan) {
                    event.preventDefault();
                    kError(ck, 'poin-error', pesan);
                    return;
                }
                kError(ck, 'poin-error', null);
                st.dirty = false;
            });
        }

        if (autoApply) {
            komposerTerapkan(ck);
        }
        if (typeof window.syncTambahMateriInputs === 'function') {
            window.syncTambahMateriInputs();
        }
    };
    window.komposerInit = komposerInit;

    @if($enableBeforeUnload)
    // Peringatan hanya untuk halaman penyusunan soal manual yang mengaktifkan
    // flag ini; popup Tambah Materi dan halaman lain tidak memasang guard.
    if (!window.komposerBeforeUnloadTerpasang) {
        window.komposerBeforeUnloadTerpasang = true;
        window.addEventListener('beforeunload', event => {
            const kotor = Object.values(komposerStates).some(st => st.dirty);
            if (kotor) {
                event.preventDefault();
                event.returnValue = '';
            }
        });
    }
    @endif
})();
</script>

<script>
// Inisialisasi instance komposer pada include ini (hanya sekali per key,
// aman jika partial di-include dua kali di halaman yang sama).
(function () {
    window.__komposerKeys = window.__komposerKeys || [];
    const key = @json($komposerKey);
    if (window.__komposerKeys.includes(key)) return;
    window.__komposerKeys.push(key);

    const init = () => komposerInit(key, @json($initialQuestions), @json($autoApply), @json($cardErrors));
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }
})();
</script>
