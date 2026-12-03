<script>
    // Global Modal State & Handlers
    let currentActionTab = 'tambah';
    let currentTambahTarget = 'bab';

    function resetContextualLocks() {
        // Mode Switcher & Target Selector
        const modeSwitcher = document.getElementById('modal-mode-switcher');
        const targetSelector = document.getElementById('wrapper-target-selector');
        if (modeSwitcher) modeSwitcher.classList.remove('hidden');
        if (targetSelector) targetSelector.classList.remove('hidden');

        // Reset Bab
        const wrapBabSelect = document.getElementById('wrapper-tambah-bab-mapel-select');
        const wrapBabLocked = document.getElementById('wrapper-tambah-bab-mapel-locked');
        const selBabMapel = document.getElementById('tambah-bab-mapel');
        const hiddenBabMapel = document.getElementById('tambah-bab-mapel-hidden');
        if (wrapBabSelect) wrapBabSelect.classList.remove('hidden');
        if (wrapBabLocked) wrapBabLocked.classList.add('hidden');
        if (selBabMapel) {
            selBabMapel.disabled = false;
            selBabMapel.required = true;
        }
        if (hiddenBabMapel) {
            hiddenBabMapel.disabled = true;
            hiddenBabMapel.value = '';
        }

        // Reset Sub-Bab
        const wrapSubbabSelects = document.getElementById('wrapper-tambah-subbab-selects');
        const wrapSubbabLocked = document.getElementById('wrapper-tambah-subbab-locked');
        const selSubbabMapel = document.getElementById('tambah-subbab-mapel');
        const selSubbabBab = document.getElementById('tambah-subbab-bab');
        const hiddenSubbabBab = document.getElementById('tambah-subbab-bab-hidden');
        if (wrapSubbabSelects) wrapSubbabSelects.classList.remove('hidden');
        if (wrapSubbabLocked) wrapSubbabLocked.classList.add('hidden');
        if (selSubbabMapel) {
            selSubbabMapel.disabled = false;
            selSubbabMapel.required = true;
        }
        if (selSubbabBab) {
            selSubbabBab.disabled = false;
            selSubbabBab.required = true;
        }
        if (hiddenSubbabBab) {
            hiddenSubbabBab.disabled = true;
            hiddenSubbabBab.value = '';
        }

        // Reset Materi
        const wrapMateriSelects = document.getElementById('wrapper-tambah-materi-selects');
        const wrapMateriLocked = document.getElementById('wrapper-tambah-materi-locked');
        const selMateriMapel = document.getElementById('tambah-materi-mapel');
        const selMateriBab = document.getElementById('tambah-materi-bab');
        const selMateriSubbab = document.getElementById('tambah-materi-subbab');
        const hiddenMateriSubbab = document.getElementById('tambah-materi-subbab-hidden');
        if (wrapMateriSelects) wrapMateriSelects.classList.remove('hidden');
        if (wrapMateriLocked) wrapMateriLocked.classList.add('hidden');
        if (selMateriMapel) {
            selMateriMapel.disabled = false;
            selMateriMapel.required = true;
        }
        if (selMateriBab) {
            selMateriBab.disabled = false;
            selMateriBab.required = false;
        }
        if (selMateriSubbab) {
            selMateriSubbab.disabled = false;
            selMateriSubbab.required = true;
        }
        if (hiddenMateriSubbab) {
            hiddenMateriSubbab.disabled = true;
            hiddenMateriSubbab.value = '';
        }
    }

    function openModalAction(mode = 'tambah', target = 'materi', prefill = {}) {
        const modal = document.getElementById('modal-learning-action');
        if (!modal) return;
        modal.classList.remove('hidden');
        modal.style.display = 'flex';

        // Kembalikan ke keadaan default non-terkunci terlebih dahulu
        resetContextualLocks();

        switchActionTab(mode);
        if (mode === 'tambah') {
            setTambahTarget(target);
            if (target === 'materi' && typeof window.syncTambahMateriInputs === 'function') {
                window.syncTambahMateriInputs();
            }

            if (prefill.locked) {
                // Sembunyikan Target Selector & Mode Switcher agar guru fokus
                const modeSwitcher = document.getElementById('modal-mode-switcher');
                const targetSelector = document.getElementById('wrapper-target-selector');
                if (modeSwitcher) modeSwitcher.classList.add('hidden');
                if (targetSelector) targetSelector.classList.add('hidden');

                if (target === 'bab') {
                    const wrapSelect = document.getElementById('wrapper-tambah-bab-mapel-select');
                    const wrapLocked = document.getElementById('wrapper-tambah-bab-mapel-locked');
                    const sel = document.getElementById('tambah-bab-mapel');
                    const hiddenInput = document.getElementById('tambah-bab-mapel-hidden');
                    const label = document.getElementById('label-tambah-bab-mapel');

                    if (wrapSelect) wrapSelect.classList.add('hidden');
                    if (wrapLocked) wrapLocked.classList.remove('hidden');
                    if (sel) {
                        sel.required = false;
                        sel.disabled = true;
                    }
                    if (hiddenInput) {
                        hiddenInput.disabled = false;
                        hiddenInput.value = prefill.idMapel;
                    }
                    if (label) label.textContent = prefill.namaMapel || 'Mata Pelajaran Terpilih';

                } else if (target === 'sub_bab') {
                    const wrapSelect = document.getElementById('wrapper-tambah-subbab-selects');
                    const wrapLocked = document.getElementById('wrapper-tambah-subbab-locked');
                    const selBab = document.getElementById('tambah-subbab-bab');
                    const selMapel = document.getElementById('tambah-subbab-mapel');
                    const hiddenInput = document.getElementById('tambah-subbab-bab-hidden');
                    const lblMapel = document.getElementById('label-tambah-subbab-mapel');
                    const lblBab = document.getElementById('label-tambah-subbab-bab');

                    if (wrapSelect) wrapSelect.classList.add('hidden');
                    if (wrapLocked) wrapLocked.classList.remove('hidden');
                    if (selMapel) {
                        selMapel.required = false;
                        selMapel.disabled = true;
                    }
                    if (selBab) {
                        selBab.required = false;
                        selBab.disabled = true;
                    }
                    if (hiddenInput) {
                        hiddenInput.disabled = false;
                        hiddenInput.value = prefill.idBab;
                    }
                    if (lblMapel) lblMapel.textContent = prefill.namaMapel || 'Mapel';
                    if (lblBab) lblBab.textContent = prefill.namaBab || 'Bab Induk';

                } else if (target === 'materi') {
                    const wrapSelect = document.getElementById('wrapper-tambah-materi-selects');
                    const wrapLocked = document.getElementById('wrapper-tambah-materi-locked');
                    const selMapel = document.getElementById('tambah-materi-mapel');
                    const selBab = document.getElementById('tambah-materi-bab');
                    const selSubBab = document.getElementById('tambah-materi-subbab');
                    const hiddenInput = document.getElementById('tambah-materi-subbab-hidden');
                    const lblMapel = document.getElementById('label-tambah-materi-mapel');
                    const lblBab = document.getElementById('label-tambah-materi-bab');
                    const lblSubBab = document.getElementById('label-tambah-materi-subbab');

                    if (wrapSelect) wrapSelect.classList.add('hidden');
                    if (wrapLocked) wrapLocked.classList.remove('hidden');
                    if (selMapel) {
                        selMapel.required = false;
                        selMapel.disabled = true;
                    }
                    if (selBab) {
                        selBab.required = false;
                        selBab.disabled = true;
                    }
                    if (selSubBab) {
                        selSubBab.required = false;
                        selSubBab.disabled = true;
                    }
                    if (hiddenInput) {
                        hiddenInput.disabled = false;
                        hiddenInput.value = prefill.idSubBab;
                    }
                    if (lblMapel) lblMapel.textContent = prefill.namaMapel || 'Mapel';
                    if (lblBab) lblBab.textContent = prefill.namaBab || 'Bab Induk';
                    if (lblSubBab) lblSubBab.textContent = prefill.namaSubBab || 'Sub-Bab';
                }
            } else {
                // Mode Bebas (Cascading Dropdown Normal dari Sidebar / Dashboard)
                if (prefill.idMapel) {
                    if (target === 'bab') {
                        const sel = document.getElementById('tambah-bab-mapel');
                        if (sel) sel.value = prefill.idMapel;
                    } else if (target === 'sub_bab') {
                        const sel = document.getElementById('tambah-subbab-mapel');
                        if (sel) {
                            sel.value = prefill.idMapel;
                            loadBabsForSelect(prefill.idMapel, 'tambah-subbab-bab').then(() => {
                                if (prefill.idBab) {
                                    const bSel = document.getElementById('tambah-subbab-bab');
                                    if (bSel) bSel.value = prefill.idBab;
                                }
                            });
                        }
                    } else if (target === 'materi') {
                        const mSel = document.getElementById('tambah-materi-mapel');
                        if (mSel) {
                            mSel.value = prefill.idMapel;
                            loadBabsForSelect(prefill.idMapel, 'tambah-materi-bab').then(() => {
                                if (prefill.idBab) {
                                    const bSel = document.getElementById('tambah-materi-bab');
                                    if (bSel) {
                                        bSel.value = prefill.idBab;
                                        loadSubBabsForSelect(prefill.idBab, 'tambah-materi-subbab').then(() => {
                                            if (prefill.idSubBab) {
                                                const sSel = document.getElementById('tambah-materi-subbab');
                                                if (sSel) sSel.value = prefill.idSubBab;
                                            }
                                        });
                                    }
                                }
                            });
                        }
                    }
                }
            }
        } else if (mode === 'edit') {
            if (prefill.idMateri) {
                editMateriDirect(prefill.idMateri);
            }
        }
    }

</script>
