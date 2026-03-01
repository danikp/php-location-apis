<?php

declare(strict_types=1);

namespace Danikp\LocationApis\Tests\Unit\Facade;

use Danikp\LocationApis\Config\MapboxConfig;
use Danikp\LocationApis\DTO\Isochrone\IsochroneOptions;
use Danikp\LocationApis\DTO\LatLng;
use Danikp\LocationApis\Enum\IsochroneType;
use Danikp\LocationApis\Enum\LocationProviderId;
use Danikp\LocationApis\Facade\Isochrone;
use GuzzleHttp\Psr7\HttpFactory;
use GuzzleHttp\Psr7\Response;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Psr\Http\Client\ClientInterface;
use Psr\Http\Message\RequestInterface;
use Psr\Http\Message\ResponseInterface;

final class IsochroneTest extends TestCase
{
    #[Test]
    public function itDelegatesToMapboxIsochroneConnector(): void
    {
        $json = json_encode([
            'type' => 'FeatureCollection',
            'features' => [[
                'properties' => ['contour' => 5, 'metric' => 'time'],
                'geometry' => [
                    'type' => 'Polygon',
                    'coordinates' => [[[34.78, 32.08], [34.79, 32.09], [34.78, 32.08]]],
                ],
            ]],
        ]);

        $factory = new HttpFactory();
        $mockClient = new class ($json) implements ClientInterface {
            public function __construct(private readonly string $json) {}

            public function sendRequest(RequestInterface $request): ResponseInterface
            {
                return new Response(200, ['Content-Type' => 'application/json'], $this->json);
            }
        };

        $isochrone = new Isochrone(LocationProviderId::Mapbox, new MapboxConfig(accessToken: 'test-token'));

        $ref = new \ReflectionObject($isochrone);
        $connectorProp = $ref->getProperty('connector');
        $connector = $connectorProp->getValue($isochrone);
        $connectorRef = new \ReflectionObject($connector);
        $parentRef = $connectorRef->getParentClass();
        $parentRef->getProperty('httpClient')->setValue($connector, $mockClient);
        $parentRef->getProperty('requestFactory')->setValue($connector, $factory);
        $parentRef->getProperty('streamFactory')->setValue($connector, $factory);

        $result = $isochrone->isochrone(new IsochroneOptions(
            center: new LatLng(32.08, 34.78),
            type: IsochroneType::Time,
            values: [300],
        ));

        self::assertCount(1, $result->contours);
        self::assertSame(5, $result->contours[0]->value);
        self::assertSame('Polygon', $result->contours[0]->geometry['type']);
    }

    #[Test]
    public function itThrowsForUnsupportedProvider(): void
    {
        $this->expectException(\TypeError::class);
        new Isochrone(LocationProviderId::Google, new \Danikp\LocationApis\Config\GoogleConfig(apiKey: 'key'));
    }
}
