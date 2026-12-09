@extends('layouts.admin')

@section('title', 'Usulan Belanja')
@section('breadcrumb', 'Proses / Usulan Belanja')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/rkbu-management.css') }}">
    <link rel="stylesheet" href="{{ asset('css/rkbu-barjas.css') }}">
    <style>
        .ub-index-page{max-width:1540px;margin:0 auto;color:#172a47;container-type:inline-size}
        .ub-index-topline{display:flex;justify-content:space-between;align-items:center;gap:14px;margin-bottom:18px}
        .ub-index-topline .rb-tabs{margin:0}
        .ub-index-topline .rb-tabs a{display:inline-flex;align-items:center;gap:7px}
        .ub-index-topline .rb-tabs a svg{width:14px;height:14px;fill:none;stroke:currentColor;stroke-width:1.7;stroke-linecap:round;stroke-linejoin:round}
        .ub-integrated{display:inline-flex;align-items:center;gap:7px;color:#51806e;font-size:11px;white-space:nowrap}
        .ub-integrated svg{width:15px;height:15px;fill:none;stroke:#10b981;stroke-width:1.8}
        .ub-index-hero{display:flex;align-items:center;gap:16px;margin-bottom:18px;padding:22px 24px;border:1px solid #dfe8f3;border-radius:17px;background:linear-gradient(112deg,#fff 0%,#f8fbff 100%);box-shadow:0 3px 10px #10223d08}
        .ub-index-hero .rb-hero-icon{width:48px;height:48px;flex:0 0 48px;border-radius:14px;background:linear-gradient(145deg,#2563eb,#4f46e5);box-shadow:0 7px 16px #315de52e}
        .ub-index-hero .rb-hero-icon svg{width:24px;height:24px}
        .ub-index-hero .rb-hero-copy h1{font-size:22px;letter-spacing:-.035em}
        .ub-index-hero .rb-hero-copy p{max-width:660px;margin-top:5px;font-size:12px;line-height:1.55}
        .ub-index-hero .rb-tag{padding:4px 9px;font-size:10px}
        .ub-create-button{display:inline-flex;align-items:center;justify-content:center;gap:8px;min-height:40px;margin-left:auto;padding:0 15px;border:1px solid #2563eb;border-radius:10px;background:#2563eb;color:#fff;text-decoration:none;font-size:12px;font-weight:750;white-space:nowrap;box-shadow:0 4px 10px #2563eb2b;transition:transform .15s,background .15s}
        .ub-create-button:hover{transform:translateY(-1px);background:#1d4ed8}
        .ub-create-button svg{width:15px;height:15px;fill:none;stroke:currentColor;stroke-width:2;stroke-linecap:round}
        .ub-index-kpis{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:14px;margin:0 0 18px}
        .ub-index-kpi{display:flex;align-items:center;justify-content:space-between;gap:12px;min-width:0;padding:15px 16px;border:1px solid #e1e9f2;border-radius:14px;background:#fff;box-shadow:0 2px 8px #10223d07}
        .ub-index-kpi-copy{min-width:0}
        .ub-index-kpi-copy small{display:block;color:#647792;font-size:10px}
        .ub-index-kpi-copy strong{display:block;overflow:hidden;margin-top:4px;color:#101e36;font-size:21px;line-height:1.2;letter-spacing:-.03em;text-overflow:ellipsis;white-space:nowrap;font-variant-numeric:tabular-nums}
        .ub-index-kpi-copy span{display:block;margin-top:5px;color:#8392a8;font-size:9px}
        .ub-index-kpi-icon{display:grid;width:38px;height:38px;flex:0 0 38px;place-items:center;border-radius:11px;background:#eff6ff;color:#2563eb}
        .ub-index-kpi-icon svg{width:18px;height:18px;fill:none;stroke:currentColor;stroke-width:1.7;stroke-linecap:round;stroke-linejoin:round}
        .ub-index-kpi.amount .ub-index-kpi-icon{background:#f1f0ff;color:#5b4ef5}
        .ub-index-kpi.approved .ub-index-kpi-icon{background:#ecfdf5;color:#059669}
        .ub-index-kpi.approved .ub-index-kpi-copy strong{color:#059669}
        .ub-index-kpi.draft .ub-index-kpi-icon{background:#fffbeb;color:#d97706}
        .ub-index-kpi.draft .ub-index-kpi-copy strong{color:#d97706}
        .ub-index-table-panel{overflow:hidden;border:1px solid #e0e8f2;border-radius:16px;background:#fff;box-shadow:0 3px 10px #10223d08}
        .ub-index-table-panel .rb-table-heading{min-height:49px;padding:12px 18px}
        .ub-index-table-panel .rb-table-heading>div{gap:10px}
        .ub-index-table-panel .rb-table-heading h2{font-size:14px}
        .ub-year-pill{padding:5px 9px!important;border:1px solid #d7e5ff;background:#eff6ff!important;color:#245ad4!important;font-size:9px!important}
        .ub-sort-label{color:#71839c;font-size:10px}
        .ub-sort-label b{margin-left:6px;padding:5px 9px;border:1px solid #e1e9f2;border-radius:7px;background:#f8fafc;color:#425775;font-weight:650}
        .ub-index-filter{display:grid;grid-template-columns:minmax(190px,1.35fr) minmax(160px,1fr) minmax(155px,.9fr) minmax(120px,.65fr) auto auto;align-items:end;gap:10px;padding:13px 17px;border-bottom:1px solid #e8eef5;background:#fbfcfe}
        .ub-index-filter>label{display:grid;min-width:0;gap:5px}
        .ub-index-filter>label>span{color:#526781;font-size:9px;font-weight:700}
        .ub-index-filter input,.ub-index-filter select{box-sizing:border-box;width:100%;min-width:0;height:36px;padding:0 10px;border:1px solid #d5dfeb;border-radius:9px;background:#fff;color:#243953;font:11px Inter,system-ui,sans-serif;outline:none;transition:border-color .15s,box-shadow .15s}
        .ub-index-filter input:focus,.ub-index-filter select:focus{border-color:#75a3ff;box-shadow:0 0 0 3px #2563eb14}
        .ub-index-filter input::placeholder{color:#98a6b8}
        .ub-index-filter .rb-filter-button,.ub-index-filter .rb-reset-button{display:inline-flex;width:auto;height:36px;min-width:74px;align-items:center;justify-content:center;gap:6px;padding:0 11px;border-radius:9px;font-size:10px}
        .ub-index-filter .rb-filter-button svg,.ub-index-filter .rb-reset-button svg{width:13px;height:13px;fill:none;stroke:currentColor;stroke-width:1.8;stroke-linecap:round;stroke-linejoin:round}
        .ub-index-filter .rb-reset-button{min-width:62px}
        .ub-index-table{min-width:900px}
        .ub-index-table th{padding:12px 13px;background:#f8fafc;font-size:9px}
        .ub-index-table td{padding:13px;font-size:11px;vertical-align:middle}
        .ub-index-table tbody tr{transition:background .12s}
        .ub-index-table tbody tr:hover{background:#fbfdff}
        .ub-index-table .ub-number{width:42px;color:#60728b;font-variant-numeric:tabular-nums}
        .ub-proposal{min-width:270px}
        .ub-proposal-head{display:flex;align-items:center;gap:7px;flex-wrap:wrap}
        .ub-proposal-head>a{color:#17345f;text-decoration:none;font-size:11px;font-weight:800;letter-spacing:.01em}
        .ub-proposal-head>a:hover{color:#2563eb}
        .ub-proposal-code{padding:3px 6px;border:1px solid #e0e8f2;border-radius:5px;background:#f3f6fa;color:#677992;font:9px ui-monospace,Consolas,monospace}
        .ub-proposal-category{display:block;margin-top:5px;color:#263b58;font-size:11px;font-weight:550}
        .ub-proposal-meta{display:flex;align-items:center;gap:7px;flex-wrap:wrap;margin-top:6px;color:#74859c;font-size:9px}
        .ub-proposal-meta span{display:inline-flex;align-items:center;gap:4px}
        .ub-proposal-meta svg,.ub-source-pill svg{width:11px;height:11px;fill:none;stroke:currentColor;stroke-width:1.7;stroke-linecap:round;stroke-linejoin:round}
        .ub-proposal-meta i{color:#c0cad7;font-style:normal}
        .ub-source-pill{display:inline-flex;align-items:center;gap:5px;max-width:240px;padding:5px 8px;border:1px solid #e1e9f2;border-radius:7px;background:#f5f8fc;color:#405775;font-size:9px;line-height:1.25}
        .ub-source-pill span{overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
        .ub-status-pill{display:inline-flex;align-items:center;gap:5px;padding:5px 8px;border:1px solid #dbe4ef;border-radius:999px;background:#f8fafc;color:#53657c;font-size:9px;font-weight:700;white-space:nowrap}
        .ub-status-pill:before{width:6px;height:6px;border-radius:50%;background:currentColor;content:""}
        .ub-status-pill.draft{border-color:#fde68a;background:#fffbeb;color:#b76e00}
        .ub-status-pill.approved{border-color:#a7f3d0;background:#ecfdf5;color:#047857}
        .ub-status-pill.proses{border-color:#bfdbfe;background:#eff6ff;color:#2563eb}
        .ub-status-pill.revision,.ub-status-pill.rejected{border-color:#fecaca;background:#fff1f2;color:#be123c}
        .ub-total-cell{color:#182b47!important;font:700 11px ui-monospace,Consolas,monospace!important;white-space:nowrap}
        .ub-open-link{display:inline-flex;align-items:center;justify-content:center;gap:5px;min-width:63px;padding:6px 9px;border:1px solid #dbe5f1;border-radius:8px;background:#fff;color:#344a68;text-decoration:none;font-size:10px;font-weight:650;transition:border-color .15s,color .15s,background .15s}
        .ub-open-link:hover{border-color:#a9c6ff;background:#f5f9ff;color:#2563eb}
        .ub-open-link svg{width:12px;height:12px;fill:none;stroke:currentColor;stroke-width:1.8;stroke-linecap:round;stroke-linejoin:round}
        .ub-index-footer{display:flex;align-items:center;justify-content:space-between;gap:14px;padding:10px 17px;border-top:1px solid #edf1f6;background:#fbfcfe;color:#72839b;font-size:9px}
        .ub-index-footer nav[role=navigation]{margin-left:auto}
        .ub-index-footer nav[role=navigation] p{margin:0;font-size:9px}
        .ub-index-footer nav[role=navigation] a{color:#526781;text-decoration:none}
        .ub-index-footer nav[role=navigation] span[aria-current=page] span{background:#2563eb!important;color:#fff!important}
        @container (max-width:920px){.ub-index-kpis{grid-template-columns:repeat(2,minmax(0,1fr))}.ub-index-filter{grid-template-columns:repeat(3,minmax(0,1fr))}.ub-index-filter .rb-filter-button,.ub-index-filter .rb-reset-button{width:100%}}
        @container (max-width:620px){.ub-index-filter{grid-template-columns:repeat(2,minmax(0,1fr))}.ub-index-filter>label:first-child{grid-column:1/-1}}
        @media(max-width:1100px){.ub-index-filter{grid-template-columns:repeat(3,minmax(0,1fr))}.ub-index-filter .rb-filter-button,.ub-index-filter .rb-reset-button{width:100%}}
        @media(max-width:760px){.ub-index-topline{align-items:flex-start;flex-direction:column}.ub-integrated{align-self:flex-end}.ub-index-kpis{grid-template-columns:repeat(2,minmax(0,1fr))}.ub-index-hero{align-items:flex-start;flex-wrap:wrap}.ub-index-hero .rb-hero-copy{flex:1 1 calc(100% - 70px)}.ub-create-button{margin-left:64px}}
        @media(max-width:560px){.ub-index-kpis{gap:8px}.ub-index-kpi{padding:12px}.ub-index-kpi-copy strong{font-size:18px}.ub-index-kpi-icon{width:32px;height:32px;flex-basis:32px}.ub-index-filter{grid-template-columns:minmax(0,1fr)}.ub-index-filter .rb-filter-button,.ub-index-filter .rb-reset-button{width:100%}.ub-index-footer{align-items:flex-start;flex-direction:column}.ub-index-footer nav[role=navigation]{margin-left:0}.ub-index-table-panel .rb-table-heading{align-items:flex-start;flex-wrap:wrap}}
    </style>
@endpush

@section('content')
    @php
        $yearLabel = $tahunAnggarans->first()->nama_tahun_anggaran ?? session('tahun_anggaran', 'Aktif');
        $statusLabels = ['draft' => 'Draft', 'proses' => 'Dalam proses', 'revision' => 'Revisi', 'approved' => 'Disetujui', 'rejected' => 'Ditolak'];
    @endphp
    <main class="rkbu-management rb-page ub-index-page">
        <div class="ub-index-topline">
            <nav class="rb-tabs" aria-label="Navigasi Usulan Belanja">
                <a class="is-current" href="{{ route('usulan-belanja.index') }}"><svg viewBox="0 0 24 24" aria-hidden="true"><rect x="4" y="4" width="6" height="6" rx="1"/><rect x="14" y="4" width="6" height="6" rx="1"/><rect x="4" y="14" width="6" height="6" rx="1"/><path d="M14 15h6m-6 4h6"/></svg>Daftar Usulan</a>
                <a href="{{ route('usulan-belanja.create') }}"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 5v14M5 12h14"/></svg>Buat Usulan</a>
            </nav>
            <span class="ub-integrated"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 3 5 6v5c0 4.4 2.8 8.1 7 10 4.2-1.9 7-5.6 7-10V6l-7-3Z"/><path d="m9 12 2 2 4-4"/></svg>Terintegrasi dengan Pagu RKBU Approved {{ $yearLabel }}</span>
        </div>

        <header class="rb-hero ub-index-hero">
            <div class="rb-hero-icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M5 8h14l1 13H4L5 8Z"/><path d="M9 9V6a3 3 0 0 1 6 0v3"/></svg></div>
            <div class="rb-hero-copy"><div><h1>Usulan Belanja</h1><span class="rb-tag">Mengikuti workflow aktif</span></div><p>Kelola draft, item belanja, dan proses validasi berdasarkan RKBU approved pada tahun anggaran aktif.</p></div>
            <a class="ub-create-button" href="{{ route('usulan-belanja.create') }}"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 5v14M5 12h14"/></svg>Buat Usulan</a>
        </header>

        @if (session('success'))<div class="rm-alert success" role="status">{{ session('success') }}</div>@endif
        @if (session('error'))<div class="rm-alert error" role="alert">{{ session('error') }}</div>@endif

        <section class="ub-index-kpis" aria-label="Ringkasan Usulan Belanja">
            <article class="ub-index-kpi"><div class="ub-index-kpi-copy"><small>Total Usulan</small><strong>{{ number_format((int) $summary->total_usulan) }}</strong><span>Dokumen usulan tahun ini</span></div><span class="ub-index-kpi-icon"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M7 3h8l4 4v14H5V3h2Z"/><path d="M14 3v5h5M8 13h8m-8 4h8"/></svg></span></article>
            <article class="ub-index-kpi amount"><div class="ub-index-kpi-copy"><small>Total Anggaran Diusulkan</small><strong>Rp {{ number_format((float) $summary->total_nominal, 0, ',', '.') }}</strong><span>Sesuai nilai item usulan</span></div><span class="ub-index-kpi-icon"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 6.5A2.5 2.5 0 0 1 6.5 4H20v15H6.5A2.5 2.5 0 0 1 4 16.5z"/><path d="M4 7h13m-2 5h5m-5 0a1 1 0 1 0 2 0 1 1 0 0 0-2 0Z"/></svg></span></article>
            <article class="ub-index-kpi approved"><div class="ub-index-kpi-copy"><small>Disetujui</small><strong>{{ number_format((int) $summary->approved_usulan) }}</strong><span>Siap proses pengadaan</span></div><span class="ub-index-kpi-icon"><svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="m8 12 2.5 2.5L16 9"/></svg></span></article>
            <article class="ub-index-kpi draft"><div class="ub-index-kpi-copy"><small>Status Draft</small><strong>{{ number_format((int) $summary->draft_usulan) }}</strong><span>Menunggu pengajuan</span></div><span class="ub-index-kpi-icon"><svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg></span></article>
        </section>

        <section class="ub-index-table-panel">
            <header class="rb-table-heading"><div><h2>Daftar Usulan Belanja</h2><span class="ub-year-pill">Tahun anggaran {{ $yearLabel }}</span></div><span class="ub-sort-label">Urutkan:<b>Terbaru</b></span></header>
            <form method="get" action="{{ route('usulan-belanja.index') }}" class="ub-index-filter">
                <label><span>Pencarian</span><input type="search" name="search" value="{{ request('search') }}" placeholder="Nomor usulan atau pengusul..."></label>
                <label><span>Jenis Kategori</span><select name="jenis_kategori_rkbu_id"><option value="">Semua jenis</option>@foreach($jenisKategoriRkbus as $jenis)<option value="{{ $jenis->id_jenis_kategori_rkbu }}" @selected(request('jenis_kategori_rkbu_id') === $jenis->id_jenis_kategori_rkbu)>{{ $jenis->nama_jenis_kategori_rkbu }}</option>@endforeach</select></label>
                <label><span>Subkategori</span><select name="sub_kategori_rkbu_id"><option value="">Semua subkategori</option>@foreach($subKategoriRkbus as $subkategori)<option value="{{ $subkategori->id_sub_kategori_rkbu }}" @selected(request('sub_kategori_rkbu_id') === $subkategori->id_sub_kategori_rkbu)>{{ $subkategori->nama_sub_kategori_rkbu }}</option>@endforeach</select></label>
                <label><span>Status</span><select name="status"><option value="">Semua status</option>@foreach($statusLabels as $value => $label)<option value="{{ $value }}" @selected(request('status') === $value)>{{ $label }}</option>@endforeach</select></label>
                <button type="submit" class="rb-filter-button"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 5h16l-6.5 7.5V19l-3 1v-7.5L4 5Z"/></svg>Tampilkan</button>
                <a class="rb-reset-button" href="{{ route('usulan-belanja.index') }}"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 11a8 8 0 1 1 2 6m-2-6V5m0 6h6"/></svg>Reset</a>
            </form>
            <div class="rb-table-scroll"><table class="rb-table ub-index-table"><thead><tr><th>No.</th><th>Nomor &amp; Subkategori</th><th>Sumber Dana</th><th>Status</th><th class="right">Total Usulan</th><th class="right">Aksi</th></tr></thead><tbody>
                @forelse($usulans as $usulan)
                    @php($subcategory = $usulan->rkbu?->subKategoriRkbu)
                    <tr>
                        <td class="ub-number">{{ $usulans->firstItem() + $loop->index }}</td>
                        <td class="ub-proposal">
                            <div class="ub-proposal-head"><a href="{{ route('usulan-belanja.show', $usulan->id) }}">{{ $usulan->no_usulan_belanja }}</a>@if($subcategory?->kode_sub_kategori_rkbu)<code class="ub-proposal-code">{{ $subcategory->kode_sub_kategori_rkbu }}</code>@endif</div>
                            <span class="ub-proposal-category">{{ $subcategory?->nama_sub_kategori_rkbu ?? 'Subkategori RKBU' }}</span>
                            <div class="ub-proposal-meta"><span><svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="8" r="3"/><path d="M5 20a7 7 0 0 1 14 0"/></svg>{{ $usulan->nama_pengusul ?: $usulan->pengusul?->nama ?? 'Pengusul' }}</span><i>•</i><span><svg viewBox="0 0 24 24" aria-hidden="true"><rect x="4" y="4" width="16" height="16" rx="2"/><path d="M8 8h2v2H8zm6 0h2v2h-2zM8 14h2v2H8zm6 0h2v2h-2z"/></svg>{{ $usulan->unit?->nama_unit ?? 'Unit' }}</span></div>
                        </td>
                        <td><span class="ub-source-pill"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 10h16M6 10v9m4-9v9m4-9v9m4-9v9M3 20h18M12 4l9 4H3l9-4Z"/></svg><span>{{ $usulan->sumberDana?->nama_sumber_dana ?? 'Belum ditentukan' }}</span></span></td>
                        <td><span class="ub-status-pill {{ $usulan->status_usulan }}">{{ $statusLabels[$usulan->status_usulan] ?? ucfirst($usulan->status_usulan) }}</span></td>
                        <td class="right ub-total-cell">Rp {{ number_format((float) $usulan->total_nominal, 0, ',', '.') }}</td>
                        <td class="right"><a class="ub-open-link" href="{{ route('usulan-belanja.show', $usulan->id) }}" aria-label="Buka usulan {{ $usulan->no_usulan_belanja }}">Buka<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M7 17 17 7M8 7h9v9"/></svg></a></td>
                    </tr>
                @empty
                    <tr><td colspan="6"><div class="rm-empty">Belum ada usulan untuk filter ini. Buat usulan dari RKBU approved yang tersedia.</div></td></tr>
                @endforelse
            </tbody></table></div>
            <footer class="ub-index-footer"><span>Menampilkan {{ $usulans->firstItem() ?? 0 }}–{{ $usulans->lastItem() ?? 0 }} dari {{ number_format($usulans->total(), 0, ',', '.') }} usulan</span>{{ $usulans->links() }}</footer>
        </section>
    </main>
@endsection
