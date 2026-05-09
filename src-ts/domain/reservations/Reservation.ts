import { Credits } from "../credits/Credits";
import { Id } from "../shared/Id";
import { TimeRange } from "./TimeRange";

export type ReservationStatus = "CONFIRMED" | "CANCELLED";

export class Reservation {
  readonly id: Id;
  readonly userId: Id;
  readonly resourceIds: Id[];
  readonly timeRange: TimeRange;
  status: ReservationStatus;
  debitedCredits: Credits;
  createdAt: Date;
  cancelledAt?: Date;

  constructor(params: {
    id: Id;
    userId: Id;
    resourceIds: Id[];
    timeRange: TimeRange;
    status: ReservationStatus;
    debitedCredits: Credits;
    createdAt: Date;
    cancelledAt?: Date;
  }) {
    this.id = params.id;
    this.userId = params.userId;
    this.resourceIds = params.resourceIds;
    this.timeRange = params.timeRange;
    this.status = params.status;
    this.debitedCredits = params.debitedCredits;
    this.createdAt = params.createdAt;
    this.cancelledAt = params.cancelledAt;
  }
}

