<?php
declare(strict_types=1);

namespace App\Domain\Credits;

use App\Domain\Shared\DomainError;

final class Credits
{
    public function __construct(public readonly int $value)
    {
        if ($value < 0) {
            throw new DomainError('CREDITS_INVALID', 'Credits must be non-negative.');
        }
    }

    public function add(Credits $other): Credits
    {
        return new Credits($this->value + $other->value);
    }

    public function subtract(Credits $other): Credits
    {
        if ($other->value > $this->value) {
            throw new DomainError('CREDITS_INSUFFICIENT', 'Insufficient credits.');
        }
        return new Credits($this->value - $other->value);
    }
}

