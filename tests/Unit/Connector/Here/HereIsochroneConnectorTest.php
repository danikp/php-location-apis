<?php

declare(strict_types=1);

namespace Danikp\LocationApis\Tests\Unit\Connector\Here;

use Danikp\LocationApis\Config\HereConfig;
use Danikp\LocationApis\Connector\Here\HereIsochroneConnector;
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

final class HereIsochroneConnectorTest extends TestCase
{
    #[Test]
    public function isochroneReturnsCorrectResult(): void
    {
        // A valid HERE flex-polyline with precision 5, no third dimension,
        // encoding two points: (0, 0) and (0.00001, 0.00001).
        $flexPolyline = 'KAAACC';

        $json = json_encode([
            'isolines' => [
                [
                    'range' => ['type' => 'time', 'value' => 300],
                    'polygons' => [
                        ['outer' => $flexPolyline],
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
        $connector = new HereIsochroneConnector($config, $mockClient, $factory, $factory);

        $options = new IsochroneOptions(
            center: new LatLng(32.08, 34.78),
            type: IsochroneType::Time,
            values: [300],
        );

        $result = $connector->isochrone($options);

        self::assertCount(1, $result->contours);
        self::assertSame(300, $result->contours[0]->value);
        self::assertSame('Polygon', $result->contours[0]->geometry['type']);
        self::assertNotEmpty($result->contours[0]->geometry['coordinates']);
    }
}
