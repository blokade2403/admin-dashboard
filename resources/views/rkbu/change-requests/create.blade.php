@extends('layouts.admin')
@section('title', 'Ajukan Permintaan Perubahan RKBU')
@section('breadcrumb', 'Perencanaan / Permintaan Perubahan RKBU')
@push('styles')
    <link rel="stylesheet" href="{{ asset('css/rkbu-management.css') }}?v=20261213-1">
    <link rel="stylesheet" href="{{ asset('css/rkbu-change-requests-form.css') }}?v=20261216-1">
@endpush
@section('content')
@php
    $activeRequestType = old('jenis_permintaan', $requestType);
    $activeModule = old('module', $module);
@endphp
<main class="rkbu-management cr-page cr-form-page">
    <div class="cr-form-nav">
        <a class="cr-back-link" href="{{ route('rkbu.change-requests.index') }}">
            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M19 12H5m6-6-6 6 6 6"/></svg>
            <span>Kembali ke Daftar Permintaan</span>
        </a>
        <span class="cr-phase-chip">
            <i aria-hidden="true"></i>
            <span>{{ session('tahun_anggaran', 'TA Aktif') }} · {{ $phaseName }}</span>
        </span>
    </div>

    <header class="cr-form-heading">
        <div class="cr-heading-copy">
            <span class="cr-eyebrow">PERENCANAAN RKBU</span>
            <h1>Ajukan Permintaan Perubahan RKBU</h1>
            <p>Pilih jenis perubahan anggaran dan lengkapi rincian usulan beserta surat resmi berformat PDF.</p>
        </div>
        <nav class="cr-mode-switch" aria-label="Jenis permintaan perubahan">
            <a href="{{ route('rkbu.change-requests.create', ['module' => $activeModule, 'type' => 'penambahan']) }}"
               data-change-type="penambahan"
               class="{{ $activeRequestType === 'penambahan' ? 'active' : '' }}">
                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 5v14M5 12h14"/></svg>
                <span>Penambahan Baru</span>
            </a>
            <a href="{{ route('rkbu.change-requests.create', ['module' => $activeModule, 'type' => 'pergeseran']) }}"
               data-change-type="pergeseran"
               class="{{ $activeRequestType === 'pergeseran' ? 'active' : '' }}">
                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M7 16V4m0 0L3 8m4-4 4 4M17 8v12m0 0 4-4m-4 4-4-4"/></svg>
                <span>Pergeseran / Pengurangan</span>
            </a>
        </nav>
    </header>

    @if($errors->any())
        <div class="rm-alert error cr-alert-banner" role="alert">
            <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 8v4m0 4h.01"/></svg>
            <div>
                <strong>Periksa kembali isian formulir</strong>
                <p>{{ $errors->first() }}</p>
            </div>
        </div>
    @endif

    <form class="rb-form-card cr-create-form" method="post" action="{{ route('rkbu.change-requests.store') }}" enctype="multipart/form-data" id="rkbuChangeRequestForm">
        @csrf
        <div class="cr-phase-note">
            <span class="cr-info-icon" aria-hidden="true">
                <svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"/><path d="M12 16v-4m0-4h.01"/></svg>
            </span>
            <div>
                <strong>Fase {{ $phaseName }} · Tahun Anggaran {{ session('tahun_anggaran', 'Aktif') }}</strong>
                <p>Permintaan perubahan memerlukan surat usulan resmi berformat PDF dan verifikasi dari Perencana atau Super Admin sebelum diproses ke form RKBU.</p>
            </div>
        </div>

        <div class="cr-form-layout">
            <div class="cr-form-main">
                <section class="cr-section-card cr-overview-card">
                    <header class="cr-section-title">
                        <span class="cr-step-badge">1</span>
                        <div>
                            <h2>Informasi Umum Permintaan</h2>
                            <p>Tentukan jenis pengajuan, modul RKBU, sumber dana, dan subkategori tujuan.</p>
                        </div>
                        <b class="cr-section-pill">Klasifikasi</b>
                    </header>
                    <div class="rb-form-grid cr-general-grid">
                        <label class="rb-field cr-type-field">
                            <span>Jenis Permintaan <b>*</b></span>
                            <select name="jenis_permintaan" required data-searchable id="changeType">
                                <option value="penambahan" @selected($activeRequestType === 'penambahan')>Penambahan Baru</option>
                                <option value="pergeseran" @selected($activeRequestType === 'pergeseran')>Pergeseran / Pengurangan RKBU</option>
                            </select>
                        </label>
                        <label class="rb-field cr-module-field">
                            <span>Modul RKBU <b>*</b></span>
                            <select name="module" required data-searchable id="changeModule">
                                @foreach($modules as $key => $item)
                                    <option value="{{ $key }}" @selected($activeModule === $key)>{{ $item['label'] }}</option>
                                @endforeach
                            </select>
                        </label>
                        <label class="rb-field cr-source-field">
                            <span>Sumber Dana <b>*</b></span>
                            <select name="jenis_sumber_dana" required data-searchable id="fundingSource">
                                <option value="BLUD" @selected(old('jenis_sumber_dana', 'BLUD') === 'BLUD')>BLUD</option>
                                <option value="Non BLUD" @selected(old('jenis_sumber_dana') === 'Non BLUD')>Non BLUD</option>
                            </select>
                        </label>
                        <label class="rb-field rb-wide cr-source-record" id="sourceRecordField" @if($activeRequestType !== 'pergeseran') hidden @endif>
                            <span>RKBU Asal <b>* wajib untuk pergeseran</b></span>
                            <select name="rkbu_id" data-searchable id="sourceRecord">
                                <option value="">Pilih RKBU asal yang akan digeser / dikurangi</option>
                                @foreach($records as $record)
                                    <option value="{{ $record->rkbu_id }}"
                                            data-module="{{ $record->request_module }}"
                                            data-total="{{ (float) $record->total_anggaran }}"
                                            data-available="{{ (float) $record->sisa_anggaran_rkbu }}"
                                            data-available-volume="{{ (float) $record->sisa_vol_rkbu }}"
                                            data-quantity="{{ $record->request_quantity }}"
                                            data-volume1="{{ $record->request_volume_1 }}"
                                            data-volume2="{{ $record->request_volume_2 }}"
                                            data-unit1="{{ $record->request_unit_1 }}"
                                            data-unit2="{{ $record->request_unit_2 }}"
                                            data-price="{{ $record->request_price }}"
                                            data-ppn="{{ $record->request_ppn }}"
                                            data-salary="{{ $record->request_salary }}"
                                            data-salary-coefficient="{{ $record->request_salary_coefficient }}"
                                            data-remuneration="{{ $record->request_remuneration }}"
                                            data-remuneration-coefficient="{{ $record->request_remuneration_coefficient }}"
                                            data-bpjs-rate="{{ $record->request_bpjs_rate }}"
                                            data-name="{{ $record->nama_barang ?? $record->nama_pegawai ?? 'Item RKBU' }}"
                                            @selected(old('rkbu_id') === $record->rkbu_id)>
                                        {{ $record->nama_barang ?? $record->nama_pegawai ?? 'Item RKBU' }} · {{ $record->rkbu?->nomor_rkbu }} · Rp {{ number_format((float) $record->total_anggaran, 0, ',', '.') }}
                                    </option>
                                @endforeach
                            </select>
                            <small>@if($isKspRequester ?? false)Daftar menampilkan RKBU approved pada unit atau riwayat approval aktif KSP / Ka.Ins untuk tahun anggaran dan modul yang dipilih.@else Daftar hanya menampilkan RKBU milik Anda pada tahun anggaran aktif yang sesuai dengan modul terpilih.@endif</small>
                        </label>
                        <div class="cr-origin-detail-panel" id="sourceFormulaPanel" hidden aria-live="polite">
                            <div class="cr-origin-formula-row"><span data-origin-formula>Pilih RKBU asal untuk melihat rincian formula.</span><strong data-origin-total></strong></div>
                            <div class="cr-origin-balance-row"><span data-origin-balance></span></div>
                            <div class="cr-origin-component-grid">
                                <label class="cr-origin-editable-volume"><span data-origin-quantity-label>Vol. Setelah Pengurangan</span><input type="number" data-origin-quantity min="0" step="0.01" value="{{ old('volume_setelah_pengurangan') }}" data-origin-source-id="{{ old('rkbu_id') }}" aria-label="Volume setelah pengurangan"></label>
                                <div><span>Satuan Vol.</span><strong data-origin-unit1>—</strong></div>
                                <div><span>Koefisien</span><strong data-origin-coefficient>—</strong></div>
                                <div><span>Satuan Koef.</span><strong data-origin-unit2>—</strong></div>
                                <div><span>Harga Satuan (Rp)</span><strong data-origin-price>—</strong></div>
                                <div><span>PPN</span><strong data-origin-ppn>—</strong></div>
                            </div>
                        </div>
                        <label class="rb-field cr-target-field">
                            <span>Subkategori Tujuan <b>*</b></span>
                            <select name="sub_kategori_rkbu_id" required data-searchable id="targetSubcategory">
                                <option value="">Cari atau pilih subkategori tujuan</option>
                                @foreach($subcategories as $item)
                                    <option value="{{ $item->id_sub_kategori_rkbu }}"
                                            data-modules="{{ $item->request_modules }}"
                                            @selected(old('sub_kategori_rkbu_id') === $item->id_sub_kategori_rkbu)>
                                        {{ $item->kode_sub_kategori_rkbu }} — {{ $item->nama_sub_kategori_rkbu }}
                                    </option>
                                @endforeach
                            </select>
                            <small>Opsi disaring otomatis mengikuti modul RKBU yang dipilih.</small>
                        </label>
                        <input type="hidden" name="nilai_anggaran_diminta" id="additionAmount" value="{{ old('nilai_anggaran_diminta', 0) }}">
                    </div>
                </section>

                <section id="additionDetails" class="cr-section-card cr-detail-card" @if($activeRequestType === 'pergeseran') hidden @endif>
                    <header class="cr-section-title">
                        <span class="cr-step-badge">2</span>
                        <div>
                            <h2>Rincian RKBU Baru</h2>
                            <p>Isi data item satu kali. Setelah permintaan disetujui, rincian akan terisi otomatis pada form RKBU.</p>
                        </div>
                        <b class="cr-section-pill" id="activeModulePill">{{ $modules[$activeModule]['label'] ?? 'Modul' }}</b>
                    </header>

                    @foreach($detailFields as $moduleKey => $fields)
                        @php
                            $fieldGroups = collect($fields)->groupBy(function ($field) use ($moduleKey) {
                                $name = $field['name'];
                                if (($field['type'] ?? '') === 'file') {
                                    return 'Dokumen Pendukung KAP (Opsional)';
                                }
                                if (in_array($name, ['nama_barang', 'nama_pegawai', 'spesifikasi', 'rating', 'link_ekatalog', 'penempatan', 'user_pengguna', 'keterangan_status'], true)) {
                                    return 'Informasi Dasar Komponen';
                                }
                                if (in_array($name, ['nip', 'tempat_lahir', 'tanggal_lahir', 'pendidikan', 'jabatan', 'status_kawin', 'nomor_kontrak', 'tmt_pegawai', 'bulan_tmt', 'tahun_tmt'], true)) {
                                    return 'Data Kepegawaian';
                                }
                                if (in_array($name, ['stok', 'rata_rata_pemakaian', 'kebutuhan_per_bulan', 'buffer', 'pengadaan_sebelumnya', 'proyeksi_sisa_stok', 'kebutuhan_plus_buffer', 'kebutuhan_tahun_x1'], true)) {
                                    return 'Data Stok & Proyeksi Kebutuhan';
                                }
                                if (in_array($name, ['standar_kebutuhan', 'eksisting', 'kondisi_baik', 'kondisi_rusak_berat'], true)) {
                                    return 'Data Kondisi & Standar Kebutuhan Eksisting';
                                }
                                if (in_array($name, ['latar_belakang', 'pembahasan_analisis', 'maksud_tujuan', 'target_sasaran'], true)) {
                                    return 'Analisis Kebutuhan RKBU';
                                }
                                return $moduleKey === 'pegawai' ? 'Komponen Gaji, Remunerasi & BPJS' : 'Perhitungan Volume & Harga Satuan';
                            });
                        @endphp
                        <div class="cr-module-fields" data-detail-module="{{ $moduleKey }}" @if($moduleKey !== $activeModule) hidden @endif>
                            @foreach($fieldGroups as $groupLabel => $groupFields)
                                @php
                                    $isFileGroup = $groupLabel === 'Dokumen Pendukung KAP (Opsional)';
                                    $taxToggleField = $groupFields->firstWhere('name', 'is_ppn');
                                    $taxRateField = $groupFields->firstWhere('name', 'ppn');
                                    $hasTaxCard = $taxToggleField && $taxRateField;
                                    $renderFields = $hasTaxCard
                                        ? $groupFields->reject(fn ($f) => in_array($f['name'], ['is_ppn', 'ppn'], true))
                                        : $groupFields;
                                @endphp
                                <section class="cr-detail-group">
                                    <h3>{{ $groupLabel }}</h3>
                                    @if($isFileGroup)
                                        <div class="cr-upload-grid">
                                            @foreach($renderFields as $field)
                                                @php
                                                    $fieldName = $field['name'];
                                                    $inputName = 'detail[' . $fieldName . ']';
                                                @endphp
                                                <label class="cr-file-card" data-file-card>
                                                    <input type="file" name="{{ $inputName }}" accept=".pdf,.jpg,.jpeg,.png,.doc,.docx,.xls,.xlsx" data-file-input>
                                                    <div class="cr-file-card-top">
                                                        <span class="cr-file-icon" aria-hidden="true">
                                                            <svg viewBox="0 0 24 24"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><path d="M14 2v6h6M12 18v-6m-3 3 3-3 3 3"/></svg>
                                                        </span>
                                                        <span class="cr-file-badge">Opsional</span>
                                                    </div>
                                                    <strong>{{ $field['label'] }}</strong>
                                                    <small class="cr-file-status" data-file-status>PDF, Gambar, Office · Maks 5 MB</small>
                                                    @error('detail.' . $fieldName)<small class="rm-error">{{ $message }}</small>@enderror
                                                </label>
                                            @endforeach
                                        </div>
                                    @else
                                        <div class="cr-detail-grid">
                                            @foreach($renderFields as $field)
                                                @php
                                                    $fieldName = $field['name'];
                                                    $inputName = 'detail[' . $fieldName . ']';
                                                    $fieldClass = match (true) {
                                                        in_array($fieldName, ['nama_barang', 'nama_pegawai', 'spesifikasi'], true) => 'cr-field-full',
                                                        in_array($fieldName, ['latar_belakang', 'pembahasan_analisis', 'maksud_tujuan', 'target_sasaran', 'harga_satuan', 'rencana_pengadaan_tahun_x1', 'gaji_pokok', 'remunerasi', 'link_ekatalog', 'penempatan', 'rating', 'user_pengguna', 'keterangan_status'], true) => 'cr-field-half',
                                                        in_array($fieldName, ['volume_1', 'satuan_1', 'volume_2', 'satuan_2', 'standar_kebutuhan', 'eksisting', 'kondisi_baik', 'kondisi_rusak_berat'], true) => 'cr-field-quarter',
                                                        default => 'cr-field-third',
                                                    };
                                                @endphp
                                                <label class="rb-field cr-detail-field {{ $fieldClass }}" data-detail-field>
                                                    <span>{{ $field['label'] }} @if(!empty($field['required']))<b>*</b>@endif</span>
                                                    @if($field['type'] === 'textarea')
                                                        <textarea name="{{ $inputName }}" rows="3" maxlength="5000" placeholder="Tuliskan {{ mb_strtolower($field['label']) }}..." @required(!empty($field['required']))>{{ old('detail.' . $fieldName) }}</textarea>
                                                    @elseif($field['type'] === 'checkbox')
                                                        <span class="cr-inline-check">
                                                            <input type="checkbox" name="{{ $inputName }}" value="1" @checked(old('detail.' . $fieldName))>
                                                            <em>Aktifkan opsi ini</em>
                                                        </span>
                                                    @elseif($field['type'] === 'select')
                                                        <select name="{{ $inputName }}" @if(!empty($field['searchable'])) data-searchable @endif>
                                                            <option value="">Pilih {{ mb_strtolower($field['label']) }}</option>
                                                            @foreach($field['options'] as $value => $label)
                                                                <option value="{{ $value }}" @selected(old('detail.' . $fieldName) === (string) $value)>{{ $label }}</option>
                                                            @endforeach
                                                        </select>
                                                    @else
                                                        <input type="{{ $field['type'] }}"
                                                               name="{{ $inputName }}"
                                                               value="{{ old('detail.' . $fieldName) }}"
                                                               placeholder="{{ $field['type'] === 'number' ? '0' : ($field['type'] === 'url' ? 'https://...' : 'Masukkan ' . mb_strtolower($field['label'])) }}"
                                                               @if($field['type'] === 'number') min="{{ $field['min'] ?? 0 }}" step="any" data-calc-field="{{ $fieldName }}" @endif
                                                               @required(!empty($field['required']))>
                                                    @endif
                                                    @error('detail.' . $fieldName)<small class="rm-error">{{ $message }}</small>@enderror
                                                </label>
                                            @endforeach
                                        </div>

                                        @if($hasTaxCard)
                                            <div class="cr-tax-card" data-tax-card>
                                                <div class="cr-tax-copy">
                                                    <span class="cr-tax-icon" aria-hidden="true">％</span>
                                                    <div>
                                                        <strong>Pajak Pertambahan Nilai (PPN)</strong>
                                                        <small data-tax-hint>Aktifkan jika harga satuan belum termasuk PPN.</small>
                                                    </div>
                                                </div>
                                                <div class="cr-tax-controls">
                                                    <label class="cr-switch" aria-label="Dikenakan PPN">
                                                        <input type="checkbox" name="detail[is_ppn]" value="1" data-tax-toggle @checked(old('detail.is_ppn'))>
                                                        <span></span>
                                                    </label>
                                                    <select name="detail[ppn]" data-tax-rate aria-label="Persentase PPN">
                                                        @foreach($taxRateField['options'] as $value => $label)
                                                            <option value="{{ $value }}" @selected((string) old('detail.ppn', '0') === (string) $value)>{{ $label }}</option>
                                                        @endforeach
                                                    </select>
                                                </div>
                                            </div>
                                        @endif
                                    @endif
                                </section>
                            @endforeach
                        </div>
                    @endforeach
                </section>

                <section class="cr-section-card cr-shift-details" id="shiftDetails" @if($activeRequestType !== 'pergeseran') hidden @endif>
                    <header class="cr-section-title">
                        <span class="cr-step-badge">2</span>
                        <div>
                            <h2>Rincian Pergeseran / Pengurangan</h2>
                            <p>Jelaskan item atau kebutuhan yang diajukan pada permintaan pergeseran atau pengurangan anggaran.</p>
                        </div>
                        <b class="cr-section-pill is-amber">Pergeseran</b>
                    </header>
                    <div class="rb-form-grid cr-shift-grid">
                        <label class="rb-field rb-wide" data-shift-field>
                            <span>Nama Barang / Kebutuhan <b>*</b></span>
                            <input name="nama_barang" maxlength="255" placeholder="Masukkan nama barang atau kebutuhan" value="{{ old('nama_barang') }}">
                        </label>
                        <label class="rb-field rb-wide" data-shift-field>
                            <span>Spesifikasi / Rincian</span>
                            <textarea name="spesifikasi" rows="3" maxlength="5000" placeholder="Tuliskan spesifikasi atau rincian perubahan anggaran...">{{ old('spesifikasi') }}</textarea>
                        </label>
                    </div>
                </section>

                <section class="cr-section-card cr-justification-card">
                    <header class="cr-section-title">
                        <span class="cr-step-badge">3</span>
                        <div>
                            <h2>Justifikasi &amp; Surat Usulan Resmi</h2>
                            <p>Jelaskan alasan kebutuhan dan lampirkan surat usulan resmi dalam format PDF.</p>
                        </div>
                        <b class="cr-section-pill">Dokumen Wajib</b>
                    </header>
                    <div class="rb-form-grid cr-justification-grid">
                        <label class="rb-field cr-reason-field">
                            <span>Alasan Permintaan <b>*</b></span>
                            <textarea name="alasan" id="reasonInput" rows="5" maxlength="5000" placeholder="Jelaskan urgensi, dasar kebutuhan, dan dampak pelayanan dari permintaan perubahan ini..." required>{{ old('alasan') }}</textarea>
                            <small class="cr-char-hint"><span id="reasonCount">0</span> / 5000 karakter</small>
                        </label>
                        <div class="rb-field cr-letter-field">
                            <span>Surat Usulan Pergeseran / Penambahan (PDF) <b>*</b></span>
                            <label class="cr-pdf-dropzone" data-file-card>
                                <input type="file" name="surat_usulan" id="letterInput" accept="application/pdf,.pdf" required data-file-input>
                                <span class="cr-pdf-icon" aria-hidden="true">
                                    <svg viewBox="0 0 24 24"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><path d="M14 2v6h6M9 15h6M12 12v6"/></svg>
                                </span>
                                <strong data-file-title>Klik atau seret file PDF ke sini</strong>
                                <small data-file-status>Format wajib PDF · Maksimum 10 MB · Disimpan sebagai dokumen KAP</small>
                            </label>
                            @error('surat_usulan')<small class="rm-error">{{ $message }}</small>@enderror
                        </div>
                    </div>
                </section>
            </div>

            <aside class="rb-summary cr-request-summary" id="requestSummaryPanel">
                <header>
                    <div class="cr-summary-top">
                        <small>RINGKASAN REAL-TIME</small>
                        <span id="requestTypeBadge">{{ $activeRequestType === 'pergeseran' ? 'Pergeseran' : 'Usulan Baru' }}</span>
                    </div>
                    <strong id="requestItemName">{{ $activeRequestType === 'pergeseran' ? 'Pergeseran / Pengurangan RKBU' : 'Permintaan RKBU Baru' }}</strong>
                    <p id="requestModuleName">{{ $modules[$activeModule]['label'] ?? 'Pilih modul RKBU' }} · {{ old('jenis_sumber_dana', 'BLUD') }}</p>
                    <span class="cr-summary-subcat" id="requestSubcategoryName">Subkategori belum dipilih</span>
                </header>

                <div class="rb-summary-content">
                    <div class="cr-summary-breakdown" id="additionBreakdown" @if($activeRequestType === 'pergeseran') hidden @endif>
                        <div class="rb-summary-line">
                            <span>Subtotal</span>
                            <b id="additionSubtotalPreview">Rp 0</b>
                        </div>
                        <div class="rb-summary-line tax">
                            <span id="additionTaxLabel">PPN (0%)</span>
                            <b id="additionTaxPreview">+ Rp 0</b>
                        </div>
                    </div>

                    <div class="rb-summary-total cr-addition-total" id="additionAmountField" @if($activeRequestType === 'pergeseran') hidden @endif>
                        <small>ESTIMASI ANGGARAN USULAN</small>
                        <input id="additionAmountPreview" type="text" readonly value="Rp 0">
                        <span>Dihitung otomatis dari volume, harga satuan, dan PPN.</span>
                    </div>

                    <div class="cr-shift-summary" id="shiftSummaryBox" @if($activeRequestType !== 'pergeseran') hidden @endif>
                        <div class="cr-shift-origin" id="shiftOriginCard" hidden>
                            <span>Anggaran RKBU Asal</span>
                            <strong id="shiftOriginAmount">Rp 0</strong>
                        </div>
                        <label class="rb-field cr-shift-amount" id="shiftAmountField">
                            <span>Total Anggaran Setelah Pengurangan <b>*</b></span>
                            <input name="nilai_anggaran_diminta" id="shiftAmount" type="number" step="0.01" min="0" placeholder="0" value="{{ old('nilai_anggaran_diminta') }}" readonly>
                            <small id="shiftDeltaNote">Nilai dihitung otomatis dari volume setelah pengurangan.</small>
                        </label>
                    </div>

                    <div class="rb-completeness">
                        <b>KELENGKAPAN BERKAS</b>
                        <p><span>Subkategori &amp; asal</span><strong id="statusGeneral" class="pending">Belum lengkap</strong></p>
                        <p><span>Rincian kebutuhan</span><strong id="detailStatus" class="pending">Lengkapi isian</strong></p>
                        <p><span>Justifikasi</span><strong id="statusReason" class="pending">Belum diisi</strong></p>
                        <p><span>Surat usulan PDF</span><strong id="statusLetter" class="pending">Belum dipilih</strong></p>
                    </div>

                    <div class="cr-summary-actions">
                        <button class="rb-save-button" type="submit">
                            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M22 2 11 13M22 2l-7 20-4-9-9-4Z"/></svg>
                            <span>Kirim Permintaan</span>
                        </button>
                        <a class="rb-cancel-button" href="{{ route('rkbu.change-requests.index') }}">Batal &amp; Kembali ke Daftar</a>
                    </div>
                </div>
            </aside>
        </div>

        <div class="cr-mobile-bar" aria-live="polite">
            <div class="cr-mobile-bar-total">
                <small id="mobileTotalLabel">Estimasi Usulan</small>
                <strong id="mobileTotalValue">Rp 0</strong>
            </div>
            <div class="cr-mobile-bar-actions">
                <a href="#requestSummaryPanel" class="cr-mobile-summary-link">Ringkasan</a>
                <button type="submit" class="cr-mobile-submit">Kirim</button>
            </div>
        </div>
    </form>
</main>
@endsection
@push('scripts')
<script src="{{ asset('js/rkbu-management.js') }}?v=20261213-1" defer></script>
<script>
(() => {
    const form = document.getElementById('rkbuChangeRequestForm');
    const moduleSelect = document.getElementById('changeModule');
    const typeSelect = document.getElementById('changeType');
    const fundingSelect = document.getElementById('fundingSource');
    const typeButtons = document.querySelectorAll('.cr-mode-switch [data-change-type]');
    const recordField = document.getElementById('sourceRecordField');
    const recordSelect = document.getElementById('sourceRecord');
    const sourceFormulaPanel = document.getElementById('sourceFormulaPanel');
    const shiftDetails = document.getElementById('shiftDetails');
    const targetSubcategory = document.getElementById('targetSubcategory');
    const additionAmount = document.getElementById('additionAmount');
    const amountPreview = document.getElementById('additionAmountPreview');
    const subtotalPreview = document.getElementById('additionSubtotalPreview');
    const taxLabelPreview = document.getElementById('additionTaxLabel');
    const taxPreview = document.getElementById('additionTaxPreview');
    const additionBreakdown = document.getElementById('additionBreakdown');
    const shiftSummaryBox = document.getElementById('shiftSummaryBox');
    const shiftOriginCard = document.getElementById('shiftOriginCard');
    const shiftOriginAmount = document.getElementById('shiftOriginAmount');
    const shiftAmountInput = document.getElementById('shiftAmount');
    const shiftDeltaNote = document.getElementById('shiftDeltaNote');
    const itemSummary = document.getElementById('requestItemName');
    const moduleSummary = document.getElementById('requestModuleName');
    const subcatSummary = document.getElementById('requestSubcategoryName');
    const activeModulePill = document.getElementById('activeModulePill');
    const typeBadge = document.getElementById('requestTypeBadge');
    const statusGeneral = document.getElementById('statusGeneral');
    const detailStatus = document.getElementById('detailStatus');
    const statusReason = document.getElementById('statusReason');
    const statusLetter = document.getElementById('statusLetter');
    const reasonInput = document.getElementById('reasonInput');
    const reasonCount = document.getElementById('reasonCount');
    const letterInput = document.getElementById('letterInput');
    const mobileTotalLabel = document.getElementById('mobileTotalLabel');
    const mobileTotalValue = document.getElementById('mobileTotalValue');

    const money = new Intl.NumberFormat('id-ID', {style: 'currency', currency: 'IDR', maximumFractionDigits: 0});
    const activeDetailSection = () => form.querySelector(`[data-detail-module="${moduleSelect.value}"]`);
    const detailField = (name) => activeDetailSection()?.querySelector(`[name="detail[${name}]"]`);
    const val = (name, fallback = 0) => Number(detailField(name)?.value || fallback);
    const checked = (name) => Boolean(detailField(name)?.checked);

    const setStatus = (element, ok, okText, pendingText) => {
        if (!element) return;
        element.textContent = ok ? okText : pendingText;
        element.classList.toggle('pending', !ok);
    };

    const shiftingItemName = () => {
        if (typeSelect.value === 'pergeseran') {
            return shiftDetails.querySelector('[data-shift-field] input')?.value.trim() || '';
        }
        return activeDetailSection()?.querySelector('[name="detail[nama_barang]"], [name="detail[nama_pegawai]"]')?.value.trim() || '';
    };

    const formatFileSize = (bytes) => {
        if (!bytes) return '';
        if (bytes < 1024 * 1024) return `${Math.max(1, Math.round(bytes / 1024))} KB`;
        return `${(bytes / (1024 * 1024)).toFixed(2)} MB`;
    };

    const updateFileCards = () => {
        form.querySelectorAll('[data-file-input]').forEach((input) => {
            const card = input.closest('[data-file-card]');
            const file = input.files?.[0];
            const status = card?.querySelector('[data-file-status]');
            const title = card?.querySelector('[data-file-title]');
            card?.classList.toggle('has-file', Boolean(file));
            if (file) {
                if (title) title.textContent = file.name;
                if (status) status.textContent = `${file.name} · ${formatFileSize(file.size)}`;
            } else {
                if (title) title.textContent = 'Klik atau seret file PDF ke sini';
                if (status) {
                    status.textContent = input.id === 'letterInput'
                        ? 'Format wajib PDF · Maksimum 10 MB · Disimpan sebagai dokumen KAP'
                        : 'PDF, Gambar, Office · Maks 5 MB';
                }
            }
        });
    };

    const syncTaxHints = () => {
        const section = activeDetailSection();
        const taxCard = section?.querySelector('[data-tax-card]');
        if (!taxCard) return;
        const toggle = taxCard.querySelector('[data-tax-toggle]');
        const rateSelect = taxCard.querySelector('[data-tax-rate]');
        const hint = taxCard.querySelector('[data-tax-hint]');
        const rate = Number(rateSelect?.value || 0);
        taxCard.classList.toggle('is-active', Boolean(toggle?.checked));
        if (hint) {
            hint.textContent = toggle?.checked
                ? (rate > 0 ? `PPN ${rate}% diterapkan pada perhitungan anggaran.` : 'Pilih persentase PPN di samping kanan.')
                : 'Aktifkan jika harga satuan belum termasuk PPN.';
        }
    };

    const calculate = () => {
        const module = moduleSelect.value;
        const shifting = typeSelect.value === 'pergeseran';
        let subtotal = 0;
        let taxAmount = 0;
        let taxRate = 0;
        let total = 0;

        if (module === 'pegawai') {
            const months = val('bulan');
            const salary = val('gaji_pokok') * months * val('koefisien_gaji') * (1 + (val('bpjs_kesehatan') + val('bpjs_tk') + val('bpjs_jht')) / 100);
            total = salary + val('remunerasi') * months * val('koefisien_remunerasi');
            subtotal = total;
        } else {
            const quantity = module === 'persediaan' ? val('rencana_pengadaan_tahun_x1') : val('volume_1') * (val('volume_2', 1) || 1);
            subtotal = quantity * val('harga_satuan');
            taxRate = checked('is_ppn') ? val('ppn') : 0;
            taxAmount = subtotal * taxRate / 100;
            total = subtotal + taxAmount;
        }

        const safeTotal = Number.isFinite(total) ? total : 0;
        const safeSubtotal = Number.isFinite(subtotal) ? subtotal : 0;
        const safeTax = Number.isFinite(taxAmount) ? taxAmount : 0;

        additionAmount.value = safeTotal.toFixed(2);
        amountPreview.value = money.format(safeTotal);
        if (subtotalPreview) subtotalPreview.textContent = money.format(safeSubtotal);
        if (taxLabelPreview) taxLabelPreview.textContent = `PPN (${taxRate}%)`;
        if (taxPreview) taxPreview.textContent = `+ ${money.format(safeTax)}`;

        const moduleLabel = moduleSelect.options[moduleSelect.selectedIndex]?.textContent.trim() || 'Pilih modul RKBU';
        const fundingLabel = fundingSelect?.value || 'BLUD';
        const itemName = shiftingItemName();
        const selectedSubcat = targetSubcategory.value ? targetSubcategory.options[targetSubcategory.selectedIndex]?.textContent.trim() : '';

        itemSummary.textContent = itemName || (shifting ? 'Pergeseran / Pengurangan RKBU' : 'Permintaan RKBU Baru');
        moduleSummary.textContent = `${moduleLabel} · ${fundingLabel}`;
        if (activeModulePill) activeModulePill.textContent = moduleLabel;
        if (subcatSummary) subcatSummary.textContent = selectedSubcat || 'Subkategori belum dipilih';
        typeBadge.textContent = shifting ? 'Pergeseran' : 'Usulan Baru';

        // Shifting origin & delta calculation
        const selectedRecordOption = recordSelect.options[recordSelect.selectedIndex];
        const originBudget = Number(selectedRecordOption?.dataset.total || 0);
        const hasOrigin = shifting && Boolean(recordSelect.value);
        if (sourceFormulaPanel) {
            sourceFormulaPanel.hidden = !hasOrigin;
            if (hasOrigin) {
                const option = selectedRecordOption;
                const originModule = option.dataset.module;
                const quantity = Number(option.dataset.quantity || 0);
                const volume1 = Number(option.dataset.volume1 || 0);
                const volume2 = Number(option.dataset.volume2 || 1);
                const availableVolume = Number(option.dataset.availableVolume || 0);
                const availableBudget = Number(option.dataset.available || 0);
                const unit1 = option.dataset.unit1 || 'Unit';
                const unit2 = option.dataset.unit2 || '';
                const maxVolume = originModule === 'pegawai' || originModule === 'persediaan'
                    ? availableVolume
                    : Math.min(volume1, availableVolume / Math.max(volume2, 1));
                const afterVolumeInput = sourceFormulaPanel.querySelector('[data-origin-quantity]');
                if (afterVolumeInput.dataset.originSourceId !== option.value || afterVolumeInput.value === '') {
                    afterVolumeInput.value = afterVolumeInput.dataset.originSourceId === option.value && afterVolumeInput.value !== ''
                        ? afterVolumeInput.value
                        : String(originModule === 'pegawai' || originModule === 'persediaan' ? quantity : volume1);
                    afterVolumeInput.dataset.originSourceId = option.value;
                }
                const currentVolume = originModule === 'pegawai' || originModule === 'persediaan' ? quantity : volume1;
                const remainingMinimum = Math.max(0, currentVolume - maxVolume);
                const afterVolume = Number(afterVolumeInput.value || currentVolume);
                const validAfterVolume = Number.isFinite(afterVolume)
                    && afterVolume >= remainingMinimum - 0.00001
                    && afterVolume < currentVolume - 0.00001
                    && afterVolume <= currentVolume
                    && (!['pegawai', 'persediaan'].includes(originModule) || Number.isInteger(afterVolume));
                afterVolumeInput.min = remainingMinimum.toFixed(2);
                afterVolumeInput.max = currentVolume.toFixed(2);
                afterVolumeInput.step = ['pegawai', 'persediaan'].includes(originModule) ? '1' : '0.01';
                afterVolumeInput.setCustomValidity(validAfterVolume ? '' : `Isi volume setelah pengurangan antara ${remainingMinimum} dan kurang dari ${currentVolume}.`);
                let formula = '';
                if (originModule === 'pegawai') {
                    formula = `Formula: ${quantity} bulan · Gaji ${money.format(Number(option.dataset.salary || 0))} × koef. ${Number(option.dataset.salaryCoefficient || 0)} + remunerasi ${money.format(Number(option.dataset.remuneration || 0))} × koef. ${Number(option.dataset.remunerationCoefficient || 0)} + BPJS ${Number(option.dataset.bpjsRate || 0)}%`;
                } else if (originModule === 'persediaan') {
                    formula = `Formula: Rencana ${quantity} ${unit1} × ${money.format(Number(option.dataset.price || 0))}${Number(option.dataset.ppn || 0) > 0 ? ` + PPN ${Number(option.dataset.ppn)}%` : ''}`;
                } else {
                    formula = `Formula: Vol ${volume1} ${unit1} × ${volume2} ${unit2} × ${money.format(Number(option.dataset.price || 0))}${Number(option.dataset.ppn || 0) > 0 ? ` + PPN ${Number(option.dataset.ppn)}%` : ''}`;
                }
                sourceFormulaPanel.querySelector('[data-origin-formula]').textContent = formula;
                sourceFormulaPanel.querySelector('[data-origin-total]').textContent = `Total Anggaran: ${money.format(originBudget)}`;
                sourceFormulaPanel.querySelector('[data-origin-balance]').textContent = `Sisa dapat dikurangi: ${money.format(availableBudget)} (maks. ${Number(maxVolume.toFixed(2))} ${originModule === 'pegawai' ? 'bulan' : unit1})`;
                sourceFormulaPanel.querySelector('[data-origin-quantity-label]').textContent = originModule === 'pegawai' ? 'Bulan Setelah Pengurangan' : (originModule === 'persediaan' ? 'Rencana Setelah Pengurangan' : 'Vol. Setelah Pengurangan');
                sourceFormulaPanel.querySelector('[data-origin-unit1]').textContent = unit1;
                sourceFormulaPanel.querySelector('[data-origin-coefficient]').textContent = originModule === 'barjas' || originModule.startsWith('modal_') ? String(volume2) : '—';
                sourceFormulaPanel.querySelector('[data-origin-unit2]').textContent = unit2 || '—';
                sourceFormulaPanel.querySelector('[data-origin-price]').textContent = Number(option.dataset.price || 0).toLocaleString('id-ID');
                sourceFormulaPanel.querySelector('[data-origin-ppn]').textContent = Number(option.dataset.ppn || 0) > 0 ? `${Number(option.dataset.ppn)}% PPN` : 'Tidak dikenakan';

                let calculatedAfter = 0;
                const shiftReduction = Number(option.dataset.shiftReduction || 0);
                const price = Number(option.dataset.price || 0);
                const ppnRate = Number(option.dataset.ppn || 0);
                if (originModule === 'pegawai') {
                    const salary = price || Number(option.dataset.salary || 0);
                    const salaryCoefficient = Number(option.dataset.salaryCoefficient || 0);
                    const remuneration = Number(option.dataset.remuneration || 0);
                    const remunerationCoefficient = Number(option.dataset.remunerationCoefficient || 0);
                    const bpjsRate = Number(option.dataset.bpjsRate || 0);
                    calculatedAfter = afterVolume * (salary * salaryCoefficient * (1 + bpjsRate / 100) + remuneration * remunerationCoefficient) - shiftReduction;
                } else if (originModule === 'persediaan') {
                    calculatedAfter = afterVolume * price * (1 + ppnRate / 100) - shiftReduction;
                } else {
                    calculatedAfter = afterVolume * volume2 * price * (1 + ppnRate / 100) - shiftReduction;
                }
                calculatedAfter = Math.max(0, Math.round(calculatedAfter * 100) / 100);
                const reductionAmount = Math.round((originBudget - calculatedAfter) * 100) / 100;
                const reductionVolume = currentVolume - afterVolume;
                const volumeMultiplier = originModule === 'pegawai' || originModule === 'persediaan' ? 1 : volume2;
                const withinBalance = reductionAmount > 0
                    && reductionAmount <= availableBudget + 0.005
                    && reductionVolume * volumeMultiplier <= availableVolume + 0.00001;
                shiftAmountInput.value = validAfterVolume && withinBalance ? calculatedAfter.toFixed(2) : '';
                if (!withinBalance && validAfterVolume) {
                    afterVolumeInput.setCustomValidity('Pengurangan melebihi sisa volume atau sisa anggaran yang tersedia.');
                }
                if (shiftDeltaNote) {
                    shiftDeltaNote.textContent = validAfterVolume && withinBalance
                        ? `Pengurangan ${money.format(reductionAmount)} · Volume tersisa ${Number(afterVolume.toFixed(2))} ${originModule === 'pegawai' ? 'bulan' : unit1}.`
                        : 'Atur volume agar pengurangan tidak melebihi sisa volume dan anggaran.';
                }
            }
        }
        if (shiftOriginCard) shiftOriginCard.hidden = !hasOrigin;
        if (hasOrigin && shiftOriginAmount) {
            shiftOriginAmount.textContent = money.format(originBudget);
        }
        const shiftTargetVal = shiftAmountInput.value !== '' ? Number(shiftAmountInput.value) : null;
        if (shiftDeltaNote) {
            if (hasOrigin && shiftTargetVal !== null && Number.isFinite(shiftTargetVal)) {
                const diff = originBudget - shiftTargetVal;
                shiftDeltaNote.textContent = diff >= 0
                    ? `Pengurangan sebesar ${money.format(diff)} dari anggaran asal.`
                    : `Penambahan sebesar ${money.format(Math.abs(diff))} dari anggaran asal.`;
            } else {
                shiftDeltaNote.textContent = 'Masukkan sisa anggaran RKBU asal setelah pengurangan.';
            }
        }

        // Mobile bar sync
        if (mobileTotalLabel) mobileTotalLabel.textContent = shifting ? 'Anggaran Setelah Perubahan' : 'Estimasi Usulan';
        if (mobileTotalValue) {
            const displayAmount = shifting ? (shiftTargetVal ?? 0) : safeTotal;
            mobileTotalValue.textContent = money.format(Number.isFinite(displayAmount) ? displayAmount : 0);
        }

        // Character counter & live completeness
        if (reasonCount && reasonInput) reasonCount.textContent = String(reasonInput.value.length);
        const generalReady = Boolean(targetSubcategory.value) && (!shifting || Boolean(recordSelect.value));
        const detailReady = shifting
            ? Boolean(itemName) && shiftAmountInput.value !== ''
            : Boolean(itemName) && safeTotal > 0;
        const reasonReady = Boolean(reasonInput?.value.trim());
        const letterReady = Boolean(letterInput?.files?.length);

        setStatus(statusGeneral, generalReady, 'Lengkap', 'Belum lengkap');
        setStatus(detailStatus, detailReady, 'Terisi', 'Lengkapi isian');
        setStatus(statusReason, reasonReady, 'Terisi', 'Belum diisi');
        setStatus(statusLetter, letterReady, 'Siap diunggah', 'Belum dipilih');

        syncTaxHints();
    };

    const refresh = () => {
        const shifting = typeSelect.value === 'pergeseran';
        const activeModule = moduleSelect.value;

        typeButtons.forEach((button) => {
            button.classList.toggle('active', button.dataset.changeType === typeSelect.value);
            try {
                const buttonUrl = new URL(button.href, window.location.origin);
                buttonUrl.searchParams.set('module', activeModule);
                buttonUrl.searchParams.set('type', button.dataset.changeType);
                button.href = buttonUrl.toString();
            } catch (_) {}
        });

        shiftDetails.hidden = !shifting;
        recordField.hidden = !shifting;
        const recordSearchInput = recordSelect.closest('.rb-select2')?.querySelector('input');
        recordSelect.disabled = !shifting;
        if (recordSearchInput) {
            recordSearchInput.disabled = !shifting;
            recordSearchInput.required = shifting;
            if (!shifting) recordSearchInput.setCustomValidity('');
        } else {
            recordSelect.required = shifting;
        }
        shiftSummaryBox.hidden = !shifting;
        additionBreakdown.hidden = shifting;
        document.getElementById('additionAmountField').hidden = shifting;
        document.getElementById('additionDetails').hidden = shifting;
        shiftAmountInput.disabled = !shifting;
        shiftAmountInput.required = shifting;
        additionAmount.disabled = shifting;

        form.querySelectorAll('[data-shift-field]').forEach((field) => {
            field.hidden = !shifting;
            const input = field.querySelector('input,textarea');
            input.required = shifting && field.querySelector('span')?.textContent.includes('*');
            input.disabled = !shifting;
        });

        form.querySelectorAll('[data-detail-module]').forEach((section) => {
            const active = !shifting && section.dataset.detailModule === activeModule;
            section.hidden = !active;
            section.querySelectorAll('input,textarea,select').forEach((input) => {
                input.disabled = !active;
            });
        });

        [...recordSelect.options].forEach((option) => {
            if (!option.dataset.module) return;
            const mismatch = option.dataset.module !== activeModule;
            option.hidden = mismatch;
            option.disabled = mismatch;
            if (mismatch && option.selected) recordSelect.value = '';
        });
        recordSelect.dispatchEvent(new Event('change'));

        [...targetSubcategory.options].forEach((option) => {
            if (!option.dataset.modules) return;
            const mismatch = !option.dataset.modules.split(',').includes(activeModule);
            option.hidden = mismatch;
            option.disabled = mismatch;
            if (mismatch && option.selected) targetSubcategory.value = '';
        });
        targetSubcategory.dispatchEvent(new Event('change'));

        try {
            const url = new URL(window.location.href);
            url.searchParams.set('type', typeSelect.value);
            url.searchParams.set('module', activeModule);
            window.history.replaceState({}, '', url);
        } catch (_) {}

        calculate();
    };

    // Smart PPN toggle UX
    form.addEventListener('change', (event) => {
        const target = event.target;
        if (target.matches('[data-tax-toggle]')) {
            const rateSelect = target.closest('[data-tax-card]')?.querySelector('[data-tax-rate]');
            if (target.checked && rateSelect && Number(rateSelect.value || 0) === 0) {
                const firstPositive = [...rateSelect.options].find((opt) => Number(opt.value) > 0);
                if (firstPositive) rateSelect.value = firstPositive.value;
            }
        }
        if (target.matches('[data-tax-rate]')) {
            const toggle = target.closest('[data-tax-card]')?.querySelector('[data-tax-toggle]');
            if (toggle) toggle.checked = Number(target.value || 0) > 0;
        }
        if (target.matches('[data-file-input]')) {
            updateFileCards();
        }
        calculate();
    });

    form.addEventListener('input', calculate);
    typeSelect.addEventListener('change', refresh);
    moduleSelect.addEventListener('change', refresh);

    typeButtons.forEach((button) => {
        button.addEventListener('click', (event) => {
            if (event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) return;
            event.preventDefault();
            const nextType = button.dataset.changeType;
            if (typeSelect.value !== nextType) {
                typeSelect.value = nextType;
                typeSelect.dispatchEvent(new Event('change'));
            }
        });
    });

    form.addEventListener('submit', (event) => {
        if (typeSelect.value === 'pergeseran') {
            const recordInput = recordSelect.closest('.rb-select2')?.querySelector('input');
            if (recordInput && !recordSelect.value) {
                event.preventDefault();
                recordInput.setCustomValidity('Pilih RKBU asal untuk permintaan pergeseran.');
                recordInput.focus();
                recordInput.reportValidity();
                return;
            }
            recordInput?.setCustomValidity('');
        }
        const searchableInput = targetSubcategory.closest('.rb-select2')?.querySelector('input');
        if (searchableInput) {
            if (!targetSubcategory.value) {
                event.preventDefault();
                searchableInput.setCustomValidity('Pilih subkategori tujuan yang sesuai.');
                searchableInput.focus();
                searchableInput.reportValidity();
                return;
            }
            searchableInput.setCustomValidity('');
        }
    });

    updateFileCards();
    refresh();
})();
</script>
@endpush
