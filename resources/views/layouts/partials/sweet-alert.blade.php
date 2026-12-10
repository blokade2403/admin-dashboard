@if (session('sweet_alert'))
    @php($sweetAlert = session('sweet_alert'))
    <dialog class="app-sweet-alert" aria-labelledby="appSweetAlertTitle" aria-describedby="appSweetAlertText">
        <div class="app-sweet-alert-icon" aria-hidden="true">!</div>
        <h2 id="appSweetAlertTitle">{{ $sweetAlert['title'] ?? 'Perhatian' }}</h2>
        <p id="appSweetAlertText">{{ $sweetAlert['text'] ?? '' }}</p>
        <button type="button" data-close-sweet-alert>Mengerti</button>
    </dialog>
    <style>
        .app-sweet-alert{width:min(440px,calc(100vw - 32px));padding:30px;border:0;border-radius:18px;background:#fff;color:#1e293b;text-align:center;box-shadow:0 22px 70px #0f172a35}
        .app-sweet-alert::backdrop{background:#0f172a80;backdrop-filter:blur(2px)}
        .app-sweet-alert-icon{display:grid;width:68px;height:68px;margin:0 auto 16px;place-items:center;border:4px solid #fde68a;border-radius:50%;color:#d97706;font-size:42px;font-weight:500;line-height:1}
        .app-sweet-alert h2{margin:0;color:#17243a;font:700 21px/1.3 Inter,system-ui,sans-serif}
        .app-sweet-alert p{margin:10px 0 22px;color:#64748b;font:400 14px/1.6 Inter,system-ui,sans-serif}
        .app-sweet-alert button{min-width:112px;height:42px;padding:0 18px;border:0;border-radius:9px;background:#2563eb;color:#fff;font:650 13px Inter,system-ui,sans-serif;cursor:pointer}
        .app-sweet-alert button:hover{background:#1d4ed8}
        .app-sweet-alert button:focus-visible{outline:3px solid #93c5fd;outline-offset:2px}
    </style>
    <script>
        (() => {
            const alertDialog = document.currentScript.previousElementSibling.previousElementSibling;
            if (!(alertDialog instanceof HTMLDialogElement)) return;
            alertDialog.showModal();
            alertDialog.querySelector('[data-close-sweet-alert]')?.addEventListener('click', () => alertDialog.close());
            alertDialog.addEventListener('click', event => {
                if (event.target === alertDialog) alertDialog.close();
            });
        })();
    </script>
@endif
