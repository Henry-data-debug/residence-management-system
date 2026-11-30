<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Deposit extends Model
{

    protected static function booted()
    {
        static::saved(function ($deposit) {
            if ($deposit->status === 'approved') {
                $deposit->user()->update(['has_deposit' => true]);
                if ($deposit->reservation_id) {
                    $deposit->reservation()->update(['status' => 'completed']);
                }
            }
        });
    }
    
    protected $fillable = [
        'user_id',
        'reservation_id',
        'amount',
        'currency',
        'payment_method',
        'transaction_code',
        'date',
        'status',
        'notes',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function reservation(): BelongsTo
    {
        return $this->belongsTo(Reservation::class);
    }
}
