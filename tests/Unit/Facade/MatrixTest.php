<?php

declare(strict_types=1);

namespace Danikp\LocationApis\Tests\Unit\Facade;

use Danikp\LocationApis\Config\GoogleConfig;
use Danikp\LocationApis\DTO\LatLng;
use Danikp\LocationApis\DTO\Matrix\MatrixOptions;
use Danikp\LocationApis\Enum\LocationProviderId;
use Danikp\LocationApis\Facade\Matrix;
use GuzzleHttp\Psr7\HttpFactory;
use GuzzleHttp\Psr7\Response;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Psr\Http\Client\ClientInterface;
use Psr\Http\Message\RequestInterface;
use Psr\Http\Message\ResponseInterface;

final class MatrixTest extends TestCase
{
    #[Test]
    public function itDelegatesToGoogleMatrixConnector(): void
    {
        $json = json_encode([
            ['originIndex' => 0, 'destinationIndex' => 0, 'distanceMeters' => 5000, 'duration' => '300s', 'staticDuration' => '300s', 'condition' => 'ROUTE_EXISTS'],
        ]);

        $factory = new HttpFactory();
        $mockClient = new class ($json) implements ClientInterface {
            public function __construct(private readonly string $json) {}

            public function sendRequest(RequestInterface $request): ResponseInterface
            {
                return new Response(200, ['Content-Type' => 'application/json'], $this->json);
            }
        };

        $matrix = new Matrix(LocationProviderId::Google, new GoogleConfig(apiKey: 'test-key'));

        $ref = new \ReflectionObject($matrix);
        $connectorProp = $ref->getProperty('connector');
        $connector = $connectorProp->getValue($matrix);
        $connectorRef = new \ReflectionObject($connector);
        $parentRef = $connectorRef->getParentClass();
        $parentRef->getProperty('httpClient')->setValue($connector, $mockClient);
        $parentRef->getProperty('requestFactory')->setValue($connector, $factory);
        $parentRef->getProperty('streamFactory')->setValue($connector, $factory);

        $result = $matrix->matrix(new MatrixOptions(
            origins: [new LatLng(32.08, 34.78)],
            destinations: [new LatLng(32.11, 34.85)],
        ));

        self::assertCount(1, $result->cells);
        self::assertSame(0, $result->cells[0]->originIndex);
        self::assertSame(0, $result->cells[0]->destinationIndex);
        self::assertSame(5000.0, $result->cells[0]->distanceMeters);
        self::assertSame(300.0, $result->cells[0]->durationSeconds);
    }
}
