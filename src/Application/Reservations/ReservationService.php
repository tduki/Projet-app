<?php
declare(strict_types=1);

namespace App\Application\Reservations;

use App\Domain\Credits\CreditLedgerEntry;
use App\Domain\Credits\Credits;
use App\Domain\Credits\CreditsLedgerService;
use App\Domain\Reservations\PricingPolicy;
use App\Domain\Reservations\RefundChainFactory;
use App\Domain\Reservations\Reservation;
use App\Domain\Reservations\ReservationRepository;
use App\Domain\Reservations\TimeRange;
use App\Domain\Resources\ResourceRepository;
use App\Domain\Shared\DomainError;
use App\Domain\Shared\Id;
use App\Domain\Users\UserRepository;

final class ReservationService
{
    public function __construct(
        private UserRepository $users,
        private ResourceRepository $resources,
        private ReservationRepository $reservations,
        private CreditsLedgerService $ledger,
        private PricingPolicy $pricing
    ) {}

    /** @return array{reservation: array, balance: int} */
    public function create(array $input): array
    {
        $userId = new Id((string)($input['userId'] ?? ''));
        $user = $this->users->getById($userId);
        if (!$user) throw new DomainError('USER_NOT_FOUND', 'User not found.');

        $resourceIds = $input['resourceIds'] ?? [];
        if (!is_array($resourceIds) || count($resourceIds) === 0) {
            throw new DomainError('RESOURCES_EMPTY', 'At least one resource is required.');
        }
        $resourceIds = array_map(fn($x) => new Id((string)$x), $resourceIds);

        $resources = [];
        foreach ($resourceIds as $rid) {
            $r = $this->resources->getById($rid);
            if (!$r) throw new DomainError('RESOURCE_NOT_FOUND', 'One or more resources not found.');
            $resources[] = $r;
        }

        $hasProjector = count(array_filter($resources, fn($r) => $r->kind === 'PROJECTOR')) > 0;
        $hasRoom = count(array_filter($resources, fn($r) => $r->kind === 'ROOM')) > 0;
        if ($hasProjector && !$hasRoom) {
            throw new DomainError('PROJECTOR_REQUIRES_ROOM', 'A projector can only be reserved with a room.');
        }

        $start = new \DateTimeImmutable((string)($input['start'] ?? ''));
        $end = new \DateTimeImmutable((string)($input['end'] ?? ''));
        $range = new TimeRange($start, $end);

        foreach ($resourceIds as $rid) {
            $overlaps = $this->reservations->listByResource($rid, $range);
            foreach ($overlaps as $existing) {
                if ($existing->status === 'CONFIRMED' && $existing->timeRange->overlaps($range)) {
                    throw new DomainError('RESOURCE_UNAVAILABLE', "Resource {$rid->value} is not available.");
                }
            }
        }

        $price = $this->pricing->price($resources, $range);

        $reservation = new Reservation(
            new Id(self::uuid()),
            $userId,
            $resourceIds,
            $range,
            'CONFIRMED',
            $price,
            new \DateTimeImmutable(),
            null
        );
        $this->reservations->save($reservation);

        $this->ledger->apply(new CreditLedgerEntry(
            new Id(self::uuid()),
            $userId,
            'DEBIT',
            $price,
            'RESERVATION_DEBIT',
            $reservation->id->value,
            new \DateTimeImmutable()
        ));

        $balance = $this->ledger->balanceOf($userId)->value;

        return [
            'reservation' => self::reservationDto($reservation),
            'balance' => $balance
        ];
    }

    /** @return array */
    public function cancel(string $reservationId): array
    {
        $id = new Id($reservationId);
        $reservation = $this->reservations->getById($id);
        if (!$reservation) throw new DomainError('RESERVATION_NOT_FOUND', 'Reservation not found.');
        if ($reservation->status === 'CANCELLED') {
            return ['reservation' => self::reservationDto($reservation), 'refundPercent' => 0, 'refundCredits' => 0];
        }

        $now = new \DateTimeImmutable();
        $chain = RefundChainFactory::default();
        $decision = $chain->handle($now, $reservation->timeRange);

        $reservation->status = 'CANCELLED';
        $reservation->cancelledAt = $now;
        $this->reservations->save($reservation);

        $refund = CreditsLedgerService::refundAmount($reservation->debitedCredits, $decision->percent);
        if ($refund->value > 0) {
            $this->ledger->apply(new CreditLedgerEntry(
                new Id(self::uuid()),
                $reservation->userId,
                'CREDIT',
                $refund,
                'CANCELLATION_REFUND',
                $reservation->id->value,
                $now
            ));
        }

        $balance = $this->ledger->balanceOf($reservation->userId)->value;

        return [
            'reservation' => self::reservationDto($reservation),
            'refundPercent' => $decision->percent,
            'refundCredits' => $refund->value,
            'balance' => $balance
        ];
    }

    /** @return array[] */
    public function byUser(string $userId): array
    {
        $items = $this->reservations->listByUser(new Id($userId));
        return array_map([self::class, 'reservationDto'], $items);
    }

    public function balance(string $userId): array
    {
        $b = $this->ledger->balanceOf(new Id($userId));
        return ['userId' => $userId, 'balance' => $b->value];
    }

    private static function reservationDto(Reservation $r): array
    {
        return [
            'id' => $r->id->value,
            'userId' => $r->userId->value,
            'resourceIds' => array_map(fn(Id $x) => $x->value, $r->resourceIds),
            'start' => $r->timeRange->start->format(DATE_ATOM),
            'end' => $r->timeRange->end->format(DATE_ATOM),
            'status' => $r->status,
            'debitedCredits' => $r->debitedCredits->value,
            'createdAt' => $r->createdAt->format(DATE_ATOM),
            'cancelledAt' => $r->cancelledAt?->format(DATE_ATOM)
        ];
    }

    private static function uuid(): string
    {
        // Simple UUID v4-ish without extension
        $data = random_bytes(16);
        $data[6] = chr((ord($data[6]) & 0x0f) | 0x40);
        $data[8] = chr((ord($data[8]) & 0x3f) | 0x80);
        return vsprintf('%s%s-%s-%s-%s-%s%s%s', str_split(bin2hex($data), 4));
    }
}

