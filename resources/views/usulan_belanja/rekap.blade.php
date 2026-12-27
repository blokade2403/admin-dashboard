@extends('layouts.admin')

@section('title', 'Rekap Usulan Belanja')
@section('breadcrumb', 'Proses / Rekap Usulan Belanja')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/rkbu-management.css') }}">
    <style>
        .ub-rekap{max-width:1500px;margin:0 auto;color:#172a47}
        .ub-rekap-tabs{display:flex;gap:8px;margin-bottom:18px;border-bottom:1px solid #e2e8f0}
        .ub-rekap-tabs a{padding:10px 14px;color:#64748b;text-decoration:none;font-size:12px;font-weight:650}
        .ub-rekap-tabs a.active{border-bottom:2px solid #2563eb;color:#2563eb}
        .ub-rekap-hero{display:flex;align-items:center;gap:14px;margin-bottom:18px;padding:21px 23px;border:1px solid #e2e8f0;border-radius:16px;background:linear-gradient(110deg,#fff,#f8fbff);box-shadow:0 3px 12px #10223d08}
        .ub-rekap-icon{display:grid;width:46px;height:46px;flex:0 0 46px;place-items:center;border-radius:14px;background:#eff6ff;color:#2563eb}
        .ub-rekap-icon svg{width:23px;height:23px;fill:none;stroke:currentColor;stroke-width:1.7;stroke-linecap:round;stroke-linejoin:round}
        .ub-rekap-hero h1{margin:0;color:#0f172a;font-size:22px;letter-spacing:-.03em}
        .ub-rekap-hero p{margin:5px 0 0;color:#64748b;font-size:12px}
        .ub-rekap-export{display:inline-flex;align-items:center;gap:7px;margin-left:auto;padding:10px 13px;border:1px solid #dbe5f1;border-radius:9px;background:#fff;color:#334967;text-decoration:none;font-size:11px;font-weight:700}
        .ub-rekap-export:hover{border-color:#a9c6ff;background:#f5f9ff;color:#2563eb}
        .ub-rekap-export svg{width:15px;height:15px;fill:none;stroke:currentColor;stroke-width:1.8;stroke-linecap:round;stroke-linejoin:round}
        .ub-rekap-panel{overflow:hidden;border:1px solid #e0e8f2;border-radius:15px;background:#fff;box-shadow:0 3px 10px #10223d08}
        .ub-rekap-heading{display:flex;align-items:center;justify-content:space-between;gap:12px;padding:15px 18px;border-bottom:1px solid #e8eef5}
        .ub-rekap-heading h2{margin:0;color:#172a47;font-size:14px}
        .ub-rekap-heading span{color:#71839c;font-size:11px}
        .ub-rekap-filter{display:grid;grid-template-columns:minmax(190px,1.4fr) minmax(150px,1fr) minmax(150px,1fr) minmax(150px,1fr) minmax(140px,.8fr) auto auto;align-items:end;gap:10px;padding:14px 17px;border-bottom:1px solid #e8eef5;background:#fbfcfe}
        .ub-rekap-filter label{display:grid;min-width:0;gap:5px}
        .ub-rekap-filter label span{color:#526781;font-size:10px;font-weight:700}
        .ub-rekap-filter input,.ub-rekap-filter select{box-sizing:border-box;width:100%;min-width:0;height:37px;padding:0 10px;border:1px solid #d5dfeb;border-radius:9px;background:#fff;color:#243953;font:11px Inter,system-ui,sans-serif}
        .ub-rekap-filter button,.ub-rekap-filter .reset{display:inline-flex;height:37px;align-items:center;justify-content:center;padding:0 12px;border:1px solid #2563eb;border-radius:9px;background:#2563eb;color:#fff;text-decoration:none;font-size:10px;font-weight:700;cursor:pointer}
        .ub-rekap-filter .reset{border-color:#d5dfeb;background:#fff;color:#526781}
        .ub-rekap-table-wrap{overflow-x:auto}
        .ub-rekap-table{width:100%;min-width:920px;border-collapse:collapse;text-align:left}
        .ub-rekap-table th{padding:12px 13px;border-bottom:1px solid #e2e8f0;background:#f8fafc;color:#64748b;font-size:9px;letter-spacing:.04em;text-transform:uppercase;white-space:nowrap}
        .ub-rekap-table td{padding:13px;border-bottom:1px solid #edf1f6;color:#334967;font-size:11px;vertical-align:middle}
        .ub-rekap-table tbody tr:hover{background:#fbfdff}
        .ub-rekap-number{color:#73839a;font-variant-numeric:tabular-nums}
        .ub-rekap-proposal a{color:#17345f;text-decoration:none;font-weight:800}
        .ub-rekap-proposal a:hover{color:#2563eb}
        .ub-rekap-proposal small{display:block;margin-top:5px;color:#71839c;font-size:10px;line-height:1.5}
        .ub-rekap-state{display:inline-flex;align-items:center;gap:5px;padding:5px 8px;border:1px solid #dbe4ef;border-radius:999px;background:#f8fafc;color:#53657c;font-size:9px;font-weight:700;white-space:nowrap}
        .ub-rekap-state:before{width:6px;height:6px;border-radius:50%;background:currentColor;content:""}
        .ub-rekap-state.approved{border-color:#a7f3d0;background:#ecfdf5;color:#047857}
        .ub-rekap-state.proses{border-color:#bfdbfe;background:#eff6ff;color:#2563eb}
        .ub-rekap-state.revision,.ub-rekap-state.rejected{border-color:#fecaca;background:#fff1f2;color:#be123c}
        .ub-rekap-state.draft{border-color:#fde68a;background:#fffbeb;color:#b76e00}
        .ub-rekap-total{color:#182b47!important;font:700 11px ui-monospace,Consolas,monospace!important;white-space:nowrap}
        .ub-rekap-open{display:inline-flex;padding:6px 9px;border:1px solid #dbe5f1;border-radius:8px;color:#344a68;text-decoration:none;font-size:10px;font-weight:650}
        .ub-rekap-open:hover{border-color:#a9c6ff;background:#f5f9ff;color:#2563eb}
        .ub-rekap-footer{display:flex;align-items:center;justify-content:space-between;gap:14px;padding:11px 17px;background:#fbfcfe;color:#71839c;font-size:10px}
        .ub-rekap-footer nav[role=navigation]{margin-left:auto}
        .ub-rekap-footer nav[role=navigation] p{margin:0;font-size:10px}
        .ub-rekap-footer nav[role=navigation] a{color:#526781;text-decoration:none}
        .ub-rekap-footer nav[role=navigation] span[aria-current=page] span{background:#2563eb!important;color:#fff!important}
        @media(max-width:1150px){.ub-rekap-filter{grid-template-columns:repeat(3,minmax(0,1fr))}}
        @media(max-width:600px){.ub-rekap-hero{align-items:flex-start;flex-wrap:wrap}.ub-rekap-hero h1{font-size:19px}.ub-rekap-export{margin-left:60px}.ub-rekap-filter{grid-template-columns:1fr 1fr}.ub-rekap-filter label:first-child{grid-column:1/-1}.ub-rekap-footer{align-items:flex-start;flex-direction:column}.ub-rekap-footer nav[role=navigation]{margin-left:0}}
    </style>
@endpush

@section('content')
    @php($statusLabels = ['draft' => 'Draft', 'proses' => 'Dalam proses', 'revision' => 'Perlu revisi', 'approved' => 'Disetujui', 'rejected' => 'Ditolak'])
    <main class="rkbu-management rb-page ub-rekap">
        <nav class="ub-rekap-tabs" aria-label="Navigasi Usulan Belanja">
            <a href="{{ route('usulan-belanja.index') }}">Daftar Usulan</a>
            <a class="active" href="{{ route('usulan-belanja.rekap') }}">Rekap Usulan</a>
        </nav>

        <header class="ub-rekap-hero">
            <span class="ub-rekap-icon" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M5 4h14v16H5zM8 8h8M8 12h8M8 16h5"/></svg></span>
            <div><h1>Rekap Usulan Belanja</h1><p>Daftar usulan yang sudah masuk ke workflow pada tahun anggaran aktif.</p></div>
            <a class="ub-rekap-export" href="{{ route('usulan-belanja.rekap.export', request()->query()) }}"><svg viewBox="0 0 24 24"><path d="M12 3v12m-5-5 5 5 5-5M5 17v4h14v-4"/></svg>Export Excel</a>
        </header>

        <section class="ub-rekap-panel">
            <header class="ub-rekap-heading"><h2>Data Usulan</h2><span>{{ number_format($usulans->total(), 0, ',', '.') }} dokumen</span></header>
            <form method="get" action="{{ route('usulan-belanja.rekap') }}" class="ub-rekap-filter">
                <label><span>Pencarian</span><input type="search" name="search" value="{{ request('search') }}" placeholder="Nomor, pengusul, unit..."></label>
                <label><span>Jenis Kategori</span><select name="jenis_kategori_rkbu_id"><option value="">Semua jenis</option>@foreach($jenisKategoriRkbus as $jenis)<option value="{{ $jenis->id_jenis_kategori_rkbu }}" @selected(request('jenis_kategori_rkbu_id') == $jenis->id_jenis_kategori_rkbu)>{{ $jenis->nama_jenis_kategori_rkbu }}</option>@endforeach</select></label>
                <label><span>Subkategori</span><select name="sub_kategori_rkbu_id"><option value="">Semua subkategori</option>@foreach($subKategoriRkbus as $subkategori)<option value="{{ $subkategori->id_sub_kategori_rkbu }}" @selected(request('sub_kategori_rkbu_id') == $subkategori->id_sub_kategori_rkbu)>{{ $subkategori->nama_sub_kategori_rkbu }}</option>@endforeach</select></label>
                <label><span>Pengusul</span><select name="pengusul_id"><option value="">Semua pengusul</option>@foreach($pengusuls as $pengusul)<option value="{{ $pengusul->user_id }}" @selected(request('pengusul_id') == $pengusul->user_id)>{{ $pengusul->nama_pengusul ?: 'Pengusul #' . $pengusul->user_id }}</option>@endforeach</select></label>
                <label><span>Status</span><select name="status"><option value="">Semua status</option>@foreach(['proses', 'revision', 'approved', 'rejected'] as $status)<option value="{{ $status }}" @selected(request('status') === $status)>{{ $statusLabels[$status] }}</option>@endforeach</select></label>
                <label><span>Baris</span><select name="per_page">@foreach([5, 10, 15, 25, 50, 100] as $size)<option value="{{ $size }}" @selected((int) request('per_page', 15) === $size)>{{ $size }}</option>@endforeach</select></label>
                <button type="submit">Tampilkan</button><a class="reset" href="{{ route('usulan-belanja.rekap') }}">Reset</a>
            </form>

            <div class="ub-rekap-table-wrap"><table class="ub-rekap-table"><thead><tr><th>No.</th><th>Nomor &amp; Subkategori</th><th>Pengusul / Unit</th><th>Status</th><th class="right">Total Usulan</th><th class="right">Aksi</th></tr></thead><tbody>
                @forelse($usulans as $usulan)
                    @php($subcategory = $usulan->rkbu?->subKategoriRkbu)
                    <tr>
                        <td class="ub-rekap-number">{{ $usulans->firstItem() + $loop->index }}</td>
                        <td class="ub-rekap-proposal"><a href="{{ route('usulan-belanja.rekap.show', $usulan->id) }}">{{ $usulan->no_usulan_belanja }}</a><small>{{ $subcategory?->nama_sub_kategori_rkbu ?? 'Subkategori RKBU' }}@if($subcategory?->kode_sub_kategori_rkbu) · {{ $subcategory->kode_sub_kategori_rkbu }}@endif</small></td>
                        <td>{{ $usulan->nama_pengusul ?: $usulan->pengusul?->nama ?? 'Pengusul' }}<small>{{ $usulan->unit?->nama_unit ?? 'Unit belum tersedia' }}</small></td>
                        <td><span class="ub-rekap-state {{ $usulan->status_usulan }}">{{ $statusLabels[$usulan->status_usulan] ?? ucfirst($usulan->status_usulan) }}</span></td>
                        <td class="right ub-rekap-total">Rp {{ number_format((float) $usulan->total_nominal, 0, ',', '.') }}</td>
                        <td class="right"><a class="ub-rekap-open" href="{{ route('usulan-belanja.rekap.show', $usulan->id) }}">Buka</a></td>
                    </tr>
                @empty
                    <tr><td colspan="6"><div class="rm-empty">Belum ada usulan workflow yang cocok dengan filter ini.</div></td></tr>
                @endforelse
            </tbody></table></div>
            <footer class="ub-rekap-footer"><span>Menampilkan {{ $usulans->firstItem() ?? 0 }}–{{ $usulans->lastItem() ?? 0 }} dari {{ number_format($usulans->total(), 0, ',', '.') }} usulan</span>{{ $usulans->links() }}</footer>
        </section>
    </main>
@endsection
