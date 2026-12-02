<script>
    const ENDPOINT_SCAN = @json(route('guru.absen.scan'));
    const ENDPOINT_STATUS = @json(route('guru.absen.update_status'));
    const ENDPOINT_KUNCI = @json(route('guru.absen.kunci'));
    const ENDPOINT_REKAP_BULANAN = @json(route('guru.absen.rekap_bulanan'));
    const TANGGAL_ABSEN = @json($selectedDate);
    const STORAGE_BASE_URL = @json(asset('storage'));
    const CSRF_TOKEN = document.querySelector('meta[name="csrf-token"]').content;
    // State siswa kelas ini — semua aksi memperbarui UI langsung dari state tanpa reload
    const STATE_SISWA = @json($daftarKehadiran);
    const REKAP_BULANAN_KELAS_ID = {{ (int) ($kelasId ?? 0) }};
    let rekapBulananTahun = {{ (int) $tahun }};
    let rekapBulananMemuat = false;

    let sibuk = false;
    let scanner = null;
    let isMirror = false; // Default non-mirror setiap halaman scan dibuka; tidak disimpan antar sesi
    const KONFIG_KAMERA = { fps: 15, qrbox: { width: 220, height: 220 }, aspectRatio: 1.33, disableFlip: true };

    // Web Audio API: Sound Beep when scanned
    function playBeep() {
        try {
            const AudioContext = window.AudioContext || window.webkitAudioContext;
            if (!AudioContext) return;
            const audioCtx = new AudioContext();
            const osc = audioCtx.createOscillator();
            const gain = audioCtx.createGain();
            osc.type = 'sine';
            osc.frequency.setValueAtTime(880, audioCtx.currentTime); // 880Hz (A5)
            gain.gain.setValueAtTime(0.2, audioCtx.currentTime);
            gain.gain.exponentialRampToValueAtTime(0.01, audioCtx.currentTime + 0.15);
            osc.connect(gain);
            gain.connect(audioCtx.destination);
            osc.start();
            osc.stop(audioCtx.currentTime + 0.15);
        } catch (e) {
            console.log('AudioContext not allowed yet:', e);
        }
    }

    // Modal Handlers
    function openModalBulanPenuh() { document.getElementById('modalBulanPenuh').classList.remove('hidden'); }
    function closeModalBulanPenuh() { document.getElementById('modalBulanPenuh').classList.add('hidden'); }

    // Ganti bulan rekap bulanan via fetch — tanpa reload halaman
    async function gantiBulanRekap(bulan) {
        if (rekapBulananMemuat) return;
        rekapBulananMemuat = true;
        const select = document.getElementById('rekapBulanPilih');
        select.disabled = true;
        const tbody = document.getElementById('rekapBulananTbody');
        tbody.innerHTML = '<tr><td colspan="6" class="p-6 text-center text-slate-400 italic">Memuat rekap...</td></tr>';
        setText('rekapFooter', 'Memuat data rekap...');

        try {
            const params = new URLSearchParams({
                bulan: bulan,
                tahun: rekapBulananTahun,
                id_kelas: REKAP_BULANAN_KELAS_ID,
            });
            const res = await fetch(ENDPOINT_REKAP_BULANAN + '?' + params.toString(), {
                headers: { 'Accept': 'application/json' },
            });
            const data = await res.json();
            if (data.status !== 'ok') throw new Error(data.message || 'Gagal memuat rekap');
            renderIsiRekapBulan(data);
        } catch (e) {
            tbody.innerHTML = '<tr><td colspan="6" class="p-6 text-center text-rose-500 italic">Gagal memuat rekap bulan ini. Coba lagi.</td></tr>';
            setText('rekapFooter', 'Gagal memuat data rekap.');
        } finally {
            rekapBulananMemuat = false;
            select.disabled = false;
        }
    }

    function renderIsiRekapBulan(data) {
        setText('rekapHari', data.hari_tercatat + ' Hari');
        setText('rekapHadir', data.rekap.reduce((t, s) => t + s.hadir, 0));
        setText('rekapIzinSakit', data.rekap.reduce((t, s) => t + s.izin + s.sakit, 0));
        setText('rekapAlpa', data.rekap.reduce((t, s) => t + s.alpa, 0));
        setText('rekapFooter', `Data nyata presensi ${data.bulan_nama} — ${data.hari_tercatat} hari sekolah tercatat.`);

        if (!data.rekap.length) {
            document.getElementById('rekapBulananTbody').innerHTML =
                '<tr><td colspan="6" class="p-6 text-center text-slate-400 italic">Belum ada data presensi untuk bulan ini.</td></tr>';
            return;
        }
        document.getElementById('rekapBulananTbody').innerHTML = data.rekap.map(s =>
            `<tr class="hover:bg-slate-50/70">
                <td class="p-2.5 font-bold text-slate-900">${escapeJs(s.nama)}</td>
                <td class="p-2.5 text-center text-emerald-700 font-bold">${s.hadir}</td>
                <td class="p-2.5 text-center text-sky-700 font-semibold">${s.izin}</td>
                <td class="p-2.5 text-center text-amber-700 font-semibold">${s.sakit}</td>
                <td class="p-2.5 text-center text-rose-600 font-semibold">${s.alpa}</td>
                <td class="p-2.5 text-center font-bold ${s.persen >= 75 ? 'text-emerald-700' : (s.persen >= 50 ? 'text-amber-600' : 'text-rose-600')}">${s.persen}%</td>
            </tr>`
        ).join('');
    }

    // Ubah Status Siswa Modal (Upload Surat Izin / Sakit)
    const EKSTENSI_SURAT_IZIN = ['jpg', 'jpeg', 'png', 'gif', 'webp', 'pdf', 'doc', 'docx'];
    const UKURAN_MAKS_SURAT = 5 * 1024 * 1024;
    let editHasExistingSurat = false;

    function bukaModalEditSiswa(idSiswa, defaultStatus = null) {
        const item = STATE_SISWA.find(s => s.id_siswa === Number(idSiswa));
        if (!item) return;

        document.getElementById('editIdSiswa').value = item.id_siswa;
        document.getElementById('editNamaSiswa').textContent = item.nama;

        const targetStatus = defaultStatus || (item.status === 'Belum Absen' || item.status === 'Hadir' ? 'Izin' : item.status);
        document.getElementById('editPilihStatus').value = targetStatus;

        const fileInput = document.getElementById('editBerkasSurat');
        fileInput.value = '';
        document.getElementById('editBerkasSuratNama').textContent = 'No file chosen';
        document.getElementById('editSuratDipilih').classList.add('hidden');
        tampilkanErrorSurat('');

        editHasExistingSurat = Boolean(item.berkas_surat);
        const boxSaatIni = document.getElementById('editSuratSaatIni');
        if (editHasExistingSurat) {
            const link = document.getElementById('editSuratSaatIniLink');
            const namaFile = String(item.berkas_surat).split('/').pop();
            link.href = STORAGE_BASE_URL + '/' + item.berkas_surat;
            link.textContent = namaFile;
            boxSaatIni.classList.remove('hidden');
        } else {
            boxSaatIni.classList.add('hidden');
        }

        sinkronKeteranganModal();
        document.getElementById('modalEditSiswa').classList.remove('hidden');
    }

    function closeModalEditSiswa() {
        document.getElementById('modalEditSiswa').classList.add('hidden');
    }

    function tampilkanErrorSurat(pesan) {
        const el = document.getElementById('editSuratError');
        if (!el) return;
        if (!pesan) {
            el.textContent = '';
            el.classList.add('hidden');
        } else {
            el.textContent = pesan;
            el.classList.remove('hidden');
        }
    }

    function validasiFileSurat(file) {
        if (!file) return null;
        const ext = (file.name.split('.').pop() || '').toLowerCase();
        if (!EKSTENSI_SURAT_IZIN.includes(ext)) {
            return 'Format file tidak didukung. Gunakan gambar (JPG, PNG, WEBP), PDF, atau DOCX.';
        }
        if (file.size > UKURAN_MAKS_SURAT) {
            return 'Ukuran file maksimal 5MB.';
        }
        return null;
    }

    function previewNamaSurat() {
        const file = document.getElementById('editBerkasSurat').files[0];
        const infoEl = document.getElementById('editSuratDipilih');
        const nameEl = document.getElementById('editSuratDipilihNama');
        tampilkanErrorSurat('');

        if (!file) {
            document.getElementById('editBerkasSuratNama').textContent = 'No file chosen';
            infoEl.classList.add('hidden');
            return;
        }

        const err = validasiFileSurat(file);
        if (err) {
            infoEl.classList.add('hidden');
            tampilkanErrorSurat(err);
            return;
        }

        const kb = Math.max(1, Math.round(file.size / 1024));
        const sizeLabel = kb >= 1024 ? (kb / 1024).toFixed(1) + ' MB' : kb + ' KB';
        document.getElementById('editBerkasSuratNama').textContent = file.name;
        nameEl.textContent = `${file.name} (${sizeLabel})`;
        infoEl.classList.remove('hidden');
    }

    function sinkronKeteranganModal() {
        const st = document.getElementById('editPilihStatus').value;
        const wrapper = document.getElementById('editSuratWrapper');
        tampilkanErrorSurat('');

        if (st === 'Alpa') {
            wrapper.classList.add('hidden');
            return;
        }

        wrapper.classList.remove('hidden');
        document.getElementById('editSuratLabel').textContent = 'Upload Surat ' + st;
        document.getElementById('editSuratWajib').classList.toggle('hidden', editHasExistingSurat);
        document.getElementById('editSuratHint').textContent = editHasExistingSurat
            ? `Surat sudah terlampir. Pilih file baru (gambar, PDF, atau DOCX, maks. 5MB) jika ingin menggantinya.`
            : `Wajib mengunggah surat ${st.toLowerCase()}. Format: Gambar (JPG, PNG, WEBP), PDF, atau DOCX (Maks. 5MB).`;
    }

    async function simpanPerubahanStatus() {
        const idSiswa = document.getElementById('editIdSiswa').value;
        const status = document.getElementById('editPilihStatus').value;
        const fileInput = document.getElementById('editBerkasSurat');
        const file = fileInput.files[0];

        if (status === 'Izin' || status === 'Sakit') {
            if (!file && !editHasExistingSurat) {
                tampilkanErrorSurat(`Silakan pilih file surat ${status.toLowerCase()} (gambar, PDF, atau DOCX) terlebih dahulu.`);
                fileInput.focus();
                return;
            }
            const err = validasiFileSurat(file);
            if (err) {
                tampilkanErrorSurat(err);
                fileInput.focus();
                return;
            }
        }

        const fd = new FormData();
        fd.append('id_siswa', idSiswa);
        fd.append('status', status);
        fd.append('tanggal', TANGGAL_ABSEN);
        if (file && (status === 'Izin' || status === 'Sakit')) {
            fd.append('berkas_surat', file);
        }

        const btn = document.getElementById('btnSimpanEditSiswa');
        const labelAsli = btn.textContent;
        btn.disabled = true;
        btn.textContent = 'Menyimpan...';

        try {
            const res = await fetch(ENDPOINT_STATUS, {
                method: 'POST',
                headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': CSRF_TOKEN },
                body: fd
            });
            const data = await res.json();
            if (data.status === 'ok') {
                closeModalEditSiswa();
                // Update UI langsung — tanpa reload halaman
                terapkanAbsenKeState(idSiswa, {
                    status: data.siswa.status,
                    jam: data.siswa.jam,
                    keterangan: data.siswa.keterangan,
                    berkas_surat: data.siswa.berkas_surat,
                    metode: data.siswa.metode,
                });
            } else {
                const msg = data.message || (data.errors ? Object.values(data.errors).flat()[0] : null) || 'Gagal memperbarui status';
                if (status === 'Izin' || status === 'Sakit') {
                    tampilkanErrorSurat(msg);
                } else {
                    alert(msg);
                }
            }
        } catch (e) {
            alert('Gagal memperbarui status');
        } finally {
            btn.disabled = false;
            btn.textContent = labelAsli;
        }
    }

    // Quick Actions
    async function alpaCepat(id, nama) {
        if (!confirm(`Tetapkan ${nama} sebagai Alpa (tidak hadir)?`)) return;
        try {
            const res = await fetch(ENDPOINT_STATUS, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': CSRF_TOKEN },
                body: JSON.stringify({ id_siswa: id, status: 'Alpa', tanggal: TANGGAL_ABSEN, keterangan: 'Alpa tanpa keterangan' })
            });
            const data = await res.json();
            if (data.status === 'ok') {
                playBeep();
                terapkanAbsenKeState(id, {
                    status: data.siswa.status,
                    jam: data.siswa.jam,
                    keterangan: data.siswa.keterangan,
                    berkas_surat: data.siswa.berkas_surat ?? null,
                    metode: data.siswa.metode,
                });
            }
        } catch(e) {}
    }

    function lihatSuratSiswa(idSiswa) {
        const item = STATE_SISWA.find(s => s.id_siswa === Number(idSiswa));
        if (!item) return;

        document.getElementById('lihatSuratJudul').textContent = `Surat ${item.status} Siswa`;
        document.getElementById('lihatSuratSiswa').textContent = `${item.nama} (${item.nisn || '-'})`;

        const konten = document.getElementById('lihatSuratKonten');
        const unduhBtn = document.getElementById('lihatSuratUnduhBtn');

        if (item.berkas_surat) {
            const url = STORAGE_BASE_URL + '/' + item.berkas_surat;
            const namaFile = String(item.berkas_surat).split('/').pop();
            const ext = (namaFile.split('.').pop() || '').toLowerCase();

            unduhBtn.href = url;
            unduhBtn.classList.remove('hidden');

            if (['jpg', 'jpeg', 'png', 'gif', 'webp'].includes(ext)) {
                konten.innerHTML = `
                    <div class="rounded-xl border border-slate-200 bg-slate-50 p-2 text-center">
                        <img src="${escapeJs(url)}" alt="Surat ${escapeJs(item.status)}" class="max-h-80 mx-auto rounded-lg object-contain">
                    </div>
                    <p class="text-[11px] text-slate-500">Lampiran: <span class="font-semibold text-slate-700">${escapeJs(namaFile)}</span></p>`;
            } else if (ext === 'pdf') {
                konten.innerHTML = `
                    <iframe src="${escapeJs(url)}" class="w-full h-80 rounded-xl border border-slate-200 bg-slate-50"></iframe>
                    <p class="text-[11px] text-slate-500">Lampiran PDF: <span class="font-semibold text-slate-700">${escapeJs(namaFile)}</span></p>`;
            } else {
                konten.innerHTML = `
                    <div class="p-4 rounded-xl border border-slate-200 bg-slate-50 flex items-center gap-3">
                        <div class="w-11 h-11 rounded-xl bg-sky-100 text-primary flex items-center justify-center text-xl shrink-0">
                            <i class="fas fa-file-word"></i>
                        </div>
                        <div class="min-w-0">
                            <p class="font-bold text-slate-900 truncate">${escapeJs(namaFile)}</p>
                            <p class="text-[11px] text-slate-500 mt-0.5">Dokumen Word (${ext.toUpperCase()}). Klik tombol di bawah untuk mengunduh/membuka surat.</p>
                        </div>
                    </div>`;
            }
        } else {
            unduhBtn.classList.add('hidden');
            konten.innerHTML = `
                <div class="p-4 rounded-xl border border-slate-200 bg-slate-50 space-y-1">
                    <p class="text-[10px] font-bold text-slate-400 uppercase">Keterangan ${escapeJs(item.status)}</p>
                    <p class="font-semibold text-slate-800">${escapeJs(item.keterangan || '-')}</p>
                </div>`;
        }

        document.getElementById('modalLihatSurat').classList.remove('hidden');
    }

    function closeModalLihatSurat() {
        document.getElementById('modalLihatSurat').classList.add('hidden');
        document.getElementById('lihatSuratKonten').innerHTML = '';
    }

    function lihatSuratSakit(nama, ket) {
        alert(`Surat Sakit Terlampir\nSiswa: ${nama}\nKeterangan: ${ket}\nStatus: Terverifikasi oleh Guru.`);
    }

    function lihatDetailIzin(nama, ket) {
        alert(`Detail Permohonan Izin\nSiswa: ${nama}\nKeterangan: ${ket}\nStatus: Disetujui Wali Kelas.`);
    }

    // Kunci Presensi
    async function kunciAbsensiHariIni(kunciUlang = false) {
        const pesan = kunciUlang
            ? 'Kunci ulang presensi hari ini? Siswa yang belum discan akan ditetapkan Alpa dan scan/ubah status tetap diblokir.'
            : 'Simpan dan kunci presensi kelas {{ ($kelas->paralel ?? '-') }} untuk hari ini?\n\nSiswa yang belum discan akan langsung ditetapkan Alpa, dan setelah dikunci scan serta ubah status tidak bisa dilakukan lagi.';
        if (!confirm(pesan)) return;
        try {
            const res = await fetch(ENDPOINT_KUNCI, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': CSRF_TOKEN },
                body: JSON.stringify({ id_kelas: {{ (int) ($kelasId ?? 0) }} })
            });
            const data = await res.json();
            if (data.status === 'ok') {
                location.reload();
            } else {
                alert(data.message || 'Gagal mengunci presensi.');
            }
        } catch(e) {
            alert('Gagal terhubung ke server saat mengunci presensi.');
        }
    }

    // Filter Roster List by Search or Tab

</script>
