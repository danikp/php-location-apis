<?php

declare(strict_types=1);

namespace Danikp\LocationApis\Enum;

enum IsochroneType: string
{
    case Time = 'time';
    case Distance = 'distance';
}
