<?php
declare(strict_types=1);

namespace App\Domain\Credits;

use App\Domain\Shared\Id;

interface CreditLedgerRepository
{
    public function add(CreditLedgerEntry $entry): void;
    public function getBalance(Id $userId): Credits;
}

