@extends('layouts.admin')

@section('title', 'Monitoring Keseluruhan Anggaran')
@section('breadcrumb', 'Dashboard / Monitoring Anggaran')

@push('styles')
<style>
    .monitoring-page{display:grid;gap:22px;padding:8px 0 32px;color:#17243a}
    .monitoring-heading,.monitoring-panel,.monitoring-card{background:#fff;border:1px solid #e3eaf3;border-radius:18px;box-shadow:0 8px 26px rgba(25,45,75,.045)}
    .monitoring-heading{display:flex;align-items:flex-end;justify-content:space-between;gap:20px;padding:24px 26px}
    .monitoring-eyebrow{margin:0 0 7px;color:#5473a2;font-size:11px;font-weight:800;letter-spacing:.12em;text-transform:uppercase}
    .monitoring-heading h1{margin:0;font-size:25px;line-height:1.2}.monitoring-heading p:last-child{margin:8px 0 0;color:#6f7f95;font-size:13px}
    .monitoring-filter{display:flex;align-items:flex-end;gap:10px;flex-wrap:wrap}.monitoring-filter label{display:grid;gap:6px;color:#60718a;font-size:12px;font-weight:700}.monitoring-filter select{min-width:160px;height:40px;padding:0 12px;border:1px solid #d7e0eb;border-radius:10px;background:#fff;color:#253550}
    .monitoring-filter button,.monitoring-tabs a{display:inline-flex;align-items:center;justify-content:center;min-height:40px;padding:0 15px;border:0;border-radius:10px;background:#3159db;color:white;font-weight:750;text-decoration:none;cursor:pointer}
    .monitoring-filter .monitoring-reset{background:#edf2fb;color:#34527e}
    .monitoring-cards{display:grid;grid-template-columns:repeat(5,minmax(0,1fr));gap:12px}.monitoring-card{padding:17px}.monitoring-card span{display:block;color:#72819a;font-size:11px;font-weight:750;text-transform:uppercase;letter-spacing:.04em}.monitoring-card strong{display:block;margin-top:9px;font-size:clamp(15px,1.5vw,21px);overflow-wrap:anywhere}.monitoring-card small{display:block;margin-top:7px;color:#667991}
    .monitoring-panel{overflow:hidden}.monitoring-panel-head{display:flex;justify-content:space-between;align-items:center;gap:16px;padding:19px 22px;border-bottom:1px solid #e8edf4}.monitoring-panel-head h2{margin:0;font-size:17px}.monitoring-panel-head p{margin:5px 0 0;color:#718097;font-size:12px}.monitoring-tabs{display:flex;gap:8px;flex-wrap:wrap}.monitoring-tabs a{min-height:34px;padding:0 12px;background:#edf2fb;color:#3b557c;font-size:12px}.monitoring-tabs a.active{background:#3159db;color:#fff}
    .monitoring-table-wrap{overflow:auto}.monitoring-table{width:100%;border-collapse:collapse;min-width:900px;font-size:12px}.monitoring-table th{padding:11px 12px;background:#f5f8fc;color:#63748d;text-align:right;font-size:10px;letter-spacing:.04em;text-transform:uppercase;white-space:nowrap}.monitoring-table th:first-child,.monitoring-table td:first-child{text-align:left}.monitoring-table td{padding:11px 12px;border-top:1px solid #edf1f6;text-align:right;white-space:nowrap}.monitoring-table tbody tr:hover{background:#fafcff}.monitoring-table .monitoring-name{max-width:440px;overflow:hidden;text-overflow:ellipsis;text-align:left}.monitoring-name strong{color:#20324d}.monitoring-name small{display:block;margin-top:3px;color:#8190a4}.monitoring-level-1 .monitoring-name{padding-left:28px}.monitoring-level-2 .monitoring-name{padding-left:44px}.monitoring-level-3 .monitoring-name{padding-left:60px}.monitoring-total{font-weight:800;background:#f8faff}.monitoring-progress{display:inline-block;width:72px;height:6px;margin-right:7px;overflow:hidden;border-radius:99px;background:#e8edf4;vertical-align:middle}.monitoring-progress i{display:block;height:100%;background:#4b70ea}.monitoring-empty{padding:30px!important;color:#708098;text-align:center!important}.monitoring-footnote{padding:12px 20px;color:#7b899d;font-size:11px}
    @media(max-width:1050px){.monitoring-cards{grid-template-columns:repeat(3,minmax(0,1fr))}.monitoring-heading{align-items:flex-start;flex-direction:column}}
    @media(max-width:620px){.monitoring-page{gap:14px}.monitoring-heading{padding:19px}.monitoring-filter{width:100%}.monitoring-filter label,.monitoring-filter select{width:100%}.monitoring-filter button{flex:1}.monitoring-cards{grid-template-columns:repeat(2,minmax(0,1fr));gap:8px}.monitoring-card{padding:13px}.monitoring-panel-head{align-items:flex-start;flex-direction:column}}
</style>
@endpush

@section('content')
@php
    $currency = fn ($amount) => 'Rp ' . number_format((float) $amount, 0, ',', '.');
    $title = $source ? 'Monitoring Anggaran ' . $source : 'Monitoring Keseluruhan Anggaran';
    $cards = [
        ['label' => 'Total pagu', 'value' => $summary['anggaran'] ?? 0],
        ['label' => 'Dalam usulan', 'value' => $summary['usulan'] ?? 0],
        ['label' => 'Tahap pengadaan', 'value' => $summary['pengadaan'] ?? 0],
        ['label' => 'Tahap keuangan', 'value' => $summary['keuangan'] ?? 0],
        ['label' => 'Realisasi', 'value' => $summary['realisasi'] ?? 0],
    ];
@endphp
<main class="monitoring-page">
    <header class="monitoring-heading">
        <div><p class="monitoring-eyebrow">Perencanaan dan realisasi</p><h1>{{ $title }}</h1><p>Pantau pagu, usulan belanja, proses pengadaan, dan realisasi untuk tahun anggaran terpilih.</p></div>
        <form class="monitoring-filter" method="get" action="{{ request()->url() }}">
            <label>Tahun anggaran
                <select name="tahun_anggaran_id" onchange="this.form.submit()">
                    @foreach($years as $yearOption)<option value="{{ $yearOption->id }}" @selected((string) $yearId === (string) $yearOption->id)>{{ $yearOption->nama_tahun_anggaran }}{{ $yearOption->status === 'aktif' ? ' · Aktif' : '' }}</option>@endforeach
                </select>
            </label>
            <button type="submit">Terapkan</button>
            @if($yearId)<a class="monitoring-tabs monitoring-reset" href="{{ request()->url() }}">Reset</a>@endif
        </form>
    </header>

    <nav class="monitoring-tabs" aria-label="Jenis monitoring">
        <a class="{{ $source === null ? 'active' : '' }}" href="{{ route('monitoring-anggaran.keseluruhan', request()->query()) }}">Keseluruhan</a>
        <a class="{{ $source === 'BLUD' ? 'active' : '' }}" href="{{ route('monitoring-anggaran.blud', request()->query()) }}">BLUD</a>
    </nav>

    <section class="monitoring-cards" aria-label="Ringkasan anggaran">
        @foreach($cards as $card)<article class="monitoring-card"><span>{{ $card['label'] }}</span><strong>{{ $currency($card['value']) }}</strong>@if($card['label'] === 'Realisasi')<small>{{ number_format((float) ($summary['persentase'] ?? 0), 2, ',', '.') }}% dari pagu</small>@endif</article>@endforeach
    </section>

    <section class="monitoring-panel">
        <header class="monitoring-panel-head"><div><h2>Rincian per rekening belanja</h2><p>Sisa pagu: {{ $currency($summary['sisa'] ?? 0) }}</p></div></header>
        <div class="monitoring-table-wrap"><table class="monitoring-table"><thead><tr><th>Rekening belanja</th><th>Anggaran</th><th>Usulan</th><th>Pengadaan</th><th>Keuangan</th><th>Realisasi</th><th>Sisa</th><th>Serapan</th></tr></thead><tbody>
            @forelse($ledgerRows as $row)
                <tr class="monitoring-level-{{ min(3, max(0, (int) ($row['level'] ?? 0))) }}"><td class="monitoring-name"><strong>{{ $row['kode'] ?? '' }}</strong> {{ $row['nama'] ?? '' }}</td><td>{{ $currency($row['anggaran'] ?? 0) }}</td><td>{{ $currency($row['usulan'] ?? 0) }}</td><td>{{ $currency($row['pengadaan'] ?? 0) }}</td><td>{{ $currency($row['keuangan'] ?? 0) }}</td><td>{{ $currency($row['realisasi'] ?? 0) }}</td><td>{{ $currency($row['sisa'] ?? 0) }}</td><td><span class="monitoring-progress"><i style="width:{{ min(100, max(0, (float) ($row['persentase'] ?? 0))) }}%"></i></span>{{ number_format((float) ($row['persentase'] ?? 0), 1, ',', '.') }}%</td></tr>
            @empty<tr><td class="monitoring-empty" colspan="8">Belum ada data anggaran untuk tahun dan sumber dana ini.</td></tr>@endforelse
        </tbody></table></div>
        <div class="monitoring-footnote">Angka usulan, pengadaan, keuangan, dan realisasi berasal dari transaksi belanja yang tercatat pada tahun terpilih.</div>
    </section>

    <section class="monitoring-panel">
        <header class="monitoring-panel-head"><div><h2>Ringkasan per program dan rekening</h2><p>Nilai aktivitas dikelompokkan mengikuti struktur program, kegiatan, dan subkegiatan.</p></div></header>
        <div class="monitoring-table-wrap"><table class="monitoring-table"><thead><tr><th>Program / kegiatan / rekening</th><th>Anggaran</th><th>Usulan</th><th>Pengadaan</th><th>Keuangan</th><th>Realisasi</th><th>Serapan</th></tr></thead><tbody>
            @forelse($programRows as $row)
                <tr class="monitoring-level-{{ min(3, max(0, (int) ($row['level'] ?? 0))) }}"><td class="monitoring-name"><strong>{{ $row['label'] ?? '' }}</strong></td><td>{{ $currency($row['anggaran'] ?? 0) }}</td><td>{{ $currency($row['usulan'] ?? 0) }}</td><td>{{ $currency($row['pengadaan'] ?? 0) }}</td><td>{{ $currency($row['keuangan'] ?? 0) }}</td><td>{{ $currency($row['realisasi'] ?? 0) }}</td><td>{{ number_format((float) ($row['persentase'] ?? 0), 1, ',', '.') }}%</td></tr>
            @empty<tr><td class="monitoring-empty" colspan="7">Belum ada pemetaan rekening ke program untuk ditampilkan.</td></tr>@endforelse
        </tbody></table></div>
    </section>
</main>
@endsection
