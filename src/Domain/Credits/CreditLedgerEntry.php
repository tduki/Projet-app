<?php
declare(strict_types=1);

namespace App\Domain\Credits;

use App\Domain\Shared\Id;

final class CreditLedgerEntry
{
    public function __construct(
        public readonly Id $id,
        public readonly Id $userId,
        public readonly string $direction, // CREDIT|DEBIT
        public readonly Credits $amount,
        public readonly string $reason,
        public readonly ?string $referenceId,
        public readonly \DateTimeImmutable $createdAt
    ) {}
}

