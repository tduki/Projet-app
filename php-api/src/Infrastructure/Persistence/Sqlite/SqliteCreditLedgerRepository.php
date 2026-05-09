<?php
declare(strict_types=1);

namespace App\Infrastructure\Persistence\Sqlite;

use App\Domain\Credits\CreditLedgerEntry;
use App\Domain\Credits\CreditLedgerRepository;
use App\Domain\Credits\Credits;
use App\Domain\Shared\Id;

final class SqliteCreditLedgerRepository implements CreditLedgerRepository
{
    private \PDO $pdo;

    public function __construct(string $sqlitePath)
    {
        $this->pdo = SqliteDb::open($sqlitePath);
    }

    public function add(CreditLedgerEntry $entry): void
    {
        $stmt = $this->pdo->prepare("
            INSERT INTO ledger (id, userId, direction, amount, reason, referenceId, createdAt)
            VALUES (:id,:uid,:dir,:amount,:reason,:ref,:created)
            ON CONFLICT(id) DO UPDATE SET
              userId=excluded.userId,
              direction=excluded.direction,
              amount=excluded.amount,
              reason=excluded.reason,
              referenceId=excluded.referenceId,
              createdAt=excluded.createdAt
        ");
        $stmt->execute([
            ':id' => $entry->id->value,
            ':uid' => $entry->userId->value,
            ':dir' => $entry->direction,
            ':amount' => $entry->amount->value,
            ':reason' => $entry->reason,
            ':ref' => $entry->referenceId,
            ':created' => $entry->createdAt->format(DATE_ATOM),
        ]);
    }

    public function getBalance(Id $userId): Credits
    {
        $credit = $this->sum($userId, 'CREDIT');
        $debit = $this->sum($userId, 'DEBIT');
        return new Credits(max($credit - $debit, 0));
    }

    private function sum(Id $userId, string $direction): int
    {
        $stmt = $this->pdo->prepare('SELECT COALESCE(SUM(amount),0) AS v FROM ledger WHERE userId = :uid AND direction = :dir');
        $stmt->execute([':uid' => $userId->value, ':dir' => $direction]);
        $row = $stmt->fetch(\PDO::FETCH_ASSOC);
        return (int)($row['v'] ?? 0);
    }
}

