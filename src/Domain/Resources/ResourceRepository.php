<?php
declare(strict_types=1);

namespace App\Domain\Resources;

use App\Domain\Shared\Id;

interface ResourceRepository
{
    public function getById(Id $id): ?Resource;
    /** @return Resource[] */
    public function list(): array;
    public function save(Resource $resource): void;
}

