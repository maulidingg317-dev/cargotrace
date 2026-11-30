<?php

namespace App\Services;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

/**
 * Open-Meteo integration (no API key required).
 * Weather data is operational context only; it is NOT used to predict delays.
 */
class WeatherService
{
    public function current(float $latitude, float $longitude): array
    {
        $cacheKey = sprintf('cargotrace:weather:%.4f:%.4f', $latitude, $longitude);
        $cached = Cache::get($cacheKey);
        if (is_array($cached)) {
            return $cached;
        }

        try {
            $base = rtrim((string) config('cargotrace.external.weather_url'), '/');

            $response = Http::timeout((int) config('cargotrace.external.timeout', 5))
                ->withHeaders(['Accept' => 'application/json'])
                ->get($base.'/v1/forecast', [
                    'latitude' => $latitude,
                    'longitude' => $longitude,
                    'current' => 'temperature_2m,precipitation,weather_code,wind_speed_10m',
                    'timezone' => 'auto',
                ]);

            if (! $response->successful()) {
                return ['ok' => false, 'error' => 'Weather service responded with HTTP '.$response->status().'.'];
            }

            $current = $response->json('current');
            if (! is_array($current) || ! isset($current['temperature_2m'])) {
                return ['ok' => false, 'error' => 'Weather service returned an unexpected response.'];
            }

            $code = isset($current['weather_code']) ? (int) $current['weather_code'] : null;

            $result = [
                'ok' => true,
                'data' => [
                    'temperature_c' => (float) $current['temperature_2m'],
                    'wind_speed_kmh' => isset($current['wind_speed_10m']) ? (float) $current['wind_speed_10m'] : null,
                    'precipitation_mm' => isset($current['precipitation']) ? (float) $current['precipitation'] : null,
                    'conditions' => $this->describeCode($code),
                    'observed_at' => $current['time'] ?? null,
                    'source' => 'Open-Meteo',
                ],
            ];

            Cache::put($cacheKey, $result, now()->addSeconds((int) config('cargotrace.external.cache_seconds', 600)));

            return $result;
        } catch (ConnectionException|RequestException $e) {
            return ['ok' => false, 'error' => 'Weather service is currently unavailable.'];
        } catch (\Throwable $e) {
            report($e);

            return ['ok' => false, 'error' => 'Weather lookup failed unexpectedly.'];
        }
    }

    public function describeCode(?int $code): string
    {
        return match (true) {
            $code === null => 'Unknown',
            $code === 0 => 'Clear sky',
            in_array($code, [1, 2, 3], true) => 'Partly cloudy',
            in_array($code, [45, 48], true) => 'Fog',
            $code >= 51 && $code <= 57 => 'Drizzle',
            $code >= 61 && $code <= 67 => 'Rain',
            $code >= 71 && $code <= 77 => 'Snow',
            $code >= 80 && $code <= 82 => 'Rain showers',
            $code >= 85 && $code <= 86 => 'Snow showers',
            $code >= 95 => 'Thunderstorm',
            default => 'Unknown',
        };
    }
}