import { CreditLedgerRepository } from "../../../domain/credits/CreditLedgerRepository";
import { CreditLedgerEntry, LedgerDirection } from "../../../domain/credits/CreditLedgerEntry";
import { Credits } from "../../../domain/credits/Credits";
import { Id } from "../../../domain/shared/Id";
import { JsonStore } from "./JsonStore";

type LedgerRow = {
  id: string;
  userId: string;
  direction: LedgerDirection;
  amount: number;
  reason: string;
  referenceId?: string;
  createdAt: string;
};

export class FileCreditLedgerRepository implements CreditLedgerRepository {
  private readonly store: JsonStore<LedgerRow>;

  constructor(dataDir: string) {
    this.store = new JsonStore<LedgerRow>(dataDir, "ledger.json");
  }

  async add(entry: CreditLedgerEntry) {
    this.store.upsert({
      id: entry.id.value,
      userId: entry.userId.value,
      direction: entry.direction,
      amount: entry.amount.value,
      reason: entry.reason,
      referenceId: entry.referenceId,
      createdAt: entry.createdAt.toISOString()
    });
  }

  async getBalance(userId: Id) {
    const rows = this.store.readAll().filter((r) => r.userId === userId.value);
    const credits = rows
      .filter((r) => r.direction === "CREDIT")
      .reduce((sum, r) => sum + r.amount, 0);
    const debits = rows
      .filter((r) => r.direction === "DEBIT")
      .reduce((sum, r) => sum + r.amount, 0);
    return new Credits(Math.max(credits - debits, 0));
  }
}

