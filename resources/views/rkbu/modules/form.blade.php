@extends('layouts.admin')
@section('title', ($record ? 'Ubah ' : 'Tambah ') . $config['title'])
@section('breadcrumb', 'Perencanaan / ' . $config['title'])
@push('styles')
    <link rel="stylesheet" href="{{ asset('css/rkbu-management.css') }}">
    <link rel="stylesheet" href="{{ asset('css/rkbu-barjas.css') }}">
    <link rel="stylesheet" href="{{ asset('css/rkbu-modules.css') }}">
@endpush
@section('content')
    @php
        $route = 'rkbu.' . $config['route'];
        $isModalModule = in_array($config['route'], ['modal_kantor', 'modal_alkes'], true);
        $analysisNames = ['latar_belakang', 'pembahasan_analisis', 'maksud_tujuan', 'target_sasaran', 'standar_kebutuhan', 'eksisting', 'kondisi_baik', 'kondisi_rusak_berat', 'user_pengguna'];
        $identityNames = ['nama_barang', 'nama_pegawai', 'nip', 'tempat_lahir', 'tanggal_lahir', 'pendidikan', 'status_kawin', 'jabatan', 'nomor_kontrak', 'tmt_pegawai', 'bulan_tmt', 'tahun_tmt'];
        $detailNames = ['spesifikasi', 'rating', 'link_ekatalog', 'penempatan', 'keterangan_status', 'stok', 'rata_rata_pemakaian', 'kebutuhan_per_bulan', 'buffer', 'pengadaan_sebelumnya', 'proyeksi_sisa_stok', 'kebutuhan_plus_buffer', 'kebutuhan_tahun_x1'];
        $groups = ['identity' => [], 'calculation' => [], 'details' => [], 'documents' => [], 'analysis' => []];
        foreach ($config['fields'] as $field) {
            $name = $field['name'];
            if (in_array($name, $analysisNames, true) && $isModalModule) $groups['analysis'][] = $field;
            elseif ($field['type'] === 'file') $groups['documents'][] = $field;
            elseif (in_array($name, ['bulan', 'gaji_pokok', 'remunerasi', 'koefisien_remunerasi', 'koefisien_gaji', 'bpjs_kesehatan', 'bpjs_tk', 'bpjs_jht', 'volume_1', 'volume_2', 'satuan_1', 'satuan_2', 'harga_satuan', 'ppn', 'is_ppn', 'stok', 'rata_rata_pemakaian', 'kebutuhan_per_bulan', 'buffer', 'pengadaan_sebelumnya', 'proyeksi_sisa_stok', 'kebutuhan_plus_buffer', 'kebutuhan_tahun_x1', 'rencana_pengadaan_tahun_x1'], true)) $groups['calculation'][] = $field;
            elseif (in_array($name, $identityNames, true)) $groups['identity'][] = $field;
            else $groups['details'][] = $field;
        }
        $analysisTextNames = ['latar_belakang', 'pembahasan_analisis', 'maksud_tujuan', 'target_sasaran'];
        $analysisNarratives = array_values(array_filter($groups['analysis'], fn ($field) => in_array($field['name'], $analysisTextNames, true)));
        $analysisMetrics = array_values(array_filter($groups['analysis'], fn ($field) => !in_array($field['name'], $analysisTextNames, true)));
        $totalEstimate = (float) ($record?->total_anggaran ?? 0);
    @endphp
    <main class="rkbu-management rb-form-page rb-module-form">
        <nav class="rb-tabs" aria-label="Navigasi RKBU"><a href="{{ route($route . '.index') }}">Daftar {{ $config['title'] }}</a><a class="is-current" href="{{ $record ? route($route . '.edit', $record->id) : route($route . '.create') }}">{{ $record ? 'Edit Data RKBU' : '+ Tambah Data RKBU' }}</a></nav>
        <header class="rb-form-hero">
            <div class="rb-hero-icon" aria-hidden="true"><svg viewBox="0 0 24 24" width="26" height="26" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M12 5v14M5 12h14"/></svg></div>
            <div class="rb-hero-copy"><div><h1>{{ $record ? 'Ubah' : 'Tambah' }} {{ $config['title'] }}</h1><span class="rb-tag green-tag">{{ $record ? 'Perbarui Draft' : 'Draft Usulan Baru' }}</span></div><p>Lengkapi rincian kebutuhan barang/jasa, perhitungan volume, prioritas, dan dokumen pendukung.</p></div>
            <a class="rm-secondary" href="{{ route($route . '.index') }}">Kembali ke Daftar</a>
        </header>
        @if ($errors->any())<div class="rm-alert error" role="alert">Data belum valid. Periksa isian yang ditandai di bawah.</div>@endif
        @if (session('error'))<div class="rm-alert error" role="alert">{{ session('error') }}</div>@endif

        <div class="rb-form-layout">
            <div class="rb-form-main">
                <form id="rkbuModuleForm" class="rb-form-card rb-module-form-card" method="post" action="{{ $action }}" enctype="multipart/form-data" data-rkbu-form data-rkbu-confirm data-confirm-title="Simpan data RKBU?" data-confirm-text="Pastikan semua rincian kebutuhan sudah benar sebelum disimpan.">
                    @csrf
                    @if ($method !== 'POST')@method($method)@endif

                    <section class="rb-form-section">
                        <header class="rb-section-heading"><span>1</span><div><h2>Identitas Komponen &amp; Klasifikasi</h2><p>Tentukan kelompok kebutuhan dan data identitas komponen.</p></div><b class="rb-catalog-badge">Identitas</b></header>
                        <div class="rb-form-grid">
                            @if (!$record)
                                <label class="rb-field rb-wide"><span>Sub Kategori RKBU <b>*</b></span><select name="sub_kategori_rkbu_id" required data-searchable><option value="">Cari sub kategori...</option>@foreach ($subcategories as $subcategory)<option value="{{ $subcategory->id_sub_kategori_rkbu }}" @selected(old('sub_kategori_rkbu_id') === $subcategory->id_sub_kategori_rkbu)>{{ $subcategory->kode_sub_kategori_rkbu ?? '' }} - {{ $subcategory->nama_sub_kategori_rkbu }}</option>@endforeach</select>@error('sub_kategori_rkbu_id')<small class="rm-error">{{ $message }}</small>@enderror</label>
                            @else
                                <div class="rb-field rb-wide"><span>Sub Kategori RKBU</span><input type="text" readonly value="{{ $record->rkbu?->subKategoriRkbu?->nama_sub_kategori_rkbu ?? 'Kategori tersimpan' }}"></div>
                            @endif
                            @include('rkbu.modules.fields', ['formFields' => $groups['identity']])
                        </div>
                    </section>

                    <section class="rb-form-section">
                        <header class="rb-section-heading"><span>2</span><div><h2>Kalkulasi Volume &amp; Harga Satuan</h2><p>Masukkan volume, koefisien, harga dan informasi pajak sesuai kebutuhan.</p></div><b class="rb-catalog-badge">Perhitungan</b></header>
                        @if ($groups['calculation'])<div class="rb-form-grid">@include('rkbu.modules.fields', ['formFields' => $groups['calculation']])</div>@else<div class="rb-section-note">Bagian ini tidak memiliki kalkulasi tambahan untuk jenis usulan ini.</div>@endif
                    </section>

                    <section class="rb-form-section">
                        <header class="rb-section-heading"><span>3</span><div><h2>Skala Prioritas &amp; Rincian Kebutuhan</h2><p>Jelaskan spesifikasi, lokasi penggunaan, dan rincian pendukung usulan.</p></div><b class="rb-catalog-badge">Rincian</b></header>
                        @if ($groups['details'])<div class="rb-form-grid">@include('rkbu.modules.fields', ['formFields' => $groups['details']])</div>@else<div class="rb-section-note">Rincian tambahan dikelola pada bagian identitas dan perhitungan.</div>@endif
                    </section>

                    <section class="rb-form-section">
                        <header class="rb-section-heading"><span>4</span><div><h2>Upload Dokumen Pendukung</h2><p>Tambahkan dokumen KAP atau lampiran bila tersedia, sesuai batas berkas yang berlaku.</p></div><b class="rb-catalog-badge">Lampiran</b></header>
                        @if ($groups['documents'])<div class="rb-form-grid">@include('rkbu.modules.fields', ['formFields' => $groups['documents']])</div>@else<div class="rb-section-note">Modul pegawai tidak memerlukan lampiran pada formulir ini.</div>@endif
                    </section>

                    @if ($isModalModule)
                        <section class="rb-form-section rb-analysis-section">
                            <header class="rb-section-heading"><span>5</span><div><h2>Analisis Kebutuhan RKBU</h2><p>Jelaskan alasan dan kondisi kebutuhan barang yang diajukan.</p></div><b class="rb-required-tag">WAJIB DIISI</b></header>
                            <div class="rb-analysis-note"><b aria-hidden="true">i</b><span>Isi seluruh bagian di bawah ini. Gunakan contoh pada setiap kolom sebagai panduan.</span></div>
                            <div class="rb-form-grid rb-analysis-grid">@include('rkbu.modules.fields', ['formFields' => $analysisNarratives, 'analysisFields' => true])</div>
                            <div class="rb-form-grid rb-analysis-metrics">@include('rkbu.modules.fields', ['formFields' => $analysisMetrics, 'analysisFields' => true])</div>
                        </section>
                    @endif

                    <footer class="rb-form-footer"><a class="rb-cancel-button" href="{{ route($route . '.index') }}">Batal</a><button class="rb-save-button" type="submit">{{ $record ? 'Simpan Perubahan' : 'Simpan Draft RKBU' }}</button></footer>
                </form>
            </div>
            <aside class="rb-summary">
                <header><div><small>RINGKASAN REAL-TIME</small><span>{{ $record ? 'Draft' : 'Usulan baru' }}</span></div><strong>{{ $record?->nama_barang ?? $record?->nama_pegawai ?? 'Belum ada nama kebutuhan' }}</strong><p>{{ $record?->rkbu?->unit?->nama_unit ?? 'Periksa kembali unit dan data usulan' }}</p></header>
                <div class="rb-summary-content">
                    <div class="rb-summary-line"><span>Nomor RKBU</span><b>{{ $record?->rkbu?->nomor_rkbu ?? 'Dibuat setelah disimpan' }}</b></div>
                    <div class="rb-summary-line"><span>Status</span><b>{{ $record?->rkbu?->status ? ucfirst($record->rkbu->status) : 'Draft' }}</b></div>
                    <div class="rb-summary-total"><small>ESTIMASI TOTAL ANGGARAN</small><strong>Rp {{ number_format($totalEstimate, 0, ',', '.') }}</strong><span>Nilai akhir mengikuti kalkulasi dan konfigurasi pajak sistem.</span></div>
                    <div class="rb-completeness"><b>STATUS KELENGKAPAN FORM</b><p><span>Isian wajib</span><strong>{{ collect($config['fields'])->where('required', true)->count() + ($record ? 0 : 1) }} kolom</strong></p><p><span>Dokumen pendukung</span><strong>{{ count($groups['documents']) }} jenis</strong></p>@if($isModalModule)<p><span>Analisis kebutuhan</span><strong>Wajib diisi</strong></p>@endif</div>
                    <button class="rb-save-button" type="submit" form="rkbuModuleForm">{{ $record ? 'Simpan Perubahan' : 'Simpan Draft RKBU' }}</button>
                    <a class="rb-cancel-button" href="{{ route($route . '.index') }}">Batal &amp; kembali ke daftar</a>
                </div>
            </aside>
        </div>
    </main>
@endsection
@push('scripts')<script src="{{ asset('js/rkbu-management.js') }}" defer></script>@endpush
