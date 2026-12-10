<?php

namespace App\Http\Controllers;

use App\Http\Requests\SearchTripRequest;
use App\Services\TripSearchService;
use Illuminate\View\View;

class TripSearchController extends Controller
{
    public function home(TripSearchService $searches): View
    {
        return view('welcome', [
            'cityOptions' => $searches->cityOptions(),
            'filters' => ['seats' => 1, 'urut' => 'terdekat'],
        ]);
    }

    public function index(SearchTripRequest $request, TripSearchService $searches): View
    {
        $filters = array_merge(
            ['seats' => 1, 'urut' => 'terdekat'],
            $request->validated(),
        );
        $searched = $request->hasSearch();
        $trips = $searched ? $searches->search($filters, $request->user()) : null;
        $alternateDates = $searched && $trips->isEmpty()
            ? $searches->alternateDates($filters, $request->user())
            : [];

        return view('trips.search', [
            'cityOptions' => $searches->cityOptions(),
            'filters' => $filters,
            'searched' => $searched,
            'trips' => $trips,
            'alternateDates' => $alternateDates,
            'radiusKm' => config('travelin.search_radius_km', 50),
        ]);
    }
}
