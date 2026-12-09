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
