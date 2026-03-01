<?php

declare(strict_types=1);

namespace Danikp\LocationApis\DTO\Isochrone;

final readonly class IsochroneResult
{
    /**
     * @param list<IsochroneContour> $contours
     */
    public function __construct(
        public array $contours,
        public mixed $raw = null,
    ) {}
}
