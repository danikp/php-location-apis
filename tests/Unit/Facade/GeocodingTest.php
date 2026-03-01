<?php

declare(strict_types=1);

namespace Danikp\LocationApis\Tests\Unit\Facade;

use Danikp\LocationApis\Config\GoogleConfig;
use Danikp\LocationApis\DTO\Geocoding\GeocodeOptions;
use Danikp\LocationApis\Enum\LocationProviderId;
use Danikp\LocationApis\Facade\Geocoding;
use GuzzleHttp\Psr7\HttpFactory;
use GuzzleHttp\Psr7\Response;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Psr\Http\Client\ClientInterface;
use Psr\Http\Message\RequestInterface;
use Psr\Http\Message\ResponseInterface;

final class GeocodingTest extends TestCase
{
    #[Test]
    public function itDelegatesToGoogleGeocodingConnector(): void
    {
        $json = json_encode([
            'status' => 'OK',
            'results' => [[
                'formatted_address' => 'Tel Aviv, Israel',
                'geometry' => ['location' => ['lat' => 32.08, 'lng' => 34.78]],
                'place_id' => 'abc123',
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

        $geocoding = new Geocoding(LocationProviderId::Google, new GoogleConfig(apiKey: 'test-key'));

        $ref = new \ReflectionObject($geocoding);
        $connectorProp = $ref->getProperty('connector');
        $connector = $connectorProp->getValue($geocoding);
        $connectorRef = new \ReflectionObject($connector);
        $parentRef = $connectorRef->getParentClass();
        $parentRef->getProperty('httpClient')->setValue($connector, $mockClient);
        $parentRef->getProperty('requestFactory')->setValue($connector, $factory);
        $parentRef->getProperty('streamFactory')->setValue($connector, $factory);

        $result = $geocoding->geocode(new GeocodeOptions(address: 'Tel Aviv'));

        self::assertCount(1, $result->candidates);
        self::assertSame('Tel Aviv, Israel', $result->candidates[0]->formattedAddress);
        self::assertSame(32.08, $result->candidates[0]->location->lat);
        self::assertSame(34.78, $result->candidates[0]->location->lng);
        self::assertSame('abc123', $result->candidates[0]->placeId);
    }

    #[Test]
    public function itThrowsForUnsupportedProvider(): void
    {
        $this->expectException(\TypeError::class);
        new Geocoding(LocationProviderId::Osrm, new \Danikp\LocationApis\Config\OsrmConfig(baseUrl: 'https://example.com'));
    }
}
