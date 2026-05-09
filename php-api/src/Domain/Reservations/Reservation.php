<?php
declare(strict_types=1);

namespace App\Domain\Reservations;

use App\Domain\Credits\Credits;
use App\Domain\Shared\Id;

final class Reservation
{
    /** @param Id[] $resourceIds */
    public function __construct(
        public readonly Id $id,
        public readonly Id $userId,
        public readonly array $resourceIds,
        public readonly TimeRange $timeRange,
        public string $status, // CONFIRMED|CANCELLED
        public Credits $debitedCredits,
        public readonly \DateTimeImmutable $createdAt,
        public ?\DateTimeImmutable $cancelledAt
    ) {}
}

