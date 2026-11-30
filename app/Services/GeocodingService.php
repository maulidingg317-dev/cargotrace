<?php

namespace App\Services;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

/**
 * OpenStreetMap Nominatim geocoding integration.
 * Free service; a descriptive User-Agent is required by its usage policy.
 */
class GeocodingService
{
    public function search(string $query): array
    {
        $query = trim($query);
        if ($query === '') {
            return ['ok' => false, 'error' => 'The search query is empty.'];
        }

        $cacheKey = 'cargotrace:geocode:'.sha1(mb_strtolower($query));
        $cached = Cache::get($cacheKey);
        if (is_array($cached)) {
            return $cached;
        }

        try {
            $base = rtrim((string) config('cargotrace.external.geocoding_url'), '/');

            $response = Http::timeout((int) config('cargotrace.external.timeout', 5))
                ->withHeaders([
                    'User-Agent' => (string) config('cargotrace.external.user_agent'),
                    'Accept' => 'application/json',
                ])
                ->get($base.'/search', [
                    'q' => $query,
                    'format' => 'jsonv2',
                    'limit' => 1,
                    'addressdetails' => 0,
                ]);

            if (! $response->successful()) {
                return ['ok' => false, 'error' => 'Geocoding service responded with HTTP '.$response->status().'.'];
            }

            $payload = $response->json();
            if (! is_array($payload) || $payload === []) {
                return ['ok' => false, 'error' => 'No matching location was found.'];
            }

            $first = $payload[0];
            if (! isset($first['lat'], $first['lon'])) {
                return ['ok' => false, 'error' => 'Geocoding service returned an unexpected response.'];
            }

            $result = [
                'ok' => true,
                'data' => [
                    'display_name' => $first['display_name'] ?? $query,
                    'latitude' => (float) $first['lat'],
                    'longitude' => (float) $first['lon'],
                    'source' => 'OpenStreetMap Nominatim',
                ],
            ];

            Cache::put($cacheKey, $result, now()->addSeconds((int) config('cargotrace.external.cache_seconds', 600)));

            return $result;
        } catch (ConnectionException|RequestException $e) {
            return ['ok' => false, 'error' => 'Geocoding service is currently unavailable.'];
        } catch (\Throwable $e) {
            report($e);

            return ['ok' => false, 'error' => 'Geocoding failed unexpectedly.'];
        }
    }
}