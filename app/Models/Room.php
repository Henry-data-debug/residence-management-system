<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Room extends Model
{
    protected $fillable = [
        'apartment_id',
        'room_number',
        'is_available',
    ];

    protected $hidden = [
        'created_at',
        'updated_at',
    ];

    public function apartment(): BelongsTo {
        return $this->belongsTo(Apartment::class);
    }

    public function reservations(): HasMany {
        return $this->hasMany(Reservation::class);
    }

    public function inventories(): HasMany {
        return $this->hasMany(RoomInventory::class);
    }
}
