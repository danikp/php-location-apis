<?php

declare(strict_types=1);

namespace Danikp\LocationApis\DTO\Routing;

final readonly class RoutingLeg
{
    public function __construct(
        public float $distanceMeters,
        public float $durationSeconds,
    ) {}
}
