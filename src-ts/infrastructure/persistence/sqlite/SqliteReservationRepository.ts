import { Reservation } from "../../../domain/reservations/Reservation";
import { ReservationRepository } from "../../../domain/reservations/ReservationRepository";
import { TimeRange } from "../../../domain/reservations/TimeRange";
import { Credits } from "../../../domain/credits/Credits";
import { Id } from "../../../domain/shared/Id";
import { SqliteBase } from "./SqliteBase";

type ResRow = {
  id: string;
  userId: string;
  start: string;
  end: string;
  status: "CONFIRMED" | "CANCELLED";
  debitedCredits: number;
  createdAt: string;
  cancelledAt: string | null;
};

export class SqliteReservationRepository extends SqliteBase implements ReservationRepository {
  private toDomain(row: ResRow, resourceIds: string[]) {
    return new Reservation({
      id: new Id(row.id),
      userId: new Id(row.userId),
      resourceIds: resourceIds.map((r) => new Id(r)),
      timeRange: new TimeRange(new Date(row.start), new Date(row.end)),
      status: row.status,
      debitedCredits: new Credits(row.debitedCredits),
      createdAt: new Date(row.createdAt),
      cancelledAt: row.cancelledAt ? new Date(row.cancelledAt) : undefined
    });
  }

  async getById(id: Id) {
    const row = this.db.prepare("SELECT * FROM reservations WHERE id = ?").get(id.value) as
      | ResRow
      | undefined;
    if (!row) return null;
    const rrows = this.db
      .prepare("SELECT resourceId FROM reservation_resources WHERE reservationId = ?")
      .all(id.value) as { resourceId: string }[];
    return this.toDomain(row, rrows.map((x) => x.resourceId));
  }

  async listByResource(resourceId: Id, timeRange: TimeRange) {
    const ids = this.db
      .prepare(
        `
        SELECT r.id AS id
        FROM reservations r
        JOIN reservation_resources rr ON rr.reservationId = r.id
        WHERE rr.resourceId = ?
          AND r.status = 'CONFIRMED'
          AND r.start < ?
          AND r.end > ?
      `
      )
      .all(resourceId.value, timeRange.end.toISOString(), timeRange.start.toISOString()) as { id: string }[];

    const out: Reservation[] = [];
    for (const { id } of ids) {
      const r = await this.getById(new Id(id));
      if (r) out.push(r);
    }
    return out;
  }

  async listByUser(userId: Id) {
    const rows = this.db
      .prepare("SELECT * FROM reservations WHERE userId = ? ORDER BY start DESC")
      .all(userId.value) as ResRow[];
    const out: Reservation[] = [];
    for (const row of rows) {
      const rrows = this.db
        .prepare("SELECT resourceId FROM reservation_resources WHERE reservationId = ?")
        .all(row.id) as { resourceId: string }[];
      out.push(this.toDomain(row, rrows.map((x) => x.resourceId)));
    }
    return out;
  }

  async save(reservation: Reservation) {
    const tx = this.db.transaction(() => {
      this.db
        .prepare(
          `
          INSERT INTO reservations (id, userId, start, end, status, debitedCredits, createdAt, cancelledAt)
          VALUES (?, ?, ?, ?, ?, ?, ?, ?)
          ON CONFLICT(id) DO UPDATE SET
            userId=excluded.userId,
            start=excluded.start,
            end=excluded.end,
            status=excluded.status,
            debitedCredits=excluded.debitedCredits,
            createdAt=excluded.createdAt,
            cancelledAt=excluded.cancelledAt
        `
        )
        .run(
          reservation.id.value,
          reservation.userId.value,
          reservation.timeRange.start.toISOString(),
          reservation.timeRange.end.toISOString(),
          reservation.status,
          reservation.debitedCredits.value,
          reservation.createdAt.toISOString(),
          reservation.cancelledAt ? reservation.cancelledAt.toISOString() : null
        );

      this.db
        .prepare("DELETE FROM reservation_resources WHERE reservationId = ?")
        .run(reservation.id.value);
      const stmt = this.db.prepare(
        "INSERT INTO reservation_resources (reservationId, resourceId) VALUES (?, ?)"
      );
      for (const rid of reservation.resourceIds) {
        stmt.run(reservation.id.value, rid.value);
      }
    });
    tx();
  }
}

