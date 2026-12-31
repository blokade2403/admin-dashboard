@extends('layouts.admin')
@section('title', 'Jadwal Shift')
@section('breadcrumb', 'Operasional / Jadwal Shift')
@push('styles')
    <link rel="stylesheet" href="{{ asset('css/work-shifts.css') }}?v=20261231-1">
@endpush

@section('content')
@php
    $unitLabel = $units->count() === 1
        ? ($units->first()->nama_unit ?? 'Unit Kasir')
        : ($assignment?->position?->unit?->nama_unit ?? 'Unit Operasional');

    $resolveShiftMeta = static function (?string $name, ?string $startsAt, ?string $endsAt): array {
        $lower = mb_strtolower(trim((string) $name));
        if (str_contains($lower, 'pagi')) {
            $code = 'P';
            $tone = 'blue';
            $cellClass = 'shift-p';
        } elseif (str_contains($lower, 'siang')) {
            $code = 'S';
            $tone = 'amber';
            $cellClass = 'shift-s';
        } elseif (str_contains($lower, 'malam')) {
            $code = 'M';
            $tone = 'indigo';
            $cellClass = 'shift-m';
        } elseif (str_contains($lower, 'libur') || str_contains($lower, 'off')) {
            $code = 'L';
            $tone = 'slate';
            $cellClass = 'shift-l';
        } else {
            $code = $name ? mb_strtoupper(mb_substr(trim($name), 0, 1)) : '?';
            $tone = 'indigo';
            $cellClass = 'shift-other';
        }

        $hours = 0.0;
        if ($startsAt && $endsAt && $code !== 'L') {
            try {
                $s = \Carbon\Carbon::parse('2026-01-01 ' . $startsAt);
                $e = \Carbon\Carbon::parse('2026-01-01 ' . $endsAt);
                if ($e->lessThanOrEqualTo($s)) {
                    $e->addDay();
                }
                $hours = round($s->diffInMinutes($e) / 60, 1);
            } catch (\Throwable $e) {
                $hours = $code === 'M' ? 10 : 7;
            }
        }

        return [
            'code' => $code,
            'tone' => $tone,
            'cellClass' => $cellClass,
            'hours' => $hours,
            'isNight' => $code === 'M',
            'isOff' => $code === 'L',
        ];
    };

    $formatHours = static fn (float $val): string => abs($val - round($val)) < 0.05
        ? (string) (int) round($val)
        : rtrim(rtrim(number_format($val, 1, '.', ''), '0'), '.');

    // Gabungkan daftar pegawai aktif + pegawai yang tercatat di entry jadwal bulan ini
    $employeeMap = collect();
    foreach ($users as $u) {
        $employeeMap->put($u->id, $u);
    }
    foreach ($schedules as $sch) {
        foreach ($sch->entries as $entry) {
            if ($entry->user && ! $employeeMap->has($entry->user->id)) {
                $employeeMap->put($entry->user->id, $entry->user);
            }
        }
    }
    $employees = $employeeMap->sortBy('nama')->values();

    // Index entries by [user_id][Y-m-d]
    $entryLookup = [];
    $allEntriesCount = 0;
    $totalHoursAll = 0.0;
    $totalNightAll = 0;
    $totalOffAll = 0;

    foreach ($schedules as $sch) {
        foreach ($sch->entries as $entry) {
            if (! $entry->user_id || ! $entry->shift_date) {
                continue;
            }
            $allEntriesCount++;
            $dateStr = $entry->shift_date->toDateString();
            $meta = $resolveShiftMeta(
                $entry->shiftType?->name,
                $entry->starts_at ?: $entry->shiftType?->starts_at,
                $entry->ends_at ?: $entry->shiftType?->ends_at
            );
            $hasChange = $entry->changes->isNotEmpty();
            $changeSummary = $entry->changes->first();

            $entryLookup[$entry->user_id][$dateStr][] = [
                'entry' => $entry,
                'schedule' => $sch,
                'meta' => $meta,
                'hasChange' => $hasChange,
                'changeSummary' => $changeSummary,
            ];
        }
    }

    // Header tanggal bulan aktif
    $dayInitialMap = [1 => 'S', 2 => 'S', 3 => 'R', 4 => 'K', 5 => 'J', 6 => 'S', 7 => 'M'];
    $daysHeader = [];
    for ($d = 1; $d <= $period->daysInMonth; $d++) {
        $dt = $period->copy()->day($d);
        $iso = $dt->dayOfWeekIso;
        $daysHeader[] = [
            'num' => str_pad((string) $d, 2, '0', STR_PAD_LEFT),
            'day' => $dayInitialMap[$iso] ?? '',
            'date' => $dt->toDateString(),
            'label' => $dt->translatedFormat('d F Y'),
            'type' => $iso === 7 ? 'sun' : ($iso === 6 ? 'sat' : 'work'),
        ];
    }

    // Statistik per pegawai
    $employeeRows = [];
    $maxJam = 1.0;
    foreach ($employees as $emp) {
        $empJam = 0.0;
        $empNight = 0;
        $empOff = 0;
        $cells = [];
        foreach ($daysHeader as $dh) {
            $items = $entryLookup[$emp->id][$dh['date']] ?? [];
            $primary = $items[0] ?? null;
            if ($primary) {
                $empJam += $primary['meta']['hours'];
                if ($primary['meta']['isNight']) {
                    $empNight++;
                }
                if ($primary['meta']['isOff']) {
                    $empOff++;
                }
                foreach (array_slice($items, 1) as $extra) {
                    $empJam += $extra['meta']['hours'];
                    if ($extra['meta']['isNight']) {
                        $empNight++;
                    }
                    if ($extra['meta']['isOff']) {
                        $empOff++;
                    }
                }
            } else {
                $empOff++;
            }
            $cells[$dh['date']] = $primary;
        }
        $totalHoursAll += $empJam;
        $totalNightAll += $empNight;
        $totalOffAll += $empOff;
        if ($empJam > $maxJam) {
            $maxJam = $empJam;
        }
        $employeeRows[] = [
            'user' => $emp,
            'jam' => $empJam,
            'malem' => $empNight,
            'libu' => $empOff,
            'cells' => $cells,
        ];
    }

    // Draft schedule untuk Tab Susun Jadwal
    $defaultUnitId = old('unit_id', $units->first()?->id);
    $draftSchedule = $defaultUnitId
        ? $schedules->where('unit_id', $defaultUnitId)
            ->where('created_by', auth()->id())
            ->whereIn('status', ['draft', 'revision'])
            ->first()
        : null;
    $formRows = old(
        'entries',
        $draftSchedule?->entries->map(fn ($e) => [
            'date' => $e->shift_date->format('Y-m-d'),
            'shift_type_id' => $e->shift_type_id,
            'user_id' => $e->user_id,
            'note' => $e->note,
        ])->all() ?? []
    );

    $avatarPalette = ['#e11d48', '#2563eb', '#059669', '#d97706', '#4f46e5', '#0891b2', '#9333ea'];
    $smartShiftCatalog = $shifts->map(function ($shift) use ($resolveShiftMeta) {
        $meta = $resolveShiftMeta($shift->name, $shift->starts_at, $shift->ends_at);
        return [
            'id' => $shift->id,
            'name' => $shift->name,
            'time' => substr($shift->starts_at, 0, 5) . '-' . substr($shift->ends_at, 0, 5),
            'tone' => $meta['tone'],
            'hours' => $meta['hours'],
        ];
    })->values()->all();

    $smartUserCatalog = $users->values()->map(function ($u, $idx) use ($avatarPalette) {
        $parts = preg_split('/\s+/', trim((string) $u->nama)) ?: [];
        $initials = count($parts) >= 2
            ? mb_strtoupper(mb_substr($parts[0], 0, 1) . mb_substr($parts[1], 0, 1))
            : mb_strtoupper(mb_substr((string) $u->nama, 0, 2));
        return [
            'id' => $u->id,
            'name' => $u->nama,
            'unitId' => $u->unit_id,
            'initials' => $initials ?: 'PG',
            'color' => $avatarPalette[$idx % count($avatarPalette)],
        ];
    })->all();

    $groupedSmart = [];
    foreach ($formRows as $fr) {
        if (empty($fr['date']) && empty($fr['shift_type_id']) && empty($fr['user_id'])) {
            continue;
        }
        $dateKey = (string) ($fr['date'] ?? $period->format('Y-m-d'));
        $shiftKey = (string) ($fr['shift_type_id'] ?? ($smartShiftCatalog[0]['id'] ?? ''));
        if (! isset($groupedSmart[$dateKey])) {
            $groupedSmart[$dateKey] = [
                'date' => $dateKey,
                'activeShiftId' => $shiftKey,
                'assignments' => [],
                'note' => (string) ($fr['note'] ?? ''),
            ];
        }
        if ($groupedSmart[$dateKey]['note'] === '' && ! empty($fr['note'])) {
            $groupedSmart[$dateKey]['note'] = (string) $fr['note'];
        }
        if ($shiftKey !== '') {
            if (! isset($groupedSmart[$dateKey]['assignments'][$shiftKey])) {
                $groupedSmart[$dateKey]['assignments'][$shiftKey] = [];
            }
            if (! empty($fr['user_id']) && ! in_array($fr['user_id'], $groupedSmart[$dateKey]['assignments'][$shiftKey], true)) {
                $groupedSmart[$dateKey]['assignments'][$shiftKey][] = $fr['user_id'];
            }
        }
    }
    $smartInitialRows = $groupedSmart ? array_values($groupedSmart) : [[
        'date' => $period->format('Y-m-d'),
        'activeShiftId' => $smartShiftCatalog[0]['id'] ?? '',
        'assignments' => new \stdClass(),
        'note' => '',
    ]];
    $initialTab = old('entries') ? 'form' : 'matrix';
    $statusLabels = [
        'draft' => 'Draft',
        'pending' => 'Menunggu Validasi',
        'approved' => 'Disetujui',
        'revision' => 'Perlu Revisi',
        'rejected' => 'Ditolak',
    ];
@endphp

<main class="work-shift-page" id="wsApp" data-month="{{ $month }}" data-period-label="{{ $period->translatedFormat('F Y') }}">
    {{-- Page Title + Tab Switcher --}}
    <header class="ws-page-header">
        <div>
            <span class="ws-unit-pill">{{ $unitLabel }} &bull; BLUD</span>
            <h1>Manajemen Jadwal Shift</h1>
            <p>Ringkasan beban kerja, matriks shift {{ $period->translatedFormat('F Y') }}, dan penyusunan jadwal penugasan.</p>
        </div>

        <nav class="ws-tabs" aria-label="Tampilan Jadwal Shift">
            <button type="button" class="ws-tab-btn {{ $initialTab === 'matrix' ? 'is-active' : '' }}" data-ws-tab="matrix">
                <svg viewBox="0 0 24 24" aria-hidden="true"><rect width="7" height="9" x="3" y="3" rx="1"/><rect width="7" height="5" x="14" y="3" rx="1"/><rect width="7" height="9" x="14" y="12" rx="1"/><rect width="7" height="5" x="3" y="16" rx="1"/></svg>
                <span>Dashboard &amp; Matriks</span>
            </button>
            @if ($canManage && $units->isNotEmpty() && $shifts->isNotEmpty())
                <button type="button" class="ws-tab-btn {{ $initialTab === 'form' ? 'is-active' : '' }}" data-ws-tab="form">
                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 20h9"/><path d="M16.5 3.5a2.121 2.121 0 0 1 3 3L7 19l-4 1 1-4L16.5 3.5z"/></svg>
                    <span>Susun Jadwal Shift</span>
                </button>
            @endif
            <button type="button" class="ws-tab-btn" data-ws-tab="calendar">
                <svg viewBox="0 0 24 24" aria-hidden="true"><rect width="18" height="18" x="3" y="4" rx="2"/><line x1="16" x2="16" y1="2" y2="6"/><line x1="8" x2="8" y1="2" y2="6"/><line x1="3" x2="21" y1="10" y2="10"/></svg>
                <span>Kalender Bulanan</span>
            </button>
        </nav>
    </header>

    {{-- Period Switcher --}}
    <section class="ws-period-bar" aria-label="Pilih periode bulan">
        <div class="ws-period-label">Periode: {{ $period->translatedFormat('F Y') }}</div>
        <div class="ws-period-nav">
            <a class="ws-btn" href="{{ route('work-shifts.index', ['month' => $period->copy()->subMonth()->format('Y-m')]) }}">&lsaquo; Bulan lalu</a>
            <form class="ws-period-form" method="get" action="{{ route('work-shifts.index') }}">
                <input type="month" name="month" value="{{ $month }}" aria-label="Bulan kalender">
                <button class="ws-btn" type="submit">Tampilkan</button>
            </form>
            <a class="ws-btn" href="{{ route('work-shifts.index', ['month' => $period->copy()->addMonth()->format('Y-m')]) }}">Bulan depan &rsaquo;</a>
        </div>
    </section>

    {{-- Alerts & Setup Notices --}}
    @if (session('success'))
        <div class="ws-alert success" role="status">{{ session('success') }}</div>
    @endif
    @if ($errors->any())
        <div class="ws-alert error" role="alert">{{ $errors->first() }}</div>
    @endif

    @if (! $canManage)
        <section class="ws-setup-notice">
            <strong>Akun belum memiliki akses menyusun jadwal</strong>
            <p>Fitur penyusunan tersedia untuk pengguna dengan assignment aktif pada jabatan bernama “PJ Kasir”. Pastikan assignment berlaku hari ini dan jabatan terhubung ke unit.</p>
            @if ($isAdmin)
                <div class="ws-actions-row">
                    @if (Route::has('users.index'))<a class="ws-btn" href="{{ route('users.index') }}">Atur data pegawai</a>@endif
                    @if (Route::has('position_assignments.index'))<a class="ws-btn" href="{{ route('position_assignments.index') }}">Atur assignment jabatan</a>@endif
                </div>
            @endif
        </section>
    @elseif ($units->isEmpty())
        <section class="ws-setup-notice">
            <strong>Unit belum terpasang pada assignment PJ Kasir</strong>
            <p>Atur Unit pada jabatan PJ Kasir di master jabatan, lalu pastikan assignment pengguna aktif.</p>
            @if ($isAdmin && Route::has('positions.index'))<a class="ws-btn" href="{{ route('positions.index') }}">Buka master jabatan</a>@endif
        </section>
    @elseif ($shifts->isEmpty())
        <section class="ws-setup-notice">
            <strong>Jenis shift belum diatur</strong>
            <p>Administrator perlu menambahkan shift pagi, siang, dan malam beserta jamnya sebelum PJ Kasir dapat menyusun kalender.</p>
            @if ($isAdmin)<a class="ws-btn primary" href="#wsShiftSettings">Atur jam shift</a>@endif
        </section>
    @endif

    {{-- ==================== TAB 1: DASHBOARD & MATRIKS ==================== --}}
    <section id="wsViewMatrix" class="ws-fade-in {{ $initialTab === 'matrix' ? '' : 'ws-hidden' }}" style="display:grid;gap:20px;">
        {{-- 4 KPI Cards --}}
        <div class="ws-kpi-grid">
            <article class="ws-kpi-card">
                <div>
                    <p class="ws-kpi-label">Total Pegawai Aktif</p>
                    <p class="ws-kpi-val">{{ $employees->count() }}</p>
                    <p class="ws-kpi-sub">{{ $unitLabel }} ({{ $period->translatedFormat('F Y') }})</p>
                </div>
                <span class="ws-kpi-icon blue" aria-hidden="true">
                    <svg viewBox="0 0 24 24"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
                </span>
            </article>

            <article class="ws-kpi-card">
                <div>
                    <p class="ws-kpi-label">Total Jam Kerja</p>
                    <p class="ws-kpi-val">{{ $formatHours($totalHoursAll) }}</p>
                    <p class="ws-kpi-sub emerald">Akumulasi {{ $allEntriesCount }} shift terjadwal</p>
                </div>
                <span class="ws-kpi-icon emerald" aria-hidden="true">
                    <svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
                </span>
            </article>

            <article class="ws-kpi-card">
                <div>
                    <p class="ws-kpi-label">Total Shift Malam</p>
                    <p class="ws-kpi-val">{{ $totalNightAll }}</p>
                    <p class="ws-kpi-sub indigo">Penugasan shift malam</p>
                </div>
                <span class="ws-kpi-icon indigo" aria-hidden="true">
                    <svg viewBox="0 0 24 24"><path d="M12 3a6 6 0 0 0 9 9 9 9 0 1 1-9-9Z"/></svg>
                </span>
            </article>

            <article class="ws-kpi-card">
                <div>
                    <p class="ws-kpi-label">Total Hari Libur / Off</p>
                    <p class="ws-kpi-val">{{ $totalOffAll }}</p>
                    <p class="ws-kpi-sub">Hari tanpa shift / kode <strong>L</strong></p>
                </div>
                <span class="ws-kpi-icon amber" aria-hidden="true">
                    <svg viewBox="0 0 24 24"><rect width="18" height="18" x="3" y="4" rx="2"/><line x1="16" x2="16" y1="2" y2="6"/><line x1="8" x2="8" y1="2" y2="6"/><line x1="3" x2="21" y1="10" y2="10"/><path d="m9 16 2 2 4-4"/></svg>
                </span>
            </article>
        </div>

        {{-- Chart & Legend --}}
        <div class="ws-analytics-grid">
            <div class="ws-card ws-card-pad">
                <div class="ws-chart-head">
                    <div>
                        <h2 class="ws-card-title">Perbandingan Beban Kerja Pegawai</h2>
                        <p class="ws-card-desc">Distribusi total <strong>JAM</strong> kerja, hari <strong>LIBU</strong>, dan shift <strong>MALEM</strong> {{ $period->translatedFormat('F Y') }}.</p>
                    </div>
                    <div class="ws-chart-legend">
                        <span><i class="ws-dot" style="background:#3b82f6"></i>Jam</span>
                        <span><i class="ws-dot" style="background:#6366f1"></i>Malem</span>
                        <span><i class="ws-dot" style="background:#94a3b8"></i>Libu</span>
                    </div>
                </div>
                <div class="ws-workload-list">
                    @forelse ($employeeRows as $empRow)
                        @php
                            $jamPct = $maxJam > 0 ? min(100, round(($empRow['jam'] / max($maxJam, 1)) * 100)) : 0;
                            $malemPct = min(100, round(($empRow['malem'] / 12) * 100));
                            $libuPct = min(100, round(($empRow['libu'] / max($period->daysInMonth, 1)) * 100));
                        @endphp
                        <div class="ws-workload-row">
                            <div class="ws-workload-name" title="{{ $empRow['user']->nama }}">{{ $empRow['user']->nama }}</div>
                            <div class="ws-bars-col">
                                <div class="ws-bar-line">
                                    <div class="ws-bar-track"><div class="ws-bar-fill blue" style="width: {{ $jamPct }}%"></div></div>
                                    <span class="ws-bar-val">{{ $formatHours($empRow['jam']) }} jam</span>
                                </div>
                                <div class="ws-bar-subgrid">
                                    <div class="ws-bar-line">
                                        <div class="ws-bar-track thin"><div class="ws-bar-fill indigo" style="width: {{ $malemPct }}%"></div></div>
                                        <span class="ws-bar-val" style="color:#4f46e5;font-weight:600">{{ $empRow['malem'] }} malem</span>
                                    </div>
                                    <div class="ws-bar-line">
                                        <div class="ws-bar-track thin"><div class="ws-bar-fill slate" style="width: {{ $libuPct }}%"></div></div>
                                        <span class="ws-bar-val" style="color:#64748b;font-weight:600">{{ $empRow['libu'] }} libu</span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    @empty
                        <p class="ws-card-desc">Belum ada data pegawai aktif untuk ditampilkan.</p>
                    @endforelse
                </div>
            </div>

            <div class="ws-card ws-card-pad">
                <h2 class="ws-card-title">Keterangan Kode Shift</h2>
                <p class="ws-card-desc">Klik sel pada tabel matriks untuk melihat detail atau mengajukan perubahan shift.</p>
                <div class="ws-legend-list">
                    @foreach ($shifts as $shift)
                        @php($sMeta = $resolveShiftMeta($shift->name, $shift->starts_at, $shift->ends_at))
                        <div class="ws-legend-item {{ $sMeta['tone'] }}">
                            <div class="ws-legend-left">
                                <span class="ws-legend-code {{ $sMeta['tone'] }}">{{ $sMeta['code'] }}</span>
                                <div>
                                    <div class="ws-legend-title">Shift {{ ucfirst(strtolower($shift->name)) }}</div>
                                    <div class="ws-legend-time">{{ substr($shift->starts_at, 0, 5) }} &ndash; {{ substr($shift->ends_at, 0, 5) }}</div>
                                </div>
                            </div>
                            <span class="ws-legend-hours">{{ $formatHours($sMeta['hours']) }} Jam</span>
                        </div>
                    @endforeach
                    <div class="ws-legend-item slate">
                        <div class="ws-legend-left">
                            <span class="ws-legend-code slate">L</span>
                            <div>
                                <div class="ws-legend-title">Libur / Off</div>
                                <div class="ws-legend-time">Tidak bertugas</div>
                            </div>
                        </div>
                        <span class="ws-legend-hours">0 Jam</span>
                    </div>
                    <div class="ws-legend-item cyan">
                        <div class="ws-legend-left">
                            <span class="ws-legend-code cyan">*</span>
                            <div>
                                <div class="ws-legend-title">Perubahan / Darurat</div>
                                <div class="ws-legend-time">Izin / Cuti / Sakit / Pengganti</div>
                            </div>
                        </div>
                        <span class="ws-legend-hours" style="color:#0e7490">Penanda</span>
                    </div>
                </div>
            </div>
        </div>

        {{-- Matriks Jadwal Shift --}}
        <div class="ws-card">
            <div class="ws-matrix-toolbar">
                <div>
                    <h2 class="ws-card-title" style="font-size:16px">Matriks Jadwal Shift &mdash; {{ $period->translatedFormat('F Y') }}</h2>
                    <div class="ws-matrix-legend-mini">
                        <span><i class="ws-swatch rose"></i>Minggu</span>
                        <span><i class="ws-swatch amber"></i>Sabtu</span>
                    </div>
                </div>
                <div class="ws-matrix-actions">
                    <div class="ws-search-box">
                        <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/></svg>
                        <input type="search" id="wsMatrixSearch" placeholder="Cari nama pegawai..." aria-label="Cari nama pegawai">
                    </div>
                    <button type="button" id="wsToggleWeekend" class="ws-btn amber">
                        <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="4"/><path d="M12 2v2m0 16v2M4.93 4.93l1.41 1.41m11.32 11.32 1.41 1.41M2 12h2m16 0h2M6.34 17.66l-1.41 1.41M19.07 4.93l-1.41 1.41"/></svg>
                        <span>Highlight Akhir Pekan</span>
                    </button>
                    <button type="button" id="wsExportCsv" class="ws-btn primary">
                        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" x2="12" y1="15" y2="3"/></svg>
                        <span>Export CSV</span>
                    </button>
                </div>
            </div>

            <div class="ws-matrix-scroll">
                <table id="wsMatrixTable" class="ws-matrix-table is-highlight">
                    <thead>
                        <tr>
                            <th rowspan="2" class="ws-sticky-left">
                                <div style="color:#2563eb;font-size:10px;text-transform:uppercase;letter-spacing:.06em">{{ $period->translatedFormat('F Y') }}</div>
                                <div style="font-size:12px;font-weight:800;margin-top:2px">NAMA</div>
                            </th>
                            @foreach ($daysHeader as $dh)
                                <th class="{{ $dh['type'] === 'sun' ? 'col-holiday-head' : ($dh['type'] === 'sat' ? 'col-sat-head' : '') }}">{{ $dh['day'] }}</th>
                            @endforeach
                            <th rowspan="2" class="ws-sticky-right-jam">JAM</th>
                            <th rowspan="2" class="ws-sticky-right-libu">LIBU</th>
                            <th rowspan="2" class="ws-sticky-right-malem">MALEM</th>
                        </tr>
                        <tr>
                            @foreach ($daysHeader as $dh)
                                <th class="{{ $dh['type'] === 'sun' ? 'col-holiday-head' : ($dh['type'] === 'sat' ? 'col-sat-head' : '') }}">{{ $dh['num'] }}</th>
                            @endforeach
                        </tr>
                    </thead>
                    <tbody id="wsMatrixBody">
                        @forelse ($employeeRows as $empRow)
                            <tr class="ws-matrix-row" data-name="{{ mb_strtolower($empRow['user']->nama) }}">
                                <td class="ws-sticky-left">{{ $empRow['user']->nama }}</td>
                                @foreach ($daysHeader as $dh)
                                    @php($cell = $empRow['cells'][$dh['date']] ?? null)
                                    @php($colCls = $dh['type'] === 'sun' ? 'col-holiday-cell' : ($dh['type'] === 'sat' ? 'col-sat-cell' : ''))
                                    <td class="ws-cell-wrap {{ $colCls }}">
                                        @if ($cell)
                                            @php($entry = $cell['entry'])
                                            @php($sch = $cell['schedule'])
                                            @php($cellPayload = [
                                                'employee' => $empRow['user']->nama,
                                                'userId' => $empRow['user']->id,
                                                'unitId' => $sch->unit_id,
                                                'dateLabel' => $dh['label'],
                                                'shiftName' => $entry->shiftType?->name ?? 'Shift',
                                                'time' => substr($entry->starts_at, 0, 5) . ' - ' . substr($entry->ends_at, 0, 5),
                                                'note' => $entry->note ?? '',
                                                'status' => $sch->status,
                                                'entryId' => $entry->id,
                                                'changeAction' => route('work-shifts.change', $entry->id),
                                                'editUrl' => route('work-shifts.create', ['month' => $month, 'unit_id' => $sch->unit_id]),
                                                'canEditDraft' => in_array($sch->status, ['draft', 'revision'], true) && ($sch->created_by === auth()->id() || $isAdmin),
                                                'canRequestChange' => $sch->status === 'approved' && ($sch->created_by === auth()->id() || $isAdmin),
                                                'changeInfo' => $cell['changeSummary'] ? (ucfirst($cell['changeSummary']->reason_type) . ' (' . $cell['changeSummary']->status . ')') : '',
                                            ])
                                            <button type="button"
                                                class="ws-cell-btn {{ $cell['meta']['cellClass'] }} {{ $cell['hasChange'] ? 'has-change' : '' }}"
                                                data-ws-cell='@json($cellPayload)'
                                                data-code="{{ $cell['meta']['code'] }}{{ $cell['hasChange'] ? '*' : '' }}"
                                                title="{{ $empRow['user']->nama }} · {{ $dh['label'] }} · {{ $entry->shiftType?->name }}"
                                            >{{ $cell['meta']['code'] }}</button>
                                        @else
                                            <span class="ws-cell-btn shift-l" style="cursor:default" data-code="L" title="{{ $empRow['user']->nama }} · {{ $dh['label'] }} · Libur / Off">L</span>
                                        @endif
                                    </td>
                                @endforeach
                                <td class="ws-sticky-right-jam" style="font-weight:800;color:#0f172a">{{ $formatHours($empRow['jam']) }}</td>
                                <td class="ws-sticky-right-libu" style="font-weight:600;color:#64748b">{{ $empRow['libu'] }}</td>
                                <td class="ws-sticky-right-malem" style="font-weight:700;color:#4f46e5">{{ $empRow['malem'] }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="{{ count($daysHeader) + 4 }}" style="padding:28px;text-align:center;color:#94a3b8;">
                                    Belum ada data pegawai atau jadwal untuk periode ini.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="ws-matrix-foot">
                <span>Tips: Klik sel shift yang terisi untuk melihat rincian penugasan, mengedit draft, atau mengajukan perubahan ketidakhadiran/pengganti.</span>
                <strong>Data sinkron langsung dari jadwal tersimpan</strong>
            </div>
        </div>

        {{-- Daftar Paket Jadwal & Status Validasi --}}
        @if ($schedules->isNotEmpty())
            <div class="ws-card ws-card-pad">
                <h2 class="ws-card-title" style="margin-bottom:12px">Status Jadwal &amp; Validasi ({{ $period->translatedFormat('F Y') }})</h2>
                <div class="ws-schedule-list">
                    @foreach ($schedules as $schedule)
                        <article class="ws-schedule-card">
                            <div>
                                <div class="ws-schedule-meta">
                                    <strong style="font-size:14px;color:#0f172a">{{ $schedule->unit?->nama_unit }}</strong>
                                    <span class="ws-status status-{{ $schedule->status }}">{{ $statusLabels[$schedule->status] ?? ucfirst($schedule->status) }}</span>
                                </div>
                                <div style="margin-top:4px;font-size:12px;color:#64748b">
                                    Disusun oleh <strong>{{ $schedule->creator?->nama ?? '—' }}</strong> &bull; {{ $schedule->entries->count() }} penugasan
                                </div>
                                @if ($schedule->decision_note)
                                    <div style="margin-top:4px;font-size:12px;color:#b45309">Catatan validator: {{ $schedule->decision_note }}</div>
                                @endif
                            </div>
                            <div class="ws-actions-row">
                                @if (in_array($schedule->status, ['draft', 'revision'], true) && ($schedule->created_by === auth()->id() || $isAdmin))
                                    <a class="ws-btn" href="{{ route('work-shifts.create', ['month' => $month, 'unit_id' => $schedule->unit_id]) }}">Edit draft</a>
                                    <form method="post" action="{{ route('work-shifts.submit', $schedule) }}">
                                        @csrf
                                        <button class="ws-btn primary" type="submit">Ajukan Validasi</button>
                                    </form>
                                @endif
                                @if ($schedule->status === 'pending' && $canApprove && ($isAdmin || in_array($schedule->approver_assignment_id, $assignment ? [$assignment->id] : auth()->user()->assignments->pluck('id')->all())))
                                    <form method="post" action="{{ route('work-shifts.decide', $schedule) }}">
                                        @csrf
                                        <input type="hidden" name="decision" value="approved">
                                        <button class="ws-btn success" type="submit">Setujui</button>
                                    </form>
                                    <form method="post" action="{{ route('work-shifts.decide', $schedule) }}">
                                        @csrf
                                        <input type="hidden" name="decision" value="revision">
                                        <input class="ws-inline-note" name="note" required placeholder="Catatan revisi">
                                        <button class="ws-btn amber" type="submit">Minta revisi</button>
                                    </form>
                                    <form method="post" action="{{ route('work-shifts.decide', $schedule) }}">
                                        @csrf
                                        <input type="hidden" name="decision" value="rejected">
                                        <input class="ws-inline-note" name="note" required placeholder="Alasan penolakan">
                                        <button class="ws-btn danger" type="submit">Tolak</button>
                                    </form>
                                @endif
                            </div>
                        </article>
                    @endforeach
                </div>
            </div>
        @endif

        {{-- Antrean Perubahan Ketidakhadiran --}}
        @if ($changes->isNotEmpty())
            <div class="ws-card ws-card-pad">
                <h2 class="ws-card-title" style="margin-bottom:12px">Perubahan Ketidakhadiran (Izin &bull; Cuti &bull; Sakit)</h2>
                <div class="ws-schedule-list">
                    @foreach ($changes as $change)
                        <article class="ws-change-card">
                            <div>
                                <div class="ws-schedule-meta">
                                    <strong style="font-size:13.5px;color:#0f172a">{{ ucfirst($change->reason_type) }} &middot; {{ $change->absentUser?->nama }}</strong>
                                    <span class="ws-status status-{{ $change->status }}">{{ $statusLabels[$change->status] ?? ucfirst($change->status) }}</span>
                                    @if ($change->is_emergency)
                                        <span class="ws-status status-rejected">Darurat</span>
                                    @endif
                                </div>
                                <div style="margin-top:4px;font-size:12px;color:#64748b">
                                    {{ $change->entry?->shift_date?->format('d/m/Y') }} &bull; {{ $change->entry?->shiftType?->name }} &bull; {{ $change->schedule?->unit?->nama_unit }}
                                    &bull; Pengganti: <strong>{{ $change->substitute?->nama ?? 'Belum ditentukan' }}</strong>
                                </div>
                                @if ($change->reason_note)
                                    <div style="margin-top:3px;font-size:12px;color:#475569">Keterangan: {{ $change->reason_note }}</div>
                                @endif
                                @if ($change->decision_note)
                                    <div style="margin-top:3px;font-size:12px;color:#b45309">Catatan validator: {{ $change->decision_note }}</div>
                                @endif
                            </div>
                            @if ($change->status === 'pending' && $canApprove && ($isAdmin || $change->approver_assignment_id === $assignment?->id || auth()->user()->assignments->contains('id', $change->approver_assignment_id)))
                                <div class="ws-actions-row">
                                    <form method="post" action="{{ route('work-shifts.change.decide', $change) }}">
                                        @csrf
                                        <input type="hidden" name="decision" value="approved">
                                        <button class="ws-btn success" type="submit">Setujui</button>
                                    </form>
                                    <form method="post" action="{{ route('work-shifts.change.decide', $change) }}">
                                        @csrf
                                        <input type="hidden" name="decision" value="revision">
                                        <input class="ws-inline-note" name="note" required placeholder="Catatan revisi">
                                        <button class="ws-btn amber" type="submit">Minta revisi</button>
                                    </form>
                                    <form method="post" action="{{ route('work-shifts.change.decide', $change) }}">
                                        @csrf
                                        <input type="hidden" name="decision" value="rejected">
                                        <input class="ws-inline-note" name="note" required placeholder="Alasan penolakan">
                                        <button class="ws-btn danger" type="submit">Tolak</button>
                                    </form>
                                </div>
                            @endif
                        </article>
                    @endforeach
                </div>
            </div>
        @endif

        {{-- Pengaturan Jam Shift (Admin Only) --}}
        @if ($isAdmin)
            <div class="ws-card ws-card-pad" id="wsShiftSettings">
                <h2 class="ws-card-title">Konfigurasi Jam Shift</h2>
                <p class="ws-card-desc" style="margin-bottom:10px">Atur nama dan jam operasional shift yang dipakai saat menyusun jadwal.</p>
                @foreach ($shiftTypes as $shift)
                    <form class="ws-shift-form" method="post" action="{{ route('work-shifts.types.save') }}">
                        @csrf
                        <input type="hidden" name="id" value="{{ $shift->id }}">
                        <label>Nama Shift<input name="name" value="{{ $shift->name }}" required maxlength="80"></label>
                        <label>Jam Mulai<input type="time" name="starts_at" value="{{ substr($shift->starts_at, 0, 5) }}" required></label>
                        <label>Jam Selesai<input type="time" name="ends_at" value="{{ substr($shift->ends_at, 0, 5) }}" required></label>
                        <label class="ws-check-inline"><input type="checkbox" name="is_active" value="1" @checked($shift->is_active)> Aktif</label>
                        <button class="ws-btn" type="submit">Simpan</button>
                    </form>
                @endforeach
                <form class="ws-shift-form" method="post" action="{{ route('work-shifts.types.save') }}" style="border-bottom:0;padding-bottom:0">
                    @csrf
                    <label>Tambah Shift Baru<input name="name" placeholder="Contoh: Pagi / Siang / Malam" required maxlength="80"></label>
                    <label>Jam Mulai<input type="time" name="starts_at" required></label>
                    <label>Jam Selesai<input type="time" name="ends_at" required></label>
                    <input type="hidden" name="is_active" value="1">
                    <button class="ws-btn primary" type="submit">+ Tambah Shift</button>
                </form>
            </div>
        @endif
    </section>

    {{-- ==================== TAB 2: SUSUN JADWAL SHIFT (1-KLIK TANPA DROPDOWN) ==================== --}}
    @if ($canManage && $units->isNotEmpty() && $shifts->isNotEmpty())
        <section id="wsViewForm" class="ws-fade-in {{ $initialTab === 'form' ? '' : 'ws-hidden' }}" style="display:grid;gap:16px;">
            <div class="ws-smart-banner">
                <div class="ws-smart-banner-left">
                    <span class="ws-smart-bolt" aria-hidden="true">
                        <svg viewBox="0 0 24 24"><polygon points="13 2 3 14 12 14 11 22 21 10 12 10 13 2"/></svg>
                    </span>
                    <div>
                        <h2>Mode Input Cepat 1-Klik ({{ $period->translatedFormat('F Y') }})</h2>
                        <p>Tidak perlu buka dropdown! Klik tombol <strong>Shift</strong>, pilih 1 atau beberapa <strong>Avatar Pegawai</strong> sekaligus, lalu tekan <strong>Simpan Draft Jadwal</strong>.</p>
                    </div>
                </div>
                <button type="button" class="ws-btn" data-ws-tab="matrix">Lihat Matriks &rarr;</button>
            </div>

            <div class="ws-card">
                <form method="post" action="{{ route('work-shifts.store') }}" id="wsInlineForm">
                    @csrf
                    <input type="hidden" name="month" value="{{ $month }}">
                    @if ($units->count() > 1)
                        <div style="padding:14px 22px;border-bottom:1px solid #f1f5f9;background:#fcfdff">
                            <label style="display:grid;gap:5px;max-width:320px;font-size:12px;font-weight:700;color:#475569">
                                Unit Jadwal
                                <select name="unit_id" id="wsSmartUnitSelect" style="height:40px;padding:0 12px;border:1px solid #e2e8f0;border-radius:11px;background:#fff">
                                    @foreach ($units as $u)
                                        <option value="{{ $u->id }}" @selected($defaultUnitId === $u->id)>{{ $u->nama_unit }}</option>
                                    @endforeach
                                </select>
                            </label>
                        </div>
                    @else
                        <input type="hidden" name="unit_id" id="wsSmartUnitSelect" value="{{ $defaultUnitId }}">
                    @endif

                    <div id="wsHiddenEntries"></div>
                    <div id="wsSmartRowsContainer" class="ws-smart-rows"></div>

                    <div class="ws-smart-addbar">
                        <button type="button" class="ws-add-dashed-btn" id="wsAddSmartRow">
                            <span>+ Tambah baris tanggal</span>
                            <small>(otomatis +1 hari)</small>
                        </button>
                        <span style="font-size:12px;color:#64748b">Tips: Anda dapat mengaktifkan lebih dari 1 pegawai pada satu baris shift.</span>
                    </div>

                    <div class="ws-smart-footer">
                        <div class="ws-smart-stats">
                            <div><span class="lbl">Total baris:</span><strong id="wsSummaryRowCount" style="color:#fff">0</strong></div>
                            <span class="sep"></span>
                            <div><span class="lbl">Total penugasan pegawai:</span><strong id="wsSummaryEmpCount" style="color:#38bdf8">0</strong></div>
                            <span class="sep"></span>
                            <div><span class="lbl">Estimasi total jam kerja:</span><strong id="wsSummaryHourCount" style="color:#34d399">0 jam</strong></div>
                        </div>
                        <div class="ws-actions-row">
                            <button type="button" class="ws-btn-dark-ghost" id="wsResetSmartForm">Batal / Reset</button>
                            <button type="submit" class="ws-btn primary">Simpan Draft Jadwal</button>
                        </div>
                    </div>
                </form>
            </div>
        </section>
    @endif

    {{-- ==================== TAB 3: KALENDER BULANAN ==================== --}}
    <section id="wsViewCalendar" class="ws-fade-in ws-hidden">
        <div class="ws-card">
            <div class="ws-matrix-toolbar">
                <div>
                    <h2 class="ws-card-title" style="font-size:17px">Kalender Jadwal Shift &mdash; {{ $period->translatedFormat('F Y') }}</h2>
                    <p class="ws-card-desc">Tampilan kalender bulanan seluruh penugasan shift yang tercatat.</p>
                </div>
                <div class="ws-actions-row">
                    @if ($canManage && $units->isNotEmpty() && $shifts->isNotEmpty())
                        <button type="button" class="ws-btn primary" data-ws-tab="form">+ Susun Jadwal</button>
                    @endif
                </div>
            </div>
            <div class="ws-matrix-scroll">
                <div class="ws-cal-header" style="min-width:720px">
                    <div>Sen</div><div>Sel</div><div>Rab</div><div>Kam</div><div>Jum</div><div>Sab</div><div class="sun">Min</div>
                </div>
                <div class="ws-cal-grid">
                    @php($offset = $period->dayOfWeekIso - 1)
                    @for ($blank = 0; $blank < $offset; $blank++)
                        <div class="ws-cal-day empty"></div>
                    @endfor
                    @for ($day = 1; $day <= $period->daysInMonth; $day++)
                        @php($dateObj = $period->copy()->day($day))
                        @php($dateStr = $dateObj->toDateString())
                        @php($dayCount = 0)
                        <div class="ws-cal-day">
                            <div class="ws-cal-num">
                                <span>{{ $day }}</span>
                            </div>
                            @php($dayEntries = $schedules->flatMap(fn ($sch) => $sch->entries->filter(fn ($e) => $e->shift_date?->toDateString() === $dateStr)))
                            @php($dayGrouped = $dayEntries->groupBy(fn ($e) => $e->shiftType?->name ?? 'Shift'))
                            @foreach ($dayGrouped as $shiftName => $entriesByShift)
                                @php($firstEntry = $entriesByShift->first())
                                @php($cMeta = $resolveShiftMeta($shiftName, $firstEntry?->starts_at, $firstEntry?->ends_at))
                                @php($pillTone = match($cMeta['tone']) { 'blue' => 'blue', 'amber' => 'amber', 'indigo' => 'indigo', default => 'purple' })
                                @php($namesList = $entriesByShift->map(fn ($e) => $e->user?->nama ?? 'Belum terisi')->filter()->values()->all())
                                <div class="ws-cal-pill {{ $pillTone }}" title="{{ $shiftName }} ({{ substr($firstEntry?->starts_at ?? '', 0, 5) }}-{{ substr($firstEntry?->ends_at ?? '', 0, 5) }}): {{ implode(', ', $namesList) }}">
                                    <strong>{{ $shiftName }}:</strong> {{ implode(', ', $namesList) }}
                                </div>
                            @endforeach
                        </div>
                    @endfor
                </div>
            </div>
        </div>
    </section>
</main>

{{-- Cell Detail Popover --}}
<div id="wsCellPopover" class="ws-popover" hidden>
    <div style="display:flex;justify-content:space-between;align-items:flex-start;gap:8px;padding-bottom:8px;border-bottom:1px solid #f1f5f9;margin-bottom:8px">
        <div>
            <strong id="wsPopEmp" style="display:block;font-size:13px;color:#0f172a"></strong>
            <small id="wsPopDate" style="font-size:11px;color:#64748b"></small>
        </div>
        <button type="button" id="wsPopClose" style="border:0;background:transparent;font-size:16px;color:#94a3b8;cursor:pointer;line-height:1">&times;</button>
    </div>
    <div style="display:grid;gap:5px;font-size:12px;color:#334155">
        <div>Shift: <strong id="wsPopShift"></strong> (<span id="wsPopTime"></span>)</div>
        <div id="wsPopNoteRow" style="color:#64748b"></div>
        <div id="wsPopChangeRow" style="color:#0e7490;font-weight:700"></div>
    </div>
    <div id="wsPopActions" style="margin-top:10px;padding-top:9px;border-top:1px solid #f1f5f9;display:flex;gap:6px;flex-wrap:wrap"></div>
</div>

{{-- Modal Perubahan Ketidakhadiran / Pengganti --}}
<div id="wsChangeModal" class="ws-modal-backdrop" role="dialog" aria-modal="true" aria-labelledby="wsChangeModalTitle">
    <div class="ws-modal">
        <div class="ws-modal-head">
            <div>
                <h3 id="wsChangeModalTitle">Ajukan Perubahan Shift</h3>
                <p id="wsChangeModalSub" style="margin:3px 0 0;font-size:12px;color:#64748b"></p>
            </div>
            <button type="button" data-close-ws-change style="border:0;background:#e2e8f0;width:30px;height:30px;border-radius:8px;font-size:16px;cursor:pointer">&times;</button>
        </div>
        <form id="wsChangeForm" method="post" action="">
            @csrf
            <div class="ws-modal-body">
                <label>Alasan Ketidakhadiran
                    <select name="reason_type" required>
                        <option value="izin">Izin</option>
                        <option value="cuti">Cuti</option>
                        <option value="sakit">Sakit</option>
                    </select>
                </label>
                <label>Pegawai Pengganti (Opsional)
                    <select name="substitute_user_id" id="wsSubstituteSelect">
                        <option value="">Belum ada pengganti</option>
                        @foreach ($users as $candidate)
                            <option value="{{ $candidate->id }}" data-unit="{{ $candidate->unit_id }}">{{ $candidate->nama }}</option>
                        @endforeach
                    </select>
                </label>
                <label>Catatan Keterangan
                    <textarea name="reason_note" rows="3" maxlength="2000" placeholder="Keterangan singkat alasan atau pengganti..."></textarea>
                </label>
                <label style="display:flex;align-items:center;gap:8px;cursor:pointer">
                    <input type="checkbox" name="is_emergency" value="1" style="width:auto">
                    <span>Tandai sebagai perubahan darurat (mendadak)</span>
                </label>
            </div>
            <div class="ws-modal-foot">
                <button type="button" class="ws-btn" data-close-ws-change>Batal</button>
                <button type="submit" class="ws-btn primary">Ajukan Perubahan</button>
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const app = document.getElementById('wsApp');
    if (!app) return;

    // Tab switching
    const views = {
        matrix: document.getElementById('wsViewMatrix'),
        form: document.getElementById('wsViewForm'),
        calendar: document.getElementById('wsViewCalendar'),
    };
    const setTab = (tab) => {
        Object.entries(views).forEach(([key, el]) => {
            if (!el) return;
            el.classList.toggle('ws-hidden', key !== tab);
        });
        document.querySelectorAll('.ws-tabs .ws-tab-btn').forEach((btn) => {
            btn.classList.toggle('is-active', btn.dataset.wsTab === tab);
        });
    };
    document.addEventListener('click', (event) => {
        const tabBtn = event.target.closest('[data-ws-tab]');
        if (tabBtn) {
            setTab(tabBtn.dataset.wsTab);
        }
    });

    // Search matrix
    const searchInput = document.getElementById('wsMatrixSearch');
    const matrixRows = Array.from(document.querySelectorAll('.ws-matrix-row'));
    searchInput?.addEventListener('input', () => {
        const q = searchInput.value.trim().toLowerCase();
        matrixRows.forEach((row) => {
            row.classList.toggle('ws-hidden', Boolean(q && !(row.dataset.name || '').includes(q)));
        });
    });

    // Toggle weekend highlight
    const matrixTable = document.getElementById('wsMatrixTable');
    const weekendBtn = document.getElementById('wsToggleWeekend');
    weekendBtn?.addEventListener('click', () => {
        const on = matrixTable?.classList.toggle('is-highlight');
        weekendBtn.classList.toggle('amber', Boolean(on));
    });

    // Export CSV
    document.getElementById('wsExportCsv')?.addEventListener('click', () => {
        const headDates = Array.from(document.querySelectorAll('#wsMatrixTable thead tr:nth-child(2) th'))
            .map((th) => th.textContent.trim());
        const headers = ['NAMA', ...headDates, 'JAM', 'LIBU', 'MALEM'];
        const rows = matrixRows
            .filter((row) => !row.classList.contains('ws-hidden'))
            .map((row) => {
                const name = row.querySelector('td.ws-sticky-left')?.textContent.trim() || '';
                const cells = Array.from(row.querySelectorAll('td.ws-cell-wrap [data-code]'))
                    .map((el) => el.dataset.code || '');
                const jam = row.querySelector('.ws-sticky-right-jam')?.textContent.trim() || '0';
                const libu = row.querySelector('.ws-sticky-right-libu')?.textContent.trim() || '0';
                const malem = row.querySelector('.ws-sticky-right-malem')?.textContent.trim() || '0';
                return [name, ...cells, jam, libu, malem]
                    .map((v) => `"${String(v).replace(/"/g, '""')}"`)
                    .join(',');
            });
        const csv = [headers.join(','), ...rows].join('\n');
        const blob = new Blob([csv], { type: 'text/csv;charset=utf-8;' });
        const url = URL.createObjectURL(blob);
        const a = document.createElement('a');
        a.href = url;
        a.download = `jadwal-shift-${app.dataset.month || 'periode'}.csv`;
        document.body.append(a);
        a.click();
        a.remove();
        URL.revokeObjectURL(url);
    });

    // Popover & Change Modal
    const popover = document.getElementById('wsCellPopover');
    const changeModal = document.getElementById('wsChangeModal');
    const changeForm = document.getElementById('wsChangeForm');
    const subSelect = document.getElementById('wsSubstituteSelect');
    const closePopover = () => { if (popover) popover.hidden = true; };
    const closeChangeModal = () => changeModal?.classList.remove('is-open');

    document.addEventListener('click', (event) => {
        const cellBtn = event.target.closest('[data-ws-cell]');
        if (cellBtn && popover) {
            event.stopPropagation();
            let info = {};
            try { info = JSON.parse(cellBtn.dataset.wsCell || '{}'); } catch (_) { return; }

            document.getElementById('wsPopEmp').textContent = info.employee || '';
            document.getElementById('wsPopDate').textContent = info.dateLabel || '';
            document.getElementById('wsPopShift').textContent = info.shiftName || 'Shift';
            document.getElementById('wsPopTime').textContent = info.time || '';
            const noteRow = document.getElementById('wsPopNoteRow');
            noteRow.textContent = info.note ? `Catatan: ${info.note}` : '';
            const chgRow = document.getElementById('wsPopChangeRow');
            chgRow.textContent = info.changeInfo ? `Perubahan: ${info.changeInfo}` : '';

            const actBox = document.getElementById('wsPopActions');
            actBox.replaceChildren();
            if (info.canEditDraft) {
                const a = document.createElement('a');
                a.href = info.editUrl;
                a.className = 'ws-btn primary';
                a.style.height = '32px';
                a.textContent = 'Edit Draft Jadwal';
                actBox.append(a);
            }
            if (info.canRequestChange) {
                const btn = document.createElement('button');
                btn.type = 'button';
                btn.className = 'ws-btn amber';
                btn.style.height = '32px';
                btn.textContent = 'Ajukan Izin / Pengganti';
                btn.addEventListener('click', () => {
                    closePopover();
                    if (!changeModal || !changeForm) return;
                    changeForm.action = info.changeAction;
                    document.getElementById('wsChangeModalSub').textContent = `${info.employee} · ${info.dateLabel} · ${info.shiftName}`;
                    if (subSelect) {
                        Array.from(subSelect.options).forEach((opt) => {
                            if (!opt.value) return;
                            opt.hidden = (opt.value === info.userId) || (info.unitId && opt.dataset.unit !== info.unitId);
                        });
                        subSelect.value = '';
                    }
                    changeModal.classList.add('is-open');
                });
                actBox.append(btn);
            }
            actBox.hidden = actBox.children.length === 0;

            popover.hidden = false;
            const rect = cellBtn.getBoundingClientRect();
            const top = (rect.bottom + 8 + 180 > window.innerHeight) ? Math.max(10, rect.top - 175) : rect.bottom + 8;
            const left = Math.min(Math.max(12, rect.left - 80), window.innerWidth - 270);
            popover.style.top = `${top}px`;
            popover.style.left = `${left}px`;
            return;
        }

        if (event.target.closest('#wsPopClose') || (popover && !popover.hidden && !popover.contains(event.target))) {
            closePopover();
        }
        if (event.target.closest('[data-close-ws-change]') || event.target === changeModal) {
            closeChangeModal();
        }
    });

    // Smart 1-Click Shift Composer
    const smartContainer = document.getElementById('wsSmartRowsContainer');
    const smartForm = document.getElementById('wsInlineForm');
    const hiddenEntriesBox = document.getElementById('wsHiddenEntries');
    const unitField = document.getElementById('wsSmartUnitSelect');
    if (smartContainer && smartForm && hiddenEntriesBox) {
        const SHIFTS_CATALOG = @json($smartShiftCatalog);
        const USERS_CATALOG = @json($smartUserCatalog);
        const INITIAL_SMART = @json($smartInitialRows);
        const PERIOD_MIN = '{{ $period->format('Y-m-01') }}';
        const PERIOD_MAX = '{{ $period->copy()->endOfMonth()->format('Y-m-d') }}';
        const TODAY_ISO = '{{ now()->betweenIncluded($period, $period->copy()->endOfMonth()) ? now()->toDateString() : $period->format('Y-m-01') }}';
        const TOMORROW_ISO = '{{ now()->betweenIncluded($period, $period->copy()->endOfMonth()) ? min(now()->copy()->addDay()->toDateString(), $period->copy()->endOfMonth()->toDateString()) : $period->copy()->addDay()->format('Y-m-d') }}';

        let toastBox = document.getElementById('wsToastBox');
        if (!toastBox) {
            toastBox = document.createElement('div');
            toastBox.id = 'wsToastBox';
            toastBox.className = 'ws-toast-box';
            document.body.append(toastBox);
        }
        const notify = (msg, type = 'info') => {
            const el = document.createElement('div');
            el.className = `ws-toast ${type}`;
            el.textContent = msg;
            toastBox.append(el);
            window.setTimeout(() => el.remove(), 3200);
        };

        const addDaysIso = (iso, delta) => {
            const d = new Date(`${iso}T00:00:00`);
            d.setDate(d.getDate() + delta);
            const y = d.getFullYear();
            const m = String(d.getMonth() + 1).padStart(2, '0');
            const day = String(d.getDate()).padStart(2, '0');
            const res = `${y}-${m}-${day}`;
            return res > PERIOD_MAX ? PERIOD_MAX : (res < PERIOD_MIN ? PERIOD_MIN : res);
        };

        const esc = (s) => String(s ?? '').replace(/[&<>"']/g, (c) => ({
            '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'
        }[c]));

        let rowSeq = 0;
        const normalizeAssignments = (rawAssignments, fallbackShiftId, fallbackEmployees) => {
            const out = {};
            if (rawAssignments && typeof rawAssignments === 'object' && !Array.isArray(rawAssignments)) {
                Object.keys(rawAssignments).forEach((sid) => {
                    const list = Array.isArray(rawAssignments[sid]) ? [...new Set(rawAssignments[sid])] : [];
                    if (list.length) out[sid] = list;
                });
            } else if (fallbackShiftId && Array.isArray(fallbackEmployees) && fallbackEmployees.length) {
                out[fallbackShiftId] = [...new Set(fallbackEmployees)];
            }
            return out;
        };

        let smartRows = INITIAL_SMART.map((r) => {
            const firstShift = r.activeShiftId || r.shiftTypeId || (SHIFTS_CATALOG[0]?.id || '');
            return {
                id: ++rowSeq,
                date: r.date || PERIOD_MIN,
                activeShiftId: firstShift,
                assignments: normalizeAssignments(r.assignments, firstShift, r.employees),
                note: r.note || '',
            };
        });

        const visibleEmployees = () => {
            const unitVal = unitField?.value;
            if (!unitVal) return USERS_CATALOG;
            const filtered = USERS_CATALOG.filter((u) => !u.unitId || String(u.unitId) === String(unitVal));
            return filtered.length ? filtered : USERS_CATALOG;
        };

        const updateSummary = () => {
            let totalEmp = 0;
            let totalHours = 0;
            smartRows.forEach((r) => {
                Object.keys(r.assignments || {}).forEach((sid) => {
                    const list = r.assignments[sid] || [];
                    if (!list.length) return;
                    const shiftObj = SHIFTS_CATALOG.find((s) => s.id === sid);
                    const hrs = Number(shiftObj?.hours || 0);
                    totalEmp += list.length;
                    totalHours += list.length * hrs;
                });
            });
            const rEl = document.getElementById('wsSummaryRowCount');
            const eEl = document.getElementById('wsSummaryEmpCount');
            const hEl = document.getElementById('wsSummaryHourCount');
            if (rEl) rEl.textContent = String(smartRows.length);
            if (eEl) eEl.textContent = String(totalEmp);
            if (hEl) hEl.textContent = `${Number.isInteger(totalHours) ? totalHours : totalHours.toFixed(1)} jam`;
        };

        const renderSmartRows = () => {
            const emps = visibleEmployees();
            smartContainer.innerHTML = smartRows.map((row, idx) => {
                const activeShiftId = row.activeShiftId || (SHIFTS_CATALOG[0]?.id || '');
                const activeList = row.assignments[activeShiftId] || [];

                const shiftPills = SHIFTS_CATALOG.map((s) => {
                    const active = activeShiftId === s.id;
                    const count = (row.assignments[s.id] || []).length;
                    const countBadge = count > 0 ? `<em class="ws-shift-pill-count">${count}</em>` : '';
                    return `<button type="button" data-smart-shift="${s.id}" data-row-id="${row.id}" class="ws-shift-pill ${esc(s.tone)} ${active ? 'is-active' : ''}">${countBadge}<strong>${esc(s.name)}</strong><span>${esc(s.time)}</span></button>`;
                }).join('');

                const empChips = emps.map((emp) => {
                    const selected = activeList.includes(emp.id);
                    const checkSvg = selected ? '<svg class="ws-emp-check" viewBox="0 0 24 24"><polyline points="20 6 9 17 4 12"/></svg>' : '';
                    return `<button type="button" data-smart-emp="${emp.id}" data-row-id="${row.id}" class="ws-emp-chip ${selected ? 'is-selected' : ''}"><span class="ws-emp-avatar" style="background:${esc(emp.color)}">${esc(emp.initials)}</span><span>${esc(emp.name)}</span>${checkSvg}</button>`;
                }).join('');

                const assignedSummaryItems = SHIFTS_CATALOG.map((s) => {
                    const ids = row.assignments[s.id] || [];
                    if (!ids.length) return '';
                    const names = ids.map((uid) => USERS_CATALOG.find((u) => u.id === uid)?.name || uid).join(', ');
                    return `<span class="ws-assigned-badge ${esc(s.tone)}"><strong>${esc(s.name)}:</strong> ${esc(names)}</span>`;
                }).filter(Boolean).join('');

                const assignedSummaryHtml = assignedSummaryItems
                    ? `<div class="ws-smart-assigned-summary">${assignedSummaryItems}</div>`
                    : '';

                return `
                    <div class="ws-smart-row" data-smart-row="${row.id}">
                        <div class="ws-smart-row-head">
                            <div class="ws-smart-date-group">
                                <span class="ws-row-num">#${idx + 1}</span>
                                <input type="date" class="ws-smart-date-input" data-smart-date="${row.id}" value="${esc(row.date)}" min="${PERIOD_MIN}" max="${PERIOD_MAX}">
                                <div class="ws-quick-dates">
                                    <button type="button" class="ws-quick-btn" data-smart-quick="today" data-row-id="${row.id}">Hari Ini</button>
                                    <button type="button" class="ws-quick-btn" data-smart-quick="tomorrow" data-row-id="${row.id}">Besok</button>
                                    <button type="button" class="ws-quick-btn plus" data-smart-quick="plus1" data-row-id="${row.id}">+1 Hari</button>
                                </div>
                            </div>
                            <button type="button" class="ws-btn danger" data-smart-remove="${row.id}">Hapus</button>
                        </div>
                        <div class="ws-smart-controls">
                            <div>
                                <p class="ws-smart-label">1. Pilih Shift (1-Klik)</p>
                                <div class="ws-shift-pills">${shiftPills}</div>
                            </div>
                            <div>
                                <p class="ws-smart-label">2. Pilih Pegawai (Bisa Multi-Pilih)</p>
                                <div class="ws-emp-chips">${empChips || '<span style="font-size:12px;color:#94a3b8">Belum ada pegawai aktif pada unit ini.</span>'}</div>
                            </div>
                        </div>
                        ${assignedSummaryHtml}
                        <input type="text" class="ws-smart-note" data-smart-note="${row.id}" maxlength="500" value="${esc(row.note)}" placeholder="Catatan penugasan singkat (opsional, misal: Loket Utama / Backup IGD)...">
                    </div>
                `;
            }).join('');
            updateSummary();
        };

        smartContainer.addEventListener('click', (event) => {
            const shiftBtn = event.target.closest('[data-smart-shift]');
            if (shiftBtn) {
                const row = smartRows.find((r) => String(r.id) === shiftBtn.dataset.rowId);
                if (row) { row.activeShiftId = shiftBtn.dataset.smartShift; renderSmartRows(); }
                return;
            }
            const empBtn = event.target.closest('[data-smart-emp]');
            if (empBtn) {
                const row = smartRows.find((r) => String(r.id) === empBtn.dataset.rowId);
                if (row) {
                    const sid = row.activeShiftId || (SHIFTS_CATALOG[0]?.id || '');
                    if (!sid) return;
                    const uid = empBtn.dataset.smartEmp;
                    const current = row.assignments[sid] || [];
                    const next = current.includes(uid)
                        ? current.filter((x) => x !== uid)
                        : [...current, uid];
                    if (next.length) row.assignments[sid] = next;
                    else delete row.assignments[sid];
                    renderSmartRows();
                }
                return;
            }
            const quickBtn = event.target.closest('[data-smart-quick]');
            if (quickBtn) {
                const row = smartRows.find((r) => String(r.id) === quickBtn.dataset.rowId);
                if (row) {
                    const mode = quickBtn.dataset.smartQuick;
                    if (mode === 'today') row.date = TODAY_ISO;
                    else if (mode === 'tomorrow') row.date = TOMORROW_ISO;
                    else if (mode === 'plus1') row.date = addDaysIso(row.date, 1);
                    renderSmartRows();
                }
                return;
            }
            const delBtn = event.target.closest('[data-smart-remove]');
            if (delBtn) {
                if (smartRows.length <= 1) {
                    notify('Minimal harus ada 1 baris penugasan.', 'warning');
                    return;
                }
                smartRows = smartRows.filter((r) => String(r.id) !== delBtn.dataset.smartRemove);
                renderSmartRows();
            }
        });

        smartContainer.addEventListener('change', (event) => {
            const dateInput = event.target.closest('[data-smart-date]');
            if (dateInput) {
                const row = smartRows.find((r) => String(r.id) === dateInput.dataset.smartDate);
                if (row) { row.date = dateInput.value || PERIOD_MIN; }
            }
        });

        smartContainer.addEventListener('input', (event) => {
            const noteInput = event.target.closest('[data-smart-note]');
            if (noteInput) {
                const row = smartRows.find((r) => String(r.id) === noteInput.dataset.smartNote);
                if (row) { row.note = noteInput.value; }
            }
        });

        unitField?.addEventListener('change', renderSmartRows);

        document.getElementById('wsAddSmartRow')?.addEventListener('click', () => {
            const last = smartRows[smartRows.length - 1];
            const nextDate = last ? addDaysIso(last.date, 1) : PERIOD_MIN;
            smartRows.push({
                id: ++rowSeq,
                date: nextDate,
                activeShiftId: SHIFTS_CATALOG[0]?.id || '',
                assignments: {},
                note: '',
            });
            renderSmartRows();
        });

        document.getElementById('wsResetSmartForm')?.addEventListener('click', () => {
            smartRows = [{
                id: ++rowSeq,
                date: PERIOD_MIN,
                activeShiftId: SHIFTS_CATALOG[0]?.id || '',
                assignments: {},
                note: '',
            }];
            renderSmartRows();
            notify('Form susun jadwal telah direset.', 'info');
        });

        smartForm.addEventListener('submit', (event) => {
            hiddenEntriesBox.replaceChildren();
            let idx = 0;
            smartRows.forEach((row) => {
                if (!row.date) return;
                Object.keys(row.assignments || {}).forEach((sid) => {
                    const list = row.assignments[sid] || [];
                    list.forEach((uid) => {
                        const addHidden = (name, val) => {
                            const inp = document.createElement('input');
                            inp.type = 'hidden';
                            inp.name = name;
                            inp.value = val;
                            hiddenEntriesBox.append(inp);
                        };
                        addHidden(`entries[${idx}][date]`, row.date);
                        addHidden(`entries[${idx}][shift_type_id]`, sid);
                        addHidden(`entries[${idx}][user_id]`, uid);
                        addHidden(`entries[${idx}][note]`, row.note || '');
                        idx++;
                    });
                });
            });

            if (idx === 0) {
                event.preventDefault();
                notify('Pilih minimal 1 shift dan 1 pegawai pada baris tanggal sebelum menyimpan.', 'warning');
            }
        });

        renderSmartRows();
    }

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape') {
            closePopover();
            closeChangeModal();
        }
    });
});
</script>
@endpush
