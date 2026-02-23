<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Person extends Model
{
    protected $fillable = [
        'user_id', 'first_name', 'father_name', 'grand_name', 'family_name',
        'gender', 'phone', 'whatsapp', 'email', 'dob', 'dod',
        'father_id', 'mother_id', 'spouse_id', 'photo',
        'location', 'place', 'country_id', 'city_id', 'address', 'bio'
    ];

    protected $casts = [
        'dob' => 'date',
        'dod' => 'date',
    ];

    // Full name accessor
    public function getFullNameAttribute(): string
    {
        $parts = array_filter([
            $this->first_name,
            $this->father_name,
            $this->grand_name,
            $this->family_name
        ]);
        return implode(' ', $parts);
    }

    public function getShortNameAttribute(): string
    {
        return $this->first_name . ' ' . $this->father_name;
    }

    // Relationships
    public function father(): BelongsTo
    {
        return $this->belongsTo(Person::class, 'father_id');
    }

    public function mother(): BelongsTo
    {
        return $this->belongsTo(Person::class, 'mother_id');
    }

    public function spouse(): BelongsTo
    {
        return $this->belongsTo(Person::class, 'spouse_id');
    }

    public function childrenAsFather(): HasMany
    {
        return $this->hasMany(Person::class, 'father_id');
    }

    public function childrenAsMother(): HasMany
    {
        return $this->hasMany(Person::class, 'mother_id');
    }

    public function children(): HasMany
    {
        return $this->childrenAsFather->merge($this->childrenAsMother);
    }

    public function siblings()
    {
        return Person::where(function($q) {
            $q->where('father_id', $this->father_id)
              ->orWhere('mother_id', $this->mother_id);
        })
        ->where('id', '!=', $this->id)
        ->where('user_id', $this->user_id)
        ->get();
    }

    public function country(): BelongsTo
    {
        return $this->belongsTo(Country::class);
    }

    public function city(): BelongsTo
    {
        return $this->belongsTo(City::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    // Scope for user's family only
    public function scopeForUser($query, $userId)
    {
        return $query->where('user_id', $userId);
    }
}