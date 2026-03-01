<?php

declare(strict_types=1);

namespace Danikp\LocationApis\DTO\Routing;

use Danikp\LocationApis\DTO\LatLng;
use Danikp\LocationApis\DTO\Passthrough;
use Danikp\LocationApis\Enum\TravelMode;

final readonly class RoutingOptions
{
    /** @var list<LatLng> */
    public array $waypoints;
    public TravelMode $travelMode;

    /**
     * @param list<LatLng|array{0: float, 1: float}|array{lat: float, lng: float}> $waypoints
     */
    public function __construct(
        array $waypoints,
        public bool $optimize = false,
        public bool $optimizeFixedOrigin = true,
        public bool $optimizeFixedDestination = true,
        public bool $isRoundTrip = false,
        public ?\DateTimeInterface $departureTime = null,
        public bool $avoidTolls = false,
        public bool $avoidFerries = false,
        public bool $avoidHighways = false,
        TravelMode|string $travelMode = TravelMode::Driving,
        public ?Passthrough $passthrough = null,
    ) {
        $this->waypoints = LatLng::fromList($waypoints);
        $this->travelMode = is_string($travelMode) ? TravelMode::from($travelMode) : $travelMode;
    }
}
