@extends('layouts.admin')

@section('title', 'Notifikasi Error')
@section('breadcrumb', 'Notifikasi Error')

@push('styles')
<style>
    .ens-page {
        max-width: 896px;
        width: 100%;
        margin: 0 auto;
        display: grid;
        gap: 24px;
        padding-bottom: 24px;
    }

    .ens-alert-success {
        display: flex;
        align-items: center;
        gap: 10px;
        padding: 12px 16px;
        border-radius: 14px;
        background: #ecfdf5;
        border: 1px solid #a7f3d0;
        color: #065f46;
        font-size: 13.5px;
        font-weight: 600;
    }
    .ens-alert-success svg {
        width: 18px;
        height: 18px;
        flex-shrink: 0;
        color: #059669;
    }

    .ens-hero {
        background: #ffffff;
        border: 1px solid rgba(226, 232, 240, 0.85);
        border-radius: 16px;
        padding: 22px 24px;
        box-shadow: 0 4px 20px -2px rgba(15, 23, 42, 0.05), 0 2px 6px -1px rgba(15, 23, 42, 0.03);
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: space-between;
        gap: 16px;
    }
    .ens-hero-left {
        display: flex;
        align-items: flex-start;
        gap: 16px;
        min-width: 0;
    }
    .ens-hero-icon {
        width: 48px;
        height: 48px;
        border-radius: 16px;
        background: #2563eb;
        color: #ffffff;
        display: grid;
        place-items: center;
        flex-shrink: 0;
        box-shadow: 0 6px 14px -4px rgba(37, 99, 235, 0.35);
    }
    .ens-hero-icon svg {
        width: 24px;
        height: 24px;
    }
    .ens-eyebrow {
        margin: 0;
        font-size: 11px;
        font-weight: 800;
        letter-spacing: 0.08em;
        text-transform: uppercase;
        color: #2563eb;
    }
    .ens-title {
        margin: 2px 0 0;
        font-size: 22px;
        font-weight: 800;
        letter-spacing: -0.02em;
        color: #0f172a;
        line-height: 1.25;
    }
    .ens-subtitle {
        margin: 4px 0 0;
        font-size: 13.5px;
        color: #64748b;
        line-height: 1.5;
    }

    .ens-status-pill {
        display: inline-flex;
        align-items: center;
        gap: 7px;
        padding: 6px 12px;
        border-radius: 999px;
        font-size: 12px;
        font-weight: 700;
        border: 1px solid #e2e8f0;
        background: #f1f5f9;
        color: #475569;
        white-space: nowrap;
        flex-shrink: 0;
        transition: all 0.2s ease;
    }
    .ens-status-pill.is-active {
        background: #ecfdf5;
        color: #047857;
        border-color: rgba(167, 243, 208, 0.9);
    }
    .ens-status-dot {
        width: 8px;
        height: 8px;
        border-radius: 999px;
        background: #94a3b8;
        transition: background 0.2s ease;
    }
    .ens-status-pill.is-active .ens-status-dot {
        background: #10b981;
    }

    .ens-card {
        background: #ffffff;
        border: 1px solid rgba(226, 232, 240, 0.85);
        border-radius: 16px;
        box-shadow: 0 4px 20px -2px rgba(15, 23, 42, 0.05), 0 2px 6px -1px rgba(15, 23, 42, 0.03);
        overflow: hidden;
    }

    .ens-toggle-row {
        padding: 22px 24px;
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: space-between;
        gap: 20px;
        border-bottom: 1px solid #f1f5f9;
    }
    .ens-toggle-info {
        display: flex;
        align-items: flex-start;
        gap: 14px;
        flex: 1 1 320px;
        min-width: 0;
    }
    .ens-toggle-icon {
        width: 40px;
        height: 40px;
        border-radius: 12px;
        background: #eff6ff;
        color: #2563eb;
        display: grid;
        place-items: center;
        flex-shrink: 0;
        margin-top: 2px;
    }
    .ens-toggle-icon svg {
        width: 20px;
        height: 20px;
    }
    .ens-toggle-title {
        margin: 0;
        font-size: 16px;
        font-weight: 700;
        color: #0f172a;
    }
    .ens-toggle-desc {
        margin: 4px 0 0;
        font-size: 13.5px;
        color: #64748b;
        line-height: 1.55;
        max-width: 560px;
    }
    .ens-toggle-desc strong {
        color: #334155;
        font-weight: 600;
    }

    .ens-switch-label {
        display: inline-flex;
        align-items: center;
        gap: 12px;
        cursor: pointer;
        user-select: none;
        padding: 8px 10px;
        border-radius: 12px;
        transition: background 0.15s ease;
        flex-shrink: 0;
    }
    .ens-switch-label:hover {
        background: #f8fafc;
    }
    .ens-switch {
        position: relative;
        width: 48px;
        height: 28px;
        display: inline-block;
        flex-shrink: 0;
    }
    .ens-switch input {
        position: absolute;
        opacity: 0;
        width: 0;
        height: 0;
    }
    .ens-slider {
        position: absolute;
        inset: 0;
        border-radius: 999px;
        background: #e2e8f0;
        transition: background 0.2s ease, box-shadow 0.2s ease;
    }
    .ens-slider::before {
        content: "";
        position: absolute;
        top: 2px;
        left: 2px;
        width: 24px;
        height: 24px;
        border-radius: 999px;
        background: #ffffff;
        border: 1px solid #cbd5e1;
        box-shadow: 0 1px 2px rgba(15, 23, 42, 0.08);
        transition: transform 0.2s ease, border-color 0.2s ease;
    }
    .ens-switch input:checked + .ens-slider {
        background: #2563eb;
    }
    .ens-switch input:checked + .ens-slider::before {
        transform: translateX(20px);
        border-color: #ffffff;
    }
    .ens-switch input:focus-visible + .ens-slider {
        box-shadow: 0 0 0 4px rgba(59, 130, 246, 0.2);
    }
    .ens-switch-text {
        font-size: 13.5px;
        font-weight: 700;
        color: #475569;
        width: 64px;
        transition: color 0.15s ease;
    }
    .ens-switch-text.is-active {
        color: #1d4ed8;
    }

    .ens-error-msg {
        margin: 0;
        padding: 10px 24px;
        font-size: 13px;
        font-weight: 600;
        color: #dc2626;
        background: #fef2f2;
        border-bottom: 1px solid #fecaca;
    }

    .ens-preview-section {
        padding: 20px 24px 24px;
        background: rgba(248, 250, 252, 0.75);
        display: grid;
        gap: 12px;
    }
    .ens-preview-head {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        flex-wrap: wrap;
    }
    .ens-preview-label {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        font-size: 11.5px;
        font-weight: 800;
        text-transform: uppercase;
        letter-spacing: 0.06em;
        color: #64748b;
    }
    .ens-preview-label svg {
        width: 14px;
        height: 14px;
        color: #2563eb;
    }
    .ens-preview-badge {
        font-size: 11px;
        font-weight: 600;
        color: #64748b;
        background: #ffffff;
        padding: 3px 10px;
        border-radius: 999px;
        border: 1px solid #e2e8f0;
    }

    .ens-preview-default {
        border-radius: 16px;
        border: 1px solid #e2e8f0;
        background: #ffffff;
        padding: 36px 24px;
        text-align: center;
        box-shadow: 0 1px 3px rgba(15, 23, 42, 0.04);
    }
    .ens-preview-default-code {
        font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
        font-size: 26px;
        font-weight: 400;
        letter-spacing: 0.14em;
        color: #94a3b8;
    }
    .ens-preview-default-code span {
        margin: 0 10px;
        color: #cbd5e1;
    }
    .ens-preview-default p {
        margin: 8px 0 0;
        font-size: 12.5px;
        color: #94a3b8;
    }

    .ens-preview-custom {
        border-radius: 16px;
        border: 1px solid rgba(191, 219, 254, 0.9);
        background: linear-gradient(135deg, #eff6ff 0%, #ffffff 55%, #f8fafc 100%);
        padding: 28px 24px;
        text-align: center;
        box-shadow: 0 1px 3px rgba(15, 23, 42, 0.04);
    }
    .ens-preview-custom-icon {
        width: 48px;
        height: 48px;
        border-radius: 16px;
        background: #2563eb;
        color: #ffffff;
        display: grid;
        place-items: center;
        margin: 0 auto 12px;
        box-shadow: 0 8px 18px -6px rgba(37, 99, 235, 0.45);
    }
    .ens-preview-custom-icon svg {
        width: 24px;
        height: 24px;
    }
    .ens-preview-code-pill {
        display: inline-block;
        padding: 3px 10px;
        border-radius: 999px;
        background: #fff1f2;
        color: #e11d48;
        border: 1px solid #fecdd3;
        font-size: 11px;
        font-weight: 700;
        margin-bottom: 8px;
    }
    .ens-preview-custom h3 {
        margin: 0;
        font-size: 17px;
        font-weight: 800;
        color: #0f172a;
    }
    .ens-preview-custom p {
        margin: 6px auto 0;
        font-size: 13px;
        color: #64748b;
        max-width: 460px;
        line-height: 1.5;
    }
    .ens-preview-actions {
        margin-top: 14px;
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 8px;
        flex-wrap: wrap;
    }
    .ens-mock-btn-primary {
        padding: 7px 14px;
        border-radius: 10px;
        background: #2563eb;
        color: #ffffff;
        font-size: 12px;
        font-weight: 700;
    }
    .ens-mock-btn-ghost {
        padding: 7px 14px;
        border-radius: 10px;
        background: #ffffff;
        border: 1px solid #e2e8f0;
        color: #334155;
        font-size: 12px;
        font-weight: 600;
    }

    .ens-footer {
        padding: 16px 24px;
        background: #ffffff;
        border-top: 1px solid #f1f5f9;
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
    }
    .ens-footer-note {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        font-size: 12px;
        color: #94a3b8;
    }
    .ens-footer-note svg {
        width: 14px;
        height: 14px;
        flex-shrink: 0;
    }
    .ens-footer-actions {
        display: flex;
        align-items: center;
        gap: 10px;
        margin-left: auto;
    }
    .ens-btn {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 8px;
        padding: 10px 16px;
        border-radius: 12px;
        font-size: 13.5px;
        font-weight: 700;
        cursor: pointer;
        transition: all 0.15s ease;
        border: 1px solid transparent;
    }
    .ens-btn svg {
        width: 16px;
        height: 16px;
    }
    .ens-btn-reset {
        background: #ffffff;
        border-color: #e2e8f0;
        color: #334155;
        font-weight: 600;
    }
    .ens-btn-reset:hover {
        background: #f8fafc;
        border-color: #cbd5e1;
    }
    .ens-btn-save {
        background: #2563eb;
        color: #ffffff;
        box-shadow: 0 4px 12px -2px rgba(37, 99, 235, 0.35);
        padding: 10px 20px;
    }
    .ens-btn-save:hover {
        background: #1d4ed8;
    }

    .ens-hidden {
        display: none !important;
    }

    .ens-toast {
        position: fixed;
        right: 20px;
        bottom: 20px;
        z-index: 1050;
        display: inline-flex;
        align-items: center;
        gap: 8px;
        padding: 12px 16px;
        border-radius: 12px;
        background: #0f172a;
        color: #ffffff;
        font-size: 13px;
        font-weight: 600;
        box-shadow: 0 14px 32px rgba(15, 23, 42, 0.25);
        opacity: 0;
        transform: translateY(8px);
        pointer-events: none;
        transition: all 0.25s ease;
    }
    .ens-toast.is-show {
        opacity: 1;
        transform: translateY(0);
    }

    @media (max-width: 640px) {
        .ens-hero, .ens-toggle-row, .ens-preview-section, .ens-footer {
            padding-left: 16px;
            padding-right: 16px;
        }
        .ens-footer-actions {
            width: 100%;
            justify-content: flex-end;
        }
    }
</style>
@endpush

@section('content')
<div class="ens-page">
    @if(session('success'))
        <div class="ens-alert-success" role="status">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <circle cx="12" cy="12" r="10"/><path d="m9 12 2 2 4-4"/>
            </svg>
            <span>{{ session('success') }}</span>
        </div>
    @endif

    {{-- Page Hero Header Card --}}
    <section class="ens-hero">
        <div class="ens-hero-left">
            <div class="ens-hero-icon" aria-hidden="true">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10"/><path d="M12 8v4"/><path d="M12 16h.01"/>
                </svg>
            </div>
            <div>
                <p class="ens-eyebrow">Konfigurasi Sistem</p>
                <h1 class="ens-title">Notifikasi Error</h1>
                <p class="ens-subtitle">Atur halaman khusus yang ditampilkan kepada pengguna saat terjadi error aplikasi.</p>
            </div>
        </div>

        <span id="ensStatusPill" class="ens-status-pill {{ $enabled ? 'is-active' : '' }}">
            <span class="ens-status-dot"></span>
            <span id="ensStatusText">{{ $enabled ? 'Aktif (Kustom Si-Penguin)' : 'Nonaktif (Bawaan Laravel)' }}</span>
        </span>
    </section>

    {{-- Main Configuration Card --}}
    <section class="ens-card">
        <form method="POST" action="{{ route('error-notification-settings.update') }}" id="ensForm">
            @csrf
            @method('PUT')

            {{-- Setting Toggle Row --}}
            <div class="ens-toggle-row">
                <div class="ens-toggle-info">
                    <div class="ens-toggle-icon" aria-hidden="true">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <rect width="18" height="7" x="3" y="3" rx="1"/><rect width="9" height="7" x="3" y="14" rx="1"/><rect width="5" height="7" x="16" y="14" rx="1"/>
                        </svg>
                    </div>
                    <div>
                        <h2 class="ens-toggle-title">Halaman notifikasi error kustom</h2>
                        <p class="ens-toggle-desc">
                            Jika <strong>aktif</strong>, pengguna yang sudah login akan melihat halaman notifikasi Si-Penguin untuk error aplikasi. Jika <strong>nonaktif</strong>, Laravel menampilkan halaman error bawaan.
                        </p>
                    </div>
                </div>

                <label class="ens-switch-label" for="customErrorToggle">
                    <input type="hidden" name="enabled" value="0">
                    <span class="ens-switch">
                        <input id="customErrorToggle" type="checkbox" name="enabled" value="1" @checked($enabled)>
                        <span class="ens-slider"></span>
                    </span>
                    <span id="ensToggleLabel" class="ens-switch-text {{ $enabled ? 'is-active' : '' }}">{{ $enabled ? 'Aktif' : 'Nonaktif' }}</span>
                </label>
            </div>

            @error('enabled')
                <p class="ens-error-msg" role="alert">{{ $message }}</p>
            @enderror

            {{-- Live Preview Section --}}
            <div class="ens-preview-section">
                <div class="ens-preview-head">
                    <span class="ens-preview-label">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M2 12s3-7 10-7 10 7 10 7-3 7-10 7-10-7-10-7Z"/><circle cx="12" cy="12" r="3"/>
                        </svg>
                        Pratinjau Tampilan Error
                    </span>
                    <span id="ensPreviewBadge" class="ens-preview-badge">
                        {{ $enabled ? 'Mode: Kustom Si-Penguin' : 'Mode: Default Laravel' }}
                    </span>
                </div>

                {{-- Preview: Default Laravel --}}
                <div id="ensPreviewDefault" class="ens-preview-default {{ $enabled ? 'ens-hidden' : '' }}">
                    <div class="ens-preview-default-code">500<span>|</span>SERVER ERROR</div>
                    <p>Halaman error standar bawaan framework Laravel.</p>
                </div>

                {{-- Preview: Custom Si-Penguin --}}
                <div id="ensPreviewCustom" class="ens-preview-custom {{ $enabled ? '' : 'ens-hidden' }}">
                    <div class="ens-preview-custom-icon" aria-hidden="true">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="m21.73 18-8-14a2 2 0 0 0-3.48 0l-8 14A2 2 0 0 0 4 21h16a2 2 0 0 0 1.73-3Z"/><path d="M12 9v4"/><path d="M12 17h.01"/>
                        </svg>
                    </div>
                    <span class="ens-preview-code-pill">Kode Error 500</span>
                    <h3>Oops! Terjadi Kendala pada Sistem</h3>
                    <p>Mohon maaf atas ketidaknyamanannya. Tim IT Si-Penguin telah menerima laporan ini. Silakan muat ulang atau kembali ke beranda.</p>
                    <div class="ens-preview-actions">
                        <span class="ens-mock-btn-primary">Kembali ke Dashboard</span>
                        <span class="ens-mock-btn-ghost">Muat Ulang</span>
                    </div>
                </div>
            </div>

            {{-- Card Footer Actions --}}
            <div class="ens-footer">
                <span class="ens-footer-note">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <circle cx="12" cy="12" r="10"/><path d="M12 16v-4"/><path d="M12 8h.01"/>
                    </svg>
                    Perubahan berlaku segera untuk seluruh pengguna yang login.
                </span>

                <div class="ens-footer-actions">
                    <button type="button" class="ens-btn ens-btn-reset" id="ensResetBtn">Reset</button>
                    <button type="submit" class="ens-btn ens-btn-save">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"/><polyline points="17 21 17 13 7 13 7 21"/><polyline points="7 3 7 8 15 8"/>
                        </svg>
                        Simpan Pengaturan
                    </button>
                </div>
            </div>
        </form>
    </section>
</div>

<div id="ensToast" class="ens-toast" role="status" aria-live="polite"></div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const toggle = document.getElementById('customErrorToggle');
    const toggleLabel = document.getElementById('ensToggleLabel');
    const statusPill = document.getElementById('ensStatusPill');
    const statusText = document.getElementById('ensStatusText');
    const previewDefault = document.getElementById('ensPreviewDefault');
    const previewCustom = document.getElementById('ensPreviewCustom');
    const previewBadge = document.getElementById('ensPreviewBadge');
    const resetBtn = document.getElementById('ensResetBtn');
    const toast = document.getElementById('ensToast');
    let toastTimer = null;

    const showToast = (message) => {
        if (!toast) return;
        toast.textContent = message;
        toast.classList.add('is-show');
        clearTimeout(toastTimer);
        toastTimer = setTimeout(() => toast.classList.remove('is-show'), 2800);
    };

    const syncUI = () => {
        const isChecked = !!toggle?.checked;
        if (toggleLabel) {
            toggleLabel.textContent = isChecked ? 'Aktif' : 'Nonaktif';
            toggleLabel.classList.toggle('is-active', isChecked);
        }
        if (statusPill) {
            statusPill.classList.toggle('is-active', isChecked);
        }
        if (statusText) {
            statusText.textContent = isChecked ? 'Aktif (Kustom Si-Penguin)' : 'Nonaktif (Bawaan Laravel)';
        }
        if (previewDefault) {
            previewDefault.classList.toggle('ens-hidden', isChecked);
        }
        if (previewCustom) {
            previewCustom.classList.toggle('ens-hidden', !isChecked);
        }
        if (previewBadge) {
            previewBadge.textContent = isChecked ? 'Mode: Kustom Si-Penguin' : 'Mode: Default Laravel';
        }
    };

    toggle?.addEventListener('change', syncUI);

    resetBtn?.addEventListener('click', () => {
        if (toggle) {
            toggle.checked = false;
            syncUI();
            showToast('Pengaturan dikembalikan ke bawaan. Klik Simpan Pengaturan untuk menerapkan.');
        }
    });

    syncUI();
});
</script>
@endpush
