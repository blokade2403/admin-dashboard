document.addEventListener('DOMContentLoaded', () => {
    const modal = document.querySelector('#rbaItemModal');
    const form = document.querySelector('#rbaItemForm');
    if (!modal || !form) return;
    const idField = document.querySelector('#editingRbaItemId');
    const method = document.querySelector('#rbaItemMethod');
    const close = () => { modal.hidden = true; };
    const openCreate = () => {
        form.reset();
        form.action = form.dataset.storeUrl || new URL(window.location.href).origin + '/rba-ikhtisar/items';
        idField.value = '';
        method.replaceChildren();
        document.querySelector('#rbaModalTitle').textContent = 'Tambah baris Ikhtisar';
        modal.hidden = false;
    };
    const openEdit = button => {
        idField.value = button.dataset.id;
        form.action = form.dataset.updateTemplate.replace('__ID__', encodeURIComponent(button.dataset.id));
        method.innerHTML = '<input type="hidden" name="_method" value="PUT">';
        form.elements.section.value = button.dataset.section;
        form.elements.urutan.value = button.dataset.order;
        form.elements.kode_ikhtisar.value = button.dataset.code || '';
        form.elements.nama_ikhtisar.value = button.dataset.name || '';
        form.elements.jenis_baris.value = button.dataset.kind;
        form.elements.level.value = button.dataset.level || 0;
        document.querySelector('#rbaModalTitle').textContent = 'Edit baris Ikhtisar';
        modal.hidden = false;
    };
    form.dataset.storeUrl = form.action;
    document.querySelector('#addRbaItem')?.addEventListener('click', openCreate);
    document.querySelectorAll('.edit-rba-item').forEach(button => button.addEventListener('click', () => openEdit(button)));
    document.querySelectorAll('[data-close-rba-modal]').forEach(button => button.addEventListener('click', close));
    modal.addEventListener('click', event => { if (event.target === modal) close(); });
    document.addEventListener('keydown', event => { if (event.key === 'Escape') close(); });
    if (modal.dataset.reopen === '1') {
        const id = idField.value;
        if (id) {
            form.action = form.dataset.updateTemplate.replace('__ID__', encodeURIComponent(id));
            method.innerHTML = '<input type="hidden" name="_method" value="PUT">';
            document.querySelector('#rbaModalTitle').textContent = 'Edit baris Ikhtisar';
        }
        modal.hidden = false;
    }
});

document.addEventListener('DOMContentLoaded', () => {
    const table = document.querySelector('.rba-table');
    if (!table) return;
    const rows = [...table.querySelectorAll('tbody tr[data-section]')];
    let section = 'all';
    const search = document.querySelector('#rbaSearch');
    const hideZero = document.querySelector('#hideZero');
    const applyFilters = () => {
        let hiddenByCollapse = false;
        let parentLevel = -1;
        rows.forEach(row => {
            const level = Number(row.dataset.level || 0);
            if (level <= parentLevel) { hiddenByCollapse = false; parentLevel = -1; }
            const term = (search?.value || '').toLocaleLowerCase('id');
            const sectionMatch = section === 'all' || (section === 'belanja' ? row.dataset.section.startsWith('belanja') : row.dataset.section === section);
            const match = sectionMatch && row.textContent.toLocaleLowerCase('id').includes(term) && !(hideZero?.checked && Number(row.dataset.amount || 0) === 0) && !hiddenByCollapse;
            row.hidden = !match;
            row.dataset.filterVisible = String(sectionMatch && row.textContent.toLocaleLowerCase('id').includes(term) && !(hideZero?.checked && Number(row.dataset.amount || 0) === 0));
            if (row.dataset.collapsed === 'true' && match) { hiddenByCollapse = true; parentLevel = level; }
        });
    };
    document.querySelectorAll('[data-rba-section]').forEach(button => button.addEventListener('click', () => {
        section = button.dataset.rbaSection;
        document.querySelectorAll('[data-rba-section]').forEach(tab => tab.classList.toggle('active', tab === button));
        applyFilters();
    }));
    search?.addEventListener('input', applyFilters);
    hideZero?.addEventListener('change', applyFilters);
    document.querySelector('#compactRows')?.addEventListener('change', event => document.querySelector('.rba-table-card')?.classList.toggle('compact', event.target.checked));
    const collapse = document.querySelector('#toggleRows');
    collapse?.addEventListener('click', () => {
        const collapsing = collapse.dataset.collapsed !== 'true';
        rows.forEach((row, index) => {
            const level = Number(row.dataset.level || 0);
            const hasChildren = rows.slice(index + 1).some(next => Number(next.dataset.level || 0) > level);
            row.dataset.collapsed = String(collapsing && hasChildren);
        });
        collapse.dataset.collapsed = String(collapsing);
        collapse.innerHTML = collapsing ? '⌄ &nbsp; Buka Semua' : '⌃ &nbsp; Tutup Semua';
        applyFilters();
    });
    document.querySelector('#exportRba')?.addEventListener('click', () => {
        const visibleRows = [...table.querySelectorAll('tr')].filter(row => !row.hidden);
        const csv = visibleRows.map(row => [...row.querySelectorAll('th,td')].filter(cell => !cell.classList.contains('rba-actions')).map(cell => `"${cell.innerText.replace(/\s+/g, ' ').replaceAll('"', '""').trim()}"`).join(';')).join('\r\n');
        const blob = new Blob(['\ufeff' + csv], { type: 'text/csv;charset=utf-8' });
        const link = document.createElement('a'); link.href = URL.createObjectURL(blob); link.download = 'ikhtisar-rba.csv'; link.click(); URL.revokeObjectURL(link.href);
    });
});
