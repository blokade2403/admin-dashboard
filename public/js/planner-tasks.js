document.addEventListener('DOMContentLoaded', () => {
    const app = document.querySelector('#plannerApp');
    if (!app) return;

    const tasks = JSON.parse(app.dataset.tasks || '[]');
    const sessionYear = app.dataset.sessionYear ? Number(app.dataset.sessionYear) : null;
    const state = {
        month: new Date(`${app.dataset.month}-01T12:00:00`),
        status: 'all',
        query: '',
    };

    const rows = document.querySelector('#taskRows');
    const emptyState = document.querySelector('#taskEmptyState');
    const grid = document.querySelector('#calendarGrid');
    const modal = document.querySelector('#taskModal');
    const overlay = document.querySelector('#taskOverlay');
    const form = document.querySelector('#taskForm');
    const formError = document.querySelector('#formError');

    const pad = value => String(value).padStart(2, '0');
    const dateString = date => `${date.getFullYear()}-${pad(date.getMonth() + 1)}-${pad(date.getDate())}`;
    const esc = value => String(value ?? '').replace(/[&<>"']/g, char => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[char]));
    const sameDay = (a, b) => a === b;
    const isDone = task => Boolean(task.doneDate);
    const urgent = task => !task.doneDate && new Date(task.deadline) <= new Date(Date.now() + 86400000);
    const isScheduled = task => !isDone(task) && !urgent(task);

    const monthUrl = month => app.dataset.reportUrl.replace('__MONTH__', `${month.getFullYear()}-${pad(month.getMonth() + 1)}`);

    const setReportUrl = () => {
        const link = document.querySelector('#reportLink');
        if (!link) return;
        link.href = monthUrl(state.month);
        const span = link.querySelector('span');
        if (span) {
            span.textContent = `Pratinjau laporan ${new Intl.DateTimeFormat('id-ID', { month: 'long', year: 'numeric' }).format(state.month)}`;
        }
    };

    const renderMonthShortcuts = () => {
        const container = document.querySelector('#monthShortcuts');
        if (!container) return;
        const viewYear = state.month.getFullYear();
        const viewMonth = state.month.getMonth();
        const shortNames = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agt', 'Sep', 'Okt', 'Nov', 'Des'];

        const taskMonths = [...new Set(
            tasks
                .filter(t => Number(t.deadline.slice(0, 4)) === viewYear)
                .map(t => Number(t.deadline.slice(5, 7)) - 1)
        )].sort((a, b) => a - b);

        let months = taskMonths.length ? taskMonths : [7, 8, 9, 10];
        if (months.length < 4) {
            [0, 7, 8, 9, 10].forEach(m => {
                if (months.length < 4 && !months.includes(m)) months.push(m);
            });
            months.sort((a, b) => a - b);
        } else if (months.length > 5) {
            months = months.slice(0, 5);
        }

        container.innerHTML = months.map(m => `
            <button type="button" data-jump-month="${m}" class="${m === viewMonth ? 'active' : ''}">${shortNames[m]}</button>
        `).join('');

        container.querySelectorAll('[data-jump-month]').forEach(btn => {
            btn.addEventListener('click', () => {
                state.month = new Date(viewYear, Number(btn.dataset.jumpMonth), 1);
                renderCalendar();
            });
        });
    };

    const renderCalendar = () => {
        const year = state.month.getFullYear();
        const month = state.month.getMonth();
        const monthLabel = document.querySelector('#monthLabel');
        if (monthLabel) {
            monthLabel.textContent = new Intl.DateTimeFormat('id-ID', { month: 'long', year: 'numeric' }).format(state.month);
        }
        renderMonthShortcuts();

        grid.replaceChildren();
        const first = new Date(year, month, 1);
        const start = new Date(year, month, 1 - first.getDay());
        const daysInMonth = new Date(year, month + 1, 0).getDate();
        const totalCells = first.getDay() + daysInMonth > 35 ? 42 : 35;

        for (let i = 0; i < totalCells; i++) {
            const day = new Date(start);
            day.setDate(start.getDate() + i);
            const key = dateString(day);
            const cell = document.createElement('div');
            cell.className = `calendar-day${day.getMonth() !== month ? ' outside' : ''}${sameDay(key, dateString(new Date())) ? ' today' : ''}`;

            const number = document.createElement('span');
            number.className = 'calendar-day-number';
            number.textContent = day.getDate();
            cell.append(number);

            const dayTasks = tasks.filter(task => task.deadline.slice(0, 10) === key);
            dayTasks.slice(0, 2).forEach(task => {
                const chip = document.createElement('button');
                chip.type = 'button';
                chip.className = `calendar-event ${isDone(task) ? 'done' : urgent(task) ? 'urgent' : 'scheduled'}`;
                chip.textContent = task.information;
                chip.title = task.information;
                chip.dataset.taskOpen = task.id;
                cell.append(chip);
            });

            const more = dayTasks.length - 2;
            if (more > 0) {
                const extra = document.createElement('small');
                extra.className = 'calendar-more';
                extra.textContent = `+${more} agenda`;
                cell.append(extra);
            }
            grid.append(cell);
        }
        setReportUrl();
    };

    const getYearBadgeHtml = year => {
        if (sessionYear && Number(year) === sessionYear) {
            return `<span class="ta-badge is-session">${esc(year)}</span>`;
        }
        if (sessionYear && Number(year) === sessionYear - 1) {
            return `<span class="ta-badge is-recent">${esc(year)}</span>`;
        }
        return `<span class="ta-badge">${esc(year)}</span>`;
    };

    const filtered = () => tasks.filter(task => {
        if (state.status === 'done' && !isDone(task)) return false;
        if (state.status === 'urgent' && !urgent(task)) return false;
        if (state.status === 'scheduled' && !isScheduled(task)) return false;
        return `${task.information} ${task.sender} ${task.year}`.toLocaleLowerCase('id').includes(state.query);
    });

    const renderRows = () => {
        rows.replaceChildren();
        const list = filtered();
        list.forEach((task, index) => {
            const tr = document.createElement('tr');
            tr.dataset.taskOpen = task.id;

            const done = isDone(task);
            const status = done
                ? '<span class="task-status done"><i></i>Selesai</span>'
                : urgent(task)
                    ? '<span class="task-status urgent"><i></i>Perlu Perhatian</span>'
                    : '<span class="task-status scheduled"><i></i>Terjadwal</span>';

            const truncated = task.information.length > 125
                ? `${task.information.slice(0, 125)}...`
                : task.information;

            tr.innerHTML = `
                <td>${index + 1}</td>
                <td>${getYearBadgeHtml(task.year)}</td>
                <td class="task-date-cell">${esc(task.infoDateLabel)}</td>
                <td class="task-information">
                    <strong class="${done ? 'is-done' : ''}">${esc(truncated)}</strong>
                    <button type="button" data-task-open="${task.id}">Lihat selengkapnya →</button>
                </td>
                <td><span class="sender-chip">${esc(task.sender)}</span></td>
                <td class="deadline-cell">
                    <span class="deadline-date-row">
                        <svg viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="5" width="18" height="16" rx="2"/><path d="M16 3v4M8 3v4M3 10h18"/></svg>
                        ${esc(task.deadlineDateLabel)}
                    </span>
                    <span class="deadline-time-row">${esc(task.deadlineTimeLabel)}</span>
                </td>
                <td>${status}</td>
                <td class="task-date-cell">${esc(task.doneDateLabel || '—')}</td>
                <td class="text-center">
                    ${task.link
                        ? `<a class="open-link" href="${esc(task.link)}" target="_blank" rel="noopener">Buka link <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M15 3h6v6"/><path d="M10 14 21 3"/><path d="M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6"/></svg></a>`
                        : '<span class="muted">—</span>'}
                </td>
                <td>
                    <div class="task-actions">
                        <button type="button" class="${done ? 'is-done' : ''}" title="Tandai selesai" data-complete="${task.id}" ${done ? 'disabled' : ''}>
                            <svg viewBox="0 0 24 24"><path d="m5 12 4 4L19 6"/></svg>
                        </button>
                        <button type="button" title="Edit tugas" data-edit="${task.id}">
                            <svg viewBox="0 0 24 24"><path d="M12 20h9"/><path d="M16.5 3.5a2.1 2.1 0 0 1 3 3L7 19l-4 1 1-4Z"/></svg>
                        </button>
                        <button type="button" title="Hapus tugas" data-delete="${task.id}">
                            <svg viewBox="0 0 24 24"><path d="M18 6 6 18M6 6l12 12"/></svg>
                        </button>
                    </div>
                </td>
            `;
            rows.append(tr);
        });

        if (emptyState) {
            emptyState.hidden = list.length > 0;
        }
        const countEl = document.querySelector('#taskCount');
        if (countEl) {
            countEl.textContent = `Menampilkan ${list.length} dari ${tasks.length} tugas perencanaan`;
        }
        document.querySelectorAll('.task-tabs button').forEach(button => {
            button.classList.toggle('active', button.dataset.status === state.status);
        });
    };

    const showTask = task => {
        if (!task) return;
        document.querySelector('#drawerTaskTitle').textContent = 'Rincian Tugas';
        document.querySelector('#drawerTaskSender').textContent = `Agenda #${task.id} • Pengirim: ${task.sender}`;
        const done = isDone(task);
        const statusLabel = done ? 'Selesai' : urgent(task) ? 'Perlu Perhatian' : 'Terjadwal';
        const statusClass = done ? 'done' : urgent(task) ? 'urgent' : 'scheduled';

        document.querySelector('#drawerBody').innerHTML = `
            <div class="drawer-statusline">
                <div class="drawer-badges">
                    ${getYearBadgeHtml(task.year)}
                    <span class="task-status ${statusClass}"><i></i>${statusLabel}</span>
                </div>
                <span class="drawer-received">Diterima: ${esc(task.infoDateLabel)}</span>
            </div>
            <div class="drawer-info">${esc(task.information)}</div>
            <div class="drawer-facts">
                <div>
                    <small>Pengirim</small>
                    <strong>${esc(task.sender)}</strong>
                </div>
                <div>
                    <small>Deadline</small>
                    <strong>${esc(task.deadlineDateLabel)}</strong>
                    <span>${esc(task.deadlineTimeLabel)}</span>
                </div>
            </div>
            ${task.notes ? `<div><span class="drawer-notes-title">Keterangan Tambahan</span><div class="drawer-info">${esc(task.notes)}</div></div>` : ''}
            ${task.link ? `<a class="drawer-link" href="${esc(task.link)}" target="_blank" rel="noopener"><span>${esc(task.link)}</span><strong>Buka</strong></a>` : ''}
        `;

        const footer = document.querySelector('#drawerFooter');
        footer.innerHTML = `
            <button type="button" class="planner-button ${done ? 'secondary' : 'emerald'}" data-complete="${task.id}" ${done ? 'disabled' : ''}>
                <svg><use href="#icon-check"/></svg>
                <span>${done ? 'Sudah Selesai' : 'Tandai Selesai'}</span>
            </button>
            <button type="button" class="planner-button secondary" data-edit="${task.id}">
                <svg><use href="#icon-edit"/></svg>
                <span>Edit</span>
            </button>
        `;
        overlay.hidden = false;
    };

    const closeModal = () => {
        modal.hidden = true;
        if (formError) formError.hidden = true;
    };

    const closeDrawer = () => {
        overlay.hidden = true;
    };

    const openForm = task => {
        form.reset();
        if (formError) formError.hidden = true;
        document.querySelector('#methodField').innerHTML = '';
        form.action = task ? app.dataset.updateTemplate.replace('__ID__', encodeURIComponent(task.id)) : app.dataset.storeUrl;
        document.querySelector('#taskModalTitle').textContent = task ? 'Edit Tugas Perencanaan' : 'Tambah Tugas Perencanaan';

        if (task) {
            document.querySelector('#methodField').innerHTML = '<input type="hidden" name="_method" value="PUT">';
            form.elements.tanggal_informasi.value = task.infoDate;
            form.elements.tugas_dari.value = task.sender;
            form.elements.informasi_tugas.value = task.information;
            form.elements.tanggal_selesai.value = task.doneDate || '';
            form.elements.link_tugas.value = task.link || '';
            form.elements.keterangan.value = task.notes || '';
            document.querySelector('#deadlineDate').value = task.deadline.slice(0, 10);
            document.querySelector('#deadlineTime').value = task.deadline.slice(11, 16);
        } else {
            const targetYear = app.dataset.selectedYear !== 'all' && app.dataset.selectedYear
                ? Number(app.dataset.selectedYear)
                : (sessionYear || new Date().getFullYear());
            const defaultDate = targetYear === new Date().getFullYear()
                ? dateString(new Date())
                : `${targetYear}-01-15`;
            form.elements.tanggal_informasi.value = defaultDate;
            document.querySelector('#deadlineDate').value = defaultDate;
        }
        modal.hidden = false;
    };

    const submitTaskForm = () => {
        form.elements.dateline_tugas.value = `${document.querySelector('#deadlineDate').value} ${document.querySelector('#deadlineTime').value}:00`;
    };

    const postAction = async (url, method, data = {}) => {
        const formData = new FormData();
        Object.entries(data).forEach(([key, value]) => formData.append(key, value));
        formData.append('_method', method);
        const response = await fetch(url, {
            method: 'POST',
            headers: {
                'X-Requested-With': 'XMLHttpRequest',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '',
            },
            body: formData,
        });
        if (!response.ok) throw new Error('Perubahan tugas gagal disimpan.');
        window.location.reload();
    };

    const act = event => {
        if (event.target.closest('a.open-link, a.drawer-link')) return;

        const complete = event.target.closest('[data-complete]');
        if (complete) {
            event.stopPropagation();
            const task = tasks.find(item => String(item.id) === complete.dataset.complete);
            if (task && confirm('Tandai tugas ini selesai?')) {
                postAction(app.dataset.updateTemplate.replace('__ID__', task.id), 'PUT', {
                    tanggal_informasi: task.infoDate,
                    tugas_dari: task.sender,
                    informasi_tugas: task.information,
                    dateline_tugas: task.deadline,
                    tanggal_selesai: dateString(new Date()),
                    link_tugas: task.link || '',
                    keterangan: task.notes || '',
                });
            }
            return;
        }

        const edit = event.target.closest('[data-edit]');
        if (edit) {
            event.stopPropagation();
            closeDrawer();
            openForm(tasks.find(item => String(item.id) === edit.dataset.edit));
            return;
        }

        const remove = event.target.closest('[data-delete]');
        if (remove) {
            event.stopPropagation();
            const task = tasks.find(item => String(item.id) === remove.dataset.delete);
            if (task && confirm('Hapus tugas ini? Tindakan ini tidak dapat dibatalkan.')) {
                postAction(app.dataset.deleteTemplate.replace('__ID__', task.id), 'DELETE');
            }
            return;
        }

        const open = event.target.closest('[data-task-open]');
        if (open) {
            showTask(tasks.find(item => String(item.id) === open.dataset.taskOpen));
        }
    };

    document.querySelector('#addTask')?.addEventListener('click', () => openForm());
    document.querySelector('#monthPrev')?.addEventListener('click', () => {
        state.month.setMonth(state.month.getMonth() - 1);
        renderCalendar();
    });
    document.querySelector('#monthNext')?.addEventListener('click', () => {
        state.month.setMonth(state.month.getMonth() + 1);
        renderCalendar();
    });
    document.querySelector('#todayButton')?.addEventListener('click', () => {
        state.month = new Date();
        renderCalendar();
    });
    document.querySelectorAll('.task-tabs button').forEach(button => {
        button.addEventListener('click', () => {
            state.status = button.dataset.status;
            renderRows();
        });
    });
    document.querySelector('#taskSearch')?.addEventListener('input', event => {
        state.query = event.target.value.trim().toLocaleLowerCase('id');
        renderRows();
    });
    document.addEventListener('click', act);
    document.querySelectorAll('[data-close-modal]').forEach(button => button.addEventListener('click', closeModal));
    document.querySelectorAll('[data-close-drawer]').forEach(button => button.addEventListener('click', closeDrawer));
    modal?.addEventListener('click', event => { if (event.target === modal) closeModal(); });
    overlay?.addEventListener('click', event => { if (event.target === overlay) closeDrawer(); });
    form?.addEventListener('submit', submitTaskForm);
    document.addEventListener('keydown', event => {
        if (event.key === 'Escape') {
            closeModal();
            closeDrawer();
        }
    });

    renderCalendar();
    renderRows();
});
