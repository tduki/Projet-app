<?php
declare(strict_types=1);

namespace App\Domain\Resources;

use App\Domain\Shared\Id;

final class Resource
{
    public function __construct(
        public readonly Id $id,
        public readonly string $kind, // DESK|ROOM|PROJECTOR
        public string $name,
        public int $baseCreditsPerHour
    ) {}
}

