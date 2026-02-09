<?php

use Aftandilmmd\OderoPayment\Contracts\OderoServiceInterface;
use Aftandilmmd\OderoPayment\Services\OderoService;
use Aftandilmmd\OderoPaymentLaravel\Facades\Odero;

it('binds OderoServiceInterface in the container', function () {
    expect(app(OderoServiceInterface::class))
        ->toBeInstanceOf(OderoServiceInterface::class)
        ->toBeInstanceOf(OderoService::class);
});

it('resolves as singleton', function () {
    $first = app(OderoServiceInterface::class);
    $second = app(OderoServiceInterface::class);

    expect($first)->toBe($second);
});

it('resolves via odero alias', function () {
    expect(app('odero'))
        ->toBeInstanceOf(OderoServiceInterface::class);
});

it('resolves via facade', function () {
    fakeOdero([
        mockResponse(loadFixture('payment')),
    ]);

    $response = Odero::createPayment(['price' => 100.0]);

    expect($response->id)->toBe(12345);
});

it('merges config from package', function () {
    expect(config('odero.auth_version'))->toBe('V1')
        ->and(config('odero.timeout'))->toBe(30)
        ->and(config('odero.retry.times'))->toBe(3)
        ->and(config('odero.base_urls.az.sandbox'))->toBe('https://sbx-api-gateway.odero.az');
});

it('uses config values for api keys', function () {
    $mock = fakeOdero([
        mockResponse(loadFixture('payment')),
    ]);

    app(OderoServiceInterface::class)->createPayment(['price' => 50]);

    $request = $mock->history[0]['request'];

    expect($request->getHeaderLine('x-api-key'))->toBe('test-api-key');
});
