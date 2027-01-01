@extends('layouts.admin')
@section('title', ($record ? 'Ubah ' : 'Tambah ') . $config['title'])
@section('breadcrumb', 'Perencanaan / ' . $config['title'])
@push('styles')
    <link rel="stylesheet" href="{{ asset('css/rkbu-management.css') }}?v=20261213-1">
    <link rel="stylesheet" href="{{ asset('css/rkbu-barjas.css') }}?v=20261213-1">
    <link rel="stylesheet" href="{{ asset('css/rkbu-modules.css') }}?v=20270101-2">
@endpush
@section('content')
    @php
        $route = 'rkbu.' . $config['route'];
        $isModalModule = in_array($config['route'], ['modal_kantor', 'modal_alkes'], true);
        $hasComponentPicker = in_array($config['route'], ['modal_kantor', 'modal_alkes', 'persediaan'], true);
        $formId = match ($config['route']) {
            'modal_alkes' => 'rkbuModalAlkesForm',
            'modal_kantor' => 'rkbuModalKantorForm',
            'persediaan' => 'rkbuPersediaanForm',
            default => 'rkbuModuleForm',
        };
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
        $groups['identity'] = array_values(array_filter($groups['identity'], fn ($field) => ! $hasComponentPicker || $field['name'] !== 'nama_barang'));
        $priorityField = collect($groups['details'])->firstWhere('name', 'rating');
        $groups['details'] = array_values(array_filter($groups['details'], fn ($field) => $field['name'] !== 'rating'));
        $taxField = collect($groups['calculation'])->firstWhere('name', 'ppn');
        $groups['calculation'] = array_values(array_filter($groups['calculation'], fn ($field) => $field['name'] !== 'ppn'));
        $hasVolumeFields = collect($config['fields'])->contains(fn ($field) => in_array($field['name'], ['volume_1', 'volume_2'], true));
        $analysisTextNames = ['latar_belakang', 'pembahasan_analisis', 'maksud_tujuan', 'target_sasaran'];
        $analysisNarratives = array_values(array_filter($groups['analysis'], fn ($field) => in_array($field['name'], $analysisTextNames, true)));
        $analysisMetrics = array_values(array_filter($groups['analysis'], fn ($field) => !in_array($field['name'], $analysisTextNames, true)));
        $totalEstimate = (float) ($record?->total_anggaran ?? ($changeRequest?->nilai_anggaran_diminta ?? 0));
        $workflowApproval = $workflowApproval ?? null;
    @endphp
    <main class="rkbu-management rb-form-page rb-module-form">
        <nav class="rb-tabs" aria-label="Navigasi RKBU"><a href="{{ route($route . '.index') }}">Daftar {{ $config['title'] }}</a><a class="is-current" href="{{ $record ? route($route . '.edit', $record->id) : route($route . '.create') }}">{{ $record ? 'Edit Data RKBU' : '+ Tambah Data RKBU' }}</a></nav>
        <header class="rb-form-hero">
            <div class="rb-hero-icon" aria-hidden="true"><svg viewBox="0 0 24 24" width="26" height="26" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M12 5v14M5 12h14"/></svg></div>
            <div class="rb-hero-copy"><div><h1>{{ $record ? 'Ubah' : 'Tambah' }} {{ $config['title'] }}</h1><span class="rb-tag green-tag">{{ $record ? 'Perbarui Draft' : 'Draft Usulan Baru' }}</span></div><p>Lengkapi rincian kebutuhan barang/jasa, perhitungan volume, prioritas, dan dokumen pendukung.</p></div>
            <a class="rm-secondary" href="{{ route($route . '.index') }}">Kembali ke Daftar</a>
        </header>
        @if ($errors->any())<div class="rm-alert error" role="alert"><strong>Data belum valid. Periksa isian berikut:</strong><ul>@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
        @if (session('error'))<div class="rm-alert error" role="alert">{{ session('error') }}</div>@endif
        @if($record && (float) ($record->pergeseran_pengurangan ?? 0) > 0)<div class="rm-alert success" role="status">Penyesuaian pengurangan paket sebesar Rp {{ number_format((float) $record->pergeseran_pengurangan, 2, ',', '.') }} tetap diperhitungkan pada total saat rincian diperbarui.</div>@endif

        <div class="rb-form-layout">
            <div class="rb-form-main">
                <form id="{{ $formId }}" class="rb-form-card rb-module-form-card" method="post" action="{{ $action }}" enctype="multipart/form-data" data-rkbu-form data-rkbu-confirm data-confirm-title="Simpan data RKBU?" data-confirm-text="Pastikan semua rincian kebutuhan sudah benar sebelum disimpan.">
                    @csrf
                    @if ($method !== 'POST')@method($method)@endif
                    @if($changeRequest)<input type="hidden" name="change_request_id" value="{{ $changeRequest->id }}"><div class="rm-alert success rb-wide">@if($changeRequest->jenis_permintaan === 'penambahan')Rincian dari permohonan sudah terisi otomatis. Periksa kembali, lalu simpan RKBU dengan total maksimal Rp {{ number_format((float) $changeRequest->nilai_anggaran_diminta, 0, ',', '.') }}.@elsePermintaan pengurangan telah dikonfirmasi. Total RKBU setelah perubahan tidak boleh melebihi Rp {{ number_format((float) $changeRequest->nilai_anggaran_diminta, 0, ',', '.') }}.@endif RKBU akan mengikuti workflow persetujuan biasa.</div>@endif

                    <section class="rb-form-section">
                        <header class="rb-section-heading"><span>1</span><div><h2>Identitas Komponen &amp; Klasifikasi</h2><p>Tentukan kelompok kebutuhan dan data identitas komponen.</p></div><b class="rb-catalog-badge">Identitas</b></header>
                        <div class="rb-form-grid">
                            @if ($hasComponentPicker)
                                <div class="rb-item-pick rb-wide">
                                    <label class="rb-field rb-wide"><span>Nama Barang / Komponen <b>*</b></span><input id="barjas-name" name="nama_barang" type="text" list="rkbuComponentList" maxlength="255" required autocomplete="off" value="{{ old('nama_barang', $record?->nama_barang) }}" placeholder="Pilih komponen dari katalog atau ketik nama komponen manual...">@error('nama_barang')<small class="rm-error">{{ $message }}</small>@enderror</label>
                                    <button type="button" class="rb-pick-button" data-open-catalog aria-haspopup="dialog" aria-controls="{{ match ($config['route']) {'persediaan' => 'persediaanCatalog', 'modal_kantor' => 'modalKantorCatalog', default => 'alkesCatalog'} }}"><svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="10.8" cy="10.8" r="6.3"/><path d="m16 16 4.5 4.5"/></svg><span>Pilih Komponen</span></button>
                                    <datalist id="rkbuComponentList">@foreach ($komponens as $component)<option value="{{ $component->nama_barang }}">{{ $component->kode_barang }} · {{ $component->satuan }}</option>@endforeach</datalist>
                                </div>
                            @endif
                            @if ($record && in_array($config['route'], ['persediaan', 'modal_kantor', 'modal_alkes'], true) && auth()->user()->hasRole('Super Admin'))
                                @if ($pengusulLocked)
                                    <label class="rb-field rb-wide"><span>Pengusul <b>*</b> <small>(tetap sesuai pengusul pertama)</small></span><input type="text" readonly value="{{ $pengusulUsers->firstWhere('id', $originalSubmitterId)?->nama ?? $record->rkbu?->workflowInstance?->submittedBy?->nama ?? 'Pengusul awal' }}"><input type="hidden" name="created_by" value="{{ $originalSubmitterId }}">@error('created_by')<small class="rm-error">{{ $message }}</small>@enderror</label>
                                @else
                                    <label class="rb-field rb-wide"><span>Pengusul <b>*</b></span><select name="created_by" required data-searchable>@foreach ($pengusulUsers as $pengusul)<option value="{{ $pengusul->id }}" @selected(old('created_by', $originalSubmitterId) === $pengusul->id)>{{ $pengusul->nama }}</option>@endforeach</select>@error('created_by')<small class="rm-error">{{ $message }}</small>@enderror</label>
                                @endif
                            @endif
                            @if (!$record || $changeRequest)
                                <label class="rb-field rb-wide"><span>Sub Kategori RKBU <b>*</b></span><select name="sub_kategori_rkbu_id" required data-searchable><option value="">Cari sub kategori...</option>@foreach ($subcategories as $subcategory)<option value="{{ $subcategory->id_sub_kategori_rkbu }}" @selected(old('sub_kategori_rkbu_id', $changeRequest?->sub_kategori_rkbu_id) === $subcategory->id_sub_kategori_rkbu)>{{ $subcategory->kode_sub_kategori_rkbu ?? '' }} - {{ $subcategory->nama_sub_kategori_rkbu }}</option>@endforeach</select>@error('sub_kategori_rkbu_id')<small class="rm-error">{{ $message }}</small>@enderror</label>
                            @else
                                <div class="rb-field rb-wide"><span>Sub Kategori RKBU</span><input type="text" readonly value="{{ $record->rkbu?->subKategoriRkbu?->nama_sub_kategori_rkbu ?? 'Kategori tersimpan' }}"><input type="hidden" name="sub_kategori_rkbu_id" value="{{ $record->rkbu?->sub_kategori_rkbu_id ?? '' }}">@error('sub_kategori_rkbu_id')<small class="rm-error">{{ $message }}</small>@enderror</div>
                            @endif
                            @if ($record && ! $changeRequest && (auth()->user()->hasRole('Super Admin') || auth()->user()->hasRole('Administrator')))
                                <label class="rb-field rb-wide"><span>Sumber Dana <b>*</b></span><select name="sumber_dana_id" required data-searchable><option value="">Pilih sumber dana...</option>@foreach ($sumberDanaOptions as $source)<option value="{{ $source->id_sumber_dana }}" @selected(old('sumber_dana_id', $record->rkbu?->sumber_dana_id) === $source->id_sumber_dana)>{{ $source->nama_sumber_dana }}</option>@endforeach</select>@error('sumber_dana_id')<small class="rm-error">{{ $message }}</small>@enderror</label>
                            @endif
                            @if ($record && auth()->user()->hasRole('Super Admin') && ! $changeRequest)
                                <label class="rb-field rb-wide"><span>Tagging Sub Kegiatan <small>(Opsional)</small></span><select name="sub_kegiatan_id" data-searchable><option value="">Belum ditagging sub kegiatan</option>@foreach (($subKegiatans ?? collect()) as $activity)<option value="{{ $activity->id_sub_kegiatan }}" @selected(old('sub_kegiatan_id', $record->rkbu?->sub_kegiatan_id) === $activity->id_sub_kegiatan)>{{ $activity->kode_sub_kegiatan }} - {{ $activity->nama_sub_kegiatan }}{{ $activity->sumber_danas ? ' (' . $activity->sumber_danas->nama_sumber_dana . ')' : '' }}</option>@endforeach</select>@error('sub_kegiatan_id')<small class="rm-error">{{ $message }}</small>@enderror</label>
                            @endif
                            @include('rkbu.modules.fields', ['formFields' => $groups['identity']])
                        </div>
                    </section>

                    <section class="rb-form-section">
                        <header class="rb-section-heading"><span>2</span><div><h2>{{ $config['route'] === 'pegawai' ? 'Kalkulasi Anggaran Pegawai' : 'Kalkulasi Volume & Harga Satuan' }}</h2><p>{{ $config['route'] === 'pegawai' ? 'Estimasi dihitung dari gaji, remunerasi, koefisien, bulan anggaran, dan persentase BPJS.' : 'Masukkan volume, koefisien, harga dan informasi pajak sesuai kebutuhan.' }}</p></div><b class="rb-catalog-badge">Perhitungan</b></header>
                        @if ($groups['calculation'] || $taxField)
                            @if ($hasVolumeFields)
                                <label class="rb-field rb-wide"><span>Jumlah Volume (Otomatis)</span><input class="calc-quantity" type="text" value="1" readonly></label>
                            @endif
                            @if ($groups['calculation'])<div class="rb-form-grid">@include('rkbu.modules.fields', ['formFields' => $groups['calculation']])</div>@endif
                            @if ($isModalModule || $config['route'] === 'persediaan')<label class="rb-field"><span>Total Anggaran</span><input class="calc-total-field" type="text" value="Rp {{ number_format((float) ($record?->total_anggaran ?? 0), 0, ',', '.') }}" readonly></label>@endif
                            @if ($taxField && isset($ppn))
                                <div class="rb-tax-switch"><span class="rb-tax-icon">％</span><div><b>Pajak Pertambahan Nilai (PPN <span class="rb-tax-heading-rate">{{ old('ppn', $changeRequest?->detail_payload['ppn'] ?? ($record?->ppn ?? $ppn->ppn)) }}%</span>)</b><small class="rb-tax-description">Nonaktif — total anggaran belum termasuk PPN.</small></div><label class="rb-switch"><input id="use-tax" type="checkbox" name="is_ppn" value="1" @checked((bool) old('is_ppn', $changeRequest?->detail_payload['is_ppn'] ?? ((float) ($record?->ppn ?? 0) > 0)))><span></span><i class="sr-only">Berlaku PPN</i></label><select class="rb-tax-rate" name="ppn" aria-label="Persentase PPN"><option value="0" @selected((float) old('ppn', $changeRequest?->detail_payload['ppn'] ?? ($record?->ppn ?? 0)) === 0.0)>0%</option>@foreach ($ppns as $activePpn)<option value="{{ $activePpn->ppn }}" @selected((float) old('ppn', $changeRequest?->detail_payload['ppn'] ?? ($record?->ppn ?? 0)) === (float) $activePpn->ppn)>{{ $activePpn->ppn }}%</option>@endforeach</select></div>
                            @endif
                        @else<div class="rb-section-note">Bagian ini tidak memiliki kalkulasi tambahan untuk jenis usulan ini.</div>@endif
                    </section>

                    <section class="rb-form-section">
                        <header class="rb-section-heading"><span>3</span><div><h2>Skala Prioritas &amp; Rincian Kebutuhan</h2><p>Jelaskan spesifikasi, lokasi penggunaan, dan rincian pendukung usulan.</p></div><b class="rb-catalog-badge">Rincian</b></header>
                        @if ($priorityField)
                            <fieldset class="rb-priority-field"><legend>Skala Prioritas Usulan</legend><div class="rb-priority-grid">@foreach ([['Prioritas 1','Wajib','Usulan mendesak untuk pelayanan medis atau operasional langsung.','Tinggi'],['Prioritas 2','Menengah','Usulan penunjang kelancaran unit kerja.','Sedang'],['Prioritas 3','Cadangan','Dapat disesuaikan dengan ketersediaan pagu.','Rendah']] as $i => $priority)<label class="rb-priority-option p{{ $i + 1 }}"><input type="radio" name="rating" value="{{ $priority[3] }}" @checked(in_array(old('rating', $changeRequest?->detail_payload['rating'] ?? $record?->rating), [$priority[0], $priority[3], (string) ($i + 1)], true))><span><b>{{ $priority[0] }}</b><small>{{ $priority[1] }}</small></span><em>{{ $priority[2] }}</em></label>@endforeach</div></fieldset>
                        @endif
                        @if ($groups['details'])<div class="rb-form-grid">@include('rkbu.modules.fields', ['formFields' => $groups['details']])</div>@elseif (!$priorityField)<div class="rb-section-note">Rincian tambahan dikelola pada bagian identitas dan perhitungan.</div>@endif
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

                    @if($workflowApproval && auth()->user()->hasRole('Super Admin'))
                        <section class="rb-wide rb-workflow-approval-action">
                            @if($workflowApproval['requiresNextOfficial'] ?? false)
                                <label class="rb-field"><span>Pejabat pada tahap validasi berikutnya <b>*</b></span><select name="next_assignment_id" data-searchable><option value="">Pilih pejabat berikutnya</option>@foreach(($workflowApproval['nextOfficials'] ?? []) as $official)<option value="{{ $official['id'] }}" @selected(old('next_assignment_id') === $official['id'])>{{ $official['label'] }}</option>@endforeach</select></label>
                            @else
                                <p class="rb-section-note">Persetujuan ini merupakan tahap terakhir dalam alur validasi.</p>
                            @endif
                        </section>
                    @endif
                    <footer class="rb-form-footer"><a class="rb-cancel-button" href="{{ route($route . '.index') }}">Batal</a><button class="rb-save-button" type="submit">{{ $record ? 'Simpan Perubahan' : 'Simpan Draft RKBU' }}</button>@if($workflowApproval && auth()->user()->hasRole('Super Admin'))<button class="rb-save-button" type="submit" name="workflow_action" value="approve" data-confirm-title="Simpan dan setujui RKBU?" data-confirm-text="Perubahan akan disimpan dan usulan diteruskan ke tahap validasi berikutnya." data-confirm-accept="Simpan &amp; Setujui">Simpan &amp; Setujui</button>@endif</footer>
                </form>
            </div>
            <aside class="rb-summary">
                <header><div><small>RINGKASAN REAL-TIME</small><span id="summary-priority">{{ $record?->rating ? 'Prioritas ' . $record->rating : 'Prioritas —' }}</span></div><strong id="summary-name">{{ $record?->nama_barang ?? $record?->nama_pegawai ?? 'Belum ada nama komponen' }}</strong><p>⌖ <span id="summary-placement">{{ $record?->penempatan ?? 'Unit instalasi belum dipilih' }}</span></p></header>
                <div class="rb-summary-content">
                    <div class="rb-summary-line"><span>Total Kuantitas</span><b id="summary-quantity">{{ number_format((float) ($record?->jumlah_volume ?? 1), 0, ',', '.') }}</b></div>
                    <div class="rb-summary-line"><span>Harga Satuan</span><b id="summary-price">Rp {{ number_format((float) ($record?->harga_satuan ?? 0), 0, ',', '.') }}</b></div>
                    <div class="rb-summary-line"><span>Subtotal (Sebelum PPN)</span><b id="summary-subtotal">Rp {{ number_format((float) ($record?->jumlah_volume ?? 1) * (float) ($record?->harga_satuan ?? 0), 0, ',', '.') }}</b></div>
                    <div class="rb-summary-line tax"><span id="summary-tax-label">PPN ({{ number_format((float) ($record?->ppn ?? 0), 0) }}%)</span><b id="summary-tax">+ Rp {{ number_format(((float) ($record?->jumlah_volume ?? 1) * (float) ($record?->harga_satuan ?? 0) * (float) ($record?->ppn ?? 0)) / 100, 0, ',', '.') }}</b></div>
                    <div class="rb-summary-total"><small>ESTIMASI TOTAL ANGGARAN RKBU</small><strong id="summary-total">Rp {{ number_format($totalEstimate, 0, ',', '.') }}</strong><span>Sumber Dana: BLUD · TA {{ session('tahun_anggaran', 'Aktif') }}{{ session('fase_tahun_anggaran') ? ' - ' . session('fase_tahun_anggaran') : '' }}</span></div>
                    <div class="rb-completeness"><b>STATUS KELENGKAPAN FORM</b><p><span>Identitas &amp; Sub Kategori</span><strong id="complete-identity">Perlu Nama Item</strong></p><p><span>Volume &amp; Harga Satuan</span><strong id="complete-amount">Perlu dilengkapi</strong></p><p><span>Dokumen KAP (Opsional)</span><strong id="complete-files">0 / 3 Berkas · opsional</strong></p></div>
                    <button class="rb-save-button" type="submit" form="{{ $formId }}">{{ $record ? 'Simpan Perubahan' : 'Simpan Draft RKBU' }}</button>
                    @if($workflowApproval && auth()->user()->hasRole('Super Admin'))<button class="rb-save-button" type="submit" form="{{ $formId }}" name="workflow_action" value="approve" data-confirm-title="Simpan dan setujui RKBU?" data-confirm-text="Perubahan akan disimpan dan usulan diteruskan ke tahap validasi berikutnya." data-confirm-accept="Simpan &amp; Setujui">Simpan &amp; Setujui</button>@endif
                    <a class="rb-cancel-button" href="{{ route($route . '.index') }}">Batal &amp; kembali ke daftar</a>
                </div>
            </aside>
        </div>
        @if ($hasComponentPicker)<dialog class="rb-catalog-dialog" id="{{ match ($config['route']) {'persediaan' => 'persediaanCatalog', 'modal_kantor' => 'modalKantorCatalog', default => 'alkesCatalog'} }}"><form method="dialog"><header><b>Pilih Komponen</b><button aria-label="Tutup">×</button></header><input type="search" id="catalogSearch" placeholder="Cari nama atau kode komponen"><div class="rb-catalog-list">@foreach ($komponens as $component)<button type="button" class="rb-catalog-item" data-component-name="{{ $component->nama_barang }}" data-component-unit="{{ $component->satuan }}" data-component-price="{{ $component->harga_barang }}"><b>{{ $component->nama_barang }}</b><small>{{ $component->kode_barang }} · {{ $component->satuan }} · Rp {{ number_format((float) $component->harga_barang, 0, ',', '.') }}</small></button>@endforeach</div></form></dialog>@endif
    </main>
@endsection
@push('scripts')@if($hasComponentPicker || $config['route'] === 'pegawai')<script src="{{ asset('js/rkbu-form.js') }}?v=20261226-2" defer></script>@endif<script src="{{ asset('js/rkbu-management.js') }}?v=20261213-1" defer></script>@endpush
