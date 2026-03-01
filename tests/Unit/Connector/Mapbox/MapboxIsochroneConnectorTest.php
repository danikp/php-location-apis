<?php

declare(strict_types=1);

namespace Danikp\LocationApis\Tests\Unit\Connector\Mapbox;

use Danikp\LocationApis\Config\MapboxConfig;
use Danikp\LocationApis\Connector\Mapbox\MapboxIsochroneConnector;
use Danikp\LocationApis\DTO\Isochrone\IsochroneOptions;
use Danikp\LocationApis\DTO\LatLng;
use Danikp\LocationApis\Enum\IsochroneType;
use GuzzleHttp\Psr7\HttpFactory;
use GuzzleHttp\Psr7\Response;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Psr\Http\Client\ClientInterface;
use Psr\Http\Message\RequestInterface;
use Psr\Http\Message\ResponseInterface;

final class MapboxIsochroneConnectorTest extends TestCase
{
    #[Test]
    public function isochroneReturnsCorrectResult(): void
    {
        $json = json_encode([
            'type' => 'FeatureCollection',
            'features' => [
                [
                    'properties' => [
                        'contour' => 5,
                        'metric' => 'time',
                    ],
                    'geometry' => [
                        'type' => 'Polygon',
                        'coordinates' => [
                            [[34.78, 32.08], [34.79, 32.09], [34.78, 32.08]],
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
        $config = new MapboxConfig(accessToken: 'test-token');
        $connector = new MapboxIsochroneConnector($config, $mockClient, $factory, $factory);

        $options = new IsochroneOptions(
            center: new LatLng(32.08, 34.78),
            type: IsochroneType::Time,
            values: [300],
        );

        $result = $connector->isochrone($options);

        self::assertCount(1, $result->contours);
        self::assertSame(5, $result->contours[0]->value);
        self::assertSame('Polygon', $result->contours[0]->geometry['type']);
        self::assertCount(1, $result->contours[0]->geometry['coordinates']);
    }
}
