<?php
declare(strict_types=1);

namespace App\Infrastructure\Persistence\File;

use App\Domain\Shared\Id;
use App\Domain\Users\User;
use App\Domain\Users\UserRepository;

final class FileUserRepository implements UserRepository
{
    private JsonStore $store;

    public function __construct(string $dataDir)
    {
        $this->store = new JsonStore(rtrim($dataDir, '/\\') . '/users.json');
    }

    public function getById(Id $id): ?User
    {
        foreach ($this->store->readAll() as $row) {
            if (($row['id'] ?? '') === $id->value) {
                return new User(new Id((string)$row['id']), (string)$row['name']);
            }
        }
        return null;
    }

    public function list(): array
    {
        return array_map(
            fn($row) => new User(new Id((string)$row['id']), (string)$row['name']),
            $this->store->readAll()
        );
    }

    public function save(User $user): void
    {
        $this->store->upsert(['id' => $user->id->value, 'name' => $user->name]);
    }
}

