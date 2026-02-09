<?php

use Aftandilmmd\OderoPayment\Contracts\OderoServiceInterface;
use Aftandilmmd\OderoPayment\DTOs\Response\CheckoutInitResponse;
use Aftandilmmd\OderoPayment\DTOs\Response\PaymentResponse;
use Aftandilmmd\OderoPaymentLaravel\Facades\Odero;

it('initializes checkout payment', function () {
    fakeOdero([
        mockResponse(loadFixture('checkout-init')),
    ]);

    $response = app(OderoServiceInterface::class)->initCheckout([
        'price' => 100.0,
        'paidPrice' => 100.0,
        'currency' => 'AZN',
        'paymentGroup' => 'PRODUCT',
        'conversationId' => 'conv-123',
        'items' => [['name' => 'Test', 'price' => 100.0]],
    ]);

    expect($response)
        ->toBeInstanceOf(CheckoutInitResponse::class)
        ->token->toBe('ckm-test-token-123')
        ->pageUrl->toBe('https://sbx-payment.odero.az/ckm-test-token-123')
        ->tokenExpireDate->toBe('2026-03-01T12:00:00')
        ->isSuccessful()->toBeTrue();
});

it('retrieves checkout payment', function () {
    fakeOdero([
        mockResponse(loadFixture('payment')),
    ]);

    $response = app(OderoServiceInterface::class)->retrieveCheckout('ckm-test-token-123');

    expect($response)
        ->toBeInstanceOf(PaymentResponse::class)
        ->id->toBe(12345)
        ->paymentStatus->toBe('SUCCESS');
});

it('can use facade to init checkout', function () {
    fakeOdero([
        mockResponse(loadFixture('checkout-init')),
    ]);

    $response = Odero::initCheckout([
        'price' => 100.0,
        'paidPrice' => 100.0,
        'currency' => 'AZN',
    ]);

    expect($response)->toBeInstanceOf(CheckoutInitResponse::class);
});
