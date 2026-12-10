<?php

namespace App\Models;

use Database\Factories\DriverProfileFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class DriverProfile extends Model
{
    /** @use HasFactory<DriverProfileFactory> */
    use HasFactory;

    protected $fillable = [
        'user_id',
        'vehicle_type',
        'vehicle_model',
        'vehicle_year',
        'vehicle_color',
        'license_plate',
        'passenger_seats',
        'car_photos',
        'driver_photo',
        'license_number',
        'license_photo',
        'national_id',
        'national_id_photo',
        'emergency_contact_name',
        'emergency_contact_phone',
        'status',
        'rejection_reason',
        'avg_rating',
        'total_reviews',
        'auto_accept',
    ];

    protected function casts(): array
    {
        return [
            'car_photos' => 'array',
            'vehicle_year' => 'integer',
            'passenger_seats' => 'integer',
            'avg_rating' => 'float',
            'total_reviews' => 'integer',
            'auto_accept' => 'boolean',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(Review::class, 'driver_id', 'user_id');
    }

    public function getMaskedPlateAttribute(): string
    {
        $plate = mb_strtoupper(preg_replace('/\s+/', ' ', trim((string) $this->license_plate)) ?? '');

        if (! preg_match('/^([A-Z]{1,3})\s+([0-9]{1,4})\s+([A-Z]{1,3})$/', $plate, $matches)) {
            return '***';
        }

        $visibleLength = max(0, strlen($matches[2]) - 2);
        $maskedNumber = substr($matches[2], 0, $visibleLength)
            .str_repeat('*', strlen($matches[2]) - $visibleLength);

        return $matches[1].' '.$maskedNumber.' '.$matches[3];
    }
}
