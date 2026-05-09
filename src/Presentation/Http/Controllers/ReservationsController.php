<?php
declare(strict_types=1);

namespace App\Presentation\Http\Controllers;

use App\Application\Reservations\ReservationService;

final class ReservationsController
{
    public function __construct(private ReservationService $service) {}

    public function create(array $body): array
    {
        return $this->service->create($body);
    }

    public function cancel(string $id): array
    {
        return $this->service->cancel($id);
    }

    /** @return array[] */
    public function byUser(string $userId): array
    {
        return $this->service->byUser($userId);
    }

    public function balance(string $userId): array
    {
        return $this->service->balance($userId);
    }
}

