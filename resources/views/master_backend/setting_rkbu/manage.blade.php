@extends('layouts.admin')
@php
    $definitions = [
        'rkbu_aktivitas' => [
            'title' => 'Aktivitas',
            'route' => 'aktivitas',
            'icon' => 'icon-activity',
            'fields' => [
                [
                    'name' => 'id_program',
                    'label' => 'Program',
                    'type' => 'select',
                    'options' => 'programs',
                    'value' => 'id_program',
                    'text' => 'nama_program',
                    'code' => 'kode_program',
                ],
                [
                    'name' => 'id_sub_kegiatan',
                    'label' => 'Sub Kegiatan',
                    'type' => 'select',
                    'options' => 'sub_kegiatans',
                    'value' => 'id_sub_kegiatan',
                    'text' => 'nama_sub_kegiatan',
                    'code' => 'kode_sub_kegiatan',
                ],
                ['name' => 'kode_aktivitas', 'label' => 'Kode Aktivitas', 'type' => 'text'],
                ['name' => 'nama_aktivitas', 'label' => 'Nama Aktivitas', 'type' => 'text'],
            ],
            'columns' => [
                ['label' => 'KODE', 'key' => 'kode_aktivitas'],
                ['label' => 'NAMA AKTIVITAS', 'key' => 'nama_aktivitas'],
                ['label' => 'PROGRAM', 'key' => 'program.nama_program'],
                ['label' => 'SUB KEGIATAN', 'key' => 'sub_kegiatan.nama_sub_kegiatan'],
            ],
        ],
        'rkbu_jenis_belanjas' => [
            'title' => 'Jenis Belanja',
            'route' => 'jenis_belanjas',
            'icon' => 'icon-wallet',
            'fields' => [
                ['name' => 'kode_jenis_belanja', 'label' => 'Kode Jenis Belanja', 'type' => 'text'],
                ['name' => 'nama_jenis_belanja', 'label' => 'Nama Jenis Belanja', 'type' => 'text'],
            ],
            'columns' => [
                ['label' => 'KODE', 'key' => 'kode_jenis_belanja'],
                ['label' => 'NAMA JENIS BELANJA', 'key' => 'nama_jenis_belanja'],
            ],
        ],
        'rkbu_jenis_kategori_rkbus' => [
            'title' => 'Jenis Kategori RKBU',
            'route' => 'jenis_kategori_rkbus',
            'icon' => 'icon-layers',
            'fields' => [
                [
                    'name' => 'id_jenis_belanja',
                    'label' => 'Jenis Belanja',
                    'type' => 'select',
                    'options' => 'jenis_belanjas',
                    'value' => 'id_jenis_belanja',
                    'text' => 'nama_jenis_belanja',
                    'code' => 'kode_jenis_belanja',
                ],
                ['name' => 'kode_jenis_kategori_rkbu', 'label' => 'Kode Jenis Kategori RKBU', 'type' => 'text'],
                ['name' => 'nama_jenis_kategori_rkbu', 'label' => 'Nama Jenis Kategori RKBU', 'type' => 'text'],
            ],
            'columns' => [
                ['label' => 'KODE', 'key' => 'kode_jenis_kategori_rkbu'],
                ['label' => 'JENIS KATEGORI RKBU', 'key' => 'nama_jenis_kategori_rkbu'],
                ['label' => 'JENIS BELANJA', 'key' => 'jenis_belanja.nama_jenis_belanja'],
            ],
        ],
        'rkbu_programs' => [
            'title' => 'Program',
            'route' => 'programs',
            'icon' => 'icon-list-check',
            'fields' => [
                ['name' => 'kode_program', 'label' => 'Kode Program', 'type' => 'text'],
                ['name' => 'nama_program', 'label' => 'Nama Program', 'type' => 'text'],
            ],
            'columns' => [
                ['label' => 'KODE', 'key' => 'kode_program'],
                ['label' => 'NAMA PROGRAM', 'key' => 'nama_program'],
            ],
        ],
        'rkbu_kegiatans' => [
            'title' => 'Kegiatan',
            'route' => 'kegiatans',
            'icon' => 'icon-list-check',
            'fields' => [
                [
                    'name' => 'id_program',
                    'label' => 'Program',
                    'type' => 'select',
                    'options' => 'programs',
                    'value' => 'id_program',
                    'text' => 'nama_program',
                    'code' => 'kode_program',
                ],
                ['name' => 'kode_kegiatan', 'label' => 'Kode Kegiatan', 'type' => 'text'],
                ['name' => 'nama_kegiatan', 'label' => 'Nama Kegiatan', 'type' => 'text'],
            ],
            'columns' => [
                ['label' => 'KODE', 'key' => 'kode_kegiatan'],
                ['label' => 'NAMA KEGIATAN', 'key' => 'nama_kegiatan'],
                ['label' => 'PROGRAM', 'key' => 'program.nama_program'],
            ],
        ],
        'rkbu_sub_kegiatans' => [
            'title' => 'Sub Kegiatan',
            'route' => 'sub_kegiatans',
            'icon' => 'icon-list-check',
            'fields' => [
                [
                    'name' => 'id_kegiatan',
                    'label' => 'Kegiatan',
                    'type' => 'select',
                    'options' => 'kegiatans',
                    'value' => 'id_kegiatan',
                    'text' => 'nama_kegiatan',
                    'code' => 'kode_kegiatan',
                ],
                ['name' => 'kode_sub_kegiatan', 'label' => 'Kode Sub Kegiatan', 'type' => 'text'],
                ['name' => 'nama_sub_kegiatan', 'label' => 'Nama Sub Kegiatan', 'type' => 'text'],
                [
                    'name' => 'id_sumber_dana',
                    'label' => 'Sumber Dana',
                    'type' => 'select',
                    'options' => 'sumber_danas',
                    'value' => 'id_sumber_dana',
                    'text' => 'nama_sumber_dana',
                ],
                ['name' => 'tujuan_sub_kegiatan', 'label' => 'Tujuan Sub Kegiatan', 'type' => 'textarea'],
                ['name' => 'indikator_sub_kegiatan', 'label' => 'Indikator Sub Kegiatan', 'type' => 'textarea'],
            ],
            'columns' => [
                ['label' => 'KODE', 'key' => 'kode_sub_kegiatan'],
                ['label' => 'NAMA SUB KEGIATAN', 'key' => 'nama_sub_kegiatan'],
                ['label' => 'KEGIATAN', 'key' => 'kegiatan.nama_kegiatan'],
                ['label' => 'SUMBER DANA', 'key' => 'sumber_danas.nama_sumber_dana'],
            ],
        ],
        'rkbu_kategori_rekenings' => [
            'title' => 'Kategori Rekening',
            'route' => 'kategori_rekenings',
            'icon' => 'icon-wallet',
            'fields' => [
                ['name' => 'kode_kategori_rekening', 'label' => 'Kode Kategori Rekening', 'type' => 'text'],
                ['name' => 'nama_kategori_rekening', 'label' => 'Nama Kategori Rekening', 'type' => 'text'],
            ],
            'columns' => [
                ['label' => 'KODE', 'key' => 'kode_kategori_rekening'],
                ['label' => 'NAMA KATEGORI REKENING', 'key' => 'nama_kategori_rekening'],
            ],
        ],
        'rkbu_obyek_belanjas' => [
            'title' => 'Obyek Belanja',
            'route' => 'obyek_belanjas',
            'icon' => 'icon-wallet',
            'fields' => [
                [
                    'name' => 'id_jenis_kategori_rkbu',
                    'label' => 'Jenis Kategori RKBU',
                    'type' => 'select',
                    'options' => 'jenis_kategori_rkbus',
                    'value' => 'id_jenis_kategori_rkbu',
                    'text' => 'nama_jenis_kategori_rkbu',
                    'code' => 'kode_jenis_kategori_rkbu',
                ],
                ['name' => 'kode_obyek_belanja', 'label' => 'Kode Obyek Belanja', 'type' => 'text'],
                ['name' => 'nama_obyek_belanja', 'label' => 'Nama Obyek Belanja', 'type' => 'text'],
            ],
            'columns' => [
                ['label' => 'KODE', 'key' => 'kode_obyek_belanja'],
                ['label' => 'NAMA OBYEK BELANJA', 'key' => 'nama_obyek_belanja'],
                ['label' => 'JENIS KATEGORI RKBU', 'key' => 'jenis_kategori_rkbu.nama_jenis_kategori_rkbu'],
            ],
        ],
        'rkbu_kategori_rkbus' => [
            'title' => 'Kategori RKBU',
            'route' => 'kategori_rkbus',
            'icon' => 'icon-layers',
            'fields' => [
                [
                    'name' => 'id_jenis_kategori_rkbu',
                    'label' => 'Jenis Kategori RKBU',
                    'type' => 'select',
                    'options' => 'jenis_kategori_rkbus',
                    'value' => 'id_jenis_kategori_rkbu',
                    'text' => 'nama_jenis_kategori_rkbu',
                    'code' => 'kode_jenis_kategori_rkbu',
                ],
                [
                    'name' => 'id_obyek_belanja',
                    'label' => 'Obyek Belanja',
                    'type' => 'select',
                    'options' => 'obyek_belanjas',
                    'value' => 'id_obyek_belanja',
                    'text' => 'nama_obyek_belanja',
                    'code' => 'kode_obyek_belanja',
                ],
                ['name' => 'kode_kategori_rkbu', 'label' => 'Kode Kategori RKBU', 'type' => 'text'],
                ['name' => 'nama_kategori_rkbu', 'label' => 'Nama Kategori RKBU', 'type' => 'text'],
            ],
            'columns' => [
                ['label' => 'KODE', 'key' => 'kode_kategori_rkbu'],
                ['label' => 'NAMA KATEGORI RKBU', 'key' => 'nama_kategori_rkbu'],
                ['label' => 'JENIS KATEGORI', 'key' => 'jenis_kategori_rkbu.nama_jenis_kategori_rkbu'],
                ['label' => 'OBYEK BELANJA', 'key' => 'obyek_belanja.nama_obyek_belanja'],
            ],
        ],
        'rkbu_sumber_danas' => [
            'title' => 'Sumber Dana',
            'route' => 'sumber_danas',
            'icon' => 'icon-wallet',
            'fields' => [['name' => 'nama_sumber_dana', 'label' => 'Nama Sumber Dana', 'type' => 'text']],
            'columns' => [['label' => 'NAMA SUMBER DANA', 'key' => 'nama_sumber_dana']],
        ],
        'rkbu_rekening_belanjas' => [
            'title' => 'Rekening Belanja',
            'route' => 'rekening_belanjas',
            'icon' => 'icon-file-spreadsheet',
            'fields' => [
                [
                    'name' => 'id_aktivitas',
                    'label' => 'Aktivitas',
                    'type' => 'select',
                    'options' => 'aktivitas',
                    'value' => 'id_aktivitas',
                    'text' => 'nama_aktivitas',
                    'code' => 'kode_aktivitas',
                ],
                ['name' => 'kode_rekening_belanja', 'label' => 'Kode Rekening Belanja', 'type' => 'text'],
                ['name' => 'nama_rekening_belanja', 'label' => 'Nama Rekening Belanja', 'type' => 'text'],
            ],
            'columns' => [
                ['label' => 'KODE', 'key' => 'kode_rekening_belanja'],
                ['label' => 'NAMA REKENING BELANJA', 'key' => 'nama_rekening_belanja'],
                ['label' => 'AKTIVITAS', 'key' => 'aktivitas.nama_aktivitas'],
            ],
        ],
        'rkbu_sub_kategori_rekenings' => [
            'title' => 'Sub Kategori Rekening',
            'route' => 'sub_kategori_rekenings',
            'icon' => 'icon-file-spreadsheet',
            'fields' => [
                [
                    'name' => 'id_kategori_rekening',
                    'label' => 'Kategori Rekening',
                    'type' => 'select',
                    'options' => 'kategori_rekenings',
                    'value' => 'id_kategori_rekening',
                    'text' => 'nama_kategori_rekening',
                    'code' => 'kode_kategori_rekening',
                ],
                ['name' => 'kode_sub_kategori_rekening', 'label' => 'Kode Sub Kategori Rekening', 'type' => 'text'],
                ['name' => 'nama_sub_kategori_rekening', 'label' => 'Nama Sub Kategori Rekening', 'type' => 'text'],
            ],
            'columns' => [
                ['label' => 'KODE', 'key' => 'kode_sub_kategori_rekening'],
                ['label' => 'NAMA SUB KATEGORI', 'key' => 'nama_sub_kategori_rekening'],
                ['label' => 'KATEGORI REKENING', 'key' => 'kategori_rekening.nama_kategori_rekening'],
            ],
        ],
        'rkbu_sub_kategori_rkbus' => [
            'title' => 'Sub Kategori RKBU',
            'route' => 'sub_kategori_rkbus',
            'icon' => 'icon-layers',
            'fields' => [
                [
                    'name' => 'id_kategori_rkbu',
                    'label' => 'Kategori RKBU',
                    'type' => 'select',
                    'options' => 'kategori_rkbus',
                    'value' => 'id_kategori_rkbu',
                    'text' => 'nama_kategori_rkbu',
                    'code' => 'kode_kategori_rkbu',
                ],
                [
                    'name' => 'id_sub_kategori_rekening',
                    'label' => 'Sub Kategori Rekening',
                    'type' => 'select',
                    'options' => 'sub_kategori_rekenings',
                    'value' => 'id_sub_kategori_rekening',
                    'text' => 'nama_sub_kategori_rekening',
                    'code' => 'kode_sub_kategori_rekening',
                ],
                ['name' => 'kode_sub_kategori_rkbu', 'label' => 'Kode Sub Kategori RKBU', 'type' => 'text'],
                ['name' => 'nama_sub_kategori_rkbu', 'label' => 'Nama Sub Kategori RKBU', 'type' => 'text'],
                [
                    'name' => 'status',
                    'label' => 'Status',
                    'type' => 'choice',
                    'required' => false,
                    'choices' => ['aktif' => 'Aktif', 'nonaktif' => 'Nonaktif'],
                ],
            ],
            'columns' => [
                ['label' => 'KODE', 'key' => 'kode_sub_kategori_rkbu'],
                ['label' => 'NAMA SUB KATEGORI RKBU', 'key' => 'nama_sub_kategori_rkbu'],
                ['label' => 'KATEGORI RKBU', 'key' => 'kategori_rkbu.nama_kategori_rkbu'],
                ['label' => 'SUB KATEGORI REKENING', 'key' => 'sub_kategori_rekening.nama_sub_kategori_rekening'],
                ['label' => 'STATUS', 'key' => 'status'],
            ],
        ],
    ];
    $page = $definitions[$config];
    $storeUrl = route($page['route'] . '.store');
    $updateUrlTemplate = route($page['route'] . '.update', '__ID__');
    $records = collect($records);
    $optionSets = $optionSets ?? [];
    $recordLabel = strtolower($page['title']);
    $isModernRkbuModal = in_array($config, [
        'rkbu_sub_kegiatans',
        'rkbu_aktivitas',
        'rkbu_sub_kategori_rkbus',
        'rkbu_rekening_belanjas',
        'rkbu_jenis_belanjas',
        'rkbu_jenis_kategori_rkbus',
        'rkbu_programs',
        'rkbu_kegiatans',
        'rkbu_kategori_rekenings',
        'rkbu_obyek_belanjas',
        'rkbu_kategori_rkbus',
        'rkbu_sub_kategori_rekenings',
        'rkbu_sumber_danas',
    ], true);
@endphp
@section('title', $page['title'])
@section('breadcrumb', 'Administrator / Konfigurasi / Setting RKBU / ' . $page['title'])
@section('content')
    <main class="user-admin-page setting-input-admin-page setting-rkbu-admin-page" id="userAdminPage"
        data-page-type="{{ $config }}" data-add-label="Tambah {{ $page['title'] }}"
        data-record-label="{{ $recordLabel }}">
        <header class="user-admin-heading">
            <div class="user-heading-main"><span class="user-heading-icon"><svg>
                        <use href="#{{ $page['icon'] }}" />
                    </svg></span>
                <div>
                    <div class="user-heading-title">
                        <h1>{{ $page['title'] }}</h1><span class="user-heading-tag">SETTING RKBU</span>
                    </div>
                    <p>Kelola master data {{ strtolower($page['title']) }} untuk perencanaan dan penganggaran RKBU.</p>
                </div>
            </div>
            <div class="user-heading-actions">
                <details class="user-export-menu">
                    <summary><svg>
                            <use href="#icon-download" />
                        </svg>Ekspor &amp; Manajemen<svg class="export-chevron">
                            <use href="#icon-chevron-down" />
                        </svg></summary>
                    <div class="user-export-options"><button type="button" data-export-csv><svg>
                                <use href="#icon-file-spreadsheet" />
                            </svg>Ekspor CSV</button><button type="button" data-reset-filters><svg>
                                <use href="#icon-refresh" />
                            </svg>Reset filter</button><button type="button" data-print-page><svg>
                                <use href="#icon-receipt" />
                            </svg>Cetak halaman</button></div>
                </details><button type="button" class="user-add-button" data-open-create><svg>
                        <use href="#icon-plus" />
                    </svg>Tambah {{ $page['title'] }}</button>
            </div>
        </header>
        @if (session('success'))
            <div class="user-alert is-success" role="status"><svg>
                    <use href="#icon-check" />
                </svg><span>{{ session('success') }}</span></div>
        @endif
        @if (session('error'))
            <div class="user-alert is-error" role="alert"><svg>
                    <use href="#icon-x" />
                </svg><span>{{ session('error') }}</span></div>
        @endif
        @if ($errors->any())
            <div class="user-alert is-error" role="alert"><svg>
                    <use href="#icon-x" />
                </svg><span>Periksa kembali isian formulir. Data belum disimpan.</span></div>
        @endif
        <section class="user-metrics" aria-label="Ringkasan data">
            <article class="user-metric-card"><span class="user-metric-icon blue"><svg>
                        <use href="#{{ $page['icon'] }}" />
                    </svg></span>
                <div><small>TOTAL {{ strtoupper($page['title']) }}</small><strong>{{ number_format($records->count()) }}
                        Data</strong><span>Master terdaftar</span></div>
            </article>
            <article class="user-metric-card"><span class="user-metric-icon green"><svg>
                        <use href="#icon-check" />
                    </svg></span>
                <div><small>REFERENSI TERHUBUNG</small><strong>{{ number_format($records->count()) }}</strong><span>Data
                        {{ strtolower($page['title']) }}</span></div>
            </article>
            <article class="user-metric-card"><span class="user-metric-icon violet"><svg>
                        <use href="#icon-shield" />
                    </svg></span>
                <div><small>FIELD INPUT</small><strong>{{ count($page['fields']) }}</strong><span>Kolom konfigurasi</span>
                </div>
            </article>
            <article class="user-metric-card"><span class="user-metric-icon amber"><svg>
                        <use href="#icon-clock" />
                    </svg></span>
                <div><small>PEMBARUAN</small><strong>{{ now()->format('d M') }}</strong><span>Daftar master saat ini</span>
                </div>
            </article>
        </section>
        <section class="user-table-panel">
            <div class="user-table-header">
                <div><span class="user-table-kicker">DATA MASTER RKBU</span>
                    <h2>Daftar {{ $page['title'] }}</h2>
                    <p>Gunakan pencarian untuk menemukan data dan kelola melalui aksi pada baris.</p>
                </div>
            </div>
            <div class="user-filter-bar setting-input-filter"><label
                    class="user-filter-field user-filter-search"><span>Pencarian Real-Time</span><span
                        class="user-search"><svg>
                            <use href="#icon-search" />
                        </svg><input id="userTableSearch" type="search" maxlength="100"
                            placeholder="Cari {{ strtolower($page['title']) }}..." aria-label="Cari data"></span></label>
            </div>
            <div class="user-table-scroll">
                <table class="user-table">
                    <thead>
                        <tr>
                            <th class="user-number-heading">NO</th>
                            @foreach ($page['columns'] as $column)
                                <th>{{ $column['label'] }}</th>
                            @endforeach
                            <th class="user-actions-heading">
                                AKSI</th>
                        </tr>
                    </thead>
                    <tbody id="userTableBody">
                        @forelse($records as $record)
                            @php
                                $id = $record->getRouteKey();
                                $payload = ['id' => $id, 'detail' => []];
                                foreach ($page['fields'] as $field) {
                                    $payload[$field['name']] = $record->getAttribute($field['name']);
                                    $detailValue = $record->getAttribute($field['name']);
                                    if ($field['type'] === 'select') {
                                        $option = ($optionSets[$field['options']] ?? collect())->firstWhere(
                                            $field['value'],
                                            $detailValue,
                                        );
                                        $detailValue = $option ? data_get($option, $field['text']) : null;
                                    }
                                    $payload['detail'][$field['label']] = $detailValue;
                                }
                                foreach ($page['columns'] as $column) {
                                    $payload['detail'][$column['label']] = data_get($record, $column['key']);
                                }
                            @endphp
                            <tr data-search-row>
                                <td class="user-row-number">{{ $loop->iteration }}</td>
                                @foreach ($page['columns'] as $colIndex => $column)
                                    @php
                                        $isCodeCol = $column['label'] === 'KODE';
                                        $isPrimaryCol = $colIndex === 1 || (count($page['columns']) === 1 && $colIndex === 0);
                                    @endphp
                                    <td data-label="{{ $column['label'] }}" @if($isCodeCol) data-is-code="1" @endif @if($isPrimaryCol) data-is-primary="1" @endif>{{ data_get($record, $column['key']) ?? '—' }}</td>
                                @endforeach
                                <td class="user-row-actions">
                                    <button class="row-icon-button detail-record" type="button" title="Lihat detail"
                                        aria-label="Lihat detail"
                                        data-record="{{ json_encode($payload, JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_TAG | JSON_HEX_AMP) }}"><svg>
                                            <use href="#icon-eye" />
                                        </svg></button><button class="row-icon-button edit-record" type="button"
                                        title="Edit data" aria-label="Edit data"
                                        data-edit-url="{{ route($page['route'] . '.update', $id) }}"
                                        data-record="{{ json_encode($payload, JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_TAG | JSON_HEX_AMP) }}"><svg>
                                            <use href="#icon-edit" />
                                        </svg></button>
                                    <form method="post" action="{{ route($page['route'] . '.destroy', $id) }}"
                                        data-delete-form data-action-label="hapus data">@csrf @method('DELETE')<button
                                            class="row-icon-button is-danger" type="submit" title="Hapus data"
                                            aria-label="Hapus data"><svg>
                                                <use href="#icon-trash" />
                                            </svg></button></form>
                                </td>
                            </tr>
                        @empty<tr>
                                <td colspan="{{ count($page['columns']) + 2 }}">
                                    <div class="user-empty-state"><strong>Belum ada data</strong><span>Tambahkan data
                                            pertama untuk mulai mengelola {{ strtolower($page['title']) }}.</span></div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
                <div class="user-no-results" id="userNoResults" hidden>Tidak ada data yang sesuai pencarian.</div>
            </div>
            <div class="user-table-footer"><span>Menampilkan <strong
                        id="rangeStart">{{ $records->count() ? 1 : 0 }}</strong>–<strong
                        id="rangeEnd">{{ min(10, $records->count()) }}</strong> dari <strong
                        id="visibleRows">{{ $records->count() }}</strong> data</span>
                <div class="user-pagination-controls"><label>Baris per halaman <select id="pageSize">
                            <option value="10" selected>10</option>
                            <option value="25">25</option>
                            <option value="50">50</option>
                            <option value="all">Semua</option>
                        </select></label>
                    <nav class="user-pagination" aria-label="Navigasi halaman"><button type="button"
                            id="previousPage">Prev</button>
                        <div id="pageNumbers"></div><button type="button" id="nextPage">Next</button>
                    </nav>
                </div>
            </div>
        </section>
    </main>

    <div class="user-modal-backdrop" id="recordModal" hidden>
        <section class="user-modal user-modal-large {{ $isModernRkbuModal ? 'rkbu-create-modal rkbu-create-modal--' . $config : '' }}" role="dialog" aria-modal="true"
            aria-labelledby="recordModalTitle">
            <div class="user-modal-header"><span class="modal-heading-icon"><svg>
                        <use href="#{{ $page['icon'] }}" />
                    </svg></span>
                <div class="modal-heading-copy"><span class="modal-eyebrow">SI-PENGUIN · SETTING RKBU</span>
                    <h2 id="recordModalTitle">Tambah {{ $page['title'] }}</h2>
                    <p id="recordModalDescription">{{ $isModernRkbuModal ? 'Lengkapi informasi ' . strtolower($page['title']) . ' pada master RKBU.' : 'Lengkapi informasi master data.' }}</p>
                </div><button type="button" class="user-modal-close" data-close-modal aria-label="Tutup modal"><svg>
                        <use href="#icon-close" />
                    </svg></button>
            </div>
            <form id="recordForm" method="post" action="{{ $storeUrl }}" data-store-url="{{ $storeUrl }}"
                data-update-url-template="{{ $updateUrlTemplate }}" data-validation-id="{{ old('_record_id') }}"
                data-has-errors="{{ $errors->any() ? '1' : '0' }}" data-page-type="{{ $config }}"
                data-add-label="Tambah {{ $page['title'] }}" data-record-label="{{ $recordLabel }}" novalidate>
                @csrf<input type="hidden" name="_record_id" id="recordId" value="{{ old('_record_id') }}"><input
                    type="hidden" name="_method" id="recordMethod" value="">
                @php($formFields = collect($page['fields'])->keyBy('name'))
                <div class="user-modal-body setting-input-form-body {{ $isModernRkbuModal ? 'rkbu-modal-body' : '' }}">
                    <div class="{{ $isModernRkbuModal ? 'rkbu-modal-fields rkbu-modal-fields--' . $config : 'setting-form-grid' }}">
                        @if ($config === 'rkbu_sub_kegiatans')
                            <div class="rkbu-modal-row">
                                @include('master_backend.setting_rkbu.partials.form-field', ['field' => $formFields['id_kegiatan']])
                            </div>
                            <div class="rkbu-modal-row rkbu-modal-row--two">
                                @include('master_backend.setting_rkbu.partials.form-field', ['field' => $formFields['kode_sub_kegiatan']])
                                @include('master_backend.setting_rkbu.partials.form-field', ['field' => $formFields['id_sumber_dana']])
                            </div>
                            <div class="rkbu-modal-row">
                                @include('master_backend.setting_rkbu.partials.form-field', ['field' => $formFields['nama_sub_kegiatan']])
                            </div>
                            <div class="rkbu-modal-row rkbu-modal-row--two">
                                @include('master_backend.setting_rkbu.partials.form-field', ['field' => $formFields['tujuan_sub_kegiatan']])
                                @include('master_backend.setting_rkbu.partials.form-field', ['field' => $formFields['indikator_sub_kegiatan']])
                            </div>
                        @elseif ($config === 'rkbu_aktivitas')
                            <div class="rkbu-modal-row">
                                @include('master_backend.setting_rkbu.partials.form-field', ['field' => $formFields['id_program']])
                            </div>
                            <div class="rkbu-modal-row">
                                @include('master_backend.setting_rkbu.partials.form-field', ['field' => $formFields['id_sub_kegiatan']])
                            </div>
                            <div class="rkbu-modal-row rkbu-modal-row--activity">
                                @include('master_backend.setting_rkbu.partials.form-field', ['field' => $formFields['kode_aktivitas']])
                                @include('master_backend.setting_rkbu.partials.form-field', ['field' => $formFields['nama_aktivitas']])
                            </div>
                        @elseif ($config === 'rkbu_sub_kategori_rkbus')
                            <div class="rkbu-modal-row rkbu-modal-row--two">
                                @include('master_backend.setting_rkbu.partials.form-field', ['field' => $formFields['id_kategori_rkbu']])
                                @include('master_backend.setting_rkbu.partials.form-field', ['field' => $formFields['id_sub_kategori_rekening']])
                            </div>
                            <div class="rkbu-modal-row rkbu-modal-row--two">
                                @include('master_backend.setting_rkbu.partials.form-field', ['field' => $formFields['kode_sub_kategori_rkbu']])
                                @include('master_backend.setting_rkbu.partials.form-field', ['field' => $formFields['status']])
                            </div>
                            <div class="rkbu-modal-row">
                                @include('master_backend.setting_rkbu.partials.form-field', ['field' => $formFields['nama_sub_kategori_rkbu']])
                            </div>
                        @elseif ($config === 'rkbu_rekening_belanjas')
                            <div class="rkbu-modal-row">
                                @include('master_backend.setting_rkbu.partials.form-field', ['field' => $formFields['id_aktivitas']])
                            </div>
                            <div class="rkbu-modal-row">
                                @include('master_backend.setting_rkbu.partials.form-field', ['field' => $formFields['kode_rekening_belanja']])
                            </div>
                            <div class="rkbu-modal-row">
                                @include('master_backend.setting_rkbu.partials.form-field', ['field' => $formFields['nama_rekening_belanja']])
                            </div>
                        @elseif (in_array($config, ['rkbu_jenis_belanjas', 'rkbu_programs', 'rkbu_kategori_rekenings'], true))
                            <div class="rkbu-modal-row rkbu-modal-row--activity">
                                @foreach ($page['fields'] as $field)
                                    @include('master_backend.setting_rkbu.partials.form-field', ['field' => $field])
                                @endforeach
                            </div>
                        @elseif ($config === 'rkbu_jenis_kategori_rkbus')
                            <div class="rkbu-modal-row">
                                @include('master_backend.setting_rkbu.partials.form-field', ['field' => $formFields['id_jenis_belanja']])
                            </div>
                            <div class="rkbu-modal-row rkbu-modal-row--activity">
                                @include('master_backend.setting_rkbu.partials.form-field', ['field' => $formFields['kode_jenis_kategori_rkbu']])
                                @include('master_backend.setting_rkbu.partials.form-field', ['field' => $formFields['nama_jenis_kategori_rkbu']])
                            </div>
                        @elseif ($config === 'rkbu_kegiatans')
                            <div class="rkbu-modal-row">
                                @include('master_backend.setting_rkbu.partials.form-field', ['field' => $formFields['id_program']])
                            </div>
                            <div class="rkbu-modal-row rkbu-modal-row--activity">
                                @include('master_backend.setting_rkbu.partials.form-field', ['field' => $formFields['kode_kegiatan']])
                                @include('master_backend.setting_rkbu.partials.form-field', ['field' => $formFields['nama_kegiatan']])
                            </div>
                        @elseif ($config === 'rkbu_obyek_belanjas')
                            <div class="rkbu-modal-row">
                                @include('master_backend.setting_rkbu.partials.form-field', ['field' => $formFields['id_jenis_kategori_rkbu']])
                            </div>
                            <div class="rkbu-modal-row rkbu-modal-row--activity">
                                @include('master_backend.setting_rkbu.partials.form-field', ['field' => $formFields['kode_obyek_belanja']])
                                @include('master_backend.setting_rkbu.partials.form-field', ['field' => $formFields['nama_obyek_belanja']])
                            </div>
                        @elseif ($config === 'rkbu_kategori_rkbus')
                            <div class="rkbu-modal-row rkbu-modal-row--two">
                                @include('master_backend.setting_rkbu.partials.form-field', ['field' => $formFields['id_jenis_kategori_rkbu']])
                                @include('master_backend.setting_rkbu.partials.form-field', ['field' => $formFields['id_obyek_belanja']])
                            </div>
                            <div class="rkbu-modal-row rkbu-modal-row--activity">
                                @include('master_backend.setting_rkbu.partials.form-field', ['field' => $formFields['kode_kategori_rkbu']])
                                @include('master_backend.setting_rkbu.partials.form-field', ['field' => $formFields['nama_kategori_rkbu']])
                            </div>
                        @elseif ($config === 'rkbu_sub_kategori_rekenings')
                            <div class="rkbu-modal-row">
                                @include('master_backend.setting_rkbu.partials.form-field', ['field' => $formFields['id_kategori_rekening']])
                            </div>
                            <div class="rkbu-modal-row rkbu-modal-row--activity">
                                @include('master_backend.setting_rkbu.partials.form-field', ['field' => $formFields['kode_sub_kategori_rekening']])
                                @include('master_backend.setting_rkbu.partials.form-field', ['field' => $formFields['nama_sub_kategori_rekening']])
                            </div>
                        @elseif ($config === 'rkbu_sumber_danas')
                            <div class="rkbu-modal-row">
                                @include('master_backend.setting_rkbu.partials.form-field', ['field' => $formFields['nama_sumber_dana']])
                            </div>
                        @else
                            @foreach ($page['fields'] as $field)
                                @include('master_backend.setting_rkbu.partials.form-field', ['field' => $field])
                            @endforeach
                        @endif
                    </div>
                </div>
                @if ($isModernRkbuModal)
                    <footer class="user-modal-footer rkbu-modal-footer"><span><em>*</em> Wajib diisi</span><div><button type="button" class="user-cancel-button"
                        data-close-modal>Batal</button><button type="submit" class="user-save-button"><svg>
                            <use href="#icon-check" />
                        </svg><span id="recordSubmitText">Simpan data</span></button></div></footer>
                @else
                    <footer class="user-modal-footer"><button type="button" class="user-cancel-button"
                        data-close-modal>Batal</button><button type="submit" class="user-save-button"><svg>
                            <use href="#icon-check" />
                        </svg><span id="recordSubmitText">Simpan data</span></button></footer>
                @endif
            </form>
        </section>
    </div>
    <div class="user-drawer-backdrop" id="recordDrawer" hidden>
        <aside class="user-detail-drawer" role="dialog" aria-modal="true" aria-labelledby="recordDrawerTitle">
            <header class="user-drawer-header">
                <div class="user-drawer-title-icon"><svg>
                        <use href="#{{ $page['icon'] }}" />
                    </svg></div>
                <div class="user-drawer-heading"><span class="user-table-kicker">RINGKASAN MASTER RKBU</span>
                    <h2 id="recordDrawerTitle">Detail {{ $page['title'] }}</h2>
                    <p id="recordDrawerSubtitle">Data konfigurasi RKBU</p>
                </div><button type="button" class="user-modal-close" data-close-drawer aria-label="Tutup detail"><svg>
                        <use href="#icon-close" />
                    </svg></button>
            </header>
            <div class="user-drawer-body" id="recordDrawerBody"></div>
            <footer class="user-drawer-footer"><button type="button" class="user-cancel-button"
                    data-close-drawer>Tutup</button><button type="button" class="user-save-button"
                    id="drawerEditButton"><svg>
                        <use href="#icon-edit" />
                    </svg>Edit data</button></footer>
        </aside>
    </div>
    <div class="ui-confirm-backdrop" id="uiConfirm" hidden>
        <section class="ui-confirm-dialog" role="alertdialog" aria-modal="true" aria-labelledby="uiConfirmTitle"
            aria-describedby="uiConfirmMessage"><span class="ui-confirm-icon"><svg>
                    <use href="#icon-shield" />
                </svg></span>
            <h2 id="uiConfirmTitle">Konfirmasi tindakan</h2>
            <p id="uiConfirmMessage">Pastikan data yang dimasukkan sudah benar.</p>
            <div class="ui-confirm-actions"><button type="button" class="ui-confirm-cancel"
                    id="uiConfirmCancel">Batal</button><button type="button" class="ui-confirm-accept"
                    id="uiConfirmAccept">Ya, lanjutkan</button></div>
        </section>
    </div>
@endsection
@push('styles')
    @if (is_file(public_path('css/user-admin.css')))
        <link rel="stylesheet" href="{{ asset('css/user-admin.css') }}">
    @else
        <style>{!! file_get_contents(resource_path('css/user-admin.css')) !!}</style>
    @endif
    @if (is_file(public_path('css/rkbu-create-modal.css')))
        <link rel="stylesheet" href="{{ asset('css/rkbu-create-modal.css') }}?v={{ filemtime(public_path('css/rkbu-create-modal.css')) }}">
    @endif
    <link rel="stylesheet" href="{{ asset('css/setting-rkbu-responsive.css') }}{{ is_file(public_path('css/setting-rkbu-responsive.css')) ? '?v=' . filemtime(public_path('css/setting-rkbu-responsive.css')) : '' }}">
@endpush
@push('scripts')
    @if (is_file(public_path('js/user-admin.js')))
        <script src="{{ asset('js/user-admin.js') }}" defer></script>
    @else
        <script>{!! file_get_contents(resource_path('js/user-admin.js')) !!}</script>
    @endif
@endpush
