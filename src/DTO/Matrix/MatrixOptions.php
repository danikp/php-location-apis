<?php

declare(strict_types=1);

namespace Danikp\LocationApis\DTO\Matrix;

use Danikp\LocationApis\DTO\LatLng;
use Danikp\LocationApis\DTO\Passthrough;
use Danikp\LocationApis\Enum\TravelMode;

final readonly class MatrixOptions
{
    /**
     * @param list<LatLng> $origins
     * @param list<LatLng> $destinations
     */
    public function __construct(
        public array $origins,
        public array $destinations,
        public bool $avoidTolls = false,
        public TravelMode $travelMode = TravelMode::Driving,
        public ?Passthrough $passthrough = null,
    ) {}
}
