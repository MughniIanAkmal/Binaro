{{-- ===== TAB & TABLE FILTER JAVASCRIPT ===== --}}
<script>
    // ── Active tab state ──────────────────────────────────────────────
    let currentTab = 'semua';

    // Pre-built class sets (avoids dynamic Tailwind arbitrary-value injection)
    const TAB_INACTIVE = 'border-transparent text-slate-500 font-medium';
    const TAB_ACTIVE_DEFAULT  = 'font-bold text-primary';
    const TAB_ACTIVE_LULUS    = 'font-bold text-emerald-600';
    const TAB_ACTIVE_REMEDIAL = 'font-bold text-rose-600';

    function switchTab(tab) {
        currentTab = tab;

        // Reset ALL tab buttons to inactive state
        document.querySelectorAll('.tab-btn').forEach(btn => {
            btn.className = btn.className
                .replace(/\bfont-bold\b/g, 'font-medium')
                .replace(/\btext-primary\b/g, 'text-slate-500')
                .replace(/\btext-emerald-600\b/g, 'text-slate-500')
                .replace(/\btext-rose-600\b/g, 'text-slate-500');
            btn.style.borderBottomColor = 'transparent';
            btn.style.borderBottomWidth = '2px';
            btn.style.fontWeight = '';
            btn.style.color = '#64748b'; // slate-500
        });

        // Apply active style to clicked tab via inline styles (works with CDN)
        const activeBtn = document.getElementById('tab-' + tab);
        if (!activeBtn) return;
        activeBtn.style.borderBottomWidth = '2px';
        activeBtn.style.fontWeight = '700';

        if (tab === 'remedial') {
            activeBtn.style.borderBottomColor = '#f87171'; // rose-400
            activeBtn.style.color = '#dc2626';              // rose-600
        } else if (tab === 'lulus') {
            activeBtn.style.borderBottomColor = '#34d399'; // emerald-400
            activeBtn.style.color = '#059669';              // emerald-600
        } else {
            activeBtn.style.borderBottomColor = 'var(--color-primary)';
            activeBtn.style.color = 'var(--color-primary)';
        }

        filterTable();

        // Toggle "Waktu / Keaktifan / Umpan Balik" columns
        document.querySelectorAll('.tab-col-rekap').forEach(el => {
            el.style.display = (tab === 'nilai') ? 'none' : '';
        });
    }

    // ── Search + tab filter ───────────────────────────────────────────
    function filterTable() {
        const search = (document.getElementById('search-input')?.value ?? '').toLowerCase();
        document.querySelectorAll('.rekap-row').forEach(row => {
            const nama      = (row.dataset.nama ?? '').toLowerCase();
            const matchSearch = nama.includes(search);
            const matchTab  =
                currentTab === 'semua'    ||
                currentTab === 'rekap'    ||
                currentTab === 'nilai'    ||
                (currentTab === 'lulus'    && row.classList.contains('row-lulus'))    ||
                (currentTab === 'remedial' && row.classList.contains('row-remedial'));
            row.style.display = (matchSearch && matchTab) ? '' : 'none';
        });
    }

    // ── Sort ──────────────────────────────────────────────────────────
    function sortTable() {
        const val   = document.getElementById('sort-select').value;
        const tbody = document.getElementById('rekap-tbody');
        const rows  = Array.from(tbody.querySelectorAll('.rekap-row'));

        rows.sort((a, b) => {
            if (val === 'nilai_desc') return parseFloat(b.dataset.nilai) - parseFloat(a.dataset.nilai);
            if (val === 'nilai_asc')  return parseFloat(a.dataset.nilai) - parseFloat(b.dataset.nilai);
            if (val === 'nama_asc')   return a.dataset.nama.localeCompare(b.dataset.nama);
            if (val === 'nama_desc')  return b.dataset.nama.localeCompare(a.dataset.nama);
            return 0;
        });

        rows.forEach(row => tbody.appendChild(row));
    }

    // Init: make sure "Semua Siswa" tab looks active on load
    document.addEventListener('DOMContentLoaded', () => {
        const firstTab = document.getElementById('tab-semua');
        if (firstTab) {
            firstTab.style.borderBottomWidth = '2px';
            firstTab.style.borderBottomColor = 'var(--color-primary)';
            firstTab.style.color = 'var(--color-primary)';
            firstTab.style.fontWeight = '700';
        }
    });
</script>
