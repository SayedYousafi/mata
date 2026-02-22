<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Donation extends Model
{
    protected $fillable = [
        'donor_id',
        'recorded_by', // user who recorded it
        'original_amount',      
        'original_currency',    
        'exchange_rate',        
        'amount',
        'note',
        'donated_at',
    ];

    protected $casts = [
        'donated_at' => 'date',
        'amount' => 'integer',
        'original_amount' => 'integer',  // ← ADD
        'exchange_rate' => 'decimal:6',  // ← ADD
    ];

    protected $appends = ['remaining_balance'];

    /*
    |--------------------------------------------------------------------------
    | Relationships
    |--------------------------------------------------------------------------
    */

    public function donor(): BelongsTo
    {
        return $this->belongsTo(Donor::class);
    }

    public function recordedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }

    public function distributions(): HasMany
    {
        return $this->hasMany(Distribution::class);
    }

    public function expenses(): HasMany
    {
        return $this->hasMany(Expense::class);
    }

    public function totalDistributed(): int
    {
        return (int) $this->distributions()->sum('amount');
    }
    public function totalExpenses(): int
    {
        return (int) $this->expenses()->sum('amount');
    }
    public function totalSpent(): int
    {
        return $this->totalDistributed() + $this->totalExpenses();
    }
    public function remainingBalance(): int
    {
        return $this->amount - $this->totalSpent();
    }

    public function getRemainingBalanceAttribute(): int
    {
        return $this->remainingBalance();
    }
    public static function totalPlatformBalance(): int
    {
        $totalDonations   = static::sum('amount');
        $totalDistributed = Distribution::sum('amount');
        $totalExpenses    = Expense::sum('amount');

        return $totalDonations - ($totalDistributed + $totalExpenses);
    }
    public function canSpend(int $amount): bool
    {
        return $amount <= $this->remainingBalance();
    }

    public function handleOverspending(int $amount): void
    {
        $policy = config('charity.overspending_policy');

        if ($this->canSpend($amount)) {
            return;
        }

        if ($policy === 'strict') {
            throw new \Exception('Insufficient donation balance.');
        }

        if ($policy === 'warn') {
            logger()->warning('Overspending detected', [
                'donation_id'       => $this->id,
                'attempted_amount'  => $amount,
                'remaining_balance' => $this->remainingBalance(),
            ]);
        }

        // allow → do nothing
    }

}
