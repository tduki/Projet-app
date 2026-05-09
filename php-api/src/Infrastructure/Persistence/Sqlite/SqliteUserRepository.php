<?php
declare(strict_types=1);

namespace App\Infrastructure\Persistence\Sqlite;

use App\Domain\Shared\Id;
use App\Domain\Users\User;
use App\Domain\Users\UserRepository;

final class SqliteUserRepository implements UserRepository
{
    private \PDO $pdo;

    public function __construct(string $sqlitePath)
    {
        $this->pdo = SqliteDb::open($sqlitePath);
    }

    public function getById(Id $id): ?User
    {
        $stmt = $this->pdo->prepare('SELECT id, name FROM users WHERE id = :id');
        $stmt->execute([':id' => $id->value]);
        $row = $stmt->fetch(\PDO::FETCH_ASSOC);
        return $row ? new User(new Id($row['id']), $row['name']) : null;
    }

    public function list(): array
    {
        $rows = $this->pdo->query('SELECT id, name FROM users ORDER BY name')->fetchAll(\PDO::FETCH_ASSOC);
        return array_map(fn($r) => new User(new Id($r['id']), $r['name']), $rows);
    }

    public function save(User $user): void
    {
        $stmt = $this->pdo->prepare('INSERT INTO users (id, name) VALUES (:id,:name) ON CONFLICT(id) DO UPDATE SET name=excluded.name');
        $stmt->execute([':id' => $user->id->value, ':name' => $user->name]);
    }
}

