<?php

declare(strict_types=1);

namespace Danikp\LocationApis\DTO\Geocoding;

use Danikp\LocationApis\DTO\LatLng;
use Danikp\LocationApis\DTO\Passthrough;

final readonly class AutocompleteOptions
{
    public function __construct(
        public string $input,
        public ?LatLng $location = null,
        public ?float $radius = null,
        public ?string $language = null,
        public ?Passthrough $passthrough = null,
    ) {}
}
