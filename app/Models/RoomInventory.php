<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RoomInventory extends Model
{
    protected $fillable = [
        'room_id',
        'reservation_id',
        'student_id',
        'inspection_type',
        'inspected_by',
        'inspection_date',
        'mattress_condition',
        'bed_frame_condition',
        'study_desk_condition',
        'study_chair_condition',
        'wardrobe_condition',
        'keys_issued',
        'curtains_condition',
        'electrical_fixtures_condition',
        'damage_fee',
        'student_signature_confirmed',
        'status',
        'remarks',
    ];

    protected $casts = [
        'inspection_date' => 'date',
        'keys_issued' => 'boolean',
        'student_signature_confirmed' => 'boolean',
        'damage_fee' => 'decimal:2',
    ];

    public function room(): BelongsTo
    {
        return $this->belongsTo(Room::class);
    }

    public function reservation(): BelongsTo
    {
        return $this->belongsTo(Reservation::class);
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(User::class, 'student_id');
    }

    public function inspector(): BelongsTo
    {
        return $this->belongsTo(User::class, 'inspected_by');
    }
}
