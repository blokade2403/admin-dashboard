document.addEventListener('DOMContentLoaded', () => {
    const app = document.querySelector('#plannerApp');
    if (!app) return;
    const tasks = JSON.parse(app.dataset.tasks || '[]');
    const state = { month: new Date(`${app.dataset.month}-01T12:00:00`), status: 'all', query: '' };
    const rows = document.querySelector('#taskRows');
    const grid = document.querySelector('#calendarGrid');
    const modal = document.querySelector('#taskModal');
    const overlay = document.querySelector('#taskOverlay');
    const form = document.querySelector('#taskForm');
    const formError = document.querySelector('#formError');
    const pad = value => String(value).padStart(2, '0');
    const dateString = date => `${date.getFullYear()}-${pad(date.getMonth() + 1)}-${pad(date.getDate())}`;
    const esc = value => String(value ?? '').replace(/[&<>"']/g, char => ({ '&':'&amp;', '<':'&lt;', '>':'&gt;', '"':'&quot;', "'":'&#39;' }[char]));
    const dayLabel = date => new Intl.DateTimeFormat('id-ID', { day: '2-digit', month: 'short', year: 'numeric' }).format(date);
    const sameDay = (a, b) => a === b;
    const urgent = task => !task.doneDate && new Date(task.deadline) <= new Date(Date.now() + 86400000);
    const isDone = task => Boolean(task.doneDate);
    const monthUrl = month => app.dataset.reportUrl.replace('__MONTH__', `${month.getFullYear()}-${pad(month.getMonth() + 1)}`);
    const setReportUrl = () => { document.querySelector('#reportLink').href = monthUrl(state.month); document.querySelector('#reportLink span').textContent = `Pratinjau laporan ${new Intl.DateTimeFormat('id-ID', { month: 'long', year: 'numeric' }).format(state.month)}`; };
    const renderCalendar = () => {
        const year = state.month.getFullYear(), month = state.month.getMonth();
        document.querySelector('#monthLabel').textContent = new Intl.DateTimeFormat('id-ID', { month: 'long', year: 'numeric' }).format(state.month);
        grid.replaceChildren();
        const first = new Date(year, month, 1);
        const start = new Date(year, month, 1 - first.getDay());
        for (let i = 0; i < 42; i++) {
            const day = new Date(start); day.setDate(start.getDate() + i);
            const key = dateString(day);
            const cell = document.createElement('div'); cell.className = `calendar-day${day.getMonth() !== month ? ' outside' : ''}${sameDay(key, dateString(new Date())) ? ' today' : ''}`;
            const number = document.createElement('span'); number.className = 'calendar-day-number'; number.textContent = day.getDate(); cell.append(number);
            tasks.filter(task => task.deadline.slice(0, 10) === key).slice(0, 2).forEach(task => {
                const chip = document.createElement('button'); chip.type = 'button'; chip.className = `calendar-event ${isDone(task) ? 'done' : urgent(task) ? 'urgent' : 'scheduled'}`;
                chip.textContent = task.information; chip.title = task.information; chip.dataset.taskOpen = task.id; cell.append(chip);
            });
            const more = tasks.filter(task => task.deadline.slice(0, 10) === key).length - 2;
            if (more > 0) { const extra = document.createElement('small'); extra.className = 'calendar-more'; extra.textContent = `+${more} agenda`; cell.append(extra); }
            grid.append(cell);
        }
        setReportUrl();
    };
    const filtered = () => tasks.filter(task => {
        if (state.status === 'done' && !isDone(task)) return false;
        if (state.status === 'urgent' && !urgent(task)) return false;
        return `${task.information} ${task.sender}`.toLocaleLowerCase().includes(state.query);
    });
    const renderRows = () => {
        rows.replaceChildren();
        const list = filtered();
        list.forEach((task, index) => {
            const tr = document.createElement('tr'); tr.dataset.taskOpen = task.id;
            const status = isDone(task) ? '<span class="task-status done"><i></i>Selesai</span>' : urgent(task) ? '<span class="task-status urgent"><i></i>Perlu perhatian</span>' : '<span class="task-status scheduled"><i></i>Terjadwal</span>';
            tr.innerHTML = `<td>${index + 1}</td><td>${esc(task.infoDateLabel)}</td><td class="task-information"><strong>${esc(task.information.slice(0, 135))}${task.information.length > 135 ? '…' : ''}</strong><button type="button" data-task-open="${task.id}">Lihat selengkapnya →</button></td><td><span class="sender-chip">${esc(task.sender)}</span></td><td><strong>${esc(task.deadlineLabel.split(' • ')[0])}</strong><small>${esc(task.deadlineLabel.split(' • ')[1])} WIB</small></td><td>${status}</td><td>${esc(task.doneDateLabel || '—')}</td><td>${task.link ? `<a class="open-link" href="${esc(task.link)}" target="_blank" rel="noopener">Buka link</a>` : '<span class="muted">—</span>'}</td><td class="task-actions"><button type="button" title="Tandai selesai" data-complete="${task.id}" ${isDone(task) ? 'disabled' : ''}>✓</button><button type="button" title="Edit tugas" data-edit="${task.id}">✎</button><button type="button" title="Hapus tugas" data-delete="${task.id}">×</button></td>`;
            rows.append(tr);
        });
        if (!list.length) rows.innerHTML = '<tr><td class="empty-row" colspan="9">Tidak ada tugas yang cocok dengan filter ini.</td></tr>';
        document.querySelector('#taskCount').textContent = `Menampilkan ${list.length} dari ${tasks.length} tugas perencanaan`;
        document.querySelectorAll('.task-tabs button').forEach(button => button.classList.toggle('active', button.dataset.status === state.status));
    };
    const showTask = task => {
        if (!task) return;
        document.querySelector('#drawerTaskTitle').textContent = 'Detail Tugas Perencanaan';
        document.querySelector('#drawerTaskSender').textContent = `Agenda #${task.id} • Pengirim: ${task.sender}`;
        const status = isDone(task) ? 'Selesai' : urgent(task) ? 'Perlu perhatian' : 'Terjadwal';
        document.querySelector('#drawerBody').innerHTML = `<div class="drawer-statusline"><div><small>STATUS PENYELESAIAN</small><span class="task-status ${isDone(task) ? 'done' : urgent(task) ? 'urgent' : 'scheduled'}"><i></i>${status}</span></div><div><small>BATAS WAKTU (DEADLINE)</small><strong>${esc(task.deadlineLabel)} WIB</strong></div></div><div class="drawer-facts"><div><small>TANGGAL INFORMASI</small><strong>${esc(task.infoDateLabel)}</strong></div><div><small>INSTANSI / TUGAS DARI</small><strong>${esc(task.sender)}</strong></div></div><h3>Informasi &amp; Instruksi Lengkap</h3><div class="drawer-info">${esc(task.information)}</div>${task.notes ? `<h3>Keterangan Tambahan</h3><div class="drawer-info">${esc(task.notes)}</div>` : ''}${task.link ? `<a class="drawer-link" href="${esc(task.link)}" target="_blank" rel="noopener"><span><b>TAUTAN KERTAS KERJA / PORTAL</b><small>${esc(task.link)}</small></span><strong>Buka Link</strong></a>` : ''}`;
        const footer = document.querySelector('#drawerFooter'); footer.innerHTML = `<button class="planner-button secondary" data-edit="${task.id}">✎ Edit Tugas</button><button class="planner-button primary" data-complete="${task.id}" ${isDone(task) ? 'disabled' : ''}>✓ Tandai Selesai Sekarang</button>`;
        overlay.hidden = false;
    };
    const closeModal = () => { modal.hidden = true; formError.hidden = true; };
    const closeDrawer = () => { overlay.hidden = true; };
    const openForm = task => {
        form.reset(); formError.hidden = true; document.querySelector('#methodField').innerHTML = '';
        form.action = task ? app.dataset.updateTemplate.replace('__ID__', encodeURIComponent(task.id)) : app.dataset.storeUrl;
        document.querySelector('#taskModalTitle').textContent = task ? 'Edit Tugas Perencanaan' : 'Tambah Tugas Perencanaan';
        if (task) {
            document.querySelector('#methodField').innerHTML = '<input type="hidden" name="_method" value="PUT">';
            form.elements.tanggal_informasi.value = task.infoDate; form.elements.tugas_dari.value = task.sender;
            form.elements.informasi_tugas.value = task.information; form.elements.tanggal_selesai.value = task.doneDate || '';
            form.elements.link_tugas.value = task.link || ''; form.elements.keterangan.value = task.notes || '';
            document.querySelector('#deadlineDate').value = task.deadline.slice(0, 10); document.querySelector('#deadlineTime').value = task.deadline.slice(11, 16);
        } else {
            form.elements.tanggal_informasi.value = dateString(new Date());
            document.querySelector('#deadlineDate').value = dateString(new Date());
        }
        modal.hidden = false;
    };
    const submitTaskForm = () => {
        form.elements.dateline_tugas.value = `${document.querySelector('#deadlineDate').value} ${document.querySelector('#deadlineTime').value}:00`;
    };
    const postAction = async (url, method, data = {}) => {
        const formData = new FormData(); Object.entries(data).forEach(([key, value]) => formData.append(key, value));
        formData.append('_method', method);
        const response = await fetch(url, { method: 'POST', headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '' }, body: formData });
        if (!response.ok) throw new Error('Perubahan tugas gagal disimpan.');
        window.location.reload();
    };
    const act = event => {
        const complete = event.target.closest('[data-complete]');
        if (complete) { event.stopPropagation(); const task = tasks.find(item => String(item.id) === complete.dataset.complete); if (task && confirm('Tandai tugas ini selesai?')) postAction(app.dataset.updateTemplate.replace('__ID__', task.id), 'PUT', { tanggal_informasi: task.infoDate, tugas_dari: task.sender, informasi_tugas: task.information, dateline_tugas: task.deadline, tanggal_selesai: dateString(new Date()), link_tugas: task.link || '', keterangan: task.notes || '' }); return; }
        const edit = event.target.closest('[data-edit]');
        if (edit) { event.stopPropagation(); closeDrawer(); openForm(tasks.find(item => String(item.id) === edit.dataset.edit)); return; }
        const remove = event.target.closest('[data-delete]');
        if (remove) { event.stopPropagation(); const task = tasks.find(item => String(item.id) === remove.dataset.delete); if (task && confirm('Hapus tugas ini? Tindakan ini tidak dapat dibatalkan.')) postAction(app.dataset.deleteTemplate.replace('__ID__', task.id), 'DELETE'); return; }
        const open = event.target.closest('[data-task-open]'); if (open) showTask(tasks.find(item => String(item.id) === open.dataset.taskOpen));
    };
    document.querySelector('#addTask').addEventListener('click', () => openForm());
    document.querySelector('#monthPrev').addEventListener('click', () => { state.month.setMonth(state.month.getMonth() - 1); renderCalendar(); });
    document.querySelector('#monthNext').addEventListener('click', () => { state.month.setMonth(state.month.getMonth() + 1); renderCalendar(); });
    document.querySelector('#todayButton').addEventListener('click', () => { state.month = new Date(); renderCalendar(); });
    document.querySelectorAll('[data-month-offset]').forEach(button => button.addEventListener('click', () => { state.month = new Date(new Date().getFullYear(), new Date().getMonth() + Number(button.dataset.monthOffset), 1); renderCalendar(); }));
    document.querySelectorAll('.task-tabs button').forEach(button => button.addEventListener('click', () => { state.status = button.dataset.status; renderRows(); }));
    document.querySelector('#taskSearch').addEventListener('input', event => { state.query = event.target.value.trim().toLocaleLowerCase(); renderRows(); });
    document.addEventListener('click', act);
    document.querySelectorAll('[data-close-modal]').forEach(button => button.addEventListener('click', closeModal));
    document.querySelectorAll('[data-close-drawer]').forEach(button => button.addEventListener('click', closeDrawer));
    modal.addEventListener('click', event => { if (event.target === modal) closeModal(); });
    overlay.addEventListener('click', event => { if (event.target === overlay) closeDrawer(); });
    form.addEventListener('submit', submitTaskForm);
    document.addEventListener('keydown', event => { if (event.key === 'Escape') { closeModal(); closeDrawer(); } });
    renderCalendar(); renderRows();
});
