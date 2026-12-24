document.addEventListener('DOMContentLoaded', () => {
    const card = document.querySelector('#mrbTableCard');
    const table = document.querySelector('#mrbTable');
    if (!card || !table) return;

    const rows = [...table.querySelectorAll('tbody tr[data-row-id]')];
    const searchInput = document.querySelector('#mrbSearch');
    const hideZeroToggle = document.querySelector('#mrbHideZero');
    const toggleAllBtn = document.querySelector('#mrbToggleAll');
    const toggleAllText = document.querySelector('#mrbToggleAllText');
    const emptyState = document.querySelector('#mrbEmptyState');
    const rowCountText = document.querySelector('#mrbRowCount');
    const exportBtn = document.querySelector('#exportMonthlyCsv');

    const MONTH_NAMES = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
    const MONTH_SHORT = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agt', 'Sep', 'Okt', 'Nov', 'Des'];

    const collapsedParents = new Set();
    let allCollapsed = false;

    const parentMap = new Map();
    const stack = [];
    rows.forEach(row => {
        const level = Number(row.dataset.level || 0);
        while (stack.length && Number(stack[stack.length - 1].dataset.level || 0) >= level) {
            stack.pop();
        }
        if (stack.length) {
            parentMap.set(row.dataset.rowId, stack[stack.length - 1].dataset.rowId);
        }
        stack.push(row);
    });

    const isHiddenByParent = row => {
        let currentId = parentMap.get(row.dataset.rowId);
        while (currentId) {
            if (collapsedParents.has(currentId)) return true;
            currentId = parentMap.get(currentId);
        }
        return false;
    };

    const applyFilters = () => {
        const query = (searchInput?.value || '').trim().toLocaleLowerCase('id');
        const hideZero = Boolean(hideZeroToggle?.checked);
        let visible = 0;

        rows.forEach(row => {
            const code = (row.dataset.code || '').toLocaleLowerCase('id');
            const name = (row.dataset.name || '').toLocaleLowerCase('id');
            const matchesQuery = !query || code.includes(query) || name.includes(query);
            const totalReal = Number(row.dataset.total || 0);
            const matchesZero = !hideZero || totalReal > 0;
            const matchesTree = query ? true : !isHiddenByParent(row);

            const show = matchesQuery && matchesZero && matchesTree;
            row.hidden = !show;
            if (show) visible++;
        });

        if (rowCountText) {
            rowCountText.textContent = `Menampilkan ${visible.toLocaleString('id-ID')} baris`;
        }
        if (emptyState) {
            emptyState.hidden = rows.length === 0 || visible > 0;
        }
    };

    document.querySelectorAll('.mrb-mode-tabs button[data-mode]').forEach(btn => {
        btn.addEventListener('click', () => {
            const mode = btn.dataset.mode;
            card.dataset.mode = mode;
            document.querySelectorAll('.mrb-mode-tabs button[data-mode]').forEach(b => {
                b.classList.toggle('active', b === btn);
            });
        });
    });

    searchInput?.addEventListener('input', applyFilters);
    hideZeroToggle?.addEventListener('change', applyFilters);

    rows.forEach(row => {
        const btn = row.querySelector('.mrb-tree-toggle');
        if (!btn) return;
        btn.addEventListener('click', event => {
            event.stopPropagation();
            const id = row.dataset.rowId;
            const willCollapse = !collapsedParents.has(id);
            if (willCollapse) {
                collapsedParents.add(id);
                btn.setAttribute('aria-expanded', 'false');
            } else {
                collapsedParents.delete(id);
                btn.setAttribute('aria-expanded', 'true');
            }
            applyFilters();
        });
    });

    toggleAllBtn?.addEventListener('click', () => {
        allCollapsed = !allCollapsed;
        collapsedParents.clear();
        rows.forEach(row => {
            const btn = row.querySelector('.mrb-tree-toggle');
            if (!btn) return;
            if (allCollapsed) {
                collapsedParents.add(row.dataset.rowId);
                btn.setAttribute('aria-expanded', 'false');
            } else {
                btn.setAttribute('aria-expanded', 'true');
            }
        });
        if (toggleAllText) {
            toggleAllText.textContent = allCollapsed ? 'Expand All' : 'Collapse All';
        }
        applyFilters();
    });

    // Slide-Over Detail Drawer
    const drawerBackdrop = document.querySelector('#mrbDetailDrawer');
    const drawerKode = document.querySelector('#mrbDrawerKode');
    const drawerTitle = document.querySelector('#mrbDrawerTitle');
    const drawerBody = document.querySelector('#mrbDrawerBody');

    const formatRp = num => {
        const rounded = Math.round(Number(num) || 0);
        const prefix = rounded < 0 ? '-Rp ' : 'Rp ';
        return prefix + Math.abs(rounded).toLocaleString('id-ID');
    };

    const escapeHtml = val => String(val ?? '')
        .replaceAll('&', '&amp;')
        .replaceAll('<', '&lt;')
        .replaceAll('>', '&gt;')
        .replaceAll('"', '&quot;')
        .replaceAll("'", '&#39;');

    const closeDrawer = () => {
        if (drawerBackdrop) drawerBackdrop.hidden = true;
    };

    const openDrawer = row => {
        if (!drawerBackdrop || !drawerBody) return;
        const dpa = Number(row.dataset.dpa || 0);
        const total = Number(row.dataset.total || 0);
        const sisa = Math.max(0, dpa - total);
        const pct = dpa > 0 ? (total / dpa) * 100 : 0;
        const months = JSON.parse(row.dataset.months || '[]');
        const maxVal = Math.max(...months, 1);

        if (drawerKode) drawerKode.textContent = row.dataset.code || 'REKENING';
        if (drawerTitle) drawerTitle.textContent = row.dataset.name || 'Detail Realisasi';

        drawerBody.innerHTML = `
            <div class="mrb-drawer-tiles">
                <div class="mrb-drawer-tile">
                    <span>DPA</span>
                    <strong>${escapeHtml(formatRp(dpa))}</strong>
                </div>
                <div class="mrb-drawer-tile is-emerald">
                    <span>Realisasi</span>
                    <strong>${escapeHtml(formatRp(total))}</strong>
                </div>
                <div class="mrb-drawer-tile is-blue">
                    <span>Sisa DPA</span>
                    <strong>${escapeHtml(formatRp(sisa))}</strong>
                </div>
            </div>

            <div class="mrb-drawer-serapan">
                <div class="mrb-drawer-serapan-head">
                    <span>Persentase Serapan</span>
                    <strong>${pct.toFixed(2).replace('.', ',')}%</strong>
                </div>
                <div class="mrb-progress"><i style="width:${Math.min(100, Math.max(0, pct))}%"></i></div>
            </div>

            <div>
                <p class="mrb-drawer-section-label">Grafik Realisasi Bulanan (Jan–Des)</p>
                <div class="mrb-chart">
                    ${MONTH_SHORT.map((label, idx) => {
                        const val = Number(months[idx] || 0);
                        const height = total > 0 && val > 0 ? Math.max(5, Math.round((val / maxVal) * 100)) : 3;
                        return `
                            <div class="mrb-chart-col" title="${escapeHtml(MONTH_NAMES[idx])}: ${escapeHtml(formatRp(val))}">
                                <div class="mrb-chart-bar ${val > 0 ? '' : 'is-zero'}" style="height:${height}%"></div>
                                <span>${escapeHtml(label)}</span>
                            </div>
                        `;
                    }).join('')}
                </div>
            </div>

            <div>
                <p class="mrb-drawer-section-label">Rincian Nominal per Bulan</p>
                <div class="mrb-month-list">
                    ${MONTH_NAMES.map((label, idx) => {
                        const val = Number(months[idx] || 0);
                        return `
                            <div class="mrb-month-row">
                                <span>${escapeHtml(label)}</span>
                                <strong class="${val > 0 ? '' : 'is-zero'}">${escapeHtml(formatRp(val))}</strong>
                            </div>
                        `;
                    }).join('')}
                </div>
            </div>
        `;

        drawerBackdrop.hidden = false;
    };

    rows.forEach(row => {
        row.addEventListener('click', event => {
            if (event.target.closest('.mrb-tree-toggle')) return;
            openDrawer(row);
        });
    });

    document.querySelectorAll('[data-close-mrb-drawer]').forEach(btn => btn.addEventListener('click', closeDrawer));
    drawerBackdrop?.addEventListener('click', event => {
        if (event.target === drawerBackdrop) closeDrawer();
    });
    document.addEventListener('keydown', event => {
        if (event.key === 'Escape' && drawerBackdrop && !drawerBackdrop.hidden) closeDrawer();
    });

    // CSV / Excel Export respecting active view mode & visible rows
    exportBtn?.addEventListener('click', () => {
        const mode = card.dataset.mode || 'tahunan';
        const periodSelector = mode === 'triwulan' ? '.col-quarter' : mode === 'semester' ? '.col-semester' : '.col-month';
        const allTableRows = [
            table.querySelector('thead tr'),
            ...rows.filter(r => !r.hidden),
            ...table.querySelectorAll('tfoot tr'),
        ].filter(Boolean);

        const csv = allTableRows.map(tr => {
            const cells = [...tr.querySelectorAll('th, td')].filter(cell => {
                if (cell.classList.contains('col-month') || cell.classList.contains('col-quarter') || cell.classList.contains('col-semester')) {
                    return cell.matches(periodSelector);
                }
                return true;
            });
            return cells.map(cell => `"${cell.innerText.replace(/\s+/g, ' ').replaceAll('"', '""').trim()}"`).join(';');
        }).join('\r\n');

        const blob = new Blob(['\ufeff' + csv], { type: 'text/csv;charset=utf-8' });
        const link = document.createElement('a');
        link.href = URL.createObjectURL(blob);
        link.download = `laporan-realisasi-bulanan-${mode}.csv`;
        link.click();
        URL.revokeObjectURL(link.href);
    });

    applyFilters();
});
