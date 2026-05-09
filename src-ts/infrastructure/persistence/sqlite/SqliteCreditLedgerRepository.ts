import { CreditLedgerRepository } from "../../../domain/credits/CreditLedgerRepository";
import { CreditLedgerEntry, LedgerDirection } from "../../../domain/credits/CreditLedgerEntry";
import { Credits } from "../../../domain/credits/Credits";
import { Id } from "../../../domain/shared/Id";
import { SqliteBase } from "./SqliteBase";

export class SqliteCreditLedgerRepository extends SqliteBase implements CreditLedgerRepository {
  async add(entry: CreditLedgerEntry) {
    this.db
      .prepare(
        `
        INSERT INTO ledger (id, userId, direction, amount, reason, referenceId, createdAt)
        VALUES (?, ?, ?, ?, ?, ?, ?)
        ON CONFLICT(id) DO UPDATE SET
          userId=excluded.userId,
          direction=excluded.direction,
          amount=excluded.amount,
          reason=excluded.reason,
          referenceId=excluded.referenceId,
          createdAt=excluded.createdAt
      `
      )
      .run(
        entry.id.value,
        entry.userId.value,
        entry.direction,
        entry.amount.value,
        entry.reason,
        entry.referenceId ?? null,
        entry.createdAt.toISOString()
      );
  }

  async getBalance(userId: Id) {
    const credit = this.db
      .prepare("SELECT COALESCE(SUM(amount),0) AS v FROM ledger WHERE userId = ? AND direction = 'CREDIT'")
      .get(userId.value) as { v: number };
    const debit = this.db
      .prepare("SELECT COALESCE(SUM(amount),0) AS v FROM ledger WHERE userId = ? AND direction = 'DEBIT'")
      .get(userId.value) as { v: number };
    return new Credits(Math.max(credit.v - debit.v, 0));
  }
}

