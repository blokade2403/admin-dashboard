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
    $isModernWorkflowModal = in_array($config, ['workflow_steps', 'workflow_step_sub_kategori_rkbu', 'position_sub_kategori_rkbu'], true);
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
    @if($config === 'workflow_steps')
        @php
            $workflowGroups = $records->groupBy(fn ($step) => $step->workflow_id);
        @endphp
        <section class="workflow-step-groups" id="userTableBody" aria-label="Daftar workflow dan tahap persetujuannya">
            @forelse($workflowGroups as $workflowSteps)
                @php
                    $workflow = $workflowSteps->first()->workflow;
                @endphp
                <article class="workflow-step-card">
                    <header class="workflow-step-card-header"><div><h2>{{ $workflow->nama_workflow ?? 'Workflow tanpa nama' }}</h2><p>{{ $workflowSteps->count() }} tahap persetujuan</p></div><span>{{ strtoupper($workflow->modul ?? 'WORKFLOW') }}</span></header>
                    <ol class="workflow-step-list">
                        @foreach($workflowSteps->sortBy('step_order') as $workflowStep)
                            @php
                                $validatorName = match ($workflowStep->validator_type) {
                                    'hierarchy' => 'Atasan berdasarkan hierarki · Level '.($workflowStep->hierarchy_level ?? '-'),
                                    'position' => $workflowStep->position->nama_jabatan ?? 'Jabatan belum dipilih',
                                    'role' => $workflowStep->systemRole->nama_role ?? 'Role belum dipilih',
                                    'user' => $workflowStep->validatorRole->nama_validator ?? $workflowStep->position->nama_jabatan ?? 'Validator belum dipilih',
                                    default => 'Validator belum dipilih',
                                };
                                if ($workflowStep->is_pptk_step) $validatorName = 'PPTK sesuai pemetaan subkategori';
                                $stepPayload = ['id' => $workflowStep->getRouteKey()];
                                foreach ($page['fields'] as $field) $stepPayload[$field['name']] = $workflowStep->getAttribute($field['name']);
                            @endphp
                            <li class="workflow-step-item">
                                <span class="workflow-step-number" aria-label="Tahap {{ $workflowStep->step_order }}">{{ $workflowStep->step_order }}</span>
                                <div class="workflow-step-content">
                                    <div class="workflow-step-main"><div class="workflow-step-copy"><h3>Tahap {{ $workflowStep->step_order }} @if($workflowStep->is_required)<span class="workflow-required-badge">Wajib</span>@else<span class="workflow-optional-badge">Opsional</span>@endif</h3><p class="workflow-validator-name">{{ $validatorName }}</p><p class="workflow-step-meta">{{ ucfirst($workflowStep->validator_type) }} · Persetujuan {{ $workflowStep->approval_type === 'parallel' ? 'paralel' : 'berurutan' }}@if($workflowStep->is_pptk_step) · Tahap PPTK @endif</p><p class="workflow-step-scope">{{ $workflowStep->subKategoriRkbus->isEmpty() ? 'Berlaku untuk semua subkategori workflow ini' : 'Berlaku untuk '.$workflowStep->subKategoriRkbus->count().' subkategori RKBU' }}</p></div>
                                        <div class="workflow-step-actions"><button class="workflow-step-edit edit-record" type="button" title="Edit tahap" aria-label="Edit tahap {{ $workflowStep->step_order }}" data-edit-url="{{ route($page['route'].'.update', $workflowStep->getRouteKey()) }}" data-record="{{ json_encode($stepPayload, JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_TAG | JSON_HEX_AMP) }}"><svg><use href="#icon-edit"/></svg><span>Edit</span></button><form method="post" action="{{ route($page['route'].'.destroy', $workflowStep->getRouteKey()) }}" data-delete-form data-action-label="hapus tahap">@csrf @method('DELETE')<button class="workflow-step-delete" type="submit" title="Hapus tahap" aria-label="Hapus tahap {{ $workflowStep->step_order }}"><svg><use href="#icon-trash"/></svg><span>Hapus</span></button></form></div>
                                    </div>
                                </div>
                            </li>
                        @endforeach
                    </ol>
                </article>
            @empty
                <div class="user-empty-state"><strong>Belum ada workflow step</strong><span>Tambahkan tahap pertama untuk membentuk alur persetujuan.</span></div>
            @endforelse
        </section>
    @elseif($config === 'workflow_step_sub_kategori_rkbu')
        @php
            $mappingGroups = $records->groupBy(fn ($mapping) => $mapping->workflowStep?->workflow_id ?? 'workflow-missing')
                ->sortBy(fn ($items) => strtolower((string) $items->first()?->workflowStep?->workflow?->nama_workflow));
        @endphp
        <section class="workflow-step-groups workflow-mapping-groups" id="userTableBody" aria-label="Daftar pemetaan workflow dan subkategori RKBU">
            @if($mappingGroups->isEmpty())
                <div class="user-empty-state"><strong>Belum ada pemetaan workflow</strong><span>Tambahkan pemetaan agar tahap persetujuan terkait dengan subkategori RKBU yang tepat.</span></div>
            @else
                @foreach($mappingGroups as $workflowMappings)
                    @php
                        $workflow = $workflowMappings->first()?->workflowStep?->workflow;
                        $stepGroups = $workflowMappings->groupBy('workflow_step_id')->sortBy(fn ($items) => (int) ($items->first()?->workflowStep?->step_order ?? 0));
                    @endphp
                    <article class="workflow-step-card workflow-mapping-card">
                        <header class="workflow-step-card-header"><div><h2>{{ $workflow?->nama_workflow ?? 'Workflow tanpa nama' }}</h2><p>{{ $stepGroups->count() }} tahap · {{ $workflowMappings->count() }} pemetaan subkategori</p></div><span>{{ strtoupper($workflow?->modul ?? 'WORKFLOW') }}</span></header>
                        <ol class="workflow-step-list">
                            @foreach($stepGroups as $stepMappings)
                                @php
                                    $workflowStep = $stepMappings->first()?->workflowStep;
                                    $validatorName = match ($workflowStep?->validator_type) {
                                        'hierarchy' => 'Atasan berdasarkan hierarki · Level '.($workflowStep->hierarchy_level ?? '-'),
                                        'position' => $workflowStep->position?->nama_jabatan ?? 'Jabatan belum dipilih',
                                        'role' => $workflowStep->systemRole?->nama_role ?? 'Role belum dipilih',
                                        'user' => $workflowStep->validatorRole?->nama_validator ?? 'Validator belum dipilih',
                                        default => 'Validator belum dipilih',
                                    };
                                @endphp
                                <li class="workflow-step-item workflow-mapping-step">
                                    <span class="workflow-step-number" aria-label="Tahap {{ $workflowStep?->step_order ?? '-' }}">{{ $workflowStep?->step_order ?? '-' }}</span>
                                    <div class="workflow-step-content">
                                        <div class="workflow-mapping-step-heading"><div><h3>Tahap {{ $workflowStep?->step_order ?? '-' }}</h3><p class="workflow-validator-name">{{ $validatorName }}</p><p class="workflow-step-meta">{{ ucfirst($workflowStep?->validator_type ?? 'validator') }} · Persetujuan {{ ($workflowStep?->approval_type ?? '') === 'parallel' ? 'paralel' : 'berurutan' }}</p></div><span class="workflow-mapping-count">{{ $stepMappings->count() }} subkategori</span></div>
                                        <div class="workflow-mapping-list">
                                            @foreach($stepMappings as $mapping)
                                                @php
                                                    $subcategory = $mapping->subKategoriRkbu;
                                                    $mappingPayload = ['id' => $mapping->getRouteKey(), 'workflow_step_id' => $mapping->workflow_step_id, 'sub_kategori_rkbu_id' => $mapping->sub_kategori_rkbu_id];
                                                @endphp
                                                <div class="workflow-mapping-row"><div class="workflow-mapping-description"><span class="workflow-mapping-code">{{ $subcategory?->kode_sub_kategori_rkbu ?? 'Kode belum tersedia' }}</span><strong>{{ $subcategory?->nama_sub_kategori_rkbu ?? 'Subkategori tidak ditemukan' }}</strong></div><div class="workflow-step-actions"><button class="workflow-step-edit edit-record" type="button" title="Edit pemetaan" aria-label="Edit pemetaan {{ $subcategory?->nama_sub_kategori_rkbu ?? '' }}" data-edit-url="{{ route($page['route'].'.update', $mapping->getRouteKey()) }}" data-record="{{ json_encode($mappingPayload, JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_TAG | JSON_HEX_AMP) }}"><svg><use href="#icon-edit"/></svg><span>Edit</span></button><form method="post" action="{{ route($page['route'].'.destroy', $mapping->getRouteKey()) }}" data-delete-form data-action-label="hapus pemetaan">@csrf @method('DELETE')<button class="workflow-step-delete" type="submit" title="Hapus pemetaan" aria-label="Hapus pemetaan"><svg><use href="#icon-trash"/></svg><span>Hapus</span></button></form></div></div>
                                            @endforeach
                                        </div>
                                    </div>
                                </li>
                            @endforeach
                        </ol>
                    </article>
                @endforeach
            @endif
        </section>
    @elseif($config === 'position_sub_kategori_rkbu')
        @php
            $positionGroups = $records->groupBy(fn ($mapping) => $mapping->position_id ?? 'position-missing')
                ->sortBy(fn ($items) => strtolower((string) $items->first()?->position?->nama_jabatan));
        @endphp
        <section class="position-mapping-panel" id="userTableBody" aria-label="Pemetaan subkategori per jabatan">
            <header class="position-mapping-heading"><div><span class="user-table-kicker">PEMETAAN TANGGUNG JAWAB</span><h2>Pemetaan per jabatan</h2><p>Subkategori RKBU dikelompokkan menurut jabatan yang bertanggung jawab.</p></div><label class="position-mapping-search"><svg><use href="#icon-search"/></svg><input type="search" data-position-map-search maxlength="100" placeholder="Cari jabatan atau subkategori" aria-label="Cari jabatan atau subkategori"></label></header>
            <div class="position-mapping-summary" data-position-map-summary>{{ $records->count() }} pemetaan · {{ $positionGroups->count() }} jabatan</div>
            @if($positionGroups->isEmpty())
                <div class="user-empty-state"><strong>Belum ada pemetaan jabatan</strong><span>Tambahkan pemetaan untuk mengatur tanggung jawab subkategori RKBU.</span></div>
            @else
                <div class="position-mapping-groups">
                    @foreach($positionGroups as $positionMappings)
                        @php
                            $position = $positionMappings->first()?->position;
                        @endphp
                        <article class="position-mapping-group" data-position-map-group>
                            <header><div class="position-mapping-title"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 20V8h16v12M2 20h20M9 8V4h6v4M8 12h2m4 0h2m-8 4h2m4 0h2"/></svg><h3>{{ $position?->nama_jabatan ?? 'Jabatan tidak ditemukan' }}</h3></div><span class="position-mapping-count">{{ $positionMappings->count() }} subkategori</span></header>
                            <div class="position-mapping-list">
                                @foreach($positionMappings as $mapping)
                                    @php
                                        $subcategory = $mapping->subKategoriRkbu;
                                        $mappingPayload = [
                                            'id' => $mapping->getRouteKey(),
                                            'position_id' => $mapping->position_id,
                                            'id_sub_kategori_rkbu' => $mapping->id_sub_kategori_rkbu,
                                            'detail' => [
                                                'Jabatan' => $position?->nama_jabatan,
                                                'Kode Subkategori' => $subcategory?->kode_sub_kategori_rkbu,
                                                'Subkategori RKBU' => $subcategory?->nama_sub_kategori_rkbu,
                                            ],
                                        ];
                                    @endphp
                                    <div class="position-mapping-row" data-position-map-row>
                                        <div class="position-mapping-description"><strong>{{ $subcategory?->nama_sub_kategori_rkbu ?? 'Subkategori tidak ditemukan' }}</strong><span>Kode {{ $subcategory?->kode_sub_kategori_rkbu ?? 'belum tersedia' }}</span></div>
                                        <div class="position-mapping-actions">
                                            <button class="row-icon-button detail-record" type="button" title="Lihat detail" aria-label="Lihat detail pemetaan" data-record="{{ json_encode($mappingPayload, JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_TAG | JSON_HEX_AMP) }}"><svg><use href="#icon-eye"/></svg></button>
                                            <button class="row-icon-button edit-record" type="button" title="Edit pemetaan" aria-label="Edit pemetaan" data-edit-url="{{ route($page['route'].'.update', $mapping->getRouteKey()) }}" data-record="{{ json_encode($mappingPayload, JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_TAG | JSON_HEX_AMP) }}"><svg><use href="#icon-edit"/></svg></button>
                                            <form method="post" action="{{ route($page['route'].'.destroy', $mapping->getRouteKey()) }}" data-delete-form data-action-label="hapus pemetaan">@csrf @method('DELETE')<button class="row-icon-button is-danger" type="submit" title="Hapus pemetaan" aria-label="Hapus pemetaan"><svg><use href="#icon-trash"/></svg></button></form>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        </article>
                    @endforeach
                </div>
            @endif
        </section>
    @else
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
                        $payload['_image_previews'] = [];
                        foreach (['gambar1','gambar2','gambar3','gambar4','header7'] as $imageField) {
                            $payload['detail'][strtoupper($imageField)] = $record->{$imageField} ? 'Berkas tersedia' : 'Belum diunggah';
                            $storedPath = ltrim(preg_replace('#^public/#', '', (string) $record->{$imageField}), '/');
                            $payload['_image_previews'][$imageField] = $storedPath !== '' ? asset('storage/' . $storedPath) : '';
                        }
                    }
                    foreach ($page['columns'] as $column) $payload['detail'][$column['label']] = data_get($record, $column['key']);
                @endphp
                <tr data-search-row><td class="user-row-number">{{ $loop->iteration }}</td>@foreach($page['columns'] as $column)@php $colKey = strtolower((string) $column['key']); $colLabel = (string) $column['label']; $isPrimary = in_array($colKey, ['nama_rs', 'nama_workflow', 'nama_sub_kategori_rkbu'], true); $isCode = str_contains($colKey, 'kode'); @endphp<td data-label="{{ $colLabel }}" @if($isPrimary) data-is-primary="1" @endif @if($isCode) data-is-code="1" @endif>{{ data_get($record, $column['key']) ?? '—' }}</td>@endforeach<td class="user-row-actions"><button class="row-icon-button detail-record" type="button" title="Lihat detail" aria-label="Lihat detail" data-record="{{ json_encode($payload, JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_TAG | JSON_HEX_AMP) }}"><svg><use href="#icon-eye"/></svg></button><button class="row-icon-button edit-record" type="button" title="Edit data" aria-label="Edit data" data-edit-url="{{ route($page['route'].'.update', $id) }}" data-record="{{ json_encode($payload, JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_TAG | JSON_HEX_AMP) }}"><svg><use href="#icon-edit"/></svg></button><form method="post" action="{{ route($page['route'].'.destroy', $id) }}" data-delete-form data-action-label="hapus data">@csrf @method('DELETE')<button class="row-icon-button is-danger" type="submit" title="Hapus data" aria-label="Hapus data"><svg><use href="#icon-trash"/></svg></button></form></td></tr>
            @empty<tr><td colspan="{{ count($page['columns']) + 2 }}"><div class="user-empty-state"><strong>Belum ada data</strong><span>Tambahkan data pertama untuk memulai.</span></div></td></tr>@endforelse
        </tbody></table><div class="user-no-results" id="userNoResults" hidden>Tidak ada data yang sesuai pencarian.</div></div>
        <div class="user-table-footer"><span>Menampilkan <strong id="rangeStart">{{ $records->count() ? 1 : 0 }}</strong>–<strong id="rangeEnd">{{ min(10, $records->count()) }}</strong> dari <strong id="visibleRows">{{ $records->count() }}</strong> data</span><div class="user-pagination-controls"><label>Baris per halaman <select id="pageSize"><option value="10" selected>10</option><option value="25">25</option><option value="50">50</option><option value="all">Semua</option></select></label><nav class="user-pagination" aria-label="Navigasi halaman"><button type="button" id="previousPage">Prev</button><div id="pageNumbers"></div><button type="button" id="nextPage">Next</button></nav></div></div>
    </section>
    @endif
</main>
<div class="user-modal-backdrop {{ $isModernWorkflowModal ? 'workflow-step-modal-backdrop' : '' }}" id="recordModal" hidden><section class="user-modal user-modal-large {{ $isModernWorkflowModal ? 'workflow-step-modal' : '' }}" role="dialog" aria-modal="true" aria-labelledby="recordModalTitle"><div class="user-modal-header"><span class="modal-heading-icon"><svg><use href="#{{ $page['icon'] }}"/></svg></span><div class="modal-heading-copy"><span class="modal-eyebrow">SI-PENGUIN · KONFIGURASI</span><h2 id="recordModalTitle">Tambah {{ $page['title'] }}</h2><p id="recordModalDescription">{{ $isModernWorkflowModal ? 'Isi data yang diperlukan, lalu simpan perubahan.' : 'Lengkapi informasi konfigurasi.' }}</p></div><button type="button" class="user-modal-close" data-close-modal aria-label="Tutup modal"><svg><use href="#icon-close"/></svg></button></div>
<form id="recordForm" method="post" action="{{ $storeUrl }}" @if($page['enctype'] ?? false) enctype="multipart/form-data" @endif data-store-url="{{ $storeUrl }}" data-update-url-template="{{ $updateUrlTemplate }}" data-validation-id="{{ $oldRecordId }}" data-has-errors="{{ $errors->any() ? '1' : '0' }}" data-page-type="{{ $config }}" data-add-label="Tambah {{ $page['title'] }}" data-record-label="{{ $recordLabel }}" novalidate>@csrf<input type="hidden" name="_record_id" id="recordId" value="{{ $oldRecordId }}"><input type="hidden" name="_method" id="recordMethod" value="">
    @if($config === 'workflow_steps')
        @php($workflowFields = collect($page['fields'])->keyBy('name'))
        <div class="user-modal-body setting-input-form-body workflow-step-modal-body">
            <section class="workflow-modal-section" aria-labelledby="workflowBasicHeading">
                <header class="workflow-modal-section-heading"><span class="workflow-modal-section-icon"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M7 3h7l4 4v14H7z"/><path d="M14 3v5h5M10 13h5M10 17h5"/></svg></span><h3 id="workflowBasicHeading">Informasi Dasar</h3></header>
                <div class="workflow-modal-grid workflow-modal-grid-basic">
                    @foreach(['workflow_id', 'step_order'] as $fieldName)
                        @php($field = $workflowFields[$fieldName])
                        @include('master_backend.workflow_setting.partials.workflow-step-field', ['field' => $field, 'optionSets' => $optionSets])
                    @endforeach
                </div>
            </section>

            <section class="workflow-modal-section" aria-labelledby="workflowValidatorHeading">
                <header class="workflow-modal-section-heading"><span class="workflow-modal-section-icon"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M16 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2M10 11a4 4 0 1 0 0-8 4 4 0 0 0 0 8ZM20 8v6M23 11h-6"/></svg></span><h3 id="workflowValidatorHeading">Konfigurasi Validator</h3><span class="workflow-modal-section-hint">Penentu pihak yang menyetujui</span></header>
                @php($validatorField = $workflowFields['validator_type'])
                <fieldset class="workflow-validator-options">
                    <legend>Jenis Validator <em>*</em></legend>
                    <div class="workflow-validator-choice-grid">
                        @foreach(['role' => 'Role', 'position' => 'Jabatan', 'user' => 'User Spesifik', 'hierarchy' => 'Hierarki'] as $value => $label)
                            <label class="workflow-choice-card">
                                <input type="radio" name="{{ $validatorField['name'] }}" value="{{ $value }}" required @checked((string)old($validatorField['name'], 'role') === $value)>
                                <span><svg viewBox="0 0 24 24" aria-hidden="true">@if($value === 'role')<path d="M12 3 19 6v5c0 5-3 8-7 10-4-2-7-5-7-10V6z"/><path d="m9 12 2 2 4-4"/>@elseif($value === 'position')<path d="M4 7h16v13H4zM9 7V4h6v3M4 12h16M10 12v2h4v-2"/>@elseif($value === 'user')<circle cx="12" cy="8" r="4"/><path d="M5 21v-2a7 7 0 0 1 14 0v2"/>@else<path d="M12 3 19 6v5c0 5-3 8-7 10-4-2-7-5-7-10V6z"/><path d="M12 7v5l3 2"/>@endif</svg>{{ $label }}</span>
                            </label>
                        @endforeach
                    </div>
                    @error($validatorField['name'])<small class="workflow-modal-error">{{ $message }}</small>@enderror
                </fieldset>
                <div class="workflow-modal-grid">
                    @foreach(['role_id', 'validator_role_id', 'hierarchy_level', 'position_id'] as $fieldName)
                        @php($field = $workflowFields[$fieldName])
                        @include('master_backend.workflow_setting.partials.workflow-step-field', ['field' => $field, 'optionSets' => $optionSets])
                    @endforeach
                </div>
            </section>

            <section class="workflow-modal-section" aria-labelledby="workflowApprovalHeading">
                <header class="workflow-modal-section-heading"><span class="workflow-modal-section-icon"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 5h16M4 12h10M4 19h6"/><path d="m16 15 2 2 4-4"/></svg></span><h3 id="workflowApprovalHeading">Aturan Persetujuan</h3></header>
                @php($approvalField = $workflowFields['approval_type'])
                <fieldset class="workflow-approval-options">
                    <legend>Tipe Persetujuan <em>*</em></legend>
                    <div class="workflow-approval-choice-grid">
                        @foreach(['sequential' => ['Berurutan', 'Menunggu tahap sebelumnya selesai sebelum diproses.'], 'parallel' => ['Paralel', 'Dapat disetujui bersamaan dengan tahap lain yang sejajar.']] as $value => $choice)
                            <label class="workflow-approval-card">
                                <input type="radio" name="{{ $approvalField['name'] }}" value="{{ $value }}" required @checked((string)old($approvalField['name'], 'sequential') === $value)>
                                <span class="workflow-approval-icon"><svg viewBox="0 0 24 24" aria-hidden="true">@if($value === 'sequential')<path d="M5 4v7h7M5 11l4-4M5 11l4 4M12 18h7"/>@else<circle cx="12" cy="12" r="2"/><circle cx="5" cy="5" r="2"/><circle cx="19" cy="5" r="2"/><path d="m10.5 10.5-4-4M13.5 10.5l4-4M12 14v6"/>@endif</svg></span>
                                <span class="workflow-approval-copy"><strong>{{ $choice[0] }}</strong><small>{{ $choice[1] }}</small></span>
                            </label>
                        @endforeach
                    </div>
                    @error($approvalField['name'])<small class="workflow-modal-error">{{ $message }}</small>@enderror
                </fieldset>
                <div class="workflow-flag-grid">
                    @foreach(['is_required' => ['Step Wajib', 'Tidak dapat dilewati', '1'], 'is_pptk_step' => ['Step PPTK', 'Validasi khusus PPTK', '0']] as $fieldName => $setting)
                        @php($field = $workflowFields[$fieldName])
                        <fieldset class="workflow-flag-card">
                            <legend>{{ $setting[0] }} @if($field['required'] ?? true)<em>*</em>@endif</legend>
                            <small>{{ $setting[1] }}</small>
                            <div class="workflow-flag-options">
                                @foreach($field['choices'] as $value => $label)
                                    <label><input type="radio" name="{{ $field['name'] }}" value="{{ $value }}" @checked((string)old($field['name'], $setting[2]) === (string)$value)><span>{{ $label }}</span></label>
                                @endforeach
                            </div>
                            @error($field['name'])<small class="workflow-modal-error">{{ $message }}</small>@enderror
                        </fieldset>
                    @endforeach
                </div>
            </section>
        </div>
    @elseif(in_array($config, ['workflow_step_sub_kategori_rkbu', 'position_sub_kategori_rkbu'], true))
        <div class="user-modal-body setting-input-form-body workflow-step-modal-body">
            <section class="workflow-modal-section" aria-labelledby="workflowMappingHeading">
                <header class="workflow-modal-section-heading"><span class="workflow-modal-section-icon"><svg viewBox="0 0 24 24" aria-hidden="true">@if($config === 'position_sub_kategori_rkbu')<path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2m7-10a4 4 0 1 0 0-8 4 4 0 0 0 0 8m13 10v-2a4 4 0 0 0-3-3.9M16 3.1a4 4 0 0 1 0 7.8"/>@else<path d="m12 3 9 5-9 5-9-5 9-5z"/><path d="m3 12 9 5 9-5M3 16l9 5 9-5"/>@endif</svg></span><h3 id="workflowMappingHeading">{{ $config === 'position_sub_kategori_rkbu' ? 'Pemetaan Jabatan & Sub Kategori' : 'Pemetaan Tahap & Sub Kategori' }}</h3><span class="workflow-modal-section-hint">{{ $config === 'position_sub_kategori_rkbu' ? 'Cakupan jabatan RKBU' : 'Relasi tahap workflow' }}</span></header>
                <div class="workflow-modal-grid workflow-modal-grid-single">
                    @foreach($page['fields'] as $field)
                        <div class="workflow-modal-field">
                            <label for="workflowMapping_{{ $field['name'] }}">{{ $field['label'] }} @if($field['required'] ?? true)<em>*</em>@endif</label>
                            <select id="workflowMapping_{{ $field['name'] }}" name="{{ $field['name'] }}" @if($field['required'] ?? true) required @endif>
                                <option value="">Pilih {{ strtolower($field['label']) }}</option>
                                @foreach(($optionSets[$field['options']] ?? collect()) as $option)
                                    <option value="{{ data_get($option, $field['value']) }}" @selected((string)old($field['name']) === (string)data_get($option, $field['value']))>{{ ($field['code'] ?? null) ? data_get($option, $field['code']).' · ' : '' }}{{ data_get($option, $field['text']) }}</option>
                                @endforeach
                            </select>
                            @error($field['name'])<small class="workflow-modal-error">{{ $message }}</small>@enderror
                        </div>
                    @endforeach
                </div>
            </section>
        </div>
    @else
        <div class="user-modal-body setting-input-form-body"><div class="setting-form-grid">
            @foreach($page['fields'] as $field)
                <div class="admin-field {{ $field['type'] === 'textarea' || ($field['type'] === 'file' && $config !== 'judul_headers') ? 'field-wide' : '' }}"><span class="admin-field-label">{{ $field['label'] }} @if($field['required'] ?? true)<em>*</em>@endif</span>
                    @if($field['type'] === 'select')
                        <select name="{{ $field['name'] }}" @if($field['required'] ?? true) required @endif><option value="">Pilih {{ strtolower($field['label']) }}</option>@foreach(($optionSets[$field['options']] ?? collect()) as $option)<option value="{{ data_get($option, $field['value']) }}" @selected((string)old($field['name']) === (string)data_get($option, $field['value']))>{{ ($field['code'] ?? null) ? data_get($option, $field['code']).' · ' : '' }}{{ data_get($option, $field['text']) }}</option>@endforeach</select>
                    @elseif($field['type'] === 'choice')
                        <select name="{{ $field['name'] }}" @if($field['required'] ?? true) required @endif><option value="">Pilih {{ strtolower($field['label']) }}</option>@foreach($field['choices'] as $value => $label)<option value="{{ $value }}" @selected((string)old($field['name']) === (string)$value)>{{ $label }}</option>@endforeach</select>
                    @elseif($field['type'] === 'textarea')
                        <textarea name="{{ $field['name'] }}" rows="3" @if($field['required'] ?? true) required @endif maxlength="5000">{{ old($field['name']) }}</textarea>
                    @elseif($field['type'] === 'file')
                        @if($config === 'judul_headers')
                            <div class="judul-image-upload" data-image-preview-wrapper data-image-field="{{ $field['name'] }}">
                                <div class="judul-image-preview"><img data-image-preview alt="Pratinjau {{ $field['label'] }}" hidden><div data-image-empty><svg viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="3" width="18" height="18" rx="3"></rect><circle cx="8.5" cy="8.5" r="1.5"></circle><path d="m21 15-5-5L5 21"></path></svg><strong>Belum ada gambar</strong><small>Pratinjau akan tampil di sini</small></div></div>
                                <label class="judul-image-picker"><input type="file" name="{{ $field['name'] }}" accept=".jpg,.jpeg,.png,image/jpeg,image/png" data-image-input @if($field['required'] ?? true) required @endif><span class="judul-image-picker-icon" aria-hidden="true">+</span><span><b>Pilih gambar</b><small>JPG atau PNG, maksimal 2 MB</small></span></label>
                                <span class="judul-image-status" data-image-status>Saat edit, gambar lama dipertahankan jika tidak memilih gambar baru.</span>
                            </div>
                        @else
                            <input type="file" name="{{ $field['name'] }}" accept=".jpg,.jpeg,.png,image/jpeg,image/png" @if($field['required'] ?? true) required @endif><span>Format JPG atau PNG, maksimal 2 MB. Saat edit, biarkan kosong untuk mempertahankan berkas lama.</span>
                        @endif
                    @else
                        <input type="{{ $field['type'] }}" name="{{ $field['name'] }}" @if($field['required'] ?? true) required @endif maxlength="255" @if(isset($field['min'])) min="{{ $field['min'] }}" @endif value="{{ old($field['name']) }}" autocomplete="off">
                    @endif
                    @error($field['name'])<small>{{ $message }}</small>@enderror
                </div>
            @endforeach
        </div></div>
    @endif
    @if($isModernWorkflowModal)
        <footer class="user-modal-footer workflow-step-modal-footer"><span><em>*</em> Menandakan kolom wajib diisi</span><div><button type="button" class="user-cancel-button" data-close-modal>Batal</button><button type="submit" class="user-save-button"><svg><use href="#icon-check"/></svg><span id="recordSubmitText">Simpan data</span></button></div></footer>
    @else
        <footer class="user-modal-footer"><button type="button" class="user-cancel-button" data-close-modal>Batal</button><button type="submit" class="user-save-button"><svg><use href="#icon-check"/></svg><span id="recordSubmitText">Simpan data</span></button></footer>
    @endif
</form></section></div>
<div class="user-drawer-backdrop" id="recordDrawer" hidden><aside class="user-detail-drawer" role="dialog" aria-modal="true" aria-labelledby="recordDrawerTitle"><header class="user-drawer-header"><div class="user-drawer-title-icon"><svg><use href="#{{ $page['icon'] }}"/></svg></div><div class="user-drawer-heading"><span class="user-table-kicker">RINGKASAN KONFIGURASI</span><h2 id="recordDrawerTitle">Detail {{ $page['title'] }}</h2><p id="recordDrawerSubtitle">Data yang tersimpan</p></div><button type="button" class="user-modal-close" data-close-drawer aria-label="Tutup detail"><svg><use href="#icon-close"/></svg></button></header><div class="user-drawer-body" id="recordDrawerBody"></div><footer class="user-drawer-footer"><button type="button" class="user-cancel-button" data-close-drawer>Tutup</button><button type="button" class="user-save-button" id="drawerEditButton"><svg><use href="#icon-edit"/></svg>Edit data</button></footer></aside></div>
<div class="ui-confirm-backdrop" id="uiConfirm" hidden><section class="ui-confirm-dialog" role="alertdialog" aria-modal="true" aria-labelledby="uiConfirmTitle" aria-describedby="uiConfirmMessage"><span class="ui-confirm-icon"><svg><use href="#icon-shield"/></svg></span><h2 id="uiConfirmTitle">Konfirmasi tindakan</h2><p id="uiConfirmMessage">Pastikan data yang dimasukkan sudah benar.</p><div class="ui-confirm-actions"><button type="button" class="ui-confirm-cancel" id="uiConfirmCancel">Batal</button><button type="button" class="ui-confirm-accept" id="uiConfirmAccept">Ya, lanjutkan</button></div></section></div>
@endsection
@push('styles')<link rel="stylesheet" href="{{ asset('css/user-admin.css') }}">@if($config === 'judul_headers')<link rel="stylesheet" href="{{ asset('css/judul-header-form.css') }}">@endif @if($isModernWorkflowModal)<link rel="stylesheet" href="{{ asset('css/workflow-step-modal.css') }}{{ is_file(public_path('css/workflow-step-modal.css')) ? '?v=' . filemtime(public_path('css/workflow-step-modal.css')) : '' }}">@endif @if(in_array($config, ['workflow_steps','workflow_step_sub_kategori_rkbu','position_sub_kategori_rkbu'], true))<link rel="stylesheet" href="{{ asset('css/workflow-step-list.css') }}">@endif <link rel="stylesheet" href="{{ asset('css/workflow-setting-responsive.css') }}{{ is_file(public_path('css/workflow-setting-responsive.css')) ? '?v=' . filemtime(public_path('css/workflow-setting-responsive.css')) : '' }}">@endpush
@push('scripts')<script src="{{ asset('js/user-admin.js') }}{{ is_file(public_path('js/user-admin.js')) ? '?v=' . filemtime(public_path('js/user-admin.js')) : '' }}" defer></script>@endpush
