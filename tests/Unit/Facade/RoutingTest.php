<?php

declare(strict_types=1);

namespace Danikp\LocationApis\Tests\Unit\Facade;

use Danikp\LocationApis\Config\GoogleConfig;
use Danikp\LocationApis\Config\MapboxConfig;
use Danikp\LocationApis\Config\OsrmConfig;
use Danikp\LocationApis\DTO\LatLng;
use Danikp\LocationApis\DTO\Routing\RoutingOptions;
use Danikp\LocationApis\Enum\LocationProviderId;
use Danikp\LocationApis\Facade\Routing;
use GuzzleHttp\Psr7\HttpFactory;
use GuzzleHttp\Psr7\Response;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Psr\Http\Client\ClientInterface;
use Psr\Http\Message\RequestInterface;
use Psr\Http\Message\ResponseInterface;

final class RoutingTest extends TestCase
{
    #[Test]
    public function itDelegatesToGoogleConnector(): void
    {
        $json = json_encode([
            'routes' => [[
                'legs' => [['distanceMeters' => 5000, 'duration' => '300s', 'staticDuration' => '300s']],
                'distanceMeters' => 5000,
                'duration' => '300s',
                'staticDuration' => '300s',
                'polyline' => ['encodedPolyline' => 'abc123'],
            ]],
        ]);

        $factory = new HttpFactory();
        $mockClient = $this->createMockClient($json);

        $routing = new Routing(
            LocationProviderId::Google,
            new GoogleConfig(apiKey: 'test-key'),
        );

        // Use reflection to inject mock client
        $this->injectHttpClient($routing, $mockClient, $factory);

        $result = $routing->route(new RoutingOptions(
            waypoints: [new LatLng(32.08, 34.78), new LatLng(32.11, 34.85)],
        ));

        self::assertSame(5000.0, $result->totalDistanceMeters);
        self::assertSame(300.0, $result->totalDurationSeconds);
        self::assertSame('abc123', $result->polyline);
        self::assertCount(1, $result->legs);
    }

    #[Test]
    public function itDelegatesToMapboxConnector(): void
    {
        $json = json_encode([
            'code' => 'Ok',
            'routes' => [[
                'geometry' => 'encoded_polyline',
                'legs' => [['distance' => 5000, 'duration' => 300]],
                'distance' => 5000,
                'duration' => 300,
            ]],
            'waypoints' => [['name' => 'a'], ['name' => 'b']],
        ]);

        $factory = new HttpFactory();
        $mockClient = $this->createMockClient($json);

        $routing = new Routing(
            LocationProviderId::Mapbox,
            new MapboxConfig(accessToken: 'test-token'),
        );

        $this->injectHttpClient($routing, $mockClient, $factory);

        $result = $routing->route(new RoutingOptions(
            waypoints: [new LatLng(32.08, 34.78), new LatLng(32.11, 34.85)],
        ));

        self::assertSame(5000.0, $result->totalDistanceMeters);
        self::assertSame(300.0, $result->totalDurationSeconds);
    }

    #[Test]
    public function itDelegatesToOsrmConnector(): void
    {
        $json = json_encode([
            'code' => 'Ok',
            'routes' => [[
                'geometry' => 'osrm_polyline',
                'legs' => [['distance' => 8000, 'duration' => 600]],
                'distance' => 8000,
                'duration' => 600,
            ]],
            'waypoints' => [['waypoint_index' => 0], ['waypoint_index' => 1]],
        ]);

        $factory = new HttpFactory();
        $mockClient = $this->createMockClient($json);

        $routing = new Routing(
            LocationProviderId::Osrm,
            new OsrmConfig(baseUrl: 'https://router.project-osrm.org'),
        );

        $this->injectHttpClient($routing, $mockClient, $factory);

        $result = $routing->route(new RoutingOptions(
            waypoints: [new LatLng(32.08, 34.78), new LatLng(32.11, 34.85)],
        ));

        self::assertSame(8000.0, $result->totalDistanceMeters);
        self::assertSame(600.0, $result->totalDurationSeconds);
        self::assertSame('osrm_polyline', $result->polyline);
    }

    private function createMockClient(string $json): ClientInterface
    {
        return new class ($json) implements ClientInterface {
            public function __construct(private readonly string $json) {}

            public function sendRequest(RequestInterface $request): ResponseInterface
            {
                return new Response(200, ['Content-Type' => 'application/json'], $this->json);
            }
        };
    }

    private function injectHttpClient(Routing $routing, ClientInterface $client, HttpFactory $factory): void
    {
        $ref = new \ReflectionObject($routing);
        $connectorProp = $ref->getProperty('connector');
        $connector = $connectorProp->getValue($routing);

        $connectorRef = new \ReflectionObject($connector);
        $parentRef = $connectorRef->getParentClass();

        $clientProp = $parentRef->getProperty('httpClient');
        $clientProp->setValue($connector, $client);

        $reqProp = $parentRef->getProperty('requestFactory');
        $reqProp->setValue($connector, $factory);

        $streamProp = $parentRef->getProperty('streamFactory');
        $streamProp->setValue($connector, $factory);
    }
}
