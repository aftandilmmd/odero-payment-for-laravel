<?php

use Aftandilmmd\OderoPayment\Contracts\OderoServiceInterface;
use Aftandilmmd\OderoPayment\DTOs\Response\PaymentResponse;
use Aftandilmmd\OderoPayment\DTOs\Response\ThreeDsInitResponse;

it('initializes 3ds payment', function () {
    fakeOdero([
        mockResponse(loadFixture('three-ds-init')),
    ]);

    $response = app(OderoServiceInterface::class)->init3dsPayment([
        'price' => 100.0,
        'paidPrice' => 100.0,
        'currency' => 'AZN',
        'callbackUrl' => 'https://example.com/callback',
        'card' => [
            'cardHolderName' => 'Test User',
            'cardNumber' => '4508034508034509',
            'expireYear' => '2030',
            'expireMonth' => '12',
            'cvc' => '000',
        ],
        'items' => [['name' => 'Test Product', 'price' => 100.0]],
    ]);

    expect($response)
        ->toBeInstanceOf(ThreeDsInitResponse::class)
        ->htmlContent->toBe('PGh0bWw+M0RTIEZvcm08L2h0bWw+')
        ->conversationId->toBe('conv-3ds-123')
        ->isSuccessful()->toBeTrue();
});

it('decodes 3ds html content', function () {
    fakeOdero([
        mockResponse(loadFixture('three-ds-init')),
    ]);

    $response = app(OderoServiceInterface::class)->init3dsPayment(['price' => 100.0]);

    expect($response->decodedHtml())->toBe('<html>3DS Form</html>');
});

it('completes 3ds payment', function () {
    $mock = fakeOdero([
        mockResponse(loadFixture('payment')),
    ]);

    $response = app(OderoServiceInterface::class)->complete3dsPayment(12345);

    expect($response)
        ->toBeInstanceOf(PaymentResponse::class)
        ->id->toBe(12345)
        ->paymentStatus->toBe('SUCCESS');

    $request = $mock->history[0]['request'];
    $body = json_decode($request->getBody()->getContents(), true);

    expect($request->getMethod())->toBe('POST')
        ->and($body['paymentId'])->toBe(12345);
});
