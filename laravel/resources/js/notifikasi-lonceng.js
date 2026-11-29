const selektorLonceng = '[data-notifikasi-lonceng]';
const tokenCsrf = document.querySelector('meta[name="csrf-token"]')?.content;

function elemen(tag, className, teks = '') {
    const node = document.createElement(tag);
    node.className = className;
    node.textContent = teks;

    return node;
}

function aturBadge(lonceng, jumlah) {
    const badge = lonceng.querySelector('[data-notifikasi-badge]');
    const belumDibaca = Number(jumlah) || 0;

    badge.hidden = belumDibaca === 0;
    badge.textContent = belumDibaca > 99 ? '99+' : String(belumDibaca);
    badge.classList.toggle('inline-flex', belumDibaca > 0);
    lonceng.querySelector('[data-notifikasi-ringkasan]').textContent = belumDibaca > 0
        ? `${belumDibaca} belum dibaca`
        : 'Semua sudah dibaca';
    lonceng.querySelector('[data-notifikasi-baca-semua]').disabled = belumDibaca === 0;
}

function renderStatus(daftar, pesan, kelas = 'text-slate-500') {
    daftar.setAttribute('aria-busy', pesan === 'Memuat notifikasi...');
    daftar.replaceChildren(elemen('p', `px-4 py-8 text-center text-sm ${kelas}`, pesan));
}

async function ambilJumlah(lonceng) {
    const response = await fetch(lonceng.dataset.jumlahUrl, {
        headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
        credentials: 'same-origin',
    });

    if (!response.ok) throw new Error('Gagal memuat jumlah notifikasi.');

    const data = await response.json();
    aturBadge(lonceng, data.jumlah_belum_dibaca);
}

function renderNotifikasi(lonceng, notifikasis) {
    const daftar = lonceng.querySelector('[data-notifikasi-daftar]');
    daftar.replaceChildren();
    daftar.setAttribute('aria-busy', 'false');

    if (!notifikasis.length) {
        renderStatus(daftar, 'Belum ada notifikasi.');
        return;
    }

    notifikasis.forEach((notifikasi) => {
        const item = elemen('div', `border-b border-slate-100 last:border-0 ${notifikasi.dibaca ? '' : 'bg-sky-50/60'}`);
        const tautan = elemen('a', 'block px-4 py-3 hover:bg-slate-50 focus:bg-slate-50 focus:outline-none');
        const judul = elemen('span', 'block text-sm font-bold text-slate-800', notifikasi.judul);
        const pesan = elemen('span', 'mt-1 block text-xs leading-relaxed text-slate-600', notifikasi.pesan);
        const waktu = elemen('time', 'mt-2 block text-[10px] text-slate-400');

        if (notifikasi.dibuat_pada) {
            waktu.dateTime = notifikasi.dibuat_pada;
            waktu.textContent = new Intl.DateTimeFormat('id-ID', {
                dateStyle: 'medium',
                timeStyle: 'short',
            }).format(new Date(notifikasi.dibuat_pada));
        }

        tautan.append(judul, pesan, waktu);

        if (notifikasi.url) {
            tautan.href = notifikasi.url;
            tautan.addEventListener('click', async (event) => {
                if (notifikasi.dibaca) return;

                event.preventDefault();
                try {
                    await tandaiBaca(lonceng, notifikasi.id);
                    window.location.assign(notifikasi.url);
                } catch {
                    renderStatus(daftar, 'Status notifikasi gagal diperbarui. Coba lagi.', 'text-rose-600');
                }
            });
        } else {
            tautan.removeAttribute('href');
            tautan.setAttribute('aria-disabled', 'true');
            tautan.classList.add('cursor-default');
        }

        item.append(tautan);
        daftar.append(item);
    });
}

async function ambilData(lonceng) {
    const response = await fetch(lonceng.dataset.daftarUrl, {
        headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
        credentials: 'same-origin',
    });

    if (!response.ok) throw new Error('Gagal memuat notifikasi.');

    const data = await response.json();
    aturBadge(lonceng, data.jumlah_belum_dibaca);
    renderNotifikasi(lonceng, data.notifikasi);
}

async function tandaiBaca(lonceng, id) {
    const url = lonceng.dataset.bacaUrl.replace('__id__', encodeURIComponent(id));
    const response = await fetch(url, {
        method: 'POST',
        headers: {
            Accept: 'application/json',
            'X-Requested-With': 'XMLHttpRequest',
            'X-CSRF-TOKEN': tokenCsrf,
        },
        credentials: 'same-origin',
    });

    if (!response.ok) throw new Error('Gagal memperbarui notifikasi.');
}

async function tandaiSemuaBaca(lonceng) {
    const response = await fetch(lonceng.dataset.bacaSemuaUrl, {
        method: 'POST',
        headers: {
            Accept: 'application/json',
            'X-Requested-With': 'XMLHttpRequest',
            'X-CSRF-TOKEN': tokenCsrf,
        },
        credentials: 'same-origin',
    });

    if (!response.ok) throw new Error('Gagal memperbarui notifikasi.');
    await ambilData(lonceng);
}

function pasangLonceng(lonceng) {
    const pemicu = lonceng.querySelector('[data-notifikasi-pemicu]');
    const panel = lonceng.querySelector('[data-notifikasi-panel]');
    const daftar = lonceng.querySelector('[data-notifikasi-daftar]');
    let sedangMemuat = false;

    const posisikanPanelSidebar = () => {
        if (panel.hidden || lonceng.dataset.notifikasiVarian !== 'sidebar') return;

        const pemicuRect = pemicu.getBoundingClientRect();
        const panelWidth = panel.getBoundingClientRect().width;
        const panelHeight = panel.getBoundingClientRect().height;
        const left = Math.min(pemicuRect.right + 8, window.innerWidth - panelWidth - 8);
        const top = Math.min(pemicuRect.top, window.innerHeight - panelHeight - 8);
        panel.style.position = 'fixed';
        panel.style.left = `${Math.max(8, left)}px`;
        panel.style.top = `${Math.max(8, top)}px`;
        panel.style.right = 'auto';
        panel.style.margin = '0';
    };

    const tutup = () => {
        panel.hidden = true;
        pemicu.setAttribute('aria-expanded', 'false');
        panel.style.removeProperty('position');
        panel.style.removeProperty('left');
        panel.style.removeProperty('top');
        panel.style.removeProperty('right');
        panel.style.removeProperty('margin');
    };

    const buka = async () => {
        panel.hidden = false;
        pemicu.setAttribute('aria-expanded', 'true');
        posisikanPanelSidebar();
        if (sedangMemuat) return;

        sedangMemuat = true;
        renderStatus(daftar, 'Memuat notifikasi...');
        try {
            await ambilData(lonceng);
        } catch {
            renderStatus(daftar, 'Notifikasi gagal dimuat. Coba buka kembali.', 'text-rose-600');
        } finally {
            sedangMemuat = false;
        }
    };

    pemicu.addEventListener('click', () => panel.hidden ? buka() : tutup());
    lonceng.querySelector('[data-notifikasi-baca-semua]').addEventListener('click', async (event) => {
        event.currentTarget.disabled = true;
        try {
            await tandaiSemuaBaca(lonceng);
        } catch {
            renderStatus(daftar, 'Status notifikasi gagal diperbarui. Coba lagi.', 'text-rose-600');
            event.currentTarget.disabled = false;
        }
    });

    document.addEventListener('click', (event) => {
        if (!lonceng.contains(event.target)) tutup();
    });
    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && !panel.hidden) {
            tutup();
            pemicu.focus();
        }
    });

    window.addEventListener('resize', posisikanPanelSidebar);
    window.addEventListener('scroll', posisikanPanelSidebar, true);

    ambilJumlah(lonceng).catch(() => {});
}

document.querySelectorAll(selektorLonceng).forEach(pasangLonceng);
