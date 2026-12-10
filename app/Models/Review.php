<?php

namespace App\Models;

use Database\Factories\ReviewFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Review extends Model
{
    /** @use HasFactory<ReviewFactory> */
    use HasFactory;

    protected $fillable = [
        'booking_id',
        'trip_id',
        'driver_id',
        'passenger_id',
        'rating',
        'comment',
        'is_hidden',
    ];

    protected function casts(): array
    {
        return [
            'rating' => 'integer',
            'is_hidden' => 'boolean',
        ];
    }

    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }

    public function trip(): BelongsTo
    {
        return $this->belongsTo(Trip::class);
    }

    public function driver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'driver_id');
    }

    public function passenger(): BelongsTo
    {
        return $this->belongsTo(User::class, 'passenger_id');
    }

    public function getMaskedPassengerNameAttribute(): string
    {
        $parts = preg_split('/\s+/', trim((string) $this->passenger?->name)) ?: [];
        $firstName = $parts[0] ?? '';

        if ($firstName === '') {
            return 'Penumpang';
        }

        $lastName = end($parts);

        return count($parts) > 1 && $lastName !== false
            ? $firstName.' '.mb_substr($lastName, 0, 1).'.'
            : $firstName;
    }
}
