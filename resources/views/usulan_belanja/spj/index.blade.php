@extends('layouts.admin')
@section('title', 'SPJ dari Usulan Belanja')
@section('breadcrumb', 'Pelaporan / SPJ dari Usulan Belanja')
@push('styles')
<link rel="stylesheet" href="{{ asset('css/rkbu-management.css') }}">
<link rel="stylesheet" href="{{ asset('css/rkbu-barjas.css') }}">
<style>
.spj-page{max-width:1540px;margin:auto;color:#172a47}.spj-tabs{display:flex;gap:5px;width:max-content;max-width:100%;margin:0 0 18px;padding:5px;border:1px solid #e1e8f1;border-radius:14px;background:#eaf0f7}.spj-tabs a{padding:9px 13px;border-radius:10px;color:#51647f;text-decoration:none;font-size:12px;font-weight:650}.spj-tabs a.active{background:#fff;color:#2563eb;box-shadow:0 1px 4px #0f172a12}.spj-sync{float:right;margin:-49px 0 15px;padding:8px 12px;border:1px solid #e0e8f2;border-radius:999px;background:white;color:#647792;font-size:11px}.spj-sync i{display:inline-block;width:8px;height:8px;margin-right:7px;border-radius:50%;background:#10b981}.spj-hero{display:flex;align-items:center;gap:16px;margin-bottom:18px;padding:22px 24px;border:1px solid #dfe8f3;border-radius:17px;background:linear-gradient(110deg,#fff,#f6f9ff);box-shadow:0 3px 12px #10223d08}.spj-hero .rb-hero-icon{width:52px;height:52px;flex:0 0 52px;border-radius:15px;background:linear-gradient(145deg,#2563eb,#4f46e5);box-shadow:0 7px 16px #315de52e}.spj-hero .rb-hero-copy{flex:1}.spj-hero h1{font-size:22px}.spj-hero p{margin-top:5px;color:#687b96;font-size:12px}.spj-hero .rb-tag{margin-left:8px}.spj-create{margin-left:auto;white-space:nowrap}.spj-alert{margin-bottom:14px;padding:11px 14px;border:1px solid #bbf7d0;border-radius:10px;background:#f0fdf4;color:#047857;font-size:12px}.spj-kpis{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:14px;margin-bottom:18px}.spj-kpi{position:relative;padding:18px 20px;border:1px solid #e0e8f2;border-radius:15px;background:#fff;box-shadow:0 2px 8px #10223d08}.spj-kpi small{display:block;color:#8292a9;font-size:10px;font-weight:750;letter-spacing:.06em;text-transform:uppercase}.spj-kpi strong{display:block;margin:7px 0 4px;color:#101e36;font-size:24px;letter-spacing:-.03em}.spj-kpi span{color:#71839a;font-size:11px}.spj-kpi .tone{position:absolute;right:18px;top:18px;display:grid;width:42px;height:42px;place-items:center;border-radius:13px;background:#eff6ff;color:#2563eb;font-size:20px}.spj-kpi.done .tone{background:#ecfdf5;color:#059669}.spj-kpi.pending strong,.spj-kpi.pending .tone{color:#d97706}.spj-panel{overflow:hidden;border:1px solid #e0e8f2;border-radius:16px;background:white;box-shadow:0 3px 12px #10223d08}.spj-filter{display:grid;grid-template-columns:minmax(180px,1.25fr) minmax(160px,1fr) minmax(160px,1fr) auto auto;align-items:end;gap:12px;padding:17px 20px;border-bottom:1px solid #e8eef5;background:#fbfcfe}.spj-filter label{display:grid;gap:6px;color:#526781;font-size:11px;font-weight:650}.spj-filter input,.spj-filter select,.spj-toolbar select,.spj-toolbar input{box-sizing:border-box;width:100%;height:40px;padding:0 12px;border:1px solid #dce5f0;border-radius:10px;background:#fff;color:#243953;font:12px Inter,system-ui,sans-serif}.spj-filter button{height:40px}.spj-toolbar{display:flex;align-items:center;justify-content:space-between;gap:14px;padding:12px 20px;border-bottom:1px solid #edf1f6;color:#687b96;font-size:11px}.spj-toolbar>div{display:flex;align-items:center;gap:8px}.spj-toolbar select{width:70px;height:36px}.spj-toolbar input{width:min(280px,36vw);height:36px}.spj-table-wrap{overflow:auto}.spj-table{width:100%;min-width:1000px;border-collapse:collapse}.spj-table th{padding:13px 12px;border-bottom:1px solid #e3eaf2;background:#f8fafc;color:#62758f;font-size:10px;letter-spacing:.04em;text-align:left;text-transform:uppercase}.spj-table td{padding:15px 12px;border-bottom:1px solid #edf1f6;color:#253a57;font-size:12px;vertical-align:middle}.spj-table tbody tr:hover{background:#fbfdff}.spj-table .num{text-align:center;color:#7b8ca2;font-variant-numeric:tabular-nums}.spj-code{display:inline-block;padding:5px 8px;border:1px solid #e2e9f2;border-radius:7px;background:#f3f6fa;color:#405572;font:11px ui-monospace,Consolas,monospace}.spj-category{font-weight:700;line-height:1.45}.spj-sub{display:block;margin-top:4px;color:#71839a;font-size:10px}.spj-items{font-weight:750;text-align:center}.spj-status{display:inline-flex;align-items:center;gap:6px;padding:6px 9px;border:1px solid #fde68a;border-radius:999px;background:#fffbeb;color:#b45309;font-size:10px;font-weight:700;white-space:nowrap}.spj-status:before{width:7px;height:7px;border-radius:50%;background:#f59e0b;content:''}.spj-status.ready{border-color:#a7f3d0;background:#ecfdf5;color:#047857}.spj-status.ready:before{background:#10b981}.spj-status.document{border-color:#bae6fd;background:#f0f9ff;color:#0369a1}.spj-status.document:before{background:#0ea5e9}.spj-status.revision{border-color:#fecaca;background:#fef2f2;color:#b91c1c}.spj-pills{display:flex;flex-direction:column;gap:5px}.spj-pills a{width:max-content;padding:5px 8px;border:1px solid #bae6fd;border-radius:999px;background:#f0f9ff;color:#0369a1;text-decoration:none;font-size:10px;font-weight:700}.spj-action{display:inline-flex;min-height:36px;align-items:center;justify-content:center;gap:6px;padding:0 11px;border:1px solid #2563eb;border-radius:10px;background:#2563eb;color:white;text-decoration:none;font-size:11px;font-weight:750}.spj-action.complete{border-color:#a7f3d0;background:#ecfdf5;color:#047857}.spj-empty{padding:44px 20px!important;color:#7b8ca2!important;text-align:center}.spj-footer{display:flex;align-items:center;justify-content:space-between;gap:12px;padding:11px 20px;color:#71839a;font-size:11px}.spj-footer nav[role=navigation]{margin-left:auto}.spj-footer nav[role=navigation] p{margin:0;font-size:10px}.spj-footer nav[role=navigation] a{color:#506783;text-decoration:none}@media(max-width:900px){.spj-filter{grid-template-columns:repeat(2,minmax(0,1fr))}.spj-kpis{gap:9px}.spj-sync{float:none;display:inline-block;margin:0 0 12px 0}}@media(max-width:600px){.spj-kpis{grid-template-columns:1fr}.spj-hero{align-items:flex-start;flex-wrap:wrap;padding:17px}.spj-create{margin-left:0}.spj-filter{grid-template-columns:1fr}.spj-toolbar{align-items:flex-start;flex-direction:column}.spj-toolbar>div:last-child{width:100%}.spj-toolbar input{width:100%}.spj-footer{align-items:flex-start;flex-direction:column}.spj-footer nav[role=navigation]{margin-left:0}}
@media screen and (max-width:1023px){
    .spj-page,.spj-page *,.spj-page *::before,.spj-page *::after{box-sizing:border-box}
    .spj-page{width:100%;max-width:100%;overflow-x:clip}
    .spj-tabs,.spj-hero,.spj-hero .rb-hero-copy,.spj-panel,.spj-kpi,.spj-filter,.spj-toolbar{min-width:0;max-width:100%;overflow-wrap:anywhere}
    .spj-sync{float:none;display:inline-flex;align-items:center;margin:0 0 12px;max-width:100%;line-height:1.35}
    .spj-tabs{width:100%;flex-wrap:wrap}
    .spj-tabs a{flex:1 1 180px;text-align:center;line-height:1.35}
    .spj-hero{flex-wrap:wrap;align-items:flex-start;padding:18px;gap:14px}
    .spj-hero .rb-hero-copy{min-width:0;flex:1 1 220px}
    .spj-hero h1{font-size:20px;line-height:1.3}
    .spj-create{margin-left:0}
    .spj-kpis{grid-template-columns:repeat(2,minmax(0,1fr));gap:10px}
    .spj-kpi{padding:15px 62px 15px 16px}
    .spj-kpi:last-child{grid-column:1/-1}
    .spj-kpi strong{font-size:21px;line-height:1.25;overflow-wrap:anywhere}
    .spj-kpi .tone{right:14px;top:14px;width:38px;height:38px;font-size:17px}
    .spj-filter{grid-template-columns:repeat(2,minmax(0,1fr));gap:10px;padding:14px}
    .spj-filter label{min-width:0}
    .spj-filter button,.spj-filter .rb-reset-button{width:100%;justify-content:center;text-align:center;height:40px}
    .spj-toolbar{flex-wrap:wrap;gap:10px;padding:12px 14px}
    .spj-toolbar>div,.spj-toolbar>form{display:flex;align-items:center;gap:8px;flex-wrap:wrap}
    .spj-toolbar>form{flex:1 1 220px;min-width:0}
    .spj-toolbar>form input{flex:1 1 160px;width:auto;min-width:0}
    .spj-table-wrap{overflow-x:visible;padding:12px 14px;background:#f8fafc}
    .spj-table{display:block;width:100%;min-width:0;border-collapse:separate}
    .spj-table thead{display:none}
    .spj-table tbody{display:flex;flex-direction:column;gap:12px}
    .spj-table tbody tr{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:10px 12px;padding:15px 16px;border:1px solid #e2e8f0;border-radius:15px;background:#fff;box-shadow:0 2px 8px rgba(15,23,42,.04)}
    .spj-table tbody tr:hover{background:#fff}
    .spj-table tbody tr:has(>td[colspan]){display:block;padding:24px 16px;text-align:center}
    .spj-table tbody tr>td{display:block;width:auto;min-width:0;padding:0;border:0;text-align:left!important;font-size:12px;line-height:1.45;overflow-wrap:anywhere}
    .spj-table tbody tr>td::before{content:attr(data-label);display:block;margin-bottom:4px;font-size:10px;font-weight:700;letter-spacing:.04em;color:#94a3b8;text-transform:uppercase}
    .spj-table tbody tr>td[colspan]::before,.spj-table tbody tr>td.spj-cell-action::before{content:none}
    .spj-table tbody tr>td.spj-cell-num{grid-column:1/-1;font-size:11px;font-weight:700;color:#64748b}
    .spj-table tbody tr>td.spj-cell-num::before{content:"#";display:inline;margin-bottom:0;letter-spacing:0}
    .spj-table tbody tr>td.spj-cell-no{grid-column:1/-1}
    .spj-table tbody tr>td.spj-cell-subcat{grid-column:1/-1;padding-bottom:10px;border-bottom:1px solid #f1f5f9}
    .spj-table tbody tr>td.spj-cell-subcat .spj-category{font-size:14px;color:#0f172a}
    .spj-table tbody tr>td.spj-cell-pengusul{grid-column:1/-1}
    .spj-table tbody tr>td.spj-cell-spj{grid-column:1/-1}
    .spj-code{max-width:100%;overflow-wrap:anywhere;word-break:break-word}
    .spj-pills{flex-direction:row;flex-wrap:wrap;gap:6px}
    .spj-pills a{max-width:100%;white-space:normal;overflow-wrap:anywhere}
    .spj-status{white-space:normal;line-height:1.3}
    .spj-table tbody tr>td.spj-cell-action{grid-column:1/-1;padding-top:10px;border-top:1px solid #f1f5f9}
    .spj-footer{padding:12px 14px;gap:10px}
    .spj-footer nav[role=navigation]{margin-left:0;width:100%;overflow-x:auto}
    .spj-footer nav[role=navigation] div{display:flex;flex-wrap:wrap;gap:6px;align-items:center}
}
@media screen and (max-width:640px){
    .spj-hero{flex-direction:column;align-items:stretch;padding:15px;gap:12px}
    .spj-hero .rb-hero-icon{width:42px;height:42px;flex:0 0 42px;border-radius:12px}
    .spj-hero h1{font-size:18px}
    .spj-hero .rb-tag{margin-left:0;margin-top:6px;display:inline-block}
    .spj-create{width:100%;margin-left:0;justify-content:center;text-align:center;min-height:40px}
    .spj-kpis{grid-template-columns:1fr}
    .spj-kpi:last-child{grid-column:auto}
    .spj-kpi strong{font-size:20px}
    .spj-filter{grid-template-columns:1fr;padding:12px}
    .spj-toolbar{flex-direction:column;align-items:stretch;padding:12px}
    .spj-toolbar>form{flex-direction:column;align-items:stretch;gap:6px;width:100%;flex:none}
    .spj-toolbar>form input{width:100%;flex:none;height:40px}
    .spj-table-wrap{padding:10px}
    .spj-table tbody tr{padding:14px;border-radius:14px}
    .spj-action{width:100%;min-height:40px}
}
@media screen and (max-width:480px){
    .spj-tabs{flex-direction:column}
    .spj-tabs a{flex:none;width:100%}
    .spj-table tbody tr{grid-template-columns:1fr}
}
</style>
@endpush
@section('content')
@php
    $pageRows = $usulans->getCollection();
    $formedCount = $pageRows->sum(fn($row) => $row->spjs->count());
    $remainingItems = (int) $pageRows->sum('unassigned_item_count');
    $remainingVolume = (float) $pageRows->sum('unassigned_volume');
@endphp
<main class="spj-page">
    <nav class="spj-tabs" aria-label="Navigasi data SPJ"><a class="active" href="{{ route('usulan-belanja.spj.index') }}">▦ &nbsp;Daftar Usulan Disetujui</a>@if(Route::has('usulan-belanja.spj.providers'))<a href="{{ route('usulan-belanja.spj.providers') }}">⑂ &nbsp;SPJ dari Penyedia</a>@endif</nav>
    <div class="spj-sync"><i></i>Sinkronisasi RBA &amp; Pengadaan BLUD Aktif</div>
    <header class="spj-hero"><div class="rb-hero-icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M13 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2v-9zM13 2v7h7M8 15l3 3 5-6"/></svg></div><div class="rb-hero-copy"><div><h1>SPJ dari Usulan Belanja Disetujui <span class="rb-tag">TA {{ session('tahun_anggaran', 'Aktif') }}</span></h1></div><p>Kelola pembagian item usulan ke dalam SPJ berdasarkan penyedia dan volume yang telah disetujui.</p></div><a class="rb-filter-button spj-create" href="#spj-list">⊕ &nbsp;Buat SPJ Baru</a></header>
    @if(session('success'))<div class="spj-alert" role="status">{{ session('success') }}</div>@endif
    <section class="spj-kpis" aria-label="Ringkasan SPJ"><article class="spj-kpi"><small>Usulan disetujui</small><strong>{{ number_format($usulans->total(), 0, ',', '.') }}</strong><span>Total usulan tervalidasi PPK</span><b class="tone">✓</b></article><article class="spj-kpi done"><small>SPJ terbentuk</small><strong>{{ number_format($formedCount, 0, ',', '.') }} Dokumen</strong><span>Terbentuk dari usulan di halaman ini</span><b class="tone">▣</b></article><article class="spj-kpi pending"><small>Sisa item belum SPJ</small><strong>{{ number_format($remainingItems, 0, ',', '.') }} Item / {{ number_format($remainingVolume, 0, ',', '.') }} Vol</strong><span>Menunggu pembagian kelompok SPJ di halaman ini</span><b class="tone">▱</b></article></section>
    <section class="spj-panel" id="spj-list">
        <form class="spj-filter" method="get" action="{{ route('usulan-belanja.spj.index') }}"><label>Nomor Usulan<input type="search" name="no_usulan" maxlength="80" value="{{ request('no_usulan') }}" placeholder="Cari nomor usulan..."></label><label>Subkategori<select name="sub_kategori_id"><option value="">Semua subkategori</option>@foreach($subKategoris as $kategori)<option value="{{ $kategori->id_sub_kategori_rkbu }}" @selected(request('sub_kategori_id') === $kategori->id_sub_kategori_rkbu)>{{ $kategori->nama_sub_kategori_rkbu }}</option>@endforeach</select></label><label>Pengusul<select name="pengusul_id"><option value="">Semua pengusul</option>@foreach($pengusuls as $pengusul)<option value="{{ $pengusul->user_id }}" @selected(request('pengusul_id') === $pengusul->user_id)>{{ $pengusul->nama_pengusul }}</option>@endforeach</select></label><button class="rb-filter-button" type="submit">⌕ &nbsp;Filter</button><a class="rb-reset-button" href="{{ route('usulan-belanja.spj.index') }}">↻ &nbsp;Reset</a><input type="hidden" name="search" value="{{ request('search') }}"><input type="hidden" name="per_page" value="{{ request('per_page', 15) }}"></form>
        <div class="spj-toolbar"><div><span>Tampilkan</span><select aria-label="Jumlah data per halaman" onchange="const u=new URL(location.href);u.searchParams.set('per_page',this.value);location.href=u"><option @selected(request('per_page', 15) == 15)>15</option><option @selected(request('per_page') == 25)>25</option><option @selected(request('per_page') == 50)>50</option><option @selected(request('per_page') == 100)>100</option></select><span>data per halaman</span></div><form method="get" action="{{ route('usulan-belanja.spj.index') }}"><span>Cari:</span><input type="search" name="search" value="{{ request('search') }}" maxlength="100" placeholder="Kata kunci cepat...">@foreach(request()->except(['search','page']) as $key=>$value)<input type="hidden" name="{{ $key }}" value="{{ $value }}">@endforeach</form></div>
        <div class="spj-table-wrap"><table class="spj-table"><thead><tr><th>No.</th><th>Nomor Usulan</th><th>Subkategori</th><th>Pengusul / Unit</th><th>Tahun Anggaran</th><th>Item Usulan</th><th>SPJ</th><th>Item Masih Tersisa</th><th>Total Sisa Volume</th><th>Aksi</th></tr></thead><tbody>
            @forelse($usulans as $index=>$usulan)
                @php($rowNumber = $usulans->firstItem() + $index)
                <tr>
                    <td class="num spj-cell-num">{{ $rowNumber }}</td>
                    <td class="spj-cell-no" data-label="Nomor Usulan"><span class="spj-code">{{ $usulan->no_usulan_belanja }}</span></td>
                    <td class="spj-cell-subcat" data-label="Subkategori"><div class="spj-category">{{ $usulan->rkbu?->subKategoriRkbu?->nama_sub_kategori_rkbu ?? 'Subkategori' }}</div></td>
                    <td class="spj-cell-pengusul" data-label="Pengusul / Unit"><strong>{{ $usulan->nama_pengusul ?? $usulan->pengusul?->name ?? 'Pengusul' }}</strong><span class="spj-sub">⌂ {{ $usulan->unit?->nama_unit ?? 'Unit tidak tersedia' }}</span></td>
                    <td data-label="Tahun Anggaran"><span class="spj-code">{{ $usulan->tahunAnggaran?->nama_tahun_anggaran ?? session('tahun_anggaran', '—') }}</span></td>
                    <td class="spj-items" data-label="Item Usulan">{{ number_format((int) $usulan->item_count) }}</td>
                    <td class="spj-cell-spj" data-label="SPJ">@if($usulan->spjs->isEmpty())<span class="spj-status">Belum dibuat</span>@else<div class="spj-pills">@foreach($usulan->spjs as $spj)<a href="{{ route('usulan-belanja.spj.show', $spj->id) }}">▤ SPJ {{ $spj->nomor_urut }} ({{ $spj->details_count }} item)</a>@endforeach</div>@endif</td>
                    <td class="spj-items" data-label="Item Masih Tersisa">{{ number_format((int) $usulan->unassigned_item_count) }}</td>
                    <td class="spj-items" data-label="Total Sisa Volume">{{ number_format((float) $usulan->unassigned_volume, 0, ',', '.') }}</td>
                    <td class="spj-cell-action">@if($usulan->can_create_spj && (int) $usulan->unassigned_item_count > 0)<a class="spj-action" href="{{ route('usulan-belanja.spj.create', $usulan->id) }}">＋ Buat / Tambah SPJ</a>@elseif((int) $usulan->unassigned_item_count === 0 && $usulan->spjs->isNotEmpty())<span class="spj-status ready">Selesai</span>@else<span class="spj-status">Menunggu</span>@endif</td>
                </tr>
            @empty<tr><td colspan="10" class="spj-empty">Belum ada usulan belanja disetujui yang dapat diproses menjadi SPJ.</td></tr>@endforelse
        </tbody></table></div><footer class="spj-footer"><span>Menampilkan {{ $usulans->firstItem() ?? 0 }} sampai {{ $usulans->lastItem() ?? 0 }} dari {{ $usulans->total() }} data</span>{{ $usulans->links() }}</footer>
    </section>
</main>
@endsection
