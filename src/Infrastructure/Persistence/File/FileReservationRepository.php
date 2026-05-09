<?php
declare(strict_types=1);

namespace App\Infrastructure\Persistence\File;

use App\Domain\Credits\Credits;
use App\Domain\Reservations\Reservation;
use App\Domain\Reservations\ReservationRepository;
use App\Domain\Reservations\TimeRange;
use App\Domain\Shared\Id;

final class FileReservationRepository implements ReservationRepository
{
    private JsonStore $store;

    public function __construct(string $dataDir)
    {
        $this->store = new JsonStore(rtrim($dataDir, '/\\') . '/reservations.json');
    }

    private function toDomain(array $row): Reservation
    {
        $start = new \DateTimeImmutable((string)$row['start']);
        $end = new \DateTimeImmutable((string)$row['end']);
        return new Reservation(
            new Id((string)$row['id']),
            new Id((string)$row['userId']),
            array_map(fn($x) => new Id((string)$x), (array)$row['resourceIds']),
            new TimeRange($start, $end),
            (string)$row['status'],
            new Credits((int)$row['debitedCredits']),
            new \DateTimeImmutable((string)$row['createdAt']),
            isset($row['cancelledAt']) && $row['cancelledAt'] ? new \DateTimeImmutable((string)$row['cancelledAt']) : null
        );
    }

    public function getById(Id $id): ?Reservation
    {
        foreach ($this->store->readAll() as $row) {
            if (($row['id'] ?? '') === $id->value) return $this->toDomain($row);
        }
        return null;
    }

    public function listByResource(Id $resourceId, TimeRange $timeRange): array
    {
        $out = [];
        foreach ($this->store->readAll() as $row) {
            $r = $this->toDomain($row);
            $has = count(array_filter($r->resourceIds, fn(Id $x) => $x->value === $resourceId->value)) > 0;
            if ($has && $r->timeRange->overlaps($timeRange)) $out[] = $r;
        }
        return $out;
    }

    public function listByUser(Id $userId): array
    {
        $out = [];
        foreach ($this->store->readAll() as $row) {
            if (($row['userId'] ?? '') === $userId->value) $out[] = $this->toDomain($row);
        }
        return $out;
    }

    public function save(Reservation $reservation): void
    {
        $this->store->upsert([
            'id' => $reservation->id->value,
            'userId' => $reservation->userId->value,
            'resourceIds' => array_map(fn(Id $x) => $x->value, $reservation->resourceIds),
            'start' => $reservation->timeRange->start->format(DATE_ATOM),
            'end' => $reservation->timeRange->end->format(DATE_ATOM),
            'status' => $reservation->status,
            'debitedCredits' => $reservation->debitedCredits->value,
            'createdAt' => $reservation->createdAt->format(DATE_ATOM),
            'cancelledAt' => $reservation->cancelledAt?->format(DATE_ATOM)
        ]);
    }
}

