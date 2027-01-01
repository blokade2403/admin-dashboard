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
    document.addEventListener('click', (event) => {
        const modalLink = event.target.closest('[data-rkbu-modal]');
        if (modalLink && modal) {
            event.preventDefault();
            modal.querySelector('iframe').src = modalLink.dataset.rkbuModal;
            modal.classList.add('open');
            modal.setAttribute('aria-hidden', 'false');
            return;
        }
        const drawerLink = event.target.closest('[data-rkbu-drawer]');
        if (drawerLink && drawer && shade) {
            event.preventDefault();
            drawer.querySelector('iframe').src = drawerLink.dataset.rkbuDrawer;
            drawer.classList.add('open');
            shade.classList.add('open');
            drawer.setAttribute('aria-hidden', 'false');
        }
    });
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

    let closeActiveSelect = null;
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

        let entries = [];
        let dirty = true;
        let lastTerm = null;
        let selectedButton = null;
        let emptyEl = null;
        let suppressFocusOpen = false;
        let openedOnFocus = false;

        const syncInputValue = () => {
            input.value = !select.value ? '' : (select.options[select.selectedIndex]?.text || '');
        };
        const syncValidity = () => {
            input.setCustomValidity(input.required && !select.value ? 'Pilih salah satu opsi yang tersedia.' : '');
        };
        const focusInputSilently = () => {
            if (document.activeElement === input) return;
            suppressFocusOpen = true;
            input.focus();
            window.setTimeout(() => { suppressFocusOpen = false; }, 0);
        };
        const close = () => {
            wrapper.classList.remove('is-open');
            input.setAttribute('aria-expanded', 'false');
            if (closeActiveSelect === closeAndSync) closeActiveSelect = null;
        };
        const closeAndSync = () => {
            close();
            syncInputValue();
        };
        const syncSelectedState = () => {
            if (selectedButton) selectedButton.setAttribute('aria-selected', 'false');
            selectedButton = null;
            const currentOption = select.options[select.selectedIndex];
            const match = entries.find((entry) => entry.option === currentOption);
            if (match) {
                match.button.setAttribute('aria-selected', 'true');
                selectedButton = match.button;
            }
        };
        const buildOptions = () => {
            const fragment = document.createDocumentFragment();
            entries = [];
            selectedButton = null;
            const options = select.options;
            for (let i = 0; i < options.length; i++) {
                const option = options[i];
                if (option.disabled) continue;
                const item = document.createElement('button');
                item.type = 'button';
                item.className = 'rb-select2-option';
                item.setAttribute('role', 'option');
                item.setAttribute('aria-selected', option.selected ? 'true' : 'false');
                item.dataset.index = String(entries.length);
                item.textContent = option.text;
                if (option.selected) selectedButton = item;
                entries.push({ option, value: option.value, text: option.text, lower: option.text.toLocaleLowerCase(), button: item });
                fragment.append(item);
            }
            if (!emptyEl) {
                emptyEl = document.createElement('div');
                emptyEl.className = 'rb-select2-empty';
                emptyEl.textContent = 'Tidak ada pilihan yang cocok';
            }
            emptyEl.hidden = entries.length > 0;
            fragment.append(emptyEl);
            list.replaceChildren(fragment);
            dirty = false;
            lastTerm = null;
        };
        const render = (term = '') => {
            if (dirty) buildOptions();
            const normalized = term.trim().toLocaleLowerCase();
            if (lastTerm === normalized) return;
            lastTerm = normalized;
            let visibleCount = 0;
            for (let i = 0; i < entries.length; i++) {
                const entry = entries[i];
                const matches = normalized === '' || entry.lower.includes(normalized);
                if (entry.button.hidden === matches) entry.button.hidden = !matches;
                if (matches) visibleCount++;
            }
            if (emptyEl) emptyEl.hidden = visibleCount > 0;
        };
        const open = (term = input.value) => {
            if (closeActiveSelect && closeActiveSelect !== closeAndSync) closeActiveSelect();
            closeActiveSelect = closeAndSync;
            render(term);
            wrapper.classList.add('is-open');
            input.setAttribute('aria-expanded', 'true');
        };
        const closeIfFocusOutside = () => {
            window.setTimeout(() => {
                if (!wrapper.contains(document.activeElement)) closeAndSync();
            }, 0);
        };

        new MutationObserver(() => {
            dirty = true;
            lastTerm = null;
            input.disabled = select.disabled;
            input.placeholder = select.options[select.selectedIndex]?.text || select.options[0]?.text || 'Pilih pilihan…';
            syncInputValue();
            syncValidity();
            if (wrapper.classList.contains('is-open')) render(input.value);
        }).observe(select, { childList: true, attributes: true, attributeFilter: ['disabled'] });

        select.addEventListener('sync-searchable', () => {
            dirty = true;
            lastTerm = null;
            input.disabled = select.disabled;
            input.placeholder = select.options[select.selectedIndex]?.text || select.options[0]?.text || 'Pilih pilihan…';
            syncInputValue();
            syncValidity();
        });

        list.addEventListener('mousedown', (event) => event.preventDefault());
        list.addEventListener('click', (event) => {
            const item = event.target.closest('.rb-select2-option');
            if (!item) return;
            const entry = entries[Number(item.dataset.index)];
            if (!entry) return;
            select.value = entry.value;
            syncInputValue();
            syncValidity();
            syncSelectedState();
            close();
            select.dispatchEvent(new Event('change', { bubbles: true }));
            focusInputSilently();
        });
        list.addEventListener('focusout', closeIfFocusOutside);
        list.addEventListener('keydown', (event) => {
            if (event.key === 'Escape') { closeAndSync(); focusInputSilently(); return; }
            if (event.key === 'ArrowDown' || event.key === 'ArrowUp') {
                const visible = entries.filter((entry) => !entry.button.hidden).map((entry) => entry.button);
                const index = visible.indexOf(document.activeElement);
                if (index === -1) return;
                event.preventDefault();
                if (event.key === 'ArrowDown' && index < visible.length - 1) visible[index + 1].focus();
                if (event.key === 'ArrowUp') {
                    if (index > 0) visible[index - 1].focus();
                    else focusInputSilently();
                }
            }
        });

        syncInputValue();
        if (select.disabled) input.disabled = true;
        input.addEventListener('focus', () => {
            if (suppressFocusOpen) { suppressFocusOpen = false; return; }
            if (!wrapper.classList.contains('is-open')) {
                input.value = '';
                openedOnFocus = true;
                open('');
                window.setTimeout(() => { openedOnFocus = false; }, 0);
            }
        });
        input.addEventListener('click', () => {
            if (openedOnFocus) { openedOnFocus = false; return; }
            if (!wrapper.classList.contains('is-open')) { input.value = ''; open(''); }
            else open(input.value);
        });
        input.addEventListener('input', () => {
            if (input.required && input.value !== select.options[select.selectedIndex]?.text) input.setCustomValidity('Pilih salah satu opsi yang tersedia.');
            else input.setCustomValidity('');
            open(input.value);
        });
        input.addEventListener('blur', closeIfFocusOutside);
        input.addEventListener('keydown', (event) => {
            if (event.key === 'Escape') { closeAndSync(); }
            if (event.key === 'ArrowDown') { event.preventDefault(); open(wrapper.classList.contains('is-open') ? input.value : ''); list.querySelector('.rb-select2-option:not([hidden])')?.focus(); }
            if (event.key === 'Enter' && wrapper.classList.contains('is-open')) { event.preventDefault(); list.querySelector('.rb-select2-option:not([hidden])')?.click(); }
        });
        select.addEventListener('change', () => {
            syncInputValue();
            syncValidity();
            if (!dirty) syncSelectedState();
        });
        document.addEventListener('click', (event) => {
            if (wrapper.classList.contains('is-open') && !wrapper.contains(event.target)) closeAndSync();
        });
    });

    const bulkForm = document.getElementById('bulkDeleteForm');
    const bulkSubmitForm = document.getElementById('bulkSubmitForm');
    const bulkToolbar = document.querySelector('[data-bulk-toolbar]');
    const countLabel = bulkToolbar?.querySelector('[data-selected-count]');
    const getRowChecks = () => Array.from(document.querySelectorAll('.rb-row-check:not(:disabled)'));
    const updateSelection = () => {
        if ((!bulkForm && !bulkSubmitForm) || !bulkToolbar) return;
        const rowChecks = getRowChecks();
        const selectAll = document.querySelector('.rb-select-all');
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
    document.addEventListener('change', (event) => {
        if (event.target.matches('.rb-row-check')) updateSelection();
        if (event.target.matches('.rb-select-all')) {
            const checked = event.target.checked;
            getRowChecks().forEach((checkbox) => { checkbox.checked = checked; });
            updateSelection();
        }
    });
    document.querySelector('[data-clear-selection]')?.addEventListener('click', () => { getRowChecks().forEach((checkbox) => { checkbox.checked = false; }); updateSelection(); });
    updateSelection();

    if (!document.getElementById('rmSwalStyle')) {
        const swalStyle = document.createElement('style');
        swalStyle.id = 'rmSwalStyle';
        swalStyle.textContent = '.rm-confirm{position:fixed;z-index:1300;inset:0;display:none;align-items:center;justify-content:center;padding:20px;background:rgba(15,23,42,.52);backdrop-filter:blur(4px)}.rm-confirm.open{display:flex;animation:rmBackdropIn .18s ease forwards}.rm-confirm section.rm-swal-card{position:relative;width:min(430px,100%);padding:30px 26px 24px;border:1px solid #e2e8f0;border-radius:22px;background:#fff;color:#0f172a;text-align:center;box-shadow:0 24px 64px rgba(15,23,42,.24);animation:rmSwalIn .24s cubic-bezier(.16,1,.3,1) forwards}.rm-swal-close{position:absolute;right:14px;top:14px;display:grid;place-items:center;width:32px;height:32px;padding:0;border:0;border-radius:9px;background:#f8fafc;color:#64748b;cursor:pointer}.rm-swal-close:hover{background:#f1f5f9;color:#0f172a}.rm-swal-close svg{width:16px;height:16px;fill:none;stroke:currentColor;stroke-width:2;stroke-linecap:round;stroke-linejoin:round}.rm-swal-icon{display:grid;place-items:center;width:62px;height:62px;margin:0 auto 16px;border-radius:50%}.rm-swal-icon svg{width:28px;height:28px;fill:none;stroke:currentColor;stroke-width:2;stroke-linecap:round;stroke-linejoin:round}.rm-swal-icon.is-primary{background:#eff6ff;color:#2563eb;box-shadow:0 0 0 7px rgba(37,99,235,.12)}.rm-swal-icon.is-danger{background:#fff1f2;color:#e11d48;box-shadow:0 0 0 7px rgba(225,29,72,.12)}.rm-swal-icon.is-warning{background:#fffbeb;color:#d97706;box-shadow:0 0 0 7px rgba(217,119,6,.13)}.rm-swal-icon.is-success{background:#ecfdf5;color:#059669;box-shadow:0 0 0 7px rgba(5,150,105,.12)}.rm-confirm section.rm-swal-card h2{margin:0 0 8px;font-family:"Plus Jakarta Sans",Inter,system-ui,sans-serif;color:#0f172a;font-size:20px;font-weight:800;line-height:1.3}.rm-confirm section.rm-swal-card p{margin:0 0 24px;color:#475569;font-size:13.5px;line-height:1.6;white-space:pre-line}.rm-confirm section.rm-swal-card footer{display:flex;align-items:center;justify-content:center;gap:10px}.rm-confirm section.rm-swal-card footer button{display:inline-flex;align-items:center;justify-content:center;gap:8px;flex:1;min-height:44px;padding:0 18px;border-radius:12px;font:600 13.5px Inter,system-ui,sans-serif;cursor:pointer;transition:transform .15s ease,box-shadow .15s ease,background .15s ease}.rm-swal-cancel{border:1px solid #cbd5e1;background:#fff;color:#334155}.rm-swal-cancel:hover{border-color:#94a3b8;background:#f8fafc;color:#0f172a}.rm-swal-accept{border:0;color:#fff}.rm-swal-accept.is-primary{background:linear-gradient(135deg,#2563eb,#1d4ed8);box-shadow:0 6px 16px rgba(37,99,235,.28)}.rm-swal-accept.is-danger{background:linear-gradient(135deg,#e11d48,#be123c);box-shadow:0 6px 16px rgba(225,29,72,.28)}.rm-swal-accept.is-warning{background:linear-gradient(135deg,#f59e0b,#d97706);box-shadow:0 6px 16px rgba(217,119,6,.28)}.rm-swal-accept:disabled,.rm-swal-cancel:disabled{opacity:.65;cursor:not-allowed}.rm-swal-spinner{width:15px;height:15px;border:2px solid rgba(255,255,255,.35);border-top-color:#fff;border-radius:50%;animation:rmSpin .7s linear infinite}@keyframes rmBackdropIn{from{opacity:0}to{opacity:1}}@keyframes rmSwalIn{from{opacity:0;transform:scale(.93) translateY(10px)}to{opacity:1;transform:scale(1) translateY(0)}}@keyframes rmSpin{to{transform:rotate(360deg)}}@media(max-width:440px){.rm-confirm section.rm-swal-card{padding:26px 18px 18px}.rm-confirm section.rm-swal-card footer{flex-direction:column-reverse}.rm-confirm section.rm-swal-card footer button{width:100%}}';
        document.head.append(swalStyle);
    }

    const swalIcons = {
        submit: '<svg viewBox="0 0 24 24"><path d="M22 2 11 13"/><path d="M22 2 15 22l-4-9-9-4Z"/></svg>',
        danger: '<svg viewBox="0 0 24 24"><path d="M3 6h18M8 6V4h8v2m-9 0 1 14h8l1-14"/><path d="M10 11v6m4-6v6"/></svg>',
        warning: '<svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"/><path d="M12 8v4m0 4h.01"/></svg>',
        save: '<svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"/><path d="m9 12 2 2 4-4"/></svg>',
    };
    const resolveConfirmMeta = (form, submitter) => {
        const title = submitter?.dataset.confirmTitle || form.dataset.confirmTitle || 'Konfirmasi tindakan';
        const message = submitter?.dataset.confirmText || form.dataset.confirmText || 'Lanjutkan tindakan ini?';
        const methodInput = form.querySelector('input[name="_method"]')?.value?.toUpperCase();
        const lowerTitle = title.toLowerCase();
        const action = form.getAttribute('action') || '';
        const isDanger = methodInput === 'DELETE'
            || action.includes('bulk-delete')
            || action.includes('destroy')
            || /\b(hapus|tolak|batal)\b/.test(lowerTitle);
        if (isDanger) {
            return {
                tone: 'is-danger',
                icon: swalIcons.danger,
                title,
                message,
                acceptLabel: form.dataset.confirmAccept || 'Ya, Hapus',
            };
        }
        const isSubmit = action.endsWith('/submit') || action.endsWith('/bulk-submit') || /\b(ajukan|kirim)\b/.test(lowerTitle);
        return {
            tone: 'is-primary',
            icon: isSubmit ? swalIcons.submit : swalIcons.save,
            title,
            message,
            acceptLabel: submitter?.dataset.confirmAccept || form.dataset.confirmAccept || (isSubmit ? 'Ya, Ajukan' : 'Ya, Lanjutkan'),
        };
    };

    let pendingForm = null;
    let pendingSubmitter = null;
    const confirmLayer = document.createElement('div');
    confirmLayer.className = 'rm-confirm';
    confirmLayer.innerHTML = '<section class="rm-swal-card" role="alertdialog" aria-modal="true" aria-labelledby="rmConfirmTitle"><button type="button" class="rm-swal-close" data-cancel aria-label="Tutup"><svg viewBox="0 0 24 24"><path d="m18 6-12 12M6 6l12 12"/></svg></button><div class="rm-swal-icon is-primary" data-swal-icon aria-hidden="true"></div><h2 id="rmConfirmTitle"></h2><p></p><footer><button type="button" class="rm-swal-cancel" data-cancel>Batal</button><button type="button" class="rm-swal-accept is-primary" data-accept></button></footer></section>';
    document.body.append(confirmLayer);
    const confirmAcceptBtn = confirmLayer.querySelector('[data-accept]');
    const confirmIconBox = confirmLayer.querySelector('[data-swal-icon]');
    const cancel = () => {
        pendingForm = null;
        pendingSubmitter = null;
        confirmAcceptBtn.disabled = false;
        confirmLayer.classList.remove('open');
    };
    confirmLayer.querySelectorAll('[data-cancel]').forEach((btn) => btn.addEventListener('click', cancel));
    confirmLayer.addEventListener('click', (event) => { if (event.target === confirmLayer) cancel(); });
    confirmAcceptBtn.addEventListener('click', () => {
        if (!pendingForm) return;
        const form = pendingForm;
        const submitter = pendingSubmitter;
        pendingForm = null;
        pendingSubmitter = null;
        confirmAcceptBtn.disabled = true;
        confirmAcceptBtn.innerHTML = '<span class="rm-swal-spinner" aria-hidden="true"></span><span>Memproses...</span>';
        window.setTimeout(() => {
            confirmLayer.classList.remove('open');
            confirmAcceptBtn.disabled = false;
            form.dataset.confirmed = 'true';
            form.requestSubmit(submitter || undefined);
        }, 120);
    });

    let alertReloadPending = false;
    const alertLayer = document.createElement('div');
    alertLayer.className = 'rm-confirm';
    alertLayer.innerHTML = '<section class="rm-swal-card" role="alertdialog" aria-modal="true" aria-labelledby="rmAlertTitle"><button type="button" class="rm-swal-close" data-alert-close aria-label="Tutup"><svg viewBox="0 0 24 24"><path d="m18 6-12 12M6 6l12 12"/></svg></button><div class="rm-swal-icon is-danger" data-alert-icon aria-hidden="true">' + swalIcons.warning + '</div><h2 id="rmAlertTitle"></h2><p></p><footer><button type="button" class="rm-swal-accept is-primary" data-alert-close>Mengerti</button></footer></section>';
    document.body.append(alertLayer);
    const closeAlert = () => {
        alertLayer.classList.remove('open');
        if (alertReloadPending) {
            alertReloadPending = false;
            window.location.reload();
        }
    };
    const showAlert = (title, message, reloadOnClose = false) => {
        alertReloadPending = reloadOnClose;
        alertLayer.querySelector('#rmAlertTitle').textContent = title || 'Tidak bisa ajukan RKBU';
        alertLayer.querySelector('p').textContent = message || 'Terjadi kesalahan.';
        alertLayer.classList.add('open');
        alertLayer.querySelector('.rm-swal-accept[data-alert-close]')?.focus();
    };
    alertLayer.querySelectorAll('[data-alert-close]').forEach((btn) => btn.addEventListener('click', closeAlert));
    alertLayer.addEventListener('click', (event) => { if (event.target === alertLayer) closeAlert(); });
    document.addEventListener('keydown', (event) => {
        if (event.key !== 'Escape') return;
        if (confirmLayer.classList.contains('open')) cancel();
        if (alertLayer.classList.contains('open')) closeAlert();
    });

    const toast = document.createElement('div');
    toast.setAttribute('role', 'status');
    toast.style.cssText = 'position:fixed;right:20px;bottom:20px;z-index:1350;display:none;max-width:min(420px,calc(100vw - 40px));padding:13px 18px;border-radius:14px;background:#0f172a;color:#fff;box-shadow:0 16px 36px rgba(15,23,42,.26);font:600 13.5px Inter,system-ui,sans-serif';
    document.body.append(toast);
    document.addEventListener('submit', async (event) => {
        const form = event.target.closest('form[data-rkbu-confirm]');
        if (!form) return;
        if (form.dataset.confirmed !== 'true') {
            event.preventDefault();
            pendingSubmitter = event.submitter || null;
            if (form.closest('dialog')) {
                const title = form.dataset.confirmTitle || 'Konfirmasi tindakan';
                const message = form.dataset.confirmText || 'Lanjutkan tindakan ini?';
                if (window.confirm(`${title}\n\n${message}`)) { form.dataset.confirmed = 'true'; form.requestSubmit(event.submitter || undefined); }
                return;
            }
            const meta = resolveConfirmMeta(form, event.submitter);
            pendingForm = form;
            confirmIconBox.className = `rm-swal-icon ${meta.tone}`;
            confirmIconBox.innerHTML = meta.icon;
            confirmLayer.querySelector('h2').textContent = meta.title;
            confirmLayer.querySelector('p').textContent = meta.message;
            confirmAcceptBtn.className = `rm-swal-accept ${meta.tone}`;
            confirmAcceptBtn.disabled = false;
            confirmAcceptBtn.textContent = meta.acceptLabel;
            confirmLayer.classList.add('open');
            confirmAcceptBtn.focus();
            return;
        }
        delete form.dataset.confirmed;
        if (!form.action.endsWith('/submit')) return;
        event.preventDefault();
        const button = form.querySelector('[type="submit"]'); if (button) button.disabled = true;
        try {
            const response = await fetch(form.action, { method: 'POST', body: new FormData(form), headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' }, credentials: 'same-origin' });
            const payload = await response.json().catch(() => ({}));
            if (response.ok && payload.success !== false) {
                toast.textContent = payload.message || 'RKBU berhasil diajukan.';
                toast.style.background = '#059669';
                toast.style.display = 'block';
                window.setTimeout(() => window.location.reload(), 900);
            } else {
                showAlert('Tidak bisa ajukan RKBU', payload.message || 'Pengajuan RKBU belum dapat diproses.');
            }
        } catch (_) {
            showAlert('Koneksi gagal', 'Koneksi gagal. Silakan coba lagi.');
        } finally { if (button) button.disabled = false; }
    });

    const searchForm = document.querySelector('.rb-search-form');
    const searchInput = searchForm?.querySelector('input[name="q"]');
    if (searchForm && searchInput) {
        let searchTimer = null;
        let searchController = null;
        const clearBtn = searchForm.querySelector('.rb-search-clear');
        const syncClearVisibility = () => {
            if (clearBtn) clearBtn.hidden = searchInput.value.trim() === '';
        };
        const syncFilterHiddenQuery = (value) => {
            const filterForm = document.querySelector('.rb-filter-form');
            if (!filterForm) return;
            let hiddenQ = filterForm.querySelector('input[type="hidden"][name="q"]');
            if (value) {
                if (!hiddenQ) {
                    hiddenQ = document.createElement('input');
                    hiddenQ.type = 'hidden';
                    hiddenQ.name = 'q';
                    filterForm.prepend(hiddenQ);
                }
                hiddenQ.value = value;
            } else if (hiddenQ) {
                hiddenQ.remove();
            }
        };
        const runLiveSearch = async () => {
            const url = new URL(searchForm.action, window.location.origin);
            const params = new URLSearchParams(new FormData(searchForm));
            params.delete('page');
            const queryTerm = searchInput.value.trim();
            if (!queryTerm) params.delete('q');
            url.search = params.toString();
            syncFilterHiddenQuery(queryTerm);
            syncClearVisibility();
            searchController?.abort();
            searchController = new AbortController();
            const tableWrap = document.querySelector('.rb-table-scroll');
            const footerWrap = document.querySelector('.rb-table-footer');
            tableWrap?.classList.add('is-searching');
            try {
                const response = await fetch(url.toString(), {
                    headers: { 'X-Requested-With': 'XMLHttpRequest' },
                    credentials: 'same-origin',
                    signal: searchController.signal,
                });
                if (!response.ok) throw new Error('Search request failed');
                const html = await response.text();
                const doc = new DOMParser().parseFromString(html, 'text/html');
                const nextTable = doc.querySelector('.rb-table-scroll');
                const nextFooter = doc.querySelector('.rb-table-footer');
                if (tableWrap && nextTable) tableWrap.innerHTML = nextTable.innerHTML;
                if (footerWrap && nextFooter) footerWrap.innerHTML = nextFooter.innerHTML;
                window.history.replaceState({}, '', url);
                updateSelection();
            } catch (error) {
                if (error.name !== 'AbortError') searchForm.submit();
            } finally {
                tableWrap?.classList.remove('is-searching');
            }
        };
        syncClearVisibility();
        searchInput.addEventListener('input', () => {
            syncClearVisibility();
            window.clearTimeout(searchTimer);
            searchTimer = window.setTimeout(runLiveSearch, 280);
        });
        searchInput.addEventListener('search', () => {
            window.clearTimeout(searchTimer);
            runLiveSearch();
        });
        clearBtn?.addEventListener('click', (event) => {
            event.preventDefault();
            searchInput.value = '';
            window.clearTimeout(searchTimer);
            runLiveSearch();
            searchInput.focus();
        });
        searchForm.addEventListener('submit', (event) => {
            event.preventDefault();
            window.clearTimeout(searchTimer);
            runLiveSearch();
        });
    }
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
            const payload = await response.json().catch(() => ({}));
            const results = Array.isArray(payload.results) ? payload.results : [];
            const anySuccess = results.some((result) => result.success);
            const failedMessages = [...new Set(results.filter((result) => !result.success && result.message).map((result) => result.message))];
            if (response.ok && payload.success !== false && failedMessages.length === 0) {
                toast.textContent = payload.message || 'Pengajuan massal selesai diproses.';
                toast.style.background = '#08784f';
                toast.style.display = 'block';
                window.setTimeout(() => window.location.reload(), 1100);
            } else if (failedMessages.length > 0) {
                const detailText = anySuccess && payload.message ? `${payload.message}\n\n${failedMessages.join('\n')}` : failedMessages.join('\n');
                showAlert('Tidak bisa ajukan RKBU', detailText, anySuccess);
            } else {
                showAlert('Tidak bisa ajukan RKBU', payload.message || 'Pengajuan belum dapat diproses.');
            }
        } catch (_) {
            showAlert('Koneksi gagal', 'Koneksi gagal. Silakan coba lagi.');
        } finally { if (button) button.disabled = false; }
    });
    document.querySelectorAll('form[data-rkbu-form]').forEach((form) => form.addEventListener('submit', (event) => {
        const invalid = form.querySelector(':invalid');
        if (invalid) { event.preventDefault(); invalid.focus(); invalid.reportValidity(); }
    }));
})();
