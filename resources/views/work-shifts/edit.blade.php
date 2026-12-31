@extends('layouts.admin')
@section('title', 'Susun Jadwal Shift')
@section('breadcrumb', 'Operasional / Susun Jadwal')
@push('styles')
    <link rel="stylesheet" href="{{ asset('css/work-shifts.css') }}?v=20261231-2">
@endpush

@section('content')
@php
    $resolveShiftMeta = static function (?string $name, ?string $startsAt, ?string $endsAt): array {
        $lower = mb_strtolower(trim((string) $name));
        if (str_contains($lower, 'pagi')) {
            $tone = 'blue';
        } elseif (str_contains($lower, 'siang')) {
            $tone = 'amber';
        } elseif (str_contains($lower, 'malam')) {
            $tone = 'indigo';
        } else {
            $tone = 'slate';
        }
        $hours = 0.0;
        if ($startsAt && $endsAt) {
            try {
                $s = \Carbon\Carbon::parse('2026-01-01 ' . $startsAt);
                $e = \Carbon\Carbon::parse('2026-01-01 ' . $endsAt);
                if ($e->lessThanOrEqualTo($s)) {
                    $e->addDay();
                }
                $hours = round($s->diffInMinutes($e) / 60, 1);
            } catch (\Throwable $e) {
                $hours = 7;
            }
        }
        return ['tone' => $tone, 'hours' => $hours];
    };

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
            'initials' => $initials ?: 'PG',
            'color' => $avatarPalette[$idx % count($avatarPalette)],
        ];
    })->all();

    $rawRows = old(
        'entries',
        $schedule?->entries->map(fn ($e) => [
            'date' => $e->shift_date->format('Y-m-d'),
            'shift_type_id' => $e->shift_type_id,
            'user_id' => $e->user_id,
            'note' => $e->note,
        ])->all() ?? []
    );

    $groupedSmart = [];
    foreach ($rawRows as $fr) {
        if (empty($fr['date']) && empty($fr['shift_type_id']) && empty($fr['user_id'])) {
            continue;
        }
        $gKey = ($fr['date'] ?? $period->format('Y-m-d')) . '|' . ($fr['shift_type_id'] ?? '') . '|' . ($fr['note'] ?? '');
        if (! isset($groupedSmart[$gKey])) {
            $groupedSmart[$gKey] = [
                'date' => $fr['date'] ?? $period->format('Y-m-d'),
                'shiftTypeId' => $fr['shift_type_id'] ?? ($smartShiftCatalog[0]['id'] ?? ''),
                'employees' => [],
                'note' => (string) ($fr['note'] ?? ''),
            ];
        }
        if (! empty($fr['user_id']) && ! in_array($fr['user_id'], $groupedSmart[$gKey]['employees'], true)) {
            $groupedSmart[$gKey]['employees'][] = $fr['user_id'];
        }
    }
    $smartInitialRows = $groupedSmart ? array_values($groupedSmart) : [[
        'date' => $period->format('Y-m-d'),
        'shiftTypeId' => $smartShiftCatalog[0]['id'] ?? '',
        'employees' => [],
        'note' => '',
    ]];
@endphp

<main class="work-shift-page">
    <header class="ws-page-header">
        <div>
            <span class="ws-unit-pill">{{ $unit->nama_unit }} &bull; BLUD</span>
            <h1>Susun Jadwal Shift</h1>
            <p>{{ $period->translatedFormat('F Y') }} &bull; Mode input cepat 1-klik tanpa dropdown untuk akun aktif role <strong>Pegawai</strong>.</p>
        </div>
        <a class="ws-btn" href="{{ route('work-shifts.index', ['month' => $period->format('Y-m')]) }}">&lsaquo; Kembali ke Jadwal Shift</a>
    </header>

    @if ($errors->any())
        <div class="ws-alert error" role="alert">{{ $errors->first() }}</div>
    @endif
    @if ($shifts->isEmpty())
        <div class="ws-alert error">Belum ada jenis shift aktif. Administrator perlu menambahkan shift dan mengatur jamnya di bagian bawah halaman kalender.</div>
    @endif
    @if ($users->isEmpty())
        <div class="ws-alert error">Belum ada akun aktif dengan role Pegawai pada unit ini. Administrator perlu menambahkan role Pegawai kepada akun yang akan dijadwalkan.</div>
    @endif

    <div class="ws-smart-banner">
        <div class="ws-smart-banner-left">
            <span class="ws-smart-bolt" aria-hidden="true">
                <svg viewBox="0 0 24 24"><polygon points="13 2 3 14 12 14 11 22 21 10 12 10 13 2"/></svg>
            </span>
            <div>
                <h2>Mode Input Cepat 1-Klik ({{ $period->translatedFormat('F Y') }})</h2>
                <p>Klik tombol <strong>Shift</strong>, pilih 1 atau beberapa <strong>Avatar Pegawai</strong> sekaligus, lalu tekan <strong>Simpan Draft Jadwal</strong>.</p>
            </div>
        </div>
        <a class="ws-btn" href="{{ route('work-shifts.index', ['month' => $period->format('Y-m')]) }}">Lihat Matriks &rarr;</a>
    </div>

    <section class="ws-card">
        <form method="post" action="{{ route('work-shifts.store') }}" id="wsScheduleForm">
            @csrf
            <input type="hidden" name="unit_id" value="{{ $unit->id }}">
            <input type="hidden" name="month" value="{{ $period->format('Y-m') }}">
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
                    <a class="ws-btn-dark-ghost" href="{{ route('work-shifts.index', ['month' => $period->format('Y-m')]) }}">Batal</a>
                    <button type="submit" class="ws-btn primary" @disabled($shifts->isEmpty() || $users->isEmpty())>Simpan Draft Jadwal</button>
                </div>
            </div>
        </form>
    </section>
</main>

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const smartContainer = document.getElementById('wsSmartRowsContainer');
    const smartForm = document.getElementById('wsScheduleForm');
    const hiddenEntriesBox = document.getElementById('wsHiddenEntries');
    if (!smartContainer || !smartForm || !hiddenEntriesBox) return;

    const SHIFTS_CATALOG = @json($smartShiftCatalog);
    const USERS_CATALOG = @json($smartUserCatalog);
    const INITIAL_SMART = @json($smartInitialRows);
    const PERIOD_MIN = '{{ $period->format('Y-m-01') }}';
    const PERIOD_MAX = '{{ $period->copy()->endOfMonth()->format('Y-m-d') }}';
    const TODAY_ISO = '{{ now()->betweenIncluded($period, $period->copy()->endOfMonth()) ? now()->toDateString() : $period->format('Y-m-01') }}';
    const TOMORROW_ISO = '{{ now()->betweenIncluded($period, $period->copy()->endOfMonth()) ? min(now()->copy()->addDay()->toDateString(), $period->copy()->endOfMonth()->toDateString()) : $period->copy()->addDay()->format('Y-m-d') }}';

    const toastBox = document.createElement('div');
    toastBox.className = 'ws-toast-box';
    document.body.append(toastBox);
    const notify = (msg, type = 'warning') => {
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
    let smartRows = INITIAL_SMART.map((r) => ({
        id: ++rowSeq,
        date: r.date || PERIOD_MIN,
        shiftTypeId: r.shiftTypeId || (SHIFTS_CATALOG[0]?.id || ''),
        employees: Array.isArray(r.employees) ? [...r.employees] : [],
        note: r.note || '',
    }));

    const updateSummary = () => {
        let totalEmp = 0;
        let totalHours = 0;
        smartRows.forEach((r) => {
            const shiftObj = SHIFTS_CATALOG.find((s) => s.id === r.shiftTypeId);
            totalEmp += r.employees.length;
            totalHours += r.employees.length * Number(shiftObj?.hours || 0);
        });
        document.getElementById('wsSummaryRowCount').textContent = String(smartRows.length);
        document.getElementById('wsSummaryEmpCount').textContent = String(totalEmp);
        document.getElementById('wsSummaryHourCount').textContent = `${Number.isInteger(totalHours) ? totalHours : totalHours.toFixed(1)} jam`;
    };

    const renderSmartRows = () => {
        smartContainer.innerHTML = smartRows.map((row, idx) => {
            const shiftPills = SHIFTS_CATALOG.map((s) => {
                const active = row.shiftTypeId === s.id;
                return `<button type="button" data-smart-shift="${s.id}" data-row-id="${row.id}" class="ws-shift-pill ${esc(s.tone)} ${active ? 'is-active' : ''}"><strong>${esc(s.name)}</strong><span>${esc(s.time)}</span></button>`;
            }).join('');

            const empChips = USERS_CATALOG.map((emp) => {
                const selected = row.employees.includes(emp.id);
                const checkSvg = selected ? '<svg class="ws-emp-check" viewBox="0 0 24 24"><polyline points="20 6 9 17 4 12"/></svg>' : '';
                return `<button type="button" data-smart-emp="${emp.id}" data-row-id="${row.id}" class="ws-emp-chip ${selected ? 'is-selected' : ''}"><span class="ws-emp-avatar" style="background:${esc(emp.color)}">${esc(emp.initials)}</span><span>${esc(emp.name)}</span>${checkSvg}</button>`;
            }).join('');

            return `
                <div class="ws-smart-row">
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
                            <div class="ws-emp-chips">${empChips}</div>
                        </div>
                    </div>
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
            if (row) { row.shiftTypeId = shiftBtn.dataset.smartShift; renderSmartRows(); }
            return;
        }
        const empBtn = event.target.closest('[data-smart-emp]');
        if (empBtn) {
            const row = smartRows.find((r) => String(r.id) === empBtn.dataset.rowId);
            if (row) {
                const uid = empBtn.dataset.smartEmp;
                row.employees = row.employees.includes(uid) ? row.employees.filter((x) => x !== uid) : [...row.employees, uid];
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
            if (smartRows.length <= 1) { notify('Minimal harus ada 1 baris penugasan.'); return; }
            smartRows = smartRows.filter((r) => String(r.id) !== delBtn.dataset.smartRemove);
            renderSmartRows();
        }
    });

    smartContainer.addEventListener('change', (event) => {
        const dateInput = event.target.closest('[data-smart-date]');
        if (dateInput) {
            const row = smartRows.find((r) => String(r.id) === dateInput.dataset.smartDate);
            if (row) row.date = dateInput.value || PERIOD_MIN;
        }
    });

    smartContainer.addEventListener('input', (event) => {
        const noteInput = event.target.closest('[data-smart-note]');
        if (noteInput) {
            const row = smartRows.find((r) => String(r.id) === noteInput.dataset.smartNote);
            if (row) row.note = noteInput.value;
        }
    });

    document.getElementById('wsAddSmartRow')?.addEventListener('click', () => {
        const last = smartRows[smartRows.length - 1];
        smartRows.push({
            id: ++rowSeq,
            date: last ? addDaysIso(last.date, 1) : PERIOD_MIN,
            shiftTypeId: SHIFTS_CATALOG[0]?.id || '',
            employees: [],
            note: '',
        });
        renderSmartRows();
    });

    smartForm.addEventListener('submit', (event) => {
        hiddenEntriesBox.replaceChildren();
        let idx = 0;
        smartRows.forEach((row) => {
            if (!row.date || !row.shiftTypeId || !row.employees.length) return;
            row.employees.forEach((uid) => {
                const addHidden = (name, val) => {
                    const inp = document.createElement('input');
                    inp.type = 'hidden';
                    inp.name = name;
                    inp.value = val;
                    hiddenEntriesBox.append(inp);
                };
                addHidden(`entries[${idx}][date]`, row.date);
                addHidden(`entries[${idx}][shift_type_id]`, row.shiftTypeId);
                addHidden(`entries[${idx}][user_id]`, uid);
                addHidden(`entries[${idx}][note]`, row.note || '');
                idx++;
            });
        });
        if (idx === 0) {
            event.preventDefault();
            notify('Pilih minimal 1 shift dan 1 pegawai pada baris tanggal sebelum menyimpan.');
        }
    });

    renderSmartRows();
});
</script>
@endpush
@endsection
