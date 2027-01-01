@extends('layouts.admin')

@section('title', 'Buat Usulan Belanja')
@section('breadcrumb', 'Proses / Usulan Belanja / Buat Usulan')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/rkbu-management.css') }}">
    <link rel="stylesheet" href="{{ asset('css/rkbu-barjas.css') }}">
    <style>
        .ub-create-page{max-width:1180px;margin:0 auto}.ub-create-layout{display:grid;grid-template-columns:minmax(0,1fr) 330px;gap:20px;align-items:start}.ub-create-card{padding:24px}.ub-create-card .rb-form-grid{grid-template-columns:1fr}.ub-create-card .rb-field select{width:100%}.ub-create-card .rb-select2>input:disabled{background:#f1f5f9;color:#94a3b8;cursor:not-allowed}.ub-create-card .rb-select2>input:disabled::placeholder{color:#94a3b8}.ub-create-help{color:#64748b;font-size:12px;line-height:1.65}.ub-workflow-card{position:sticky;top:20px}.ub-workflow-steps{display:grid;gap:12px;margin:18px 0 0;padding:0;list-style:none}.ub-workflow-steps li{display:flex;gap:11px;align-items:flex-start;color:#475569;font-size:12px;line-height:1.5}.ub-workflow-steps b{display:grid;place-items:center;flex:0 0 25px;height:25px;border-radius:50%;background:#eaf2ff;color:#2563eb}.ub-empty-rkbu{padding:16px;border:1px solid #f1d18c;border-radius:12px;background:#fffbeb;color:#875b08;font-size:13px}.ub-create-actions{display:flex;gap:10px;margin-top:22px}.ub-create-actions>*{flex:1}.ub-error{margin-top:6px;color:#b42318;font-size:12px}@media(max-width:900px){.ub-create-layout{grid-template-columns:1fr}.ub-workflow-card{position:static;grid-row:1}.ub-create-main{grid-row:2}}
    </style>
@endpush

@section('content')
    <main class="rkbu-management rb-form-page ub-create-page">
        <nav class="rb-tabs" aria-label="Navigasi Usulan Belanja">
            <a href="{{ route('usulan-belanja.index') }}">Daftar Usulan</a>
            <a class="is-current" href="{{ route('usulan-belanja.create') }}">+ Buat Usulan</a>
        </nav>

        <header class="rb-form-hero">
            <div class="rb-hero-icon" aria-hidden="true"><svg viewBox="0 0 24 24" width="26" height="26" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M5 4h14v16H5zM8 9h8M8 13h5"/><path d="M16 16v4m-2-2h4"/></svg></div>
            <div class="rb-hero-copy"><div><h1>Buat Usulan Belanja</h1><span class="rb-tag green-tag">Mulai dari RKBU Approved</span></div><p>Pilih sumber dana dan subkategori dari RKBU yang sudah disetujui serta berada dalam cakupan workflow Anda.</p></div>
            <a class="rm-secondary" href="{{ route('usulan-belanja.index') }}">← Kembali ke Daftar</a>
        </header>

        @if ($errors->any())<div class="rm-alert error" role="alert">Periksa kembali data pilihan Anda.</div>@endif
        @if (session('error'))<div class="rm-alert error" role="alert">{{ session('error') }}</div>@endif

        <div class="ub-create-layout">
            <section class="rb-form-card ub-create-card ub-create-main">
                <header class="rb-section-heading"><span>1</span><div><h2>Pilih RKBU untuk Usulan</h2><p>Daftar pilihan mengikuti tahun anggaran aktif, status approved, dan cakupan validator pertama.</p></div><span class="rb-catalog-badge">Sesuai Workflow</span></header>

                @if ($rkbus->isEmpty())
                    <div class="ub-empty-rkbu" role="status">Belum ada RKBU approved yang dapat diproses oleh akun Anda pada tahun anggaran aktif. Periksa cakupan validator dan status RKBU terlebih dahulu.</div>
                    <div class="ub-create-actions"><a class="rb-cancel-button" href="{{ route('usulan-belanja.index') }}">Kembali</a></div>
                @else
                    <p class="ub-create-help">Setelah draft dibuat, pilih item yang tersedia dari RKBU ini. Volume dan anggaran akan dibatasi oleh sisa RKBU, lalu usulan dapat diajukan mengikuti urutan workflow aktif.</p>
                    <form method="post" action="{{ route('usulan-belanja.store') }}" id="usulanBelanjaCreateForm">
                        @csrf
                        <div class="rb-form-grid">
                            <label class="rb-field"><span>Sumber Dana <b>*</b></span><select id="usulanSource" name="sumber_dana_id" required data-searchable><option value="">Pilih sumber dana</option>@foreach ($sources as $source)<option value="{{ $source['id'] }}" @selected(old('sumber_dana_id') === $source['id'])>{{ $source['name'] }}</option>@endforeach</select>@error('sumber_dana_id')<small class="ub-error">{{ $message }}</small>@enderror</label>
                            <label class="rb-field"><span>Jenis Kategori RKBU <b>*</b></span><select id="usulanCategory" name="jenis_kategori_rkbu_id" required disabled data-searchable><option value="">Pilih sumber dana terlebih dahulu</option>@foreach ($jenisKategoris as $category)<option value="{{ $category['id'] }}" data-source-ids="{{ $category['source_ids']->implode(',') }}" @selected(old('jenis_kategori_rkbu_id') === $category['id'])>{{ $category['name'] }}</option>@endforeach</select>@error('jenis_kategori_rkbu_id')<small class="ub-error">{{ $message }}</small>@enderror</label>
                            <label class="rb-field"><span>Subkategori RKBU <b>*</b></span><select id="usulanSubcategory" name="sub_kategori_rkbu_id" required disabled data-searchable><option value="">Pilih jenis kategori terlebih dahulu</option>@foreach ($rkbus as $rkbu)<option value="{{ $rkbu->id }}" data-source-id="{{ $rkbu->sumber_dana_id }}" data-category-id="{{ $rkbu->id_jenis_kategori_rkbu }}" @selected(old('sub_kategori_rkbu_id') === $rkbu->id)>{{ $rkbu->nama_sub_kategori_rkbu }} — {{ $rkbu->nama_sumber_dana }}</option>@endforeach</select>@error('sub_kategori_rkbu_id')<small class="ub-error">{{ $message }}</small>@enderror</label>
                        </div>
                        <div class="ub-create-actions"><a class="rb-cancel-button" href="{{ route('usulan-belanja.index') }}">Batal</a><button class="rb-save-button" type="submit">Buat Draft Usulan</button></div>
                    </form>
                @endif
            </section>

            <aside class="rb-summary ub-workflow-card">
                <header><div><small>ALUR USULAN</small><span>Workflow aktif</span></div><strong>RKBU → Belanja</strong><p>Draft belum masuk tahap validasi sampai Anda mengajukannya.</p></header>
                <div class="rb-summary-content"><ol class="ub-workflow-steps"><li><b>1</b><span>Pilih RKBU approved sesuai cakupan validator Anda.</span></li><li><b>2</b><span>Buat draft, lalu pilih item dan volume belanja.</span></li><li><b>3</b><span>Ajukan draft untuk diteruskan ke validator sesuai workflow Usulan Belanja.</span></li></ol></div>
            </aside>
        </div>
    </main>
@endsection

@push('scripts')
    <script src="{{ asset('js/usulan-belanja-create.js') }}?v=20270101-1" defer></script>
    <script src="{{ asset('js/rkbu-management.js') }}?v=20270101-1" defer></script>
@endpush
