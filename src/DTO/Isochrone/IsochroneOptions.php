<?php

declare(strict_types=1);

namespace Danikp\LocationApis\DTO\Isochrone;

use Danikp\LocationApis\DTO\LatLng;
use Danikp\LocationApis\DTO\Passthrough;
use Danikp\LocationApis\Enum\IsochroneType;
use Danikp\LocationApis\Enum\TravelMode;

final readonly class IsochroneOptions
{
    /**
     * @param list<int|float> $values Time in seconds or distance in meters
     */
    public function __construct(
        public LatLng $center,
        public IsochroneType $type,
        public array $values,
        public TravelMode $travelMode = TravelMode::Driving,
        public ?Passthrough $passthrough = null,
    ) {}
}
