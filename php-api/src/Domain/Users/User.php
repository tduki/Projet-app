<?php
declare(strict_types=1);

namespace App\Domain\Users;

use App\Domain\Shared\Id;

final class User
{
    public function __construct(
        public readonly Id $id,
        public string $name
    ) {}
}

