<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CurfewLog extends Model
{
    protected $fillable = [
        'student_id',
        'entry_time',
        'curfew_limit',
        'minutes_late',
        'reason',
        'recorded_by',
        'disciplinary_action',
    ];

    protected $casts = [
        'entry_time' => 'datetime',
        'minutes_late' => 'integer',
    ];

    public function student(): BelongsTo
    {
        return $this->belongsTo(User::class, 'student_id');
    }

    public function recordedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }
}
