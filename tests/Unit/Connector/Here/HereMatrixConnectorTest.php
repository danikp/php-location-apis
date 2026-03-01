<?php

declare(strict_types=1);

namespace Danikp\LocationApis\Tests\Unit\Connector\Here;

use Danikp\LocationApis\Config\HereConfig;
use Danikp\LocationApis\Connector\Here\HereMatrixConnector;
use Danikp\LocationApis\DTO\LatLng;
use Danikp\LocationApis\DTO\Matrix\MatrixOptions;
use GuzzleHttp\Psr7\HttpFactory;
use GuzzleHttp\Psr7\Response;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Psr\Http\Client\ClientInterface;
use Psr\Http\Message\RequestInterface;
use Psr\Http\Message\ResponseInterface;

final class HereMatrixConnectorTest extends TestCase
{
    #[Test]
    public function matrixReturnsCorrectCells(): void
    {
        $json = json_encode([
            'matrix' => [
                'numOrigins' => 1,
                'numDestinations' => 1,
                'travelTimes' => [300],
                'distances' => [5000],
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
        $connector = new HereMatrixConnector($config, $mockClient, $factory, $factory);

        $options = new MatrixOptions(
            origins: [new LatLng(32.08, 34.78)],
            destinations: [new LatLng(32.10, 34.80)],
        );

        $result = $connector->matrix($options);

        self::assertCount(1, $result->cells);
        self::assertSame(0, $result->cells[0]->originIndex);
        self::assertSame(0, $result->cells[0]->destinationIndex);
        self::assertSame(300.0, $result->cells[0]->durationSeconds);
        self::assertSame(5000.0, $result->cells[0]->distanceMeters);
    }
}
