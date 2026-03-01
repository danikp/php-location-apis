<?php

declare(strict_types=1);

namespace Danikp\LocationApis\Tests\Unit\Util;

use Danikp\LocationApis\DTO\LatLng;
use Danikp\LocationApis\Util\Polyline;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class PolylineTest extends TestCase
{
    #[Test]
    public function encodeWithKnownCoordinates(): void
    {
        $coords = [
            new LatLng(38.5, -120.2),
            new LatLng(40.7, -120.95),
            new LatLng(43.252, -126.453),
        ];

        $encoded = Polyline::encode($coords);

        $this->assertSame('_p~iF~ps|U_ulLnnqC_mqNvxq`@', $encoded);
    }

    #[Test]
    public function decodeWithKnownEncodedString(): void
    {
        $encoded = '_p~iF~ps|U_ulLnnqC_mqNvxq`@';

        $coords = Polyline::decode($encoded);

        $this->assertCount(3, $coords);

        $this->assertEqualsWithDelta(38.5, $coords[0]->lat, 0.00001);
        $this->assertEqualsWithDelta(-120.2, $coords[0]->lng, 0.00001);

        $this->assertEqualsWithDelta(40.7, $coords[1]->lat, 0.00001);
        $this->assertEqualsWithDelta(-120.95, $coords[1]->lng, 0.00001);

        $this->assertEqualsWithDelta(43.252, $coords[2]->lat, 0.00001);
        $this->assertEqualsWithDelta(-126.453, $coords[2]->lng, 0.00001);
    }

    #[Test]
    public function encodeDecodeRoundTrip(): void
    {
        $original = [
            new LatLng(34.0522, -118.2437),
            new LatLng(36.1699, -115.1398),
            new LatLng(39.7392, -104.9903),
        ];

        $encoded = Polyline::encode($original);
        $decoded = Polyline::decode($encoded);

        $this->assertCount(count($original), $decoded);

        foreach ($original as $i => $coord) {
            $this->assertEqualsWithDelta($coord->lat, $decoded[$i]->lat, 0.00001);
            $this->assertEqualsWithDelta($coord->lng, $decoded[$i]->lng, 0.00001);
        }
    }

    #[Test]
    public function encodeEsriPathsConvertsLngLatToPolyline(): void
    {
        $paths = [
            [
                [-120.2, 38.5],
                [-120.95, 40.7],
            ],
        ];

        $encoded = Polyline::encodeEsriPaths($paths);

        // Encoding the same points as LatLng should produce the same result
        $expectedCoords = [
            new LatLng(38.5, -120.2),
            new LatLng(40.7, -120.95),
        ];
        $expected = Polyline::encode($expectedCoords);

        $this->assertSame($expected, $encoded);
    }

    #[Test]
    public function encodeEsriPathsWithMultiplePaths(): void
    {
        $paths = [
            [
                [-120.2, 38.5],
                [-120.95, 40.7],
            ],
            [
                [-126.453, 43.252],
            ],
        ];

        $encoded = Polyline::encodeEsriPaths($paths);

        // Should be equivalent to encoding all points sequentially
        $expectedCoords = [
            new LatLng(38.5, -120.2),
            new LatLng(40.7, -120.95),
            new LatLng(43.252, -126.453),
        ];
        $expected = Polyline::encode($expectedCoords);

        $this->assertSame($expected, $encoded);
    }

    #[Test]
    public function encodeEmptyArrayReturnsEmptyString(): void
    {
        $this->assertSame('', Polyline::encode([]));
    }

    #[Test]
    public function decodeEmptyStringReturnsEmptyArray(): void
    {
        $this->assertSame([], Polyline::decode(''));
    }
}
