document.addEventListener('DOMContentLoaded', () => {
    const modal = document.querySelector('#rbaItemModal');
    const form = document.querySelector('#rbaItemForm');
    if (modal && form) {
        const idField = document.querySelector('#editingRbaItemId');
        const method = document.querySelector('#rbaItemMethod');
        const closeModal = () => { modal.hidden = true; };

        const openCreate = () => {
            form.reset();
            form.action = form.dataset.storeUrl || new URL(window.location.href).origin + '/rba-ikhtisar/items';
            idField.value = '';
            method.replaceChildren();
            document.querySelector('#rbaModalTitle').textContent = 'Tambah baris Ikhtisar';
            modal.hidden = false;
        };

        const openEdit = button => {
            idField.value = button.dataset.id;
            form.action = form.dataset.updateTemplate.replace('__ID__', encodeURIComponent(button.dataset.id));
            method.innerHTML = '<input type="hidden" name="_method" value="PUT">';
            form.elements.section.value = button.dataset.section;
            form.elements.urutan.value = button.dataset.order;
            form.elements.kode_ikhtisar.value = button.dataset.code || '';
            form.elements.nama_ikhtisar.value = button.dataset.name || '';
            form.elements.jenis_baris.value = button.dataset.kind;
            form.elements.level.value = button.dataset.level || 0;
            document.querySelector('#rbaModalTitle').textContent = 'Edit baris Ikhtisar';
            modal.hidden = false;
        };

        form.dataset.storeUrl = form.action;
        document.querySelector('#addRbaItem')?.addEventListener('click', openCreate);
        document.querySelectorAll('.edit-rba-item').forEach(button => button.addEventListener('click', event => {
            event.stopPropagation();
            openEdit(button);
        }));
        document.querySelectorAll('[data-close-rba-modal]').forEach(button => button.addEventListener('click', closeModal));
        modal.addEventListener('click', event => { if (event.target === modal) closeModal(); });
        document.addEventListener('keydown', event => { if (event.key === 'Escape' && !modal.hidden) closeModal(); });

        if (modal.dataset.reopen === '1') {
            const id = idField.value;
            if (id) {
                form.action = form.dataset.updateTemplate.replace('__ID__', encodeURIComponent(id));
                method.innerHTML = '<input type="hidden" name="_method" value="PUT">';
                document.querySelector('#rbaModalTitle').textContent = 'Edit baris Ikhtisar';
            }
            modal.hidden = false;
        }
    }
});

document.addEventListener('DOMContentLoaded', () => {
    const card = document.querySelector('#rbaTableCard');
    const table = document.querySelector('.rba-table');
    if (!card || !table) return;

    const rows = [...table.querySelectorAll('tbody tr[data-section]')];
    const search = document.querySelector('#rbaSearch');
    const hideZero = document.querySelector('#hideZero');
    const compactToggle = document.querySelector('#compactRows');
    const collapseAllBtn = document.querySelector('#toggleRows');
    const collapseAllText = document.querySelector('#toggleRowsText');
    const filterEmpty = document.querySelector('#rbaFilterEmpty');
    const visibleCountEl = document.querySelector('#rbaVisibleCount');

    let section = 'all';
    const collapsedParents = new Set();
    let allCollapsed = false;

    const rowParentMap = new Map();
    const stackBySection = new Map();
    rows.forEach(row => {
        if (row.dataset.kind !== 'detail') {
            stackBySection.delete(row.dataset.section);
            return;
        }
        const sec = row.dataset.section;
        const level = Number(row.dataset.level || 0);
        const stack = stackBySection.get(sec) || [];
        while (stack.length && Number(stack[stack.length - 1].dataset.level || 0) >= level) {
            stack.pop();
        }
        if (stack.length) {
            rowParentMap.set(row.dataset.rowId, stack[stack.length - 1].dataset.rowId);
        }
        stack.push(row);
        stackBySection.set(sec, stack);
    });

    const isHiddenByCollapse = row => {
        let currentId = rowParentMap.get(row.dataset.rowId);
        while (currentId) {
            if (collapsedParents.has(currentId)) return true;
            currentId = rowParentMap.get(currentId);
        }
        return false;
    };

    const applyFilters = () => {
        const term = (search?.value || '').trim().toLocaleLowerCase('id');
        const onlyNonZero = Boolean(hideZero?.checked);
        let visibleCount = 0;

        rows.forEach(row => {
            const rowSection = row.dataset.section || '';
            const sectionMatch = section === 'all'
                || (section === 'belanja' ? rowSection.startsWith('belanja') : rowSection === section);

            const codeText = (row.dataset.code || '').toLocaleLowerCase('id');
            const nameText = (row.dataset.name || '').toLocaleLowerCase('id');
            const termMatch = !term || codeText.includes(term) || nameText.includes(term);

            const targetAmt = Number(row.dataset.amount || 0);
            const realAmt = Number(row.dataset.realisasiAmount || 0);
            const zeroMatch = !onlyNonZero || targetAmt !== 0 || realAmt !== 0;

            const collapseMatch = term ? true : !isHiddenByCollapse(row);
            const visible = sectionMatch && termMatch && zeroMatch && collapseMatch;
            row.hidden = !visible;
            if (visible) visibleCount++;
        });

        if (visibleCountEl) {
            visibleCountEl.textContent = `Menampilkan ${visibleCount.toLocaleString('id-ID')} baris`;
        }
        if (filterEmpty) {
            filterEmpty.hidden = rows.length === 0 || visibleCount > 0;
        }
    };

    document.querySelectorAll('[data-rba-section]').forEach(button => {
        button.addEventListener('click', () => {
            section = button.dataset.rbaSection;
            document.querySelectorAll('[data-rba-section]').forEach(tab => tab.classList.toggle('active', tab === button));
            applyFilters();
        });
    });

    search?.addEventListener('input', applyFilters);
    hideZero?.addEventListener('change', applyFilters);

    compactToggle?.addEventListener('change', event => {
        const compact = event.target.checked;
        card.classList.toggle('compact', compact);
        table.querySelectorAll('tr.section-row td.rba-section-title').forEach(cell => {
            cell.colSpan = compact ? 5 : 9;
        });
    });

    rows.forEach(row => {
        const toggleBtn = row.querySelector('.rba-tree-toggle');
        if (!toggleBtn) return;
        toggleBtn.addEventListener('click', event => {
            event.stopPropagation();
            const id = row.dataset.rowId;
            const willCollapse = !collapsedParents.has(id);
            if (willCollapse) {
                collapsedParents.add(id);
                toggleBtn.setAttribute('aria-expanded', 'false');
            } else {
                collapsedParents.delete(id);
                toggleBtn.setAttribute('aria-expanded', 'true');
            }
            applyFilters();
        });
    });

    collapseAllBtn?.addEventListener('click', () => {
        allCollapsed = !allCollapsed;
        collapsedParents.clear();
        rows.forEach(row => {
            const toggleBtn = row.querySelector('.rba-tree-toggle');
            if (!toggleBtn) return;
            if (allCollapsed) {
                collapsedParents.add(row.dataset.rowId);
                toggleBtn.setAttribute('aria-expanded', 'false');
            } else {
                toggleBtn.setAttribute('aria-expanded', 'true');
            }
        });
        if (collapseAllText) {
            collapseAllText.textContent = allCollapsed ? 'Buka Semua' : 'Tutup Semua';
        }
        applyFilters();
    });

    // Slide-over Detail Drawer
    const drawerBackdrop = document.querySelector('#rbaDetailDrawer');
    const drawerCode = document.querySelector('#rbaDrawerCode');
    const drawerTitle = document.querySelector('#rbaDrawerTitle');
    const drawerBody = document.querySelector('#rbaDrawerBody');
    const drawerMappingLink = document.querySelector('#rbaDrawerMappingLink');

    const closeDrawer = () => {
        if (drawerBackdrop) drawerBackdrop.hidden = true;
    };

    const escapeHtml = value => String(value ?? '')
        .replaceAll('&', '&amp;')
        .replaceAll('<', '&lt;')
        .replaceAll('>', '&gt;')
        .replaceAll('"', '&quot;')
        .replaceAll("'", '&#39;');

    const openDrawer = row => {
        if (!drawerBackdrop || !drawerBody) return;
        const code = row.dataset.code;
        const sectionLabel = row.dataset.sectionLabel || row.dataset.section || '';
        const ratio = Number(row.dataset.ratio || 0);
        const selisihPositive = row.dataset.selisihPositive === '1';

        drawerCode.textContent = code ? `KODE ${code} · ${sectionLabel.toUpperCase()}` : sectionLabel.toUpperCase();
        drawerTitle.textContent = row.dataset.name || 'Uraian Ikhtisar';

        drawerBody.innerHTML = `
            <div class="rba-drawer-summary">
                <div class="rba-drawer-row">
                    <span>Target Anggaran</span>
                    <strong>${escapeHtml(row.dataset.targetFmt)}</strong>
                </div>
                <div class="rba-drawer-row">
                    <span>Total Realisasi</span>
                    <strong class="is-emerald">${escapeHtml(row.dataset.realFmt)}</strong>
                </div>
                <div class="rba-drawer-row rba-drawer-divider">
                    <span>Selisih</span>
                    <strong class="${selisihPositive ? 'is-blue' : 'is-rose'}">${escapeHtml(row.dataset.selisihFmt)}</strong>
                </div>
                <div class="rba-drawer-bar"><i style="width:${Math.min(100, Math.max(0, ratio))}%"></i></div>
                <p class="rba-drawer-caption">Rasio Realisasi / Target: <strong>${ratio.toFixed(1)}%</strong> · Evaluasi: <strong>${escapeHtml(row.dataset.pct)}</strong></p>
            </div>
            <div class="rba-drawer-sources">
                <p class="rba-drawer-section-label">Rincian per Sumber Dana</p>
                <div class="rba-drawer-source-card">
                    <div>
                        <strong>BLUD</strong>
                        <small>Target vs Realisasi</small>
                    </div>
                    <div class="rba-drawer-source-vals">
                        <strong>${escapeHtml(row.dataset.bludFmt)}</strong>
                        <small>${escapeHtml(row.dataset.realBludFmt)}</small>
                    </div>
                </div>
                <div class="rba-drawer-source-card">
                    <div>
                        <strong>Non BLUD</strong>
                        <small>Target vs Realisasi</small>
                    </div>
                    <div class="rba-drawer-source-vals">
                        <strong>${escapeHtml(row.dataset.nonBludFmt)}</strong>
                        <small>${escapeHtml(row.dataset.realNonBludFmt)}</small>
                    </div>
                </div>
            </div>
        `;

        if (drawerMappingLink) {
            const url = row.dataset.mappingUrl;
            if (url) {
                drawerMappingLink.href = url;
                drawerMappingLink.hidden = false;
            } else {
                drawerMappingLink.hidden = true;
            }
        }

        drawerBackdrop.hidden = false;
    };

    rows.forEach(row => {
        if (row.dataset.kind === 'header') return;
        row.addEventListener('click', event => {
            if (event.target.closest('.rba-row-actions, .rba-tree-toggle, a, button, form')) return;
            openDrawer(row);
        });
    });

    document.querySelectorAll('[data-close-drawer]').forEach(btn => btn.addEventListener('click', closeDrawer));
    drawerBackdrop?.addEventListener('click', event => {
        if (event.target === drawerBackdrop) closeDrawer();
    });
    document.addEventListener('keydown', event => {
        if (event.key === 'Escape' && drawerBackdrop && !drawerBackdrop.hidden) closeDrawer();
    });

    // CSV/Excel Export
    document.querySelector('#exportRba')?.addEventListener('click', () => {
        const isCompact = card.classList.contains('compact');
        const headSelector = isCompact ? 'thead.rba-thead-compact tr' : 'thead.rba-thead-full tr';
        const exportRows = [
            ...table.querySelectorAll(headSelector),
            ...rows.filter(row => !row.hidden),
        ];

        const csv = exportRows.map(row =>
            [...row.querySelectorAll('th,td')]
                .filter(cell => !cell.classList.contains('rba-actions') && !cell.classList.contains('rba-th-actions') && (!isCompact || !cell.classList.contains('col-breakdown')))
                .map(cell => `"${cell.innerText.replace(/\s+/g, ' ').replaceAll('"', '""').trim()}"`)
                .join(';')
        ).join('\r\n');

        const blob = new Blob(['\ufeff' + csv], { type: 'text/csv;charset=utf-8' });
        const link = document.createElement('a');
        link.href = URL.createObjectURL(blob);
        link.download = 'ikhtisar-rba.csv';
        link.click();
        URL.revokeObjectURL(link.href);
    });

    applyFilters();
});
