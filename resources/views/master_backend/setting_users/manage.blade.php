@extends('layouts.admin')
@php
    $isUserPage = $config === 'users';
    $page = [
        'positions' => [
            'title' => 'Manajemen Jabatan',
            'crumb' => 'Administrator / Konfigurasi User / Jabatan',
            'description' => 'Atur struktur jabatan, level, unit, dan hubungan atasan.',
            'route' => 'positions',
            'add' => 'Tambah Jabatan',
            'icon' => 'icon-user-cog',
        ],
        'position_assignments' => [
            'title' => 'Penugasan Jabatan',
            'crumb' => 'Administrator / Konfigurasi User / Penugasan Jabatan',
            'description' => 'Kelola pejabat aktif dan periode penugasannya.',
            'route' => 'position_assignments',
            'add' => 'Tambah Penugasan',
            'icon' => 'icon-users',
        ],
        'units' => [
            'title' => 'Manajemen Unit',
            'crumb' => 'Administrator / Konfigurasi User / Unit',
            'description' => 'Kelola unit kerja yang digunakan pada perencanaan dan pengguna.',
            'route' => 'units',
            'add' => 'Tambah Unit',
            'icon' => 'icon-landmark',
        ],
        'roles' => [
            'title' => 'Manajemen Role',
            'crumb' => 'Administrator / Konfigurasi User / Role',
            'description' => 'Kelola daftar role untuk kontrol akses berbasis peran.',
            'route' => 'roles',
            'add' => 'Tambah Role',
            'icon' => 'icon-badge-check',
        ],
        'users' => [
            'title' => 'Manajemen Pengguna',
            'crumb' => 'Administrator / Konfigurasi User / Users',
            'description' => 'Kelola identitas, unit kerja, jabatan, dan kewenangan pengguna.',
            'route' => 'users',
            'add' => 'Tambah Data User',
            'icon' => 'icon-users',
        ],
        'fases' => [
            'title' => 'Manajemen Fase',
            'crumb' => 'Administrator / Konfigurasi User / Fases',
            'description' => 'Atur urutan fase perencanaan yang digunakan oleh tahun anggaran.',
            'route' => 'fases',
            'add' => 'Tambah Fase',
            'icon' => 'icon-calendar',
        ],
    ][$config];
    $isAssignmentPage = $config === 'position_assignments';
    $isPositionPage = $config === 'positions';
    $isUnitPage = $config === 'units';
    $isRolePage = $config === 'roles';
    $isPhasePage = $config === 'fases';
    $storeUrl = route($page['route'] . '.store');
    $updateUrlTemplate = route($page['route'] . '.update', '__ID__');
    $previousEditId = old('_record_id');
    $operatorCount = $isUserPage
        ? $records
            ->filter(
                fn($user) => $user->roles->contains(
                    fn($role) => str_contains(mb_strtolower($role->nama_role), 'operator'),
                ),
            )
            ->count()
        : 0;
    $validatorCount = $isUserPage
        ? $records
            ->filter(
                fn($user) => $user->roles->contains(
                    fn($role) => str_contains(mb_strtolower($role->nama_role), 'validator'),
                ),
            )
            ->count()
        : 0;
    $procurementCount = $isUserPage
        ? $records
            ->filter(
                fn($user) => $user->roles->contains(
                    fn($role) => str_contains(mb_strtolower($role->nama_role), 'ppk') ||
                        str_contains(mb_strtolower($role->nama_role), 'pengadaan'),
                ),
            )
            ->count()
        : 0;
@endphp
@section('title', $page['title'])
@section('breadcrumb', $page['crumb'])
@section('content')
    <div class="user-admin-page" id="userAdminPage" data-page-type="{{ $config }}" data-add-label="{{ $page['add'] }}"
        data-record-label="{{ strtolower($page['title']) }}">
        <div class="user-admin-heading">
            <div class="user-heading-main"><span class="user-heading-icon"><svg>
                        <use href="#{{ $page['icon'] }}" />
                    </svg></span>
                <div>
                    <div class="user-heading-title">
                        <h1>{{ $isUserPage ? 'Manajemen Pengguna (Halaman User)' : $page['title'] }}</h1><span
                            class="user-heading-tag">{{ $isUserPage ? 'Members Statistics' : 'DATA MASTER' }}</span>
                    </div>
                    <p>{{ $isUserPage ? 'Kelola akun pegawai, unit kerja, izin edit profil, serta matriks kewenangan role.' : $page['description'] }}
                    </p>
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
                        <use href="#icon-user-plus" />
                    </svg>+ {{ $isUserPage ? 'Tambah User' : $page['add'] }}</button>
            </div>
        </div>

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
            @if ($isUserPage)
                <article class="user-metric-card"><span class="user-metric-icon blue"><svg>
                            <use href="#icon-users" />
                        </svg></span>
                    <div><small>TOTAL PENGGUNA TERDAFTAR</small><strong>{{ number_format($records->count()) }}
                            Akun</strong><span>Tampilan tabel: <b id="pageSizeSummary">10 per halaman</b></span></div>
                </article>
                <article class="user-metric-card"><span class="user-metric-icon blue"><svg>
                            <use href="#icon-clipboard-check" />
                        </svg></span>
                    <div><small>OPERATOR UNIT</small><strong>{{ number_format($operatorCount) }}
                            Akun</strong><span>Wewenang: <b>Input RKBU &amp; Usulan Belanja</b></span></div>
                </article>
                <article class="user-metric-card"><span class="user-metric-icon violet"><svg>
                            <use href="#icon-shield" />
                        </svg></span>
                    <div><small>VALIDATOR BERJENJANG</small><strong>{{ number_format($validatorCount) }}
                            Akun</strong><span>Wewenang: <b>Kepala Instalasi / Verifikator</b></span></div>
                </article>
                <article class="user-metric-card"><span class="user-metric-icon amber"><svg>
                            <use href="#icon-badge-check" />
                        </svg></span>
                    <div><small>PEJABAT &amp; PENGADAAN</small><strong>{{ number_format($procurementCount) }}
                            Akun</strong><span>Wewenang: <b>PPK &amp; Admin Pengadaan</b></span></div>
                </article>
            @else
                <article class="user-metric-card"><span class="user-metric-icon blue"><svg>
                            <use href="#{{ $page['icon'] }}" />
                        </svg></span>
                    <div><small>TOTAL DATA</small><strong>{{ number_format($records->count()) }}
                            Data</strong><span>{{ $page['title'] }} terdaftar</span></div>
                </article>
                <article class="user-metric-card"><span class="user-metric-icon green"><svg>
                            <use href="#icon-check" />
                        </svg></span>
                    <div>
                        <small>{{ $isAssignmentPage ? 'PENUGASAN AKTIF' : 'TERHUBUNG' }}</small><strong>{{ number_format($isAssignmentPage ? $records->where('is_active', true)->count() : ($isUnitPage || $isRolePage ? $records->sum('users_count') : ($isPhasePage ? $records->sum('tahun_anggarans_count') : $records->whereNotNull('parent_id')->count()))) }}</strong><span>{{ $isAssignmentPage ? 'Pejabat sedang menjabat' : 'Relasi ke data aplikasi' }}</span>
                    </div>
                </article>
                <article class="user-metric-card"><span class="user-metric-icon violet"><svg>
                            <use href="#icon-shield" />
                        </svg></span>
                    <div>
                        <small>{{ $isPositionPage ? 'JABATAN DENGAN ATASAN' : ($isUnitPage ? 'JABATAN DALAM UNIT' : ($isRolePage ? 'ROLE DIGUNAKAN' : ($isPhasePage ? 'URUTAN FASE' : 'JABATAN TERISI'))) }}</small><strong>{{ number_format($isPositionPage ? $records->whereNotNull('parent_id')->count() : ($isUnitPage ? $records->sum('positions_count') : ($isRolePage ? $records->where('users_count', '>', 0)->count() : ($isPhasePage ? $records->count() : $records->where('is_active', true)->count())))) }}</strong><span>Ringkasan
                            relasi aktif</span></div>
                </article>
                <article class="user-metric-card"><span class="user-metric-icon amber"><svg>
                            <use href="#icon-clock" />
                        </svg></span>
                    <div><small>PEMBARUAN</small><strong>{{ now()->format('d M') }}</strong><span>Data master saat
                            ini</span></div>
                </article>
            @endif
        </section>

        <section class="user-table-panel">
            <div class="user-table-header">
                <div><span class="user-table-kicker">DATA MASTER</span>
                    <h2>{{ $isUserPage ? 'Daftar Pengguna' : $page['title'] }}</h2>
                    <p>{{ $isUserPage ? 'Atur akses pegawai dan pantau status akun secara terpusat.' : 'Kelola data master dan relasinya pada aplikasi.' }}
                    </p>
                </div>
            </div>
            <div class="user-filter-bar">
                @if ($isUserPage || $isPositionPage)<label
                        class="user-filter-field"><span>Unit Kerja</span><select id="userUnitFilter">
                            <option value="">Semua Unit Kerja</option>
                            @foreach ($units as $unit)
                                <option value="{{ $unit->id }}">{{ $unit->nama_unit }}</option>
                            @endforeach
                        </select>
                    </label>@endif
                @if ($isUserPage)<label
                        class="user-filter-field"><span>Role Kewenangan</span><select id="userRoleFilter">
                            <option value="">Semua Role</option>
                            @foreach ($roles as $role)
                                <option value="{{ $role->id }}">{{ $role->nama_role }}</option>
                            @endforeach
                        </select>
                    </label>@endif
                @if ($isUserPage || $isAssignmentPage)
                    <label
                        class="user-filter-field"><span>{{ $isUserPage ? 'Status User' : 'Status Penugasan' }}</span><select
                            id="userStatusFilter">
                            <option value="">Semua Status</option>
                            <option value="aktif">Aktif</option>
                            <option value="nonaktif">Nonaktif</option>
                        </select></label>
                @endif
                @if ($isUserPage)
                    <label class="user-filter-field"><span>Status Edit User</span><select id="userEditFilter">
                            <option value="">Semua Status Edit</option>
                            <option value="aktif">Edit Active</option>
                            <option value="nonaktif">Edit Inactive</option>
                        </select></label>
                @endif
                <label class="user-filter-field user-filter-search"><span>Pencarian Real-Time</span><span
                        class="user-search"><svg>
                            <use href="#icon-search" />
                        </svg><input id="userTableSearch" type="search" maxlength="100"
                            placeholder="Cari {{ strtolower($isUserPage ? 'nama, NIP, email, unit' : $page['title']) }}…"
                            aria-label="Cari data"></span></label>
            </div>
            @if ($isUserPage)
                <form class="user-bulk-toolbar" id="bulkActionForm" method="post" action="{{ route('users.bulk') }}"
                    hidden>@csrf<input type="hidden" name="bulk_action" id="bulkAction" value="">
                    <div class="bulk-count"><strong id="bulkSelectedCount">0 dipilih</strong></div><select
                        id="bulkRoleSelect" aria-label="Pilih perubahan role massal">
                        <option value="">Ubah Role Massal...</option>
                        <optgroup label="Tambahkan role">
                            @foreach ($roles as $role)
                                <option value="add_role|{{ $role->id }}">{{ $role->nama_role }}</option>
                            @endforeach
                        </optgroup>
                        <optgroup label="Ganti semua role dengan">
                            @foreach ($roles as $role)
                                <option value="replace_roles|{{ $role->id }}">{{ $role->nama_role }}</option>
                            @endforeach
                        </optgroup>
                        <optgroup label="Cabut role">
                            @foreach ($roles as $role)
                                <option value="remove_role|{{ $role->id }}">{{ $role->nama_role }}</option>
                            @endforeach
                        </optgroup>
                    </select><button type="button" class="bulk-apply" id="bulkApplyRole">Terapkan</button><button
                        type="button" class="bulk-button is-success" data-bulk-action="activate"><svg>
                            <use href="#icon-check" />
                        </svg>Aktifkan Terpilih</button><button type="button" class="bulk-button is-warning"
                        data-bulk-action="deactivate"><svg>
                            <use href="#icon-clock" />
                        </svg>Nonaktifkan Terpilih</button><button type="button" class="bulk-button is-danger"
                        data-bulk-action="delete"><svg>
                            <use href="#icon-trash" />
                        </svg>Hapus Terpilih</button><button type="button" class="bulk-cancel"
                        id="clearSelection">Batalkan pilihan</button>
                </form>
            @endif
            <div class="user-table-scroll">
                <table class="user-table">
                    <thead>
                        <tr>
                            @if ($isUserPage)
                                <th class="user-select-cell"><input type="checkbox" id="selectAllRows"
                                        aria-label="Pilih semua data"></th>
                            @endif
                            <th class="user-number-heading">
                                NO</th>
                            @if ($isUserPage)
                                <th>PEGAWAI, NIP &amp; USERNAME</th>
                                <th>KONTAK, JABATAN &amp; UNIT KERJA</th>
                                <th>ROLE KEWENANGAN</th>
                                <th>STATUS USER &amp; EDIT</th>
                            @elseif($isPositionPage)
                                <th>JABATAN</th>
                                <th>LEVEL</th>
                                <th>UNIT KERJA</th>
                                <th>ATASAN</th>
                            @elseif($isAssignmentPage)
                                <th>PEJABAT</th>
                                <th>JABATAN</th>
                                <th>PERIODE</th>
                                <th>STATUS</th>
                            @elseif($isUnitPage)
                                <th>NAMA UNIT</th>
                                <th>PENGGUNA</th>
                                <th>JABATAN</th>
                            @elseif($isRolePage)
                                <th>NAMA ROLE</th>
                                <th>PENGGUNA</th>
                                <th>CATATAN</th>
                            @else<th>FASE</th>
                                <th>URUTAN</th>
                                <th>TAHUN ANGGARAN</th>
                            @endif
                            <th class="user-actions-heading">AKSI</th>
                        </tr>
                    </thead>
                    <tbody id="userTableBody">
                        @forelse($records as $record)
                            @php
                                $payload = match ($config) {
                                    'users' => [
                                        'id' => $record->id,
                                        'nip' => $record->nip,
                                        'nama' => $record->nama,
                                        'username' => $record->username,
                                        'email' => $record->email,
                                        'unit_id' => $record->unit_id,
                                        'position_id' => $record->position_id,
                                        'status_user' => $record->status_user,
                                        'status_edit' => $record->status_edit,
                                        'roles' => $record->roles->pluck('id')->values(),
                                        'detail' => [
                                            'Nama lengkap' => $record->nama,
                                            'NIP' => $record->nip,
                                            'Username' => $record->username,
                                            'Email' => $record->email ?: 'Belum diisi',
                                            'Unit kerja' => $record->unit->nama_unit ?? '—',
                                            'Jabatan' => $record->position->nama_jabatan ?? '—',
                                            'Role' =>
                                                $record->roles->pluck('nama_role')->join(', ') ?: 'Belum memiliki role',
                                            'Status akun' => ucfirst($record->status_user),
                                            'Izin edit' => ucfirst($record->status_edit),
                                        ],
                                    ],
                                    'position_assignments' => [
                                        'id' => $record->id,
                                        'position_id' => $record->position_id,
                                        'user_id' => $record->user_id,
                                        'tanggal_mulai' => optional($record->tanggal_mulai)->format('Y-m-d'),
                                        'tanggal_selesai' => optional($record->tanggal_selesai)->format('Y-m-d'),
                                        'is_active' => (bool) $record->is_active,
                                        'detail' => [
                                            'Pejabat' => $record->user->nama ?? 'Pengguna tidak tersedia',
                                            'NIP' => $record->user->nip ?? '—',
                                            'Jabatan' => $record->position->nama_jabatan ?? 'Jabatan tidak tersedia',
                                            'Unit kerja' => $record->position->unit->nama_unit ?? '—',
                                            'Tanggal mulai' => optional($record->tanggal_mulai)->format('d M Y'),
                                            'Tanggal selesai' =>
                                                optional($record->tanggal_selesai)->format('d M Y') ?? 'Tanpa batas',
                                            'Status' => $record->is_active ? 'Aktif' : 'Nonaktif',
                                        ],
                                    ],
                                    'positions' => [
                                        'id' => $record->id,
                                        'nama_jabatan' => $record->nama_jabatan,
                                        'level_jabatan' => $record->level_jabatan,
                                        'unit_id' => $record->unit_id,
                                        'parent_id' => $record->parent_id,
                                        'detail' => [
                                            'Nama jabatan' => $record->nama_jabatan,
                                            'Level' => $record->level_jabatan ?: '—',
                                            'Unit kerja' => $record->unit->nama_unit ?? '—',
                                            'Atasan langsung' => $record->parent->nama_jabatan ?? 'Jabatan utama',
                                        ],
                                    ],
                                    'units' => [
                                        'id' => $record->id,
                                        'nama_unit' => $record->nama_unit,
                                        'detail' => [
                                            'Nama unit' => $record->nama_unit,
                                            'Pengguna terdaftar' => number_format($record->users_count),
                                            'Jabatan terdaftar' => number_format($record->positions_count),
                                        ],
                                    ],
                                    'roles' => [
                                        'id' => $record->id,
                                        'nama_role' => $record->nama_role,
                                        'detail' => [
                                            'Nama role' => $record->nama_role,
                                            'Jumlah pengguna' => number_format($record->users_count),
                                            'Keterangan' => 'Hak akses ditentukan oleh menu dan middleware',
                                        ],
                                    ],
                                    default => [
                                        'id' => $record->id,
                                        'nama_fase' => $record->nama_fase,
                                        'urutan' => $record->urutan,
                                        'detail' => [
                                            'Nama fase' => $record->nama_fase,
                                            'Urutan' => $record->urutan,
                                            'Tahun anggaran terkait' => number_format($record->tahun_anggarans_count),
                                        ],
                                    ],
                                };
                            @endphp
                            <tr data-search-row data-user-id="{{ $isUserPage ? $record->id : '' }}"
                                data-record-status="{{ $isUserPage ? $record->status_user : ($isAssignmentPage ? ($record->is_active ? 'aktif' : 'nonaktif') : '') }}"
                                data-edit-status="{{ $isUserPage ? $record->status_edit : '' }}"
                                data-unit-id="{{ $isUserPage ? $record->unit_id : ($isPositionPage ? $record->unit_id : '') }}"
                                data-role-ids="{{ $isUserPage ? $record->roles->pluck('id')->implode(',') : '' }}">
                                @if ($isUserPage)
                                    <td class="user-select-cell"><input type="checkbox" class="row-select"
                                            aria-label="Pilih baris"></td>
                                @endif
                                <td class="user-row-number">
                                    {{ $loop->iteration }}</td>
                                @if ($isUserPage)
                                    <td>
                                        <div class="user-identity-cell"><span
                                                class="table-avatar">{{ mb_strtoupper(mb_substr($record->nama ?? 'U', 0, 1)) }}</span><span><strong>{{ $record->nama }}</strong><small>NIP:
                                                    {{ $record->nip }}</small><small
                                                    class="user-username">{{ '@' . $record->username }}</small></span>
                                        </div>
                                    </td>
                                    <td><a class="user-email-link"
                                            href="{{ $record->email ? 'mailto:' . $record->email : '#' }}">{{ $record->email ?: 'Email belum diisi' }}</a><small
                                            class="table-subtext">Jabatan:
                                            <b>{{ $record->position->nama_jabatan ?? '—' }}</b></small><small
                                            class="table-subtext">Unit:
                                            <b>{{ $record->unit->nama_unit ?? '—' }}</b></small></td>
                                    <td>
                                        <div class="role-chip-list">
                                            @forelse($record->roles as $role)
                                            <span>{{ $role->nama_role }}</span>@empty<span class="muted-chip">Belum
                                                    ada role</span>
                                            @endforelse
                                        </div>
                                    </td>
                                    <td>
                                        <div class="status-stack"><span
                                                class="record-status {{ $record->status_user === 'aktif' ? 'is-active' : 'is-inactive' }}">Status:
                                                {{ ucfirst($record->status_user) }}</span><span
                                                class="record-status edit-status {{ $record->status_edit === 'aktif' ? 'is-active' : 'is-inactive' }}">Edit
                                                User: {{ ucfirst($record->status_edit) }}</span></div>
                                    </td>
                                @elseif($isPositionPage)
                                    <td><strong>{{ $record->nama_jabatan }}</strong><small class="table-subtext">Jabatan
                                            organisasi</small></td>
                                    <td>{{ $record->level_jabatan ?: '—' }}</td>
                                    <td>{{ $record->unit->nama_unit ?? '—' }}</td>
                                    <td>{{ $record->parent->nama_jabatan ?? 'Jabatan utama' }}</td>
                                @elseif($isAssignmentPage)
                                    <td><strong>{{ $record->user->nama ?? 'Pengguna dihapus' }}</strong><small
                                            class="table-subtext">{{ $record->user->nip ?? '' }}</small></td>
                                    <td>{{ $record->position->nama_jabatan ?? 'Jabatan dihapus' }}<small
                                            class="table-subtext">{{ $record->position->unit->nama_unit ?? '' }}</small>
                                    </td>
                                    <td>{{ optional($record->tanggal_mulai)->format('d M Y') }}<small
                                            class="table-subtext">s.d.
                                            {{ optional($record->tanggal_selesai)->format('d M Y') ?? 'tanpa batas' }}</small>
                                    </td>
                                    <td><span
                                            class="record-status {{ $record->is_active ? 'is-active' : 'is-inactive' }}">{{ $record->is_active ? 'Aktif' : 'Nonaktif' }}</span>
                                    </td>
                                @elseif($isUnitPage)
                                    <td><strong>{{ $record->nama_unit }}</strong></td>
                                    <td>{{ number_format($record->users_count) }} pengguna</td>
                                    <td>{{ number_format($record->positions_count) }} jabatan</td>
                                @elseif($isRolePage)
                                    <td><strong>{{ $record->nama_role }}</strong><small class="table-subtext">Role akses
                                            aplikasi</small></td>
                                    <td>{{ number_format($record->users_count) }} pengguna</td>
                                    <td><span class="role-scope-chip">Hak akses ditentukan oleh menu dan middleware</span>
                                    </td>
                                @else<td><strong>{{ $record->nama_fase }}</strong><small class="table-subtext">Fase
                                            perencanaan</small></td>
                                    <td><span class="order-chip">{{ $record->urutan }}</span></td>
                                    <td>{{ number_format($record->tahun_anggarans_count) }} tahun anggaran</td>
                                @endif
                                <td class="user-row-actions"><button class="row-icon-button detail-record" type="button"
                                        title="Lihat detail" aria-label="Lihat detail"
                                        data-record="{{ json_encode($payload, JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_TAG | JSON_HEX_AMP) }}"><svg>
                                            <use href="#icon-eye" />
                                        </svg></button><button class="row-icon-button edit-record" type="button"
                                        title="Edit data" aria-label="Edit data"
                                        data-edit-url="{{ route($page['route'] . '.update', $record->id) }}"
                                        data-record="{{ json_encode($payload, JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_TAG | JSON_HEX_AMP) }}"><svg>
                                            <use href="#icon-edit" />
                                        </svg></button>
                                    @if ($isUserPage)
                                        <button class="row-icon-button is-key access-edit" type="button"
                                            title="Atur role &amp; akses" aria-label="Atur role dan akses"
                                            data-edit-url="{{ route($page['route'] . '.update', $record->id) }}"
                                            data-record="{{ json_encode($payload, JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_TAG | JSON_HEX_AMP) }}"><svg>
                                                <use href="#icon-key" />
                                            </svg></button>
                                    @endif
                                    <form method="post" action="{{ route($page['route'] . '.destroy', $record->id) }}"
                                        data-delete-form
                                        data-action-label="{{ $isAssignmentPage ? 'nonaktifkan penugasan' : 'hapus data' }}">
                                        @csrf @method('DELETE')<button
                                            class="row-icon-button {{ $isAssignmentPage ? 'is-warning' : 'is-danger' }}"
                                            type="submit"
                                            title="{{ $isAssignmentPage ? 'Nonaktifkan penugasan' : 'Hapus data' }}"
                                            aria-label="{{ $isAssignmentPage ? 'Nonaktifkan penugasan' : 'Hapus data' }}"><svg>
                                                <use href="#{{ $isAssignmentPage ? 'icon-x' : 'icon-trash' }}" />
                                            </svg></button></form>
                                </td>
                            </tr>
                        @empty<tr>
                                <td colspan="{{ $isUserPage ? 7 : 6 }}">
                                    <div class="user-empty-state"><strong>Belum ada data</strong><span>Tambahkan data
                                            pertama untuk mulai mengelola {{ strtolower($page['title']) }}.</span></div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
                <div class="user-no-results" id="userNoResults" hidden>Tidak ada data yang sesuai dengan pencarian.</div>
            </div>
            <div class="user-table-footer"><span>Menampilkan <strong
                        id="rangeStart">{{ $records->count() ? 1 : 0 }}</strong>–<strong
                        id="rangeEnd">{{ min(10, $records->count()) }}</strong> dari <strong
                        id="visibleRows">{{ $records->count() }}</strong>
                    {{ $isUserPage ? 'pengguna terdaftar' : 'data terdaftar' }}</span>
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
        <footer class="user-page-footer"><span>Si-Penguin · Administrasi Pengguna</span><span>Perubahan akses dan struktur
                mengikuti kewenangan administrator.</span></footer>
    </div>

    <div class="user-modal-backdrop" id="recordModal" hidden>
        <section class="user-modal {{ $isUserPage ? 'user-modal-large' : '' }}" role="dialog" aria-modal="true"
            aria-labelledby="recordModalTitle">
            <div class="user-modal-header"><span class="modal-heading-icon"><svg>
                        <use href="#{{ $isUserPage ? 'icon-user-cog' : $page['icon'] }}" />
                    </svg></span>
                <div class="modal-heading-copy"><span
                        class="modal-eyebrow">{{ $isUserPage ? 'SI-PENGUIN · PENGATURAN RBAC' : 'FORMULIR MASTER DATA' }}</span>
                    <h2 id="recordModalTitle">{{ $isUserPage ? 'Tambah Data User Baru' : $page['add'] }}</h2>
                    <p id="recordModalDescription">
                        {{ $isUserPage ? 'Konfigurasi identitas kepegawaian dan kewenangan RBAC Si-Penguin.' : 'Lengkapi data berikut sesuai struktur aplikasi.' }}
                    </p>
                </div><button type="button" class="user-modal-close" data-close-modal aria-label="Tutup modal"><svg>
                        <use href="#icon-close" />
                    </svg></button>
            </div>
            <form id="recordForm" method="post" action="{{ $storeUrl }}" data-store-url="{{ $storeUrl }}"
                data-update-url-template="{{ $updateUrlTemplate }}" data-validation-id="{{ $previousEditId }}"
                data-has-errors="{{ $errors->any() ? '1' : '0' }}" data-page-type="{{ $config }}"
                data-add-label="{{ $page['add'] }}" data-record-label="{{ strtolower($page['title']) }}" novalidate>
                @csrf<input type="hidden" name="_record_id" id="recordId" value="{{ old('_record_id') }}"><input
                    type="hidden" name="_method" id="recordMethod" value="">
                <div class="user-modal-body">
                    @if ($isUnitPage)<label class="admin-field"><span class="admin-field-label">Nama unit <em>*</em></span>
                            <input name="nama_unit" maxlength="255" required value="{{ old('nama_unit') }}"
                                autocomplete="off">
                            @error('nama_unit')
                                <small>{{ $message }}</small>
                            @enderror
                        </label>
                    @elseif($isRolePage)
                        <label class="admin-field"><span class="admin-field-label">Nama role <em>*</em></span><input name="nama_role" maxlength="255" required
                                value="{{ old('nama_role') }}" autocomplete="off">
                            @error('nama_role')
                                <small>{{ $message }}</small>
                            @enderror
                        </label>
                    @elseif($isPhasePage)
                        <label class="admin-field"><span class="admin-field-label">Nama fase <em>*</em></span><input name="nama_fase" maxlength="255" required
                                value="{{ old('nama_fase') }}">
                            @error('nama_fase')
                                <small>{{ $message }}</small>
                            @enderror
                        </label>
                        <label class="admin-field"><span class="admin-field-label">Urutan <em>*</em></span><input name="urutan" type="number" min="1"
                                max="255" step="1" required value="{{ old('urutan', 1) }}">
                            @error('urutan')
                                <small>{{ $message }}</small>
                            @enderror
                        </label>
                    @elseif($isPositionPage)
                        <div class="admin-field-grid">
                            <label class="admin-field"><span class="admin-field-label">Nama jabatan <em>*</em></span><input name="nama_jabatan" maxlength="255"
                                    required value="{{ old('nama_jabatan') }}">
                                @error('nama_jabatan')
                                    <small>{{ $message }}</small>
                                @enderror
                            </label>
                            <label class="admin-field"><span class="admin-field-label">Level jabatan <em>*</em></span><input name="level_jabatan" maxlength="255"
                                    required value="{{ old('level_jabatan') }}">
                                @error('level_jabatan')
                                    <small>{{ $message }}</small>
                                @enderror
                            </label>
                            <label class="admin-field"><span class="admin-field-label">Unit kerja <em>*</em></span><select name="unit_id" required>
                                    <option value="">Pilih unit</option>
                                    @foreach ($units as $unit)
                                        <option value="{{ $unit->id }}" @selected(old('unit_id') === $unit->id)>
                                            {{ $unit->nama_unit }}</option>
                                    @endforeach
                                </select>
                                @error('unit_id')
                                    <small>{{ $message }}</small>
                                @enderror
                            </label>
                            <label class="admin-field"><span class="admin-field-label">Atasan langsung</span><select name="parent_id">
                                    <option value="">Tidak memiliki atasan</option>
                                    @foreach ($parents as $parent)
                                        <option value="{{ $parent->id }}" @selected(old('parent_id') === $parent->id)>
                                            {{ $parent->nama_jabatan }}</option>
                                    @endforeach
                                </select>
                                @error('parent_id')
                                    <small>{{ $message }}</small>
                                @enderror
                            </label>
                        </div>
                    @elseif($isAssignmentPage)
                        <label class="admin-field"><span class="admin-field-label">Pejabat <em>*</em></span><select name="user_id" required>
                                <option value="">Pilih pengguna aktif</option>
                                @foreach ($users as $userOption)
                                    <option value="{{ $userOption->id }}" @selected(old('user_id') === $userOption->id)>
                                        {{ $userOption->nama }} · {{ $userOption->nip }}</option>
                                @endforeach
                            </select>
                            @error('user_id')
                                <small>{{ $message }}</small>
                            @enderror
                        </label>
                        <label class="admin-field"><span class="admin-field-label">Jabatan <em>*</em></span><select name="position_id" required>
                                <option value="">Pilih jabatan</option>
                                @foreach ($positions as $position)
                                    <option value="{{ $position->id }}" @selected(old('position_id') === $position->id)>
                                        {{ $position->nama_jabatan }} · {{ $position->unit->nama_unit ?? 'Unit' }}
                                    </option>
                                @endforeach
                            </select>
                            @error('position_id')
                                <small>{{ $message }}</small>
                            @enderror
                        </label>
                        <div class="admin-field-grid"><label class="admin-field"><span class="admin-field-label">Tanggal mulai <em>*</em></span><input
                                    type="date" name="tanggal_mulai" required
                                    value="{{ old('tanggal_mulai', now()->toDateString()) }}">
                                @error('tanggal_mulai')
                                    <small>{{ $message }}</small>
                                @enderror
                            </label>
                            <label class="admin-field">Tanggal selesai<input type="date" name="tanggal_selesai"
                                    value="{{ old('tanggal_selesai') }}">
                                @error('tanggal_selesai')
                                    <small>{{ $message }}</small>
                                @enderror
                            </label>
                        </div><label class="admin-field"><span class="admin-field-label">Status penugasan <em>*</em></span><select name="is_active" required>
                                <option value="1" @selected(old('is_active', '1') === '1')>Aktif</option>
                                <option value="0" @selected(old('is_active') === '0')>Nonaktif</option>
                            </select>
                            @error('is_active')
                                <small>{{ $message }}</small>
                            @enderror
                        </label>
                    @else
                        <div class="user-form-layout">
                            <section class="user-form-column">
                                <h3>1. IDENTITAS KEPEGAWAIAN &amp; KREDENSIAL</h3>
                                <div class="admin-field-grid">
                                    <label class="admin-field field-wide"><span class="admin-field-label">Nama Lengkap &amp; Gelar <em>*</em></span><input
                                            name="nama" maxlength="255" required value="{{ old('nama') }}"
                                            placeholder="Contoh: dr. Nama Pegawai" autocomplete="name">
                                        @error('nama')
                                            <small>{{ $message }}</small>
                                        @enderror
                                    </label>
                                    <label class="admin-field"><span class="admin-field-label">NIP / ID Pegawai <em>*</em></span><input name="nip"
                                            maxlength="255" required value="{{ old('nip') }}"
                                            placeholder="Contoh: 209908048" autocomplete="off">
                                        @error('nip')
                                            <small>{{ $message }}</small>
                                        @enderror
                                    </label>
                                    <label class="admin-field"><span class="admin-field-label">Username <em>*</em></span><input name="username" maxlength="255"
                                            required value="{{ old('username') }}" placeholder="Contoh: nama.pegawai"
                                            autocomplete="username">
                                        @error('username')
                                            <small>{{ $message }}</small>
                                        @enderror
                                    </label>
                                    <label class="admin-field field-wide">Alamat Email<input name="email"
                                            type="email" maxlength="255" value="{{ old('email') }}"
                                            placeholder="nama@instansi.go.id" autocomplete="email">
                                        @error('email')
                                            <small>{{ $message }}</small>
                                        @enderror
                                    </label>
                                    <label class="admin-field field-wide">Password Akun <span id="passwordHint">wajib
                                            untuk akun baru · minimal 8 karakter</span><input name="password"
                                            id="userPassword" type="password" minlength="8" maxlength="255"
                                            placeholder="Minimal 8 karakter" autocomplete="new-password">
                                        @error('password')
                                            <small>{{ $message }}</small>
                                        @enderror
                                    </label>
                                    <label class="admin-field field-wide">Konfirmasi Password<input
                                            name="password_confirmation" id="userPasswordConfirmation" type="password"
                                            minlength="8" maxlength="255" placeholder="Ulangi password"
                                            autocomplete="new-password"></label>
                                    <label class="admin-field"><span class="admin-field-label">Unit Kerja <em>*</em></span><select name="unit_id" required>
                                            <option value="">Pilih Unit Kerja...</option>
                                            @foreach ($units as $unit)
                                                <option value="{{ $unit->id }}" @selected(old('unit_id') === $unit->id)>
                                                    {{ $unit->nama_unit }}</option>
                                            @endforeach
                                        </select>
                                        @error('unit_id')
                                            <small>{{ $message }}</small>
                                        @enderror
                                    </label>
                                    <label class="admin-field"><span class="admin-field-label">Jabatan <em>*</em></span><select name="position_id" required>
                                            <option value="">Pilih Jabatan...</option>
                                            @foreach ($positions as $position)
                                                <option value="{{ $position->id }}" @selected(old('position_id') === $position->id)>
                                                    {{ $position->nama_jabatan }}</option>
                                            @endforeach
                                        </select>
                                        @error('position_id')
                                            <small>{{ $message }}</small>
                                        @enderror
                                    </label>
                                </div>
                            </section>
                            <section class="user-form-column user-access-column" id="userRoleSection">
                                <h3>2. KEWENANGAN ROLE &amp; STATUS AKSES</h3>
                                <fieldset class="role-checkbox-grid">
                                    <legend>Pilih Role (Bisa lebih dari 1) <em>*</em></legend>
                                    @foreach ($roles as $role)
                                        @php($roleKey = mb_strtolower($role->nama_role))@php($roleDescription = str_contains($roleKey, 'validator') ? 'Verifikasi dan persetujuan berjenjang RKBU unit' : (str_contains($roleKey, 'operator') || str_contains($roleKey, 'perencana') ? 'Input RKBU dan pengajuan usulan belanja unit' : (str_contains($roleKey, 'ppk') ? 'Pejabat pembuat komitmen dan penetapan paket' : (str_contains($roleKey, 'pengadaan') ? 'Pengelolaan proses pengadaan dan dokumen SPJ' : 'Akses sesuai kewenangan yang ditetapkan'))))<label
                                            class="role-card"><input type="checkbox" name="roles[]"
                                                value="{{ $role->id }}" @checked(in_array($role->id, old('roles', []), true))><span
                                                class="role-card-icon {{ str_contains($roleKey, 'validator') ? 'violet' : (str_contains($roleKey, 'ppk') ? 'amber' : 'blue') }}"><svg>
                                                    <use
                                                        href="#{{ str_contains($roleKey, 'validator') ? 'icon-shield' : (str_contains($roleKey, 'ppk') ? 'icon-badge-check' : 'icon-clipboard-check') }}" />
                                                </svg></span><span
                                                class="role-card-copy"><strong>{{ $role->nama_role }}</strong><small>{{ $roleDescription }}</small></span></label>
                                    @endforeach
                                </fieldset>
                                @error('roles')
                                    <small class="field-error">{{ $message }}</small>
                                @enderror
                                <input type="hidden" name="status_user"
                                    value="{{ old('status_user', 'aktif') }}"><label
                                    class="user-toggle-row"><span><strong>Status User</strong><small>Izinkan akun masuk ke
                                            sistem</small></span><span class="switch-control"><input type="checkbox"
                                            data-status-toggle="status_user"
                                            @checked(old('status_user', 'aktif') === 'aktif')><span></span></span></label>
                                @error('status_user')
                                    <small class="field-error">{{ $message }}</small>
                                @enderror
                                <input type="hidden" name="status_edit"
                                    value="{{ old('status_edit', 'aktif') }}"><label
                                    class="user-toggle-row"><span><strong>Status Edit User</strong><small>Izinkan pembaruan
                                            data profil</small></span><span class="switch-control"><input type="checkbox"
                                            data-status-toggle="status_edit"
                                            @checked(old('status_edit', 'aktif') === 'aktif')><span></span></span></label>
                                @error('status_edit')
                                    <small class="field-error">{{ $message }}</small>
                                @enderror
                            </section>
                        </div>
                    @endif
                </div>
                <div class="user-modal-footer"><button type="button" class="user-cancel-button"
                        data-close-modal>Batal</button><button type="submit" class="user-save-button"><svg>
                            <use href="#icon-check" />
                        </svg><span
                            id="recordSubmitText">{{ $isUserPage ? 'Simpan Pengguna' : 'Simpan data' }}</span></button>
                </div>
            </form>
        </section>
    </div>
    <div class="user-drawer-backdrop" id="recordDrawer" hidden>
        <aside class="user-detail-drawer" role="dialog" aria-modal="true" aria-labelledby="recordDrawerTitle">
            <header class="user-drawer-header">
                <div class="user-drawer-title-icon"><svg>
                        <use href="#{{ $page['icon'] }}" />
                    </svg></div>
                <div class="user-drawer-heading"><span class="user-table-kicker">RINGKASAN DATA</span>
                    <h2 id="recordDrawerTitle">Detail {{ $page['title'] }}</h2>
                    <p id="recordDrawerSubtitle">Informasi tercatat pada konfigurasi ini</p>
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
    @if (in_array($config, ['users', 'positions', 'position_assignments', 'roles'], true))
        <link rel="stylesheet" href="{{ asset('css/user-admin-responsive.css') }}{{ is_file(public_path('css/user-admin-responsive.css')) ? '?v=' . filemtime(public_path('css/user-admin-responsive.css')) : '' }}">
    @endif
@endpush
@push('scripts')
    @if (is_file(public_path('js/user-admin.js')))
        <script src="{{ asset('js/user-admin.js') }}" defer></script>
    @else
        <script>{!! file_get_contents(resource_path('js/user-admin.js')) !!}</script>
    @endif
@endpush
