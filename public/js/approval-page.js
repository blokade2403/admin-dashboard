document.addEventListener('DOMContentLoaded', () => {
    const app = document.querySelector('#approvalApp');
    if (!app) return;
    const state = { start: 0, length: 10, total: 0, filtered: 0, draw: 0, busy: false, selected: new Set(), rowMeta: new Map(), taggingMode: 'filter', activeId: null, activeUrls: {}, action: null, searchTimer: null };
    const rowsNode = document.querySelector('#approvalRows');
    const params = ['#filterUnit', '#filterModule', '#filterSource', '#filterSubactivity', '#filterTagging', '#filterSubcategory', '#filterStatus'];
    const csrf = document.querySelector('meta[name="csrf-token"]')?.content || '';
    const numberFormat = new Intl.NumberFormat('id-ID');
    const money = value => `Rp ${numberFormat.format(Math.round(Number(value) || 0))}`;
    const statusLabels = { pending: 'Menunggu', approved: 'Disetujui', rejected: 'Ditolak', revision: 'Perlu revisi' };
    const statusClass = { pending: 'pending', approved: 'approved', rejected: 'rejected', revision: 'revision' };
    const parseMarkup = value => new DOMParser().parseFromString(String(value || ''), 'text/html');
    const filterSelects = [
        { id: 'filterUnit', all: 'Semua unit kerja', key: 'units' },
        { id: 'filterSource', all: 'Semua sumber dana', key: 'sources', includeMissing: true },
        { id: 'filterSubactivity', all: 'Semua sub kegiatan', key: 'subactivities' },
        { id: 'filterTagging', all: 'Semua status tagging', key: 'taggingStatuses' },
        { id: 'filterSubcategory', all: 'Semua subkategori', key: 'subcategories' },
        { id: 'filterStatus', all: 'Semua status', key: 'approvalStatuses' },
    ];
    const searchableSelects = new Map();
    const enhanceSelect = select => {
        if (searchableSelects.has(select.id)) return searchableSelects.get(select.id);
        const wrapper = document.createElement('div'); wrapper.className = 'approval-select2';
        const input = document.createElement('input'); input.type = 'search'; input.autocomplete = 'off'; input.placeholder = select.options[select.selectedIndex]?.text || 'Pilih...';
        input.setAttribute('role', 'combobox'); input.setAttribute('aria-autocomplete', 'list'); input.setAttribute('aria-expanded', 'false');
        input.setAttribute('aria-label', select.closest('label')?.querySelector('span')?.textContent?.trim() || 'Cari pilihan');
        const list = document.createElement('div'); list.className = 'approval-select2-options'; list.setAttribute('role', 'listbox');
        select.parentNode.insertBefore(wrapper, select); wrapper.append(input, select); document.body.append(list); select.tabIndex = -1;
        let suppressFocusOpen = false;
        const focusInputSilently = () => {
            if (document.activeElement === input) return;
            suppressFocusOpen = true;
            input.focus();
            window.setTimeout(() => { suppressFocusOpen = false; }, 0);
        };
        const close = () => { wrapper.classList.remove('is-open'); list.classList.remove('is-open'); input.setAttribute('aria-expanded', 'false'); };
        const sync = () => { input.value = select.options[select.selectedIndex]?.text || ''; };
        const positionList = () => {
            const rect = input.getBoundingClientRect();
            if (!rect.width && !rect.height) return;
            const minWidth = select.closest('#taggingModal') ? Math.min(460, window.innerWidth - 24) : rect.width;
            const width = Math.max(rect.width, minWidth);
            const left = Math.max(12, Math.min(rect.left, window.innerWidth - width - 12));
            const spaceBelow = window.innerHeight - rect.bottom - 12;
            const spaceAbove = rect.top - 12;
            const openUpward = spaceBelow < 180 && spaceAbove > spaceBelow;
            const availableSpace = Math.max(100, (openUpward ? spaceAbove : spaceBelow) - 5);
            list.style.maxHeight = `${Math.min(270, Math.round(window.innerHeight * 0.45), availableSpace)}px`;
            list.style.width = `${width}px`;
            const height = list.offsetHeight;
            const top = openUpward
                ? Math.max(8, rect.top - height - 5)
                : Math.max(8, Math.min(rect.bottom + 5, window.innerHeight - height - 8));
            list.style.left = `${left}px`;
            list.style.top = `${top}px`;
        };
        const render = term => {
            list.replaceChildren();
            const search = (term || '').trim().toLocaleLowerCase();
            [...select.options].filter(option => !option.disabled && option.text.toLocaleLowerCase().includes(search)).forEach(option => {
                const item = document.createElement('button'); item.type = 'button'; item.className = 'approval-select2-option'; item.textContent = option.text;
                item.setAttribute('role', 'option'); item.setAttribute('aria-selected', option.selected ? 'true' : 'false');
                item.addEventListener('mousedown', event => event.preventDefault());
                item.addEventListener('click', () => {
                    select.value = option.value; sync(); render(''); close();
                    select.dispatchEvent(new Event('change', { bubbles: true }));
                    focusInputSilently();
                });
                list.append(item);
            });
            if (!list.children.length) { const empty = document.createElement('div'); empty.className = 'approval-select2-empty'; empty.textContent = 'Tidak ada pilihan yang cocok'; list.append(empty); }
        };
        const open = (term = '') => {
            searchableSelects.forEach(other => { if (other.list !== list) { other.close(); other.sync(); } });
            render(term);
            wrapper.classList.add('is-open');
            list.classList.add('is-open');
            input.setAttribute('aria-expanded', 'true');
            positionList();
        };
        const closeIfFocusOutside = () => {
            window.setTimeout(() => {
                const active = document.activeElement;
                if (!wrapper.contains(active) && !list.contains(active)) { close(); sync(); }
            }, 0);
        };
        list.addEventListener('mousedown', event => event.preventDefault());
        list.addEventListener('focusout', closeIfFocusOutside);
        list.addEventListener('keydown', event => {
            if (event.key === 'Escape') { close(); sync(); focusInputSilently(); return; }
            if (event.key === 'ArrowDown' || event.key === 'ArrowUp') {
                const options = [...list.querySelectorAll('.approval-select2-option')];
                const index = options.indexOf(document.activeElement);
                if (index === -1) return;
                event.preventDefault();
                if (event.key === 'ArrowDown' && index < options.length - 1) options[index + 1].focus();
                if (event.key === 'ArrowUp') {
                    if (index > 0) options[index - 1].focus();
                    else focusInputSilently();
                }
            }
        });
        input.addEventListener('focus', () => {
            if (suppressFocusOpen) { suppressFocusOpen = false; return; }
            if (!wrapper.classList.contains('is-open')) input.value = '';
            open();
        });
        input.addEventListener('click', () => {
            if (!wrapper.classList.contains('is-open')) { input.value = ''; open(); }
            else open(input.value);
        });
        input.addEventListener('input', () => open(input.value));
        input.addEventListener('blur', closeIfFocusOutside);
        input.addEventListener('keydown', event => {
            if (event.key === 'Escape') { close(); sync(); }
            if (event.key === 'ArrowDown') { event.preventDefault(); open(wrapper.classList.contains('is-open') ? input.value : ''); list.querySelector('.approval-select2-option')?.focus(); }
            if (event.key === 'Enter' && wrapper.classList.contains('is-open')) { event.preventDefault(); list.querySelector('.approval-select2-option')?.click(); }
        });
        select.addEventListener('change', () => { sync(); render(''); });
        document.addEventListener('click', event => { if (!wrapper.contains(event.target) && !list.contains(event.target)) { close(); sync(); } });
        window.addEventListener('resize', () => { if (list.classList.contains('is-open')) positionList(); });
        document.addEventListener('scroll', event => { if (list.classList.contains('is-open') && event.target !== list) positionList(); }, { passive: true, capture: true });
        const api = { wrapper, input, list, sync, render, close };
        searchableSelects.set(select.id, api); sync(); return api;
    };
    const syncFilterOptions = options => {
        if (!options) return;
        filterSelects.forEach(config => {
            const select = document.getElementById(config.id);
            const selected = select.value;
            const entries = [...(options[config.key] || [])];
            if (config.includeMissing && options.hasMissingSource) entries.push({ id: '__none', text: 'Belum ditentukan' });
            select.replaceChildren(new Option(config.all, ''), ...entries.map(item => new Option(item.text, item.id)));
            select.value = entries.some(item => String(item.id) === selected) ? selected : '';
            const enhanced = searchableSelects.get(config.id); if (enhanced) { enhanced.sync(); enhanced.render(''); }
        });
    };
    filterSelects.forEach(config => enhanceSelect(document.getElementById(config.id)));
    const setText = (node, value) => { if (node) node.textContent = value == null || value === '' ? '—' : String(value); };
    const sameOriginUrl = value => {
        if (!value) return null;
        try { const url = new URL(value, window.location.origin); return url.origin === window.location.origin ? url.href : null; }
        catch { return null; }
    };
    const notice = (message, type = 'info') => {
        const box = document.querySelector('#approvalNotice');
        box.textContent = message || 'Permintaan tidak dapat diproses.';
        box.className = `approval-notice is-${type}`;
        box.hidden = false;
        window.clearTimeout(notice.timer);
        notice.timer = window.setTimeout(() => { box.hidden = true; }, 5500);
    };
    const statusBadge = status => {
        const badge = document.createElement('span');
        badge.className = `approval-status status-${statusClass[status] || 'other'}`;
        badge.textContent = statusLabels[status] || (status ? status : 'Status tidak tersedia');
        return badge;
    };
    const createButton = (label, className, handler, disabled = false) => {
        const button = document.createElement('button');
        button.type = 'button'; button.className = className; button.textContent = label; button.disabled = disabled;
        button.addEventListener('click', handler);
        return button;
    };
    const createIconButton = (icon, label, className, handler, disabled = false) => {
        const button = document.createElement('button');
        button.type = 'button'; button.className = className; button.disabled = disabled;
        button.title = label; button.setAttribute('aria-label', label);
        const svg = document.createElementNS('http://www.w3.org/2000/svg', 'svg');
        svg.setAttribute('viewBox', '0 0 24 24'); svg.setAttribute('aria-hidden', 'true');
        const use = document.createElementNS('http://www.w3.org/2000/svg', 'use'); use.setAttribute('href', `#${icon}`); svg.append(use); button.append(svg);
        button.addEventListener('click', handler); return button;
    };
    const createIconLink = (icon, label, url, className, newTab = false) => {
        const link = document.createElement('a');
        link.className = className; link.href = url; link.title = label; link.setAttribute('aria-label', label);
        if (newTab) { link.target = '_blank'; link.rel = 'noopener'; }
        const svg = document.createElementNS('http://www.w3.org/2000/svg', 'svg');
        svg.setAttribute('viewBox', '0 0 24 24'); svg.setAttribute('aria-hidden', 'true');
        const use = document.createElementNS('http://www.w3.org/2000/svg', 'use'); use.setAttribute('href', `#${icon}`); svg.append(use); link.append(svg);
        return link;
    };
    const getActionUrls = row => {
        const doc = parseMarkup(row.action);
        const urls = {};
        ['detail', 'approve', 'revision', 'reject'].forEach(action => {
            const button = doc.querySelector(`.btn-${action}`);
            if (button) urls[action] = sameOriginUrl(button.getAttribute('data-url'));
        });
        if (row.status === 'pending' && app.dataset.isSuperAdmin === '1') {
            ['approve', 'revision', 'reject'].forEach(action => {
                const template = app.dataset[`${action}Template`];
                if (template) urls[action] = sameOriginUrl(template.replace('__APPROVAL_ID__', encodeURIComponent(String(row.id))));
            });
        }
        return urls;
    };
    const buildRow = (row, rowIndex) => {
        const tr = document.createElement('tr');
        const contentDoc = parseMarkup(row.nama_komponen);
        const itemName = contentDoc.querySelector('.card-body .fw-bold.fs-5')?.textContent.trim() || 'Nama komponen tidak tersedia';
        const specification = contentDoc.querySelector('.card-body .text-gray-700.mt-2')?.textContent.replace(/^Spesifikasi \/ Jabatan:\s*/i, '').trim() || '';
        const nomor = contentDoc.querySelector('.badge-light-primary')?.textContent.replace('Nomor RKBU:', '').trim() || '?';
        const module = contentDoc.querySelector('.badge-light-info')?.textContent.trim() || 'RKBU';
        const source = [...contentDoc.querySelectorAll('.badge-light-warning')].map(n => n.textContent.trim()).join(' ? ');
        const untagged = contentDoc.querySelector('.badge-untagged')?.textContent.trim();
        const unitLine = [...contentDoc.querySelectorAll('span')].map(n => n.textContent.trim()).find(t => t.startsWith('(Unit:')) || '';
        const requestor = contentDoc.querySelector('.fw-bolder')?.textContent.trim() || 'Pengusul';
        const validationBlock = [...contentDoc.querySelectorAll('.mb-3')].find(el => el.textContent.includes('Status Validasi'));
        const workflowSteps = validationBlock ? [...validationBlock.querySelectorAll('.badge')].map(el => el.textContent.trim()).filter(Boolean) : [];
        const transferDetails = contentDoc.querySelector('.transfer-package-details');
        const idText = contentDoc.body.textContent.match(/ID\s*:\s*([0-9a-f-]{8,})/i)?.[1] || '';
        const amountDoc = parseMarkup(row.total);
        const transferAmounts = [...amountDoc.querySelectorAll('[data-transfer-amount]')].map(node => node.textContent.trim());
        const totalAmount = transferAmounts.length ? '' : amountDoc.body.textContent.replace(/[^\d.,-]/g, '').trim();
        const checkCell = document.createElement('td'); checkCell.className = 'check-col';
        const checkbox = document.createElement('input'); checkbox.type = 'checkbox'; checkbox.className = 'approval-row-checkbox'; checkbox.value = String(row.id || ''); checkbox.setAttribute('aria-label', `Pilih ${itemName}`);
        state.rowMeta.set(checkbox.value, { status: String(row.status || ''), rkbuId: String(row.rkbu_id || '') });
        const canTagRows = app.dataset.canTag === '1';
        checkbox.checked = state.selected.has(checkbox.value); checkbox.disabled = !canTagRows && row.status !== 'pending';
        checkbox.addEventListener('change', () => { checkbox.checked ? state.selected.add(checkbox.value) : state.selected.delete(checkbox.value); updateBulkBar(); }); checkCell.append(checkbox);
        const numberCell = document.createElement('td'); numberCell.className = 'row-number'; numberCell.textContent = String(state.start + rowIndex + 1);
        const itemCell = document.createElement('td'); itemCell.className = 'approval-item-cell';
        const chips = document.createElement('div'); chips.className = 'approval-item-meta';
        [nomor, module, source, untagged].filter(Boolean).forEach((value, i) => { const chip = document.createElement('span'); chip.className = `meta-chip meta-chip-${i}${i === 3 ? ' meta-chip-untagged' : ''}`; chip.textContent = value; chips.append(chip); });
        const title = document.createElement('strong'); title.textContent = itemName;
        const description = document.createElement('small'); description.className = 'item-specification'; description.textContent = specification;
        const subcategory = contentDoc.querySelector('.mb-0')?.textContent.replace(/^Subkategori:\s*/i, '').trim();
        const category = document.createElement('small'); category.className = 'item-subcategory'; category.textContent = subcategory || '';
        const steps = document.createElement('div'); steps.className = 'workflow-step-list';
        workflowSteps.forEach((label, index) => { const step = document.createElement('span'); step.className = `workflow-step ${/disetujui|approved/i.test(label) ? 'is-approved' : /pending|menunggu/i.test(label) ? 'is-pending' : /revisi|tolak/i.test(label) ? 'is-revision' : ''}`; step.textContent = `${/disetujui|approved/i.test(label) ? '✓ ' : ''}${index + 1}. ${label}`; steps.append(step); });
        const submittedText = contentDoc.querySelector('.text-gray-400')?.textContent.replace(/^Tanggal Dibuat:\s*/, '').trim() || '';
        const unitText = unitLine.replace(/^\(Unit:\s*|\)$/g, '').trim();
        const fundLabel = source ? source.replace(/^Sumber Dana:\s*/i, '').trim() : 'BLUD';
        const isPad = /pad/i.test(fundLabel);

        const modernDetail = document.createElement('div'); modernDetail.className = 'approval-detail-modern';
        // Row 1: Sumber Dana + Modul + Untagged
        const topPills = document.createElement('div'); topPills.className = 'adc-top-pills';
        const fundPrefix = document.createElement('span'); fundPrefix.className = 'adc-fund-label'; fundPrefix.textContent = 'Sumber Dana:';
        const fundPill = document.createElement('span'); fundPill.className = `adc-fund-pill${isPad ? ' is-pad' : ''}`; fundPill.textContent = fundLabel;
        topPills.append(fundPrefix, fundPill);
        if (module) { const modPill = document.createElement('span'); modPill.className = 'adc-module-pill'; modPill.textContent = module; topPills.append(modPill); }
        if (untagged) { const untagPill = document.createElement('span'); untagPill.className = 'adc-untagged-pill'; untagPill.textContent = untagged; topPills.append(untagPill); }

        // Row 2: Compass Icon + Title + Timestamp
        const titleRow = document.createElement('div'); titleRow.className = 'adc-title-row';
        const compassOuter = document.createElement('span'); compassOuter.className = 'adc-compass-outer'; compassOuter.setAttribute('aria-hidden', 'true');
        const compassInner = document.createElement('span'); compassInner.className = 'adc-compass-inner';
        const compassSvg = document.createElementNS('http://www.w3.org/2000/svg', 'svg'); compassSvg.setAttribute('viewBox', '0 0 24 24');
        const useCompass = document.createElementNS('http://www.w3.org/2000/svg', 'use'); useCompass.setAttribute('href', '#icon-compass');
        compassSvg.append(useCompass); compassInner.append(compassSvg); compassOuter.append(compassInner);
        const titleCopy = document.createElement('div'); titleCopy.className = 'adc-title-copy';
        const titleBtn = document.createElement('button'); titleBtn.type = 'button'; titleBtn.className = 'adc-title-link'; titleBtn.textContent = itemName;
        titleBtn.addEventListener('click', () => { const u = state.rowUrls?.get(String(row.id)); if (u?.detail) openDetail(String(row.id), u); });
        titleCopy.append(titleBtn);
        if (submittedText) { const timeEl = document.createElement('span'); timeEl.className = 'adc-time'; timeEl.textContent = submittedText; titleCopy.append(timeEl); }
        titleRow.append(compassOuter, titleCopy);

        // Row 3: User + Nomor RKBU + Status Pill
        const metaLines = document.createElement('div'); metaLines.className = 'adc-meta-lines';
        const userLine = document.createElement('div'); userLine.className = 'adc-user-line';
        const userLbl = document.createElement('span'); userLbl.textContent = 'User: ';
        userLine.append(userLbl, document.createTextNode(unitText ? `${requestor} (${unitText})` : requestor));
        const codeRow = document.createElement('div'); codeRow.className = 'adc-code-row';
        const codeSpan = document.createElement('span'); codeSpan.className = 'adc-code'; codeSpan.textContent = nomor;
        const stKey = statusClass[row.status] || 'other';
        const stPill = document.createElement('span'); stPill.className = `adc-status-pill is-${stKey}`;
        const stDot = document.createElement('i'); stDot.setAttribute('aria-hidden', 'true');
        stPill.append(stDot, document.createTextNode(statusLabels[row.status] || (row.status || 'Menunggu')));
        codeRow.append(codeSpan, stPill);
        metaLines.append(userLine, codeRow);

        // Row 4: Subkategori / Account & Spesifikasi
        const accountLines = document.createElement('div'); accountLines.className = 'adc-account-lines';
        if (category.textContent) { const acc = document.createElement('div'); acc.className = 'adc-account'; acc.textContent = category.textContent; accountLines.append(acc); }
        if (description.textContent) { const spec = document.createElement('div'); spec.className = 'adc-spec'; spec.textContent = description.textContent; accountLines.append(spec); }

        modernDetail.append(topPills, titleRow, metaLines);
        if (accountLines.childElementCount) modernDetail.append(accountLines);
        if (steps.childElementCount) modernDetail.append(steps);
        itemCell.append(modernDetail);
        const requesterCell = document.createElement('td'); requesterCell.className = 'requester-cell';
        const avatar = document.createElement('span'); avatar.className = 'requester-avatar'; avatar.textContent = requestor.split(/\s+/).map(part => part[0] || '').slice(0,2).join('').toUpperCase();
        const requesterInfo = document.createElement('div'); const requesterName = document.createElement('strong'); requesterName.textContent = requestor;
        const unit = document.createElement('small'); unit.textContent = unitLine.replace(/^\(Unit:\s*|\)$/g, '');
        const submitted = document.createElement('small'); submitted.textContent = contentDoc.querySelector('.text-gray-400')?.textContent.replace(/^Tanggal Dibuat:\s*/, '').trim() || '';
        const reference = document.createElement('small'); reference.className = 'request-reference'; reference.textContent = idText ? `ID: ${idText.slice(0, 15)}?` : '';
        requesterInfo.append(requesterName, unit, submitted, reference); requesterCell.append(avatar, requesterInfo);
        const volumeCell = document.createElement('td'); volumeCell.className = 'volume-cell'; const volume = document.createElement('strong'); volume.textContent = parseMarkup(row.satuan).body.textContent.trim() || '?';
        const price = document.createElement('small'); price.textContent = parseMarkup(row.harga_barang).body.textContent.trim() || '?'; volumeCell.append(volume, price);
        const totalCell = document.createElement('td'); totalCell.className = 'align-right total-cell';
        if (transferAmounts.length) {
            transferAmounts.forEach(amount => { const line = document.createElement('div'); line.className = 'transfer-total-line'; line.textContent = amount; totalCell.append(line); });
        } else {
            const total = document.createElement('strong'); total.textContent = totalAmount ? `Rp ${numberFormat.format(Number(totalAmount.replace(/\./g, '').replace(',', '.')) || 0)}` : '?'; totalCell.append(total);
        }
        const balance = document.createElement('span'); balance.className = 'balance-box';
        const remainingVolume = String(row.sisa_volume || '').trim();
        const remainingAmount = String(row.sisa_anggaran || '').trim();
        if (remainingVolume || remainingAmount) {
            if (remainingVolume) { const volumeLine = document.createElement('span'); volumeLine.textContent = `Sisa volume ${remainingVolume}`; balance.append(volumeLine); }
            if (remainingAmount) { const amountLine = document.createElement('span'); amountLine.textContent = `Sisa anggaran ${remainingAmount}`; balance.append(amountLine); }
        } else balance.textContent = row.status === 'pending' ? 'Menunggu validasi' : (statusLabels[row.status] || '');
        totalCell.append(balance);
        const actions = document.createElement('td'); actions.className = 'approval-actions'; const urls = getActionUrls(row); state.rowUrls ||= new Map(); state.rowUrls.set(String(row.id), urls);
        actions.append(createIconButton('icon-eye', 'Lihat detail', 'table-action action-detail', () => openDetail(String(row.id), urls), !urls.detail));
        const editUrl = sameOriginUrl(row.edit_url);
        if (editUrl) actions.append(createIconLink('icon-edit', 'Edit data RKBU', editUrl, 'table-action action-edit-rkbu'));
        const previewUrl = sameOriginUrl(row.analysis_preview);
        const downloadUrl = sameOriginUrl(row.analysis_download);
        if (previewUrl && downloadUrl) {
            actions.append(createIconLink('icon-file-chart', 'Preview analisa', previewUrl, 'table-action action-analysis-preview', true));
            actions.append(createIconLink('icon-download', 'Download analisa', downloadUrl, 'table-action action-analysis-download'));
        }
        if (row.status === 'pending' && app.dataset.isSuperAdmin !== '1') {
            if (urls.approve) actions.append(createIconButton('icon-check', 'Setujui usulan', 'table-action action-approve', () => openAction('approve', String(row.id), urls)));
            if (urls.reject) actions.append(createIconButton('icon-x', 'Tolak usulan', 'table-action action-reject', () => openAction('reject', String(row.id), urls)));
        }
        if (app.dataset.approvalType === 'paket_pergeseran' && transferDetails) {
            tr.className = 'transfer-approval-row';
            const cell = document.createElement('td'); cell.colSpan = 7; cell.className = 'transfer-approval-cell';
            const card = document.createElement('article'); card.className = 'transfer-approval-card';
            const header = document.createElement('div'); header.className = 'transfer-card-header';
            const identity = document.createElement('div'); identity.className = 'transfer-card-identity';
            identity.append(checkCell.firstElementChild);
            const index = document.createElement('span'); index.className = 'transfer-card-index'; index.textContent = `#${state.start + rowIndex + 1}`; identity.append(index);
            const heading = document.createElement('div'); heading.className = 'transfer-card-title';
            const topLine = document.createElement('div'); topLine.className = 'transfer-card-topline';
            const rkbuChip = chips.querySelector('.meta-chip');
            if (rkbuChip) rkbuChip.textContent = rkbuChip.textContent.replace(/^Nomor RKBU:\s*/i, '');
            if (row.transfer_number) {
                const transferMeta = document.createElement('div'); transferMeta.className = 'transfer-card-meta';
                const transferNumber = document.createElement('strong'); transferNumber.className = 'transfer-card-number'; transferNumber.textContent = row.transfer_number; transferMeta.append(transferNumber);
                if (row.transfer_date) { const transferDate = document.createElement('span'); transferDate.className = 'transfer-card-date'; transferDate.textContent = row.transfer_date; transferMeta.append(transferDate); }
                topLine.append(transferMeta);
            }
            topLine.append(chips);
            const currentStatus = document.createElement('span'); currentStatus.className = 'transfer-current-status'; currentStatus.textContent = statusLabels[row.status] || 'Menunggu Persetujuan';
            topLine.append(currentStatus);
            heading.append(topLine);
            const titleLine = document.createElement('div'); titleLine.className = 'transfer-card-title-line'; titleLine.append(title);
            if (description.textContent) { const separator = document.createElement('span'); separator.textContent = '·'; separator.className = 'transfer-title-separator'; titleLine.append(separator, description); }
            heading.append(titleLine);
            if (category.textContent) heading.append(category);
            identity.append(heading);
            const actionButtons = [...actions.querySelectorAll('button')];
            actionButtons.forEach(button => {
                const label = button.title === 'Setujui usulan' ? 'Setujui' : button.title === 'Tolak usulan' ? 'Tolak' : 'Detail approval';
                button.className = `transfer-action ${button.classList.contains('action-approve') ? 'is-approve' : button.classList.contains('action-reject') ? 'is-reject' : 'is-detail'}`;
                button.append(document.createTextNode(label));
            });
            actions.className = 'transfer-card-actions';
            header.append(identity, actions);

            const workflow = document.createElement('div'); workflow.className = 'transfer-workflow';
            const workflowLabel = document.createElement('span'); workflowLabel.className = 'transfer-workflow-label'; workflowLabel.textContent = 'Alur Persetujuan';
            steps.className = 'transfer-workflow-steps';
            workflow.append(workflowLabel, steps);
            card.append(header, workflow, transferDetails.cloneNode(true));
            cell.append(card); tr.append(cell); return tr;
        }
        tr.append(checkCell, numberCell, itemCell, volumeCell, totalCell, actions); return tr;
    };
    const buildListUrl = () => {
        const url = new URL(app.dataset.listUrl, window.location.origin);
        const draw = ++state.draw;
        const query = url.searchParams;
        query.set('draw', String(draw)); query.set('start', String(state.start)); query.set('length', String(state.length));
        query.set('module', document.querySelector('#filterModule').value);
        query.set('approval_type', app.dataset.approvalType || 'all');
        query.set('unit_id', document.querySelector('#filterUnit').value);
        query.set('sumber_dana_id', document.querySelector('#filterSource').value);
        query.set('sub_kegiatan_id', document.querySelector('#filterSubactivity').value);
        query.set('tagging_status', document.querySelector('#filterTagging').value);
        query.set('sub_kategori_rkbu_id', document.querySelector('#filterSubcategory').value);
        query.set('approval_status', document.querySelector('#filterStatus').value);
        query.set('search[value]', document.querySelector('#approvalSearch').value.trim());
        query.set('search[regex]', 'false');
        query.set('columns[0][data]', 'nama_komponen'); query.set('columns[0][name]', 'nama_komponen'); query.set('columns[0][searchable]', 'true'); query.set('columns[0][orderable]', 'false'); query.set('columns[0][search][value]', '');
        return url;
    };
    const loadRows = async () => {
        if (state.busy) return;
        state.busy = true;
        rowsNode.replaceChildren();
        const loadingCell = document.createElement('td'); loadingCell.colSpan = 6;
        const loading = document.createElement('div'); loading.className = 'approval-loading';
        const spinner = document.createElement('span'); loading.append(spinner, document.createTextNode('Memuat antrean approval…')); loadingCell.append(loading); rowsNode.append(loadingCell);
        document.querySelector('#refreshApprovals')?.classList.add('is-loading');
        try {
            const response = await fetch(buildListUrl(), { headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' }, credentials: 'same-origin' });
            if (!response.ok) throw new Error(response.status === 403 ? 'Akun ini tidak memiliki kewenangan untuk melihat antrean approval.' : 'Daftar approval belum dapat dimuat. Coba muat ulang.');
            const payload = await response.json();
            if (!Array.isArray(payload.data)) throw new Error(payload.notice || 'Format data antrean tidak dikenali.');
            syncFilterOptions(payload.filterOptions);
            state.total = Number(payload.recordsTotal || 0); state.filtered = Number(payload.recordsFiltered || 0);
            state.rowUrls = new Map(); state.rowMeta = new Map(); state.selected.clear();
            rowsNode.replaceChildren();
            if (!payload.data.length) {
                const td = document.createElement('td'); td.colSpan = 6;
                const empty = document.createElement('div'); empty.className = 'approval-empty';
                const heading = document.createElement('strong'); heading.textContent = 'Tidak ada usulan yang cocok';
                const message = document.createElement('p'); message.textContent = payload.notice || 'Coba ubah kata kunci atau filter. Antrean akan tampil sesuai kewenangan Anda.';
                empty.append(heading, message); td.append(empty); rowsNode.append(td);
            } else payload.data.forEach((row, index) => rowsNode.append(buildRow(row, index)));
            setText(document.querySelector('#approvalPendingCount'), numberFormat.format(payload.data.filter(row => row.status === 'pending').length));
            const end = Math.min(state.start + state.length, state.filtered);
            setText(document.querySelector('#approvalVisibleTotal'), money(payload.totalValueFiltered));
            setText(document.querySelector('#approvalVisibleCount'), numberFormat.format(state.filtered));
            setText(document.querySelector('#approvalCount'), `${numberFormat.format(state.filtered)} usulan`);
            setText(document.querySelector('#approvalFilteredCount'), numberFormat.format(state.filtered));
            setText(document.querySelector('#paginationInfo'), state.filtered ? `Menampilkan ${numberFormat.format(state.start + 1)}–${numberFormat.format(end)} dari ${numberFormat.format(state.filtered)} usulan` : 'Tidak ada usulan untuk filter ini');
            setText(document.querySelector('#pageIndicator'), state.filtered ? `${Math.floor(state.start / state.length) + 1} / ${Math.max(1, Math.ceil(state.filtered / state.length))}` : '0 / 0');
            document.querySelector('#prevPage').disabled = state.start <= 0;
            document.querySelector('#nextPage').disabled = end >= state.filtered;
            document.querySelector('#selectVisible').checked = false;
            updateBulkBar();
        } catch (error) {
            rowsNode.replaceChildren(); const td = document.createElement('td'); td.colSpan = 6;
            const errorCard = document.createElement('div'); errorCard.className = 'approval-empty is-error'; errorCard.textContent = error.message || 'Terjadi kesalahan saat memuat data.';
            setText(document.querySelector('#approvalVisibleTotal'), money(0));
            setText(document.querySelector('#approvalVisibleCount'), numberFormat.format(0));
            td.append(errorCard); rowsNode.append(td); notice(errorCard.textContent, 'error');
        } finally { state.busy = false; document.querySelector('#refreshApprovals')?.classList.remove('is-loading'); }
    };
    const selectedPendingIds = () => [...state.selected].filter(id => state.rowMeta.get(id)?.status === 'pending');
    const selectedRkbuIds = () => [...new Set([...state.selected].map(id => state.rowMeta.get(id)?.rkbuId).filter(Boolean))];
    const updateBulkBar = () => {
        const bar = document.querySelector('#bulkBar'); bar.hidden = state.selected.size === 0;
        const pendingIds = selectedPendingIds();
        setText(document.querySelector('#selectedCount'), numberFormat.format(state.selected.size));
        setText(document.querySelector('#selectedPill'), `${numberFormat.format(state.selected.size)} dipilih`);
        document.querySelector('#selectedPill').hidden = state.selected.size === 0;
        const tagSelectedBtn = document.querySelector('#openSelectedTagging');
        if (tagSelectedBtn) tagSelectedBtn.disabled = selectedRkbuIds().length === 0;
        document.querySelectorAll('.bulk-inline[data-bulk-action]').forEach(button => { button.disabled = pendingIds.length === 0 || (button.dataset.bulkAction === 'approve' && app.dataset.isSuperAdmin === '1'); });
        const all = [...document.querySelectorAll('.approval-row-checkbox:not(:disabled)')];
        const selectAll = document.querySelector('#selectVisible');
        selectAll.checked = all.length > 0 && all.every(input => input.checked);
        selectAll.indeterminate = all.some(input => input.checked) && !selectAll.checked;
    };
    const closeDrawer = () => { document.querySelector('#detailDrawer').hidden = true; document.querySelector('#detailBackdrop').hidden = true; document.body.classList.remove('drawer-open'); state.activeId = null; };
    const detailField = (key, value) => {
        const item = document.createElement('div'); item.className = 'drawer-field';
        const label = document.createElement('dt'); label.textContent = key.replaceAll('_', ' ');
        const content = document.createElement('dd');
        if (value !== null && typeof value === 'object') content.textContent = JSON.stringify(value); else content.textContent = value == null || value === '' ? '—' : String(value);
        item.append(label, content); return item;
    };
    const addDrawerSection = (title, fields) => {
        const section = document.createElement('section'); section.className = 'drawer-section';
        const heading = document.createElement('h3'); heading.textContent = title; section.append(heading);
        const grid = document.createElement('dl'); grid.className = 'drawer-fields'; fields.forEach(([k,v]) => grid.append(detailField(k,v))); section.append(grid); return section;
    };
    const openDetail = async (id, urls = {}) => {
        const url = sameOriginUrl(urls.detail); if (!url) return;
        state.activeId = id; state.activeUrls = urls;
        state.detailData = null;
        const drawer = document.querySelector('#detailDrawer'), backdrop = document.querySelector('#detailBackdrop'), content = document.querySelector('#drawerContent'), actions = document.querySelector('#drawerActions');
        drawer.hidden = false; backdrop.hidden = false; document.body.classList.add('drawer-open'); content.replaceChildren(); actions.replaceChildren(); actions.hidden = true;
        const loading = document.createElement('div'); loading.className = 'approval-loading'; const spinner = document.createElement('span'); loading.append(spinner, document.createTextNode('Memuat detail…')); content.append(loading);
        try {
            const response = await fetch(url, { headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' }, credentials: 'same-origin' });
            if (!response.ok) throw new Error('Detail tidak dapat dimuat. Periksa kembali hak akses Anda.');
            const data = await response.json(); content.replaceChildren();
            state.detailData = data;
            setText(document.querySelector('#drawerTitle'), data.rkbu?.nomor_rkbu ? `RKBU ${data.rkbu.nomor_rkbu}` : 'Detail usulan');
            const summary = document.createElement('div'); summary.className = 'drawer-summary';
            const name = document.createElement('strong'); name.textContent = data.details?.[0]?.nama_barang || data.details?.[0]?.nama_pegawai || data.module || 'Detail RKBU';
            const badge = statusBadge(data.approval?.status); summary.append(name, badge); content.append(summary);
            content.append(addDrawerSection('Informasi pengajuan', [['Pengusul', data.rkbu?.creator?.nama], ['Unit', data.rkbu?.unit?.nama_unit], ['Sumber dana', data.rkbu?.sumber_dana?.nama_sumber_dana], ['Sub kegiatan', data.rkbu?.sub_kegiatan?.nama_sub_kegiatan], ['Subkategori', data.rkbu?.sub_kategori_rkbu?.nama_sub_kategori_rkbu], ['Catatan persetujuan', data.catatan]]));
            (data.details || []).forEach((detail, index) => content.append(addDrawerSection(`Rincian ${index + 1}`, Object.entries(detail).filter(([key]) => key !== '_meta' && key !== 'id' && !key.endsWith('_id') && !key.startsWith('upload_file_') && key !== 'created_at' && key !== 'updated_at'))));
            if (Array.isArray(data.attachments) && data.attachments.length) {
                const section = document.createElement('section'); section.className = 'drawer-section'; const heading = document.createElement('h3'); heading.textContent = 'Dokumen pendukung'; section.append(heading);
                data.attachments.forEach(file => { const fileUrl = sameOriginUrl(file.url); if (!fileUrl) return; const anchor = document.createElement('a'); anchor.className = 'attachment-link'; anchor.href = fileUrl; anchor.rel = 'noopener noreferrer'; anchor.target = '_blank'; anchor.textContent = file.label || 'Buka lampiran'; section.append(anchor); });
                if (section.querySelector('a')) content.append(section);
            }
            if (data.canApprove && (state.activeUrls.approve || state.activeUrls.revision || state.activeUrls.reject)) {
                actions.hidden = false;
                if (state.activeUrls.approve) actions.append(createButton('Setujui', 'button button-approve', () => openAction('approve', id, state.activeUrls)));
                if (state.activeUrls.revision) actions.append(createButton('Minta revisi', 'button button-revision', () => openAction('revision', id, state.activeUrls)));
                if (state.activeUrls.reject) actions.append(createButton('Tolak', 'button button-reject', () => openAction('reject', id, state.activeUrls)));
            }
        } catch (error) { content.replaceChildren(); const fail = document.createElement('div'); fail.className = 'approval-empty is-error'; fail.textContent = error.message || 'Detail tidak dapat dimuat.'; content.append(fail); }
    };
    const openAction = (action, id, urls = {}) => {
        if (state.busy) return;
        state.action = { action, id, urls };
        const modal = document.querySelector('#actionModal'); modal.hidden = false; document.body.classList.add('modal-open');
        const actionLabel = { approve: 'Setujui usulan', revision: 'Minta perbaikan usulan', reject: 'Tolak usulan' }[action];
        setText(document.querySelector('#actionTitle'), actionLabel);
        setText(document.querySelector('#actionDescription'), action === 'approve' ? 'Persetujuan akan diteruskan sesuai tahapan workflow yang berlaku.' : 'Catatan Anda akan dicatat dan disampaikan bersama hasil keputusan.');
        document.querySelector('#noteLabel').hidden = action === 'approve';
        document.querySelector('#officialField').hidden = true;
        document.querySelector('#actionNote').value = '';
        document.querySelector('#actionError').hidden = true;
        if (action === 'approve' && state.detailData?.requiresNextOfficial) {
            const select = document.querySelector('#nextOfficial'); select.replaceChildren(new Option('Pilih pejabat', ''));
            (state.detailData.nextOfficials || []).forEach(person => select.add(new Option(person.label, person.id)));
            document.querySelector('#officialField').hidden = false;
        }
        document.querySelector('#confirmAction').className = `button ${action === 'approve' ? 'button-approve' : action === 'revision' ? 'button-revision' : 'button-reject'}`;
        setText(document.querySelector('#confirmAction'), actionLabel);
    };
    const closeAction = () => { document.querySelector('#actionModal').hidden = true; document.body.classList.remove('modal-open'); state.action = null; };
    const sendMutation = async (url, body) => {
        const safeUrl = sameOriginUrl(url); if (!safeUrl) throw new Error('Alamat tindakan tidak valid.');
        const response = await fetch(safeUrl, { method: 'POST', headers: { 'X-CSRF-TOKEN': csrf, Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' }, body, credentials: 'same-origin' });
        const payload = await response.json().catch(() => ({}));
        if (!response.ok) throw new Error(response.status >= 500 ? 'Server belum dapat memproses tindakan. Coba kembali atau hubungi administrator.' : (payload.message || 'Tindakan belum dapat diproses.'));
        return payload;
    };
    document.querySelector('#confirmAction').addEventListener('click', async () => {
        if (!state.action || state.busy) return;
        const note = document.querySelector('#actionNote').value.trim();
        if (state.action.action !== 'approve' && !note) { document.querySelector('#actionError').textContent = 'Catatan wajib diisi untuk revisi atau penolakan.'; document.querySelector('#actionError').hidden = false; return; }
        const body = new FormData();
        if (state.action.bulk) {
            (state.action.ids || selectedPendingIds()).forEach(id => body.append('ids[]', id)); body.append('action', state.action.action); body.append('note', note);
        } else body.append('note', note);
        if (!state.action.bulk && state.action.action === 'approve' && !document.querySelector('#officialField').hidden) {
            const official = document.querySelector('#nextOfficial').value;
            if (!official) { document.querySelector('#actionError').textContent = 'Pilih pejabat pada tahap berikutnya.'; document.querySelector('#actionError').hidden = false; return; }
            body.append('next_assignment_id', official);
        }
        const url = state.action.bulk ? app.dataset.bulkUrl : state.action.urls[state.action.action]; if (!url) return;
        state.busy = true;
        try { const result = await sendMutation(url, body); const bulk = state.action?.bulk; state.busy = false; closeAction(); closeDrawer(); state.selected.clear(); notice(result.message || 'Tindakan berhasil dicatat.', bulk && !result.success ? 'info' : 'success'); await loadRows(); }
        catch (error) { const node = document.querySelector('#actionError'); node.textContent = error.message; node.hidden = false; }
        finally { state.busy = false; }
    });
    document.querySelectorAll('[data-bulk-action]').forEach(button => button.addEventListener('click', () => {
        const action = button.dataset.bulkAction;
        if (action === 'approve' && app.dataset.isSuperAdmin === '1') return;
        const pendingIds = selectedPendingIds();
        if (!pendingIds.length) return;
        state.action = { action, bulk: true, ids: pendingIds };
        document.querySelector('#actionModal').hidden = false; document.body.classList.add('modal-open');
        setText(document.querySelector('#actionTitle'), `${{approve:'Setujui',revision:'Minta revisi',reject:'Tolak'}[action]} ${pendingIds.length} usulan`);
        setText(document.querySelector('#actionDescription'), 'Tindakan massal akan diproses oleh workflow dan hasil setiap baris akan diverifikasi server.');
        document.querySelector('#noteLabel').hidden = action === 'approve'; document.querySelector('#officialField').hidden = true;
        document.querySelector('#actionNote').value = ''; document.querySelector('#actionError').hidden = true;
        document.querySelector('#confirmAction').className = `button ${action === 'approve' ? 'button-approve' : action === 'revision' ? 'button-revision' : 'button-reject'}`;
        setText(document.querySelector('#confirmAction'), 'Konfirmasi tindakan');
    }));
    document.querySelector('#clearSelection').addEventListener('click', () => { state.selected.clear(); document.querySelectorAll('.approval-row-checkbox').forEach(input => { input.checked = false; }); updateBulkBar(); });
    document.querySelector('#selectVisible').addEventListener('change', event => { document.querySelectorAll('.approval-row-checkbox:not(:disabled)').forEach(input => { input.checked = event.target.checked; event.target.checked ? state.selected.add(input.value) : state.selected.delete(input.value); }); updateBulkBar(); });
    document.querySelectorAll('[data-close-action]').forEach(button => button.addEventListener('click', closeAction));
    document.querySelector('#closeDrawer').addEventListener('click', closeDrawer); document.querySelector('#detailBackdrop').addEventListener('click', closeDrawer);
    document.querySelector('#actionModal').addEventListener('click', event => { if (event.target.id === 'actionModal') closeAction(); });

    const taggingModal = document.querySelector('#taggingModal');
    const closeTagging = () => {
        if (taggingModal) taggingModal.hidden = true;
        searchableSelects.get('tagTargetSource')?.close();
        searchableSelects.get('tagTargetSubactivity')?.close();
        document.body.classList.remove('modal-open');
    };
    const taggingPayload = () => {
        const body = new FormData();
        body.append('module', document.querySelector('#filterModule').value);
        body.append('filter_sumber_dana_id', document.querySelector('#filterSource').value);
        body.append('filter_sub_kegiatan_id', document.querySelector('#filterSubactivity').value);
        body.append('sub_kategori_rkbu_id', document.querySelector('#filterSubcategory').value);
        body.append('approval_status', document.querySelector('#filterStatus').value);
        if (state.taggingMode === 'selected') {
            selectedRkbuIds().forEach(rkbuId => body.append('rkbu_ids[]', rkbuId));
        }
        body.append('target_sumber_dana_id', document.querySelector('#tagTargetSource').value);
        body.append('target_sub_kegiatan_id', document.querySelector('#tagTargetSubactivity').value);
        return body;
    };
    const taggingError = message => { const node = document.querySelector('#taggingError'); node.textContent = message; node.hidden = false; };
    if (taggingModal) {
        const tagSourceSelect = document.querySelector('#tagTargetSource');
        const tagSubSelect = document.querySelector('#tagTargetSubactivity');
        const tagSourceEnhanced = enhanceSelect(tagSourceSelect);
        const tagSubEnhanced = enhanceSelect(tagSubSelect);
        const filterTagSubactivities = () => {
            const sourceId = tagSourceSelect.value;
            [...tagSubSelect.options].forEach(option => {
                if (!option.value) return;
                const mismatch = Boolean(sourceId) && option.dataset.sumberDana !== sourceId;
                option.hidden = mismatch;
                option.disabled = mismatch;
                if (mismatch && option.selected) tagSubSelect.value = '';
            });
            tagSubEnhanced?.sync();
            tagSubEnhanced?.render('');
        };
        tagSourceSelect.addEventListener('change', filterTagSubactivities);
        tagSubSelect.addEventListener('change', () => {
            const opt = tagSubSelect.options[tagSubSelect.selectedIndex];
            if (opt?.dataset.sumberDana && !tagSourceSelect.value) {
                tagSourceSelect.value = opt.dataset.sumberDana;
                tagSourceEnhanced?.sync();
                tagSourceEnhanced?.render('');
                filterTagSubactivities();
            }
        });
        const openTaggingModal = (mode) => {
            state.taggingMode = mode;
            const titleNode = document.querySelector('#taggingTitle');
            const descNode = document.querySelector('#taggingDescription');
            const previewNode = document.querySelector('#taggingPreview');
            const confirmBtn = document.querySelector('#confirmTagging');
            const previewBtn = document.querySelector('#previewTagging');
            taggingModal.hidden = false;
            document.body.classList.add('modal-open');
            document.querySelector('#taggingError').hidden = true;
            filterTagSubactivities();
            tagSourceEnhanced?.sync();
            tagSubEnhanced?.sync();
            if (mode === 'selected') {
                const count = selectedRkbuIds().length;
                state.taggingCount = count;
                setText(titleNode, 'Tagging Sub Kegiatan Terpilih');
                setText(descNode, 'Hanya RKBU yang Anda centang pada tabel yang akan diperbarui sumber dana dan sub kegiatannya.');
                previewNode.textContent = `${numberFormat.format(count)} RKBU terpilih siap diperbarui.`;
                previewBtn.hidden = true;
                confirmBtn.disabled = count === 0;
            } else {
                state.taggingCount = 0;
                setText(titleNode, 'Tagging RKBU massal');
                setText(descNode, 'Filter menentukan RKBU yang akan diperbarui. Perubahan hanya mengisi sumber dana dan sub kegiatan.');
                previewNode.textContent = '';
                previewBtn.hidden = false;
                confirmBtn.disabled = true;
            }
        };
        document.querySelector('#openBulkTagging')?.addEventListener('click', () => openTaggingModal('filter'));
        document.querySelector('#openSelectedTagging')?.addEventListener('click', () => openTaggingModal('selected'));
        document.querySelector('#closeTagging').addEventListener('click', closeTagging); document.querySelector('#cancelTagging').addEventListener('click', closeTagging);
        document.querySelector('#previewTagging').addEventListener('click', async () => {
            const button = document.querySelector('#previewTagging'); button.disabled = true;
            try { const result = await sendMutation(app.dataset.tagPreviewUrl, taggingPayload()); state.taggingCount = Number(result.count || 0); document.querySelector('#taggingPreview').textContent = `${numberFormat.format(state.taggingCount)} RKBU sesuai filter saat ini.`; document.querySelector('#confirmTagging').disabled = state.taggingCount === 0; document.querySelector('#taggingError').hidden = true; }
            catch (error) { taggingError(error.message); document.querySelector('#confirmTagging').disabled = true; }
            finally { button.disabled = false; }
        });
        document.querySelector('#confirmTagging').addEventListener('click', async () => {
            if (!state.taggingCount || !window.confirm(`Terapkan tagging untuk ${numberFormat.format(state.taggingCount)} RKBU?`)) return;
            const button = document.querySelector('#confirmTagging'); button.disabled = true;
            try { const result = await sendMutation(app.dataset.tagUrl, taggingPayload()); closeTagging(); notice(result.message || 'Tagging RKBU berhasil diterapkan.', 'success'); await loadRows(); }
            catch (error) { taggingError(error.message); button.disabled = false; }
        });
    }

    document.querySelector('#refreshApprovals').addEventListener('click', () => loadRows());
    document.querySelector('#resetApprovalFilters').addEventListener('click', () => { params.forEach(selector => { const field = document.querySelector(selector); field.value = selector === '#filterModule' ? app.dataset.module : ''; const enhanced = searchableSelects.get(field.id); if (enhanced) { enhanced.close(); enhanced.sync(); enhanced.render(''); } }); document.querySelector('#approvalSearch').value = ''; state.start = 0; state.selected.clear(); loadRows(); });
    params.forEach(selector => document.querySelector(selector).addEventListener('change', () => { state.start = 0; state.selected.clear(); loadRows(); }));
    document.querySelector('#pageSize').addEventListener('change', event => { state.length = Number(event.target.value); state.start = 0; loadRows(); });
    document.querySelector('#approvalSearch').addEventListener('input', () => { window.clearTimeout(state.searchTimer); state.searchTimer = window.setTimeout(() => { state.start = 0; loadRows(); }, 300); });
    document.querySelector('#prevPage').addEventListener('click', () => { if (state.start > 0) { state.start = Math.max(0, state.start - state.length); loadRows(); } });
    document.querySelector('#nextPage').addEventListener('click', () => { if (state.start + state.length < state.filtered) { state.start += state.length; loadRows(); } });
    document.addEventListener('keydown', event => { if (event.key === 'Escape') { closeAction(); closeDrawer(); closeTagging(); } });
    loadRows();
});
