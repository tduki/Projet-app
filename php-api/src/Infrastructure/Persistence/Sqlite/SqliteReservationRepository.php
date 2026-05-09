<?php
declare(strict_types=1);

namespace App\Infrastructure\Persistence\Sqlite;

use App\Domain\Credits\Credits;
use App\Domain\Reservations\Reservation;
use App\Domain\Reservations\ReservationRepository;
use App\Domain\Reservations\TimeRange;
use App\Domain\Shared\Id;

final class SqliteReservationRepository implements ReservationRepository
{
    private \PDO $pdo;

    public function __construct(string $sqlitePath)
    {
        $this->pdo = SqliteDb::open($sqlitePath);
    }

    public function getById(Id $id): ?Reservation
    {
        $stmt = $this->pdo->prepare('SELECT * FROM reservations WHERE id = :id');
        $stmt->execute([':id' => $id->value]);
        $row = $stmt->fetch(\PDO::FETCH_ASSOC);
        if (!$row) return null;

        $rstmt = $this->pdo->prepare('SELECT resourceId FROM reservation_resources WHERE reservationId = :id');
        $rstmt->execute([':id' => $id->value]);
        $resourceIds = array_map(fn($x) => new Id($x['resourceId']), $rstmt->fetchAll(\PDO::FETCH_ASSOC));

        return $this->toDomain($row, $resourceIds);
    }

    public function listByResource(Id $resourceId, TimeRange $timeRange): array
    {
        $stmt = $this->pdo->prepare("
            SELECT r.id
            FROM reservations r
            JOIN reservation_resources rr ON rr.reservationId = r.id
            WHERE rr.resourceId = :rid
              AND r.status = 'CONFIRMED'
              AND r.start < :end
              AND r.end > :start
        ");
        $stmt->execute([
            ':rid' => $resourceId->value,
            ':end' => $timeRange->end->format(DATE_ATOM),
            ':start' => $timeRange->start->format(DATE_ATOM),
        ]);
        $ids = $stmt->fetchAll(\PDO::FETCH_ASSOC);

        $out = [];
        foreach ($ids as $r) {
            $res = $this->getById(new Id($r['id']));
            if ($res) $out[] = $res;
        }
        return $out;
    }

    public function listByUser(Id $userId): array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM reservations WHERE userId = :uid ORDER BY start DESC');
        $stmt->execute([':uid' => $userId->value]);
        $rows = $stmt->fetchAll(\PDO::FETCH_ASSOC);

        $out = [];
        foreach ($rows as $row) {
            $rstmt = $this->pdo->prepare('SELECT resourceId FROM reservation_resources WHERE reservationId = :id');
            $rstmt->execute([':id' => $row['id']]);
            $resourceIds = array_map(fn($x) => new Id($x['resourceId']), $rstmt->fetchAll(\PDO::FETCH_ASSOC));
            $out[] = $this->toDomain($row, $resourceIds);
        }
        return $out;
    }

    public function save(Reservation $reservation): void
    {
        $this->pdo->beginTransaction();
        try {
            $stmt = $this->pdo->prepare("
                INSERT INTO reservations (id, userId, start, end, status, debitedCredits, createdAt, cancelledAt)
                VALUES (:id,:uid,:start,:end,:status,:debited,:created,:cancelled)
                ON CONFLICT(id) DO UPDATE SET
                  userId=excluded.userId,
                  start=excluded.start,
                  end=excluded.end,
                  status=excluded.status,
                  debitedCredits=excluded.debitedCredits,
                  createdAt=excluded.createdAt,
                  cancelledAt=excluded.cancelledAt
            ");
            $stmt->execute([
                ':id' => $reservation->id->value,
                ':uid' => $reservation->userId->value,
                ':start' => $reservation->timeRange->start->format(DATE_ATOM),
                ':end' => $reservation->timeRange->end->format(DATE_ATOM),
                ':status' => $reservation->status,
                ':debited' => $reservation->debitedCredits->value,
                ':created' => $reservation->createdAt->format(DATE_ATOM),
                ':cancelled' => $reservation->cancelledAt?->format(DATE_ATOM),
            ]);

            $del = $this->pdo->prepare('DELETE FROM reservation_resources WHERE reservationId = :id');
            $del->execute([':id' => $reservation->id->value]);
            $ins = $this->pdo->prepare('INSERT INTO reservation_resources (reservationId, resourceId) VALUES (:rid,:resid)');
            foreach ($reservation->resourceIds as $rid) {
                $ins->execute([':rid' => $reservation->id->value, ':resid' => $rid->value]);
            }

            $this->pdo->commit();
        } catch (\Throwable $e) {
            $this->pdo->rollBack();
            throw $e;
        }
    }

    /** @param array<string,mixed> $row @param Id[] $resourceIds */
    private function toDomain(array $row, array $resourceIds): Reservation
    {
        $start = new \DateTimeImmutable((string)$row['start']);
        $end = new \DateTimeImmutable((string)$row['end']);
        return new Reservation(
            new Id((string)$row['id']),
            new Id((string)$row['userId']),
            $resourceIds,
            new TimeRange($start, $end),
            (string)$row['status'],
            new Credits((int)$row['debitedCredits']),
            new \DateTimeImmutable((string)$row['createdAt']),
            $row['cancelledAt'] ? new \DateTimeImmutable((string)$row['cancelledAt']) : null
        );
    }
}

