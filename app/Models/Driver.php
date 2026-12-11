<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Driver extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'license_number',
        'identity_number',
        'availability_status',
        'verification_status',
        'current_latitude',
        'current_longitude',
        'last_location_update',
    ];

    protected function casts(): array
    {
        return [
            'last_location_update' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function vehicles(): HasMany
    {
        return $this->hasMany(Vehicle::class);
    }

    public function assignments(): HasMany
    {
        return $this->hasMany(Assignment::class);
    }

    public function ratings(): HasMany
    {
        return $this->hasMany(Rating::class);
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(Review::class);
    }

    public function averageRating(): float
    {
        $avg = $this->reviews()->avg('driver_rating') ?? $this->ratings()->avg('rating');

        return round((float) $avg, 1) ?: 5.0;
    }

    public function totalCompletedDeliveries(): int
    {
        return $this->assignments()->where('status', 'Completed')->count();
    }
}
