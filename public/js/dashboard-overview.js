document.addEventListener('DOMContentLoaded', () => {
    const dashboard = document.querySelector('#dashboardOverview');
    if (!dashboard) return;

    const viewButtons = [...dashboard.querySelectorAll('[data-budget-view]')];
    const views = { bar: document.querySelector('#budgetBarView'), compare: document.querySelector('#budgetCompareView') };
    viewButtons.forEach(button => button.addEventListener('click', () => {
        viewButtons.forEach(item => item.classList.toggle('is-active', item === button));
        Object.entries(views).forEach(([key, view]) => { view.hidden = key !== button.dataset.budgetView; });
    }));

    const panel = dashboard.querySelector('.dash-units-panel');
    const list = document.querySelector('#unitList');
    const rows = [...list.querySelectorAll('.dash-unit-row')];
    const search = document.querySelector('#unitSearch');
    const toggle = document.querySelector('#toggleUnits');
    const count = document.querySelector('#unitCountLabel');
    const sort = document.querySelector('#sortUnits');
    const initialLimit = 5;
    let expanded = false;
    let descending = true;

    const refreshUnits = () => {
        const term = search.value.trim().toLocaleLowerCase();
        const visibleRows = rows.filter(row => row.dataset.unitName.includes(term));
        panel.classList.toggle('is-expanded', expanded || Boolean(term));
        rows.forEach(row => { row.hidden = !visibleRows.includes(row); });
        const shown = term || expanded ? visibleRows.length : Math.min(initialLimit, visibleRows.length);
        count.textContent = `Menampilkan ${shown} dari ${visibleRows.length} unit`;
        toggle.hidden = Boolean(term) || visibleRows.length <= initialLimit;
        toggle.textContent = expanded ? `Tampilkan lebih sedikit (${visibleRows.length})⌃` : `Lihat semua unit (${visibleRows.length})⌄`;
    };

    search.addEventListener('input', refreshUnits);
    toggle.addEventListener('click', () => { expanded = !expanded; refreshUnits(); });
    sort.addEventListener('click', () => {
        descending = !descending;
        rows.sort((a, b) => {
            const amountA = Number(a.dataset.unitValue) || 0;
            const amountB = Number(b.dataset.unitValue) || 0;
            return descending ? amountB - amountA : amountA - amountB;
        }).forEach(row => list.append(row));
        sort.setAttribute('aria-label', descending ? 'Urutkan nilai tertinggi ke terendah' : 'Urutkan nilai terendah ke tertinggi');
    });
    refreshUnits();
});
