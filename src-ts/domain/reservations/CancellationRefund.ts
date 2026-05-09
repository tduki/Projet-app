import { TimeRange } from "./TimeRange";

export type RefundDecision = { percent: 0 | 50 | 100 };

export interface RefundRuleHandler {
  setNext(next: RefundRuleHandler): RefundRuleHandler;
  handle(now: Date, booking: TimeRange): RefundDecision;
}

abstract class BaseHandler implements RefundRuleHandler {
  private next?: RefundRuleHandler;

  setNext(next: RefundRuleHandler) {
    this.next = next;
    return next;
  }

  protected nextOrThrow(now: Date, booking: TimeRange): RefundDecision {
    if (!this.next) return { percent: 0 };
    return this.next.handle(now, booking);
  }

  abstract handle(now: Date, booking: TimeRange): RefundDecision;
}

export class RefundMoreThan48hHandler extends BaseHandler {
  handle(now: Date, booking: TimeRange): RefundDecision {
    const diffMs = booking.start.getTime() - now.getTime();
    if (diffMs >= 48 * 60 * 60 * 1000) return { percent: 100 as const };
    return this.nextOrThrow(now, booking);
  }
}

export class RefundBetween24hAnd48hHandler extends BaseHandler {
  handle(now: Date, booking: TimeRange): RefundDecision {
    const diffMs = booking.start.getTime() - now.getTime();
    if (diffMs >= 24 * 60 * 60 * 1000) return { percent: 50 as const };
    return this.nextOrThrow(now, booking);
  }
}

export class RefundLessThan24hHandler extends BaseHandler {
  handle(_now: Date, _booking: TimeRange): RefundDecision {
    return { percent: 0 as const };
  }
}

export function buildDefaultRefundChain(): RefundRuleHandler {
  const h48 = new RefundMoreThan48hHandler();
  const h24 = new RefundBetween24hAnd48hHandler();
  const h0 = new RefundLessThan24hHandler();
  h48.setNext(h24).setNext(h0);
  return h48;
}

