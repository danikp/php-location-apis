<?php

declare(strict_types=1);

namespace Danikp\LocationApis\DTO\Geocoding;

use Danikp\LocationApis\DTO\LatLng;
use Danikp\LocationApis\DTO\Passthrough;

final readonly class ReverseGeocodeOptions
{
    public function __construct(
        public LatLng $location,
        public ?string $language = null,
        public ?Passthrough $passthrough = null,
    ) {}
}
