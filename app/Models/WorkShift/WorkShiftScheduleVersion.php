<?php

namespace App\Models\WorkShift;

use App\Models\MasterBackend\UserProfil\User;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class WorkShiftScheduleVersion extends Model
{
    use HasUuids;

    protected $fillable = ['schedule_id', 'version', 'snapshot', 'submitted_by'];

    protected $casts = ['snapshot' => 'array'];

    public function schedule() { return $this->belongsTo(WorkShiftSchedule::class, 'schedule_id'); }
    public function submitter() { return $this->belongsTo(User::class, 'submitted_by'); }
}
