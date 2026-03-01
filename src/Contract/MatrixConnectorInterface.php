<?php

declare(strict_types=1);

namespace Danikp\LocationApis\Contract;

use Danikp\LocationApis\DTO\Matrix\MatrixOptions;
use Danikp\LocationApis\DTO\Matrix\MatrixResult;

interface MatrixConnectorInterface
{
    public function matrix(MatrixOptions $options): MatrixResult;
}
