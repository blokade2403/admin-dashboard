@extends('layouts.admin')

@section('title', 'Laporan Realisasi Bulanan')
@section('breadcrumb', 'Dashboard / Laporan Realisasi Bulanan')

@section('content')
@php
    $currency = static fn ($amount): string => 'Rp ' . number_format((float) $amount, 0, ',', '.');
    $currencyHtml = static function ($amount): string {
        $val = (float) $amount;
        if (abs($val) < 0.005) {
            return '<span class="mrb-zero">Rp 0</span>';
        }
        $prefix = $val < 0 ? '-Rp ' : 'Rp ';
        return $prefix . number_format(abs($val), 0, ',', '.');
    };

    $annualRealization = (float) collect($monthTotals)->sum();
    $realizationPercent = $totalDpa > 0 ? ($annualRealization / $totalDpa * 100) : 0;
    $remainingDpa = max(0, (float) $totalDpa - $annualRealization);
    $programCount = $reportRows->where('level', 0)->count();

    $quarterTotals = [
        (float) ($monthTotals[1] ?? 0) + (float) ($monthTotals[2] ?? 0) + (float) ($monthTotals[3] ?? 0),
        (float) ($monthTotals[4] ?? 0) + (float) ($monthTotals[5] ?? 0) + (float) ($monthTotals[6] ?? 0),
        (float) ($monthTotals[7] ?? 0) + (float) ($monthTotals[8] ?? 0) + (float) ($monthTotals[9] ?? 0),
        (float) ($monthTotals[10] ?? 0) + (float) ($monthTotals[11] ?? 0) + (float) ($monthTotals[12] ?? 0),
    ];
    $semesterTotals = [
        array_sum(array_slice($monthTotals, 0, 6)),
        array_sum(array_slice($monthTotals, 6, 6)),
    ];
@endphp

<main class="mrb-page">
    <!-- Page Header Card -->
    <section class="mrb-surface mrb-hero">
        <div>
            <span class="mrb-eyebrow">Laporan Keuangan</span>
            <h1>Laporan Realisasi Bulanan</h1>
            <p class="mrb-hero-sub">Realisasi pembayaran per bulan dibandingkan dengan DPA dan struktur rekening belanja.</p>
        </div>

        <div class="mrb-hero-actions">
            <form class="mrb-filter-form" method="get" action="{{ route('monitoring-anggaran.laporan-bulanan') }}">
                <label>
                    <span>Tahun Anggaran</span>
                    <select name="tahun_anggaran_id" onchange="this.form.submit()">
                        @foreach($years as $yearOption)
                            @php
                                $optStatus = data_get($yearOption, 'status') === 'aktif'
                                    ? 'Aktif'
                                    : (data_get($yearOption, 'nama_fase') ?: 'Penetapan');
                            @endphp
                            <option value="{{ $yearOption->id }}" @selected((string) $yearId === (string) $yearOption->id)>
                                {{ $yearOption->nama_tahun_anggaran }} - {{ $optStatus }}
                            </option>
                        @endforeach
                    </select>
                </label>
                <button type="submit" class="mrb-btn is-primary">
                    <svg aria-hidden="true"><use href="#icon-check"/></svg>
                    <span>Terapkan</span>
                </button>
            </form>

            <button type="button" id="exportMonthlyCsv" class="mrb-btn is-excel" title="Ekspor Excel">
                <svg aria-hidden="true"><use href="#icon-file-spreadsheet"/></svg>
                <span>Ekspor Excel</span>
            </button>

            <button type="button" onclick="window.print()" class="mrb-btn" title="Cetak PDF">
                <svg viewBox="0 0 24 24" aria-hidden="true">
                    <path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/>
                    <path d="M6 9V3a1 1 0 0 1 1-1h10a1 1 0 0 1 1 1v6"/>
                    <rect x="6" y="14" width="12" height="8" rx="1"/>
                </svg>
                <span>Cetak PDF</span>
            </button>
        </div>
    </section>

    <!-- KPI Summary Cards (3 Columns) -->
    <section class="mrb-metrics" aria-label="Ringkasan laporan">
        <article class="mrb-surface mrb-kpi">
            <div class="mrb-kpi-top">
                <div>
                    <span class="mrb-kpi-label">Tahun Anggaran</span>
                    <strong class="mrb-kpi-val is-year">{{ $year?->nama_tahun_anggaran ?? 'Belum tersedia' }}</strong>
                </div>
                <div class="mrb-kpi-icon is-blue" aria-hidden="true">
                    <svg><use href="#icon-calendar"/></svg>
                </div>
            </div>
            @php
                $yearPhase = data_get($year, 'nama_fase');
                $yearStatus = data_get($year, 'status');
            @endphp
            <div class="mrb-kpi-foot is-start">
                <span class="mrb-dot"></span>
                <span>{{ $yearPhase ?: ($yearStatus === 'aktif' ? 'Perencanaan Aktif' : 'Penetapan Anggaran') }}{{ $yearStatus === 'aktif' ? ' · Aktif' : '' }}</span>
            </div>
        </article>

        <article class="mrb-surface mrb-kpi">
            <div class="mrb-kpi-top">
                <div>
                    <span class="mrb-kpi-label">Total DPA</span>
                    <strong class="mrb-kpi-val">{{ $currency($totalDpa) }}</strong>
                </div>
                <div class="mrb-kpi-icon is-indigo" aria-hidden="true">
                    <svg><use href="#icon-landmark"/></svg>
                </div>
            </div>
            <div class="mrb-kpi-foot">
                <span>Struktur aktif</span>
                <strong>{{ $programCount }} program utama</strong>
            </div>
        </article>

        <article class="mrb-surface mrb-kpi is-emerald">
            <div class="mrb-kpi-top">
                <div>
                    <span class="mrb-kpi-label">Total Realisasi Setahun</span>
                    <strong class="mrb-kpi-val is-emerald">{{ $currency($annualRealization) }}</strong>
                </div>
                <div class="mrb-kpi-icon is-emerald" aria-hidden="true">
                    <svg viewBox="0 0 24 24">
                        <polyline points="22 7 13.5 15.5 8.5 10.5 2 17"/>
                        <polyline points="16 7 22 7 22 13"/>
                    </svg>
                </div>
            </div>
            <div class="mrb-kpi-progress-wrap">
                <div class="mrb-kpi-progress-meta">
                    <strong>{{ number_format($realizationPercent, 2, ',', '.') }}% dari DPA</strong>
                    <span>Sisa: {{ $currency($remainingDpa) }}</span>
                </div>
                <div class="mrb-progress" role="progressbar" aria-valuenow="{{ round($realizationPercent) }}" aria-valuemin="0" aria-valuemax="100">
                    <i style="width: {{ min(100, max(0, $realizationPercent)) }}%"></i>
                </div>
            </div>
        </article>
    </section>

    <!-- Interactive Toolbar & Table Card -->
    <section class="mrb-surface mrb-table-card" id="mrbTableCard" data-mode="tahunan">
        <header class="mrb-card-head">
            <div>
                <h2>Realisasi per rekening belanja</h2>
                <p>Baris mengikuti jenjang program, kegiatan, subkegiatan, dan rekening. Klik baris untuk melihat grafik bulanan.</p>
            </div>
        </header>

        <div class="mrb-toolbar">
            <div class="mrb-mode-tabs" role="tablist" aria-label="Mode periode">
                <button type="button" class="active" data-mode="tahunan">Tahunan (12 Bulan)</button>
                <button type="button" data-mode="triwulan">Triwulan (Q1–Q4)</button>
                <button type="button" data-mode="semester">Semester (S1–S2)</button>
            </div>

            <div class="mrb-toolbar-right">
                <label class="mrb-search">
                    <svg aria-hidden="true"><use href="#icon-search"/></svg>
                    <input type="search" id="mrbSearch" placeholder="Cari kode atau nama rekening...">
                </label>

                <label class="mrb-check">
                    <input type="checkbox" id="mrbHideZero">
                    <span>Sembunyikan Rp 0</span>
                </label>

                <button type="button" id="mrbToggleAll" class="mrb-btn mrb-tree-btn">
                    <svg viewBox="0 0 24 24" aria-hidden="true">
                        <path d="m7 15 5 5 5-5"/>
                        <path d="m7 9 5-5 5 5"/>
                    </svg>
                    <span id="mrbToggleAllText">Collapse All</span>
                </button>
            </div>
        </div>

        <div class="mrb-table-wrap">
            <table class="mrb-table" id="mrbTable">
                <thead>
                    <tr>
                        <th class="sticky-col-left">Program / Rekening Belanja</th>
                        <th class="numeric is-dpa">DPA</th>
                        @foreach($months as $month)
                            <th class="numeric col-month">{{ $month }}</th>
                        @endforeach
                        <th class="numeric col-quarter">Triwulan 1 (Q1)</th>
                        <th class="numeric col-quarter">Triwulan 2 (Q2)</th>
                        <th class="numeric col-quarter">Triwulan 3 (Q3)</th>
                        <th class="numeric col-quarter">Triwulan 4 (Q4)</th>
                        <th class="numeric col-semester">Semester 1 (Jan–Jun)</th>
                        <th class="numeric col-semester">Semester 2 (Jul–Des)</th>
                        <th class="sticky-col-right">Total &amp; % Serapan</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($reportRows as $index => $row)
                        @php
                            $level = min(3, max(0, (int) ($row['level'] ?? 0)));
                            $label = trim((string) ($row['label'] ?? ''));
                            $parts = preg_split('/\s+/', $label, 2);
                            $code = $parts[0] ?? '';
                            $name = $parts[1] ?? $label;
                            if ($name === $label && ! preg_match('/[\d.]/', $code)) {
                                $code = '';
                            }

                            $nextRow = $reportRows->get($index + 1);
                            $hasChildren = $nextRow !== null && (int) ($nextRow['level'] ?? 0) > $level;

                            $serapan = [];
                            for ($m = 1; $m <= 12; $m++) {
                                $serapan[] = (float) ($row['serapan'][$m] ?? 0);
                            }
                            $qVals = [
                                $serapan[0] + $serapan[1] + $serapan[2],
                                $serapan[3] + $serapan[4] + $serapan[5],
                                $serapan[6] + $serapan[7] + $serapan[8],
                                $serapan[9] + $serapan[10] + $serapan[11],
                            ];
                            $sVals = [
                                array_sum(array_slice($serapan, 0, 6)),
                                array_sum(array_slice($serapan, 6, 6)),
                            ];
                            $rowDpa = (float) ($row['dpa'] ?? 0);
                            $rowTotal = array_sum($serapan);
                            $rowPct = $rowDpa > 0 ? ($rowTotal / $rowDpa * 100) : 0;
                            $pctClass = $rowTotal <= 0
                                ? 'is-zero'
                                : ($rowPct >= 85 ? 'is-high' : ($rowPct >= 50 ? 'is-mid' : 'is-low'));
                        @endphp
                        <tr class="mrb-row-level-{{ $level }}"
                            data-row-id="{{ $row['key'] ?? ('row-' . $index) }}"
                            data-level="{{ $level }}"
                            data-code="{{ $code }}"
                            data-name="{{ $name }}"
                            data-dpa="{{ $rowDpa }}"
                            data-total="{{ $rowTotal }}"
                            data-months="{{ json_encode($serapan) }}">
                            <td class="sticky-col-left mrb-name-cell">
                                <div class="mrb-name-inner">
                                    @if($hasChildren)
                                        <button type="button" class="mrb-tree-toggle" aria-label="Buka atau tutup rincian" aria-expanded="true">
                                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                                <path d="m6 9 6 6 6-6"/>
                                            </svg>
                                        </button>
                                    @else
                                        <span class="mrb-tree-spacer" aria-hidden="true"></span>
                                    @endif
                                    <div class="mrb-label-wrap">
                                        @if($code !== '')
                                            <span class="mrb-code">{{ $code }}</span>
                                        @endif
                                        <span>{{ $name }}</span>
                                    </div>
                                </div>
                            </td>
                            <td class="is-dpa">{{ $currency($rowDpa) }}</td>
                            @foreach($serapan as $mVal)
                                <td class="numeric col-month">{!! $currencyHtml($mVal) !!}</td>
                            @endforeach
                            @foreach($qVals as $qVal)
                                <td class="numeric col-quarter">{!! $currencyHtml($qVal) !!}</td>
                            @endforeach
                            @foreach($sVals as $sVal)
                                <td class="numeric col-semester">{!! $currencyHtml($sVal) !!}</td>
                            @endforeach
                            <td class="sticky-col-right">
                                <div class="mrb-total-wrap">
                                    <span class="mrb-total-val {{ $rowTotal <= 0 ? 'is-zero' : '' }}">{{ $currency($rowTotal) }}</span>
                                    <span class="mrb-pct-badge {{ $pctClass }}">{{ number_format($rowPct, 1, ',', '.') }}%</span>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="15" class="mrb-empty-db">Belum ada data DPA atau realisasi untuk tahun anggaran ini.</td>
                        </tr>
                    @endforelse
                </tbody>
                @if($reportRows->isNotEmpty())
                    <tfoot>
                        <tr>
                            <td class="sticky-col-left">Total Realisasi Bulanan</td>
                            <td class="is-dpa">{{ $currency($totalDpa) }}</td>
                            @for($m = 1; $m <= 12; $m++)
                                @php($mt = (float) ($monthTotals[$m] ?? 0))
                                <td class="col-month {{ $mt <= 0 ? 'is-muted' : 'is-emerald' }}">{{ $currency($mt) }}</td>
                            @endfor
                            @foreach($quarterTotals as $qt)
                                <td class="col-quarter {{ $qt <= 0 ? 'is-muted' : 'is-emerald' }}">{{ $currency($qt) }}</td>
                            @endforeach
                            @foreach($semesterTotals as $st)
                                <td class="col-semester {{ $st <= 0 ? 'is-muted' : 'is-emerald' }}">{{ $currency($st) }}</td>
                            @endforeach
                            <td class="sticky-col-right">
                                <div class="mrb-total-wrap">
                                    <span>{{ $currency($annualRealization) }}</span>
                                    <span class="mrb-foot-pct">{{ number_format($realizationPercent, 1, ',', '.') }}%</span>
                                </div>
                            </td>
                        </tr>
                    </tfoot>
                @endif
            </table>
        </div>

        <!-- Empty Filter State -->
        <div id="mrbEmptyState" class="mrb-empty-state" hidden>
            <div class="mrb-empty-icon" aria-hidden="true">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                    <polyline points="22 12 16 12 14 15 10 15 8 12 2 12"/>
                    <path d="M5.45 5.11 2 12v6a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2v-6l-3.45-6.89A2 2 0 0 0 16.76 4H7.24a2 2 0 0 0-1.79 1.11z"/>
                </svg>
            </div>
            <strong>Tidak ada baris yang ditampilkan</strong>
            <p>Coba ubah kata kunci pencarian atau matikan filter <b>Sembunyikan Rp 0</b>.</p>
        </div>

        <footer class="mrb-table-footer">
            <span>Total bulanan berasal dari transaksi pembayaran yang tanggalnya masuk dalam tahun kalender pada tahun anggaran terpilih.</span>
            <strong id="mrbRowCount">Menampilkan {{ number_format($reportRows->count()) }} baris</strong>
        </footer>
    </section>
</main>

<!-- Slide-Over Detail Drawer -->
<div class="mrb-drawer-backdrop" id="mrbDetailDrawer" hidden>
    <aside class="mrb-drawer" role="dialog" aria-modal="true" aria-labelledby="mrbDrawerTitle">
        <header class="mrb-drawer-header">
            <div>
                <span id="mrbDrawerKode" class="mrb-drawer-code">KODE</span>
                <h3 id="mrbDrawerTitle" class="mrb-drawer-title">Nama Rekening</h3>
            </div>
            <button type="button" class="mrb-drawer-close" data-close-mrb-drawer aria-label="Tutup rincian">
                <svg><use href="#icon-close"/></svg>
            </button>
        </header>
        <div id="mrbDrawerBody" class="mrb-drawer-body"></div>
        <footer class="mrb-drawer-footer">
            <button type="button" onclick="window.print()" class="mrb-btn">
                <svg aria-hidden="true"><use href="#icon-download"/></svg>
                <span>Cetak Rincian</span>
            </button>
            <button type="button" class="mrb-btn is-dark" data-close-mrb-drawer>Tutup</button>
        </footer>
    </aside>
</div>
@endsection

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/laporan-realisasi-bulanan.css') }}?v=20261224-1">
@endpush

@push('scripts')
    <script src="{{ asset('js/laporan-realisasi-bulanan.js') }}?v=20261224-1" defer></script>
@endpush
