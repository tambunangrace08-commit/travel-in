<?php

namespace App\Services;

use App\Models\City;
use App\Models\Trip;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

class TripSearchService
{
    public function __construct(private DistanceService $distances) {}

    public function cityOptions(): array
    {
        return City::query()
            ->orderBy('name')
            ->get(['id', 'name', 'province'])
            ->map(fn (City $city): array => [
                'id' => $city->id,
                'label' => $city->name.' — '.$city->province,
            ])
            ->all();
    }

    public function search(array $filters, ?User $viewer): LengthAwarePaginator
    {
        $origin = City::query()->findOrFail((int) $filters['origin_city_id']);
        $radius = (float) config('travelin.search_radius_km', 50);

        $trips = $this->eligibleTripsQuery(
            (int) $filters['destination_city_id'],
            (int) $filters['seats'],
            $origin,
            $viewer,
            $filters['departure_date'],
        )
            ->get()
            ->map(fn (Trip $trip): ?Trip => $this->withPickupDistance($trip, $origin, $radius))
            ->filter();

        if (isset($filters['passenger_lat'], $filters['passenger_lng'])) {
            $trips = $trips
                ->map(fn (Trip $trip): Trip => $this->withPassengerDistance(
                    $trip,
                    (float) $filters['passenger_lat'],
                    (float) $filters['passenger_lng'],
                ))
                ->sortBy(fn (Trip $trip): float => $trip->distance_km ?? PHP_FLOAT_MAX)
                ->values();

            $nearestTrip = $trips->first(fn (Trip $trip): bool => $trip->distance_km !== null);
            $nearestTrip?->setAttribute('is_nearest', true);
        } else {
            $trips = $trips
                ->sort(fn (Trip $left, Trip $right): int => $this->compareTrips($left, $right, $filters['urut'], $origin->id))
                ->values();
        }

        return $this->paginate($trips);
    }

    public function alternateDates(array $filters, ?User $viewer): array
    {
        $origin = City::query()->findOrFail((int) $filters['origin_city_id']);
        $radius = (float) config('travelin.search_radius_km', 50);

        return $this->eligibleTripsQuery(
            (int) $filters['destination_city_id'],
            (int) $filters['seats'],
            $origin,
            $viewer,
            null,
        )
            ->get()
            ->filter(fn (Trip $trip): bool => $trip->open_at
                ->copy()
                ->timezone(config('app.display_timezone'))
                ->toDateString() !== $filters['departure_date'])
            ->filter(fn (Trip $trip): bool => $this->isWithinRadius($trip, $origin, $radius))
            ->groupBy(fn (Trip $trip): string => $trip->open_at
                ->copy()
                ->timezone(config('app.display_timezone'))
                ->toDateString())
            ->map(fn (Collection $trips, string $date): array => [
                'date' => $date,
                'count' => $trips->count(),
            ])
            ->sort(function (array $left, array $right) use ($filters): int {
                $timezone = config('app.display_timezone');
                $selectedDate = Carbon::parse($filters['departure_date'], $timezone);
                $leftDistance = abs($selectedDate->diffInDays(Carbon::parse($left['date'], $timezone), false));
                $rightDistance = abs($selectedDate->diffInDays(Carbon::parse($right['date'], $timezone), false));

                return $leftDistance <=> $rightDistance
                    ?: strcmp($left['date'], $right['date']);
            })
            ->take(3)
            ->values()
            ->all();
    }

    private function eligibleTripsQuery(
        int $destinationCityId,
        int $seats,
        City $origin,
        ?User $viewer,
        ?string $date,
    ): Builder {
        [$minLatitude, $maxLatitude, $minLongitude, $maxLongitude] = $this->originBounds(
            $origin,
            (float) config('travelin.search_radius_km', 50),
        );

        $query = Trip::query()
            ->with([
                'driver:id,name,is_suspended',
                'driver.driverProfile:id,user_id,vehicle_type,vehicle_model,car_photos,avg_rating,total_reviews',
                'originCity:id,name,province,latitude,longitude',
                'destinationCity:id,name,province',
            ])
            ->where('status', 'open')
            ->where('destination_city_id', $destinationCityId)
            ->where('available_seats', '>=', $seats)
            ->where('open_at', '<=', now()->addDays(7))
            ->where('open_at', '>=', now()->subHours((int) config('travelin.trip_stale_hours', 48)))
            ->whereHas('driver', function (Builder $driverQuery): void {
                $driverQuery->where('is_suspended', false)
                    ->whereHas('driverProfile', fn (Builder $profileQuery) => $profileQuery->where('status', 'approved'));
            })
            ->whereHas('originCity', function (Builder $cityQuery) use (
                $origin,
                $minLatitude,
                $maxLatitude,
                $minLongitude,
                $maxLongitude,
            ): void {
                $cityQuery->where('id', $origin->id)
                    ->orWhere(function (Builder $nearbyQuery) use (
                        $minLatitude,
                        $maxLatitude,
                        $minLongitude,
                        $maxLongitude,
                    ): void {
                        $nearbyQuery->whereBetween('latitude', [$minLatitude, $maxLatitude])
                            ->whereBetween('longitude', [$minLongitude, $maxLongitude]);
                    });
            });

        if ($date !== null) {
            [$start, $end] = $this->localDateBounds($date);
            $query->where('open_at', '>=', $start)->where('open_at', '<', $end);
        } else {
            $todayStart = Carbon::today(config('app.display_timezone'))->startOfDay()->utc();
            $query->where('open_at', '>=', $todayStart);
        }

        if ($viewer?->role === 'driver') {
            $query->where('driver_id', '!=', $viewer->id);
        }

        return $query;
    }

    private function localDateBounds(string $date): array
    {
        $start = Carbon::createFromFormat(
            'Y-m-d H:i:s',
            $date.' 00:00:00',
            config('app.display_timezone'),
        )->utc();

        return [$start, $start->copy()->addDay()];
    }

    private function originBounds(City $origin, float $radius): array
    {
        $latitude = (float) $origin->latitude;
        $longitude = (float) $origin->longitude;
        $latitudeDelta = $radius / 111.045;
        $longitudeDelta = $radius / (111.045 * max(abs(cos(deg2rad($latitude))), 0.000001));

        return [
            max(-90, $latitude - $latitudeDelta),
            min(90, $latitude + $latitudeDelta),
            max(-180, $longitude - $longitudeDelta),
            min(180, $longitude + $longitudeDelta),
        ];
    }

    private function withPickupDistance(Trip $trip, City $origin, float $radius): ?Trip
    {
        $distance = (int) $trip->origin_city_id === $origin->id
            ? 0.0
            : $this->distanceBetween($origin, $trip->originCity);

        if ($distance === null || $distance > $radius) {
            return null;
        }

        $trip->setAttribute('pickup_distance_km', $distance);
        $trip->setAttribute(
            'pickup_distance_label',
            $distance === 0.0
                ? 'Sama dengan kotamu'
                : number_format($distance, 1, ',', '.').' km dari kotamu',
        );

        return $trip;
    }

    private function withPassengerDistance(Trip $trip, float $latitude, float $longitude): Trip
    {
        $trip->setAttribute('is_nearest', false);

        if ($trip->driver_lat === null || $trip->driver_lng === null) {
            $trip->setAttribute('distance_km', null);
            $trip->setAttribute('pickup_distance_label', 'Lokasi driver belum diisi');

            return $trip;
        }

        $distance = $this->distances->haversine(
            (float) $trip->driver_lat,
            (float) $trip->driver_lng,
            $latitude,
            $longitude,
        );
        $trip->setAttribute('distance_km', $distance);
        $trip->setAttribute(
            'pickup_distance_label',
            $distance < 1
                ? number_format($distance * 1000, 0, ',', '.').' m dari lokasi Anda'
                : number_format($distance, 1, ',', '.').' km dari lokasi Anda',
        );

        return $trip;
    }

    private function isWithinRadius(Trip $trip, City $origin, float $radius): bool
    {
        if ((int) $trip->origin_city_id === $origin->id) {
            return true;
        }

        $distance = $this->distanceBetween($origin, $trip->originCity);

        return $distance !== null && $distance <= $radius;
    }

    private function distanceBetween(City $origin, ?City $destination): ?float
    {
        if (! $destination) {
            return null;
        }

        return \App\Support\GeoDistance::kilometers(
            (float) $origin->latitude,
            (float) $origin->longitude,
            (float) $destination->latitude,
            (float) $destination->longitude,
        );
    }

    private function compareTrips(Trip $left, Trip $right, string $sort, int $originCityId): int
    {
        $leftIsExact = (int) $left->origin_city_id === $originCityId;
        $rightIsExact = (int) $right->origin_city_id === $originCityId;

        if ($leftIsExact !== $rightIsExact) {
            return $leftIsExact ? -1 : 1;
        }

        $leftRating = (float) $left->driver->driverProfile->avg_rating;
        $rightRating = (float) $right->driver->driverProfile->avg_rating;
        $leftDistance = (float) $left->pickup_distance_km;
        $rightDistance = (float) $right->pickup_distance_km;

        $comparison = match ($sort) {
            'termurah' => (float) $left->price_per_seat <=> (float) $right->price_per_seat,
            'rating' => $rightRating <=> $leftRating,
            'terbaru_dibuka' => $right->open_at->getTimestamp() <=> $left->open_at->getTimestamp(),
            default => $leftDistance <=> $rightDistance,
        };

        if ($comparison !== 0) {
            return $comparison;
        }

        if ($sort !== 'terdekat') {
            $comparison = $leftDistance <=> $rightDistance;

            if ($comparison !== 0) {
                return $comparison;
            }
        }

        if ($sort !== 'rating') {
            $comparison = $rightRating <=> $leftRating;

            if ($comparison !== 0) {
                return $comparison;
            }
        }

        if ($sort !== 'terbaru_dibuka') {
            $comparison = $right->open_at->getTimestamp() <=> $left->open_at->getTimestamp();

            if ($comparison !== 0) {
                return $comparison;
            }
        }

        return $left->id <=> $right->id;
    }

    private function paginate(Collection $trips): LengthAwarePaginator
    {
        $perPage = (int) config('travelin.search_results_per_page', 10);
        $currentPage = LengthAwarePaginator::resolveCurrentPage();

        return (new LengthAwarePaginator(
            $trips->forPage($currentPage, $perPage)->values(),
            $trips->count(),
            $perPage,
            $currentPage,
            ['path' => LengthAwarePaginator::resolveCurrentPath()],
        ))->withQueryString();
    }
}
