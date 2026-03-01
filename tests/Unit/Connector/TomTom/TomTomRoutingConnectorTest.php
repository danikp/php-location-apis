<?php

declare(strict_types=1);

namespace Danikp\LocationApis\Tests\Unit\Connector\TomTom;

use Danikp\LocationApis\Config\TomTomConfig;
use Danikp\LocationApis\Connector\TomTom\TomTomRoutingConnector;
use Danikp\LocationApis\DTO\LatLng;
use Danikp\LocationApis\DTO\Routing\RoutingOptions;
use GuzzleHttp\Psr7\HttpFactory;
use GuzzleHttp\Psr7\Response;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Psr\Http\Client\ClientInterface;
use Psr\Http\Message\RequestInterface;
use Psr\Http\Message\ResponseInterface;

final class TomTomRoutingConnectorTest extends TestCase
{
    #[Test]
    public function routeReturnsCorrectRoutingResult(): void
    {
        $json = json_encode([
            'routes' => [
                [
                    'summary' => [
                        'lengthInMeters' => 5000,
                        'travelTimeInSeconds' => 300,
                    ],
                    'legs' => [
                        [
                            'summary' => [
                                'lengthInMeters' => 5000,
                                'travelTimeInSeconds' => 300,
                            ],
                            'points' => [
                                ['latitude' => 32.08, 'longitude' => 34.78],
                                ['latitude' => 32.11, 'longitude' => 34.85],
                            ],
                        ],
                    ],
                ],
            ],
        ]);

        $mockClient = new class ($json) implements ClientInterface {
            public function __construct(private readonly string $json) {}

            public function sendRequest(RequestInterface $request): ResponseInterface
            {
                return new Response(200, ['Content-Type' => 'application/json'], $this->json);
            }
        };

        $factory = new HttpFactory();
        $config = new TomTomConfig(apiKey: 'test-api-key');
        $connector = new TomTomRoutingConnector($config, $mockClient, $factory, $factory);

        $options = new RoutingOptions(
            waypoints: [
                new LatLng(32.08, 34.78),
                new LatLng(32.11, 34.85),
            ],
        );

        $result = $connector->route($options);

        self::assertCount(1, $result->legs);
        self::assertSame(5000.0, $result->legs[0]->distanceMeters);
        self::assertSame(300.0, $result->legs[0]->durationSeconds);
        self::assertSame(5000.0, $result->totalDistanceMeters);
        self::assertSame(300.0, $result->totalDurationSeconds);
        self::assertNotEmpty($result->polyline);
        self::assertNull($result->waypointOrder);
    }
}
