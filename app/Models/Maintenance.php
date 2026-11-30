<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Maintenance extends Model
{
    protected $table = 'maintenance';

    protected $fillable = [
        'reservation_id',
        'type',
        'description',
        'priority',
        'scheduled_date',
        'due_date',
        'assigned_to',
        'assigned_by',
        'status',
        'resolution_notes'
    ];

    protected $casts = [
        'scheduled_date' => 'datetime',
        'due_date' => 'datetime',
    ];

    protected $hidden = [
        'created_at',
        'updated_at'
    ];
    public function reservation(): BelongsTo {
        return $this->belongsTo(Reservation::class);
    }

    public function technician(): BelongsTo {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    public function assigner(): BelongsTo {
        return $this->belongsTo(User::class, 'assigned_by');
    }
}
