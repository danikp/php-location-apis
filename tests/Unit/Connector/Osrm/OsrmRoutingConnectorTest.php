<?php

declare(strict_types=1);

namespace Danikp\LocationApis\Tests\Unit\Connector\Osrm;

use Danikp\LocationApis\Config\OsrmConfig;
use Danikp\LocationApis\Connector\Osrm\OsrmRoutingConnector;
use Danikp\LocationApis\DTO\LatLng;
use Danikp\LocationApis\DTO\Routing\RoutingOptions;
use GuzzleHttp\Psr7\HttpFactory;
use GuzzleHttp\Psr7\Response;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Psr\Http\Client\ClientInterface;
use Psr\Http\Message\RequestInterface;
use Psr\Http\Message\ResponseInterface;

final class OsrmRoutingConnectorTest extends TestCase
{
    #[Test]
    public function routeReturnsCorrectRoutingResult(): void
    {
        $json = json_encode([
            'code' => 'Ok',
            'routes' => [
                [
                    'geometry' => 'abc123',
                    'legs' => [
                        ['distance' => 5000, 'duration' => 300],
                    ],
                    'distance' => 5000,
                    'duration' => 300,
                ],
            ],
            'waypoints' => [
                ['waypoint_index' => 0],
                ['waypoint_index' => 1],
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
        $config = new OsrmConfig(baseUrl: 'https://router.project-osrm.org');
        $connector = new OsrmRoutingConnector($config, $mockClient, $factory, $factory);

        $options = new RoutingOptions(
            waypoints: [
                new LatLng(32.08, 34.78),
                new LatLng(32.10, 34.80),
            ],
        );

        $result = $connector->route($options);

        self::assertCount(1, $result->legs);
        self::assertSame(5000.0, $result->legs[0]->distanceMeters);
        self::assertSame(300.0, $result->legs[0]->durationSeconds);
        self::assertSame(5000.0, $result->totalDistanceMeters);
        self::assertSame(300.0, $result->totalDurationSeconds);
        self::assertSame('abc123', $result->polyline);
        self::assertNull($result->waypointOrder);
    }
}
