<?php
declare(strict_types=1);

namespace App\Presentation\Http\Controllers;

use App\Domain\Credits\CreditLedgerEntry;
use App\Domain\Credits\Credits;
use App\Domain\Credits\CreditsLedgerService;
use App\Domain\Shared\DomainError;
use App\Domain\Shared\Id;
use App\Domain\Users\User;
use App\Domain\Users\UserRepository;

final class UsersController
{
    public function __construct(
        private UserRepository $users,
        private CreditsLedgerService $ledger
    ) {}

    public function create(array $body): array
    {
        $id = new Id((string)($body['id'] ?? ''));
        $name = (string)($body['name'] ?? '');
        if (trim($name) === '') throw new DomainError('USER_INVALID', 'Name is required.');

        $user = new User($id, $name);
        $this->users->save($user);
        return ['id' => $user->id->value, 'name' => $user->name];
    }

    /** @return array[] */
    public function list(): array
    {
        return array_map(fn(User $u) => ['id' => $u->id->value, 'name' => $u->name], $this->users->list());
    }

    public function grantCredits(string $userId, array $body): array
    {
        $id = new Id($userId);
        $user = $this->users->getById($id);
        if (!$user) throw new DomainError('USER_NOT_FOUND', 'User not found.');

        $credits = (int)($body['credits'] ?? 0);
        if ($credits <= 0) throw new DomainError('CREDITS_INVALID', 'Credits must be > 0.');

        $entry = new CreditLedgerEntry(
            new Id(self::uuid()),
            $id,
            'CREDIT',
            new Credits($credits),
            'MONTHLY_GRANT',
            null,
            new \DateTimeImmutable()
        );
        $this->ledger->apply($entry);

        return ['ok' => true, 'balance' => $this->ledger->balanceOf($id)->value];
    }

    private static function uuid(): string
    {
        $data = random_bytes(16);
        $data[6] = chr((ord($data[6]) & 0x0f) | 0x40);
        $data[8] = chr((ord($data[8]) & 0x3f) | 0x80);
        return vsprintf('%s%s-%s-%s-%s-%s%s%s', str_split(bin2hex($data), 4));
    }
}

