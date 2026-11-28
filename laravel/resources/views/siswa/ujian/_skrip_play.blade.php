<script>
    const totalSoal = {{ count($soals) }};
    let currentSoalIndex = 0;
    const answeredMap = {};
    const flaggedMap = {};

    function updateView() {
        // Toggle question visibility
        document.querySelectorAll('.soal-slide').forEach((el, idx) => {
            el.classList.toggle('hidden', idx !== currentSoalIndex);
        });

        // Prev button state
        const btnPrev = document.getElementById('btn-prev');
        btnPrev.disabled = (currentSoalIndex === 0);
        btnPrev.classList.toggle('opacity-50', currentSoalIndex === 0);
        btnPrev.classList.toggle('cursor-not-allowed', currentSoalIndex === 0);

        // Next button text
        const textNext = document.getElementById('text-next');
        const btnNext = document.getElementById('btn-next');
        if (currentSoalIndex === totalSoal - 1) {
            textNext.textContent = 'Selesai & Kumpulkan';
            btnNext.className = 'px-5 sm:px-7 py-3 bg-emerald-600 hover:bg-emerald-700 text-white rounded-xl text-xs font-bold transition flex items-center gap-2 shadow-sm';
        } else {
            textNext.textContent = 'Selanjutnya';
            btnNext.className = 'px-5 sm:px-7 py-3 bg-primary hover:bg-primary-hover text-white rounded-xl text-xs font-bold transition flex items-center gap-2 shadow-sm';
        }

        // Ragu-ragu active state
        const isRagu = flaggedMap[currentSoalIndex] || false;
        const btnRagu = document.getElementById('btn-ragu');
        if (isRagu) {
            btnRagu.className = 'px-4 sm:px-6 py-3 bg-amber-500 text-white rounded-xl text-xs font-black transition flex items-center gap-2 shadow-xs';
        } else {
            btnRagu.className = 'px-4 sm:px-6 py-3 bg-amber-50 border border-amber-300 text-amber-800 hover:bg-amber-100 rounded-xl text-xs font-bold transition flex items-center gap-2';
        }

        updateGridButtons();
        updateCounters();
    }

    function selectOption(soalIdx, idSoal, optKey) {
        answeredMap[soalIdx] = optKey;

        // Reset styling for all choices in this question
        document.querySelectorAll('.opt-label-' + idSoal).forEach(el => {
            el.className = 'opt-label-' + idSoal + ' bg-white hover:bg-slate-50/80 rounded-2xl p-4 sm:p-5 border border-line shadow-2xs flex items-center justify-between cursor-pointer transition select-none group';
        });
        document.querySelectorAll('.opt-badge-' + idSoal).forEach(el => {
            el.className = 'opt-badge-' + idSoal + ' w-9 h-9 rounded-xl bg-slate-100 text-slate-700 font-black text-xs flex items-center justify-center transition shrink-0 group-hover:bg-primary/10 group-hover:text-primary';
        });
        document.querySelectorAll('.opt-check-' + idSoal).forEach(el => {
            el.className = 'opt-check-' + idSoal + ' w-6 h-6 rounded-full border-2 border-slate-300 flex items-center justify-center text-white transition text-xs shrink-0';
            const icon = el.querySelector('i');
            if (icon) icon.classList.add('hidden');
        });

        // Set active styling on selected option
        const label = document.getElementById('label-opt-' + idSoal + '-' + optKey);
        const badge = document.getElementById('badge-opt-' + idSoal + '-' + optKey);
        const check = document.getElementById('check-icon-' + idSoal + '-' + optKey);

        if (label) {
            label.className = 'opt-label-' + idSoal + ' bg-sky-50/60 rounded-2xl p-4 sm:p-5 border-2 border-primary shadow-sm flex items-center justify-between cursor-pointer transition select-none';
        }
        if (badge) {
            badge.className = 'opt-badge-' + idSoal + ' w-9 h-9 rounded-xl bg-primary text-white font-black text-xs flex items-center justify-center transition shrink-0 shadow-2xs';
        }
        if (check) {
            check.className = 'opt-check-' + idSoal + ' w-6 h-6 rounded-full bg-primary border-2 border-primary flex items-center justify-center text-white transition text-xs shrink-0';
            const icon = check.querySelector('i');
            if (icon) icon.classList.remove('hidden');
        }

        // Set status badge in question card
        const statusBadge = document.getElementById('status-badge-' + soalIdx);
        if (statusBadge) {
            if (flaggedMap[soalIdx]) {
                statusBadge.textContent = 'Ragu-ragu (' + optKey + ')';
                statusBadge.className = 'px-3 py-1 rounded-full text-[11px] font-black bg-amber-100 text-amber-800 border border-amber-300';
            } else {
                statusBadge.textContent = 'Terjawab (' + optKey + ')';
                statusBadge.className = 'px-3 py-1 rounded-full text-[11px] font-black bg-sky-100 text-primary border border-sky-300';
            }
        }

        // Update radio input value
        const radio = label ? label.querySelector('input[type="radio"]') : null;
        if (radio) {
            radio.checked = true;
        }

        updateGridButtons();
        updateCounters();
    }

    function toggleRaguRagu() {
        flaggedMap[currentSoalIndex] = !flaggedMap[currentSoalIndex];
        const statusBadge = document.getElementById('status-badge-' + currentSoalIndex);
        const ans = answeredMap[currentSoalIndex];

        if (statusBadge) {
            if (flaggedMap[currentSoalIndex]) {
                statusBadge.textContent = ans ? 'Ragu-ragu (' + ans + ')' : 'Ragu-ragu';
                statusBadge.className = 'px-3 py-1 rounded-full text-[11px] font-black bg-amber-100 text-amber-800 border border-amber-300';
            } else {
                if (ans) {
                    statusBadge.textContent = 'Terjawab (' + ans + ')';
                    statusBadge.className = 'px-3 py-1 rounded-full text-[11px] font-black bg-sky-100 text-primary border border-sky-300';
                } else {
                    statusBadge.textContent = 'Belum Dijawab';
                    statusBadge.className = 'px-3 py-1 rounded-full text-[11px] font-bold bg-slate-100 text-slate-600 border border-line';
                }
            }
        }

        updateView();
    }

    function navigateSoal(step) {
        const nextIdx = currentSoalIndex + step;
        if (nextIdx >= 0 && nextIdx < totalSoal) {
            currentSoalIndex = nextIdx;
            updateView();
            window.scrollTo({ top: 0, behavior: 'smooth' });
        } else if (nextIdx >= totalSoal) {
            confirmSubmitExam();
        }
    }

    function goToSoal(index) {
        if (index >= 0 && index < totalSoal) {
            currentSoalIndex = index;
            updateView();
            window.scrollTo({ top: 0, behavior: 'smooth' });
        }
    }

    function updateGridButtons() {
        for (let i = 0; i < totalSoal; i++) {
            const btn = document.getElementById('grid-btn-' + i);
            if (!btn) continue;

            const isCurrent = (i === currentSoalIndex);
            const isAnswered = !!answeredMap[i];
            const isFlagged = !!flaggedMap[i];

            let classes = 'py-3 rounded-xl text-xs font-black transition border ';

            if (isCurrent) {
                classes += 'ring-2 ring-sky-400 ring-offset-1 ';
            }

            if (isFlagged) {
                classes += 'bg-amber-400 text-slate-900 border-amber-500 shadow-2xs';
            } else if (isAnswered) {
                classes += 'bg-primary text-white border-primary shadow-2xs';
            } else {
                classes += 'bg-slate-100 text-slate-700 border-line hover:bg-slate-200';
            }

            btn.className = classes;
        }
    }

    function updateCounters() {
        const totalAnswered = Object.keys(answeredMap).length;
        let totalRagu = 0;
        for (let k in flaggedMap) {
            if (flaggedMap[k]) totalRagu++;
        }
        const totalBelum = totalSoal - totalAnswered;

        document.getElementById('counter-terjawab').textContent = totalAnswered + ' / ' + totalSoal;
        document.getElementById('counter-ragu').textContent = totalRagu + ' Soal';
        document.getElementById('counter-belum').textContent = totalBelum + ' Soal';
    }

    function confirmSubmitExam() {
        const totalAnswered = Object.keys(answeredMap).length;
        let totalRagu = 0;
        for (let k in flaggedMap) {
            if (flaggedMap[k]) totalRagu++;
        }
        const totalBelum = totalSoal - totalAnswered;

        document.getElementById('modal-sum-terjawab').textContent = totalAnswered + ' Soal';
        document.getElementById('modal-sum-ragu').textContent = totalRagu + ' Soal';
        document.getElementById('modal-sum-belum').textContent = totalBelum + ' Soal';

        document.getElementById('modal-confirm-submit').classList.remove('hidden');
    }

    function closeConfirmModal() {
        document.getElementById('modal-confirm-submit').classList.add('hidden');
    }

    function executeFinalSubmit() {
        const timeSpentMs = Math.max(0, (durasiMenit * 60 * 1000) - (endTime - new Date().getTime()));
        const minutesSpent = Math.max(1, Math.round(timeSpentMs / 60000));
        const inputWaktu = document.getElementById('input-waktu-menit');
        if (inputWaktu) inputWaktu.value = minutesSpent;
        document.getElementById('form-quiz').submit();
    }

    // ================= REALTIME TIMER COUNTDOWN =================
    const durasiMenit = {{ $durasiMenit }};
    const storageKey = 'binaro_exam_timer_{{ $quiz->id_quiz }}_{{ session("user_id") }}';

    let endTime = localStorage.getItem(storageKey);
    if (!endTime) {
        endTime = new Date().getTime() + (durasiMenit * 60 * 1000);
        localStorage.setItem(storageKey, endTime);
    } else {
        endTime = parseInt(endTime, 10);
    }

    function startTimer() {
        const timerDisplay = document.getElementById('timer-display');

        const interval = setInterval(function () {
            const now = new Date().getTime();
            const distance = endTime - now;

            if (distance <= 0) {
                clearInterval(interval);
                localStorage.removeItem(storageKey);
                timerDisplay.textContent = '00:00:00';
                alert('Waktu ujian telah berakhir! Lembar jawaban Anda akan dikumpulkan otomatis.');
                executeFinalSubmit();
                return;
            }

            const hours = Math.floor((distance % (1000 * 60 * 60 * 24)) / (1000 * 60 * 60));
            const minutes = Math.floor((distance % (1000 * 60 * 60)) / (1000 * 60));
            const seconds = Math.floor((distance % (1000 * 60)) / 1000);

            const hh = String(hours).padStart(2, '0');
            const mm = String(minutes).padStart(2, '0');
            const ss = String(seconds).padStart(2, '0');

            timerDisplay.textContent = `${hh}:${mm}:${ss}`;

            // Warn if less than 5 minutes
            if (distance < 5 * 60 * 1000) {
                timerDisplay.parentElement.classList.add('animate-pulse');
                timerDisplay.classList.add('text-amber-300');
            }
        }, 1000);
    }

    document.addEventListener('DOMContentLoaded', function () {
        updateView();
        startTimer();
    });
</script>
