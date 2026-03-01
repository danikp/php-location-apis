<?php

declare(strict_types=1);

namespace Danikp\LocationApis\DTO\Isochrone;

use Danikp\LocationApis\DTO\LatLng;
use Danikp\LocationApis\DTO\Passthrough;
use Danikp\LocationApis\Enum\IsochroneType;
use Danikp\LocationApis\Enum\TravelMode;

final readonly class IsochroneOptions
{
    public LatLng $center;
    public IsochroneType $type;
    public TravelMode $travelMode;

    /**
     * @param LatLng|array{0: float, 1: float}|array{lat: float, lng: float} $center
     * @param list<int|float> $values Time in seconds or distance in meters
     */
    public function __construct(
        LatLng|array $center,
        IsochroneType|string $type,
        public array $values,
        TravelMode|string $travelMode = TravelMode::Driving,
        public ?Passthrough $passthrough = null,
    ) {
        $this->center = LatLng::from($center);
        $this->type = is_string($type) ? IsochroneType::from($type) : $type;
        $this->travelMode = is_string($travelMode) ? TravelMode::from($travelMode) : $travelMode;
    }
}
