import { Credits } from "./Credits";
import { CreditLedgerEntry } from "./CreditLedgerEntry";
import { Id } from "../shared/Id";

export interface CreditLedgerRepository {
  add(entry: CreditLedgerEntry): Promise<void>;
  getBalance(userId: Id): Promise<Credits>;
}

