<?php
declare(strict_types=1);

namespace App\Domain\Reservations;

use App\Domain\Credits\Credits;
use App\Domain\Resources\Resource;

final class PeakHoursPricingPolicy implements PricingPolicy
{
    public function __construct(private int $peakMultiplier = 2) {}

    /** @param Resource[] $resources */
    public function price(array $resources, TimeRange $timeRange): Credits
    {
        $minutes = $timeRange->durationMinutes();
        $hours = (int) ceil($minutes / 60);
        $basePerHour = array_reduce($resources, fn(int $sum, Resource $r) => $sum + $r->baseCreditsPerHour, 0);

        $start = $timeRange->start;
        $weekday = (int) $start->format('N') <= 5; // 1-5
        $h = (int) $start->format('G');
        $peak = ($h >= 9 && $h < 12) || ($h >= 14 && $h < 18);
        $mult = ($weekday && $peak) ? $this->peakMultiplier : 1;

        return new Credits($basePerHour * $hours * $mult);
    }
}

