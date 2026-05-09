import { Reservation } from "../../../domain/reservations/Reservation";
import { ReservationRepository } from "../../../domain/reservations/ReservationRepository";
import { TimeRange } from "../../../domain/reservations/TimeRange";
import { Credits } from "../../../domain/credits/Credits";
import { Id } from "../../../domain/shared/Id";
import { JsonStore } from "./JsonStore";

type ReservationRow = {
  id: string;
  userId: string;
  resourceIds: string[];
  start: string;
  end: string;
  status: "CONFIRMED" | "CANCELLED";
  debitedCredits: number;
  createdAt: string;
  cancelledAt?: string;
};

export class FileReservationRepository implements ReservationRepository {
  private readonly store: JsonStore<ReservationRow>;

  constructor(dataDir: string) {
    this.store = new JsonStore<ReservationRow>(dataDir, "reservations.json");
  }

  private toDomain(row: ReservationRow) {
    return new Reservation({
      id: new Id(row.id),
      userId: new Id(row.userId),
      resourceIds: row.resourceIds.map((r) => new Id(r)),
      timeRange: new TimeRange(new Date(row.start), new Date(row.end)),
      status: row.status,
      debitedCredits: new Credits(row.debitedCredits),
      createdAt: new Date(row.createdAt),
      cancelledAt: row.cancelledAt ? new Date(row.cancelledAt) : undefined
    });
  }

  async getById(id: Id) {
    const row = this.store.readAll().find((r) => r.id === id.value);
    return row ? this.toDomain(row) : null;
  }

  async listByResource(resourceId: Id, timeRange: TimeRange) {
    return this.store
      .readAll()
      .map((r) => this.toDomain(r))
      .filter((r) => r.resourceIds.some((x) => x.value === resourceId.value))
      .filter((r) => r.timeRange.overlaps(timeRange));
  }

  async listByUser(userId: Id) {
    return this.store
      .readAll()
      .filter((r) => r.userId === userId.value)
      .map((r) => this.toDomain(r));
  }

  async save(reservation: Reservation) {
    this.store.upsert({
      id: reservation.id.value,
      userId: reservation.userId.value,
      resourceIds: reservation.resourceIds.map((r) => r.value),
      start: reservation.timeRange.start.toISOString(),
      end: reservation.timeRange.end.toISOString(),
      status: reservation.status,
      debitedCredits: reservation.debitedCredits.value,
      createdAt: reservation.createdAt.toISOString(),
      cancelledAt: reservation.cancelledAt ? reservation.cancelledAt.toISOString() : undefined
    });
  }
}

