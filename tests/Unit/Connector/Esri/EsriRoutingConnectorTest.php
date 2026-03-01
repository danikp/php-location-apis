<?php

declare(strict_types=1);

namespace Danikp\LocationApis\Tests\Unit\Connector\Esri;

use Danikp\LocationApis\Config\EsriConfig;
use Danikp\LocationApis\Connector\Esri\EsriRoutingConnector;
use Danikp\LocationApis\DTO\LatLng;
use Danikp\LocationApis\DTO\Routing\RoutingOptions;
use GuzzleHttp\Psr7\HttpFactory;
use GuzzleHttp\Psr7\Response;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Psr\Http\Client\ClientInterface;
use Psr\Http\Message\RequestInterface;
use Psr\Http\Message\ResponseInterface;

final class EsriRoutingConnectorTest extends TestCase
{
    #[Test]
    public function routeReturnsCorrectRoutingResult(): void
    {
        $json = json_encode([
            'routes' => [
                'features' => [
                    [
                        'attributes' => [
                            'Total_TravelTime' => 5,
                            'Total_Miles' => 3.1,
                            'Total_Kilometers' => 5,
                        ],
                        'geometry' => [
                            'paths' => [
                                [[-120.2, 38.5], [-120.95, 40.7]],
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
        $config = new EsriConfig(apiKey: 'test-api-key');
        $connector = new EsriRoutingConnector($config, $mockClient, $factory, $factory);

        $options = new RoutingOptions(
            waypoints: [
                new LatLng(38.5, -120.2),
                new LatLng(40.7, -120.95),
            ],
        );

        $result = $connector->route($options);

        self::assertCount(1, $result->legs);
        // Total_Kilometers * 1000 = 5000
        self::assertSame(5000.0, $result->totalDistanceMeters);
        // Total_TravelTime * 60 = 300
        self::assertSame(300.0, $result->totalDurationSeconds);
        self::assertSame(5000.0, $result->legs[0]->distanceMeters);
        self::assertSame(300.0, $result->legs[0]->durationSeconds);
        self::assertNotEmpty($result->polyline);
    }
}
