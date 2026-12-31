<?php

namespace App\Models\WorkShift;

use App\Models\MasterBackend\SettingUser\PositionAssignment;
use App\Models\MasterBackend\SettingUser\Unit;
use App\Models\MasterBackend\UserProfil\User;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class WorkShiftSchedule extends Model
{
    use HasUuids;

    protected $fillable = ['unit_id', 'period_start', 'version', 'status', 'created_by', 'approver_assignment_id', 'decided_by', 'submitted_at', 'decided_at', 'decision_note'];

    protected $casts = ['period_start' => 'date', 'submitted_at' => 'datetime', 'decided_at' => 'datetime'];

    public function unit() { return $this->belongsTo(Unit::class); }
    public function creator() { return $this->belongsTo(User::class, 'created_by'); }
    public function approverAssignment() { return $this->belongsTo(PositionAssignment::class, 'approver_assignment_id'); }
    public function entries() { return $this->hasMany(WorkShiftEntry::class, 'schedule_id')->orderBy('shift_date'); }
    public function changes() { return $this->hasMany(WorkShiftChange::class, 'schedule_id')->latest(); }
    public function versions() { return $this->hasMany(WorkShiftScheduleVersion::class, 'schedule_id'); }
}
