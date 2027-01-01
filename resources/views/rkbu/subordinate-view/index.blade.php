@extends('layouts.admin')

@section('title', $config['title'] . ' · Pantauan Bawahan')
@section('breadcrumb', 'RKBU / Pantauan Bawahan / ' . $config['title'])

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/rkbu-management.css') }}?v=20261213-1">
    <link rel="stylesheet" href="{{ asset('css/rkbu-barjas.css') }}?v=20261213-1">
    <link rel="stylesheet" href="{{ asset('css/rkbu-visible-total.css') }}?v=20261226-1">
    @if (is_file(public_path('css/rkbu-modules.css')))
        <link rel="stylesheet" href="{{ asset('css/rkbu-modules.css') }}?v=20261212-4">
    @else
        <style>{!! file_get_contents(resource_path('css/rkbu-modules.css')) !!}</style>
    @endif
    <link rel="stylesheet" href="{{ asset('css/rkbu-index-modern.css') }}{{ is_file(public_path('css/rkbu-index-modern.css')) ? '?v=' . filemtime(public_path('css/rkbu-index-modern.css')) : '' }}">
<style>
.rsv-page {
    display: grid;
    gap: 18px;
    width: 100%;
    color: #1e293b;
}

/* Page Header */
.rsv-head {
    display: flex;
    align-items: center;
    justify-content: space-between;
    flex-wrap: wrap;
    gap: 14px;
}
.rsv-eyebrow {
    margin: 0;
    color: #2563eb;
    font-size: 11px;
    font-weight: 800;
    letter-spacing: 0.08em;
    text-transform: uppercase;
}
.rsv-head h1 {
    margin: 3px 0 0;
    font-family: "Plus Jakarta Sans", Inter, "Segoe UI", sans-serif;
    font-size: 24px;
    font-weight: 800;
    letter-spacing: -0.03em;
    color: #0f172a;
    line-height: 1.2;
}
.rsv-head p {
    margin: 4px 0 0;
    color: #64748b;
    font-size: 13px;
    line-height: 1.5;
}
.rsv-mode-badge {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 7px 13px;
    border: 1px solid #fde68a;
    border-radius: 999px;
    background: #fffbeb;
    color: #b45309;
    font-size: 12px;
    font-weight: 600;
    white-space: nowrap;
}
.rsv-mode-badge svg {
    width: 15px;
    height: 15px;
    fill: none;
    stroke: currentColor;
    stroke-width: 2;
    stroke-linecap: round;
    stroke-linejoin: round;
}

/* 4 KPI Cards */
.rsv-kpi-grid {
    display: grid;
    grid-template-columns: repeat(4, minmax(0, 1fr));
    gap: 14px;
}
.rsv-kpi-card {
    display: flex;
    flex-direction: column;
    justify-content: space-between;
    gap: 14px;
    padding: 18px 20px;
    border: 1px solid #e2e8f0;
    border-radius: 16px;
    background: #fff;
    box-shadow: 0 1px 3px 0 rgba(15, 23, 42, 0.04), 0 1px 2px -1px rgba(15, 23, 42, 0.04);
}
.rsv-kpi-top {
    display: flex;
    align-items: flex-start;
    justify-content: space-between;
    gap: 12px;
}
.rsv-kpi-label {
    margin: 0;
    font-size: 11px;
    font-weight: 700;
    letter-spacing: 0.05em;
    text-transform: uppercase;
    color: #94a3b8;
}
.rsv-kpi-value {
    margin: 6px 0 0;
    font-family: "Plus Jakarta Sans", Inter, "Segoe UI", sans-serif;
    font-size: 23px;
    font-weight: 800;
    letter-spacing: -0.025em;
    color: #0f172a;
    line-height: 1.2;
}
.rsv-kpi-value.is-blue { color: #2563eb; font-size: 20px; }
.rsv-kpi-value.is-green { color: #059669; }
.rsv-kpi-value.is-amber { color: #d97706; }
.rsv-kpi-icon {
    flex: none;
    width: 40px;
    height: 40px;
    border-radius: 12px;
    display: grid;
    place-items: center;
}
.rsv-kpi-icon svg {
    width: 20px;
    height: 20px;
    fill: none;
    stroke: currentColor;
    stroke-width: 1.9;
    stroke-linecap: round;
    stroke-linejoin: round;
}
.rsv-kpi-icon.blue { background: #eff6ff; color: #2563eb; }
.rsv-kpi-icon.green { background: #ecfdf5; color: #059669; }
.rsv-kpi-icon.amber { background: #fffbeb; color: #d97706; }
.rsv-kpi-foot {
    padding-top: 11px;
    border-top: 1px solid #f1f5f9;
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 8px;
    font-size: 11.5px;
}
.rsv-kpi-foot span { color: #94a3b8; }
.rsv-kpi-foot strong { color: #334155; font-weight: 700; text-align: right; }

/* Main Data Card */
.rsv-card {
    overflow: hidden;
    border: 1px solid #e2e8f0;
    border-radius: 16px;
    background: #fff;
    box-shadow: 0 4px 20px -2px rgba(15, 23, 42, 0.05), 0 2px 6px -1px rgba(15, 23, 42, 0.03);
}
.rsv-card-head {
    padding: 18px 22px;
    border-bottom: 1px solid #f1f5f9;
    display: flex;
    align-items: center;
    justify-content: space-between;
    flex-wrap: wrap;
    gap: 12px;
}
.rsv-card-title-row {
    display: flex;
    align-items: center;
    flex-wrap: wrap;
    gap: 10px;
}
.rsv-card-title-row h2 {
    margin: 0;
    font-family: "Plus Jakarta Sans", Inter, "Segoe UI", sans-serif;
    font-size: 18px;
    font-weight: 800;
    color: #0f172a;
}
.rsv-year-chip {
    display: inline-flex;
    padding: 4px 12px;
    border-radius: 999px;
    background: #eff6ff;
    color: #1d4ed8;
    border: 1px solid #dbeafe;
    font-size: 11.5px;
    font-weight: 700;
}
.rsv-total-chip {
    display: flex;
    align-items: center;
    gap: 14px;
    padding: 8px 16px;
    border-radius: 12px;
    background: #f0f6ff;
    border: 1px solid #dbeafe;
}
.rsv-total-chip small {
    display: block;
    font-size: 9.5px;
    font-weight: 800;
    letter-spacing: 0.06em;
    text-transform: uppercase;
    color: #64748b;
}
.rsv-total-chip span {
    display: block;
    font-size: 11px;
    color: #64748b;
}
.rsv-total-chip strong {
    font-family: "Plus Jakarta Sans", Inter, "Segoe UI", sans-serif;
    font-size: 16px;
    font-weight: 800;
    color: #1d4ed8;
    white-space: nowrap;
}

/* Filter Row */
.rsv-filters {
    padding: 16px 22px;
    background: #f8fafc;
    border-bottom: 1px solid #f1f5f9;
}
.rsv-filter-grid {
    display: grid;
    grid-template-columns: repeat(12, minmax(0, 1fr));
    gap: 12px;
    align-items: end;
}
.rsv-field {
    display: grid;
    gap: 5px;
    min-width: 0;
}
.rsv-field.span-3 { grid-column: span 3; }
.rsv-field.span-2 { grid-column: span 2; }
.rsv-field label {
    font-size: 11px;
    font-weight: 600;
    color: #475569;
}
.rsv-field select,
.rsv-search input,
.rsv-perpage select {
    height: 39px;
    border: 1px solid #e2e8f0;
    border-radius: 10px;
    background: #fff;
    color: #1e293b;
    font: 500 12.5px Inter, "Segoe UI", sans-serif;
    outline: none;
    transition: border-color .15s, box-shadow .15s;
}
.rsv-field select {
    width: 100%;
    padding: 0 11px;
}
.rsv-field select:focus,
.rsv-search input:focus,
.rsv-perpage select:focus {
    border-color: #3b82f6;
    box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.15);
}
.rsv-filter-actions {
    grid-column: span 3;
    display: flex;
    gap: 8px;
}
.rsv-btn-primary,
.rsv-btn-reset {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 6px;
    height: 39px;
    padding: 0 15px;
    border-radius: 10px;
    font: 700 12.5px Inter, "Segoe UI", sans-serif;
    text-decoration: none;
    white-space: nowrap;
    cursor: pointer;
    transition: background-color .15s, border-color .15s;
}
.rsv-btn-primary {
    flex: 1;
    border: 0;
    background: #2563eb;
    color: #fff;
    box-shadow: 0 2px 6px rgba(37, 99, 235, 0.2);
}
.rsv-btn-primary:hover { background: #1d4ed8; }
.rsv-btn-reset {
    border: 1px solid #e2e8f0;
    background: #fff;
    color: #475569;
}
.rsv-btn-reset:hover { background: #f1f5f9; color: #0f172a; }
.rsv-btn-primary svg,
.rsv-btn-reset svg {
    width: 14px;
    height: 14px;
    fill: none;
    stroke: currentColor;
    stroke-width: 2;
    stroke-linecap: round;
    stroke-linejoin: round;
}

/* Toolbar */
.rsv-toolbar {
    padding: 13px 22px;
    background: #fff;
    border-bottom: 1px solid #f1f5f9;
    display: flex;
    align-items: center;
    justify-content: space-between;
    flex-wrap: wrap;
    gap: 12px;
}
.rsv-perpage {
    display: flex;
    align-items: center;
    gap: 8px;
    font-size: 12px;
    font-weight: 500;
    color: #64748b;
}
.rsv-perpage select {
    height: 35px;
    padding: 0 10px;
    font-weight: 700;
}
.rsv-search {
    position: relative;
    width: min(330px, 100%);
}
.rsv-search svg {
    position: absolute;
    left: 12px;
    top: 50%;
    transform: translateY(-50%);
    width: 15px;
    height: 15px;
    color: #94a3b8;
    fill: none;
    stroke: currentColor;
    stroke-width: 2;
    pointer-events: none;
}
.rsv-search input {
    width: 100%;
    height: 37px;
    padding: 0 12px 0 36px;
    background: #f8fafc;
}
.rsv-search input:focus { background: #fff; }

/* Desktop Table */
.rsv-table-wrap {
    width: 100%;
    overflow-x: auto;
}
.rsv-table {
    width: 100%;
    min-width: 980px;
    border-collapse: collapse;
    text-align: left;
}
.rsv-table thead tr {
    background: #f8fafc;
    border-bottom: 1px solid #e2e8f0;
}
.rsv-table th {
    padding: 12px 14px;
    color: #64748b;
    font-size: 11px;
    font-weight: 700;
    letter-spacing: 0.04em;
    text-transform: uppercase;
    white-space: nowrap;
}
.rsv-table th:first-child { padding-left: 22px; width: 48px; }
.rsv-table th:last-child { padding-right: 22px; text-align: right; }
.rsv-table th.is-center { text-align: center; }
.rsv-table th.is-right { text-align: right; }
.rsv-table tbody tr {
    border-top: 1px solid #f1f5f9;
    transition: background-color .15s;
}
.rsv-table tbody tr:first-child { border-top: 0; }
.rsv-table tbody tr:hover { background: #f8fafc; }
.rsv-table td {
    padding: 15px 14px;
    color: #334155;
    font-size: 12.5px;
    vertical-align: top;
}
.rsv-table td:first-child { padding-left: 22px; color: #94a3b8; font-weight: 700; }
.rsv-table td:last-child { padding-right: 22px; text-align: right; white-space: nowrap; }
.rsv-table td.is-center { text-align: center; }
.rsv-table td.is-right { text-align: right; white-space: nowrap; }

.rsv-item-name {
    font-size: 13.5px;
    font-weight: 700;
    color: #0f172a;
    line-height: 1.35;
}
.rsv-item-meta {
    margin-top: 3px;
    font-size: 11.5px;
    color: #94a3b8;
    font-weight: 500;
}
.rsv-item-subkat {
    margin-top: 2px;
    font-size: 11px;
    color: #64748b;
    line-height: 1.4;
}
.rsv-item-links {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: 12px;
    margin-top: 7px;
}
.rsv-link-btn {
    display: inline-flex;
    align-items: center;
    gap: 4px;
    padding: 0;
    border: 0;
    background: transparent;
    color: #2563eb;
    font: 700 11.5px Inter, "Segoe UI", sans-serif;
    text-decoration: none;
    cursor: pointer;
}
.rsv-link-btn:hover { text-decoration: underline; }
.rsv-link-btn.is-indigo { color: #4f46e5; }
.rsv-link-btn svg {
    width: 13px;
    height: 13px;
    fill: none;
    stroke: currentColor;
    stroke-width: 2;
    stroke-linecap: round;
    stroke-linejoin: round;
}
.rsv-owner { font-weight: 700; color: #1e293b; }
.rsv-unit { margin-top: 2px; font-size: 11.5px; color: #64748b; }
.rsv-vol-badge {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    min-width: 34px;
    padding: 4px 10px;
    border-radius: 8px;
    background: #f1f5f9;
    color: #1e293b;
    font-size: 12px;
    font-weight: 800;
}
.rsv-price { font-weight: 600; color: #475569; }
.rsv-total { font-weight: 800; color: #0f172a; }
.rsv-status {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 4px 10px;
    border-radius: 999px;
    font-size: 11px;
    font-weight: 700;
    border: 1px solid transparent;
    white-space: nowrap;
}
.rsv-status::before {
    content: "";
    width: 6px;
    height: 6px;
    border-radius: 50%;
    background: currentColor;
}
.rsv-status.draft { background: #fffbeb; color: #b45309; border-color: #fde68a; }
.rsv-status.approved { background: #ecfdf5; color: #047857; border-color: #a7f3d0; }
.rsv-status.rejected { background: #fff1f2; color: #be123c; border-color: #fecdd3; }
.rsv-status.revision { background: #fff7ed; color: #c2410c; border-color: #fed7aa; }
.rsv-status.other { background: #eff6ff; color: #1d4ed8; border-color: #bfdbfe; }

.rsv-action-group {
    display: inline-flex;
    align-items: center;
    justify-content: flex-end;
    gap: 6px;
}
.rsv-analysis-btn {
    display: inline-grid;
    place-items: center;
    width: 32px;
    height: 32px;
    border: 1px solid #bfdbfe;
    border-radius: 10px;
    background: #eff6ff;
    color: #1d4ed8;
    text-decoration: none;
    cursor: pointer;
    transition: all .15s;
}
.rsv-analysis-btn:hover {
    border-color: #93c5fd;
    background: #dbeafe;
    color: #1e40af;
}
.rsv-analysis-btn svg {
    width: 15px;
    height: 15px;
    fill: none;
    stroke: currentColor;
    stroke-width: 1.9;
    stroke-linecap: round;
    stroke-linejoin: round;
}
.rsv-drawer-backdrop {
    position: fixed;
    inset: 0;
    z-index: 1210;
    display: none;
    background: rgba(15, 23, 42, 0.5);
    backdrop-filter: blur(2px);
}
.rsv-drawer-backdrop.is-open { display: block; }
.rsv-drawer {
    position: fixed;
    inset: 0 0 0 auto;
    z-index: 1220;
    width: min(860px, 100vw);
    display: none;
    flex-direction: column;
    background: #fff;
    box-shadow: -16px 0 48px rgba(15, 23, 42, 0.24);
}
.rsv-drawer.is-open { display: flex; }
.rsv-drawer-head {
    padding: 14px 20px;
    border-bottom: 1px solid #e2e8f0;
    background: #f8fafc;
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
}
.rsv-drawer-head strong {
    font-family: "Plus Jakarta Sans", Inter, "Segoe UI", sans-serif;
    font-size: 15px;
    font-weight: 800;
    color: #0f172a;
}
.rsv-drawer iframe {
    flex: 1;
    width: 100%;
    border: 0;
    background: #fff;
}

.rsv-detail-btn {
    display: inline-flex;
    align-items: center;
    gap: 5px;
    padding: 7px 12px;
    border: 1px solid #e2e8f0;
    border-radius: 10px;
    background: #fff;
    color: #334155;
    font: 700 12px Inter, "Segoe UI", sans-serif;
    cursor: pointer;
    transition: all .15s;
}
.rsv-detail-btn:hover {
    border-color: #bfdbfe;
    background: #eff6ff;
    color: #1d4ed8;
}

/* Mobile Card List */
.rsv-mobile-list {
    display: none;
    gap: 12px;
    padding: 14px;
    background: #f8fafc;
}
.rsv-mobile-card {
    padding: 15px;
    border: 1px solid #e2e8f0;
    border-radius: 14px;
    background: #fff;
    display: grid;
    gap: 11px;
}
.rsv-mobile-top {
    display: flex;
    align-items: flex-start;
    justify-content: space-between;
    gap: 8px;
}
.rsv-code-chip {
    display: inline-flex;
    padding: 3px 8px;
    border-radius: 6px;
    background: #f1f5f9;
    color: #475569;
    font-size: 11px;
    font-weight: 700;
}
.rsv-fund-chip {
    display: inline-flex;
    padding: 3px 8px;
    border-radius: 6px;
    background: #eff6ff;
    color: #1d4ed8;
    font-size: 10px;
    font-weight: 700;
}
.rsv-mobile-card h3 {
    margin: 7px 0 2px;
    font-size: 14px;
    font-weight: 700;
    color: #0f172a;
}
.rsv-mobile-grid {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 10px;
    padding-top: 10px;
    border-top: 1px solid #f1f5f9;
    font-size: 12px;
}
.rsv-mobile-grid small {
    display: block;
    font-size: 10px;
    font-weight: 700;
    text-transform: uppercase;
    color: #94a3b8;
}
.rsv-mobile-actions {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 8px;
}
.rsv-mobile-actions.single {
    grid-template-columns: 1fr;
}
.rsv-mobile-act {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 6px;
    height: 36px;
    border-radius: 10px;
    font: 700 12px Inter, "Segoe UI", sans-serif;
    border: 0;
    text-decoration: none;
    cursor: pointer;
}
.rsv-mobile-act.blue { background: #eff6ff; color: #1d4ed8; }
.rsv-mobile-act.indigo { background: #eef2ff; color: #4338ca; }

/* Empty & Pagination */
.rsv-empty {
    padding: 46px 20px;
    text-align: center;
    color: #94a3b8;
    font-size: 13px;
}
.rsv-empty strong {
    display: block;
    margin-bottom: 4px;
    color: #334155;
    font-size: 15px;
}
.rsv-pagination {
    padding: 14px 22px;
    border-top: 1px solid #f1f5f9;
    display: flex;
    align-items: center;
    justify-content: space-between;
    flex-wrap: wrap;
    gap: 10px;
    font-size: 12px;
    color: #64748b;
}
.rsv-pagination-nav { display:flex; align-items:center; justify-content:flex-end; flex-wrap:wrap; gap:5px; }
.rsv-pagination-nav a, .rsv-pagination-nav span {
    box-sizing:border-box; min-width:34px; height:34px; padding:0 9px; display:inline-flex;
    align-items:center; justify-content:center; border:1px solid #e2e8f0; border-radius:8px;
    background:#fff; color:#475569; font:600 11px Inter, "Segoe UI", sans-serif; line-height:1;
    text-decoration:none; white-space:nowrap;
}
.rsv-pagination-nav a:hover { border-color:#bfdbfe; background:#eff6ff; color:#1d4ed8; }
.rsv-pagination-nav a[aria-current="page"] { border-color:#2563eb; background:#2563eb; color:#fff; }
.rsv-pagination-nav a.is-disabled { background:#f8fafc; color:#94a3b8; pointer-events:none; }
.rsv-pagination-nav span.is-ellipsis { min-width:20px; padding:0 2px; border-color:transparent; background:transparent; }
@media (max-width:640px) { .rsv-pagination { align-items:flex-start; flex-direction:column; } .rsv-pagination-nav { justify-content:flex-start; } }

/* Detail Modal */
.rsv-modal-backdrop {
    position: fixed;
    inset: 0;
    z-index: 1200;
    display: none;
    align-items: center;
    justify-content: center;
    padding: 18px;
    background: rgba(15, 23, 42, 0.55);
    backdrop-filter: blur(3px);
}
.rsv-modal-backdrop.is-open { display: flex; }
.rsv-modal {
    width: min(700px, 100%);
    max-height: 90vh;
    display: flex;
    flex-direction: column;
    overflow: hidden;
    border: 1px solid #e2e8f0;
    border-radius: 18px;
    background: #fff;
    box-shadow: 0 24px 64px rgba(15, 23, 42, 0.28);
}
.rsv-modal-head {
    padding: 16px 22px;
    background: #f8fafc;
    border-bottom: 1px solid #e2e8f0;
    display: flex;
    align-items: flex-start;
    justify-content: space-between;
    gap: 12px;
}
.rsv-modal-chips {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: 6px;
    margin-bottom: 6px;
}
.rsv-modal-head h3 {
    margin: 0;
    font-family: "Plus Jakarta Sans", Inter, "Segoe UI", sans-serif;
    font-size: 18px;
    font-weight: 800;
    color: #0f172a;
}
.rsv-modal-head p {
    margin: 3px 0 0;
    font-size: 12px;
    color: #64748b;
}
.rsv-modal-close {
    flex: none;
    width: 34px;
    height: 34px;
    border: 0;
    border-radius: 10px;
    background: #e2e8f0;
    color: #475569;
    font-size: 18px;
    cursor: pointer;
    display: grid;
    place-items: center;
}
.rsv-modal-close:hover { background: #cbd5e1; color: #0f172a; }
.rsv-modal-body {
    padding: 20px 22px;
    overflow-y: auto;
    display: grid;
    gap: 14px;
    font-size: 12.5px;
}
.rsv-m-box {
    padding: 13px 15px;
    border: 1px solid #e2e8f0;
    border-radius: 12px;
    background: #f8fafc;
}
.rsv-m-box small {
    display: block;
    font-size: 10px;
    font-weight: 800;
    letter-spacing: 0.05em;
    text-transform: uppercase;
    color: #94a3b8;
    margin-bottom: 4px;
}
.rsv-m-box p {
    margin: 0;
    color: #334155;
    line-height: 1.5;
    white-space: pre-line;
}
.rsv-m-grid {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 10px;
}
.rsv-m-cell {
    padding: 11px 13px;
    border: 1px solid #e2e8f0;
    border-radius: 11px;
    background: #fff;
}
.rsv-m-cell small {
    display: block;
    font-size: 10px;
    font-weight: 700;
    text-transform: uppercase;
    color: #94a3b8;
    margin-bottom: 3px;
}
.rsv-m-cell strong {
    display: block;
    font-size: 12.5px;
    color: #0f172a;
    overflow-wrap: anywhere;
    white-space: pre-line;
}
.rsv-m-ekat {
    padding: 13px 15px;
    border: 1px solid #c7d2fe;
    border-radius: 12px;
    background: #eef2ff;
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
}
.rsv-m-ekat a.rsv-ekat-btn {
    flex: none;
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 8px 14px;
    border-radius: 10px;
    background: #4f46e5;
    color: #fff;
    font-size: 12px;
    font-weight: 700;
    text-decoration: none;
}
.rsv-m-ekat a.rsv-ekat-btn:hover { background: #4338ca; }
.rsv-modal-foot {
    padding: 14px 22px;
    background: #f8fafc;
    border-top: 1px solid #e2e8f0;
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 10px;
}
.rsv-modal-foot span {
    font-size: 12px;
    color: #64748b;
}
.rsv-modal-foot button {
    padding: 9px 18px;
    border: 0;
    border-radius: 10px;
    background: #0f172a;
    color: #fff;
    font: 700 12.5px Inter, "Segoe UI", sans-serif;
    cursor: pointer;
}
.rsv-modal-foot button:hover { background: #1e293b; }

.rsv-select2 {
    position: relative;
    display: block;
    width: 100%;
    min-width: 0;
}
.rsv-select2 > input {
    display: block;
    width: 100%;
    height: 39px;
    padding: 0 32px 0 11px;
    border: 1px solid #e2e8f0;
    border-radius: 10px;
    background: #fff;
    color: #1e293b;
    font: 500 12.5px Inter, "Segoe UI", sans-serif;
    outline: none;
    cursor: pointer;
    box-sizing: border-box;
    transition: border-color .15s, box-shadow .15s;
}
.rsv-select2 > input:focus {
    border-color: #3b82f6;
    box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.15);
    cursor: text;
}
.rsv-select2 > input::placeholder {
    color: #64748b;
}
.rsv-select2::after {
    content: "";
    position: absolute;
    right: 12px;
    top: 50%;
    width: 7px;
    height: 7px;
    border-right: 1.8px solid #64748b;
    border-bottom: 1.8px solid #64748b;
    transform: translateY(-65%) rotate(45deg);
    pointer-events: none;
    transition: transform .15s ease;
}
.rsv-select2.is-open::after {
    transform: translateY(-30%) rotate(-135deg);
}
.rsv-select2 > select {
    position: absolute !important;
    width: 1px !important;
    height: 1px !important;
    opacity: 0 !important;
    pointer-events: none !important;
    overflow: hidden !important;
    clip-path: inset(50%) !important;
}
.rsv-select2-menu {
    position: fixed;
    display: none;
    z-index: 1400;
    max-height: min(260px, 42vh);
    overflow-y: auto;
    padding: 5px;
    border: 1px solid #dbe4ef;
    border-radius: 12px;
    background: #fff;
    box-shadow: 0 14px 32px rgba(15, 23, 42, 0.18);
}
.rsv-select2-menu.is-open {
    display: grid;
    gap: 2px;
}
.rsv-select2-option {
    display: block;
    width: 100%;
    padding: 8px 10px;
    border: 0;
    border-radius: 8px;
    background: #fff;
    color: #334155;
    text-align: left;
    font: 500 12.5px Inter, "Segoe UI", sans-serif;
    line-height: 1.35;
    cursor: pointer;
    transition: background-color .12s, color .12s;
}
.rsv-select2-option:hover,
.rsv-select2-option:focus,
.rsv-select2-option.is-active {
    background: #eff6ff;
    color: #1d4ed8;
    outline: none;
}
.rsv-select2-option[aria-selected="true"] {
    background: #eff6ff;
    color: #1d4ed8;
    font-weight: 700;
}
.rsv-select2-empty {
    padding: 10px 12px;
    color: #94a3b8;
    font-size: 12px;
    text-align: center;
}

@media (max-width: 1180px) {
    .rsv-kpi-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }
    .rsv-field.span-3,
    .rsv-field.span-2,
    .rsv-filter-actions { grid-column: span 6; }
}
@media (max-width: 1023px) {
    .rsv-table-wrap { display: none; }
    .rsv-mobile-list { display: grid; }
}
@media (max-width: 640px) {
    .rsv-kpi-grid { grid-template-columns: 1fr; }
    .rsv-field.span-3,
    .rsv-field.span-2,
    .rsv-filter-actions { grid-column: span 12; }
    .rsv-m-grid { grid-template-columns: 1fr; }
    .rsv-m-ekat { flex-direction: column; align-items: flex-start; }
}
</style>
@endpush

@section('content')
@php
    $yearLabel = 'TA ' . (session('tahun_anggaran', 'Aktif')) . (session('fase_tahun_anggaran') ? ' - ' . session('fase_tahun_anggaran') : '');
    $approvalStatuses = \App\Support\Rkbu\RkbuListFilters::APPROVAL_STATUSES;
    $firstNo = $records->firstItem() ?? 1;
@endphp

<main class="rkbu-management rb-page rb-module-index rkbu-modern-index rsv-page">
    {{-- Page Header (matching /rkbu/) --}}
    <header class="rb-hero">
        <div class="rb-hero-icon" aria-hidden="true">
            <svg viewBox="0 0 24 24"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><path d="M14 2v6h6M8 13h8M8 17h5"/></svg>
        </div>
        <div class="rb-hero-copy">
            <div>
                <h1>{{ $config['title'] }}</h1>
                <span class="rb-tag">Pantauan Jabatan</span>
            </div>
            <p>Data yang telah diinput oleh bawahan pada tahun anggaran aktif, termasuk RKBU draft.</p>
        </div>
        <div class="rb-hero-actions">
            <span class="rsv-mode-badge">
                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12Z"/><circle cx="12" cy="12" r="3"/></svg>
                Mode lihat saja &bull; tidak dapat mengubah data
            </span>
        </div>
    </header>

    {{-- 4 KPI Summary Cards (matching /rkbu/) --}}
    <section class="rb-kpis" aria-label="Ringkasan {{ $config['title'] }}">
        <article>
            <div>
                <div>
                    <small>Total Item Usulan</small>
                    <strong>{{ number_format($summary['count'] ?? 0, 0, ',', '.') }} Item</strong>
                </div>
                <span class="rki-kpi-icon" aria-hidden="true">
                    <svg viewBox="0 0 24 24"><path d="m12 3 9 5-9 5-9-5 9-5z"/><path d="M3 12l9 5 9-5M3 16l9 5 9-5"/></svg>
                </span>
            </div>
            <footer><span>Modul:</span><b>{{ $config['title'] }}</b></footer>
        </article>

        <article>
            <div>
                <div style="min-width:0">
                    <small>Total Nilai Anggaran RKBU</small>
                    <strong class="blue">Rp {{ number_format((float) ($summary['budget'] ?? 0), 0, ',', '.') }}</strong>
                </div>
                <span class="rki-kpi-icon" aria-hidden="true">
                    <svg viewBox="0 0 24 24"><path d="M21 12V7H5a2 2 0 0 1 0-4h14v4"/><path d="M3 5v14a2 2 0 0 0 2 2h16v-5"/><path d="M18 12a2 2 0 0 0 0 4h4v-4Z"/></svg>
                </span>
            </div>
            <footer><span>Status perhitungan:</span><b>Termasuk pajak sesuai data</b></footer>
        </article>

        <article>
            <div>
                <div>
                    <small>Status Approved</small>
                    <strong class="green-text">{{ number_format($summary['approved'] ?? 0, 0, ',', '.') }} Item</strong>
                </div>
                <span class="rki-kpi-icon green" aria-hidden="true">
                    <svg viewBox="0 0 24 24"><path d="M20 6 9 17l-5-5"/></svg>
                </span>
            </div>
            <footer><span>Alur validasi:</span><b>Berjenjang sesuai workflow</b></footer>
        </article>

        <article>
            <div>
                <div>
                    <small>Menunggu / Draft</small>
                    <strong class="amber-text">{{ number_format($summary['pending'] ?? 0, 0, ',', '.') }} Item</strong>
                </div>
                <span class="rki-kpi-icon amber" aria-hidden="true">
                    <svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg>
                </span>
            </div>
            <footer><span>Tindak lanjut:</span><b>Periksa status tiap usulan</b></footer>
        </article>
    </section>

    {{-- Main Data Card --}}
    <section class="rsv-card" aria-label="Daftar {{ $config['title'] }} bawahan">
        <div class="rsv-card-head">
            <div class="rsv-card-title-row">
                <h2>{{ $config['title'] }}</h2>
                <span class="rsv-year-chip">{{ $yearLabel }}</span>
            </div>
            <div class="rsv-total-chip">
                <div>
                    <small>Total Tampil</small>
                    <span>{{ number_format($summary['count'] ?? 0, 0, ',', '.') }} data sesuai filter</span>
                </div>
                <strong>Rp {{ number_format((float) ($summary['budget'] ?? 0), 0, ',', '.') }}</strong>
            </div>
        </div>

        <form method="get" action="{{ route('rkbu.pantauan.index', $module) }}" id="rsvFilterForm">
            {{-- Filter Row --}}
            <div class="rsv-filters">
                <div class="rsv-filter-grid">
                    <div class="rsv-field span-3">
                        <label for="rsvSubKategori">Sub Kategori RKBU</label>
                        <select id="rsvSubKategori" name="sub_kategori_rkbu_id" data-rsv-searchable>
                            <option value="">Semua Sub Kategori</option>
                            @foreach ($subcategories as $sub)
                                <option value="{{ $sub->id_sub_kategori_rkbu }}" @selected(($filters['sub_kategori_rkbu_id'] ?? '') === $sub->id_sub_kategori_rkbu)>
                                    {{ trim(($sub->kode_sub_kategori_rkbu ?? '') . ' ' . $sub->nama_sub_kategori_rkbu) }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="rsv-field span-2">
                        <label for="rsvSumberDana">Sumber Dana</label>
                        <select id="rsvSumberDana" name="sumber_dana_id" data-rsv-searchable>
                            <option value="">Semua Sumber Dana</option>
                            @foreach ($sumberDanas as $fund)
                                <option value="{{ $fund->id_sumber_dana }}" @selected(($filters['sumber_dana_id'] ?? '') === $fund->id_sumber_dana)>
                                    {{ $fund->nama_sumber_dana }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="rsv-field span-2">
                        <label for="rsvStatus">Status Approval</label>
                        <select id="rsvStatus" name="approval_status" data-rsv-searchable>
                            <option value="">Semua Status</option>
                            @foreach ($approvalStatuses as $statusKey => $statusText)
                                <option value="{{ $statusKey }}" @selected(($filters['approval_status'] ?? '') === $statusKey)>
                                    {{ $statusText }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="rsv-field span-2">
                        <label for="rsvPengusul">User Pengusul</label>
                        <select id="rsvPengusul" name="pengusul_id" data-rsv-searchable>
                            <option value="">Semua Pengusul</option>
                            @foreach ($pengusuls as $user)
                                <option value="{{ $user->id }}" @selected(($filters['pengusul_id'] ?? '') === $user->id)>
                                    {{ $user->nama }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="rsv-filter-actions">
                        <button type="submit" class="rsv-btn-primary">
                            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 4h18l-7 8v6l-4 2v-8L3 4Z"/></svg>
                            <span>Tampilkan Data</span>
                        </button>
                        <a href="{{ route('rkbu.pantauan.index', $module) }}" class="rsv-btn-reset">
                            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 12a9 9 0 1 0 3-6.7L3 8"/><path d="M3 3v5h5"/></svg>
                            <span>Reset</span>
                        </a>
                    </div>
                </div>
            </div>

            {{-- Toolbar --}}
            <div class="rsv-toolbar">
                <div class="rsv-perpage">
                    <span>Tampilkan</span>
                    <select name="per_page" aria-label="Jumlah data per halaman" onchange="this.form.submit()">
                        @foreach ([10, 15, 25, 50] as $size)
                            <option value="{{ $size }}" @selected((int) ($filters['per_page'] ?? 10) === $size)>{{ $size }}</option>
                        @endforeach
                    </select>
                    <span>data</span>
                </div>
                <div class="rsv-search">
                    <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg>
                    <input type="search" name="q" value="{{ $filters['q'] ?? '' }}" placeholder="Cari nama barang, nomor RKBU, spesifikasi..." aria-label="Cari data RKBU">
                </div>
                <div class="rsv-export-actions">
                    <a class="rsv-btn-reset" href="{{ route('rkbu.pantauan.print', ['module' => $module] + request()->query()) }}" target="_blank" rel="noopener">Print PDF</a>
                    <a class="rsv-btn-primary" href="{{ route('rkbu.pantauan.excel', ['module' => $module] + request()->query()) }}">Unduh Excel</a>
                </div>
            </div>
        </form>

        @if ($records->isEmpty())
            <div class="rsv-empty">
                <strong>Belum ada data RKBU</strong>
                Tidak ditemukan data bawahan untuk filter yang dipilih.
            </div>
        @else
            {{-- Desktop Table --}}
            <div class="rsv-table-wrap">
                <table class="rsv-table">
                    <thead>
                        <tr>
                            <th style="width:48px;">No.</th>
                            <th>Detail Komponen &amp; Status Validasi Berjenjang</th>
                            <th class="is-right">Jumlah Volume</th>
                            <th class="is-right">Harga Satuan</th>
                            <th class="is-right">Total Anggaran</th>
                            <th class="is-center" style="width:92px;">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($records as $record)
                            @php
                                $rkbu = $record->rkbu;
                                $itemName = $record->{$config['name']} ?? 'Data RKBU';
                                $statusKey = (string) ($rkbu?->status ?? 'draft');
                                $statusLabel = $approvalStatuses[$statusKey] ?? ucfirst($statusKey);
                                $statusClass = in_array($statusKey, ['draft', 'approved', 'rejected', 'revision'], true) ? $statusKey : 'other';
                                $volume = (float) ($record->jumlah_volume ?? $record->rencana_pengadaan_tahun_x1 ?? $record->bulan ?? 0);
                                $unitPrice = (float) ($record->harga_satuan ?? 0);
                                $totalAmount = (float) ($record->total_anggaran ?? 0);
                                $subKatLabel = trim(($rkbu?->subKategoriRkbu?->kode_sub_kategori_rkbu ?? '') . ' ' . ($rkbu?->subKategoriRkbu?->nama_sub_kategori_rkbu ?? ''));
                                $ekatRaw = trim((string) ($record->link_ekatalog ?? ''));
                                $ekatUrl = ($ekatRaw !== '' && preg_match('#^https?://#i', $ekatRaw)) ? $ekatRaw : '';
                                $detailFields = [];
                                foreach ($record->getAttributes() as $field => $value) {
                                    if (in_array($field, ['id', 'rkbu_id', 'created_at', 'updated_at', 'link_ekatalog'], true) || preg_match('/_file_\d+$/', $field)) {
                                        continue;
                                    }
                                    if ($value !== null && $value !== '') {
                                        $formatted = (is_numeric($value) && (str_contains($field, 'harga') || str_contains($field, 'anggaran')))
                                            ? 'Rp ' . number_format((float) $value, 0, ',', '.')
                                            : (string) $value;
                                        $detailFields[] = [
                                            'label' => str($field)->replace('_', ' ')->title()->toString(),
                                            'value' => $formatted,
                                        ];
                                    }
                                }
                                $payload = [
                                    'name' => $itemName,
                                    'code' => $rkbu?->nomor_rkbu ?? '—',
                                    'account' => $subKatLabel ?: '—',
                                    'fund' => $rkbu?->sumberDana?->nama_sumber_dana ?? '—',
                                    'status' => $statusLabel,
                                    'statusClass' => $statusClass,
                                    'rating' => $record->rating ?? '',
                                    'owner' => $rkbu?->creator?->nama ?? '—',
                                    'unit' => $rkbu?->unit?->nama_unit ?? '—',
                                    'spec' => $record->spesifikasi ?? '',
                                    'ekatalog' => $ekatUrl,
                                    'total' => 'Rp ' . number_format($totalAmount, 0, ',', '.'),
                                    'fields' => $detailFields,
                                ];
                            @endphp
                            <tr>
                                <td style="color:#64748b;font-weight:600;vertical-align:top;padding-top:18px;">{{ $firstNo + $loop->index }}</td>
                                <td style="max-width:520px;vertical-align:top;">
                                    <div style="display:flex;align-items:center;gap:6px;flex-wrap:wrap;margin-bottom:8px;font-size:12px;color:#64748b;">
                                        <span>Sumber Dana:</span>
                                        <span style="display:inline-flex;align-items:center;padding:2px 9px;border-radius:999px;border:1px solid #bfdbfe;background:#eff6ff;color:#1d4ed8;font-weight:700;font-size:11px;">{{ $rkbu?->sumberDana?->nama_sumber_dana ?? '—' }}</span>
                                        @if (!empty($record->rating))
                                            <span style="display:inline-flex;align-items:center;justify-content:center;min-width:22px;height:20px;padding:0 6px;border-radius:999px;background:#0ea5e9;color:#fff;font-weight:700;font-size:11px;">{{ $record->rating }}</span>
                                        @endif
                                    </div>
                                    <div style="display:flex;align-items:center;gap:10px;margin-bottom:8px;">
                                        <span style="width:36px;height:36px;border-radius:999px;background:#eff6ff;display:grid;place-items:center;flex:none;" aria-hidden="true">
                                            <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="#2563eb" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9"/><path d="M12 8v4l3 2"/></svg>
                                        </span>
                                        <div style="min-width:0;">
                                            <div style="font-size:14px;font-weight:700;color:#1d4ed8;line-height:1.3;">{{ $itemName }}</div>
                                            <div style="font-size:11.5px;color:#94a3b8;">{{ $record->created_at?->format('Y-m-d H:i:s') ?? ($rkbu?->created_at?->format('Y-m-d H:i:s') ?? '') }}</div>
                                        </div>
                                    </div>
                                    <div style="font-size:12px;color:#475569;display:grid;gap:3px;">
                                        <div>User: <strong style="color:#334155;">{{ $rkbu?->creator?->nama ?? '—' }}</strong></div>
                                        <div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap;">
                                            <strong style="color:#0f172a;font-size:12.5px;">{{ $rkbu?->nomor_rkbu ?? '—' }}</strong>
                                            <span class="rsv-status {{ $statusClass }}"> {{ $statusLabel }}</span>
                                        </div>
                                        @if ($subKatLabel !== '')
                                            <div style="color:#334155;">{{ $subKatLabel }}</div>
                                        @endif
                                        @if (!empty($record->spesifikasi))
                                            <div style="color:#475569;">{{ \Illuminate\Support\Str::limit($record->spesifikasi, 120) }}</div>
                                        @endif
                                        <div style="color:#94a3b8;">Penempatan: {{ $record->penempatan ?? ($rkbu?->unit?->nama_unit ?? '-') }}</div>
                                    </div>
                                    <div class="rsv-item-links" style="margin-top:8px;">
                                        <button type="button" class="rsv-link-btn" data-open-rsv-modal data-payload='@json($payload)'>
                                            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8Z"/><path d="M14 2v6h6M10 13h4M10 17h4"/></svg>
                                            <span>Lihat seluruh isian</span>
                                        </button>
                                        @if ($ekatUrl !== '')
                                            <a href="{{ $ekatUrl }}" target="_blank" rel="noopener noreferrer" class="rsv-link-btn is-indigo">
                                                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6"/><path d="M15 3h6v6M10 14 21 3"/></svg>
                                                <span>E-Katalog</span>
                                            </a>
                                        @endif
                                    </div>
                                </td>
                                <td class="is-right" style="vertical-align:top;padding-top:18px;white-space:nowrap;">
                                    <div style="font-weight:700;color:#0f172a;font-size:13px;">{{ number_format($volume, 0, ',', '.') }}{{ !empty($record->satuan_1) ? ' ' . $record->satuan_1 : '' }}{{ !empty($record->satuan_2) ? ' × ' . $record->satuan_2 : '' }}</div>
                                </td>
                                <td class="is-right" style="vertical-align:top;padding-top:18px;white-space:nowrap;">
                                    <div class="rsv-price">Rp {{ number_format($unitPrice, 0, ',', '.') }}</div>
                                    <div style="margin-top:4px;">
                                        <span style="display:inline-flex;padding:2px 8px;border-radius:6px;background:#f1f5f9;color:#64748b;font-size:11px;font-weight:600;">{{ (float) ($record->ppn ?? 0) > 0 ? 'PPN ' . rtrim(rtrim(number_format((float) $record->ppn, 2, ',', '.'), '0'), ',') . '%' : 'Tanpa PPN' }}</span>
                                    </div>
                                </td>
                                <td class="is-right" style="vertical-align:top;padding-top:18px;white-space:nowrap;">
                                    <div class="rsv-total">Rp {{ number_format($totalAmount, 0, ',', '.') }}</div>
                                </td>
                                <td class="is-center" style="vertical-align:top;padding-top:14px;">
                                    <div class="rsv-action-group" style="justify-content:center;">
                                        @if (in_array($module, ['modal_alkes', 'modal_kantor'], true))
                                            <a
                                                href="{{ route('rkbu.pantauan.analysis-preview', ['module' => $module, 'id' => $record->id]) }}"
                                                class="rsv-analysis-btn"
                                                data-open-rsv-drawer="{{ route('rkbu.pantauan.analysis-preview', ['module' => $module, 'id' => $record->id]) }}"
                                                title="Preview analisis kebutuhan"
                                                aria-label="Preview analisis kebutuhan"
                                            >
                                                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M7 3h7l5 5v13H7z"/><path d="M14 3v5h5M10 13h6m-6 4h6"/></svg>
                                            </a>
                                        @endif
                                        <button type="button" class="rsv-detail-btn" data-open-rsv-modal data-payload='@json($payload)' title="Lihat detail" aria-label="Lihat detail" style="width:36px;height:36px;padding:0;display:grid;place-items:center;border-radius:10px;border:1px solid #e2e8f0;background:#ffffff;color:#475569;">
                                            <svg viewBox="0 0 24 24" width="17" height="17" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12Z"/><circle cx="12" cy="12" r="3"/></svg>
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            {{-- Mobile Card View --}}
            <div class="rsv-mobile-list">
                @foreach ($records as $record)
                    @php
                        $rkbu = $record->rkbu;
                        $itemName = $record->{$config['name']} ?? 'Data RKBU';
                        $statusKey = (string) ($rkbu?->status ?? 'draft');
                        $statusLabel = $approvalStatuses[$statusKey] ?? ucfirst($statusKey);
                        $statusClass = in_array($statusKey, ['draft', 'approved', 'rejected', 'revision'], true) ? $statusKey : 'other';
                        $volume = (float) ($record->jumlah_volume ?? $record->rencana_pengadaan_tahun_x1 ?? $record->bulan ?? 0);
                        $totalAmount = (float) ($record->total_anggaran ?? 0);
                        $subKatLabel = trim(($rkbu?->subKategoriRkbu?->kode_sub_kategori_rkbu ?? '') . ' ' . ($rkbu?->subKategoriRkbu?->nama_sub_kategori_rkbu ?? ''));
                        $ekatRaw = trim((string) ($record->link_ekatalog ?? ''));
                        $ekatUrl = ($ekatRaw !== '' && preg_match('#^https?://#i', $ekatRaw)) ? $ekatRaw : '';
                        $detailFields = [];
                        foreach ($record->getAttributes() as $field => $value) {
                            if (in_array($field, ['id', 'rkbu_id', 'created_at', 'updated_at', 'link_ekatalog'], true) || preg_match('/_file_\d+$/', $field)) {
                                continue;
                            }
                            if ($value !== null && $value !== '') {
                                $formatted = (is_numeric($value) && (str_contains($field, 'harga') || str_contains($field, 'anggaran')))
                                    ? 'Rp ' . number_format((float) $value, 0, ',', '.')
                                    : (string) $value;
                                $detailFields[] = [
                                    'label' => str($field)->replace('_', ' ')->title()->toString(),
                                    'value' => $formatted,
                                ];
                            }
                        }
                        $payload = [
                            'name' => $itemName,
                            'code' => $rkbu?->nomor_rkbu ?? '—',
                            'account' => $subKatLabel ?: '—',
                            'fund' => $rkbu?->sumberDana?->nama_sumber_dana ?? '—',
                            'status' => $statusLabel,
                            'statusClass' => $statusClass,
                            'rating' => $record->rating ?? '',
                            'owner' => $rkbu?->creator?->nama ?? '—',
                            'unit' => $rkbu?->unit?->nama_unit ?? '—',
                            'spec' => $record->spesifikasi ?? '',
                            'ekatalog' => $ekatUrl,
                            'total' => 'Rp ' . number_format($totalAmount, 0, ',', '.'),
                            'fields' => $detailFields,
                        ];
                    @endphp
                    <article class="rsv-mobile-card">
                        <div class="rsv-mobile-top">
                            <div style="min-width:0">
                                <div style="display:flex;gap:6px;flex-wrap:wrap">
                                    <span class="rsv-code-chip">{{ $rkbu?->nomor_rkbu ?? '—' }}</span>
                                    <span class="rsv-fund-chip">{{ $rkbu?->sumberDana?->nama_sumber_dana ?? '—' }}</span>
                                </div>
                                <h3>{{ $itemName }}</h3>
                                @if ($subKatLabel !== '')
                                    <div class="rsv-item-subkat">{{ $subKatLabel }}</div>
                                @endif
                            </div>
                            <span class="rsv-status {{ $statusClass }}">{{ $statusLabel }}</span>
                        </div>
                        <div class="rsv-mobile-grid">
                            <div>
                                <small>Pengusul / Unit</small>
                                <div class="rsv-owner">{{ $rkbu?->creator?->nama ?? '—' }}</div>
                                <div class="rsv-unit">{{ $rkbu?->unit?->nama_unit ?? '—' }}</div>
                            </div>
                            <div style="text-align:right">
                                <small>Total ({{ number_format($volume, 0, ',', '.') }} Vol)</small>
                                <div class="rsv-total" style="color:#1d4ed8">Rp {{ number_format($totalAmount, 0, ',', '.') }}</div>
                                <div class="rsv-unit">{{ $rkbu?->created_at?->format('d M Y · H:i') ?? '' }}</div>
                            </div>
                        </div>
                        @php($hasAnalysis = in_array($module, ['modal_alkes', 'modal_kantor'], true))
                        <div class="rsv-mobile-actions {{ ($ekatUrl === '' && ! $hasAnalysis) ? 'single' : '' }}">
                            <button type="button" class="rsv-mobile-act blue" data-open-rsv-modal data-payload='@json($payload)'>Lihat Isian</button>
                            @if ($hasAnalysis)
                                <a
                                    href="{{ route('rkbu.pantauan.analysis-preview', ['module' => $module, 'id' => $record->id]) }}"
                                    class="rsv-mobile-act indigo"
                                    data-open-rsv-drawer="{{ route('rkbu.pantauan.analysis-preview', ['module' => $module, 'id' => $record->id]) }}"
                                >Preview Analisa</a>
                            @elseif ($ekatUrl !== '')
                                <a href="{{ $ekatUrl }}" target="_blank" rel="noopener noreferrer" class="rsv-mobile-act indigo">E-Katalog</a>
                            @endif
                        </div>
                    </article>
                @endforeach
            </div>

            {{-- Pagination Footer --}}
            <div class="rsv-pagination">
                <span>Menampilkan {{ $records->firstItem() ?? 0 }}–{{ $records->lastItem() ?? 0 }} dari {{ number_format($records->total(), 0, ',', '.') }} data</span>
                <?php if ($records->hasPages()):
    $pageStart = max(1, $records->currentPage() - 2);
    $pageEnd = min($records->lastPage(), $records->currentPage() + 2);
?>
                    <nav class="rsv-pagination-nav" aria-label="Navigasi halaman">
                        <a href="<?= e($records->previousPageUrl() ?? '#') ?>" class="<?= $records->onFirstPage() ? 'is-disabled' : '' ?>" <?php if ($records->onFirstPage()): ?>aria-disabled="true" tabindex="-1"<?php endif; ?>>&lsaquo; Sebelumnya</a>
                        <?php if ($pageStart > 1): ?>
                            <a href="<?= e($records->url(1)) ?>">1</a>
                            <?php if ($pageStart > 2): ?><span class="is-ellipsis" aria-hidden="true">&hellip;</span><?php endif; ?>
                        <?php endif; ?>
                        <?php for ($page = $pageStart; $page <= $pageEnd; $page++): ?>
                            <a href="<?= e($records->url($page)) ?>" <?php if ($page === $records->currentPage()): ?>aria-current="page"<?php endif; ?>><?= e($page) ?></a>
                        <?php endfor; ?>
                        <?php if ($pageEnd < $records->lastPage()): ?>
                            <?php if ($pageEnd < $records->lastPage() - 1): ?><span class="is-ellipsis" aria-hidden="true">&hellip;</span><?php endif; ?>
                            <a href="<?= e($records->url($records->lastPage())) ?>"><?= e($records->lastPage()) ?></a>
                        <?php endif; ?>
                        <a href="<?= e($records->nextPageUrl() ?? '#') ?>" class="<?= $records->hasMorePages() ? '' : 'is-disabled' ?>" <?php if (! $records->hasMorePages()): ?>aria-disabled="true" tabindex="-1"<?php endif; ?>>Berikutnya &rsaquo;</a>
                    </nav>
                <?php endif; ?>
            </div>
        @endif
    </section>
</main>

{{-- Detail Modal --}}
<div class="rsv-modal-backdrop" id="rsvDetailModal" role="dialog" aria-modal="true" aria-labelledby="rsvModalTitle">
    <div class="rsv-modal">
        <div class="rsv-modal-head">
            <div style="min-width:0">
                <div class="rsv-modal-chips">
                    <span class="rsv-code-chip" id="rsvModalCode"></span>
                    <span class="rsv-status draft" id="rsvModalStatus"></span>
                    <span class="rsv-fund-chip" id="rsvModalRating" hidden></span>
                </div>
                <h3 id="rsvModalTitle"></h3>
                <p id="rsvModalAccount"></p>
            </div>
            <button type="button" class="rsv-modal-close" data-close-rsv-modal aria-label="Tutup">&times;</button>
        </div>
        <div class="rsv-modal-body">
            <div class="rsv-m-box" id="rsvModalSpecBox" hidden>
                <small>Spesifikasi Barang</small>
                <p id="rsvModalSpec"></p>
            </div>
            <div class="rsv-m-ekat" id="rsvModalEkatBox" hidden>
                <div style="min-width:0">
                    <small style="display:block;font-size:10px;font-weight:800;color:#4f46e5;text-transform:uppercase">Link E-Katalog</small>
                    <a id="rsvModalEkatLink" href="#" target="_blank" rel="noopener noreferrer" style="color:#4338ca;font-size:12px;font-weight:600;word-break:break-all"></a>
                </div>
                <a id="rsvModalEkatBtn" class="rsv-ekat-btn" href="#" target="_blank" rel="noopener noreferrer">Buka E-Katalog</a>
            </div>
            <div class="rsv-m-grid" id="rsvModalFields"></div>
        </div>
        <div class="rsv-modal-foot">
            <span>Mode lihat saja</span>
            <button type="button" data-close-rsv-modal>Tutup Detail</button>
        </div>
    </div>
</div>
{{-- Analysis Preview Drawer --}}
<div class="rsv-drawer-backdrop" id="rsvDrawerBackdrop"></div>
<aside class="rsv-drawer" id="rsvAnalysisDrawer" role="dialog" aria-modal="true" aria-label="Preview analisis kebutuhan">
    <div class="rsv-drawer-head">
        <strong>Preview Analisis Kebutuhan</strong>
        <button type="button" class="rsv-modal-close" data-close-rsv-drawer aria-label="Tutup">&times;</button>
    </div>
    <iframe id="rsvAnalysisFrame" title="Preview analisis kebutuhan"></iframe>
</aside>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const modal = document.getElementById('rsvDetailModal');
    const drawer = document.getElementById('rsvAnalysisDrawer');
    const drawerBackdrop = document.getElementById('rsvDrawerBackdrop');
    const drawerFrame = document.getElementById('rsvAnalysisFrame');
    const closeModal = () => modal?.classList.remove('is-open');
    const closeDrawer = () => {
        drawer?.classList.remove('is-open');
        drawerBackdrop?.classList.remove('is-open');
    };

    const esc = (str) => String(str ?? '').replace(/[&<>"']/g, (ch) => ({
        '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'
    }[ch]));

    document.addEventListener('click', (event) => {
        const drawerTrigger = event.target.closest('[data-open-rsv-drawer]');
        if (drawerTrigger && drawer && drawerBackdrop && drawerFrame) {
            event.preventDefault();
            drawerFrame.src = drawerTrigger.dataset.openRsvDrawer;
            drawer.classList.add('is-open');
            drawerBackdrop.classList.add('is-open');
            return;
        }
        if (event.target.closest('[data-close-rsv-drawer]') || event.target === drawerBackdrop) {
            closeDrawer();
            return;
        }

        const trigger = event.target.closest('[data-open-rsv-modal]');
        if (trigger && modal) {
            let data = {};
            try { data = JSON.parse(trigger.dataset.payload || '{}'); } catch (_) { return; }

            document.getElementById('rsvModalCode').textContent = data.code || '—';
            const statusEl = document.getElementById('rsvModalStatus');
            statusEl.textContent = data.status || 'Draft';
            statusEl.className = 'rsv-status ' + (data.statusClass || 'draft');

            const ratingEl = document.getElementById('rsvModalRating');
            if (data.rating) {
                ratingEl.textContent = 'Rating: ' + data.rating;
                ratingEl.hidden = false;
            } else {
                ratingEl.hidden = true;
            }

            document.getElementById('rsvModalTitle').textContent = data.name || 'Detail RKBU';
            document.getElementById('rsvModalAccount').textContent = `${data.account || '—'} · ${data.owner || '—'} (${data.unit || '—'})`;

            const specBox = document.getElementById('rsvModalSpecBox');
            if (data.spec && String(data.spec).trim() !== '') {
                document.getElementById('rsvModalSpec').textContent = data.spec;
                specBox.hidden = false;
            } else {
                specBox.hidden = true;
            }

            const ekatBox = document.getElementById('rsvModalEkatBox');
            if (data.ekatalog) {
                const link = document.getElementById('rsvModalEkatLink');
                const btn = document.getElementById('rsvModalEkatBtn');
                link.textContent = data.ekatalog;
                link.href = data.ekatalog;
                btn.href = data.ekatalog;
                ekatBox.hidden = false;
            } else {
                ekatBox.hidden = true;
            }

            const fieldsEl = document.getElementById('rsvModalFields');
            fieldsEl.innerHTML = (data.fields || []).map((f) =>
                `<div class="rsv-m-cell"><small>${esc(f.label)}</small><strong>${esc(f.value)}</strong></div>`
            ).join('');

            modal.classList.add('is-open');
            return;
        }

        if (event.target.closest('[data-close-rsv-modal]') || event.target === modal) {
            closeModal();
        }
    });

    // Searchable Select2-style filter dropdowns
    let closeActiveSelect = null;
    document.querySelectorAll('select[data-rsv-searchable]').forEach((select) => {
        if (select.dataset.rsvSelectReady === '1') return;
        select.dataset.rsvSelectReady = '1';

        const wrapper = document.createElement('div');
        wrapper.className = 'rsv-select2';
        const input = document.createElement('input');
        input.type = 'search';
        input.autocomplete = 'off';
        input.setAttribute('role', 'combobox');
        input.setAttribute('aria-autocomplete', 'list');
        input.setAttribute('aria-expanded', 'false');

        const labelText = select.closest('.rsv-field')?.querySelector('label')?.textContent?.trim();
        input.setAttribute('aria-label', labelText ? `Cari ${labelText}` : 'Cari pilihan');

        const menu = document.createElement('div');
        menu.className = 'rsv-select2-menu';
        menu.setAttribute('role', 'listbox');

        select.parentNode.insertBefore(wrapper, select);
        wrapper.append(input, select);
        document.body.append(menu);

        select.tabIndex = -1;
        select.setAttribute('aria-hidden', 'true');

        const items = Array.from(select.options).map((opt) => ({
            value: opt.value,
            label: opt.text.trim(),
            search: opt.text.trim().toLocaleLowerCase(),
        }));

        let activeIndex = -1;
        let visibleButtons = [];

        const syncDisplay = () => {
            const selected = select.options[select.selectedIndex];
            input.placeholder = items[0]?.label || 'Pilih...';
            input.value = selected && selected.value !== '' ? selected.text.trim() : '';
        };

        const positionMenu = () => {
            const rect = input.getBoundingClientRect();
            const spaceBelow = window.innerHeight - rect.bottom - 12;
            const maxH = 260;
            menu.style.left = `${Math.max(8, rect.left)}px`;
            menu.style.width = `${Math.min(Math.max(rect.width, 220), window.innerWidth - 16)}px`;
            if (spaceBelow < 160 && rect.top > 180) {
                menu.style.top = 'auto';
                menu.style.bottom = `${window.innerHeight - rect.top + 6}px`;
            } else {
                menu.style.bottom = 'auto';
                menu.style.top = `${rect.bottom + 6}px`;
                menu.style.maxHeight = `${Math.min(maxH, Math.max(120, spaceBelow))}px`;
            }
        };

        const closeMenu = () => {
            wrapper.classList.remove('is-open');
            menu.classList.remove('is-open');
            input.setAttribute('aria-expanded', 'false');
            activeIndex = -1;
            syncDisplay();
            if (closeActiveSelect === closeMenu) closeActiveSelect = null;
        };

        const renderOptions = (term = '') => {
            const q = term.trim().toLocaleLowerCase();
            menu.replaceChildren();
            visibleButtons = [];
            activeIndex = -1;

            const matches = items.filter((item) => !q || item.search.includes(q));
            if (!matches.length) {
                const empty = document.createElement('div');
                empty.className = 'rsv-select2-empty';
                empty.textContent = 'Pilihan tidak ditemukan';
                menu.append(empty);
                return;
            }

            matches.forEach((item) => {
                const btn = document.createElement('button');
                btn.type = 'button';
                btn.className = 'rsv-select2-option';
                btn.setAttribute('role', 'option');
                btn.setAttribute('aria-selected', select.value === item.value ? 'true' : 'false');
                btn.textContent = item.label;
                btn.addEventListener('mousedown', (e) => e.preventDefault());
                btn.addEventListener('click', () => {
                    select.value = item.value;
                    select.dispatchEvent(new Event('change', { bubbles: true }));
                    closeMenu();
                });
                menu.append(btn);
                visibleButtons.push(btn);
            });
        };

        const openMenu = () => {
            if (closeActiveSelect && closeActiveSelect !== closeMenu) closeActiveSelect();
            closeActiveSelect = closeMenu;
            wrapper.classList.add('is-open');
            menu.classList.add('is-open');
            input.setAttribute('aria-expanded', 'true');
            renderOptions('');
            positionMenu();
        };

        syncDisplay();

        input.addEventListener('focus', () => {
            openMenu();
            input.select();
        });
        input.addEventListener('click', () => {
            if (!wrapper.classList.contains('is-open')) openMenu();
        });
        input.addEventListener('input', () => {
            if (!wrapper.classList.contains('is-open')) openMenu();
            renderOptions(input.value);
            positionMenu();
        });
        input.addEventListener('keydown', (e) => {
            if (e.key === 'Escape') {
                closeMenu();
                input.blur();
            } else if (e.key === 'ArrowDown') {
                e.preventDefault();
                if (!wrapper.classList.contains('is-open')) openMenu();
                if (!visibleButtons.length) return;
                activeIndex = Math.min(visibleButtons.length - 1, activeIndex + 1);
                visibleButtons.forEach((b, idx) => b.classList.toggle('is-active', idx === activeIndex));
                visibleButtons[activeIndex]?.scrollIntoView({ block: 'nearest' });
            } else if (e.key === 'ArrowUp') {
                e.preventDefault();
                if (!visibleButtons.length) return;
                activeIndex = Math.max(0, activeIndex - 1);
                visibleButtons.forEach((b, idx) => b.classList.toggle('is-active', idx === activeIndex));
                visibleButtons[activeIndex]?.scrollIntoView({ block: 'nearest' });
            } else if (e.key === 'Enter' && wrapper.classList.contains('is-open')) {
                e.preventDefault();
                (visibleButtons[activeIndex] || visibleButtons[0])?.click();
            }
        });

        document.addEventListener('click', (e) => {
            if (!wrapper.contains(e.target) && !menu.contains(e.target) && wrapper.classList.contains('is-open')) {
                closeMenu();
            }
        });
        window.addEventListener('scroll', () => {
            if (wrapper.classList.contains('is-open')) positionMenu();
        }, true);
        window.addEventListener('resize', () => {
            if (wrapper.classList.contains('is-open')) positionMenu();
        });
    });

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape') {
            closeModal();
            closeDrawer();
        }
    });
});
</script>
@endpush
