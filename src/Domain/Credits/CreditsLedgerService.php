<?php
declare(strict_types=1);

namespace App\Domain\Credits;

use App\Domain\Shared\DomainError;
use App\Domain\Shared\Id;

final class CreditsLedgerService
{
    public function __construct(private CreditLedgerRepository $repo) {}

    public function balanceOf(Id $userId): Credits
    {
        return $this->repo->getBalance($userId);
    }

    public function apply(CreditLedgerEntry $entry): void
    {
        $current = $this->repo->getBalance($entry->userId);
        if ($entry->direction === 'DEBIT') {
            try {
                $current->subtract($entry->amount);
            } catch (\Throwable) {
                throw new DomainError('CREDITS_INSUFFICIENT', 'Insufficient credits for reservation.');
            }
        }
        $this->repo->add($entry);
    }

    public static function refundAmount(Credits $debited, int $percent): Credits
    {
        $v = (int) floor(($debited->value * $percent) / 100);
        return new Credits($v);
    }
}

