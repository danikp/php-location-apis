<?php

declare(strict_types=1);

namespace Danikp\LocationApis\Tests\Unit\Connector\Here;

use Danikp\LocationApis\Config\HereConfig;
use Danikp\LocationApis\Connector\Here\HereRoutingConnector;
use Danikp\LocationApis\DTO\LatLng;
use Danikp\LocationApis\DTO\Routing\RoutingOptions;
use GuzzleHttp\Psr7\HttpFactory;
use GuzzleHttp\Psr7\Response;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Psr\Http\Client\ClientInterface;
use Psr\Http\Message\RequestInterface;
use Psr\Http\Message\ResponseInterface;

final class HereRoutingConnectorTest extends TestCase
{
    #[Test]
    public function routeDirectReturnsCorrectRoutingResult(): void
    {
        // A valid HERE flex-polyline with precision 5, no third dimension,
        // encoding two points: (0, 0) and (0.00001, 0.00001).
        // Header: K=precision 5, A=no third dim. Body: A=lat0, A=lng0, C=lat delta 1, C=lng delta 1.
        $flexPolyline = 'KAAACC';

        $json = json_encode([
            'routes' => [
                [
                    'sections' => [
                        [
                            'polyline' => $flexPolyline,
                            'summary' => [
                                'length' => 5000,
                                'duration' => 300,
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
        $config = new HereConfig(apiKey: 'test-api-key');
        $connector = new HereRoutingConnector($config, $mockClient, $factory, $factory);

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
        self::assertNotEmpty($result->polyline);
        self::assertNull($result->waypointOrder);
    }
}
