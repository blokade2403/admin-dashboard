@extends('layouts.admin')

@section('title', $source ? 'Monitoring Anggaran ' . $source : 'Monitoring Keseluruhan Anggaran')
@section('breadcrumb', $source === 'BLUD' ? 'Dashboard / Monitoring Realisasi (BLUD)' : 'Dashboard / Monitoring Anggaran')

@section('content')
@php
    $currency = static fn ($amount): string => 'Rp ' . number_format((float) $amount, 0, ',', '.');
    $numFmt = static fn ($amount): string => number_format((float) $amount, 0, ',', '.');
    $isBlud = $source === 'BLUD';
    $title = $isBlud ? 'Monitoring Anggaran BLUD' : ($source ? 'Monitoring Anggaran ' . $source : 'Monitoring Keseluruhan Anggaran');

    $totalPagu = (float) ($summary['anggaran'] ?? 0);
    $pctOf = static fn ($val) => $totalPagu > 0 ? min(100, max(0, ((float) $val / $totalPagu) * 100)) : 0;

    $cards = [
        [
            'label' => 'Total Pagu',
            'value' => $totalPagu,
            'pct' => $totalPagu > 0 ? 100.0 : 0.0,
            'sub' => $totalPagu > 0 ? '100% pagu tersedia' : '0,00% pagu tersedia',
            'tone' => 'is-royal',
            'icon' => '#icon-wallet',
            'isEmerald' => false,
        ],
        [
            'label' => 'Dalam Usulan',
            'value' => (float) ($summary['usulan'] ?? 0),
            'pct' => $pctOf($summary['usulan'] ?? 0),
            'sub' => number_format($pctOf($summary['usulan'] ?? 0), 2, ',', '.') . '% dari pagu',
            'tone' => 'is-indigo',
            'icon' => '#icon-file-chart',
            'isEmerald' => false,
        ],
        [
            'label' => 'Tahap Pengadaan',
            'value' => (float) ($summary['pengadaan'] ?? 0),
            'pct' => $pctOf($summary['pengadaan'] ?? 0),
            'sub' => number_format($pctOf($summary['pengadaan'] ?? 0), 2, ',', '.') . '% dari pagu',
            'tone' => 'is-amber',
            'icon' => '#icon-bag',
            'isEmerald' => false,
        ],
        [
            'label' => 'Tahap Keuangan',
            'value' => (float) ($summary['keuangan'] ?? 0),
            'pct' => $pctOf($summary['keuangan'] ?? 0),
            'sub' => number_format($pctOf($summary['keuangan'] ?? 0), 2, ',', '.') . '% dari pagu',
            'tone' => 'is-sky',
            'icon' => '#icon-receipt',
            'isEmerald' => false,
        ],
        [
            'label' => 'Realisasi',
            'value' => (float) ($summary['realisasi'] ?? 0),
            'pct' => (float) ($summary['persentase'] ?? 0),
            'sub' => number_format((float) ($summary['persentase'] ?? 0), 2, ',', '.') . '% dari pagu',
            'tone' => 'is-emerald',
            'icon' => '#icon-badge-check',
            'isEmerald' => true,
        ],
    ];

    $ledgerCollection = collect($ledgerRows)->values();
    $minLedgerLevel = $ledgerCollection->isNotEmpty()
        ? (int) $ledgerCollection->min(fn ($row) => (int) ($row['level'] ?? 0))
        : 0;
    $hasLedgerHierarchy = $ledgerCollection->contains(
        fn ($row) => (int) ($row['level'] ?? 0) > $minLedgerLevel
    );
    $activeYearText = $year ? ($year->nama_tahun_anggaran . ($year->status === 'aktif' ? ' - Aktif' : '')) : 'Belum tersedia';
@endphp

<main class="ma-page">
    <!-- Header Halaman & Filter Tahun Anggaran -->
    <section class="ma-card ma-hero">
        <div>
            <span class="ma-eyebrow">Perencanaan dan Realisasi</span>
            <h1>{{ $title }}</h1>
            <p>Pantau pagu, usulan belanja, proses pengadaan, dan realisasi untuk tahun anggaran terpilih.</p>
        </div>

        <form class="ma-filter-form" method="get" action="{{ request()->url() }}">
            <label>
                Tahun Anggaran
                <span class="ma-select-wrap">
                    <select name="tahun_anggaran_id" onchange="this.form.submit()">
                        @foreach($years as $yearOption)
                            <option value="{{ $yearOption->id }}" @selected((string) $yearId === (string) $yearOption->id)>
                                {{ $yearOption->nama_tahun_anggaran }}{{ $yearOption->status === 'aktif' ? ' - Aktif' : '' }}
                            </option>
                        @endforeach
                    </select>
                    <svg class="ma-select-chevron" aria-hidden="true"><use href="#icon-chevron-down"/></svg>
                </span>
            </label>
            <button type="submit" class="ma-btn is-primary">Terapkan</button>
            @if($yearId)
                <a class="ma-btn" href="{{ request()->url() }}">Reset</a>
            @endif
        </form>
    </section>

    <!-- Tab Pill Switcher: Keseluruhan & BLUD -->
    <div class="ma-switch-row">
        <nav class="ma-pills" role="tablist" aria-label="Jenis monitoring">
            <a class="{{ $source === null ? 'active' : '' }}" href="{{ route('monitoring-anggaran.keseluruhan', request()->query()) }}" role="tab">Keseluruhan</a>
            <a class="{{ $source === 'BLUD' ? 'active' : '' }}" href="{{ route('monitoring-anggaran.blud', request()->query()) }}" role="tab">BLUD</a>
        </nav>

        <span class="ma-active-info">
            <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="10"/><path d="M12 16v-4M12 8h.01"/></svg>
            Menampilkan data TA <strong>{{ $activeYearText }}</strong>
        </span>
    </div>

    <!-- 5 Kartu KPI Modern dengan Tabular-Nums & Progress Bar -->
    <section class="ma-kpis" aria-label="Ringkasan anggaran">
        @foreach($cards as $card)
            <article class="ma-kpi {{ $card['isEmerald'] ? 'is-emerald' : '' }}">
                <div class="ma-kpi-top">
                    <span class="ma-kpi-label">{{ $card['label'] }}</span>
                    <div class="ma-kpi-icon {{ $card['tone'] }}" aria-hidden="true">
                        <svg><use href="{{ $card['icon'] }}"/></svg>
                    </div>
                </div>
                <div class="ma-kpi-body">
                    <p class="ma-kpi-val">{{ $currency($card['value']) }}</p>
                    <div class="ma-kpi-track">
                        <i class="{{ $card['tone'] }}" style="width: {{ min(100, max(0, $card['pct'])) }}%"></i>
                    </div>
                    <p class="ma-kpi-sub">{{ $card['sub'] }}</p>
                </div>
            </article>
        @endforeach
    </section>

    <!-- Tabel Breakdown Anggaran (Tree-Table Interaktif) -->
    <section class="ma-card ma-panel">
        <header class="ma-panel-head">
            <div>
                <h2>{{ $isBlud ? 'Breakdown Anggaran BLUD per Sub Kategori RKBU' : 'Rincian per rekening belanja' }}</h2>
                <p>Sisa pagu: <strong>{{ $currency($summary['sisa'] ?? 0) }}</strong></p>
            </div>
            <span class="ma-row-badge" id="maRowBadgeCount">Menampilkan {{ number_format($ledgerCollection->count()) }} baris</span>
        </header>

        <div class="ma-toolbar">
            <div class="ma-toolbar-left">
                <label class="ma-search">
                    <svg aria-hidden="true"><use href="#icon-search"/></svg>
                    <input type="search" id="maSearchInput" placeholder="Cari kode atau nama kegiatan / sub kategori...">
                </label>
                <label class="ma-check">
                    <input type="checkbox" id="maHideZero">
                    <span>Sembunyikan Anggaran 0</span>
                </label>
            </div>
            <div class="ma-toolbar-actions">
                <button type="button" id="maExpandAll" class="ma-btn-sm">Buka Semua</button>
                <button type="button" id="maCollapseAll" class="ma-btn-sm">Tutup Semua</button>
            </div>
        </div>

        <div class="ma-table-wrap custom-scrollbar">
            <table class="ma-table" id="maBreakdownTable">
                <thead>
                    <tr>
                        <th class="col-hash">#</th>
                        <th>Kode Rek. Belanja / Kegiatan</th>
                        <th class="numeric">Anggaran</th>
                        @if($isBlud)
                            <th class="numeric">Proses Pengadaan</th>
                            <th class="numeric">SPJ di Keuangan</th>
                        @else
                            <th class="numeric">Usulan</th>
                            <th class="numeric">Pengadaan</th>
                            <th class="numeric">Keuangan</th>
                        @endif
                        <th class="numeric">Realisasi</th>
                        <th class="numeric">Sisa</th>
                        <th class="numeric col-pct">%</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($ledgerCollection as $index => $row)
                        @php
                            $rawLevel = (int) ($row['level'] ?? 0);
                            $level = $hasLedgerHierarchy ? min(3, max(0, $rawLevel - $minLedgerLevel)) : 0;
                            $nextRow = $ledgerCollection->get($index + 1);
                            $hasChildren = $hasLedgerHierarchy && $nextRow !== null && (int) ($nextRow['level'] ?? 0) > $rawLevel;
                            $code = rtrim((string) ($row['kode'] ?? ''), '.');
                            $name = (string) ($row['nama'] ?? '');
                            $anggaran = (float) ($row['anggaran'] ?? 0);
                            $usulan = (float) ($row['usulan'] ?? 0);
                            $pengadaan = (float) ($row['pengadaan'] ?? 0);
                            $prosesPengadaan = $usulan + $pengadaan;
                            $keuangan = (float) ($row['keuangan'] ?? 0);
                            $realisasi = (float) ($row['realisasi'] ?? 0);
                            $sisa = (float) ($row['sisa'] ?? 0);
                            $pct = (float) ($row['persentase'] ?? 0);
                        @endphp
                        <tr class="{{ $hasLedgerHierarchy ? 'ma-row-level-' . $level : 'ma-row-flat' }}"
                            data-row-idx="{{ $index }}"
                            data-level="{{ $level }}"
                            data-code="{{ $code }}"
                            data-name="{{ $name }}"
                            data-anggaran="{{ $anggaran }}">
                            <td class="col-hash">
                                @if($hasChildren)
                                    <button type="button" class="ma-tree-toggle" aria-label="Toggle baris" aria-expanded="true">
                                        <svg><use href="#icon-chevron-down"/></svg>
                                    </button>
                                @else
                                    <span class="ma-leaf-dot-wrap" aria-hidden="true"><span class="ma-leaf-dot"></span></span>
                                @endif
                            </td>
                            <td>
                                <div class="ma-name-cell {{ $hasLedgerHierarchy && $level > 0 ? 'ma-tree-guide' : '' }}">
                                    @if($code !== '')
                                        <span class="ma-code">{{ $code }}</span>
                                    @endif
                                    <span class="ma-title">{{ $name }}</span>
                                </div>
                            </td>
                            <td class="numeric ma-num-budget">{{ $numFmt($anggaran) }}</td>
                            @if($isBlud)
                                <td class="numeric {{ $prosesPengadaan > 0 ? 'ma-num-active' : 'ma-num-muted' }}"
                                    title="Usulan: {{ $currency($usulan) }} | Pengadaan: {{ $currency($pengadaan) }}">
                                    {{ $numFmt($prosesPengadaan) }}
                                </td>
                                <td class="numeric {{ $keuangan > 0 ? 'ma-num-active' : 'ma-num-muted' }}">{{ $numFmt($keuangan) }}</td>
                            @else
                                <td class="numeric {{ $usulan > 0 ? 'ma-num-active' : 'ma-num-muted' }}">{{ $numFmt($usulan) }}</td>
                                <td class="numeric {{ $pengadaan > 0 ? 'ma-num-active' : 'ma-num-muted' }}">{{ $numFmt($pengadaan) }}</td>
                                <td class="numeric {{ $keuangan > 0 ? 'ma-num-active' : 'ma-num-muted' }}">{{ $numFmt($keuangan) }}</td>
                            @endif
                            <td class="numeric {{ $realisasi > 0 ? 'ma-num-active' : 'ma-num-muted' }}">{{ $numFmt($realisasi) }}</td>
                            <td class="numeric ma-num-sisa">{{ $numFmt($sisa) }}</td>
                            <td class="numeric col-pct">
                                <div class="ma-pct-cell">
                                    <span class="ma-pct-text">{{ number_format($pct, 2, ',', '.') }}%</span>
                                    <div class="ma-pct-bar">
                                        <i style="width: {{ min(100, max(0, $pct)) }}%"></i>
                                    </div>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td class="ma-empty-cell" colspan="{{ $isBlud ? 8 : 9 }}">
                                Belum ada data anggaran untuk tahun dan sumber dana ini.
                            </td>
                        </tr>
                    @endforelse
                    @if($ledgerCollection->isNotEmpty())
                        <tr id="maFilterEmptyRow" hidden>
                            <td class="ma-empty-cell" colspan="{{ $isBlud ? 8 : 9 }}">
                                Tidak ada data rekening atau kegiatan yang cocok dengan filter pencarian.
                            </td>
                        </tr>
                    @endif
                </tbody>
                @if($ledgerCollection->isNotEmpty())
                    <tfoot>
                        <tr>
                            <td class="col-total-label" colspan="2">TOTAL KESELURUHAN</td>
                            <td>{{ $numFmt($summary['anggaran'] ?? 0) }}</td>
                            @if($isBlud)
                                <td class="is-muted">{{ $numFmt(($summary['usulan'] ?? 0) + ($summary['pengadaan'] ?? 0)) }}</td>
                                <td class="is-muted">{{ $numFmt($summary['keuangan'] ?? 0) }}</td>
                            @else
                                <td class="is-muted">{{ $numFmt($summary['usulan'] ?? 0) }}</td>
                                <td class="is-muted">{{ $numFmt($summary['pengadaan'] ?? 0) }}</td>
                                <td class="is-muted">{{ $numFmt($summary['keuangan'] ?? 0) }}</td>
                            @endif
                            <td class="is-muted">{{ $numFmt($summary['realisasi'] ?? 0) }}</td>
                            <td class="is-emerald">{{ $numFmt($summary['sisa'] ?? 0) }}</td>
                            <td class="col-pct">{{ number_format((float) ($summary['persentase'] ?? 0), 2, ',', '.') }}%</td>
                        </tr>
                    </tfoot>
                @endif
            </table>
        </div>

        <footer class="ma-foot-note">
            <span>Angka usulan, pengadaan, keuangan, dan realisasi berasal dari transaksi belanja yang tercatat pada tahun terpilih.</span>
            <strong id="maFooterRowCount">Menampilkan {{ number_format($ledgerCollection->count()) }} baris</strong>
        </footer>
    </section>

    <!-- Ringkasan per Program dan Rekening -->
    <section class="ma-card ma-panel">
        <header class="ma-panel-head">
            <div>
                <h2>Ringkasan per program dan rekening</h2>
                <p>Nilai aktivitas dikelompokkan mengikuti struktur program, kegiatan, dan subkegiatan.</p>
            </div>
        </header>

        <div class="ma-table-wrap custom-scrollbar">
            <table class="ma-table">
                <thead>
                    <tr>
                        <th style="padding-left:20px;">Program / Kegiatan / Rekening</th>
                        <th class="numeric">Anggaran</th>
                        <th class="numeric">Usulan</th>
                        <th class="numeric">Pengadaan</th>
                        <th class="numeric">Keuangan</th>
                        <th class="numeric">Realisasi</th>
                        <th class="numeric col-pct">Serapan</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($programRows as $pIdx => $row)
                        @php
                            $pLevel = min(3, max(0, (int) ($row['level'] ?? 0)));
                            $pLabel = trim((string) ($row['label'] ?? ''));
                            $pParts = preg_split('/\s+/', $pLabel, 2);
                            $pCode = $pParts[0] ?? '';
                            $pName = $pParts[1] ?? $pLabel;
                            if ($pName === $pLabel && ! preg_match('/[\d.]/', $pCode)) {
                                $pCode = '';
                            }
                            $pAnggaran = (float) ($row['anggaran'] ?? 0);
                            $pUsulan = (float) ($row['usulan'] ?? 0);
                            $pPengadaan = (float) ($row['pengadaan'] ?? 0);
                            $pKeuangan = (float) ($row['keuangan'] ?? 0);
                            $pRealisasi = (float) ($row['realisasi'] ?? 0);
                            $pPct = (float) ($row['persentase'] ?? 0);
                        @endphp
                        <tr class="ma-program-row-{{ $pLevel }}">
                            <td>
                                <div class="ma-program-name">
                                    @if($pLevel === 3)
                                        <span class="ma-program-dot {{ ($pIdx % 2 === 1) ? 'is-emerald' : '' }}" aria-hidden="true"></span>
                                        @if($pCode !== '')<span class="ma-program-mono">{{ $pCode }}</span>@endif
                                    @else
                                        @if($pCode !== '')<span class="ma-program-badge">{{ $pCode }}</span>@endif
                                    @endif
                                    <span class="ma-program-title">{{ $pName }}</span>
                                </div>
                            </td>
                            <td class="numeric ma-num-budget">{{ $numFmt($pAnggaran) }}</td>
                            <td class="numeric {{ $pUsulan > 0 ? 'ma-num-active' : 'ma-num-muted' }}">{{ $numFmt($pUsulan) }}</td>
                            <td class="numeric {{ $pPengadaan > 0 ? 'ma-num-active' : 'ma-num-muted' }}">{{ $numFmt($pPengadaan) }}</td>
                            <td class="numeric {{ $pKeuangan > 0 ? 'ma-num-active' : 'ma-num-muted' }}">{{ $numFmt($pKeuangan) }}</td>
                            <td class="numeric {{ $pRealisasi > 0 ? 'ma-num-active' : 'ma-num-muted' }}">{{ $numFmt($pRealisasi) }}</td>
                            <td class="numeric col-pct">{{ number_format($pPct, 2, ',', '.') }}%</td>
                        </tr>
                    @empty
                        <tr>
                            <td class="ma-empty-cell" colspan="7">Belum ada pemetaan rekening ke program untuk ditampilkan.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
</main>
@endsection

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/monitoring-anggaran.css') }}?v=20261224-1">
@endpush

@push('scripts')
    <script src="{{ asset('js/monitoring-anggaran.js') }}?v=20261224-1" defer></script>
@endpush
