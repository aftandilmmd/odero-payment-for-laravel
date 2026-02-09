<?php

require_once __DIR__.'/TestCase.php';

use Aftandilmmd\OderoPayment\Contracts\OderoServiceInterface;
use Aftandilmmd\OderoPayment\OderoFactory;
use Aftandilmmd\OderoPaymentLaravel\Tests\TestCase;
use GuzzleHttp\Client;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Middleware;
use GuzzleHttp\Psr7\Response;

pest()->extend(TestCase::class)->in('Feature');

function loadFixture(string $name): array
{
    return json_decode(
        file_get_contents(__DIR__.'/Fixtures/'.$name.'.json'),
        true
    );
}

function mockResponse(array|string $body, int $status = 200): Response
{
    $json = is_string($body) ? $body : json_encode($body);

    return new Response($status, [], $json);
}

/**
 * Rebind OderoServiceInterface in the container with a Guzzle mock.
 * Returns the history array reference via stdClass.
 */
function fakeOdero(array $responses): stdClass
{
    $container = new stdClass;
    $container->history = [];

    $mock = new MockHandler($responses);
    $stack = HandlerStack::create($mock);
    $stack->push(Middleware::history($container->history));
    $client = new Client(['handler' => $stack]);

    $config = config('odero');

    app()->singleton(OderoServiceInterface::class, fn () => OderoFactory::create($config, $client));

    return $container;
}
