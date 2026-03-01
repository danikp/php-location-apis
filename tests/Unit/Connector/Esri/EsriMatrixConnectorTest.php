<?php

declare(strict_types=1);

namespace Danikp\LocationApis\Tests\Unit\Connector\Esri;

use Danikp\LocationApis\Config\EsriConfig;
use Danikp\LocationApis\Connector\Esri\EsriMatrixConnector;
use Danikp\LocationApis\DTO\LatLng;
use Danikp\LocationApis\DTO\Matrix\MatrixOptions;
use GuzzleHttp\Psr7\HttpFactory;
use GuzzleHttp\Psr7\Response;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Psr\Http\Client\ClientInterface;
use Psr\Http\Message\RequestInterface;
use Psr\Http\Message\ResponseInterface;

final class EsriMatrixConnectorTest extends TestCase
{
    #[Test]
    public function matrixReturnsCorrectCells(): void
    {
        $json = json_encode([
            'odLines' => [
                'features' => [
                    [
                        'attributes' => [
                            'OriginOID' => 1,
                            'DestinationOID' => 1,
                            'Total_Time' => 5,
                            'Total_Distance' => 3.1,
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
        $connector = new EsriMatrixConnector($config, $mockClient, $factory, $factory);

        $options = new MatrixOptions(
            origins: [new LatLng(32.08, 34.78)],
            destinations: [new LatLng(32.10, 34.80)],
        );

        $result = $connector->matrix($options);

        self::assertCount(1, $result->cells);
        // OriginOID - 1 = 0
        self::assertSame(0, $result->cells[0]->originIndex);
        // DestinationOID - 1 = 0
        self::assertSame(0, $result->cells[0]->destinationIndex);
        // Total_Time * 60 = 300
        self::assertSame(300.0, $result->cells[0]->durationSeconds);
        // Total_Distance * 1609.344 = 4988.9664
        self::assertEqualsWithDelta(4988.9664, $result->cells[0]->distanceMeters, 0.001);
    }
}
