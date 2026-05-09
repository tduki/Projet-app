<?php
declare(strict_types=1);

namespace App\Composition;

use App\Application\Reservations\ReservationService;
use App\Domain\Credits\CreditsLedgerService;
use App\Domain\Reservations\PeakHoursPricingPolicy;
use App\Presentation\Http\ErrorHandler;
use App\Presentation\Http\Controllers\ReservationsController;
use App\Presentation\Http\Controllers\ResourcesController;
use App\Presentation\Http\Controllers\UsersController;

final class Container
{
    private function __construct(
        private UsersController $usersController,
        private ResourcesController $resourcesController,
        private ReservationsController $reservationsController,
        private ErrorHandler $errorHandler
    ) {}

    public static function build(): self
    {
        $mode = getenv('STORAGE') ?: 'sqlite';
        $dataDir = getenv('DATA_DIR') ?: dirname(__DIR__, 2) . '/data';
        $sqlitePath = getenv('SQLITE_PATH') ?: $dataDir . '/app.sqlite';

        $repos = RepositoryFactory::create($mode, $dataDir, $sqlitePath);

        $ledgerService = new CreditsLedgerService($repos['ledger']);
        $pricing = new PeakHoursPricingPolicy(2);
        $reservationService = new ReservationService(
            $repos['users'],
            $repos['resources'],
            $repos['reservations'],
            $ledgerService,
            $pricing
        );

        $usersController = new UsersController($repos['users'], $ledgerService);
        $resourcesController = new ResourcesController($repos['resources']);
        $reservationsController = new ReservationsController($reservationService);
        $errorHandler = new ErrorHandler();

        return new self($usersController, $resourcesController, $reservationsController, $errorHandler);
    }

    public function usersController(): UsersController { return $this->usersController; }
    public function resourcesController(): ResourcesController { return $this->resourcesController; }
    public function reservationsController(): ReservationsController { return $this->reservationsController; }
    public function errorHandler(): ErrorHandler { return $this->errorHandler; }
}

