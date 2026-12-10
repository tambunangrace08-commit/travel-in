<?php

namespace App\Models;

use Database\Factories\TripFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Trip extends Model
{
    /** @use HasFactory<TripFactory> */
    use HasFactory;

    protected static function booted(): void
    {
        static::saving(function (Trip $trip): void {
            if ($trip->open_at !== null) {
                $trip->departure_date = $trip->open_at
                    ->copy()
                    ->timezone(config('app.display_timezone'))
                    ->toDateString();
            }
        });
    }

    protected $fillable = [
        'driver_id',
        'origin_city_id',
        'destination_city_id',
        'driver_lat',
        'driver_lng',
        'driver_address',
        'departure_date',
        'open_at',
        'price_per_seat',
        'total_seats',
        'available_seats',
        'notes',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'departure_date' => 'date',
            'open_at' => 'datetime',
            'driver_lat' => 'float',
            'driver_lng' => 'float',
            'price_per_seat' => 'decimal:2',
            'total_seats' => 'integer',
            'available_seats' => 'integer',
        ];
    }

    public function driver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'driver_id');
    }

    public function originCity(): BelongsTo
    {
        return $this->belongsTo(City::class, 'origin_city_id');
    }

    public function destinationCity(): BelongsTo
    {
        return $this->belongsTo(City::class, 'destination_city_id');
    }

    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class);
    }

    public function activeBookings(): HasMany
    {
        return $this->bookings()->whereIn('status', ['pending', 'accepted']);
    }

    public function hasActiveBookings(): bool
    {
        return $this->activeBookings()->exists();
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(Review::class);
    }

    public function publicReviews(): HasMany
    {
        return $this->reviews()->where('is_hidden', false);
    }
}
