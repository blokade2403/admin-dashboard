(() => {
    const modal = document.getElementById('rkbuModal');
    const drawer = document.getElementById('rkbuDrawer');
    const shade = document.querySelector('.rm-shade');
    const closeAll = () => {
        modal?.classList.remove('open'); drawer?.classList.remove('open'); shade?.classList.remove('open');
        if (modal) modal.setAttribute('aria-hidden', 'true');
        if (drawer) drawer.setAttribute('aria-hidden', 'true');
    };
    const importDialog = document.getElementById('rkbuImportDialog');
    document.querySelector('[data-open-rkbu-import]')?.addEventListener('click', (event) => { event.currentTarget.closest('details')?.removeAttribute('open'); importDialog?.showModal(); });
    document.querySelectorAll('[data-close-rkbu-import]').forEach((button) => button.addEventListener('click', () => importDialog?.close()));
    if (document.querySelector('[data-import-error]')) importDialog?.showModal();
    importDialog?.querySelector('input[type="file"]')?.addEventListener('change', (event) => {
        const input = event.currentTarget; const note = importDialog.querySelector('[data-import-filename]');
        if (note) note.textContent = input.files?.[0]?.name || 'Belum ada file dipilih';
    });
    document.querySelectorAll('[data-rkbu-modal]').forEach((link) => link.addEventListener('click', (event) => {
        if (!modal) return;
        event.preventDefault(); const frame = modal.querySelector('iframe'); frame.src = link.dataset.rkbuModal;
        modal.classList.add('open'); modal.setAttribute('aria-hidden', 'false');
    }));
    document.querySelectorAll('[data-rkbu-drawer]').forEach((link) => link.addEventListener('click', (event) => {
        if (!drawer || !shade) return;
        event.preventDefault(); drawer.querySelector('iframe').src = link.dataset.rkbuDrawer;
        drawer.classList.add('open'); shade.classList.add('open'); drawer.setAttribute('aria-hidden', 'false');
    }));
    document.querySelectorAll('[data-rm-close]').forEach((button) => button.addEventListener('click', closeAll));
    document.addEventListener('keydown', (event) => { if (event.key === 'Escape') closeAll(); });
    modal?.querySelector('iframe')?.addEventListener('load', (event) => {
        try {
            const frame = event.currentTarget;
            const frameWindow = frame.contentWindow;
            const path = frameWindow.location.pathname;
            if (!frameWindow.document.getElementById('rmFrameStyle')) {
                const style = frameWindow.document.createElement('style'); style.id = 'rmFrameStyle';
                style.textContent = 'body.admin-body{background:#fff!important}.app-shell{display:block!important}.sidebar,.admin-topbar{display:none!important}.main-area{width:100%!important;margin:0!important}.content-wrap{padding:18px!important}.page-footer{display:none!important}.rkbu-management{max-width:none!important}.rm-hero{margin-top:0!important}';
                frameWindow.document.head.append(style);
            }
            if (/\/rkbu\/(pegawai|barjas|persediaan|modal_kantor|modal_alkes)\/?$/.test(path)) {
                closeAll(); window.location.reload();
            }
        } catch (_) { /* Cross-origin frame remains isolated. */ }
    });
    drawer?.querySelector('iframe')?.addEventListener('load', (event) => {
        try {
            const doc = event.currentTarget.contentWindow.document;
            if (!doc.getElementById('rmFrameStyle')) {
                const style = doc.createElement('style'); style.id = 'rmFrameStyle';
                style.textContent = 'body.admin-body{background:#fff!important}.app-shell{display:block!important}.sidebar,.admin-topbar{display:none!important}.main-area{width:100%!important;margin:0!important}.content-wrap{padding:16px!important}.page-footer{display:none!important}';
                doc.head.append(style);
            }
        } catch (_) { /* Cross-origin frame remains isolated. */ }
    });

    document.querySelectorAll('select[data-searchable]').forEach((select) => {
        if (select.dataset.searchReady === 'true') return;
        select.dataset.searchReady = 'true';
        const wrapper = document.createElement('div'); wrapper.className = 'rb-select2';
        const input = document.createElement('input'); input.type = 'search'; input.placeholder = select.options[select.selectedIndex]?.text || 'Pilih pilihan…';
        input.autocomplete = 'off'; input.setAttribute('role', 'combobox'); input.setAttribute('aria-autocomplete', 'list'); input.setAttribute('aria-expanded', 'false');
        input.setAttribute('aria-label', select.getAttribute('aria-label') || select.closest('label')?.querySelector('span')?.textContent?.trim() || 'Cari pilihan');
        const wasRequired = select.required; input.required = wasRequired; select.required = false;
        const list = document.createElement('div'); list.className = 'rb-select2-options'; list.setAttribute('role', 'listbox');
        wrapper.append(input, list);
        select.parentNode.insertBefore(wrapper, select); wrapper.append(select);
        select.tabIndex = -1; select.setAttribute('aria-hidden', 'true');
        const close = () => { wrapper.classList.remove('is-open'); input.setAttribute('aria-expanded', 'false'); };
        const render = (term = '') => {
            list.replaceChildren();
            const normalized = term.trim().toLocaleLowerCase();
            Array.from(select.options).filter((option) => !option.disabled && option.text.toLocaleLowerCase().includes(normalized)).forEach((option) => {
                const item = document.createElement('button'); item.type = 'button'; item.className = 'rb-select2-option'; item.setAttribute('role', 'option');
                item.setAttribute('aria-selected', option.selected ? 'true' : 'false'); item.textContent = option.text;
                item.addEventListener('mousedown', (event) => event.preventDefault());
                item.addEventListener('click', () => {
                    select.value = option.value; input.value = option.text; input.setCustomValidity(wasRequired && !option.value ? 'Pilih salah satu opsi yang tersedia.' : ''); select.dispatchEvent(new Event('change', { bubbles: true })); close(); input.focus();
                });
                list.append(item);
            });
            if (!list.children.length) { const empty = document.createElement('div'); empty.className = 'rb-select2-empty'; empty.textContent = 'Tidak ada pilihan yang cocok'; list.append(empty); }
        };
        const open = () => { render(input.value); wrapper.classList.add('is-open'); input.setAttribute('aria-expanded', 'true'); };
        render();
        input.addEventListener('focus', () => { if (!wrapper.classList.contains('is-open')) input.value = ''; open(); });
        input.addEventListener('click', open); input.addEventListener('input', () => { if (wasRequired && input.value !== select.options[select.selectedIndex]?.text) input.setCustomValidity('Pilih salah satu opsi yang tersedia.'); else input.setCustomValidity(''); open(); });
        input.addEventListener('keydown', (event) => {
            if (event.key === 'Escape') { close(); input.value = select.options[select.selectedIndex]?.text || ''; }
            if (event.key === 'ArrowDown') { event.preventDefault(); open(); list.querySelector('.rb-select2-option')?.focus(); }
            if (event.key === 'Enter' && wrapper.classList.contains('is-open')) { event.preventDefault(); list.querySelector('.rb-select2-option')?.click(); }
        });
        select.addEventListener('change', () => { input.value = wasRequired && !select.value ? '' : (select.options[select.selectedIndex]?.text || ''); if (wasRequired && !select.value) input.setCustomValidity('Pilih salah satu opsi yang tersedia.'); render(); });
        document.addEventListener('click', (event) => { if (!wrapper.contains(event.target)) { close(); input.value = select.options[select.selectedIndex]?.text || ''; } });
    });

    const bulkForm = document.getElementById('bulkDeleteForm');
    const bulkSubmitForm = document.getElementById('bulkSubmitForm');
    const bulkToolbar = document.querySelector('[data-bulk-toolbar]');
    const countLabel = bulkToolbar?.querySelector('[data-selected-count]');
    const selectAll = document.querySelector('.rb-select-all');
    const rowChecks = Array.from(document.querySelectorAll('.rb-row-check:not(:disabled)'));
    const updateSelection = () => {
        if ((!bulkForm && !bulkSubmitForm) || !bulkToolbar) return;
        const selected = rowChecks.filter((checkbox) => checkbox.checked);
        [bulkForm, bulkSubmitForm].filter(Boolean).forEach((form) => {
            form.querySelectorAll('input[name="ids[]"]').forEach((input) => input.remove());
            selected.forEach((checkbox) => { const input = document.createElement('input'); input.type = 'hidden'; input.name = 'ids[]'; input.value = checkbox.value; form.append(input); });
        });
        bulkToolbar.hidden = selected.length === 0;
        if (countLabel) countLabel.textContent = `${selected.length} dipilih`;
        const deleteButton = bulkForm?.querySelector('[type="submit"]'); if (deleteButton) deleteButton.disabled = selected.length === 0;
        const submitButton = bulkSubmitForm?.querySelector('[type="submit"]');
        if (submitButton) submitButton.disabled = selected.length === 0 || !selected.every((checkbox) => checkbox.dataset.canSubmit === '1');
        if (selectAll) { selectAll.disabled = rowChecks.length === 0; selectAll.checked = rowChecks.length > 0 && selected.length === rowChecks.length; selectAll.indeterminate = selected.length > 0 && selected.length < rowChecks.length; }
    };
    rowChecks.forEach((checkbox) => checkbox.addEventListener('change', updateSelection));
    selectAll?.addEventListener('change', () => { rowChecks.forEach((checkbox) => { checkbox.checked = selectAll.checked; }); updateSelection(); });
    document.querySelector('[data-clear-selection]')?.addEventListener('click', () => { rowChecks.forEach((checkbox) => { checkbox.checked = false; }); updateSelection(); });
    updateSelection();

    let pendingForm = null;
    const confirmLayer = document.createElement('div'); confirmLayer.className = 'rm-confirm';
    confirmLayer.innerHTML = '<section role="alertdialog" aria-modal="true" aria-labelledby="rmConfirmTitle"><h2 id="rmConfirmTitle"></h2><p></p><footer><button type="button" data-cancel>Batal</button><button type="button" class="danger" data-accept>Ya, lanjutkan</button></footer></section>';
    document.body.append(confirmLayer);
    const cancel = () => { pendingForm = null; confirmLayer.classList.remove('open'); };
    confirmLayer.querySelector('[data-cancel]').addEventListener('click', cancel);
    confirmLayer.addEventListener('click', (event) => { if (event.target === confirmLayer) cancel(); });
    confirmLayer.querySelector('[data-accept]').addEventListener('click', () => {
        if (pendingForm) { const form = pendingForm; pendingForm = null; confirmLayer.classList.remove('open'); form.dataset.confirmed = 'true'; form.requestSubmit(); }
    });
    document.querySelectorAll('form[data-rkbu-confirm]').forEach((form) => form.addEventListener('submit', (event) => {
        if (form.dataset.confirmed === 'true') { delete form.dataset.confirmed; return; }
        if (form.closest('dialog')) {
            event.preventDefault();
            const title = form.dataset.confirmTitle || 'Konfirmasi tindakan';
            const message = form.dataset.confirmText || 'Lanjutkan tindakan ini?';
            if (window.confirm(`${title}\n\n${message}`)) { form.dataset.confirmed = 'true'; form.requestSubmit(); }
            return;
        }
        event.preventDefault(); pendingForm = form;
        confirmLayer.querySelector('h2').textContent = form.dataset.confirmTitle || 'Konfirmasi tindakan';
        confirmLayer.querySelector('p').textContent = form.dataset.confirmText || 'Lanjutkan tindakan ini?';
        confirmLayer.classList.add('open'); confirmLayer.querySelector('[data-cancel]').focus();
    }));
    const toast = document.createElement('div');
    toast.setAttribute('role', 'status');
    toast.style.cssText = 'position:fixed;right:20px;bottom:20px;z-index:1200;display:none;max-width:min(420px,calc(100vw - 40px));padding:14px 18px;border-radius:12px;background:#17243a;color:white;box-shadow:0 12px 35px #10182844;font:600 14px system-ui';
    document.body.append(toast);
    document.querySelectorAll('form[data-rkbu-confirm]').forEach((form) => {
        if (!form.action.endsWith('/submit')) return;
        form.addEventListener('submit', async (event) => {
            if (event.defaultPrevented) return;
            event.preventDefault();
            const button = form.querySelector('[type="submit"]'); if (button) button.disabled = true;
            try {
                const response = await fetch(form.action, { method: 'POST', body: new FormData(form), headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' }, credentials: 'same-origin' });
                const payload = await response.json();
                toast.textContent = payload.message || (response.ok ? 'Aksi berhasil diproses.' : 'Aksi belum dapat diproses.');
                toast.style.background = response.ok && payload.success !== false ? '#08784f' : '#aa2438';
                toast.style.display = 'block';
                if (response.ok && payload.success !== false) window.setTimeout(() => window.location.reload(), 900);
            } catch (_) {
                toast.textContent = 'Koneksi gagal. Silakan coba lagi.'; toast.style.background = '#aa2438'; toast.style.display = 'block';
            } finally { if (button) button.disabled = false; }
        });
    });
    bulkForm?.addEventListener('submit', async (event) => {
        if (event.defaultPrevented) return;
        event.preventDefault();
        const button = bulkForm.querySelector('[type="submit"]'); if (button) button.disabled = true;
        try {
            const response = await fetch(bulkForm.action, { method: 'POST', body: new FormData(bulkForm), headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' }, credentials: 'same-origin' });
            const payload = await response.json();
            toast.textContent = payload.message || (response.ok ? 'Data terpilih berhasil dihapus.' : 'Data terpilih belum dapat dihapus.');
            toast.style.background = response.ok && payload.success !== false ? '#08784f' : '#aa2438'; toast.style.display = 'block';
            if (response.ok && payload.success !== false) window.setTimeout(() => window.location.reload(), 900);
        } catch (_) {
            toast.textContent = 'Koneksi gagal. Silakan coba lagi.'; toast.style.background = '#aa2438'; toast.style.display = 'block';
        } finally { if (button) button.disabled = false; }
    });
    bulkSubmitForm?.addEventListener('submit', async (event) => {
        if (event.defaultPrevented) return;
        event.preventDefault();
        const button = bulkSubmitForm.querySelector('[type="submit"]'); if (button) button.disabled = true;
        try {
            const response = await fetch(bulkSubmitForm.action, { method: 'POST', body: new FormData(bulkSubmitForm), headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' }, credentials: 'same-origin' });
            const payload = await response.json();
            const anySuccess = Array.isArray(payload.results) && payload.results.some((result) => result.success);
            toast.textContent = payload.message || (response.ok ? 'Pengajuan massal selesai diproses.' : 'Pengajuan belum dapat diproses.');
            toast.style.background = response.ok && (payload.success !== false || anySuccess) ? '#08784f' : '#aa2438'; toast.style.display = 'block';
            if (response.ok && (payload.success !== false || anySuccess)) window.setTimeout(() => window.location.reload(), 1100);
        } catch (_) {
            toast.textContent = 'Koneksi gagal. Silakan coba lagi.'; toast.style.background = '#aa2438'; toast.style.display = 'block';
        } finally { if (button) button.disabled = false; }
    });
    document.querySelectorAll('form[data-rkbu-form]').forEach((form) => form.addEventListener('submit', (event) => {
        const invalid = form.querySelector(':invalid');
        if (invalid) { event.preventDefault(); invalid.focus(); invalid.reportValidity(); }
    }));
})();
