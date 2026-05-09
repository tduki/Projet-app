<?php
declare(strict_types=1);

namespace App\Domain\Users;

use App\Domain\Shared\Id;

interface UserRepository
{
    public function getById(Id $id): ?User;
    /** @return User[] */
    public function list(): array;
    public function save(User $user): void;
}

