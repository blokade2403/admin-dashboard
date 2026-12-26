document.addEventListener('DOMContentLoaded', () => {
    const dashboard = document.querySelector('#dashboardOverview');
    if (!dashboard) return;

    const viewButtons = [...dashboard.querySelectorAll('[data-budget-view]')];
    const views = { bar: document.querySelector('#budgetBarView'), compare: document.querySelector('#budgetCompareView') };
    viewButtons.forEach(button => button.addEventListener('click', () => {
        viewButtons.forEach(item => item.classList.toggle('is-active', item === button));
        Object.entries(views).forEach(([key, view]) => { view.hidden = key !== button.dataset.budgetView; });
    }));

    const list = document.querySelector('#unitList');
    if (!list) return;
    const rows = [...list.querySelectorAll('.dash-unit-row')];
    const search = document.querySelector('#unitSearch');
    const count = document.querySelector('#unitCountLabel');
    const sort = document.querySelector('#sortUnits');
    const pagination = document.querySelector('#unitPagination');
    const pageLabel = document.querySelector('#unitPageLabel');
    const pageSizeSelect = document.querySelector('#unitPageSize');
    const previousPage = document.querySelector('#unitPrev');
    const nextPage = document.querySelector('#unitNext');
    let pageSize = Number(pageSizeSelect.value) || 5;
    let currentPage = 1;
    let descending = true;

    const refreshUnits = () => {
        const term = search.value.trim().toLocaleLowerCase();
        const visibleRows = rows.filter(row => row.dataset.unitName.includes(term));
        const pageCount = Math.max(1, Math.ceil(visibleRows.length / pageSize));
        currentPage = Math.min(currentPage, pageCount);
        const start = (currentPage - 1) * pageSize;
        const pageRows = visibleRows.slice(start, start + pageSize);

        rows.forEach(row => { row.hidden = !pageRows.includes(row); });
        count.textContent = visibleRows.length
            ? `Menampilkan ${start + 1}–${Math.min(start + pageSize, visibleRows.length)} dari ${visibleRows.length} unit`
            : 'Menampilkan 0 unit';
        pageLabel.textContent = `${currentPage} / ${pageCount}`;
        pagination.hidden = visibleRows.length <= pageSize;
        previousPage.disabled = currentPage <= 1;
        nextPage.disabled = currentPage >= pageCount;
    };

    search.addEventListener('input', () => { currentPage = 1; refreshUnits(); });
    pageSizeSelect.addEventListener('change', () => {
        pageSize = Number(pageSizeSelect.value) || 5;
        currentPage = 1;
        refreshUnits();
    });
    previousPage.addEventListener('click', () => { currentPage -= 1; refreshUnits(); });
    nextPage.addEventListener('click', () => { currentPage += 1; refreshUnits(); });
    sort.addEventListener('click', () => {
        descending = !descending;
        rows.sort((a, b) => {
            const amountA = Number(a.dataset.unitValue) || 0;
            const amountB = Number(b.dataset.unitValue) || 0;
            return descending ? amountB - amountA : amountA - amountB;
        }).forEach(row => list.append(row));
        sort.setAttribute('aria-label', descending ? 'Urutkan nilai tertinggi ke terendah' : 'Urutkan nilai terendah ke tertinggi');
        currentPage = 1;
        refreshUnits();
    });
    refreshUnits();
});
