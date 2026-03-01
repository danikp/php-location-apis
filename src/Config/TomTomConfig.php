<?php

declare(strict_types=1);

namespace Danikp\LocationApis\Config;

final readonly class TomTomConfig
{
    public function __construct(
        public string $apiKey,
    ) {}
}
