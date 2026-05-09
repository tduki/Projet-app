<?php
declare(strict_types=1);

namespace App\Presentation\Http\Controllers;

use App\Domain\Resources\Resource;
use App\Domain\Resources\ResourceRepository;
use App\Domain\Shared\DomainError;
use App\Domain\Shared\Id;

final class ResourcesController
{
    public function __construct(private ResourceRepository $resources) {}

    public function create(array $body): array
    {
        $id = new Id((string)($body['id'] ?? ''));
        $kind = (string)($body['kind'] ?? '');
        $name = (string)($body['name'] ?? '');
        $base = (int)($body['baseCreditsPerHour'] ?? 0);

        if (!in_array($kind, ['DESK', 'ROOM', 'PROJECTOR'], true)) {
            throw new DomainError('RESOURCE_INVALID', 'kind must be DESK|ROOM|PROJECTOR.');
        }
        if (trim($name) === '' || $base <= 0) {
            throw new DomainError('RESOURCE_INVALID', 'name and baseCreditsPerHour are required.');
        }

        $r = new Resource($id, $kind, $name, $base);
        $this->resources->save($r);
        return [
            'id' => $r->id->value,
            'kind' => $r->kind,
            'name' => $r->name,
            'baseCreditsPerHour' => $r->baseCreditsPerHour
        ];
    }

    /** @return array[] */
    public function list(): array
    {
        return array_map(fn(Resource $r) => [
            'id' => $r->id->value,
            'kind' => $r->kind,
            'name' => $r->name,
            'baseCreditsPerHour' => $r->baseCreditsPerHour
        ], $this->resources->list());
    }
}

