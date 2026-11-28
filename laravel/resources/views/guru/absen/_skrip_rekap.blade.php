<script>
    const ENDPOINT_SCAN = @json(route('guru.absen.scan'));
    const ENDPOINT_STATUS = @json(route('guru.absen.update_status'));
    const ENDPOINT_KUNCI = @json(route('guru.absen.kunci'));
    const ENDPOINT_REKAP_BULANAN = @json(route('guru.absen.rekap_bulanan'));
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
    function openModalUnduh() { document.getElementById('modalUnduh').classList.remove('hidden'); }
    function closeModalUnduh() { document.getElementById('modalUnduh').classList.add('hidden'); }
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
                id_rooms: REKAP_BULANAN_KELAS_ID,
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

    // Ubah Status Siswa Modal
    function bukaModalEditSiswa(id, nama, status, ket) {
        document.getElementById('editIdSiswa').value = id;
        document.getElementById('editNamaSiswa').textContent = nama;
        document.getElementById('editPilihStatus').value = status === 'Belum Absen' ? 'Izin' : status;
        document.getElementById('editKeterangan').value = ket === 'Belum Pindai' ? '' : ket;
        sinkronKeteranganModal();
        document.getElementById('modalEditSiswa').classList.remove('hidden');
    }
    function closeModalEditSiswa() { document.getElementById('modalEditSiswa').classList.add('hidden'); }

    // Placeholder + keharusan keterangan mengikuti status di modal
    const KET_PLACEHOLDER = {
        Izin: 'Contoh: Acara keluarga, keperluan keluar sekolah...',
        Sakit: 'Contoh: Demam, sakit perut, surat dokter terlampir...',
        Alpa: 'Contoh: Tidak hadir tanpa kabar (opsional)...'
    };
    function sinkronKeteranganModal() {
        const st = document.getElementById('editPilihStatus').value;
        const input = document.getElementById('editKeterangan');
        input.placeholder = KET_PLACEHOLDER[st] || '';
        const wajib = st === 'Izin' || st === 'Sakit';
        document.getElementById('editKetWajib').classList.toggle('hidden', !wajib);
        document.getElementById('editKetHint').textContent = wajib
            ? 'Wajib diisi untuk status ' + st + '.'
            : 'Opsional untuk status Alpa.';
    }

    async function simpanPerubahanStatus() {
        const idSiswa = document.getElementById('editIdSiswa').value;
        const status = document.getElementById('editPilihStatus').value;
        const ket = document.getElementById('editKeterangan').value.trim();

        if ((status === 'Izin' || status === 'Sakit') && !ket) {
            alert('Keterangan wajib diisi untuk status ' + status + '. Jelaskan alasan ' + (status === 'Izin' ? 'izin' : 'sakit') + ' siswa.');
            document.getElementById('editKeterangan').focus();
            return;
        }

        try {
            const res = await fetch(ENDPOINT_STATUS, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': CSRF_TOKEN },
                body: JSON.stringify({ id_siswa: idSiswa, status: status, keterangan: ket })
            });
            const data = await res.json();
            if (data.status === 'ok') {
                closeModalEditSiswa();
                // Update UI langsung — tanpa reload halaman
                terapkanAbsenKeState(idSiswa, {
                    status: data.siswa.status,
                    jam: data.siswa.jam,
                    keterangan: data.siswa.keterangan,
                    metode: data.siswa.metode,
                });
            } else {
                alert(data.message || 'Gagal memperbarui status');
            }
        } catch (e) {
            alert('Gagal memperbarui status');
        }
    }

    // Quick Actions
    async function alpaCepat(id, nama) {
        if (!confirm(`Tetapkan ${nama} sebagai Alpa (tidak hadir)?`)) return;
        try {
            const res = await fetch(ENDPOINT_STATUS, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': CSRF_TOKEN },
                body: JSON.stringify({ id_siswa: id, status: 'Alpa', keterangan: 'Alpa tanpa keterangan' })
            });
            const data = await res.json();
            if (data.status === 'ok') {
                playBeep();
                terapkanAbsenKeState(id, {
                    status: data.siswa.status,
                    jam: data.siswa.jam,
                    keterangan: data.siswa.keterangan,
                    metode: data.siswa.metode,
                });
            }
        } catch(e) {}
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
            : 'Simpan dan kunci presensi kelas {{ ($kelas->pararel ?? '-') }} untuk hari ini?\n\nSiswa yang belum discan akan langsung ditetapkan Alpa, dan setelah dikunci scan serta ubah status tidak bisa dilakukan lagi.';
        if (!confirm(pesan)) return;
        try {
            const res = await fetch(ENDPOINT_KUNCI, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': CSRF_TOKEN },
                body: JSON.stringify({ id_rooms: {{ (int) ($kelasId ?? 0) }} })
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
