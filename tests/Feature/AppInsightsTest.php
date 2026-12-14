<?php

use App\Models\Link;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;

uses(RefreshDatabase::class);

const CONNECTION = 'InstrumentationKey=11111111-2222-3333-4444-555555555555;IngestionEndpoint=https://contoh.in.applicationinsights.azure.com/;LiveEndpoint=https://contoh.livediagnostics.monitor.azure.com/';

test('redirect is sent to application insights with its route pattern', function () {
    Http::fake();
    config(['services.app_insights.connection_string' => CONNECTION]);
    $link = Link::factory()->create(['is_active' => true, 'expires_at' => null]);

    $this->get("/{$link->code}")->assertStatus(302);

    Http::assertSent(fn (Request $request): bool => $request->url() === 'https://contoh.in.applicationinsights.azure.com/v2.1/track'
        && $request[0]['iKey'] === '11111111-2222-3333-4444-555555555555'
        && $request[0]['data']['baseData']['name'] === 'GET /{code}'
        && $request[0]['data']['baseData']['responseCode'] === '302'
        && preg_match('/^00\.\d{2}:\d{2}:\d{2}\.\d{6}$/', $request[0]['data']['baseData']['duration']) === 1);
});

test('nothing is sent without a connection string', function () {
    Http::fake();
    config(['services.app_insights.connection_string' => null]);

    $this->get('/health')->assertOk();

    Http::assertNothingSent();
});

test('redirect keeps working when application insights is down', function () {
    Http::fake(['*' => Http::response(status: 500)]);
    config(['services.app_insights.connection_string' => CONNECTION]);
    $link = Link::factory()->create(['is_active' => true, 'expires_at' => null]);

    $this->get("/{$link->code}")->assertStatus(302);
});
