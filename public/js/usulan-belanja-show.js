document.addEventListener('DOMContentLoaded', () => {
    const formatMoney = (amount) =>
        `Rp ${new Intl.NumberFormat('id-ID', { maximumFractionDigits: 0 }).format(Math.max(0, Math.round(amount || 0)))}`;

    const recalculate = () => {
        let total = 0;
        document.querySelectorAll('[data-usulan-item-row]').forEach((row) => {
            const volume = Number(row.querySelector('.ub-volume-input')?.value || 0);
            const price = Number(row.querySelector('.ub-price-input')?.value || 0);
            const ppn = Number(row.querySelector('.ub-ppn-value')?.value || 0);
            const lineTotal = volume * price * (1 + ppn / 100);
            total += lineTotal;
            const lineOutput = row.querySelector('.ub-line-total');
            if (lineOutput) lineOutput.textContent = formatMoney(lineTotal);
        });
        ['#ub-meta-total', '#ub-summary-total'].forEach((selector) => {
            const output = document.querySelector(selector);
            if (output) output.textContent = formatMoney(total);
        });
    };

    // Volume stepper buttons
    document.querySelectorAll('[data-stepper-btn]').forEach((button) => {
        button.addEventListener('click', () => {
            const wrapper = button.closest('.ub-stepper');
            const input = wrapper?.querySelector('.ub-volume-input');
            if (!input || input.disabled) return;
            const stepDir = Number(button.dataset.stepperBtn || 0);
            const current = Number(input.value || 0);
            const min = input.min !== '' ? Number(input.min) : 0;
            const max = input.max !== '' ? Number(input.max) : Infinity;
            const next = Math.min(max, Math.max(min, Math.round((current + stepDir) * 1000) / 1000));
            input.value = String(next);
            input.dispatchEvent(new Event('input', { bubbles: true }));
        });
    });

    document.querySelectorAll('.ub-volume-input, .ub-price-input').forEach((input) => {
        input.addEventListener('input', recalculate);
        input.addEventListener('change', recalculate);
    });

    // Step 1: Available items search, row selection & numeric pagination
    document.querySelectorAll('[data-item-search]').forEach((search) => {
        const form = search.closest('form');
        const rows = Array.from(form?.querySelectorAll('[data-available-item]') ?? []);
        const noMatches = form?.querySelector('[data-no-matches]');
        const count = form?.querySelector('[data-available-count]');
        const pageSize = form?.querySelector('[data-page-size]');
        const pageButtonsContainer = form?.querySelector('[data-page-buttons]');
        const addSelected = form?.querySelector('[data-add-selected]');
        const addSelectedLabel = form?.querySelector('[data-add-selected-label]');
        let currentPage = 1;
        let filteredRows = rows;

        const syncRowSelectedClass = (row) => {
            const checkbox = row.querySelector('.ub-select-item');
            row.classList.toggle('is-selected', Boolean(checkbox?.checked));
        };

        const makePageButton = (label, page, disabled, isActive = false) => {
            const btn = document.createElement('button');
            btn.type = 'button';
            btn.className = `ub-page-btn${isActive ? ' is-active' : ''}`;
            btn.textContent = label;
            btn.disabled = disabled;
            btn.addEventListener('click', () => {
                if (disabled || page === currentPage) return;
                currentPage = page;
                render();
            });
            return btn;
        };

        const renderPaginationButtons = (totalItems, pageCount) => {
            if (!pageButtonsContainer) return;
            pageButtonsContainer.replaceChildren();
            if (totalItems === 0 || pageSize?.value === 'all' || pageCount <= 1) return;

            pageButtonsContainer.append(makePageButton('‹ Sebelumnya', currentPage - 1, currentPage <= 1));

            const pages = [];
            for (let i = 1; i <= pageCount; i++) {
                if (i === 1 || i === pageCount || (i >= currentPage - 1 && i <= currentPage + 1)) {
                    pages.push(i);
                } else if (pages[pages.length - 1] !== '...') {
                    pages.push('...');
                }
            }
            pages.forEach((p) => {
                if (p === '...') {
                    const span = document.createElement('span');
                    span.className = 'ub-page-ellipsis';
                    span.textContent = '…';
                    pageButtonsContainer.append(span);
                } else {
                    pageButtonsContainer.append(makePageButton(String(p), p, false, p === currentPage));
                }
            });

            pageButtonsContainer.append(makePageButton('Selanjutnya ›', currentPage + 1, currentPage >= pageCount));
        };

        const render = () => {
            const showAll = pageSize?.value === 'all';
            const totalItems = filteredRows.length;
            const size = showAll ? Math.max(1, totalItems) : Number(pageSize?.value || 5);
            const pageCount = showAll ? 1 : Math.max(1, Math.ceil(totalItems / size));
            currentPage = Math.min(Math.max(1, currentPage), pageCount);

            const start = totalItems === 0 ? 0 : (currentPage - 1) * size;
            const end = showAll ? totalItems : Math.min(start + size, totalItems);
            const visibleRows = new Set(filteredRows.slice(start, end));

            rows.forEach((row) => {
                row.hidden = !visibleRows.has(row);
                syncRowSelectedClass(row);
            });

            if (noMatches) noMatches.hidden = totalItems > 0;
            if (count) {
                count.textContent = totalItems === 0
                    ? 'Menampilkan 0 dari 0 item'
                    : `Menampilkan ${start + 1}–${end} dari ${totalItems} item`;
            }

            renderPaginationButtons(totalItems, pageCount);

            const selectedCount = form.querySelectorAll('.ub-select-item:checked').length;
            if (addSelected) addSelected.disabled = selectedCount === 0;
            if (addSelectedLabel) {
                addSelectedLabel.textContent = selectedCount
                    ? `Tambah ${selectedCount} item terpilih`
                    : 'Tambah item terpilih';
            }
        };

        const filter = () => {
            const term = search.value.trim().toLocaleLowerCase();
            filteredRows = rows.filter((row) => (row.dataset.search || '').toLocaleLowerCase().includes(term));
            currentPage = 1;
            render();
        };

        // Clicking anywhere on the row toggles its checkbox
        rows.forEach((row) => {
            const checkbox = row.querySelector('.ub-select-item');
            if (checkbox) {
                checkbox.addEventListener('change', render);
                checkbox.addEventListener('click', (event) => event.stopPropagation());
            }
            row.addEventListener('click', () => {
                if (!checkbox || checkbox.disabled) return;
                checkbox.checked = !checkbox.checked;
                render();
            });
        });

        search.addEventListener('input', filter);
        pageSize?.addEventListener('change', () => { currentPage = 1; render(); });
        render();
    });

    // PPN switch toggle
    document.querySelectorAll('.ub-ppn-toggle').forEach((toggle) => {
        const control = toggle.closest('.ub-ppn-control');
        const ppnValue = control?.querySelector('.ub-ppn-value');
        const rateLabel = toggle.dataset.rateLabel
            ? document.getElementById(toggle.dataset.rateLabel)
            : control?.querySelector('.ub-ppn-rate');
        const rate = Number(toggle.dataset.activeRate || 0);
        const formattedRate = new Intl.NumberFormat('id-ID', { maximumFractionDigits: 2 }).format(rate);
        const update = () => {
            if (ppnValue) ppnValue.value = toggle.checked ? String(rate) : '0';
            if (rateLabel) {
                rateLabel.textContent = toggle.checked
                    ? `PPN ${formattedRate}% Aktif`
                    : `PPN ${formattedRate}% Nonaktif`;
                rateLabel.classList.toggle('is-active', toggle.checked);
            }
            recalculate();
        };
        toggle.addEventListener('change', update);
        update();
    });

    recalculate();
});
