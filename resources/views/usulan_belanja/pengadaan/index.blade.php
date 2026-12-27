@extends('layouts.admin')
@section('title', 'Daftar Pengadaan')
@section('breadcrumb', 'Pengadaan / Daftar Pengadaan')

@push('styles')
<style>
.pg-page {
    display: grid;
    gap: 18px;
    width: 100%;
    color: #1e293b;
}

/* Hero Card */
.pg-hero {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 16px;
    padding: 20px 24px;
    border: 1px solid #e2e8f0;
    border-radius: 16px;
    background: #fff;
    box-shadow: 0 4px 20px -2px rgba(15, 23, 42, 0.05), 0 2px 6px -1px rgba(15, 23, 42, 0.03);
}
.pg-hero-main {
    display: flex;
    align-items: flex-start;
    gap: 16px;
    min-width: 0;
}
.pg-hero-icon {
    flex: none;
    width: 48px;
    height: 48px;
    border-radius: 14px;
    background: #2563eb;
    color: #fff;
    display: grid;
    place-items: center;
    box-shadow: 0 6px 16px rgba(37, 99, 235, 0.24);
}
.pg-hero-icon svg {
    width: 24px;
    height: 24px;
    fill: none;
    stroke: currentColor;
    stroke-width: 1.9;
    stroke-linecap: round;
    stroke-linejoin: round;
}
.pg-hero-title-row {
    display: flex;
    align-items: center;
    flex-wrap: wrap;
    gap: 10px;
}
.pg-hero-title-row h1 {
    margin: 0;
    font-family: "Plus Jakarta Sans", Inter, "Segoe UI", sans-serif;
    font-size: 24px;
    font-weight: 800;
    letter-spacing: -0.03em;
    color: #0f172a;
    line-height: 1.2;
}
.pg-badge-warn {
    display: inline-flex;
    align-items: center;
    gap: 5px;
    padding: 4px 10px;
    border-radius: 999px;
    background: #fffbeb;
    color: #b45309;
    border: 1px solid #fde68a;
    font-size: 11px;
    font-weight: 700;
    white-space: nowrap;
}
.pg-badge-done {
    display: inline-flex;
    align-items: center;
    gap: 5px;
    padding: 4px 10px;
    border-radius: 999px;
    background: #ecfdf5;
    color: #047857;
    border: 1px solid #a7f3d0;
    font-size: 11px;
    font-weight: 700;
    white-space: nowrap;
}
.pg-hero-desc {
    margin: 5px 0 0;
    color: #64748b;
    font-size: 13px;
    line-height: 1.5;
}
.pg-hero-stat {
    flex: none;
    padding: 10px 14px;
    border-radius: 12px;
    background: #f8fafc;
    border: 1px solid #e2e8f0;
    font-size: 12px;
    font-weight: 600;
    color: #64748b;
    white-space: nowrap;
}
.pg-hero-stat strong {
    color: #0f172a;
    font-weight: 800;
    margin-left: 4px;
}

/* Search & Filter Bar */
.pg-toolbar {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
    padding: 16px 20px;
    border: 1px solid #e2e8f0;
    border-radius: 16px;
    background: #fff;
    box-shadow: 0 1px 3px 0 rgba(15, 23, 42, 0.04), 0 1px 2px -1px rgba(15, 23, 42, 0.04);
}
.pg-search {
    position: relative;
    flex: 1;
    min-width: 0;
}
.pg-search svg {
    position: absolute;
    left: 13px;
    top: 50%;
    transform: translateY(-50%);
    width: 16px;
    height: 16px;
    color: #94a3b8;
    fill: none;
    stroke: currentColor;
    stroke-width: 2;
    stroke-linecap: round;
    stroke-linejoin: round;
    pointer-events: none;
}
.pg-search input {
    width: 100%;
    height: 42px;
    padding: 0 14px 0 40px;
    border: 1px solid #e2e8f0;
    border-radius: 12px;
    background: #f8fafc;
    color: #0f172a;
    font: 500 13px Inter, "Segoe UI", sans-serif;
    outline: none;
    transition: border-color .15s, background-color .15s, box-shadow .15s;
}
.pg-search input::placeholder {
    color: #94a3b8;
}
.pg-search input:focus {
    background: #fff;
    border-color: #3b82f6;
    box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.16);
}
.pg-filter-select {
    height: 42px;
    min-width: 200px;
    padding: 0 14px;
    border: 1px solid #e2e8f0;
    border-radius: 12px;
    background: #fff;
    color: #334155;
    font: 600 13px Inter, "Segoe UI", sans-serif;
    outline: none;
    cursor: pointer;
    transition: border-color .15s, box-shadow .15s;
}
.pg-filter-select:focus {
    border-color: #3b82f6;
    box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.16);
}

/* Desktop Table Card */
.pg-table-card {
    overflow: hidden;
    border: 1px solid #e2e8f0;
    border-radius: 16px;
    background: #fff;
    box-shadow: 0 4px 20px -2px rgba(15, 23, 42, 0.05), 0 2px 6px -1px rgba(15, 23, 42, 0.03);
}
.pg-table-wrap {
    width: 100%;
    overflow-x: auto;
}
.pg-table {
    width: 100%;
    min-width: 860px;
    border-collapse: collapse;
    text-align: left;
}
.pg-table thead tr {
    background: #f8fafc;
    border-bottom: 1px solid #e2e8f0;
}
.pg-table th {
    padding: 13px 16px;
    color: #64748b;
    font-size: 11px;
    font-weight: 700;
    letter-spacing: 0.05em;
    text-transform: uppercase;
    white-space: nowrap;
}
.pg-table th:first-child { padding-left: 22px; width: 58px; }
.pg-table th:last-child { padding-right: 22px; text-align: right; }
.pg-table th.is-center { text-align: center; }

.pg-table tbody tr {
    border-top: 1px solid #f1f5f9;
    transition: background-color .15s;
}
.pg-table tbody tr:first-child {
    border-top: 0;
}
.pg-table tbody tr:hover {
    background: #f8fafc;
}
.pg-table td {
    padding: 15px 16px;
    color: #334155;
    font-size: 13px;
    vertical-align: middle;
}
.pg-table td:first-child {
    padding-left: 22px;
    font-weight: 700;
    color: #64748b;
}
.pg-table td:last-child {
    padding-right: 22px;
    text-align: right;
    white-space: nowrap;
}
.pg-table td.is-center { text-align: center; }

.pg-code {
    display: inline-flex;
    align-items: center;
    padding: 5px 10px;
    border-radius: 8px;
    background: #f1f5f9;
    color: #0f172a;
    font-size: 12px;
    font-weight: 800;
    letter-spacing: 0.01em;
}
.pg-subcode {
    display: block;
    margin-top: 4px;
    color: #94a3b8;
    font-size: 11px;
    font-weight: 500;
}
.pg-subkat {
    font-weight: 600;
    color: #1e293b;
    line-height: 1.4;
}
.pg-pengusul {
    font-weight: 500;
    color: #334155;
}

.pg-stage {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 5px 12px;
    border-radius: 999px;
    font-size: 11.5px;
    font-weight: 600;
    line-height: 1.3;
    border: 1px solid transparent;
}
.pg-stage svg {
    width: 14px;
    height: 14px;
    flex: none;
    fill: none;
    stroke: currentColor;
    stroke-width: 2;
    stroke-linecap: round;
    stroke-linejoin: round;
}
.pg-stage.is-pending {
    background: #fffbeb;
    color: #b45309;
    border-color: #fde68a;
}
.pg-stage.is-progress {
    background: #eff6ff;
    color: #1d4ed8;
    border-color: #bfdbfe;
}
.pg-stage.is-done {
    background: #ecfdf5;
    color: #047857;
    border-color: #a7f3d0;
}

.pg-item-count {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    min-width: 34px;
    padding: 4px 10px;
    border-radius: 8px;
    background: #eff6ff;
    color: #1d4ed8;
    font-size: 12px;
    font-weight: 800;
}

.pg-open-btn {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 8px 14px;
    border-radius: 10px;
    background: #2563eb;
    color: #fff;
    text-decoration: none;
    font-size: 12px;
    font-weight: 700;
    box-shadow: 0 2px 6px rgba(37, 99, 235, 0.22);
    transition: background-color .15s, transform .12s;
}
.pg-open-btn:hover {
    background: #1d4ed8;
    color: #fff;
    transform: translateY(-1px);
}
.pg-open-btn svg {
    width: 14px;
    height: 14px;
    fill: none;
    stroke: currentColor;
    stroke-width: 2;
    stroke-linecap: round;
    stroke-linejoin: round;
}

.pg-empty {
    padding: 42px 20px !important;
    text-align: center;
    color: #94a3b8 !important;
    font-size: 13px;
}

.pg-pagination {
    padding: 14px 20px;
    border-top: 1px solid #f1f5f9;
    background: #fafcff;
}

/* Mobile Card List */
.pg-mobile-list {
    display: none;
    gap: 12px;
}
.pg-mobile-card {
    padding: 16px;
    border: 1px solid #e2e8f0;
    border-radius: 16px;
    background: #fff;
    box-shadow: 0 1px 3px 0 rgba(15, 23, 42, 0.04);
    display: grid;
    gap: 12px;
}
.pg-mobile-top {
    display: flex;
    align-items: flex-start;
    justify-content: space-between;
    gap: 10px;
}
.pg-mobile-top h3 {
    margin: 8px 0 3px;
    font-size: 14px;
    font-weight: 700;
    color: #0f172a;
    line-height: 1.35;
}
.pg-mobile-top p {
    margin: 0;
    font-size: 12px;
    color: #64748b;
}
.pg-mobile-top p strong {
    color: #334155;
}
.pg-mobile-item-pill {
    flex: none;
    padding: 4px 10px;
    border-radius: 8px;
    background: #f1f5f9;
    color: #1e293b;
    font-size: 11px;
    font-weight: 800;
    white-space: nowrap;
}
.pg-mobile-stage {
    display: flex;
    align-items: center;
    gap: 8px;
    padding: 10px 12px;
    border-radius: 11px;
    font-size: 12px;
    font-weight: 600;
    border: 1px solid transparent;
}
.pg-mobile-stage svg {
    width: 15px;
    height: 15px;
    flex: none;
    fill: none;
    stroke: currentColor;
    stroke-width: 2;
    stroke-linecap: round;
    stroke-linejoin: round;
}
.pg-mobile-stage.is-pending { background: #fffbeb; color: #92400e; border-color: #fde68a; }
.pg-mobile-stage.is-progress { background: #eff6ff; color: #1e40af; border-color: #bfdbfe; }
.pg-mobile-stage.is-done { background: #ecfdf5; color: #065f46; border-color: #a7f3d0; }
.pg-mobile-card .pg-open-btn {
    width: 100%;
    justify-content: center;
    padding: 10px 14px;
}
.pg-mobile-empty {
    padding: 32px 18px;
    text-align: center;
    border: 1px dashed #cbd5e1;
    border-radius: 16px;
    background: #fff;
    color: #94a3b8;
    font-size: 13px;
}
.pg-hidden {
    display: none !important;
}

@media (max-width: 767px) {
    .pg-hero {
        flex-direction: column;
        align-items: flex-start;
        padding: 16px 18px;
    }
    .pg-hero-title-row h1 {
        font-size: 20px;
    }
    .pg-toolbar {
        flex-direction: column;
        align-items: stretch;
        padding: 14px;
    }
    .pg-filter-select {
        width: 100%;
        min-width: 0;
    }
    .pg-table-card {
        display: none;
    }
    .pg-mobile-list {
        display: grid;
    }
}
</style>
@endpush

@section('content')
@php
    $collection = method_exists($spjs, 'getCollection') ? $spjs->getCollection() : collect($spjs);
    $totalItemsCount = $collection->sum(fn ($item) => $item->details?->count() ?? 0);
    $actionSteps = ['input_pesanan', 'upload_foto', 'validasi_barang', 'input_bast', 'input_tukar_faktur', 'input_penyerahan_spj_admin'];
    $pendingActionCount = $collection->filter(fn ($item) => in_array($item->pengadaan_step, $actionSteps, true))->count();
    $uniqueStages = $collection->pluck('pengadaan_step')->filter()->unique()->values();
    $firstNumber = method_exists($spjs, 'firstItem') && $spjs->firstItem() ? $spjs->firstItem() : 1;
@endphp

<main class="pg-page">
    {{-- Hero Card --}}
    <section class="pg-hero">
        <div class="pg-hero-main">
            <div class="pg-hero-icon" aria-hidden="true">
                <svg viewBox="0 0 24 24">
                    <path d="M10 17h4V5H2v12h3"/>
                    <path d="M20 17h2v-3.34a4 4 0 0 0-1.17-2.83L19 9h-5v8h1"/>
                    <circle cx="7.5" cy="17.5" r="2.5"/>
                    <circle cx="17.5" cy="17.5" r="2.5"/>
                </svg>
            </div>
            <div>
                <div class="pg-hero-title-row">
                    <h1>Daftar Pengadaan</h1>
                    @if ($pendingActionCount > 0)
                        <span class="pg-badge-warn">{{ $pendingActionCount }} Perlu Tindak Lanjut</span>
                    @elseif ($collection->isNotEmpty())
                        <span class="pg-badge-done">Semua Terproses</span>
                    @endif
                </div>
                <p class="pg-hero-desc">
                    SPJ yang menunggu atau sedang diproses pada tahap pengadaan yang menjadi tanggung jawab Anda.
                </p>
            </div>
        </div>
        <div class="pg-hero-stat">
            Total Item: <strong>{{ number_format($totalItemsCount, 0, ',', '.') }} Item</strong>
        </div>
    </section>

    {{-- Search & Filter Bar --}}
    <section class="pg-toolbar" aria-label="Pencarian dan filter pengadaan">
        <div class="pg-search">
            <svg viewBox="0 0 24 24" aria-hidden="true">
                <circle cx="11" cy="11" r="7"/>
                <path d="m20 20-3.5-3.5"/>
            </svg>
            <input
                id="pgSearchInput"
                type="search"
                placeholder="Cari nomor SPJ, subkategori, atau pengusul..."
                autocomplete="off"
            >
        </div>
        <select id="pgStageFilter" class="pg-filter-select" aria-label="Filter tahap pengadaan">
            <option value="all">Semua tahap</option>
            @foreach ($uniqueStages as $stageKey)
                <option value="{{ $stageKey }}">{{ $steps[$stageKey] ?? $stageKey }}</option>
            @endforeach
        </select>
    </section>

    {{-- Desktop Table View --}}
    <section class="pg-table-card">
        <div class="pg-table-wrap">
            <table class="pg-table">
                <thead>
                    <tr>
                        <th>No.</th>
                        <th>No. SPJ</th>
                        <th>Subkategori</th>
                        <th>Pengusul</th>
                        <th>Tahap</th>
                        <th class="is-center">Item</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody id="pgDesktopBody">
                    @forelse ($spjs as $index => $spj)
                        @php
                            $usulan = $spj->usulanBelanja;
                            $rkbu = $usulan?->rkbu;
                            $subKategori = $rkbu?->subKategoriRkbu;
                            $spjCode = $spj->nomor_urut ?? $spj->id;
                            $noUsulan = $usulan?->no_usulan_belanja ?? $spj->no_usulan_belanja ?? '';
                            $subKatName = $subKategori?->nama_sub_kategori_rkbu ?? '—';
                            $pengusulName = $usulan?->pengusul?->nama ?? '—';
                            $stageKey = (string) ($spj->pengadaan_step ?? '');
                            $stageLabel = $steps[$stageKey] ?? ($stageKey !== '' ? $stageKey : 'Menunggu');
                            $stageClass = $stageKey === 'selesai'
                                ? 'is-done'
                                : (in_array($stageKey, $actionSteps, true) ? 'is-pending' : 'is-progress');
                            $itemCount = $spj->details?->count() ?? 0;
                            $searchBlob = mb_strtolower(trim($spjCode . ' ' . $noUsulan . ' ' . $subKatName . ' ' . $pengusulName . ' ' . $stageLabel));
                        @endphp
                        <tr class="pg-row" data-search="{{ $searchBlob }}" data-stage="{{ $stageKey }}">
                            <td>{{ $firstNumber + $loop->index }}</td>
                            <td>
                                <span class="pg-code">{{ $spjCode }}</span>
                                @if ($noUsulan !== '' && $noUsulan !== $spjCode)
                                    <span class="pg-subcode">{{ $noUsulan }}</span>
                                @endif
                            </td>
                            <td class="pg-subkat">{{ $subKatName }}</td>
                            <td class="pg-pengusul">{{ $pengusulName }}</td>
                            <td>
                                <span class="pg-stage {{ $stageClass }}">
                                    @if ($stageClass === 'is-done')
                                        <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="m9 12 2 2 4-4"/></svg>
                                    @elseif ($stageKey === 'upload_foto')
                                        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M14.5 4h-5L7 7H4a2 2 0 0 0-2 2v9a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2V9a2 2 0 0 0-2-2h-3l-2.5-3Z"/><circle cx="12" cy="13" r="3"/></svg>
                                    @else
                                        <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg>
                                    @endif
                                    <span>{{ $stageLabel }}</span>
                                </span>
                            </td>
                            <td class="is-center">
                                <span class="pg-item-count">{{ $itemCount }}</span>
                            </td>
                            <td>
                                <a class="pg-open-btn" href="{{ route('usulan-belanja.pengadaan.show', $spj->id) }}">
                                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M2 12s3-7 10-7 10 7 10 7-3 7-10 7-10-7-10-7Z"/><circle cx="12" cy="12" r="3"/></svg>
                                    <span>Buka SPJ</span>
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr id="pgStaticEmpty">
                            <td class="pg-empty" colspan="7">Tidak ada data pengadaan yang menunggu tindakan Anda.</td>
                        </tr>
                    @endforelse
                    <tr id="pgFilterEmpty" class="pg-hidden">
                        <td class="pg-empty" colspan="7">Tidak ada data pengadaan yang sesuai dengan pencarian atau filter.</td>
                    </tr>
                </tbody>
            </table>
        </div>
        @if (method_exists($spjs, 'links') && $spjs->hasPages())
            <div class="pg-pagination">{{ $spjs->links() }}</div>
        @endif
    </section>

    {{-- Mobile Card View --}}
    <section class="pg-mobile-list" id="pgMobileList">
        @forelse ($spjs as $spj)
            @php
                $usulan = $spj->usulanBelanja;
                $rkbu = $usulan?->rkbu;
                $subKategori = $rkbu?->subKategoriRkbu;
                $spjCode = $spj->nomor_urut ?? $spj->id;
                $noUsulan = $usulan?->no_usulan_belanja ?? $spj->no_usulan_belanja ?? '';
                $subKatName = $subKategori?->nama_sub_kategori_rkbu ?? '—';
                $pengusulName = $usulan?->pengusul?->nama ?? '—';
                $stageKey = (string) ($spj->pengadaan_step ?? '');
                $stageLabel = $steps[$stageKey] ?? ($stageKey !== '' ? $stageKey : 'Menunggu');
                $stageClass = $stageKey === 'selesai'
                    ? 'is-done'
                    : (in_array($stageKey, $actionSteps, true) ? 'is-pending' : 'is-progress');
                $itemCount = $spj->details?->count() ?? 0;
                $searchBlob = mb_strtolower(trim($spjCode . ' ' . $noUsulan . ' ' . $subKatName . ' ' . $pengusulName . ' ' . $stageLabel));
            @endphp
            <article class="pg-mobile-card pg-row-mobile" data-search="{{ $searchBlob }}" data-stage="{{ $stageKey }}">
                <div class="pg-mobile-top">
                    <div style="min-width:0">
                        <span class="pg-code">{{ $spjCode }}</span>
                        <h3>{{ $subKatName }}</h3>
                        <p>Pengusul: <strong>{{ $pengusulName }}</strong></p>
                    </div>
                    <span class="pg-mobile-item-pill">{{ $itemCount }} Item</span>
                </div>
                <div class="pg-mobile-stage {{ $stageClass }}">
                    @if ($stageClass === 'is-done')
                        <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="m9 12 2 2 4-4"/></svg>
                    @elseif ($stageKey === 'upload_foto')
                        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M14.5 4h-5L7 7H4a2 2 0 0 0-2 2v9a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2V9a2 2 0 0 0-2-2h-3l-2.5-3Z"/><circle cx="12" cy="13" r="3"/></svg>
                    @else
                        <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg>
                    @endif
                    <span>{{ $stageLabel }}</span>
                </div>
                <a class="pg-open-btn" href="{{ route('usulan-belanja.pengadaan.show', $spj->id) }}">
                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M2 12s3-7 10-7 10 7 10 7-3 7-10 7-10-7-10-7Z"/><circle cx="12" cy="12" r="3"/></svg>
                    <span>Buka SPJ</span>
                </a>
            </article>
        @empty
            <div class="pg-mobile-empty">Tidak ada data pengadaan yang menunggu tindakan Anda.</div>
        @endforelse
        <div id="pgMobileFilterEmpty" class="pg-mobile-empty pg-hidden">Tidak ada data pengadaan yang sesuai dengan pencarian atau filter.</div>
    </section>
</main>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const searchInput = document.getElementById('pgSearchInput');
    const stageFilter = document.getElementById('pgStageFilter');
    const desktopRows = Array.from(document.querySelectorAll('.pg-row'));
    const mobileCards = Array.from(document.querySelectorAll('.pg-row-mobile'));
    const desktopEmpty = document.getElementById('pgFilterEmpty');
    const mobileEmpty = document.getElementById('pgMobileFilterEmpty');

    const applyFilter = () => {
        const query = (searchInput?.value || '').trim().toLowerCase();
        const stage = stageFilter?.value || 'all';
        let visibleDesktop = 0;
        let visibleMobile = 0;

        desktopRows.forEach((row) => {
            const matchQ = !query || (row.dataset.search || '').includes(query);
            const matchStage = stage === 'all' || row.dataset.stage === stage;
            const show = matchQ && matchStage;
            row.classList.toggle('pg-hidden', !show);
            if (show) visibleDesktop++;
        });

        mobileCards.forEach((card) => {
            const matchQ = !query || (card.dataset.search || '').includes(query);
            const matchStage = stage === 'all' || card.dataset.stage === stage;
            const show = matchQ && matchStage;
            card.classList.toggle('pg-hidden', !show);
            if (show) visibleMobile++;
        });

        if (desktopEmpty && desktopRows.length > 0) {
            desktopEmpty.classList.toggle('pg-hidden', visibleDesktop > 0);
        }
        if (mobileEmpty && mobileCards.length > 0) {
            mobileEmpty.classList.toggle('pg-hidden', visibleMobile > 0);
        }
    };

    searchInput?.addEventListener('input', applyFilter);
    stageFilter?.addEventListener('change', applyFilter);
});
</script>
@endpush
