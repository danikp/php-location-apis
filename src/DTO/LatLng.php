<?php

declare(strict_types=1);

namespace Danikp\LocationApis\DTO;

final readonly class LatLng
{
    public function __construct(
        public float $lat,
        public float $lng,
    ) {}

    public function toLatLngString(): string
    {
        return "{$this->lat},{$this->lng}";
    }

    public function toLngLatString(): string
    {
        return "{$this->lng},{$this->lat}";
    }
}
