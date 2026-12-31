<?php

namespace App\Models\WorkShift;

use App\Models\MasterBackend\UserProfil\User;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class WorkShiftEntry extends Model
{
    use HasUuids;

    protected $fillable = ['schedule_id', 'shift_type_id', 'user_id', 'shift_date', 'starts_at', 'ends_at', 'note'];

    protected $casts = ['shift_date' => 'date'];

    public function schedule() { return $this->belongsTo(WorkShiftSchedule::class, 'schedule_id'); }
    public function shiftType() { return $this->belongsTo(WorkShiftType::class, 'shift_type_id'); }
    public function user() { return $this->belongsTo(User::class); }
    public function changes() { return $this->hasMany(WorkShiftChange::class, 'entry_id')->latest(); }
}
