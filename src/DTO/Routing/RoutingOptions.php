<?php

declare(strict_types=1);

namespace Danikp\LocationApis\DTO\Routing;

use Danikp\LocationApis\DTO\LatLng;
use Danikp\LocationApis\DTO\Passthrough;
use Danikp\LocationApis\Enum\TravelMode;

final readonly class RoutingOptions
{
    /**
     * @param list<LatLng> $waypoints
     */
    public function __construct(
        public array $waypoints,
        public bool $optimize = false,
        public bool $optimizeFixedOrigin = true,
        public bool $optimizeFixedDestination = true,
        public bool $isRoundTrip = false,
        public ?\DateTimeInterface $departureTime = null,
        public bool $avoidTolls = false,
        public bool $avoidFerries = false,
        public bool $avoidHighways = false,
        public TravelMode $travelMode = TravelMode::Driving,
        public ?Passthrough $passthrough = null,
    ) {}
}
