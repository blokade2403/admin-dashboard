document.addEventListener('DOMContentLoaded', () => {
    const app = document.querySelector('#approvalApp');
    if (!app) return;
    const state = { start: 0, length: 10, total: 0, filtered: 0, draw: 0, busy: false, selected: new Set(), activeId: null, activeUrls: {}, action: null, searchTimer: null };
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
        select.parentNode.insertBefore(wrapper, select); wrapper.append(input, list, select); select.tabIndex = -1;
        const close = () => { wrapper.classList.remove('is-open'); input.setAttribute('aria-expanded', 'false'); };
        const sync = () => { input.value = select.options[select.selectedIndex]?.text || ''; };
        const render = term => {
            list.replaceChildren();
            const search = (term || '').trim().toLocaleLowerCase();
            [...select.options].filter(option => !option.disabled && option.text.toLocaleLowerCase().includes(search)).forEach(option => {
                const item = document.createElement('button'); item.type = 'button'; item.className = 'approval-select2-option'; item.textContent = option.text;
                item.setAttribute('role', 'option'); item.setAttribute('aria-selected', option.selected ? 'true' : 'false');
                item.addEventListener('mousedown', event => event.preventDefault());
                item.addEventListener('click', () => { select.value = option.value; sync(); render(''); close(); select.dispatchEvent(new Event('change', { bubbles: true })); input.focus(); });
                list.append(item);
            });
            if (!list.children.length) { const empty = document.createElement('div'); empty.className = 'approval-select2-empty'; empty.textContent = 'Tidak ada pilihan yang cocok'; list.append(empty); }
        };
        const open = () => { render(''); const rect = input.getBoundingClientRect(); list.style.left = `${rect.left}px`; list.style.top = `${rect.bottom + 5}px`; list.style.width = `${rect.width}px`; wrapper.classList.add('is-open'); input.setAttribute('aria-expanded', 'true'); };
        input.addEventListener('focus', open); input.addEventListener('click', open); input.addEventListener('input', () => { render(input.value); wrapper.classList.add('is-open'); input.setAttribute('aria-expanded', 'true'); });
        input.addEventListener('keydown', event => { if (event.key === 'Escape') { close(); sync(); } if (event.key === 'ArrowDown') { event.preventDefault(); open(); list.querySelector('.approval-select2-option')?.focus(); } if (event.key === 'Enter' && wrapper.classList.contains('is-open')) { event.preventDefault(); list.querySelector('.approval-select2-option')?.click(); } });
        select.addEventListener('change', () => { sync(); render(''); });
        document.addEventListener('click', event => { if (!wrapper.contains(event.target)) { close(); sync(); } });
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
        const idText = contentDoc.body.textContent.match(/ID\s*:\s*([0-9a-f-]{8,})/i)?.[1] || '';
        const amountDoc = parseMarkup(row.total);
        const totalAmount = amountDoc.body.textContent.replace(/[^\d.,-]/g, '').trim();
        const checkCell = document.createElement('td'); checkCell.className = 'check-col';
        const checkbox = document.createElement('input'); checkbox.type = 'checkbox'; checkbox.className = 'approval-row-checkbox'; checkbox.value = String(row.id || ''); checkbox.setAttribute('aria-label', `Pilih ${itemName}`);
        checkbox.checked = state.selected.has(checkbox.value); checkbox.disabled = row.status !== 'pending';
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
        workflowSteps.forEach((label, index) => { const step = document.createElement('span'); step.className = `workflow-step ${/disetujui|approved/i.test(label) ? 'is-approved' : /pending|menunggu/i.test(label) ? 'is-pending' : /revisi|tolak/i.test(label) ? 'is-revision' : ''}`; step.textContent = `${index + 1}. ${label}`; steps.append(step); });
        itemCell.append(chips, title, description); if (category.textContent) itemCell.append(category); if (steps.childElementCount) itemCell.append(steps);
        const requesterCell = document.createElement('td'); requesterCell.className = 'requester-cell';
        const avatar = document.createElement('span'); avatar.className = 'requester-avatar'; avatar.textContent = requestor.split(/\s+/).map(part => part[0] || '').slice(0,2).join('').toUpperCase();
        const requesterInfo = document.createElement('div'); const requesterName = document.createElement('strong'); requesterName.textContent = requestor;
        const unit = document.createElement('small'); unit.textContent = unitLine.replace(/^\(Unit:\s*|\)$/g, '');
        const submitted = document.createElement('small'); submitted.textContent = contentDoc.querySelector('.text-gray-400')?.textContent.replace(/^Tanggal Dibuat:\s*/, '').trim() || '';
        const reference = document.createElement('small'); reference.className = 'request-reference'; reference.textContent = idText ? `ID: ${idText.slice(0, 15)}?` : '';
        requesterInfo.append(requesterName, unit, submitted, reference); requesterCell.append(avatar, requesterInfo);
        const volumeCell = document.createElement('td'); volumeCell.className = 'volume-cell'; const volume = document.createElement('strong'); volume.textContent = parseMarkup(row.satuan).body.textContent.trim() || '?';
        const price = document.createElement('small'); price.textContent = parseMarkup(row.harga_barang).body.textContent.trim() || '?'; volumeCell.append(volume, price);
        const totalCell = document.createElement('td'); totalCell.className = 'align-right total-cell'; const total = document.createElement('strong'); total.textContent = totalAmount ? `Rp ${numberFormat.format(Number(totalAmount.replace(/\./g, '').replace(',', '.')) || 0)}` : '?';
        const balance = document.createElement('span'); balance.className = 'balance-box';
        const remainingVolume = String(row.sisa_volume || '').trim();
        const remainingAmount = String(row.sisa_anggaran || '').trim();
        if (remainingVolume || remainingAmount) {
            if (remainingVolume) { const volumeLine = document.createElement('span'); volumeLine.textContent = `Sisa volume ${remainingVolume}`; balance.append(volumeLine); }
            if (remainingAmount) { const amountLine = document.createElement('span'); amountLine.textContent = `Sisa anggaran ${remainingAmount}`; balance.append(amountLine); }
        } else balance.textContent = row.status === 'pending' ? 'Menunggu validasi' : (statusLabels[row.status] || '');
        totalCell.append(total, balance);
        const actions = document.createElement('td'); actions.className = 'approval-actions'; const urls = getActionUrls(row); state.rowUrls ||= new Map(); state.rowUrls.set(String(row.id), urls);
        actions.append(createIconButton('icon-eye', 'Lihat detail', 'table-action action-detail', () => openDetail(String(row.id), urls), !urls.detail));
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
        tr.append(checkCell, numberCell, itemCell, requesterCell, volumeCell, totalCell, actions); return tr;
    };
    const buildListUrl = () => {
        const url = new URL(app.dataset.listUrl, window.location.origin);
        const draw = ++state.draw;
        const query = url.searchParams;
        query.set('draw', String(draw)); query.set('start', String(state.start)); query.set('length', String(state.length));
        query.set('module', document.querySelector('#filterModule').value);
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
        const loadingCell = document.createElement('td'); loadingCell.colSpan = 7;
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
            state.rowUrls = new Map(); state.selected.clear();
            rowsNode.replaceChildren();
            if (!payload.data.length) {
                const td = document.createElement('td'); td.colSpan = 7;
                const empty = document.createElement('div'); empty.className = 'approval-empty';
                const heading = document.createElement('strong'); heading.textContent = 'Tidak ada usulan yang cocok';
                const message = document.createElement('p'); message.textContent = payload.notice || 'Coba ubah kata kunci atau filter. Antrean akan tampil sesuai kewenangan Anda.';
                empty.append(heading, message); td.append(empty); rowsNode.append(td);
            } else payload.data.forEach((row, index) => rowsNode.append(buildRow(row, index)));
            setText(document.querySelector('#approvalPendingCount'), numberFormat.format(payload.data.filter(row => row.status === 'pending').length));
            const end = Math.min(state.start + state.length, state.filtered);
            setText(document.querySelector('#approvalCount'), `${numberFormat.format(state.filtered)} usulan`);
            setText(document.querySelector('#approvalFilteredCount'), numberFormat.format(state.filtered));
            setText(document.querySelector('#paginationInfo'), state.filtered ? `Menampilkan ${numberFormat.format(state.start + 1)}–${numberFormat.format(end)} dari ${numberFormat.format(state.filtered)} usulan` : 'Tidak ada usulan untuk filter ini');
            setText(document.querySelector('#pageIndicator'), state.filtered ? `${Math.floor(state.start / state.length) + 1} / ${Math.max(1, Math.ceil(state.filtered / state.length))}` : '0 / 0');
            document.querySelector('#prevPage').disabled = state.start <= 0;
            document.querySelector('#nextPage').disabled = end >= state.filtered;
            document.querySelector('#selectVisible').checked = false;
            updateBulkBar();
        } catch (error) {
            rowsNode.replaceChildren(); const td = document.createElement('td'); td.colSpan = 7;
            const errorCard = document.createElement('div'); errorCard.className = 'approval-empty is-error'; errorCard.textContent = error.message || 'Terjadi kesalahan saat memuat data.';
            td.append(errorCard); rowsNode.append(td); notice(errorCard.textContent, 'error');
        } finally { state.busy = false; document.querySelector('#refreshApprovals')?.classList.remove('is-loading'); }
    };
    const updateBulkBar = () => {
        const bar = document.querySelector('#bulkBar'); bar.hidden = state.selected.size === 0;
        setText(document.querySelector('#selectedCount'), numberFormat.format(state.selected.size));
        setText(document.querySelector('#selectedPill'), `${numberFormat.format(state.selected.size)} dipilih`);
        document.querySelector('#selectedPill').hidden = state.selected.size === 0;
        document.querySelectorAll('.bulk-inline[data-bulk-action]').forEach(button => { button.disabled = state.selected.size === 0 || (button.dataset.bulkAction === 'approve' && app.dataset.isSuperAdmin === '1'); });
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
            state.selected.forEach(id => body.append('ids[]', id)); body.append('action', state.action.action); body.append('note', note);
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
        if (!state.selected.size) return;
        state.action = { action, bulk: true };
        document.querySelector('#actionModal').hidden = false; document.body.classList.add('modal-open');
        setText(document.querySelector('#actionTitle'), `${{approve:'Setujui',revision:'Minta revisi',reject:'Tolak'}[action]} ${state.selected.size} usulan`);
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
    const closeTagging = () => { if (taggingModal) taggingModal.hidden = true; document.body.classList.remove('modal-open'); };
    const taggingPayload = () => {
        const body = new FormData();
        body.append('module', document.querySelector('#filterModule').value);
        body.append('filter_sumber_dana_id', document.querySelector('#filterSource').value);
        body.append('filter_sub_kegiatan_id', document.querySelector('#filterSubactivity').value);
        body.append('sub_kategori_rkbu_id', document.querySelector('#filterSubcategory').value);
        body.append('approval_status', document.querySelector('#filterStatus').value);
        body.append('target_sumber_dana_id', document.querySelector('#tagTargetSource').value);
        body.append('target_sub_kegiatan_id', document.querySelector('#tagTargetSubactivity').value);
        return body;
    };
    const taggingError = message => { const node = document.querySelector('#taggingError'); node.textContent = message; node.hidden = false; };
    if (taggingModal) {
        document.querySelector('#openBulkTagging').addEventListener('click', () => { taggingModal.hidden = false; document.body.classList.add('modal-open'); document.querySelector('#taggingError').hidden = true; document.querySelector('#taggingPreview').textContent = ''; document.querySelector('#confirmTagging').disabled = true; });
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
    document.querySelector('#resetApprovalFilters').addEventListener('click', () => { params.forEach(selector => { document.querySelector(selector).value = selector === '#filterModule' ? app.dataset.module : ''; }); document.querySelector('#approvalSearch').value = ''; state.start = 0; state.selected.clear(); loadRows(); });
    params.forEach(selector => document.querySelector(selector).addEventListener('change', () => { state.start = 0; state.selected.clear(); loadRows(); }));
    document.querySelector('#pageSize').addEventListener('change', event => { state.length = Number(event.target.value); state.start = 0; loadRows(); });
    document.querySelector('#approvalSearch').addEventListener('input', () => { window.clearTimeout(state.searchTimer); state.searchTimer = window.setTimeout(() => { state.start = 0; loadRows(); }, 300); });
    document.querySelector('#prevPage').addEventListener('click', () => { if (state.start > 0) { state.start = Math.max(0, state.start - state.length); loadRows(); } });
    document.querySelector('#nextPage').addEventListener('click', () => { if (state.start + state.length < state.filtered) { state.start += state.length; loadRows(); } });
    document.addEventListener('keydown', event => { if (event.key === 'Escape') { closeAction(); closeDrawer(); closeTagging(); } });
    loadRows();
});
