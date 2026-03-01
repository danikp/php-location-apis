<?php

declare(strict_types=1);

namespace Danikp\LocationApis\Tests\Unit\DTO;

use Danikp\LocationApis\DTO\LatLng;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class LatLngTest extends TestCase
{
    #[Test]
    public function constructionSetsLatAndLng(): void
    {
        $latLng = new LatLng(40.7128, -74.0060);

        $this->assertSame(40.7128, $latLng->lat);
        $this->assertSame(-74.0060, $latLng->lng);
    }

    #[Test]
    public function toLatLngStringReturnsLatCommaLng(): void
    {
        $latLng = new LatLng(38.5, -120.2);

        $this->assertSame('38.5,-120.2', $latLng->toLatLngString());
    }

    #[Test]
    public function toLngLatStringReturnsLngCommaLat(): void
    {
        $latLng = new LatLng(38.5, -120.2);

        $this->assertSame('-120.2,38.5', $latLng->toLngLatString());
    }

    #[Test]
    public function toLatLngStringWithIntegerLikeValues(): void
    {
        $latLng = new LatLng(0.0, 0.0);

        $this->assertSame('0,0', $latLng->toLatLngString());
    }

    #[Test]
    public function toLngLatStringWithNegativeCoordinates(): void
    {
        $latLng = new LatLng(-33.8688, 151.2093);

        $this->assertSame('151.2093,-33.8688', $latLng->toLngLatString());
    }
}
