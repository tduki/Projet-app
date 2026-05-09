<?php
declare(strict_types=1);

namespace App\Domain\Shared;

final class DomainError extends \RuntimeException
{
    public function __construct(public readonly string $code, string $message)
    {
        parent::__construct($message);
    }
}

