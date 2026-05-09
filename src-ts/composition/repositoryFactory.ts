import { CreditLedgerRepository } from "../domain/credits/CreditLedgerRepository";
import { ReservationRepository } from "../domain/reservations/ReservationRepository";
import { ResourceRepository } from "../domain/resources/ResourceRepository";
import { UserRepository } from "../domain/users/UserRepository";
import { FileCreditLedgerRepository } from "../infrastructure/persistence/file/FileCreditLedgerRepository";
import { FileReservationRepository } from "../infrastructure/persistence/file/FileReservationRepository";
import { FileResourceRepository } from "../infrastructure/persistence/file/FileResourceRepository";
import { FileUserRepository } from "../infrastructure/persistence/file/FileUserRepository";
import { SqliteCreditLedgerRepository } from "../infrastructure/persistence/sqlite/SqliteCreditLedgerRepository";
import { SqliteReservationRepository } from "../infrastructure/persistence/sqlite/SqliteReservationRepository";
import { SqliteResourceRepository } from "../infrastructure/persistence/sqlite/SqliteResourceRepository";
import { SqliteUserRepository } from "../infrastructure/persistence/sqlite/SqliteUserRepository";

export type StorageMode = "sqlite" | "file";

export function createRepositories(params: {
  storage: StorageMode;
  dataDir: string;
  sqlitePath: string;
}): {
  userRepository: UserRepository;
  resourceRepository: ResourceRepository;
  reservationRepository: ReservationRepository;
  creditLedgerRepository: CreditLedgerRepository;
} {
  if (params.storage === "file") {
    return {
      userRepository: new FileUserRepository(params.dataDir),
      resourceRepository: new FileResourceRepository(params.dataDir),
      reservationRepository: new FileReservationRepository(params.dataDir),
      creditLedgerRepository: new FileCreditLedgerRepository(params.dataDir)
    };
  }

  return {
    userRepository: new SqliteUserRepository(params.sqlitePath),
    resourceRepository: new SqliteResourceRepository(params.sqlitePath),
    reservationRepository: new SqliteReservationRepository(params.sqlitePath),
    creditLedgerRepository: new SqliteCreditLedgerRepository(params.sqlitePath)
  };
}

