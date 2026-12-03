<script>
    function sanitizeInputAlphanumeric(el, counterId) {
        if (!el) return;
        const cleaned = el.value.replace(/[^a-zA-Z0-9\s]/g, '');
        if (el.value !== cleaned) {
            el.value = cleaned;
        }
        if (counterId) {
            const counter = document.getElementById(counterId);
            if (counter) {
                counter.textContent = `${el.value.length}/100`;
                if (el.value.length >= 100) {
                    counter.className = 'font-bold text-rose-600';
                } else {
                    counter.className = 'font-bold text-slate-600';
                }
            }
        }
    }

    function validateVideoUrlInput(input, silent = false) {
        if (!input || !input.value.trim()) return true;
        let val = input.value.trim();

        // 1. Ekstrak otomatis jika pengguna menempelkan kode <iframe ...>
        const iframeMatch = val.match(/<iframe[^>]+src=["']([^"']+)["']/i);
        if (iframeMatch) {
            val = iframeMatch[1];
        }

        // 2. Ekstrak ID YouTube jika berupa embed/watch/youtu.be/shorts
        const ytMatch = val.match(/(?:youtube(?:-nocookie)?\.com\/(?:[^\/\n\s]+\/\S+\/|(?:v|e(?:mbed)?|shorts|live)\/|\S*?[?&]v=)|youtu\.be\/)([a-zA-Z0-9_-]{11})/i);
        if (ytMatch && ytMatch[1]) {
            input.value = 'https://www.youtube.com/watch?v=' + ytMatch[1];
            return true;
        }

        const lowerVal = val.toLowerCase();
        if (lowerVal.includes('drive.google.com') || lowerVal.includes('docs.google.com') || lowerVal.includes('google.com/file') || lowerVal.includes('google.com/drive') || lowerVal.includes('dropbox.com') || lowerVal.includes('onedrive.live.com')) {
            if (!silent) {
                alert('Tautan Google Drive / Cloud dilarang!\n\nUntuk materi video pembelajaran, hanya boleh menggunakan tautan YouTube resmi (youtube.com / youtu.be) atau file video langsung (.mp4). Tautan Google Drive tidak dapat diputar oleh siswa.');
                input.value = '';
                input.focus();
            }
            return false;
        }

        const isYt = lowerVal.includes('youtube.com') || lowerVal.includes('youtu.be');
        const isMp4 = lowerVal.endsWith('.mp4') || lowerVal.includes('.mp4?');
        if (!isYt && !isMp4) {
            if (!silent) {
                alert('URL Video tidak sah!\n\nHanya diperbolehkan tautan YouTube (youtube.com / youtu.be) atau file video langsung berformat .mp4.');
                input.focus();
            }
            return false;
        }
        return true;
    }

    function validateExcelFileOnly(input) {
        if (!input || !input.files || !input.files[0]) return true;
        const file = input.files[0];
        const name = file.name.toLowerCase();
        if (!name.endsWith('.xlsx') && !name.endsWith('.xls') && !name.endsWith('.csv')) {
            alert('Format file ditolak!\n\nBagian kuis HANYA menerima berkas spreadsheet Excel (.xlsx, .xls) atau CSV (.csv).\nFile "' + file.name + '" bukan berkas Excel/CSV yang diizinkan.');
            input.value = '';
            return false;
        }
        return true;
    }

    function validateFormNoSymbols(form, inputId, fieldName) {
        const input = document.getElementById(inputId);
        if (!input) return true;
        sanitizeInputAlphanumeric(input);
        const val = input.value.trim();
        if (val.length < 3) {
            alert(`${fieldName} minimal terdiri dari 3 karakter.`);
            input.focus();
            return false;
        }
        if (val.length > 100) {
            alert(`${fieldName} maksimal 100 karakter.`);
            input.focus();
            return false;
        }
        if (/[^a-zA-Z0-9\s]/.test(val)) {
            alert(`${fieldName} tidak boleh mengandung simbol atau karakter khusus.`);
            input.focus();
            return false;
        }
        return true;
    }

    function validateFormMateri(form, judulInputId) {
        if (!validateFormNoSymbols(form, judulInputId, 'Judul / Nama Materi')) {
            return false;
        }
        // If video is selected, validate video URL
        const isEdit = (form.id === 'form-edit-materi');
        let tipe = '';
        if (isEdit) {
            tipe = document.getElementById('edit-materi-tipe-hidden')?.value || '';
        } else {
            const checkedRadio = form.querySelector('input[name="tipe_materi"]:checked');
            tipe = checkedRadio ? checkedRadio.value : '';
        }

        if (tipe === 'video') {
            const vInput = isEdit ? document.getElementById('edit-new-video-url') : document.getElementById('tambah-url-video');
            if (!isEdit && (!vInput || !vInput.value.trim())) {
                alert('URL Video wajib diisi jika memilih tipe materi Video.');
                vInput?.focus();
                return false;
            }
            if (vInput && vInput.value.trim()) {
                if (!validateVideoUrlInput(vInput)) return false;
            }
        }

        if (tipe === 'dokumen' && !isEdit) {
            const pInput = document.getElementById('tambah-file-pdf');
            if (!pInput || !pInput.files || !pInput.files[0]) {
                alert('File dokumen PDF wajib diunggah jika memilih tipe Dokumen.');
                pInput?.focus();
                return false;
            }
            if (!pInput.files[0].name.toLowerCase().endsWith('.pdf')) {
                alert('Berkas dokumen wajib berformat PDF (.pdf).');
                pInput.value = '';
                pInput.focus();
                return false;
            }
        }

        if (tipe === 'kuis') {
            const checkedMetode = !isEdit ? form.querySelector('input[name="metode_kuis"]:checked') : null;
            const xInput = isEdit ? document.getElementById('edit-file-excel') : document.getElementById('tambah-file-excel');
            if (!isEdit && checkedMetode?.value === 'import' && (!xInput || !xInput.files || !xInput.files[0])) {
                alert('Pilih file Excel atau CSV untuk mengimpor soal.');
                xInput?.focus();
                return false;
            }
            if (xInput && xInput.files && xInput.files[0]) {
                if (!validateExcelFileOnly(xInput)) return false;
            }
        }

        return true;
    }

    // ESC key listener to close modal
    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape') closeModalAction();
    });

</script>
