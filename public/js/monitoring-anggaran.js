document.addEventListener('DOMContentLoaded', () => {
    const table = document.querySelector('#maBreakdownTable');
    if (!table) return;

    const rows = [...table.querySelectorAll('tbody tr[data-row-idx]')];
    const searchInput = document.querySelector('#maSearchInput');
    const hideZero = document.querySelector('#maHideZero');
    const expandAllBtn = document.querySelector('#maExpandAll');
    const collapseAllBtn = document.querySelector('#maCollapseAll');
    const badgeCount = document.querySelector('#maRowBadgeCount');
    const footerCount = document.querySelector('#maFooterRowCount');
    const emptyRow = document.querySelector('#maFilterEmptyRow');

    const collapsed = new Set();
    const parentMap = new Map();
    const stack = [];

    rows.forEach(row => {
        const idx = row.dataset.rowIdx;
        const level = Number(row.dataset.level || 0);
        while (stack.length && Number(stack[stack.length - 1].dataset.level || 0) >= level) {
            stack.pop();
        }
        if (stack.length) {
            parentMap.set(idx, stack[stack.length - 1].dataset.rowIdx);
        }
        stack.push(row);
    });

    const isHiddenByAncestors = row => {
        let p = parentMap.get(row.dataset.rowIdx);
        while (p !== undefined) {
            if (collapsed.has(p)) return true;
            p = parentMap.get(p);
        }
        return false;
    };

    const applyFilters = () => {
        const query = (searchInput?.value || '').trim().toLocaleLowerCase('id');
        const onlyNonZero = Boolean(hideZero?.checked);
        let visible = 0;

        table.classList.toggle('is-searching', query.length > 0);

        rows.forEach(row => {
            const code = (row.dataset.code || '').toLocaleLowerCase('id');
            const name = (row.dataset.name || '').toLocaleLowerCase('id');
            const matchQuery = !query || code.includes(query) || name.includes(query);
            const matchZero = !onlyNonZero || Number(row.dataset.anggaran || 0) > 0;
            const matchTree = query ? true : !isHiddenByAncestors(row);

            const show = matchQuery && matchZero && matchTree;
            row.hidden = !show;
            if (show) visible++;
        });

        const text = `Menampilkan ${visible.toLocaleString('id-ID')} baris`;
        if (badgeCount) badgeCount.textContent = text;
        if (footerCount) footerCount.textContent = text;
        if (emptyRow) emptyRow.hidden = rows.length === 0 || visible > 0;
    };

    rows.forEach(row => {
        const btn = row.querySelector('.ma-tree-toggle');
        if (!btn) return;
        btn.addEventListener('click', () => {
            const idx = row.dataset.rowIdx;
            if (collapsed.has(idx)) {
                collapsed.delete(idx);
                btn.setAttribute('aria-expanded', 'true');
            } else {
                collapsed.add(idx);
                btn.setAttribute('aria-expanded', 'false');
            }
            applyFilters();
        });
    });

    expandAllBtn?.addEventListener('click', () => {
        collapsed.clear();
        rows.forEach(row => {
            const btn = row.querySelector('.ma-tree-toggle');
            if (btn) btn.setAttribute('aria-expanded', 'true');
        });
        applyFilters();
    });

    collapseAllBtn?.addEventListener('click', () => {
        collapsed.clear();
        rows.forEach(row => {
            const btn = row.querySelector('.ma-tree-toggle');
            if (btn) {
                collapsed.add(row.dataset.rowIdx);
                btn.setAttribute('aria-expanded', 'false');
            }
        });
        applyFilters();
    });

    searchInput?.addEventListener('input', applyFilters);
    hideZero?.addEventListener('change', applyFilters);

    applyFilters();
});
