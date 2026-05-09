<?php
declare(strict_types=1);

namespace App\Domain\Reservations;

use App\Domain\Shared\DomainError;

final class TimeRange
{
    public function __construct(
        public readonly \DateTimeImmutable $start,
        public readonly \DateTimeImmutable $end
    ) {
        if ($end <= $start) {
            throw new DomainError('TIMERANGE_ORDER', 'End must be after start.');
        }
    }

    public function overlaps(TimeRange $other): bool
    {
        return $this->start < $other->end && $other->start < $this->end;
    }

    public function durationMinutes(): int
    {
        return (int) ceil(($this->end->getTimestamp() - $this->start->getTimestamp()) / 60);
    }
}

