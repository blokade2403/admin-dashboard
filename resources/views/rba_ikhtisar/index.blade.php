@extends('layouts.admin')
@section('title', 'Ikhtisar RBA')
@section('breadcrumb', 'Pelaporan / Ikhtisar RBA')
@section('content')
@php
    $sectionLabels = [
        'pendapatan' => 'Pendapatan',
        'belanja_operasi' => 'Belanja Operasi',
        'belanja_modal' => 'Belanja Modal',
        'penerimaan_pembiayaan' => 'Penerimaan Pembiayaan',
        'pengeluaran_pembiayaan' => 'Pengeluaran Pembiayaan',
        'ringkasan' => 'Ringkasan',
    ];
    $displayRows = collect($reportRows)->values();
    $rowCount = $displayRows->count();
    $unmappedCount = $unmappedCount ?? 0;
    $zeroCount = $displayRows->filter(fn ($row) => (float) $row['jumlah'] <= 0)->count();
    $zeroPct = $rowCount ? round($zeroCount / $rowCount * 100) : 0;

    $formatRpHtml = static function (float $amount): string {
        if (abs($amount) < 0.005) {
            return '<span class="rba-zero">Rp 0</span>';
        }

        $prefix = $amount < 0 ? '-Rp ' : 'Rp ';

        return $prefix . number_format(abs($amount), 0, ',', '.');
    };

    $formatRpPlain = static function (float $amount): string {
        $prefix = $amount < 0 ? '-Rp ' : 'Rp ';

        return $prefix . number_format(abs($amount), 0, ',', '.');
    };
@endphp

<div class="rba-page">
    <!-- Page Header -->
    <header class="rba-hero">
        <div class="rba-hero-main">
            <div>
                <span class="rba-eyebrow">LAPORAN PERENCANAAN</span>
                <h1>Ikhtisar RBA</h1>
                <p>Ringkasan target anggaran berdasarkan sumber dana dan realisasi tahun sebelumnya.</p>
            </div>
        </div>

        <div class="rba-hero-actions">
            <form method="get" action="{{ route('rba-ikhtisar.index') }}" class="rba-year-filters">
                <label>
                    <span>Tahun Anggaran</span>
                    <select name="tahun_anggaran_id" onchange="this.form.submit()">
                        @foreach($years as $option)
                            <option value="{{ $option->id }}" @selected($yearId === $option->id)>{{ $option->nama_tahun_anggaran }}</option>
                        @endforeach
                    </select>
                </label>
                <label>
                    <span>Realisasi Tahun</span>
                    <select name="realisasi_tahun_anggaran_id" onchange="this.form.submit()">
                        <option value="">Tanpa pembanding</option>
                        @foreach($years as $option)
                            <option value="{{ $option->id }}" @selected($realizationYearId === $option->id)>{{ $option->nama_tahun_anggaran }}</option>
                        @endforeach
                    </select>
                </label>
            </form>

            <button class="rba-btn-excel" type="button" id="exportRba">
                <svg aria-hidden="true"><use href="#icon-file-spreadsheet"/></svg>
                <span>Ekspor Excel</span>
            </button>

            <button class="rba-print" type="button" onclick="window.print()">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/>
                    <path d="M6 9V3a1 1 0 0 1 1-1h10a1 1 0 0 1 1 1v6"/>
                    <rect x="6" y="14" width="12" height="8" rx="1"/>
                </svg>
                <span>Cetak</span>
            </button>
        </div>
    </header>

    @if(session('success'))<div class="rba-alert success">{{ session('success') }}</div>@endif
    @if($errors->any())<div class="rba-alert error">{{ $errors->first() }}</div>@endif

    <!-- KPI Summary Cards (3 Columns) -->
    <section class="rba-metrics" aria-label="Ringkasan Ikhtisar RBA">
        <article class="rba-metric-card">
            <div class="rba-metric-top">
                <div>
                    <span class="rba-metric-label">Baris Ikhtisar Aktif</span>
                    <strong class="rba-metric-value">{{ number_format($rowCount) }}</strong>
                </div>
                <div class="rba-metric-icon is-blue" aria-hidden="true">
                    <svg><use href="#icon-list-check"/></svg>
                </div>
            </div>
            <p class="rba-metric-foot">
                <span class="rba-dot is-blue"></span>
                <span>Struktur laporan RBA</span>
            </p>
        </article>

        <article class="rba-metric-card">
            <div class="rba-metric-top">
                <div>
                    <span class="rba-metric-label">Tahun Anggaran</span>
                    <strong class="rba-metric-value">{{ $year?->nama_tahun_anggaran ?? '—' }}</strong>
                </div>
                <div class="rba-metric-icon is-purple" aria-hidden="true">
                    <svg><use href="#icon-calendar"/></svg>
                </div>
            </div>
            <p class="rba-metric-foot">
                <span class="rba-dot is-purple"></span>
                <span>{{ $year?->fase?->nama_fase ?? 'Penetapan' }}</span>
            </p>
        </article>

        <article class="rba-metric-card is-warning">
            <div class="rba-metric-top">
                <div>
                    <span class="rba-metric-label">Baris Belum Ada Usulan</span>
                    <strong class="rba-metric-value is-amber">{{ number_format($zeroCount) }}</strong>
                </div>
                <div class="rba-metric-icon is-amber" aria-hidden="true">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="m21.73 18-8-14a2 2 0 0 0-3.48 0l-8 14A2 2 0 0 0 4 21h16a2 2 0 0 0 1.73-3Z"/>
                        <path d="M12 9v4"/>
                        <path d="M12 17h.01"/>
                    </svg>
                </div>
            </div>
            <div class="rba-warning-progress">
                <div class="rba-warning-meta">
                    <span>Baris bernilai Rp 0 perlu ditinjau</span>
                    <strong>{{ $zeroPct }}%</strong>
                </div>
                <div class="rba-progress" role="progressbar" aria-valuenow="{{ $zeroPct }}" aria-valuemin="0" aria-valuemax="100">
                    <i style="width: {{ min(100, $zeroPct) }}%"></i>
                </div>
            </div>
        </article>
    </section>

    <!-- Main Table Card -->
    <section class="rba-table-card" id="rbaTableCard">
        <header class="rba-table-heading">
            <div>
                <h2>Ikhtisar Pendapatan dan Belanja</h2>
                <p>Klik baris mana saja untuk melihat rincian alokasi, sumber dana, dan catatan evaluasi.</p>
            </div>
            @if($canManage)
                <div class="rba-heading-actions">
                    <a class="rba-btn-soft-blue" href="{{ route('rba-ikhtisar.mappings') }}">
                        <svg aria-hidden="true"><use href="#icon-sliders"/></svg>
                        <span>Pemetaan RBA</span>
                    </a>
                    <button class="rba-primary" type="button" id="addRbaItem">
                        <svg aria-hidden="true"><use href="#icon-plus"/></svg>
                        <span>Tambah baris</span>
                    </button>
                </div>
            @endif
        </header>

        <!-- Toolbar -->
        <div class="rba-toolbar">
            <div class="rba-tabs" role="tablist" aria-label="Filter bagian ikhtisar">
                <button type="button" class="active" data-rba-section="all">Semua</button>
                <button type="button" data-rba-section="pendapatan">Pendapatan</button>
                <button type="button" data-rba-section="belanja">Belanja</button>
            </div>

            <div class="rba-toolbar-right">
                <label class="rba-search">
                    <svg aria-hidden="true"><use href="#icon-search"/></svg>
                    <input type="search" id="rbaSearch" placeholder="Cari kode atau uraian ikhtisar...">
                </label>

                <label class="rba-check">
                    <input id="hideZero" type="checkbox">
                    <span>Sembunyikan Rp 0</span>
                </label>

                <label class="rba-check">
                    <input id="compactRows" type="checkbox">
                    <span>Tampilan Ringkas</span>
                </label>

                <button class="rba-secondary rba-tree-btn" id="toggleRows" type="button">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="m7 15 5 5 5-5"/>
                        <path d="m7 9 5-5 5 5"/>
                    </svg>
                    <span id="toggleRowsText">Tutup Semua</span>
                </button>
            </div>
        </div>

        <!-- Hierarchical Collapsible Table -->
        <div class="rba-table-wrap">
            <table class="rba-table" data-can-manage="{{ $canManage ? '1' : '0' }}">
                <thead class="rba-thead-full">
                    <tr class="rba-head-top">
                        <th rowspan="2" class="rba-th-main">KODE &amp; URAIAN IKHTISAR</th>
                        <th colspan="3" class="group-target">TARGET ANGGARAN</th>
                        <th colspan="3" class="group-realization">REALISASI</th>
                        <th colspan="2" class="group-evaluation">EVALUASI</th>
                        @if($canManage)<th rowspan="2" class="rba-th-actions">AKSI</th>@endif
                    </tr>
                    <tr class="rba-head-sub">
                        <th class="numeric sub-target">BLUD</th>
                        <th class="numeric sub-target">NON BLUD</th>
                        <th class="numeric sub-target rba-col-divider">JUMLAH</th>
                        <th class="numeric sub-realization">BLUD</th>
                        <th class="numeric sub-realization">NON BLUD</th>
                        <th class="numeric sub-realization rba-col-divider">TOTAL</th>
                        <th class="numeric">SELISIH</th>
                        <th class="numeric rba-th-pct">% SELISIH</th>
                    </tr>
                </thead>
                <thead class="rba-thead-compact">
                    <tr>
                        <th class="rba-th-main">KODE &amp; URAIAN IKHTISAR</th>
                        <th class="numeric">JUMLAH TARGET</th>
                        <th class="numeric">TOTAL REALISASI</th>
                        <th class="numeric">SELISIH</th>
                        <th class="numeric rba-th-pct">% SELISIH</th>
                        @if($canManage)<th class="rba-th-actions">AKSI</th>@endif
                    </tr>
                </thead>
                <tbody>
                    @forelse($displayRows as $index => $reportRow)
                        @php
                            $item = $reportRow['item'];
                            $isHeader = $item->jenis_baris === 'header';
                            $isTotal = $item->jenis_baris === 'total';
                            $itemValues = $reportRow['values'];
                            $typeLabel = $sectionLabels[$item->section] ?? $item->section;
                            $nextReportRow = $displayRows->get($index + 1);
                            $nextItem = $nextReportRow['item'] ?? null;
                            $hasChildren = $item->jenis_baris === 'detail'
                                && $nextItem
                                && $nextItem->section === $item->section
                                && $nextItem->jenis_baris === 'detail'
                                && (int) $nextItem->level > (int) $item->level;

                            $targetTotal = (float) $reportRow['jumlah'];
                            $realTotal = (float) $reportRow['realisasi'];
                            $selisih = (float) $reportRow['selisih'];
                            $pct = $reportRow['persentase'];
                            $pctClass = 'is-neutral';
                            if ($pct !== null) {
                                if ($selisih >= 0) {
                                    $pctClass = 'is-positive';
                                } elseif ($pct >= -15) {
                                    $pctClass = 'is-warning';
                                } else {
                                    $pctClass = 'is-negative';
                                }
                            }
                            $canEditMapping = $canManage && $item->jenis_baris === 'detail' && $item->section !== 'ringkasan';
                        @endphp
                        <tr class="{{ $isHeader ? 'section-row' : ($isTotal ? 'total-row' : 'detail-row') }}"
                            data-row-id="{{ $item->id }}"
                            data-section="{{ $item->section }}"
                            data-section-label="{{ $typeLabel }}"
                            data-level="{{ (int) $item->level }}"
                            data-kind="{{ $item->jenis_baris }}"
                            data-has-children="{{ $hasChildren ? '1' : '0' }}"
                            data-amount="{{ $targetTotal }}"
                            data-realisasi-amount="{{ $realTotal }}"
                            data-code="{{ $item->kode_ikhtisar ?: '' }}"
                            data-name="{{ $item->nama_ikhtisar }}"
                            data-blud-fmt="{{ $formatRpPlain((float) $itemValues['BLUD']) }}"
                            data-non-blud-fmt="{{ $formatRpPlain((float) $itemValues['Non BLUD']) }}"
                            data-target-fmt="{{ $formatRpPlain($targetTotal) }}"
                            data-real-blud-fmt="{{ $formatRpPlain((float) $itemValues['realisasi_BLUD']) }}"
                            data-real-non-blud-fmt="{{ $formatRpPlain((float) $itemValues['realisasi_Non BLUD']) }}"
                            data-real-fmt="{{ $formatRpPlain($realTotal) }}"
                            data-selisih-fmt="{{ $formatRpPlain($selisih) }}"
                            data-selisih-positive="{{ $selisih >= 0 ? '1' : '0' }}"
                            data-pct="{{ $pct !== null ? number_format($pct, 1, ',', '.') . '%' : '—' }}"
                            data-ratio="{{ $targetTotal > 0 ? min(100, max(0, round(($realTotal / $targetTotal) * 100, 1))) : 0 }}"
                            data-mapping-url="{{ $canEditMapping ? route('rba-ikhtisar.mapping.edit', $item) : '' }}">
                            @if($isHeader)
                                <td colspan="9" class="rba-section-title">
                                    <div class="rba-name-inner">
                                        @if($item->kode_ikhtisar)
                                            <span class="rba-code-tag">{{ $item->kode_ikhtisar }}</span>
                                        @endif
                                        <span>{{ $item->nama_ikhtisar }}</span>
                                    </div>
                                </td>
                            @else
                                <td class="rba-name" style="--item-level:{{ min(4, (int) $item->level) }}">
                                    <div class="rba-name-inner">
                                        @if($hasChildren)
                                            <button type="button" class="rba-tree-toggle" aria-label="Buka atau tutup sub-baris" aria-expanded="true">
                                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                                    <path d="m6 9 6 6 6-6"/>
                                                </svg>
                                            </button>
                                        @else
                                            <span class="rba-tree-spacer" aria-hidden="true"></span>
                                        @endif
                                        @if($item->kode_ikhtisar)
                                            <span class="rba-code-tag">{{ $item->kode_ikhtisar }}</span>
                                        @endif
                                        <strong>{{ $item->nama_ikhtisar }}</strong>
                                    </div>
                                </td>
                                <td class="numeric col-breakdown">{!! $formatRpHtml((float) $itemValues['BLUD']) !!}</td>
                                <td class="numeric col-breakdown">{!! $formatRpHtml((float) $itemValues['Non BLUD']) !!}</td>
                                <td class="numeric rba-planned rba-col-divider">{!! $formatRpHtml($targetTotal) !!}</td>
                                <td class="numeric col-breakdown">{!! $formatRpHtml((float) $itemValues['realisasi_BLUD']) !!}</td>
                                <td class="numeric col-breakdown">{!! $formatRpHtml((float) $itemValues['realisasi_Non BLUD']) !!}</td>
                                <td class="numeric rba-planned rba-col-divider">{!! $formatRpHtml($realTotal) !!}</td>
                                <td class="numeric {{ $selisih >= 0 ? 'positive' : 'negative' }}">{!! $formatRpHtml($selisih) !!}</td>
                                <td class="numeric rba-pct-cell">
                                    @if($pct !== null)
                                        <span class="rba-pct-badge {{ $pctClass }}">{{ number_format($pct, 1, ',', '.') }}%</span>
                                    @else
                                        <span class="rba-zero">—</span>
                                    @endif
                                </td>
                            @endif

                            @if($canManage)
                                <td class="rba-actions">
                                    <div class="rba-row-actions">
                                        @if($canEditMapping)
                                            <a href="{{ route('rba-ikhtisar.mapping.edit', $item) }}" title="Pemetaan dan realisasi" aria-label="Pemetaan dan realisasi">
                                                <svg><use href="#icon-sliders"/></svg>
                                            </a>
                                        @endif
                                        <button type="button" class="edit-rba-item" title="Edit baris" aria-label="Edit baris"
                                            data-id="{{ $item->id }}"
                                            data-section="{{ $item->section }}"
                                            data-order="{{ $item->urutan }}"
                                            data-code="{{ $item->kode_ikhtisar }}"
                                            data-name="{{ $item->nama_ikhtisar }}"
                                            data-kind="{{ $item->jenis_baris }}"
                                            data-level="{{ $item->level }}">
                                            <svg><use href="#icon-edit"/></svg>
                                        </button>
                                        <form method="post" action="{{ route('rba-ikhtisar.items.destroy', $item) }}" onsubmit="return confirm('Nonaktifkan baris ini? Pemetaan dan histori realisasi akan tetap disimpan.')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" title="Nonaktifkan baris" aria-label="Nonaktifkan baris">
                                                <svg><use href="#icon-trash"/></svg>
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            @endif
                        </tr>
                    @empty
                        <tr class="rba-db-empty-row">
                            <td colspan="{{ $canManage ? 10 : 9 }}" class="rba-empty">Belum ada baris Ikhtisar RBA aktif.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <!-- Dynamic Filter Empty State -->
        <div id="rbaFilterEmpty" class="rba-filter-empty" hidden>
            <div class="rba-empty-icon" aria-hidden="true">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                    <polyline points="22 12 16 12 14 15 10 15 8 12 2 12"/>
                    <path d="M5.45 5.11 2 12v6a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2v-6l-3.45-6.89A2 2 0 0 0 16.76 4H7.24a2 2 0 0 0-1.79 1.11z"/>
                </svg>
            </div>
            <strong>Tidak ada baris yang ditampilkan</strong>
            <p>Coba ubah kata kunci pencarian atau matikan filter <b>Sembunyikan Rp 0</b>.</p>
        </div>

        <!-- Table Footer Legend -->
        <footer class="rba-table-footer">
            <div class="rba-legend">
                <span><i class="rba-dot is-emerald"></i> Tercapai / Surplus</span>
                <span><i class="rba-dot is-amber"></i> Mendekati Target</span>
                <span><i class="rba-dot is-rose"></i> Di Bawah Target</span>
            </div>
            <div class="rba-footer-meta">
                <span>Anggaran {{ $year?->nama_tahun_anggaran ?? 'belum dipilih' }}@if($realizationYear) · Pembanding {{ $realizationYear->nama_tahun_anggaran }}@endif</span>
                <strong id="rbaVisibleCount">Menampilkan {{ number_format($rowCount) }} baris</strong>
            </div>
        </footer>
    </section>

    <footer class="rba-page-footer">
        <p>si-penguin • BLUD Hospital Budgeting · Ikhtisar RBA</p>
        <p>Seluruh angka menggunakan format tabular untuk keterbacaan optimal.</p>
    </footer>
</div>

<!-- Slide-over Detail Drawer -->
<div class="rba-drawer-backdrop" id="rbaDetailDrawer" hidden>
    <aside class="rba-drawer" role="dialog" aria-modal="true" aria-labelledby="rbaDrawerTitle">
        <header class="rba-drawer-header">
            <div>
                <p id="rbaDrawerCode" class="rba-drawer-code">KODE</p>
                <h3 id="rbaDrawerTitle" class="rba-drawer-title">Uraian Ikhtisar</h3>
            </div>
            <button type="button" class="rba-drawer-close" data-close-drawer aria-label="Tutup rincian">
                <svg><use href="#icon-close"/></svg>
            </button>
        </header>
        <div id="rbaDrawerBody" class="rba-drawer-body"></div>
        <footer class="rba-drawer-footer">
            <a id="rbaDrawerMappingLink" href="#" class="rba-secondary" hidden>
                <svg aria-hidden="true"><use href="#icon-sliders"/></svg>
                <span>Atur Pemetaan</span>
            </a>
            <button type="button" class="rba-print rba-drawer-done" data-close-drawer>Tutup</button>
        </footer>
    </aside>
</div>

@if($canManage)
<div class="rba-modal-backdrop" id="rbaItemModal" @if($errors->any()) data-reopen="1" @else hidden @endif>
    <form class="rba-item-modal" id="rbaItemForm" method="post" action="{{ route('rba-ikhtisar.items.store') }}" data-update-template="{{ route('rba-ikhtisar.items.update', ['item' => '__ID__']) }}">
        <header>
            <span class="rba-modal-icon"><svg><use href="#icon-list-check"/></svg></span>
            <div>
                <h2 id="rbaModalTitle">Tambah baris Ikhtisar</h2>
                <p>Atur informasi dan posisi baris di laporan.</p>
            </div>
            <button type="button" data-close-rba-modal aria-label="Tutup">×</button>
        </header>
        @csrf
        <div id="rbaItemMethod"></div>
        <input type="hidden" name="editing_item_id" id="editingRbaItemId" value="{{ old('editing_item_id') }}">
        <div class="rba-modal-fields">
            <label>Bagian *
                <select name="section" required>
                    @foreach($sectionLabels as $key => $label)
                        <option value="{{ $key }}" @selected(old('section') === $key)>{{ $label }}</option>
                    @endforeach
                </select>
            </label>
            <label>Jenis baris *
                <select name="jenis_baris" required>
                    <option value="detail" @selected(old('jenis_baris', 'detail') === 'detail')>Detail</option>
                    <option value="header" @selected(old('jenis_baris') === 'header')>Header bagian</option>
                    <option value="total" @selected(old('jenis_baris') === 'total')>Baris total</option>
                </select>
            </label>
            <label>Kode
                <input name="kode_ikhtisar" maxlength="50" value="{{ old('kode_ikhtisar') }}" placeholder="Opsional">
            </label>
            <label>Urutan *
                <input type="number" name="urutan" min="0" max="65535" required value="{{ old('urutan') }}">
            </label>
            <label class="wide">Nama uraian *
                <input name="nama_ikhtisar" maxlength="500" required value="{{ old('nama_ikhtisar') }}">
            </label>
            <label>Level indentasi
                <input type="number" name="level" min="0" max="255" value="{{ old('level', 0) }}">
            </label>
        </div>
        <footer>
            <button type="button" class="rba-secondary" data-close-rba-modal>Batal</button>
            <button type="submit" class="rba-primary"><svg><use href="#icon-check"/></svg>Simpan baris</button>
        </footer>
    </form>
</div>
@endif
@endsection

@push('styles')
    @if (is_file(public_path('css/rba-ikhtisar.css')))
        <link rel="stylesheet" href="{{ asset('css/rba-ikhtisar.css') }}?v=20261222-1">
    @else
        <style>{!! file_get_contents(resource_path('css/rba-ikhtisar.css')) !!}</style>
    @endif
@endpush

@push('scripts')
    @if (is_file(public_path('js/rba-ikhtisar.js')))
        <script src="{{ asset('js/rba-ikhtisar.js') }}?v=20261222-1" defer></script>
    @endif
@endpush
