<?php
declare(strict_types=1);

namespace App\Domain\Reservations;

use App\Domain\Shared\Id;

interface ReservationRepository
{
    public function getById(Id $id): ?Reservation;
    /** @return Reservation[] */
    public function listByResource(Id $resourceId, TimeRange $timeRange): array;
    /** @return Reservation[] */
    public function listByUser(Id $userId): array;
    public function save(Reservation $reservation): void;
}

