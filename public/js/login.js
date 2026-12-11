document.addEventListener('DOMContentLoaded', () => {
    const password = document.getElementById('password');
    const toggle = document.getElementById('togglePasswordBtn');
    const visibleIcon = toggle?.querySelector('.eye-show');
    const hiddenIcon = toggle?.querySelector('.eye-hide');

    toggle?.addEventListener('click', () => {
        if (!password) return;
        const reveal = password.type === 'password';
        password.type = reveal ? 'text' : 'password';
        toggle.setAttribute('aria-pressed', String(reveal));
        toggle.setAttribute('aria-label', reveal ? 'Sembunyikan password' : 'Lihat password');
        if (visibleIcon) visibleIcon.hidden = reveal;
        if (hiddenIcon) hiddenIcon.hidden = !reveal;
        password.focus();
    });

    const yearSelect = document.getElementById('tahun_anggaran_id');
    const yearSearch = document.getElementById('tahun_anggaran_search');
    const yearList = document.getElementById('tahun_anggaran_options');
    const yearWrap = yearSearch?.closest('.auth-year-select');
    const yearOptions = Array.from(document.querySelectorAll('#tahun_anggaran_data [data-value]'))
        .map((option) => ({ value: option.dataset.value, label: option.textContent.trim() }));

    if (yearSelect && yearSearch && yearList && yearWrap) {
        yearSearch.value = yearOptions.find((option) => option.value === yearSelect.value)?.label || '';

        const closeYearOptions = () => {
            yearWrap.classList.remove('is-open');
            yearSearch.setAttribute('aria-expanded', 'false');
        };
        const renderYearOptions = (query = yearSearch.value) => {
            const term = query.trim().toLocaleLowerCase();
            yearList.replaceChildren();
            yearOptions
                .filter((option) => option.label.toLocaleLowerCase().includes(term))
                .forEach((option) => {
                    const button = document.createElement('button');
                    button.type = 'button';
                    button.className = 'auth-year-option';
                    button.setAttribute('role', 'option');
                    button.setAttribute('aria-selected', option.value === yearSelect.value ? 'true' : 'false');
                    button.textContent = option.label;
                    button.addEventListener('mousedown', (event) => event.preventDefault());
                    button.addEventListener('click', () => {
                        yearSelect.value = option.value;
                        yearSearch.value = option.label;
                        yearSearch.setCustomValidity('');
                        yearSelect.dispatchEvent(new Event('change', { bubbles: true }));
                        closeYearOptions();
                    });
                    yearList.append(button);
                });

            if (!yearList.children.length) {
                const empty = document.createElement('div');
                empty.className = 'auth-year-empty';
                empty.textContent = 'Tahun anggaran tidak ditemukan';
                yearList.append(empty);
            }
            yearWrap.classList.add('is-open');
            yearSearch.setAttribute('aria-expanded', 'true');
        };

        yearSearch.addEventListener('focus', () => renderYearOptions(''));
        yearSearch.addEventListener('input', () => {
            yearSelect.value = '';
            yearSearch.setCustomValidity('Pilih tahun anggaran dari daftar.');
            renderYearOptions();
        });
        yearSearch.addEventListener('keydown', (event) => {
            if (event.key === 'Escape') closeYearOptions();
            if (event.key === 'ArrowDown') {
                event.preventDefault();
                renderYearOptions('');
                yearList.querySelector('.auth-year-option')?.focus();
            }
            if (event.key === 'Enter' && yearWrap.classList.contains('is-open')) {
                event.preventDefault();
                yearList.querySelector('.auth-year-option')?.click();
            }
        });
        document.addEventListener('click', (event) => {
            if (!yearWrap.contains(event.target)) closeYearOptions();
        });
    }

    const form = document.getElementById('loginForm');
    const submitButton = document.getElementById('submitBtn');
    const submitText = document.getElementById('submitBtnText');
    const submitIcon = document.querySelector('#submitBtnArrow use');

    form?.addEventListener('submit', () => {
        if (!submitButton || !submitText) return;
        submitButton.disabled = true;
        submitButton.classList.add('is-loading');
        submitButton.setAttribute('aria-busy', 'true');
        submitText.textContent = 'Memverifikasi sesi...';
        submitIcon?.setAttribute('href', '#icon-loader');
    });
});
