import { CreditLedgerEntry } from "./CreditLedgerEntry";
import { CreditLedgerRepository } from "./CreditLedgerRepository";
import { Credits } from "./Credits";
import { DomainError } from "../shared/DomainError";
import { Id } from "../shared/Id";

export class CreditsLedgerService {
  constructor(private readonly repo: CreditLedgerRepository) {}

  async balanceOf(userId: Id) {
    return this.repo.getBalance(userId);
  }

  async apply(entry: CreditLedgerEntry) {
    const current = await this.repo.getBalance(entry.userId);
    if (entry.direction === "DEBIT") {
      try {
        current.subtract(entry.amount);
      } catch {
        throw new DomainError("CREDITS_INSUFFICIENT", "Insufficient credits for reservation.");
      }
    }
    await this.repo.add(entry);
  }

  static refundAmount(debited: Credits, percent: number) {
    const v = Math.floor((debited.value * percent) / 100);
    return new Credits(v);
  }
}

