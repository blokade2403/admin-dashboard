@extends('layouts.admin')
@section('title', 'Edit Pemetaan Ikhtisar')
@section('breadcrumb', 'Konfigurasi / Pemetaan RBA / Edit')
@section('content')
@php($isExpense = in_array($item->section, ['belanja_operasi', 'belanja_modal'], true))
<div class="rba-page">
    <header class="rba-hero"><div class="rba-hero-main"><span class="rba-hero-icon"><svg><use href="#icon-sliders"/></svg></span><div><span class="rba-eyebrow">PEMETAAN IKHTISAR</span><h1>{{ $item->nama_ikhtisar }}</h1><p>{{ $item->kode_ikhtisar ?: 'Tanpa kode' }} · {{ $item->section === 'pendapatan' ? 'Pendapatan' : str_replace('_', ' ', ucfirst($item->section)) }}</p></div></div><a class="rba-secondary" href="{{ route('rba-ikhtisar.mappings') }}">Kembali ke daftar</a></header>
    @if(session('success'))<div class="rba-alert success">{{ session('success') }}</div>@endif
    @if($errors->any())<div class="rba-alert error">{{ $errors->first() }}</div>@endif
    <section class="rba-edit-grid">
        <article class="rba-table-card rba-edit-card"><header class="rba-table-heading"><div><span class="rba-eyebrow">SUMBER PERHITUNGAN</span><h2>{{ $isExpense ? 'Subkategori RKBU' : 'Rekening pendapatan' }}</h2><p>{{ $isExpense ? 'Nilai pagu dari tahun anggaran terpilih dijumlahkan dari subkategori yang dipilih.' : 'Target pendapatan tahun anggaran terpilih dijumlahkan dari rekening dengan sumber dana terpilih.' }}</p></div></header>
            <form method="post" action="{{ route('rba-ikhtisar.mapping.update', $item) }}" class="rba-map-form">@csrf @method('PUT')
                @if($isExpense)
                    <label class="rba-map-field">Pilih subkategori RKBU <span>Pilih satu atau lebih subkategori.</span><select name="sub_kategori_rkbu_ids[]" multiple size="12">@foreach($subcategories as $subcategory)<option value="{{ $subcategory->id_sub_kategori_rkbu }}" @selected($item->mappings->contains('sub_kategori_rkbu_id', $subcategory->id_sub_kategori_rkbu))>{{ $subcategory->kode_sub_kategori_rkbu }} · {{ $subcategory->nama_sub_kategori_rkbu }}</option>@endforeach</select></label>
                @else
                    @php($selectedSource = old('jenis_sumber_dana', $item->mappings->first()?->jenis_sumber_dana ?? 'BLUD'))
                    <label class="rba-map-field">Sumber dana<select name="jenis_sumber_dana" required><option value="BLUD" @selected($selectedSource === 'BLUD')>BLUD</option><option value="Non BLUD" @selected($selectedSource === 'Non BLUD')>Non BLUD</option></select></label>
                    <label class="rba-map-field">Pilih rekening pendapatan <span>Pilih satu atau lebih rekening.</span><select name="rekening_pendapatan_ids[]" multiple size="12">@foreach($incomeAccounts as $account)<option value="{{ $account->id }}" @selected($item->mappings->contains('rekening_pendapatan_id', $account->id))>{{ $account->kode_rekening }} · {{ $account->nama_rekening }}</option>@endforeach</select></label>
                @endif
                <footer><a class="rba-secondary" href="{{ route('rba-ikhtisar.mappings') }}">Batal</a><button type="submit" class="rba-primary"><svg><use href="#icon-check"/></svg>Simpan pemetaan</button></footer>
            </form>
        </article>
        <article class="rba-table-card rba-edit-card"><header class="rba-table-heading"><div><span class="rba-eyebrow">DATA HISTORIS</span><h2>Realisasi sebelumnya</h2><p>Masukkan realisasi BLUD dan Non BLUD untuk dibandingkan pada laporan.</p></div></header>
            @if($historyYearId)<form method="post" action="{{ route('rba-ikhtisar.realisasi.save', $item) }}" class="rba-map-form">@csrf @method('PUT')<input type="hidden" name="tahun_anggaran_id" value="{{ $historyYearId }}"><div class="rba-history-year">Tahun pembanding: <strong>{{ $years->firstWhere('id', $historyYearId)?->nama_tahun_anggaran }}</strong></div><label class="rba-map-field">Realisasi BLUD<input type="number" name="realisasi_blud" min="0" step="0.01" required value="{{ old('realisasi_blud', $historyValues->get('BLUD')?->jumlah_realisasi ?? 0) }}"></label><label class="rba-map-field">Realisasi Non BLUD<input type="number" name="realisasi_non_blud" min="0" step="0.01" required value="{{ old('realisasi_non_blud', $historyValues->get('Non BLUD')?->jumlah_realisasi ?? 0) }}"></label><label class="rba-map-field">Keterangan sumber<textarea name="keterangan_sumber" rows="3" maxlength="2000" placeholder="Catatan sumber realisasi">{{ old('keterangan_sumber', $historyValues->first()?->keterangan_sumber) }}</textarea></label><footer><button type="submit" class="rba-primary"><svg><use href="#icon-check"/></svg>Simpan realisasi</button></footer></form>@else<div class="rba-no-year">Tambahkan tahun anggaran terlebih dahulu untuk mengelola realisasi historis.</div>@endif
        </article>
    </section>
</div>
@endsection
@push('styles')
    @if (is_file(public_path('css/rba-ikhtisar.css')))
        <link rel="stylesheet" href="{{ asset('css/rba-ikhtisar.css') }}?v={{ filemtime(public_path('css/rba-ikhtisar.css')) }}">
    @else
        <style>{!! file_get_contents(resource_path('css/rba-ikhtisar.css')) !!}</style>
    @endif
@endpush
