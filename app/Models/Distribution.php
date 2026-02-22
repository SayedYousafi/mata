<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Distribution extends Model
{
    protected $fillable = [
        'donation_id',
        'recipient_id',
        'amount',
        'note',
        'distributed_at',
    ];

    protected $casts = [
        'distributed_at' => 'datetime',
    ];

    /*
    |--------------------------------------------------------------------------
    | Relationships
    |--------------------------------------------------------------------------
    */

    public function donation(): BelongsTo
    {
        return $this->belongsTo(Donation::class);
    }

    public function recipient(): BelongsTo
    {
        return $this->belongsTo(Recipient::class);
    }
    protected static function booted(): void
    {
        static::creating(function (Distribution $distribution) {

            $donation = $distribution->donation()
                ->lockForUpdate()
                ->first();

            if (! $donation) {
                throw new \Exception('Invalid donation.');
            }

            $donation->handleOverspending($distribution->amount);
        });
    }

}
