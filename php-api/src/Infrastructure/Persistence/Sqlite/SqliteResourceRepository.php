<?php
declare(strict_types=1);

namespace App\Infrastructure\Persistence\Sqlite;

use App\Domain\Resources\Resource;
use App\Domain\Resources\ResourceRepository;
use App\Domain\Shared\Id;

final class SqliteResourceRepository implements ResourceRepository
{
    private \PDO $pdo;

    public function __construct(string $sqlitePath)
    {
        $this->pdo = SqliteDb::open($sqlitePath);
    }

    public function getById(Id $id): ?Resource
    {
        $stmt = $this->pdo->prepare('SELECT id, kind, name, baseCreditsPerHour FROM resources WHERE id = :id');
        $stmt->execute([':id' => $id->value]);
        $row = $stmt->fetch(\PDO::FETCH_ASSOC);
        return $row ? new Resource(new Id($row['id']), $row['kind'], $row['name'], (int)$row['baseCreditsPerHour']) : null;
    }

    public function list(): array
    {
        $rows = $this->pdo->query('SELECT id, kind, name, baseCreditsPerHour FROM resources ORDER BY kind, name')->fetchAll(\PDO::FETCH_ASSOC);
        return array_map(fn($r) => new Resource(new Id($r['id']), $r['kind'], $r['name'], (int)$r['baseCreditsPerHour']), $rows);
    }

    public function save(Resource $resource): void
    {
        $stmt = $this->pdo->prepare('INSERT INTO resources (id, kind, name, baseCreditsPerHour) VALUES (:id,:kind,:name,:base) ON CONFLICT(id) DO UPDATE SET kind=excluded.kind, name=excluded.name, baseCreditsPerHour=excluded.baseCreditsPerHour');
        $stmt->execute([
            ':id' => $resource->id->value,
            ':kind' => $resource->kind,
            ':name' => $resource->name,
            ':base' => $resource->baseCreditsPerHour
        ]);
    }
}

