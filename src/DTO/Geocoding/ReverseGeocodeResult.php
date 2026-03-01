<?php

declare(strict_types=1);

namespace Danikp\LocationApis\DTO\Geocoding;

final readonly class ReverseGeocodeResult
{
    public function __construct(
        public string $formattedAddress,
        public ?string $placeId = null,
        public mixed $raw = null,
    ) {}
}
