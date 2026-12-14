<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

class TrackRequestInAppInsights
{
    public function handle(Request $request, Closure $next): Response
    {
        $request->attributes->set('insights_start', microtime(true));

        return $next($request);
    }

    /**
     * Dikirim setelah respons diterima pengguna, jadi tidak memperlambat redirect.
     */
    public function terminate(Request $request, Response $response): void
    {
        $connection = (string) config('services.app_insights.connection_string');

        if ($connection === '') {
            return;
        }

        $seconds = microtime(true) - (defined('LARAVEL_START') ? LARAVEL_START : $request->attributes->get('insights_start'));
        parse_str(str_replace(';', '&', $connection), $parts);

        // Pola route (GET /{code}), bukan URL asli, supaya semua redirect dirata-rata bersama.
        $name = $request->method().' /'.ltrim($request->route()?->uri() ?? 'tidak-dikenal', '/');

        try {
            Http::timeout(2)->post(rtrim($parts['IngestionEndpoint'], '/').'/v2.1/track', [[
                'name' => 'Microsoft.ApplicationInsights.Request',
                'time' => now('UTC')->format('Y-m-d\TH:i:s.v\Z'),
                'iKey' => $parts['InstrumentationKey'],
                'tags' => [
                    'ai.cloud.role' => config('services.app_insights.role'),
                    'ai.operation.id' => $id = Str::random(32),
                    'ai.operation.name' => $name,
                ],
                'data' => [
                    'baseType' => 'RequestData',
                    'baseData' => [
                        'ver' => 2,
                        'id' => $id,
                        'name' => $name,
                        'duration' => '00.'.gmdate('H:i:s', (int) $seconds).sprintf('.%06d', fmod($seconds, 1) * 1_000_000),
                        'responseCode' => (string) $response->getStatusCode(),
                        'success' => $response->getStatusCode() < 400,
                        'url' => $request->url(),
                    ],
                ],
            ]])->throw();
        } catch (Throwable $exception) {
            // Pemantauan tidak boleh menjatuhkan aplikasi.
            report($exception);
        }
    }
}
