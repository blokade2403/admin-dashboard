@extends('layouts.admin')
@section('title', 'Ringkasan')
@section('breadcrumb', 'Dashboard / Ringkasan')
@section('content')
@php
    $budgetUsedRatio = $totalAnggaranRekening > 0 ? round($rkbuBudget / $totalAnggaranRekening * 100, 1) : 0;
    $budgetBarWidth = min(100, $budgetUsedRatio);
    $overBudget = max(0, $rkbuBudget - $totalAnggaranRekening);
    $realizationRatio = $usulanBudget > 0 ? round($realisasi / $usulanBudget * 100, 1) : 0;
    $unitCount = $unitInputan->count();
@endphp
<div class="dashboard-v2" id="dashboardOverview" data-units-total="{{ $unitCount }}">
    <header class="dash-heading">
        <div><div class="dash-eyebrow">DASHBOARD / OVERVIEW <span>{{ session('fase_tahun_anggaran', 'Tahap Perencanaan') }}</span></div><h1>Ringkasan anggaran</h1><p>Pantau perencanaan, proses belanja, dan realisasi pada satu tampilan.</p></div>
        <form method="get" action="{{ route('dashboard') }}" class="dash-year-picker"><label for="year">Tahun anggaran</label><select name="tahun_anggaran_id" id="year" onchange="this.form.submit()">@foreach($tahunAnggarans as $tahunOption)<option value="{{ $tahunOption->id }}" @selected((string) $tahunAnggaranId === (string) $tahunOption->id)>{{ $tahunOption->nama_tahun_anggaran }}</option>@endforeach</select><noscript><button type="submit">Terapkan</button></noscript></form>
    </header>
    @if(session('success'))<div class="alert alert-success" role="status">{{ session('success') }}</div>@endif

    @if(auth()->user()->hasRole('Administrator') || auth()->user()->hasRole('Super Admin'))
    @php
        $approvedSummaryCards = [
            ['label' => 'Total RKBU Disetujui', 'amount' => $approvedRkbuBudget, 'icon' => 'icon-landmark'],
            ['label' => 'Belanja Pegawai', 'amount' => $approvedCategoryTotals['pegawai']['total'], 'icon' => 'icon-users'],
            ['label' => 'Belanja Barang Jasa', 'amount' => $approvedCategoryTotals['barjas']['total'], 'icon' => 'icon-chart'],
            ['label' => 'Belanja Modal', 'amount' => $approvedCategoryTotals['modal']['total'], 'icon' => 'icon-bag'],
        ];
        $bludCardDefinitions = [
            ['key' => 'total', 'label' => 'Total RKBU Disetujui', 'paguLabel' => 'Belanja', 'approved' => $bludSummaryTotal['approved'], 'pagu' => $bludSummaryTotal['pagu'], 'selisih' => $bludSummaryTotal['selisih'], 'icon' => 'icon-landmark'],
            ['key' => 'pegawai', 'label' => 'Belanja Pegawai', 'paguLabel' => 'Belanja Pegawai', 'approved' => $bludSummaryCategories->get('pegawai')['approved'] ?? 0, 'pagu' => $bludSummaryCategories->get('pegawai')['pagu'] ?? 0, 'selisih' => $bludSummaryCategories->get('pegawai')['selisih'] ?? 0, 'icon' => 'icon-users'],
            ['key' => 'barjas', 'label' => 'Belanja Barang Jasa', 'paguLabel' => 'Belanja Barang Jasa', 'approved' => $bludSummaryCategories->get('barjas')['approved'] ?? 0, 'pagu' => $bludSummaryCategories->get('barjas')['pagu'] ?? 0, 'selisih' => $bludSummaryCategories->get('barjas')['selisih'] ?? 0, 'icon' => 'icon-chart'],
            ['key' => 'modal', 'label' => 'Belanja Modal', 'paguLabel' => 'Belanja Modal', 'approved' => $bludSummaryCategories->get('modal')['approved'] ?? 0, 'pagu' => $bludSummaryCategories->get('modal')['pagu'] ?? 0, 'selisih' => $bludSummaryCategories->get('modal')['selisih'] ?? 0, 'icon' => 'icon-bag'],
        ];
    @endphp
    <section class="dash-approved-summary" aria-label="Ringkasan anggaran yang disetujui">
        <div class="dash-approved-row dash-approved-all">
            @foreach($approvedSummaryCards as $card)
                <article class="dash-approved-card">
                    <header><span>{{ $card['label'] }}</span><i aria-hidden="true">↗</i></header>
                    <div class="dash-approved-value"><svg><use href="#{{ $card['icon'] }}"/></svg><strong>Rp. {{ number_format((float) $card['amount'], 0, ',', '.') }}</strong></div>
                </article>
            @endforeach
        </div>
        <div class="dash-approved-row dash-approved-blud">
            @foreach($bludCardDefinitions as $card)
                <article class="dash-approved-card">
                    <header><span>{{ $card['label'] }} BLUD</span><i class="dash-approval-delta {{ $card['selisih'] < 0 ? 'is-over' : 'is-remaining' }}" aria-label="{{ $card['selisih'] < 0 ? 'Melebihi pagu' : 'Sisa pagu' }} Rp {{ number_format(abs((float) $card['selisih']), 0, ',', '.') }}">{{ $card['selisih'] < 0 ? '↘' : '↗' }} Rp. {{ number_format(abs((float) $card['selisih']), 0, ',', '.') }}</i></header>
                    <strong class="dash-approved-main">Rp. {{ number_format((float) $card['approved'], 0, ',', '.') }}</strong>
                    <footer><span>Pagu {{ $card['paguLabel'] }} BLUD</span><b>Rp. {{ number_format((float) $card['pagu'], 0, ',', '.') }}</b><svg><use href="#{{ $card['icon'] }}"/></svg></footer>
                </article>
            @endforeach
        </div>
    </section>
    @endif

    <section class="dash-kpis" aria-label="Indikator utama">
        <article class="dash-kpi"><div class="dash-kpi-top"><span>Total pagu rekening</span><i class="tone-blue"><svg><use href="#icon-wallet"/></svg></i></div><strong>Rp {{ number_format($totalAnggaranRekening, 0, ',', '.') }}</strong><footer><span><i class="green-dot"></i>Pagu tahun berjalan</span><b>Plafon RBA</b></footer></article>
        <article class="dash-kpi"><div class="dash-kpi-top"><span>Rencana RKBU</span><i class="tone-violet"><svg><use href="#icon-layers"/></svg></i></div><strong>Rp {{ number_format($rkbuBudget, 0, ',', '.') }}</strong><footer class="kpi-column"><span><b>{{ number_format($totalRkbu) }}</b> dokumen kebutuhan</span>@if($overBudget > 0)<b class="over-budget"><svg><use href="#icon-shield"/></svg>+Rp {{ number_format($overBudget, 0, ',', '.') }} ({{ number_format(max(0, $budgetUsedRatio - 100), 1, ',', '.') }}%)</b>@endif</footer></article>
        <article class="dash-kpi"><div class="dash-kpi-top"><span>Usulan belanja aktif</span><i class="tone-amber"><svg><use href="#icon-package"/></svg></i></div><strong>{{ number_format($usulanCount) }} <small>usulan</small></strong><footer><span><b>Rp {{ number_format($usulanBudget, 0, ',', '.') }}</b> nilai termasuk pajak</span></footer></article>
        <article class="dash-kpi"><div class="dash-kpi-top"><span>Realisasi pembayaran</span><i class="tone-green"><svg><use href="#icon-chart"/></svg></i></div><strong>Rp {{ number_format($realisasi, 0, ',', '.') }}</strong><footer><span><i class="green-dot"></i>Pembayaran tercatat</span><code>{{ number_format($realizationRatio, 1, ',', '.') }}%</code></footer></article>
    </section>

    <section class="dash-main-grid">
        <article class="dash-panel dash-budget-panel">
            <header class="dash-panel-heading"><div><span class="dash-section-label">PEMANTAUAN</span><h2>Posisi anggaran</h2><p>Pagu rekening dibanding kebutuhan RKBU dan pembayaran.</p></div><div class="dash-chart-tools"><div class="dash-toggle" role="tablist" aria-label="Tampilan posisi anggaran"><button type="button" class="is-active" data-budget-view="bar">Bar Pagu</button><button type="button" data-budget-view="compare">Perbandingan Grafik</button></div><span class="year-tag">{{ $tahunAnggaran->nama_tahun_anggaran ?? 'Tahun aktif' }}</span></div></header>
            <div class="budget-view is-active" id="budgetBarView"><div class="dash-budget-total">Rp {{ number_format($totalAnggaranRekening, 0, ',', '.') }} <small>Total pagu</small></div><div class="dash-budget-track" role="img" aria-label="Perencanaan menggunakan {{ number_format($budgetUsedRatio, 1, ',', '.') }} persen pagu"><span style="width:{{ $budgetBarWidth }}%"></span></div><div class="dash-budget-legend"><span><i class="legend-plan"></i>RKBU terdata <b>{{ number_format(min(100, $budgetUsedRatio), 0) }}%</b> @if($overBudget > 0)<em>(Over-pagu {{ number_format($budgetUsedRatio - 100, 1, ',', '.') }}%)</em>@endif</span><span><i class="legend-remain"></i>Sisa ruang pagu <b>{{ number_format(max(0, 100 - $budgetUsedRatio), 0) }}%</b></span><strong class="budget-difference">Selisih: {{ $overBudget > 0 ? '+' : '' }}Rp {{ number_format(abs($totalAnggaranRekening - $rkbuBudget), 0, ',', '.') }}</strong></div></div>
            <div class="budget-view compare-view" id="budgetCompareView" hidden><div class="compare-chart"><div class="compare-row"><span>Pagu rekening</span><div><i style="width:{{ $totalAnggaranRekening > 0 ? min(100, round($totalAnggaranRekening / max($totalAnggaranRekening, $rkbuBudget, 1) * 100)) : 0 }}%"></i></div><b>Rp {{ number_format($totalAnggaranRekening, 0, ',', '.') }}</b></div><div class="compare-row"><span>Rencana RKBU</span><div><i class="compare-plan" style="width:{{ $rkbuBudget > 0 ? min(100, round($rkbuBudget / max($totalAnggaranRekening, $rkbuBudget, 1) * 100)) : 0 }}%"></i></div><b>Rp {{ number_format($rkbuBudget, 0, ',', '.') }}</b></div><div class="compare-row"><span>Realisasi bayar</span><div><i class="compare-paid" style="width:{{ $realisasi > 0 ? min(100, round($realisasi / max($totalAnggaranRekening, $rkbuBudget, 1) * 100)) : 0 }}%"></i></div><b>Rp {{ number_format($realisasi, 0, ',', '.') }}</b></div></div></div>
            <div class="dash-budget-breakdown"><div><span>RKBU disetujui</span><strong>Rp {{ number_format($approvedRkbuBudget, 0, ',', '.') }}</strong><small>{{ number_format($approvedRkbu) }} dokumen</small></div><div><span>Usulan disetujui</span><strong>Rp {{ number_format($approvedUsulanBudget, 0, ',', '.') }}</strong><small>{{ number_format($approvedUsulanCount) }} usulan</small></div><div><span>Realisasi pembayaran</span><strong>Rp {{ number_format($realisasi, 0, ',', '.') }}</strong><small>Nilai pembayaran tercatat</small></div></div>
        </article>
        <article class="dash-panel dash-units-panel"><header class="dash-panel-heading unit-heading"><div><span class="dash-section-label">ALUR KERJA</span><h2>Aktivitas per unit</h2><p>Nilai RKBU pada tahun anggaran aktif.</p></div><div class="unit-tools"><label class="unit-search" aria-label="Cari unit"><svg><use href="#icon-search"/></svg><input type="search" id="unitSearch" placeholder="Cari unit" autocomplete="off"></label><button class="unit-sort" type="button" id="sortUnits" aria-label="Urutkan berdasarkan nilai"><svg><use href="#icon-filter"/></svg></button></div></header><div class="dash-unit-table-head" aria-hidden="true"><span>Unit</span><span>Belum disetujui</span><span>Sudah disetujui</span></div><div class="dash-unit-list" id="unitList">@forelse($unitInputan as $index => $unit)<div class="dash-unit-row" @if($index >= 5) hidden @endif data-unit-name="{{ mb_strtolower($unit->nama_unit) }}" data-unit-value="{{ $unit->total_usulan }}"><span class="dash-unit-avatar">{{ mb_strtoupper(mb_substr($unit->nama_unit, 0, 1)) }}</span><div class="dash-unit-copy"><strong>{{ $unit->nama_unit }}</strong></div><div class="dash-unit-status pending">Rp {{ number_format($unit->rkbu_belum_approved, 0, ',', '.') }}</div><div class="dash-unit-status approved">Rp {{ number_format($unit->rkbu_sudah_approved, 0, ',', '.') }}</div></div>@empty<div class="empty-state">Belum ada data usulan untuk tahun anggaran ini.</div>@endforelse</div><footer class="unit-list-footer"><span id="unitCountLabel">Menampilkan {{ min(5, $unitCount) }} dari {{ $unitCount }} unit</span><div class="unit-footer-controls"><label for="unitPageSize">Tampilkan</label><select id="unitPageSize" aria-label="Jumlah baris per halaman"><option value="5" selected>5</option><option value="10">10</option><option value="25">25</option></select><span>baris</span><nav class="unit-pagination" id="unitPagination" aria-label="Halaman data aktivitas per unit"><button type="button" id="unitPrev" aria-label="Halaman sebelumnya">‹</button><span id="unitPageLabel">1 / 1</span><button type="button" id="unitNext" aria-label="Halaman berikutnya">›</button></nav></div></footer></article>
    </section>

    <section class="dash-panel dash-workflow-panel" id="alur"><header class="dash-panel-heading"><div><span class="dash-section-label">PROSES UTAMA</span><h2>Perencanaan hingga pembayaran</h2><p>Ringkasan modul mengikuti tahapan aplikasi saat ini.</p></div><span class="year-tag">Data {{ $tahunAnggaran->nama_tahun_anggaran ?? 'tahun aktif' }}</span></header><div class="dash-flow-grid"><a class="dash-flow-card" href="{{ route('rkbu.barjas.index') }}"><span class="flow-icon-box violet-box"><svg><use href="#icon-file-chart"/></svg></span><div><strong>Perencanaan RKBU</strong><small>{{ number_format($totalRkbu) }} kebutuhan terdata • {{ number_format($approvedRkbu) }} disetujui</small></div><b>01</b><svg class="flow-chevron"><use href="#icon-chevron-right"/></svg></a><a class="dash-flow-card" href="{{ route('usulan-belanja.index') }}"><span class="flow-icon-box purple-box"><svg><use href="#icon-check"/></svg></span><div><strong>Usulan &amp; validasi</strong><small>{{ number_format($usulanCount) }} usulan dalam alur aktif</small></div><b>02</b><svg class="flow-chevron"><use href="#icon-chevron-right"/></svg></a><a class="dash-flow-card" href="{{ route('usulan-belanja.spj.index') }}"><span class="flow-icon-box green-box"><svg><use href="#icon-receipt"/></svg></span><div><strong>Pengadaan &amp; SPJ</strong><small>Realisasi dibaca dari catatan pembayaran SPJ</small></div><b>03</b><svg class="flow-chevron"><use href="#icon-chevron-right"/></svg></a></div></section>
    <footer class="dash-footer"><span>Si-Penguin • Ringkasan operasional</span><span>Data ditampilkan sesuai tahun anggaran terpilih dan hak akses akun.</span></footer>
</div>
@endsection
@push('styles')
    @if (is_file(public_path('css/dashboard-overview.css')))
        <link rel="stylesheet" href="{{ asset('css/dashboard-overview.css') }}?v={{ filemtime(public_path('css/dashboard-overview.css')) }}">
    @else
        <style>
.dashboard-v2{display:grid;gap:17px;color:#17233a}.dashboard-v2 [hidden]{display:none!important}.dash-heading{display:flex;align-items:flex-end;justify-content:space-between;gap:20px;margin:2px 0 5px}.dash-eyebrow{display:flex;align-items:center;gap:9px;margin-bottom:8px;color:#635bfa;font-size:9px;font-weight:800;letter-spacing:.12em}.dash-eyebrow span{padding:4px 8px;border:1px solid #dbe4ff;border-radius:99px;background:#eff3ff;color:#4f46e5;font-size:8px;font-weight:700;letter-spacing:0}.dash-heading h1{margin:0;color:#101b31;font:800 25px/1.2 'Plus Jakarta Sans',Inter,sans-serif;letter-spacing:-.045em}.dash-heading p{margin:5px 0 0;color:#8190a5;font-size:11px}.dash-year-picker{display:flex;align-items:center;gap:11px;color:#64748b;font-size:10px;white-space:nowrap}.dash-year-picker select{min-width:82px;height:39px;padding:0 12px;border:1px solid #e1e8f2;border-radius:10px;background:#fff;color:#14213b;font:700 12px Inter,sans-serif}.dash-year-picker noscript button{height:34px;padding:0 9px;border:1px solid #e1e8f2;border-radius:8px;background:#fff;color:#334155;font-size:9px}.dash-kpis{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:14px}.dash-kpi,.dash-panel{min-width:0;border:1px solid #e3eaf3;border-radius:16px;background:#fff;box-shadow:0 4px 14px #192a4608}.dash-kpi{min-height:150px;display:flex;flex-direction:column;padding:19px 20px 15px}.dash-kpi-top{display:flex;align-items:center;justify-content:space-between;color:#64748b;font-size:10px;font-weight:600}.dash-kpi-top i{width:36px;height:36px;display:grid;place-items:center;border-radius:12px;font-style:normal}.dash-kpi-top svg{width:17px;height:17px;fill:none;stroke:currentColor;stroke-width:1.8;stroke-linecap:round;stroke-linejoin:round}.tone-blue{background:#eef2ff;color:#5b55f3}.tone-violet{background:#f5efff;color:#8b5cf6}.tone-amber{background:#fff8e9;color:#e89a13}.tone-green{background:#eafbf3;color:#10a678}.dash-kpi>strong{display:block;margin-top:17px;color:#111d35;font:800 clamp(16px,1.55vw,22px)/1.2 'Plus Jakarta Sans',Inter,sans-serif;letter-spacing:-.035em;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}.dash-kpi>strong small{font:600 11px Inter,sans-serif;letter-spacing:0}.dash-kpi>footer{display:flex;align-items:center;justify-content:space-between;gap:7px;margin-top:auto;padding-top:9px;border-top:1px solid #eff2f7;color:#728198;font-size:9px}.dash-kpi>footer span{display:flex;align-items:center;gap:6px;min-width:0}.dash-kpi>footer span b{color:#645bf6}.dash-kpi>footer> b:not(.over-budget){padding:4px 7px;border-radius:6px;background:#eff2ff;color:#4f46e5;font-size:8px}.dash-kpi>footer code{color:#94a3b8;font-size:8px}.green-dot{width:7px;height:7px;border-radius:50%;background:#10b981}.kpi-column{align-items:flex-start!important;flex-direction:column;gap:6px!important}.kpi-column .over-budget{display:inline-flex;align-items:center;gap:4px;padding:4px 7px;border:1px solid #fde68a;border-radius:7px;background:#fffbeb;color:#c26a08;font-size:8px;white-space:nowrap}.over-budget svg{width:11px;height:11px;fill:none;stroke:currentColor;stroke-width:2}.dash-main-grid{display:grid;grid-template-columns:minmax(0,1.45fr) minmax(330px,1.02fr);gap:17px}.dash-panel{padding:19px 20px}.dash-budget-panel,.dash-units-panel{min-height:395px;display:flex;flex-direction:column}.dash-panel-heading{display:flex;align-items:flex-start;justify-content:space-between;gap:14px}.dash-panel-heading h2{margin:4px 0;color:#111d35;font:750 15px/1.25 'Plus Jakarta Sans',Inter,sans-serif;letter-spacing:-.03em}.dash-panel-heading p{margin:0;color:#8492a6;font-size:9px;line-height:1.5}.dash-section-label{color:#9aa8bc;font-size:8px;font-weight:800;letter-spacing:.12em}.dash-chart-tools{display:flex;align-items:center;gap:8px;flex:none}.dash-toggle{display:flex;align-items:center;gap:2px;padding:3px;border:1px solid #e4eaf2;border-radius:10px;background:#f4f7fb}.dash-toggle button{height:25px;padding:0 9px;border:0;border-radius:7px;background:transparent;color:#728198;font-size:8px;white-space:nowrap;cursor:pointer}.dash-toggle button.is-active{background:#fff;color:#28364d;box-shadow:0 1px 4px #0f172a12;font-weight:700}.year-tag{padding:6px 9px;border:1px solid #e5eaf2;border-radius:8px;background:#f3f6fb;color:#64748b;font-size:9px;font-weight:700;white-space:nowrap}.budget-view{margin-top:24px}.dash-budget-total{color:#111d35;font:800 clamp(23px,2.2vw,32px)/1.1 'Plus Jakarta Sans',Inter,sans-serif;letter-spacing:-.04em}.dash-budget-total small{color:#8492a6;font:400 10px Inter,sans-serif;letter-spacing:0}.dash-budget-track{height:9px;margin:14px 0 12px;padding:1px;border-radius:99px;background:#edf1f7;overflow:hidden}.dash-budget-track span{height:100%;display:block;min-width:1px;border-radius:99px;background:linear-gradient(90deg,#5149e9,#2863ec)}.dash-budget-legend{display:flex;align-items:center;gap:15px;flex-wrap:wrap;color:#63738a;font-size:9px}.dash-budget-legend span{display:inline-flex;align-items:center;gap:5px}.dash-budget-legend i{width:8px;height:8px;border-radius:50%}.legend-plan{background:#584af0}.legend-remain{background:#cbd5e1}.dash-budget-legend b{color:#334155}.dash-budget-legend em{color:#e8790c;font-style:normal;font-weight:700}.budget-difference{margin-left:auto;padding:5px 8px;border:1px solid #fde68a;border-radius:7px;background:#fffbeb;color:#bb6408;font:700 8px ui-monospace,monospace;white-space:nowrap}.dash-budget-breakdown{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:12px;margin-top:auto;padding-top:17px;border-top:1px solid #edf1f6}.dash-budget-breakdown>div{display:grid;gap:5px;padding-right:8px;border-right:1px solid #e9edf3}.dash-budget-breakdown>div:last-child{border:0}.dash-budget-breakdown span,.dash-budget-breakdown small{color:#8290a5;font-size:9px}.dash-budget-breakdown strong{color:#1e2b43;font:750 13px 'Plus Jakarta Sans',Inter,sans-serif;letter-spacing:-.025em;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}.compare-view{margin-top:25px}.compare-chart{display:grid;gap:17px}.compare-row{display:grid;grid-template-columns:105px minmax(50px,1fr) auto;align-items:center;gap:9px;color:#64748b;font-size:9px}.compare-row>div{height:10px;border-radius:99px;background:#edf1f7;overflow:hidden}.compare-row>div i{height:100%;display:block;border-radius:99px;background:#5b55f3}.compare-row>div i.compare-plan{background:#8b5cf6}.compare-row>div i.compare-paid{background:#10b981}.compare-row>b{color:#1e293b;font-size:9px;white-space:nowrap}.unit-heading{align-items:center}.unit-tools{display:flex;align-items:center;gap:6px}.unit-search{width:31px;height:31px;display:flex;align-items:center;justify-content:center;gap:5px;padding:0 8px;border:1px solid #e5eaf2;border-radius:10px;background:#f8fafc;transition:width .18s ease}.unit-search:focus-within{width:140px}.unit-search svg,.unit-sort svg{width:14px;height:14px;fill:none;stroke:#64748b;stroke-width:1.8;flex:none}.unit-search input{width:0;min-width:0;padding:0;border:0;outline:0;background:transparent;color:#334155;font-size:9px}.unit-search:focus-within input{width:100%}.unit-search input::placeholder{color:#94a3b8}.unit-sort{width:31px;height:31px;display:grid;place-items:center;border:1px solid #e5eaf2;border-radius:10px;background:#f8fafc;cursor:pointer}.dash-unit-list{margin-top:13px}.dash-unit-row{min-height:52px;display:flex;align-items:center;gap:10px;padding:7px 0;border-bottom:1px solid #f0f3f7}.dash-unit-row.is-overflow{display:none}.dash-unit-avatar{width:34px;height:34px;display:grid;place-items:center;flex:none;border:1px solid #e7edf4;border-radius:11px;background:#f3f6fa;color:#61738d;font-size:10px;font-weight:700}.dash-unit-copy{min-width:0;flex:1}.dash-unit-copy strong,.dash-unit-copy small,.dash-unit-amount small{display:block}.dash-unit-copy strong{overflow:hidden;color:#233149;font-size:10px;font-weight:700;text-overflow:ellipsis;white-space:nowrap}.dash-unit-copy small{margin-top:3px;color:#98a4b5;font-size:8px}.dash-unit-amount{color:#1e293b;text-align:right;font-size:10px;font-weight:700;white-space:nowrap}.dash-unit-amount small{margin-top:3px;color:#98a4b5;font-size:8px;font-weight:400}.unit-list-footer{display:flex;align-items:center;justify-content:space-between;gap:8px;margin-top:auto;padding-top:10px;color:#94a3b8;font-size:8px}.unit-list-footer button{padding:4px;border:0;background:transparent;color:#554fe9;font-size:8px;font-weight:700;cursor:pointer}.dash-workflow-panel{padding:19px 20px}.dash-flow-grid{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:13px;margin-top:17px}.dash-flow-card{position:relative;min-height:76px;display:flex;align-items:center;gap:11px;padding:13px 14px;border:1px solid #e6ecf4;border-radius:14px;background:#fbfcfe;color:inherit;text-decoration:none;transition:border-color .15s,transform .15s}.dash-flow-card:hover{transform:translateY(-1px);border-color:#c7d2fe;background:#fafbff}.flow-icon-box{width:39px;height:39px;display:grid;place-items:center;flex:none;border-radius:13px}.flow-icon-box svg{width:18px;height:18px;fill:none;stroke:currentColor;stroke-width:1.8}.violet-box{background:#eff2ff;color:#4f46e5}.purple-box{background:#f4efff;color:#8b5cf6}.green-box{background:#e9fbf3;color:#059669}.dash-flow-card>div{min-width:0;display:grid;gap:4px}.dash-flow-card>div strong{color:#1b2941;font-size:10px}.dash-flow-card>div small{color:#8492a6;font-size:8px;line-height:1.4}.dash-flow-card>b{position:absolute;top:9px;right:10px;color:#c3ccda;font-size:8px}.flow-chevron{width:14px;height:14px;margin-left:auto;flex:none;fill:none;stroke:#94a3b8;stroke-width:1.8}.dash-footer{display:flex;justify-content:space-between;gap:10px;padding:0 1px;color:#94a3b8;font-size:9px}
@media(max-width:1100px){.dash-kpis{grid-template-columns:repeat(2,minmax(0,1fr))}.dash-main-grid{grid-template-columns:1fr 1fr}.dash-kpi>strong{font-size:18px}.dash-panel{padding:16px}.dash-panel-heading{flex-wrap:wrap}.dash-budget-panel,.dash-units-panel{min-height:360px}.dash-budget-legend{gap:9px}.budget-difference{margin-left:0}}
@media(max-width:760px){.dash-heading{align-items:flex-start}.dash-heading h1{font-size:22px}.dash-year-picker{display:grid;gap:5px}.dash-year-picker select{min-width:80px;height:34px}.dash-main-grid{grid-template-columns:1fr}.dash-kpis{gap:9px}.dash-kpi{min-height:136px;padding:14px}.dash-kpi>strong{font-size:16px}.dash-flow-grid{grid-template-columns:1fr}.dash-budget-panel,.dash-units-panel{min-height:0}.dash-budget-breakdown{margin-top:26px}.dash-footer{flex-direction:column}.dash-chart-tools{width:100%;justify-content:space-between}}
@media(max-width:480px){.dash-heading{display:block}.dash-year-picker{display:flex;justify-content:space-between;margin-top:12px}.dash-eyebrow{font-size:8px}.dash-heading p{max-width:250px}.dash-kpis{grid-template-columns:1fr 1fr}.dash-kpi{min-height:130px;padding:12px}.dash-kpi-top{font-size:8px}.dash-kpi-top i{width:29px;height:29px}.dash-kpi>strong{font-size:14px}.dash-kpi>footer{font-size:8px}.dash-chart-tools{gap:5px}.dash-toggle button{padding:0 6px;font-size:7px}.dash-panel-heading h2{font-size:14px}.dash-budget-total{font-size:21px}.dash-budget-total small{font-size:8px}.dash-budget-breakdown{gap:6px}.dash-budget-breakdown span,.dash-budget-breakdown small{font-size:7px}.dash-budget-breakdown strong{font-size:9px}.compare-row{grid-template-columns:78px minmax(35px,1fr) auto;gap:5px;font-size:8px}.compare-row>b{font-size:7px}.dash-flow-card{padding:11px}.dash-footer{font-size:8px}}
.dash-units-panel.is-expanded .dash-unit-row.is-overflow{display:flex}.dash-unit-row[hidden]{display:none!important}
.dash-kpi,.dash-panel,.dash-flow-card{transition:transform .18s ease,border-color .18s ease,box-shadow .18s ease}
@media(hover:hover) and (prefers-reduced-motion:no-preference){.dash-kpi:hover,.dash-panel:hover{transform:translateY(-2px);border-color:#cbd7ff;box-shadow:0 10px 26px #293d6b14}.dash-flow-card:hover{transform:translateY(-2px);border-color:#b9c7ff;box-shadow:0 8px 18px #293d6b12}}
@media(prefers-reduced-motion:reduce){.dash-kpi,.dash-panel,.dash-flow-card{transition:none}.dash-kpi:hover,.dash-panel:hover,.dash-flow-card:hover{transform:none}}

        </style>
    @endif
    <style>
        .dash-unit-table-head{display:grid;grid-template-columns:minmax(0,1fr) 86px 86px;gap:10px;margin-top:14px;padding:0 0 6px 44px;border-bottom:1px solid #e9edf3;color:#8290a5;font-size:8px;font-weight:700;text-align:center}
        .dash-unit-table-head span:first-child{text-align:left}
        .dash-unit-row{display:grid;grid-template-columns:34px minmax(0,1fr) 86px 86px}
        .dash-unit-row[hidden]{display:none!important}
        .dash-unit-status{color:#233149;text-align:center;font-size:9px;font-weight:750;white-space:nowrap}
        .dash-unit-status.pending{color:#d18a13}.dash-unit-status.approved{color:#0b9b6a}
        .unit-footer-controls{display:flex;align-items:center;gap:5px;color:#64748b;font-size:8px}
        .unit-footer-controls select{height:25px;padding:0 5px;border:1px solid #e5eaf2;border-radius:6px;background:#fff;color:#334155;font-size:8px}
        .unit-pagination{display:flex;align-items:center;gap:7px;margin-left:7px;color:#64748b;font-size:8px}
        .unit-pagination button{width:25px;height:24px;padding:0;border:1px solid #e5eaf2;border-radius:7px;background:#fff;color:#554fe9;font-size:15px;line-height:1;cursor:pointer}
        .unit-pagination button:disabled{color:#cbd5e1;cursor:default}
        @media(max-width:480px){.dash-unit-table-head{grid-template-columns:minmax(0,1fr) 64px 64px;gap:6px;padding-left:38px;font-size:7px}.dash-unit-row{grid-template-columns:30px minmax(0,1fr) 64px 64px;gap:6px}.dash-unit-avatar{width:28px;height:28px}.dash-unit-status{font-size:8px}}
    </style>
    <link rel="stylesheet" href="{{ asset('css/dashboard-approved-summary.css') }}">
@endpush
@push('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const dashboard = document.querySelector('#dashboardOverview');
            if (!dashboard) return;

            const viewButtons = [...dashboard.querySelectorAll('[data-budget-view]')];
            const views = { bar: document.querySelector('#budgetBarView'), compare: document.querySelector('#budgetCompareView') };
            viewButtons.forEach(button => button.addEventListener('click', () => {
                viewButtons.forEach(item => item.classList.toggle('is-active', item === button));
                Object.entries(views).forEach(([key, view]) => { if (view) view.hidden = key !== button.dataset.budgetView; });
            }));

            const list = dashboard.querySelector('#unitList');
            const search = dashboard.querySelector('#unitSearch');
            const count = dashboard.querySelector('#unitCountLabel');
            const sort = dashboard.querySelector('#sortUnits');
            const pagination = dashboard.querySelector('#unitPagination');
            const pageLabel = dashboard.querySelector('#unitPageLabel');
            const pageSizeSelect = dashboard.querySelector('#unitPageSize');
            const previousPage = dashboard.querySelector('#unitPrev');
            const nextPage = dashboard.querySelector('#unitNext');
            if (!list || !search || !count || !sort || !pagination || !pageLabel || !pageSizeSelect || !previousPage || !nextPage) return;

            const rows = [...list.querySelectorAll('.dash-unit-row')];
            let pageSize = Number(pageSizeSelect.value) || 5;
            let currentPage = 1;
            let descending = true;

            const refreshUnits = () => {
                const term = search.value.trim().toLocaleLowerCase();
                const visibleRows = rows.filter(row => row.dataset.unitName.includes(term));
                const pageCount = Math.max(1, Math.ceil(visibleRows.length / pageSize));
                currentPage = Math.min(currentPage, pageCount);
                const start = (currentPage - 1) * pageSize;
                const pageRows = visibleRows.slice(start, start + pageSize);
                rows.forEach(row => { row.hidden = !pageRows.includes(row); });
                count.textContent = visibleRows.length
                    ? `Menampilkan ${start + 1}–${Math.min(start + pageSize, visibleRows.length)} dari ${visibleRows.length} unit`
                    : 'Menampilkan 0 unit';
                pageLabel.textContent = `${currentPage} / ${pageCount}`;
                pagination.hidden = visibleRows.length <= pageSize;
                previousPage.disabled = currentPage <= 1;
                nextPage.disabled = currentPage >= pageCount;
            };

            search.addEventListener('input', () => { currentPage = 1; refreshUnits(); });
            pageSizeSelect.addEventListener('change', () => {
                pageSize = Number(pageSizeSelect.value) || 5;
                currentPage = 1;
                refreshUnits();
            });
            previousPage.addEventListener('click', () => { currentPage -= 1; refreshUnits(); });
            nextPage.addEventListener('click', () => { currentPage += 1; refreshUnits(); });
            sort.addEventListener('click', () => {
                descending = !descending;
                rows.sort((a, b) => {
                    const amountA = Number(a.dataset.unitValue) || 0;
                    const amountB = Number(b.dataset.unitValue) || 0;
                    return descending ? amountB - amountA : amountA - amountB;
                }).forEach(row => list.append(row));
                sort.setAttribute('aria-label', descending ? 'Urutkan nilai tertinggi ke terendah' : 'Urutkan nilai terendah ke tertinggi');
                currentPage = 1;
                refreshUnits();
            });
            refreshUnits();
        });
    </script>
@endpush
