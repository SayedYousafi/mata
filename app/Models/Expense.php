<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Expense extends Model
{
    protected $fillable = [
        'donation_id',
        'amount',
        'description',
        'spent_at',
    ];

    protected $casts = [
        'spent_at' => 'datetime',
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

    protected static function booted(): void
    {
        static::creating(function (Expense $expense) {

            $donation = $expense->donation()
                ->lockForUpdate()
                ->first();

            if (! $donation) {
                throw new \Exception('Invalid donation.');
            }

            $donation->handleOverspending($expense->amount);
        });
    }

}
