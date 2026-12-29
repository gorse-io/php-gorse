<?php

namespace Gorse;

use RuntimeException;
use Throwable;

final class GorseException extends RuntimeException
{
    private string $requestId;

    public function __construct(int $statusCode, string $message, string $requestId, ?Throwable $previous = null)
    {
        parent::__construct($message, $statusCode, $previous);
        $this->requestId = $requestId;
    }

    public function getRequestId(): string
    {
        return $this->requestId;
    }
}
