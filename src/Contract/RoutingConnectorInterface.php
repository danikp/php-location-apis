<?php

declare(strict_types=1);

namespace Danikp\LocationApis\Contract;

use Danikp\LocationApis\DTO\Routing\RoutingOptions;
use Danikp\LocationApis\DTO\Routing\RoutingResult;

interface RoutingConnectorInterface
{
    public function route(RoutingOptions $options): RoutingResult;
}
