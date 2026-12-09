@extends('layouts.admin')

@section('title', 'Usulan Belanja')
@section('breadcrumb', 'Proses / Usulan Belanja')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/rkbu-management.css') }}">
    <link rel="stylesheet" href="{{ asset('css/rkbu-barjas.css') }}">
@endpush

@section('content')
    <main class="rkbu-management rb-page">
        <nav class="rb-tabs" aria-label="Navigasi Usulan Belanja">
            <a class="is-current" href="{{ route('usulan-belanja.index') }}">Daftar Usulan</a>
            <a href="{{ route('usulan-belanja.create') }}">+ Buat Usulan</a>
        </nav>
        <header class="rb-hero">
            <div class="rb-hero-icon" aria-hidden="true"><svg viewBox="0 0 24 24" width="26" height="26" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M5 8h14l1 13H4L5 8zM9 9V6a3 3 0 0 1 6 0v3"/></svg></div>
            <div class="rb-hero-copy"><div><h1>Usulan Belanja</h1><span class="rb-tag">Mengikuti workflow aktif</span></div><p>Kelola draft, item belanja, dan proses validasi berdasarkan RKBU approved pada tahun anggaran aktif.</p></div>
            <a class="rm-primary" href="{{ route('usulan-belanja.create') }}">+ Buat Usulan</a>
        </header>

        @if (session('success'))<div class="rm-alert success" role="status">{{ session('success') }}</div>@endif
        @if (session('error'))<div class="rm-alert error" role="alert">{{ session('error') }}</div>@endif

        <section class="rb-table-panel">
            <header class="rb-table-heading"><div><h2>Daftar Usulan Belanja</h2><span>Tahun anggaran {{ $tahunAnggarans->first()->nama_tahun_anggaran ?? session('tahun_anggaran', 'Aktif') }}</span></div></header>
            <form method="get" action="{{ route('usulan-belanja.index') }}" class="rb-filter-form">
                <label><span>Pencarian</span><input type="search" name="search" value="{{ request('search') }}" placeholder="Nomor usulan atau pengusul"></label>
                <label><span>Jenis Kategori</span><select name="jenis_kategori_rkbu_id"><option value="">Semua jenis</option>@foreach($jenisKategoriRkbus as $jenis)<option value="{{ $jenis->id_jenis_kategori_rkbu }}" @selected(request('jenis_kategori_rkbu_id') === $jenis->id_jenis_kategori_rkbu)>{{ $jenis->nama_jenis_kategori_rkbu }}</option>@endforeach</select></label>
                <label><span>Subkategori</span><select name="sub_kategori_rkbu_id"><option value="">Semua subkategori</option>@foreach($subKategoriRkbus as $subkategori)<option value="{{ $subkategori->id_sub_kategori_rkbu }}" @selected(request('sub_kategori_rkbu_id') === $subkategori->id_sub_kategori_rkbu)>{{ $subkategori->nama_sub_kategori_rkbu }}</option>@endforeach</select></label>
                <label><span>Status</span><select name="status"><option value="">Semua status</option>@foreach(['draft' => 'Draft', 'proses' => 'Dalam proses', 'revision' => 'Revisi', 'approved' => 'Disetujui', 'rejected' => 'Ditolak'] as $value => $label)<option value="{{ $value }}" @selected(request('status') === $value)>{{ $label }}</option>@endforeach</select></label>
                <button type="submit" class="rb-filter-button">Tampilkan</button><a class="rb-reset-button" href="{{ route('usulan-belanja.index') }}">Reset</a>
            </form>
            <div class="rb-table-scroll"><table class="rb-table"><thead><tr><th>No.</th><th>Nomor &amp; Subkategori</th><th>Sumber Dana</th><th>Status</th><th class="right">Total Usulan</th><th class="right">Aksi</th></tr></thead><tbody>
                @forelse($usulans as $usulan)
                    @php($subcategory = $usulan->rkbu?->subKategoriRkbu)
                    <tr><td>{{ $usulans->firstItem() + $loop->index }}</td><td class="rb-detail"><a href="{{ route('usulan-belanja.show', $usulan->id) }}"><strong>{{ $usulan->no_usulan_belanja }}</strong></a><small>{{ $subcategory?->kode_sub_kategori_rkbu }} {{ $subcategory?->nama_sub_kategori_rkbu }}</small><small>{{ $usulan->nama_pengusul }} · {{ $usulan->unit?->nama_unit ?? 'Unit' }}</small></td><td>{{ $usulan->sumberDana?->nama_sumber_dana ?? '—' }}</td><td><span class="rb-stage {{ $usulan->status_usulan === 'approved' ? 'done' : (in_array($usulan->status_usulan, ['draft','revision','rejected'], true) ? 'draft' : 'waiting') }}">{{ ['draft' => 'Draft', 'proses' => 'Dalam proses', 'revision' => 'Revisi', 'approved' => 'Disetujui', 'rejected' => 'Ditolak'][$usulan->status_usulan] ?? ucfirst($usulan->status_usulan) }}</span></td><td class="right">Rp {{ number_format((float) $usulan->total_nominal, 0, ',', '.') }}</td><td class="right"><a class="rb-action rb-action-view" href="{{ route('usulan-belanja.show', $usulan->id) }}" aria-label="Buka usulan">Buka</a></td></tr>
                @empty
                    <tr><td colspan="6"><div class="rm-empty">Belum ada usulan untuk filter ini. Buat usulan dari RKBU approved yang tersedia.</div></td></tr>
                @endforelse
            </tbody></table></div>
            <footer class="rb-table-footer"><span>Menampilkan {{ $usulans->firstItem() ?? 0 }}–{{ $usulans->lastItem() ?? 0 }} dari {{ number_format($usulans->total(), 0, ',', '.') }} usulan</span>{{ $usulans->links() }}</footer>
        </section>
    </main>
@endsection
