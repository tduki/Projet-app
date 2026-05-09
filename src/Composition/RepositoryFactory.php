<?php
declare(strict_types=1);

namespace App\Composition;

use App\Domain\Credits\CreditLedgerRepository;
use App\Domain\Reservations\ReservationRepository;
use App\Domain\Resources\ResourceRepository;
use App\Domain\Users\UserRepository;
use App\Infrastructure\Persistence\File\FileCreditLedgerRepository;
use App\Infrastructure\Persistence\File\FileReservationRepository;
use App\Infrastructure\Persistence\File\FileResourceRepository;
use App\Infrastructure\Persistence\File\FileUserRepository;
use App\Infrastructure\Persistence\Sqlite\SqliteCreditLedgerRepository;
use App\Infrastructure\Persistence\Sqlite\SqliteReservationRepository;
use App\Infrastructure\Persistence\Sqlite\SqliteResourceRepository;
use App\Infrastructure\Persistence\Sqlite\SqliteUserRepository;

final class RepositoryFactory
{
    /** @return array{users:UserRepository,resources:ResourceRepository,reservations:ReservationRepository,ledger:CreditLedgerRepository} */
    public static function create(string $mode, string $dataDir, string $sqlitePath): array
    {
        if ($mode === 'file') {
            return [
                'users' => new FileUserRepository($dataDir),
                'resources' => new FileResourceRepository($dataDir),
                'reservations' => new FileReservationRepository($dataDir),
                'ledger' => new FileCreditLedgerRepository($dataDir),
            ];
        }

        return [
            'users' => new SqliteUserRepository($sqlitePath),
            'resources' => new SqliteResourceRepository($sqlitePath),
            'reservations' => new SqliteReservationRepository($sqlitePath),
            'ledger' => new SqliteCreditLedgerRepository($sqlitePath),
        ];
    }
}

