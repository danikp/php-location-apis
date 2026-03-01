<?php

declare(strict_types=1);

namespace Danikp\LocationApis\Config;

final readonly class MapboxConfig
{
    public function __construct(
        public string $accessToken,
    ) {}
}
