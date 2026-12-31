<?php

namespace App\Http\Controllers\WorkShift;

use App\Http\Controllers\Controller;
use App\Models\MasterBackend\SettingUser\Position;
use App\Models\MasterBackend\SettingUser\PositionAssignment;
use App\Models\MasterBackend\UserProfil\User;
use App\Models\WorkShift\WorkShiftChange;
use App\Models\WorkShift\WorkShiftEntry;
use App\Models\WorkShift\WorkShiftSchedule;
use App\Models\WorkShift\WorkShiftType;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class WorkShiftController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        $month = $request->input('month', now()->format('Y-m'));
        abort_unless(preg_match('/^\d{4}-\d{2}$/', $month) === 1, 422, 'Periode kalender tidak valid.');
        $period = Carbon::createFromFormat('Y-m-d', $month . '-01')->startOfMonth();
        $assignment = $this->pjAssignment($user);
        $activeAssignments = $this->activeAssignments($user);
        $activeAssignmentIds = $activeAssignments->pluck('id')->all();
        $isAdmin = $this->isAdmin($user);

        $schedules = WorkShiftSchedule::query()
            ->with(['unit', 'creator', 'entries.user', 'entries.shiftType', 'entries.changes', 'changes.entry', 'changes.absentUser', 'changes.substitute'])
            ->whereDate('period_start', $period)
            ->when(! $isAdmin && $assignment, fn (Builder $q) => $q->where(function (Builder $scope) use ($user, $assignment, $activeAssignmentIds) {
                $scope->where('created_by', $user->id)
                    ->orWhereIn('approver_assignment_id', $activeAssignmentIds)
                    ->orWhere(function (Builder $approved) use ($assignment) {
                        $approved->where('unit_id', $assignment->position?->unit_id)->where('status', 'approved');
                    });
            }))
            ->when(! $isAdmin && ! $assignment && $activeAssignmentIds, fn (Builder $q) => $q->where(function (Builder $scope) use ($activeAssignmentIds, $user) {
                $scope->whereIn('approver_assignment_id', $activeAssignmentIds)
                    ->orWhere(function (Builder $personal) use ($user) {
                        $personal->where('status', 'approved')->whereHas('entries', fn (Builder $entries) => $entries->where('user_id', $user->id));
                    });
            }))
            ->when(! $isAdmin && ! $assignment && ! $activeAssignmentIds, fn (Builder $q) => $q->where('status', 'approved')->whereHas('entries', fn (Builder $entries) => $entries->where('user_id', $user->id)))
            ->orderBy('unit_id')->get();

        $changes = WorkShiftChange::query()->with(['schedule.unit', 'entry.shiftType', 'absentUser', 'substitute', 'requester'])
            ->where(function (Builder $q) use ($user, $activeAssignmentIds, $isAdmin) {
                $q->where('requested_by', $user->id);
                if ($activeAssignmentIds) $q->orWhereIn('approver_assignment_id', $activeAssignmentIds);
                if ($isAdmin) $q->orWhereIn('status', ['pending', 'revision']);
            })
            ->whereHas('schedule', fn (Builder $q) => $q->whereDate('period_start', $period))
            ->latest()->get();

        $units = $isAdmin
            ? \App\Models\MasterBackend\SettingUser\Unit::query()->orderBy('nama_unit')->get()
            : ($assignment ? \App\Models\MasterBackend\SettingUser\Unit::query()->whereKey($assignment->position?->unit_id)->get() : collect());
        $visibleUnitIds = $schedules->pluck('unit_id')->merge($units->pluck('id'))->unique()->values();
        $users = User::query()->whereIn('unit_id', $visibleUnitIds)->where('status_user', 'aktif')->whereHas('roles', fn (Builder $q) => $q->where('nama_role', 'Pegawai'))->orderBy('nama')->get(['id', 'nama', 'nip', 'unit_id']);

        return view('work-shifts.index', [
            'month' => $month,
            'period' => $period,
            'schedules' => $schedules,
            'changes' => $changes,
            'units' => $units,
            'users' => $users,
            'shifts' => WorkShiftType::query()->where('is_active', true)->orderBy('starts_at')->get(),
            'shiftTypes' => WorkShiftType::query()->orderBy('starts_at')->get(),
            'canManage' => (bool) $assignment || $isAdmin,
            'canApprove' => (bool) $activeAssignmentIds || $isAdmin,
            'isAdmin' => $isAdmin,
            'assignment' => $assignment,
        ]);
    }

    public function create(Request $request)
    {
        $user = $request->user();
        $assignment = $this->pjAssignment($user);
        abort_unless($assignment || $this->isAdmin($user), 403, 'Penyusunan jadwal hanya untuk PJ Kasir dengan assignment aktif.');
        $unitId = $this->isAdmin($user) ? $request->query('unit_id') : $assignment->position?->unit_id;
        abort_unless($unitId, 422, 'Pilih unit untuk membuat jadwal.');
        abort_unless($this->isAdmin($user) || (string) $unitId === (string) $assignment->position?->unit_id, 403);

        $month = $request->query('month', now()->format('Y-m'));
        abort_unless(preg_match('/^\d{4}-\d{2}$/', $month) === 1, 422);
        $period = Carbon::createFromFormat('Y-m-d', $month . '-01')->startOfMonth();
        $schedule = WorkShiftSchedule::query()->where('unit_id', $unitId)->whereDate('period_start', $period)->where('created_by', $user->id)->whereIn('status', ['draft', 'revision'])->first();
        $schedule?->load('entries');
        $users = User::query()->where('unit_id', $unitId)->where('status_user', 'aktif')->whereHas('roles', fn (Builder $q) => $q->where('nama_role', 'Pegawai'))->orderBy('nama')->get(['id', 'nama', 'nip']);

        return view('work-shifts.edit', [
            'unit' => \App\Models\MasterBackend\SettingUser\Unit::findOrFail($unitId),
            'period' => $period,
            'schedule' => $schedule,
            'users' => $users,
            'shifts' => WorkShiftType::query()->where('is_active', true)->orderBy('starts_at')->get(),
        ]);
    }

    public function store(Request $request)
    {
        $user = $request->user();
        $assignment = $this->pjAssignment($user);
        $isAdmin = $this->isAdmin($user);
        abort_unless($assignment || $isAdmin, 403);
        $data = $request->validate([
            'unit_id' => ['required', 'uuid', 'exists:units,id'],
            'month' => ['required', 'date_format:Y-m'],
            'entries' => ['required', 'array', 'min:1'],
            'entries.*.date' => ['required', 'date_format:Y-m-d'],
            'entries.*.shift_type_id' => ['required', 'uuid', 'exists:work_shift_types,id'],
            'entries.*.user_id' => ['required', 'uuid', 'exists:users,id'],
            'entries.*.note' => ['nullable', 'string', 'max:500'],
        ]);
        abort_unless($isAdmin || (string) $data['unit_id'] === (string) $assignment->position?->unit_id, 403);
        $period = Carbon::createFromFormat('Y-m-d', $data['month'] . '-01')->startOfMonth();
        $lastDay = $period->copy()->endOfMonth();

        foreach ($data['entries'] as $i => $entry) {
            $date = Carbon::parse($entry['date']);
            if (! $date->betweenIncluded($period, $lastDay)) {
                return back()->withInput()->withErrors(["entries.$i.date" => 'Tanggal shift harus berada pada bulan kalender yang dipilih.']);
            }
            if (! User::query()->whereKey($entry['user_id'])->where('unit_id', $data['unit_id'])->where('status_user', 'aktif')->whereHas('roles', fn (Builder $q) => $q->where('nama_role', 'Pegawai'))->exists()) {
                return back()->withInput()->withErrors(["entries.$i.user_id" => 'Pegawai harus memiliki role Pegawai, berstatus aktif, dan berada pada unit jadwal.']);
            }
            $shift = WorkShiftType::query()->whereKey($entry['shift_type_id'])->where('is_active', true)->firstOrFail();
            $start = Carbon::parse($entry['date'] . ' ' . $shift->starts_at);
            $end = Carbon::parse($entry['date'] . ' ' . $shift->ends_at);
            if ($end->lessThanOrEqualTo($start)) $end->addDay();
            foreach ($data['entries'] as $otherIndex => $other) {
                if ($otherIndex <= $i || $other['user_id'] !== $entry['user_id']) continue;
                $otherShift = WorkShiftType::query()->find($other['shift_type_id']);
                if (! $otherShift) continue;
                $otherStart = Carbon::parse($other['date'] . ' ' . $otherShift->starts_at);
                $otherEnd = Carbon::parse($other['date'] . ' ' . $otherShift->ends_at);
                if ($otherEnd->lessThanOrEqualTo($otherStart)) $otherEnd->addDay();
                if ($start->lt($otherEnd) && $end->gt($otherStart)) {
                    return back()->withInput()->withErrors(["entries.$otherIndex.user_id" => 'Pegawai memiliki shift yang waktunya bertumpang tindih.']);
                }
            }
        }

        $approver = $this->findApprover($assignment);
        if (! $approver && ! $isAdmin) return back()->withInput()->withErrors(['workflow' => 'Tidak ditemukan atasan aktif pada hirarki assignment PJ Kasir.']);
        DB::transaction(function () use ($data, $user, $period, $approver, $isAdmin) {
            // Serialize schedule creation per unit so concurrent requests cannot
            // both choose the same version for the same period.
            \App\Models\MasterBackend\SettingUser\Unit::query()
                ->whereKey($data['unit_id'])
                ->lockForUpdate()
                ->firstOrFail();

            $schedule = WorkShiftSchedule::query()->where('unit_id', $data['unit_id'])->whereDate('period_start', $period)->where('created_by', $user->id)->whereIn('status', ['draft', 'revision'])->lockForUpdate()->first();
            if (! $schedule) {
                $nextVersion = ((int) WorkShiftSchedule::query()
                    ->where('unit_id', $data['unit_id'])
                    ->whereDate('period_start', $period)
                    ->max('version')) + 1;

                $schedule = WorkShiftSchedule::create([
                    'unit_id' => $data['unit_id'], 'period_start' => $period->toDateString(),
                    'version' => $nextVersion, 'created_by' => $user->id, 'status' => 'draft',
                ]);
            }
            $schedule->entries()->delete();
            foreach ($data['entries'] as $entry) {
                $shiftType = WorkShiftType::query()->findOrFail($entry['shift_type_id']);
                $schedule->entries()->create([
                    'shift_date' => $entry['date'], 'shift_type_id' => $entry['shift_type_id'],
                    'user_id' => $entry['user_id'], 'starts_at' => $shiftType->starts_at,
                    'ends_at' => $shiftType->ends_at, 'note' => $entry['note'] ?? null,
                ]);
            }
            $schedule->update(['approver_assignment_id' => $approver?->id]);
        });
        return redirect()->route('work-shifts.index', ['month' => $data['month']])->with('success', 'Draft jadwal tersimpan. Periksa kalender lalu ajukan untuk validasi.');
    }

    public function submit(Request $request, WorkShiftSchedule $schedule)
    {
        $this->assertScheduleOwnerOrAdmin($request, $schedule);
        abort_unless(in_array($schedule->status, ['draft', 'revision'], true) && $schedule->entries()->exists(), 422, 'Jadwal harus berisi shift sebelum diajukan.');
        $assignment = $this->pjAssignment($request->user());
        $approver = $this->findApprover($assignment);
        abort_unless($approver || $this->isAdmin($request->user()), 422, 'Atasan aktif belum ditemukan.');
        DB::transaction(function () use ($schedule, $approver, $request) {
            $locked = WorkShiftSchedule::query()->with(['entries.user', 'entries.shiftType'])->lockForUpdate()->findOrFail($schedule->id);
            $version = (int) ($locked->versions()->max('version') ?? 0) + 1;
            $snapshot = $locked->entries->map(fn (WorkShiftEntry $entry) => [
                'entry_id' => $entry->id, 'date' => $entry->shift_date->toDateString(),
                'shift_type_id' => $entry->shift_type_id, 'shift_name' => $entry->shiftType?->name,
                'starts_at' => $entry->starts_at, 'ends_at' => $entry->ends_at,
                'user_id' => $entry->user_id, 'user_name' => $entry->user?->nama, 'note' => $entry->note,
            ])->values()->all();
            $locked->versions()->create(['version' => $version, 'snapshot' => $snapshot, 'submitted_by' => $request->user()->id]);
            $locked->update(['version' => $version, 'status' => 'pending', 'approver_assignment_id' => $approver?->id, 'submitted_at' => now(), 'decided_by' => null, 'decided_at' => null, 'decision_note' => null]);
        });
        return back()->with('success', 'Jadwal diajukan kepada atasan untuk divalidasi.');
    }

    public function decide(Request $request, WorkShiftSchedule $schedule)
    {
        $data = $request->validate(['decision' => ['required', Rule::in(['approved', 'revision', 'rejected'])], 'note' => ['nullable', 'string', 'max:5000']]);
        abort_unless($data['decision'] === 'approved' || filled($data['note']), 422, 'Catatan wajib untuk revisi atau penolakan.');
        $this->assertCanApprove($request, $schedule->approver_assignment_id);
        abort_unless($schedule->status === 'pending', 422, 'Jadwal ini tidak sedang menunggu validasi.');
        $schedule->update(['status' => $data['decision'], 'decided_by' => $request->user()->id, 'decided_at' => now(), 'decision_note' => $data['note'] ?? null]);
        return back()->with('success', 'Keputusan jadwal berhasil dicatat.');
    }

    public function requestChange(Request $request, WorkShiftEntry $entry)
    {
        $data = $request->validate([
            'reason_type' => ['required', Rule::in(['izin', 'cuti', 'sakit'])],
            'reason_note' => ['nullable', 'string', 'max:2000'],
            'substitute_user_id' => ['nullable', 'uuid', 'exists:users,id'],
            'is_emergency' => ['nullable', 'boolean'],
        ]);
        $entry->load('schedule');
        abort_unless($entry->schedule->status === 'approved', 422, 'Perubahan hanya dapat diajukan pada jadwal yang sudah disetujui.');
        $this->assertScheduleOwnerOrAdmin($request, $entry->schedule);
        abort_if(WorkShiftChange::query()->where('entry_id', $entry->id)->where('status', 'pending')->exists(), 422, 'Perubahan untuk shift ini masih menunggu validasi.');
        $substituteId = $data['substitute_user_id'] ?? null;
        abort_unless(! $substituteId || (string) $substituteId !== (string) $entry->user_id, 422, 'Pengganti harus berbeda dari pegawai yang berhalangan.');
        if ($substituteId) {
            $valid = User::query()->whereKey($substituteId)->where('unit_id', $entry->schedule->unit_id)->where('status_user', 'aktif')->whereHas('roles', fn (Builder $q) => $q->where('nama_role', 'Pegawai'))->exists();
            abort_unless($valid, 422, 'Pengganti harus memiliki role Pegawai, berstatus aktif, dan berada pada unit yang sama.');
            $already = WorkShiftEntry::query()->where('schedule_id', $entry->schedule_id)->whereDate('shift_date', $entry->shift_date)->where('user_id', $substituteId)->exists();
            abort_unless(! $already, 422, 'Pengganti sudah mendapat shift pada tanggal ini.');
        }
        $owner = User::query()->find($entry->schedule->created_by);
        $pj = $owner ? $this->pjAssignment($owner) : null;
        $approver = $this->findApprover($pj);
        abort_unless($approver || $this->isAdmin($request->user()), 422, 'Atasan aktif belum ditemukan.');
        WorkShiftChange::create([
            'schedule_id' => $entry->schedule_id, 'entry_id' => $entry->id, 'absent_user_id' => $entry->user_id,
            'substitute_user_id' => $substituteId, 'reason_type' => $data['reason_type'], 'reason_note' => $data['reason_note'] ?? null,
            'is_emergency' => (bool) ($data['is_emergency'] ?? false), 'status' => 'pending', 'requested_by' => $request->user()->id,
            'approver_assignment_id' => $approver?->id,
        ]);
        return back()->with('success', 'Perubahan ketidakhadiran tercatat dan menunggu validasi atasan.');
    }

    public function decideChange(Request $request, WorkShiftChange $change)
    {
        $data = $request->validate(['decision' => ['required', Rule::in(['approved', 'revision', 'rejected'])], 'note' => ['nullable', 'string', 'max:5000']]);
        abort_unless($data['decision'] === 'approved' || filled($data['note']), 422, 'Catatan wajib untuk revisi atau penolakan.');
        $this->assertCanApprove($request, $change->approver_assignment_id);
        abort_unless($change->status === 'pending', 422, 'Perubahan ini tidak sedang menunggu validasi.');
        DB::transaction(function () use ($change, $data, $request) {
            $change->update(['status' => $data['decision'], 'decided_by' => $request->user()->id, 'decided_at' => now(), 'decision_note' => $data['note'] ?? null]);
            if ($data['decision'] === 'approved') $change->entry()->update(['user_id' => $change->substitute_user_id]);
        });
        return back()->with('success', 'Keputusan perubahan shift berhasil dicatat.');
    }

    public function saveShiftType(Request $request)
    {
        abort_unless($this->isAdmin($request->user()), 403);
        $data = $request->validate(['id' => ['nullable', 'uuid', 'exists:work_shift_types,id'], 'name' => ['required', 'string', 'max:80', Rule::unique('work_shift_types', 'name')->ignore($request->input('id'))], 'starts_at' => ['required', 'date_format:H:i'], 'ends_at' => ['required', 'date_format:H:i'], 'is_active' => ['nullable', 'boolean']]);
        $shift = isset($data['id']) ? WorkShiftType::findOrFail($data['id']) : new WorkShiftType();
        $shift->fill(['name' => $data['name'], 'starts_at' => $data['starts_at'], 'ends_at' => $data['ends_at'], 'is_active' => $request->boolean('is_active')]);
        $shift->save();
        return back()->with('success', 'Konfigurasi shift tersimpan.');
    }

    private function assertScheduleOwnerOrAdmin(Request $request, WorkShiftSchedule $schedule): void
    {
        abort_unless((string) $schedule->created_by === (string) $request->user()->id || $this->isAdmin($request->user()), 403);
    }

    private function assertCanApprove(Request $request, ?string $assignmentId): void
    {
        $user = $request->user();
        abort_unless($this->isAdmin($user) || ($assignmentId && PositionAssignment::query()->whereKey($assignmentId)->where('user_id', $user->id)->where('is_active', true)->whereDate('tanggal_mulai', '<=', today())->where(fn (Builder $q) => $q->whereNull('tanggal_selesai')->orWhereDate('tanggal_selesai', '>=', today()))->exists()), 403, 'Approval ini bukan untuk assignment aktif Anda.');
    }

    private function pjAssignment(User $user): ?PositionAssignment
    {
        return PositionAssignment::query()->with('position')->where('user_id', $user->id)->where('is_active', true)->whereDate('tanggal_mulai', '<=', today())->where(fn (Builder $q) => $q->whereNull('tanggal_selesai')->orWhereDate('tanggal_selesai', '>=', today()))->whereHas('position', fn (Builder $q) => $q->whereRaw('LOWER(TRIM(nama_jabatan)) = ?', ['pj kasir']))->orderByDesc('tanggal_mulai')->first();
    }

    private function activeAssignments(User $user)
    {
        return PositionAssignment::query()->with('position')->where('user_id', $user->id)->where('is_active', true)->whereDate('tanggal_mulai', '<=', today())->where(fn (Builder $q) => $q->whereNull('tanggal_selesai')->orWhereDate('tanggal_selesai', '>=', today()))->get();
    }

    private function findApprover(?PositionAssignment $assignment): ?PositionAssignment
    {
        $position = $assignment?->position;
        $seen = [];
        while ($position?->parent_id && ! in_array($position->parent_id, $seen, true)) {
            $seen[] = $position->parent_id;
            $position = Position::query()->find($position->parent_id);
            if (! $position) break;
            $candidate = PositionAssignment::query()->with('position')->where('position_id', $position->id)->where('is_active', true)->whereDate('tanggal_mulai', '<=', today())->where(fn (Builder $q) => $q->whereNull('tanggal_selesai')->orWhereDate('tanggal_selesai', '>=', today()))->whereHas('user', fn (Builder $q) => $q->where('status_user', 'aktif'))->orderByDesc('tanggal_mulai')->first();
            if ($candidate) return $candidate;
        }
        return null;
    }

    private function isAdmin(User $user): bool
    {
        return $user->hasRole('Administrator') || $user->hasRole('Super Admin');
    }
}
