<?php

return [
    'search_radius_km' => 50,
    'search_results_per_page' => 10,
    'trip_stale_hours' => 48,
    'pickup_radius_km' => 30,
    // The public OSRM endpoint is for development only; configure a production routing service in the environment.
    'routing_service_url' => env('TRAVELIN_ROUTING_URL', 'https://router.project-osrm.org/route/v1'),
];
