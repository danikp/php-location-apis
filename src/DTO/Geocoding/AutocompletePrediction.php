<?php

declare(strict_types=1);

namespace Danikp\LocationApis\DTO\Geocoding;

final readonly class AutocompletePrediction
{
    public function __construct(
        public string $description,
        public ?string $placeId = null,
    ) {}
}
