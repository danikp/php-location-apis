<?php

declare(strict_types=1);

namespace Danikp\LocationApis\Enum;

enum TravelMode: string
{
    case Driving = 'driving';
    case Walking = 'walking';
    case Cycling = 'cycling';
}
