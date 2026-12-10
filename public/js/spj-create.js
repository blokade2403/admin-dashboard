document.addEventListener('DOMContentLoaded', () => {
    const root = document.querySelector('.spjc');
    if (!root) return;

    const host = root.querySelector('[data-groups]');
    const template = root.querySelector('#spjGroupTemplate');
    const allocatedSummary = root.querySelector('[data-allocated]');
    const groupCount = root.querySelector('[data-group-count]');
    const initializeProviderSelect = select => {
        if (select.dataset.searchReady === 'true') return;
        select.dataset.searchReady = 'true';
        const wrapper = document.createElement('div');
        wrapper.className = 'rb-select2';
        const input = document.createElement('input');
        input.type = 'search';
        input.placeholder = 'Pilih penyedia...';
        input.autocomplete = 'off';
        input.setAttribute('role', 'combobox');
        input.setAttribute('aria-autocomplete', 'list');
        input.setAttribute('aria-expanded', 'false');
        input.setAttribute('aria-label', 'Cari penyedia');
        input.required = select.required;
        select.required = false;
        const list = document.createElement('div');
        list.className = 'rb-select2-options';
        list.setAttribute('role', 'listbox');
        wrapper.append(input, list);
        select.parentNode.insertBefore(wrapper, select);
        wrapper.append(select);
        select.tabIndex = -1;
        select.setAttribute('aria-hidden', 'true');

        const close = () => {
            wrapper.classList.remove('is-open');
            input.setAttribute('aria-expanded', 'false');
        };
        const render = term => {
            list.replaceChildren();
            const query = term.trim().toLocaleLowerCase();
            [...select.options].filter(option => !option.disabled && option.text.toLocaleLowerCase().includes(query)).forEach(option => {
                const item = document.createElement('button');
                item.type = 'button';
                item.className = 'rb-select2-option';
                item.setAttribute('role', 'option');
                item.setAttribute('aria-selected', option.selected ? 'true' : 'false');
                item.textContent = option.text;
                item.addEventListener('mousedown', event => event.preventDefault());
                item.addEventListener('click', () => {
                    select.value = option.value;
                    input.value = option.value ? option.text : '';
                    input.setCustomValidity(input.required && !option.value ? 'Pilih penyedia.' : '');
                    select.dispatchEvent(new Event('change', { bubbles: true }));
                    close();
                    input.focus();
                });
                list.append(item);
            });
            if (!list.children.length) {
                const empty = document.createElement('div');
                empty.className = 'rb-select2-empty';
                empty.textContent = 'Penyedia tidak ditemukan';
                list.append(empty);
            }
        };
        const open = () => {
            render(input.value);
            wrapper.classList.add('is-open');
            input.setAttribute('aria-expanded', 'true');
        };
        input.value = select.options[select.selectedIndex]?.value ? select.options[select.selectedIndex].text : '';
        input.addEventListener('focus', () => { if (!wrapper.classList.contains('is-open')) input.value = ''; open(); });
        input.addEventListener('click', open);
        input.addEventListener('input', () => {
            input.setCustomValidity(input.required && input.value !== select.options[select.selectedIndex]?.text ? 'Pilih penyedia dari daftar.' : '');
            open();
        });
        input.addEventListener('keydown', event => {
            if (event.key === 'Escape') { close(); input.value = select.options[select.selectedIndex]?.value ? select.options[select.selectedIndex].text : ''; }
            if (event.key === 'ArrowDown') { event.preventDefault(); open(); list.querySelector('.rb-select2-option')?.focus(); }
            if (event.key === 'Enter' && wrapper.classList.contains('is-open')) { event.preventDefault(); list.querySelector('.rb-select2-option')?.click(); }
        });
        select.addEventListener('change', () => {
            input.value = select.value ? select.options[select.selectedIndex].text : '';
            input.setCustomValidity(input.required && !select.value ? 'Pilih penyedia.' : '');
            render(input.value);
        });
        document.addEventListener('click', event => {
            if (!wrapper.contains(event.target)) {
                close();
                input.value = select.value ? select.options[select.selectedIndex].text : '';
            }
        });
    };
    const initializeProviderSelects = container => container.querySelectorAll('.spjc-provider-select').forEach(initializeProviderSelect);
    const formatVolume = value => new Intl.NumberFormat('id-ID', {
        maximumFractionDigits: 3,
    }).format(value);

    const recalculate = changedInput => {
        if (changedInput) {
            const key = changedInput.dataset.key;
            const otherAllocated = [...host.querySelectorAll('[data-item-quantity]')]
                .filter(input => input.dataset.key === key && input !== changedInput)
                .reduce((sum, input) => sum + (Number(input.value) || 0), 0);
            const availableForInput = Math.max(0, Number(changedInput.dataset.max) - otherAllocated);
            changedInput.value = Math.min(
                availableForInput,
                Math.max(0, Number(changedInput.value) || 0),
            );
        }

        const allocatedByItem = new Map();
        let allocatedTotal = 0;
        host.querySelectorAll('[data-item-quantity]').forEach(input => {
            const value = Number(input.value) || 0;
            allocatedByItem.set(input.dataset.key, (allocatedByItem.get(input.dataset.key) || 0) + value);
            allocatedTotal += value;
        });

        host.querySelectorAll('[data-item-card]').forEach(card => {
            const input = card.querySelector('[data-item-quantity]');
            const remainingLabel = card.querySelector('[data-item-remaining]');
            if (!input || !remainingLabel) return;
            const remaining = Math.max(0, Number(input.dataset.max) - (allocatedByItem.get(input.dataset.key) || 0));
            remainingLabel.textContent = formatVolume(remaining);
        });

        host.querySelectorAll('[data-group]').forEach(group => {
            const groupTotal = [...group.querySelectorAll('[data-item-quantity]')]
                .reduce((sum, input) => sum + (Number(input.value) || 0), 0);
            const selectedVolume = group.querySelector('[data-selected-volume]');
            if (selectedVolume) selectedVolume.textContent = formatVolume(groupTotal);
        });

        if (allocatedSummary) allocatedSummary.textContent = formatVolume(allocatedTotal);
        if (groupCount) groupCount.textContent = String(host.querySelectorAll('[data-group]').length);
    };

    root.addEventListener('click', event => {
        const stepButton = event.target.closest('[data-step]');
        if (stepButton) {
            const input = stepButton.parentElement.querySelector('[data-item-quantity]');
            if (!input) return;
            const increment = Number(stepButton.dataset.step) * (Number(input.step) || 1);
            input.value = Math.max(0, Math.min(Number(input.max), (Number(input.value) || 0) + increment));
            recalculate(input);
        }

        if (event.target.closest('[data-add-group]')) {
            const index = host.querySelectorAll('[data-group]').length;
            host.insertAdjacentHTML('beforeend', template.innerHTML
                .replaceAll('__INDEX__', index)
                .replaceAll('__NUMBER__', index + 1));
            initializeProviderSelects(host.lastElementChild);
            recalculate();
        }

        const removeButton = event.target.closest('[data-remove-group]');
        if (removeButton) {
            removeButton.closest('[data-group]')?.remove();
            recalculate();
        }
    });

    root.addEventListener('input', event => {
        if (event.target.matches('[data-item-quantity]')) recalculate(event.target);
        if (event.target.matches('[data-item-search]')) {
            const query = event.target.value.trim().toLocaleLowerCase();
            root.querySelectorAll('[data-item-card]').forEach(card => {
                card.hidden = !card.dataset.itemName.toLocaleLowerCase().includes(query);
            });
        }
    });

    root.addEventListener('change', event => {
        if (event.target.matches('[data-item-quantity]')) recalculate(event.target);
    });

    root.querySelector('#spjGroupForm')?.addEventListener('submit', event => {
        recalculate();
        const total = [...host.querySelectorAll('[data-item-quantity]')]
            .reduce((sum, input) => sum + (Number(input.value) || 0), 0);
        if (total <= 0) {
            event.preventDefault();
            window.alert('Isi volume minimal satu item sebelum membuat SPJ.');
        }
    });

    initializeProviderSelects(root);
    recalculate();
});
