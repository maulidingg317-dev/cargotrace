<?php

/*
|--------------------------------------------------------------------------
| CargoTrace configuration
|--------------------------------------------------------------------------
| Group C scenario: Southeast Asia -> Australia.
| Delay threshold: 24 hours. Primary exception: documentation issue.
| KPI: exception resolution time.
|
| All values are configurable through environment variables so that the
| same codebase can serve other group scenarios during the assessment.
*/

return [
    'group' => env('CARGOTRACE_GROUP', 'C'),
    'route_label' => env('CARGOTRACE_ROUTE_LABEL', 'Southeast Asia to Australia'),
    'primary_exception' => env('CARGOTRACE_PRIMARY_EXCEPTION', 'DOCUMENTATION_ISSUE'),
    'kpi' => env('CARGOTRACE_KPI', 'exception_resolution_time'),

    // Demo-seeded accounts share this password. Change it before any public
    // deployment so the well-known demo credentials cannot be used to log in.
    'demo_password' => env('CARGOTRACE_DEMO_PASSWORD', 'password'),

    'delay' => [
        // Delay at or above this value is considered critical (HIGH) for the group.
        'threshold_hours' => (int) env('CARGOTRACE_DELAY_THRESHOLD_HOURS', 24),

        // Deterministic severity bands. Group C: 0-6 LOW, >6-24 MEDIUM, >24 HIGH.
        'low_max_hours' => (int) env('CARGOTRACE_DELAY_LOW_MAX_HOURS', 6),
        'medium_max_hours' => (int) env(
            'CARGOTRACE_DELAY_MEDIUM_MAX_HOURS',
            env('CARGOTRACE_DELAY_THRESHOLD_HOURS', 24)
        ),
    ],

    // Allowed shipment status transitions. DELIVERED is terminal.
    'status_transitions' => [
        'CREATED' => ['BOOKED'],
        'BOOKED' => ['PICKED_UP'],
        'PICKED_UP' => ['IN_TRANSIT'],
        'IN_TRANSIT' => ['DELIVERED'],
        'DELIVERED' => [],
    ],

    'exception_transitions' => [
        'OPEN' => ['INVESTIGATING', 'RESOLVED'],
        'INVESTIGATING' => ['RESOLVED'],
        'RESOLVED' => [],
    ],

    'external' => [
        'geocoding_url' => env('CARGOTRACE_GEOCODING_URL', 'https://nominatim.openstreetmap.org'),
        'weather_url' => env('CARGOTRACE_WEATHER_URL', 'https://api.open-meteo.com'),
        'timeout' => (int) env('CARGOTRACE_HTTP_TIMEOUT', 5),
        'cache_seconds' => (int) env('CARGOTRACE_HTTP_CACHE_SECONDS', 600),
        'user_agent' => env('CARGOTRACE_HTTP_USER_AGENT', 'CargoTrace/1.0 (Web Programming 2 UAS project)'),
    ],
];