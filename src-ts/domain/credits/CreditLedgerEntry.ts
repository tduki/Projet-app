import { Credits } from "./Credits";
import { Id } from "../shared/Id";

export type CreditLedgerReason =
  | "MONTHLY_GRANT"
  | "RESERVATION_DEBIT"
  | "CANCELLATION_REFUND";

export type LedgerDirection = "CREDIT" | "DEBIT";

export class CreditLedgerEntry {
  readonly id: Id;
  readonly userId: Id;
  readonly direction: LedgerDirection;
  readonly amount: Credits;
  readonly reason: CreditLedgerReason;
  readonly referenceId?: string;
  readonly createdAt: Date;

  constructor(params: {
    id: Id;
    userId: Id;
    direction: LedgerDirection;
    amount: Credits;
    reason: CreditLedgerReason;
    referenceId?: string;
    createdAt: Date;
  }) {
    this.id = params.id;
    this.userId = params.userId;
    this.direction = params.direction;
    this.amount = params.amount;
    this.reason = params.reason;
    this.referenceId = params.referenceId;
    this.createdAt = params.createdAt;
  }
}

