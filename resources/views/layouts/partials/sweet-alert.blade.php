@if (session('sweet_alert'))
    @php($sweetAlert = session('sweet_alert'))
    <dialog class="app-sweet-alert" aria-labelledby="appSweetAlertTitle" aria-describedby="appSweetAlertText">
        <button type="button" class="app-sweet-alert-close" data-close-sweet-alert aria-label="Tutup">
            <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m18 6-12 12M6 6l12 12"/></svg>
        </button>
        <div class="app-sweet-alert-icon" aria-hidden="true">
            <svg viewBox="0 0 24 24" width="28" height="28" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9"/><path d="M12 8v4m0 4h.01"/></svg>
        </div>
        <h2 id="appSweetAlertTitle">{{ $sweetAlert['title'] ?? 'Perhatian' }}</h2>
        <p id="appSweetAlertText">{{ $sweetAlert['text'] ?? '' }}</p>
        <button type="button" class="app-sweet-alert-btn" data-close-sweet-alert>Mengerti</button>
    </dialog>
    <style>
        .app-sweet-alert{position:relative;width:min(430px,calc(100vw - 32px));padding:30px 26px 24px;border:1px solid #e2e8f0;border-radius:22px;background:#fff;color:#0f172a;text-align:center;box-shadow:0 24px 64px rgba(15,23,42,.24);animation:appSwalIn .24s cubic-bezier(.16,1,.3,1)}
        .app-sweet-alert::backdrop{background:rgba(15,23,42,.52);backdrop-filter:blur(4px)}
        .app-sweet-alert-close{position:absolute;right:14px;top:14px;display:grid;place-items:center;width:32px;height:32px;padding:0;border:0;border-radius:9px;background:#f8fafc;color:#64748b;cursor:pointer}
        .app-sweet-alert-close:hover{background:#f1f5f9;color:#0f172a}
        .app-sweet-alert-icon{display:grid;width:62px;height:62px;margin:0 auto 16px;place-items:center;border-radius:50%;background:#fffbeb;color:#d97706;box-shadow:0 0 0 7px rgba(217,119,6,.13)}
        .app-sweet-alert h2{margin:0 0 8px;color:#0f172a;font:800 20px/1.3 "Plus Jakarta Sans",Inter,system-ui,sans-serif;letter-spacing:-.02em}
        .app-sweet-alert p{margin:0 0 24px;color:#475569;font:400 13.5px/1.6 Inter,system-ui,sans-serif}
        .app-sweet-alert-btn{min-width:136px;height:44px;padding:0 22px;border:0;border-radius:12px;background:linear-gradient(135deg,#2563eb,#1d4ed8);color:#fff;font:600 13.5px Inter,system-ui,sans-serif;box-shadow:0 6px 16px rgba(37,99,235,.28);cursor:pointer;transition:transform .15s ease,box-shadow .15s ease,filter .15s ease}
        .app-sweet-alert-btn:hover{filter:brightness(1.05);transform:translateY(-1px)}
        .app-sweet-alert-btn:focus-visible,.app-sweet-alert-close:focus-visible{outline:3px solid rgba(37,99,235,.28);outline-offset:2px}
        @keyframes appSwalIn{from{opacity:0;transform:scale(.93) translateY(10px)}to{opacity:1;transform:scale(1) translateY(0)}}
    </style>
    <script>
        (() => {
            const alertDialog = document.currentScript.previousElementSibling.previousElementSibling;
            if (!(alertDialog instanceof HTMLDialogElement)) return;
            alertDialog.showModal();
            alertDialog.querySelectorAll('[data-close-sweet-alert]').forEach(btn => btn.addEventListener('click', () => alertDialog.close()));
            alertDialog.addEventListener('click', event => {
                if (event.target === alertDialog) alertDialog.close();
            });
        })();
    </script>
@endif
