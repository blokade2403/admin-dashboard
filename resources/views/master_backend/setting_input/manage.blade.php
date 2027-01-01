@extends('layouts.admin')
@php
    $pages = [
        'tahun_anggarans' => [
            'title' => 'Tahun Anggaran',
            'route' => 'tahun_anggarans',
            'add' => 'Tambah Tahun Anggaran',
            'icon' => 'icon-calendar',
            'description' => 'Kelola tahun anggaran dan fase perencanaan yang sedang berlaku.',
        ],
        'tanggal_perencanaans' => [
            'title' => 'Tahun Pengesahan',
            'route' => 'tanggal_perencanaans',
            'add' => 'Tambah Tahun Pengesahan',
            'icon' => 'icon-clipboard-check',
            'description' => 'Atur tanggal pengesahan, nomor DPA, kota, dan fase perencanaan.',
        ],
        'pagu_anggaran' => [
            'title' => 'Pagu Anggaran',
            'route' => 'pagu_anggaran',
            'add' => 'Tambah Pagu Anggaran',
            'icon' => 'icon-file-spreadsheet',
            'description' => 'Kelola alokasi pagu per rekening dan sumber dana.',
        ],
        'pagu_subkategori' => [
            'title' => 'Pagu Sub Kategori RKBU',
            'route' => 'pagu_subkategori',
            'add' => 'Tambah Pagu Sub Kategori',
            'icon' => 'icon-chart',
            'description' => 'Atur batas anggaran sub kategori menurut tahun dan sumber dana.',
        ],
        'komponens' => [
            'title' => 'Komponen',
            'route' => 'komponens',
            'add' => 'Tambah Komponen',
            'icon' => 'icon-package',
            'description' => 'Kelola katalog komponen barang dan spesifikasinya.',
        ],
        'uraian_satus' => [
            'title' => 'Uraian 1',
            'route' => 'uraian_satus',
            'add' => 'Tambah Uraian 1',
            'icon' => 'icon-list-check',
            'description' => 'Kelola master uraian tingkat pertama pada dokumen perencanaan.',
        ],
        'uraian_duas' => [
            'title' => 'Uraian 2',
            'route' => 'uraian_duas',
            'add' => 'Tambah Uraian 2',
            'icon' => 'icon-list-check',
            'description' => 'Kelola master uraian tingkat kedua pada dokumen perencanaan.',
        ],
        'ppns' => [
            'title' => 'PPN',
            'route' => 'ppns',
            'add' => 'Tambah Pengaturan PPN',
            'icon' => 'icon-receipt',
            'description' => 'Atur persentase dan status penerapan PPN.',
        ],
    ];
    $page = $pages[$config];
    $storeUrl = route($page['route'] . '.store');
    $updateUrlTemplate = route($page['route'] . '.update', '__ID__');
    $hasDelete = true;
    $hasStatus = in_array($config, ['tahun_anggarans', 'tanggal_perencanaans', 'ppns'], true);
    $usesPaguModalDesign = in_array($config, ['pagu_anggaran', 'pagu_subkategori', 'tahun_anggarans', 'tanggal_perencanaans'], true);
    $isModernSettingInputModal = in_array($config, ['komponens', 'uraian_satus', 'uraian_duas', 'ppns'], true);
    $activeCount = $hasStatus
        ? $records->filter(fn($record) => ($record->status ?? null) === 'aktif')->count()
        : $records->count();
@endphp
@section('title', $page['title'])
@section('breadcrumb', 'Administrator / Konfigurasi / Setting User / ' . $page['title'])
@section('content')
    <div class="user-admin-page setting-input-admin-page" id="userAdminPage" data-page-type="{{ $config }}"
        data-add-label="{{ $page['add'] }}" data-record-label="{{ strtolower($page['title']) }}"
        data-server-year-filter="{{ in_array($config, ['pagu_anggaran', 'pagu_subkategori'], true) ? '1' : '0' }}">
        <header class="user-admin-heading">
            <div class="user-heading-main"><span class="user-heading-icon"><svg>
                        <use href="#{{ $page['icon'] }}" />
                    </svg></span>
                <div>
                    <div class="user-heading-title">
                        <h1>{{ $page['title'] }}</h1><span class="user-heading-tag">SETTING USER</span>
                    </div>
                    <p>{{ $page['description'] }}</p>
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
                    </svg>{{ $page['add'] }}</button>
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
            @if ($config === 'pagu_subkategori')
                <article class="user-metric-card"><span class="user-metric-icon blue"><svg><use href="#icon-landmark" /></svg></span>
                    <div><small>PAGU ANGGARAN</small><strong>Rp {{ number_format((float) ($summary['pagu_anggaran'] ?? 0), 0, ',', '.') }}</strong><span>Total pagu sumber dana tahun ini</span></div>
                </article>
                <article class="user-metric-card"><span class="user-metric-icon violet"><svg><use href="#icon-package" /></svg></span>
                    <div><small>PAGU SUDAH DIINPUT</small><strong>Rp {{ number_format((float) ($summary['pagu_subkategori'] ?? 0), 0, ',', '.') }}</strong><span>Total alokasi pagu subkategori</span></div>
                </article>
                <article class="user-metric-card"><span class="user-metric-icon green"><svg><use href="#icon-check" /></svg></span>
                    <div><small>SISA PAGU</small><strong>Rp {{ number_format(max(0, (float) ($summary['selisih'] ?? 0)), 0, ',', '.') }}</strong><span>Pagu anggaran dikurangi pagu diinput</span></div>
                </article>
                <article class="user-metric-card"><span class="user-metric-icon amber"><svg><use href="#icon-clock" /></svg></span>
                    <div><small>TOTAL NILAI RKBU DRAFT</small><strong>Rp {{ number_format((float) ($summary['pagu_draft'] ?? 0), 0, ',', '.') }}</strong><span>Nilai RKBU berstatus draft</span></div>
                </article>
            @else
            <article class="user-metric-card"><span class="user-metric-icon blue"><svg>
                        <use href="#{{ $page['icon'] }}" />
                    </svg></span>
                <div><small>TOTAL DATA MASTER</small><strong>{{ number_format($records->count()) }}
                        Data</strong><span>{{ $page['title'] }} terdaftar</span></div>
            </article>
            <article class="user-metric-card"><span class="user-metric-icon green"><svg>
                        <use href="#icon-check" />
                    </svg></span>
                <div>
                    <small>{{ $hasStatus ? 'STATUS AKTIF' : 'DATA TERSEDIA' }}</small><strong>{{ number_format($activeCount) }}</strong><span>{{ $hasStatus ? 'Data berstatus aktif' : 'Data siap digunakan' }}</span>
                </div>
            </article>
            <article class="user-metric-card"><span class="user-metric-icon violet"><svg>
                        <use href="#icon-shield" />
                    </svg></span>
                <div>
                    <small>{{ $config === 'komponens' ? 'KATALOG BARANG' : 'TERHUBUNG' }}</small><strong>{{ number_format($config === 'komponens' ? $records->count() : ($config === 'tahun_anggarans' ? $records->whereNotNull('fase_id')->count() : $records->count())) }}</strong><span>{{ $config === 'komponens' ? 'Komponen tersedia' : 'Konfigurasi sistem' }}</span>
                </div>
            </article>
            <article class="user-metric-card"><span class="user-metric-icon amber"><svg>
                        <use href="#icon-clock" />
                    </svg></span>
                <div><small>PEMBARUAN</small><strong>{{ now()->format('d M') }}</strong><span>Daftar master saat ini</span>
                </div>
            </article>
            @endif
        </section>

        @if ($config === 'pagu_subkategori')
            <section class="pagu-source-summary" aria-labelledby="paguSourceSummaryTitle">
                <div class="pagu-summary-heading">
                    <h2 id="paguSourceSummaryTitle">Ringkasan per Sumber Dana</h2>
                    <div class="pagu-summary-actions">
                        <a class="pagu-pdf-btn is-blud"
                           href="{{ route('pagu_subkategori.print_pdf', ['source' => 'BLUD', 'tahun_anggaran_id' => $yearId], false) }}"
                           target="_blank" rel="noopener">
                            <svg viewBox="0 0 24 24" aria-hidden="true">
                                <path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/>
                                <path d="M6 9V3a1 1 0 0 1 1-1h10a1 1 0 0 1 1 1v6"/>
                                <rect x="6" y="14" width="12" height="8" rx="1"/>
                            </svg>
                            <span>Print PDF BLUD</span>
                        </a>
                        <a class="pagu-pdf-btn is-non-blud"
                           href="{{ route('pagu_subkategori.print_pdf', ['source' => 'Non BLUD', 'tahun_anggaran_id' => $yearId], false) }}"
                           target="_blank" rel="noopener">
                            <svg viewBox="0 0 24 24" aria-hidden="true">
                                <path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/>
                                <path d="M6 9V3a1 1 0 0 1 1-1h10a1 1 0 0 1 1 1v6"/>
                                <rect x="6" y="14" width="12" height="8" rx="1"/>
                            </svg>
                            <span>Print PDF Non BLUD</span>
                        </a>
                    </div>
                </div>
                <div class="user-table-scroll">
                    <table class="user-table pagu-source-summary-table">
                        <thead><tr>
                            <th>Sumber Dana</th><th class="text-right">Pagu Anggaran</th>
                            <th class="text-right">Pagu Subkategori Terinput</th><th class="text-right">Nilai RKBU Approved</th><th class="text-right">Sisa Pagu Setelah Approved</th>
                            <th class="text-right">Jumlah Subkategori Terisi</th>
                        </tr></thead>
                        <tbody>
                            @foreach (['BLUD', 'Non BLUD'] as $source)
                                @php
                                    $sourceSummary = $summaryBySource[$source];
                                @endphp
                                <tr>
                                    <td><span class="pagu-source-badge {{ $source === 'BLUD' ? 'is-blud' : 'is-non-blud' }}">{{ $source }}</span></td>
                                    <td class="text-right">Rp {{ number_format($sourceSummary['pagu_anggaran'], 0, ',', '.') }}</td>
                                    <td class="text-right">Rp {{ number_format($sourceSummary['pagu_subkategori'], 0, ',', '.') }}</td>
                                    <td class="text-right">Rp {{ number_format($sourceSummary['nilai_rkbu_approved'], 0, ',', '.') }}</td>
                                    <td class="text-right"><strong class="pagu-balance-value">Rp {{ number_format($sourceSummary['selisih_setelah_approved'], 0, ',', '.') }}</strong></td>
                                    <td class="text-right">{{ number_format($sourceSummary['jumlah_input'], 0, ',', '.') }}</td>
                                </tr>
                            @endforeach
                            <tr class="pagu-summary-total">
                                <td>Total</td>
                                <td class="text-right">Rp {{ number_format($summary['pagu_anggaran'], 0, ',', '.') }}</td>
                                <td class="text-right">Rp {{ number_format($summary['pagu_subkategori'], 0, ',', '.') }}</td>
                                <td class="text-right">Rp {{ number_format($summary['nilai_rkbu_approved'], 0, ',', '.') }}</td>
                                <td class="text-right"><strong class="pagu-balance-value">Rp {{ number_format($summary['selisih_setelah_approved'], 0, ',', '.') }}</strong></td>
                                <td class="text-right">{{ number_format($summary['jumlah_input'], 0, ',', '.') }}</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </section>
        @endif

        <section class="user-table-panel">
            <div class="user-table-header">
                <div><span class="user-table-kicker">DATA MASTER</span>
                    <h2>Daftar {{ $page['title'] }}</h2>
                    <p>Gunakan pencarian untuk menemukan data, lalu pilih aksi pada baris.</p>
                </div>
            </div>
            @if ($config === 'pagu_subkategori')
                <div class="pagu-source-tabs" role="tablist" aria-label="Filter sumber dana">
                    @foreach (['BLUD', 'Non BLUD'] as $source)
                        <button type="button" class="pagu-source-tab {{ $loop->first ? 'is-active' : '' }}" role="tab"
                            id="pagu-tab-{{ $loop->index }}" aria-selected="{{ $loop->first ? 'true' : 'false' }}"
                            data-pagu-source-tab="{{ $source }}">
                            {{ $source }} <span>{{ number_format($summaryBySource[$source]['jumlah_input']) }}</span>
                        </button>
                    @endforeach
                </div>
            @endif
            <div class="user-filter-bar setting-input-filter">
                <label class="user-filter-field user-filter-search"><span>Pencarian Real-Time</span><span
                        class="user-search"><svg>
                            <use href="#icon-search" />
                        </svg><input id="userTableSearch" type="search" maxlength="100"
                            placeholder="Cari {{ strtolower($page['title']) }}..." aria-label="Cari data"></span></label>
                @if (in_array($config, ['tahun_anggarans', 'tanggal_perencanaans', 'pagu_anggaran', 'pagu_subkategori'], true))
                    <label class="user-filter-field"><span>Tahun Anggaran</span><select id="userYearFilter">
                            <option value="">Semua Tahun</option>
                            @foreach ($tahunAnggarans ?? ($years ?? collect()) as $year)
                                <option value="{{ $year->id }}" @selected((string) ($tahunAnggaranId ?? ($yearId ?? '')) === (string) $year->id)>
                                    {{ $year->nama_tahun_anggaran }}</option>
                            @endforeach
                        </select>
                    </label>
                @endif
                @if ($config === 'ppns')
                    <label class="user-filter-field"><span>Status</span><select id="userStatusFilter">
                            <option value="">Semua Status</option>
                            <option value="aktif">Aktif</option>
                            <option value="tidak aktif">Tidak Aktif</option>
                        </select></label>
                @endif
            </div>
            <div class="user-table-scroll">
                <table class="user-table">
                    <thead>
                        <tr>
                            <th class="user-number-heading">NO</th>
                            @if ($config === 'tahun_anggarans')
                                <th>TAHUN ANGGARAN</th>
                                <th>FASE</th>
                                <th>STATUS</th>
                            @elseif($config === 'tanggal_perencanaans')
                                <th>TAHUN ANGGARAN</th>
                                <th>TANGGAL PENGESAHAN</th>
                                <th>DPA &amp; KOTA</th>
                                <th>STATUS</th>
                            @elseif($config === 'pagu_anggaran')
                                <th>TAHUN ANGGARAN</th>
                                <th>REKENING BELANJA</th>
                                <th>SUMBER DANA</th>
                                <th class="text-right">PAGU</th>
                                <th class="text-right">PAGU SUB KATEGORI RKBU</th>
                                <th class="text-right">NILAI RKBU APPROVED</th>
                                <th class="text-right">SISA PAGU SETELAH APPROVED</th>
                            @elseif($config === 'pagu_subkategori')
                                <th>TAHUN ANGGARAN</th>
                                <th>SUB KATEGORI</th>
                                <th>SUMBER DANA</th>
                                <th class="text-right">PAGU</th>
                                <th class="text-right">NILAI RKBU DRAFT</th>
                                <th class="text-right">NILAI RKBU APPROVED</th>
                                <th class="text-right">SELISIH SETELAH APPROVED</th>
                            @elseif($config === 'komponens')
                                <th>KODE</th>
                                <th>NAMA KOMPONEN</th>
                                <th>KATEGORI</th>
                                <th>SATUAN</th>
                                <th class="text-right">HARGA</th>
                            @elseif($config === 'uraian_satus')
                                <th>NAMA URAIAN 1</th>
                                <th>DIBUAT</th>
                            @elseif($config === 'uraian_duas')
                                <th>NAMA URAIAN 2</th>
                                <th>DIBUAT</th>
                            @else<th>PERSENTASE PPN</th>
                                <th>STATUS</th>
                                <th>DIPERBARUI</th>
                            @endif
                            <th class="user-actions-heading">
                                AKSI</th>
                        </tr>
                    </thead>
                    <tbody id="userTableBody">
                        @forelse($records as $record)
                            @php
                                $id = $record->getRouteKey();
                                $payload = match ($config) {
                                    'tahun_anggarans' => [
                                        'id' => $id,
                                        'nama_tahun_anggaran' => $record->nama_tahun_anggaran,
                                        'fase_id' => $record->fase_id,
                                        'status' => $record->status,
                                        'detail' => [
                                            'Tahun Anggaran' => $record->nama_tahun_anggaran,
                                            'Fase' => $record->fase->nama_fase ?? '—',
                                            'Status' => ucfirst($record->status ?? 'Belum diatur'),
                                        ],
                                    ],
                                    'tanggal_perencanaans' => [
                                        'id' => $id,
                                        'id_tahun_anggaran' => $record->id_tahun_anggaran,
                                        'fase_id' => $record->fase_id,
                                        'tanggal' => optional($record->tanggal)->format('Y-m-d'),
                                        'no_dpa' => $record->no_dpa,
                                        'kota' => $record->kota,
                                        'status' => $record->status,
                                        'detail' => [
                                            'Tahun Anggaran' => $record->tahunAnggaran->nama_tahun_anggaran ?? '—',
                                            'Fase' => $record->fase->nama_fase ?? '—',
                                            'Tanggal' => optional($record->tanggal)->format('d M Y'),
                                            'Nomor DPA' => $record->no_dpa ?: '—',
                                            'Kota' => $record->kota ?: '—',
                                            'Status' => ucfirst($record->status),
                                        ],
                                    ],
                                    'pagu_anggaran' => [
                                        'id' => $id,
                                        'tahun_anggaran_id' => $record->tahun_anggaran_id,
                                        'id_kode_rekening_belanja' => $record->id_kode_rekening_belanja,
                                        'jenis_sumber_dana' => $record->jenis_sumber_dana,
                                        'jumlah_pagu' => $record->jumlah_pagu,
                                        'pagu_subkategori' => $record->pagu_subkategori,
                                        'rkbu_terpakai' => $record->rkbu_terpakai,
                                        'rkbu_approved' => $record->rkbu_tervalidasi,
                                        'sisa_pagu_rkbu' => $record->sisa_pagu_rkbu,
                                        'detail' => [
                                            'Tahun Anggaran' => $record->tahunAnggaran->nama_tahun_anggaran ?? '—',
                                            'Rekening' =>
                                                ($record->rekeningBelanja->kode_rekening_belanja ?? '') .
                                                ' ' .
                                                ($record->rekeningBelanja->nama_rekening_belanja ?? '—'),
                                            'Sumber Dana' => $record->jenis_sumber_dana,
                                            'Pagu' => 'Rp ' . number_format((float) $record->jumlah_pagu, 0, ',', '.'),
                                            'Pagu Subkategori RKBU' => $record->pagu_subkategori === null ? 'Belum terpetakan' : 'Rp ' . number_format((float) $record->pagu_subkategori, 0, ',', '.'),
                                            'RKBU Approved' => 'Rp ' . number_format((float) $record->rkbu_tervalidasi, 0, ',', '.'),
                                            'Selisih Pagu' => 'Rp ' . number_format((float) $record->sisa_pagu_rkbu, 0, ',', '.'),
                                        ],
                                    ],
                                    'pagu_subkategori' => [
                                        'id' => $id,
                                        'tahun_anggaran_id' => $record->tahun_anggaran_id,
                                        'sub_kategori_rkbu_id' => $record->sub_kategori_rkbu_id,
                                        'jenis_sumber_dana' => $record->jenis_sumber_dana,
                                        'jumlah_pagu' => $record->jumlah_pagu,
                                        'detail' => [
                                            'Tahun Anggaran' => $tahunAnggaranNames[$record->tahun_anggaran_id] ?? $record->tahun_anggaran_id,
                                            'Sub Kategori' => $record->subKategoriRkbu->nama_sub_kategori_rkbu ?? '—',
                                            'Sumber Dana' => $record->jenis_sumber_dana,
                                            'Pagu Subkategori' => 'Rp ' . number_format((float) $record->jumlah_pagu, 0, ',', '.'),
                                            'Nilai RKBU Draft' => 'Rp ' . number_format((float) $record->nilai_rkbu_draft, 0, ',', '.'),
                                            'RKBU Approved' => 'Rp ' . number_format((float) $record->nilai_rkbu_approved, 0, ',', '.'),
                                            'Selisih Pagu Setelah Approved' => 'Rp ' . number_format((float) $record->sisa_pagu_approved, 0, ',', '.'),
                                        ],
                                    ],
                                    'komponens' => [
                                        'id' => $id,
                                        'id_jenis_kategori_rkbu' => $record->id_jenis_kategori_rkbu,
                                        'kode_barang' => $record->kode_barang,
                                        'kode_komponen' => $record->kode_komponen,
                                        'nama_barang' => $record->nama_barang,
                                        'satuan' => $record->satuan,
                                        'spek' => $record->spek,
                                        'harga_barang' => $record->harga_barang,
                                        'detail' => [
                                            'Kode Komponen' => $record->kode_komponen,
                                            'Kode Barang' => $record->kode_barang,
                                            'Nama Barang' => $record->nama_barang,
                                            'Kategori' => $record->jenis_kategori_rkbu->nama_jenis_kategori_rkbu ?? '—',
                                            'Satuan' => $record->satuan,
                                            'Spesifikasi' => $record->spek,
                                            'Harga' =>
                                                'Rp ' . number_format((float) $record->harga_barang, 0, ',', '.'),
                                        ],
                                    ],
                                    'uraian_satus' => [
                                        'id' => $id,
                                        'nama_uraian_1' => $record->nama_uraian_1,
                                        'detail' => [
                                            'Uraian 1' => $record->nama_uraian_1,
                                            'Dibuat' => optional($record->created_at)->format('d M Y'),
                                        ],
                                    ],
                                    'uraian_duas' => [
                                        'id' => $id,
                                        'nama_uraian_2' => $record->nama_uraian_2,
                                        'detail' => [
                                            'Uraian 2' => $record->nama_uraian_2,
                                            'Dibuat' => optional($record->created_at)->format('d M Y'),
                                        ],
                                    ],
                                    default => [
                                        'id' => $id,
                                        'ppn' => $record->ppn,
                                        'status' => $record->status,
                                        'detail' => [
                                            'Persentase PPN' => $record->ppn . '%',
                                            'Status' => ucfirst($record->status),
                                            'Diperbarui' => optional($record->updated_at)->format('d M Y H:i'),
                                        ],
                                    ],
                                };
                                $statusValue = (string) ($record->status ?? '');
                                $yearValue =
                                    (string) ($record->tahun_anggaran_id ??
                                        ($record->id_tahun_anggaran ?? ($record->id ?? '')));
                            @endphp
                            <tr data-search-row data-record-status="{{ $statusValue }}"
                                @if ($config === 'pagu_subkategori') data-funding-source="{{ $record->jenis_sumber_dana }}" @endif
                                data-year-id="{{ $yearValue }}">
                                <td class="user-row-number">{{ $loop->iteration }}</td>
                                @if ($config === 'tahun_anggarans')
                                    <td><strong>{{ $record->nama_tahun_anggaran }}</strong></td>
                                    <td>{{ $record->fase->nama_fase ?? '—' }}</td>
                                    <td><span
                                            class="record-status {{ $record->status === 'aktif' ? 'is-active' : 'is-inactive' }}">{{ ucfirst($record->status ?? 'Belum diatur') }}</span>
                                    </td>
                                @elseif($config === 'tanggal_perencanaans')
                                    <td><strong>{{ $record->tahunAnggaran->nama_tahun_anggaran ?? '—' }}</strong><small
                                            class="table-subtext">{{ $record->fase->nama_fase ?? '—' }}</small></td>
                                    <td>{{ optional($record->tanggal)->format('d M Y') }}</td>
                                    <td>{{ $record->no_dpa ?: '—' }}<small
                                            class="table-subtext">{{ $record->kota ?: 'Kota belum diisi' }}</small></td>
                                    <td><span
                                            class="record-status {{ $record->status === 'aktif' ? 'is-active' : 'is-inactive' }}">{{ ucfirst($record->status) }}</span>
                                    </td>
                                @elseif($config === 'pagu_anggaran')
                                    <td><strong>{{ $record->tahunAnggaran->nama_tahun_anggaran ?? '—' }}</strong></td>
                                    <td>{{ $record->rekeningBelanja->kode_rekening_belanja ?? '' }}<small
                                            class="table-subtext">{{ $record->rekeningBelanja->nama_rekening_belanja ?? 'Rekening tidak tersedia' }}</small>
                                    </td>
                                    <td><span class="role-scope-chip">{{ $record->jenis_sumber_dana }}</span></td>
                                    <td class="text-right"><strong>Rp
                                            {{ number_format((float) $record->jumlah_pagu, 0, ',', '.') }}</strong></td>
                                    <td class="text-right">
                                        @if ($record->pagu_subkategori === null)
                                            <span class="table-subtext">Belum terpetakan</span>
                                        @else
                                            <strong>Rp {{ number_format((float) $record->pagu_subkategori, 0, ',', '.') }}</strong>
                                        @endif
                                    </td>
                                    <td class="text-right">Rp {{ number_format((float) $record->rkbu_tervalidasi, 0, ',', '.') }}</td>
                                    <td class="text-right"><strong class="pagu-balance-value">Rp {{ number_format((float) $record->sisa_pagu_rkbu, 0, ',', '.') }}</strong></td>
                                @elseif($config === 'pagu_subkategori')
                                    <td><strong>{{ $tahunAnggaranNames[$record->tahun_anggaran_id] ?? $record->tahun_anggaran_id }}</strong>
                                    </td>
                                    <td>{{ $record->subKategoriRkbu->kode_sub_kategori_rkbu ?? '' }}<small
                                            class="table-subtext">{{ $record->subKategoriRkbu->nama_sub_kategori_rkbu ?? 'Sub kategori tidak tersedia' }}</small>
                                    </td>
                                    <td><span class="role-scope-chip">{{ $record->jenis_sumber_dana }}</span></td>
                                    <td class="text-right"><strong>Rp
                                            {{ number_format((float) $record->jumlah_pagu, 0, ',', '.') }}</strong></td>
                                    <td class="text-right">Rp {{ number_format((float) $record->nilai_rkbu_draft, 0, ',', '.') }}</td>
                                    <td class="text-right">Rp {{ number_format((float) $record->nilai_rkbu_approved, 0, ',', '.') }}</td>
                                    <td class="text-right"><strong class="pagu-balance-value">Rp {{ number_format((float) $record->sisa_pagu_approved, 0, ',', '.') }}</strong></td>
                                @elseif($config === 'komponens')
                                    <td><strong>{{ $record->kode_komponen }}</strong><small
                                            class="table-subtext">{{ $record->kode_barang }}</small></td>
                                    <td>{{ $record->nama_barang }}</td>
                                    <td>{{ $record->jenis_kategori_rkbu->nama_jenis_kategori_rkbu ?? '—' }}</td>
                                    <td>{{ $record->satuan }}</td>
                                    <td class="text-right">Rp
                                        {{ number_format((float) $record->harga_barang, 0, ',', '.') }}</td>
                                @elseif($config === 'uraian_satus')
                                    <td><strong>{{ $record->nama_uraian_1 }}</strong></td>
                                    <td>{{ optional($record->created_at)->format('d M Y') }}</td>
                                @elseif($config === 'uraian_duas')
                                    <td><strong>{{ $record->nama_uraian_2 }}</strong></td>
                                    <td>{{ optional($record->created_at)->format('d M Y') }}</td>
                                @else<td><strong>{{ $record->ppn }}%</strong></td>
                                    <td><span
                                            class="record-status {{ $record->status === 'aktif' ? 'is-active' : 'is-inactive' }}">{{ ucfirst($record->status) }}</span>
                                    </td>
                                    <td>{{ optional($record->updated_at)->format('d M Y') }}</td>
                                @endif
                                <td class="user-row-actions"><button class="row-icon-button detail-record" type="button"
                                        title="Lihat detail" aria-label="Lihat detail"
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
                                    @if (in_array($config, ['pagu_anggaran', 'pagu_subkategori'], true))
                                        <a class="row-icon-button history-action"
                                            href="{{ route($config === 'pagu_anggaran' ? 'pagu_anggaran.history' : 'pagu_subkategori.history', $record) }}"
                                            title="Lihat riwayat" aria-label="Lihat riwayat"><svg>
                                                <use href="#icon-clock" />
                                            </svg></a>
                                    @endif
                                </td>
                            </tr>
                        @empty<tr>
                                <td colspan="7">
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
    </div>

    <div class="user-modal-backdrop {{ $usesPaguModalDesign ? 'pagu-modal-backdrop' : '' }} {{ $isModernSettingInputModal ? 'setting-input-modern-backdrop' : '' }}" id="recordModal" hidden>
        <section class="user-modal user-modal-large {{ $usesPaguModalDesign ? 'pagu-config-modal' : '' }} {{ $isModernSettingInputModal ? 'setting-input-modern-modal setting-input-modern-modal--' . $config : '' }}" role="dialog" aria-modal="true"
            aria-labelledby="recordModalTitle">
            <div class="user-modal-header"><span class="modal-heading-icon"><svg>
                        <use href="#{{ $page['icon'] }}" />
                    </svg></span>
                <div class="modal-heading-copy"><span class="modal-eyebrow">SI-PENGUIN · {{ ($usesPaguModalDesign || $isModernSettingInputModal) ? 'SETTING INPUT' : 'SETTING USER' }}</span>
                    <h2 id="recordModalTitle">{{ $page['add'] }}</h2>
                    <p id="recordModalDescription">{{ $usesPaguModalDesign ? 'Isi data yang diperlukan, lalu simpan perubahan.' : 'Lengkapi informasi master data.' }}</p>
                </div><button type="button" class="user-modal-close" data-close-modal aria-label="Tutup modal"><svg>
                        <use href="#icon-close" />
                    </svg></button>
            </div>
            <form id="recordForm" method="post" action="{{ $storeUrl }}" data-store-url="{{ $storeUrl }}"
                data-update-url-template="{{ $updateUrlTemplate }}" data-validation-id="{{ old('_record_id') }}"
                data-has-errors="{{ $errors->any() ? '1' : '0' }}" data-page-type="{{ $config }}"
                data-add-label="{{ $page['add'] }}" data-record-label="{{ strtolower($page['title']) }}"
                data-edit-requires-reason="{{ $config === 'pagu_subkategori' ? '1' : '0' }}"
                class="{{ $usesPaguModalDesign ? 'pagu-modal-form' : '' }}" novalidate>@csrf<input
                    type="hidden" name="_record_id" id="recordId" value="{{ old('_record_id') }}"><input
                    type="hidden" name="_method" id="recordMethod" value="">
                <div class="user-modal-body setting-input-form-body {{ $usesPaguModalDesign ? 'pagu-modal-body' : '' }} {{ $isModernSettingInputModal ? 'setting-input-modern-body' : '' }}">
                    @if ($config === 'pagu_anggaran')
                        <section class="pagu-modal-section" aria-labelledby="paguAccountSection">
                            <header class="pagu-modal-section-heading"><span class="pagu-modal-section-icon"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M5 4h14v16H5zM8 8h8M8 12h8M8 16h4"/></svg></span><h3 id="paguAccountSection">Detail Rekening &amp; Sumber Dana</h3></header>
                            <div class="pagu-modal-grid">
                                <label class="pagu-modal-field"><span>Tahun Anggaran <em>*</em></span>
                                    <select id="paguYearSelect" name="tahun_anggaran_id" data-create-default="{{ $tahunAnggaranId ?? '' }}" aria-label="Tahun Anggaran" required>
                                        <option value="">Pilih tahun anggaran</option>
                                        @foreach ($tahunAnggarans as $year)
                                            <option value="{{ $year->id }}" data-pagu-blud-total="{{ $paguTotalsByScope->get($year->id . '::BLUD', 0) }}" data-pagu-non-blud-total="{{ $paguTotalsByScope->get($year->id . '::Non BLUD', 0) }}" @selected(old('tahun_anggaran_id', $tahunAnggaranId) === $year->id)>{{ $year->nama_tahun_anggaran }}</option>
                                        @endforeach
                                    </select>
                                    @error('tahun_anggaran_id')<small class="pagu-modal-error">{{ $message }}</small>@enderror
                                </label>
                                <div class="pagu-modal-field pagu-source-field">
                                    <div class="pagu-modal-label-row"><label for="paguSourceSelect">Sumber Dana <em>*</em></label><span class="pagu-source-badge" data-pagu-source-badge>Belum dipilih</span></div>
                                    <select id="paguSourceSelect" name="jenis_sumber_dana" data-pagu-source-select aria-label="Sumber Dana" required>
                                        <option value="">Pilih sumber dana</option>
                                        <option value="BLUD" @selected(old('jenis_sumber_dana') === 'BLUD')>BLUD</option>
                                        <option value="Non BLUD" @selected(old('jenis_sumber_dana') === 'Non BLUD')>Non BLUD</option>
                                    </select>
                                    @error('jenis_sumber_dana')<small class="pagu-modal-error">{{ $message }}</small>@enderror
                                </div>
                                <label class="pagu-modal-field pagu-modal-field-wide"><span>Rekening Belanja <em>*</em></span>
                                    <select id="paguAccountSelect" name="id_kode_rekening_belanja" aria-label="Rekening Belanja" required>
                                        <option value="">Pilih kode &amp; uraian rekening belanja...</option>
                                        @foreach ($rekenings as $rekening)
                                            <option value="{{ $rekening->id_kode_rekening_belanja }}" @selected(old('id_kode_rekening_belanja') === $rekening->id_kode_rekening_belanja)>{{ $rekening->kode_rekening_belanja }} · {{ $rekening->nama_rekening_belanja }}</option>
                                        @endforeach
                                    </select>
                                    @error('id_kode_rekening_belanja')<small class="pagu-modal-error">{{ $message }}</small>@enderror
                                </label>
                            </div>
                        </section>
                        <section class="pagu-modal-section" aria-labelledby="paguAmountSection">
                            <header class="pagu-modal-section-heading"><span class="pagu-modal-section-icon"><svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M8 12h8M12 8v8"/></svg></span><h3 id="paguAmountSection">Alokasi Nominal Pagu</h3></header>
                            <div class="pagu-modal-field">
                                <div class="pagu-modal-label-row"><label for="paguAmountInput">Jumlah Pagu <em>*</em></label><span class="pagu-amount-helper" data-pagu-amount-helper>Rp 0</span></div>
                                <div class="pagu-currency-control"><span>Rp</span><input id="paguAmountInput" data-pagu-amount type="text" inputmode="decimal" required placeholder="0"></div>
                                <input type="hidden" name="jumlah_pagu" data-pagu-amount-value value="{{ old('jumlah_pagu') }}">
                                @error('jumlah_pagu')<small class="pagu-modal-error">{{ $message }}</small>@enderror
                                <div class="pagu-quick-actions"><span>Tambah cepat:</span><button type="button" data-pagu-amount-add="25000000">+25 Jt</button><button type="button" data-pagu-amount-add="100000000">+100 Jt</button><button type="button" data-pagu-amount-add="500000000">+500 Jt</button><button type="button" class="pagu-quick-reset" data-pagu-amount-reset>Reset</button></div>
                            </div>
                            <div class="pagu-budget-preview" data-pagu-budget-preview>
                                <div class="pagu-budget-preview-heading"><span><svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 3v9l6 6"/></svg>Pagu terdaftar saat ini</span><strong data-pagu-current-total>Rp 0</strong></div>
                                <div class="pagu-budget-track"><span data-pagu-progress></span></div>
                                <div class="pagu-budget-preview-footer"><span>Total setelah penambahan ini:</span><strong data-pagu-projected-total>Rp 0</strong></div>
                            </div>
                        </section>
                    @elseif ($config === 'pagu_subkategori')
                        <section class="pagu-modal-section" aria-labelledby="paguSubcategorySection">
                            <header class="pagu-modal-section-heading"><span class="pagu-modal-section-icon"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 5h16v14H4zM8 9h8M8 13h8M8 17h4"/></svg></span><h3 id="paguSubcategorySection">Klasifikasi Anggaran</h3></header>
                            <div class="pagu-modal-grid">
                                <label class="pagu-modal-field"><span>Tahun Anggaran <em>*</em></span>
                                    <select id="paguYearSelect" name="tahun_anggaran_id" data-create-default="{{ $yearId ?? '' }}" aria-label="Tahun Anggaran" required>
                                        <option value="">Pilih tahun anggaran</option>
                                        @foreach ($years as $year)
                                            <option value="{{ $year->id }}" @selected(old('tahun_anggaran_id', $yearId) === $year->id)>{{ $year->nama_tahun_anggaran }}</option>
                                        @endforeach
                                    </select>
                                    @error('tahun_anggaran_id')<small class="pagu-modal-error">{{ $message }}</small>@enderror
                                </label>
                                <div class="pagu-modal-field pagu-source-field">
                                    <div class="pagu-modal-label-row"><label for="paguSourceSelect">Sumber Dana <em>*</em></label><span class="pagu-source-badge" data-pagu-source-badge>Belum dipilih</span></div>
                                    <select id="paguSourceSelect" name="jenis_sumber_dana" data-pagu-source-select aria-label="Sumber Dana" required>
                                        <option value="">Pilih sumber dana</option>
                                        <option value="BLUD" @selected(old('jenis_sumber_dana', request('jenis_sumber_dana')) === 'BLUD')>BLUD</option>
                                        <option value="Non BLUD" @selected(old('jenis_sumber_dana', request('jenis_sumber_dana')) === 'Non BLUD')>Non BLUD</option>
                                    </select>
                                    @error('jenis_sumber_dana')<small class="pagu-modal-error">{{ $message }}</small>@enderror
                                </div>
                                <label class="pagu-modal-field pagu-modal-field-wide"><span>Sub Kategori RKBU <em>*</em></span>
                                    <select id="paguSubcategorySelect" name="sub_kategori_rkbu_id" aria-label="Sub Kategori RKBU" required>
                                        <option value="">Pilih kode &amp; nama sub kategori RKBU...</option>
                                        @foreach ($subkategoris as $sub)
                                            <option value="{{ $sub->id_sub_kategori_rkbu }}" data-used-scopes="{{ $usedSubcategoryScopes->get($sub->id_sub_kategori_rkbu, '') }}" @selected(old('sub_kategori_rkbu_id') === $sub->id_sub_kategori_rkbu)>{{ $sub->kode_sub_kategori_rkbu }} · {{ $sub->nama_sub_kategori_rkbu }}</option>
                                        @endforeach
                                    </select>
                                    @error('sub_kategori_rkbu_id')<small class="pagu-modal-error">{{ $message }}</small>@enderror
                                </label>
                            </div>
                        </section>
                        <section class="pagu-modal-section" aria-labelledby="paguAmountReasonSection">
                            <header class="pagu-modal-section-heading"><span class="pagu-modal-section-icon"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 6h18v12H3zM7 10h4M7 14h2M16 10v4"/></svg></span><h3 id="paguAmountReasonSection">Nominal &amp; Keterangan</h3></header>
                            <div class="pagu-modal-field">
                                <div class="pagu-modal-label-row"><label for="paguAmountInput">Jumlah Pagu <em>*</em></label><span class="pagu-amount-helper" data-pagu-amount-helper>Rp 0</span></div>
                                <div class="pagu-currency-control"><span>Rp</span><input id="paguAmountInput" data-pagu-amount type="text" inputmode="decimal" required placeholder="0"></div>
                                <input type="hidden" name="jumlah_pagu" data-pagu-amount-value value="{{ old('jumlah_pagu') }}">
                                @error('jumlah_pagu')<small class="pagu-modal-error">{{ $message }}</small>@enderror
                                <div class="pagu-quick-actions"><span>Cepat:</span><button type="button" data-pagu-amount-add="10000000">+10 Jt</button><button type="button" data-pagu-amount-add="50000000">+50 Jt</button><button type="button" data-pagu-amount-add="100000000">+100 Jt</button><button type="button" class="pagu-quick-reset" data-pagu-amount-reset>Reset</button></div>
                            </div>
                            <div class="pagu-modal-field pagu-reason-field">
                                <div class="pagu-modal-label-row"><label for="paguReasonInput">Alasan Perubahan</label><span class="pagu-reason-hint"><svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 11v5M12 8h.01"/></svg>Wajib saat edit</span></div>
                                <textarea id="paguReasonInput" name="alasan" rows="3" maxlength="2000" data-pagu-char-count placeholder="Jelaskan alasan perubahan atau penetapan pagu...">{{ old('alasan') }}</textarea>
                                <div class="pagu-char-count"><span data-pagu-char-count-value>0</span> / 2000</div>
                                @error('alasan')<small class="pagu-modal-error">{{ $message }}</small>@enderror
                            </div>
                        </section>
                    @elseif ($config === 'tahun_anggarans')
                        <section class="pagu-modal-section" aria-labelledby="tahunAnggaranInfoSection">
                            <header class="pagu-modal-section-heading"><span class="pagu-modal-section-icon"><svg viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="5" width="18" height="16" rx="2"/><path d="M16 3v4M8 3v4M3 10h18"/></svg></span><h3 id="tahunAnggaranInfoSection">Informasi Tahun Anggaran</h3></header>
                            <div class="pagu-modal-grid">
                                <label class="pagu-modal-field pagu-modal-field-wide"><span>Nama Tahun Anggaran <em>*</em></span>
                                    <input name="nama_tahun_anggaran" required maxlength="255"
                                        value="{{ old('nama_tahun_anggaran') }}" placeholder="Contoh: 2027">
                                    @error('nama_tahun_anggaran')<small class="pagu-modal-error">{{ $message }}</small>@enderror
                                </label>
                            </div>
                        </section>
                        <section class="pagu-modal-section" aria-labelledby="tahunAnggaranConfigSection">
                            <header class="pagu-modal-section-heading"><span class="pagu-modal-section-icon"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 21v-7m0-4V3m8 18v-9m0-4V3m8 18v-5m0-4V3M2 14h4m4-6h4m4 8h4"/></svg></span><h3 id="tahunAnggaranConfigSection">Fase &amp; Status Pelaksanaan</h3></header>
                            <div class="pagu-modal-grid">
                                <label class="pagu-modal-field"><span>Fase <em>*</em></span>
                                    <select name="fase_id" required>
                                        <option value="">Pilih fase</option>
                                        @foreach ($fases as $fase)
                                            <option value="{{ $fase->id }}" @selected(old('fase_id') === $fase->id)>{{ $fase->nama_fase }}</option>
                                        @endforeach
                                    </select>
                                    @error('fase_id')<small class="pagu-modal-error">{{ $message }}</small>@enderror
                                </label>
                                <label class="pagu-modal-field"><span>Status <em>*</em></span>
                                    <select name="status" required>
                                        <option value="">Pilih status</option>
                                        <option value="aktif" @selected(old('status') === 'aktif')>Aktif</option>
                                        <option value="nonaktif" @selected(old('status') === 'nonaktif')>Nonaktif</option>
                                    </select>
                                    @error('status')<small class="pagu-modal-error">{{ $message }}</small>@enderror
                                </label>
                            </div>
                        </section>
                    @elseif($config === 'tanggal_perencanaans')
                        <section class="pagu-modal-section" aria-labelledby="pengesahanPeriodSection">
                            <header class="pagu-modal-section-heading"><span class="pagu-modal-section-icon"><svg viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="5" width="18" height="16" rx="2"/><path d="M16 3v4M8 3v4M3 10h18"/></svg></span><h3 id="pengesahanPeriodSection">Periode &amp; Fase Pengesahan</h3></header>
                            <div class="pagu-modal-grid">
                                <label class="pagu-modal-field"><span>Tahun Anggaran <em>*</em></span>
                                    <select name="id_tahun_anggaran" required>
                                        <option value="">Pilih tahun anggaran</option>
                                        @foreach ($tahun_anggarans as $year)
                                            <option value="{{ $year->id }}" @selected(old('id_tahun_anggaran') === $year->id)>{{ $year->nama_tahun_anggaran }}</option>
                                        @endforeach
                                    </select>
                                    @error('id_tahun_anggaran')<small class="pagu-modal-error">{{ $message }}</small>@enderror
                                </label>
                                <label class="pagu-modal-field"><span>Fase <em>*</em></span>
                                    <select name="fase_id" required>
                                        <option value="">Pilih fase</option>
                                        @foreach ($fases as $fase)
                                            <option value="{{ $fase->id }}" @selected(old('fase_id') === $fase->id)>{{ $fase->nama_fase }}</option>
                                        @endforeach
                                    </select>
                                    @error('fase_id')<small class="pagu-modal-error">{{ $message }}</small>@enderror
                                </label>
                                <label class="pagu-modal-field"><span>Tanggal Pengesahan <em>*</em></span>
                                    <input type="date" name="tanggal" required value="{{ old('tanggal') }}">
                                    @error('tanggal')<small class="pagu-modal-error">{{ $message }}</small>@enderror
                                </label>
                                <label class="pagu-modal-field"><span>Status <em>*</em></span>
                                    <select name="status" required>
                                        <option value="aktif" @selected(old('status', 'aktif') === 'aktif')>Aktif</option>
                                        <option value="tidak aktif" @selected(old('status') === 'tidak aktif')>Tidak Aktif</option>
                                    </select>
                                    @error('status')<small class="pagu-modal-error">{{ $message }}</small>@enderror
                                </label>
                            </div>
                        </section>
                        <section class="pagu-modal-section" aria-labelledby="pengesahanDocumentSection">
                            <header class="pagu-modal-section-heading"><span class="pagu-modal-section-icon"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M5 4h14v16H5zM8 8h8M8 12h8M8 16h4"/></svg></span><h3 id="pengesahanDocumentSection">Detail Dokumen Pengesahan</h3></header>
                            <div class="pagu-modal-grid">
                                <label class="pagu-modal-field"><span>Nomor DPA</span>
                                    <input name="no_dpa" maxlength="255" value="{{ old('no_dpa') }}" placeholder="Contoh: DPA/A.1/1.02.01/2026 (Opsional)">
                                    @error('no_dpa')<small class="pagu-modal-error">{{ $message }}</small>@enderror
                                </label>
                                <label class="pagu-modal-field"><span>Kota</span>
                                    <input name="kota" maxlength="255" value="{{ old('kota') }}" placeholder="Contoh: Jakarta (Opsional)">
                                    @error('kota')<small class="pagu-modal-error">{{ $message }}</small>@enderror
                                </label>
                            </div>
                        </section>
                    @elseif($config === 'komponens')
                        <div class="setting-form-grid setting-input-modern-fields"><label class="admin-field field-wide"><span class="setting-input-field-label">Jenis Kategori RKBU <em>*</em></span><select
                                    name="id_jenis_kategori_rkbu" required>
                                    <option value="">Pilih kategori</option>
                                    @foreach ($jenis_kategori_rkbu as $kategori)
                                        <option value="{{ $kategori->id_jenis_kategori_rkbu }}"
                                            @selected(old('id_jenis_kategori_rkbu') === $kategori->id_jenis_kategori_rkbu)>{{ $kategori->nama_jenis_kategori_rkbu }}
                                        </option>
                                    @endforeach
                                </select>
                                @error('id_jenis_kategori_rkbu')
                                    <small>{{ $message }}</small>
                                @enderror
                            </label>
                            <label class="admin-field"><span class="setting-input-field-label">Kode Barang <em>*</em></span><input name="kode_barang" required
                                    maxlength="255" value="{{ old('kode_barang') }}" placeholder="Contoh: 1.1.01.01">
                                @error('kode_barang')
                                    <small>{{ $message }}</small>
                                @enderror
                            </label>
                            <label class="admin-field"><span class="setting-input-field-label">Kode Komponen <em>*</em></span><input name="kode_komponen" required
                                    maxlength="255" value="{{ old('kode_komponen') }}" placeholder="Contoh: KMP-001">
                                @error('kode_komponen')
                                    <small>{{ $message }}</small>
                                @enderror
                            </label>
                            <label class="admin-field field-wide"><span class="setting-input-field-label">Nama Barang <em>*</em></span><input name="nama_barang" required
                                    maxlength="255" value="{{ old('nama_barang') }}" placeholder="Masukkan nama barang...">
                                @error('nama_barang')
                                    <small>{{ $message }}</small>
                                @enderror
                            </label>
                            <label class="admin-field"><span class="setting-input-field-label">Satuan <em>*</em></span><input name="satuan" required maxlength="255"
                                    value="{{ old('satuan') }}" placeholder="Contoh: Unit">
                                @error('satuan')
                                    <small>{{ $message }}</small>
                                @enderror
                            </label>
                            <label class="admin-field"><span class="setting-input-field-label">Harga Barang <em>*</em></span><input name="harga_barang" type="number"
                                    min="0" step="1" required value="{{ old('harga_barang') }}" placeholder="0">
                                @error('harga_barang')
                                    <small>{{ $message }}</small>
                                @enderror
                            </label>
                            <label class="admin-field field-wide"><span class="setting-input-field-label">Spesifikasi <em>*</em></span>
                                <textarea name="spek" rows="4" required placeholder="Tuliskan spesifikasi atau detail komponen...">{{ old('spek') }}</textarea>
                                @error('spek')
                                    <small>{{ $message }}</small>
                                @enderror
                            </label>
                        </div>
                    @elseif($config === 'uraian_satus')
                        <label class="admin-field setting-input-modern-field"><span class="setting-input-field-label">Nama Uraian 1 <em>*</em></span><input name="nama_uraian_1" required
                                maxlength="255" value="{{ old('nama_uraian_1') }}" placeholder="Masukkan nama uraian">
                            @error('nama_uraian_1')
                                <small>{{ $message }}</small>
                            @enderror
                        </label>
                    @elseif($config === 'uraian_duas')
                        <label class="admin-field setting-input-modern-field"><span class="setting-input-field-label">Nama Uraian 2 <em>*</em></span><input name="nama_uraian_2" required
                                maxlength="255" value="{{ old('nama_uraian_2') }}" placeholder="Masukkan nama uraian">
                            @error('nama_uraian_2')
                                <small>{{ $message }}</small>
                            @enderror
                        </label>
                    @else
                        <div class="setting-form-grid setting-input-modern-fields"><label class="admin-field"><span class="setting-input-field-label">Persentase PPN <em>*</em></span><span>Masukkan
                                    angka persen, tanpa tanda %</span><input name="ppn" type="number" min="0"
                                    max="100" step="0.01" required value="{{ old('ppn') }}"
                                    placeholder="Contoh: 11">
                                @error('ppn')
                                    <small>{{ $message }}</small>
                                @enderror
                            </label>
                            <label class="admin-field"><span class="setting-input-field-label">Status <em>*</em></span><select name="status" required>
                                    <option value="aktif" @selected(old('status', 'aktif') === 'aktif')>Aktif</option>
                                    <option value="tidak aktif" @selected(old('status') === 'tidak aktif')>Tidak Aktif</option>
                                </select>
                                @error('status')
                                    <small>{{ $message }}</small>
                                @enderror
                            </label>
                        </div>
                    @endif
                </div>
                @if ($usesPaguModalDesign)
                    <footer class="user-modal-footer pagu-modal-footer"><span><em>*</em> Kolom wajib diisi</span><div><button type="button" class="user-cancel-button" data-close-modal>Batal</button><button type="submit" class="user-save-button"><svg><use href="#icon-check" /></svg><span id="recordSubmitText">Simpan data</span></button></div></footer>
                @else
                    <footer class="user-modal-footer {{ $isModernSettingInputModal ? 'setting-input-modern-footer' : '' }}"><button type="button" class="user-cancel-button"
                            data-close-modal>Batal</button><button type="submit" class="user-save-button"><svg>
                                <use href="#icon-check" />
                            </svg><span id="recordSubmitText">Simpan Data</span></button></footer>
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
                <div class="user-drawer-heading"><span class="user-table-kicker">RINGKASAN MASTER</span>
                    <h2 id="recordDrawerTitle">Detail {{ $page['title'] }}</h2>
                    <p id="recordDrawerSubtitle">Data konfigurasi sistem</p>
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
    @if ($usesPaguModalDesign)
        <link rel="stylesheet" href="{{ asset('css/pagu-form-modal.css') }}{{ is_file(public_path('css/pagu-form-modal.css')) ? '?v=' . filemtime(public_path('css/pagu-form-modal.css')) : '' }}">
    @endif
    @if ($config === 'pagu_subkategori' && is_file(public_path('css/pagu-subkategori-page.css')))
        <link rel="stylesheet" href="{{ asset('css/pagu-subkategori-page.css') }}?v={{ filemtime(public_path('css/pagu-subkategori-page.css')) }}">
    @endif
    @if ($isModernSettingInputModal && is_file(public_path('css/setting-input-modern-modal.css')))
        <link rel="stylesheet" href="{{ asset('css/setting-input-modern-modal.css') }}?v={{ filemtime(public_path('css/setting-input-modern-modal.css')) }}">
    @endif
    <link rel="stylesheet" href="{{ asset('css/setting-input-responsive.css') }}{{ is_file(public_path('css/setting-input-responsive.css')) ? '?v=' . filemtime(public_path('css/setting-input-responsive.css')) : '' }}">
    @if ($config === 'pagu_subkategori')
        <style>
            .user-admin-page[data-page-type="pagu_subkategori"] .pagu-summary-heading{display:flex;align-items:center;justify-content:space-between;gap:14px;flex-wrap:wrap;padding:18px 24px;border-bottom:1px solid #edf1f6}
            .user-admin-page[data-page-type="pagu_subkategori"] .pagu-summary-heading h2{margin:0;color:#14233c;font-size:20px;font-weight:700}
            .user-admin-page[data-page-type="pagu_subkategori"] .pagu-summary-actions{display:flex;align-items:center;justify-content:flex-end;gap:8px;flex:0 0 auto;width:auto;flex-wrap:wrap}
            .user-admin-page[data-page-type="pagu_subkategori"] .pagu-pdf-btn{display:inline-flex;align-items:center;justify-content:center;gap:7px;min-height:36px;padding:0 14px;border:1px solid;border-radius:10px;font-size:12px;font-weight:700;text-decoration:none;white-space:nowrap}
            .user-admin-page[data-page-type="pagu_subkategori"] .pagu-pdf-btn svg{display:block;width:15px;height:15px;flex:none;fill:none;stroke:currentColor;stroke-width:2;stroke-linecap:round;stroke-linejoin:round}
            .user-admin-page[data-page-type="pagu_subkategori"] .pagu-pdf-btn.is-blud{border-color:#bfdbfe;background:#eff6ff;color:#1d4ed8}
            .user-admin-page[data-page-type="pagu_subkategori"] .pagu-pdf-btn.is-non-blud{border-color:#fde68a;background:#fffbeb;color:#b45309}
            @media(max-width:760px){.user-admin-page[data-page-type="pagu_subkategori"] .pagu-summary-heading{padding:16px}.user-admin-page[data-page-type="pagu_subkategori"] .pagu-summary-heading h2{font-size:17px}.user-admin-page[data-page-type="pagu_subkategori"] .pagu-summary-actions{width:100%;justify-content:flex-start}.user-admin-page[data-page-type="pagu_subkategori"] .pagu-pdf-btn{flex:1}}
            @media print {
                @page { size: A4 landscape; margin: 10mm; }
                html, body { background: #fff !important; color: #111827 !important; }
                .sidebar, .admin-topbar, .user-heading-actions, .user-filter-bar,
                .pagu-summary-actions, .pagu-source-tabs, .user-table-tools,
                .user-row-actions, .user-select-cell, .user-number-heading,
                .user-pagination-controls, .user-table-footer, .user-page-footer,
                .user-modal-backdrop, .user-drawer-backdrop { display: none !important; }
                .user-admin-page { display: block !important; width: 100% !important; max-width: none !important; margin: 0 !important; padding: 0 !important; }
                .user-admin-heading, .user-metric-card, .pagu-source-summary { box-shadow: none !important; break-inside: avoid; }
                .user-table-panel { margin-top: 8px !important; overflow: visible !important; box-shadow: none !important; break-inside: auto !important; }
                .user-table-scroll { overflow: visible !important; max-height: none !important; }
                .user-table { width: 100% !important; min-width: 0 !important; table-layout: auto !important; font-size: 8px !important; }
                .user-table thead { display: table-header-group !important; }
                .user-table tfoot { display: table-footer-group !important; }
                .user-table tr { break-inside: avoid !important; }
                .user-table th, .user-table td { padding: 5px 6px !important; color: #111827 !important; background: #fff !important; border-color: #cbd5e1 !important; }
                .pagu-source-summary-table th { background: #f1f5f9 !important; }
                a { color: inherit !important; text-decoration: none !important; }
            }
        </style>
    @endif
@endpush
@push('scripts')
    @if (is_file(public_path('js/user-admin.js')))
        <script src="{{ asset('js/user-admin.js') }}?v={{ filemtime(public_path('js/user-admin.js')) }}" defer></script>
    @else
        <script>{!! file_get_contents(resource_path('js/user-admin.js')) !!}</script>
    @endif
@endpush
