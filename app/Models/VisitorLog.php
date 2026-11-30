<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class VisitorLog extends Model
{
    protected $fillable = [
        'visitor_name',
        'visitor_id_number',
        'visitor_phone',
        'student_id',
        'room_number',
        'purpose',
        'check_in_time',
        'check_out_time',
        'status',
        'recorded_by',
        'security_notes',
    ];

    protected $casts = [
        'check_in_time' => 'datetime',
        'check_out_time' => 'datetime',
    ];

    public function student(): BelongsTo
    {
        return $this->belongsTo(User::class, 'student_id');
    }

    public function securityGuard(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }
}
