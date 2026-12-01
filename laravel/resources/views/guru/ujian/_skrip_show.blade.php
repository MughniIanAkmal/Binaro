<script>
const totalBobotUjian = {{ (int) $totalBobot }};
let editingSoalBobotLama = 0;

function switchTab(tabId) {
    document.getElementById('tab-soal').classList.add('hidden');
    document.getElementById('tab-peserta').classList.add('hidden');
    document.getElementById('btn-tab-soal').className = 'py-2.5 px-3 text-xs font-bold border-b-2 border-transparent text-slate-500 hover:text-slate-800 transition flex items-center gap-1.5';
    document.getElementById('btn-tab-peserta').className = 'py-2.5 px-3 text-xs font-bold border-b-2 border-transparent text-slate-500 hover:text-slate-800 transition flex items-center gap-1.5';

    document.getElementById(tabId).classList.remove('hidden');
    if (tabId === 'tab-soal') {
        document.getElementById('btn-tab-soal').className = 'py-2.5 px-3 text-xs font-bold border-b-2 border-primary text-primary transition flex items-center gap-1.5';
    } else {
        document.getElementById('btn-tab-peserta').className = 'py-2.5 px-3 text-xs font-bold border-b-2 border-primary text-primary transition flex items-center gap-1.5';
    }
}

function openModal(id) {
    document.getElementById(id).classList.remove('hidden');
    if (id === 'modal-tambah-soal') {
        const input = document.getElementById('add-bobot-nilai');
        if (input) handleModalAddBobot(input);
    }
}

function closeModal(id) {
    document.getElementById(id).classList.add('hidden');
}

function handleModalAddBobot(input) {
    try {
        let val = parseFloat(input.value) || 0;
        if (val < 0) { input.value = 0; val = 0; }
        if (val > 100) { input.value = 100; val = 100; }
        const newTotal = totalBobotUjian + val;
        const alertBox = document.getElementById('add-modal-bobot-alert');
        const alertText = document.getElementById('add-modal-alert-text');
        if (newTotal > 100) {
            const kelebihan = newTotal - 100;
            throw new Error(`Total bobot ujian akan menjadi ${newTotal} poin (melebihi limit maksimal 100 poin sebesar ${kelebihan} poin).`);
        } else {
            if (alertBox) alertBox.classList.add('hidden');
        }
    } catch (err) {
        const alertBox = document.getElementById('add-modal-bobot-alert');
        const alertText = document.getElementById('add-modal-alert-text');
        if (alertBox && alertText) {
            alertText.textContent = err.message;
            alertBox.classList.remove('hidden');
        }
    }
}

function handleModalEditBobot(input) {
    try {
        let val = parseFloat(input.value) || 0;
        if (val < 0) { input.value = 0; val = 0; }
        if (val > 100) { input.value = 100; val = 100; }
        const otherTotal = Math.max(0, totalBobotUjian - editingSoalBobotLama);
        const newTotal = otherTotal + val;

        const totalCalc = document.getElementById('edit-modal-total-calc');
        const statusBadge = document.getElementById('edit-modal-status-badge');
        const alertBox = document.getElementById('edit-modal-bobot-alert');
        const alertText = document.getElementById('edit-modal-alert-text');

        if (totalCalc) totalCalc.textContent = newTotal;

        if (newTotal > 100) {
            const kelebihan = newTotal - 100;
            if (statusBadge) {
                statusBadge.className = 'px-2 py-0.5 rounded-full text-[10px] font-bold bg-rose-100 text-rose-800 border border-rose-200';
                statusBadge.textContent = 'Melebihi Limit';
            }
            throw new Error(`Total bobot soal akan menjadi ${newTotal} poin (melebihi batas maksimal 100 poin sebesar ${kelebihan} poin).`);
        } else if (newTotal === 100) {
            if (statusBadge) {
                statusBadge.className = 'px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-100 text-emerald-800 border border-emerald-200';
                statusBadge.textContent = 'Limit 100 Poin Tercapai';
            }
            if (alertBox) alertBox.classList.add('hidden');
        } else {
            if (statusBadge) {
                statusBadge.className = 'px-2 py-0.5 rounded-full text-[10px] font-bold bg-slate-200 text-slate-700';
                statusBadge.textContent = `Sisa ${100 - newTotal} Poin`;
            }
            if (alertBox) alertBox.classList.add('hidden');
        }
    } catch (err) {
        const alertBox = document.getElementById('edit-modal-bobot-alert');
        const alertText = document.getElementById('edit-modal-alert-text');
        if (alertBox && alertText) {
            alertText.textContent = err.message;
            alertBox.classList.remove('hidden');
        }
    }
}

function editSoal(soal) {
    const form = document.getElementById('form-edit-soal');
    form.action = `{{ url('guru/ujian/' . $quiz->id_quiz . '/soal') }}/${soal.id_soal}`;

    editingSoalBobotLama = parseInt(soal.bobot_nilai) || 10;
    const bobotInput = document.getElementById('edit-bobot-nilai');
    bobotInput.value = editingSoalBobotLama;

    const kes = (soal.tingkat_kesulitan || 'sedang').toLowerCase();
    document.getElementById('edit-tingkat-kesulitan').value = (kes === 'susah' ? 'sulit' : kes);
    document.getElementById('edit-pertanyaan').value = soal.pertanyaan || '';
    document.getElementById('edit-tipe-soal').value = soal.tipe_soal || 'pilihan_ganda';
    document.getElementById('edit-opsi-a').value = soal.opsi_a || '';
    document.getElementById('edit-opsi-b').value = soal.opsi_b || '';
    document.getElementById('edit-opsi-c').value = soal.opsi_c || '';
    document.getElementById('edit-opsi-d').value = soal.opsi_d || '';

    const kunci = (soal.kunci_jawaban || 'A').toUpperCase();
    const radioKunci = document.getElementById(`edit-kunci-${kunci}`);
    if (radioKunci) radioKunci.checked = true;
    toggleTipeSoal(document.getElementById('edit-tipe-soal'));

    // Handle gambar lama
    const containerGambarLama = document.getElementById('container-gambar-lama');
    const imgGambarLama = document.getElementById('img-gambar-lama');
    if (soal.gambar) {
        containerGambarLama.classList.remove('hidden');
        imgGambarLama.src = `{{ asset('storage') }}/${soal.gambar}`;
    } else {
        containerGambarLama.classList.add('hidden');
        imgGambarLama.src = '';
    }

    function toggleTipeSoal(select) {
        const form = select.closest('form');
        const options = form.querySelector('.question-options-container');
        const isEssay = select.value === 'essay';
        options.classList.toggle('hidden', isEssay);
        options.querySelectorAll('input').forEach(input => {
            input.disabled = isEssay;
            input.required = !isEssay && input.type === 'text';
        });
    }

    handleModalEditBobot(bobotInput);
    openModal('modal-edit-soal');
}

function previewImage(input, previewId) {
    const previewContainer = document.getElementById(previewId);
    if (input.files && input.files[0]) {
        const reader = new FileReader();
        reader.onload = function(e) {
            const img = previewContainer.querySelector('img');
            img.src = e.target.result;
            previewContainer.classList.remove('hidden');
        };
        reader.readAsDataURL(input.files[0]);
    } else {
        previewContainer.classList.add('hidden');
    }
}

document.addEventListener('DOMContentLoaded', function() {
    const formTambah = document.getElementById('form-tambah-soal');
    if (formTambah) {
        formTambah.addEventListener('submit', function(e) {
            try {
                const input = document.getElementById('add-bobot-nilai');
                const val = parseFloat(input ? input.value : 0) || 0;
                if (totalBobotUjian + val > 100) {
                    throw new Error(`Total bobot ujian (${totalBobotUjian + val} poin) melebihi batas maksimal 100 poin! Harap sesuaikan bobot soal.`);
                }
            } catch (err) {
                e.preventDefault();
                alert(err.message);
                return false;
            }
        });
    }

    const formEdit = document.getElementById('form-edit-soal');
    if (formEdit) {
        formEdit.addEventListener('submit', function(e) {
            try {
                const input = document.getElementById('edit-bobot-nilai');
                const val = parseFloat(input ? input.value : 0) || 0;
                const otherTotal = Math.max(0, totalBobotUjian - editingSoalBobotLama);
                if (otherTotal + val > 100) {
                    throw new Error(`Total bobot ujian (${otherTotal + val} poin) melebihi batas maksimal 100 poin! Harap sesuaikan bobot soal.`);
                }
            } catch (err) {
                e.preventDefault();
                alert(err.message);
                return false;
            }
        });
    }
});
</script>
