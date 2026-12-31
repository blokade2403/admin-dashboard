<?php

namespace App\Models\WorkShift;

use App\Models\MasterBackend\SettingUser\PositionAssignment;
use App\Models\MasterBackend\UserProfil\User;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class WorkShiftChange extends Model
{
    use HasUuids;

    protected $fillable = ['schedule_id', 'entry_id', 'absent_user_id', 'substitute_user_id', 'reason_type', 'reason_note', 'is_emergency', 'status', 'requested_by', 'approver_assignment_id', 'decided_by', 'decided_at', 'decision_note'];

    protected $casts = ['is_emergency' => 'boolean', 'decided_at' => 'datetime'];

    public function schedule() { return $this->belongsTo(WorkShiftSchedule::class, 'schedule_id'); }
    public function entry() { return $this->belongsTo(WorkShiftEntry::class, 'entry_id'); }
    public function absentUser() { return $this->belongsTo(User::class, 'absent_user_id'); }
    public function substitute() { return $this->belongsTo(User::class, 'substitute_user_id'); }
    public function approverAssignment() { return $this->belongsTo(PositionAssignment::class, 'approver_assignment_id'); }
    public function requester() { return $this->belongsTo(User::class, 'requested_by'); }
}
