<script>
    function closeModalAction() {
        const modal = document.getElementById('modal-learning-action');
        if (modal) {
            modal.classList.add('hidden');
            modal.style.display = 'none';
        }
        resetContextualLocks();
    }

    // Tab Switcher (Tambah vs Edit)
    function switchActionTab(tab) {
        currentActionTab = tab;
        const tabTambah = document.getElementById('tab-content-tambah');
        const tabEdit = document.getElementById('tab-content-edit');
        const btnTambah = document.getElementById('tab-btn-tambah');
        const btnEdit = document.getElementById('tab-btn-edit');

        if (tab === 'tambah') {
            tabTambah.classList.remove('hidden');
            tabEdit.classList.add('hidden');
            btnTambah.className = 'px-3 py-1.5 rounded-lg font-bold bg-white text-primary shadow-sm transition';
            btnEdit.className = 'px-3 py-1.5 rounded-lg font-semibold text-white/80 hover:text-white transition';
            document.getElementById('modal-action-title').innerHTML = '<i class="fas fa-layer-group text-sky-300"></i> Tambah Bab / Materi Baru';
        } else {
            tabTambah.classList.add('hidden');
            tabEdit.classList.remove('hidden');
            btnEdit.className = 'px-3 py-1.5 rounded-lg font-bold bg-white text-primary shadow-sm transition';
            btnTambah.className = 'px-3 py-1.5 rounded-lg font-semibold text-white/80 hover:text-white transition';
            document.getElementById('modal-action-title').innerHTML = '<i class="fas fa-pen-to-square text-sky-300"></i> Edit Materi Eksisting';
        }
    }

    // Target Switcher in Tambah Tab (Bab vs Sub-Bab vs Materi)
    function setTambahTarget(target) {
        currentTambahTarget = target;
        const targets = ['bab', 'sub_bab', 'materi'];
        targets.forEach(t => {
            const form = document.getElementById('form-tambah-' + t);
            const btn = document.getElementById('target-btn-' + t);
            if (t === target) {
                form.classList.remove('hidden');
                btn.className = 'py-2.5 px-3 rounded-xl border-2 border-primary bg-sky-50/50 text-xs font-bold text-primary shadow-sm text-center flex flex-col items-center gap-1';
            } else {
                form.classList.add('hidden');
                btn.className = 'py-2.5 px-3 rounded-xl border border-slate-200 text-xs font-bold text-slate-700 hover:border-primary transition text-center flex flex-col items-center gap-1';
            }
        });
        if (target === 'materi') {
            syncTambahMateriInputs();
        }
    }

    // Sinkronkan visibilitas dan status disabled/required form Tambah Materi
    // agar input required yang tersembunyi tidak memblokir submit HTML5.
    function syncTambahMateriInputs() {
        const form = document.getElementById('form-tambah-materi');
        if (!form) return;

        const checkedTipe = form.querySelector('input[name="tipe_materi"]:checked');
        const tipe = checkedTipe ? checkedTipe.value : 'video';

        const videoPanel = document.getElementById('tambah-input-video');
        const docPanel = document.getElementById('tambah-input-dokumen');
        const kuisPanel = document.getElementById('tambah-input-kuis');
        if (videoPanel) videoPanel.classList.toggle('hidden', tipe !== 'video');
        if (docPanel) docPanel.classList.toggle('hidden', tipe !== 'dokumen');
        if (kuisPanel) kuisPanel.classList.toggle('hidden', tipe !== 'kuis');

        const urlVideoInput = document.getElementById('tambah-url-video');
        if (urlVideoInput) urlVideoInput.disabled = (tipe !== 'video');

        const filePdfInput = document.getElementById('tambah-file-pdf');
        if (filePdfInput) filePdfInput.disabled = (tipe !== 'dokumen');

        const metodeRadios = form.querySelectorAll('input[name="metode_kuis"]');
        metodeRadios.forEach(radio => {
            radio.disabled = (tipe !== 'kuis');
        });

        const checkedMetode = form.querySelector('input[name="metode_kuis"]:checked');
        const metode = checkedMetode ? checkedMetode.value : 'manual';
        toggleMetodeKuis(metode, tipe);
    }
    window.syncTambahMateriInputs = syncTambahMateriInputs;

    // Toggle Tipe Input in Tambah Form
    function toggleTipeInput(prefix, tipe) {
        if (prefix === 'tambah') {
            syncTambahMateriInputs();
            return;
        }
        document.getElementById(prefix + '-input-video').classList.toggle('hidden', tipe !== 'video');
        document.getElementById(prefix + '-input-dokumen').classList.toggle('hidden', tipe !== 'dokumen');
        document.getElementById(prefix + '-input-kuis').classList.toggle('hidden', tipe !== 'kuis');
    }

    function toggleMetodeKuis(metode, tipeOverride = null) {
        const form = document.getElementById('form-tambah-materi');
        const checkedTipe = form ? form.querySelector('input[name="tipe_materi"]:checked') : null;
        const activeTipe = tipeOverride ?? (checkedTipe ? checkedTipe.value : 'video');
        const isKuisAktif = activeTipe === 'kuis';

        const importPanel = document.getElementById('tambah-import-kuis');
        const manualPanel = document.getElementById('tambah-soal-manual');
        const fileInput = document.getElementById('tambah-file-excel');

        const isImportAktif = isKuisAktif && metode === 'import';
        const isManualAktif = isKuisAktif && metode === 'manual';

        if (importPanel) importPanel.classList.toggle('hidden', !isImportAktif);
        if (fileInput) {
            fileInput.disabled = !isImportAktif;
            fileInput.required = isImportAktif;
        }
        if (manualPanel) {
            manualPanel.classList.toggle('hidden', !isManualAktif);
            // Matikan input komposer saat tidak aktif agar tidak ikut
            // divalidasi/dikirim saat memilih Video, PDF, atau mode Import.
            manualPanel.querySelectorAll('input, textarea, select').forEach(el => {
                el.disabled = !isManualAktif;
            });
            if (isManualAktif && typeof window.komposerToggleTipe === 'function') {
                manualPanel.querySelectorAll('.question-card').forEach(card => {
                    window.komposerToggleTipe('tambah', card);
                });
            }
        }
    }

    document.addEventListener('DOMContentLoaded', syncTambahMateriInputs);

    // Cascading Dropdown Handlers
    async function loadBabsForSelect(idMapel, targetSelectId, resetSubBabId = null, resetMateriId = null) {
        const select = document.getElementById(targetSelectId);
        if (!select) return;
        select.innerHTML = '<option value="">-- Memuat Bab... --</option>';

        if (resetSubBabId) {
            const s = document.getElementById(resetSubBabId);
            if (s) s.innerHTML = '<option value="">-- Pilih Bab Dahulu --</option>';
        }
        if (resetMateriId) {
            const m = document.getElementById(resetMateriId);
            if (m) m.innerHTML = '<option value="">-- Pilih Sub-Bab Dahulu --</option>';
        }

        if (!idMapel) {
            select.innerHTML = '<option value="">-- Pilih Mapel Dahulu --</option>';
            return;
        }

        try {
            const res = await fetch(`/guru/api/cascading/babs/${idMapel}`);
            const data = await res.json();
            select.innerHTML = '<option value="">-- Pilih Bab --</option>';
            data.forEach(b => {
                select.innerHTML += `<option value="${b.id_bab}">${b.nama_bab}</option>`;
            });
        } catch (e) {
            select.innerHTML = '<option value="">Gagal memuat Bab</option>';
        }
    }

    async function loadSubBabsForSelect(idBab, targetSelectId, resetMateriId = null) {
        const select = document.getElementById(targetSelectId);
        if (!select) return;
        select.innerHTML = '<option value="">-- Memuat Sub-Bab... --</option>';

        if (resetMateriId) {
            const m = document.getElementById(resetMateriId);
            if (m) m.innerHTML = '<option value="">-- Pilih Sub-Bab Dahulu --</option>';
        }

        if (!idBab) {
            select.innerHTML = '<option value="">-- Pilih Bab Dahulu --</option>';
            return;
        }

        try {
            const res = await fetch(`/guru/api/cascading/sub-babs/${idBab}`);
            const data = await res.json();
            select.innerHTML = '<option value="">-- Pilih Sub-Bab --</option>';
            data.forEach(sb => {
                select.innerHTML += `<option value="${sb.id_sub_bab}">${sb.nama_sub_bab}</option>`;
            });
        } catch (e) {
            select.innerHTML = '<option value="">Gagal memuat Sub-Bab</option>';
        }
    }

    async function loadMaterisForSelect(idSubBab, targetSelectId) {
        const select = document.getElementById(targetSelectId);
        if (!select) return;
        select.innerHTML = '<option value="">-- Memuat Materi... --</option>';

        if (!idSubBab) {
            select.innerHTML = '<option value="">-- Pilih Sub-Bab Dahulu --</option>';
            return;
        }

        try {
            const res = await fetch(`/guru/api/cascading/materis/${idSubBab}`);
            const data = await res.json();
            select.innerHTML = '<option value="">-- Pilih Materi untuk Diedit --</option>';
            data.forEach(m => {
                select.innerHTML += `<option value="${m.id_materi}">[${m.tipe_materi.toUpperCase()}] ${m.judul_materi}</option>`;
            });
        } catch (e) {
            select.innerHTML = '<option value="">Gagal memuat materi</option>';
        }
    }

    // Direct Edit from view list
    async function editMateriDirect(idMateri) {
        openModalAction('edit');
        await fetchAndPopulateEditMateri(idMateri);
    }

    // Populate Edit Form with details
    async function fetchAndPopulateEditMateri(idMateri) {
        const form = document.getElementById('form-edit-materi');
        const emptyState = document.getElementById('edit-empty-placeholder');
        if (!idMateri) {
            form.classList.add('hidden');
            emptyState.classList.remove('hidden');
            return;
        }

        try {
            const res = await fetch(`/guru/api/cascading/materi/${idMateri}`);
            const materi = await res.json();

            emptyState.classList.add('hidden');
            form.classList.remove('hidden');

            form.action = `/guru/materi/${materi.id_materi}`;
            document.getElementById('edit-judul-materi').value = materi.judul_materi || '';
            document.getElementById('edit-isi-materi').value = materi.isi_materi || '';
            document.getElementById('edit-materi-tipe-hidden').value = materi.tipe_materi;

            // Reset containers
            const cVideo = document.getElementById('edit-container-video');
            const cDokumen = document.getElementById('edit-container-dokumen');
            const cKuis = document.getElementById('edit-container-kuis');
            cVideo.classList.add('hidden');
            cDokumen.classList.add('hidden');
            cKuis.classList.add('hidden');

            if (materi.tipe_materi === 'video') {
                cVideo.classList.remove('hidden');
                document.getElementById('edit-current-video-url').textContent = materi.url_video || '(Belum ada link)';
                document.getElementById('edit-new-video-url').value = materi.url_video || '';
            } else if (materi.tipe_materi === 'dokumen') {
                cDokumen.classList.remove('hidden');
                document.getElementById('edit-current-pdf-name').textContent = materi.file_pdf ? materi.file_pdf.split('/').pop() : '(Belum ada file)';
                const pdfLink = document.getElementById('edit-current-pdf-link');
                if (materi.file_pdf) {
                    pdfLink.href = `/storage/${materi.file_pdf}`;
                    pdfLink.classList.remove('hidden');
                } else {
                    pdfLink.classList.add('hidden');
                }
            } else if (materi.tipe_materi === 'kuis') {
                cKuis.classList.remove('hidden');
                const infoText = materi.quiz ? `Judul Kuis: "${materi.quiz.judul_quiz}"` : 'Kuis belum diinisialisasi.';
                document.getElementById('edit-current-quiz-info').textContent = infoText;
                if (materi.quiz) {
                    document.getElementById('edit-btn-bank-soal').href = `/guru/quiz/${materi.quiz.id_quiz}/bank`;
                }
            }
        } catch (e) {
            alert('Gagal memuat detail materi: ' + e.message);
        }
    }

    // Sanitization & Validation Helpers

</script>
