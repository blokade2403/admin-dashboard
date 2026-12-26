@extends('layouts.admin')
@section('title', 'Ajukan Paket Pergeseran RKBU')
@section('breadcrumb', 'Perencanaan / Paket Pergeseran RKBU')
@push('styles')
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=JetBrains+Mono:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/rkbu-management.css') }}">
    <link rel="stylesheet" href="{{ asset('css/rkbu-change-requests.css') }}">
    <link rel="stylesheet" href="{{ asset('css/rkbu-change-requests-form.css') }}">
    <link rel="stylesheet" href="{{ asset('css/rkbu-transfer-package.css') }}">
@endpush
@section('content')
<main class="rkbu-management cr-page cr-form-page cr-transfer-package">
    <div class="cr-pkg-shell">
        <section class="cr-package-hero">
            <div class="cr-package-hero-top">
                <a class="cr-back-link" href="{{ route('rkbu.change-requests.index') }}">
                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="m12 19-7-7 7-7"/><path d="M19 12H5"/></svg>
                    <span>Kembali ke Permintaan</span>
                </a>
                <span class="cr-phase-chip">
                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M8 2v4"/><path d="M16 2v4"/><rect width="18" height="18" x="3" y="4" rx="2"/><path d="M3 10h18"/><path d="m9 16 2 2 4-4"/></svg>
                    <span>{{ session('tahun_anggaran', 'TA Aktif') }} Â· {{ $phaseName }}</span>
                </span>
            </div>
            <header class="cr-form-heading">
                <div class="cr-heading-copy">
                    <span class="cr-eyebrow">Perencanaan RKBU</span>
                    <h1>{{ $packageMode === 'lintas_unit' ? 'Ajukan Paket Lintas Unit' : 'Ajukan Paket Pergeseran RKBU' }}</h1>
                    <p>{{ $packageMode === 'lintas_unit' ? 'Sumber tetap dibatasi pada cakupan KSP/Ka.Ins aktif; tujuan dapat dipilih dari unit lain.' : 'Sumber dan tujuan dipilih dari detail RKBU dalam cakupan KSP/Ka.Ins aktif.' }}</p>
                </div>
            </header>
        </section>

        <section class="cr-package-summary" aria-label="Ringkasan nilai paket" aria-live="polite">
            <article class="cr-package-summary-item is-reduction">
                <div class="cr-summary-label">
                    <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="10"/><path d="M12 8v8"/><path d="m8 12 4 4 4-4"/></svg>
                    <span>Total Pengurangan</span>
                </div>
                <strong data-package-total="reduction">Rp 0</strong>
            </article>
            <article class="cr-package-summary-item is-addition">
                <div class="cr-summary-label">
                    <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="10"/><path d="m16 12-4-4-4 4"/><path d="M12 16V8"/></svg>
                    <span>Total Penambahan</span>
                </div>
                <strong data-package-total="addition">Rp 0</strong>
            </article>
            <article class="cr-package-summary-item is-net">
                <div class="cr-summary-net-copy">
                    <div class="cr-summary-label">
                        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="m16 16 3-8 3 8c-.87.65-1.92 1-3 1s-2.13-.35-3-1Z"/><path d="m2 16 3-8 3 8c-.87.65-1.92 1-3 1s-2.13-.35-3-1Z"/><path d="M7 21h10"/><path d="M12 3v18"/><path d="M3 7h2c2 0 5-1 7-2 2 1 5 2 7 2h2"/></svg>
                        <span>Sisa Pagu / Selisih</span>
                    </div>
                    <strong data-package-total="net">Rp 0</strong>
                </div>
                <span class="cr-package-balance-status is-balanced" data-package-balance-status>Seimbang</span>
            </article>
        </section>

        @if($errors->any())
            <div class="rm-alert error cr-alert-banner" role="alert">
                <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="10"/><path d="M12 8v4"/><path d="M12 16h.01"/></svg>
                <div>
                    <strong>Periksa kembali paket</strong>
                    <p>{{ $errors->first() }}</p>
                </div>
            </div>
        @endif

        <form class="rb-form-card cr-create-form" method="post" action="{{ route('rkbu.change-requests.package.store') }}" enctype="multipart/form-data" id="transferPackageForm">
            @csrf
            <input type="hidden" name="package_mode" value="{{ $packageMode }}">

            <!-- LANGKAH 1: INFORMASI PAKET -->
            <section class="cr-section-card">
                <header class="cr-section-title">
                    <span class="cr-step-badge is-sky">1</span>
                    <div class="cr-section-copy">
                        <h2>Informasi Paket</h2>
                        <p>Semua baris pengurangan dan penambahan harus berada dalam <strong>modul</strong>, <strong>sumber dana</strong>, dan <strong>rekening belanja</strong> yang sama.</p>
                    </div>
                </header>
                <div class="cr-section-body">
                    <div class="rb-form-grid">
                        <label class="rb-field">
                            <span>Modul RKBU <b>*</b></span>
                            <select name="module" id="packageModule" required>
                                @foreach($modules as $key => $module)
                                    <option value="{{ $key }}" @selected($defaultModule === $key)>{{ $module['label'] }}</option>
                                @endforeach
                            </select>
                        </label>
                        <label class="rb-field">
                            <span>Sumber Dana <b>*</b></span>
                            <select name="jenis_sumber_dana" required>
                                <option value="BLUD" @selected(old('jenis_sumber_dana', 'BLUD') === 'BLUD')>BLUD</option>
                                <option value="Non BLUD" @selected(old('jenis_sumber_dana') === 'Non BLUD')>Non BLUD</option>
                            </select>
                        </label>
                    </div>
                    @if($sourceRecords->isEmpty())
                        <div class="rm-alert error" role="status" style="margin-top:14px"><strong>Detail sumber dalam cakupan belum tersedia.</strong> Tidak ada detail RKBU approved pada unit-unit dalam cakupan assignment KSP/Ka.Ins Anda untuk Tahun Anggaran {{ session('tahun_anggaran', 'aktif') }}. Jika sumber berada di luar cakupan tersebut, minta KSP/Ka.Ins yang menaungi unit sumber mengajukan paket.</div>
                    @endif
                    <div class="cr-transfer-account-note" role="note">
                        <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="10"/><path d="M12 16v-4"/><path d="M12 8h.01"/></svg>
                        <p><strong>Pemetaan rekening belanja:</strong> Pastikan seluruh detail sumber dan tujuan memakai rekening belanja yang sama. Sistem memeriksa pemetaan dan sisa pagu rekening sebelum paket dikirim.</p>
                    </div>
                </div>
            </section>

            <!-- LANGKAH 2: BARIS PENGURANGAN -->
            <section class="cr-section-card">
                <header class="cr-section-title">
                    <span class="cr-step-badge is-rose">2</span>
                    <div class="cr-section-copy">
                        <h2>Baris Pengurangan</h2>
                        <p>Pilih detail RKBU sumber dan isi volume yang dikurangi. Nominal pengurangan dihitung dari volume, harga satuan, dan PPN; dibatasi sisa pagu yang belum terpakai atau dipesan.</p>
                    </div>
                    <button class="cr-pkg-add-btn is-rose" type="button" data-add-row="source">
                        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M5 12h14"/><path d="M12 5v14"/></svg>
                        <span>+ Tambah sumber</span>
                    </button>
                </header>
                <div class="cr-section-body">
                    <div class="cr-pkg-rows" id="sourceLines">
                        @foreach(old('source_lines', [['detail_id' => '', 'quantity_reduction' => '']]) as $index => $line)
                            <article class="cr-pkg-row-card is-source" data-source-row>
                                <div class="cr-pkg-row-top">
                                    <span class="cr-transfer-line-label is-source" data-line-label>Sumber #{{ $index + 1 }}</span>
                                    <button type="button" class="cr-remove-line" aria-label="Hapus baris sumber">
                                        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 6h18"/><path d="M19 6v14c0 1-1 2-2 2H7c-1 0-2-1-2-2V6"/><path d="M8 6V4c0-1 1-2 2-2h4c1 0 2 1 2 2v2"/><line x1="10" x2="10" y1="11" y2="17"/><line x1="14" x2="14" y1="11" y2="17"/></svg>
                                        <span>Hapus</span>
                                    </button>
                                </div>
                                <div class="cr-pkg-grid-12">
                                    <div class="cr-pkg-col-8">
                                        <label class="cr-transfer-field">
                                            <span>Detail RKBU Sumber (Formula, Total &amp; Sisa)</span>
                                            <select name="source_lines[{{ $index }}][detail_id]" required data-module-record data-source-select>
                                                <option value="">Pilih detail RKBU sumber</option>
                                                @foreach($sourceRecords as $record)
                                                    <option value="{{ $record->id }}" data-rkbu="{{ $record->rkbu_id }}" data-module="{{ $record->request_module }}" data-name="{{ $record->nama_barang ?? $record->nama_pegawai ?? 'Item RKBU' }}" data-total="{{ (float) $record->total_anggaran }}" data-available="{{ (float) $record->sisa_anggaran_rkbu }}" data-available-quantity="{{ (float) $record->sisa_vol_rkbu }}" data-shift-reduction="{{ $record->request_shift_reduction }}" data-quantity="{{ $record->request_quantity }}" data-volume1="{{ $record->request_volume_1 }}" data-volume2="{{ $record->request_volume_2 }}" data-unit1="{{ $record->request_unit_1 }}" data-unit2="{{ $record->request_unit_2 }}" data-price="{{ $record->request_price }}" data-ppn="{{ $record->request_ppn }}" data-salary="{{ $record->request_salary }}" data-salary-coefficient="{{ $record->request_salary_coefficient }}" data-remuneration="{{ $record->request_remuneration }}" data-remuneration-coefficient="{{ $record->request_remuneration_coefficient }}" data-bpjs-rate="{{ $record->request_bpjs_rate }}" @selected(($line['detail_id'] ?? '') === $record->id)>
                                                        {{ $record->rkbu?->subKategoriRkbu?->kode_sub_kategori_rkbu }} {{ $record->rkbu?->subKategoriRkbu?->nama_sub_kategori_rkbu }} - {{ $record->rkbu?->nomor_rkbu }} - {{ $record->nama_barang ?? $record->nama_pegawai ?? 'Item RKBU' }} - {{ $record->rkbu?->unit?->nama_unit ?? 'Unit tidak tersedia' }}
                                                    </option>
                                                @endforeach
                                            </select>
                                        </label>

                                        <div class="cr-pkg-info-box">
                                            <div class="cr-pkg-info-row">
                                                <span class="cr-pkg-mono" data-source-formula>Pilih detail untuk melihat rumus anggaran.</span>
                                                <strong class="cr-pkg-total-budget" data-source-total-budget></strong>
                                            </div>
                                            <div class="cr-pkg-info-divider">
                                                <span class="cr-source-available" data-source-available aria-live="polite">Pilih detail untuk melihat sisa yang dapat dikurangi.</span>
                                            </div>
                                        </div>

                                        @include('rkbu.change-requests.partials.transfer-formula-fields')
                                    </div>

                                    <div class="cr-pkg-col-4 cr-pkg-calc-card">
                                        <div class="cr-pkg-calc-top">
                                            <div class="cr-pkg-calc-label-row">
                                                <label for="source-vol-{{ $index }}">Volume Dikurangi</label>
                                                <span class="cr-pkg-max-badge" data-source-max-label>Maks: -</span>
                                            </div>
                                            <div class="cr-pkg-input-unit">
                                                <input type="number" id="source-vol-{{ $index }}" name="source_lines[{{ $index }}][quantity_reduction]" min="0.01" step="0.01" value="{{ $line['quantity_reduction'] ?? '' }}" data-source-quantity-reduction required placeholder="0">
                                                <span class="cr-pkg-unit-pill" data-source-unit>Unit</span>
                                            </div>
                                            <small class="cr-pkg-preview-hint" data-source-reduction-preview>Nominal pengurangan akan dihitung otomatis.</small>
                                        </div>
                                        <div class="cr-pkg-calc-footer">
                                            <span>Nominal Pengurangan</span>
                                            <strong class="is-rose" data-source-reduction-display>Rp 0</strong>
                                            <input type="hidden" data-source-reduction-amount value="0">
                                        </div>
                                    </div>
                                </div>
                            </article>
                        @endforeach
                    </div>
                </div>
            </section>

            <!-- LANGKAH 3: BARIS PENAMBAHAN -->
            <section class="cr-section-card">
                <header class="cr-section-title">
                    <span class="cr-step-badge is-emerald">3</span>
                    <div class="cr-section-copy">
                        <h2>Baris Penambahan</h2>
                        <p>Pilih detail RKBU tujuan untuk menambah volume berdasarkan harga/komponen tersimpan, atau buat <strong>Draft baru</strong>.</p>
                    </div>
                    <button class="cr-pkg-add-btn is-emerald" type="button" data-add-row="destination">
                        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M5 12h14"/><path d="M12 5v14"/></svg>
                        <span>+ Tambah tujuan</span>
                    </button>
                </header>
                <div class="cr-section-body">
                    <div class="cr-pkg-rows" id="destinationLines">
                        @foreach(old('destination_lines', [['type' => 'existing', 'detail_id' => '', 'additional_quantity' => '', 'sub_kategori_rkbu_id' => '', 'nama_barang' => '', 'spesifikasi' => '', 'amount' => '']]) as $index => $line)
                            <article class="cr-pkg-row-card is-destination" data-destination-row>
                                <div class="cr-pkg-row-top">
                                    <span class="cr-transfer-line-label is-destination" data-line-label>Tujuan #{{ $index + 1 }}</span>
                                    <button type="button" class="cr-remove-line" aria-label="Hapus baris tujuan">
                                        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 6h18"/><path d="M19 6v14c0 1-1 2-2 2H7c-1 0-2-1-2-2V6"/><path d="M8 6V4c0-1 1-2 2-2h4c1 0 2 1 2 2v2"/><line x1="10" x2="10" y1="11" y2="17"/><line x1="14" x2="14" y1="11" y2="17"/></svg>
                                        <span>Hapus</span>
                                    </button>
                                </div>
                                <div class="cr-pkg-grid-12">
                                    <div class="cr-pkg-col-3">
                                        <label class="cr-transfer-field">
                                            <span>Jenis Tujuan</span>
                                            <select name="destination_lines[{{ $index }}][type]" data-destination-type required class="is-bold-select">
                                                <option value="existing" @selected(($line['type'] ?? 'existing') === 'existing')>RKBU yang ada</option>
                                                <option value="new" @selected(($line['type'] ?? '') === 'new')>Draft baru</option>
                                            </select>
                                        </label>
                                    </div>

                                    <div class="cr-pkg-col-5 cr-pkg-stack">
                                        <label class="cr-transfer-field" data-existing-target-field>
                                            <span>Detail RKBU Tujuan</span>
                                            <select name="destination_lines[{{ $index }}][detail_id]" data-existing-target data-module-record>
                                                <option value="">Pilih detail RKBU tujuan</option>
                                                @foreach($destinationRecords as $record)
                                                    <option value="{{ $record->id }}" data-module="{{ $record->request_module }}" data-name="{{ $record->nama_barang ?? $record->nama_pegawai ?? 'Item RKBU' }}" data-total="{{ (float) $record->total_anggaran }}" data-quantity="{{ $record->request_quantity }}" data-volume1="{{ $record->request_volume_1 }}" data-volume2="{{ $record->request_volume_2 }}" data-unit1="{{ $record->request_unit_1 }}" data-unit2="{{ $record->request_unit_2 }}" data-price="{{ $record->request_price }}" data-ppn="{{ $record->request_ppn }}" data-salary="{{ $record->request_salary }}" data-salary-coefficient="{{ $record->request_salary_coefficient }}" data-remuneration="{{ $record->request_remuneration }}" data-remuneration-coefficient="{{ $record->request_remuneration_coefficient }}" data-bpjs-rate="{{ $record->request_bpjs_rate }}" @selected(($line['detail_id'] ?? '') === $record->id)>
                                                        {{ $record->rkbu?->subKategoriRkbu?->kode_sub_kategori_rkbu }} {{ $record->rkbu?->subKategoriRkbu?->nama_sub_kategori_rkbu }} - {{ $record->rkbu?->nomor_rkbu }} - {{ $record->nama_barang ?? $record->nama_pegawai ?? 'Item RKBU' }} — {{ $record->rkbu?->unit?->nama_unit ?? 'Unit tidak diketahui' }}
                                                    </option>
                                                @endforeach
                                            </select>
                                        </label>

                                        <div class="cr-pkg-info-box" data-existing-preview-box>
                                            <p class="cr-pkg-mono" data-formula-preview>Pilih detail RKBU untuk melihat perkiraan nilai tambah.</p>
                                        </div>

                                        @include('rkbu.change-requests.partials.transfer-formula-fields')

                                        <label class="cr-transfer-field" data-new-target-field>
                                            <span>Subkategori Draft Baru</span>
                                            <select name="destination_lines[{{ $index }}][sub_kategori_rkbu_id]" data-new-target disabled>
                                                <option value="">Pilih subkategori draft</option>
                                                @foreach($subcategories as $subcategory)
                                                    <option value="{{ $subcategory->id_sub_kategori_rkbu }}" data-modules="{{ $subcategory->request_modules }}" @selected(($line['sub_kategori_rkbu_id'] ?? '') === $subcategory->id_sub_kategori_rkbu)>
                                                        {{ $subcategory->kode_sub_kategori_rkbu }} â€” {{ $subcategory->nama_sub_kategori_rkbu }}
                                                    </option>
                                                @endforeach
                                            </select>
                                        </label>

                                        <div class="cr-pkg-stack" data-new-fields>
                                            <label class="cr-transfer-field">
                                                <span>Nama Item <b>*</b></span>
                                                <input name="destination_lines[{{ $index }}][nama_barang]" maxlength="255" value="{{ $line['nama_barang'] ?? '' }}" placeholder="Nama item tujuan draft baru...">
                                            </label>
                                            <label class="cr-transfer-field">
                                                <span>Spesifikasi</span>
                                                <textarea name="destination_lines[{{ $index }}][spesifikasi]" rows="2" maxlength="5000" placeholder="Spesifikasi teknis (opsional)">{{ $line['spesifikasi'] ?? '' }}</textarea>
                                            </label>
                                        </div>
                                    </div>

                                    <div class="cr-pkg-col-4 cr-pkg-calc-card">
                                        <div class="cr-pkg-calc-top" data-existing-fields>
                                            <div class="cr-pkg-calc-label-row">
                                                <label>Volume Tambahan</label>
                                            </div>
                                            <div class="cr-pkg-input-unit">
                                                <input type="number" name="destination_lines[{{ $index }}][additional_quantity]" min="0.01" step="0.01" value="{{ $line['additional_quantity'] ?? '' }}" data-additional-quantity placeholder="0">
                                                <span class="cr-pkg-unit-pill" data-dest-unit>Unit</span>
                                            </div>
                                        </div>

                                        <div class="cr-pkg-calc-top" data-new-amount-wrap hidden>
                                            <div class="cr-pkg-calc-label-row">
                                                <label>Nilai Tambah Draft (Rp)</label>
                                            </div>
                                            <div class="cr-pkg-input-rp">
                                                <span class="cr-pkg-rp-prefix">Rp</span>
                                                <input type="number" name="destination_lines[{{ $index }}][amount]" min="0.01" step="0.01" value="{{ $line['amount'] ?? '' }}" data-addition-amount placeholder="0">
                                            </div>
                                        </div>

                                        <div class="cr-pkg-calc-footer">
                                            <span>Nominal Penambahan</span>
                                            <strong class="is-emerald" data-addition-display>Rp 0</strong>
                                        </div>
                                    </div>
                                </div>
                            </article>
                        @endforeach
                    </div>

                    <div class="cr-pkg-step3-footer">
                        <p class="cr-muted">
                            Untuk detail RKBU yang sudah ada, nilai tambah dihitung otomatis dari volume tambahan, harga satuan, koefisien, dan PPN. <em>Draft baru</em> dibuat dengan nilai tambah sebagai rincian awal sebelum masuk alur persetujuan (<em>workflow approval</em>).
                        </p>
                        <div class="cr-summary-breakdown" id="packageTotals" aria-live="polite">
                            <div><span>Total pengurangan</span><b data-package-total="reduction">Rp 0</b></div>
                            <div><span>Total penambahan</span><b data-package-total="addition">Rp 0</b></div>
                            <div class="is-net"><span>Pengurangan bersih / sisa pagu</span><b data-package-total="net">Rp 0</b></div>
                        </div>
                    </div>
                </div>
            </section>

            <!-- LANGKAH 4: JUSTIFIKASI & SURAT USULAN -->
            <section class="cr-section-card">
                <header class="cr-section-title">
                    <span class="cr-step-badge is-dark">4</span>
                    <div class="cr-section-copy">
                        <h2>Justifikasi &amp; Surat Usulan</h2>
                        <p>Jelaskan urgensi pergeseran anggaran secara jelas dan lampirkan surat usulan resmi berformat PDF.</p>
                    </div>
                </header>
                <div class="cr-section-body">
                    <div class="rb-form-grid cr-justification-grid">
                        <label class="rb-field rb-wide">
                            <span>Alasan Pergeseran <b>*</b></span>
                            <textarea name="alasan" rows="3" maxlength="5000" required placeholder="Contoh: Penyesuaian kebutuhan operasional unit pelayanan dan pemeliharaan sarana prasarana pada triwulan berjalan...">{{ old('alasan') }}</textarea>
                        </label>
                        <div class="rb-field rb-wide cr-upload-field">
                            <span>Surat Usulan PDF <b>*</b></span>
                            <div class="cr-upload-dropzone" data-pdf-dropzone>
                                <input type="file" name="surat_usulan" id="suratUsulanInput" accept="application/pdf,.pdf" required>
                                <div class="cr-upload-empty" data-pdf-empty>
                                    <span class="cr-upload-icon" aria-hidden="true">
                                        <svg viewBox="0 0 24 24"><path d="M15 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V7Z"/><path d="M14 2v4a2 2 0 0 0 2 2h4"/><path d="M12 12v6"/><path d="m15 15-3-3-3 3"/></svg>
                                    </span>
                                    <strong>Tarik &amp; lepas berkas PDF ke sini, atau <u>pilih berkas</u></strong>
                                    <small>Hanya file PDF resmi Â· Maksimal 10 MB</small>
                                </div>
                                <div class="cr-upload-preview" data-pdf-preview hidden>
                                    <div class="cr-upload-file-meta">
                                        <span class="cr-upload-file-icon" aria-hidden="true">
                                            <svg viewBox="0 0 24 24"><path d="M15 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V7Z"/><path d="M14 2v4a2 2 0 0 0 2 2h4"/><path d="M10 9H8"/><path d="M16 13H8"/><path d="M16 17H8"/></svg>
                                        </span>
                                        <div class="cr-upload-file-text">
                                            <strong data-pdf-name>surat_usulan.pdf</strong>
                                            <small data-pdf-size>0 KB â€¢ Berkas PDF siap dilampirkan</small>
                                        </div>
                                    </div>
                                    <button type="button" class="cr-upload-remove" data-pdf-remove title="Hapus file PDF" aria-label="Hapus file PDF">
                                        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 6h18"/><path d="M19 6v14c0 1-1 2-2 2H7c-1 0-2-1-2-2V6"/><path d="M8 6V4c0-1 1-2 2-2h4c1 0 2 1 2 2v2"/><line x1="10" x2="10" y1="11" y2="17"/><line x1="14" x2="14" y1="11" y2="17"/></svg>
                                    </button>
                                </div>
                            </div>
                            <small class="cr-upload-error" data-pdf-error hidden></small>
                        </div>
                    </div>
                </div>
            </section>

            <!-- FOOTER AKSI -->
            <div class="cr-summary-actions">
                <p>Pastikan <strong>Total Penambahan</strong> tidak melebihi <strong>Total Pengurangan</strong> agar paket valid.</p>
                <div class="cr-summary-action-buttons">
                    <a class="rb-cancel-button" href="{{ route('rkbu.change-requests.index') }}">Batal</a>
                    <button class="rb-save-button" type="submit">
                        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M14.536 21.686a.5.5 0 0 0 .937-.024l6.5-19a.496.496 0 0 0-.635-.635l-19 6.5a.5.5 0 0 0-.024.937l7.93 3.18a2 2 0 0 1 1.112 1.11z"/><path d="m21.854 2.147-10.94 10.939"/></svg>
                        <span>Kirim Paket untuk Konfirmasi</span>
                    </button>
                </div>
            </div>
        </form>
    </div>
</main>

<template id="sourceRowTemplate">
    <article class="cr-pkg-row-card is-source" data-source-row>
        <div class="cr-pkg-row-top">
            <span class="cr-transfer-line-label is-source" data-line-label>Sumber</span>
            <button type="button" class="cr-remove-line" aria-label="Hapus baris sumber">
                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 6h18"/><path d="M19 6v14c0 1-1 2-2 2H7c-1 0-2-1-2-2V6"/><path d="M8 6V4c0-1 1-2 2-2h4c1 0 2 1 2 2v2"/><line x1="10" x2="10" y1="11" y2="17"/><line x1="14" x2="14" y1="11" y2="17"/></svg>
                <span>Hapus</span>
            </button>
        </div>
        <div class="cr-pkg-grid-12">
            <div class="cr-pkg-col-8">
                <label class="cr-transfer-field">
                    <span>Detail RKBU Sumber (Formula, Total &amp; Sisa)</span>
                    <select data-name="detail_id" required data-module-record data-source-select>
                        <option value="">Pilih detail RKBU sumber</option>
                        @foreach($sourceRecords as $record)
                            <option value="{{ $record->id }}" data-rkbu="{{ $record->rkbu_id }}" data-module="{{ $record->request_module }}" data-name="{{ $record->nama_barang ?? $record->nama_pegawai ?? 'Item RKBU' }}" data-total="{{ (float) $record->total_anggaran }}" data-available="{{ (float) $record->sisa_anggaran_rkbu }}" data-available-quantity="{{ (float) $record->sisa_vol_rkbu }}" data-shift-reduction="{{ $record->request_shift_reduction }}" data-quantity="{{ $record->request_quantity }}" data-volume1="{{ $record->request_volume_1 }}" data-volume2="{{ $record->request_volume_2 }}" data-unit1="{{ $record->request_unit_1 }}" data-unit2="{{ $record->request_unit_2 }}" data-price="{{ $record->request_price }}" data-ppn="{{ $record->request_ppn }}" data-salary="{{ $record->request_salary }}" data-salary-coefficient="{{ $record->request_salary_coefficient }}" data-remuneration="{{ $record->request_remuneration }}" data-remuneration-coefficient="{{ $record->request_remuneration_coefficient }}" data-bpjs-rate="{{ $record->request_bpjs_rate }}">
                                {{ $record->rkbu?->subKategoriRkbu?->kode_sub_kategori_rkbu }} {{ $record->rkbu?->subKategoriRkbu?->nama_sub_kategori_rkbu }} - {{ $record->rkbu?->nomor_rkbu }} - {{ $record->nama_barang ?? $record->nama_pegawai ?? 'Item RKBU' }} - {{ $record->rkbu?->unit?->nama_unit ?? 'Unit tidak tersedia' }}
                            </option>
                        @endforeach
                    </select>
                </label>

                <div class="cr-pkg-info-box">
                    <div class="cr-pkg-info-row">
                        <span class="cr-pkg-mono" data-source-formula>Pilih detail untuk melihat rumus anggaran.</span>
                        <strong class="cr-pkg-total-budget" data-source-total-budget></strong>
                    </div>
                    <div class="cr-pkg-info-divider">
                        <span class="cr-source-available" data-source-available aria-live="polite">Pilih detail untuk melihat sisa yang dapat dikurangi.</span>
                    </div>
                </div>

                @include('rkbu.change-requests.partials.transfer-formula-fields')
            </div>

            <div class="cr-pkg-col-4 cr-pkg-calc-card">
                <div class="cr-pkg-calc-top">
                    <div class="cr-pkg-calc-label-row">
                        <label>Volume Dikurangi</label>
                        <span class="cr-pkg-max-badge" data-source-max-label>Maks: -</span>
                    </div>
                    <div class="cr-pkg-input-unit">
                        <input type="number" data-name="quantity_reduction" min="0.01" step="0.01" data-source-quantity-reduction required placeholder="0">
                        <span class="cr-pkg-unit-pill" data-source-unit>Unit</span>
                    </div>
                    <small class="cr-pkg-preview-hint" data-source-reduction-preview>Nominal pengurangan akan dihitung otomatis.</small>
                </div>
                <div class="cr-pkg-calc-footer">
                    <span>Nominal Pengurangan</span>
                    <strong class="is-rose" data-source-reduction-display>Rp 0</strong>
                    <input type="hidden" data-source-reduction-amount value="0">
                </div>
            </div>
        </div>
    </article>
</template>

<template id="destinationRowTemplate">
    <article class="cr-pkg-row-card is-destination" data-destination-row>
        <div class="cr-pkg-row-top">
            <span class="cr-transfer-line-label is-destination" data-line-label>Tujuan</span>
            <button type="button" class="cr-remove-line" aria-label="Hapus baris tujuan">
                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 6h18"/><path d="M19 6v14c0 1-1 2-2 2H7c-1 0-2-1-2-2V6"/><path d="M8 6V4c0-1 1-2 2-2h4c1 0 2 1 2 2v2"/><line x1="10" x2="10" y1="11" y2="17"/><line x1="14" x2="14" y1="11" y2="17"/></svg>
                <span>Hapus</span>
            </button>
        </div>
        <div class="cr-pkg-grid-12">
            <div class="cr-pkg-col-3">
                <label class="cr-transfer-field">
                    <span>Jenis Tujuan</span>
                    <select data-name="type" data-destination-type required class="is-bold-select">
                        <option value="existing">RKBU yang ada</option>
                        <option value="new">Draft baru</option>
                    </select>
                </label>
            </div>

            <div class="cr-pkg-col-5 cr-pkg-stack">
                <label class="cr-transfer-field" data-existing-target-field>
                    <span>Detail RKBU Tujuan</span>
                    <select data-name="detail_id" data-existing-target data-module-record>
                        <option value="">Pilih detail RKBU tujuan</option>
                        @foreach($destinationRecords as $record)
                            <option value="{{ $record->id }}" data-module="{{ $record->request_module }}" data-name="{{ $record->nama_barang ?? $record->nama_pegawai ?? 'Item RKBU' }}" data-total="{{ (float) $record->total_anggaran }}" data-quantity="{{ $record->request_quantity }}" data-volume1="{{ $record->request_volume_1 }}" data-volume2="{{ $record->request_volume_2 }}" data-unit1="{{ $record->request_unit_1 }}" data-unit2="{{ $record->request_unit_2 }}" data-price="{{ $record->request_price }}" data-ppn="{{ $record->request_ppn }}" data-salary="{{ $record->request_salary }}" data-salary-coefficient="{{ $record->request_salary_coefficient }}" data-remuneration="{{ $record->request_remuneration }}" data-remuneration-coefficient="{{ $record->request_remuneration_coefficient }}" data-bpjs-rate="{{ $record->request_bpjs_rate }}">
                                {{ $record->rkbu?->subKategoriRkbu?->kode_sub_kategori_rkbu }} {{ $record->rkbu?->subKategoriRkbu?->nama_sub_kategori_rkbu }} - {{ $record->rkbu?->nomor_rkbu }} - {{ $record->nama_barang ?? $record->nama_pegawai ?? 'Item RKBU' }} — {{ $record->rkbu?->unit?->nama_unit ?? 'Unit tidak diketahui' }}
                            </option>
                        @endforeach
                    </select>
                </label>

                <div class="cr-pkg-info-box" data-existing-preview-box>
                    <p class="cr-pkg-mono" data-formula-preview>Pilih detail RKBU untuk melihat perkiraan nilai tambah.</p>
                </div>

                @include('rkbu.change-requests.partials.transfer-formula-fields')

                <label class="cr-transfer-field" data-new-target-field>
                    <span>Subkategori Draft Baru</span>
                    <select data-name="sub_kategori_rkbu_id" data-new-target disabled>
                        <option value="">Pilih subkategori draft</option>
                        @foreach($subcategories as $subcategory)
                            <option value="{{ $subcategory->id_sub_kategori_rkbu }}" data-modules="{{ $subcategory->request_modules }}">
                                {{ $subcategory->kode_sub_kategori_rkbu }} â€” {{ $subcategory->nama_sub_kategori_rkbu }}
                            </option>
                        @endforeach
                    </select>
                </label>

                <div class="cr-pkg-stack" data-new-fields>
                    <label class="cr-transfer-field">
                        <span>Nama Item <b>*</b></span>
                        <input data-name="nama_barang" maxlength="255" placeholder="Nama item tujuan draft baru...">
                    </label>
                    <label class="cr-transfer-field">
                        <span>Spesifikasi</span>
                        <textarea data-name="spesifikasi" rows="2" maxlength="5000" placeholder="Spesifikasi teknis (opsional)"></textarea>
                    </label>
                </div>
            </div>

            <div class="cr-pkg-col-4 cr-pkg-calc-card">
                <div class="cr-pkg-calc-top" data-existing-fields>
                    <div class="cr-pkg-calc-label-row">
                        <label>Volume Tambahan</label>
                    </div>
                    <div class="cr-pkg-input-unit">
                        <input type="number" data-name="additional_quantity" min="0.01" step="0.01" data-additional-quantity placeholder="0">
                        <span class="cr-pkg-unit-pill" data-dest-unit>Unit</span>
                    </div>
                </div>

                <div class="cr-pkg-calc-top" data-new-amount-wrap hidden>
                    <div class="cr-pkg-calc-label-row">
                        <label>Nilai Tambah Draft (Rp)</label>
                    </div>
                    <div class="cr-pkg-input-rp">
                        <span class="cr-pkg-rp-prefix">Rp</span>
                        <input type="number" data-name="amount" min="0.01" step="0.01" data-addition-amount placeholder="0">
                    </div>
                </div>

                <div class="cr-pkg-calc-footer">
                    <span>Nominal Penambahan</span>
                    <strong class="is-emerald" data-addition-display>Rp 0</strong>
                </div>
            </div>
        </div>
    </article>
</template>
@endsection
@push('scripts')
<script>
(() => {
    const form = document.getElementById('transferPackageForm');
    const moduleSelect = document.getElementById('packageModule');
    const sourceLines = document.getElementById('sourceLines');
    const destinationLines = document.getElementById('destinationLines');
    const money = new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', maximumFractionDigits: 2 });

    const initializeSearchableSelect = (select) => {
        if (!select || select.dataset.searchReady === 'true') return;
        select.dataset.searchReady = 'true';
        const wrapper = document.createElement('div');
        wrapper.className = 'rb-select2';
        const input = document.createElement('input');
        input.type = 'search';
        input.autocomplete = 'off';
        input.placeholder = select.options[select.selectedIndex]?.text || 'Cari pilihan';
        input.setAttribute('role', 'combobox');
        input.setAttribute('aria-autocomplete', 'list');
        input.setAttribute('aria-expanded', 'false');
        input.setAttribute('aria-label', select.closest('label')?.querySelector('span')?.textContent?.trim() || 'Cari pilihan');
        const wasRequired = select.required;
        input.required = wasRequired;
        select.required = false;
        const list = document.createElement('div');
        list.className = 'rb-select2-options';
        list.setAttribute('role', 'listbox');
        wrapper.append(input, list);
        select.parentNode.insertBefore(wrapper, select);
        wrapper.append(select);
        select.tabIndex = -1;
        select.setAttribute('aria-hidden', 'true');

        let dirty = true;
        const render = () => {
            if (!dirty) return;
            dirty = false;
            const options = [...select.options].filter((option) => !option.disabled);
            list.replaceChildren(...options.map((option) => {
                const item = document.createElement('button');
                item.type = 'button';
                item.className = 'rb-select2-option';
                if (select.matches('[data-source-select], [data-existing-target]') && option.value) {
                    const itemName = option.dataset.name || '';
                    const nameIndex = itemName ? option.text.lastIndexOf(itemName) : -1;
                    if (nameIndex >= 0) {
                        item.append(document.createTextNode(option.text.slice(0, nameIndex)));
                        const name = document.createElement('strong');
                        name.textContent = itemName;
                        item.append(name, document.createTextNode(option.text.slice(nameIndex + itemName.length)));
                    } else {
                        item.textContent = option.text;
                    }
                } else {
                    item.textContent = option.text;
                }
                item.setAttribute('role', 'option');
                item.setAttribute('aria-selected', option.selected ? 'true' : 'false');
                item.hidden = option.hidden;
                item.addEventListener('click', () => {
                    select.value = option.value;
                    input.value = option.value ? option.text : '';
                    input.setCustomValidity('');
                    wrapper.classList.remove('is-open');
                    input.setAttribute('aria-expanded', 'false');
                    select.dispatchEvent(new Event('change', { bubbles: true }));
                });
                return item;
            }));
            const empty = document.createElement('div');
            empty.className = 'rb-select2-empty';
            empty.textContent = 'Tidak ada pilihan yang cocok';
            list.append(empty);
        };
        const filter = () => {
            render();
            input.setCustomValidity(input.required && input.value !== (select.options[select.selectedIndex]?.text || '') ? 'Pilih salah satu opsi yang tersedia.' : '');
            const term = input.value.trim().toLocaleLowerCase();
            let count = 0;
            list.querySelectorAll('.rb-select2-option').forEach((item) => {
                item.hidden = !item.textContent.toLocaleLowerCase().includes(term);
                if (!item.hidden) count++;
            });
            list.querySelector('.rb-select2-empty').hidden = count > 0;
            wrapper.classList.add('is-open');
            input.setAttribute('aria-expanded', 'true');
        };
        input.addEventListener('focus', () => { input.value = ''; filter(); });
        input.addEventListener('input', filter);
        input.addEventListener('keydown', (event) => {
            if (event.key === 'Escape') { wrapper.classList.remove('is-open'); input.value = select.value ? select.options[select.selectedIndex]?.text || '' : ''; }
            if (event.key === 'Enter' && wrapper.classList.contains('is-open')) { event.preventDefault(); list.querySelector('.rb-select2-option:not([hidden])')?.click(); }
        });
        select.addEventListener('change', () => {
            input.value = select.value ? select.options[select.selectedIndex]?.text || '' : '';
            input.disabled = select.disabled;
            dirty = true;
        });
        new MutationObserver(() => { dirty = true; if (wrapper.classList.contains('is-open')) filter(); }).observe(select, { childList: true, attributes: true, subtree: true, attributeFilter: ['hidden', 'disabled'] });
        document.addEventListener('click', (event) => { if (!wrapper.contains(event.target)) wrapper.classList.remove('is-open'); });
        input.disabled = select.disabled;
    };

    form.querySelectorAll('select').forEach(initializeSearchableSelect);

    const unitLabelForOption = (option, module) => {
        if (!option || !option.value) return 'Unit';
        if (module === 'pegawai') return 'Bulan';
        return option.dataset.unit1 || 'Unit';
    };

    const updateLineLabels = () => {
        sourceLines.querySelectorAll('[data-source-row]').forEach((row, index) => {
            row.querySelector('[data-line-label]').textContent = `Sumber #${index + 1}`;
        });
        destinationLines.querySelectorAll('[data-destination-row]').forEach((row, index) => {
            row.querySelector('[data-line-label]').textContent = `Tujuan #${index + 1}`;
        });
    };

    const refresh = () => {
        const module = moduleSelect.value;
        updateLineLabels();
        form.querySelectorAll('[data-module-record]').forEach((select) => {
            [...select.options].forEach((option) => {
                if (!option.dataset.module) return;
                option.hidden = option.dataset.module !== module;
                option.disabled = option.hidden;
                if (option.selected && option.disabled) select.value = '';
            });
        });
        form.querySelectorAll('[data-new-target]').forEach((select) => {
            [...select.options].forEach((option) => {
                if (!option.dataset.modules) return;
                const matches = option.dataset.modules.split(',').includes(module);
                option.hidden = !matches;
                option.disabled = !matches;
                if (option.selected && !matches) select.value = '';
            });
        });
        form.querySelectorAll('[data-destination-row]').forEach((row) => {
            syncDestination(row);
            updateDestinationAmount(row);
        });
        form.querySelectorAll('[data-source-row]').forEach(updateSourceAvailability);
        form.querySelectorAll('select').forEach((select) => {
            const input = select.closest('.rb-select2')?.querySelector('input');
            if (input) input.disabled = select.disabled;
        });
        updateTotals();
    };

    const syncDestination = (row) => {
        const isNew = row.querySelector('[data-destination-type]').value === 'new';
        const existing = row.querySelector('[data-existing-target]');
        const existingField = row.querySelector('[data-existing-target-field]');
        const existingPreviewBox = row.querySelector('[data-existing-preview-box]');
        const newTarget = row.querySelector('[data-new-target]');
        const newTargetField = row.querySelector('[data-new-target-field]');
        const existingFields = row.querySelector('[data-existing-fields]');
        const newFields = row.querySelector('[data-new-fields]');
        const newAmountWrap = row.querySelector('[data-new-amount-wrap]');
        const amount = row.querySelector('[data-addition-amount]');
        const display = row.querySelector('[data-addition-display]');
        const mode = isNew ? 'new' : 'existing';

        if (row.dataset.destinationMode && row.dataset.destinationMode !== mode) {
            amount.value = '';
            display.textContent = 'Rp 0';
        }
        row.dataset.destinationMode = mode;

        existing.disabled = isNew;
        existing.required = !isNew;
        existingField.hidden = isNew;
        existingPreviewBox.hidden = isNew;

        newTarget.disabled = !isNew;
        newTarget.required = isNew;
        newTargetField.hidden = !isNew;

        row.querySelector('[data-formula-fields]').hidden = isNew;
        existingFields.hidden = isNew;
        newFields.hidden = !isNew;
        newAmountWrap.hidden = !isNew;

        existingFields.querySelectorAll('input').forEach((input) => {
            input.disabled = isNew;
            input.required = !isNew;
            input.step = ['pegawai', 'persediaan'].includes(moduleSelect.value) ? '1' : '0.01';
            input.min = '0.01';
        });
        newFields.querySelectorAll('input, textarea').forEach((input) => {
            input.disabled = !isNew;
            input.required = isNew && input.name.endsWith('[nama_barang]');
        });

        amount.readOnly = !isNew;
        amount.required = isNew;
    };

    const formatDetailFormula = (option, module) => {
        const total = money.format(Number(option.dataset.total) || 0);
        if (module === 'pegawai') {
            return `${option.dataset.quantity || 0} bulan Â· Gaji pokok ${money.format(Number(option.dataset.salary) || 0)} Ã— koef. ${Number(option.dataset.salaryCoefficient) || 0} Â· Remunerasi ${money.format(Number(option.dataset.remuneration) || 0)} Ã— koef. ${Number(option.dataset.remunerationCoefficient) || 0} Â· BPJS ${Number(option.dataset.bpjsRate) || 0}%`;
        }

        const tax = Number(option.dataset.ppn) || 0;
        const taxLabel = tax > 0 ? `+ PPN ${tax}%` : 'tanpa PPN';
        if (module === 'persediaan') {
            return `Formula: Rencana ${option.dataset.quantity || 0} ${option.dataset.unit1 || ''} Ã— ${money.format(Number(option.dataset.price) || 0)} ${taxLabel}`;
        }

        const volume1 = Number(option.dataset.volume1) || 0;
        const volume2 = Number(option.dataset.volume2) || 1;
        const unit1 = option.dataset.unit1 ? ` ${option.dataset.unit1}` : '';
        const unit2 = option.dataset.unit2 ? ` ${option.dataset.unit2}` : '';
        return `Formula: Vol ${volume1}${unit1} Ã— ${volume2}${unit2} Ã— ${money.format(Number(option.dataset.price) || 0)} ${taxLabel}`;
    };

    const updateLockedFormulaFields = (row, option, module) => {
        const fields = row.querySelector('[data-formula-fields]');
        if (!option || !option.value) {
            fields.hidden = true;
            return;
        }

        fields.hidden = false;
        fields.querySelector('[data-standard-fields]').hidden = ['pegawai', 'persediaan'].includes(module);
        fields.querySelector('[data-inventory-fields]').hidden = module !== 'persediaan';
        fields.querySelector('[data-employee-fields]').hidden = module !== 'pegawai';
        fields.querySelector('[data-ppn-fields]').hidden = module === 'pegawai';

        const values = {
            volume1: option.dataset.volume1 || '',
            unit1: option.dataset.unit1 || '',
            volume2: option.dataset.volume2 || '',
            unit2: option.dataset.unit2 || '',
            quantity: option.dataset.quantity || '',
            price: new Intl.NumberFormat('id-ID', { maximumFractionDigits: 2 }).format(Number(option.dataset.price) || 0),
            ppnLabel: Number(option.dataset.ppn) > 0 ? `${option.dataset.ppn}% PPN` : 'Tanpa PPN',
            salary: new Intl.NumberFormat('id-ID', { maximumFractionDigits: 2 }).format(Number(option.dataset.salary) || 0),
            salaryCoefficient: option.dataset.salaryCoefficient || '',
            remuneration: new Intl.NumberFormat('id-ID', { maximumFractionDigits: 2 }).format(Number(option.dataset.remuneration) || 0),
            remunerationCoefficient: option.dataset.remunerationCoefficient || '',
            bpjsRate: option.dataset.bpjsRate || '0'
        };
        fields.querySelectorAll('[data-formula-value]').forEach((input) => {
            input.value = values[input.dataset.formulaValue] ?? '';
        });
        fields.querySelector('[data-formula-ppn-toggle]').checked = Number(option.dataset.ppn) > 0;
    };

    const updateDestinationAmount = (row) => {
        const isNew = row.querySelector('[data-destination-type]').value === 'new';
        const amount = row.querySelector('[data-addition-amount]');
        const display = row.querySelector('[data-addition-display]');

        if (isNew) {
            const val = Math.max(0, Number(amount.value) || 0);
            display.textContent = money.format(val);
            return;
        }

        const select = row.querySelector('[data-existing-target]');
        const option = select.selectedOptions[0];
        const quantity = Number(row.querySelector('[data-additional-quantity]').value);
        const preview = row.querySelector('[data-formula-preview]');
        const unitPill = row.querySelector('[data-dest-unit]');
        const requiresWholeQuantity = ['pegawai', 'persediaan'].includes(moduleSelect.value);

        updateLockedFormulaFields(row, option, moduleSelect.value);
        unitPill.textContent = unitLabelForOption(option, moduleSelect.value);

        if (!option || !option.value) {
            amount.value = '';
            display.textContent = 'Rp 0';
            preview.textContent = 'Pilih detail RKBU dan isi volume tambahan untuk melihat perkiraan nilai tambah.';
            return;
        }
        if (!Number.isFinite(quantity) || quantity <= 0 || (requiresWholeQuantity && !Number.isInteger(quantity))) {
            amount.value = '';
            display.textContent = 'Rp 0';
            preview.textContent = `${formatDetailFormula(option, moduleSelect.value)} Â· Total ${money.format(Number(option.dataset.total) || 0)} Â· Isi volume tambahan untuk menghitung nilai tambah.`;
            return;
        }

        let addition;
        if (moduleSelect.value === 'pegawai') {
            const salary = Number(option.dataset.salary) || 0;
            const salaryCoefficient = Number(option.dataset.salaryCoefficient) || 0;
            const remuneration = Number(option.dataset.remuneration) || 0;
            const remunerationCoefficient = Number(option.dataset.remunerationCoefficient) || 0;
            const bpjsRate = Number(option.dataset.bpjsRate) || 0;
            addition = quantity * (
                salary * salaryCoefficient * (1 + bpjsRate / 100)
                + remuneration * remunerationCoefficient
            );
        } else {
            const itemQuantity = quantity * (moduleSelect.value === 'persediaan' ? 1 : (Number(option.dataset.volume2) || 1));
            addition = itemQuantity * (Number(option.dataset.price) || 0) * (1 + (Number(option.dataset.ppn) || 0) / 100);
        }
        addition = Math.round(addition * 100) / 100;
        amount.value = addition.toFixed(2);
        display.textContent = money.format(addition);

        const currentTotal = Number(option.dataset.total) || 0;
        const afterTotal = currentTotal + addition;
        if (moduleSelect.value === 'pegawai') {
            preview.textContent = `Komponen: ${option.dataset.quantity || 0} + ${quantity} bulan Â· Gaji pokok ${money.format(Number(option.dataset.salary) || 0)} Ã— koef. ${Number(option.dataset.salaryCoefficient) || 0} Â· Remunerasi ${money.format(Number(option.dataset.remuneration) || 0)} Ã— koef. ${Number(option.dataset.remunerationCoefficient) || 0} Â· BPJS ${Number(option.dataset.bpjsRate) || 0}% Â· Estimasi pagu baru: ${money.format(afterTotal)}`;
        } else if (moduleSelect.value === 'persediaan') {
            preview.textContent = `Komponen: Rencana ${option.dataset.quantity || 0} + ${quantity} ${option.dataset.unit1 || ''} Ã— ${money.format(Number(option.dataset.price) || 0)} ${Number(option.dataset.ppn) > 0 ? `+ PPN ${option.dataset.ppn}%` : 'tanpa PPN'} Â· Estimasi pagu baru: ${money.format(afterTotal)}`;
        } else {
            const currentVolume = Number(option.dataset.volume1) || 0;
            const volume2 = Number(option.dataset.volume2) || 1;
            const unit1 = option.dataset.unit1 ? ` ${option.dataset.unit1}` : '';
            const unit2 = option.dataset.unit2 ? ` ${option.dataset.unit2}` : '';
            preview.textContent = `Komponen: (${currentVolume} + ${quantity})${unit1} Ã— ${volume2}${unit2} Ã— ${money.format(Number(option.dataset.price) || 0)} ${Number(option.dataset.ppn) > 0 ? `+ PPN ${option.dataset.ppn}%` : 'tanpa PPN'} Â· Estimasi pagu baru: ${money.format(afterTotal)}`;
        }
    };

    const updateSourceAvailability = (row) => {
        const select = row.querySelector('[data-source-select]');
        const quantityInput = row.querySelector('[data-source-quantity-reduction]');
        const message = row.querySelector('[data-source-available]');
        const formula = row.querySelector('[data-source-formula]');
        const totalBudgetEl = row.querySelector('[data-source-total-budget]');
        const maxLabelEl = row.querySelector('[data-source-max-label]');
        const unitEl = row.querySelector('[data-source-unit]');
        const preview = row.querySelector('[data-source-reduction-preview]');
        const reductionAmount = row.querySelector('[data-source-reduction-amount]');
        const reductionDisplay = row.querySelector('[data-source-reduction-display]');
        const option = select.selectedOptions[0];

        updateLockedFormulaFields(row, option, moduleSelect.value);
        unitEl.textContent = unitLabelForOption(option, moduleSelect.value);

        if (!option || !option.value) {
            message.textContent = 'Pilih detail untuk melihat sisa yang dapat dikurangi.';
            formula.textContent = 'Pilih detail untuk melihat rumus anggaran.';
            totalBudgetEl.textContent = '';
            maxLabelEl.textContent = 'Maks: -';
            preview.textContent = 'Nominal pengurangan akan dihitung otomatis.';
            preview.classList.remove('is-error');
            reductionAmount.value = '0';
            reductionDisplay.textContent = 'Rp 0';
            quantityInput.removeAttribute('max');
            quantityInput.setCustomValidity('');
            return;
        }

        const available = Number(option.dataset.available) || 0;
        const availableQuantity = Number(option.dataset.availableQuantity) || 0;
        const isEmployee = moduleSelect.value === 'pegawai';
        const isInventory = moduleSelect.value === 'persediaan';
        const requiresWholeQuantity = isEmployee || isInventory;
        const currentQuantity = isEmployee || isInventory
            ? Number(option.dataset.quantity) || 0
            : Number(option.dataset.volume1) || 0;
        const volumeMultiplier = isEmployee || isInventory ? 1 : (Number(option.dataset.volume2) || 1);
        const maxQuantity = Math.max(0, Math.min(currentQuantity, availableQuantity / volumeMultiplier));
        const unitText = unitLabelForOption(option, moduleSelect.value);

        quantityInput.step = requiresWholeQuantity ? '1' : '0.01';
        quantityInput.min = requiresWholeQuantity ? '1' : '0.01';
        totalBudgetEl.textContent = `Total Anggaran: ${money.format(Number(option.dataset.total) || 0)}`;
        message.textContent = `Sisa dapat dikurangi: ${money.format(available)} (maks. ${Number(maxQuantity.toFixed(2))} ${unitText})`;
        maxLabelEl.textContent = `Maks: ${Number(maxQuantity.toFixed(2))} ${unitText}`;
        formula.textContent = formatDetailFormula(option, moduleSelect.value);
        quantityInput.max = maxQuantity.toFixed(2);

        const quantityReduction = Number(quantityInput.value) || 0;
        const validQuantity = Number.isFinite(quantityReduction)
            && quantityReduction > 0
            && quantityReduction <= maxQuantity + 0.00001
            && (!requiresWholeQuantity || Number.isInteger(quantityReduction));
        let estimate = 0;

        if (validQuantity) {
            const shiftReduction = Number(option.dataset.shiftReduction) || 0;
            const price = Number(option.dataset.price) || 0;
            const ppn = Number(option.dataset.ppn) || 0;
            let newGross;
            let remainingQuantity;
            if (isEmployee) {
                remainingQuantity = currentQuantity - quantityReduction;
                const salaryPerMonth = (Number(option.dataset.salary) || 0)
                    * (Number(option.dataset.salaryCoefficient) || 0)
                    * (1 + (Number(option.dataset.bpjsRate) || 0) / 100);
                const remunerationPerMonth = (Number(option.dataset.remuneration) || 0)
                    * (Number(option.dataset.remunerationCoefficient) || 0);
                newGross = remainingQuantity * (salaryPerMonth + remunerationPerMonth);
            } else if (isInventory) {
                remainingQuantity = currentQuantity - quantityReduction;
                newGross = remainingQuantity * price * (1 + ppn / 100);
            } else {
                remainingQuantity = currentQuantity - quantityReduction;
                newGross = remainingQuantity * volumeMultiplier * price * (1 + ppn / 100);
            }
            const newTotal = Math.max(0, Math.round((newGross - shiftReduction) * 100) / 100);
            estimate = Math.round(((Number(option.dataset.total) || 0) - newTotal) * 100) / 100;
            reductionAmount.value = estimate.toFixed(2);
            reductionDisplay.textContent = money.format(estimate);
            preview.textContent = `Volume tersisa: ${Number(remainingQuantity.toFixed(2))} ${unitText}${estimate > available ? ` (melebihi sisa ${money.format(available)})` : ''}.`;
            preview.classList.toggle('is-error', estimate > available);
        } else {
            reductionAmount.value = '0';
            reductionDisplay.textContent = 'Rp 0';
            const hasTypedValue = quantityInput.value !== '' && quantityInput.value !== null;
            preview.textContent = hasTypedValue
                ? `Volume dikurangi harus valid (maks. ${Number(maxQuantity.toFixed(2))} ${unitText}).`
                : 'Isi volume pengurangan yang tersedia.';
            preview.classList.toggle('is-error', hasTypedValue);
        }

        quantityInput.setCustomValidity(!validQuantity
            ? 'Isi volume pengurangan yang valid dan tidak melebihi sisa volume.'
            : estimate <= 0 || estimate > available
                ? `Nominal hasil pengurangan harus lebih besar dari nol dan tidak melebihi sisa ${money.format(available)}.`
                : '');
    };

    const updateTotals = () => {
        const sum = (selector) => [...form.querySelectorAll(selector)].reduce((total, input) => total + (Number(input.value) || 0), 0);
        const reduction = sum('#sourceLines [data-source-reduction-amount]');
        const addition = sum('#destinationLines input[name$="[amount]"]');
        const net = reduction - addition;

        const updateValue = (name, value) => {
            form.querySelectorAll(`[data-package-total="${name}"]`).forEach((element) => {
                element.textContent = money.format(value);
                element.classList.toggle('is-negative', value < -0.005);
                element.classList.toggle('is-positive', name === 'net' && value > 0.005);
            });
        };
        updateValue('reduction', reduction);
        updateValue('addition', addition);
        updateValue('net', net);

        const balanceStatus = form.querySelector('[data-package-balance-status]');
        const exceedsReduction = net < -0.005;
        const hasRemaining = net > 0.005;
        balanceStatus.classList.toggle('is-over', exceedsReduction);
        balanceStatus.classList.toggle('is-available', !exceedsReduction && hasRemaining);
        balanceStatus.classList.toggle('is-balanced', !exceedsReduction && !hasRemaining);
        balanceStatus.textContent = exceedsReduction
            ? 'Melebihi Pagu'
            : hasRemaining
                ? 'Sisa Tersedia'
                : 'Seimbang';
    };

    const addRow = (type) => {
        const container = type === 'source' ? sourceLines : destinationLines;
        const rowSelector = type === 'source' ? '[data-source-row]' : '[data-destination-row]';
        const template = document.getElementById(type === 'source' ? 'sourceRowTemplate' : 'destinationRowTemplate');
        if (container.children.length >= 20) return;

        const row = template.content.firstElementChild.cloneNode(true);
        const index = Math.max(-1, ...[...container.querySelectorAll(rowSelector)].map((item) => {
            const match = item.querySelector('[name]')?.name.match(/\[(\d+)\]/);
            return match ? Number(match[1]) : -1;
        })) + 1;
        row.querySelectorAll('[data-name]').forEach((input) => {
            input.name = `${type === 'source' ? 'source_lines' : 'destination_lines'}[${index}][${input.dataset.name}]`;
        });
        container.appendChild(row);
        row.querySelectorAll('select').forEach(initializeSearchableSelect);
        refresh();
    };

    // PDF Dropzone & File Preview
    const dropzone = form.querySelector('[data-pdf-dropzone]');
    const pdfInput = document.getElementById('suratUsulanInput');
    const pdfEmpty = form.querySelector('[data-pdf-empty]');
    const pdfPreview = form.querySelector('[data-pdf-preview]');
    const pdfName = form.querySelector('[data-pdf-name]');
    const pdfSize = form.querySelector('[data-pdf-size]');
    const pdfError = form.querySelector('[data-pdf-error]');
    const pdfRemoveBtn = form.querySelector('[data-pdf-remove]');

    const renderPdfState = (file) => {
        if (!file) {
            pdfEmpty.hidden = false;
            pdfPreview.hidden = true;
            dropzone.classList.remove('has-file');
            return;
        }
        const isPdf = file.type === 'application/pdf' || file.name.toLowerCase().endsWith('.pdf');
        const maxBytes = 10 * 1024 * 1024;
        if (!isPdf) {
            pdfInput.value = '';
            pdfError.textContent = 'Berkas harus berformat PDF (.pdf).';
            pdfError.hidden = false;
            renderPdfState(null);
            return;
        }
        if (file.size > maxBytes) {
            pdfInput.value = '';
            pdfError.textContent = 'Ukuran berkas PDF maksimal 10 MB.';
            pdfError.hidden = false;
            renderPdfState(null);
            return;
        }
        pdfError.hidden = true;
        pdfName.textContent = file.name;
        pdfSize.textContent = `${(file.size / 1024).toFixed(1)} KB â€¢ Berkas PDF siap dilampirkan`;
        pdfEmpty.hidden = true;
        pdfPreview.hidden = false;
        dropzone.classList.add('has-file');
    };

    if (dropzone && pdfInput) {
        pdfInput.addEventListener('change', () => {
            renderPdfState(pdfInput.files && pdfInput.files[0] ? pdfInput.files[0] : null);
        });
        dropzone.addEventListener('dragover', (e) => {
            e.preventDefault();
            dropzone.classList.add('is-dragover');
        });
        dropzone.addEventListener('dragleave', (e) => {
            e.preventDefault();
            dropzone.classList.remove('is-dragover');
        });
        dropzone.addEventListener('drop', (e) => {
            e.preventDefault();
            dropzone.classList.remove('is-dragover');
            const file = e.dataTransfer?.files?.[0];
            if (!file) return;
            try {
                const dt = new DataTransfer();
                dt.items.add(file);
                pdfInput.files = dt.files;
            } catch (_) {
                // Fallback if DataTransfer is restricted
            }
            renderPdfState(file);
        });
        pdfRemoveBtn?.addEventListener('click', (e) => {
            e.preventDefault();
            e.stopPropagation();
            pdfInput.value = '';
            pdfError.hidden = true;
            renderPdfState(null);
        });
    }

    form.addEventListener('click', (event) => {
        const addButton = event.target.closest('[data-add-row]');
        if (addButton) addRow(addButton.dataset.addRow);
        if (event.target.closest('.cr-remove-line')) {
            const row = event.target.closest('[data-source-row], [data-destination-row]');
            const container = row?.parentElement;
            if (container && container.children.length > 1) {
                row.remove();
                refresh();
            }
        }
    });

    form.addEventListener('change', (event) => {
        if (event.target.matches('[data-destination-type]')) {
            syncDestination(event.target.closest('[data-destination-row]'));
        }
        refresh();
    });

    form.addEventListener('input', (event) => {
        if (event.target.matches('#sourceLines [data-source-quantity-reduction]')) {
            updateSourceAvailability(event.target.closest('[data-source-row]'));
        }
        if (event.target.matches('[data-additional-quantity], [data-addition-amount]')) {
            updateDestinationAmount(event.target.closest('[data-destination-row]'));
        }
        updateTotals();
    });

    moduleSelect.addEventListener('change', refresh);
    refresh();
})();
</script>
@endpush
