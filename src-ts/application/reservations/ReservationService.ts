import crypto from "node:crypto";
import { Credits } from "../../domain/credits/Credits";
import { CreditLedgerEntry } from "../../domain/credits/CreditLedgerEntry";
import { CreditsLedgerService } from "../../domain/credits/CreditsLedgerService";
import { ResourceRepository } from "../../domain/resources/ResourceRepository";
import { Reservation } from "../../domain/reservations/Reservation";
import { ReservationRepository } from "../../domain/reservations/ReservationRepository";
import { PricingPolicy } from "../../domain/reservations/PricingPolicy";
import { TimeRange } from "../../domain/reservations/TimeRange";
import { buildDefaultRefundChain } from "../../domain/reservations/CancellationRefund";
import { UserRepository } from "../../domain/users/UserRepository";
import { Clock } from "../../domain/shared/Clock";
import { DomainError } from "../../domain/shared/DomainError";
import { Id } from "../../domain/shared/Id";

export class ReservationService {
  constructor(
    private readonly deps: {
      userRepository: UserRepository;
      resourceRepository: ResourceRepository;
      reservationRepository: ReservationRepository;
      creditsLedger: CreditsLedgerService;
      pricingPolicy: PricingPolicy;
      clock: Clock;
    }
  ) {}

  async createReservation(input: {
    userId: string;
    resourceIds: string[];
    start: string;
    end: string;
  }) {
    const userId = new Id(input.userId);
    const user = await this.deps.userRepository.getById(userId);
    if (!user) throw new DomainError("USER_NOT_FOUND", "User not found.");

    const resourceIds = input.resourceIds.map((r) => new Id(r));
    if (resourceIds.length === 0) {
      throw new DomainError("RESOURCES_EMPTY", "At least one resource is required.");
    }

    const resources = await Promise.all(
      resourceIds.map((id) => this.deps.resourceRepository.getById(id))
    );
    if (resources.some((r) => !r)) {
      throw new DomainError("RESOURCE_NOT_FOUND", "One or more resources not found.");
    }
    const loadedResources = resources.filter((r): r is NonNullable<typeof r> => r !== null);

    const hasProjector = loadedResources.some((r) => r!.kind === "PROJECTOR");
    const hasRoom = loadedResources.some((r) => r!.kind === "ROOM");
    if (hasProjector && !hasRoom) {
      throw new DomainError(
        "PROJECTOR_REQUIRES_ROOM",
        "A projector can only be reserved with a room for the same time range."
      );
    }

    const range = new TimeRange(new Date(input.start), new Date(input.end));

    // availability: no overlapping confirmed reservations
    for (const rid of resourceIds) {
      const overlaps = await this.deps.reservationRepository.listByResource(rid, range);
      const busy = overlaps.some((r) => r.status === "CONFIRMED" && r.timeRange.overlaps(range));
      if (busy) {
        throw new DomainError("RESOURCE_UNAVAILABLE", `Resource ${rid.value} is not available for this time range.`);
      }
    }

    const price = this.deps.pricingPolicy.price(loadedResources, range);

    const reservation = new Reservation({
      id: new Id(crypto.randomUUID()),
      userId,
      resourceIds,
      timeRange: range,
      status: "CONFIRMED",
      debitedCredits: price,
      createdAt: this.deps.clock.now()
    });

    await this.deps.reservationRepository.save(reservation);

    await this.deps.creditsLedger.apply(
      new CreditLedgerEntry({
        id: new Id(crypto.randomUUID()),
        userId,
        direction: "DEBIT",
        amount: price,
        reason: "RESERVATION_DEBIT",
        referenceId: reservation.id.value,
        createdAt: this.deps.clock.now()
      })
    );

    return reservation;
  }

  async cancelReservation(input: { reservationId: string }) {
    const reservationId = new Id(input.reservationId);
    const reservation = await this.deps.reservationRepository.getById(reservationId);
    if (!reservation) throw new DomainError("RESERVATION_NOT_FOUND", "Reservation not found.");
    if (reservation.status === "CANCELLED") return reservation;

    const now = this.deps.clock.now();
    const chain = buildDefaultRefundChain();
    const decision = chain.handle(now, reservation.timeRange);

    reservation.status = "CANCELLED";
    reservation.cancelledAt = now;
    await this.deps.reservationRepository.save(reservation);

    const refund = CreditsLedgerService.refundAmount(reservation.debitedCredits, decision.percent);
    if (refund.value > 0) {
      await this.deps.creditsLedger.apply(
        new CreditLedgerEntry({
          id: new Id(crypto.randomUUID()),
          userId: reservation.userId,
          direction: "CREDIT",
          amount: refund,
          reason: "CANCELLATION_REFUND",
          referenceId: reservation.id.value,
          createdAt: now
        })
      );
    }

    return { reservation, refundPercent: decision.percent, refundCredits: refund };
  }

  async listReservationsByUser(input: { userId: string }) {
    return this.deps.reservationRepository.listByUser(new Id(input.userId));
  }

  async grantMonthlyCredits(input: { userId: string; credits: number }) {
    const userId = new Id(input.userId);
    const user = await this.deps.userRepository.getById(userId);
    if (!user) throw new DomainError("USER_NOT_FOUND", "User not found.");

    await this.deps.creditsLedger.apply(
      new CreditLedgerEntry({
        id: new Id(crypto.randomUUID()),
        userId,
        direction: "CREDIT",
        amount: new Credits(input.credits),
        reason: "MONTHLY_GRANT",
        createdAt: this.deps.clock.now()
      })
    );
  }
}

