<?php
declare(strict_types=1);

namespace App\Domain\Reservations;

final class RefundDecision
{
    public function __construct(public readonly int $percent) {}
}

interface RefundRuleHandler
{
    public function setNext(RefundRuleHandler $next): RefundRuleHandler;
    public function handle(\DateTimeImmutable $now, TimeRange $booking): RefundDecision;
}

abstract class BaseHandler implements RefundRuleHandler
{
    private ?RefundRuleHandler $next = null;

    public function setNext(RefundRuleHandler $next): RefundRuleHandler
    {
        $this->next = $next;
        return $next;
    }

    protected function nextOrDefault(\DateTimeImmutable $now, TimeRange $booking): RefundDecision
    {
        if ($this->next === null) return new RefundDecision(0);
        return $this->next->handle($now, $booking);
    }
}

final class RefundMoreThan48hHandler extends BaseHandler
{
    public function handle(\DateTimeImmutable $now, TimeRange $booking): RefundDecision
    {
        $diff = $booking->start->getTimestamp() - $now->getTimestamp();
        if ($diff >= 48 * 3600) return new RefundDecision(100);
        return $this->nextOrDefault($now, $booking);
    }
}

final class RefundBetween24hAnd48hHandler extends BaseHandler
{
    public function handle(\DateTimeImmutable $now, TimeRange $booking): RefundDecision
    {
        $diff = $booking->start->getTimestamp() - $now->getTimestamp();
        if ($diff >= 24 * 3600) return new RefundDecision(50);
        return $this->nextOrDefault($now, $booking);
    }
}

final class RefundLessThan24hHandler extends BaseHandler
{
    public function handle(\DateTimeImmutable $now, TimeRange $booking): RefundDecision
    {
        return new RefundDecision(0);
    }
}

final class RefundChainFactory
{
    public static function default(): RefundRuleHandler
    {
        $h48 = new RefundMoreThan48hHandler();
        $h24 = new RefundBetween24hAnd48hHandler();
        $h0  = new RefundLessThan24hHandler();
        $h48->setNext($h24)->setNext($h0);
        return $h48;
    }
}

