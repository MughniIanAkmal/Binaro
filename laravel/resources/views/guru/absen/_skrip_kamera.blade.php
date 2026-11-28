<script>
    async function kirimScan(kode, metode) {
        if (metode === 'scan' && sibuk) return;
        sibuk = true;
        const elHasil = document.getElementById('hasil');

        try {
            const res = await fetch(ENDPOINT_SCAN, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': CSRF_TOKEN },
                body: JSON.stringify({ kode: kode, metode: metode }),
            });
            const data = await res.json();
            const sukses = res.ok && (data.status === 'ok' || data.status === 'duplikat');

            elHasil.className = 'px-4 py-2.5 rounded-xl text-xs font-bold text-center min-h-[40px] flex items-center justify-center transition ' +
                (sukses ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : 'bg-rose-50 text-rose-700 border border-rose-200');
            elHasil.textContent = data.message || 'Presensi diproses.';

            if (data.status === 'ok') {
                playBeep();
                if (data.siswa) {
                    document.getElementById('lastScanNama').textContent = data.siswa.nama;
                    document.getElementById('lastScanNisn').textContent = data.siswa.nisn;
                    document.getElementById('lastScanAvatar').textContent = data.siswa.nama.substring(0, 2).toUpperCase();
                    document.getElementById('lastScanBadge').textContent = data.statusAbsen + ' (' + data.jam + ')';
                    document.getElementById('lastScanTime').textContent = data.jam + ' WIB';
                    // Update UI langsung dari state — tanpa reload halaman
                    terapkanAbsenKeState(data.siswa.id, {
                        status: 'Hadir',
                        jam: data.jam,
                        keterangan: data.keterangan,
                        metode: data.metode,
                    });
                }
            }
        } catch (e) {
            elHasil.className = 'px-4 py-2.5 rounded-xl text-xs font-bold text-center min-h-[40px] flex items-center justify-center bg-rose-50 text-rose-700 border border-rose-200';
            elHasil.textContent = 'Gagal terhubung ke server.';
        } finally {
            setTimeout(() => { sibuk = false; }, 2000);
        }
    }

    // Manual Form Submit: siswa dipilih (nama) atau NISN diketik → jadi Hadir hari itu
    const DAFTAR_SISWA_KELAS = @json($daftarNama);

    function tampilkanFeedbackScan(pesan, sukses) {
        const elHasil = document.getElementById('hasil');
        elHasil.className = 'px-4 py-2.5 rounded-xl text-xs font-bold text-center min-h-[40px] flex items-center justify-center transition ' +
            (sukses ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : 'bg-rose-50 text-rose-700 border border-rose-200');
        elHasil.textContent = pesan;
    }

    document.getElementById('formManual').addEventListener('submit', function(e) {
        e.preventDefault();
        const input = document.getElementById('kodeManual');
        const val = input.value.trim();
        if (!val) return;
        input.value = '';

        // Angka (NISN / kode kartu) → langsung ke endpoint scan (server yang memvalidasi)
        const angkaOnly = val.replace(/[^0-9]/g, '');
        if (angkaOnly.length >= 4 && angkaOnly === val.replace(/\s/g, '')) {
            kirimScan(val, 'manual');
            return;
        }

        // Teks nama → cocokkan dengan daftar siswa kelas ini
        const kata = val.toLowerCase();
        const persis = DAFTAR_SISWA_KELAS.filter(s => s.nama.toLowerCase() === kata);
        const mengandung = persis.length ? persis : DAFTAR_SISWA_KELAS.filter(s => s.nama.toLowerCase().includes(kata));

        if (mengandung.length === 0) {
            tampilkanFeedbackScan('Siswa "' + val + '" tidak ditemukan di kelas ini. Cek nama atau gunakan NISN.', false);
            return;
        }
        if (mengandung.length > 1) {
            tampilkanFeedbackScan('Ada ' + mengandung.length + ' siswa dengan nama mirip "' + val + '". Tulis NISN-nya: ' +
                mengandung.map(s => s.nama + ' (' + s.nisn + ')').join(', '), false);
            return;
        }

        // Satu siswa cocok → catat Hadir hari ini lewat endpoint scan (metode manual)
        kirimScan(mengandung[0].nisn, 'manual');
    });

    // Mirror / Non-Mirror: flip hanya transform video, stream kamera tidak di-restart
    function terapkanCermin() {
        const video = document.querySelector('#reader video');
        if (video) video.style.transform = isMirror ? 'scaleX(-1)' : 'scaleX(1)';
    }
    new MutationObserver(terapkanCermin).observe(document.getElementById('reader'), { childList: true, subtree: true });

    function tampilkanErrorKamera(pesan) {
        const elHasil = document.getElementById('hasil');
        if (!elHasil) return;
        elHasil.className = 'px-4 py-2.5 rounded-xl text-xs font-bold text-center min-h-[40px] flex items-center justify-center transition bg-rose-50 text-rose-700 border border-rose-200';
        elHasil.textContent = pesan;
    }

    // Scanner Camera Initialization
    async function initKamera() {
        if (typeof Html5Qrcode === 'undefined') {
            tampilkanErrorKamera('Library scanner belum termuat. Periksa koneksi internet lalu muat ulang halaman.');
            return;
        }
        if (typeof window.isSecureContext !== 'undefined' && !window.isSecureContext) {
            tampilkanErrorKamera('Kamera diblokir browser karena akses via HTTP. Gunakan input manual di bawah.');
            return;
        }
        try {
            if (!scanner) scanner = new Html5Qrcode('reader');
            await scanner.start(
                { facingMode: 'user' },
                KONFIG_KAMERA,
                function onScanSuccess(decodedText) {
                    kirimScan(decodedText, 'scan');
                },
                function onScanFailure() {}
            );
            terapkanCermin();
            return;
        } catch (err) {
            console.log('Scanner error (facingMode user):', err);
        }
        // Fallback browser lama: pilih kamera depan dari daftar perangkat
        try {
            const devices = await Html5Qrcode.getCameras();
            if (!devices || !devices.length) throw new Error('Tidak ada kamera');
            const cocok = devices.find(function (d) { return /front|user|selfie|depan/i.test(d.label || ''); });
            try { await scanner.stop(); } catch (e) {}
            await scanner.start(
                cocok ? cocok.id : devices[0].id,
                KONFIG_KAMERA,
                function onScanSuccess(decodedText) {
                    kirimScan(decodedText, 'scan');
                },
                function onScanFailure() {}
            );
            terapkanCermin();
        } catch (err) {
            console.log('Scanner error:', err);
            tampilkanErrorKamera('Kamera tidak bisa dibuka. Izinkan akses kamera pada browser, atau gunakan input manual di bawah.');
        }
    }

    // Toggle Mirror via ikon kamera kanan atas: real-time, tanpa restart stream
    const btnMirror = document.getElementById('btnGantiKamera');
    btnMirror.addEventListener('click', function() {
        isMirror = !isMirror;
        terapkanCermin();
        btnMirror.setAttribute('aria-pressed', isMirror ? 'true' : 'false');
        btnMirror.title = isMirror ? 'Mirror aktif — klik untuk Non-Mirror' : 'Non-Mirror aktif — klik untuk Mirror';
        btnMirror.classList.toggle('bg-slate-900/75', !isMirror);
        btnMirror.classList.toggle('bg-emerald-600', isMirror);
    });

    document.addEventListener('DOMContentLoaded', function() {
        renderKpi();
        renderRoster();
        initKamera();
    });

</script>
