@extends('layouts.admin')
@section('title', 'Tugas Perencanaan')
@section('breadcrumb', 'Perencanaan / Tugas')
@section('content')
@php
    $total = $tasks->count();
    $completed = $tasks->filter(fn ($task) => $task->tanggal_selesai)->count();
    $open = $total - $completed;
    $taskPayload = $tasks->map(fn ($task) => [
        'id' => $task->id,
        'infoDate' => $task->tanggal_informasi->format('Y-m-d'),
        'infoDateLabel' => $task->tanggal_informasi->format('d M Y'),
        'information' => $task->informasi_tugas,
        'sender' => $task->tugas_dari,
        'deadline' => $task->dateline_tugas->format('Y-m-d\TH:i'),
        'deadlineLabel' => $task->dateline_tugas->format('d M Y • H:i'),
        'doneDate' => $task->tanggal_selesai?->format('Y-m-d'),
        'doneDateLabel' => $task->tanggal_selesai?->format('d M Y'),
        'link' => $task->link_tugas,
        'notes' => $task->keterangan,
    ])->values();
    $reportMonth = $calendarMonth->format('Y-m');
@endphp
<div class="planner-page" id="plannerApp" data-tasks="{{ $taskPayload->toJson() }}" data-month="{{ $reportMonth }}" data-store-url="{{ route('perencanaan.tugas.store') }}" data-update-template="{{ route('perencanaan.tugas.update', ['task' => '__ID__']) }}" data-delete-template="{{ route('perencanaan.tugas.destroy', ['task' => '__ID__']) }}" data-report-url="{{ route('perencanaan.tugas.report', ['month' => '__MONTH__']) }}">
    <header class="planner-hero"><div class="planner-heading"><span class="planner-icon"><svg><use href="#icon-calendar"/></svg></span><div><span class="planner-eyebrow"><i></i> RUANG KERJA PERENCANA</span><h1>Tugas Perencanaan</h1><p>Kelola agenda, pantau tenggat, dan pastikan setiap tugas selesai tepat waktu.</p></div></div><div class="planner-actions"><a class="planner-button secondary" id="reportLink" href="{{ route('perencanaan.tugas.report', $reportMonth) }}"><svg><use href="#icon-file-chart"/></svg><span>Pratinjau laporan</span></a><button class="planner-button primary" type="button" id="addTask"><svg><use href="#icon-plus"/></svg>Tambah tugas</button></div></header>

    @if(session('success'))<div class="planner-flash success">{{ session('success') }}</div>@endif
    @if($errors->any())<div class="planner-flash error">{{ $errors->first() }}</div>@endif

    @if($urgentTasks->isNotEmpty())<section class="planner-alert"><span class="alert-icon">!</span><div class="alert-copy"><strong>{{ $urgentTasks->count() }} tugas perlu perhatian <small>Prioritas tinggi</small></strong><p>Deadline kurang dari 1 hari atau sudah terlewat. Segera tindak lanjuti tugas berikut:</p></div><div class="alert-list">@foreach($urgentTasks->take(3) as $task)<button type="button" data-task-open="{{ $task->id }}"><i></i><span>{{ \Illuminate\Support\Str::limit($task->informasi_tugas, 55) }}</span><b>{{ $task->dateline_tugas->format('d/m H:i') }}</b></button>@endforeach</div></section>@endif

    <section class="planner-stats"><article><span class="stat-label">TOTAL TUGAS</span><strong>{{ $total }}</strong><small>Agenda tahun anggaran {{ session('tahun_anggaran', 'aktif') }}</small><i class="stat-icon blue"><svg><use href="#icon-clipboard-check"/></svg></i></article><article><span class="stat-label">BELUM SELESAI</span><strong class="orange">{{ $open }} <small>{{ $total ? round($open / $total * 100) : 0 }}%</small></strong><small>Memerlukan tindak lanjut segera</small><i class="stat-icon amber"><svg><use href="#icon-clock"/></svg></i></article><article><span class="stat-label">SELESAI</span><strong class="green">{{ $completed }} <small>{{ $total ? round($completed / $total * 100) : 0 }}%</small></strong><small>Tugas telah dituntaskan</small><div class="stat-progress"><i style="width:{{ $total ? round($completed / $total * 100) : 0 }}%"></i></div><i class="stat-icon mint"><svg><use href="#icon-check"/></svg></i></article></section>

    <section class="planner-card calendar-card"><header class="planner-card-heading"><div><h2>Kalender deadline <span>{{ session('tahun_anggaran', $calendarMonth->format('Y')) }}</span></h2><p>Agenda berdasarkan tanggal deadline tugas. Klik pil pada agenda untuk melihat rincian tugas.</p></div><div class="calendar-controls"><div class="month-shortcuts"><button data-month-offset="-3">Agt</button><button data-month-offset="-2">Sep</button><button data-month-offset="-1">Okt</button><button data-month-offset="0">Nov</button></div><button class="month-arrow" id="monthPrev" aria-label="Bulan sebelumnya">‹</button><strong id="monthLabel"></strong><button class="month-arrow" id="monthNext" aria-label="Bulan berikutnya">›</button><button class="today-button" id="todayButton">Hari ini</button></div></header><div class="calendar-weekdays"><span>MIN</span><span>SEN</span><span>SEL</span><span>RAB</span><span>KAM</span><span>JUM</span><span>SAB</span></div><div class="calendar-grid" id="calendarGrid"></div><footer>Menampilkan tanggal deadline masing-masing tugas perencanaan.<span><i class="dot urgent"></i>Segera / terlewat <i class="dot scheduled"></i>Terjadwal <i class="dot done"></i>Selesai</span></footer></section>

    <section class="planner-card task-card"><header class="planner-card-heading task-heading"><div><h2>Daftar tugas</h2><p>Informasi dan progres seluruh tugas perencanaan.</p></div><div class="task-tools"><div class="task-tabs"><button class="active" data-status="all">Semua <b>{{ $total }}</b></button><button data-status="urgent">Perlu Perhatian <b>{{ $urgentTasks->count() }}</b></button><button data-status="done">Selesai <b>{{ $completed }}</b></button></div><label class="task-search"><svg><use href="#icon-search"/></svg><input type="search" id="taskSearch" placeholder="Cari informasi atau pengirim..."></label></div></header><div class="task-table-wrap"><table class="task-table"><thead><tr><th>NO.</th><th>TGL INFORMASI</th><th>INFORMASI TUGAS</th><th>TUGAS DARI</th><th>DEADLINE</th><th>STATUS</th><th>TGL SELESAI</th><th>LINK / KET.</th><th>AKSI</th></tr></thead><tbody id="taskRows"></tbody></table></div><footer class="task-footer"><span id="taskCount"></span><small>Klik baris untuk membuka detail informasi &amp; tautan lengkap.</small></footer></section>
</div>

<div class="planner-overlay" id="taskOverlay" hidden><section class="task-drawer" role="dialog" aria-modal="true" aria-labelledby="drawerTaskTitle"><header><span class="drawer-icon"><svg><use href="#icon-clipboard-check"/></svg></span><div><h2 id="drawerTaskTitle">Detail Tugas Perencanaan</h2><p id="drawerTaskSender"></p></div><button type="button" class="drawer-close" data-close-drawer aria-label="Tutup">×</button></header><div class="drawer-body" id="drawerBody"></div><footer id="drawerFooter"></footer></section></div>

<div class="planner-modal-overlay" id="taskModal" hidden><form class="task-modal" id="taskForm" method="post"><header><span class="drawer-icon"><svg><use href="#icon-calendar"/></svg></span><div><h2 id="taskModalTitle">Tambah Tugas Perencanaan</h2><p>Lengkapi informasi agenda, pengirim, dan tenggat waktu</p></div><button type="button" data-close-modal aria-label="Tutup">×</button></header>@csrf<div id="methodField"></div><div class="task-form-fields"><label>Tanggal Informasi *<input type="date" name="tanggal_informasi" required></label><label>Tugas Dari (Pengirim) *<input name="tugas_dari" maxlength="150" required placeholder="Contoh: Dinas Kesehatan"></label><label class="form-wide">Informasi Tugas *<textarea name="informasi_tugas" rows="4" maxlength="5000" required placeholder="Tuliskan detail instruksi surat, link kertas kerja, atau agenda perencanaan..."></textarea></label><label>Tanggal Deadline *<input type="date" id="deadlineDate" required></label><label>Jam Deadline *<input type="time" id="deadlineTime" required value="16:00"></label><input type="hidden" name="dateline_tugas"><label>Tanggal Selesai<input type="date" name="tanggal_selesai"></label><label class="form-wide">Tautan Dokumen / Kertas Kerja (Opsional)<input type="url" name="link_tugas" maxlength="2048" placeholder="https://docs.google.com/spreadsheets/..."></label><label class="form-wide">Keterangan Tambahan<textarea name="keterangan" rows="2" maxlength="5000" placeholder="Catatan tambahan (opsional)"></textarea></label></div><p class="form-error" id="formError" hidden></p><footer><button type="button" class="planner-button secondary" data-close-modal>Batal</button><button type="submit" class="planner-button primary"><svg><use href="#icon-check"/></svg>Simpan Tugas</button></footer></form></div>
@endsection
@push('styles')<link rel="stylesheet" href="{{ asset('css/planner-tasks.css') }}">@endpush
@push('scripts')<script src="{{ asset('js/planner-tasks.js') }}" defer></script>@endpush
