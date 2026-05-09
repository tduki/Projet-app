import { DomainError } from "../shared/DomainError";

export class TimeRange {
  readonly start: Date;
  readonly end: Date;

  constructor(start: Date, end: Date) {
    if (!(start instanceof Date) || !(end instanceof Date)) {
      throw new DomainError("TIMERANGE_INVALID", "Start and end must be dates.");
    }
    if (Number.isNaN(start.getTime()) || Number.isNaN(end.getTime())) {
      throw new DomainError("TIMERANGE_INVALID", "Start and end must be valid dates.");
    }
    if (end.getTime() <= start.getTime()) {
      throw new DomainError("TIMERANGE_ORDER", "End must be after start.");
    }
    this.start = start;
    this.end = end;
  }

  durationMinutes() {
    return Math.ceil((this.end.getTime() - this.start.getTime()) / 60000);
  }

  overlaps(other: TimeRange) {
    return this.start.getTime() < other.end.getTime() && other.start.getTime() < this.end.getTime();
  }
}

