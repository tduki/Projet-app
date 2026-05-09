<?php
declare(strict_types=1);

namespace App\Infrastructure\Persistence\File;

use App\Domain\Resources\Resource;
use App\Domain\Resources\ResourceRepository;
use App\Domain\Shared\Id;

final class FileResourceRepository implements ResourceRepository
{
    private JsonStore $store;

    public function __construct(string $dataDir)
    {
        $this->store = new JsonStore(rtrim($dataDir, '/\\') . '/resources.json');
    }

    public function getById(Id $id): ?Resource
    {
        foreach ($this->store->readAll() as $row) {
            if (($row['id'] ?? '') === $id->value) {
                return new Resource(
                    new Id((string)$row['id']),
                    (string)$row['kind'],
                    (string)$row['name'],
                    (int)$row['baseCreditsPerHour']
                );
            }
        }
        return null;
    }

    public function list(): array
    {
        return array_map(fn($row) => new Resource(
            new Id((string)$row['id']),
            (string)$row['kind'],
            (string)$row['name'],
            (int)$row['baseCreditsPerHour']
        ), $this->store->readAll());
    }

    public function save(Resource $resource): void
    {
        $this->store->upsert([
            'id' => $resource->id->value,
            'kind' => $resource->kind,
            'name' => $resource->name,
            'baseCreditsPerHour' => $resource->baseCreditsPerHour
        ]);
    }
}

