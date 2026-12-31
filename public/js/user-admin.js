document.addEventListener('DOMContentLoaded', () => {
    const modal = document.querySelector('#recordModal');
    const form = document.querySelector('#recordForm');
    const tableBody = document.querySelector('#userTableBody');
    if (!modal || !form || !tableBody) return;
    const imagePreviewWrappers = [...form.querySelectorAll('[data-image-preview-wrapper]')];
    const clearImagePreview = wrapper => {
        const image = wrapper.querySelector('[data-image-preview]');
        const empty = wrapper.querySelector('[data-image-empty]');
        if (image?.dataset.objectUrl) URL.revokeObjectURL(image.dataset.objectUrl);
        if (image) { image.removeAttribute('src'); image.hidden = true; delete image.dataset.objectUrl; }
        if (empty) empty.hidden = false;
        const status = wrapper.querySelector('[data-image-status]');
        if (status) status.textContent = 'Saat edit, gambar lama dipertahankan jika tidak memilih gambar baru.';
    };
    const setImagePreview = (wrapper, src, message) => {
        const image = wrapper.querySelector('[data-image-preview]');
        const empty = wrapper.querySelector('[data-image-empty]');
        if (!image || !src) { clearImagePreview(wrapper); return; }
        if (image.dataset.objectUrl) { URL.revokeObjectURL(image.dataset.objectUrl); delete image.dataset.objectUrl; }
        image.src = src;
        image.hidden = false;
        if (empty) empty.hidden = true;
        const status = wrapper.querySelector('[data-image-status]');
        if (status && message) status.textContent = message;
    };
    const setSavedImagePreviews = previews => imagePreviewWrappers.forEach(wrapper => {
        const field = wrapper.dataset.imageField;
        const src = previews?.[field] || '';
        wrapper.dataset.savedUrl = src;
        setImagePreview(wrapper, src, src ? 'Gambar tersimpan. Pilih file baru untuk menggantinya.' : 'Belum ada gambar tersimpan.');
    });
    imagePreviewWrappers.forEach(wrapper => {
        const input = wrapper.querySelector('[data-image-input]');
        input?.addEventListener('change', () => {
            input.setCustomValidity('');
            const file = input.files?.[0];
            if (!file) {
                if (wrapper.dataset.savedUrl) setImagePreview(wrapper, wrapper.dataset.savedUrl, 'Gambar tersimpan. Pilih file baru untuk menggantinya.');
                else clearImagePreview(wrapper);
                return;
            }
            const validImageType = ['image/jpeg', 'image/png'].includes(file.type) || /\.(jpe?g|png)$/i.test(file.name);
            if (!validImageType || file.size > 2 * 1024 * 1024) {
                input.value = '';
                input.setCustomValidity(file.size > 2 * 1024 * 1024 ? 'Ukuran gambar maksimal 2 MB.' : 'Gunakan gambar JPG atau PNG.');
                wrapper.querySelector('[data-image-status]').textContent = input.validationMessage;
                input.reportValidity();
                return;
            }
            const objectUrl = URL.createObjectURL(file);
            setImagePreview(wrapper, objectUrl, file.name);
            const image = wrapper.querySelector('[data-image-preview]');
            if (image) image.dataset.objectUrl = objectUrl;
        });
    });

    const title = document.querySelector('#recordModalTitle');
    const description = document.querySelector('#recordModalDescription');
    const idField = document.querySelector('#recordId');
    const methodField = document.querySelector('#recordMethod');
    const password = document.querySelector('#userPassword');
    const passwordConfirmation = document.querySelector('#userPasswordConfirmation');
    const passwordHint = document.querySelector('#passwordHint');
    const submitText = document.querySelector('#recordSubmitText');
    const search = document.querySelector('#userTableSearch');
    const paguSourceTabs = [...document.querySelectorAll('[data-pagu-source-tab]')];
    let activePaguSource = paguSourceTabs.find(tab => tab.getAttribute('aria-selected') === 'true')?.dataset.paguSourceTab || '';
    const statusFilter = document.querySelector('#userStatusFilter');
    const unitFilter = document.querySelector('#userUnitFilter');
    const roleFilter = document.querySelector('#userRoleFilter');
    const editFilter = document.querySelector('#userEditFilter');
    const yearFilter = document.querySelector('#userYearFilter');
    const noResults = document.querySelector('#userNoResults');
    const visibleRows = document.querySelector('#visibleRows');
    const rangeStart = document.querySelector('#rangeStart');
    const rangeEnd = document.querySelector('#rangeEnd');
    const pageSizeControl = document.querySelector('#pageSize');
    const pageNumbers = document.querySelector('#pageNumbers');
    const bulkForm = document.querySelector('#bulkActionForm');
    const bulkActionField = document.querySelector('#bulkAction');
    const bulkRoleSelect = document.querySelector('#bulkRoleSelect');
    const confirmDialog = document.querySelector('#uiConfirm');
    const confirmTitle = document.querySelector('#uiConfirmTitle');
    const confirmMessage = document.querySelector('#uiConfirmMessage');
    const confirmAccept = document.querySelector('#uiConfirmAccept');
    const confirmCancel = document.querySelector('#uiConfirmCancel');
    let currentPage = 1;
    let matchingRows = [];
    let confirmResolver = null;

    const askForConfirmation = ({ title: heading, message, accept = 'Ya, lanjutkan', danger = false }) => new Promise(resolve => {
        if (!confirmDialog) { resolve(window.confirm(message)); return; }
        confirmResolver = resolve;
        confirmTitle.textContent = heading;
        confirmMessage.textContent = message;
        confirmAccept.textContent = accept;
        confirmAccept.classList.toggle('is-danger', danger);
        confirmDialog.hidden = false;
        document.body.classList.add('confirm-dialog-open');
        window.setTimeout(() => confirmAccept.focus(), 0);
    });
    const closeConfirmation = result => {
        if (confirmDialog) confirmDialog.hidden = true;
        document.body.classList.remove('confirm-dialog-open');
        const resolve = confirmResolver;
        confirmResolver = null;
        resolve?.(result);
    };
    confirmAccept?.addEventListener('click', () => closeConfirmation(true));
    confirmCancel?.addEventListener('click', () => closeConfirmation(false));
    confirmDialog?.addEventListener('click', event => { if (event.target === confirmDialog) closeConfirmation(false); });

    const searchableSelects = new Set();
    const initializeSearchableSelect = select => {
        if (select.dataset.searchableReady || select.multiple) return;
        select.dataset.searchableReady = '1';
        searchableSelects.add(select);
        const wrapper = document.createElement('span');
        wrapper.className = 'searchable-select';
        select.parentNode.insertBefore(wrapper, select);
        wrapper.append(select);
        const isRequired = select.required;
        select.required = false;
        select.classList.add('searchable-select-native');
        select.tabIndex = -1;
        select.setAttribute('aria-hidden', 'true');
        const input = document.createElement('input');
        input.type = 'text';
        input.className = 'searchable-select-input';
        input.autocomplete = 'off';
        input.setAttribute('role', 'combobox');
        input.setAttribute('aria-autocomplete', 'list');
        input.setAttribute('aria-expanded', 'false');
        input.setAttribute('aria-required', String(isRequired));
        input.setAttribute('aria-label', select.getAttribute('aria-label') || 'Cari dan pilih data');
        const menu = document.createElement('span');
        menu.className = 'searchable-select-menu';
        menu.setAttribute('role', 'listbox');
        menu.hidden = true;
        wrapper.append(input);
        document.body.append(menu);
        select._searchableMenu = menu;
        const positionMenu = () => {
            if (menu.hidden) return;
            const rect = input.getBoundingClientRect();
            const spaceBelow = window.innerHeight - rect.bottom - 10;
            const spaceAbove = rect.top - 10;
            menu.style.left = `${Math.max(8, rect.left)}px`;
            menu.style.width = `${Math.min(Math.max(rect.width, 200), window.innerWidth - 16)}px`;
            if (spaceBelow < 180 && spaceAbove > spaceBelow) {
                menu.style.top = 'auto';
                menu.style.bottom = `${window.innerHeight - rect.top + 5}px`;
                menu.style.maxHeight = `${Math.min(260, Math.max(120, spaceAbove))}px`;
            } else {
                menu.style.bottom = 'auto';
                menu.style.top = `${rect.bottom + 5}px`;
                menu.style.maxHeight = `${Math.min(260, Math.max(120, spaceBelow))}px`;
            }
        };
        const sync = () => {
            const selected = select.options[select.selectedIndex];
            input.value = selected?.textContent?.trim() || '';
            input.setCustomValidity(isRequired && !select.value ? 'Pilih salah satu data dari daftar.' : '');
            wrapper.classList.toggle('has-value', Boolean(select.value));
            input.setAttribute('aria-expanded', String(!menu.hidden));
        };
        const close = () => { menu.hidden = true; sync(); };
        const render = query => {
            const normalizedQuery = query.trim().toLocaleLowerCase('id');
            menu.replaceChildren();
            const matches = [...select.options].filter(option => !option.hidden && option.textContent.toLocaleLowerCase('id').includes(normalizedQuery));
            matches.forEach(option => {
                const item = document.createElement('button');
                item.type = 'button';
                item.className = 'searchable-select-option';
                item.setAttribute('role', 'option');
                item.setAttribute('aria-selected', String(option.value === select.value));
                item.textContent = option.textContent.trim();
                item.disabled = option.disabled;
                item.addEventListener('mousedown', event => event.preventDefault());
                item.addEventListener('click', () => {
                    select.value = option.value;
                    select.dispatchEvent(new Event('change', { bubbles: true }));
                    close();
                    input.blur();
                });
                menu.append(item);
            });
            if (!matches.length) {
                const empty = document.createElement('span');
                empty.className = 'searchable-select-empty';
                empty.textContent = 'Data tidak ditemukan';
                menu.append(empty);
            }
            menu.hidden = false;
            input.setAttribute('aria-expanded', 'true');
            positionMenu();
        };
        input.addEventListener('focus', () => {
            searchableSelects.forEach(other => {
                if (other !== select && other._searchableMenu && !other._searchableMenu.hidden) {
                    other._searchableMenu.hidden = true;
                    other._searchableSync?.();
                }
            });
            input.value = '';
            render('');
        });
        input.addEventListener('input', () => render(input.value));
        window.addEventListener('scroll', () => { if (!menu.hidden) positionMenu(); }, true);
        window.addEventListener('resize', () => { if (!menu.hidden) positionMenu(); });
        input.addEventListener('keydown', event => {
            if (event.key === 'Escape') { event.preventDefault(); close(); input.blur(); }
            if (event.key === 'ArrowDown') { event.preventDefault(); menu.querySelector('.searchable-select-option:not(:disabled)')?.focus(); }
            if (event.key === 'Enter' && !menu.hidden) { event.preventDefault(); menu.querySelector('.searchable-select-option:not(:disabled)')?.click(); }
        });
        menu.addEventListener('keydown', event => {
            const items = [...menu.querySelectorAll('.searchable-select-option:not(:disabled)')];
            const index = items.indexOf(document.activeElement);
            if (event.key === 'ArrowDown') { event.preventDefault(); items[Math.min(index + 1, items.length - 1)]?.focus(); }
            if (event.key === 'ArrowUp') { event.preventDefault(); if (index <= 0) input.focus(); else items[index - 1]?.focus(); }
            if (event.key === 'Escape') { event.preventDefault(); close(); input.focus(); }
        });
        select.addEventListener('change', sync);
        select._searchableSync = sync;
        sync();
    };
    document.querySelectorAll('#userAdminPage select, #recordForm select').forEach(initializeSearchableSelect);
    document.addEventListener('click', event => {
        document.querySelectorAll('.searchable-select').forEach(wrapper => {
            const select = wrapper.querySelector('select');
            const menu = select?._searchableMenu || wrapper.querySelector('.searchable-select-menu');
            if (!wrapper.contains(event.target) && (!menu || !menu.contains(event.target))) {
                if (menu && !menu.hidden) { menu.hidden = true; select?._searchableSync?.(); }
            }
        });
    });
    const syncFormSelects = () => form.querySelectorAll('select').forEach(select => select._searchableSync?.());
    const syncAvailablePaguSubcategories = () => {
        if (form.dataset.pageType !== 'pagu_subkategori') return;
        const yearSelect = form.querySelector('[name="tahun_anggaran_id"]');
        const sourceSelect = form.querySelector('[name="jenis_sumber_dana"]');
        const subcategorySelect = form.querySelector('[name="sub_kategori_rkbu_id"]');
        if (!yearSelect || !sourceSelect || !subcategorySelect) return;

        const selectedYear = yearSelect.value;
        const selectedSource = sourceSelect.value;
        const selectedSubcategory = subcategorySelect.value;
        const isEditing = methodField.value.toUpperCase() === 'PUT';
        const originalScope = form.dataset.originalPaguScope || '';
        const selectedScope = selectedYear && selectedSource ? `${selectedYear}::${selectedSource}` : '';

        [...subcategorySelect.options].forEach(option => {
            if (!option.value) return;
            const usedScopes = (option.dataset.usedScopes || '').split('|').filter(Boolean);
            const alreadyHasPagu = selectedScope && usedScopes.includes(selectedScope);
            const isCurrentRecord = isEditing && originalScope === selectedScope && option.value === selectedSubcategory;
            option.hidden = alreadyHasPagu && !isCurrentRecord;
        });

        if (selectedSubcategory && subcategorySelect.options[subcategorySelect.selectedIndex]?.hidden) {
            subcategorySelect.value = '';
        }

        subcategorySelect._searchableSync?.();
    };
    form.querySelector('[name="tahun_anggaran_id"]')?.addEventListener('change', syncAvailablePaguSubcategories);
    form.querySelector('[name="jenis_sumber_dana"]')?.addEventListener('change', syncAvailablePaguSubcategories);
    syncAvailablePaguSubcategories();
    const paguAmountInput = form.querySelector('[data-pagu-amount]');
    const paguAmountValue = form.querySelector('[data-pagu-amount-value]');
    const formatPaguAmount = amount => `Rp ${new Intl.NumberFormat('id-ID', { maximumFractionDigits: 2 }).format(amount)}`;
    const formatPaguInput = amount => new Intl.NumberFormat('id-ID', { maximumFractionDigits: 2 }).format(amount);
    const parsePaguInput = value => {
        const cleaned = value.trim().replace(/\s/g, '').replace(/[^\d.,]/g, '');
        if (!cleaned) return null;
        const lastSeparator = Math.max(cleaned.lastIndexOf('.'), cleaned.lastIndexOf(','));
        const fractionDigits = lastSeparator < 0 ? 0 : cleaned.length - lastSeparator - 1;
        const hasDecimal = fractionDigits > 0 && fractionDigits <= 2;
        const integer = (hasDecimal ? cleaned.slice(0, lastSeparator) : cleaned).replace(/[.,]/g, '');
        const fraction = hasDecimal ? `.${cleaned.slice(lastSeparator + 1)}` : '';
        const amount = Number(`${integer || '0'}${fraction}`);
        return Number.isFinite(amount) ? amount : null;
    };
    const currentPaguAmount = () => Number(paguAmountValue?.value) || 0;
    const updatePaguAmountHelper = () => {
        if (!paguAmountInput) return;
        const amount = currentPaguAmount();
        form.querySelector('[data-pagu-amount-helper]')?.replaceChildren(formatPaguAmount(amount));
    };
    const updatePaguInputDisplay = () => {
        if (!paguAmountInput || !paguAmountValue) return;
        paguAmountInput.value = paguAmountValue.value === '' ? '' : formatPaguInput(Number(paguAmountValue.value) || 0);
    };
    const updatePaguSourceBadge = () => {
        form.querySelectorAll('[data-pagu-source-select]').forEach(select => {
            const badge = select.closest('.pagu-source-field')?.querySelector('[data-pagu-source-badge]');
            if (!badge) return;
            const source = select.value;
            badge.classList.toggle('is-blud', source === 'BLUD');
            badge.classList.toggle('is-non-blud', source === 'Non BLUD');
            badge.textContent = source || 'Belum dipilih';
        });
    };
    const updatePaguBudgetPreview = () => {
        if (form.dataset.pageType !== 'pagu_anggaran') return;
        const year = form.querySelector('[name="tahun_anggaran_id"]');
        const source = form.querySelector('[name="jenis_sumber_dana"]')?.value;
        const option = year?.options[year.selectedIndex];
        const totalKey = source === 'BLUD' ? 'paguBludTotal' : source === 'Non BLUD' ? 'paguNonBludTotal' : '';
        const currentTotal = Number(option?.dataset[totalKey] || 0);
        const proposedAmount = currentPaguAmount();
        const projectedTotal = currentTotal + proposedAmount;
        const currentLabel = form.querySelector('[data-pagu-current-total]');
        const projectedLabel = form.querySelector('[data-pagu-projected-total]');
        const progress = form.querySelector('[data-pagu-progress]');
        if (currentLabel) currentLabel.textContent = formatPaguAmount(currentTotal);
        if (projectedLabel) projectedLabel.textContent = formatPaguAmount(projectedTotal);
        if (progress) progress.style.width = `${projectedTotal ? Math.min(100, Math.round(currentTotal / projectedTotal * 100)) : 0}%`;
    };
    const refreshPaguModal = () => {
        updatePaguSourceBadge();
        updatePaguInputDisplay();
        updatePaguAmountHelper();
        updatePaguBudgetPreview();
        const reason = form.querySelector('[data-pagu-char-count]');
        const count = form.querySelector('[data-pagu-char-count-value]');
        if (reason && count) count.textContent = String(reason.value.length);
    };
    paguAmountInput?.addEventListener('input', () => {
        const amount = parsePaguInput(paguAmountInput.value);
        if (paguAmountValue) paguAmountValue.value = amount === null ? '' : String(amount);
        updatePaguAmountHelper();
        updatePaguBudgetPreview();
    });
    paguAmountInput?.addEventListener('blur', updatePaguInputDisplay);
    form.querySelectorAll('[data-pagu-source-select], [name="tahun_anggaran_id"]').forEach(select => select.addEventListener('change', () => {
        updatePaguSourceBadge();
        updatePaguBudgetPreview();
    }));
    form.querySelector('[data-pagu-char-count]')?.addEventListener('input', event => {
        const count = form.querySelector('[data-pagu-char-count-value]');
        if (count) count.textContent = String(event.currentTarget.value.length);
    });
    form.addEventListener('click', event => {
        const addButton = event.target.closest('[data-pagu-amount-add]');
        const resetButton = event.target.closest('[data-pagu-amount-reset]');
        if (!paguAmountInput || !paguAmountValue || (!addButton && !resetButton)) return;
        const current = currentPaguAmount();
        const nextAmount = resetButton ? null : Math.round((current + Number(addButton.dataset.paguAmountAdd)) * 100) / 100;
        paguAmountValue.value = nextAmount === null ? '' : String(nextAmount);
        paguAmountInput.value = nextAmount === null ? '' : formatPaguInput(nextAmount);
        paguAmountInput.dispatchEvent(new Event('input', { bubbles: true }));
    });
    refreshPaguModal();
    form.addEventListener('reset', () => window.setTimeout(() => {
        syncFormSelects();
        refreshPaguModal();
    }, 0));
    const drawer = document.querySelector('#recordDrawer');
    const drawerBody = document.querySelector('#recordDrawerBody');
    const drawerTitle = document.querySelector('#recordDrawerTitle');
    const drawerSubtitle = document.querySelector('#recordDrawerSubtitle');
    const drawerEdit = document.querySelector('#drawerEditButton');
    let selectedEditButton = null;

    const setOpen = open => {
        modal.hidden = !open;
        document.body.classList.toggle('user-modal-open', open);
        if (open) window.setTimeout(() => modal.querySelector('input:not([type=hidden]), select')?.focus(), 40);
    };
    const clearForm = () => {
        form.reset();
        if (paguAmountInput && paguAmountValue) { paguAmountInput.value = ''; paguAmountValue.value = ''; }
        imagePreviewWrappers.forEach(wrapper => { delete wrapper.dataset.savedUrl; clearImagePreview(wrapper); });
        form.action = form.dataset.storeUrl;
        methodField.value = '';
        idField.value = '';
        form.dataset.validationId = '';
        delete form.dataset.originalPaguScope;
        form.querySelectorAll('input[name="roles[]"]').forEach(input => { input.checked = false; });
        form.querySelector('[name="parent_id"]')?.querySelectorAll('option').forEach(option => { option.disabled = false; });
        form.querySelectorAll('select').forEach(select => {
            if (select.dataset.createDefault) select.value = select.dataset.createDefault;
            else if ([...select.options].some(option => option.value === '')) select.value = '';
        });
        if (form.querySelector('[name="status_user"]')) form.querySelector('[name="status_user"]').value = 'aktif';
        if (form.querySelector('[name="status_edit"]')) form.querySelector('[name="status_edit"]').value = 'aktif';
        form.querySelectorAll('[data-status-toggle]').forEach(toggle => { toggle.checked = true; });
        if (form.querySelector('[name="is_active"]')) form.querySelector('[name="is_active"]').value = '1';
        if (form.querySelector('[name="urutan"]')) form.querySelector('[name="urutan"]').value = '1';
        if (form.querySelector('[name="alasan"]')) form.querySelector('[name="alasan"]').required = false;
        syncAvailablePaguSubcategories();
        syncFormSelects();
        refreshPaguModal();
        if (password) { password.required = form.dataset.pageType === 'users'; password.value = ''; }
        if (passwordConfirmation) { passwordConfirmation.required = form.dataset.pageType === 'users'; passwordConfirmation.value = ''; }
        if (passwordHint) passwordHint.textContent = 'wajib untuk akun baru';
        title.textContent = form.dataset.pageType === 'users' ? 'Tambah Data User Baru' : (form.dataset.addLabel || 'Tambah data');
        description.textContent = form.dataset.pageType === 'users' ? 'Konfigurasi identitas kepegawaian dan kewenangan RBAC Si-Penguin.' : 'Isi data yang diperlukan, lalu simpan perubahan.';
        submitText.textContent = form.dataset.pageType === 'users' ? 'Simpan Pengguna' : 'Simpan data';
    };
    const openCreate = () => {
        clearForm();
        setOpen(true);
    };
    const fillForm = record => {
        form.querySelector('[name="parent_id"]')?.querySelectorAll('option').forEach(option => {
            option.disabled = option.value !== '' && option.value === String(record.id);
        });
        Object.entries(record).forEach(([key, value]) => {
            if (key === 'id' || key === 'roles') return;
            const input = form.elements.namedItem(key);
            if (!input) return;
            if (key === 'is_active') input.value = value ? '1' : '0';
            else if (form.dataset.pageType === 'workflow_steps' && ['is_required', 'is_pptk_step'].includes(key)) input.value = value === true || value === 1 || value === '1' ? '1' : '0';
            else input.value = value ?? '';
        });
        if (form.dataset.pageType === 'pagu_subkategori') {
            form.dataset.originalPaguScope = `${record.tahun_anggaran_id ?? ''}::${record.jenis_sumber_dana ?? ''}`;
        }
        form.querySelectorAll('[data-status-toggle]').forEach(toggle => {
            const target = form.querySelector(`[name="${toggle.dataset.statusToggle}"]`);
            toggle.checked = target?.value === 'aktif';
        });
        if (Array.isArray(record.roles)) {
            const roles = new Set(record.roles.map(String));
            form.querySelectorAll('input[name="roles[]"]').forEach(input => { input.checked = roles.has(input.value); });
        }
        syncAvailablePaguSubcategories();
        syncFormSelects();
        refreshPaguModal();
        setSavedImagePreviews(record._image_previews || {});
        if (password) { password.required = false; password.value = ''; }
        if (passwordConfirmation) { passwordConfirmation.required = false; passwordConfirmation.value = ''; }
        if (passwordHint) passwordHint.textContent = 'opsional saat edit';
        if (form.querySelector('[name="alasan"]')) form.querySelector('[name="alasan"]').required = form.dataset.editRequiresReason === '1';
    };
    const openEdit = button => {
        clearForm();
        let record;
        try { record = JSON.parse(button.dataset.record || '{}'); }
        catch { return; }
        if (!record.id) return;
        form.action = button.dataset.editUrl || form.dataset.updateUrlTemplate.replace('__ID__', encodeURIComponent(record.id));
        methodField.value = 'PUT';
        idField.value = record.id;
        form.dataset.validationId = record.id;
        fillForm(record);
        const userRecord = form.dataset.pageType === 'users';
        title.textContent = userRecord ? `Edit Data User${record.nama ? ` · ${record.nama}` : ''}` : `Edit ${form.dataset.recordLabel || 'data'}`;
        description.textContent = 'Perbarui informasi dengan data yang benar.';
        submitText.textContent = form.dataset.pageType === 'users' ? 'Simpan Pengguna' : 'Simpan perubahan';
        setOpen(true);
    };
    const closeDrawer = () => {
        if (!drawer) return;
        drawer.hidden = true;
        document.body.classList.remove('user-drawer-open');
        selectedEditButton = null;
    };
    const openDetail = button => {
        if (!drawer || !drawerBody) return;
        let record;
        try { record = JSON.parse(button.dataset.record || '{}'); }
        catch { return; }
        const data = record.detail && typeof record.detail === 'object' ? record.detail : {};
        const headline = data['Nama lengkap'] || data['Nama jabatan'] || data['Nama unit'] || data['Nama role'] || data['Nama fase'] || data['Nama Barang'] || data['Uraian 1'] || data['Uraian 2'] || data['Tahun Anggaran'] || data['Kode Komponen'] || data['Persentase PPN'] || data['Pejabat'] || Object.values(data).find(value => typeof value === 'string' && value.trim()) || 'Detail data';
        drawerTitle.textContent = headline;
        drawerSubtitle.textContent = `Informasi ${form.dataset.recordLabel || 'data'} yang tersimpan`;
        drawerBody.replaceChildren();
        Object.entries(data).forEach(([label, value]) => {
            const item = document.createElement('div');
            item.className = 'user-detail-item';
            const caption = document.createElement('span');
            caption.textContent = label;
            const content = document.createElement('strong');
            content.textContent = value === null || value === '' ? '—' : String(value);
            item.append(caption, content);
            drawerBody.append(item);
        });
        selectedEditButton = button.closest('tr')?.querySelector('.edit-record') || null;
        drawer.hidden = false;
        document.body.classList.add('user-drawer-open');
    };

    document.querySelector('[data-open-create]')?.addEventListener('click', openCreate);
    form.addEventListener('click', event => {
        const button = event.target.closest('[data-step-adjust]');
        if (!button || form.dataset.pageType !== 'workflow_steps') return;
        const input = form.querySelector('[name="step_order"]');
        if (!input) return;
        const minimum = Number(input.min) || 1;
        const maximum = Number(input.max) || Number.POSITIVE_INFINITY;
        const current = Number(input.value) || minimum;
        input.value = String(Math.min(maximum, Math.max(minimum, current + Number(button.dataset.stepAdjust))));
        input.dispatchEvent(new Event('input', { bubbles: true }));
    });
    document.querySelectorAll('[data-status-toggle]').forEach(toggle => toggle.addEventListener('change', () => {
        const target = form.querySelector(`[name="${toggle.dataset.statusToggle}"]`);
        if (target) target.value = toggle.checked ? 'aktif' : 'nonaktif';
    }));
    document.querySelectorAll('[data-close-modal]').forEach(button => button.addEventListener('click', () => setOpen(false)));
    document.querySelectorAll('[data-close-drawer]').forEach(button => button.addEventListener('click', closeDrawer));
    drawer?.addEventListener('click', event => { if (event.target === drawer) closeDrawer(); });
    drawerEdit?.addEventListener('click', () => { if (selectedEditButton) openEdit(selectedEditButton); closeDrawer(); });
    modal.addEventListener('click', event => { if (event.target === modal) setOpen(false); });
    tableBody.addEventListener('click', event => {
        const button = event.target.closest('.edit-record');
        if (button) openEdit(button);
        const accessButton = event.target.closest('.access-edit');
        if (accessButton) {
            openEdit(accessButton);
            window.setTimeout(() => document.querySelector('#userRoleSection')?.scrollIntoView({ behavior: 'smooth', block: 'start' }), 150);
        }
        const detailButton = event.target.closest('.detail-record');
        if (detailButton) openDetail(detailButton);
    });
    tableBody.addEventListener('submit', async event => {
        if (!event.target.matches('[data-delete-form]')) return;
        const verb = event.target.dataset.actionLabel || 'hapus data';
        const name = event.target.closest('tr')?.querySelector('td strong')?.textContent?.trim();
        const subject = name ? `“${name}”` : 'data ini';
        const deleteForm = event.target;
        if (deleteForm.dataset.confirmed === '1') { delete deleteForm.dataset.confirmed; return; }
        event.preventDefault();
        const accepted = await askForConfirmation({
            title: verb === 'nonaktifkan penugasan' ? 'Nonaktifkan penugasan?' : 'Hapus data?',
            message: `Yakin ingin ${verb} ${subject}? Aksi ini tidak dapat dibatalkan.`,
            accept: verb === 'nonaktifkan penugasan' ? 'Ya, nonaktifkan' : 'Ya, hapus data',
            danger: true,
        });
        if (accepted) {
            deleteForm.dataset.confirmed = '1';
            deleteForm.requestSubmit(event.submitter);
        }
    });
    form.addEventListener('submit', async event => {
        if (password && passwordConfirmation) {
            passwordConfirmation.required = password.required || password.value.length > 0;
            passwordConfirmation.setCustomValidity(password.value && password.value !== passwordConfirmation.value ? 'Konfirmasi password belum cocok.' : '');
        }
        if (!form.checkValidity()) { event.preventDefault(); form.reportValidity(); return; }
        const roles = form.querySelectorAll('input[name="roles[]"]');
        if (roles.length && ![...roles].some(input => input.checked)) {
            event.preventDefault();
            roles[0].focus();
            window.alert('Pilih minimal satu role untuk pengguna.');
            return;
        }
        if (form.dataset.confirmed === '1') { delete form.dataset.confirmed; return; }
        event.preventDefault();
        const isUser = form.dataset.pageType === 'users';
        const accepted = await askForConfirmation({
            title: form.dataset.validationId ? 'Simpan perubahan?' : 'Tambahkan data?',
            message: isUser ? 'Pastikan identitas, role, dan status akses pengguna sudah benar.' : 'Pastikan data yang akan disimpan sudah benar.',
            accept: form.dataset.validationId ? 'Ya, simpan perubahan' : (isUser ? 'Ya, simpan pengguna' : 'Ya, simpan data'),
        });
        if (accepted) {
            form.dataset.confirmed = '1';
            form.requestSubmit();
        }
    });
    passwordConfirmation?.addEventListener('input', () => {
        passwordConfirmation.setCustomValidity(password?.value && password.value !== passwordConfirmation.value ? 'Konfirmasi password belum cocok.' : '');
    });
    const filterRows = () => {
        const term = search?.value?.trim().toLocaleLowerCase('id') || '';
        const status = statusFilter?.value || '';
        const unit = unitFilter?.value || '';
        const role = roleFilter?.value || '';
        const editStatus = editFilter?.value || '';
        matchingRows = [...tableBody.querySelectorAll('[data-search-row]')].filter(row => {
            const matches = row.textContent.toLocaleLowerCase('id').includes(term)
                && (!status || row.dataset.recordStatus === status)
                && (!unit || row.dataset.unitId === unit)
                && (!role || row.dataset.roleIds.split(',').includes(role))
                && (!editStatus || row.dataset.editStatus === editStatus)
                && (!activePaguSource || row.dataset.fundingSource === activePaguSource)
                && (!yearFilter?.value || row.dataset.yearId === yearFilter.value);
            return matches;
        });
        currentPage = 1;
        renderPage();
    };
    const positionMapSearch = document.querySelector('[data-position-map-search]');
    const filterPositionMappings = () => {
        if (!positionMapSearch) return;
        const term = positionMapSearch.value.trim().toLocaleLowerCase('id');
        let visibleMappings = 0;
        let visiblePositions = 0;
        document.querySelectorAll('[data-position-map-group]').forEach(group => {
            const positionName = group.querySelector('.position-mapping-title')?.textContent?.toLocaleLowerCase('id') || '';
            const matchesPosition = term !== '' && positionName.includes(term);
            let groupVisible = false;
            const rows = [...group.querySelectorAll('[data-position-map-row]')];
            rows.forEach(row => {
                const visible = term === '' || matchesPosition || row.textContent.toLocaleLowerCase('id').includes(term);
                row.hidden = !visible;
                if (visible) { visibleMappings += 1; groupVisible = true; }
            });
            group.hidden = !groupVisible;
            if (groupVisible) visiblePositions += 1;
        });
        const summary = document.querySelector('[data-position-map-summary]');
        if (summary) summary.textContent = `${new Intl.NumberFormat('id-ID').format(visibleMappings)} pemetaan · ${new Intl.NumberFormat('id-ID').format(visiblePositions)} jabatan`;
    };
    positionMapSearch?.addEventListener('input', filterPositionMappings);
    filterPositionMappings();
    const renderPage = () => {
        const sizeValue = pageSizeControl?.value || '10';
        const pageSize = sizeValue === 'all' ? Math.max(matchingRows.length, 1) : Number(sizeValue);
        const pageCount = Math.max(1, Math.ceil(matchingRows.length / pageSize));
        currentPage = Math.min(currentPage, pageCount);
        const startIndex = (currentPage - 1) * pageSize;
        const pageRows = matchingRows.slice(startIndex, startIndex + pageSize);
        const pageRowSet = new Set(pageRows);
        tableBody.querySelectorAll('[data-search-row]').forEach(row => { row.hidden = !pageRowSet.has(row); });
        pageRows.forEach((row, index) => {
            const number = row.querySelector('.user-row-number');
            if (number) number.textContent = String(startIndex + index + 1);
        });
        if (visibleRows) visibleRows.textContent = new Intl.NumberFormat('id-ID').format(matchingRows.length);
        if (rangeStart) rangeStart.textContent = matchingRows.length ? new Intl.NumberFormat('id-ID').format(startIndex + 1) : '0';
        if (rangeEnd) rangeEnd.textContent = new Intl.NumberFormat('id-ID').format(Math.min(startIndex + pageRows.length, matchingRows.length));
        const pageSizeSummary = document.querySelector('#pageSizeSummary');
        if (pageSizeSummary) pageSizeSummary.textContent = sizeValue === 'all' ? 'semua per halaman' : `${sizeValue} per halaman`;
        if (noResults) noResults.hidden = matchingRows.length !== 0 || tableBody.querySelectorAll('[data-search-row]').length === 0;
        if (pageNumbers) {
            pageNumbers.replaceChildren();
            const from = Math.max(1, Math.min(currentPage - 2, pageCount - 4));
            const to = Math.min(pageCount, from + 4);
            for (let page = from; page <= to; page += 1) {
                const button = document.createElement('button');
                button.type = 'button';
                button.textContent = String(page);
                button.classList.toggle('is-current', page === currentPage);
                button.setAttribute('aria-current', page === currentPage ? 'page' : 'false');
                button.addEventListener('click', () => { currentPage = page; renderPage(); });
                pageNumbers.append(button);
            }
        }
        const previous = document.querySelector('#previousPage');
        const next = document.querySelector('#nextPage');
        if (previous) previous.disabled = currentPage <= 1 || matchingRows.length === 0;
        if (next) next.disabled = currentPage >= pageCount || matchingRows.length === 0;
        const selectAll = document.querySelector('#selectAllRows');
        if (selectAll) selectAll.checked = pageRows.length > 0 && pageRows.every(row => row.querySelector('.row-select')?.checked);
    };
    search?.addEventListener('input', filterRows);
    paguSourceTabs.forEach(tab => tab.addEventListener('click', () => {
        activePaguSource = tab.dataset.paguSourceTab || '';
        paguSourceTabs.forEach(item => {
            const selected = item === tab;
            item.classList.toggle('is-active', selected);
            item.setAttribute('aria-selected', selected ? 'true' : 'false');
        });
        filterRows();
    }));
    statusFilter?.addEventListener('change', filterRows);
    unitFilter?.addEventListener('change', filterRows);
    roleFilter?.addEventListener('change', filterRows);
    editFilter?.addEventListener('change', filterRows);
    yearFilter?.addEventListener('change', () => {
        const serverFiltered = document.querySelector('#userAdminPage')?.dataset.serverYearFilter === '1';
        if (!serverFiltered) { filterRows(); return; }
        const url = new URL(window.location.href);
        if (yearFilter.value) url.searchParams.set('tahun_anggaran_id', yearFilter.value);
        else url.searchParams.delete('tahun_anggaran_id');
        window.location.assign(url.toString());
    });
    pageSizeControl?.addEventListener('change', () => { currentPage = 1; renderPage(); });
    document.querySelector('#previousPage')?.addEventListener('click', () => { currentPage = Math.max(1, currentPage - 1); renderPage(); });
    document.querySelector('#nextPage')?.addEventListener('click', () => { currentPage += 1; renderPage(); });
    tableBody.addEventListener('change', event => {
        if (event.target.matches('.row-select')) renderPage();
    });
    document.querySelector('#selectAllRows')?.addEventListener('change', event => {
        const visible = [...tableBody.querySelectorAll('[data-search-row]')].filter(row => !row.hidden);
        visible.forEach(row => { const checkbox = row.querySelector('.row-select'); if (checkbox) checkbox.checked = event.target.checked; });
        updateBulkToolbar();
        renderPage();
    });
    const updateBulkToolbar = () => {
        if (!bulkForm) return;
        const selected = [...tableBody.querySelectorAll('.row-select:checked')];
        bulkForm.hidden = selected.length === 0;
        const count = document.querySelector('#bulkSelectedCount');
        if (count) count.textContent = `${new Intl.NumberFormat('id-ID').format(selected.length)} dipilih`;
        bulkForm.querySelectorAll('input[name="user_ids[]"]').forEach(input => input.remove());
        selected.forEach(checkbox => {
            const input = document.createElement('input');
            input.type = 'hidden';
            input.name = 'user_ids[]';
            input.value = checkbox.closest('tr').dataset.userId || '';
            bulkForm.append(input);
        });
    };
    tableBody.addEventListener('change', event => {
        if (event.target.matches('.row-select')) updateBulkToolbar();
    });
    const submitBulkAction = async action => {
        if (!bulkForm) return;
        const selectedCount = bulkForm.querySelectorAll('input[name="user_ids[]"]').length;
        if (!selectedCount) return;
        let roleId = '';
        if (action === 'roles') {
            if (!bulkRoleSelect?.value) {
                bulkRoleSelect?.focus();
                window.alert('Pilih perubahan role yang akan diterapkan terlebih dahulu.');
                return;
            }
            [action, roleId] = bulkRoleSelect.value.split('|');
        }
        let confirmOptions = null;
        if (action === 'add_role') confirmOptions = { title: 'Tambahkan role?', message: `Role yang dipilih akan ditambahkan pada ${selectedCount} pengguna.`, accept: 'Ya, tambahkan role' };
        if (action === 'replace_roles') confirmOptions = { title: 'Ganti semua role?', message: `Seluruh role pada ${selectedCount} pengguna akan diganti dengan role yang dipilih.`, accept: 'Ya, ganti role', danger: true };
        if (action === 'remove_role') confirmOptions = { title: 'Cabut role terpilih?', message: `Role yang dipilih akan dicabut dari ${selectedCount} pengguna.`, accept: 'Ya, cabut role', danger: true };
        if (action === 'delete') confirmOptions = { title: 'Hapus pengguna terpilih?', message: `Hapus ${selectedCount} pengguna? Data yang masih memiliki relasi akan ditolak oleh sistem.`, accept: 'Ya, hapus pengguna', danger: true };
        if (action === 'activate') confirmOptions = { title: 'Aktifkan pengguna?', message: `${selectedCount} pengguna terpilih akan diaktifkan.`, accept: 'Ya, aktifkan' };
        if (action === 'deactivate') confirmOptions = { title: 'Nonaktifkan pengguna?', message: `${selectedCount} pengguna terpilih tidak dapat masuk setelah dinonaktifkan.`, accept: 'Ya, nonaktifkan', danger: true };
        if (confirmOptions && !await askForConfirmation(confirmOptions)) return;
        if (['add_role', 'replace_roles', 'remove_role'].includes(action) && !roleId) {
            bulkRoleSelect?.focus();
            window.alert('Role yang dipilih tidak valid.');
            return;
        }
        bulkActionField.value = action;
        if (['add_role', 'replace_roles', 'remove_role'].includes(action)) {
            let roleInput = bulkForm.querySelector('[name="role_id"]');
            if (!roleInput) {
                roleInput = document.createElement('input');
                roleInput.type = 'hidden';
                roleInput.name = 'role_id';
                bulkForm.append(roleInput);
            }
            roleInput.value = roleId;
        }
        bulkForm.requestSubmit();
    };
    document.querySelector('#bulkApplyRole')?.addEventListener('click', () => submitBulkAction('roles'));
    document.querySelectorAll('[data-bulk-action]').forEach(button => button.addEventListener('click', () => submitBulkAction(button.dataset.bulkAction)));
    document.querySelector('#clearSelection')?.addEventListener('click', () => {
        tableBody.querySelectorAll('.row-select').forEach(input => { input.checked = false; });
        const selectAll = document.querySelector('#selectAllRows'); if (selectAll) selectAll.checked = false;
        updateBulkToolbar();
    });
    document.querySelector('[data-reset-filters]')?.addEventListener('click', () => {
        [search, statusFilter, unitFilter, roleFilter, editFilter, yearFilter].forEach(control => {
            if (!control) return;
            control.value = '';
            control.dispatchEvent(new Event('change', { bubbles: true }));
            control._searchableSync?.();
        });
        document.querySelectorAll('.row-select').forEach(input => { input.checked = false; });
        const selectAll = document.querySelector('#selectAllRows'); if (selectAll) selectAll.checked = false;
        updateBulkToolbar();
        filterRows();
        document.querySelector('.user-export-menu')?.removeAttribute('open');
    });
    document.querySelector('[data-export-csv]')?.addEventListener('click', () => {
        const selected = [...tableBody.querySelectorAll('.row-select:checked')].map(input => input.closest('tr'));
        const rows = selected.length ? selected : matchingRows;
        const headers = [...document.querySelectorAll('.user-table thead th')].slice(2, -1).map(cell => cell.textContent.trim());
        const lines = [headers, ...rows.map(row => [...row.cells].slice(2, -1).map(cell => cell.innerText.trim().replace(/\s+/g, ' ')))];
        const csv = '\uFEFF' + lines.map(line => line.map(value => `"${String(value).replace(/"/g, '""')}"`).join(',')).join('\r\n');
        const link = document.createElement('a');
        link.href = URL.createObjectURL(new Blob([csv], { type: 'text/csv;charset=utf-8' }));
        link.download = `${form.dataset.pageType}-data.csv`;
        link.click();
        const downloadUrl = link.href;
        window.setTimeout(() => URL.revokeObjectURL(downloadUrl), 1000);
        document.querySelector('.user-export-menu')?.removeAttribute('open');
    });
    document.querySelector('[data-print-page]')?.addEventListener('click', () => window.print());
    document.addEventListener('keydown', event => {
        if (event.key === 'Escape' && confirmDialog && !confirmDialog.hidden) closeConfirmation(false);
        else if (event.key === 'Escape' && drawer && !drawer.hidden) closeDrawer();
        else if (event.key === 'Escape' && !modal.hidden) setOpen(false);
    });

    form.dataset.pageType = document.querySelector('#userAdminPage')?.dataset.pageType || '';
    form.dataset.addLabel = document.querySelector('#userAdminPage')?.dataset.addLabel || 'Tambah data';
    form.dataset.recordLabel = document.querySelector('#userAdminPage')?.dataset.recordLabel || 'data';
    filterRows();
    if (form.dataset.validationId) {
        const recordButton = [...tableBody.querySelectorAll('.edit-record')].find(button => {
            try { return String(JSON.parse(button.dataset.record || '{}').id) === String(form.dataset.validationId); }
            catch { return false; }
        });
        if (recordButton) {
            try { setSavedImagePreviews(JSON.parse(recordButton.dataset.record || '{}')._image_previews || {}); }
            catch { setSavedImagePreviews({}); }
        }
        form.action = form.dataset.updateUrlTemplate.replace('__ID__', encodeURIComponent(form.dataset.validationId));
        methodField.value = 'PUT';
        idField.value = form.dataset.validationId;
        title.textContent = form.dataset.pageType === 'users' ? 'Edit Data User' : `Edit ${form.dataset.recordLabel}`;
        description.textContent = 'Periksa kembali isian yang belum valid.';
        submitText.textContent = form.dataset.pageType === 'users' ? 'Simpan Pengguna' : 'Simpan perubahan';
        if (password) password.required = false;
        if (form.querySelector('[name="alasan"]')) form.querySelector('[name="alasan"]').required = form.dataset.editRequiresReason === '1';
        if (passwordHint) passwordHint.textContent = 'opsional saat edit';
        setOpen(true);
    } else if (form.dataset.hasErrors === '1') {
        title.textContent = form.dataset.pageType === 'users' ? 'Tambah Data User Baru' : form.dataset.addLabel;
        description.textContent = 'Periksa kembali isian yang belum valid.';
        if (password) password.required = form.dataset.pageType === 'users';
        if (passwordConfirmation) passwordConfirmation.required = form.dataset.pageType === 'users';
        setOpen(true);
    }
});
