<?php
declare(strict_types=1);

namespace App\Infrastructure\Persistence\File;

use App\Domain\Credits\CreditLedgerEntry;
use App\Domain\Credits\CreditLedgerRepository;
use App\Domain\Credits\Credits;
use App\Domain\Shared\Id;

final class FileCreditLedgerRepository implements CreditLedgerRepository
{
    private JsonStore $store;

    public function __construct(string $dataDir)
    {
        $this->store = new JsonStore(rtrim($dataDir, '/\\') . '/ledger.json');
    }

    public function add(CreditLedgerEntry $entry): void
    {
        $this->store->upsert([
            'id' => $entry->id->value,
            'userId' => $entry->userId->value,
            'direction' => $entry->direction,
            'amount' => $entry->amount->value,
            'reason' => $entry->reason,
            'referenceId' => $entry->referenceId,
            'createdAt' => $entry->createdAt->format(DATE_ATOM),
        ]);
    }

    public function getBalance(Id $userId): Credits
    {
        $credits = 0;
        $debits = 0;
        foreach ($this->store->readAll() as $row) {
            if (($row['userId'] ?? '') !== $userId->value) continue;
            $dir = (string)($row['direction'] ?? '');
            $amount = (int)($row['amount'] ?? 0);
            if ($dir === 'CREDIT') $credits += $amount;
            if ($dir === 'DEBIT') $debits += $amount;
        }
        return new Credits(max($credits - $debits, 0));
    }
}

