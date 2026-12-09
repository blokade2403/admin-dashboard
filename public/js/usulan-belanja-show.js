document.addEventListener('DOMContentLoaded', () => {
    const formatMoney = (amount) => `Rp ${new Intl.NumberFormat('id-ID', { maximumFractionDigits: 0 }).format(Math.max(0, amount || 0))}`;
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

    document.querySelectorAll('.ub-volume-input, .ub-price-input').forEach((input) => {
        input.addEventListener('input', recalculate);
        input.addEventListener('change', recalculate);
    });

    document.querySelectorAll('[data-item-search]').forEach((search) => {
        const form = search.closest('form');
        const rows = Array.from(form?.querySelectorAll('[data-available-item]') ?? []);
        const noMatches = form?.querySelector('[data-no-matches]');
        const count = form?.querySelector('[data-available-count]');

        const filter = () => {
            const term = search.value.trim().toLocaleLowerCase();
            let visible = 0;
            rows.forEach((row) => {
                const matches = (row.dataset.search || '').toLocaleLowerCase().includes(term);
                row.hidden = !matches;
                if (matches) visible++;
            });
            if (noMatches) noMatches.hidden = visible > 0;
            if (count) count.textContent = `${visible} dari ${rows.length} item`;
        };

        search.addEventListener('input', filter);
    });

    document.querySelectorAll('.ub-ppn-toggle').forEach((toggle) => {
        const control = toggle.closest('.ub-ppn-control');
        const ppnValue = control?.querySelector('.ub-ppn-value');
        const rateLabel = control?.querySelector('.ub-ppn-rate');
        const rate = Number(toggle.dataset.activeRate || 0);
        const update = () => {
            if (ppnValue) ppnValue.value = toggle.checked ? String(rate) : '0';
            if (rateLabel) rateLabel.textContent = toggle.checked
                ? `PPN aktif · ${new Intl.NumberFormat('id-ID', { maximumFractionDigits: 2 }).format(rate)}%`
                : 'PPN tidak aktif';
            recalculate();
        };
        toggle.addEventListener('change', update);
        update();
    });

    recalculate();
});
