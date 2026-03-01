<?php

declare(strict_types=1);

namespace Danikp\LocationApis\DTO;

final readonly class LatLng
{
    public function __construct(
        public float $lat,
        public float $lng,
    ) {}

    /**
     * @param self|array{0: float, 1: float}|array{lat: float, lng: float} $input
     */
    public static function from(self|array $input): self
    {
        if ($input instanceof self) {
            return $input;
        }

        if (array_key_exists('lat', $input)) {
            /** @var array{lat: float, lng: float} $input */
            return new self((float) $input['lat'], (float) $input['lng']);
        }

        /** @var array{0: float, 1: float} $input */
        return new self((float) $input[0], (float) $input[1]);
    }

    /**
     * @param list<self|array{0: float, 1: float}|array{lat: float, lng: float}> $inputs
     * @return list<self>
     */
    public static function fromList(array $inputs): array
    {
        return array_map(self::from(...), $inputs);
    }

    public function toLatLngString(): string
    {
        return "{$this->lat},{$this->lng}";
    }

    public function toLngLatString(): string
    {
        return "{$this->lng},{$this->lat}";
    }
}
