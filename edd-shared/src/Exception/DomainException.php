<?php

declare(strict_types=1);

namespace Edd\Shared\Exception;

abstract class DomainException extends \RuntimeException
{
    final public function __construct(string $message = '', int $code = 0, ?\Throwable $previous = null)
    {
        parent::__construct($message, $code, $previous);
    }

    public static function because(string $reason): static
    {
        return new static($reason);
    }
}
