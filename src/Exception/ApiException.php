<?php

declare(strict_types=1);

namespace SysVelox\Fiscal\Exception;

final class ApiException extends \RuntimeException
{
    public function __construct(
        string $message,
        public readonly int $statusCode,
        public readonly ?string $errorCode = null,
        public readonly array $body = [],
    ) {
        parent::__construct($message);
    }
}
