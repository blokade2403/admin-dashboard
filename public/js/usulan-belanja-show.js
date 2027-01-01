document.addEventListener('DOMContentLoaded', () => {
    const formatMoney = (amount) =>
        `Rp ${new Intl.NumberFormat('id-ID', { maximumFractionDigits: 0 }).format(Math.max(0, Math.round(amount || 0)))}`;

    const getCanonicalRows = () => Array.from(document.querySelectorAll('[data-rincian-row]'));

    const calcRowTotal = (row) => {
        const volume = Number(row.querySelector('.ub-volume-input')?.value || 0);
        const price = Number(row.querySelector('.ub-price-input')?.value || 0);
        const ppn = Number(row.querySelector('.ub-ppn-value')?.value || 0);
        return volume * price * (1 + ppn / 100);
    };

    const recalculate = () => {
        let totalAll = 0;
        const rows = getCanonicalRows();
        rows.forEach((row) => {
            const lineTotal = calcRowTotal(row);
            totalAll += lineTotal;
            const lineOutput = row.querySelector('.ub-line-total');
            if (lineOutput) lineOutput.textContent = formatMoney(lineTotal);
            const cardTotal = document.querySelector(`[data-rcard-id="${row.dataset.linkId}"] [data-rcard-total]`);
            if (cardTotal) cardTotal.textContent = formatMoney(lineTotal);
        });
        ['#ub-meta-total', '#ub-summary-total'].forEach((selector) => {
            const output = document.querySelector(selector);
            if (output) output.textContent = formatMoney(totalAll);
        });
    };

    // Volume stepper buttons (Step 2 table)
    document.addEventListener('click', (event) => {
        const button = event.target.closest('[data-stepper-btn]');
        if (!button) return;
        const wrapper = button.closest('.ub-stepper');
        const input = wrapper?.querySelector('input[type="number"]');
        if (!input || input.disabled) return;
        const stepDir = Number(button.dataset.stepperBtn || 0);
        const current = Number(input.value || 0);
        const min = input.min !== '' ? Number(input.min) : 0;
        const max = input.max !== '' ? Number(input.max) : Infinity;
        const next = Math.min(max, Math.max(min, Math.round((current + stepDir) * 1000) / 1000));
        input.value = String(next);
        input.dispatchEvent(new Event('input', { bubbles: true }));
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

    // Step 2: Rincian Item Usulan (Table / Card / Search / Category / Batch / Pagination / Bulk Delete / Export)
    const section = document.getElementById('ubRincianSection');
    const canonicalRows = getCanonicalRows();
    if (section && canonicalRows.length > 0) {
        const activeRate = Number(section.dataset.ppnRate || 0);
        const canEdit = section.dataset.canEdit === '1';
        const canManage = section.dataset.canManage === '1';
        const formattedRate = new Intl.NumberFormat('id-ID', { maximumFractionDigits: 2 }).format(activeRate);

        const searchInput = document.getElementById('ubRincianSearch');
        const categorySelect = document.getElementById('ubRincianCategory');
        const tabTable = document.getElementById('ubTabTable');
        const tabCard = document.getElementById('ubTabCard');
        const tableView = document.getElementById('ubTableView');
        const cardView = document.getElementById('ubCardView');
        const emptyBox = document.getElementById('ubRincianEmpty');
        const countText = document.getElementById('ubRincianCountText');
        const subtotalEl = document.getElementById('ubRincianSubtotal');
        const perPageEl = document.getElementById('ubRincianPerPage');
        const pageInfoEl = document.getElementById('ubRincianPageInfo');
        const prevBtn = document.getElementById('ubRincianPrev');
        const nextBtn = document.getElementById('ubRincianNext');
        const pageIndEl = document.getElementById('ubRincianPageIndicator');
        const selectAllChk = document.getElementById('ubRincianSelectAll');
        const deleteSelectedBtn = document.getElementById('ubDeleteSelectedBtn');
        const exportBtn = document.getElementById('ubExportItemsBtn');
        const batchBtn = document.getElementById('ubBatchBtn');
        const batchMenu = document.getElementById('ubBatchMenu');

        let viewMode = window.innerWidth < 768 ? 'card' : 'table';
        let currentPage = 1;

        const syncViewTabButtons = () => {
            tabTable?.classList.toggle('is-active', viewMode === 'table');
            tabCard?.classList.toggle('is-active', viewMode === 'card');
            tabTable?.setAttribute('aria-selected', viewMode === 'table' ? 'true' : 'false');
            tabCard?.setAttribute('aria-selected', viewMode === 'card' ? 'true' : 'false');
        };
        syncViewTabButtons();

        const esc = (s) => String(s ?? '').replace(/[&<>"']/g, (c) => ({
            '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'
        }[c]));

        const syncRowPpn = (row) => {
            const toggle = row.querySelector('.ub-ppn-toggle');
            const ppnValue = row.querySelector('.ub-ppn-value');
            const rateLabel = row.querySelector('.ub-ppn-rate');
            const ppnNote = row.querySelector('.ub-r-ppn-note');
            if (!toggle) return;
            const isChecked = Boolean(toggle.checked);
            if (ppnValue) ppnValue.value = isChecked ? String(activeRate) : '0';
            if (rateLabel) {
                rateLabel.textContent = isChecked ? 'Aktif' : 'Nonaktif';
                rateLabel.classList.toggle('is-active', isChecked);
            }
            if (ppnNote) ppnNote.hidden = !isChecked;
        };

        const getFilteredRows = () => {
            const term = (searchInput?.value || '').trim().toLocaleLowerCase();
            const cat = categorySelect?.value || 'all';
            return canonicalRows.filter((row) => {
                const matchCat = cat === 'all' || row.dataset.category === cat;
                const specVal = (row.querySelector('.ub-spec-input')?.value || '').toLocaleLowerCase();
                const matchTerm = !term
                    || (row.dataset.search || '').includes(term)
                    || specVal.includes(term);
                return matchCat && matchTerm;
            });
        };

        const renderCards = (paginatedRows) => {
            if (!cardView) return;
            cardView.innerHTML = paginatedRows.map((row) => {
                const linkId = row.dataset.linkId;
                const isSelected = Boolean(row.querySelector('.ub-r-row-check')?.checked);
                const volVal = row.querySelector('.ub-volume-input')?.value || '0';
                const priceVal = row.querySelector('.ub-price-input')?.value || '0';
                const specVal = row.querySelector('.ub-spec-input')?.value || '';
                const ppnOn = Boolean(row.querySelector('.ub-ppn-toggle')?.checked);
                const lineTotal = calcRowTotal(row);
                const maxFmt = row.dataset.maxFmt || '';
                const satuan = row.dataset.satuan || 'unit';

                return `
                    <div class="ub-rcard ${isSelected ? 'is-selected' : ''}" data-rcard-id="${esc(linkId)}">
                        <div class="ub-rcard-head">
                            <div class="ub-rcard-head-left">
                                <input type="checkbox" class="ub-r-chk" data-card-select="${esc(linkId)}" ${isSelected ? 'checked' : ''} ${canManage ? '' : 'disabled'}>
                                <div>
                                    <h3 class="ub-rcard-title">${esc(row.dataset.name)}</h3>
                                    <div class="ub-r-meta">
                                        <span>${esc(row.dataset.code)}</span>
                                        <span class="ub-r-cat-badge">${esc(row.dataset.category)}</span>
                                        <span class="ub-r-max-badge">Maks: ${esc(maxFmt)} ${esc(satuan)}</span>
                                    </div>
                                </div>
                            </div>
                            ${canManage ? `
                                <button type="submit" form="delete-item-${esc(linkId)}" class="ub-delete-btn" title="Hapus item" aria-label="Hapus ${esc(row.dataset.name)}">
                                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 6h18M8 6V4h8v2M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6m5 5v6m4-6v6"/></svg>
                                </button>
                            ` : ''}
                        </div>

                        <div class="ub-rcard-grid">
                            <div>
                                <label class="ub-rcard-lbl">Volume (${esc(satuan)})</label>
                                <div class="ub-stepper ub-r-stepper" style="max-width:none;">
                                    <button type="button" data-card-step="-1" data-link-id="${esc(linkId)}" ${canEdit ? '' : 'disabled'}>−</button>
                                    <input type="number" data-card-vol="${esc(linkId)}" value="${esc(volVal)}" min="0.001" max="${esc(row.dataset.max)}" step="0.001" ${canEdit ? '' : 'disabled'}>
                                    <button type="button" data-card-step="1" data-link-id="${esc(linkId)}" ${canEdit ? '' : 'disabled'}>+</button>
                                </div>
                            </div>
                            <div>
                                <label class="ub-rcard-lbl">Harga Satuan (Rp)</label>
                                <div class="ub-r-price-wrap">
                                    <span>Rp</span>
                                    <input type="number" data-card-price="${esc(linkId)}" value="${esc(priceVal)}" min="0" step="0.01" ${canEdit ? '' : 'disabled'}>
                                </div>
                            </div>
                        </div>

                        <div>
                            <label class="ub-rcard-lbl">Spesifikasi Usulan</label>
                            <textarea rows="2" class="ub-rcard-spec" data-card-spec="${esc(linkId)}" placeholder="Tuliskan spesifikasi..." ${canEdit ? '' : 'disabled'}>${esc(specVal)}</textarea>
                        </div>

                        <div class="ub-rcard-foot">
                            <div class="ub-ppn-control">
                                <label class="ub-ppn-switch">
                                    <input type="checkbox" data-card-ppn="${esc(linkId)}" ${ppnOn ? 'checked' : ''} ${(!canEdit || activeRate <= 0) ? 'disabled' : ''}>
                                    <span></span>
                                </label>
                                <span class="ub-ppn-rate ${ppnOn ? 'is-active' : ''}">PPN ${esc(formattedRate)}% ${ppnOn ? 'Aktif' : 'Nonaktif'}</span>
                            </div>
                            <div style="text-align:right;">
                                <div style="font-size:10.5px;color:#94a3b8;">Subtotal</div>
                                <div class="ub-subtotal-val" data-rcard-total>${formatMoney(lineTotal)}</div>
                            </div>
                        </div>
                    </div>
                `;
            }).join('');
        };

        const renderRincian = () => {
            const filtered = getFilteredRows();
            const totalFiltered = filtered.length;
            const showAll = perPageEl?.value === 'all';
            const size = showAll ? Math.max(1, totalFiltered) : Number(perPageEl?.value || 10);
            const totalPages = showAll ? 1 : Math.max(1, Math.ceil(totalFiltered / size));
            currentPage = Math.min(Math.max(1, currentPage), totalPages);

            const startIdx = totalFiltered === 0 ? 0 : (currentPage - 1) * size;
            const endIdx = showAll ? totalFiltered : Math.min(startIdx + size, totalFiltered);
            const paginated = filtered.slice(startIdx, endIdx);
            const visibleSet = new Set(paginated);

            let numCounter = startIdx;
            canonicalRows.forEach((row) => {
                const isVis = visibleSet.has(row);
                row.hidden = !isVis;
                const chk = row.querySelector('.ub-r-row-check');
                row.classList.toggle('is-selected', Boolean(chk?.checked));
                if (isVis) {
                    const numEl = row.querySelector('[data-row-num]');
                    if (numEl) numEl.textContent = String(++numCounter);
                }
            });

            if (totalFiltered === 0) {
                if (emptyBox) emptyBox.hidden = false;
                if (tableView) tableView.hidden = true;
                if (cardView) cardView.hidden = true;
            } else {
                if (emptyBox) emptyBox.hidden = true;
                if (viewMode === 'table') {
                    if (tableView) tableView.hidden = false;
                    if (cardView) cardView.hidden = true;
                } else {
                    if (tableView) tableView.hidden = true;
                    if (cardView) cardView.hidden = false;
                    renderCards(paginated);
                }
            }

            if (selectAllChk) {
                selectAllChk.checked = paginated.length > 0 && paginated.every((r) => r.querySelector('.ub-r-row-check')?.checked);
            }

            const selectedRows = canonicalRows.filter((r) => r.querySelector('.ub-r-row-check')?.checked);
            if (deleteSelectedBtn) {
                deleteSelectedBtn.disabled = selectedRows.length === 0;
                const lbl = deleteSelectedBtn.querySelector('span');
                if (lbl) lbl.textContent = selectedRows.length > 0 ? `Hapus Terpilih (${selectedRows.length})` : 'Hapus Terpilih';
            }

            const filteredSubtotal = filtered.reduce((sum, r) => sum + calcRowTotal(r), 0);
            if (countText) countText.textContent = `Total ${totalFiltered} dari ${canonicalRows.length} item ditampilkan`;
            if (subtotalEl) subtotalEl.textContent = formatMoney(filteredSubtotal);

            if (pageInfoEl) {
                pageInfoEl.textContent = totalFiltered === 0
                    ? 'Menampilkan 0 dari 0 item'
                    : `Menampilkan ${startIdx + 1}–${endIdx} dari ${totalFiltered} item`;
            }
            if (pageIndEl) pageIndEl.textContent = String(currentPage);
            if (prevBtn) prevBtn.disabled = currentPage <= 1;
            if (nextBtn) nextBtn.disabled = currentPage >= totalPages;

            recalculate();
        };

        // Sync canonical row inputs -> recalculate & summary
        canonicalRows.forEach((row) => {
            syncRowPpn(row);
            row.querySelector('.ub-volume-input')?.addEventListener('input', renderRincian);
            row.querySelector('.ub-price-input')?.addEventListener('input', renderRincian);
            row.querySelector('.ub-ppn-toggle')?.addEventListener('change', () => {
                syncRowPpn(row);
                renderRincian();
            });
            row.querySelector('.ub-r-row-check')?.addEventListener('change', renderRincian);
            row.querySelector('[data-toggle-spec]')?.addEventListener('click', (e) => {
                const box = row.querySelector('.ub-r-spec-box');
                const btn = e.currentTarget;
                if (!box) return;
                box.hidden = !box.hidden;
                btn.classList.toggle('is-open', !box.hidden);
            });
        });

        // Two-way sync from Card View -> Canonical Table Row
        cardView?.addEventListener('input', (event) => {
            const target = event.target;
            const volLink = target.dataset.cardVol;
            const priceLink = target.dataset.cardPrice;
            const specLink = target.dataset.cardSpec;
            const linkId = volLink || priceLink || specLink;
            if (!linkId) return;
            const row = canonicalRows.find((r) => r.dataset.linkId === linkId);
            if (!row) return;
            if (volLink) row.querySelector('.ub-volume-input').value = target.value;
            if (priceLink) row.querySelector('.ub-price-input').value = target.value;
            if (specLink) row.querySelector('.ub-spec-input').value = target.value;
            recalculate();
            const filteredSubtotal = getFilteredRows().reduce((sum, r) => sum + calcRowTotal(r), 0);
            if (subtotalEl) subtotalEl.textContent = formatMoney(filteredSubtotal);
        });

        cardView?.addEventListener('change', (event) => {
            const target = event.target;
            if (target.dataset.cardSelect) {
                const row = canonicalRows.find((r) => r.dataset.linkId === target.dataset.cardSelect);
                const chk = row?.querySelector('.ub-r-row-check');
                if (chk) { chk.checked = target.checked; renderRincian(); }
            }
            if (target.dataset.cardPpn) {
                const row = canonicalRows.find((r) => r.dataset.linkId === target.dataset.cardPpn);
                const toggle = row?.querySelector('.ub-ppn-toggle');
                if (toggle) {
                    toggle.checked = target.checked;
                    syncRowPpn(row);
                    renderRincian();
                }
            }
        });

        cardView?.addEventListener('click', (event) => {
            const stepBtn = event.target.closest('[data-card-step]');
            if (!stepBtn) return;
            const row = canonicalRows.find((r) => r.dataset.linkId === stepBtn.dataset.linkId);
            const tableInput = row?.querySelector('.ub-volume-input');
            const cardInput = cardView.querySelector(`[data-card-vol="${stepBtn.dataset.linkId}"]`);
            if (!tableInput || !cardInput || tableInput.disabled) return;
            const dir = Number(stepBtn.dataset.cardStep || 0);
            const min = tableInput.min !== '' ? Number(tableInput.min) : 0;
            const max = tableInput.max !== '' ? Number(tableInput.max) : Infinity;
            const next = Math.min(max, Math.max(min, Math.round((Number(tableInput.value || 0) + dir) * 1000) / 1000));
            tableInput.value = String(next);
            cardInput.value = String(next);
            recalculate();
            const filteredSubtotal = getFilteredRows().reduce((sum, r) => sum + calcRowTotal(r), 0);
            if (subtotalEl) subtotalEl.textContent = formatMoney(filteredSubtotal);
        });

        // View tabs
        [tabTable, tabCard].forEach((tab) => {
            tab?.addEventListener('click', () => {
                viewMode = tab.dataset.viewMode || 'table';
                syncViewTabButtons();
                renderRincian();
            });
        });

        // Ensure hidden rows on other pages/views don't block HTML5 form validation
        const updateForm = document.getElementById('updateUsulanItemsForm');
        updateForm?.addEventListener('invalid', (event) => {
            const invalidRow = event.target.closest('[data-rincian-row]');
            if (!invalidRow) return;
            if (invalidRow.hidden || viewMode !== 'table') {
                viewMode = 'table';
                syncViewTabButtons();
                if (searchInput) searchInput.value = '';
                if (categorySelect) categorySelect.value = 'all';
                if (perPageEl) perPageEl.value = 'all';
                currentPage = 1;
                renderRincian();
            }
        }, true);

        // Search, Category & Pagination listeners
        searchInput?.addEventListener('input', () => { currentPage = 1; renderRincian(); });
        categorySelect?.addEventListener('change', () => { currentPage = 1; renderRincian(); });
        perPageEl?.addEventListener('change', () => { currentPage = 1; renderRincian(); });
        prevBtn?.addEventListener('click', () => { currentPage = Math.max(1, currentPage - 1); renderRincian(); });
        nextBtn?.addEventListener('click', () => { currentPage++; renderRincian(); });

        selectAllChk?.addEventListener('change', () => {
            const visible = getFilteredRows().filter((r) => !r.hidden);
            visible.forEach((r) => {
                const chk = r.querySelector('.ub-r-row-check');
                if (chk && !chk.disabled) chk.checked = selectAllChk.checked;
            });
            renderRincian();
        });

        // Batch Menu
        batchBtn?.addEventListener('click', (e) => {
            e.stopPropagation();
            if (!batchMenu) return;
            batchMenu.hidden = !batchMenu.hidden;
            batchBtn.setAttribute('aria-expanded', batchMenu.hidden ? 'false' : 'true');
        });
        document.addEventListener('click', (e) => {
            if (batchMenu && !batchMenu.hidden && !batchMenu.contains(e.target) && !batchBtn?.contains(e.target)) {
                batchMenu.hidden = true;
                batchBtn?.setAttribute('aria-expanded', 'false');
            }
        });
        batchMenu?.querySelectorAll('[data-batch-ppn]').forEach((btn) => {
            btn.addEventListener('click', () => {
                const state = btn.dataset.batchPpn === '1';
                canonicalRows.forEach((row) => {
                    const t = row.querySelector('.ub-ppn-toggle');
                    if (t && !t.disabled) {
                        t.checked = state;
                        syncRowPpn(row);
                    }
                });
                batchMenu.hidden = true;
                renderRincian();
            });
        });
        batchMenu?.querySelectorAll('[data-batch-expand]').forEach((btn) => {
            btn.addEventListener('click', () => {
                const open = btn.dataset.batchExpand === '1';
                canonicalRows.forEach((row) => {
                    const box = row.querySelector('.ub-r-spec-box');
                    const toggleBtn = row.querySelector('[data-toggle-spec]');
                    if (box) box.hidden = !open;
                    if (toggleBtn) toggleBtn.classList.toggle('is-open', open);
                });
                batchMenu.hidden = true;
            });
        });

        // Export Excel (.csv UTF-8 BOM)
        exportBtn?.addEventListener('click', () => {
            const headers = ['No', 'Kode RKBU', 'Nama Item', 'Kategori', 'Volume', 'Satuan', 'Harga Satuan', 'PPN (%)', 'Subtotal', 'Spesifikasi'];
            const lines = [headers.join(';')];
            getFilteredRows().forEach((row, idx) => {
                const cols = [
                    idx + 1,
                    row.dataset.code || '',
                    row.dataset.name || '',
                    row.dataset.category || '',
                    row.querySelector('.ub-volume-input')?.value || 0,
                    row.dataset.satuan || '',
                    row.querySelector('.ub-price-input')?.value || 0,
                    row.querySelector('.ub-ppn-value')?.value || 0,
                    Math.round(calcRowTotal(row)),
                    (row.querySelector('.ub-spec-input')?.value || '').replace(/[\r\n;]+/g, ' '),
                ].map((v) => `"${String(v).replace(/"/g, '""')}"`);
                lines.push(cols.join(';'));
            });
            const blob = new Blob(['\uFEFF' + lines.join('\r\n')], { type: 'text/csv;charset=utf-8;' });
            const url = URL.createObjectURL(blob);
            const a = document.createElement('a');
            a.href = url;
            a.download = `rincian-usulan-belanja-${new Date().toISOString().slice(0, 10)}.csv`;
            document.body.appendChild(a);
            a.click();
            a.remove();
            URL.revokeObjectURL(url);
        });

        // Bulk delete selected items using existing destroy route
        deleteSelectedBtn?.addEventListener('click', async () => {
            const selected = canonicalRows.filter((r) => r.querySelector('.ub-r-row-check')?.checked && r.dataset.destroyUrl);
            if (!selected.length) return;
            if (!window.confirm(`Hapus ${selected.length} item yang dipilih dari rincian usulan?`)) return;

            deleteSelectedBtn.disabled = true;
            const token = document.querySelector('meta[name="csrf-token"]')?.content || '';
            for (const row of selected) {
                const fd = new FormData();
                fd.append('_token', token);
                fd.append('_method', 'DELETE');
                await fetch(row.dataset.destroyUrl, {
                    method: 'POST',
                    body: fd,
                    headers: { 'X-Requested-With': 'XMLHttpRequest' },
                    credentials: 'same-origin',
                });
            }
            window.location.reload();
        });

        renderRincian();
    }

    recalculate();
});
