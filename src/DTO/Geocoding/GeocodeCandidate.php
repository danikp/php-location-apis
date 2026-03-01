<?php

declare(strict_types=1);

namespace Danikp\LocationApis\DTO\Geocoding;

use Danikp\LocationApis\DTO\LatLng;

final readonly class GeocodeCandidate
{
    public function __construct(
        public string $formattedAddress,
        public LatLng $location,
        public ?string $placeId = null,
    ) {}
}
