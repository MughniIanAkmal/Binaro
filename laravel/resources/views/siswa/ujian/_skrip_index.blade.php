<script>
    function switchUjianTab(tab) {
        const cTersedia = document.getElementById('content-tersedia');
        const cSelesai = document.getElementById('content-selesai');
        const btnTersedia = document.getElementById('tab-btn-tersedia');
        const btnSelesai = document.getElementById('tab-btn-selesai');

        if (tab === 'tersedia') {
            cTersedia.classList.remove('hidden');
            cSelesai.classList.add('hidden');
            btnTersedia.className = 'flex-1 sm:flex-initial px-5 py-2.5 rounded-xl bg-primary text-white shadow-xs text-xs font-black flex items-center justify-center gap-2.5 transition';
            btnSelesai.className = 'flex-1 sm:flex-initial px-5 py-2.5 rounded-xl bg-slate-100 text-slate-600 hover:text-slate-900 hover:bg-slate-200/70 text-xs font-bold flex items-center justify-center gap-2.5 transition';
        } else {
            cTersedia.classList.add('hidden');
            cSelesai.classList.remove('hidden');
            btnSelesai.className = 'flex-1 sm:flex-initial px-5 py-2.5 rounded-xl bg-primary text-white shadow-xs text-xs font-black flex items-center justify-center gap-2.5 transition';
            btnTersedia.className = 'flex-1 sm:flex-initial px-5 py-2.5 rounded-xl bg-slate-100 text-slate-600 hover:text-slate-900 hover:bg-slate-200/70 text-xs font-bold flex items-center justify-center gap-2.5 transition';
        }
    }

    let activeModalPlayUrl = '';
    let activeModalCounts = { mudah: 0, sedang: 0, sulit: 0 };

    function setModalCardState(level, count) {
        const card = document.getElementById('card-kes-' + level);
        const radio = document.querySelector(`input[name="modal_kesulitan"][value="${level}"]`);
        if (!card || !radio) return;
        if ((count || 0) === 0) {
            radio.disabled = true;
            card.classList.add('opacity-50');
            card.title = 'Level ini tidak memiliki soal';
        } else {
            radio.disabled = false;
            card.classList.remove('opacity-50');
            card.title = '';
        }
    }

    function openPetunjukModal(data) {
        activeModalPlayUrl = data.playUrl;
        document.getElementById('modal-ujian-judul').textContent = data.judul;
        document.getElementById('modal-ujian-mapel').textContent = data.mapel;
        document.getElementById('modal-ujian-guru').textContent = 'Guru: ' + data.guru;
        document.getElementById('modal-ujian-durasi').textContent = data.durasi + ' Menit';
        document.getElementById('modal-ujian-jumlah').textContent = data.totalSoal + ' Soal';
        document.getElementById('modal-ujian-level').textContent = data.level;

        document.getElementById('label-count-mudah').textContent = (data.mudahs || 0) + ' Soal' + ((data.mudahs || 0) === 0 ? ' • Kosong' : '');
        document.getElementById('label-count-sedang').textContent = (data.sedangs || 0) + ' Soal' + ((data.sedangs || 0) === 0 ? ' • Kosong' : '');
        document.getElementById('label-count-sulit').textContent = (data.sulits || 0) + ' Soal' + ((data.sulits || 0) === 0 ? ' • Kosong' : '');

        activeModalCounts = { mudah: data.mudahs || 0, sedang: data.sedangs || 0, sulit: data.sulits || 0 };
        setModalCardState('mudah', activeModalCounts.mudah);
        setModalCardState('sedang', activeModalCounts.sedang);
        setModalCardState('sulit', activeModalCounts.sulit);

        // Tentukan default kesulitan yang aktif (hanya dari level yang ada soalnya)
        let defaultKes = 'sedang';
        if ((activeModalCounts.sedang || 0) === 0) {
            if ((activeModalCounts.mudah || 0) > 0) defaultKes = 'mudah';
            else if ((activeModalCounts.sulit || 0) > 0) defaultKes = 'sulit';
        }

        const radio = document.querySelector(`input[name="modal_kesulitan"][value="${defaultKes}"]`);
        if (radio && !radio.disabled) radio.checked = true;
        updateModalKesulitan(defaultKes);

        document.getElementById('modal-petunjuk-ujian').classList.remove('hidden');
    }

    function updateModalKesulitan(val) {
        // Tolak level kosong: kembalikan ke level yang tersedia.
        if ((activeModalCounts[val] || 0) === 0) {
            const fallback = ['sedang', 'mudah', 'sulit'].find(lvl => (activeModalCounts[lvl] || 0) > 0);
            if (fallback && fallback !== val) {
                const radio = document.querySelector(`input[name="modal_kesulitan"][value="${fallback}"]`);
                if (radio) radio.checked = true;
                updateModalKesulitan(fallback);
            }
            return;
        }
        document.querySelectorAll('.kes-modal-card').forEach(el => {
            el.classList.remove('border-2', 'border-primary', 'border-emerald-500', 'border-amber-500', 'border-rose-500', 'bg-sky-50/50');
            el.classList.add('border-line', 'bg-white');
        });

        const activeCard = document.getElementById('card-kes-' + val);
        if (activeCard) {
            activeCard.classList.remove('border-line', 'bg-white');
            activeCard.classList.add('border-2', 'border-primary', 'bg-sky-50/50');
        }

        const btn = document.getElementById('modal-ujian-btn-mulai');
        if (btn && activeModalPlayUrl) {
            btn.href = activeModalPlayUrl + '?kesulitan=' + val;
        }
    }

    function closePetunjukModal() {
        document.getElementById('modal-petunjuk-ujian').classList.add('hidden');
    }

    // Close on background click
    document.getElementById('modal-petunjuk-ujian')?.addEventListener('click', function(e) {
        if (e.target === this) {
            closePetunjukModal();
        }
    });

    function filterUjianCards() {
        const query = document.getElementById('search-ujian-input').value.toLowerCase();
        document.querySelectorAll('.ujian-card').forEach(card => {
            const title = card.getAttribute('data-title') || '';
            const mapel = card.getAttribute('data-mapel') || '';
            if (title.includes(query) || mapel.includes(query)) {
                card.style.display = '';
            } else {
                card.style.display = 'none';
            }
        });
    }
</script>
