import { Id } from "../shared/Id";
import { Reservation } from "./Reservation";
import { TimeRange } from "./TimeRange";

export interface ReservationRepository {
  getById(id: Id): Promise<Reservation | null>;
  listByResource(resourceId: Id, timeRange: TimeRange): Promise<Reservation[]>;
  listByUser(userId: Id): Promise<Reservation[]>;
  save(reservation: Reservation): Promise<void>;
}

