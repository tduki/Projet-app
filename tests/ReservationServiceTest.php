<?php
declare(strict_types=1);

namespace Tests;

use App\Application\Reservations\ReservationService;
use App\Domain\Credits\CreditLedgerEntry;
use App\Domain\Credits\CreditLedgerRepository;
use App\Domain\Credits\Credits;
use App\Domain\Credits\CreditsLedgerService;
use App\Domain\Reservations\PricingPolicy;
use App\Domain\Reservations\TimeRange;
use App\Domain\Resources\Resource;
use App\Domain\Resources\ResourceRepository;
use App\Domain\Reservations\ReservationRepository;
use App\Domain\Shared\Id;
use App\Domain\Users\User;
use App\Domain\Users\UserRepository;
use PHPUnit\Framework\TestCase;

final class ReservationServiceTest extends TestCase
{
    public function testCreateReservationDebitsCredits_withStubAndMock(): void
    {
        $users = new class implements UserRepository {
            private array $items = [];
            public function getById(Id $id): ?User { return $this->items[$id->value] ?? null; }
            public function list(): array { return array_values($this->items); }
            public function save(User $user): void { $this->items[$user->id->value] = $user; }
        };

        $resources = new class implements ResourceRepository {
            private array $items = [];
            public function getById(Id $id): ?Resource { return $this->items[$id->value] ?? null; }
            public function list(): array { return array_values($this->items); }
            public function save(Resource $resource): void { $this->items[$resource->id->value] = $resource; }
        };

        $reservations = new class implements ReservationRepository {
            private array $items = [];
            public function getById(Id $id): ?\App\Domain\Reservations\Reservation { return $this->items[$id->value] ?? null; }
            public function listByResource(Id $resourceId, TimeRange $timeRange): array { return []; }
            public function listByUser(Id $userId): array { return []; }
            public function save(\App\Domain\Reservations\Reservation $reservation): void { $this->items[$reservation->id->value] = $reservation; }
        };

        // Stub: deterministic pricing
        $pricing = new class implements PricingPolicy {
            public function price(array $resources, TimeRange $timeRange): Credits { return new Credits(30); }
        };

        // Mock: record calls
        $ledgerRepo = new class implements CreditLedgerRepository {
            public array $added = [];
            public function __construct(private int $balance = 100) {}
            public function add(CreditLedgerEntry $entry): void { $this->added[] = $entry; }
            public function getBalance(Id $userId): Credits { return new Credits(100); }
        };
        $ledger = new CreditsLedgerService($ledgerRepo);

        $users->save(new User(new Id('u1'), 'Alice'));
        $resources->save(new Resource(new Id('room1'), 'ROOM', 'Room A', 10));

        $svc = new ReservationService($users, $resources, $reservations, $ledger, $pricing);
        $result = $svc->create([
            'userId' => 'u1',
            'resourceIds' => ['room1'],
            'start' => '2026-04-20T10:00:00+00:00',
            'end' => '2026-04-20T11:00:00+00:00'
        ]);

        $this->assertSame(30, $result['reservation']['debitedCredits']);
        $this->assertCount(1, $ledgerRepo->added);
        $this->assertSame('DEBIT', $ledgerRepo->added[0]->direction);
        $this->assertSame(30, $ledgerRepo->added[0]->amount->value);
    }
}

