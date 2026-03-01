<?php

declare(strict_types=1);

namespace Danikp\LocationApis\Exception;

class ConnectorError extends \RuntimeException
{
    public function __construct(
        string $message,
        public readonly int $statusCode = 500,
        public readonly ?string $providerCode = null,
        public readonly ?string $providerMessage = null,
        ?\Throwable $previous = null,
    ) {
        parent::__construct($message, $statusCode, $previous);
    }
}
