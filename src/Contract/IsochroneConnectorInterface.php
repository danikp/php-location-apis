<?php

declare(strict_types=1);

namespace Danikp\LocationApis\Contract;

use Danikp\LocationApis\DTO\Isochrone\IsochroneOptions;
use Danikp\LocationApis\DTO\Isochrone\IsochroneResult;

interface IsochroneConnectorInterface
{
    public function isochrone(IsochroneOptions $options): IsochroneResult;
}
