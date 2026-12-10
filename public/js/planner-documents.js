document.addEventListener('DOMContentLoaded', () => {
    const app = document.querySelector('#documentsApp');
    if (!app) return;
    const modal = document.querySelector('#documentModal');
    const form = document.querySelector('#documentForm');
    const yearSelect = document.querySelector('#documentYear');
    const phaseSelect = document.querySelector('#documentPhase');
    const fileInput = document.querySelector('#documentFile');
    const years = JSON.parse(app.dataset.years || '[]');
    const allPhases = [...phaseSelect.options].map(option => ({ value: option.value, text: option.text }));
    const updatePhases = (phaseId = phaseSelect.value) => {
        const selectedYear = years.find(year => year.id === yearSelect.value);
        const allowedPhase = selectedYear?.fase || '';
        phaseSelect.replaceChildren(new Option('Pilih tahapan', ''));
        allPhases.filter(phase => phase.value && (!allowedPhase || phase.value === allowedPhase))
            .forEach(phase => phaseSelect.add(new Option(phase.text, phase.value)));
        phaseSelect.value = [...phaseSelect.options].some(option => option.value === phaseId) ? phaseId : '';
    };
    const close = () => { modal.hidden = true; };
    const openNew = () => {
        form.reset();
        document.querySelector('#documentMethod').replaceChildren();
        form.action = form.dataset.storeUrl || form.action;
        document.querySelector('#documentModalTitle').textContent = 'Unggah Dokumen Perencanaan';
        document.querySelector('#fileRequired').hidden = false;
        document.querySelector('#currentFile').textContent = '';
        fileInput.required = true;
        updatePhases('');
        modal.hidden = false;
    };
    const openEdit = button => {
        form.reset();
        form.action = app.dataset.editTemplate.replace('__ID__', encodeURIComponent(button.dataset.documentEdit));
        document.querySelector('#documentMethod').innerHTML = '<input type="hidden" name="_method" value="PUT">';
        document.querySelector('#documentModalTitle').textContent = 'Edit Dokumen Perencanaan';
        yearSelect.value = button.dataset.year;
        updatePhases(button.dataset.phase);
        form.elements.judul.value = button.dataset.title || '';
        form.elements.keterangan.value = button.dataset.notes || '';
        fileInput.required = false;
        document.querySelector('#fileRequired').hidden = true;
        document.querySelector('#currentFile').textContent = `Berkas saat ini: ${button.dataset.filename}. Pilih berkas baru bila ingin menggantinya.`;
        modal.hidden = false;
    };
    form.dataset.storeUrl = form.action;
    document.querySelector('#addDocument').addEventListener('click', openNew);
    document.querySelectorAll('[data-document-close]').forEach(button => button.addEventListener('click', close));
    document.querySelectorAll('[data-document-edit]').forEach(button => button.addEventListener('click', () => openEdit(button)));
    yearSelect.addEventListener('change', () => updatePhases(''));
    modal.addEventListener('click', event => { if (event.target === modal) close(); });
    document.addEventListener('keydown', event => { if (event.key === 'Escape') close(); });
    updatePhases(phaseSelect.value);
    if (modal.dataset.reopen === '1') {
        updatePhases(phaseSelect.value);
        fileInput.required = !document.querySelector('#documentMethod input[name="_method"]');
        modal.hidden = false;
    }
});
