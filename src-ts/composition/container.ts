import path from "node:path";
import { ReservationService } from "../application/reservations/ReservationService";
import { PricingPolicy } from "../domain/reservations/PricingPolicy";
import { PeakHoursPricingPolicy } from "../domain/reservations/PeakHoursPricingPolicy";
import { StorageMode, createRepositories } from "./repositoryFactory";
import { CreditsLedgerService } from "../domain/credits/CreditsLedgerService";
import { Clock, SystemClock } from "../domain/shared/Clock";

export type Container = ReturnType<typeof buildContainer>;

export function buildContainer() {
  const storage = (process.env.STORAGE ?? "sqlite") as StorageMode;
  const dataDir = process.env.DATA_DIR ?? path.join(process.cwd(), "data");
  const sqlitePath = process.env.SQLITE_PATH ?? path.join(dataDir, "app.sqlite");

  const clock: Clock = new SystemClock();

  const pricingPolicy: PricingPolicy = new PeakHoursPricingPolicy(clock, {
    peakMultiplier: 2
  });

  const repositories = createRepositories({ storage, dataDir, sqlitePath });

  const credits = new CreditsLedgerService(repositories.creditLedgerRepository);
  const reservationService = new ReservationService({
    userRepository: repositories.userRepository,
    resourceRepository: repositories.resourceRepository,
    reservationRepository: repositories.reservationRepository,
    creditsLedger: credits,
    pricingPolicy,
    clock
  });

  return {
    clock,
    pricingPolicy,
    ...repositories,
    reservationService
  };
}

