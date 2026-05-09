<?php
declare(strict_types=1);

namespace App\Domain\Shared;

final class Id
{
    public function __construct(public readonly string $value)
    {
        if (trim($value) === '') {
            throw new DomainError('ID_EMPTY', 'Id must be a non-empty string.');
        }
    }
}

