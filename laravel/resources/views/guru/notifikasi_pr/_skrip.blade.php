<script>
function openCreateModal() {
    document.getElementById('modal-create-pr').classList.remove('hidden');
    document.body.style.overflow = 'hidden';
    syncDateTimeAndPreview();
}

function closeCreateModal() {
    document.getElementById('modal-create-pr').classList.add('hidden');
    document.body.style.overflow = '';
    // Reset form
    document.getElementById('form-create-pr-modal').reset();
    updateLivePreview();
    toggleNotifSection(true);
    handleTargetChange('semua');
}

// Close modal on backdrop click
document.addEventListener('click', function(e) {
    const modal = document.getElementById('modal-create-pr');
    if (e.target === modal) {
        closeCreateModal();
    }
});

// Close modal on Escape key
document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') {
        const modal = document.getElementById('modal-create-pr');
        if (modal && !modal.classList.contains('hidden')) {
            closeCreateModal();
        }
        const hapusPrModal = document.getElementById('hapusPrModal');
        if (hapusPrModal && !hapusPrModal.classList.contains('hidden')) {
            closeDeletePrModal();
        }
    }
});

function openDeletePrModal(button) {
    const modal = document.getElementById('hapusPrModal');
    const form = document.getElementById('hapusPrForm');
    const namaEl = document.getElementById('hapusPrNama');
    const mapelWrap = document.getElementById('hapusPrMapelWrap');
    const mapelEl = document.getElementById('hapusPrMapel');
    const infoEl = document.getElementById('hapusPrInfo');
    const submitBtn = document.getElementById('hapusPrSubmit');
    if (!button || !modal || !form) return;

    form.action = button.dataset.action || '';
    namaEl.textContent = button.dataset.nama || 'ini';

    const mapel = button.dataset.mapel || '';
    if (mapel) {
        mapelEl.textContent = mapel;
        mapelWrap.classList.remove('hidden');
    } else {
        mapelEl.textContent = '';
        mapelWrap.classList.add('hidden');
    }

    const notifCount = parseInt(button.dataset.notifikasi || '0', 10);
    if (notifCount > 0) {
        infoEl.textContent = `Sebanyak ${notifCount} notifikasi siswa terkait juga akan ikut terhapus.`;
    } else {
        infoEl.textContent = 'Data yang dihapus tidak dapat dikembalikan.';
    }

    if (submitBtn) {
        submitBtn.disabled = false;
        submitBtn.innerHTML = '<span>Ya, Hapus</span>';
    }

    modal.classList.remove('hidden');
    modal.classList.add('flex');
}

function closeDeletePrModal() {
    const modal = document.getElementById('hapusPrModal');
    if (!modal) return;
    modal.classList.add('hidden');
    modal.classList.remove('flex');
}

document.getElementById('hapusPrForm') && document.getElementById('hapusPrForm').addEventListener('submit', function() {
    const submitBtn = document.getElementById('hapusPrSubmit');
    if (submitBtn) {
        submitBtn.disabled = true;
        submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin text-[11px]"></i><span>Menghapus...</span>';
    }
});

function showPesanModal(siswa, pr, pesan, waktu, status) {
    document.getElementById('detail-siswa').innerText = siswa;
    document.getElementById('detail-pr').innerText = pr;
    document.getElementById('detail-waktu').innerText = waktu;
    document.getElementById('detail-status').innerText = status;
    document.getElementById('detail-status').className = status.includes('Sudah') || /\d+\s*\/\s*\d+/.test(status) ? 'text-emerald-600 font-bold' : 'text-amber-600 font-bold';
    document.getElementById('detail-pesan-body').innerText = pesan;
    document.getElementById('modal-detail-pesan').classList.remove('hidden');
}

function showPesanGrup(idx) {
    const g = GRUP_SISWA[idx];
    if (!g) return;
    showPesanModal(g.label || '-', g.nama_pr || '-', g.pesan || '-', g.waktu_label || '-', g.dibaca + ' dari ' + g.total + ' dibaca');
}

const GRUP_SISWA = @json(($grupNotifikasi ?? collect())->values());
const CSRF_TOKEN_SISWA = '{{ csrf_token() }}';
let grupAktifIndex = null;

function escHtml(s) {
    return (s ?? '').toString().replace(/[&<>"']/g, function (c) {
        return ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'})[c];
    });
}

function openSiswaModal(idx) {
    grupAktifIndex = idx;
    const g = GRUP_SISWA[idx];
    if (!g) return;
    document.getElementById('siswa-modal-title').innerText = g.label || 'Daftar Siswa Penerima';
    document.getElementById('siswa-modal-subtitle').innerText = (g.pr ? g.pr.nama_pr + ' • ' : '') + g.total + ' penerima • ' + g.dibaca + ' sudah dibaca';
    document.getElementById('siswa-modal-search').value = '';
    renderSiswaList('');
    document.getElementById('modal-daftar-siswa').classList.remove('hidden');
}

function renderSiswaList(keyword) {
    const g = GRUP_SISWA[grupAktifIndex];
    const ul = document.getElementById('siswa-modal-list');
    if (!g) { ul.innerHTML = ''; return; }
    const kw = (keyword || '').toLowerCase();
    const filtered = (g.items || []).filter(function (s) {
        return !kw || (s.nama || '').toLowerCase().includes(kw) || (s.nisn || '').toLowerCase().includes(kw) || (s.kelas || '').toLowerCase().includes(kw);
    });
    if (!filtered.length) {
        ul.innerHTML = '<li class="py-8 text-center text-xs text-slate-400">Tidak ada siswa yang cocok.</li>';
        return;
    }
    ul.innerHTML = filtered.map(function (s) {
        const badge = s.status_baca
            ? '<span class="bg-emerald-50 text-emerald-700 font-bold text-[10px] px-2 py-0.5 rounded-full">Sudah dibaca</span>'
            : '<span class="bg-amber-50 text-amber-700 font-bold text-[10px] px-2 py-0.5 rounded-full">Belum dibaca</span>';
        return '<li class="flex items-center justify-between gap-3 py-2.5">'
            + '<div class="flex items-center gap-2.5 min-w-0">'
            + '<div class="w-8 h-8 rounded-lg bg-primary/10 text-primary flex items-center justify-center text-xs font-black shrink-0">' + escHtml((s.nama || '?').substring(0, 2).toUpperCase()) + '</div>'
            + '<div class="min-w-0"><div class="font-bold text-xs text-slate-900 truncate">' + escHtml(s.nama) + '</div>'
            + '<div class="text-[10px] text-slate-400">NISN: ' + escHtml(s.nisn) + ' • Kelas ' + escHtml(s.kelas) + ' • ' + escHtml(s.waktu) + '</div></div></div>'
            + '<div class="flex items-center gap-1.5 shrink-0">' + badge
            + '<form action="/guru/notifikasi-pr/notifikasi/' + s.id_notifikasi + '" method="POST" onsubmit="return confirm(\'Hapus riwayat notifikasi untuk ' + escHtml(s.nama).replace(/'/g, '') + '?\')">'
            + '<input type="hidden" name="_token" value="' + CSRF_TOKEN_SISWA + '">'
            + '<input type="hidden" name="_method" value="DELETE">'
            + '<button type="submit" class="p-1.5 bg-rose-50 hover:bg-rose-100 text-rose-600 rounded-lg transition" title="Hapus notifikasi ini"><i class="fas fa-trash-can text-xs"></i></button>'
            + '</form></div></li>';
    }).join('');
}

function filterSiswaModal() {
    renderSiswaList(document.getElementById('siswa-modal-search').value);
}

// ===== FORM MODAL FUNCTIONS =====
function toggleNotifSection(isChecked) {
    const body = document.getElementById('modal-notif-settings-body');
    if (body) body.style.display = isChecked ? 'block' : 'none';
    const btnText = document.getElementById('modal-btn-submit-text');
    if (btnText) btnText.innerText = isChecked ? 'Simpan Tugas PR & Kirimkan' : 'Simpan Tugas PR Saja';
}

function handleTargetChange(tipe) {
    const kelasContainer = document.getElementById('modal-target-kelas-container');
    const siswaContainer = document.getElementById('modal-target-siswa-container');
    if (kelasContainer) kelasContainer.classList.toggle('hidden', tipe !== 'kelas');
    if (siswaContainer) siswaContainer.classList.toggle('hidden', tipe !== 'siswa');

    ['semua', 'kelas', 'siswa'].forEach(function(t) {
        var lbl = document.getElementById('modal-lbl-target-' + t);
        if (lbl) {
            lbl.className = t === tipe
                ? 'border-2 border-primary/40 bg-sky-50/50 rounded-xl p-3 flex items-center gap-2.5 cursor-pointer'
                : 'border border-slate-200 rounded-xl p-3 flex items-center gap-2.5 cursor-pointer hover:bg-slate-50 transition';
        }
    });
}

function showTenggatWarning(message) {
    var alertBox = document.getElementById('modal-alert-tenggat-warning');
    var alertText = document.getElementById('modal-alert-tenggat-text');
    if (!alertBox || !alertText) return;
    if (message) {
        alertText.innerText = message;
        alertBox.classList.remove('hidden');
    } else {
        alertBox.classList.add('hidden');
        alertText.innerText = '';
    }
}

function validateDateTimeLive() {
    var tglVal = document.getElementById('modal-input_tanggal').value;
    var jamVal = document.getElementById('modal-select_jam').value || '07';
    var menitVal = document.getElementById('modal-select_menit').value || '00';

    if (!tglVal) {
        showTenggatWarning('');
        return true;
    }

    var dParts = tglVal.split('-');
    var pickedDate = new Date(parseInt(dParts[0], 10), parseInt(dParts[1], 10) - 1, parseInt(dParts[2], 10));
    if (pickedDate.getDay() === 0) {
        showTenggatWarning('Hari Minggu tidak bisa dipilih karena hari itu libur sekolah. Silakan pilih hari Senin–Sabtu.');
        return false;
    }

    if (jamVal === '14' && menitVal !== '00') {
        document.getElementById('modal-select_menit').value = '00';
        menitVal = '00';
    }

    var selectedDate = new Date(parseInt(dParts[0], 10), parseInt(dParts[1], 10) - 1, parseInt(dParts[2], 10), parseInt(jamVal, 10), parseInt(menitVal, 10), 0);
    var now = new Date();

    if (selectedDate <= now) {
        showTenggatWarning('Waktu yang dipilih sudah lewat, silakan atur batas waktu ke masa depan.');
        return false;
    }

    var timeNum = parseInt(jamVal + menitVal, 10);
    if (timeNum < 700 || timeNum > 1400) {
        showTenggatWarning('Jam pengumpulan harus antara pukul 07.00 - 14.00 WIB sesuai jam operasional sekolah.');
        return false;
    }

    showTenggatWarning('');
    return true;
}

function syncDateTimeAndPreview() {
    var tgl = document.getElementById('modal-input_tanggal').value;
    var jam = document.getElementById('modal-select_jam').value || '07';
    var menit = document.getElementById('modal-select_menit').value || '00';

    if (tgl) {
        document.getElementById('modal-tanggal_tenggat').value = tgl + ' ' + jam + ':' + menit + ':00';
    }

    validateDateTimeLive();
    updateLivePreview();
}

function validateBeforeSubmit() {
    var isValid = validateDateTimeLive();
    if (!isValid) {
        var warningBox = document.getElementById('modal-alert-tenggat-warning');
        if (warningBox) warningBox.scrollIntoView({ behavior: 'smooth', block: 'center' });
        return false;
    }
    return true;
}

function updateLivePreview() {
    var namaPr = document.getElementById('modal-nama_pr').value.trim() || 'Judul PR';
    var mapelSelect = document.getElementById('modal-id_mapel');
    var mapelText = mapelSelect && mapelSelect.options[mapelSelect.selectedIndex] ? mapelSelect.options[mapelSelect.selectedIndex].text.trim() : 'Mata Pelajaran';
    var tglVal = document.getElementById('modal-input_tanggal').value;
    var jamVal = document.getElementById('modal-select_jam').value || '07';
    var menitVal = document.getElementById('modal-select_menit').value || '00';

    var tenggatFormatted = 'Tenggat Waktu';
    if (tglVal) {
        var parts = tglVal.split('-');
        if (parts.length === 3) {
            var bulanList = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
            var blnIdx = parseInt(parts[1], 10) - 1;
            var blnNama = bulanList[blnIdx] || parts[1];
            tenggatFormatted = parts[2] + ' ' + blnNama + ' ' + parts[0] + ', ' + jamVal + ':' + menitVal + ' WIB';
        }
    }

    var defaultMsg = "Halo! Ada tugas baru nih — '" + namaPr + "' (" + mapelText + "). Batasnya sudah ditetapkan pada " + tenggatFormatted + ". Yuk segera disusul!";

    var pesanKustom = document.getElementById('modal-pesan_kustom');
    if (!pesanKustom.value || pesanKustom.dataset.autoGenerated === 'true') {
        pesanKustom.value = defaultMsg;
        pesanKustom.dataset.autoGenerated = 'true';
    }

    var previewTag = document.getElementById('modal-preview-tag-mapel');
    var previewText = document.getElementById('modal-preview-text-body');
    if (previewTag) previewTag.innerText = mapelText;
    if (previewText) previewText.innerText = pesanKustom.value || defaultMsg;
}

function resetDefaultPesan() {
    var pesanKustom = document.getElementById('modal-pesan_kustom');
    pesanKustom.dataset.autoGenerated = 'true';
    pesanKustom.value = '';
    updateLivePreview();
}

document.addEventListener('DOMContentLoaded', function() {
    syncDateTimeAndPreview();
});

document.getElementById('modal-pesan_kustom') && document.getElementById('modal-pesan_kustom').addEventListener('input', function() {
    this.dataset.autoGenerated = 'false';
    document.getElementById('modal-preview-text-body').innerText = this.value;
});
</script>
