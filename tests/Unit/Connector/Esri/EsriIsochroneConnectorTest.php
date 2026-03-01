<?php

declare(strict_types=1);

namespace Danikp\LocationApis\Tests\Unit\Connector\Esri;

use Danikp\LocationApis\Config\EsriConfig;
use Danikp\LocationApis\Connector\Esri\EsriIsochroneConnector;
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

final class EsriIsochroneConnectorTest extends TestCase
{
    #[Test]
    public function isochroneReturnsCorrectResult(): void
    {
        $json = json_encode([
            'saPolygons' => [
                'features' => [
                    [
                        'attributes' => [
                            'FromBreak' => 0,
                            'ToBreak' => 5,
                        ],
                        'geometry' => [
                            'rings' => [
                                [[34.78, 32.08], [34.79, 32.09], [34.78, 32.08]],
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
        $connector = new EsriIsochroneConnector($config, $mockClient, $factory, $factory);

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
