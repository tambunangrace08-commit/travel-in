<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class City extends Model
{
    /** @use HasFactory<\Database\Factories\CityFactory> */
    use HasFactory;

    protected $fillable = ['name', 'province', 'latitude', 'longitude'];

    protected function casts(): array
    {
        return [
            'latitude' => 'float',
            'longitude' => 'float',
        ];
    }

    public function originTrips(): HasMany
    {
        return $this->hasMany(Trip::class, 'origin_city_id');
    }

    public function destinationTrips(): HasMany
    {
        return $this->hasMany(Trip::class, 'destination_city_id');
    }
}
