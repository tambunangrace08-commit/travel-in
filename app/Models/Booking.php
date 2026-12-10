<?php

namespace App\Models;

use App\Enums\StatusPerjalanan;
use Database\Factories\BookingFactory;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Booking extends Model
{
    /** @use HasFactory<BookingFactory> */
    use HasFactory;

    protected $fillable = [
        'trip_id',
        'passenger_id',
        'seats',
        'pickup_note',
        'pickup_lat',
        'pickup_lng',
        'pickup_address',
        'notes',
        'total_price',
        'status',
        'journey_status',
        'driver_menuju_lokasi_at',
        'dijemput_at',
        'diantar_at',
        'responded_at',
        'rejection_reason',
    ];

    protected function casts(): array
    {
        return [
            'seats' => 'integer',
            'total_price' => 'decimal:2',
            'responded_at' => 'datetime',
            'journey_status' => StatusPerjalanan::class,
            'driver_menuju_lokasi_at' => 'datetime',
            'dijemput_at' => 'datetime',
            'diantar_at' => 'datetime',
            'pickup_lat' => 'float',
            'pickup_lng' => 'float',
        ];
    }

    protected function journeyStatus(): Attribute
    {
        return Attribute::make(
            get: fn (mixed $value, array $attributes): StatusPerjalanan => $this->resolveJourneyStatus($value, $attributes),
            set: fn (mixed $value): string => $this->resolveJourneyStatus($value, $this->attributes)->value,
        );
    }

    private function resolveJourneyStatus(mixed $value, array $attributes): StatusPerjalanan
    {
        if ($value instanceof StatusPerjalanan) {
            return $value;
        }

        if (is_string($value)) {
            $status = StatusPerjalanan::tryFrom(trim($value));

            if ($status !== null) {
                return $status;
            }
        }

        $legacyStatus = is_string($value) ? trim($value) : null;
        $bookingStatus = $attributes['status'] ?? null;

        if (
            in_array($legacyStatus, ['completed', 'complete', 'delivered', 'finished'], true)
            || in_array($bookingStatus, ['completed', 'complete', 'delivered', 'finished'], true)
        ) {
            return StatusPerjalanan::SudahDiantar;
        }

        if (
            in_array($legacyStatus, ['picked_up', 'picked-up', 'sudah_dijemput'], true)
            || in_array($bookingStatus, ['picked_up', 'picked-up', 'sudah_dijemput'], true)
        ) {
            return StatusPerjalanan::SudahDijemput;
        }

        $isAcceptedLegacyStatus = in_array($legacyStatus, ['accepted', 'confirmed', 'paid'], true)
            || in_array($bookingStatus, ['accepted', 'confirmed', 'paid'], true);

        if ($isAcceptedLegacyStatus && $this->loadedTripIsOngoing()) {
            return StatusPerjalanan::DriverMenujuLokasi;
        }

        return StatusPerjalanan::MenungguDriver;
    }

    private function loadedTripIsOngoing(): bool
    {
        if (! $this->relationLoaded('trip')) {
            return false;
        }

        return $this->getRelation('trip')?->status === 'ongoing';
    }

    public function trip(): BelongsTo
    {
        return $this->belongsTo(Trip::class);
    }

    public function passenger(): BelongsTo
    {
        return $this->belongsTo(User::class, 'passenger_id');
    }

    public function review(): HasOne
    {
        return $this->hasOne(Review::class);
    }
}
