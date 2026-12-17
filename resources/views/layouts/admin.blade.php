<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Si-Penguin') · Si-Penguin</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/admin-dashboard.css') }}">
    <link rel="stylesheet" href="{{ asset('css/admin-shell.css') }}">
    <link rel="stylesheet" href="{{ asset('css/header-notifications.css') }}">
    @stack('styles')
    @if (is_file(public_path('css/card-hover.css')))
        <link rel="stylesheet" href="{{ asset('css/card-hover.css') }}">
    @endif
</head>
<body class="admin-body">
<svg class="icon-library" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
    <symbol id="icon-close" viewBox="0 0 24 24"><path d="m18 6-12 12M6 6l12 12"/></symbol>
    <symbol id="icon-activity" viewBox="0 0 24 24"><path d="M3 12h4l3-8 4 16 3-8h4"/></symbol>
    <symbol id="icon-chart" viewBox="0 0 24 24"><path d="M3 3v18h18"/><path d="m19 9-5 5-4-4-5 5"/></symbol>
    <symbol id="icon-calendar" viewBox="0 0 24 24"><rect x="3" y="5" width="18" height="16" rx="2"/><path d="M16 3v4M8 3v4M3 10h18"/></symbol>
    <symbol id="icon-file-chart" viewBox="0 0 24 24"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><path d="M14 2v6h6M8 17v-3m4 3v-6m4 6v-4"/></symbol>
    <symbol id="icon-home" viewBox="0 0 24 24"><path d="m3 10 9-7 9 7v10a1 1 0 0 1-1 1h-6v-7h-4v7H4a1 1 0 0 1-1-1z"/></symbol>
    <symbol id="icon-user-cog" viewBox="0 0 24 24"><circle cx="9" cy="8" r="4"/><path d="M3 21v-2a6 6 0 0 1 9-5.2M19 16l1.2.7-.1 1.4-1.4.4-.7 1.2-1.4-.1-.4-1.4-1.2-.7.1-1.4 1.4-.4.7-1.2 1.4.1z"/></symbol>
    <symbol id="icon-sliders" viewBox="0 0 24 24"><path d="M4 21v-7m0-4V3m8 18v-9m0-4V3m8 18v-5m0-4V3M2 14h4m4-6h4m4 8h4"/></symbol>
    <symbol id="icon-users" viewBox="0 0 24 24"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2m7-10a4 4 0 1 0 0-8 4 4 0 0 0 0 8m13 10v-2a4 4 0 0 0-3-3.9M16 3.1a4 4 0 0 1 0 7.8"/></symbol>
    <symbol id="icon-package" viewBox="0 0 24 24"><path d="m12 3 9 5-9 5-9-5 9-5z"/><path d="M3 8v9l9 5 9-5V8m-9 5v9m-4-17 9 5"/></symbol>
    <symbol id="icon-compass" viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"/><path d="m16.2 7.8-2.1 6.3-6.3 2.1 2.1-6.3z"/></symbol>
    <symbol id="icon-bag" viewBox="0 0 24 24"><path d="M5 8h14l1 13H4L5 8zM9 9V6a3 3 0 0 1 6 0v3"/></symbol>
    <symbol id="icon-cart" viewBox="0 0 24 24"><path d="M3 4h2l2.4 11.2a2 2 0 0 0 2 1.6h8.9a2 2 0 0 0 1.9-1.4L22 9H6"/><circle cx="10" cy="20" r="1.3"/><circle cx="18" cy="20" r="1.3"/></symbol>
    <symbol id="icon-list-check" viewBox="0 0 24 24"><path d="m3 6 2 2 4-4M3 12l2 2 4-4M3 18l2 2 4-4m4-9h8m-8 6h8m-8 6h8"/></symbol>
    <symbol id="icon-folder" viewBox="0 0 24 24"><path d="M3 5h6l2 2h10v12H3z"/><path d="M3 9h18"/></symbol>
    <symbol id="icon-clipboard-check" viewBox="0 0 24 24"><rect x="4" y="4" width="16" height="18" rx="2"/><path d="M9 4.5h6a1.5 1.5 0 0 0-3-1 1.5 1.5 0 0 0-3 1zM8 13l2.5 2.5L16 10"/></symbol>
    <symbol id="icon-badge-check" viewBox="0 0 24 24"><circle cx="12" cy="9" r="7"/><path d="m8.5 15-1 7 4.5-2 4.5 2-1-7M9 9l2 2 4-4"/></symbol>
    <symbol id="icon-landmark" viewBox="0 0 24 24"><path d="m3 9 9-6 9 6M4 10h16M5 10v9m4-9v9m6-9v9m4-9v9M3 21h18M2 19h20"/></symbol>
    <symbol id="icon-file-spreadsheet" viewBox="0 0 24 24"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8zM14 2v6h6"/><path d="M8 13h8m-8 4h8m-5-4v4"/></symbol>
    <symbol id="icon-receipt" viewBox="0 0 24 24"><path d="M4 3v18l3-2 3 2 2-2 3 2 2-2 3 2V3l-3 2-3-2-2 2-3-2-3 2zM8 9h8m-8 4h8"/></symbol>
    <symbol id="icon-truck" viewBox="0 0 24 24"><path d="M3 6h12v12H3zM15 10h4l3 3v5h-7z"/><circle cx="7.5" cy="19" r="1.5"/><circle cx="18.5" cy="19" r="1.5"/></symbol>
    <symbol id="icon-chevron-right" viewBox="0 0 24 24"><path d="m9 18 6-6-6-6"/></symbol>
    <symbol id="icon-panel-left" viewBox="0 0 24 24"><rect x="3" y="4" width="18" height="16" rx="2"/><path d="M9 4v16"/></symbol>
    <symbol id="icon-chevron-down" viewBox="0 0 24 24"><path d="m6 9 6 6 6-6"/></symbol>
    <symbol id="icon-bird" viewBox="0 0 24 24"><path d="M16 7a4 4 0 0 0-8 0c0 4-2 6-3 8h14c-1-2-3-4-3-8zM9 19h6m-3-4v4m7-9h2l-2 2"/></symbol>
    <symbol id="icon-search" viewBox="0 0 24 24"><circle cx="11" cy="11" r="7"/><path d="m20 20-4-4"/></symbol>
    <symbol id="icon-eye" viewBox="0 0 24 24"><path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/></symbol>
    <symbol id="icon-check" viewBox="0 0 24 24"><path d="m5 12 4 4L19 6"/></symbol>
    <symbol id="icon-x" viewBox="0 0 24 24"><path d="m18 6-12 12M6 6l12 12"/></symbol>
    <symbol id="icon-clock" viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"/><path d="M12 6v6l4 2"/></symbol>
    <symbol id="icon-filter" viewBox="0 0 24 24"><path d="M4 6h16M7 12h10m-7 6h4"/></symbol>
    <symbol id="icon-refresh" viewBox="0 0 24 24"><path d="M20 7v5h-5M4 17v-5h5"/><path d="M5.6 9A7 7 0 0 1 18 6l2 6M4 12l2 6a7 7 0 0 0 12.4-3"/></symbol>
    <symbol id="icon-bell" viewBox="0 0 24 24"><path d="M18 8a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9m-8 13h4"/></symbol>
    <symbol id="icon-logout" viewBox="0 0 24 24"><path d="M10 17l5-5-5-5m5 5H3m9-9h7a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-7"/></symbol>
    <symbol id="icon-plus" viewBox="0 0 24 24"><path d="M12 5v14M5 12h14"/></symbol>
    <symbol id="icon-shield" viewBox="0 0 24 24"><path d="M12 22s8-4 8-11V5l-8-3-8 3v6c0 7 8 11 8 11z"/><path d="m9 12 2 2 4-4"/></symbol>
    <symbol id="icon-edit" viewBox="0 0 24 24"><path d="M12 20h9"/><path d="M16.5 3.5a2.1 2.1 0 0 1 3 3L8 18l-4 1 1-4z"/></symbol>
    <symbol id="icon-trash" viewBox="0 0 24 24"><path d="M3 6h18m-2 0-.9 14H5.9L5 6m4 0V4h6v2m-5 4v6m4-6v6"/></symbol>
    <symbol id="icon-download" viewBox="0 0 24 24"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4M7 10l5 5 5-5M12 15V3"/></symbol>
    <symbol id="icon-user-plus" viewBox="0 0 24 24"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2m7-10a4 4 0 1 0 0-8 4 4 0 0 0 0 8m11-3v6m-3-3h6"/></symbol>
    <symbol id="icon-key" viewBox="0 0 24 24"><circle cx="8" cy="15" r="5"/><path d="m11.5 11.5 9-9L22 4l-2 2 2 2-3 3-2-2-4 4"/></symbol>
    <symbol id="icon-wallet" viewBox="0 0 24 24"><path d="M4 5.5h15a2 2 0 0 1 2 2v12H5a2 2 0 0 1-2-2v-14a2 2 0 0 1 2-2h14v4"/><path d="M21 11h-5a2 2 0 0 0 0 4h5z"/><path d="M16 13h.01"/></symbol>
    <symbol id="icon-layers" viewBox="0 0 24 24"><path d="m12 3 9 5-9 5-9-5 9-5z"/><path d="m3 12 9 5 9-5M3 16l9 5 9-5"/></symbol>
</svg>
<div class="app-shell">
    @include('layouts.partials.sidebar')
    <main class="main-area">
        <header class="topbar admin-topbar">
            <div class="topbar-left"><button class="topbar-menu" type="button" data-sidebar-toggle aria-label="Buka navigasi"><svg><use href="#icon-panel-left"/></svg></button><nav class="crumb" aria-label="Breadcrumb"><span>Si-Penguin</span><svg><use href="#icon-chevron-right"/></svg><strong>@yield('breadcrumb', 'Dashboard')</strong></nav></div>
            <div class="topbar-right">
                <span class="period-chip"><svg><use href="#icon-calendar"/></svg>{{ session('tahun_anggaran', 'Tahun aktif') }}@if(session('fase_tahun_anggaran')) | {{ session('fase_tahun_anggaran') }}@endif</span>
                @php($headerApprovalTotal = (int) ($rkbuApprovalCount ?? 0) + (int) ($rkbuTransferApprovalCount ?? 0) + (int) ($rkbuTransferConfirmationCount ?? 0) + (int) ($usulanBelanjaApprovalCount ?? 0))
                <details class="header-notifications">
                    <summary aria-label="Notifikasi approval" title="Notifikasi approval">
                        <svg><use href="#icon-bell"/></svg>
                        @if($headerApprovalTotal > 0)<span class="header-notification-total">{{ $headerApprovalTotal > 99 ? '99+' : $headerApprovalTotal }}</span>@endif
                    </summary>
                    <div class="header-notifications-menu">
                        <div class="header-notifications-heading"><strong>Notifikasi</strong><span>{{ number_format($headerApprovalTotal) }} menunggu</span></div>
                        @if(($rkbuApprovalCount ?? 0) > 0 && Route::has('workflowapproval.index'))
                            <a class="header-notification-item" href="{{ route('workflowapproval.index') }}">
                                <span class="header-notification-icon"><svg><use href="#icon-bell"/></svg></span>
                                <span class="header-notification-copy"><strong>Approval RKBU</strong><small>Menunggu validasi</small></span>
                                <b>{{ $rkbuApprovalCount > 99 ? '99+' : $rkbuApprovalCount }}</b>
                            </a>
                        @endif
                        @if(($rkbuTransferConfirmationCount ?? 0) > 0 && Route::has('rkbu.change-requests.index'))
                            <a class="header-notification-item" href="{{ route('rkbu.change-requests.index') }}">
                                <span class="header-notification-icon is-cart"><svg><use href="#icon-bell"/></svg></span>
                                <span class="header-notification-copy"><strong>Konfirmasi Paket Pergeseran</strong><small>Paket menunggu konfirmasi Anda</small></span>
                                <b>{{ $rkbuTransferConfirmationCount > 99 ? '99+' : $rkbuTransferConfirmationCount }}</b>
                            </a>
                        @endif
                        @if(($rkbuTransferApprovalCount ?? 0) > 0 && Route::has('workflowapproval.transfer-approval'))
                            <a class="header-notification-item" href="{{ route('workflowapproval.transfer-approval') }}">
                                <span class="header-notification-icon"><svg><use href="#icon-bell"/></svg></span>
                                <span class="header-notification-copy"><strong>Approval Paket Pergeseran</strong><small>Paket menunggu persetujuan Anda</small></span>
                                <b>{{ $rkbuTransferApprovalCount > 99 ? '99+' : $rkbuTransferApprovalCount }}</b>
                            </a>
                        @endif
                        @if(($usulanBelanjaApprovalCount ?? 0) > 0 && Route::has('usulan-belanja.validasi.index'))
                            <a class="header-notification-item" href="{{ route('usulan-belanja.validasi.index') }}">
                                <span class="header-notification-icon is-cart"><svg><use href="#icon-cart"/></svg></span>
                                <span class="header-notification-copy"><strong>Approval Usulan Belanja</strong><small>Menunggu validasi</small></span>
                                <b>{{ $usulanBelanjaApprovalCount > 99 ? '99+' : $usulanBelanjaApprovalCount }}</b>
                            </a>
                        @endif
                        @if($headerApprovalTotal === 0)<p class="header-notifications-empty">Tidak ada approval yang menunggu.</p>@endif
                    </div>
                </details>
                @php($spjWorkflowPendingCount = (int) ($pengadaanApprovalCount ?? 0))
                @php($spjNotificationTotal = $spjWorkflowPendingCount + (int) ($spjAvailableCount ?? 0))
                @php($canSeeSpjNotifications = auth()->user() && (auth()->user()->hasRole('Administrator') || auth()->user()->hasRole('Super Admin') || auth()->user()->hasRole('Admin Pengadaan') || auth()->user()->hasRole('Pendukung PPK') || auth()->user()->hasRole('Pengurus Barang') || auth()->user()->hasRole('PPK') || auth()->user()->hasRole('PPBJ') || auth()->user()->hasRole('PPTK') || auth()->user()->hasRole('Verifikator') || auth()->user()->hasRole('Verifikator Pengadaan') || auth()->user()->hasRole('PPK Keuangan') || auth()->user()->hasRole('Bendahara')))
                @if(($spjNotificationTotal > 0 || $canSeeSpjNotifications) && Route::has('usulan-belanja.spj.index'))
                    <details class="header-notifications header-notifications-spj">
                        <summary aria-label="Notifikasi SPJ tersedia" title="Notifikasi SPJ tersedia">
                            <svg><use href="#icon-cart"/></svg>
                            @if($spjNotificationTotal > 0)<span class="header-notification-total">{{ $spjNotificationTotal > 99 ? '99+' : $spjNotificationTotal }}</span>@endif
                        </summary>
                        <div class="header-notifications-menu">
                            <div class="header-notifications-heading"><strong>Notifikasi SPJ</strong><span>{{ number_format($spjNotificationTotal) }} menunggu</span></div>
                            @if($spjWorkflowPendingCount > 0 && Route::has('usulan-belanja.pengadaan.index'))
                                <a class="header-notification-item" href="{{ route('usulan-belanja.pengadaan.index') }}">
                                    <span class="header-notification-icon is-cart"><svg><use href="#icon-cart"/></svg></span>
                                    <span class="header-notification-copy"><strong>Tahap SPJ menunggu tindakan Anda</strong><small>Verifikasi atau lengkapi tahap pengadaan yang ditugaskan.</small></span>
                                    <b>{{ $spjWorkflowPendingCount > 99 ? '99+' : $spjWorkflowPendingCount }}</b>
                                </a>
                            @endif
                            @if(($spjAvailableCount ?? 0) > 0)
                                <a class="header-notification-item" href="{{ route('usulan-belanja.spj.index') }}">
                                    <span class="header-notification-icon is-cart"><svg><use href="#icon-cart"/></svg></span>
                                    <span class="header-notification-copy"><strong>Usulan siap dibuatkan SPJ</strong><small>Masih ada volume item yang belum dialokasikan.</small></span>
                                    <b>{{ $spjAvailableCount > 99 ? '99+' : $spjAvailableCount }}</b>
                                </a>
                            @endif
                            @if($spjNotificationTotal === 0)<p class="header-notifications-empty">Tidak ada tahap SPJ yang menunggu tindakan Anda.</p>@endif
                        </div>
                    </details>
                @endif
                <a class="topbar-profile" href="{{ route('profile.edit') }}"><span class="top-avatar">{{ mb_strtoupper(mb_substr(session('nama', 'P'), 0, 1)) }}</span><span class="topbar-profile-copy"><strong>{{ session('nama', 'Pengguna') }}</strong><small>{{ session('nama_jabatan', 'Pengguna') }}</small></span><svg class="profile-chevron"><use href="#icon-chevron-down"/></svg></a>
            </div>
        </header>
        <div class="content-wrap">@yield('content')</div>
    </main>
</div>
<script src="{{ asset('js/admin-dashboard.js') }}" defer></script>
@stack('scripts')
@include('layouts.partials.sweet-alert')
</body></html>
