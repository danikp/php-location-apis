<?php

declare(strict_types=1);

namespace Danikp\LocationApis\DTO\Geocoding;

final readonly class GeocodeResult
{
    /**
     * @param list<GeocodeCandidate> $candidates
     */
    public function __construct(
        public array $candidates,
        public mixed $raw = null,
    ) {}
}
