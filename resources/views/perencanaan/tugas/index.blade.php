@extends('layouts.admin')
@section('title', 'Tugas Perencanaan')
@section('breadcrumb', 'Perencanaan / Tugas')
@section('content')
@php
    $total = $tasks->count();
    $completed = $tasks->filter(fn ($task) => (bool) $task->tanggal_selesai)->count();
    $open = $total - $completed;
    $openPct = $total ? round($open / $total * 100) : 0;
    $donePct = $total ? round($completed / $total * 100) : 0;
    $now = now();
    $scheduledCount = $tasks->filter(fn ($task) => ! $task->tanggal_selesai && $task->dateline_tugas->gt($now->copy()->addDay()))->count();

    $taskPayload = $tasks->map(fn ($task) => [
        'id' => $task->id,
        'year' => (int) $task->tanggal_informasi->format('Y'),
        'infoDate' => $task->tanggal_informasi->format('Y-m-d'),
        'infoDateLabel' => $task->tanggal_informasi->translatedFormat('d M Y'),
        'information' => $task->informasi_tugas,
        'sender' => $task->tugas_dari,
        'deadline' => $task->dateline_tugas->format('Y-m-d\TH:i'),
        'deadlineDateLabel' => $task->dateline_tugas->translatedFormat('d M Y'),
        'deadlineTimeLabel' => $task->dateline_tugas->format('H:i') . ' WIB',
        'deadlineLabel' => $task->dateline_tugas->translatedFormat('d M Y') . ' • ' . $task->dateline_tugas->format('H:i'),
        'doneDate' => $task->tanggal_selesai?->format('Y-m-d'),
        'doneDateLabel' => $task->tanggal_selesai?->translatedFormat('d M Y'),
        'link' => $task->link_tugas,
        'notes' => $task->keterangan,
    ])->values();

    $reportMonth = $calendarMonth->format('Y-m');
    $minYear = $availableYears->min();
    $maxYear = $availableYears->max();
    $yearBadgeText = $selectedYear === 'all' ? 'Semua TA' : (string) $selectedYear;
    $activeYearText = $selectedYear === 'all'
        ? ($minYear && $maxYear && $minYear !== $maxYear ? "Total agenda TA {$minYear}–{$maxYear}" : 'Total seluruh agenda')
        : "Agenda tahun anggaran {$selectedYear}";
@endphp

<div class="planner-page"
    id="plannerApp"
    data-tasks="{{ $taskPayload->toJson() }}"
    data-month="{{ $reportMonth }}"
    data-session-year="{{ $sessionYear ?? '' }}"
    data-selected-year="{{ $selectedYear }}"
    data-store-url="{{ route('perencanaan.tugas.store') }}"
    data-update-template="{{ route('perencanaan.tugas.update', ['task' => '__ID__']) }}"
    data-delete-template="{{ route('perencanaan.tugas.destroy', ['task' => '__ID__']) }}"
    data-report-url="{{ route('perencanaan.tugas.report', ['month' => '__MONTH__']) }}">

    <!-- Page Header Banner Card -->
    <header class="planner-hero">
        <div class="planner-heading">
            <span class="planner-icon" aria-hidden="true">
                <svg><use href="#icon-calendar"/></svg>
            </span>
            <div>
                <span class="planner-eyebrow"><i></i> RUANG KERJA PERENCANA</span>
                <h1>Tugas Perencanaan</h1>
                <p>Kelola agenda, pantau tenggat, dan pastikan setiap tugas selesai tepat waktu.</p>
            </div>
        </div>

        <div class="planner-actions">
            <form method="get" action="{{ route('perencanaan.tugas.index') }}" class="planner-year-form">
                <div class="planner-year-select-wrap">
                    <svg class="planner-year-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <rect width="18" height="18" x="3" y="4" rx="2"/>
                        <path d="M16 2v4M8 2v4M3 10h18M8 14h.01M12 14h.01M16 14h.01M8 18h.01M12 18h.01M16 18h.01"/>
                    </svg>
                    <select name="year" aria-label="Filter Tahun Anggaran" onchange="this.form.submit()">
                        <option value="all" @selected($selectedYear === 'all')>
                            Semua Tahun{{ $minYear && $maxYear && $minYear !== $maxYear ? " ({$minYear}–{$maxYear})" : '' }}
                        </option>
                        @foreach($availableYears as $yr)
                            <option value="{{ $yr }}" @selected((string) $selectedYear === (string) $yr)>
                                TA {{ $yr }}{{ $sessionYear === (int) $yr ? ' (Session Aktif)' : '' }}
                            </option>
                        @endforeach
                    </select>
                    <svg class="planner-year-chevron" aria-hidden="true"><use href="#icon-chevron-down"/></svg>
                </div>
            </form>

            <a class="planner-button secondary" id="reportLink" href="{{ route('perencanaan.tugas.report', $reportMonth) }}">
                <svg aria-hidden="true"><use href="#icon-file-chart"/></svg>
                <span>Pratinjau laporan</span>
            </a>

            <button class="planner-button primary" type="button" id="addTask">
                <svg aria-hidden="true"><use href="#icon-plus"/></svg>
                <span>Tambah tugas</span>
            </button>
        </div>
    </header>

    @if($isArchiveView && $sessionYear)
        <div class="planner-archive-banner">
            <div class="planner-archive-copy">
                <span class="planner-archive-icon" aria-hidden="true">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <rect width="20" height="5" x="2" y="3" rx="1"/>
                        <path d="M4 8v11a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8"/>
                        <path d="M10 12h4"/>
                    </svg>
                </span>
                <p>
                    <strong>{{ $selectedYear === 'all' ? 'Mode Gabungan (Semua Tahun):' : "Arsip / Tahun Lain (TA {$selectedYear}):" }}</strong>
                    Anda sedang melihat data tugas di luar session tahun anggaran aktif (<b>TA {{ $sessionYear }}</b>).
                </p>
            </div>
            <a href="{{ route('perencanaan.tugas.index') }}" class="planner-archive-reset">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M3 12a9 9 0 1 0 9-9 9.75 9.75 0 0 0-6.74 2.74L3 8"/>
                    <path d="M3 3v5h5"/>
                </svg>
                <span>Kembali ke Session ({{ $sessionYear }})</span>
            </a>
        </div>
    @endif

    @if(session('success'))<div class="planner-flash success">{{ session('success') }}</div>@endif
    @if($errors->any())<div class="planner-flash error">{{ $errors->first() }}</div>@endif

    @if($urgentTasks->isNotEmpty())
        <section class="planner-alert">
            <span class="alert-icon">!</span>
            <div class="alert-copy">
                <strong>{{ $urgentTasks->count() }} tugas perlu perhatian <small>Prioritas tinggi</small></strong>
                <p>Deadline kurang dari 1 hari atau sudah terlewat. Segera tindak lanjuti tugas berikut:</p>
            </div>
            <div class="alert-list">
                @foreach($urgentTasks->take(3) as $task)
                    <button type="button" data-task-open="{{ $task->id }}">
                        <i></i>
                        <span>{{ \Illuminate\Support\Str::limit($task->informasi_tugas, 55) }}</span>
                        <b>{{ $task->dateline_tugas->format('d/m H:i') }}</b>
                    </button>
                @endforeach
            </div>
        </section>
    @endif

    <!-- 3 Modern KPI Summary Cards -->
    <section class="planner-stats" aria-label="Ringkasan tugas perencanaan">
        <article class="planner-stat-card">
            <div class="planner-stat-top">
                <div>
                    <span class="stat-label">TOTAL TUGAS</span>
                    <strong class="stat-value">{{ number_format($total) }}</strong>
                </div>
                <i class="stat-icon blue" aria-hidden="true"><svg><use href="#icon-clipboard-check"/></svg></i>
            </div>
            <p class="stat-foot">{{ $activeYearText }}</p>
        </article>

        <article class="planner-stat-card is-warning">
            <div class="planner-stat-top">
                <div>
                    <span class="stat-label">BELUM SELESAI</span>
                    <div class="stat-value-row">
                        <strong class="stat-value orange">{{ number_format($open) }}</strong>
                        <span class="stat-pill is-amber">{{ $openPct }}%</span>
                    </div>
                </div>
                <i class="stat-icon amber" aria-hidden="true"><svg><use href="#icon-clock"/></svg></i>
            </div>
            <p class="stat-foot is-amber">Memerlukan tindak lanjut segera</p>
        </article>

        <article class="planner-stat-card is-success">
            <div class="planner-stat-top">
                <div>
                    <span class="stat-label">SELESAI</span>
                    <div class="stat-value-row">
                        <strong class="stat-value green">{{ number_format($completed) }}</strong>
                        <span class="stat-pill is-emerald">{{ $donePct }}%</span>
                    </div>
                </div>
                <i class="stat-icon mint" aria-hidden="true"><svg><use href="#icon-check"/></svg></i>
            </div>
            <div class="stat-foot is-emerald stat-foot-progress">
                <p>Tugas telah dituntaskan</p>
                <div class="stat-progress" role="progressbar" aria-valuenow="{{ $donePct }}" aria-valuemin="0" aria-valuemax="100">
                    <i style="width:{{ $donePct }}%"></i>
                </div>
            </div>
        </article>
    </section>

    <!-- Interactive Kalender Deadline -->
    <section class="planner-card calendar-card">
        <header class="planner-card-heading">
            <div>
                <div class="calendar-title-row">
                    <h2>Kalender deadline</h2>
                    <span class="calendar-year-badge" id="calYearBadge">{{ $yearBadgeText }}</span>
                </div>
                <p>Agenda berdasarkan tanggal deadline tugas. Klik pil pada agenda untuk melihat rincian tugas.</p>
            </div>
            <div class="calendar-controls">
                <div class="month-shortcuts" id="monthShortcuts">
                    <button type="button" data-month-offset="-3">Agt</button>
                    <button type="button" data-month-offset="-2">Sep</button>
                    <button type="button" data-month-offset="-1">Okt</button>
                    <button type="button" data-month-offset="0">Nov</button>
                </div>
                <div class="calendar-nav-group">
                    <button class="month-arrow" type="button" id="monthPrev" aria-label="Bulan sebelumnya">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m15 18-6-6 6-6"/></svg>
                    </button>
                    <strong id="monthLabel"></strong>
                    <button class="month-arrow" type="button" id="monthNext" aria-label="Bulan berikutnya">
                        <svg><use href="#icon-chevron-right"/></svg>
                    </button>
                </div>
                <button class="today-button" type="button" id="todayButton">Hari ini</button>
            </div>
        </header>

        <div class="calendar-scroll">
            <div class="calendar-inner">
                <div class="calendar-weekdays">
                    <span>MIN</span><span>SEN</span><span>SEL</span><span>RAB</span><span>KAM</span><span>JUM</span><span>SAB</span>
                </div>
                <div class="calendar-grid" id="calendarGrid"></div>
            </div>
        </div>

        <footer>
            <span>Menampilkan tanggal deadline masing-masing tugas perencanaan.</span>
            <div class="calendar-legend">
                <span><i class="dot urgent"></i> Segera / terlewat</span>
                <span><i class="dot scheduled"></i> Terjadwal</span>
                <span><i class="dot done"></i> Selesai</span>
            </div>
        </footer>
    </section>

    <!-- Daftar Tugas Card -->
    <section class="planner-card task-card">
        <header class="planner-card-heading task-heading">
            <div>
                <h2>Daftar tugas</h2>
                <p>Informasi dan progres seluruh tugas perencanaan.</p>
            </div>
            <div class="task-tools">
                <div class="task-tabs" role="tablist" aria-label="Filter status tugas">
                    <button type="button" class="active" data-status="all">Semua <b class="is-blue">{{ $total }}</b></button>
                    <button type="button" data-status="urgent">Perlu Perhatian <b class="is-amber">{{ $urgentTasks->count() }}</b></button>
                    <button type="button" data-status="scheduled">Terjadwal <b class="is-blue">{{ $scheduledCount }}</b></button>
                    <button type="button" data-status="done">Selesai <b class="is-emerald">{{ $completed }}</b></button>
                </div>
                <label class="task-search">
                    <svg aria-hidden="true"><use href="#icon-search"/></svg>
                    <input type="search" id="taskSearch" placeholder="Cari informasi atau pengirim...">
                </label>
            </div>
        </header>

        <div class="task-table-wrap">
            <table class="task-table">
                <thead>
                    <tr>
                        <th>NO.</th>
                        <th>TA</th>
                        <th>TGL INFORMASI</th>
                        <th>INFORMASI TUGAS</th>
                        <th>TUGAS DARI</th>
                        <th>DEADLINE</th>
                        <th>STATUS</th>
                        <th>TGL SELESAI</th>
                        <th class="text-center">LINK / KET.</th>
                        <th class="text-center">AKSI</th>
                    </tr>
                </thead>
                <tbody id="taskRows"></tbody>
            </table>
        </div>

        <div id="taskEmptyState" class="task-empty-state" hidden>
            <div class="task-empty-icon" aria-hidden="true">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                    <polyline points="22 12 16 12 14 15 10 15 8 12 2 12"/>
                    <path d="M5.45 5.11 2 12v6a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2v-6l-3.45-6.89A2 2 0 0 0 16.76 4H7.24a2 2 0 0 0-1.79 1.11z"/>
                </svg>
            </div>
            <strong>Tidak ada tugas yang cocok</strong>
            <p>Coba ubah filter atau kata kunci pencarian Anda.</p>
        </div>

        <footer class="task-footer">
            <span id="taskCount"></span>
            <small>Klik baris untuk membuka detail informasi &amp; tautan lengkap.</small>
        </footer>
    </section>
</div>

<!-- Slide-over Task Detail Drawer -->
<div class="planner-overlay" id="taskOverlay" hidden>
    <section class="task-drawer" role="dialog" aria-modal="true" aria-labelledby="drawerTaskTitle">
        <header>
            <span class="drawer-icon is-soft-blue" aria-hidden="true"><svg><use href="#icon-clipboard-check"/></svg></span>
            <div>
                <h2 id="drawerTaskTitle">Rincian Tugas</h2>
                <p id="drawerTaskSender"></p>
            </div>
            <button type="button" class="drawer-close" data-close-drawer aria-label="Tutup">
                <svg><use href="#icon-close"/></svg>
            </button>
        </header>
        <div class="drawer-body" id="drawerBody"></div>
        <footer id="drawerFooter"></footer>
    </section>
</div>

<!-- Add / Edit Task Modal -->
<div class="planner-modal-overlay" id="taskModal" hidden>
    <form class="task-modal" id="taskForm" method="post">
        <header>
            <span class="drawer-icon" aria-hidden="true"><svg><use href="#icon-calendar"/></svg></span>
            <div>
                <h2 id="taskModalTitle">Tambah Tugas Perencanaan</h2>
                <p>Agenda akan otomatis muncul di kalender &amp; daftar tugas.</p>
            </div>
            <button type="button" data-close-modal aria-label="Tutup">
                <svg><use href="#icon-close"/></svg>
            </button>
        </header>
        @csrf
        <div id="methodField"></div>
        <input type="hidden" name="year" value="{{ $selectedYear }}">
        <div class="task-form-fields">
            <label>Tanggal Informasi *
                <input type="date" name="tanggal_informasi" required>
            </label>
            <label>Tugas Dari (Pengirim) *
                <input name="tugas_dari" maxlength="150" required placeholder="Contoh: Dinas Kesehatan">
            </label>
            <label class="form-wide">Informasi Tugas *
                <textarea name="informasi_tugas" rows="4" maxlength="5000" required placeholder="Tuliskan detail instruksi surat, nomor, perihal, link kertas kerja, atau agenda perencanaan..."></textarea>
            </label>
            <label>Tanggal Deadline *
                <input type="date" id="deadlineDate" required>
            </label>
            <label>Jam Deadline *
                <input type="time" id="deadlineTime" required value="16:00">
            </label>
            <input type="hidden" name="dateline_tugas">
            <label>Tanggal Selesai
                <input type="date" name="tanggal_selesai">
            </label>
            <label class="form-wide">Tautan Dokumen / Kertas Kerja (Opsional)
                <input type="url" name="link_tugas" maxlength="2048" placeholder="https://docs.google.com/spreadsheets/...">
            </label>
            <label class="form-wide">Keterangan Tambahan
                <textarea name="keterangan" rows="2" maxlength="5000" placeholder="Catatan tambahan (opsional)"></textarea>
            </label>
        </div>
        <p class="form-error" id="formError" hidden></p>
        <footer>
            <button type="button" class="planner-button secondary" data-close-modal>Batal</button>
            <button type="submit" class="planner-button primary"><svg><use href="#icon-check"/></svg>Simpan Tugas</button>
        </footer>
    </form>
</div>
@endsection

@push('styles')<link rel="stylesheet" href="{{ asset('css/planner-tasks.css') }}?v=20261222-1">@endpush
@push('scripts')<script src="{{ asset('js/planner-tasks.js') }}?v=20261222-1" defer></script>@endpush
