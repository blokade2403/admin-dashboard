@extends('layouts.admin')
@php
    $definitions = [
        'judul_headers' => ['title'=>'Judul Headers','route'=>'judul_headers','icon'=>'icon-building','description'=>'Kelola identitas rumah sakit dan elemen kepala dokumen resmi.','enctype'=>true,'fields'=>[
            ['name'=>'nama_rs','label'=>'Nama Rumah Sakit','type'=>'text'],['name'=>'alamat_rs','label'=>'Alamat Rumah Sakit','type'=>'textarea'],['name'=>'tlp_rs','label'=>'Nomor Telepon','type'=>'tel'],['name'=>'email_rs','label'=>'Email','type'=>'email'],['name'=>'wilayah','label'=>'Wilayah','type'=>'text'],['name'=>'kode_pos','label'=>'Kode Pos','type'=>'text','required'=>false],
            ['name'=>'header1','label'=>'Teks Header 1','type'=>'text','required'=>false],['name'=>'header2','label'=>'Teks Header 2','type'=>'text','required'=>false],['name'=>'header3','label'=>'Teks Header 3','type'=>'text','required'=>false],['name'=>'header4','label'=>'Teks Header 4','type'=>'text','required'=>false],['name'=>'header5','label'=>'Teks Header 5','type'=>'text','required'=>false],['name'=>'header6','label'=>'Teks Header 6','type'=>'text','required'=>false],
            ['name'=>'gambar1','label'=>'Gambar Header 1','type'=>'file','required'=>false],['name'=>'gambar2','label'=>'Gambar Header 2','type'=>'file','required'=>false],['name'=>'gambar3','label'=>'Gambar Header 3','type'=>'file','required'=>false],['name'=>'gambar4','label'=>'Gambar Header 4','type'=>'file','required'=>false],['name'=>'header7','label'=>'Gambar Header 5','type'=>'file','required'=>false],
        ],'columns'=>[['label'=>'NAMA RUMAH SAKIT','key'=>'nama_rs'],['label'=>'WILAYAH','key'=>'wilayah'],['label'=>'EMAIL','key'=>'email_rs'],['label'=>'TELEPON','key'=>'tlp_rs']]],
        'workflows' => ['title'=>'Workflow','route'=>'workflows','icon'=>'icon-git-branch','description'=>'Kelola identitas alur persetujuan yang digunakan oleh sistem.','fields'=>[
            ['name'=>'kode','label'=>'Kode Workflow','type'=>'text'],['name'=>'nama_workflow','label'=>'Nama Workflow','type'=>'text'],['name'=>'modul','label'=>'Modul','type'=>'text'],
        ],'columns'=>[['label'=>'KODE','key'=>'kode'],['label'=>'NAMA WORKFLOW','key'=>'nama_workflow'],['label'=>'MODUL','key'=>'modul'],['label'=>'JUMLAH STEP','key'=>'steps_count']]],
        'workflow_steps' => ['title'=>'Workflow Step','route'=>'workflow_steps','icon'=>'icon-list-check','description'=>'Atur urutan dan jenis pemeriksa pada setiap workflow.','fields'=>[
            ['name'=>'workflow_id','label'=>'Workflow','type'=>'select','options'=>'workflows','value'=>'id','text'=>'nama_workflow'],
            ['name'=>'validator_type','label'=>'Jenis Validator','type'=>'choice','choices'=>['hierarchy'=>'Hierarchy','position'=>'Position','role'=>'Role','user'=>'User']],
            ['name'=>'hierarchy_level','label'=>'Level Jabatan','type'=>'number','required'=>false,'min'=>1],
            ['name'=>'position_id','label'=>'Jabatan Validator','type'=>'select','options'=>'positions','value'=>'id','text'=>'nama_jabatan','required'=>false],
            ['name'=>'role_id','label'=>'Role Sistem','type'=>'select','options'=>'roles','value'=>'id','text'=>'nama_role','required'=>false],
            ['name'=>'validator_role_id','label'=>'Role Validator','type'=>'select','options'=>'validatorRoles','value'=>'id','text'=>'nama_validator','required'=>false],
            ['name'=>'step_order','label'=>'Urutan Step','type'=>'number','min'=>1],
            ['name'=>'approval_type','label'=>'Tipe Persetujuan','type'=>'choice','choices'=>['sequential'=>'Berurutan','parallel'=>'Paralel']],
            ['name'=>'is_required','label'=>'Step Wajib','type'=>'choice','choices'=>['1'=>'Ya','0'=>'Tidak']],
            ['name'=>'is_pptk_step','label'=>'Step PPTK','type'=>'choice','choices'=>['1'=>'Ya','0'=>'Tidak']],
        ],'columns'=>[['label'=>'WORKFLOW','key'=>'workflow.nama_workflow'],['label'=>'URUTAN','key'=>'step_order'],['label'=>'VALIDATOR','key'=>'validator_type'],['label'=>'TIPE APPROVAL','key'=>'approval_type'],['label'=>'WAJIB','key'=>'is_required']]],
        'workflow_step_sub_kategori_rkbu' => ['title'=>'Workflow Step Sub Kategori RKBU','route'=>'workflow-step-sub-kategori-rkbu','icon'=>'icon-layers','description'=>'Hubungkan tahapan workflow dengan sub kategori RKBU yang sesuai.','fields'=>[
            ['name'=>'workflow_step_id','label'=>'Workflow Step','type'=>'select','options'=>'workflowSteps','value'=>'id','text'=>'option_label'],
            ['name'=>'sub_kategori_rkbu_id','label'=>'Sub Kategori RKBU','type'=>'select','options'=>'subKategoriRkbus','value'=>'id_sub_kategori_rkbu','text'=>'nama_sub_kategori_rkbu','code'=>'kode_sub_kategori_rkbu'],
        ],'columns'=>[['label'=>'WORKFLOW','key'=>'workflowStep.workflow.nama_workflow'],['label'=>'STEP','key'=>'workflowStep.step_order'],['label'=>'SUB KATEGORI RKBU','key'=>'subKategoriRkbu.nama_sub_kategori_rkbu'],['label'=>'KODE','key'=>'subKategoriRkbu.kode_sub_kategori_rkbu']]],
        'position_sub_kategori_rkbu' => ['title'=>'Position Sub Kategori RKBU','route'=>'position_sub_kategori_rkbu','icon'=>'icon-users','description'=>'Atur cakupan jabatan pada sub kategori RKBU.','fields'=>[
            ['name'=>'position_id','label'=>'Jabatan','type'=>'select','options'=>'positions','value'=>'id','text'=>'nama_jabatan','code'=>'level_jabatan'],
            ['name'=>'id_sub_kategori_rkbu','label'=>'Sub Kategori RKBU','type'=>'select','options'=>'subKategoriRkbus','value'=>'id_sub_kategori_rkbu','text'=>'nama_sub_kategori_rkbu','code'=>'kode_sub_kategori_rkbu'],
        ],'columns'=>[['label'=>'JABATAN','key'=>'position.nama_jabatan'],['label'=>'LEVEL','key'=>'position.level_jabatan'],['label'=>'KODE SUB KATEGORI','key'=>'subKategoriRkbu.kode_sub_kategori_rkbu'],['label'=>'SUB KATEGORI RKBU','key'=>'subKategoriRkbu.nama_sub_kategori_rkbu']]],
    ];
    $page = $definitions[$config];
    $records = collect($records);
    $optionSets = $optionSets ?? [];
    $storeUrl = route($page['route'].'.store');
    $updateUrlTemplate = route($page['route'].'.update', '__ID__');
    $recordLabel = strtolower($page['title']);
    $oldRecordId = old('_record_id');
@endphp
@section('title', $page['title'])
@section('breadcrumb', 'Administrator / Konfigurasi / '.$page['title'])
@section('content')
<main class="user-admin-page setting-input-admin-page workflow-setting-admin-page" id="userAdminPage" data-page-type="{{ $config }}" data-add-label="Tambah {{ $page['title'] }}" data-record-label="{{ $recordLabel }}">
    <header class="user-admin-heading"><div class="user-heading-main"><span class="user-heading-icon"><svg><use href="#{{ $page['icon'] }}"/></svg></span><div><div class="user-heading-title"><h1>{{ $page['title'] }}</h1><span class="user-heading-tag">KONFIGURASI SISTEM</span></div><p>{{ $page['description'] }}</p></div></div><div class="user-heading-actions"><details class="user-export-menu"><summary><svg><use href="#icon-download"/></svg>Ekspor &amp; Manajemen<svg class="export-chevron"><use href="#icon-chevron-down"/></svg></summary><div class="user-export-options"><button type="button" data-export-csv><svg><use href="#icon-file-spreadsheet"/></svg>Ekspor CSV</button><button type="button" data-reset-filters><svg><use href="#icon-refresh"/></svg>Reset filter</button><button type="button" data-print-page><svg><use href="#icon-receipt"/></svg>Cetak halaman</button></div></details><button type="button" class="user-add-button" data-open-create><svg><use href="#icon-plus"/></svg>Tambah {{ $page['title'] }}</button></div></header>
    @if(session('success'))<div class="user-alert is-success" role="status"><svg><use href="#icon-check"/></svg><span>{{ session('success') }}</span></div>@endif
    @if(session('error'))<div class="user-alert is-error" role="alert"><svg><use href="#icon-x"/></svg><span>{{ session('error') }}</span></div>@endif
    @if($errors->any())<div class="user-alert is-error" role="alert"><svg><use href="#icon-x"/></svg><span>Periksa kembali isian formulir. Data belum disimpan.</span></div>@endif
    <section class="user-metrics" aria-label="Ringkasan data"><article class="user-metric-card"><span class="user-metric-icon blue"><svg><use href="#{{ $page['icon'] }}"/></svg></span><div><small>TOTAL DATA MASTER</small><strong>{{ number_format($records->count()) }} Data</strong><span>{{ $page['title'] }} terdaftar</span></div></article><article class="user-metric-card"><span class="user-metric-icon green"><svg><use href="#icon-check"/></svg></span><div><small>FIELD FORM</small><strong>{{ count($page['fields']) }}</strong><span>Kolom yang dikelola</span></div></article><article class="user-metric-card"><span class="user-metric-icon violet"><svg><use href="#icon-shield"/></svg></span><div><small>REFERENSI</small><strong>{{ count($optionSets) }}</strong><span>Data terkait</span></div></article><article class="user-metric-card"><span class="user-metric-icon amber"><svg><use href="#icon-clock"/></svg></span><div><small>PEMBARUAN</small><strong>{{ now()->format('d M') }}</strong><span>Daftar master saat ini</span></div></article></section>
    <section class="user-table-panel"><div class="user-table-header"><div><span class="user-table-kicker">DATA MASTER</span><h2>Daftar {{ $page['title'] }}</h2><p>Temukan data melalui pencarian, lalu buka detail atau pilih aksi pada baris.</p></div></div>
        <div class="user-filter-bar setting-input-filter"><label class="user-filter-field user-filter-search"><span>Pencarian Real-Time</span><span class="user-search"><svg><use href="#icon-search"/></svg><input id="userTableSearch" type="search" maxlength="100" placeholder="Cari {{ strtolower($page['title']) }}..." aria-label="Cari data"></span></label></div>
        <div class="user-table-scroll"><table class="user-table"><thead><tr><th class="user-number-heading">NO</th>@foreach($page['columns'] as $column)<th>{{ $column['label'] }}</th>@endforeach<th class="user-actions-heading">AKSI</th></tr></thead><tbody id="userTableBody">
            @forelse($records as $record)
                @php
                    $id = $record->getRouteKey();
                    $payload = ['id' => $id, 'detail' => []];
                    foreach ($page['fields'] as $field) {
                        if ($field['type'] === 'file') continue;
                        $payload[$field['name']] = $record->getAttribute($field['name']);
                        $detailValue = $record->getAttribute($field['name']);
                        if ($field['type'] === 'select') {
                            $option = ($optionSets[$field['options']] ?? collect())->firstWhere($field['value'], $detailValue);
                            $detailValue = $option ? data_get($option, $field['text']) : null;
                        }
                        $payload['detail'][$field['label']] = $detailValue;
                    }
                    if ($config === 'judul_headers') {
                        foreach (['gambar1','gambar2','gambar3','gambar4','header7'] as $imageField) {
                            $payload['detail'][strtoupper($imageField)] = $record->{$imageField} ? 'Berkas tersedia' : 'Belum diunggah';
                        }
                    }
                    foreach ($page['columns'] as $column) $payload['detail'][$column['label']] = data_get($record, $column['key']);
                @endphp
                <tr data-search-row><td class="user-row-number">{{ $loop->iteration }}</td>@foreach($page['columns'] as $column)<td>{{ data_get($record, $column['key']) ?? '—' }}</td>@endforeach<td class="user-row-actions"><button class="row-icon-button detail-record" type="button" title="Lihat detail" aria-label="Lihat detail" data-record="{{ json_encode($payload, JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_TAG | JSON_HEX_AMP) }}"><svg><use href="#icon-eye"/></svg></button><button class="row-icon-button edit-record" type="button" title="Edit data" aria-label="Edit data" data-edit-url="{{ route($page['route'].'.update', $id) }}" data-record="{{ json_encode($payload, JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_TAG | JSON_HEX_AMP) }}"><svg><use href="#icon-edit"/></svg></button><form method="post" action="{{ route($page['route'].'.destroy', $id) }}" data-delete-form data-action-label="hapus data">@csrf @method('DELETE')<button class="row-icon-button is-danger" type="submit" title="Hapus data" aria-label="Hapus data"><svg><use href="#icon-trash"/></svg></button></form></td></tr>
            @empty<tr><td colspan="{{ count($page['columns']) + 2 }}"><div class="user-empty-state"><strong>Belum ada data</strong><span>Tambahkan data pertama untuk memulai.</span></div></td></tr>@endforelse
        </tbody></table><div class="user-no-results" id="userNoResults" hidden>Tidak ada data yang sesuai pencarian.</div></div>
        <div class="user-table-footer"><span>Menampilkan <strong id="rangeStart">{{ $records->count() ? 1 : 0 }}</strong>–<strong id="rangeEnd">{{ min(10, $records->count()) }}</strong> dari <strong id="visibleRows">{{ $records->count() }}</strong> data</span><div class="user-pagination-controls"><label>Baris per halaman <select id="pageSize"><option value="10" selected>10</option><option value="25">25</option><option value="50">50</option><option value="all">Semua</option></select></label><nav class="user-pagination" aria-label="Navigasi halaman"><button type="button" id="previousPage">Prev</button><div id="pageNumbers"></div><button type="button" id="nextPage">Next</button></nav></div></div>
    </section>
</main>
<div class="user-modal-backdrop" id="recordModal" hidden><section class="user-modal user-modal-large" role="dialog" aria-modal="true" aria-labelledby="recordModalTitle"><div class="user-modal-header"><span class="modal-heading-icon"><svg><use href="#{{ $page['icon'] }}"/></svg></span><div class="modal-heading-copy"><span class="modal-eyebrow">SI-PENGUIN · KONFIGURASI</span><h2 id="recordModalTitle">Tambah {{ $page['title'] }}</h2><p id="recordModalDescription">Lengkapi informasi konfigurasi.</p></div><button type="button" class="user-modal-close" data-close-modal aria-label="Tutup modal"><svg><use href="#icon-close"/></svg></button></div>
<form id="recordForm" method="post" action="{{ $storeUrl }}" @if($page['enctype'] ?? false) enctype="multipart/form-data" @endif data-store-url="{{ $storeUrl }}" data-update-url-template="{{ $updateUrlTemplate }}" data-validation-id="{{ $oldRecordId }}" data-has-errors="{{ $errors->any() ? '1' : '0' }}" data-page-type="{{ $config }}" data-add-label="Tambah {{ $page['title'] }}" data-record-label="{{ $recordLabel }}" novalidate>@csrf<input type="hidden" name="_record_id" id="recordId" value="{{ $oldRecordId }}"><input type="hidden" name="_method" id="recordMethod" value="">
    <div class="user-modal-body setting-input-form-body"><div class="setting-form-grid">
        @foreach($page['fields'] as $field)
            <label class="admin-field {{ in_array($field['type'], ['textarea','file'], true) ? 'field-wide' : '' }}">{{ $field['label'] }} @if($field['required'] ?? true)<em>*</em>@endif
                @if($field['type'] === 'select')
                    <select name="{{ $field['name'] }}" @if($field['required'] ?? true) required @endif><option value="">Pilih {{ strtolower($field['label']) }}</option>@foreach(($optionSets[$field['options']] ?? collect()) as $option)<option value="{{ data_get($option, $field['value']) }}" @selected((string)old($field['name']) === (string)data_get($option, $field['value']))>{{ ($field['code'] ?? null) ? data_get($option, $field['code']).' · ' : '' }}{{ data_get($option, $field['text']) }}</option>@endforeach</select>
                @elseif($field['type'] === 'choice')
                    <select name="{{ $field['name'] }}" @if($field['required'] ?? true) required @endif><option value="">Pilih {{ strtolower($field['label']) }}</option>@foreach($field['choices'] as $value => $label)<option value="{{ $value }}" @selected((string)old($field['name']) === (string)$value)>{{ $label }}</option>@endforeach</select>
                @elseif($field['type'] === 'textarea')
                    <textarea name="{{ $field['name'] }}" rows="3" @if($field['required'] ?? true) required @endif maxlength="5000">{{ old($field['name']) }}</textarea>
                @elseif($field['type'] === 'file')
                    <input type="file" name="{{ $field['name'] }}" accept=".jpg,.jpeg,.png,image/jpeg,image/png" @if($field['required'] ?? true) required @endif><span>Format JPG atau PNG, maksimal 2 MB. Saat edit, biarkan kosong untuk mempertahankan berkas lama.</span>
                @else
                    <input type="{{ $field['type'] }}" name="{{ $field['name'] }}" @if($field['required'] ?? true) required @endif maxlength="255" @if(isset($field['min'])) min="{{ $field['min'] }}" @endif value="{{ old($field['name']) }}" autocomplete="off">
                @endif
                @error($field['name'])<small>{{ $message }}</small>@enderror
            </label>
        @endforeach
    </div></div><footer class="user-modal-footer"><button type="button" class="user-cancel-button" data-close-modal>Batal</button><button type="submit" class="user-save-button"><svg><use href="#icon-check"/></svg><span id="recordSubmitText">Simpan data</span></button></footer>
</form></section></div>
<div class="user-drawer-backdrop" id="recordDrawer" hidden><aside class="user-detail-drawer" role="dialog" aria-modal="true" aria-labelledby="recordDrawerTitle"><header class="user-drawer-header"><div class="user-drawer-title-icon"><svg><use href="#{{ $page['icon'] }}"/></svg></div><div class="user-drawer-heading"><span class="user-table-kicker">RINGKASAN KONFIGURASI</span><h2 id="recordDrawerTitle">Detail {{ $page['title'] }}</h2><p id="recordDrawerSubtitle">Data yang tersimpan</p></div><button type="button" class="user-modal-close" data-close-drawer aria-label="Tutup detail"><svg><use href="#icon-close"/></svg></button></header><div class="user-drawer-body" id="recordDrawerBody"></div><footer class="user-drawer-footer"><button type="button" class="user-cancel-button" data-close-drawer>Tutup</button><button type="button" class="user-save-button" id="drawerEditButton"><svg><use href="#icon-edit"/></svg>Edit data</button></footer></aside></div>
<div class="ui-confirm-backdrop" id="uiConfirm" hidden><section class="ui-confirm-dialog" role="alertdialog" aria-modal="true" aria-labelledby="uiConfirmTitle" aria-describedby="uiConfirmMessage"><span class="ui-confirm-icon"><svg><use href="#icon-shield"/></svg></span><h2 id="uiConfirmTitle">Konfirmasi tindakan</h2><p id="uiConfirmMessage">Pastikan data yang dimasukkan sudah benar.</p><div class="ui-confirm-actions"><button type="button" class="ui-confirm-cancel" id="uiConfirmCancel">Batal</button><button type="button" class="ui-confirm-accept" id="uiConfirmAccept">Ya, lanjutkan</button></div></section></div>
@endsection
@push('styles')<link rel="stylesheet" href="{{ asset('css/user-admin.css') }}">@endpush
@push('scripts')<script src="{{ asset('js/user-admin.js') }}" defer></script>@endpush
