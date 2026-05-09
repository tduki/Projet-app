<?php
declare(strict_types=1);

namespace App\Domain\Reservations;

use App\Domain\Credits\Credits;
use App\Domain\Resources\Resource;

interface PricingPolicy
{
    /** @param Resource[] $resources */
    public function price(array $resources, TimeRange $timeRange): Credits;
}

