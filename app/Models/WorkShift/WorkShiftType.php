<?php

namespace App\Models\WorkShift;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class WorkShiftType extends Model
{
    use HasUuids;

    protected $fillable = ['name', 'starts_at', 'ends_at', 'is_active'];

    protected $casts = ['is_active' => 'boolean'];
}
