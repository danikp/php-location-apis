<?php

declare(strict_types=1);

namespace Danikp\LocationApis\DTO\Geocoding;

use Danikp\LocationApis\DTO\Passthrough;

final readonly class GeocodeOptions
{
    public function __construct(
        public string $address,
        public ?string $language = null,
        public ?string $region = null,
        public ?Passthrough $passthrough = null,
    ) {}
}
