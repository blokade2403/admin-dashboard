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
