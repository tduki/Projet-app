import { Credits } from "../credits/Credits";
import { Clock } from "../shared/Clock";
import { Resource } from "../resources/Resource";
import { PricingPolicy } from "./PricingPolicy";
import { TimeRange } from "./TimeRange";

function isWeekday(d: Date) {
  const day = d.getDay();
  return day !== 0 && day !== 6;
}

function isPeakHour(d: Date) {
  const h = d.getHours();
  // peak windows: 09:00-12:00 and 14:00-18:00
  return (h >= 9 && h < 12) || (h >= 14 && h < 18);
}

export class PeakHoursPricingPolicy implements PricingPolicy {
  constructor(
    private readonly clock: Clock,
    private readonly opts: { peakMultiplier: number }
  ) {}

  price(resources: Resource[], timeRange: TimeRange) {
    const minutes = timeRange.durationMinutes();
    const hours = Math.ceil(minutes / 60);
    const basePerHour = resources.reduce((sum, r) => sum + r.baseCreditsPerHour, 0);

    const effectiveStart = timeRange.start;
    const multiplier =
      isWeekday(effectiveStart) && isPeakHour(effectiveStart) ? this.opts.peakMultiplier : 1;

    // clock is injected for testability and future policies (not used directly yet)
    void this.clock;

    return new Credits(basePerHour * hours * multiplier);
  }
}

