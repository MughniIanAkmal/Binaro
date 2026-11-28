<script>
    let activeTabFilter = 'semua';
    function setTabFilter(tab) {
        activeTabFilter = tab;
        const tabs = ['Semua', 'Hadir', 'Izin', 'Sakit', 'Belum'];
        tabs.forEach(t => {
            const btn = document.getElementById('tab' + t);
            if (!btn) return;
            if ((t === 'Semua' && tab === 'semua') || (t === 'Belum' && tab === 'Belum Absen') || t === tab) {
                btn.className = 'px-3 py-1.5 rounded-lg font-bold bg-primary text-white shadow-sm transition';
            } else {
                btn.className = 'px-3 py-1.5 rounded-lg font-semibold bg-slate-100 text-slate-600 hover:bg-slate-200 transition';
            }
        });
        filterDaftarSiswa();
    }
    // Paginasi daftar kehadiran: maksimal 5 siswa per halaman, dirender dari state.
    const ROSTER_PAGE_SIZE = 5;
    let rosterHalaman = 1;

    function escapeJs(s) {
        return String(s ?? '').replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;')
            .replace(/'/g, '&#39;').replace(/"/g, '&quot;');
    }

    function badgeSiswaHtml(item) {
        switch (item.status) {
            case 'Hadir':
                return `<span class="bg-emerald-50 text-emerald-700 text-[10px] font-bold px-2 py-0.5 rounded flex items-center gap-1">
                    <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                    <span>${escapeJs(item.jam || '')}</span>
                    ${item.is_new ? '<span class="text-sky-700 font-extrabold">(Baru)</span>' : ''}</span>`;
            case 'Sakit':
                return `<span class="bg-amber-100 text-amber-800 text-[10px] font-bold px-2 py-0.5 rounded flex items-center gap-1"><i class="fas fa-plus text-[10px]"></i> Sakit</span>`;
            case 'Izin':
                return `<span class="bg-sky-100 text-sky-800 text-[10px] font-bold px-2 py-0.5 rounded flex items-center gap-1"><i class="fas fa-info text-[10px]"></i> ${(item.keterangan || '').includes('Keluarga') ? 'Izin Keluarga' : 'Izin'}</span>`;
            case 'Alpa':
                return `<span class="bg-rose-100 text-rose-800 text-[10px] font-bold px-2 py-0.5 rounded flex items-center gap-1"><i class="fas fa-times text-[10px]"></i> Alpa</span>`;
            default:
                return `<span class="bg-rose-50 text-rose-600 border border-rose-200 text-[10px] font-bold px-2 py-0.5 rounded flex items-center gap-1"><i class="far fa-clock text-[10px]"></i> Belum Pindai</span>`;
        }
    }

    function aksiSiswaHtml(item) {
        const st = item.status;
        const namaAman = escapeJs(item.nama).replace(/&#39;/g, "\\'");
        const ketAman = escapeJs(item.keterangan).replace(/&#39;/g, "\\'");
        const tombolUbah = `<button type="button" onclick="bukaModalEditSiswa(${item.id_siswa}, '${namaAman}', '${st}', '${ketAman}')"
                class="border border-slate-200 hover:bg-slate-50 text-slate-600 text-[11px] font-semibold px-2.5 py-1 rounded-lg transition">Ubah</button>`;
        if (st === 'Belum Absen') {
            return `<button type="button" onclick="bukaModalEditSiswa(${item.id_siswa}, '${namaAman}', 'Belum Absen', '')"
                    class="bg-sky-50 hover:bg-sky-100 text-primary border border-sky-200 text-[11px] font-bold px-2.5 py-1 rounded-lg transition flex items-center gap-1">
                <i class="fas fa-user-pen text-[10px]"></i> Izin / Sakit</button>
            <button type="button" onclick="alpaCepat(${item.id_siswa}, '${namaAman}')"
                    class="bg-rose-50 hover:bg-rose-100 text-rose-600 border border-rose-200 text-[11px] font-bold px-2.5 py-1 rounded-lg transition flex items-center gap-1">
                <i class="fas fa-times text-[10px]"></i> Tetapkan Alpa</button>`;
        }
        if (st === 'Sakit') {
            return `<button type="button" onclick="lihatSuratSakit('${namaAman}', '${ketAman}')"
                    class="border border-slate-200 hover:bg-slate-50 text-slate-600 text-[11px] font-semibold px-2.5 py-1 rounded-lg transition">Lihat Surat</button>` + tombolUbah;
        }
        if (st === 'Izin') {
            return `<button type="button" onclick="lihatDetailIzin('${namaAman}', '${ketAman}')"
                    class="border border-slate-200 hover:bg-slate-50 text-slate-600 text-[11px] font-semibold px-2.5 py-1 rounded-lg transition">Detail Izin</button>` + tombolUbah;
        }
        return tombolUbah;
    }

    function barisSiswaHtml(item) {
        const klip = item.status === 'Sakit' ? '<i class="fas fa-paperclip text-[10px] ml-1 text-slate-400"></i>' : '';
        const nama = escapeJs(item.nama);
        return `<div class="item-siswa p-3 rounded-xl border transition flex items-center justify-between gap-3 ${item.is_new ? 'border-sky-300 bg-sky-50/40' : 'border-slate-100 bg-white hover:bg-slate-50/80'}"
             data-id="${item.id_siswa}" data-nama="${nama.toLowerCase()}" data-nisn="${item.nisn || ''}" data-status="${item.status}" data-no="${item.no_urut}">
            <div class="flex items-center gap-3 min-w-0">
                <span class="text-xs font-bold text-slate-400 w-5 text-center shrink-0">${item.no_urut}</span>
                <div class="w-9 h-9 rounded-xl bg-slate-100 text-primary font-bold text-xs flex items-center justify-center shrink-0 border border-slate-200">${nama.substring(0, 2).toUpperCase()}</div>
                <div class="min-w-0">
                    <div class="flex items-center gap-2 flex-wrap">
                        <h4 class="font-extrabold text-xs text-slate-900 truncate">${nama}</h4>
                        ${badgeSiswaHtml(item)}
                    </div>
                    <p class="text-[11px] text-slate-400 mt-0.5 truncate">NISN: ${escapeJs(item.nisn)} &bull; ${escapeJs(item.keterangan)}${klip}</p>
                </div>
            </div>
            <div class="flex items-center gap-1.5 shrink-0">${aksiSiswaHtml(item)}</div>
        </div>`;
    }

    function renderKpi() {
        const total = STATE_SISWA.length;
        const hadir = STATE_SISWA.filter(s => s.status === 'Hadir').length;
        const izin = STATE_SISWA.filter(s => s.status === 'Izin').length;
        const sakit = STATE_SISWA.filter(s => s.status === 'Sakit').length;
        const alpa = STATE_SISWA.filter(s => s.status === 'Alpa').length;
        const belum = STATE_SISWA.filter(s => s.status === 'Belum Absen').length;
        const terlambat = STATE_SISWA.filter(s => s.status === 'Hadir' && (s.keterangan || '').toLowerCase().includes('terlambat')).length;
        const tepat = Math.max(0, hadir - terlambat);
        const persen = total > 0 ? Math.round(hadir / total * 100) : 0;
        const siswaBelum = STATE_SISWA.find(s => s.status === 'Belum Absen');

        setText('kpiHadir', hadir);
        setText('kpiPersen', persen + '% Masuk');
        setText('kpiTepat', tepat);
        setText('kpiToleransi', terlambat);
        setText('kpiIzinSakit', izin + sakit);
        setText('kpiIzin', izin);
        setText('kpiSakit', sakit);
        setText('kpiBelum', belum);
        setText('kpiNamaBelum', siswaBelum ? siswaBelum.nama : 'Semua sudah presensi');
        setText('cntTabSemua', total);
        setText('cntTabHadir', hadir);
        setText('cntTabIzin', izin);
        setText('cntTabSakit', sakit);
        setText('cntTabBelum', belum);
    }

    function setText(id, value) {
        const el = document.getElementById(id);
        if (el) el.textContent = value;
    }

    function barisCocokFilter(item) {
        const query = (document.getElementById('searchSiswa').value || '').toLowerCase().trim();
        const matchQuery = !query || (item.nama || '').toLowerCase().includes(query) || (item.nisn || '').includes(query);
        const matchTab = activeTabFilter === 'semua' || item.status === activeTabFilter;
        return matchQuery && matchTab;
    }

    function renderRoster() {
        const cocok = STATE_SISWA.filter(barisCocokFilter);
        const totalHalaman = Math.max(1, Math.ceil(cocok.length / ROSTER_PAGE_SIZE));
        if (rosterHalaman > totalHalaman) rosterHalaman = totalHalaman;
        if (rosterHalaman < 1) rosterHalaman = 1;

        const awal = (rosterHalaman - 1) * ROSTER_PAGE_SIZE;
        const daftarHalaman = cocok.slice(awal, awal + ROSTER_PAGE_SIZE);
        document.getElementById('rosterList').innerHTML = daftarHalaman.length
            ? daftarHalaman.map(barisSiswaHtml).join('')
            : '<div class="p-6 text-center text-slate-400 text-xs italic">Tidak ada siswa yang cocok dengan filter.</div>';

        const dari = cocok.length === 0 ? 0 : awal + 1;
        const sampai = Math.min(awal + ROSTER_PAGE_SIZE, cocok.length);
        setText('footerCountText', `Menampilkan ${dari}–${sampai} dari ${cocok.length} siswa kelas`);
        setText('pageInfoRoster', cocok.length === 0 ? '—' : `Hal. ${rosterHalaman}/${totalHalaman}`);
        document.getElementById('btnRosterPrev').disabled = rosterHalaman <= 1;
        document.getElementById('btnRosterNext').disabled = rosterHalaman >= totalHalaman;
    }

    function terapkanAbsenKeState(idSiswa, data) {
        const item = STATE_SISWA.find(s => s.id_siswa === Number(idSiswa));
        if (!item) return;
        STATE_SISWA.forEach(s => { if (s.id_siswa !== Number(idSiswa)) s.is_new = false; });
        item.status = data.status;
        item.jam = data.jam || item.jam;
        item.keterangan = data.keterangan || item.status;
        item.metode = data.metode || 'manual_guru';
        item.is_new = true;
        renderKpi();
        renderRoster();
        if (!document.getElementById('popupSiswa').classList.contains('hidden')) isiPopupSiswa();
    }

    function filterDaftarSiswa() {
        rosterHalaman = 1;
        renderRoster();
    }

    function gantiHalamanRoster(delta) {
        rosterHalaman += delta;
        renderRoster();
        window.scrollTo({ top: document.getElementById('rosterList').offsetTop - 100, behavior: 'smooth' });
    }

    function isiPopupSiswa() {
        const target = document.getElementById('popupSiswaList');
        target.innerHTML = STATE_SISWA.map(barisSiswaHtml).join('');
        setText('popupSiswaJumlah', STATE_SISWA.length + ' siswa');
    }

    function bukaPopupSiswa() {
        isiPopupSiswa();
        const m = document.getElementById('popupSiswa');
        m.classList.remove('hidden');
        m.classList.add('flex');
    }

    function tutupPopupSiswa() {
        const m = document.getElementById('popupSiswa');
        m.classList.add('hidden');
        m.classList.remove('flex');
    }


    // Send Scan Result to Backend

</script>
