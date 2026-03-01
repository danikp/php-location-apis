<?php

declare(strict_types=1);

namespace Danikp\LocationApis\Tests\Unit\Connector\TomTom;

use Danikp\LocationApis\Config\TomTomConfig;
use Danikp\LocationApis\Connector\TomTom\TomTomIsochroneConnector;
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

final class TomTomIsochroneConnectorTest extends TestCase
{
    #[Test]
    public function isochroneReturnsCorrectResult(): void
    {
        $json = json_encode([
            'reachableRange' => [
                'center' => ['latitude' => 32.08, 'longitude' => 34.78],
                'boundary' => [
                    ['latitude' => 32.09, 'longitude' => 34.79],
                    ['latitude' => 32.10, 'longitude' => 34.80],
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
        $connector = new TomTomIsochroneConnector($config, $mockClient, $factory, $factory);

        $options = new IsochroneOptions(
            center: new LatLng(32.08, 34.78),
            type: IsochroneType::Time,
            values: [300],
        );

        $result = $connector->isochrone($options);

        self::assertCount(1, $result->contours);
        self::assertSame(300, $result->contours[0]->value);
        self::assertSame('Polygon', $result->contours[0]->geometry['type']);

        // The boundary has 2 points + closing ring = 3 coordinates
        $coordinates = $result->contours[0]->geometry['coordinates'][0];
        self::assertCount(3, $coordinates);
        self::assertSame([34.79, 32.09], $coordinates[0]);
        self::assertSame([34.80, 32.10], $coordinates[1]);
        // Closing point should match first boundary point
        self::assertSame([34.79, 32.09], $coordinates[2]);
    }
}
